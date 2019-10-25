<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility;

//インポート

/**
 * 数値関連のユーティリティクラス、というかコード例。
 *
 * 数値と言っても、浮動小数点数は容易に誤差が出るため、基本的にはstringを使用することに注意。
 *
 * @category Utility
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.2.6   No.17_086  発注支援機能改修(s-822) calculateHasuByDigitのバグ修正 by 吉村
 */
class NumberUtility
{
    /** 端数処理方法・切捨て */
    public const HASU_SHORI_METHOD_FLOOR = 0;
    /** 端数処理方法・四捨五入 */
    public const HASU_SHORI_METHOD_ROUND = 1;
    /** 端数処理方法・切上げ */
    public const HASU_SHORI_METHOD_CEILING = 2;

    /**
     * 端数計算処理を行う。
     *
     * ★注意事項★
     * 処理内部のfloor/round/ceil関数呼び出し時に浮動小数点数になるので、$digitが極端に大きいと誤差の出る確率が高まる。
     * 現状のaspitの処理（小数部3桁）では問題にならない程度だが、100%の精度が必要な場合はSQLで計算を行うこと。
     *
     * @param string $value  計算対象数値
     * @param int    $digit  端数桁数（0:1の位まで有効、1:小数第1位まで有効、2:小数第2位まで有効…、-1:10の位まで有効、-2:100の位まで有効…）
     * @param int    $method 端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
     * @return string
     */
    public static function calculateHasuByDigit(string $value, int $digit, int $method): string
    {
        switch ($method) {
            case self::HASU_SHORI_METHOD_FLOOR:
            case self::HASU_SHORI_METHOD_ROUND:
            case self::HASU_SHORI_METHOD_CEILING:
                //端数処理する
                break;
            default:
                //端数処理なし
                return $value;
        }
        //丸め位置を第一小数に移動
        if ($digit >= 0) {
            $temp = bcpow('10', (string)$digit, 0);
            $strValue = bcmul($value, $temp, 3);
        } else {
            $temp = bcpow('10', (string)-$digit, 0);
            $strValue = bcdiv($value, $temp, 3);
        }
        //丸めを実行
        switch ($method) {
            case self::HASU_SHORI_METHOD_FLOOR:
                //切捨て
                $floatValue = floor($strValue);
                break;
            case self::HASU_SHORI_METHOD_ROUND:
                //近い整数に丸める・等距離の場合０から離れるように丸める
                $floatValue = round($strValue, 0, PHP_ROUND_HALF_UP);;
                break;
            default:
                //切上げ
                $floatValue = ceil($strValue);
                break;
        }
        $strValue = sprintf("%f", $floatValue);

        //移動した丸め位置を元に戻す
        if ($digit >= 0) {
            return bcdiv($strValue, $temp, $digit);
        } else {
            return bcmul($strValue, $temp, 0);
        }
    }

    /**
     * 税抜価格と税率から税額を求める計算。
     *
     * $value * ($taxRate / 100)
     *
     * @param string $value   税抜価格
     * @param string $taxRate 税率（例：'8.0'）
     * @param int    $digit   端数桁数（0:1の位まで有効、1:小数第1位まで有効、2:小数第2位まで有効…、-1:10の位まで有効、-2:100の位まで有効…）
     * @param int    $method  端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
     * @return string 税額
     */
    public static function getTax(string $value, string $taxRate, int $digit = 0, int $method = self::HASU_SHORI_METHOD_ROUND): string
    {
        $rate = bcdiv($taxRate, '100', 3);
        $value = bcmul($value, $rate, $digit + 3);
        return self::calculateHasuByDigit($value, $digit, $method);
    }

    /**
     * 税抜価格と税率から税込価格を求める計算。
     *
     * $value * ((100 + $taxRate) / 100)
     *
     * @param string $value   税抜価格
     * @param string $taxRate 税率（例：'8.0'）
     * @param int    $digit   端数桁数（0:1の位まで有効、1:小数第1位まで有効、2:小数第2位まで有効…、-1:10の位まで有効、-2:100の位まで有効…）
     * @param int    $method  端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
     * @return string 税込価格
     */
    public static function getTaxIncluded(string $value, string $taxRate, int $digit = 0, int $method = self::HASU_SHORI_METHOD_ROUND): string
    {
        $rate = bcdiv(bcadd('100', $taxRate), '100', 3);
        $value = bcmul($value, $rate, $digit + 3);
        return self::calculateHasuByDigit($value, $digit, $method);
    }

    /**
     * 税込価格と税率から税抜価格を求める計算。
     *
     * $value / ((100 + $taxRate) / 100)
     *
     * @param string $value   税込価格
     * @param string $taxRate 税率（例：'8.0'）
     * @param int    $digit   端数桁数（0:1の位まで有効、1:小数第1位まで有効、2:小数第2位まで有効…、-1:10の位まで有効、-2:100の位まで有効…）
     * @param int    $method  端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
     * @return string 税抜価格
     */
    public static function getNoneTaxed(string $value, string $taxRate, int $digit = 0, int $method = self::HASU_SHORI_METHOD_ROUND): string
    {
        $rate = bcdiv(bcadd('100', $taxRate), '100', 3);
        $value = bcdiv($value, $rate, $digit + 3);
        return self::calculateHasuByDigit($value, $digit, $method);
    }
}
