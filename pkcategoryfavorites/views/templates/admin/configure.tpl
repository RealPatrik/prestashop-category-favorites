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
      {if !$pkcf_products}
        <p class="help-block form-text">{l s='This category has no eligible products.' mod='pkcategoryfavorites'}</p>
      {/if}
      <form method="post">
        <input type="hidden" name="pkcf_token" value="{$pkcf_token|escape:'html':'UTF-8'}">
        <input type="hidden" name="pkcf_category" value="{$pkcf_category_id|intval}">
        {foreach from=$pkcf_selection key=pkcf_index item=pkcf_selected}
          <div class="form-group">
            <label for="pkcf-product-{$pkcf_index|intval}">{l s='Product in row %s' sprintf=[$pkcf_index+1] mod='pkcategoryfavorites'}</label>
            <select id="pkcf-product-{$pkcf_index|intval}" name="pkcf_product[{$pkcf_index|intval}]" class="form-control">
              <option value="">{l s='No product' mod='pkcategoryfavorites'}</option>
              {foreach from=$pkcf_products item=pkcf_product}
                <option value="{$pkcf_product.id_product|intval}"{if $pkcf_product.id_product == $pkcf_selected} selected{/if}>
                  {$pkcf_product.name|escape:'html':'UTF-8'}{if $pkcf_product.reference} · {$pkcf_product.reference|escape:'html':'UTF-8'}{/if} (#{$pkcf_product.id_product|intval})
                </option>
              {/foreach}
            </select>
          </div>
        {/foreach}
        <button type="submit" name="pkcf_save" value="products" class="btn btn-primary">{l s='Save products' mod='pkcategoryfavorites'}</button>
      </form>
    {/if}
  </div>
</div>

<div class="panel card">
  <h2 class="panel-heading card-header">{l s='Availability' mod='pkcategoryfavorites'}</h2>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="pkcf_token" value="{$pkcf_token|escape:'html':'UTF-8'}">
      <input type="hidden" name="pkcf_category" value="{$pkcf_category_id|intval}">
      <div class="form-group">
        <label>
          <input type="checkbox" name="pkcf_out_of_stock" value="1"{if $pkcf_show_out_of_stock} checked{/if}>
          {l s='Show out-of-stock products' mod='pkcategoryfavorites'}
        </label>
        <p class="help-block form-text">{l s='Applies to all categories in this shop. Stock is checked when stock management is enabled.' mod='pkcategoryfavorites'}</p>
      </div>
      <button type="submit" name="pkcf_save" value="stock" class="btn btn-primary">{l s='Save availability' mod='pkcategoryfavorites'}</button>
    </form>
  </div>
</div>

<div class="panel card">
  <h2 class="panel-heading card-header">{l s='Appearance and CSS' mod='pkcategoryfavorites'}</h2>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="pkcf_token" value="{$pkcf_token|escape:'html':'UTF-8'}">
      <input type="hidden" name="pkcf_category" value="{$pkcf_category_id|intval}">
      <div class="row">
        <div class="col-sm-3 form-group">
          <label for="pkcf-background">{l s='Background color' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-background" type="color" name="pkcf_style[background]" class="form-control" value="{$pkcf_style.background|escape:'html':'UTF-8'}">
        </div>
        <div class="col-sm-3 form-group">
          <label for="pkcf-text">{l s='Text color' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-text" type="color" name="pkcf_style[text]" class="form-control" value="{$pkcf_style.text|escape:'html':'UTF-8'}">
        </div>
        <div class="col-sm-3 form-group">
          <label for="pkcf-accent">{l s='Arrow color' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-accent" type="color" name="pkcf_style[accent]" class="form-control" value="{$pkcf_style.accent|escape:'html':'UTF-8'}">
        </div>
        <div class="col-sm-3 form-group">
          <label for="pkcf-border">{l s='Border color' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-border" type="color" name="pkcf_style[border]" class="form-control" value="{$pkcf_style.border|escape:'html':'UTF-8'}">
        </div>
      </div>
      <div class="form-group">
        <label for="pkcf-radius">{l s='Border radius (px)' mod='pkcategoryfavorites'}</label>
        <input id="pkcf-radius" type="number" name="pkcf_style[radius]" class="form-control" min="0" max="40" required value="{$pkcf_style.radius|intval}">
      </div>
      <div class="form-group">
        <label for="pkcf-css">{l s='Custom CSS' mod='pkcategoryfavorites'}</label>
        <textarea id="pkcf-css" name="pkcf_style[css]" class="form-control text-monospace" rows="8" maxlength="{$pkcf_css_limit|intval}" spellcheck="false" aria-describedby="pkcf-css-help">{$pkcf_style.css|escape:'html':'UTF-8'}</textarea>
        <p id="pkcf-css-help" class="help-block form-text">{l s='Target the banner with this selector:' mod='pkcategoryfavorites'} <code>.pk-category-favorites</code></p>
      </div>
      <button type="submit" name="pkcf_save" value="style" class="btn btn-primary">{l s='Save appearance' mod='pkcategoryfavorites'}</button>
    </form>
  </div>
</div>
