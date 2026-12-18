<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/CategoryFavoritesRepository.php';
require_once __DIR__ . '/classes/CategoryFavoritesPlacement.php';

class PkCategoryFavorites extends Module
{
    private const STOCK_OPTION = 'PKCATEGORYFAVORITES_SHOW_OUT_OF_STOCK';
    private const STYLE_OPTION = 'PKCATEGORYFAVORITES_STYLE';
    private const HEADING_OPTION = 'PKCATEGORYFAVORITES_HEADING';
    private const CSS_MAX_BYTES = 20000;
    private const HEADING_MAX_LENGTH = 255;
    private const SECTIONS = ['products', 'settings', 'style'];

    private const DEFAULT_STYLE = [
        'background' => '#f2f7f6',
        'text' => '#182424',
        'accent' => '#174c43',
        'border' => '#d9e5e2',
        'divider' => '#d9e5e2',
        'radius' => 12,
        'css' => '',
    ];

    private $repository;
    private $categorySelections = [];

    public function __construct()
    {
        $this->name = 'pkcategoryfavorites';
        $this->tab = 'front_office_features';
        $this->version = '1.1.4';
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

        if ($this->registerHook(['displayHeaderCategory', 'actionFrontControllerSetMedia', 'actionOutputHTMLBefore']) && $this->repository->createTable()) {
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
        $headingOptionRemoved = Configuration::deleteByName(self::HEADING_OPTION);

        return $selectionRemoved && $stockOptionRemoved && $styleOptionRemoved && $headingOptionRemoved;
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
        $categoryId = $this->readId($_POST['pkcf_category'] ?? '');
        $token = hash_hmac('sha256', $this->name . '|' . (int) $employee->id . '|' . $shopId . '|' . $employee->passwd, _COOKIE_KEY_);
        $submittedToken = $_POST['pkcf_token'] ?? '';
        $validToken = is_string($submittedToken) && hash_equals($token, $submittedToken);

        if (($_POST['pkcf_search'] ?? '') === '1') {
            $this->sendProductMatches($validToken, $shopId, $categoryId ?? 0, $languageId, $defaultLanguageId);
        }

        $section = $_POST['pkcf_section'] ?? 'products';
        $section = in_array($section, self::SECTIONS, true) ? $section : 'products';
        $saveAction = $_POST['pkcf_save'] ?? '';
        if (in_array($saveAction, ['stock', 'heading'], true)) {
            $section = 'settings';
        } elseif (in_array($saveAction, ['products', 'style'], true)) {
            $section = $saveAction;
        }

        $categories = [];
        if ($section === 'products') {
            $categories = $this->repository->getCategories($shopId, $languageId, $defaultLanguageId);
            $categoryIds = array_map('intval', array_column($categories, 'id_category'));
            $categoryId = in_array($categoryId, $categoryIds, true) ? $categoryId : 0;
        }
        $message = '';
        if (isset($_POST['pkcf_save'])) {
            if (!$validToken) {
                $message = $this->displayError($this->l('Reload the configuration page and try again.'));
            } else {
                $message = $this->saveSettings($shopId, $categoryId ?? 0);
            }
        }

        $selection = [];
        $selectedProducts = [];
        if ($section === 'products' && $categoryId) {
            $selection = $this->repository->getSelection($shopId, $categoryId);
            $products = $this->repository->getSelectedProducts($shopId, $categoryId, $languageId, $defaultLanguageId, $selection);
            foreach ($selection as $productId) {
                if (isset($products[$productId])) {
                    $selectedProducts[] = $products[$productId];
                }
            }
        }

        $this->context->smarty->assign([
            'pkcf_token' => $token,
            'pkcf_section' => $section,
            'pkcf_categories' => $categories,
            'pkcf_category_id' => $categoryId ?? 0,
            'pkcf_selection' => array_pad($selectedProducts, 3, null),
            'pkcf_has_unavailable_selection' => count($selection) !== count($selectedProducts),
            'pkcf_search_script' => $this->_path . 'views/js/product-search.js?v=' . $this->version,
            'pkcf_show_out_of_stock' => $section === 'settings' && $this->showOutOfStock($shopId),
            'pkcf_heading' => $section === 'settings' ? $this->getBannerHeading($shopId) : '',
            'pkcf_heading_limit' => self::HEADING_MAX_LENGTH,
            'pkcf_style' => $section === 'style' ? $this->getStyle($shopId) : [],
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
        return $this->renderBanner($this->getCurrentCategoryId());
    }

    public function hookActionOutputHTMLBefore($params): void
    {
        $html = $params['html'] ?? null;
        if (!is_string($html)) {
            return;
        }

        $categoryId = $this->getCurrentCategoryId();
        if (!$categoryId || !$this->getCategorySelection($categoryId)) {
            return;
        }

        $offset = PkCategoryFavoritesPlacement::findInsertionOffset($html);
        if ($offset === null) {
            return;
        }

        $banner = $this->renderBanner($categoryId);
        if ($banner !== '') {
            $params['html'] = substr_replace($html, $banner, $offset, 0);
        }
    }

    private function renderBanner(int $categoryId): string
    {
        if ($categoryId <= 0) {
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

            $attributeId = (int) $rawProduct['id_product_attribute'];
            if ($attributeId) {
                $rawProduct['minimal_quantity'] = max(1, (int) ProductAttribute::getAttributeMinimalQty($attributeId));
            }

            $product = $presenter->present($settings, $rawProduct, $this->context->language);
            $cover = $product['cover'] ?? [];
            $showPrice = (bool) $product['show_price'];
            $quantity = max(1, (int) ($product['quantity_required'] ?? $product['minimal_quantity']));
            $canAddToCart = !$settings->catalog_mode && $showPrice && !empty($product['add_to_cart_url']);
            if ($settings->stock_management_enabled && !$product['allow_oosp'] && $product['quantity'] < $quantity) {
                $canAddToCart = false;
            }

            $products[] = [
                'id' => $productId,
                'name' => $product['name'],
                'url' => $product['url'],
                'image' => $cover['bySize']['small_default']['url'] ?? $cover['small']['url'] ?? '',
                'price' => $showPrice ? $product['price'] : '',
                'can_add_to_cart' => $canAddToCart,
                'attribute_id' => $attributeId,
                'quantity' => $quantity,
            ];
        }

        if (!$products) {
            return '';
        }

        $this->context->smarty->assign([
            'pkcf_banner_products' => $products,
            'pkcf_banner_heading' => $this->getBannerHeading($shopId),
            'pkcf_cart_url' => $this->context->link->getPageLink('cart', true),
            'pkcf_cart_token' => Tools::getToken(false),
        ]);

        return $this->fetch('module:pkcategoryfavorites/views/templates/hook/banner.tpl');
    }

    public function getCustomStylesheet(): string
    {
        $style = $this->getStyle((int) $this->context->shop->id);
        $rules = [];
        foreach (['background', 'text', 'accent', 'border', 'divider', 'radius'] as $name) {
            if ($style[$name] !== self::DEFAULT_STYLE[$name]) {
                $rules[] = '    --pkcf-' . $name . ': ' . $style[$name] . ($name === 'radius' ? 'px' : '') . ';';
            }
        }

        $stylesheet = $rules ? ".pk-category-favorites {\n" . implode("\n", $rules) . "\n}\n" : '';

        return $stylesheet . $style['css'];
    }

    private function sendProductMatches(bool $validToken, int $shopId, int $categoryId, int $languageId, int $defaultLanguageId): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        if (!$validToken) {
            http_response_code(403);
            echo '[]';
            exit;
        }

        $term = $_POST['pkcf_query'] ?? '';
        $term = is_string($term) ? trim($term) : '';
        if (!$categoryId || $term === '' || strlen($term) > 320 || !preg_match('//u', $term)) {
            echo '[]';
            exit;
        }

        $products = $this->repository->searchProducts($shopId, $categoryId, $languageId, $defaultLanguageId, $term);
        echo json_encode($products, JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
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

            case 'heading':
                $heading = $_POST['pkcf_heading'] ?? null;
                $heading = is_string($heading) ? trim($heading) : null;
                if ($heading === null || !preg_match('/\A[^\x00-\x1f\x7f]*\z/u', $heading) || mb_strlen($heading, 'UTF-8') > self::HEADING_MAX_LENGTH) {
                    return $this->displayError($this->l('Enter a single-line banner heading of up to 255 characters.'));
                }

                $saved = Configuration::updateValue(self::HEADING_OPTION, json_encode($heading, JSON_HEX_TAG), false, null, $shopId);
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

    private function getBannerHeading(int $shopId): string
    {
        $heading = json_decode((string) Configuration::get(self::HEADING_OPTION, null, null, $shopId));

        return is_string($heading) ? $heading : '';
    }

    private function getStyle(int $shopId): array
    {
        $stored = json_decode((string) Configuration::get(self::STYLE_OPTION, null, null, $shopId), true);
        if (is_array($stored) && !array_key_exists('divider', $stored)) {
            $stored['divider'] = $stored['border'] ?? self::DEFAULT_STYLE['divider'];
        }

        return $this->validateStyle($stored) ?? self::DEFAULT_STYLE;
    }

    private function validateStyle($style): ?array
    {
        if (!is_array($style)) {
            return null;
        }

        $result = [];
        foreach (['background', 'text', 'accent', 'border', 'divider'] as $name) {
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
