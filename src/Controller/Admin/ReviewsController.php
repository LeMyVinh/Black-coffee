<?php
declare(strict_types=1);

namespace App\Controller\Admin;

class ReviewsController extends AppController
{
    public function index()
    {
        $searchQuery = $this->adminSearchQuery();
        $query = $this->Reviews->find()
            ->contain(['Customers'])
            ->orderByDesc('Reviews.created_at');

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $or = [
                'Reviews.content LIKE' => $like,
                'Customers.name LIKE' => $like,
                'Customers.phone LIKE' => $like,
            ];
            if (ctype_digit($searchQuery)) {
                $or['Reviews.review_id'] = (int)$searchQuery;
                $or['Reviews.rating'] = (int)$searchQuery;
            }
            $query->where(['OR' => $or]);
        }

        $reviews = $query->all();

        $this->set(compact('reviews', 'searchQuery'));
    }

    public function edit(int $id)
    {
        $review = $this->Reviews->get($id, [
            'contain' => ['Customers'],
        ]);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $review = $this->Reviews->patchEntity($review, $this->request->getData());
            if ($this->Reviews->save($review)) {
                $this->Flash->success('Đã cập nhật đánh giá.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể cập nhật đánh giá.');
        }

        $this->set(compact('review'));
    }
}
