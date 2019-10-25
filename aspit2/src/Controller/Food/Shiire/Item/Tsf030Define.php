<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Item;

//インポート
use App\Common\Enum\Food\DenpyoKubun;
use App\Common\Enum\Food\ExistsFilter;

/**
 * 「未検品一覧」画面の定義情報管理用アイテムクラス。
 *
 *  インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 村井
 */
class Tsf030Define
{
    //region リクエストモードの定数
    /** 表示方法：ソフメリ使用無し */
    const DISPLAY_METHOD_NORMAL = '0';
    /** 表示方法：ソフメリ使用・発注書兼納品書No単位 */
    const DISPLAY_METHOD_HACCHU_NOUHIN_NO = '1';
    /** 表示方法：ソフメリ使用・明細単位 */
    const DISPLAY_METHOD_MEISAI = '2';
    /** 数量表示：発注単位 */
    const AMOUNT_DISPLAY_HACCHU = '0';
    /** 数量表示：単価単位 */
    const AMOUNT_DISPLAY_TANKA = '1';
    //endregion

    //region リスト返却用のメソッド群

    /**
     * 伝票区分の選択肢配列を返却する。
     *
     * @return array
     */
    public static function getDenpyoKubunOptions(): array
    {
        return [
            ExistsFilter::ALL     => '全て',
            DenpyoKubun::HENPIN   => '返品分のみ',
            DenpyoKubun::STANDARD => '新規分のみ',
        ];
    }

    /**
     * 伝票区分の選択肢配列を返却する。（スマートフォン用）
     *
     * @return array
     */
    public static function getDenpyoKubunOptions_forPhone(): array
    {
        return [
            ExistsFilter::ALL     => '全て',
            DenpyoKubun::HENPIN   => '返品分',
            DenpyoKubun::STANDARD => '新規分',
        ];
    }

    /**
     * 有無選択肢配列を返却する。
     *
     * @return array
     */
    public static function getExistsFilterShort(): array
    {
        return [
            ExistsFilter::ALL        => '全て',
            ExistsFilter::EXISTS     => '有',
            ExistsFilter::NOT_EXISTS => '無',
        ];
    }

    /**
     * 表示方法選択肢配列を返却する。
     *
     * @return array
     */
    public static function getDisplayMethodOptions(): array
    {
        return [
            self::DISPLAY_METHOD_HACCHU_NOUHIN_NO => '発注書兼納品書No.単位',
            self::DISPLAY_METHOD_MEISAI           => '明細単位',
        ];
    }

    /**
     * 数量表示選択肢配列を返却する。
     *
     * @return array
     */
    public static function getAmountDisplayOptions(): array
    {
        return [
            self::AMOUNT_DISPLAY_HACCHU => '発注単位',
            self::AMOUNT_DISPLAY_TANKA  => '単価単位',
        ];
    }

    /**
     * 数量表示選択肢配列を返却する。
     *
     * @return array
     */
    public static function getShukkaFixedOptions(): array
    {
        return [
            ExistsFilter::EXISTS     => '済',
            ExistsFilter::NOT_EXISTS => '未',
            ExistsFilter::ALL        => '全て',
        ];
    }

    //endregion
}