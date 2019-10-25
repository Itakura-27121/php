<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum;

/**
 * Enum用にgetValueList()、getTextList()、getReverseList()、getText($value)メソッドを追加するトレイト。
 *
 * @category Utility
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 19.1.31  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) getText($value)を追加 by 吉村
 */
trait BaseEnumTrait
{
    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    abstract public static function getList(): array;

    /**
     * Enumの値の一覧の返却。
     *
     * @return array 値の一覧。
     */
    public static function getValueList()
    {
        return array_keys(self::getList());
    }

    /**
     * Enumのテキストの一覧の返却。
     *
     * @return array テキストの一覧。
     */
    public static function getTextList()
    {
        return array_values(self::getList());
    }

    /**
     * 「値 => テキスト」の一覧の逆順返却。
     *
     * @return array テキストの一覧。
     */
    public static function getReverseList()
    {
        $list = self::getList();
        $reverse = [];
        foreach (array_reverse(self::getValueList()) as $value) {
            $reverse[$value] = $list[$value];
        }
        return $reverse;
    }

    /**
     * 値と対応するテキストを取得する処理。
     *
     * @param mixed $value 値
     * @return string 値と対応するテキスト
     */
    public static function getText($value): string
    {
        if (is_null($value)) {
            return '';
        }
        $list = self::getList();
        if (array_key_exists($value, $list)) {
            return $list[$value];
        } else {
            return '';
        }
    }
}
