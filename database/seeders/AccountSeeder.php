<?php

namespace Database\Seeders;

use App\Models\ResellerLevel;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Level reseller + akun admin awal. Kredensial admin dibaca dari .env, tidak ditulis di kode. */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Bronze', 10], ['Silver', 15], ['Gold', 20]] as $i => [$name, $pct]) {
            ResellerLevel::updateOrCreate(['name' => $name], ['discount_percent' => $pct, 'sort' => $i + 1]);
        }

        $email = config('app.admin_email');
        $password = config('app.admin_password');
        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL/ADMIN_PASSWORD kosong di .env, akun admin tidak dibuat.');

            return;
        }

        // Jangan pernah mempromosikan akun yang sudah ada (bisa didaftarkan orang lain lebih dulu).
        if (User::where('email', $email)->exists()) {
            $this->command?->info('Akun dengan ADMIN_EMAIL sudah ada, tidak diubah.');

            return;
        }

        // role tidak fillable (cegah mass assignment dari form), jadi pakai forceFill.
        (new User)->forceFill([
            'email' => $email,
            'name' => 'Admin',
            'password' => $password,
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();
    }
}
