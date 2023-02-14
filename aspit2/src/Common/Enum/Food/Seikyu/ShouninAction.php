<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 承認アクションについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ShouninAction
{
    /** 未処理 */
    const UNTREATED = 0;
    /** 承認 */
    const APPROVED = 1;
    /** 差戻 */
    const SEND_BACK = 2;
}
