<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use Psr\Http\Message\UploadedFileInterface;

class EmployeesController extends AppController
{
    private const DEFAULT_STAFF_PASSWORD = '123456';

    private const AVATAR_SUBDIR = 'img' . DIRECTORY_SEPARATOR . 'employees';

    private const MAX_AVATAR_BYTES = 2097152; // 2 MB

    public function index()
    {
        $searchQuery = $this->adminSearchQuery();
        $query = $this->Employees->find()
            ->contain(['Users'])
            ->orderByAsc('Employees.name');

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $query->where([
                'OR' => [
                    'Employees.name LIKE' => $like,
                    'Employees.phone LIKE' => $like,
                    'Employees.position LIKE' => $like,
                    'Users.username LIKE' => $like,
                    'Users.role LIKE' => $like,
                ],
            ]);
        }

        $employees = $query->all();

        $this->set(compact('employees', 'searchQuery'));
    }

    public function add()
    {
        $employee = $this->Employees->newEmptyEntity();
        $user = $this->fetchTable('Users')->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $users = $this->fetchTable('Users');
            $connection = $this->Employees->getConnection();

            $avatarPath = $this->storeUploadedAvatar($this->getAvatarUpload(), true);
            if ($avatarPath === false) {
                $this->set(compact('employee', 'user'));

                return;
            }

            $user = $users->patchEntity($user, [
                'username' => $data['username'] ?? null,
                'password' => self::DEFAULT_STAFF_PASSWORD,
                'role' => 'staff',
            ]);

            $saved = false;
            $connection->begin();
            try {
                if ($users->save($user)) {
                    $employee = $this->Employees->patchEntity($employee, [
                        'user_id' => $user->user_id,
                        'name' => $data['name'] ?? null,
                        'phone' => $data['phone'] ?? null,
                        'position' => $data['position'] ?? null,
                        'image' => $avatarPath,
                    ]);

                    if ($this->Employees->save($employee)) {
                        $connection->commit();
                        $saved = true;
                        $this->Flash->success(
                            'Đã thêm nhân viên. Mật khẩu đăng nhập mặc định là 123456 (nên đổi sau lần đăng nhập đầu tiên).'
                        );

                        return $this->redirect(['action' => 'index']);
                    }
                }
            } finally {
                if ($connection->inTransaction()) {
                    $connection->rollback();
                }
                if (!$saved && is_string($avatarPath) && $avatarPath !== '') {
                    $this->removeAvatarFile($avatarPath);
                }
            }

            $this->Flash->error('Không thể thêm nhân viên. Kiểm tra username (không trùng) và dữ liệu nhập.');
        }

        $this->set(compact('employee', 'user'));
    }

    public function edit(int $id)
    {
        $employee = $this->Employees->get($id, contain: ['Users']);
        $users = $this->fetchTable('Users');

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $previousImage = $employee->image ?? null;
            $connection = $this->Employees->getConnection();

            $upload = $this->getAvatarUpload();
            $newAvatar = null;
            if ($upload && $upload->getError() !== UPLOAD_ERR_NO_FILE) {
                $stored = $this->storeUploadedAvatar($upload, false);
                if ($stored === false) {
                    $this->set(compact('employee'));

                    return;
                }
                $newAvatar = $stored;
            }

            $userData = [
                'username' => $data['username'] ?? null,
                'role' => $data['role'] ?? 'staff',
            ];
            if (!empty($data['password'])) {
                $userData['password'] = $data['password'];
            }

            $employeePatch = [
                'name' => $data['name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'position' => $data['position'] ?? null,
            ];
            if ($newAvatar !== null) {
                $employeePatch['image'] = $newAvatar;
            }

            $employee = $this->Employees->patchEntity($employee, $employeePatch);
            $user = $users->patchEntity($employee->user, $userData);

            $connection->begin();
            if ($users->save($user) && $this->Employees->save($employee)) {
                $connection->commit();
                if ($newAvatar !== null && $previousImage) {
                    $this->removeAvatarFile((string)$previousImage);
                }
                $this->Flash->success('Đã cập nhật nhân viên.');

                return $this->redirect(['action' => 'index']);
            }

            $connection->rollback();
            if ($newAvatar !== null) {
                $this->removeAvatarFile($newAvatar);
            }
            $this->Flash->error('Không thể cập nhật nhân viên.');
        }

        $this->set(compact('employee'));
    }

    public function delete(int $id)
    {
        $this->request->allowMethod(['post', 'delete']);
        $employee = $this->Employees->get($id, contain: ['Users']);
        $avatarPath = $employee->image;

        $attendanceCount = $this->fetchTable('Attendance')->find()
            ->where(['employee_id' => $id])
            ->count();
        $scheduleCount = $this->fetchTable('Schedules')->find()
            ->where(['employee_id' => $id])
            ->count();

        if ($attendanceCount > 0 || $scheduleCount > 0) {
            $this->Flash->error('Không được xóa nhân viên đã có dữ liệu ca/chấm công. DB hiện tại chưa có trạng thái khóa tài khoản.');

            return $this->redirect(['action' => 'index']);
        }

        $connection = $this->Employees->getConnection();
        $connection->begin();
        if ($this->Employees->delete($employee) && $this->fetchTable('Users')->delete($employee->user)) {
            $connection->commit();
            $this->removeAvatarFile($avatarPath);
            $this->Flash->success('Đã xóa nhân viên.');
        } else {
            $connection->rollback();
            $this->Flash->error('Không thể xóa nhân viên.');
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * @return string|false|null Đường dẫn web `/img/employees/...`, false nếu lỗi, null nếu không upload (chỉ khi không bắt buộc).
     */
    private function storeUploadedAvatar(?UploadedFileInterface $upload, bool $required): string|false|null
    {
        if (!$upload || $upload->getError() === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                $this->Flash->error('Vui lòng chọn ảnh đại diện (JPEG, PNG, WebP hoặc GIF).');

                return false;
            }

            return null;
        }

        if ($upload->getError() !== UPLOAD_ERR_OK) {
            match ($upload->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => $this->Flash->error(
                    'Ảnh quá lớn so với giới hạn máy chủ (PHP upload_max_filesize / post_max_size). ' .
                    'Hãy chọn ảnh nhỏ hơn (khuyến nghị dưới 2 MB) hoặc tăng giới hạn trong php.ini của PHP đang chạy server.'
                ),
                default => $this->Flash->error('Không thể tải ảnh lên. Vui lòng thử lại.'),
            };

            return false;
        }

        $size = $upload->getSize();
        if ($size !== null && $size > self::MAX_AVATAR_BYTES) {
            $this->Flash->error('Ảnh đại diện vượt quá 2 MB. Vui lòng chọn file nhỏ hơn.');

            return false;
        }

        $ext = $this->resolveAvatarExtension($upload);
        if ($ext === null) {
            $this->Flash->error(
                'Không nhận dạng được ảnh. Hãy dùng JPEG, PNG, WebP hoặc GIF. ' .
                'Ảnh HEIC từ iPhone cần đổi sang JPEG trong Ảnh trước khi tải lên.'
            );

            return false;
        }

        $dir = WWW_ROOT . self::AVATAR_SUBDIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $this->Flash->error('Không tạo được thư mục lưu ảnh.');

            return false;
        }

        $basename = uniqid('emp_', true) . '.' . $ext;
        $target = $dir . DIRECTORY_SEPARATOR . $basename;
        try {
            $upload->moveTo($target);
        } catch (\Throwable $e) {
            $this->Flash->error('Không lưu được ảnh.');

            return false;
        }

        return '/img/employees/' . $basename;
    }

    /**
     * File upload từ form Cake (name="image") hoặc name lồng "employees[image]".
     */
    private function getAvatarUpload(): ?UploadedFileInterface
    {
        foreach (['image', 'employees.image'] as $path) {
            $file = $this->request->getUploadedFile($path);
            if ($file instanceof UploadedFileInterface) {
                return $file;
            }
        }

        return null;
    }

    /**
     * Xác định phần mở rộng file ảnh hợp lệ (MIME từ client không tin cậy trên mobile/Safari).
     */
    private function resolveAvatarExtension(UploadedFileInterface $upload): ?string
    {
        $byMime = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/pjpeg' => 'jpg',
            'image/png' => 'png',
            'image/x-png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];

        $clientMime = strtolower((string)$upload->getClientMediaType());
        if ($clientMime !== '' && isset($byMime[$clientMime])) {
            return $byMime[$clientMime];
        }

        $name = $upload->getClientFilename();
        if ($name) {
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $allowedExt = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'gif' => 'gif'];
            if (isset($allowedExt[$ext])) {
                return $allowedExt[$ext];
            }
        }

        try {
            $stream = $upload->getStream();
            $stream->rewind();
            $buf = $stream->read(16384);
            $stream->rewind();
            if ($buf !== '') {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $detected = strtolower((string)$finfo->buffer($buf));
                if (isset($byMime[$detected])) {
                    return $byMime[$detected];
                }
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    private function removeAvatarFile(?string $webPath): void
    {
        if ($webPath === null || $webPath === '') {
            return;
        }
        if (!str_starts_with($webPath, '/img/employees/')) {
            return;
        }

        $relativePath = ltrim($webPath, '/');
        $fullPath = WWW_ROOT . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}
