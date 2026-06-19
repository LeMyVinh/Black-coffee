<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     0.2.9
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\Controller;

use Cake\Controller\Controller;

/**
 * Application Controller
 *
 * Add your application-wide methods in the class below, your controllers
 * will inherit them.
 *
 * @link https://book.cakephp.org/5/en/controllers.html#the-app-controller
 */
class AppController extends Controller
{
    /**
     * Initialization hook method.
     *
     * Use this method to add common initialization code like loading components.
     *
     * e.g. `$this->loadComponent('FormProtection');`
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Flash');
        $this->loadComponent('Authentication.Authentication');
        // Note: do not explicitly load a Paginator component here to avoid
        // conflicts with framework-provided pagination handling. Controllers
        // can still call $this->paginate() as needed.

        /*
         * Enable the following component for recommended CakePHP form protection settings.
         * see https://book.cakephp.org/5/en/controllers/components/form-protection.html
         */
        //$this->loadComponent('FormProtection');
    }

    /**
     * Rate limit helper dựa trên session, dùng cho các action public mà attacker
     * có thể spam (Reservations::pay, Orders::pay…).
     *
     * Cách hoạt động:
     *   - Mỗi $bucket có 1 sliding window $windowSeconds với tối đa $limit lần gọi.
     *   - Mỗi lần gọi push timestamp vào session, prune entry quá hạn.
     *   - Vượt threshold → trả false. Caller responsible flash + redirect.
     *
     * Tradeoffs:
     *   - Session-based: client có thể clear cookie để reset → không 100% chống bot.
     *     Đủ cho đồ án + UX casual abuse. Production sẽ dùng Redis/Memcached per-IP.
     *   - Không tăng key theo phone vì khách spam pay() cho cùng 1 reservation, key
     *     đã đủ duy nhất khi caller include $bucket = "pay_reservation_{id}".
     *
     * @param string $bucket key định danh action (ví dụ "pay_reservation_42")
     * @param int $limit số request tối đa trong window
     * @param int $windowSeconds độ dài window (giây)
     * @return bool true nếu request được phép, false nếu vượt threshold.
     */
    protected function rateLimit(string $bucket, int $limit = 5, int $windowSeconds = 60): bool
    {
        $session = $this->request->getSession();
        $key = 'rl:' . $bucket;
        $now = time();
        $threshold = $now - $windowSeconds;

        $history = $session->read($key) ?? [];
        // Prune entry cũ.
        $history = array_values(array_filter($history, fn ($ts) => (int)$ts > $threshold));

        if (count($history) >= $limit) {
            return false;
        }

        $history[] = $now;
        $session->write($key, $history);
        return true;
    }

    /**
     * Stores the customer profile linked to the logged-in user in session.
     */
    protected function syncCustomerSession(): ?array
    {
        $identity = $this->request->getAttribute('identity');
        if (!$identity || $identity->get('role') !== 'user' || !$identity->get('customer_id')) {
            $this->request->getSession()->delete('CustomerAuth');
            return null;
        }

        $customer = $this->fetchTable('Customers')->find()
            ->where(['customer_id' => (int)$identity->get('customer_id')])
            ->first();

        if (!$customer) {
            $this->request->getSession()->delete('CustomerAuth');
            return null;
        }

        $profile = [
            'user_id' => (int)$identity->get('user_id'),
            'customer_id' => (int)$customer->customer_id,
            'name' => (string)$customer->name,
            'phone' => (string)$customer->phone,
            'image' => $customer->image ? (string)$customer->image : null,
        ];
        $this->request->getSession()->write('CustomerAuth', $profile);

        return $profile;
    }

    /**
     * Returns the customer profile for the logged-in customer account.
     */
    protected function loggedCustomerProfile(): ?array
    {
        $identity = $this->request->getAttribute('identity');
        if (!$identity || $identity->get('role') !== 'user') {
            return null;
        }

        $profile = $this->request->getSession()->read('CustomerAuth');
        if (
            $profile
            && (int)($profile['user_id'] ?? 0) === (int)$identity->get('user_id')
            && (
                !$identity->get('customer_id')
                || (int)($profile['customer_id'] ?? 0) === (int)$identity->get('customer_id')
            )
        ) {
            return $profile;
        }

        return $this->syncCustomerSession();
    }
}
