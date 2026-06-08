<?php
declare(strict_types=1);

/**
 * Staff prefix base controller.
 *
 * Tác dụng (Vietnamese):
 *   File này là controller cha cho toàn bộ khu vực "/staff/...".
 *   Mọi action của nhân viên (Staff) sẽ kế thừa từ class này để bảo đảm:
 *     1. Người dùng đã đăng nhập (Authentication plugin xử lý).
 *     2. Tài khoản có role = 'staff' hoặc 'admin' (admin được xem mọi nơi).
 *     3. Layout mặc định dùng templates/layout/staff.php (UI gọn cho ca trực).
 *
 * Reasoning:
 *   - Tách prefix Staff thành namespace riêng (App\Controller\Staff) giúp:
 *       + Routes sạch (prefix('Staff') của CakePHP).
 *       + Bảo vệ tập trung trong beforeFilter() — không lặp guard ở từng action.
 *       + Khi mở rộng tính năng (Orders, Tables, Attendance…) chỉ cần thêm
 *         controller mới trong cùng namespace là tự động kế thừa guard.
 *
 * Edge cases đã xử lý:
 *   - Khách chưa login: ném ForbiddenException (KHÔNG silently redirect — giúp
 *     middleware Authentication tự bắt và redirect tới /login).
 *   - User role = 'user' (khách hàng) cố vào /staff/...: chặn bằng Forbidden.
 *   - User role = 'admin': vẫn được phép (admin có quyền tối thượng).
 *
 * Suggested improvements (chưa làm — để file gọn cho đồ án):
 *   - Tích hợp Authorization plugin (Cake\Authorization) để phân quyền chi tiết
 *     theo policy thay vì check role bằng string.
 *   - Audit log: ghi mỗi lần staff vào trang nhạy cảm (check-in, đổi trạng thái bàn).
 *   - Rate limit cho các action POST (check-in) để tránh double-click gây trùng.
 */

namespace App\Controller\Staff;

use App\Controller\AppController as BaseController;
use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;

class AppController extends BaseController
{
    /**
     * Cho phép các vai trò sau được vào prefix /staff/...
     * Admin được kế thừa quyền của staff (nguyên tắc least surprise khi đi tour).
     */
    protected const ALLOWED_ROLES = ['staff', 'admin'];

    /**
     * Hook beforeFilter chạy trước mọi action trong prefix Staff.
     *
     * - Gọi parent để giữ logic Authentication có sẵn ở App\Controller\AppController.
     * - Đọc identity từ request (do Authentication middleware đặt).
     * - Nếu không có identity (chưa login) hoặc role không hợp lệ → ForbiddenException.
     *
     * Lưu ý: không dùng $this->Flash->error rồi redirect ở đây vì:
     *   - beforeFilter chạy quá sớm, một số response/session edge case có thể bị nuốt.
     *   - Ném exception nhất quán với Admin\AppController, dễ test.
     */
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        $identity = $this->request->getAttribute('identity');
        $role = $identity?->get('role');

        if (!$identity || !in_array($role, self::ALLOWED_ROLES, true)) {
            throw new ForbiddenException('Bạn cần quyền nhân viên để truy cập khu vực này.');
        }
    }

    /**
     * Đặt layout 'staff' cho mọi template trong prefix Staff.
     *
     * Vì sao đặt ở beforeRender thay vì initialize:
     *   - beforeRender chạy ngay trước render — đảm bảo không bị override
     *     bởi viewBuilder ở các bước trung gian (ví dụ login redirect).
     */
    public function beforeRender(EventInterface $event)
    {
        parent::beforeRender($event);
        $this->viewBuilder()->setLayout('staff');
    }

    /**
     * Trim chuỗi từ query ?q= (dùng cho ô tìm kiếm danh sách booking).
     */
    protected function staffSearchQuery(): string
    {
        $q = $this->request->getQuery('q');

        return is_string($q) ? trim($q) : '';
    }

    /**
     * Escape ký tự đặc biệt của LIKE (%, _) để chống wildcard injection
     * khi staff nhập ô tìm kiếm. Cùng helper với khu vực Admin để hành vi nhất quán.
     */
    protected function escapeLike(string $raw): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $raw);
    }
}
