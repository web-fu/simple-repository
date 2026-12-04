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

use WebFu\SimpleRepository\Exception\RepositoryException;

class QueryBuilder
{
    /**
     * Matches, in this order of precedence: quoted strings and identifiers, comments,
     * the "::" cast operator and, last, the named placeholders (":name").
     * Only the latter defines the "name" group, so anything else is left untouched.
     *
     * Backslash escapes are honoured inside quoted strings (MySQL default behaviour).
     */
    private const TOKEN_PATTERN = '~'
        .'\'(?:[^\'\\\]++|\\\.|\'\')*+\''
        .'|"(?:[^"\\\]++|\\\.|"")*+"'
        .'|`(?:[^`]++|``)*+`'
        .'|--(?=\s|$)[^\r\n]*'
        .'|/\*.*?\*/'
        .'|::'
        .'|:(?<name>\w+)'
        .'~s';

    private string $query;
    /**
     * @var array<int|string, mixed>
     */
    private array $params = [];

    /**
     * @param array<int|string, mixed> $params
     */
    public function __construct(string $query, array $params = [])
    {
        $this->query  = $query;
        $this->params = $params;
    }

    /**
     * Rewrites every named placeholder so that each occurrence is unique (":id" => ":id_0", ":id_1", ...),
     * as PDO cannot reuse a named placeholder with emulated prepares disabled.
     *
     * @throws RepositoryException
     *
     * @return array{string, array<non-falsy-string, mixed>}
     */
    public function getQueryAndData(): array
    {
        $data = $this->normalizeParams();

        /** @var array<string, int> $occurrences */
        $occurrences = [];
        /** @var array<non-falsy-string, mixed> $formattedData */
        $formattedData = [];
        /** @var array<string, string> $missing */
        $missing = [];

        $formattedQuery = preg_replace_callback(
            self::TOKEN_PATTERN,
            function (array $matches) use ($data, &$occurrences, &$formattedData, &$missing): string {
                if (!isset($matches['name'])) {
                    return $matches[0];
                }

                $placeholder = ':'.$matches['name'];
                $index       = $occurrences[$placeholder] ?? 0;
                $uniqueName  = $placeholder.'_'.$index;

                $occurrences[$placeholder] = $index + 1;

                if (array_key_exists($placeholder, $data)) {
                    $formattedData[$uniqueName] = self::normalizeValue($data[$placeholder]);
                } else {
                    $missing[$placeholder] = $placeholder;
                }

                return $uniqueName;
            },
            $this->query
        );

        // @codeCoverageIgnoreStart
        if ($formattedQuery === null) {
            throw new RepositoryException('Unable to parse the query (PCRE error '.preg_last_error().').', 500);
        }
        // @codeCoverageIgnoreEnd

        if ($missing) {
            throw new RepositoryException('Missing Data to complete query:'.PHP_EOL.implode(', ', $missing), 500);
        }

        return [
            $formattedQuery,
            $formattedData,
        ];
    }

    /**
     * Prefixes every parameter name with ":" when needed.
     *
     * @throws RepositoryException
     *
     * @return array<string, mixed>
     */
    private function normalizeParams(): array
    {
        $data = [];
        foreach ($this->params as $key => $value) {
            if (!is_string($key)) {
                throw new RepositoryException('Only named parameters are supported, positional parameter found at index '.$key, 500);
            }

            $data[0 === strncmp($key, ':', 1) ? $key : ':'.$key] = $value;
        }

        return $data;
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    private static function normalizeValue($value)
    {
        if (is_object($value)
            && PHP_VERSION_ID >= 80100
            && interface_exists('BackedEnum')
            && is_subclass_of($value, \BackedEnum::class)) {
            return $value->value;
        }

        return $value;
    }
}
