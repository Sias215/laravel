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

    public function test_fee_standard_crud(): void
    {
        $this->getJson('/api/admin/fee-standards')->assertUnauthorized();

        $property = $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '住宅物业费',
            'type' => 'property',
            'charge_method' => 'area',
            'unit_price' => 2.8,
            'fixed_amount' => 99,
            'effective_date' => '2026-01-01',
            'expire_date' => '2026-12-31',
            'is_default' => true,
        ])->assertCreated()
            ->assertJsonPath('message', '创建成功')
            ->assertJsonPath('data.unit_price', '2.80')
            ->assertJsonPath('data.fixed_amount', null)
            ->assertJsonPath('data.cycle', 'month')
            ->assertJsonPath('data.is_default', true)
            ->json('data');

        $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '车位管理费',
            'type' => 'parking',
            'charge_method' => 'fixed',
            'effective_date' => '2026-01-01',
        ])->assertStatus(422)->assertJsonPath('message', '请输入固定金额');

        $parking = $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '车位管理费',
            'type' => 'parking',
            'charge_method' => 'fixed',
            'unit_price' => 3,
            'fixed_amount' => 150,
            'effective_date' => '2026-03-01',
            'is_default' => 0,
            'status' => 1,
        ])->assertCreated()
            ->assertJsonPath('data.unit_price', null)
            ->assertJsonPath('data.fixed_amount', '150.00')
            ->json('data');

        $this->withToken($this->token)->postJson('/api/admin/fee-standards', [
            'name' => '住宅物业费',
            'type' => 'property',
            'charge_method' => 'area',
            'unit_price' => 1,
            'effective_date' => '2026-01-01',
        ])->assertStatus(422);

        $this->withToken($this->token)->getJson('/api/admin/fee-standards?keyword=物业&type=property')
            ->assertOk()
            ->assertJsonPath('message', 'ok')
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $property['id']);

        $this->withToken($this->token)->getJson('/api/admin/fee-standards/'.$property['id'])
            ->assertOk()
            ->assertJsonPath('data.name', '住宅物业费');

        $this->withToken($this->token)->putJson('/api/admin/fee-standards/'.$property['id'], [
            'name' => '住宅物业费',
            'type' => 'property',
            'charge_method' => 'quantity',
            'unit_price' => 12,
            'effective_date' => '2026-01-01',
            'expire_date' => '2025-12-31',
            'is_default' => false,
            'status' => 0,
        ])->assertStatus(422)->assertJsonPath('message', '失效日期不能早于生效日期');

        $this->withToken($this->token)->putJson('/api/admin/fee-standards/'.$property['id'], [
            'name' => '住宅物业费（调整）',
            'type' => 'property',
            'charge_method' => 'quantity',
            'unit_price' => 12,
            'effective_date' => '2026-01-01',
            'expire_date' => null,
            'is_default' => false,
            'status' => 0,
        ])->assertOk()
            ->assertJsonPath('data.charge_method', 'quantity')
            ->assertJsonPath('data.status', 0)
            ->assertJsonPath('data.expire_date', null);

        $this->withToken($this->token)->deleteJson('/api/admin/fee-standards/'.$parking['id'])
            ->assertOk()
            ->assertJsonPath('message', '已删除')
            ->assertJsonPath('data', null);

        $this->withToken($this->token)->getJson('/api/admin/fee-standards/99999')
            ->assertNotFound()
            ->assertJsonPath('message', '收费标准不存在');
    }
}
