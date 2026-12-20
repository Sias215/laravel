<?php

namespace App\Support;

use App\Exceptions\PaymentException;
use App\Models\FeeStandard;
use Illuminate\Database\Eloquent\Model;

/**
 * 计费规则目录。新增一种算法时在这里补一条，缴费计算按规则取数量和单价。
 */
class ChargeRule
{
    public const AREA = 'area';

    public const FIXED = 'fixed';

    public const ELECTRIC = 'electric';

    public const WATER = 'water';

    /**
     * @return array<string, array{label: string, types: list<string>, periodic: bool, price: string, unit: string, previous: ?string, current: ?string, missing: string}>
     */
    public static function all(): array
    {
        return [
            self::AREA => [
                'label' => '按面积',
                'types' => [FeeStandard::TYPE_HOUSE, FeeStandard::TYPE_STOREFRONT],
                'periodic' => true,
                'price' => 'unit',
                'unit' => '㎡',
                'previous' => null,
                'current' => 'area',
                'missing' => '缺少计费面积或单价',
            ],
            self::FIXED => [
                'label' => '固定金额',
                'types' => [FeeStandard::TYPE_VEHICLE],
                'periodic' => true,
                'price' => 'fixed',
                'unit' => '',
                'previous' => null,
                'current' => null,
                'missing' => '收费标准缺少固定金额',
            ],
            self::ELECTRIC => [
                'label' => '按电表差额',
                'types' => [FeeStandard::TYPE_HOUSE],
                'periodic' => false,
                'price' => 'unit',
                'unit' => '度',
                'previous' => 'electric_meter',
                'current' => 'latest_electric_meter',
                'missing' => '缺少电表底数、今年最近电表数或单价',
            ],
            self::WATER => [
                'label' => '按水表差额',
                'types' => [FeeStandard::TYPE_HOUSE],
                'periodic' => false,
                'price' => 'unit',
                'unit' => '吨',
                'previous' => 'water_meter',
                'current' => 'latest_water_meter',
                'missing' => '缺少水表底数、今年最近水表数或单价',
            ],
        ];
    }

    /**
     * @return array{label: string, types: list<string>, periodic: bool, price: string, unit: string, previous: ?string, current: ?string, missing: string}|null
     */
    public static function get(string $method): ?array
    {
        return self::all()[$method] ?? null;
    }

    /**
     * @return list<string>
     */
    public static function methods(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return list<string>
     */
    public static function methodsFor(string $type): array
    {
        $methods = [];

        foreach (self::all() as $method => $rule) {
            if (in_array($type, $rule['types'], true)) {
                $methods[] = $method;
            }
        }

        return $methods;
    }

    public static function defaultFor(string $type): string
    {
        return self::methodsFor($type)[0] ?? self::AREA;
    }

    public static function allows(string $type, string $method): bool
    {
        return in_array($method, self::methodsFor($type), true);
    }

    public static function periodic(string $method): bool
    {
        return (bool) (self::get($method)['periodic'] ?? false);
    }

    public static function usesFixedAmount(string $method): bool
    {
        return (self::get($method)['price'] ?? '') === 'fixed';
    }

    public static function label(string $method): string
    {
        return self::get($method)['label'] ?? $method;
    }

    public static function unit(string $method): string
    {
        return self::get($method)['unit'] ?? '';
    }

    public static function missingMessage(FeeStandard $standard): string
    {
        return self::get((string) $standard->charge_method)['missing'] ?? '收费标准无法计算';
    }

    /**
     * 未乘周期的基础金额。算不出来时返回 null。
     */
    public static function baseAmount(FeeStandard $standard, Model $subject): ?string
    {
        $rule = self::get((string) $standard->charge_method);

        if ($rule === null) {
            return null;
        }

        if ($rule['price'] === 'fixed') {
            if ($standard->fixed_amount === null) {
                return null;
            }

            return Decimal::add((string) $standard->fixed_amount, '0', 8);
        }

        if ($standard->unit_price === null) {
            return null;
        }

        $quantity = self::quantity($standard, $subject);

        if ($quantity === null) {
            return null;
        }

        return Decimal::mul($quantity, (string) $standard->unit_price, 8);
    }

    public static function quantity(FeeStandard $standard, Model $subject): ?string
    {
        $rule = self::get((string) $standard->charge_method);

        if ($rule === null || $rule['current'] === null) {
            return $rule !== null && $rule['price'] === 'fixed' ? '1' : null;
        }

        $current = self::number($subject->getAttribute($rule['current']));

        if ($current === null) {
            return null;
        }

        if ($rule['previous'] === null) {
            return $current;
        }

        $previous = self::number($subject->getAttribute($rule['previous']));

        if ($previous === null) {
            return null;
        }

        if ((float) $current < (float) $previous) {
            return null;
        }

        return Decimal::sub($current, $previous, 2);
    }

    public static function requireBaseAmount(FeeStandard $standard, Model $subject): string
    {
        $amount = self::baseAmount($standard, $subject);

        if ($amount === null) {
            $rule = self::get((string) $standard->charge_method);
            $quantity = self::quantity($standard, $subject);

            if ($rule !== null && $rule['previous'] !== null && $quantity === null) {
                $current = self::number($subject->getAttribute((string) $rule['current']));
                $previous = self::number($subject->getAttribute((string) $rule['previous']));

                if ($current !== null && $previous !== null && (float) $current < (float) $previous) {
                    throw new PaymentException('最近抄表数不能小于底数');
                }
            }

            throw new PaymentException(self::missingMessage($standard));
        }

        return $amount;
    }

    private static function number(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
