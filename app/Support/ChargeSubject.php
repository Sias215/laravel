<?php

namespace App\Support;

use App\Models\House;
use App\Models\Storefront;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;

class ChargeSubject
{
    public const HOUSE = 'house';

    public const VEHICLE = 'vehicle';

    public const STOREFRONT = 'storefront';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::HOUSE => '房屋',
            self::VEHICLE => '车辆',
            self::STOREFRONT => '门面房',
        ];
    }

    public static function label(string $type): string
    {
        return self::labels()[$type] ?? $type;
    }

    /**
     * 收据抬头用的对象称呼。车辆在缴费单上写成车位。
     */
    public static function receiptKind(string $type): string
    {
        return match ($type) {
            self::STOREFRONT => '门面房',
            self::VEHICLE => '车位',
            default => '房屋',
        };
    }

    /**
     * @return array{code_label: string, code: string, metric_label: string, metric: string, name_label: string, name: string}
     */
    public static function describe(string $type, ?Model $subject): array
    {
        if ($subject instanceof House) {
            return [
                'code_label' => '房间代码',
                'code' => self::houseCode($subject),
                'metric_label' => '房间面积',
                'metric' => self::area($subject->area),
                'name_label' => '客户名称',
                'name' => (string) ($subject->owner_name ?: ''),
            ];
        }

        if ($subject instanceof Storefront) {
            return [
                'code_label' => '门牌号',
                'code' => (string) $subject->door_no,
                'metric_label' => '房屋面积',
                'metric' => self::area($subject->area),
                'name_label' => '店铺名称',
                'name' => (string) ($subject->shop_name ?: $subject->contact_name ?: ''),
            ];
        }

        if ($subject instanceof Vehicle) {
            return [
                'code_label' => '车位编号',
                'code' => (string) $subject->code,
                'metric_label' => '联系方式',
                'metric' => (string) ($subject->phone ?: ''),
                'name_label' => '姓名',
                'name' => (string) ($subject->owner_name ?: ''),
            ];
        }

        return [
            'code_label' => '编号',
            'code' => '',
            'metric_label' => '',
            'metric' => '',
            'name_label' => '名称',
            'name' => '',
        ];
    }

    /**
     * @return class-string<Model>|null
     */
    public static function modelClass(string $type): ?string
    {
        return match ($type) {
            self::HOUSE => House::class,
            self::VEHICLE => Vehicle::class,
            self::STOREFRONT => Storefront::class,
            default => null,
        };
    }

    /**
     * 房屋和车位用 valid_until，门面房沿用已有的 paid_until。
     */
    public static function validityAttribute(string $type): string
    {
        return $type === self::STOREFRONT ? 'paid_until' : 'valid_until';
    }

    public static function readValidity(?Model $subject): ?string
    {
        if ($subject === null) {
            return null;
        }

        $value = $subject->getAttribute(self::validityAttribute($subject->getMorphClass()));

        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return \Carbon\Carbon::parse((string) $value)->toDateString();
    }

    /**
     * 有效期早于今天的天数。没有有效期返回 null，当天或之后返回 0。
     */
    public static function overdueDays(?string $validUntil, string $today): ?int
    {
        if ($validUntil === null || $validUntil === '') {
            return null;
        }

        if ($validUntil >= $today) {
            return 0;
        }

        $from = \Carbon\Carbon::parse($validUntil)->startOfDay();
        $to = \Carbon\Carbon::parse($today)->startOfDay();

        return (int) abs($from->diffInDays($to));
    }

    /**
     * @return array{subject_type: string, subject_label: string, name: string}
     */
    public static function summary(string $type, ?Model $subject): array
    {
        $described = self::describe($type, $subject);

        return [
            'subject_type' => $type,
            'subject_label' => $described['code'],
            'name' => $described['name'],
        ];
    }

    private static function houseCode(House $house): string
    {
        if ($house->room_code) {
            return $house->room_code;
        }

        $building = $house->building?->code ?: $house->building?->name;
        $unit = preg_replace('/单元$/u', '', (string) $house->unit) ?: '';

        return implode('-', array_filter([
            $building,
            $unit,
            $house->room_number,
        ], fn ($part) => $part !== null && $part !== ''));
    }

    private static function money(string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    private static function area(mixed $area): string
    {
        if ($area === null || $area === '') {
            return '';
        }

        return self::money((string) $area).'㎡';
    }
}
