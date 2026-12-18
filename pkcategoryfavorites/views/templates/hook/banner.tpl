<section class="pk-category-favorites" aria-labelledby="pkcf-banner-title">
  <h2 class="pk-category-favorites__title" id="pkcf-banner-title">
    {if $pkcf_banner_heading !== ''}{$pkcf_banner_heading|escape:'html':'UTF-8'}{else}{l s='Most popular products' mod='pkcategoryfavorites'}{/if}
  </h2>
  <ul class="pk-category-favorites__list" role="list">
    {foreach from=$pkcf_banner_products item=pkcf_product}
      <li class="pk-category-favorites__item">
        <a class="pk-category-favorites__link" href="{$pkcf_product.url|escape:'html':'UTF-8'}">
          <span class="pk-category-favorites__thumbnail" aria-hidden="true">
            {if $pkcf_product.image}
              <img src="{$pkcf_product.image|escape:'html':'UTF-8'}" alt="" width="56" height="56" decoding="async">
            {/if}
          </span>
          <span class="pk-category-favorites__name">{$pkcf_product.name|escape:'html':'UTF-8'}</span>
          <span class="pk-category-favorites__price">{$pkcf_product.price|escape:'html':'UTF-8'}</span>
        </a>
        {if $pkcf_product.can_add_to_cart}
          <form class="pk-category-favorites__cart" method="post" action="{$pkcf_cart_url|escape:'html':'UTF-8'}">
            <input type="hidden" name="token" value="{$pkcf_cart_token|escape:'html':'UTF-8'}">
            <input type="hidden" name="id_product" value="{$pkcf_product.id|intval}">
            <input type="hidden" name="id_product_attribute" value="{$pkcf_product.attribute_id|intval}">
            <input type="hidden" name="qty" value="{$pkcf_product.quantity|intval}">
            <input type="hidden" name="add" value="1">
            <input type="hidden" name="action" value="update">
            <button type="submit" class="pk-category-favorites__cart-button" data-button-action="add-to-cart" data-ps-ref="add-to-cart"
              aria-label="{l s='Add to cart' mod='pkcategoryfavorites'} — {$pkcf_product.name|escape:'html':'UTF-8'}"
              title="{l s='Add to cart' mod='pkcategoryfavorites'}">
              <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M2 3h2l2.5 12h12l2-8H5.5M9 10h6m-3-3v6"/>
                <circle cx="8" cy="20" r="1"/>
                <circle cx="18" cy="20" r="1"/>
              </svg>
            </button>
          </form>
        {/if}
      </li>
    {/foreach}
  </ul>
</section>
