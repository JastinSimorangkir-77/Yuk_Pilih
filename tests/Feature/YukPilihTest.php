<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class YukPilihTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function loginApi(string $username, string $password): array
    {
        $response = $this->postJson('/api/auth/login', [
            'username' => $username,
            'password' => $password,
        ]);

        $response->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user']);

        return $response->json();
    }

    private function resetJwtState(): void
    {
        auth('api')->forgetUser();
        JWTAuth::unsetToken();
    }

    public function test_login_force_password_reset_and_logout_blacklist(): void
    {
        $login = $this->loginApi('user_baru', '123456');
        $token = $login['access_token'];
        $this->assertTrue($login['user']['is_default_password']);

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/v1/api/poll')
            ->assertStatus(403)
            ->assertJson(['require_password_reset' => true]);

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.username', 'user_baru');

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/reset_password', [
                'current_password' => '123456',
                'new_password' => 'rahasiaBaru99',
                'new_password_confirmation' => 'rahasiaBaru99',
            ])
            ->assertOk()
            ->assertJsonPath('user.is_default_password', false);

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/v1/api/poll')
            ->assertOk();

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_role_protection_prevents_user_from_creating_or_deleting_poll(): void
    {
        $userLogin = $this->loginApi('pemilih_2', 'password123');
        $userToken = $userLogin['access_token'];
        $poll = Poll::firstOrFail();

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->postJson('/v1/api/poll', [
                'title' => 'Poll Ilegal',
                'description' => 'Tidak boleh dibuat user',
                'deadline' => now('Asia/Jakarta')->addDays(2)->toDateTimeString(),
                'choices' => ['A', 'B'],
            ])
            ->assertStatus(403);

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->deleteJson('/v1/api/poll/'.$poll->id)
            ->assertStatus(403);

        $this->resetJwtState();
        $adminLogin = $this->loginApi('admin', 'admin123');
        $adminToken = $adminLogin['access_token'];

        $this->resetJwtState();
        $createRes = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson('/v1/api/poll', [
                'title' => 'Poll Resmi Admin',
                'description' => 'Deskripsi poll resmi',
                'deadline' => now('Asia/Jakarta')->addDays(2)->toDateTimeString(),
                'choices' => ['Opsi 1', 'Opsi 2'],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.title', 'Poll Resmi Admin');

        $createdId = $createRes->json('data.id');

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->deleteJson('/v1/api/poll/'.$createdId)
            ->assertOk();
    }

    public function test_only_super_admin_can_create_admin_accounts(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $superAdmin = User::where('username', 'superadmin')->firstOrFail();

        // Regular admin CANNOT create an admin account
        $this->actingAs($admin, 'web')
            ->post(route('admin.users.store'), [
                'username' => 'admin_ilegal',
                'name' => 'Admin Ilegal',
                'role' => 'admin',
                'password' => 'password123',
            ])
            ->assertSessionHasErrors('role');

        $this->assertNull(User::where('username', 'admin_ilegal')->first());

        // Super admin CAN create an admin account
        $this->actingAs($superAdmin, 'web')
            ->post(route('admin.users.store'), [
                'username' => 'admin_resmi',
                'name' => 'Admin Resmi',
                'role' => 'admin',
                'password' => 'password123',
            ])
            ->assertRedirect();

        $created = User::where('username', 'admin_resmi')->firstOrFail();
        $this->assertEquals('admin', $created->role);
        $this->assertTrue($created->is_default_password);
    }

    public function test_all_users_can_vote_once_and_reject_double_or_ended_vote(): void
    {
        $ongoingPoll = Poll::where('title', 'Pemilihan Jadwal Pelaksanaan LKS Internal 2026')->firstOrFail();
        $endedPoll = Poll::where('title', 'Tema Desain Kartu Identitas Panitia LKS 2026')->firstOrFail();

        $ongoingChoice = $ongoingPoll->choices()->firstOrFail();
        $endedChoice = $endedPoll->choices()->firstOrFail();

        $login = $this->loginApi('pemilih_2', 'password123');
        $token = $login['access_token'];

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/v1/api/poll/{$ongoingPoll->id}/vote/{$ongoingChoice->id}")
            ->assertStatus(201);

        // Double vote rejected with 409
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/v1/api/poll/{$ongoingPoll->id}/vote/{$ongoingChoice->id}")
            ->assertStatus(409);

        // Vote on ended poll rejected with 422
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/v1/api/poll/{$endedPoll->id}/vote/{$endedChoice->id}")
            ->assertStatus(422);

        // Admin is also allowed to vote once
        $this->resetJwtState();
        $adminLogin = $this->loginApi('admin', 'admin123');
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$adminLogin['access_token'])
            ->postJson("/v1/api/poll/{$ongoingPoll->id}/vote/{$ongoingChoice->id}")
            ->assertStatus(201);
    }

    public function test_vote_count_calculation_and_anonymity(): void
    {
        $ongoingPoll = Poll::where('title', 'Pemilihan Jadwal Pelaksanaan LKS Internal 2026')->firstOrFail();
        $endedPoll = Poll::where('title', 'Tema Desain Kartu Identitas Panitia LKS 2026')->firstOrFail();

        // pemilih_2 has NOT voted in ongoingPoll => results hidden
        $login = $this->loginApi('pemilih_2', 'password123');
        $token = $login['access_token'];

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/v1/api/poll/{$ongoingPoll->id}")
            ->assertOk()
            ->assertJsonPath('data.can_view_results', false)
            ->assertJsonPath('data.results', null);

        // Ended poll shows vote counts accurately: 2 votes, 1 vote, 0 votes
        $this->resetJwtState();
        $endedRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/v1/api/poll/{$endedPoll->id}")
            ->assertOk()
            ->assertJsonPath('data.can_view_results', true)
            ->assertJsonPath('data.total_votes', 3);

        $ranked = $endedRes->json('data.ranked_results');
        $this->assertEquals(1, $ranked[0]['rank']);
        $this->assertEquals(2, $ranked[0]['total_votes']);
        $this->assertEquals('Pemenang', $ranked[0]['status']);

        $this->assertEquals(2, $ranked[1]['rank']);
        $this->assertEquals(1, $ranked[1]['total_votes']);

        $this->assertEquals(3, $ranked[2]['rank']);
        $this->assertEquals(0, $ranked[2]['total_votes']);

        // Ensure anonymity: voter usernames do not appear in results
        $serialized = json_encode($endedRes->json('data.ranked_results'));
        $this->assertStringNotContainsString('pemilih_1', $serialized);
        $this->assertStringNotContainsString('pemilih_2', $serialized);
        $this->assertStringNotContainsString('pemilih_3', $serialized);
    }

    public function test_login_page_has_no_demo_picker_and_links_to_register(): void
    {
        $response = $this->get('/login')->assertOk();
        $response->assertSee('Buat akun baru');
        $response->assertDontSee('Akun pemilih uji coba');
        $response->assertDontSee('superadmin123');
        $response->assertDontSee('admin123');
        $response->assertDontSee('pemilih_1');
    }

    public function test_new_user_can_register_as_voter(): void
    {
        $this->get('/register')->assertOk()->assertSee('Buat akun pemilih baru');

        $response = $this->post('/register', [
            'name' => 'Pemilih Baru Daftar',
            'username' => 'daftar_baru1',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('polls.index'));

        $created = User::where('username', 'daftar_baru1')->firstOrFail();
        $this->assertEquals('user', $created->role);
        $this->assertFalse($created->is_default_password);
        $this->assertAuthenticatedAs($created, 'web');
    }

    public function test_csv_import_command_is_idempotent(): void
    {
        $tmpCsv = storage_path('app/test_import_users.csv');
        file_put_contents($tmpCsv, implode("\n", [
            'username,name,password,role',
            'csv_user1,Budi Santoso,pass1234,user',
            'csv_user2,Ani Wijaya,pass5678,user',
        ]));

        try {
            $initialUsers = User::count();

            $exit1 = Artisan::call('import:users', ['file' => $tmpCsv]);
            $this->assertEquals(0, $exit1);
            $this->assertEquals($initialUsers + 2, User::count());
            $this->assertTrue(User::where('username', 'csv_user1')->firstOrFail()->is_default_password);

            $exit2 = Artisan::call('import:users', ['file' => $tmpCsv]);
            $this->assertEquals(0, $exit2);
            $this->assertEquals($initialUsers + 2, User::count());
        } finally {
            @unlink($tmpCsv);
        }
    }

    public function test_admin_web_csv_import_and_professional_csv_export(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $endedPoll = Poll::where('title', 'Tema Desain Kartu Identitas Panitia LKS 2026')->firstOrFail();

        $template = $this->actingAs($admin, 'web')
            ->get(route('admin.users.template'))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $template->headers->get('Content-Type'));

        $csvContent = implode("\n", [
            'username,name,password,role',
            'web_csv_1,Dina Kartika,rahasia123,user',
        ]);
        $file = UploadedFile::fake()->createWithContent('import.csv', $csvContent);

        $beforeCount = User::count();

        $this->actingAs($admin, 'web')
            ->post(route('admin.users.import'), ['csv_file' => $file])
            ->assertRedirect();

        $this->assertEquals($beforeCount + 1, User::count());

        $export = $this->actingAs($admin, 'web')
            ->get(route('polls.export', $endedPoll->id))
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $export->headers->get('Content-Type'));
        $body = $export->streamedContent();
        $this->assertStringContainsString('A. INFORMASI JAJAK PENDAPAT', $body);
        $this->assertStringContainsString('B. RINGKASAN PARTISIPASI & HASIL', $body);
        $this->assertStringContainsString('C. RINCIAN PEROLEHAN SUARA', $body);
        $this->assertStringContainsString('D. CATATAN INTEGRITAS & PENGESAHAN', $body);
        $this->assertStringContainsString('TOTAL KESELURUHAN', $body);
    }
}
