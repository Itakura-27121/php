<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * T_請求.入力区分について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class NyuryokuKbn
{
    /** ASPIT受発注連携 */
    const ASPIT_ALIGNMENT = 1;
    /** 外部CSV取込 */
    const EXTERNAL_CSV = 2;
    /** 手入力 */
    const MANUAL_INPUT = 3;
}
