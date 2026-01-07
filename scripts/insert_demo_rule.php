<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
try {
    $expr = "return (isset(\$context['hours']) && \$context['hours'] > 40) ? ['overtime' => (\$context['hours'] - 40) * \$context['rate']] : [];";
    $stmt = $db->prepare('INSERT INTO rules (name, description, expression, precedence, enabled) VALUES (:name, :desc, :expr, :prec, 1)');
    $stmt->execute([
        ':name' => 'Overtime Pay',
        ':desc' => 'Pay overtime for hours over 40',
        ':expr' => $expr,
        ':prec' => 50
    ]);
    echo "Demo rule inserted.\n";
} catch (PDOException $e) {
    echo "Error inserting demo rule: " . $e->getMessage() . "\n";
}
