<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeCategoryManagement();

        $filters = $request->validate(['search' => ['nullable', 'string', 'max:120']]);
        $categories = Category::query()
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('nama', 'like', '%'.$search.'%'))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.categories.index', compact('categories', 'filters'));
    }

    public function create(): View
    {
        $this->authorizeCategoryManagement();

        return view('admin.categories.form', ['category' => new Category, 'mode' => 'create']);
    }

    public function show(Category $category): View
    {
        $this->authorizeCategoryManagement();

        $category->loadCount(['facilities', 'complaints']);

        return view('admin.categories.show', compact('category'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeCategoryManagement();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        Category::create($validated);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        $this->authorizeCategoryManagement();

        return view('admin.categories.form', ['category' => $category, 'mode' => 'edit']);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorizeCategoryManagement();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $category->update($validated);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorizeCategoryManagement();

        if ($category->complaints()->exists() || $category->facilities()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    private function authorizeCategoryManagement(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);
    }
}
