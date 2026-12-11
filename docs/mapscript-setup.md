# MapScript Extension Setup Guide

This guide covers how to install and configure the PHP MapScript extension (`php_mapscriptng.so`) required by `offline-agency/laravel-mapserver`.

## Table of Contents

- [Overview](#overview)
- [Docker (Recommended)](#docker-recommended)
- [Ubuntu / Debian](#ubuntu--debian)
- [macOS](#macos)
- [Compile from Source](#compile-from-source)
- [PHP 8.6](#php-86)
- [What CI builds](#what-ci-builds)
- [Verification](#verification)
- [Laravel Configuration](#laravel-configuration)
- [Environment Variables](#environment-variables)
- [Troubleshooting](#troubleshooting)

---

## Overview

MapServer exposes its functionality to PHP through **SWIG-generated bindings**. The native PHP MapScript API was removed in MapServer 8.0 — all modern versions use the SWIG API exclusively.

**Requirements:**

| Component     | Version    |
|---------------|------------|
| PHP           | ^8.5 (NTS) |
| MapServer     | 8.4 (CI builds `rel-8-4-0`) |
| SWIG          | 4.0+ for PHP 8.5; master for PHP 8.6 (see [PHP 8.6](#php-86)) |
| GDAL          | 3.0+       |
| PROJ          | 6.0+       |

The extension is typically named `php_mapscriptng.so` and registers as `mapscript` in `php -m`.

---

## Docker (Recommended)

Docker is the easiest way to get a working MapScript environment. This package provides two Docker images.

### Development / Testing Image

The root `Dockerfile` builds PHP 8.5 CLI with MapServer 8.4 from source. It includes all build tools and is ideal for running the test suite.

```bash
# Build the image
docker build -t laravel-mapserver .

# Run tests (0 skipped)
docker compose run --rm test

# Interactive shell
docker compose run --rm shell

# Verify the extension
docker run --rm laravel-mapserver php -m | grep mapscript
```

### Production Image

The `docker/Dockerfile` builds a **multi-stage** PHP 8.5 FPM image with MapScript. It is smaller (~400MB vs ~2GB) and designed for production use behind nginx or Caddy.

```bash
# Build the production image
docker build -f docker/Dockerfile -t myapp-mapserver .

# Run with your Laravel app
docker run -d -p 9000:9000 \
  -v /path/to/your/app:/var/www/html \
  -e MAPSERVER_MAPFILE=/var/www/html/mapfiles/main.map \
  myapp-mapserver
```

Pair it with nginx:

```nginx
server {
    listen 80;
    root /var/www/html/public;
    index index.php;

    location ~ \.php$ {
        fastcgi_pass mapserver-app:9000;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

See the `docker-compose.yml` for a complete example with both services.

---

## Ubuntu / Debian

### Option A: System Package (if available)

On Ubuntu 22.04+ or Debian 12+, the distro may provide a pre-built package:

```bash
sudo apt-get update
sudo apt-get install php-mapscript
```

> **Note:** Pre-built packages may not be available for PHP 8.5 yet. If the package is not found or targets an older PHP version, use **Option B** (compile from source).

Verify:

```bash
php -m | grep mapscript
```

### Option B: Compile from Source

If the distro package is unavailable or targets the wrong PHP version, compile MapServer from source. See [Compile from Source](#compile-from-source) below.

---

## macOS

There is no Homebrew formula for `php_mapscript`. You must compile from source.

### Prerequisites

```bash
# Install build tools and geospatial libraries
brew install cmake swig gdal proj geos cairo librsvg protobuf-c pkg-config

# Ensure PHP 8.5 development headers are available
# If using Laravel Herd, headers are included
# If using Homebrew PHP:
brew install php@8.5
```

### Build

```bash
# Clone MapServer
git clone --depth 1 --branch rel-8-4-0 https://github.com/MapServer/MapServer.git /tmp/mapserver
cd /tmp/mapserver && mkdir build && cd build

# Configure with SWIG PHP bindings
cmake \
  -DCMAKE_INSTALL_PREFIX=/usr/local \
  -DCMAKE_BUILD_TYPE=Release \
  -DWITH_PHPNG=ON \
  -DWITH_PHP=ON \
  -DWITH_GDAL=ON \
  -DWITH_PROJ=ON \
  -DWITH_GEOS=ON \
  -DWITH_CAIRO=ON \
  -DWITH_RSVG=ON \
  -DWITH_PROTOBUFC=ON \
  -DWITH_WMS=ON \
  -DWITH_WFS=ON \
  -DWITH_WCS=ON \
  -DWITH_PYTHON=OFF \
  -DWITH_JAVA=OFF \
  ..

# Build and install
make -j$(sysctl -n hw.ncpu)
sudo make install
```

### Enable the Extension

```bash
# Find where the .so was installed
find /usr/local -name '*mapscript*.so'

# Copy to PHP extension directory
PHP_EXT_DIR=$(php -r 'echo ini_get("extension_dir");')
sudo cp /usr/local/lib/php/extensions/*/php_mapscriptng.so "$PHP_EXT_DIR/"

# Create ini file
echo "extension=php_mapscriptng.so" | sudo tee "$(php -r 'echo PHP_CONFIG_FILE_SCAN_DIR;')/mapscript.ini"
```

---

## Compile from Source

This section provides the complete compilation procedure, mirroring what the Docker image does. It works on any Linux distribution.

### 1. Install Dependencies

**Debian/Ubuntu:**

```bash
sudo apt-get update
sudo apt-get install -y \
  build-essential cmake git swig \
  php-dev \
  libgdal-dev libproj-dev libgeos-dev \
  libcairo2-dev libfreetype-dev libjpeg-dev libpng-dev libgif-dev librsvg2-dev \
  libcurl4-openssl-dev libxml2-dev libxslt1-dev \
  libfcgi-dev protobuf-c-compiler libprotobuf-c-dev
```

**RHEL/CentOS/Fedora:**

```bash
sudo dnf install -y \
  gcc gcc-c++ cmake git swig \
  php-devel \
  gdal-devel proj-devel geos-devel \
  cairo-devel freetype-devel libjpeg-turbo-devel libpng-devel giflib-devel librsvg2-devel \
  libcurl-devel libxml2-devel libxslt-devel \
  fcgi-devel protobuf-c-compiler protobuf-c-devel
```

### 2. Clone MapServer

```bash
git clone --depth 1 --branch rel-8-4-0 \
  https://github.com/MapServer/MapServer.git /tmp/mapserver
```

### 3. Configure with CMake

```bash
cd /tmp/mapserver
mkdir build && cd build

cmake \
  -DCMAKE_INSTALL_PREFIX=/usr/local \
  -DCMAKE_BUILD_TYPE=Release \
  -DWITH_PHPNG=ON \
  -DWITH_PHP=ON \
  -DWITH_GDAL=ON \
  -DWITH_PROJ=ON \
  -DWITH_GEOS=ON \
  -DWITH_CAIRO=ON \
  -DWITH_RSVG=ON \
  -DWITH_PROTOBUFC=ON \
  -DWITH_WMS=ON \
  -DWITH_WFS=ON \
  -DWITH_WCS=ON \
  -DWITH_SOS=OFF \
  -DWITH_PYTHON=OFF \
  -DWITH_JAVA=OFF \
  -DWITH_THREAD_SAFETY=OFF \
  ..
```

**CMake flags explained:**

| Flag | Purpose |
|------|---------|
| `WITH_PHPNG=ON` | Enable SWIG PHP bindings (PHP 7+/8+) |
| `WITH_PHP=ON` | General PHP support |
| `WITH_GDAL=ON` | Raster and vector data support via GDAL/OGR |
| `WITH_PROJ=ON` | Coordinate reprojection |
| `WITH_GEOS=ON` | Geometry operations (intersect, buffer, etc.) |
| `WITH_CAIRO=ON` | High-quality rendering backend |
| `WITH_RSVG=ON` | SVG symbol support |
| `WITH_PROTOBUFC=ON` | MapBox Vector Tile (MVT) output |
| `WITH_WMS=ON` | OGC Web Map Service support |
| `WITH_WFS=ON` | OGC Web Feature Service support |
| `WITH_WCS=ON` | OGC Web Coverage Service support |
| `WITH_THREAD_SAFETY=OFF` | Disable thread safety (recommended for php-fpm) |

Verify in the CMake output that you see:

```
-- Found SWIG: /usr/bin/swig (found version "4.3.0")
--   * PHPNG: ENABLED
```

### 4. Build and Install

```bash
make -j$(nproc)
sudo make install
sudo ldconfig
```

### 5. Enable the Extension

```bash
# Find the compiled extension
PHP_EXT_DIR=$(php -r 'echo ini_get("extension_dir");')
ls "$PHP_EXT_DIR/"*mapscript*

# Create PHP ini file
echo "extension=php_mapscriptng.so" | sudo tee /etc/php/8.5/cli/conf.d/30-mapscript.ini

# For php-fpm too:
echo "extension=php_mapscriptng.so" | sudo tee /etc/php/8.5/fpm/conf.d/30-mapscript.ini
sudo systemctl restart php8.5-fpm
```

### 6. Clean Up

```bash
rm -rf /tmp/mapserver
```

The CMake install step writes the extension into `php-config --extension-dir`
(a system directory, hence `sudo`), whatever `CMAKE_INSTALL_PREFIX` says.
Pass `-DPHP_CONFIG_EXECUTABLE=$(command -v php-config)` when several PHP
versions are installed, so the binding is built for the PHP you run. An
extension built for another PHP API version (`php -i | grep 'PHP API'`) or
thread-safety mode does not load.

`scripts/ci/build-mapserver.sh` runs these steps (and the SWIG build below);
`scripts/ci/check-mapscript.sh` fails if PHP prints any startup error and
reports the PHP API, the extension path, `MS_VERSION` and the linked
libraries.

---

## PHP 8.6

No released SWIG (up to 4.5.1) generates code that compiles against PHP 8.6:
the generated wrapper still uses `XtOffsetOf` and `WRONG_PARAM_COUNT`,
which PHP 8.6 removed. The fix ("[PHP] Update generated code for PHP 8.6")
is on `swig/swig` master. Build SWIG from a master commit before MapServer:

```bash
sudo apt-get install -y autoconf automake bison libpcre2-dev
git clone https://github.com/swig/swig.git /tmp/swig
cd /tmp/swig
git checkout 788dabc1561374369585b93362bcf8a8f774b97d   # the commit CI pins
./autogen.sh && ./configure --prefix=/usr/local --without-alllang --with-php
make -j"$(nproc)" && sudo make install
```

or let the script do it: `SWIG_REF=788dabc1561374369585b93362bcf8a8f774b97d SUDO=sudo scripts/ci/build-mapserver.sh`.
The script refuses to build for PHP 8.6 without `SWIG_REF`.

Other PHP 8.6 notes:

- `php:8.6-cli` is a ZTS image; use `php:8.6-nts`, which also lacks
  `mbstring` (install it with `libonig-dev` + `docker-php-ext-install mbstring`).
- No PCOV or Xdebug release builds on PHP 8.6 yet: the dev image builds PCOV
  from `krakjoe/pcov` commit `3795c08561d69ca7f55f693492de59a65a6a182d`.

---

## What CI builds

On every run, for each PHP version, `ci.yml` builds MapServer `rel-8-4-0`
from source on `ubuntu-26.04` (GDAL, PROJ, GEOS, Cairo, RSVG from the
distribution) with no cache, loads `php_mapscriptng.so` into the PHP that
`shivammathur/setup-php` installed and checks it with `check-mapscript.sh`.
The `Integration (Docker + MapScript)` job does the same in the PHP 8.6 NTS
dev image. The production `docker/Dockerfile` is an example and is not built
in CI.

---

## Verification

### Check Extension is Loaded

```bash
php -m | grep mapscript
# Expected output: mapscript
```

### Test Script

Create a file `test_mapscript.php`:

```php
<?php
if (!extension_loaded('mapscript')) {
    die("ERROR: mapscript extension is not loaded\n");
}

echo "MapScript extension loaded\n";
echo "PHP version: " . PHP_VERSION . "\n";

// Create a minimal map object
$map = new mapObj(null);
$map->name = 'test';
$map->width = 800;
$map->height = 600;

echo "Map name: " . $map->name . "\n";
echo "Map size: " . $map->width . "x" . $map->height . "\n";
echo "All systems go!\n";
```

Run it:

```bash
php test_mapscript.php
```

Expected output:

```
MapScript extension loaded
PHP version: 8.5.x
Map name: test
Map size: 800x600
All systems go!
```

---

## Laravel Configuration

After the extension is installed, configure the package:

### 1. Set Your Mapfile Path

```env
MAPSERVER_MAPFILE=/path/to/your/map.map
```

### 2. Enable OGC Endpoints (Optional)

```env
MAPSERVER_OGC_ENABLED=true
MAPSERVER_OGC_PREFIX=mapserver
```

### 3. Configure Font and Symbol Paths (Optional)

```env
MAPSERVER_FONTS_PATH=/usr/share/fonts/truetype
MAPSERVER_SYMBOLS_PATH=/path/to/symbols.sym
MAPSERVER_PROJ_PATH=/usr/share/proj
```

### 4. Multiple Map Connections

Add additional connections in `config/mapserver.php`:

```php
'maps' => [
    'main' => [
        'mapfile' => env('MAPSERVER_MAPFILE', ''),
    ],
    'cadastre' => [
        'mapfile' => env('MAPSERVER_CADASTRE_MAPFILE', ''),
    ],
    'ortho' => [
        'mapfile' => env('MAPSERVER_ORTHO_MAPFILE', ''),
    ],
],
```

---

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `MAPSERVER_CONNECTION` | `main` | Default map connection name |
| `MAPSERVER_MAPFILE` | _(empty)_ | Path to the default `.map` file |
| `MAPSERVER_CACHE` | `false` | Enable map object caching |
| `MAPSERVER_CACHE_TTL` | `3600` | Cache time-to-live in seconds |
| `MAPSERVER_OGC_ENABLED` | `false` | Enable WMS/WFS HTTP endpoints |
| `MAPSERVER_OGC_PREFIX` | `mapserver` | URL prefix for OGC routes |
| `MAPSERVER_FONTS_PATH` | _(empty)_ | Path to MapServer font set file |
| `MAPSERVER_SYMBOLS_PATH` | _(empty)_ | Path to MapServer symbol set file |
| `MAPSERVER_PROJ_PATH` | _(empty)_ | Path to PROJ data directory |
| `MAPSERVER_TEMP_PATH` | `storage/app/mapserver` | Temp directory for generated images |
| `MAPSERVER_DEBUG` | `false` | Enable MapServer debug output |

---

## Troubleshooting

### "mapscript extension not loaded"

Check that the `.so` file is in the correct PHP extensions directory:

```bash
# Where PHP looks for extensions
php -r 'echo ini_get("extension_dir") . PHP_EOL;'

# List mapscript files there
ls -la $(php -r 'echo ini_get("extension_dir");')/*mapscript*

# Check if ini file exists
php --ini | grep mapscript
```

### "undefined symbol" or "cannot open shared object file"

The extension depends on MapServer's shared library. Ensure `libmapserver.so` is findable:

```bash
# Check if libmapserver is installed
ldconfig -p | grep mapserver

# If not found, run:
sudo ldconfig

# Or add the library path manually:
echo "/usr/local/lib" | sudo tee /etc/ld.so.conf.d/mapserver.conf
sudo ldconfig
```

### "SWIG PHP module not found" during CMake

CMake could not find PHP development headers:

```bash
# Ensure php-dev is installed
sudo apt-get install php-dev  # Debian/Ubuntu
sudo dnf install php-devel    # RHEL/Fedora

# Verify php-config is available
php-config --extension-dir
php-config --include-dir
```

### "SWIG version too old"

MapServer 8.4 requires SWIG 4.0+. Check your version:

```bash
swig -version
```

If below 4.0, install a newer version:

```bash
# Ubuntu 22.04+
sudo apt-get install swig

# Or build SWIG from source
git clone https://github.com/swig/swig.git
cd swig && ./autogen.sh && ./configure && make && sudo make install
```

### "Class mapObj not found" in PHP

The extension is loaded but the class name may differ. In SWIG MapScript, classes are lowercase:

```php
// Correct:
$map = new mapObj('/path/to/map.map');

// Wrong:
$map = new MapObj('/path/to/map.map');  // case-sensitive!
```

### Thread Safety Warning

If you see errors like "msIO buffer corrupted" or garbled OGC responses, you may be running under a threaded SAPI (Swoole, Octane, FrankenPHP). The `msIO_*` functions use global state and are **not thread-safe**. Use php-fpm instead.
