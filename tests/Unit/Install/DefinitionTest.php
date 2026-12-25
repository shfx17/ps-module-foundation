<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Unit\Install;

use PHPUnit\Framework\TestCase;
use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\CoreTab;
use Shfx17\PsModule\Foundation\Install\Domain\ModuleBlueprint;
use Shfx17\PsModule\Foundation\Install\Domain\TabDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\TableDefinition;

final class DefinitionTest extends TestCase
{
    public function testTabLabelFallsBackToEnglishThenToAnyLabel(): void
    {
        $tab = new TabDefinition('AdminDemo', ['EN' => 'Items', 'pl' => 'Elementy'], CoreTab::Improve);

        self::assertSame('Elementy', $tab->labelFor('pl'));
        self::assertSame('Items', $tab->labelFor('de'));
        self::assertSame('IMPROVE', $tab->parentClassName);
        self::assertSame('Elementy', (new TabDefinition('AdminDemo', ['pl' => 'Elementy']))->labelFor('de'));
    }

    public function testTabNameMustNotContainTheControllerSuffix(): void
    {
        $this->expectException(InvalidDefinition::class);

        new TabDefinition('AdminDemoController', 'Demo');
    }

    public function testTableNameIsValidated(): void
    {
        $this->expectException(InvalidDefinition::class);

        new TableDefinition('demo`; DROP', ['`id` INT']);
    }

    public function testDuplicatesAreRejected(): void
    {
        $this->expectException(InvalidDefinition::class);

        new ModuleBlueprint(hooks: ['displayHome', 'DisplayHome']);
    }
}
