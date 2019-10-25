<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum;

/**
 * 外部JSライブラリの指定用の値のクラス。
 *
 * AspitFoodView->addExtJsLib()の引数に指定する。
 *
 * @category Enum
 * @version  Rev 19.1.30  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version  Rev 19.2.18  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) AUTO_KANAの追加 by 松尾
 */
final class ExtJsLib
{
    /** FixedMidashi （html table の見出し(ヘッダ)固定用・http://hp.vector.co.jp/authors/VA056612/fixed_midashi/manual/index.html） */
    const FIXED_MIDASHI = '1';
    /** autoKana （日本語入力に対するフリガナ自動入力・https://github.com/harisenbon/autokana） */
    const AUTO_KANA = '2';

    /**
     * 「値 => ファイル名」の一覧の返却。
     *
     * AspitFoodView->getExtJsLibPathList()内で利用される。
     *
     * @return array 「値 => ファイル名」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::FIXED_MIDASHI => 'fixed_midashi-1.10.min.js',
            self::AUTO_KANA     => 'jquery.autoKana.js',
        ];
    }
}
