<?php
/**
 * sevenx_multisite_react: the prebuilt SSR bundle the installer unpacks (reactSSRUnpackPrebuilt).
 *
 * Checks that the bundle is accepted only with the SHA-256 pinned in ssr/bundle.sha256 of the installed extension
 * (no .sha256 asset is fetched), and that the unpacked ssr/dist carries the mark ssr/dist/.bundle.sha256 that the
 * upgrade step of sevenx_themes_react (expReactUpgradeStepSsrBundle) reads.
 *
 * Runs on its own, without an Exponential installation: php tests/sevenx_multisite_react/react_ssr_prebuilt_bundle_test.php
 * Needs tar. Prints PASS/FAIL per check and exits non-zero on a failure.
 */

class eZSiteInstaller { function __construct( $p = false ) {} }
class eZSys { static $root; static function rootDir() { return self::$root; } }
class eZDir { static function mkdir( $dir, $perm = false, $parents = false ) { return is_dir( $dir ) || mkdir( $dir, 0755, true ); } }
class eZDebug { static function writeNotice( $m, $l = '' ) {} }
class eZCLI { static function instance() { return new self; } function output( $m ) {} }

require dirname( __DIR__, 2 ) . '/packages/sevenx_multisite_react/settings/sevenx-multi-site-installer.php';

class TestInstaller extends sevenxMultiSiteInstaller
{
    public $bundle = '';
    public $requested = array();
    public $said = array();
    function reactSSRDownload( $url ) { $this->requested[] = $url; return $this->bundle; }
    function reactSSRSay( $message ) { $this->said[] = $message; }
}

$failures = 0;
function check( $ok, $what )
{
    global $failures;
    echo ( $ok ? 'PASS' : 'FAIL' ) . ": $what\n";
    if ( !$ok )
        $failures++;
}

$base = sys_get_temp_dir() . '/sevenx-react-bundle-test-' . bin2hex( random_bytes( 4 ) );
mkdir( $base . '/root/var/tmp', 0755, true );
eZSys::$root = $base . '/root';

// The bundle: dist/server.js in a .tar.gz, as the release asset holds it.
mkdir( $base . '/src/dist', 0755, true );
file_put_contents( $base . '/src/dist/server.js', "console.log('ssr');\n" );
exec( 'tar -czf ' . escapeshellarg( $base . '/bundle.tar.gz' ) . ' -C ' . escapeshellarg( $base . '/src' ) . ' dist', $o, $code );
if ( $code !== 0 )
{
    echo "FAIL: tar is needed\n";
    exit( 1 );
}
$bundle = file_get_contents( $base . '/bundle.tar.gz' );
$sha = hash( 'sha256', $bundle );

function extensionDir( $base, $name, $pin )
{
    $ext = "$base/$name/sevenx_themes_react";
    mkdir( $ext . '/ssr', 0755, true );
    file_put_contents( $ext . '/ezinfo.php', "<?php\nif ( !class_exists( 'sevenx_themes_reactInfo' ) ) { class sevenx_themes_reactInfo { static function info() { return array( 'Version' => '0.0.1.7' ); } } }\n" );
    if ( $pin !== null )
        file_put_contents( $ext . '/ssr/bundle.sha256', $pin );
    return $ext;
}

$installer = ( new ReflectionClass( 'TestInstaller' ) )->newInstanceWithoutConstructor();
$installer->bundle = $bundle;

// 1. The pin matches: unpacked and marked.
$ext = extensionDir( $base, 'match', $sha . "  sevenx_themes_react-ssr-dist-0.0.1.7.tar.gz\n" );
$ok = $installer->reactSSRUnpackPrebuilt( $ext, $ext . '/ssr' );
check( $ok === true, 'a bundle with the pinned SHA-256 is unpacked' );
check( is_file( $ext . '/ssr/dist/server.js' ), 'ssr/dist/server.js is in place' );
check( is_file( $ext . '/ssr/dist/.bundle.sha256' ) && file_get_contents( $ext . '/ssr/dist/.bundle.sha256' ) === $sha . "\n", 'ssr/dist/.bundle.sha256 holds the verified SHA-256 and a newline' );
check( $installer->requested === array( 'https://github.com/se7enxweb/sevenx_themes_react/releases/download/v0.0.1.7/sevenx_themes_react-ssr-dist-0.0.1.7.tar.gz' ), 'only the bundle is downloaded, no .sha256 asset' );

// 2. The pin differs: nothing unpacked.
$installer->requested = array();
$ext = extensionDir( $base, 'mismatch', str_repeat( 'a', 64 ) . "\n" );
$ok = $installer->reactSSRUnpackPrebuilt( $ext, $ext . '/ssr' );
check( $ok === false && !file_exists( $ext . '/ssr/dist' ), 'a bundle that differs from the pin is not unpacked' );

// 3. No pin (a source checkout): nothing downloaded.
$installer->requested = array();
$ext = extensionDir( $base, 'nopin', null );
$ok = $installer->reactSSRUnpackPrebuilt( $ext, $ext . '/ssr' );
check( $ok === false && $installer->requested === array() && !file_exists( $ext . '/ssr/dist' ), 'without ssr/bundle.sha256 no bundle is downloaded' );

foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $item )
    $item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
rmdir( $base );
echo $failures ? "FAIL: $failures check(s) failed\n" : "PASS: all checks\n";
exit( $failures ? 1 : 0 );
