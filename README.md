# PS Module Foundation

[![CI](https://github.com/shfx17/ps-module-foundation/actions/workflows/ci.yml/badge.svg)](https://github.com/shfx17/ps-module-foundation/actions/workflows/ci.yml)

A foundation for PrestaShop 8 and 9 modules. You describe what your module needs: tables, tabs, hooks,
settings, lists and forms. The package installs it, validates it, stores it and cleans it up.

- **Transactional installer.** If any step fails, everything done so far is rolled back.
- **Typed settings.** One definition provides the defaults, the form, the validation and typed reading.
- **CRUD controllers.** A list and a form for an `ObjectModel`, with languages, multistore, filters and bulk actions.
- **Ordering.** Drag and drop that stays correct with paging and filters, saved with a single `UPDATE`.
- **Images.** Verified uploads, resized once and encoded to several formats, rotated upright, written atomically.
- **Permissions.** Every change made in the back office checks the employee's profile.

## Requirements

| PrestaShop | PHP |
|---|---|
| 8.0 – 8.2 | 8.1 |
| 9.x | 8.1 or newer, as supported by your PrestaShop version |

PHP 8.1 is the only version supported by both PrestaShop 8 and 9. The `gd` and `fileinfo` extensions are required,
`exif` is recommended.

## Installation

```bash
composer require shfx17/ps-module-foundation
```

Until the package is published on Packagist, add the repository first:

```bash
composer config repositories.foundation vcs https://github.com/shfx17/ps-module-foundation
```

Set `"prepend-autoloader": false` in the `config` section of your module's `composer.json`, so that the module never
takes precedence over PrestaShop's own libraries.

## Quick start

```php
use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Install\Domain\{CoreTab, ModuleBlueprint, TabDefinition, TableDefinition};
use Shfx17\PsModule\Foundation\Module\{AbstractModule, ModuleCategory};
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsSchema;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class MyModule extends AbstractModule
{
    public function __construct()
    {
        $this->name = 'mymodule';
        $this->tab = ModuleCategory::FrontOfficeFeatures->value;
        $this->version = '1.0.0';
        $this->author = 'Me';
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('My module', [], 'Modules.Mymodule.Admin');
    }

    protected function blueprint(): ModuleBlueprint
    {
        return new ModuleBlueprint(
            tables: [
                new TableDefinition('my_banner', [
                    '`id_my_banner` INT UNSIGNED NOT NULL AUTO_INCREMENT',
                    '`position` INT UNSIGNED NOT NULL DEFAULT 0',
                    'PRIMARY KEY (`id_my_banner`)',
                ]),
            ],
            tabs: [
                new TabDefinition('AdminMyModuleSettings', ['en' => 'My module', 'pl' => 'Mój moduł'], CoreTab::Modules),
            ],
            hooks: ['displayHome'],
        );
    }

    protected function defineSettings(): SettingsSchema
    {
        return new SettingsSchema(
            'MYMODULE',
            Field::text('heading', 'Heading')->translatable()->required()->withDefault('Our offers'),
            Field::integer('limit', 'Number of banners')->withDefault(3),
            Field::toggle('enabled', 'Enabled')->withDefault(true),
        );
    }

    public function hookDisplayHome(): string
    {
        return $this->settings()->bool('enabled')
            ? htmlspecialchars($this->settings()->string('heading'))
            : '';
    }
}
```

`install()` and `uninstall()` are already implemented. If you override them, call the parent method.

A complete module is available in [`examples/demofoundation`](examples/demofoundation).

## Installer

Steps run in this order: tables, default settings, tabs, hooks. Uninstallation runs them in reverse.

- Existing tables and settings are kept, and are not removed by a rollback.
- A tab that belongs to PrestaShop or to another module is never changed. The installation fails with an explanation.
- A missing parent tab is an error, instead of silently creating a tab in the wrong place.
- Defaults are stored globally, so every shop of a multistore inherits them.
- **Uninstalling deletes the module's tables and settings.** Uploaded images stay on the disk.

Use `needsUpgrade()` to find out whether newer files were uploaded without running the upgrade. It executes a query, so do
not call it in the constructor, which PrestaShop runs on front office pages too.

## Upgrading a module

Add what is new to `blueprint()` and `defineSettings()`, raise the version, and call `applyBlueprint()` from the upgrade
script. It creates the tables, settings, tabs and hooks the shop does not have yet, and leaves the others alone:

```php
// upgrade/upgrade-1.1.0.php
function upgrade_module_1_1_0(MyModule $module): bool
{
    return $module->applyBlueprint()
        && Db::getInstance()->execute('ALTER TABLE `' . _DB_PREFIX_ . 'my_banner` ADD `link` VARCHAR(255) NULL');
}
```

- Existing tables are never altered. Change their columns in the script, as above, **and** in `blueprint()`, which new
  installations use.
- Nothing is removed or renamed. Drop what a new version no longer needs in the script.
- If a step of `applyBlueprint()` fails, everything that call created is rolled back. The reason is in the logs of
  PrestaShop (*Advanced Parameters > Logs*), because PrestaShop 8 does not display it.
- PrestaShop records the new version and disables the module even when the script fails, so it will not run the same
  script again. Ship the fix with the upgrade script of a next version; `applyBlueprint()` is safe to repeat.

See [the script of the example module](examples/demofoundation/upgrade/upgrade-1.1.0.php), which also migrates data.

## Settings page

```php
use Shfx17\PsModule\Foundation\Admin\AbstractSettingsController;

class AdminMyModuleSettingsController extends AbstractSettingsController
{
}
```

That is all. The form is generated from `defineSettings()`. Override `onSaved()` to clear a cache.

Either the whole form is stored or nothing is. Rejected input is displayed again next to the error messages.

### Field types

| Method | Value | Notes |
|---|---|---|
| `text` | `string` | Markup is rejected, because PrestaShop would silently strip it |
| `textarea` | `string` | Plain text, line breaks and `<`, `>`, `&` are preserved |
| `richText` | `string` | HTML, cleaned by PrestaShop's purifier |
| `password` | `string` | Never sent back to the browser. A blank field keeps the stored value |
| `color` | `string` | `#rrggbb` |
| `integer`, `decimal` | `int`, `float` or `null` | `null` when left blank |
| `toggle` | `bool` | |
| `select` | `string` | Only declared choices are accepted |
| `multiSelect` | list of `string` | Settings only |
| `categories` | list of `int` | Settings only, one per form |
| `image` | – | Entities only |

Modifiers: `required()`, `translatable()`, `withDefault()`, `withHint()`, `onTab()`, `withRule()`.

```php
Field::integer('limit', 'Limit')->withRule(
    fn (mixed $value): ?string => $value > 20 ? 'The limit is 20.' : null,
);
```

### Reading settings

```php
$this->settings()->string('heading');      // current language
$this->settings()->string('heading', 2);   // language 2
$this->settings()->int('limit');
$this->settings()->list('categories');
```

Reading does not cost a query: PrestaShop keeps the configuration in memory. If you read a `textarea` with
`Configuration::get()` directly, decode it with `htmlspecialchars_decode()`.

## Entity controllers

```php
use Shfx17\PsModule\Foundation\Admin\{AbstractEntityController, Column};
use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Media\Domain\{ImageFormat, ImageSlot};

class AdminMyBannersController extends AbstractEntityController
{
    protected function entityClass(): string
    {
        return MyBanner::class;
    }

    protected function columns(): array
    {
        return [
            Column::id('id_my_banner'),
            Column::text('title', 'Title'),
            Column::status('Active'),
            Column::position('Position'),
        ];
    }

    protected function fields(): array
    {
        return [
            Field::text('title', 'Title')->translatable()->required(),
            Field::image(new ImageSlot('cover', [ImageFormat::Webp, ImageFormat::Jpeg], maxWidth: 1920), 'Cover'),
            Field::toggle('active', 'Active')->withDefault(true),
        ];
    }
}
```

The rest follows from the `ObjectModel` definition:

| Definition | Effect |
|---|---|
| `'multilang' => true` | Translated columns can be displayed, sorted and filtered |
| `'multishop' => true` | Shop association in the form, list limited to the selected shops |
| a `position` field | New entities go last, rows can be dragged, gaps are closed after deletion |

Override `onChanged()` to clear a cache after entities were added, updated, deleted or reordered. Return `true` from
`requiresShopContext()` to require a single shop to be selected. `Column::withOptions()` accepts any `HelperList` option.

`ObjectModel` validation still applies: declare `validate` and `size` in the entity definition.

With `multishop`, declare a `<table>_shop` table with the primary key and `id_shop` in the blueprint. The association is
registered by the controller. To save such an entity elsewhere, call
`Shop::addTableAssociation('my_banner', ['type' => 'shop'])` first. Positions are shared by all shops.

Not supported: ordering within groups, and `multilang_shop` entities.

### Images

Files are stored as `img/modules/<module>/<id>_<slot>.<format>`. To display one:

```php
$this->foundation()->images()->url($slot, $id);                      // first format
$this->foundation()->images()->url($slot, $id, ImageFormat::Jpeg);   // null when there is no image
```

The type of an upload is detected from its contents. Limits for file size and pixel count are set per slot with `maxBytes`
and `maxPixels`. Animated GIFs lose their animation.

## Architecture

```
src/
├── Admin/       Controllers and the mapping to PrestaShop's helpers
├── Form/        Fields: reading, validating and representing values
├── Install/     Blueprint, reversible operations, installer
├── Media/       Image rules, processing and storage
├── Module/      Base module and composition root
├── Ordering/    Sequence of entities and its persistence
├── Settings/    Schema, typed reader, validating writer
└── Shared/      Languages and database access
```

Each context is split into `Domain` (rules and ports), `Application` (use cases) and `Infrastructure` (adapters).
Domain and Application code does not know PrestaShop exists, so it is tested without a shop. `Module\Foundation` is the
only place where ports are connected to adapters.

All exceptions implement `FoundationException`. `InvalidDefinition` always means a mistake in the module's code.

## Releasing a module

PHP can load only one version of a class. If two modules ship different versions of this package, whichever loads first
wins, and the other one may break. Give your release a private copy with
[PHP-Scoper](https://github.com/humbug/php-scoper), using
[this configuration](examples/demofoundation/scoper.inc.php) with your own prefix and namespace:

```bash
composer install --no-dev
php-scoper add-prefix --output-dir=build/mymodule
composer dump-autoload --working-dir=build/mymodule --classmap-authoritative
cd build && zip -r mymodule.zip mymodule
```

## Development

```bash
composer install
composer test                                          # unit tests
composer cs:fix                                        # coding style
tools/phpstan.sh 9.0.0                                 # static analysis against real PrestaShop sources
tools/install-demo.sh /path/to/shop                    # use a disposable shop with English and Polish
php tests/Integration/e2e.php /path/to/shop http://localhost:8099
```

The scenario turns multistore on and uninstalls the module at the end, so it needs a fresh shop each time. To run it on a
module released with PHP-Scoper:

```bash
tools/build-demo.sh /path/to/php-scoper.phar build
tools/install-demo.sh /path/to/shop build/demofoundation
```

CI runs the end-to-end scenario on PrestaShop 8.0.0, 8.1.1, 8.2.0, 9.0.0 and 9.2.2, and on 8.0.0 and 9.2.2 with a scoped module.

## License

[MIT](LICENSE)
