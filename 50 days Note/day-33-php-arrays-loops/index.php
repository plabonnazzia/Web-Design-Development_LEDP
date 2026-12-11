<?php
/**
 * Day 33 - arrays, conditions, loops, functions, date/time.
 * Run: php -S localhost:8000
 */

header('Content-Type: text/html; charset=utf-8');
date_default_timezone_set('Asia/Dhaka'); // "today" must match the course's timezone

// Small helper: escape anything we print (XSS habit from day 32)
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Small helper: render a table from rows
function table(string $caption, array $headers, array $rows): string
{
    $html = '<table><caption>' . e($caption) . '</caption>';
    $html .= '<tr>';
    foreach ($headers as $h) {
        $html .= '<th>' . e($h) . '</th>';
    }
    $html .= '</tr>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($row as $cell) {
            $html .= '<td>' . e((string) $cell) . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</table>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Day 33 - PHP arrays, loops, functions, dates</title>
  <style>
    body { font-family: system-ui, "Segoe UI", Arial, sans-serif; line-height: 1.6;
           max-width: 900px; margin: 0 auto; padding: 16px; color: #1b1b1b; }
    h2 { color: #0b3d91; border-bottom: 1px solid #e3e8ef; padding-bottom: 4px; }
    code { background: #0f172a; color: #d1fae5; padding: 1px 6px; border-radius: 6px;
           font-family: Consolas, monospace; font-size: 0.9em; }
    table { border-collapse: collapse; width: 100%; margin: 8px 0; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 10px; text-align: left; font-size: 0.93rem; }
    th { background: #0b3d91; color: #fff; }
    caption { caption-side: top; text-align: left; color: #64748b; font-size: 0.88rem; }
    .out { background: #eef4ff; border-left: 4px solid #2563eb; padding: 8px 12px; margin: 6px 0; }
    .muted { color: #64748b; font-size: 0.9rem; }
    pre { background: #0f172a; color: #d1fae5; padding: 10px; border-radius: 6px;
          overflow-x: auto; font-size: 0.88rem; }
  </style>
</head>
<body>

<h1>Day 33 — Arrays, conditions, loops, functions, dates</h1>

<?php
// ==================================================================
// 1. ARRAYS
// ==================================================================
echo '<h2>1. Arrays</h2>';

// Indexed array (list)
$courses = ['Web Design', 'Graphic Design', 'WordPress'];
echo '<div class="out"><code>$courses[0]</code> = ' . e($courses[0])
   . ' · <code>count($courses)</code> = ' . count($courses) . '</div>';

// Associative array (dictionary)
$course = [
    'title' => 'Web Design Professional',
    'days'  => 50,
    'fee'   => 15000, // dummy figure
];
echo '<div class="out"><code>$course["title"]</code> = ' . e($course['title'])
   . ' · <code>$course["days"]</code> = ' . $course['days'] . '</div>';

// Useful array functions
array_push($courses, 'Freelancing');
$hasWp    = in_array('WordPress', $courses, true); // strict search
$keys     = array_keys($course);
$fees     = [5000, 10000, 15000];
$feeSum   = array_sum($fees);
$filtered = array_filter([0, 15, -3, 42], fn($n) => $n > 0);

echo table(
    'Array functions (demo values)',
    ['Function', 'Result'],
    [
        ['array_push + count', implode(', ', $courses) . ' (' . count($courses) . ')'],
        ['in_array(..., true)', $hasWp ? 'true' : 'false'],
        ['array_keys($course)', implode(', ', $keys)],
        ['array_sum($fees)', number_format($feeSum, 0)],
        ['array_filter(>0)', implode(', ', $filtered)],
        ['sort() on a copy', implode(', ', (function () {
            $n = [3, 1, 2];
            sort($n);
            return $n;
        })())],
    ]
);

// ==================================================================
// 2. CONDITIONS
// ==================================================================
echo '<h2>2. Conditions</h2>';

$mark = 74;

if ($mark >= 90) {
    $grade = 'A+';
} elseif ($mark >= 80) {
    $grade = 'A';
} elseif ($mark >= 70) {
    $grade = 'B';
} elseif ($mark >= 40) {
    $grade = 'C';
} else {
    $grade = 'F';
}

// Ternary + strict comparison
$status = ($mark >= 40) ? 'PASS' : 'FAIL';

// switch on a string
$mode = 'offline';
switch ($mode) {
    case 'online':
        $modeLabel = 'Live classes';
        break;
    case 'offline':
        $modeLabel = 'Lab room';
        break;
    default:
        $modeLabel = 'Unknown';
}

echo table(
    'Condition results for $mark = 74',
    ['Check', 'Result'],
    [
        ['if/elseif chain', 'Grade ' . $grade],
        ['ternary >= 40', $status],
        ['switch($mode)', $mode . ' → ' . $modeLabel],
        ['"74" === 74', ('74' === 74) ? 'false (strict, types differ)' : 'true'],
        ['"74" == 74', ('74' == 74) ? 'true (loose, coerces)' : 'false'],
    ]
);

// ==================================================================
// 3. LOOPS
// ==================================================================
echo '<h2>3. Loops</h2>';

// for: counted loop
$table3 = '';
for ($i = 1; $i <= 5; $i++) {
    $table3 .= '3×' . $i . '=' . (3 * $i) . '  ';
}

// while: runs while the condition holds
$remaining = 3;
$steps = [];
while ($remaining > 0) {
    $steps[] = 'tick ' . $remaining;
    $remaining--;
}

// do…while: guaranteed single run
$first = true;
$once = 0;
do {
    $once++;
} while (false);

// foreach: the idiomatic list loop
$labels = [];
foreach ($courses as $index => $name) {
    $labels[] = ($index + 1) . '. ' . $name;
}

echo '<div class="out"><strong>for:</strong> ' . e($table3) . '</div>';
echo '<div class="out"><strong>while:</strong> ' . e(implode(' | ', $steps)) . '</div>';
echo '<div class="out"><strong>do…while (body ran):</strong> ' . $once . ' time(s)</div>';
echo '<div class="out"><strong>foreach:</strong> ' . e(implode(' · ', $labels)) . '</div>';

// ==================================================================
// 4. FUNCTIONS
// ==================================================================
echo '<h2>4. Functions</h2>';

// Declaration with default parameter + return value
function fee_after_discount(float $fee, float $percent = 10): float
{
    return round($fee * (100 - $percent) / 100, 2);
}

// Closure (anonymous function) — day 21's callback idea in PHP
$names = ['rahim', 'fatema', 'sabbir'];
$upper = array_map(fn($n) => strtoupper($n), $names);

echo table(
    'Functions',
    ['Example', 'Result'],
    [
        ['fee_after_discount(15000)', number_format(fee_after_discount(15000), 2)],
        ['fee_after_discount(15000, 25)', number_format(fee_after_discount(15000, 25), 2)],
        ['array_map(fn strtoupper)', implode(', ', $upper)],
        ['no return statement', var_export(strlen_ignore(), true) . ' (implicit null)'],
    ]
);

function strlen_ignore(): void
{
    // Intentionally returns nothing: PHP gives NULL (shown above)
}

// ==================================================================
// 5. DATE & TIME  (tools the NEW-badge rule needs)
// ==================================================================
echo '<h2>5. Date &amp; time</h2>';

$now       = new DateTime();
$today     = date('Y-m-d');                       // canonical storage format
$sevenAgo  = date('Y-m-d', strtotime('-7 days')); // relative strings parse in English
$nextWeek  = (new DateTime('+7 days'))->format('Y-m-d');
$timestamp = strtotime('2020-01-15');             // course demo start date
$daysSince = (int) ((time() - $timestamp) / 86400);

// The 7-day rule in PHP — identical logic to day 30's JavaScript
function is_within_7_days(string $date, string $today): bool
{
    $d = strtotime($date);
    $t = strtotime($today);
    return $d !== false && $t !== false && $d <= $t && ($t - $d) <= 7 * 86400;
}

echo table(
    'Date toolbox',
    ['Expression', 'Result'],
    [
        ["date('Y-m-d')", $today],
        ["date('Y-m-d', strtotime('-7 days'))", $sevenAgo],
        ["(new DateTime('+7 days'))->format()", $nextWeek],
        ['$now->format("d M Y H:i")', $now->format('d M Y H:i')],
        ['days since 2020-01-15 (demo)', $daysSince],
        ['is_within_7_days("-2 days", today)', is_within_7_days(date('Y-m-d', strtotime('-2 days')), $today) ? 'true' : 'false'],
        ['is_within_7_days("-30 days", today)', is_within_7_days(date('Y-m-d', strtotime('-30 days')), $today) ? 'true' : 'false'],
    ]
);

echo '<p class="muted">Day 33 — next: forms, validation and sessions.</p>';
?>

</body>
</html>
