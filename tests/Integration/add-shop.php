<?php

declare(strict_types=1);

/*
 * Turns multistore on and adds a second shop at <shop URL>/second/, with the modules of the first one.
 *
 * Usage: php tests/Integration/add-shop.php <shop directory>
 */

require $argv[1] . '/config/config.inc.php';

Configuration::updateGlobalValue('PS_MULTISHOP_FEATURE_ACTIVE', 1);

$first = new Shop(1);
$shop = new Shop();
$shop->name = 'Second';
$shop->id_shop_group = $first->id_shop_group;
$shop->id_category = $first->id_category;
$shop->theme_name = $first->theme_name;
$shop->active = true;

if (!$shop->add()) {
    exit('The shop could not be added.');
}

$shop->copyShopData(1, array_fill_keys(array_keys(Shop::getAssoTables()), true));

$firstUrl = (new ShopUrl((int) Db::getInstance()->getValue('SELECT id_shop_url FROM ' . _DB_PREFIX_ . 'shop_url WHERE id_shop = 1')));
$url = new ShopUrl();
$url->id_shop = $shop->id;
$url->domain = $firstUrl->domain;
$url->domain_ssl = $firstUrl->domain_ssl;
$url->physical_uri = $firstUrl->physical_uri;
$url->virtual_uri = 'second/';
$url->main = true;
$url->active = true;

if (!$url->add()) {
    exit('The address of the shop could not be added.');
}

echo 'Added shop ' . $shop->id;
