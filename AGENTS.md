# OMS Coupon

Use the repository's Docker Compose stack to exercise the plugin in WordPress and MariaDB from the existing checkout. Use the WordPress image version in the Dockerfile for repeatable browser checks.

## Compatibility and releases

- Keep `Tested up to` in `readme.txt` only. Verify the relevant workflows on the WordPress branch before updating the value. The WordPress.org importer prefers a valid `Tested up to` PHP header over the readme. Publishing a readme alone cannot override a PHP header already shipped in the stable tag.
- For releases, use the same plugin version in the `Version` header and `COUPON_VERSION` in `coupon.php`, the `Stable tag` and new changelog entry in `readme.txt`, the translation catalog metadata, and the Git tag. Keep historical changelog entries intact. Recompile the bundled MO files when updating the PO catalogs.
- A release with PHP, CSS or JavaScript changes needs a new numeric Git tag and a published GitHub release to trigger the full WordPress.org workflow. Use the manual compatibility workflow for tested readme updates once the published PHP header is clear.
- Test creation, shortcode rendering, saving, and copying in desktop and mobile layouts. Check Chromium, Firefox, and WebKit in light and dark modes, including system and theme overrides when applicable.
- After deployment, check the WordPress.org stable tag readme and PHP header, then verify the public Plugin Directory page or API. Report any difference between the deployed files and the public metadata.
