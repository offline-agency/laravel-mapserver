###############################################################################
# Docker image: PHP 8.5 + MapServer SWIG MapScript extension
#
# Builds MapServer from source with PHPNG SWIG bindings for testing.
#
# Usage:
#   docker build -t laravel-mapserver .
#   docker run --rm -v $(pwd):/app laravel-mapserver composer test
###############################################################################

FROM php:8.5-cli

LABEL description="PHP 8.5 CLI with MapServer SWIG MapScript for testing"

ENV DEBIAN_FRONTEND=noninteractive
ENV MAPSERVER_VERSION=rel-8-4-0

# Install build + runtime dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    build-essential \
    cmake \
    git \
    unzip \
    wget \
    curl \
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
    # FastCGI / Protocol Buffers
    libfcgi-dev \
    protobuf-c-compiler \
    libprotobuf-c-dev \
    && rm -rf /var/lib/apt/lists/*

# Clone MapServer at the specified tag
RUN git clone --depth 1 --branch ${MAPSERVER_VERSION} \
    https://github.com/MapServer/MapServer.git /tmp/mapserver

# Build MapServer with SWIG PHP bindings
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
    && make install \
    && ldconfig

# Enable the MapScript PHP extension
RUN PHP_EXT_DIR=$(php -r 'echo ini_get("extension_dir");') \
    && echo "Extension dir: $PHP_EXT_DIR" \
    && ls -la "$PHP_EXT_DIR/"*mapscript* 2>/dev/null || true \
    && find /usr/local -name '*mapscript*.so' -type f 2>/dev/null \
    && MAPSCRIPT_SO=$(find "$PHP_EXT_DIR" /usr/local/lib -name '*mapscript*.so' -type f 2>/dev/null | head -1) \
    && if [ -z "$MAPSCRIPT_SO" ]; then \
        echo "ERROR: MapScript .so not found anywhere" >&2; \
        find /usr/local -name '*mapscript*' -type f 2>/dev/null; \
        exit 1; \
    fi \
    && if [ "$(dirname "$MAPSCRIPT_SO")" != "$PHP_EXT_DIR" ]; then \
        cp "$MAPSCRIPT_SO" "$PHP_EXT_DIR/"; \
    fi \
    && BASENAME=$(basename "$MAPSCRIPT_SO") \
    && echo "extension=$BASENAME" > /usr/local/etc/php/conf.d/mapscript.ini \
    && echo "Enabled: $BASENAME"

# Verify the extension loads
RUN php -m | grep -i mapscript \
    && echo "MapScript extension loaded successfully" \
    && php -r "echo 'PHP: ' . PHP_VERSION . PHP_EOL;"

# Clean up build artifacts
RUN rm -rf /tmp/mapserver

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

CMD ["composer", "test"]
