<?php

namespace App\Controller\Food\AppApi;

use App\Common\Utility\DateTimeUtility;
use Cake\Http\Response;

/**
 * モバイルアプリ用APIのシフト・休暇申請画面関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/apply-shift/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発
 */
class ApplyShiftController extends BaseAppApiController
{
    /**
     * マスタデータ群取得API
     *
     * URL:/ASPIT_BASE/food/app_api/apply-shift/masters と対応。
     *
     * @return Response
     */
    public function masters(): Response
    {
        $this->request->allowMethod(['get']);
        //$accessData = $this->getAspitSession();

        //TODO: DB処理の実装

        $data = [
            'result'              => true,
            'message'             => '',
            'workTypeWorkList'    => [
                ['workTypeCode' => 0, 'workTypeName' => '通常', 'workTypeAbbr' => '通常'],
                ['workTypeCode' => 1, 'workTypeName' => '休出', 'workTypeAbbr' => '休出'],
            ],
            'workTypeHolidayList' => [
                ['workTypeCode' => 2, 'workTypeName' => '公休', 'workTypeAbbr' => '公休'],
                ['workTypeCode' => 3, 'workTypeName' => '有休', 'workTypeAbbr' => '有休'],
                ['workTypeCode' => 4, 'workTypeName' => '代替休暇・無断欠勤', 'workTypeAbbr' => '代・無'],
                ['workTypeCode' => 5, 'workTypeName' => '欠勤', 'workTypeAbbr' => '欠勤'],
                ['workTypeCode' => 6, 'workTypeName' => '忌引・慶弔', 'workTypeAbbr' => '忌・慶'],
            ],
        ];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    //とりあえず暫定
    const SHIFT_TYPE_ENTRUST = 0;
    const SHIFT_TYPE_WORK    = 1;
    const SHIFT_TYPE_HOLIDAY = 2;

    /**
     * シフト・休暇申請データリスト取得
     *
     * URL:/ASPIT_BASE/food/app_api/apply-shift/list?baseDate={baseDate} と対応。
     *
     * @return Response
     */
    public function list(): Response
    {
        $this->request->allowMethod(['get']);
        $baseDate = date_create_immutable($this->getRequest()->getQuery('baseDate', 'today'));
        $this->logger->debug('ApplyShiftController->list : baseDate＝' . $baseDate->format(DateTimeUtility::DATE));

        //日付範囲を算出
        $fromLimit = date_create_immutable('tomorrow');
        $toLimit = date_create_immutable('today + 3 month')->modify('last day of');
        $to = $baseDate->modify('-' . $baseDate->format('w') . ' day')->modify('+34 day');
        $list = [];
        $this->logger->debug('ApplyShiftController->list : to＝' . $to->format(DateTimeUtility::DATE));
        $this->logger->debug('ApplyShiftController->list : fromLimit＝' . $fromLimit->format(DateTimeUtility::DATE));
        $this->logger->debug('ApplyShiftController->list : toLimit＝' . $toLimit->format(DateTimeUtility::DATE));

        if ($baseDate <= $toLimit && $to >= $fromLimit) {
            if ($to > $toLimit) {
                $to = $toLimit;
            }
            $this->logger->debug('ApplyShiftController->list : to＝' . $to->format(DateTimeUtility::DATE));

            //TODO: DB処理の実装

            $tmpDate = $baseDate;
            while ($tmpDate <= $to) {
                $applyData = [
                    'targetDate'   => $tmpDate->format(DateTimeUtility::DATE),
                    'applyStatus'  => 0,
                    'shiftType'    => self::SHIFT_TYPE_WORK,
                    'workTypeCode' => 0,
                    'workTypeName' => '通常',
                    'workTypeAbbr' => '通常',
                    'workTimeF'    => '10:00',
                    'workTimeT'    => '18:00',
                    'rest1TimeF'   => '12:00',
                    'rest1TimeT'   => '13:00',
                    'rest2TimeF'   => '',
                    'rest2TimeT'   => '',
                    'rest3TimeF'   => '',
                    'rest3TimeT'   => '',
                    'reason'       => '理由参肆伍陸質捌玖拾壱弐参肆伍',
                ];
                if (in_array($tmpDate->format('w'), ['0', '6'])) {
                    $applyData['shiftType'] = self::SHIFT_TYPE_HOLIDAY;
                    $applyData['workTypeCode'] = 2;
                    $applyData['workTypeName'] = '公休';
                    $applyData['workTypeAbbr'] = '公休';
                    $applyData['workTimeF'] = '';
                    $applyData['workTimeT'] = '';
                    $applyData['rest1TimeF'] = '';
                    $applyData['rest1TimeT'] = '';
                }

                $list[] = $applyData;
                $tmpDate = $tmpDate->modify('+1 day');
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
     * シフト・休暇申請
     *
     * URL:/ASPIT_BASE/food/app_api/apply-shift/apply と対応。
     *
     * @return Response
     */
    public function apply(): Response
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

    /**
     * シフト・休暇申請取消
     *
     * URL:/ASPIT_BASE/food/app_api/apply-shift/cancel と対応。
     *
     * @return Response
     */
    public function cancel(): Response
    {
        $this->request->allowMethod(['post']);
        $requestData = json_decode(file_get_contents("php://input"), true);
        $this->logger->debug('ApplyShiftController->cancel : POST JSON＝' . var_export($requestData, true));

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
