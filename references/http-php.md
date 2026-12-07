# HTTP and PHP/FPM failures

## Triage order

1. Is it DNS/TLS/edge or origin?
2. Is the web server returning its own error or proxying PHP-FPM?
3. Is PHP fatal, memory, timeout, or permission related?
4. Is the database/object cache unavailable?
5. Is a plugin/theme hook or a specific URL the trigger?

## Evidence

```bash
curl -sS -o /dev/null -D - --max-time 15 https://example.com/
curl -sS -o /dev/null -w 'code=%{http_code} ttfb=%{time_starttransfer} total=%{time_total}\n' https://example.com/
tail -n 100 /var/log/nginx/error.log
tail -n 100 /var/log/php*-fpm.log
journalctl -u php*-fpm --since '30 min ago'
df -h; free -m; uptime
ps -eo pid,etimes,pcpu,pmem,args | grep -E 'php-fpm|wp-cron' | grep -v grep
```

## Common causes

| Symptom | Check |
|---|---|
| 502/503 | FPM socket/port, pool exhausted, worker crash, permissions |
| 504 | `fastcgi_read_timeout`, slow PHP/DB, cron pileup, external API timeout |
| 500 | PHP fatal, memory limit, missing file, bad plugin/theme, disk full |
| White screen | `WP_DEBUG`, fatal log, memory, opcache stale |
| Random 500s | disk/inode, permissions, Redis/DB intermittent, opcache, race |
| 508/429 | rate limits/WAF/CDN, not WordPress |

## PHP/FPM checks

- `pm.max_children`, `pm.max_requests`, `request_terminate_timeout`
- `memory_limit`, `max_execution_time`, `post_max_size`, `upload_max_filesize`
- opcache enabled, memory, validate timestamps, stale files
- FPM pool user/group vs file ownership
- disk/inode exhaustion and log growth

## Safe mitigations

- Increase timeout only after finding why the request is slow.
- Reload FPM/opcache after code changes; do not assume file mtime is enough.
- Isolate plugins/themes in staging or with a temporary must-use filter.
- Never disable security controls globally to “test”.

## Verification

- Same URL returns expected status/TTFB repeatedly.
- Error log has no new fatal/timeout entries.
- A known slow endpoint is measured before/after.
