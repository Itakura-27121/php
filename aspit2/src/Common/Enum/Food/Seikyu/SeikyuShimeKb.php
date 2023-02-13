<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 請求締区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class SeikyuShimeKb
{
    /** 締次 */
    const CLOSING = 1;
    /** 随時 */
    const ALWAYS = 2;
}
