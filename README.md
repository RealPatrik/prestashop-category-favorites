# Obľúbené produkty podľa kategórie

Modul pre PrestaShop 8.x a 9.x od Patrika Kramára. Na stránke kategórie zobrazí až tri ručne vybrané produkty, každý v samostatnom riadku s fotografiou, názvom a cenou.

## Inštalácia a aktualizácia

1. Na stránke [najnovšieho vydania](https://github.com/RealPatrik/prestashop-category-favorites/releases/latest) stiahnite súbor `pkcategoryfavorites-*.zip` zo sekcie **Assets**.
2. V administrácii otvorte **Moduly → Správca modulov → Nahrať modul** a nahrajte ZIP bez rozbalenia. Rovnakým spôsobom aktualizujete existujúcu inštaláciu so zachovaním výberu produktov a nastavení.
3. Otvorte **Konfigurovať**.

## Záložky modulu

- **Produkty podľa kategórie** obsahujú vyhľadávanie podľa názvu alebo produktového kódu v zvolenej kategórii. Vybrať sa dajú najviac tri aktívne produkty s viditeľnosťou **Všade**. Pri prázdnom výbere sa banner skryje.
- **Nastavenia** umožňujú zmeniť nadpis bannera pre všetky kategórie obchodu a zobraziť aj vypredané produkty. Prázdny nadpis použije predvolený preklad a vypredané produkty sú predvolene skryté.
- **Vzhľad a CSS** umožňuje nastaviť farby, samostatnú farbu okraja a deliacej čiary, zaoblenie a vlastné CSS. Na zacielenie bannera slúži selektor `.pk-category-favorites`.

Ikona košíka používa štandardné pravidlá PrestaShopu. Pri produkte s kombináciami pridá predvolenú kombináciu, ak obchod povoľuje pridávanie kombinácií z výpisu. Názov a fotografia vedú na detail produktu.

Banner sa štandardne zobrazuje cez `displayHeaderCategory`. Ak tento hook banner nevloží, modul použije `actionOutputHTMLBefore` a vloží blok pred rozpoznaný výpis produktov, napríklad `#products` v šablóne Shoppica. Záložné umiestnenie funguje na stránkach kategórií s podporovaným identifikátorom výpisu. Rozpozná `#products`, `#product-list`, `#product-listing`, `#js-product-list-top` a `#js-product-list`.
