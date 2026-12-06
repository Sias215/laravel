<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/*
CREATE TABLE `vehicles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `code` varchar(20) NOT NULL COMMENT '编号',
  `owner_name` varchar(100) DEFAULT NULL COMMENT '姓名',
  `valid_until` date DEFAULT NULL COMMENT '有效期',
  `phone` varchar(30) DEFAULT NULL COMMENT '联系方式',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `vehicles_code_unique` (`code`),
  KEY `vehicles_owner_name_index` (`owner_name`),
  KEY `vehicles_phone_index` (`phone`),
  KEY `vehicles_valid_until_index` (`valid_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='车辆信息';
*/

class Vehicle extends Model
{
    protected $table = 'vehicles';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'owner_name',
        'valid_until',
        'phone',
        'remark',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valid_until' => 'date:Y-m-d',
        ];
    }
}
