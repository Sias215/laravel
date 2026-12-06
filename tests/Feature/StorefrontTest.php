<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Storefront;
use App\Services\JwtService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.secret' => 'testing-secret']);

        if (! Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table) {
                $table->id();
                $table->string('name', 50);
                $table->string('username', 50)->unique();
                $table->string('password');
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('last_login_at')->nullable();
                $table->timestamps();
            });
        }

        $admin = Admin::query()->create([
            'name' => '管理员',
            'username' => 'admin',
            'password' => '12345678!',
            'status' => 1,
        ]);

        $this->token = app(JwtService::class)->issue($admin);
    }

    public function test_storefront_crud_and_import_keeps_vacant_shops(): void
    {
        $this->getJson('/api/admin/storefronts')->assertUnauthorized();

        $created = $this->withToken($this->token)->postJson('/api/admin/storefronts', [
            'serial_no' => 1,
            'door_no' => '4-01',
            'shop_name' => '月子中心',
            'area' => 212.52,
            'contact_name' => '',
            'phone' => '15588290899',
            'paid_until' => '2024-11-01',
            'remark' => '',
        ])->assertCreated()
            ->assertJsonPath('data.door_no', '4-01')
            ->assertJsonPath('data.area', '212.52')
            ->assertJsonPath('data.contact_name', null)
            ->assertJsonPath('data.paid_until', '2024-11-01')
            ->json('data');

        $this->withToken($this->token)->postJson('/api/admin/storefronts', [
            'door_no' => '4-01',
            'shop_name' => '重复',
        ])->assertStatus(422);

        $this->withToken($this->token)->postJson('/api/admin/storefronts', [
            'door_no' => '4-02',
            'area' => 130,
        ])->assertCreated()
            ->assertJsonPath('data.shop_name', null)
            ->assertJsonPath('data.phone', null)
            ->assertJsonPath('data.paid_until', null);

        $this->withToken($this->token)->getJson('/api/admin/storefronts?door_no=4-01&shop_name=月子&phone=1558')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $created['id']);

        $this->withToken($this->token)->putJson('/api/admin/storefronts/'.$created['id'], [
            'serial_no' => 1,
            'door_no' => '4-01',
            'shop_name' => '月子中心',
            'area' => 220,
            'contact_name' => '张三',
            'phone' => '15588290899',
            'paid_until' => '2025-11-01',
            'remark' => '',
        ])->assertOk()
            ->assertJsonPath('data.area', '220.00')
            ->assertJsonPath('data.contact_name', '张三')
            ->assertJsonPath('data.remark', null);

        $html = tempnam(sys_get_temp_dir(), 'storefront').'.xls';
        file_put_contents($html, <<<'HTML'
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<table>
<tr><td>商 业 物 业 费 台 账</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
<tr><td>序号</td><td>门牌号</td><td>店铺名称</td><td>房屋面积</td><td>联系人</td><td>电话</td><td>交费期限</td><td>备注</td></tr>
<tr><td>1</td><td>4-01</td><td>月子中心</td><td>212.52</td><td></td><td>15588290899</td><td>2024.11.1</td><td></td></tr>
<tr><td>2</td><td>4-02</td><td></td><td>130</td><td></td><td></td><td></td><td></td></tr>
<tr><td>8</td><td>6-04</td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
<tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
<tr><td>序号</td><td>门牌号</td><td>店铺名称</td><td>房屋面积</td><td>联系人</td><td>电话</td><td>交费期限</td><td>备注</td></tr>
<tr><td>9</td><td>6-05</td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
<tr><td>99</td><td></td><td>缺门牌</td><td></td><td></td><td></td><td></td><td></td></tr>
</table>
</html>
HTML);

        $this->withToken($this->token)->post('/api/admin/storefronts/import', [
            'file' => new UploadedFile($html, '门市台账.xls', 'application/vnd.ms-excel', null, true),
        ])->assertOk()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.updated', 2)
            ->assertJsonPath('data.failed', 1)
            ->assertJsonPath('data.errors.0.message', '请填写门牌号');

        $updated = Storefront::query()->where('door_no', '4-01')->first();
        $this->assertNotNull($updated);
        $this->assertSame('2024-11-01', $updated->paid_until->toDateString());
        $this->assertNull($updated->contact_name);

        $vacant = Storefront::query()->where('door_no', '6-04')->first();
        $this->assertNotNull($vacant);
        $this->assertSame(8, $vacant->serial_no);
        $this->assertNull($vacant->shop_name);
        $this->assertNull($vacant->area);
        $this->assertNull($vacant->contact_name);
        $this->assertNull($vacant->phone);
        $this->assertNull($vacant->paid_until);
        $this->assertNotNull(Storefront::query()->where('door_no', '6-05')->whereNull('shop_name')->first());

        $this->withToken($this->token)->get('/api/admin/storefronts/import-template')->assertOk();

        $this->withToken($this->token)->post('/api/admin/storefronts/import', [
            'file' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain'),
        ])->assertStatus(422);

        $this->withToken($this->token)->deleteJson('/api/admin/storefronts/'.$created['id'])->assertOk();
        $this->assertNull(Storefront::query()->find($created['id']));
    }
}
