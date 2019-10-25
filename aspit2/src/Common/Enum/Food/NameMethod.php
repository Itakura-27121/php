<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

use App\Common\Enum\BaseEnumTrait;

/**
 * 検索フォームでの名称指定方法について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 18.3.28  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 */
final class NameMethod
{
    /** 部分一致 */
    const FUZZY_SEARCH = '1';
    /** 完全一致 */
    const EXACT_MATCH = '2';
    /** 前方一致 */
    const FORWARD_MATCH = '3';
    /** 後方一致 */
    const BACKWARD_MATCH = '4';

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
            self::FUZZY_SEARCH   => '部分一致',
            self::EXACT_MATCH    => '完全一致',
            self::FORWARD_MATCH  => '前方一致',
            self::BACKWARD_MATCH => '後方一致',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
