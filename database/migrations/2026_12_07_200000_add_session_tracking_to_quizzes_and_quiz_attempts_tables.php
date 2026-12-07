<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('quizzes', 'current_session')) {
            Schema::table('quizzes', function (Blueprint $table) {
                $table->unsignedInteger('current_session')->default(1)->after('session_status');
            });
        }

        if (!Schema::hasColumn('quiz_attempts', 'session_number')) {
            Schema::table('quiz_attempts', function (Blueprint $table) {
                $table->unsignedInteger('session_number')->default(1)->after('quiz_id');
                $table->index(['quiz_id', 'session_number'], 'quiz_attempts_quiz_session_idx');
            });
        }

        // Backfill: jika ada kuis yang saat ini berstatus 'waiting' namun sudah memiliki riwayat selesai sebelumnya,
        // pisahkan riwayat selesai ke Sesi 1 dan peserta ruang tunggu yang belum selesai ke Sesi 2.
        $quizzes = DB::table('quizzes')->select('id', 'session_status')->get();
        foreach ($quizzes as $quiz) {
            if (($quiz->session_status ?? 'waiting') === 'waiting') {
                $hasCompleted = DB::table('quiz_attempts')
                    ->where('quiz_id', $quiz->id)
                    ->whereNotNull('completed_at')
                    ->exists();

                if ($hasCompleted) {
                    DB::table('quizzes')
                        ->where('id', $quiz->id)
                        ->update(['current_session' => 2]);

                    DB::table('quiz_attempts')
                        ->where('quiz_id', $quiz->id)
                        ->whereNull('completed_at')
                        ->update(['session_number' => 2]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('quiz_attempts', 'session_number')) {
            Schema::table('quiz_attempts', function (Blueprint $table) {
                $table->dropIndex('quiz_attempts_quiz_session_idx');
                $table->dropColumn('session_number');
            });
        }

        if (Schema::hasColumn('quizzes', 'current_session')) {
            Schema::table('quizzes', function (Blueprint $table) {
                $table->dropColumn('current_session');
            });
        }
    }
};
