<?php

use App\Http\Controllers\Admin\UserImportController;
use App\Http\Controllers\AnnualBudgetController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\CaptchaController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispatcherController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\FacilityMaintenanceController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RepairCostController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SparePartController;
use App\Http\Controllers\TechnicianAvailabilityController;
use App\Http\Controllers\TechnicianController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\RequirePasswordChange;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $hasReportsTable = Schema::hasTable('pengaduans');
    $hasUsersTable = Schema::hasTable('users');
    $hasFacilitiesTable = Schema::hasTable('saranas');
    $total = $hasReportsTable ? DB::table('pengaduans')->count() : 0;
    $recentReports = $hasReportsTable
        ? Complaint::query()
            ->select(['id', 'status', 'created_at'])
            ->latest('created_at')
            ->latest('id')
            ->limit(6)
            ->get()
        : collect();

    return view('landing', ['stats' => [
        ['value' => $total, 'label' => 'Total Pengaduan'],
        ['value' => $hasReportsTable ? DB::table('pengaduans')->where('status', 'menunggu')->count() : 0, 'label' => 'Menunggu Tindakan'],
        ['value' => $hasReportsTable ? DB::table('pengaduans')->where('status', 'diproses')->count() : 0, 'label' => 'Sedang Diproses'],
        ['value' => $hasReportsTable ? DB::table('pengaduans')->where('status', 'selesai')->count() : 0, 'label' => 'Telah Selesai'],
        ['value' => $hasUsersTable ? DB::table('users')->whereIn('role', ['user', 'guru', 'siswa'])->count() : 0, 'label' => 'Pengguna Terdaftar'],
        ['value' => $hasUsersTable ? DB::table('users')->where('role', 'teknisi')->count() : 0, 'label' => 'Anggota Teknisi'],
        ['value' => $hasFacilitiesTable ? DB::table('saranas')->count() : 0, 'label' => 'Sarana Terdata'],
    ], 'recentReports' => $recentReports, 'faqs' => Schema::hasTable('faqs')
        ? Faq::query()->where('is_published', true)->orderBy('sort_order')->orderBy('id')->limit(6)->get()
        : collect()]);
})->middleware('throttle:public')->name('home');

Route::post('/lacak', function (Request $request) {
    $validated = $request->validate([
        'nomor' => ['required', 'string', 'max:60'],
        'jenis_identitas' => ['required', 'in:nis,telepon,email'],
        'identitas' => ['required', 'string', 'max:255'],
    ]);

    $column = match ($validated['jenis_identitas']) {
        'telepon' => 'phone',
        'email' => 'email',
        default => 'nis',
    };

    $identity = trim($validated['identitas']);

    if ($column === 'email') {
        $identity = mb_strtolower($identity);
    }

    $matchesIdentity = fn ($query) => $query->where($column, $identity);

    $ticketNumber = mb_strtoupper(trim($validated['nomor']));
    $complaint = null;

    if (preg_match('/^SP-(20\d{4})-(\d{6})$/', $ticketNumber, $matches) === 1) {
        $period = $matches[1];
        $complaint = Complaint::query()
            ->whereKey((int) $matches[2])
            ->whereYear('created_at', (int) substr($period, 0, 4))
            ->whereMonth('created_at', (int) substr($period, 4, 2))
            ->whereHas('user', $matchesIdentity)
            ->first();
    } else {
        $complaint = Complaint::query()
            ->where('nomor', $ticketNumber)
            ->whereHas('user', $matchesIdentity)
            ->first();
    }

    return view('complaints.track', compact('complaint', 'ticketNumber'));
})->middleware('throttle:12,1')->name('complaints.track');

Route::get('/lacak', function () {
    return view('complaints.track', ['complaint' => null, 'ticketNumber' => null]);
})->middleware('throttle:public')->name('complaints.track.form');
Route::view('/privasi', 'privacy')->middleware('throttle:public')->name('privacy');

Route::get('/sarana/{facility:kode}', function (Facility $facility) {
    abort_unless($facility->status === 'aktif', 404);

    return view('facilities.scan', [
        'facility' => $facility->load(['category']),
    ]);
})->middleware('throttle:public')->name('facilities.scan');

Route::middleware('guest')->group(function () {
    Route::post('/captcha/refresh', [CaptchaController::class, 'refresh'])
        ->middleware('throttle:10,1')
        ->name('captcha.refresh');
});

Route::middleware(['auth', EnsureActiveUser::class, RequirePasswordChange::class, 'throttle:authenticated'])->group(function () {
    Route::get('/dashboard', function () {
        $user = Auth::user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        if ($user->isComplaintAdmin()) {
            return redirect()->route('complaint-admin.dashboard');
        }

        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->isGuru()) {
            return redirect()->route('guru.dashboard');
        }

        if ($user->isTechnician()) {
            return redirect()->route('teknisi.dashboard');
        }

        if ($user->isManagement()) {
            return redirect()->route('management.dashboard');
        }

        if ($user->isUser() || $user->role === null) {
            return redirect()->route('user.dashboard');
        }

        return redirect()->route('user.dashboard');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/notification-preferences', [ProfileController::class, 'updateNotificationPreferences'])->name('profile.notification-preferences');
    Route::get('/faq', [FaqController::class, 'index'])->name('faq.index');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::post('/impersonate/{user}', [UserController::class, 'impersonate'])->name('impersonate');
    Route::post('/leave-impersonation', [UserController::class, 'leaveImpersonation'])->name('leave-impersonation');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::get('/facilities/{facility}/report', function (Facility $facility) {
        abort_unless(Auth::user()?->isUser() || Auth::user()?->isGuru() || Auth::user()?->isSuperAdmin(), 403);

        return redirect()->route(Auth::user()?->isSuperAdmin() ? 'admin.complaints.create' : (Auth::user()?->isGuru() ? 'guru.complaints.create' : 'user.complaints.create'), [
            'sarana_id' => $facility->id,
        ]);
    })->name('facilities.report');

    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [ComplaintController::class, 'store'])
        ->middleware('throttle:complaints')
        ->name('complaints.store');
    Route::get('/complaints/{complaint}/photo', [ComplaintController::class, 'photo'])->name('complaints.photo');
    Route::get('/complaint-attachments/{attachment}', [ComplaintController::class, 'attachment'])->name('complaints.attachments.show');
    Route::get('/complaints/{complaint}/after-photo', [ComplaintController::class, 'afterPhoto'])->name('complaints.after-photo');
    Route::post('/complaints/{complaint}/confirm-completion', [ComplaintController::class, 'confirmCompletion'])->name('complaints.confirm-completion');
    Route::post('/complaints/{complaint}/reopen', [ComplaintController::class, 'reopen'])->name('complaints.reopen');
    Route::post('/complaints/{complaint}/rating', [ComplaintController::class, 'rate'])->name('complaints.rating');
    Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/complaints/{complaint}/response', [ComplaintController::class, 'storeResponse'])->name('complaints.response');
    Route::put('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('complaints.updateStatus');
    Route::patch('/complaints/{complaint}/technician', [TechnicianController::class, 'assign'])->name('complaints.technician');
});

Route::middleware(['auth', EnsureActiveUser::class, RequirePasswordChange::class, 'throttle:authenticated', 'role:super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    Route::get('/maintenance', [FacilityMaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/maintenance/create', [FacilityMaintenanceController::class, 'create'])->name('maintenance.create');
    Route::post('/maintenance', [FacilityMaintenanceController::class, 'store'])->name('maintenance.store');
    Route::get('/maintenance/{plan}/edit', [FacilityMaintenanceController::class, 'edit'])->name('maintenance.edit');
    Route::put('/maintenance/{plan}', [FacilityMaintenanceController::class, 'update'])->name('maintenance.update');
    Route::post('/maintenance/{plan}/complete', [FacilityMaintenanceController::class, 'complete'])->name('maintenance.complete');
    Route::get('/users/import', [UserImportController::class, 'create'])->name('users.import');
    Route::get('/users/import/template', [UserImportController::class, 'template'])->name('users.import.template');
    Route::post('/users/import', [UserImportController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('users.import.store');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/students', [UserController::class, 'students'])->name('students.index');
    Route::get('/students/create', [UserController::class, 'createStudent'])->name('students.create');
    Route::post('/students', [UserController::class, 'storeStudent'])->name('students.store');
    Route::get('/students/{user}', [UserController::class, 'showStudent'])->name('students.show');
    Route::get('/students/{user}/edit', [UserController::class, 'editStudent'])->name('students.edit');
    Route::put('/students/{user}', [UserController::class, 'updateStudent'])->name('students.update');
    Route::delete('/students/{user}', [UserController::class, 'destroyStudent'])->name('students.destroy');
    Route::post('/students/{user}/toggle-status', [UserController::class, 'toggleStudentStatus'])->name('students.toggle-status');
    Route::post('/students/{user}/reset-password', [UserController::class, 'resetStudentPassword'])->name('students.reset-password');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::get('/activities', [DashboardController::class, 'activities'])->name('activities.index');
    Route::get('/reports', [DashboardController::class, 'reports'])->middleware('throttle:reports')->name('reports.index');
    Route::get('/reports/pdf', [DashboardController::class, 'downloadReports'])->middleware('throttle:reports')->name('reports.pdf');
    Route::get('/reports/excel', [DashboardController::class, 'exportReportsExcel'])->middleware('throttle:reports')->name('reports.excel');
    Route::get('/facilities/export', [FacilityController::class, 'export'])->name('facilities.export');
    Route::get('/facilities/{facility}/qr', [FacilityController::class, 'qrCode'])->name('facilities.qr');
    Route::post('/facilities/import', [FacilityController::class, 'import'])->name('facilities.import');
    Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');
    Route::post('/faqs', [FaqController::class, 'store'])->name('faqs.store');
    Route::get('/technicians/{user}/availability', [TechnicianAvailabilityController::class, 'index'])->name('technicians.availability');
    Route::put('/technicians/{user}/availability', [TechnicianAvailabilityController::class, 'update'])->name('technicians.availability.update');
    Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
    Route::post('/work-orders/{workOrder}/spare-parts', [SparePartController::class, 'storeUsage'])->name('work-orders.spare-parts.store');
    Route::get('/spare-parts', [SparePartController::class, 'index'])->name('spare-parts.index');
    Route::post('/spare-parts', [SparePartController::class, 'store'])->name('spare-parts.store');
    Route::post('/spare-parts/{sparePart}/receive', [SparePartController::class, 'receive'])->name('spare-parts.receive');
    Route::get('/work-orders/{workOrder}/print', [ReportController::class, 'workOrderPrint'])->middleware('throttle:reports')->name('work-orders.print');
    Route::get('/work-orders/{workOrder}/pdf', [ReportController::class, 'workOrderPdf'])->middleware('throttle:reports')->name('work-orders.pdf');
    Route::get('/work-orders/{workOrder}/excel', [ReportController::class, 'workOrderExcel'])->middleware('throttle:reports')->name('work-orders.excel');
    Route::get('/budget-requests', [RepairCostController::class, 'index'])->name('budget-requests.index');
    Route::get('/budgets', [AnnualBudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [AnnualBudgetController::class, 'store'])->name('budgets.store');
    Route::get('/procurement', [ProcurementController::class, 'index'])->name('procurement.index');
    Route::post('/procurement/vendors', [ProcurementController::class, 'storeVendor'])->name('procurement.vendors.store');
    Route::get('/procurement/vendors/{vendor}', [ProcurementController::class, 'showVendor'])->name('procurement.vendors.show');
    Route::put('/procurement/vendors/{vendor}', [ProcurementController::class, 'updateVendor'])->name('procurement.vendors.update');
    Route::delete('/procurement/vendors/{vendor}', [ProcurementController::class, 'destroyVendor'])->name('procurement.vendors.destroy');
    Route::post('/procurement', [ProcurementController::class, 'storeRecord'])->name('procurement.store');
    Route::get('/procurement/{record}/edit', [ProcurementController::class, 'editRecord'])->name('procurement.edit');
    Route::put('/procurement/{record}', [ProcurementController::class, 'updateRecord'])->name('procurement.update');
    Route::delete('/procurement/{record}', [ProcurementController::class, 'destroyRecord'])->name('procurement.destroy');
    Route::get('/work-orders/{workOrder}/budget-requests/create', [RepairCostController::class, 'create'])->name('budget-requests.create');
    Route::post('/work-orders/{workOrder}/budget-requests', [RepairCostController::class, 'store'])->name('budget-requests.store');
    Route::get('/budget-requests/print', [ReportController::class, 'budgetPrint'])->middleware('throttle:reports')->name('budget-requests.print');
    Route::get('/budget-requests/pdf', [ReportController::class, 'budgetPdf'])->middleware('throttle:reports')->name('budget-requests.pdf');
    Route::get('/budget-requests/excel', [ReportController::class, 'budgetExcel'])->middleware('throttle:reports')->name('budget-requests.excel');
    Route::get('/facilities/{facility}/history/print', [ReportController::class, 'assetHistoryPrint'])->middleware('throttle:reports')->name('facilities.history.print');
    Route::get('/facilities/{facility}/history/pdf', [ReportController::class, 'assetHistoryPdf'])->middleware('throttle:reports')->name('facilities.history.pdf');
    Route::get('/facilities/{facility}/history/excel', [ReportController::class, 'assetHistoryExcel'])->middleware('throttle:reports')->name('facilities.history.excel');
    Route::get('/dispatcher', [DispatcherController::class, 'index'])->name('dispatcher.index');
    Route::patch('/dispatcher/{complaint}/verify', [DispatcherController::class, 'verify'])->name('dispatcher.verify');
    Route::post('/dispatcher/bulk', [DispatcherController::class, 'bulkVerify'])->name('dispatcher.bulk');
    Route::get('/technicians', [TechnicianController::class, 'index'])->name('technicians.index');
    Route::get('/technicians/{user}/dashboard', [TechnicianController::class, 'monitorDashboard'])->name('technicians.dashboard');
    Route::put('/technicians/{user}/complaints/{complaint}/status', [TechnicianController::class, 'monitorUpdateStatus'])->name('technicians.complaints.status');
    Route::get('/technicians/{user}/report.pdf', [TechnicianController::class, 'downloadTechnicianReport'])->middleware('throttle:reports')->name('technicians.report.pdf');
    Route::post('/technicians', [TechnicianController::class, 'store'])->name('technicians.store');
    Route::get('/technicians/{user}/edit', [TechnicianController::class, 'edit'])->name('technicians.edit');
    Route::put('/technicians/{user}', [TechnicianController::class, 'update'])->name('technicians.update');
    Route::post('/technicians/{user}/toggle-status', [TechnicianController::class, 'toggleStatus'])->name('technicians.toggle-status');
    Route::delete('/technicians/{user}', [TechnicianController::class, 'destroy'])->name('technicians.destroy');
    Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [ComplaintController::class, 'store'])
        ->middleware('throttle:complaints')
        ->name('complaints.store');
    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::delete('/complaints/{complaint}', [ComplaintController::class, 'destroy'])->name('complaints.destroy');
    Route::patch('/complaints/{complaint}/technician', [TechnicianController::class, 'assign'])->name('complaints.technician');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('categories.show');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/facilities', [FacilityController::class, 'index'])->name('facilities.index');
    Route::get('/facilities/create', [FacilityController::class, 'create'])->name('facilities.create');
    Route::post('/facilities', [FacilityController::class, 'store'])->name('facilities.store');
    Route::get('/facilities/{facility}/edit', [FacilityController::class, 'edit'])->name('facilities.edit');
    Route::get('/facilities/{facility}', [FacilityController::class, 'show'])->name('facilities.show');
    Route::put('/facilities/{facility}', [FacilityController::class, 'update'])->name('facilities.update');
    Route::delete('/facilities/{facility}', [FacilityController::class, 'destroy'])->name('facilities.destroy');
});

Route::middleware(['auth', EnsureActiveUser::class, RequirePasswordChange::class, 'throttle:authenticated', 'role:admin_pengaduan'])->prefix('complaint-admin')->name('complaint-admin.')->group(function () {
    Route::get('/dashboard', [DispatcherController::class, 'index'])->name('dashboard');
    Route::get('/maintenance', [FacilityMaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/maintenance/create', [FacilityMaintenanceController::class, 'create'])->name('maintenance.create');
    Route::post('/maintenance', [FacilityMaintenanceController::class, 'store'])->name('maintenance.store');
    Route::get('/maintenance/{plan}/edit', [FacilityMaintenanceController::class, 'edit'])->name('maintenance.edit');
    Route::put('/maintenance/{plan}', [FacilityMaintenanceController::class, 'update'])->name('maintenance.update');
    Route::post('/maintenance/{plan}/complete', [FacilityMaintenanceController::class, 'complete'])->name('maintenance.complete');
    Route::get('/dispatcher', [DispatcherController::class, 'index'])->name('dispatcher.index');
    Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');
    Route::post('/faqs', [FaqController::class, 'store'])->name('faqs.store');
    Route::get('/budgets', [AnnualBudgetController::class, 'index'])->name('budgets.index');
    Route::patch('/dispatcher/{complaint}/verify', [DispatcherController::class, 'verify'])->name('dispatcher.verify');
    Route::post('/dispatcher/bulk', [DispatcherController::class, 'bulkVerify'])->name('dispatcher.bulk');
    Route::get('/reports', [DashboardController::class, 'reports'])->middleware('throttle:reports')->name('reports.index');
    Route::get('/reports/pdf', [DashboardController::class, 'downloadReports'])->middleware('throttle:reports')->name('reports.pdf');
    Route::get('/reports/excel', [DashboardController::class, 'exportReportsExcel'])->middleware('throttle:reports')->name('reports.excel');
    Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
    Route::post('/work-orders/{workOrder}/spare-parts', [SparePartController::class, 'storeUsage'])->name('work-orders.spare-parts.store');
    Route::get('/spare-parts', [SparePartController::class, 'index'])->name('spare-parts.index');
    Route::post('/spare-parts', [SparePartController::class, 'store'])->name('spare-parts.store');
    Route::post('/spare-parts/{sparePart}/receive', [SparePartController::class, 'receive'])->name('spare-parts.receive');
    Route::get('/work-orders/{workOrder}/print', [ReportController::class, 'workOrderPrint'])->middleware('throttle:reports')->name('work-orders.print');
    Route::get('/work-orders/{workOrder}/pdf', [ReportController::class, 'workOrderPdf'])->middleware('throttle:reports')->name('work-orders.pdf');
    Route::get('/work-orders/{workOrder}/excel', [ReportController::class, 'workOrderExcel'])->middleware('throttle:reports')->name('work-orders.excel');
    Route::get('/budget-requests', [RepairCostController::class, 'index'])->name('budget-requests.index');
    Route::get('/work-orders/{workOrder}/budget-requests/create', [RepairCostController::class, 'create'])->name('budget-requests.create');
    Route::post('/work-orders/{workOrder}/budget-requests', [RepairCostController::class, 'store'])->name('budget-requests.store');
    Route::get('/budget-requests/print', [ReportController::class, 'budgetPrint'])->middleware('throttle:reports')->name('budget-requests.print');
    Route::get('/budget-requests/pdf', [ReportController::class, 'budgetPdf'])->middleware('throttle:reports')->name('budget-requests.pdf');
    Route::get('/budget-requests/excel', [ReportController::class, 'budgetExcel'])->middleware('throttle:reports')->name('budget-requests.excel');
    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/complaints/{complaint}/response', [ComplaintController::class, 'storeResponse'])->name('complaints.response');
    Route::put('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('complaints.updateStatus');
    Route::patch('/complaints/{complaint}/technician', [TechnicianController::class, 'assign'])->name('complaints.technician');
});

Route::middleware(['auth', EnsureActiveUser::class, RequirePasswordChange::class, 'throttle:authenticated', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'guru'])->name('dashboard');
    Route::get('/technicians', [TechnicianController::class, 'index'])->name('technicians.index');
    Route::post('/technicians', [TechnicianController::class, 'store'])->name('technicians.store');
    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [ComplaintController::class, 'store'])
        ->middleware('throttle:complaints')
        ->name('complaints.store');
    Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::get('/students', [UserController::class, 'students'])->name('students.index');
    Route::get('/students/create', [UserController::class, 'createStudent'])->name('students.create');
    Route::post('/students', [UserController::class, 'storeStudent'])->name('students.store');
    Route::get('/students/{user}', [UserController::class, 'showStudent'])->name('students.show');
    Route::get('/students/{user}/edit', [UserController::class, 'editStudent'])->name('students.edit');
    Route::put('/students/{user}', [UserController::class, 'updateStudent'])->name('students.update');
    Route::delete('/students/{user}', [UserController::class, 'destroyStudent'])->name('students.destroy');
    Route::post('/students/{user}/toggle-status', [UserController::class, 'toggleStudentStatus'])->name('students.toggle-status');
    Route::post('/students/{user}/reset-password', [UserController::class, 'resetStudentPassword'])->name('students.reset-password');
    Route::get('/facilities', [FacilityController::class, 'index'])->name('facilities.index');
    Route::get('/facilities/create', [FacilityController::class, 'create'])->name('facilities.create');
    Route::post('/facilities', [FacilityController::class, 'store'])->name('facilities.store');
    Route::get('/facilities/{facility}/edit', [FacilityController::class, 'edit'])->name('facilities.edit');
    Route::get('/facilities/{facility}', [FacilityController::class, 'show'])->name('facilities.show');
    Route::put('/facilities/{facility}', [FacilityController::class, 'update'])->name('facilities.update');
    Route::delete('/facilities/{facility}', [FacilityController::class, 'destroy'])->name('facilities.destroy');
    Route::get('/reports', [DashboardController::class, 'reports'])->middleware('throttle:reports')->name('reports.index');
    Route::get('/reports/pdf', [DashboardController::class, 'downloadReports'])->middleware('throttle:reports')->name('reports.pdf');
});

Route::middleware(['auth', EnsureActiveUser::class, RequirePasswordChange::class, 'throttle:authenticated', 'role:bendahara,wakasek,kasek'])->prefix('management')->name('management.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'management'])->name('dashboard');
    Route::get('/maintenance', [FacilityMaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/reports', [DashboardController::class, 'reports'])->middleware('throttle:reports')->name('reports.index');
    Route::get('/reports/pdf', [DashboardController::class, 'downloadReports'])->middleware('throttle:reports')->name('reports.pdf');
    Route::get('/reports/excel', [DashboardController::class, 'exportReportsExcel'])->middleware('throttle:reports')->name('reports.excel');
    Route::get('/budgets', [AnnualBudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [AnnualBudgetController::class, 'store'])->name('budgets.store');
    Route::get('/procurement', [ProcurementController::class, 'index'])->name('procurement.index');
    Route::post('/procurement/vendors', [ProcurementController::class, 'storeVendor'])->name('procurement.vendors.store');
    Route::get('/procurement/vendors/{vendor}', [ProcurementController::class, 'showVendor'])->name('procurement.vendors.show');
    Route::put('/procurement/vendors/{vendor}', [ProcurementController::class, 'updateVendor'])->name('procurement.vendors.update');
    Route::delete('/procurement/vendors/{vendor}', [ProcurementController::class, 'destroyVendor'])->name('procurement.vendors.destroy');
    Route::post('/procurement', [ProcurementController::class, 'storeRecord'])->name('procurement.store');
    Route::get('/procurement/{record}/edit', [ProcurementController::class, 'editRecord'])->name('procurement.edit');
    Route::put('/procurement/{record}', [ProcurementController::class, 'updateRecord'])->name('procurement.update');
    Route::delete('/procurement/{record}', [ProcurementController::class, 'destroyRecord'])->name('procurement.destroy');
    Route::get('/budget-requests', [RepairCostController::class, 'index'])->name('budget-requests.index');
    Route::get('/budget-requests/print', [ReportController::class, 'budgetPrint'])->middleware('throttle:reports')->name('budget-requests.print');
    Route::get('/budget-requests/pdf', [ReportController::class, 'budgetPdf'])->middleware('throttle:reports')->name('budget-requests.pdf');
    Route::get('/budget-requests/excel', [ReportController::class, 'budgetExcel'])->middleware('throttle:reports')->name('budget-requests.excel');
    Route::patch('/budget-requests/{repairCostRequest}/verify', [RepairCostController::class, 'verify'])->name('budget-requests.verify');
    Route::patch('/budget-requests/{repairCostRequest}/approve', [RepairCostController::class, 'approve'])->name('budget-requests.approve');
    Route::patch('/budget-requests/{repairCostRequest}/disburse', [RepairCostController::class, 'disburse'])->name('budget-requests.disburse');
    Route::get('/budget-requests/{repairCostRequest}/receipt', [RepairCostController::class, 'receipt'])->name('budget-requests.receipt');
    Route::get('/facilities/{facility}/history/print', [ReportController::class, 'assetHistoryPrint'])->middleware('throttle:reports')->name('facilities.history.print');
    Route::get('/facilities/{facility}/history/pdf', [ReportController::class, 'assetHistoryPdf'])->middleware('throttle:reports')->name('facilities.history.pdf');
    Route::get('/facilities/{facility}/history/excel', [ReportController::class, 'assetHistoryExcel'])->middleware('throttle:reports')->name('facilities.history.excel');
});

Route::middleware(['auth', EnsureActiveUser::class, RequirePasswordChange::class, 'throttle:authenticated', 'role:teknisi,super_admin'])->prefix('teknisi')->name('teknisi.')->group(function () {
    Route::get('/dashboard', [TechnicianController::class, 'dashboard'])->name('dashboard');
    Route::get('/maintenance', [FacilityMaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/availability', [TechnicianAvailabilityController::class, 'index'])->name('availability.index');
    Route::put('/availability', [TechnicianAvailabilityController::class, 'update'])->name('availability.update');
    Route::post('/maintenance/{plan}/complete', [FacilityMaintenanceController::class, 'complete'])->name('maintenance.complete');
    Route::get('/report.pdf', [TechnicianController::class, 'downloadMyReport'])->middleware('throttle:reports')->name('report.pdf');
    Route::put('/complaints/{complaint}/status', [TechnicianController::class, 'updateStatus'])->name('complaints.status');
    Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
    Route::patch('/work-orders/{workOrder}/checklist/{item}', [WorkOrderController::class, 'updateChecklist'])->name('work-orders.checklist');
    Route::post('/work-orders/{workOrder}/spare-parts', [SparePartController::class, 'storeUsage'])->name('work-orders.spare-parts.store');
    Route::get('/work-orders/{workOrder}/print', [ReportController::class, 'workOrderPrint'])->middleware('throttle:reports')->name('work-orders.print');
    Route::get('/work-orders/{workOrder}/pdf', [ReportController::class, 'workOrderPdf'])->middleware('throttle:reports')->name('work-orders.pdf');
    Route::get('/work-orders/{workOrder}/excel', [ReportController::class, 'workOrderExcel'])->middleware('throttle:reports')->name('work-orders.excel');
    Route::get('/budget-requests', [RepairCostController::class, 'index'])->name('budget-requests.index');
    Route::get('/work-orders/{workOrder}/budget-requests/create', [RepairCostController::class, 'create'])->name('budget-requests.create');
    Route::post('/work-orders/{workOrder}/budget-requests', [RepairCostController::class, 'store'])->name('budget-requests.store');
    Route::get('/facilities/{facility}/history/print', [ReportController::class, 'assetHistoryPrint'])->middleware('throttle:reports')->name('facilities.history.print');
    Route::get('/facilities/{facility}/history/pdf', [ReportController::class, 'assetHistoryPdf'])->middleware('throttle:reports')->name('facilities.history.pdf');
    Route::get('/facilities/{facility}/history/excel', [ReportController::class, 'assetHistoryExcel'])->middleware('throttle:reports')->name('facilities.history.excel');
});

Route::middleware(['auth', EnsureActiveUser::class, RequirePasswordChange::class, 'throttle:authenticated', 'role:user,super_admin'])->prefix('user')->name('user.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'user'])->name('dashboard');
    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [ComplaintController::class, 'store'])
        ->middleware('throttle:complaints')
        ->name('complaints.store');
    Route::get('/complaints/{complaint}/edit', [ComplaintController::class, 'edit'])->name('complaints.edit');
    Route::put('/complaints/{complaint}', [ComplaintController::class, 'updateOwn'])->name('complaints.update');
    Route::delete('/complaints/{complaint}', [ComplaintController::class, 'cancel'])->name('complaints.destroy');
    Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
});

require __DIR__.'/auth.php';

use Illuminate\Support\Facades\Storage;

Route::get('/storage/{path}', function (string $path) {
    if (Storage::disk('public')->exists($path)) {
        return Storage::disk('public')->response($path);
    }

    abort_unless(Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->response($path);
})->where('path', '.*');
