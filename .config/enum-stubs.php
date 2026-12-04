<?php
declare(strict_types=1);

namespace WebFu\SimpleRepository\Tests\Enums;

class TestStatusEnum
{
    public const RUNNING = 'running';
}

class TestStatusBackedStringEnum
{
    public const RUNNING = 'running';
}

class TestStatusBackedIntEnum
{
    public const INACTIVE = 0;
    public const ACTIVE = 1;
}

class TestStatusSwappedEnum
{
    public const A = 'B';
    public const B = 'A';
}
