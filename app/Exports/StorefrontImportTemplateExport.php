<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;

class StorefrontImportTemplateExport implements FromArray
{
    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [
            ['序号', '门牌号', '店铺名称', '房屋面积', '联系人', '电话', '交费期限', '备注'],
        ];
    }
}
