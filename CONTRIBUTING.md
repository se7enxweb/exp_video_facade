# Contributing to exp_video_facade

## Before you start

- For a bug, open an issue with the version, PHP version, the URL shape (with a public video) and what you expected.
- For a new provider or a behavior change, open an issue first: the operators, the custom tag attributes and the
  settings are public interface.
- Security problems: never in an issue, see [SECURITY.md](SECURITY.md).

## Working on the code

```bash
git clone https://github.com/se7enxweb/exp_video_facade.git
cd exp_video_facade
php tests/run.php
for f in $(find . -name '*.php'); do php -l "$f"; done
```

Run the tests and the lint on PHP 7.4 and on the newest PHP. A new URL shape gets a line in `tests/run.php`.

## Rules of the code

- PHP 7.4 syntax as the floor (no `match`, constructor promotion, union types, enums, nullsafe operator, named
  arguments); nothing deprecated in the newest PHP.
- `classes/expvideofacadeurlparser.php` stays free of kernel classes, so it is testable alone.
- The script stays ES5 and does nothing on page load but set a role.
- No third-party request before the visitor presses play. No inline styles in the markup.
- American English; product name "Exponential".

## Commits

Prefix the subject with `Added:`, `Updated:`, `Removed:` or `Renamed:` and say what changed and why.
