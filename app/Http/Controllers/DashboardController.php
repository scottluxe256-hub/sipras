<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AnnualBudget;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\ProcurementRecord;
use App\Models\Rating;
use App\Models\RepairCostRequest;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function admin(Request $request): View
    {
        $filters = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $scopeComplaints = function (Builder $query) use ($filters): void {
            if (! empty($filters['dari'])) {
                $query->whereDate('created_at', '>=', $filters['dari']);
            }

            if (! empty($filters['sampai'])) {
                $query->whereDate('created_at', '<=', $filters['sampai']);
            }
        };

        $openComplaintStatuses = ['menunggu', 'diverifikasi', 'diproses'];
        $stats = [
            'totalPengguna' => User::whereIn('role', ['user', 'guru', 'siswa'])->count(),
            'totalTeknisi' => User::where('role', 'teknisi')->count(),
            'totalPengaduan' => Complaint::query()->tap($scopeComplaints)->count(),
            'baru' => Complaint::query()->tap($scopeComplaints)->where('status', 'menunggu')->count(),
            'diverifikasi' => Complaint::query()->tap($scopeComplaints)->where('status', 'diverifikasi')->count(),
            'diproses' => Complaint::query()->tap($scopeComplaints)->where('status', 'diproses')->count(),
            'selesai' => Complaint::query()->tap($scopeComplaints)->where('status', 'selesai')->count(),
            'ditolak' => Complaint::query()->tap($scopeComplaints)->where('status', 'ditolak')->count(),
            'totalSarana' => Facility::count(),
            'slaTerlewati' => Complaint::query()
                ->tap($scopeComplaints)
                ->whereNotNull('sla_deadline')
                ->where('sla_deadline', '<', now())
                ->whereIn('status', ['diverifikasi', 'diproses'])
                ->count(),
            'belumDitugaskan' => Complaint::query()
                ->tap($scopeComplaints)
                ->whereIn('status', ['diverifikasi', 'diproses'])
                ->whereNull('technician_id')
                ->count(),
            'rataPenyelesaianJam' => $this->averageResolutionHours(),
        ];

        $complaints = Complaint::with(['user', 'category', 'facility'])
            ->tap($scopeComplaints)
            ->latest()
            ->take(8)
            ->get();
        $attentionComplaints = Complaint::query()
            ->with(['user:id,name', 'technician:id,name'])
            ->tap($scopeComplaints)
            ->whereIn('status', $openComplaintStatuses)
            ->where(function ($query): void {
                $query->where(function ($query): void {
                    $query->whereIn('status', ['diverifikasi', 'diproses'])
                        ->whereNull('technician_id');
                })->orWhere(function ($query): void {
                    $query->whereNotNull('sla_deadline')
                        ->where('sla_deadline', '<', now())
                        ->whereIn('status', ['diverifikasi', 'diproses']);
                })->orWhere('updated_at', '<=', now()->subDays(3));
            })
            ->orderByRaw('CASE WHEN sla_deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sla_deadline')
            ->oldest('updated_at')
            ->limit(8)
            ->get();
        $activities = Activity::with('user')->latest()->take(8)->get();
        $users = User::latest()->take(6)->get();

        $counts = (object) [
            'total' => Complaint::count(),
            'menunggu' => Complaint::where('status', 'menunggu')->count(),
            'diverifikasi' => Complaint::where('status', 'diverifikasi')->count(),
            'diproses' => Complaint::where('status', 'diproses')->count(),
            'selesai' => Complaint::where('status', 'selesai')->count(),
            'ditolak' => Complaint::where('status', 'ditolak')->count(),
        ];

        $charts = $this->buildCharts(includeRoles: true);

        return view('admin.dashboard', compact('stats', 'complaints', 'attentionComplaints', 'activities', 'users', 'counts', 'charts', 'filters'));
    }

    public function guru(): View
    {
        $user = Auth::user();

        $complaints = Complaint::with(['user', 'category', 'facility'])
            ->latest()
            ->take(8)
            ->get();

        $ownComplaints = Complaint::with(['category:id,nama', 'facility:id,nama'])
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $attentionQuery = fn () => Complaint::query()
            ->where(function ($query): void {
                $query->where('status', 'menunggu')
                    ->orWhere(function ($query): void {
                        $query->where('status', 'selesai')
                            ->whereNull('completion_confirmed_at');
                    })->orWhere(function ($query): void {
                        $query->whereNotNull('sla_deadline')
                            ->where('sla_deadline', '<', now())
                            ->whereIn('status', ['diverifikasi', 'diproses']);
                    });
            });

        $attentionComplaints = $attentionQuery()
            ->with(['user:id,name', 'technician:id,name'])
            ->orderByRaw('CASE WHEN sla_deadline IS NOT NULL AND sla_deadline < ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('sla_deadline')
            ->limit(8)
            ->get();

        $butuhTindakan = $attentionQuery()->count();
        $slaTerlewati = Complaint::query()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '<', now())
            ->whereIn('status', ['diverifikasi', 'diproses'])
            ->count();
        $rataRating = Rating::query()->avg('stars');

        $stats = [
            'totalTeknisi' => User::where('role', 'teknisi')->count(),
            'totalPengguna' => User::whereIn('role', ['user', 'guru', 'siswa'])->count(),
            'totalPengaduan' => Complaint::count(),
            'baru' => Complaint::where('status', 'menunggu')->count(),
            'diverifikasi' => Complaint::where('status', 'diverifikasi')->count(),
            'diproses' => Complaint::where('status', 'diproses')->count(),
            'selesai' => Complaint::where('status', 'selesai')->count(),
            'ditolak' => Complaint::where('status', 'ditolak')->count(),
            'butuhTindakan' => $butuhTindakan,
            'slaTerlewati' => $slaTerlewati,
            'rataRating' => $rataRating !== null ? round((float) $rataRating, 1) : null,
        ];

        $charts = $this->buildCharts();

        return view('guru.dashboard', compact('stats', 'complaints', 'ownComplaints', 'attentionComplaints', 'user', 'charts'));
    }

    public function user(): View
    {
        $user = Auth::user();
        $complaints = Complaint::where('user_id', $user->id)->latest()->take(6)->get();

        $counts = (object) [
            'total' => Complaint::where('user_id', $user->id)->count(),
            'menunggu' => Complaint::where('user_id', $user->id)->where('status', 'menunggu')->count(),
            'diverifikasi' => Complaint::where('user_id', $user->id)->where('status', 'diverifikasi')->count(),
            'diproses' => Complaint::where('user_id', $user->id)->where('status', 'diproses')->count(),
            'selesai' => Complaint::where('user_id', $user->id)->where('status', 'selesai')->count(),
            'ditolak' => Complaint::where('user_id', $user->id)->where('status', 'ditolak')->count(),
        ];

        $stats = [
            'total' => Complaint::where('user_id', $user->id)->count(),
            'diajukan' => Complaint::where('user_id', $user->id)->where('status', 'menunggu')->count(),
            'diverifikasi' => Complaint::where('user_id', $user->id)->where('status', 'diverifikasi')->count(),
            'diproses' => Complaint::where('user_id', $user->id)->where('status', 'diproses')->count(),
            'selesai' => Complaint::where('user_id', $user->id)->where('status', 'selesai')->count(),
            'ditolak' => Complaint::where('user_id', $user->id)->where('status', 'ditolak')->count(),
        ];

        $charts = $this->buildCharts($user);

        return view('user.dashboard', compact('stats', 'complaints', 'user', 'counts', 'charts'));
    }

    public function management(): View
    {
        $year = (int) now()->year;
        $paguAnggaran = (int) (AnnualBudget::query()->where('year', $year)->value('amount') ?? 0);
        $realisasiAnggaran = (int) ProcurementRecord::query()->whereYear('purchased_at', $year)->sum('amount');
        $serapanPersen = $paguAnggaran > 0
            ? min(100, round(($realisasiAnggaran / $paguAnggaran) * 100, 1))
            : 0;

        $stats = [
            'paguAnggaran' => $paguAnggaran,
            'realisasiAnggaran' => $realisasiAnggaran,
            'serapanPersen' => $serapanPersen,
            'totalPengaduan' => Complaint::count(),
            'menunggu' => Complaint::where('status', 'menunggu')->count(),
            'diproses' => Complaint::where('status', 'diproses')->count(),
            'selesai' => Complaint::where('status', 'selesai')->count(),
            'pengajuanMenunggu' => RepairCostRequest::whereIn('status_pengajuan', ['menunggu', 'diverifikasi'])->count(),
            'pengajuanDisetujui' => RepairCostRequest::where('status_pengajuan', 'disetujui')->count(),
            'slaTerlewati' => Complaint::query()
                ->whereNotNull('sla_deadline')
                ->where('sla_deadline', '<', now())
                ->whereIn('status', ['diverifikasi', 'diproses'])
                ->count(),
            'rataPenyelesaianJam' => $this->averageResolutionHours(),
            'rataRating' => Rating::query()->avg('stars'),
        ];
        $complaints = Complaint::with(['user:id,name', 'category:id,nama', 'facility:id,nama'])
            ->latest()
            ->limit(8)
            ->get();

        $charts = $this->buildCharts();
        $charts['budget'] = [
            'labels' => ['Realisasi', 'Sisa pagu'],
            'values' => [$realisasiAnggaran, max(0, $paguAnggaran - $realisasiAnggaran)],
        ];

        return view('management.dashboard', compact('stats', 'complaints', 'charts', 'year'));
    }

    private function averageResolutionHours(): ?float
    {
$expression = match (DB::connection()->getDriverName()) {
    'mysql' => 'AVG(TIMESTAMPDIFF(SECOND, created_at, completed_at)) / 3600',
    'pgsql' => 'AVG(EXTRACT(EPOCH FROM (completed_at - created_at))) / 3600',
    'sqlite' => 'AVG((julianday(completed_at) - julianday(created_at)) * 24)',
    default => throw new \LogicException('Database driver belum didukung untuk perhitungan durasi penyelesaian.'),
};
        $average = Complaint::query()
            ->where('status', 'selesai')
            ->whereNotNull('completed_at')
            ->selectRaw($expression.' as average_hours')
            ->value('average_hours');

        return $average === null ? null : round((float) $average, 1);
    }

    public function activities(): View
    {
        $activities = Activity::with('user')->latest()->paginate(12);

        return view('admin.activities', compact('activities'));
    }

    public function reports(Request $request): View
    {
        $filters = $this->validateReportFilters($request);
        $query = $this->filteredReports($filters);
        $statusCounts = (clone $query)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $summary = [
            'total' => (clone $query)->count(),
            'menunggu' => (int) ($statusCounts['menunggu'] ?? 0),
            'diverifikasi' => (int) ($statusCounts['diverifikasi'] ?? 0),
            'diproses' => (int) ($statusCounts['diproses'] ?? 0),
            'selesai' => (int) ($statusCounts['selesai'] ?? 0),
            'ditolak' => (int) ($statusCounts['ditolak'] ?? 0),
            'sla_terlewati' => (clone $query)
                ->whereNotNull('sla_deadline')
                ->where('sla_deadline', '<', now())
                ->whereIn('status', ['diverifikasi', 'diproses'])
                ->count(),
        ];
        $printMode = $request->boolean('print');
        $complaints = $printMode
            ? (clone $query)->latest()->get()
            : (clone $query)->latest()->paginate(20)->withQueryString();
        $user = Auth::user();
        $isGuru = $user?->isGuru() ?? false;
        $isManagement = $user?->isManagement() ?? false;
        $isComplaintAdmin = $user?->isComplaintAdmin() ?? false;
        $showExcel = ! $isGuru;
        $layout = $isGuru ? 'layouts.guru' : ($isManagement ? 'layouts.management' : 'layouts.admin');
        $reportPrefix = $isGuru ? 'guru' : ($isManagement ? 'management' : ($isComplaintAdmin ? 'complaint-admin' : 'admin'));
        $reportRoute = $reportPrefix.'.reports.index';
        $pdfRoute = $reportPrefix.'.reports.pdf';
        $excelRoute = $reportPrefix.'.reports.excel';
        $showReportHub = ! $isGuru;
        $showAssetHistoryReports = $user?->isSuperAdmin() || $isManagement;
        $showWorkOrderReports = $user?->isSuperAdmin() || $isComplaintAdmin;
        $showTechnicianReports = $user?->isSuperAdmin() ?? false;
        $facilities = $showAssetHistoryReports
            ? Facility::query()->select(['id', 'nama', 'kode', 'lokasi'])->orderBy('nama')->get()
            : collect();
        $technicians = $showTechnicianReports
            ? User::query()->where('role', 'teknisi')->select(['id', 'name'])->orderBy('name')->get()
            : collect();
        $generatedAt = now();
        $reportLogos = $this->reportLogos();

        // Print uses the same standalone template as the PDF download so the
        // browser's printed output matches the downloaded file exactly.
        if ($printMode) {
            return view('admin.reports.pdf', [
                'complaints' => $complaints,
                'filters' => $filters,
                'summary' => $summary,
                'generatedAt' => $generatedAt,
                'reportLogos' => $reportLogos,
                'printMode' => true,
                'autoPrint' => true,
            ]);
        }

        return view('admin.reports', compact(
            'complaints',
            'filters',
            'summary',
            'printMode',
            'showExcel',
            'excelRoute',
            'layout',
            'reportRoute',
            'reportPrefix',
            'pdfRoute',
            'showReportHub',
            'showAssetHistoryReports',
            'showWorkOrderReports',
            'showTechnicianReports',
            'facilities',
            'technicians',
            'generatedAt',
            'reportLogos',
        ));
    }

    public function downloadReports(Request $request): Response
    {
        $filters = $this->validateReportFilters($request);
        $complaints = $this->filteredReports($filters)->latest()->get();
        $statusCounts = $complaints->countBy('status');
        $summary = [
            'total' => $complaints->count(),
            'menunggu' => (int) ($statusCounts['menunggu'] ?? 0),
            'diverifikasi' => (int) ($statusCounts['diverifikasi'] ?? 0),
            'diproses' => (int) ($statusCounts['diproses'] ?? 0),
            'selesai' => (int) ($statusCounts['selesai'] ?? 0),
            'ditolak' => (int) ($statusCounts['ditolak'] ?? 0),
            'sla_terlewati' => $complaints->filter(fn (Complaint $complaint): bool => $complaint->isSlaOverdue())->count(),
        ];
        $generatedAt = now();
        $reportLogos = $this->reportLogos();

        return Pdf::loadView('admin.reports.pdf', compact('complaints', 'filters', 'summary', 'generatedAt', 'reportLogos'))
            ->setPaper('a4', 'portrait')
            ->download('sipras-laporan-'.$generatedAt->format('Y-m-d-His').'.pdf');
    }

    /**
     * @return array{ifsu: string, yps: string}
     */
    private function reportLogos(): array
    {
        return [
            'ifsu' => $this->inlineReportLogo('ifsu-logo.png'),
            'yps' => $this->inlineReportLogo('yps-logo.png'),
        ];
    }

    private function inlineReportLogo(string $filename): string
    {
        $path = public_path('images/'.$filename);
        $image = file_get_contents($path);

        if ($image === false) {
            throw new \RuntimeException('Logo laporan tidak dapat dibaca: '.$filename);
        }

        return 'data:image/png;base64,'.base64_encode($image);
    }

    public function exportReportsExcel(Request $request): StreamedResponse
    {
        $filters = $this->validateReportFilters($request);
        $complaints = $this->filteredReports($filters)->latest()->get();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Pengaduan');

        $headers = ['No', 'Kode Tiket', 'Tanggal', 'Pelapor', 'Lokasi', 'Kategori', 'Nama Barang', 'Deskripsi Kerusakan', 'Status', 'Prioritas'];
        foreach ($headers as $index => $header) {
            $cell = Coordinate::stringFromColumnIndex($index + 1).'1';
            $sheet->setCellValueExplicit($cell, $header, DataType::TYPE_STRING);
        }

        $sheet->getStyle('A1:J1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:J1')->getFill()->setFillType('solid')->getStartColor()->setRGB('173B70');
        $sheet->freezePane('A2');

        foreach (['A' => 8, 'B' => 24, 'C' => 16, 'D' => 24, 'E' => 28, 'F' => 20, 'G' => 28, 'H' => 42, 'I' => 18, 'J' => 14] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        foreach ($complaints as $index => $complaint) {
            $row = $index + 2;
            $values = [
                $index + 1,
                $complaint->nomor,
                $complaint->created_at?->format('d-m-Y') ?? '-',
                $complaint->user->name ?? '-',
                $complaint->facility?->lokasi ?? $complaint->lokasi,
                $complaint->category->nama ?? '-',
                $complaint->facility?->nama ?? $complaint->judul,
                $complaint->deskripsi,
                $complaint->statusLabel(),
                $complaint->priorityLabel(),
            ];

            foreach ($values as $columnIndex => $value) {
                $cell = Coordinate::stringFromColumnIndex($columnIndex + 1).$row;
                $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
            }
        }

        $sheet->setAutoFilter('A1:J'.max(1, $complaints->count() + 1));
        $generatedAt = now();

        return response()->streamDownload(
            static function () use ($spreadsheet): void {
                try {
                    (new Xlsx($spreadsheet))->save('php://output');
                } finally {
                    $spreadsheet->disconnectWorksheets();
                }
            },
            'sipras-laporan-'.$generatedAt->format('Y-m-d-His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /**
     * @return array{search?: string|null, status?: string|null, tanggal_mulai?: string|null, tanggal_akhir?: string|null}
     */
    private function validateReportFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:menunggu,diverifikasi,diproses,selesai,ditolak'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);
    }

    /**
     * @param  array{search?: string|null, status?: string|null, tanggal_mulai?: string|null, tanggal_akhir?: string|null}  $filters
     */
    private function filteredReports(array $filters): Builder
    {
        return Complaint::query()
            ->with(['user:id,name', 'category:id,nama', 'facility:id,nama'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('nomor', 'like', '%'.$search.'%')
                        ->orWhere('judul', 'like', '%'.$search.'%')
                        ->orWhere('lokasi', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['tanggal_mulai'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['tanggal_akhir'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date));
    }

    private function buildCharts(?User $reporter = null, bool $includeRoles = false): array
    {
        $start = now()->startOfMonth()->subMonths(5);
        $end = now()->endOfMonth();
        $complaints = Complaint::query()->when($reporter, fn (Builder $query) => $query->where('user_id', $reporter->id));

        $statusCounts = (clone $complaints)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statuses = [
            'labels' => ['Diajukan', 'Diverifikasi', 'Diproses', 'Selesai', 'Ditolak'],
            'values' => [
                (int) ($statusCounts['menunggu'] ?? 0),
                (int) ($statusCounts['diverifikasi'] ?? 0),
                (int) ($statusCounts['diproses'] ?? 0),
                (int) ($statusCounts['selesai'] ?? 0),
                (int) ($statusCounts['ditolak'] ?? 0),
            ],
        ];

        $monthlyLabels = [];
        $monthlyValues = [];

        for ($monthOffset = 0; $monthOffset < 6; $monthOffset++) {
            $month = $start->copy()->addMonths($monthOffset);
            $monthlyLabels[] = $month->format('M Y');
            $monthlyValues[] = (clone $complaints)
                ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->count();
        }

        $categoryFilter = function (Builder $query) use ($reporter, $start, $end): void {
            $query->whereBetween('created_at', [$start, $end]);

            if ($reporter) {
                $query->where('user_id', $reporter->id);
            }
        };

        $categoryCounts = Category::query()
            ->whereHas('complaints', $categoryFilter)
            ->withCount(['complaints' => function (Builder $query) use ($categoryFilter): void {
                $categoryFilter($query);
            }])
            ->orderByDesc('complaints_count')
            ->take(8)
            ->get();

        $charts = [
            'statuses' => $statuses,
            'monthly' => ['labels' => $monthlyLabels, 'values' => $monthlyValues],
            'categories' => [
                'labels' => $categoryCounts->pluck('nama')->all(),
                'values' => $categoryCounts->pluck('complaints_count')->map(fn ($count): int => (int) $count)->all(),
            ],
        ];

        if ($includeRoles) {
            $roleCounts = User::query()
                ->selectRaw('role, COUNT(*) as aggregate')
                ->groupBy('role')
                ->pluck('aggregate', 'role');
            $charts['roles'] = [
                'labels' => ['Admin', 'Pengguna', 'Teknisi'],
                'values' => [
                    (int) (($roleCounts['admin'] ?? 0) + ($roleCounts['super_admin'] ?? 0) + ($roleCounts['admin_pengaduan'] ?? 0)),
                    (int) (($roleCounts['user'] ?? 0) + ($roleCounts['guru'] ?? 0) + ($roleCounts['siswa'] ?? 0)),
                    (int) ($roleCounts['teknisi'] ?? 0),
                ],
            ];
        }

        return $charts;
    }
}
