<?php

namespace App\Http\Requests;

use App\Models\Lamaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusLamaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'penyedia';
    }

    public function rules(): array
    {
        return [
            'status_lamaran'   => ['required', 'string', Rule::in(Lamaran::STATUS_PENYEDIA)],
            'catatan_penyedia' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        $opsi = implode(', ', Lamaran::STATUS_PENYEDIA);

        return [
            'status_lamaran.required' => 'Status lamaran wajib dipilih.',
            'status_lamaran.string'   => 'Status lamaran harus berupa teks.',
            'status_lamaran.in'       => 'Status lamaran harus salah satu dari: ' . $opsi . '.',
            'catatan_penyedia.string' => 'Catatan feedback harus berupa teks.',
            'catatan_penyedia.max'    => 'Catatan feedback maksimal 2000 karakter.',
        ];
    }
}
