<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Bill;
use App\Models\Building;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Vehicle;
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

    public function test_updating_price_recalculates_unpaid_bills_only(): void
    {
        $building = Building::query()->create([
            'name' => '1号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = House::query()->create([
            'building_id' => $building->id,
            'unit' => '1',
            'floor' => 1,
            'room_number' => '101',
            'area' => 80,
            'house_type' => '两室一厅',
            'status' => 1,
        ]);
        $property = FeeStandard::query()->create([
            'name' => '住宅物业费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 2,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);
        $unpaid = $this->bill($house->id, $property->id, 12, '160.00', '80.00');
        $missingArea = $this->bill($house->id, $property->id, 10, '1.00', null);
        $paid = $this->bill($house->id, $property->id, 11, '160.00', '80.00', Bill::STATUS_PAID);

        $this->withToken($this->token)->putJson('/api/admin/fee-standards/'.$property->id, [
            'name' => '住宅物业费',
            'type' => 'house',
            'unit_price' => 2.5,
            'status' => 1,
        ])->assertOk()->assertJsonPath('data.unit_price', '2.50');

        $this->assertSame('200.00', $unpaid->refresh()->amount);
        $this->assertSame('200.00', $missingArea->refresh()->amount);
        $this->assertSame('160.00', $paid->refresh()->amount);

        $vehicle = Vehicle::query()->create(['code' => 'A-001', 'owner_name' => '张三']);
        $parking = FeeStandard::query()->create([
            'name' => '车位管理费',
            'type' => FeeStandard::TYPE_VEHICLE,
            'charge_method' => FeeStandard::CHARGE_FIXED,
            'fixed_amount' => 100,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);
        $parkingBill = Bill::query()->create([
            'subject_type' => 'vehicle',
            'subject_id' => $vehicle->id,
            'fee_standard_id' => $parking->id,
            'year' => 2026,
            'month' => 12,
            'amount' => 100,
            'due_date' => '2026-12-31',
            'status' => Bill::STATUS_UNPAID,
            'paid_amount' => 0,
        ]);

        $this->withToken($this->token)->putJson('/api/admin/fee-standards/'.$parking->id, [
            'name' => '车位管理费',
            'type' => 'vehicle',
            'fixed_amount' => 180,
            'status' => 1,
        ])->assertOk();

        $this->assertSame('180.00', $parkingBill->refresh()->amount);
    }

    private function bill(int $houseId, int $standardId, int $month, string $amount, ?string $area, string $status = Bill::STATUS_UNPAID): Bill
    {
        return Bill::query()->create([
            'subject_type' => 'house',
            'subject_id' => $houseId,
            'fee_standard_id' => $standardId,
            'year' => 2026,
            'month' => $month,
            'amount' => $amount,
            'area' => $area,
            'due_date' => sprintf('2026-%02d-28', $month),
            'status' => $status,
            'paid_amount' => $status === Bill::STATUS_PAID ? $amount : 0,
        ]);
    }
}
