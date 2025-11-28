<?php

/* See license terms in /license.txt */

require_once __DIR__.'/../inc/global.inc.php';

$this_section = SECTION_COURSES;

api_protect_course_script(true, false, true);

$showPage = false;

if (api_is_platform_admin() || api_is_course_admin() ||
    api_is_course_tutor() || api_is_session_general_coach() || api_is_allowed_to_edit(null, true)
) {
    $showPage = true;
}

if (!$showPage) {
    api_not_allowed(true);
}

$exportXls = isset($_GET['export_xls']) && !empty($_GET['export_xls']) ? (int) $_GET['export_xls'] : 0;
$exerciseId = isset($_GET['exerciseId']) && !empty($_GET['exerciseId']) ? (int) $_GET['exerciseId'] : 0;
$page = isset($_GET['page']) && !empty($_GET['page']) ? (int) $_GET['page'] : 1;
$objExercise = new Exercise();
$result = $objExercise->read($exerciseId);

if (!$result) {
    api_not_allowed(true);
}

$sessionId = api_get_session_id();
$courseCode = api_get_course_id();
$courseId = api_get_course_int_id();

if (empty($sessionId)) {
    $students = CourseManager::get_student_list_from_course_code($courseCode, false);
} else {
    $students = CourseManager::get_student_list_from_course_code($courseCode, true, $sessionId);
}
$count_students = count($students);
$questionList = $objExercise->getQuestionForTeacher(0, $objExercise->getQuestionCount());

/**
 * Get bar chart data for autograding questions
 */
function getAutogradingQuestionStats($questionList, $exerciseId, $courseId, $sessionId) {
    $autogradingTypes = [
        UNIQUE_ANSWER, MULTIPLE_ANSWER, FILL_IN_BLANKS, MATCHING, DRAGGABLE, 
        MULTIPLE_ANSWER_TRUE_FALSE, HOT_SPOT_ORDER, HOT_SPOT_DELINEATION,
        UNIQUE_ANSWER_NO_OPTION, MULTIPLE_ANSWER_COMBINATION, HOT_SPOT,
        CALCULATED_ANSWER, UNIQUE_ANSWER_IMAGE
    ];
    
    $chartData = [];
    $questionLabels = [];
    $trackExercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
    $trackAttempts = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
    $questionTable = Database::get_course_table(TABLE_QUIZ_QUESTION);
    
    $sessionCondition = '';
    if (!empty($sessionId)) {
        $sessionCondition = " AND te.session_id = $sessionId ";
    }
    
    $questionNum = 0;
    foreach ($questionList as $questionId) {
        $questionObj = Question::read($questionId);
        $questionNum++;
        
        // Only process autograding question types for chart
        if (!in_array($questionObj->type, $autogradingTypes)) {
            continue;
        }
        
        // Use original question number (keep the actual position)
        $questionLabels[] = 'Q' . $questionNum;
        
        // Count correct answers (where marks equals weighting)
        $sql = "SELECT COUNT(DISTINCT te.exe_user_id) as count
                FROM $trackExercises te
                INNER JOIN $trackAttempts ta ON (te.exe_id = ta.exe_id)
                WHERE te.exe_exo_id = $exerciseId 
                AND ta.question_id = $questionId
                AND te.c_id = $courseId
                AND te.status = ''
                AND ta.marks = (SELECT ponderation FROM $questionTable WHERE iid = $questionId AND c_id = $courseId)
                $sessionCondition";
        $result = Database::query($sql);
        $correctCount = Database::result($result, 0, 'count');
        
        // Count wrong answers (where marks < weighting)
        $sql = "SELECT COUNT(DISTINCT te.exe_user_id) as count
                FROM $trackExercises te
                INNER JOIN $trackAttempts ta ON (te.exe_id = ta.exe_id)
                WHERE te.exe_exo_id = $exerciseId 
                AND ta.question_id = $questionId
                AND te.c_id = $courseId
                AND te.status = ''
                AND ta.marks < (SELECT ponderation FROM $questionTable WHERE iid = $questionId AND c_id = $courseId)
                $sessionCondition";
        $result = Database::query($sql);
        $wrongCount = Database::result($result, 0, 'count');
        
        $chartData[] = [
            'correct' => (int) $correctCount,
            'wrong' => (int) $wrongCount,
        ];
    }
    
    return ['labels' => $questionLabels, 'data' => $chartData];
}

/**
 * Get detailed statistics for all questions (for table display)
 */
function getAllQuestionStats($questionList, $exerciseId, $courseId, $sessionId) {
    $autogradingTypes = [
        UNIQUE_ANSWER, MULTIPLE_ANSWER, FILL_IN_BLANKS, MATCHING, DRAGGABLE, 
        MULTIPLE_ANSWER_TRUE_FALSE, HOT_SPOT_ORDER, HOT_SPOT_DELINEATION,
        UNIQUE_ANSWER_NO_OPTION, MULTIPLE_ANSWER_COMBINATION, HOT_SPOT,
        CALCULATED_ANSWER, UNIQUE_ANSWER_IMAGE
    ];
    
    $allQuestions = [];
    $trackExercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
    $trackAttempts = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
    $questionTable = Database::get_course_table(TABLE_QUIZ_QUESTION);
    
    $sessionCondition = '';
    if (!empty($sessionId)) {
        $sessionCondition = " AND te.session_id = $sessionId ";
    }
    
    $questionNum = 0;
    foreach ($questionList as $questionId) {
        $questionObj = Question::read($questionId);
        $questionNum++;
        
        $isAutograding = in_array($questionObj->type, $autogradingTypes);
        
        if ($isAutograding) {
            // Count correct answers
            $sql = "SELECT COUNT(DISTINCT te.exe_user_id) as count
                    FROM $trackExercises te
                    INNER JOIN $trackAttempts ta ON (te.exe_id = ta.exe_id)
                    WHERE te.exe_exo_id = $exerciseId 
                    AND ta.question_id = $questionId
                    AND te.c_id = $courseId
                    AND te.status = ''
                    AND ta.marks = (SELECT ponderation FROM $questionTable WHERE iid = $questionId AND c_id = $courseId)
                    $sessionCondition";
            $result = Database::query($sql);
            $correctCount = Database::result($result, 0, 'count');
            
            // Count wrong answers
            $sql = "SELECT COUNT(DISTINCT te.exe_user_id) as count
                    FROM $trackExercises te
                    INNER JOIN $trackAttempts ta ON (te.exe_id = ta.exe_id)
                    WHERE te.exe_exo_id = $exerciseId 
                    AND ta.question_id = $questionId
                    AND te.c_id = $courseId
                    AND te.status = ''
                    AND ta.marks < (SELECT ponderation FROM $questionTable WHERE iid = $questionId AND c_id = $courseId)
                    $sessionCondition";
            $result = Database::query($sql);
            $wrongCount = Database::result($result, 0, 'count');
            
            $status = 'autograding';
        } else {
            // For non-autograding questions, count based on teacher review
            $sql = "SELECT COUNT(DISTINCT te.exe_user_id) as count
                    FROM $trackExercises te
                    INNER JOIN $trackAttempts ta ON (te.exe_id = ta.exe_id)
                    WHERE te.exe_exo_id = $exerciseId 
                    AND ta.question_id = $questionId
                    AND te.c_id = $courseId
                    AND te.status = ''
                    AND ta.marks > 0
                    $sessionCondition";
            $result = Database::query($sql);
            $correctCount = Database::result($result, 0, 'count');
            
            $sql = "SELECT COUNT(DISTINCT te.exe_user_id) as count
                    FROM $trackExercises te
                    INNER JOIN $trackAttempts ta ON (te.exe_id = ta.exe_id)
                    WHERE te.exe_exo_id = $exerciseId 
                    AND ta.question_id = $questionId
                    AND te.c_id = $courseId
                    AND te.status = ''
                    AND ta.marks = 0
                    AND ta.teacher_comment IS NOT NULL
                    $sessionCondition";
            $result = Database::query($sql);
            $wrongCount = Database::result($result, 0, 'count');
            
            $status = 'manual';
        }
        
        $allQuestions[] = [
            'number' => $questionNum,
            'id' => $questionId,
            'title' => cut($questionObj->question, 80),
            'type' => $questionObj->get_question_type_name(),
            'correct' => (int) $correctCount,
            'wrong' => (int) $wrongCount,
            'total' => (int) ($correctCount + $wrongCount),
            'status' => $status,
            'category' => $questionObj->category ?? 'Uncategorized'
        ];
    }
    
    return $allQuestions;
}

// Handle different pages
if ($page == 1) {
    // Page 1: Bar Chart for Autograding Questions
    $chartStats = getAutogradingQuestionStats($questionList, $exerciseId, $courseId, $sessionId);
    
    $htmlHeadXtra[] = api_get_js('chartjs/Chart.js');
    $htmlHeadXtra[] = api_get_jqgrid_js();
    $canvas = Display::tag('canvas', '', ['id' => 'question_stats_chart', 'width' => '800', 'height' => '400']);
    $chartContainer = Display::tag('div', $canvas, ['style' => 'width:100%; max-width:800px; margin:20px auto;']);
    
    // Prepare data for Chart.js
    $correctData = [];
    $wrongData = [];
    
    foreach ($chartStats['data'] as $stat) {
        $correctData[] = $stat['correct'];
        $wrongData[] = $stat['wrong'];
    }
    
    $jsStr = "
        document.addEventListener('DOMContentLoaded', function() {
            var canvas = document.getElementById('question_stats_chart');
            if (canvas) {
                var ctx = canvas.getContext('2d');
                var myChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: " . json_encode($chartStats['labels']) . ",
                        datasets: [{
                            label: '" . get_lang('Correct') . "',
                            data: " . json_encode($correctData) . ",
                            backgroundColor: 'rgba(75, 192, 192, 0.8)',
                            borderColor: 'rgba(75, 192, 192, 1)',
                            borderWidth: 1
                        }, {
                            label: '" . get_lang('Wrong') . "',
                            data: " . json_encode($wrongData) . ",
                            backgroundColor: 'rgba(255, 99, 132, 0.8)',
                            borderColor: 'rgba(255, 99, 132, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            yAxes: [{
                                stacked: true,
                                ticks: {
                                    beginAtZero: true
                                },
                                scaleLabel: {
                                    display: true,
                                    labelString: '" . get_lang('NumberOfParticipants') . "'
                                }
                            }],
                            xAxes: [{
                                stacked: true,
                                scaleLabel: {
                                    display: true,
                                    labelString: '" . get_lang('QuestionNumber') . "'
                                }
                            }]
                        },
                        title: {
                            display: true,
                            text: '" . get_lang('QuestionStatistics') . " - " . $objExercise->selectTitle(true) . "'
                        }
                    }
                });
            }
        });
    ";
    
    $htmlHeadXtra[] = Display::tag('script', $jsStr);
    
    // Setup jqGrid for table display
    $tableHtml = '<div style="margin-top: 30px;">
        <h3>' . get_lang('DetailedQuestionStatistics') . '</h3>
        <div id="question_stats_grid_wrapper">
            ' . Display::grid_html('question_stats') . '
        </div>
    </div>';
    
    // Prepare data for jqGrid
    $allQuestions = getAllQuestionStats($questionList, $exerciseId, $courseId, $sessionId);
    
    // Setup jqGrid columns
    $columns = [
        get_lang('QuestionNumber'),
        get_lang('Question'),
        get_lang('QuestionType'),
        get_lang('Correct'),
        get_lang('Wrong'),
        get_lang('Total'),
        get_lang('Status'),
        get_lang('Category')
    ];
    
    $column_model = [
        [
            'name' => 'number', 
            'index' => 'number', 
            'width' => '60', 
            'align' => 'center', 
            'sorttype' => 'int'
        ],
        ['name' => 'title', 'index' => 'title', 'width' => '200', 'align' => 'left'],
        ['name' => 'type', 'index' => 'type', 'width' => '120', 'align' => 'left'],
        [
            'name' => 'correct', 
            'index' => 'correct_sort', 
            'width' => '60', 
            'align' => 'center', 
            'sorttype' => 'int'
        ],
        [
            'name' => 'wrong', 
            'index' => 'wrong_sort', 
            'width' => '60', 
            'align' => 'center', 
            'sorttype' => 'int'
        ],
        [
            'name' => 'total', 
            'index' => 'total', 
            'width' => '60', 
            'align' => 'center', 
            'sorttype' => 'int'
        ],
        ['name' => 'status', 'index' => 'status', 'width' => '80', 'align' => 'center'],
        ['name' => 'category', 'index' => 'category', 'width' => '120', 'align' => 'left']
    ];
    
    $extra_params = [];
    $extra_params['autowidth'] = 'true';
    $extra_params['height'] = 'auto';
    $extra_params['sortname'] = 'number';
    $extra_params['sortorder'] = 'asc';
    $extra_params['rowNum'] = 10;
    $extra_params['rowList'] = '[10,25,50,100,10000]'; // 10000 for "All"
    $extra_params['rownumbers'] = 'false';
    $extra_params['pager'] = '#question_stats_pager';
    $extra_params['viewrecords'] = 'true';
    $extra_params['datatype'] = 'local';
    
    // Convert data to jqGrid format
    $gridData = [];
    foreach ($allQuestions as $question) {
        $statusBadge = $question['status'] == 'autograding' 
            ? '<span class="label label-success">Auto</span>' 
            : '<span class="label label-warning">Manual</span>';
            
        $gridData[] = [
            'number' => (int) $question['number'], // Ensure numeric type for proper sorting
            'title' => $question['title'],
            'type' => $question['type'],
            'correct' => '<span style="color: green; font-weight: bold;">' . $question['correct'] . '</span>',
            'correct_sort' => (int) $question['correct'], // Hidden field for sorting
            'wrong' => '<span style="color: red; font-weight: bold;">' . $question['wrong'] . '</span>',
            'wrong_sort' => (int) $question['wrong'], // Hidden field for sorting
            'total' => (int) $question['total'], // Ensure numeric type for proper sorting
            'status' => $statusBadge,
            'category' => $question['category']
        ];
    }
    
    $gridJs = "
    $(function() {
        var data = " . json_encode($gridData) . ";
        
        // Initialize the grid
        $('#question_stats').jqGrid({
            datatype: 'local',
            data: data,
            colNames: " . json_encode($columns) . ",
            colModel: " . json_encode($column_model) . ",
            autowidth: true,
            width: null,
            height: 'auto',
            sortname: 'number',
            sortorder: 'asc',
            rowNum: 10,
            rowList: [10, 25, 50, 100, 10000],
            pager: '#question_stats_pager',
            viewrecords: true,
            caption: '" . get_lang('DetailedQuestionStatistics') . "',
            altRows: true,
            altclass: 'row_odd',
            multiselect: false,
            multiboxonly: false,
            loadComplete: function() {
                // Apply custom styling after data load
                var ids = $('#question_stats').jqGrid('getDataIDs');
                for (var i = 0; i < ids.length; i++) {
                    var rowId = ids[i];
                    var rowData = $('#question_stats').jqGrid('getRowData', rowId);
                    
                    // Add alternating row classes like exercise_report.php
                    if (i % 2 === 0) {
                        $('#question_stats').jqGrid('setRowData', rowId, {}, 'row_even');
                    } else {
                        $('#question_stats').jqGrid('setRowData', rowId, {}, 'row_odd');
                    }
                }
            },
            gridComplete: function() {
                // Update pager text for 'All' option and add labels
                $('.ui-pg-selbox option[value=\"10000\"]').text('" . get_lang('All') . "');
                
                // Add responsive column classes
                $('#question_stats').closest('.ui-jqgrid-bdiv').css('overflow-x', 'auto');
                
                // Update page info text
                var gridInfo = $('#question_stats').jqGrid('getGridParam', 'records');
                if (gridInfo > 0) {
                    $('.ui-paging-info').attr('title', 'Total: ' + gridInfo + ' " . get_lang('Questions') . "');
                }
                
                // Fix pagination display when 'All' is selected
                var currentRowNum = $('#question_stats').jqGrid('getGridParam', 'rowNum');
                if (currentRowNum >= 10000) {
                    // When 'All' is selected, fix the pagination info
                    var totalRecords = $('#question_stats').jqGrid('getGridParam', 'records');
                    $('.ui-paging-info').html('View 1 - ' + totalRecords + ' of ' + totalRecords);
                    $('.ui-pg-input').val('1');
                    $('.ui-pg-input').next().html('1');
                }
            }
        });
        
        // Add navigation functionality (without search)
        $('#question_stats').jqGrid('navGrid', '#question_stats_pager', {
            edit: false, 
            add: false, 
            del: false, 
            search: false, 
            refresh: true,
            view: false
        });
        
        // Handle rowNum change to fix 'All' option behavior
        $('.ui-pg-selbox').change(function() {
            var selectedValue = $(this).val();
            var totalRecords = $('#question_stats').jqGrid('getGridParam', 'records');
            
            if (selectedValue >= 10000) {
                // When 'All' is selected, update the grid to show all records
                $('#question_stats').jqGrid('setGridParam', {
                    rowNum: totalRecords,
                    page: 1
                }).trigger('reloadGrid');
                
                // Update the display text
                setTimeout(function() {
                    $('.ui-paging-info').html('View 1 - ' + totalRecords + ' of ' + totalRecords );
                    $('.ui-pg-input').val('1');
                    $('.ui-pg-input').next().html('1');
                }, 100);
            }
        });
    });";
    
    $htmlHeadXtra[] = '<script>' . $gridJs . '</script>';
    
    // Add custom CSS for table styling
    $customCss = '
    <style>
    .row_even { background-color: #f9f9f9; }
    .row_odd { background-color: #ffffff; }
    
    #question_stats_grid_wrapper {
        margin-top: 20px;
    }
    
    .ui-jqgrid .ui-jqgrid-htable th {
        border-right: 1px solid #ddd;
        text-align: center;
        font-weight: bold;
        background: #f5f5f5;
    }
    
    .ui-jqgrid tr.jqgrow td {
        border-right: 1px solid #ddd;
        border-bottom: 1px solid #ddd;
        padding: 8px;
    }
    
    .ui-jqgrid .ui-jqgrid-bdiv {
        overflow-x: auto;
    }
    
    .label {
        display: inline;
        padding: .2em .6em .3em;
        font-size: 75%;
        font-weight: bold;
        line-height: 1;
        color: #fff;
        text-align: center;
        white-space: nowrap;
        vertical-align: baseline;
        border-radius: .25em;
    }
    
    .label-success {
        background-color: #5cb85c;
    }
    
    .label-warning {
        background-color: #f0ad4e;
    }
    
    /* Responsive improvements */
    @media (max-width: 768px) {
        .ui-jqgrid .ui-jqgrid-htable th,
        .ui-jqgrid tr.jqgrow td {
            font-size: 12px;
            padding: 4px;
        }
        
        .ui-jqgrid {
            font-size: 12px;
        }
    }
    
    /* Enhanced pager styling */
    .ui-pg-table .ui-pg-button {
        margin: 1px;
    }
    
    .ui-jqgrid .ui-jqgrid-pager {
        border: 1px solid #ddd;
        background: #f9f9f9;
    }
    </style>';
    
    $htmlHeadXtra[] = $customCss;
    
    $content = $chartContainer . $tableHtml;
} else {
    // Page 2: Existing detailed statistics tables

$data = [];
// Question title 	# of students who tool it 	Lowest score 	Average 	Highest score 	Maximum score
$headers = [
    get_lang('Question'),
    get_lang('QuestionType'),
    get_lang('NumberStudentWhoSelectedIt'),
    get_lang('LowestScore'),
    get_lang('AverageScore'),
    get_lang('HighestScore'),
    get_lang('Weighting'),
];

if (!empty($questionList)) {
    foreach ($questionList as $question_id) {
        $questionObj = Question::read($question_id);
        $exerciseStats = ExerciseLib::get_student_stats_by_question(
            $question_id,
            $exerciseId,
            $courseId,
            $sessionId,
            true
        );

        $count_users = ExerciseLib::get_number_students_question_with_answer_count(
            $question_id,
            $exerciseId,
            $courseCode,
            $sessionId,
            $questionObj->type
        );

        $data[$question_id]['name'] = cut($questionObj->question, 100);
        $data[$question_id]['type'] = $questionObj->get_question_type_name();
        $percentage = 0;
        if ($count_students) {
            $percentage = $count_users / $count_students * 100;
        }
        if ($exportXls) {
            $data[$question_id]['students_who_try_exercise'] = $count_users.' / '.$count_students.' ('.$percentage.'%)';
        } else {
            $data[$question_id]['students_who_try_exercise'] = Display::bar_progress(
                $percentage,
                false,
                $count_users.' / '.$count_students
            );
        }
        $data[$question_id]['lowest_score'] = round($exerciseStats['min'], 2);
        $data[$question_id]['average_score'] = round($exerciseStats['average'], 2);
        $data[$question_id]['highest_score'] = round($exerciseStats['max'], 2);
        $data[$question_id]['max_score'] = round($questionObj->weighting, 2);
    }
}

$table = new HTML_Table(['class' => 'table table-hover table-striped data_table']);
$row = 0;
$column = 0;
foreach ($headers as $header) {
    $table->setHeaderContents($row, $column, $header);
    $column++;
}
if ($exportXls) {
    $tableXls1[] = $headers;
}
$row++;
foreach ($data as $row_table) {
    $column = 0;
    foreach ($row_table as $key => $cell) {
        $table->setCellContents($row, $column, $cell);
        $table->updateCellAttributes($row, $column, 'align="center"');
        if ($exportXls) {
            $row_table[$key] = strip_tags($cell);
        }
        $column++;
    }
    $table->updateRowAttributes($row, $row % 2 ? 'class="row_even"' : 'class="row_odd"', true);
    if ($exportXls) {
        $tableXls1[] = $row_table;
    }
    $row++;
}
$content = $table->toHtml();

// Format B
$headers = [
    get_lang('Question'),
    get_lang('Answer'),
    get_lang('Correct'),
    get_lang('NumberStudentWhoSelectedIt'),
];

$data = [];

if (!empty($questionList)) {
    $id = 0;
    foreach ($questionList as $question_id) {
        $questionObj = Question::read($question_id);
        $exerciseStats = ExerciseLib::get_student_stats_by_question(
            $question_id,
            $exerciseId,
            $courseId,
            $sessionId,
            true
        );

        $answer = new Answer($question_id);
        $answer_count = $answer->selectNbrAnswers();

        for ($answer_id = 1; $answer_id <= $answer_count; $answer_id++) {
            $answer_info = $answer->selectAnswer($answer_id);
            $is_correct = $answer->isCorrect($answer_id);
            $correct_answer = $is_correct == 1 ? get_lang('Yes') : get_lang('No');
            $real_answer_id = $answer->selectAutoId($answer_id);

            // Overwriting values depending of the question
            switch ($questionObj->type) {
                case FILL_IN_BLANKS:
                case FILL_IN_BLANKS_COMBINATION:
                    $answer_info_db = $answer_info;
                    $answer_info = substr($answer_info, 0, strpos($answer_info, '::'));
                    $correct_answer = $is_correct;
                    $answers = $objExercise->fill_in_blank_answer_to_array($answer_info);
                    $counter = 0;
                    foreach ($answers as $answer_item) {
                        if (0 == $counter) {
                            $data[$id]['name'] = cut($questionObj->question, 100);
                        } else {
                            $data[$id]['name'] = '-';
                        }
                        $data[$id]['answer'] = $answer_item;

                        $answer_item = api_substr($answer_item, 1);
                        $answer_item = api_substr($answer_item, 0, api_strlen($answer_item) - 1);

                        $data[$id]['answer'] = $answer_item;
                        $data[$id]['correct'] = '-';

                        $count = ExerciseLib::getNumberStudentsFillBlanksAnswerCount($question_id, $exerciseId);
                        $count = isset($count[$counter]) ? $count[$counter] : 0;

                        $percentage = 0;
                        if (!empty($count_students)) {
                            $percentage = $count / $count_students * 100;
                        }
                        if ($exportXls) {
                            $data[$id]['attempts'] = $count.' / '.$count_students.' ('.$percentage.'%)';
                        } else {
                            $data[$id]['attempts'] = Display::bar_progress(
                                $percentage,
                                false,
                                $count.' / '.$count_students
                            );
                        }
                        $id++;
                        $counter++;
                    }
                    break;
                case MATCHING:
                case MATCHING_DRAGGABLE:
                    if ($is_correct == 0) {
                        if ($answer_id == 1) {
                            $data[$id]['name'] = cut($questionObj->question, 100);
                        } else {
                            $data[$id]['name'] = '-';
                        }
                        $correct = '';
                        for ($i = 1; $i <= $answer_count; $i++) {
                            $is_correct_i = $answer->isCorrect($i);
                            if ($is_correct_i != 0 && $is_correct_i == $answer_id) {
                                $correct = $answer->selectAnswer($i);
                                break;
                            }
                        }
                        $data[$id]['answer'] = $correct;
                        $data[$id]['correct'] = $answer_info;

                        $count = ExerciseLib::get_number_students_answer_count(
                            $answer_id,
                            $question_id,
                            $exerciseId,
                            $courseId,
                            $sessionId,
                            MATCHING
                        );
                        $percentage = 0;
                        if (!empty($count_students)) {
                            $percentage = $count / $count_students * 100;
                        }
                        if ($exportXls) {
                            $data[$id]['attempts'] = $count.' / '.$count_students.' ('.$percentage.'%)';
                        } else {
                            $data[$id]['attempts'] = Display::bar_progress(
                                $percentage,
                                false,
                                $count.' / '.$count_students
                            );
                        }
                    }
                    break;
                case HOT_SPOT:
                case HOT_SPOT_COMBINATION:
                    if ($answer_id == 1) {
                        $data[$id]['name'] = cut($questionObj->question, 100);
                    } else {
                        $data[$id]['name'] = '-';
                    }
                    $data[$id]['answer'] = $answer_info;
                    $data[$id]['correct'] = '-';

                    $count = ExerciseLib::get_number_students_answer_hotspot_count(
                        $answer_id,
                        $question_id,
                        $exerciseId,
                        $courseCode,
                        $sessionId
                    );
                    $percentage = 0;
                    if (!empty($count_students)) {
                        $percentage = $count / $count_students * 100;
                    }
                    if ($exportXls) {
                        $data[$id]['attempts'] = $count.' / '.$count_students.' ('.$percentage.'%)';
                    } else {
                        $data[$id]['attempts'] = Display::bar_progress(
                            $percentage,
                            false,
                            $count.' / '.$count_students
                        );
                    }
                    break;
                default:
                    if ($answer_id == 1) {
                        $data[$id]['name'] = cut($questionObj->question, 100);
                    } else {
                        $data[$id]['name'] = '-';
                    }
                    $data[$id]['answer'] = $answer_info;
                    $data[$id]['correct'] = $correct_answer;

                    $count = ExerciseLib::get_number_students_answer_count(
                        $real_answer_id,
                        $question_id,
                        $exerciseId,
                        $courseId,
                        $sessionId
                    );
                    $percentage = 0;
                    if (!empty($count_students)) {
                        $percentage = $count / $count_students * 100;
                    }
                    if ($exportXls) {
                        $data[$id]['attempts'] = $count.' / '.$count_students.' ('.$percentage.'%)';
                    } else {
                        $data[$id]['attempts'] = Display::bar_progress(
                            $percentage,
                            false,
                            $count.' / '.$count_students
                        );
                    }
            }
            $id++;
        }
    }
}

// Format A table
$table = new HTML_Table(['class' => 'table table-hover table-striped data_table']);
$row = 0;
$column = 0;
foreach ($headers as $header) {
    $table->setHeaderContents($row, $column, $header);
    $column++;
}
if ($exportXls) {
    $tableXls1[] = []; // it adds an empty line after the first table
    $tableXls2[] = $headers;
}
$row++;
foreach ($data as $row_table) {
    $column = 0;
    foreach ($row_table as $key => $cell) {
        $table->setCellContents($row, $column, $cell);
        $table->updateCellAttributes($row, $column, 'align="center"');
        if ($exportXls) {
            $row_table[$key] = strip_tags($cell);
        }
        $column++;
    }
    $table->updateRowAttributes($row, $row % 2 ? 'class="row_even"' : 'class="row_odd"', true);
    if ($exportXls) {
        $tableXls2[] = $row_table;
    }
    $row++;
}
$content .= $table->toHtml();

} // End of page 2 condition

$exportPdf = isset($_GET['export_pdf']) && !empty($_GET['export_pdf']) ? (int) $_GET['export_pdf'] : 0;
if ($exportPdf && $page == 2) {
    $fileName = get_lang('Report').'_'.api_get_course_id().'_'.api_get_local_time();
    $params = [
        'filename' => $fileName,
        'pdf_title' => $objExercise->selectTitle(true).'<br>'.get_lang('ReportByQuestion'),
        'pdf_description' => get_lang('Report'),
        'format' => 'A4',
        'orientation' => 'P',
    ];

    Export::export_html_to_pdf($content, $params);
    exit;
}
if ($exportXls && $page == 2) {
    $fileName = get_lang('Report').'_'.api_get_course_id().'_'.api_get_local_time();
    $tableXls = array_merge($tableXls1, $tableXls2);
    Export::arrayToXls($tableXls, $fileName);
    exit;
}

$interbreadcrumb[] = [
    "url" => "exercise.php?".api_get_cidreq(),
    "name" => get_lang('Exercises'),
];
$interbreadcrumb[] = [
    'url' => "admin.php?exerciseId=$exerciseId&".api_get_cidreq(),
    'name' => $objExercise->selectTitle(true),
];

$tpl = new Template(get_lang('ReportByQuestion'));
$actions = '<a href="exercise_report.php?exerciseId='.$exerciseId.'&'.api_get_cidreq().'">'.
    Display::return_icon(
        'back.png',
        get_lang('GoBackToQuestionList'),
        '',
        ICON_SIZE_MEDIUM
    )
    .'</a>';

// Only show export buttons on detailed stats page (page 2)
if ($page == 2) {
    $actions .= Display::url(
        Display::return_icon('pdf.png', get_lang('ExportToPDF'), [], ICON_SIZE_MEDIUM),
        'stats.php?exerciseId='.$exerciseId.'&export_pdf=1&page=2&'.api_get_cidreq()
    );
    $actions .= Display::url(
        Display::return_icon('excel.png', get_lang('ExportAsXLS'), [], ICON_SIZE_MEDIUM),
        'stats.php?exerciseId='.$exerciseId.'&export_xls=1&page=2&'.api_get_cidreq()
    );
}

// Add custom pagination with Previous/Next buttons
$baseUrl = 'stats.php?exerciseId='.$exerciseId.'&'.api_get_cidreq();
$pagination = '<div class="text-center" style="margin: 20px 0;">
    <div class="btn-group" role="group">';

if ($page > 1) {
    $pagination .= '<a href="'.$baseUrl.'&page='.($page-1).'" class="btn btn-default">
        <i class="fa fa-chevron-left"></i> ' . get_lang('Previous') . '
    </a>';
}

$pagination .= '<span class="btn btn-info disabled">';
if ($page == 1) {
    $pagination .= get_lang('QuestionStatistics') . ' (' . get_lang('Chart') . ')';
} else {
    $pagination .= get_lang('DetailedStatistics') . ' (' . get_lang('Table') . ')';
}
$pagination .= '</span>';

if ($page < 2) {
    $pagination .= '<a href="'.$baseUrl.'&page='.($page+1).'" class="btn btn-default">
        ' . get_lang('Next') . ' <i class="fa fa-chevron-right"></i>
    </a>';
}

$pagination .= '</div></div>';

$actions = Display::div($actions, ['class' => 'actions']);
$content = $actions . $pagination . $content . $pagination;
$tpl->assign('content', $content);
$tpl->display_one_col_template();
