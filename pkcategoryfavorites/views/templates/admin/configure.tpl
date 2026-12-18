<nav class="form-group" aria-label="{l s='Module sections' mod='pkcategoryfavorites'}">
  <form method="post" class="btn-group">
    <input type="hidden" name="pkcf_category" value="{$pkcf_category_id|intval}">
    <button type="submit" name="pkcf_section" value="products" class="btn {if $pkcf_section === 'products'}btn-primary{else}btn-default btn-outline-secondary{/if}"{if $pkcf_section === 'products'} aria-current="page"{/if}>
      {l s='Products by category' mod='pkcategoryfavorites'}
    </button>
    <button type="submit" name="pkcf_section" value="settings" class="btn {if $pkcf_section === 'settings'}btn-primary{else}btn-default btn-outline-secondary{/if}"{if $pkcf_section === 'settings'} aria-current="page"{/if}>
      {l s='Settings' mod='pkcategoryfavorites'}
    </button>
    <button type="submit" name="pkcf_section" value="style" class="btn {if $pkcf_section === 'style'}btn-primary{else}btn-default btn-outline-secondary{/if}"{if $pkcf_section === 'style'} aria-current="page"{/if}>
      {l s='Appearance and CSS' mod='pkcategoryfavorites'}
    </button>
  </form>
</nav>

{if $pkcf_section === 'settings'}
  {include file='module:pkcategoryfavorites/views/templates/admin/settings.tpl'}
{elseif $pkcf_section === 'style'}
  {include file='module:pkcategoryfavorites/views/templates/admin/style.tpl'}
{else}
  {include file='module:pkcategoryfavorites/views/templates/admin/products.tpl'}
{/if}
