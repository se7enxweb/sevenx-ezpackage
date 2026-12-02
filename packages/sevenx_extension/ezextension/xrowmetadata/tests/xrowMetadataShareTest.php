<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The pure helpers of xrowMetadataShare (no kernel).
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/classes/xrowmetadatashare.php';

class xrowMetadataShareTest extends TestCase
{
    public function testPlainTextStripsDecodesAndCollapses()
    {
        $this->assertSame( 'Tom & Jerry say "hi"', xrowMetadataShare::plainText( "<p>Tom &amp;\n Jerry   say &quot;hi&quot;</p>" ) );
        $this->assertSame( '', xrowMetadataShare::plainText( null ) );
    }

    public function testReadableNodeRequiresCanRead()
    {
        $make = function ( $canRead ) {
            return new class( $canRead ) {
                private $canRead;
                public function __construct( $canRead ) { $this->canRead = $canRead; }
                public function attribute( $name ) { return $name === 'can_read' ? $this->canRead : null; }
            };
        };
        $open = $make( true );
        $this->assertSame( $open, xrowMetadataShare::readableNode( $open ) );
        $this->assertNull( xrowMetadataShare::readableNode( $make( false ) ) );
        $this->assertNull( xrowMetadataShare::readableNode( null ) );
        $this->assertNull( xrowMetadataShare::readableNode( 42 ) );
    }

    public function testLocaleCode()
    {
        $this->assertSame( 'de_DE', xrowMetadataShare::localeCode( 'de-DE' ) );
        $this->assertSame( 'en_GB', xrowMetadataShare::localeCode( ' en-GB ' ) );
        $this->assertSame( '', xrowMetadataShare::localeCode( '' ) );
    }

    public function testCanonicalUrlPrefersAbsoluteMetadataUrl()
    {
        $this->assertSame( 'https://a.test/x', xrowMetadataShare::canonicalUrl( 'https://a.test/x', 'https://b.test/y' ) );
        $this->assertSame( 'https://b.test/y', xrowMetadataShare::canonicalUrl( '/relative', 'https://b.test/y' ) );
        $this->assertSame( 'https://b.test/y', xrowMetadataShare::canonicalUrl( '', 'https://b.test/y' ) );
        $this->assertSame( 'https://b.test/y', xrowMetadataShare::canonicalUrl( 'javascript:alert(1)', 'https://b.test/y' ) );
    }

    public function testNormalizeSettingsDropsEmptyEntries()
    {
        $s = xrowMetadataShare::normalizeSettings( array(
            'TitleSources' => array( '', 'metadata.title', ' name ' ),
            'ArticleClasses' => array( '' ),
            'DefaultImage' => '',
            'MinImageWidth' => '600',
            'TwitterCard' => 'summary',
        ) );
        $this->assertSame( array( 'metadata.title', 'name' ), $s['TitleSources'] );
        $this->assertSame( array(), $s['ArticleClasses'] );
        $this->assertArrayNotHasKey( 'DefaultImage', $s );
        $this->assertSame( '600', $s['MinImageWidth'] );
        $this->assertSame( 'summary', $s['TwitterCard'] );
    }

    public function testSourceIdentifiersSkipFixedTokensAndDuplicates()
    {
        $ids = xrowMetadataShare::sourceIdentifiers( array(
            'TitleSources' => array( 'share_title', 'metadata.title', 'name', 'page_title', 'site.name' ),
            'DescriptionSources' => array( 'intro', 'metadata.description', 'share_title' ),
            'ImageSources' => array( 'metadata.image', 'image' ),
            'Networks' => array( 'email' ),
        ) );
        $this->assertSame( array( 'share_title', 'intro', 'image' ), $ids );
        $this->assertSame( array(), xrowMetadataShare::sourceIdentifiers( array() ) );
    }

    public function testPickLocaleFallsBackToLanguageCode()
    {
        $this->assertSame( 'en-GB', xrowMetadataShare::pickLocale( 'en-GB', 'eng-GB' ) );
        $this->assertSame( 'eng-GB', xrowMetadataShare::pickLocale( '', 'eng-GB' ) );
        $this->assertSame( 'eng-GB', xrowMetadataShare::pickLocale( null, 'eng-GB' ) );
    }

    public function testIsReadableRequiresObjectAndReadAccess()
    {
        $yes = new class { public function attribute( $n ) { return $n === 'can_read'; } };
        $no = new class { public function attribute( $n ) { return false; } };
        $this->assertTrue( xrowMetadataShare::isReadable( $yes ) );
        $this->assertFalse( xrowMetadataShare::isReadable( $no ) );
        $this->assertFalse( xrowMetadataShare::isReadable( false ) );
    }
}
