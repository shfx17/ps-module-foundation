<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Unit\Install;

use PHPUnit\Framework\TestCase;
use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;
use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Install\Application\Operation\CreateTab;
use Shfx17\PsModule\Foundation\Install\Application\Operation\CreateTable;
use Shfx17\PsModule\Foundation\Install\Application\Operation\SeedSetting;
use Shfx17\PsModule\Foundation\Install\Domain\TabDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\TableDefinition;
use Shfx17\PsModule\Foundation\Settings\Domain\Scope;
use Shfx17\PsModule\Foundation\Tests\Support\InMemoryLanguages;
use Shfx17\PsModule\Foundation\Tests\Support\InMemorySettingsStore;
use Shfx17\PsModule\Foundation\Tests\Support\InMemoryTableRepository;
use Shfx17\PsModule\Foundation\Tests\Support\InMemoryTabRepository;

final class OperationTest extends TestCase
{
    public function testExistingTableIsLeftAlone(): void
    {
        $tables = new InMemoryTableRepository(['demo']);

        self::assertFalse((new CreateTable($tables, new TableDefinition('demo', ['`id` INT'])))->execute());
        self::assertTrue((new CreateTable($tables, new TableDefinition('other', ['`id` INT'])))->execute());
        self::assertSame(['demo', 'other'], $tables->names);
    }

    public function testTabOfAnotherOwnerIsNeverTouched(): void
    {
        $tabs = new InMemoryTabRepository(['AdminDemo' => 'othermodule']);
        $operation = new CreateTab($tabs, new TabDefinition('AdminDemo', 'Demo'), 'demo');

        $operation->undo();
        self::assertSame(['AdminDemo' => 'othermodule'], $tabs->owners);

        $this->expectException(PersistenceFailed::class);
        $operation->execute();
    }

    public function testOwnTabIsCreatedOnceAndRemoved(): void
    {
        $tabs = new InMemoryTabRepository();
        $operation = new CreateTab($tabs, new TabDefinition('AdminDemo', 'Demo'), 'demo');

        self::assertTrue($operation->execute());
        self::assertFalse($operation->execute());

        $operation->undo();
        self::assertSame([], $tabs->owners);
    }

    public function testDefaultsAreSeededGloballyForEveryLanguage(): void
    {
        $store = new InMemorySettingsStore();
        $field = Field::text('title', 'Title')->translatable()->withDefault('Hello');

        self::assertTrue((new SeedSetting($store, new InMemoryLanguages(), 'DEMO_TITLE', $field))->execute());
        self::assertSame(['DEMO_TITLE' => [1 => 'Hello', 2 => 'Hello']], $store->values);
        self::assertSame(Scope::Global, $store->lastScope);
    }

    public function testExistingSettingIsNotOverwritten(): void
    {
        $store = new InMemorySettingsStore();
        $store->values['DEMO_LIMIT'] = '5';
        $field = Field::integer('limit', 'Limit')->withDefault(10);

        self::assertFalse((new SeedSetting($store, new InMemoryLanguages(), 'DEMO_LIMIT', $field))->execute());
        self::assertSame('5', $store->values['DEMO_LIMIT']);
    }
}
