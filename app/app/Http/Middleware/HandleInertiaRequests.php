<?php

namespace App\Http\Middleware;

use App\Advisor\Visitor;
use App\Http\Controllers\Auth\GoogleController;
use App\Models\AdvisorSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        return [
            ...parent::share($request),
            'user' => fn () => ($user = Auth::guard('web')->user()) ? [
                'name' => $user->fullName(),
                'avatar' => $user->avatarUrl(),
            ] : null,
            // Panelga kirgan, lekin saytga kirmagan xodim: u kursni faqat ko'rib chiqadi.
            'isStaff' => fn () => ! Auth::guard('web')->check() && (bool) Auth::guard('moonshine')->user()?->canUsePanel(),
            'hasGoogle' => fn () => GoogleController::isReady(),
            'advisor' => fn () => ($settings = AdvisorSettings::current())->is_enabled ? [
                'greeting' => $settings->translated('greeting'),
                'owner' => Visitor::current($request)->token(),
                'company' => $settings->connection()->company(),
            ] : null,
            'status' => fn () => $request->session()->get('status'),
        ];
    }
}
