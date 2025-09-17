<?php
/* Test version of hotspot_answers.as.php for debugging */

require_once __DIR__.'/../inc/global.inc.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    api_protect_course_script();

    $questionId = isset($_GET['modifyAnswers']) ? (int) $_GET['modifyAnswers'] : 0;
    $exerciseId = isset($_GET['exerciseId']) ? (int) $_GET['exerciseId'] : 0;
    $exeId = isset($_GET['exeId']) ? (int) $_GET['exeId'] : 0;

    error_log("DEBUG: hotspot_answers_test.as.php called with questionId=$questionId, exerciseId=$exerciseId, exeId=$exeId");

    $data = [
        'type' => 'solution',
        'image' => 'http://localhost/main/exercise/hotspot_image.php?cidReq='.api_get_course_id().'&question_id='.$questionId,
        'image_width' => 400,
        'image_height' => 300,
        'courseCode' => api_get_course_id(),
        'hotspots' => [],
        'answers' => [],
        'done' => 'done',
        'lang' => [
            'Square' => 'Square',
            'Ellipse' => 'Ellipse',
            'Polygon' => 'Polygon'
        ]
    ];

    header('Content-Type: application/json');
    echo json_encode($data);
    
} catch (Exception $e) {
    error_log("ERROR in hotspot_answers_test.as.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode([
        'error' => $e->getMessage(),
        'type' => 'solution', 
        'done' => 'error'
    ]);
}
