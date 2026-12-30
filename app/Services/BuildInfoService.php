<?php

/*
 * File ini bagian dari:
 *
 * OpenDK
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2017 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 *
 * Dengan ini diberikan izin, secara gratis, kepada siapa pun yang mendapatkan salinan
 * dari perangkat lunak ini dan file dokumentasi terkait ("Aplikasi Ini"), untuk diperlakukan
 * tanpa batasan, termasuk hak untuk menggunakan, menyalin, mengubah dan/atau mendistribusikan,
 * asal tunduk pada syarat berikut:
 *
 * Pemberitahuan hak cipta di atas dan pemberitahuan izin ini harus disertakan dalam
 * setiap salinan atau bagian penting Aplikasi Ini. Barang siapa yang menghapus atau menghilangkan
 * pemberitahuan ini melanggar ketentuan lisensi Aplikasi Ini.
 *
 * PERANGKAT LUNAK INI DISEDIAKAN "SEBAGAIMANA ADANYA", TANPA JAMINAN APA PUN, BAIK TERSURAT MAUPUN
 * TERSIRAT. PENULIS ATAU PEMEGANG HAK CIPTA SAMA SEKALI TIDAK BERTANGGUNG JAWAB ATAS KLAIM, KERUSAKAN ATAU
 * KEWAJIBAN APAPUN ATAS PENGGUNAAN ATAU LAINNYA TERKAIT APLIKASI INI.
 *
 * @package    OpenDK
 * @author     Tim Pengembang OpenDesa
 * @copyright  Hak Cipta 2017 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license    http://www.gnu.org/licenses/gpl.html    GPL V3
 * @link       https://github.com/OpenSID/opendk
 */

namespace App\Services;

use Illuminate\Support\Carbon;
use Throwable;

/**
 * Identitas build yang sedang berjalan: versi, commit, waktu build, dan versi aset.
 *
 * Commit dicari berurutan dari berkas hasil `opendk:build-info`, folder `.git`,
 * lalu `version.json` yang diisi otomatis oleh `git archive` (export-subst) pada zip rilis.
 * Semua sumber dibaca sebagai berkas; tidak ada perintah shell yang dijalankan.
 */
class BuildInfoService
{
    public const BUILD_FILE = 'bootstrap/cache/build-info.json';

    public const ARCHIVE_FILE = 'version.json';

    public const SUMBER_BUILD = 'build';

    public const SUMBER_GIT = 'git';

    public const SUMBER_ARSIP = 'arsip-rilis';

    public const LABEL_SUMBER = [
        self::SUMBER_BUILD => 'Berkas identitas build (php artisan opendk:build-info)',
        self::SUMBER_GIT => 'Repositori git',
        self::SUMBER_ARSIP => 'Arsip rilis (version.json)',
    ];

    public const MANIFEST = [
        'admin' => 'public/build/manifest.json',
        'tema' => 'public/themes/opendk/default/build/manifest.json',
    ];

    protected string $basePath;

    public function __construct(?string $basePath = null)
    {
        $this->basePath = rtrim($basePath ?? base_path(), '/\\');
    }

    /**
     * @return array{version: string, commit: ?string, commit_pendek: ?string, built_at: ?Carbon, source: ?string, assets: array<string, ?array{hash: string, updated_at: Carbon}>}
     */
    public function get(): array
    {
        $identitas = $this->fromBuildFile()
            ?? $this->fromGit()
            ?? $this->fromArchiveFile()
            ?? ['commit' => null, 'built_at' => null, 'source' => null];

        return [
            'version' => (string) config('app.version'),
            'commit' => $identitas['commit'],
            'commit_pendek' => $identitas['commit'] ? substr($identitas['commit'], 0, 7) : null,
            'built_at' => $identitas['built_at'],
            'source' => $identitas['source'],
            'assets' => $this->assets(),
        ];
    }

    public function buildFilePath(): string
    {
        return $this->path(self::BUILD_FILE);
    }

    public static function isValidCommit(?string $commit): bool
    {
        return is_string($commit) && preg_match('/^[0-9a-f]{7,40}$/', $commit) === 1;
    }

    /**
     * Commit HEAD dari folder .git, atau null bila tidak bisa dibaca.
     */
    public function gitCommit(): ?string
    {
        $gitDir = $this->gitDir();

        if ($gitDir === null) {
            return null;
        }

        $head = $this->readFile($gitDir . '/HEAD');

        if ($head === null) {
            return null;
        }

        if (! str_starts_with($head, 'ref:')) {
            // HEAD terlepas (misalnya hasil checkout tag): isinya langsung SHA.
            return $this->normalizeCommit($head, 40);
        }

        $ref = trim(substr($head, 4));

        if (preg_match('#^refs/[A-Za-z0-9._/-]+$#', $ref) !== 1 || str_contains($ref, '..')) {
            return null;
        }

        // Worktree menyimpan ref bersama di folder induk (commondir).
        $dirs = [$gitDir];
        $commonDir = $this->readFile($gitDir . '/commondir');

        if ($commonDir !== null) {
            $dirs[] = $this->resolvePath($commonDir, $gitDir);
        }

        foreach ($dirs as $dir) {
            $sha = $this->readFile($dir . '/' . $ref);

            if ($sha !== null) {
                return $this->normalizeCommit($sha, 40);
            }
        }

        foreach ($dirs as $dir) {
            $packed = $this->readFile($dir . '/packed-refs');

            if ($packed === null) {
                continue;
            }

            foreach (preg_split('/\R/', $packed) as $line) {
                $parts = explode(' ', trim($line), 2);

                if (count($parts) === 2 && $parts[1] === $ref) {
                    return $this->normalizeCommit($parts[0], 40);
                }
            }
        }

        return null;
    }

    protected function fromBuildFile(): ?array
    {
        $data = $this->readJson(self::BUILD_FILE);

        // Berkas dari rilis lain (versi berbeda) diabaikan agar tidak menampilkan identitas basi.
        if ($data === null || ($data['version'] ?? null) !== config('app.version')) {
            return null;
        }

        $commit = $this->normalizeCommit($data['commit'] ?? null);
        $builtAt = $this->parseDate($data['built_at'] ?? null);

        if ($commit === null && $builtAt === null) {
            return null;
        }

        return ['commit' => $commit, 'built_at' => $builtAt, 'source' => self::SUMBER_BUILD];
    }

    protected function fromGit(): ?array
    {
        $commit = $this->gitCommit();

        return $commit === null ? null : ['commit' => $commit, 'built_at' => null, 'source' => self::SUMBER_GIT];
    }

    protected function fromArchiveFile(): ?array
    {
        $data = $this->readJson(self::ARCHIVE_FILE);

        // Di luar arsip rilis, placeholder $Format:...$ belum terisi.
        $commit = $this->normalizeCommit($data['commit'] ?? null);

        if ($commit === null) {
            return null;
        }

        return [
            'commit' => $commit,
            'built_at' => $this->parseDate($data['committed_at'] ?? null),
            'source' => self::SUMBER_ARSIP,
        ];
    }

    /**
     * @return array<string, ?array{hash: string, updated_at: Carbon}>
     */
    protected function assets(): array
    {
        $assets = [];

        foreach (self::MANIFEST as $nama => $relatif) {
            $path = $this->path($relatif);
            $assets[$nama] = is_file($path)
                ? [
                    'hash' => substr((string) md5_file($path), 0, 8),
                    'updated_at' => Carbon::createFromTimestamp(filemtime($path), config('app.timezone')),
                ]
                : null;
        }

        return $assets;
    }

    protected function gitDir(): ?string
    {
        $gitPath = $this->path('.git');

        if (is_dir($gitPath)) {
            return $gitPath;
        }

        // Worktree atau submodule: .git berupa berkas "gitdir: <path>".
        $isi = is_file($gitPath) ? $this->readFile($gitPath) : null;

        if ($isi !== null && str_starts_with($isi, 'gitdir:')) {
            $dir = $this->resolvePath(trim(substr($isi, 7)), $this->basePath);

            return is_dir($dir) ? $dir : null;
        }

        return null;
    }

    protected function normalizeCommit(mixed $commit, int $minLength = 7): ?string
    {
        if (! is_string($commit)) {
            return null;
        }

        $commit = strtolower(trim($commit));

        return self::isValidCommit($commit) && strlen($commit) >= $minLength ? $commit : null;
    }

    protected function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '' || str_contains($value, '$Format')) {
            return null;
        }

        try {
            return Carbon::parse($value)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }

    protected function readJson(string $relatif): ?array
    {
        $isi = $this->readFile($this->path($relatif));

        if ($isi === null) {
            return null;
        }

        $data = json_decode($isi, true);

        return is_array($data) ? $data : null;
    }

    protected function readFile(string $path): ?string
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $isi = @file_get_contents($path);

        return $isi === false ? null : trim($isi);
    }

    protected function resolvePath(string $path, string $relativeTo): string
    {
        $isAbsolute = str_starts_with($path, '/') || preg_match('#^[A-Za-z]:[\\\\/]#', $path) === 1;

        return rtrim($isAbsolute ? $path : $relativeTo . '/' . $path, '/\\');
    }

    protected function path(string $relatif): string
    {
        return $this->basePath . '/' . $relatif;
    }
}
