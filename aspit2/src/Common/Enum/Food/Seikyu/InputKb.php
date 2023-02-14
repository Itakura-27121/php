<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 入力区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class InputKb
{
    /** ASPIT受発注連携 */
    const ASPIT_ORDERING_LINKAGE = 1;
    /** 外部CSV取込 */
    const EXTERNAL_CSV_IMPORT = 2;
    /** 手入力 */
    const MANUAL_INPUT = 3;
}
