<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\QuizQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuizController extends Controller
{
    public function createQuestion(Request $request): JsonResponse
    {
        $correct = Media::query()
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->inRandomOrder()
            ->first();

        if (! $correct) {
            return response()->json([
                'message' => 'Katalog media belum memiliki sinopsis untuk membuat soal kuis.',
            ], 422);
        }

        $distractors = Media::query()
            ->where('id', '!=', $correct->id)
            ->inRandomOrder()
            ->limit(3)
            ->get(['id', 'title']);

        if ($distractors->count() < 3) {
            return response()->json([
                'message' => 'Katalog media minimal memiliki 4 item untuk membuat soal kuis.',
            ], 422);
        }

        $question = QuizQuestion::create([
            'user_id' => $request->user()->id,
            'media_id' => $correct->id,
        ]);

        $options = $distractors
            ->push($correct)
            ->map(fn (Media $m) => ['id' => $m->id, 'title' => $m->title])
            ->shuffle()
            ->values();

        return response()->json([
            'data' => [
                'question_id' => $question->id,
                'synopsis' => $correct->description,
                'options' => $options,
            ],
        ], 201);
    }

    public function answer(Request $request, QuizQuestion $question): JsonResponse
    {
        if ($question->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Forbidden: Anda tidak bisa menjawab soal milik pengguna lain.',
            ], 403);
        }

        $validated = $request->validate([
            'media_id' => ['required', 'integer', 'exists:media,id'],
        ]);

        $answeredMediaId = (int) $validated['media_id'];

        $result = DB::transaction(function () use ($question, $answeredMediaId) {
            $locked = QuizQuestion::query()
                ->whereKey($question->id)
                ->lockForUpdate()
                ->first();

            if ($locked->is_correct !== null) {
                return null;
            }

            $isCorrect = $answeredMediaId === $locked->media_id;
            $locked->update([
                'answered_media_id' => $answeredMediaId,
                'is_correct' => $isCorrect,
            ]);

            return $locked->load('media:id,title');
        });

        if (! $result) {
            return response()->json([
                'message' => 'Soal ini sudah pernah dijawab.',
            ], 409);
        }

        return response()->json([
            'data' => [
                'question_id' => $result->id,
                'is_correct' => $result->is_correct,
                'correct_media_id' => $result->media_id,
                'correct_title' => $result->media->title,
            ],
        ]);
    }

    public function score(Request $request): JsonResponse
    {
        $score = QuizQuestion::query()
            ->where('user_id', $request->user()->id)
            ->where('is_correct', true)
            ->count();

        return response()->json([
            'data' => [
                'score' => $score,
            ],
        ]);
    }
}
