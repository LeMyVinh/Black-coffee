<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;

class ProductsController extends AppController
{
    /**
     * Lets public visitors browse the menu without logging in.
     */
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['index', 'view']);
    }

    /**
     * Displays the customer menu, optionally filtered by product category.
     */
    public function index()
    {
        $category = $this->request->getQuery('category');
        $productsQuery = $this->fetchTable('Products')->find();

        if ($category) {
            $productsQuery->where(['category' => $category]);
        }

        $products = $productsQuery
            ->orderBy(['category' => 'ASC', 'name' => 'ASC'])
            ->all();

        $categories = $this->fetchTable('Products')->find()
            ->select(['category'])
            ->distinct(['category'])
            ->where(['category IS NOT' => null])
            ->orderBy(['category' => 'ASC'])
            ->all()
            ->extract('category')
            ->toArray();

        $this->set(compact('products', 'categories', 'category'));
    }

    /**
     * Displays a single product with the add-to-cart form.
     */
    public function view(int $id)
    {
        $product = $this->fetchTable('Products')->get($id);
        $this->set(compact('product'));
    }
}
