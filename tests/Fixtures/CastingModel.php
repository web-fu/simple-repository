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

use WebFu\SimpleRepository\Model;

/**
 * Pairs of columns with and without an explicit type, to compare the explicit and the automatic casts.
 */
class CastingModel extends Model
{
    /**
     * @column(name="explicit_int", type="integer")
     */
    protected int $explicitInt;

    /**
     * @column(name="auto_int")
     */
    protected int $autoInt;

    /**
     * @column(name="explicit_float", type="float")
     */
    protected float $explicitFloat;

    /**
     * @column(name="auto_float")
     */
    protected float $autoFloat;

    /**
     * @column(name="explicit_bool", type="boolean")
     */
    protected bool $explicitBool;

    /**
     * @column(name="auto_bool")
     */
    protected bool $autoBool;

    /**
     * @column(name="explicit_datetime", type="datetime")
     */
    protected \DateTime $explicitDatetime;

    /**
     * @column(name="auto_datetime")
     */
    protected \DateTime $autoDatetime;

    /**
     * @column(name="explicit_datetime_immutable", type="datetime_immutable")
     */
    protected \DateTimeImmutable $explicitDatetimeImmutable;

    /**
     * @column(name="auto_datetime_immutable")
     */
    protected \DateTimeImmutable $autoDatetimeImmutable;
}
