<?php
declare(strict_types=1);

/**
 * AttendanceLogsTable
 *
 * Log audit cho từng nỗ lực check-in/out qua QR.
 * Mỗi row được tạo ở mọi outcome (success / rejected_*) để admin truy gian lận.
 */

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class AttendanceLogsTable extends Table
{
    /** Kết quả hợp lệ — đồng bộ với cột comment trong migration. */
    public const RESULTS = [
        'success',
        'rejected_geo',
        'rejected_expired',
        'rejected_used',
        'rejected_no_snapshot',
        'rejected_other',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('attendance_logs');
        $this->setPrimaryKey('attendance_log_id');

        $this->belongsTo('Employees', [
            'foreignKey' => 'employee_id',
        ]);
        $this->belongsTo('Attendance', [
            'foreignKey' => 'attendance_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('employee_id')
            ->requirePresence('employee_id', 'create')
            ->notEmptyString('employee_id');

        $validator
            ->scalar('qr_token')
            ->maxLength('qr_token', 64)
            ->requirePresence('qr_token', 'create')
            ->notEmptyString('qr_token');

        $validator
            ->scalar('action')
            ->inList('action', ['checkin', 'checkout'], 'Action không hợp lệ.')
            ->requirePresence('action', 'create');

        $validator
            ->numeric('gps_lat')
            ->range('gps_lat', [-90, 90], 'Vĩ độ không hợp lệ.')
            ->allowEmptyString('gps_lat');

        $validator
            ->numeric('gps_lng')
            ->range('gps_lng', [-180, 180], 'Kinh độ không hợp lệ.')
            ->allowEmptyString('gps_lng');

        $validator
            ->scalar('result')
            ->inList('result', self::RESULTS, 'Result không hợp lệ.')
            ->notEmptyString('result');

        return $validator;
    }
}
