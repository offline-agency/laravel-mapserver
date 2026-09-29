###############################################################################
# Production Docker image: PHP 8.5 FPM + MapServer SWIG MapScript
#
# Multi-stage build for minimal image size (~400MB vs ~2GB dev image).
# Designed for Laravel apps using offline-agency/laravel-mapserver.
#
# Usage:
#   docker build -f docker/Dockerfile -t myapp-mapserver .
#   docker run -d -p 9000:9000 -v /path/to/app:/var/www/html myapp-mapserver
###############################################################################

# ---------------------------------------------------------------------------
# Stage 1: Builder — compile MapServer with SWIG PHP bindings
# ---------------------------------------------------------------------------
FROM php:8.5-fpm AS builder

ENV DEBIAN_FRONTEND=noninteractive
ENV MAPSERVER_VERSION=rel-8-4-0

RUN apt-get update && apt-get install -y --no-install-recommends \
    build-essential \
    cmake \
    git \
    swig \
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
    # Protocol Buffers (MVT support)
    libfcgi-dev \
    protobuf-c-compiler \
    libprotobuf-c-dev \
    && rm -rf /var/lib/apt/lists/*

RUN git clone --depth 1 --branch ${MAPSERVER_VERSION} \
    https://github.com/MapServer/MapServer.git /tmp/mapserver

RUN cd /tmp/mapserver \
    && mkdir build && cd build \
    && cmake \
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
        -DWITH_CLIENT_WMS=ON \
        -DWITH_SOS=OFF \
        -DWITH_PYTHON=OFF \
        -DWITH_JAVA=OFF \
        -DWITH_THREAD_SAFETY=OFF \
        .. \
    && make -j"$(nproc)" \
    && make install

# ---------------------------------------------------------------------------
# Stage 2: Runtime — slim PHP-FPM image with MapScript
# ---------------------------------------------------------------------------
FROM php:8.5-fpm

LABEL maintainer="Giacomo Fabbian <giacomo@offlineagency.it>"
LABEL description="PHP 8.5 FPM with MapServer SWIG MapScript (production)"

ENV DEBIAN_FRONTEND=noninteractive

# Install only runtime libraries (no -dev packages)
# Using apt to resolve the correct soname versions for this Debian release
RUN apt-get update && apt-get install -y --no-install-recommends \
    libgdal-dev \
    libproj-dev \
    libgeos-dev \
    libcairo2 \
    libfreetype6 \
    libjpeg62-turbo \
    libpng-dev \
    libgif-dev \
    librsvg2-2 \
    libcurl4-openssl-dev \
    libxml2 \
    libxslt1-dev \
    libfcgi-dev \
    libprotobuf-c-dev \
    && rm -rf /var/lib/apt/lists/*

# Copy MapServer shared library from builder
COPY --from=builder /usr/local/lib/libmapserver* /usr/local/lib/

# Copy the PHP MapScript extension from builder
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/

# Enable the MapScript extension
RUN PHP_EXT_DIR=$(php -r 'echo ini_get("extension_dir");') \
    && MAPSCRIPT_SO=$(find "$PHP_EXT_DIR" -name '*mapscript*.so' -type f | head -1) \
    && BASENAME=$(basename "$MAPSCRIPT_SO") \
    && echo "extension=$BASENAME" > /usr/local/etc/php/conf.d/mapscript.ini \
    && echo "Enabled MapScript: $BASENAME"

# Refresh shared library cache
RUN ldconfig

# Verify the extension loads
RUN php -m | grep mapscript && echo "MapScript extension loaded"

WORKDIR /var/www/html

EXPOSE 9000

CMD ["php-fpm"]
