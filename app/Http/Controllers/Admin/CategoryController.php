<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = Category::with('creator');

        if ($user && $user->isSuperAdmin()) {
            $query->withCount('soals');
        } else {
            $userId = $user ? $user->id : 0;
            $query->withCount(['soals' => function ($q) use ($userId) {
                $q->where('user_id', $userId);
            }]);
        }

        $categories = $query->latest()->paginate(20);

        return view('admin.category.index', compact('categories'));
    }

    public function create()
    {
        return redirect()->route('admin.categories.index', ['open_create' => 1]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string|max:500',
            'color'       => 'nullable|string|max:7',
        ]);

        $slug = Str::slug($validated['name']);
        if ($slug === '') {
            $slug = 'kategori-' . strtolower(Str::random(6));
        }
        if (Category::where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Nama kategori menghasilkan slug yang sudah digunakan kategori lain.',
            ]);
        }

        Category::create([
            'name'        => $validated['name'],
            'slug'        => $slug,
            'description' => $validated['description'] ?? null,
            'color'       => $validated['color'] ?? '#10b981',
            'created_by'  => auth()->id(),
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil ditambahkan!');
    }

    public function edit(Category $category)
    {
        $this->authorizeCategory($category);
        return redirect()->route('admin.categories.index', ['open_edit' => $category->id]);
    }

    public function update(Request $request, Category $category)
    {
        $this->authorizeCategory($category);

        $validated = $request->validate([
            'name'        => 'required|string|max:100|unique:categories,name,' . $category->id,
            'description' => 'nullable|string|max:500',
            'color'       => 'nullable|string|max:7',
        ]);

        $slug = Str::slug($validated['name']);
        if ($slug === '') {
            $slug = 'kategori-' . strtolower(Str::random(6));
        }
        if (Category::where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Nama kategori menghasilkan slug yang sudah digunakan kategori lain.',
            ]);
        }

        $category->update([
            'name'        => $validated['name'],
            'slug'        => $slug,
            'description' => $validated['description'] ?? null,
            'color'       => $validated['color'] ?? $category->color,
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil diperbarui!');
    }

    public function destroy(Category $category)
    {
        $this->authorizeCategory($category);

        $category->soals()->update(['category_id' => null]);
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    private function authorizeCategory(Category $category): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && $category->created_by !== $user->id)) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola kategori ini.');
        }
    }
}
