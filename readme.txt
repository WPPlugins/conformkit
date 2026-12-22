=== ConformKit – EU Legal Guarantee Notice ===
Contributors: andreacreativesoft
Tags: compliance, consumer rights, legal guarantee, warranty, woocommerce
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The EU legal guarantee notice in every EU language, the GARAN label, the
withdrawal button, Omnibus prices and defect claims.

== Description ==

From 27 September 2026, every trader selling goods to consumers in the EU must
display the harmonised notice on the legal guarantee of conformity, in a
prominent manner, in the language of the country where the goods are offered.
Online, it must be shown in colour.

ConformKit displays the official notice as published in the Official Journal.
It does not redraw it, does not translate it and does not write its own legal
text — the notice has no editable element, and a redrawn notice is not the
notice.

= The notice =

* Creates a dedicated notice page on activation
* Shortcode `[conformkit_notice]` for anywhere else
* Optional link in the footer, on the WooCommerce product page and at the checkout (classic and block-based), as a link or a popup
* Picks the language from your site automatically, including WPML and Polylang
* Falls back to English when a language is missing — never to an invented notice
* Links through to the official text of the regulation in the same language
* All 24 official EU languages, in colour, as required online

= For WooCommerce shops =

Every module is off until you turn it on, under ConformKit > Shop. Nothing is locked.

* **GARAN label** (Annex II of Regulation (EU) 2025/1960) for products whose producer offers a commercial guarantee of durability longer than two years. You enter the years, the producer and the model on the product; ConformKit fills in only those fields, in the Inter font, and leaves the rest of the official label untouched. Full label or nested display that opens on the first click or tap. Shortcode `[conformkit_garan]`.
* **Withdrawal button** (Directive (EU) 2023/2673): a two-step "Withdraw from contract here" / "Confirm withdrawal" form, with the official button wording of Article 11a in the language of the notice (24 EU languages), saved before any email is sent, with a confirmation to the customer, a link in My Account and the order emails, a list of requests in the admin and CSV export. Shortcode `[conformkit_withdrawal]`.
* **Model withdrawal form** (Annex I(B) of Directive 2011/83/EU) with the official text in all 24 EU languages (EUR-Lex), filled in with your company details, printable and as PDF. Shortcode `[conformkit_withdrawal_model]`.
* **Lowest price of the last 30 days** next to every discount (Omnibus, Article 6a of Directive 98/6/EC). The price history is written when a product is saved, so the shop pages make no extra database queries. A warning tells you when the crossed-out price is not that price.
* **Product safety (GPSR), batteries, security updates (CRA), EU operator:** one click in ConformKit > Shop installs the free companion plugin [ConformKit Product Compliance Fields](https://wordpress.org/plugins/conformkit-product-compliance-fields/), which adds these fields per product, per category and shop-wide. ConformKit reads them for its checks.
* **Defect claim form** under the legal guarantee of conformity: the customer chooses repair, replacement, a price reduction or ending the contract. Each claim is saved, confirmed by email and listed in the admin with CSV export. Shortcode `[conformkit_claim]`.
* **Company details** in the footer or anywhere with `[conformkit_company]`.

= What it does not do =

* It does not give legal advice. Responsibility for displaying the notice
  correctly, and for the accuracy of anything you enter, remains with you.
* It does not decide whether the obligation applies to you. Services are not
  covered, and food and the other cases in Article 3(3) of Directive 2011/83/EU
  are excluded.
* It does not decide whether a product qualifies for the GARAN label: only the
  producer can offer a commercial guarantee of durability.

= Where the notice comes from =

The notice is Annex I of Commission Implementing Regulation (EU) 2025/1960, as
published in the Official Journal of the European Union and available on
EUR-Lex in each official language.

= Legal =

Content published by the European Commission is reused under CC BY 4.0, in line
with Decision 2011/833/EU.

The GARAN label is filled in with the Inter typeface (SIL Open Font License
1.1), as Annex II requires. The PDF of the model withdrawal form embeds a subset
of DejaVu Sans (Bitstream Vera licence). Both licences are in assets/fonts.

The admin screens use the Montserrat typeface (SIL Open Font License 1.1),
bundled with the plugin; no font is loaded from the web.

ConformKit makes no external requests. The GARAN images are generated on your
own server and saved in wp-content/uploads/conformkit/garan.

ConformKit is an independent product. It is not affiliated with, endorsed by, or
sponsored by the European Commission or any institution of the European Union.

More from the developer: https://andreacreative.ro/plugins/

== Frequently Asked Questions ==

= Does this apply to my shop? =

The notice applies to traders selling goods — tangible movable items — to
consumers in the EU. Services are not covered, and food and the other cases in
Article 3(3) of Directive 2011/83/EU are excluded. If you are unsure, ask a
lawyer, not a plugin.

= Why is the notice an image and not text? =

Because Annex I of Regulation (EU) 2025/1960 has no editable element. The
notice is reproduced as published.

= Which languages are supported? =

All 24 official EU languages, for the notice itself. The plugin interface ships
translated into six and grows through translate.wordpress.org.

= Will updating turn on the new shop features? =

No. The withdrawal button, the Omnibus price, the GARAN label, the claim
form and the product page link are all off until you
turn them on. The price history starts recording right away, so the 30 days
are there when you need them.

= Does it work with the new block-based checkout? =

Yes. The reminder is added after the checkout block as well as on the classic
checkout, and it is printed only once either way.

== Screenshots ==

1. The official notice on the shop's own guarantee page, in the language of the country where the goods are offered.
2. The reminder at checkout, opening the notice without taking the customer away from the order.

== Changelog ==

= 0.8.1 =
* Withdrawal form: the one-withdrawal-per-order rule is checked again at confirmation, so two open confirmations cannot save two statements.
* Setup wizard: each screen has its own page title.
* Uninstall also removes the button label setting.

= 0.8.0 =
* New: setup wizard. Short screens for your country and language, where the notice appears, your company, the shop tools and the country rules, with a summary of what is still missing. It opens once after a new installation and can be run again with the Setup button. Sites that update are left as they are.
* Fix: the notice and the GARAN label also show on product layouts made with Elementor Pro, once, under the add to cart form.
* Fix: two Romanian texts with a number were always shown in English.
* Fix: a wrong address in the hidden URL field goes back to the saved one.
* Country rules: the hints name the widgets that your version of ConformKit Pro has.
* Country rules: Belgium follows the law of 30 October 2026 (businesses must take part before the Consumer Ombudsman Service from 1 January 2027). Cyprus, Malta and the Netherlands now cite the national law.
* Developers: filters conformkit_setup_steps and conformkit_setup_checks, action conformkit_setup_done; hooks conformkit_withdrawal_external, conformkit_withdrawal_prefill and conformkit_withdrawal_saved for contracts made outside WooCommerce.

= 0.7.2 =
* Country rules: choose the country of your shop (all 27 EU countries) and see what that country asks you to show, with the legal basis. Romania: the ANPC SAL pictogram. France: the consumer mediator. Portugal: new link to the electronic complaints book, shortcode [conformkit_complaints_book]. Other countries: your consumer dispute body.
* Dispute body: new e-mail and phone fields, and your own statement for shops in Germany and Slovenia. A warning lists the details still missing. Existing settings and the shortcode [conformkit_mediator] keep working.
* Fix: the options under a switch are hidden while it is off.
* Fix: the colours of the Finnish and Swedish flags.

= 0.7.1 =
* Header: the status pill shows the flag of each language served; a separator before the Advanced tab.
* Settings: an invalid address in a hidden panel or box is shown and reported instead of a silent Save.
* Small screens (320 px): the header buttons wrap, no horizontal scroll.
* Screen readers hear "unsaved changes" on a tab with a dot.
* Montserrat (SIL Open Font License 1.1) is bundled for the admin screens.

= 0.7.0 =
* New admin design: one header with the notice status, tabs for every ConformKit screen, settings in cards.
* Settings: live preview of each link, copy buttons for the shortcodes, a dot on tabs with unsaved changes.
* Shop, Withdrawals and Claims use the same look. No setting or stored value changed.

= 0.6.5 =
* Mediator settings: the "Show in the footer" choice is kept when the mediator switch is turned off and comes back when it is turned on again.
* Block checkout: the legal guarantee reminder is moved above the terms at most once per screen refresh, so changing the payment method stays smooth.

= 0.6.4 =
* Security: without WooCommerce, the withdrawal form now limits confirmation emails (3 per recipient per day, 20 per site per hour; filters conformkit_withdrawal_mail_per_day / conformkit_withdrawal_site_per_hour) and caps field lengths (name 100, reference 64, items 2000, address 300).
* The custom withdrawal button text is cleaned on every save and when shown.
* Coding standards: Elementor widget file renamed after its class; alignment fixes.

= 0.6.3 =
* The SAL pictogram is shown in an exact 250 x 50 box (Order ANPC 270/2026), scaled down on narrow screens.
* Settings switches have enough contrast (WCAG 1.4.11): grey when off, blue when on.

= 0.6.2 =
* No duplicates: when the SAL pictogram, the mediator details or the withdrawal link are already placed on a page (shortcode, Elementor widget or block), the automatic footer does not add them again.

= 0.6.1 =
* Romanian translation included (ro_RO), for all plugin texts (form, emails, settings).
* Forms have a clean default look that works with any theme: dark grey fields with rounded corners (4 px) and a black button with white text. Elementor and ConformKit Pro styles still override it.
* Romanian sites: the withdrawal button and link now read "Retragere din contract" by default (a clear wording accepted by OUG 34/2014 art. 11^1).
* New setting "Button and link text": your own clear wording for the withdrawal button and link; empty uses the default.
* The withdrawal and claim forms have 24 px of space above them.
* The withdrawal link has no padding of its own, so it fits any footer; the automatic footer bar keeps its spacing.

= 0.6.0 =
* The withdrawal button, the model withdrawal form and the company details now work without WooCommerce too (services, bookings, any website). Without WooCommerce the customer enters the contract reference and what they withdraw from; the statement is saved first, then emailed to the customer and to you. The lowest-price, GARAN, product page, checkout and defect claim modules still need WooCommerce.
* New: [conformkit_withdrawal_link] shortcode and, with Elementor, a "Withdrawal link" widget, to place "Withdraw from contract here" in a footer you build yourself.

= 0.5.7 =
* Settings: the WooCommerce checkout and product page options show only when WooCommerce is active.

= 0.5.6 =
* Romania, ANPC SAL pictogram: ConformKit now includes the pictogram (SVG, 250 x 50), so there is nothing to download or choose. One switch on the ConformKit page shows it in the footer, linked to https://reclamatiisal.anpc.ro; the [conformkit_anpc_sal] shortcode places it anywhere.
* France, consumer mediator: one switch turns it on (details, shortcode); a second switch inside shows it in the footer.
* Settings: on/off choices are now switches. On the ConformKit page and on ConformKit > Shop, a setting's options and notes show only while its switch is on.

= 0.5.5 =
* The close button of the GARAN side panel keeps its own look when the theme styles buttons.

= 0.5.4 =
* GARAN nested display: the strip now opens the full label in a side panel instead of expanding in place, so the page content does not move.
* Checkout reminder now sits above the terms text ("By proceeding with your purchase..."), on the block and the classic checkout.

= 0.5.3 =
* Hardening: claims created by extensions (ConformKit_Claim::create) are cleaned the same way as the claim form.

= 0.5.2 =
* The model withdrawal form now uses the official text of Annex I(B) of Directive 2011/83/EU (as amended by Directive (EU) 2019/2161) in all 24 EU languages, in the language of the notice, on the page and in the PDF. Source: EUR-Lex, each language version. In Irish the official text has only the first line in Irish; the rest is published in English and kept that way.
* The withdrawal button and the confirmation button use the official wording of Article 11a of Directive 2011/83/EU (inserted by Directive (EU) 2023/2673) in the language of the notice. The confirmation button now reads "Confirm withdrawal", as the Directive requires. Filter `conformkit_official_text` for an equivalent unambiguous wording.
* The model form PDF link answers only when the withdrawal module is on, and the PDF is cached for a day.
* New: France, consumer mediator. The French Consumer Code (articles L.616-1 and R.616-1) asks traders to show the details of their consumer mediator visibly on their website, including the mediator's website. Enter the mediator's name, postal address and website on the ConformKit page and show them in the footer, or place them with the [conformkit_mediator] shortcode. Off by default; ConformKit shows only what you enter.
* New: Romania, ANPC SAL pictogram. Order ANPC 270/2026 (Monitorul Oficial 420 of 19 May 2026) asks shops selling to consumers in Romania for one SAL pictogram of 250 x 50 pixels linking to https://reclamatiisal.anpc.ro; the SOL pictogram is no longer used. Download the official pictogram from anpc.ro, choose it on the ConformKit page and show it in the footer, or place it with the [conformkit_anpc_sal] shortcode. ConformKit does not ship or change the image. Off by default.
* New: check for the old EU online dispute resolution (ODR) link. The EU ODR platform was closed on 20 July 2025 (Regulation (EU) 2024/3228). On the ConformKit page, one click looks for links to ec.europa.eu/consumers/odr in pages, posts, products, Elementor content, menus and widgets, and lists them with an Edit button. For normal content a second button removes the link and keeps its text (WordPress keeps a revision). Nothing runs on its own.
* Privacy: withdrawal statements and defect claims are included in Tools > Export Personal Data and Erase Personal Data. Erasing follows the WooCommerce setting "Remove personal data from orders": when it is off they are kept as order records and the request says so; when it is on, name, email, address, note and defect text are anonymised (the products and dates stay).
* For developers: `ConformKit_Claim::create( $order, $data )` saves a defect claim and sends the usual emails (used by ConformKit Pro for claims from My Account).

= 0.5.1 =
* Fix: ConformKit > Shop no longer shows an Install button for ConformKit Product Compliance Fields while that plugin is not on wordpress.org (it gave "Plugin not found"); the button appears as soon as it is available.
* Fix: the lowest-price history is now filled in after activation and updates (it was scheduled too early, before WooCommerce's Action Scheduler was ready); no more "loaded too early" notice.
* Faster pages: the display settings are created at activation and load with the other settings, so no extra database queries on the front end.
* The notice page is only recreated by users who can publish pages, and no longer when you moved it to the trash (an admin notice tells you instead).
* On the notice page the notice image loads first (better Largest Contentful Paint).
* Logged-in customers: the withdrawal and claim forms now check a security token; guests are protected by the honeypot and the rate limits as before.

= 0.5.0 =
* New: GARAN label for the commercial guarantee of durability, full or nested, filled in on the product.
* New: link to the notice on the WooCommerce product page, as a link or a popup.
* Product safety (GPSR) and the other product fields live in the free companion plugin ConformKit Product Compliance Fields; ConformKit > Shop installs or activates it and ConformKit reads its data.
* New: defect claim form under the legal guarantee, with email confirmation, admin list and CSV export.
* New in the free plugin: withdrawal button with confirmation email, model withdrawal form with PDF, company details and the lowest price of the last 30 days. Every module is off until you turn it on.
* Withdrawal form: the per-order limit counts only wrong order/email pairs, the visitor IP is REMOTE_ADDR (filter conformkit_client_ip), and a partial withdrawal can be repeated only after 24 hours.
* Developers: filters conformkit_language (notice language), conformkit_garan_data (GARAN fields), conformkit_notice_file (serve a newer official file, path + URL), conformkit_gpsr_data (GPSR data used by the checks).
* Omnibus: the 30-day window starts when the discount starts, so changing a running discount does not move it.

= 0.4.1 =
* Fix: the checkout popup works again after WooCommerce refreshes the classic checkout. Without JavaScript the link opens in a new tab, so the customer keeps the checkout.
* Fix: a deleted notice page is created again, and an unpublished one is reported in the admin.
* Fix: an unknown language in the shortcode shows the English notice instead of a broken image. Several classes in class="" are kept.
* The notice image has width and height, so the page does not jump while it loads.
* Options are removed when the plugin is deleted. The notice page stays.
* The notice page is no longer checked on AJAX requests or when the link points to your own page.

= 0.4.0 =
* The settings screen script is enqueued instead of printed inline.
* Translations are left to translate.wordpress.org.

= 0.3.0 =
* The checkout reminder can open the notice in a popup instead of sending the
  customer to another page. Uses the browser's own dialog element: no library,
  no page builder required.
* The notice image is only downloaded when the popup is opened.
* Without JavaScript the link still opens the page, so the notice is always
  reachable.

= 0.2.0 =
* The footer link and the checkout reminder can now show an icon, text, or both.
* The link can point to a page of your own instead of the page ConformKit creates.
* Existing sites keep showing exactly what they showed before.

= 0.1.1 =
* The footer link and the checkout reminder load their styles again.
* The settings screen and every admin screen warn when a site language has no
  notice file and the notice falls back to English.
* The admin notice names the exact file the notice is read from.

= 0.1.0 =
* First release: the harmonised notice, page, shortcode, footer link and
  WooCommerce checkout reminder.
