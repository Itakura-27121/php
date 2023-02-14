<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * モジュール種別について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ModuleKind
{
    /** 発行 */
    const HAKKOU = 1;
    /** 受取 */
    const UKETORI = 2;
    /** 管理 */
    const KANRI = 9;
}
