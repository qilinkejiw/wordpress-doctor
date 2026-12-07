# Cache, CDN, and stale assets

## Layers

```text
browser -> service worker -> CDN/edge -> page cache -> object cache
        -> PHP/opcache -> database
```

Identify every layer before changing one.

## Evidence

```bash
curl -sSI https://example.com/ | grep -Ei 'cache|age|vary|server|x-'
wp cache type
wp redis status
wp cache flush
wp transient delete --expired
```

For asset caches:

- Compare HTML asset URL with actual file status.
- Check `Cache-Control`, `Expires`, `ETag`, `Vary`.
- Check service-worker cache names/version.
- Check optimizer hash filenames and old-HTML references.

## Purge order

1. Object cache (if data changed)
2. Page cache/CDN
3. Asset optimizer cache
4. opcache/FPM reload (for PHP changes)
5. Browser/service worker (only via version bump)

Do not purge everything at once unless necessary; record what was purged.

## Common issues

| Symptom | Cause |
|---|---|
| Old CSS/JS 404 after deploy | hashed asset filenames changed; old HTML cached |
| Logged-in users see stale pages | page cache not bypassing auth/cart cookies |
| Mixed content/layout differs by device | cache key misses `Vary`/device variant |
| CDN and origin disagree | edge TTL, purge scope, stale-while-revalidate |
| Changes not visible | opcache, object cache, browser cache, service worker |
| Cache directory errors | missing directory, permissions, disk full |

## Verification

- Same URL returns expected status and current asset hashes.
- `x-cache`/`cf-cache-status` matches expectation.
- Logged-in and anonymous variants are tested separately.
- A hard refresh and a fresh browser profile both pass.
