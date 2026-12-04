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

use WebFu\SimpleRepository\Exception\CastingException;

abstract class Model implements \JsonSerializable
{
    /**
     * @var array<string, Column>
     */
    private array $metadata = [];

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data = [])
    {
        $this->init();

        foreach ($data as $key => $value) {
            $this->setOrIgnore($key, $value);
        }

        $this->applyDefaults($data);
    }

    /**
     * @return array<string, mixed>
     */
    #[\ReturnTypeWillChange]
    public function jsonSerialize()
    {
        $result = [];
        foreach ($this->metadata as $propertyName => $column) {
            $property = new \ReflectionProperty(get_class($this), $propertyName);
            self::makeAccessible($property);

            // Columns that have not been hydrated are left out instead of failing.
            if (!$property->isInitialized($this)) {
                continue;
            }

            $value = $property->getValue($this);
            if ($value instanceof \DateTimeInterface) {
                // Serialize using the configured format, falling back to DATE_ATOM.
                $value = $value->format($column->getFormat() ?? DATE_ATOM);
            }
            if (self::isEnumObject($value)) {
                $value = self::normalizeEnumForSerialization($value);
            }
            $result[$column->getName()] = $value;
        }
        return $result;
    }

    private function init(): void
    {
        $reflection = new \ReflectionClass($this);
        foreach ($reflection->getProperties() as $property) {
            $docComment = $property->getDocComment();
            if ($docComment !== false) {
                $column = ColumnAnnotationParser::parse($docComment, $property->getName());
                if ($column !== null) {
                    $this->metadata[$property->getName()] = $column;
                    continue;
                }
            }

            // Attributes are supported since PHP 8.0 only
            if (PHP_VERSION_ID >= 80000) {
                $attributes = $property->getAttributes(Column::class);
                if ($attributes) {
                    $this->metadata[$property->getName()] = $attributes[0]->newInstance();
                }
            }
        }
    }

    /**
     * @param string $key
     * @param mixed $value
     */
    private function setOrIgnore(string $key, $value): void
    {
        $column = array_filter($this->metadata, function(string $propertyName) use ($key) {
            return $this->metadata[$propertyName]->getName() === $key;
        }, ARRAY_FILTER_USE_KEY);

        if (!$column) {
            return;
        }

        $propertyName     = array_key_first($column);
        $columnDefinition = $column[$propertyName];

        $property = new \ReflectionProperty(get_class($this), $propertyName);

        $castedValue = $this->castValueForProperty($columnDefinition, $property, $value);

        self::makeAccessible($property);

        $property->setValue($this, $castedValue);
    }

    /**
     * Applies the default value of the columns that are missing from the data,
     * unless the property already holds a value (e.g. a PHP property initializer).
     *
     * @param array<string, mixed> $data
     */
    private function applyDefaults(array $data): void
    {
        foreach ($this->metadata as $propertyName => $column) {
            $default = $column->getDefault();
            if ($default === null || array_key_exists($column->getName(), $data)) {
                continue;
            }

            $property = new \ReflectionProperty(get_class($this), $propertyName);
            self::makeAccessible($property);

            if ($property->isInitialized($this)) {
                continue;
            }

            $property->setValue($this, $this->castValueForProperty($column, $property, $default));
        }
    }

    /**
     * Non-public properties are accessible via reflection by default since PHP 8.1,
     * while ReflectionProperty::setAccessible() is deprecated since PHP 8.5.
     */
    private static function makeAccessible(\ReflectionProperty $property): void
    {
        if (PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private function castValueForProperty(Column $column, \ReflectionProperty $property, $value)
    {
        if ($value === null) {
            $type = $property->getType();
            if ($type !== null && !$type->allowsNull()) {
                throw new CastingException(sprintf(
                    'Column "%s" cannot be null: property "%s" is not nullable.',
                    $column->getName(),
                    $property->getName()
                ));
            }

            return null;
        }

        if ($column->getType() !== null) {
            if ($column->getType() === Column::ENUM) {
                $propertyType = $property->getType();
                if ($propertyType instanceof \ReflectionNamedType && self::isEnumType($propertyType->getName())) {
                    return self::castEnumToType($propertyType->getName(), $value);
                }

                throw new CastingException('Enum cast requires an enum-typed property.');
            }

            return self::castValue($column->getType(), $value, $column->getFormat());
        }

        $propertyType = $property->getType();
        if ($propertyType instanceof \ReflectionUnionType) {
            foreach ($propertyType->getTypes() as $unionType) {
                if ($unionType instanceof \ReflectionNamedType && $unionType->getName() !== 'null') {
                    $propertyType = $unionType;
                    break;
                }
            }
        }
        if (!$propertyType instanceof \ReflectionNamedType) {
            return $value;
        }

        $typeName = $propertyType->getName();

        if (self::isEnumType($typeName)) {
            return self::castEnumToType($typeName, $value);
        }

        switch ($typeName) {
            case 'int':
                $int = self::toIntOrNull($value);
                if ($int === null) {
                    throw new CastingException('AUTO cast failed: value cannot be cast to int.');
                }
                return $int;
            case 'float':
                $float = self::toFloatOrNull($value);
                if ($float === null) {
                    throw new CastingException('AUTO cast failed: value cannot be cast to float.');
                }
                return $float;
            case 'bool':
                $bool = self::toBoolOrNull($value);
                if ($bool === null) {
                    throw new CastingException('AUTO cast failed: value cannot be cast to bool.');
                }
                return $bool;
            case 'string':
                if (is_scalar($value)) {
                    return (string)$value;
                }
                throw new CastingException('AUTO cast failed: value cannot be cast to string.');
            case 'array':
                if (is_array($value)) {
                    return $value;
                }
                throw new CastingException('AUTO cast failed: value cannot be cast to array.');
            case 'DateTime':
                return self::castValue(Column::DATETIME, $value, $column->getFormat());
            case 'DateTimeImmutable':
                return self::castValue(Column::DATETIME_IMMUTABLE, $value, $column->getFormat());
            default:
                return $value;
        }
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function normalizeEnumForSerialization($value)
    {
        if (PHP_VERSION_ID >= 80100 && interface_exists('BackedEnum') && $value instanceof \BackedEnum) {
            return $value->value;
        }

        if (PHP_VERSION_ID >= 80100 && interface_exists('UnitEnum') && $value instanceof \UnitEnum) {
            return $value->name;
        }

        return $value;
    }

    /**
     * @param mixed $value
     */
    private static function isEnumObject($value): bool
    {
        if (PHP_VERSION_ID < 80100 || !is_object($value) || !function_exists('enum_exists')) {
            return false;
        }

        return enum_exists(get_class($value));
    }

    private static function isEnumType(string $typeName): bool
    {
        if (PHP_VERSION_ID < 80100 || !function_exists('enum_exists')) {
            return false;
        }

        return enum_exists($typeName);
    }

    private static function isBackedEnumType(string $enumClass): bool
    {
        return PHP_VERSION_ID >= 80100
            && interface_exists('BackedEnum')
            && is_subclass_of($enumClass, \BackedEnum::class);
    }

    /**
     * @param mixed $value
     * @throws CastingException
     * @return object
     */
    private static function castEnumToType(string $enumClass, $value): object
    {
        if ($value instanceof $enumClass) {
            return $value;
        }

        if (self::isBackedEnumType($enumClass)) {
            if (!is_string($value) && !is_int($value)) {
                throw new CastingException(sprintf('Enum "%s" expects a string or int backed value, or a valid case name.', $enumClass));
            }

            // The backed value wins over the case name: that is what the database stores.
            $enumCase = self::resolveBackedEnumCase($enumClass, $value);
            if ($enumCase === null && is_string($value)) {
                $enumCase = self::resolveEnumCaseByName($enumClass, $value);
            }

            if ($enumCase === null) {
                throw new CastingException(sprintf('Invalid backed value for enum "%s".', $enumClass));
            }

            return $enumCase;
        }

        if (is_string($value)) {
            $enumCaseByName = self::resolveEnumCaseByName($enumClass, $value);
            if ($enumCaseByName !== null) {
                return $enumCaseByName;
            }
        }

        if (is_int($value) && $value >= 0) {
            /** @var list<object> $cases */
            $cases = $enumClass::cases();
            if (array_key_exists($value, $cases)) {
                return $cases[$value];
            }
        }

        throw new CastingException(sprintf('Enum "%s" expects a valid case name string or a non-negative case index.', $enumClass));
    }

    /**
     * Resolves a backed enum case, converting the value to the backing type of the enum
     * (databases may return integers as strings, and the other way round).
     *
     * @param int|string $value
     */
    private static function resolveBackedEnumCase(string $enumClass, $value): ?object
    {
        /** @var list<\BackedEnum> $cases */
        $cases = $enumClass::cases();
        if (!$cases) {
            return null;
        }

        $backedValue = is_int($cases[0]->value) ? self::toIntOrNull($value) : (string) $value;
        if ($backedValue === null) {
            return null;
        }

        return $enumClass::tryFrom($backedValue);
    }

    /**
     * @return object|null
     */
    private static function resolveEnumCaseByName(string $enumClass, string $caseName): ?object
    {
        $constantName = $enumClass.'::'.$caseName;
        if (!defined($constantName)) {
            return null;
        }

        $enumCase = constant($constantName);
        if ($enumCase instanceof $enumClass) {
            return $enumCase;
        }

        return null;
    }

    /**
     * @param string|null $type
     * @param mixed $value
     * @param string|null $format
     * @throws CastingException
     * @return array<mixed>|bool|\DateTime|\DateTimeImmutable|float|int|string
     */
    private static function castValue(?string $type, $value, ?string $format = null)
    {
        switch ($type) {
            case Column::INTEGER:
                $int = self::toIntOrNull($value);
                if ($int === null) {
                    throw new CastingException('Integer value must be an integer or an integral numeric string.');
                }
                return $int;
            case Column::FLOAT:
                $float = self::toFloatOrNull($value);
                if ($float === null) {
                    throw new CastingException('Float value must be a float, an integer or a numeric string.');
                }
                return $float;
            case Column::BOOLEAN:
                $bool = self::toBoolOrNull($value);
                if ($bool === null) {
                    throw new CastingException('Boolean value must be a boolean, an integer or a boolean-like string.');
                }
                return $bool;
            case Column::JSON:
                if (is_array($value)) {
                    $encoded = json_encode($value);
                    if ($encoded === false) {
                        throw new CastingException('Invalid array for JSON encoding.');
                    }
                    return $value;
                }
                if (!is_string($value)) {
                    throw new CastingException('JSON value must be a string or an array.');
                }
                $casted = json_decode($value, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new CastingException('Invalid JSON string: '.json_last_error_msg());
                }
                if (!is_array($casted)) {
                    throw new CastingException('Decoded JSON value must be an array.');
                }
                return $casted;
            case Column::DATETIME:
                if (!is_string($value) && !($value instanceof \DateTime)) {
                    throw new CastingException('DateTime value must be a string or a DateTime instance.');
                }
                return $value instanceof \DateTime ? $value : self::createDate(\DateTime::class, (string) $value, $format);
            case Column::DATETIME_IMMUTABLE:
                if (!is_string($value) && !($value instanceof \DateTimeImmutable)) {
                    throw new CastingException('DateTimeImmutable value must be a string or a DateTimeImmutable instance.');
                }
                return $value instanceof \DateTimeImmutable ? $value : self::createDate(\DateTimeImmutable::class, (string) $value, $format);
            default:
                if (!is_string($value) && !is_numeric($value) && !is_bool($value)) {
                    throw new CastingException('String value must be a string, a numeric or a boolean.');
                }
                return (string)$value;
        }
    }

    /**
     * Parses the value using the column format first (resetting the fields it does not contain, so that
     * "Y-m-d" gives midnight), then falls back to the generic date parser for values in any other format.
     *
     * @template T of \DateTime|\DateTimeImmutable
     *
     * @param class-string<T> $class
     *
     * @throws CastingException
     *
     * @return T
     */
    private static function createDate(string $class, string $value, ?string $format)
    {
        if ($format !== null) {
            $date = $class::createFromFormat('!'.$format, $value);
            if ($date !== false) {
                return $date;
            }
        }

        try {
            return new $class($value);
        } catch (\Exception $exception) {
            throw new CastingException(sprintf('Invalid date "%s": %s', $value, $exception->getMessage()), 0, $exception);
        }
    }

    /**
     * Converts integers, integral floats and integral numeric strings; anything lossy or invalid gives null.
     *
     * @param mixed $value
     */
    private static function toIntOrNull($value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^\s*([+-]?)0*(\d+)\s*$/', $value, $matches)) {
            $int = filter_var($matches[1].$matches[2], FILTER_VALIDATE_INT);

            return $int === false ? null : $int;
        }

        if (is_float($value) || (is_string($value) && is_numeric($value))) {
            $float = (float) $value;
            // 2 ** 63 is the first float outside of the 64 bit integer range
            if (is_finite($float) && floor($float) === $float && abs($float) < 9.2233720368547758E+18) {
                return (int) $float;
            }
        }

        return null;
    }

    /**
     * @param mixed $value
     */
    private static function toFloatOrNull($value): ?float
    {
        if (is_float($value) || is_int($value) || (is_string($value) && is_numeric($value))) {
            return (float) $value;
        }

        return null;
    }

    /**
     * @param mixed $value
     */
    private static function toBoolOrNull($value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return (bool) $value;
        }

        if (is_string($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        return null;
    }
}
