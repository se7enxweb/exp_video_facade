<?php
/**
 * Template operators of exp_video_facade.
 *
 *   {video_facade( $url )}                                  the facade markup (raw HTML, do not wash it)
 *   {video_facade( $url, hash( 'title', 'Intro', 'start', '1m30s', 'loading', 'eager' ) )}
 *   {def $v = video_facade_data( $url )}                    hash for your own markup, or false
 *   {def $v = video_url_parse( $url )}                      provider, id, hash, start, portrait; no network
 *   {if $url|video_url_parse}...{/if}                       pipe form works for both parsers
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_video_facade
 */
class expVideoFacadeOperators
{
    public $Operators = array( 'video_facade', 'video_facade_data', 'video_url_parse' );

    /**
     * Loads the classes from this extension's own folder when the autoload array does not know them yet: right
     * after activation before the autoloads were regenerated, or in a persistent worker that loaded its class map
     * before the extension was added. The template engine finds this file through ExtensionAutoloadPath alone.
     */
    protected static function loadClasses()
    {
        foreach ( array( 'expVideoFacadeUrlParser', 'expVideoFacade', 'expVideoFacadeThumbnail' ) as $class )
        {
            if ( !class_exists( $class ) )
                require_once dirname( __DIR__ ) . '/classes/' . strtolower( $class ) . '.php';
        }
    }

    public function operatorList()
    {
        return $this->Operators;
    }

    public function namedParameterPerOperator()
    {
        return true;
    }

    public function namedParameterList()
    {
        $params = array(
            'input' => array( 'type' => 'string', 'required' => false, 'default' => null ),
            'options' => array( 'type' => 'array', 'required' => false, 'default' => array() ),
        );
        return array(
            'video_facade' => $params,
            'video_facade_data' => $params,
            'video_url_parse' => array( 'input' => $params['input'] ),
        );
    }

    public function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters )
    {
        self::loadClasses();
        // {$url|video_facade} and {video_facade( $url )} both work
        $input = $namedParameters['input'] !== null ? $namedParameters['input'] : $operatorValue;
        $options = isset( $namedParameters['options'] ) && is_array( $namedParameters['options'] ) ? $namedParameters['options'] : array();

        switch ( $operatorName )
        {
            case 'video_facade':
                $html = expVideoFacade::render( (string)$input, $options );
                // the stylesheet sizes the iframe mode too; both files are tiny and packed with the page's own
                if ( $html !== '' )
                    expVideoFacade::requireAssets( $tpl );
                $operatorValue = $html;
                break;

            case 'video_facade_data':
                $operatorValue = expVideoFacade::data( (string)$input, $options );
                break;

            case 'video_url_parse':
                $video = expVideoFacade::parse( (string)$input );
                $operatorValue = $video === null ? false : $video;
                break;
        }
    }
}
