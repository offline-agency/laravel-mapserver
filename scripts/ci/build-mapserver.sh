#!/usr/bin/env bash
#
# Build MapServer with the PHP (PHPNG/SWIG) MapScript binding against the PHP
# that is first on PATH, from an empty build directory.
#
# Shared by the Docker images and the GitHub Actions runner jobs, so that the
# native build recipe cannot drift between the two.
#
# The PHPNG binding is installed into `php-config --extension-dir`, not under
# MAPSERVER_PREFIX: on a runner where PHP lives in /usr that directory is
# root-owned, so the install step needs SUDO=sudo.
#
# Environment:
#   MAPSERVER_VERSION  git tag of MapServer/MapServer (default: rel-8-4-0)
#   MAPSERVER_PREFIX   install prefix (default: /usr/local)
#   MAPSERVER_SRC      source/build directory, must not exist (default: mktemp)
#   SWIG_REF           optional SWIG git commit to build from source first;
#                      required for PHP >= 8.6 (see below)
#   SUDO               command prefix for the install step (default: empty)
set -euo pipefail

MAPSERVER_VERSION="${MAPSERVER_VERSION:-rel-8-4-0}"
MAPSERVER_PREFIX="${MAPSERVER_PREFIX:-/usr/local}"
MAPSERVER_SRC="${MAPSERVER_SRC:-$(mktemp -d)/mapserver}"
SUDO="${SUDO:-}"

PHP_BIN="$(command -v php)"
PHP_CONFIG="$(command -v php-config)"
PHP_RUNTIME_VERSION="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
PHP_CONFIG_VERSION="$("$PHP_CONFIG" --version)"

echo "php        : $PHP_BIN ($PHP_RUNTIME_VERSION)"
echo "php-config : $PHP_CONFIG ($PHP_CONFIG_VERSION)"
echo "ext dir    : $("$PHP_CONFIG" --extension-dir)"
echo "mapserver  : $MAPSERVER_VERSION"

# The binding must be compiled against the headers of the PHP that will load it.
if [ "$PHP_RUNTIME_VERSION" != "$PHP_CONFIG_VERSION" ]; then
    echo "::error::php ($PHP_RUNTIME_VERSION) and php-config ($PHP_CONFIG_VERSION) belong to different PHP builds" >&2
    exit 1
fi

# No released SWIG generates PHP 8.6 compatible code yet (v4.5.1 still uses
# XtOffsetOf/WRONG_PARAM_COUNT, removed in PHP 8.6): the fix
# ("[PHP] Update generated code for PHP 8.6", swig/swig@3a390b6) is only on
# master, so PHP 8.6 builds take SWIG from a pinned commit.
if [ -n "${SWIG_REF:-}" ]; then
    SWIG_SRC="$(mktemp -d)/swig"
    git clone --quiet https://github.com/swig/swig.git "$SWIG_SRC"
    git -C "$SWIG_SRC" checkout --quiet "$SWIG_REF"
    (cd "$SWIG_SRC" && ./autogen.sh >/dev/null && ./configure --prefix=/usr/local --without-alllang --with-php >/dev/null \
        && make -j"$(getconf _NPROCESSORS_ONLN)" >/dev/null && $SUDO make install >/dev/null)
    rm -rf "$SWIG_SRC"
    hash -r
elif php -r 'exit(PHP_VERSION_ID >= 80600 ? 0 : 1);'; then
    echo "::error::PHP $PHP_RUNTIME_VERSION needs SWIG_REF: no released SWIG supports PHP 8.6 yet" >&2
    exit 1
fi

echo "swig       : $(command -v swig) ($(swig -version | grep -i 'SWIG Version'))"
cmake --version | head -n 1
cc --version | head -n 1

git clone --quiet --depth 1 --branch "$MAPSERVER_VERSION" \
    https://github.com/MapServer/MapServer.git "$MAPSERVER_SRC"

cmake -S "$MAPSERVER_SRC" -B "$MAPSERVER_SRC/build" \
    -DSWIG_EXECUTABLE="$(command -v swig)" \
    -DCMAKE_INSTALL_PREFIX="$MAPSERVER_PREFIX" \
    -DCMAKE_BUILD_TYPE=Release \
    -DPHP_CONFIG_EXECUTABLE="$PHP_CONFIG" \
    -DWITH_PHPNG=ON \
    -DWITH_GDAL=ON -DWITH_PROJ=ON -DWITH_GEOS=ON \
    -DWITH_CAIRO=ON -DWITH_RSVG=ON -DWITH_PROTOBUFC=ON \
    -DWITH_WMS=ON -DWITH_WFS=ON -DWITH_WCS=ON -DWITH_CLIENT_WMS=ON \
    -DWITH_SOS=OFF -DWITH_PYTHON=OFF -DWITH_JAVA=OFF \
    -DWITH_THREAD_SAFETY=OFF

cmake --build "$MAPSERVER_SRC/build" --parallel "$(getconf _NPROCESSORS_ONLN)"
$SUDO cmake --install "$MAPSERVER_SRC/build"
if command -v ldconfig >/dev/null; then $SUDO ldconfig; fi

rm -rf "$MAPSERVER_SRC"
