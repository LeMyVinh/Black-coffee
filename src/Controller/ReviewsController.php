<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;

class ReviewsController extends AppController
{
    use CustomerLookupTrait;

    /**
     * Allows visitors to read approved reviews and submit new feedback.
     */
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['index', 'add']);
    }

    /**
     * Lists only reviews that admins have approved for public display.
     */
    public function index()
    {
        $reviews = $this->Reviews->find()
            ->contain(['Customers'])
            // Chỉ hiển thị đánh giá toàn quán — không gắn món cụ thể.
            ->where([
                'Reviews.is_visible' => true,
                'Reviews.product_id IS' => null,
            ])
            ->orderByDesc('Reviews.created_at')
            ->all();

        $this->set(compact('reviews'));
    }

    /**
     * Stores a customer review for moderation.
     */
    public function add()
    {
        // Chặn URL cũ dạng /reviews/add?product_id=… (đánh giá món đã bị vô hiệu).
        if ((int)$this->request->getQuery('product_id', 0) > 0) {
            $this->Flash->error('Hệ thống chỉ nhận đánh giá về trải nghiệm quán, không đánh giá từng món.');
            return $this->redirect(['action' => 'add']);
        }

        $review = $this->Reviews->newEmptyEntity();
        $customerProfile = $this->loggedCustomerProfile();

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            // BUG FIX: Chặn đánh giá theo món — nghiệp vụ chỉ cho phép đánh giá quán.
            if (!empty($data['product_id'])) {
                $this->Flash->error('Hệ thống chỉ nhận đánh giá về trải nghiệm quán, không đánh giá từng món.');
                return $this->redirect(['action' => 'add']);
            }

            // Khi user đã đăng nhập, ưu tiên dữ liệu từ tài khoản (chống tampering qua form).
            $name = $customerProfile['name'] ?? (string)($data['name'] ?? '');
            $phone = $customerProfile['phone'] ?? (string)($data['phone'] ?? '');

            $customer = $this->findOrCreateCustomer($name, $phone);

            // Hiển thị error format CỤ THỂ (sai name hay phone) trước khi gom chung.
            if (!$customer && !empty($this->customerErrors)) {
                foreach ($this->customerErrors as $msg) {
                    $this->Flash->error($msg);
                }
            } elseif ($customer && $customer->customer_id && !empty($data['content'])) {
                $reviewData = [
                    'customer_id' => $customer->customer_id,
                    'rating' => (int)$data['rating'],
                    'content' => trim((string)$data['content']),
                    'is_visible' => false,
                    // product_id luôn null — đánh giá toàn quán.
                    'product_id' => null,
                ];
                $review = $this->Reviews->patchEntity($review, $reviewData);

                if ($this->Reviews->save($review)) {
                    $this->Flash->success('Cảm ơn bạn đã gửi đánh giá. Đánh giá sẽ hiển thị sau khi quản lý duyệt.');

                    return $this->redirect(['action' => 'index']);
                }
                $this->Flash->error('Không thể gửi đánh giá. Vui lòng thử lại.');
            } else {
                $this->Flash->error('Vui lòng nhập đầy đủ tên, số điện thoại và nội dung đánh giá.');
            }
        }

        // BUG FIX: Pre-fill form khi đã đăng nhập.
        // Form->create($review) không bind được field name/phone (không thuộc entity Review)
        // → truyền default riêng qua $formDefaults thay vì dựa vào 'value' trong control.
        $formDefaults = [
            'name' => $customerProfile['name'] ?? '',
            'phone' => $customerProfile['phone'] ?? '',
        ];

        $this->set(compact('review', 'customerProfile', 'formDefaults'));
    }
}
