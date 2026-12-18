<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/CategoryFavoritesRepository.php';

class PkCategoryFavorites extends Module
{
    private const STOCK_OPTION = 'PKCATEGORYFAVORITES_SHOW_OUT_OF_STOCK';
    private const STYLE_OPTION = 'PKCATEGORYFAVORITES_STYLE';
    private const CSS_MAX_BYTES = 20000;

    private const DEFAULT_STYLE = [
        'background' => '#f2f7f6',
        'text' => '#182424',
        'accent' => '#174c43',
        'border' => '#d9e5e2',
        'radius' => 12,
        'css' => '',
    ];

    private $repository;
    private $categorySelections = [];

    public function __construct()
    {
        $this->name = 'pkcategoryfavorites';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Patrik Kramár';
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->l('Favorite products by category');
        $this->description = $this->l('Show a hand-picked list of up to three products above each category listing.');
        $this->confirmUninstall = $this->l('Uninstalling deletes saved category selections and module settings.');
        $this->repository = new PkCategoryFavoritesRepository();
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        if ($this->registerHook(['displayHeaderCategory', 'actionFrontControllerSetMedia']) && $this->repository->createTable()) {
            return true;
        }

        parent::uninstall();

        return false;
    }

    public function uninstall()
    {
        if (!parent::uninstall()) {
            return false;
        }

        $selectionRemoved = $this->repository->dropTable();
        $stockOptionRemoved = Configuration::deleteByName(self::STOCK_OPTION);
        $styleOptionRemoved = Configuration::deleteByName(self::STYLE_OPTION);

        return $selectionRemoved && $stockOptionRemoved && $styleOptionRemoved;
    }

    public function getContent()
    {
        $employee = $this->context->employee;
        if (!Validate::isLoadedObject($employee) || !$this->getPermission('configure', $employee)) {
            return $this->displayError($this->l('You do not have permission to configure this module.'));
        }

        if (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP) {
            return $this->displayWarning($this->l('Select a specific shop to configure this module.'));
        }

        $shopId = (int) $this->context->shop->id;
        $languageId = (int) $this->context->language->id;
        $defaultLanguageId = (int) Configuration::get('PS_LANG_DEFAULT', null, null, $shopId);
        $categories = $this->repository->getCategories($shopId, $languageId, $defaultLanguageId);
        $categoryIds = array_map('intval', array_column($categories, 'id_category'));
        $categoryId = $this->readId($_POST['pkcf_category'] ?? '');
        $validCategory = in_array($categoryId, $categoryIds, true);
        $token = hash_hmac('sha256', $this->name . '|' . (int) $employee->id . '|' . $shopId . '|' . $employee->passwd, _COOKIE_KEY_);
        $message = '';

        if (isset($_POST['pkcf_save'])) {
            $submittedToken = $_POST['pkcf_token'] ?? '';
            if (!is_string($submittedToken) || !hash_equals($token, $submittedToken)) {
                $message = $this->displayError($this->l('Reload the configuration page and try again.'));
            } else {
                $message = $this->saveSettings($shopId, $validCategory ? $categoryId : 0);
            }
        }

        $products = $validCategory ? $this->repository->getProductOptions($shopId, $categoryId, $languageId, $defaultLanguageId) : [];
        $selection = $validCategory ? $this->repository->getSelection($shopId, $categoryId) : [];
        $productIds = array_map('intval', array_column($products, 'id_product'));
        $visibleSelection = array_values(array_intersect($selection, $productIds));

        $this->context->smarty->assign([
            'pkcf_token' => $token,
            'pkcf_categories' => $categories,
            'pkcf_category_id' => $validCategory ? $categoryId : 0,
            'pkcf_products' => $products,
            'pkcf_selection' => array_pad($visibleSelection, 3, 0),
            'pkcf_has_unavailable_selection' => count($selection) !== count($visibleSelection),
            'pkcf_show_out_of_stock' => $this->showOutOfStock($shopId),
            'pkcf_style' => $this->getStyle($shopId),
            'pkcf_css_limit' => self::CSS_MAX_BYTES,
        ]);

        return $message . $this->fetch('module:pkcategoryfavorites/views/templates/admin/configure.tpl');
    }

    public function hookActionFrontControllerSetMedia($params)
    {
        $categoryId = $this->getCurrentCategoryId();
        if (!$categoryId || !$this->getCategorySelection($categoryId)) {
            return;
        }

        $controller = $this->context->controller;
        $controller->registerStylesheet($this->name, 'modules/' . $this->name . '/views/css/banner.css', [
            'media' => 'all',
            'priority' => 150,
            'version' => $this->version,
        ]);

        $stylesheet = $this->getCustomStylesheet();
        if ($stylesheet !== '') {
            $url = $this->context->link->getModuleLink($this->name, 'styles', ['v' => substr(hash('sha256', $stylesheet), 0, 16)]);
            $controller->registerStylesheet($this->name . '-custom', $url, ['server' => 'remote', 'priority' => 151]);
        }
    }

    public function hookDisplayHeaderCategory($params)
    {
        $categoryId = $this->getCurrentCategoryId();
        if (!$categoryId) {
            return '';
        }

        $shopId = (int) $this->context->shop->id;
        $productIds = $this->repository->getVisibleSelection($shopId, $categoryId, $this->getCategorySelection($categoryId));
        if (!$productIds) {
            return '';
        }

        $products = [];
        $onlyInStock = (bool) Configuration::get('PS_STOCK_MANAGEMENT') && !$this->showOutOfStock($shopId);
        $assembler = new ProductAssembler($this->context);
        $presenterFactory = new ProductPresenterFactory($this->context);
        $presenter = $presenterFactory->getPresenter();
        $settings = $presenterFactory->getPresentationSettings();

        foreach ($productIds as $productId) {
            if ($onlyInStock && Product::getQuantity($productId, 0) <= 0) {
                continue;
            }

            $rawProduct = $assembler->assembleProduct(['id_product' => $productId]);
            if (empty($rawProduct['name'])) {
                continue;
            }

            $product = $presenter->present($settings, $rawProduct, $this->context->language);
            $cover = $product['cover'] ?? [];
            $products[] = [
                'name' => $product['name'],
                'url' => $product['url'],
                'image' => $cover['bySize']['small_default']['url'] ?? $cover['small']['url'] ?? '',
                'price' => $product['show_price'] ? $product['price'] : '',
            ];
        }

        if (!$products) {
            return '';
        }

        $this->context->smarty->assign(['pkcf_banner_products' => $products]);

        return $this->fetch('module:pkcategoryfavorites/views/templates/hook/banner.tpl');
    }

    public function getCustomStylesheet(): string
    {
        $style = $this->getStyle((int) $this->context->shop->id);
        $rules = [];
        foreach (['background', 'text', 'accent', 'border', 'radius'] as $name) {
            if ($style[$name] !== self::DEFAULT_STYLE[$name]) {
                $rules[] = '    --pkcf-' . $name . ': ' . $style[$name] . ($name === 'radius' ? 'px' : '') . ';';
            }
        }

        $stylesheet = $rules ? ".pk-category-favorites {\n" . implode("\n", $rules) . "\n}\n" : '';

        return $stylesheet . $style['css'];
    }

    private function saveSettings(int $shopId, int $categoryId): string
    {
        switch ($_POST['pkcf_save']) {
            case 'products':
                $submittedProducts = $_POST['pkcf_product'] ?? null;
                if (!$categoryId || !is_array($submittedProducts) || array_keys($submittedProducts) !== [0, 1, 2]) {
                    return $this->displayError($this->l('Select a category and up to three products.'));
                }

                $productIds = array_map([$this, 'readId'], $submittedProducts);
                if (in_array(null, $productIds, true)) {
                    return $this->displayError($this->l('Select valid products for this category.'));
                }

                $productIds = array_values(array_filter($productIds));
                if (count($productIds) !== count(array_unique($productIds))) {
                    return $this->displayError($this->l('Each product can be selected only once per category.'));
                }
                if ($this->repository->getVisibleSelection($shopId, $categoryId, $productIds) !== $productIds) {
                    return $this->displayError($this->l('Select active products from this category with visibility set to Everywhere.'));
                }
                $saved = $this->repository->saveSelection($shopId, $categoryId, $productIds);
                break;

            case 'stock':
                $saved = Configuration::updateValue(self::STOCK_OPTION, (int) (($_POST['pkcf_out_of_stock'] ?? '') === '1'), false, null, $shopId);
                break;

            case 'style':
                $style = $this->validateStyle($_POST['pkcf_style'] ?? null);
                if ($style === null) {
                    return $this->displayError($this->l('Check the colors, border radius and custom CSS length.'));
                }
                $saved = Configuration::updateValue(self::STYLE_OPTION, json_encode($style, JSON_HEX_TAG), false, null, $shopId);
                break;

            default:
                return $this->displayError($this->l('Reload the configuration page and try again.'));
        }

        return $saved
            ? $this->displayConfirmation($this->l('Settings saved.'))
            : $this->displayError($this->l('The settings could not be saved.'));
    }

    private function readId($value): ?int
    {
        if ($value === '') {
            return 0;
        }
        if (!is_string($value) || !ctype_digit($value) || strlen($value) > 10 || (float) $value > 4294967295) {
            return null;
        }

        return (int) $value;
    }

    private function getCurrentCategoryId(): int
    {
        $controller = $this->context->controller;
        if (!$controller instanceof CategoryControllerCore) {
            return 0;
        }

        $category = $controller->getCategory();

        return $category instanceof Category && $category->active ? (int) $category->id : 0;
    }

    private function getCategorySelection(int $categoryId): array
    {
        if (!isset($this->categorySelections[$categoryId])) {
            $this->categorySelections[$categoryId] = $this->repository->getSelection((int) $this->context->shop->id, $categoryId);
        }

        return $this->categorySelections[$categoryId];
    }

    private function showOutOfStock(int $shopId): bool
    {
        return (bool) Configuration::get(self::STOCK_OPTION, null, null, $shopId);
    }

    private function getStyle(int $shopId): array
    {
        $stored = json_decode((string) Configuration::get(self::STYLE_OPTION, null, null, $shopId), true);

        return $this->validateStyle($stored) ?? self::DEFAULT_STYLE;
    }

    private function validateStyle($style): ?array
    {
        if (!is_array($style)) {
            return null;
        }

        $result = [];
        foreach (['background', 'text', 'accent', 'border'] as $name) {
            $color = $style[$name] ?? null;
            if (!is_string($color) || !preg_match('/\A#[0-9a-f]{6}\z/i', $color)) {
                return null;
            }

            $result[$name] = strtolower($color);
        }

        $radius = $style['radius'] ?? null;
        if (!is_scalar($radius) || filter_var($radius, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 40]]) === false) {
            return null;
        }

        $css = $style['css'] ?? null;
        if (!is_string($css) || strlen($css) > self::CSS_MAX_BYTES || !preg_match('//u', $css) || strpos($css, "\0") !== false) {
            return null;
        }

        return $result + ['radius' => (int) $radius, 'css' => trim($css)];
    }
}
