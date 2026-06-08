<?php
declare(strict_types=1);

/**
 * CustomerLookupTrait
 *
 * Sử dụng trong các controller cho khách public (Reservations, Orders, Reviews…)
 * để tìm/tạo khách theo SĐT.
 *
 * Sau khi thêm validation tập trung trong CustomersTable (regex name + phone),
 * trait này:
 *   - Validate sớm bằng CustomersTable::validateContactInput() để có error message
 *     CỤ THỂ theo field (name vs phone) → controller forward sang Flash.
 *   - Normalize phone trước khi query DB → tránh tạo 2 record cho cùng 1 khách
 *     ("+84 901..." vs "0901...").
 *   - Vẫn giữ logic upsert: tìm theo phone → patch name; không có thì tạo mới.
 *
 * Edge cases:
 *   - Khách đổi tên giữa các đơn → patch tên mới (theo POST gần nhất).
 *   - 2 request concurrent cùng phone (race) → DatabaseException → retry SELECT.
 *   - Validate fail → trả null + ghi errors vào $this->customerErrors để controller đọc.
 */

namespace App\Controller;

use App\Model\Entity\Customer;
use App\Model\Table\CustomersTable;
use Cake\Database\Exception\DatabaseException;

trait CustomerLookupTrait
{
    /**
     * Errors từ lần gọi findOrCreateCustomer() gần nhất. Controller có thể đọc
     * để Flash::error("Tên: …") thay vì thông báo chung chung.
     *
     * @var array<string,string>
     */
    protected array $customerErrors = [];

    /**
     * Tìm khách theo phone hoặc tạo mới.
     *
     * @return \App\Model\Entity\Customer|null  null nếu input không hợp lệ hoặc save fail.
     */
    protected function findOrCreateCustomer(string $name, string $phone): ?Customer
    {
        $this->customerErrors = [];

        // 1) Validate input format trước khi đụng DB.
        $errors = CustomersTable::validateContactInput($name, $phone);
        if (!empty($errors)) {
            $this->customerErrors = $errors;
            return null;
        }

        // 2) Normalize phone để upsert đúng key (đồng nhất "+84..." và "0...").
        $normalizedPhone = CustomersTable::normalizePhone($phone);
        $cleanName = preg_replace('/\s+/u', ' ', trim($name));

        $customers = $this->fetchTable('Customers');
        $customer = $customers->find()->where(['phone' => $normalizedPhone])->first();

        if ($customer) {
            // Patch lại name nếu khách đổi → vẫn qua validation rules của entity.
            $customer = $customers->patchEntity($customer, ['name' => $cleanName]);
        } else {
            $customer = $customers->newEntity(['name' => $cleanName, 'phone' => $normalizedPhone]);
        }

        // Nếu entity có validation errors (rất hiếm vì đã validateContactInput),
        // gom errors để controller dùng được.
        if ($customer->hasErrors()) {
            foreach ($customer->getErrors() as $field => $msgs) {
                if (is_array($msgs)) {
                    $this->customerErrors[$field] = (string)reset($msgs);
                }
            }
            return null;
        }

        try {
            if ($customers->save($customer)) {
                return $customer;
            }
        } catch (DatabaseException) {
            // Race: 2 request cùng phone → unique index dội. Re-fetch để dùng row có sẵn.
            $customer = $customers->find()->where(['phone' => $normalizedPhone])->first();
            if ($customer) {
                return $customer;
            }
        }

        if (!$customer || !$customer->customer_id || $customer->hasErrors()) {
            return null;
        }

        return $customer;
    }
}
