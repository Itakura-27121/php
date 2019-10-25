<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

use App\Common\Enum\Food\LStatusCode;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;

/**
 * 「食材承認一覧」画面のステータス関連の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version  Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 */
class Tmf420StatusDefine
{
    //region データベース内でのステータス
    /* 未承認（新規） */
    Const DB_STATUS_UNAPPROVED_INSERT = "0";
    /* 未承認（更新） */
    Const DB_STATUS_UNAPPROVED_UPDATE = "1";
    /* 承認済 */
    Const DB_STATUS_APPROVED = "2";
    /* 確認済 */
    Const DB_STATUS_CHECKED = "3";
    /* 一次承認済（新規） */
    Const DB_STATUS_APPROVED_1ST_INSERT = "4";
    /* 一次承認済（更新） */
    Const DB_STATUS_APPROVED_1ST_UPDATE = "5";
    /* 差し戻し（新規） */
    Const DB_STATUS_REMANDED_INSERT = "6";
    /* 差し戻し（更新） */
    Const DB_STATUS_REMANDED_UPDATE = "7";
    /* 却下（新規） */
    Const DB_STATUS_REJECTED_INSERT = "8";
    /* 却下（更新） */
    Const DB_STATUS_REJECTED_UPDATE = "9";
    //endregion

    //region 検索画面での選択肢
    /* 全件 */
    Const CONDITION_STATUS_ALL = "0";
    /* 未承認（新規のみ） */
    Const CONDITION_STATUS_UNAPPROVED_INSERT = "1";
    /* 未承認（更新のみ） */
    Const CONDITION_STATUS_UNAPPROVED_UPDATE = "2";
    /* 未承認（新規／更新） */
    Const CONDITION_STATUS_UNAPPROVED_BOTH = "3";
    /* 未チェック */
    Const CONDITION_STATUS_NOT_CHECKED = "4";
    /* チェック済 */
    Const CONDITION_STATUS_CHECKED = "5";
    /* 承認済 */
    Const CONDITION_STATUS_APPROVED = "6";
    /* 一次承認 */
    Const CONDITION_STATUS_1ST_UPDATE = "7";
    /* 差し戻し */
    Const CONDITION_STATUS_REMANDED = "8";
    /* 却下 */
    Const CONDITION_STATUS_REJECTED = "9";
    //endregion

    /**
     * 渡されたステータス値からステータス名を返す
     * @param string $status          DBから取得したステータスの値
     * @param string $processingFlag  DBから取得した処理中ﾌﾗｸﾞ
     * @param string $shokuzaiConfirm M_企業修正.食材承認確認機能_使用有無
     * @return string ステータス名
     */
    public static function statusNameFunc(string $status, string $processingFlag, string $shokuzaiConfirm): string
    {
        if ($processingFlag === '1') {
            return '処理中';
        }
        switch ($status) {
            case self::DB_STATUS_UNAPPROVED_INSERT:
                return '新規';
                break;
            case self::DB_STATUS_UNAPPROVED_UPDATE:
                return '更新';
                break;
            case self::DB_STATUS_APPROVED_1ST_INSERT:
            case self::DB_STATUS_APPROVED_1ST_UPDATE:
                return '一次承認';
                break;
            case self::DB_STATUS_REMANDED_INSERT:
            case self::DB_STATUS_REMANDED_UPDATE:
                return '差し戻し';
                break;
            case self::DB_STATUS_APPROVED:
                return $shokuzaiConfirm === '1' ? '未ﾁｪｯｸ' : '承認済';
                break;
            case self::DB_STATUS_CHECKED:
                return 'ﾁｪｯｸ済';
                break;
            case self::DB_STATUS_REJECTED_INSERT:
            case self::DB_STATUS_REJECTED_UPDATE:
                return '却下';
                break;
            default:
                return '';
                break;
        }
    }

    /**
     * 渡されたステータス値から承認ステータス名を返す
     * @param string $status DBから取得したステータスの値
     * @return string 承認ステータス名
     */
    public static function shoninStatusNameFunc(string $status): string
    {
        switch ($status) {
            case self::DB_STATUS_UNAPPROVED_INSERT:
            case self::DB_STATUS_UNAPPROVED_UPDATE:
                return '未承認';
                break;
            case self::DB_STATUS_APPROVED_1ST_INSERT:
            case self::DB_STATUS_APPROVED_1ST_UPDATE:
                return '一次承認';
                break;
            case self::DB_STATUS_REMANDED_INSERT:
            case self::DB_STATUS_REMANDED_UPDATE:
                return '差し戻し';
                break;
            case self::DB_STATUS_APPROVED:
                return '承認済';
                break;
            case self::DB_STATUS_CHECKED:
                return '承認済';
                break;
            case self::DB_STATUS_REJECTED_INSERT:
            case self::DB_STATUS_REJECTED_UPDATE:
                return '却下';
                break;
            default:
                return '';
                break;
        }
    }

    /**
     * 渡されたレコードから色指定クラスを返す
     * @param array  $row             行データ
     * @param string $shoninRouteStep 食材承認ルート設定使用段階
     * @return string class
     */
    public static function statusColorClassFunc(array $row, string $shoninRouteStep): string
    {
        switch (true) {
            case $row['処理中ﾌﾗｸﾞ'] === '1':
                // 承認処理中
                return 'shokuzai-cell-processing';
                break;
            case $shoninRouteStep === '2' &&
                ($row['ステータス'] === self::DB_STATUS_UNAPPROVED_INSERT || $row['ステータス'] === self::DB_STATUS_UNAPPROVED_UPDATE):
                // 未承認
                return 'shokuzai-cell-normal';
                break;
            case $shoninRouteStep === '2' &&
                ($row['ステータス'] === self::DB_STATUS_APPROVED_1ST_INSERT || $row['ステータス'] === self::DB_STATUS_APPROVED_1ST_UPDATE):
                // 一次承認済
                return 'shokuzai-cell-approved-1st';
                break;
            case $shoninRouteStep === '2' &&
                ($row['ステータス'] === self::DB_STATUS_REMANDED_INSERT || $row['ステータス'] === self::DB_STATUS_REMANDED_UPDATE):
                // 差し戻し
                return 'shokuzai-cell-remanded';
                break;
            case $shoninRouteStep !== '2' &&
                ($row['ステータス'] === self::DB_STATUS_UNAPPROVED_INSERT ||
                    $row['ステータス'] === self::DB_STATUS_UNAPPROVED_UPDATE ||
                    $row['ステータス'] === self::DB_STATUS_APPROVED_1ST_INSERT ||
                    $row['ステータス'] === self::DB_STATUS_APPROVED_1ST_UPDATE ||
                    $row['ステータス'] === self::DB_STATUS_REMANDED_INSERT ||
                    $row['ステータス'] === self::DB_STATUS_REMANDED_UPDATE):
                // 未承認
                return 'shokuzai-cell-normal';
                break;
            case $row['ステータス'] === self::DB_STATUS_REJECTED_INSERT || $row['ステータス'] === self::DB_STATUS_REJECTED_UPDATE:
                // 却下
                return 'shokuzai-cell-rejected';
                break;
            case $row['ステータス'] === self::DB_STATUS_CHECKED && !$row['モードチェック']:
                // 使用不可食材
                return 'shokuzai-cell-prohibited';
                break;
            case $row['ステータス'] === self::DB_STATUS_CHECKED && $row['モードチェック']:
                // 使用可能食材
                return 'shokuzai-cell-available';
                break;
            case $row['ステータス'] === self::DB_STATUS_APPROVED && !$row['モードチェック']:
                // 使用不可食材
                return 'shokuzai-cell-prohibited';
                break;
            case $row['ステータス'] === self::DB_STATUS_APPROVED && $row['モードチェック']:
                // 使用可能食材
                return 'shokuzai-cell-available';
                break;
            default:
                // 未承認
                return 'shokuzai-cell-normal';
                break;
        }
    }

    /**
     *  ステータスが新規かどうか
     *
     * @param string $status 承認ｽﾃｰﾀｽ
     * @return bool true:新規 false:それ以外
     */
    public static function isInsertShokuzai($status): bool
    {
        $array = [
            self::DB_STATUS_UNAPPROVED_INSERT,
            self::DB_STATUS_APPROVED_1ST_INSERT,
            self::DB_STATUS_REMANDED_INSERT
        ];
        return in_array($status, $array, true);
    }

    /**
     * 企業食材ｺｰﾄﾞ、企業食材名にリンク表示の可能性があるかどうか
     *
     * @param array $row         行データ
     * @param bool  $isCheckMode チェック起動
     * @return bool リンク表示の可能性がある場合true
     */
    public static function isShokuzaiLink(array $row, bool $isCheckMode): bool
    {
        if ($isCheckMode) {
            if ($row['ステータス'] === self::DB_STATUS_APPROVED || $row['ステータス'] === self::DB_STATUS_CHECKED) {
                return true;
            } else {
                return false;
            }
        } else {
            return ($row['引上げ承認対象ﾌﾗｸﾞ'] === '1' || $row['承認権限ありﾌﾗｸﾞ'] === '1');
        }
    }

    /**
     * 「頭文字 + 業者食材コード で自動付番」の場合の企業CD自動付番結果取得処理。
     *
     * @param array $row 行データ
     * @return string 企業CD自動付番結果
     */
    public static function getAutoNumber(array $row): string
    {
        $autoNumber = $row['仕入先食材CD'];
        if ($row['使用コード範囲区分'] === ShokuzaiRuleMaster::SETTING_EXISTS) {
            $length = strlen($row['使用コード範囲開始']);
            if (strlen($autoNumber) <= $length) {
                //左側０埋めする
                $autoNumber = str_pad($autoNumber, $length, '0', STR_PAD_LEFT);
            }
        }
        return self::getKigyoCodePrefix($row) . $autoNumber;
    }

    /**
     * 企業CD頭文字取得処理。
     *
     * @param array $row 行データ
     * @return string 企業CD頭文字
     */
    public static function getKigyoCodePrefix(array $row): string
    {
        return ($row['企業食材CD頭文字区分'] === ShokuzaiRuleMaster::SETTING_EXISTS) ? $row['企業食材CD頭文字'] : '';
    }

    /**
     * 企業CDテキスト入力時の最大長取得処理。
     *
     * @param array $row 行データ
     * @return int 企業CDテキストの最大長
     */
    public static function getKigyoCodeMaxLength(array $row): int
    {
        $maxLength = ($row['企業食材CD桁数区分'] === ShokuzaiRuleMaster::SETTING_EXISTS) ? $row['企業食材CD桁数'] : 13;
        $maxLength = $maxLength - strlen(self::getKigyoCodePrefix($row));
        if ($row['使用コード範囲区分'] === ShokuzaiRuleMaster::SETTING_EXISTS) {
            if ($maxLength > strlen($row['使用コード範囲開始'])) {
                $maxLength = strlen($row['使用コード範囲開始']);
            }
        }
        return $maxLength;
    }

    /**
     * 明細画面の明細部更新チェックボックスの非活性化判定処理。
     *
     * @param array $row         行データ
     * @param bool  $isCheckMode チェック起動
     * @return bool 非活性化条件を満たす場合true、活性の場合false
     */
    public static function isUpdateCheckboxDisabled(array $row, bool $isCheckMode): bool
    {
        if ($row['企業食材名称_仕入先'] === '' ||
            $row['企業食材ｶﾅ名称_仕入先'] === '') {
            return true;
        }
        if ($row['モードチェック'] > '' &&
            $row['仕入先委任ﾌﾗｸﾞ'] === '1' &&
            $row['大分類CD_仕入先'] === '0') {
            return true;
        }
        if ($row['仕入先相場品区分'] === '2' &&
            $row['相場品使用区分'] === '0') {
            return true;
        }
        if ($isCheckMode) {
            //チェックモード
            if ($row['ステータス'] !== self::DB_STATUS_APPROVED) {
                return true;
            }
        } else {
            //承認モード
            if ($row['ステータス'] === self::DB_STATUS_APPROVED ||
                $row['ステータス'] === self::DB_STATUS_CHECKED ||
                $row['ステータス'] === self::DB_STATUS_REJECTED_INSERT ||
                $row['ステータス'] === self::DB_STATUS_REJECTED_UPDATE) {
                return true;
            }
            if ($row['承認権限ありﾌﾗｸﾞ'] === '0' &&
                $row['引上げ承認対象ﾌﾗｸﾞ'] === '0') {
                return true;
            }
        }
        return false;
    }

    /**
     * 大分類をセレクトボックス表示するか、ラベル表示するかの判定処理。
     *
     * @param array $row         行データ
     * @param bool  $isCheckMode チェック起動
     * @return bool セレクトボックス表示する場合true、ラベル表示の場合false
     */
    public static function isDaibunruiIsSelectable(array $row, bool $isCheckMode): bool
    {
        if ($isCheckMode) {
            //チェックモードの場合は常にラベル表示
            return false;
        } else {
            //承認モードかつ、承認可かつ、新規・未承認かつ、大分類CD＝０の場合セレクトボックス
            if ($row['引上げ承認対象ﾌﾗｸﾞ'] === '1' || $row['承認権限ありﾌﾗｸﾞ'] === '1') {
                if ($row['処理中ﾌﾗｸﾞ'] !== '1' && $row['ステータス'] === self::DB_STATUS_UNAPPROVED_INSERT) {
                    if ($row['大分類CD'] === '0') {
                        return true;
                    }
                }
            }
            return false;
        }
    }

    /**
     * 中分類をセレクトボックス表示するか、ラベル表示するかの判定処理。
     *
     * @param array $row         行データ
     * @param bool  $isCheckMode チェック起動
     * @return bool セレクトボックス表示する場合true、ラベル表示の場合false
     */
    public static function isChubunruiIsSelectable(array $row, bool $isCheckMode): bool
    {
        if ($isCheckMode) {
            //チェックモードの場合は常にラベル表示
            return false;
        } else {
            //承認モードかつ、承認可かつ、新規・未承認かつ、中分類CD＝０の場合セレクトボックス
            if ($row['引上げ承認対象ﾌﾗｸﾞ'] === '1' || $row['承認権限ありﾌﾗｸﾞ'] === '1') {
                if ($row['処理中ﾌﾗｸﾞ'] !== '1' && $row['ステータス'] === self::DB_STATUS_UNAPPROVED_INSERT) {
                    if ($row['中分類CD'] === '0') {
                        return true;
                    }
                }
            }
            return false;
        }
    }

    //region 履歴レイヤー用の処理

    /**
     * 渡された処理ステータスから処理ステータスのCSSのclassを返す
     *
     * @param string $shoriStatus 処理ステータス
     * @return string 処理ステータスの色クラス名
     */
    public static function getLogStatusColorClass($shoriStatus): string
    {
        if ($shoriStatus < LStatusCode::SUCCESSFUL) {
            return "status-processing";
        } elseif ($shoriStatus === LStatusCode::SUCCESSFUL || $shoriStatus === LStatusCode::NO_DATA) {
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
    public static function getDownloadLogStatusName($shoriStatus): string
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
     * 渡された承認処理ステータスから処理ステータスの表示名称を返す
     *
     * @param string $shoriStatus 処理ステータス
     * @return string 処理ステータス名
     */
    public static function getShoninLogStatusName($shoriStatus): string
    {
        if ($shoriStatus < LStatusCode::SUCCESSFUL) {
            return "処理中({$shoriStatus}%)";
        } else {
            switch ($shoriStatus) {
                case LStatusCode::SUCCESSFUL:
                    return "正常終了";
                case LStatusCode::NO_DATA:
                    return "対象データ無し";
                case LStatusCode::TIMEOUT_ERROR:
                    return "時間切れ";
                case LStatusCode::LIMIT_OVER: //997
                    return "ｴﾗｰﾃﾞｰﾀ有り";
                default:
                    return "異常終了";
            }
        }
    }
    //endregion
}