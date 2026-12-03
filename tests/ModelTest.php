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

        $userFromInt = new $userClass([
            'status' => 0,
        ]);

        $this->assertSame(TestStatusEnum::RUNNING, $userFromInt->getStatus());
        $this->assertSame([
            'status' => 'RUNNING',
        ], $userFromInt->jsonSerialize());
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
            'string_status' => 'RUNNING',
            'int_status'   => 1,
        ]);

        $this->assertSame(TestStatusBackedStringEnum::RUNNING, $user->getStringEnum());
        $this->assertSame([
            'string_status' => 'RUNNING',
        ], $user->jsonSerialize());

        $this->assertSame(TestStatusBackedIntEnum::ACTIVE, $user->getIntEnum());
        $this->assertSame([
            'int_status' => 1,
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
            'status' => 'RUNNING',
        ]);

        $this->assertSame(TestStatusBackedStringEnum::RUNNING, $user->getStatus());
        $this->assertSame([
            'status' => 'RUNNING',
        ], $user->jsonSerialize());
    }
}
