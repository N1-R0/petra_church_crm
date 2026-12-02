<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name', 'Petra Church CRM'),
                'organization' => config('app.organization_name', 'Petra Church'),
                'support_email' => config('app.support_email', 'finance@petrachurch.org'),
            ],
            'features' => [
                'outreach' => (bool) config('features.outreach', true),
                'prayer' => (bool) config('features.prayer', true),
                'testimonies' => (bool) config('features.testimonies', true),
                'giving' => (bool) config('features.giving', true),
                'donations' => (bool) config('features.giving', true),
                'finance_portal' => (bool) config('features.finance_portal', true),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'member_id' => $user->member_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'canonical_role' => $user->canonicalRole(),
                    'permissions' => $user->effectivePermissions(),
                    'giving_permissions' => $user->effectiveGivingPermissions(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }
}
