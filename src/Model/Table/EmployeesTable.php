<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class EmployeesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('employees');
        $this->setDisplayField('name');
        $this->setPrimaryKey('employee_id');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
        ]);
        $this->hasMany('Schedules', [
            'foreignKey' => 'employee_id',
        ]);
        $this->hasMany('Attendance', [
            'foreignKey' => 'employee_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('user_id')
            ->requirePresence('user_id', 'create')
            ->notEmptyString('user_id');

        $validator
            ->scalar('name')
            ->maxLength('name', 100)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Vui lòng nhập tên nhân viên.');

        $validator
            ->scalar('phone')
            ->maxLength('phone', 20)
            ->regex('phone', '/^[0-9+\s-]{8,20}$/', 'Số điện thoại không hợp lệ.')
            ->allowEmptyString('phone');

        $validator
            ->scalar('position')
            ->maxLength('position', 50)
            ->allowEmptyString('position');

        $validator
            ->scalar('image')
            ->maxLength('image', 512)
            ->allowEmptyString('image');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);
        $rules->add($rules->isUnique(['user_id'], 'User này đã được gắn với một nhân viên.'), [
            'errorField' => 'user_id',
        ]);

        return $rules;
    }
}
