<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 口座種別について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class KozaSb
{
    /** 普通 */
    const NORMAL = 1;
    /** 当座 */
    const CURRENT = 2;
}
