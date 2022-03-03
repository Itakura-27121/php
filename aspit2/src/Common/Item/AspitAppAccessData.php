<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item;

//インポート
use App\Common\Enum\UserType;
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Utility\DeviceTrait;

/**
 * モバイルアプリ用APIで、AspitSessionの代用として使用するクラス。
 *
 * @category Item
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 */
class AspitAppAccessData extends AspitSession
{
    //region privateフィールド
    /** @var array アクセスユーザデータ */
    private $_accessData = [
        'アクセストークン'     => '',
        '企業CD'         => '',
        '社員CD'         => '',
        '店舗CD'         => '',
        '部署CD'         => '',
        '社員区分'         => '',
        '企業略称'         => '',
        '社員名称'         => '',
        '店舗名称'         => '',
        '部署名称'         => '',
        'deviceNumber' => '0',
    ];
    //endregion

    /**
     * コンストラクタ。
     */
    public function __construct()
    {
        parent::__construct(null);
    }

    /**
     * アクセスユーザデータの設定処理。
     *
     * @param array $accessData アクセスユーザデータ
     */
    public function setAccessData(array $accessData)
    {
        $this->_accessData = $accessData + [
                'アクセストークン'     => '',
                '企業CD'         => '',
                '社員CD'         => '',
                '表示用社員CD'      => '',
                '店舗CD'         => '',
                '部署CD'         => '',
                '社員区分'         => '',
                '企業略称'         => '',
                '社員名称'         => '',
                '店舗名称'         => '',
                '部署名称'         => '',
                'deviceNumber' => '0',
            ];
    }

    /**
     * アクセストークンを取得
     *
     * @return string アクセストークン
     */
    public function accessToken(): string
    {
        return $this->_accessData['アクセストークン'];
    }

    /**
     * 企業CDを取得
     *
     * @return string 企業CD
     */
    public function kigyoCode(): string
    {
        return $this->_accessData['企業CD'];
    }

    /**
     * 社員CDを取得
     *
     * @return string 社員CD
     */
    public function employeeCode(): string
    {
        return $this->_accessData['社員CD'];
    }

    /**
     * 店舗CDを取得
     *
     * @return string 店舗CD
     */
    public function tenpoCode(): string
    {
        return $this->_accessData['店舗CD'];
    }

    /**
     * 部署CDを取得
     *
     * @return string 部署CD
     */
    public function bushoCode(): string
    {
        return $this->_accessData['部署CD'];
    }

    /**
     * 社員区分を取得
     *
     * @return string 社員区分
     */
    public function shainKubun(): string
    {
        return $this->_accessData['社員区分'];
    }

    /**
     * 社員か否かを取得
     *
     * @return bool 社員の場合true
     */
    public function isShain(): bool
    {
        return ($this->shainKubun() === ShainMaster::SHAIN_KUBUN_SHAIN);
    }

    /**
     * パートか否かを取得
     *
     * @return bool パートの場合true
     */
    public function isPart(): bool
    {
        return ($this->shainKubun() === ShainMaster::SHAIN_KUBUN_PART);
    }

    /**
     * アルバイトか否かを取得
     *
     * @return bool アルバイトの場合true
     */
    public function isArbeit(): bool
    {
        return ($this->shainKubun() === ShainMaster::SHAIN_KUBUN_ARBEIT);
    }

    /**
     * 企業略称を取得
     *
     * @return string 企業略称
     */
    public function kigyoName(): string
    {
        return $this->_accessData['企業略称'];
    }

    /**
     * 社員名称を取得
     *
     * @return string 社員名称
     */
    public function employeeName(): string
    {
        return $this->_accessData['社員名称'];
    }

    /**
     * 店舗名称を取得
     *
     * @return string 店舗名称
     */
    public function tenpoName(): string
    {
        return $this->_accessData['店舗名称'];
    }

    /**
     * 部署名称を取得
     *
     * @return string 部署名称
     */
    public function bushoName(): string
    {
        return $this->_accessData['部署名称'];
    }

    /**
     * 固定で空文字を返却する。
     *
     * @param string $name キー名
     * @return string 空文字固定
     */
    public function read(string $name): string
    {
        return '';
    }

    /**
     * 何もしない。
     *
     * @param string $name  キー名
     * @param string $value 値
     */
    public function write(string $name, string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param array  $logonInfo     ログオン情報。
     * @param string $sessionUpdate セッション更新日時
     */
    public function writeByLogonTable(array $logonInfo, string $sessionUpdate)
    {
    }

    /**
     * AspitIDの代用文字列を取得
     *
     * @return string AspitID
     */
    public function aspitId(): string
    {
        return $this->accessToken();
    }

    /**
     * ログオンユーザIDの取得
     *
     * @return string ログオンユーザID
     */
    public function logonUserId(): string
    {
        return $this->employeeCode();
    }

    /**
     * ログオンユーザ名の取得
     *
     * @return string ログオンユーザ名
     */
    public function logonUserName(): string
    {
        return $this->employeeName();
    }

    /**
     * ログオン利用者区分の取得
     *
     * @return string ログオン利用者区分
     */
    public function logonUserType(): string
    {
        return UserType::TENPO;
    }

    /**
     * ログオン企業CDの取得
     *
     * @return string ログオン企業CD
     */
    public function logonComCode(): string
    {
        return $this->kigyoCode();
    }

    /**
     * ログオン企業名称の取得
     *
     * @return string ログオン企業名称
     */
    public function logonComName(): string
    {
        return $this->kigyoName();
    }

    /**
     * ログオン店舗CDの取得
     *
     * @return string ログオン店舗CD
     */
    public function logonBrcCode(): string
    {
        return $this->tenpoCode();
    }

    /**
     * ログオン店舗名称の取得
     *
     * @return string ログオン店舗名称
     */
    public function logonBrcName(): string
    {
        return $this->tenpoName();
    }

    /**
     * デバイス番号の取得
     *
     * @return string デバイス番号
     * @deprecated 共通部品用の為、個別画面では使用禁止です。Controller->isPc()等を使用してください。
     */
    public function deviceNumber(): string
    {
        return $this->_accessData['deviceNumber'];
    }

    /**
     * ログオンユーザIDの取得
     *
     * @return string ログオンユーザID
     */
    public function adminUserId(): string
    {
        return self::logonUserId();
    }

    /**
     * ログオンユーザ名の取得
     *
     * @return string ログオンユーザ名
     */
    public function adminUserName(): string
    {
        return self::logonUserName();
    }

    /**
     * ログオン利用者区分の取得
     *
     * @return string ログオン利用者区分
     */
    public function adminUserType(): string
    {
        return self::logonUserType();
    }

    /**
     * ログオン企業CDの取得
     *
     * @return string ログオン企業CD
     */
    public function adminComCode(): string
    {
        return self::logonComCode();
    }

    /**
     * ログオン企業名称の取得
     *
     * @return string ログオン企業名称
     */
    public function adminComName(): string
    {
        return self::logonComName();
    }

    /**
     * ログオン店舗CDの取得
     *
     * @return string ログオン店舗CD
     */
    public function adminBrcCode(): string
    {
        return self::logonBrcCode();
    }

    /**
     * ログオン店舗名称の取得
     *
     * @return string ログオン店舗名称
     */
    public function adminBrcName(): string
    {
        return self::logonBrcName();
    }

    /**
     * ログオン利用者区分の取得
     *
     * @return string ログオン利用者区分
     */
    public function workUserType(): string
    {
        return self::logonUserType();
    }

    /**
     * ログオン企業CDの取得
     *
     * @return string ログオン企業CD
     */
    public function workComCode(): string
    {
        return self::logonComCode();
    }

    /**
     * ログオン企業名称の取得
     *
     * @return string ログオン企業名称
     */
    public function workComName(): string
    {
        return self::logonComName();
    }

    /**
     * ログオン店舗CDの取得
     *
     * @return string ログオン店舗CD
     */
    public function workBrcCode(): string
    {
        return self::logonBrcCode();
    }

    /**
     * ログオン店舗名称の取得
     *
     * @return string ログオン店舗名称
     */
    public function workBrcName(): string
    {
        return self::logonBrcName();
    }

    /**
     * 固定で空文字を返却する。
     *
     * @return string 空文字固定
     */
    public function menuId(): string
    {
        return '';
    }

    /**
     * 固定で空文字を返却する。
     *
     * @return string 空文字固定
     */
    public function ssoLogonID(): string
    {
        return '';
    }

    /**
     * 固定で空文字を返却する。
     *
     * @return string セッション更新日時
     */
    public function sessionUpdate(): string
    {
        return '';
    }

    /**
     * 何もしない。
     *
     * @param string $value ログオンユーザID
     */
    public function setLogonUserId(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value ログオンユーザ名
     */
    public function setLogonUserName(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value ログオン利用者区分
     */
    public function setLogonUserType(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value ログオン企業CD
     */
    public function setLogonComCode(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value ログオン企業名称
     */
    public function setLogonComName(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value ログオン店舗CD
     */
    public function setLogonBrcCode(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value ログオン店舗名称
     */
    public function setLogonBrcName(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value デバイス番号
     */
    public function setDeviceNumber(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 管理者ユーザID
     */
    public function setAdminUserId(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 管理者ユーザ名
     */
    public function setAdminUserName(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 管理者利用者区分
     */
    public function setAdminUserType(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 管理者企業CD
     */
    public function setAdminComCode(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 管理者企業名称
     */
    public function setAdminComName(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 管理者店舗CD
     */
    public function setAdminBrcCode(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 管理者店舗名称
     */
    public function setAdminBrcName(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 作業ユーザ利用者区分
     */
    public function setWorkUserType(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 作業ユーザ企業CD
     */
    public function setWorkComCode(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 作業ユーザ企業名称
     */
    public function setWorkComName(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 作業ユーザ店舗CD
     */
    public function setWorkBrcCode(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value 作業ユーザ店舗名称
     */
    public function setWorkBrcName(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value MenuId
     */
    public function setMenuId(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value SSOLogonID
     */
    public function setSSOLogonID(string $value)
    {
    }

    /**
     * 何もしない。
     *
     * @param string $value セッション更新日時
     */
    public function setSessionUpdate(string $value)
    {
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
