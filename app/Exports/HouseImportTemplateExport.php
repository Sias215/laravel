<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;

class HouseImportTemplateExport implements FromArray
{
    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [
            ['管理区', '楼宇代码', '单元', '房间代码', '房号', '单元', '楼层', '客户名称', '建筑面积', '联系方式', '入伙日期', '电表底数', '水表底数', '今年最近电表数', '今年最近水表数', '储藏室号', '车位号', '有效期'],
            ['项目区域划分', '管理区代码+楼栋号', '比如一单元', '楼宇代码+单元+房间号', '房间号', '几单元', '', '如有多个用英文,隔开', '', '如果有则填写', '', '最近一次抄表', '最近一次抄表', '今年最近一次抄表', '今年最近一次抄表', '如果有则填写', '如果有则填写', '缴费有效期'],
        ];
    }
}
