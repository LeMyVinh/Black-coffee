<?php
declare(strict_types=1);

namespace App\Controller\Admin;

class RequestsController extends AppController
{
    /**
     * Lists employee and customer requests in one searchable admin queue.
     */
    public function index()
    {
        $searchQuery = $this->adminSearchQuery();
        $query = $this->Requests->find()
            ->contain(['Employees', 'Customers'])
            ->leftJoinWith('Employees')
            ->leftJoinWith('Customers')
            ->orderByDesc('Requests.created_at');

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $or = [
                'Requests.subject LIKE' => $like,
                'Requests.message LIKE' => $like,
                'Requests.type LIKE' => $like,
                'Requests.status LIKE' => $like,
                'Employees.name LIKE' => $like,
                'Customers.name LIKE' => $like,
                'Customers.phone LIKE' => $like,
            ];
            if (ctype_digit($searchQuery)) {
                $or['Requests.request_id'] = (int)$searchQuery;
            }
            $query->where(['OR' => $or]);
        }

        $requests = $query->all();

        $this->set(compact('requests', 'searchQuery'));
    }

    /**
     * Lets admins review a request and update its processing status.
     */
    public function edit(int $id)
    {
        $request = $this->Requests->get($id, [
            'contain' => ['Employees', 'Customers'],
        ]);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $request = $this->Requests->patchEntity($request, $this->request->getData());
            if ($this->Requests->save($request)) {
                $this->Flash->success('Đã cập nhật trạng thái yêu cầu.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể cập nhật yêu cầu.');
        }

        $statusOptions = [
            'pending' => 'Chờ xử lý',
            'approved' => 'Đồng ý',
            'rejected' => 'Từ chối',
        ];
        $this->set(compact('request', 'statusOptions'));
    }
}
