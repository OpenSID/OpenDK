<?php

namespace App\Services;

use App\Models\Themes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ThemeOptionService
{
    public const JENIS_DIKENAL = ['input-text', 'input-number', 'input-email', 'color-picker', 'select', 'unggah'];

    private const FOLDER_UNGGAH = 'theme/options';

    private const MAKS_UNGGAH_KB = 2048;

    /** @var array<string, mixed>|null Nilai tema aktif, di-memoize selama instance hidup (per request). */
    private ?array $nilaiTemaAktif = null;

    public function __construct(private FileUploadService $fileUploadService) {}

    /**
     * Membaca definisi opsi dari config.json di folder tema.
     * Tema tanpa config.json menghasilkan koleksi kosong.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function definitions(Themes $themes): Collection
    {
        $path = $this->configPath($themes);

        if (! File::exists($path)) {
            return collect();
        }

        $data = json_decode(File::get($path), true);

        if (! is_array($data)) {
            throw new RuntimeException('config.json tidak valid: ' . json_last_error_msg());
        }

        $kunciTerpakai = [];

        return collect($data)
            ->filter(function ($opsi) use (&$kunciTerpakai, $themes) {
                if (! is_array($opsi) || ! isset($opsi['key'], $opsi['type'])) {
                    Log::warning('Opsi tema dilewati: key atau type tidak ada', ['tema' => $themes->slug]);

                    return false;
                }

                if (! in_array($opsi['type'], self::JENIS_DIKENAL, true)) {
                    Log::warning('Opsi tema dilewati: type tidak dikenal', ['tema' => $themes->slug, 'key' => $opsi['key'], 'type' => $opsi['type']]);

                    return false;
                }

                if (isset($kunciTerpakai[$opsi['key']])) {
                    Log::warning('Opsi tema dilewati: key ganda', ['tema' => $themes->slug, 'key' => $opsi['key']]);

                    return false;
                }

                $kunciTerpakai[$opsi['key']] = true;

                return true;
            })
            ->values();
    }

    /**
     * Nilai efektif setiap opsi: nilai tersimpan jika ada, jika tidak nilai default dari config.json.
     *
     * @return array<string, mixed>
     */
    public function values(Themes $themes): array
    {
        $tersimpan = $themes->options ?? [];

        return $this->definitions($themes)
            ->mapWithKeys(function (array $definisi) use ($tersimpan) {
                $kunci = $definisi['key'];
                $nilai = $tersimpan[$kunci] ?? null;

                return [$kunci => $nilai ?? ($definisi['value'] ?? null)];
            })
            ->all();
    }

    /**
     * Menyimpan nilai untuk opsi yang dideklarasikan tema. Opsi readonly dan kunci tidak dikenal diabaikan.
     *
     * @param  array<string, mixed>  $nilai
     */
    public function save(Themes $themes, array $nilai): void
    {
        $tersimpan = $themes->options ?? [];

        $this->definitions($themes)
            ->filter(fn (array $definisi) => ! ($definisi['readonly'] ?? false))
            ->each(function (array $definisi) use (&$tersimpan, $nilai) {
                $kunci = $definisi['key'];
                if (! array_key_exists($kunci, $nilai)) {
                    return;
                }

                if (($definisi['type'] ?? null) === 'unggah') {
                    $tersimpan[$kunci] = $this->simpanUnggahan($tersimpan[$kunci] ?? null, $nilai[$kunci]);

                    return;
                }

                $tersimpan[$kunci] = $nilai[$kunci];
            });

        $themes->options = $tersimpan;
        $themes->save();
    }

    /**
     * Rules validasi untuk tema yang dibaca dari config.json-nya.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(Themes $themes): array
    {
        return $this->rulesFromDefinitions($this->definitions($themes));
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $definisi
     *
     * @return array<string, array<int, string>>
     */
    public function rulesFromDefinitions(Collection $definisi): array
    {
        $rules = [];

        foreach ($definisi as $opsi) {
            if ($opsi['readonly'] ?? false) {
                continue;
            }

            $aturan = $this->rulesUntukJenis($opsi);
            if ($aturan !== null) {
                $rules['opsi.' . $opsi['key']] = $aturan;
            }
        }

        return $rules;
    }

    /**
     * Nilai efektif tema aktif untuk helper theme_option(). Di-memoize per instance.
     *
     * @return array<string, mixed>
     */
    public function nilaiTemaAktif(): array
    {
        if ($this->nilaiTemaAktif === null) {
            $tema = Themes::where('active', 1)->first();
            $this->nilaiTemaAktif = $tema ? $this->values($tema) : [];
        }

        return $this->nilaiTemaAktif;
    }

    /**
     * Berkas baru menggantikan yang lama. Nilai kosong mengembalikan opsi ke default (null).
     * Berkas lama dihapus jika diganti atau dikosongkan.
     */
    private function simpanUnggahan(?string $pathLama, mixed $masukan): ?string
    {
        if ($masukan instanceof UploadedFile) {
            $pathBaru = $this->fileUploadService->uploadSecure(
                $masukan,
                self::FOLDER_UNGGAH,
                FileUploadService::getAllowedMimes('image'),
                self::MAKS_UNGGAH_KB
            );
            if ($pathLama) {
                $this->fileUploadService->delete($pathLama);
            }

            return $pathBaru;
        }

        if ($masukan === '' || $masukan === null) {
            if ($pathLama) {
                $this->fileUploadService->delete($pathLama);
            }

            return null;
        }

        return $pathLama;
    }

    /**
     * @param  array<string, mixed>  $opsi
     *
     * @return array<int, string>|null
     */
    private function rulesUntukJenis(array $opsi): ?array
    {
        return match ($opsi['type'] ?? null) {
            'input-text' => ['nullable', 'string', 'max:255'],
            'input-number' => $this->rulesAngka($opsi),
            'input-email' => ['nullable', 'email'],
            'color-picker' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'select' => ['nullable', 'in:' . implode(',', array_keys($opsi['options'] ?? []))],
            'unggah' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:' . self::MAKS_UNGGAH_KB],
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $opsi
     *
     * @return array<int, string>
     */
    private function rulesAngka(array $opsi): array
    {
        $rules = ['nullable', 'numeric'];
        $attributes = $opsi['attributes'] ?? [];

        if (isset($attributes['min'])) {
            $rules[] = 'min:' . $attributes['min'];
        }
        if (isset($attributes['max'])) {
            $rules[] = 'max:' . $attributes['max'];
        }

        return $rules;
    }

    private function configPath(Themes $themes): string
    {
        return rtrim((string) $themes->getFullPathAttribute(), '/') . '/config.json';
    }
}
