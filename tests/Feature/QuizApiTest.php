<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_quiz_routes_require_valid_bearer_token_and_allowed_roles(): void
    {
        $media = Media::factory(4)->create();
        $owner = User::factory()->create(['role' => 'user']);
        $question = QuizQuestion::create([
            'user_id' => $owner->id,
            'media_id' => $media->first()->id,
        ]);

        // Unauthenticated
        $this->postJson('/api/quiz/questions')->assertStatus(401);
        $this->postJson("/api/quiz/questions/{$question->id}/answer", ['media_id' => $media->first()->id])->assertStatus(401);
        $this->getJson('/api/quiz/score')->assertStatus(401);

        // Invalid token
        $this->getJson('/api/quiz/score', ['Authorization' => 'Bearer invalid.token.here'])->assertStatus(401);

        // Disallowed role
        $admin = User::factory()->create(['role' => 'admin']);
        $adminToken = $this->loginToken($admin);
        $this->postJson('/api/quiz/questions', [], ['Authorization' => "Bearer {$adminToken}"])->assertStatus(403);
        $this->getJson('/api/quiz/score', ['Authorization' => "Bearer {$adminToken}"])->assertStatus(403);

        // Both member ('user') and creator ('creator') allowed
        $memberToken = $this->loginToken($owner);
        $creator = User::factory()->create(['role' => 'creator']);
        $creatorToken = $this->loginToken($creator);

        $this->postJson('/api/quiz/questions', [], ['Authorization' => "Bearer {$memberToken}"])->assertCreated();
        $this->getJson('/api/quiz/score', ['Authorization' => "Bearer {$memberToken}"])->assertOk();

        $this->postJson('/api/quiz/questions', [], ['Authorization' => "Bearer {$creatorToken}"])->assertCreated();
        $this->getJson('/api/quiz/score', ['Authorization' => "Bearer {$creatorToken}"])->assertOk();

        // Frontend page route is served
        $this->get('/quiz')->assertOk();
    }

    public function test_create_question_hides_correct_answer_and_allows_multiple_unanswered(): void
    {
        Media::factory(5)->create();
        $user = User::factory()->create(['role' => 'user']);
        $token = $this->loginToken($user);

        $res1 = $this->postJson('/api/quiz/questions', [], ['Authorization' => "Bearer {$token}"])
            ->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'question_id',
                    'synopsis',
                    'options' => [['id', 'title']],
                ],
            ])
            ->assertJsonCount(4, 'data.options')
            ->assertJsonMissingPath('data.media_id')
            ->assertJsonMissingPath('data.correct_media_id')
            ->assertJsonMissingPath('data.correct_title')
            ->assertJsonMissingPath('data.thumbnail_url')
            ->assertJsonMissingPath('data.is_correct');

        $options = $res1->json('data.options');
        $this->assertCount(4, array_unique(array_column($options, 'id')));
        $this->assertCount(4, array_unique(array_column($options, 'title')));

        // No option marks itself as correct
        foreach ($options as $option) {
            $this->assertSame(['id', 'title'], array_keys($option));
        }

        // Can fetch a new question even while previous is still unanswered
        $res2 = $this->postJson('/api/quiz/questions', [], ['Authorization' => "Bearer {$token}"])
            ->assertCreated();

        $this->assertNotSame($res1->json('data.question_id'), $res2->json('data.question_id'));
        $this->assertDatabaseCount('quiz_questions', 2);
    }

    public function test_create_question_fails_when_catalog_has_fewer_than_four_media(): void
    {
        Media::factory(3)->create();
        $user = User::factory()->create(['role' => 'user']);
        $token = $this->loginToken($user);

        $this->postJson('/api/quiz/questions', [], ['Authorization' => "Bearer {$token}"])
            ->assertStatus(422);
    }

    public function test_answer_validation_scoring_and_single_attempt_enforced(): void
    {
        $media = Media::factory(6)->create();
        $correctMedia = $media[0];
        $wrongMedia = $media[1];
        $outsideMedia = $media[5];

        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $token = $this->loginToken($user);
        $otherToken = $this->loginToken($otherUser);

        $q1 = QuizQuestion::create(['user_id' => $user->id, 'media_id' => $correctMedia->id]);
        $q2 = QuizQuestion::create(['user_id' => $user->id, 'media_id' => $correctMedia->id]);
        $q3 = QuizQuestion::create(['user_id' => $user->id, 'media_id' => $correctMedia->id]);

        // Non-existent media_id rejected (422)
        $this->postJson("/api/quiz/questions/{$q1->id}/answer", [
            'media_id' => 999999,
        ], ['Authorization' => "Bearer {$token}"])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['media_id']);

        // Other user cannot answer someone else's question (403)
        $this->postJson("/api/quiz/questions/{$q1->id}/answer", [
            'media_id' => $correctMedia->id,
        ], ['Authorization' => "Bearer {$otherToken}"])
            ->assertStatus(403);

        // Correct answer
        $this->postJson("/api/quiz/questions/{$q1->id}/answer", [
            'media_id' => $correctMedia->id,
        ], ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertJsonPath('data.is_correct', true)
            ->assertJsonPath('data.correct_media_id', $correctMedia->id)
            ->assertJsonPath('data.correct_title', $correctMedia->title);

        // Second answer rejected (409)
        $this->postJson("/api/quiz/questions/{$q1->id}/answer", [
            'media_id' => $correctMedia->id,
        ], ['Authorization' => "Bearer {$token}"])
            ->assertStatus(409);

        // Wrong answer from options
        $this->postJson("/api/quiz/questions/{$q2->id}/answer", [
            'media_id' => $wrongMedia->id,
        ], ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertJsonPath('data.is_correct', false)
            ->assertJsonPath('data.correct_title', $correctMedia->title);

        // Valid catalog media_id outside the 4 options counts as wrong
        $this->postJson("/api/quiz/questions/{$q3->id}/answer", [
            'media_id' => $outsideMedia->id,
        ], ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertJsonPath('data.is_correct', false)
            ->assertJsonPath('data.correct_title', $correctMedia->title);

        // Score isolated per user
        $this->getJson('/api/quiz/score', ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertJsonPath('data.score', 1);

        $this->getJson('/api/quiz/score', ['Authorization' => "Bearer {$otherToken}"])
            ->assertOk()
            ->assertJsonPath('data.score', 0);
    }

    private function loginToken(User $user): string
    {
        return $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('access_token');
    }
}
