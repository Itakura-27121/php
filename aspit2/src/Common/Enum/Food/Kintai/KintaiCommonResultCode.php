<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Kintai;

use App\Common\Enum\BaseEnumTrait;

/**
 * 勤怠共通の戻り値を取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class KintaiCommonResultCode
{
    /**処理終  */
    const FINISH = "0";
    /**「同一社員、年月日」でシフトがかぶる場合、更新不可  */
    const ERROR_KEY_DUPLICATE = "10";
    /**勤怠締済みのため更新不可  */
    const ERROR_SHIME_FINISH = "20";
    /**勤怠データが無い場合  */
    const ERROR_NO_DATA_KINTAI = "21";
    /**複数の応援データの時間範囲がかぶる場合  */
    const ERROR_OUEN_TIME_DUPLICATE = "22";
    /**確認締済みのため更新不可  */
    const ERROR_CHECK_FINISH = "23";
    /**有休残日数不足  */
    const ERROR_LACK_PAID_VACATION = "24";
    /**B_期間別有休残Fレコードなし  */
    const ERROR_NO_RECORD_TERM_GAINFUL_COUNT = "25";
    /**打刻反映不可（マージできない）  */
    const ERROR_CAN_NOT_MERGE = "30";
    /**DBエラー  */
    const ERROR_DATABASE = "9";
    /**その他エラー  */
    const ERROR_OTHERS = "9999";

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::FINISH                    => '処理終',
            self::ERROR_KEY_DUPLICATE       => '「同一社員、年月日」でシフトがかぶる',
            self::ERROR_SHIME_FINISH        => '勤怠締済み',
            self::ERROR_NO_DATA_KINTAI      => '勤怠データが無い',
            self::ERROR_OUEN_TIME_DUPLICATE => '複数の応援データの時間範囲がかぶる',
            self::ERROR_CHECK_FINISH        => '確認締済み',
            self::ERROR_LACK_PAID_VACATION  => '有休残日数不足',
            self::ERROR_CAN_NOT_MERGE       => '打刻反映不可',
            self::ERROR_DATABASE            => 'DBエラー',
            self::ERROR_OTHERS              => 'その他エラー',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
