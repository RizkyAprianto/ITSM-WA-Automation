<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class SetCisoPassword extends Command
{
    protected $signature = 'itsm:password {email : Email akun CISO yang aktif}';

    protected $description = 'Set kata sandi akun CISO melalui terminal tanpa menampilkan nilainya';

    public function handle(): int
    {
        $user = User::query()->where('email', Str::lower($this->argument('email')))
            ->whereIn('role', User::CISO_ROLES)->where('is_active', true)->first();

        if ($user === null) {
            $this->error('Akun CISO aktif tidak ditemukan.');

            return self::FAILURE;
        }

        $password = $this->secret('Kata sandi baru (minimal 12 karakter)', false);
        $confirmation = $this->secret('Ulangi kata sandi', false);
        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'string', 'min:12', 'max:72', 'confirmed']],
        );

        if ($validator->fails() || strlen($password ?? '') > 72) {
            $this->error('Gunakan setidaknya 12 karakter dan maksimal 72 byte. Pastikan kedua isian sama.');

            return self::FAILURE;
        }

        $user->password = $password;
        $user->save();
        $this->info('Kata sandi berhasil diperbarui.');

        return self::SUCCESS;
    }
}
