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
 * Like real PDO drivers, reports the SQLSTATE as a string error code.
 */
class SqlStatePdoException extends \PDOException
{
    /**
     * @var int|string
     */
    protected $code = 'HY093';
}
