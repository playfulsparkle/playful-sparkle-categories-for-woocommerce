# Playful Sparkle Categories for WooCommerce

Display WooCommerce product categories in a responsive grid or vertical list. The dynamic Gutenberg block and shortcode use the current shop page or product-category archive to determine which categories to show.

**Requirements:** WordPress 6.6 or later · PHP 7.4 or later · WooCommerce active  
**Version:** 1.0.0  
**License:** GPL-2.0-or-later

## Features

- **Dynamic Gutenberg block:** `playful-sparkle-categories-for-woocommerce/product-subcategories`, available in the **Playful Sparkle** block collection.
- **Shortcode:** `[playful_sparkle_product_subcategories]` for shortcode-enabled content areas and page-builder modules.
- **Context-aware categories:** Shows top-level product categories on the WooCommerce shop page and direct child categories on a product-category archive.
- **Two layouts:** Horizontal responsive grid or vertical one-category-per-row list.
- **Thumbnail controls:** Show or hide category images, choose a registered WordPress image size, set optional dimensions and border radius, and select a hover/focus effect.
- **Responsive columns:** Set separate desktop, tablet and mobile column counts for the horizontal layout.
- **Product counts:** Optionally show published product counts for each category, including products assigned to any descendant category.
- **Empty-category filtering:** Optionally omit categories WooCommerce considers empty.
- **Image fallbacks:** Reads WooCommerce category thumbnails, the `category_image_id` term meta key and the legacy `z_taxonomy_image_{term_id}` option. Uses the WooCommerce placeholder when no valid category image is available.
- **WordPress image output:** Uses `wp_get_attachment_image()` to generate responsive image markup.
- **Accessible navigation:** Outputs a labelled category navigation region. Category names are the text links; thumbnails are decorative and excluded from the keyboard tab order.
- **Reduced-motion support:** Disables transitions and zoom movement when the visitor prefers reduced motion.
- **Scoped frontend CSS:** Styles the plugin's own markup without requiring a theme-specific implementation.
- **No frontend JavaScript:** Category rendering and interactions use server-side PHP and CSS. JavaScript is used in the block editor only.
- **Transient caching:** Caches category terms, descendant IDs and product counts for one hour, with invalidation when relevant category or product data changes.
- **Translations:** German (`de_DE`), Hungarian (`hu_HU`) and Slovak (`sk_SK`) translations are included.

## Where categories are displayed

The block and shortcode use the current WordPress query context:

- **WooCommerce shop page:** Displays top-level product categories.
- **Product-category archive:** Displays the direct child categories of the current product category.
- **Other pages and queries without a supported shop-page or product-category archive context:** Returns no category output. The plugin does not provide a selector for an arbitrary parent category.

Category terms are ordered by name in ascending order.

The block is dynamic. WordPress renders the category data on the server instead of saving a fixed category list in the page content. In the editor, the block passes its post context to the server-side preview. The shop page can preview its top-level categories; when the preview has no supported category context, the editor displays an informational placeholder.

## Installation

1. Upload the plugin ZIP through **Plugins → Add New Plugin → Upload Plugin**.
2. Install and activate WooCommerce if it is not already active.
3. Activate **Playful Sparkle Categories for WooCommerce**.
4. Edit the WooCommerce shop page or a product-category archive template.
5. Insert **Product Subcategories** from the **Playful Sparkle** block collection.
6. Configure the block settings and save the page or template.

WooCommerce is a required plugin dependency. If WooCommerce is inactive, the plugin does not register its block or shortcode and displays an administration notice to users who can activate plugins.

## Gutenberg block settings

The block's presentation settings are configured separately for each block. The plugin does not add a global display-settings page.

### Product subcategory settings

| Setting | Default | Description |
| --- | --- | --- |
| Item layout | Horizontal | **Horizontal** displays categories in a responsive grid. **Vertical** displays one category per row, with the thumbnail beside its text. |
| Show product counts | On | Displays the published-product count for each category, including its descendants. |
| Hide empty categories | Off | Uses WooCommerce product-category term counts to omit categories WooCommerce considers empty. |

### Thumbnail settings

| Setting | Default | Description |
| --- | --- | --- |
| Show category thumbnails | On | Shows or hides category images. When disabled, the renderer does not output thumbnail markup. |
| Resolution | Thumbnail | Selects a registered WordPress image size. **Full Size** is also available. |
| Width | Automatic | Optional displayed width from 0 to 4096 pixels. Leave empty or use 0 for automatic sizing. |
| Height | Automatic | Optional displayed height from 0 to 4096 pixels. Leave empty or use 0 for automatic sizing. When custom dimensions are used, the image is contained rather than cropped. |
| Thumbnail border radius | 6 px | Sets the corner radius from 0 to 100 px. |
| Thumbnail animation | Zoom in | **No animation**, **Zoom in**, **Zoom out** or **Grayscale to color**. Effects respond to pointer hover and keyboard focus. Reduced-motion preferences are respected for transitions and zoom movement. |

### Responsive columns

Column controls are available for the horizontal layout only.

| Setting | Range | Default |
| --- | ---: | ---: |
| Desktop columns | 1–6 | 4 |
| Tablet columns | 1–4 | 2 |
| Mobile columns | 1–2 | 1 |

The stylesheet applies the tablet layout from 600 px and the desktop layout from 782 px. The vertical layout displays one category per row and does not use the responsive column settings.

### Block layout support

The block supports Gutenberg **Wide** and **Full** alignment, anchors and native margin controls. The plugin does not provide a separate control for changing the gap between category items.

## Shortcode

Use the shortcode in a shortcode-enabled content area or page-builder module:

```text
[playful_sparkle_product_subcategories layout="horizontal" show_image="yes" thumbnail_resolution="medium" columns_desktop="4" columns_tablet="2" columns_mobile="1" show_count="yes"]
```

The shortcode uses the same server-side renderer as the Gutenberg block. It follows the current shop or product-category archive context; it does not accept a category ID to select an arbitrary parent category.

### Shortcode attributes

| Attribute | Default | Accepted values or description |
| --- | --- | --- |
| `layout` | `horizontal` | `horizontal` or `vertical`. |
| `show_image` | `yes` | `yes` or `no`. |
| `thumbnail_resolution` | `thumbnail` | A registered WordPress image size, including `full`. |
| `thumbnail_width` | `0` (automatic) | Optional displayed width in pixels, from 0 to 4096. |
| `thumbnail_height` | `0` (automatic) | Optional displayed height in pixels, from 0 to 4096. |
| `thumbnail_border_radius` | `6` | Corner radius in pixels, from 0 to 100. |
| `thumbnail_effect` | `zoom-in` | `none`, `zoom-in`, `zoom-out` or `grayscale-to-color`. |
| `columns_desktop` | `4` | Desktop columns, 1–6. Used with horizontal layout. |
| `columns_tablet` | `2` | Tablet columns, 1–4. Used with horizontal layout. |
| `columns_mobile` | `1` | Mobile columns, 1–2. Used with horizontal layout. |
| `show_count` | `yes` | `yes` or `no`. |
| `hide_empty` | `no` | `yes` or `no`. Omits terms WooCommerce considers empty. |
| `category_id` | Not set | Optional comma-separated allowlist of product-category term IDs for the current product-category archive. |

For compatibility with existing shortcode snippets, `thumbnail_size` and `image_size` are also accepted as aliases for `thumbnail_resolution`. If more than one is supplied, `thumbnail_resolution` takes precedence, followed by `thumbnail_size`, then `image_size`.

The `category_id` attribute is an allowlist for the current archive term. It does not select a parent category or change the query context. If the current archive term is not in the supplied allowlist, or a nonempty allowlist contains no valid IDs, the shortcode returns no output. This attribute is not a category selector for the shop page.

## Product counts

When **Show product counts** is enabled, each displayed child category receives a count of published WooCommerce products assigned directly to that category or to any of its descendants. Products are counted by the renderer's product query; draft and other non-published products are excluded.

The count query requests only the minimum result data needed and uses the query's total-result count. It does not load the complete matching product collection into PHP. When product counts are disabled, the renderer skips the deep-count calculation.

## Category images

The renderer selects the first non-empty attachment ID from these sources, in order:

1. WooCommerce's native `thumbnail_id` term metadata.
2. The `category_image_id` term metadata value.
3. The legacy `z_taxonomy_image_{term_id}` option.

The selected ID is checked with `wp_attachment_is_image()`. If it is not a valid image attachment, the renderer uses WooCommerce's placeholder image. Images are rendered through `wp_get_attachment_image()`, allowing WordPress to generate responsive image attributes, dimensions and applicable loading attributes. Disabling thumbnails removes the image output rather than leaving an empty image container.

The thumbnail is decorative. The category name provides the accessible text link, while the thumbnail link is hidden from assistive technology and removed from the keyboard tab order to avoid duplicate links.

## Caching

The plugin caches direct child terms, descendant term IDs and deep product counts using one-hour, plugin-prefixed transients. Cache keys include the current site ID and separate taxonomy or product-count generation values. Request-level caches avoid repeating lookups during a render.

Category creation, editing and deletion, published-product status changes, product deletion, and product-category relationship changes invalidate the relevant caches. Image metadata is read separately through WordPress's metadata cache. Cache keys are site-scoped to keep cached category data separate between sites on a WordPress Multisite installation.

## Accessibility and motion

Category names are text links inside a labelled category navigation region. Thumbnail links are decorative, excluded from the keyboard tab order and hidden from assistive technology. Thumbnail effects respond to pointer hover and keyboard focus through the category item.

The stylesheet includes `prefers-reduced-motion` handling. It removes transitions and zoom movement when reduced motion is requested. The frontend does not require JavaScript for category display or interaction.

## Compatibility and limitations

- WordPress 6.6 or later.
- PHP 7.4 or later.
- WooCommerce installed and active.
- The block and shortcode render only on the WooCommerce shop page or a product-category archive.
- Page-builder compatibility depends on whether the selected module supports WordPress shortcodes.
- The shortcode's `category_id` attribute restricts the current archive context; it cannot select an unrelated parent category.

## Development

The repository contains the PHP renderer and validation helpers, Gutenberg block source, compiled assets, PHPUnit and JavaScript tests, WordPress integration tests, translation files and packaging scripts.

### Development requirements

- PHP 7.4 or later and Composer.
- Node.js 22.19 or later.
- npm 10 or later.
- WP-CLI for the translation commands.

Install dependencies:

```bash
composer install
npm ci
```

Run linting and tests:

```bash
npm run lint
npm test
```

`npm test` runs the JavaScript unit tests and the Composer/PHPUnit test suite. The integration workflow is configured for WordPress 6.6 with PHP 7.4 and WooCommerce 9.0.2, and for the latest WordPress and WooCommerce releases with PHP 8.4. It also runs cache-isolation checks on a disposable Multisite network.

Build the plugin and create its distribution ZIP:

```bash
npm run build
```

The build validates the Composer configuration, compiles the block assets, runs linting and tests, then packages the plugin. To package the existing compiled assets without running the full build, lint and test sequence:

```bash
npm run zip
```

### Translation maintenance

The translation template is `languages/playful-sparkle-categories-for-woocommerce.pot`. The repository includes German (`de_DE`), Hungarian (`hu_HU`) and Slovak (`sk_SK`) PO and MO files.

```bash
npm run make-pot
npm run update-po
npm run make-mo
```

## Support

For support or to report a reproducible issue, use the [GitHub issue tracker](https://github.com/playfulsparkle/playful-sparkle-categories-for-woocommerce/issues). The source code and development history are available in the [GitHub repository](https://github.com/playfulsparkle/playful-sparkle-categories-for-woocommerce).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
