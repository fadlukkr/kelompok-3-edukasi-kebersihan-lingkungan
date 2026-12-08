<?php

namespace Tests\Feature;

use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

class CookieSecurityTest extends TestCase
{
    public function test_session_and_csrf_cookies_have_secure_flag_when_request_is_https(): void
    {
        $response = $this->withServerVariables([
            'HTTPS' => 'on',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('/login');

        $response->assertOk();

        $cookies = collect($response->headers->getCookies())
            ->keyBy(fn (Cookie $cookie): string => $cookie->getName());

        $sessionCookieName = config('session.cookie');

        $this->assertTrue($cookies->has($sessionCookieName));
        $this->assertTrue($cookies->has('XSRF-TOKEN'));

        foreach ([$sessionCookieName, 'XSRF-TOKEN'] as $cookieName) {
            $cookie = $cookies->get($cookieName);
            $this->assertTrue($cookie->isSecure(), "Cookie {$cookieName} harus memiliki flag Secure pada HTTPS.");
            $this->assertTrue($cookie->isHttpOnly(), "Cookie {$cookieName} harus memiliki flag HttpOnly.");
            $this->assertSame('lax', $cookie->getSameSite());
        }
    }

    public function test_session_and_csrf_cookies_have_secure_flag_when_config_secure_is_enabled(): void
    {
        config(['session.secure' => true]);

        $response = $this->get('/login');

        $response->assertOk();

        $cookies = collect($response->headers->getCookies())
            ->keyBy(fn (Cookie $cookie): string => $cookie->getName());

        $sessionCookieName = config('session.cookie');

        $this->assertTrue($cookies->get($sessionCookieName)->isSecure());
        $this->assertTrue($cookies->get('XSRF-TOKEN')->isSecure());
    }

    public function test_session_and_csrf_cookies_allow_local_http_when_secure_is_disabled(): void
    {
        config(['session.secure' => false]);

        $response = $this->get('http://localhost/login');

        $response->assertOk();

        $cookies = collect($response->headers->getCookies())
            ->keyBy(fn (Cookie $cookie): string => $cookie->getName());

        $sessionCookieName = config('session.cookie');

        $this->assertFalse($cookies->get($sessionCookieName)->isSecure());
        $this->assertFalse($cookies->get('XSRF-TOKEN')->isSecure());
    }
}
