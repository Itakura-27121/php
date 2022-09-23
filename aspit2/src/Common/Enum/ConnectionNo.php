<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum;

//インポート
use App\Common\Exception\AspitUnexpectedException;
use Cake\Core\Configure;


/**
 * 接続番号について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * ※有効な接続を追加する場合は、このクラスとconfig\aspit-environment-default.php及び、aspit-environment.phpを修正する事。
 *
 * @category Enum
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.3   No.17_001 勤怠大改修PJ（s-682） 勤怠用接続を追加 by 吉村
 * @version  Rev 22.8.17  V2A9-81 請求システム開発支援（s-1115） 請求用接続を追加 by 吉村
 */
final class ConnectionNo
{
    /** 通常接続 */
    const STANDARD = 1;
    /** 国分機能用接続 */
    const EXTEND = 2;
    /** 勤怠用接続 */
    const KINTAI = 3;
    /** 請求用接続 */
    const SEIKYU = 4;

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
            self::STANDARD => '通常接続',
            self::EXTEND   => '国分機能用接続',
            self::KINTAI   => '勤怠用接続',
            self::SEIKYU   => '請求用接続',
        ];
    }

    /**
     * 接続番号に基づいて接続情報の配列を返却する。
     *
     * \App\Controller\BaseAspitController用。
     *
     * @param int $connectionNo 接続番号
     * @return array ['dsn' => データソース名, 'user' => DSN用のユーザー名, 'pass' => DSN用のパスワード]
     * @throws AspitUnexpectedException あり得ない接続番号の指定時
     */
    public static function getConnectionInformation(int $connectionNo): array
    {
        switch ($connectionNo) {
            case ConnectionNo::STANDARD:
                return [
                    'dsn'  => Configure::read('Aspit.db.Standard.dsn'),
                    'user' => Configure::read('Aspit.db.Standard.user'),
                    'pass' => Configure::read('Aspit.db.Standard.pass'),
                ];
            case ConnectionNo::EXTEND:
                return [
                    'dsn'  => Configure::read('Aspit.db.Extend.dsn'),
                    'user' => Configure::read('Aspit.db.Extend.user'),
                    'pass' => Configure::read('Aspit.db.Extend.pass'),
                ];
            case ConnectionNo::KINTAI:
                return [
                    'dsn'  => Configure::read('Aspit.db.Kintai.dsn'),
                    'user' => Configure::read('Aspit.db.Kintai.user'),
                    'pass' => Configure::read('Aspit.db.Kintai.pass'),
                ];
            case ConnectionNo::SEIKYU:
                return [
                    'dsn'  => Configure::read('Aspit.db.Seikyu.dsn'),
                    'user' => Configure::read('Aspit.db.Seikyu.user'),
                    'pass' => Configure::read('Aspit.db.Seikyu.pass'),
                ];
            default:
                throw new AspitUnexpectedException('Unknown connectionNo：' . $connectionNo);
        }
    }

    //getValueList()とgetTextList()を追加
    use BaseEnumTrait;
}
