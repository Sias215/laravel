<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->comment('角色');
            $table->id()->comment('主键');
            $table->string('name', 50)->unique()->comment('角色名称');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1启用 0停用');
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->comment('角色权限');
            $table->id()->comment('主键');
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete()->comment('角色');
            $table->string('permission', 64)->comment('权限标识，如 buildings.view');
            $table->timestamps();

            $table->unique(['role_id', 'permission']);
        });

        Schema::create('admin_roles', function (Blueprint $table) {
            $table->comment('管理员角色');
            $table->id()->comment('主键');
            $table->unsignedBigInteger('admin_id')->unique()->comment('管理员');
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete()->comment('角色');
            $table->timestamps();
        });

        Schema::create('operation_logs', function (Blueprint $table) {
            $table->comment('账户操作日志');
            $table->id()->comment('主键');
            $table->unsignedBigInteger('admin_id')->nullable()->comment('操作人');
            $table->string('admin_name', 50)->comment('操作人姓名');
            $table->string('username', 50)->comment('操作人账号');
            $table->string('action', 20)->comment('动作：create 新增，update 修改，delete 删除');
            $table->string('module', 32)->comment('模块标识');
            $table->string('summary', 255)->comment('操作说明');
            $table->string('method', 10)->comment('请求方法');
            $table->string('path', 255)->comment('请求路径');
            $table->string('ip', 45)->nullable()->comment('IP');
            $table->timestamps();

            $table->index('admin_id');
            $table->index('module');
            $table->index('action');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operation_logs');
        Schema::dropIfExists('admin_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('roles');
    }
};
