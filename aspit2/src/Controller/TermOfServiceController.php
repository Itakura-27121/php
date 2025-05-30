<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller;

//インポート
use App\Common\Dao\TermOfServiceDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;

/**
 * 「アスピット利用規約画面」コントローラー。
 *
 * URL:/ASPIT_BASE/term-of-service/ と対応
 *
 * @category Controller
 * @version  Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 吉村
 * @version  Rev 24.2.8   V2A9-965 食の安心情報サービス　メーカー無償化に伴うASPIT利用開始時の規約表示機能（s-1292） by 森口
 * @version  Rev 25.5.14  V2A9-1105 スマートフォン・タブレット端末のAndroid14対応（s-1366） by メーダーヴィ
 */
class TermOfServiceController extends BaseAspitController
{
    /** Revision。 */
    const REVISION = '25.5.14';

    /**
     * 初期処理
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
        //・ログオンチェック無効・制限ログオンチェック有効（termOfServiceId）
        $this->AspitAuth->disableLogonValidator();
        $this->setRestrictedLogonKey(TermOfServiceDao::RESTRICTED_LOGON_KEY);
    }

    /**
     * 「アスピット利用規約画面」初期表示処理。
     *
     * URL:/ASPIT_BASE/term-of-service/index で呼ばれる
     */
    public function index()
    {
        $this->logger->operation('アスピット利用規約画面初期表示');
        $this->logger->debug('TermOfServiceController->index：アスピット利用規約画面初期表示');
        //画面遷移先情報の引継ぎ
        $this->set($this->request->getData() + ['revision' => self::REVISION]);
    }

    /**
     * 「アスピット利用規約画面」アスピットの利用を開始するボタンの押下時処理。
     *
     * 以下を行う。
     * 1. アスピット利用規約同意処理
     * 2. ログオン処理＆制限ログオフ処理
     * 3. 指定遷移先（通常ポータル画面）にリダイレクト
     *
     * URL:/ASPIT_BASE/term-of-service/update で呼ばれる
     */
    public function update()
    {
        $this->logger->operation('アスピットの利用を開始する');
        $this->logger->debug('TermOfServiceController->update：アスピットの利用を開始する');
        //変数の初期化
        $requestData = $this->request->getData();
        $aspitSession = $this->getAspitSession();
        $logonComCode = $aspitSession->logonComCode();
        $logonUserId = $aspitSession->logonUserId();
        $logonUserType = $aspitSession->logonUserType();
        $dao = new TermOfServiceDao($this);
        try {
            // アスピット利用規約同意処理
            switch ($logonUserType) {
                case UserType::SHIIRE:
                    $dao->updateForAgree($logonComCode);
                    break;
                case UserType::MAKER:
                    $dao->updateForAgreeByMaker($logonComCode);
                    break;
            }

            // ログオン処理＆制限ログオフ処理
            $this->AspitAuth->startAspit($this, $logonComCode, $logonUserId);

            //指定遷移先（通常ポータル画面）にリダイレクト
            if ($requestData['ssoFromAsp']) {
                $this->viewBuilder()->setTemplate('sso_from_asp');
                $this->set($requestData);
            } else {
                $this->redirect($requestData['targetUrl'], 302, $requestData['redirectBase']);
            }
        } catch (AspitException $e) {
            //エラー時
            $this->logger->error('TermOfServiceController->update：アスピットの利用開始エラー', $e);
        }
    }
}
