<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food;

use App\Common\Enum\BaseEnumTrait;

/**
 * 仕入先ログオン向けの 「企業店舗選択(旧：マスタ参照区分)」 について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 18.7.10  No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 吉村
 * @version  Rev 24.11.6  V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 『KIGYO_SELECTION_KIGYO_SHIIRESAKIを追加』 by 吉村
 */
final class KigyoTenpoSelection
{
    /** [M_企業選択]を参照 */
    const KIGYO_SELECTION = '0';
    /** [M_企業仕入先]を参照 */
    const KIGYO_SHIIRESAKI = '1';
    /** [M_仕入先営業所設定]を参照 */
    const SHIIRE_EIGYOSHO = '2';
    /** [M_店舗仕入先選択]を参照 */
    const TENPO_SHIIRE_SELECTION = '3';
    /** [M_店舗仕入先選択]と[M_仕入先営業所設定]を参照 */
    const TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO = '4';
    /** [M_店舗仕入先選択]と[M_仕入先営業所設定]を参照([M_企業仕入先]必須) */
    const TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI = '5';
    /** [M_企業選択]と[M_企業仕入先]を参照（TUF010向け） */
    const KIGYO_SELECTION_KIGYO_SHIIRESAKI = '6';

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::KIGYO_SELECTION                                              => '[M_企業選択]を参照',
            self::KIGYO_SHIIRESAKI                                             => '[M_企業仕入先]を参照',
            self::SHIIRE_EIGYOSHO                                              => '[M_仕入先営業所設定]を参照',
            self::TENPO_SHIIRE_SELECTION                                       => '[M_店舗仕入先選択]を参照',
            self::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO                       => '[M_店舗仕入先選択]と[M_仕入先営業所設定]を参照',
            self::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI => '[M_店舗仕入先選択]と[M_仕入先営業所設定]を参照([M_企業仕入先]必須)',
            self::KIGYO_SELECTION_KIGYO_SHIIRESAKI                             => '[M_企業選択]と[M_企業仕入先]を参照',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
