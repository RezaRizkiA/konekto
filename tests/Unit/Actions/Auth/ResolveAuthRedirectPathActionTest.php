<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Auth;

use App\Actions\Auth\ResolveAuthRedirectPathAction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ResolveAuthRedirectPathActionTest extends TestCase
{
    #[Test]
    public function it_accepts_local_paths(): void
    {
        $resolved = (new ResolveAuthRedirectPathAction)->handle(
            '/experts/product-strategy?tab=packages#booking',
            '/experts',
        );

        $this->assertSame('/experts/product-strategy?tab=packages#booking', $resolved);
    }

    #[Test]
    #[DataProvider('unsafeRedirects')]
    public function it_rejects_unsafe_redirects(?string $redirectTo): void
    {
        $resolved = (new ResolveAuthRedirectPathAction)->handle($redirectTo, '/experts');

        $this->assertSame('/experts', $resolved);
    }

    /**
     * @return array<string, array{0: string|null}>
     */
    public static function unsafeRedirects(): array
    {
        return [
            'missing value' => [null],
            'empty value' => [''],
            'absolute URL' => ['https://evil.example/path'],
            'protocol-relative URL' => ['//evil.example/path'],
            'backslash authority' => ['/\\evil.example/path'],
            'mixed slash authority' => ['/\evil.example/path'],
            'control character' => ["/experts\nLocation: https://evil.example"],
        ];
    }
}
