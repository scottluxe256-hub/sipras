<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ApiUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $filters = $request->validate([
            'role' => ['nullable', Rule::in(['admin', 'user', 'teknisi'])],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $users = User::query()
            ->whereIn('role', ['admin', 'user', 'teknisi'])
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($users) => $users
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('nis', 'like', '%'.$search.'%')
                ->orWhere('nisn', 'like', '%'.$search.'%')))
            ->orderBy('name')
            ->paginate(20);

        return response()->json([
            'data' => $users->getCollection()->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
                'phone' => $user->phone,
                'nis' => $user->nis,
                'nisn' => $user->nisn,
                'class' => $user->class,
                'major' => $user->major,
                'must_change_password' => (bool) $user->must_change_password,
            ]),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'role' => ['required', Rule::in(['user'])],
            'phone' => ['nullable', 'digits_between:10,13'],
            'nis' => ['required', 'string', 'max:10', Rule::unique('users', 'nis')->whereNull('deleted_at'), Rule::unique('users', 'nisn')->whereNull('deleted_at')],
            'nisn' => ['nullable', 'digits:10', Rule::unique('users', 'nisn')->whereNull('deleted_at'), Rule::unique('users', 'nis')->whereNull('deleted_at')],
            'class' => ['nullable', 'string', 'max:50'],
            'major' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            ...collect($validated)->except('password')->all(),
            'status' => 'aktif',
            'password' => Hash::make($validated['password']),
            'must_change_password' => true,
        ]);

        Activity::create([
            'user_id' => $request->user()->id,
            'aktivitas' => 'Menambahkan akun '.$user->displayRole().': '.$user->name,
            'referensi' => $user->id,
        ]);
        User::query()
            ->whereIn('role', ['admin', 'super_admin', 'admin_pengaduan'])
            ->where('status', 'aktif')
            ->each(fn (User $staff) => Notification::create([
                'user_id' => $staff->id,
                'judul' => 'Akun baru',
                'pesan' => $user->name.' telah ditambahkan sebagai '.$user->displayRole().'.',
            ]));

        return response()->json([
            'data' => $this->serializeUser($user),
        ], 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_unless($user->isUser(), 404);

        return response()->json([
            'data' => $this->serializeUser($user),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_unless($user->isUser(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)->whereNull('deleted_at')],
            'phone' => ['nullable', 'digits_between:10,13'],
            'nis' => ['nullable', 'string', 'max:10', Rule::unique('users', 'nis')->ignore($user->id)->whereNull('deleted_at')],
            'class' => ['nullable', 'string', 'max:100'],
            'major' => ['nullable', 'string', 'max:100'],
        ]);

        $user->update($validated);

        return response()->json([
            'data' => $this->serializeUser($user->fresh()),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_unless($user->isUser(), 404);
        abort_if(
            $user->complaints()->exists()
                || $user->assignedComplaints()->exists()
                || $user->workOrders()->exists(),
            409,
            'Pengguna memiliki riwayat pengaduan atau pekerjaan dan tidak dapat dihapus.',
        );

        $user->delete();

        return response()->json(['data' => null]);
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'phone' => $user->phone,
            'nis' => $user->nis,
            'nisn' => $user->nisn,
            'class' => $user->class,
            'major' => $user->major,
            'must_change_password' => (bool) $user->must_change_password,
        ];
    }
}
