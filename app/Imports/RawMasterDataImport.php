<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Row;

class RawMasterDataImport implements OnEachRow
{
    /**
     * @var array<int, array<int, mixed>>
     */
    public array $rows = [];

    public function onRow(Row $row): void
    {
        $this->rows[$row->getIndex()] = $row->toArray(null, false, false);
    }
}
