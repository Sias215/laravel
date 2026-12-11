<?php

namespace Tests\Feature;

use App\Models\Admin;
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

    public function test_arrears_follow_validity_and_can_be_exported(): void
    {
        $east = Building::query()->create(['name' => '1号楼', 'total_floors' => 18, 'status' => 1]);
        $west = Building::query()->create(['name' => '2号楼', 'total_floors' => 6, 'status' => 1]);
        $validUntil = now('Asia/Shanghai')->subDays(10)->toDateString();
        $first = $this->house($east->id, '101', '张三', $validUntil);
        $second = $this->house($west->id, '201', '李四', now('Asia/Shanghai')->toDateString());
        $this->house($east->id, '102', '停用', null, 0);
        $this->standard('物业费', '88.00');

        $this->getJson('/api/admin/bills/arrears')->assertUnauthorized();

        $list = $this->withToken($this->token)->getJson('/api/admin/bills/arrears?'.http_build_query([
            'building_id' => $east->id,
            'type' => 'house',
            'unpaid_only' => 1,
            'per_page' => 10,
        ]));

        $list->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.subject_label', '1号楼-1-101')
            ->assertJsonPath('data.list.0.owner_name', '张三')
            ->assertJsonPath('data.list.0.fee_name', '物业费')
            ->assertJsonPath('data.list.0.amount', '88.00')
            ->assertJsonPath('data.list.0.valid_until', $validUntil)
            ->assertJsonPath('data.list.0.overdue_days', 10);

        $this->withToken($this->token)->getJson('/api/admin/bills/arrears?unpaid_only=0&per_page=10')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        $export = $this->withToken($this->token)->get('/api/admin/bills/arrears/export?'.http_build_query([
            'building_id' => $east->id,
            'type' => 'house',
        ]));

        $export->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'arrears');
        file_put_contents($path, $export->streamedContent());
        $sheet = IOFactory::load($path)->getActiveSheet();

        $this->assertSame('对象', $sheet->getCell('A1')->getValue());
        $this->assertSame('有效期', $sheet->getCell('E1')->getValue());
        $this->assertSame('逾期天数', $sheet->getCell('F1')->getValue());
        $this->assertSame('1号楼-1-101', $sheet->getCell('A2')->getValue());
        $this->assertSame('张三', $sheet->getCell('B2')->getValue());
        $this->assertSame('物业费', $sheet->getCell('C2')->getValue());
        $this->assertSame(10, (int) $sheet->getCell('F2')->getValue());
        $this->assertNull($sheet->getCell('A3')->getValue());
        $this->assertNotNull($second->id);
    }

    private function house(int $buildingId, string $roomNumber, string $owner, ?string $validUntil, int $status = 1): House
    {
        return House::query()->create([
            'building_id' => $buildingId,
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => $roomNumber,
            'area' => 80,
            'owner_name' => $owner,
            'house_type' => '两室一厅',
            'valid_until' => $validUntil,
            'status' => $status,
        ]);
    }

    private function standard(string $name, string $amount): FeeStandard
    {
        return FeeStandard::query()->create([
            'name' => $name,
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_FIXED,
            'fixed_amount' => $amount,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);
    }
};
