=== Mode Lagos Size Finder ===
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.13.0
License: GPLv2 or later

A guided "What's my size?" popup for variable products. Shoppers answer a few questions and the matching size is pre-selected. No account, no third-party service.

== Installation ==

1. Plugins > Add New > Upload Plugin, choose the zip, activate.
2. Open WooCommerce > Mode Lagos Size Finder.
3. Check the rule set "Trousers": set the two attribute keys to match your products (pa_waist and pa_length for global attributes, or waist and length for custom attributes) and list your sizes.
4. Open a variable product and look for the "What's my size?" button.

== How it works ==

Height and weight give a BMI, which is matched to a base size using the bands you define. Age, stomach, shoulders (optional) and fit preference then add or subtract from that size. Length is estimated from height. The result is matched to the sizes the product really has, preferring ones in stock, and pre-selected when the shopper taps Continue.

These rules are a starting model. Calibrate them before launch: use the Test panel with 15 to 20 real customers or staff whose correct size you know, and adjust the bands and adjustments until the results match.

== Placement ==

Settings > Button position: above the size options, next to Add to cart, or manual. For manual placement use the shortcode [size_finder] or the "Size Finder" block.

== Per product control ==

Each product edit screen has a Size Finder box: automatic (by category), a specific rule set, or hidden.

== Custom illustrations ==

The nine illustrations are SVG files in assets/svg. To replace them without losing changes on update, copy files into your theme at:

your-theme/mode-lagos-size-finder/svg/shoulders-narrow.svg (and the same names for the others)

Names: shoulders-narrow/average/broad, stomach-flat/average/fuller, fit-slim/regular/relaxed. Use stroke="currentColor" and stroke="var(--sfw-accent)" for guide marks to follow the brand colour.

== Privacy ==

All calculation happens in the shopper's browser. Answers are kept in the browser's local storage so the popup is not repeated, and can be cleared from the popup. Nothing is sent to any third party. If you enable anonymous analytics, only counts of opens, completions and recommended sizes are stored on your site, with no measurements. Review the wording against your privacy policy and the Nigeria Data Protection Act 2023.

== Saved sizes and Buy For Someone ==

* Buy For Someone: a shopper runs the questions for another person (for example Dad) and switches between profiles from the "Sizing for" menu. Without an account, profiles stay in the browser only.
* Save For Me: logged-in customers can save a profile to their account after ticking a consent box. Guests are asked to log in first.
* Saved profiles appear under My Account > Size profiles, where the customer can remove them. If that page shows a 404, visit Settings > Permalinks and press Save once.
* Saved profiles are included in WordPress personal data export and erase tools (Tools > Export / Erase Personal Data).
* Settings > Saved sizes lets you turn this off and set a retention period (default 24 months of no updates, then deleted automatically).
* Maximum 10 saved profiles per customer. Editing a saved profile and not saving again keeps the older saved version.
* Review the consent wording (Edit all popup text) with the client's privacy policy.

== Notes ==

* Supports variable products only.
* If a variation swatch plugin is used, the plugin sets the hidden attribute select and clicks the matching swatch if it did not update.
* Uninstalling the plugin removes its settings, rule sets, counters and product overrides.

== Size charts ==

Go to WooCommerce > Mode Lagos Size Finder > Size Charts tab, add a chart per category (Shirts, Bottoms, Footwear...), paste the table (one row per line, columns separated by | or tabs from a spreadsheet, first line = headers) and tick the categories. Optionally add a how-to-measure image and text and a fit indicator. Use "Highlight column" to say which column holds the size the finder recommends (a column with 32, 34... or S, M, L).

== Changelog ==

= 1.13.0 =
* Footwear finder: new rule-set estimate "Foot length in cm (footwear)". One question (foot length with a how-to-measure note), room added, matched to a footwear chart column.
* Size Demand tab: how often each size was recommended per product, next to current stock, with sold out and low-for-demand flags. Needs Anonymous analytics on.
* Send my size: result-screen link that opens the product page with the answers filled in, saved as a separate "Shared size" profile on the other person's device. Can be switched off.

= 1.12.0 =
* Option pictures: replace any of the nine shoulder, stomach and fit drawings with your own image from the Media Library (Size Finder tab, Option pictures). Reset restores the original drawing.

= 1.11.0 =
* Between sizes tip: when a result sits near the edge of a size, one line names the closest size and the neighbouring in-stock size, with a link to switch (and back). Closest size stays the default. Can be turned off in settings; wording editable.

= 1.10.2 =
* Redrawn stomach illustrations (flat, average, fuller) with a natural side profile and an even step between each.

= 1.10.1 =
* Clearer short sleeve shirt chart names: "Short Sleeve Shirt (Normal Size)" and "Short Sleeve Shirt (Oversized)". Running "Add starter charts" renames the old ones in place.
* Shirt rule sets renamed "Shirts - Normal Size" and "Shirts - Oversized".

= 1.10.0 =
* Size charts now use a spreadsheet-style grid editor: type in cells, add or delete rows and columns, paste straight from Excel or Google Sheets. "Edit as text" is still available.

= 1.9.0 =
* Chest estimate for shirts: rule sets can now estimate chest size (from height, weight, age, stomach, shoulders and fit) and match it to the Chest column of a size chart. Set under "How the size is estimated" in the rule set.
* Tunable estimate: base chest, BMI factor, height factor and ease allowance.
* Starter shirt rule sets split into Shirts and Oversized Shirts.

= 1.8.0 =
* One set of sizes for chart and finder: a rule set can take its letter sizes from a size chart (pick the chart and the Waist column), so sizes are edited in one place.

= 1.7.1 =
* Starter rule sets: one click pre-fills letter-size rule sets for pants, joggers, shorts and shirts from the Mode Lagos size charts (also resets them).

= 1.7.0 =
* Size Finder, Size Charts and Fit Report are now tabs on one admin page.
* Autofill and reset by link: ?sfw_h=175&sfw_w=80&sfw_a=34&sfw_stomach=average&sfw_fit=regular (cm / kg) fills the finder; ?sfw_size=M or ?sfw_size=34 sets a known size; add sfw_open=1 to open the popup; ?sfw_reset=1 clears the shopper's saved answers.
* A "Start over" link on the first step of the popup.

= 1.6.0 =
* Fit Report (Fit Report tab): compares the size suggested with the size bought and whether it was returned, per rule set, with hints for tuning. Order screens show "Size finder suggested M". No personal data is stored.

= 1.5.1 =
* [size_badge] shortcode for Elementor loop items and custom product cards.

= 1.5.0 =
* Size badge on shop and category listings: shoppers who have used the size finder see "Your size: M" (or "Your size is sold out") under each product. Can be switched off in settings.

= 1.4.0 =
* Letter-size mode: a rule set can now match products whose size options are S, M, L, XL (set Size options on the product to Letters). Results, chart highlighting and auto-selection all work with letters.

= 1.3.1 =
* Size Charts page: one-click starter charts (the nine charts Mode Lagos uses today), categories matched by name.

= 1.3.0 =
* New: Size Charts (Size Charts tab). Per-category size tables with a Size guide button, optional how-to-measure image and text, and a fit indicator. Works on products without the size finder (for example footwear).
* The size finder result links to the chart and highlights the recommended row.
* Per-product chart override; [size_guide] shortcode; charts included in import/export.

= 1.2.3 =
* Fit option renamed to Regular; result cards stay readable when a theme restyles button hover states; remove links grouped together.

= 1.2.2 =
* Tidier test panel, import/export and analytics on mobile; letter sizes now pre-filled with starter values.

= 1.2.1 =
* Tidier rule set admin: grouped adjustment fields, labelled size inputs, consistent field widths on mobile.

= 1.2.0 =
* New button position: below the size options.
* Button alignment: left, centre or right.
* Editable button corner radius, or match the theme's own buttons.
* Colours: use your brand colour or match the theme's Add to cart button (falls back to brand colour).
* Results now also show letter sizes such as Medium (M), mapped per rule set in the admin.


= 1.1.0 =
* Save For Me (account profiles with consent), Buy For Someone profiles, My Account page, privacy export/erase, retention clean-up, wine default colour.

= 1.0.0 =
* First release.
