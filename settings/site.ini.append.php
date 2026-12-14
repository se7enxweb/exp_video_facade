<?php /* #?ini charset="utf-8"?

# The template operators video_facade, video_facade_data and video_url_parse (autoloads/eztemplateautoload.php).
[TemplateSettings]
ExtensionAutoloadPath[]=exp_video_facade

# The stored posters as a cache item: php bin/php/ezcache.php --clear-id=videofacade --allow-root-user
# removes them; each is fetched again the next time a page shows its video. It has no tag, so
# --clear-tag=content or --clear-tag=image leaves the posters alone; --clear-all removes them as well.
[Cache]
CacheItems[]=videofacade

[Cache_videofacade]
name=Video facade posters
id=videofacade
class=expVideoFacadeThumbnail

*/ ?>
