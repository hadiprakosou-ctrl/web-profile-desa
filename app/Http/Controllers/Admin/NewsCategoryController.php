<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveNewsCategoryRequest;
use App\Models\NewsCategory;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NewsCategoryController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function index(): View
    {
        $categories = NewsCategory::query()
            ->withCount('posts')
            ->orderBy('name')
            ->get();

        return view('admin.berita.kategori', compact('categories'));
    }

    public function store(SaveNewsCategoryRequest $request): RedirectResponse
    {
        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : NewsCategory::generateUniqueSlug($request->validated('name'));

        $category = NewsCategory::query()->create([
            'name' => $request->validated('name'),
            'slug' => $slug,
            'description' => $request->validated('description'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'news_categories',
            entityId: $category->id,
            summary: "Menambahkan kategori berita: {$category->name}",
        );

        return redirect()
            ->route('admin.berita.kategori.index')
            ->with('success', 'Kategori berita berhasil ditambahkan.');
    }

    public function update(SaveNewsCategoryRequest $request, NewsCategory $category): RedirectResponse
    {
        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : NewsCategory::generateUniqueSlug($request->validated('name'), $category->id);

        $category->update([
            'name' => $request->validated('name'),
            'slug' => $slug,
            'description' => $request->validated('description'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->record(
            action: 'update',
            entityType: 'news_categories',
            entityId: $category->id,
            summary: "Memperbarui kategori berita: {$category->name}",
        );

        return redirect()
            ->route('admin.berita.kategori.index')
            ->with('success', 'Kategori berita berhasil diperbarui.');
    }

    public function destroy(NewsCategory $category): RedirectResponse
    {
        if ($category->posts()->withTrashed()->exists()) {
            return redirect()
                ->route('admin.berita.kategori.index')
                ->withErrors(['category' => 'Kategori tidak dapat dihapus karena masih digunakan oleh berita.']);
        }

        $name = $category->name;
        $id = $category->id;
        $category->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'news_categories',
            entityId: $id,
            summary: "Menghapus kategori berita: {$name}",
        );

        return redirect()
            ->route('admin.berita.kategori.index')
            ->with('success', 'Kategori berita berhasil dihapus.');
    }
}
