<?php
declare(strict_types=1);

use Migrations\BaseSeed;

/**
 * Products seed.
 */
class ProductsSeed extends BaseSeed
{
    /**
     * Run Method.
     *
     * @return void
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Espresso',
                'price' => 30000,
                'description' => 'Cà phê Espresso đậm vị, thơm mùi rang xay.',
                'image' => 'https://images.unsplash.com/photo-1511920170033-f8396924c348?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Americano',
                'price' => 35000,
                'description' => 'Cà phê Americano nhẹ nhàng, pha với nước nóng.',
                'image' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Cappuccino',
                'price' => 40000,
                'description' => 'Cappuccino bọt sữa mịn, thơm vị cà phê Ý.',
                'image' => 'https://images.unsplash.com/photo-1498804103079-a6351b050096?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Cà phê sữa',
                'price' => 40000,
                'description' => 'Cà phê sữa truyền thống, ngọt vừa, thơm mùi sữa.',
                'image' => 'https://images.unsplash.com/photo-1470337458703-46ad1756a187?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Trà nhiệt đới',
                'price' => 39000,
                'description' => 'Trà trái cây nhiệt đới mát lạnh, màu vàng tươi.',
                'image' => 'https://images.unsplash.com/photo-1510626176961-4b57f4d8d8fa?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Trà dâu',
                'price' => 39000,
                'description' => 'Trà dâu thơm ngọt, màu đỏ bắt mắt.',
                'image' => 'https://images.unsplash.com/photo-1510627498534-cf7e9002facc?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Sữa chua dâu tây',
                'price' => 37000,
                'description' => 'Sữa chua dâu tây thanh mát, ngọt dịu.',
                'image' => 'https://images.unsplash.com/photo-1549921296-3c0037d3d4d1?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Soda chanh tuyết',
                'price' => 32000,
                'description' => 'Soda chanh tuyết sảng khoái, mát lạnh.',
                'image' => 'https://images.unsplash.com/photo-1551024709-8f23befc6b5d?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Matcha đá xay',
                'price' => 45000,
                'description' => 'Matcha đá xay ngọt dịu, vị trà xanh đậm đà.',
                'image' => 'https://images.unsplash.com/photo-1520880867055-1e30d1cb001c?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Trà sữa truyền thống',
                'price' => 25000,
                'description' => 'Trà sữa truyền thống ngọt vừa, thơm hương trà.',
                'image' => 'https://images.unsplash.com/photo-1465447142348-1670a8a1f1d3?auto=format&fit=crop&w=800&q=80',
                'created_at' => date('Y-m-d H:i:s'),
            ],
        ];

        $table = $this->table('products');
        $table->insert($data)->save();
    }
}
