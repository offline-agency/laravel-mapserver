# Docker

The repository ships a `Dockerfile` and `docker-compose.yml` that build a
PHP + MapServer 8.4.0 image with the SWIG `php_mapscriptng.so` extension
loaded (PHP 8.5 by default, PHP 8.6 with the build arguments below). Use it to run integration tests without polluting your host
toolchain.

## Quick commands

```bash
# Build the dev image
docker build -t laravel-mapserver .

# Run the full Pest suite with MapScript loaded
docker compose run --rm test

# Open a shell inside the container
docker compose run --rm shell

# PHP 8.6: the NTS image (php:8.6-cli is ZTS) and SWIG from master
PHP_VERSION=8.6 PHP_VARIANT=nts SWIG_REF=788dabc1561374369585b93362bcf8a8f774b97d \
  docker compose build --no-cache test
PHP_VERSION=8.6 PHP_VARIANT=nts docker compose run --rm test
```

Build arguments: `PHP_VERSION` and `PHP_VARIANT` select the `php:` base
image, `MAPSERVER_VERSION` the MapServer git ref (default `rel-8-4-0`),
`SWIG_REF` a SWIG commit to build from source (required on PHP 8.6),
`PCOV_COMMIT` the PCOV commit used for coverage. The build fails if the
extension does not load into the image's PHP (`scripts/ci/check-mapscript.sh`).

## Mounting your project

`docker-compose.yml` bind-mounts the package source into the container so
edits on the host immediately reflect inside. Build artefacts and
`vendor/` are excluded via `.dockerignore`.

## CI

The `ci.yml` workflow has an `Integration (Docker + MapScript)` job that
builds the PHP 8.6 NTS image from an empty cache and runs the suite with
the 100% line coverage gate inside it. See
[`docs/mapscript-setup.md`](https://github.com/offline-agency/laravel-mapserver/blob/main/docs/mapscript-setup.md)
for native (non-Docker) installation notes.
