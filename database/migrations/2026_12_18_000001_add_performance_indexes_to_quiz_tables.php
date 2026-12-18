<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('quiz_attempts')) {
            Schema::table('quiz_attempts', function (Blueprint $table) {
                $table->index('nim', 'quiz_attempts_nim_idx');
                $table->index(['quiz_id', 'kelas'], 'quiz_attempts_quiz_kelas_idx');
                $table->index('completed_at', 'quiz_attempts_completed_at_idx');
            });
        }

        if (Schema::hasTable('quiz_questions')) {
            Schema::table('quiz_questions', function (Blueprint $table) {
                $table->index(['quiz_id', 'order_num'], 'quiz_questions_quiz_order_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('quiz_attempts')) {
            Schema::table('quiz_attempts', function (Blueprint $table) {
                $table->dropIndex('quiz_attempts_nim_idx');
                $table->dropIndex('quiz_attempts_quiz_kelas_idx');
                $table->dropIndex('quiz_attempts_completed_at_idx');
            });
        }

        if (Schema::hasTable('quiz_questions')) {
            Schema::table('quiz_questions', function (Blueprint $table) {
                $table->dropIndex('quiz_questions_quiz_order_idx');
            });
        }
    }
};
