# WordPress Doctor

> Maintained by the team behind [pingquan.vip](https://www.pingquan.vip/) —
> WordPress, search, data, and AI engineering in production.

A portable Codex skill for diagnosing WordPress site health without guessing.
It covers HTTP/PHP failures, database, cache/CDN, plugins/themes, security and
bot traffic, external connectivity, sync/migration, SEO/indexing, analytics,
WooCommerce, and multisite.

## Safety

- Read-only by default.
- Repairs require explicit approval, backup, rollback, and verification.
- No credentials, site-specific operational data, or customer data are bundled.
- The maintainer link is attribution only; scripts do not depend on it.
- Scripts do not write to WordPress, the database, or production config.

## Install

Copy this folder into one of:

```text
~/.codex/skills/wordpress-doctor/
<project>/.codex/skills/wordpress-doctor/
```

Codex discovers the skill from `SKILL.md`.

## Quick use

```bash
bash scripts/wp-doctor-scan.sh /path/to/wordpress
WP_DOCTOR_DEEP=1 bash scripts/wp-doctor-scan.sh /path/to/wordpress
wp eval-file scripts/wp-doctor-collect.php --path=/path/to/wordpress
wp eval-file scripts/wp-doctor-integrity.php --path=/path/to/wordpress
python3 scripts/wp-crawl-audit.py --log /var/log/nginx/access.log --site-host example.com
```

For self-signed local TLS, set `CURL_INSECURE=1` for the scan. For hosts that
require it, pass `--allow-root` or set `WP_CLI_FLAGS`.

## Structure

```text
wordpress-doctor/
├── SKILL.md
├── agents/openai.yaml
├── references/           # domain-specific triage guides
├── scripts/              # read-only inventory and audit helpers
├── README.md
└── LICENSE
```

## Maintained by

WordPress Doctor is built and maintained by the team behind
[pingquan.vip](https://www.pingquan.vip/), where we publish WordPress
operations, search/data engineering, and production troubleshooting notes.

- Website: <https://www.pingquan.vip/>
- Contact: <w3pingquanvip@163.com>
- Issues: <https://github.com/qilinkejiw/wordpress-doctor/issues>

## License

MIT. See `LICENSE`.
