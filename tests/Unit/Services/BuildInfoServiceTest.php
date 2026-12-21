<?php

use App\Services\BuildInfoService;
use Illuminate\Support\Facades\File;

/*
|--------------------------------------------------------------------------
| Identitas build (#1883)
|--------------------------------------------------------------------------
|
| Commit dan waktu build dibaca berurutan dari berkas opendk:build-info,
| folder .git, lalu version.json yang diisi git archive (export-subst).
|
*/

const BUILD_INFO_SHA_UJI = '0123456789abcdef0123456789abcdef01234567';
const BUILD_INFO_SHA_LAIN = 'fedcba9876543210fedcba9876543210fedcba98';

beforeEach(function () {
    $this->dir = storage_path('framework/testing/build-info-' . uniqid());
    File::ensureDirectoryExists($this->dir . '/bootstrap/cache');
    config(['app.version' => 'v2612.0.1']);

    $this->tulis = function (string $relatif, string $isi) {
        File::ensureDirectoryExists(dirname($this->dir . '/' . $relatif));
        File::put($this->dir . '/' . $relatif, $isi);
    };
});

afterEach(function () {
    File::deleteDirectory($this->dir);
});

it('membaca berkas build bila versinya sama dengan versi aplikasi', function () {
    ($this->tulis)('bootstrap/cache/build-info.json', json_encode([
        'version' => 'v2612.0.1',
        'commit' => 'ABC1234',
        'built_at' => '2026-12-21T03:00:00+00:00',
    ]));

    $info = (new BuildInfoService($this->dir))->get();

    expect($info['source'])->toBe(BuildInfoService::SUMBER_BUILD)
        ->and($info['commit'])->toBe('abc1234')
        ->and($info['commit_pendek'])->toBe('abc1234')
        ->and($info['built_at']->format('Y-m-d H:i'))->toBe('2026-12-21 10:00')
        ->and($info['version'])->toBe('v2612.0.1');
});

it('mengabaikan berkas build dari versi lain lalu memakai .git', function () {
    ($this->tulis)('bootstrap/cache/build-info.json', json_encode([
        'version' => 'v2611.0.0',
        'commit' => 'abc1234',
        'built_at' => '2026-11-01T00:00:00+00:00',
    ]));
    ($this->tulis)('.git/HEAD', 'ref: refs/heads/rilis-dev' . PHP_EOL);
    ($this->tulis)('.git/refs/heads/rilis-dev', BUILD_INFO_SHA_UJI . PHP_EOL);

    $info = (new BuildInfoService($this->dir))->get();

    expect($info['source'])->toBe(BuildInfoService::SUMBER_GIT)
        ->and($info['commit'])->toBe(BUILD_INFO_SHA_UJI)
        ->and($info['commit_pendek'])->toBe('0123456')
        ->and($info['built_at'])->toBeNull();
});

it('membaca commit dari packed-refs', function () {
    ($this->tulis)('.git/HEAD', 'ref: refs/heads/master');
    ($this->tulis)('.git/packed-refs', "# pack-refs with: peeled fully-peeled sorted\n" . BUILD_INFO_SHA_LAIN . " refs/heads/lain\n" . BUILD_INFO_SHA_UJI . " refs/heads/master\n");

    expect((new BuildInfoService($this->dir))->gitCommit())->toBe(BUILD_INFO_SHA_UJI);
});

it('membaca commit dari HEAD terlepas', function () {
    ($this->tulis)('.git/HEAD', BUILD_INFO_SHA_UJI);

    expect((new BuildInfoService($this->dir))->gitCommit())->toBe(BUILD_INFO_SHA_UJI);
});

it('membaca commit dari worktree yang .git-nya berupa berkas gitdir', function () {
    ($this->tulis)('.git', 'gitdir: repo-utama/.git/worktrees/fitur');
    ($this->tulis)('repo-utama/.git/worktrees/fitur/HEAD', 'ref: refs/heads/fitur');
    ($this->tulis)('repo-utama/.git/worktrees/fitur/commondir', '../..');
    ($this->tulis)('repo-utama/.git/refs/heads/fitur', BUILD_INFO_SHA_UJI);

    expect((new BuildInfoService($this->dir))->gitCommit())->toBe(BUILD_INFO_SHA_UJI);
});

it('menolak ref yang mencoba keluar dari folder .git', function () {
    ($this->tulis)('.git/HEAD', 'ref: refs/../../rahasia');
    ($this->tulis)('rahasia', BUILD_INFO_SHA_UJI);

    expect((new BuildInfoService($this->dir))->gitCommit())->toBeNull();
});

it('mengabaikan version.json yang placeholdernya belum terisi', function () {
    ($this->tulis)('version.json', json_encode(['commit' => '$Format:%h$', 'committed_at' => '$Format:%cI$']));

    $info = (new BuildInfoService($this->dir))->get();

    expect($info['source'])->toBeNull()
        ->and($info['commit'])->toBeNull()
        ->and($info['built_at'])->toBeNull();
});

it('memakai version.json dari arsip rilis bila tidak ada .git', function () {
    ($this->tulis)('version.json', json_encode(['commit' => 'a675bf9', 'committed_at' => '2026-12-20T09:30:00+07:00']));

    $info = (new BuildInfoService($this->dir))->get();

    expect($info['source'])->toBe(BuildInfoService::SUMBER_ARSIP)
        ->and($info['commit'])->toBe('a675bf9')
        ->and($info['built_at']->format('Y-m-d H:i'))->toBe('2026-12-20 09:30');
});

it('mengembalikan null tanpa error bila semua sumber tidak ada atau tidak valid', function () {
    ($this->tulis)('bootstrap/cache/build-info.json', '{bukan json');
    ($this->tulis)('.git/HEAD', 'bukan-sha');

    $info = (new BuildInfoService($this->dir))->get();

    expect($info['source'])->toBeNull()
        ->and($info['commit'])->toBeNull()
        ->and($info['commit_pendek'])->toBeNull()
        ->and($info['built_at'])->toBeNull()
        ->and($info['assets'])->toBe(['admin' => null, 'tema' => null]);
});

it('hash manifest aset berubah ketika isi manifest berubah', function () {
    ($this->tulis)('public/build/manifest.json', '{"a":{"file":"assets/a-1.js"}}');
    $service = new BuildInfoService($this->dir);
    $sebelum = $service->get()['assets']['admin']['hash'];

    ($this->tulis)('public/build/manifest.json', '{"a":{"file":"assets/a-2.js"}}');
    $sesudah = $service->get()['assets']['admin'];

    expect($sebelum)->toHaveLength(8)
        ->and($sesudah['hash'])->not->toBe($sebelum)
        ->and($sesudah['updated_at'])->not->toBeNull();
});

it('memvalidasi format SHA commit', function (?string $commit, bool $valid) {
    expect(BuildInfoService::isValidCommit($commit))->toBe($valid);
})->with([
    'pendek' => ['abc1234', true],
    'penuh' => [BUILD_INFO_SHA_UJI, true],
    'terlalu pendek' => ['abc12', false],
    'bukan heksadesimal' => ['xyz1234', false],
    'injeksi' => ['abc1234; rm -rf /', false],
    'null' => [null, false],
]);
