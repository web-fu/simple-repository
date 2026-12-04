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
use WebFu\SimpleRepository\Model;
use WebFu\SimpleRepository\ModelMetadata;
use WebFu\SimpleRepository\Tests\Fixtures\CastingModel;

/**
 * @coversDefaultClass \WebFu\SimpleRepository\ModelMetadata
 * @covers \WebFu\SimpleRepository\ModelMetadata
 */
class ModelMetadataTest extends TestCase
{
    /**
     * @covers ::of
     */
    public function testMetadataIsBuiltOncePerClass(): void
    {
        $this->assertSame(ModelMetadata::of(CastingModel::class), ModelMetadata::of(CastingModel::class));
    }

    /**
     * @covers ::of
     * @covers ::getColumns
     * @covers ::getColumn
     * @covers ::getProperty
     * @covers ::getPropertyName
     */
    public function testExposesColumnsAndPropertiesByName(): void
    {
        $metadata = ModelMetadata::of(CastingModel::class);

        $this->assertSame('explicit_int', $metadata->getColumn('explicitInt')->getName());
        $this->assertSame(Column::INTEGER, $metadata->getColumn('explicitInt')->getType());
        $this->assertSame('autoInt', $metadata->getPropertyName('auto_int'));
        $this->assertNull($metadata->getPropertyName('unknown'));
        $this->assertSame('autoInt', $metadata->getProperty('autoInt')->getName());
        $this->assertCount(10, $metadata->getColumns());
        $this->assertSame('explicitInt', array_key_first($metadata->getColumns()));
    }

    /**
     * @covers ::of
     */
    public function testInheritedPropertiesBelongToTheChildClassMetadata(): void
    {
        $childClass = get_class(new class extends CastingModel {
            /**
             * @column(name="extra")
             */
            protected string $extra;
        });

        $child = ModelMetadata::of($childClass);

        $this->assertNotSame(ModelMetadata::of(CastingModel::class), $child);
        $this->assertSame('explicitInt', $child->getPropertyName('explicit_int'));
        $this->assertSame('extra', $child->getPropertyName('extra'));
        $this->assertCount(11, $child->getColumns());
        $this->assertCount(10, ModelMetadata::of(CastingModel::class)->getColumns());
    }

    /**
     * @covers ::of
     */
    public function testFirstPropertyWinsWhenColumnNamesClash(): void
    {
        $modelClass = get_class(new class extends Model {
            /**
             * @column(name="same")
             */
            protected string $first;
            /**
             * @column(name="same")
             */
            protected string $second;
        });

        $this->assertSame('first', ModelMetadata::of($modelClass)->getPropertyName('same'));
    }

    /**
     * @covers ::of
     */
    public function testPropertiesWithoutColumnAreIgnored(): void
    {
        $modelClass = get_class(new class extends Model {
            /**
             * @var string
             */
            protected $plain = 'x';
            /**
             * @column(name="mapped")
             */
            protected string $mapped = 'y';
        });

        $this->assertSame(['mapped'], array_keys(ModelMetadata::of($modelClass)->getColumns()));
    }

    /**
     * @covers ::of
     */
    public function testAttributesAreRead(): void
    {
        if (PHP_VERSION_ID < 80000) {
            $this->markTestSkipped('Attributes are supported since PHP 8.0');
        }

        $modelClass = get_class(new class extends Model {
            #[Column(name: 'user_id', length: 10)]
            protected int $id = 1;
        });

        $column = ModelMetadata::of($modelClass)->getColumn('id');

        $this->assertSame('user_id', $column->getName());
        $this->assertSame(10, $column->getLength());
    }
}
