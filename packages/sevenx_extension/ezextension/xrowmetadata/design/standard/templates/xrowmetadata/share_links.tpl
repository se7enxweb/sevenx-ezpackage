{* Share links from share_metadata(): plain links, no third-party request on page view.
   Parameters: node (optional, a node object or node id), page_title (optional).
   Networks and order: xrowmetadata.ini [ShareSettings] Networks[]; unknown names are skipped. *}
{def $share_node = false()}{if is_set( $node )}{if $node|is_object}{set $share_node = $node}{elseif $node|is_numeric}{set $share_node = fetch( 'content', 'node', hash( 'node_id', $node ) )}{/if}{/if}
{def $share = share_metadata( $share_node, hash( 'page_title', cond( is_set( $page_title ), $page_title, '' ) ) )
     $networks = ezini( 'ShareSettings', 'Networks', 'xrowmetadata.ini' )}
{ezscript_require( array( 'xrowmetadata_share.js' ) )}
<ul class="share-links" data-share-links>
{foreach $networks as $network}
{switch match=$network}
{case match='email'}
<li><a href="mailto:?subject={$share.title|rawurlencode}&amp;body={$share.title|rawurlencode}%0A{$share.url|rawurlencode}">{'E-mail'|i18n( 'extension/xrowmetadata/share' )}</a></li>
{/case}
{case match='mastodon'}
<li><button type="button" hidden data-share-network="mastodon" data-share-title="{$share.title|wash}" data-share-url="{$share.url|wash}">{'Mastodon'|i18n( 'extension/xrowmetadata/share' )}</button>
<form hidden data-share-mastodon-form><label>{'Your Mastodon instance'|i18n( 'extension/xrowmetadata/share' )} <input type="text" name="instance" autocomplete="off" placeholder="mastodon.social" /></label> <button type="submit">{'Share'|i18n( 'extension/xrowmetadata/share' )}</button></form></li>
{/case}
{case match='bluesky'}
<li><a href="https://bsky.app/intent/compose?text={concat( $share.title, ' ', $share.url )|rawurlencode}">{'Bluesky'|i18n( 'extension/xrowmetadata/share' )}</a></li>
{/case}
{case match='linkedin'}
<li><a href="https://www.linkedin.com/sharing/share-offsite/?url={$share.url|rawurlencode}">{'LinkedIn'|i18n( 'extension/xrowmetadata/share' )}</a></li>
{/case}
{case match='copy'}
<li><button type="button" hidden data-share-network="copy" data-share-title="{$share.title|wash}" data-share-url="{$share.url|wash}">{'Copy link'|i18n( 'extension/xrowmetadata/share' )}</button></li>
{/case}
{case}{/case}
{/switch}
{/foreach}
</ul>
<p class="share-links-status" aria-live="polite" data-share-status data-text-copied="{'Link copied'|i18n( 'extension/xrowmetadata/share' )|wash}" data-text-failed="{'Copy failed'|i18n( 'extension/xrowmetadata/share' )|wash}" data-text-invalid="{'Invalid instance name'|i18n( 'extension/xrowmetadata/share' )|wash}"></p>
{undef $share $share_node $networks}
