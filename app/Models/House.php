<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/*
CREATE TABLE `houses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `building_id` bigint unsigned NOT NULL COMMENT '楼栋',
  `community_code` varchar(20) DEFAULT NULL COMMENT '管理区',
  `room_code` varchar(30) DEFAULT NULL COMMENT '房间代码',
  `unit` varchar(20) NOT NULL COMMENT '单元',
  `floor` smallint unsigned NOT NULL COMMENT '楼层',
  `room_number` varchar(20) NOT NULL COMMENT '房号',
  `area` decimal(8,2) NOT NULL COMMENT '建筑面积，平方米',
  `owner_name` varchar(255) DEFAULT NULL COMMENT '客户名称，多个用英文逗号分隔',
  `owner_phone` varchar(255) DEFAULT NULL COMMENT '联系方式，多个用英文逗号分隔',
  `id_card` varchar(30) DEFAULT NULL COMMENT '身份证',
  `move_in_date` date DEFAULT NULL COMMENT '入伙日期',
  `valid_until` date DEFAULT NULL COMMENT '有效期',
  `electric_meter` decimal(10,2) DEFAULT NULL COMMENT '电表底数',
  `water_meter` decimal(10,2) DEFAULT NULL COMMENT '水表底数',
  `latest_electric_meter` decimal(10,2) DEFAULT NULL COMMENT '今年最近电表数',
  `latest_water_meter` decimal(10,2) DEFAULT NULL COMMENT '今年最近水表数',
  `house_type` varchar(30) NOT NULL DEFAULT '' COMMENT '户型',
  `storage_room_no` varchar(50) DEFAULT NULL COMMENT '储藏室号',
  `parking_space_no` varchar(50) DEFAULT NULL COMMENT '车位号',
  `status` tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态：1启用 0停用',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `houses_room_unique` (`building_id`, `unit`, `room_number`),
  KEY `houses_room_number_index` (`room_number`),
  KEY `houses_room_code_index` (`room_code`),
  KEY `houses_owner_name_index` (`owner_name`),
  KEY `houses_status_index` (`status`),
  KEY `houses_status_valid_until_index` (`status`, `valid_until`),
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
        'community_code',
        'room_code',
        'unit',
        'floor',
        'room_number',
        'area',
        'owner_name',
        'owner_phone',
        'id_card',
        'move_in_date',
        'valid_until',
        'electric_meter',
        'water_meter',
        'latest_electric_meter',
        'latest_water_meter',
        'house_type',
        'storage_room_no',
        'parking_space_no',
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
            'move_in_date' => 'date:Y-m-d',
            'valid_until' => 'date:Y-m-d',
            'electric_meter' => 'decimal:2',
            'water_meter' => 'decimal:2',
            'latest_electric_meter' => 'decimal:2',
            'latest_water_meter' => 'decimal:2',
            'status' => 'integer',
        ];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }
}
