<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 宛先敬称区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class AtesakiKeisho
{
    /** 御中 */
    const DEAR = 1;
    /** 様 */
    const ESQ = 2;
}
