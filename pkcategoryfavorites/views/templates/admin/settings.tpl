<div class="panel card">
  <h2 class="panel-heading card-header">{l s='Settings' mod='pkcategoryfavorites'}</h2>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="pkcf_token" value="{$pkcf_token|escape:'html':'UTF-8'}">
      <input type="hidden" name="pkcf_category" value="{$pkcf_category_id|intval}">
      <div class="form-group">
        <h3>{l s='Availability' mod='pkcategoryfavorites'}</h3>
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
