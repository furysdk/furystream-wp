=== FuryStream ===
Contributors: furystream
Tags: video, embed, shortcode, block, streaming
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Embed FuryStream videos with a shortcode or block. Optional auto-post of new videos and a stats widget.

== Description ==

Embed FuryStream videos with `[fs:FILEID]`, `[fs id="FILEID"]` or the FuryStream block. No API key is needed for embedding.

With an optional read-only API key (scopes: account:read, files:read, stats:read, earnings:read) you also get:

* A video picker in the block editor.
* Auto-post: every 15 minutes new ready videos become posts (off by default).
* A dashboard widget with views for the last 30 days and your balance.

The plugin only embeds and reads. It never uploads videos and never changes the player.

== Installation ==

1. Upload the plugin zip in Plugins > Add New > Upload Plugin, or copy the `furystream` folder to `wp-content/plugins`.
2. Activate it.
3. Write `[fs:FILEID]` in a post.

== Frequently Asked Questions ==

= Do I need an API key? =
No. Only the picker, auto-post and the dashboard widget need one.

= Does auto-post publish my old videos? =
No. The first run only notes existing videos, unless you tick "Also import existing videos".

= Is my key shown on the site? =
No. It is stored on the server and shown masked in settings.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
