<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Services\QuizScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PublicQuizController extends Controller
{
    public function joinByCode(Request $request)
    {
        $request->validate([
            'access_code' => 'required|string|max:50',
        ], [
            'access_code.required' => 'Masukkan kode kuis untuk bergabung.',
        ]);

        $code = strtoupper(trim($request->access_code));
        $quiz = Quiz::where('access_code', $code)->first();

        if (!$quiz) {
            return back()->with('quiz_error', 'Kode kuis tidak ditemukan. Periksa kembali kode Anda.')->withInput();
        }

        if (!$quiz->is_active) {
            return back()->with('quiz_error', 'Kuis dengan kode ini sedang dinonaktifkan oleh instruktur/asisten lab.')->withInput();
        }

        return redirect()->route('quiz.lobby', ['token' => $quiz->unique_token]);
    }

    private function findQuizByIdentifier(string $identifier, array $with = []): Quiz
    {
        $query = Quiz::query();
        if (!empty($with)) {
            $query->with($with);
        }

        return $query->where(function ($q) use ($identifier) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('quizzes', 'slug')) {
                $q->where('slug', $identifier)
                  ->orWhere('unique_token', $identifier);
            } else {
                $q->where('unique_token', $identifier);
            }
        })->firstOrFail();
    }

    public function lobby(string $token)
    {
        $quiz = $this->findQuizByIdentifier($token, ['soal']);

        $hasSessionColumn = \Illuminate\Support\Facades\Schema::hasColumn('quiz_attempts', 'session_number')
            && \Illuminate\Support\Facades\Schema::hasColumn('quizzes', 'current_session');
        $currentSession = $hasSessionColumn ? max(1, (int) ($quiz->current_session ?? 1)) : 1;

        $questionsCount = $quiz->questions()->count();
        $totalPoints = $quiz->questions()->sum('points');
        $participantsCount = $quiz->attempts()
            ->whereNotNull('completed_at')
            ->when($hasSessionColumn, fn ($q) => $q->where('session_number', $currentSession))
            ->count();

        $isUpcoming = $quiz->isScheduleUpcoming();
        $isExpired = $quiz->isScheduleExpired();
        $secondsUntilStart = $isUpcoming ? abs((int) now()->diffInSeconds($quiz->starts_at)) : 0;
        $hasPassword = $quiz->hasAccessPassword();

        return view('quiz.lobby', compact(
            'quiz',
            'questionsCount',
            'totalPoints',
            'participantsCount',
            'isUpcoming',
            'isExpired',
            'secondsUntilStart',
            'hasPassword'
        ));
    }

    /**
     * Endpoint status kuis publik untuk sinkronisasi otomatis ruang lobby.
     */
    public function status(string $token)
    {
        $quiz = $this->findQuizByIdentifier($token);

        $isUpcoming = $quiz->isScheduleUpcoming();
        $isExpired = $quiz->isScheduleExpired();
        $secondsUntilStart = $isUpcoming ? abs((int) now()->diffInSeconds($quiz->starts_at)) : 0;

        return response()->json([
            'is_active'           => (bool) $quiz->is_active,
            'session_status'      => $quiz->session_status ?? 'waiting',
            'is_upcoming'         => $isUpcoming,
            'is_expired'          => $isExpired,
            'seconds_until_start' => $secondsUntilStart,
            'title'               => $quiz->title,
            'starts_at'           => $quiz->starts_at ? $quiz->starts_at->translatedFormat('d M Y, H:i') : null,
            'ends_at'             => $quiz->ends_at ? $quiz->ends_at->translatedFormat('d M Y, H:i') : null,
        ]);
    }

    public function start(Request $request, string $token)
    {
        $quiz = $this->findQuizByIdentifier($token);

        if (!$quiz->is_active) {
            return back()->with('error', 'Kuis saat ini tidak aktif atau telah ditutup.');
        }

        // Check if session has already ended by instructor
        if ($quiz->isSessionEnded()) {
            return back()->with('error', 'Sesi kuis ini telah dihentikan / selesai oleh pengawas laboratorium. Akses pengerjaan ditutup.')->withInput();
        }

        // 1. Check schedule: Expired
        if ($quiz->isScheduleExpired()) {
            return back()->with('error', 'Batas waktu akses kuis telah berakhir. Soal tidak dapat diakses lagi.')->withInput();
        }

        // 2. Check schedule: Upcoming
        if ($quiz->isScheduleUpcoming()) {
            return back()->with('error', 'Kuis belum dimulai! Silakan tunggu hitungan mundur hingga waktu mulai tiba.')->withInput();
        }

        // 3. Check access password
        if ($quiz->hasAccessPassword()) {
            $inputPassword = trim((string) $request->input('access_password', ''));
            if (!hash_equals((string) $quiz->access_password, $inputPassword)) {
                return back()->with('error', 'Password akses kuis salah! Pastikan Anda memasukkan password yang diberikan asisten/dosen.')->withInput();
            }
        }

        $rules = [
            'nim'  => 'required|string|max:11|regex:/^[0-9]+$/',
            'nama' => 'required|string|max:100',
        ];
        $messages = [
            'nim.required'  => 'NIM wajib diisi.',
            'nim.max'       => 'NIM maksimal 11 digit angka.',
            'nim.regex'     => 'NIM hanya boleh berisi angka (0-9).',
            'nama.required' => 'Nama lengkap wajib diisi.',
        ];

        if ($quiz->hasClasses()) {
            $rules['kelas'] = ['required', 'string', Rule::in($quiz->getClassesList())];
            $messages['kelas.required'] = 'Pilih kelas Anda terlebih dahulu.';
            $messages['kelas.in']       = 'Kelas yang dipilih tidak valid.';
        }

        $validated = $request->validate($rules, $messages);

        $nim = trim($validated['nim']);
        $nama = trim($validated['nama']);
        $kelas = $quiz->hasClasses() ? trim($validated['kelas']) : null;

        // Check if there's an ongoing uncompleted attempt for this NIM
        $hasSessionColumn = \Illuminate\Support\Facades\Schema::hasColumn('quiz_attempts', 'session_number');
        $currentSession = $hasSessionColumn && \Illuminate\Support\Facades\Schema::hasColumn('quizzes', 'current_session')
            ? max(1, (int) ($quiz->current_session ?? 1))
            : 1;

        $outcome = DB::transaction(function () use ($quiz, $nim, $nama, $kelas, $hasSessionColumn, $currentSession) {
            $ongoingQuery = QuizAttempt::where('quiz_id', $quiz->id)
                ->where('nim', $nim)
                ->whereNull('completed_at');
            if ($hasSessionColumn) {
                $ongoingQuery->where('session_number', $currentSession);
            }
            $ongoing = $ongoingQuery->lockForUpdate()->latest()->first();

            if ($ongoing) {
                if ($kelas && empty($ongoing->kelas)) {
                    $ongoing->update(['kelas' => $kelas]);
                }
                if ($quiz->isSessionWaiting()) {
                    return ['action' => 'waiting', 'attempt' => $ongoing];
                }
                // Check if ongoing has already expired based on time_limit_minutes + extra_time_minutes (skip if paused)
                $totalAllowedMinutes = $quiz->time_limit_minutes + ($ongoing->extra_time_minutes ?? 0);
                if ($totalAllowedMinutes > 0 && !$quiz->isSessionPaused()) {
                    $elapsedSeconds = $ongoing->started_at ? abs((int) now()->diffInSeconds($ongoing->started_at)) : 0;
                    $allowedSeconds = $totalAllowedMinutes * 60;
                    if ($ongoing->started_at && $elapsedSeconds > $allowedSeconds + 30) {
                        // Mark as expired/completed, preserving draft answers, and redirect to results
                        QuizScoringService::finalize($ongoing, $ongoing->draft_answers ?? []);
                        return ['action' => 'results', 'attempt' => $ongoing];
                    }
                }
                return ['action' => 'play', 'attempt' => $ongoing];
            }

            // Check max attempts per session
            $completedAttempts = QuizAttempt::where('quiz_id', $quiz->id)
                ->where('nim', $nim)
                ->whereNotNull('completed_at')
                ->when($hasSessionColumn, fn ($q) => $q->where('session_number', $currentSession))
                ->count();

            if ($quiz->max_attempts > 0 && $completedAttempts >= $quiz->max_attempts) {
                return ['action' => 'max_attempts'];
            }

            $totalPoints = $quiz->questions()->sum('points');

            $attemptData = [
                'quiz_id'               => $quiz->id,
                'nim'                   => $nim,
                'student_name'          => $nama,
                'kelas'                 => $kelas,
                'total_points_possible' => $totalPoints,
                'started_at'            => now(),
                'last_heartbeat_at'     => now(),
            ];
            if ($hasSessionColumn) {
                $attemptData['session_number'] = $currentSession;
            }
            $attempt = QuizAttempt::create($attemptData);

            return ['action' => 'created', 'attempt' => $attempt];
        });

        if ($outcome['action'] === 'max_attempts') {
            return back()->with('error', "Anda telah mencapai batas maksimal pengerjaan ({$quiz->max_attempts} kali).")->withInput();
        }

        $attempt = $outcome['attempt'];
        session(['quiz_attempt_' . $quiz->id => $attempt->id]);
        if ($outcome['action'] === 'created') {
            cache()->forget("quiz_{$quiz->id}_s{$currentSession}_waiting_count");
        }

        if ($outcome['action'] === 'results') {
            return redirect()->route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]);
        }

        if ($outcome['action'] === 'waiting' || ($outcome['action'] === 'created' && $quiz->isSessionWaiting())) {
            return redirect()->route('quiz.waiting', ['token' => $token, 'attempt' => $attempt->id]);
        }

        return redirect()->route('quiz.play', ['token' => $token, 'attempt' => $attempt->id]);
    }

    public function waitingRoom(string $token, QuizAttempt $attempt)
    {
        $quiz = $this->findQuizByIdentifier($token);
        $this->validateAttemptAccess($quiz, $attempt);

        if ($attempt->isCompleted()) {
            return redirect()->route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]);
        }

        if ($quiz->isSessionStarted()) {
            return redirect()->route('quiz.play', ['token' => $token, 'attempt' => $attempt->id]);
        }

        if ($quiz->isSessionEnded()) {
            return redirect()->route('quiz.lobby', ['token' => $token])->with('error', 'Sesi kuis telah dihentikan / ditutup oleh pengawas.');
        }

        // Throttle heartbeat database write to once every 10 seconds per attempt to save database I/O
        if (!$attempt->last_heartbeat_at || abs((int) now()->diffInSeconds($attempt->last_heartbeat_at)) >= 10) {
            $attempt->update(['last_heartbeat_at' => now()]);
        }

        // Hitung peserta di ruang tunggu khusus sesi berjalan (di-cache 3 detik untuk efisiensi DB)
        $waitingCount = $this->getSessionWaitingCount($quiz);

        return view('quiz.waiting', compact('quiz', 'attempt', 'waitingCount'));
    }

    public function waitingStatus(string $token, QuizAttempt $attempt)
    {
        $quiz = $this->findQuizByIdentifier($token);
        $this->validateAttemptAccess($quiz, $attempt);

        // Throttle heartbeat database write to once every 10 seconds per attempt to save database I/O
        if (!$attempt->last_heartbeat_at || abs((int) now()->diffInSeconds($attempt->last_heartbeat_at)) >= 10) {
            $attempt->update(['last_heartbeat_at' => now()]);
        }

        // Hitung peserta di ruang tunggu khusus sesi berjalan (di-cache 3 detik untuk efisiensi DB)
        $waitingCount = $this->getSessionWaitingCount($quiz);

        if ($quiz->isSessionStarted()) {
            return response()->json([
                'session_status' => 'started',
                'redirect'       => route('quiz.play', ['token' => $token, 'attempt' => $attempt->id]),
                'waiting_count'  => $waitingCount,
            ]);
        }

        if ($quiz->isSessionEnded()) {
            return response()->json([
                'session_status' => 'ended',
                'redirect'       => route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]),
                'waiting_count'  => 0,
            ]);
        }

        return response()->json([
            'session_status' => 'waiting',
            'redirect'       => null,
            'waiting_count'  => $waitingCount,
        ]);
    }

    public function sessionCheck(string $token, QuizAttempt $attempt)
    {
        $quiz = $this->findQuizByIdentifier($token);
        $this->validateAttemptAccess($quiz, $attempt);

        // Throttle heartbeat database write to once every 10 seconds per attempt to save database I/O
        if (!$attempt->last_heartbeat_at || abs((int) now()->diffInSeconds($attempt->last_heartbeat_at)) >= 10) {
            $attempt->update(['last_heartbeat_at' => now()]);
        }

        // Cache session status for 2 seconds to eliminate database load for 300 polling students
        $sessionStatus = cache()->remember("quiz_{$quiz->id}_status", 2, function () use ($quiz) {
            return $quiz->fresh()->session_status;
        });

        // Calculate remaining time
        $totalAllowedMinutes = $quiz->time_limit_minutes + ($attempt->extra_time_minutes ?? 0);

        if ($sessionStatus === 'waiting' || $quiz->isSessionWaiting()) {
            return response()->json([
                'status'         => 'waiting',
                'session_status' => 'waiting',
                'redirect'       => route('quiz.waiting', ['token' => $token, 'attempt' => $attempt->id]),
                'time_remaining' => $totalAllowedMinutes > 0 ? (int) ($totalAllowedMinutes * 60) : null,
            ]);
        }

        if ($attempt->isCompleted() || $attempt->is_force_submitted || $sessionStatus === 'ended' || $quiz->isSessionEnded()) {
            if (!$attempt->isCompleted()) {
                $attempt->update(['is_force_submitted' => true]);
                QuizScoringService::finalize($attempt, $attempt->draft_answers ?? []);
            }
            return response()->json([
                'status'       => 'ended',
                'is_ended'     => true,
                'redirect'     => route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]),
                'message'      => 'Sesi ujian telah diakhiri oleh pengawas lab.',
            ]);
        }

        // Calculate remaining time
        $totalAllowedMinutes = $quiz->time_limit_minutes + ($attempt->extra_time_minutes ?? 0);
        $timeRemaining = null;
        $isPaused = $quiz->isSessionPaused() || $sessionStatus === 'paused';

        if ($totalAllowedMinutes > 0) {
            $startedTs = $attempt->started_at?->timestamp ?? now()->timestamp;
            if ($isPaused) {
                // While paused, time elapsed is frozen strictly at the exact second the pause started!
                $pausedTs = $quiz->paused_at?->timestamp ?? now()->timestamp;
                $elapsedSeconds = max(0, (int) ($pausedTs - $startedTs));
            } else {
                $elapsedSeconds = max(0, (int) (now()->timestamp - $startedTs));
            }
            $totalSeconds = (int) ($totalAllowedMinutes * 60);
            $timeRemaining = (int) max(0, $totalSeconds - $elapsedSeconds);
            if ($timeRemaining <= 0 && !$isPaused) {
                if (!$attempt->isCompleted()) {
                    QuizScoringService::finalize($attempt, $attempt->draft_answers ?? []);
                }
                return response()->json([
                    'status'       => 'ended',
                    'is_ended'     => true,
                    'redirect'     => route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]),
                    'message'      => 'Waktu pengerjaan kuis telah habis.',
                ]);
            }
        }

        // Cached active announcements for instant broadcast with minimal DB queries
        $announcements = cache()->remember("quiz_{$quiz->id}_announcements", 2, function () use ($quiz) {
            return $quiz->announcements()
                ->where('is_active', true)
                ->latest()
                ->take(10)
                ->get()
                ->map(fn($a) => [
                    'id'               => $a->id,
                    'message'          => $a->message,
                    'type'             => $a->type,
                    'time'             => $a->created_at->format('H:i'),
                    'created_at_human' => $a->created_at->diffForHumans(),
                ])
                ->all();
        });

        $latestAnnouncement = !empty($announcements) ? $announcements[0] : null;

        return response()->json([
            'status'              => $isPaused ? 'paused' : 'active',
            'is_ended'            => false,
            'is_paused'           => $isPaused,
            'is_locked'           => (bool) $attempt->is_locked,
            'tab_switch_count'    => (int) $attempt->tab_switch_count,
            'time_remaining'      => $timeRemaining,
            'extra_time_minutes'  => (int) ($attempt->extra_time_minutes ?? 0),
            'announcements'       => $announcements,
            'latest_announcement' => $latestAnnouncement,
            'message'             => $isPaused ? 'Ujian sedang dijeda oleh pengawas lab.' : null,
        ]);
    }

    public function play(string $token, QuizAttempt $attempt)
    {
        $quiz = $this->findQuizByIdentifier($token);
        $this->validateAttemptAccess($quiz, $attempt);

        if ($attempt->isCompleted()) {
            return redirect()->route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]);
        }

        // If quiz is still in waiting room, redirect back to waiting room!
        if ($quiz->isSessionWaiting()) {
            return redirect()->route('quiz.waiting', ['token' => $token, 'attempt' => $attempt->id]);
        }

        // If quiz session was ended by instructor, finalize and redirect to results
        if ($quiz->isSessionEnded()) {
            if (!$attempt->isCompleted()) {
                $attempt->update(['is_force_submitted' => true]);
                QuizScoringService::finalize($attempt, $attempt->draft_answers ?? []);
            }
            return redirect()->route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]);
        }

        // Pastikan started_at terisi jika attempt baru berpindah dari waiting room ke play
        if (!$attempt->started_at) {
            $attempt->update(['started_at' => now()]);
        }

        // Calculate time limit including any instructor extra time
        $totalAllowedMinutes = $quiz->time_limit_minutes + ($attempt->extra_time_minutes ?? 0);
        $timeRemaining = null;
        $isPaused = $quiz->isSessionPaused();
        if ($totalAllowedMinutes > 0) {
            $startedTs = $attempt->started_at?->timestamp ?? now()->timestamp;
            $refTs = ($isPaused && $quiz->paused_at) ? $quiz->paused_at->timestamp : now()->timestamp;
            $elapsedSeconds = max(0, (int) ($refTs - $startedTs));
            $totalSeconds = (int) ($totalAllowedMinutes * 60);
            $timeRemaining = (int) max(0, $totalSeconds - $elapsedSeconds);

            if ($timeRemaining <= 0 && !$isPaused) {
                // Finalize preserving draft answers
                QuizScoringService::finalize($attempt, $attempt->draft_answers ?? []);
                return redirect()->route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]);
            }
        }

        $attempt->update(['last_heartbeat_at' => now()]);

        // Load questions & options deterministically per attempt so F5 refresh never reshuffles them
        $questions = $quiz->questions()
            ->with(['options' => fn ($q) => $q->orderBy('order_num')->orderBy('id')])
            ->orderBy('order_num')
            ->orderBy('id')
            ->get();

        if ($quiz->shuffle_questions) {
            $questions = $this->deterministicShuffle($questions, crc32("quiz-{$quiz->id}-att-{$attempt->id}"));
        }

        if ($quiz->shuffle_options) {
            $questions->each(function ($q) use ($quiz, $attempt) {
                $shuffledOpts = $this->deterministicShuffle(
                    $q->options,
                    crc32("quiz-{$quiz->id}-att-{$attempt->id}-q-{$q->id}")
                );
                $q->setRelation('options', $shuffledOpts);
            });
        }

        // Prepare sanitized payload for client-side (NEVER expose is_correct in HTML/JSON!)
        $clientQuestions = $questions->map(function ($q, $index) {
            $isFillBlank = $q->question_type === 'fill_blank';
            $sanitizedQuestionText = $isFillBlank
                ? preg_replace('/(?<!\\\\)\[[^\]]+\]/', '[___]', $q->question_text)
                : $q->question_text;
            if ($isFillBlank) {
                $sanitizedQuestionText = str_replace(['\\[', '\\]'], ['[', ']'], $sanitizedQuestionText);
            }

            return [
                'id'            => $q->id,
                'number'        => $index + 1,
                'question_text' => $sanitizedQuestionText,
                'image_url'     => $q->image_url,
                'question_type' => $isFillBlank ? 'fill_blank' : ($q->isMultiSelect() ? 'multi_select' : $q->question_type),
                'points'        => $q->points,
                'blanks_count'  => $isFillBlank ? $q->options->count() : 0,
                'options'       => $isFillBlank ? [] : $q->options->map(function ($opt) {
                    return [
                        'id'        => $opt->id,
                        'text'      => $opt->option_text,
                        'image_url' => $opt->image_url,
                    ];
                })->values(),
            ];
        })->values();

        // Calculate any active penalty cooldown (to prevent bypass via browser refresh/F5)
        $penaltyRemainingSeconds = 0;
        if (!$quiz->allow_open_book && $attempt->penalty_end_time && now()->lessThan($attempt->penalty_end_time)) {
            $penaltyRemainingSeconds = abs((int) now()->diffInSeconds($attempt->penalty_end_time));
        }

        $savedAnswers = $attempt->draft_answers ?? [];

        $initialAnnouncements = $quiz->announcements()
            ->where('is_active', true)
            ->latest()
            ->take(10)
            ->get()
            ->map(fn($a) => [
                'id'               => $a->id,
                'message'          => $a->message,
                'type'             => $a->type,
                'time'             => $a->created_at->format('H:i'),
                'created_at_human' => $a->created_at->diffForHumans(),
            ])
            ->all();

        return view('quiz.play', compact(
            'quiz',
            'attempt',
            'clientQuestions',
            'timeRemaining',
            'penaltyRemainingSeconds',
            'savedAnswers',
            'initialAnnouncements'
        ));
    }

    public function recordTabSwitch(Request $request, string $token, QuizAttempt $attempt)
    {
        $quiz = $this->findQuizByIdentifier($token);
        $this->validateAttemptAccess($quiz, $attempt);

        if ($attempt->isCompleted()) {
            return response()->json(['success' => false]);
        }

        // If exam is paused by instructor, do not penalize students
        if ($quiz->isSessionPaused()) {
            return response()->json([
                'success'         => true,
                'is_paused'       => true,
                'penalty_seconds' => 0,
                'is_locked'       => false,
                'message'         => 'Ujian sedang dijeda oleh pengawas lab.',
            ]);
        }

        // If open book mode is allowed by instructor, no punishment is applied!
        if ($quiz->allow_open_book) {
            return response()->json([
                'success'         => true,
                'allow_open_book' => true,
                'penalty_seconds' => 0,
                'is_locked'       => false,
                'message'         => 'Mode modul aktif: Anda bebas membuka modul praktikum.',
            ]);
        }

        $rawReason = (string) $request->input('reason', 'tab_switch');
        $allowedReasons = ['tab_switch', 'fullscreen_exit', 'penalty_evasion', 'alt_tab_switch', 'rapid_window_switch', 'window_blur', 'visibility_hidden'];
        $reason = in_array($rawReason, $allowedReasons, true) ? $rawReason : 'tab_switch';

        $result = DB::transaction(function () use ($attempt, $reason) {
            /** @var QuizAttempt $lockedAttempt */
            $lockedAttempt = QuizAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $count = (int) $lockedAttempt->tab_switch_count + 1;
            $lockedAttempt->tab_switch_count = $count;

            $strike = min(3, $count);
            $penaltySeconds = 0;
            $isLocked = false;
            $message = '';

            $logs = $lockedAttempt->violations_log ?? [];
            $logs[] = [
                'type'      => $reason,
                'count'     => $count,
                'timestamp' => now()->toIso8601String(),
            ];

            $reasonLabel = match ($reason) {
                'fullscreen_exit'     => 'keluar dari layar penuh (kiosk)',
                'penalty_evasion'     => 'mencoba meninggalkan layar saat masa sanksi beku',
                'alt_tab_switch'      => 'jalan pintas berpindah aplikasi (Alt+Tab)',
                'rapid_window_switch' => 'berpindah-pindah jendela secara cepat',
                default               => 'perpindahan tab/aplikasi',
            };

            if ($count === 1) {
                // Peringatan pertama tanpa pembekuan layar (0 detik)
                $penaltySeconds = 0;
                $lockedAttempt->penalty_end_time = null;
                $message = "Terdeteksi {$reasonLabel}. Ini adalah kesempatan pertama Anda. Jika Anda berpindah sekali lagi, layar kuis akan DIBEKUKAN!";
            } elseif ($count === 2) {
                // Sanksi 2/3: Layar kuis dibekukan selama 1 menit (60 detik)
                $penaltySeconds = 60;
                $lockedAttempt->penalty_end_time = now()->addSeconds(60);
                $message = "Peringatan 2/3: Pelanggaran kedua ({$reasonLabel})! Layar kuis dibekukan selama 1 menit. Pelanggaran berikutnya akan mengunci kuis total.";
            } else {
                // Sanksi 3/3: Kunci total sampai admin membuka dengan password
                $isLocked = true;
                $lockedAttempt->is_locked = true;
                $lockedAttempt->lock_reason = "Terdeteksi 3x pelanggaran CBT ({$reasonLabel})";
                $lockedAttempt->penalty_end_time = null;
                $message = "Kuis Terkunci Total: Anda telah melanggar aturan pengawas kuis (3x pelanggaran: {$reasonLabel}). Panggil Asisten Lab / Dosen untuk membuka kunci kuis Anda.";
            }

            $lockedAttempt->violations_log = $logs;
            $lockedAttempt->save();

            return [
                'tab_switch_count' => $count,
                'strike'           => $strike,
                'penalty_seconds'  => $penaltySeconds,
                'is_locked'        => $isLocked,
                'message'          => $message,
            ];
        });

        return response()->json(array_merge(['success' => true], $result));
    }

    public function unlockWithPassword(Request $request, string $token, QuizAttempt $attempt)
    {
        $quiz = $this->findQuizByIdentifier($token, ['user']);
        $this->validateAttemptAccess($quiz, $attempt);

        $request->validate([
            'admin_password' => 'required|string',
        ]);

        $passwordInput = $request->admin_password;
        $isValid = false;

        // 1. Check custom quiz unlock password if configured
        if (!empty($quiz->admin_unlock_password) && hash_equals((string) $quiz->admin_unlock_password, (string) $passwordInput)) {
            $isValid = true;
        }

        // 2. Check quiz creator admin account password
        if (!$isValid && $quiz->user && Hash::check($passwordInput, $quiz->user->password)) {
            $isValid = true;
        }

        // 3. Check any active superadmin account password
        if (!$isValid) {
            $superAdmins = User::where('role', 'superadmin')->where('status', 'active')->get();
            foreach ($superAdmins as $sa) {
                if (Hash::check($passwordInput, $sa->password)) {
                    $isValid = true;
                    break;
                }
            }
        }

        if (!$isValid) {
            return response()->json([
                'success' => false,
                'message' => 'Password admin tidak valid! Pastikan Anda adalah Asisten / Admin Lab.',
            ], 422);
        }

        // Unlock student attempt
        $logs = $attempt->violations_log ?? [];
        $logs[] = [
            'type'      => 'unlocked_by_password_on_screen',
            'timestamp' => now()->toIso8601String(),
        ];

        $attempt->update([
            'is_locked'        => false,
            'lock_reason'      => null,
            'penalty_end_time' => null,
            'tab_switch_count' => min(2, $attempt->tab_switch_count), // Give them a chance on 2 strikes
            'violations_log'   => $logs,
        ]);

        return response()->json([
            'success'          => true,
            'tab_switch_count' => (int) $attempt->fresh()->tab_switch_count,
            'message'          => 'Kunci kuis berhasil dibuka! Mahasiswa dapat melanjutkan ujian.',
        ]);
    }

    public function autosave(Request $request, string $token, QuizAttempt $attempt)
    {
        $quiz = $this->findQuizByIdentifier($token);
        $this->validateAttemptAccess($quiz, $attempt);

        if ($quiz->isSessionPaused()) {
            return response()->json([
                'success'   => false,
                'is_paused' => true,
                'message'   => 'Ujian sedang dijeda oleh pengawas lab.',
            ]);
        }

        if ($attempt->isCompleted() || $attempt->is_force_submitted || $quiz->isSessionEnded()) {
            if (!$attempt->isCompleted()) {
                $attempt->update(['is_force_submitted' => true]);
                QuizScoringService::finalize($attempt, $attempt->draft_answers ?? []);
            }
            return response()->json([
                'success'      => false,
                'is_ended'     => true,
                'is_completed' => true,
                'redirect'     => route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]),
                'message'      => $attempt->is_force_submitted ? 'Ujian telah dikumpulkan oleh pengawas lab.' : 'Sesi kuis telah selesai.',
            ]);
        }

        if ($attempt->is_locked) {
            return response()->json([
                'success'   => false,
                'is_locked' => true,
                'message'   => 'Ujian Anda sedang dikunci sementara oleh pengawas lab.',
            ], 423);
        }

        $answers = $request->input('answers', []);
        if (is_array($answers)) {
            $attempt->draft_answers = $answers;
        }
        $attempt->last_heartbeat_at = now();
        $attempt->save();

        $totalAllowedMinutes = $quiz->time_limit_minutes + ($attempt->extra_time_minutes ?? 0);
        $timeRemaining = null;
        if ($totalAllowedMinutes > 0) {
            $elapsedSeconds = $attempt->started_at ? abs((int) now()->diffInSeconds($attempt->started_at)) : 0;
            $totalSeconds = (int) ($totalAllowedMinutes * 60);
            $timeRemaining = (int) max(0, $totalSeconds - $elapsedSeconds);
        }

        return response()->json([
            'success'            => true,
            'saved_at'           => now()->toIso8601String(),
            'time_remaining'     => $timeRemaining,
            'extra_time_minutes' => (int) ($attempt->extra_time_minutes ?? 0),
            'is_locked'          => (bool) $attempt->is_locked,
            'tab_switch_count'   => (int) $attempt->tab_switch_count,
        ]);
    }

    public function submit(Request $request, string $token, QuizAttempt $attempt)
    {
        $quiz = $this->findQuizByIdentifier($token);
        $this->validateAttemptAccess($quiz, $attempt);

        if ($quiz->isSessionPaused()) {
            $msg = 'Ujian sedang dijeda oleh pengawas lab. Anda tidak dapat mengumpulkan ujian selama masa jeda.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'is_paused' => true, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        return DB::transaction(function () use ($request, $quiz, $attempt, $token) {
            // Pessimistic locking: lock the attempt record so concurrent requests wait and resolve idempotently
            /** @var QuizAttempt $lockedAttempt */
            $lockedAttempt = QuizAttempt::where('id', $attempt->id)->lockForUpdate()->first();

            if (!$lockedAttempt || $lockedAttempt->isCompleted()) {
                $redirectUrl = route('quiz.results', ['token' => $token, 'attempt' => $attempt->id]);
                if ($request->wantsJson()) {
                    return response()->json([
                        'success'  => true,
                        'redirect' => $redirectUrl,
                    ]);
                }
                return redirect()->to($redirectUrl);
            }

            if ($lockedAttempt->is_locked) {
                $msg = 'Ujian Anda sedang dikunci sementara oleh pengawas lab. Hubungi pengawas untuk membuka kunci.';
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'is_locked' => true, 'message' => $msg], 423);
                }
                return back()->with('error', $msg);
            }

            $userAnswers = $request->input('answers', $lockedAttempt->draft_answers ?? []);

            // Server-side strict time enforcement (with 90-second network latency tolerance)
            $totalAllowedMinutes = $quiz->time_limit_minutes + ($lockedAttempt->extra_time_minutes ?? 0);
            if ($totalAllowedMinutes > 0) {
                $elapsedSeconds = $lockedAttempt->started_at ? abs((int) now()->diffInSeconds($lockedAttempt->started_at)) : 0;
                $maxAllowedSeconds = ($totalAllowedMinutes * 60) + 90;
                if ($elapsedSeconds > $maxAllowedSeconds) {
                    // If submitted well past the time limit, fall back to what was autosaved in drafts prior to expiration
                    $userAnswers = $lockedAttempt->draft_answers ?? [];
                }
            }

            QuizScoringService::finalize($lockedAttempt, is_array($userAnswers) ? $userAnswers : []);

            $redirectUrl = route('quiz.results', ['token' => $token, 'attempt' => $lockedAttempt->id]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success'  => true,
                    'redirect' => $redirectUrl,
                ]);
            }

            return redirect()->to($redirectUrl);
        });
    }

    public function results(string $token, QuizAttempt $attempt)
    {
        $quiz = $this->findQuizByIdentifier($token, ['soal']);
        $this->validateAttemptAccess($quiz, $attempt);

        if (!$attempt->isCompleted()) {
            return redirect()->route('quiz.play', ['token' => $token, 'attempt' => $attempt->id]);
        }

        // Hitung peringkat & leaderboard berdasarkan sesi attempt agar antar gelombang tidak saling bertabrakan
        $hasSessionColumn = \Illuminate\Support\Facades\Schema::hasColumn('quiz_attempts', 'session_number');
        $attemptSession = $hasSessionColumn ? max(1, (int) ($attempt->session_number ?? 1)) : 1;

        $sessionCompletedQuery = QuizAttempt::where('quiz_id', $quiz->id)
            ->whereNotNull('completed_at')
            ->when($hasSessionColumn, fn ($q) => $q->where('session_number', $attemptSession));

        $betterCount = (clone $sessionCompletedQuery)
            ->where(function ($q) use ($attempt) {
                $q->where('score', '>', $attempt->score)
                  ->orWhere(function ($sub) use ($attempt) {
                      $sub->where('score', '=', $attempt->score)
                          ->where('duration_seconds', '<', $attempt->duration_seconds);
                  });
            })
            ->count();

        $rank = $betterCount + 1;
        $totalParticipants = (clone $sessionCompletedQuery)->count();

        // Top 10 Leaderboard (khusus sesi peserta ini)
        $leaderboard = null;
        if ($quiz->show_leaderboard) {
            $leaderboard = (clone $sessionCompletedQuery)
                ->orderByDesc('score')
                ->orderBy('duration_seconds')
                ->limit(10)
                ->get();
        }

        // Review Answers
        $reviewAnswers = null;
        if ($quiz->show_review) {
            $reviewAnswers = $attempt->answers()
                ->with(['question.options', 'selectedOption'])
                ->get()
                ->filter(fn ($ans) => $ans->question !== null)
                ->values();
        }

        return view('quiz.results', compact(
            'quiz',
            'attempt',
            'rank',
            'totalParticipants',
            'leaderboard',
            'reviewAnswers'
        ));
    }

    private function validateAttemptAccess(Quiz $quiz, QuizAttempt $attempt): void
    {
        if ($attempt->quiz_id !== $quiz->id) {
            abort(404);
        }

        // Admins and SuperAdmins can view/manage
        if (auth()->check() && (auth()->user()->isSuperAdmin() || $quiz->user_id === auth()->id())) {
            return;
        }

        // Student session check: ensure attempt belongs to this browser session
        $sessionAttemptId = session('quiz_attempt_' . $quiz->id);

        if ($sessionAttemptId && (int)$sessionAttemptId !== (int)$attempt->id) {
            abort(403, 'Akses sesi kuis tidak sah. Anda tidak diizinkan mengakses sesi pengerjaan mahasiswa lain.');
        }

        if (!$sessionAttemptId && !app()->runningUnitTests()) {
            abort(403, 'Sesi pengerjaan kuis tidak ditemukan. Silakan mulai kuis melalui halaman resmi.');
        }
    }

    private function getSessionWaitingCount(Quiz $quiz): int
    {
        $hasSessionColumn = \Illuminate\Support\Facades\Schema::hasColumn('quiz_attempts', 'session_number')
            && \Illuminate\Support\Facades\Schema::hasColumn('quizzes', 'current_session');
        $currentSession = $hasSessionColumn ? max(1, (int) ($quiz->current_session ?? 1)) : 1;

        return cache()->remember("quiz_{$quiz->id}_s{$currentSession}_waiting_count", 3, function () use ($quiz, $hasSessionColumn, $currentSession) {
            return $quiz->attempts()
                ->whereNull('completed_at')
                ->when($hasSessionColumn, fn ($q) => $q->where('session_number', $currentSession))
                ->count();
        });
    }

    /**
     * Pengacakan deterministik berbasis seed per attempt agar urutan soal/opsi unik per peserta tetapi tetap stabil saat refresh.
     */
    private function deterministicShuffle(\Illuminate\Support\Collection $items, int $seed): \Illuminate\Support\Collection
    {
        $arr = $items->values()->all();
        $count = count($arr);
        if ($count <= 1) {
            return collect($arr);
        }

        $state = $seed & 0x7fffffff;
        for ($i = $count - 1; $i > 0; $i--) {
            $state = ($state * 1103515245 + 12345) & 0x7fffffff;
            $j = $state % ($i + 1);
            [$arr[$i], $arr[$j]] = [$arr[$j], $arr[$i]];
        }

        return collect($arr);
    }

    private function finalizeAttempt(QuizAttempt $attempt, array $userAnswers): void
    {
        QuizScoringService::finalize($attempt, $userAnswers);
    }
}

