<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\DeviceTokenRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendCodeRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth)
    {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->auth->register($request->validated());

        return $this->success([
            'user' => new UserResource($user),
        ], 'Registered. A verification code was sent to your email.', 201);
    }

    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $result = $this->auth->verifyEmail($request->validated()['phone'], $request->validated()['code']);

        return $this->success([
            'token' => $result['token'],
            'user' => new UserResource($result['user']),
        ], 'Email verified');
    }

    public function resendCode(ResendCodeRequest $request): JsonResponse
    {
        $this->auth->resendCode($request->validated()['phone']);

        return $this->success(null, 'If the account is waiting for verification, a new code was sent');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login($request->validated()['phone'], $request->validated()['password']);

        return $this->success([
            'token' => $result['token'],
            'user' => new UserResource($result['user']),
        ], 'Login successful');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());

        return $this->success(null, 'Logged out');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()), 'OK');
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->auth->updateProfile($request->user(), $request->validated());

        return $this->success(new UserResource($user), 'Profile updated');
    }

    public function deviceToken(DeviceTokenRequest $request): JsonResponse
    {
        $this->auth->setDeviceToken($request->user(), $request->validated()['fcm_token']);

        return $this->success(null, 'Device token saved');
    }
}