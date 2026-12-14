# Exponential Video Facade (exp_video_facade)

Click-to-load YouTube and Vimeo videos for Exponential. A page shows a light poster image and a play button where
the video goes; the provider's player is written into the page only when the visitor presses play.

## What it solves

A plain YouTube or Vimeo embed loads the provider's whole player with the page: scripts, styles, fonts, images and
tracking requests, for every video on the page, whether anyone watches it or not. That costs page weight, slows the
first render and sends every visitor's address to the provider before they chose anything.

With exp_video_facade, a page with a video loads one small poster image **from your own site** and a 1.6 KB (compressed) script.
Nothing is requested from YouTube or Vimeo until play is pressed; then the privacy-enhanced player
(`www.youtube-nocookie.com`, or Vimeo with `dnt=1`) loads and starts playing at once.

Measured on a demo page with three videos (Chromium, fresh browser, every frame counted):

| | Requests | Transferred | Requests to YouTube / Vimeo / Google |
|---|---:|---:|---:|
| Three plain player embeds | 64 | 2.26 MB | 39 |
| Three facades | 27 | 0.46 MB | 0 |
| Three facades, one played | 44 | 1.70 MB | 17 |

Method and details: [doc/PERFORMANCE.md](doc/PERFORMANCE.md).

## Features

- **Rich text custom tag** `video_facade`: editors paste any YouTube or Vimeo link in the Online Editor (TinyMCE or
  the Tiptap engine of exp_oe_tiptap). Optional title, start time and caption.
- **Template operators** for templates: `video_facade()` (the markup), `video_facade_data()` (a hash for your own
  markup) and `video_url_parse()` (no network access), plus an include template.
- **URL parser** without a datatype: watch, `youtu.be`, `/embed/`, `/shorts/` (drawn upright), `/live/`, `/v/`,
  `youtube-nocookie.com`, `m.`/`music.` hosts, bare ids, start times (`t=90`, `1m30s`, `1:30`, `#t=`); Vimeo pages,
  unlisted links with their hash, `player.vimeo.com`, channels, groups, showcases and albums.
- **Posters kept locally**: fetched once by the server (oEmbed for the title and the Vimeo image address), stored in
  `var/<site>/storage/images/_video-facade/` through the cluster file handler, short timeouts, a time budget per
  page, failures retried after an hour, a placeholder meanwhile.
- **Accessible**: a real link (works without JavaScript), announced as a button with the video's title, Space and
  Enter, visible focus ring, focus moves into the player, reduced-motion aware.
- **Light and dark** through CSS custom properties; no inline styles; assets packed by ezjscore.
- **Command line**: check URLs, fetch posters ahead of time, remove stored posters.

## Install

```bash
composer require se7enxweb/exp_video_facade
```

Activate it in `settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_video_facade
```

Then regenerate the autoloads and clear the caches:

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-tag=ini --clear-tag=template --clear-id=content --allow-root-user
```

Details, including installs without Composer: [doc/INSTALL.md](doc/INSTALL.md).

## Use

In the Online Editor: insert the custom tag **video_facade**, paste the link into **Video URL**, optionally a title
and a start time. Text typed inside the tag becomes the caption.

In a template:

```smarty
{video_facade( $node.data_map.video_url.content )}
{video_facade( 'https://youtu.be/aqz-KE-bpKQ', hash( 'title', 'Big Buck Bunny', 'start', '1m30s', 'loading', 'eager' ) )}

{def $video = video_facade_data( $url )}
{if $video}<a href="{$video.watch_url|wash}"><img src="{$video.poster_url|ezroot(no)}" alt=""></a>{/if}
```

Everything else: [doc/USAGE.md](doc/USAGE.md). Settings: `settings/video_facade.ini.append.php`, every setting is
commented there.

## Compatibility

| | |
|---|---|
| Exponential | 6.x (6.0.15 verified) |
| PHP | 7.4 to 8.6 |
| Editors | Online Editor (TinyMCE 3 and 8), exp_oe_tiptap |
| Browsers | every current browser; the facade's script is ES5 |
| Cluster | eZDFS and eZDB cluster file handlers |

**Older installs** (4.7, 5.4 legacy): the extension uses only long-standing kernel APIs (eZINI, eZScript,
eZClusterFileHandler, ezjscore's persistent variable) and should work there; PHP 7.4 is the floor. Without ezjscore,
list `exp-video-facade.css` and `exp-video-facade.js` in your pagelayout yourself.

## Documentation

| | |
|---|---|
| [doc/INSTALL.md](doc/INSTALL.md) | requirements, activation, verifying |
| [doc/USAGE.md](doc/USAGE.md) | editors, templates, operators, command line, theming, pitfalls |
| [doc/PERFORMANCE.md](doc/PERFORMANCE.md) | before and after measurements |
| [doc/CHANGELOG.md](doc/CHANGELOG.md) | releases |

## License

GNU General Public License v2.0 (or any later version), see [LICENSE](LICENSE).
Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
