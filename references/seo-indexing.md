# SEO and indexing health

This is diagnosis, not content strategy. Pair with an SEO skill for keyword/content work.

## Crawl and index

```bash
curl -sS https://example.com/robots.txt
curl -sS https://example.com/sitemap_index.xml
curl -sS -o /dev/null -w '%{http_code} %{redirect_url}\n' https://example.com/example-page/
curl -sS https://example.com/example-page/ | grep -Ei '<title>|canonical|robots|hreflang'
```

Check:

- robots.txt blocks CSS/JS/images or important paths
- no accidental `noindex` on money pages/templates
- canonical self-references and agrees with sitemap/internal links
- sitemap contains canonical, indexable, 200 URLs
- pagination has next/prev and a deliberate index policy
- search/filter/facet pages have a deliberate policy
- thin archives and empty categories are not indexed
- hreflang is reciprocal and self-referencing
- structured data matches visible content

## Common false positives

- `noindex` on paid/private/legal pages may be intentional.
- A sitemap may intentionally exclude noindex URLs; verify rather than assume.
- Canonical can point to a redirect; that is a signal conflict, not always a bug.
- Search-engine data is delayed; do not judge from one day.

## Performance and page experience

- TTFB, LCP, CLS, INP (field data preferred)
- render-blocking CSS/JS, oversized images, font loading
- mobile viewport, tap targets, intrusive interstitials
- HTTPS/HSTS/mixed content

## Verification

- URL is 200, indexable, self-canonical, and in the sitemap.
- Rendered content matches raw HTML for primary text/links.
- GSC/Bing/Baidu show the expected crawl/index status after a reasonable delay.
