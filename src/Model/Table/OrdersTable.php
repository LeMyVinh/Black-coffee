<?php
declare(strict_types=1);

/**
 * OrdersTable
 *
 * BUG FIX (#7): siết status / payment_status vào whitelist.
 */

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class OrdersTable extends Table
{
    /** State machine cho order workflow. */
    public const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];

    /**
     * State machine cho payment workflow.
     *   unpaid   → khách chưa thanh toán.
     *   awaiting → khách báo đã CK, chờ staff/admin verify.
     *   partial  → khách trả 1 phần (cọc).
     *   paid     → staff/admin verified đủ tiền.
     */
    public const PAYMENT_STATUSES = ['unpaid', 'awaiting', 'partial', 'paid'];

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('orders');
        $this->setDisplayField('order_id');
        $this->setPrimaryKey('order_id');

        $this->belongsTo('Customers', [
            'foreignKey' => 'customer_id',
        ]);
        $this->belongsTo('Reservations', [
            'foreignKey' => 'reservation_id',
        ]);
        $this->hasMany('OrderDetails', [
            'foreignKey' => 'order_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->numeric('total_amount')
            // Cho phép 0 chỉ trong edge case empty order, nhưng controller đã chặn.
            ->greaterThanOrEqual('total_amount', 0, 'Tổng tiền không hợp lệ.')
            ->allowEmptyString('total_amount');

        $validator
            ->scalar('status')
            ->maxLength('status', 20)
            ->inList('status', self::STATUSES, 'Trạng thái đơn không hợp lệ.')
            ->notEmptyString('status');

        $validator
            ->scalar('payment_status')
            ->maxLength('payment_status', 20)
            ->inList('payment_status', self::PAYMENT_STATUSES, 'Trạng thái thanh toán không hợp lệ.')
            ->notEmptyString('payment_status');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['customer_id'], 'Customers'), ['errorField' => 'customer_id']);
        $rules->add($rules->existsIn(['reservation_id'], 'Reservations', ['allowNullableNulls' => true]), [
            'errorField' => 'reservation_id',
        ]);

        return $rules;
    }
}
