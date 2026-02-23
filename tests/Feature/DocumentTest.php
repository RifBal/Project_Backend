<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Department;
use App\Models\Category;
use App\Models\Document;
use Spatie\Permission\Models\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'Admin']);
        Role::create(['name' => 'Manager']);
        Role::create(['name' => 'Employee']);
    }

    public function test_manager_can_upload_document()
    {
        Storage::fake('public');

        $department = Department::factory()->create();
        $category = Category::factory()->create();

        $manager = User::factory()->create([
            'department_id' => $department->id
        ]);

        $manager->assignRole('Manager');

        $token = $manager->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->post('/api/v1/documents', [
                'title' => 'Test Doc',
                'file' => UploadedFile::fake()->create('test.pdf', 100),
                'category_id' => $category->id,
                'department_id' => $department->id,
                'access_level' => 'public'
            ]);

        $response->assertStatus(201);
    }

    public function test_employee_cannot_upload_document()
    {
        Storage::fake('public');

        $department = Department::factory()->create();
        $category = Category::factory()->create();

        $employee = User::factory()->create([
            'department_id' => $department->id
        ]);

        $employee->assignRole('Employee');

        $token = $employee->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->post('/api/v1/documents', [
                'title' => 'Test Doc',
                'file' => UploadedFile::fake()->create('test.pdf', 100),
                'category_id' => $category->id,
                'department_id' => $department->id,
                'access_level' => 'public'
            ]);

        $response->assertStatus(403);
    }

    public function test_admin_can_delete_document()
    {
        $department = Department::factory()->create();
        $category = Category::factory()->create();

        $admin = User::factory()->create([
            'department_id' => $department->id
        ]);

        $admin->assignRole('Admin');

        $document = Document::factory()->create([
            'uploaded_by' => $admin->id,
            'department_id' => $department->id,
            'category_id' => $category->id,
        ]);

        $token = $admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->delete("/api/v1/documents/{$document->id}");

        $response->assertStatus(200);
    }
}
