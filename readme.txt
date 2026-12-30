=== Persel – Live Chat & Customer Support ===
Contributors: cortexshadow
Tags: customer support, website chat, chat widget
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your WordPress site to Persel. Help customers find products, get answers, and reach your team through a single chat widget.

== Description ==

= A unified product for winning customers, not just answering them. =

Persel brings an AI assistant and your team inbox together in one place. Customers can ask questions, explore products, and get help without leaving your website.

Your AI assistant uses your product catalog, knowledge base, and store policies to answer everyday questions. When a conversation needs a human touch, your team can pick up where the assistant left off, with the conversation history already there.

For online stores, Persel can also help shoppers compare products, understand their options, and find what suits them before they buy.

= What you can do with Persel =

* Answer customer questions around the clock.
* Help shoppers discover and compare products.
* Manage customer conversations in a shared inbox.
* Give your assistant access to your business knowledge.
* Customize the chat widget to match your website.

= Getting started =

This plugin connects your WordPress website to Persel and installs the chat widget automatically. There's no need to edit your theme or copy a script.

Once connected, you can manage your conversations, assistant settings, and widget appearance directly in Persel.

You'll need a [Persel account](https://persel.vercel.app/) with your website registered. Product recommendations require a connected product catalog.

= External service and privacy =

The plugin requires [Persel Cloud](https://persel.vercel.app/) to load the widget, deliver its settings, and generate replies.

* **Connecting your site.** When you select **Connect to Persel**, your browser sends your site address, callback URL, and a security challenge to Persel Cloud at `/integrations/wordpress/authorize`. After you approve, WordPress sends the authorization grant, PKCE verifier, site address, and callback URL to `/api/v1/integrations/wordpress/exchange`. If the WordPress installation and public site use different directories, Persel Cloud checks your public REST API index (`wp-json/`) to verify the admin address.
* **Loading a page.** When the site address matches the one you connected, the visitor's browser requests `/widget-loader` and `/widget-settings` from Persel Cloud. It may also request `/widget-launcher.css` if the site's security policy blocks inline styles. Persel Cloud receives the visitor's IP address, user agent, request time, and any origin or referrer the browser sends. WordPress doesn't need to contact Persel Cloud for each page view.
* **Using chat.** Hovering over, focusing on, or clicking the chat button loads the chat frame. Persel Cloud processes visitor messages using its hosting and AI model providers. The widget also sends the current page address and referrer, limited to the origin and path. It excludes query strings and fragments.
* **Browser storage.** The widget stores a pseudonymous session ID (`__perselChatWidgetSession__`) in `localStorage`. It expires after seven days of inactivity. A site-specific credential (`persel:visitor:<publicId>`) may also be stored there to restore conversation access. The chat frame uses `sessionStorage` for the selected conversation, drafts, and scroll position. The widget sets no advertising, tracking, or profiling cookies.

[Terms of Service](https://persel.vercel.app/terms) | [Privacy Policy](https://persel.vercel.app/privacy)

== Installation ==

You'll need WordPress 6.3 or later, PHP 7.4 or later, and permission to install plugins and manage site settings.

1. Sign in to Persel and register the exact HTTPS address shown under **Settings → General → Site Address (URL)** in WordPress.
2. In WordPress, go to **Plugins → Add New Plugin**, search for **Persel**, and select **Install Now**, then **Activate**.
3. If you already added a Persel script to your theme or tag manager, disable it to avoid loading the widget twice.
4. Go to **Settings → Persel** and select **Connect to Persel**.
5. Sign in if prompted. Check the account and site address, then select **Connect WordPress**.
6. Back in WordPress, check that **Settings → Persel** shows **Connected** and the expected account.
7. Clear your page cache if you use one. Open a public page in a private browser window and check that one chat button appears. Send a test message to verify the connection.

== Frequently Asked Questions ==

= Where do I change the greeting or appearance? =

In WordPress, go to **Settings → Persel** and select **Open Persel**. Edit the greeting and appearance in your widget settings.

= Why doesn't Persel recognize my site? =

Check that you're signed in to the right account. The HTTPS address must match exactly, including any www prefix, subdomain, port, or subdirectory. If the address is missing or listed more than once, correct it in Persel and try again.

= Why isn't the chat button visible? =

Check the connection in **Settings → Persel** and make sure the widget is enabled in Persel. Clear your site and CDN caches, then try a public page in a private window. If you moved or cloned the site, reconnect it at the new address.

The visitor's browser must be able to reach Persel Cloud. If you use a Content Security Policy, check that `script-src`, `connect-src`, `frame-src`, and `style-src` allow `https://persel.vercel.app`.

= What happens if I disconnect or remove the plugin? =

**Disconnect** removes the local connection and stops the plugin from adding the widget to pages. Deactivating the plugin also stops the widget but keeps the connection for later. Uninstalling removes the connection settings across all sites on a multisite network.

All three actions cancel pending connection attempts. They don't contact Persel Cloud, delete your account or conversations, or remove scripts you installed manually. Clear your page cache to remove any cached copies of the widget.

= Where can I get help? =

Visit the [Persel support forum](https://wordpress.org/support/plugin/persel/). Include the error message and steps to reproduce it. Remove personal details from screenshots and never share passwords or authorization links.

== Screenshots ==

1. Check the site address and connect your Persel account.
2. Check the connected account and open Persel, switch accounts, or disconnect.
3. Reconnect the widget after your site address changes.

== Changelog ==

= 1.0.0 =
* Initial release. Connect WordPress to Persel and install the chat widget on public pages.
