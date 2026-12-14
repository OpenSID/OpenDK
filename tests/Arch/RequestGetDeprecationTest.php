<?php

// Request::get() berasal dari Symfony HttpFoundation dan sudah deprecated di Laravel.
// Gunakan $request->input() (atau query()/post()) sebagai gantinya. Lihat issue #1858.

$projectDirectory = dirname(__DIR__, 2);

// Kode PHP di app/ dan template Blade di resources/views/ tidak boleh memanggil Request::get().
$scannedDirectories = [
    $projectDirectory.'/app',
    $projectDirectory.'/resources/views',
];

describe('Larangan Request::get()', function () use ($projectDirectory, $scannedDirectories) {
    test('kode aplikasi dan view tidak memanggil request()->get() atau $request->get()', function () use ($projectDirectory, $scannedDirectories) {
        $pattern = '/(request\(\)|\$request|\$req|\$this->request)->get\(/';
        $violations = [];

        foreach ($scannedDirectories as $directory) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

            foreach ($iterator as $file) {
                if (! $file->isFile() || ! in_array($file->getExtension(), ['php'], true)) {
                    continue;
                }

                $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES);

                foreach ($lines as $number => $line) {
                    if (preg_match($pattern, $line)) {
                        $violations[] = str_replace($projectDirectory.'/', '', $file->getPathname()).':'.($number + 1);
                    }
                }
            }
        }

        expect($violations)->toBe([]);
    });
});
