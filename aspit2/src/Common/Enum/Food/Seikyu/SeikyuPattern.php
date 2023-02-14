<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * 請求書出力パターンについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class SeikyuPattern
{
    /** 受取先企業CD */
    const A = 'A';
    /** 受取先企業CD > 受取先店舗CD */
    const B = 'B';
    /** 受取先企業CD > 受取先店舗CD > 受取先部門CD */
    const C = 'C';
    /** 発行元営業所CD > 受取先企業CD */
    const D = 'D';
    /** 発行元営業所CD > 受取先企業CD > 受取先店舗CD */
    const E = 'E';
    /** 発行元営業所CD > 受取先企業CD > 受取先店舗CD > 受取先部門CD */
    const F = 'F';
}
