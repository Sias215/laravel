<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;

class VehicleImportTemplateExport implements FromArray
{
    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [
            ['编号', '姓名', '有效期', '联系方式', '备注'],
        ];
    }
}
