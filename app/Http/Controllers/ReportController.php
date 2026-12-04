<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Facility;
use App\Models\RepairCostRequest;
use App\Models\WorkOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function workOrderPrint(WorkOrder $workOrder): View
    {
        [$workOrder, $photo, $afterPhoto] = $this->loadWorkOrder($workOrder);
        $routePrefix = Auth::user()?->isSuperAdmin() ? 'admin' : (Auth::user()?->isComplaintAdmin() ? 'complaint-admin' : 'teknisi');

        return view('reports.work-order', [
            'workOrder' => $workOrder,
            'photo' => $photo,
            'afterPhoto' => $afterPhoto,
            'reportLogos' => $this->reportLogos(),
            'generatedAt' => now(),
            'printMode' => true,
            'routePrefix' => $routePrefix,
        ]);
    }

    public function workOrderPdf(WorkOrder $workOrder): Response
    {
        [$workOrder, $photo, $afterPhoto] = $this->loadWorkOrder($workOrder);
        $generatedAt = now();
        $routePrefix = Auth::user()?->isSuperAdmin() ? 'admin' : (Auth::user()?->isComplaintAdmin() ? 'complaint-admin' : 'teknisi');

        return Pdf::loadView('reports.work-order', [
            'workOrder' => $workOrder,
            'photo' => $photo,
            'afterPhoto' => $afterPhoto,
            'reportLogos' => $this->reportLogos(),
            'generatedAt' => $generatedAt,
            'printMode' => false,
            'routePrefix' => $routePrefix,
        ])->setPaper('a4', 'portrait')->download('sipras-work-order-'.$workOrder->complaint->nomor.'.pdf');
    }

    public function workOrderExcel(WorkOrder $workOrder): StreamedResponse
    {
        [$workOrder] = $this->loadWorkOrder($workOrder);
        $complaint = $workOrder->complaint;
        $rows = [
            ['Perintah Kerja SIPRAS'],
            ['Nomor Tiket', $complaint->nomor],
            ['Tanggal Masuk', $complaint->created_at?->format('d-m-Y') ?? '-'],
            ['Pelapor', $complaint->user?->name ?? '-'],
            ['Lokasi', $complaint->facility?->lokasi ?? $complaint->lokasi],
            ['Barang / Fasilitas', $complaint->facility?->nama ?? $complaint->judul],
            ['Prioritas', ucfirst((string) $complaint->prioritas)],
            ['Deskripsi Kerusakan', $complaint->deskripsi],
            ['Tanggal Penanganan', $workOrder->tgl_penanganan?->format('d-m-Y') ?? '-'],
            ['Tindakan Perbaikan', $workOrder->rincian_tindakan ?? '-'],
            ['Kebutuhan Sparepart', $workOrder->kebutuhan_sparepart ?? '-'],
            ['Status Kerja', str($workOrder->status_kerja)->replace('_', ' ')->title()],
            ['Teknisi', $workOrder->technician?->name ?? '-'],
        ];

        return $this->excelDownload('sipras-work-order-'.$complaint->nomor.'.xlsx', 'Work Order', $rows);
    }

    public function budgetPrint(Request $request): View
    {
        [$requests, $filters] = $this->budgetReportRows($request);
        $routePrefix = $this->reportRoutePrefix();

        return view('reports.budget', [
            'requests' => $requests,
            'filters' => $filters,
            'reportLogos' => $this->reportLogos(),
            'generatedAt' => now(),
            'printMode' => true,
            'routePrefix' => $routePrefix,
        ]);
    }

    public function budgetPdf(Request $request): Response
    {
        [$requests, $filters] = $this->budgetReportRows($request);
        $generatedAt = now();
        $routePrefix = $this->reportRoutePrefix();

        return Pdf::loadView('reports.budget', [
            'requests' => $requests,
            'filters' => $filters,
            'reportLogos' => $this->reportLogos(),
            'generatedAt' => $generatedAt,
            'printMode' => false,
            'routePrefix' => $routePrefix,
        ])->setPaper('a4', 'portrait')->download('sipras-pengajuan-biaya-'.$generatedAt->format('Y-m-d-His').'.pdf');
    }

    public function budgetExcel(Request $request): StreamedResponse
    {
        [$requests, $filters] = $this->budgetReportRows($request);
        $rows = [
            ['Nomor Pengajuan', 'Tanggal Pengajuan', 'Kode Tiket', 'Lokasi', 'Nama Barang', 'Kebutuhan Sparepart / Jasa', 'Estimasi Biaya (Rp)', 'Status', 'Diverifikasi Oleh', 'Disetujui Oleh', 'Dicairkan Oleh'],
        ];

        foreach ($requests as $costRequest) {
            $complaint = $costRequest->complaint;
            $rows[] = [
                'PB-'.$costRequest->id,
                $costRequest->created_at?->format('d-m-Y') ?? '-',
                $complaint?->nomor ?? '-',
                $complaint?->facility?->lokasi ?? $complaint?->lokasi ?? '-',
                $complaint?->facility?->nama ?? $complaint?->judul ?? '-',
                $costRequest->rincian_sparepart,
                'Rp '.number_format($costRequest->estimasi_biaya, 0, ',', '.'),
                str($costRequest->status_pengajuan)->replace('_', ' ')->title(),
                $costRequest->verifiedBy?->name ?? '-',
                $costRequest->approvedBy?->name ?? '-',
                $costRequest->disbursedBy?->name ?? '-',
            ];
        }
        $rows[] = ['', '', '', '', '', 'TOTAL', 'Rp '.number_format((int) $requests->sum('estimasi_biaya'), 0, ',', '.')];

        return $this->excelDownload('sipras-pengajuan-biaya-'.now()->format('Y-m-d-His').'.xlsx', 'Pengajuan Biaya', $rows);
    }

    public function assetHistoryPrint(Facility $facility): View
    {
        return $this->renderAssetHistory($facility, true);
    }

    public function assetHistoryPdf(Facility $facility): Response
    {
        $data = $this->assetHistoryData($facility);
        $generatedAt = now();
        $routePrefix = $this->reportRoutePrefix();

        return Pdf::loadView('reports.asset-history', $data + [
            'reportLogos' => $this->reportLogos(),
            'generatedAt' => $generatedAt,
            'printMode' => false,
            'routePrefix' => $routePrefix,
        ])->setPaper('a4', 'portrait')->download('sipras-riwayat-aset-'.$facility->kode.'.pdf');
    }

    public function assetHistoryExcel(Facility $facility): StreamedResponse
    {
        $data = $this->assetHistoryData($facility);
        $rows = [
            ['Tanggal Rusak', 'Nomor Tiket', 'Detail Kerusakan', 'Tindakan Perbaikan', 'Total Biaya (Rp)', 'Status'],
        ];

        foreach ($data['complaints'] as $complaint) {
            $rows[] = [
                $complaint->created_at?->format('d-m-Y') ?? '-',
                $complaint->nomor,
                $complaint->deskripsi,
                $complaint->workOrder?->rincian_tindakan ?? '-',
                'Rp '.number_format((int) $complaint->costRequests->where('status_pengajuan', 'dicairkan')->sum('estimasi_biaya'), 0, ',', '.'),
                $complaint->statusLabel(),
            ];
        }
        $rows[] = ['', '', '', 'TOTAL BIAYA PEMELIHARAAN', 'Rp '.number_format($data['totalSpent'], 0, ',', '.'), ''];

        return $this->excelDownload('sipras-riwayat-aset-'.$facility->kode.'.xlsx', 'Riwayat Aset', $rows);
    }

    private function renderAssetHistory(Facility $facility, bool $printMode): View
    {
        return view('reports.asset-history', $this->assetHistoryData($facility) + [
            'reportLogos' => $this->reportLogos(),
            'generatedAt' => now(),
            'printMode' => $printMode,
            'routePrefix' => $this->reportRoutePrefix(),
        ]);
    }

    private function reportRoutePrefix(): string
    {
        $user = Auth::user();

        return $user?->isSuperAdmin() ? 'admin' : ($user?->isComplaintAdmin() ? 'complaint-admin' : ($user?->isTechnician() ? 'teknisi' : 'management'));
    }

    /**
     * @return array{facility: Facility, complaints: Collection<int, Complaint>, totalSpent: int}
     */
    private function assetHistoryData(Facility $facility): array
    {
        $this->authorizeAssetReport();
        $facility->loadMissing('category:id,nama');
        $complaints = $facility->complaints()
            ->with(['workOrder.technician:id,name', 'costRequests'])
            ->latest()
            ->get();
        $totalSpent = $complaints->sum(
            fn (Complaint $complaint): int => (int) $complaint->costRequests
                ->where('status_pengajuan', 'dicairkan')
                ->sum('estimasi_biaya'),
        );

        return compact('facility', 'complaints', 'totalSpent');
    }

    /**
     * @return array{0: WorkOrder, 1: string|null}
     */
    private function loadWorkOrder(WorkOrder $workOrder): array
    {
        $user = Auth::user();
        abort_unless($user && ($user->isSuperAdmin() || $user->isComplaintAdmin() || ($user->isTechnician() && (int) $workOrder->teknisi_id === (int) $user->id)), 403);

        $workOrder->load([
            'complaint.user:id,name',
            'complaint.category:id,nama',
            'complaint.facility:id,nama,lokasi,kode',
            'technician:id,name',
        ]);
        $photo = null;
        $photoPath = $workOrder->complaint?->foto;

        if ($photoPath) {
            $disk = Storage::disk('local');
            if ($disk->exists($photoPath)) {
                $mimeType = $disk->mimeType($photoPath);
                $photo = 'data:'.$mimeType.';base64,'.base64_encode($disk->get($photoPath));
            }
        }

        return [$workOrder, $photo, $this->afterPhoto($workOrder)];
    }

    private function afterPhoto(WorkOrder $workOrder): ?string
    {
        $path = $workOrder->complaint?->foto_setelah;

        if (! filled($path)) {
            return null;
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            return null;
        }

        return 'data:'.$disk->mimeType($path).';base64,'.base64_encode($disk->get($path));
    }

    /**
     * @return array{0: Collection<int, RepairCostRequest>, 1: array{status?: string|null, tanggal_mulai?: string|null, tanggal_akhir?: string|null}}
     */
    private function budgetReportRows(Request $request): array
    {
        $this->authorizeBudgetReport();
        $filters = $request->validate([
            'status' => ['nullable', 'in:menunggu,diverifikasi,disetujui,ditolak,dicairkan'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);
        $requests = RepairCostRequest::query()
            ->with(['complaint.facility', 'requestedBy:id,name', 'verifiedBy:id,name', 'approvedBy:id,name', 'disbursedBy:id,name'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status_pengajuan', $status))
            ->when($filters['tanggal_mulai'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['tanggal_akhir'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->get();

        return [$requests, $filters];
    }

    private function authorizeBudgetReport(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->isSuperAdmin() || $user->isComplaintAdmin() || $user->isManagement()), 403);
    }

    private function authorizeAssetReport(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->isSuperAdmin() || $user->isComplaintAdmin() || $user->isManagement() || $user->isTechnician()), 403);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function excelDownload(string $filename, string $sheetTitle, array $rows): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetTitle);

        foreach ($rows as $rowIndex => $values) {
            foreach ($values as $columnIndex => $value) {
                $cell = Coordinate::stringFromColumnIndex($columnIndex + 1).($rowIndex + 1);
                $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
            }
        }

        $lastColumn = Coordinate::stringFromColumnIndex(max(1, count($rows[0] ?? [])));
        $sheet->getStyle('A1:'.$lastColumn.'1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:'.$lastColumn.'1')->getFill()->setFillType('solid')->getStartColor()->setRGB('173B70');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:'.$lastColumn.max(1, count($rows)));

        return response()->streamDownload(
            static function () use ($spreadsheet): void {
                try {
                    (new Xlsx($spreadsheet))->save('php://output');
                } finally {
                    $spreadsheet->disconnectWorksheets();
                }
            },
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /**
     * @return array{ifsu: string, yps: string}
     */
    private function reportLogos(): array
    {
        $logos = [];

        foreach (['ifsu', 'yps'] as $name) {
            $filename = $name.'-logo.png';
            $image = file_get_contents(public_path('images/'.$filename));

            if ($image === false) {
                throw new RuntimeException('Logo laporan tidak dapat dibaca: '.$filename);
            }

            $logos[$name] = 'data:image/png;base64,'.base64_encode($image);
        }

        return $logos;
    }
}
