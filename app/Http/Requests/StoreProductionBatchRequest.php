<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductionBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->aktif && ($this->user()->isAdmin() || $this->user()->isKepalaProduksi());
    }

    public function rules(): array
    {
        return [
            'product_variant_id' => ['required', 'exists:product_variants,id'],
            'tanggal_produksi' => ['required', 'date'],
            'jumlah_dihasilkan' => ['required', 'numeric', 'gt:0'],
            'tanggal_kedaluwarsa' => ['required', 'date', 'after:tanggal_produksi'],
            'status_qc' => ['required', 'in:menunggu,lolos,ditolak'],
            'catatan_qc' => ['nullable', 'string', 'max:255'],
            'materials' => ['required', 'array', 'min:1'],
            'materials.*.raw_material_id' => ['required', 'exists:raw_materials,id'],
            'materials.*.jumlah_dipakai' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_variant_id.required' => 'Pilih varian produk abon yang diproduksi.',
            'jumlah_dihasilkan.gt' => 'Target hasil produksi harus lebih besar dari 0.',
            'tanggal_kedaluwarsa.after' => 'Tanggal kedaluwarsa harus setelah tanggal produksi.',
            'materials.required' => 'Komposisi bahan baku yang dipakai wajib diisi.',
            'materials.*.jumlah_dipakai.gt' => 'Jumlah bahan baku yang digunakan harus lebih dari 0.',
        ];
    }
}
