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
 * このクラスのAPIはアクセストークン無しで呼び出す前提
 * URL:/ASPIT_BASE/food/app_api/app/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発
 */
class AppController extends BaseAppApiController
{
    /** 動作許容バージョン */
    private const ALLOWABLE_VERSION = '1.0.0';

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
        $contents = json_decode(file_get_contents("php://input"), true);
        $this->logger->debug('AppController->version : POST JSON＝' . var_export($contents, true));

        if ($contents['version'] >= self::ALLOWABLE_VERSION) {
            $result = true;
        } else {
            $result = false;
        }
        $data = compact('result');

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data,JSON_UNESCAPED_UNICODE));
        return $this->response;
    }
}
