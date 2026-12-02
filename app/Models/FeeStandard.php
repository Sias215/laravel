<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/*
CREATE TABLE `fee_standards` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(50) NOT NULL COMMENT '费用名称',
  `type` varchar(20) NOT NULL COMMENT '类型：property物业费 garbage垃圾费 parking停车费 other其他',
  `charge_method` varchar(20) NOT NULL COMMENT '计费方式：area按面积 fixed固定金额 quantity按数量',
  `unit_price` decimal(10,2) DEFAULT NULL COMMENT '单价，按面积或按数量时使用',
  `fixed_amount` decimal(10,2) DEFAULT NULL COMMENT '固定金额，固定收费时使用',
  `cycle` varchar(20) NOT NULL DEFAULT 'month' COMMENT '收费周期：month按月',
  `effective_date` date NOT NULL COMMENT '生效日期',
  `expire_date` date DEFAULT NULL COMMENT '失效日期，空表示长期有效',
  `is_default` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否参与全年生成：1是 0否',
  `status` tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态：1启用 0停用',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_standards_name_unique` (`name`),
  KEY `fee_standards_type_index` (`type`),
  KEY `fee_standards_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='收费标准';
*/

class FeeStandard extends Model
{
    public const TYPE_PROPERTY = 'property';

    public const TYPE_GARBAGE = 'garbage';

    public const TYPE_PARKING = 'parking';

    public const TYPE_OTHER = 'other';

    public const CHARGE_AREA = 'area';

    public const CHARGE_FIXED = 'fixed';

    public const CHARGE_QUANTITY = 'quantity';

    public const CYCLE_MONTH = 'month';

    protected $table = 'fee_standards';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'charge_method',
        'unit_price',
        'fixed_amount',
        'cycle',
        'effective_date',
        'expire_date',
        'is_default',
        'status',
    ];

    /**
     * 按面积、按数量只保留单价；固定金额只保留固定金额。
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function normalizeAmounts(array $attributes): array
    {
        if (($attributes['charge_method'] ?? null) === self::CHARGE_FIXED) {
            $attributes['unit_price'] = null;
        } else {
            $attributes['fixed_amount'] = null;
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'fixed_amount' => 'decimal:2',
            'effective_date' => 'date:Y-m-d',
            'expire_date' => 'date:Y-m-d',
            'is_default' => 'boolean',
            'status' => 'integer',
        ];
    }
}
