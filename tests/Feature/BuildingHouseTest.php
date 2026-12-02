<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\JwtService;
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

        $this->withToken($this->token)->putJson('/api/admin/houses/'.$occupied['id'], [
            'building_id' => $first['id'],
            'unit' => '1单元',
            'floor' => 9,
            'room_number' => '901',
            'area' => 91.25,
            'owner_name' => '张三',
            'owner_phone' => '13800000001',
            'house_type' => '三室一厅',
            'status' => 1,
        ])->assertOk()->assertJsonPath('data.room_number', '901');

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
}
