<?php

namespace App\Services;

use App\Models\Themes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

class ThemeOptionService
{
    public const JENIS_DIKENAL = ['input-text', 'input-number', 'input-email', 'color-picker', 'select', 'unggah'];

    private const FOLDER_UNGGAH = 'theme/options';

    private const MAKS_UNGGAH_KB = 2048;

    /** @var array<string, Collection<int, array<string, mixed>>> Definisi per path config.json, di-memoize per instance. */
    private array $definisiCache = [];

    /** @var array<string, mixed>|null Nilai tema aktif, di-memoize per instance. */
    private ?array $nilaiTemaAktif = null;

    public function __construct(private FileUploadService $fileUploadService) {}

    /**
     * Membaca definisi opsi dari config.json di folder tema.
     * Tema tanpa config.json menghasilkan koleksi kosong. JSON rusak melempar RuntimeException.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function definitions(Themes $themes): Collection
    {
        $path = $this->configPath($themes);

        if (array_key_exists($path, $this->definisiCache)) {
            return $this->definisiCache[$path];
        }

        if (! File::exists($path)) {
            return $this->definisiCache[$path] = collect();
        }

        $data = json_decode(File::get($path), true);

        if (! is_array($data)) {
            throw new RuntimeException('config.json tidak valid: ' . json_last_error_msg());
        }

        $kunciTerpakai = [];

        return $this->definisiCache[$path] = collect($data)
            ->filter(function ($opsi) use (&$kunciTerpakai, $themes) {
                if (! is_array($opsi) || ! isset($opsi['key'], $opsi['type'])) {
                    Log::warning('Opsi tema dilewati: key atau type tidak ada', ['tema' => $themes->slug]);

                    return false;
                }

                if (! is_string($opsi['key']) || ! preg_match('/^[a-z0-9_]+$/', $opsi['key'])) {
                    Log::warning('Opsi tema dilewati: key tidak sesuai format', ['tema' => $themes->slug]);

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
     * Menyimpan nilai untuk opsi yang dideklarasikan tema.
     * Opsi readonly dan kunci tidak dikenal diabaikan. Checkbox $hapus hanya berlaku untuk opsi unggah,
     * dan tidak berlaku jika pada submit yang sama ada berkas baru untuk opsi itu.
     *
     * @param  array<string, mixed>  $nilai
     * @param  array<string, mixed>  $hapus
     */
    public function save(Themes $themes, array $nilai, array $hapus = []): void
    {
        $tersimpan = $themes->options ?? [];

        $this->definitions($themes)
            ->filter(fn (array $definisi) => ! ($definisi['readonly'] ?? false))
            ->each(function (array $definisi) use (&$tersimpan, $nilai, $hapus) {
                $kunci = $definisi['key'];

                if (($definisi['type'] ?? null) === 'unggah') {
                    $hapusDiminta = ($hapus[$kunci] ?? null) === '1';

                    // Kunci tidak dikirim sama sekali: biarkan. Kunci dikirim kosong (middleware
                    // mengubah '' menjadi null) berarti kosongkan.
                    if (! array_key_exists($kunci, $nilai) && ! $hapusDiminta) {
                        return;
                    }

                    $masukan = $nilai[$kunci] ?? null;
                    if (! $masukan instanceof UploadedFile && $hapusDiminta) {
                        $masukan = '';
                    }

                    $tersimpan[$kunci] = $this->simpanUnggahan($tersimpan[$kunci] ?? null, $masukan ?? '');

                    return;
                }

                if (array_key_exists($kunci, $nilai)) {
                    $tersimpan[$kunci] = $nilai[$kunci];
                }
            });

        $themes->options = $tersimpan;
        $themes->save();
    }

    /**
     * Rules validasi untuk tema yang dibaca dari config.json-nya.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(Themes $themes): array
    {
        return $this->rulesFromDefinitions($this->definitions($themes));
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $definisi
     *
     * @return array<string, array<int, mixed>>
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
     * Galat pada config.json tidak boleh menghentikan situs: dicatat, lalu dianggap tanpa nilai.
     *
     * @return array<string, mixed>
     */
    public function nilaiTemaAktif(): array
    {
        if ($this->nilaiTemaAktif !== null) {
            return $this->nilaiTemaAktif;
        }

        if (! sudahInstal()) {
            return $this->nilaiTemaAktif = [];
        }

        try {
            $tema = Themes::where('active', 1)->first();

            return $this->nilaiTemaAktif = $tema ? $this->values($tema) : [];
        } catch (RuntimeException $e) {
            Log::warning('Nilai tema aktif tidak bisa dibaca: ' . $e->getMessage());

            return $this->nilaiTemaAktif = [];
        }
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
     * @return array<int, mixed>|null
     */
    private function rulesUntukJenis(array $opsi): ?array
    {
        return match ($opsi['type'] ?? null) {
            'input-text' => ['nullable', 'string', 'max:255'],
            'input-number' => $this->rulesAngka($opsi),
            'input-email' => ['nullable', 'email'],
            'color-picker' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'select' => ['nullable', Rule::in(array_keys($opsi['options'] ?? []))],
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
