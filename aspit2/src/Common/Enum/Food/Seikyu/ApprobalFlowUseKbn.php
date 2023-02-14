<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * T_請求.承認ﾌﾛｰ利用有無について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ApprobalFlowUseKbn
{
    /** 利用無 */
    const NOT_USE = 0;
    /** 利用有 */
    const USE = 1;
}
