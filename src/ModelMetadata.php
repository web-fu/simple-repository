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

namespace WebFu\SimpleRepository;

/**
 * Column mapping of a Model class, built once per class (reflection and annotation
 * parsing are expensive) and shared by all of its instances.
 *
 * @internal
 */
final class ModelMetadata
{
    /**
     * @var array<class-string, self>
     */
    private static array $cache = [];

    /**
     * @var array<string, Column> indexed by property name
     */
    private array $columns = [];

    /**
     * @var array<string, \ReflectionProperty> indexed by property name
     */
    private array $properties = [];

    /**
     * @var array<string, string> property names indexed by column name
     */
    private array $propertyNames = [];

    private function __construct()
    {
    }

    /**
     * @param class-string $class
     *
     * @throws \InvalidArgumentException when a @column annotation is invalid
     */
    public static function of(string $class): self
    {
        if (!isset(self::$cache[$class])) {
            self::$cache[$class] = self::build($class);
        }

        return self::$cache[$class];
    }

    /**
     * @return array<string, Column> indexed by property name
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    public function getColumn(string $propertyName): Column
    {
        return $this->columns[$propertyName];
    }

    /**
     * The returned property can be read and written regardless of its visibility.
     */
    public function getProperty(string $propertyName): \ReflectionProperty
    {
        return $this->properties[$propertyName];
    }

    public function getPropertyName(string $columnName): ?string
    {
        return $this->propertyNames[$columnName] ?? null;
    }

    /**
     * @param class-string $class
     */
    private static function build(string $class): self
    {
        $metadata = new self();

        foreach ((new \ReflectionClass($class))->getProperties() as $property) {
            $column = self::readColumn($property);
            if ($column === null) {
                continue;
            }

            // Non-public properties are accessible via reflection by default since PHP 8.1,
            // while ReflectionProperty::setAccessible() is deprecated since PHP 8.5.
            if (PHP_VERSION_ID < 80100) {
                $property->setAccessible(true);
            }

            $metadata->columns[$property->getName()]    = $column;
            $metadata->properties[$property->getName()] = $property;

            // When several properties share a column name, the first one wins.
            if (!isset($metadata->propertyNames[$column->getName()])) {
                $metadata->propertyNames[$column->getName()] = $property->getName();
            }
        }

        return $metadata;
    }

    /**
     * Annotations take precedence over attributes (supported since PHP 8.0 only).
     */
    private static function readColumn(\ReflectionProperty $property): ?Column
    {
        $docComment = $property->getDocComment();
        if ($docComment !== false) {
            $column = ColumnAnnotationParser::parse($docComment, $property->getName());
            if ($column !== null) {
                return $column;
            }
        }

        if (PHP_VERSION_ID >= 80000) {
            $attributes = $property->getAttributes(Column::class);
            if ($attributes) {
                return $attributes[0]->newInstance();
            }
        }

        return null;
    }
}
