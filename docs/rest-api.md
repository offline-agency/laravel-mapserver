# REST API

When `mapserver.api.enabled` is `true`, the package registers the
following routes under the configured prefix (default `mapserver/api`):

| Verb  | Path                                            | Action          |
|-------|-------------------------------------------------|-----------------|
| GET   | `/maps`                                         | List connections |
| GET   | `/maps/{connection}`                            | Connection metadata |
| GET   | `/maps/{connection}/metadata`                   | Raw mapfile metadata |
| GET   | `/maps/{connection}/layers`                     | List layers     |
| GET   | `/maps/{connection}/layers/{name}`              | Layer detail    |
| PATCH | `/maps/{connection}/layers/{name}`              | Toggle / filter / set data |
| GET   | `/maps/{connection}/render`                     | Render map image |
| GET   | `/maps/{connection}/layers/{name}/render`       | Render a single layer |
| GET   | `/maps/{connection}/legend`                     | Render legend |

All JSON responses use the standard `data` envelope produced by Laravel's
`JsonResource` (see `MapResource`, `LayerResource`, `FeatureResource`).

## Example

```bash
curl http://localhost/mapserver/api/maps/main/layers | jq
```

```json
{
  "data": [
    {"name": "roads", "type": "line", "status": "on", "...": "..."}
  ]
}
```

## Render parameters

`GET /maps/{connection}/render` is validated by `RenderMapRequest`:

| Parameter | Rule                                          |
|-----------|-----------------------------------------------|
| `width`   | integer, 1..4096                              |
| `height`  | integer, 1..4096                              |
| `bbox`    | `minX,minY,maxX,maxY` (floats)                 |
| `format`  | one of `png`, `jpeg`, `svg`, `geotiff`        |
| `srs`     | matches `EPSG:\d+`                             |
| `layers`  | comma-separated list of layer names to enable |

## OpenAPI

A full OpenAPI 3 schema lives at
[`docs/openapi.yaml`](https://github.com/offline-agency/laravel-mapserver/blob/main/docs/openapi.yaml).
Mount it with your preferred viewer.
