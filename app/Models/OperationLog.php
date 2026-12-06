<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/*
CREATE TABLE `operation_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `admin_id` bigint unsigned DEFAULT NULL COMMENT '操作人',
  `admin_name` varchar(50) NOT NULL COMMENT '操作人姓名',
  `username` varchar(50) NOT NULL COMMENT '操作人账号',
  `action` varchar(20) NOT NULL COMMENT '动作：create 新增，update 修改，delete 删除',
  `module` varchar(32) NOT NULL COMMENT '模块标识',
  `summary` varchar(255) NOT NULL COMMENT '操作说明',
  `method` varchar(10) NOT NULL COMMENT '请求方法',
  `path` varchar(255) NOT NULL COMMENT '请求路径',
  `ip` varchar(45) DEFAULT NULL COMMENT 'IP',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '操作时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `operation_logs_admin_id_index` (`admin_id`),
  KEY `operation_logs_module_index` (`module`),
  KEY `operation_logs_action_index` (`action`),
  KEY `operation_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='账户操作日志';
*/

class OperationLog extends Model
{
    protected $table = 'operation_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'admin_id',
        'admin_name',
        'username',
        'action',
        'module',
        'summary',
        'method',
        'path',
        'ip',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
