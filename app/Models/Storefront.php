<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/*
CREATE TABLE `storefronts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `serial_no` int unsigned DEFAULT NULL COMMENT '序号',
  `door_no` varchar(50) NOT NULL COMMENT '门牌号',
  `shop_name` varchar(100) DEFAULT NULL COMMENT '店铺名称',
  `area` decimal(10,2) DEFAULT NULL COMMENT '房屋面积，平方米',
  `contact_name` varchar(100) DEFAULT NULL COMMENT '联系人',
  `phone` varchar(30) DEFAULT NULL COMMENT '电话',
  `paid_until` date DEFAULT NULL COMMENT '交费期限',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `storefronts_door_no_unique` (`door_no`),
  KEY `storefronts_shop_name_index` (`shop_name`),
  KEY `storefronts_contact_name_index` (`contact_name`),
  KEY `storefronts_phone_index` (`phone`),
  KEY `storefronts_paid_until_index` (`paid_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='门面房';
*/

class Storefront extends Model
{
    protected $table = 'storefronts';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'serial_no',
        'door_no',
        'shop_name',
        'area',
        'contact_name',
        'phone',
        'paid_until',
        'remark',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'serial_no' => 'integer',
            'area' => 'decimal:2',
            'paid_until' => 'date:Y-m-d',
        ];
    }
}
