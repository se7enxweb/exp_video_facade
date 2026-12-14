# Security policy

## Reporting a vulnerability

Please report security problems **privately**, not in a public issue:

- GitHub: <https://github.com/se7enxweb/exp_video_facade/security/advisories/new> (private vulnerability report), or
- email: info@se7enx.com, subject starting with `[exp_video_facade security]`.

Include the version, a description, steps to reproduce and the impact you see.

## What happens next

| Step | Target time |
|---|---|
| Acknowledgement of your report | 3 working days |
| First assessment | 10 working days |
| Fix released for a confirmed high or critical issue | 30 days |
| Fix released for a confirmed low or medium issue | next regular release, at most 90 days |

A fix is published as a new version (never by changing an existing tag) together with a GitHub security advisory.

## Supported versions

| Version | Security fixes |
|---|---|
| 1.x (latest minor) | Yes |

## Design notes for reviewers

- Every value written into the markup is escaped; the player URL is built by the server from a parsed, validated id
  (YouTube `[A-Za-z0-9_-]{11}`, Vimeo digits, hash hex), never copied from the input. The script only loads player
  URLs on `www.youtube-nocookie.com`, `www.youtube.com` and `player.vimeo.com`.
- Server-side fetches: HTTPS only, no redirects followed, oEmbed only on `www.youtube.com` and `vimeo.com`, images
  only from `AllowedImageHosts[]`, a size limit, and the bytes must be a JPEG, PNG or WebP image (SVG is refused).
- The extension adds no module view and no POST endpoint.
