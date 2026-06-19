<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\CustomersTable;
use Cake\Database\Exception\DatabaseException;
use Cake\Event\EventInterface;
use Cake\I18n\FrozenTime;

class ReservationsController extends AppController
{
    use CustomerLookupTrait;

    /**
     * Allows public visitors to book, check, and pay deposits for reservations.
     */
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['index', 'add', 'status', 'pay', 'available']);
    }

    /**
     * Shows table availability for a requested reservation time.
     */
    public function index()
    {
        $tables = $this->fetchTable('CafeTables')->find('list', [
            'keyField' => 'table_id',
            'valueField' => 'table_number',
        ])->orderByAsc('table_number')->all();

        // Provide full table array for the view fallback (avoid undefined variable warnings)
        $cafeTable = $this->fetchTable('CafeTables');
        $schema = $cafeTable->getSchema();
        $select = ['table_id', 'table_number', 'capacity', 'status'];
        if ($schema->hasColumn('pos_x') && $schema->hasColumn('pos_y')) {
            $select[] = 'pos_x';
            $select[] = 'pos_y';
        }
        $allTables = $cafeTable->find()
            ->select($select)
            ->orderAsc('table_number')
            ->all()
            ->toArray();

        $availableTables = [];
        $reservationTime = $this->request->getQuery('reservation_time');
        if ($reservationTime) {
            $availableTables = $this->getAvailableTableIds($reservationTime);
        }

        $this->set(compact('tables', 'availableTables', 'reservationTime'));
    }

    /**
     * Creates a pending table reservation after validating time, table, and deposit.
     */
    public function add()
    {
        $reservation = $this->fetchTable('Reservations')->newEmptyEntity();
        $customerProfile = $this->loggedCustomerProfile();
        $tables = $this->fetchTable('CafeTables')->find('list', [
            'keyField' => 'table_id',
            'valueField' => 'table_number',
        ])->orderByAsc('table_number')->all();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            if ($customerProfile) {
                $customer = $this->fetchTable('Customers')->get($customerProfile['customer_id']);
            } else {
                $customer = $this->findOrCreateCustomer(
                    (string)($data['name'] ?? ''),
                    (string)($data['phone'] ?? '')
                );
            }

            $reservationTime = trim((string)($data['reservation_time'] ?? ''));
            $tableId = (int)($data['table_id'] ?? 0);
            $peopleCount = (int)($data['number_of_people'] ?? 0);

            // BUG FIX (#21): KHÔNG dùng $data['deposit_amount'] từ client (hidden
            // field có thể bị sửa bằng DevTools). Tính lại server-side theo số người.
            $depositAmount = self::calculateDeposit($peopleCount);

            // Nếu validation customer fail, ưu tiên flash error CỤ THỂ trước.
            // Tách thông báo theo field giúp khách biết sửa name hay phone.
            if (!$customer && !empty($this->customerErrors)) {
                foreach ($this->customerErrors as $msg) {
                    $this->Flash->error($msg);
                }
            } elseif (!$this->isReservationTimeAllowed($reservationTime)) {
                $this->Flash->error('Black Coffee chỉ nhận đặt bàn từ 06:00 đến 22:00 và cho thời gian trong tương lai.');
            } elseif ($customer && $reservationTime && $tableId && $peopleCount > 0) {
                $reservation = $this->fetchTable('Reservations')->patchEntity($reservation, [
                    'customer_id' => $customer->customer_id,
                    'table_id' => $tableId,
                    'reservation_time' => $reservationTime,
                    'number_of_people' => $peopleCount,
                    'status' => 'pending',
                    'deposit_amount' => $depositAmount,
                    'deposit_status' => 'unpaid',
                ]);

                if ($reservation->hasErrors()) {
                    foreach ($reservation->getErrors() as $msgs) {
                        foreach ($msgs as $msg) {
                            $this->Flash->error((string)$msg);
                        }
                    }
                } elseif ($this->isTableAvailable($tableId, $reservationTime)) {
                    try {
                        if ($this->fetchTable('Reservations')->save($reservation)) {
                            $this->Flash->success('Đặt bàn thành công. Vui lòng thanh toán tiền cọc để xác nhận.');

                            return $this->redirect(['action' => 'status', $reservation->reservation_id]);
                        }
                        // Save fail nhưng không ném exception → in lỗi entity.
                        $cafeTable = $this->fetchTable('CafeTables');
                        $schema = $cafeTable->getSchema();
                        $select = ['table_id', 'table_number', 'capacity', 'status'];
                        if ($schema->hasColumn('pos_x') && $schema->hasColumn('pos_y')) {
                            $select[] = 'pos_x';
                            $select[] = 'pos_y';
                        }
                        // Ensure $allTables is populated for the view fallback
                        $allTables = $cafeTable->find()
                            ->select($select)
                            ->orderAsc('table_number')
                            ->all()
                            ->toArray();
                    } catch (DatabaseException) {
                        // Lý do bỏ tên biến: chỉ cần biết đụng unique-index race
                        // (2 khách click cùng giây), không log chi tiết exception ở đây.
                        $this->Flash->error('Bàn vừa được khách khác đặt. Vui lòng chọn bàn hoặc thời gian khác.');
                    }
                } else {
                    $this->Flash->error('Bàn đã được đặt vào thời gian này. Vui lòng chọn bàn khác hoặc thời gian khác.');
                }
            } else {
                $this->Flash->error('Vui lòng nhập đầy đủ thông tin đặt bàn.');
            }
        }

        // Ensure $allTables is always defined for the view fallback.
        if (!isset($allTables)) {
            $cafeTable = $this->fetchTable('CafeTables');
            $schema = $cafeTable->getSchema();
            $select = ['table_id', 'table_number', 'capacity', 'status'];
            if ($schema->hasColumn('pos_x') && $schema->hasColumn('pos_y')) {
                $select[] = 'pos_x';
                $select[] = 'pos_y';
            }
            $allTables = $cafeTable->find()
                ->select($select)
                ->orderAsc('table_number')
                ->all()
                ->toArray();
        }

        $this->set(compact('reservation', 'tables', 'customerProfile', 'allTables'));
    }

    /**
     * Returns JSON describing cafe tables and availability for a given time.
     * Used by the client-side floorplan to render selectable tables.
     */
    public function available()
    {
        $this->request->allowMethod(['get']);
        $reservationTime = (string)$this->request->getQuery('reservation_time');

        $cafeTable = $this->fetchTable('CafeTables');
        $schema = $cafeTable->getSchema();
        $select = ['table_id', 'table_number', 'capacity', 'status'];
        if ($schema->hasColumn('pos_x') && $schema->hasColumn('pos_y')) {
            $select[] = 'pos_x';
            $select[] = 'pos_y';
        }
        $tables = $cafeTable->find()
            ->select($select)
            ->orderAsc('table_number')
            ->all()
            ->toArray();

        $availableIds = [];
        if ($reservationTime) {
            $availableIds = $this->getAvailableTableIds($reservationTime);
        }

        $out = array_map(function ($t) use ($availableIds) {
            return [
                'table_id' => (int)$t->table_id,
                'table_number' => $t->table_number,
                'capacity' => (int)$t->capacity,
                'status' => $t->status,
                'is_available' => in_array($t->table_id, $availableIds, true),
            ];
        }, $tables);

        $this->set(compact('out'));
        $this->viewBuilder()->setClassName('Json');
        $this->viewBuilder()->setOption('serialize', ['out']);
    }

    /**
     * Tính tiền cọc theo số người — server-side authoritative.
     *
     * Quy tắc thống nhất với JS ở view (templates/Reservations/add.php):
     *   1..2 người : 20.000₫
     *   3..4 người : 30.000₫
     *   5+   người : 50.000₫
     *
     * Server-side là source of truth → khách dù chỉnh hidden field DevTools cũng
     * không bypass được. JS chỉ để hiển thị estimate trên UI.
     */
    public static function calculateDeposit(int $people): int
    {
        if ($people <= 0) {
            return 0;
        }
        if ($people <= 2) {
            return 20000;
        }
        if ($people <= 4) {
            return 30000;
        }
        return 50000;
    }

    /**
     * Displays a reservation directly by id or finds the latest booking by phone.
     *
     * Validation:
     *   - $phone (nếu có) phải đúng format SĐT VN. Khách nhập chữ → reject Flash.
     *   - Phone được normalize trước khi query (chống "+84..." vs "0...").
     */
    public function status(?int $id = null)
    {
        $reservation = null;
        $rawPhone = (string)($this->request->getData('phone') ?: $this->request->getQuery('phone'));
        $phone = trim($rawPhone);

        if ($id) {
            $reservation = $this->fetchTable('Reservations')->get($id, [
                'contain' => ['Customers', 'CafeTables'],
            ]);
        } elseif ($this->request->is('post') && $phone !== '') {
            $errors = CustomersTable::validateContactInput(null, $phone);
            if (!empty($errors['phone'])) {
                $this->Flash->error($errors['phone']);
            } else {
                $normalized = CustomersTable::normalizePhone($phone);
                $reservation = $this->fetchTable('Reservations')->find()
                    ->contain(['Customers', 'CafeTables'])
                    ->where(['Customers.phone' => $normalized])
                    ->orderByDesc('reservation_time')
                    ->first();
                if (!$reservation) {
                    $this->Flash->error('Không tìm thấy đặt bàn với số điện thoại này.');
                }
                // Đẩy bản đã normalize ra view để input không còn dấu cách lẻ.
                $phone = $normalized;
            }
        }

        $this->set(compact('reservation', 'phone'));
    }

    /**
     * Khách hàng KHAI BÁO đã chuyển khoản tiền cọc.
     *
     * QUAN TRỌNG — Luồng nghiệp vụ đúng:
     *   1. Khách đặt bàn (add)        → status=pending,   deposit_status=unpaid
     *   2. Khách quét QR chuyển khoản → tiền vào MB Bank ngoài hệ thống
     *   3. Khách bấm nút "Tôi đã chuyển khoản" (action này)
     *        → status=pending,   deposit_status='awaiting'   (chờ admin verify)
     *        → ghi paid_at = now() để admin biết thời điểm khách báo
     *   4. Admin (Admin\ReservationsController::confirmDeposit) kiểm tra app
     *      ngân hàng, nếu thấy tiền vào → bấm Xác nhận
     *        → status='confirmed', deposit_status='paid'
     *   5. Staff đăng nhập mới thấy booking 'confirmed' để check-in.
     *
     * Khách hàng KHÔNG ĐƯỢC tự set deposit_status='paid' — đó là quyền admin.
     *
     * Edge cases:
     *   - Đã 'paid' (admin đã xác nhận trước rồi): reject, không cho khai báo lại.
     *   - Đã 'awaiting' rồi: reject (tránh khách spam → tránh ghi đè paid_at).
     *   - SĐT không khớp: reject để chống người lạ thay khách bấm xác nhận.
     */
    public function pay(int $id)
    {
        $reservation = $this->fetchTable('Reservations')->get($id, [
            'contain' => ['Customers'],
        ]);

        if ($this->request->is('post')) {
            // BUG FIX (#4): rate limit — chống spam click → tạo nhiều record awaiting.
            // Bucket gồm $id để khách thao tác trên các booking khác không bị share quota.
            if (!$this->rateLimit('pay_reservation_' . $id, 3, 60)) {
                $this->Flash->error('Bạn thao tác quá nhanh. Vui lòng đợi 1 phút rồi thử lại.');
                return $this->redirect(['action' => 'status', $id]);
            }

            $data = $this->request->getData();
            $rawPhone = (string)($data['phone'] ?? '');

            // 1) Validate FORMAT trước (chống khách nhập "abc"/"090@123" rồi mới so khớp).
            $phoneErrors = CustomersTable::validateContactInput(null, $rawPhone);
            // 2) Normalize để so trùng với phone đã chuẩn hoá trong DB.
            $phone = CustomersTable::normalizePhone($rawPhone);

            if (!empty($phoneErrors['phone'])) {
                $this->Flash->error($phoneErrors['phone']);
            } elseif ($reservation->customer && $reservation->customer->phone !== $phone) {
                $this->Flash->error('Số điện thoại không khớp với thông tin đặt bàn. Vui lòng thử lại.');
            } elseif ($reservation->deposit_status === 'paid') {
                $this->Flash->error('Đặt cọc của bạn đã được quản lý xác nhận.');
            } elseif ($reservation->deposit_status === 'awaiting') {
                $this->Flash->error('Hệ thống đã ghi nhận. Quản lý đang kiểm tra giao dịch của bạn (trong vòng 30 phút).');
            } else {
                // CHỈ ghi nhận "khách báo đã CK" — KHÔNG set paid.
                $reservation->deposit_status = 'awaiting';
                // Giữ status='pending' (chưa confirmed) — admin mới có quyền confirm.
                $reservation->paid_at = date('Y-m-d H:i:s'); // thời điểm khách báo

                if ($this->fetchTable('Reservations')->save($reservation)) {
                    $this->Flash->success('Đã ghi nhận báo cáo chuyển khoản. Quản lý sẽ xác nhận trong vòng 30 phút.');

                    return $this->redirect(['action' => 'status', $reservation->reservation_id]);
                }
                $this->Flash->error('Không thể ghi nhận. Vui lòng thử lại.');
            }
        }

        $this->set(compact('reservation'));
    }

    /**
     * Returns table ids that are not already reserved for the requested moment.
     */
    protected function getAvailableTableIds(string $reservationTime): array
    {
        $reserved = $this->fetchTable('Reservations')->find()
            ->select(['table_id'])
            ->where(['reservation_time' => $reservationTime])
            ->all()
            ->extract('table_id')
            ->toArray();

        $allTables = $this->fetchTable('CafeTables')->find()
            ->select(['table_id'])
            ->all()
            ->extract('table_id')
            ->toArray();

        return array_values(array_diff($allTables, $reserved));
    }

    /**
     * Checks availability before save; the database unique index is the final guard.
     */
    protected function isTableAvailable(int $tableId, string $reservationTime): bool
    {
        $count = $this->fetchTable('Reservations')->find()
            ->where([
                'table_id' => $tableId,
                'reservation_time' => $reservationTime,
            ])
            ->count();

        return $count === 0;
    }

    /**
     * Applies Black Coffee's single-branch booking window: future times from 06:00-22:00.
     */
    protected function isReservationTimeAllowed(string $reservationTime): bool
    {
        try {
            $time = FrozenTime::parse($reservationTime);
        } catch (\Exception) {
            // Không cần ràng exception → input string không parse được => time không hợp lệ.
            return false;
        }

        $clock = $time->format('H:i:s');

        return $time->greaterThan(FrozenTime::now()) && $clock >= '06:00:00' && $clock < '22:00:00';
    }
}
