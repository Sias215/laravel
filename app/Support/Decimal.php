<?php

namespace App\Support;

/**
 * 金额运算。有 bcmath 时走扩展，没有时按同样的截断规则用浮点计算。
 */
class Decimal
{
    public static function add(string $left, string $right, int $scale): string
    {
        if (function_exists('bcadd')) {
            return bcadd($left, $right, $scale);
        }

        return self::truncate(((float) $left) + ((float) $right), $scale);
    }

    public static function sub(string $left, string $right, int $scale): string
    {
        if (function_exists('bcsub')) {
            return bcsub($left, $right, $scale);
        }

        return self::truncate(((float) $left) - ((float) $right), $scale);
    }

    public static function mul(string $left, string $right, int $scale): string
    {
        if (function_exists('bcmul')) {
            return bcmul($left, $right, $scale);
        }

        return self::truncate(((float) $left) * ((float) $right), $scale);
    }

    public static function div(string $left, string $right, int $scale): string
    {
        if (function_exists('bcdiv')) {
            return bcdiv($left, $right, $scale);
        }

        return self::truncate(((float) $left) / ((float) $right), $scale);
    }

    /**
     * 向零截断到指定小数位，和 bcmath 的 scale 一致。
     */
    private static function truncate(float $value, int $scale): string
    {
        $negative = $value < 0;
        $factor = 10 ** $scale;
        $truncated = floor(abs($value) * $factor + 1e-8) / $factor;

        return ($negative ? '-' : '').number_format($truncated, $scale, '.', '');
    }
}
