# Installing exp_video_facade

## Requirements

- Exponential 6.x (verified on 6.0.15); PHP 7.4 to 8.6 with the curl and json extensions.
- ezjscore active (shipped with Exponential), so the facade's stylesheet and script are packed with the page's own.
- Outbound HTTPS from the web server to `www.youtube.com`, `i.ytimg.com`, `vimeo.com` and `i.vimeocdn.com` for the
  poster lookups. Visitors' browsers never contact these hosts before play.

## With Composer

```bash
composer require se7enxweb/exp_video_facade
```

The package type `exponential-extension` installs it into `extension/exp_video_facade`.

## Without Composer

Clone or unpack the release into `extension/exp_video_facade`:

```bash
git clone --branch v1.0.1 https://github.com/se7enxweb/exp_video_facade.git extension/exp_video_facade
```

## Activate

`settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_video_facade
```

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-tag=ini --clear-tag=template --clear-id=content --allow-root-user
```

Reload PHP-FPM (or restart a persistent worker engine) so the web runtime sees the new classes and settings.

## What the extension adds

| Setting file | Adds |
|---|---|
| `site.ini` | the operators' autoload path; the cache item `videofacade` (stored posters) |
| `content.ini` | the custom tag `video_facade` with the attributes url, title, start, mode |
| `ezoe_attributes.ini` | labels, help texts and the "Loading" selection in the editor's custom tag dialog |
| `design.ini` | the design extension; `exp-video-facade.css` / `.js` in the frontend lists |
| `video_facade.ini` | every behavior setting, commented |

## Verify

```bash
php extension/exp_video_facade/bin/php/videofacade.php --parse https://youtu.be/aqz-KE-bpKQ?t=90 --allow-root-user
php extension/exp_video_facade/bin/php/videofacade.php --warm https://youtu.be/aqz-KE-bpKQ --allow-root-user
php extension/exp_video_facade/tests/run.php
```

The first prints the provider, id, start, player and watch URLs; the second fetches and stores the poster and prints
its path, size and title. Then add the custom tag to an article, publish, and open it: the page source has a
`<figure class="exp-vf ...">` and no `<iframe>`, and the browser's network panel shows no request to YouTube until
you press play.

## Remove

Remove the `ActiveExtensions[]` line, clear the caches, and remove the stored posters with
`php bin/php/ezcache.php --clear-id=videofacade --allow-root-user` before that, if you like. Custom tags already in
content stay in the XML; without the extension they render as nothing, so convert them first if you are leaving it.
