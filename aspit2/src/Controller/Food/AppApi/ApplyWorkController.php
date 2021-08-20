<?php

namespace App\Controller\Food\AppApi;

use App\Common\Utility\DateTimeUtility;
use Cake\Http\Response;

/**
 * モバイルアプリ用APIの勤怠申請画面関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/apply-work/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発
 */
class ApplyWorkController extends BaseAppApiController
{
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
        //$accessData = $this->getAspitSession();

        //TODO: DB処理の実装

        $data = [
            'result'    => true,
            'message'   => '',
            'tenpoList' => [
                ['tenpoCode' => 1, 'tenpoName' => '店舗Ａ'],
                ['tenpoCode' => 1234, 'tenpoName' => '店舗名称伍陸質捌玖拾壱弐参肆伍'],
            ],
            'bushoList' => [
                ['tenpoCode' => 1, 'bushoCode' => 1, 'bushoName' => 'ホール'],
                ['tenpoCode' => 1, 'bushoCode' => 2, 'bushoName' => 'キッチン'],
                ['tenpoCode' => 1, 'bushoCode' => 1234, 'bushoName' => '部署名称伍陸質捌玖拾壱弐参肆伍'],
                ['tenpoCode' => 1234, 'bushoCode' => 1234, 'bushoName' => '部署名称伍陸質捌玖拾壱弐参肆伍'],
            ],
        ];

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
        $from = $baseDate->modify('-' . $baseDate->format('w') . ' day')->modify('+6 day');
        $to = $from->modify('-34 day');
        $list = [];
        $this->logger->debug('ApplyWorkController->list : from＝' . $from->format(DateTimeUtility::DATE));
        $this->logger->debug('ApplyWorkController->list : to＝' . $to->format(DateTimeUtility::DATE));
        $this->logger->debug('ApplyWorkController->list : fromLimit＝' . $fromLimit->format(DateTimeUtility::DATE));
        $this->logger->debug('ApplyWorkController->list : toLimit＝' . $toLimit->format(DateTimeUtility::DATE));

        if ($from >= $toLimit && $to <= $fromLimit) {
            if ($from > $fromLimit) {
                $from = $fromLimit;
            }
            if ($to < $toLimit) {
                $to = $toLimit;
            }
            $this->logger->debug('ApplyWorkController->list : from＝' . $from->format(DateTimeUtility::DATE));
            $this->logger->debug('ApplyWorkController->list : to＝' . $to->format(DateTimeUtility::DATE));

            //TODO: DB処理の実装

            $tmpDate = $from;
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
                            'bushoName' => '部署名称伍陸質捌玖拾壱弐参肆伍',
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
