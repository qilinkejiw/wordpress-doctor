# External connectivity

Separate **inbound** (users/crawlers reaching the site) from **outbound**
(WordPress/plugins calling external services).

## Outbound matrix

| Service | Typical check |
|---|---|
| DNS | `getent hosts example.com`, `dig` |
| TLS | `openssl s_client -connect host:443 -servername host` |
| HTTP API | `curl -sS -o /dev/null -w '%{http_code} %{time_total}'` |
| WordPress.org updates | `wp core check-update`, plugin update check |
| WordPress.com/Jetpack | `wp jetpack status` (if installed) |
| Payment gateway | test mode callback/webhook, outbound IP allowlist |
| SMTP/mail | test send, SPF/DKIM/DMARC, provider logs |
| CDN/object storage | origin pull, signed URL, CORS |
| AI/API integrations | key presence (never print), quota, timeout, TLS |

## Common causes

- egress firewall/proxy blocks outbound HTTPS
- DNS resolution or IPv6 failure
- expired/incomplete TLS chain
- API key expired, rotated, or missing scopes
- rate limit/quota exceeded
- callback URL unreachable from provider
- signature/time skew
- plugin uses a hardcoded endpoint that is down

## Safety

- Do not print API keys, tokens, cookies, or Authorization headers.
- Use test mode/sandbox for payment and email.
- Do not change DNS/TLS/firewall/payment settings without owner approval.
- Treat a provider outage as external; provide retry/backoff and a status page.

## Verification

- Outbound request returns expected status within timeout.
- Provider dashboard shows successful callback/test.
- WordPress logs no new connection errors.
- The original user-visible symptom is gone.
