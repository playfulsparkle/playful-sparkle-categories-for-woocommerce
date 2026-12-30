=== Playful Sparkle Product Categories for WooCommerce ===
Contributors: playfulsparkle
Tags: woocommerce, product categories, subcategories, gutenberg, category grid
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display configurable WooCommerce category grids and lists on shop pages and category archives.

== Description ==

Playful Sparkle Product Categories for WooCommerce displays top-level product categories on the WooCommerce shop page and direct child categories on product category archives.

Use the Product Subcategories block from the Playful Sparkle block collection, or insert the [playful_sparkle_product_subcategories] shortcode in a shortcode-enabled content area.

Configure horizontal or vertical layouts, category thumbnails, image dimensions, thumbnail effects, responsive columns, product counts, and empty-category visibility.

Product counts include published WooCommerce products assigned directly to a displayed category or to any of its descendants. The plugin uses WordPress image rendering for responsive image markup and WooCommerce's category-image fallbacks.

The block and shortcode use the current query context. On the shop page, they display top-level product categories. On a product category archive, they display the current category's direct children. Elsewhere, the frontend returns no output.

== Features ==

* Dynamic Gutenberg block: playful-sparkle-categories-for-woocommerce/product-subcategories.
* Shortcode: [playful_sparkle_product_subcategories].
* Top-level categories on the WooCommerce shop page.
* Direct child categories on product category archives.
* Horizontal responsive grid or vertical list layout.
* Optional category thumbnails and registered WordPress image sizes.
* Optional thumbnail width, height, and border radius controls.
* Thumbnail effects: none, zoom in, zoom out, or grayscale to color.
* Responsive desktop, tablet, and mobile columns for the horizontal layout.
* Optional deep counts of published products in each category subtree.
* Optional filtering of categories WooCommerce considers empty.
* Category image fallbacks and WooCommerce placeholder support.
* Theme-independent CSS and no frontend JavaScript.
* Accessible category navigation with decorative thumbnails excluded from duplicate link announcements.

== Installation ==

1. Upload the plugin ZIP through Plugins > Add New Plugin > Upload Plugin, or extract the plugin folder into /wp-content/plugins/.
2. Install and activate WooCommerce if it is not already active.
3. Activate Playful Sparkle Product Categories for WooCommerce.
4. Edit the WooCommerce shop page or a product category archive template.
5. Insert the Product Subcategories block from the Playful Sparkle block collection.
6. Configure the block settings and save the page or template.

WooCommerce is required. If WooCommerce is inactive, the plugin does not register its block or shortcode and displays an administration notice to users who can activate plugins.

== Block Settings ==

= Product subcategory settings =

* Item layout: Horizontal displays categories in a responsive grid. Vertical displays one category per row, with the thumbnail beside its text.
* Show product counts: Displays published-product counts, including products in descendant categories. Enabled by default.
* Hide empty categories: Uses WooCommerce product-category term counts to omit categories considered empty. Disabled by default.

= Thumbnail settings =

* Show category thumbnails: Enabled by default. When disabled, thumbnail markup is not rendered.
* Resolution: Select a registered WordPress image size. Thumbnail is the default; Full Size is also available.
* Width and height: Optional displayed dimensions from 0 to 4096 pixels. Leave empty or use 0 for automatic sizing. When custom dimensions are used, the image is contained rather than cropped.
* Thumbnail border radius: 0–100 px; 6 px by default.
* Thumbnail animation: No animation, Zoom in (default), Zoom out, or Grayscale to color. Effects respond to hover and keyboard focus. Reduced-motion preferences are respected for transitions and zoom movement.

= Responsive columns =

Column controls apply to the horizontal layout.

* Desktop columns: 1–6; 4 by default.
* Tablet columns: 1–4; 2 by default.
* Mobile columns: 1–2; 1 by default.

The vertical layout displays one category per row and does not use the responsive column settings.

The block also supports Gutenberg Wide and Full alignment, anchors, and margin controls.

== Shortcode ==

Use the shortcode in a shortcode-enabled content area or page-builder module:

[playful_sparkle_product_subcategories layout="horizontal" show_image="yes" thumbnail_resolution="medium" columns_desktop="4" columns_tablet="2" columns_mobile="1" show_count="yes"]

Supported attributes:

* layout: horizontal or vertical. Default: horizontal.
* show_image: yes or no. Default: yes.
* thumbnail_resolution: Registered WordPress image size, including full. Default: thumbnail.
* thumbnail_width: Optional displayed width from 0 to 4096 pixels. Default: automatic.
* thumbnail_height: Optional displayed height from 0 to 4096 pixels. Default: automatic.
* thumbnail_border_radius: Corner radius from 0 to 100 pixels. Default: 6.
* thumbnail_effect: none, zoom-in, zoom-out, or grayscale-to-color. Default: zoom-in.
* columns_desktop: 1–6. Default: 4.
* columns_tablet: 1–4. Default: 2.
* columns_mobile: 1–2. Default: 1.
* show_count: yes or no. Default: yes.
* hide_empty: yes or no. Default: no.
* category_id: Optional comma-separated allowlist of product-category term IDs for the current archive context.

The category_id attribute restricts output to the listed current archive term IDs. It does not select a parent category or change the current query context. A nonempty list with no valid IDs produces no output.

For existing shortcode snippets, thumbnail_size and image_size are also accepted as aliases for thumbnail_resolution. If more than one is supplied, thumbnail_resolution takes precedence, followed by thumbnail_size and then image_size.

== Product Counts ==

When enabled, each displayed child category receives a count of published WooCommerce products assigned directly to that category or to any of its descendants.

The count query retrieves only the minimum result data required and uses the query's total-result count. It does not load the complete matching product collection into PHP. When Show product counts is disabled, deep-count queries are skipped.

== Category Images ==

The plugin checks category image sources in this order:

1. WooCommerce thumbnail_id term metadata.
2. category_image_id term metadata.
3. The legacy z_taxonomy_image_{term_id} option.

The selected attachment must be a valid image. Images are rendered through WordPress attachment functions to provide responsive image markup, dimensions, and applicable loading attributes.

If no valid category image is available, the WooCommerce placeholder is used while thumbnails are enabled. Disabling thumbnails removes image output entirely.

Category thumbnails are decorative. The category name provides the accessible text link, avoiding duplicate links for the same category.

== Caching ==

The plugin caches direct child terms, descendant term IDs, and deep product counts using one-hour, plugin-prefixed transients. Cache keys include the current site ID and taxonomy or product-count generation values. Request-level caches avoid repeated lookups during a render.

Category changes, published-product status transitions, and category relationship changes invalidate the relevant caches. Image metadata is read separately through WordPress's metadata cache.

== Accessibility ==

Category names are rendered as text links inside a labelled category navigation region. Thumbnail links are excluded from the keyboard tab order and treated as decorative to avoid duplicate announcements.

Thumbnail effects respond to hover and keyboard focus. Reduced-motion preferences are respected for transitions and zoom movement.

== Frequently Asked Questions ==

= Where does the block display categories? =

On the WooCommerce shop page it displays top-level product categories. On a product category archive it displays the direct child categories of the current category. It does not display category output on unrelated pages or queries.

= Does the product count include nested categories? =

Yes. Counts include published products assigned directly to the displayed category or to any of its descendant categories.

= Can I use the shortcode in a page builder? =

Yes, provided the selected page-builder element supports WordPress shortcodes. The shortcode uses the same renderer as the Gutenberg block and follows the current shop or product-category archive context.

= Does the plugin require JavaScript on the frontend? =

No. The category output and responsive layout are rendered by WordPress and CSS. The block editor uses its own JavaScript bundle.

== Changelog ==

= 1.0.0 =
* Dynamic block and shortcode for shop categories and category archive children, with shop-page editor previews.
* Horizontal grid and vertical list layouts, with adjustable spacing and responsive columns.
* Optional thumbnails with resolution, dimensions, border radius, effects, and image fallbacks.
* Optional product counts including descendants and filtering of empty categories.
* Accessible navigation, reduced-motion support, cached category data, and no frontend JavaScript.

== License ==

GPL-2.0-or-later.
