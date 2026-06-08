<?php
declare(strict_types=1);

/**
 * Migration: Enhance QR attendance flow.
 *
 * Mục đích:
 *   1. Thêm cột attendance_qr_tokens.used_at (datetime null) để đánh dấu token
 *      đã được dùng → enforce ONE-TIME-USE (spec §6).
 *   2. Tạo bảng attendance_logs để lưu bằng chứng từng lần check-in/out gồm:
 *        - gps_lat, gps_lng (GPS validation §11.4)
 *        - snapshot_path (Webcam snapshot §11.5)
 *        - ip_address (audit)
 *        - user_agent (audit)
 *
 * Black Coffee toạ độ + bán kính hợp lệ cấu hình ở config/app_local.php,
 * KHÔNG ở migration để admin có thể đổi theo từng chi nhánh mà không cần migrate.
 *
 * Edge cases:
 *   - Nếu đã có data ở attendance_qr_tokens (token cũ chưa used_at), tất cả
 *     mặc định NULL → coi như chưa dùng → OK cho legacy data.
 *   - Snapshot ảnh lưu disk (webroot/img/attendance/), path tương đối,
 *     phòng khi cần backup/move.
 *
 * Rollback: dùng change() thay vì up()/down() — Phinx tự gen rollback.
 */

use Migrations\BaseMigration;

class AddQrAttendanceVerification extends BaseMigration
{
    public function change(): void
    {
        // 1) used_at trên token để one-time-use.
        $this->table('attendance_qr_tokens')
            ->addColumn('used_at', 'datetime', [
                'null' => true,
                'default' => null,
                'after' => 'expires_at',
                'comment' => 'NULL = chưa dùng. Khi check-in thành công, set = NOW().',
            ])
            ->update();

        // 2) attendance_logs lưu bằng chứng GPS + snapshot + IP.
        $this->table('attendance_logs', ['id' => 'attendance_log_id'])
            ->addColumn('employee_id', 'integer', ['null' => false])
            ->addColumn('attendance_id', 'integer', [
                'null' => true,
                'comment' => 'FK tới attendance (check-in/out row). NULL nếu thất bại.',
            ])
            ->addColumn('qr_token', 'string', ['limit' => 64, 'null' => false])
            ->addColumn('action', 'string', [
                'limit' => 16,
                'null' => false,
                'comment' => 'checkin | checkout',
            ])
            ->addColumn('gps_lat', 'decimal', [
                'precision' => 10,
                'scale' => 7,
                'null' => true,
            ])
            ->addColumn('gps_lng', 'decimal', [
                'precision' => 10,
                'scale' => 7,
                'null' => true,
            ])
            ->addColumn('distance_m', 'integer', [
                'null' => true,
                'comment' => 'Khoảng cách (mét) từ branch tới điểm khách scan.',
            ])
            ->addColumn('snapshot_path', 'string', [
                'limit' => 255,
                'null' => true,
                'comment' => 'Path webroot-relative của ảnh webcam.',
            ])
            ->addColumn('ip_address', 'string', ['limit' => 45, 'null' => true])
            ->addColumn('user_agent', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('result', 'string', [
                'limit' => 32,
                'null' => false,
                'default' => 'success',
                'comment' => 'success | rejected_geo | rejected_expired | rejected_used | rejected_no_snapshot | rejected_other',
            ])
            ->addColumn('reject_reason', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('created_at', 'datetime', [
                'default' => 'CURRENT_TIMESTAMP',
                'null' => false,
            ])
            ->addIndex(['employee_id'])
            ->addIndex(['qr_token'])
            ->addIndex(['result'])
            ->addForeignKey('employee_id', 'employees', 'employee_id', [
                'delete' => 'RESTRICT',
                'update' => 'CASCADE',
            ])
            ->create();
    }
}
