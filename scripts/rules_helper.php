<?php
// Helper to evaluate enabled payroll rules against a given $context array.
// Uses a basic blacklist to avoid obviously dangerous code. This is NOT a perfect sandbox.
function evaluate_rules_for_context(PDO $db, array $context) {
    $results = [];
    $rules = $db->query("SELECT * FROM rules WHERE enabled = 1 ORDER BY precedence ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $blacklist = ['exec','system','shell_exec','passthru','proc_open','popen','curl_exec','curl_multi_exec','fopen','fwrite','fclose','file_put_contents','unlink','`','eval','assert','base64_decode'];
    foreach ($rules as $rule) {
        $expr = $rule['expression'];
        $unsafe = false;
        foreach ($blacklist as $bad) {
            if (stripos($expr, $bad) !== false) { $unsafe = true; break; }
        }
        if ($unsafe) {
            $results[] = ['rule'=>$rule['name'],'rule_id'=>$rule['id'],'ok'=>false,'error'=>'Expression contains unsafe function'];
            continue;
        }
        // If rule expression is in our DSL (prefix 'dsl:'), evaluate using the safe DSL evaluator.
        if (stripos(trim($expr), 'dsl:') === 0) {
            require_once __DIR__ . '/dsl_evaluator.php';
            try {
                $res = evaluate_dsl($expr, $context);
                if (!is_array($res)) {
                    $results[] = ['rule'=>$rule['name'],'rule_id'=>$rule['id'],'ok'=>false,'error'=>'DSL did not return an array'];
                } else {
                    $results[] = ['rule'=>$rule['name'],'rule_id'=>$rule['id'],'ok'=>true,'result'=>$res];
                }
            } catch (Throwable $t) {
                $results[] = ['rule'=>$rule['name'],'ok'=>false,'error'=>$t->getMessage()];
            }
            continue;
        }

        // Fallback: legacy PHP expression (evaluated in a closure). Keep blacklist check above.
        try {
            $code = "return (function(\$context) {\n    " . $expr . "\n})(\$context);";
            $res = eval($code);
            if (!is_array($res)) {
                $results[] = ['rule'=>$rule['name'],'rule_id'=>$rule['id'],'ok'=>false,'error'=>'Expression did not return an array'];
            } else {
                $results[] = ['rule'=>$rule['name'],'rule_id'=>$rule['id'],'ok'=>true,'result'=>$res];
            }
        } catch (Throwable $t) {
            $results[] = ['rule'=>$rule['name'],'ok'=>false,'error'=>$t->getMessage()];
        }
    }
    return $results;
}
