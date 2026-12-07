---
name: wordpress-doctor
description: |-
  Diagnose and safely repair WordPress site health across HTTP/PHP, database,
  cache/CDN, plugins/themes, security/bots, external connectivity,
  sync/migration, SEO/indexing, analytics, WooCommerce, and multisite. Use when
  a WordPress site is down, slow, inconsistent between environments, missing
  content or images, failing third-party integrations, or showing suspicious
  traffic or indexing. Read-only first; repairs require explicit approval,
  backup, rollback, and verification. Not for plugin/theme development, content
  writing, bulk content import, or SEO content strategy.
metadata:
  short-description: Diagnose WordPress site health and safely triage failures
---

# WordPress Doctor

Diagnose WordPress without guessing. Start read-only, collect evidence, classify
the failing layer, and repair only with explicit approval and a verification step.

## Scope

Use for:

- Site down, 500/502/503/504, login or checkout failures
- Slow pages, TTFB/Core Web Vitals, PHP-FPM, database, Redis/object cache, CDN
- Plugin/theme conflicts, fatal errors, BOM, enqueue and asset problems
- Missing images/content, broken uploads, invalid attachment or term metadata
- Local vs staging vs production inconsistency
- External connectivity: WordPress.org, WordPress.com/Jetpack, payments, SMTP, APIs
- Sync/migration: IDs, URLs, meta, attachments, serialized data, cache
- SEO/indexing: robots, canonical, sitemap, noindex, thin archives, crawl budget
- Analytics/crawl: PV/UV, bot vs human, search-engine crawl, referral sources
- WooCommerce checkout/orders/HPOS/webhooks; multisite network/subsite issues

Do not use for:

- Plugin/theme development or code review
- Writing, rewriting, importing, or bulk publishing content
- SEO content strategy or keyword research
- Whole-database migrations or destructive database surgery

## Operating rules

1. **Read-only first.** Inspect before changing anything. Default to diagnosis.
2. **Evidence over intuition.** Every finding needs a command, URL, log line,
   version, or measured value. Mark unverified claims as hypotheses.
3. **One layer at a time.** Edge/CDN -> web server -> PHP/FPM -> WordPress ->
   database -> object cache -> plugins/theme -> browser/assets -> external.
4. **Never print secrets.** Redact passwords, API keys, cookies, auth headers,
   customer data, and full IP addresses in reports.
5. **Production writes need approval.** Require a backup or snapshot, a rollback
   plan, and a concrete verification command before any mutation.
6. **Smallest safe change.** Prefer WP-CLI/WP APIs over direct SQL; one change
   at a time; record exactly what changed.
7. **Know when to stop.** Stop and report if evidence is inconclusive, the fix
   is destructive, access is missing, or the change could affect payments,
   authentication, DNS, TLS, or customer data.

## Quick start

From the skill directory:

```bash
# Fast inventory + basic health (read-only)
bash scripts/wp-doctor-scan.sh /path/to/wordpress

# Include slower checks such as `wp db check`
WP_DOCTOR_DEEP=1 bash scripts/wp-doctor-scan.sh /path/to/wordpress

# WordPress-level inventory (read-only)
wp eval-file scripts/wp-doctor-collect.php --path=/path/to/wordpress

# Internal consistency checks (read-only)
wp eval-file scripts/wp-doctor-integrity.php --path=/path/to/wordpress

# Crawl/bot/PV/UV summary from an access log
python3 scripts/wp-crawl-audit.py \
  --log /var/log/nginx/access.log \
  --site-host example.com
```

Pass `--allow-root` or set `WP_CLI_FLAGS` when required by the host. Do not add
site-specific paths, domains, IDs, or credentials to this skill.

## Workflow

1. **Define the symptom and scope.** One URL, template, section, or whole site?
   Local, staging, production, or a comparison?
2. **Detect the environment.** WordPress/PHP/DB versions, web server, theme type,
   plugins, caches, CDN, WP-CLI/SSH/DB/log access, multisite, WooCommerce.
3. **Capture a baseline.** HTTP status, TTFB, redirects, canonical, robots,
   response headers, recent errors, cache state, disk/memory, cron count.
4. **Localize the layer.** Use the symptom routing table below; do not tune SEO
   before confirming the page can render and be indexed.
5. **Form 1-3 hypotheses.** For each, state evidence, confidence, and the command
   that would confirm or reject it.
6. **Repair only with approval.** Back up, use staging/dry-run where possible,
   change the smallest surface, and keep a rollback path.
7. **Verify and report.** Re-run the same checks, compare before/after, and state
   residual risk. A fix without verification is not complete.

## Site profile

Build a non-secret profile before choosing commands. Detect, do not assume:

```text
environment: local | staging | production
wordpress: version, multisite, home/site URL, permalink structure
php: version, FPM/CLI, memory limit, opcache, max execution time
web: nginx | apache | litespeed | managed host | container
database: mysql | mariadb, version, size, table prefix
theme: block | classic | hybrid, parent/child
plugins: active, must-use, versions, known conflicts
cache: page cache, object cache, CDN, asset optimizer, opcache
commerce: WooCommerce, HPOS, payment gateways, webhooks
observability: access/error logs, uptime, APM, GSC/Bing/Baidu, analytics
access: WP-CLI, SSH, DB, logs, hosting panel, CDN
```

If a capability is missing, use a fallback: `wp` -> REST/admin/exported data ->
user-provided files/screenshots. State the limitation in the report.

## Symptom routing

| Symptom | Read first |
|---|---|
| 500/502/503/504, PHP fatal, white screen | `references/http-php.md`, `references/database.md` |
| Slow pages, high TTFB, CPU/memory, 504 under load | `references/http-php.md`, `references/cache.md` |
| CSS/JS/images missing, layout differs, stale assets | `references/cache.md`, `references/plugins-themes.md` |
| Local vs staging vs production differs | `references/sync-migration.md`, `references/cache.md` |
| External API, Jetpack, payment, SMTP, CDN failure | `references/external-connectivity.md` |
| Suspicious traffic, 404/429/5xx, bot flood | `references/security-bots.md`, `references/analytics-crawl.md` |
| PV/UV, referrers, crawl volume, search traffic | `references/analytics-crawl.md` |
| Canonical, robots, sitemap, noindex, thin pages | `references/seo-indexing.md` |
| Checkout, orders, HPOS, payment webhook | `references/woocommerce.md` |
| Network/subsite, domain mapping, shared uploads | `references/multisite.md` |
| Unknown or multi-symptom incident | `references/discovery.md`, `references/incident-response.md` |

## Severity and confidence

| Severity | Meaning | Examples |
|---|---|---|
| S0 critical | Site unusable or data/security at risk | outage, DB/Redis down, checkout/login broken, expired TLS, disk full |
| S1 high | Large traffic/revenue/indexing impact | widespread 5xx, broken cache, indexing blocked, sync corruption |
| S2 medium | Material but bounded | partial template failure, slow template, thin archives, wrong metadata |
| S3 low | Polish/hygiene | minor warnings, cosmetic metadata, non-critical 404s |

Confidence: `confirmed` (reproduced), `likely` (strong evidence, not reproduced),
`needs validation` (hypothesis).

## Repair protocol

Before a production write:

- Snapshot/backup the files and database; record the backup location.
- Prefer staging or a dry run; export the affected rows/settings.
- Make one change; avoid combining plugin updates, SQL changes, and cache purges.
- Record the exact command and expected effect.
- Verify with concrete assertions: HTTP status, page text, image/file existence,
  DB/meta values, logs, cache headers, and the original symptom.
- Keep a rollback command or restore path. If rollback is not possible, do not
  proceed without explicit risk acceptance.

If direct SQL is unavoidable, follow it with cache invalidation and a consistency
check. Never use `DROP`, `TRUNCATE`, or unbounded `DELETE` on production.

## Report format

Use `references/report-template.md`. Minimum per finding:

| Field | Content |
|---|---|
| Finding | What is wrong or at risk |
| Evidence | URL, command, log line, version, measurement, timestamp |
| Scope | Template, URL count, environment, users/orders affected |
| Severity | S0-S3 |
| Confidence | confirmed / likely / needs validation |
| Fix | Exact change and preconditions |
| Verification | Command/assertion that proves the fix |
| Rollback | Restore/snapshot/revert path |

## Known false positives

- Raw access-log PV is inflated by bots, scanners, prefetch, and cache warmers.
  Cross-check with JS analytics and search-engine data.
- A fake User-Agent can contain `Googlebot`, `Baiduspider`, or `bingbot`.
  Verify UA plus IP/ASN and behavior, not UA alone.
- External links returning 403/429/timeouts are not necessarily dead.
- Truncated or scanner-generated 404 URLs are not automatically broken internal links.
- A cache-directory error can be transient after purge; verify existence and permissions.
- CDN/edge cache and origin cache can disagree; compare headers and purge both.
- Intentional `noindex` on paid/private pages is not a bug; sitemap consistency may still be.
- `wp-cron` events appearing overdue may be expected on low-traffic sites; use system cron.
- A PHP change may not take effect until FPM/opcache is reloaded.
- `Vary`/`Accept-Encoding` can split caches; verify the exact variant served.

## References

- `references/discovery.md` - inventory, capability detection, environment profile
- `references/http-php.md` - 5xx, PHP/FPM, disk, permissions, timeouts
- `references/database.md` - connectivity, slow queries, tables, autoload, integrity
- `references/cache.md` - page/object cache, CDN, opcache, purge and verification
- `references/plugins-themes.md` - conflicts, BOM, enqueue, version drift
- `references/security-bots.md` - bot classification, WAF, scans, login, hidden text
- `references/external-connectivity.md` - outbound/inbound, APIs, Jetpack, payment, SMTP
- `references/sync-migration.md` - IDs, URLs, meta, attachments, serialized data
- `references/seo-indexing.md` - robots, canonical, sitemap, noindex, crawl quality
- `references/analytics-crawl.md` - PV/UV definitions, logs, GSC/Bing/Baidu, sources
- `references/woocommerce.md` - HPOS, checkout, payments, orders, webhooks
- `references/multisite.md` - network/subsite, domain mapping, uploads, cache
- `references/incident-response.md` - severity, containment, rollback, postmortem
- `references/report-template.md` - finding/report template

## Scripts

- `scripts/wp-doctor-scan.sh` - read-only host/WordPress/HTTP/log inventory
- `scripts/wp-doctor-collect.php` - WP-CLI JSON/key-value inventory
- `scripts/wp-doctor-integrity.php` - internal consistency checks
- `scripts/wp-crawl-audit.py` - access-log bot/PV/UV/path/status summary

Scripts must remain safe by default: no writes, no secrets, no destructive SQL,
no mass search-replace. Optional deep checks should require an explicit flag.
