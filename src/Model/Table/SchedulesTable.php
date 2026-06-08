<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class SchedulesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('schedules');
        $this->setDisplayField('work_date');
        $this->setPrimaryKey('schedule_id');

        $this->belongsTo('Employees', [
            'foreignKey' => 'employee_id',
        ]);
        $this->belongsTo('Shifts', [
            'foreignKey' => 'shift_id',
        ]);
        $this->hasMany('Attendance', [
            'foreignKey' => 'schedule_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('employee_id')
            ->requirePresence('employee_id', 'create')
            ->notEmptyString('employee_id');

        $validator
            ->integer('shift_id')
            ->requirePresence('shift_id', 'create')
            ->notEmptyString('shift_id');

        $validator
            ->date('work_date')
            ->requirePresence('work_date', 'create')
            ->notEmptyDate('work_date', 'Vui lòng chọn ngày làm.');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['employee_id'], 'Employees'), ['errorField' => 'employee_id']);
        $rules->add($rules->existsIn(['shift_id'], 'Shifts'), ['errorField' => 'shift_id']);
        $rules->add($rules->isUnique(
            ['employee_id', 'work_date'],
            'Một nhân viên không được có 2 ca trong cùng ngày.'
        ), ['errorField' => 'work_date']);

        return $rules;
    }
}
