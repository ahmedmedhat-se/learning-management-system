<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Models\Attempt;
use App\Models\Course;
use App\Models\CourseAssistant;
use App\Models\Enrollment;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        if (Session::get('user_status') !== Role::STATUS_ACTIVE) {
            $this->redirect('/pending');
        }

        $userId = (int) Session::get('user_id');
        $role = (string) Session::get('user_role', Role::STUDENT);

        if ($role === Role::INSTRUCTOR) {
            $courses = Course::byInstructor($userId);
            $pendingEnrollments = Enrollment::pendingForInstructor($userId);
            $courseIds = array_map(static fn(array $c): int => (int) $c['id'], $courses);
            $quizStats = $this->quizStatsForCourses($courseIds);

            $this->view('dashboard/instructor', [
                'title' => 'Instructor Dashboard',
                'courses' => $courses,
                'pendingEnrollments' => $pendingEnrollments,
                'quizStats' => $quizStats,
            ]);
            return;
        }

        if ($role === Role::TEACHER_ASSISTANT) {
            $courses = CourseAssistant::coursesForAssistant($userId);
            $this->view('dashboard/assistant', [
                'title' => 'Assistant Dashboard',
                'courses' => $courses,
            ]);
            return;
        }

        $enrollments = Enrollment::approvedForUser($userId);
        $pendingEnrollments = $this->pendingForStudent($userId);

        $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'enrollments' => $enrollments,
            'pendingEnrollments' => $pendingEnrollments,
            'attempts' => Attempt::forUser($userId),
        ]);
    }

    private function pendingForStudent(int $userId): array
    {
        $stmt = \App\Core\Database::connection()->prepare(
            'SELECT e.*, c.title AS course_title, u.name AS instructor
             FROM enrollments e
             JOIN courses c ON c.id = e.course_id
             JOIN users u ON u.id = c.instructor_id
             WHERE e.user_id = :user_id AND e.status = "pending"
             ORDER BY e.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    private function quizStatsForCourses(array $courseIds): array
    {
        if (empty($courseIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($courseIds), '?'));

        $stmt = \App\Core\Database::connection()->prepare(
            "SELECT q.course_id,
                    COUNT(DISTINCT a.id) AS attempts,
                    COALESCE(AVG(a.score / NULLIF(a.total, 0) * 100), 0) AS avg_pct
             FROM quizzes q
             LEFT JOIN quiz_attempts a ON a.quiz_id = q.id
             WHERE q.course_id IN ({$placeholders})
             GROUP BY q.course_id"
        );
        $stmt->execute($courseIds);

        $stats = [];
        foreach ($stmt->fetchAll() as $row) {
            $stats[(int) $row['course_id']] = [
                'attempts' => (int) $row['attempts'],
                'avg_pct' => round((float) $row['avg_pct'], 1),
            ];
        }
        return $stats;
    }
}