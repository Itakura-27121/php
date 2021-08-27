<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi;

use Cake\Http\Response;
use Exception;

/**
 * モバイルアプリ用APIのエントリ関連コントローラー。
 *
 * このクラスのAPIはアクセストークン無しで呼び出す前提
 * URL:/ASPIT_BASE/food/app_api/app/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発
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
        //TODO: メンテナンス中はログオン不可

        //・バリデーションチェック
        $requestData += ['kigyoCode' => '', 'employeeCode' => '', 'password' => '', 'fcmToken' => ''];
        $kigyoCode = $requestData['kigyoCode'];
        $employeeCode = $requestData['employeeCode'];
        $password = $requestData['password'];
        if (!is_numeric($kigyoCode)) {
            return ['result' => false, 'message' => '企業コードが数字ではありません'];
        }
        if (!is_numeric($employeeCode)) {
            return ['result' => false, 'message' => '従業員コードが数字ではありません'];
        }

        //TODO: ＤＢを参照してログオン要求を検証（本来はDBから$hashを取得）
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if ($hash) {
            if (password_verify($password, $hash)) {
                //パスワード検証ＯＫ
                return [
                    'result'          => true,
                    'requirePassword' => false,
                    'message'         => '',
                    'token'           => $this->createToken($requestData),
                ];
            }
        } else {
            $birthday = '1900/01/01';
            if ($password == $birthday) {
                //初回ログオンＯＫ・パスワード設定の要求が必要
                return [
                    'result'          => true,
                    'requirePassword' => true,
                    'message'         => '',
                    'token'           => $this->createToken($requestData),
                ];
            }
        }
        return ['result' => false, 'message' => '企業コードまたは従業員コードまたはパスワードの入力内容が不正です'];
    }

    /**
     * アクセストークン生成処理
     *
     * @param array $requestData リクエストデータ
     * @return string トークン文字列
     */
    private function createToken(array $requestData): string
    {
        //TODO: トークン文字列を生成してＤＢに登録
        return '[abcdefghijklmnopqrstuvwxyz1234567890!"#$%&()=~|`{+*}<>?_,.]';
    }
}
