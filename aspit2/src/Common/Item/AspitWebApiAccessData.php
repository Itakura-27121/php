<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item;

//インポート

/**
 * WebAPIで、アクセスAPIユーザ情報を保持するクラス。
 *
 * AspitSessionの代用として扱う部分もあるが、完全なAspitSessionのつもりで使うと動作時エラーとなる想定。
 *
 * @category Item
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class AspitWebApiAccessData extends AspitSession
{
    //region privateフィールド
    /** @var array アクセスAPIユーザデータ */
    private $_accessData = [
        'アクセストークン' => '',
        'クライアントID'   => '',
        '利用者区分'       => '',
        'APIユーザID'      => '',
        'ComCode'          => '',
        'FcMode'           => '',
    ];
    //endregion

    //region コンストラクタ
    /**
     * コンストラクタ。
     */
    public function __construct()
    {
        parent::__construct(null);
    }
    //endregion

    //region メソッド
    /**
     * アクセスAPIユーザデータの設定処理。
     *
     * @param array $accessData アクセスAPIユーザデータ
     */
    public function setAccessData(array $accessData)
    {
        $this->_accessData = $accessData + [
                'アクセストークン' => '',
                'クライアントID'   => '',
                '利用者区分'       => '',
                'APIユーザID'      => '',
                'ComCode'          => '',
                'FcMode'           => '',
            ];
    }

    /**
     * アクセストークンを取得。
     *
     * @return string アクセストークン
     */
    public function accessToken(): string
    {
        return $this->_accessData['アクセストークン'];
    }

    /**
     * クライアントIDを取得。
     *
     * @return string クライアントID
     */
    public function clientId(): string
    {
        return $this->_accessData['クライアントID'];
    }

    /**
     * 利用者区分を取得。
     *
     * @return string 利用者区分
     */
    public function userType(): string
    {
        return $this->_accessData['利用者区分'];
    }

    /**
     * APIユーザIDを取得。
     *
     * @return string APIユーザID
     */
    public function apiUserId(): string
    {
        return $this->_accessData['APIユーザID'];
    }

    /**
     * ComCodeを取得。
     *
     * 基本的に企業CD。
     *
     * @return string ComCode
     */
    public function comCode(): string
    {
        return $this->_accessData['ComCode'];
    }

    /**
     * FcModeを取得。
     *
     * @return string FcMode
     */
    public function fcMode(): string
    {
        return $this->_accessData['FcMode'];
    }
    //endregion


    //region AspitSessionで定義されている中で、AspitStatement->insertLErrorInfoF()にて使われる想定のメソッド群
    /**
     * ログオン企業CDの取得
     *
     * @return string ログオン企業CDの代わりにAPIユーザComCode
     */
    public function logonComCode(): string
    {
        return $this->comCode();
    }

    /**
     * ログオンユーザIDの取得
     *
     * @return string ログオンユーザIDの代わりに、APIユーザIDの先頭8文字
     */
    public function logonUserId(): string
    {
        return substr($this->apiUserId(), 0, 8);
    }

    /**
     * ログオン利用者区分の取得。
     *
     * @return string ログオン利用者区分の代わりに、APIユーザ利用者区分
     */
    public function logonUserType(): string
    {
        return $this->userType();
    }

    /**
     * 管理者ユーザIDの取得
     *
     * @return string 管理者ユーザIDの代わりに、APIユーザIDの先頭8文字
     */
    public function adminUserId(): string
    {
        return substr($this->apiUserId(), 0, 8);
    }

    /**
     * AspitIDの取得。
     *
     * @return string AspitIDの代わりに、クライアントIDの先頭20文字
     */
    public function aspitId(): string
    {
        return substr($this->clientId(), 0, 20);
    }

    /**
     * 作業ユーザ利用者区分の取得。
     *
     * @return string 作業ユーザ利用者区分
     */
    public function workUserType(): string
    {
        return $this->userType();
    }

    /**
     * 作業ユーザ企業CDの取得。
     *
     * @return string 作業ユーザ企業CDの代わりにAPIユーザComCode
     */
    public function workComCode(): string
    {
        return $this->comCode();
    }

    /**
     * 作業ユーザ店舗CDの取得。
     *
     * @return string 作業ユーザ店舗CDの代わりに固定値''
     */
    public function workBrcCode(): string
    {
        return '';
    }

    //endregion


    //region AspitSessionで定義されている使わない想定のメソッド群
    /**
     * 使わない想定。
     *
     * @param string $name キー名
     * @return string 空文字固定
     */
    public function read(string $name): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @param string $name  キー名
     * @param string $value 値
     */
    public function write(string $name, string $value)
    {
    }

    /**
     * 使わない想定。
     *
     * @param array  $logonInfo     ログオン情報。
     * @param string $sessionUpdate セッション更新日時
     */
    public function writeByLogonTable(array $logonInfo, string $sessionUpdate)
    {
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function logonUserName(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function logonComName(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function logonBrcCode(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function logonBrcName(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function deviceNumber(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function adminUserName(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function adminUserType(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function adminComCode(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function adminComName(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function adminBrcCode(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function adminBrcName(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function workComName(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function workBrcName(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function menuId(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function ssoLogonID(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     *
     * @return string ''
     */
    public function sessionUpdate(): string
    {
        return '';
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setLogonUserId(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setLogonUserName(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setLogonUserType(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setLogonComCode(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setLogonComName(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setLogonBrcCode(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setLogonBrcName(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setDeviceNumber(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setAdminUserId(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setAdminUserName(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setAdminUserType(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setAdminComCode(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setAdminComName(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setAdminBrcCode(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setAdminBrcName(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setWorkUserType(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setWorkComCode(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setWorkComName(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setWorkBrcCode(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setWorkBrcName(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setMenuId(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setSSOLogonID(string $value)
    {
    }

    /**
     * 使わない想定。
     * @param string $value
     */
    public function setSessionUpdate(string $value)
    {
    }

    /**
     * 使わない想定。
     *
     * @return AspitSession セッションオブジェクト。
     */
    public function getAspitSession(): AspitSession
    {
        return $this;
    }

    /**
     * 使わない想定。
     *
     * @return bool false
     */
    public function isPc(): bool
    {
        return false;
    }

    /**
     * 使わない想定。
     *
     * @return bool false
     */
    public function isSmartphone(): bool
    {
        return false;
    }

    /**
     * 使わない想定。
     *
     * @return bool false
     */
    public function isTablet(): bool
    {
        return false;
    }

    /**
     * 使わない想定。
     *
     * @param int $deviceType
     * @return bool false
     */
    public function eqDeviceType(int $deviceType): bool
    {
        return false;
    }
    //endregion
}
