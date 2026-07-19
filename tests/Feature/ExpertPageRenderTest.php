<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Expert;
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
    public function experts_show_page_is_available_and_has_login_props(): void
    {
        $expert = Expert::factory()->approved()->create([
            'slug' => 'john-doe',
        ]);

        $this->get(route('experts.show', $expert))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Experts/Show')
                ->has('canLogin')
                ->has('canRegister')
            );
    }
}
