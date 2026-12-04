<?php
declare(strict_types=1);

/**
 * Fails when the line coverage of a PHPUnit Clover report is below a threshold.
 *
 * Usage: php check-coverage.php <clover.xml> <minimum percentage>
 */

$file    = $argv[1] ?? '';
$minimum = $argv[2] ?? '';

if (!is_file($file) || !is_numeric($minimum)) {
    fwrite(STDERR, "Usage: php check-coverage.php <clover.xml> <minimum percentage>\n");
    exit(2);
}

$xml = simplexml_load_file($file);
if ($xml === false || !isset($xml->project->metrics)) {
    fwrite(STDERR, sprintf("Unable to read the coverage metrics from \"%s\".\n", $file));
    exit(2);
}

$statements = (int) $xml->project->metrics['statements'];
$covered    = (int) $xml->project->metrics['coveredstatements'];
$percentage = $statements > 0 ? $covered / $statements * 100 : 0.0;

echo sprintf("Line coverage: %.2f%% (%d/%d), minimum required: %s%%\n", $percentage, $covered, $statements, $minimum);

if ($percentage < (float) $minimum) {
    fwrite(STDERR, "The coverage is below the required threshold.\n");
    exit(1);
}
