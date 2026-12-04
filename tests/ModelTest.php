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
use WebFu\SimpleRepository\Exception\CastingException;
use WebFu\SimpleRepository\Model;
use WebFu\SimpleRepository\Tests\Enums\TestStatusBackedIntEnum;
use WebFu\SimpleRepository\Tests\Enums\TestStatusBackedStringEnum;
use WebFu\SimpleRepository\Tests\Enums\TestStatusEnum;
use WebFu\SimpleRepository\Tests\Enums\TestStatusSwappedEnum;
use WebFu\SimpleRepository\Tests\Fixtures\CastingModel;
use WebFu\SimpleRepository\Tests\Fixtures\FormattedDatesModel;

/**
 * @coversDefaultClass \WebFu\SimpleRepository\Model
 */
class ModelTest extends TestCase
{
    /**
     * @covers ::__construct
     */
    public function testModelWithAnnotations(): void {

        $userClass = new class extends Model {
            /**
             * @column(name="user_id", nullable=false)
             */
            protected int $id;
            /**
             * @column(name="name", nullable=false, length=100)
             */
            protected string $name;
            /**
             * @column(name="email", nullable=false, length=150)
             */
            protected string $email;

            public function getId():int {
                return $this->id;
            }
            public function getName():string {
                return $this->name;
            }
            public function getEmail():string {
                return $this->email;
            }
        };


        $user = new $userClass([
            'user_id' => 1,
            'name'    => 'John Doe',
            'email'   => 'john.doe@none.com'
        ]);

        $this->assertEquals(1, $user->getId());
        $this->assertEquals('John Doe', $user->getName());
        $this->assertEquals('john.doe@none.com', $user->getEmail());
    }

    public function testModelWithAttributes(): void {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $userClass = new class extends Model {
            #[Column(name: "user_id", nullable: false)]
            protected int $id;
            #[Column(name: "name", nullable: false, length: 100)]
            protected string $name;
            #[Column(name: "email", nullable: false, length: 150)]
            protected string $email;

            public function getId():int {
                return $this->id;
            }
            public function getName():string {
                return $this->name;
            }
            public function getEmail():string {
                return $this->email;
            }
        };

        $user = new $userClass([
            'user_id' => 1,
            'name'    => 'John Doe',
            'email'   => 'john.doe@none.com'
        ]);

        $this->assertEquals(1, $user->getId());
        $this->assertEquals('John Doe', $user->getName());
        $this->assertEquals('john.doe@none.com', $user->getEmail());
    }

    public function testJsonSerialize(): void
    {
        $userClass = new class extends Model {
            /**
             * @column(name="user_id", nullable=false)
             */
            protected int $id;
            /**
             * @column(name="name", nullable=false, length=100)
             */
            protected string $name;
            /**
             * @column(name="email", nullable=false, length=150)
             */
            protected string $email;

            public function getId():int {
                return $this->id;
            }
            public function getName():string {
                return $this->name;
            }
            public function getEmail():string {
                return $this->email;
            }
        };


        $user = new $userClass([
            'user_id' => 1,
            'name'    => 'John Doe',
            'email'   => 'john.doe@none.com'
        ]);

        $this->assertEquals([
            'user_id' => 1,
            'name'    => 'John Doe',
            'email'   => 'john.doe@none.com',
        ], $user->jsonSerialize());
    }

    public function testModelDatetimeWithAnnotations(): void
    {
        $eventClass = new class extends Model {
            /**
             * @column(name="created_at", type="datetime", nullable=false)
             */
            protected \DateTime $createdAt;

            public function getCreatedAt(): \DateTime
            {
                return $this->createdAt;
            }
        };

        $event = new $eventClass([
            'created_at' => '2026-06-04 10:11:12',
        ]);

        $this->assertInstanceOf(\DateTime::class, $event->getCreatedAt());
        $this->assertEquals('2026-06-04T10:11:12+00:00', $event->getCreatedAt()->format(DATE_ATOM));
        $this->assertEquals([
            'created_at' => '2026-06-04T10:11:12+00:00'
        ], $event->jsonSerialize());
    }

    public function testModelDatetimeCustomFormatWithAnnotations(): void
    {
        $eventClass = new class extends Model {
            /**
             * @column(name="created_at", type="datetime", nullable=false, format="Y-m-d")
             */
            protected \DateTime $createdAt;

            public function getCreatedAt(): \DateTime
            {
                return $this->createdAt;
            }
        };

        $event = new $eventClass([
            'created_at' => '2026-06-04T10:11:12+00:00',
        ]);

        $this->assertInstanceOf(\DateTime::class, $event->getCreatedAt());
        $this->assertEquals([
            'created_at' => '2026-06-04'
        ], $event->jsonSerialize());
    }

    public function testModelDatetimeWithAttributes(): void
    {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $eventClass = new class extends Model {
            #[Column(name: 'created_at', type: Column::DATETIME, nullable: false)]
            protected \DateTime $createdAt;

            public function getCreatedAt(): \DateTime
            {
                return $this->createdAt;
            }
        };

        $dateTime = new \DateTime('2026-06-04 10:11:12');
        $event    = new $eventClass([
            'created_at' => $dateTime,
        ]);

        $this->assertSame($dateTime, $event->getCreatedAt());
        $this->assertEquals([
            'created_at' => '2026-06-04T10:11:12+00:00'
        ], $event->jsonSerialize());
    }

    public function testModelDatetimeCustomFormatWithAttributes(): void
    {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $eventClass = new class extends Model {
            #[Column(name: 'created_at', type: Column::DATETIME, nullable: false, format: 'Y-m-d')]
            protected \DateTime $createdAt;

            public function getCreatedAt(): \DateTime
            {
                return $this->createdAt;
            }
        };

        $event = new $eventClass([
            'created_at' => '2026-06-04T10:11:12+00:00',
        ]);

        $this->assertInstanceOf(\DateTime::class, $event->getCreatedAt());
        $this->assertEquals([
            'created_at' => '2026-06-04'
        ], $event->jsonSerialize());
    }

    public function testModelDatetimeImmutableWithAnnotations(): void
    {
        $eventClass = new class extends Model {
            /**
             * @column(name="created_at", type="datetime_immutable", nullable=false)
             */
            protected \DateTimeImmutable $createdAt;

            public function getCreatedAt(): \DateTimeImmutable
            {
                return $this->createdAt;
            }
        };

        $event = new $eventClass([
            'created_at' => '2026-06-04T10:11:12+00:00',
        ]);

        $this->assertInstanceOf(\DateTimeImmutable::class, $event->getCreatedAt());
        $this->assertEquals('2026-06-04T10:11:12+00:00', $event->getCreatedAt()->format(DATE_ATOM));
        $this->assertEquals([
            'created_at' => '2026-06-04T10:11:12+00:00'
        ], $event->jsonSerialize());
    }

    public function testModelDatetimeImmutableCustomFormatWithAnnotations(): void
    {
        $eventClass = new class extends Model {
            /**
             * @column(name="created_at", type="datetime_immutable", nullable=false, format="Y-m-d")
             */
            protected \DateTimeImmutable $createdAt;

            public function getCreatedAt(): \DateTimeImmutable
            {
                return $this->createdAt;
            }
        };

        $event = new $eventClass([
            'created_at' => '2026-06-04T10:11:12+00:00',
        ]);

        $this->assertInstanceOf(\DateTimeImmutable::class, $event->getCreatedAt());
        $this->assertEquals([
            'created_at' => '2026-06-04'
        ], $event->jsonSerialize());
    }

    public function testModelDatetimeImmutableWithAttributes(): void
    {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $eventClass = new class extends Model {
            #[Column(name: 'created_at', type: Column::DATETIME_IMMUTABLE, nullable: false)]
            protected \DateTimeImmutable $createdAt;

            public function getCreatedAt(): \DateTimeImmutable
            {
                return $this->createdAt;
            }
        };

        $dateTime = new \DateTimeImmutable('2026-06-04T10:11:12+00:00');
        $event    = new $eventClass([
            'created_at' => $dateTime,
        ]);

        $this->assertSame($dateTime, $event->getCreatedAt());
        $this->assertEquals([
            'created_at' => '2026-06-04T10:11:12+00:00'
        ], $event->jsonSerialize());
    }

    public function testModelDatetimeImmutableCustomFormatWithAttributes(): void
    {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $eventClass = new class extends Model {
            #[Column(name: 'created_at', type: Column::DATETIME_IMMUTABLE, nullable: false, format: 'Y-m-d')]
            protected \DateTimeImmutable $createdAt;

            public function getCreatedAt(): \DateTimeImmutable
            {
                return $this->createdAt;
            }
        };

        $event = new $eventClass([
            'created_at' => '2026-06-04T10:11:12+00:00',
        ]);

        $this->assertInstanceOf(\DateTimeImmutable::class, $event->getCreatedAt());
        $this->assertEquals([
            'created_at' => '2026-06-04'
        ], $event->jsonSerialize());
    }

    public function testJsonTypeCastingWithAnnotations(): void
    {
        $settingsClass = new class extends Model {
            /**
             * @column(name="settings", type="json")
             * @var array<mixed>
             */
            protected array $settings;

            /**
             * @return array<mixed>
             */
            public function getSettings(): array
            {
                return $this->settings;
            }
        };

        $fromDatabase = new $settingsClass([
            'settings' => '{"theme":"dark","notifications":{"email":true}}',
        ]);
        $this->assertSame([
            'theme'         => 'dark',
            'notifications' => ['email' => true],
        ], $fromDatabase->getSettings());

        $fromUser = new $settingsClass([
            'settings' => ['theme' => 'light', 'notifications' => ['email' => false]],
        ]);
        $this->assertSame([
            'theme'         => 'light',
            'notifications' => ['email' => false],
        ], $fromUser->getSettings());
    }

    public function testJsonTypeCastingWithAttributes(): void
    {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $settingsClass = new class extends Model {
            /**
             * @var array<mixed>
             */
            #[Column(name: 'settings', type: Column::JSON)]
            protected array $settings;

            /**
             * @return array<mixed>
             */
            public function getSettings(): array
            {
                return $this->settings;
            }
        };

        $fromDatabase = new $settingsClass([
            'settings' => '["one","two"]',
        ]);
        $this->assertSame(['one', 'two'], $fromDatabase->getSettings());

        $fromUser = new $settingsClass([
            'settings' => ['one', 'two'],
        ]);
        $this->assertSame(['one', 'two'], $fromUser->getSettings());
    }

    public function testJsonTypeCastingRejectsJsonScalarStrings(): void
    {
        $settingsClass = new class extends Model {
            /**
             * @column(name="settings", type="json")
             * @var array<mixed>
             */
            protected array $settings;
        };

        $this->expectException(CastingException::class);
        $this->expectExceptionMessage('Decoded JSON value must be an array.');
        new $settingsClass(['settings' => '"not-an-array"']);
    }

    public function testJsonTypeCastingRejectsInvalidInputTypes(): void
    {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $settingsClass = new class extends Model {
            /**
             * @var array<mixed>
             */
            #[Column(name: 'settings', type: Column::JSON)]
            protected array $settings;
        };

        $this->expectException(CastingException::class);
        $this->expectExceptionMessage('JSON value must be a string or an array.');
        new $settingsClass(['settings' => 123]);
    }

    public function testJsonTypeCastingRejectsArraysThatCannotBeEncoded(): void
    {
        $settingsClass = new class extends Model {
            /**
             * @column(name="settings", type="json")
             * @var array<mixed>
             */
            protected array $settings;
        };

        $this->expectException(CastingException::class);
        $this->expectExceptionMessage('Invalid array for JSON encoding.');
        new $settingsClass(['settings' => ['invalid' => INF]]);
    }

    public function testAutoTypeCastingWithAnnotations(): void
    {
        $userClass = new class extends Model {
            /**
             * @column(name="user_id")
             */
            protected int $id;

            /**
             * @column(name="score")
             */
            protected float $score;

            /**
             * @column(name="enabled")
             */
            protected bool $enabled;

            /**
             * @column(name="created_at")
             */
            protected \DateTimeImmutable $createdAt;

            public function getId(): int
            {
                return $this->id;
            }

            public function getScore(): float
            {
                return $this->score;
            }

            public function isEnabled(): bool
            {
                return $this->enabled;
            }

            public function getCreatedAt(): \DateTimeImmutable
            {
                return $this->createdAt;
            }
        };

        $user = new $userClass([
            'user_id'    => '12',
            'score'      => '98.7',
            'enabled'    => 'true',
            'created_at' => '2026-06-05T08:00:00+00:00',
        ]);

        $this->assertSame(12, $user->getId());
        $this->assertEquals(98.7, $user->getScore());
        $this->assertTrue($user->isEnabled());
        $expectedCreatedAt = new \DateTimeImmutable('2026-06-05T08:00:00+00:00');
        $this->assertEquals($expectedCreatedAt, $user->getCreatedAt());
    }

    public function testAutoTypeCastingWithAttributes(): void
    {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $userClass = new class extends Model {
            #[Column(name: 'user_id')]
            protected int $id;

            #[Column(name: 'score')]
            protected float $score;

            #[Column(name: 'enabled')]
            protected bool $enabled;

            #[Column(name: 'created_at')]
            protected \DateTime $createdAt;

            public function getId(): int
            {
                return $this->id;
            }

            public function getScore(): float
            {
                return $this->score;
            }

            public function isEnabled(): bool
            {
                return $this->enabled;
            }

            public function getCreatedAt(): \DateTime
            {
                return $this->createdAt;
            }
        };

        $user = new $userClass([
            'user_id'    => '7',
            'score'      => 10,
            'enabled'    => '0',
            'created_at' => '2026-06-05T09:30:00+00:00',
        ]);

        $this->assertSame(7, $user->getId());
        $this->assertSame(10.0, $user->getScore());
        $this->assertFalse($user->isEnabled());
        $expectedCreatedAt = new \DateTime('2026-06-05T09:30:00+00:00');
        $this->assertEquals($expectedCreatedAt, $user->getCreatedAt());
    }

    public function testEnumAutoTypeCastingWithAttributes(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Enums are supported since PHP 8.1');
        }

        $userClass = new class extends Model {
            #[Column(name: 'status')]
            protected TestStatusEnum $status;

            public function getStatus(): TestStatusEnum
            {
                return $this->status;
            }
        };

        $user = new $userClass([
            'status' => 'RUNNING',
        ]);

        $this->assertSame(TestStatusEnum::RUNNING, $user->getStatus());
        $this->assertSame([
            'status' => 'RUNNING',
        ], $user->jsonSerialize());
    }

    public function testEnumTypeCastingWithAnnotations(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Enums are supported since PHP 8.1');
        }

        $userClass = new class extends Model {
            /**
             * @column(name="status", type="enum")
             */
            protected TestStatusEnum $status;

            public function getStatus(): TestStatusEnum
            {
                return $this->status;
            }
        };

        $userFromString = new $userClass([
            'status' => 'RUNNING',
        ]);

        $this->assertSame(TestStatusEnum::RUNNING, $userFromString->getStatus());
        $this->assertSame([
            'status' => 'RUNNING',
        ], $userFromString->jsonSerialize());
    }

    public function testBackedEnumAutoTypeCastingWithAttributes(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Enums are supported since PHP 8.1');
        }

        $userClass = new class extends Model {
            #[Column(name: 'string_status')]
            protected TestStatusBackedStringEnum $stringEnum;

            #[Column(name: 'int_status')]
            protected TestStatusBackedIntEnum $intEnum;

            public function getStringEnum(): TestStatusBackedStringEnum
            {
                return $this->stringEnum;
            }

            public function getIntEnum(): TestStatusBackedIntEnum
            {
                return $this->intEnum;
            }
        };

        $user = new $userClass([
            'string_status' => 'running',
            'int_status'    => 1,
        ]);

        $this->assertSame(TestStatusBackedStringEnum::RUNNING, $user->getStringEnum());
        $this->assertSame(TestStatusBackedIntEnum::ACTIVE, $user->getIntEnum());
        $this->assertSame([
            'string_status' => 'running',
            'int_status'    => 1,
        ], $user->jsonSerialize());
    }

    public function testBackedEnumTypeCastingWithAnnotations(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Enums are supported since PHP 8.1');
        }

        $userClass = new class extends Model {
            /**
             * @column(name="status", type="enum")
             */
            protected TestStatusBackedStringEnum $status;

            public function getStatus(): TestStatusBackedStringEnum
            {
                return $this->status;
            }
        };

        $user = new $userClass([
            'status' => 'running',
        ]);

        $this->assertSame(TestStatusBackedStringEnum::RUNNING, $user->getStatus());
        $this->assertSame([
            'status' => 'running',
        ], $user->jsonSerialize());
    }

    public function testJsonSerializeSkipsColumnsThatAreNotInitialized(): void
    {
        $userClass = new class extends Model {
            /**
             * @column(name="user_id")
             */
            protected int $id;
            /**
             * @column(name="name")
             */
            protected string $name;
        };

        $user = new $userClass(['user_id' => 1]);

        $this->assertSame(['user_id' => 1], $user->jsonSerialize());
        $this->assertSame([], (new $userClass())->jsonSerialize());
    }

    public function testAutoDetectedDateTimesAreFormattedOnSerialization(): void
    {
        $eventClass = new class extends Model {
            /**
             * @column(name="created_at")
             */
            protected \DateTimeImmutable $createdAt;
            /**
             * @column(name="updated_at", format="Y-m-d")
             */
            protected \DateTime $updatedAt;
        };

        $event = new $eventClass([
            'created_at' => '2026-06-04T10:11:12+00:00',
            'updated_at' => '2026-06-05T10:11:12+00:00',
        ]);

        $this->assertSame([
            'created_at' => '2026-06-04T10:11:12+00:00',
            'updated_at' => '2026-06-05',
        ], $event->jsonSerialize());
        $this->assertSame(
            '{"created_at":"2026-06-04T10:11:12+00:00","updated_at":"2026-06-05"}',
            json_encode($event)
        );
    }

    public function testAnnotationCanSpanMultipleLines(): void
    {
        $userClass = new class extends Model {
            /**
             * The user identifier, as stored in the database / legacy table.
             *
             * @column(name="user_id",
             *     type="integer")
             */
            protected int $id;

            public function getId(): int
            {
                return $this->id;
            }
        };

        $user = new $userClass(['user_id' => 7, 'id' => 99]);

        $this->assertSame(7, $user->getId());
    }

    public function testAnnotationWithEmptyQuotedValuesFallsBackToDefaults(): void
    {
        $userClass = new class extends Model {
            /**
             * @column(name="", format="")
             */
            protected int $id;

            public function getId(): int
            {
                return $this->id;
            }
        };

        $user = new $userClass(['id' => '3']);

        $this->assertSame(3, $user->getId());
        $this->assertSame(['id' => 3], $user->jsonSerialize());
    }

    public function testInvalidAnnotationThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid value "yes please" for "length"');

        new class extends Model {
            /**
             * @column(name="id", length="yes please")
             */
            protected int $id;
        };
    }

    /**
     * @dataProvider provideIntegerValues
     *
     * @param mixed $input
     */
    public function testIntegerCastingAcceptsIntegralValues(string $column, $input, int $expected): void
    {
        $model = new CastingModel([$column => $input]);

        $this->assertSame($expected, $model->jsonSerialize()[$column]);
    }

    /**
     * @return iterable<string, array{string, mixed, int}>
     */
    public static function provideIntegerValues(): iterable
    {
        foreach (['explicit_int', 'auto_int'] as $column) {
            yield $column.': int' => [$column, 5, 5];
            yield $column.': numeric string' => [$column, '5', 5];
            yield $column.': negative string' => [$column, '-12', -12];
            yield $column.': padded string' => [$column, '007', 7];
            yield $column.': integral decimal string' => [$column, '5.00', 5];
            yield $column.': integral float' => [$column, 5.0, 5];
            yield $column.': exponent string' => [$column, '1e3', 1000];
        }
    }

    /**
     * @dataProvider provideInvalidIntegerValues
     *
     * @param mixed $input
     */
    public function testIntegerCastingRejectsLossyOrInvalidValues(string $column, $input): void
    {
        $this->expectException(CastingException::class);

        new CastingModel([$column => $input]);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function provideInvalidIntegerValues(): iterable
    {
        foreach (['explicit_int', 'auto_int'] as $column) {
            yield $column.': fractional string' => [$column, '1.9'];
            yield $column.': fractional float' => [$column, 1.9];
            yield $column.': text' => [$column, 'abc'];
            yield $column.': overflow' => [$column, '99999999999999999999'];
            yield $column.': array' => [$column, [1]];
            yield $column.': bool' => [$column, true];
        }
    }

    /**
     * @dataProvider provideFloatColumns
     */
    public function testFloatCastingAcceptsNumericStrings(string $column): void
    {
        $this->assertSame(98.7, (new CastingModel([$column => '98.7']))->jsonSerialize()[$column]);
        $this->assertSame(10.0, (new CastingModel([$column => 10]))->jsonSerialize()[$column]);
        $this->assertSame(0.5, (new CastingModel([$column => 0.5]))->jsonSerialize()[$column]);

        $this->expectException(CastingException::class);
        new CastingModel([$column => 'abc']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideFloatColumns(): iterable
    {
        yield 'explicit' => ['explicit_float'];
        yield 'auto' => ['auto_float'];
    }

    /**
     * @dataProvider provideBooleanValues
     *
     * @param mixed $input
     */
    public function testBooleanCastingAcceptsBooleanLikeValues(string $column, $input, bool $expected): void
    {
        $this->assertSame($expected, (new CastingModel([$column => $input]))->jsonSerialize()[$column]);
    }

    /**
     * @return iterable<string, array{string, mixed, bool}>
     */
    public static function provideBooleanValues(): iterable
    {
        foreach (['explicit_bool', 'auto_bool'] as $column) {
            yield $column.': true' => [$column, true, true];
            yield $column.': int one' => [$column, 1, true];
            yield $column.': int zero' => [$column, 0, false];
            yield $column.': string one' => [$column, '1', true];
            yield $column.': string zero' => [$column, '0', false];
            yield $column.': string true' => [$column, 'true', true];
            yield $column.': string false' => [$column, 'false', false];
        }
    }

    /**
     * @dataProvider provideBooleanColumns
     */
    public function testBooleanCastingRejectsUnknownValues(string $column): void
    {
        $this->expectException(CastingException::class);

        new CastingModel([$column => 'maybe']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideBooleanColumns(): iterable
    {
        yield 'explicit' => ['explicit_bool'];
        yield 'auto' => ['auto_bool'];
    }

    /**
     * @dataProvider provideDateColumns
     */
    public function testInvalidDatesThrowCastingException(string $column): void
    {
        $this->expectException(CastingException::class);
        $this->expectExceptionMessage('Invalid date');

        new CastingModel([$column => 'garbage']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideDateColumns(): iterable
    {
        yield 'datetime' => ['explicit_datetime'];
        yield 'datetime immutable' => ['explicit_datetime_immutable'];
        yield 'auto datetime' => ['auto_datetime'];
        yield 'auto datetime immutable' => ['auto_datetime_immutable'];
    }

    public function testBackedIntEnumAcceptsNumericStringsFromTheDatabase(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Enums are supported since PHP 8.1');
        }

        $userClass = new class extends Model {
            /**
             * @column(name="status")
             */
            protected TestStatusBackedIntEnum $status;

            public function getStatus(): TestStatusBackedIntEnum
            {
                return $this->status;
            }
        };

        $this->assertSame(TestStatusBackedIntEnum::ACTIVE, (new $userClass(['status' => '1']))->getStatus());
        $this->assertSame(TestStatusBackedIntEnum::ACTIVE, (new $userClass(['status' => 1]))->getStatus());
        $this->assertSame(TestStatusBackedIntEnum::INACTIVE, (new $userClass(['status' => '0']))->getStatus());
        $this->assertSame(TestStatusBackedIntEnum::INACTIVE, (new $userClass(['status' => 'INACTIVE']))->getStatus());
    }

    public function testBackedStringEnumAcceptsIntegersAndCaseNames(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Enums are supported since PHP 8.1');
        }

        $userClass = new class extends Model {
            /**
             * @column(name="status")
             */
            protected TestStatusBackedStringEnum $status;

            public function getStatus(): TestStatusBackedStringEnum
            {
                return $this->status;
            }
        };

        $this->assertSame(TestStatusBackedStringEnum::RUNNING, (new $userClass(['status' => 'running']))->getStatus());
        $this->assertSame(TestStatusBackedStringEnum::RUNNING, (new $userClass(['status' => 'RUNNING']))->getStatus());
        $this->assertSame(
            TestStatusBackedStringEnum::RUNNING,
            (new $userClass(['status' => TestStatusBackedStringEnum::RUNNING]))->getStatus()
        );
    }

    public function testBackedEnumValueTakesPrecedenceOverCaseName(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Enums are supported since PHP 8.1');
        }

        $userClass = new class extends Model {
            /**
             * @column(name="status")
             */
            protected TestStatusSwappedEnum $status;

            public function getStatus(): TestStatusSwappedEnum
            {
                return $this->status;
            }
        };

        // 'A' is the backed value of the case named "B"
        $this->assertSame(TestStatusSwappedEnum::B, (new $userClass(['status' => 'A']))->getStatus());
        $this->assertSame(TestStatusSwappedEnum::A, (new $userClass(['status' => 'B']))->getStatus());
    }

    /**
     * @dataProvider provideInvalidEnumValues
     *
     * @param mixed $input
     */
    public function testInvalidEnumValuesThrowCastingException(string $column, $input, string $expectedMessage): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Enums are supported since PHP 8.1');
        }

        $model = new class extends Model {
            /**
             * @column(name="int_status")
             */
            protected TestStatusBackedIntEnum $intStatus;
            /**
             * @column(name="string_status")
             */
            protected TestStatusBackedStringEnum $stringStatus;
            /**
             * @column(name="unit_status")
             */
            protected TestStatusEnum $unitStatus;
        };

        $this->expectException(CastingException::class);
        $this->expectExceptionMessage($expectedMessage);

        new $model([$column => $input]);
    }

    /**
     * @return iterable<string, array{string, mixed, string}>
     */
    public static function provideInvalidEnumValues(): iterable
    {
        yield 'unknown int backed value' => ['int_status', 5, 'Invalid backed value for enum'];
        yield 'text for int backed enum' => ['int_status', 'abc', 'Invalid backed value for enum'];
        yield 'unknown string backed value' => ['string_status', 'stopped', 'Invalid backed value for enum'];
        yield 'array for backed enum' => ['string_status', ['running'], 'expects a string or int backed value'];
        yield 'unknown unit case' => ['unit_status', 'STOPPED', 'expects a valid case name string'];
        yield 'out of range unit index' => ['unit_status', 3, 'expects a valid case name string'];
    }

    public function testDatesAreParsedUsingTheColumnFormat(): void
    {
        $model = new FormattedDatesModel([
            'explicit'       => '04/06/2026',
            'immutable'      => '04/06/2026',
            'auto'           => '04/06/2026 13:45',
            'auto_immutable' => '04/06/2026',
            'fallback'       => '2026-06-04T10:11:12+00:00',
        ]);

        // day first (not the US month first reading), and time reset to midnight when the format has none
        $this->assertSame('2026-06-04 00:00:00', $model->getExplicit()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-06-04 00:00:00', $model->getImmutable()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-06-04 13:45:00', $model->getAuto()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-06-04 00:00:00', $model->getAutoImmutable()->format('Y-m-d H:i:s'));
        // values not matching the format are still parsed as before
        $this->assertSame('2026-06-04 10:11:12', $model->getFallback()->format('Y-m-d H:i:s'));

        $this->assertSame([
            'explicit'       => '04/06/2026',
            'immutable'      => '04/06/2026',
            'auto'           => '04/06/2026 13:45',
            'auto_immutable' => '04/06/2026',
            'fallback'       => '2026-06-04',
        ], $model->jsonSerialize());
    }

    public function testInvalidDateWithFormatThrowsCastingException(): void
    {
        $this->expectException(CastingException::class);
        $this->expectExceptionMessage('Invalid date "31/02/xx"');

        new FormattedDatesModel(['explicit' => '31/02/xx']);
    }

    public function testDefaultIsAppliedWhenTheColumnIsMissing(): void
    {
        $modelClass = new class extends Model {
            /**
             * @column(name="role", default="guest")
             */
            protected string $role;
            /**
             * @column(name="attempts", default=3)
             */
            protected int $attempts;
            /**
             * @column(name="score", default="1.5")
             */
            protected float $score;
            /**
             * @column(name="active", default=true)
             */
            protected bool $active;
            /**
             * @column(name="no_default")
             */
            protected string $noDefault;
        };

        $this->assertSame([
            'role'     => 'guest',
            'attempts' => 3,
            'score'    => 1.5,
            'active'   => true,
        ], (new $modelClass([]))->jsonSerialize());

        $this->assertSame([
            'role'       => 'admin',
            'attempts'   => 3,
            'score'      => 1.5,
            'active'     => true,
            'no_default' => 'x',
        ], (new $modelClass(['role' => 'admin', 'no_default' => 'x']))->jsonSerialize());
    }

    public function testDefaultIsNotAppliedWhenTheColumnIsPresentEvenIfNull(): void
    {
        $modelClass = new class extends Model {
            /**
             * @column(name="nick", default="anon")
             */
            protected ?string $nick;
        };

        $this->assertSame(['nick' => null], (new $modelClass(['nick' => null]))->jsonSerialize());
        $this->assertSame(['nick' => 'anon'], (new $modelClass([]))->jsonSerialize());
    }

    public function testPropertyInitializerTakesPrecedenceOverDefault(): void
    {
        $modelClass = new class extends Model {
            /**
             * @column(name="role", default="guest")
             */
            protected string $role = 'php';
        };

        $this->assertSame(['role' => 'php'], (new $modelClass([]))->jsonSerialize());
    }

    public function testDefaultIsCastLikeAnyOtherValue(): void
    {
        $modelClass = new class extends Model {
            /**
             * @column(name="amount", type="integer", default="7")
             */
            protected int $amount;
        };

        $this->assertSame(['amount' => 7], (new $modelClass([]))->jsonSerialize());

        $this->expectException(CastingException::class);
        new class extends Model {
            /**
             * @column(name="amount", default="abc")
             */
            protected int $amount;
        };
    }

    public function testDefaultWithAttributes(): void
    {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $modelClass = new class extends Model {
            /**
             * @var array<mixed>
             */
            #[Column(name: 'tags', type: Column::JSON, default: [])]
            protected array $tags;

            #[Column(name: 'role', default: 'guest')]
            protected string $role;
        };

        $this->assertSame(['tags' => [], 'role' => 'guest'], (new $modelClass([]))->jsonSerialize());
    }

    public function testNullForNonNullablePropertyThrowsCastingException(): void
    {
        $modelClass = new class extends Model {
            /**
             * @column(name="user_id", nullable=true)
             */
            protected int $id = 1;
        };

        $this->expectException(CastingException::class);
        $this->expectExceptionMessage('Column "user_id" cannot be null: property "id" is not nullable.');

        new $modelClass(['user_id' => null]);
    }

    public function testNullIsAcceptedByNullableAndUntypedProperties(): void
    {
        $modelClass = new class extends Model {
            /**
             * @column(name="age")
             */
            protected ?int $age = 5;
            /**
             * @column(name="note")
             * @var mixed
             */
            protected $note = 'x';
        };

        $this->assertSame(['age' => null, 'note' => null], (new $modelClass(['age' => null, 'note' => null]))->jsonSerialize());
    }

    public function testInstancesOfTheSameClassDoNotShareState(): void
    {
        $first  = new CastingModel(['explicit_int' => 1, 'auto_int' => 10]);
        $second = new CastingModel(['explicit_int' => 2]);

        $this->assertSame(['explicit_int' => 1, 'auto_int' => 10], $first->jsonSerialize());
        $this->assertSame(['explicit_int' => 2], $second->jsonSerialize());
        $this->assertEquals($first, new CastingModel(['explicit_int' => 1, 'auto_int' => 10]));
        $this->assertNotEquals($first, $second);
    }

    public function testColumnMetadataIsNotStoredOnTheInstance(): void
    {
        $model = new CastingModel(['explicit_int' => 1, 'auto_int' => 2]);

        // only the (initialized) properties, no hidden state
        $this->assertSame(["\0*\0explicitInt", "\0*\0autoInt"], array_keys((array) $model));
    }

    public function testSubclassesHydrateTheirOwnAndInheritedColumns(): void
    {
        $modelClass = new class extends CastingModel {
            /**
             * @column(name="extra")
             */
            protected string $extra;
        };

        $this->assertSame(
            ['extra' => 'x', 'explicit_int' => 5],
            (new $modelClass(['explicit_int' => '5', 'extra' => 'x', 'ignored' => 1]))->jsonSerialize()
        );
        $this->assertSame(['explicit_int' => 5], (new CastingModel(['explicit_int' => '5', 'extra' => 'x']))->jsonSerialize());
    }
}
