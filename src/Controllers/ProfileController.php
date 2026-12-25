<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Security\Sanitizer;
use App\Support\Flash;

final class ProfileController extends Controller
{
    private const MAX_AVATAR_BYTES = 2 * 1024 * 1024;
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    public function edit(Request $request): void
    {
        $userId = (int) Session::get('user_id');
        $user = User::find($userId);
        if (!$user) {
            $this->redirect('/login');
        }

        $this->view('profile/edit', [
            'title' => 'My profile',
            'user' => $user,
            'avatarUrl' => User::avatarUrl($user['avatar'] ?? null),
            'pendingName' => (string) ($user['pending_name'] ?? ''),
        ]);
    }

    public function update(Request $request): void
    {
        $userId = (int) Session::get('user_id');
        $user = User::find($userId);
        if (!$user) {
            $this->redirect('/login');
        }

        $name = Sanitizer::string($request->input('name'));
        $currentName = (string) ($user['name'] ?? '');
        $role = (string) Session::get('user_role', 'student');

        $validator = (new Validator(['name' => $name]))
            ->required('name')
            ->max('name', 120);

        if ($validator->fails()) {
            Flash::set('danger', 'Please provide a valid name.');
            $this->redirect('/profile');
        }

        $nameChanged = $name !== $currentName;
        $flashMessage = null;

        if ($nameChanged) {
            if ($role === 'admin') {
                $stmt = \App\Core\Database::connection()->prepare(
                    'UPDATE users SET name = :name, updated_at = NOW() WHERE id = :id'
                );
                $stmt->execute(['name' => $name, 'id' => $userId]);
                Session::set('user_name', $name);
                $flashMessage = 'Profile updated.';
            } else {
                User::requestNameChange($userId, $name);

                ApprovalRequest::create(
                    ApprovalRequest::ACTION_NAME_CHANGE,
                    $userId,
                    $userId,
                    ['new_name' => $name, 'old_name' => $currentName]
                );

                $flashMessage = 'Your name change is pending admin approval.';
            }
        }

        $avatarResult = $this->handleAvatarUpload($userId);
        if ($avatarResult === false) {
            Flash::set('warning', 'Avatar upload failed.');
            $this->redirect('/profile');
        }

        Flash::set('success', $flashMessage ?? 'Profile updated.');
        $this->redirect('/profile');
    }

    public function removeAvatar(Request $request): void
    {
        $userId = (int) Session::get('user_id');
        $user = User::find($userId);
        if ($user && !empty($user['avatar'])) {
            $path = $this->avatarDir() . '/' . $user['avatar'];
            if (is_file($path)) {
                @unlink($path);
            }
        }
        User::updateAvatar($userId, null);
        Flash::set('success', 'Avatar removed.');
        $this->redirect('/profile');
    }

    private function handleAvatarUpload(int $userId): ?bool
    {
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $file = $_FILES['avatar'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        if ($file['size'] > self::MAX_AVATAR_BYTES) {
            return false;
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            return false;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';

        if (!array_key_exists($mime, self::ALLOWED_MIMES)) {
            return false;
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $dir = $this->avatarDir();

        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            return false;
        }

        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            return false;
        }

        $existing = User::find($userId);
        if ($existing && !empty($existing['avatar'])) {
            $old = $dir . '/' . $existing['avatar'];
            if (is_file($old)) {
                @unlink($old);
            }
        }

        User::updateAvatar($userId, $filename);
        return true;
    }

    private function avatarDir(): string
    {
        return App::basePath('public/uploads/avatars');
    }
}