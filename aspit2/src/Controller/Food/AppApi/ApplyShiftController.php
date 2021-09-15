<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi;

use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\AppApi\Dao\ApplyShiftDao;
use Cake\Event\Event;
use Cake\Http\Response;
use DateTimeImmutable;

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
     * 最古日：システム日付の翌日
     * 最新日：システム日付＋３か月の月末日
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
        $to = $baseDate->modify('-' . $baseDate->format('w') . ' day')->modify('+41 day');
        //$this->logger->debug('ApplyShiftController->list : to＝' . $to->format(DateTimeUtility::DATE));
        //$this->logger->debug('ApplyShiftController->list : fromLimit＝' . $fromLimit->format(DateTimeUtility::DATE));
        //$this->logger->debug('ApplyShiftController->list : toLimit＝' . $toLimit->format(DateTimeUtility::DATE));

        try {
            if ($baseDate <= $toLimit && $to >= $fromLimit) {
                if ($to > $toLimit) {
                    $to = $toLimit;
                }
                $from = $baseDate;
                if ($from < $fromLimit) {
                    $from = $fromLimit;
                }
                $this->logger->debug("ApplyShiftController->list : from＝{$from->format(DateTimeUtility::DATE)} to＝{$to->format(DateTimeUtility::DATE)}");
                $list = $this->getListLogic($from, $to);
            } else {
                //抽出範囲外
                $list = [];
            }
            $data = ['result' => true, 'message' => '', 'list' => $list];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('ApplyShiftController->list()：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * 勤怠申請データリスト取得処理
     *
     * ※$fromと$toが降順なことに注意
     *
     * @param DateTimeImmutable $from 開始日付
     * @param DateTimeImmutable $to   終了日付
     * @return array 勤怠申請データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getListLogic(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $accessData = $this->getAspitAppAccessData();

        $dao = new ApplyShiftDao($this);

        //・シフト申請期限日取得
        $kintaiMaster = $dao->selectKintaiMaster($accessData);
        $shiftLimitDate = $this->caluculateShiftLimitDate($kintaiMaster);

        //・シフト・休暇申請データ取得
        $shiftDefaultMap = $dao->selectShiftApplyDefault($accessData, $from->format(DateTimeUtility::DATE), $to->format(DateTimeUtility::DATE), $shiftLimitDate);
        $shiftMap = $dao->selectShiftApplyList($accessData, $from->format(DateTimeUtility::DATE), $to->format(DateTimeUtility::DATE), $shiftLimitDate);

        $list = [];
        $tmpDate = $from;
        while ($tmpDate <= $to) {
            $targetDate = $tmpDate->format(DateTimeUtility::DATE);
            if (array_key_exists($targetDate, $shiftMap)) {
                //シフト・休暇申請データリスト
                $targetList = $shiftMap[$targetDate];
                $applyData = [
                    'targetDate'   => $targetDate,
                    'editable'     => $targetList[0]['editable'],
                    'shiftType'    => 0,
                    'workTypeCode' => $targetList[0]['workTypeCode'],
                    'workTypeName' => $targetList[0]['workTypeName'],
                    'workTypeAbbr' => $targetList[0]['workTypeAbbr'],
                    'workTimeF'    => '',
                    'workTimeT'    => '',
                    'rest1TimeF'   => '',
                    'rest1TimeT'   => '',
                    'rest2TimeF'   => '',
                    'rest2TimeT'   => '',
                    'rest3TimeF'   => '',
                    'rest3TimeT'   => '',
                    'reason'       => $targetList[0]['理由'],
                ];
                if ($targetList[0]['出勤OKﾌﾗｸﾞ'] == 1) {
                    //おまかせ
                    $applyData['shiftType'] = 0;
                } else if ($targetList[0]['workState'] == 1) {
                    //休暇
                    $applyData['shiftType'] = 2;
                } else {
                    //出勤
                    $applyData['shiftType'] = 1;
                    $applyData['workTimeF'] = $targetList[0]['出勤時間'];
                    $applyData['workTimeT'] = $targetList[0]['退勤時間'];
                    if (count($targetList) > 1) {
                        $applyData['rest1TimeF'] = $targetList[0]['退勤時間'];
                        $applyData['rest1TimeT'] = $targetList[1]['出勤時間'];
                        $applyData['workTimeT'] = $targetList[1]['退勤時間'];
                    }
                    if (count($targetList) > 2) {
                        $applyData['rest2TimeF'] = $targetList[1]['退勤時間'];
                        $applyData['rest2TimeT'] = $targetList[2]['出勤時間'];
                        $applyData['workTimeT'] = $targetList[2]['退勤時間'];
                    }
                    if (count($targetList) > 3) {
                        $applyData['rest3TimeF'] = $targetList[2]['退勤時間'];
                        $applyData['rest3TimeT'] = $targetList[3]['出勤時間'];
                        $applyData['workTimeT'] = $targetList[3]['退勤時間'];
                    }
                }
            } else {
                //申請データ無し時はデフォルトを設定
                $applyData = $shiftDefaultMap[$targetDate];
            }

            $this->logger->debug("ApplyShiftController->getListLogic : targetDate＝" . $targetDate . " applyData[workTypeCode]＝" . $applyData['workTypeCode']);
            $list[] = $applyData;
            $tmpDate = $tmpDate->modify('+1 day');
        }
        return $list;
    }

    /**
     * シフト申請期限日の算出処理。
     *
     * @param KintaiMaster $kintaiMaster 勤怠マスタのレコードデータ
     * @return string シフト申請期限日（※期限なし時はシステム日付）
     */
    private function caluculateShiftLimitDate(KintaiMaster $kintaiMaster): string
    {
        $shiftLimitDay = $kintaiMaster->getByColName('ｼﾌﾄ申請締');
        $shiftLimitKubun = $kintaiMaster->getByColName('ｼﾌﾄ申請締区分');
        if ($shiftLimitDay == '0') {
            return date_create_immutable('today')->format(DateTimeUtility::DATE);
        } else {
            if ($shiftLimitKubun == '1') {
                return date_create_immutable("today +$shiftLimitDay week")->format(DateTimeUtility::DATE);
            } else {
                return date_create_immutable("today +$shiftLimitDay day")->format(DateTimeUtility::DATE);
            }
        }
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
        $this->logger->operation('シフト・休暇申請');

        try {
            $data = $this->transaction(function () use ($requestData) {
                $accessData = $this->getAspitAppAccessData();

                $dao = new ApplyShiftDao($this);

                //・シフト申請期限日取得
                $kintaiMaster = $dao->selectKintaiMaster($accessData);
                $shiftLimitDate = $this->caluculateShiftLimitDate($kintaiMaster);

                $targetDate = $requestData['targetDate'];
                if ($targetDate < $shiftLimitDate) {
                    //シフト申請期限日を超過
                    return ['result' => false, 'message' => "シフト申請期限（{$shiftLimitDate}）を過ぎているため、申請できません。"];
                }

                $applyDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //・勤怠申請データ事前削除
                $dao->deleteShiftApply($accessData, $targetDate);
                //・勤怠申請データ登録
                $dao->insertShiftApply($accessData, $requestData, $applyDateTime);

                return ['result' => true, 'message' => ''];
            });
        } catch (AspitException $e) {
            $this->logger->error('ApplyWorkController->apply()：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => "サーバ処理エラーが発生しました。\nしばらく時間をあけてから再度実行してください。\n問題が解決しない場合は、お手数ですが店舗までお問い合わせください。"];
        }

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }
}
