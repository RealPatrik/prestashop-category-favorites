# Obľúbené produkty podľa kategórie

Modul pre PrestaShop 8.x a 9.x od Patrika Kramára. Na stránke kategórie zobrazí až tri ručne vybrané produkty, každý v samostatnom riadku s fotografiou, názvom a cenou.

## Inštalácia

1. Stiahnite si [inštalačný ZIP](https://github.com/RealPatrik/prestashop-category-favorites/releases/download/v1.0.0/pkcategoryfavorites-1.0.0.zip) z vydania v1.0.0.
2. V administrácii otvorte **Moduly → Správca modulov → Nahrať modul** a nahrajte ZIP bez rozbalenia.
3. Otvorte **Konfigurovať** a vyberte produkty pre požadované kategórie.

## Nastavenia

- **Produkty podľa kategórie** umožňujú vybrať a zoradiť najviac tri aktívne produkty s viditeľnosťou **Všade**. Pri prázdnom výbere sa banner skryje.
- **Dostupnosť** umožňuje zobraziť aj vypredané produkty. Predvolene sú skryté.
- **Vzhľad a CSS** umožňuje nastaviť farby, okraje, zaoblenie a zadať vlastné CSS. Na zacielenie bannera slúži selektor `.pk-category-favorites`.

Banner využíva hook `displayHeaderCategory`. Na šablónach Classic a Hummingbird sa zobrazí pod podkategóriami a pred výpisom produktov. Modul bol overený na PrestaShope 8.2.9 s témou Classic a 9.2.2 s témou Hummingbird.
