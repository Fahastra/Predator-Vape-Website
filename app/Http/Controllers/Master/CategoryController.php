<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreCategoryRequest;
use App\Http\Requests\Master\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Category::class);

        $search = trim((string) $request->string('search'));

        $categories = Category::query()
            ->withCount('products')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/Categories/Index', [
            'categories' => $categories,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $data = $request->validated();

        Category::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'default_has_expiry' => (bool) $data['default_has_expiry'],
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', "Kategori {$data['name']} berhasil ditambahkan.");
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $data = $request->validated();

        $category->update([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'default_has_expiry' => (bool) $data['default_has_expiry'],
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->products()->withTrashed()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh data produk.');
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', "Kategori {$name} berhasil dihapus.");
    }
}
