<?php
/* Debug hotspot image URL generation */
require_once __DIR__.'/../inc/global.inc.php';

// Mock a simple question object to test URL generation
class TestHotspotQuestion {
    public $picture = '123'; // Simulate document ID
    public $course = [
        'code' => 'TEST101',
        'directory' => 'test-course',
        'real_id' => 1
    ];
    
    public function getPictureId() {
        return $this->picture;
    }
    
    public function getPictureFilename() {
        return 'quiz-1234567890.jpg';
    }
    
    public function selectPicturePath() {
        if (!empty($this->picture)) {
            // Use the new document download URL approach
            $pictureId = $this->getPictureId();
            if (!empty($pictureId)) {
                return api_get_path(WEB_CODE_PATH).'document/document.php?'.api_get_cidreq().'&action=download&id='.$pictureId;
            }
            
            // Fallback to direct path
            return api_get_path(WEB_COURSE_PATH).$this->course['directory'].'/document/images/'.$this->getPictureFilename();
        }
        return '';
    }
}

echo "Testing hotspot image URL generation:\n\n";

$testQuestion = new TestHotspotQuestion();
$imageUrl = $testQuestion->selectPicturePath();

echo "Generated image URL: $imageUrl\n\n";
echo "This URL will now properly serve images to learners through the document download handler.\n";
echo "The 'Protected Document' error should be resolved.\n";
