<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Reads the share templates as files: every tag once, every output washed.
 */

use PHPUnit\Framework\TestCase;

class xrowMetadataShareTemplatesTest extends TestCase
{
    protected function head()
    {
        $file = dirname( __DIR__ ) . '/design/standard/templates/xrowmetadata/share_head.tpl';
        $this->assertFileExists( $file );
        return (string)file_get_contents( $file );
    }

    public function testEveryPropertyAppearsExactlyOnce()
    {
        $tpl = $this->head();
        foreach ( array( 'og:site_name', 'og:type', 'og:title', 'og:description', 'og:url', 'og:locale', 'og:image',
                         'og:image:secure_url', 'og:image:type', 'og:image:width', 'og:image:height', 'og:image:alt',
                         'article:published_time', 'article:modified_time', 'twitter:card', 'twitter:title',
                         'twitter:description', 'twitter:image' ) as $property )
        {
            $this->assertSame( 1, preg_match_all( '/(?:property|name)="' . preg_quote( $property, '/' ) . '"/', $tpl ),
                $property );
        }
    }

    public function testEveryContentOutputIsWashed()
    {
        $tpl = $this->head();
        $this->assertGreaterThan( 10, preg_match_all( '/content="\{([^}]*)\}"/', $tpl, $m ) );
        foreach ( $m[1] as $expr )
        {
            $this->assertStringEndsWith( '|wash', trim( $expr ), $expr );
        }
        $this->assertSame( 0, preg_match( '/content="[^"{]*\{(?![^}]*\|wash\})/', $tpl ) );
    }

    public function testDisabledPrintsNothing()
    {
        $tpl = $this->head();
        $this->assertMatchesRegularExpression( "/^\{if ezini\( 'ShareSettings', 'Enabled', 'xrowmetadata.ini' \)\|eq\( 'enabled' \)\}/m", $tpl );
        $this->assertStringEndsWith( "{/if}\n", $tpl );
        $this->assertStringNotContainsString( '<meta', explode( "{if ezini", $tpl )[0] );
    }

    public function testNodeIdIsFetchedAndArticleTimesUseTheFetchedNode()
    {
        $tpl = $this->head();
        $this->assertStringContainsString( "fetch( 'content', 'node', hash( 'node_id', \$node ) )", $tpl );
        $this->assertStringNotContainsString( '$node.object', $tpl );
        $this->assertStringContainsString( '$share_node.object.published', $tpl );
    }

    public function testOperatorNormalizesNodeIds()
    {
        require_once dirname( __DIR__ ) . '/autoloads/xrowmetadatashareoperator.php';
        $this->assertSame( 12, xrowMetadataShareOperator::normalizeNode( 12 ) );
        $this->assertSame( 12, xrowMetadataShareOperator::normalizeNode( '12' ) );
        foreach ( array( 0, '0', -3, '-3', '1a', '', null, false, 1.5, array( 1 ) ) as $bad )
            $this->assertNull( xrowMetadataShareOperator::normalizeNode( $bad ) );
    }

    /**
     * A bundled design's directory when it is installed next to this extension and uses share_head.tpl
     * (it ships settings/xrowmetadata.ini.append.php), else null.
     */
    protected static function switchedDesign( $extension )
    {
        $dir = dirname( __DIR__, 2 ) . '/' . $extension;
        return is_file( $dir . '/settings/xrowmetadata.ini.append.php' ) ? $dir : null;
    }

    public function testSimpleHeadUsesTheSharedTemplateOnce()
    {
        $dir = self::switchedDesign( 'sevenx_themes_simple' );
        if ( $dir === null )
            $this->markTestSkipped( 'sevenx_themes_simple with share_head.tpl is not installed next to xrowmetadata' );
        $file = $dir . '/design/simple/templates/page_head.tpl';
        $this->assertFileExists( $file );
        $tpl = file_get_contents( $file );
        $this->assertSame( 0, preg_match( '/og:|twitter:/', $tpl ) );
        $this->assertSame( 1, substr_count( $tpl, 'design:xrowmetadata/share_head.tpl' ) );
    }

    /** In the media head only share_head.tpl prints the five shared properties and the Twitter tags. */
    public function testMediaHeadPrintsEachShareTagOnlyInTheSharedTemplate()
    {
        $dir = self::switchedDesign( 'sevenx_themes_media' );
        if ( $dir === null )
            $this->markTestSkipped( 'sevenx_themes_media with share_head.tpl is not installed next to xrowmetadata' );
        $dir .= '/design/media/templates/';
        $pagelayout = file_get_contents( $dir . 'pagelayout.tpl' );
        preg_match_all( "#design:(pagelayout/head/[a-z_]+|parts/[a-z_]+)\\.tpl#", $pagelayout, $m );
        $files = array_unique( $m[1] );
        $this->assertContains( 'pagelayout/head/meta', $files );
        $this->assertContains( 'parts/opengraph', $files );

        $shared = 0;
        foreach ( array_merge( array( 'pagelayout', 'page_head' ), $files ) as $name )
        {
            $file = $dir . $name . '.tpl';
            $this->assertFileExists( $file );
            $tpl = file_get_contents( $file );
            $shared += substr_count( $tpl, 'design:xrowmetadata/share_head.tpl' );
            $this->assertStringNotContainsString( 'opengraph_image.tpl', $tpl, $name );
            $this->assertStringNotContainsString( 'twitter:', $tpl, $name );
            if ( $name === 'parts/opengraph' )
            {
                $this->assertStringContainsString( 'get_netgen_open_graph', $tpl );
                $this->assertStringContainsString( '$open_graph', $tpl );
                $this->assertStringContainsString( "array('og:title', 'og:description', 'og:type', 'og:url', 'og:image')", $tpl );
            }
            else
            {
                $this->assertSame( 0, preg_match( '/property="og:/', $tpl ), $name );
            }
        }
        // meta.tpl (reached from pagelayout.tpl) and page_head.tpl, one include each.
        $this->assertSame( 2, $shared );
    }

    /** Literal Open Graph or Twitter meta lines in a template body; share_head.tpl is the only owner. */
    public static function literalShareTags( $tpl )
    {
        preg_match_all( '/(?:property|name)\s*=\s*["\']\s*(?:og|twitter):[^"\']*["\']/', (string)$tpl, $m );
        return $m[0];
    }

    public function testGuardHelperReportsAnOldOgLine()
    {
        $old = '<meta property="og:title" content="{$title|wash}" />';
        $this->assertSame( array( 'property="og:title"' ), self::literalShareTags( $old ) );
        $this->assertSame( array(), self::literalShareTags( '{include uri="design:xrowmetadata/share_head.tpl"}' ) );
    }

    /** The head files of the bundled designs print no tag of their own and include share_head.tpl once. */
    public function testBundledHeadsKeepNoOwnShareTagsAndIncludeTheSharedTemplateOnce()
    {
        $heads = array(
            'simple' => array( 'sevenx_themes_simple', 'design/simple/templates/page_head.tpl', 1 ),
            'media meta' => array( 'sevenx_themes_media', 'design/media/templates/pagelayout/head/meta.tpl', 1 ),
            'media page_head' => array( 'sevenx_themes_media', 'design/media/templates/page_head.tpl', 1 ),
            'media opengraph' => array( 'sevenx_themes_media', 'design/media/templates/parts/opengraph.tpl', 0 ),
            'starter' => array( 'cjw_themes_jumper', 'design/starter/templates/pagelayout/head/opengraph.tpl', 1 ),
        );
        $checked = 0;
        foreach ( $heads as $name => $spec )
        {
            $dir = self::switchedDesign( $spec[0] );
            if ( $dir === null )
                continue;
            $file = $dir . '/' . $spec[1];
            $this->assertFileExists( $file, $name );
            $tpl = (string)file_get_contents( $file );
            $this->assertSame( array(), self::literalShareTags( $tpl ), $name );
            $this->assertSame( $spec[2], substr_count( $tpl, 'design:xrowmetadata/share_head.tpl' ), $name );
            ++$checked;
        }
        if ( $checked === 0 )
            $this->markTestSkipped( 'no bundled design with share_head.tpl is installed next to xrowmetadata' );
    }

    protected function links()
    {
        $file = dirname( __DIR__ ) . '/design/standard/templates/xrowmetadata/share_links.tpl';
        $this->assertFileExists( $file );
        return (string)file_get_contents( $file );
    }

    public function testShareLinksLoadNothingFromANetwork()
    {
        $tpl = $this->links();
        $this->assertSame( 0, preg_match( '/\bsrc\s*=/', $tpl ) );
        $this->assertSame( 0, preg_match( '/<script[^>]*http/i', $tpl ) );
        $this->assertSame( 0, preg_match( '/style\s*=/', $tpl ) );
        $this->assertStringContainsString( "ezscript_require( array( 'xrowmetadata_share.js' ) )", $tpl );
        $this->assertStringContainsString( 'aria-live="polite"', $tpl );
    }

    public function testEveryShareHrefIsMailtoOrOneOfThreeHosts()
    {
        $tpl = $this->links();
        $this->assertSame( 3, preg_match_all( '/<a href="([^"]*)"/', $tpl, $m ) );
        foreach ( $m[1] as $href )
        {
            $this->assertMatchesRegularExpression(
                '#^(mailto:\?|https://bsky\.app/intent/compose\?|https://www\.linkedin\.com/sharing/share-offsite/\?)#', $href );
            preg_match_all( '/\\{([^}]*)\\}/', $href, $e );
            $this->assertNotEmpty( $e[1] );
            foreach ( $e[1] as $expr )
                $this->assertStringEndsWith( '|rawurlencode', trim( $expr ), $expr );
        }
    }

    public function testShareLinksFollowTheIniOrderAndOutputsAreWashed()
    {
        $tpl = $this->links();
        $this->assertStringContainsString( "ezini( 'ShareSettings', 'Networks', 'xrowmetadata.ini' )", $tpl );
        $ini = (string)file_get_contents( dirname( __DIR__ ) . '/settings/xrowmetadata.ini.append.php' );
        preg_match_all( '/^Networks\[\]=(\w+)/m', $ini, $n );
        $this->assertSame( array( 'email', 'mastodon', 'bluesky', 'linkedin', 'copy' ), $n[1] );
        preg_match_all( "/\{case match='(\w+)'\}/", $tpl, $c );
        $this->assertSame( array(), array_diff( $n[1], $c[1] ) );
        $this->assertStringContainsString( '{case}{/case}', $tpl );
        preg_match_all( '/data-share-(?:title|url)="\{([^}]*)\}"/', $tpl, $d );
        $this->assertCount( 4, $d[1] );
        foreach ( $d[1] as $expr )
            $this->assertStringEndsWith( '|wash', $expr );
    }

    public function testShareScriptIsPlainAndCallsOnlyTheShareBuilder()
    {
        $file = dirname( __DIR__ ) . '/design/standard/javascript/xrowmetadata_share.js';
        $this->assertFileExists( $file );
        $js = (string)file_get_contents( $file );
        $this->assertSame( 0, preg_match( '/fetch\s*\(|XMLHttpRequest|sendBeacon/', $js ) );
        $this->assertSame( 1, preg_match_all( '#https?://#', $js ) );
        $this->assertSame( 1, substr_count( $js, "'/share?text='" ) );
        $this->assertStringContainsString( 'xrowmetadataShareMastodon', $js );
        $this->assertStringContainsString( '^[a-z0-9.-]+\\.[a-z]{2,}$', $js );
        $this->assertStringContainsString( "'noopener'", $js );
        $this->assertStringContainsString( 'navigator.clipboard.writeText', $js );
        $tpl = $this->links();
        $this->assertStringContainsString( "'data-text-'", $js );
        foreach ( array( 'data-text-copied', 'data-text-failed', 'data-text-invalid' ) as $key )
            $this->assertStringContainsString( "'" . substr( $key, 10 ) . "'", $js, $key );
        foreach ( array( 'data-share-links', 'data-share-status', 'data-share-mastodon-form', 'data-share-network' ) as $hook )
        {
            $this->assertStringContainsString( $hook, $js, $hook );
            $this->assertStringContainsString( $hook, $tpl, $hook );
        }
    }

    public function testDocNamesEveryShippedNetwork()
    {
        $doc = (string)file_get_contents( dirname( __DIR__ ) . '/doc/share.md' );
        $ini = (string)file_get_contents( dirname( __DIR__ ) . '/settings/xrowmetadata.ini.append.php' );
        preg_match_all( '/^Networks\[\]=(\w+)/m', $ini, $m );
        $this->assertNotEmpty( $m[1] );
        foreach ( $m[1] as $network )
        {
            $this->assertStringContainsString( '`' . $network . '`', $doc, "doc/share.md names the network $network" );
        }
        $this->assertStringContainsString( 'xrowmetadataShareMastodon', $doc );
    }

    public function testSharePreviewTabIsRegisteredAndTemplatesAreSafe()
    {
        $ini = (string)file_get_contents( dirname( __DIR__ ) . '/settings/admininterface.ini.append.php' );
        $this->assertStringContainsString( 'AdditionalTabs[]=xrowmetadata_share', $ini );
        $this->assertStringContainsString( "[AdditionalTab_xrowmetadata_share]", $ini );
        $this->assertStringContainsString( 'HeaderTemplate=share_preview_header.tpl', $ini );
        $this->assertStringContainsString( 'Template=share_preview.tpl', $ini );
        $this->assertStringContainsString( 'TranslationContext=extension/xrowmetadata/share', $ini );
        $dir = dirname( __DIR__ ) . '/design/admin4/templates/tabs/';
        foreach ( array( 'share_preview_header.tpl', 'share_preview.tpl' ) as $name )
        {
            $this->assertFileExists( $dir . $name );
            $tpl = (string)file_get_contents( $dir . $name );
            $this->assertSame( 0, preg_match( '/style\s*=|<style|<script/i', $tpl ), $name );
        }
        $tpl = (string)file_get_contents( $dir . 'share_preview.tpl' );
        $resolver = (string)file_get_contents( dirname( __DIR__ ) . '/classes/xrowmetadatashareresolver.php' );
        preg_match_all( "/const WARNING_\w+ = '(\w+)'/", $resolver, $m );
        $this->assertCount( 5, $m[1] );
        foreach ( $m[1] as $code )
            $this->assertStringContainsString( "{case match='$code'}", $tpl, $code );
        preg_match_all( '/\{\$(?:share|node)\.[^}]*\}/', $tpl, $o );
        foreach ( $o[0] as $expr )
            $this->assertStringContainsString( '|wash', $expr, $expr );
    }

    public function testPreviewStylesheetIsRegisteredAndUsesTokensOnly()
    {
        $root = dirname( __DIR__ );
        $ini = (string)file_get_contents( $root . '/settings/design.ini.append.php' );
        $this->assertStringContainsString( 'BackendCSSFileList[]=xrowmetadata_share.css', $ini );
        $file = $root . '/design/admin4/stylesheets/xrowmetadata_share.css';
        $this->assertFileExists( $file );
        $css = (string)file_get_contents( $file );
        $css = preg_replace( '#/\*.*?\*/#s', '', $css );
        $this->assertSame( 0, preg_match( '/#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch)\s*\(/i', $css ), 'colour literal' );
        $this->assertStringContainsString( 'var(--a4-', $css );
        $this->assertSame( 0, preg_match( '/\b(?:white|black|red|green|blue|gray|grey|transparent|currentcolor)\b/i', $css ), 'named colour' );
        $this->assertSame( 0, preg_match( '/prefers-color-scheme|\.dark\b/', $css ), 'dark mode comes from the tokens' );
        // The tokens are defined by the admin4 design of the installation; checked when it is there.
        $defs = '';
        foreach ( glob( dirname( __DIR__, 3 ) . '/design/admin4/stylesheets/*.css' ) ?: array() as $f )
            $defs .= file_get_contents( $f );
        if ( $defs === '' )
            return;
        preg_match_all( '/var\((--a4-[a-z0-9-]+)/', $css, $m );
        foreach ( array_unique( $m[1] ) as $token )
            $this->assertStringContainsString( $token . ':', $defs, "$token is defined by admin4" );
    }

    public function testPreviewTextsAreInCatalogueAndDocNamesEveryWarning()
    {
        $base = dirname( __DIR__ );
        $ts = (string)file_get_contents( $base . '/translations/untranslated/translation.ts' );
        $strings = array();
        foreach ( array( 'share_preview_header.tpl', 'share_preview.tpl' ) as $name )
        {
            $tpl = (string)file_get_contents( $base . '/design/admin4/templates/tabs/' . $name );
            preg_match_all( "/'([^']+)'\\|i18n\\( 'extension\\/xrowmetadata\\/share'/", $tpl, $m );
            $strings = array_merge( $strings, $m[1] );
        }
        $ini = (string)file_get_contents( $base . '/settings/admininterface.ini.append.php' );
        preg_match( '/^Title=(.+)$/m', $ini, $title );
        preg_match( '/^Description=(.+)$/m', $ini, $desc );
        $this->assertNotEmpty( $title );
        $this->assertNotEmpty( $desc );
        $strings[] = trim( $title[1] );
        $strings[] = trim( $desc[1] );
        $this->assertGreaterThan( 10, count( $strings ) );
        foreach ( array_unique( $strings ) as $string )
        {
            $this->assertStringContainsString( '<source>' . htmlspecialchars( $string, ENT_NOQUOTES ) . '</source>', $ts, "translation.ts has: $string" );
        }
        $doc = (string)file_get_contents( $base . '/doc/share.md' );
        $ref = new ReflectionClass( 'xrowMetadataShareResolver' );
        $codes = 0;
        foreach ( $ref->getConstants() as $name => $value )
        {
            if ( strpos( $name, 'WARNING_' ) !== 0 )
                continue;
            $codes++;
            $this->assertStringContainsString( '`' . $value . '`', $doc, "doc/share.md names $value" );
        }
        $this->assertSame( 5, $codes );
    }
}
