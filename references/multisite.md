# Multisite

## Discovery

```bash
wp core is-installed --network
wp site list --fields=blog_id,url,archived,deleted,spam
wp network meta list
```

## Common issues

| Area | Check |
|---|---|
| Domain mapping | DNS, `home`/`siteurl`, mapped domain, SSL |
| Shared uploads | `wp-content/uploads/sites/<id>`, CDN paths |
| Plugins/themes | network-activated vs site-activated |
| Options | network vs site options, autoload |
| Users/roles | super admin, per-site roles |
| Cron | network cron, per-site events |
| Cache | cache key includes blog ID/domain |
| Search | per-site index vs network index |

## Safety

- Confirm the target blog ID and URL before any write.
- Do not run network-wide search-replace without a dry run and backup.
- Check whether a plugin is network-activated before disabling it per site.

## Verification

- Main site and a sample subsite both return 200.
- Login, uploads, checkout (if used), and REST work per site.
- No cross-site data leakage or wrong domain in canonical/assets.
