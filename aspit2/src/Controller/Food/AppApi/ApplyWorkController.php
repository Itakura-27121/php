<?php

namespace App\Controller\Food\AppApi;

use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\AppApi\Dao\ApplyWorkDao;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * モバイルアプリ用APIの勤怠申請画面関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/apply-work/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 by 吉村
 */
class ApplyWorkController extends BaseAppApiController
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
     * マスタデータ群取得API
     *
     * URL:/ASPIT_BASE/food/app_api/apply-work/masters と対応。
     *
     * @return Response
     */
    public function masters(): Response
    {
        $this->request->allowMethod(['get']);
        $this->logger->debug('ApplyWorkController->masters()');
        $this->logger->operation('勤怠申請関連マスタ取得');

        $accessData = $this->getAspitAppAccessData();

        try {
            $dao = new ApplyWorkDao($this);

            //・まるめ分の取得
            $kintaiMaster = $dao->selectKintaiMaster($accessData->kigyoCode(), $accessData->tenpoCode());

            //・勤務区分の取得
            list($workTypeWorkList, $workTypeHolidayList) = $dao->selectWorkTypeList($accessData, $kintaiMaster);

            $data = [
                'result'              => true,
                'message'             => '',
                'minuteIntervalWorkF' => $kintaiMaster->getByColName('出勤時間まるめ分'),
                'minuteIntervalWorkT' => $kintaiMaster->getByColName('退勤時間まるめ分'),
                'minuteIntervalRest'  => $kintaiMaster->getByColName('休憩時間まるめ分'),
                'workTypeWorkList'    => $workTypeWorkList,
                'workTypeHolidayList' => $workTypeHolidayList,
            ];
        } catch (AspitDatabaseException $e) {
            $data = ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * 勤怠申請データリスト取得
     *
     * URL:/ASPIT_BASE/food/app_api/apply-work/list?baseDate={baseDate} と対応。
     *
     * @return Response
     */
    public function list(): Response
    {
        $this->request->allowMethod(['get']);
        $baseDate = date_create_immutable($this->getRequest()->getQuery('baseDate', 'today'));
        $this->logger->debug('ApplyWorkController->list : baseDate＝' . $baseDate->format(DateTimeUtility::DATE));

        //日付範囲を算出
        $fromLimit = date_create_immutable('today');
        $toLimit = date_create_immutable('today - 3 month')->modify('first day of');
        $to = $baseDate->modify('-' . $baseDate->format('w') . ' day')->modify('-28 day');
        $list = [];
        $this->logger->debug('ApplyWorkController->list : to＝' . $to->format(DateTimeUtility::DATE));
        $this->logger->debug('ApplyWorkController->list : fromLimit＝' . $fromLimit->format(DateTimeUtility::DATE));
        $this->logger->debug('ApplyWorkController->list : toLimit＝' . $toLimit->format(DateTimeUtility::DATE));

        if ($baseDate >= $toLimit && $to <= $fromLimit) {
            if ($to < $toLimit) {
                $to = $toLimit;
            }
            $this->logger->debug('ApplyWorkController->list : to＝' . $to->format(DateTimeUtility::DATE));

            //TODO: DB処理の実装

            $tmpDate = $baseDate;
            while ($tmpDate >= $to) {
                $applyData = [
                    'targetDate'   => $tmpDate->format(DateTimeUtility::DATE),
                    'applyStatus'  => 0,
                    'workTypeCode' => 0,
                    'workTypeName' => '出勤',
                    'tenpoCode'    => 1,
                    'tenpoName'    => '店舗Ａ',
                    'bushoCode'    => 1,
                    'bushoName'    => 'ホール',
                    'workTimeF'    => '10:00',
                    'workTimeT'    => '18:00',
                    'rest1TimeF'   => '12:00',
                    'rest1TimeT'   => '13:00',
                    'rest2TimeF'   => '',
                    'rest2TimeT'   => '',
                    'rest3TimeF'   => '',
                    'rest3TimeT'   => '',
                    'reason'       => '理由参肆伍陸質捌玖拾壱弐参肆伍',
                    'ouen'         => [
                        [
                            'tenpoCode' => 1234,
                            'tenpoName' => '店舗名称伍陸質捌玖拾壱弐参肆伍',
                            'bushoCode' => 1234,
                            'bushoName' => '部署名称',
                            'ouenTimeF' => '15:00',
                            'ouenTimeT' => '18:00',
                        ],
                    ],
                ];
                if (in_array($tmpDate->format('w'), ['0', '6'])) {
                    $applyData['workTypeCode'] = 1;
                    $applyData['workTypeName'] = '休暇';
                    $applyData['workTimeF'] = '';
                    $applyData['workTimeT'] = '';
                    $applyData['rest1TimeF'] = '';
                    $applyData['rest1TimeT'] = '';
                    $applyData['ouen'] = [];
                }

                $list[] = $applyData;
                $tmpDate = $tmpDate->modify('-1 day');
            }
        } else {
            //抽出範囲外
        }

        $data = [
            'result'  => true,
            'message' => '',
            'list'    => $list,
        ];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * 応援先リスト取得API
     *
     * URL:/ASPIT_BASE/food/app_api/apply-work/ouen-saki-list と対応。
     *
     * @return Response
     */
    public function ouenSakiList(): Response
    {
        $this->request->allowMethod(['get']);
        $baseDate = $this->getRequest()->getQuery('baseDate', 'today');
        $this->logger->debug('ApplyWorkController->ouenSakiList() : baseDate＝' . $baseDate);

        $accessData = $this->getAspitAppAccessData();

        try {
            $dao = new ApplyWorkDao($this);

            //・応援先店舗リストの取得
            $tenpoList = $dao->selectOuenSakiTenpoList($accessData->kigyoCode(), $accessData->employeeCode(), $baseDate);

            //・応援先部署リストの取得
            $bushoList = $dao->selectOuenSakiBushoList($accessData->kigyoCode(), $tenpoList);

            //※応援先部署にない店舗を応援先店舗から除去
            $tmpTenpoList = array_unique(array_map(function ($busho) {
                return $busho['tenpoCode'];
            }, $bushoList));
            $tenpoList = array_filter($tenpoList, function($tenpo) use ($tmpTenpoList) {
                return in_array($tenpo['tenpoCode'], $tmpTenpoList);
            });

            $data = [
                'result'    => true,
                'message'   => '',
                'tenpoList' => $tenpoList,
                'bushoList' => $bushoList,
            ];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('ApplyWorkController->ouenSakiList()：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * 勤怠申請
     *
     * URL:/ASPIT_BASE/food/app_api/apply-work/apply と対応。
     *
     * @return Response
     */
    public function apply(): Response
    {
        $this->request->allowMethod(['post']);
        $requestData = json_decode(file_get_contents("php://input"), true);
        $this->logger->debug('ApplyWorkController->apply : POST JSON＝' . var_export($requestData, true));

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

    /**
     * 勤怠申請取消
     *
     * URL:/ASPIT_BASE/food/app_api/apply-work/cancel と対応。
     *
     * @return Response
     */
    public function cancel(): Response
    {
        $this->request->allowMethod(['post']);
        $requestData = json_decode(file_get_contents("php://input"), true);
        $this->logger->debug('ApplyWorkController->cancel : POST JSON＝' . var_export($requestData, true));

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
