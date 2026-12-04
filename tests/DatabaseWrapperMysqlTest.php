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
use WebFu\SimpleRepository\DatabaseWrapper;

/**
 * Optional integration test against a real MySQL/MariaDB server (see tests/data/test.sql).
 * It is skipped when the server is not reachable.
 *
 * @group mysql
 *
 * @coversDefaultClass \WebFu\SimpleRepository\DatabaseWrapper
 * @covers \WebFu\SimpleRepository\DatabaseWrapper
 */
class DatabaseWrapperMysqlTest extends TestCase
{
    /**
     * @covers ::query
     */
    public function testMultipleQuery(): void
    {
        if (!extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('The pdo_mysql extension is required.');
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $name = (string) getenv('DB_NAME');
        $user = (string) getenv('DB_USER');
        $pass = (string) getenv('DB_PASS');

        try {
            $pdo = new \PDO('mysql:host='.$host.';dbname='.$name, $user, $pass, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ]);
        } catch (\PDOException $e) {
            $this->markTestSkipped('MySQL server not available: '.$e->getMessage());
        }

        $databaseWrapper = new DatabaseWrapper($pdo);

        $this->assertSame([], $databaseWrapper->query('SELECT * FROM user WHERE id = :id', ['id' => 1])->getTable());
        $this->assertSame([], $databaseWrapper->query('SELECT * FROM user WHERE username = :username', ['username' => 'foo'])->getTable());
    }
}
