<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * [M_業者企業食材_承認履歴].[ステータス] の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class ShoninStatus
{

    /* 未承認（新規） */
    Const UNAPPROVED_INSERT = "0";
    /* 未承認（更新） */
    Const UNAPPROVED_UPDATE = "1";
    /* 承認済 */
    Const APPROVED = "2";
    /* 確認済 */
    Const CONFIRMED = "3";
    /* 一次承認済（新規） */
    Const FIRST_APPROVED_INSERT = "4";
    /* 一次承認済（更新） */
    Const FIRST_APPROVED_UPDATE = "5";
    /* 差し戻し（新規） */
    Const REMANDED_INSERT = "6";
    /* 差し戻し（更新） */
    Const REMANDED_UPDATE = "7";
    /* 却下（新規） */
    Const REJECTED_INSERT = "8";
    /* 却下（更新） */
    Const REJECTED_UPDATE = "9";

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
            self::UNAPPROVED_INSERT     => "未承認（新規）",
            self::UNAPPROVED_UPDATE     => "未承認（更新）",
            self::APPROVED              => "承認済",
            self::CONFIRMED             => "確認済",
            self::FIRST_APPROVED_INSERT => "一次承認済",
            self::FIRST_APPROVED_UPDATE => "一次承認済",
            self::REMANDED_INSERT       => "差し戻し",
            self::REMANDED_UPDATE       => "差し戻し",
            self::REJECTED_INSERT       => "却下（新規）",
            self::REJECTED_UPDATE       => "却下（更新）",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
