<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item;

//インポート
use App\Common\Utility\DeviceTrait;
use Cake\Http\Session;

/**
 * Aspit基盤で管理するセッション情報。
 *
 * セッションのキーの隠蔽目的。
 *
 * @category Item
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 19.4.12  No.18_044 食材別出荷入力の機能追加(s-858) deviceNumber()の使用禁止注意書き追加及び、「use DeviceTrait;」の追加 by 吉村
 * @version  Rev 20.2.12  No.80 ＰＨＰバージョンアップ対応（検証フェーズ） 「Cake\Network\Session」→「Cake\Http\Session」 by 吉村
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 継承クラスでコンストラクタにnullを渡せるように修正 by 吉村
 */
class AspitSession
{
    /** AspitID。 */
    const ASPIT_ASPIT_ID = 'Aspit.AspitID';
    /** ログオンユーザID。 */
    const ASPIT_USER_ID = 'Aspit.UserId';
    /** ログオンユーザ名。 */
    const ASPIT_USER_NAME = 'Aspit.UserName';
    /** ログオン利用者区分。 */
    const ASPIT_USER_TYPE = 'Aspit.UserType';
    /** ログオン企業CD。 */
    const ASPIT_COM_CODE = 'Aspit.ComCode';
    /** ログオン企業名称。 */
    const ASPIT_COM_NAME = 'Aspit.ComName';
    /** ログオン店舗CD。 */
    const ASPIT_BRC_CODE = 'Aspit.BrcCode';
    /** ログオン店舗名称。 */
    const ASPIT_BRC_NAME = 'Aspit.BrcName';
    /** デバイス番号。 */
    const ASPIT_DEVICE_NUMBER = 'Aspit.DeviceNumber';
    /** 管理者ユーザID。 */
    const ADMIN_USER_ID = 'Admin.UserId';
    /** 管理者ユーザ名。 */
    const ADMIN_USER_NAME = 'Admin.UserName';
    /** 管理者利用者区分。 */
    const ADMIN_USER_TYPE = 'Admin.UserType';
    /** 管理者企業CD。 */
    const ADMIN_COM_CODE = 'Admin.ComCode';
    /** 管理者企業名称。 */
    const ADMIN_COM_NAME = 'Admin.ComName';
    /** 管理者店舗CD。 */
    const ADMIN_BRC_CODE = 'Admin.BrcCode';
    /** 管理者店舗名称。 */
    const ADMIN_BRC_NAME = 'Admin.BrcName';
    /** 作業ユーザ利用者区分。 */
    const WORK_USER_TYPE = 'Work.UserType';
    /** 作業ユーザ企業CD。 */
    const WORK_COM_CODE = 'Work.ComCode';
    /** 作業ユーザ企業名称。 */
    const WORK_COM_NAME = 'Work.ComName';
    /** 作業ユーザ店舗CD。 */
    const WORK_BRC_CODE = 'Work.BrcCode';
    /** 作業ユーザ店舗名称。 */
    const WORK_BRC_NAME = 'Work.BrcName';
    /** MenuId。 */
    const ASPIT_MENU_ID = 'Aspit.MenuId';
    /** SSOLogonID。 */
    const ASPIT_SSO_LOGON_ID = 'Aspit.SSOLogonID';
    /** セッション更新日時。 */
    const ASPIT_SESSION_UPDATE = 'Aspit.SessionUpdate';

    /** @var Session セッションオブジェクト。 */
    protected $session;

    /**
     * コンストラクタ。
     *
     * @param Session|null $session セッションオブジェクト。
     */
    public function __construct(?Session $session)
    {
        $this->session = $session;
    }

    /**
     * 指定したキー名のセッション情報を取得する
     *
     * @param string $name キー名
     * @return string セッション情報
     */
    public function read(string $name): string
    {
        return $this->session->read($name);
    }

    /**
     * 指定したキー名でセッション情報を設定する
     *
     * @param string $name  キー名
     * @param string $value 値
     */
    public function write(string $name, string $value)
    {
        $this->session->write($name, $value);
    }

    /**
     * ログオン情報を元にセッションに情報を設定する。
     *
     * AspitAuthComponent専用。
     *
     * @param array  $logonInfo     ログオン情報。
     * @param string $sessionUpdate セッション更新日時
     */
    public function writeByLogonTable(array $logonInfo, string $sessionUpdate)
    {
        $array = [
            self::ASPIT_ASPIT_ID       => $logonInfo['AspitID'],
            self::ASPIT_USER_ID        => $logonInfo['Session_LogonId'],
            self::ASPIT_USER_NAME      => $logonInfo['Session_UserName'],
            self::ASPIT_USER_TYPE      => $logonInfo['Session_ComType'],
            self::ASPIT_COM_CODE       => $logonInfo['Session_ComCD'],
            self::ASPIT_COM_NAME       => $logonInfo['Session_ComName'],
            self::ASPIT_BRC_CODE       => $logonInfo['Session_BrcCD'],
            self::ASPIT_BRC_NAME       => $logonInfo['Session_BrcName'],
            self::ASPIT_DEVICE_NUMBER  => $logonInfo['Session_DeviceNumber'],
            self::ADMIN_USER_ID        => $logonInfo['Session_Admin_LogonID'],
            self::ADMIN_USER_NAME      => $logonInfo['Session_Admin_UserName'],
            self::ADMIN_USER_TYPE      => $logonInfo['Session_Admin_ComType'],
            self::ADMIN_COM_CODE       => $logonInfo['Session_Admin_ComCD'],
            self::ADMIN_COM_NAME       => $logonInfo['Session_Admin_ComName'],
            self::ADMIN_BRC_CODE       => $logonInfo['Session_Admin_BrcCD'],
            self::ADMIN_BRC_NAME       => $logonInfo['Session_Admin_BrcName'],
            self::WORK_USER_TYPE       => $logonInfo['Session_WK_ComType'],
            self::WORK_COM_CODE        => $logonInfo['Session_WK_ComCD'],
            self::WORK_COM_NAME        => $logonInfo['Session_WK_ComName'],
            self::WORK_BRC_CODE        => $logonInfo['Session_WK_BrcCD'],
            self::WORK_BRC_NAME        => $logonInfo['Session_WK_BrcName'],
            self::ASPIT_SSO_LOGON_ID   => $logonInfo['Session_SSOLogonID'],
            self::ASPIT_SESSION_UPDATE => $sessionUpdate,
        ];
        $this->session->write($array);
    }


    //以下ゲッター

    /**
     * AspitIDの取得
     *
     * @return string AspitID
     */
    public function aspitId(): string
    {
        return $this->readFromSession(self::ASPIT_ASPIT_ID);
    }

    /**
     * ログオンユーザIDの取得
     *
     * @return string ログオンユーザID
     */
    public function logonUserId(): string
    {
        return $this->readFromSession(self::ASPIT_USER_ID);
    }

    /**
     * ログオンユーザ名の取得
     *
     * @return string ログオンユーザ名
     */
    public function logonUserName(): string
    {
        return $this->readFromSession(self::ASPIT_USER_NAME);
    }

    /**
     * ログオン利用者区分の取得
     *
     * @return string ログオン利用者区分
     */
    public function logonUserType(): string
    {
        return $this->readFromSession(self::ASPIT_USER_TYPE);
    }

    /**
     * ログオン企業CDの取得
     *
     * @return string ログオン企業CD
     */
    public function logonComCode(): string
    {
        return $this->readFromSession(self::ASPIT_COM_CODE);
    }

    /**
     * ログオン企業名称の取得
     *
     * @return string ログオン企業名称
     */
    public function logonComName(): string
    {
        return $this->readFromSession(self::ASPIT_COM_NAME);
    }

    /**
     * ログオン店舗CDの取得
     *
     * @return string ログオン店舗CD
     */
    public function logonBrcCode(): string
    {
        return $this->readFromSession(self::ASPIT_BRC_CODE);
    }

    /**
     * ログオン店舗名称の取得
     *
     * @return string ログオン店舗名称
     */
    public function logonBrcName(): string
    {
        return $this->readFromSession(self::ASPIT_BRC_NAME);
    }

    /**
     * デバイス番号の取得
     *
     * @return string デバイス番号
     * @deprecated 共通部品用の為、個別画面では使用禁止です。Controller->isPc()等を使用してください。
     */
    public function deviceNumber(): string
    {
        return $this->readFromSession(self::ASPIT_DEVICE_NUMBER);
    }

    /**
     * 管理者ユーザIDの取得
     *
     * @return string 管理者ユーザID
     */
    public function adminUserId(): string
    {
        return $this->readFromSession(self::ADMIN_USER_ID);
    }

    /**
     * 管理者ユーザ名の取得
     *
     * @return string 管理者ユーザ名
     */
    public function adminUserName(): string
    {
        return $this->readFromSession(self::ADMIN_USER_NAME);
    }

    /**
     * 管理者利用者区分の取得
     *
     * @return string 管理者利用者区分
     */
    public function adminUserType(): string
    {
        return $this->readFromSession(self::ADMIN_USER_TYPE);
    }

    /**
     * 管理者企業CDの取得
     *
     * @return string 管理者企業CD
     */
    public function adminComCode(): string
    {
        return $this->readFromSession(self::ADMIN_COM_CODE);
    }

    /**
     * 管理者企業名称の取得
     *
     * @return string 管理者企業名称
     */
    public function adminComName(): string
    {
        return $this->readFromSession(self::ADMIN_COM_NAME);
    }

    /**
     * 管理者店舗CDの取得
     *
     * @return string 管理者店舗CD
     */
    public function adminBrcCode(): string
    {
        return $this->readFromSession(self::ADMIN_BRC_CODE);
    }

    /**
     * 管理者店舗名称の取得
     *
     * @return string 管理者店舗名称
     */
    public function adminBrcName(): string
    {
        return $this->readFromSession(self::ADMIN_BRC_NAME);
    }

    /**
     * 作業ユーザ利用者区分の取得
     *
     * @return string 作業ユーザ利用者区分
     */
    public function workUserType(): string
    {
        return $this->readFromSession(self::WORK_USER_TYPE);
    }

    /**
     * 作業ユーザ企業CDの取得
     *
     * @return string 作業ユーザ企業CD
     */
    public function workComCode(): string
    {
        return $this->readFromSession(self::WORK_COM_CODE);
    }

    /**
     * 作業ユーザ企業名称の取得
     *
     * @return string 作業ユーザ企業名称
     */
    public function workComName(): string
    {
        return $this->readFromSession(self::WORK_COM_NAME);
    }

    /**
     * 作業ユーザ店舗CDの取得
     *
     * @return string 作業ユーザ店舗CD
     */
    public function workBrcCode(): string
    {
        return $this->readFromSession(self::WORK_BRC_CODE);
    }

    /**
     * 作業ユーザ店舗名称の取得
     *
     * @return string 作業ユーザ店舗名称
     */
    public function workBrcName(): string
    {
        return $this->readFromSession(self::WORK_BRC_NAME);
    }

    /**
     * MenuIdの取得
     *
     * @return string MenuId
     */
    public function menuId(): string
    {
        return $this->readFromSession(self::ASPIT_MENU_ID);
    }

    /**
     * SSOLogonIDの取得
     *
     * @return string SSOLogonID
     */
    public function ssoLogonID(): string
    {
        return $this->readFromSession(self::ASPIT_SSO_LOGON_ID);
    }

    /**
     * セッション更新日時の取得
     *
     * @return string セッション更新日時
     */
    public function sessionUpdate(): string
    {
        return $this->readFromSession(self::ASPIT_SESSION_UPDATE);
    }

    /**
     * セッションからの項目の取得（nullチェック付き）
     *
     * @param string $name 項目名
     * @return string 値（nullは空文字列で返却）
     */
    private function readFromSession(string $name): string
    {
        $value = $this->session->read($name);
        if (is_null($value)) {
            return '';
        } else {
            return $value;
        }
    }

    //以下セッター

    /**
     * ログオンユーザIDの設定
     *
     * @param string $value ログオンユーザID
     */
    public function setLogonUserId(string $value)
    {
        $this->session->write(self::ASPIT_USER_ID, $value);
    }

    /**
     * ログオンユーザ名の設定
     *
     * @param string $value ログオンユーザ名
     */
    public function setLogonUserName(string $value)
    {
        $this->session->write(self::ASPIT_USER_NAME, $value);
    }

    /**
     * ログオン利用者区分の設定
     *
     * @param string $value ログオン利用者区分
     */
    public function setLogonUserType(string $value)
    {
        $this->session->write(self::ASPIT_USER_TYPE, $value);
    }

    /**
     * ログオン企業CDの設定
     *
     * @param string $value ログオン企業CD
     */
    public function setLogonComCode(string $value)
    {
        $this->session->write(self::ASPIT_COM_CODE, $value);
    }

    /**
     * ログオン企業名称の設定
     *
     * @param string $value ログオン企業名称
     */
    public function setLogonComName(string $value)
    {
        $this->session->write(self::ASPIT_COM_NAME, $value);
    }

    /**
     * ログオン店舗CDの設定
     *
     * @param string $value ログオン店舗CD
     */
    public function setLogonBrcCode(string $value)
    {
        $this->session->write(self::ASPIT_BRC_CODE, $value);
    }

    /**
     * ログオン店舗名称の設定
     *
     * @param string $value ログオン店舗名称
     */
    public function setLogonBrcName(string $value)
    {
        $this->session->write(self::ASPIT_BRC_NAME, $value);
    }

    /**
     * デバイス番号の設定
     *
     * @param string $value デバイス番号
     */
    public function setDeviceNumber(string $value)
    {
        $this->session->write(self::ASPIT_DEVICE_NUMBER, $value);
    }

    /**
     * 管理者ユーザIDの設定
     *
     * @param string $value 管理者ユーザID
     */
    public function setAdminUserId(string $value)
    {
        $this->session->write(self::ADMIN_USER_ID, $value);
    }

    /**
     * 管理者ユーザ名の設定
     *
     * @param string $value 管理者ユーザ名
     */
    public function setAdminUserName(string $value)
    {
        $this->session->write(self::ADMIN_USER_NAME, $value);
    }

    /**
     * 管理者利用者区分の設定
     *
     * @param string $value 管理者利用者区分
     */
    public function setAdminUserType(string $value)
    {
        $this->session->write(self::ADMIN_USER_TYPE, $value);
    }

    /**
     * 管理者企業CDの設定
     *
     * @param string $value 管理者企業CD
     */
    public function setAdminComCode(string $value)
    {
        $this->session->write(self::ADMIN_COM_CODE, $value);
    }

    /**
     * 管理者企業名称の設定
     *
     * @param string $value 管理者企業名称
     */
    public function setAdminComName(string $value)
    {
        $this->session->write(self::ADMIN_COM_NAME, $value);
    }

    /**
     * 管理者店舗CDの設定
     *
     * @param string $value 管理者店舗CD
     */
    public function setAdminBrcCode(string $value)
    {
        $this->session->write(self::ADMIN_BRC_CODE, $value);
    }

    /**
     * 管理者店舗名称の設定
     *
     * @param string $value 管理者店舗名称
     */
    public function setAdminBrcName(string $value)
    {
        $this->session->write(self::ADMIN_BRC_NAME, $value);
    }

    /**
     * 作業ユーザ利用者区分の設定
     *
     * @param string $value 作業ユーザ利用者区分
     */
    public function setWorkUserType(string $value)
    {
        $this->session->write(self::WORK_USER_TYPE, $value);
    }

    /**
     * 作業ユーザ企業CDの設定
     *
     * @param string $value 作業ユーザ企業CD
     */
    public function setWorkComCode(string $value)
    {
        $this->session->write(self::WORK_COM_CODE, $value);
    }

    /**
     * 作業ユーザ企業名称の設定
     *
     * @param string $value 作業ユーザ企業名称
     */
    public function setWorkComName(string $value)
    {
        $this->session->write(self::WORK_COM_NAME, $value);
    }

    /**
     * 作業ユーザ店舗CDの設定
     *
     * @param string $value 作業ユーザ店舗CD
     */
    public function setWorkBrcCode(string $value)
    {
        $this->session->write(self::WORK_BRC_CODE, $value);
    }

    /**
     * 作業ユーザ店舗名称の設定
     *
     * @param string $value 作業ユーザ店舗名称
     */
    public function setWorkBrcName(string $value)
    {
        $this->session->write(self::WORK_BRC_NAME, $value);
    }

    /**
     * MenuIdの設定
     *
     * @param string $value MenuId
     */
    public function setMenuId(string $value)
    {
        $this->session->write(self::ASPIT_MENU_ID, $value);
    }

    /**
     * SSOLogonIDの設定
     *
     * @param string $value SSOLogonID
     */
    public function setSSOLogonID(string $value)
    {
        $this->session->write(self::ASPIT_SSO_LOGON_ID, $value);
    }

    /**
     * セッション更新日時の設定
     *
     * @param string $value セッション更新日時
     */
    public function setSessionUpdate(string $value)
    {
        $this->session->write(self::ASPIT_SESSION_UPDATE, $value);
    }

    /**
     * 「use DeviceTrait」用。
     *
     * @return AspitSession セッションオブジェクト。
     */
    public function getAspitSession(): AspitSession
    {
        return $this;
    }

    //isPc()とisSmartphone()とisTablet()とeqDeviceType()を追加
    use DeviceTrait;
}
