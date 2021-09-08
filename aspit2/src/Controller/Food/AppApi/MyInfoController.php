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
 * モバイルアプリ用APIのエントリ関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/my-info/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 by 吉村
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
        $this->request->allowMethod(['get']);
        $accessData = $this->getAspitAppAccessData();

        //TODO: 必要な情報をＤＢから取得
        $data = [
            'result'              => true,
            'message'             => '',
            'kigyoName'           => $accessData->logonComName(),
            'tenpoName'           => $accessData->logonBrcName(),
            'employeeName'        => $accessData->logonUserName(),
            'enableApplyWork'     => true,
            'enableApplyShift'    => true,
            'enableApplyRest'     => true,
            'shiftLimitMessage'   => '5月度シフト申請締め切り：2021/04/20',
            'applyWorkSubTitle'   => '打刻忘れが2件あります',
            'applyShiftSubTitle'  => '5月度のシフト申請をしてください',
            'workSubTitle'        => '次回は4/12(火)の11時よりA店で勤務予定です',
            'beforeMonthRange'    => '前月度（2021/03/01～2021/03/31）',
            'beforeMonthDetails'  => [
                '勤務日数：16日',
                '勤務時間：105時間',
                '概算給与：126,000円',
            ],
            'currentMonthRange'   => '当月度（2021/04/01～2021/04/30）',
            'currentMonthDetails' => [
                '勤務日数：8日',
                '勤務時間：52.5時間',
                '概算給与：63,000円',
            ],
        ];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * ログオン確認用API
     *
     * URL:/ASPIT_BASE/food/app_api/my-info/check と対応。
     *
     * @return Response
     */
    public function check(): Response
    {
        $this->request->allowMethod(['get']);
        $data = ['result' => true, 'message' => ''];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * Fcmトークン更新用API
     *
     * URL:/ASPIT_BASE/food/app_api/my-info/fcm-token と対応。
     *
     * @return Response
     */
    public function fcmToken(): Response
    {
        $this->request->allowMethod(['post']);
        $requestData = json_decode(file_get_contents("php://input"), true) + ['fcmToken' => ''];
        $this->logger->debug('MyInfoController->logon : POST JSON＝' . var_export($requestData, true));

        try {
            $dao = new AppAuthDao($this);
            $accessData = $this->getAspitAppAccessData();
            $dao->updateFcmToken($accessData->accessToken(), $requestData['fcmToken']);
            $data = ['result' => true, 'message' => ''];
        } catch (AspitDatabaseException $ignore) {
            $data = ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * ログオフ用API
     *
     * URL:/ASPIT_BASE/food/app_api/my-info/log-off と対応。
     *
     * @return Response
     */
    public function logOff(): Response
    {
        $this->request->allowMethod(['post']);
        try {
            $dao = new AppAuthDao($this);
            $accessData = $this->getAspitAppAccessData();
            $dao->deleteZAPPLogonInformation($accessData->accessToken());
            $data = ['result' => true, 'message' => ''];
        } catch (AspitDatabaseException $ignore) {
            $data = ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }
}
