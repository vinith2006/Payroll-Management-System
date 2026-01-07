<?php
// Very small DSL evaluator for payroll rule expressions.
// Syntax: multiple statements separated by semicolon. Each statement is an assignment:
//   key = expression;
// Expressions support numbers, variables (letters and underscores), + - * /, parentheses, commas,
// and functions: max(a,b), min(a,b).

function tokenize($s) {
    $s = trim($s);
    $len = strlen($s);
    $i = 0;
    $tokens = [];
    while ($i < $len) {
        $c = $s[$i];
        if (ctype_space($c)) { $i++; continue; }
        if (ctype_digit($c) || ($c === '.' && $i+1<$len && ctype_digit($s[$i+1]))) {
            $num='';
            while ($i<$len && (ctype_digit($s[$i]) || $s[$i]==='.')) { $num.=$s[$i++]; }
            $tokens[] = ['type'=>'number','value'=>floatval($num)];
            continue;
        }
        if (ctype_alpha($c) || $c === '_') {
            $id='';
            while ($i<$len && (ctype_alnum($s[$i]) || $s[$i]=='_')) { $id.=$s[$i++]; }
            $tokens[] = ['type'=>'ident','value'=>$id];
            continue;
        }
        // operators and punctuation
        if (strpos('+-*/(),=;', $c) !== false) {
            $tokens[] = ['type'=>'symbol','value'=>$c];
            $i++; continue;
        }
        throw new Exception('Unexpected character in DSL: ' . $c);
    }
    return $tokens;
}

function shunting_yard($tokens) {
    $output = [];
    $opstack = [];
    $precedence = ['+'=>1,'-'=>1,'*'=>2,'/'=>2];
    $i = 0; $n = count($tokens);
    while ($i < $n) {
        $t = $tokens[$i];
        if ($t['type']==='number' || $t['type']==='ident') {
            $output[] = $t;
        } elseif ($t['type']==='symbol') {
            $v = $t['value'];
            if ($v === ',') {
                // function arg separator: pop until '('
                while (!empty($opstack) && end($opstack)['value'] !== '(') {
                    $output[] = array_pop($opstack);
                }
                if (empty($opstack)) throw new Exception('Misplaced comma');
            } elseif (in_array($v, ['+','-','*','/'])) {
                while (!empty($opstack)) {
                    $top = end($opstack);
                    if ($top['type']==='symbol' && isset($precedence[$top['value']]) && $precedence[$top['value']] >= $precedence[$v]) {
                        $output[] = array_pop($opstack);
                    } else break;
                }
                $opstack[] = $t;
            } elseif ($v === '(') {
                // check if previous token was ident => function
                $prev = $i>0 ? $tokens[$i-1] : null;
                if ($prev && $prev['type']==='ident') {
                    // mark function by pushing ident as a function token
                    $opstack[] = ['type'=>'func','value'=>$prev['value']];
                    // also push a marker for '('
                    $opstack[] = ['type'=>'symbol','value'=>'('];
                    // remove last output ident (function name) if present
                    if (!empty($output) && end($output)['type']==='ident' && end($output)['value']===$prev['value']) {
                        array_pop($output);
                    }
                } else {
                    $opstack[] = $t;
                }
            } elseif ($v === ')') {
                while (!empty($opstack) && end($opstack)['value'] !== '(') {
                    $output[] = array_pop($opstack);
                }
                if (empty($opstack)) throw new Exception('Mismatched parentheses');
                array_pop($opstack); // pop '('
                // if function on top, pop it to output as function call marker
                if (!empty($opstack) && end($opstack)['type']==='func') {
                    $output[] = array_pop($opstack);
                }
            } elseif ($v === '=') {
                // assignment handled outside (we don't push '=')
                $output[] = $t;
            } elseif ($v === ';') {
                // statement end marker
                // ignore here
            } else {
                throw new Exception('Unsupported symbol: ' . $v);
            }
        }
        $i++;
    }
    while (!empty($opstack)) { $t = array_pop($opstack); if ($t['value']=='(') throw new Exception('Mismatched parentheses'); $output[] = $t; }
    return $output;
}

function eval_rpn($rpn, $context) {
    $stack = [];
    foreach ($rpn as $token) {
        if ($token['type']==='number') { $stack[] = $token['value']; }
        elseif ($token['type']==='ident') {
            $name = $token['value'];
            // variables from context
            if (array_key_exists($name, $context)) { $stack[] = $context[$name]; }
            else { $stack[] = 0; }
        } elseif ($token['type']==='symbol' && in_array($token['value'], ['+','-','*','/'])) {
            $b = array_pop($stack); $a = array_pop($stack);
            switch ($token['value']) {
                case '+': $stack[] = $a + $b; break;
                case '-': $stack[] = $a - $b; break;
                case '*': $stack[] = $a * $b; break;
                case '/': $stack[] = $b == 0 ? 0 : $a / $b; break;
            }
            } elseif ($token['type']==='func') {
                $func = strtolower($token['value']);
                // Handle common functions with appropriate arity
                if (in_array($func, ['max','min'])) {
                    $b = array_pop($stack); $a = array_pop($stack);
                    if ($func === 'max') $stack[] = max($a,$b);
                    else $stack[] = min($a,$b);
                } elseif (in_array($func, ['round','ceil','floor','abs'])) {
                    $a = array_pop($stack);
                    switch ($func) {
                        case 'round': $stack[] = round($a); break;
                        case 'ceil': $stack[] = ceil($a); break;
                        case 'floor': $stack[] = floor($a); break;
                        case 'abs': $stack[] = abs($a); break;
                    }
                } else {
                    throw new Exception('Unsupported function: ' . $func);
                }
        } else {
            // ignore other tokens
        }
    }
    return end($stack);
}

function evaluate_dsl($expr_str, $context) {
    // expr_str may contain leading 'dsl:' prefix
    if (stripos($expr_str, 'dsl:') === 0) $expr_str = substr($expr_str, 4);
    $stmts = explode(';', $expr_str);
    $results = [];
    foreach ($stmts as $s) {
        $s = trim($s);
        if ($s === '') continue;
        // expect assignment: key = expression
        $parts = explode('=', $s, 2);
        if (count($parts) !== 2) throw new Exception('Invalid assignment in DSL: ' . $s);
        $lhs = trim($parts[0]);
        $rhs = trim($parts[1]);
        $tokens = tokenize($rhs);
        $rpn = shunting_yard($tokens);
        $val = eval_rpn($rpn, $context);
        $results[$lhs] = $val;
    }
    return $results;
}
