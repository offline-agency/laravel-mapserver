<?php

declare(strict_types=1);

/*
 * Exact line-coverage gate on a Clover report, independent of the percentage
 * that Pest prints (which is rounded).
 *
 * Fails unless:
 *  - every PHP file under the source directory is present in the report;
 *  - the project has statements > 0;
 *  - coveredstatements === statements, for the project and for every file.
 *
 * Usage: php scripts/ci/check-clover.php build/coverage/clover.xml src
 */

[$script, $cloverPath, $sourceDir] = $argv + [null, null, null];

if (! is_string($cloverPath) || ! is_string($sourceDir) || ! is_file($cloverPath) || ! is_dir($sourceDir)) {
    fwrite(STDERR, "Usage: php {$script} <clover.xml> <source-dir>\n");
    exit(2);
}

$xml = simplexml_load_file($cloverPath);
if ($xml === false) {
    fwrite(STDERR, "Cannot parse {$cloverPath}\n");
    exit(2);
}

$sourceRoot = realpath($sourceDir);
$expected = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sourceRoot, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if ($file->getExtension() === 'php') {
        $expected[$file->getRealPath()] = true;
    }
}
ksort($expected);

$failures = [];
$reported = [];
foreach ($xml->xpath('//file') as $file) {
    $path = realpath((string) $file['name']) ?: (string) $file['name'];
    $metrics = $file->metrics;
    $statements = (int) $metrics['statements'];
    $covered = (int) $metrics['coveredstatements'];
    $reported[$path] = [$statements, $covered];

    if ($covered !== $statements) {
        $missing = [];
        foreach ($file->line as $line) {
            if ((string) $line['type'] === 'stmt' && (int) $line['count'] === 0) {
                $missing[] = (int) $line['num'];
            }
        }
        $failures[] = sprintf('%s: %d/%d statements covered, uncovered lines %s', $path, $covered, $statements, implode(',', $missing));
    }
}

foreach (array_keys($expected) as $path) {
    if (! isset($reported[$path])) {
        $failures[] = "{$path}: missing from the Clover report";
    }
}

$project = $xml->project->metrics;
$statements = (int) $project['statements'];
$covered = (int) $project['coveredstatements'];

printf("Clover project metrics: files=%d statements=%d coveredstatements=%d\n", (int) $project['files'], $statements, $covered);
printf("PHP files under %s: %d, reported: %d\n", $sourceDir, count($expected), count(array_intersect_key($reported, $expected)));

if ($statements <= 0) {
    $failures[] = 'the project reports no statements';
}
if ($covered !== $statements) {
    $failures[] = sprintf('project: %d/%d statements covered', $covered, $statements);
}

if ($failures !== []) {
    fwrite(STDERR, "Line coverage is not exactly 100%:\n - ".implode("\n - ", $failures)."\n");
    exit(1);
}

echo "OK: coveredstatements == statements ({$statements}) and every source file is measured.\n";
