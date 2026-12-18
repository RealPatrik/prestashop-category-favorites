<div class="panel card">
  <h2 class="panel-heading card-header">{l s='Products by category' mod='pkcategoryfavorites'}</h2>
  <div class="card-body">
    <form method="post">
      <div class="form-group">
        <label for="pkcf-category">{l s='Category' mod='pkcategoryfavorites'}</label>
        <select id="pkcf-category" name="pkcf_category" class="form-control" required>
          <option value="">{l s='Select a category' mod='pkcategoryfavorites'}</option>
          {foreach from=$pkcf_categories item=pkcf_category}
            <option value="{$pkcf_category.id_category|intval}"{if $pkcf_category.id_category == $pkcf_category_id} selected{/if}>
              {if $pkcf_category.level_depth > 1}{section name=pkcf_depth loop=$pkcf_category.level_depth start=1}&nbsp;&nbsp;{/section}↳ {/if}{$pkcf_category.name|escape:'html':'UTF-8'} (#{$pkcf_category.id_category|intval})
            </option>
          {/foreach}
        </select>
      </div>
      <button type="submit" class="btn btn-default btn-outline-secondary">{l s='Load category' mod='pkcategoryfavorites'}</button>
    </form>

    {if $pkcf_category_id}
      <hr>
      {if $pkcf_has_unavailable_selection}
        <p class="alert alert-warning">{l s='Some previously selected products are no longer eligible and are hidden on the storefront.' mod='pkcategoryfavorites'}</p>
      {/if}
      <p class="help-block form-text">{l s='Choose up to three active products with visibility set to Everywhere. Row order is shown below. Leave all rows empty to hide the banner.' mod='pkcategoryfavorites'}</p>
      <form method="post" data-pkcf-product-form
        data-searching="{l s='Searching products…' mod='pkcategoryfavorites'}"
        data-no-results="{l s='No matching products in this category.' mod='pkcategoryfavorites'}"
        data-search-error="{l s='Product search failed. Try again.' mod='pkcategoryfavorites'}">
        <input type="hidden" name="pkcf_token" value="{$pkcf_token|escape:'html':'UTF-8'}">
        <input type="hidden" name="pkcf_category" value="{$pkcf_category_id|intval}">
        {foreach from=$pkcf_selection key=pkcf_index item=pkcf_selected}
          <div class="form-group" data-pkcf-product-picker>
            <label for="pkcf-product-{$pkcf_index|intval}">{l s='Product in row %s' sprintf=[$pkcf_index+1] mod='pkcategoryfavorites'}</label>
            <input type="hidden" name="pkcf_product[{$pkcf_index|intval}]" value="{if $pkcf_selected}{$pkcf_selected.id_product|intval}{/if}">
            <p data-pkcf-current{if !$pkcf_selected} hidden{/if}>
              <span data-pkcf-current-label>{if $pkcf_selected}{$pkcf_selected.name|escape:'html':'UTF-8'}{if $pkcf_selected.reference} · {$pkcf_selected.reference|escape:'html':'UTF-8'}{/if} (#{$pkcf_selected.id_product|intval}){/if}</span>
              <button type="button" class="btn btn-default btn-outline-secondary btn-sm" data-pkcf-clear>{l s='Remove product' mod='pkcategoryfavorites'}</button>
            </p>
            <input type="search" id="pkcf-product-{$pkcf_index|intval}" class="form-control" data-pkcf-query
              placeholder="{l s='Search by name or product reference' mod='pkcategoryfavorites'}"
              role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="pkcf-results-{$pkcf_index|intval}"
              autocomplete="off" maxlength="80">
            <div data-pkcf-suggestions hidden>
              <ul id="pkcf-results-{$pkcf_index|intval}" class="list-group" role="listbox"></ul>
            </div>
            <div class="help-block form-text" role="status" data-pkcf-status></div>
          </div>
        {/foreach}
        <button type="submit" name="pkcf_save" value="products" class="btn btn-primary">{l s='Save products' mod='pkcategoryfavorites'}</button>
      </form>
    {/if}
  </div>
</div>

{if $pkcf_category_id}
  <script src="{$pkcf_search_script|escape:'html':'UTF-8'}" defer></script>
{/if}
