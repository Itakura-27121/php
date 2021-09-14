<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi;

use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\AppApi\Dao\AppAuthDao;
use App\Controller\Food\AppApi\Dao\MyInfoDao;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * モバイルアプリ用APIのログオンユーザ情報関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/my-info/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 by 吉村
 */
class MyInfoController extends BaseAppApiController
{
    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event): ?Response
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * ログオンユーザデータ取得API
     *
     * URL:/ASPIT_BASE/food/app_api/my-info/ と対応。
     *
     * @return Response
     */
    public function index(): Response
    {
        $this->request->allowMethod(['get']);
        $this->logger->debug('MyInfoController->index()');

        $accessData = $this->getAspitAppAccessData();

        try {
            $dao = new MyInfoDao($this);

            //・勤怠マスタの取得
            $kintaiMaster = $dao->selectKintaiMaster($accessData);
            if ($accessData->isShain()) {
                $shimeDay = $kintaiMaster->getByColName('締日');
            } else {
                $shimeDay = $kintaiMaster->getByColName('締日PA');
            }
            //月度開始日、月度終了日(yyyy/MM/dd)の取得
            $currentGetsudoDate = $this->getGetsudoDateByDate('today', $shimeDay);
            $before = date_create_immutable($currentGetsudoDate['from'])->modify('-1 day')->format(DateTimeUtility::DATE);
            $beforeGetsudoDate = $this->getGetsudoDateByDate($before, $shimeDay);

            //・シフト申請通知データの取得
            list($shiftLimitMessage, $applyShiftSubTitle) = $dao->selectApplyShiftMessage($accessData, $kintaiMaster);

            //・勤怠申請メッセージの取得
            $applyWorkSubTitle = $dao->selectApplyWorkMessage($accessData, $kintaiMaster);

            //・次回勤務予定の取得
            $workSubTitle = $dao->selectWorkMessage($accessData);

            //・勤務実績の取得
            $beforeMonthDetails = $dao->selectMonthDetails($accessData, $kintaiMaster, $beforeGetsudoDate['from'], $beforeGetsudoDate['to']);
            $currentMonthDetails = $dao->selectMonthDetails($accessData, $kintaiMaster, $currentGetsudoDate['from'], $currentGetsudoDate['to']);

            $data = [
                'result'              => true,
                'message'             => '',
                'kigyoName'           => $accessData->logonComName(),
                'tenpoName'           => $accessData->logonBrcName(),
                'employeeName'        => $accessData->logonUserName(),
                'enableApplyWork'     => boolval($kintaiMaster->getByColName('勤怠申請使用フラグ')),
                'enableApplyShift'    => boolval($kintaiMaster->getByColName('シフト申請使用フラグ')),
                'enableApplyRest'     => boolval($kintaiMaster->getByColName('休暇申請使用フラグ')),
                'shiftLimitMessage'   => $shiftLimitMessage,
                'applyWorkSubTitle'   => $applyWorkSubTitle,
                'applyShiftSubTitle'  => $applyShiftSubTitle,
                'workSubTitle'        => $workSubTitle,
                'beforeMonthRange'    => sprintf('前月度（%s～%s）', $beforeGetsudoDate['from'], $beforeGetsudoDate['to']),
                'beforeMonthDetails'  => $beforeMonthDetails,
                'currentMonthRange'   => sprintf('当月度（%s～%s）', $currentGetsudoDate['from'], $currentGetsudoDate['to']),
                'currentMonthDetails' => $currentMonthDetails,
            ];
        } catch (AspitDatabaseException $ignore) {
            $data = ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }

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

    use GetsudoTrait;
}
