<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ExpertStatus;
use App\Actions\Experts\GetFilteredExpertsAction;
use App\Http\Resources\Expert\ExpertCardResource;
use App\Models\Category;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\Skill;
use App\Models\SubCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

final class ExpertSearchIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_expert_searchable_array_contains_stable_filters_and_numeric_price_fields(): void
    {
        $category = Category::factory()->create([
            'name' => 'Business Strategy',
            'slug' => 'business-strategy',
        ]);
        $subCategory = SubCategory::factory()->create([
            'category_id' => $category->id,
            'name' => 'Market Entry',
            'slug' => 'market-entry',
        ]);
        $skill = Skill::factory()->create([
            'sub_category_id' => $subCategory->id,
            'name' => 'Go To Market',
            'slug' => 'go-to-market',
        ]);
        $expert = Expert::withoutSyncingToSearch(fn () => Expert::factory()->approved()->create([
            'profession' => 'Strategic Market Analyst',
            'bio' => 'Helps teams enter new markets.',
            'rating' => 4.8,
            'total_reviews' => 12,
        ]));

        $expert->skills()->attach($skill);

        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'key' => 'standard',
            'name' => 'Standard Strategy',
            'price' => 1500000,
            'is_active' => true,
        ]);

        $searchable = $expert->fresh()->toSearchableArray();

        $this->assertSame(ExpertStatus::Approved->value, $searchable['status']);
        $this->assertContains('business-strategy', $searchable['category_slugs']);
        $this->assertContains('market-entry', $searchable['subcategory_slugs']);
        $this->assertContains('go-to-market', $searchable['skill_slugs']);
        $this->assertContains($category->id, $searchable['category_ids']);
        $this->assertContains($subCategory->id, $searchable['subcategory_ids']);
        $this->assertContains($skill->id, $searchable['skill_ids']);
        $this->assertSame(1500000.0, $searchable['min_price']);
        $this->assertTrue($searchable['has_active_package']);
        $this->assertSame(1500000.0, $searchable['price_sort_asc']);
        $this->assertSame(1500000.0, $searchable['price_sort_desc']);
    }

    public function test_only_approved_experts_should_be_searchable(): void
    {
        $this->assertTrue(Expert::factory()->approved()->make()->shouldBeSearchable());
        $this->assertFalse(Expert::factory()->pending()->make()->shouldBeSearchable());
        $this->assertFalse(Expert::factory()->rejected()->make()->shouldBeSearchable());
        $this->assertFalse(Expert::factory()->suspended()->make()->shouldBeSearchable());
    }

    public function test_expert_without_active_package_indexes_null_min_price_and_does_not_render_zero_price(): void
    {
        $expert = Expert::withoutSyncingToSearch(fn () => Expert::factory()->approved()->create());

        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'key' => 'inactive',
            'name' => 'Inactive Package',
            'price' => 0,
            'is_active' => false,
        ]);

        $expert = $expert->fresh()->load(['user:id,name,avatar', 'consultationPackages']);
        $searchable = $expert->toSearchableArray();
        $resource = (new ExpertCardResource($expert))->resolve();

        $this->assertNull($searchable['min_price']);
        $this->assertFalse($searchable['has_active_package']);
        $this->assertSame(999999999.0, $searchable['price_sort_asc']);
        $this->assertSame(-1.0, $searchable['price_sort_desc']);
        $this->assertSame('Harga belum tersedia', $resource['price']);
    }

    public function test_search_falls_back_to_database_when_meilisearch_is_unreachable(): void
    {
        Config::set('scout.driver', 'meilisearch');
        Config::set('scout.meilisearch.host', 'http://127.0.0.1:1');
        Config::set('scout.meilisearch.key', '');

        $category = Category::factory()->active()->create([
            'name' => 'Business',
            'slug' => 'business',
        ]);
        $subCategory = SubCategory::factory()->active()->forCategory($category)->create([
            'name' => 'Coaching',
            'slug' => 'coaching',
        ]);
        $skill = Skill::factory()->active()->forSubCategory($subCategory)->create([
            'name' => 'Leadership',
            'slug' => 'leadership',
        ]);

        $expert = Expert::withoutSyncingToSearch(fn () => Expert::factory()->approved()->create([
            'profession' => 'Strategy Coach',
            'bio' => 'Helps executives with leadership and coaching.',
        ]));
        $expert->skills()->attach($skill);

        $result = (new GetFilteredExpertsAction)->handle(
            Category::query()->get(),
            [
                'category' => null,
                'subcategory' => null,
                'skills' => [],
                'sort' => 'recommended',
                'search' => 'coach',
                'min_rating' => null,
                'price' => null,
                'available' => null,
            ],
        );

        $this->assertCount(1, $result);
        $this->assertSame('Search Results', $result->first()['category']);
        $this->assertCount(1, $result->first()['experts']);
    }
}
