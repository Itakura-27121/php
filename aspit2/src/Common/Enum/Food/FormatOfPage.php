<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

//インポート
use App\Common\Enum\BaseEnumTrait;


/**
 * 帳票出力の「出力形式(ページ数)」について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class FormatOfPage
{
    /** 無し */
    const NONE = '0';
    /** n */
    const CURRENT = '1';
    /** n/m(規定値) */
    const CURRENT_PER_TOTAL = '2';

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
            self::NONE              => '無し',
            self::CURRENT           => 'n',
            self::CURRENT_PER_TOTAL => 'n/m',
        ];
    }

    //getValueList()とgetTextList()とgetReverseList()を追加
    use BaseEnumTrait;
}
