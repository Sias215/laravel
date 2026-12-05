<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/*
CREATE TABLE `buildings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(50) NOT NULL COMMENT '楼栋名称',
  `code` varchar(50) DEFAULT NULL COMMENT '楼宇代码',
  `total_floors` smallint unsigned NOT NULL COMMENT '总层数',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `status` tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态：1启用 0停用',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `buildings_name_unique` (`name`),
  UNIQUE KEY `buildings_code_unique` (`code`),
  KEY `buildings_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='楼栋';
*/

class Building extends Model
{
    protected $table = 'buildings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'total_floors',
        'remark',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_floors' => 'integer',
            'status' => 'integer',
        ];
    }

    public function houses(): HasMany
    {
        return $this->hasMany(House::class);
    }
}
