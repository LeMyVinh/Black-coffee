<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\I18n\DateTime;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class AttendanceTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('attendance');
        $this->setDisplayField('status');
        $this->setPrimaryKey('attendance_id');

        $this->belongsTo('Employees', [
            'foreignKey' => 'employee_id',
        ]);
        $this->belongsTo('Schedules', [
            'foreignKey' => 'schedule_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('employee_id')
            ->allowEmptyString('employee_id');

        $validator
            ->integer('schedule_id')
            ->allowEmptyString('schedule_id');

        $validator
            ->dateTime('check_in')
            ->allowEmptyDateTime('check_in');

        $validator
            ->dateTime('check_out')
            ->allowEmptyDateTime('check_out');

        $validator
            ->scalar('status')
            ->maxLength('status', 50)
            ->allowEmptyString('status');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['employee_id'], 'Employees'), ['errorField' => 'employee_id']);
        $rules->add($rules->existsIn(['schedule_id'], 'Schedules'), ['errorField' => 'schedule_id']);
        $rules->add($rules->isUnique(['schedule_id'], 'Một ca chỉ có một bản ghi chấm công.'), [
            'errorField' => 'schedule_id',
        ]);
        $rules->add(function ($entity) {
            if (!$entity->check_in || !$entity->check_out) {
                return true;
            }

            $checkIn = $entity->check_in instanceof DateTime ? $entity->check_in->getTimestamp() : strtotime((string)$entity->check_in);
            $checkOut = $entity->check_out instanceof DateTime ? $entity->check_out->getTimestamp() : strtotime((string)$entity->check_out);

            return $checkOut > $checkIn;
        }, 'checkOutAfterCheckIn', [
            'errorField' => 'check_out',
            'message' => 'Check-out phải sau check-in.',
        ]);

        return $rules;
    }
}
