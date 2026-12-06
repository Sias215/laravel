<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/*
CREATE TABLE `bills` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `subject_type` varchar(20) NOT NULL COMMENT '对象：house房屋 vehicle车辆 storefront门面房',
  `subject_id` bigint unsigned NOT NULL COMMENT '对象主键',
  `fee_standard_id` bigint unsigned NOT NULL COMMENT '收费标准',
  `year` smallint unsigned NOT NULL COMMENT '账单年份',
  `month` tinyint unsigned NOT NULL COMMENT '账单月份',
  `amount` decimal(12,2) NOT NULL COMMENT '应收金额',
  `area` decimal(8,2) DEFAULT NULL COMMENT '计费面积快照，按面积计费时记录',
  `due_date` date NOT NULL COMMENT '最晚缴费日',
  `status` varchar(20) NOT NULL DEFAULT 'unpaid' COMMENT '状态：unpaid未缴 paid已缴 partial部分缴纳 cancelled已取消',
  `paid_at` timestamp NULL DEFAULT NULL COMMENT '缴费时间',
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT '已缴金额',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `bills_period_unique` (`subject_type`, `subject_id`, `fee_standard_id`, `year`, `month`),
  KEY `bills_subject_index` (`subject_type`, `subject_id`),
  KEY `bills_year_month_index` (`year`, `month`),
  KEY `bills_status_index` (`status`),
  CONSTRAINT `bills_fee_standard_id_foreign` FOREIGN KEY (`fee_standard_id`) REFERENCES `fee_standards` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='账单';
*/

class Bill extends Model
{
    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PAID = 'paid';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'bills';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'subject_type',
        'subject_id',
        'fee_standard_id',
        'year',
        'month',
        'amount',
        'area',
        'due_date',
        'status',
        'paid_at',
        'paid_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subject_id' => 'integer',
            'fee_standard_id' => 'integer',
            'year' => 'integer',
            'month' => 'integer',
            'amount' => 'decimal:2',
            'area' => 'decimal:2',
            'due_date' => 'date:Y-m-d',
            'paid_at' => 'datetime',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function feeStandard(): BelongsTo
    {
        return $this->belongsTo(FeeStandard::class);
    }

    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class)
            ->withPivot('amount')
            ->withTimestamps();
    }
}
