<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use App\Services\Contracts\AuthServiceInterface;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function __construct(
        protected AuthServiceInterface $authService
    ) {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        return $this->created(
            $this->authService->register($request->validated()),
            'Dang ky thanh cong.'
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return $this->success($this->authService->login($request->validated()), 'Dang nhap thanh cong.');
    }

    /**
     * @throws JWTException
     */
    public function me(): JsonResponse
    {
        /** @var User|null $user */
        $user = JWTAuth::parseToken()->authenticate();

        if (! $user) {
            return $this->unauthorized();
        }

        return $this->success($this->authService->me($user), 'Lay thong tin tai khoan thanh cong.');
    }

    /**
     * @throws JWTException
     */
    public function refresh(): JsonResponse
    {
        return $this->success($this->authService->refresh(), 'Refresh token thanh cong.');
    }

    /**
     * @throws JWTException
     */
    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return $this->success(null, 'Dang xuat thanh cong.');
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user = JWTAuth::parseToken()->authenticate();

        if (! $user) {
            return $this->unauthorized();
        }

        return $this->success(
            $this->authService->changePassword($user, $request->validated()),
            'Doi mat khau thanh cong.'
        );
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->authService->forgotPassword($request->safe()->only('email'));

        return $this->success(null, 'Neu email hop le va tai khoan dang hoat dong, chung toi da gui huong dan dat lai mat khau.');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->authService->resetPassword(
            $request->safe()->only('email', 'password', 'password_confirmation', 'token')
        );

        return $this->success(null, 'Dat lai mat khau thanh cong.');
    }
}
