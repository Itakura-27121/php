<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi\Item;

/**
 * 「売上予算シミュレータ」画面の定義情報管理用アイテムクラス。
 * ※インスタンス化せずに利用すること。
 *
 * @category Item
 * @version  Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
class Tff220Define
{
    #region 区分値

    //客数と金額
    public const INPUT_TYPE_CUSTOMER_COUNT_AND_KINGAKU = 1;
    //客単価と金額
    public const INPUT_TYPE_CUSTOMER_TANKA_AND_KINGAKU = 2;
    //客数と客単価
    public const INPUT_TYPE_CUSTOMER_COUNT_AND_CUSTOMER_TANKA = 3;

    /**
     * 「値 => テキスト」の形で入力区分値のリストを取得する。
     *
     * @return array 入力区分リスト
     */
    public static function getInputTypeKubunList(): array
    {
        return [
            self::INPUT_TYPE_CUSTOMER_COUNT_AND_KINGAKU        => '客数と金額',
            self::INPUT_TYPE_CUSTOMER_TANKA_AND_KINGAKU        => '客単価と金額',
            self::INPUT_TYPE_CUSTOMER_COUNT_AND_CUSTOMER_TANKA => '客数と客単価',
        ];
    }

    /**
     * 値から入力区分のテキストを取得する。
     *
     * @param int $inputTypeKubun 入力区分値
     * @return string 入力区分テキスト
     */
    public static function getInputTypeKubun(int $inputTypeKubun): string
    {
        return self::getInputTypeKubunList()[$inputTypeKubun];
    }

    //平日
    public const DAY_TYPE_WEEKDAY = 1;
    //祝前日
    public const DAY_TYPE_BEFORE_HOLIDAY = 2;
    //祝日
    public const DAY_TYPE_HOLIDAY = 3;
    //週末
    public const DAY_TYPE_WEEKEND = 4;

    /**
     * 「値 => テキスト」の形で平日週末区分のリストを取得する。
     *
     * @return array 平日週末区分リスト
     */
    public static function getDayTypeKubunList(): array
    {
        return [
            self::DAY_TYPE_WEEKDAY        => '平日',
            self::DAY_TYPE_BEFORE_HOLIDAY => '祝前日',
            self::DAY_TYPE_HOLIDAY        => '祝日',
            self::DAY_TYPE_WEEKEND        => '週末',
        ];
    }

    /**
     * 値から平日週末区分のテキストを取得する。
     *
     * @param int $dayTypeKubun 平日週末区分値
     * @return string 平日週末区分テキスト
     */
    public static function getDayTypeKubun(int $dayTypeKubun): string
    {
        return self::getDayTypeKubunList()[$dayTypeKubun];
    }

    #endregion

    #region 各明細ctpファイルからの利用を想定した関数群

    /**
     * 数値をカンマ区切りフォーマットして返却する。（非数値はそのまま、nullは空文字として返す）
     *
     * @param mixed $value    フォーマット対象
     * @param int   $decimals 小数以下の桁数（省略時 0）
     * @return string フォーマット文字列
     */
    public static function formatNumber($value, int $decimals = 0)
    {
        $value = is_null($value) ? '' : $value;
        if (is_numeric($value)) {
            //小数以下の桁数表示がある場合、～～率なのでカンマ区切りは不要
            return number_format((float)$value, $decimals, '.', $decimals === 0 ? ',' : '');
        } else {
            return $value;
        }
    }

    /**
     * シミュレータが採用中であるかどうかの判断をする。
     *
     * @param string $simulatorName  シミュレータ名
     * @param array  $monthYosanData 月度テーブル情報
     * @return bool 採用中である場合True
     */
    public static function isUsingSimulator(string $simulatorName, array $monthYosanData): bool
    {
        return $simulatorName === self::getUsingSimulatorName($monthYosanData);
    }

    /**
     * 月度テーブル情報の採用フラグ = 1 であるシミュレータの名称を取得する。
     *
     * @param array $monthYosanData 月度テーブル情報
     * @return string 採用中シミュレータ名（無ければ空文字）
     */
    public static function getUsingSimulatorName(array $monthYosanData): string
    {
        foreach ($monthYosanData['予算'] as $item) {
            if ($item['採用フラグ'] === '1') {
                return $item['シミュレータ名'];
            }
        }
        return '';
    }

    #endregion
}