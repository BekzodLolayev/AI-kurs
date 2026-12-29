<?php

namespace App\MoonShine;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use MoonShine\Laravel\Http\Requests\LoginFormRequest;

/** Tinglovchi va bloklanganlar oddiy "parol noto'g'ri" xabarini oladi: hisob borligi oshkor bo'lmaydi. */
class RejectLearnerLogin
{
    public function handle(LoginFormRequest $request, Closure $next): mixed
    {
        $user = User::query()->where('email', $request->string('username')->toString())->first();

        if ($user && ! $user->canUsePanel()) {
            RateLimiter::hit($request->getThrottleKey());

            throw ValidationException::withMessages(['username' => __('moonshine::auth.failed')]);
        }

        return $next($request);
    }
}
