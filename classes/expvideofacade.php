<?php
/**
 * Click-to-load video facade: settings, the data of one video, and its markup.
 *
 * What a page gets for one video is a figure with a local poster image, a
 * play button and a caption. The provider's player (an iframe on
 * www.youtube-nocookie.com or player.vimeo.com) is written into the page by
 * exp-video-facade.js only when the visitor presses play. Without JavaScript
 * the play button is an ordinary link to the video on the provider's site.
 *
 * Used by the template operators (expVideoFacadeOperators) and so by the
 * rich text custom tag video_facade.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_video_facade
 */
class expVideoFacade
{
    const VERSION = '1.0.0';

    /** The i18n context of every string this extension writes. */
    const I18N = 'extension/exp_video_facade';

    /**
     * A setting of video_facade.ini, or $default when it is not set.
     *
     * @return mixed
     */
    public static function setting( $group, $name, $default = null )
    {
        if ( !class_exists( 'eZINI' ) )
            return $default;
        $ini = eZINI::instance( 'video_facade.ini' );
        return $ini->hasVariable( $group, $name ) ? $ini->variable( $group, $name ) : $default;
    }

    /**
     * Whether a setting is "enabled" (or "true"); $default when it is not set.
     *
     * @return bool
     */
    public static function enabled( $group, $name, $default = false )
    {
        $value = self::setting( $group, $name, null );
        if ( $value === null )
            return (bool)$default;
        return in_array( strtolower( (string)$value ), array( 'enabled', 'true', '1', 'yes' ), true );
    }

    /**
     * The providers this site accepts (Providers[] in video_facade.ini).
     *
     * @return string[]
     */
    public static function providers()
    {
        $list = self::setting( 'FacadeSettings', 'Providers', array( 'youtube', 'vimeo' ) );
        $known = array( expVideoFacadeUrlParser::YOUTUBE, expVideoFacadeUrlParser::VIMEO );
        return array_values( array_intersect( $known, is_array( $list ) ? $list : array() ) );
    }

    /**
     * Parses a reference with the providers this site accepts.
     *
     * @param string $input
     * @return array|null
     */
    public static function parse( $input )
    {
        return expVideoFacadeUrlParser::parse( $input, self::providers() );
    }

    /**
     * Everything a template needs to draw a video in its own markup.
     *
     * @param string $input a video URL or YouTube id
     * @param array $options 'title' (string), 'start' (seconds or 1m30s), 'poster' (bool, default true:
     *                       look up the local poster; false skips every network access)
     * @return array|false
     */
    public static function data( $input, array $options = array() )
    {
        $video = self::parse( $input );
        if ( $video === null )
            return false;
        if ( isset( $options['start'] ) && $options['start'] !== '' && $options['start'] !== null )
        {
            $start = expVideoFacadeUrlParser::seconds( $options['start'] );
            if ( $start > 0 )
                $video['start'] = $start;
        }

        $poster = array( 'url' => '', 'width' => 0, 'height' => 0, 'title' => '', 'local' => false );
        if ( !isset( $options['poster'] ) || $options['poster'] )
            $poster = expVideoFacadeThumbnail::poster( $video );

        $title = isset( $options['title'] ) ? trim( (string)$options['title'] ) : '';
        if ( $title === '' )
            $title = $poster['title'];

        $embedOptions = array(
            'youtube_host' => self::setting( 'FacadeSettings', 'YouTubeEmbedHost', 'www.youtube-nocookie.com' ),
            'autoplay' => self::enabled( 'FacadeSettings', 'Autoplay', true ),
            'vimeo_dnt' => self::enabled( 'FacadeSettings', 'VimeoDoNotTrack', true ),
        );

        return array(
            'provider' => $video['provider'],
            'provider_name' => expVideoFacadeUrlParser::providerName( $video['provider'] ),
            'id' => $video['id'],
            'start' => $video['start'],
            'portrait' => $video['portrait'],
            'title' => $title,
            'embed_url' => expVideoFacadeUrlParser::embedUrl( $video, $embedOptions ),
            'watch_url' => expVideoFacadeUrlParser::watchUrl( $video ),
            'poster_url' => $poster['url'],
            'poster_width' => $poster['width'],
            'poster_height' => $poster['height'],
            'poster_local' => $poster['local'],
        );
    }

    /**
     * The facade markup for one video, or '' when the input is not a video this site accepts.
     *
     * @param string $input a video URL or YouTube id
     * @param array $options 'title', 'start', 'mode' (facade or iframe), 'class' (extra CSS classes),
     *                       'loading' (lazy or eager, for the poster), 'caption_html' (already escaped HTML
     *                       shown under the video, used by the custom tag for its content)
     * @return string
     */
    public static function render( $input, array $options = array() )
    {
        $mode = isset( $options['mode'] ) && $options['mode'] !== '' ? (string)$options['mode'] : (string)self::setting( 'FacadeSettings', 'DefaultMode', 'facade' );
        $data = self::data( $input, array(
            'title' => isset( $options['title'] ) ? $options['title'] : '',
            'start' => isset( $options['start'] ) ? $options['start'] : '',
            'poster' => $mode !== 'iframe',
        ) );
        if ( $data === false )
        {
            if ( class_exists( 'eZDebug' ) && trim( (string)$input ) !== '' )
                eZDebug::writeWarning( 'Not a video URL this site accepts: ' . substr( (string)$input, 0, 200 ), __METHOD__ );
            return '';
        }
        return self::markup( $data, $mode, $options );
    }

    /**
     * Builds the markup from the result of data(). Separate from render() so it can be tested without a network.
     *
     * @param array $data
     * @param string $mode facade or iframe
     * @param array $options see render()
     * @return string
     */
    public static function markup( array $data, $mode, array $options = array() )
    {
        $h = function ( $value ) { return htmlspecialchars( (string)$value, ENT_QUOTES, 'UTF-8' ); };
        $provider = $data['provider_name'];
        $title = $data['title'];
        $classes = array( 'exp-vf', 'exp-vf--' . $data['provider'] );
        if ( $data['portrait'] )
            $classes[] = 'exp-vf--portrait';
        if ( isset( $options['class'] ) && is_string( $options['class'] ) )
        {
            foreach ( preg_split( '/\s+/', $options['class'] ) as $extra )
            {
                if ( preg_match( '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $extra ) )
                    $classes[] = $extra;
            }
        }
        $frameTitle = $title !== ''
            ? self::tr( '%provider video: %title', array( '%provider' => $provider, '%title' => $title ) )
            : self::tr( '%provider video', array( '%provider' => $provider ) );
        $caption = isset( $options['caption_html'] ) ? trim( (string)$options['caption_html'] ) : '';

        if ( $mode === 'iframe' )
        {
            // the plain player, loaded with the page (no autoplay): for comparison, or where a site wants it
            $src = preg_replace( '/([?&])autoplay=1&?/', '$1', $data['embed_url'] );
            $src = rtrim( $src, '?&' );
            $classes[] = 'exp-vf--active';
            $html = '<figure class="' . $h( implode( ' ', $classes ) ) . '">'
                  . '<div class="exp-vf__stage"><iframe class="exp-vf__frame" src="' . $h( $src ) . '" title="' . $h( $frameTitle ) . '"'
                  . ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"'
                  . ' allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
            if ( $title !== '' || $caption !== '' )
                $html .= '<figcaption class="exp-vf__caption">' . self::captionInner( $h, $title, $caption, '' ) . '</figcaption>';
            return $html . '</figure>';
        }

        $label = $title !== ''
            ? self::tr( 'Play video: %title', array( '%title' => $title ) )
            : self::tr( 'Play video' );
        $label .= ' (' . self::tr( 'loads from %provider', array( '%provider' => $provider ) ) . ')';
        $loading = isset( $options['loading'] ) && $options['loading'] === 'eager' ? 'eager' : 'lazy';
        $notice = self::enabled( 'FacadeSettings', 'ShowProviderNotice', true )
            ? self::tr( 'The video loads from %provider when you press play.', array( '%provider' => $provider ) )
            : '';
        $preconnect = self::enabled( 'FacadeSettings', 'PreconnectOnHover', false );
        $width = (int)$data['poster_width'] > 0 ? (int)$data['poster_width'] : 640;
        $height = (int)$data['poster_height'] > 0 ? (int)$data['poster_height'] : 360;

        $html = '<figure class="' . $h( implode( ' ', $classes ) ) . '" data-exp-vf'
              . ' data-exp-vf-src="' . $h( $data['embed_url'] ) . '"'
              . ' data-exp-vf-frame-title="' . $h( $frameTitle ) . '"'
              . ( $preconnect ? ' data-exp-vf-preconnect' : '' ) . '>'
              . '<div class="exp-vf__stage">'
              . '<img class="exp-vf__poster" src="' . $h( $data['poster_url'] ) . '" alt="" width="' . $width . '" height="' . $height . '"'
              . ' loading="' . $loading . '" decoding="async">'
              . '<a class="exp-vf__play" href="' . $h( $data['watch_url'] ) . '" aria-label="' . $h( $label ) . '">'
              . '<svg class="exp-vf__icon" viewBox="0 0 68 48" width="68" height="48" aria-hidden="true" focusable="false">'
              . '<path class="exp-vf__icon-bg" d="M66.5 7.7a8.6 8.6 0 0 0-6-6C55.2.2 34 .2 34 .2s-21.2 0-26.5 1.5a8.6 8.6 0 0 0-6 6A90 90 0 0 0 0 24a90 90 0 0 0 1.5 16.3 8.6 8.6 0 0 0 6 6C12.8 47.8 34 47.8 34 47.8s21.2 0 26.5-1.5a8.6 8.6 0 0 0 6-6A90 90 0 0 0 68 24a90 90 0 0 0-1.5-16.3z"/>'
              . '<path class="exp-vf__icon-fg" d="M27 14v20l18-10z"/></svg>'
              . '</a></div>';
        if ( $title !== '' || $caption !== '' || $notice !== '' )
            $html .= '<figcaption class="exp-vf__caption">' . self::captionInner( $h, $title, $caption, $notice ) . '</figcaption>';
        return $html . '</figure>';
    }

    /**
     * Asks the pagelayout for the facade's stylesheet and script through ezjscore (ezcss_require /
     * ezscript_require), so they are packed with the page's own files and survive the view cache.
     *
     * @param eZTemplate|null $tpl
     */
    public static function requireAssets( $tpl )
    {
        if ( !$tpl || !class_exists( 'ezjscPackerTemplateFunctions' ) || !method_exists( 'ezjscPackerTemplateFunctions', 'setPersistentArray' ) )
            return;
        ezjscPackerTemplateFunctions::setPersistentArray( 'css_files', array( 'exp-video-facade.css' ), $tpl, true, true );
        ezjscPackerTemplateFunctions::setPersistentArray( 'js_files', array( 'exp-video-facade.js' ), $tpl, true, true );
    }

    protected static function captionInner( $h, $title, $captionHtml, $notice )
    {
        $html = '';
        if ( $title !== '' )
            $html .= '<span class="exp-vf__title">' . $h( $title ) . '</span>';
        if ( $captionHtml !== '' )
            $html .= '<div class="exp-vf__text">' . $captionHtml . '</div>';
        if ( $notice !== '' )
            $html .= '<span class="exp-vf__notice">' . $h( $notice ) . '</span>';
        return $html;
    }

    protected static function tr( $source, array $arguments = array() )
    {
        if ( class_exists( 'ezpI18n' ) )
            return ezpI18n::tr( self::I18N, $source, null, $arguments );
        return strtr( $source, $arguments );
    }
}
