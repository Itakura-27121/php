<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api;

use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\SessionTimeoutException;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\BaseAspitController;
use App\Controller\Component\AspitAuthComponent;
use App\Controller\Food\Api\Dao\OneTimeTokenDao;
use Throwable;

/**
 * ワンタイムトークンの生成等に利用するAPIコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/one-time-token/ と対応
 *
 * @category Controller
 * @version  Rev 22.6.9   V2A9-387 ローカルタイムレコーダー機能における勤務一覧画面の表示方式変更 新規作成 by 吉村
 */
class OneTimeTokenController extends BaseAspitController
{
    /**
     * 初期処理。
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //・画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
        //・ログオンチェック無効
        $this->AspitAuth->disableLogonValidator();
    }

    /**
     * ワンタイムトークンの取得処理。
     *
     * URL:/ASPIT_BASE/food/api/one-time-token で呼ばれる。
     */
    public function index()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('OneTimeTokenController->index：' . var_export($this->request->getData(), true));
        $result = [
            'Code'       => '0',
            'Detail'     => '',
            'Token'      => '',
            'ServerTime' => '',
            '_serialize' => ['Code', 'Detail', 'Token', 'ServerTime'],
            '_rootNode'  => 'Result'
        ];


        try {
            //ログオンチェック
            $restrictedLogonKey = $this->request->getData('restrictedLogonKey', '');
            $restrictedAspitId = $this->request->getData($restrictedLogonKey, '');
            $dao = new OneTimeTokenDao($this);
            $rowCount = $dao->updateLastAccessTimeLogonRestrictedTable($restrictedAspitId, $restrictedLogonKey);
            if ($rowCount == 0) {
                //チェックＮＧ
                $result['Code'] = '99';
                $result['Detail'] = '認証に失敗しました。';
            } else {
                //ワンタイムトークンの取得
                $destUrl = $this->request->getData('destUrl', '');
                $dataKeyList = explode(',', $this->request->getData('dataKeys', ''));
                $data = [];
                if ($dataKeyList) {
                    foreach ($dataKeyList as $key) {
                        $data[$key] = $this->request->getData($key, '');
                    }
                }
                $result['Token'] = $dao->insertAndGetOneTimeToken($restrictedAspitId, $restrictedLogonKey, $destUrl, $data);
            }
        } catch (AspitException $e) {
            $this->logger->error('OneTimeTokenController->index：', $e);
            $result['Code'] = '9999';
            $result['Detail'] = $e->getMessage();
        } catch (Throwable $e) {
            $this->logger->error('OneTimeTokenController->index：'. $e->getMessage());
            $result['Code'] = '9999';
            $result['Detail'] = $e->getMessage();
        }
        $result['ServerTime'] = date_create()->format(DateTimeUtility::DATE_TIME);

        //XMLまたはJSONで返却する
        if ($this->request->getData('responseType', 'Json') === 'Xml') {
            $this->viewBuilder()->setClassName('Xml');
        } else {
            $this->viewBuilder()->setClassName('Json');
        }
        $this->set($result);
    }


    /**
     * ワンタイムトークンを使用した画面遷移のための処理。
     *
     * URL:/ASPIT_BASE/food/api/one-time-token/load?token=xxxxx で呼ばれる。
     */
    public function load()
    {
        $this->logger->debug('OneTimeTokenController->load：' . var_export($this->request->getQuery(), true));
        try {
            //トークンを元にログオンチェック
            $token = $this->request->getQuery('token', '');
            $dao = new OneTimeTokenDao($this);
            $tokenData = $dao->selectTokenData($token);
            $restrictedLogonKey = $tokenData['制限ログオンキー'];
            $restrictedAspitId = $tokenData['AspitID'];
            $rowCount = $dao->updateLastAccessTimeLogonRestrictedTable($restrictedAspitId, $restrictedLogonKey);
            if ($rowCount == 0) {
                throw new SessionTimeoutException(AspitPath::getLogonUrl(AspitPath::NORMAL));
            }

            //使用済みワンタイムトークンの削除
            $dao->deleteTokenData($token);

            //・ログオン情報取得→SESSIONに設定
            $session = $this->request->getSession();
            $logonInfo = $dao->selectLogonInfoByRestrictedAspitId($restrictedAspitId);
            $logonInfo['AspitID'] = $restrictedLogonKey;
            $sessionUpdate = date_create()->format('YmdHis');
            $aspitSession = new AspitSession($session);
            $aspitSession->writeByLogonTable($logonInfo, $sessionUpdate);
            $session->write($restrictedLogonKey, $restrictedAspitId);
            //$this->logger->debug('OneTimeTokenController->load：$session：' . var_export($session, TRUE));

            //・ドメインクッキーへの制限ログオン用AspitID登録
            $this->setRestrictedLogonKey($restrictedLogonKey);
            //$this->logger->debug('OneTimeTokenController->load：$restrictedAspitId：' . $restrictedAspitId);
            $this->Cookie->write($restrictedLogonKey, $restrictedAspitId);
            $this->Cookie->write(AspitAuthComponent::COOKIE_SESSION_UPDATE, $sessionUpdate);
        } catch (AspitException $e) {
            $this->logger->error('OneTimeTokenController->load：', $e);
            throw new SessionTimeoutException(AspitPath::getLogonUrl(AspitPath::NORMAL));
        }

        //リダイレクト用画面に情報を渡す
        $destUrl = $tokenData['宛先URL'];
        $data = $tokenData['データ'];
        if ($data) {
            $data = json_decode($data, true);
        }
        $this->set(compact('destUrl', 'data'));
    }
}
