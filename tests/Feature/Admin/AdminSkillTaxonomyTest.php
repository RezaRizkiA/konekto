<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Skill;
use App\Models\SubCategory;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AdminSkillTaxonomyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('scout.driver', 'null');
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
    }

    #[Test]
    public function category_seeder_uses_service_family_bookable_domain_and_topic_levels(): void
    {
        $this->seed(CategorySeeder::class);

        $this->assertDatabaseHas('categories', [
            'name' => 'Konseling & Terapi',
            'slug' => 'konseling-terapi',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('categories', [
            'name' => 'Coaching',
            'slug' => 'coaching',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('categories', [
            'name' => 'Konsultasi Ahli / Advisory',
            'slug' => 'konsultasi-ahli-advisory',
            'is_active' => true,
        ]);

        $advisory = Category::query()->where('slug', 'konsultasi-ahli-advisory')->firstOrFail();
        $healthNutrition = SubCategory::query()
            ->where('category_id', $advisory->id)
            ->where('slug', 'health-nutrition')
            ->firstOrFail();

        $this->assertSame('Health & Nutrition', $healthNutrition->name);
        $this->assertDatabaseMissing('sub_categories', ['name' => 'Health/Nutrition']);
        $this->assertDatabaseHas('skills', [
            'sub_category_id' => $healthNutrition->id,
            'name' => 'Nutritional assessment & Dietary planning',
            'slug' => 'nutritional-assessment-dietary-planning',
        ]);
    }

    #[Test]
    public function admin_can_view_skill_taxonomy_hierarchy(): void
    {
        $category = Category::factory()->active()->create(['name' => 'Business', 'slug' => 'business']);
        $subCategory = SubCategory::factory()->active()->forCategory($category)->create([
            'name' => 'Market Entry',
            'slug' => 'market-entry',
        ]);
        Skill::factory()->active()->forSubCategory($subCategory)->create([
            'name' => 'Go-to-market',
            'slug' => 'go-to-market',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.skills.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Skills/Index')
                ->where('stats.categories', 1)
                ->where('stats.subCategories', 1)
                ->where('stats.skills', 1)
                ->where('stats.activeSkills', 1)
                ->where('categories.0.name', 'Business')
                ->where('categories.0.subCategories.0.name', 'Market Entry')
                ->where('categories.0.subCategories.0.skills.0.name', 'Go-to-market')
            );
    }

    #[Test]
    public function admin_can_manage_category_subcategory_and_skill_from_taxonomy_routes(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.skills.categories.store'), [
                'name' => 'Business Strategy',
                'description' => 'Strategic advisory category.',
                'display_order' => 1,
                'is_active' => true,
            ])
            ->assertRedirect();

        $category = Category::query()->where('slug', 'business-strategy')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.skills.sub-categories.store'), [
                'category_id' => $category->id,
                'name' => 'Market Expansion',
                'display_order' => 1,
                'is_active' => true,
            ])
            ->assertRedirect();

        $subCategory = SubCategory::query()->where('slug', 'market-expansion')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.skills.items.store'), [
                'sub_category_id' => $subCategory->id,
                'name' => 'Pricing Strategy',
                'description' => 'Pricing and packaging guidance.',
                'is_active' => true,
            ])
            ->assertRedirect();

        $skill = Skill::query()->where('slug', 'pricing-strategy')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.skills.categories.update', $category), [
                'name' => 'Growth Strategy',
                'slug' => 'growth-strategy',
                'description' => 'Growth advisory category.',
                'display_order' => 2,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->put(route('admin.skills.sub-categories.update', $subCategory), [
                'category_id' => $category->id,
                'name' => 'Market Growth',
                'slug' => 'market-growth',
                'display_order' => 2,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->put(route('admin.skills.items.update', $skill), [
                'sub_category_id' => $subCategory->id,
                'name' => 'Revenue Strategy',
                'slug' => 'revenue-strategy',
                'description' => 'Revenue model guidance.',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Growth Strategy',
            'slug' => 'growth-strategy',
        ]);
        $this->assertDatabaseHas('sub_categories', [
            'id' => $subCategory->id,
            'name' => 'Market Growth',
            'slug' => 'market-growth',
        ]);
        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'name' => 'Revenue Strategy',
            'slug' => 'revenue-strategy',
        ]);

        $this->actingAs($admin)->patch(route('admin.skills.items.toggle', $skill))->assertRedirect();
        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'is_active' => false,
        ]);

        $this->actingAs($admin)->delete(route('admin.skills.sub-categories.destroy', $subCategory))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.skills.categories.destroy', $category))->assertRedirect();

        $this->assertDatabaseMissing('skills', [
            'id' => $skill->id,
        ]);
        $this->assertDatabaseMissing('sub_categories', [
            'id' => $subCategory->id,
        ]);
        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }

    #[Test]
    public function admin_can_reorder_categories(): void
    {
        $admin = $this->admin();
        $categoryA = Category::factory()->active()->create(['name' => 'Cat A', 'display_order' => 1]);
        $categoryB = Category::factory()->active()->create(['name' => 'Cat B', 'display_order' => 2]);

        $this->actingAs($admin)
            ->put(route('admin.skills.categories.reorder'), [
                'ids' => [$categoryB->id, $categoryA->id]
            ])
            ->assertRedirect();

        $this->assertEquals(1, $categoryB->fresh()->display_order);
        $this->assertEquals(2, $categoryA->fresh()->display_order);
    }

    #[Test]
    public function admin_can_reorder_subcategories(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->active()->create();
        $subA = SubCategory::factory()->active()->forCategory($category)->create(['name' => 'Sub A', 'display_order' => 1]);
        $subB = SubCategory::factory()->active()->forCategory($category)->create(['name' => 'Sub B', 'display_order' => 2]);

        $this->actingAs($admin)
            ->put(route('admin.skills.sub-categories.reorder'), [
                'ids' => [$subB->id, $subA->id]
            ])
            ->assertRedirect();

        $this->assertEquals(1, $subB->fresh()->display_order);
        $this->assertEquals(2, $subA->fresh()->display_order);
    }

    #[Test]
    public function regular_user_cannot_access_skill_taxonomy(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        $this->actingAs($user)
            ->get(route('admin.skills.index'))
            ->assertForbidden();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }
}
