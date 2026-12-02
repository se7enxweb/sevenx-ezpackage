{* Open Graph and Twitter Card tags of a page head, from share_metadata().
   Parameters: node (optional, a node object or node id), page_title (optional).
   Prints nothing unless [ShareSettings] Enabled is "enabled". *}
{if ezini( 'ShareSettings', 'Enabled', 'xrowmetadata.ini' )|eq( 'enabled' )}
{def $share_node = false()}{if is_set( $node )}{if $node|is_object}{set $share_node = $node}{elseif $node|is_numeric}{set $share_node = fetch( 'content', 'node', hash( 'node_id', $node ) )}{/if}{/if}
{def $share = share_metadata( $share_node, hash( 'page_title', cond( is_set( $page_title ), $page_title, '' ) ) )}
<meta property="og:site_name" content="{$share.site_name|wash}" />
<meta property="og:type" content="{$share.type|wash}" />
<meta property="og:title" content="{$share.title|wash}" />
{if $share.description|ne( '' )}<meta property="og:description" content="{$share.description|wash}" />
{/if}
<meta property="og:url" content="{$share.url|wash}" />
<meta property="og:locale" content="{$share.locale|wash}" />
{if $share.image}
<meta property="og:image" content="{$share.image.url|wash}" />
{if $share.image.url|begins_with( 'https://' )}<meta property="og:image:secure_url" content="{$share.image.url|wash}" />
{/if}
{if $share.image.type|ne( '' )}<meta property="og:image:type" content="{$share.image.type|wash}" />
{/if}
{if $share.image.width|gt( 0 )}<meta property="og:image:width" content="{$share.image.width|wash}" />
{/if}
{if $share.image.height|gt( 0 )}<meta property="og:image:height" content="{$share.image.height|wash}" />
{/if}
{if $share.image.alt|ne( '' )}<meta property="og:image:alt" content="{$share.image.alt|wash}" />
{/if}
{/if}
{if $share.type|eq( 'article' )}{if $share_node}
<meta property="article:published_time" content="{$share_node.object.published|datetime( 'custom', '%c' )|wash}" />
<meta property="article:modified_time" content="{$share_node.object.modified|datetime( 'custom', '%c' )|wash}" />
{/if}{/if}
<meta name="twitter:card" content="{$share.card|wash}" />
<meta name="twitter:title" content="{$share.title|wash}" />
{if $share.description|ne( '' )}<meta name="twitter:description" content="{$share.description|wash}" />
{/if}
{if $share.image}<meta name="twitter:image" content="{$share.image.url|wash}" />
{/if}
{undef $share $share_node}
{/if}
