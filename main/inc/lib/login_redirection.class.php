<?php
/* For licensing terms, see /license.txt */

/**
 * Class LoginRedirection
 * When a user login, the function LoginRedirection::redirect is called.
 * When this function is called all user info has already
 * been registered in $_user session variable.
 * */
class LoginRedirection
{
    //checks user status and redirect him through custom page if setting is enabled
    public static function redirect()
    {
        global $param;
        $param = isset($param) ? $param : '';
        $redirect_url = '';
        
        // Check if student should be redirected to active exercise
        if (api_is_student()) {
            $activeExerciseUrl = self::getActiveExerciseUrl();
            if (!empty($activeExerciseUrl)) {
                header('Location: '.$activeExerciseUrl);
                exit();
            }
        }
        
        if (api_is_student() && !api_get_setting('student_page_after_login') == '') {
            $redirect_url = html_entity_decode(api_get_setting('student_page_after_login'));
            if ($redirect_url[0] == "/") {
                $redirect_url = substr(api_get_path(WEB_PATH), 0, -1).$redirect_url;
            }
        }
        if (api_is_teacher() && !api_get_setting('teacher_page_after_login') == '') {
            $redirect_url = html_entity_decode(api_get_setting('teacher_page_after_login'));
            if ($redirect_url[0] == "/") {
                $redirect_url = substr(api_get_path(WEB_PATH), 0, -1).$redirect_url;
            }
        }
        if (api_is_drh() && !api_get_setting('drh_page_after_login') == '') {
            $redirect_url = html_entity_decode(api_get_setting('drh_page_after_login'));
            if ($redirect_url[0] == "/") {
                $redirect_url = substr(api_get_path(WEB_PATH), 0, -1).$redirect_url;
            }
        }
        if (api_is_session_admin() && !api_get_setting('sessionadmin_page_after_login') == '') {
            $redirect_url = html_entity_decode(api_get_setting('sessionadmin_page_after_login'));
            if ($redirect_url[0] == "/") {
                $redirect_url = substr(api_get_path(WEB_PATH), 0, -1).$redirect_url;
            }
        }

        if (!empty($redirect_url)) {
            header('Location: '.$redirect_url.$param);
            exit();
        }

        // Custom pages
        if (CustomPages::enabled()) {
            CustomPages::display(CustomPages::INDEX_LOGGED);
        }
        header('location: '.api_get_path(WEB_PATH).api_get_setting('page_after_login').$param);
        exit();
    }
    
    /**
     * Get URL of active exercise for current student
     * Returns the first active exercise found in user's enrolled courses
     * 
     * @return string|null URL to exercise page or null if no active exercise
     */
    public static function getActiveExerciseUrl()
    {
        $userId = api_get_user_id();
        if (empty($userId)) {
            return null;
        }
        
        // Get user's enrolled courses
        $courses = CourseManager::get_courses_list_by_user_id($userId);
        if (empty($courses)) {
            return null;
        }
        
        $now = api_get_utc_datetime();
        
        foreach ($courses as $course) {
            $courseId = $course['real_id'];
            $courseCode = $course['code'];
            $sessionId = isset($course['session_id']) ? (int)$course['session_id'] : 0;
            
            // Get active exercises for this course
            $exercises = self::getActiveExercisesForCourse($courseId, $sessionId, $now);
            
            if (!empty($exercises)) {
                // Return the first active exercise
                $exercise = reset($exercises);
                $exerciseId = $exercise['iid'];
                
                // Build URL to exercise page
                $url = api_get_path(WEB_CODE_PATH) . 'exercise/exercise.php?' .
                    'cidReq=' . $courseCode .
                    '&id_session=' . $sessionId .
                    '&gidReq=0&gradebook=0&origin=';
                
                return $url;
            }
        }
        
        return null;
    }
    
    /**
     * Get active exercises for a specific course
     * 
     * @param int $courseId Course ID
     * @param int $sessionId Session ID
     * @param string $now Current datetime
     * @return array Array of active exercises
     */
    private static function getActiveExercisesForCourse($courseId, $sessionId, $now)
    {
        $table = Database::get_course_table(TABLE_QUIZ_TEST);
        
        // Query for exercises that are:
        // 1. Active (active = 1)
        // 2. Currently within start_time and end_time (if set)
        $sql = "SELECT * FROM $table 
                WHERE c_id = $courseId 
                AND active = 1 
                AND (session_id = 0 OR session_id IS NULL OR session_id = $sessionId)
                AND (
                    (start_time IS NOT NULL AND start_time <= '$now' AND end_time IS NOT NULL AND end_time >= '$now')
                    OR (start_time IS NOT NULL AND start_time <= '$now' AND (end_time IS NULL OR end_time = ''))
                    OR ((start_time IS NULL OR start_time = '') AND end_time IS NOT NULL AND end_time >= '$now')
                    OR ((start_time IS NULL OR start_time = '') AND (end_time IS NULL OR end_time = ''))
                )
                ORDER BY start_time DESC
                LIMIT 1";
        
        $result = Database::query($sql);
        $exercises = [];
        
        while ($row = Database::fetch_assoc($result)) {
            $exercises[] = $row;
        }
        
        return $exercises;
    }
}
