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

require_once __DIR__.'/../vendor/autoload.php';

use WebFu\SimpleRepository\DatabaseWrapper;
use WebFu\SimpleRepository\RepositoryInterface;

$pdo = new PDO('mysql:host=localhost;dbname=test', 'root', '');

$repository = new class($pdo) extends DatabaseWrapper implements RepositoryInterface
{
    /**
     * Only these columns can be used as search criteria. Values are always bound as parameters,
     * but column names cannot be: never build SQL from criteria keys you did not validate.
     */
    private const SEARCHABLE_COLUMNS = ['id', 'name', 'status'];

    /**
     * @param int|string $id
     *
     * @return object|array<string, mixed>|null
     */
    public function get($id) {
        $sql = 'SELECT * FROM some_table WHERE id = :id';
        $row = $this->query($sql, ['id' => $id])->getRow();

        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $criteria
     *
     * @return array<int, object|array<string, mixed>>
     */
    public function search(array $criteria = []): array {
        $sql = 'SELECT * FROM some_table'.$this->buildWhere($criteria);

        return $this->query($sql, $criteria)->getTable();
    }

    /**
     * @param array<string, mixed> $criteria
     */
    public function count(array $criteria = []): int {
        $sql   = 'SELECT COUNT(*) FROM some_table'.$this->buildWhere($criteria);
        $count = $this->query($sql, $criteria)->getValue();

        return (int) $count;
    }

    /**
     * @param object|array<string, mixed> $entity
     *
     */
    public function save($entity): void {
        // Implementation for saving the entity to the database
    }

    /**
     * @param object|array<string, mixed> $entity
     *
     */
    public function delete($entity): void {
        // Implementation for deleting the entity from the database
    }

    /**
     * @param array<string, mixed> $criteria
     */
    private function buildWhere(array $criteria): string
    {
        $conditions = [];
        foreach (array_keys($criteria) as $column) {
            if (!in_array($column, self::SEARCHABLE_COLUMNS, true)) {
                throw new InvalidArgumentException(sprintf('"%s" is not a searchable column.', $column));
            }

            $conditions[] = sprintf('%1$s = :%1$s', $column);
        }

        return $conditions ? ' WHERE '.implode(' AND ', $conditions) : '';
    }
};

$user   = $repository->get(1);
$list   = $repository->search(['name' => 'example']);
$number = $repository->count(['status' => 'active']);
