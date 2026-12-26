<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.1.0 adds multistore support, a footer text and the hook that displays it.
 */
function upgrade_module_1_1_0(DemoFoundation $module): bool
{
    // Creates the new table, setting and hook. What 1.0.0 installed is left alone.
    if (!$module->applyBlueprint()) {
        return false;
    }

    // Data is up to the module: banners created before the upgrade stay visible in every shop.
    return Db::getInstance()->execute(
        'INSERT IGNORE INTO `' . _DB_PREFIX_ . 'demo_banner_shop` (`id_demo_banner`, `id_shop`)
        SELECT b.`id_demo_banner`, s.`id_shop` FROM `' . _DB_PREFIX_ . 'demo_banner` b CROSS JOIN `' . _DB_PREFIX_ . 'shop` s',
    );
}
