<?php
/* For licensing terms, see /license.txt */

/**
 * Simple image server for hotspot exercises
 * This bypasses document protection for exercise contexts
 */

require_once __DIR__.'/../inc/global.inc.php';

// Check if user has access to course
api_protect_course_script();

$questionId = isset($_GET['question_id']) ? (int) $_GET['question_id'] : 0;
$exerciseId = isset($_GET['exercise_id']) ? (int) $_GET['exercise_id'] : 0;

if (empty($questionId)) {
    header('HTTP/1.1 404 Not Found');
    exit('Question ID required');
}

$objQuestion = Question::read($questionId);
if (!$objQuestion) {
    header('HTTP/1.1 404 Not Found');
    exit('Question not found');
}

// Get image information
$pictureId = $objQuestion->getPictureId();
$pictureFilename = $objQuestion->getPictureFilename();

if (empty($pictureId) && empty($pictureFilename)) {
    header('HTTP/1.1 404 Not Found');
    exit('No image found');
}

$courseInfo = api_get_course_info();
$imagePath = '';

// Try to find the image file
if (!empty($pictureFilename)) {
    // Try direct path first (for backward compatibility)
    $directPath = api_get_path(SYS_COURSE_PATH) . $courseInfo['directory'] . '/document/images/' . $pictureFilename;
    if (file_exists($directPath)) {
        $imagePath = $directPath;
    }
}

// Try document-based path
if (empty($imagePath) && !empty($pictureId)) {
    $documentInfo = DocumentManager::get_document_data_by_id($pictureId, $courseInfo['code']);
    if (!empty($documentInfo['absolute_path']) && file_exists($documentInfo['absolute_path'])) {
        $imagePath = $documentInfo['absolute_path'];
    }
}

if (empty($imagePath) || !file_exists($imagePath)) {
    header('HTTP/1.1 404 Not Found');
    exit('Image file not found');
}

// Get image info
$imageInfo = getimagesize($imagePath);
if ($imageInfo === false) {
    header('HTTP/1.1 404 Not Found');
    exit('Invalid image file');
}

// Send image headers
header('Content-Type: ' . $imageInfo['mime']);
header('Content-Length: ' . filesize($imagePath));
header('Cache-Control: public, max-age=3600'); // Cache for 1 hour

// Output the image
readfile($imagePath);
exit;
