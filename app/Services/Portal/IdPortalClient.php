<?php

declare(strict_types=1);

namespace App\Services\Portal;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Fetches the apps a user may open from Thijssensoftware ID, for the in-app
 * portal / app switcher. Talks to ID's client-credentials endpoint and fails
 * soft: on any error the switcher says it could not load the apps, and the page
 * itself is unaffected.
 */
final class IdPortalClient
{
    private const TOKEN_CACHE_KEY = 'portal-client-token';

    private const UNAVAILABLE_CACHE_KEY = 'portal-unavailable';

    /** How long to leave ID alone after it did not answer, in seconds. */
    private const RETRY_AFTER = 30;

    /** Every page waits for this call, so ID gets this many seconds to answer. */
    private const TIMEOUT = 3;

    /**
     * `available` is false when ID did not answer, so the switcher can tell that
     * apart from someone who has no other apps.
     *
     * @return array{available: bool, apps: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string, current: bool}>, categories: list<array{category: string, apps: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string, current: bool}>}>}
     */
    public function appsFor(User $user): array
    {
        $found = $this->configured() ? $this->cached($user) : null;

        if ($found === null) {
            return ['available' => false, 'apps' => [], 'categories' => []];
        }

        return [
            'available' => true,
            'apps' => $this->withCurrent($found['applications']),
            'categories' => array_map(
                fn (array $group): array => [
                    'category' => $group['category'],
                    'apps' => $this->withCurrent($group['apps']),
                ],
                $found['categories'],
            ),
        ];
    }

    /**
     * A failure is not cached as an empty list, which would hide the apps for the
     * whole TTL. It is remembered only briefly, so that an ID that hangs slows
     * down one page and not every one.
     *
     * @return array{applications: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string}>, categories: list<array{category: string, apps: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string}>}>}|null
     */
    private function cached(User $user): ?array
    {
        $key = 'portal-apps:v2:'.sha1($user->email);

        $cached = Cache::get($key);

        if (is_array($cached)) {
            /** @var array{applications: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string}>, categories: list<array{category: string, apps: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string}>}>} $cached */
            return $cached;
        }

        if (Cache::has(self::UNAVAILABLE_CACHE_KEY)) {
            return null;
        }

        $fetched = $this->fetch($user);

        if ($fetched === null) {
            Cache::put(self::UNAVAILABLE_CACHE_KEY, true, self::RETRY_AFTER);

            return null;
        }

        Cache::put($key, $fetched, Config::integer('services.thijssensoftware.portal_cache_ttl', 300));

        return $fetched;
    }

    /**
     * @param  list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string}>  $apps
     * @return list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string, current: bool}>
     */
    private function withCurrent(array $apps): array
    {
        $currentSlug = Config::string('services.thijssensoftware.slug');

        return array_map(
            fn (array $app): array => [...$app, 'current' => $app['slug'] === $currentSlug],
            $apps,
        );
    }

    /**
     * @return array{applications: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string}>, categories: list<array{category: string, apps: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string}>}>}|null
     */
    private function fetch(User $user): ?array
    {
        try {
            $token = $this->token();

            if ($token === null) {
                return null;
            }

            $response = Http::timeout(self::TIMEOUT)
                ->connectTimeout(self::TIMEOUT)
                ->withToken($token)
                ->acceptJson()
                ->asJson()
                ->post($this->url('/api/portal/apps'), ['email' => $user->email]);

            if ($response->failed()) {
                return null;
            }

            /** @var list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string}> $applications */
            $applications = $response->json('applications', []);

            /** @var list<array{category: string, apps: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string}>}> $categories */
            $categories = $response->json('categories', []);

            return ['applications' => $applications, 'categories' => $categories];
        } catch (Throwable) {
            return null;
        }
    }

    private function token(): ?string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);

        if (is_string($cached)) {
            return $cached;
        }

        $response = Http::timeout(self::TIMEOUT)->connectTimeout(self::TIMEOUT)->acceptJson()->asForm()->post($this->url('/oauth/token'), [
            'grant_type' => 'client_credentials',
            'client_id' => Config::string('services.thijssensoftware.client_id'),
            'client_secret' => Config::string('services.thijssensoftware.client_secret'),
        ]);

        if ($response->failed()) {
            return null;
        }

        $token = $response->json('access_token');
        $expiresIn = $response->json('expires_in');
        $ttl = is_numeric($expiresIn) ? (int) $expiresIn : 600;

        if (! is_string($token)) {
            return null;
        }

        Cache::put(self::TOKEN_CACHE_KEY, $token, max(60, $ttl - 30));

        return $token;
    }

    private function configured(): bool
    {
        return filled(Config::get('services.thijssensoftware.base_url'))
            && filled(Config::get('services.thijssensoftware.client_id'))
            && filled(Config::get('services.thijssensoftware.client_secret'));
    }

    private function url(string $path): string
    {
        return rtrim(Config::string('services.thijssensoftware.base_url'), '/').$path;
    }
}
