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

class DatabaseWrapper
{
    private \PDO $connection;
    private ?\PDOStatement $stmt = null;

    public function __construct(
        \PDO $connection
    ) {
        $this->connection = $connection;
    }

    /**
     * @param array<string, mixed> $params
     *
     * @throws RepositoryException
     */
    public function query(string $query, array $params = []): self
    {
        $queryBuilder = new QueryBuilder($query, $params);

        [$formattedQuery, $formattedData] = $queryBuilder->getQueryAndData();

        $this->prepareQuery($formattedQuery)
            ->bindData($formattedData)
            ->execute();

        return $this;
    }

    public function prepareQuery(string $query): self
    {
        try {
            $stmt = $this->connection->prepare($query);
        } catch (\PDOException $e) {
            throw new RepositoryException('Prepare Error: '.$e->getMessage().' in the query:'.$query, (int) $e->getCode(), $e);
        }

        if (!$stmt) {
            $errorInfo = $this->connection->errorInfo();
            throw new RepositoryException('Prepare Error: '.$errorInfo[2].' in the query:'.$query);
        }

        $this->stmt = $stmt;

        return $this;
    }

    /**
     * @param array<non-falsy-string, mixed> $data
     *
     * @throws RepositoryException
     */
    public function bindData(array $data): self
    {
        $stmt = $this->statement();

        foreach ($data as $key => $value) {
            try {
                $bound = $stmt->bindValue($key, $value, self::getPdoType($value));
            } catch (\Throwable $e) {
                throw new RepositoryException('Bind Error on '.$key.': '.$e->getMessage(), (int) $e->getCode(), $e);
            }

            if (!$bound) {
                throw new RepositoryException('Bind Error on '.$key.': '.self::errorMessage($stmt));
            }
        }

        return $this;
    }

    /**
     * @throws RepositoryException
     */
    public function execute(): self
    {
        $stmt = $this->statement();

        try {
            $executed = $stmt->execute();
        } catch (\Throwable $e) {
            throw new RepositoryException('Execute Error:'.$e->getMessage(), (int) $e->getCode(), $e);
        }

        if (!$executed) {
            throw new RepositoryException('Execute Error:'.self::errorMessage($stmt));
        }

        return $this;
    }

    /**
     * @throws RepositoryException
     */
    public function beginTransaction(): self
    {
        return $this->runTransactionCommand('Begin Transaction', function (): bool {
            return $this->connection->beginTransaction();
        });
    }

    /**
     * @throws RepositoryException
     */
    public function commit(): self
    {
        return $this->runTransactionCommand('Commit', function (): bool {
            return $this->connection->commit();
        });
    }

    /**
     * @throws RepositoryException
     */
    public function rollback(): self
    {
        return $this->runTransactionCommand('Rollback', function (): bool {
            return $this->connection->rollBack();
        });
    }

    /**
     * @return mixed
     */
    public function getValue()
    {
        return $this->statement()->fetch(\PDO::FETCH_COLUMN);
    }

    /**
     * @return array<string, mixed>
     */
    public function getRow(): array
    {
        /** @var array<string, mixed>|false  */
        $result = $this->statement()->fetch(\PDO::FETCH_ASSOC);

        return $result ?: [];
    }

    /**
     * @return array<int, mixed>
     */
    public function getColumn(): array
    {
        $result = $this->statement()->fetchAll(\PDO::FETCH_COLUMN);

        return $result ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTable(): array
    {
        $result = $this->statement()->fetchAll(\PDO::FETCH_ASSOC);

        return $result ?: [];
    }

    /**
     * @return \Iterator<array<string, mixed>>
     */
    public function getTableIterator(): \Iterator
    {
        $stmt = $this->statement();

        while ($result = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            /** @var array<string, mixed> $result */
            yield $result;
        }
    }

    /**
     * Rows are grouped by the value of the first selected column, which is removed from the rows.
     *
     * @return array<int|string, array<int, array<string, mixed>>>
     */
    public function getGroup(): array
    {
        /** @var array<int|string, array<int, array<string, mixed>>> $result */
        $result = $this->statement()->fetchAll(\PDO::FETCH_GROUP | \PDO::FETCH_ASSOC);

        return $result ?: [];
    }

    /**
     * Rows are indexed by the value of the first selected column, which is removed from the rows.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getUniqueGroup(): array
    {
        /** @var array<int|string, array<string, mixed>> $result */
        $result = $this->statement()->fetchAll(\PDO::FETCH_GROUP | \PDO::FETCH_UNIQUE | \PDO::FETCH_ASSOC);

        return $result ?: [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getKeyPair(): array
    {
        $result = $this->statement()->fetchAll(\PDO::FETCH_KEY_PAIR);

        return $result ?: [];
    }

    public function lastId(): int
    {
        return (int) $this->connection->lastInsertId();
    }

    /**
     * @param mixed $value
     */
    protected static function getPdoType($value): int
    {
        switch (gettype($value)) {
            case 'boolean':
                return \PDO::PARAM_BOOL;
            case 'integer':
                return \PDO::PARAM_INT;
            case 'NULL':
                return \PDO::PARAM_NULL;
            default:
                return \PDO::PARAM_STR;
        }
    }

    /**
     * @throws RepositoryException
     */
    private function statement(): \PDOStatement
    {
        if ($this->stmt === null) {
            throw new RepositoryException('No statement has been prepared: call query() or prepareQuery() first.');
        }

        return $this->stmt;
    }

    /**
     * @param callable(): bool $command
     *
     * @throws RepositoryException
     */
    private function runTransactionCommand(string $label, callable $command): self
    {
        try {
            $succeeded = $command();
        } catch (\PDOException $e) {
            throw new RepositoryException($label.' Error: '.$e->getMessage(), (int) $e->getCode(), $e);
        }

        if (!$succeeded) {
            throw new RepositoryException($label.' Error: '.(string) ($this->connection->errorInfo()[2] ?? 'unknown error'));
        }

        return $this;
    }

    private static function errorMessage(\PDOStatement $stmt): string
    {
        return (string) ($stmt->errorInfo()[2] ?? 'unknown error');
    }
}
