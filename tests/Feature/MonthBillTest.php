<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Bill;
use App\Models\Building;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Storefront;
use App\Models\Vehicle;
use App\Services\JwtService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MonthBillTest extends TestCase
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

    public function test_generate_current_month_orders_for_three_subjects(): void
    {
        $building = Building::query()->create([
            'name' => '1号楼',
            'total_floors' => 18,
            'status' => 1,
        ]);

        $active = House::query()->create([
            'building_id' => $building->id,
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => '101',
            'area' => 88.5,
            'house_type' => '两室一厅',
            'status' => 1,
        ]);

        House::query()->create([
            'building_id' => $building->id,
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => '102',
            'area' => 60,
            'house_type' => '一室一厅',
            'status' => 0,
        ]);

        Vehicle::query()->create(['code' => 'A-001', 'owner_name' => '张三']);

        $rented = Storefront::query()->create([
            'door_no' => '4-01',
            'shop_name' => '月子中心',
            'area' => 100,
        ]);

        Storefront::query()->create(['door_no' => '4-02']);

        FeeStandard::query()->create([
            'name' => '住宅物业费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 2.5,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        FeeStandard::query()->create([
            'name' => '车位管理费',
            'type' => FeeStandard::TYPE_VEHICLE,
            'charge_method' => FeeStandard::CHARGE_FIXED,
            'fixed_amount' => 150,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        FeeStandard::query()->create([
            'name' => '门面房物业费',
            'type' => FeeStandard::TYPE_STOREFRONT,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 3,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        FeeStandard::query()->create([
            'name' => '停用标准',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 9,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 0,
        ]);

        $this->postJson('/api/admin/fee-standards/generate')->assertUnauthorized();

        $this->withToken($this->token)->postJson('/api/admin/fee-standards/generate', [
            'period' => '2026-12',
        ])->assertOk()
            ->assertJsonPath('message', '已生成待缴费订单')
            ->assertJsonPath('data.created', 3)
            ->assertJsonPath('data.skipped', 0)
            ->assertJsonPath('data.omitted', 1);

        $houseBill = Bill::query()->where('subject_type', 'house')->where('subject_id', $active->id)->first();
        $this->assertNotNull($houseBill);
        $this->assertSame('221.25', $houseBill->amount);
        $this->assertSame('88.50', $houseBill->area);
        $this->assertSame('2026-12-31', $houseBill->due_date->toDateString());
        $this->assertSame(Bill::STATUS_UNPAID, $houseBill->status);

        $this->assertSame('150.00', Bill::query()->where('subject_type', 'vehicle')->value('amount'));
        $this->assertSame('300.00', Bill::query()->where('subject_type', 'storefront')->where('subject_id', $rented->id)->value('amount'));
        $this->assertSame(0, Bill::query()->where('subject_type', 'storefront')->where('subject_id', '!=', $rented->id)->count());
        $this->assertSame(3, Bill::query()->count());

        $this->withToken($this->token)->postJson('/api/admin/fee-standards/generate', [
            'period' => '2026-12',
        ])->assertOk()
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.skipped', 3);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders?status=unpaid&type=house&year=2026&month=12')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.subject_type_label', '房屋')
            ->assertJsonPath('data.list.0.amount', '221.25');
    }
}
