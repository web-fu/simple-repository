<?php
declare(strict_types=1);

/**
 * Stubs for PHPStan only, loaded on PHP < 8.1 (see enum.neon): enums do not exist there,
 * so the test enums are replaced by classes with the same constants.
 */

namespace {
    /**
     * @property-read string $name
     */
    interface UnitEnum
    {
        /**
         * @return list<static>
         */
        public static function cases();
    }

    /**
     * @property-read int|string $value
     */
    interface BackedEnum extends UnitEnum
    {
        /**
         * @param int|string $value
         *
         * @return static
         */
        public static function from($value);

        /**
         * @param int|string $value
         *
         * @return static|null
         */
        public static function tryFrom($value);
    }
}

namespace WebFu\SimpleRepository\Tests\Enums {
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
}
