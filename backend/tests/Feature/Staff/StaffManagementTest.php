<?php

namespace Tests\Feature\Staff;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_only_staff_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->cashier()->create();
        User::factory()->create();

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/staff');

        $response->assertOk();
        $this->assertCount(2, $response->json());
    }

    public function test_admin_can_create_a_cashier_account(): void
    {
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/staff', [
            'name' => 'Cashier One',
            'email' => 'CASHIER@EXAMPLE.COM',
            'role' => Role::Cashier->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertCreated()
            ->assertJsonPath('email', 'cashier@example.com')
            ->assertJsonPath('role', Role::Cashier->value)
            ->assertJsonPath('is_active', true);

        $this->assertDatabaseHas('users', [
            'email' => 'cashier@example.com',
            'role' => Role::Cashier->value,
            'is_active' => true,
        ]);

        $created = User::query()->where('email', 'cashier@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('Password123!', $created->password));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'staff.created',
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_cannot_create_a_student_through_staff_management(): void
    {
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $this->postJson('/api/staff', [
            'name' => 'Student Account',
            'email' => 'student@example.com',
            'role' => Role::Student->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'student@example.com']);
    }

    public function test_duplicate_staff_email_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->cashier()->create(['email' => 'cashier@example.com']);

        Sanctum::actingAs($admin);

        $this->postJson('/api/staff', [
            'name' => 'Another Cashier',
            'email' => 'cashier@example.com',
            'role' => Role::Cashier->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_admin_can_deactivate_a_cashier_and_audit_the_change(): void
    {
        $admin = User::factory()->admin()->create();
        $cashier = User::factory()->cashier()->create();

        Sanctum::actingAs($admin);

        $response = $this->patchJson("/api/staff/{$cashier->id}", [
            'name' => 'Cashier Updated',
            'role' => Role::Cashier->value,
            'is_active' => false,
            'reason' => 'Left the school',
        ]);

        $response->assertOk()
            ->assertJsonPath('name', 'Cashier Updated')
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('users', [
            'id' => $cashier->id,
            'name' => 'Cashier Updated',
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'staff.updated',
            'auditable_id' => $cashier->id,
            'reason' => 'Left the school',
        ]);
    }

    public function test_admin_cannot_update_their_own_staff_record(): void
    {
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/staff/{$admin->id}", [
            'name' => 'Renamed Admin',
        ])->assertForbidden();
    }

    public function test_cashiers_cannot_manage_staff_accounts(): void
    {
        $cashier = User::factory()->cashier()->create();
        $target = User::factory()->cashier()->create();

        Sanctum::actingAs($cashier);

        $this->getJson('/api/staff')->assertForbidden();
        $this->postJson('/api/staff', [
            'name' => 'New Cashier',
            'email' => 'new-cashier@example.com',
            'role' => Role::Cashier->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertForbidden();
        $this->patchJson("/api/staff/{$target->id}", ['is_active' => false])->assertForbidden();
    }

    public function test_students_cannot_manage_staff_accounts(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/staff')->assertForbidden();
    }

    public function test_inactive_admin_cannot_manage_staff_accounts(): void
    {
        Sanctum::actingAs(User::factory()->admin()->inactive()->create());

        $this->getJson('/api/staff')->assertForbidden();
    }

    public function test_inactive_user_with_a_session_cannot_access_protected_endpoints(): void
    {
        Sanctum::actingAs(User::factory()->cashier()->inactive()->create());

        $this->getJson('/api/user')->assertForbidden();
    }
}
