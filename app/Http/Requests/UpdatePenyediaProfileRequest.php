<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePenyediaProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'penyedia';
    }

    /**
     * Normalisasi spasi pada seluruh input teks profil organisasi (PBI-08):
     * - Field satu baris: pangkas spasi awal/akhir dan rapikan spasi berlebih di tengah.
     * - Field multi-baris (alamat, deskripsi): pangkas awal/akhir dan rapikan spasi horizontal
     *   per baris tanpa menghilangkan pemisah paragraf.
     * - Field opsional yang hanya berisi spasi diubah menjadi null.
     */
    protected function prepareForValidation(): void
    {
        $singleLineFields = ['nama_organisasi', 'bidang_usaha', 'kontak', 'website', 'kota'];
        $multiLineFields  = ['alamat', 'deskripsi'];
        $normalized       = [];

        foreach ($singleLineFields as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $clean = preg_replace('/\s+/u', ' ', trim($this->input($field)));
                $normalized[$field] = ($field !== 'nama_organisasi' && $clean === '') ? null : $clean;
            }
        }

        foreach ($multiLineFields as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $clean = preg_replace('/[ \t]+/u', ' ', trim($this->input($field)));
                $clean = preg_replace('/\R{3,}/u', "\n\n", $clean);
                $normalized[$field] = $clean === '' ? null : $clean;
            }
        }

        if (!empty($normalized)) {
            $this->merge($normalized);
        }
    }

    /**
     * Aturan validasi untuk memperbarui profil organisasi (F-08 / PBI-08).
     */
    public function rules(): array
    {
        return [
            'nama_organisasi' => ['sometimes', 'required', 'string', 'max:255'],
            'bidang_usaha'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'deskripsi'       => ['sometimes', 'nullable', 'string', 'max:2000'],
            'alamat'          => ['sometimes', 'nullable', 'string', 'max:1000'],
            'kota'            => ['sometimes', 'nullable', 'string', 'max:100'],
            'website'         => ['sometimes', 'nullable', 'url', 'max:255'],
            'kontak'          => ['sometimes', 'nullable', 'string', 'max:100', 'regex:/^[0-9+\-\s()]{8,20}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_organisasi.required' => 'Nama organisasi wajib diisi dan tidak boleh hanya berisi spasi.',
            'nama_organisasi.string'   => 'Nama organisasi harus berupa teks.',
            'nama_organisasi.max'      => 'Nama organisasi maksimal 255 karakter.',
            'bidang_usaha.string'      => 'Bidang usaha harus berupa teks.',
            'bidang_usaha.max'         => 'Bidang usaha maksimal 255 karakter.',
            'deskripsi.string'         => 'Deskripsi harus berupa teks.',
            'deskripsi.max'            => 'Deskripsi maksimal 2000 karakter.',
            'alamat.string'            => 'Alamat harus berupa teks.',
            'alamat.max'               => 'Alamat maksimal 1000 karakter.',
            'kota.string'              => 'Kota harus berupa teks.',
            'kota.max'                 => 'Kota maksimal 100 karakter.',
            'website.url'              => 'Website harus berupa URL yang valid (contoh: https://perusahaan.com).',
            'website.max'              => 'Website maksimal 255 karakter.',
            'kontak.string'            => 'Kontak harus berupa teks.',
            'kontak.max'               => 'Kontak maksimal 100 karakter.',
            'kontak.regex'             => 'Format kontak tidak valid. Gunakan 8–20 karakter angka (contoh: 081234567890 atau +62 812-3456-7890).',
        ];
    }
}
