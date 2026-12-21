<?php

namespace App\Http\Middleware;

use App\Filament\Pages\ChangePassword;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->must_change_password) {
            return $next($request);
        }

        // Always allow logout and the ChangePassword page itself
        if (
            $request->routeIs('filament.admin.auth.logout') ||
            $request->routeIs('*.auth.logout') ||
            $request->routeIs(ChangePassword::getRouteName())
        ) {
            return $next($request);
        }

        // Allow Livewire update requests only when originating from the ChangePassword page
        if ($request->routeIs('livewire.*') || $request->is('livewire/*')) {
            $refererPath = (string) parse_url((string) $request->headers->get('referer', ''), PHP_URL_PATH);
            $changePasswordPath = (string) parse_url(ChangePassword::getUrl(), PHP_URL_PATH);

            if ($changePasswordPath !== '' && str_ends_with(rtrim($refererPath, '/'), rtrim($changePasswordPath, '/'))) {
                return $next($request);
            }
        }

        return redirect()->to(ChangePassword::getUrl());
    }
}
