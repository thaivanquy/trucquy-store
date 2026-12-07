<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Traits\Singleton;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    use Singleton;

    public function attemptLogin(string $login, string $password, bool $remember = false): array
    {
        $ttl = $remember ? (60 * 24 * 30) : (int) config('jwt.ttl', 60);
        auth('api')->setTTL($ttl);

        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $token = auth('api')->attempt(['email' => $login, 'password' => $password]);
        } else {
            $token = auth('api')->attempt(['username' => $login, 'password' => $password])
                ?: auth('api')->attempt(['name' => $login, 'password' => $password]);
        }

        if (!$token) {
            throw ValidationException::withMessages([
                'email' => ['Thông tin tài khoản hoặc mật khẩu không chính xác.'],
            ]);
        }

        $user = auth('api')->user();

        if (!$user->is_active) {
            auth('api')->logout();
            throw ValidationException::withMessages([
                'email' => ['Tài khoản đã bị vô hiệu hóa. Vui lòng liên hệ quản trị viên.'],
            ]);
        }

        return [
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => $this->formatUser($user),
        ];
    }

    public function logout(): bool
    {
        try {
            auth('api')->logout();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function refresh(): array
    {
        $token = auth('api')->refresh();
        $user = auth('api')->user();

        return [
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => $this->formatUser($user),
        ];
    }

    public function me(): ?array
    {
        $user = auth('api')->user();

        return $user ? $this->formatUser($user) : null;
    }

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (!Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Mật khẩu hiện tại không chính xác.'],
            ]);
        }

        $user->password = $newPassword;
        $user->save();
    }

    protected function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role ?? User::ROLE_ADMIN,
            'is_active' => (bool) $user->is_active,
        ];
    }
}
