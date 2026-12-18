<section class="pk-category-favorites" aria-labelledby="pkcf-banner-title">
  <h2 class="pk-category-favorites__title" id="pkcf-banner-title">{l s='Most popular products' mod='pkcategoryfavorites'}</h2>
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
          <span class="pk-category-favorites__arrow" aria-hidden="true">&#8594;</span>
        </a>
      </li>
    {/foreach}
  </ul>
</section>
