<?php

namespace App\Http\Controllers\Web;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmployerRegistrationRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\WorkerRegistrationRequest;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly RegistrationService $registrationService) {}

    public function loginForm()
    {
        if (Auth::check()) {
            return redirect('/marketplace');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        return $this->completeLogin($request, $this->authenticate($request));
    }

    public function loginWorkerForm()
    {
        if (Auth::check()) {
            return redirect($this->dashboardPath(Auth::user()));
        }

        return view('auth.login-worker');
    }

    public function loginEmployerForm()
    {
        if (Auth::check()) {
            return redirect($this->dashboardPath(Auth::user()));
        }

        return view('auth.login-employer');
    }

    public function loginWorker(LoginRequest $request)
    {
        return $this->completeLogin($request, $this->authenticate($request, AccountType::Worker));
    }

    public function loginEmployer(LoginRequest $request)
    {
        return $this->completeLogin($request, $this->authenticate($request, AccountType::Employer));
    }

    public function loginAdminForm()
    {
        if (Auth::check()) {
            return redirect($this->dashboardPath(Auth::user()));
        }

        return view('auth.login-admin');
    }

    public function loginAdmin(LoginRequest $request)
    {
        return $this->completeLogin($request, $this->authenticateAdmin($request));
    }

    public function registerForm()
    {
        if (Auth::check()) {
            return redirect('/marketplace');
        }

        return view('auth.register');
    }

    public function registerWorkerForm()
    {
        if (Auth::check()) {
            return redirect($this->dashboardPath(Auth::user()));
        }

        return view('auth.register-worker');
    }

    public function registerEmployerForm()
    {
        if (Auth::check()) {
            return redirect($this->dashboardPath(Auth::user()));
        }

        return view('auth.register-employer');
    }

    public function register(RegisterRequest $request)
    {
        return $this->completeRegistration($request, AccountType::Worker);
    }

    public function registerWorker(WorkerRegistrationRequest $request)
    {
        return $this->completeRegistration($request, AccountType::Worker);
    }

    public function registerEmployer(EmployerRegistrationRequest $request)
    {
        return $this->completeRegistration($request, AccountType::Employer);
    }

    public function logout(Request $request)
    {
        // Revoke web-session Sanctum token
        if ($user = Auth::user()) {
            $user->tokens()->where('name', 'web-session')->delete();
        }
        session()->forget('api_token');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    private function authenticate(LoginRequest $request, ?AccountType $expectedType = null): User
    {
        $user = User::where('email', $request->email)->first();

        if (! $user
            || ! Hash::check($request->password, $user->password)
            || ($expectedType !== null && $user->account_type !== $expectedType)
            || ! $user->isActive()
        ) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        return $user;
    }

    private function authenticateAdmin(LoginRequest $request): User
    {
        $user = User::where('email', $request->email)->first();

        if (! $user
            || ! Hash::check($request->password, $user->password)
            || ! $user->isAdmin()
            || ! $user->isActive()
        ) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        return $user;
    }

    private function completeLogin(LoginRequest $request, User $user)
    {
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->refreshWebToken($user);

        return redirect()->intended($this->dashboardPath($user));
    }

    private function completeRegistration(RegisterRequest|WorkerRegistrationRequest|EmployerRegistrationRequest $request, AccountType $accountType)
    {
        $user = $this->registrationService->register($request->validated(), $accountType);

        Auth::login($user);
        $request->session()->regenerate();
        $this->refreshWebToken($user);

        return redirect()->intended($this->dashboardPath($user));
    }

    private function refreshWebToken(User $user): void
    {
        $user->tokens()->where('name', 'web-session')->delete();
        session(['api_token' => $user->createToken('web-session')->plainTextToken]);
    }

    private function dashboardPath(User $user): string
    {
        return match ($user->account_type) {
            AccountType::Worker => '/worker/dashboard',
            AccountType::Employer => '/employer/dashboard',
            AccountType::Admin => '/admin',
        };
    }
}
