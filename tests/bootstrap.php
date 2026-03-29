<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

/*
 * Monkey-patch pest-plugin-arch v3.x to remove the unnecessary
 * ReflectionProperty::setAccessible() call that triggers a PHP 8.5 deprecation.
 *
 * The call is a no-op since PHP 8.1. This patch will be unnecessary once
 * pest-plugin-arch v4 is supported.
 */
(static function (): void {
    $file = __DIR__.'/../vendor/pestphp/pest-plugin-arch/src/Support/AssertLocker.php';

    if (! is_file($file)) {
        return;
    }

    $content = file_get_contents($file);

    if ($content === false) {
        return;
    }

    $patched = str_replace(
        '$property->setAccessible(true);',
        '// $property->setAccessible(true); // Patched: no-op since PHP 8.1, deprecated in 8.5',
        $content,
    );

    if ($patched !== $content) {
        file_put_contents($file, $patched);
    }
})();
