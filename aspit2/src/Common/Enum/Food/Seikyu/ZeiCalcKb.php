<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 消費税計算区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ZeiCalcKb
{
    /** 外税 */
    const OUTSIDE_TAX = 1;
    /** 内税 */
    const TAX_INCLUDED = 2;
    /** 対象外 */
    const NOT_APPLICABLE = 3;
}
