#!/usr/bin/env bash
#
# Fail unless the MapScript extension is loaded by the PHP on PATH, without
# startup warnings, and print the versions the report needs.
#
# PHP refuses to load an extension built for another Zend API or thread-safety
# mode ("Module compiled with module API=..."), so a clean load of the module
# is the proof that the binding matches the ABI of the running PHP.
set -euo pipefail

startup="$(php -d display_startup_errors=1 -d error_reporting=-1 -m 2>&1 >/dev/null || true)"
if [ -n "$startup" ]; then
    echo "::error::PHP reported startup errors while loading extensions:" >&2
    echo "$startup" >&2
    exit 1
fi

php -d display_startup_errors=1 -d error_reporting=-1 -r '
if (! extension_loaded("mapscript")) {
    fwrite(STDERR, "::error::the mapscript extension is not loaded\n");
    exit(1);
}
$ext = new ReflectionExtension("mapscript");
printf("PHP              : %s (%s, %s)\n", PHP_VERSION, PHP_ZTS ? "ZTS" : "NTS", PHP_OS_FAMILY."/".php_uname("m"));
printf("PHP API          : %s\n", PHP_EXTENSION_DIR);
printf("mapscript module : %s\n", $ext->getVersion() ?: "n/a");
printf("MapServer        : %s (MS_VERSION_NUM %d)\n", MS_VERSION, MS_VERSION_NUM);
printf("msGetVersion()   : %s\n", msGetVersion());
'
php -i | grep -E '^(PHP API|PHP Extension Build|Zend Extension Build) '
so="$(php -r 'echo ini_get("extension_dir");')/php_mapscriptng.so"
if [ -f "$so" ]; then
    echo "binding          : $so"
    if command -v ldd >/dev/null; then ldd "$so" | grep -E 'libmapserver|libgdal|libproj|libgeos_c' || true; fi
fi
