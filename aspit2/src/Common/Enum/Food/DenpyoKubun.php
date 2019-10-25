<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

//インポート
use App\Common\Enum\BaseEnumTrait;

/**
 * 各種伝票の [伝票区分] 等向けの、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 19.4.12   No.18_015 軽減税率対応(s-57) 新規作成 by 吉村
 */
final class DenpyoKubun
{
    /** 通常伝票 */
    const STANDARD = '0';
    /** 返品伝票 */
    const HENPIN = '1';
    /** 調整伝票（伝票によってはこの区分は無い） */
    const CHOSEI = '2';

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能・・・ではあるが、
     * 基本的に使われない予定。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::STANDARD => '通常伝票',
            self::HENPIN   => '返品伝票',
            self::CHOSEI   => '調整伝票',
        ];
    }

    //getValueList()とgetTextList()getReverseList()を追加
    use BaseEnumTrait;
}
