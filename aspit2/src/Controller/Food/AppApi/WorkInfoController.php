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
use App\Controller\Food\AppApi\Dao\WorkInfoDao;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * モバイルアプリ用APIの勤務予定・実績確認画面関連コントローラー。
 *
 * URL:/ASPIT_BASE/food/app_api/work-info/ と対応。
 *
 * @category Controller
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 24.10.28 V2A9-1089 勤怠シフトアプリ　勤務予定表示の仕様変更（s-1346） by 吉村
 * @version  Rev 24.11.13 V2A9-1157 勤怠シフトアプリの申請機能強化_フェーズ１（s-1176） by 吉村
 */
class WorkInfoController extends BaseAppApiController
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
     * シフト・実績データリスト取得API
     * 当月度を基準として、3ヵ月前の月度～3ヵ月後の月度まで参照可能とする。
     *
     * URL:/ASPIT_BASE/food/app_api/work-info/ と対応。
     *
     * @return Response
     */
    public function index(): Response
    {
        $this->request->allowMethod(['get']);
        $this->logger->debug('MyInfoController->index()');
        $targetGetsudoDistance = $this->getRequest()->getQuery('targetGetsudoDistance', '0');

        $accessData = $this->getAspitAppAccessData();

        try {
            $dao = new WorkInfoDao($this);

            //・勤怠マスタの取得
            $kintaiMaster = $dao->selectKintaiMaster($accessData);
            if ($accessData->isShain()) {
                $shimeDay = $kintaiMaster->getByColName('締日');
                $getsudoFlag = $kintaiMaster->getByColName('月度ﾌﾗｸﾞ');
            } else {
                $shimeDay = $kintaiMaster->getByColName('締日PA');
                $getsudoFlag = $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA');
            }

            //・月度、月度開始日、月度終了日(yyyy/MM/dd)の取得
            $baseDate = DateTimeUtility::modifySameDay('today', ($targetGetsudoDistance > 0 ? '+' : '') . $targetGetsudoDistance . ' month');
            $getsudo = $this->getGetsudo($baseDate->format(DateTimeUtility::DATE), $shimeDay, $getsudoFlag);
            $getsudoDate = $this->getGetsudoDate($getsudo, $shimeDay, $getsudoFlag);

            //・シフト予定データ取得
            $shiftKintaiData = $dao->selectShiftKintaiData($accessData, $kintaiMaster, $getsudoDate);
            $shiftOuenData = $dao->selectShiftOuenData($accessData, $getsudoDate);
            $shiftApplyData = $dao->selectShiftApplyData($accessData, $getsudoDate);
            $shiftApplyDefault = $dao->selectShiftApplyDefault($accessData, $getsudoDate);
            $staffingData = $dao->selectStaffingData($accessData, $kintaiMaster, $getsudoDate);
            $monthSalaryData = $dao->selectMonthSalaryData($accessData, $getsudo);

            //・勤務実績データ取得
            $workKintaiData = $dao->selectWorkKintaiData($accessData, $getsudoDate);
            $workOuenData = $dao->selectWorkOuenData($accessData, $getsudoDate);

            //・処理結果
            $data = [
                'result'       => true,
                'message'      => '',
                'employeeName' => $accessData->employeeName(),
                'targetMonth'  => date_create_immutable($getsudo . '/01')->format('Y年n月度'),
                'workDataList' => [],
            ];
            $workDayValue = 0;
            $workHourValue = 0;
            $actualSalaryValue = 0;
            $plannedSalaryValue = 0;

            $today = date_create_immutable('today');
            $tmpDate = date_create_immutable($getsudoDate['from']);
            $toDate = date_create_immutable($getsudoDate['to']);

            while ($tmpDate <= $toDate) {
                $targetYmd = $tmpDate->format(DateTimeUtility::DATE);
                $isFuture = $tmpDate > $today;

                $workType = '公休';
                $provisionalFlg = false;
                $anotherTenpoFlg = false;
                $changeShiftFlg = false;
                $shiftTenpoTime = ['tenpo' => '', 'time' => ''];
                $shiftOuenTenpoTime = [];
                $shiftBreak = [];
                $shiftHour = '';
                $shiftSalaryValue = 0;
                $workTenpoTime = ['tenpo' => '', 'time' => ''];
                $workOuenTenpoTime = [];
                $workBreak = [];
                $workHour = '';
                $workSalaryValue = 0;

                //[E_勤怠F]、[E_応援F]のデータより
                if (array_key_exists($targetYmd, $shiftKintaiData)) {
                    $shiftKintai = $shiftKintaiData[$targetYmd];
                    if ($tmpDate >= $today) {
                        //シフトの勤務区分はシステム日付以降のみ参照する
                        $workType = $shiftKintai['勤務区分名称'];
                    }
                    $shiftTenpoTime['tenpo'] = $shiftKintai['店舗名称'];
                    if ($shiftKintai['出勤時間'] || $shiftKintai['退勤時間']) {
                        $shiftTenpoTime['time'] = sprintf('%s～%s', $shiftKintai['出勤時間'], $shiftKintai['退勤時間']);
                    }
                    if ($shiftKintai['休憩1開始時間'] || $shiftKintai['休憩1終了時間']) {
                        $shiftBreak[] = sprintf('%s～%s', $shiftKintai['休憩1開始時間'], $shiftKintai['休憩1終了時間']);
                    }
                    if ($shiftKintai['休憩2開始時間'] || $shiftKintai['休憩2終了時間']) {
                        $shiftBreak[] = sprintf('%s～%s', $shiftKintai['休憩2開始時間'], $shiftKintai['休憩2終了時間']);
                    }
                    if ($shiftKintai['休憩3開始時間'] || $shiftKintai['休憩3終了時間']) {
                        $shiftBreak[] = sprintf('%s～%s', $shiftKintai['休憩3開始時間'], $shiftKintai['休憩3終了時間']);
                    }
                    $shiftHour = sprintf('%s時間', doubleval($shiftKintai['実労働時間']));

                    if (array_key_exists($targetYmd, $shiftOuenData)) {
                        $shiftOuenList = $shiftOuenData[$targetYmd];
                        foreach ($shiftOuenList as $shiftOuen) {
                            if ($shiftKintai['店舗CD'] !== $shiftOuen['店舗CD']) {
                                $anotherTenpoFlg = true;
                                break;
                            }
                        }
                        $shiftOuenTenpoTime = array_map(function ($shiftOuen) {
                            return [
                                'tenpo' => $shiftOuen['店舗名称'],
                                'time'  => sprintf('%s～%s', $shiftOuen['応援開始時間'], $shiftOuen['応援終了時間']),
                            ];
                        }, $shiftOuenList);
                    }
                }

                //[E_ｼﾌﾄ申請F]、[E_人員配置F]のデータより
                if (array_key_exists($targetYmd, $shiftApplyData)) {
                    $shiftApplyItem = $shiftApplyData[$targetYmd];
                } else {
                    $shiftApplyItem = $shiftApplyDefault[$targetYmd];
                }
                if (array_key_exists($targetYmd, $staffingData)) {
                    $staffingItem = $staffingData[$targetYmd];
                    if ($kintaiMaster->getByColName('通知送信前シフトデータ取扱区分') == '2') {
                        //2:仮入力シフトとして表示する（シフト予定欄に[仮]表示）の場合、[アプリ通知日時]が無ければ仮入力フラグを立てる
                        $provisionalFlg = array_reduce($staffingItem, function ($carry, $item) {
                            if ($carry) {
                                return $carry;
                            }
                            return is_null($item['アプリ通知日時']);
                        }, false);
                    }
                    if (count($shiftApplyItem) !== count($staffingItem)) {
                        $changeShiftFlg = true;
                    } else {
                        $count = count($shiftApplyItem);
                        for ($idx = 0; $idx < $count; $idx++) {
                            if (($shiftApplyItem[$idx]['店舗CD'] !== $staffingItem[$idx]['店舗CD']) ||
                                ($shiftApplyItem[$idx]['勤務区分'] != $staffingItem[$idx]['勤務区分']) ||
                                ($shiftApplyItem[$idx]['出勤時間'] !== $staffingItem[$idx]['出勤時間']) ||
                                ($shiftApplyItem[$idx]['退勤時間'] !== $staffingItem[$idx]['退勤時間'])) {
                                $changeShiftFlg = true;
                                break;
                            }
                        }
                    }
                    $shiftSalaryValue = array_reduce($staffingItem, function ($carry, $staffing) {
                        $carry += $staffing['人件費'];
                        return $carry;
                    }, 0);
                } else {
                    $changeShiftFlg = true;
                }

                //[E_月給人件費F]のデータより
                if ($monthSalaryData) {
                    if ($tmpDate == $toDate) {
                        $shiftSalaryValue += $monthSalaryData['月末人件費'];
                    } else {
                        $shiftSalaryValue += $monthSalaryData['日割人件費'];
                    }
                }

                if ($tmpDate > $today) {
                    //未来日の場合
                    $plannedSalaryValue += $shiftSalaryValue;
                }

                //[B_勤怠実績F]、[B_応援実績F]のデータより
                if (array_key_exists($targetYmd, $workKintaiData)) {
                    $workKintai = $workKintaiData[$targetYmd];
                    if ($tmpDate <= $today) {
                        //勤怠実績の勤務区分はシステム日付以前の場合のみ参照する（ただし公休の場合を除く）
                        if ($workKintai['勤務区分名称'] != '公休') {
                            $workType = $workKintai['勤務区分名称'];
                        }
                    }
                    $workTenpoTime['tenpo'] = $workKintai['店舗名称'];
                    if ($workKintai['出勤時間'] || $workKintai['退勤時間']) {
                        $workTenpoTime['time'] = sprintf('%s～%s', $workKintai['出勤時間'], $workKintai['退勤時間']);
                    }
                    if ($workKintai['休憩1開始時間'] || $workKintai['休憩1終了時間']) {
                        $workBreak[] = sprintf('%s～%s', $workKintai['休憩1開始時間'], $workKintai['休憩1終了時間']);
                    }
                    if ($workKintai['休憩2開始時間'] || $workKintai['休憩2終了時間']) {
                        $workBreak[] = sprintf('%s～%s', $workKintai['休憩2開始時間'], $workKintai['休憩2終了時間']);
                    }
                    if ($workKintai['休憩3開始時間'] || $workKintai['休憩3終了時間']) {
                        $workBreak[] = sprintf('%s～%s', $workKintai['休憩3開始時間'], $workKintai['休憩3終了時間']);
                    }
                    $workHour = sprintf('%s時間', 0 + $workKintai['実労働時間']);
                    if (array_key_exists($targetYmd, $workOuenData)) {
                        $workOuenTenpoTime = array_map(function ($shiftOuen) {
                            return [
                                'tenpo' => $shiftOuen['店舗名称'],
                                'time'  => sprintf('%s～%s', $shiftOuen['応援開始時間'], $shiftOuen['応援終了時間']),
                            ];
                        }, $workOuenData[$targetYmd]);
                    }
                    $workSalaryValue = (int)$workKintai['人件費'];

                    if ($tmpDate <= $today) {
                        //システム日付以前の勤怠実績のみ
                        $workDayValue += $workKintai['実労働時間'] - 0 > 0 ? 1 : 0;
                        $workHourValue += $workKintai['実労働時間'];
                        $actualSalaryValue += $workSalaryValue;
                        $plannedSalaryValue += $workSalaryValue;
                    }
                }

                $targetDate = $tmpDate->format('n/j');
                $weekDay = DateTimeUtility::WEEKDAYS_SHORT[$tmpDate->format('w') - 0];
                if ($kintaiMaster->getByColName('概算給与表示フラグ')) {
                    $shiftSalary = sprintf('%s円', number_format($shiftSalaryValue));
                    $workSalary = sprintf('%s円', number_format($workSalaryValue));
                } else {
                    $shiftSalary = '';
                    $workSalary = '';
                }
                $data['workDataList'][] = compact('targetDate', 'weekDay', 'workType',
                    'provisionalFlg',
                    'anotherTenpoFlg',
                    'changeShiftFlg',
                    'isFuture',
                    'shiftTenpoTime',
                    'shiftOuenTenpoTime',
                    'shiftBreak',
                    'shiftHour',
                    'shiftSalary',
                    'workTenpoTime',
                    'workOuenTenpoTime',
                    'workBreak',
                    'workHour',
                    'workSalary');

                //翌日へ
                $tmpDate = $tmpDate->modify('+1 day');
            }
            $data += [
                'workDay'  => sprintf('%s日', $workDayValue),
                'workHour' => sprintf('%s時間', round($workHourValue, 2)),
            ];
            if ($kintaiMaster->getByColName('概算給与表示フラグ')) {
                $data += [
                    'actualSalary'  => sprintf('%s円', number_format($actualSalaryValue)),
                    'plannedSalary' => sprintf('%s円', number_format($plannedSalaryValue)),
                ];
            } else {
                $data += [
                    'actualSalary'  => '',
                    'plannedSalary' => '',
                ];
            }
        } catch (AspitDatabaseException $ignore) {
            $data = ['result' => false, 'message' => getAspitMessage(CODE_APP_SERVER_ERROR)];
        }

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    use GetsudoTrait;
}
