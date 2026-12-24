<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmployerRegistrationRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\WorkerRegistrationRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\RegistrationService;
use App\Traits\ApiResponse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly RegistrationService $registrationService) {}

    /**
     * Register a new user account.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->registrationService->register($request->validated(), AccountType::Worker);

        return $this->registrationResponse($user);
    }

    public function registerWorker(WorkerRegistrationRequest $request): JsonResponse
    {
        $user = $this->registrationService->register($request->validated(), AccountType::Worker);

        return $this->registrationResponse($user);
    }

    public function registerEmployer(EmployerRegistrationRequest $request): JsonResponse
    {
        $user = $this->registrationService->register($request->validated(), AccountType::Employer);

        return $this->registrationResponse($user);
    }

    /**
     * Authenticate user credentials and return Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        return $this->loginResponseOrInactive($this->authenticate($request));
    }

    public function loginWorker(LoginRequest $request): JsonResponse
    {
        return $this->loginResponseOrInactive($this->authenticate($request, AccountType::Worker));
    }

    public function loginEmployer(LoginRequest $request): JsonResponse
    {
        return $this->loginResponseOrInactive($this->authenticate($request, AccountType::Employer));
    }

    /**
     * Revoke the current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Logged out successfully.');
    }

    /**
     * Send password reset link to user email.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? $this->success(null, __($status))
            : $this->error(__($status), 400);
    }

    /**
     * Reset user password using token.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? $this->success(null, __($status))
            : $this->error(__($status), 400);
    }

    private function authenticate(LoginRequest $request, ?AccountType $expectedType = null): User
    {
        $user = User::where('email', $request->email)->first();

        if (! $user
            || ! Hash::check($request->password, $user->password)
            || ($expectedType !== null && $user->account_type !== $expectedType)
        ) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        return $user;
    }

    private function registrationResponse(User $user): JsonResponse
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->success([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'User registered successfully.', 201);
    }

    private function loginResponse(User $user): JsonResponse
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->success([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'Logged in successfully.');
    }

    private function loginResponseOrInactive(User $user): JsonResponse
    {
        return $user->isActive()
            ? $this->loginResponse($user)
            : $this->error('Your account is not active.', 403);
    }
}
