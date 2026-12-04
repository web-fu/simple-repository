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
use WebFu\SimpleRepository\Exception\RepositoryException;
use WebFu\SimpleRepository\QueryBuilder;
use WebFu\SimpleRepository\Tests\Enums\TestStatusBackedIntEnum;

/**
 * @coversDefaultClass \WebFu\SimpleRepository\QueryBuilder
 * @covers \WebFu\SimpleRepository\QueryBuilder
 */
class QueryBuilderTest extends TestCase
{
    /**
     * @covers ::__construct
     * @covers ::getQueryAndData
     */
    public function testGetQueryAndData(): void
    {
        $sql = <<<'SQL'
                INSERT INTO account SET
                    id = :id, 
                    email  = :email, 
                    password = :password, 
                    status = :status,
                ON DUPLICATE KEY UPDATE
                    id = LAST_INSERT_ID(id), 
                    email  = :email, 
                    password = :password, 
                    status = :status,
                    updated_at = NOW()
            SQL;

        $queryBuilder = new QueryBuilder($sql, [
            'id'       => 1,
            'email'    => 'john.doe@foo.com',
            'password' => 'p@$$w0rd',
            'status'   => 1,
        ]);

        [$actualSql, $actualData] = $queryBuilder->getQueryAndData();

        $expectedSql = <<<'SQL'
                INSERT INTO account SET
                    id = :id_0, 
                    email  = :email_0, 
                    password = :password_0, 
                    status = :status_0,
                ON DUPLICATE KEY UPDATE
                    id = LAST_INSERT_ID(id), 
                    email  = :email_1, 
                    password = :password_1, 
                    status = :status_1,
                    updated_at = NOW()
            SQL;

        $this->assertEquals($expectedSql, $actualSql);

        $this->assertEquals([
            ':id_0'       => 1,
            ':email_0'    => 'john.doe@foo.com',
            ':password_0' => 'p@$$w0rd',
            ':status_0'   => 1,
            ':email_1'    => 'john.doe@foo.com',
            ':password_1' => 'p@$$w0rd',
            ':status_1'   => 1,
        ], $actualData);
    }

    /**
     * @covers ::getQueryAndData
     *
     * @dataProvider provideIgnoredTokens
     *
     * @param array<string, mixed> $params
     */
    public function testPlaceholderLookalikesOutsideOfPlaceholdersAreLeftUntouched(string $sql, string $expectedSql, array $params): void
    {
        [$actualSql, $actualData] = (new QueryBuilder($sql, $params))->getQueryAndData();

        $this->assertSame($expectedSql, $actualSql);
        $this->assertSame([':id_0' => 1], $actualData);
    }

    /**
     * @return iterable<string, array{string, string, array<string, mixed>}>
     */
    public static function provideIgnoredTokens(): iterable
    {
        $params = ['id' => 1];

        yield 'time literal' => [
            "SELECT * FROM t WHERE created_at > '2026-01-01 10:30:00' AND id = :id",
            "SELECT * FROM t WHERE created_at > '2026-01-01 10:30:00' AND id = :id_0",
            $params,
        ];
        yield 'postgres cast' => [
            'SELECT id::int FROM t WHERE id = :id',
            'SELECT id::int FROM t WHERE id = :id_0',
            $params,
        ];
        yield 'single quoted string' => [
            "SELECT ':notparam' FROM t WHERE id = :id",
            "SELECT ':notparam' FROM t WHERE id = :id_0",
            $params,
        ];
        yield 'doubled quote inside string' => [
            "SELECT 'it''s :notparam' FROM t WHERE id = :id",
            "SELECT 'it''s :notparam' FROM t WHERE id = :id_0",
            $params,
        ];
        yield 'backslash escaped quote inside string' => [
            "SELECT 'it\\'s :notparam' FROM t WHERE id = :id",
            "SELECT 'it\\'s :notparam' FROM t WHERE id = :id_0",
            $params,
        ];
        yield 'double quoted string' => [
            'SELECT ":notparam" FROM t WHERE id = :id',
            'SELECT ":notparam" FROM t WHERE id = :id_0',
            $params,
        ];
        yield 'backtick identifier' => [
            'SELECT `a:notparam` FROM t WHERE id = :id',
            'SELECT `a:notparam` FROM t WHERE id = :id_0',
            $params,
        ];
        yield 'line comment' => [
            "SELECT * FROM t -- :notparam\nWHERE id = :id",
            "SELECT * FROM t -- :notparam\nWHERE id = :id_0",
            $params,
        ];
        yield 'block comment' => [
            "SELECT * FROM t /* :notparam\n and :another */ WHERE id = :id",
            "SELECT * FROM t /* :notparam\n and :another */ WHERE id = :id_0",
            $params,
        ];
        yield 'assignment operator' => [
            'SELECT @a := 1 FROM t WHERE id = :id',
            'SELECT @a := 1 FROM t WHERE id = :id_0',
            $params,
        ];
        yield 'unterminated string is not a literal' => [
            "SELECT 'unterminated FROM t WHERE id = :id",
            "SELECT 'unterminated FROM t WHERE id = :id_0",
            $params,
        ];
    }

    /**
     * @covers ::getQueryAndData
     */
    public function testPlaceholderNamesSharingAPrefixAreCountedIndependently(): void
    {
        $queryBuilder = new QueryBuilder(
            'SELECT :id, :id_old, :id, :id_old, :id',
            ['id' => 1, 'id_old' => 2]
        );

        [$sql, $data] = $queryBuilder->getQueryAndData();

        $this->assertSame('SELECT :id_0, :id_old_0, :id_1, :id_old_1, :id_2', $sql);
        $this->assertSame([
            ':id_0'     => 1,
            ':id_old_0' => 2,
            ':id_1'     => 1,
            ':id_old_1' => 2,
            ':id_2'     => 1,
        ], $data);
    }

    /**
     * @covers ::getQueryAndData
     */
    public function testParameterKeysAreAcceptedWithOrWithoutColon(): void
    {
        $queryBuilder = new QueryBuilder('SELECT :a, :b', [':a' => 1, 'b' => 2]);

        [, $data] = $queryBuilder->getQueryAndData();

        $this->assertSame([':a_0' => 1, ':b_0' => 2], $data);
    }

    /**
     * @covers ::getQueryAndData
     */
    public function testUnusedParametersAreIgnored(): void
    {
        [$sql, $data] = (new QueryBuilder('SELECT :a', ['a' => 1, 'unused' => 2]))->getQueryAndData();

        $this->assertSame('SELECT :a_0', $sql);
        $this->assertSame([':a_0' => 1], $data);
    }

    /**
     * @covers ::getQueryAndData
     */
    public function testQueryWithoutPlaceholders(): void
    {
        $this->assertSame(['SELECT 1', []], (new QueryBuilder('SELECT 1'))->getQueryAndData());
    }

    /**
     * @covers ::getQueryAndData
     */
    public function testMissingDataIsReportedOncePerPlaceholderName(): void
    {
        $queryBuilder = new QueryBuilder('SELECT :a, :b, :a', ['b' => 1]);

        $this->expectException(RepositoryException::class);
        $this->expectExceptionCode(500);
        $this->expectExceptionMessage('Missing Data to complete query:'.PHP_EOL.':a');

        $queryBuilder->getQueryAndData();
    }

    /**
     * @covers ::getQueryAndData
     */
    public function testPositionalParametersAreRejected(): void
    {
        $queryBuilder = new QueryBuilder('SELECT * FROM t WHERE id = ?', [1]);

        $this->expectException(RepositoryException::class);
        $this->expectExceptionMessage('Only named parameters are supported');

        $queryBuilder->getQueryAndData();
    }

    /**
     * @covers ::getQueryAndData
     */
    public function testBackedEnumsAreConvertedToTheirValue(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Enums are supported since PHP 8.1');
        }

        [, $data] = (new QueryBuilder('SELECT :status', ['status' => TestStatusBackedIntEnum::ACTIVE]))->getQueryAndData();

        $this->assertSame([':status_0' => 1], $data);
    }
}
