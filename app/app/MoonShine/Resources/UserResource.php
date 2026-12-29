<?php

namespace App\MoonShine\Resources;

use App\Models\User;
use App\MoonShine\Pages\UserFormPage;
use App\MoonShine\Pages\UserIndexPage;
use App\MoonShine\Panel;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Crud\JsonResponse;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;

class UserResource extends PanelResource
{
    protected string $model = User::class;

    protected string $column = 'email';

    public function getTitle(): string
    {
        return __('panel.menu.users');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [UserIndexPage::class, UserFormPage::class];
    }

    protected function search(): array
    {
        return ['name', 'surname', 'email'];
    }

    /** @return list<ActionButtonContract> */
    public function blockButtons(): array
    {
        $button = fn (string $name, string $icon, bool $forBlocked) => ActionButton::make(__("panel.user.{$name}"))
            ->icon($icon)
            ->method('toggleBlock', resource: $this)
            ->async(HttpMethod::POST)
            ->withConfirm(
                title: __("panel.user.{$name}"),
                content: __("panel.user.{$name}_confirm"),
                button: __("panel.user.{$name}"),
                name: fn (?User $user) => "user-{$name}-{$user?->id}",
            )
            ->canSee(fn (?User $user): bool => $user !== null
                && $user->isBlocked() === $forBlocked
                && Panel::can('restrict', $user));

        return [$button('block', 'lock-closed', false), $button('unblock', 'lock-open', true), $this->verifyButton()];
    }

    /** Tasdiqlash xati yetib bormagan tinglovchi uchun. */
    private function verifyButton(): ActionButtonContract
    {
        return ActionButton::make(__('panel.user.verify'))
            ->icon('envelope')
            ->method('verifyEmail', resource: $this)
            ->async(HttpMethod::POST)
            ->withConfirm(
                title: __('panel.user.verify'),
                content: __('panel.user.verify_confirm'),
                button: __('panel.user.verify'),
                name: fn (?User $user) => "user-verify-{$user?->id}",
            )
            ->canSee(fn (?User $user): bool => $user !== null && $user->isLearner() && $user->email_verified_at === null && Panel::can('update', $user));
    }

    #[AsyncMethod]
    public function verifyEmail(): JsonResponse
    {
        $user = $this->getItem();
        Panel::authorize('update', $user);
        $user->markEmailAsVerified();

        return JsonResponse::make()->toast(__('panel.user.verified_done'), ToastType::SUCCESS)->redirect($this->getIndexPageUrl());
    }

    /** Hisobni administrator ochsa, email manziliga u javob beradi. */
    protected function beforeCreating(DataWrapperContract $item): DataWrapperContract
    {
        $item->getOriginal()->email_verified_at = now();

        return $item;
    }

    #[AsyncMethod]
    public function toggleBlock(): JsonResponse
    {
        $user = $this->getItem();
        Panel::authorize('restrict', $user);

        $user->forceFill(['blocked_at' => $user->isBlocked() ? null : now()])->save();

        return JsonResponse::make()
            ->toast(__($user->isBlocked() ? 'panel.user.blocked_done' : 'panel.user.unblocked_done'), ToastType::SUCCESS)
            ->redirect($this->getIndexPageUrl());
    }
}
