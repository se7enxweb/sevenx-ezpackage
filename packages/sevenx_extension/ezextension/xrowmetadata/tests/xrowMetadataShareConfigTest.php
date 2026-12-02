<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The shipped [ShareSettings] (DB-less, parses the INI file): every source is a token the resolver knows,
 * every numeric key is an integer.
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/classes/xrowmetadatashareresolver.php';

class xrowMetadataShareConfigTest extends TestCase
{
    /** @return array key => string or list of strings, for one section */
    protected function section( $name, $file = null )
    {
        $file = $file ?? dirname( __DIR__ ) . '/settings/xrowmetadata.ini.append.php';
        $this->assertFileExists( $file );
        // Read as eZINI does: "#" lines are comments, "Key[]=v" appends, "Key[]" empties the list.
        $ini = array();
        $current = null;
        foreach ( preg_split( '/\r?\n/', (string)file_get_contents( $file ) ) as $line )
        {
            $line = trim( $line );
            if ( $line === '' || $line[0] === '#' )
            {
                continue;
            }
            if ( preg_match( '/^\[(.+)\]$/', $line, $m ) )
            {
                $current = $m[1];
                $ini[$current] = array();
            }
            elseif ( $current !== null && preg_match( '/^([A-Za-z0-9_]+)\[\](?:=(.*))?$/', $line, $m ) )
            {
                $ini[$current][$m[1]][] = isset( $m[2] ) ? $m[2] : '';
            }
            elseif ( $current !== null && preg_match( '/^([A-Za-z0-9_]+)=(.*)$/', $line, $m ) )
            {
                $ini[$current][$m[1]] = $m[2];
            }
        }
        $this->assertArrayHasKey( $name, $ini );
        return $ini[$name];
    }

    public function testEverySourceIsAKnownToken()
    {
        $share = $this->section( 'ShareSettings' );
        $seen = 0;
        foreach ( array( 'TitleSources', 'DescriptionSources', 'ImageSources' ) as $key )
        {
            $this->assertArrayHasKey( $key, $share );
            foreach ( $share[$key] as $token )
            {
                if ( $token === '' )
                {
                    continue;
                }
                ++$seen;
                $this->assertTrue( xrowMetadataShareResolver::knownToken( $token ), "$key: $token" );
            }
        }
        $this->assertGreaterThan( 3, $seen );
    }

    public function testNumericKeysAreIntegers()
    {
        $share = $this->section( 'ShareSettings' );
        foreach ( array( 'MinImageWidth', 'MaxTitleLength', 'MaxDescriptionLength' ) as $key )
        {
            $this->assertArrayHasKey( $key, $share );
            $this->assertMatchesRegularExpression( '/^\d+$/', $share[$key], $key );
        }
        foreach ( array( 'DefaultImageWidth', 'DefaultImageHeight' ) as $key )
        {
            $this->assertArrayHasKey( $key, $share );
            $this->assertMatchesRegularExpression( '/^(\d+)?$/', $share[$key], $key );
        }
    }

    public function testEveryKeyOfTheDesignIsPresent()
    {
        $share = $this->section( 'ShareSettings' );
        foreach ( array( 'Enabled', 'ImageAlias', 'DefaultImage', 'DefaultImageType', 'DefaultImageRemoteID',
                         'DefaultImageRemoteIDSetting', 'DefaultImageAttribute', 'ArticleClasses', 'TwitterCard',
                         'Networks' ) as $key )
        {
            $this->assertArrayHasKey( $key, $share, $key );
        }
        $this->assertSame( 'enabled', $share['Enabled'] );
        $this->assertContains( $share['TwitterCard'], array( 'summary', 'summary_large_image' ) );
        $this->assertSame( array( '', 'email', 'mastodon', 'bluesky', 'linkedin', 'copy' ), $share['Networks'] );
    }

    /** eZINI order: a bare "Key[]" resets the list; later files replace scalars and append to lists. */
    protected function merge( array $base, array $over )
    {
        foreach ( $over as $key => $value )
        {
            if ( is_array( $value ) )
            {
                $new = array();
                $reset = false;
                foreach ( $value as $item )
                {
                    if ( $item === '' && !$reset && !$new ) { $reset = true; continue; }
                    $new[] = $item;
                }
                $base[$key] = $reset ? $new : array_merge( (array)( $base[$key] ?? array() ), $new );
            }
            else
                $base[$key] = $value;
        }
        return $base;
    }

    /**
     * The xrowmetadata.ini a bundled design ships next to this extension. Skipped when the design is not
     * installed in the same extension directory, or does not use share_head.tpl yet.
     */
    protected function designSettings( $extension )
    {
        $file = dirname( __DIR__, 2 ) . '/' . $extension . '/settings/xrowmetadata.ini.append.php';
        if ( !is_file( $file ) )
            $this->markTestSkipped( "$extension is not installed next to xrowmetadata or ships no xrowmetadata.ini" );
        return $file;
    }

    /** The simple design keeps its old title and description, and its default image file exists. */
    public function testSimpleSettingsKeepTheOldTitleDescriptionAndImage()
    {
        $file = $this->designSettings( 'sevenx_themes_simple' );
        $dir = dirname( $file, 2 );
        $settings = $this->merge( $this->section( 'ShareSettings' ), $this->section( 'ShareSettings', $file ) );
        $site = array( 'page_title' => 'Path - Site', 'site.description' => 'Site text' );

        $r = xrowMetadataShareResolver::resolve( array( 'metadata.title' => 'Meta T', 'metadata.description' => 'Meta D' ) + $site, $settings );
        $this->assertSame( 'Meta T', $r['title'] );
        $this->assertSame( 'Meta D', $r['description'] );

        $r = xrowMetadataShareResolver::resolve( array( 'name' => 'Object' ) + $site, $settings );
        $this->assertSame( 'Path - Site', $r['title'] );
        $this->assertSame( 'Site text', $r['description'] );

        $this->assertSame( 'images/favicon/favicon-banner.png', $r['image']['url'] );
        $file = $dir . '/design/simple/' . $r['image']['url'];
        $this->assertFileExists( $file );
        $size = getimagesize( $file );
        $this->assertSame( $size[0], $r['image']['width'] );
        $this->assertSame( $size[1], $r['image']['height'] );
        $this->assertSame( $size['mime'], $r['image']['type'] );
    }

    /** The media design keeps its old title, description, image sources and 160 character cut. */
    public function testMediaSettingsKeepTheOldChain()
    {
        $file = $this->designSettings( 'sevenx_themes_media' );
        $dir = dirname( $file, 2 );
        $settings = $this->merge( $this->section( 'ShareSettings' ), $this->section( 'ShareSettings', $file ) );
        $site = array( 'page_title' => 'Path - Site', 'site.description' => 'Site text' );

        $r = xrowMetadataShareResolver::resolve( array( 'name' => 'Object', 'metadata.title' => 'Meta T' ) + $site, $settings );
        $this->assertSame( 'Object', $r['title'] );

        $r = xrowMetadataShareResolver::resolve( array( 'name' => 'Object', 'body' => 'Body', 'teaser_intro' => 'Teaser', 'metadata.description' => 'Meta D' ) + $site, $settings );
        $this->assertSame( 'Meta D', $r['description'] );
        $r = xrowMetadataShareResolver::resolve( array( 'name' => 'Object', 'body' => 'Body', 'teaser_intro' => 'Teaser' ) + $site, $settings );
        $this->assertSame( 'Teaser', $r['description'] );
        $r = xrowMetadataShareResolver::resolve( array( 'name' => 'Object', 'body' => 'Body' ) + $site, $settings );
        $this->assertSame( 'Body', $r['description'] );
        $r = xrowMetadataShareResolver::resolve( array( 'name' => 'Object' ) + $site, $settings );
        $this->assertSame( 'Object', $r['description'] );

        $this->assertSame( array( 'metadata.image', 'image', 'teaser_image' ), $settings['ImageSources'] );
        $this->assertSame( array( 'ng_article', 'ng_blog_post', 'ng_recipe', 'ng_news' ), $settings['ArticleClasses'] );
        $this->assertSame( 160, (int)$settings['MaxDescriptionLength'] );
        $this->assertSame( 'menu.ini;SiteInfo;RemoteID', $settings['DefaultImageRemoteIDSetting'] );

        $file = $dir . '/design/media/' . $settings['DefaultImage'];
        $this->assertFileExists( $file );
        $size = getimagesize( $file );
        $this->assertSame( $size[0], (int)$settings['DefaultImageWidth'] );
        $this->assertSame( $size[1], (int)$settings['DefaultImageHeight'] );
        $this->assertSame( $size['mime'], $settings['DefaultImageType'] );
    }

    /** The starter design keeps its old title, description, image sources, alias and article classes. */
    public function testJumperSettingsKeepTheOldChain()
    {
        $file = $this->designSettings( 'cjw_themes_jumper' );
        $dir = dirname( $file, 2 );
        $settings = $this->merge( $this->section( 'ShareSettings' ), $this->section( 'ShareSettings', $file ) );
        $site = array( 'site.name' => 'Site', 'site.description' => 'Site text' );

        $r = xrowMetadataShareResolver::resolve( array( 'name' => 'Object', 'metadata.title' => 'Meta T' ) + $site, $settings );
        $this->assertSame( 'Meta T', $r['title'] );
        $r = xrowMetadataShareResolver::resolve( array( 'name' => 'Object' ) + $site, $settings );
        $this->assertSame( 'Object', $r['title'] );
        $r = xrowMetadataShareResolver::resolve( $site, $settings );
        $this->assertSame( 'Site', $r['title'] );

        $r = xrowMetadataShareResolver::resolve( array( 'intro' => 'Intro', 'short_description' => 'Short', 'teaser_text' => 'Teaser' ) + $site, $settings );
        $this->assertSame( 'Teaser', $r['description'] );
        $r = xrowMetadataShareResolver::resolve( array( 'description' => 'Desc', 'intro' => 'Intro' ) + $site, $settings );
        $this->assertSame( 'Intro', $r['description'] );
        $r = xrowMetadataShareResolver::resolve( $site, $settings );
        $this->assertSame( 'Site text', $r['description'] );

        $rel = array( 'url' => 'https://x/r.jpg', 'width' => 1200, 'height' => 675, 'type' => 'image/jpeg', 'alt' => '' );
        $r = xrowMetadataShareResolver::resolve( array( 'related_multimedia' => $rel ) + $site, $settings );
        $this->assertSame( 'https://x/r.jpg', $r['image']['url'] );

        $this->assertSame( array( 'metadata.image', 'image', 'teaser_image', 'poster', 'additional_image', 'related_multimedia' ), $settings['ImageSources'] );
        $this->assertSame( 'cjw_i1200_16-9', $settings['ImageAlias'] );
        $this->assertSame( array( 'ng_article', 'ng_news', 'ng_blog_post', 'ng_recipe', 'tmv_event' ), $settings['ArticleClasses'] );

        $file = $dir . '/design/starter/' . $settings['DefaultImage'];
        $this->assertFileExists( $file );
        $size = getimagesize( $file );
        $this->assertSame( $size[0], (int)$settings['DefaultImageWidth'] );
        $this->assertSame( $size[1], (int)$settings['DefaultImageHeight'] );
        $this->assertSame( $size['mime'], $settings['DefaultImageType'] );
    }
}
