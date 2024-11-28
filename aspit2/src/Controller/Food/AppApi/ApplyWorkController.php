<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi;

use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\AppApi\Dao\ApplyWorkDao;
use Cake\Event\Event;
use Cake\Http\Response;
use DateTimeImmutable;

/**
 * モバイルアプリ用APIの勤怠申請画面関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/apply-work/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 by 新規作成 吉村
 * @version  Rev 23.7.31  V2A9-867 Aspitimeで勤怠申請ができない（help-9807） by 松尾
 * @version  Rev 24.11.28 V2A9-1158 勤怠シフトアプリの申請機能強化_フェーズ２（s-1176） by 吉村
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
            $kintaiMaster = $dao->selectKintaiMaster($accessData);

            //・勤務区分の取得
            list($workTypeWorkList, $workTypeHolidayList) = $dao->selectWorkTypeList($accessData, $kintaiMaster);

            $data = [
                'result'              => true,
                'message'             => '',
                'minuteIntervalWorkF' => intval($kintaiMaster->getByColName('出勤時間まるめ分')),
                'minuteIntervalWorkT' => intval($kintaiMaster->getByColName('退勤時間まるめ分')),
                'minuteIntervalRest'  => intval($kintaiMaster->getByColName('休憩時間まるめ分')),
                'workTypeWorkList'    => $workTypeWorkList,
                'workTypeHolidayList' => $workTypeHolidayList,
            ];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('ApplyWorkController->masters()：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => getAspitMessage(CODE_APP_SERVER_ERROR)];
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
     * 最新日：システム日付
     * 最古日：システム日付－３か月の月初日
     *
     * @return Response
     */
    public function list(): Response
    {
        $this->request->allowMethod(['get']);
        $baseDate = date_create_immutable($this->getRequest()->getQuery('baseDate', 'today'));
        $this->logger->debug('ApplyWorkController->list : baseDate＝' . $baseDate->format(DateTimeUtility::DATE));

        //・日付範囲を算出
        $fromLimit = date_create_immutable('today');
        $toLimit = date_create_immutable('today - 3 month')->modify('first day of');
        $to = $baseDate->modify('-' . $baseDate->format('w') . ' day')->modify('-28 day');
        //$this->logger->debug('ApplyWorkController->list : to＝' . $to->format(DateTimeUtility::DATE));
        //$this->logger->debug('ApplyWorkController->list : fromLimit＝' . $fromLimit->format(DateTimeUtility::DATE));
        //$this->logger->debug('ApplyWorkController->list : toLimit＝' . $toLimit->format(DateTimeUtility::DATE));

        try {
            if ($baseDate >= $toLimit && $to <= $fromLimit) {
                if ($to < $toLimit) {
                    $to = $toLimit;
                }
                $from = $baseDate;
                if ($from > $fromLimit) {
                    $from = $fromLimit;
                }
                $this->logger->debug("ApplyWorkController->list : from＝{$from->format(DateTimeUtility::DATE)} to＝{$to->format(DateTimeUtility::DATE)}");
                $list = $this->getListLogic($from, $to);
            } else {
                //抽出範囲外
                $list = [];
            }
            $data = ['result' => true, 'message' => '', 'list' => $list];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('ApplyWorkController->list()：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => getAspitMessage(CODE_APP_SERVER_ERROR)];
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

        $dao = new ApplyWorkDao($this);

        //・勤怠締日を取得する
        $kintaiMaster = $dao->selectKintaiMaster($accessData);
        $kintaiShimeDate = $dao->selectKintaiShimeDate($accessData, $kintaiMaster);

        //・勤怠申請データ取得
        $workMap = $dao->selectWorkApplyList($accessData, $from->format(DateTimeUtility::DATE), $to->format(DateTimeUtility::DATE), $kintaiShimeDate);

        //・応援申請データ取得
        $ouenMap = $dao->selectOuenApplyList($accessData, $from->format(DateTimeUtility::DATE), $to->format(DateTimeUtility::DATE));

        $list = [];
        $tmpDate = $from;
        while ($tmpDate >= $to) {
            $targetDate = $tmpDate->format(DateTimeUtility::DATE);
            if (array_key_exists($targetDate, $workMap)) {
                //勤怠申請データ
                $applyData = $workMap[$targetDate];
                if (array_key_exists($targetDate, $ouenMap)) {
                    //応援データを追加
                    $applyData['ouen'] = $ouenMap[$targetDate];
                } else {
                    $applyData['ouen'] = [];
                }
            } else {
                //申請データ無し時は公休
                $applyData = [
                    'targetDate'     => $targetDate,
                    'editable'       => ($targetDate > $kintaiShimeDate),
                    'applyStatus'    => 0,
                    'approvalStatus' => 0,
                    'workState'      => 1,
                    'workTypeCode'   => 2,
                    'workTypeName'   => '公休',
                    'workTypeAbbr'   => '公休',
                    'workTimeF'      => '',
                    'workTimeT'      => '',
                    'rest1TimeF'     => '',
                    'rest1TimeT'     => '',
                    'rest2TimeF'     => '',
                    'rest2TimeT'     => '',
                    'rest3TimeF'     => '',
                    'rest3TimeT'     => '',
                    'reason'         => '',
                    'rejectReason'   => '',
                    'ouen'           => [],
                ];
            }

            //$this->logger->debug("ApplyWorkController->getListLogic : targetDate＝" . $targetDate . " applyData[workState]＝" . $applyData['workState']);
            $list[] = $applyData;
            $tmpDate = $tmpDate->modify('-1 day');
        }
        return $list;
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

            //・所属店舗がリストに存在しない場合、追加する
            $tempTenpoCodeList = array_values(array_map(function ($tenpoData) {
                return $tenpoData['tenpoCode'];
            }, $tenpoList));
            if (!in_array(intval($accessData->tenpoCode()), $tempTenpoCodeList)) {
                $tenpoList[] = ['tenpoCode' => intval($accessData->tenpoCode()), 'tenpoName' => $accessData->tenpoName()];
            }

            //・応援先部署リストの取得
            $bushoList = $dao->selectOuenSakiBushoList($accessData, $baseDate, $tenpoList);

            //※応援先部署にない店舗を応援先店舗から除去
            $tmpTenpoList = array_values(array_unique(array_map(function ($busho) {
                return $busho['tenpoCode'];
            }, $bushoList)));
            $tenpoList = array_values(array_filter($tenpoList, function ($tenpo) use ($tmpTenpoList) {
                return in_array($tenpo['tenpoCode'], $tmpTenpoList);
            }));

            $data = [
                'result'    => true,
                'message'   => '',
                'tenpoList' => $tenpoList,
                'bushoList' => $bushoList,
            ];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('ApplyWorkController->ouenSakiList()：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => getAspitMessage(CODE_APP_SERVER_ERROR)];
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
        $this->logger->operation('勤怠申請');

        try {
            $data = $this->transaction(function () use ($requestData) {
                $accessData = $this->getAspitAppAccessData();

                $dao = new ApplyWorkDao($this);

                //・勤怠締日を取得する
                $kintaiMaster = $dao->selectKintaiMaster($accessData);
                $kintaiShimeDate = $dao->selectKintaiShimeDate($accessData, $kintaiMaster);

                $targetDate = $requestData['targetDate'];
                if ($targetDate <= $kintaiShimeDate) {
                    //勤怠締済
                    return ['result' => false, 'message' => getAspitMessage(CODE_APP_FAILED_APPLY_KINTAI_FIXED)];
                }

                $applyDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //・応援申請データ事前削除
                $dao->deleteOuenApply($accessData, $targetDate);
                //・勤怠申請データ事前削除
                $dao->deleteWorkApply($accessData, $targetDate);
                //・勤怠申請データ登録
                $dao->insertWorkApply($accessData, $requestData, $applyDateTime);
                //・応援申請データ登録
                $dao->insertOuenApply($accessData, $requestData, $applyDateTime);

                return ['result' => true, 'message' => ''];
            });
        } catch (AspitException $e) {
            $this->logger->error('ApplyWorkController->apply()：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => getAspitMessage(CODE_APP_SERVER_ERROR)];
        }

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
        $this->logger->operation('勤怠申請取消');

        try {
            $data = $this->transaction(function () use ($requestData) {
                $accessData = $this->getAspitAppAccessData();

                $dao = new ApplyWorkDao($this);
                $targetDate = $requestData['targetDate'];

                //・応援申請データ削除
                $dao->deleteOuenApply($accessData, $targetDate);
                //・勤怠申請データ削除
                if ($dao->deleteWorkApply($accessData, $targetDate) === 0) {
                    throw new AspitNoRecordException();
                }

                return ['result' => true, 'message' => ''];
            });
            $date = date_create_immutable($requestData['targetDate']);
            $list = $this->getListLogic($date, $date);
            if ($list) {
                $data['data'] = $list[0];
            }
        } catch (AspitNoRecordException $e) {
            $this->logger->debug('ApplyWorkController->cancel()：承認または却下済');
            $data = ['result' => false, 'message' => getAspitMessage(CODE_APP_FAILED_CANCEL_ALREADY_CONFIRMED)];
        } catch (AspitException $e) {
            $this->logger->error('ApplyWorkController->cancel()：サーバ処理エラー', $e);
            $data = ['result' => false, 'message' => getAspitMessage(CODE_APP_SERVER_ERROR)];
        }

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }
}
