<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRawMaterialMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->aktif && ($this->user()->isAdmin() || $this->user()->isAdminGudang());
    }

    public function rules(): array
    {
        return [
            'raw_material_id' => ['required', 'exists:raw_materials,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'jenis_transaksi' => ['required', 'in:masuk,keluar'],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'tanggal' => ['required', 'date'],
            'catatan_qc' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'raw_material_id.required' => 'Pilih bahan baku terlebih dahulu.',
            'jenis_transaksi.required' => 'Tentukan jenis transaksi (masuk atau keluar).',
            'jumlah.gt' => 'Jumlah mutasi harus lebih besar dari 0.',
            'tanggal.required' => 'Tanggal mutasi wajib diisi.',
        ];
    }
}
