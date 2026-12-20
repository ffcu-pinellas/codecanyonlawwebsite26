<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GuardSession
{
    /**
     * Synchronize an additional auth guard with an already-authenticated user
     * without firing a Login event, so one authentication produces one alert.
     */
    public static function sync(string $guard, User $user, Request $request): void
    {
        $guardInstance = Auth::guard($guard);
        $guardInstance->setUser($user);
        $request->session()->put($guardInstance->getName(), $user->getAuthIdentifier());
        $request->session()->migrate(true);
    }
}