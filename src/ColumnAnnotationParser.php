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
 * Builds a Column from a property doc comment containing an annotation such as:
 * `@column(name="email", type="string", nullable=false, length=150)`.
 *
 * @internal
 */
final class ColumnAnnotationParser
{
    /**
     * The "@column" tag, but not "@columns" or "@column_name".
     */
    private const TAG_PATTERN = '~(?<![\w@])@column(?!\w)~i';

    /**
     * The parenthesised parameter list following the tag. Quoted values may contain parentheses.
     */
    private const PARAMETERS_PATTERN = '~^\s*\(((?:"[^"]*"|\'[^\']*\'|[^)"\'])*+)\)~';

    /**
     * A single `key=value` pair, where the value is double quoted, single quoted or bare.
     */
    private const PARAMETER_PATTERN = '~\s*(?<key>\w+)\s*=\s*(?:"(?<double>[^"]*)"|\'(?<single>[^\']*)\'|(?<raw>[^,\s)]+))\s*(?:,|$)~';

    /**
     * @throws \InvalidArgumentException when the annotation is malformed or holds invalid values
     */
    public static function parse(string $docComment, string $propertyName): ?Column
    {
        $text = self::normalize($docComment);

        if (!preg_match(self::TAG_PATTERN, $text, $tag, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $rest = (string) substr($text, $tag[0][1] + strlen($tag[0][0]));

        if (preg_match(self::PARAMETERS_PATTERN, $rest, $parameters)) {
            $values = self::parseParameters($parameters[1]);
        } elseif (preg_match('~^\s*\(~', $rest)) {
            throw new \InvalidArgumentException(sprintf('Malformed @column annotation on property "%s": unbalanced parenthesis or quotes.', $propertyName));
        } else {
            $values = [];
        }

        return self::build($values, $propertyName);
    }

    /**
     * Strips the doc block decoration and collapses it on a single line, so that
     * annotations spanning multiple lines can be parsed.
     */
    private static function normalize(string $docComment): string
    {
        $text = (string) preg_replace('~^\s*/\*+|\*+/\s*$~', '', $docComment);
        $text = (string) preg_replace('~^[ \t]*\*[ \t]?~m', '', $text);

        return (string) preg_replace('~\s+~', ' ', $text);
    }

    /**
     * @return array<string, string>
     */
    private static function parseParameters(string $inside): array
    {
        preg_match_all(self::PARAMETER_PATTERN, $inside, $pairs, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $values = [];
        foreach ($pairs as $pair) {
            $values[strtolower((string) $pair['key'])] = (string) ($pair['double'] ?? $pair['single'] ?? $pair['raw']);
        }

        return $values;
    }

    /**
     * @param array<string, string> $values
     */
    private static function build(array $values, string $propertyName): Column
    {
        return new Column(
            isset($values['name']) && $values['name'] !== '' ? $values['name'] : $propertyName,
            isset($values['type']) && $values['type'] !== '' ? $values['type'] : null,
            isset($values['default']) ? self::toDefault($values['default']) : null,
            isset($values['nullable']) && self::toBool('nullable', $values['nullable'], $propertyName),
            isset($values['length']) ? self::toInt('length', $values['length'], $propertyName) : null,
            isset($values['format']) && $values['format'] !== '' ? $values['format'] : null
        );
    }

    /**
     * @return bool|int|string
     */
    private static function toDefault(string $value)
    {
        $lower = strtolower($value);
        if ($lower === 'true' || $lower === 'false') {
            return $lower === 'true';
        }

        return self::isInteger($value) ? (int) $value : $value;
    }

    private static function toBool(string $key, string $value, string $propertyName): bool
    {
        $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($bool === null) {
            throw self::invalidValue($key, $value, $propertyName);
        }

        return $bool;
    }

    private static function toInt(string $key, string $value, string $propertyName): int
    {
        if (!self::isInteger($value)) {
            throw self::invalidValue($key, $value, $propertyName);
        }

        return (int) $value;
    }

    private static function isInteger(string $value): bool
    {
        // The length check keeps the value within the range of a 64 bit integer.
        return ctype_digit($value) && strlen($value) < 19;
    }

    private static function invalidValue(string $key, string $value, string $propertyName): \InvalidArgumentException
    {
        return new \InvalidArgumentException(
            sprintf('Invalid value "%s" for "%s" in the @column annotation of property "%s".', $value, $key, $propertyName)
        );
    }
}
