<?php 

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Chat;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class Sprint2Test extends TestCase
{
    use RefreshDatabase;

    // =====================================================
    // HELPER PEMBUAT USER
    // =====================================================

    private function createUser(array $data = []): User
    {
        return User::create(array_merge([
            'nama' => 'Budi Santoso',
            'email' => uniqid('user_') . '@example.com',
            'password' => Hash::make('Secret123!'),
            'gender' => 'Laki-laki',
            'prodi' => 'Informatika',
            'lokasi' => [
                'provinsi' => 'Jawa Timur',
                'kota' => 'Kabupaten Nganjuk',
            ],
            'bidang_diminati' => [
                'predefined' => ['Web Development'],
                'custom' => null,
            ],
            'streak' => 0,
        ], $data));
    }

    private function createChat(User $sender, User $receiver, array $data = []): Chat
    {
        return Chat::create(array_merge([
            'id_pengirim' => $sender->id_user,
            'id_penerima' => $receiver->id_user,
            'pesan' => 'Halo, ayo belajar bersama!',
            'waktu_kirim' => now(),
        ], $data));
    }

    // =====================================================
    // 1. REKOMENDASI TEMAN BELAJAR
    // =====================================================

    public function test_dashboard_can_be_opened(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertViewIs('dashboard');
    }

    public function test_dashboard_displays_recommendations(): void
    {
        $user = $this->createUser();

        $candidate = $this->createUser([
            'nama' => 'Andi',
            'email' => 'andi@example.com',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertViewHas('recommendations');

        $recommendations = $response->viewData('recommendations');

        $this->assertTrue(
            $recommendations->contains('id_user', $candidate->id_user)
        );
    }

    public function test_recommendation_does_not_include_current_user(): void
    {
        $user = $this->createUser();

        $this->createUser([
            'email' => 'candidate@example.com',
        ]);

        $recommendations = app(RecommendationService::class)
            ->getRecommendations($user);

        $this->assertFalse(
            $recommendations->contains('id_user', $user->id_user)
        );
    }

    public function test_recommendation_excludes_users_with_incomplete_profile(): void
    {
        $user = $this->createUser();

        $candidate = $this->createUser([
            'email' => 'incomplete@example.com',
            'prodi' => null,
        ]);

        $recommendations = app(RecommendationService::class)
            ->getRecommendations($user);

        $this->assertFalse(
            $recommendations->contains('id_user', $candidate->id_user)
        );
    }

    public function test_recommendation_excludes_users_with_low_similarity_score(): void
    {
        $user = $this->createUser();

        $candidate = $this->createUser([
            'email' => 'different@example.com',
            'prodi' => 'Kedokteran',
            'lokasi' => [
                'provinsi' => 'Papua',
                'kota' => 'Kota Jayapura',
            ],
            'bidang_diminati' => [
                'predefined' => ['Biologi'],
                'custom' => null,
            ],
        ]);

        $recommendations = app(RecommendationService::class)
            ->getRecommendations($user);

        $this->assertFalse(
            $recommendations->contains('id_user', $candidate->id_user)
        );
    }

    public function test_recommendation_is_sorted_by_highest_similarity(): void
    {
        $user = $this->createUser();

        $highMatch = $this->createUser([
            'nama' => 'High Match',
            'email' => 'high@example.com',
        ]);

        $lowMatch = $this->createUser([
            'nama' => 'Low Match',
            'email' => 'low@example.com',
            'prodi' => 'Sistem Informasi',
            'bidang_diminati' => [
                'predefined' => ['UI/UX'],
                'custom' => null,
            ],
        ]);

        $recommendations = app(RecommendationService::class)
            ->getRecommendations($user);

        $this->assertLessThan(
            $recommendations->search(
                fn ($item) => $item->id_user === $lowMatch->id_user
            ),
            $recommendations->search(
                fn ($item) => $item->id_user === $highMatch->id_user
            )
        );
    }

    public function test_dashboard_recommendation_limit_is_six(): void
    {
        $user = $this->createUser();

        for ($i = 1; $i <= 8; $i++) {
            $this->createUser([
                'nama' => 'User ' . $i,
                'email' => 'user' . $i . '@example.com',
            ]);
        }

        $recommendations = app(RecommendationService::class)
            ->getRecommendations($user, 6);

        $this->assertCount(6, $recommendations);
    }

    // =====================================================
    // 2. PERHITUNGAN SIMILARITY
    // =====================================================

    public function test_similarity_score_for_same_province_city_and_program(): void
    {
        $userA = $this->createUser();

        $userB = $this->createUser([
            'email' => 'similar@example.com',
            'bidang_diminati' => [
                'predefined' => ['Data Science'],
                'custom' => null,
            ],
        ]);

        $score = app(RecommendationService::class)
            ->calculateSimilarity($userA, $userB);

        // Provinsi 10% + Kota 50% + Prodi 25%
        $this->assertEquals(0.85, $score);
    }

    public function test_similarity_score_for_same_interest(): void
    {
        $userA = $this->createUser();

        $userB = $this->createUser([
            'email' => 'interest@example.com',
            'prodi' => 'Sistem Informasi',
            'bidang_diminati' => [
                'predefined' => ['Web Development'],
                'custom' => null,
            ],
        ]);

        $score = app(RecommendationService::class)
            ->calculateSimilarity($userA, $userB);

        // Provinsi 10% + Kota 50% + Minat 15%
        $this->assertEquals(0.75, $score);
    }

    public function test_similarity_score_is_zero_for_completely_different_users(): void
    {
        $userA = $this->createUser();

        $userB = $this->createUser([
            'email' => 'different-user@example.com',
            'prodi' => 'Kedokteran',
            'lokasi' => [
                'provinsi' => 'Papua',
                'kota' => 'Kota Jayapura',
            ],
            'bidang_diminati' => [
                'predefined' => ['Biologi'],
                'custom' => null,
            ],
        ]);

        $score = app(RecommendationService::class)
            ->calculateSimilarity($userA, $userB);

        $this->assertEquals(0.0, $score);
    }

 
    public function test_similarity_program_is_case_insensitive(): void
    {
        $userA = $this->createUser([
            'prodi' => 'Informatika',
        ]);

        $userB = $this->createUser([
            'email' => 'case@example.com',
            'prodi' => 'informatika',
            'bidang_diminati' => [
                'predefined' => ['UI/UX'],
                'custom' => null,
            ],
        ]);

        $score = app(RecommendationService::class)
            ->calculateSimilarity($userA, $userB);

        // Provinsi 10% + Kota 50% + Prodi 25%
        $this->assertEquals(0.85, $score);
    }


    // =====================================================
    // 3. PENCARIAN TEMAN BELAJAR
    // =====================================================

    public function test_search_page_can_be_opened(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get('/cari');

        $response->assertOk()
            ->assertViewIs('cari')
            ->assertViewHas('recommendations')
            ->assertViewHas('filterOptions');
    }

    public function test_search_results_page_can_be_opened(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get('/hasil');

        $response->assertOk()
            ->assertViewIs('hasil')
            ->assertViewHas('results');
    }

    public function test_search_filters_by_gender(): void
    {
        $user = $this->createUser();

        $male = $this->createUser([
            'nama' => 'Andi',
            'email' => 'male@example.com',
            'gender' => 'Laki-laki',
        ]);

        $female = $this->createUser([
            'nama' => 'Siti',
            'email' => 'female@example.com',
            'gender' => 'Perempuan',
        ]);

        $response = $this->actingAs($user)->get('/hasil?gender=Perempuan');

        $response->assertOk()
            ->assertViewIs('hasil');

        $results = $response->viewData('results');

        $this->assertTrue(
            $results->contains('id_user', $female->id_user)
        );

        $this->assertFalse(
            $results->contains('id_user', $male->id_user)
        );

        $this->assertFalse(
            $results->contains('id_user', $user->id_user)
        );
    }

    public function test_search_filters_by_study_program(): void
    {
        $user = $this->createUser();

        $matching = $this->createUser([
            'email' => 'matching-prodi@example.com',
            'prodi' => 'Informatika',
        ]);

        $notMatching = $this->createUser([
            'email' => 'other-prodi@example.com',
            'prodi' => 'Akuntansi',
        ]);

        $response = $this->actingAs($user)->get('/hasil?prodi=Informatika');

        $response->assertOk();

        $results = $response->viewData('results');

        $this->assertTrue(
            $results->contains('id_user', $matching->id_user)
        );

        $this->assertFalse(
            $results->contains('id_user', $notMatching->id_user)
        );
    }

    public function test_search_filters_by_province_and_city(): void
    {
        $user = $this->createUser();

        $matching = $this->createUser([
            'email' => 'location-match@example.com',
            'lokasi' => [
                'provinsi' => 'Jawa Timur',
                'kota' => 'Kabupaten Nganjuk',
            ],
        ]);

        $notMatching = $this->createUser([
            'email' => 'location-other@example.com',
            'lokasi' => [
                'provinsi' => 'Jawa Barat',
                'kota' => 'Kota Bandung',
            ],
        ]);

        $response = $this->actingAs($user)->get(
            '/hasil?provinsi=Jawa+Timur&kota=Kabupaten+Nganjuk'
        );

        $response->assertOk();

        $results = $response->viewData('results');

        $this->assertTrue(
            $results->contains('id_user', $matching->id_user)
        );

        $this->assertFalse(
            $results->contains('id_user', $notMatching->id_user)
        );
    }

    public function test_search_returns_empty_results_when_no_match(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get(
            '/hasil?prodi=Kedokteran'
        );

        $response->assertOk()
            ->assertViewIs('hasil');

        $results = $response->viewData('results');

        $this->assertCount(0, $results);
    }

    // =====================================================
    // 4. CHAT DAN KOMUNIKASI
    // =====================================================

    public function test_chat_list_page_can_be_opened(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get('/chat');

        $response->assertOk()
            ->assertViewIs('chat')
            ->assertViewHas('threads');
    }

    public function test_chat_list_displays_chat_partner(): void
    {
        $user = $this->createUser();

        $partner = $this->createUser([
            'nama' => 'Andi',
            'email' => 'andi-chat@example.com',
        ]);

        $this->createChat($user, $partner);

        $response = $this->actingAs($user)->get('/chat');

        $response->assertOk();

        $threads = $response->viewData('threads');

        $this->assertTrue(
            $threads->contains('id_user', $partner->id_user)
        );
    }

    public function test_user_can_open_chat_room(): void
    {
        $user = $this->createUser();

        $partner = $this->createUser([
            'email' => 'partner-room@example.com',
        ]);

        $response = $this->actingAs($user)->get(
            '/chat-room/' . $partner->id_user
        );

        $response->assertOk()
            ->assertViewIs('chat-room')
            ->assertViewHas('partner');
    }

    public function test_user_can_view_chat_messages(): void
    {
        $user = $this->createUser();

        $partner = $this->createUser([
            'email' => 'partner-message@example.com',
        ]);

        $this->createChat($user, $partner, [
            'pesan' => 'Halo Andi!',
        ]);

        $this->createChat($partner, $user, [
            'pesan' => 'Halo Budi!',
        ]);

        $response = $this->actingAs($user)->getJson(
            '/chat-room/' . $partner->id_user . '/messages'
        );

        $response->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonFragment([
                'message' => 'Halo Andi!',
            ])
            ->assertJsonFragment([
                'message' => 'Halo Budi!',
            ]);
    }

    public function test_user_can_send_chat_message(): void
    {
        $user = $this->createUser();

        $partner = $this->createUser([
            'email' => 'partner-send@example.com',
        ]);

        $response = $this->actingAs($user)->postJson(
            '/chat-room/' . $partner->id_user . '/messages',
            [
                'pesan' => 'Halo, ayo belajar Laravel!',
            ]
        );

        $response->assertCreated()
            ->assertJsonFragment([
                'message' => 'Halo, ayo belajar Laravel!',
                'outgoing' => true,
            ]);

        $this->assertDatabaseHas('chats', [
            'id_pengirim' => $user->id_user,
            'id_penerima' => $partner->id_user,
            'pesan' => 'Halo, ayo belajar Laravel!',
        ]);
    }

    public function test_chat_message_is_required(): void
    {
        $user = $this->createUser();

        $partner = $this->createUser([
            'email' => 'partner-empty@example.com',
        ]);

        $response = $this->actingAs($user)->postJson(
            '/chat-room/' . $partner->id_user . '/messages',
            [
                'pesan' => '',
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('pesan');

        $this->assertDatabaseMissing('chats', [
            'id_pengirim' => $user->id_user,
            'id_penerima' => $partner->id_user,
            'pesan' => '',
        ]);
    }

    public function test_chat_message_cannot_exceed_2000_characters(): void
    {
        $user = $this->createUser();

        $partner = $this->createUser([
            'email' => 'partner-long@example.com',
        ]);

        $response = $this->actingAs($user)->postJson(
            '/chat-room/' . $partner->id_user . '/messages',
            [
                'pesan' => str_repeat('a', 2001),
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('pesan');
    }

    public function test_user_cannot_open_chat_room_with_themselves(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get(
            '/chat-room/' . $user->id_user
        );

        $response->assertNotFound();
    }

    public function test_user_cannot_get_messages_from_themselves(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->getJson(
            '/chat-room/' . $user->id_user . '/messages'
        );

        $response->assertNotFound();
    }

    public function test_user_cannot_send_message_to_themselves(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->postJson(
            '/chat-room/' . $user->id_user . '/messages',
            [
                'pesan' => 'Pesan untuk diri sendiri',
            ]
        );

        $response->assertNotFound();

        $this->assertDatabaseMissing('chats', [
            'id_pengirim' => $user->id_user,
            'id_penerima' => $user->id_user,
        ]);
    }
}
