<?php
declare(strict_types=1);

namespace App\Controller\Admin;

class ProductsController extends AppController
{
    /**
     * Lists menu items grouped by category for admin maintenance.
     */
    public function index()
    {
        $categories = [
            'Italian / Cà Phê Ý',
            'Coffee / Cà Phê',
            'Fruit Tea / Trà Trái Cây',
            'Ice Blend / Đá Xay',
            'Milk Tea / Trà Sữa',
        ];

        $searchQuery = $this->adminSearchQuery();
        $query = $this->Products->find()
            ->orderByAsc('category')
            ->orderByAsc('name');

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $query->where([
                'OR' => [
                    'Products.name LIKE' => $like,
                    'Products.category LIKE' => $like,
                    'Products.description LIKE' => $like,
                ],
            ]);
        }

        $products = $query->all();

        $groupedProducts = [];
        foreach ($products as $product) {
            $key = $product->category ?: 'Chưa phân loại';
            $groupedProducts[$key][] = $product;
        }

        $this->set(compact('products', 'categories', 'groupedProducts', 'searchQuery'));
    }

    /**
     * Creates a new customer-facing menu item.
     */
    public function add()
    {
        $product = $this->Products->newEmptyEntity();

        if ($this->request->is('post')) {
            $product = $this->Products->patchEntity($product, $this->request->getData());
            if ($this->Products->save($product)) {
                $this->Flash->success('Đã thêm món.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể thêm món. Kiểm tra tên không trùng và giá > 0.');
        }

        $this->set(compact('product'));
    }

    /**
     * Updates a menu item, including whether customers can currently order it.
     */
    public function edit(int $id)
    {
        $product = $this->Products->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $product = $this->Products->patchEntity($product, $this->request->getData());
            if ($this->Products->save($product)) {
                $this->Flash->success('Đã cập nhật món.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể cập nhật món.');
        }

        $this->set(compact('product'));
    }

    /**
     * Deletes unused products and asks admins to disable used products instead.
     */
    public function delete(int $id)
    {
        $this->request->allowMethod(['post', 'delete']);
        $product = $this->Products->get($id);
        $usedCount = $this->fetchTable('OrderDetails')->find()
            ->where(['product_id' => $id])
            ->count();

        if ($usedCount > 0) {
            $this->Flash->error('Không được xóa món đã có trong đơn hàng. Hãy tắt trạng thái có thể đặt món.');

            return $this->redirect(['action' => 'index']);
        }

        if ($this->Products->delete($product)) {
            $this->Flash->success('Đã xóa món.');
        } else {
            $this->Flash->error('Không thể xóa món.');
        }

        return $this->redirect(['action' => 'index']);
    }
}
