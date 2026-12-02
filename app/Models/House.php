<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/*
CREATE TABLE `houses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `building_id` bigint unsigned NOT NULL COMMENT '楼栋',
  `unit` varchar(20) NOT NULL COMMENT '单元',
  `floor` smallint unsigned NOT NULL COMMENT '楼层',
  `room_number` varchar(20) NOT NULL COMMENT '房号',
  `area` decimal(8,2) NOT NULL COMMENT '建筑面积，平方米',
  `owner_name` varchar(50) DEFAULT NULL COMMENT '业主姓名',
  `owner_phone` varchar(20) DEFAULT NULL COMMENT '业主电话',
  `house_type` varchar(30) NOT NULL COMMENT '户型',
  `status` tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态：1启用 0停用',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `houses_room_unique` (`building_id`, `unit`, `room_number`),
  KEY `houses_room_number_index` (`room_number`),
  KEY `houses_owner_name_index` (`owner_name`),
  KEY `houses_status_index` (`status`),
  CONSTRAINT `houses_building_id_foreign` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='房屋';
*/

class House extends Model
{
    protected $table = 'houses';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'building_id',
        'unit',
        'floor',
        'room_number',
        'area',
        'owner_name',
        'owner_phone',
        'house_type',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'building_id' => 'integer',
            'floor' => 'integer',
            'area' => 'decimal:2',
            'status' => 'integer',
        ];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }
}
