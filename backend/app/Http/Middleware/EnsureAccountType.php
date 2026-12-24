<?php

namespace App\Http\Middleware;

use App\Enums\AccountType;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountType
{
    use ApiResponse;

    public function handle(Request $request, Closure $next, string $accountType): Response
    {
        $user = $request->user();
        $expected = AccountType::from($accountType);

        $matches = $expected === AccountType::Admin
            ? $user?->isAdmin()
            : $user?->account_type === $expected;

        if (! $matches) {
            if ($request->expectsJson()) {
                return $this->error('This account type cannot access this resource.', 403);
            }

            abort(403, 'This account type cannot access this resource.');
        }

        return $next($request);
    }
}
