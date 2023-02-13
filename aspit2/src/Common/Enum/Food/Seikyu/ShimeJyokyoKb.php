<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 締状況区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ShimeJyokyoKb
{
    /** 未締 */
    const NOT_CLOSE = 0;
    /** 締済 */
    const CLOSE = 1;
    /** 再締 */
    const RE_TIGHTENING = 2;
    /** 締解除 */
    const RELEASE = 9;
}
