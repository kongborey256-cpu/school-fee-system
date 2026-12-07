<?php

namespace Tests\Feature\Setup;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SchoolSetupPermissionTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINTS = [
        '/api/setup/academic-years',
        '/api/setup/classes',
        '/api/setup/fee-types',
        '/api/setup/fee-structures',
    ];

    public function test_guests_cannot_access_school_setup(): void
    {
        foreach (self::ENDPOINTS as $endpoint) {
            $this->getJson($endpoint)->assertUnauthorized();
            $this->postJson($endpoint, [])->assertUnauthorized();
        }
    }

    public function test_cashiers_cannot_access_school_setup(): void
    {
        Sanctum::actingAs(User::factory()->cashier()->create());

        foreach (self::ENDPOINTS as $endpoint) {
            $this->getJson($endpoint)->assertForbidden();
            $this->postJson($endpoint, [])->assertForbidden();
        }
    }

    public function test_students_cannot_access_school_setup(): void
    {
        Sanctum::actingAs(User::factory()->create());

        foreach (self::ENDPOINTS as $endpoint) {
            $this->getJson($endpoint)->assertForbidden();
            $this->postJson($endpoint, [])->assertForbidden();
        }
    }

    public function test_inactive_admins_cannot_access_school_setup(): void
    {
        Sanctum::actingAs(User::factory()->admin()->inactive()->create());

        foreach (self::ENDPOINTS as $endpoint) {
            $this->getJson($endpoint)->assertForbidden();
            $this->postJson($endpoint, [])->assertForbidden();
        }
    }

    public function test_admins_can_access_all_school_setup_lists(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        foreach (self::ENDPOINTS as $endpoint) {
            $this->getJson($endpoint)->assertOk();
        }
    }
}
