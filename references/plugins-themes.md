# Plugins and themes

## Inventory

```bash
wp plugin list --fields=name,status,version,update
wp theme list --fields=name,version,status
wp plugin verify-checksums --all
```

Record active vs inactive vs must-use. A must-use plugin loads even when the
admin list looks empty.

## Conflict isolation

1. Reproduce with a specific URL/template.
2. Disable one plugin or switch theme in staging.
3. Clear relevant caches and retest.
4. Restore immediately after the test.

Do not disable security, payment, or authentication plugins on production
without owner approval and a rollback plan.

## Common failure patterns

| Pattern | Check |
|---|---|
| White screen/fatal after update | PHP log, plugin version, PHP compatibility |
| BOM before `<?php` | `grep -rIl $'\xef\xbb\xbf' wp-content --include='*.php'` |
| CSS/JS missing | enqueue handle, dependency, optimizer, 404 |
| Layout breaks only on some pages | conditional enqueue, body class, template |
| Admin works, front-end fails | theme/mu-plugin/front-end hook |
| Front-end works, admin fails | admin script, capability, REST/AJAX |
| Duplicate functionality | two plugins registering the same hook/route |

## Version drift

Compare local/staging/production:

- WordPress, PHP, plugin, theme versions
- must-use plugin file hashes
- active plugin set
- custom CSS/JS and options

Use slug/name as identity, not numeric IDs. Do not copy database rows blindly.

## Safe update protocol

- Backup files/database.
- Update one component at a time.
- Run smoke checks: home, article, archive, search, login, checkout, REST.
- Keep the previous version available for rollback.

## Verification

- Original symptom gone.
- No new PHP warnings/fatals.
- Key templates render with expected assets.
- Admin and front-end both pass.
