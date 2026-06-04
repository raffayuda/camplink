<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Category;
use App\Models\InisiatorRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InisiatorRoleTest extends TestCase
{
    use RefreshDatabase;

    protected $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        Storage::fake('public');
        $this->category = Category::create(['name' => 'Test Category', 'slug' => 'test-category']);
    }

    public function test_mahasiswa_cannot_access_create_activity_page()
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        $response = $this->actingAs($user)->get(route('kegiatan.buat'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('inisiator/request'));
    }

    public function test_mahasiswa_can_submit_inisiator_request()
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        $response = $this->actingAs($user)
            ->post(route('inisiator.request.store'), [
                'proposal' => UploadedFile::fake()->create('proposal.pdf', 1000),
                'ktm' => UploadedFile::fake()->create('ktm.jpg', 500),
            ]);

        $response->assertRedirect();
        $this->assertEquals(1, InisiatorRequest::where('user_id', $user->id)->count());
        $this->assertEquals('pending', InisiatorRequest::where('user_id', $user->id)->first()->status);
    }

    public function test_admin_can_approve_inisiator_request()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'mahasiswa']);

        $inisiatorRequest = InisiatorRequest::create([
            'user_id' => $user->id,
            'proposal_path' => '/storage/test/prop.pdf',
            'ktm_path' => '/storage/test/ktm.jpg',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->patch(route('admin.inisiator-requests.update', $inisiatorRequest->id), [
                'status' => 'approved',
                'admin_notes' => 'Selamat!',
            ]);

        $response->assertRedirect();
        $this->assertEquals('inisiator', $user->fresh()->role);
        $this->assertEquals('approved', $inisiatorRequest->fresh()->status);
    }

    public function test_inisiator_can_access_create_activity_page()
    {
        $user = User::factory()->create(['role' => 'inisiator']);

        $response = $this->actingAs($user)->get(route('kegiatan.buat'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('kegiatan/buat'));
    }
}
