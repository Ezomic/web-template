<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\Portal\IdPortalClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();

    config(['services.thijssensoftware' => [
        'base_url' => 'https://id.test',
        'client_id' => 'client-id',
        'client_secret' => 'client-secret',
        'slug' => 'web',
        'portal_cache_ttl' => 300,
    ]]);
});

/** What the switcher gets when ID did not answer. */
function portalUnavailable(): array
{
    return ['available' => false, 'apps' => [], 'categories' => []];
}

function portalUser(): User
{
    return User::factory()->make(['email' => 'user@example.com']);
}

it('is unavailable when not configured', function () {
    config(['services.thijssensoftware.client_id' => null]);

    expect(app(IdPortalClient::class)->appsFor(portalUser()))->toBe(portalUnavailable());
});

it('fetches apps and marks the current one', function () {
    Http::fake([
        'id.test/oauth/token' => Http::response(['access_token' => 'tok', 'expires_in' => 600]),
        'id.test/api/portal/apps' => Http::response(['applications' => [
            ['slug' => 'web', 'name' => 'Web', 'initials' => 'W', 'accent' => null, 'launch_url' => 'https://web.test'],
            ['slug' => 'billr', 'name' => 'Billr', 'initials' => 'B', 'accent' => '#fff', 'launch_url' => 'https://billr.test'],
        ], 'categories' => [
            ['category' => 'Money', 'apps' => [
                ['slug' => 'ledger', 'name' => 'Ledger', 'initials' => 'L', 'accent' => null, 'launch_url' => 'https://ledger.test'],
            ]],
        ]]),
    ]);

    $portal = app(IdPortalClient::class)->appsFor(portalUser());

    expect($portal['available'])->toBeTrue()
        ->and($portal['apps'])->toHaveCount(2)
        ->and($portal['apps'][0]['current'])->toBeTrue()
        ->and($portal['apps'][1]['current'])->toBeFalse()
        ->and($portal['categories'][0]['category'])->toBe('Money')
        ->and($portal['categories'][0]['apps'][0]['current'])->toBeFalse();
});

it('serves apps from the cache without re-fetching', function () {
    Cache::put('portal-apps:v2:'.sha1('user@example.com'), [
        'applications' => [
            ['slug' => 'billr', 'name' => 'Billr', 'initials' => 'B', 'accent' => null, 'launch_url' => 'https://billr.test'],
        ],
        'categories' => [],
    ], 300);

    Http::fake();

    $portal = app(IdPortalClient::class)->appsFor(portalUser());

    expect($portal['apps'])->toHaveCount(1)->and($portal['apps'][0]['current'])->toBeFalse();
    Http::assertNothingSent();
});

it('reuses a cached client token', function () {
    Cache::put('portal-client-token', 'cached-tok', 600);
    Http::fake([
        'id.test/api/portal/apps' => Http::response(['applications' => []]),
    ]);

    app(IdPortalClient::class)->appsFor(portalUser());

    Http::assertSent(fn ($request) => $request->url() === 'https://id.test/api/portal/apps'
        && $request->hasHeader('Authorization', 'Bearer cached-tok'));
});

it('fails soft when the token endpoint fails', function () {
    Http::fake(['id.test/oauth/token' => Http::response('', 500)]);

    expect(app(IdPortalClient::class)->appsFor(portalUser()))->toBe(portalUnavailable());
});

it('fails soft when the token response has no access token', function () {
    Http::fake(['id.test/oauth/token' => Http::response(['token_type' => 'Bearer'])]);

    expect(app(IdPortalClient::class)->appsFor(portalUser()))->toBe(portalUnavailable());
});

it('fails soft when the portal endpoint fails', function () {
    Http::fake([
        'id.test/oauth/token' => Http::response(['access_token' => 'tok', 'expires_in' => 600]),
        'id.test/api/portal/apps' => Http::response('', 503),
    ]);

    expect(app(IdPortalClient::class)->appsFor(portalUser()))->toBe(portalUnavailable());
});

it('fails soft when the request throws', function () {
    Http::fake(fn () => throw new ConnectionException('down'));

    expect(app(IdPortalClient::class)->appsFor(portalUser()))->toBe(portalUnavailable());
});

it('tells no apps apart from an ID that did not answer', function () {
    Http::fake([
        'id.test/oauth/token' => Http::response(['access_token' => 'tok', 'expires_in' => 600]),
        'id.test/api/portal/apps' => Http::response(['applications' => []]),
    ]);

    expect(app(IdPortalClient::class)->appsFor(portalUser()))
        ->toBe(['available' => true, 'apps' => [], 'categories' => []]);
});

// Every page asks for the apps, so an ID that hangs must not hold up each one.
it('leaves ID alone for half a minute after a failure, then asks again', function () {
    Http::fake(['id.test/oauth/token' => Http::response('', 500)]);

    app(IdPortalClient::class)->appsFor(portalUser());
    app(IdPortalClient::class)->appsFor(portalUser());

    Http::assertSentCount(1);

    $this->travel(31)->seconds();

    app(IdPortalClient::class)->appsFor(portalUser());

    Http::assertSentCount(2);
});
