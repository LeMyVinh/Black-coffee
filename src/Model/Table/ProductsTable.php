<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ProductsTable extends Table
{
    /**
     * Configures product records and their order-detail association.
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('products');
        $this->setDisplayField('name');
        $this->setPrimaryKey('product_id');

        $this->hasMany('OrderDetails', [
            'foreignKey' => 'product_id',
        ]);
    }

    /**
     * Validates menu items shown to customers.
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('name')
            ->maxLength('name', 100)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Vui lòng nhập tên món.');

        $validator
            ->decimal('price')
            ->greaterThan('price', 0, 'Giá món phải lớn hơn 0.')
            ->requirePresence('price', 'create')
            ->notEmptyString('price', 'Vui lòng nhập giá món.');

        $validator
            ->scalar('description')
            ->allowEmptyString('description');

        $validator
            ->scalar('image')
            ->maxLength('image', 255)
            ->allowEmptyString('image');

        $validator
            ->scalar('category')
            ->maxLength('category', 100)
            ->requirePresence('category', 'create')
            ->notEmptyString('category', 'Vui lòng chọn loại món.');

        $validator
            ->boolean('is_available')
            ->allowEmptyString('is_available');

        return $validator;
    }

    /**
     * Keeps customer-facing menu names unique so carts and admin search stay clear.
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['name'], 'Tên món đã tồn tại.'), ['errorField' => 'name']);

        return $rules;
    }
}
