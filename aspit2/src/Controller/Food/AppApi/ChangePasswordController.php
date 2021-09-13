<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi;

use App\Common\Exception\AspitDatabaseException;
use App\Controller\Food\AppApi\Dao\AppAuthDao;
use Cake\Http\Response;

/**
 * モバイルアプリ用APIのパスワード変更画面関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/change-password/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 by 吉村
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
        $this->logger->debug('ChangePasswordController->change : POST JSON＝' . var_export($requestData, true));
        $this->logger->operation('パスワード変更');

        try {
            $dao = new AppAuthDao($this);
            $passwordHash = password_hash($requestData['password'], PASSWORD_DEFAULT);
            $dao->mergeMAppPassword($this->getAspitAppAccessData(), $passwordHash);
            $data = ['result' => true, 'message' => ''];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('ChangePasswordController->change：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }
}
