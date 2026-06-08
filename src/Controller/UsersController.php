<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\CustomersTable;
use Cake\Event\EventInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Users Controller
 *
 * @property \App\Model\Table\UsersTable $Users
 */
class UsersController extends AppController
{
    use CustomerLookupTrait;

    private const AVATAR_SUBDIR = 'img' . DIRECTORY_SEPARATOR . 'customers';
    private const MAX_AVATAR_BYTES = 8 * 1024 * 1024; // 8 MB

    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['login', 'register']);
    }

    public function login()
    {
        $this->viewBuilder()->setLayout('auth');
        $this->request->allowMethod(['get', 'post']);
        $result = $this->Authentication->getResult();

        if ($result && $result->isValid()) {
            $identity = $this->request->getAttribute('identity');
            if ($identity && $identity->get('role') === 'admin') {
                return $this->redirect(['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'index']);
            }
            // Staff được đưa thẳng về trang Hồ sơ nhân viên (Employees/index) — landing page
            // chính của nhân viên, từ đó có quick links sang lịch làm, chấm công, đặt bàn, đơn món.
            // Edge case: nếu user vừa login đã có ?redirect= (ví dụ bị bounce từ trang khác),
            // ta tôn trọng redirect query thay vì cứng nhắc đẩy về Employees.
            if ($identity && $identity->get('role') === 'staff' && !$this->request->getQuery('redirect')) {
                return $this->redirect(['prefix' => false, 'controller' => 'Employees', 'action' => 'index']);
            }
            if ($identity && $identity->get('role') === 'user' && !$this->request->getQuery('redirect')) {
                $profile = $this->syncCustomerSession();
                if (!$profile) {
                    return $this->redirect(['controller' => 'Users', 'action' => 'profile']);
                }

                return $this->redirect(['controller' => 'Users', 'action' => 'account']);
            }

            $redirect = $this->request->getQuery('redirect', [
                'controller' => 'Pages',
                'action' => 'display',
                'home'
            ]);

            return $this->redirect($redirect);
        }

        if ($this->request->is('post') && !$result->isValid()) {
            $this->Flash->error(__('Tên đăng nhập hoặc mật khẩu không đúng.'));
        }
    }

    public function register()
    {
        $this->viewBuilder()->setLayout('auth');
        $user = $this->Users->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $customer = $this->findOrCreateCustomer(
                (string)($data['name'] ?? ''),
                (string)($data['phone'] ?? '')
            );

            if (!$customer && !empty($this->customerErrors)) {
                foreach ($this->customerErrors as $msg) {
                    $this->Flash->error($msg);
                }

                $this->set(compact('user'));
                return;
            }

            if ($customer) {
                $linkedUser = $this->Users->find()
                    ->where(['customer_id' => $customer->customer_id])
                    ->first();
                if ($linkedUser) {
                    $this->Flash->error('Số điện thoại này đã được gắn với một tài khoản khác.');
                    $this->set(compact('user'));
                    return;
                }
            }

            $data['role'] = 'user';
            $data['customer_id'] = $customer?->customer_id;
            $user = $this->Users->patchEntity($user, $data);

            if ($this->Users->save($user)) {
                $this->Flash->success(__('Tài khoản đã được tạo. Bạn có thể đăng nhập ngay.'));

                return $this->redirect(['action' => 'login']);
            }

            $this->Flash->error(__('Không thể tạo tài khoản. Vui lòng kiểm tra lại thông tin.'));
        }

        $this->set(compact('user'));
    }

    public function account()
    {
        $profile = $this->requireCustomerAccount();
        if ($profile === null) {
            return $this->redirect(['action' => 'profile']);
        }

        $orders = $this->fetchTable('Orders')->find()
            ->where(['customer_id' => $profile['customer_id']])
            ->orderByDesc('order_date')
            ->limit(5)
            ->all();
        $reservations = $this->fetchTable('Reservations')->find()
            ->contain(['CafeTables'])
            ->where(['Reservations.customer_id' => $profile['customer_id']])
            ->orderByDesc('reservation_time')
            ->limit(5)
            ->all();

        $this->set(compact('profile', 'orders', 'reservations'));
    }

    public function profile()
    {
        $identity = $this->request->getAttribute('identity');
        if (!$identity || $identity->get('role') !== 'user') {
            $this->Flash->error('Vui lòng đăng nhập bằng tài khoản khách hàng.');
            return $this->redirect(['action' => 'login']);
        }

        $profile = $this->loggedCustomerProfile();
        $customer = null;
        if ($profile) {
            $customer = $this->fetchTable('Customers')->get($profile['customer_id']);
        } elseif ($identity->get('customer_id')) {
            $customer = $this->fetchTable('Customers')->get((int)$identity->get('customer_id'));
        } else {
            $customer = $this->fetchTable('Customers')->newEmptyEntity();
        }

        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $errors = CustomersTable::validateContactInput(
                (string)($data['name'] ?? ''),
                (string)($data['phone'] ?? '')
            );

            if (!empty($errors)) {
                foreach ($errors as $msg) {
                    $this->Flash->error($msg);
                }
            } else {
                $normalizedPhone = CustomersTable::normalizePhone((string)$data['phone']);
                $existing = $this->fetchTable('Customers')->find()
                    ->where(['phone' => $normalizedPhone])
                    ->first();

                if ($existing && (!$customer->customer_id || (int)$existing->customer_id !== (int)$customer->customer_id)) {
                    $linkedUser = $this->Users->find()
                        ->where(['customer_id' => $existing->customer_id, 'user_id !=' => (int)$identity->get('user_id')])
                        ->first();
                    if ($linkedUser) {
                        $this->Flash->error('Số điện thoại này đã được gắn với tài khoản khác.');
                        $this->set(compact('customer'));
                        return;
                    }
                    $customer = $existing;
                }

                $previousImage = $customer->image ?? null;
                $avatarPath = $this->storeUploadedAvatar($this->request->getUploadedFile('image'));
                if ($avatarPath === false) {
                    $this->set(compact('customer'));
                    return;
                }

                $patchData = [
                    'name' => (string)$data['name'],
                    'phone' => $normalizedPhone,
                ];
                if (is_string($avatarPath)) {
                    $patchData['image'] = $avatarPath;
                }

                $customer = $this->fetchTable('Customers')->patchEntity($customer, $patchData);

                if ($this->fetchTable('Customers')->save($customer)) {
                    $user = $this->Users->get((int)$identity->get('user_id'));
                    $user = $this->Users->patchEntity($user, ['customer_id' => $customer->customer_id]);
                    $this->Users->save($user);

                    if ($previousImage && is_string($avatarPath)) {
                        $this->removeAvatarFile((string)$previousImage);
                    }

                    $this->request->getSession()->write('CustomerAuth', [
                        'user_id' => (int)$identity->get('user_id'),
                        'customer_id' => (int)$customer->customer_id,
                        'name' => (string)$customer->name,
                        'phone' => (string)$customer->phone,
                        'image' => $customer->image ? (string)$customer->image : null,
                    ]);

                    $this->Flash->success('Thông tin cá nhân đã được cập nhật.');
                    return $this->redirect(['action' => 'account']);
                }

                foreach ($customer->getErrors() as $msgs) {
                    foreach ($msgs as $msg) {
                        $this->Flash->error((string)$msg);
                    }
                }
            }
        }

        $this->set(compact('customer'));
    }

    public function orders()
    {
        $profile = $this->requireCustomerAccount();
        if ($profile === null) {
            return $this->redirect(['action' => 'profile']);
        }

        $orders = $this->fetchTable('Orders')->find()
            ->contain(['OrderDetails.Products'])
            ->where(['Orders.customer_id' => $profile['customer_id']])
            ->orderByDesc('Orders.order_date');

        $this->set('orders', $this->paginate($orders));
    }

    private function storeUploadedAvatar(?UploadedFileInterface $upload): string|false|null
    {
        if (!$upload || $upload->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($upload->getError() !== UPLOAD_ERR_OK) {
            match ($upload->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => $this->Flash->error(
                    'Ảnh quá lớn so với giới hạn máy chủ. Hãy chọn ảnh nhỏ hơn.'
                ),
                default => $this->Flash->error('Không thể tải ảnh lên. Vui lòng thử lại.'),
            };

            return false;
        }

        $size = $upload->getSize();
        if ($size !== null && $size > self::MAX_AVATAR_BYTES) {
            $this->Flash->error('Ảnh đại diện vượt quá 8 MB. Vui lòng chọn file nhỏ hơn.');
            return false;
        }

        $ext = $this->resolveAvatarExtension($upload);
        if ($ext === null) {
            $this->Flash->error('Không nhận dạng được ảnh. Hãy dùng JPEG, PNG, WebP hoặc GIF.');
            return false;
        }

        $dir = WWW_ROOT . self::AVATAR_SUBDIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $this->Flash->error('Không tạo được thư mục lưu ảnh.');
            return false;
        }

        $basename = uniqid('customer_', true) . '.' . $ext;
        $target = $dir . DIRECTORY_SEPARATOR . $basename;
        try {
            $upload->moveTo($target);
        } catch (\Throwable $e) {
            $this->Flash->error('Không lưu được ảnh.');
            return false;
        }

        return '/img/customers/' . $basename;
    }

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

        if (!str_starts_with($webPath, '/')) {
            return;
        }

        $relativePath = ltrim($webPath, '/');
        $fullPath = WWW_ROOT . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    public function reservations()
    {
        $profile = $this->requireCustomerAccount();
        if ($profile === null) {
            return $this->redirect(['action' => 'profile']);
        }

        $reservations = $this->fetchTable('Reservations')->find()
            ->contain(['CafeTables'])
            ->where(['Reservations.customer_id' => $profile['customer_id']])
            ->orderByDesc('Reservations.reservation_time');

        $this->set('reservations', $this->paginate($reservations));
    }

    public function logout()
    {
        $this->request->allowMethod(['get', 'post']);
        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            $this->Authentication->logout();
            $this->request->getSession()->delete('CustomerAuth');
            $this->Flash->success(__('Bạn đã đăng xuất khỏi Black Coffee.'));
        }

        return $this->redirect(['controller' => 'Users', 'action' => 'login']);
    }

    private function requireCustomerAccount(): ?array
    {
        $identity = $this->request->getAttribute('identity');
        if (!$identity || $identity->get('role') !== 'user') {
            $this->Flash->error('Vui lòng đăng nhập bằng tài khoản khách hàng.');
            return null;
        }

        $profile = $this->loggedCustomerProfile();
        if (!$profile) {
            $this->Flash->error('Vui lòng cập nhật thông tin cá nhân trước.');
            return null;
        }

        return $profile;
    }
}
