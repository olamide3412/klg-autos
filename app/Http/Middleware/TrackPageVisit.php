<?php

namespace App\Http\Middleware;

use App\Models\Car;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lightweight, zero-delay page visit tracker (matching skynet_digital_pos pattern).
 *
 * Uses Laravel's Terminable Middleware pattern: handle() passes straight through
 * and terminate() runs AFTER the HTTP response has already been flushed to the
 * browser, performing a single atomic daily upsert into `page_visit_stats`.
 */
class TrackPageVisit
{
    /**
     * Per-visitor cooldown per page (in seconds) to prevent refreshes,
     * filter/pagination reloads, and quick back-and-forth from inflating counts.
     */
    private const COOLDOWN_SECONDS = 300; // 5 minutes

    /**
     * Route name fragments that represent non-page actions or internal analytics.
     */
    private const IGNORED_FRAGMENTS = [
        '.export',
        '.download',
        '.template',
        '.upload',
        '.api.',
        'sitemap',
        'robots',
        'admin.analytics.',
        'sanctum.',
        'ignition.',
        'debugbar.',
        'storage.',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            // Only count normal GET 200 page loads
            if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
                return;
            }

            // Skip Inertia partial reloads (e.g. search typing / lazy props)
            if ($request->headers->has('X-Inertia-Partial-Data')) {
                return;
            }

            // Only count HTML pages or full Inertia responses (skip JSON APIs / file streams)
            $isInertia = $response->headers->has('X-Inertia');
            $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
            $isHtml = str_contains($contentType, 'text/html');

            if (! $isInertia && ! $isHtml) {
                return;
            }

            $userAgent = (string) $request->userAgent();
            if ($this->isBot($userAgent)) {
                return;
            }

            $route = $request->route();
            $routeName = $route?->getName();
            if (! $routeName || strlen($routeName) > 120) {
                return;
            }

            $lowerName = strtolower($routeName);
            foreach (self::IGNORED_FRAGMENTS as $fragment) {
                if (str_contains($lowerName, $fragment)) {
                    return;
                }
            }

            $portal = $this->resolvePortal($routeName);
            $carId = $this->resolveCarId($routeName, $request);

            // Deduplicate repeated visits by the same visitor to the same page within 5 minutes
            $actor = $this->resolveActorKey($request);
            $cacheKey = 'pv:' . md5("{$actor}:{$carId}:{$routeName}");
            if (! Cache::add($cacheKey, 1, self::COOLDOWN_SECONDS)) {
                return;
            }

            $deviceType = $this->detectDeviceType($userAgent);
            $today = now()->toDateString();
            $now = now()->toDateTimeString();

            $driver = DB::connection()->getDriverName();

            if ($driver === 'sqlite') {
                DB::statement(
                    'INSERT INTO "page_visit_stats" ("visit_date", "route_name", "portal", "car_id", "device_type", "visits_count", "created_at", "updated_at")
                     VALUES (?, ?, ?, ?, ?, 1, ?, ?)
                     ON CONFLICT("visit_date", "route_name", "car_id", "device_type")
                     DO UPDATE SET "visits_count" = "visits_count" + 1, "updated_at" = excluded."updated_at"',
                    [$today, $routeName, $portal, $carId, $deviceType, $now, $now]
                );
            } else {
                DB::statement(
                    'INSERT INTO `page_visit_stats` (`visit_date`, `route_name`, `portal`, `car_id`, `device_type`, `visits_count`, `created_at`, `updated_at`)
                     VALUES (?, ?, ?, ?, ?, 1, ?, ?)
                     ON DUPLICATE KEY UPDATE `visits_count` = `visits_count` + 1, `updated_at` = VALUES(`updated_at`)',
                    [$today, $routeName, $portal, $carId, $deviceType, $now, $now]
                );
            }
        } catch (\Throwable) {
            // Never interrupt or fail a user request due to analytics
        }
    }

    private function resolvePortal(string $routeName): string
    {
        if (str_starts_with($routeName, 'admin.') || $routeName === 'dashboard') {
            return 'admin';
        }

        return 'public';
    }

    private function resolveCarId(string $routeName, Request $request): int
    {
        if ($routeName !== 'cars.show') {
            return 0;
        }

        $slug = (string) $request->route('slug', '');
        if ($slug === '') {
            return 0;
        }

        return (int) (Car::where('slug', $slug)->value('id') ?? 0);
    }

    private function resolveActorKey(Request $request): string
    {
        $userId = $request->user()?->getAuthIdentifier();
        if ($userId !== null) {
            return 'u_' . $userId;
        }
        if ($request->hasSession() && $request->cookies->has((string) config('session.cookie'))) {
            return 's_' . $request->session()->getId();
        }

        return 'ip_' . $request->ip() . '|' . substr((string) $request->userAgent(), 0, 80);
    }

    private function detectDeviceType(string $userAgent): string
    {
        if ($userAgent === '') {
            return 'desktop';
        }
        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $userAgent)) {
            return 'tablet';
        }
        if (preg_match('/mobile|iphone|ipod|android.*mobile|blackberry|opera mini|iemobile|windows phone/i', $userAgent)) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function isBot(string $userAgent): bool
    {
        if ($userAgent === '') {
            return false;
        }

        return (bool) preg_match('/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|whatsapp|telegrambot|lighthouse|headlesschrome/i', $userAgent);
    }
}
