{* The theme's search page for a kernel without the filtered search of the sites (Exponential 6.0.14 and earlier),
   included by content/search.tpl. It reads what the kernel's content/search view hands every search page
   ($search_text, $search_result, $search_count, $stop_word_array, $search_timestamp, $view_parameters) and draws
   the form, the result count, each result as the design's line view and the pages. *}
{def $page_limit = 10
     $search = false()}
{if $use_template_search}
    {set $search = fetch( 'content', 'search', hash( 'text', $search_text,
                                                     'section_id', $search_section_id,
                                                     'subtree_array', $search_subtree_array,
                                                     'sort_by', array( 'modified', false() ),
                                                     'offset', $view_parameters.offset,
                                                     'limit', $page_limit ) )}
    {set $search_result = $search['SearchResult']
         $search_count = $search['SearchCount']
         $stop_word_array = $search['StopWordArray']}
{/if}

<h1>{'Search'|i18n( 'design/standard/content/search' )}</h1>

<form class="simple-search simple-search-form" method="get" action={'/content/search'|ezurl} role="search">
    <label for="simple-search-page-field" class="exps-sr-only">{'Search for'|i18n( 'design/admin/content/search' )}</label>
    <input id="simple-search-page-field" class="simple-search-field" type="search" name="SearchText" value="{$search_text|wash}" />
    <button type="submit" class="simple-search-button" name="SearchButton">{'Search'|i18n( 'design/standard/content/search' )}</button>
</form>

{if $stop_word_array}
<p>{'The following words were excluded from the search'|i18n( 'design/standard/content/search' )}:
{foreach $stop_word_array as $stop_word}{$stop_word.word|wash}{delimiter}, {/delimiter}{/foreach}</p>
{/if}

{if $search_text|ne( '' )}
{if $search_count|eq( 0 )}
<div class="simple-search-summary">
    <h2>{'No results were found when searching for "%1"'|i18n( 'design/standard/content/search', , array( $search_text|wash ) )}</h2>
    <p>{'Search tips'|i18n( 'design/standard/content/search' )}</p>
    <ul>
        <li>{'Check spelling of keywords.'|i18n( 'design/standard/content/search' )}</li>
        <li>{'Try changing some keywords eg. &quot;car&quot; instead of &quot;cars&quot;.'|i18n( 'design/standard/content/search' )}</li>
        <li>{'Try more general keywords.'|i18n( 'design/standard/content/search' )}</li>
        <li>{'Fewer keywords result in more matches. Try reducing keywords until you get a result.'|i18n( 'design/standard/content/search' )}</li>
    </ul>
</div>
{else}
<div class="simple-search-summary">
    <h2>{'Search for "%1" returned %2 matches'|i18n( 'design/standard/content/search', , array( $search_text|wash, $search_count ) )}</h2>
</div>
<div class="simple-search-results">
{foreach $search_result as $result}
    {node_view_gui view='line' content_node=$result}
{/foreach}
</div>
{include name=navigator
         uri='design:navigator/google.tpl'
         page_uri='/content/search'
         page_uri_suffix=concat( '?SearchText=', $search_text|urlencode, $search_timestamp|gt( 0 )|choose( '', concat( '&SearchTimestamp=', $search_timestamp ) ) )
         item_count=$search_count
         view_parameters=$view_parameters
         item_limit=$page_limit}
{/if}
{/if}
{undef $page_limit $search}
