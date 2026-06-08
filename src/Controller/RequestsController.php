<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;

class RequestsController extends AppController
{
    use CustomerLookupTrait;

    /**
     * Allows customers to send support/contact requests without an account.
     */
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['add']);
    }

    /**
     * Creates a customer request and places it in the admin request queue.
     */
    public function add()
    {
        $request = $this->Requests->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $customer = $this->findOrCreateCustomer(
                trim((string)($data['name'] ?? '')),
                trim((string)($data['phone'] ?? ''))
            );

            if ($customer && $customer->customer_id) {
                $request = $this->Requests->patchEntity($request, [
                    'customer_id' => $customer->customer_id,
                    'type' => 'customer_contact',
                    'subject' => trim((string)($data['subject'] ?? '')),
                    'message' => trim((string)($data['message'] ?? '')),
                    'status' => 'pending',
                ]);

                if ($this->Requests->save($request)) {
                    $this->Flash->success('Yêu cầu của bạn đã được gửi. Black Coffee sẽ phản hồi sớm nhất.');

                    return $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
                }
                $this->Flash->error('Không thể gửi yêu cầu. Vui lòng kiểm tra nội dung và thử lại.');
            } else {
                $this->Flash->error('Vui lòng nhập họ tên và số điện thoại để Black Coffee liên hệ lại.');
            }
        }

        $this->set(compact('request'));
    }
}
