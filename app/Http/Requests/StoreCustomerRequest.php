<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->aktif && ($this->user()->isAdmin() || $this->user()->isStafDistribusi());
    }

    public function rules(): array
    {
        return [
            'nama_pelanggan' => ['required', 'string', 'max:150'],
            'tipe_pelanggan' => ['required', 'in:retail_langsung,minimarket,toko_oleh_oleh,distributor'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:50'],
        ];
    }
}
