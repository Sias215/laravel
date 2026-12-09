<?php

namespace App\Support;

use App\Models\Bill;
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
     * @return array{subject_type: string, subject_label: string, name: string}
     */
    public static function summary(Bill $bill): array
    {
        $described = self::describe((string) $bill->subject_type, $bill->subject);

        return [
            'subject_type' => (string) $bill->subject_type,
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
