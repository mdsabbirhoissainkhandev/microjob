<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function loginForm()
    {
        if (Auth::check()) return redirect('/marketplace');
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors(['email' => 'The provided credentials are incorrect.'])->withInput();
        }

        if ($user->status === UserStatus::Suspended) {
            return back()->withErrors(['email' => 'Your account has been suspended.'])->withInput();
        }

        // Start Laravel session
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Also create a Sanctum token for JS API calls
        // Delete old tokens to avoid buildup
        $user->tokens()->where('name', 'web-session')->delete();
        $token = $user->createToken('web-session')->plainTextToken;

        // Store in session so the layout can inject it into JS
        session(['api_token' => $token]);

        // Ensure wallet exists
        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['available_balance' => 0, 'pending_balance' => 0, 'currency' => 'BDT']
        );

        return redirect()->intended('/marketplace');
    }

    public function registerForm()
    {
        if (Auth::check()) return redirect('/marketplace');
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'country'  => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => UserRole::User,
            'status'   => UserStatus::Active,
            'country'  => $request->country,
        ]);

        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['available_balance' => 0, 'pending_balance' => 0, 'currency' => 'BDT']
        );

        Auth::login($user);
        $request->session()->regenerate();

        $user->tokens()->where('name', 'web-session')->delete();
        $token = $user->createToken('web-session')->plainTextToken;
        session(['api_token' => $token]);

        return redirect('/marketplace');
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
}
