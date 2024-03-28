<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Juchu;

//インポート
use App\Common\Enum\BaseEnumTrait;

/**
 * [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別] 向けの、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 * @version  Rev 23.12.1  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 吉村
 */
class DenpyoShubetsu
{
    /** @const string 伝票種別・通常 */
    const NORMAL = '0';
    /** @const string 伝票種別・直送（企業登録） */
    const DIRECT_KIGYO = '1';
    /** @const string 伝票種別・直送（仕入先登録） */
    const DIRECT_SHIIRESAKI = '2';
    /** @const string 伝票種別・リベート */
    const REBATE = '3';

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * ラジオボタンなどでHelperに渡す目的で使用可能・・・ではあるが、
     * 基本的に使われない予定。
     *
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getList(): array
    {
        return [
            self::NORMAL            => '通常',
            self::DIRECT_KIGYO      => '直送（企業登録）',
            self::DIRECT_SHIIRESAKI => '直送（仕入先登録）',
            self::REBATE            => 'リベート',
        ];
    }

    /**
     * 「値 => テキスト」の一覧の返却。
     *
     * 仕入先ユーザがラジオボタンなどでHelperに渡す目的で使用する想定
     *
     * @param bool $isHenpin 返品伝票の場合true
     * @param bool $isChoai  帳合モードの場合true
     * @return array 「値 => テキスト」の一覧。
     */
    public static function getListForRadio(bool $isHenpin = false, bool $isChoai = false): array
    {
        if ($isHenpin) {
            if ($isChoai) {
                return [
                    self::NORMAL => '通常',
                    self::REBATE => 'リベート',
                ];
            } else {
                return [
                    self::NORMAL            => '通常',
                    self::DIRECT_SHIIRESAKI => 'お客様直送',
                    self::REBATE            => 'リベート',
                ];
            }
        } else {
            return [
                self::NORMAL            => '通常',
                self::DIRECT_SHIIRESAKI => 'お客様直送',
            ];
        }
    }

    //getValueList()とgetTextList()getReverseList()を追加
    use BaseEnumTrait;
}
