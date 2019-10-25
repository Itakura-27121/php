<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

//インポート
use App\Common\Enum\BaseEnumTrait;

/**
 * 検索フォームでの可否フィルタについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 19.3.19  サンプルプログラムの実装 新規作成 by 吉村
 */
final class EnableFilter
{
    /** 不可 */
    const DISABLE = '0';
    /** 可 */
    const ENABLE = '1';
    /** 全て（絞込対象外） */
    const ALL = '9';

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
            self::DISABLE => '不可',
            self::ENABLE  => '可',
            self::ALL     => '全て',
        ];
    }

    /**
     * getList()の並び順違いバージョン。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList10(): array
    {
        return [
            self::ENABLE  => '可',
            self::DISABLE => '不可',
        ];
    }

    //getValueList()とgetTextList()getReverseList()を追加
    use BaseEnumTrait;
}
