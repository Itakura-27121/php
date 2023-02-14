<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 発行ステータスについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class HakkoStatus
{
    /** 未処理 */
    const UNTREATED = 0;
    /** 承認中 */
    const APPROVAL = 1;
    /** 承認完了 */
    const APPROVED = 2;
    /** 公開待ち */
    const RELEASE_WAIT = 3;
    /** 公開 */
    const RELEASE = 4;
    /** 差戻 */
    const SEND_BACK = 9;
}
