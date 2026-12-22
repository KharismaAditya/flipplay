<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // GET /api/users/{user}/collection
    public function collection(User $user)
    {
        return MediaResource::collection($user->media);
    }

    // POST /api/users/{user}/collection  body: { "media_id": 1 }
    public function addToCollection(Request $request, User $user)
    {
        $request->validate([
            'media_id' => 'required|integer|exists:media,id',
        ]);

        if ($user->media()->where('media.id', $request->media_id)->exists()) {
            return response()->json(
                ['message' => 'Media sudah ada di koleksi'],
                409
            );
        }

        $user->media()->attach($request->media_id);

        return response()->json(['message' => 'Media berhasil ditambahkan ke koleksi']);
    }

    // DELETE /api/users/{user}/collection/{media}
    public function removeFromCollection(User $user, Media $media)
    {
        if (! $user->media()->where('media.id', $media->id)->exists()) {
            return response()->json(
                ['message' => 'Media tidak ada di koleksi user ini'],
                404
            );
        }

        $user->media()->detach($media->id);

        return response()->json(['message' => 'Media berhasil dihapus dari koleksi']);
    }

    public function show(User $user)
    {
        return new UserResource($user);
    }

    public function index()
    {
        return UserResource::collection(User::paginate(10));
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
        ], [
            'name.required'  => 'Nama harus diisi',
            'email.required' => 'Email harus diisi',
            'email.unique'   => 'Email sudah terdaftar',
            'password.min'   => 'Password minimal 8 karakter',
        ]);

        $user = User::create($data);

        return (new UserResource($user))
            ->response()
            ->setStatusCode(201);
    }
}
