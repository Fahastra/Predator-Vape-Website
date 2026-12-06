<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreBrandRequest;
use App\Http\Requests\Master\UpdateBrandRequest;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Brand::class);

        $search = trim((string) $request->string('search'));

        $brands = Brand::query()
            ->withCount('products')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/Brands/Index', [
            'brands' => $brands,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(StoreBrandRequest $request): RedirectResponse
    {
        Gate::authorize('create', Brand::class);

        $data = $request->validated();

        Brand::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', "Merek {$data['name']} berhasil ditambahkan.");
    }

    public function update(UpdateBrandRequest $request, Brand $brand): RedirectResponse
    {
        Gate::authorize('update', $brand);

        $data = $request->validated();

        $brand->update([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', "Merek {$brand->name} berhasil diperbarui.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        Gate::authorize('delete', $brand);

        if ($brand->products()->withTrashed()->exists()) {
            return back()->with('error', 'Merek tidak dapat dihapus karena masih digunakan oleh data produk.');
        }

        $name = $brand->name;
        $brand->delete();

        return back()->with('success', "Merek {$name} berhasil dihapus.");
    }
}
