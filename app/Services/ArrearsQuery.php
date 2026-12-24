<?php

namespace App\Services;

use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Storefront;
use App\Models\Vehicle;
use App\Support\ChargeRule;
use App\Support\ChargeSubject;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ArrearsQuery
{
    public function __construct(
        private readonly PeriodCharge $charges,
        private readonly FeeCoverage $coverage,
    ) {}

    /**
     * @param  array{building_id: int|null, type: string|null, unpaid_only: bool}  $filters
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $rows = $this->rows($filters);
        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );
    }

    /**
     * @param  array{building_id: int|null, type: string|null, unpaid_only: bool}  $filters
     * @return Collection<int, array{subject_type: string, subject_label: string, owner_name: string, fee_name: string, amount: string, valid_until: ?string, overdue_days: ?int}>
     */
    public function rows(array $filters): Collection
    {
        $rows = collect();

        if ($filters['type'] !== 'utility') {
            $rows = $rows->concat($this->presentMany($this->base($filters)->get()));
        }

        if ($filters['type'] === null || $filters['type'] === 'utility') {
            $rows = $rows->concat($this->utilityRows($filters));
        }

        return $rows->values();
    }

    /**
     * @param  array{building_id: int|null, type: string|null, unpaid_only: bool}  $filters
     */
    private function base(array $filters): Builder
    {
        $types = $filters['type'] !== null
            ? [$filters['type']]
            : [FeeStandard::TYPE_HOUSE, FeeStandard::TYPE_VEHICLE, FeeStandard::TYPE_STOREFRONT];

        if ($filters['building_id'] !== null) {
            $types = [FeeStandard::TYPE_HOUSE];
        }

        $union = null;

        foreach ($types as $type) {
            $query = $this->typeQuery($type, $filters);
            $union = $union === null ? $query : $union->unionAll($query);
        }

        return DB::query()
            ->fromSub($union, 'due_subjects')
            ->orderBy('valid_until')
            ->orderBy('subject_type')
            ->orderBy('subject_id');
    }

    /**
     * @param  array{building_id: int|null, type: string|null, unpaid_only: bool}  $filters
     */
    private function typeQuery(string $type, array $filters): Builder
    {
        $column = ChargeSubject::validityAttribute($type);
        $table = match ($type) {
            FeeStandard::TYPE_VEHICLE => 'vehicles',
            FeeStandard::TYPE_STOREFRONT => 'storefronts',
            default => 'houses',
        };
        $query = DB::table($table)->selectRaw("'{$type}' as subject_type, id as subject_id, {$column} as valid_until");

        if ($type === FeeStandard::TYPE_HOUSE) {
            $query->where('status', 1);

            if ($filters['building_id'] !== null) {
                $query->where('building_id', $filters['building_id']);
            }
        }

        if ($filters['unpaid_only']) {
            $today = now('Asia/Shanghai')->toDateString();
            $query->where(function (Builder $inner) use ($column, $today): void {
                $inner->whereNull($column)->orWhere($column, '<', $today);
            });
        }

        return $query;
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return Collection<int, array{subject_type: string, subject_label: string, owner_name: string, fee_name: string, amount: string, valid_until: ?string, overdue_days: ?int}>
     */
    private function presentMany(Collection $rows): Collection
    {
        $today = now('Asia/Shanghai')->toDateString();
        $houses = House::query()->with('building')->whereIn('id', $this->ids($rows, FeeStandard::TYPE_HOUSE))->get()->keyBy('id');
        $vehicles = Vehicle::query()->whereIn('id', $this->ids($rows, FeeStandard::TYPE_VEHICLE))->get()->keyBy('id');
        $storefronts = Storefront::query()->whereIn('id', $this->ids($rows, FeeStandard::TYPE_STOREFRONT))->get()->keyBy('id');
        $standards = FeeStandard::query()->where('status', 1)->orderBy('id')->get()->groupBy('type');

        return $rows->map(function (object $row) use ($houses, $vehicles, $storefronts, $standards, $today): array {
            $type = (string) $row->subject_type;
            $subject = match ($type) {
                FeeStandard::TYPE_VEHICLE => $vehicles->get($row->subject_id),
                FeeStandard::TYPE_STOREFRONT => $storefronts->get($row->subject_id),
                default => $houses->get($row->subject_id),
            };
            $summary = ChargeSubject::summary($type, $subject instanceof Model ? $subject : null);
            $names = [];
            $amount = '0.00';

            foreach ($standards->get($type, collect()) as $standard) {
                if (! ChargeRule::periodic((string) $standard->charge_method) || ! $subject instanceof Model) {
                    continue;
                }

                $monthly = $this->charges->fullMonth($standard, $subject);

                if ($monthly === null) {
                    continue;
                }

                $names[] = $standard->name;
                $amount = Decimal::add($amount, $monthly, 2);
            }

            $validUntil = $subject instanceof Model ? ChargeSubject::readValidity($subject) : null;

            return [
                'subject_type' => $summary['subject_type'],
                'subject_label' => $summary['subject_label'],
                'owner_name' => $summary['name'],
                'fee_name' => implode('、', $names),
                'amount' => $amount,
                'valid_until' => $validUntil,
                'overdue_days' => ChargeSubject::overdueDays($validUntil, $today),
            ];
        })->values();
    }

    /**
     * 水电费按是否已缴该收费标准判断。仅未缴费时，已缴过的电费或水费不计入。
     *
     * @param  array{building_id: int|null, type: string|null, unpaid_only: bool}  $filters
     * @return Collection<int, array{subject_type: string, subject_label: string, owner_name: string, fee_name: string, amount: string, valid_until: ?string, overdue_days: ?int}>
     */
    private function utilityRows(array $filters): Collection
    {
        $standards = FeeStandard::query()
            ->where('status', 1)
            ->where('type', FeeStandard::TYPE_HOUSE)
            ->whereIn('charge_method', [FeeStandard::CHARGE_ELECTRIC, FeeStandard::CHARGE_WATER])
            ->orderBy('id')
            ->get();

        if ($standards->isEmpty()) {
            return collect();
        }

        $houses = House::query()->with('building')->where('status', 1)->orderBy('id');

        if ($filters['building_id'] !== null) {
            $houses->where('building_id', $filters['building_id']);
        }

        $paid = [];

        if ($filters['unpaid_only']) {
            foreach ($standards as $standard) {
                $paid[$standard->id] = $this->coverage->paidSubjectIds($standard, null, null);
            }
        }

        $today = now('Asia/Shanghai')->toDateString();

        return $houses->get()->map(function (House $house) use ($standards, $paid, $filters, $today): ?array {
            $names = [];
            $amount = '0.00';

            foreach ($standards as $standard) {
                if ($filters['unpaid_only'] && in_array((int) $house->id, $paid[$standard->id] ?? [], true)) {
                    continue;
                }

                $fee = $this->charges->fullMonth($standard, $house);

                if ($fee === null) {
                    continue;
                }

                $names[] = $standard->name;
                $amount = Decimal::add($amount, $fee, 2);
            }

            if ($names === []) {
                return null;
            }

            $summary = ChargeSubject::summary(FeeStandard::TYPE_HOUSE, $house);
            $validUntil = ChargeSubject::readValidity($house);

            return [
                'subject_type' => $summary['subject_type'],
                'subject_label' => $summary['subject_label'],
                'owner_name' => $summary['name'],
                'fee_name' => implode('、', $names),
                'amount' => $amount,
                'valid_until' => $validUntil,
                'overdue_days' => ChargeSubject::overdueDays($validUntil, $today),
            ];
        })->filter()->values();
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return list<int>
     */
    private function ids(Collection $rows, string $type): array
    {
        return $rows
            ->filter(fn (object $row): bool => $row->subject_type === $type)
            ->map(fn (object $row): int => (int) $row->subject_id)
            ->all();
    }

    private function area(mixed $subject): ?string
    {
        if (! $subject instanceof Model) {
            return null;
        }

        $area = $subject->getAttribute('area');

        return $area === null || $area === '' ? null : (string) $area;
    }
};
