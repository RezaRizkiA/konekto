<?php

namespace Tests\Feature\Auth;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    #[Test]
    public function logout_with_a_stale_csrf_token_redirects_to_welcome(): void
    {
        $request = Request::create('/logout', 'POST');
        $request->setLaravelSession($this->app['session']->driver());
        $request->session()->start();

        $response = $this->app
            ->make(ExceptionHandler::class)
            ->render($request, new TokenMismatchException('CSRF token mismatch.'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('welcome'), $response->headers->get('Location'));
        $this->assertSame(
            'Sesi Anda sudah berakhir. Silakan login kembali jika ingin melanjutkan.',
            $request->session()->get('warning'),
        );
    }
}
