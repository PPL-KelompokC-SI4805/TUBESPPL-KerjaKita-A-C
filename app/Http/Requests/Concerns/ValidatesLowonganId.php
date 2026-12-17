<?php

namespace App\Http\Requests\Concerns;

trait ValidatesLowonganId
{
    /**
     * Gabungkan aturan validasi lowongan_id dengan aturan tambahan.
     *
     * @param  array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>  $additionalRules
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    protected function withLowonganIdRules(array $additionalRules = []): array
    {
        return array_merge([
            'lowongan_id' => ['required', 'integer', 'exists:lowongan,id'],
        ], $additionalRules);
    }
}
