<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート
use App\Common\Enum\Food\LStatusCode;


/**
 * 「従業員マスタ」画面の項目の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 24.6.10   V2A9-955 人事労務管理システムとの従業員マスタ連携（s-1254） by 伊藤
 */
class Tmf610ColumnDefine
{


    /**
     * 渡された処理ステータスから処理ステータスのCSSのclassを返す
     *
     * @param string $shoriStatus 処理ステータス
     * @return string 処理ステータスの色クラス名
     */
    public static function getStatusColorClass(string $shoriStatus): string
    {
        if ($shoriStatus < LStatusCode::SUCCESSFUL) {
            return "status-processing";
        } elseif ($shoriStatus === LStatusCode::SUCCESSFUL) {
            //100：正常終了
            return "";
        } else {
            return "status-processing-error";
        }
    }

    /**
     * 渡されたダウンロード処理ステータスから処理ステータスの表示名称を返す
     *
     * @param string $shoriStatus 処理ステータス
     * @return string 処理ステータス名
     */
    public static function getDownloadStatusName(string $shoriStatus): string
    {
        if ($shoriStatus < LStatusCode::SUCCESSFUL) {
            return "処理中";
        } else {
            switch ($shoriStatus) {
                case LStatusCode::SUCCESSFUL:
                    return "正常終了";
                case LStatusCode::NO_DATA:
                    return "抽出データ無し";
                case LStatusCode::TIMEOUT_ERROR:
                    return "時間切れ";
                default:
                    return "異常終了";
            }
        }
    }

    /**
     * 渡されたアップロード処理ステータスから処理ステータスの表示名称を返す
     *
     * @param string $shoriStatus 処理ステータス
     * @return string 処理ステータス名
     */
    public static function getUploadStatusName(string $shoriStatus): string
    {
        if ($shoriStatus < LStatusCode::SUCCESSFUL) {
            return "処理中";
        } else {
            switch ($shoriStatus) {
                case LStatusCode::SUCCESSFUL: //100
                    return "正常終了";
                case "101":
                    return "エラーデータ有";
                case "102":
                    return "ファイルフォーマットエラー";
                default:
                    return "異常終了";
            }
        }
    }
}
