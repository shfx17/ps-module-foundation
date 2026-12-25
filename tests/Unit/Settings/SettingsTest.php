<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;
use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;
use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Form\ViolationKind;
use Shfx17\PsModule\Foundation\Media\Domain\ImageSlot;
use Shfx17\PsModule\Foundation\Settings\Application\Settings;
use Shfx17\PsModule\Foundation\Settings\Application\SettingsWriter;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsSchema;
use Shfx17\PsModule\Foundation\Tests\Support\InMemoryLanguages;
use Shfx17\PsModule\Foundation\Tests\Support\InMemorySettingsStore;

final class SettingsTest extends TestCase
{
    private InMemorySettingsStore $store;
    private Settings $settings;
    private SettingsWriter $writer;

    protected function setUp(): void
    {
        $schema = new SettingsSchema(
            'DEMO',
            Field::text('title', 'Title')->translatable()->required()->withDefault('Hello'),
            Field::integer('limit', 'Limit')->withDefault(10),
            Field::toggle('enabled', 'Enabled')->withDefault(true),
            Field::password('api_key', 'API key'),
            Field::textarea('note', 'Note'),
            Field::multiSelect('days', 'Days', ['mon' => 'Monday', 'tue' => 'Tuesday']),
        );
        $languages = new InMemoryLanguages();
        $this->store = new InMemorySettingsStore();
        $this->settings = new Settings($schema, $this->store, $languages);
        $this->writer = new SettingsWriter($schema, $this->store, $languages);
    }

    public function testDefaultsAreUsedUntilSomethingIsStored(): void
    {
        self::assertSame('Hello', $this->settings->string('title'));
        self::assertSame(10, $this->settings->int('limit'));
        self::assertTrue($this->settings->bool('enabled'));
        self::assertSame([], $this->settings->list('days'));
    }

    public function testSavedValuesAreReadBackTyped(): void
    {
        $violations = $this->writer->save([
            'DEMO_TITLE_1' => 'Hi',
            'DEMO_TITLE_2' => 'Cześć',
            'DEMO_LIMIT' => '0',
            'DEMO_ENABLED' => '0',
            'DEMO_API_KEY' => 'secret',
            'DEMO_NOTE' => "a < b\r\nc",
            'DEMO_DAYS' => ['tue'],
        ]);

        self::assertSame([], $violations);
        self::assertSame('Hi', $this->settings->string('title'));
        self::assertSame('Cześć', $this->settings->string('title', 2));
        self::assertSame(0, $this->settings->int('limit'));
        self::assertFalse($this->settings->bool('enabled'));
        self::assertSame("a < b\nc", $this->settings->string('note'));
        self::assertSame(['tue'], $this->settings->list('days'));
        self::assertSame(['DEMO_NOTE'], $this->store->htmlKeys);
    }

    public function testNothingIsStoredWhenAnyFieldIsInvalid(): void
    {
        $violations = $this->writer->save([
            'DEMO_TITLE_1' => 'Hi',
            'DEMO_TITLE_2' => '',
            'DEMO_LIMIT' => 'many',
            'DEMO_API_KEY' => 'secret',
        ]);

        self::assertSame(
            [['Title', ViolationKind::Required], ['Limit', ViolationKind::Invalid]],
            array_map(static fn($violation): array => [$violation->fieldLabel, $violation->kind], $violations),
        );
        self::assertSame([], $this->store->values);
    }

    public function testBlankPasswordKeepsTheStoredOne(): void
    {
        $this->store->values['DEMO_API_KEY'] = 'secret';

        $this->writer->save(['DEMO_TITLE_1' => 'Hi', 'DEMO_TITLE_2' => 'Hi', 'DEMO_API_KEY' => '']);

        self::assertSame('secret', $this->settings->string('api_key'));
    }

    public function testReadingWithTheWrongTypeIsReported(): void
    {
        $this->expectException(InvalidDefinition::class);

        $this->settings->bool('title');
    }

    public function testUnknownSettingIsReported(): void
    {
        $this->expectException(InvalidDefinition::class);

        $this->settings->get('missing');
    }

    public function testNamesDifferingOnlyInCaseCollide(): void
    {
        $this->expectException(InvalidDefinition::class);

        new SettingsSchema('DEMO', Field::text('a', 'A'), Field::text('A', 'A'));
    }

    public function testImagesAreNotSettings(): void
    {
        $this->expectException(InvalidDefinition::class);

        new SettingsSchema('DEMO', Field::image(new ImageSlot('cover'), 'Cover'));
    }
}
