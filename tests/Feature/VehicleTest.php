<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Vehicle;
use App\Services\JwtService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VehicleTest extends TestCase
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

    public function test_vehicle_crud_and_import(): void
    {
        $this->getJson('/api/admin/vehicles')->assertUnauthorized();

        $created = $this->withToken($this->token)->postJson('/api/admin/vehicles', [
            'code' => 'A-001',
            'owner_name' => '1-2-1701郭同庆',
            'valid_until' => '2027-02-02',
            'phone' => '18678280128',
            'remark' => '租经办',
        ])->assertCreated()
            ->assertJsonPath('data.code', 'A-001')
            ->assertJsonPath('data.valid_until', '2027-02-02')
            ->json('data');

        $this->withToken($this->token)->postJson('/api/admin/vehicles', [
            'code' => 'A-001',
            'owner_name' => '重复',
        ])->assertStatus(422);

        $this->withToken($this->token)->postJson('/api/admin/vehicles', [
            'code' => 'A-010',
        ])->assertCreated()->assertJsonPath('data.owner_name', null);

        $this->withToken($this->token)->getJson('/api/admin/vehicles?code=A-001&owner_name=郭&phone=1867')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $created['id']);

        $this->withToken($this->token)->putJson('/api/admin/vehicles/'.$created['id'], [
            'code' => 'A-001',
            'owner_name' => '1-2-1701王五',
            'valid_until' => '2028-01-01',
            'phone' => '13900000000',
            'remark' => '',
        ])->assertOk()
            ->assertJsonPath('data.owner_name', '1-2-1701王五')
            ->assertJsonPath('data.remark', null);

        $html = tempnam(sys_get_temp_dir(), 'vehicle').'.xls';
        file_put_contents($html, <<<'HTML'
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<table>
<tr><td>编号</td><td>姓名</td><td>有效期</td><td>联系方式</td><td>备注</td></tr>
<tr><td>A-001</td><td>1-2-1701张三</td><td>2027/2/2</td><td>18678280128</td><td>更新</td></tr>
<tr><td>A-002</td><td></td><td></td><td></td><td></td></tr>
<tr><td></td><td>缺编号</td><td>2027/2/2</td><td></td><td></td></tr>
</table>
</html>
HTML);

        $this->withToken($this->token)->post('/api/admin/vehicles/import', [
            'file' => new UploadedFile($html, '车辆信息.xls', 'application/vnd.ms-excel', null, true),
        ])->assertOk()
            ->assertJsonPath('data.created', 1)
            ->assertJsonPath('data.updated', 1)
            ->assertJsonPath('data.failed', 1)
            ->assertJsonPath('data.errors.0.message', '请填写编号');

        $updated = Vehicle::query()->where('code', 'A-001')->first();
        $this->assertNotNull($updated);
        $this->assertSame('1-2-1701张三', $updated->owner_name);
        $this->assertSame('2027-02-02', $updated->valid_until->toDateString());
        $this->assertSame('更新', $updated->remark);
        $this->assertNotNull(Vehicle::query()->where('code', 'A-002')->whereNull('owner_name')->first());

        $this->withToken($this->token)->get('/api/admin/vehicles/import-template')->assertOk();

        $this->withToken($this->token)->post('/api/admin/vehicles/import', [
            'file' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain'),
        ])->assertStatus(422);

        $this->withToken($this->token)->deleteJson('/api/admin/vehicles/'.$created['id'])->assertOk();
        $this->assertNull(Vehicle::query()->find($created['id']));
    }
}
