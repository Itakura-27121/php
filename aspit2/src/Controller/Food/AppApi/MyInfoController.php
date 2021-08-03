<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi;

use Cake\Http\Response;

/**
 * モバイルアプリ用APIのエントリ関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/my-info/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発
 */
class MyInfoController extends BaseAppApiController
{
    /**
     * アクセスユーザデータ取得API
     *
     * URL:/ASPIT_BASE/food/app_api/my-info/ と対応。
     *
     * @return Response
     */
    public function index(): Response
    {
        $accessData = $this->getAspitSession();

        $data = [
            'result'       => true,
            'message'      => '',
            'kigyoName'    => $accessData->logonComName(),
            'tenpoName'    => $accessData->logonBrcName(),
            'employeeName' => $accessData->logonUserName(),
        ];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }
}
