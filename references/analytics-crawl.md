# Analytics, PV/UV, and crawl volume

There is no single source of truth. Use at least two:

| Source | Best for | Limitation |
|---|---|---|
| JS analytics | real browsers, sessions, sources | adblock/DNT, JS crawlers |
| Access logs | all requests, bots, status codes | no JS, IP/UA spoofing |
| GSC/Bing/Baidu | official crawl/query data | delayed, search-only |
| CDN/host analytics | edge traffic | may include bots |

## Definitions

- **PV**: page views (HTML page requests, not assets/API).
- **UV**: distinct visitor (JS visitor ID preferred; IP+UA fallback).
- **Session**: activity grouped by a 30-minute inactivity gap.
- **Crawl hit**: request from a verified search-engine crawler (UA + IP/behavior).

For log-based PV, count only `200` HTML responses. Report `301/302` as redirects,
not pageviews, and exclude assets unless the report explicitly asks for bandwidth.

## Bot filtering

Start with UA patterns, then verify:

- known bot/crawler/AI/scanner strings
- IP/ASN and reverse DNS for major crawlers
- request rate and path patterns
- status mix and referrer behavior
- static assets excluded from PV

Do not use raw log PV as human traffic. A site can have 100x more bot requests
than human pageviews.

## Sources

- Search: Google, Bing, Baidu, Sogou, 360, Yandex
- Social/referral: WeChat, Zhihu, CSDN, Juejin, forums
- Direct: may include bots, bookmarks, apps
- Internal: navigation within the site

## Safe defaults

- Redact full IPs; use prefixes/hashes.
- Respect robots/terms and rate limits.
- Do not claim causality from one day or one source.
- State the measurement window and filters.

## Verification

- Totals reconcile: HTML page requests = human PV + bot PV + excluded.
- A known bot UA is not counted as human.
- Search referrals match webmaster data directionally.
