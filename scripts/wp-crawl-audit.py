#!/usr/bin/env python3
"""Read-only access-log audit: human PV/UV/sessions, bots, status, sources.

Works with common combined logs and logs that append rt=.../urt=...
No network access, no writes, no secrets. IPs are reported as prefixes only.
"""
import argparse
import datetime as dt
import glob
import gzip
import hashlib
import json
import re
import sys
from collections import Counter, defaultdict

LINE_RE = re.compile(
    r'^(\S+) \S+ \S+ \[([^\]]+)\] "(\S+) (\S+) [^"]*" (\d{3}) (\S+) "([^"]*)" "([^"]*)"'
)
BOT_RE = re.compile(
    r"(bot|spider|crawl|slurp|archiver|facebookexternalhit|embedly|quora link preview|"
    r"pinterest|vkShare|W3C_Validator|redditbot|Applebot|Baiduspider|Yandex|Sogou|"
    r"bytespider|petalbot|GPTBot|ChatGPT|ClaudeBot|anthropic|GoogleOther|"
    r"Google-InspectionTool|bingpreview|python-requests|python-urllib|curl|wget|"
    r"httpclient|go-http-client|java/|libwww|scrapy|headless|lighthouse|pagespeed|"
    r"gtmetrix|pingdom|uptime|monitor|semrush|ahrefs|mj12|dotbot|ccbot|dataforseo|"
    r"serpstat|screaming frog|phantom|selenium|playwright|siteaudit|nmap|masscan|"
    r"censys|shodan|zgrab|expanse|internet-measurement)", re.I
)
STATIC_RE = re.compile(
    r"\.(css|js|jpg|jpeg|png|gif|webp|svg|ico|woff2?|ttf|otf|eot|mp4|webm|"
    r"pdf|zip|gz|json|xml|txt|map)$", re.I
)
EXCLUDE_PREFIX = (
    "/wp-admin", "/wp-login", "/wp-json", "/xmlrpc", "/feed", "/sitemap",
    "/robots.txt", "/favicon.ico", "/wp-cron", "/cart", "/checkout",
    "/my-account", "/wc-api", "/wp-content", "/wp-includes", "/wp-activate",
    "/wp-signup", "/comments/",
)


def open_log(path):
    if path.endswith(".gz"):
        return gzip.open(path, "rt", encoding="utf-8", errors="replace")
    return open(path, "r", encoding="utf-8", errors="replace")


def ip_prefix(ip):
    if ":" in ip:
        return ":".join(ip.split(":")[:3]) + "::/48"
    parts = ip.split(".")
    return ".".join(parts[:3]) + ".x"


def device(ua):
    if re.search(r"iPad|Tablet|PlayBook|Silk", ua, re.I):
        return "tablet"
    if re.search(r"Mobile|Android|iPhone|iPod|Windows Phone|BlackBerry|Opera Mini", ua, re.I):
        return "mobile"
    return "desktop"


def browser(ua):
    for name, pat in (
        ("Edge", r"Edg/|Edge/"),
        ("Chrome", r"Chrome/|CriOS/"),
        ("Firefox", r"Firefox/|FxiOS/"),
        ("Safari", r"Safari/"),
        ("WeChat", r"MicroMessenger"),
        ("QQBrowser", r"QQBrowser"),
        ("UC", r"UCBrowser"),
        ("Opera", r"OPR/|Opera"),
    ):
        if re.search(pat, ua):
            return name
    return "other"


def os_name(ua):
    for name, pat in (
        ("iOS", r"iPhone|iPad|iPod"),
        ("Android", r"Android"),
        ("Windows", r"Windows"),
        ("macOS", r"Macintosh|Mac OS X"),
        ("Linux", r"Linux"),
    ):
        if re.search(pat, ua):
            return name
    return "other"


def ref_domain(ref, site_host):
    if not ref or ref == "-":
        return "direct"
    m = re.match(r"https?://([^/]+)", ref, re.I)
    if not m:
        return "other"
    host = re.sub(r"^www\.", "", m.group(1).lower())
    if site_host and (host == site_host or host.endswith("." + site_host)):
        return "internal"
    for name, pat in (
        ("Google", r"google\."),
        ("Baidu", r"baidu\."),
        ("Bing", r"bing\."),
        ("Sogou", r"sogou\."),
        ("360", r"so\.com|360\.cn"),
        ("Shenma", r"sm\.cn"),
        ("Yandex", r"yandex\."),
        ("DuckDuckGo", r"duckduckgo\."),
        ("Zhihu", r"zhihu\."),
        ("CSDN", r"csdn\."),
        ("Juejin", r"juejin\."),
        ("WeChat", r"weixin|wechat"),
    ):
        if re.search(pat, host):
            return name
    return host


def pct(values, p):
    if not values:
        return 0
    values = sorted(values)
    i = min(len(values) - 1, int(round((p / 100) * (len(values) - 1))))
    return values[i]


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--log", action="append", required=True,
                    help="access log path or glob; repeatable; .gz supported")
    ap.add_argument("--site-host", default="",
                    help="site host for internal referrer classification, e.g. example.com")
    ap.add_argument("--days", type=int, default=10, help="window in days (0 = all)")
    ap.add_argument("--top", type=int, default=15, help="top rows in each section")
    ap.add_argument("--include-assets", action="store_true",
                    help="include static assets in human pageview counts")
    ap.add_argument("--exclude", action="append", default=[],
                    help="regex of paths to exclude; repeatable")
    ap.add_argument("--json", action="store_true", help="JSON output")
    args = ap.parse_args()
    exclude_res = [re.compile(x) for x in args.exclude]

    now = dt.datetime.now(dt.timezone.utc)
    start = None if args.days == 0 else now - dt.timedelta(days=args.days)
    site_host = re.sub(r"^www\.", "", args.site_host.lower()) if args.site_host else ""

    files = []
    for item in args.log:
        files.extend(glob.glob(item))
    files = sorted(set(files))
    if not files:
        print("no log files matched", file=sys.stderr)
        return 2

    daily = defaultdict(lambda: {"requests": 0, "pv": 0, "bots": 0, "bytes": 0,
                                 "visitors": set(), "status": Counter()})
    pv_events = []
    bots = Counter()
    top_pages = Counter()
    refs = Counter()
    devices = Counter()
    browsers = Counter()
    oses = Counter()
    status_all = Counter()
    top_404 = Counter()
    ip_pv = Counter()
    human_redirects = Counter()
    rt_values = []

    for path in files:
        try:
            fh = open_log(path)
        except OSError:
            continue
        for line in fh:
            m = LINE_RE.match(line)
            if not m:
                continue
            ip, ts, method, raw_path, status, size, ref, ua = m.groups()
            try:
                when = dt.datetime.strptime(ts, "%d/%b/%Y:%H:%M:%S %z")
            except ValueError:
                continue
            if start and when < start:
                continue
            path_only = raw_path.split("?", 1)[0]
            day = when.strftime("%Y-%m-%d")
            d = daily[day]
            d["requests"] += 1
            d["status"][status] += 1
            status_all[status] += 1
            try:
                size_i = int(size)
            except ValueError:
                size_i = 0
            if status == "404":
                top_404[path_only] += 1
            is_bot = (not ua or ua == "-" or BOT_RE.search(ua))
            if is_bot:
                d["bots"] += 1
                bots[ua] += 1
                continue
            if method not in ("GET", "HEAD") or status not in ("200", "301", "302"):
                continue
            if status in ("301", "302"):
                human_redirects[status] += 1
                continue
            if any(path_only.startswith(p) or p in raw_path for p in EXCLUDE_PREFIX):
                # --include-assets should still be able to inspect /wp-content files.
                if not (args.include_assets and path_only.startswith("/wp-content")):
                    continue
            if any(r.search(path_only) for r in exclude_res):
                continue
            if not args.include_assets and STATIC_RE.search(path_only):
                continue
            visitor = hashlib.sha1((ip + "|" + ua).encode()).hexdigest()[:16]
            d["pv"] += 1
            d["bytes"] += size_i
            d["visitors"].add(visitor)
            pv_events.append((when, visitor, path_only, ref, ua))
            top_pages[path_only] += 1
            refs[ref_domain(ref, site_host)] += 1
            devices[device(ua)] += 1
            browsers[browser(ua)] += 1
            oses[os_name(ua)] += 1
            ip_pv[ip_prefix(ip)] += 1
            rt = re.search(r"(?:^|\s)rt=([\d.]+)", line)
            if rt:
                try:
                    rt_values.append(float(rt.group(1)))
                except ValueError:
                    pass
        fh.close()

    by_visitor = defaultdict(list)
    for when, visitor, path, ref, ua in pv_events:
        by_visitor[visitor].append(when)
    sessions = 0
    bounce = 0
    for _, times in by_visitor.items():
        times.sort()
        count = 1
        prev = times[0]
        for t in times[1:]:
            if (t - prev).total_seconds() > 1800:
                sessions += 1
                bounce += 1 if count == 1 else 0
                count = 1
            else:
                count += 1
            prev = t
        sessions += 1
        bounce += 1 if count == 1 else 0

    total_pv = sum(d["pv"] for d in daily.values())
    total_visitors = len(by_visitor)
    total_bytes = sum(d["bytes"] for d in daily.values())
    out = {
        "range": {
            "start": start.isoformat() if start else "all",
            "end": now.isoformat(),
            "days": args.days,
            "files": len(files),
        },
        "summary": {
            "requests": sum(d["requests"] for d in daily.values()),
            "human_pv": total_pv,
            "human_uv": total_visitors,
            "sessions": sessions,
            "pages_per_session": round(total_pv / sessions, 2) if sessions else 0,
            "bounce_rate": round(bounce / sessions * 100, 1) if sessions else 0,
            "bot_requests": sum(d["bots"] for d in daily.values()),
            "human_redirects": dict(human_redirects),
            "human_bytes_mb": round(total_bytes / 1024 / 1024, 1),
            "ttfb_ms_p50": round(pct(rt_values, 50) * 1000),
            "ttfb_ms_p95": round(pct(rt_values, 95) * 1000),
        },
        "daily": {
            day: {
                "requests": d["requests"],
                "human_pv": d["pv"],
                "human_uv": len(d["visitors"]),
                "bots": d["bots"],
                "status": dict(d["status"]),
            }
            for day, d in sorted(daily.items())
        },
        "top_pages": top_pages.most_common(args.top),
        "referrers": refs.most_common(args.top),
        "devices": dict(devices),
        "browsers": dict(browsers.most_common(args.top)),
        "os": dict(oses.most_common(args.top)),
        "status": dict(status_all.most_common(args.top)),
        "top_404": top_404.most_common(args.top),
        "bot_uas": [(ua[:160], n) for ua, n in bots.most_common(args.top)],
        "ip_prefixes": ip_pv.most_common(args.top),
    }

    if args.json:
        print(json.dumps(out, ensure_ascii=False, indent=2))
        return 0

    s = out["summary"]
    print(f"files={out['range']['files']} requests={s['requests']} "
          f"human_pv={s['human_pv']} human_uv={s['human_uv']} "
          f"sessions={s['sessions']} bounce={s['bounce_rate']}% "
          f"bots={s['bot_requests']}")
    print("\nDAILY")
    for day, d in out["daily"].items():
        print(day, d["requests"], d["human_pv"], d["human_uv"], d["bots"])
    print("\nTOP_PAGES")
    for p, n in out["top_pages"]:
        print(n, p)
    print("\nREFERRERS")
    for r, n in out["referrers"]:
        print(n, r)
    print("\nSTATUS", out["status"])
    print("DEVICES", out["devices"])
    print("HUMAN_TTFB_MS", s["ttfb_ms_p50"], s["ttfb_ms_p95"])
    print("\nBOT_UAS")
    for ua, n in out["bot_uas"]:
        print(n, ua)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
