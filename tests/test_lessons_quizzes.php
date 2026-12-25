<?php
declare(strict_types=1);

use App\Core\CourseStatus;
use App\Core\Database;
use App\Core\Role;
use App\Models\Attempt;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use Tests\Suite;

return static function (Suite $t): void {
    $instructor = createTestUser(Role::INSTRUCTOR);
    $admin = createTestUser(Role::ADMIN);
    $student = createTestUser(Role::STUDENT);

    $courseId = createTestCourse((int) $instructor['id'], CourseStatus::APPROVED, 1);

    /* =========================================================
     * Lessons
     * ========================================================= */

    $t->section('Lessons · create');

    $lessonId = Lesson::create([
        'course_id' => $courseId,
        'title' => 'Test Lesson 1',
        'content' => 'Lesson content body',
        'position' => 0,
    ]);
    $t->assertTrue($lessonId > 0, 'Lesson::create returns positive id');

    $lesson = Lesson::find($lessonId);
    $t->assertNotNull($lesson, 'Lesson can be retrieved');
    $t->assertSame('Test Lesson 1', $lesson['title'], 'Title persisted');
    $t->assertSame('Lesson content body', $lesson['content'], 'Content persisted');
    $t->assertSame(0, (int) $lesson['position'], 'Position persisted');

    $t->section('Lessons · ordering');

    $lessonId2 = Lesson::create([
        'course_id' => $courseId,
        'title' => 'Test Lesson 2',
        'content' => 'Second lesson',
        'position' => 1,
    ]);

    $lessons = Lesson::byCourse($courseId);
    $t->assertSame(2, count($lessons), 'byCourse returns 2 lessons');
    $t->assertSame($lessonId, (int) $lessons[0]['id'], 'Position 0 comes first');
    $t->assertSame($lessonId2, (int) $lessons[1]['id'], 'Position 1 comes second');

    $t->section('Lessons · cascade delete on course delete');

    $tempCourse = createTestCourse((int) $instructor['id'], CourseStatus::APPROVED, 0);
    $tempLesson = Lesson::create([
        'course_id' => $tempCourse,
        'title' => 'Will be deleted',
        'content' => 'Content',
        'position' => 0,
    ]);
    $t->assertNotNull(Lesson::find($tempLesson), 'Temp lesson exists');

    Course::delete($tempCourse);
    $t->assertNull(Lesson::find($tempLesson), 'Lesson deleted when course deleted');

    /* =========================================================
     * Quizzes — creation
     * ========================================================= */

    $t->section('Quizzes · create');

    $quizId = Quiz::create([
        'course_id' => $courseId,
        'title' => 'Test Quiz',
        'description' => 'A test quiz',
    ]);
    $t->assertTrue($quizId > 0, 'Quiz::create returns positive id');

    $quiz = Quiz::find($quizId);
    $t->assertNotNull($quiz, 'Quiz can be retrieved');
    $t->assertSame('Test Quiz', $quiz['title'], 'Quiz title persisted');
    $t->assertSame('A test quiz', $quiz['description'], 'Quiz description persisted');

    $quizzes = Quiz::byCourse($courseId);
    $t->assertSame(1, count($quizzes), 'byCourse returns 1 quiz');

    /* =========================================================
     * Quizzes — questions
     * ========================================================= */

    $t->section('Quizzes · add questions');

    $q1Id = Quiz::addQuestion($quizId, [
        'question' => 'What is 2 + 2?',
        'option_a' => '3',
        'option_b' => '4',
        'option_c' => '5',
        'option_d' => '6',
        'correct_option' => 'B',
    ]);
    $t->assertTrue($q1Id > 0, 'First question added');

    $q2Id = Quiz::addQuestion($quizId, [
        'question' => 'What color is the sky?',
        'option_a' => 'Blue',
        'option_b' => 'Green',
        'option_c' => 'Red',
        'option_d' => 'Yellow',
        'correct_option' => 'A',
    ]);
    $t->assertTrue($q2Id > 0, 'Second question added');

    $questions = Quiz::questions($quizId);
    $t->assertSame(2, count($questions), 'Two questions returned');
    $t->assertSame('What is 2 + 2?', $questions[0]['question'], 'First question correct');
    $t->assertSame('B', $questions[0]['correct_option'], 'First question correct option B');
    $t->assertSame('Blue', $questions[1]['option_a'], 'Second question option A correct');

    /* =========================================================
     * Quizzes — scoring
     * ========================================================= */

    $t->section('Quizzes · scoring logic');

    $answers = [
        $q1Id => 'B',
        $q2Id => 'A',
    ];

    $score = 0;
    foreach ($questions as $q) {
        $qid = (int) $q['id'];
        $given = $answers[$qid] ?? '';
        if ($given === $q['correct_option']) {
            $score++;
        }
    }
    $t->assertSame(2, $score, 'Two correct answers → score 2');

    $answersWrong = [
        $q1Id => 'A',
        $q2Id => 'C',
    ];

    $score = 0;
    foreach ($questions as $q) {
        $qid = (int) $q['id'];
        $given = $answersWrong[$qid] ?? '';
        if ($given === $q['correct_option']) {
            $score++;
        }
    }
    $t->assertSame(0, $score, 'Two wrong answers → score 0');

    $answersMixed = [
        $q1Id => 'B',
        $q2Id => 'C',
    ];

    $score = 0;
    foreach ($questions as $q) {
        $qid = (int) $q['id'];
        $given = $answersMixed[$qid] ?? '';
        if ($given === $q['correct_option']) {
            $score++;
        }
    }
    $t->assertSame(1, $score, 'One correct one wrong → score 1');

    /* =========================================================
     * Quiz attempts
     * ========================================================= */

    $t->section('Quizzes · attempts persisted');

    $attemptId = Attempt::create([
        'quiz_id' => $quizId,
        'user_id' => (int) $student['id'],
        'score' => 2,
        'total' => 2,
    ]);
    $t->assertTrue($attemptId > 0, 'Attempt created');

    $attempt = Attempt::find($attemptId);
    $t->assertSame(2, (int) $attempt['score'], 'Attempt score stored');
    $t->assertSame(2, (int) $attempt['total'], 'Attempt total stored');
    $t->assertSame((int) $student['id'], (int) $attempt['user_id'], 'Attempt user stored');

    $attempts = Attempt::forUser((int) $student['id']);
    $t->assertTrue(count($attempts) >= 1, 'Attempt listed for user');

    $t->section('Quizzes · attempt cascade delete on quiz delete');

    $tempQuiz = Quiz::create([
        'course_id' => $courseId,
        'title' => 'Temp Quiz',
        'description' => 'Will be deleted',
    ]);
    $tempAttempt = Attempt::create([
        'quiz_id' => $tempQuiz,
        'user_id' => (int) $student['id'],
        'score' => 0,
        'total' => 0,
    ]);

    $t->assertNotNull(Attempt::find($tempAttempt), 'Temp attempt exists');
    Quiz::delete($tempQuiz);
    $t->assertNull(Attempt::find($tempAttempt), 'Attempt deleted when quiz deleted');
    $t->assertNull(Quiz::find($tempQuiz), 'Quiz deleted');

    /* =========================================================
     * Course edit / delete
     * ========================================================= */

    $t->section('Courses · edit');

    $editCourse = createTestCourse((int) $instructor['id'], CourseStatus::APPROVED, 1);
    $original = Course::find($editCourse);

    Database::connection()
        ->prepare('UPDATE courses SET title = :title, description = :description WHERE id = :id')
        ->execute([
            'title' => 'Updated Title',
            'description' => 'Updated description',
            'id' => $editCourse,
        ]);

    $updated = Course::find($editCourse);
    $t->assertSame('Updated Title', $updated['title'], 'Title updated');
    $t->assertSame('Updated description', $updated['description'], 'Description updated');
    $t->assertSame((int) $original['instructor_id'], (int) $updated['instructor_id'], 'Instructor unchanged');

    $t->section('Courses · delete cascades');

    $cascadeCourse = createTestCourse((int) $instructor['id'], CourseStatus::APPROVED, 0);
    $cascadeLesson = Lesson::create([
        'course_id' => $cascadeCourse,
        'title' => 'Lesson to cascade',
        'content' => 'Content',
        'position' => 0,
    ]);
    $cascadeQuiz = Quiz::create([
        'course_id' => $cascadeCourse,
        'title' => 'Quiz to cascade',
        'description' => 'Description',
    ]);

    $t->assertNotNull(Lesson::find($cascadeLesson), 'Lesson exists before delete');
    $t->assertNotNull(Quiz::find($cascadeQuiz), 'Quiz exists before delete');

    Course::delete($cascadeCourse);

    $t->assertNull(Course::find($cascadeCourse), 'Course deleted');
    $t->assertNull(Lesson::find($cascadeLesson), 'Lesson cascade-deleted');
    $t->assertNull(Quiz::find($cascadeQuiz), 'Quiz cascade-deleted');

    /* =========================================================
     * Cleanup
     * ========================================================= */

    Database::connection()
        ->prepare('DELETE FROM quiz_attempts WHERE quiz_id = :id')
        ->execute(['id' => $quizId]);

    cleanupCourse($courseId);
    cleanupCourse($editCourse);
    cleanupUser((int) $instructor['id']);
    cleanupUser((int) $admin['id']);
    cleanupUser((int) $student['id']);
};