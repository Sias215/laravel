<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\OperationLog;
use App\Services\JwtService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RbacTest extends TestCase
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

    public function test_super_admin_assigns_roles_and_mutations_are_logged(): void
    {
        $this->withToken($this->token)->getJson('/api/admin/me')
            ->assertOk()
            ->assertJsonPath('data.is_super', true)
            ->assertJsonPath('data.username', 'admin');

        $this->withToken($this->token)->postJson('/api/admin/accounts', [
            'name' => '收费员',
            'username' => 'cashier',
            'password' => 'cashier-pass',
            'role_id' => 1,
        ])->assertStatus(422);

        $role = $this->withToken($this->token)->postJson('/api/admin/roles', [
            'name' => '收费员',
            'remark' => '只能查看楼栋和记录',
            'permissions' => ['buildings.view', 'logs.view'],
        ])->assertCreated()
            ->assertJsonPath('data.permissions', ['buildings.view', 'logs.view'])
            ->json('data');

        $this->withToken($this->token)->postJson('/api/admin/roles', [
            'name' => '收费员',
            'permissions' => [],
        ])->assertStatus(422);

        $this->withToken($this->token)->postJson('/api/admin/roles', [
            'name' => '越权',
            'permissions' => ['accounts.create'],
        ])->assertStatus(422);

        $account = $this->withToken($this->token)->postJson('/api/admin/accounts', [
            'name' => '收费员',
            'username' => 'cashier',
            'password' => 'cashier-pass',
            'role_id' => $role['id'],
        ])->assertCreated()
            ->assertJsonPath('data.username', 'cashier')
            ->assertJsonMissingPath('data.password')
            ->json('data');

        $this->assertTrue(Hash::check('cashier-pass', Admin::query()->find($account['id'])->password));

        $clerk = Admin::query()->findOrFail($account['id']);
        $clerkToken = app(JwtService::class)->issue($clerk);

        $this->withToken($clerkToken)->postJson('/api/admin/roles', [
            'name' => '另一个角色',
            'permissions' => [],
        ])->assertForbidden()->assertJsonPath('message', '仅超级管理员可操作');

        $this->withToken($clerkToken)->getJson('/api/admin/accounts')->assertForbidden();

        $this->withToken($clerkToken)->postJson('/api/admin/buildings', [
            'name' => '越权楼',
            'total_floors' => 3,
        ])->assertForbidden()->assertJsonPath('message', '没有操作权限');

        $before = OperationLog::query()->count();
        $this->withToken($clerkToken)->getJson('/api/admin/buildings')->assertOk();
        $this->assertSame($before, OperationLog::query()->count());

        $created = $this->withToken($this->token)->postJson('/api/admin/buildings', [
            'name' => '3号楼',
            'total_floors' => 6,
        ])->assertCreated()->json('data');

        $this->assertDatabaseHas('operation_logs', [
            'username' => 'admin',
            'module' => 'buildings',
            'action' => 'create',
        ]);

        $this->withToken($clerkToken)->deleteJson('/api/admin/buildings/'.$created['id'])->assertForbidden();
        $this->withToken($this->token)->deleteJson('/api/admin/buildings/'.$created['id'])->assertOk();
        $this->assertDatabaseHas('operation_logs', [
            'username' => 'admin',
            'module' => 'buildings',
            'action' => 'delete',
        ]);

        $this->withToken($this->token)->patchJson('/api/admin/accounts/'.$account['id'].'/password', [
            'password' => 'replaced-secret',
        ])->assertOk();

        $passwordLog = OperationLog::query()->where('module', 'accounts')->where('action', 'update')->latest('id')->first();
        $this->assertNotNull($passwordLog);
        $this->assertStringNotContainsString('replaced-secret', (string) $passwordLog->summary);
        $this->assertStringNotContainsString('cashier-pass', (string) $passwordLog->summary);
        $this->assertTrue(Hash::check('replaced-secret', $clerk->refresh()->password));

        $this->withToken($clerkToken)->getJson('/api/admin/operation-logs?module=buildings&action=create')
            ->assertOk()
            ->assertJsonPath('data.list.0.module', 'buildings');

        $this->withToken($this->token)->putJson('/api/admin/accounts/1', [
            'name' => '改掉超管',
            'role_id' => $role['id'],
            'status' => 0,
        ])->assertStatus(422);

        $this->withToken($this->token)->deleteJson('/api/admin/roles/'.$role['id'])
            ->assertStatus(422)
            ->assertJsonPath('message', '该角色下还有账户，不能删除');

        $this->withToken($this->token)->putJson('/api/admin/roles/'.$role['id'], [
            'name' => '收费员',
            'permissions' => [],
            'status' => 0,
        ])->assertOk();

        $this->withToken($clerkToken)->getJson('/api/admin/buildings')->assertForbidden();

        $this->withToken($this->token)->deleteJson('/api/admin/accounts/'.$account['id'])->assertOk();
        $this->withToken($this->token)->deleteJson('/api/admin/roles/'.$role['id'])->assertOk();
        $this->assertDatabaseHas('operation_logs', [
            'module' => 'accounts',
            'action' => 'delete',
        ]);
    }
}
