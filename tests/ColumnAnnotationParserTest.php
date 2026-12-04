<?php
declare(strict_types=1);

/**
 * This file is part of web-fu/simple-repository
 *
 * @copyright Web-Fu <info@web-fu.it>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace WebFu\SimpleRepository\Tests;

use PHPUnit\Framework\TestCase;
use WebFu\SimpleRepository\Column;
use WebFu\SimpleRepository\ColumnAnnotationParser;

/**
 * @coversDefaultClass \WebFu\SimpleRepository\ColumnAnnotationParser
 */
class ColumnAnnotationParserTest extends TestCase
{
    /**
     * @covers ::parse
     *
     * @dataProvider provideDocCommentsWithoutColumn
     */
    public function testReturnsNullWhenThereIsNoColumnAnnotation(string $docComment): void
    {
        $this->assertNull(ColumnAnnotationParser::parse($docComment, 'property'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideDocCommentsWithoutColumn(): iterable
    {
        yield 'empty' => [''];
        yield 'other annotation' => ["/**\n * @var int\n */"];
        yield 'similar tag' => ['/** @columns(name="a") */'];
        yield 'longer tag' => ['/** @column_name(name="a") */'];
    }

    /**
     * @covers ::parse
     * @covers ::build
     */
    public function testBareAnnotationUsesPropertyNameAndDefaults(): void
    {
        $column = ColumnAnnotationParser::parse('/** @column */', 'userId');

        $this->assertInstanceOf(Column::class, $column);
        $this->assertSame('userId', $column->getName());
        $this->assertNull($column->getType());
        $this->assertNull($column->getDefault());
        $this->assertFalse($column->isNullable());
        $this->assertNull($column->getLength());
        $this->assertNull($column->getFormat());
    }

    /**
     * @covers ::parse
     * @covers ::build
     * @covers ::parseParameters
     * @covers ::toBool
     * @covers ::toInt
     */
    public function testParsesAllParameters(): void
    {
        $column = ColumnAnnotationParser::parse(
            '/** @column(name="user_id", type=\'datetime\', default=5, nullable=true, length=150, format="Y-m-d") */',
            'id'
        );

        $this->assertInstanceOf(Column::class, $column);
        $this->assertSame('user_id', $column->getName());
        $this->assertSame('datetime', $column->getType());
        $this->assertSame(5, $column->getDefault());
        $this->assertTrue($column->isNullable());
        $this->assertSame(150, $column->getLength());
        $this->assertSame('Y-m-d', $column->getFormat());
    }

    /**
     * @covers ::parse
     * @covers ::parseParameters
     */
    public function testParsesMultilineDocBlock(): void
    {
        $column = ColumnAnnotationParser::parse(
            "/**\n * Some description with a / slash.\n *\n * @column(name=\"renamed\",\n *     type=\"integer\",\n *     length=10)\n * @var int\n */",
            'id'
        );

        $this->assertInstanceOf(Column::class, $column);
        $this->assertSame('renamed', $column->getName());
        $this->assertSame('integer', $column->getType());
        $this->assertSame(10, $column->getLength());
    }

    /**
     * @covers ::parse
     * @covers ::parseParameters
     */
    public function testQuotedValuesAreNotCoercedForStringParameters(): void
    {
        $column = ColumnAnnotationParser::parse('/** @column(name="true", format="123") */', 'id');

        $this->assertInstanceOf(Column::class, $column);
        $this->assertSame('true', $column->getName());
        $this->assertSame('123', $column->getFormat());
    }

    /**
     * @covers ::parse
     * @covers ::build
     * @covers ::parseParameters
     */
    public function testEmptyStringsFallBackToDefaults(): void
    {
        $column = ColumnAnnotationParser::parse('/** @column(name="", type="", format="", default="") */', 'id');

        $this->assertInstanceOf(Column::class, $column);
        $this->assertSame('id', $column->getName());
        $this->assertNull($column->getType());
        $this->assertNull($column->getFormat());
        $this->assertSame('', $column->getDefault());
    }

    /**
     * @covers ::parse
     * @covers ::build
     * @covers ::parseParameters
     * @covers ::toDefault
     *
     * @dataProvider provideDefaults
     *
     * @param mixed $expected
     */
    public function testDefaultValueCoercion(string $raw, $expected): void
    {
        $column = ColumnAnnotationParser::parse('/** @column(default='.$raw.') */', 'id');

        $this->assertInstanceOf(Column::class, $column);
        $this->assertSame($expected, $column->getDefault());
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function provideDefaults(): iterable
    {
        yield 'true' => ['true', true];
        yield 'FALSE' => ['FALSE', false];
        yield 'quoted false' => ['"false"', false];
        yield 'int' => ['42', 42];
        yield 'quoted int' => ['"0"', 0];
        yield 'float stays a string' => ['1.5', '1.5'];
        yield 'text' => ['"hello world"', 'hello world'];
    }

    /**
     * @covers ::parse
     * @covers ::parseParameters
     * @covers ::toBool
     *
     * @dataProvider provideBooleans
     */
    public function testNullableAcceptsBooleanLikeValues(string $raw, bool $expected): void
    {
        $column = ColumnAnnotationParser::parse('/** @column(nullable='.$raw.') */', 'id');

        $this->assertInstanceOf(Column::class, $column);
        $this->assertSame($expected, $column->isNullable());
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function provideBooleans(): iterable
    {
        yield 'true' => ['true', true];
        yield 'quoted true' => ['"true"', true];
        yield 'yes' => ['"yes"', true];
        yield 'one' => ['1', true];
        yield 'false' => ['false', false];
        yield 'no' => ['"no"', false];
        yield 'zero' => ['0', false];
    }

    /**
     * @covers ::parse
     * @covers ::parseParameters
     */
    public function testKeysAreCaseInsensitiveAndUnknownKeysAreIgnored(): void
    {
        $column = ColumnAnnotationParser::parse('/** @Column(NAME="foo", unknown="bar") */', 'id');

        $this->assertInstanceOf(Column::class, $column);
        $this->assertSame('foo', $column->getName());
    }

    /**
     * @covers ::parse
     * @covers ::toBool
     * @covers ::toInt
     *
     * @dataProvider provideInvalidParameters
     */
    public function testInvalidParametersThrow(string $docComment, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        ColumnAnnotationParser::parse($docComment, 'email');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideInvalidParameters(): iterable
    {
        yield 'invalid nullable' => [
            '/** @column(nullable="maybe") */',
            'Invalid value "maybe" for "nullable" in the @column annotation of property "email"',
        ];
        yield 'invalid length' => [
            '/** @column(length="abc") */',
            'Invalid value "abc" for "length" in the @column annotation of property "email"',
        ];
        yield 'unbalanced parenthesis' => [
            '/** @column(name="a" */',
            'Malformed @column annotation on property "email"',
        ];
    }
}
