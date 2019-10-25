<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Uriage;

/**
 * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上].[ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分]取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class UploadHistoryDisplayKubun
{
    /** 1:全ﾕｰｻﾞに対して表示 */
    Const DISPLAY_ALL_USER = "1";
    /** 2:管理者のみに表示 */
    Const DISPLAY_ADMIN_ONLY = "2";
    /** 3:非表示 */
    Const DISPLAY_NONE = "3";
}
