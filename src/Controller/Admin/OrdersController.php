<?php
declare(strict_types=1);

namespace App\Controller\Admin;

class OrdersController extends AppController
{
    public function index()
    {
        $searchQuery = $this->adminSearchQuery();
        $query = $this->Orders->find()
            // BUG FIX (#20): bỏ OrderDetails.Products khỏi list query để giảm tải.
            // Detail page (edit) sẽ load lại đầy đủ.
            ->contain(['Customers', 'Reservations'])
            ->orderByDesc('order_date');

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $or = [
                'Customers.name LIKE' => $like,
                'Customers.phone LIKE' => $like,
                'Orders.status LIKE' => $like,
                'Orders.payment_status LIKE' => $like,
                'Reservations.reservation_time LIKE' => $like,
            ];
            if (ctype_digit($searchQuery)) {
                $or['Orders.order_id'] = (int)$searchQuery;
            }
            $query->where(['OR' => $or]);
        }

        // BUG FIX (#14): paginate. Đồng thời bỏ contain OrderDetails.Products khỏi
        // list — list chỉ show summary, contain heavy gây N+1 (#20). View chi tiết
        // (edit/view) sẽ tự load lại.
        $this->paginate = ['limit' => 25, 'maxLimit' => 100];
        $orders = $this->paginate($query);

        $this->set(compact('orders', 'searchQuery'));
    }

    public function edit(int $id)
    {
        $order = $this->Orders->get($id, [
            'contain' => ['Customers', 'Reservations', 'OrderDetails.Products'],
        ]);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $order = $this->Orders->patchEntity($order, $this->request->getData());
            $paymentStatus = (string)$this->request->getData('payment_status');
            if ($paymentStatus === 'paid' && !$order->paid_at) {
                $order->paid_at = new \DateTimeImmutable('now');
            }
            if ($paymentStatus !== 'paid') {
                $order->paid_at = null;
            }

            if ($this->Orders->save($order)) {
                $this->Flash->success('Đã cập nhật trạng thái đơn hàng.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể cập nhật đơn hàng. Vui lòng kiểm tra dữ liệu.');
        }

        $statusOptions = $this->getStatusOptions();
        $paymentOptions = $this->getPaymentOptions();
        $this->set(compact('order', 'statusOptions', 'paymentOptions'));
    }

    protected function getStatusOptions(): array
    {
        return [
            'pending' => 'Đang xử lý',
            'confirmed' => 'Đã xác nhận',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];
    }

    protected function getPaymentOptions(): array
    {
        return [
            'unpaid' => 'Chưa thanh toán',
            'partial' => 'Thanh toán một phần',
            'paid' => 'Đã thanh toán',
        ];
    }
}
