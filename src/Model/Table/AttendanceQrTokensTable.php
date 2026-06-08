<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class AttendanceQrTokensTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('attendance_qr_tokens');
        $this->setDisplayField('token');
        $this->setPrimaryKey('qr_token_id');

        $this->belongsTo('Shifts', [
            'foreignKey' => 'shift_id',
        ]);
        $this->belongsTo('Creators', [
            'className' => 'Users',
            'foreignKey' => 'created_by',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('token')
            ->maxLength('token', 64)
            ->requirePresence('token', 'create')
            ->notEmptyString('token');

        $validator
            ->integer('shift_id')
            ->requirePresence('shift_id', 'create')
            ->notEmptyString('shift_id');

        $validator
            ->date('work_date')
            ->requirePresence('work_date', 'create')
            ->notEmptyDate('work_date');

        $validator
            ->dateTime('expires_at')
            ->requirePresence('expires_at', 'create')
            ->notEmptyDateTime('expires_at');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['shift_id'], 'Shifts'), ['errorField' => 'shift_id']);
        $rules->add($rules->isUnique(['token']), ['errorField' => 'token']);

        return $rules;
    }
}
