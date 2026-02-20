<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

use App\Models\User;
use App\Models\Category;
use App\Models\Department;
use App\Models\Document;

use Spatie\Permission\Models\Role;

class DocumentApiTest extends TestCase
{
    use RefreshDatabase;

    private function ensureRole(string $name): Role
    {
        return Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    private function loginGetToken(string $email, string $password): string
    {
        $res = $this->postJson('/api/v1/login', [
            'email' => $email,
            'password' => $password,
        ])->assertStatus(200);

        return (string) $res->json('token');
    }

    private function seedMaster(): array
    {
        $cat  = Category::create(['name' => 'Policy']);
        $dept = Department::create(['name' => 'HR']);
        return [$cat, $dept];
    }

    private function createDoc(int $catId, int $deptId, array $overrides = []): Document
    {
        return Document::create(array_merge([
            'title'          => 'Test Doc',
            'description'    => 'Test Desc',
            'category_id'    => $catId,
            'department_id'  => $deptId,
            'access_level'   => 'public',
            'file_path'      => 'documents/test.pdf',
            'file_name'      => 'test.pdf',
            'file_type'      => 'pdf',
            'file_size'      => 123,
            'download_count' => 0,
        ], $overrides));
    }

    #[Test]
    public function manager_can_upload_document(): void
    {
        Storage::fake('public');

        $this->ensureRole('manager');
        [$cat, $dept] = $this->seedMaster();

        $manager = User::create([
            'name' => 'Manager',
            'email' => 'manager@test.com',
            'password' => Hash::make('password123'),
        ]);
        $manager->assignRole('manager');

        $token = $this->loginGetToken('manager@test.com', 'password123');

        $res = $this->withHeader('Authorization', "Bearer {$token}")
            ->post('/api/v1/documents', [
                'title' => 'Test Document',
                'description' => 'hello',
                'file' => UploadedFile::fake()->create('doc.pdf', 200, 'application/pdf'),
                'category_id' => $cat->id,
                'department_id' => $dept->id,
                'access_level' => 'public',
            ]);

        $res->assertStatus(201);
    }

    #[Test]
    public function employee_cannot_upload_document(): void
    {
        Storage::fake('public');

        $this->ensureRole('employee');
        [$cat, $dept] = $this->seedMaster();

        $employee = User::create([
            'name' => 'Employee',
            'email' => 'employee@test.com',
            'password' => Hash::make('password123'),
        ]);
        $employee->assignRole('employee');

        $token = $this->loginGetToken('employee@test.com', 'password123');

        $res = $this->withHeader('Authorization', "Bearer {$token}")
            ->post('/api/v1/documents', [
                'title' => 'Should Fail',
                'description' => 'no',
                'file' => UploadedFile::fake()->create('no.pdf', 50, 'application/pdf'),
                'category_id' => $cat->id,
                'department_id' => $dept->id,
                'access_level' => 'public',
            ]);

        $res->assertStatus(403);
    }

    #[Test]
    public function user_can_search_documents(): void
    {
        $this->ensureRole('employee');
        [$cat, $dept] = $this->seedMaster();

        $this->createDoc($cat->id, $dept->id, [
            'title' => 'Employee Handbook',
            'file_path' => 'documents/handbook.pdf',
            'file_name' => 'handbook.pdf',
            'file_type' => 'pdf',
        ]);

        $this->createDoc($cat->id, $dept->id, [
            'title' => 'Finance Report',
            'file_path' => 'documents/finance.pdf',
            'file_name' => 'finance.pdf',
            'file_type' => 'pdf',
        ]);

        $user = User::create([
            'name' => 'Search User',
            'email' => 'search@test.com',
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole('employee');

        $token = $this->loginGetToken('search@test.com', 'password123');

        $res = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/documents?q=Handbook');

        $res->assertStatus(200)->assertJsonStructure(['data']);
    }

    #[Test]
    public function user_can_filter_documents_by_category(): void
    {
        $this->ensureRole('employee');

        $cat1 = Category::create(['name' => 'Policy']);
        $cat2 = Category::create(['name' => 'Guidelines']);
        $dept = Department::create(['name' => 'HR']);

        $this->createDoc($cat1->id, $dept->id, [
            'title' => 'Policy A',
            'file_path' => 'documents/a.pdf',
            'file_name' => 'a.pdf',
            'file_type' => 'pdf',
        ]);

        $this->createDoc($cat2->id, $dept->id, [
            'title' => 'Guidelines B',
            'file_path' => 'documents/b.pdf',
            'file_name' => 'b.pdf',
            'file_type' => 'pdf',
        ]);

        $user = User::create([
            'name' => 'Filter User',
            'email' => 'filter@test.com',
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole('employee');

        $token = $this->loginGetToken('filter@test.com', 'password123');

        $res = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/documents?category_id=' . $cat1->id);

        $res->assertStatus(200)->assertJsonStructure(['data']);
    }

    #[Test]
    public function admin_can_delete_any_document(): void
    {
        $this->ensureRole('admin');

        $cat  = Category::create(['name' => 'Policy']);
        $dept = Department::create(['name' => 'HR']);

        $doc = $this->createDoc($cat->id, $dept->id, [
            'title' => 'Delete Me',
            'file_path' => 'documents/delete.pdf',
            'file_name' => 'delete.pdf',
            'file_type' => 'pdf',
        ]);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
        ]);
        $admin->assignRole('admin');

        $token = $this->loginGetToken('admin@test.com', 'password123');

        $res = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson('/api/v1/documents/' . $doc->id);

        $res->assertStatus(in_array($res->getStatusCode(), [200, 204]) ? $res->getStatusCode() : 200);
    }
}