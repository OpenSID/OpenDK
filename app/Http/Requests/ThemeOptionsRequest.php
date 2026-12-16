<?php

namespace App\Http\Requests;

use App\Services\ThemeOptionService;
use Illuminate\Foundation\Http\FormRequest;

class ThemeOptionsRequest extends FormRequest
{
    /**
     * Izin dijaga oleh middleware rute (action_permission:access.setting.themes).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Nama field yang tampil di pesan galat memakai judul opsi dari config.json.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        try {
            $definisi = app(ThemeOptionService::class)->definitions($this->route('themes'));
        } catch (\RuntimeException) {
            return [];
        }

        return $definisi
            ->mapWithKeys(fn (array $opsi) => ['opsi.' . $opsi['key'] => $opsi['judul'] ?? $opsi['key']])
            ->all();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $rules = [
            'opsi' => ['nullable', 'array'],
            'hapus' => ['nullable', 'array'],
            'hapus.*' => ['nullable', 'in:1'],
        ];

        try {
            return $rules + app(ThemeOptionService::class)->rules($this->route('themes'));
        } catch (\RuntimeException) {
            // config.json rusak: hanya validasi bentuk input; penyimpanan ditolak oleh controller.
            return $rules;
        }
    }
}
