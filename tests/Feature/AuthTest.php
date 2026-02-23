<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Department;
use Spatie\Permission\Models\Role;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register()
    {
        Role::create(['name' => 'Admin']);
        $department = Department::factory()->create();

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'department_id' => $department->id,
            'role' => 'Admin'
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com'
        ]);
    }

    public function test_user_can_login()
    {
        Role::create(['name' => 'Admin']);
        $department = Department::factory()->create();

        $user = User::factory()->create([
            'email' => 'login@test.com',
            'password' => bcrypt('password'),
            'department_id' => $department->id
        ]);

        $user->assignRole('Admin');

        $response = $this->postJson('/api/v1/login', [
            'email' => 'login@test.com',
            'password' => 'password'
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['token']);
    }

    public function test_user_can_logout()
    {
        Role::create(['name' => 'Admin']);
        $department = Department::factory()->create();

        $user = User::factory()->create([
            'department_id' => $department->id
        ]);

        $user->assignRole('Admin');

        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
                         ->postJson('/api/v1/logout');

        $response->assertStatus(200);
    }
}
