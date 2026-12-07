# Sync and migration

## Principles

- Source and target are different sites: IDs, URLs, users, salts, and options differ.
- Prefer export/import or WP-CLI over copying database tables.
- Never overwrite the target wholesale unless the user explicitly requests it.
- Keep target-only content unless deletion is explicitly approved.
- Record a rollback manifest for every changed object.

## What must be mapped

| Object | Risk |
|---|---|
| Post/page/product ID | relations, menus, page-on-front, shop page |
| Term ID | hierarchy, term meta, primary category |
| Attachment ID | featured images, term thumbnails, galleries |
| User ID | authors, orders, memberships |
| URL/domain | content, meta, options, serialized data |
| Serialized data | length changes break PHP serialization |
| Options | `home`, `siteurl`, rewrite, cron, licenses |
| Custom meta | IDs, JSON, base64, references |

## Safe URL replacement

- Back up first.
- Use `wp search-replace` with `--dry-run`, then `--precise` where needed.
- Search for both absolute and protocol-relative URLs.
- Check serialized data and JSON.
- Replace old hosts only where intended; do not rewrite third-party links.

## Attachments

- Verify file exists in uploads.
- Verify `_wp_attached_file`, metadata sizes, and `_thumbnail_id`.
- Reuse existing attachments by file path/hash where possible.
- Regenerate thumbnails only after backup.

## Verification

- Counts: source vs target posts/categories/tags/media.
- Content: hashes or normalized text comparison.
- Images: referenced uploads exist and return 200.
- Meta: primary category, template, access/paid flags, SEO fields.
- Front-end: home, article, archive, search, product, checkout.
- Caches: object/page/CDN purged and rechecked.
