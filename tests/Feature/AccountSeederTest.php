<?php

namespace Tests\Feature;

use App\Models\ResellerLevel;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_levels_and_admin_from_config_idempotently(): void
    {
        config(['app.admin_email' => 'admin@test.local', 'app.admin_password' => 'rahasia123']);

        $this->seed(AccountSeeder::class);
        $this->seed(AccountSeeder::class);

        $this->assertSame(['Bronze' => '10.00', 'Silver' => '15.00', 'Gold' => '20.00'],
            ResellerLevel::orderBy('sort')->pluck('discount_percent', 'name')->all());
        $admin = User::where('email', 'admin@test.local')->sole();
        $this->assertTrue($admin->isAdmin());
    }

    public function test_existing_account_with_admin_email_is_not_promoted(): void
    {
        $squatter = User::factory()->create(['email' => 'admin@test.local']);
        config(['app.admin_email' => 'admin@test.local', 'app.admin_password' => 'rahasia123']);

        $this->seed(AccountSeeder::class);

        $this->assertSame('customer', $squatter->fresh()->role);
    }

    public function test_new_user_defaults_to_customer(): void
    {
        $user = User::factory()->create()->fresh();

        $this->assertSame('customer', $user->role);
        $this->assertFalse($user->isApprovedReseller());
        $this->assertTrue(User::factory()->reseller()->create()->isApprovedReseller());
    }
}
