<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminPageTest extends TestCase
{
    public function test_admin_pages_render(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('登录');
        $this->get('/admin')->assertOk()->assertSee('工作台');
        $this->get('/admin/buildings')->assertOk()->assertSee('楼栋 / 房屋');
        $this->get('/admin/fee-standards')->assertOk()->assertSee('收费标准');
        $this->get('/admin/bills')->assertOk()->assertSee('生成全年账单');
        $this->get('/admin/payments')->assertOk()->assertSee('搜索房屋');
        $this->get('/admin/arrears')->assertOk()->assertSee('欠费查询');
    }
}
