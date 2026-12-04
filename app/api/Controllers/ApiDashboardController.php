<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiDashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403);

        return response()->json([
            'data' => [
                'users' => [
                    'user' => User::query()->whereIn('role', ['user', 'siswa'])->count(),
                    'teknisi' => User::query()->where('role', 'teknisi')->count(),
                ],
                'pengaduan' => [
                    'total' => Complaint::query()->count(),
                    'menunggu' => Complaint::query()->where('status', 'menunggu')->count(),
                    'diverifikasi' => Complaint::query()->where('status', 'diverifikasi')->count(),
                    'diproses' => Complaint::query()->where('status', 'diproses')->count(),
                    'selesai' => Complaint::query()->where('status', 'selesai')->count(),
                    'ditolak' => Complaint::query()->where('status', 'ditolak')->count(),
                ],
                'sarana_prasarana' => Facility::query()->count(),
                'kategori' => Category::query()->count(),
            ],
        ]);
    }
}
