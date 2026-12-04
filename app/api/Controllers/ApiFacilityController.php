<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Facility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ApiFacilityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'kondisi' => ['nullable', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
            'garansi' => ['nullable', Rule::in(['aktif', 'kedaluwarsa'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $facilities = Facility::query()
            ->with('category:id,nama')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($facilityQuery) => $facilityQuery
                ->where('nama', 'like', '%'.$search.'%')
                ->orWhere('kode', 'like', '%'.$search.'%')
                ->orWhere('lokasi', 'like', '%'.$search.'%')))
            ->when($filters['kondisi'] ?? null, fn ($query, string $condition) => $query->where('kondisi', $condition))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['kategori_id'] ?? null, fn ($query, int $categoryId) => $query->where('kategori_id', $categoryId))
            ->when(($filters['garansi'] ?? null) === 'aktif', fn ($query) => $query->whereDate('warranty_expires_at', '>=', today()))
            ->when(($filters['garansi'] ?? null) === 'kedaluwarsa', fn ($query) => $query->whereDate('warranty_expires_at', '<', today()))
            ->orderBy('nama')
            ->paginate(20);

        return response()->json([
            'data' => collect($facilities->items())->map(fn (Facility $facility): array => $this->facilityData($facility)),
            'meta' => [
                'current_page' => $facilities->currentPage(),
                'last_page' => $facilities->lastPage(),
                'per_page' => $facilities->perPage(),
                'total' => $facilities->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate($this->rules());
        if ($request->hasFile('foto')) {
            $photoPath = $request->file('foto')->store('facilities', 'public');
            if (! is_string($photoPath)) {
                throw new RuntimeException('Foto sarana gagal disimpan.');
            }
            $validated['foto'] = $photoPath;
        } else {
            $photoPath = null;
        }

        try {
            $facility = Facility::create($validated);
        } catch (Throwable $exception) {
            if ($photoPath !== null && ! Storage::disk('public')->delete($photoPath)) {
                report(new RuntimeException('Foto sarana tidak dapat dibersihkan setelah penyimpanan data gagal.'));
            }
            throw $exception;
        }

        return response()->json(['data' => $this->facilityData($facility->load('category:id,nama'))], 201);
    }

    public function update(Request $request, Facility $facility): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate($this->rules($facility, true));
        if ($request->hasFile('foto')) {
            $photoPath = $request->file('foto')->store('facilities', 'public');
            if (! is_string($photoPath)) {
                throw new RuntimeException('Foto sarana gagal disimpan.');
            }
            $validated['foto'] = $photoPath;
        } else {
            $photoPath = null;
        }
        $oldPhotoPath = $facility->foto;

        try {
            $facility->update($validated);
        } catch (Throwable $exception) {
            if ($photoPath !== null && ! Storage::disk('public')->delete($photoPath)) {
                report(new RuntimeException('Foto sarana tidak dapat dibersihkan setelah pembaruan data gagal.'));
            }
            throw $exception;
        }

        if ($photoPath !== null && $oldPhotoPath && ! Storage::disk('public')->delete($oldPhotoPath)) {
            report(new RuntimeException('Foto sarana lama tidak dapat dibersihkan setelah foto baru disimpan.'));
        }

        return response()->json(['data' => $this->facilityData($facility->fresh()->load('category:id,nama'))]);
    }

    public function destroy(Request $request, Facility $facility): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        if ($facility->complaints()->exists() || $facility->maintenancePlan()->exists()) {
            return response()->json(['message' => 'Sarana memiliki riwayat pengaduan atau pemeliharaan dan tidak dapat dihapus.'], 409);
        }

        $photoPath = $facility->foto;
        $facility->delete();
        if ($photoPath && ! Storage::disk('public')->delete($photoPath)) {
            report(new RuntimeException('Foto sarana tidak dapat dibersihkan setelah data dihapus.'));
        }

        return response()->json(['message' => 'Sarana berhasil dihapus.']);
    }

    public function export(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return response()->json([
            'headers' => $this->csvHeaders(),
            'data' => Facility::query()->orderBy('id')->get()->map(fn (Facility $facility): array => [
                $facility->kode, $facility->nama, $facility->lokasi, $facility->kondisi,
                $facility->jumlah, $facility->kategori_id, $facility->status,
                $facility->acquisition_date?->toDateString(), $facility->warranty_expires_at?->toDateString(),
                $facility->acquisition_cost, $facility->latitude, $facility->longitude, $facility->deskripsi,
            ]),
        ]);
    }

    public function import(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403);
        $validated = $request->validate([
            'csv' => ['required', 'string', 'max:2097152'],
        ]);
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('CSV sarana tidak dapat diproses.');
        }
        fwrite($stream, $validated['csv']);
        rewind($stream);
        $headers = fgetcsv($stream);
        $expected = $this->csvHeaders();
        if ($headers !== $expected) {
            fclose($stream);

            return response()->json(['message' => 'Header CSV tidak sesuai.'], 422);
        }

        $rows = [];
        $line = 1;
        while (($row = fgetcsv($stream)) !== false) {
            $line++;
            if (count($row) !== count($expected)) {
                fclose($stream);

                return response()->json(['message' => 'Jumlah kolom tidak sesuai pada baris '.$line.'.'], 422);
            }
            $data = array_combine($expected, array_map(fn (string $value): ?string => $value === '' ? null : $value, $row));
            $validator = validator($data, [
                'kode' => ['required', 'string', 'max:50'],
                'nama' => ['required', 'string', 'max:150'],
                'lokasi' => ['required', 'string', 'max:150'],
                'kondisi' => ['required', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
                'jumlah' => ['required', 'integer', 'min:1'],
                'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
                'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
                'acquisition_date' => ['nullable', 'date'],
                'warranty_expires_at' => ['nullable', 'date'],
                'acquisition_cost' => ['nullable', 'integer', 'min:0'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                'deskripsi' => ['nullable', 'string'],
            ]);
            if ($validator->fails()) {
                fclose($stream);

                return response()->json(['message' => 'Data sarana pada baris '.$line.' tidak valid.'], 422);
            }
            $rows[] = $validator->validated();
            if (count($rows) > 1000) {
                fclose($stream);

                return response()->json(['message' => 'Maksimal 1.000 baris dapat diimpor sekaligus.'], 422);
            }
        }
        fclose($stream);

        $codes = array_column($rows, 'kode');
        if (count($codes) !== count(array_unique($codes)) || Facility::query()->whereIn('kode', $codes)->exists()) {
            return response()->json(['message' => 'Kode sarana harus unik dan tidak boleh sudah terdaftar.'], 422);
        }

        DB::transaction(function () use ($rows, $user): void {
            foreach ($rows as $row) {
                Facility::create($row);
            }
            Activity::create([
                'user_id' => $user->id,
                'aktivitas' => 'Mengimpor '.count($rows).' data sarana',
                'referensi' => 'CSV mobile',
            ]);
        });

        return response()->json(['message' => count($rows).' data sarana berhasil diimpor.', 'imported' => count($rows)]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?Facility $facility = null, bool $sometimes = false): array
    {
        $prefix = $sometimes ? 'sometimes' : 'required';

        return [
            'kategori_id' => [$prefix, 'nullable', 'exists:kategoris,id'],
            'nama' => [$prefix, 'string', 'max:150'],
            'kode' => [$prefix, 'string', 'max:50', Rule::unique('saranas', 'kode')->ignore($facility?->id)],
            'lokasi' => [$prefix, 'string', 'max:150'],
            'kondisi' => [$prefix, Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
            'jumlah' => [$prefix, 'integer', 'min:1'],
            'status' => [$prefix, Rule::in(['aktif', 'nonaktif'])],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'acquisition_date' => ['nullable', 'date', 'before_or_equal:today'],
            'warranty_expires_at' => ['nullable', 'date', 'after_or_equal:acquisition_date'],
            'acquisition_cost' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function facilityData(Facility $facility): array
    {
        return [
            ...$facility->toArray(),
            'foto_url' => $facility->foto ? '/storage/'.$facility->foto : null,
        ];
    }

    /**
     * @return list<string>
     */
    private function csvHeaders(): array
    {
        return ['kode', 'nama', 'lokasi', 'kondisi', 'jumlah', 'kategori_id', 'status', 'acquisition_date', 'warranty_expires_at', 'acquisition_cost', 'latitude', 'longitude', 'deskripsi'];
    }
}
