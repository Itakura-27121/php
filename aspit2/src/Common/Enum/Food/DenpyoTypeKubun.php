<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

//インポート
use App\Common\Enum\BaseEnumTrait;

/**
 * [W_消費税計算_伝票単位HF] などの [伝票種類区分] の、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 19.4.16   No.18_015 軽減税率対応(s-57) 新規作成 by 松尾
 */
final class DenpyoTypeKubun
{
    /** 入出荷予定伝票 */
    const NYUSHUKKA = '1';
    /** 売上伝票 */
    const URIAGE = '2';
    /** 仕入伝票 */
    const SHIIRE = '3';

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
            self::NYUSHUKKA => '入出荷予定伝票',
            self::URIAGE    => '売上伝票',
            self::SHIIRE    => '仕入伝票',
        ];
    }

    //getValueList()とgetTextList()getReverseList()を追加
    use BaseEnumTrait;
}
