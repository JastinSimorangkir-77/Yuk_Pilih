<?php

namespace Tests\Feature;

use App\Models\Choice;
use App\Models\Poll;
use App\Models\User;
use App\Models\Vote;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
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

    private function createUser(array $overrides = []): User
    {
        $password = $overrides['plain_password'] ?? 'password123';
        unset($overrides['plain_password']);

        return User::create(array_merge([
            'username' => 'user_' . uniqid(),
            'name' => 'Pengguna Test',
            'password' => Hash::make($password),
            'password_encrypted' => Crypt::encryptString($password),
            'role' => 'user',
            'division_id' => null,
            'is_default_password' => false,
        ], $overrides));
    }

    private function createPoll(User $creator, bool $ended = false): Poll
    {
        $poll = Poll::create([
            'title' => $ended ? 'Poll Selesai Test' : 'Poll Berjalan Test',
            'description' => 'Deskripsi pengujian',
            'deadline' => $ended
                ? now('Asia/Jakarta')->subDay()
                : now('Asia/Jakarta')->addDays(2),
            'created_by' => $creator->id,
        ]);

        Choice::create(['poll_id' => $poll->id, 'label' => 'Opsi A']);
        Choice::create(['poll_id' => $poll->id, 'label' => 'Opsi B']);
        Choice::create(['poll_id' => $poll->id, 'label' => 'Opsi C']);

        return $poll->fresh('choices');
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

    public function test_seeder_only_creates_super_admin_with_no_dummy_data(): void
    {
        $this->assertEquals(1, User::count());
        $this->assertEquals(0, Poll::count());
        $this->assertEquals(0, Vote::count());

        $super = User::where('username', 'superadmin')->firstOrFail();
        $this->assertEquals('super_admin', $super->role);
        $this->assertFalse($super->is_default_password);
        $this->assertEquals('superadmin123', $super->getRevealablePassword());
    }

    public function test_profile_displays_own_password_and_api_hides_encrypted_column(): void
    {
        $super = User::where('username', 'superadmin')->firstOrFail();

        $this->actingAs($super, 'web')
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('superadmin123');

        $login = $this->loginApi('superadmin', 'superadmin123');
        $this->assertArrayNotHasKey('password_encrypted', $login['user']);
        $this->assertArrayNotHasKey('password', $login['user']);
    }

    public function test_super_admin_can_create_and_edit_admin_username_and_password(): void
    {
        $super = User::where('username', 'superadmin')->firstOrFail();

        // Create regular admin by super admin
        $this->actingAs($super, 'web')
            ->post(route('admin.users.store'), [
                'username' => 'admin_satu',
                'name' => 'Admin Satu',
                'role' => 'admin',
                'password' => 'adminAwal1',
            ])
            ->assertRedirect();

        $admin = User::where('username', 'admin_satu')->firstOrFail();
        $this->assertEquals('admin', $admin->role);
        $admin->update(['is_default_password' => false]);

        // Regular active admin CANNOT create another admin
        $this->actingAs($admin, 'web')
            ->post(route('admin.users.store'), [
                'username' => 'admin_ilegal',
                'name' => 'Admin Ilegal',
                'role' => 'admin',
                'password' => 'password123',
            ])
            ->assertSessionHasErrors('role');

        // Super admin edits admin's username & password
        $this->actingAs($super, 'web')
            ->put(route('admin.users.update', $admin->id), [
                'name' => 'Admin Satu Baru',
                'username' => 'admin_baru',
                'role' => 'admin',
                'password' => 'sandiBaru99',
            ])
            ->assertRedirect();

        $admin->refresh();
        $this->assertEquals('admin_baru', $admin->username);
        $this->assertEquals('Admin Satu Baru', $admin->name);
        $this->assertTrue(Hash::check('sandiBaru99', $admin->password));
        $this->assertEquals('sandiBaru99', $admin->getRevealablePassword());
        $this->assertFalse($admin->is_default_password);
    }

    public function test_login_force_password_reset_and_logout_blacklist(): void
    {
        $this->createUser([
            'username' => 'user_baru',
            'plain_password' => '123456',
            'is_default_password' => true,
        ]);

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
            ->postJson('/api/auth/reset_password', [
                'current_password' => '123456',
                'new_password' => 'rahasiaBaru99',
                'new_password_confirmation' => 'rahasiaBaru99',
            ])
            ->assertOk()
            ->assertJsonPath('user.is_default_password', false);

        $this->assertEquals('rahasiaBaru99', User::where('username', 'user_baru')->firstOrFail()->getRevealablePassword());

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_voting_double_vote_protection_anonymity_and_word_report(): void
    {
        $super = User::where('username', 'superadmin')->firstOrFail();
        $voter1 = $this->createUser(['username' => 'voter1', 'plain_password' => 'password123']);
        $voter2 = $this->createUser(['username' => 'voter2', 'plain_password' => 'password123']);

        $ongoingPoll = $this->createPoll($super, false);
        $endedPoll = $this->createPoll($super, true);
        $choiceA = $ongoingPoll->choices[0];
        $endedChoiceA = $endedPoll->choices[0];

        $login1 = $this->loginApi('voter1', 'password123');
        $token1 = $login1['access_token'];

        // Before voting, results hidden
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token1)
            ->getJson("/v1/api/poll/{$ongoingPoll->id}")
            ->assertOk()
            ->assertJsonPath('data.can_view_results', false)
            ->assertJsonPath('data.results', null);

        // First vote succeeds
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token1)
            ->postJson("/v1/api/poll/{$ongoingPoll->id}/vote/{$choiceA->id}")
            ->assertStatus(201);

        // Double vote rejected with 409
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token1)
            ->postJson("/v1/api/poll/{$ongoingPoll->id}/vote/{$choiceA->id}")
            ->assertStatus(409);

        // Vote on ended poll rejected with 422
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$token1)
            ->postJson("/v1/api/poll/{$endedPoll->id}/vote/{$endedChoiceA->id}")
            ->assertStatus(422);

        // Second voter also votes
        $this->resetJwtState();
        $login2 = $this->loginApi('voter2', 'password123');
        $this->resetJwtState();
        $this->withHeader('Authorization', 'Bearer '.$login2['access_token'])
            ->postJson("/v1/api/poll/{$ongoingPoll->id}/vote/{$choiceA->id}")
            ->assertStatus(201);

        // Results show 2 votes for Opsi A, anonymous
        $this->resetJwtState();
        $res = $this->withHeader('Authorization', 'Bearer '.$token1)
            ->getJson("/v1/api/poll/{$ongoingPoll->id}")
            ->assertOk()
            ->assertJsonPath('data.total_votes', 2);

        $serialized = json_encode($res->json('data.ranked_results'));
        $this->assertStringNotContainsString('voter1', $serialized);
        $this->assertStringNotContainsString('voter2', $serialized);

        // Word report export works and is professionally structured
        $word = $this->actingAs($super, 'web')
            ->get(route('polls.export', $ongoingPoll->id))
            ->assertOk();

        $this->assertStringContainsString('application/msword', (string) $word->headers->get('Content-Type'));
        $html = $word->streamedContent();
        $this->assertStringContainsString('A. Informasi Jajak Pendapat', $html);
        $this->assertStringContainsString('B. Ringkasan Partisipasi', $html);
        $this->assertStringContainsString('C. Rincian Perolehan Suara', $html);
        $this->assertStringContainsString('D. Catatan Integritas', $html);
        $this->assertStringContainsString('TOTAL KESELURUHAN', $html);
    }

    public function test_login_page_has_no_demo_picker_and_registration_works(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Buat akun baru')
            ->assertDontSee('Akun pemilih uji coba')
            ->assertDontSee('superadmin123');

        $this->post('/register', [
            'name' => 'Pemilih Baru',
            'username' => 'daftar_baru1',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('polls.index'));

        $created = User::where('username', 'daftar_baru1')->firstOrFail();
        $this->assertEquals('user', $created->role);
        $this->assertEquals('rahasia123', $created->getRevealablePassword());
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
            $initial = User::count();
            $this->assertEquals(0, Artisan::call('import:users', ['file' => $tmpCsv]));
            $this->assertEquals($initial + 2, User::count());
            $this->assertEquals(0, Artisan::call('import:users', ['file' => $tmpCsv]));
            $this->assertEquals($initial + 2, User::count());
        } finally {
            @unlink($tmpCsv);
        }
    }
}
