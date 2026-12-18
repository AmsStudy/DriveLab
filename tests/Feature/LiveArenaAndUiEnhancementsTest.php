<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Soal;
use App\Models\SoalAttachment;
use App\Models\Submission;
use App\Models\User;
use App\Services\QuizScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LiveArenaAndUiEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role'   => 'admin',
            'status' => 'active',
        ]);
    }

    public function test_live_arena_filters_by_current_session_by_default_and_supports_all_or_specific_session(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Kuis Multi Sesi',
            'session_status'     => 'waiting',
            'current_session'    => 1,
            'time_limit_minutes' => 30,
            'is_active'          => true,
        ]);

        // Sesi 1: Student A bergabung & sesi selesai
        $this->post(route('quiz.start', $quiz->unique_token), [
            'nim'  => '13020230001',
            'nama' => 'Peserta Sesi Satu',
        ])->assertRedirect();

        $this->actingAs($this->admin)->postJson(route('admin.quizzes.session.start', $quiz))
            ->assertOk()
            ->assertJson(['current_session' => 1]);

        $this->actingAs($this->admin)->postJson(route('admin.quizzes.session.end', $quiz))
            ->assertOk();

        // Buka Ruang Tunggu Baru -> otomatis pindah ke Sesi 2
        $this->actingAs($this->admin)->postJson(route('admin.quizzes.session.reset', $quiz))
            ->assertOk()
            ->assertJson(['current_session' => 2]);

        $this->assertEquals(2, $quiz->fresh()->current_session);

        // Sesi 2: Student B bergabung & sesi dimulai
        $this->post(route('quiz.start', $quiz->unique_token), [
            'nim'  => '13020230002',
            'nama' => 'Peserta Sesi Dua',
        ])->assertRedirect();

        $this->actingAs($this->admin)->postJson(route('admin.quizzes.session.start', $quiz))
            ->assertOk()
            ->assertJson(['current_session' => 2]);

        // Default (?session=current / tanpa param): hanya tampil Sesi 2
        $defaultRes = $this->actingAs($this->admin)
            ->getJson(route('admin.quizzes.projector.data', $quiz));
        $defaultRes->assertOk()
            ->assertJsonPath('current_session', 2)
            ->assertJsonPath('total_students', 1)
            ->assertJsonPath('total_all_sessions_students', 2);
        $this->assertEquals(['Peserta Sesi Dua'], collect($defaultRes->json('leaderboard'))->pluck('student_name')->all());

        // Filter ?session=1: hanya tampil Sesi 1
        $sess1Res = $this->actingAs($this->admin)
            ->getJson(route('admin.quizzes.projector.data', [$quiz, 'session' => 1]));
        $sess1Res->assertOk()
            ->assertJsonPath('total_students', 1);
        $this->assertEquals(['Peserta Sesi Satu'], collect($sess1Res->json('leaderboard'))->pluck('student_name')->all());

        // Filter ?session=all: tampil kedua sesi
        $allRes = $this->actingAs($this->admin)
            ->getJson(route('admin.quizzes.projector.data', [$quiz, 'session' => 'all']));
        $allRes->assertOk()
            ->assertJsonPath('total_students', 2);
        $names = collect($allRes->json('leaderboard'))->pluck('student_name')->all();
        $this->assertContains('Peserta Sesi Satu', $names);
        $this->assertContains('Peserta Sesi Dua', $names);
    }

    public function test_live_arena_scores_fill_blank_and_multi_select_partial_credit_in_progress(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Kuis Campuran',
            'session_status'     => 'started',
            'current_session'    => 1,
            'time_limit_minutes' => 30,
            'is_active'          => true,
        ]);

        // Soal 1: Fill-in-the-blank (2 blank, 10 poin -> 1 benar = 5 poin)
        $fillQ = $quiz->questions()->create([
            'question_text' => 'Protokol [___] berjalan di port [___].',
            'question_type' => 'fill_blank',
            'points'        => 10,
            'order_num'     => 1,
        ]);
        $fillQ->options()->create(['option_text' => 'HTTP|https', 'is_correct' => true, 'order_num' => 1]);
        $fillQ->options()->create(['option_text' => '80', 'is_correct' => true, 'order_num' => 2]);

        // Soal 2: Multi-select (2 benar, 10 poin -> pilih 1 benar tanpa salah = 5 poin)
        $multiQ = $quiz->questions()->create([
            'question_text' => 'Pilih protokol layer transport:',
            'question_type' => 'multi_select',
            'points'        => 10,
            'order_num'     => 2,
        ]);
        $m1 = $multiQ->options()->create(['option_text' => 'TCP', 'is_correct' => true, 'order_num' => 1]);
        $m2 = $multiQ->options()->create(['option_text' => 'UDP', 'is_correct' => true, 'order_num' => 2]);
        $multiQ->options()->create(['option_text' => 'HTTP', 'is_correct' => false, 'order_num' => 3]);

        // Peserta Unggul: jawab benar penuh kedua soal (20 poin)
        $attTop = QuizAttempt::create([
            'quiz_id'               => $quiz->id,
            'session_number'        => 1,
            'nim'                   => '13020230010',
            'student_name'          => 'Juara Live',
            'total_points_possible' => 20,
            'started_at'            => now()->subMinutes(5),
            'draft_answers'         => [
                $fillQ->id  => ['http', '80'],
                $multiQ->id => [$m1->id, $m2->id],
            ],
        ]);

        // Peserta Parsial: jawab benar sebagian (1 blank benar = 5 poin, 1 multi benar = 5 poin -> total 10 poin)
        $attPartial = QuizAttempt::create([
            'quiz_id'               => $quiz->id,
            'session_number'        => 1,
            'nim'                   => '13020230011',
            'student_name'          => 'Runner Up Parsial',
            'total_points_possible' => 20,
            'started_at'            => now()->subMinutes(5),
            'draft_answers'         => [
                $fillQ->id  => ['http', '443'],
                $multiQ->id => [$m1->id],
            ],
        ]);

        // Peserta Nol: jawaban salah semua (0 poin)
        QuizAttempt::create([
            'quiz_id'               => $quiz->id,
            'session_number'        => 1,
            'nim'                   => '13020230012',
            'student_name'          => 'Peserta Nol',
            'total_points_possible' => 20,
            'started_at'            => now()->subMinutes(5),
            'draft_answers'         => [
                $fillQ->id  => ['FTP', '21'],
            ],
        ]);

        // Verifikasi helper langsung
        $partialFillEval = QuizScoringService::evaluateQuestionAnswer($fillQ, ['http', '443']);
        $this->assertFalse($partialFillEval['is_correct']);
        $this->assertEquals(5, $partialFillEval['points']);

        $res = $this->actingAs($this->admin)->getJson(route('admin.quizzes.projector.data', $quiz));
        $res->assertOk();

        $orderedNames = collect($res->json('leaderboard'))->pluck('student_name')->all();
        $this->assertEquals(['Juara Live', 'Runner Up Parsial', 'Peserta Nol'], $orderedNames);
    }

    public function test_live_monitor_includes_current_session_and_attempt_session_number(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Kuis Monitor Sesi',
            'session_status'     => 'started',
            'current_session'    => 2,
            'time_limit_minutes' => 30,
            'is_active'          => true,
        ]);

        QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'session_number' => 1,
            'nim'            => '13020230020',
            'student_name'   => 'Lama Sesi 1',
            'started_at'     => now()->subHour(),
            'completed_at'   => now()->subMinutes(40),
        ]);

        QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'session_number' => 2,
            'nim'            => '13020230021',
            'student_name'   => 'Baru Sesi 2',
            'started_at'     => now()->subMinutes(2),
        ]);

        $res = $this->actingAs($this->admin)->getJson(route('admin.quizzes.monitor.data', $quiz));
        $res->assertOk()
            ->assertJsonPath('current_session', 2)
            ->assertJsonPath('summary.current_session', 2)
            ->assertJsonPath('active.0.session_number', 2)
            ->assertJsonPath('completed.0.session_number', 1);
    }

    public function test_student_views_do_not_persist_identity_to_local_storage(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Lobby Bersih',
            'session_status'     => 'waiting',
            'time_limit_minutes' => 15,
            'is_active'          => true,
            'classes'            => ['A1', 'A2'],
        ]);

        $lobbyHtml = $this->get(route('quiz.lobby', $quiz->unique_token))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString("localStorage.setItem('labsoal_student_nim'", $lobbyHtml);
        $this->assertStringNotContainsString("localStorage.setItem('labsoal_student_nama'", $lobbyHtml);
        $this->assertStringNotContainsString("localStorage.setItem('labsoal_student_kelas'", $lobbyHtml);

        $soal = Soal::create([
            'user_id'               => $this->admin->id,
            'title'                 => 'Tugas Bersih',
            'kode_unik'             => 'BRS-001',
            'password'              => Hash::make('secret123'),
            'access_type'           => 'lifetime',
            'is_submission_enabled' => true,
            'submission_types'      => ['file', 'link'],
            'is_active'             => true,
            'classes'               => ['A1', 'A2'],
        ]);

        $soalHtml = $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->get(route('soal.access', $soal->unique_token))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString("localStorage.setItem('labsoal_student_nim'", $soalHtml);
        $this->assertStringNotContainsString("localStorage.setItem('labsoal_student_nama'", $soalHtml);
        $this->assertStringNotContainsString("localStorage.setItem('labsoal_student_kelas'", $soalHtml);
    }

    public function test_multiple_link_submission_and_fixed_table_dropdown_render_cleanly(): void
    {
        $soal = Soal::create([
            'user_id'               => $this->admin->id,
            'title'                 => 'Tugas Multi Link',
            'kode_unik'             => 'MLK-001',
            'password'              => Hash::make('secret123'),
            'access_type'           => 'lifetime',
            'is_submission_enabled' => true,
            'submission_types'      => ['link'],
            'is_active'             => true,
            'classes'               => ['A1', 'A2'],
        ]);

        $res = $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->postJson(route('soal.submitTask', $soal->unique_token), [
                'nim'       => '13020230099',
                'nama'      => 'Mahasiswa Multi Link',
                'kelas'     => 'A2',
                'link_urls' => ['https://github.com/example/repo', 'https://drive.google.com/file/d/123'],
            ]);

        $res->assertOk();

        $submission = Submission::where('soal_id', $soal->id)->where('nim', '13020230099')->first();
        $this->assertNotNull($submission);
        $this->assertEquals(2, $submission->getLinksCount());

        $showRes = $this->actingAs($this->admin)->get(route('admin.soal.show', $soal));
        $showRes->assertOk();
        $showRes->assertSee('table-layout: fixed', false);
        $showRes->assertSee('2 Tautan Link', false);
        $showRes->assertSee('position: fixed', false);
    }

    public function test_live_arena_filters_by_session_and_kelas_with_custom_dropdowns(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Kuis Filter Sesi dan Kelas',
            'session_status'     => 'started',
            'current_session'    => 2,
            'time_limit_minutes' => 30,
            'is_active'          => true,
            'classes'            => ['A1'],
        ]);

        // Sesi 1: Kelas A1 & Kelas B1 (B1 muncul dinamis dari attempt)
        QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'session_number' => 1,
            'nim'            => '13020230101',
            'student_name'   => 'Andi S1 A1',
            'kelas'          => 'A1',
            'started_at'     => now()->subHour(),
            'completed_at'   => now()->subMinutes(40),
        ]);
        QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'session_number' => 1,
            'nim'            => '13020230102',
            'student_name'   => 'Budi S1 B1',
            'kelas'          => 'B1',
            'started_at'     => now()->subHour(),
            'completed_at'   => now()->subMinutes(40),
        ]);

        // Sesi 2 (aktif): Kelas A1 & Kelas A2 (A2 muncul dinamis dari attempt)
        QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'session_number' => 2,
            'nim'            => '13020230201',
            'student_name'   => 'Citra S2 A1',
            'kelas'          => 'A1',
            'started_at'     => now()->subMinutes(10),
        ]);
        QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'session_number' => 2,
            'nim'            => '13020230202',
            'student_name'   => 'Dewi S2 A2',
            'kelas'          => 'A2',
            'started_at'     => now()->subMinutes(10),
        ]);

        // Cek halaman HTML Live Arena & Live Monitor memakai custom dropdown (bukan <select> bawaan)
        $projectorHtml = $this->actingAs($this->admin)
            ->get(route('admin.quizzes.projector', $quiz))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('arena-dropdown-btn', $projectorHtml);
        $this->assertStringContainsString('arena-dropdown-menu', $projectorHtml);
        $this->assertStringNotContainsString('<select x-model="selectedSession"', $projectorHtml);
        $this->assertStringNotContainsString('<select x-model="selectedKelas"', $projectorHtml);

        $monitorHtml = $this->actingAs($this->admin)
            ->get(route('admin.quizzes.monitor', $quiz))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Filter Sesi Ujian', $monitorHtml);
        $this->assertStringNotContainsString('<select x-model="selectedSession"', $monitorHtml);
        $this->assertStringNotContainsString('<select x-model="selectedKelas"', $monitorHtml);

        // Cek kombinasi Sesi Berjalan + Kelas A2
        $s2A2 = $this->actingAs($this->admin)
            ->getJson(route('admin.quizzes.projector.data', [$quiz, 'session' => 'current', 'kelas' => 'A2']))
            ->assertOk()
            ->assertJsonPath('total_students', 1);
        $this->assertEquals(['Dewi S2 A2'], collect($s2A2->json('leaderboard'))->pluck('student_name')->all());
        $this->assertEquals(['A1', 'A2', 'B1'], $s2A2->json('classes'));

        // Cek kombinasi Semua Sesi + Kelas A1
        $allA1 = $this->actingAs($this->admin)
            ->getJson(route('admin.quizzes.projector.data', [$quiz, 'session' => 'all', 'kelas' => 'A1']))
            ->assertOk()
            ->assertJsonPath('total_students', 2);
        $namesAllA1 = collect($allA1->json('leaderboard'))->pluck('student_name')->all();
        $this->assertContains('Andi S1 A1', $namesAllA1);
        $this->assertContains('Citra S2 A1', $namesAllA1);
    }

    public function test_multi_session_isolation_waiting_count_results_and_reset_attempts(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Kuis Isolasi Multi Sesi',
            'session_status'     => 'waiting',
            'current_session'    => 2,
            'time_limit_minutes' => 30,
            'is_active'          => true,
            'show_leaderboard'   => true,
            'classes'            => ['A1', 'A2'],
        ]);

        // Sesi 1: 1 selesai + 1 tertinggal belum submit
        QuizAttempt::create([
            'quiz_id'          => $quiz->id,
            'session_number'   => 1,
            'nim'              => '13020230001',
            'student_name'     => 'Juara Sesi 1',
            'kelas'            => 'A1',
            'score'            => 100,
            'duration_seconds' => 60,
            'started_at'       => now()->subHour(),
            'completed_at'     => now()->subMinutes(50),
        ]);
        QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'session_number' => 1,
            'nim'            => '13020230002',
            'student_name'   => 'Tertinggal Sesi 1',
            'kelas'          => 'A2',
            'started_at'     => now()->subHour(),
        ]);

        // Sesi 2: mahasiswa bergabung -> harus dapat attempt baru sesi 2 dan waitingCount hanya 1 (bukan 2)
        $joinRes = $this->post(route('quiz.start', $quiz->unique_token), [
            'nim'   => '13020230002',
            'nama'  => 'Mahasiswa Sesi 2',
            'kelas' => 'A2',
        ]);
        $s2Attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('session_number', 2)
            ->where('nim', '13020230002')
            ->first();
        $this->assertNotNull($s2Attempt);
        $joinRes->assertRedirect(route('quiz.waiting', ['token' => $quiz->unique_token, 'attempt' => $s2Attempt->id]));

        $waitStatus = $this->withSession(['quiz_attempt_' . $quiz->id => $s2Attempt->id])
            ->getJson(route('quiz.waiting.status', ['token' => $quiz->unique_token, 'attempt' => $s2Attempt->id]))
            ->assertOk();
        $waitStatus->assertJsonPath('waiting_count', 1);

        // Selesaikan Sesi 2 dan cek ranking publik khusus sesi 2 (rank #1 dari 1 peserta, bukan tercampur Sesi 1)
        $s2Attempt->update([
            'score'            => 75,
            'duration_seconds' => 120,
            'completed_at'     => now(),
        ]);
        $publicResults = $this->withSession(['quiz_attempt_' . $quiz->id => $s2Attempt->id])
            ->get(route('quiz.results', ['token' => $quiz->unique_token, 'attempt' => $s2Attempt->id]))
            ->assertOk();
        $publicResults->assertViewHas('rank', 1);
        $publicResults->assertViewHas('totalParticipants', 1);

        // Admin filter hasil per sesi dan kelas + export CSV per sesi
        $adminResultsS2 = $this->actingAs($this->admin)
            ->get(route('admin.quizzes.results', [$quiz, 'session' => 2]))
            ->assertOk();
        $adminResultsS2->assertViewHas('totalParticipants', 1);
        $adminResultsS2->assertSee('Mahasiswa Sesi 2');
        $adminResultsS2->assertDontSee('Juara Sesi 1');

        $csvS2 = $this->actingAs($this->admin)
            ->get(route('admin.quizzes.export-csv', [$quiz, 'session' => 2]))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('Mahasiswa Sesi 2', $csvS2);
        $this->assertStringNotContainsString('Juara Sesi 1', $csvS2);

        // Reset all attempts juga harus mengembalikan session_status ke 'waiting' dan current_session ke 1
        $quiz->update(['session_status' => 'ended']);
        $this->actingAs($this->admin)
            ->delete(route('admin.quizzes.reset-attempts', $quiz))
            ->assertRedirect();
        $quiz->refresh();
        $this->assertEquals(1, $quiz->current_session);
        $this->assertEquals('waiting', $quiz->session_status);
    }

    public function test_track_task_handles_multi_link_and_masks_raw_text_answers(): void
    {
        $soal = Soal::create([
            'user_id'               => $this->admin->id,
            'title'                 => 'Tugas Track Task Test',
            'kode_unik'             => 'TRK-001',
            'password'              => Hash::make('secret123'),
            'access_type'           => 'lifetime',
            'is_submission_enabled' => true,
            'submission_types'      => ['link', 'text'],
            'is_active'             => true,
        ]);

        Submission::create([
            'soal_id'         => $soal->id,
            'nim'             => '13020230777',
            'nama'            => 'Rizal Mahasiswa',
            'submission_type' => 'composite',
            'link_url'        => json_encode(['https://github.com/u/a', 'https://github.com/u/b']),
            'text_content'    => 'Isi jawaban rahasia mahasiswa',
        ]);

        $res = $this->getJson(route('soal.trackTask', ['nim' => '13020230777']))
            ->assertOk();

        $item = $res->json('data.0');
        $this->assertEquals('https://github.com/u/a', $item['link_url']);
        $this->assertStringContainsString('2 tautan link', $item['file_name']);
        $this->assertStringContainsString('Jawaban Teks Tersimpan', $item['file_name']);
        $this->assertStringNotContainsString('Isi jawaban rahasia mahasiswa', $item['file_name']);
    }

    public function test_nim_validation_strictly_allows_digits_only_up_to_11_digits(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Kuis Validasi NIM 11 Digit',
            'session_status'     => 'waiting',
            'time_limit_minutes' => 15,
            'is_active'          => true,
        ]);

        // Quiz start: >11 digit atau non-angka ditolak
        $this->post(route('quiz.start', $quiz->unique_token), [
            'nim'  => '123456789012',
            'nama' => 'Terlalu Panjang',
        ])->assertSessionHasErrors('nim');

        $this->post(route('quiz.start', $quiz->unique_token), [
            'nim'  => '1302023-001',
            'nama' => 'Ada Strip',
        ])->assertSessionHasErrors('nim');

        // Quiz start: 11 digit angka valid
        $this->post(route('quiz.start', $quiz->unique_token), [
            'nim'  => '13020230011',
            'nama' => 'Valid Sebelas',
        ])->assertRedirect();

        $soal = Soal::create([
            'user_id'               => $this->admin->id,
            'title'                 => 'Tugas Validasi NIM 11 Digit',
            'kode_unik'             => 'NIM-011',
            'password'              => Hash::make('secret123'),
            'access_type'           => 'lifetime',
            'is_submission_enabled' => true,
            'submission_types'      => ['text'],
            'is_active'             => true,
        ]);

        // Submit tugas: >11 digit atau non-angka ditolak
        $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->postJson(route('soal.submitTask', $soal->unique_token), [
                'nim'          => '123456789012',
                'nama'         => 'Terlalu Panjang',
                'text_content' => 'Jawaban tugas',
            ])->assertStatus(422)->assertJsonValidationErrors('nim');

        $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->postJson(route('soal.submitTask', $soal->unique_token), [
                'nim'          => '1302023000A',
                'nama'         => 'Ada Huruf',
                'text_content' => 'Jawaban tugas',
            ])->assertStatus(422)->assertJsonValidationErrors('nim');

        // Track task: >11 digit atau non-angka ditolak
        $this->getJson(route('soal.trackTask', ['nim' => '123456789012']))
            ->assertStatus(422)->assertJsonValidationErrors('nim');

        $this->getJson(route('soal.trackTask', ['nim' => '1302023-001']))
            ->assertStatus(422)->assertJsonValidationErrors('nim');
    }

    public function test_security_hardening_and_deterministic_quiz_shuffle(): void
    {
        // 1. FileSecurityService menolak file .html dan .svg
        $htmlFile = \Illuminate\Http\UploadedFile::fake()->create('malicious.html', 10, 'text/html');
        [$okHtml] = \App\Services\FileSecurityService::validate($htmlFile, ['all']);
        $this->assertFalse($okHtml);

        $svgFile = \Illuminate\Http\UploadedFile::fake()->create('vector.svg', 10, 'image/svg+xml');
        [$okSvg] = \App\Services\FileSecurityService::validate($svgFile, ['all']);
        $this->assertFalse($okSvg);

        // 2. SuperAdmin tidak bisa dinonaktifkan melalui UserController::reject
        $superAdmin = User::factory()->create(['role' => 'superadmin', 'status' => 'active']);
        $this->actingAs($superAdmin)
            ->patch(route('admin.users.reject', $superAdmin))
            ->assertForbidden();

        // 3. Unduh submission milik sendiri wajib memiliki signature HMAC valid
        \Illuminate\Support\Facades\Storage::fake('private');
        $soal = Soal::create([
            'user_id'               => $this->admin->id,
            'title'                 => 'Tugas Signed Download',
            'kode_unik'             => 'SIG-001',
            'password'              => Hash::make('secret123'),
            'access_type'           => 'lifetime',
            'is_submission_enabled' => true,
            'submission_types'      => ['file', 'text'],
            'is_active'             => true,
        ]);
        $uploaded = \Illuminate\Http\UploadedFile::fake()->create('tugas.pdf', 50);
        $path = $uploaded->storeAs('submissions/' . $soal->id, 'tugas.pdf', 'private');
        $sub = Submission::create([
            'soal_id'            => $soal->id,
            'nim'                => '13020230555',
            'nama'               => 'Pemilik Sah',
            'submission_type'    => 'composite',
            'file_path'          => $path,
            'file_original_name' => 'tugas.pdf',
            'text_content'       => 'Jawaban rahasia pemilik',
        ]);
        $subFile = $sub->files()->create(['file_path' => $path, 'file_original_name' => 'tugas.pdf', 'file_size' => 50]);

        // Tanpa signature sah -> 403
        $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->get(route('soal.downloadOwnSubmission', ['token' => $soal->unique_token, 'fileId' => $subFile->id, 'nim' => '13020230555']))
            ->assertForbidden();

        // checkSubmission tidak membocorkan text_content mentah dan menyertakan download_url bertanda tangan valid
        $checkRes = $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->getJson(route('soal.checkSubmission', ['token' => $soal->unique_token, 'nim' => '13020230555']))
            ->assertOk();
        $this->assertArrayNotHasKey('text_content', $checkRes->json());
        $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->get($checkRes->json('files.0.download_url'))
            ->assertOk();

        // 4. Urutan soal acak (shuffle_questions & shuffle_options) konsisten saat refresh (F5)
        $quiz = Quiz::create([
            'user_id'           => $this->admin->id,
            'title'             => 'Kuis Acak Deterministik',
            'session_status'    => 'started',
            'shuffle_questions' => true,
            'shuffle_options'   => true,
            'is_active'         => true,
        ]);
        for ($i = 1; $i <= 5; $i++) {
            $q = $quiz->questions()->create(['question_text' => "Soal {$i}", 'question_type' => 'multiple_choice', 'points' => 20, 'order_num' => $i]);
            $q->options()->create(['option_text' => "Opsi A {$i}", 'is_correct' => true, 'order_num' => 1]);
            $q->options()->create(['option_text' => "Opsi B {$i}", 'is_correct' => false, 'order_num' => 2]);
            $q->options()->create(['option_text' => "Opsi C {$i}", 'is_correct' => false, 'order_num' => 3]);
        }
        $attempt = QuizAttempt::create([
            'quiz_id'      => $quiz->id,
            'nim'          => '13020230888',
            'student_name' => 'Peserta Deterministik',
            'started_at'   => now(),
        ]);

        $res1 = $this->withSession(['quiz_attempt_' . $quiz->id => $attempt->id])
            ->get(route('quiz.play', ['token' => $quiz->unique_token, 'attempt' => $attempt->id]))
            ->assertOk();
        $res2 = $this->withSession(['quiz_attempt_' . $quiz->id => $attempt->id])
            ->get(route('quiz.play', ['token' => $quiz->unique_token, 'attempt' => $attempt->id]))
            ->assertOk();

        $this->assertEquals(
            $res1->viewData('clientQuestions')->pluck('id')->all(),
            $res2->viewData('clientQuestions')->pluck('id')->all()
        );
    }

    public function test_word_upload_and_single_payload_in_soal_view(): void
    {
        \Illuminate\Support\Facades\Storage::fake('private');

        $soal = Soal::create([
            'user_id'               => $this->admin->id,
            'title'                 => 'Tugas Laporan Word',
            'kode_unik'             => 'WRD-001',
            'password'              => Hash::make('secret123'),
            'access_type'           => 'lifetime',
            'is_submission_enabled' => true,
            'submission_types'      => ['file'],
            'allowed_extensions'    => ['pdf', 'word', 'archive'],
            'deadline_at'           => now()->addDays(2),
            'is_active'             => true,
        ]);

        // View mahasiswa menampilkan .doc,.docx dan tidak menduplikasi formData.append('file', ...)
        // serta menyembunyikan empty-state materi jika hanya pengumpulan tugas tanpa lampiran/catatan
        $viewHtml = $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->get(route('soal.view', $soal->unique_token))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('.doc,.docx', $viewHtml);
        $this->assertStringNotContainsString("formData.append('file', selectedFiles[0])", $viewHtml);
        $this->assertStringNotContainsString('Dokumen ini belum memiliki file atau materi yang diunggah.', $viewHtml);

        // File .docx dengan byte acak <?= di stream biner tetap lolos saat 'word' diizinkan
        $docx = \Illuminate\Http\UploadedFile::fake()->createWithContent('laporan.docx', "PK\x03\x04dummy<?=binary");
        $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->postJson(route('soal.submitTask', $soal->unique_token), [
                'nim'   => '13020230999',
                'nama'  => 'Mahasiswa Word',
                'files' => [$docx],
            ])
            ->assertOk();
    }

    public function test_quiz_and_soal_slug_generation_handles_soft_deleted_records(): void
    {
        // Kuis dengan judul sama seperti yang sudah dihapus ke Recycle Bin (soft delete)
        $deletedQuiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'ASISTENSI III SI_PTI (2026)',
            'time_limit_minutes' => 15,
            'is_active'          => true,
        ]);
        $this->assertEquals('asistensi-iii-si-pti-2026', $deletedQuiz->slug);
        $deletedQuiz->delete();

        $this->actingAs($this->admin)->post(route('admin.quizzes.store'), [
            'title'              => 'ASISTENSI III SI_PTI (2026)',
            'time_limit_minutes' => 15,
        ])->assertRedirect();

        $newQuiz = Quiz::where('title', 'ASISTENSI III SI_PTI (2026)')->first();
        $this->assertNotNull($newQuiz);
        $this->assertEquals('asistensi-iii-si-pti-2026-1', $newQuiz->slug);

        // Soal dengan judul sama seperti yang sudah dihapus ke Recycle Bin (soft delete)
        $deletedSoal = Soal::create([
            'user_id'     => $this->admin->id,
            'title'       => 'Modul Jaringan 2026',
            'kode_unik'   => 'NET-2026-A',
            'password'    => Hash::make('secret123'),
            'access_type' => 'lifetime',
            'is_active'   => true,
        ]);
        $this->assertEquals('modul-jaringan-2026', $deletedSoal->slug);
        $deletedSoal->delete();

        $this->actingAs($this->admin)->post(route('admin.soal.store'), [
            'title'       => 'Modul Jaringan 2026',
            'kode_unik'   => 'NET-2026-B',
            'password'    => 'secret123',
            'access_type' => 'lifetime',
        ])->assertRedirect();

        $newSoal = Soal::where('kode_unik', 'NET-2026-B')->first();
        $this->assertNotNull($newSoal);
        $this->assertEquals('modul-jaringan-2026-1', $newSoal->slug);
    }

    public function test_quiz_attempt_is_online_and_time_remaining_handle_carbon3_and_pause(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Kuis Carbon & Pause',
            'session_status'     => 'paused',
            'paused_at'          => now()->subMinutes(5),
            'time_limit_minutes' => 30,
            'is_active'          => true,
        ]);

        $offlineAttempt = QuizAttempt::create([
            'quiz_id'           => $quiz->id,
            'nim'               => '13020230701',
            'student_name'      => 'Mahasiswa Offline',
            'started_at'        => now()->subMinutes(15),
            'last_heartbeat_at' => now()->subMinutes(5),
        ]);

        $onlineAttempt = QuizAttempt::create([
            'quiz_id'           => $quiz->id,
            'nim'               => '13020230702',
            'student_name'      => 'Mahasiswa Online',
            'started_at'        => now()->subMinutes(15),
            'last_heartbeat_at' => now()->subSeconds(10),
        ]);

        $this->assertFalse($offlineAttempt->isOnline());
        $this->assertTrue($onlineAttempt->isOnline());

        // Elapsed frozen at 10 minutes (paused 5 mins ago after 15 mins total) => ~20 minutes (1200s) remaining
        $remaining = $onlineAttempt->timeRemainingSeconds();
        $this->assertNotNull($remaining);
        $this->assertGreaterThanOrEqual(1195, $remaining);
        $this->assertLessThanOrEqual(1205, $remaining);
    }

    public function test_preview_file_rejects_link_attachment_with_404(): void
    {
        $soal = Soal::create([
            'user_id'     => $this->admin->id,
            'title'       => 'Modul Link Preview',
            'kode_unik'   => 'LNK-404',
            'password'    => Hash::make('secret123'),
            'access_type' => 'lifetime',
            'is_active'   => true,
        ]);

        $attachment = SoalAttachment::create([
            'soal_id'      => $soal->id,
            'type'         => 'link',
            'external_url' => 'https://example.com/materi',
        ]);

        $this->withSession(["soal_access_{$soal->unique_token}" => true])
            ->get(route('soal.file', ['token' => $soal->unique_token, 'attachment' => $attachment->id]))
            ->assertNotFound();
    }

    public function test_locked_student_cannot_autosave_or_submit_quiz(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Kuis Kunci Peserta',
            'session_status'     => 'started',
            'time_limit_minutes' => 30,
            'is_active'          => true,
        ]);

        $attempt = QuizAttempt::create([
            'quiz_id'      => $quiz->id,
            'nim'          => '13020230777',
            'student_name' => 'Mahasiswa Terkunci',
            'started_at'   => now()->subMinutes(2),
            'is_locked'    => true,
        ]);

        $this->withSession(["quiz_attempt_{$quiz->id}" => $attempt->id])
            ->postJson(route('quiz.autosave', ['token' => $quiz->unique_token, 'attempt' => $attempt->id]), [
                'answers' => [],
            ])
            ->assertStatus(423)
            ->assertJson(['is_locked' => true]);

        $this->withSession(["quiz_attempt_{$quiz->id}" => $attempt->id])
            ->postJson(route('quiz.submit', ['token' => $quiz->unique_token, 'attempt' => $attempt->id]), [
                'answers' => [],
            ])
            ->assertStatus(423)
            ->assertJson(['is_locked' => true]);
    }

    public function test_category_ownership_and_slug_collision_are_enforced(): void
    {
        $otherAdmin = User::factory()->create([
            'role'   => 'admin',
            'status' => 'active',
        ]);

        $otherCategory = Category::create([
            'name'       => 'Kategori Milik Lain',
            'slug'       => 'kategori-milik-lain',
            'created_by' => $otherAdmin->id,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $otherCategory), ['name' => 'Diubah Paksa'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $otherCategory))
            ->assertForbidden();

        Category::create([
            'name'       => 'Basis Data',
            'slug'       => 'basis-data',
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.categories.store'), ['name' => 'Basis Data!'])
            ->assertStatus(422);
    }

    public function test_forgot_and_reset_password_render_standard_value_attribute(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertDontSee(':value="old(', false);

        $this->get(route('password.reset', ['token' => 'test-token', 'email' => 'user@example.com']))
            ->assertOk()
            ->assertSee('value="user@example.com"', false)
            ->assertDontSee(':value="old(', false);
    }

    public function test_expired_ongoing_attempt_in_start_redirects_to_results_and_max_attempts_is_per_session(): void
    {
        $quiz = Quiz::create([
            'user_id'            => $this->admin->id,
            'title'              => 'Kuis Start Flow',
            'session_status'     => 'started',
            'current_session'    => 1,
            'time_limit_minutes' => 10,
            'max_attempts'       => 1,
            'is_active'          => true,
        ]);

        // Ongoing attempt from 20 minutes ago (expired beyond 10m + 30s grace)
        $expiredAttempt = QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'session_number' => 1,
            'nim'            => '13020230801',
            'student_name'   => 'Mahasiswa Expired',
            'started_at'     => now()->subMinutes(20),
        ]);

        $res = $this->post(route('quiz.start', $quiz->unique_token), [
            'nim'  => '13020230801',
            'nama' => 'Mahasiswa Expired',
        ]);

        $res->assertRedirect(route('quiz.results', ['token' => $quiz->unique_token, 'attempt' => $expiredAttempt->id]));
        $this->assertNotNull($expiredAttempt->fresh()->completed_at);

        // Moving to Session 2 must allow the same NIM to start a fresh attempt despite max_attempts = 1 in Session 1
        $quiz->update(['current_session' => 2]);

        $resS2 = $this->post(route('quiz.start', $quiz->unique_token), [
            'nim'  => '13020230801',
            'nama' => 'Mahasiswa Expired',
        ]);

        $s2Attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('session_number', 2)->first();
        $this->assertNotNull($s2Attempt);
        $resS2->assertRedirect(route('quiz.play', ['token' => $quiz->unique_token, 'attempt' => $s2Attempt->id]));
    }

    public function test_login_redirect_preserves_flash_status_and_superadmin_cannot_self_delete(): void
    {
        $this->withSession(['status' => 'Password berhasil direset.'])
            ->get(route('login'))
            ->assertRedirect(route('home', ['admin_login' => 1]))
            ->assertSessionHas('status', 'Password berhasil direset.');

        $superAdmin = User::factory()->create([
            'role'   => 'superadmin',
            'status' => 'active',
        ]);

        $this->actingAs($superAdmin)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotNull(User::find($superAdmin->id));
    }
}
