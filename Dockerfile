###############################################################################
# Development / test image: PHP CLI + MapServer SWIG MapScript (PHPNG) + PCOV
#
# MapServer is compiled from source against the PHP of the base image, with
# the same script the GitHub Actions runner jobs use (scripts/ci).
#
# Usage:
#   docker build -t laravel-mapserver .                              # PHP 8.5
#   docker build --build-arg PHP_VERSION=8.6 --build-arg PHP_VARIANT=nts \
#     --build-arg SWIG_REF=788dabc1561374369585b93362bcf8a8f774b97d -t laravel-mapserver .
#   docker compose run --rm test
###############################################################################

# PHP_VARIANT selects a non-thread-safe CLI build: php:8.5-cli is NTS, while
# from 8.6 the official images publish NTS as the explicit "nts" variant.
ARG PHP_VERSION=8.5
ARG PHP_VARIANT=cli

FROM php:${PHP_VERSION}-${PHP_VARIANT}

ARG MAPSERVER_VERSION=rel-8-4-0
# Required for PHP 8.6: no released SWIG generates PHP 8.6 compatible code yet
# (swig/swig master, "[PHP] Update generated code for PHP 8.6").
ARG SWIG_REF=
# krakjoe/pcov master after PR #134 ("Fix build with PHP 8.6"); no release yet.
ARG PCOV_COMMIT=3795c08561d69ca7f55f693492de59a65a6a182d

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends \
    build-essential \
    cmake \
    git \
    unzip \
    swig \
    # SWIG from source (PHP 8.6, see SWIG_REF)
    autoconf \
    automake \
    bison \
    libpcre2-dev \
    # PHP extensions: intl (filament), zip (openspout, via filament), mbstring (not built into the 8.6 nts image)
    libicu-dev \
    libonig-dev \
    libzip-dev \
    # GIS / spatial libraries
    libgdal-dev \
    libproj-dev \
    libgeos-dev \
    # Rendering
    libcairo2-dev \
    libfreetype-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libgif-dev \
    librsvg2-dev \
    # Network / XML
    libcurl4-openssl-dev \
    libxml2-dev \
    libxslt1-dev \
    # FastCGI / Protocol Buffers
    libfcgi-dev \
    protobuf-c-compiler \
    libprotobuf-c-dev \
    && rm -rf /var/lib/apt/lists/*

# Coverage driver. PECL is no longer shipped with the 8.6 images, and neither
# PCOV 1.0.12 nor Xdebug 3.5.3 build against PHP 8.6: PCOV is built from a
# pinned commit that contains the PHP 8.6 fix.
RUN docker-php-ext-install -j"$(nproc)" intl mbstring zip \
    && git clone --quiet https://github.com/krakjoe/pcov.git /tmp/pcov \
    && cd /tmp/pcov && git checkout --quiet "${PCOV_COMMIT}" \
    && phpize && ./configure --enable-pcov && make -j"$(nproc)" && make install \
    && docker-php-ext-enable pcov \
    && rm -rf /tmp/pcov

COPY scripts/ci/build-mapserver.sh scripts/ci/check-mapscript.sh /usr/local/bin/

RUN MAPSERVER_VERSION="${MAPSERVER_VERSION}" SWIG_REF="${SWIG_REF}" build-mapserver.sh \
    && echo "extension=php_mapscriptng.so" > /usr/local/etc/php/conf.d/mapscript.ini \
    && check-mapscript.sh

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

CMD ["composer", "test"]
