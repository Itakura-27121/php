<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 税区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ZeiKb
{
    /** 軽減 */
    const REDUCED = 1;
    /** 標準 */
    const STANDARD = 2;
    /** 非課税 */
    const TAX_EXEMPT = 3;
    /** 不課税 */
    const TAX_FREE = 4;
    /** 免税 */
    const DUTY_FREE = 5;
}
