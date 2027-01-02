=== Playful Sparkle Categories for WooCommerce ===
Contributors: playfulsparkle
Tags: woocommerce, product categories, subcategories, gutenberg, category grid
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display WooCommerce categories in a responsive grid or vertical list on shop pages and product-category archives.

== Description ==

The plugin displays top-level product categories on the WooCommerce shop page and direct child categories on product-category archives. Add the dynamic Product Subcategories block from the Playful Sparkle collection or use the [playful_sparkle_product_subcategories] shortcode.

Choose a horizontal grid or vertical list, configure thumbnails and responsive columns, show published-product counts, and optionally hide empty categories. Both methods use the current query context and return no output outside supported shop-page and product-category archive contexts. The plugin requires WooCommerce to be installed and active.

== Features ==

* Dynamic Gutenberg block: playful-sparkle-categories-for-woocommerce/product-subcategories.
* Shortcode: [playful_sparkle_product_subcategories].
* Top-level product categories on the WooCommerce shop page.
* Direct child categories on product-category archives, ordered by name.
* Horizontal responsive grid or vertical one-category-per-row layout.
* Optional category thumbnails with registered WordPress image sizes, including Full Size.
* Optional thumbnail width, height and border-radius controls.
* Thumbnail effects: none, zoom in, zoom out, or grayscale to color.
* Responsive desktop, tablet and mobile columns for the horizontal layout.
* Optional published-product counts, including products in descendant categories.
* Optional filtering of categories WooCommerce considers empty.
* WooCommerce category-image fallbacks and placeholder images.
* Accessible category navigation, reduced-motion handling and no frontend JavaScript.
* One-hour caches for category terms and product counts, with relevant cache invalidation.
* German, Hungarian and Slovak translations.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the plugin ZIP through Plugins > Add New Plugin > Upload Plugin.
3. Activate Playful Sparkle Categories for WooCommerce.
4. Edit the WooCommerce shop page or a product-category archive template.
5. Insert Product Subcategories from the Playful Sparkle block collection.
6. Configure the block settings and save the page or template.

If WooCommerce is inactive, the block and shortcode are not registered. An administration notice is shown to users who can activate plugins.

== Block Settings ==

= Product subcategory settings =

* Item layout: Horizontal displays a responsive grid. Vertical displays one category per row, with the thumbnail beside its text.
* Show product counts: Displays published-product counts for each category, including products assigned to descendants. Enabled by default.
* Hide empty categories: Uses WooCommerce product-category term counts to omit categories WooCommerce considers empty. Disabled by default.

= Thumbnail settings =

* Show category thumbnails: Enabled by default. When disabled, thumbnail markup is not rendered.
* Resolution: Select a registered WordPress image size. Thumbnail is the default; Full Size is also available.
* Width and height: Optional displayed dimensions from 0 to 4096 pixels. Leave empty or use 0 for automatic sizing. Custom dimensions use contained rather than cropped images.
* Thumbnail border radius: 0–100 px; 6 px by default.
* Thumbnail animation: No animation, Zoom in (default), Zoom out, or Grayscale to color. Effects respond to hover and keyboard focus. Reduced-motion preferences are respected for transitions and zoom movement.

= Responsive columns =

Column controls apply to the horizontal layout only.

* Desktop columns: 1–6; 4 by default.
* Tablet columns: 1–4; 2 by default.
* Mobile columns: 1–2; 1 by default.

The vertical layout displays one category per row. The block supports Gutenberg Wide and Full alignment, anchors and native margin controls. It does not add a separate control for the gap between category items.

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
* thumbnail_effect: none, zoom-in, zoom-out or grayscale-to-color. Default: zoom-in.
* columns_desktop: 1–6. Default: 4. Horizontal layout only.
* columns_tablet: 1–4. Default: 2. Horizontal layout only.
* columns_mobile: 1–2. Default: 1. Horizontal layout only.
* show_count: yes or no. Default: yes.
* hide_empty: yes or no. Default: no.
* category_id: Optional comma-separated allowlist of product-category term IDs for the current product-category archive.

The shortcode follows the current query context. category_id only allowlists the current product-category archive term; it cannot select a parent category or change context. A non-matching or invalid allowlist returns no output. It does not select categories on the shop page.

For compatibility with existing shortcode snippets, thumbnail_size and image_size are also accepted as aliases for thumbnail_resolution. If more than one is supplied, thumbnail_resolution takes precedence, followed by thumbnail_size and then image_size.

== Product Counts and Category Images ==

Each count includes published WooCommerce products assigned directly to the displayed category or any descendant. Draft and other non-published products are excluded. Disabling counts skips the deep-count query.

The renderer selects the first non-empty image ID from WooCommerce thumbnail_id term metadata, category_image_id term metadata, or the legacy z_taxonomy_image_{term_id} option, in that order. It validates the selected attachment and uses the WooCommerce placeholder if it is not a valid image. WordPress generates the responsive image markup and applicable attributes. Disabling thumbnails removes image output.

== Accessibility and Caching ==

Category names are text links inside a labelled navigation region. Thumbnail links are decorative, hidden from assistive technology and excluded from the keyboard tab order. Effects respond to hover and keyboard focus; reduced-motion preferences disable transitions and zoom movement.

The frontend requires no JavaScript. One-hour transients cache category terms, descendant IDs and product counts. Cache keys are site-scoped. Relevant category, product-status, deletion and relationship changes invalidate cached data.

== Frequently Asked Questions ==

= Where does the block display categories? =

It displays top-level categories on the shop page and direct children on a product-category archive. Other query contexts return no category output.

= Does the product count include nested categories? =

Yes. Counts include published products assigned to the category or any descendant.

= Can I use the shortcode in a page builder? =

Yes, if the selected page-builder element supports WordPress shortcodes.

= Can I choose any category by ID? =

No. category_id only restricts the current product-category archive by term ID.

= Does the plugin require JavaScript on the frontend? =

No. Category output and responsive layout are rendered by WordPress and CSS. JavaScript is used in the block editor.

== Changelog ==

= 1.0.0 =
* Added a dynamic Gutenberg block and shortcode for shop categories and product-category archive children.
* Added horizontal grid and vertical list layouts with responsive columns.
* Added optional thumbnails, image-size and dimension controls, border radius, hover effects and image fallbacks.
* Added optional published-product counts including descendant categories, and filtering of empty categories.
* Added accessible navigation, reduced-motion handling, transient caching and translations.

== Support ==

For support and bug reports, use the GitHub issue tracker:
https://github.com/playfulsparkle/playful-sparkle-categories-for-woocommerce/issues

Source code:
https://github.com/playfulsparkle/playful-sparkle-categories-for-woocommerce/tree/main/src

== License ==

GPL-2.0-or-later.
