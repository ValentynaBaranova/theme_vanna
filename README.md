# Washbasin WordPress Theme

Custom WooCommerce theme for the **Washbasin** online store (bathroom furniture and sanitary ware). Built as a standalone theme without page builders — content is managed through ACF fields, flexible layouts, and WooCommerce product data.

**Version:** 1.0  
**Text domain:** `ad-wp`  
**Author:** [Admiral Studious](https://admiral-studios.com)

---

## Requirements

| Requirement | Notes |
|-------------|-------|
| WordPress | 6.0+ recommended |
| PHP | 7.4+ (8.x recommended) |
| [WooCommerce](https://woocommerce.com/) | Required — core e-commerce functionality |
| [Advanced Custom Fields (ACF)](https://www.advancedcustomfields.com/) | Required — page content and theme options |
| ACF Pro | Recommended — options pages and flexible content |
| [Filter Everything PRO](https://filtereverything.pro/) | Used for catalog filtering and search integration |
| [Yoast SEO](https://yoast.com/) | Recommended — breadcrumbs, canonical URLs, schema |
| **product_brand** taxonomy | Brand/series taxonomy (commonly provided by a brands plugin) |
| Node.js & npm | Required for building front-end assets |

### Optional

- Local pickup shipping method — enables extra discount messaging at checkout
- Adobe Fonts (Typekit kit `hgp1asg`) and Google Fonts (Carlito) — loaded in `header.php`

---

## Installation

1. Copy the theme folder into `wp-content/themes/`.
2. In **Appearance → Themes**, activate **Washbasin**.
3. Install and activate WooCommerce, ACF, and required plugins.
4. Go to **Settings → Permalinks** and click **Save Changes** (composite category URLs depend on rewrite rules).
5. Configure **Theme Settings** (ACF options page).
6. Assign menus:
   - **Header Menu** (`header-menu`)
   - **Footer Menu** (`footer-menu`)
7. Register the **Shop Sidebar** widget area for catalog filters.

### Build front-end assets

```bash
npm install
npm run build      # production build → dist/
npm run watch      # development watch mode
```

Compiled output:

- `dist/css/main.css`
- `dist/js/main.js`
- `dist/js/gtm.js`

The theme enqueues `dist/css/main.css` and `dist/js/main.js` on the front end. Edit source files in `assets/scss/` and `assets/js/`, then rebuild.

---

## Page Templates

Assign templates under **Page Attributes → Template**.

| Template | File | Purpose |
|----------|------|---------|
| **Home Page** | `templates/template-home.php` | Storefront: hero, top products, benefits, categories, production block |
| **About Page** | `templates/template-about.php` | Company / brand information |
| **Contact Page** | `templates/template-contact.php` | Contact form and details |
| **Promotions** | `templates/template-promotions.php` | Promotional landing page |
| **Juventa Page** | `templates/template-juventa.php` | Brand-specific landing (Juventa) |
| **Simple Page** | `templates/template-simple.php` | Basic content page |
| **Flexible** | `templates/template-flexible.php` | ACF flexible content (`flexible` repeater) |

### WooCommerce templates

Custom overrides live in `woocommerce/`:

- Shop archive, single product, product category taxonomy
- Checkout (minimal billing fields, custom summary)
- Cart shipping, thank-you page

### Catalog templates

| File | Used for |
|------|----------|
| `templates/taxonomy-product_cat-series.php` | Products filtered by brand series within a category |
| `templates/taxonomy-product_cat-series-all.php` | Series archive listing |
| `templates/taxonomy-price_cluster.php` | Price cluster landing pages |
| `templates/taxonomy-product_cat-all.php` | All products in a category |

---

## Custom Taxonomies

Registered in `inc/taxonomies.php`:

| Taxonomy | Slug | Purpose |
|----------|------|---------|
| `price_cluster` | `/price/{slug}/` | Price-based product groupings (e.g. budget tiers) |
| `product_discount` | — (admin only) | Auto-assigned discount buckets (`5-off`, `10-off`, … `70-off`) |

Discount terms are synced automatically on product save based on sale price percentage (`sync_product_discount_terms` in `inc/theme-customizations.php`).

---

## URL Structure

Composite rewrite rules combine **product category**, **series (brand)**, and **price clusters**:

```
/{product-category-base}/{category-path}/series/{brand-slug}/
/{product-category-base}/{category-path}/series/
/{product-category-base}/{category-path}/price/{cluster-slug}/
```

Examples (with default WooCommerce category base):

- `/product-category/vanny/series/leo/`
- `/product-category/vanny/price/do-5000-grn/`

Query vars: `series`, `series_archive`, `price_cluster`.

Rewrite rules auto-flush when `VK_COMPOSITE_REWRITE_RULES_VERSION` is bumped in `inc/theme-customizations.php`.

---

## Theme Settings (ACF)

ACF field groups are version-controlled in `acf-json/`. Options page: **Theme Settings** (`theme-general-settings`).

Typical global fields include:

- Header/footer logos, contacts, copyright (`@year` placeholder replaced at runtime)
- Warehouse address (local pickup checkout messaging)
- Per-category and per-brand ACF fields (banners, installments, series images)

Page-level fields drive each template (hero sections, product carousels, flexible blocks, etc.).

---

## Features

### WooCommerce customizations

- Custom single product layout: specs, anchor tabs, series block, variation picker with dimensions
- Installment price display (`VK_PB_INSTALLMENTS_NUMBER` = 3 payments)
- UAH currency symbol overridden to `грн`
- Minimal checkout: name, phone, email + optional newsletter checkbox
- Local pickup extra discount notice
- AJAX add to cart, load more products, cart item removal
- Product search by numeric ID (direct product/variation lookup)
- Default catalog order: price ascending
- Suppressed WooCommerce add-to-cart flash messages

### Catalog filtering

- **Filter Everything PRO** integration with custom chip UI (`filters/`)
- Price cluster filter links rewritten to composite URLs
- Shop sidebar widget area for filter widgets
- Search page respects active filter taxonomies

### Lazy loading

Output buffering via `theme\CreateLazyImg` lazy-loads images, `<picture>` elements, and CSS background images site-wide.

### GTM E-commerce

`inc/gtm-ecommerce.php` + `assets/js/gtm-ecommerce.js` push GA4-compatible events:

`view_item_list`, `select_item`, `view_item`, `add_to_cart`, `add_to_wishlist`, `remove_from_cart`, `view_cart`, `begin_checkout`, `add_shipping_info`, `add_payment_info`, `purchase`, `refund`

Debug:

```php
add_filter('vk_gtm_debug', '__return_true');
add_filter('vk_gtm_item_id_is_sku', '__return_true'); // use SKU as item_id
```

### SEO

`inc/seo.php` provides:

- Automatic image `alt` / `title` generation
- Product schema markup
- Yoast canonical fixes for paginated category and blog archives

### AJAX endpoints

Registered in `inc/woocommerce/ajax.php`:

| Action | Purpose |
|--------|---------|
| `product_taxonomy_autocomplete` | Header/search autocomplete for categories and products |
| `load_more_products` | Infinite scroll / load more on archives |
| `vk_submit_review` | Custom product review submission |
| `vk_buy_credit` | Buy-on-credit flow handler |
| `washbasin_remove_cart_item` | Remove cart line item (nonce-protected) |

Localized to `main.js` as `ajax_object` with `adwp_nonce`.

### Block editor

Gutenberg is disabled for all post types. Content is managed via ACF and the classic editor.

---

## File Structure

```
washbasin/
├── style.css                 # Theme metadata
├── functions.php             # Enqueues, includes, breadcrumbs, filters
├── header.php / footer.php
├── index.php, page.php, search.php, 404.php
├── package.json / webpack.config.js
├── dist/                     # Compiled CSS/JS (generated)
├── assets/
│   ├── scss/                 # Source styles (main.scss entry)
│   ├── js/                   # Source scripts (main.js, gtm-ecommerce.js)
│   └── img/                  # SVG icons
├── inc/
│   ├── helpers.php           # Template helpers (bg(), show_template(), …)
│   ├── theme-customizations.php
│   ├── woo-customizations.php
│   ├── taxonomies.php
│   ├── seo.php
│   ├── gtm-ecommerce.php
│   ├── CreateLazyImg.php
│   ├── tiny-mce.php
│   ├── acf-placeholder.php
│   └── woocommerce/
│       └── ajax.php
├── templates/                # Page & taxonomy templates
├── woocommerce/              # WooCommerce template overrides
├── parts/                    # Reusable template parts & loops
├── filters/                  # Filter UI components
├── acf-json/                 # ACF field group exports
└── import/
    └── drafts.php            # One-off import utilities (admin-only)
```

---

## Development

### npm scripts

| Command | Description |
|---------|-------------|
| `npm run build` | Webpack production build |
| `npm run watch` | Webpack watch mode |
| `npm run lint` | ESLint on `assets/js` |
| `npm run format` | Prettier on `assets/**/*.{js,scss,css}` |

### Constants

| Constant | Value | Description |
|----------|-------|-------------|
| `VK_PB_INSTALLMENTS_NUMBER` | `3` | Number of installment payments shown on product cards |
| `VK_COMPOSITE_REWRITE_RULES_VERSION` | `2` | Bump to flush composite URL rewrite rules |
| `VK_IMAGE_SEO_DOMAIN_LABEL` | — | Optional override for image alt/title domain label |

### Useful filters

| Filter | Description |
|--------|-------------|
| `vk_color_attribute_slug` | Product color attribute taxonomy (default: `pa_color`) |
| `vk_dimensions_attribute_slug` | Dimensions attribute for variation display |
| `vk_gtm_debug` | Enable GTM console logging |
| `vk_gtm_ecommerce_item` | Modify GTM item payload |
| `vk_gtm_item_id_is_sku` | Use SKU instead of post ID as `item_id` |

### After deployment

1. Run `npm run build` and deploy the `dist/` folder.
2. Flush permalinks (or re-save Permalinks settings).
3. Sync ACF field groups from `acf-json/` if needed.
4. Configure WooCommerce currency (UAH), shipping (including local pickup), and payment gateways.
5. Set up Filter Everything filters for `product_cat`, `price_cluster`, `product_discount`, and product attributes.
6. Verify composite URLs (`/series/`, `/price/`) and GTM events in preview mode.

---

## Credits

- **Fonts:** Adobe Fonts (Typekit), Google Fonts (Carlito)
- **Icons:** Font Awesome 6 (bundled via SCSS)
- **Build:** Webpack 5, Sass, Babel, PostCSS / Autoprefixer
- **Lazy load:** vanilla-lazyload

---

## License

Theme package license: ISC (see `package.json`). WordPress theme distribution follows GPL-compatible practices as required by WordPress.org guidelines when applicable.
