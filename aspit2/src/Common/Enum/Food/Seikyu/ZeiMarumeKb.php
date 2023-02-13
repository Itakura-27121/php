<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 消費税丸め単位区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ZeiMarumeKb
{
    /** 1円未満 */
    const LESS_THAN_1_YEN = 1;
    /** 10円未満 */
    const LESS_THAN_10_YEN = 2;
    /** 100円未満 */
    const LESS_THAN_100_YEN = 3;
}
