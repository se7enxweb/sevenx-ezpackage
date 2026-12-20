{def $rating = $attribute.content
     $ezsr_can_rate = and( $attribute.data_int|not, has_access_to_limitation( 'ezjscore', 'call', hash( 'FunctionList', 'ezstarrating_rate' ) ) )}

{* No microformat markup (the hReview aggregate classes): search engines read it as a review of an item without a type,
   and with no votes as an invalid one. The rating is described to them only as schema.org JSON-LD, by
   ezsr_structured_data (ezstarrating 6.0.24), when ezstarrating.ini [StructuredData] maps the class to a type that
   supports reviews and the rating has votes; otherwise it writes nothing. *}
<div class="ezsr-rating">

    <ul id="ezsr_rating_{$attribute.id}" class="ezsr-star-rating">
    <li id="ezsr_rating_percent_{$attribute.id}" class="ezsr-current-rating" style="width:{$rating.rounded_average|div(5)|mul(100)}%;">{'Currently %current_rating out of 5 Stars.'|i18n('extension/ezstarrating/datatype', '', hash( '%current_rating', concat('<span>', $rating.rounded_average|wash, '</span>') ))}</li>
    {for 1 to 5 as $num}
	<li><a{if $ezsr_can_rate} href="#"{/if} id="ezsr_{$attribute.id}_{$attribute.version}_{$num}" title="{'Rate %rating stars out of 5'|i18n('extension/ezstarrating/datatype', '', hash( '%rating', $num ))}" class="ezsr-stars-{$num}" rel="nofollow">{$num}</a></li>
    {/for}
    </ul>

    <span class="ezsr-rating-summary">
	{'Rating: %current_rating/5'|i18n('extension/ezstarrating/datatype', '', hash( '%current_rating', concat('<span id="ezsr_average_', $attribute.id, '" class="ezsr-average-rating">', $rating.rating|wash, '</span>') ))}
	({'%rating_count votes cast'|i18n('extension/ezstarrating/datatype', '', hash( '%rating_count', concat('<span id="ezsr_total_', $attribute.id, '" class="ezsr-rating-count">', $rating.rating_count|wash, '</span>') ))})
	{if $attribute.data_int} {'disabled'|i18n('extension/ezstarrating/datatype')}.{/if}
    </span>

    <p id="ezsr_just_rated_{$attribute.id}" class="ezsr-just-rated hide">{'Thank you for rating!'|i18n('extension/ezstarrating/datatype', 'When rating')}</p>
    <p id="ezsr_has_rated_{$attribute.id}" class="ezsr-has-rated hide">{'You have already rated this page, you can only rate it once!'|i18n('extension/ezstarrating/datatype', 'When rating')}</p>
    <p id="ezsr_changed_rating_{$attribute.id}" class="ezsr-changed-rating hide">{'Your rating has been changed, thanks for rating!'|i18n('extension/ezstarrating/datatype', 'When rating')}</p>
</div>
{def $ezsr_ld = ezsr_structured_data( $attribute )}
{if $ezsr_ld}<script type="application/ld+json">{$ezsr_ld}</script>{/if}
{undef $ezsr_ld}
{run-once}
{ezcss_require( 'star_rating.css' )}
{* Enable rating code if not disabled on attribute and user has access to rate! *}
{if $ezsr_can_rate}
    {* The rating runs on jQuery (design/standard/javascript/ezstarrating_jquery.js): the stars are links to "#" that the
       script handles, without inline code. Without the right to rate they are no links. *}
    {ezscript_require( array( 'ezjsc::jquery', 'ezjsc::jqueryio', 'ezstarrating_jquery.js' ) )}
{else}
    {if fetch( 'user', 'current_user' ).is_logged_in}
        <p id="ezsr_no_permission_{$attribute.id}" class="ezsr-no-permission">{"You don't have access to rate this page."|i18n( 'extension/ezstarrating/datatype' )}</p>
    {else}
        {if ezmodule( 'user/register' )}
            <p id="ezsr_no_permission_{$attribute.id}" class="ezsr-no-permission">{'%login_link_startLog in%login_link_end or %create_link_startcreate a user account%create_link_end to rate this page.'|i18n( 'extension/ezstarrating/datatype', , hash( '%login_link_start', concat( '<a href="', '/user/login'|ezurl('no'), '">' ), '%login_link_end', '</a>', '%create_link_start', concat( '<a href="', "/user/register"|ezurl('no'), '">' ), '%create_link_end', '</a>' ) )}</p>
        {else}
            <p id="ezsr_no_permission_{$attribute.id}" class="ezsr-no-permission">{'%login_link_startLog in%login_link_end to rate this page.'|i18n( 'extension/ezstarrating/datatype', , hash( '%login_link_start', concat( '<a href="', '/user/login'|ezurl('no'), '">' ), '%login_link_end', '</a>' ) )}</p>
        {/if}
    {/if}
{/if}
{/run-once}
{undef $rating $ezsr_can_rate}