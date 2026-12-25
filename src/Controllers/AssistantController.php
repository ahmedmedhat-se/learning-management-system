<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ApprovalRequest;
use App\Models\Course;
use App\Models\CourseAssistant;
use App\Models\CourseMaterial;
use App\Security\Sanitizer;
use App\Support\Flash;

final class AssistantController extends Controller
{
    private const MAX_FILE_BYTES = 10 * 1024 * 1024;
    private const ALLOWED_MIMES = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'text/plain' => 'txt',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'video/mp4' => 'mp4',
        'audio/mpeg' => 'mp3',
    ];

    private function requireAssistant(): void
    {
        $role = (string) Session::get('user_role', Role::STUDENT);
        if ($role !== Role::TEACHER_ASSISTANT) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'Only teacher assistants can access the Assistant Studio.',
            ]);
            exit;
        }
    }

    public function index(Request $request): void
    {
        $this->requireAssistant();
        $userId = (int) Session::get('user_id');

        $courses = CourseAssistant::coursesForAssistant($userId);
        $materialsByCourse = [];

        foreach ($courses as $course) {
            $materialsByCourse[(int) $course['id']] = CourseMaterial::byCourse((int) $course['id']);
        }

        $this->view('assistant/index', [
            'title' => 'Assistant Studio',
            'courses' => $courses,
            'materialsByCourse' => $materialsByCourse,
        ]);
    }

    public function upload(Request $request): void
    {
        $this->requireAssistant();

        $courseId = Sanitizer::int($request->input('course_id'));
        $title = Sanitizer::string($request->input('title'));
        $description = Sanitizer::string($request->input('description'));

        $validator = (new Validator(['title' => $title, 'course_id' => $courseId]))
            ->required('title')
            ->max('title', 180);

        if ($validator->fails()) {
            Flash::set('danger', 'Please provide a title and select a course.');
            $this->redirect('/assistant');
        }

        $userId = (int) Session::get('user_id');

        if (!CourseAssistant::isAssistant($courseId, $userId)) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'You are not assigned to this course.',
            ]);
            return;
        }

        if (!isset($_FILES['material']) || $_FILES['material']['error'] !== UPLOAD_ERR_OK) {
            Flash::set('danger', 'Please select a file to upload.');
            $this->redirect('/assistant');
        }

        $file = $_FILES['material'];

        if ($file['size'] > self::MAX_FILE_BYTES) {
            Flash::set('danger', 'File too large (max 10 MB).');
            $this->redirect('/assistant');
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            Flash::set('danger', 'Invalid upload.');
            $this->redirect('/assistant');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';

        if (!array_key_exists($mime, self::ALLOWED_MIMES)) {
            Flash::set('danger', 'Unsupported file type.');
            $this->redirect('/assistant');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $dir = App::basePath('storage/materials');

        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            Flash::set('danger', 'Could not create upload directory.');
            $this->redirect('/assistant');
        }

        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            Flash::set('danger', 'Could not save file.');
            $this->redirect('/assistant');
        }

        $materialId = CourseMaterial::create([
            'course_id' => $courseId,
            'uploaded_by' => $userId,
            'title' => $title,
            'description' => $description,
            'file_path' => $filename,
            'file_name' => (string) $file['name'],
            'file_size' => (int) $file['size'],
            'mime_type' => $mime,
        ]);

        $course = Course::find($courseId);
        ApprovalRequest::create(
            ApprovalRequest::ACTION_MATERIAL_UPLOAD,
            $materialId,
            $userId,
            [
                'title' => $title,
                'course_title' => (string) ($course['title'] ?? ''),
                'course_id' => $courseId,
                'file_name' => (string) $file['name'],
                'file_size' => (int) $file['size'],
            ]
        );

        Flash::set('info', 'Material submitted for admin approval.');
        $this->redirect('/assistant');
    }

    public function edit(Request $request, string $id): void
    {
        $this->requireAssistant();

        $material = CourseMaterial::find((int) $id);
        if (!$material) {
            Flash::set('danger', 'Material not found.');
            $this->redirect('/assistant');
        }

        $userId = (int) Session::get('user_id');

        if (!CourseAssistant::isAssistant((int) $material['course_id'], $userId)) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'You cannot edit this material.',
            ]);
            return;
        }

        $this->view('assistant/edit', [
            'title' => 'Edit material',
            'material' => $material,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->requireAssistant();

        $material = CourseMaterial::find((int) $id);
        if (!$material) {
            Flash::set('danger', 'Material not found.');
            $this->redirect('/assistant');
        }

        $userId = (int) Session::get('user_id');

        if (!CourseAssistant::isAssistant((int) $material['course_id'], $userId)) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'You cannot edit this material.',
            ]);
            return;
        }

        $title = Sanitizer::string($request->input('title'));
        $description = Sanitizer::string($request->input('description'));

        $validator = (new Validator(['title' => $title]))->required('title')->max('title', 180);
        if ($validator->fails()) {
            Flash::set('danger', 'Please provide a valid title.');
            $this->redirect('/assistant/materials/' . (int) $id . '/edit');
        }

        CourseMaterial::updateMeta((int) $id, $title, $description);
        Flash::set('success', 'Material updated.');
        $this->redirect('/assistant');
    }

    public function delete(Request $request, string $id): void
    {
        $this->requireAssistant();

        $material = CourseMaterial::find((int) $id);
        if (!$material) {
            Flash::set('danger', 'Material not found.');
            $this->redirect('/assistant');
        }

        $userId = (int) Session::get('user_id');

        if (!CourseAssistant::isAssistant((int) $material['course_id'], $userId)) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'You cannot delete this material.',
            ]);
            return;
        }

        CourseMaterial::delete((int) $id);
        Flash::set('success', 'Material deleted.');
        $this->redirect('/assistant');
    }
}