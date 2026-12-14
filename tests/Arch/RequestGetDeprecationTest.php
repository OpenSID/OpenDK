<?php

// Request::get() berasal dari Symfony HttpFoundation dan sudah deprecated di Laravel.
// Gunakan $request->input() (atau query()/post()) sebagai gantinya. Lihat issue #1858.

$appDirectory = dirname(__DIR__, 2).'/app';

describe('Larangan Request::get()', function () use ($appDirectory) {
    test('kode aplikasi tidak memanggil request()->get() atau $request->get()', function () use ($appDirectory) {
        $pattern = '/(request\(\)|\$request|\$req|\$this->request)->get\(/';

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appDirectory));
        $violations = [];

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES);

            foreach ($lines as $number => $line) {
                if (preg_match($pattern, $line)) {
                    $violations[] = str_replace(dirname(__DIR__, 2).'/', '', $file->getPathname()).':'.($number + 1);
                }
            }
        }

        expect($violations)->toBe([]);
    });
});
