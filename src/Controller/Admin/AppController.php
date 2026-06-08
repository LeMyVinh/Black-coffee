<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AppController as BaseController;
use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;

class AppController extends BaseController
{
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        $identity = $this->request->getAttribute('identity');
        if (!$identity || $identity->get('role') !== 'admin') {
            throw new ForbiddenException('Bạn cần quyền admin để truy cập khu vực này.');
        }
    }

    /**
     * Chuỗi tìm kiếm từ query `q` (GET).
     */
    protected function adminSearchQuery(): string
    {
        $q = $this->request->getQuery('q');

        return is_string($q) ? trim($q) : '';
    }

    /**
     * Escape ký tự đặc biệt của LIKE (%, _) để tránh wildcard injection.
     */
    protected function escapeLike(string $raw): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $raw);
    }

    public function beforeRender(EventInterface $event)
    {
        parent::beforeRender($event);
        $this->viewBuilder()->setLayout('admin');
    }
}
