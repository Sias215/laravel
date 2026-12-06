<?php

namespace App\Models;

use App\Support\PermissionCatalog;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

/*
CREATE TABLE `admins` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(50) NOT NULL COMMENT '姓名',
  `username` varchar(50) NOT NULL COMMENT '登录账号',
  `password` varchar(255) NOT NULL COMMENT '密码，bcrypt',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '状态：1启用 0停用',
  `last_login_at` timestamp NULL DEFAULT NULL COMMENT '最近登录时间',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台管理员';

INSERT INTO `admins` (`name`, `username`, `password`, `status`, `created_at`, `updated_at`)
VALUES ('管理员', 'admin', '$2y$12$ocPZE0Otr7n8rEX2NwZh.OBqJfm2lIhlPE3r4MtqUNAXd7svoTq4K', 1, NOW(), NOW());
*/

class Admin extends Authenticatable
{
    protected $table = 'admins';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'password',
        'status',
        'last_login_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => 'integer',
            'last_login_at' => 'datetime',
        ];
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(AdminRole::class);
    }

    public function isEnabled(): bool
    {
        return (int) $this->status === 1;
    }

    public function isSuper(): bool
    {
        return $this->username === 'admin';
    }

    public function hasPermission(string $key): bool
    {
        if ($this->isSuper()) {
            return true;
        }

        $role = $this->assignment?->role;
        if ($role === null || ! $role->isEnabled()) {
            return false;
        }

        $permissions = $role->relationLoaded('permissions')
            ? $role->permissions
            : $role->permissions()->get();

        return $permissions->contains('permission', $key);
    }

    /**
     * @return list<string>
     */
    public function permissionKeys(): array
    {
        if ($this->isSuper()) {
            return PermissionCatalog::keys();
        }

        $role = $this->assignment?->role;
        if ($role === null || ! $role->isEnabled()) {
            return [];
        }

        $permissions = $role->relationLoaded('permissions')
            ? $role->permissions
            : $role->permissions()->get();

        return $permissions->pluck('permission')->values()->all();
    }
}
