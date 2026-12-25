<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Unit\Form;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;
use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Form\ViolationKind;

final class FieldTest extends TestCase
{
    /**
     * @return iterable<string, array{Field, mixed, mixed}>
     */
    public static function inputs(): iterable
    {
        yield 'text is trimmed' => [Field::text('f', 'F'), '  a ', 'a'];
        yield 'null bytes are removed' => [Field::text('f', 'F'), "a\0b", 'ab'];
        yield 'an array is not text' => [Field::text('f', 'F'), ['a'], ''];
        yield 'password keeps spaces' => [Field::password('f', 'F'), ' a ', ' a '];
        yield 'line breaks are normalised' => [Field::textarea('f', 'F'), "a\r\nb\rc", "a\nb\nc"];
        yield 'missing toggle is off' => [Field::toggle('f', 'F'), null, false];
        yield 'toggle on' => [Field::toggle('f', 'F'), '1', true];
        yield 'toggle off' => [Field::toggle('f', 'F'), '0', false];
        yield 'integer' => [Field::integer('f', 'F'), ' 12 ', 12];
        yield 'zero is not blank' => [Field::integer('f', 'F'), '0', 0];
        yield 'blank integer' => [Field::integer('f', 'F'), '', null];
        yield 'malformed integer stays visible' => [Field::integer('f', 'F'), '12a', '12a'];
        yield 'decimal comma' => [Field::decimal('f', 'F'), '1,5', 1.5];
        yield 'multi select' => [Field::multiSelect('f', 'F', ['a' => 'A', 'b' => 'B']), ['a', 'b', 'a'], ['a', 'b']];
        yield 'missing multi select' => [Field::multiSelect('f', 'F', ['a' => 'A']), null, []];
        yield 'categories may be nested' => [Field::categories('f', 'F'), [['2', '3'], ['4']], [2, 3, 4]];
        yield 'single category' => [Field::categories('f', 'F'), '5', [5]];
    }

    #[DataProvider('inputs')]
    public function testReadsInput(Field $field, mixed $raw, mixed $expected): void
    {
        self::assertSame($expected, $field->fromInput($raw));
    }

    /**
     * @return iterable<string, array{Field, mixed}>
     */
    public static function storedValues(): iterable
    {
        yield 'text' => [Field::text('f', 'F'), 'Tom & Jerry'];
        yield 'textarea with markup' => [Field::textarea('f', 'F'), "a < b && c > d\n\"&amp;\" <b>'x'</b>"];
        yield 'rich text' => [Field::richText('f', 'F'), '<p>Hi &amp; bye</p>'];
        yield 'on' => [Field::toggle('f', 'F'), true];
        yield 'off' => [Field::toggle('f', 'F'), false];
        yield 'integer' => [Field::integer('f', 'F'), -7];
        yield 'no integer' => [Field::integer('f', 'F'), null];
        yield 'decimal' => [Field::decimal('f', 'F'), 0.1];
        yield 'multi select' => [Field::multiSelect('f', 'F', ['a' => 'A', 'b' => 'B']), ['a', 'b']];
        yield 'empty list' => [Field::categories('f', 'F'), []];
        yield 'categories' => [Field::categories('f', 'F'), [2, 3]];
    }

    #[DataProvider('storedValues')]
    public function testStorageRoundTripIsLossless(Field $field, mixed $value): void
    {
        self::assertNull($field->violationOf($value));
        self::assertSame($value, $field->fromStorage($field->toStorage($value)));
    }

    /**
     * @return iterable<string, array{Field, mixed}>
     */
    public static function invalidValues(): iterable
    {
        yield 'malformed integer' => [Field::integer('f', 'F'), '12a'];
        yield 'malformed decimal' => [Field::decimal('f', 'F'), 'x'];
        yield 'unknown choice' => [Field::select('f', 'F', ['a' => 'A']), 'b'];
        yield 'unknown choice in a list' => [Field::multiSelect('f', 'F', ['a' => 'A']), ['a', 'b']];
        yield 'colour name' => [Field::color('f', 'F'), 'red'];
        yield 'markup PrestaShop would strip from text' => [Field::text('f', 'F'), 'a<b>c'];
        yield 'markup PrestaShop would strip from a password' => [Field::password('f', 'F'), 'pa<ss'];
        yield 'category zero' => [Field::categories('f', 'F'), [0]];
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(Field $field, mixed $value): void
    {
        self::assertSame(ViolationKind::Invalid, $field->violationOf($value)?->kind);
    }

    public function testRequiredFieldRejectsBlankValues(): void
    {
        self::assertSame(ViolationKind::Required, Field::text('f', 'F')->required()->violationOf('')?->kind);
        self::assertSame(ViolationKind::Required, Field::categories('f', 'F')->required()->violationOf([])?->kind);
        self::assertNull(Field::integer('f', 'F')->required()->violationOf(0));
        self::assertNull(Field::toggle('f', 'F')->required()->violationOf(false));
        self::assertNull(Field::text('f', 'F')->violationOf(''));
    }

    public function testCustomRuleSeesTheTypedValue(): void
    {
        $field = Field::integer('f', 'F')->withRule(static fn(mixed $value): ?string => $value > 10 ? 'Too many.' : null);

        self::assertNull($field->violationOf(10));
        self::assertSame('Too many.', $field->violationOf(11)?->message);
    }

    public function testModifiersReturnCopies(): void
    {
        $field = Field::text('f', 'F');
        $changed = $field->required()->translatable()->onTab('T')->withHint('H')->withDefault('D');

        self::assertFalse($field->required);
        self::assertSame(
            [true, true, 'T', 'H', 'D'],
            [$changed->required, $changed->translatable, $changed->tab, $changed->hint, $changed->default],
        );
    }

    public function testSelectDefaultsToTheFirstChoice(): void
    {
        self::assertSame('10', Field::select('f', 'F', [10 => 'Ten', 20 => 'Twenty'])->default);
    }

    /**
     * @return iterable<string, array{\Closure(): Field}>
     */
    public static function invalidDefinitions(): iterable
    {
        yield 'name' => [static fn(): Field => Field::text('not valid', 'F')];
        yield 'translatable toggle' => [static fn(): Field => Field::toggle('f', 'F')->translatable()];
        yield 'default of a wrong type' => [static fn(): Field => Field::integer('f', 'F')->withDefault('12')];
        yield 'default outside of choices' => [static fn(): Field => Field::select('f', 'F', ['a' => 'A'])->withDefault('b')];
        yield 'comma in a multi select value' => [static fn(): Field => Field::multiSelect('f', 'F', ['a,b' => 'A'])];
    }

    /**
     * @param \Closure(): Field $define
     */
    #[DataProvider('invalidDefinitions')]
    public function testRejectsInvalidDefinitions(\Closure $define): void
    {
        $this->expectException(InvalidDefinition::class);

        $define();
    }
}
