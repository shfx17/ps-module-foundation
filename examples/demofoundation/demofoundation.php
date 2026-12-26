<?php

declare(strict_types=1);

use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Install\Domain\CoreTab;
use Shfx17\PsModule\Foundation\Install\Domain\ModuleBlueprint;
use Shfx17\PsModule\Foundation\Install\Domain\TabDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\TableDefinition;
use Shfx17\PsModule\Foundation\Module\AbstractModule;
use Shfx17\PsModule\Foundation\Module\ModuleCategory;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsSchema;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class DemoFoundation extends AbstractModule
{
    public function __construct()
    {
        $this->name = 'demofoundation';
        $this->tab = ModuleCategory::FrontOfficeFeatures->value;
        $this->version = '1.1.0';
        $this->author = 'shfx17';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('Foundation demo', [], 'Modules.Demofoundation.Admin');
        $this->description = $this->trans('Shows how to use ps-module-foundation.', [], 'Modules.Demofoundation.Admin');
    }

    protected function blueprint(): ModuleBlueprint
    {
        return new ModuleBlueprint(
            tables: [
                new TableDefinition('demo_banner', [
                    '`id_demo_banner` INT UNSIGNED NOT NULL AUTO_INCREMENT',
                    '`position` INT UNSIGNED NOT NULL DEFAULT 0',
                    '`active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
                    'PRIMARY KEY (`id_demo_banner`)',
                    'KEY `active_position` (`active`, `position`)',
                ]),
                new TableDefinition('demo_banner_lang', [
                    '`id_demo_banner` INT UNSIGNED NOT NULL',
                    '`id_lang` INT UNSIGNED NOT NULL',
                    '`title` VARCHAR(255) NOT NULL',
                    'PRIMARY KEY (`id_demo_banner`, `id_lang`)',
                ]),
                // Added in 1.1.0, see upgrade/upgrade-1.1.0.php
                new TableDefinition('demo_banner_shop', [
                    '`id_demo_banner` INT UNSIGNED NOT NULL',
                    '`id_shop` INT UNSIGNED NOT NULL',
                    'PRIMARY KEY (`id_demo_banner`, `id_shop`)',
                ]),
            ],
            tabs: [
                new TabDefinition('AdminDemoFoundation', ['en' => 'Foundation demo', 'pl' => 'Demo Foundation'], CoreTab::Improve, icon: 'widgets'),
                new TabDefinition('AdminDemoFoundationBanners', ['en' => 'Banners', 'pl' => 'Banery'], 'AdminDemoFoundation'),
                new TabDefinition('AdminDemoFoundationSettings', ['en' => 'Settings', 'pl' => 'Ustawienia'], 'AdminDemoFoundation'),
            ],
            hooks: ['displayHome', 'displayFooter'],
        );
    }

    protected function defineSettings(): SettingsSchema
    {
        $general = $this->trans('General', [], 'Admin.Global');
        $advanced = $this->trans('Advanced', [], 'Modules.Demofoundation.Admin');

        return new SettingsSchema(
            'DEMOFOUNDATION',
            Field::text('heading', $this->trans('Heading', [], 'Modules.Demofoundation.Admin'))
                ->translatable()->required()->withDefault('Our offers')->onTab($general),
            Field::text('footer', $this->trans('Footer text', [], 'Modules.Demofoundation.Admin'))
                ->translatable()->withDefault('See you soon')->onTab($general),
            Field::toggle('enabled', $this->trans('Enabled', [], 'Admin.Global'))->withDefault(true)->onTab($general),
            Field::integer('limit', $this->trans('Number of banners', [], 'Modules.Demofoundation.Admin'))
                ->required()->withDefault(3)->onTab($general)
                ->withRule(fn(mixed $value): ?string => $value >= 1 && $value <= 20
                    ? null
                    : $this->trans('Enter a number from 1 to 20.', [], 'Modules.Demofoundation.Admin')),
            Field::multiSelect('devices', $this->trans('Devices', [], 'Modules.Demofoundation.Admin'), [
                'desktop' => $this->trans('Desktop', [], 'Modules.Demofoundation.Admin'),
                'mobile' => $this->trans('Mobile', [], 'Modules.Demofoundation.Admin'),
            ])->withDefault(['desktop', 'mobile'])->onTab($general),
            Field::textarea('note', $this->trans('Internal note', [], 'Modules.Demofoundation.Admin'))->onTab($advanced),
            Field::color('background', $this->trans('Background', [], 'Modules.Demofoundation.Admin'))
                ->withDefault('#ffffff')->onTab($advanced),
            Field::password('api_key', $this->trans('API key', [], 'Modules.Demofoundation.Admin'))->onTab($advanced),
            Field::categories('categories', $this->trans('Categories', [], 'Admin.Global'))->onTab($advanced),
        );
    }

    public function getContent(): void
    {
        Tools::redirectAdmin((string) $this->context->link?->getAdminLink('AdminDemoFoundationSettings'));
    }

    public function hookDisplayHome(): string
    {
        $settings = $this->settings();

        return $settings->bool('enabled') ? '<h2>' . htmlspecialchars($settings->string('heading')) . '</h2>' : '';
    }

    public function hookDisplayFooter(): string
    {
        return '<p>' . htmlspecialchars($this->settings()->string('footer')) . '</p>';
    }
}
