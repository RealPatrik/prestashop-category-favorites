<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class PkCategoryFavoritesRepository
{
    private const TABLE = 'pkcategoryfavorites_selection';

    public function createTable(): bool
    {
        return Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
            `id_shop` INT UNSIGNED NOT NULL,
            `id_category` INT UNSIGNED NOT NULL,
            `id_product_1` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_product_2` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_product_3` INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (`id_shop`, `id_category`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
    }

    public function dropTable(): bool
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    public function getSelection(int $shopId, int $categoryId): array
    {
        $query = new DbQuery();
        $query->select('id_product_1, id_product_2, id_product_3');
        $query->from(self::TABLE);
        $query->where('id_shop = ' . $shopId . ' AND id_category = ' . $categoryId);
        $row = Db::getInstance()->getRow($query, false);

        if (!$row) {
            return [];
        }

        return array_values(array_filter([(int) $row['id_product_1'], (int) $row['id_product_2'], (int) $row['id_product_3']]));
    }

    public function saveSelection(int $shopId, int $categoryId, array $productIds): bool
    {
        $db = Db::getInstance();
        if (!$productIds) {
            return $db->delete(self::TABLE, 'id_shop = ' . $shopId . ' AND id_category = ' . $categoryId);
        }

        return $db->insert(self::TABLE, [
            'id_shop' => $shopId,
            'id_category' => $categoryId,
            'id_product_1' => $productIds[0],
            'id_product_2' => $productIds[1] ?? 0,
            'id_product_3' => $productIds[2] ?? 0,
        ], false, true, Db::ON_DUPLICATE_KEY);
    }

    public function getCategories(int $shopId, int $languageId, int $defaultLanguageId): array
    {
        $query = new DbQuery();
        $query->select('c.id_category, c.level_depth, COALESCE(cl.name, dl.name) AS name');
        $query->from('category', 'c');
        $query->innerJoin('category_shop', 'cs', 'cs.id_category = c.id_category AND cs.id_shop = ' . $shopId);
        $query->leftJoin('category_lang', 'cl', 'cl.id_category = c.id_category AND cl.id_shop = cs.id_shop AND cl.id_lang = ' . $languageId);
        $query->leftJoin('category_lang', 'dl', 'dl.id_category = c.id_category AND dl.id_shop = cs.id_shop AND dl.id_lang = ' . $defaultLanguageId);
        $query->where('c.id_parent > 0');
        $query->where('c.active = 1');
        $query->orderBy('c.nleft, c.id_category');

        return Db::getInstance()->executeS($query, true, false) ?: [];
    }

    public function getSelectedProducts(int $shopId, int $categoryId, int $languageId, int $defaultLanguageId, array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $query = $this->localizedProductsQuery($shopId, $categoryId, $languageId, $defaultLanguageId);
        $query->where('p.id_product IN (' . implode(', ', array_map('intval', $productIds)) . ')');

        return array_column(Db::getInstance()->executeS($query) ?: [], null, 'id_product');
    }

    public function searchProducts(int $shopId, int $categoryId, int $languageId, int $defaultLanguageId, string $term): array
    {
        $query = $this->localizedProductsQuery($shopId, $categoryId, $languageId, $defaultLanguageId);
        $like = pSQL(strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']), true);
        $query->where("(COALESCE(NULLIF(pl.name, ''), dl.name) LIKE '%$like%' ESCAPE '!' OR p.reference LIKE '%$like%' ESCAPE '!')");
        $query->orderBy("(p.reference = '" . pSQL($term, true) . "') DESC, name, p.id_product");
        $query->limit(12);

        return Db::getInstance()->executeS($query) ?: [];
    }

    public function getVisibleSelection(int $shopId, int $categoryId, array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $query = $this->visibleProductsQuery($shopId, $categoryId);
        $query->select('p.id_product');
        $query->where('p.id_product IN (' . implode(', ', array_map('intval', $productIds)) . ')');
        $rows = Db::getInstance()->executeS($query, true, false) ?: [];
        $visibleIds = array_map('intval', array_column($rows, 'id_product'));

        return array_values(array_intersect($productIds, $visibleIds));
    }

    private function visibleProductsQuery(int $shopId, int $categoryId): DbQuery
    {
        $query = new DbQuery();
        $query->from('category_product', 'cp');
        $query->innerJoin('category_shop', 'cs', 'cs.id_category = cp.id_category AND cs.id_shop = ' . $shopId);
        $query->innerJoin('product', 'p', 'p.id_product = cp.id_product');
        $query->innerJoin('product_shop', 'ps', 'ps.id_product = p.id_product AND ps.id_shop = ' . $shopId);
        $query->where('cp.id_category = ' . $categoryId);
        $query->where("ps.active = 1 AND ps.visibility = 'both'");

        return $query;
    }

    private function localizedProductsQuery(int $shopId, int $categoryId, int $languageId, int $defaultLanguageId): DbQuery
    {
        $query = $this->visibleProductsQuery($shopId, $categoryId);
        $query->select('p.id_product, p.reference, COALESCE(NULLIF(pl.name, \'\'), dl.name) AS name');
        $query->leftJoin('product_lang', 'pl', 'pl.id_product = p.id_product AND pl.id_shop = ps.id_shop AND pl.id_lang = ' . $languageId);
        $query->leftJoin('product_lang', 'dl', 'dl.id_product = p.id_product AND dl.id_shop = ps.id_shop AND dl.id_lang = ' . $defaultLanguageId);

        return $query;
    }
}
