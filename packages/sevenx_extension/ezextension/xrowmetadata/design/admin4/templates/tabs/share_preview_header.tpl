{* Tab header of the share preview (admininterface.ini [AdditionalTab_xrowmetadata_share]). No extra access check:
   the tab is part of the full view (content/read). *}
{def $share_tab_context = ezini( 'AdditionalTab_xrowmetadata_share', 'TranslationContext', 'admininterface.ini' )
     $share_tab_title = ezini( 'AdditionalTab_xrowmetadata_share', 'Title', 'admininterface.ini' )|i18n( $share_tab_context )
     $share_tab_description = ezini( 'AdditionalTab_xrowmetadata_share', 'Description', 'admininterface.ini' )|i18n( $share_tab_context )}
<li id="node-tab-{$tab}" class="{if $last}last{else}middle{/if}{if $node_tab_index|eq( $tab )} selected{/if}">
    {if $tabs_disabled}
        <span class="disabled" title="{'Tab is disabled, enable with toggler to the left of these tabs.'|i18n( 'design/admin/node/view/full' )}">{$share_tab_title|wash}</span>
    {else}
        <a href={concat( $node_url_alias, '/(tab)/', $tab )|ezurl} title="{$share_tab_description|wash}">{$share_tab_title|wash}</a>
    {/if}
</li>
{undef $share_tab_context $share_tab_title $share_tab_description}
