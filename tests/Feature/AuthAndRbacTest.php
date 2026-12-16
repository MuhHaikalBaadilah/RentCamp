<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_rejected_with_401_json_on_protected_routes(): void
    {
        $this->getJson('/api/items')->assertStatus(401);
        $this->getJson('/api/dashboard/summary')->assertStatus(401);
    }

    public function test_customer_can_register_and_login_with_token(): void
    {
        $registerResponse = $this->postJson('/api/auth/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@rentcamp.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '081234567890',
            'address' => 'Palopo',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email', 'role'], 'token']]);

        $this->assertDatabaseHas('renters', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'budi@rentcamp.test',
            'password' => 'wrong-password',
        ])->assertStatus(401);

        $this->postJson('/api/auth/login', [
            'email' => 'budi@rentcamp.test',
            'password' => 'password123',
        ])->assertStatus(200)
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_rbac_blocks_unauthorized_roles_with_403(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'cust@rentcamp.test',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $petugas = User::create([
            'name' => 'Petugas',
            'email' => 'petugas@rentcamp.test',
            'password' => 'password',
            'role' => 'petugas',
        ]);

        Sanctum::actingAs($customer);
        $this->getJson('/api/dashboard/summary')->assertStatus(403);
        $this->getJson('/api/renters')->assertStatus(403);
        $this->postJson('/api/categories', ['name' => 'Kategori Baru'])->assertStatus(403);

        Sanctum::actingAs($petugas);
        $this->getJson('/api/dashboard/summary')->assertStatus(200);
        $this->postJson('/api/categories', ['name' => 'Kategori Baru'])->assertStatus(403);
    }
}
