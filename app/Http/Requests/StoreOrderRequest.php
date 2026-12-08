<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->aktif && ($this->user()->isAdmin() || $this->user()->isStafDistribusi());
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'tanggal_order' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variant_id' => ['required', 'exists:product_variants,id'],
            'items.*.jumlah' => ['required', 'integer', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pilih pelanggan untuk pesanan ini.',
            'items.required' => 'Paling sedikit pilih satu produk dalam pesanan.',
            'items.*.jumlah.gt' => 'Jumlah produk harus lebih dari 0.',
        ];
    }
}
