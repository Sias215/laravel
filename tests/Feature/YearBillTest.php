<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Bill;
use App\Models\Building;
use App\Models\FeeStandard;
use App\Models\House;
use App\Services\JwtService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class YearBillTest extends TestCase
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

    public function test_generate_year_bills_for_enabled_houses(): void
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

        $disabledHouse = House::query()->create([
            'building_id' => $building->id,
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => '102',
            'area' => 60,
            'house_type' => '一室一厅',
            'status' => 0,
        ]);

        $property = FeeStandard::query()->create([
            'name' => '物业费',
            'type' => FeeStandard::TYPE_PROPERTY,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 2.5,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'effective_date' => '2026-01-01',
            'expire_date' => '2026-12-31',
            'is_default' => true,
            'status' => 1,
        ]);

        $garbage = FeeStandard::query()->create([
            'name' => '垃圾费',
            'type' => FeeStandard::TYPE_GARBAGE,
            'charge_method' => FeeStandard::CHARGE_FIXED,
            'fixed_amount' => 10,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'effective_date' => '2026-07-01',
            'is_default' => true,
            'status' => 1,
        ]);

        $disabled = FeeStandard::query()->create([
            'name' => '已停用停车费',
            'type' => FeeStandard::TYPE_PARKING,
            'charge_method' => FeeStandard::CHARGE_FIXED,
            'fixed_amount' => 100,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'effective_date' => '2026-01-01',
            'status' => 0,
        ]);

        $this->postJson('/api/admin/bills/generate-year')->assertUnauthorized();

        $this->withToken($this->token)->postJson('/api/admin/bills/generate-year', [
            'year' => 2026,
            'fee_standard_ids' => [$property->id, $garbage->id],
        ])->assertOk()
            ->assertJsonPath('message', '已生成全年账单')
            ->assertJsonPath('data.house_count', 1)
            ->assertJsonPath('data.created', 18)
            ->assertJsonPath('data.skipped', 0);

        $january = Bill::query()
            ->where('house_id', $active->id)
            ->where('fee_standard_id', $property->id)
            ->where('month', 1)
            ->first();

        $this->assertNotNull($january);
        $this->assertSame('221.25', $january->amount);
        $this->assertSame('88.50', $january->area);
        $this->assertSame('2026-01-31', $january->due_date->toDateString());
        $this->assertSame(Bill::STATUS_UNPAID, $january->status);
        $this->assertSame('0.00', $january->paid_amount);

        $this->assertSame(6, Bill::query()->where('fee_standard_id', $garbage->id)->count());
        $this->assertSame('10.00', Bill::query()->where('fee_standard_id', $garbage->id)->value('amount'));
        $this->assertSame(0, Bill::query()->where('house_id', $disabledHouse->id)->count());

        $this->withToken($this->token)->postJson('/api/admin/bills/generate-year', [
            'year' => 2026,
            'fee_standard_ids' => [$property->id, $garbage->id],
        ])->assertOk()
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.skipped', 18);

        $this->assertSame(18, Bill::query()->count());

        $this->withToken($this->token)->postJson('/api/admin/bills/generate-year', [
            'year' => 2026,
            'fee_standard_ids' => [$disabled->id],
        ])->assertStatus(422)->assertJsonPath('message', '收费标准已停用：已停用停车费');
    }
}
