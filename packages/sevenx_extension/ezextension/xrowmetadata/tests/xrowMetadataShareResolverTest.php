<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The share metadata resolver (DB-less): fallback order, class overrides, image rules, cutting and warnings.
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/classes/xrowmetadatashareresolver.php';

class xrowMetadataShareResolverTest extends TestCase
{
    protected function settings( array $over = array() )
    {
        return $over + array(
            'TitleSources' => array( 'metadata.title', 'name' ),
            'DescriptionSources' => array( 'metadata.description', 'intro', 'site.description' ),
            'ImageSources' => array( 'metadata.image', 'image' ),
            'MinImageWidth' => 600,
            'DefaultImage' => '',
            'DefaultImageWidth' => 1200,
            'DefaultImageHeight' => 630,
            'DefaultImageType' => 'image/png',
            'ArticleClasses' => array( 'article' ),
            'MaxTitleLength' => 70,
            'MaxDescriptionLength' => 200,
            'TwitterCard' => 'summary_large_image',
        );
    }

    protected function img( $width, $url = 'http://x/i.jpg' )
    {
        return array( 'url' => $url, 'width' => $width, 'height' => 400, 'type' => 'image/jpeg', 'alt' => 'Alt' );
    }

    public function testShareTitleWinsOverMetaTitleOverName()
    {
        $s = $this->settings( array( 'TitleSources' => array( 'share_title', 'metadata.title', 'name' ) ) );
        $values = array( 'share_title' => 'Share', 'metadata.title' => 'Meta', 'name' => 'Name' );
        $this->assertSame( 'Share', xrowMetadataShareResolver::resolve( $values, $s )['title'] );
        unset( $values['share_title'] );
        $this->assertSame( 'Meta', xrowMetadataShareResolver::resolve( $values, $s )['title'] );
        $values['share_title'] = '  ';
        $this->assertSame( 'Meta', xrowMetadataShareResolver::resolve( $values, $s )['title'] );
        unset( $values['metadata.title'] );
        $this->assertSame( 'Name', xrowMetadataShareResolver::resolve( $values, $s )['title'] );
    }

    public function testDescriptionFallbackOrder()
    {
        $values = array( 'intro' => 'Intro', 'site.description' => 'Site' );
        $this->assertSame( 'Intro', xrowMetadataShareResolver::resolve( $values, $this->settings() )['description'] );
        $this->assertSame( 'Site', xrowMetadataShareResolver::resolve( array( 'site.description' => 'Site' ), $this->settings() )['description'] );
    }

    public function testClassSectionReplacesList()
    {
        $values = array( 'metadata.title' => 'Meta', 'name' => 'Name' );
        $r = xrowMetadataShareResolver::resolve( $values, $this->settings(), array( 'TitleSources' => array( 'name' ) ) );
        $this->assertSame( 'Name', $r['title'] );
    }

    public function testUnknownTokenIsSkipped()
    {
        $s = $this->settings( array( 'TitleSources' => array( 'Bad Token!', 'name' ) ) );
        $r = xrowMetadataShareResolver::resolve( array( 'Bad Token!' => 'X', 'name' => 'Name' ), $s );
        $this->assertSame( 'Name', $r['title'] );
    }

    public function testKnownToken()
    {
        foreach ( array( 'metadata.title', 'metadata.description', 'metadata.image', 'name', 'page_title', 'site.name', 'site.description', 'intro_text', 'a1' ) as $t )
            $this->assertTrue( xrowMetadataShareResolver::knownToken( $t ), $t );
        foreach ( array( '', 'Intro', 'metadata.foo', 'a-b', 'site.url' ) as $t )
            $this->assertFalse( xrowMetadataShareResolver::knownToken( $t ), $t );
    }

    public function testNarrowImageIsSkipped()
    {
        $values = array( 'metadata.image' => $this->img( 300, 'http://x/small.jpg' ), 'image' => $this->img( 800, 'http://x/big.jpg' ) );
        $r = xrowMetadataShareResolver::resolve( $values, $this->settings() );
        $this->assertSame( 'http://x/big.jpg', $r['image']['url'] );
        $this->assertNotContains( 'default_image', $r['warnings'] );
        $this->assertNotContains( 'no_image', $r['warnings'] );
    }

    public function testMissingWidthCountsAsTooSmall()
    {
        $r = xrowMetadataShareResolver::resolve( array( 'image' => array( 'url' => 'http://x/a.jpg' ) ), $this->settings() );
        $this->assertNull( $r['image'] );
        $this->assertContains( 'no_image', $r['warnings'] );
    }

    public function testDefaultImageFromDesignFile()
    {
        $s = $this->settings( array( 'DefaultImage' => 'http://x/default.png' ) );
        $r = xrowMetadataShareResolver::resolve( array( 'image' => $this->img( 100 ) ), $s );
        $this->assertSame( 'http://x/default.png', $r['image']['url'] );
        $this->assertSame( 1200, $r['image']['width'] );
        $this->assertSame( 630, $r['image']['height'] );
        $this->assertSame( 'image/png', $r['image']['type'] );
        $this->assertContains( 'default_image', $r['warnings'] );
        $this->assertNotContains( 'no_image', $r['warnings'] );
        $this->assertSame( 'summary_large_image', $r['card'] );
    }

    public function testDefaultImageFromObject()
    {
        $values = array( 'default_image' => $this->img( 1000, 'http://x/obj.jpg' ) );
        $r = xrowMetadataShareResolver::resolve( $values, $this->settings() );
        $this->assertSame( 'http://x/obj.jpg', $r['image']['url'] );
        $this->assertContains( 'default_image', $r['warnings'] );
    }

    public function testDesignFileBeatsObject()
    {
        $s = $this->settings( array( 'DefaultImage' => 'http://x/default.png' ) );
        $r = xrowMetadataShareResolver::resolve( array( 'default_image' => $this->img( 1000, 'http://x/obj.jpg' ) ), $s );
        $this->assertSame( 'http://x/default.png', $r['image']['url'] );
    }

    public function testNoImageGivesSummaryCard()
    {
        $r = xrowMetadataShareResolver::resolve( array(), $this->settings() );
        $this->assertNull( $r['image'] );
        $this->assertSame( 'summary', $r['card'] );
        $this->assertContains( 'no_image', $r['warnings'] );
        $this->assertNotContains( 'default_image', $r['warnings'] );
    }

    public function testDescriptionCutOnWordBoundary()
    {
        $s = $this->settings( array( 'MaxDescriptionLength' => 20 ) );
        $r = xrowMetadataShareResolver::resolve( array( 'intro' => 'alpha beta gamma delta epsilon' ), $s );
        $this->assertSame( "alpha beta gamma\u{2026}", $r['description'] );
        $this->assertLessThanOrEqual( 20, mb_strlen( $r['description'] ) );
        $this->assertContains( 'description_too_long', $r['warnings'] );
    }

    public function testDescriptionAtLimitIsKept()
    {
        $s = $this->settings( array( 'MaxDescriptionLength' => 10 ) );
        $r = xrowMetadataShareResolver::resolve( array( 'intro' => 'abcde fghi' ), $s );
        $this->assertSame( 'abcde fghi', $r['description'] );
        $this->assertNotContains( 'description_too_long', $r['warnings'] );
    }

    public function testWarnings()
    {
        $s = $this->settings( array( 'MaxTitleLength' => 5 ) );
        $r = xrowMetadataShareResolver::resolve( array( 'name' => 'Too long title' ), $s );
        $this->assertContains( 'title_too_long', $r['warnings'] );
        $this->assertSame( 'Too long title', $r['title'] );
        $this->assertContains( 'no_description', $r['warnings'] );
        $this->assertContains( 'no_image', $r['warnings'] );
        $this->assertSame( '', $r['description'] );
    }

    public function testTypeAndPassThrough()
    {
        $ctx = array( 'class_identifier' => 'article', 'url' => 'http://x/a', 'site_name' => 'Site', 'locale' => 'de_DE' );
        $r = xrowMetadataShareResolver::resolve( array(), $this->settings(), array(), $ctx );
        $this->assertSame( 'article', $r['type'] );
        $this->assertSame( 'http://x/a', $r['url'] );
        $this->assertSame( 'Site', $r['site_name'] );
        $this->assertSame( 'de_DE', $r['locale'] );
        $ctx['class_identifier'] = 'folder';
        $this->assertSame( 'website', xrowMetadataShareResolver::resolve( array(), $this->settings(), array(), $ctx )['type'] );
    }

    public function testCutWithoutSpaceAndAtSpace()
    {
        $s = $this->settings( array( 'MaxDescriptionLength' => 10 ) );
        $r = xrowMetadataShareResolver::resolve( array( 'name' => 't', 'metadata.description' => 'abcdefghijklmnopq' ), $s );
        $this->assertLessThanOrEqual( 10, mb_strlen( $r['description'] ) );
        $this->assertStringEndsWith( "\u{2026}", $r['description'] );
        $r = xrowMetadataShareResolver::resolve( array( 'name' => 't', 'metadata.description' => 'abcdefghi jklmnop' ), $s );
        $this->assertSame( "abcdefghi\u{2026}", $r['description'] );
    }
}
