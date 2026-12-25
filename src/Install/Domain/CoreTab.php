<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Domain;

/**
 * Parents a module tab is usually placed under. All of them exist in PrestaShop 8 and 9.
 */
enum CoreTab: string
{
    case Root = '';
    case Sell = 'SELL';
    case Improve = 'IMPROVE';
    case Configure = 'CONFIGURE';
    case Orders = 'AdminParentOrders';
    case Catalog = 'AdminCatalog';
    case Customers = 'AdminParentCustomer';
    case CustomerService = 'AdminParentCustomerThreads';
    case Statistics = 'AdminStats';
    case Modules = 'AdminParentModulesSf';
    case Design = 'AdminParentThemes';
    case Shipping = 'AdminParentShipping';
    case Payment = 'AdminParentPayment';
    case International = 'AdminInternational';
    case ShopParameters = 'ShopParameters';
    case AdvancedParameters = 'AdminAdvancedParameters';
}
