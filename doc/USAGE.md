# Using exp_video_facade

## In the Online Editor

1. Place the cursor on an empty line and open the custom tag menu (TinyMCE: "Insert custom tag"; Tiptap: the custom
   tag button). Choose **video_facade**.
2. **Video URL**: paste the link as copied from the browser or the provider's Share button. Any of these works:
   `https://www.youtube.com/watch?v=…`, `https://youtu.be/…?t=42`, `https://www.youtube.com/shorts/…`,
   `https://www.youtube.com/embed/…`, `https://vimeo.com/76979871`, `https://vimeo.com/123/abcdef1234` (unlisted),
   `https://player.vimeo.com/video/…?h=…`, or a bare 11-character YouTube id.
3. **Title** (optional): shown under the video and read out by screen readers. Left empty, the title on YouTube or
   Vimeo is used.
4. **Start at** (optional): `90`, `1m30s` or `1:30`. A `t=` in the link works as well.
5. **Loading**: keep "Click to load". "Load the player with the page" renders a plain embed (for a page whose only
   purpose is the video, or to compare).
6. Text typed inside the tag becomes the caption (credits, a transcript link).

A link the extension does not recognize renders nothing on the page and writes a debug warning naming it.

## In templates

```smarty
{* the facade, from any string: an attribute, a setting, a literal *}
{video_facade( $node.data_map.video_url.content )}

{* with options *}
{video_facade( $url, hash( 'title', $node.name,
                           'start', '1m30s',
                           'loading', 'eager',    {* the poster of a video at the top of the page *}
                           'class', 'my-video',   {* extra CSS classes *}
                           'mode', 'facade' ) )}  {* or iframe *}

{* the same as an include *}
{include uri='design:video_facade/player.tpl' url=$url title=$node.name}

{* data for your own markup: provider, provider_name, id, start, portrait, title, embed_url, watch_url,
   poster_url, poster_width, poster_height, poster_local *}
{def $video = video_facade_data( $url )}

{* parse only, no network access: provider, id, hash, start, portrait; false when it is not a video *}
{if $url|video_url_parse}…{/if}
```

`video_facade` returns HTML: do not pass it through `|wash`. Everything inside is escaped by the extension.

The operator asks the pagelayout for `exp-video-facade.css` and `exp-video-facade.js` through ezjscore
(`ezcss_require` / `ezscript_require`), stored with the view cache. A pagelayout that calls `ezcss_load` and
`ezscript_load` (most do) emits them. If yours does not, add them to its lists; they are also in
`design.ini [StylesheetSettings] FrontendCSSFileList[]` and `[JavaScriptSettings] FrontendJavaScriptList[]`.

## Content loaded later

Facades inserted after the page loaded (load more, a modal) work without anything else: the script listens on the
document. `window.expVideoFacade.init(container)` only refreshes the button role for assistive technology, and
`window.expVideoFacade.play(figure)` starts one from your own code.

## Command line

```bash
# what a URL is, and its player and watch URLs (no network)
php extension/exp_video_facade/bin/php/videofacade.php --parse <url> [<url> …] --allow-root-user
# fetch and store posters now, before the pages are visited
php extension/exp_video_facade/bin/php/videofacade.php --warm <url> [<url> …] --allow-root-user
# remove every stored poster (same as ezcache.php --clear-id=videofacade)
php extension/exp_video_facade/bin/php/videofacade.php --clear --allow-root-user
```

Exit code 1 when a URL is not a video or a poster could not be fetched.

## Theming

All colors and sizes are CSS custom properties on `.exp-vf`; override them in your own stylesheet:

```css
.exp-vf {
    --exp-vf-radius: 0;
    --exp-vf-button-bg: rgba(0, 0, 0, 0.7);
    --exp-vf-button-bg-hover: var(--brand-color);
    --exp-vf-focus: var(--brand-color);
    --exp-vf-max-width: 48rem;
}
```

Dark values follow `prefers-color-scheme`, and a `data-exp-theme`, `data-bs-theme` or `data-theme` attribute of
`dark`/`light` on an ancestor. Classes: `.exp-vf`, `--youtube`, `--vimeo`, `--portrait`, `--active` (after play),
`__stage`, `__poster`, `__play`, `__icon`, `__frame`, `__caption`, `__title`, `__text`, `__notice`.

## Privacy

- Before play: the page, the poster and the script come from your site. No cookie, no request to the provider.
- After play: the player loads from `www.youtube-nocookie.com` (YouTube's privacy-enhanced mode) or
  `player.vimeo.com` with `dnt=1`. From then on the provider's own terms apply; say so in your privacy policy. The
  line under each video ("The video loads from YouTube when you press play.") can be switched off with
  `ShowProviderNotice=disabled`.
- `PreconnectOnHover=enabled` opens a connection to the player's host when the pointer moves over the button. It is
  off by default because it contacts the provider before a click.

## Pitfalls

- **One click, sound and phones**: the player gets `autoplay=1` after the click, which browsers honor because the
  visitor just clicked. Some mobile browsers still show the provider's own play button once; that is the
  provider's player, not the facade.
- **Persistent worker engines and root command lines**: posters written as root are handed to the owner of the
  storage folder, so PHP-FPM can replace them later.
- **Clusters**: posters are stored through the cluster file handler, so every node serves the same file; the
  metadata (title, size) and the failure marker are stored next to it, so every node waits `RetryAfter` after a
  failed lookup. Clearing the cache (`--clear-id=videofacade`) removes them from the cluster too, also on a node
  that has no local copy.
- **A video that is deleted, private or has embedding disabled** gets the placeholder, and is looked up again after
  `RetryAfter` seconds. YouTube's oEmbed refuses titles for such videos; the poster is still tried directly.
- **Shorts** are drawn upright (9:16) and narrower; set `--exp-vf-max-width` on `.exp-vf--portrait` to change that.
- **Content Security Policy**: allow `frame-src https://www.youtube-nocookie.com https://player.vimeo.com`. No
  `img-src` or `script-src` for the providers is needed.
- **Many new videos on one page**: the first render waits at most `RequestBudget` seconds for lookups; the rest show
  the placeholder once. Warm long lists with `--warm`.
- **Design link styles**: rich text link rules (underlines, bottom borders) and site-wide focus styles (a solid
  background on every focused link, sometimes `!important`) would paint over the poster. The stylesheet neutralizes
  them on the play link only and draws its own focus ring (`--exp-vf-focus`).
- **Persistent worker engines** keep the class map they started with. Right after activation, before their restart,
  the operator loads its classes from the extension folder itself; a worker that had rendered a facade with an
  older copy of the extension needs the usual restart after an upgrade.
- **Upright Vimeo videos** keep the 16:9 frame (the poster is cropped to cover it); set `--exp-vf-ratio` on a class
  of your own for them.
