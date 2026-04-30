<?php
/* For licensing terms, see /license.txt */

$cidReset = true;
require_once __DIR__.'/../inc/global.inc.php';

api_protect_admin_script(true);

require_once api_get_path(SYS_PLUGIN_PATH).'ai_evaluation/lib/AiEvaluationLib.php';
AiEvaluationLib::ensureLogTable();

$this_section = SECTION_PLATFORM_ADMIN;
$nameTools = 'AI Evaluation Log';
$interbreadcrumb[] = ['url' => 'index.php', 'name' => get_lang('PlatformAdmin')];

$table = Database::get_main_table(AiEvaluationLib::LOG_TABLE);
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = 20;

$keyword = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$statusFilter = isset($_GET['status']) ? trim((string) $_GET['status']) : '';
$dateFrom = isset($_GET['date_from']) ? trim((string) $_GET['date_from']) : '';
$dateTo = isset($_GET['date_to']) ? trim((string) $_GET['date_to']) : '';

$allowedStatuses = ['pending', 'completed', 'retry', 'error', 'flagged'];
$where = [];

if ('' !== $keyword) {
    $keywordEscaped = '%'.Database::escape_string($keyword).'%';
    $where[] = "(
        student_name LIKE '$keywordEscaped'
        OR teacher_name LIKE '$keywordEscaped'
        OR question_text LIKE '$keywordEscaped'
        OR answer_text LIKE '$keywordEscaped'
        OR ai_answer LIKE '$keywordEscaped'
        OR error_message LIKE '$keywordEscaped'
        OR provider LIKE '$keywordEscaped'
        OR model LIKE '$keywordEscaped'
        OR CAST(exe_id AS CHAR) LIKE '$keywordEscaped'
        OR CAST(question_id AS CHAR) LIKE '$keywordEscaped'
    )";
}

if (in_array($statusFilter, $allowedStatuses, true)) {
    $statusEscaped = Database::escape_string($statusFilter);
    $where[] = "status = '$statusEscaped'";
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $fromEscaped = Database::escape_string($dateFrom);
    $where[] = "DATE(created_at) >= '$fromEscaped'";
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $toEscaped = Database::escape_string($dateTo);
    $where[] = "DATE(created_at) <= '$toEscaped'";
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = ' WHERE '.implode(' AND ', $where);
}

$countRes = Database::query("SELECT COUNT(*) AS c FROM $table$whereSql");
$countRow = Database::fetch_array($countRes, 'ASSOC');
$totalRows = (int) ($countRow['c'] ?? 0);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$rowsRes = Database::query(
    "SELECT *
     FROM $table
    $whereSql
     ORDER BY id DESC
     LIMIT $offset, $perPage"
);
$rows = [];
while ($row = Database::fetch_array($rowsRes, 'ASSOC')) {
    $rows[] = $row;
}

function aiEvaluationLogFormatText(?string $value, int $length = 260): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '-';
    }

    if (mb_strlen($value) > $length) {
        $value = mb_substr($value, 0, $length) . '...';
    }

    return nl2br(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
}

function aiEvaluationLogStatusBadge(string $status): string
{
    $map = [
        'completed' => ['#2e7d32', 'Completed'],
        'error' => ['#c62828', 'Error'],
        'retry' => ['#ef6c00', 'Retry'],
        'pending' => ['#0277bd', 'Pending'],
        'running' => ['#1565c0', 'Running'],
        'flagged' => ['#6a1b9a', 'Flagged'],
    ];

    [$color, $label] = $map[$status] ?? ['#616161', ucfirst($status)];

    return '<span class="badge" style="display:inline-block;padding:4px 8px;border-radius:10px;background-color:'
        . $color
        . ';color:#fff;line-height:1.2;">'
        . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
        . '</span>';
}

function aiEvaluationLogFormatWib(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '-';
    }

    try {
        $dateTime = new DateTime($value, new DateTimeZone('UTC'));
        $dateTime->setTimezone(new DateTimeZone('Asia/Jakarta'));

        return htmlspecialchars($dateTime->format('Y-m-d H:i:s').' WIB', ENT_QUOTES, 'UTF-8');
    } catch (Exception $exception) {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

Display::display_header($nameTools);

echo '<div class="actions">';
echo Display::toolbarAction(
    'ai-evaluation-log-actions',
    [
        Display::url(
            Display::return_icon('back.png', get_lang('Back'), [], ICON_SIZE_SMALL),
            'index.php'
        ),
    ]
);
echo '</div>';

echo '<form id="ai-eval-log-filter-form" method="get" class="form-inline" style="margin-bottom:12px;">';
echo '<div class="form-group" style="margin-right:8px;">';
echo '<label for="ai-eval-log-q" style="display:block;font-weight:600;margin-bottom:4px;">Keyword</label>';
echo '<input type="text" id="ai-eval-log-q" class="form-control" name="q" title="Keyword" placeholder="Search student, teacher, question, answer" value="'.htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8').'" autocomplete="off">';
echo '</div>';

echo '<div class="form-group" style="margin-right:8px;">';
echo '<label for="ai-eval-log-status" style="display:block;font-weight:600;margin-bottom:4px;">Status</label>';
echo '<select id="ai-eval-log-status" name="status" class="form-control" title="Status">';
echo '<option value="">All status</option>';
foreach ($allowedStatuses as $statusOption) {
    $selected = $statusFilter === $statusOption ? ' selected' : '';
    echo '<option value="'.htmlspecialchars($statusOption, ENT_QUOTES, 'UTF-8').'"'.$selected.'>'
        .htmlspecialchars(ucfirst($statusOption), ENT_QUOTES, 'UTF-8')
        .'</option>';
}
echo '</select>';
echo '</div>';

echo '<div class="form-group" style="margin-right:8px;">';
echo '<label for="ai-eval-log-date-from" style="display:block;font-weight:600;margin-bottom:4px;">From Date</label>';
echo '<input type="date" id="ai-eval-log-date-from" class="form-control" name="date_from" value="'.htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8').'" title="From Date">';
echo '</div>';

echo '<div class="form-group" style="margin-right:8px;">';
echo '<label for="ai-eval-log-date-to" style="display:block;font-weight:600;margin-bottom:4px;">To Date</label>';
echo '<input type="date" id="ai-eval-log-date-to" class="form-control" name="date_to" value="'.htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8').'" title="To Date">';
echo '</div>';

echo '</form>';

echo '<p><strong>Total:</strong> '.(int) $totalRows.' log(s)</p>';

echo '<div class="table-responsive">';
echo '<table class="table table-striped table-hover">';
echo '<thead><tr>';
echo '<th style="width:60px;">No</th>';
echo '<th>Student</th>';
echo '<th>Teacher</th>';
echo '<th>Question</th>';
echo '<th>Answer</th>';
echo '<th style="width:150px;">Start Date</th>';
echo '<th style="width:150px;">End Date</th>';
echo '<th>AI Answer</th>';
echo '<th style="width:120px;">Provider</th>';
echo '<th style="width:170px;">Model</th>';
echo '<th style="width:110px;">Status</th>';
echo '<th>Error Message</th>';
echo '</tr></thead><tbody>';

if (empty($rows)) {
    echo '<tr><td colspan="12" class="text-center">No logs found.</td></tr>';
} else {
    foreach ($rows as $index => $row) {
        $rowNumber = $offset + $index + 1;
        $studentName = trim((string) ($row['student_name'] ?? '')) ?: 'Student #' . (int) $row['student_id'];
        $teacherName = trim((string) ($row['teacher_name'] ?? '')) ?: 'System';
        echo '<tr>';
        echo '<td>' . $rowNumber . '</td>';
        echo '<td>' . htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($teacherName, ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td style="min-width:240px;">' . aiEvaluationLogFormatText($row['question_text'] ?? '') . '</td>';
        echo '<td style="min-width:240px;">' . aiEvaluationLogFormatText($row['answer_text'] ?? '') . '</td>';
        echo '<td>' . aiEvaluationLogFormatWib($row['start_date'] ?? '') . '</td>';
        echo '<td>' . aiEvaluationLogFormatWib($row['end_date'] ?? '') . '</td>';
        echo '<td style="min-width:240px;">' . aiEvaluationLogFormatText($row['ai_answer'] ?? '') . '</td>';
        echo '<td>' . aiEvaluationLogFormatText($row['provider'] ?? '', 80) . '</td>';
        echo '<td>' . aiEvaluationLogFormatText($row['model'] ?? '', 120) . '</td>';
        echo '<td>' . aiEvaluationLogStatusBadge((string) ($row['status'] ?? '')) . '</td>';
        echo '<td style="min-width:220px;">' . aiEvaluationLogFormatText($row['error_message'] ?? '') . '</td>';
        echo '</tr>';
    }
}

echo '</tbody></table>';
echo '</div>';

if ($totalPages > 1) {
    $baseParams = $_GET;
    unset($baseParams['page']);
    $baseUrl = api_get_self();
    $buildUrl = function (int $targetPage) use ($baseUrl, $baseParams): string {
        $params = $baseParams;
        $params['page'] = $targetPage;

        return $baseUrl.'?'.http_build_query($params);
    };

    $startPage = max(1, $page - 2);
    $endPage = min($totalPages, $page + 2);

    echo '<nav aria-label="AI log pagination"><ul class="pagination">';
    echo '<li'.($page <= 1 ? ' class="disabled"' : '').'><a href="'.htmlspecialchars($buildUrl(max(1, $page - 1)), ENT_QUOTES, 'UTF-8').'">&laquo;</a></li>';
    for ($i = $startPage; $i <= $endPage; $i++) {
        $active = $i === $page ? ' class="active"' : '';
        echo '<li'.$active.'><a href="'.htmlspecialchars($buildUrl($i), ENT_QUOTES, 'UTF-8').'">'.$i.'</a></li>';
    }
    echo '<li'.($page >= $totalPages ? ' class="disabled"' : '').'><a href="'.htmlspecialchars($buildUrl(min($totalPages, $page + 1)), ENT_QUOTES, 'UTF-8').'">&raquo;</a></li>';
    echo '</ul></nav>';
}

echo '<script>
(function() {
    var form = document.getElementById("ai-eval-log-filter-form");
    if (!form) {
        return;
    }

    var searchInput = document.getElementById("ai-eval-log-q");
    var statusInput = document.getElementById("ai-eval-log-status");
    var dateFromInput = document.getElementById("ai-eval-log-date-from");
    var dateToInput = document.getElementById("ai-eval-log-date-to");
    var debounceTimer = null;

    function submitNow() {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }
        form.submit();
    }

    function submitDebounced() {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        debounceTimer = setTimeout(function() {
            form.submit();
        }, 500);
    }

    if (searchInput) {
        searchInput.addEventListener("input", submitDebounced);
    }

    if (statusInput) {
        statusInput.addEventListener("change", submitNow);
    }

    if (dateFromInput) {
        dateFromInput.addEventListener("change", submitNow);
    }

    if (dateToInput) {
        dateToInput.addEventListener("change", submitNow);
    }
})();
</script>';

Display::display_footer();
