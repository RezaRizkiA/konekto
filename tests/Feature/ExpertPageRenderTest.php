<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expert;
use App\Models\SubCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ExpertPageRenderTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function experts_index_page_is_available_and_has_login_props(): void
    {
        $this->get(route('experts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Experts/Index')
                ->has('canLogin')
                ->has('canRegister')
            );
    }

    #[Test]
    public function experts_index_category_pretty_path_resolves_correctly(): void
    {
        $category = Category::factory()->create(['slug' => 'psychology']);

        $this->get('/experts/psychology')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Experts/Index')
                ->where('filters.category', 'psychology')
            );
    }

    #[Test]
    public function experts_index_subcategory_pretty_path_resolves_correctly(): void
    {
        $category = Category::factory()->create(['slug' => 'psychology']);
        SubCategory::factory()->create([
            'category_id' => $category->id,
            'slug' => 'counseling',
        ]);

        $this->get('/experts/psychology/counseling?search=stress')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Experts/Index')
                ->where('filters.category', 'psychology')
                ->where('filters.subcategory', 'counseling')
                ->where('filters.search', 'stress')
            );
    }

    #[Test]
    public function singular_expert_show_page_is_available_at_expert_slug(): void
    {
        $expert = Expert::factory()->approved()->create([
            'slug' => 'john-doe',
        ]);

        $this->assertSame(url('/expert/john-doe'), route('experts.show', $expert));

        $this->get('/expert/john-doe')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Experts/Show')
                ->has('canLogin')
                ->has('canRegister')
            );
    }
}
