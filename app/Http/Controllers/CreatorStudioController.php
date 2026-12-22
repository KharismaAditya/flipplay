<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CreatorStudioController extends Controller
{
    // GET /api/creator-studio/media
    public function index(Request $request)
    {
        $media = Media::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return MediaResource::collection($media);
    }

    // POST /api/creator-studio/media
    public function store(StoreMediaRequest $request)
    {
        $data = collect($request->validated())->except('thumbnail')->all();
        $data['user_id'] = $request->user()->id;

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $this->storeThumbnail($request->file('thumbnail'));
        }

        $media = Media::create($data);

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }

    // GET /api/creator-studio/media/{media}
    public function show(Request $request, Media $media)
    {
        $this->ensureOwner($request, $media);

        return new MediaResource($media);
    }

    // PATCH/PUT /api/creator-studio/media/{media}
    public function update(StoreMediaRequest $request, Media $media)
    {
        $this->ensureOwner($request, $media);

        $data = collect($request->validated())->except('thumbnail')->all();
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $this->storeThumbnail($request->file('thumbnail'), $media->thumbnail_path);
        }

        $media->update($data);

        return new MediaResource($media);
    }

    // DELETE /api/creator-studio/media/{media}
    public function destroy(Request $request, Media $media)
    {
        $this->ensureOwner($request, $media);

        if ($media->thumbnail_path) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json(['message' => 'Konten berhasil dihapus dari Creator Studio']);
    }

    // POST /api/creator-studio/media/{media}/thumbnail
    public function uploadThumbnail(Request $request, Media $media)
    {
        $this->ensureOwner($request, $media);

        $request->validate([
            'thumbnail' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'thumbnail.required' => 'File thumbnail harus diunggah',
            'thumbnail.image' => 'File harus berupa gambar',
            'thumbnail.mimes' => 'Format gambar harus jpg, jpeg, png, atau webp',
            'thumbnail.max' => 'Ukuran gambar maksimal 2MB',
        ]);

        $media->update([
            'thumbnail_path' => $this->storeThumbnail($request->file('thumbnail'), $media->thumbnail_path),
        ]);

        return response()->json([
            'message' => 'Thumbnail berhasil diunggah',
            'data' => new MediaResource($media),
        ]);
    }

    private function ensureOwner(Request $request, Media $media): void
    {
        if ($media->user_id !== $request->user()->id) {
            abort(403, 'Forbidden: Anda bukan pemilik konten ini');
        }
    }

    private function storeThumbnail(UploadedFile $file, ?string $oldPath = null): string
    {
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $file->store('thumbnails', 'public');
    }
}
