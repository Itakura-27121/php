<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Component;

//インポート
use App\Common\Dao\AspitAuthDao;
use App\Common\Dao\TermOfServiceDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\SessionTimeoutException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Exception\UnusableDeviceException;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Common\Utility\BookmarkEncoder;
use App\Controller\Api\AuthController;
use App\Controller\BaseAspitController;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\TermOfServiceController;
use Cake\Controller\Component;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;
use Cake\Routing\Router;
use Exception;


/**
 * Aspit独自のログオン認証用コンポーネント。
 *
 * @category Component
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.10  No.17_081 新サーバー移行作業 (s-823) メニュー定義の存在チェックにFCModeの考慮を追加。 by 吉村
 * @version  Rev 18.4.12  No.17_081 新サーバー移行作業 (s-823) CXD NEXTシステムのログオン対応で「ssoFromCxdNext()」などを追加 by 吉村
 * @version  Rev 18.4.27  'index'という文字列を含む呼び出しの場合以外は画面利用可否チェックを行わないように修正 by 吉村
 * @version  Rev 18.6.20  No.18_014 ポータル機能強化・ユーザログオンの実装 by 吉村
 * @version  Rev 18.8.8   No.17_001 勤怠大改修PJ_1次（s-682） 制限ログオンチェック処理・制限ログオフ処理の追加、setSessionValue()に「制限ログオンレコードの削除」を追加。 by 吉村
 * @version  Rev 18.10.16 No.17_088 勤怠大改修PJ_2次（s-682） 制限ログオン処理用の restrictedLogon() を追加。 by 吉村
 * @version  Rev 18.10.16 No.17_088 勤怠大改修PJ_2次（s-682） 画面使用権限チェック用のvalidateTenpoPassAuthorized()、authorizeTenpoPass()の追加。2018.10.16時点ではチェック処理を無効化してある by 吉村
 * @version  Rev 18.11.28 No.17_088 勤怠大改修PJ_2次（s-682） 画面使用権限チェックvalidateTenpoPassAuthorized()の実装 by 吉村
 * @version  Rev 20.4.16  No.31 【インテック様案件】ユーザスイッチング機能の開発支援(s-972) ユーザ切り替え処理switchUser()の実装 by 川村
 * @version  Rev 20.8.12  No.33 【インテック様案件】メニュー刷新に伴うリダイレクト処理追加（s-982） by 鈴木
 * @version  Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 吉村
 * @version  Rev 23.9.2   V2A9-1013 商品情報検索 ユーザ判定仕様の変更（s-1313） by 村山
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
class AspitAuthComponent extends Component
{
    //region 定数（クッキーのキー）
    /** クッキーのキー・AspitID */
    const COOKIE_ASPIT_ID = 'AspitID';
    /** クッキーのキー・ログオンページタイプ */
    const COOKIE_LOGON_PAGE_TYPE = 'LogonPageType';
    /** クッキーのキー・メニューID */
    const COOKIE_MENU_ID = 'MenuId';
    /** クッキーのキー・セッション更新日時 */
    const COOKIE_SESSION_UPDATE = 'SessionUpdate';
    //endregion

    //region 定数（クッキーに設定する値）
    /** メンテナンス中 */
    const MAINTENANCE = '__MAINTENANCE__';
    /** ログオンＮＧ */
    const PASSWORD_CHECK_NG = '__PASSWORD_CHECK_NG__';
    /** 個別マスタデータ無しＮＧ */
    const MASTER_NO_DATA_NG = '__MASTER_NO_DATA_NG__';
    /** 専用ＵＲＬへ */
    const URL_CHECK_NG = '__URL_CHECK_NG__';
    /** IPアドレスＮＧ */
    const ADDRESS_CHECK_NG = '__ADDRESS_CHECK_NG__';
    /** 証明証ＮＧ */
    const CERTIFICATE_CHECK_NG = '__CERTIFICATE_CHECK_NG__';
    /** CXD NEXTのユーザデータ無し */
    const CXD_NEXT_USER_NOT_FOUND = '__CXD_NEXT_USER_NOT_FOUND__';
    /** CXD NEXTのユーザ特定不可 */
    const CXD_NEXT_USER_NOT_SPECIFY = '__CXD_NEXT_USER_NOT_SPECIFY__';
    /** エラー発生 */
    const ERROR = '__ERROR__';
    //endregion

    //region 定数（ユーザログオンのエラーコード）
    /** ユーザログオンのエラーコード・データベースエラー */
    const USER_LOGON_CODE_DATABASE_ERROR = 1;
    /** ユーザログオンのエラーコード・入力値不正 */
    const USER_LOGON_CODE_INVALID_VALUE = 2;
    /** ユーザログオンのエラーコード・ASPIT管理者ＮＧ */
    const USER_LOGON_CODE_ASPIT_USER = 3;
    //endregion

    //region 定数（画面使用権限チェック用のセッションのキー）
    /** セッションのキー・画面使用権限チェック不要フラグ */
    private const TENPO_PASS_UNNECESSARY = 'AspitAuth.tenpoPass.unnecessary';
    /** セッションのキー・画面使用権限チェック状態 */
    private const TENPO_PASS_AUTHORIZED = 'AspitAuth.tenpoPass.authorized';
    //endregion

    /** @var string コンポーネント名。 */
    public $name = 'AspitAuth';

    //region privateフィールド
    /** @var boolean ログオンチェック無効化フラグ。 */
    private $_disableLogonValidator = FALSE;
    /** @var boolean ＰＣ利用不可フラグ。 */
    private $_disablePc = FALSE;
    /** @var boolean タブレット利用不可フラグ。 */
    private $_disableTablet = FALSE;
    /** @var boolean スマートフォン利用不可フラグ。 */
    private $_disableSmartphone = FALSE;
    /** @var boolean 画面利用可否チェック無効化フラグ。 */
    private $_disableAuthorizeValidator = FALSE;
    /** @var string 制限ログオンキー。（通常は空文字・制限ログオンなし） */
    private $_restrictedLogonKey = '';
    //endregion

    //region メソッド（ログオンチェック処理関連）
    /**
     * ログオンチェック＆画面利用可否チェックを行う。
     *
     * @param Event $event Event instance.
     * @return Response|null
     */
    public function startup(Event $event): ?Response
    {
        /* @var BaseAspitController $controller */
        $controller = $event->getSubject();
        $logonPageType = $controller->Cookie->read($controller->AspitAuth::COOKIE_LOGON_PAGE_TYPE);
        if (!$logonPageType) {
            $logonPageType = AspitPath::NORMAL;
        }
        if (!$this->_disableLogonValidator) {
            //ログオンチェック
            if (!$this->validateLogon($controller)) {
                if ($controller->request->getQuery('ku')) {
                    //簡単ログオン用ブックマークからの遷移時
                    $controller->set('kuValue', $controller->request->getQuery('ku'));
                    $controller->set('strPath', '{PHP_BASE}' . Router::url(['_base' => false]));
                    return $controller->render('/Api/Auth/redirect_for_simpleLogon');
                }
                //未ログオン
                return $this->getResponseForNoLogonError($controller, $logonPageType);
            }
            //デバイス使用可否判定処理
            $this->validateDevice($controller);
        }
        if ($this->_restrictedLogonKey) {
            //制限ログオンチェック
            if (!$this->validateRestrictedLogon($controller)) {
                //未ログオン
                return $this->getResponseForNoLogonError($controller, $logonPageType);
            }
            //デバイス使用可否判定処理
            $this->validateDevice($controller);
        }
        if (!$this->_disableAuthorizeValidator) {
            /* @noinspection PhpUndefinedFieldInspection マジックメソッド */
            $action = $controller->request->action;
            if (strContains($action, 'index')) {
                //画面利用可否チェック
                if (!$this->validateAuthorized($controller)) {
                    if ($controller->isPopup()) {
                        throw new UnauthorizedAccessException('');
                    } else {
                        throw new UnauthorizedAccessException(AspitPath::getMenuUrl($controller->getAspitSession()->workUserType()));
                    }
                }
            }
        }
        if (!$this->_disableAuthorizeValidator) {
            //画面使用権限チェック
            $menuAuthorizeResult = $this->validateTenpoPassAuthorized($controller);
            if ($menuAuthorizeResult) {
                return $menuAuthorizeResult;
            }
        }
        if ((strContains($controller->referer(), 'tmfk70')) && (strpos(strtolower($controller->request->getRequestTarget()), '/portal/top') !== 0)) {
            //簡単ログオン設定画面からの遷移時 → お気に入り追加用画面の表示
            $browserTitle = $controller->getBrowserTitle();
            $controller->set('browserTitle', $browserTitle);
            $controller->viewBuilder()->setClassName('AspitFood');
            return $controller->render('/Api/Auth/bookmarkRequest_for_simpleLogon');
        }
        return NULL;
    }

    /**
     * ログオンチェック処理。
     *
     * @param BaseAspitController $controller コントローラー
     * @return bool ログオンＮＧの場合false
     */
    private function validateLogon(BaseAspitController $controller): bool
    {
        $aspitSession = new AspitSession($controller->request->getSession());

        //・ドメインクッキーからAspitID取得
        $aspitID = $controller->Cookie->read(self::COOKIE_ASPIT_ID);
        $sessionUpdate = $controller->Cookie->read(self::COOKIE_SESSION_UPDATE);
        $menuId = $controller->Cookie->read(self::COOKIE_MENU_ID);
        if (!($aspitID) || strlen($aspitID) !== 60) {
            //AspitID取得失敗 or 不正 → 未ログオン
            return FALSE;
        }
        if (!($sessionUpdate)) {
            //セッション更新日時が不正・未ログオン
            return FALSE;
        }

        try {
            $dao = new AspitAuthDao($controller);

            //・最終アクセス日時の更新
            $ku = $controller->request->getQuery('ku');
            if ($ku) {
                $kuData = BookmarkEncoder::decode($ku);
                $kigyoCode = $kuData['KigyoCD'];
                $userId = $kuData['UserID'];
            } else {
                $kigyoCode = '';
                $userId = '';
            }
            $rowCount = $dao->updateLastAccessTimeLogonTable($aspitID, $kigyoCode, $userId);
            if ($rowCount == 0) {
                //セッションタイムアウト
                return FALSE;
            }

            //・セッションのAspitIDとセッション更新日時確認
            if ($aspitID !== $aspitSession->aspitId() || $sessionUpdate !== $aspitSession->sessionUpdate()) {
                //PHP未ログオン or 再ログオン or セッション更新 の疑い
                //・ログオン情報取得→SESSIONに設定
                try {
                    $logonInfo = $dao->selectLogonInfoByAspitId($aspitID);
                } catch (AspitNoRecordException $e) {
                    //セッションタイムアウト
                    return FALSE;
                }
                $aspitSession->writeByLogonTable($logonInfo, $sessionUpdate);
            }

        } catch (AspitException $e) {
            $controller->getLogger()->error('AspitAuthComponent->validateLogon：ログオンＮＧ：' . $e);
            return FALSE;
        }

        //・メニューIDセッション値 の更新
        if (ctype_digit($menuId)) {
            $aspitSession->setMenuId($menuId);
        }

        //ログオンチェックＯＫ
        return TRUE;
    }

    /**
     * 制限ログオンチェック処理。
     *
     * @param BaseAspitController $controller コントローラー
     * @return bool 制限ログオンＮＧの場合false
     */
    private function validateRestrictedLogon(BaseAspitController $controller): bool
    {
        if ($this->validateRestrictedLogon_restrictedOnly($controller)) {
            //制限ログオンチェック ＯＫ
            return true;
        } else {
            if ($this->validateLogon($controller)) {
                //制限ログオン処理を実施する。
                try {
                    $session = $controller->request->getSession();
                    $aspitSession = new AspitSession($session);
                    $dao = new AspitAuthDao($controller);
                    $sessionUpdate = date_create()->format('YmdHis');

                    //・制限ログオン用AspitID生成＆[Z_ログオン情報_制限]へ登録
                    $restrictedLogonKey = $this->_restrictedLogonKey;
                    $restrictedAspitId = $dao->insertZ_LogonInformation_Restricted($restrictedLogonKey);

                    //・ログオン情報取得→SESSIONに設定
                    $logonInfo = $dao->selectLogonInfoByRestrictedAspitId($restrictedAspitId);
                    $logonInfo['AspitID'] = $aspitSession->aspitId();
                    $aspitSession->writeByLogonTable($logonInfo, $sessionUpdate);
                    $session->write($restrictedLogonKey, $restrictedAspitId);

                    //・ドメインクッキーへの制限ログオン用AspitID登録
                    $controller->getLogger()->debug('AspitAuthComponent->validateRestrictedLogon：$restrictedAspitId：' . $restrictedAspitId);
                    $controller->Cookie->write($restrictedLogonKey, $restrictedAspitId);
                    $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);
                } catch (AspitException $e) {
                    $controller->getLogger()->error('AspitAuthComponent->validateRestrictedLogon：ログオンＮＧ：' . $e);
                    return false;
                }

                //制限ログオンチェック ＯＫ
                return true;
            } else {
                //制限ログオンチェック ＮＧ
                return false;
            }
        }
    }

    /**
     * 制限ログオンチェック処理（制限ログオンの判定処理のみ）。
     *
     * @param BaseAspitController $controller コントローラー
     * @return bool 制限ログオンＮＧの場合false
     */
    private function validateRestrictedLogon_restrictedOnly(BaseAspitController $controller): bool
    {
        $session = $controller->request->getSession();
        $aspitSession = new AspitSession($session);

        //・ドメインクッキーから制限ログオン用AspitID取得
        $restrictedAspitId = $controller->Cookie->read($this->_restrictedLogonKey);
        $sessionUpdate = $controller->Cookie->read(self::COOKIE_SESSION_UPDATE);
        $fromPost = false;

        if (!($restrictedAspitId) || strlen($restrictedAspitId) !== 60) {
            if (in_array(get_class($controller), Configure::read('Aspit.inner.disableControllerCsrfValidator'))) {
                //コントローラークラスがCSRFチェック無効化対象の場合はPOSTパラメータの取得を試みる。
                $restrictedAspitId = $controller->request->getData($this->_restrictedLogonKey);
                $sessionUpdate = $controller->request->getData(self::COOKIE_SESSION_UPDATE);
                $fromPost = true;
            }
        }

        if (!($restrictedAspitId) || strlen($restrictedAspitId) !== 60) {
            //制限ログオン用AspitID取得失敗 or 不正 → 未ログオン
            return FALSE;
        }
        if (!($sessionUpdate)) {
            //セッション更新日時が不正・再ログオン の疑い
            $sessionUpdate = date_create()->format('YmdHis');
        }
        if ($fromPost) {
            //取得したPOSTパラメータでCookie値を書き換える
            $controller->Cookie->write($this->_restrictedLogonKey, $restrictedAspitId);
        }
        try {
            $dao = new AspitAuthDao($controller);

            //・[Z_ログオン情報_制限]の最終アクセス日時の更新
            $rowCount = $dao->updateLastAccessTimeLogonRestrictedTable($restrictedAspitId, $this->_restrictedLogonKey);
            if ($rowCount == 0) {
                //セッションタイムアウト
                return FALSE;
            }

            //・セッションの制限ログオン用AspitIDとセッション更新日時確認
            if ($restrictedAspitId !== $session->read($this->_restrictedLogonKey) || $sessionUpdate !== $aspitSession->sessionUpdate()) {
                //再ログオン の疑い
                //・ログオン情報取得→SESSIONに設定
                try {
                    $logonInfo = $dao->selectLogonInfoByRestrictedAspitId($restrictedAspitId);
                } catch (AspitNoRecordException $e) {
                    //セッションタイムアウト
                    return FALSE;
                }
                $logonInfo['AspitID'] = $aspitSession->aspitId();
                $aspitSession->writeByLogonTable($logonInfo, $sessionUpdate);
                $session->write($this->_restrictedLogonKey, $restrictedAspitId);
                $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);
            }

            //制限ログオンチェック ＯＫ
            return TRUE;
        } catch (AspitException $e) {
            $controller->getLogger()->error('AspitAuthComponent->validateRestrictedLogon：制限ログオンＮＧ：' . $e);
            return FALSE;
        }
    }

    /**
     * 未ログオンエラー時処理。
     *
     * @param BaseAspitController $controller    コントローラー
     * @param string              $logonPageType ログオンページタイプ（'0':通常、'1':トーホーフードサービス（portal_tfs）向け、'2':ポケットフーズ（portal_p）向け）
     * @return Response|null
     */
    private function getResponseForNoLogonError(BaseAspitController $controller, string $logonPageType): ?Response
    {
        if (strpos(strtolower($controller->request->getRequestTarget()), '/portal/top') === 0) {
            return $controller->redirect(AspitPath::getLogonUrl($logonPageType), 302, true);
        } else {
            if ($controller->isPopup()) {
                throw new SessionTimeoutException('');
            } else {
                throw new SessionTimeoutException(AspitPath::getLogonUrl($logonPageType));
            }
        }
    }

    /**
     * デバイス使用可否判定処理。
     *
     * @param BaseAspitController $controller コントローラー
     * @throws UnusableDeviceException デバイス使用不可エラー時
     */
    private function validateDevice(BaseAspitController $controller)
    {
        if (($this->_disablePc && $controller->isPc()) ||
            ($this->_disableTablet && $controller->isTablet()) ||
            ($this->_disableSmartphone && $controller->isSmartphone())) {
            if ($controller->isPopup()) {
                throw new UnusableDeviceException('');
            } else {
                throw new UnusableDeviceException(AspitPath::getMenuUrl($controller->getAspitSession()->workUserType()));
            }
        }
    }

    /**
     * 画面利用可否チェック処理。
     *
     * @param BaseAspitController $controller コントローラー。
     * @return bool 画面利用不可の場合false
     */
    private function validateAuthorized(BaseAspitController $controller): bool
    {
        $aspitSession = new AspitSession($controller->request->getSession());
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者は全画面利用ＯＫ
            return TRUE;
        }
        //FCModeの取得
        $fcMode = FcMode::NORMAL;
        if ($controller instanceof BaseAspitFoodController) {
            $fcMode = $controller->getFCMode();
        }

        try {
            $dao = new AspitAuthDao($controller);
            if (!$dao->selectExistMenuDefinition($fcMode)) {
                //メニュー定義なし
                return FALSE;
            }
        } catch (AspitException $e) {
            $controller->getLogger()->error('LogonController->validateAuthorized：画面利用可否チェックＮＧ：' . $e);
            return FALSE;
        }

        //画面利用ＯＫ
        return TRUE;
    }

    /**
     * 画面使用権限チェック処理。
     *
     * ASP時は実質メニュー使用権限チェックだった。
     *
     * @param BaseAspitController $controller コントローラー。
     * @return Response|null 正常時はNULL
     */
    private function validateTenpoPassAuthorized(BaseAspitController $controller): ?Response
    {
        /* @noinspection PhpUndefinedFieldInspection マジックメソッド */
        $action = $controller->request->action;
        if (!strContains($action, 'index')) {
            //初期表示時以外は対象外
            return NULL;
        }
        $aspitSession = $controller->getAspitSession();
        if ($aspitSession->workUserType() !== UserType::TENPO) {
            //店舗ユーザ以外は対象外
            return NULL;
        }

        $tenpoPassUnnecessary = $controller->request->getSession()->read(self::TENPO_PASS_UNNECESSARY);
        if ($tenpoPassUnnecessary) {
            //画面使用権限チェック不要フラグ：不要
            return NULL;
        }

        $tenpoPassAuthorized = $controller->request->getSession()->read(self::TENPO_PASS_AUTHORIZED);
        if ($tenpoPassAuthorized) {
            //画面使用権限チェック状態：チェック済み
            return NULL;
        }

        try {
            $dao = new AspitAuthDao($controller);
            $info = $dao->selectTenpoPassAuthorizeInfo($controller->getProgramId());
            if ($info['画面使用権限チェック不要フラグ']) {
                //ユーザ単位のレコードなし→画面使用権限チェック不要フラグ：不要
                $controller->request->getSession()->write(self::TENPO_PASS_UNNECESSARY, true);
                return NULL;
            }
            if (!$info['画面使用権限チェック要否']) {
                //ユーザ・画面単位のレコードなし→チェック不要
                return NULL;
            }
        } catch (AspitException $e) {
            $controller->getLogger()->error('AspitAuthComponent->validateTenpoPassAuthorized：画面使用権限チェックＮＧ', $e);
            if ($controller->isPopup()) {
                throw new UnauthorizedAccessException('');
            } else {
                throw new UnauthorizedAccessException(AspitPath::getMenuUrl($aspitSession->workUserType()));
            }
        }

        //ユーザ・画面単位のレコードあり
        // → パスワード入力用画面を表示
        // → パスワード入力用画面向けの変数を準備
        if ($controller->request->is('GET')) {
            $method = 'GET';
            $requestData = $controller->request->getQuery();
        } else {
            $method = 'POST';
            $requestData = $controller->request->getData();
        }
        $menuId = $controller->Cookie->read(self::COOKIE_MENU_ID);
        $tenpo_pass_urlOfBackToMenu = ($menuId === '0' || $menuId) ? AspitPath::getMenuUrl($aspitSession->workUserType()) : '';
        $tenpo_pass_urlOfPortal = AspitPath::getPortalUrl($controller->Cookie->read(self::COOKIE_LOGON_PAGE_TYPE));
        $tenpo_pass_css = 'Food/Api/tenpoPassAuthorized.css';
        $tenpo_pass_js = 'Food/Api/tenpoPassAuthorized.js';
        /** @noinspection PhpDeprecationInspection 共通処理なのでdeviceNumber()参照可 */
        $tenpo_pass_jsParameters = [
            'url'     => [['const' => 'URL_AUTHORIZE_TENPO_PASS', 'controller' => 'auth', 'action' => 'authorizeTenpoPass', 'prefix' => 'api']],
            'number'  => [['const' => 'CLIENT_DEVICE_NUMBER', 'value' => $aspitSession->deviceNumber()]],
            'boolean' => [['const' => 'isDebug', 'value' => Configure::read('debug')]],
        ];
        $controller->set(compact('method', 'requestData', 'tenpo_pass_urlOfBackToMenu', 'tenpo_pass_urlOfPortal', 'tenpo_pass_css', 'tenpo_pass_js', 'tenpo_pass_jsParameters'));
        $controller->viewBuilder()->setClassName('AspitFood');
        return $controller->render('/Api/Auth/tenpoPassAuthorized');
    }
    //endregion

    //region メソッド（コントローラーのinitialize()向け）
    /**
     * ログオンチェックの無効化処理。
     *
     * この処理はコントローラーのinitialize()で呼び出す必要がある。
     */
    public function disableLogonValidator()
    {
        $this->_disableLogonValidator = TRUE;
    }

    /**
     * ＰＣ利用不可化処理。
     *
     * この処理はコントローラーのinitialize()で呼び出す必要がある。
     */
    public function disablePc()
    {
        $this->_disablePc = TRUE;
    }

    /**
     * タブレット利用不可化処理。
     *
     * この処理はコントローラーのinitialize()で呼び出す必要がある。
     */
    public function disableTablet()
    {
        $this->_disableTablet = TRUE;
    }

    /**
     * スマートフォン利用不可化処理。
     *
     * この処理はコントローラーのinitialize()で呼び出す必要がある。
     */
    public function disableSmartphone()
    {
        $this->_disableSmartphone = TRUE;
    }

    /**
     * 画面利用可否チェックの無効化処理。
     *
     * この処理はコントローラーのinitialize()で呼び出す必要がある。
     */
    public function disableAuthorizeValidator()
    {
        $this->_disableAuthorizeValidator = TRUE;
    }

    /**
     * 制限ログオンキーの設定処理。
     *
     * この処理はコントローラーのinitialize()で呼び出す必要がある。
     *
     * @param string $restrictedLogonKey 制限ログオンキー
     */
    public function setRestrictedLogonKey(string $restrictedLogonKey)
    {
        $this->_restrictedLogonKey = $restrictedLogonKey;
    }
    //endregion

    //region メソッド（ログオン処理関連）
    /**
     * ログオン可否判定処理。
     *
     * @param AuthController $controller コントローラー。
     * @return array [bool $testResult(ログオン成否), array $userInfo(ユーザ情報)]
     */
    public function logonTest(AuthController $controller): array
    {
        $logger = $controller->getLogger();
        $dao = new AspitAuthDao($controller);
        $requestData = $controller->request->getData() +
            [
                'logonPageType' => AspitPath::NORMAL
            ];
        $logonRequest = [
            'sessionId' => $controller->request->getSession()->id(),
            'kigyoCode' => '-1',
            'tenpoCode' => '-1',
            'userId'    => $requestData['UserID'],
            'CCODE'     => '',
            'SCODE'     => '',
        ];
        if (isset($requestData['KigyoCD'])) {
            $logonRequest['kigyoCode'] = $requestData['KigyoCD'];
        }

        try {
            //企業CD：数値チェック
            if (!is_numeric($logonRequest['kigyoCode'])) {
                $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::PASSWORD_CHECK_NG);
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [false, null];
            }
            //ユーザID：英数（＋ハイフン）チェック （※本来ユーザIDは英数のみだが、特殊事情でハイフンも許可）
            $userIdForTest = str_replace('-', '', $logonRequest['userId']);
            if (!ctype_alnum($userIdForTest)) {
                $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::PASSWORD_CHECK_NG);
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [false, null];
            }
            //パスワード：英数チェック
            if (!ctype_alnum($requestData['Password'])) {
                $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::PASSWORD_CHECK_NG);
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [false, null];
            }
        } catch (Exception $e) {
            //不正リクエスト
            $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::PASSWORD_CHECK_NG);
            $dao->insertL_LogonFailureHistory($logonRequest);
            return [false, null];
        }
        try {
            //・ユーザ情報取得
            try {
                $userInfo = $dao->selectUserInfoByRequestData($requestData);
                $logonRequest['kigyoCode'] = $userInfo['企業CD'];
                $logonRequest['tenpoCode'] = $userInfo['店舗CD'];
            } catch (AspitNoRecordException $e) {
                //ユーザ情報取得処理に失敗
                $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::PASSWORD_CHECK_NG);
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [false, null];
            }
            if ($requestData['logonPageType'] === AspitPath::PORTAL_P) {
                //ポケットフーズ（portal_p）向け追加チェック
                if (!$dao->selectExistMasterPocketMenu($logonRequest['kigyoCode'], $logonRequest['userId'])) {
                    $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::MASTER_NO_DATA_NG);
                    $dao->insertL_LogonFailureHistory($logonRequest);
                    return [false, null];
                }
            }

            //・専用URLログオンチェック
            if (!$this->validateForUrlCheck($userInfo['urlcheck'])) {
                $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::URL_CHECK_NG);
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [false, null];
            }
            //・パスワードチェック
            if (trim($requestData['Password']) !== trim($userInfo['パスワード'])) {
                $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::PASSWORD_CHECK_NG);
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [false, null];
            }
            $logger->debug('AspitAuthComponent->logonTest：パスワードＯＫ');
            //・IPアドレスチェック
            if (!$this->validateForAddressCheck($userInfo['IPアドレス'])) {
                $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::ADDRESS_CHECK_NG);
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [false, null];
            }
            //・証明証のチェックは廃止（別の方法で事前に実施）
            //・ログオン成功
            return [true, $userInfo];
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->logonTest：ログオン処理失敗：' . $e);
            $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::ERROR);
            $dao->insertL_LogonFailureHistory($logonRequest);
            return [false, null];
        }
    }

    /**
     * SSOログオン処理。
     *
     * @param AuthController $controller コントローラー。
     * @return array 処理結果情報 [string $resultId(結果ID), string $ssoPortalKbn(ポータル使用区分), string $ssoUrl(SSO遷移先URL), array $userInfo(ユーザ情報)]
     */
    public function ssoTest(AuthController $controller): array
    {
        $logger = $controller->getLogger();
        $dao = new AspitAuthDao($controller);
        $requestData = $controller->request->getData();
        $logonRequest = [
            'sessionId' => $controller->request->getSession()->id(),
            'kigyoCode' => $requestData['ssoKigyoCd'],
            'tenpoCode' => '-1',
            'userId'    => $requestData['ssoUserID'],
            'CCODE'     => '',
            'SCODE'     => '',
        ];
        $ssoPortalKbn = '0';
        $ssoUrl = '';
        try {
            //・リクエスト値チェック
            if ($requestData['ssoUserIDHenkan'] !== '0' && $requestData['ssoUserIDHenkan'] !== '1') {
                //ssoUserIDHenkan=0,1以外 は ログオン不可
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [self::ERROR, $ssoPortalKbn, $ssoUrl, []];
            }

            //・SSO使用区分, SSO遷移先URLの取得
            $ssoInfo = $dao->selectSSOInfoByRequestData($requestData);
            if ($ssoInfo['SSO使用区分'] === '0') {
                //SSO使用区分=0 は ログオン不可
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [self::ERROR, $ssoPortalKbn, $ssoUrl, []];
            }
            $ssoUrl = $ssoInfo['SSO遷移先URL'];

            //・ポータル使用区分の取得
            if ($ssoUrl) {
                try {
                    $ssoPortalKbn = $dao->selectSSOPortalKbnByRequestData($requestData);
                } catch (AspitNoRecordException $e) {
                    //取得データ無し
                }
            }
            //・ユーザ情報取得
            try {
                $userInfo = $dao->selectSSOUserInfoByRequestData($requestData);
                $logonRequest['tenpoCode'] = $userInfo['店舗CD'];
                $logger->debug('AspitAuthComponent->sso：ユーザ情報の取得ＯＫ');
            } catch (AspitNoRecordException $e) {
                //ユーザ情報取得処理に失敗
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [self::PASSWORD_CHECK_NG, $ssoPortalKbn, $ssoUrl, []];
            }
            //・専用URLログオンチェック
            if (!$this->validateForUrlCheck($userInfo['urlcheck'])) {
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [self::URL_CHECK_NG, $ssoPortalKbn, $ssoUrl, []];
            }
            //・IPアドレスチェック
            if (!$this->validateForAddressCheck($userInfo['IPアドレス'])) {
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [self::ADDRESS_CHECK_NG, $ssoPortalKbn, $ssoUrl, []];
            }
            //・ログオン処理
            //$this->setSessionValue($controller, $userInfo, $requestData['ssoUserID']);
            //・ログオンＯＫ
            return ['', $ssoPortalKbn, $ssoUrl, $userInfo];
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->sso：SSOログオン処理失敗：' . $e);
            $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::ERROR);
            $dao->insertL_LogonFailureHistory($logonRequest);
            return [self::ERROR, $ssoPortalKbn, $ssoUrl, []];
        }
    }


    /**
     * CXD NEXTのSSOログオン可否判定処理。
     *
     * @param AuthController $controller コントローラー。
     * @return array 処理結果情報 [string $resultId(結果ID), array $userInfo(ユーザ情報)]
     */
    public function ssoFromCxdNextTest(AuthController $controller): array
    {
        $logger = $controller->getLogger();
        $dao = new AspitAuthDao($controller);
        $requestData = $controller->request->getData() +
            [
                'CCODE' => '',
                'SCODE' => '',
            ];
        $logonRequest = [
            'sessionId' => $controller->request->getSession()->id(),
            'kigyoCode' => '-1',
            'tenpoCode' => '-1',
            'userId'    => '',
            'CCODE'     => $requestData['CCODE'],
            'SCODE'     => $requestData['SCODE'],
        ];
        try {
            //・ユーザ情報取得
            $userInfoList = $dao->selectCxdNextUserInfoListByRequestData($requestData);
            if (!$userInfoList) {
                //ユーザ情報取得処理に失敗（レコードなし）
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [self::CXD_NEXT_USER_NOT_FOUND, []];
            }
            if (count($userInfoList) > 1) {
                //ユーザ情報取得処理に失敗（レコード複数）
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [self::CXD_NEXT_USER_NOT_SPECIFY, []];
            }
            $userInfo = $userInfoList[0];
            $logonRequest['kigyoCode'] = $userInfo['企業CD'];
            $logonRequest['tenpoCode'] = $userInfo['店舗CD'];
            $logonRequest['userId'] = $userInfo['ユーザID'];
            $logger->debug('AspitAuthComponent->ssoFromCxdNext：ユーザ情報の取得ＯＫ');

            //・専用URLログオンチェック
            if (!$this->validateForUrlCheck($userInfo['urlcheck'])) {
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [self::URL_CHECK_NG, []];
            }
            //・IPアドレスチェック
            if (!$this->validateForAddressCheck($userInfo['IPアドレス'])) {
                $dao->insertL_LogonFailureHistory($logonRequest);
                return [self::ADDRESS_CHECK_NG, []];
            }
            //・ログオンＯＫ
            return ['', $userInfo];
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->ssoFromCxdNext：CXD NEXT SSOログオン処理失敗：' . $e);
            $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::ERROR);
            $dao->insertL_LogonFailureHistory($logonRequest);
            return [self::ERROR, []];
        }
    }

    /**
     * IPアドレスチェック処理。
     *
     * @param string $ipAddress チェック対象のIPアドレス
     * @return bool チェックOKの場合true
     */
    private function validateForAddressCheck(string $ipAddress): bool
    {
        //IPアドレスが設定されている場合のみチェックする
        if ($ipAddress !== '') {
            if ($ipAddress !== env('HTTP_X_FORWARDED_FOR') && $ipAddress !== env('REMOTE_ADDR')) {
                return false;
            }
        }
        return true;
    }

    /**
     * 専用URLログオンチェック処理。
     *
     * ※三菱専用URLを利用するユーザかどうかのチェック
     *
     * @param string $urlcheck [M_ユーザ].[urlcheck]の値
     * @return bool チェックOKの場合true
     */
    private function validateForUrlCheck(string $urlcheck): bool
    {
        $testValue = '';
        $host = env('HTTP_HOST');
        $urlcheckList = Configure::read('Aspit.url.checkList');
        if (array_key_exists($host, $urlcheckList)) {
            $testValue = $urlcheckList[$host];
        }
        return strcmp($testValue, $urlcheck) === 0;
    }

    /**
     * ログオンセッションの設定。
     *
     * @param AuthController $controller コントローラー
     * @param array          $userInfo   ユーザ情報
     * @param string         $ssoLogonId SSOログオンID
     * @return bool 処理成否
     */
    public function setLogonSession(AuthController $controller, array $userInfo, string $ssoLogonId = ''): bool
    {
        try {
            //・ログオン処理
            $this->setSessionValue($controller, $userInfo, $ssoLogonId);
            return true;
        } catch (AspitException $e) {
            $controller->getLogger()->error('AspitAuthComponent->setLogonSession：ログオン処理失敗：' . $e);
            $controller->Cookie->write(self::COOKIE_ASPIT_ID, self::ERROR);
            (new AspitAuthDao($controller))->insertL_LogonFailureHistory([
                'sessionId' => $controller->request->getSession()->id(),
                'kigyoCode' => '-1',
                'tenpoCode' => '-1',
                'userId'    => $userInfo['ユーザID'],
                'CCODE'     => '',
                'SCODE'     => '',
            ]);
            return false;
        }
    }

    /**
     * ログオン処理（ログオン情報登録＆セッション変数設定＆操作監視履歴登録）
     *
     * @param BaseAspitController $controller コントローラー
     * @param array               $userInfo   ユーザ情報
     * @param string              $ssoLogonId SSOログオンID
     * @throws AspitException エラー発生時はそのまま呼び出し元へ帰す
     */
    private function setSessionValue(BaseAspitController $controller, array $userInfo, string $ssoLogonId)
    {
        $logger = $controller->getLogger();
        $dao = new AspitAuthDao($controller);

        //・デバイス種別の取得
        $clientDeviceNumber = $dao->selectAndGetDeviceNumber(env('HTTP_USER_AGENT'));

        //・AspitID生成＆[Z_ログオン情報]へ登録
        $aspitID = $dao->insertZ_LogonInformation($userInfo, $clientDeviceNumber, $ssoLogonId);

        //・ドメインクッキーへのAspitID登録
        $logger->debug('AspitAuthComponent->logon：$aspitID：' . $aspitID);
        $controller->Cookie->write(self::COOKIE_ASPIT_ID, $aspitID);

        //・[Z_ログオン情報_ASP拡張]へ登録(KokubuGroupTypeのセッション情報保持)
        $requestData = $controller->request->getData() + ['ssoDefaultUrl' => '', 'ssoKokubuGroupType' => ''];
        if ($requestData['ssoDefaultUrl'] === 'sff000/') {
            $dao->insertZ_LogonInformation_ASPExpansion($aspitID, 'KokubuGroupType', $requestData['ssoKokubuGroupType']);
        }

        //・制限ログオンレコードの削除
        $restrictedLogonKeyList = Configure::read('Aspit.inner.restrictedLogonKey');
        foreach ($restrictedLogonKeyList as $restrictedLogonKey) {
            $restrictedAspitId = $controller->Cookie->read($restrictedLogonKey);
            if ($restrictedAspitId) {
                $dao->deleteZ_LogonInformationRestricted($restrictedAspitId);
            }
        }

        //・セッション変数セット
        $session = $controller->request->getSession();
        if ($session->started()) {
            $logger->debug('AspitAuthComponent->logon：$session->destroy() and $session->start()');
            $session->destroy();

        } else {
            $logger->debug('AspitAuthComponent->logon：$session->start()');
        }
        $session->start();
        $menuId = '';
        $sessionUpdate = date_create()->format('YmdHis');
        $session->write([
            AspitSession::ASPIT_ASPIT_ID       => $aspitID,
            AspitSession::ASPIT_USER_ID        => $userInfo['ユーザID'],
            AspitSession::ASPIT_USER_NAME      => $userInfo['ユーザ名'],
            AspitSession::ASPIT_USER_TYPE      => $userInfo['利用者区分'],
            AspitSession::ASPIT_COM_CODE       => $userInfo['企業CD'],
            AspitSession::ASPIT_COM_NAME       => $userInfo['企業名称'],
            AspitSession::ASPIT_BRC_CODE       => $userInfo['店舗CD'],
            AspitSession::ASPIT_BRC_NAME       => $userInfo['店舗名称'],
            AspitSession::ASPIT_DEVICE_NUMBER  => (string)$clientDeviceNumber,
            AspitSession::ADMIN_USER_ID        => '',
            AspitSession::ADMIN_USER_NAME      => '',
            AspitSession::ADMIN_USER_TYPE      => '',
            AspitSession::ADMIN_COM_CODE       => '',
            AspitSession::ADMIN_COM_NAME       => '',
            AspitSession::ADMIN_BRC_CODE       => '',
            AspitSession::ADMIN_BRC_NAME       => '',
            AspitSession::WORK_USER_TYPE       => $userInfo['利用者区分'],
            AspitSession::WORK_COM_CODE        => $userInfo['企業CD'],
            AspitSession::WORK_COM_NAME        => $userInfo['企業名称'],
            AspitSession::WORK_BRC_CODE        => $userInfo['店舗CD'],
            AspitSession::WORK_BRC_NAME        => $userInfo['店舗名称'],
            AspitSession::ASPIT_MENU_ID        => $menuId,
            AspitSession::ASPIT_SSO_LOGON_ID   => $ssoLogonId,
            AspitSession::ASPIT_SESSION_UPDATE => $sessionUpdate,
        ]);
        $logger->debug('AspitAuthComponent->logon：$session：' . var_export($session, TRUE));

        //・ドメインクッキーへのMenuId、SessionUpdate登録
        $logger->debug('AspitAuthComponent->logon：$aspitID：' . $aspitID);
        $controller->Cookie->write(self::COOKIE_MENU_ID, $menuId);
        $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);

        //[WZ_操作監視履歴]登録
        $dao->insertWZ_OperationMonitorHistory($aspitID, $userInfo);
    }

    /**
     * 証明書チェック済みかチェック
     *
     * @param mixed $client_check 証明書チェック済みかどうかのパラメータ
     * @return bool 証明書チェック不要、または証明書チェック済みならばtrue
     */
    public function clientCheck($client_check): bool
    {
        $host = env('HTTP_HOST');
        $urlcheckList = Configure::read('Aspit.url.checkList');
        if (array_key_exists($host, $urlcheckList)) {
            //証明書チェック済みか・・・？
            return boolval($client_check);
        } else {
            //証明書チェック不要
            return true;
        }
    }

    /**
     * 結果IDに応じたメッセージの返却処理。
     *
     * @param string $resultId 結果ID
     * @return string メッセージ
     */
    public function getResultMessage(string $resultId): string
    {
        switch ($resultId) {
            case self::PASSWORD_CHECK_NG:
                return "企業コード・会員様コード・パスワードのいずれかが間違っている為、ログオンに失敗しました。\nログオンし直してください。";
            case self::MASTER_NO_DATA_NG:
                return "マスタに必要なデータがありませんでした(管理者に問い合わせてください)";
            case self::URL_CHECK_NG:
                return "このURLよりログオンすることはできません。専用のURLよりログオンしてください。";
            case self::ADDRESS_CHECK_NG:
                return "ご使用の端末からのログオンは認められておりません。管理者にご確認ください。";
            case self::CERTIFICATE_CHECK_NG:
                return "正しい証明証がインストールされていません。証明書をご確認ください。";
            case self::CXD_NEXT_USER_NOT_FOUND:
                return "CXD NEXTシステムより取得した顧客コード・店舗コードに該当する\nユーザー情報が、アスピットシステム側に存在しません。\n画面から直接ログオン操作を行ってください。";
            case self::CXD_NEXT_USER_NOT_SPECIFY:
                return "CXD NEXTより取得した顧客コード・店舗コードに該当するユーザー情報が\nアスピットシステム側に複数存在するため利用者を特定できません。\n画面から直接ログオン操作を行ってください。";
            case self::ERROR:
                return "システムエラー(管理者に問い合わせてください)";
            default:
                return '';
        }
    }

    /**
     * 制限ログオン処理。
     *
     * 当面はローカルタイムレコーダー用。
     *
     * @param AuthController $controller コントローラー
     * @return string 空文字列（成功時） or エラーメッセージ
     */
    public function restrictedLogon(AuthController $controller): string
    {
        $logger = $controller->getLogger();
        $dao = new AspitAuthDao($controller);
        $session = $controller->request->getSession();
        $requestData = $controller->request->getData() + ['restrictedLogonKey' => '', 'longTimeSession' => '0'];
        $logonRequest = [
            'sessionId' => $session->id(),
            'kigyoCode' => $requestData['KigyoCD'],
            'tenpoCode' => '-1',
            'userId'    => $requestData['UserID'],
            'CCODE'     => '',
            'SCODE'     => '',
        ];
        try {
            //制限ログオンキー：必須チェック
            if (empty($requestData['restrictedLogonKey'])) {
                $dao->insertL_LogonFailureHistory($logonRequest);
                return $this->getResultMessage(self::PASSWORD_CHECK_NG);
            }
            //企業CD：数値チェック
            if (!is_numeric($logonRequest['kigyoCode'])) {
                $dao->insertL_LogonFailureHistory($logonRequest);
                return $this->getResultMessage(self::PASSWORD_CHECK_NG);
            }
            //ユーザID：英数（＋ハイフン）チェック （※本来ユーザIDは英数のみだが、特殊事情でハイフンも許可）
            $userIdForTest = str_replace('-', '', $logonRequest['userId']);
            if (!ctype_alnum($userIdForTest)) {
                $dao->insertL_LogonFailureHistory($logonRequest);
                return $this->getResultMessage(self::PASSWORD_CHECK_NG);
            }
            //パスワード：英数チェック
            if (!ctype_alnum($requestData['Password'])) {
                $dao->insertL_LogonFailureHistory($logonRequest);
                return $this->getResultMessage(self::PASSWORD_CHECK_NG);
            }
        } catch (Exception $e) {
            //不正リクエスト
            $dao->insertL_LogonFailureHistory($logonRequest);
            return $this->getResultMessage(self::PASSWORD_CHECK_NG);
        }
        try {
            //・ユーザ情報取得
            try {
                $userInfo = $dao->selectUserInfoByRequestData($requestData);
                $logonRequest['kigyoCode'] = $userInfo['企業CD'];
                $logonRequest['tenpoCode'] = $userInfo['店舗CD'];
            } catch (AspitNoRecordException $e) {
                //ユーザ情報取得処理に失敗
                $dao->insertL_LogonFailureHistory($logonRequest);
                return $this->getResultMessage(self::PASSWORD_CHECK_NG);
            }
            //・パスワードチェック
            if (trim($requestData['Password']) !== trim($userInfo['パスワード'])) {
                $dao->insertL_LogonFailureHistory($logonRequest);
                return $this->getResultMessage(self::PASSWORD_CHECK_NG);
            }

            //・制限ログオン用AspitID生成＆[Z_ログオン情報_制限]へ登録
            $restrictedLogonKey = $requestData['restrictedLogonKey'];
            $longTimeSession = $requestData['longTimeSession'];
            $restrictedAspitId = $dao->insertZ_LogonInformation_Restricted_ByUserInfo($restrictedLogonKey, $userInfo, $longTimeSession);

            //ログオン処理
            $this->restrictedLogonLogic($controller, $restrictedLogonKey, $restrictedAspitId);

            //・ログオン成功
            return '';
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->restrictedLogon：ログオンＮＧ：' . $e);
            return $this->getResultMessage(self::ERROR);
        }
    }

    /**
     * 制限ログオンのセッション＆クッキー処理
     *
     * @param AuthController $controller         コントローラー
     * @param string         $restrictedLogonKey 制限ログオンキー
     * @param string         $restrictedAspitId  制限ログオン用AspitID。
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    public function restrictedLogonLogic(AuthController $controller, string $restrictedLogonKey, string $restrictedAspitId): void
    {
        $logger = $controller->getLogger();
        $dao = new AspitAuthDao($controller);
        $session = $controller->request->getSession();

        //・ログオン情報取得→SESSIONに設定
        $logonInfo = $dao->selectLogonInfoByRestrictedAspitId($restrictedAspitId);
        $logonInfo['AspitID'] = $restrictedAspitId;
        $sessionUpdate = date_create()->format('YmdHis');
        $aspitSession = new AspitSession($session);
        $aspitSession->writeByLogonTable($logonInfo, $sessionUpdate);
        $session->write($restrictedLogonKey, $restrictedAspitId);
        $logger->debug('AspitAuthComponent->restrictedLogon：$session：' . var_export($session, TRUE));

        //・ドメインクッキーへの制限ログオン用AspitID登録
        $logger->debug('AspitAuthComponent->restrictedLogon：$restrictedAspitId：' . $restrictedAspitId);
        $controller->Cookie->configKey($restrictedLogonKey, ['expires' => '+20 years', 'path' => '/', 'httpOnly' => TRUE, 'encryption' => FALSE]);
        $controller->Cookie->write($restrictedLogonKey, $restrictedAspitId);
        $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);
    }

    /**
     * 画面使用権限チェックの認証処理。
     *
     * @param AuthController $controller コントローラー。
     * @return string 空文字（認証ＯＫ時）、またはエラーメッセージ。
     */
    public function authorizeTenpoPass(AuthController $controller): string
    {
        try {
            $dao = new AspitAuthDao($controller);
            $password = $dao->selectTenpoPass($controller->getProgramId());
        } catch (AspitNoRecordException $e) {
            $controller->getLogger()->error('AspitAuthComponent->authorizeTenpoPass：画面使用権限チェックの認証処理ＮＧ', $e);
            return "パスワード情報が存在しません。\n管理者に問い合わせてください。";
        } catch (AspitDatabaseException $e) {
            $controller->getLogger()->error('AspitAuthComponent->authorizeTenpoPass：画面使用権限チェックの認証処理ＮＧ', $e);
            return getAspitMessage(CODE_DB_ERROR);
        }

        if (trim($controller->request->getData('password')) === trim($password)) {
            $controller->request->getSession()->write(self::TENPO_PASS_AUTHORIZED, true);
            return '';
        } else {
            return '入力されたパスワードが誤っています。';
        }
    }
    //endregion

    //region メソッド（管理者作業ユーザ変更・ユーザログオン・ユーザログオフ処理関連）
    /**
     * 企業ユーザへの管理者作業ユーザ切替処理。
     *
     * 以下を設定。
     * ・WORK_USER_TYPE：作業ユーザ利用者区分：3(本部) or 4（店舗）
     * ・WORK_COM_CODE ：作業ユーザ企業CD    ：$kigyoCode
     * ・WORK_COM_NAME ：作業ユーザ企業名称  ：$kigyoCode の[M_企業].[企業略称]
     * ・WORK_BRC_CODE ：作業ユーザ店舗CD    ：$tenpoCode or '0'
     * ・WORK_BRC_NAME ：作業ユーザ店舗名称  ：$kigyoCode, $tenpoCode の[M_店舗].[店舗名称] or ''
     *
     * @param BaseAspitController $controller コントローラー。
     * @param string              $kigyoCode  企業CD
     * @param string              $tenpoCode  店舗CD
     * @return array 処理結果情報 ['result' => (bool・成否), 'resultMessage' => (string・結果メッセージ)]
     */
    public function changeWorkUser_Kigyo(BaseAspitController $controller, string $kigyoCode, string $tenpoCode = '0'): array
    {
        $logger = $controller->getLogger();
        try {
            //・店舗CDが空文字時は'0'に置き換え
            if ($tenpoCode === '') {
                $tenpoCode = '0';
            }

            //・ユーザ情報取得
            $dao = new AspitAuthDao($controller);
            try {
                $workUserInfo = $dao->selectWorkUserInfo_Kigyo($kigyoCode, $tenpoCode);
            } catch (AspitNoRecordException $e) {
                //ユーザ情報取得処理に失敗
                $logger->error('AspitAuthComponent->changeWorkUser_Kigyo：企業・店舗の取得に失敗しました：' . $e);
                return ['result' => false, 'resultMessage' => '選択された企業・店舗は利用できません。'];
            }

            //・セッションの値を更新
            $aspitSession = new AspitSession($controller->request->getSession());
            $aspitSession->setWorkUserType($workUserInfo['利用者区分']);
            $aspitSession->setWorkComCode($workUserInfo['企業CD']);
            $aspitSession->setWorkComName($workUserInfo['企業略称']);
            $aspitSession->setWorkBrcCode($workUserInfo['店舗CD']);
            $aspitSession->setWorkBrcName($workUserInfo['店舗名称']);

            //・[Z_ログオン情報]を更新
            $dao->updateSessionValuesLogonTable();

            //・ドメインクッキーとSessionのLogonSessionUpdateTime更新
            $sessionUpdate = date_create()->format('YmdHis');
            $aspitSession->setSessionUpdate($sessionUpdate);
            $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);
            //・企業ユーザへの管理者作業ユーザ切替処理成功
            return ['result' => true, 'resultMessage' => ''];
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->changeWorkUser_Kigyo：企業ユーザへの管理者作業ユーザ切替処理失敗：' . $e);
            return ['result' => false, 'resultMessage' => 'データベースエラー(管理者に問い合わせてください)'];
        }
    }

    /**
     * 仕入先ユーザへの管理者作業ユーザ切替処理。
     *
     * 以下を設定。
     * ・WORK_USER_TYPE：作業ユーザ利用者区分：2(仕入先）
     * ・WORK_COM_CODE ：作業ユーザ企業CD    ：$shiiresakiCode
     * ・WORK_COM_NAME ：作業ユーザ企業名称  ：$shiiresakiCode の[M_仕入先].[仕入先略称]
     * ・WORK_BRC_CODE ：作業ユーザ店舗CD    ：$eigyoshoCode or '0'
     * ・WORK_BRC_NAME ：作業ユーザ店舗名称  ：$shiiresakiCode, $eigyoshoCode の[M_仕入先営業所].[営業所名称] or ''
     *
     * @param BaseAspitController $controller     コントローラー。
     * @param string              $shiiresakiCode 仕入先CD
     * @param string              $eigyoshoCode   営業所CD
     * @return array 処理結果情報 ['result' => (bool・成否), 'resultMessage' => (string・結果メッセージ)]
     */
    public function changeWorkUser_Shiiresaki(BaseAspitController $controller, string $shiiresakiCode, string $eigyoshoCode = '0'): array
    {
        $logger = $controller->getLogger();
        try {
            //・営業所CDが空文字時は'0'に置き換え
            if ($eigyoshoCode === '') {
                $eigyoshoCode = '0';
            }

            //・ユーザ情報取得
            $dao = new AspitAuthDao($controller);
            try {
                $workUserInfo = $dao->selectWorkUserInfo_Shiiresaki($shiiresakiCode, $eigyoshoCode);
            } catch (AspitNoRecordException $e) {
                //ユーザ情報取得処理に失敗
                $logger->error('AspitAuthComponent->changeWorkUser_Kigyo：仕入先・営業所の取得に失敗しました：' . $e);
                return ['result' => false, 'resultMessage' => '選択された仕入先・営業所は利用できません。'];
            }

            //・セッションの値を更新
            $aspitSession = new AspitSession($controller->request->getSession());
            $aspitSession->setWorkUserType(UserType::SHIIRE);
            $aspitSession->setWorkComCode($workUserInfo['仕入先CD']);
            $aspitSession->setWorkComName($workUserInfo['仕入先略称']);
            $aspitSession->setWorkBrcCode($workUserInfo['営業所CD']);
            $aspitSession->setWorkBrcName($workUserInfo['営業所名称']);

            //・[Z_ログオン情報]を更新
            $dao->updateSessionValuesLogonTable();

            //・ドメインクッキーとSessionのLogonSessionUpdateTime更新
            $sessionUpdate = date_create()->format('YmdHis');
            $aspitSession->setSessionUpdate($sessionUpdate);
            $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);
            //・仕入先ユーザへの管理者作業ユーザ切替処理成功
            return ['result' => true, 'resultMessage' => ''];
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->changeWorkUser_Kigyo：仕入先ユーザへの管理者作業ユーザ切替処理失敗：' . $e);
            return ['result' => false, 'resultMessage' => 'データベースエラー(管理者に問い合わせてください)'];
        }
    }

    /**
     * メーカーユーザへの管理者作業ユーザ切替処理。
     *
     * 以下を設定。
     * ・WORK_USER_TYPE：作業ユーザ利用者区分：6(メーカー）
     * ・WORK_COM_CODE ：作業ユーザ企業CD    ：$makerCode
     * ・WORK_COM_NAME ：作業ユーザ企業名称  ：$makerCode の[M_メーカー].[メーカー略称]
     * ・WORK_BRC_CODE ：作業ユーザ店舗CD    ：0
     * ・WORK_BRC_NAME ：作業ユーザ店舗名称  ：''
     *
     * @param BaseAspitController $controller コントローラー。
     * @param string              $makerCode  メーカーCD
     * @return array 処理結果情報 ['result' => (bool・成否), 'resultMessage' => (string・結果メッセージ)]
     */
    public function changeWorkUser_Maker(BaseAspitController $controller, string $makerCode): array
    {
        $logger = $controller->getLogger();
        try {
            //・ユーザ情報取得
            $dao = new AspitAuthDao($controller);
            try {
                $workUserInfo = $dao->selectWorkUserInfo_Maker($makerCode);
            } catch (AspitNoRecordException $e) {
                //ユーザ情報取得処理に失敗
                $logger->error('AspitAuthComponent->changeWorkUser_Kigyo：メーカーの取得に失敗しました：' . $e);
                return ['result' => false, 'resultMessage' => '選択されたメーカーは利用できません。'];
            }

            //・セッションの値を更新
            $aspitSession = new AspitSession($controller->request->getSession());
            $aspitSession->setWorkUserType(UserType::MAKER);
            $aspitSession->setWorkComCode($workUserInfo['ASPITﾒｰｶｰCD']);
            $aspitSession->setWorkComName($workUserInfo['ﾒｰｶｰ略称']);
            $aspitSession->setWorkBrcCode('0');
            $aspitSession->setWorkBrcName('');

            //・[Z_ログオン情報]を更新
            $dao->updateSessionValuesLogonTable();

            //・ドメインクッキーとSessionのLogonSessionUpdateTime更新
            $sessionUpdate = date_create()->format('YmdHis');
            $aspitSession->setSessionUpdate($sessionUpdate);
            $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);
            //・メーカーユーザへの管理者作業ユーザ切替処理成功
            return ['result' => true, 'resultMessage' => ''];
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->changeWorkUser_Maker：メーカーユーザへの管理者作業ユーザ切替処理失敗：' . $e);
            return ['result' => false, 'resultMessage' => 'データベースエラー(管理者に問い合わせてください)'];
        }
    }

    /**
     * 管理者用のユーザログオン処理。
     *
     * 現在の管理者ログオン情報を以下にバックアップ。
     * ・ADMIN_USER_ID  ：管理者ユーザID       ：ASPIT_USER_ID
     * ・ADMIN_USER_NAME：管理者ユーザ名       ：ASPIT_USER_NAME
     * ・ADMIN_USER_TYPE：管理者ユーザ利用者区分：ASPIT_USER_TYPE
     * ・ADMIN_COM_CODE ：管理者ユーザ企業CD   ：ASPIT_COM_CODE
     * ・ADMIN_COM_NAME ：管理者ユーザ企業名称  ：ASPIT_COM_NAME
     * ・ADMIN_BRC_CODE ：管理者ユーザ店舗CD   ：ASPIT_BRC_CODE
     * ・ADMIN_BRC_NAME ：管理者ユーザ店舗名称  ：ASPIT_BRC_NAME
     *
     * $kigyoCode,$userIdより、以下を設定。
     * ・ASPIT_USER_ID  ：ユーザID
     * ・ASPIT_USER_NAME：ユーザ名
     * ・ASPIT_USER_TYPE：利用者区分
     * ・ASPIT_COM_CODE ：企業CD
     * ・ASPIT_COM_NAME ：企業名称
     * ・ASPIT_BRC_CODE ：店舗CD
     * ・ASPIT_BRC_NAME ：店舗名称
     * ・WORK_USER_TYPE：作業ユーザ利用者区分
     * ・WORK_COM_CODE ：作業ユーザ企業CD
     * ・WORK_COM_NAME ：作業ユーザ企業名称
     * ・WORK_BRC_CODE ：作業ユーザ店舗CD
     * ・WORK_BRC_NAME ：作業ユーザ店舗名称
     *
     * @param BaseAspitController $controller コントローラー。
     * @param string              $kigyoCode  企業CD（画面項目名：企業コード）
     * @param string              $userId     ユーザID（画面項目名：会員様コード）
     * @return int エラーコード（0:正常、1:データベースエラー、2:入力値不正、3:ASPIT管理者ＮＧ）
     */
    public function userLogon(BaseAspitController $controller, string $kigyoCode, string $userId): int
    {
        $logger = $controller->getLogger();
        try {
            //企業CD：数値チェック
            if (!is_numeric($kigyoCode)) {
                return self::USER_LOGON_CODE_INVALID_VALUE;
            }
            //ユーザID：英数チェック
            if (!ctype_alnum($userId)) {
                return self::USER_LOGON_CODE_INVALID_VALUE;
            }
            //・ユーザ情報取得
            $dao = new AspitAuthDao($controller);
            try {
                $userInfo = $dao->selectUserInfoByUserIdAndKigyoCode($userId, $kigyoCode);
            } catch (AspitNoRecordException $e) {
                //ユーザ情報取得処理に失敗
                return self::USER_LOGON_CODE_INVALID_VALUE;
            }
            if ($userInfo['利用者区分'] === UserType::ASPIT) {
                //ASPITユーザでのログオンは不可
                return self::USER_LOGON_CODE_ASPIT_USER;
            }

            //・現在の管理者ログオン情報をバックアップ。
            $aspitID = $controller->Cookie->read(self::COOKIE_ASPIT_ID);
            $sessionUpdate = $controller->Cookie->read(self::COOKIE_SESSION_UPDATE);
            $aspitSession = new AspitSession($controller->request->getSession());
            if ($aspitID !== $aspitSession->aspitId() || $sessionUpdate !== $aspitSession->sessionUpdate()) {
                $aspitSession->writeByLogonTable($dao->selectLogonInfoByAspitId($aspitID), $sessionUpdate);
            }
            $aspitSession->setAdminUserId($aspitSession->logonUserId());
            $aspitSession->setAdminUserName($aspitSession->logonUserName());
            $aspitSession->setAdminUserType($aspitSession->logonUserType());
            $aspitSession->setAdminComCode($aspitSession->logonComCode());
            $aspitSession->setAdminComName($aspitSession->logonComName());
            $aspitSession->setAdminBrcCode($aspitSession->logonBrcCode());
            $aspitSession->setAdminBrcName($aspitSession->logonBrcName());

            //・セッションの値を更新
            $aspitSession->setLogonUserId($userInfo['ユーザID']);
            $aspitSession->setLogonUserName($userInfo['ユーザ名']);
            $aspitSession->setLogonUserType($userInfo['利用者区分']);
            $aspitSession->setLogonComCode($userInfo['企業CD']);
            $aspitSession->setLogonComName($userInfo['企業名称']);
            $aspitSession->setLogonBrcCode($userInfo['店舗CD']);
            $aspitSession->setLogonBrcName($userInfo['店舗名称']);
            $aspitSession->setWorkUserType($userInfo['利用者区分']);
            $aspitSession->setWorkComCode($userInfo['企業CD']);
            $aspitSession->setWorkComName($userInfo['企業名称']);
            $aspitSession->setWorkBrcCode($userInfo['店舗CD']);
            $aspitSession->setWorkBrcName($userInfo['店舗名称']);

            //・[Z_ログオン情報]を更新
            $dao->updateSessionValuesLogonTable();

            //・ドメインクッキーとSessionのLogonSessionUpdateTime更新
            $sessionUpdate = date_create()->format('YmdHis');
            $aspitSession->setSessionUpdate($sessionUpdate);
            $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);
            //・ユーザログオン成功
            return CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->userLogon：ユーザログオン処理失敗：' . $e);
            return self::USER_LOGON_CODE_DATABASE_ERROR;
        }
    }

    /**
     * 管理者用のユーザログオフ処理。
     *
     * 管理者ログオン情報のバックアップより、以下を再設定
     * ・ASPIT_USER_ID  ：ユーザID         ：ADMIN_USER_ID
     * ・ASPIT_USER_NAME：ユーザ名         ：ADMIN_USER_NAME
     * ・ASPIT_USER_TYPE：利用者区分       ：ADMIN_USER_TYPE
     * ・ASPIT_COM_CODE ：企業CD           ：ADMIN_COM_CODE
     * ・ASPIT_COM_NAME ：企業名称         ：ADMIN_COM_NAME
     * ・ASPIT_BRC_CODE ：店舗CD           ：ADMIN_BRC_CODE
     * ・ASPIT_BRC_NAME ：店舗名称         ：ADMIN_BRC_NAME
     * ・WORK_USER_TYPE：作業ユーザ利用者区分：ADMIN_USER_TYPE
     * ・WORK_COM_CODE ：作業ユーザ企業CD   ：ADMIN_COM_CODE
     * ・WORK_COM_NAME ：作業ユーザ企業名称  ：ADMIN_COM_NAME
     * ・WORK_BRC_CODE ：作業ユーザ店舗CD   ：ADMIN_BRC_CODE
     * ・WORK_BRC_NAME ：作業ユーザ店舗名称  ：ADMIN_BRC_NAME
     *
     * 以下の管理者ログオン情報のバックアップをクリア
     * ・ADMIN_USER_ID  ：管理者ユーザID
     * ・ADMIN_USER_NAME：管理者ユーザ名
     * ・ADMIN_USER_TYPE：管理者ユーザ利用者区分
     * ・ADMIN_COM_CODE ：管理者ユーザ企業CD
     * ・ADMIN_COM_NAME ：管理者ユーザ企業名称
     * ・ADMIN_BRC_CODE ：管理者ユーザ店舗CD
     * ・ADMIN_BRC_NAME ：管理者ユーザ店舗名称
     *
     * @param BaseAspitController $controller コントローラー。
     * @return int エラーコード（0:正常、1:データベースエラー）
     */
    public function userLogoff(BaseAspitController $controller): int
    {
        $logger = $controller->getLogger();
        try {
            //・更新用の値をバックアップから取得
            $dao = new AspitAuthDao($controller);
            $aspitID = $controller->Cookie->read(self::COOKIE_ASPIT_ID);
            $sessionUpdate = $controller->Cookie->read(self::COOKIE_SESSION_UPDATE);
            $aspitSession = new AspitSession($controller->request->getSession());
            if ($aspitID !== $aspitSession->aspitId() || $sessionUpdate !== $aspitSession->sessionUpdate()) {
                $aspitSession->writeByLogonTable($dao->selectLogonInfoByAspitId($aspitID), $sessionUpdate);
            }
            $adminUserId = $aspitSession->adminUserId();
            $adminUserName = $aspitSession->adminUserName();
            $adminUserType = $aspitSession->adminUserType();
            $adminComCode = $aspitSession->adminComCode();
            $adminComName = $aspitSession->adminComName();
            $adminBrcCode = $aspitSession->adminBrcCode();
            $adminBrcName = $aspitSession->adminBrcName();

            //・セッションの値を更新
            $aspitSession->setLogonUserId($adminUserId);
            $aspitSession->setLogonUserName($adminUserName);
            $aspitSession->setLogonUserType($adminUserType);
            $aspitSession->setLogonComCode($adminComCode);
            $aspitSession->setLogonComName($adminComName);
            $aspitSession->setLogonBrcCode($adminBrcCode);
            $aspitSession->setLogonBrcName($adminBrcName);
            $aspitSession->setWorkUserType($adminUserType);
            $aspitSession->setWorkComCode($adminComCode);
            $aspitSession->setWorkComName($adminComName);
            $aspitSession->setWorkBrcCode($adminBrcCode);
            $aspitSession->setWorkBrcName($adminBrcName);
            $aspitSession->setAdminUserId('');
            $aspitSession->setAdminUserName('');
            $aspitSession->setAdminUserType('');
            $aspitSession->setAdminComCode('');
            $aspitSession->setAdminComName('');
            $aspitSession->setAdminBrcCode('');
            $aspitSession->setAdminBrcName('');

            //・[Z_ログオン情報]を更新
            $dao->updateSessionValuesLogonTable();

            //・ドメインクッキーとSessionのLogonSessionUpdateTime更新
            $sessionUpdate = date_create()->format('YmdHis');
            $aspitSession->setSessionUpdate($sessionUpdate);
            $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);
            //・ユーザログオフ成功
            return CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->userLogoff：ユーザログオフ処理失敗：' . $e);
            return self::USER_LOGON_CODE_DATABASE_ERROR;
        }
    }
    //endregion

    //region メソッド（ユーザ切り替え処理関連）
    /**
     * ユーザ切り替え処理。
     *
     * $kigyoCode,$userIdより、以下を設定。
     * ・ASPIT_USER_ID  ：ユーザID
     * ・ASPIT_USER_NAME：ユーザ名
     * ・ASPIT_USER_TYPE：利用者区分
     * ・ASPIT_COM_CODE ：企業CD
     * ・ASPIT_COM_NAME ：企業名称
     * ・ASPIT_BRC_CODE ：店舗CD
     * ・ASPIT_BRC_NAME ：店舗名称
     * ・WORK_USER_TYPE：作業ユーザ利用者区分
     * ・WORK_COM_CODE ：作業ユーザ企業CD
     * ・WORK_COM_NAME ：作業ユーザ企業名称
     * ・WORK_BRC_CODE ：作業ユーザ店舗CD
     * ・WORK_BRC_NAME ：作業ユーザ店舗名称
     *
     * @param BaseAspitController $controller コントローラー。
     * @param string              $kigyoCode  企業CD（画面項目名：企業コード）
     * @param string              $userId     ユーザID（画面項目名：会員様コード）
     * @return bool 処理結果（True:切り替え成功  False:切り替え失敗）
     */
    public function switchUser(BaseAspitController $controller, string $kigyoCode, string $userId): bool
    {
        $logger = $controller->getLogger();
        try {
            //企業CD：数値チェック
            if (!is_numeric($kigyoCode)) {
                return false;
            }
            //ユーザID：英数チェック
            if (!ctype_alnum($userId)) {
                return false;
            }
            //・ユーザ情報取得
            $dao = new AspitAuthDao($controller);
            try {
                $userInfo = $dao->selectUserInfoByUserIdAndKigyoCode($userId, $kigyoCode);
            } catch (AspitNoRecordException $e) {
                //ユーザ情報取得処理に失敗
                return false;
            }

            $aspitSession = new AspitSession($controller->request->getSession());

            //・ユーザ切り替え開始
            $logger->info("【ユーザ切替】{$aspitSession->aspitId()} ({$aspitSession->logonComCode()},{$aspitSession->logonUserId()})=>($kigyoCode,$userId)");

            //・セッションの値を更新
            $aspitSession->setLogonUserId($userInfo['ユーザID']);
            $aspitSession->setLogonUserName($userInfo['ユーザ名']);
            $aspitSession->setLogonUserType($userInfo['利用者区分']);
            $aspitSession->setLogonComCode($userInfo['企業CD']);
            $aspitSession->setLogonComName($userInfo['企業名称']);
            $aspitSession->setLogonBrcCode($userInfo['店舗CD']);
            $aspitSession->setLogonBrcName($userInfo['店舗名称']);
            $aspitSession->setWorkUserType($userInfo['利用者区分']);
            $aspitSession->setWorkComCode($userInfo['企業CD']);
            $aspitSession->setWorkComName($userInfo['企業名称']);
            $aspitSession->setWorkBrcCode($userInfo['店舗CD']);
            $aspitSession->setWorkBrcName($userInfo['店舗名称']);

            //・[Z_ログオン情報]を更新
            $dao->updateSessionValuesLogonTable();

            //・ドメインクッキーとSessionのLogonSessionUpdateTime更新
            $sessionUpdate = date_create()->format('YmdHis');
            $aspitSession->setSessionUpdate($sessionUpdate);
            $controller->Cookie->write(self::COOKIE_SESSION_UPDATE, $sessionUpdate);

            return true;
        } catch (AspitException $e) {
            $logger->error('AspitAuthComponent->switchUser：ユーザ切り替え処理失敗：' . $e);
            return false;
        }
    }
    //endregion

    //region メソッド（ログオフ処理）
    /**
     * ログオフ処理。
     *
     * @param AuthController $controller コントローラー。
     */
    public function logoff(AuthController $controller)
    {
        $aspitId = $controller->getAspitSession()->aspitId();
        //・ドメインクッキーのAspitIDクリア
        $controller->Cookie->write(self::COOKIE_ASPIT_ID, '');
        //・[Z_ログオン情報]のレコード削除
        try {
            $dao = new AspitAuthDao($controller);
            $dao->deleteZ_LogonInformation($aspitId);
        } catch (AspitException $e) {
            $logger = $controller->getLogger();
            $logger->debug('AspitAuthComponent->logoff：' . $e);
        }
        //・PHPセッションの破棄
        $controller->request->getSession()->destroy();
    }

    /**
     * 制限ログオフ処理。
     *
     * @param AuthController $controller         コントローラー。
     * @param string         $restrictedLogonKey 制限ログオンキー
     */
    public function restrictedLogoff(AuthController $controller, string $restrictedLogonKey)
    {
        $restrictedAspitId = $controller->Cookie->read($restrictedLogonKey);
        //・ドメインクッキーの制限ログオン用AspitID削除
        $controller->Cookie->delete($restrictedLogonKey);
        if ($restrictedAspitId) {
            //・[Z_ログオン情報_制限]のレコード削除
            try {
                $dao = new AspitAuthDao($controller);
                $dao->deleteZ_LogonInformation_Restricted($restrictedAspitId);
            } catch (AspitException $e) {
                $logger = $controller->getLogger();
                $logger->debug('AspitAuthComponent->restrictedLogoff：' . $e);
            }
        }
    }
    //endregion

    //region メソッド（アスピット利用規約画面）
    /**
     * アスピットの利用開始処理
     *
     * ログオン処理＆制限ログオフ処理を行う
     *
     * @param TermOfServiceController $controller     コントローラー
     * @param string                  $shiiresakiCode 仕入先CD
     * @param string                  $logonUserId    ユーザID
     * @throws AspitException DBエラー発生時
     */
    public function startAspit(TermOfServiceController $controller, string $shiiresakiCode, string $logonUserId)
    {
        $dao = new AspitAuthDao($controller);
        //ログオン処理
        $userInfo = $dao->selectUserInfoByUserIdAndKigyoCode($logonUserId, $shiiresakiCode);
        $this->setSessionValue($controller, $userInfo, '');
        //制限ログオフ処理
        $controller->Cookie->delete(TermOfServiceDao::RESTRICTED_LOGON_KEY);
    }
    //endregion
}
