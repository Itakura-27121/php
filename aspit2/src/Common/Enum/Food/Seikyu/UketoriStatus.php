<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 受取ステータスについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class UketoriStatus
{
    /** 未処理 */
    const UNTREATED = 0;
    /** 公開(未読) */
    const RELEASE_UNREAD = 1;
    /** 既読 */
    const RELEASE_READ = 2;
    /** 承認中 */
    const APPROVAL = 3;
    /** 承認完了 */
    const APPROVED = 4;
    /** 差戻（発行） */
    const SEND_BACK_HAKKO = 8;
    /** 差戻（受取） */
    const SEND_BACK_UKETORI = 9;
}
