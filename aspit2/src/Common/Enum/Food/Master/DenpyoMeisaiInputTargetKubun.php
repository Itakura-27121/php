<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * 伝票明細入力対象区分の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.12.12 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class DenpyoMeisaiInputTargetKubun
{

    /* 対象外 */
    Const NOT_TARGET = "0";
    /* 対象（必須） */
    Const REQUIRED = "1";
    /* 対象（任意） */
    Const OPTIONAL = "2";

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
            self::NOT_TARGET => "対象外",
            self::REQUIRED   => "対象（必須）",
            self::OPTIONAL   => "対象（任意）",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
