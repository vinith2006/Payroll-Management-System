<?php
require_once __DIR__ . '/dsl_evaluator.php';

$context = [
    'hours' => 45,
    'rate' => 250
];

$expr = 'dsl:overtime = max(0, hours - 40) * rate;';
try {
    $res = evaluate_dsl($expr, $context);
    echo "DSL result:\n";
    print_r($res);
} catch (Throwable $t) {
    echo "DSL error: " . $t->getMessage() . "\n";
}
