<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->aktif && ($this->user()->isAdmin() || $this->user()->isAdminGudang());
    }

    public function rules(): array
    {
        $id = $this->route('variant') ? $this->route('variant')->id : null;

        return [
            'product_id' => ['required', 'exists:products,id'],
            'ukuran_kemasan' => ['required', 'string', 'max:20'],
            'sku' => ['required', 'string', 'max:40', 'unique:product_variants,sku,' . $id],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'stok_maksimum' => ['required', 'numeric', 'gte:stok_minimum'],
        ];
    }
}
