{* The search page. On a kernel with the filtered search of the sites (Exponential 6.0.15 and later: the kernel's
   design/standard content/front_search_page.tpl and site.ini [SiteSearchSuggestSettings] arrived together), it is
   that page: the search as view parameters, the forms posted and answered with a 303, a filter bar (content type,
   sort order), chips, "Did you mean" and the pages, each result as the design's line view. On an older kernel
   (6.0.14 and earlier), which has no front_search_page.tpl, it is the theme's own search page
   (content/search_results.tpl), so the page is never empty. *}
<div class="container simple-search-page">
{if ezini_hasvariable( 'SiteSearchSuggestSettings', 'Enabled', 'site.ini' )}
{include uri='design:content/front_search_page.tpl'}
{else}
{include uri='design:content/search_results.tpl'}
{/if}
</div>
