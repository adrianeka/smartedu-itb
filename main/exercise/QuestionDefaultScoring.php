<?php

/* For licensing terms, see /license.txt */

/**
 * Class QuestionDefaultScoring
 * 
 * Mengelola default scoring untuk setiap tipe soal
 * Menyimpan konfigurasi dalam setting platform agar tidak perlu mengubah database schema
 * 
 * @author System
 */
class QuestionDefaultScoring
{
    private static $defaultScores = [
        UNIQUE_ANSWER => [
            'correct' => 5,
            'incorrect' => -1
        ],
        MULTIPLE_ANSWER => [
            'correct' => 5,
            'incorrect' => -1
        ],
        MULTIPLE_ANSWER_COMBINATION => [
            'correct' => 5,
            'incorrect' => -1
        ],
        MULTIPLE_ANSWER_TRUE_FALSE => [
            'correct' => 4,
            'incorrect' => -1,
            'doubt' => 0
        ],
        MULTIPLE_ANSWER_COMBINATION_TRUE_FALSE => [
            'correct' => 4,
            'incorrect' => -1,
            'doubt' => 0
        ],
        UNIQUE_ANSWER_NO_OPTION => [
            'correct' => 5,
            'incorrect' => -1,
            'dont_know' => 0
        ],
        UNIQUE_ANSWER_IMAGE => [
            'correct' => 5,
            'incorrect' => -1
        ],
        FILL_IN_BLANKS => [
            'correct' => 10,
            'incorrect' => 0
        ],
        FILL_IN_BLANKS_COMBINATION => [
            'correct' => 10,
            'incorrect' => 0
        ],
        MATCHING => [
            'correct' => 5,
            'incorrect' => -1
        ],
        MATCHING_COMBINATION => [
            'correct' => 5,
            'incorrect' => -1
        ],
        MATCHING_DRAGGABLE => [
            'correct' => 5,
            'incorrect' => -1
        ],
        MATCHING_DRAGGABLE_COMBINATION => [
            'correct' => 5,
            'incorrect' => -1
        ],
        FREE_ANSWER => [
            'score' => 10
        ],
        ORAL_EXPRESSION => [
            'score' => 10
        ],
        HOT_SPOT => [
            'correct' => 5,
            'incorrect' => -1
        ],
        HOT_SPOT_ORDER => [
            'correct' => 5,
            'incorrect' => -1
        ],
        HOT_SPOT_DELINEATION => [
            'correct' => 10,
            'incorrect' => 0
        ],
        HOT_SPOT_COMBINATION => [
            'correct' => 5,
            'incorrect' => -1
        ],
        GLOBAL_MULTIPLE_ANSWER => [
            'correct' => 5,
            'incorrect' => -1
        ],
        CALCULATED_ANSWER => [
            'correct' => 10,
            'incorrect' => 0
        ],
        DRAGGABLE => [
            'correct' => 5,
            'incorrect' => -1
        ],
        ANNOTATION => [
            'score' => 10
        ],
        READING_COMPREHENSION => [
            'score' => 10
        ],
        MULTIPLE_ANSWER_TRUE_FALSE_DEGREE_CERTAINTY => [
            'correct' => 4,
            'incorrect' => -1,
            'doubt' => 0
        ],
        UPLOAD_ANSWER => [
            'score' => 10
        ],
        MULTIPLE_ANSWER_DROPDOWN => [
            'correct' => 5,
            'incorrect' => -1
        ],
        MULTIPLE_ANSWER_DROPDOWN_COMBINATION => [
            'correct' => 5,
            'incorrect' => -1
        ],
        ANSWER_IN_OFFICE_DOC => [
            'score' => 10
        ],
        MEDIA_QUESTION => [
            'score' => 10
        ]
    ];

    /**
     * Mendapatkan default scoring untuk tipe soal tertentu
     * 
     * @param int $questionType
     * @return array
     */
    public static function getDefaultScoring($questionType)
    {
        // Cek apakah ada konfigurasi custom di platform settings
        $customScoring = api_get_setting('question_default_scoring_' . $questionType);
        
        if (!empty($customScoring)) {
            $decoded = json_decode($customScoring, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }
        
        // Return default jika tidak ada konfigurasi custom
        return isset(self::$defaultScores[$questionType]) ? self::$defaultScores[$questionType] : [];
    }
    
    /**
     * Menyimpan default scoring untuk tipe soal tertentu
     * 
     * @param int $questionType
     * @param array $scores
     * @return bool
     */
    public static function setDefaultScoring($questionType, $scores)
    {
        $jsonScores = json_encode($scores);
        return api_set_setting('question_default_scoring_' . $questionType, $jsonScores, null, 'setting');
    }
    
    /**
     * Mendapatkan semua default scoring yang tersedia
     * 
     * @return array
     */
    public static function getAllDefaultScoring()
    {
        $result = [];
        
        foreach (array_keys(self::$defaultScores) as $questionType) {
            $result[$questionType] = self::getDefaultScoring($questionType);
        }
        
        return $result;
    }
    
    /**
     * Mendapatkan nama tipe soal yang dapat dibaca
     * 
     * @param int $questionType
     * @return string
     */
    public static function getQuestionTypeName($questionType)
    {
        $names = [
            UNIQUE_ANSWER => 'Multiple Choice (Single Answer)',
            MULTIPLE_ANSWER => 'Multiple Choice (Multiple Answers)',
            MULTIPLE_ANSWER_COMBINATION => 'Multiple Choice Combination',
            MULTIPLE_ANSWER_TRUE_FALSE => 'True/False',
            MULTIPLE_ANSWER_COMBINATION_TRUE_FALSE => 'True/False Combination',
            UNIQUE_ANSWER_NO_OPTION => 'Multiple Choice (Single Answer, No Option)',
            UNIQUE_ANSWER_IMAGE => 'Multiple Choice with Images',
            FILL_IN_BLANKS => 'Fill in the Blanks',
            FILL_IN_BLANKS_COMBINATION => 'Fill in the Blanks Combination',
            MATCHING => 'Matching',
            MATCHING_COMBINATION => 'Matching Combination',
            MATCHING_DRAGGABLE => 'Matching Draggable',
            MATCHING_DRAGGABLE_COMBINATION => 'Matching Draggable Combination',
            FREE_ANSWER => 'Free Answer',
            ORAL_EXPRESSION => 'Oral Expression',
            HOT_SPOT => 'Hot Spot',
            HOT_SPOT_ORDER => 'Hot Spot Order',
            HOT_SPOT_DELINEATION => 'Hot Spot Delineation',
            HOT_SPOT_COMBINATION => 'Hot Spot Combination',
            GLOBAL_MULTIPLE_ANSWER => 'Global Multiple Answer',
            CALCULATED_ANSWER => 'Calculated Answer',
            DRAGGABLE => 'Draggable',
            ANNOTATION => 'Annotation',
            READING_COMPREHENSION => 'Reading Comprehension',
            MULTIPLE_ANSWER_TRUE_FALSE_DEGREE_CERTAINTY => 'True/False with Degree of Certainty',
            UPLOAD_ANSWER => 'Upload Answer',
            MULTIPLE_ANSWER_DROPDOWN => 'Multiple Answer Dropdown',
            MULTIPLE_ANSWER_DROPDOWN_COMBINATION => 'Multiple Answer Dropdown Combination',
            ANSWER_IN_OFFICE_DOC => 'Answer in Office Document',
            MEDIA_QUESTION => 'Media Question'
        ];
        
        return isset($names[$questionType]) ? $names[$questionType] : 'Unknown Question Type';
    }
    
    /**
     * Mendapatkan default score untuk jawaban benar pada tipe soal tertentu
     * 
     * @param int $questionType
     * @return float|int
     */
    public static function getCorrectScore($questionType)
    {
        $scores = self::getDefaultScoring($questionType);
        
        if (isset($scores['correct'])) {
            return $scores['correct'];
        } elseif (isset($scores['score'])) {
            return $scores['score'];
        }
        
        return 10; // default fallback
    }
    
    /**
     * Mendapatkan default score untuk jawaban salah pada tipe soal tertentu
     * 
     * @param int $questionType
     * @return float|int
     */
    public static function getIncorrectScore($questionType)
    {
        $scores = self::getDefaultScoring($questionType);
        
        return isset($scores['incorrect']) ? $scores['incorrect'] : 0;
    }
    
    /**
     * Mendapatkan default score untuk jawaban ragu-ragu (khusus True/False)
     * 
     * @param int $questionType
     * @return float|int
     */
    public static function getDoubtScore($questionType)
    {
        $scores = self::getDefaultScoring($questionType);
        
        return isset($scores['doubt']) ? $scores['doubt'] : 0;
    }
    
    /**
     * Mendapatkan default score untuk jawaban "Don't Know" (khusus Unique Answer No Option)
     * 
     * @param int $questionType
     * @return float|int
     */
    public static function getDontKnowScore($questionType)
    {
        $scores = self::getDefaultScoring($questionType);
        
        return isset($scores['dont_know']) ? $scores['dont_know'] : 0;
    }
    
    /**
     * Reset default scoring ke nilai bawaan sistem
     * 
     * @param int $questionType
     * @return bool
     */
    public static function resetToDefault($questionType)
    {
        return api_delete_setting('question_default_scoring_' . $questionType);
    }
    
    /**
     * Cek apakah tipe soal mendukung multiple scoring (benar/salah/ragu)
     * 
     * @param int $questionType
     * @return bool
     */
    public static function supportsMultipleScoring($questionType)
    {
        return in_array($questionType, [
            MULTIPLE_ANSWER_TRUE_FALSE,
            MULTIPLE_ANSWER_COMBINATION_TRUE_FALSE,
            MULTIPLE_ANSWER_TRUE_FALSE_DEGREE_CERTAINTY
        ]);
    }
    
    /**
     * Cek apakah tipe soal mendukung scoring dengan multiple options
     * 
     * @param int $questionType
     * @return bool
     */
    public static function supportsOptionScoring($questionType)
    {
        return in_array($questionType, [
            UNIQUE_ANSWER,
            MULTIPLE_ANSWER,
            MULTIPLE_ANSWER_COMBINATION,
            UNIQUE_ANSWER_NO_OPTION,
            UNIQUE_ANSWER_IMAGE,
            HOT_SPOT,
            HOT_SPOT_ORDER,
            HOT_SPOT_COMBINATION,
            MATCHING,
            MATCHING_COMBINATION,
            MATCHING_DRAGGABLE,
            MATCHING_DRAGGABLE_COMBINATION,
            GLOBAL_MULTIPLE_ANSWER,
            DRAGGABLE,
            MULTIPLE_ANSWER_DROPDOWN,
            MULTIPLE_ANSWER_DROPDOWN_COMBINATION
        ]);
    }
    
    /**
     * Cek apakah tipe soal hanya memiliki single score
     * 
     * @param int $questionType
     * @return bool
     */
    public static function supportsSingleScore($questionType)
    {
        return in_array($questionType, [
            FREE_ANSWER,
            ORAL_EXPRESSION,
            ANNOTATION,
            READING_COMPREHENSION,
            UPLOAD_ANSWER,
            ANSWER_IN_OFFICE_DOC,
            MEDIA_QUESTION
        ]);
    }
    
    /**
     * Cek apakah tipe soal mendukung calculated scoring
     * 
     * @param int $questionType
     * @return bool
     */
    public static function supportsCalculatedScoring($questionType)
    {
        return in_array($questionType, [
            FILL_IN_BLANKS,
            FILL_IN_BLANKS_COMBINATION,
            CALCULATED_ANSWER,
            HOT_SPOT_DELINEATION
        ]);
    }
    
    /**
     * Cek apakah tipe soal mendukung "Don't Know" scoring
     * 
     * @param int $questionType
     * @return bool
     */
    public static function supportsDontKnowScoring($questionType)
    {
        return in_array($questionType, [
            UNIQUE_ANSWER_NO_OPTION
        ]);
    }
    
    /**
     * Mendapatkan JavaScript untuk auto-fill scoring
     * 
     * @param int $questionType
     * @return string
     */
    public static function getAutoFillJavaScript($questionType)
    {
        if (!self::supportsOptionScoring($questionType)) {
            return '';
        }
        
        $correctScore = self::getCorrectScore($questionType);
        $incorrectScore = self::getIncorrectScore($questionType);
        
        return "
        <script type='text/javascript'>
        $(document).ready(function() {
            // Auto fill default scores for question type {$questionType}
            $('input[type=\"radio\"][name*=\"correct[\"]').change(function() {
                var questionNumber = $(this).attr('name').match(/\[(\d+)\]/)[1];
                var isCorrect = $(this).val() == '1' || $(this).is(':checked');
                
                if (isCorrect) {
                    // Set this answer as correct
                    $('input[name=\"weighting[' + questionNumber + ']\"]').val('{$correctScore}');
                    
                    // Set other answers as incorrect
                    $('input[name*=\"weighting[\"][name!=\"weighting[' + questionNumber + ']\"]').val('{$incorrectScore}');
                } else {
                    // Set as incorrect
                    $('input[name=\"weighting[' + questionNumber + ']\"]').val('{$incorrectScore}');
                }
            });
            
            // Auto fill on page load for existing answers
            $('input[type=\"radio\"]:checked').each(function() {
                var questionNumber = $(this).attr('name').match(/\[(\d+)\]/)[1];
                var weightingInput = $('input[name=\"weighting[' + questionNumber + ']\"]');
                
                if (weightingInput.val() == '' || weightingInput.val() == '0') {
                    if ($(this).val() == '1' || $(this).is(':checked')) {
                        weightingInput.val('{$correctScore}');
                    } else {
                        weightingInput.val('{$incorrectScore}');
                    }
                }
            });
        });
        </script>";
    }
}