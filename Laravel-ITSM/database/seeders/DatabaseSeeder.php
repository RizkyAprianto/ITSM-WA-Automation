<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Seeder data fiktif hanya untuk local dan testing.');
        }

        DB::transaction(function () {
            $now = now();

            DB::table('employees')->insertOrIgnore([
                'nip' => '20121040',
                'nama' => 'Budi Santoso',
                'no_wa' => '12025550100',
                'unit_kerja' => 'Cabang Surabaya',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ([
                ['Admin CISO Uji', 'admin-ciso@example.test', 'admin'],
                ['Petugas CISO Uji', 'petugas-ciso@example.test', 'petugas'],
            ] as [$name, $email, $role]) {
                DB::table('users')->insertOrIgnore([
                    'name' => $name,
                    'email' => $email,
                    'role' => $role,
                    'is_active' => true,
                    'password' => Hash::make(Str::random(48)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }
}
