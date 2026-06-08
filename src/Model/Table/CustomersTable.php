<?php
declare(strict_types=1);

/**
 * CustomersTable
 *
 * Tập trung VALIDATION cho mọi nơi tạo/cập nhật khách hàng.
 *
 * Quy tắc nghiệp vụ (Black Coffee, 1 chi nhánh, Việt Nam):
 *   - HỌ TÊN:
 *       + Chỉ chữ cái Unicode (\p{L}) + dấu cách + dấu nháy/ngạch nối.
 *       + KHÔNG cho số, không ký tự đặc biệt @#$%...
 *       + 2–80 ký tự. Tự trim + chuẩn hoá khoảng trắng kép.
 *   - SỐ ĐIỆN THOẠI (VN):
 *       + Chỉ chữ số 0–9 (cho phép +84… → tự normalize về 0…).
 *       + Bắt đầu bằng '0' + đầu số hợp lệ (3,5,7,8,9) → tổng 10 chữ số.
 *       + KHÔNG cho chữ cái, không ký tự đặc biệt.
 *
 * Reasoning:
 *   - Đặt ở CustomersTable thay vì rải rác trong controllers giúp:
 *       + Mọi nhánh (Reservations::add, Orders::checkout, Reviews…) đều được validate
 *         đồng nhất khi save Customer entity.
 *       + Test 1 lần, đảm bảo regression không lọt.
 *   - HTML5 pattern + JS chỉ là UX tốt — phải vẫn validate ở backend (đề phòng
 *     khách disable JS hoặc gọi POST trực tiếp).
 *
 * Edge cases:
 *   - Tên có nhiều khoảng trắng giữa các từ → chuẩn hoá còn 1 khoảng.
 *   - SĐT nhập kiểu "+84 901 234 567" → strip non-digit, đổi prefix 84 thành 0.
 *   - SĐT nhập "0901-234-567" hoặc "0901.234.567" → strip ký tự không phải digit
 *     trước khi validate (giúp UX, nhưng tên KHÔNG được dễ dãi vậy).
 *
 * Suggested improvements:
 *   - DB unique index trên phone (đã dùng trong findOrCreateCustomer flow).
 *   - Thêm rule cho name không trùng số (regex không cho \d) — đã làm.
 *   - Thêm i18n key cho error message khi mở rộng đa ngôn ngữ.
 */

namespace App\Model\Table;

use Cake\Event\EventInterface;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class CustomersTable extends Table
{
    /**
     * Regex tên người Việt:
     *   - \p{L} (letter Unicode) → bao gồm chữ có dấu tiếng Việt.
     *   - Cho phép khoảng trắng, dấu nháy đơn ('), dấu chấm và gạch nối (-).
     *   - Độ dài kiểm bằng rule riêng (minLength/maxLength) cho rõ error message.
     */
    public const NAME_REGEX = '/^[\p{L}][\p{L}\s\'\.\-]{1,79}$/u';

    /**
     * Regex SĐT Việt Nam: bắt đầu '0', đầu số 3/5/7/8/9, tổng 10 chữ số.
     * Đã được normalize trước khi vào regex (xem normalizePhone()).
     */
    public const PHONE_REGEX = '/^0(3|5|7|8|9)[0-9]{8}$/';

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('customers');
        $this->setDisplayField('name');
        $this->setPrimaryKey('customer_id');

        $this->hasOne('Users', [
            'foreignKey' => 'customer_id',
        ]);
        $this->hasMany('Orders', [
            'foreignKey' => 'customer_id',
        ]);
        $this->hasMany('Reservations', [
            'foreignKey' => 'customer_id',
        ]);
        $this->hasMany('Reviews', [
            'foreignKey' => 'customer_id',
        ]);
        $this->hasMany('Requests', [
            'foreignKey' => 'customer_id',
        ]);
    }

    /**
     * Hook chạy trước MỌI marshal (newEntity/patchEntity) — chuẩn hoá data ngay
     * trước khi validation và save:
     *   - Trim + chuẩn hoá khoảng trắng kép trong name.
     *   - Strip ký tự không phải digit khỏi phone (cho phép nhập "+84 9..., 090-123…").
     *   - Đổi prefix 84xxxxxxxxx → 0xxxxxxxxx.
     *
     * Tại sao dùng beforeMarshal thay vì validator->setProvider():
     *   - Validator chỉ thấy data sau marshal. Nếu strip ở đó thì entity sẽ giữ
     *     bản gốc (lẫn ký tự lạ) → DB có thể bị lưu sai format.
     *   - beforeMarshal thay đổi $data tại nguồn → validator + save đều dùng bản sạch.
     */
    public function beforeMarshal(EventInterface $event, \ArrayObject $data, \ArrayObject $options): void
    {
        if (isset($data['name'])) {
            $name = trim((string)$data['name']);
            // Gộp khoảng trắng >=2 ký tự thành 1.
            $name = preg_replace('/\s+/u', ' ', $name);
            $data['name'] = $name;
        }
        if (isset($data['phone'])) {
            $data['phone'] = self::normalizePhone((string)$data['phone']);
        }
    }

    /**
     * Validation rules cho name + phone.
     *
     * Dùng cho cả create lẫn update — không khác biệt vì 1 khách chỉ có 1
     * cặp (name, phone) hợp lệ.
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Vui lòng nhập họ và tên.')
            ->scalar('name')
            ->minLength('name', 2, 'Họ và tên tối thiểu 2 ký tự.')
            ->maxLength('name', 80, 'Họ và tên tối đa 80 ký tự.')
            ->add('name', 'nameFormat', [
                'rule' => function ($value) {
                    if (!is_string($value)) {
                        return false;
                    }
                    return (bool)preg_match(self::NAME_REGEX, $value);
                },
                'message' => 'Họ và tên chỉ chứa chữ cái và khoảng trắng, không được có chữ số hay ký tự đặc biệt.',
            ]);

        $validator
            ->requirePresence('phone', 'create')
            ->notEmptyString('phone', 'Vui lòng nhập số điện thoại.')
            ->scalar('phone')
            ->add('phone', 'phoneFormat', [
                'rule' => function ($value) {
                    if (!is_string($value)) {
                        return false;
                    }
                    return (bool)preg_match(self::PHONE_REGEX, $value);
                },
                'message' => 'Số điện thoại không hợp lệ (10 số, bắt đầu bằng 03/05/07/08/09).',
            ]);

        $validator
            ->scalar('image')
            ->maxLength('image', 255)
            ->allowEmptyString('image');

        return $validator;
    }

    /**
     * Chuẩn hoá SĐT về format chuẩn 10 chữ số bắt đầu '0'.
     *
     * Steps:
     *   1. Strip mọi ký tự không phải chữ số (space, dash, dot, +).
     *   2. Nếu bắt đầu '84' (12 chữ số) → đổi thành '0'.
     *   3. Trả về raw để regex PHONE_REGEX check.
     *
     * Edge cases:
     *   - Khách nhập "+84-90 123 4567" → '84901234567' → '0901234567'. Match.
     *   - Khách nhập "84901234567" (không có dấu +) → cùng kết quả.
     *   - Khách nhập "0901234567" → giữ nguyên.
     *   - Khách nhập chuỗi có chữ "090abc1234" → strip còn '0901234'. Sai → fail regex.
     *
     * @param string $raw input thô từ form
     * @return string số đã chuẩn hoá (có thể vẫn không hợp lệ, validator sẽ chặn).
     */
    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '84') && strlen($digits) === 11) {
            $digits = '0' . substr($digits, 2);
        }
        return $digits;
    }

    /**
     * Validate name + phone độc lập (không qua entity) — tiện cho các action
     * mà chỉ cần kiểm SĐT (ví dụ Reservations::pay khi khách báo CK).
     *
     * @return array<string,string>  [] nếu OK, ngược lại map field => message.
     */
    public static function validateContactInput(?string $name, ?string $phone): array
    {
        $errors = [];

        if ($name !== null) {
            $clean = preg_replace('/\s+/u', ' ', trim((string)$name));
            if ($clean === '' || mb_strlen($clean) < 2) {
                $errors['name'] = 'Vui lòng nhập họ và tên (tối thiểu 2 ký tự).';
            } elseif (mb_strlen($clean) > 80) {
                $errors['name'] = 'Họ và tên tối đa 80 ký tự.';
            } elseif (!preg_match(self::NAME_REGEX, $clean)) {
                $errors['name'] = 'Họ và tên chỉ chứa chữ cái và khoảng trắng, không được có chữ số hay ký tự đặc biệt.';
            }
        }

        if ($phone !== null) {
            $normalized = self::normalizePhone((string)$phone);
            if ($normalized === '') {
                $errors['phone'] = 'Vui lòng nhập số điện thoại.';
            } elseif (!preg_match(self::PHONE_REGEX, $normalized)) {
                $errors['phone'] = 'Số điện thoại không hợp lệ (10 số, bắt đầu bằng 03/05/07/08/09).';
            }
        }

        return $errors;
    }
}
