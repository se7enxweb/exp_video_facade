<?php
/**
 * The poster image of a video, kept in the site's own storage.
 *
 * The server asks the provider once (oEmbed for the title and, for Vimeo, the
 * image address; the image itself from the provider's image host), stores the
 * image under var/<site>/storage/images/_video-facade/ and every page links to
 * that local copy. A visitor's browser therefore contacts nobody but this site
 * until play is pressed.
 *
 * - Short timeouts and a time budget per request, so a page with many new
 *   videos never waits long: past the budget the rest show the placeholder for
 *   this render and get their image on the next one.
 * - A failed lookup leaves a marker and is retried only after RetryAfter seconds.
 * - Only HTTPS, no redirects, image hosts from an allow list, a size limit, and
 *   the bytes must really be a JPEG, PNG or WebP image.
 * - Written through the cluster file handler, so a clustered site stores the
 *   image once for every node.
 * - Safe under persistent workers: nothing is kept in memory but the
 *   per-request budget, which resets itself.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_video_facade
 */
class expVideoFacadeThumbnail
{
    /** Thumbnail sizes YouTube publishes for every video, smallest first (maxresdefault only for HD uploads). */
    public static $YouTubeSizes = array( 'default', 'mqdefault', 'hqdefault', 'sddefault', 'maxresdefault' );

    protected static $BudgetKey = null;
    protected static $BudgetStarted = 0.0;
    protected static $BudgetSpent = 0.0;

    /**
     * The poster of a video and what is known about it.
     *
     * @param array $video a result of expVideoFacadeUrlParser::parse()
     * @return array( 'url' => site URL, 'width' => int, 'height' => int, 'title' => string, 'local' => bool )
     */
    public static function poster( array $video )
    {
        $dir = self::directory();
        $key = expVideoFacadeUrlParser::key( $video );
        if ( $video['provider'] === expVideoFacadeUrlParser::YOUTUBE )
            $key .= '-' . self::youTubeSize();
        $meta = self::readMeta( $dir . '/' . $key . '.json' );

        if ( $meta !== null && isset( $meta['file'] ) && self::storedFileExists( $dir . '/' . $meta['file'] ) )
            return self::result( $dir . '/' . $meta['file'], $meta );

        if ( self::failedRecently( $dir . '/' . $key . '.fail' ) )
            return self::placeholder( $meta );
        if ( !self::budgetLeft() )
            return self::placeholder( $meta );

        $started = microtime( true );
        $meta = self::lookup( $video );
        $image = false;
        foreach ( $meta['candidates'] as $candidate )
        {
            $image = self::fetch( $candidate, true );
            if ( $image !== false )
                break;
        }
        self::$BudgetSpent += microtime( true ) - $started;
        unset( $meta['candidates'] );

        self::ensureDirectory( $dir );
        $type = $image !== false ? self::imageType( $image ) : '';
        if ( $type === '' )
        {
            self::markFailed( $dir . '/' . $key . '.fail' );
            if ( class_exists( 'eZDebug' ) )
                eZDebug::writeNotice( "No poster image for $key, retried after the RetryAfter delay", __METHOD__ );
            return self::placeholder( $meta );
        }

        $meta['file'] = $key . '.' . $type;
        $info = function_exists( 'getimagesizefromstring' ) ? @getimagesizefromstring( $image ) : false;
        $meta['width'] = $info ? (int)$info[0] : 0;
        $meta['height'] = $info ? (int)$info[1] : 0;
        $file = $dir . '/' . $meta['file'];
        if ( !self::store( $file, $image, 'image/' . $type ) )
            return self::placeholder( $meta );
        self::store( $dir . '/' . $key . '.json', json_encode( $meta ), 'application/json' );
        self::forgetFailure( $dir . '/' . $key . '.fail' );
        return self::result( $file, $meta );
    }

    /**
     * Asks the provider's oEmbed endpoint for the title and lists the image URLs to try, best first.
     *
     * @param array $video
     * @return array( 'title' => string, 'candidates' => string[] )
     */
    public static function lookup( array $video )
    {
        $meta = array( 'title' => '', 'candidates' => array() );
        $watch = expVideoFacadeUrlParser::watchUrl( array_merge( $video, array( 'start' => 0 ) ) );
        $fetchTitles = expVideoFacade::enabled( 'ThumbnailSettings', 'FetchTitles', true );

        if ( $video['provider'] === expVideoFacadeUrlParser::YOUTUBE )
        {
            if ( $fetchTitles )
            {
                $data = self::json( 'https://www.youtube.com/oembed?format=json&url=' . rawurlencode( $watch ) );
                if ( isset( $data['title'] ) && is_string( $data['title'] ) )
                    $meta['title'] = self::cleanTitle( $data['title'] );
            }
            $size = self::youTubeSize();
            $meta['candidates'][] = 'https://i.ytimg.com/vi/' . $video['id'] . '/' . $size . '.jpg';
            if ( $size !== 'hqdefault' )
                $meta['candidates'][] = 'https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg';
            return $meta;
        }

        // Vimeo has no image URL that can be built from the id: oEmbed names it
        $width = max( 200, min( 1920, (int)expVideoFacade::setting( 'ThumbnailSettings', 'VimeoThumbnailWidth', 640 ) ) );
        $data = self::json( 'https://vimeo.com/api/oembed.json?width=' . $width . '&url=' . rawurlencode( $watch ) );
        if ( $fetchTitles && isset( $data['title'] ) && is_string( $data['title'] ) )
            $meta['title'] = self::cleanTitle( $data['title'] );
        if ( isset( $data['thumbnail_url'] ) && is_string( $data['thumbnail_url'] ) )
            $meta['candidates'][] = $data['thumbnail_url'];
        return $meta;
    }

    /**
     * The folder the posters are kept in: <storage>/<StorageSubdirectory>.
     *
     * @return string
     */
    public static function directory()
    {
        $sub = trim( (string)expVideoFacade::setting( 'ThumbnailSettings', 'StorageSubdirectory', 'images/_video-facade' ), '/' );
        if ( $sub === '' || strpos( $sub, '..' ) !== false )
            $sub = 'images/_video-facade';
        return eZSys::storageDirectory() . '/' . $sub;
    }

    /**
     * Removes every stored poster, metadata file and failure marker. Called by the cache system
     * (php bin/php/ezcache.php --clear-id=videofacade) and by bin/php/videofacade.php --clear.
     *
     * @return bool
     */
    public static function clearCache( $cacheItem = null )
    {
        $dir = self::directory();
        // Through the cluster file handler first, by name prefix: on a clustered site (DFS) a poster, its metadata or
        // a failure marker may exist only in the cluster and not in this node's folder, which may not exist at all
        if ( class_exists( 'eZClusterFileHandler' ) )
        {
            $cluster = eZClusterFileHandler::instance();
            foreach ( array( 'youtube-', 'vimeo-' ) as $prefix )
                $cluster->fileDelete( $dir, $prefix );
        }
        if ( !is_dir( $dir ) )
            return true;
        $ok = true;
        $files = array_merge( glob( $dir . '/youtube-*' ) ?: array(), glob( $dir . '/vimeo-*' ) ?: array() );
        foreach ( $files as $file )
        {
            if ( class_exists( 'eZClusterFileHandler' ) )
                eZClusterFileHandler::instance( $file )->delete();
            if ( is_file( $file ) && !@unlink( $file ) )
                $ok = false;
        }
        return $ok;
    }

    /**
     * Fetches the poster now (used by the command line warm-up).
     *
     * @param array $video
     * @return array as poster()
     */
    public static function warm( array $video )
    {
        self::$BudgetKey = 'cli-' . microtime( true );
        self::$BudgetStarted = microtime( true );
        self::$BudgetSpent = 0.0;
        return self::poster( $video );
    }

    /**
     * The image type of the bytes, as a file extension: jpeg, png, webp, or '' when it is none of these.
     *
     * @param string $bytes
     * @return string
     */
    public static function imageType( $bytes )
    {
        if ( !is_string( $bytes ) || strlen( $bytes ) < 12 )
            return '';
        if ( substr( $bytes, 0, 3 ) === "\xFF\xD8\xFF" )
            return 'jpeg';
        if ( substr( $bytes, 0, 8 ) === "\x89PNG\r\n\x1A\n" )
            return 'png';
        if ( substr( $bytes, 0, 4 ) === 'RIFF' && substr( $bytes, 8, 4 ) === 'WEBP' )
            return 'webp';
        return '';
    }

    /**
     * Whether a URL may be fetched: HTTPS, and for images a host of AllowedImageHosts.
     *
     * @param string $url
     * @param bool $image
     * @param array $allowedHosts
     * @return bool
     */
    public static function urlAllowed( $url, $image, array $allowedHosts )
    {
        $parts = parse_url( (string)$url );
        if ( !is_array( $parts ) || !isset( $parts['scheme'], $parts['host'] ) || strtolower( $parts['scheme'] ) !== 'https' )
            return false;
        if ( isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) )
            return false;
        $host = strtolower( $parts['host'] );
        if ( !$image )
            return in_array( $host, array( 'www.youtube.com', 'vimeo.com' ), true );
        return in_array( $host, array_map( 'strtolower', $allowedHosts ), true );
    }

    protected static function youTubeSize()
    {
        $size = (string)expVideoFacade::setting( 'ThumbnailSettings', 'YouTubeThumbnailSize', 'hqdefault' );
        return in_array( $size, self::$YouTubeSizes, true ) ? $size : 'hqdefault';
    }

    protected static function cleanTitle( $title )
    {
        $title = trim( preg_replace( '/\s+/u', ' ', strip_tags( $title ) ) );
        if ( function_exists( 'mb_substr' ) )
            return mb_substr( $title, 0, 200, 'UTF-8' );
        return substr( $title, 0, 200 );
    }

    protected static function result( $file, $meta )
    {
        // the size is kept in the metadata, so a cluster node without a local copy knows it too
        $width = is_array( $meta ) && isset( $meta['width'] ) ? (int)$meta['width'] : 0;
        $height = is_array( $meta ) && isset( $meta['height'] ) ? (int)$meta['height'] : 0;
        if ( ( $width < 1 || $height < 1 ) && is_file( $file ) )
        {
            $info = @getimagesize( $file );
            if ( $info )
            {
                $width = (int)$info[0];
                $height = (int)$info[1];
            }
        }
        return array(
            'url' => '/' . $file,
            'width' => $width,
            'height' => $height,
            'title' => is_array( $meta ) && isset( $meta['title'] ) ? (string)$meta['title'] : '',
            'local' => true,
        );
    }

    protected static function placeholder( $meta )
    {
        return array(
            'url' => '/' . eZExtension::baseDirectory() . '/exp_video_facade/design/standard/images/video-facade-placeholder.svg',
            'width' => 640,
            'height' => 360,
            'title' => is_array( $meta ) && isset( $meta['title'] ) ? (string)$meta['title'] : '',
            'local' => false,
        );
    }

    protected static function readMeta( $file )
    {
        if ( !is_file( $file ) && class_exists( 'eZClusterFileHandler' ) )
        {
            $handler = eZClusterFileHandler::instance( $file );
            if ( !$handler->exists() )
                return null;
            $data = json_decode( (string)$handler->fetchContents(), true );
            return is_array( $data ) ? $data : null;
        }
        if ( !is_file( $file ) )
            return null;
        $data = json_decode( (string)@file_get_contents( $file ), true );
        return is_array( $data ) ? $data : null;
    }

    protected static function json( $url )
    {
        $body = self::fetch( $url, false );
        if ( $body === false )
            return null;
        $data = json_decode( $body, true );
        return is_array( $data ) ? $data : null;
    }

    /**
     * One GET with short timeouts. Only a 200 counts; for images also an image content type.
     *
     * @return string|false
     */
    protected static function fetch( $url, $image )
    {
        $hosts = expVideoFacade::setting( 'ThumbnailSettings', 'AllowedImageHosts', array( 'i.ytimg.com', 'img.youtube.com', 'i.vimeocdn.com' ) );
        if ( !self::urlAllowed( $url, $image, is_array( $hosts ) ? $hosts : array() ) )
            return false;
        if ( !function_exists( 'curl_init' ) )
            return false;
        $maxBytes = (int)expVideoFacade::setting( 'ThumbnailSettings', 'MaxBytes', 1048576 );
        $ch = curl_init( $url );
        $options = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => max( 1, (int)expVideoFacade::setting( 'ThumbnailSettings', 'ConnectTimeout', 2 ) ),
            CURLOPT_TIMEOUT => max( 1, (int)expVideoFacade::setting( 'ThumbnailSettings', 'Timeout', 4 ) ),
            CURLOPT_USERAGENT => (string)expVideoFacade::setting( 'ThumbnailSettings', 'UserAgent', 'Exponential video facade' ),
            CURLOPT_NOSIGNAL => true,
            CURLOPT_HTTPHEADER => array( 'Accept: ' . ( $image ? 'image/webp,image/jpeg,image/png' : 'application/json' ) ),
        );
        if ( defined( 'CURLOPT_PROTOCOLS' ) )
            $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
        if ( expVideoFacade::enabled( 'ThumbnailSettings', 'ForceIPv4', false ) && defined( 'CURL_IPRESOLVE_V4' ) )
            $options[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        curl_setopt_array( $ch, $options );
        $body = curl_exec( $ch );
        $code = (int)curl_getinfo( $ch, CURLINFO_HTTP_CODE );
        $type = (string)curl_getinfo( $ch, CURLINFO_CONTENT_TYPE );
        if ( PHP_VERSION_ID < 80000 )
            curl_close( $ch );
        unset( $ch );
        if ( !is_string( $body ) || $body === '' || $code !== 200 || strlen( $body ) > $maxBytes )
            return false;
        if ( $image && stripos( $type, 'image/' ) !== 0 )
            return false;
        return $body;
    }

    protected static function budgetLeft()
    {
        $key = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (string)$_SERVER['REQUEST_TIME_FLOAT'] : '';
        $now = microtime( true );
        if ( $key !== self::$BudgetKey || $now - self::$BudgetStarted > 30 )
        {
            self::$BudgetKey = $key;
            self::$BudgetStarted = $now;
            self::$BudgetSpent = 0.0;
        }
        return self::$BudgetSpent < (float)expVideoFacade::setting( 'ThumbnailSettings', 'RequestBudget', 5 );
    }

    /**
     * Whether a lookup failed less than RetryAfter seconds ago: its marker, read through the cluster file handler so
     * every node of a clustered site waits, not only the one that tried.
     *
     * @param string $marker
     * @return bool
     */
    protected static function failedRecently( $marker )
    {
        $since = time() - (int)expVideoFacade::setting( 'ThumbnailSettings', 'RetryAfter', 3600 );
        if ( is_file( $marker ) && filemtime( $marker ) > $since )
            return true;
        if ( !class_exists( 'eZClusterFileHandler' ) )
            return false;
        $handler = eZClusterFileHandler::instance( $marker );
        return $handler->exists() && (int)$handler->mtime() > $since;
    }

    /**
     * Leaves the failure marker of a lookup, through the cluster file handler (its time is the failure's time).
     *
     * @param string $marker
     */
    protected static function markFailed( $marker )
    {
        if ( class_exists( 'eZClusterFileHandler' ) )
            self::store( $marker, (string)time(), 'text/plain' );
        else
            @touch( $marker );
        self::giveToStorageOwner( $marker );
    }

    /**
     * Removes the failure marker of a lookup that has now succeeded, on every node.
     *
     * @param string $marker
     */
    protected static function forgetFailure( $marker )
    {
        if ( class_exists( 'eZClusterFileHandler' ) )
        {
            $handler = eZClusterFileHandler::instance( $marker );
            if ( $handler->exists() )
                $handler->delete();
        }
        if ( is_file( $marker ) )
            @unlink( $marker );
    }

    protected static function storedFileExists( $file )
    {
        if ( is_file( $file ) )
            return true;
        if ( !class_exists( 'eZClusterFileHandler' ) )
            return false;
        return (bool)eZClusterFileHandler::instance( $file )->exists();
    }

    protected static function ensureDirectory( $dir )
    {
        if ( is_dir( $dir ) )
            return;
        eZDir::mkdir( $dir, false, true );
        self::giveToStorageOwner( $dir );
    }

    protected static function store( $file, $bytes, $mime )
    {
        if ( class_exists( 'eZClusterFileHandler' ) )
        {
            $handler = eZClusterFileHandler::instance( $file );
            $handler->storeContents( $bytes, 'image', $mime, true );
            $ok = (bool)$handler->exists();
        }
        else
        {
            $ok = @file_put_contents( $file, $bytes ) !== false;
        }
        if ( is_file( $file ) )
            self::giveToStorageOwner( $file );
        return $ok;
    }

    /**
     * When this runs as root (a persistent worker engine or a root command line), hands what it created to the
     * owner of the storage folder, so the site's PHP-FPM user can replace it later.
     */
    protected static function giveToStorageOwner( $path )
    {
        if ( !function_exists( 'posix_geteuid' ) || posix_geteuid() !== 0 || !file_exists( $path ) )
            return;
        $storage = eZSys::storageDirectory();
        @chown( $path, fileowner( $storage ) );
        @chgrp( $path, filegroup( $storage ) );
        @chmod( $path, is_dir( $path ) ? 02775 : 0664 );
    }
}
