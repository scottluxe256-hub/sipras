<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:aktif,nonaktif,inactive'],
            'role' => ['nullable', Rule::in(array_keys(User::ROLE_OPTIONS))],
        ]);
        $users = User::query()
            ->when($filters['role'] ?? null, function ($query, string $role) {
                $matchingRoles = match ($role) {
                    'admin' => ['admin', 'super_admin'],
                    'user' => ['user', 'siswa'],
                    default => [$role],
                };

                return $query->whereIn('role', $matchingRoles);
            })
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('nis', 'like', '%'.$search.'%')->orWhere('nisn', 'like', '%'.$search.'%')->orWhere('nip', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters, 'roles' => User::ROLE_OPTIONS]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User, 'mode' => 'create', 'roles' => User::ROLE_OPTIONS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(array_keys(User::ROLE_OPTIONS))],
            'nis' => ['required_if:role,user', 'nullable', 'string', 'max:10', Rule::unique('users', 'nis'), Rule::unique('users', 'nisn')],
            'nisn' => ['nullable', 'digits:10', Rule::unique('users', 'nisn')],
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')],
            'class' => ['nullable', 'string', 'max:50'],
            'major' => ['nullable', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'digits_between:10,13'],
            'password' => ['required', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nis' => $validated['nis'],
            'nisn' => $validated['nisn'] ?? null,
            'nip' => $validated['nip'] ?? null,
            'class' => $validated['class'] ?? null,
            'major' => $validated['major'] ?? null,
            'position' => $validated['position'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'status' => 'aktif',
            'password' => Hash::make($validated['password']),
            'must_change_password' => true,
        ]);

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menambahkan akun '.$user->displayRole().': '.$user->name,
            'referensi' => $user->id,
        ]);

        $this->notifyRoles(['admin', 'super_admin', 'admin_pengaduan'], 'Akun baru', $user->name.' telah ditambahkan sebagai '.$user->displayRole().'.');

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        abort_if($user->isSuperAdmin(), 404);

        return view('admin.users.form', ['user' => $user, 'mode' => 'edit']);
    }

    public function show(User $user): View
    {
        abort_if($user->isSuperAdmin(), 404);

        return view('users.show', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isSuperAdmin(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'nis' => [$user->isUser() ? 'required' : 'nullable', 'string', 'max:10', Rule::unique('users', 'nis')->ignore($user->id), Rule::unique('users', 'nisn')->ignore($user->id)],
            'nisn' => ['nullable', 'digits:10', Rule::unique('users', 'nisn')->ignore($user->id)],
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user->id)],
            'class' => ['nullable', 'string', 'max:50'],
            'major' => ['nullable', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'digits_between:10,13'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nis' => $validated['nis'] ?? null,
            'nisn' => $validated['nisn'] ?? null,
            'nip' => $validated['nip'] ?? null,
            'class' => $validated['class'] ?? null,
            'major' => $validated['major'] ?? null,
            'position' => $validated['position'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Mengedit akun pengguna: '.$user->name,
            'referensi' => $user->id,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->isSuperAdmin(), 404);
        abort_if($user->id === Auth::id(), 403);

        if ($user->complaints()->exists() || $user->assignedComplaints()->exists() || $user->workOrders()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena memiliki riwayat pengaduan atau pekerjaan.');
        }

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menghapus pengguna',
            'referensi' => $user->id,
        ]);

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil dihapus.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        abort_if($user->isSuperAdmin(), 404);
        abort_if($user->id === Auth::id(), 403);
        $user->status = $user->status === 'aktif' ? 'nonaktif' : 'aktif';
        $user->save();

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => $user->status === 'aktif' ? 'Mengaktifkan akun pengguna' : 'Menonaktifkan akun pengguna',
            'referensi' => $user->id,
        ]);

        return back()->with('success', 'Status pengguna berhasil diperbarui.');
    }

    public function resetPassword(User $user): RedirectResponse
    {
        abort_if($user->isSuperAdmin(), 404);

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'Tautan reset password telah dikirim ke email pengguna.');
        }

        return back()->withErrors(['email' => __($status)]);
    }

    public function impersonate(User $user): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);
        abort_unless($user->isUser() || $user->isGuru() || $user->isTechnician(), 404);
        abort_unless($user->isActive(), 403);

        $superAdminId = Auth::id();
        session(['super_admin_original_id' => $superAdminId, 'impersonated_user_id' => $user->id]);
        Auth::login($user);
        request()->session()->regenerate();

        Activity::create([
            'user_id' => $superAdminId,
            'aktivitas' => 'Admin masuk sebagai '.$user->displayRole().': '.$user->name,
            'referensi' => $user->id,
        ]);

        $dashboardRoute = match (true) {
            $user->isTechnician() => 'teknisi.dashboard',
            $user->isGuru() => 'guru.dashboard',
            default => 'user.dashboard',
        };

        return redirect()->route($dashboardRoute)->with('success', 'Anda sedang masuk sebagai '.$user->displayRole().'.');
    }

    public function leaveImpersonation(): RedirectResponse
    {
        $originalId = session('super_admin_original_id');

        if ($originalId) {
            $originalAdmin = User::query()->findOrFail($originalId);
            abort_unless($originalAdmin->isSuperAdmin(), 403);
            Auth::login($originalAdmin);
            session()->forget(['super_admin_original_id', 'impersonated_user_id']);
            request()->session()->regenerate();

            return redirect()->route('admin.dashboard')->with('success', 'Kembali ke dashboard Super Admin.');
        }

        return redirect()->route('admin.dashboard');
    }

    public function students(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:aktif,nonaktif,inactive'],
        ]);
        $students = User::whereIn('role', ['user', 'siswa', 'guru'])
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('nis', 'like', '%'.$search.'%')->orWhere('nisn', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();
        $view = Auth::user()?->isGuru() ? 'guru.students.index' : 'admin.students.index';

        return view($view, compact('students', 'filters'));
    }

    public function showStudent(User $user): View
    {
        abort_unless($user->isUser(), 404);

        return view('users.show', ['user' => $user]);
    }

    public function createStudent(): View
    {
        $layout = Auth::user()?->isSuperAdmin() ? 'layouts.admin' : 'layouts.guru';

        return view('guru.students.form', ['user' => new User, 'mode' => 'create', 'layout' => $layout]);
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,NULL,id,deleted_at,NULL'],
            'nis' => ['required', 'string', 'max:10', Rule::unique('users', 'nis'), Rule::unique('users', 'nisn')],
            'nisn' => ['nullable', 'required_without:nis', 'digits:10', Rule::unique('users', 'nisn'), Rule::unique('users', 'nis')],
            'class' => ['required', 'string', 'max:50'],
            'major' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'digits_between:10,13'],
            'password' => ['required', 'min:8'],
        ]);

        $student = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'nis' => $request->string('nis')->toString(),
            'nisn' => $request->nisn,
            'class' => $request->class,
            'major' => $request->major,
            'phone' => $request->phone,
            'role' => 'user',
            'status' => 'aktif',
            'password' => Hash::make($request->password),
        ]);

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menambahkan Siswa: '.$student->name,
            'referensi' => $student->id,
        ]);

        $this->notifyRoles(['admin', 'super_admin', 'admin_pengaduan'], 'Pengguna baru', $student->name.' telah ditambahkan.');

        return redirect()->route($this->studentRoute('index'))->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function editStudent(User $user): View
    {
        abort_unless($user->isUser(), 404);

        $layout = Auth::user()?->isSuperAdmin() ? 'layouts.admin' : 'layouts.guru';

        return view('guru.students.form', ['user' => $user, 'mode' => 'edit', 'layout' => $layout]);
    }

    public function updateStudent(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isUser(), 404);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$user->id.',id,deleted_at,NULL'],
            'nis' => ['required', 'string', 'max:10', Rule::unique('users', 'nis')->ignore($user->id), Rule::unique('users', 'nisn')->ignore($user->id)],
            'nisn' => ['nullable', 'required_without:nis', 'digits:10', Rule::unique('users', 'nisn')->ignore($user->id), Rule::unique('users', 'nis')->ignore($user->id)],
            'class' => ['required', 'string', 'max:50'],
            'major' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'digits_between:10,13'],
        ]);

        $user->update($request->only(['name', 'email', 'nis', 'nisn', 'class', 'major', 'phone']));

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Mengedit Siswa: '.$user->name,
            'referensi' => $user->id,
        ]);

        return redirect()->route($this->studentRoute('index'))->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroyStudent(User $user): RedirectResponse
    {
        abort_unless($user->isUser(), 404);

        if ($user->complaints()->exists()) {
            return back()->with('error', 'Siswa tidak dapat dihapus karena memiliki riwayat pengaduan.');
        }

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menghapus data siswa',
            'referensi' => $user->id,
        ]);

        $user->delete();

        return redirect()->route($this->studentRoute('index'))->with('success', 'Siswa berhasil dihapus.');
    }

    public function toggleStudentStatus(User $user): RedirectResponse
    {
        abort_unless($user->isUser(), 404);

        $user->status = $user->isActive() ? 'nonaktif' : 'aktif';
        $user->save();

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => $user->isActive() ? 'Mengaktifkan Siswa' : 'Menonaktifkan Siswa',
            'referensi' => $user->id,
        ]);

        return back()->with('success', 'Status siswa berhasil diperbarui.');
    }

    public function resetStudentPassword(User $user): RedirectResponse
    {
        abort_unless($user->isUser(), 404);

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'Tautan reset password telah dikirim ke email siswa.');
        }

        return back()->withErrors(['email' => __($status)]);
    }

    private function studentRoute(string $action): string
    {
        return Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin() ? 'admin.students.'.$action : 'guru.students.'.$action;
    }

    private function notifyRoles(array $roles, string $title, string $message): void
    {
        User::whereIn('role', $roles)
            ->where('status', 'aktif')
            ->each(function (User $recipient) use ($title, $message): void {
                Notification::create([
                    'user_id' => $recipient->id,
                    'judul' => $title,
                    'pesan' => $message,
                ]);
            });
    }
}
