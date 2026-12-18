<?php

namespace App\Services;

use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizQuestion;
use Illuminate\Support\Facades\DB;

class QuizScoringService
{
    /**
     * Evaluate a single question's answer (supports single choice, multi-select partial credit, and fill_blank).
     *
     * @return array{is_correct: bool, points: int, selected_option_id: ?int, selected_option_ids: ?array, text_answer: ?string}
     */
    public static function evaluateQuestionAnswer(QuizQuestion $q, mixed $rawAns): array
    {
        $isCorrect = false;
        $points = 0;
        $selectedOptionId = null;
        $selectedOptionIds = null;
        $textAnswer = null;

        if ($q->question_type === 'fill_blank') {
            $blanksOptions = $q->options->sortBy('order_num')->values();
            $totalBlanks = $blanksOptions->count();
            $userBlanks = [];

            if (is_array($rawAns)) {
                $userBlanks = array_values($rawAns);
            } elseif (is_string($rawAns) && $rawAns !== '') {
                $decoded = json_decode($rawAns, true);
                $userBlanks = is_array($decoded) ? array_values($decoded) : [$rawAns];
            }

            $correctBlanksCount = 0;
            if ($totalBlanks > 0) {
                foreach ($blanksOptions as $bIdx => $bOpt) {
                    $userVal = trim((string) ($userBlanks[$bIdx] ?? ''));
                    $rawKey = $bOpt->option_text ?? '';
                    $possibleKeys = array_filter(array_map('trim', preg_split('/[\|,]/', $rawKey)));
                    if (empty($possibleKeys)) {
                        $possibleKeys = [trim($rawKey)];
                    }

                    $userLower = mb_strtolower($userVal);
                    foreach ($possibleKeys as $pk) {
                        if ($userLower !== '' && $userLower === mb_strtolower($pk)) {
                            $correctBlanksCount++;
                            break;
                        }
                    }
                }

                if ($correctBlanksCount === $totalBlanks) {
                    $isCorrect = true;
                    $points = (int) $q->points;
                } elseif ($correctBlanksCount > 0) {
                    $ratio = $correctBlanksCount / $totalBlanks;
                    $points = (int) round($q->points * $ratio);
                }
            }

            $textAnswer = json_encode($userBlanks);
        } elseif ($q->isMultiSelect()) {
            $correctOptionIds = $q->options->where('is_correct', true)->pluck('id')->values()->all();
            $userAnsIds = [];
            if (is_array($rawAns)) {
                $userAnsIds = array_values(array_map('intval', $rawAns));
            } elseif ($rawAns) {
                $userAnsIds = [(int) $rawAns];
            }

            $selectedOptionIds = $userAnsIds;
            $selectedOptionId = $userAnsIds[0] ?? null;

            if (!empty($userAnsIds)) {
                $correctSelected = array_intersect($userAnsIds, $correctOptionIds);
                $wrongSelected = array_diff($userAnsIds, $correctOptionIds);

                if (count($wrongSelected) === 0 && count($correctSelected) === count($correctOptionIds)) {
                    $isCorrect = true;
                    $points = (int) $q->points;
                } elseif (count($wrongSelected) === 0 && count($correctSelected) > 0) {
                    $ratio = count($correctSelected) / max(1, count($correctOptionIds));
                    $points = (int) round($q->points * $ratio);
                }
            }
        } else {
            $selectedOptionId = $rawAns ? (int) (is_array($rawAns) ? ($rawAns[0] ?? 0) : $rawAns) : null;
            if ($selectedOptionId) {
                $selectedOptionIds = [$selectedOptionId];
                $selectedOption = $q->options->firstWhere('id', (int) $selectedOptionId);
                if ($selectedOption && $selectedOption->is_correct) {
                    $isCorrect = true;
                    $points = (int) $q->points;
                }
            }
        }

        return [
            'is_correct'          => $isCorrect,
            'points'              => $points,
            'selected_option_id'  => $selectedOptionId,
            'selected_option_ids' => $selectedOptionIds,
            'text_answer'         => $textAnswer,
        ];
    }

    /**
     * Finalize and calculate score for a quiz attempt.
     */
    public static function finalize(QuizAttempt $attempt, array $userAnswers = [], bool $isForceSubmitted = false): void
    {
        // Clean userAnswers (remove metadata like __flagged)
        unset($userAnswers['__flagged']);

        DB::transaction(function () use ($attempt, $userAnswers, $isForceSubmitted) {
            $lockedAttempt = QuizAttempt::whereKey($attempt->id)->lockForUpdate()->first();

            // Idempotency guard: prevent duplicate score calculations or answer wipes if called concurrently
            if (!$lockedAttempt || $lockedAttempt->completed_at !== null) {
                return;
            }

            $quiz = $lockedAttempt->quiz;
            if (!$quiz) {
                return;
            }

            $questions = $quiz->questions()->with('options')->get();

            $totalPointsEarned = 0;
            $correctCount = 0;
            $wrongCount = 0;

            // Delete existing answers if any re-calculation
            $lockedAttempt->answers()->delete();

            foreach ($questions as $q) {
                $rawAns = $userAnswers[$q->id] ?? null;
                $eval = self::evaluateQuestionAnswer($q, $rawAns);
                $isCorrect = $eval['is_correct'];
                $points = $eval['points'];
                $selectedOptionId = $eval['selected_option_id'];
                $selectedOptionIds = $eval['selected_option_ids'];
                $textAnswer = $eval['text_answer'];

                if ($isCorrect) {
                    $correctCount++;
                } else {
                    $wrongCount++;
                }

                if ($points > 0) {
                    $totalPointsEarned += $points;
                }

                $validSelectedOptionId = null;
                if ($selectedOptionId && $q->options->contains('id', (int)$selectedOptionId)) {
                    $validSelectedOptionId = (int)$selectedOptionId;
                }

                QuizAttemptAnswer::create([
                    'quiz_attempt_id'     => $lockedAttempt->id,
                    'quiz_question_id'    => $q->id,
                    'selected_option_id'  => $validSelectedOptionId,
                    'selected_option_ids' => $selectedOptionIds,
                    'text_answer'         => $textAnswer,
                    'is_correct'          => $isCorrect,
                    'points_earned'       => $points,
                ]);
            }

            $completedAt = now();
            $durationSeconds = $lockedAttempt->started_at
                ? max(1, abs((int) $completedAt->diffInSeconds($lockedAttempt->started_at)))
                : 1;
            $possiblePoints = $lockedAttempt->total_points_possible > 0 ? $lockedAttempt->total_points_possible : $questions->sum('points');
            $score = $possiblePoints > 0 ? round(($totalPointsEarned / $possiblePoints) * 100, 1) : 0;

            $lockedAttempt->update([
                'completed_at'          => $completedAt,
                'duration_seconds'      => $durationSeconds,
                'total_points_earned'   => $totalPointsEarned,
                'total_points_possible' => $possiblePoints,
                'correct_answers_count' => $correctCount,
                'wrong_answers_count'   => $wrongCount,
                'score'                 => $score,
                'is_force_submitted'    => $isForceSubmitted || (bool) $lockedAttempt->is_force_submitted,
                'is_locked'             => false,
                'penalty_end_time'      => null,
            ]);
        });

        $attempt->refresh();
    }
}
