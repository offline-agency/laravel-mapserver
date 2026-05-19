# Docker

The repository ships a `Dockerfile` and `docker-compose.yml` that build a
PHP 8.5 + MapServer 8.4+ image with the SWIG `php_mapscript` extension
loaded. Use it to run integration tests without polluting your host
toolchain.

## Quick commands

```bash
# Build the dev image
docker build -t laravel-mapserver .

# Run the full Pest suite with MapScript loaded
docker compose run --rm test

# Open a shell inside the container
docker compose run --rm shell
```

## Mounting your project

`docker-compose.yml` bind-mounts the package source into the container so
edits on the host immediately reflect inside. Build artefacts and
`vendor/` are excluded via `.dockerignore`.

## CI

The repository's `ci.yml` workflow includes an `integration` job that
runs `docker compose run --rm test` on every push. See
[`docs/mapscript-setup.md`](https://github.com/offline-agency/laravel-mapserver/blob/main/docs/mapscript-setup.md)
for native (non-Docker) installation notes.
