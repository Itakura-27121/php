<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

use App\Common\Enum\BaseEnumTrait;

/**
 * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] 等向けの、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 18.7.31  No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760)・新規作成 by 吉村
 * @version  Rev 19.3.15  EXISTS_ERROR_DATA と FORMAT_ERROR を追加など by 吉村
 * @version  Rev 24.5.29  V2A9-98 食の安心情報サービス リニューアル NO_FILE_NAME を追加 by 村山
 */
final class LStatusCode
{
    /** 処理開始 */
    const BEGIN = '0';
    /** 処理中 */
    const STATUS_1 = '1';
    /** 処理中 */
    const STATUS_2 = '2';
    /** 処理中 */
    const STATUS_3 = '3';
    /** 処理中 */
    const STATUS_4 = '4';
    /** 処理中 */
    const STATUS_5 = '5';
    /** 処理中 */
    const STATUS_6 = '6';
    /** 処理中 */
    const STATUS_7 = '7';
    /** 処理中 */
    const STATUS_8 = '8';
    /** 処理中 */
    const STATUS_9 = '9';
    /** 正常終了 */
    const SUCCESSFUL = '100';
    /** FTPエラー */
    const FTP_ERROR = '800';
    /** 対象ファイル名がありません */
    const NO_FILE_NAME = '993';
    /** エラーデータ有 */
    const EXISTS_ERROR_DATA = '994';
    /** ファイルフォーマットエラー */
    const FORMAT_ERROR = '995';
    /** 時間切れ */
    const TIMEOUT_ERROR = '996';
    /** データ制限数オーバーエラー */
    const LIMIT_OVER = '997';
    /** 抽出データ無し */
    const NO_DATA = '998';
    /** 異常終了 */
    const NG = '999';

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
            self::BEGIN             => '処理開始',
            self::STATUS_1          => '処理中',
            self::STATUS_2          => '処理中',
            self::STATUS_3          => '処理中',
            self::STATUS_4          => '処理中',
            self::STATUS_5          => '処理中',
            self::STATUS_6          => '処理中',
            self::STATUS_7          => '処理中',
            self::STATUS_8          => '処理中',
            self::STATUS_9          => '処理中',
            self::SUCCESSFUL        => '正常終了',
            self::FTP_ERROR         => 'FTPエラー',
            self::EXISTS_ERROR_DATA => 'エラーデータ有',
            self::FORMAT_ERROR      => 'ファイルフォーマットエラー',
            self::TIMEOUT_ERROR     => '時間切れ',
            self::LIMIT_OVER        => 'データ制限数オーバーエラー',
            self::NO_DATA           => '抽出データ無し',
            self::NG                => '異常終了',
        ];
    }

    /**
     * [処理ｽﾃｰﾀｽ]より、履歴レイヤ表示用の文言を取得する。
     *
     * @param string $statusCode [処理ｽﾃｰﾀｽ]
     * @param int    $max        処理中の最大値
     * @return string 履歴レイヤ表示用の文言
     */
    public static function getDisplayName(string $statusCode, int $max = 0): string
    {
        if ($statusCode < LStatusCode::SUCCESSFUL) {
            if ($max > 0) {
                switch ($statusCode) {
                    case self::BEGIN:
                        return "処理開始";
                    case self::STATUS_1:
                        return "処理中(1/{$max})";
                    case self::STATUS_2:
                        return "処理中(2/{$max})";
                    case self::STATUS_3:
                        return "処理中(3/{$max})";
                    case self::STATUS_4:
                        return "処理中(4/{$max})";
                    case self::STATUS_5:
                        return "処理中(5/{$max})";
                    case self::STATUS_6:
                        return "処理中(6/{$max})";
                    case self::STATUS_7:
                        return "処理中(7/{$max})";
                    case self::STATUS_8:
                        return "処理中(8/{$max})";
                    case self::STATUS_9:
                        return "処理中(9/{$max})";
                    default:
                        return "異常終了";
                }
            } else {
                return "処理中";
            }
        } else {
            switch ($statusCode) {
                case self::SUCCESSFUL:
                    return "正常終了";
                case self::FTP_ERROR:
                    return "FTPエラー";
                case self::NO_FILE_NAME:
                    return "対象ファイル名がありません";
                case self::EXISTS_ERROR_DATA:
                    return "エラーデータ有";
                case self::FORMAT_ERROR:
                    return "ファイルフォーマットエラー";
                case self::TIMEOUT_ERROR:
                    return "時間切れ";
                case self::LIMIT_OVER:
                    return "件数超過";
                case self::NO_DATA:
                    return "抽出データ無し";
                default:
                    return "異常終了";
            }
        }
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
