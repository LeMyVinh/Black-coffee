<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class RequestsTable extends Table
{
    /**
     * Configures the shared request queue for both employees and customers.
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('requests');
        $this->setDisplayField('type');
        $this->setPrimaryKey('request_id');

        $this->belongsTo('Employees', [
            'foreignKey' => 'employee_id',
        ]);
        $this->belongsTo('Customers', [
            'foreignKey' => 'customer_id',
        ]);
    }

    /**
     * Validates request content.
     *
     * Customer requests do not have an employee record, so `employee_id` remains
     * optional while `subject`, `message`, `type`, and `status` keep the admin
     * queue consistent.
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('employee_id')
            ->allowEmptyString('employee_id');

        $validator
            ->integer('customer_id')
            ->allowEmptyString('customer_id');

        $validator
            ->scalar('type')
            ->maxLength('type', 50)
            ->requirePresence('type', 'create')
            ->notEmptyString('type');

        $validator
            ->scalar('subject')
            ->maxLength('subject', 255)
            ->requirePresence('subject', 'create')
            ->notEmptyString('subject', 'Vui lòng nhập tiêu đề yêu cầu.');

        $validator
            ->scalar('message')
            ->requirePresence('message', 'create')
            ->notEmptyString('message', 'Vui lòng nhập nội dung yêu cầu.');

        $validator
            ->scalar('status')
            ->maxLength('status', 20)
            ->notEmptyString('status');

        return $validator;
    }

    /**
     * Verifies optional foreign keys when a request is linked to a customer or employee.
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['employee_id'], 'Employees', ['allowNullableNulls' => true]), [
            'errorField' => 'employee_id',
        ]);
        $rules->add($rules->existsIn(['customer_id'], 'Customers', ['allowNullableNulls' => true]), [
            'errorField' => 'customer_id',
        ]);

        return $rules;
    }
}
