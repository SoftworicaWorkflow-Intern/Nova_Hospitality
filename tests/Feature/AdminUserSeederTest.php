<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_configured_credentials_create_and_update_the_admin_account(): void
    {
        config([
            'admin.email' => 'admin@nova-hospitality.local',
            'admin.password' => 'Initial-password-123',
        ]);

        $this->seed(AdminUserSeeder::class);
        $admin = User::query()->where('email', 'admin@nova-hospitality.local')->firstOrFail();

        $this->assertDatabaseCount('users', 1);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('Initial-password-123', $admin->password));

        config(['admin.password' => 'Updated-password-456']);

        $this->seed(AdminUserSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertSame($admin->id, $admin->fresh()->id);
        $this->assertTrue(Hash::check('Updated-password-456', $admin->fresh()->password));
    }

    public function test_seeding_rejects_an_invalid_password(): void
    {
        config([
            'admin.email' => 'admin@nova-hospitality.local',
            'admin.password' => 'too-short',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Set a valid ADMIN_EMAIL and an ADMIN_PASSWORD of at least 12 characters before seeding.'
        );

        $this->seed(AdminUserSeeder::class);
    }
}
