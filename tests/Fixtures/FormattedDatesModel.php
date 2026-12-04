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
 * Date columns whose format is also used to parse the incoming values.
 */
class FormattedDatesModel extends Model
{
    /**
     * @column(name="explicit", type="datetime", format="d/m/Y")
     */
    protected \DateTime $explicit;

    /**
     * @column(name="immutable", type="datetime_immutable", format="d/m/Y")
     */
    protected \DateTimeImmutable $immutable;

    /**
     * @column(name="auto", format="d/m/Y H:i")
     */
    protected \DateTime $auto;

    /**
     * @column(name="auto_immutable", format="d/m/Y")
     */
    protected \DateTimeImmutable $autoImmutable;

    /**
     * @column(name="fallback", type="datetime", format="Y-m-d")
     */
    protected \DateTime $fallback;

    public function getExplicit(): \DateTime
    {
        return $this->explicit;
    }

    public function getImmutable(): \DateTimeImmutable
    {
        return $this->immutable;
    }

    public function getAuto(): \DateTime
    {
        return $this->auto;
    }

    public function getAutoImmutable(): \DateTimeImmutable
    {
        return $this->autoImmutable;
    }

    public function getFallback(): \DateTime
    {
        return $this->fallback;
    }
}
