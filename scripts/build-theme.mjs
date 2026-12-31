#!/usr/bin/env node
/*
 * Build aset Vite untuk satu tema OpenDK.
 *
 * Pemakaian:
 *   npm run build:theme -- <nama-tema>
 *   contoh: npm run build:theme -- default
 *
 * Tema harus punya themes/opendk/<nama-tema>/vite.config.js. Hasil build:
 *   - ditulis ke themes/opendk/<nama-tema>/public/build (dengan manifest.json)
 *   - disalin ke public/themes/opendk/<nama-tema>/build (jalur tempat aset tema dilayani)
 *
 * Folder output dipaksa lewat argumen CLI sehingga konvensi ini hanya ditulis di sini.
 */

import { spawnSync } from 'node:child_process';
import { cpSync, existsSync, mkdirSync, rmSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';

const usage = 'Pemakaian: npm run build:theme -- <nama-tema>  (contoh: npm run build:theme -- default)';
const name = process.argv[2];

if (!name || name.startsWith('-')) {
    console.error(usage);
    process.exit(1);
}

if (!/^[a-z0-9_-]+$/i.test(name)) {
    console.error(`Nama tema "${name}" tidak valid. Gunakan huruf, angka, tanda hubung, atau garis bawah.`);
    process.exit(1);
}

const root = resolve(import.meta.dirname, '..');
const themeDir = join(root, 'themes', 'opendk', name);
const config = join(themeDir, 'vite.config.js');

if (!existsSync(config)) {
    console.error(`Tema "${name}" belum punya konfigurasi Vite: ${config}`);
    console.error('Buat themes/opendk/<nama-tema>/vite.config.js terlebih dahulu (lihat themes/opendk/default/vite.config.js).');
    process.exit(1);
}

const builtDir = join(themeDir, 'public', 'build');
const servedDir = join(root, 'public', 'themes', 'opendk', name, 'build');
const vite = join(root, 'node_modules', '.bin', 'vite');

console.log(`[build:theme] Membangun tema "${name}"...`);

const result = spawnSync(vite, ['--config', config, 'build', '--outDir', builtDir, '--emptyOutDir'], {
    cwd: root,
    stdio: 'inherit',
});

if (result.status !== 0) {
    console.error(`[build:theme] Build tema "${name}" gagal.`);
    process.exit(result.status ?? 1);
}

if (!existsSync(join(builtDir, 'manifest.json'))) {
    console.error(`[build:theme] manifest.json tidak ditemukan di ${builtDir}.`);
    process.exit(1);
}

rmSync(servedDir, { recursive: true, force: true });
mkdirSync(dirname(servedDir), { recursive: true });
cpSync(builtDir, servedDir, { recursive: true });

console.log(`[build:theme] Selesai. Hasil: ${builtDir}`);
console.log(`[build:theme] Disalin ke: ${servedDir}`);
