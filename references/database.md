# Database health

## Connectivity

```bash
wp db check
wp db query "SELECT VERSION()"
wp db query "SHOW FULL PROCESSLIST"
wp db query "SHOW GLOBAL STATUS LIKE 'Threads_connected'"
```

Do not print DB credentials. Redact host/user/password from reports.

## Common WordPress issues

| Area | Check |
|---|---|
| Slow queries | processlist, slow log, `LIKE '%...%'`, missing indexes |
| Autoload bloat | `wp option list --autoload=on --fields=option_name,size_bytes` |
| Transients | expired transient count/size |
| Revisions | revision count/size, retention policy |
| Orphan meta | postmeta/termmeta without parent objects |
| Duplicate slugs | same `post_name` in same post type |
| Table health | `wp db check`, overhead, engine, charset/collation |
| Cron backlog | due events, stuck `wp-cron.php`, system cron lock |

## Safe query rules

- Read-only by default: `SELECT`, `SHOW`, `EXPLAIN`.
- Never `DROP`, `TRUNCATE`, or unbounded `DELETE` on production.
- For writes, prefer WP APIs/WP-CLI; back up first.
- If SQL is unavoidable, flush object/page caches and run a consistency check after.
- Do not run `OPTIMIZE TABLE` during peak traffic; it can lock large tables.

## Search performance

`LIKE '%term%'` on `post_content` is a common cause of 504s. Prefer:

- title/excerpt/taxonomy search for front-end search
- a search index (Elasticsearch/OpenSearch) for large sites
- query logging and `EXPLAIN` before adding indexes

## Verification

- `wp db check` passes.
- Slow query no longer appears in processlist/slow log.
- Page/API response times return to baseline.
- No cache/DB inconsistency after any write.
