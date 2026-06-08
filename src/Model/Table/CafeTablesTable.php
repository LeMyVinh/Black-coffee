<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class CafeTablesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cafe_tables');
        $this->setDisplayField('table_number');
        $this->setPrimaryKey('table_id');
    }
}
