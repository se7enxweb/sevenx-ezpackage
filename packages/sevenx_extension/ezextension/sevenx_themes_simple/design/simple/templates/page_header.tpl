
  <!-- Header area: START -->
  <header id="headerMain" class="header-main">
    {* include uri='design:menu/topbar.tpl' *}
    <nav class="navbar-main">
        <div class="container">
            <a href={"/"|ezurl} title="{ezini('SiteSettings','SiteName')}" class="navbar-brand">
                <img src={'logo.png'|ezimage()} alt="{$pagedesign.data_map.image.content[logo].text}" {if $pagedesign.data_map.image.content[original].width}width="{$pagedesign.data_map.image.content[original].width}" {/if}{if $pagedesign.data_map.image.content[original].height}height="{$pagedesign.data_map.image.content[original].height}" {/if}>
                {*
                {if $pagedesign.data_map.image.content.is_valid|not()}
                    {ezini('SiteSettings','SiteName')}
                {else}
                    <img src={$pagedesign.data_map.image.content[original].full_path|ezroot} alt="{$pagedesign.data_map.image.content[logo].text}" width="{$pagedesign.data_map.image.content[original].width}" height="{$pagedesign.data_map.image.content[original].height}" />
                {/if}
                *}
            </a>
            <button type="button" class="navbar-toggle" data-collapse-menu="#navbarCollapse" aria-label="{'Menu Icon'|i18n( 'design/ezwebin/page_header' )}">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div id="navbarCollapse" class="navbar-collapse">
                {* include uri='design:menu/multi-dropdown.tpl' *}
                {include uri='design:menu/dropdown.tpl'}
            </div>
            {* the header search: posted to content/search (answered with a 303 to the filtered search page), with the
               suggestions while typing (the kernel's parts/front_search_suggest.tpl) *}
            <form class="simple-search" method="post" action={'/content/search'|ezurl} role="search">
                <label for="simple-search-field" class="exps-sr-only">{'Search for'|i18n( 'design/admin/content/search' )}</label>
                <input id="simple-search-field" class="simple-search-field" type="search" name="SearchText" placeholder="{'Search'|i18n( 'design/admin/content/search' )}" />
                <button type="submit" class="simple-search-button">{'Search'|i18n( 'design/admin/content/search' )}</button>
                {* the suggestions exist from Exponential 6.0.15 on, with site.ini [SiteSearchSuggestSettings] *}
                {if ezini_hasvariable( 'SiteSearchSuggestSettings', 'Enabled', 'site.ini' )}
                {include uri='design:parts/front_search_suggest.tpl'}
                {/if}
            </form>
            <a href={concat( '/shop/', cond( ezini_hasvariable( 'BasketSettings', 'BasketViewName', 'shop.ini' ), ezini( 'BasketSettings', 'BasketViewName', 'shop.ini' ), 'basket' ) )|ezurl}><i class="fa-solid fa-cart-shopping fa-2xl"></i></a>
    </nav>
  </header>
  <!-- Header area: END -->