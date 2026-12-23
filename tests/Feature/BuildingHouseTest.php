<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\JwtService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BuildingHouseTest extends TestCase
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

    public function test_building_and_house_crud_with_filters(): void
    {
        $this->getJson('/api/admin/buildings')->assertUnauthorized();

        $first = $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '1号楼',
            'total_floors' => 18,
            'remark' => '东区',
        ])->assertCreated()->assertJsonPath('data.name', '1号楼')->json('data');

        $second = $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '2号楼',
            'total_floors' => 6,
            'status' => 0,
        ])->assertCreated()->json('data');

        $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '1号楼',
            'total_floors' => 3,
        ])->assertStatus(422);

        $this->withToken($this->token)->getJson('/api/admin/buildings?keyword=1号&per_page=10')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $first['id']);

        $this->withToken($this->token)->getJson('/api/admin/buildings/'.$first['id'])
            ->assertOk()
            ->assertJsonPath('data.total_floors', 18);

        $this->withToken($this->token)->putJson('/api/admin/buildings/'.$first['id'], [
            'name' => '1号楼',
            'total_floors' => 20,
            'remark' => '已加层',
            'status' => 1,
        ])->assertOk()->assertJsonPath('data.total_floors', 20);

        $occupied = $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $first['id'],
            'unit' => '1单元',
            'floor' => 8,
            'room_number' => '801',
            'area' => 89.5,
            'owner_name' => '张三',
            'owner_phone' => '13800000000',
            'house_type' => '两室一厅',
        ])->assertCreated()->assertJsonPath('data.building.name', '1号楼')->json('data');

        $other = $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $second['id'],
            'unit' => '2单元',
            'floor' => 2,
            'room_number' => '201',
            'area' => 66,
            'owner_name' => '李四',
            'owner_phone' => '13900000000',
            'house_type' => '一室一厅',
        ])->assertCreated()->json('data');

        $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $first['id'],
            'unit' => '1单元',
            'floor' => 8,
            'room_number' => '801',
            'area' => 90,
            'house_type' => '两室一厅',
        ])->assertStatus(422);

        $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $first['id'],
            'unit' => '1单元',
            'floor' => 30,
            'room_number' => '3001',
            'area' => 90,
            'house_type' => '三室两厅',
        ])->assertStatus(422);

        $this->withToken($this->token)->getJson('/api/admin/houses?building_id='.$first['id'])
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.room_number', '801');

        $this->withToken($this->token)->getJson('/api/admin/houses?building=2号楼&room_number=201&owner_name=李')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $other['id']);

        $this->withToken($this->token)->getJson('/api/admin/houses?building_id='.$second['id'].'&unit=2单元')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $other['id']);

        $this->withToken($this->token)->getJson('/api/admin/houses/units?building_id='.$first['id'])
            ->assertOk()
            ->assertJsonPath('data.0', '1单元');

        $this->withToken($this->token)->putJson('/api/admin/houses/'.$occupied['id'], [
            'building_id' => $first['id'],
            'community_code' => 'xh',
            'room_code' => '1-1-901',
            'unit' => '1单元',
            'floor' => 9,
            'room_number' => '901',
            'area' => 91.25,
            'owner_name' => '张三,李四',
            'owner_phone' => '13800000001,13900000000',
            'move_in_date' => '2015-02-09',
            'electric_meter' => 43,
            'water_meter' => 73.5,
            'latest_electric_meter' => 120.5,
            'latest_water_meter' => 88,
            'house_type' => '三室一厅',
            'storage_room_no' => 'C-09',
            'parking_space_no' => 'P-09',
            'status' => 1,
        ])->assertOk()
            ->assertJsonPath('data.room_number', '901')
            ->assertJsonPath('data.community_code', 'xh')
            ->assertJsonPath('data.room_code', '1-1-901')
            ->assertJsonPath('data.storage_room_no', 'C-09')
            ->assertJsonPath('data.parking_space_no', 'P-09')
            ->assertJsonPath('data.owner_name', '张三,李四')
            ->assertJsonPath('data.move_in_date', '2015-02-09')
            ->assertJsonPath('data.electric_meter', '43.00')
            ->assertJsonPath('data.water_meter', '73.50')
            ->assertJsonPath('data.latest_electric_meter', '120.50')
            ->assertJsonPath('data.latest_water_meter', '88.00');

        $this->withToken($this->token)->getJson('/api/admin/houses?parking_space_no=P-09')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $occupied['id']);

        $this->withToken($this->token)->getJson('/api/admin/houses?storage_room_no=C-09')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $occupied['id']);

        $this->withToken($this->token)->getJson('/api/admin/houses?room_code=1-1-901')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $occupied['id']);

        $this->withToken($this->token)->putJson('/api/admin/buildings/'.$first['id'], [
            'name' => '1号楼',
            'total_floors' => 3,
        ])->assertStatus(422);

        $this->withToken($this->token)->deleteJson('/api/admin/buildings/'.$first['id'])
            ->assertStatus(422);

        $this->withToken($this->token)->deleteJson('/api/admin/houses/'.$occupied['id'])
            ->assertOk();

        $this->withToken($this->token)->deleteJson('/api/admin/houses/'.$other['id'])
            ->assertOk();

        $this->withToken($this->token)->deleteJson('/api/admin/buildings/'.$second['id'])
            ->assertOk();

        $this->withToken($this->token)->getJson('/api/admin/houses')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);
    }

    public function test_houses_can_be_exported_with_the_same_filters(): void
    {
        $building = $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '8号楼',
            'code' => '8',
            'total_floors' => 30,
        ])->assertCreated()->json('data');
        $other = $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '9号楼',
            'code' => '9',
            'total_floors' => 6,
        ])->assertCreated()->json('data');

        $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $building['id'],
            'community_code' => 'xh',
            'room_code' => '8-1-2504',
            'unit' => '1',
            'floor' => 25,
            'room_number' => '2504',
            'area' => 89.5,
            'owner_name' => '温成龙',
            'owner_phone' => '13800000000',
            'move_in_date' => '2015-02-09',
            'valid_until' => '2026-12-31',
            'electric_meter' => 43,
            'water_meter' => 73.5,
            'storage_room_no' => 'C-09',
            'parking_space_no' => 'P-09',
        ])->assertCreated();
        $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $other['id'],
            'unit' => '2',
            'floor' => 1,
            'room_number' => '101',
            'area' => 60,
            'owner_name' => '李四',
        ])->assertCreated();

        $this->flushHeaders();
        $this->get('/api/admin/houses/export?owner_name='.rawurlencode('温'))->assertUnauthorized();

        $export = $this->withToken($this->token)->get('/api/admin/houses/export?'.http_build_query([
            'building_id' => $building['id'],
            'unit' => '1',
            'room_number' => '2504',
            'owner_name' => '温',
        ]));
        $export->assertOk();
        $this->assertStringContainsString(
            rawurlencode('房屋列表.xlsx'),
            (string) $export->headers->get('content-disposition')
        );

        $path = tempnam(sys_get_temp_dir(), 'houses');
        file_put_contents($path, $export->streamedContent());
        $sheet = IOFactory::load($path)->getActiveSheet();
        $this->assertSame('管理区', $sheet->getCell('A1')->getValue());
        $this->assertSame('今年最近电表数', $sheet->getCell('O1')->getValue());
        $this->assertSame('今年最近水表数', $sheet->getCell('P1')->getValue());
        $this->assertSame('状态', $sheet->getCell('Q1')->getValue());
        $this->assertSame('xh', $sheet->getCell('A2')->getValue());
        $this->assertSame('8号楼', $sheet->getCell('B2')->getValue());
        $this->assertSame('1', $sheet->getCell('C2')->getValue());
        $this->assertSame('2504', $sheet->getCell('D2')->getValue());
        $this->assertSame('8-1-2504', $sheet->getCell('E2')->getValue());
        $this->assertSame('温成龙', $sheet->getCell('F2')->getValue());
        $this->assertSame('C-09', $sheet->getCell('I2')->getValue());
        $this->assertSame('P-09', $sheet->getCell('J2')->getValue());
        $this->assertSame('2015-02-09', $sheet->getCell('K2')->getValue());
        $this->assertSame('2026-12-31', $sheet->getCell('L2')->getValue());
        $this->assertSame('启用', $sheet->getCell('Q2')->getValue());
        $this->assertNull($sheet->getCell('A3')->getValue());
    }

    public function test_house_import_creates_and_updates_from_template(): void
    {
        $first = $this->spreadsheet([
            ['管理区', '楼宇代码', '单元', '房间代码', '房号', '单元', '楼层', '客户名称', '建筑面积', '联系方式', '入伙日期', '电表底数', '水表底数', '交费截止日期'],
            ['项目区域划分', '管理区代码+楼栋号', '比如一单元', '楼宇代码+单元+房间号', '房间号', '几单元', '几楼', '如有多个用英文,隔开', '房本面积', '如果有则填写', '上房时间', '最近一次抄表', '最近一次抄表', ''],
            ['xh', 'xh-1', '1', '1-1-101', '101', '1', 8, '杨启华,李四', 140.22, '15588236763,13563213211', 42044, 43, 73, '2026.6.30'],
            ['xh', 'xh-1', '1', '1-1-102', '', '1', 1, '无人', 10, '', '', '', '', ''],
            ['xh', 'xh-1', '1', '1-1-103', '103', '1', 1, '无人', 10, '', '', '', '', ''],
        ], true);

        $this->withToken($this->token)->post('/api/admin/houses/import', [
            'file' => new \Illuminate\Http\UploadedFile($first, '房间客户资料.xls', 'application/vnd.ms-excel', null, true),
        ])->assertOk()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.updated', 0)
            ->assertJsonPath('data.failed', 1)
            ->assertJsonPath('data.buildings_created', 1)
            ->assertJsonPath('data.errors.0.message', '请填写房号');

        $house = \App\Models\House::query()->first();
        $this->assertNotNull($house);
        $this->assertSame('xh', $house->community_code);
        $this->assertSame('1-1-101', $house->room_code);
        $this->assertSame('1', $house->unit);
        $this->assertSame(8, $house->floor);
        $this->assertSame('101', $house->room_number);
        $this->assertSame('杨启华,李四', $house->owner_name);
        $this->assertSame('15588236763,13563213211', $house->owner_phone);
        $this->assertNull($house->id_card);
        $this->assertSame('2015-02-09', $house->move_in_date->toDateString());
        $this->assertSame('43.00', $house->electric_meter);
        $this->assertSame('73.00', $house->water_meter);
        $this->assertNull($house->storage_room_no);
        $this->assertNull($house->parking_space_no);
        $this->assertSame('2026-06-30', $house->valid_until->toDateString());
        $blankDeadline = \App\Models\House::query()->where('room_number', '103')->first();
        $this->assertNotNull($blankDeadline);
        $this->assertSame('2021-12-01', $blankDeadline->valid_until->toDateString());
        $this->assertSame('xh-1', $house->building->code);
        $this->assertSame(8, $house->building->total_floors);

        $second = $this->spreadsheet([
            ['管理区', '楼宇代码', '单元', '房间代码', '房号', '单元', '楼层', '客户名称', '建筑面积', '联系方式', '入伙日期', '电表底数', '水表底数', '今年最近电表数', '今年最近水表数', '储藏室号', '车位号', '有效期'],
            ['xh', 'xh-1', '1', '1-1-101', '101', '1', 9, '王五', 141, '13900000000', '2016-03-01', '', 12, 130, 40.5, 'C-201', '', '2027-01-15'],
        ], false);

        $this->withToken($this->token)->post('/api/admin/houses/import', [
            'file' => new \Illuminate\Http\UploadedFile($second, '房间客户资料.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ])->assertOk()
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.updated', 1)
            ->assertJsonPath('data.buildings_created', 0);

        $house->refresh();
        $this->assertSame('王五', $house->owner_name);
        $this->assertSame(9, $house->floor);
        $this->assertNull($house->electric_meter);
        $this->assertSame('130.00', $house->latest_electric_meter);
        $this->assertSame('40.50', $house->latest_water_meter);
        $this->assertSame('2016-03-01', $house->move_in_date->toDateString());
        $this->assertSame('2027-01-15', $house->valid_until->toDateString());
        $this->assertSame('', $house->house_type);
        $this->assertSame('C-201', $house->storage_room_no);
        $this->assertNull($house->parking_space_no);
        $this->assertSame(9, $house->building->refresh()->total_floors);

        $this->withToken($this->token)->get('/api/admin/houses/import-template')
            ->assertOk();

        $this->withToken($this->token)->post('/api/admin/houses/import', [
            'file' => new \Illuminate\Http\UploadedFile($this->spreadsheet([['姓名'], ['张三']], false), 'bad.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ])->assertStatus(422);
    }

    public function test_buildings_and_houses_are_ordered_by_code_unit_and_room(): void
    {
        $ten = $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '10号楼',
            'code' => '10',
            'total_floors' => 6,
        ])->assertCreated()->json('data');
        $two = $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '2号楼',
            'code' => '2',
            'total_floors' => 6,
        ])->assertCreated()->json('data');
        $one = $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '1号楼',
            'code' => '1',
            'total_floors' => 6,
        ])->assertCreated()->json('data');
        $blank = $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '未编号',
            'total_floors' => 6,
        ])->assertCreated()->json('data');

        $this->withToken($this->token)->getJson('/api/admin/buildings')
            ->assertOk()
            ->assertJsonPath('data.list.0.id', $one['id'])
            ->assertJsonPath('data.list.1.id', $two['id'])
            ->assertJsonPath('data.list.2.id', $ten['id'])
            ->assertJsonPath('data.list.3.id', $blank['id']);

        $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $one['id'],
            'unit' => '2单元',
            'floor' => 1,
            'room_number' => '101',
            'area' => 80,
        ])->assertCreated();
        $larger = $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $one['id'],
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => '1001',
            'area' => 80,
        ])->assertCreated()->json('data');
        $smaller = $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $one['id'],
            'unit' => '1单元',
            'floor' => 2,
            'room_number' => '201',
            'area' => 80,
        ])->assertCreated()->json('data');

        $this->withToken($this->token)->getJson('/api/admin/houses?building_id='.$one['id'])
            ->assertOk()
            ->assertJsonPath('data.list.0.id', $smaller['id'])
            ->assertJsonPath('data.list.1.id', $larger['id'])
            ->assertJsonPath('data.list.2.room_number', '101');

        $twoHouse = $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $two['id'],
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => '101',
            'area' => 80,
        ])->assertCreated()->json('data');
        $tenHouse = $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $ten['id'],
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => '101',
            'area' => 80,
        ])->assertCreated()->json('data');
        $blankHouse = $this->withToken($this->token)->postJson('/api/admin/houses', [
            'building_id' => $blank['id'],
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => '101',
            'area' => 80,
        ])->assertCreated()->json('data');

        $this->withToken($this->token)->getJson('/api/admin/houses')
            ->assertOk()
            ->assertJsonPath('data.list.0.id', $smaller['id'])
            ->assertJsonPath('data.list.1.id', $larger['id'])
            ->assertJsonPath('data.list.2.room_number', '101')
            ->assertJsonPath('data.list.2.building_id', $one['id'])
            ->assertJsonPath('data.list.3.id', $twoHouse['id'])
            ->assertJsonPath('data.list.4.id', $tenHouse['id'])
            ->assertJsonPath('data.list.5.id', $blankHouse['id']);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function spreadsheet(array $rows, bool $xls): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($rows, null, 'A1');

        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $cell = $sheet->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1).($rowIndex + 1));

                if ($value === 42044) {
                    $cell->getStyle()->getNumberFormat()->setFormatCode('yyyy-mm-dd');
                }

                if (is_string($value) && preg_match('/^\d{12,}$/', $value)) {
                    $cell->setValueExplicit($value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'house');
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, $xls ? 'Xls' : 'Xlsx');
        $target = $path.($xls ? '.xls' : '.xlsx');
        $writer->save($target);

        return $target;
    }
}
