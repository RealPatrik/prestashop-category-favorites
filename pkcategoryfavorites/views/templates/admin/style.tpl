<div class="panel card">
  <h2 class="panel-heading card-header">{l s='Appearance and CSS' mod='pkcategoryfavorites'}</h2>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="pkcf_token" value="{$pkcf_token|escape:'html':'UTF-8'}">
      <input type="hidden" name="pkcf_category" value="{$pkcf_category_id|intval}">
      <div class="row">
        <div class="col-sm-4 form-group">
          <label for="pkcf-background">{l s='Background color' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-background" type="color" name="pkcf_style[background]" class="form-control" value="{$pkcf_style.background|escape:'html':'UTF-8'}">
        </div>
        <div class="col-sm-4 form-group">
          <label for="pkcf-text">{l s='Text color' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-text" type="color" name="pkcf_style[text]" class="form-control" value="{$pkcf_style.text|escape:'html':'UTF-8'}">
        </div>
        <div class="col-sm-4 form-group">
          <label for="pkcf-accent">{l s='Cart icon color' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-accent" type="color" name="pkcf_style[accent]" class="form-control" value="{$pkcf_style.accent|escape:'html':'UTF-8'}">
        </div>
        <div class="col-sm-4 form-group">
          <label for="pkcf-border">{l s='Border color' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-border" type="color" name="pkcf_style[border]" class="form-control" value="{$pkcf_style.border|escape:'html':'UTF-8'}">
        </div>
        <div class="col-sm-4 form-group">
          <label for="pkcf-divider">{l s='Divider color' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-divider" type="color" name="pkcf_style[divider]" class="form-control" value="{$pkcf_style.divider|escape:'html':'UTF-8'}">
        </div>
        <div class="col-sm-4 form-group">
          <label for="pkcf-radius">{l s='Border radius (px)' mod='pkcategoryfavorites'}</label>
          <input id="pkcf-radius" type="number" name="pkcf_style[radius]" class="form-control" min="0" max="40" required value="{$pkcf_style.radius|intval}">
        </div>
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
