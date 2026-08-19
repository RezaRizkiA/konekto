<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Experts;

use App\Actions\Experts\GetPopularSearchesAction;
use App\Models\Category;
use App\Models\Skill;
use App\Models\SubCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class GetPopularSearchesActionTest extends TestCase
{
    use RefreshDatabase;
    #[Test]
    public function it_falls_back_to_catalog_order_when_meilisearch_is_unreachable(): void
    {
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
        Skill::factory()->active()->forSubCategory($subCategory)->create([
            'name' => 'Leadership',
            'slug' => 'leadership',
        ]);

        $categories = Category::query()
            ->active()
            ->with('subCategories.skills')
            ->get();

        $result = (new GetPopularSearchesAction)->handle($categories, 2);

        $this->assertSame([
            [
                'label' => 'Business',
                'slug' => 'business',
                'count' => 0,
            ],
        ], $result['categories']);

        $this->assertSame([
            [
                'label' => 'Leadership',
                'slug' => 'leadership',
                'count' => 0,
            ],
        ], $result['skills']);
    }
}
