<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート

/**
 * 「配送・締時間設定(基本)」画面の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
class Tmf870Define
{
    //region Ajax結果タイプ
    /** 処理続行 */
    const RESULT_TYPE_VALID = '0';
    /** 確認 */
    const RESULT_TYPE_CONFIRM = '1';
    /** エラー */
    const RESULT_TYPE_ERROR = '9';

    /**
     * 「値 => テキスト」の表示パターン一覧の返却。
     *
     * @return array 「値 => テキスト」の検索条件一覧。
     */
    public static function getPatternList(): array
    {
        return [
            self::RESULT_TYPE_VALID   => 'valid',
            self::RESULT_TYPE_CONFIRM => 'confirm',
            self::RESULT_TYPE_ERROR   => 'error',
        ];
    }

    /**
     * 表示パターン名称の取得処理。
     *
     * @param string $pattern 表示パターン
     * @return string 表示パターン名称
     */
    public static function getPatternName(string $pattern): string
    {
        return self::getPatternList()[$pattern];
    }

    //endregion
}
