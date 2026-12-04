<?php

namespace WebFu\SimpleRepository\Tests\Enums;

/**
 * Case names and backed values are swapped on purpose.
 */
enum TestStatusSwappedEnum: string
{
    case A = 'B';
    case B = 'A';
}
