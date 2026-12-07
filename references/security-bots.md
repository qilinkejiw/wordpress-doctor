# Security and bot traffic

## Triage

Distinguish:

- legitimate search crawlers
- AI/SEO/scraper bots
- vulnerability scanners
- fake crawler User-Agents
- real users behind shared IPs/proxies

Never decide from User-Agent alone.

## Evidence

```bash
awk '{print $1}' access.log | sort | uniq -c | sort -rn | head
awk -F'"' '{print $6}' access.log | sort | uniq -c | sort -rn | head
awk '{print $9}' access.log | sort | uniq -c | sort -rn
```

Check:

- UA + IP/ASN + reverse DNS (when available)
- request rate per IP/session
- path patterns (`.env`, `.git`, `/wp-settings.php`, `/xmlrpc.php`, scanners)
- status mix (`200/301/403/404/429/444/5xx`)
- referrer behavior and request timing

## Controls

- WAF/rate limits at edge or web server
- block only after confirming false-positive risk
- protect login with rate limit/2FA
- disable XML-RPC if unused
- restrict REST/AJAX where appropriate
- hotlink protection for media
- file permissions and upload PHP execution disabled

## Hidden text / watermark

Zero-width characters or hidden spans can be anti-piracy watermarks, but may be
viewed as hidden text. Check whether they are empty, whether they affect legal
pages, and whether they are necessary. Do not remove blindly without owner input.

## Verification

- Legitimate crawler/user samples still get expected responses.
- Blocked traffic does not include payment/login/API callbacks.
- 404/429/5xx rates return to baseline.
- No new lockouts or checkout failures.
