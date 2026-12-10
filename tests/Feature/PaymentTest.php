<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Bill;
use App\Models\Building;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Payment;
use App\Services\JwtService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
            'amount' => 0,
            'payment_method' => 'wechat',
        ])->assertStatus(422)->assertJsonPath('message', '实收金额必须大于 0');

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$january->id, $otherBill->id],
            'amount' => 150,
            'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonPath('message', '请选择同一房屋的账单');

        $january->update(['area' => 80]);
        $february->update(['area' => 80]);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'bill_ids' => [$january->id, $february->id],
            'period_start' => '2026-01-01',
            'period_end' => '2026-02-28',
        ]))->assertOk()->assertJsonPath('data.amount', '320.00');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'bill_ids' => [$january->id, $february->id],
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-15',
        ]))->assertOk()->assertJsonPath('data.amount', '77.42');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'bill_ids' => [$january->id],
            'period_start' => '2026-01-01',
            'period_end' => '2026-03-31',
        ]))->assertOk()->assertJsonPath('data.amount', '480.00');

        $response = $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$january->id, $february->id],
            'amount' => 180.5,
            'payment_method' => 'wechat',
            'remark' => '前台收取',
            'period_start' => '2026-03-01',
            'period_end' => '2026-03-31',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', '缴费成功')
            ->assertJsonPath('data.amount', '180.50')
            ->assertJsonPath('data.payment_method', 'wechat')
            ->assertJsonPath('data.status', 1)
            ->assertJsonPath('data.admin_id', $this->admin->id)
            ->assertJsonCount(2, 'data.bills');

        $receiptNo = $response->json('data.receipt_no');
        $this->assertMatchesRegularExpression('/^SJ\d{14}$/', $receiptNo);
        $this->assertStringContainsString('/api/admin/payments/'.$response->json('data.id').'/receipt', $response->json('data.receipt_url'));

        $payment = Payment::query()->findOrFail($response->json('data.id'));
        Storage::disk('local')->assertExists($payment->receipt_path);
        $payment->load(['admin', 'bills.feeStandard']);
        $payment->loadMorph('subject', [House::class => ['building']]);
        $viewData = new \ReflectionMethod(\App\Services\ReceiptService::class, 'viewData');
        $receipt = $viewData->invoke(app(\App\Services\ReceiptService::class), $payment, $receiptNo, resource_path('fonts/NotoSansSC-Regular.ttf'), '2026-03-01', '2026-03-31');
        $this->assertSame('20260301-20260331', $receipt['lines'][0]['period']);
        $this->assertSame('160.00', $receipt['lines'][0]['payable']);
        $this->assertSame('80.00（㎡）', $receipt['lines'][0]['usage']);
        $this->assertSame('2.00元/㎡/月', $receipt['lines'][0]['unit_price']);
        $this->assertSame('80.00㎡', $receipt['metric']);
        $covered = $viewData->invoke(app(\App\Services\ReceiptService::class), $payment, $receiptNo, resource_path('fonts/NotoSansSC-Regular.ttf'), '2026-01-01', '2026-02-28');
        $this->assertSame('320.00', $covered['lines'][0]['payable']);
        $html = view('receipts.payment', $receipt)->render();
        $this->assertStringNotContainsString('减免金额', $html);
        $this->assertStringNotContainsString('支付方式', $html);
        $this->assertStringContainsString('160.00元', $html);
        $this->assertLessThan(mb_strpos($html, '实收合计'), mb_strpos($html, '应收合计'));

        $download = $this->withToken($this->token)->get('/api/admin/payments/'.$payment->id.'/receipt');
        $download->assertOk();
        $pdf = $download->streamedContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page(?![a-zA-Z])/', $pdf));
        $this->assertSame(1, preg_match('/\/MediaBox\s*\[([^\]]+)\]/', $pdf, $mediaBox));
        $box = preg_split('/\s+/', trim($mediaBox[1]));
        $this->assertEqualsWithDelta(241 * 72 / 25.4, (float) $box[2], 1);
        $this->assertEqualsWithDelta(93 * 72 / 25.4, (float) $box[3], 1);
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
            ->assertJsonPath('data.pagination.total', 2);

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

    public function test_custom_received_amount_summary_and_void(): void
    {
        $building = Building::query()->create([
            'name' => '2号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = $this->house($building->id, '201');
        $property = FeeStandard::query()->create([
            'name' => '住宅物业费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 2,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);
        $water = FeeStandard::query()->create([
            'name' => '水费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_FIXED,
            'fixed_amount' => 30,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        $propertyBill = $this->bill($house->id, $property->id, 12, '100.00');
        $another = $this->bill($house->id, $property->id, 11, '50.00');
        $waterBill = $this->bill($house->id, $water->id, 12, '30.00');

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$propertyBill->id],
            'amount' => 80,
            'payment_method' => 'cs_wechat',
        ])->assertCreated()
            ->assertJsonPath('data.amount', '80.00')
            ->assertJsonPath('data.payment_method', 'cs_wechat');

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$another->id],
            'amount' => 40,
            'payment_method' => 'corporate',
        ])->assertCreated()->assertJsonPath('data.payment_method', 'corporate');

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$waterBill->id],
            'amount' => 30,
            'payment_method' => 'card',
        ])->assertCreated();

        $propertyBill->refresh();
        $this->assertSame('80.00', $propertyBill->paid_amount);
        $this->assertSame(Bill::STATUS_PAID, $propertyBill->status);

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/summary?year=2026&month=12')
            ->assertOk()
            ->assertJsonPath('data.fee_standard_name', '住宅物业费')
            ->assertJsonPath('data.receivable_amount', '100.00')
            ->assertJsonPath('data.received_amount', '80.00')
            ->assertJsonPath('data.arrears_amount', '20.00');

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders?status=unpaid&year=2026&month=12&fee_standard_id='.$property->id)
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders?status=paid&year=2026&month=12&fee_standard_id='.$property->id)
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.fee_name', '住宅物业费');

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/summary?year=2026&month=12&fee_standard_id='.$water->id)
            ->assertOk()
            ->assertJsonPath('data.receivable_amount', '30.00')
            ->assertJsonPath('data.received_amount', '30.00')
            ->assertJsonPath('data.arrears_amount', '0.00');

        $this->withToken($this->token)
            ->deleteJson('/api/admin/payment-orders/'.$propertyBill->id)
            ->assertOk()
            ->assertJsonPath('message', '已改为未缴费');

        $propertyBill->refresh();
        $this->assertSame(Bill::STATUS_UNPAID, $propertyBill->status);
        $this->assertSame('0.00', $propertyBill->paid_amount);
        $this->assertNull($propertyBill->paid_at);
        $this->assertSame(Payment::STATUS_INVALID, Payment::query()->where('payment_method', 'cs_wechat')->value('status'));

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders?status=paid')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/summary?year=2026&month=12&fee_standard_id='.$property->id)
            ->assertOk()
            ->assertJsonPath('data.received_amount', '0.00')
            ->assertJsonPath('data.arrears_amount', '100.00');

        $this->withToken($this->token)
            ->deleteJson('/api/admin/payment-orders/'.$propertyBill->id)
            ->assertStatus(422)
            ->assertJsonPath('message', '只能删除已缴费订单');

        $voidedId = Payment::query()->where('payment_method', 'cs_wechat')->value('id');
        DB::table('bill_payment')->insert([
            'payment_id' => $voidedId,
            'bill_id' => $propertyBill->id,
            'amount' => 80,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Schema::table('bill_payment', function (Blueprint $table) {
            $table->unique('bill_id');
        });

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$propertyBill->id],
            'amount' => 100,
            'payment_method' => 'cash',
        ])->assertCreated();

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/summary?year=2026&month=12&fee_standard_id='.$property->id)
            ->assertOk()
            ->assertJsonPath('data.received_amount', '100.00')
            ->assertJsonPath('data.arrears_amount', '0.00');
    }

    public function test_area_charge_for_many_months_is_rounded_once(): void
    {
        $building = Building::query()->create([
            'name' => '4号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = $this->house($building->id, '401');
        $standard = FeeStandard::query()->create([
            'name' => '住宅物业费全年',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 0.9,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);
        $ids = [];

        for ($month = 1; $month <= 12; $month++) {
            $bill = $this->bill($house->id, $standard->id, $month, '110.04');
            $bill->update(['area' => '122.27']);
            $ids[] = $bill->id;
        }

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'bill_ids' => $ids,
            'period_start' => '2026-01-01',
            'period_end' => '2026-12-31',
        ]))->assertOk()->assertJsonPath('data.amount', '1320.52');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'bill_ids' => [$ids[0]],
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-15',
        ]))->assertOk()->assertJsonPath('data.amount', '53.25');
    }

    public function test_payment_orders_can_be_filtered_by_date_and_exported(): void
    {
        ini_set('memory_limit', '512M');

        $building = Building::query()->create([
            'name' => '3号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = $this->house($building->id, '301');
        $property = FeeStandard::query()->create([
            'name' => '住宅物业费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_FIXED,
            'fixed_amount' => 100,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);
        $water = FeeStandard::query()->create([
            'name' => '水费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_FIXED,
            'fixed_amount' => 30,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);
        $december = $this->bill($house->id, $property->id, 12, '100.00');
        $november = $this->bill($house->id, $property->id, 11, '100.00');
        $waterBill = $this->bill($house->id, $water->id, 12, '30.00');

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$december->id],
            'amount' => 100,
            'payment_method' => 'cash',
        ])->assertCreated();
        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'bill_ids' => [$november->id],
            'amount' => 100,
            'payment_method' => 'cash',
        ])->assertCreated();

        $december->update(['paid_at' => '2026-11-20 02:00:00']);
        $november->update(['paid_at' => '2026-12-10 02:00:00']);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-15',
            'fee_standard_id' => $property->id,
        ]))->assertOk()->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $november->id);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'fee_standard_id' => $property->id,
        ]))->assertOk()->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $december->id);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-11-15',
            'end_date' => '2026-12-10',
            'fee_standard_id' => $property->id,
            'per_page' => 1,
        ]))->assertOk()->assertJsonPath('data.pagination.total', 2)
            ->assertJsonCount(1, 'data.list');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders?'.http_build_query([
            'status' => 'unpaid',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'fee_standard_id' => $water->id,
        ]))->assertOk()->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $waterBill->id);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/export?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-01',
            'fee_standard_id' => $property->id,
        ]))->assertStatus(422)->assertJsonPath('message', '结束日期不能早于开始日期');

        $this->flushHeaders();
        $this->get('/api/admin/payment-orders/export?start_date=2026-12-01&end_date=2026-12-15')->assertUnauthorized();
        $this->withToken($this->token);

        $export = $this->withToken($this->token)->get('/api/admin/payment-orders/export?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-15',
            'fee_standard_id' => $property->id,
            'type' => 'house',
        ]));
        $export->assertOk();
        $this->assertStringContainsString(
            rawurlencode('12月1日至15日住宅物业费已缴费账单.xlsx'),
            (string) $export->headers->get('content-disposition')
        );

        $path = tempnam(sys_get_temp_dir(), 'orders');
        file_put_contents($path, $export->streamedContent());
        $sheet = IOFactory::load($path)->getActiveSheet();
        $this->assertSame('类型', $sheet->getCell('A1')->getValue());
        $this->assertSame('缴费时间', $sheet->getCell('H1')->getValue());
        $this->assertSame('房屋', $sheet->getCell('A2')->getValue());
        $this->assertSame('住宅物业费', $sheet->getCell('D2')->getValue());
        $this->assertSame('2026-11', $sheet->getCell('E2')->getValue());
        $this->assertSame('已缴费', $sheet->getCell('G2')->getValue());
        $this->assertNull($sheet->getCell('A3')->getValue());

        $all = $this->withToken($this->token)->get('/api/admin/payment-orders/export?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
            'fee_standard_id' => $property->id,
            'per_page' => 1,
        ]));
        $all->assertOk();
        $this->assertStringContainsString(
            rawurlencode('11月1日至12月31日住宅物业费已缴费账单.xlsx'),
            (string) $all->headers->get('content-disposition')
        );
        $allPath = tempnam(sys_get_temp_dir(), 'orders');
        file_put_contents($allPath, $all->streamedContent());
        $allSheet = IOFactory::load($allPath)->getActiveSheet();
        $this->assertSame('2026-12', $allSheet->getCell('E2')->getValue());
        $this->assertSame('2026-11', $allSheet->getCell('E3')->getValue());
        $this->assertNull($allSheet->getCell('A4')->getValue());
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
