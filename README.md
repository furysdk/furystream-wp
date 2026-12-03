# FuryStream for WordPress

Put FuryStream videos on your WordPress site with one short code. It is for site owners who host videos on FuryStream and want them in posts and pages. It also has an optional auto-post feature that turns your new videos into posts.

You do not need an API key to embed videos. The key is only for picking videos from a list, auto-posting, and seeing your stats.

Needs WordPress 5.8+ and PHP 7.4+.

## Install

1. Download `furystream.zip` from the [latest release](https://github.com/furysdk/furystream-wp/releases/latest).
2. In WordPress go to **Plugins > Add New > Upload Plugin**, choose the zip, install and activate.
3. Updates show up in the normal Plugins screen.

## Use it in 3 minutes

Copy the file ID of your video (the short letters and digits in its FuryStream link). Then write this in any post or page:

```
[fs:aB3dE5gH7jK9]
```

More control:

```
[fs id="aB3dE5gH7jK9" width="50%" ratio="4/3"]
[fs id="aB3dE5gH7jK9" mode="tag"]
```

- `width`: for example `100%`, `640`, `40em`. Default `100%`.
- `ratio`: for example `16/9` or `4/3`. Default `16/9`.
- `mode`: `iframe` (default) or `tag` (the script tag player).

In the block editor, add the **FuryStream** block and paste the file ID. With an API key saved, a picker shows your videos so you can click one. See `examples/example-post.txt`.

These embeds never call the FuryStream API, so they work with no key and do not slow your pages.

## Optional: API key

Open **FuryStream** in the admin menu, paste your read-only key (it starts with `fsk_`) and save. The key is stored on your server, shown masked, and never printed into a page. Leaving the field blank keeps the saved key. Give the key these scopes: `account:read`, `files:read`, `stats:read`, `earnings:read`. **Test connection** reads your account (`account:read`). If the key lacks that scope, it falls back to listing one file and still reports success.

With a key you get:

- a video picker in the block,
- a dashboard widget with views for the last 30 days and your balance (admins only),
- auto-post.

## Auto-post

Off by default. Turn it on in the settings and every 15 minutes the plugin looks for new videos that are ready and creates one post per video.

- You choose category, author, draft or publish, and how many posts one run may create (1 to 20).
- The post template accepts `{title}`, `{description}`, `{embed}`, `{thumbnail}`. See `examples/example-template.txt`.
- A video never gets two posts. The post remembers the video in its `_fs_file_id` field.
- The first run does not post your old videos. It only notes them. Tick **Also import existing videos** before the first run if you want them posted too.
- **Run now** starts a run right away.

WordPress runs its schedule when people visit your site. On a quiet site, call `wp-cron.php` from a real cron job for steady timing.

## Using it without an API key

No setup is needed. Install, activate, write `[fs:FILEID]`. Nothing in `wp-config.php` is required.

## FAQ

**Is my key safe?** It stays on the server. The editor only learns whether a key exists.

**A video does not show.** Check the ID: 12 letters and digits, no spaces. A wrong ID is skipped quietly (an HTML comment is left in the page source).

**Can the plugin upload videos?** No. It only embeds and reads.

**What does uninstall remove?** Settings, the key, saved state, cached data and the schedule. Posts made by auto-post stay.

## Development

```
php tests/run.php
find . -name '*.php' -exec php -l {} \;
```

Tag `vX.Y.Z` to build `furystream.zip` (one `furystream/` folder) and attach it to a GitHub Release.

MIT License. Author: Anežka Křenková, support@furystream.com
