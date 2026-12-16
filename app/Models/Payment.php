<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/*
CREATE TABLE `payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `subject_type` varchar(20) NOT NULL COMMENT '对象：house房屋 vehicle车辆 storefront门面房',
  `subject_id` bigint unsigned NOT NULL COMMENT '对象主键',
  `fee_standard_id` bigint unsigned DEFAULT NULL COMMENT '收费标准',
  `previous_valid_until` date DEFAULT NULL COMMENT '缴费前有效期',
  `valid_until` date DEFAULT NULL COMMENT '缴费后有效期',
  `period_start` date DEFAULT NULL COMMENT '收费开始',
  `admin_id` bigint unsigned DEFAULT NULL COMMENT '经办人',
  `amount` decimal(12,2) NOT NULL COMMENT '实收金额',
  `payable_amount` decimal(12,2) DEFAULT NULL COMMENT '应收金额，空则按收费标准折算',
  `payment_method` varchar(20) NOT NULL COMMENT '支付方式：cash现金 wechat微信 alipay支付宝 bank银行转账 other其他 cs_wechat客服微信 card刷卡 corporate公户',
  `paid_at` timestamp NOT NULL COMMENT '缴费时间',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `receipt_no` varchar(32) DEFAULT NULL COMMENT '收据编号',
  `receipt_path` varchar(255) DEFAULT NULL COMMENT '收据 PDF 相对路径',
  `status` tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态：1有效 0无效',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_receipt_no_unique` (`receipt_no`),
  KEY `payments_subject_index` (`subject_type`, `subject_id`),
  KEY `payments_fee_standard_id_foreign` (`fee_standard_id`),
  KEY `payments_admin_id_index` (`admin_id`),
  KEY `payments_paid_at_index` (`paid_at`),
  KEY `payments_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='缴费记录';

CREATE TABLE `bill_payment` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `payment_id` bigint unsigned NOT NULL COMMENT '缴费记录',
  `bill_id` bigint unsigned NOT NULL COMMENT '账单',
  `amount` decimal(12,2) NOT NULL COMMENT '本账单核销金额',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `bill_payment_bill_id_index` (`bill_id`),
  CONSTRAINT `bill_payment_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`),
  CONSTRAINT `bill_payment_bill_id_foreign` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='缴费与账单';
*/

class Payment extends Model
{
    public const METHOD_CASH = 'cash';

    public const METHOD_WECHAT = 'wechat';

    public const METHOD_ALIPAY = 'alipay';

    public const METHOD_BANK = 'bank';

    public const METHOD_OTHER = 'other';

    public const METHOD_CS_WECHAT = 'cs_wechat';

    public const METHOD_CARD = 'card';

    public const METHOD_CORPORATE = 'corporate';

    public const STATUS_VALID = 1;

    public const STATUS_INVALID = 0;

    protected $table = 'payments';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'subject_type',
        'subject_id',
        'fee_standard_id',
        'previous_valid_until',
        'valid_until',
        'period_start',
        'admin_id',
        'amount',
        'payable_amount',
        'payment_method',
        'paid_at',
        'remark',
        'receipt_no',
        'receipt_path',
        'status',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'receipt_path',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'receipt_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subject_id' => 'integer',
            'fee_standard_id' => 'integer',
            'previous_valid_until' => 'date:Y-m-d',
            'valid_until' => 'date:Y-m-d',
            'period_start' => 'date:Y-m-d',
            'admin_id' => 'integer',
            'amount' => 'decimal:2',
            'payable_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'status' => 'integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function methods(): array
    {
        return [
            self::METHOD_CASH => '现金',
            self::METHOD_WECHAT => '微信',
            self::METHOD_ALIPAY => '支付宝',
            self::METHOD_BANK => '银行转账',
            self::METHOD_OTHER => '其他',
            self::METHOD_CS_WECHAT => '客服微信',
            self::METHOD_CARD => '刷卡',
            self::METHOD_CORPORATE => '公户',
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

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function bills(): BelongsToMany
    {
        return $this->belongsToMany(Bill::class)
            ->withPivot('amount')
            ->withTimestamps();
    }

    /**
     * 登录后下载收据的接口地址。
     */
    protected function receiptUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->receipt_no === null) {
                return null;
            }

            return route('admin.payments.receipt', $this);
        });
    }
}
