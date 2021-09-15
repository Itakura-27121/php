<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi;

use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Controller\Food\AppApi\Dao\AppAuthDao;
use Cake\Http\Response;
use Exception;

/**
 * モバイルアプリ用APIのエントリ関連コントローラー。
 *
 * このクラスのAPIはアクセストークン無しで呼び出す前提
 * URL:/ASPIT_BASE/food/app_api/app/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 by 吉村
 */
class AppController extends BaseAppApiController
{
    /**
     * Aspit業務向けAPIの基盤コントローラーの初期処理。
     *
     * @throws Exception
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //・アクセストークン認証無効
        $this->AspitAppAuth->disableAccessTokenAuthentication();
    }

    /**
     * アプリの最初のエントリAPI。
     *
     * アプリのバージョンが適正かどうか検査する。
     * URL:/ASPIT_BASE/food/app_api/app/version/ と対応。
     *
     * @return Response
     */
    public function version(): Response
    {
        $this->request->allowMethod(['post']);
        $requestData = json_decode(file_get_contents("php://input"), true);
        $this->logger->debug('AppController->version : POST JSON＝' . var_export($requestData, true));

        if ($requestData['version'] >= ASPIT_APP_ALLOWABLE_VERSION) {
            $result = true;
        } else {
            $result = false;
        }
        $data = compact('result');

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * アプリのログオン処理API。
     *
     * URL:/ASPIT_BASE/food/app_api/app/logon/ と対応。
     *
     * @return Response
     */
    public function logon(): Response
    {
        $this->request->allowMethod(['post']);
        $requestData = json_decode(file_get_contents("php://input"), true);
        $this->logger->debug('AppController->logon : POST JSON＝' . var_export($requestData, true));

        //ログオン処理メイン
        $data = $this->logonMain($requestData);

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * ログオン処理メイン。
     *
     * @param array $requestData リクエストのJSONデータ
     * @return array ログオン処理結果
     */
    private function logonMain(array $requestData): array
    {

        try {
            //・メンテナンス中はログオン不可
            $dao = new AppAuthDao($this);
            if ($dao->selectIsMaintenance()) {
                $this->logger->debug('AppController->logon：メンテナンス中につき、ログオン不可。');
                return ['result' => false, 'message' => "メンテナンス中のため、ログオンできません。\nメンテナンスの終了までお待ちください。"];
            }

            //・バリデーションチェック
            $requestData += ['kigyoCode' => '', 'employeeCode' => '', 'password' => '', 'fcmToken' => ''];
            $kigyoCode = $requestData['kigyoCode'];
            $employeeCode = $requestData['employeeCode'];
            $password = $requestData['password'];
            $fcmToken = $requestData['fcmToken'];
            if (!is_numeric($kigyoCode)) {
                return ['result' => false, 'message' => '企業コードが数字ではありません。'];
            }
            if (!is_numeric($employeeCode)) {
                return ['result' => false, 'message' => '従業員コードが数字ではありません。'];
            }

            //・従業員情報を取得する
            try {
                $employee = $dao->selectEmployee($kigyoCode, $employeeCode);
            } catch (AspitNoRecordException $e) {
                return ['result' => false, 'message' => '企業コードまたは従業員コードまたはパスワードの入力内容が不正です。'];
            }

            //・ログオン要求を検証
            if ($employee['パスワードハッシュ']) {
                if (password_verify($password, $employee['パスワードハッシュ'])) {
                    //パスワード検証ＯＫ
                    return [
                        'result'          => true,
                        'requirePassword' => false,
                        'message'         => '',
                        'token'           => $this->createAccessToken($dao, $employee, $fcmToken),
                    ];
                }
            } else {
                if ($employee['生年月日'] && $employee['生年月日'] < '9999/99/99') {
                    $birthday = str_replace('/', '', $employee['生年月日']);
                    if ($password == $birthday) {
                        //初回ログオンＯＫ・パスワード設定の要求が必要
                        return [
                            'result'          => true,
                            'requirePassword' => true,
                            'message'         => '',
                            'token'           => $this->createAccessToken($dao, $employee, $fcmToken),
                        ];
                    }
                } else {
                    return ['result' => false, 'message' => '生年月日が設定されていないためログオンできません。\n店舗に問い合わせてください。'];
                }
            }
            return ['result' => false, 'message' => '企業コードまたは従業員コードまたはパスワードの入力内容が不正です。'];
        } catch (AspitException $e) {
            $this->logger->error('AppController->logon：サーバ処理エラー', $e);
            return ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }
    }

    /**
     * [Z_APPログオン情報]への登録および、アクセストークンの生成処理。
     *
     * @param AppAuthDao $dao      DAO
     * @param array      $employee 従業員情報
     * @param string     $fcmToken FCMトークン
     * @return string アクセストークン
     * @throws AspitException DBエラー発生時
     */
    private function createAccessToken(AppAuthDao $dao, array $employee, string $fcmToken): string
    {
        return $this->transaction(function () use ($dao, $employee, $fcmToken) {
            return $dao->insertZAppLogonInformation($employee, $fcmToken);
        });
    }
}
