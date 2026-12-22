<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    // Default-nya false, kalau tidak diubah semua request akan ditolak (403)
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->isMethod('PATCH') || $this->isMethod('PUT')) {
            return [
                'title' => [
                    'sometimes', 'string', 'max:255',
                    // abaikan record sendiri saat cek unique
                    Rule::unique('media', 'title')->ignore($this->route('media')),
                ],
                'type'        => 'sometimes|string|max:50',
                'genre'       => 'sometimes|string|max:50',
                'description' => 'sometimes|nullable|string',
                'thumbnail'   => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            ];
        }

        return [
            'title'       => 'required|string|max:255|unique:media,title',
            'type'        => 'required|string|max:50',
            'genre'       => 'required|string|max:50',
            'description' => 'nullable|string',
            'thumbnail'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'   => 'Judul media harus diisi',
            'title.unique'     => 'Judul media sudah terdaftar',
            'type.required'    => 'Tipe media harus diisi',
            'genre.required'   => 'Genre media harus diisi',
            'thumbnail.image'  => 'File harus berupa gambar',
            'thumbnail.mimes'  => 'Format gambar harus jpg, jpeg, png, atau webp',
            'thumbnail.max'    => 'Ukuran gambar maksimal 2MB',
        ];
    }
}
