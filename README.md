# Lowcountry Stock: custom WordPress theme

Classic (PHP) WooCommerce theme for **Lowcountry Stock**, a stock photo and video marketplace for Kathleen Stetter (Lowcountry Tide Photography). The theme files live at the **repository root**. It covers the full build scope from the Notion SoW: the upload pipeline, the stock-site front end, licensing, checkout and delivery, and the admin workflow.

**Goal:** Kathleen uploads a finished photo or video once, fills in a short checklist, and the asset is for sale with watermarked previews, two license tiers, and protected, verified downloads. The admin side has to stay simple enough for a non-technical owner (or a future assistant).

## Dependencies

| Dependency | Notes |
|---|---|
| WordPress 7.1.5 | Updated 12/29/26 |
| PHP 8.4 | Updated 12/29/26 |
| WooCommerce 8.5+ | Required. Without it the theme shows an admin notice and the catalog, licensing, checkout, and downloads modules don't load (`functions.php`) |
| Cloudinary account | Stores masters and generates previews. Plan file-size limits matter for large video (see "Still needed") |
| A WooCommerce payment gateway | e.g. WooPayments or Stripe |
| Google Fonts | Fraunces + Inter, loaded in `inc/setup.php` |

There is **no build step**: no npm, Composer, or bundler. CSS and JS in `assets/` are hand-written and served as-is, so don't add a `dist/` folder or compiled files.

## Environments

- **Staging:** Flywheel, `https://lowcountrystock.flywheelsites.com` (wp-admin at `/wp-admin`). Kathleen tests here with her own `kathleen` login.
- Never commit credentials. Cloudinary keys go in `wp-config.php` on each server (see Install).

## Install

1. WordPress 6.4+, PHP 7.4+ (8.2 recommended), **WooCommerce 8.5+** active.
2. Copy the repository contents (everything except `.git`) into `wp-content/themes/lowcountry-stock/` and activate it. Activation:
   - creates the launch categories: Marsh, Beach, Downtown / Historic, Wildlife, Waterways, Landscapes
   - seeds the filter terms (media type, orientation, resolution, drone)
   - creates **draft** pages (License Terms, FAQ, About, Contact). Nothing unapproved goes public.
   - enables guest checkout plus optional accounts, and sets default sort to Newest
   - adds an **Asset Manager** role for a future VA or assistant
3. Add the Cloudinary credentials to `wp-config.php` (recommended), above `/* That's all, stop editing! */`:

   ```php
   define( 'LCS_CLOUDINARY_CLOUD_NAME', 'your-cloud-name' );
   define( 'LCS_CLOUDINARY_API_KEY',    '123456789012345' );
   define( 'LCS_CLOUDINARY_API_SECRET', 'keep-this-out-of-git' );
   // or: define( 'CLOUDINARY_URL', 'cloudinary://KEY:SECRET@CLOUD' );
   ```

   You can also enter them in **Assets → Stock Settings** (the secret is then stored in the database). Click **Test connection**.
4. Set the real prices, the Extended uplift, and the license wording in **Assets → Stock Settings**. Publish the License Terms page after Kathleen approves it.
5. Configure a payment gateway (WooCommerce → Settings → Payments), e.g. WooPayments or Stripe.

## How it works

| Piece | Where it lives |
|---|---|
| Catalog, metadata, prices, license choice, cart, orders, accounts, entitlements | WordPress / WooCommerce |
| Master file (private), thumbnails, watermarked previews, video previews, CDN | Cloudinary |

**Upload** (`inc/admin-editor.php`, `assets/js/admin.js`): Assets → Add New Asset → *Asset Upload Checklist*.
- The browser gets a short-lived **signed upload** from WordPress, then sends the file **straight to Cloudinary**. Files over 20 MB go in 20 MB chunks with retries.
- The master is stored as `type=authenticated`, so it has no public URL.
- Eager, async transformations create every preview at upload time.
- WordPress then reads the authoritative details from the Cloudinary Admin API and saves the technical values: media type, orientation, resolution, dimensions, duration, format, size, and camera. Drone footage is auto-detected from DJI/Autel/etc. metadata or `DJI_` filenames.
- **Resolution has two forms.** For display (asset page, checklist, admin list) photos show the **exact megapixels**, e.g. `24.2 MP`, via `lcs_resolution_label()`; videos show 8K/4K/1080p etc. The `lcs_resolution` taxonomy keeps **ranges** (`Under 12 MP`, `12–20 MP`, …) purely for the search filter. Kathleen asked for exact values on display, so don't show the range terms to buyers.
- **Camera make/model is private.** It's saved in `_lcs_camera` and shown only in the admin checklist (labeled "Private, not shown to buyers"). Kathleen shoots some work on an iPhone and doesn't want that advertised, so never render it on the storefront, in structured data, or in emails. The original file a buyer downloads is untouched, so it still carries its own EXIF data.
- WordPress also assigns the filter terms and syncs the price.

**Publish gate**: an asset can't be published until it has a file, title, description, browse category, search words, and pricing class. A live checklist shows what's missing, and an incomplete asset is saved as a draft with a notice.

**Previews** (`inc/cloudinary.php`): signed authenticated URLs for a fixed set of transformations.
- Watermarked 720px thumbnails
- 1600px watermarked photo preview
- 8s muted hover clip
- 30s watermarked video preview with a poster

Visitors can't change these transformations to get the original.

**Search** (`inc/search.php`):
- Every word must match the title, the description, or any search word, category, or location. "Charleston rain birds" works.
- "video", "photos", "footage", "drone", and "aerial" become filters.
- Simple plurals are folded, so "birds" matches "bird".
- Visible filters: Media type, Orientation, Resolution, and Drone, plus sort (and category on search results).

**Licensing** (`inc/pricing-licensing.php`):
- Standard License and Extended Commercial License, on every asset, chosen on the asset page.
- Standard price = per-asset override, or the pricing class default (Standard/Premium × Photo/Video).
- Extended price = per-asset override, or Standard × multiplier (or + flat).
- The license is stored on the cart line and order item. Choosing a different license replaces the cart line.
- **Buy now** goes straight to checkout. Promotions use standard WooCommerce coupons, plus an optional timed banner.

**Delivery** (`inc/delivery.php`):
- Paid orders auto-complete.
- Download links appear on the thank-you page, in customer emails, on the order view, and in **My Account → My Assets**.
- Each click re-checks the order key, paid status, and line item, then redirects to a fresh **1-hour signed Cloudinary download** of the original.
- Links never expire for the buyer, and refunded or cancelled orders stop working. Download count and last-download time are logged on the order item.

**Duplicate workflow**: *Duplicate* on an asset keeps the category, search words, location, and pricing, but never the file. Replacing the copy's file can't delete the original's master.

## Code conventions

- Everything is prefixed `lcs_` (functions, options, taxonomies, AJAX actions) or `LCS_` (constants, classes). Text domain: `lowcountry-stock`. Asset data lives in protected post meta (`_lcs_*`; the full list is at the top of `inc/asset-meta.php`).
- Follow WordPress coding standards: tabs, Yoda conditions, escape on output (`esc_html`, `esc_url`, …), nonces and capability checks on every save/AJAX handler, and wrap user-facing strings in `__()` / `esc_html_e()`.
- Module map is in the header of `functions.php`. WooCommerce-dependent modules only load when WooCommerce is active.
- **Bump `LCS_VERSION`** in `functions.php` (and `Version` in `style.css`) whenever CSS or JS changes. It's the cache-busting query string on every enqueued asset, so without a bump browsers and Flywheel's cache can keep serving the old files.
- Admin copy is written for Kathleen: plain language, no jargon, and say what happens automatically.

## Workflow

- Feature work goes on a branch with a pull request into `master` for review. Small, approved fixes (styling, docs) may go straight to `master`.
- Client feedback comes from Kathleen by email. Note in the PR which feedback it addresses.
- After merging, deploy `master` to Flywheel staging and ask Kathleen to test there.

## Phase checklist

| Phase | Status in code |
|---|---|
| 2 Upload pipeline + catalog foundation | Done: editor, signed direct upload, previews, auto metadata, categories/tags/filters. Kathleen testing on staging since Nov 2026. First feedback round (exact megapixels, camera kept private) is done |
| 3 Design + front end | Done: homepage, results grid, filters, asset page, cart/checkout/account styling, mobile. **Brand tokens are placeholders** (`assets/css/main.css` `:root`) |
| 4 Licensing + store logic | Done. Prices, uplift, and license text are **placeholders** pending Kathleen |
| 5 Checkout + delivery | Done, pending a payment gateway choice and an end-to-end test order |
| 6 Admin, performance, QA | Admin polish done (Assets labels, columns, guide, role). QA, performance pass, and launch still to do on staging |

## Still needed from Kathleen / to confirm

- Exact launch prices per class, the Extended uplift, and whether drone = Premium
- Final license terms (the draft structure is on the License Terms page)
- Brand: logo (plus a white transparent PNG for the watermark if wanted), colors, fonts
- Sample files: one drone video, one standard video, one full-size photo. Use them to check the Cloudinary Plus file-size limits.
- Production hosting, payment processor, and the sender email for order emails

## Known limits / notes

- Signed upload params are valid for about 1 hour. A very large upload on a slow connection that runs longer will fail and must be retried.
- Changing watermark settings changes preview URLs. Click **Rebuild previews** on existing video assets so Cloudinary pre-generates them.
- If an editor uploads a file but never saves the asset, the file stays in Cloudinary, tagged `wp-asset-{ID}` for cleanup.
- Out of scope (future): bulk upload with shared metadata, bundles, collections, multi-resolution, AI tagging, subscriptions.
