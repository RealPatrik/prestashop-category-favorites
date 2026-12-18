<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class PkCategoryFavoritesStylesModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        // This endpoint returns CSS without rendering the shop layout.
    }

    public function display()
    {
        header('Content-Type: text/css; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-cache');

        echo $this->module->getCustomStylesheet();
    }
}
