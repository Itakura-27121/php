<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 入金方法について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class NyukinHoho
{
    /** 銀行振込 */
    const BANK_TRANSFER = 1;
    /** 口座振替 */
    const ACCOUNT_TRANSFER = 2;
    /** 現金 */
    const CASH = 3;
    /** ｸﾚｼﾞｯﾄｶｰﾄﾞ決裁 */
    const CREDIT_CARD = 4;
    /** 小切手 */
    const CHECK = 5;
    /** 手形 */
    const BILL = 6;
    /** 相殺 */
    const OFFSET = 7;
}
