<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal_kembali' => 'sometimes|nullable|date',
            'status' => 'sometimes|required|in:Dipinjam,Dikembalikan',
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_kembali.date' => 'Format tanggal kembali tidak valid.',
            'status.in' => 'Status harus Dipinjam atau Dikembalikan.',
        ];
    }
}
