# Discovery and capability detection

Goal: produce a non-secret site profile before choosing commands.

## Minimum inventory

```bash
wp core version
wp core is-installed
wp option get home
wp option get siteurl
wp option get permalink_structure
wp theme list --status=active --fields=name,version,status
wp plugin list --fields=name,status,version,update
wp cron event list --fields=hook,next_run_relative
wp db check
php -v
php -i | grep -E 'memory_limit|max_execution_time|opcache.enable'
```

Detect without assuming:

```text
multisite: wp core is-installed --network
woocommerce: wp plugin is-active woocommerce
HPOS: wp option get woocommerce_custom_orders_table_enabled
object cache: wp cache type / wp redis status (if available)
page cache/CDN: response headers (x-cache, cf-cache-status, age, server)
web server: nginx -v / apache2 -v / host panel
database: wp db query "SELECT VERSION()"
logs: /var/log/nginx, /var/log/apache2, hosting panel, container logs
```

## Access matrix

| Capability | If available | If missing |
|---|---|---|
| WP-CLI | Prefer `wp` commands | REST/admin/exported SQL/JSON |
| SSH | Read logs, FPM, disk, processes | Hosting panel/metrics |
| DB access | Read-only queries | WP-CLI, admin UI, exports |
| Access logs | Crawl/bot/status analysis | CDN/host analytics, GSC |
| Error logs | PHP/FPM/web root cause | `WP_DEBUG_LOG`, host logs |
| CDN | Purge/compare edge vs origin | Origin-only checks |
| GSC/Bing/Baidu | Official crawl/query data | State limitation |

## Environment comparison

When comparing environments, record:

- WordPress, PHP, DB, web server, theme, plugin versions
- `home`/`siteurl`, permalink structure, object cache, page cache
- Active plugins and must-use plugins
- Uploads URL/path, CDN, `WP_CONTENT_URL`
- User/role differences, payment/test mode

Never copy IDs, paths, domains, salts, or credentials between environments.

## Stop conditions

- No confirmed environment (local vs production)
- No backup/rollback for a proposed write
- Missing access to the layer that must be inspected
- Secrets or customer data would be exposed
