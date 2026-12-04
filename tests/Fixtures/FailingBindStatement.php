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

namespace WebFu\SimpleRepository\Tests\Fixtures;

/**
 * A statement whose bindValue() always fails, either throwing a PDOException
 * with a SQLSTATE (string) code or returning false, depending on $throw.
 */
class FailingBindStatement extends \PDOStatement
{
    public static bool $throw = true;

    /**
     * @param int|string $param
     * @param mixed $value
     * @param int $type
     */
    #[\ReturnTypeWillChange]
    public function bindValue($param, $value, $type = \PDO::PARAM_STR)
    {
        if (self::$throw) {
            throw new SqlStatePdoException('Invalid parameter number');
        }

        return false;
    }
}
