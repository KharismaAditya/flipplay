<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'user_id'       => $this->user_id,
            'title'         => $this->title,
            'type'          => $this->type,
            'genre'         => $this->genre,
            'description'   => $this->description,
            'thumbnail_url' => $this->thumbnail_path
                ? Storage::disk('public')->url($this->thumbnail_path)
                : null,
            // hanya muncul kalau relasi sudah di-load (with/load)
            'users'         => UserResource::collection($this->whenLoaded('users')),
        ];
    }
}
