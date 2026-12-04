<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Category::query()
                ->select(['id', 'nama', 'deskripsi'])
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $category = Category::create($request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string'],
        ]));

        return response()->json(['data' => $category], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $category->update($request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string'],
        ]));

        return response()->json(['data' => $category->fresh()]);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        if ($category->complaints()->exists() || $category->facilities()->exists()) {
            return response()->json(['message' => 'Kategori tidak dapat dihapus karena masih digunakan.'], 409);
        }

        $category->delete();

        return response()->json(['message' => 'Kategori berhasil dihapus.']);
    }
}
