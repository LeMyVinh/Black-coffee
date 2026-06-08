<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\I18n\Time;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ShiftsTable extends Table
{
    /**
     * Fixed shift definitions for Black Coffee's single branch.
     */
    public const FIXED_SHIFTS = [
        'Ca sáng' => ['06:00:00', '12:00:00'],
        'Ca chiều' => ['12:00:00', '18:00:00'],
        'Ca tối' => ['18:00:00', '22:00:00'],
    ];

    /**
     * Configures shift records used by schedules and QR attendance.
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('shifts');
        $this->setDisplayField('shift_name');
        $this->setPrimaryKey('shift_id');

        $this->hasMany('Schedules', [
            'foreignKey' => 'shift_id',
        ]);
    }

    /**
     * Validates the fixed three-shift schedule.
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('shift_name')
            ->maxLength('shift_name', 50)
            ->requirePresence('shift_name', 'create')
            ->notEmptyString('shift_name', 'Vui lòng nhập tên ca.');

        $validator
            ->time('start_time')
            ->requirePresence('start_time', 'create')
            ->notEmptyTime('start_time', 'Vui lòng nhập giờ bắt đầu.');

        $validator
            ->time('end_time')
            ->requirePresence('end_time', 'create')
            ->notEmptyTime('end_time', 'Vui lòng nhập giờ kết thúc.');

        return $validator;
    }

    /**
     * Prevents custom shifts so QR attendance stays aligned with business rules.
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add(function ($entity) {
            if (!$entity->start_time || !$entity->end_time) {
                return true;
            }

            $start = $entity->start_time instanceof Time ? $entity->start_time->format('H:i:s') : (string)$entity->start_time;
            $end = $entity->end_time instanceof Time ? $entity->end_time->format('H:i:s') : (string)$entity->end_time;

            return $end > $start;
        }, 'endAfterStart', [
            'errorField' => 'end_time',
            'message' => 'Giờ kết thúc phải sau giờ bắt đầu.',
        ]);

        $rules->add(function ($entity) {
            $name = (string)$entity->shift_name;
            if (!isset(self::FIXED_SHIFTS[$name])) {
                return false;
            }

            $start = $entity->start_time instanceof Time ? $entity->start_time->format('H:i:s') : (string)$entity->start_time;
            $end = $entity->end_time instanceof Time ? $entity->end_time->format('H:i:s') : (string)$entity->end_time;

            return self::FIXED_SHIFTS[$name] === [$start, $end];
        }, 'fixedBlackCoffeeShift', [
            'errorField' => 'shift_name',
            'message' => 'Black Coffee chỉ quản lý 3 ca cố định: 06:00-12:00, 12:00-18:00, 18:00-22:00.',
        ]);

        $rules->add($rules->isUnique(['shift_name'], 'Tên ca đã tồn tại.'), ['errorField' => 'shift_name']);

        return $rules;
    }
}
