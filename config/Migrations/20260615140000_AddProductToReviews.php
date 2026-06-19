<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Add product_id to reviews to support per-product reviews.
 *
 * Nullable: legacy reviews (đánh giá toàn quán, không gắn món) vẫn dùng được.
 * Khi product_id != NULL → review hiển thị trên trang chi tiết món.
 */
class AddProductToReviews extends BaseMigration
{
    public function change(): void
    {
        $this->table('reviews')
            ->addColumn('product_id', 'integer', [
                'default' => null,
                'null' => true,
                'after' => 'customer_id',
            ])
            ->addIndex(['product_id'])
            ->addForeignKey(
                'product_id',
                'products',
                'product_id',
                [
                    'delete' => 'SET_NULL',
                    'update' => 'CASCADE',
                ]
            )
            ->update();
    }
}
