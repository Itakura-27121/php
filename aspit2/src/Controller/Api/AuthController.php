<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Api;

//インポート
use App\Common\Dao\MMaintenanceMessageDao;
use App\Common\Dao\TermOfServiceDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Common\Utility\BookmarkEncoder;
use App\Controller\BaseAspitController;
use App\Controller\Component\AspitAuthComponent;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;
use Cake\Http\Session;
use Cake\Network\Exception\BadRequestException;
use Cake\Network\Exception\NotImplementedException;
use Exception;


/**
 * ログオン認証処理API（画面無し）のコントローラー。
 *
 * URL:/ASPIT_BASE/api/auth/ と対応
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.12  No.17_081 新サーバー移行作業 (s-823) CXD NEXTシステムのログオン対応で「ssoFromCxdNext()」を追加 by 吉村
 * @version  Rev 18.6.20  No.18_014 ポータル機能強化・ユーザログオンの実装 by 吉村
 * @version  Rev 18.8.8   No.17_001 勤怠大改修PJ_1次（s-682） 制限ログオフ処理の追加 by 吉村
 * @version  Rev 18.10.16 No.17_088 勤怠大改修PJ_2次（s-682） 制限ログオン処理用の restrictedLogonXml() を追加。 by 吉村
 * @version  Rev 18.10.16 No.17_088 勤怠大改修PJ_2次（s-682） 画面使用権限チェック用のauthorizeTenpoPass()の追加。 by 吉村
 * @version  Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 吉村
 * @version  Rev 24.2.8   V2A9-965 食の安心情報サービス　メーカー無償化に伴うASPIT利用開始時の規約表示機能（s-1292） by 森口
 * @version  Rev 23.9.2   V2A9-1013 商品情報検索 ユーザ判定仕様の変更（s-1313） by 村山
 */
class AuthController extends BaseAspitController
{
    /** Revision。 */
    const REVISION = '23.9.2';

    /**
     * 初期処理
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;

        //・ログオンチェック無効・画面利用可否チェック無効
        $this->AspitAuth->disableLogonValidator();
        $this->AspitAuth->disableAuthorizeValidator();
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event
     * @return Response|null
     * @see BaseAspitController
     */
    public function beforeFilter(Event $event): ?Response
    {
        try {
            //・BaseAspitControllerの処理を呼ぶ（DB接続）
            return parent::beforeFilter($event);
        } catch (Exception $e) {
            //・システムエラー
            $this->Cookie->write($this->AspitAuth::COOKIE_ASPIT_ID, $this->AspitAuth::ERROR);
            $event->stopPropagation();
            return $this->redirectToLogon('0');
        }
    }

    /**
     * URL:/ASPIT_BASE/api/auth/index はＮＧ。
     */
    public function index()
    {
        throw new BadRequestException();
    }

    /**
     * ログオン処理。
     *
     * URL:/ASPIT_BASE/api/auth/logon で呼ばれる
     *
     * @throws AspitException DBエラー発生時。
     */
    public function logon()
    {
        $this->logger->debug('AuthController->logon：ログオン処理');
        $dao = new MMaintenanceMessageDao($this);

        //・ログオンページタイプの取得
        $logonPageType = $this->request->getData('logonPageType');
        if (!$logonPageType) {
            $logonPageType = AspitPath::NORMAL;
        }

        //・リクエストチェック（直接アクセスは不正 ＆ POST以外は不正）
        if (!$this->referer()) {
            $this->logger->debug('AuthController->ssoLogic：不正な直接アクセス');
            $this->redirectToLogon($logonPageType);
            return;
        }
        if (!$this->request->is('POST')) {
            $this->logger->debug('AuthController->ssoLogic：POSTアクセス以外は不正');
            $this->redirectToLogon($logonPageType);
            return;
        }

        //・メンテナンス中画面の表示判定
        if ($dao->selectIsMaintenance()) {
            $this->logger->debug('AuthController->logon：メンテナンス中につき、ログオン不可。');
            $this->Cookie->write($this->AspitAuth::COOKIE_ASPIT_ID, $this->AspitAuth::MAINTENANCE);
            $this->redirectToLogon($logonPageType);
            return;
        }

        //・PHPのセッションを開始
        $session = $this->request->getSession();
        if (!$session->started()) {
            $this->logger->debug('AuthController->logon：$session->start()');
            $session->start();
        }

        //・ログオンテスト
        list($testResult, $userInfo) = $this->AspitAuth->logonTest($this);
        if (!$testResult) {
            $this->redirectToLogon($logonPageType);
            return;
        }
        //・画面遷移先取得
        $redirectParam = $this->getLogonRedirectParam($session, $logonPageType);
        //・必要な場合「アスピット利用規約画面」を割り込み
        if (($userInfo['利用者区分'] === UserType::SHIIRE || $userInfo['利用者区分'] === UserType::MAKER)
            && $this->interruptTermsOfService($userInfo, $redirectParam)) {
            //「アスピット利用規約画面」を表示するため中断
            return;
        }
        //・ログオンセッションの設定
        if (!$this->AspitAuth->setLogonSession($this, $userInfo)) {
            $this->redirectToLogon($logonPageType);
            return;
        }
        //ログオン成功
        $this->logger->debug('AuthController->logon：ログオン成功');

        //・ログオンページタイプのCookie保存
        $this->Cookie->write($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE, $logonPageType);

        //・画面遷移先へ転送
        if ($logonPageType === AspitPath::PORTAL_TFS || $logonPageType === AspitPath::PORTAL_P) {
            $this->viewBuilder()->setTemplate('redirect_from_frame');
            $this->set('strPath', $redirectParam['targetUrl']);
        } else {
            $this->redirect($redirectParam['targetUrl'], 302, true);
        }
    }

    /**
     * ログオン用の画面遷移先取得処理。
     *
     * @param Session $session       セッション
     * @param string  $logonPageType ログオンページタイプ（'0':通常、'1':トーホーフードサービス（portal_tfs）向け、'2':ポケットフーズ（portal_p）向け）
     * @return array 画面遷移先情報 ['targetUrl'=>'転送先URL', 'logonPageType'=>ログオンページタイプ]
     */
    private function getLogonRedirectParam(Session $session, string $logonPageType): array
    {
        //・画面遷移先取得
        $kuValue = $this->request->getData('kuValue');
        $strPath = $this->request->getData('strPath');
        if ($kuValue && $strPath) {
            $decord = BookmarkEncoder::decode($kuValue);
            $aspitSession = new AspitSession($session);

            if ($decord['KigyoCD'] === $aspitSession->logonComCode() && $decord['UserID'] === $aspitSession->logonUserId()) {
                if (strContains($strPath, '../') || strContains($strPath, '?')) {
                    //不正
                    $strPath = '';
                } else {
                    if (strContains($strPath, '{PHP_BASE}')) {
                        //PHP
                        $base = AspitPath::getLogonSimpleUrlOfPhp();
                        $strPath = str_replace('{PHP_BASE}', $base, $strPath);
                    } else {
                        //asp
                        $base = AspitPath::getLogonSimpleUrlOfAsp();
                        if (substr($base, -1) === '/') {
                            $base = substr($base, 0, -1);
                        }
                        if (substr($strPath, 0, 1) === '/') {
                            $strPath = substr($strPath, 1);
                        }
                        $strPath = $base . '/' . $strPath;
                    }
                }
            } else {
                $strPath = '';
            }
        } else {
            $strPath = '';
        }
        $targetUrl = $strPath ?: AspitPath::getPortalUrl($logonPageType);
        return compact('targetUrl', 'logonPageType');
    }

    /**
     * 割り込んで「アスピット利用規約画面」を表示する処理
     *
     * @param array $userInfo      ユーザ情報
     * @param array $redirectParam 画面遷移先情報
     * @return bool 割り込んだ場合true、対象外の場合false
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException         AspitID生成失敗時
     */
    private function interruptTermsOfService(array $userInfo, array $redirectParam): bool
    {
        $redirectParam += ['ssoFromAsp' => false, 'usePortal' => false, 'redirectUrl' => '', 'redirectBase' => true];
        $dao = new TermOfServiceDao($this);
        switch ($userInfo['利用者区分']) {
            case UserType::SHIIRE:
                if (!$dao->selectIsNecessary($userInfo['企業CD'])) {
                    return false;
                }
                break;
            case UserType::MAKER:
                if (!$dao->selectIsNecessaryByMaker($userInfo['企業CD'])) {
                    return false;
                }
                break;
        }
        //制限ログオン
        $restrictedAspitId = $dao->restrictedLogon($userInfo);
        $this->AspitAuth->restrictedLogonLogic($this, TermOfServiceDao::RESTRICTED_LOGON_KEY, $restrictedAspitId);

        //・「アスピット利用規約画面」へ転送
        $this->set($redirectParam);
        $this->viewBuilder()->setTemplate('redirect_to_term_of_service');
        return true;
    }

    /**
     * ASPからのSSOログオン処理。
     *
     * URL:/ASPIT_BASE/api/auth/ssoFromAsp で呼ばれる
     *
     * @throws AspitException DBエラー発生時。
     */
    public function ssoFromAsp()
    {
        $this->ssoLogic('Asp');
    }

    /**
     * CXD NEXTのSSOログオン処理。
     *
     * URL:/ASPIT_BASE/api/auth/ssoFromCxdNext で呼ばれる
     *
     * @throws AspitException DBエラー発生時。
     */
    public function ssoFromCxdNext()
    {
        $this->ssoLogic('CxdNext');
    }

    /**
     * SSOログオン処理。
     *
     * ※PHPのURLを転送先とするパターンを想定・当面なし
     *
     * URL:/ASPIT_BASE/api/auth/sso で呼ばれる
     *
     * @throws AspitException DBエラー発生時。
     */
    public function sso()
    {
        $this->ssoLogic('');
    }

    /**
     * SSOログオン処理の実装。
     *
     * @param string $ssoType 'Asp' or ''(デフォルト・PHP想定)
     * @throws AspitException DBエラー発生時。
     */
    private function ssoLogic(string $ssoType)
    {
        $this->logger->debug('AuthController->ssoLogic：SSOログオン処理');
        $dao = new MMaintenanceMessageDao($this);
        $logonPageType = $this->request->getData('logonPageType');
        if (!$logonPageType) {
            $logonPageType = AspitPath::NORMAL;
        }

        //・リクエストチェック（直接アクセスは不正 ＆ POST以外は不正）
        if (!$this->referer()) {
            $this->logger->debug('AuthController->ssoLogic：不正な直接アクセス');
            $this->redirectToLogon($logonPageType);
            return;
        }
        if (!$this->request->is('POST')) {
            $this->logger->debug('AuthController->ssoLogic：POSTアクセス以外は不正');
            $this->redirectToLogon($logonPageType);
            return;
        }

        //・メンテナンス中画面の表示判定
        $maintenance = $dao->selectSSOMaintenanceMessage();
        if ($maintenance) {
            $this->logger->debug('AuthController->ssoLogic：メンテナンス中につき、ログオン不可。');
            $this->viewBuilder()->setTemplate('error');
            $this->set('maintenance', $maintenance);
            $this->set('resultMessage', '');
            return;
        }
        //一度ログオフ
        $this->AspitAuth->logoff($this);
        //PHPのセッションを開始
        $session = $this->request->getSession();
        if (!$session->started()) {
            $this->logger->debug('AuthController->ssoLogic：$session->start()');
            $session->start();
        }
        //シングルサインオン処理
        if ($ssoType === 'CxdNext') {
            list($resultId, $userInfo) = $this->AspitAuth->ssoFromCxdNextTest($this);
            if ($resultId !== '') {
                $this->Cookie->write(AspitAuthComponent::COOKIE_ASPIT_ID, $resultId);
                $this->redirectToLogon($logonPageType);
                return;
            }
            $ssoPortalKbn = null;
            $ssoUrl = null;
        } else {
            list($resultId, $ssoPortalKbn, $ssoUrl, $userInfo) = $this->AspitAuth->ssoTest($this);
            if ($resultId !== '') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('maintenance', []);
                $this->set('resultMessage', $this->AspitAuth->getResultMessage($resultId));
                return;
            }
        }
        //ログオンＯＫ
        $this->logger->debug('AuthController->ssoLogic：ログオンＯＫ');

        //・画面遷移先取得
        $redirectParam = $this->getSsoRedirectParam($ssoType, $ssoUrl, $ssoPortalKbn, $logonPageType);
        if (($userInfo['利用者区分'] === UserType::SHIIRE || $userInfo['利用者区分'] === UserType::MAKER)
            && $this->interruptTermsOfService($userInfo, $redirectParam)) {
            //アスピット利用規約のページを表示するため中断
            return;
        }
        //・ログオン処理
        if ($ssoType === 'CxdNext') {
            if (!$this->AspitAuth->setLogonSession($this, $userInfo)) {
                $this->Cookie->write(AspitAuthComponent::COOKIE_ASPIT_ID, $this->AspitAuth::ERROR);
                $this->redirectToLogon($logonPageType);
                return;
            }
        } else {
            $defaultUrl = $this->request->getData('ssoDefaultUrl');
            if (!$this->AspitAuth->setLogonSession($this, $userInfo, $this->request->getData('ssoUserID'), $defaultUrl)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('maintenance', []);
                $this->set('resultMessage', $this->AspitAuth->getResultMessage($this->AspitAuth::ERROR));
                return;
            }
        }
        //ログオン成功
        $this->logger->debug('AuthController->ssoLogic：ログオン成功');

        //・ログオンページタイプのCookie保存
        $this->Cookie->write($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE, $logonPageType);

        //リダイレクト処理
        if ($redirectParam['ssoFromAsp']) {
            $this->viewBuilder()->setTemplate('sso_from_asp');
            $this->set($redirectParam);
        } else {
            $this->redirect($redirectParam['redirectUrl'], 302, $redirectParam['redirectBase']);
        }
    }

    /**
     * SSO用の画面遷移先情報取得処理
     *
     * @param string $ssoType       'Asp' or 'CxdNext'
     * @param string $ssoUrl        SSO遷移先URL
     * @param string $ssoPortalKbn  ポータル使用区分
     * @param string $logonPageType ログオンページタイプ（'0':通常、'1':トーホーフードサービス（portal_tfs）向け、'2':ポケットフーズ（portal_p）向け）
     * @return array 画面遷移先情報 ['ssoFromAsp'=>'ASP転送か否か', 'usePortal'=>'ポータル利用', 'targetUrl'=>'転送先URL', 'redirectUrl'=>'ポータル使用時の転送URL', 'redirectBase'=>'ベースパス指定済みの場合true', 'logonPageType'=>ログオンページタイプ]
     */
    private function getSsoRedirectParam(string $ssoType, string $ssoUrl, string $ssoPortalKbn, string $logonPageType): array
    {
        $ssoFromAsp = false;
        $usePortal = false;
        $targetUrl = '';
        $redirectBase = true;
        switch ($ssoType) {
            case 'Asp':
                $defaultUrl = $this->request->getData('ssoDefaultUrl');
                if ($ssoUrl) {
                    if ($ssoPortalKbn === '1') {
                        $usePortal = TRUE;
                        $targetUrl = $this->convertToFullUrlFromAspUrl($defaultUrl);
                        $redirectUrl = $ssoUrl . (strContains($ssoUrl, '?') ? '&' : '?') . 'hidStartMode=1';
                    } else {
                        $usePortal = FALSE;
                        $targetUrl = $this->convertToFullUrlFromAspUrl($ssoUrl);
                        $redirectUrl = '';
                    }
                    $ssoFromAsp = true;
                } else {
                    $redirectUrl = $this->convertToFullUrlFromAspUrl($defaultUrl);
                    $redirectBase = false;
                }
                break;
            case 'CxdNext':
                //CXD NEXTからのSSOログオンは通常のログオン後画面へ
                $redirectUrl = AspitPath::getPortalUrl($logonPageType);
                break;
            default:
                throw new NotImplementedException('ASPからのSSOログオン以外は未実装');
        }
        return compact('ssoFromAsp', 'usePortal', 'targetUrl', 'redirectUrl', 'redirectBase', 'logonPageType');
    }

    /**
     * ASPから渡されてきた相対URLパスをフルパスのURLに変換する。
     *
     * @param string $url ASPから渡されてきた相対URLパス
     * @return string フルパスのURL
     */
    private function convertToFullUrlFromAspUrl(string $url): string
    {
        if ($url) {
            if (strContains($url, '://')) {
                return $url;
            } else {
                //リファラからベースURLを生成
                $baseUrl = $this->referer();
                $baseUrl = substr($baseUrl, 0, strrpos($baseUrl, '/'));
                for ($idx = 0; $idx < 5; $idx++) { //多めに、最大5階層を想定
                    if (strpos($url, '../') === 0) {
                        $baseUrl = substr($baseUrl, 0, strrpos($baseUrl, '/'));
                        $url = substr($url, 3);
                    } else {
                        break;
                    }
                }
                return $baseUrl . '/' . $url;
            }
        } else {
            return '';
        }
    }

    /**
     * ログオン失敗時の、ログオン画面へのリダイレクト処理。
     *
     * @param string $logonPageType ログオンページタイプ（'0':通常、'1':トーホーフードサービス（portal_tfs）向け、'2':ポケットフーズ（portal_p）向け）
     * @return Response|null
     */
    private function redirectToLogon(string $logonPageType): ?Response
    {
        return $this->redirect(AspitPath::getLogonFailUrl($logonPageType));
    }

    /**
     * 管理者用のユーザログオン処理。
     *
     * URL:/ASPIT_BASE/api/auth/userLogon で呼ばれる
     */
    public function userLogon()
    {
        //・ユーザログオン処理
        $errorCode = $this->AspitAuth->userLogon($this, $this->request->getData('KigyoCD'), $this->request->getData('UserID'));

        if ($errorCode === CODE_SUCCESSFUL) {
            //ユーザログオン成功→ポータルに転送
            $this->logger->debug('AuthController->userLogon：ユーザログオン成功');
            $this->redirectToPortal();
        } else {
            //ユーザログオン失敗→呼び出し元に転送
            $parseUrl = parse_url($this->referer());
            $this->redirect($parseUrl['scheme'] . '://' . $parseUrl['host'] . $parseUrl['path'] . '?errCd=' . $errorCode, 302, true);
        }
    }

    /**
     * 管理者用のユーザログオフ処理。
     *
     * URL:/ASPIT_BASE/api/auth/userLogoff で呼ばれる
     */
    public function userLogoff()
    {
        //・ユーザログオフ処理
        $errorCode = $this->AspitAuth->userLogoff($this);
        if ($errorCode === CODE_SUCCESSFUL) {
            //ユーザログオフ成功→ポータルに転送
            $this->logger->debug('AuthController->userLogoff：ユーザログオフ成功');
            $this->redirectToPortal();
        } else {
            //ユーザログオフ失敗→呼び出し元に転送
            $this->redirect($this->referer() . '?errCd=' . $errorCode, 302, true);
        }
    }

    /**
     * ポータルページへのリダイレクト処理。
     */
    private function redirectToPortal()
    {
        $logonPageType = $this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE);
        $strPath = AspitPath::getPortalUrl($logonPageType);
        if ($logonPageType === AspitPath::PORTAL_TFS || $logonPageType === AspitPath::PORTAL_P) {
            $this->viewBuilder()->setTemplate('redirect_from_frame');
            $this->set(compact('strPath'));
        } else {
            $this->redirect($strPath, 302, true);
        }
    }

    /**
     * 画面使用権限チェックの認証処理。
     *
     * URL:/ASPIT_BASE/api/auth/authorizeTenpoPass で呼ばれる
     */
    public function authorizeTenpoPass()
    {
        $this->logger->debug('AuthController->authorizeTenpoPass：画面使用権限チェックの認証処理');
        error_reporting(0);
        $this->request->allowMethod(['post']);
        if (!$this->request->is('ajax')) {
            throw new BadRequestException();
        }
        $resultMessage = $this->AspitAuth->authorizeTenpoPass($this);
        //返却形式をJSON指定
        /** @noinspection PhpDeprecationInspection 内部実装が異なるのでwithType()への置き換えは保留 */
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultMessage'));

    }

    /**
     * 制限ログオン処理（Xmlを返却）。
     *
     * 当面はローカルタイムレコーダー用。
     *
     * URL:/ASPIT_BASE/api/auth/restrictedLogonXml で呼ばれる
     */
    public function restrictedLogonXml()
    {
        $resultMessage = '';
        try {
            $resultMessage = $this->restrictedLogon();
        } finally {
            //XMLで返却する
            $this->viewBuilder()->setClassName('Xml');
            $this->set([
                'Code'          => ($resultMessage ? '99' : '0'),
                'Detail'        => [],
                'ResultMessage' => $resultMessage,
                'ServerTime'    => date_create()->format("Y/m/d H:i:s"),
                '_serialize'    => ['Code', 'Detail', 'ResultMessage', 'ServerTime'],
                '_rootNode'     => 'Result'
            ]);
        }
    }

    /**
     * 制限ログオン処理。
     *
     * 当面はローカルタイムレコーダー用。
     *
     * @return string 空文字列（成功時） or エラーメッセージ
     */
    private function restrictedLogon(): string
    {
        $this->logger->debug('AuthController->restrictedLogon：制限ログオン処理');

        try {
            $dao = new MMaintenanceMessageDao($this);

            //・メンテナンス中か判断
            if ($dao->selectIsMaintenance()) {
                $this->logger->debug('AuthController->restrictedLogon：メンテナンス中につき、ログオン不可。');
                // 「implode("\n", $dao->selectMaintenanceMessage())」のようにすると[M_ﾒﾝﾃﾅﾝｽﾒｯｾｰｼﾞ]から取得も可能だが、HTMLタグを含むとまずいので固定文言とする。
                return '現在メンテナンス中です。ログオンできませんのでご注意ください。いましばらくおまちください。';
            }

            //・PHPのセッションを開始
            $session = $this->request->getSession();
            if (!$session->started()) {
                $this->logger->debug('AuthController->restrictedLogon：$session->start()');
                $session->start();
            }

            //・制限ログオン処理
            $requestData = $this->request->getData() + ['restrictedLogonKey' => ''];
            $this->setRestrictedLogonKey($requestData['restrictedLogonKey']);
            $resultMessage = $this->AspitAuth->restrictedLogon($this);
            if (!$resultMessage) {
                //制限ログオン成功
                $this->logger->debug('AuthController->restrictedLogon：制限ログオン成功');
            }
            return $resultMessage;
        } catch (AspitException $e) {
            $this->logger->error('AuthController->restrictedLogon：制限ログオンエラー', $e);
            return $this->AspitAuth->getResultMessage($this->AspitAuth::ERROR);
        }
    }

    /**
     * ログオフ処理。
     *
     * URL:/ASPIT_BASE/api/auth/logoff で呼ばれる
     */
    public function logoff()
    {
        $this->logger->debug('AuthController->logoff：ログオフ処理');
        $this->AspitAuth->logoff($this);

        $strPath = $this->request->getData('strPath');
        if ($strPath) {
            if (strpos($strPath, '../') === 0) {
                //ディレクトリトラバーサル対策で「../」で始まるパスは無効化
                $strPath = '';
            }
        }
        if (!$strPath) {
            //有効な指定が無ければ、ログオンページタイプに応じたログオン画面へ
            $strPath = AspitPath::getLogonUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
        }
        $this->redirect($strPath, 302, true);
    }


    /**
     * 制限ログオフ処理（Xmlを返却）。
     *
     * 当面はローカルタイムレコーダー用。
     *
     * URL:/ASPIT_BASE/api/auth/restrictedLogoffXml で呼ばれる
     */
    public function restrictedLogoffXml()
    {
        $resultMessage = '';
        try {
            $this->restrictedLogoff();
        } catch (Exception $e) {
            $this->logger->error('AuthController->restrictedLogoffXml：制限ログオフエラー' . $e);
            $resultMessage = '制限ログオフエラー：' . $e->getMessage();
        } finally {
            //XMLで返却する
            $this->viewBuilder()->setClassName('Xml');
            $this->set([
                'Code'          => ($resultMessage ? '99' : '0'),
                'Detail'        => [],
                'ResultMessage' => $resultMessage,
                'ServerTime'    => date_create()->format("Y/m/d H:i:s"),
                '_serialize'    => ['Code', 'Detail', 'ResultMessage', 'ServerTime'],
                '_rootNode'     => 'Result'
            ]);
        }
    }

    /**
     * 制限ログオフ処理。
     *
     * URL:/ASPIT_BASE/api/auth/restrictedLogoff で呼ばれる
     */
    public function restrictedLogoff()
    {
        $this->logger->debug('AuthController->restrictedLogoff：制限ログオフ処理');
        $restrictedLogonKey = $this->request->getData('restrictedLogonKey');
        if ($restrictedLogonKey) {
            $this->setRestrictedLogonKey($restrictedLogonKey);
            $this->AspitAuth->restrictedLogoff($this, $restrictedLogonKey);
        } else {
            $restrictedLogonKeyList = Configure::read('Aspit.inner.restrictedLogonKey');
            foreach ($restrictedLogonKeyList as $restrictedLogonKey) {
                $this->setRestrictedLogonKey($restrictedLogonKey);
                $this->AspitAuth->restrictedLogoff($this, $restrictedLogonKey);
            }
        }
    }
}
