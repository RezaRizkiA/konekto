<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Skill;
use App\Models\SubCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class SkillTaxonomyController extends Controller
{
    public function index(): Response
    {
        $categories = Category::query()
            ->with([
                'subCategories' => fn ($query) => $query
                    ->with([
                        'skills' => fn ($skillQuery) => $skillQuery
                            ->withCount(['experts', 'appointments'])
                            ->orderBy('name'),
                    ])
                    ->orderByRaw('display_order is null')
                    ->orderBy('display_order')
                    ->orderBy('name'),
            ])
            ->withCount(['subCategories', 'skills'])
            ->orderByRaw('display_order is null')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'icon' => $category->icon,
                'description' => $category->description,
                'displayOrder' => $category->display_order,
                'isActive' => (bool) $category->is_active,
                'subCategoriesCount' => $category->sub_categories_count,
                'skillsCount' => $category->skills_count,
                'subCategories' => $category->subCategories->map(fn (SubCategory $subCategory): array => [
                    'id' => $subCategory->id,
                    'categoryId' => $subCategory->category_id,
                    'name' => $subCategory->name,
                    'slug' => $subCategory->slug,
                    'description' => $subCategory->description,
                    'displayOrder' => $subCategory->display_order,
                    'isActive' => (bool) $subCategory->is_active,
                    'skills' => $subCategory->skills->map(fn (Skill $skill): array => [
                        'id' => $skill->id,
                        'subCategoryId' => $skill->sub_category_id,
                        'name' => $skill->name,
                        'slug' => $skill->slug,
                        'description' => $skill->description,
                        'isActive' => (bool) $skill->is_active,
                        'expertsCount' => $skill->experts_count,
                        'appointmentsCount' => $skill->appointments_count,
                    ])->values(),
                ])->values(),
            ])->values();

        return Inertia::render('Admin/Skills/Index', [
            'categories' => $categories,
            'stats' => [
                'categories' => Category::query()->count(),
                'subCategories' => SubCategory::query()->count(),
                'skills' => Skill::query()->count(),
                'activeSkills' => Skill::query()->where('is_active', true)->count(),
            ],
        ]);
    }

    public function reorderCategories(Request $request): RedirectResponse
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|exists:categories,id',
        ]);

        $ids = $request->input('ids');

        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                Category::query()->where('id', $id)->update(['display_order' => $index + 1]);
            }
        });

        return back()->with('success', 'Urutan kategori berhasil disimpan.');
    }

    public function reorderSubCategories(Request $request): RedirectResponse
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|exists:sub_categories,id',
        ]);

        $ids = $request->input('ids');

        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                SubCategory::query()->where('id', $id)->update(['display_order' => $index + 1]);
            }
        });

        return back()->with('success', 'Urutan subkategori berhasil disimpan.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate($this->categoryRules());
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['display_order'] = $data['display_order'] ?? 0;
        $data['is_active'] = $data['is_active'] ?? true;

        Category::query()->create($data);

        return back()->with('success', 'Kategori skill berhasil dibuat.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate($this->categoryRules($category));
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['display_order'] = $data['display_order'] ?? $category->display_order;
        $data['is_active'] = $data['is_active'] ?? $category->is_active;

        $category->update($data);

        return back()->with('success', 'Kategori skill berhasil diperbarui.');
    }

    public function toggleCategory(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', 'Status kategori skill berhasil diperbarui.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'Kategori skill berhasil dihapus.');
    }

    public function storeSubCategory(Request $request): RedirectResponse
    {
        $data = $request->validate($this->subCategoryRules());
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['display_order'] = $data['display_order'] ?? 0;
        $data['is_active'] = $data['is_active'] ?? true;

        SubCategory::query()->create($data);

        return back()->with('success', 'Subkategori skill berhasil dibuat.');
    }

    public function updateSubCategory(Request $request, SubCategory $subCategory): RedirectResponse
    {
        $data = $request->validate($this->subCategoryRules($subCategory));
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['display_order'] = $data['display_order'] ?? $subCategory->display_order;
        $data['is_active'] = $data['is_active'] ?? $subCategory->is_active;

        $subCategory->update($data);

        return back()->with('success', 'Subkategori skill berhasil diperbarui.');
    }

    public function toggleSubCategory(SubCategory $subCategory): RedirectResponse
    {
        $subCategory->update(['is_active' => ! $subCategory->is_active]);

        return back()->with('success', 'Status subkategori skill berhasil diperbarui.');
    }

    public function destroySubCategory(SubCategory $subCategory): RedirectResponse
    {
        $subCategory->delete();

        return back()->with('success', 'Subkategori skill berhasil dihapus.');
    }

    public function storeSkill(Request $request): RedirectResponse
    {
        $data = $request->validate($this->skillRules());
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['is_active'] = $data['is_active'] ?? true;

        Skill::query()->create($data);

        return back()->with('success', 'Skill berhasil dibuat.');
    }

    public function updateSkill(Request $request, Skill $skill): RedirectResponse
    {
        $data = $request->validate($this->skillRules($skill));
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['is_active'] = $data['is_active'] ?? $skill->is_active;

        $skill->update($data);

        return back()->with('success', 'Skill berhasil diperbarui.');
    }

    public function toggleSkill(Skill $skill): RedirectResponse
    {
        $skill->update(['is_active' => ! $skill->is_active]);

        return back()->with('success', 'Status skill berhasil diperbarui.');
    }

    public function destroySkill(Skill $skill): RedirectResponse
    {
        $skill->delete();

        return back()->with('success', 'Skill berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryRules(?Category $category = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('categories', 'slug')->ignore($category?->id),
            ],
            'icon' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function subCategoryRules(?SubCategory $subCategory = null): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('sub_categories', 'slug')->ignore($subCategory?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function skillRules(?Skill $skill = null): array
    {
        return [
            'sub_category_id' => ['required', 'integer', 'exists:sub_categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('skills', 'slug')->ignore($skill?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
