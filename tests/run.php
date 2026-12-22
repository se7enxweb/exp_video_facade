<?php
/**
 * exp_video_facade tests that need no kernel, no database and no network: the URL parser, start times, the
 * player and watch URLs, the markup (escaping, accessibility attributes, no third-party URL before play), the
 * image type check and the fetch allow list. Run: php tests/run.php (exit 1 on a failure).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

// Minimal stand-in for the one kernel class read by the code under test
class eZINI
{
    public static $data = array();
    public static function instance( $file = 'site.ini' ) { return new self(); }
    public function hasVariable( $g, $n ) { return isset( self::$data[$g][$n] ); }
    public function variable( $g, $n ) { return self::$data[$g][$n]; }
}

$root = dirname( __DIR__ );
require $root . '/classes/expvideofacadeurlparser.php';
require $root . '/classes/expvideofacade.php';
require $root . '/classes/expvideofacadethumbnail.php';

$fail = 0;
$n = 0;
function check( $name, $ok )
{
    global $fail, $n;
    $n++;
    if ( !$ok )
    {
        $fail++;
        echo "FAIL: $name\n";
    }
}
function parsed( $input, $providers = null )
{
    $v = expVideoFacadeUrlParser::parse( $input, $providers );
    return $v === null ? null : $v['provider'] . ':' . $v['id'] . ( $v['hash'] !== '' ? '/' . $v['hash'] : '' )
        . ( $v['start'] ? '@' . $v['start'] : '' ) . ( $v['portrait'] ? ' portrait' : '' );
}

// --- YouTube shapes
$yt = array(
    'dQw4w9WgXcQ' => 'youtube:dQw4w9WgXcQ',
    'https://www.youtube.com/watch?v=dQw4w9WgXcQ' => 'youtube:dQw4w9WgXcQ',
    'http://youtube.com/watch?v=dQw4w9WgXcQ&feature=share' => 'youtube:dQw4w9WgXcQ',
    'https://m.youtube.com/watch?feature=youtu.be&v=dQw4w9WgXcQ' => 'youtube:dQw4w9WgXcQ',
    'https://music.youtube.com/watch?v=dQw4w9WgXcQ&list=RDAMVM' => 'youtube:dQw4w9WgXcQ',
    'www.youtube.com/watch?v=dQw4w9WgXcQ' => 'youtube:dQw4w9WgXcQ',
    '//www.youtube.com/embed/dQw4w9WgXcQ' => 'youtube:dQw4w9WgXcQ',
    'https://youtu.be/dQw4w9WgXcQ' => 'youtube:dQw4w9WgXcQ',
    'https://youtu.be/dQw4w9WgXcQ?si=abcdef&t=42' => 'youtube:dQw4w9WgXcQ@42',
    'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1m30s' => 'youtube:dQw4w9WgXcQ@90',
    'https://www.youtube.com/watch?v=dQw4w9WgXcQ#t=1h2m3s' => 'youtube:dQw4w9WgXcQ@3723',
    'https://www.youtube.com/embed/dQw4w9WgXcQ?start=15&rel=0' => 'youtube:dQw4w9WgXcQ@15',
    'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ' => 'youtube:dQw4w9WgXcQ',
    'https://www.youtube.com/shorts/aqz-KE-bpKQ' => 'youtube:aqz-KE-bpKQ portrait',
    'https://www.youtube.com/live/aqz-KE-bpKQ?feature=shared' => 'youtube:aqz-KE-bpKQ',
    'https://www.youtube.com/v/aqz-KE-bpKQ' => 'youtube:aqz-KE-bpKQ',
    '  https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=10  ' => 'youtube:dQw4w9WgXcQ@10',
);
foreach ( $yt as $in => $want )
    check( "YouTube $in", parsed( $in ) === $want );

// --- Vimeo shapes
$vimeo = array(
    'https://vimeo.com/76979871' => 'vimeo:76979871',
    'vimeo.com/76979871#t=30s' => 'vimeo:76979871@30',
    'https://vimeo.com/76979871/abcdef1234' => 'vimeo:76979871/abcdef1234',
    'https://player.vimeo.com/video/76979871?h=abcdef1234&badge=0' => 'vimeo:76979871/abcdef1234',
    'https://vimeo.com/channels/staffpicks/76979871' => 'vimeo:76979871',
    'https://vimeo.com/groups/motion/videos/76979871' => 'vimeo:76979871',
    'https://vimeo.com/showcase/9876543/video/76979871' => 'vimeo:76979871',
    'https://vimeo.com/album/123/video/76979871' => 'vimeo:76979871',
);
foreach ( $vimeo as $in => $want )
    check( "Vimeo $in", parsed( $in ) === $want );

// --- not videos
$not = array(
    '', '   ', 'hello', 'https://example.com/watch?v=dQw4w9WgXcQ', 'https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ',
    'https://www.youtube.com/watch?v=short', 'https://www.youtube.com/channel/UC1234567890', 'javascript:alert(1)',
    'ftp://youtube.com/watch?v=dQw4w9WgXcQ', 'https://vimeo.com/channels/staffpicks', 'https://www.youtube.com/watch?v[]=x',
    'https://youtu.be/', '12345678901', 'https://evilyoutube.com/watch?v=dQw4w9WgXcQ', 'https://vimeo.com/about',
    "https://www.youtube.com/watch?v=dQw4w9WgXcQ\"><script>",
);
foreach ( $not as $in )
    check( 'not a video: ' . $in, parsed( $in ) === null );
check( 'non-string input', expVideoFacadeUrlParser::parse( array( 'x' ) ) === null );

// --- provider filter
check( 'filter: vimeo only drops YouTube', parsed( 'https://youtu.be/dQw4w9WgXcQ', array( 'vimeo' ) ) === null );
check( 'filter: vimeo only keeps Vimeo', parsed( 'https://vimeo.com/76979871', array( 'vimeo' ) ) === 'vimeo:76979871' );

// --- start times
foreach ( array( '90' => 90, '90s' => 90, '1m30s' => 90, '1h' => 3600, '1:30' => 90, '1:02:03' => 3723,
                 '' => 0, 'abc' => 0, '-5' => 0, '999999' => 0, '2m' => 120 ) as $in => $want )
    check( "seconds($in)", expVideoFacadeUrlParser::seconds( (string)$in ) === $want );

// --- player and watch URLs
$v = expVideoFacadeUrlParser::parse( 'https://youtu.be/dQw4w9WgXcQ?t=42' );
check( 'embed: nocookie, autoplay, start', expVideoFacadeUrlParser::embedUrl( $v ) === 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&playsinline=1&autoplay=1&start=42' );
check( 'embed: unknown host falls back to nocookie', strpos( expVideoFacadeUrlParser::embedUrl( $v, array( 'youtube_host' => 'evil.example' ) ), 'https://www.youtube-nocookie.com/' ) === 0 );
check( 'embed: www.youtube.com allowed', strpos( expVideoFacadeUrlParser::embedUrl( $v, array( 'youtube_host' => 'www.youtube.com' ) ), 'https://www.youtube.com/embed/' ) === 0 );
check( 'embed: no autoplay', strpos( expVideoFacadeUrlParser::embedUrl( $v, array( 'autoplay' => false ) ), 'autoplay' ) === false );
check( 'watch: YouTube with start', expVideoFacadeUrlParser::watchUrl( $v ) === 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s' );
$s = expVideoFacadeUrlParser::parse( 'https://www.youtube.com/shorts/aqz-KE-bpKQ' );
check( 'watch: shorts', expVideoFacadeUrlParser::watchUrl( $s ) === 'https://www.youtube.com/shorts/aqz-KE-bpKQ' );
$vm = expVideoFacadeUrlParser::parse( 'https://vimeo.com/76979871/abcdef1234#t=30s' );
check( 'embed: Vimeo with hash, dnt, start', expVideoFacadeUrlParser::embedUrl( $vm ) === 'https://player.vimeo.com/video/76979871?h=abcdef1234&dnt=1&autoplay=1#t=30s' );
check( 'embed: Vimeo without dnt', strpos( expVideoFacadeUrlParser::embedUrl( $vm, array( 'vimeo_dnt' => false ) ), 'dnt' ) === false );
check( 'watch: Vimeo', expVideoFacadeUrlParser::watchUrl( $vm ) === 'https://vimeo.com/76979871/abcdef1234#t=30s' );
check( 'key', expVideoFacadeUrlParser::key( $vm ) === 'vimeo-76979871' );

// --- markup
$data = array(
    'provider' => 'youtube', 'provider_name' => 'YouTube', 'id' => 'dQw4w9WgXcQ', 'start' => 0, 'portrait' => false,
    'title' => 'Tom & "Jerry" <b>', 'embed_url' => expVideoFacadeUrlParser::embedUrl( expVideoFacadeUrlParser::parse( 'dQw4w9WgXcQ' ) ),
    'watch_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'poster_url' => '/var/site/storage/images/_video-facade/youtube-dQw4w9WgXcQ-hqdefault.jpeg',
    'poster_width' => 480, 'poster_height' => 360, 'poster_local' => true,
);
$html = expVideoFacade::markup( $data, 'facade', array( 'class' => 'wide bad"class <x>', 'caption_html' => '<p>Caption</p>' ) );
check( 'markup: no iframe before play', strpos( $html, '<iframe' ) === false );
check( 'markup: no third-party src before play', !preg_match( '/\ssrc="https?:/', $html ) );
check( 'markup: player URL only in data attribute', strpos( $html, 'data-exp-vf-src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?' ) !== false );
check( 'markup: title escaped', strpos( $html, 'Tom &amp; &quot;Jerry&quot; &lt;b&gt;' ) !== false && strpos( $html, '<b>' ) === false );
check( 'markup: accessible label', strpos( $html, 'aria-label="Play video: Tom &amp; &quot;Jerry&quot; &lt;b&gt; (loads from YouTube)"' ) !== false );
check( 'markup: link fallback', strpos( $html, 'href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"' ) !== false );
check( 'markup: poster dimensions', strpos( $html, 'width="480" height="360"' ) !== false );
check( 'markup: lazy poster by default', strpos( $html, 'loading="lazy"' ) !== false );
check( 'markup: safe extra class kept, unsafe dropped', strpos( $html, 'exp-vf--youtube wide"' ) !== false && strpos( $html, '<x>' ) === false );
check( 'markup: caption HTML kept', strpos( $html, '<div class="exp-vf__text"><p>Caption</p></div>' ) !== false );
check( 'markup: icon hidden from assistive technology', strpos( $html, 'aria-hidden="true" focusable="false"' ) !== false );
check( 'markup: no inline style', stripos( $html, 'style=' ) === false );
$eager = expVideoFacade::markup( $data, 'facade', array( 'loading' => 'eager' ) );
check( 'markup: eager poster', strpos( $eager, 'loading="eager"' ) !== false );
$iframe = expVideoFacade::markup( $data, 'iframe' );
check( 'markup: iframe mode loads the player without autoplay', strpos( $iframe, '<iframe class="exp-vf__frame" src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&amp;playsinline=1"' ) !== false );
$portrait = expVideoFacade::markup( array_merge( $data, array( 'portrait' => true ) ), 'facade' );
check( 'markup: portrait class', strpos( $portrait, 'exp-vf--portrait' ) !== false );
eZINI::$data['FacadeSettings']['ShowProviderNotice'] = 'disabled';
eZINI::$data['FacadeSettings']['PreconnectOnHover'] = 'enabled';
$quiet = expVideoFacade::markup( array_merge( $data, array( 'title' => '' ) ), 'facade' );
check( 'markup: no notice, no title: no caption', strpos( $quiet, 'figcaption' ) === false );
check( 'markup: preconnect flag', strpos( $quiet, ' data-exp-vf-preconnect' ) !== false );
check( 'markup: label without title', strpos( $quiet, 'aria-label="Play video (loads from YouTube)"' ) !== false );
eZINI::$data = array();

// --- settings helpers
eZINI::$data['FacadeSettings']['Providers'] = array( 'vimeo', 'dailymotion' );
check( 'providers: unknown dropped', expVideoFacade::providers() === array( 'vimeo' ) );
check( 'parse: honors Providers[]', expVideoFacade::parse( 'dQw4w9WgXcQ' ) === null );
eZINI::$data = array();
check( 'providers: default both', expVideoFacade::providers() === array( 'youtube', 'vimeo' ) );

// --- image type and allow list
check( 'imageType jpeg', expVideoFacadeThumbnail::imageType( "\xFF\xD8\xFF\xE0" . str_repeat( 'x', 20 ) ) === 'jpeg' );
check( 'imageType png', expVideoFacadeThumbnail::imageType( "\x89PNG\r\n\x1A\n" . str_repeat( 'x', 20 ) ) === 'png' );
check( 'imageType webp', expVideoFacadeThumbnail::imageType( 'RIFF' . "\0\0\0\0" . 'WEBPVP8 ' . str_repeat( 'x', 20 ) ) === 'webp' );
check( 'imageType html rejected', expVideoFacadeThumbnail::imageType( '<html><body>nope</body></html>' ) === '' );
check( 'imageType svg rejected', expVideoFacadeThumbnail::imageType( '<svg xmlns="http://www.w3.org/2000/svg"></svg>' ) === '' );
$hosts = array( 'i.ytimg.com', 'i.vimeocdn.com' );
check( 'allow: image host', expVideoFacadeThumbnail::urlAllowed( 'https://i.ytimg.com/vi/x/hqdefault.jpg', true, $hosts ) );
check( 'allow: http refused', !expVideoFacadeThumbnail::urlAllowed( 'http://i.ytimg.com/vi/x/hqdefault.jpg', true, $hosts ) );
check( 'allow: other host refused', !expVideoFacadeThumbnail::urlAllowed( 'https://evil.example/x.jpg', true, $hosts ) );
check( 'allow: userinfo refused', !expVideoFacadeThumbnail::urlAllowed( 'https://i.ytimg.com@evil.example/x.jpg', true, $hosts ) );
check( 'allow: port refused', !expVideoFacadeThumbnail::urlAllowed( 'https://i.ytimg.com:8443/x.jpg', true, $hosts ) );
check( 'allow: oEmbed hosts', expVideoFacadeThumbnail::urlAllowed( 'https://vimeo.com/api/oembed.json?url=x', false, $hosts )
                              && expVideoFacadeThumbnail::urlAllowed( 'https://www.youtube.com/oembed?url=x', false, $hosts ) );
check( 'allow: image host not for JSON', !expVideoFacadeThumbnail::urlAllowed( 'https://i.ytimg.com/x', false, $hosts ) );

// --- a clustered site: posters and failure markers that live only in the cluster, not in this node's folder
class eZSys { public static function storageDirectory() { return 'var/exp_video_facade_test_no_such_dir/storage'; } }
class eZClusterFileHandler
{
    public static $files = array();
    public static $deleted = array();
    public $path;
    public static function instance( $path = false ) { $h = new self(); $h->path = $path; return $h; }
    public function exists() { return isset( self::$files[$this->path] ); }
    public function mtime() { return self::$files[$this->path]['mtime']; }
    public function storeContents( $bytes, $scope, $mime, $local = false ) { self::$files[$this->path] = array( 'bytes' => $bytes, 'mtime' => time() ); }
    public function delete() { unset( self::$files[$this->path] ); }
    public function fileDelete( $dir, $prefix = false )
    {
        self::$deleted[] = $dir . '/' . $prefix;
        foreach ( array_keys( self::$files ) as $path )
            if ( strpos( $path, $dir . '/' . $prefix ) === 0 )
                unset( self::$files[$path] );
    }
}
$dir = expVideoFacadeThumbnail::directory();
$C = 'eZClusterFileHandler';
$C::$files[$dir . '/youtube-abc-hqdefault.jpeg'] = array( 'bytes' => 'x', 'mtime' => time() );
$C::$files[$dir . '/vimeo-123.json'] = array( 'bytes' => '{}', 'mtime' => time() );
$C::$files[$dir . '/other.txt'] = array( 'bytes' => 'keep', 'mtime' => time() );
check( 'clear: no local folder is fine', expVideoFacadeThumbnail::clearCache() === true );
check( 'clear: cluster-only posters removed', !isset( $C::$files[$dir . '/youtube-abc-hqdefault.jpeg'] ) && !isset( $C::$files[$dir . '/vimeo-123.json'] ) );
check( 'clear: other files kept', isset( $C::$files[$dir . '/other.txt'] ) );

$call = function ( $method, $marker ) {
    $m = new ReflectionMethod( 'expVideoFacadeThumbnail', $method );
    if ( PHP_VERSION_ID < 80100 )
        $m->setAccessible( true );
    return $m->invoke( null, $marker );
};
$marker = $dir . '/youtube-abc-hqdefault.fail';
check( 'fail marker: none yet', $call( 'failedRecently', $marker ) === false );
$call( 'markFailed', $marker );
check( 'fail marker: stored in the cluster', isset( $C::$files[$marker] ) );
check( 'fail marker: seen by every node', $call( 'failedRecently', $marker ) === true );
$C::$files[$marker]['mtime'] = time() - 7200;
check( 'fail marker: retried after RetryAfter', $call( 'failedRecently', $marker ) === false );
$call( 'forgetFailure', $marker );
check( 'fail marker: removed after a success', !isset( $C::$files[$marker] ) );

echo ( $fail ? "FAIL" : "PASS" ) . ": $n checks, $fail failed\n";
exit( $fail ? 1 : 0 );
