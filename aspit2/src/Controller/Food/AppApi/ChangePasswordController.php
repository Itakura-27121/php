<?php

namespace App\Controller\Food\AppApi;

use Cake\Http\Response;

/**
 * モバイルアプリ用APIのパスワード変更画面関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/change-password/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発
 */
class ChangePasswordController extends BaseAppApiController
{
    /**
     * パスワード変更
     *
     * URL:/ASPIT_BASE/food/app_api/change-password/change と対応。
     *
     * @return Response
     */
    public function change(): Response
    {
        $this->request->allowMethod(['post']);
        $requestData = json_decode(file_get_contents("php://input"), true);
        $this->logger->debug('ApplyShiftController->apply : POST JSON＝' . var_export($requestData, true));

        //TODO: DB処理の実装

        $data = [
            'result'  => true,
            'message' => '',
        ];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }
}
