<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Module;

/**
 * Values accepted by \Module::$tab.
 */
enum ModuleCategory: string
{
    case Administration = 'administration';
    case AdvertisingMarketing = 'advertising_marketing';
    case AnalyticsStats = 'analytics_stats';
    case BillingInvoicing = 'billing_invoicing';
    case Checkout = 'checkout';
    case ContentManagement = 'content_management';
    case Dashboard = 'dashboard';
    case Emailing = 'emailing';
    case Export = 'export';
    case FrontOfficeFeatures = 'front_office_features';
    case I18nLocalization = 'i18n_localization';
    case MarketPlace = 'market_place';
    case Merchandizing = 'merchandizing';
    case MigrationTools = 'migration_tools';
    case Mobile = 'mobile';
    case Others = 'others';
    case PaymentsGateways = 'payments_gateways';
    case PaymentSecurity = 'payment_security';
    case PricingPromotion = 'pricing_promotion';
    case QuickBulkUpdate = 'quick_bulk_update';
    case SearchFilter = 'search_filter';
    case Seo = 'seo';
    case ShippingLogistics = 'shipping_logistics';
    case Slideshows = 'slideshows';
    case SmartShopping = 'smart_shopping';
    case SocialNetworks = 'social_networks';
}
