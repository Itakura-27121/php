<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 消費税端数処理区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ZeiHasuKb
{
    /** 切捨て */
    const TRUNCATION = 1;
    /** 四捨五入 */
    const ROUND_OFF = 2;
    /** 切上げ */
    const ROUNDING_UP = 3;
}
