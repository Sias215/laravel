<?php

namespace App\Models;

use App\Support\ChargeRule;
use Illuminate\Database\Eloquent\Model;

/*
CREATE TABLE `fee_standards` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(50) NOT NULL COMMENT '费用名称',
  `type` varchar(20) NOT NULL COMMENT '对象：house房屋 vehicle车辆 storefront门面房',
  `charge_method` varchar(20) NOT NULL COMMENT '计费方式：area按面积 fixed固定金额 electric电表差额 water水表差额',
  `unit_price` decimal(10,2) DEFAULT NULL COMMENT '单价，按面积或按抄表差额时使用',
  `fixed_amount` decimal(10,2) DEFAULT NULL COMMENT '固定金额，车辆按月使用',
  `cycle` varchar(20) NOT NULL DEFAULT 'month' COMMENT '收费周期：month按月',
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
    public const TYPE_HOUSE = 'house';

    public const TYPE_VEHICLE = 'vehicle';

    public const TYPE_STOREFRONT = 'storefront';

    public const CHARGE_AREA = 'area';

    public const CHARGE_FIXED = 'fixed';

    public const CHARGE_ELECTRIC = 'electric';

    public const CHARGE_WATER = 'water';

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
        'status',
    ];

    /**
     * 按面积和抄表差额只保留单价；固定金额只保留每月金额。
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function normalizeAmounts(array $attributes): array
    {
        if (ChargeRule::usesFixedAmount((string) ($attributes['charge_method'] ?? ''))) {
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
            'status' => 'integer',
        ];
    }
}
