<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility;

/**
 * 簡単ログオン用のエンコード処理ユーティリティ。
 *
 * @category Utility
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.8.27  decode()について、企業CDの数字チェックを追加 by 吉村
 */
class BookmarkEncoder
{
    /**
     * エンコード処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $userId    ユーザID
     * @return string KU値（エンコード後文字列）
     */
    public static function encode(string $kigyoCode, string $userId): string
    {
        $padKigyoCode = str_pad($kigyoCode, 8, '0', STR_PAD_LEFT);
        $padUserId = str_pad($userId, 8, ' ', STR_PAD_RIGHT);

        $mixed = $padUserId[7] . $padKigyoCode[0]
            . $padUserId[6] . $padKigyoCode[1]
            . $padUserId[5] . $padKigyoCode[2]
            . $padUserId[4] . $padKigyoCode[3]
            . $padUserId[3] . $padKigyoCode[4]
            . $padUserId[2] . $padKigyoCode[5]
            . $padUserId[1] . $padKigyoCode[6]
            . $padUserId[0] . $padKigyoCode[7];
        $base64 = base64_encode($mixed);
        $kuValue = substr($base64, 0, strlen($base64) - 2);
        return $kuValue;
    }

    /**
     * デコード処理。
     *
     * @param string $kuValue KU値（エンコード後文字列）
     * @return array ['KigyoCD' => 企業CD, 'UserID' => ユーザID] 形式の配列。デコード失敗時、値は空文字。
     */
    public static function decode(string $kuValue): array
    {
        $KigyoCD = '';
        $UserID = '';
        try {
            $base64 = $kuValue . '==';
            $mixed = base64_decode($base64);

            if (strlen($mixed) == 16) {
                $padKigyoCode = $mixed[1] . $mixed[3] . $mixed[5] . $mixed[7] . $mixed[9] . $mixed[11] . $mixed[13] . $mixed[15];
                $padUserId = $mixed[14] . $mixed[12] . $mixed[10] . $mixed[8] . $mixed[6] . $mixed[4] . $mixed[2] . $mixed[0];

                $KigyoCD = ltrim($padKigyoCode, '0');
                $UserID = rtrim($padUserId, ' ');
                if (!ctype_digit($KigyoCD)) {
                    $KigyoCD = '';
                    $UserID = '';
                }
            }
        } catch (\Exception $ignore) {
        }
        return compact('KigyoCD', 'UserID');
    }
}