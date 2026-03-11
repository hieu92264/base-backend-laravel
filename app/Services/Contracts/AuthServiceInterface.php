<?php

namespace App\Services\Contracts;

use App\Models\User;

interface AuthServiceInterface
{
    public function register(array $data): array;

    public function login(array $data): array;

    public function me(User $user): array;

    public function refresh(): array;

    public function logout(): void;

    public function forgotPassword(array $data): void;

    public function resetPassword(array $data): void;

    public function changePassword(User $user, array $data): array;
}
