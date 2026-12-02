<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Share metadata of a node (Open Graph, Twitter card): reads the tokens from the node, the site and the INI and
 * lets xrowMetadataShareResolver pick. The static helpers below are pure.
 */
class xrowMetadataShare
{
    const INI_FILE = 'xrowmetadata.ini';
    const INI_GROUP = 'ShareSettings';

    protected static $listKeys = array(
        'TitleSources', 'DescriptionSources', 'ImageSources', 'ArticleClasses', 'Networks'
    );

    /**
     * @param eZContentObjectTreeNode|null $node
     * @param array $context page_title (the value the design passes)
     * @return array See xrowMetadataShareResolver::resolve()
     */
    public static function forNode( $node, array $context = array() )
    {
        if ( !class_exists( 'xrowMetadataShareResolver', false ) )
            require_once dirname( __FILE__ ) . '/xrowmetadatashareresolver.php';

        $ini = eZINI::instance( self::INI_FILE );
        $site = eZINI::instance( 'site.ini' );
        $raw = $ini->hasGroup( self::INI_GROUP ) ? $ini->group( self::INI_GROUP ) : array();
        $settings = self::normalizeSettings( $raw );
        $settings = self::absoluteDefaultImage( $settings );
        $classSettings = array();

        $values = self::siteValues( $site );
        if ( isset( $context['page_title'] ) )
            $values['page_title'] = self::plainText( $context['page_title'] );
        $defaultImage = self::defaultObjectImage( $settings, $ini );
        if ( $defaultImage !== null )
            $values['default_image'] = $defaultImage;

        $resolveContext = array(
            'class_identifier' => '',
            'url' => '',
            'site_name' => $values['site.name'],
            'locale' => '',
        );

        if ( $node instanceof eZContentObjectTreeNode )
        {
            $object = $node->attribute( 'object' );
            if ( !$object instanceof eZContentObject )
                return xrowMetadataShareResolver::resolve( $values, $settings, $classSettings, $resolveContext );
            $class = (string)$object->attribute( 'class_identifier' );
            $group = 'ShareClass_' . $class;
            if ( $ini->hasGroup( $group ) )
                $classSettings = self::normalizeSettings( $ini->group( $group ) );

            $values['name'] = self::plainText( $node->attribute( 'name' ) );
            $meta = null;
            $dataMap = $object->fetchDataMap( false, $object->currentLanguage() );
            if ( !is_array( $dataMap ) )
                $dataMap = array();
            $alias = (string)( ( $classSettings + $settings )['ImageAlias'] ?? 'opengraph' );
            foreach ( $dataMap as $attribute )
            {
                if ( $attribute->attribute( 'data_type_string' ) === 'xrowmetadata' )
                {
                    $meta = $attribute->content();
                    break;
                }
            }
            foreach ( self::sourceIdentifiers( $classSettings + $settings ) as $identifier )
            {
                if ( !isset( $dataMap[$identifier] ) )
                    continue;
                $value = self::attributeValue( $dataMap[$identifier], $alias );
                if ( $value !== null )
                    $values[$identifier] = $value;
            }
            if ( $meta instanceof xrowMetaData )
            {
                $values['metadata.title'] = self::plainText( $meta->title );
                $values['metadata.description'] = self::plainText( $meta->description );
                $info = $meta->attribute( 'og_image_info' );
                if ( is_array( $info ) && !empty( $info['url'] )
                    && self::isReadable( eZContentObject::fetch( (int)( $info['object_id'] ?? 0 ) ) ) )
                    $values['metadata.image'] = $info;
            }

            $resolveContext['class_identifier'] = $class;
            $resolveContext['locale'] = self::localeCode( self::languageLocale( $object ) );
            $resolveContext['url'] = self::canonicalUrl(
                $meta instanceof xrowMetaData ? (string)$meta->canonical_url : '',
                self::nodeUrl( $node, $site )
            );
        }

        return xrowMetadataShareResolver::resolve( $values, $settings, $classSettings, $resolveContext );
    }

    /** Tags removed, entities decoded, whitespace collapsed. */
    public static function plainText( $html )
    {
        $text = html_entity_decode( strip_tags( (string)$html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        return trim( preg_replace( '/\s+/u', ' ', $text ) ?? $text );
    }

    /** 'de-DE' => 'de_DE'; a bare language or anything else is returned with '-' replaced. */
    public static function localeCode( $code )
    {
        return str_replace( '-', '_', trim( (string)$code ) );
    }

    /** The metadata canonical URL when absolute http(s), else the fallback. */
    public static function canonicalUrl( $metaCanonical, $fallback )
    {
        $metaCanonical = trim( (string)$metaCanonical );
        return preg_match( '#^https?://[^\s/]+#i', $metaCanonical ) === 1 ? $metaCanonical : (string)$fallback;
    }

    /**
     * Raw INI group to resolver settings: list keys become lists without empty entries, empty
     * values of other keys are dropped (the resolver defaults apply), numbers stay strings.
     */
    public static function normalizeSettings( array $raw )
    {
        $settings = array();
        foreach ( $raw as $key => $value )
        {
            if ( in_array( $key, self::$listKeys, true ) )
                $settings[$key] = array_values( array_filter( array_map( 'trim', (array)$value ), 'strlen' ) );
            elseif ( is_array( $value ) )
                $settings[$key] = array_values( array_filter( array_map( 'trim', $value ), 'strlen' ) );
            elseif ( trim( (string)$value ) !== '' )
                $settings[$key] = trim( (string)$value );
        }
        return $settings;
    }

    /** Attribute identifiers named in the source lists (fixed tokens left out), in order, unique. */
    public static function sourceIdentifiers( array $settings )
    {
        $fixed = array( 'name', 'page_title' );
        $out = array();
        foreach ( array( 'TitleSources', 'DescriptionSources', 'ImageSources' ) as $key )
        {
            foreach ( (array)( $settings[$key] ?? array() ) as $token )
            {
                if ( preg_match( '/^[a-z0-9_]+$/', (string)$token ) === 1 && !in_array( $token, $fixed, true ) )
                    $out[$token] = $token;
            }
        }
        return array_values( $out );
    }

    /** The first non-empty candidate locale code, else the language code. */
    public static function pickLocale( $httpLocaleCode, $languageCode )
    {
        $code = trim( (string)$httpLocaleCode );
        return $code !== '' ? $code : trim( (string)$languageCode );
    }

    protected static function siteValues( $site )
    {
        $name = (string)$site->variable( 'SiteSettings', 'SiteName' );
        $meta = $site->hasVariable( 'SiteSettings', 'MetaDataArray' ) ? (array)$site->variable( 'SiteSettings', 'MetaDataArray' ) : array();
        $description = trim( (string)( $meta['description'] ?? '' ) );
        if ( $description === '' && $site->hasVariable( 'SiteSettings', 'SiteDescription' ) )
            $description = (string)$site->variable( 'SiteSettings', 'SiteDescription' );
        return array(
            'site.name' => self::plainText( $name ),
            'site.description' => self::plainText( $description ),
        );
    }

    protected static function attributeValue( $attribute, $alias )
    {
        switch ( $attribute->attribute( 'data_type_string' ) )
        {
            case 'ezstring':
            case 'eztext':
            case 'ezxmltext':
            case 'ezrichtext':
                $text = $attribute->attribute( 'data_type_string' ) === 'ezstring' || $attribute->attribute( 'data_type_string' ) === 'eztext'
                    ? $attribute->toString() : $attribute->content()->attribute( 'output' )->attribute( 'output_text' );
                return self::plainText( $text );
            case 'ezimage':
                return $attribute->hasContent() ? self::imageHash( $attribute, $alias ) : null;
            case 'ezobjectrelation':
            case 'ezobjectrelationlist':
                $ids = $attribute->attribute( 'data_type_string' ) === 'ezobjectrelation'
                    ? array( (int)$attribute->attribute( 'data_int' ) )
                    : array_map( 'intval', explode( '-', (string)$attribute->toString() ) );
                foreach ( $ids as $id )
                {
                    $object = $id > 0 ? xrowMetaDataOpenGraphImage::usableObject( $id ) : false;
                    if ( !self::isReadable( $object ) )
                        continue;
                    $imageAttribute = xrowMetaDataOpenGraphImage::imageAttribute( $object );
                    $image = $imageAttribute && $imageAttribute->attribute( 'data_type_string' ) === 'ezimage'
                        ? self::imageHash( $imageAttribute, $alias ) : null;
                    if ( $image !== null )
                    {
                        $image['alt'] = $image['alt'] !== '' ? $image['alt'] : (string)$object->attribute( 'name' );
                        return $image;
                    }
                }
                return null;
        }
        return null;
    }

    /** A design path in DefaultImage ("images/…") becomes an absolute URL, as the ezdesign operator plus host would. */
    protected static function absoluteDefaultImage( array $settings )
    {
        $path = (string)( $settings['DefaultImage'] ?? '' );
        if ( $path === '' || preg_match( '#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $path ) )
            return $settings;
        $tried = array();
        $info = eZTemplateDesignResource::fileMatch( eZTemplateDesignResource::allDesignBases(), false, $path, $tried );
        if ( $info === false )
            $settings['DefaultImage'] = '';
        else
            $settings['DefaultImage'] = xrowMetaDataOpenGraphImage::absoluteURL( $info['path'] );
        return $settings;
    }

    /** Whether the current user may read the related object; its image URL and name end up in public tags. */
    public static function isReadable( $object )
    {
        return is_object( $object ) && (bool)$object->attribute( 'can_read' );
    }

    /** The node when the current user may read it, otherwise null (the page then gets the site defaults). */
    public static function readableNode( $node )
    {
        return is_object( $node ) && (bool)$node->attribute( 'can_read' ) ? $node : null;
    }

    protected static function imageHash( $attribute, $alias )
    {
        $found = xrowMetaDataOpenGraphImage::imageAlias( $attribute->content(), $alias );
        if ( !$found )
            return null;
        return array(
            'url' => xrowMetaDataOpenGraphImage::absoluteURL( $found['url'] ),
            'width' => (int)( $found['width'] ?? 0 ),
            'height' => (int)( $found['height'] ?? 0 ),
            'type' => (string)( $found['mime_type'] ?? '' ),
            'alt' => trim( (string)( $found['alternative_text'] ?? '' ) ),
        );
    }

    protected static function defaultObjectImage( array $settings, $ini )
    {
        $remoteId = (string)( $settings['DefaultImageRemoteID'] ?? '' );
        $ref = (string)( $settings['DefaultImageRemoteIDSetting'] ?? '' );
        if ( $remoteId === '' && $ref !== '' )
        {
            $parts = explode( ';', $ref );
            if ( count( $parts ) === 3 )
            {
                $other = eZINI::instance( $parts[0] );
                if ( $other->hasVariable( $parts[1], $parts[2] ) )
                    $remoteId = (string)$other->variable( $parts[1], $parts[2] );
            }
        }
        if ( $remoteId === '' )
            return null;
        $object = eZContentObject::fetchByRemoteID( $remoteId );
        if ( !$object instanceof eZContentObject )
            return null;
        $identifier = (string)( $settings['DefaultImageAttribute'] ?? 'site_opengraph_image' );
        $map = $object->dataMap();
        if ( !isset( $map[$identifier] ) || !$map[$identifier]->hasContent() )
            return null;
        return self::imageHash( $map[$identifier], (string)( $settings['ImageAlias'] ?? 'opengraph' ) );
    }

    protected static function languageLocale( $object )
    {
        $language = eZContentLanguage::fetchByLocale( $object->currentLanguage() );
        $localeObject = $language ? $language->attribute( 'locale_object' ) : null;
        return self::pickLocale( $localeObject ? $localeObject->attribute( 'http_locale_code' ) : '', $object->currentLanguage() );
    }

    protected static function nodeUrl( $node, $site )
    {
        $main = (int)$node->attribute( 'main_node_id' ) === (int)$node->attribute( 'node_id' )
            ? $node : eZContentObjectTreeNode::fetch( (int)$node->attribute( 'main_node_id' ) );
        if ( $main instanceof eZContentObjectTreeNode )
            $node = $main;
        $path = '/' . $node->attribute( 'url_alias' );
        $index = (string)$site->variable( 'SiteSettings', 'IndexPage' );
        if ( preg_match( '#content/view/full/(\d+)$#', $index, $m ) && (int)$m[1] === (int)$node->attribute( 'node_id' ) )
            $path = '/';
        eZURI::transformURI( $path, false, 'full', false );
        return $path;
    }
}
