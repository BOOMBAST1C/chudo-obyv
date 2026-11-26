<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = $this->findUserByContact($data['login']);

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => 'Неверный логин/телефон/email или пароль.',
            ]);
        }

        return response()->json([
            'token' => $user->createToken('chudo-obuv')->plainTextToken,
            'user' => $this->userPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Вы вышли из системы.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['contact' => ['required', 'string']]);
        $user = $this->findUserByContact($data['contact']);

        if (! $user) {
            throw ValidationException::withMessages(['contact' => 'Пользователь не найден.']);
        }

        $email = $user->email ?: $user->login;
        $token = bin2hex(random_bytes(32));

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        // В учебном проекте токен возвращается в ответе: почтовый сервер не настроен.
        return response()->json([
            'message' => 'Токен восстановления создан.',
            'token' => $token,
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contact' => ['required', 'string'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $this->findUserByContact($data['contact']);
        $email = $user?->email ?: $user?->login;
        $record = $email ? DB::table('password_reset_tokens')->where('email', $email)->first() : null;

        if (! $record || ! Hash::check($data['token'], $record->token)) {
            throw ValidationException::withMessages(['token' => 'Неверный или просроченный токен.']);
        }

        if ($record->created_at && abs(now()->diffInMinutes($record->created_at)) > 60) {
            throw ValidationException::withMessages(['token' => 'Срок действия токена истёк.']);
        }

        $user->update(['password' => $data['password']]);
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return response()->json(['message' => 'Пароль изменён.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Неверный текущий пароль.']);
        }

        $user->update(['password' => $data['password']]);

        return response()->json(['message' => 'Пароль обновлён.']);
    }

    private function findUserByContact(string $contact): ?User
    {
        $contact = trim($contact);
        $users = User::all();

        foreach ($users as $user) {
            if ($user->login === $contact || strcasecmp((string) $user->email, $contact) === 0) {
                return $user;
            }
            if ($user->phone && $this->digits($user->phone) === $this->digits($contact)) {
                return $user;
            }
        }

        return null;
    }

    private function digits(string $value): string
    {
        return preg_replace('/\D/', '', $value) ?? '';
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'full_name' => $user->full_name,
            'last_name' => $user->last_name,
            'first_name' => $user->first_name,
            'middle_name' => $user->middle_name,
            'login' => $user->login,
            'phone' => $user->phone,
            'email' => $user->email,
            'role' => $user->role,
            'is_admin' => $user->isAdmin(),
            'is_staff' => $user->isStaff(),
        ];
    }
}
