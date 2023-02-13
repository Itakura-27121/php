<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 取込ステータスについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class TorikomiStatus
{
    /** 未取込 */
    const NOT_IMPORTED = 1;
    /** 取込中 */
    const IMPORTING = 2;
    /** 取込完了 */
    const IMPORT_COMPLETE = 3;
    /** 取込エラー */
    const IMPORT_ERROR = 99;
}
