<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Dao\AspitAuthDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;

/**
 * ユーザ切り替え処理のテスト用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/switchUserTest/ と対応
 *
 * @category Controller
 */
class SwitchUserTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/switchUserTest/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('SwitchUserTestController->index：画面表示');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        $this->browserTitle = 'ユーザ切り替え処理のテスト用';

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_GET_USER_INFO', 'SwitchUserTest', 'getUserInfo');
        $this->addJsUrlParameter('URL_GET_RESULT_BY_SWITCH_USER', 'SwitchUserTest', 'getResultBySwitchUser');
    }

    /**
     * ユーザ情報取得処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/switchUserTest/getUserInfo で呼ばれる。
     */
    public function getUserInfo()
    {
        $this->logger->operation('ユーザ情報取得処理');
        $this->logger->debug('switchUserTest->getUserInfo：ユーザ情報取得処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new AspitAuthDao($this);
        $request = $this->request->getData() + [
                'userId'    => '',
                'kigyoCode' => '0',
            ];
        try {
            $aspitSession = $this->getAspitSession();
            $userInfo = $dao->selectUserInfoByUserIdAndKigyoCode($request['userId'], $request['kigyoCode']);
            if ($aspitSession->adminUserId() && $userInfo['利用者区分'] === UserType::ASPIT) {
                $result = [
                    'logonUserType' => $userInfo['利用者区分'],
                    'resultMessage' => 'ユーザログオン中の管理者への切り替えはできません。',
                ];
            } else {
                $result = [
                    'logonUserId'   => $userInfo['ユーザID'],
                    'logonUserName' => $userInfo['ユーザ名'],
                    'logonUserType' => $userInfo['利用者区分'],
                    'logonComCode'  => $userInfo['企業CD'],
                    'logonComName'  => $userInfo['企業名称'],
                    'logonBrcCode'  => $userInfo['店舗CD'],
                    'logonBrcName'  => $userInfo['店舗名称'],
                    'adminUserId'   => $aspitSession->adminUserId(),
                    'adminUserName' => $aspitSession->adminUserName(),
                    'adminUserType' => $aspitSession->adminUserType(),
                    'adminComCode'  => $aspitSession->adminComCode(),
                    'adminComName'  => $aspitSession->adminComName(),
                    'adminBrcCode'  => $aspitSession->adminBrcCode(),
                    'adminBrcName'  => $aspitSession->adminBrcName(),
                    'workUserType'  => $userInfo['利用者区分'],
                    'workComCode'   => $userInfo['企業CD'],
                    'workComName'   => $userInfo['企業名称'],
                    'workBrcCode'   => $userInfo['店舗CD'],
                    'workBrcName'   => $userInfo['店舗名称'],
                    'resultCode'    => CODE_SUCCESSFUL,
                    'resultMessage' => 'ユーザ情報を取得しました。',
                ];
            }
        } catch (AspitNoRecordException $e) {
            $this->logger->error('switchUserTest->getUserInfo：ユーザ情報取得処理エラー', $e);
            $result = [
                'resultMessage' => 'そのユーザは登録されていません。',
            ];
        } catch (AspitException $e) {
            $this->logger->error('switchUserTest->getUserInfo：ユーザ情報取得処理エラー', $e);
            $result = [
                'resultMessage' => 'ユーザ情報取得処理で失敗しました。',
            ];
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set($result);
    }

    /**
     * ユーザ切り替え処理の結果取得処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/switchUserTest/getResultBySwitchUser で呼ばれる。
     */
    public function getResultBySwitchUser()
    {
        $this->logger->operation('ユーザ切り替え処理の結果取得処理');
        $this->logger->debug('switchUserTest->getResultBySwitchUser：ユーザ切り替え処理の結果取得処理' . var_export($this->request->getData(), TRUE));

        $request = $this->request->getData() + [
                'userId'        => '',
                'kigyoCode'     => '0',
                'logonUserType' => '0',
            ];

        if ($this->getAspitSession()->adminUserId() && $request['logonUserType'] === UserType::ASPIT) {
            $result = false;
            $resultMessage = 'ユーザ切り替え処理実行：不可 -> ユーザログオン中の管理者への切り替えはできません。';
        } else {
            //ユーザ切り替え処理（セッション情報の変更）
            $result = $this->AspitAuth->switchUser($this, $request['kigyoCode'], $request['userId']);
            if ($result) {
                $resultMessage = 'ユーザ切り替え処理実行：成功 -> TOP画面へ遷移します。';
            } else {
                $resultMessage = 'ユーザ切り替え処理実行：失敗 -> 切り替え処理が出来ない入力値です。';
            }
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('result', 'resultMessage'));
    }
}
