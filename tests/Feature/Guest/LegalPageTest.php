<?php

declare(strict_types=1);

namespace Tests\Feature\Guest;

use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class LegalPageTest extends TestCase
{
    #[Test]
    public function terms_page_is_available(): void
    {
        $this->get(route('terms'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guest/Legal/Terms')
                ->where('effectiveDate', 'June 25, 2026')
            );
    }

    #[Test]
    public function privacy_page_is_available(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guest/Legal/Privacy')
                ->where('effectiveDate', 'June 25, 2026')
            );
    }
}
