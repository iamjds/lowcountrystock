# Lowcountry Stock: custom WordPress theme

Classic (PHP) WooCommerce theme in [`lowcountry-stock/`](lowcountry-stock/). It covers the full build scope from the Notion SoW: the upload pipeline, the stock-site front end, licensing, checkout and delivery, and the admin workflow.

## Install

1. WordPress 6.4+, PHP 7.4+ (8.2 recommended), **WooCommerce 8.5+** active.
2. Zip or copy `lowcountry-stock/` into `wp-content/themes/` and activate it. Activation:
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

## Phase checklist

| Phase | Status in code |
|---|---|
| 2 Upload pipeline + catalog foundation | Done: editor, signed direct upload, previews, auto metadata, categories/tags/filters |
| 3 Design + front end | Done: homepage, results grid, filters, asset page, cart/checkout/account styling, mobile. **Brand tokens are placeholders** (`assets/css/main.css` `:root`) |
| 4 Licensing + store logic | Done. Prices, uplift, and license text are **placeholders** pending Kathleen |
| 5 Checkout + delivery | Done, pending a payment gateway choice and an end-to-end test order |
| 6 Admin, performance, QA | Admin polish done (Assets labels, columns, guide, role). QA, performance pass, and launch still to do on staging |

## Still needed from Kathleen / to confirm

- Exact launch prices per class, the Extended uplift, and whether drone = Premium
- Final license terms (the draft structure is on the License Terms page)
- Brand: logo (plus a white transparent PNG for the watermark if wanted), colors, fonts
- Sample files: one drone video, one standard video, one full-size photo. Use them to check the Cloudinary Plus file-size limits.
- Hosting/staging URL, payment processor, and the sender email for order emails

## Known limits / notes

- Signed upload params are valid for about 1 hour. A very large upload on a slow connection that runs longer will fail and must be retried.
- Changing watermark settings changes preview URLs. Click **Rebuild previews** on existing video assets so Cloudinary pre-generates them.
- If an editor uploads a file but never saves the asset, the file stays in Cloudinary, tagged `wp-asset-{ID}` for cleanup.
- Out of scope (future): bulk upload with shared metadata, bundles, collections, multi-resolution, AI tagging, subscriptions.
