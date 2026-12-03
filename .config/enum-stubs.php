<?php
declare(strict_types=1);

namespace WebFu\SimpleRepository\Tests\Enums;

class TestStatusEnum
{
    public const RUNNING = 'RUNNING';
}

class TestStatusBackedStringEnum
{
    public const RUNNING = 'RUNNING';
}

class TestStatusBackedIntEnum
{
    public const INACTIVE = 0;
    public const ACTIVE = 1;
}
