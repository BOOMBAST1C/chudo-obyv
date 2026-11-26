<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\ImportsXlsx;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    use ImportsXlsx;

    public function run(): void
    {
        $roles = [
            'Администратор' => User::ROLE_ADMIN,
            'Менеджер' => User::ROLE_MANAGER,
            'Авторизованный пользователь' => User::ROLE_USER,
        ];

        foreach ($this->importRows('Users_import.xlsx') as $index => $row) {
            $login = trim((string) ($row['Логин'] ?? ''));
            if ($login === '') {
                continue;
            }

            User::updateOrCreate(['login' => $login], [
                'last_name' => trim((string) ($row['Фамилия'] ?? '')),
                'first_name' => trim((string) ($row['Имя'] ?? '')),
                'middle_name' => trim((string) ($row['Отчетсво'] ?? $row['Отчество'] ?? '')) ?: null,
                'phone' => sprintf('+7 (999) %03d-%02d-%02d', 100 + $index, ($index * 7) % 60, 1 + ($index * 11) % 59),
                'email' => $login.'@chudo-obuv.ru',
                'password' => 'password',
                'role' => $roles[trim((string) ($row['Роль'] ?? ''))] ?? User::ROLE_USER,
            ]);
        }
    }
}
