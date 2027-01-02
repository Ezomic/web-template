<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Portal\IdPortalClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $workflowEnabled = Config::boolean('workflow.enabled');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'tagline' => config('app.tagline'),
            'auth' => [
                'user' => $request->user(),
            ],
            'workflow' => [
                'enabled' => $workflowEnabled,
            ],
            'portalApps' => fn (): array => $this->portal($request, $workflowEnabled)['apps'],
            'portalCategories' => fn (): array => $this->portal($request, $workflowEnabled)['categories'],
            'portalAvailable' => fn (): bool => $this->portal($request, $workflowEnabled)['available'],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * What the portal switcher shows. Only resolved in workflow mode with an
     * authenticated user. ID not being asked is not ID being unavailable.
     *
     * @return array{available: bool, apps: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string, current: bool}>, categories: list<array{category: string, apps: list<array{slug: string, name: string, initials: string, accent: string|null, launch_url: string, current: bool}>}>}
     */
    private function portal(Request $request, bool $workflowEnabled): array
    {
        $user = $request->user();

        if (! $workflowEnabled || ! $user instanceof User) {
            return ['available' => true, 'apps' => [], 'categories' => []];
        }

        return once(fn (): array => app(IdPortalClient::class)->appsFor($user));
    }
}
