<?php
declare(strict_types=1);

/**
 * AttendanceLog entity.
 *
 * Lưu BẰNG CHỨNG mỗi lần nhân viên thử check-in/out (kể cả thất bại) để admin
 * audit gian lận. Tham chiếu spec §13.
 *
 * Fields:
 *   - employee_id     : ai đang thao tác (lấy từ session, KHÔNG tin client gửi).
 *   - attendance_id   : FK tới attendance row khi success (NULL khi reject).
 *   - qr_token        : raw token client scan (giữ chuỗi để dò forensic).
 *   - action          : 'checkin' | 'checkout'
 *   - gps_lat/lng     : toạ độ client (Decimal 10,7 ≈ ±1cm).
 *   - distance_m      : khoảng cách (m) từ chi nhánh — tính server-side.
 *   - snapshot_path   : ảnh webcam lưu disk, path tương đối /img/attendance/...
 *   - ip_address      : IP client.
 *   - user_agent      : UA browser.
 *   - result          : enum string (xem cột comment trong migration).
 *   - reject_reason   : human-readable string (Việt) khi reject.
 */

namespace App\Model\Entity;

use Cake\ORM\Entity;

class AttendanceLog extends Entity
{
    protected array $_accessible = [
        'employee_id' => true,
        'attendance_id' => true,
        'qr_token' => true,
        'action' => true,
        'gps_lat' => true,
        'gps_lng' => true,
        'distance_m' => true,
        'snapshot_path' => true,
        'ip_address' => true,
        'user_agent' => true,
        'result' => true,
        'reject_reason' => true,
        'created_at' => true,
        'employee' => true,
    ];
}
