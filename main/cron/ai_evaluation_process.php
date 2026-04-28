<?php
/* For licensing terms, see /license.txt */
// Cron script: processes queued AI evaluations.
// Suggested execution: every 2-5 minutes.

require_once __DIR__.'/../inc/global.inc.php';
require_once api_get_path(SYS_PLUGIN_PATH).'ai_evaluation/lib/AiEvaluationLib.php';

// Simple CLI args parsing (php main/cron/ai_evaluation_process.php --verbose | --status)
$cliArgs = [];
if (PHP_SAPI === 'cli' && isset($argv)) {
    foreach ($argv as $a) {
        if (strpos($a, '--') === 0) { $cliArgs[$a] = true; }
    }
}
$forceVerbose = isset($cliArgs['--verbose']) || isset($cliArgs['--status']);

$cfg = api_get_configuration_value('ai_evaluation');
if (empty($cfg['enabled'])) {
    if (PHP_SAPI === 'cli') {
        echo "AI evaluation disabled.\n";
    } elseif (api_is_platform_admin()) {
        echo "AI evaluation disabled.\n";
    }
    exit;
}

@ignore_user_abort(true);
if (function_exists('session_status') && PHP_SESSION_ACTIVE === session_status()) {
    @session_write_close();
}
@set_time_limit(0);

AiEvaluationLib::ensureTable();
$tbl = Database::get_main_table(AiEvaluationLib::TABLE);

if (isset($cliArgs['--status'])) {
    $counts = Database::query("SELECT status, COUNT(*) c FROM $tbl GROUP BY status");
    $summary = [];
    while ($row = Database::fetch_array($counts, 'ASSOC')) { $summary[] = $row['status'].': '.$row['c']; }
    echo 'Queue status => '.(empty($summary)?'empty':implode(', ', $summary))."\n";
    if (!isset($cliArgs['--verbose'])) { exit; }
}

$processed = 0;

// Optional debug diagnostics
if (isset($cliArgs['--debug'])) {
    echo "Debug: Loaded AI config:\n";
    print_r($cfg);
    $pendingRowsRes = Database::query("SELECT id, exe_id, question_id, status, requested_at FROM $tbl WHERE status='pending' ORDER BY requested_at ASC LIMIT 10");
    $rows = [];
    while ($r = Database::fetch_array($pendingRowsRes, 'ASSOC')) { $rows[] = $r; }
    echo 'Debug: Pending rows snapshot: '.(empty($rows)?'none':json_encode($rows))."\n";
}
while (true) {
    $r = AiEvaluationLib::processOne();
    if (!$r) {
        break;
    }
    $processed++;
}
$pending = Database::select('COUNT(*) AS c', $tbl, ['where' => ['status = ?' => ['pending']]]);
$pendingCount = $pending ? (int)$pending[0]['c'] : 0;
if (PHP_SAPI === 'cli' || api_is_platform_admin() || $forceVerbose) {
    if ($processed) {
        echo "Processed $processed item(s). Pending left: $pendingCount\n";
    } else {
        echo "Processed 0 item(s). Pending: $pendingCount\n";
    }
}

if (isset($cliArgs['--debug'])) {
    // Show first row raw after processing attempt for deeper inspection.
    $one = Database::query("SELECT * FROM $tbl ORDER BY id ASC LIMIT 1");
    if (Database::num_rows($one)) {
        $data = Database::fetch_array($one, 'ASSOC');
        echo 'Debug: First queue row after run: '.json_encode($data)."\n";
    }
}
