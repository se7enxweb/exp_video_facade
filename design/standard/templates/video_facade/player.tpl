{* A video facade for any template:
     {include uri='design:video_facade/player.tpl' url=$node.data_map.video_url.content}
     {include uri='design:video_facade/player.tpl' url='https://youtu.be/...' title='Intro' start='1m30s' loading='eager'}
   Parameters: url (required), title, start, mode (facade or iframe), loading (lazy or eager, use eager
   for a video at the top of the page), class (extra CSS classes). *}
{video_facade( first_set( $url, '' ),
               hash( 'title', first_set( $title, '' ),
                     'start', first_set( $start, '' ),
                     'mode', first_set( $mode, '' ),
                     'loading', first_set( $loading, 'lazy' ),
                     'class', first_set( $class, '' ) ) )}
