<?php

namespace Tests\Feature\Authorization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_access_admin_endpoint(): void
    {
        $this->getJson('/api/admin/ping')->assertUnauthorized();
    }

    public function test_students_are_denied_access_to_admin_endpoint(): void
    {
        $student = User::factory()->create();

        Sanctum::actingAs($student);

        $this->getJson('/api/admin/ping')->assertForbidden();
    }

    public function test_admins_can_access_admin_endpoint(): void
    {
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/ping')->assertOk();
    }
}
