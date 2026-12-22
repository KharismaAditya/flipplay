<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    // GET /api/media?title=...&type=...&per_page=...
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);

        $media = Media::query()
            ->when($request->query('title'), function ($query, $title) {
                $query->where('title', 'like', "%{$title}%");
            })
            ->when($request->query('type'), function ($query, $type) {
                $query->whereRaw('LOWER(type) = ?', [strtolower($type)]);
            })
            ->latest()
            ->paginate($perPage);

        return MediaResource::collection($media);
    }

    // GET /api/media/{media}
    public function show(Media $media)
    {
        $media->load('users');

        return new MediaResource($media);
    }

    // POST /api/media
    public function store(StoreMediaRequest $request)
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }

    // PATCH /api/media/{media}
    public function update(StoreMediaRequest $request, Media $media)
    {
        $media->update($request->validated());

        return new MediaResource($media);
    }

    // DELETE /api/media/{media}
    public function destroy(Media $media)
    {
        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus']);
    }
}
