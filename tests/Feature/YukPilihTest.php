<?php

namespace Tests\Feature;

use App\Models\Choice;
use App\Models\Division;
use App\Models\Poll;
use App\Models\User;
use App\Models\Vote;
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
        // 1. Login user_baru (is_default_password = true)
        $login = $this->loginApi('user_baru', '123456');
        $token = $login['access_token'];
        $this->assertTrue($login['user']['is_default_password']);

        // 2. Blocked from poll endpoints until password reset
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/v1/api/poll')
            ->assertStatus(403)
            ->assertJson(['require_password_reset' => true]);

        // 3. Allowed to access /api/auth/me
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.username', 'user_baru');

        // 4. Reset password succeeds and unlocks poll access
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

        // 5. Logout blacklists the JWT token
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
        $userLogin = $this->loginApi('user_pembayaran1', 'password123');
        $userToken = $userLogin['access_token'];

        $poll = Poll::firstOrFail();

        // User cannot create poll
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->postJson('/v1/api/poll', [
                'title' => 'Poll Ilegal',
                'description' => 'Tidak boleh dibuat user',
                'deadline' => now('Asia/Jakarta')->addDays(2)->toDateTimeString(),
                'choices' => ['A', 'B'],
            ])
            ->assertStatus(403);

        // User cannot delete poll
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->deleteJson('/v1/api/poll/'.$poll->id)
            ->assertStatus(403);

        // Admin CAN create and delete poll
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

    public function test_reject_double_vote_and_ended_poll_vote(): void
    {
        $ongoingPoll = Poll::where('title', 'Pemilihan Jadwal Pelaksanaan LKS Internal 2026')->firstOrFail();
        $endedPoll = Poll::where('title', 'Tema Desain Kartu Identitas Panitia LKS 2026')->firstOrFail();

        $ongoingChoice = $ongoingPoll->choices()->firstOrFail();
        $endedChoice = $endedPoll->choices()->firstOrFail();

        $login = $this->loginApi('user_pembayaran1', 'password123');
        $token = $login['access_token'];

        // First vote succeeds
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/v1/api/poll/{$ongoingPoll->id}/vote/{$ongoingChoice->id}")
            ->assertStatus(201);

        // Second vote (double vote) rejected with 409 Conflict
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/v1/api/poll/{$ongoingPoll->id}/vote/{$ongoingChoice->id}")
            ->assertStatus(409);

        // Vote on ended poll rejected with 422
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/v1/api/poll/{$endedPoll->id}/vote/{$endedChoice->id}")
            ->assertStatus(422);
    }

    public function test_division_points_calculation_and_breakdown_visibility(): void
    {
        $ongoingPoll = Poll::where('title', 'Pemilihan Jadwal Pelaksanaan LKS Internal 2026')->firstOrFail();
        $endedPoll = Poll::where('title', 'Tema Desain Kartu Identitas Panitia LKS 2026')->firstOrFail();

        // user_pembayaran1 has NOT voted in ongoingPoll => division_breakdown MUST be hidden (null)
        $userLogin = $this->loginApi('user_pembayaran1', 'password123');
        $userToken = $userLogin['access_token'];

        $this->resetJwtState();
        $hiddenRes = $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->getJson("/v1/api/poll/{$ongoingPoll->id}")
            ->assertOk()
            ->assertJsonPath('data.can_view_results', false)
            ->assertJsonPath('data.division_breakdown', null);

        // user_ti1 HAS voted in ongoingPoll => division_breakdown IS visible
        $this->resetJwtState();
        $ti1Login = $this->loginApi('user_ti1', 'password123');
        $ti1Token = $ti1Login['access_token'];

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$ti1Token)
            ->getJson("/v1/api/poll/{$ongoingPoll->id}")
            ->assertOk()
            ->assertJsonPath('data.can_view_results', true)
            ->assertJsonIsArray('data.division_breakdown');

        // Ended poll shows all 3 statuses accurately:
        // TI => Seri (0.5), Pembayaran => Menang (1), Pengadaan => Belum Ada Suara (0)
        $this->resetJwtState();
        $endedRes = $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->getJson("/v1/api/poll/{$endedPoll->id}")
            ->assertOk()
            ->assertJsonPath('data.can_view_results', true);

        $breakdown = collect($endedRes->json('data.division_breakdown'))->keyBy('division_name');

        $this->assertEquals('Menang', $breakdown['Pembayaran']['status']);
        $this->assertEquals(1, $breakdown['Pembayaran']['point_contribution']);

        $this->assertEquals('Seri', $breakdown['TI']['status']);
        $this->assertEquals(0.5, $breakdown['TI']['point_contribution']);

        $this->assertEquals('Belum Ada Suara', $breakdown['Pengadaan']['status']);
        $this->assertEquals(0, $breakdown['Pengadaan']['point_contribution']);

        // Total points: choice 0 = 1.5, choice 1 = 0.5, choice 2 = 0
        $results = $endedRes->json('data.results');
        $this->assertEquals(1.5, $results[0]['points']);
        $this->assertEquals(0.5, $results[1]['points']);
        $this->assertEquals(0, $results[2]['points']);

        // Ensure anonymity: voter usernames/user_ids do not appear in division_breakdown
        $serialized = json_encode($endedRes->json('data.division_breakdown'));
        $this->assertStringNotContainsString('user_ti1', $serialized);
        $this->assertStringNotContainsString('user_ti2', $serialized);
        $this->assertStringNotContainsString('user_pembayaran1', $serialized);
    }

    public function test_csv_import_command_is_idempotent(): void
    {
        $tmpCsv = storage_path('app/test_import_users.csv');
        file_put_contents($tmpCsv, implode("\n", [
            'username,name,division,password,role',
            'csv_user1,Budi Santoso,TI,pass1234,user',
            'csv_user2,Ani Wijaya,Humas,pass5678,user',
        ]));

        try {
            $initialUsers = User::count();
            $initialDivisions = Division::count();

            // Run #1
            $exit1 = Artisan::call('import:users', ['file' => $tmpCsv]);
            $this->assertEquals(0, $exit1);
            $this->assertEquals($initialUsers + 2, User::count());
            $this->assertEquals($initialDivisions + 1, Division::count());
            $this->assertTrue(User::where('username', 'csv_user1')->firstOrFail()->is_default_password);

            // Run #2 (must NOT duplicate)
            $exit2 = Artisan::call('import:users', ['file' => $tmpCsv]);
            $this->assertEquals(0, $exit2);
            $this->assertEquals($initialUsers + 2, User::count());
            $this->assertEquals($initialDivisions + 1, Division::count());
        } finally {
            @unlink($tmpCsv);
        }
    }

    public function test_web_ui_force_password_redirect_and_admin_csv_export(): void
    {
        // Guest redirected to login
        $this->get('/polls')->assertRedirect('/login');
        $this->get('/login')->assertOk();

        // user_baru forced to /password/force
        $userBaru = User::where('username', 'user_baru')->firstOrFail();
        $this->actingAs($userBaru, 'web')
            ->get('/polls')
            ->assertRedirect(route('password.force'));

        // Admin can view polls and export CSV
        $admin = User::where('username', 'admin')->firstOrFail();
        $endedPoll = Poll::where('title', 'Tema Desain Kartu Identitas Panitia LKS 2026')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->get('/polls')
            ->assertOk()
            ->assertSee('Tema Desain Kartu Identitas Panitia LKS 2026');

        $export = $this->actingAs($admin, 'web')
            ->get(route('polls.export', $endedPoll->id))
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $export->headers->get('Content-Type'));
    }

    public function test_admin_web_csv_import_and_template_download(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $template = $this->actingAs($admin, 'web')
            ->get(route('admin.users.template'))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $template->headers->get('Content-Type'));

        $csvContent = implode("\n", [
            'username,name,division,password,role',
            'web_csv_1,Dina Kartika,Humas,rahasia123,user',
        ]);
        $file = UploadedFile::fake()->createWithContent('import.csv', $csvContent);

        $beforeCount = User::count();

        $this->actingAs($admin, 'web')
            ->post(route('admin.users.import'), ['csv_file' => $file])
            ->assertRedirect();

        $this->assertEquals($beforeCount + 1, User::count());
        $this->assertTrue(User::where('username', 'web_csv_1')->firstOrFail()->is_default_password);
    }
}
