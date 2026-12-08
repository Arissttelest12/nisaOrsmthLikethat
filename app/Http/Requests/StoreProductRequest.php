<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->aktif && ($this->user()->isAdmin() || $this->user()->isAdminGudang());
    }

    public function rules(): array
    {
        return [
            'nama_produk' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
