<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 入金サイト区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class NyukinSiteKb
{
    /** 当月 */
    const CURRENT_MONTH = 1;
    /** 翌月 */
    const NEXT_MONTH = 2;
    /** 翌々月 */
    const TWO_MONTHS_LATER = 3;
}
