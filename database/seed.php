<?php
return function (PDO $db): void {
    $add = function (string $table, array $row) use ($db): int {
        $db->prepare("INSERT INTO $table(" . implode(',', array_keys($row)) . ') VALUES(' . rtrim(str_repeat('?,', count($row)), ',') . ')')->execute(array_values($row));
        return (int)$db->lastInsertId();
    };
    $user = fn(string $email, string $role, string $pass) => $add('users', ['name' => ucfirst(strtok($email, '@')), 'email' => $email, 'role' => $role, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
    $user('admin@lms.test', 'admin', 'Admin123!');
    $t = $user('instructor1@lms.test', 'instructor', 'Instructor123!');
    $user('instructor2@lms.test', 'instructor', 'Instructor123!');
    for ($i = 1; $i <= 4; $i++) $user("student$i@lms.test", 'student', 'Student123!');
    foreach ([['Web basics', 'web-basics', 'How browsers and servers exchange pages.', 'published'], ['SQL first steps', 'sql-first-steps', 'Read and filter data with SELECT.', 'published'], ['Draft course', 'draft-course', 'Not yet visible.', 'draft']] as [$title, $slug, $desc, $status]) {
        $c = $add('courses', ['instructor_id' => $t, 'title' => $title, 'slug' => $slug, 'description' => $desc, 'status' => $status]);
        $m = $add('modules', ['course_id' => $c, 'title' => 'Start here', 'position' => 1]);
        $first = $add('lessons', ['module_id' => $m, 'title' => 'Overview', 'content' => $desc, 'position' => 1]);
        $add('lessons', ['module_id' => $m, 'title' => 'Practice', 'content' => 'Write three things you learned in the overview.', 'position' => 2]);
        if ($status !== 'published') continue;
        $qz = $add('quizzes', ['lesson_id' => $first, 'title' => "$title quiz", 'time_limit_minutes' => 10, 'pass_percentage' => 70, 'max_attempts' => 3]);
        $bank = $slug === 'web-basics'
            ? [['Which protocol loads web pages?', 'HTTP', 'SMTP'], ['Which language gives a page its structure?', 'HTML', 'SQL'], ['Which status code means not found?', '404', '200'], ['Which language styles a page?', 'CSS', 'PHP'], ['Which method usually submits a form that changes data?', 'POST', 'GET']]
            : [['Which statement reads rows?', 'SELECT', 'DELETE'], ['Which clause filters rows?', 'WHERE', 'ORDER BY'], ['Which clause sorts results?', 'ORDER BY', 'GROUP BY'], ['Which function counts rows?', 'COUNT', 'SUM'], ['Which keyword removes duplicate results?', 'DISTINCT', 'LIMIT']];
        foreach ($bank as $i => [$text, $right, $wrong]) {
            $qid = $add('questions', ['quiz_id' => $qz, 'question_text' => $text, 'points' => 1, 'position' => $i]);
            $opts = [[$right, 1], [$wrong, 0]];
            if ($i % 2) $opts = array_reverse($opts);
            foreach ($opts as [$o, $ok]) $add('options', ['question_id' => $qid, 'option_text' => $o, 'is_correct' => $ok]);
        }
    }
};
