<?php

declare(strict_types=1);

/*
 * Regression for #7: v0.0.7 shipped WfsHandler with resolveLoader() declared
 * twice, a compile-time fatal that only surfaced when the class was loaded.
 * Linting every source file catches that class of error without MapScript.
 */
it('compiles every PHP file under src', function (string $file) {
    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1', $output, $exitCode);

    expect($exitCode)->toBe(0, implode("\n", $output));
})->with(function (): Generator {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if ($file->getExtension() === 'php') {
            yield basename($file->getPathname()) => [$file->getPathname()];
        }
    }
});

it('rejects a class that declares the same method twice', function () {
    $base = (string) tempnam(sys_get_temp_dir(), 'lint');
    $file = $base.'.php';
    file_put_contents($file, "<?php\nfinal class Twice { private function a(): void {} private function a(): void {} }\n");

    try {
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1', $output, $exitCode);
    } finally {
        @unlink($file);
        @unlink($base);
    }

    expect($exitCode)->not->toBe(0)
        ->and(implode("\n", $output))->toContain('Cannot redeclare');
});
