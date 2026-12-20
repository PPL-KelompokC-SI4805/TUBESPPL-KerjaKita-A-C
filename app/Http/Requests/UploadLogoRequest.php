<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadLogoRequest extends FormRequest
{
    public const MIN_DIMENSION = 64;
    public const MAX_DIMENSION = 4000;

    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'penyedia';
    }

    /**
     * Aturan validasi untuk mengunggah logo organisasi (F-09 / PBI-09).
     * Logo wajib gambar JPG/PNG, maksimal 2 MB, dimensi 64x64 s.d. 4000x4000 piksel.
     */
    public function rules(): array
    {
        return [
            'logo' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
                'dimensions:min_width=' . self::MIN_DIMENSION
                    . ',min_height=' . self::MIN_DIMENSION
                    . ',max_width=' . self::MAX_DIMENSION
                    . ',max_height=' . self::MAX_DIMENSION,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.required'   => 'File logo wajib diunggah.',
            'logo.file'       => 'Logo harus berupa file yang valid.',
            'logo.image'      => 'Logo harus berupa gambar.',
            'logo.mimes'      => 'Logo harus berformat JPG, JPEG, atau PNG.',
            'logo.max'        => 'Ukuran file logo maksimal 2 MB.',
            'logo.dimensions' => 'Dimensi logo harus antara 64×64 piksel hingga 4000×4000 piksel.',
        ];
    }
}
