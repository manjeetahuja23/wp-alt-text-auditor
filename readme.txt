=== WP Alt Text Auditor ===
Contributors: manjeetahuja23
Tags: alt text, accessibility, seo, images, media library
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find image attachments missing alt text, review an editable filename-based suggestion for each, and save in bulk. Nothing is applied automatically.

== Description ==

Missing alt text hurts accessibility first and image SEO second. WP Alt Text Auditor adds a screen under **Media -> Alt Text Auditor** that lists every image attachment whose alt text is missing or empty.

For each image you get:

* A thumbnail, title, and filename, with a link to edit the attachment.
* A suggested alt text built from the filename (`steel-cabinet-handle-1200x800.jpg` becomes "Steel cabinet handle"), presented in an editable field.
* A checkbox so you can skip anything you do not want to save yet.

Review and edit every line, then save once. Suggestions are never written automatically, empty fields are never saved, and only image attachments are ever touched.

Built with WordPress coding standards in mind: capability checks (`upload_files`), nonce verification, sanitisation on input, escaping on output, and a translation-ready text domain (`wp-alt-text-auditor`). The filename-to-suggestion logic is dependency-free PHP with its own unit tests.

== Installation ==

1. Upload the `wp-alt-text-auditor` folder to `/wp-content/plugins/`, or install the zip via **Plugins -> Add New -> Upload Plugin**.
2. Activate the plugin.
3. Go to **Media -> Alt Text Auditor**.

== Frequently Asked Questions ==

= Does it write alt text automatically? =

No. Suggestions are pre-filled in editable fields only. Nothing is saved until you review the list and submit the form, and any row you untick is skipped.

= What counts as "missing" alt text? =

An image attachment with no `_wp_attachment_image_alt` meta, or with that meta saved as an empty string.

= Who can use it? =

Users with the `upload_files` capability (Authors and above by default). Saving is protected by a nonce.

= Does uninstalling remove my alt text? =

No. Alt text is standard media-library data and is kept. The plugin stores no options or tables of its own.

== Changelog ==

= 1.0.0 =
* Initial release: missing-alt audit screen under Media, filename-based editable suggestions, nonce- and capability-protected bulk save, pagination, i18n-ready.
