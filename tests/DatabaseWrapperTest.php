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
use WebFu\SimpleRepository\Exception\RepositoryException;
use WebFu\SimpleRepository\Tests\Fixtures\FailingBindStatement;
use WebFu\SimpleRepository\Tests\Fixtures\SqlStatePdoException;

/**
 * @coversDefaultClass \WebFu\SimpleRepository\DatabaseWrapper
 * @covers \WebFu\SimpleRepository\DatabaseWrapper
 */
class DatabaseWrapperTest extends TestCase
{
    private \PDO $pdo;
    private DatabaseWrapper $databaseWrapper;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('The pdo_sqlite extension is required.');
        }

        $this->pdo = new \PDO('sqlite::memory:', null, null, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
        $this->pdo->exec(
            'CREATE TABLE user (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username VARCHAR(50) UNIQUE NOT NULL,
                status INTEGER NOT NULL DEFAULT 0
            )'
        );
        $this->pdo->exec("INSERT INTO user (username, status) VALUES ('foo', 1), ('bar', 1), ('baz', 0)");

        $this->databaseWrapper = new DatabaseWrapper($this->pdo);
    }

    protected function tearDown(): void
    {
        FailingBindStatement::$throw = true;
    }

    /**
     * @covers ::__construct
     * @covers ::query
     * @covers ::prepareQuery
     * @covers ::bindData
     * @covers ::execute
     * @covers ::getRow
     */
    public function testMultipleQuery(): void
    {
        $first = $this->databaseWrapper->query('SELECT * FROM user WHERE id = :id', ['id' => 1])->getRow();
        $this->assertSame('foo', $first['username']);

        $second = $this->databaseWrapper->query('SELECT * FROM user WHERE username = :username', ['username' => 'bar'])->getRow();
        $this->assertEquals(2, $second['id']);
    }

    /**
     * @covers ::query
     * @covers ::bindData
     */
    public function testRepeatedPlaceholderIsBoundOncePerOccurrence(): void
    {
        $rows = $this->databaseWrapper
            ->query('SELECT username FROM user WHERE username = :name OR username = :name ORDER BY id', ['name' => 'foo'])
            ->getColumn();

        $this->assertSame(['foo'], $rows);
    }

    /**
     * @covers ::getRow
     */
    public function testGetRowReturnsEmptyArrayWhenNoRowMatches(): void
    {
        $this->assertSame([], $this->databaseWrapper->query('SELECT * FROM user WHERE id = :id', ['id' => 999])->getRow());
    }

    /**
     * @covers ::getValue
     */
    public function testGetValue(): void
    {
        $count = $this->databaseWrapper->query('SELECT COUNT(*) FROM user WHERE status = :status', ['status' => 1])->getValue();

        $this->assertEquals(2, $count);
    }

    /**
     * @covers ::getColumn
     */
    public function testGetColumn(): void
    {
        $this->assertSame(
            ['foo', 'bar', 'baz'],
            $this->databaseWrapper->query('SELECT username FROM user ORDER BY id')->getColumn()
        );
        $this->assertSame([], $this->databaseWrapper->query('SELECT username FROM user WHERE id = :id', ['id' => 999])->getColumn());
    }

    /**
     * @covers ::getTable
     */
    public function testGetTable(): void
    {
        $table = $this->databaseWrapper->query('SELECT id, username FROM user WHERE status = :status ORDER BY id', ['status' => 1])->getTable();

        $this->assertCount(2, $table);
        $this->assertSame('foo', $table[0]['username']);
        $this->assertSame('bar', $table[1]['username']);
        $this->assertSame([], $this->databaseWrapper->query('SELECT * FROM user WHERE id = :id', ['id' => 999])->getTable());
    }

    /**
     * @covers ::getTableIterator
     */
    public function testGetTableIterator(): void
    {
        $this->databaseWrapper->query('SELECT username FROM user ORDER BY id');

        $usernames = [];
        foreach ($this->databaseWrapper->getTableIterator() as $row) {
            $usernames[] = $row['username'];
        }

        $this->assertSame(['foo', 'bar', 'baz'], $usernames);
    }

    /**
     * @covers ::getGroup
     */
    public function testGetGroup(): void
    {
        $group = $this->databaseWrapper->query('SELECT status, username FROM user ORDER BY id')->getGroup();

        $this->assertEquals([
            1 => [['username' => 'foo'], ['username' => 'bar']],
            0 => [['username' => 'baz']],
        ], $group);
        $this->assertSame([], $this->databaseWrapper->query('SELECT status, username FROM user WHERE id = :id', ['id' => 999])->getGroup());
    }

    /**
     * @covers ::getUniqueGroup
     */
    public function testGetUniqueGroup(): void
    {
        $group = $this->databaseWrapper->query('SELECT username, id, status FROM user ORDER BY id')->getUniqueGroup();

        $this->assertEquals([
            'foo' => ['id' => 1, 'status' => 1],
            'bar' => ['id' => 2, 'status' => 1],
            'baz' => ['id' => 3, 'status' => 0],
        ], $group);
        $this->assertSame([], $this->databaseWrapper->query('SELECT username, id FROM user WHERE id = :id', ['id' => 999])->getUniqueGroup());
    }

    /**
     * @covers ::getKeyPair
     */
    public function testGetKeyPair(): void
    {
        $pairs = $this->databaseWrapper->query('SELECT id, username FROM user ORDER BY id')->getKeyPair();

        $this->assertEquals([1 => 'foo', 2 => 'bar', 3 => 'baz'], $pairs);
    }

    /**
     * @covers ::bindData
     * @covers ::getPdoType
     */
    public function testBindsBooleanIntegerNullAndStringValues(): void
    {
        $this->databaseWrapper->query(
            'INSERT INTO user (username, status) VALUES (:username, :status)',
            ['username' => 'qux', 'status' => true]
        );
        $this->databaseWrapper->query(
            'SELECT COUNT(*) FROM user WHERE username = :username AND status = :status AND :nothing IS NULL',
            ['username' => 'qux', 'status' => 1, 'nothing' => null]
        );

        $this->assertEquals(1, $this->databaseWrapper->getValue());
    }

    /**
     * @covers ::lastId
     */
    public function testLastId(): void
    {
        $this->databaseWrapper->query('INSERT INTO user (username) VALUES (:username)', ['username' => 'new']);

        $this->assertSame(4, $this->databaseWrapper->lastId());
    }

    /**
     * @covers ::beginTransaction
     * @covers ::commit
     */
    public function testCommit(): void
    {
        $this->databaseWrapper->beginTransaction();
        $this->databaseWrapper->query('INSERT INTO user (username) VALUES (:username)', ['username' => 'committed']);
        $this->databaseWrapper->commit();

        $this->assertEquals(
            1,
            $this->databaseWrapper->query('SELECT COUNT(*) FROM user WHERE username = :username', ['username' => 'committed'])->getValue()
        );
    }

    /**
     * @covers ::beginTransaction
     * @covers ::rollback
     */
    public function testRollback(): void
    {
        $this->databaseWrapper->beginTransaction();
        $this->databaseWrapper->query('INSERT INTO user (username) VALUES (:username)', ['username' => 'discarded']);
        $this->databaseWrapper->rollback();

        $this->assertEquals(
            0,
            $this->databaseWrapper->query('SELECT COUNT(*) FROM user WHERE username = :username', ['username' => 'discarded'])->getValue()
        );
    }

    /**
     * @covers ::execute
     */
    public function testExecuteErrorIsWrappedInRepositoryException(): void
    {
        $this->expectException(RepositoryException::class);
        $this->expectExceptionMessage('Execute Error:');

        $this->databaseWrapper->query('INSERT INTO user (username) VALUES (:username)', ['username' => 'foo']);
    }

    /**
     * @covers ::query
     */
    public function testMissingParameterIsReported(): void
    {
        $this->expectException(RepositoryException::class);
        $this->expectExceptionMessage('Missing Data to complete query');

        $this->databaseWrapper->query('SELECT * FROM user WHERE id = :id');
    }

    /**
     * @covers ::prepareQuery
     */
    public function testPrepareErrorIsWrappedInRepositoryException(): void
    {
        try {
            $this->databaseWrapper->prepareQuery('SELEC nonsense');
            $this->fail('A RepositoryException was expected.');
        } catch (RepositoryException $e) {
            $this->assertStringStartsWith('Prepare Error:', $e->getMessage());
            $this->assertStringEndsWith('in the query:SELEC nonsense', $e->getMessage());
            $this->assertInstanceOf(\PDOException::class, $e->getPrevious());
        }
    }

    /**
     * @covers ::prepareQuery
     */
    public function testPrepareErrorIsReportedWhenPdoDoesNotThrow(): void
    {
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_SILENT);

        $this->expectException(RepositoryException::class);
        $this->expectExceptionMessage('Prepare Error:');

        $this->databaseWrapper->prepareQuery('SELEC nonsense');
    }

    /**
     * @covers ::execute
     */
    public function testExecuteErrorIsReportedWhenPdoDoesNotThrow(): void
    {
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_SILENT);

        $this->expectException(RepositoryException::class);
        $this->expectExceptionMessage('Execute Error:UNIQUE constraint failed');

        $this->databaseWrapper->query('INSERT INTO user (username) VALUES (:username)', ['username' => 'foo']);
    }

    /**
     * @covers ::bindData
     */
    public function testBindErrorWithSqlStateCodeIsWrappedInRepositoryException(): void
    {
        FailingBindStatement::$throw = true;
        $this->pdo->setAttribute(\PDO::ATTR_STATEMENT_CLASS, [FailingBindStatement::class]);

        try {
            $this->databaseWrapper->prepareQuery('SELECT :a')->bindData([':a' => 1]);
            $this->fail('A RepositoryException was expected.');
        } catch (RepositoryException $e) {
            $this->assertSame('Bind Error on :a: Invalid parameter number', $e->getMessage());
            $this->assertSame(0, $e->getCode());
            $this->assertInstanceOf(SqlStatePdoException::class, $e->getPrevious());
        }
    }

    /**
     * @covers ::bindData
     */
    public function testBindErrorIsReportedWhenPdoDoesNotThrow(): void
    {
        FailingBindStatement::$throw = false;
        $this->pdo->setAttribute(\PDO::ATTR_STATEMENT_CLASS, [FailingBindStatement::class]);

        $this->expectException(RepositoryException::class);
        $this->expectExceptionMessage('Bind Error on :a');

        $this->databaseWrapper->prepareQuery('SELECT :a')->bindData([':a' => 1]);
    }

    /**
     * @covers ::bindData
     * @covers ::execute
     * @covers ::getRow
     */
    public function testUsingTheWrapperBeforePreparingAStatementThrows(): void
    {
        $this->expectException(RepositoryException::class);
        $this->expectExceptionMessage('No statement has been prepared');

        $this->databaseWrapper->getRow();
    }

    /**
     * @covers ::commit
     * @covers ::rollback
     * @covers ::beginTransaction
     *
     * @dataProvider provideTransactionCommands
     */
    public function testTransactionErrorsAreWrappedInRepositoryException(string $command, string $expectedMessage): void
    {
        $this->expectException(RepositoryException::class);
        $this->expectExceptionMessage($expectedMessage);

        if ($command === 'beginTransaction') {
            $this->databaseWrapper->beginTransaction();
        }

        $this->databaseWrapper->{$command}();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideTransactionCommands(): iterable
    {
        yield 'begin twice' => ['beginTransaction', 'Begin Transaction Error:'];
        yield 'commit without transaction' => ['commit', 'Commit Error:'];
        yield 'rollback without transaction' => ['rollback', 'Rollback Error:'];
    }

    /**
     * @covers ::commit
     * @covers ::rollback
     * @covers ::beginTransaction
     *
     * @dataProvider provideTransactionCommands
     */
    public function testTransactionCommandReturningFalseIsReported(string $command, string $expectedMessage): void
    {
        $pdo = new class('sqlite::memory:') extends \PDO {
            #[\ReturnTypeWillChange]
            public function beginTransaction()
            {
                return false;
            }

            #[\ReturnTypeWillChange]
            public function commit()
            {
                return false;
            }

            #[\ReturnTypeWillChange]
            public function rollBack()
            {
                return false;
            }
        };

        $this->expectException(RepositoryException::class);
        $this->expectExceptionMessage($expectedMessage);

        (new DatabaseWrapper($pdo))->{$command}();
    }
}
