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

        // role tidak fillable (cegah mass assignment dari form), jadi pakai forceFill.
        User::firstOrNew(['email' => $email])->forceFill([
            'name' => 'Admin',
            'password' => $password,
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();
    }
}
