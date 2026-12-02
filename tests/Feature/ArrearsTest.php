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
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ArrearsTest extends TestCase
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

    public function test_arrears_can_be_filtered_and_exported(): void
    {
        $east = Building::query()->create(['name' => '1号楼', 'total_floors' => 18, 'status' => 1]);
        $west = Building::query()->create(['name' => '2号楼', 'total_floors' => 6, 'status' => 1]);
        $first = $this->house($east->id, '101', '张三');
        $second = $this->house($west->id, '201', '李四');
        $property = $this->standard('物业费', FeeStandard::TYPE_PROPERTY);
        $garbage = $this->standard('垃圾费', FeeStandard::TYPE_GARBAGE);

        $overdue = $this->bill($first, $property, 1, now()->subDays(10)->toDateString());
        $this->bill($first, $property, 2, now()->addDay()->toDateString(), Bill::STATUS_PAID);
        $this->bill($second, $garbage, 1, now()->subDays(3)->toDateString());

        $this->getJson('/api/admin/bills/arrears')->assertUnauthorized();

        $this->withToken($this->token)->getJson('/api/admin/bills/arrears?month=1')
            ->assertStatus(422)
            ->assertJsonPath('message', '按月份筛选时请同时传入年份');

        $list = $this->withToken($this->token)->getJson('/api/admin/bills/arrears?'.http_build_query([
            'year' => 2026,
            'month' => 1,
            'building_id' => $east->id,
            'type' => 'property',
            'unpaid_only' => 1,
            'per_page' => 10,
        ]));

        $list->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.house_label', '1号楼-1单元-101')
            ->assertJsonPath('data.list.0.owner_name', '张三')
            ->assertJsonPath('data.list.0.fee_name', '物业费')
            ->assertJsonPath('data.list.0.amount', '88.00')
            ->assertJsonPath('data.list.0.due_date', $overdue->due_date->toDateString())
            ->assertJsonPath('data.list.0.overdue_days', 10);

        $this->withToken($this->token)->getJson('/api/admin/bills/arrears?year=2026&unpaid_only=0&per_page=10')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 3);

        $export = $this->withToken($this->token)->get('/api/admin/bills/arrears/export?'.http_build_query([
            'year' => 2026,
            'month' => 1,
            'building_id' => $east->id,
            'type' => 'property',
        ]));

        $export->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'arrears');
        file_put_contents($path, $export->streamedContent());
        $sheet = IOFactory::load($path)->getActiveSheet();

        $this->assertSame('楼栋-房号', $sheet->getCell('A1')->getValue());
        $this->assertSame('逾期天数', $sheet->getCell('F1')->getValue());
        $this->assertSame('1号楼-1单元-101', $sheet->getCell('A2')->getValue());
        $this->assertSame('张三', $sheet->getCell('B2')->getValue());
        $this->assertSame('物业费', $sheet->getCell('C2')->getValue());
        $this->assertSame(10, (int) $sheet->getCell('F2')->getValue());
        $this->assertNull($sheet->getCell('A3')->getValue());
    }

    private function house(int $buildingId, string $roomNumber, string $owner): House
    {
        return House::query()->create([
            'building_id' => $buildingId,
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => $roomNumber,
            'area' => 80,
            'owner_name' => $owner,
            'house_type' => '两室一厅',
            'status' => 1,
        ]);
    }

    private function standard(string $name, string $type): FeeStandard
    {
        return FeeStandard::query()->create([
            'name' => $name,
            'type' => $type,
            'charge_method' => FeeStandard::CHARGE_FIXED,
            'fixed_amount' => 10,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'effective_date' => '2026-01-01',
            'status' => 1,
        ]);
    }

    private function bill(House $house, FeeStandard $standard, int $month, string $dueDate, string $status = Bill::STATUS_UNPAID): Bill
    {
        return Bill::query()->create([
            'house_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'year' => 2026,
            'month' => $month,
            'amount' => 88,
            'due_date' => $dueDate,
            'status' => $status,
            'paid_amount' => $status === Bill::STATUS_PAID ? 88 : 0,
        ]);
    }
}
