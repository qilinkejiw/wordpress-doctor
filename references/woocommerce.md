# WooCommerce

## Inventory

```bash
wp plugin is-active woocommerce && wp wc --version
wp option get woocommerce_custom_orders_table_enabled
wp wc order list --fields=id,status,total,date_created --per_page=5
wp cron event list --fields=hook,next_run_relative | grep -i wc
```

## Critical paths

- product page loads, variations select, price updates
- add-to-cart, cart totals, checkout, payment redirect/webhook
- order status transitions, emails, downloads
- HPOS sync and order attribution
- tax/shipping/currency

## Common issues

| Symptom | Check |
|---|---|
| Checkout fails | payment gateway logs, webhook URL, nonce/session, cart fragments |
| Orders missing | HPOS vs posts table, sync status, cron, DB |
| Price/stock wrong | variation data, cache, object cache, lookup tables |
| Emails missing | SMTP, MailPoet/email plugin, spam, cron |
| Product images wrong | attachment metadata, term thumbnails, CDN |
| Slow shop | query count, object cache, image sizes, filters |

## Safety

- Use test mode/sandbox for payment tests.
- Do not modify orders/payments directly in the database.
- Back up before HPOS sync or plugin changes.
- Verify both admin and customer views.

## Verification

- Test product -> cart -> checkout -> payment callback -> order status.
- Confirmation email and download link work.
- No PHP errors in WooCommerce/fatal logs.
- Order appears in the expected table (HPOS or posts).
