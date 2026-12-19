# WP Alt Text Auditor

A small WordPress plugin that finds image attachments missing alt text,
suggests editable alt text from each filename, and saves your reviewed
values in bulk. **Nothing is ever applied automatically.**

Built by [Manjeet Ahuja](https://manjeetahuja.online) — WordPress/PHP
developer and technical SEO specialist (Rajkot → Brisbane). Missing alt
text is the most common accessibility + image-SEO issue I find on client
and e-commerce sites, so I built the tool I kept wishing existed.

## What it does

**Media → Alt Text Auditor** lists every image whose
`_wp_attachment_image_alt` meta is missing or empty (50 per page), with:

- thumbnail, title, filename, and an edit-attachment link;
- a filename-based suggestion in an **editable** field —
  `steel-cabinet-handle-1200x800.jpg` → “Steel cabinet handle”,
  `IMG_20240101_kitchen_sink.webp` → “Kitchen sink”;
- a per-row checkbox to skip anything not ready to save.

Review, edit, save once. Empty fields are never saved, and only image
attachments are ever touched.

## Engineering notes

- **Security:** `upload_files` capability check on both the screen and
  the save handler, nonce verification (`check_admin_referer`),
  `sanitize_text_field()` on input, escaping (`esc_html` / `esc_attr` /
  `esc_url`) on output.
- **Structure:** suggestion logic lives in
  `includes/class-alt-text-suggester.php` as dependency-free PHP, so it
  is unit-testable without WordPress. Admin UI is a separate class.
- **i18n:** text domain `wp-alt-text-auditor`, all strings translatable.
- **Uninstall:** stores no options/tables; alt text itself is standard
  media data and is deliberately kept.

## Tests

```bash
php tests/test-suggester.php
```

18 cases covering dimensions, camera filenames (`IMG_…`, `DSC_…`,
WhatsApp `WA0012`), camelCase, URL-encoded names, hashes, version
markers, and title fallback. Exits non-zero on any failure.

## Install (local / staging)

Copy this folder into `wp-content/plugins/` and activate, or zip it and
use **Plugins → Add New → Upload Plugin**. Requires WordPress 6.0+,
PHP 7.4+.

## Roadmap

- Filter by “used in published content” vs. orphaned media
- Duplicate alt-text detection across the library
- CSV export of the audit for client reporting

Topics: `wordpress` `wordpress-plugin` `php` `accessibility` `seo`
