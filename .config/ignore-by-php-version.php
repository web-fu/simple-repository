<?php declare(strict_types = 1);

$includes = [];
if (PHP_VERSION_ID < 80000) {
    $includes[] = __DIR__ . '/reflection-property-getAttributes.neon';
}
if (PHP_VERSION_ID < 80100) {
    $includes[] = __DIR__ . '/enum.neon';
}

$config = [];
$config['includes'] = $includes;
$config['parameters']['phpVersion'] = PHP_VERSION_ID;

return $config;
