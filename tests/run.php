<?php
// Runs every test file. Exits non-zero if anything fails.
require __DIR__ . '/harness.php';

foreach (glob(__DIR__ . '/*_test.php') as $file) {
    // Separate processes: each app's tests define helpers with the same names.
    passthru(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg(
        'require ' . var_export($file, true) . '; echo "  $passes passed, $failures failed\n"; exit($failures ? 1 : 0);'
    ), $code);
    $failures += $code === 0 ? 0 : 1;
}

echo $failures ? "\nFAILED\n" : "\nAll tests passed\n";
exit($failures ? 1 : 0);
