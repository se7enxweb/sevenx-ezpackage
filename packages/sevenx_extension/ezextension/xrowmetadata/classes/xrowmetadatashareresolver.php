<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Picks the title, description and image of a page for sharing (Open Graph, Twitter card) from an ordered list of
 * sources. Pure: works on arrays only, the caller reads the attributes and the INI.
 */
class xrowMetadataShareResolver
{
    const WARNING_NO_IMAGE = 'no_image';
    const WARNING_DEFAULT_IMAGE = 'default_image';
    const WARNING_NO_DESCRIPTION = 'no_description';
    const WARNING_TITLE_TOO_LONG = 'title_too_long';
    const WARNING_DESCRIPTION_TOO_LONG = 'description_too_long';

    /** Fixed source tokens besides attribute identifiers. */
    protected static $fixedTokens = array(
        'metadata.title', 'metadata.description', 'metadata.image',
        'name', 'page_title', 'site.name', 'site.description'
    );

    /**
     * True for a fixed token or an attribute identifier (^[a-z0-9_]+$).
     *
     * @param string $token
     * @return bool
     */
    public static function knownToken( $token )
    {
        return in_array( $token, self::$fixedTokens, true ) || preg_match( '/^[a-z0-9_]+$/', (string)$token ) === 1;
    }

    /**
     * @param array $values Source token => value. Text sources are strings, image sources hashes with
     *                      url, width, height, type, alt. The key "default_image" may hold the image of a
     *                      default object (same hash), used when the design default is not set.
     * @param array $settings The keys of [ShareSettings]: TitleSources, DescriptionSources, ImageSources
     *                      (lists), MinImageWidth, DefaultImage (url), DefaultImageWidth, DefaultImageHeight,
     *                      DefaultImageType, ArticleClasses, MaxTitleLength, MaxDescriptionLength, TwitterCard.
     * @param array $classSettings Keys of [ShareClass_<id>]; each key replaces the one in $settings.
     * @param array $context class_identifier, url, site_name, locale (passed through, type derived).
     * @return array title, description, image (hash or null), type, url, site_name, locale, card, warnings
     */
    public static function resolve( array $values, array $settings, array $classSettings = array(), array $context = array() )
    {
        $settings = $classSettings + $settings;
        $warnings = array();

        $title = self::firstText( (array)( $settings['TitleSources'] ?? array() ), $values );
        $maxTitle = (int)( $settings['MaxTitleLength'] ?? 70 );
        if ( $maxTitle > 0 && mb_strlen( $title ) > $maxTitle )
            $warnings[] = self::WARNING_TITLE_TOO_LONG;

        $description = self::firstText( (array)( $settings['DescriptionSources'] ?? array() ), $values );
        if ( $description === '' )
            $warnings[] = self::WARNING_NO_DESCRIPTION;
        else
        {
            $maxDescription = (int)( $settings['MaxDescriptionLength'] ?? 200 );
            $cut = self::cut( $description, $maxDescription );
            if ( $cut !== $description )
            {
                $description = $cut;
                $warnings[] = self::WARNING_DESCRIPTION_TOO_LONG;
            }
        }

        $image = self::pickImage( (array)( $settings['ImageSources'] ?? array() ), $values, (int)( $settings['MinImageWidth'] ?? 0 ) );
        if ( $image === null )
        {
            $image = self::defaultImage( $settings, $values );
            $warnings[] = $image === null ? self::WARNING_NO_IMAGE : self::WARNING_DEFAULT_IMAGE;
        }

        $articleClasses = (array)( $settings['ArticleClasses'] ?? array() );
        $class = (string)( $context['class_identifier'] ?? '' );

        return array(
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'type' => in_array( $class, $articleClasses, true ) ? 'article' : 'website',
            'url' => (string)( $context['url'] ?? '' ),
            'site_name' => (string)( $context['site_name'] ?? '' ),
            'locale' => (string)( $context['locale'] ?? '' ),
            'card' => $image === null ? 'summary' : (string)( $settings['TwitterCard'] ?? 'summary_large_image' ),
            'warnings' => $warnings,
        );
    }

    protected static function firstText( array $tokens, array $values )
    {
        foreach ( $tokens as $token )
        {
            if ( !self::knownToken( $token ) || !isset( $values[$token] ) || !is_scalar( $values[$token] ) )
                continue;
            $text = trim( preg_replace( '/\s+/u', ' ', (string)$values[$token] ) ?? (string)$values[$token] );
            if ( $text !== '' )
                return $text;
        }
        return '';
    }

    protected static function pickImage( array $tokens, array $values, $minWidth )
    {
        foreach ( $tokens as $token )
        {
            if ( !self::knownToken( $token ) || !isset( $values[$token] ) )
                continue;
            $image = self::normalizeImage( $values[$token] );
            if ( $image !== null && $image['width'] >= $minWidth && $image['width'] > 0 )
                return $image;
        }
        return null;
    }

    protected static function defaultImage( array $settings, array $values )
    {
        $url = (string)( $settings['DefaultImage'] ?? '' );
        if ( $url !== '' )
        {
            return array(
                'url' => $url,
                'width' => (int)( $settings['DefaultImageWidth'] ?? 0 ),
                'height' => (int)( $settings['DefaultImageHeight'] ?? 0 ),
                'type' => (string)( $settings['DefaultImageType'] ?? '' ),
                'alt' => '',
            );
        }
        return isset( $values['default_image'] ) ? self::normalizeImage( $values['default_image'] ) : null;
    }

    protected static function normalizeImage( $image )
    {
        if ( !is_array( $image ) || empty( $image['url'] ) )
            return null;
        return array(
            'url' => (string)$image['url'],
            'width' => (int)( $image['width'] ?? 0 ),
            'height' => (int)( $image['height'] ?? 0 ),
            'type' => (string)( $image['type'] ?? '' ),
            'alt' => (string)( $image['alt'] ?? '' ),
        );
    }

    /** Cuts on a word boundary and appends an ellipsis; the result is at most $max characters long. */
    protected static function cut( $text, $max )
    {
        if ( $max <= 0 || mb_strlen( $text ) <= $max )
            return $text;
        $head = mb_substr( $text, 0, $max - 1 );
        // The character after the head is a space: the head ends on a word boundary already.
        if ( mb_substr( $text, $max - 1, 1 ) !== ' ' )
        {
            $pos = mb_strrpos( $head, ' ' );
            if ( $pos !== false )
                $head = mb_substr( $head, 0, $pos );
        }
        return rtrim( $head, " ,.;:-" ) . "\u{2026}";
    }
}
