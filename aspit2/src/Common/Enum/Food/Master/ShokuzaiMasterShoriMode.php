<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * 企業食材マスタの処理モードについての定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class ShokuzaiMasterShoriMode
{

    /* 承認 */
    Const SHONIN = "1";
    /* 更新（食材一覧から起動 ※食材） */
    Const UPDATE_SHOKUZAI = "2";
    /* 更新（食材一覧から起動 ※半製品） */
    Const UPDATE_HANSEIHIN = "3";
    /* 更新（登録依頼一覧から起動） */
    Const UPDATE_WITH_SOFT_MERIT = "4";
    /* 新規（食材一覧から起動） */
    Const INSERT = "10";
    /* 新規（FDBあり） */
    Const INSERT_WITH_FDB = "11";
    /* 新規（登録依頼一覧から起動） */
    Const INSERT_WITH_SOFT_MERIT = "12";
    /* 新規（仕入先企業食材） */
    Const SHIIRESAKI_KIGYO_SHOKUZAI = "13";
    /* 確認 */
    Const CONFIRM = "20";
    /* 完了 */
    Const COMPLETE = "30";
    /* チェックモード */
    Const CHECK = "40";

    /**
     * 処理モードが新規であるかどうか
     * @param string $shoriMode 処理モード
     * @return bool
     */
    public static function isInsert(string $shoriMode): bool
    {
        return
            $shoriMode === self::INSERT ||
            $shoriMode === self::INSERT_WITH_FDB ||
            $shoriMode === self::INSERT_WITH_SOFT_MERIT;
    }

    /**
     * 処理モードが更新であるかどうか
     * @param string $shoriMode 処理モード
     * @return bool
     */
    public static function isUpdate(string $shoriMode): bool
    {
        return
            $shoriMode === self::UPDATE_SHOKUZAI ||
            $shoriMode === self::UPDATE_HANSEIHIN ||
            $shoriMode === self::UPDATE_WITH_SOFT_MERIT;
    }

    /**
     * 処理モードが承認、または更新であるかどうか
     * @param string $shoriMode 処理モード
     * @return bool
     */
    public static function isShoninOrUpdate(string $shoriMode): bool
    {
        return
            $shoriMode === self::SHONIN ||
            $shoriMode === self::UPDATE_SHOKUZAI ||
            $shoriMode === self::UPDATE_HANSEIHIN ||
            $shoriMode === self::UPDATE_WITH_SOFT_MERIT;
    }

    /**
     * 処理モードが承認、または更新（半製品は含まない）であるかどうか
     * @param string $shoriMode 処理モード
     * @return bool
     */
    public static function isShoninOrUpdateShokuzai(string $shoriMode): bool
    {
        return
            $shoriMode === self::SHONIN ||
            $shoriMode === self::UPDATE_SHOKUZAI ||
            $shoriMode === self::UPDATE_WITH_SOFT_MERIT;
    }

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
            self::SHONIN                    => "承認",
            self::UPDATE_SHOKUZAI           => "新規（食材一覧から起動 ※食材）",
            self::UPDATE_HANSEIHIN          => "更新（食材一覧から起動 ※半製品）",
            self::UPDATE_WITH_SOFT_MERIT    => "更新（登録依頼一覧から起動）",
            self::INSERT                    => "新規（食材一覧から起動）",
            self::INSERT_WITH_FDB           => "新規（FDBあり）",
            self::INSERT_WITH_SOFT_MERIT    => "新規（登録依頼一覧から起動）",
            self::SHIIRESAKI_KIGYO_SHOKUZAI => "新規（仕入先企業食材）",
            self::CONFIRM                   => "確認",
            self::COMPLETE                  => "完了",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
