<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRawMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->aktif && ($this->user()->isAdmin() || $this->user()->isAdminGudang());
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'nama_bahan' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:20'],
            'stok_saat_ini' => $isUpdate ? ['prohibited'] : ['nullable', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'stok_maksimum' => ['required', 'numeric', 'gte:stok_minimum'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_bahan.required' => 'Nama bahan baku wajib diisi.',
            'satuan.required' => 'Satuan bahan baku wajib diisi.',
            'stok_saat_ini.prohibited' => 'Stok bahan baku tidak boleh diubah langsung saat edit. Gunakan fitur Mutasi Masuk/Keluar.',
            'stok_minimum.required' => 'Ambang batas stok minimum wajib ditentukan.',
            'stok_maksimum.gte' => 'Stok maksimum harus lebih besar atau sama dengan stok minimum.',
        ];
    }
}
