<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

//インポート
use App\Common\Enum\BaseEnumTrait;

/**
 * 検索フォームでの設定有無フィルタについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.10.26 No.18_041 食材マスタ関連機能改修 getList109()を追加 by 吉村
 */
final class ExistsFilter
{
    /** 未設定（設定無し） */
    const NOT_EXISTS = '0';
    /** 設定済（設定あり） */
    const EXISTS = '1';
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
            self::NOT_EXISTS => '未設定',
            self::EXISTS     => '設定済',
            self::ALL        => '全て',
        ];
    }

    /**
     * getList()の並び順違いバージョン。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList109(): array
    {
        return [
            self::EXISTS     => '設定済',
            self::NOT_EXISTS => '未設定',
            self::ALL        => '全て',
        ];
    }

    //getValueList()とgetTextList()getReverseList()を追加
    use BaseEnumTrait;
}
