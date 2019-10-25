<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

use App\Common\Enum\BaseEnumTrait;

/**
 * 検索フォームでのコード指定方法について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.3.28  No.17_001 勤怠大改修PJ（s-682） getLimitedList()追加 by 吉村
 * @version  Rev 19.4.2   No.18_015 軽減税率対応 s-57 getSpecifiedList()追加 by 吉村
 */
final class CodeMethod
{
    /** 値指定 */
    const VALUE = '1';
    /** 複数指定 */
    const MULTIPLE = '2';
    /** 前方一致 */
    const FORWARD_MATCH = '3';
    /** 範囲指定 */
    const RANGE = '4';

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
            self::VALUE         => '値指定',
            self::MULTIPLE      => '複数指定',
            self::FORWARD_MATCH => '前方一致',
            self::RANGE         => '範囲指定',
        ];
    }

    /**
     * getList()のうち、値指定と範囲指定だけを返すメソッド。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getLimitedList(): array
    {
        return [
            self::VALUE => '値指定',
            self::RANGE => '範囲指定',
        ];
    }

    /**
     * 値を指定して、getList()の組を作成するメソッド。
     *
     * @param array $specified 指定する値の配列。
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getSpecifiedList(array $specified): array
    {
        $fullList = self::getList();
        $resultList = [];
        foreach ($specified as $value) {
            $resultList[$value] = $fullList[$value];
        }
        return $resultList;
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
