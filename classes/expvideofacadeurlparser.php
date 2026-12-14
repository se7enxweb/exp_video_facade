<?php
/**
 * Turns whatever an editor pastes (a watch link, a short link, an embed code
 * URL, a bare id) into a normalized description of one video, and builds the
 * player and watch URLs from that description.
 *
 * Pure PHP: no kernel class is used here, so the tests run it without an
 * installation.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_video_facade
 */
class expVideoFacadeUrlParser
{
    const YOUTUBE = 'youtube';
    const VIMEO = 'vimeo';

    /** Longest start offset accepted, in seconds (24 hours). */
    const MAX_START = 86400;

    /**
     * Parses one video reference.
     *
     * Accepted YouTube shapes: an 11-character id; youtube.com/watch?v=ID (www., m., music.),
     * youtu.be/ID, /embed/ID, /shorts/ID, /live/ID, /v/ID, /e/ID, youtube-nocookie.com/embed/ID.
     * Accepted Vimeo shapes: vimeo.com/ID, vimeo.com/ID/HASH (unlisted), player.vimeo.com/video/ID?h=HASH,
     * vimeo.com/channels/NAME/ID, vimeo.com/groups/NAME/videos/ID, vimeo.com/showcase/N/video/ID,
     * vimeo.com/album/N/video/ID. A start time is read from t=, start= or #t= (90, 90s, 1m30s, 1h2m3s, 1:30).
     *
     * @param string $input
     * @param array|null $providers providers to accept, null for all
     * @return array|null array( 'provider', 'id', 'hash', 'start', 'portrait' ), or null when not a video
     */
    public static function parse( $input, $providers = null )
    {
        if ( !is_string( $input ) && !is_numeric( $input ) )
            return null;
        $input = trim( html_entity_decode( (string)$input, ENT_QUOTES, 'UTF-8' ) );
        if ( $input === '' || strlen( $input ) > 2048 )
            return null;
        $video = null;

        if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $input ) && !ctype_digit( $input ) )
        {
            $video = self::video( self::YOUTUBE, $input );
        }
        else
        {
            $url = $input;
            if ( strpos( $url, '//' ) === 0 )
                $url = 'https:' . $url;
            elseif ( !preg_match( '#^[a-z][a-z0-9+.-]*://#i', $url ) )
                $url = 'https://' . $url;
            $parts = parse_url( $url );
            if ( is_array( $parts ) && isset( $parts['host'] ) && isset( $parts['scheme'] )
                 && in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) )
            {
                $host = strtolower( $parts['host'] );
                $host = preg_replace( '/^(?:www|m|music)\./', '', $host );
                $path = isset( $parts['path'] ) ? $parts['path'] : '';
                $query = array();
                if ( isset( $parts['query'] ) )
                    parse_str( $parts['query'], $query );
                $fragment = array();
                if ( isset( $parts['fragment'] ) )
                    parse_str( $parts['fragment'], $fragment );

                if ( $host === 'youtube.com' || $host === 'youtube-nocookie.com' || $host === 'youtu.be' )
                    $video = self::parseYouTube( $host, $path, $query );
                elseif ( $host === 'vimeo.com' || $host === 'player.vimeo.com' )
                    $video = self::parseVimeo( $host, $path, $query );

                if ( $video !== null )
                {
                    foreach ( array( $query, $fragment ) as $source )
                    {
                        foreach ( array( 't', 'start' ) as $key )
                        {
                            if ( isset( $source[$key] ) && is_string( $source[$key] ) )
                            {
                                $start = self::seconds( $source[$key] );
                                if ( $start > 0 )
                                    $video['start'] = $start;
                            }
                        }
                    }
                }
            }
        }

        if ( $video === null )
            return null;
        if ( is_array( $providers ) && !in_array( $video['provider'], $providers, true ) )
            return null;
        return $video;
    }

    /**
     * A start time in seconds: 90, 90s, 1m30s, 1h2m3s, 1:30 or 1:02:03. 0 when it is none of these.
     *
     * @param string|int $value
     * @return int
     */
    public static function seconds( $value )
    {
        $value = strtolower( trim( (string)$value ) );
        $seconds = 0;
        if ( preg_match( '/^\d{1,6}$/', $value ) )
            $seconds = (int)$value;
        elseif ( preg_match( '/^(?:(\d{1,2})h)?(?:(\d{1,4})m)?(?:(\d{1,6})s)?$/', $value, $m ) && $value !== '' )
            $seconds = ( isset( $m[1] ) ? (int)$m[1] * 3600 : 0 )
                     + ( isset( $m[2] ) ? (int)$m[2] * 60 : 0 )
                     + ( isset( $m[3] ) ? (int)$m[3] : 0 );
        elseif ( preg_match( '/^(?:(\d{1,2}):)?(\d{1,2}):(\d{2})$/', $value, $m ) )
            $seconds = (int)$m[1] * 3600 + (int)$m[2] * 60 + (int)$m[3];
        if ( $seconds < 0 || $seconds > self::MAX_START )
            return 0;
        return $seconds;
    }

    /**
     * The URL of the player, to be loaded only after the visitor pressed play.
     *
     * @param array $video a result of parse()
     * @param array $options 'youtube_host' (default www.youtube-nocookie.com), 'autoplay' (bool, default true),
     *                       'vimeo_dnt' (bool, default true), 'start' (int, overrides the parsed start)
     * @return string
     */
    public static function embedUrl( array $video, array $options = array() )
    {
        $autoplay = isset( $options['autoplay'] ) ? (bool)$options['autoplay'] : true;
        $start = isset( $options['start'] ) ? (int)$options['start'] : (int)$video['start'];
        if ( $video['provider'] === self::YOUTUBE )
        {
            $host = isset( $options['youtube_host'] ) ? strtolower( (string)$options['youtube_host'] ) : '';
            if ( !in_array( $host, array( 'www.youtube-nocookie.com', 'www.youtube.com' ), true ) )
                $host = 'www.youtube-nocookie.com';
            $params = array( 'rel' => '0', 'playsinline' => '1' );
            if ( $autoplay )
                $params['autoplay'] = '1';
            if ( $start > 0 )
                $params['start'] = (string)$start;
            return 'https://' . $host . '/embed/' . rawurlencode( $video['id'] ) . '?' . http_build_query( $params, '', '&' );
        }
        $params = array();
        if ( $video['hash'] !== '' )
            $params['h'] = $video['hash'];
        if ( !isset( $options['vimeo_dnt'] ) || $options['vimeo_dnt'] )
            $params['dnt'] = '1';
        if ( $autoplay )
            $params['autoplay'] = '1';
        $url = 'https://player.vimeo.com/video/' . rawurlencode( $video['id'] );
        if ( $params )
            $url .= '?' . http_build_query( $params, '', '&' );
        if ( $start > 0 )
            $url .= '#t=' . $start . 's';
        return $url;
    }

    /**
     * The URL of the video on the provider's own site: the link a visitor without JavaScript follows.
     *
     * @param array $video a result of parse()
     * @return string
     */
    public static function watchUrl( array $video )
    {
        $start = (int)$video['start'];
        if ( $video['provider'] === self::YOUTUBE )
        {
            if ( $video['portrait'] )
                return 'https://www.youtube.com/shorts/' . rawurlencode( $video['id'] );
            return 'https://www.youtube.com/watch?v=' . rawurlencode( $video['id'] ) . ( $start > 0 ? '&t=' . $start . 's' : '' );
        }
        return 'https://vimeo.com/' . rawurlencode( $video['id'] )
             . ( $video['hash'] !== '' ? '/' . rawurlencode( $video['hash'] ) : '' )
             . ( $start > 0 ? '#t=' . $start . 's' : '' );
    }

    /**
     * A stable key for one video, safe as a file name: youtube-<id> or vimeo-<id>.
     *
     * @param array $video
     * @return string
     */
    public static function key( array $video )
    {
        return $video['provider'] . '-' . $video['id'];
    }

    /**
     * The provider's display name.
     *
     * @param string $provider
     * @return string
     */
    public static function providerName( $provider )
    {
        return $provider === self::VIMEO ? 'Vimeo' : 'YouTube';
    }

    protected static function video( $provider, $id, $hash = '', $portrait = false )
    {
        return array(
            'provider' => $provider,
            'id' => (string)$id,
            'hash' => (string)$hash,
            'start' => 0,
            'portrait' => (bool)$portrait,
        );
    }

    protected static function parseYouTube( $host, $path, array $query )
    {
        $idPattern = '/^[A-Za-z0-9_-]{11}$/';
        $segments = array_values( array_filter( explode( '/', $path ), 'strlen' ) );
        if ( $host === 'youtu.be' )
        {
            if ( isset( $segments[0] ) && preg_match( $idPattern, $segments[0] ) )
                return self::video( self::YOUTUBE, $segments[0] );
            return null;
        }
        if ( isset( $segments[0] ) && $segments[0] === 'watch' )
        {
            if ( isset( $query['v'] ) && is_string( $query['v'] ) && preg_match( $idPattern, $query['v'] ) )
                return self::video( self::YOUTUBE, $query['v'] );
            return null;
        }
        if ( isset( $segments[0], $segments[1] ) && in_array( $segments[0], array( 'embed', 'shorts', 'live', 'v', 'e' ), true )
             && preg_match( $idPattern, $segments[1] ) )
            return self::video( self::YOUTUBE, $segments[1], '', $segments[0] === 'shorts' );
        return null;
    }

    protected static function parseVimeo( $host, $path, array $query )
    {
        $segments = array_values( array_filter( explode( '/', $path ), 'strlen' ) );
        $id = '';
        $hash = '';
        $count = count( $segments );
        if ( $host === 'player.vimeo.com' )
        {
            if ( $count >= 2 && $segments[0] === 'video' && preg_match( '/^\d{1,12}$/', $segments[1] ) )
                $id = $segments[1];
        }
        else
        {
            // a "video"/"videos" segment names the id that follows it (showcase, album, groups);
            // otherwise the first all-digit segment is the id (vimeo.com/ID, channels/NAME/ID)
            for ( $i = 0; $i < $count - 1; $i++ )
            {
                if ( ( $segments[$i] === 'video' || $segments[$i] === 'videos' ) && preg_match( '/^\d{1,12}$/', $segments[$i + 1] ) )
                {
                    $id = $segments[$i + 1];
                    $i++;
                    break;
                }
            }
            if ( $id === '' )
            {
                for ( $i = 0; $i < $count; $i++ )
                {
                    if ( preg_match( '/^\d{1,12}$/', $segments[$i] ) && ( $i === 0 || $segments[0] === 'channels' ) )
                    {
                        $id = $segments[$i];
                        break;
                    }
                }
            }
            if ( $id !== '' && isset( $segments[$i + 1] ) && preg_match( '/^[0-9a-f]{6,32}$/', $segments[$i + 1] ) )
                $hash = $segments[$i + 1];
        }
        if ( $id === '' )
            return null;
        if ( $hash === '' && isset( $query['h'] ) && is_string( $query['h'] ) && preg_match( '/^[0-9a-f]{6,32}$/', $query['h'] ) )
            $hash = $query['h'];
        return self::video( self::VIMEO, $id, $hash );
    }
}
