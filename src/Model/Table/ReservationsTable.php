<?php
declare(strict_types=1);

/**
 * ReservationsTable
 *
 * Validation siết chặt sau audit:
 *   - deposit_amount > 0 (không cho 0 / âm).
 *   - status, deposit_status nằm trong whitelist (state machine — bug #7).
 *   - number_of_people 1..50 và ≤ CafeTables.capacity (bug #6).
 *
 * Suggested improvements (chưa làm — cần migration):
 *   - DB CHECK status IN ('pending','confirmed','serving','completed','cancelled')
 *   - DB UNIQUE INDEX (table_id, reservation_time) → đóng race condition (#17)
 *   - DB CHECK deposit_amount > 0
 */

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ReservationsTable extends Table
{
    /**
     * State machine — trạng thái booking hợp lệ.
     * Không cho phép set chuỗi tuỳ ý (tránh "compleeted" / "Confirmed" → corrupt data).
     */
    public const STATUSES = ['pending', 'confirmed', 'serving', 'completed', 'cancelled'];

    /**
     * State machine — trạng thái cọc hợp lệ.
     *   unpaid   → khách chưa CK
     *   awaiting → khách báo đã CK, chờ admin verify
     *   paid     → admin đã verify
     */
    public const DEPOSIT_STATUSES = ['unpaid', 'awaiting', 'paid'];

    /**
     * Configures reservation relationships used by customer booking and admin management.
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('reservations');
        $this->setPrimaryKey('reservation_id');

        $this->belongsTo('Customers', [
            'foreignKey' => 'customer_id',
        ]);
        $this->belongsTo('CafeTables', [
            'foreignKey' => 'table_id',
        ]);
        $this->hasMany('Orders', [
            'foreignKey' => 'reservation_id',
        ]);
    }

    /**
     * Validates customer booking details before attempting to reserve a table.
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->dateTime('reservation_time')
            ->requirePresence('reservation_time', 'create')
            ->notEmptyDateTime('reservation_time', 'Vui lòng chọn thời gian đặt bàn.');

        $validator
            ->integer('number_of_people')
            // BUG FIX (#6): giới hạn 1..50 ở mức entity. Capacity-vs-table check
            // làm ở rule (buildRules) vì cần JOIN với CafeTables.
            ->greaterThan('number_of_people', 0, 'Số lượng khách phải lớn hơn 0.')
            ->lessThanOrEqual('number_of_people', 50, 'Số lượng khách tối đa 50 người.')
            ->requirePresence('number_of_people', 'create')
            ->notEmptyString('number_of_people', 'Vui lòng nhập số lượng khách.');

        $validator
            ->scalar('status')
            ->maxLength('status', 20)
            ->inList('status', self::STATUSES, 'Trạng thái không hợp lệ.')
            ->allowEmptyString('status');

        $validator
            ->numeric('deposit_amount')
            // BUG FIX (#5): bắt buộc > 0, không phải ≥ 0.
            ->greaterThan('deposit_amount', 0, 'Tiền cọc phải lớn hơn 0.')
            ->requirePresence('deposit_amount', 'create')
            ->notEmptyString('deposit_amount', 'Vui lòng nhập tiền cọc.');

        $validator
            ->scalar('deposit_status')
            ->maxLength('deposit_status', 20)
            ->inList('deposit_status', self::DEPOSIT_STATUSES, 'Trạng thái cọc không hợp lệ.')
            ->allowEmptyString('deposit_status');

        return $validator;
    }

    /**
     * Ensures reservations link to existing customers and cafe tables.
     *
     * BUG FIX (#6): thêm rule "số người ≤ capacity bàn" — cần truy DB nên đặt ở
     * buildRules (chạy lúc save, sau khi entity hoàn chỉnh).
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['customer_id'], 'Customers'), ['errorField' => 'customer_id']);
        $rules->add($rules->existsIn(['table_id'], 'CafeTables'), ['errorField' => 'table_id']);

        // Rule capacity: chỉ check khi cả 2 field tồn tại.
        $rules->add(
            function (EntityInterface $entity) {
                if (empty($entity->get('table_id')) || empty($entity->get('number_of_people'))) {
                    return true; // các rule khác sẽ chặn missing fields.
                }
                $table = $this->CafeTables->find()
                    ->select(['capacity'])
                    ->where(['table_id' => $entity->get('table_id')])
                    ->first();
                if (!$table || $table->capacity === null) {
                    return true; // không có capacity trong DB → bỏ qua check, để admin sửa.
                }
                return (int)$entity->get('number_of_people') <= (int)$table->capacity;
            },
            'capacityWithinTable',
            [
                'errorField' => 'number_of_people',
                'message' => 'Số khách vượt quá sức chứa của bàn đã chọn.',
            ]
        );

        return $rules;
    }
}
