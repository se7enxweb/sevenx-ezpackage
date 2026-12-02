{* admin4 share preview: the large and the small card as share_metadata() resolves them, plus one hint per warning. *}
{def $share = share_metadata( $node, hash() )}
<div class="a4-page a4-stack">

<p class="a4-meta">{'Language of this view: %language'|i18n( 'extension/xrowmetadata/share',, hash( '%language', $node.object.current_language|wash ) )}</p>

<div class="a4-card xrowmetadata-share-card">
    <div class="a4-card-head"><h3 class="a4-h3">{'Large card'|i18n( 'extension/xrowmetadata/share' )}</h3></div>
    {if $share.image}<img src="{$share.image.url|wash}" alt="{$share.image.alt|wash}" />{else}<p class="a4-empty">{'No image'|i18n( 'extension/xrowmetadata/share' )}</p>{/if}
    <p class="a4-meta">{$share.site_name|wash}</p>
    <h4 class="a4-h3">{$share.title|wash}</h4>
    <p>{$share.description|wash}</p>
</div>

<div class="a4-card xrowmetadata-share-card is-small">
    <div class="a4-card-head"><h3 class="a4-h3">{'Small card'|i18n( 'extension/xrowmetadata/share' )}</h3></div>
    {if $share.image}<img src="{$share.image.url|wash}" alt="{$share.image.alt|wash}" />{else}<p class="a4-empty">{'No image'|i18n( 'extension/xrowmetadata/share' )}</p>{/if}
    <h4 class="a4-h3">{$share.title|wash}</h4>
</div>

{if count( $share.warnings )}
<section class="a4-section">
<h3 class="a4-h3">{'Warnings'|i18n( 'extension/xrowmetadata/share' )}</h3>
<ul class="a4-stack">
{foreach $share.warnings as $code}
    <li><span class="a4-badge is-warn">
    {switch match=$code}
    {case match='no_image'}{'No image: add an image attribute or set a default image.'|i18n( 'extension/xrowmetadata/share' )|wash}{/case}
    {case match='default_image'}{'Default image in use: add an image to this page.'|i18n( 'extension/xrowmetadata/share' )|wash}{/case}
    {case match='no_description'}{'No description: fill the summary or description attribute.'|i18n( 'extension/xrowmetadata/share' )|wash}{/case}
    {case match='title_too_long'}{'Title too long: it was cut. Shorten the title.'|i18n( 'extension/xrowmetadata/share' )|wash}{/case}
    {case match='description_too_long'}{'Description too long: it was cut. Shorten the text.'|i18n( 'extension/xrowmetadata/share' )|wash}{/case}
    {case}{$code|wash}{/case}
    {/switch}
    </span></li>
{/foreach}
</ul>
</section>
{/if}
</div>
{undef $share}
