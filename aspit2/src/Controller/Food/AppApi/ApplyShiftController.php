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
use App\Controller\Food\AppApi\Dao\ApplyShiftDao;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * モバイルアプリ用APIのシフト・休暇申請画面関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/apply-shift/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 by 吉村
 */
class ApplyShiftController extends BaseAppApiController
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
     * URL:/ASPIT_BASE/food/app_api/apply-shift/masters と対応。
     *
     * @return Response
     */
    public function masters(): Response
    {
        $this->request->allowMethod(['get']);
        $this->logger->debug('ApplyShiftController->masters()');
        $this->logger->operation('シフト・休暇申請関連マスタ取得');

        $accessData = $this->getAspitAppAccessData();

        try {
            $dao = new ApplyShiftDao($this);

            //・マスタ設定情報取得
            $kintaiMaster = $dao->selectKintaiMaster($accessData);
            $shiftStartTime = $dao->selectShiftStartTime($accessData, $kintaiMaster);

            //・勤務区分の取得
            list($workTypeWorkList, $workTypeHolidayList) = $dao->selectWorkTypeList($accessData, $kintaiMaster);

            //・シフトパターン取得
            $shiftPatternList = $dao->selectShiftPatternList($accessData);

            $data = [
                'result'              => true,
                'message'             => '',
                'enableApplyShift'    => $kintaiMaster->getByColName('シフト申請使用フラグ'),
                'enableApplyRest'     => $kintaiMaster->getByColName('休暇申請使用フラグ'),
                'shiftStartTime'      => $shiftStartTime,
                'workTypeWorkList'    => $workTypeWorkList,
                'workTypeHolidayList' => $workTypeHolidayList,
                'shiftPatternList'    => $shiftPatternList,
            ];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('ApplyWorkController->masters()：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }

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
}
