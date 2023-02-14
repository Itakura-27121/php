<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 承認ﾌﾛｰ種別について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ApprovalFlowShubetsu
{
    /** 発行 */
    const HAKKO = 1;
    /** 受取 */
    const UKETORI = 2;
}
