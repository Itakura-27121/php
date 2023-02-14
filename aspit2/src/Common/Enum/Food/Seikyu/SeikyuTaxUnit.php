<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 請求書消費税計算単位について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class SeikyuTaxUnit
{
    /** 企業単位 */
    const ENTERPRISE_UNIT = 1;
    /** 店舗部門単位 */
    const SHOP_DEPARTMENT_UNIT = 2;
    /** 伝票単位 */
    const SLIP_UNIT = 3;
}
