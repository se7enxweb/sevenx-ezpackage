<?php
/**
 * sevenx_multisite_react: the API feature sets of the react_media siteaccesses (reactSSREnableApiOperationSets) and the
 * policies of the Editor role (siteRoles).
 *
 * Checks that every siteaccess on react_media gets settings/siteaccess/<name>/rest.ini.append.php with
 * [ApiOperationSettings] EnabledSetList[] = commerce, editorial, search, view (as sevenx_themes_react ships for a
 * siteaccess named react), that other siteaccesses and an existing rest.ini.append.php are left alone, and that the
 * Editor role gets graphql/query and info-collection/read.
 *
 * Runs on its own, without an Exponential installation:
 *   php tests/sevenx_multisite_react/react_api_sets_and_editor_policies_test.php
 * Prints PASS/FAIL per check and exits non-zero on a failure.
 */

class eZSiteInstaller
{
    public $settings = array();
    function __construct( $p = false ) {}
    function setting( $name ) { return isset( $this->settings[$name] ) ? $this->settings[$name] : false; }
    function addSetting( $name, $value ) { $this->settings[$name] = $value; }
}
class eZSys { static $root; static function rootDir() { return self::$root; } static function ezcrc32( $s ) { return crc32( $s ); } }
class eZDebug { static function writeNotice( $m, $l = '' ) {} }
class eZCLI { static function instance() { return new self; } function output( $m ) {} }
/** Reads [DesignSettings] SiteDesign of a site.ini.append.php, all the code under test asks for. */
class eZINI
{
    private $values = array();
    static function instance( $file, $dir, $a = null, $b = false, $c = null, $d = false )
    {
        $ini = new self;
        $section = '';
        foreach ( file( $dir . '/' . $file, FILE_IGNORE_NEW_LINES ) as $line )
        {
            if ( preg_match( '/^\[(.+)\]$/', $line, $m ) )
                $section = $m[1];
            else if ( preg_match( '/^([A-Za-z]+)=(.*)$/', $line, $m ) )
                $ini->values[$section][$m[1]] = $m[2];
        }
        return $ini;
    }
    function hasVariable( $section, $name ) { return isset( $this->values[$section][$name] ); }
    function variable( $section, $name ) { return $this->values[$section][$name]; }
}

require dirname( __DIR__, 2 ) . '/packages/sevenx_multisite_react/settings/sevenx-multi-site-installer.php';

class TestInstaller extends sevenxMultiSiteInstaller
{
    public $said = array();
    function reactSSRSay( $message ) { $this->said[] = $message; }
    function servedSiteaccessList() { return array( 'site', 'admin' ); }
    function twoFactorAuthenticationAvailable() { return false; }
    /** @var string[] module/function the Anonymous role, and the other roles of its users and groups, grant */
    public $anonymousHas = array( 'user/register' );
    public $anonymousGroupsHave = array();
    function anonymousRoleHasPolicy( $module, $function ) { return in_array( "$module/$function", $this->anonymousHas, true ); }
    function anonymousGroupsHavePolicy( $module, $function ) { return in_array( "$module/$function", $this->anonymousGroupsHave, true ); }
}

/** The policies siteRoles() gives a role, as module/function (with " (limited)" for a limited one). */
function rolePolicies( $installer, $name )
{
    $out = array();
    foreach ( $installer->siteRoles() as $role )
        if ( $role['name'] === $name )
            foreach ( $role['policies'] as $policy )
                $out[] = $policy['module'] . '/' . $policy['function'] . ( empty( $policy['limitation'] ) ? '' : ' (limited)' );
    return $out;
}

$failures = 0;
function check( $ok, $what )
{
    global $failures;
    echo ( $ok ? 'PASS' : 'FAIL' ) . ": $what\n";
    if ( !$ok )
        $failures++;
}

$base = sys_get_temp_dir() . '/sevenx-react-api-sets-test-' . bin2hex( random_bytes( 4 ) );
$previous = getcwd();
foreach ( array( 'site' => 'react_media', 'eng' => 'media', 'react' => 'react_media', 'admin' => 'admin4' ) as $siteaccess => $design )
{
    mkdir( "$base/settings/siteaccess/$siteaccess", 0755, true );
    file_put_contents( "$base/settings/siteaccess/$siteaccess/site.ini.append.php",
                       "<?php /* #?ini charset=\"utf-8\"?\n[DesignSettings]\nSiteDesign=$design\n*/ ?>\n" );
}
// siteRoles() includes lib/ezutils/classes/ezsys.php relative to the installation: an empty one here (eZSys is above)
mkdir( "$base/lib/ezutils/classes", 0755, true );
file_put_contents( "$base/lib/ezutils/classes/ezsys.php", "<?php\n" );
$existing = "<?php /* #?ini charset=\"utf-8\"?\n[ApiOperationSettings]\nEnabledSetList[]=view\n*/ ?>\n";
file_put_contents( "$base/settings/siteaccess/react/rest.ini.append.php", $existing );
chdir( $base );
eZSys::$root = $base;

$installer = ( new ReflectionClass( 'TestInstaller' ) )->newInstanceWithoutConstructor();
$installer->addSetting( 'react_site_design', 'react_media' );

// 1. The sets, the same list sevenx_themes_react ships in settings/siteaccess/react/rest.ini.append.php.
$sets = sevenxMultiSiteInstaller::reactApiOperationSets();
check( $sets === array( 'commerce', 'editorial', 'search', 'view' ), 'the sets are commerce, editorial, search and view' );
$shipped = dirname( __DIR__, 3 ) . '/sevenx_themes_react/settings/siteaccess/react/rest.ini.append.php';
if ( is_file( $shipped ) )
{
    preg_match_all( '/^EnabledSetList\[\]=(\w+)$/m', file_get_contents( $shipped ), $m );
    $shippedSets = $m[1];
    sort( $shippedSets );
    check( $shippedSets === $sets, 'the same sets as sevenx_themes_react\'s settings/siteaccess/react/rest.ini.append.php' );
}
else
    echo "SKIP: no sevenx_themes_react clone next to this one to compare with\n";

// 2. Written for a react_media siteaccess, nowhere else, and never over an existing file.
$installer->reactSSREnableApiOperationSets();
$written = "$base/settings/siteaccess/site/rest.ini.append.php";
check( is_file( $written ), 'site (react_media) gets rest.ini.append.php' );
$content = is_file( $written ) ? file_get_contents( $written ) : '';
check( strpos( $content, "[ApiOperationSettings]\nEnabledSetList[]\nEnabledSetList[]=commerce\nEnabledSetList[]=editorial\nEnabledSetList[]=search\nEnabledSetList[]=view\n" ) !== false,
       'it clears EnabledSetList[] and lists the four sets' );
check( strpos( $content, '<?php /* #?ini charset="utf-8"?' ) === 0 && substr( $content, -6 ) === "*/ ?>\n", 'it is an INI append file in a PHP comment' );
check( !file_exists( "$base/settings/siteaccess/eng/rest.ini.append.php" ), 'eng (media) gets nothing' );
check( !file_exists( "$base/settings/siteaccess/admin/rest.ini.append.php" ), 'admin gets nothing' );
check( file_get_contents( "$base/settings/siteaccess/react/rest.ini.append.php" ) === $existing, 'an existing rest.ini.append.php is left alone' );
check( count( $installer->said ) === 1 && strpos( $installer->said[0], 'for: site' ) !== false, 'it says which siteaccesses got the sets' );

// 3. A second run changes nothing.
$installer->reactSSREnableApiOperationSets();
check( file_get_contents( $written ) === $content, 'a second run leaves the written file as it is' );

// 4. The Editor role gets graphql/query and info-collection/read.
$installer->addSetting( 'guest_accounts_id', 11 );
$installer->addSetting( 'anonymous_accounts_id', 10 );
$editor = array();
foreach ( $installer->siteRoles() as $role )
    if ( $role['name'] === 'Editor' )
        foreach ( $role['policies'] as $policy )
            $editor[] = $policy['module'] . '/' . $policy['function'] . ( empty( $policy['limitation'] ) ? '' : ' (limited)' );
check( in_array( 'graphql/query', $editor, true ), 'the Editor role gets graphql/query without limitations' );
check( in_array( 'info-collection/read', $editor, true ), 'the Editor role gets info-collection/read without limitations' );

// 5. The Anonymous role gets graphql/query (the sign-in and registration forms over <siteaccess>/graphql/query),
//    unless it or another role of the same users and groups grants it already.
check( in_array( 'graphql/query', rolePolicies( $installer, 'Anonymous' ), true ), 'the Anonymous role gets graphql/query without limitations' );
check( !in_array( 'user/register', rolePolicies( $installer, 'Anonymous' ), true ), 'a policy the Anonymous role has is not added again' );
$installer->anonymousHas = array( 'user/register', 'graphql/query' );
check( !in_array( 'graphql/query', rolePolicies( $installer, 'Anonymous' ), true ), 'no graphql/query when the Anonymous role has it' );
$installer->anonymousHas = array( 'user/register' );
$installer->anonymousGroupsHave = array( 'graphql/query' );
check( !in_array( 'graphql/query', rolePolicies( $installer, 'Anonymous' ), true ), 'no graphql/query when another role of the Anonymous groups has it' );
$installer->anonymousGroupsHave = array();
$installer->anonymousHas = array();
check( count( array_intersect( array( 'user/register', 'graphql/query' ), rolePolicies( $installer, 'Anonymous' ) ) ) === 2, 'an Anonymous role with neither gets both' );

chdir( $previous );
foreach ( array( 'site', 'eng', 'react', 'admin' ) as $siteaccess )
{
    foreach ( glob( "$base/settings/siteaccess/$siteaccess/*" ) as $file )
        unlink( $file );
    rmdir( "$base/settings/siteaccess/$siteaccess" );
}
rmdir( "$base/settings/siteaccess" );
rmdir( "$base/settings" );
unlink( "$base/lib/ezutils/classes/ezsys.php" );
rmdir( "$base/lib/ezutils/classes" );
rmdir( "$base/lib/ezutils" );
rmdir( "$base/lib" );
rmdir( $base );

echo $failures ? "FAIL: $failures check(s) failed\n" : "PASS: all checks\n";
exit( $failures ? 1 : 0 );
