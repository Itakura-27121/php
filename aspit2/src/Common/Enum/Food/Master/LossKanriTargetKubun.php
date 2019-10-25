<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Master;

use App\Common\Enum\BaseEnumTrait;

/**
 * ロス管理対象区分の定数クラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @version  Rev 18.12.12 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @category Enum
 */
final class LossKanriTargetKubun
{

    /* 対象（棚ロス・廃棄ロス） */
    Const TARGET = "1";
    /* 対象（廃棄ロスのみ） */
    Const DISPOSAL_ONLY = "2";
    /* 対象外 */
    Const NOT_TARGET = "0";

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
            self::TARGET        => "対象（棚ロス・廃棄ロス）",
            self::DISPOSAL_ONLY => "対象（廃棄ロスのみ）",
            self::NOT_TARGET    => "対象外",
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
