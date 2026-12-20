<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\JwtService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FeeStandardTest extends TestCase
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

    public function test_fee_standard_is_bound_to_house_vehicle_or_storefront(): void
    {
        $this->getJson('/api/admin/fee-standards')->assertUnauthorized();

        $property = $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '住宅物业费',
            'type' => 'house',
            'unit_price' => 2.8,
            'fixed_amount' => 99,
        ])->assertCreated()
            ->assertJsonPath('message', '创建成功')
            ->assertJsonPath('data.type', 'house')
            ->assertJsonPath('data.charge_method', 'area')
            ->assertJsonPath('data.unit_price', '2.80')
            ->assertJsonPath('data.fixed_amount', null)
            ->assertJsonPath('data.cycle', 'month')
            ->json('data');

        $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '车位管理费',
            'type' => 'vehicle',
        ])->assertStatus(422)->assertJsonPath('message', '请输入每月金额');

        $parking = $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '车位管理费',
            'type' => 'vehicle',
            'unit_price' => 3,
            'fixed_amount' => 150,
            'status' => 1,
        ])->assertCreated()
            ->assertJsonPath('data.charge_method', 'fixed')
            ->assertJsonPath('data.unit_price', null)
            ->assertJsonPath('data.fixed_amount', '150.00')
            ->json('data');

        $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '门面房物业费',
            'type' => 'storefront',
            'unit_price' => 4.5,
        ])->assertCreated()
            ->assertJsonPath('data.charge_method', 'area')
            ->assertJsonPath('data.unit_price', '4.50');

        $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '住宅电费',
            'type' => 'house',
            'charge_method' => 'electric',
            'unit_price' => 0.62,
        ])->assertCreated()
            ->assertJsonPath('data.charge_method', 'electric')
            ->assertJsonPath('data.unit_price', '0.62')
            ->assertJsonPath('data.fixed_amount', null);

        $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '住宅水费',
            'type' => 'house',
            'charge_method' => 'water',
            'unit_price' => 3.5,
        ])->assertCreated()
            ->assertJsonPath('data.charge_method', 'water')
            ->assertJsonPath('data.unit_price', '3.50');

        $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '旧类型',
            'type' => 'property',
            'unit_price' => 1,
        ])->assertStatus(422)->assertJsonPath('message', '关联对象只能是房屋、车辆或门面房');

        $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '住宅物业费',
            'type' => 'house',
            'unit_price' => 1,
        ])->assertStatus(422);

        $this->withToken($this->token)->getJson('/api/admin/fee-standards?keyword=物业&type=house')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $property['id']);

        $this->withToken($this->token)->putJson('/api/admin/fee-standards/'.$property['id'], [
            'name' => '住宅物业费（调整）',
            'type' => 'house',
            'unit_price' => 3.2,
            'status' => 0,
        ])->assertOk()
            ->assertJsonPath('data.charge_method', 'area')
            ->assertJsonPath('data.unit_price', '3.20')
            ->assertJsonPath('data.status', 0);

        $this->withToken($this->token)->deleteJson('/api/admin/fee-standards/'.$parking['id'])
            ->assertOk()
            ->assertJsonPath('message', '已删除');

        $this->withToken($this->token)->getJson('/api/admin/fee-standards/99999')
            ->assertNotFound()
            ->assertJsonPath('message', '收费标准不存在');
    }
}
