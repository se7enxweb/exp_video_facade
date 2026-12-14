#!/usr/bin/env php
<?php
/**
 * exp_video_facade command line: check URLs, fetch posters ahead of time, remove stored posters.
 *
 *   php extension/exp_video_facade/bin/php/videofacade.php --parse <url> [<url> ...]
 *   php extension/exp_video_facade/bin/php/videofacade.php --warm <url> [<url> ...] [-s <siteaccess>]
 *   php extension/exp_video_facade/bin/php/videofacade.php --clear [-s <siteaccess>]
 *
 * Run from the installation's root. Exit code 1 when a URL is not a video or a poster could not be fetched.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_video_facade
 */

require_once 'autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array(
    'description' => "exp_video_facade: parse video URLs, fetch their posters, or remove the stored posters.",
    'use-session' => false,
    'use-modules' => false,
    'use-extensions' => true,
) );
$script->startup();
$options = $script->getOptions( '[parse][warm][clear]', '[url*]', array(
    'parse' => 'Show what each URL is (provider, id, start) and its player and watch URLs; no network access.',
    'warm' => 'Fetch and store the poster of each URL now.',
    'clear' => 'Remove every stored poster (same as ezcache.php --clear-id=videofacade).',
) );
$script->initialize();

$urls = isset( $options['arguments'] ) ? $options['arguments'] : array();
$failed = 0;

if ( $options['clear'] )
{
    $ok = expVideoFacadeThumbnail::clearCache();
    $cli->output( ( $ok ? 'PASS' : 'FAIL' ) . ': stored posters removed from ' . expVideoFacadeThumbnail::directory() );
    $failed += $ok ? 0 : 1;
}
elseif ( $options['parse'] || $options['warm'] )
{
    if ( !$urls )
    {
        $cli->error( 'Give at least one URL.' );
        $script->shutdown( 1 );
    }
    foreach ( $urls as $url )
    {
        $video = expVideoFacade::parse( $url );
        if ( $video === null )
        {
            $cli->output( "FAIL: not a video this site accepts: $url" );
            $failed++;
            continue;
        }
        if ( $options['parse'] )
        {
            $data = expVideoFacade::data( $url, array( 'poster' => false ) );
            $cli->output( sprintf( 'PASS: %s %s start=%d%s', $video['provider'], $video['id'], $video['start'], $video['portrait'] ? ' portrait' : '' ) );
            $cli->output( '      player: ' . $data['embed_url'] );
            $cli->output( '      watch:  ' . $data['watch_url'] );
            continue;
        }
        $poster = expVideoFacadeThumbnail::warm( $video );
        if ( $poster['local'] )
            $cli->output( sprintf( 'PASS: %s %s -> %s (%dx%d) "%s"', $video['provider'], $video['id'], $poster['url'], $poster['width'], $poster['height'], $poster['title'] ) );
        else
        {
            $cli->output( sprintf( 'FAIL: %s %s: no poster (placeholder shown, retried after RetryAfter)', $video['provider'], $video['id'] ) );
            $failed++;
        }
    }
}
else
{
    $script->showHelp();
}

$script->shutdown( $failed ? 1 : 0 );
