<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class OrderDetailsTable extends Table
{
    /**
     * Configures table name, primary key, and associations used by checkout/admin order views.
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('order_details');
        $this->setPrimaryKey('order_detail_id');

        $this->belongsTo('Orders', [
            'foreignKey' => 'order_id',
        ]);
        $this->belongsTo('Products', [
            'foreignKey' => 'product_id',
        ]);
    }

    /**
     * Validates customer order line items before they are saved with an order.
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('quantity')
            ->greaterThan('quantity', 0, 'Số lượng phải lớn hơn 0.')
            ->requirePresence('quantity', 'create')
            ->notEmptyString('quantity', 'Vui lòng chọn số lượng.');

        $validator
            ->decimal('price')
            // BUG FIX (#13): bắt buộc > 0, không phải ≥ 0. Tránh đơn ghost-priced 0₫.
            ->greaterThan('price', 0, 'Giá món phải lớn hơn 0.')
            ->requirePresence('price', 'create')
            ->notEmptyString('price', 'Vui lòng nhập giá món.');

        $validator
            ->scalar('note')
            ->maxLength('note', 255, 'Ghi chú tối đa 255 ký tự.')
            ->allowEmptyString('note');

        return $validator;
    }
}
