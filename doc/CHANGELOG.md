# Changelog

## 1.0.1 (2026-12-22)

- Updated: clearing the cache removes posters, metadata and failure markers through the cluster file handler too
  (also on a node without a local copy); the failure marker is shared by every node of a cluster.

## 1.0.0 (2026-12-13)

First release.

- Added: rich text custom tag `video_facade` (url, title, start, mode; the tag's text is the caption), with labels and
  help texts for the Online Editor's dialog (TinyMCE and exp_oe_tiptap).
- Added: template operators `video_facade`, `video_facade_data` and `video_url_parse`, and the include template
  `design:video_facade/player.tpl`.
- Added: URL parser for YouTube (watch, youtu.be, embed, shorts, live, v, youtube-nocookie, m. and music. hosts, bare
  ids) and Vimeo (pages, unlisted hashes, player.vimeo.com, channels, groups, showcases, albums), with start times.
- Added: posters fetched once by the server and kept in the site's storage through the cluster file handler, with
  timeouts, a per-request budget, retry markers, an image host allow list and a placeholder.
- Added: the click-to-load script (ES5, no dependencies, delegated events) and the stylesheet (custom properties,
  light and dark, reduced motion, print).
- Added: command line script `bin/php/videofacade.php` (--parse, --warm, --clear) and the cache item `videofacade`.
- Added: kernel-free tests (`php tests/run.php`).
