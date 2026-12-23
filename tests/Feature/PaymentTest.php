<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Building;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\OperationLog;
use App\Models\Payment;
use App\Services\JwtService;
use App\Services\ReceiptService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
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

    public function test_pay_extends_validity_and_prints_receipt(): void
    {
        $building = Building::query()->create([
            'name' => '1号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = $this->house($building->id, '101', '80');
        $other = $this->house($building->id, '102', '80');
        $standard = FeeStandard::query()->create([
            'name' => '物业费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 2,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        $this->getJson('/api/admin/payment-orders/unpaid?type=house&subject_id='.$house->id)->assertUnauthorized();

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/unpaid?type=house&subject_id='.$house->id)
            ->assertOk()
            ->assertJsonPath('data.valid_until', null)
            ->assertJsonPath('data.overdue', true)
            ->assertJsonPath('data.standards.0.id', $standard->id);

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'amount' => 0,
            'payment_method' => 'wechat',
            'period_start' => '2027-03-01',
            'period_end' => '2027-03-31',
        ])->assertStatus(422)->assertJsonPath('message', '实收金额必须大于 0');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'period_start' => '2026-01-01',
            'period_end' => '2026-02-28',
        ]))->assertOk()->assertJsonPath('data.amount', '320.00');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-15',
        ]))->assertOk()->assertJsonPath('data.amount', '77.42');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'period_start' => '2026-12-02',
            'period_end' => '2027-01-01',
        ]))->assertOk()->assertJsonPath('data.amount', '160.00');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'period_start' => '2026-01-15',
            'period_end' => '2026-02-14',
        ]))->assertOk()->assertJsonPath('data.amount', '160.00');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'period_start' => '2026-12-02',
            'period_end' => '2027-01-15',
        ]))->assertOk()->assertJsonPath('data.amount', '232.26');

        $response = $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'amount' => 180.5,
            'payment_method' => 'wechat',
            'remark' => '前台收取',
            'period_start' => '2027-03-01',
            'period_end' => '2027-03-31',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', '缴费成功')
            ->assertJsonPath('data.amount', '180.50')
            ->assertJsonPath('data.payment_method', 'wechat')
            ->assertJsonPath('data.status', 1)
            ->assertJsonPath('data.admin_id', $this->admin->id)
            ->assertJsonPath('data.previous_valid_until', null)
            ->assertJsonPath('data.valid_until', '2027-03-31');

        $this->assertSame('2027-03-31', $house->refresh()->valid_until->toDateString());

        $receiptNo = $response->json('data.receipt_no');
        $this->assertMatchesRegularExpression('/^SJ\d{14}$/', $receiptNo);
        $this->assertStringContainsString('/api/admin/payments/'.$response->json('data.id').'/receipt', $response->json('data.receipt_url'));

        $payment = Payment::query()->findOrFail($response->json('data.id'));
        Storage::disk('local')->assertExists($payment->receipt_path);
        $payment->load(['admin', 'feeStandard']);
        $payment->loadMorph('subject', [House::class => ['building']]);
        $viewData = new \ReflectionMethod(ReceiptService::class, 'viewData');
        $receipt = $viewData->invoke(app(ReceiptService::class), $payment, $receiptNo, resource_path('fonts/NotoSansSC-Regular.ttf'));
        $this->assertSame('20270301-20270331', $receipt['lines'][0]['period']);
        $this->assertSame('160.00', $receipt['lines'][0]['payable']);
        $this->assertSame('80.00（㎡）', $receipt['lines'][0]['usage']);
        $this->assertSame('2.00元/㎡/月', $receipt['lines'][0]['unit_price']);
        $this->assertSame('80.00㎡', $receipt['metric']);
        $payment->period_start = Carbon::parse('2027-01-01');
        $payment->valid_until = Carbon::parse('2027-02-28');
        $covered = $viewData->invoke(app(ReceiptService::class), $payment, $receiptNo, resource_path('fonts/NotoSansSC-Regular.ttf'));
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

        $this->assertSame(1, Payment::query()->count());
        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders?status=paid&type=house&fee_standard_id='.$standard->id)
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/unpaid?type=house&subject_id='.$house->id)
            ->assertOk()
            ->assertJsonPath('data.overdue', false)
            ->assertJsonPath('data.valid_until', '2027-03-31');

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders?status=unpaid&fee_standard_id='.$standard->id)
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.subject_id', $other->id);

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'amount' => 100,
            'payment_method' => 'cash',
            'period_start' => '2027-03-01',
            'period_end' => '2027-03-31',
        ])->assertStatus(422)->assertJsonPath('message', '缴费后有效期必须晚于当前有效期');
    }

    public function test_summary_follows_validity_and_void_restores_previous_date(): void
    {
        $building = Building::query()->create([
            'name' => '2号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $today = now('Asia/Shanghai')->toDateString();
        $yesterday = now('Asia/Shanghai')->subDay()->toDateString();
        $covered = $this->house($building->id, '201', '50');
        $overdue = $this->house($building->id, '202', '50');
        $overdue->update(['valid_until' => $yesterday]);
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

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $covered->id,
            'fee_standard_id' => $property->id,
            'amount' => 80,
            'payment_method' => 'cs_wechat',
            'period_start' => $today,
            'period_end' => $today,
        ])->assertCreated()
            ->assertJsonPath('data.amount', '80.00')
            ->assertJsonPath('data.previous_valid_until', null)
            ->assertJsonPath('data.valid_until', $today);

        $later = now('Asia/Shanghai')->addMonth()->endOfMonth()->toDateString();
        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $covered->id,
            'fee_standard_id' => $property->id,
            'amount' => 40,
            'payment_method' => 'corporate',
            'period_start' => $today,
            'period_end' => $later,
        ])->assertCreated()->assertJsonPath('data.previous_valid_until', $today);

        $this->assertSame($later, $covered->refresh()->valid_until->toDateString());

        $month = now('Asia/Shanghai');
        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/summary?year='.$month->year.'&month='.$month->month)
            ->assertOk()
            ->assertJsonPath('data.fee_standard_name', '住宅物业费')
            ->assertJsonPath('data.cutoff_date', $today)
            ->assertJsonPath('data.receivable_amount', '200.00')
            ->assertJsonPath('data.received_amount', '100.00')
            ->assertJsonPath('data.arrears_amount', '100.00');

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/summary?year='.$month->year.'&month='.$month->month.'&fee_standard_id='.$water->id)
            ->assertOk()
            ->assertJsonPath('data.receivable_amount', '60.00')
            ->assertJsonPath('data.received_amount', '30.00')
            ->assertJsonPath('data.arrears_amount', '30.00');

        $first = Payment::query()->where('payment_method', 'cs_wechat')->firstOrFail();
        $second = Payment::query()->where('payment_method', 'corporate')->firstOrFail();

        $this->withToken($this->token)
            ->deleteJson('/api/admin/payment-orders/'.$first->id)
            ->assertStatus(422)
            ->assertJsonPath('message', '只能删除该对象最近一条缴费');

        $covered->update(['valid_until' => $yesterday]);
        $this->withToken($this->token)
            ->deleteJson('/api/admin/payment-orders/'.$second->id)
            ->assertStatus(422)
            ->assertJsonPath('message', '有效期已变动，不能回退');
        $this->assertSame($yesterday, $covered->refresh()->valid_until->toDateString());

        $covered->update(['valid_until' => $later]);
        $this->withToken($this->token)
            ->deleteJson('/api/admin/payment-orders/'.$second->id)
            ->assertOk()
            ->assertJsonPath('message', '已恢复原有效期');

        $this->assertSame($today, $covered->refresh()->valid_until->toDateString());
        $this->assertSame(Payment::STATUS_INVALID, $second->refresh()->status);

        $this->withToken($this->token)
            ->deleteJson('/api/admin/payment-orders/'.$first->id)
            ->assertOk();
        $this->assertNull($covered->refresh()->valid_until);
        $this->assertSame(Payment::STATUS_INVALID, $first->refresh()->status);

        $this->withToken($this->token)
            ->getJson('/api/admin/payment-orders/summary?year='.$month->year.'&month='.$month->month.'&fee_standard_id='.$property->id)
            ->assertOk()
            ->assertJsonPath('data.received_amount', '0.00')
            ->assertJsonPath('data.arrears_amount', '200.00');

        $this->withToken($this->token)
            ->deleteJson('/api/admin/payment-orders/'.$first->id)
            ->assertStatus(422)
            ->assertJsonPath('message', '只能删除有效的缴费记录');
    }

    public function test_area_charge_for_many_months_is_rounded_once(): void
    {
        $building = Building::query()->create([
            'name' => '4号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = $this->house($building->id, '401', '122.27');
        $standard = FeeStandard::query()->create([
            'name' => '住宅物业费全年',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 0.9,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'period_start' => '2026-01-01',
            'period_end' => '2026-12-31',
        ]))->assertOk()->assertJsonPath('data.amount', '1320.52');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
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
        $house = $this->house($building->id, '301', '80');
        $older = $this->house($building->id, '302', '80');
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

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $property->id,
            'amount' => 100,
            'payment_method' => 'cash',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
        ])->assertCreated();
        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $property->id,
            'amount' => 100,
            'payment_method' => 'cash',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ])->assertCreated();

        $first = Payment::query()->orderBy('id')->firstOrFail();
        $second = Payment::query()->orderByDesc('id')->firstOrFail();
        $first->update(['paid_at' => '2026-11-20 02:00:00']);
        $second->update(['paid_at' => '2026-12-10 02:00:00']);

        $expired = now('Asia/Shanghai')->subDay();
        $house->update(['valid_until' => $expired->toDateString()]);
        $older->update(['valid_until' => $expired->copy()->startOfMonth()->subDay()->toDateString()]);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-15',
            'fee_standard_id' => $property->id,
        ]))->assertOk()->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $second->id);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'fee_standard_id' => $property->id,
        ]))->assertOk()->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.id', $first->id);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders?'.http_build_query([
            'status' => 'unpaid',
            'start_date' => $expired->copy()->startOfMonth()->toDateString(),
            'end_date' => $expired->copy()->endOfMonth()->toDateString(),
            'fee_standard_id' => $water->id,
        ]))->assertOk()->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.list.0.subject_id', $house->id);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/export?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-01',
            'fee_standard_id' => $property->id,
        ]))->assertStatus(422)->assertJsonPath('message', '结束日期不能早于开始日期');

        $this->flushHeaders();
        $this->get('/api/admin/payment-orders/export?start_date=2026-12-01&end_date=2026-12-15')->assertUnauthorized();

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
        $this->assertSame('有效期', $sheet->getCell('E1')->getValue());
        $this->assertSame('缴费时间', $sheet->getCell('H1')->getValue());
        $this->assertSame('房屋', $sheet->getCell('A2')->getValue());
        $this->assertSame('住宅物业费', $sheet->getCell('D2')->getValue());
        $this->assertSame('2026-11-30 → 2026-12-31', $sheet->getCell('E2')->getValue());
        $this->assertSame('已缴费', $sheet->getCell('G2')->getValue());
        $this->assertNull($sheet->getCell('A3')->getValue());

        $all = $this->withToken($this->token)->get('/api/admin/payment-orders/export?'.http_build_query([
            'status' => 'paid',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
            'fee_standard_id' => $property->id,
        ]));
        $all->assertOk();
        $this->assertStringContainsString(
            rawurlencode('11月1日至12月31日住宅物业费已缴费账单.xlsx'),
            (string) $all->headers->get('content-disposition')
        );
        $allPath = tempnam(sys_get_temp_dir(), 'orders');
        file_put_contents($allPath, $all->streamedContent());
        $allSheet = IOFactory::load($allPath)->getActiveSheet();
        $this->assertSame('2026-11-30 → 2026-12-31', $allSheet->getCell('E2')->getValue());
        $this->assertSame('— → 2026-11-30', $allSheet->getCell('E3')->getValue());
        $this->assertNull($allSheet->getCell('A4')->getValue());
    }

    public function test_payable_amount_can_be_overridden_on_the_receipt(): void
    {
        $building = Building::query()->create([
            'name' => '1号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = $this->house($building->id, '201', '80');
        $standard = FeeStandard::query()->create([
            'name' => '物业费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 2,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'amount' => 80,
            'payable_amount' => 0,
            'payment_method' => 'cash',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ])->assertStatus(422)->assertJsonPath('message', '应收金额必须大于 0');

        $created = $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'amount' => 80,
            'payable_amount' => 99.5,
            'payment_method' => 'cash',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ])->assertCreated()
            ->assertJsonPath('data.amount', '80.00')
            ->assertJsonPath('data.payable_amount', '99.50');

        $payment = Payment::query()->findOrFail($created->json('data.id'));
        $payment->load(['admin', 'feeStandard']);
        $payment->loadMorph('subject', [House::class => ['building']]);
        $viewData = new \ReflectionMethod(ReceiptService::class, 'viewData');
        $receipt = $viewData->invoke(app(ReceiptService::class), $payment, $created->json('data.receipt_no'), resource_path('fonts/NotoSansSC-Regular.ttf'));
        $this->assertSame('99.50', $receipt['lines'][0]['payable']);
        $this->assertSame('99.50', $receipt['payable']);
        $this->assertSame('80.00', $receipt['received']);
    }

    public function test_reprint_writes_a_log_and_leaves_the_payment_unchanged(): void
    {
        $building = Building::query()->create([
            'name' => '1号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = $this->house($building->id, '101', '80');
        $standard = FeeStandard::query()->create([
            'name' => '物业费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_AREA,
            'unit_price' => 2,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        $created = $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'amount' => 160,
            'payment_method' => 'cash',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ])->assertCreated();

        $payment = Payment::query()->findOrFail($created->json('data.id'));
        $before = [
            'receipt_no' => $payment->receipt_no,
            'receipt_path' => $payment->receipt_path,
            'amount' => (string) $payment->amount,
            'valid_until' => $payment->valid_until->toDateString(),
            'status' => $payment->status,
            'updated_at' => $payment->updated_at->toJSON(),
        ];

        $this->flushHeaders();
        $this->postJson('/api/admin/payment-orders/'.$payment->id.'/print')->assertUnauthorized();
        $this->assertSame(0, OperationLog::query()->where('action', 'print')->count());

        $printed = $this->withToken($this->token)->postJson('/api/admin/payment-orders/'.$payment->id.'/print');
        $printed->assertOk()
            ->assertJsonPath('data.receipt_no', $payment->receipt_no)
            ->assertJsonPath('data.receipt_url', $created->json('data.receipt_url'));
        $this->assertStringContainsString('打印收据 '.$payment->receipt_no, (string) $printed->json('message'));

        $payment->refresh();
        $this->assertSame($before['receipt_no'], $payment->receipt_no);
        $this->assertSame($before['receipt_path'], $payment->receipt_path);
        $this->assertSame($before['amount'], (string) $payment->amount);
        $this->assertSame($before['valid_until'], $payment->valid_until->toDateString());
        $this->assertSame($before['status'], $payment->status);
        $this->assertSame($before['updated_at'], $payment->updated_at->toJSON());
        $this->assertDatabaseHas('operation_logs', [
            'module' => 'payments',
            'action' => 'print',
            'method' => 'POST',
            'path' => '/api/admin/payment-orders/'.$payment->id.'/print',
        ]);

        Storage::disk('local')->delete($payment->receipt_path);
        $this->withToken($this->token)->postJson('/api/admin/payment-orders/'.$payment->id.'/print')
            ->assertNotFound()
            ->assertJsonPath('message', '收据文件不存在');
        $this->assertSame(1, OperationLog::query()->where('action', 'print')->count());

        Storage::disk('local')->put($payment->receipt_path, 'pdf');
        $payment->update(['status' => Payment::STATUS_INVALID]);
        $this->withToken($this->token)->postJson('/api/admin/payment-orders/'.$payment->id.'/print')
            ->assertStatus(422)
            ->assertJsonPath('message', '只能打印有效的缴费记录');
        $this->assertSame(1, OperationLog::query()->where('action', 'print')->count());
    }

    public function test_meter_fee_uses_reading_difference(): void
    {
        $building = Building::query()->create([
            'name' => '5号楼',
            'total_floors' => 6,
            'status' => 1,
        ]);
        $house = $this->house($building->id, '501', '80');
        $house->update([
            'electric_meter' => 10,
            'latest_electric_meter' => 30,
            'water_meter' => 4,
            'latest_water_meter' => 9.5,
            'valid_until' => '2026-12-31',
        ]);
        $electric = FeeStandard::query()->create([
            'name' => '住宅电费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_ELECTRIC,
            'unit_price' => 0.5,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);
        $water = FeeStandard::query()->create([
            'name' => '住宅水费',
            'type' => FeeStandard::TYPE_HOUSE,
            'charge_method' => FeeStandard::CHARGE_WATER,
            'unit_price' => 3,
            'cycle' => FeeStandard::CYCLE_MONTH,
            'status' => 1,
        ]);

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $electric->id,
            'period_start' => '2026-01-01',
            'period_end' => '2026-03-31',
        ]))->assertOk()->assertJsonPath('data.amount', '10.00');

        $this->withToken($this->token)->getJson('/api/admin/payment-orders/quote?'.http_build_query([
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $water->id,
            'period_start' => '2026-12-02',
            'period_end' => '2027-01-01',
        ]))->assertOk()->assertJsonPath('data.amount', '16.50');

        $created = $this->withToken($this->token)->postJson('/api/admin/payments', [
            'type' => 'house',
            'subject_id' => $house->id,
            'fee_standard_id' => $electric->id,
            'amount' => 10,
            'payment_method' => 'cash',
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-31',
        ])->assertCreated();

        $payment = Payment::query()->findOrFail($created->json('data.id'));
        $payment->load(['admin', 'feeStandard']);
        $payment->loadMorph('subject', [House::class => ['building']]);
        $viewData = new \ReflectionMethod(ReceiptService::class, 'viewData');
        $receipt = $viewData->invoke(app(ReceiptService::class), $payment, $created->json('data.receipt_no'), resource_path('fonts/NotoSansSC-Regular.ttf'));
        $this->assertSame('起止数', $receipt['usageHeading']);
        $this->assertSame('10.00-30.00', $receipt['lines'][0]['readings']);
        $this->assertSame('20.00（度）', $receipt['lines'][0]['usage']);
        $html = view('receipts.payment', $receipt)->render();
        $this->assertStringContainsString('起止数', $html);
        $this->assertStringContainsString('10.00-30.00', $html);

        $this->assertSame('2026-12-31', $house->refresh()->valid_until->toDateString());
    }

    private function house(int $buildingId, string $roomNumber, string $area): House
    {
        return House::query()->create([
            'building_id' => $buildingId,
            'unit' => '1单元',
            'floor' => 1,
            'room_number' => $roomNumber,
            'area' => $area,
            'house_type' => '两室一厅',
            'status' => 1,
        ]);
    }
};
