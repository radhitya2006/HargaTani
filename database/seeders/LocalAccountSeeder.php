<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class LocalAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Seeder akun lokal hanya boleh dijalankan saat APP_ENV=local.');
        }

        DB::transaction(function (): void {
            $this->call(AdminSeeder::class);

            foreach ([Role::Petani, Role::Pembeli] as $role) {
                $account = config('seeding.local_accounts.'.$role->value);
                $data = Validator::make($account, [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['required', 'email', 'max:255'],
                    'password' => ['required', 'string', 'min:12'],
                ])->validate();

                $existing = User::query()->where('email', $data['email'])->first();
                if ($existing !== null) {
                    if ($existing->role !== $role) {
                        throw new RuntimeException('Email akun lokal '.$role->value.' sudah dipakai peran lain. Akun tidak diubah.');
                    }

                    continue;
                }

                $user = new User;
                $user->name = $data['name'];
                $user->email = $data['email'];
                $user->password = $data['password'];
                $user->role = $role;
                $user->is_active = true;
                $user->email_verified_at = now();
                $user->save();
            }
        });
    }
}
