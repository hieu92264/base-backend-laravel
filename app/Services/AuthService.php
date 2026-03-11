<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Role;
use App\Models\User;
use App\Notifications\Auth\RegistrationSuccessfulNotification;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthService implements AuthServiceInterface
{
    public function register(array $data): array
    {
        $role = Role::query()->findOrFail($data['role_id']);

        $user = DB::transaction(function () use ($data, $role) {
            return User::query()->create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role_id' => $role->id,
                'is_active' => 'Y',
            ]);
        });

        $user->notify(new RegistrationSuccessfulNotification());

        return $this->buildAuthPayload($user, JWTAuth::fromUser($user));
    }

    public function login(array $data): array
    {
        $credentials = $this->resolveCredentials($data);

        $token = JWTAuth::attempt($credentials);

        if (! $token) {
            throw new BusinessException('Thong tin dang nhap khong chinh xac hoac tai khoan khong hoat dong.', 401);
        }

        /** @var User|null $user */
        $user = JWTAuth::setToken($token)->toUser();

        if (! $user) {
            throw new BusinessException('Khong the xac dinh nguoi dung tu token.', 401);
        }

        return $this->buildAuthPayload($user, $token);
    }

    public function me(User $user): array
    {
        return $this->userPayload($user);
    }

    public function refresh(): array
    {
        $token = JWTAuth::parseToken()->refresh();

        /** @var User|null $user */
        $user = JWTAuth::setToken($token)->toUser();

        if (! $user) {
            throw new BusinessException('Khong the refresh token cho nguoi dung hien tai.', 401);
        }

        return $this->buildAuthPayload($user, $token);
    }

    public function logout(): void
    {
        JWTAuth::parseToken()->invalidate(true);
    }

    public function forgotPassword(array $data): void
    {
        Password::broker()->sendResetLink($data);
    }

    public function resetPassword(array $data): void
    {
        $status = Password::broker()->reset(
            $data,
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw new BusinessException('Token reset password khong hop le hoac da het han.', 422, [
                'status' => [__($status)],
            ]);
        }
    }

    public function changePassword(User $user, array $data): array
    {
        if (! Hash::check($data['current_password'], $user->password)) {
            throw new BusinessException('Mat khau hien tai khong chinh xac.', 422, [
                'current_password' => ['Mat khau hien tai khong chinh xac.'],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        JWTAuth::invalidate(JWTAuth::getToken());

        return $this->buildAuthPayload($user->fresh(), JWTAuth::fromUser($user));
    }

    protected function resolveCredentials(array $data): array
    {
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        return [
            $field => $data['login'],
            'password' => $data['password'],
        ];
    }

    protected function userPayload(User $user): array
    {
        $user->loadMissing('role.permissions');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'role' => $user->role ? [
                'id' => $user->role->id,
                'name' => $user->role->name,
                'slug' => $user->role->slug,
            ] : null,
            'permissions' => $user->permissions()->pluck('key')->values()->all(),
            'is_active' => $user->is_active,
        ];
    }

    protected function buildAuthPayload(User $user, string $token): array
    {
        return [
            'user' => $this->userPayload($user),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => JWTAuth::factory()->getTTL() * 60,
        ];
    }
}
