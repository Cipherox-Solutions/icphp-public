<?php

declare(strict_types=1);

namespace App\Http;

use App\Kernel;
use Icphp\Actions\Caller;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The sample's HTTP front: the OpenAPI document, then every action under /rest. API clients send a bearer token;
 * the browser sends the session cookie, and on writes an X-CSRF-Token header equal to its XSRF-TOKEN cookie.
 */
final readonly class Gateway
{
    public const string SESSION_COOKIE = 'icphp_session';
    public const string CSRF_COOKIE = 'XSRF-TOKEN';
    public const string CSRF_HEADER = 'X-CSRF-Token';
    private const string CSRF_REFUSED = '{"ok":false,"status":403,"error":{"code":"forbidden",'
        . '"details":"The CSRF token is missing or wrong; reload the page."},"effects":[]}';

    public function __construct(private Kernel $kernel)
    {
    }

    public function handle(Request $request): Response
    {
        if ($request->getPathInfo() === '/openapi.json') {
            return new Response($this->kernel->rest()->openApi('icphp e2e', '1.0.0')->toJson(), 200, ['Content-Type' => 'application/json']);
        }
        $bearer = $request->headers->get('Authorization');
        if ($bearer !== null) {
            return $this->kernel->rest()->handle($request, Kernel::caller(match ($bearer) {
                'Bearer admin-token' => 'admin',
                'Bearer viewer-token' => 'viewer',
                default => '',
            }));
        }

        return $this->fromBrowser($request);
    }

    private function fromBrowser(Request $request): Response
    {
        $session = $request->cookies->getString(self::SESSION_COOKIE);
        if ($session === '') {
            return $this->kernel->rest()->handle($request, Kernel::caller(''));
        }
        if (!$request->isMethodSafe() && !self::hasCsrfToken($request)) {
            return self::csrfRefused();
        }

        return $this->kernel->rest()->handle($request, self::sessionCaller($session));
    }

    private static function sessionCaller(string $session): Caller
    {
        return Kernel::caller(match ($session) {
            'admin', 'viewer' => $session,
            default => '',
        });
    }

    private static function hasCsrfToken(Request $request): bool
    {
        $cookie = $request->cookies->getString(self::CSRF_COOKIE);
        $header = $request->headers->get(self::CSRF_HEADER) ?? '';

        return $cookie !== '' && hash_equals($cookie, $header);
    }

    private static function csrfRefused(): Response
    {
        return new Response(self::CSRF_REFUSED, 403, ['Content-Type' => 'application/json']);
    }
}
