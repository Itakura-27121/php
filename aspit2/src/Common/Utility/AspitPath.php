<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility;

//インポート
use Cake\Core\Configure;
use Cake\Routing\Router;

/**
 * Aspit固有のパス文字列取得用のユーティリティ。
 *
 * @category Utility
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.3.14  No.17_016 売上データアップロード(s-582) getPathOfFileServerUpload()、isReferOfAsp()、isReferOfPhp()を追加 by 吉村
 * @version  Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) getBaseUrlOfAsp()、getBaseUrlOfPhp()を追加 by 鈴木
 * @version  Rev 18.11.12 getFullUrlFromMenuLinkUrl()を追加 by 吉村
 * @version  Rev 20.8.17  No.33 【インテック様案件】メニュー刷新に伴うリダイレクト処理追加（s-982） メニュURLをPHP版に切替 by 鈴木
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 22.6.7   V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 getBaseUrlOfFileServer()を追加 by 吉村
 * @version  Rev 22.8.17  V2A9-81 請求システム開発支援（s-1115） getPathOfBatchSeikyu()を追加 by 吉村
 * @version  Rev 23.11.14 V2A9-98 食の安心情報サービス　リニューアル（s-1162）getPathOfBatchFdb()を追加 by 吉村
 */
class AspitPath
{
    //region 定数
    /** 通常 */
    const NORMAL = '0';
    /** トーホーフードサービス（portal_tfs）向け */
    const PORTAL_TFS = '1';
    /** ポケットフーズ（portal_p）向け */
    const PORTAL_P = '2';
    //endregion

    //region ベース機能
    /**
     * ASP用ベースフォルダの取得処理。
     *
     * @return string ASP用ベースフォルダ
     */
    public static function getBasePathOfAsp(): string
    {
        return Configure::read('Aspit.path.base.asp');
    }

    /**
     * PHP用ベースフォルダの取得処理。
     *
     * @return string PHP用ベースフォルダ
     */
    public static function getBasePathOfPhp(): string
    {
        return Configure::read('Aspit.path.base.php');
    }

    /**
     * ASPベースURLの取得処理。
     *
     * @return string ASPベースURL
     */
    public static function getBaseUrlOfAsp(): string
    {
        return self::getBaseUrl() . '/' . self::getBasePathOfAsp();
    }

    /**
     * PHPベースURLの取得処理。
     *
     * @return string PHPベースURL
     */
    public static function getBaseUrlOfPhp(): string
    {
        return self::getBaseUrl() . '/' . self::getBasePathOfPhp();
    }
    //endregion

    //region 判定用
    /**
     * 遷移元が指定パス(ASP)かどうかを判定する。
     *
     * @param string $targetPath 遷移元指定パス（例：'/food/ta/taf260'）
     * @return bool 遷移元が指定パス(ASP)の場合true
     */
    public static function isReferOfAsp(string $targetPath): bool
    {
        $targetUrl = self::getBaseUrl() . '/' . self::getBasePathOfAsp() . $targetPath;
        if (array_key_exists('HTTP_REFERER', $_SERVER)) {
            return strpos($_SERVER['HTTP_REFERER'], $targetUrl) === 0;
        } else {
            return false;
        }
    }

    /**
     * 遷移元が指定パス(PHP)かどうかを判定する。
     *
     * @param string $targetPath 遷移元指定パス（例：'/food/uriage/tafc20'）
     * @return bool 遷移元が指定パス(PHP)   の場合true
     */
    public static function isReferOfPhp(string $targetPath): bool
    {
        $targetUrl = self::getBaseUrl() . '/' . self::getBasePathOfPhp() . $targetPath;
        if (array_key_exists('HTTP_REFERER', $_SERVER)) {
            return strpos($_SERVER['HTTP_REFERER'], $targetUrl) === 0;
        } else {
            return false;
        }
    }
    //endregion


    //region フォルダパス取得用（帳票関連・ファイルUL関連・バッチ関連）
    /**
     * 帳票PDF出力先のパスの取得処理。
     *
     * @return string 帳票PDF出力先のパス
     */
    public static function getPathOfPdf(): string
    {
        return Configure::read('Aspit.path.pdf.local');
    }

    /**
     * ファイルサーバ上の帳票PDF出力先のパスの取得処理。
     *
     * @return string ファイルサーバ上の帳票PDF出力先のパス
     */
    public static function getPathOfFileServerPdf(): string
    {
        return Configure::read('Aspit.path.pdf.fileServer');
    }

    /**
     * ファイルサーバ上のアップロードファイル配置先のパスの取得処理。
     *
     * @return string ファイルサーバ上のアップロードファイル配置先のパス
     */
    public static function getPathOfFileServerUpload(): string
    {
        return Configure::read('Aspit.path.upload.fileServer');
    }

    /**
     * バッチEXE配置フォルダ（.Net用）パスの取得処理。
     *
     * @return string バッチEXE配置フォルダ（.Net用）パス
     */
    public static function getPathOfBatchDotNet(): string
    {
        return Configure::read('Aspit.path.batch.dotNet');
    }

    /**
     * バッチEXE配置フォルダ（請求用）パスの取得処理。
     *
     * @return string バッチEXE配置フォルダ（請求用）パス
     */
    public static function getPathOfBatchSeikyu(): string
    {
        return Configure::read('Aspit.path.batch.seikyu');
    }

    /**
     * バッチEXE配置フォルダ（FDB用）パスの取得処理。
     *
     * @return string バッチEXE配置フォルダ（FDB用）パス
     */
    public static function getPathOfBatchFdb(): string
    {
        return Configure::read('Aspit.path.batch.fdb');
    }

    /**
     * バッチEXE配置フォルダ（旧：VB6用）パスの取得処理。
     *
     * @return string バッチEXE配置フォルダ（旧：VB6用）パス
     */
    public static function getPathOfBatchOld(): string
    {
        return Configure::read('Aspit.path.batch.old');
    }

    /**
     * BatchFcm用のバッチファイルのパスの取得処理。
     *
     * @return string BatchFcm用のバッチファイルのパス
     */
    public static function getPathOfBatchFcmBat(): string
    {
        return Configure::read('Aspit.path.batchFcmBat');
    }
    //endregion


    //region URL取得用（メニュー・ポータル・ログオン関連・証明書チェック・帳票関連）
    /**
     * メニューURLの取得処理。
     *
     * @param string $workUserType 利用者種別
     * @return string メニューURL
     */
    public static function getMenuUrl(string $workUserType): string
    {
        //【TODO】PHPメニュー画面の準備完了後、こちらに変更
        //return '/' . self::getBasePathOfPhp() . '/portal/menu/index?hidMenuType=' . $workUserType;
        return '/' . self::getBasePathOfAsp() . '/food/menu/default.asp?hidMenuType=' . $workUserType;
    }

    /**
     * [M_メニュー定義].[LinkURL] を元にフルパスのURLを返却する処理。
     *
     * @param string $menuLinkUrl [M_メニュー定義].[LinkURL]
     * @return string フルパスのURL
     */
    public static function getFullUrlFromMenuLinkUrl(string $menuLinkUrl): string
    {
        $phpBase = '/' . self::getBasePathOfPhp();
        $aspBase = '/' . self::getBasePathOfAsp();
        $parent2 = '../../';
        $parent = '../';
        if (strpos($menuLinkUrl, $phpBase) === 0) {
            //PHPのパス指定（例えば/aspit2/portal/Top/index とか）
            return self::getBaseUrl() . $menuLinkUrl;
        } else if (strpos($menuLinkUrl, $aspBase) === 0) {
            //ASPのパス指定（例えば/aspit/portal/default.asp とか…念のため）
            return self::getBaseUrl() . $menuLinkUrl;
        } else if (strpos($menuLinkUrl, $parent2) === 0) {
            //ASPのパス指定（../../safetyfood/配下とか）
            return self::getBaseUrlOfAsp() . substr($menuLinkUrl, 5);
        } else if (strpos($menuLinkUrl, $parent) === 0) {
            //ASPのパス指定（例えば../ga/gaf060/default.asp とか）
            return self::getBaseUrlOfAsp() . '/food' . substr($menuLinkUrl, 2);
        } else {
            //元々フルパスの可能性が高い
            return $menuLinkUrl;
        }
    }

    /**
     * ポータルURLの取得処理。
     *
     * @param mixed $logonPageType ログオンページタイプ（'0':通常、'1':トーホーフードサービス（portal_tfs）向け、'2':ポケットフーズ（portal_p）向け）
     * @return string ポータルURL
     */
    public static function getPortalUrl($logonPageType): string
    {
        if (!$logonPageType) {
            $logonPageType = self::NORMAL;
        }
        $subUrl = Configure::read('Aspit.url.sub.portal.type' . $logonPageType);
        if (!$subUrl) {
            $subUrl = Configure::read('Aspit.url.sub.portal.type0');
        }
        return self::getBaseUrl() . $subUrl;
    }

    /**
     * ログオンURLの取得処理。
     *
     * @param mixed $logonPageType ログオンページタイプ（'0':通常、'1':トーホーフードサービス（portal_tfs）向け、'2':ポケットフーズ（portal_p）向け）
     * @return string ログオンURL
     */
    public static function getLogonUrl($logonPageType): string
    {
        if (!$logonPageType) {
            $logonPageType = self::NORMAL;
        }
        $subUrl = Configure::read('Aspit.url.sub.logon.type' . $logonPageType);
        if (!$subUrl) {
            $subUrl = Configure::read('Aspit.url.sub.logon.type0');
        }
        return self::getBaseUrl() . $subUrl;
    }

    /**
     * ログオン失敗時URLの取得処理。
     *
     * @param mixed $logonPageType ログオンページタイプ（'0':通常、'1':トーホーフードサービス（portal_tfs）向け、'2':ポケットフーズ（portal_p）向け）
     * @return string ログオン失敗時URL
     */
    public static function getLogonFailUrl($logonPageType): string
    {
        if (!$logonPageType) {
            $logonPageType = self::NORMAL;
        }
        $subUrl = Configure::read('Aspit.url.sub.logonFail.type' . $logonPageType);
        if (!$subUrl) {
            $subUrl = Configure::read('Aspit.url.sub.logonFail.type0');
        }
        return self::getBaseUrl() . $subUrl;
    }

    /**
     * 簡単ログオン用URLベース（ASP用）の取得処理。
     *
     * @return string 簡単ログオン用URLベース（ASP用）
     */
    public static function getLogonSimpleUrlOfAsp(): string
    {
        return self::getBaseUrl() . Configure::read('Aspit.url.sub.logonSimple.asp');
    }

    /**
     * 簡単ログオン用URLベース（PHP用）の取得処理。
     *
     * @return string 簡単ログオン用URLベース（PHP用）
     */
    public static function getLogonSimpleUrlOfPhp(): string
    {
        return self::getBaseUrl() . Configure::read('Aspit.url.sub.logonSimple.php');
    }

    /**
     * 証明書チェックURLの取得処理。
     *
     * @return string 帳票用ベースURL
     */
    public static function getClientCheckUrl(): string
    {
        return self::getBaseUrl() . Configure::read('Aspit.url.sub.check.client');
    }

    /**
     * 帳票用ベースURLの取得処理。
     *
     * @return string 帳票用ベースURL
     */
    public static function getBaseUrlOfPdf(): string
    {
        return self::getBaseUrl() . Configure::read('Aspit.url.sub.pdf.local');
    }

    /**
     * ファイルサーバ上の帳票用ベースURLの取得処理。
     *
     * @return string ファイルサーバ上の帳票用ベースURL
     */
    public static function getBaseUrlOfFileServerPdf(): string
    {
        return self::getBaseUrl() . Configure::read('Aspit.url.sub.pdf.fileServer');
    }

    /**
     * ファイルサーバ上のベースURLの取得処理。
     *
     * @return string ファイルサーバ上のベースURL
     */
    public static function getBaseUrlOfFileServer(): string
    {
        return self::getBaseUrl() . Configure::read('Aspit.url.sub.fileServer');
    }
    //endregion

    //region privateメソッド
    /**
     * ベースＵＲＬ（[「http://hostName:port」・ポート番号とＵＲＬ（プロトコル＋ホスト名＋ドメイン名））を取得する。
     *
     * @return string ベースＵＲＬ
     */
    private static function getBaseUrl(): string
    {
        $portMap = Configure::read('Aspit.url.portMap');
        $port = $_SERVER['SERVER_PORT'];
        if (array_key_exists($port, $portMap)) {
            return $portMap[$port];
        } else {
            return Router::fullBaseUrl();
        }

    }
    //endregion
}
