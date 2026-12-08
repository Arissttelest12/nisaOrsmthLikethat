<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->aktif && ($this->user()->isAdmin() || $this->user()->isStafDistribusi());
    }

    public function rules(): array
    {
        return [
            'kurir' => ['required', 'string', 'max:100'],
            'tanggal_kirim' => ['required', 'date'],
            'status_pengiriman' => ['nullable', 'in:dijadwalkan,dikirim,diterima,gagal'],
        ];
    }
}
