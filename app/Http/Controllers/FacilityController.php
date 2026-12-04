<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Facility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FacilityController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'kondisi' => ['nullable', 'in:baik,rusak_ringan,rusak_berat'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
            'garansi' => ['nullable', 'in:aktif,kedaluwarsa'],
        ]);
        $facilityQuery = Facility::with('category')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($query) => $query->where('nama', 'like', '%'.$search.'%')->orWhere('kode', 'like', '%'.$search.'%')->orWhere('lokasi', 'like', '%'.$search.'%')))
            ->when($filters['kondisi'] ?? null, fn ($query, string $kondisi) => $query->where('kondisi', $kondisi))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['kategori_id'] ?? null, fn ($query, int $categoryId) => $query->where('kategori_id', $categoryId))
            ->when(($filters['garansi'] ?? null) === 'aktif', fn ($query) => $query->whereDate('warranty_expires_at', '>=', today()))
            ->when(($filters['garansi'] ?? null) === 'kedaluwarsa', fn ($query) => $query->whereDate('warranty_expires_at', '<', today()))
            ->latest();
        $facilities = (clone $facilityQuery)->paginate(10)->withQueryString();
        $mapFacilities = (clone $facilityQuery)->whereNotNull('latitude')->whereNotNull('longitude')->limit(500)->get();
        $categories = Category::query()->orderBy('nama')->get(['id', 'nama']);

        $routePrefix = $this->routePrefix();

        return view('admin.facilities.index', compact('facilities', 'filters', 'routePrefix', 'categories', 'mapFacilities'));
    }

    public function show(Facility $facility): View
    {
        $facility->load(['category']);
        $routePrefix = $this->routePrefix();

        return view('admin.facilities.show', compact('facility', 'routePrefix'));
    }

    public function create(): View
    {
        $this->authorizeManagement();

        $categories = Category::all();

        return view('admin.facilities.form', [
            'facility' => new Facility,
            'categories' => $categories,
            'mode' => 'create',
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManagement();

        $validated = $request->validate([
            'kategori_id' => ['nullable', 'exists:kategoris,id'],
            'nama' => ['required', 'string', 'max:150'],
            'kode' => ['required', 'string', 'max:50', 'unique:saranas,kode'],
            'lokasi' => ['required', 'string', 'max:150'],
            'kondisi' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'deskripsi' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'acquisition_date' => ['nullable', 'date', 'before_or_equal:today'],
            'warranty_expires_at' => ['nullable', 'date', 'after_or_equal:acquisition_date'],
            'acquisition_cost' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('facilities', 'public');
        }

        DB::transaction(function () use ($validated): void {
            $facility = Facility::create($validated);
            Activity::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Mendaftarkan sarana '.$facility->kode,
                'referensi' => $facility->id,
            ]);
        });

        return redirect()->route($this->routePrefix().'.facilities.index')->with('success', 'Sarana berhasil ditambahkan.');
    }

    public function edit(Facility $facility): View
    {
        $this->authorizeManagement();

        $categories = Category::all();

        return view('admin.facilities.form', [
            'facility' => $facility,
            'categories' => $categories,
            'mode' => 'edit',
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function update(Request $request, Facility $facility): RedirectResponse
    {
        $this->authorizeManagement();

        $validated = $request->validate([
            'kategori_id' => ['nullable', 'exists:kategoris,id'],
            'nama' => ['required', 'string', 'max:150'],
            'kode' => ['required', 'string', 'max:50', 'unique:saranas,kode,'.$facility->id],
            'lokasi' => ['required', 'string', 'max:150'],
            'kondisi' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'deskripsi' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'acquisition_date' => ['nullable', 'date', 'before_or_equal:today'],
            'warranty_expires_at' => ['nullable', 'date', 'after_or_equal:acquisition_date'],
            'acquisition_cost' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('facilities', 'public');
        }

        DB::transaction(function () use ($facility, $validated): void {
            $facility->update($validated);
            Activity::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Memperbarui data sarana '.$facility->kode,
                'referensi' => $facility->id,
            ]);
        });

        return redirect()->route($this->routePrefix().'.facilities.index')->with('success', 'Sarana berhasil diperbarui.');
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        $this->authorizeManagement();

        if ($facility->complaints()->exists() || $facility->maintenancePlan()->exists()) {
            return back()->with('error', 'Sarana tidak dapat dihapus karena memiliki riwayat pengaduan atau pemeliharaan.');
        }

        DB::transaction(function () use ($facility): void {
            $facilityCode = $facility->kode;
            $facilityId = $facility->id;
            $facility->delete();
            Activity::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Menghapus sarana '.$facilityCode,
                'referensi' => $facilityId,
            ]);
        });

        return redirect()->route($this->routePrefix().'.facilities.index')->with('success', 'Sarana berhasil dihapus.');
    }

    public function qrCode(Facility $facility): Response
    {
        $this->authorizeManagement();

        $svg = QrCode::format('svg')
            ->size(520)
            ->margin(1)
            ->errorCorrection('M')
            ->generate(route('facilities.scan', $facility->kode));

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'inline; filename="qr-'.$facility->kode.'.svg"',
        ]);
    }

    public function export(): StreamedResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);
        $filename = 'sipras-sarana-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('File ekspor sarana tidak dapat dibuat.');
            }

            fputcsv($output, ['kode', 'nama', 'lokasi', 'kondisi', 'jumlah', 'kategori_id', 'status', 'acquisition_date', 'warranty_expires_at', 'acquisition_cost', 'latitude', 'longitude', 'deskripsi']);
            Facility::query()->orderBy('id')->chunk(500, function ($facilities) use ($output): void {
                foreach ($facilities as $facility) {
                    $values = [
                        $facility->kode, $facility->nama, $facility->lokasi, $facility->kondisi,
                        $facility->jumlah, $facility->kategori_id, $facility->status,
                        $facility->acquisition_date?->toDateString(), $facility->warranty_expires_at?->toDateString(),
                        $facility->acquisition_cost, $facility->latitude, $facility->longitude, $facility->deskripsi,
                    ];
                    fputcsv($output, array_map(fn ($value) => is_string($value) && preg_match('/^[=+\-@]/', $value) ? "'".$value : $value, $values));
                }
            });
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);
        $handle = fopen($validated['file']->getRealPath(), 'r');
        if ($handle === false) {
            throw new \RuntimeException('File CSV sarana tidak dapat dibaca.');
        }

        $headers = fgetcsv($handle);
        $expected = ['kode', 'nama', 'lokasi', 'kondisi', 'jumlah', 'kategori_id', 'status', 'acquisition_date', 'warranty_expires_at', 'acquisition_cost', 'latitude', 'longitude', 'deskripsi'];
        if ($headers !== $expected) {
            fclose($handle);

            return back()->withErrors(['file' => 'Header CSV tidak sesuai. Unduh format ekspor SIPRAS terlebih dahulu.']);
        }

        $rows = [];
        $rowNumber = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (count($row) !== count($expected)) {
                fclose($handle);

                return back()->withErrors(['file' => 'Jumlah kolom tidak sesuai pada baris '.$rowNumber.'.']);
            }
            $data = array_combine($expected, $row);
            $validator = validator($data, [
                'kode' => ['required', 'string', 'max:50', 'distinct'],
                'nama' => ['required', 'string', 'max:150'],
                'lokasi' => ['required', 'string', 'max:150'],
                'kondisi' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
                'jumlah' => ['required', 'integer', 'min:1'],
                'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
                'status' => ['required', 'in:aktif,nonaktif'],
                'acquisition_date' => ['nullable', 'date'],
                'warranty_expires_at' => ['nullable', 'date'],
                'acquisition_cost' => ['nullable', 'integer', 'min:0'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                'deskripsi' => ['nullable', 'string'],
            ]);
            if ($validator->fails()) {
                fclose($handle);

                return back()->withErrors(['file' => 'Data sarana pada baris '.$rowNumber.' tidak valid.']);
            }
            $rows[] = $validator->validated();
            if (count($rows) > 1000) {
                fclose($handle);

                return back()->withErrors(['file' => 'Maksimal 1.000 baris dapat diimpor sekaligus.']);
            }
        }
        fclose($handle);

        $codes = array_column($rows, 'kode');
        if (count($codes) !== count(array_unique($codes)) || Facility::query()->whereIn('kode', $codes)->exists()) {
            return back()->withErrors(['file' => 'Kode sarana harus unik dan tidak boleh sudah terdaftar.']);
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                Facility::create($row);
            }
            Activity::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Mengimpor '.count($rows).' data sarana',
                'referensi' => 'CSV',
            ]);
        });

        return back()->with('success', count($rows).' data sarana berhasil diimpor.');
    }

    private function authorizeManagement(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);
    }

    private function routePrefix(): string
    {
        return Auth::user()?->isGuru() ? 'guru' : 'admin';
    }
}
