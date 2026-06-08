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
            ->where(['Reviews.is_visible' => true])
            ->orderByDesc('Reviews.created_at')
            ->all();

        $this->set(compact('reviews'));
    }

    /**
     * Stores a customer review for moderation.
     */
    public function add()
    {
        $review = $this->Reviews->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $customer = $this->findOrCreateCustomer(
                (string)($data['name'] ?? ''),
                (string)($data['phone'] ?? '')
            );

            // Hiển thị error format CỤ THỂ (sai name hay phone) trước khi gom chung.
            if (!$customer && !empty($this->customerErrors)) {
                foreach ($this->customerErrors as $msg) {
                    $this->Flash->error($msg);
                }
            } elseif ($customer && $customer->customer_id && !empty($data['content'])) {
                $review = $this->Reviews->patchEntity($review, [
                    'customer_id' => $customer->customer_id,
                    'rating' => (int)$data['rating'],
                    'content' => trim((string)$data['content']),
                    'is_visible' => false,
                ]);

                if ($this->Reviews->save($review)) {
                    $this->Flash->success('Cảm ơn bạn đã gửi đánh giá. Đánh giá sẽ hiển thị sau khi quản lý duyệt.');

                    return $this->redirect(['action' => 'index']);
                }
                $this->Flash->error('Không thể gửi đánh giá. Vui lòng thử lại.');
            } else {
                $this->Flash->error('Vui lòng nhập đầy đủ tên, số điện thoại và nội dung đánh giá.');
            }
        }

        $this->set(compact('review'));
    }
}
