=== WindCodex AI Agent Control ===
Contributors: windcodex
Tags: mcp, ai-agent, ai, permissions, woocommerce
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Control what AI apps such as Claude or ChatGPT may do on your site: per-tool permissions, a destructive lock and a kill switch.

== Description ==

**Let AI work on your site. You decide what it may touch.**

**WindCodex AI Agent Control** connects AI apps (Claude, ChatGPT or another MCP client) to your WordPress and WooCommerce site and lets you choose exactly which tools they may use. No code and no WindCodex account: the app connects straight to your site.

Whether you want help writing posts, tidying media, answering comments or looking up orders, every tool is rated Read, Write or Destructive, and an AI app can call only the tools you grant.

= How It Works =

1. Install and activate the plugin. Access starts as View only.
2. Go to **AI Agent Control > AI Agent > Connect** and copy the connector address.
3. In the AI app, add a custom connector with that address.
4. Sign in to WordPress as an administrator and approve. The approval screen shows what the app may do.
5. The AI app now sees only the tools you granted.

= Why Site Owners Choose AI Agent Control =

* **Start safe** – New connections can look, not change. Write tools stay off until you turn them on.
* **Protect your content** – Destructive tools stay locked until you allow them in three places.
* **Keep customer details private** – Names, emails, phone numbers and addresses are masked in results by default.
* **Stop everything at once** – One kill switch disconnects every AI app.
* **Know what happened** – The activity log lists the calls, including refused ones.
* **Keep your password to yourself** – The AI app never gets it, only the access you set.

= 3 Risk Levels =

**Read**
The tool only looks: list, search and read. View only grants every rated Read tool.

**Write**
The tool creates or changes something, such as writing a post or replying to a comment. You turn these on yourself.

**Destructive**
The tool removes something, such as moving a post to the trash. It needs write access and both delete switches under AI Agent > Safety.

A tool nobody has rated is treated as Write, or as Destructive when its name says it deletes or replaces things. Never as Read.

= What's Included =

* **40 built-in tools** – Posts, pages and other content types (list, search, read, create, update, schedule, duplicate, trash and restore, revisions), categories, tags and other taxonomies, the media library, classic and block theme menus, comments, users (read only), and a site overview and cache clearing.
* **One permission table** – Tools registered by WordPress, WooCommerce and your other plugins are listed beside the built-in ones, grouped by plugin. Each new one starts with no access.
* **Per-tool permissions** – None, Read or Write for each tool, or for a whole section at once.
* **Two profiles** – No access and View only.
* **WordPress permissions still apply** – Built-in tools check the same capability the action needs in wp-admin, for the post, file or comment it touches.
* **One-address connect** – Steps for Claude, ChatGPT, Grok, Cursor and Claude Code. The app registers itself (RFC 7591) and gets no access until you approve it.
* **Access tokens** – For apps that cannot sign in: 30 days, 90 days or 1 year, shown once and stored only as a hash.
* **Access expiry** – End access after 1 hour, 24 hours, 7 or 30 days, or on a date you pick. Nothing is deleted.
* **Customer-detail masking** – Also covers postcodes, IP addresses and order notes. It is best effort, not a guarantee, and it skips content tools so masked text is never written back.
* **Kill switch** – Under Settings and in the admin bar. Nothing is deleted.
* **Activity log** – The 100 most recent calls from the last 7 days, with totals, search and risk and period filters. Arguments and results are not stored.
* **Site knowledge** – Share pages, posts and notes you pick, such as shipping and returns, so AI apps answer from what your site says.
* **Connection checks** – The Test connection button says which step fails, including your server's Authorization header and sign-in addresses.
* **Support information** – Versions, tables and states, ready to copy. No keys, secrets, tokens, names or addresses.
* **Rate limit** – 120 calls per minute for each app.

= Works With =

* **Claude, ChatGPT, Grok, Cursor and Claude Code** – Connect with one address.
* **Any other MCP client** – Sign in, or use an access token.
* **WooCommerce** – Its order and product tools appear in the same permission table. This plugin lists and controls them; it does not create them.
* **WordPress Abilities API** – Tools other plugins register there are listed and controlled too.

You can connect any number of AI apps. Each needs your approval, and the same permissions apply to all of them.

= Who Uses AI Agent Control =

* Writers and editors who want an AI app to draft and update posts, but never delete them
* Store owners who want to ask about orders and products with customer details masked
* Agencies giving an AI app temporary access that ends by itself
* Site owners who want to see what an AI app did before trusting it with more

= What AI apps can never do =

AI apps work with your content and data only. The plugin never gives them a way to install, activate, update or delete plugins or themes, update WordPress, create or change users and roles, edit files or code, or change site settings. If another plugin registers a tool that does one of these, AI Agent Control refuses it for every AI app, whatever the permission table says, and shows it as always blocked. As a second layer, while any tool from another plugin runs, WordPress treats those administrator capabilities (such as install_plugins, update_core, edit_users and edit_themes) as not held, so a tool that needs one fails even if it was not caught by name. The tool that runs other tools by name is blocked too. No WindCodex server sits between your site and the AI app: the app connects straight to your site, and you can disconnect it or stop everything at any time.

= What the AI app receives =

When the AI app calls a tool, the result goes back to that app: for example the title and text of a post it reads, a list of categories, a comment, or, if you grant a WooCommerce tool, order or product details (customer details are masked by default). The AI app is a service run by another company (such as Anthropic for Claude or OpenAI for ChatGPT), so that content leaves your site and is handled under that company's terms and privacy policy. Grant only the tools the job needs. See External services below.

= What It Keeps Safe =

* **Hashed credentials** – Client secrets, authorization codes and tokens are stored only as SHA-256 hashes.
* **Modern sign-in** – Authorization code flow with PKCE (S256). Access tokens last one hour; refresh tokens last 30 days and rotate. Each code and token works only with the app it was issued to.
* **Safe redirects** – HTTPS only, or plain HTTP to the local machine.
* **Administrators only** – A connection stops working if the person who approved it loses the role or is deleted.
* **Protected actions** – Every admin action is checked with a nonce and an administrator capability.
* **No side doors** – Tools that run other tools by name, such as the MCP Adapter's `execute-ability`, are always blocked.

= Good to Know =

* AI Agent Control only governs its own connector. Other connectors, such as the MCP Adapter plugin, are not limited by these permissions. The plugin warns you when it detects the MCP Adapter.
* The AI app must reach your site over HTTPS, so a site on `localhost` cannot be used with Claude's website connectors.
* Ratings from other plugins are only as good as the plugin makes them. You can change any rating under Settings > Tools.
* This plugin controls what an AI app may do on your site. It cannot control what that app does with what it reads.

= For developers =

* `wcac_blocked_abilities` – tools that are never available to AI apps.
* `wcac_rate_limit_per_minute` – calls per minute for each app (default 120).
* `wcac_redaction_applies` and `wcac_pii_key_pattern` – which tools get masking, and which field names are masked.
* Register a tool with `wp_register_ability()` and set `meta.annotations.readonly` or `meta.annotations.destructive` so AI Agent Control rates it correctly.

= Requirements =

* WordPress 6.9 or later (the Abilities API)
* PHP 7.4 or later
* Pretty permalinks (any setting other than "Plain")
* HTTPS on a publicly reachable domain
* A web server that passes the `Authorization` header to PHP. Some hosts do not. See the questions below.

= AI Agent Control Pro =

This free plugin gives every connected AI app the same permissions. AI Agent Control Pro is a paid upgrade, sold on windcodex.com, for sites that need more:

* **Separate access for each AI app** – Its own agent, permissions and sign-in.
* **100 built-in tools** – Adds SEO, image optimization, page blocks, widgets, bulk edits, redirects and more.
* **Approvals** – Hold risky calls until you approve them.
* **WooCommerce store limits** – Cap price changes, discounts, refunds and coupons.
* **Undo** – Reverse changes made with its built-in tools for 30 days.
* **Longer activity log** – 90 days, with CSV export and alerts.
* **Working hours and allowed IP addresses** – Choose when, and from where, an AI app may act.

Pro replaces the free plugin and keeps your settings. [See AI Agent Control Pro](https://windcodex.com/product/ai-agent-control-pro/?utm_source=wporg&utm_medium=readme&utm_campaign=agent-control)

= Documentation & Support =

* 📖 [AI Agent Control documentation](https://docs.windcodex.com/docs/ai-agent-control/) – setup guides and settings explained
* 💬 [Support forum](https://wordpress.org/support/plugin/windcodex-ai-agent-control/) – questions and problems, answered on WordPress.org
* ⭐ [Leave a review](https://wordpress.org/support/plugin/windcodex-ai-agent-control/reviews/#new-post) – it helps other site owners find the plugin

= More Plugins by WindCodex =

* **[GeoBlock](https://wordpress.org/plugins/windcodex-geoblock/)** – Restrict WooCommerce products by country.
* **[ScraperBlock](https://wordpress.org/plugins/windcodex-scraperblock/)** – Block AI scrapers, price bots and content theft from your WordPress and WooCommerce site.
* **[ReturnDesk](https://wordpress.org/plugins/windcodex-returndesk/)** – Self-service returns, refund requests and RMA management for WooCommerce.
* **[SwitchUser](https://wordpress.org/plugins/windcodex-switchuser/)** – Switch to any user or log in as a customer in one click, with no passwords.

Explore everything at [windcodex.com](https://windcodex.com/).

= Privacy =

The plugin has no tracking or telemetry and contacts no outside server on its own. It keeps its settings, hashed sign-in tokens with the IP address each connected app last used, and an activity log for 7 days that does not store what was sent or returned. What a connected AI app receives is described under External services.

= Bundled Third-Party Code =

The admin screens use icons from Tabler Icons (https://tabler.io/icons), MIT license. They are bundled with the plugin and never loaded from another site.

== Installation ==

1. Upload the `windcodex-ai-agent-control` folder to `/wp-content/plugins/`, or install it from Plugins > Add New.
2. Activate the plugin.
3. Go to AI Agent Control in the admin menu.
4. Under AI Agent > Connect, copy the connector address and add it to your AI app as a custom connector.

= Connecting Claude =

1. In Claude, add a custom connector.
2. Paste the connector address from the Connect tab. It looks like `https://your-site.com/wp-json/windcodex-agent-control/v1/mcp`.
3. Sign in to WordPress when Claude asks and approve.

If your AI app asks for a client ID and secret instead, open the Connect tab, find "Client ID and secret", create them, and enter the credentials in the app's advanced settings.

== Frequently Asked Questions ==

= Which tools can the AI app use? =

The plugin's own 40 tools (Posts and pages, Categories and tags, Media, Comments, Menus, Users and Site maintenance) and 3 site knowledge tools, plus any tools WordPress and your other plugins register through the Abilities API, such as WooCommerce's order and product tools. Each one is listed on the Permissions page, and AI apps can only use the ones you grant.

= What can an AI app do before I change anything? =

Access starts with the View only profile, which grants every rated Read tool: an app can list and read posts, pages, media, menus, comments, user accounts, a site overview, the knowledge you share and what other plugins' Read tools return (for example WooCommerce orders, with customer details masked), and it can change nothing. Write tools stay off until you turn them on, and Destructive tools also need the destructive switch and the site-wide unlock. Pick No access on the first app's consent screen if you want to start from nothing.

= Which pages can an AI app read through site knowledge? =

Only the ones you add on the Knowledge page, and only while they are published and have no password. The app gets the plain text, with no shortcodes run.

= What counts as Destructive? =

For other plugins' tools, whatever the plugin that registered the tool says, unless a built-in rating or your own rating overrides it. For the built-in tools, anything that removes something: moving a post, page or comment to the trash, deleting a category or tag, and removing a menu link. Edits that change something in place, such as updating a post or its alt text, are Write.

= The AI app says "Not allowed". Why? =

The reason is in the message and on the Activity tab: no access to that tool, only read access to a Write tool, destructive tools locked site-wide, the destructive switch off, or a tool that is always blocked.

= Can I connect an app that cannot sign in? =

Yes. Go to AI Agent > Connect and create an access token. The app sends it as a Bearer token. It is shown once and stops working when you disconnect all apps.

= Can I connect more than one AI app? =

Yes. Claude, ChatGPT and others can all be connected, each after you approve it. The same permissions apply to all of them.

= How do I disconnect an AI app? =

Go to AI Agent > Connect and choose Disconnect all. To clear everything and start again from View only, press Reset agent under AI Agent > Manage.

= Every call returns 401 even though I connected. =

Your server is probably removing the `Authorization` header before PHP sees it. Run Test connection under AI Agent > Connect to confirm. Add this line to `.htaccess`, inside the `<IfModule mod_rewrite.c>` block just under `RewriteEngine On`:

`RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]`

= The connector cannot find the sign-in settings. =

The addresses `/.well-known/oauth-authorization-server/wcac` and `/.well-known/oauth-protected-resource/wcac` must reach WordPress. Some Nginx setups block paths that start with a dot, and some security plugins or CDNs do too. Open both addresses in a browser; each should show JSON.

= What happens to my data when I delete the plugin? =

By default, your permissions, settings, ratings and the activity log stay, but sign-in tokens, pending codes and the client secret are always removed. To remove everything, turn on "Delete all AI Agent Control data too" under Settings > General before you delete the plugin.

= Does it send my data anywhere? =

The plugin itself does not contact any outside server, and it has no tracking or telemetry. But the AI app you connect is an outside service: whatever its granted tools return (post text, media details, comments, the knowledge you share, and the results of other plugins' tools you grant) is sent to that app when it calls them. See External services below.

== External services ==

This plugin does not call any outside server on its own. It answers requests from the AI apps you connect and approve, such as Claude (Anthropic), ChatGPT (OpenAI), Grok (xAI) or Cursor (Anysphere).

What is sent, and when: only when the connected AI app calls a tool you granted, the plugin sends that tool's result back to the app. Depending on the tools you grant, this can include the title, text, status and dates of posts and pages, category and tag names, media file details, menu items, user accounts (display name and role; email addresses are masked by default), a site overview (versions, theme and plugins), comments with the commenter's name (their email address is masked by default), the pages and notes you share on the Knowledge page, and the results of any tool from WordPress or another plugin you grant, such as WooCommerce order and product details (customer names, emails, phone numbers and addresses are masked by default). Nothing is sent before you approve the app, and nothing is sent after you disconnect it or press the kill switch.

That data is then handled by the company behind the AI app, under its own terms and privacy policy:

* Claude (Anthropic): https://www.anthropic.com/legal/consumer-terms and https://www.anthropic.com/legal/privacy
* ChatGPT (OpenAI): https://openai.com/policies/terms-of-use and https://openai.com/policies/privacy-policy
* Grok (xAI): https://x.ai/legal/terms-of-service and https://x.ai/legal/privacy-policy
* Cursor (Anysphere): https://cursor.com/terms-of-service and https://cursor.com/privacy

The Test connection button sends requests to your own site's address only.

== Screenshots ==

1. Activity: calls per day, what was changed or blocked, and a log of every call.
2. Connect an AI app from one address, with steps for Claude, ChatGPT, Grok, Cursor and Claude Code.
3. Safety: two delete switches, hidden customer details and an end date for access.
4. Permissions: choose what AI apps may read or change, tool by tool.
5. Tools: a risk rating for every tool, which you can change.
6. Knowledge: share pages and notes AI apps can answer from.
== Changelog ==

= 1.1.0 =
* New: simpler layout with AI Agent, Activity and Settings tabs, and Knowledge in the menu.
* New: AI Agent shows what needs your attention, then Connect, Permissions, Safety and Manage.
* New: Activity replaces the Overview, with a calls per day chart.
* New: share several pages and posts to Knowledge at once.
* Improved: tabs open and settings save without reloading the page.
* Improved: both delete switches are together under AI Agent > Safety.
* Improved: emergency stop, sign-in callbacks and Reset agent are under AI Agent > Manage.
* Improved: one Test connection button, with connected apps shown at the top.
* Improved: Tools moved under Settings, with simpler Permissions, Activity and Knowledge screens.
* Added a Help menu and a PRO Features tab.

= 1.0.0 =
* Initial release: View only access ready on activation, 40 built-in tools for posts, pages, categories, media, menus, comments, users and the site, site knowledge, one permission table for the tools other plugins register, per-tool permissions with No access and View only profiles, risk ratings, destructive lock, one-address connect with steps for Claude, ChatGPT, Grok, Cursor and Claude Code, access tokens for apps that cannot sign in, expiry, Reset agent, customer-detail masking, kill switch, a 7-day activity log, a connection check, support information and a test button.

== Upgrade Notice ==

= 1.1.0 =
New menu and tabs. Your permissions and settings stay as they are.

= 1.0.0 =
First release.
