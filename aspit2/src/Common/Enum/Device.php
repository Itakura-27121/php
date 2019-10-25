<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum;

/**
 * デバイス定数について、取りうる値を取得するためのクラス。
 *
 * @category Enum
 */
final class Device
{
    const PC = 1;
    const FEATURE_PHONE = 2;
    const SMARTPHONE = 4;
    const TABLET = 8;
    const IOS = 16;
    const ANDROID = 32;
    const WINMOBILE = 64;
    const VX_100 = 128;
    const IPHONE = 20;
    const IPAD = 24;
    const ANDROID_PHONE = 36;
    const ANDROID_TABLET = 40;
    const ANDROID_VX_100 = 168;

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
            self::PC             => 'PC',
            self::FEATURE_PHONE  => 'フィーチャーフォン',
            self::SMARTPHONE     => 'スマートフォン',
            self::TABLET         => 'タブレット',
            self::IOS            => 'OS：iOS',
            self::ANDROID        => 'OS：Android',
            self::WINMOBILE      => 'OS：Windowsモバイル',
            self::VX_100         => 'VX-100',
            self::IPHONE         => 'iPhone',
            self::IPAD           => 'iPad',
            self::ANDROID_PHONE  => 'Androidスマートフォン',
            self::ANDROID_TABLET => 'Androidタブレット',
            self::ANDROID_VX_100 => 'VX-100',
        ];
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
