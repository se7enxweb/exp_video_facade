# Performance

## Measured

A test article with three videos (two YouTube, one Vimeo) on an Exponential 6.0.15 site with the media design,
against the same article with the same three videos as plain player embeds (custom tag attribute `mode=iframe`,
which writes the provider's privacy-enhanced iframe straight into the page). Chromium, 1440 px, a fresh browser for
every run, every request of every frame counted until the network was quiet, both pages from the same server node and past
the edge cache; median of three runs (the three runs were identical within 2 KB), 2026-12-13.

| | Requests | Transferred | Requests to YouTube / Vimeo / Google | Their bytes |
|---|---:|---:|---:|---:|
| Three plain player embeds | 64 | 2.26 MB | 39 | 1.86 MB |
| Three facades | 27 | 0.46 MB | **0** | **0** |
| Three facades, one played | 44 | 1.70 MB | 17 | 1.24 MB |

- The facade page made 37 fewer requests and transferred 1.8 MB less (80 percent); the rest of both pages (the design, its
  fonts and images, the site's own script and styles) is the same.
- Before play, the facade page contacted none of the eleven provider hosts the plain page contacted
  (`www.youtube-nocookie.com`, `i.ytimg.com`, `yt3.ggpht.com`, `www.google.com`, `www.gstatic.com`,
  `fonts.gstatic.com`, `jnn-pa.googleapis.com`, `player.vimeo.com`, `f.vimeocdn.com`, `i.vimeocdn.com`,
  `vod-adaptive-ak.vimeocdn.com`).
- The cost moves to the moment of interest: one played video costs what one embed costs, and only for that video.
- The facade's own cost: the posters (10 to 32 KB each as JPEG/WebP, from the site, lazy loaded below the fold),
  3.7 KB of CSS and 4.5 KB of script (1.3 and 1.6 KB compressed), both packed with the page's own files by ezjscore.

## Repeat it

1. Put the same videos in two articles, one with the default and one with `Loading: Load the player with the page`.
2. Open each in a fresh private window with the browser's network panel recording, wait until it is quiet, and
   compare the request count and the transferred size. Add a fresh query string (`?x=1`) if a proxy or CDN caches
   pages, so both are rendered with the current settings.
3. Filter the panel by `youtube`, `ytimg`, `google`, `vimeo`: the facade page shows nothing until you press play.

Lighthouse shows the same in "Reduce the impact of third-party code" and "Avoid enormous network payloads".
