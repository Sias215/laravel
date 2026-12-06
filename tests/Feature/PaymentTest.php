<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Bill;
use App\Models\Building;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Payment;
use App\Services\JwtService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.secret' => 'testing-secret', 'property.community_name' => '阳光小区']);
        Storage::fake('local');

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

        $this->admin = Admin::query()->create([
            'name' => '管理员',
            'username' => 'admin',
            'password' => '12345678!',
            'status' => 1,
        ]);

        $this->token = app(JwtService::class)->issue($this->admin);
    }

    public function test_pay_unpaid_bills_for_one_house(): void
    {
        $building = Building::query()->create([
            'name' => '1号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = $this->house($building->id, '101');
        $other = $this->house($building->id, '102');
        $standard = FeeStandard::query()->create([
            'name' => '物业费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 2,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        $january = $this->bill($house->id, $standard->id, 1, '100.00');
        $february = $this->bill($house->id, $standard->id, 2, '80.50');
        $this->bill($house->id, $standard->id, 3, '80.50', Bill::STATUS_PAID);
        $otherBill = $this->bill($other->id, $standard->id, 1, '50.00');

        $this->getJson('/api/admin/payment-orders/unpaid?type=house&subject_id='.$house->id)->assertUnauthorized();

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/unpaid?type=house&subject_id='.$house->id)
            ->assertOk()
            ->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.total_amount', '180.50')
            ->assertJsonPath('data.list.0.id', $january->id)
            ->assertJsonPath('data.list.1.id', $february->id);

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$january->id, $february->id],
            'amount' => 180,
            'payment_method' => 'wechat',
        ])->assertStatus(422)->assertJsonPath('message', '实收金额与应收合计不一致');

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$january->id, $otherBill->id],
            'amount' => 150,
            'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonPath('message', '请选择同一房屋的账单');

        $response = $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$january->id, $february->id],
            'amount' => 180.5,
            'payment_method' => 'wechat',
            'remark' => '前台收取',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', '缴费成功')
            ->assertJsonPath('data.amount', '180.50')
            ->assertJsonPath('data.payment_method', 'wechat')
            ->assertJsonPath('data.admin_id', $this->admin->id)
            ->assertJsonCount(2, 'data.bills');

        $receiptNo = $response->json('data.receipt_no');
        $this->assertMatchesRegularExpression('/^SJ\d{14}$/', $receiptNo);
        $this->assertStringContainsString('/api/admin/payments/'.$response->json('data.id').'/receipt', $response->json('data.receipt_url'));

        $payment = Payment::query()->findOrFail($response->json('data.id'));
        Storage::disk('local')->assertExists($payment->receipt_path);

        $download = $this->withToken($this->token)->get('/api/admin/payments/'.$payment->id.'/receipt');
        $download->assertOk();
        $this->assertStringStartsWith('%PDF', $download->streamedContent());
        $this->flushHeaders();
        $this->get('/api/admin/payments/'.$payment->id.'/receipt')->assertUnauthorized();

        $january->refresh();
        $february->refresh();
        $this->assertSame(Bill::STATUS_PAID, $january->status);
        $this->assertSame('100.00', $january->paid_amount);
        $this->assertNotNull($january->paid_at);
        $this->assertSame(Bill::STATUS_PAID, $february->status);
        $this->assertSame(1, Payment::query()->count());

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders?status=paid&type=house')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 3);

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/unpaid?type=house&subject_id='.$house->id)
            ->assertOk()
            ->assertJsonPath('data.count', 0)
            ->assertJsonPath('data.total_amount', '0.00');

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$january->id],
            'amount' => 100,
            'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonPath('message', '只能缴纳未缴费账单');
    }

    private function house(int $buildingId, string $roomNumber): House
    {
        return House::query()->create([
            'building_id' => $buildingId,
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => $roomNumber,
            'area' => 80,
            'house_type' => '两室一厅',
            'status' => 1,
        ]);
    }

    private function bill(int $houseId, int $standardId, int $month, string $amount, string $status = Bill::STATUS_UNPAID): Bill
    {
        return Bill::query()->create([
            'subject_type' => 'house',
            'subject_id' => $houseId,
            'fee_standard_id' => $standardId,
            'year' => 2026,
            'month' => $month,
            'amount' => $amount,
            'due_date' => sprintf('2026-%02d-28', $month),
            'status' => $status,
            'paid_amount' => $status === Bill::STATUS_PAID ? $amount : 0,
        ]);
    }
}
