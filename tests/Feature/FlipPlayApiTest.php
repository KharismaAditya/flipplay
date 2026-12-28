<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_protected_routes_enforced_with_jwt(): void
    {
        $media = Media::factory()->create();

        $this->getJson('/api/media')->assertOk();
        $this->getJson("/api/media/{$media->id}")->assertOk();

        $this->getJson('/api/me')->assertStatus(401);
        $this->getJson('/api/creator-studio/media')->assertStatus(401);
        $this->getJson('/api/me', ['Authorization' => 'Bearer invalid.token.here'])->assertStatus(401);
    }

    public function test_register_login_me_and_logout_revoke_jwt(): void
    {
        $register = $this->postJson('/api/register', [
            'name' => 'Adit',
            'email' => 'adit@flipplay.test',
            'password' => 'password123',
            'role' => 'creator',
        ]);

        $register->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', 'user');

        $token = $register->json('access_token');
        $this->assertCount(3, explode('.', $token));

        $this->getJson('/api/me', ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertJsonPath('data.email', 'adit@flipplay.test');

        $this->postJson('/api/logout', [], ['Authorization' => "Bearer {$token}"])
            ->assertOk();

        // Revoked token must no longer work
        $this->getJson('/api/me', ['Authorization' => "Bearer {$token}"])
            ->assertStatus(401);

        // Wrong password returns 401
        $this->postJson('/api/login', [
            'email' => 'adit@flipplay.test',
            'password' => 'wrongpass',
        ])->assertStatus(401);

        // Valid login returns new working JWT
        $login = $this->postJson('/api/login', [
            'email' => 'adit@flipplay.test',
            'password' => 'password123',
        ])->assertOk();

        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$login->json('access_token')])
            ->assertOk()
            ->assertJsonPath('data.email', 'adit@flipplay.test');
    }

    public function test_role_based_access_and_creator_studio_crud(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $creator = User::factory()->create(['role' => 'creator']);
        $otherCreator = User::factory()->create(['role' => 'creator']);

        $userToken = $this->loginToken($user);
        $creatorToken = $this->loginToken($creator);
        $otherCreatorToken = $this->loginToken($otherCreator);

        // Regular user cannot access Creator Studio
        $this->getJson('/api/creator-studio/media', ['Authorization' => "Bearer {$userToken}"])
            ->assertStatus(403);
        $this->postJson('/api/creator-studio/media', [
            'title' => 'Blocked Film',
            'type' => 'film',
            'genre' => 'action',
        ], ['Authorization' => "Bearer {$userToken}"])->assertStatus(403);

        // Regular user can manage their collection when authenticated
        $publicMedia = Media::factory()->create();
        $this->postJson("/api/users/{$user->id}/collection", [
            'media_id' => $publicMedia->id,
        ], ['Authorization' => "Bearer {$userToken}"])->assertOk();
        $this->getJson("/api/users/{$user->id}/collection", ['Authorization' => "Bearer {$userToken}"])
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Creator can CRUD content in Creator Studio
        $created = $this->postJson('/api/creator-studio/media', [
            'title' => 'Creator Original',
            'type' => 'series',
            'genre' => 'drama',
            'description' => 'Episode 1',
        ], ['Authorization' => "Bearer {$creatorToken}"])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $creator->id);

        $mediaId = $created->json('data.id');

        $this->getJson('/api/creator-studio/media', ['Authorization' => "Bearer {$creatorToken}"])
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson("/api/creator-studio/media/{$mediaId}", [
            'title' => 'Creator Original S2',
        ], ['Authorization' => "Bearer {$creatorToken}"])
            ->assertOk()
            ->assertJsonPath('data.title', 'Creator Original S2');

        // Another creator cannot modify/delete someone else's content
        $this->patchJson("/api/creator-studio/media/{$mediaId}", [
            'title' => 'Hijacked',
        ], ['Authorization' => "Bearer {$otherCreatorToken}"])->assertStatus(403);

        $this->deleteJson("/api/creator-studio/media/{$mediaId}", [], ['Authorization' => "Bearer {$creatorToken}"])
            ->assertOk();

        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
    }

    public function test_thumbnail_upload_validation_and_public_url(): void
    {
        Storage::fake('public');

        $creator = User::factory()->create(['role' => 'creator']);
        $token = $this->loginToken($creator);
        $media = Media::factory()->create(['user_id' => $creator->id]);

        // Reject invalid file type
        $this->postJson("/api/creator-studio/media/{$media->id}/thumbnail", [
            'thumbnail' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        ], ['Authorization' => "Bearer {$token}"])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['thumbnail']);

        // Reject oversized file (>2048 KB)
        $this->postJson("/api/creator-studio/media/{$media->id}/thumbnail", [
            'thumbnail' => UploadedFile::fake()->image('huge.png')->size(3000),
        ], ['Authorization' => "Bearer {$token}"])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['thumbnail']);

        // Accept valid image and return public URL
        $upload = $this->postJson("/api/creator-studio/media/{$media->id}/thumbnail", [
            'thumbnail' => UploadedFile::fake()->image('poster.jpg', 300, 400),
        ], ['Authorization' => "Bearer {$token}"])
            ->assertOk();

        $media->refresh();
        $this->assertNotNull($media->thumbnail_path);
        Storage::disk('public')->assertExists($media->thumbnail_path);
        $this->assertStringContainsString('/storage/thumbnails/', $upload->json('data.thumbnail_url'));
    }

    public function test_cors_headers_returned_for_cross_origin_requests(): void
    {
        $response = $this->getJson('/api/media', [
            'Origin' => 'http://localhost:5173',
        ]);

        $response->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }

    private function loginToken(User $user): string
    {
        return $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('access_token');
    }
}
