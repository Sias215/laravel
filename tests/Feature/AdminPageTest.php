<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminPageTest extends TestCase
{
    public function test_admin_pages_render(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('登录')->assertDontSee('本地默认账号')->assertDontSee('12345678');
        $this->get('/admin')->assertOk()->assertSee('工作台');
        $this->get('/admin/buildings')->assertOk()->assertSee('楼栋列表')->assertSee('编辑楼栋')->assertDontSee('楼栋信息');
        $this->get('/admin/buildings/create')->assertOk()->assertSee('楼栋信息')->assertDontSee('编辑楼栋');
        $houses = $this->get('/admin/houses')->assertOk()->assertSee('房屋列表')->assertSee('编辑房屋')->assertSee('导入 Excel')->assertSee('导出')->assertSee('入伙日期')->assertSee('全部单元')->assertSee('储藏室号')->assertSee('车位号')->assertSee('业主姓名')->assertSee('value="owner_name"', false)->assertDontSee('房屋信息');
        $this->assertSame(1, preg_match('/<thead[\s\S]*?<\/thead>/', $houses->getContent(), $houseHead));
        $this->assertStringNotContainsString('楼层', $houseHead[0]);
        $this->assertStringContainsString('管理区', $houseHead[0]);
        $houses->assertSeeInOrder(['管理区', '楼栋', '单元', '房号', '房间代码', '客户', '电话', '面积', '储藏室号', '车位号', '入伙日期', '有效期', '电表底数', '水表底数', '今年最近电表数', '今年最近水表数', '状态']);
        $this->get('/admin/houses/create')->assertOk()->assertSee('房屋信息')->assertDontSee('编辑房屋');
        $this->get('/admin/vehicles')->assertOk()->assertSee('车辆列表')->assertSee('编辑车辆')->assertSee('导入 Excel')->assertDontSee('车辆信息');
        $this->get('/admin/vehicles/create')->assertOk()->assertSee('车辆信息')->assertDontSee('编辑车辆');
        $this->get('/admin/storefronts')->assertOk()->assertSee('门面房列表')->assertSee('编辑门面房')->assertSee('导入 Excel')->assertDontSee('门面房信息');
        $this->get('/admin/storefronts/create')->assertOk()->assertSee('门面房信息')->assertDontSee('编辑门面房');
        $this->get('/admin/fee-standards')->assertOk()->assertSee('标准列表')->assertSee('编辑标准')->assertDontSee('生成待缴费订单')->assertDontSee('标准信息');
        $this->get('/admin/fee-standards/create')->assertOk()->assertSee('标准信息')->assertDontSee('编辑标准');
        $this->get('/admin/payment-orders')->assertOk()->assertSee('缴费列表')->assertSee('未缴费')->assertSee('已缴费')->assertSee('统计汇总')->assertSee('应收金额')->assertSee('已收金额')->assertSee('欠费金额')->assertSee('导出')->assertSee('有效期')->assertSee('value="'.now('Asia/Shanghai')->format('Y-m').'"', false);
        $payments = $this->get('/admin/payments')->assertOk()->assertSee('门面房')->assertSee('车位')->assertSee('应收金额')->assertSee('可以直接修改')->assertSee('客服微信')->assertSee('刷卡')->assertSee('公户')->assertSee('收据预览')->assertSee('预览收据')->assertSee('房间代码')->assertSee('收费开始')->assertSee('收费结束');
        $this->assertStringContainsString('id="pay-payable" type="number"', $payments->getContent());
        $this->assertStringNotContainsString('id="pay-payable" type="text" readonly', $payments->getContent());
        $this->get('/admin/arrears')->assertOk()->assertSee('欠费查询')->assertSee('水电费');
        $this->get('/admin/accounts')->assertOk()->assertSee('账户管理')->assertSee('新增账户')->assertSee('重置密码');
        $this->get('/admin/roles')->assertOk()->assertSee('角色权限')->assertSee('新增角色');
        $this->get('/admin/operation-logs')->assertOk()->assertSee('操作日志')->assertSee('查询不会写入日志')->assertSee('打印');
    }
}
