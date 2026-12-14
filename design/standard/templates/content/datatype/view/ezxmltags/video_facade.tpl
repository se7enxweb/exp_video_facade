{* The rich text custom tag video_facade: a poster and a play button; the player loads on click.
   Attributes: url (required), title, start, mode. The tag's own text is shown as a caption.
   The operator writes the markup and asks the pagelayout for the stylesheet and the script. *}
{video_facade( first_set( $url, '' ),
               hash( 'title', first_set( $title, '' ),
                     'start', first_set( $start, '' ),
                     'mode', first_set( $mode, '' ),
                     'caption_html', first_set( $content, '' ) ) )}
