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

$countRes = Database::query("SELECT COUNT(*) AS c FROM $table");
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
        'completed' => ['success', 'Completed'],
        'error' => ['danger', 'Error'],
        'retry' => ['warning', 'Retry'],
        'pending' => ['info', 'Pending'],
        'running' => ['primary', 'Running'],
    ];

    [$class, $label] = $map[$status] ?? ['default', ucfirst($status)];

    return '<span class="badge badge-' . $class . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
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
echo '<th style="width:110px;">Status</th>';
echo '<th>Error Message</th>';
echo '</tr></thead><tbody>';

if (empty($rows)) {
    echo '<tr><td colspan="10" class="text-center">No logs found.</td></tr>';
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
        echo '<td>' . htmlspecialchars((string) ($row['start_date'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars((string) ($row['end_date'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td style="min-width:240px;">' . aiEvaluationLogFormatText($row['ai_answer'] ?? '') . '</td>';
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

Display::display_footer();
