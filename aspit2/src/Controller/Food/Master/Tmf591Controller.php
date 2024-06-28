<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf591Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠基本マスタ 時間帯設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf591/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 21.12.7  No.310 【保守】単価時間帯設定で「データの取得に失敗しました」となる(help-7303) by 松尾
 * @version  Rev 22.1.21  No.324 【保守】単価時間帯設定を新規登録しようとするとエラーとなる不具合(help-7438) by 松尾
 * @version  Rev 24.6.19  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 */
class Tmf591Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '22.1.21';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** 適用区分最大設定数。 */
    const MAX_COUNT_APPLY_KUBUN = '14';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** 適用区分重複エラー */
    const UPDATE_ERROR_CODE_DUPLICATE_APPLY_KUBUN = 1;
    /** 優先順位重複エラー */
    const UPDATE_ERROR_CODE_DUPLICATE_PRIORITY_RANK = 2;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf591/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠基本マスタ」画面初期表示');
        $this->logger->debug('Tmf590Controller->index：基本設定画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13055, 1);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        $dao = new Tmf591Dao($this);
        $kintaiMaster = $dao->selectKintaiMasterOwnKigyoSetting();

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_TANKA_TIME', 'tmf591', 'loadTankaTime');
        $this->addJsUrlParameter('URL_LOAD_LAYER_TANKA_TIME_SETTING', 'tmf591', 'loadLayerTankaTimeSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH', 'tmf591', 'loadLayerSearch');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH_MEISAI', 'tmf591', 'loadLayerSearchMeisai');

        $this->addJsUrlParameter('URL_INSERT_UPDATE_TANKA_TIME_SETTING', 'tmf591', 'insertUpdateTankaTimeSetting');
        $this->addJsUrlParameter('URL_DELETE_TANKA_TIME_SETTING_BY_SETTING', 'tmf591', 'deleteTankaTimeSettingBySetting');
        $this->addJsUrlParameter('URL_DELETE_TANKA_TIME_SETTING', 'tmf591', 'deleteTankaTimeSetting');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'kintaiMaster'));
    }

    /**
     * 再計算対象登録処理
     *
     * @param Tmf591Dao $dao  データベースアクセス
     * @param array     $dataList
     * @param string    $mode 1:登録 2:削除
     * @return bool true:成功 false:失敗
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function insertReCalculateTargetWork(Tmf591Dao $dao, array $dataList, string $mode)
    {

        $kintaiMasterDataList = $dao->selectKintaiMaster($dataList);

        $isChangeFlag = true; //変更ﾌﾗｸﾞ(適用期間用)
        if ($mode === '1') {
            //ない場合、新規として再計算対象なし
            if (!$kintaiMasterDataList || !$kintaiMasterDataList['締日']) {
                return true;
            }

            //人件費に関わる項目に変更がない場合、再計算対象なし
            if ($dao->selectExistsSameTankaTimeSetting($dataList)) {
                if ($dataList['applyTargetTermKubun'] === '0' || $dataList['apply'] === '0') {
                    return true;
                } else {
                    //[M_単価時間設定]に変更はないが、[M_単価時間設定適用期間]を使用している場合、そちらの確認を行う
                    $isChangeFlag = false;
                }
            } else {
                $isChangeFlag = true;
            }
        }

        $shoriDate = date_create_immutable($dataList['updateDatetime'])->format(DateTimeUtility::DATE);

        //今月度の取得
        $baseGetsudo = $this->getGetsudo($shoriDate, $kintaiMasterDataList['締日'], $kintaiMasterDataList['月度ﾌﾗｸﾞ']);
        //今月度PAの取得
        $baseGetsudoPa = $this->getGetsudo($shoriDate, $kintaiMasterDataList['締日PA'], $kintaiMasterDataList['月度ﾌﾗｸﾞPA']);

        //月度単位のループ
        for ($idx = -2; $idx <= 3; $idx++) {
            //対象月度の設定
            $getsudo = date_create_immutable($baseGetsudo . '/01')->modify("$idx month")->format('Y/m');
            $getsudoPa = date_create_immutable($baseGetsudoPa . '/01')->modify("$idx month")->format('Y/m');

            //対象月度開始日、終了日の取得
            $getsudoDate = $this->getGetsudoDate($getsudo, $kintaiMasterDataList['締日'], $kintaiMasterDataList['月度ﾌﾗｸﾞ']);
            $getsudoDatePa = $this->getGetsudoDate($getsudoPa, $kintaiMasterDataList['締日PA'], $kintaiMasterDataList['月度ﾌﾗｸﾞPA']);

            //3か月後の月度の場合、月度終了日に処理日+3か月を設定
            if ($idx === 3) {
                $getsudoDate['to'] = date_create_immutable($shoriDate)->modify('+3 month')->format(DateTimeUtility::DATE);
                $getsudoDatePa['to'] = date_create_immutable($shoriDate)->modify('+3 month')->format(DateTimeUtility::DATE);
            }

            $isChangeFlagForApplyTerm = false;
            if ($mode === '1') {
                if (!$isChangeFlag) { //既に[M_単価時間設定]が変更されている場合、チェックしない
                    //適用対象期間区分が適用期間の場合、期間内の設定に変更があるかチェック
                    $tankaTimeSettingApplyTermList = $dao->selectTankaTimeSettingApplyTermList($dataList, $getsudoDate);
                    if ($tankaTimeSettingApplyTermList) {
                        foreach ($tankaTimeSettingApplyTermList as $key => $row) {
                            $sameFlag = false;
                            for ($idx2 = 1; $idx2 <= $dataList['lineCount']; $idx2++) {
                                if ($dataList["applyTermRangeKubun-" . $idx2] === '0') {
                                    if ($dataList["applyTermUnitKubun-" . $idx2] === '0') {
                                        //年月日
                                        $dateFrom = $dataList["applyTermSettingDateFrom-" . $idx2 . "_Y"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx2 . "_M"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx2 . "_D"];
                                    } else {
                                        //月日
                                        $dateFrom = $dataList["applyTermSettingMonthFrom-" . $idx2] . '/' . $dataList["applyTermSettingDayFrom-" . $idx2];
                                    }
                                    if ($row['適用開始日'] === $dateFrom && $row['適用終了日'] === '') {
                                        //一つでも一緒のものがあれば、次の期間を確認
                                        $sameFlag = true;
                                        break;
                                    }
                                } else {
                                    if ($dataList["applyTermUnitKubun-" . $idx2] === '0') {
                                        //年月日
                                        $dateFrom = $dataList["applyTermSettingDateFrom-" . $idx2 . "_Y"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx2 . "_M"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx2 . "_D"];
                                        $dateTo = $dataList["applyTermSettingDateTo-" . $idx2 . "_Y"] . '/' . $dataList["applyTermSettingDateTo-" . $idx2 . "_M"] . '/' . $dataList["applyTermSettingDateTo-" . $idx2 . "_D"];
                                    } else {
                                        //月日
                                        $dateFrom = $dataList["applyTermSettingMonthFrom-" . $idx2] . '/' . $dataList["applyTermSettingDayFrom-" . $idx2];
                                        $dateTo = $dataList["applyTermSettingMonthTo-" . $idx2] . '/' . $dataList["applyTermSettingDayTo-" . $idx2];
                                    }
                                    if ($row['適用開始日'] === $dateFrom && $row['適用終了日'] === $dateTo) {
                                        //一つでも一緒のものがあれば、次の期間を確認
                                        $sameFlag = true;
                                        break;
                                    }
                                }
                            }
                            if (!$sameFlag) {
                                //同じものがない期間が一つでもあった場合
                                $isChangeFlagForApplyTerm = true;
                                break;
                            }
                        }
                    } else {
                        //対象月度内に旧の設定はない場合、新設定が月度内に含まれるか確認
                        for ($idx2 = 1; $idx2 <= $dataList['lineCount']; $idx2++) {
                            if ($dataList["applyTermRangeKubun-" . $idx2] === '0') {
                                if ($dataList["applyTermUnitKubun-" . $idx2] === '0') {
                                    //年月日
                                    $getsudoFrom = $getsudoDate['from'];
                                    $getsudoTo = $getsudoDate['to'];
                                    $dateFrom = $dataList["applyTermSettingDateFrom-" . $idx2 . "_Y"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx2 . "_M"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx2 . "_D"];
                                } else {
                                    //月日
                                    $getsudoFrom = substr($getsudoDate['from'], -5);
                                    $getsudoTo = substr($getsudoDate['to'], -5);
                                    $dateFrom = $dataList["applyTermSettingMonthFrom-" . $idx2] . '/' . $dataList["applyTermSettingDayFrom-" . $idx2];
                                }
                                if ($getsudoFrom <= $dateFrom && $getsudoTo >= $dateFrom) {
                                    //対象月度内に含まれている場合(旧にはなく、新しく設定した期間にはある場合)
                                    $isChangeFlagForApplyTerm = true;
                                    break;
                                }
                            } else {
                                if ($dataList["applyTermUnitKubun-" . $idx2] === '0') {
                                    //年月日
                                    $getsudoFrom = $getsudoDate['from'];
                                    $getsudoTo = $getsudoDate['to'];
                                    $dateFrom = $dataList["applyTermSettingDateFrom-" . $idx2 . "_Y"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx2 . "_M"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx2 . "_D"];
                                    $dateTo = $dataList["applyTermSettingDateTo-" . $idx2 . "_Y"] . '/' . $dataList["applyTermSettingDateTo-" . $idx2 . "_M"] . '/' . $dataList["applyTermSettingDateTo-" . $idx2 . "_D"];
                                } else {
                                    //月日
                                    $getsudoFrom = substr($getsudoDate['from'], -5);
                                    $getsudoTo = substr($getsudoDate['to'], -5);
                                    $dateFrom = $dataList["applyTermSettingMonthFrom-" . $idx2] . '/' . $dataList["applyTermSettingDayFrom-" . $idx2];
                                    $dateTo = $dataList["applyTermSettingMonthTo-" . $idx2] . '/' . $dataList["applyTermSettingDayTo-" . $idx2];
                                }
                                if (!($getsudoFrom > $dateTo || $getsudoTo < $dateFrom)) {
                                    //対象月度内に含まれている場合(旧にはなく、新しく設定した期間にはある場合)
                                    $isChangeFlagForApplyTerm = true;
                                    break;
                                }
                            }
                        }
                    }
                }
            }


            if ($isChangeFlag || $isChangeFlagForApplyTerm) { //[M_単価時間設定]もしくは[M_単価時間設定適用期間]が異なる場合

                //人件費再計算対象をワークテーブルに登録
                //----人件費
                $dao->insertKintaiReCalculatePersonalCost_Work($dataList, $getsudo, $getsudoDate, true);
                $dao->insertKintaiReCalculatePersonalCost_Work($dataList, $getsudoPa, $getsudoDatePa, false);
            }

        }

        return true;
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf591/loadTankaTime で呼ばれる。
     */
    public function loadTankaTime()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf591Controller->loadTankaTime：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $resultCode = CODE_SUCCESSFUL;

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();

        $tenpoCode = '0';
        $gyotaiCode = '0';
        switch ($meisaiFormData['type']) {
            case '1': //業態
                $gyotaiCode = $meisaiFormData['value'];
                break;
            case '3': //店舗
                $tenpoCode = $meisaiFormData['value'];
                break;
        }

        try {
            $dao = new Tmf591Dao($this);

            //TMP_店舗別勤怠基本作成処理
            $kintaiMasterDao = new KintaiMasterDao($this);
            /* @var KintaiMaster $kintaiMaster */
            $kintaiMaster = $kintaiMasterDao->selectTmpKintaiMaster($this->getAspitSession()->workComCode(), ['0' => $tenpoCode])[$tenpoCode];

            $requestData = $dao->selectTankaTimeSettingList($gyotaiCode, $tenpoCode);

            //TODO:シフト画面実装まで
            $requestData[0]['kintaiMaster'] = $dao->selectKintaiMasterOwnKigyoSetting();

        } catch (AspitException $e) {
            $resultCode = CODE_DB_ERROR;
        }


        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'requestData', 'kintaiMaster'));
    }


    /**
     * [M_単価時間設定][M_単価時間設定適用期間]登録処理
     */
    public function insertUpdateTankaTimeSetting()
    {
        $this->getLogger()->operation('単価時間帯設定 更新処理');

        $errorStatus = 0;
        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf591Dao($this);

        try {
            if ($dao->selectExistsTankaTimeSettingSamePriority($updateDataList)) {
                $errorStatus = self::UPDATE_ERROR_CODE_DUPLICATE_PRIORITY_RANK;
                throw new AspitException('');
            }

            //再計算対象ワーク登録処理
            $this->insertReCalculateTargetWork($dao, $updateDataList, '1');

            $count = 0;
            $this->transaction(function () use ($dao, $updateDataList, &$count, &$errorStatus) {
                //M_単価時間設定
                if ($dao->selectExistsTankaTimeSetting($updateDataList)) {
                    $dao->updateTankaTimeSetting($updateDataList);
                } else {
                    if ($updateDataList['apply'] !== '0') {
                        $updateDataList['apply'] = $dao->selectTankaTimeSettingApplyKubun($updateDataList);
                    }
                    //適用区分はMAX_COUNT_APPLY_KUBUNまで
                    if ($updateDataList['apply'] > self::MAX_COUNT_APPLY_KUBUN) {
                        $errorStatus = self::UPDATE_ERROR_CODE_DUPLICATE_APPLY_KUBUN;
                        throw new AspitException('');
                    }
                    $dao->insertTankaTimeSetting($updateDataList);
                }

                //M_単価時間設定適用期間
                $dao->deleteTankaTimeSettingApplyRange($updateDataList, '1');
                if ($updateDataList['applyTargetTermKubun'] === '1') {
                    $count = 1;
                    for ($idx = 1; $idx <= $updateDataList['lineCount']; $idx++) {
                        if ($updateDataList["applyTermUnitKubun-" . $idx] === '0') {
                            if ($updateDataList["applyTermSettingDateFrom-" . $idx . "_Y"] === '' ||
                                $updateDataList["applyTermSettingDateFrom-" . $idx . "_M"] === '' ||
                                $updateDataList["applyTermSettingDateFrom-" . $idx . "_D"] === '') {
                                continue;
                            }
                        } else {
                            if ($updateDataList["applyTermSettingMonthFrom-" . $idx] === '' ||
                                $updateDataList["applyTermSettingDayFrom-" . $idx] === '') {
                                continue;
                            }
                        }
                        $dao->insertTankaTimeSettingApplyRange($updateDataList, $idx, $count);
                        $count++;
                    }
                }

                if ($updateDataList['tenpo'] === '0' && $updateDataList['gyotai'] === '0' && $updateDataList['apply'] === '0') {
                    //企業設定かつ基本設定の場合

                    //勤怠基本マスタ更新
                    $dao->updateKintaiMaster($updateDataList);

                    //シフト基本マスタ更新
                    $dao->updateShiftMaster($updateDataList);
                }

                //再計算対象を実テーブルに登録
                $count = $dao->insertKintaiReCalculatePersonalCost($updateDataList['updateDatetime']);

                //[TMP_日別店舗別単価時間設定]削除
                $dao->deleteTmpTankaTimeSettingByTenpoByDay();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            if ($errorStatus === self::UPDATE_ERROR_CODE_DUPLICATE_APPLY_KUBUN) {
                $resultMessage = '設定数が上限を超えています 。';
            } elseif ($errorStatus === self::UPDATE_ERROR_CODE_DUPLICATE_PRIORITY_RANK) {
                $resultMessage = '優先順位「' . $updateDataList['priorityRanking'] . '」は登録済みです。';
            } else {
                $resultMessage = $this->getMessage(CODE_DB_ERROR);
            }
        }

        $this->set(compact('resultCode',
            'resultMessage', 'count'));

    }

    /**
     * [M_単価時間設定][M_単価時間設定適用期間] 設定別 削除処理
     */
    public function deleteTankaTimeSettingBySetting()
    {
        $this->getLogger()->operation('単価時間帯設定 更新処理');

        $errorStatus = 0;
        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf591Dao($this);

        try {

            //再計算対象ワーク登録処理
            $this->insertReCalculateTargetWork($dao, $updateDataList, '2');

            $count = 0;
            $this->transaction(function () use ($dao, $updateDataList, &$count, &$errorStatus) {
                //M_単価時間設定
                $dao->deleteTankaTimeSettingBySetting($updateDataList);

                //M_単価時間設定適用期間
                $dao->deleteTankaTimeSettingApplyRange($updateDataList, '1');

                //再計算対象を実テーブルに登録
                $count = $dao->insertKintaiReCalculatePersonalCost($updateDataList['updateDatetime']);

                //[TMP_日別店舗別単価時間設定]削除
                $dao->deleteTmpTankaTimeSettingByTenpoByDay();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode',
            'resultMessage', 'count'));

    }

    /**
     * [M_単価時間設定][M_単価時間設定適用期間]削除処理
     */
    public function deleteTankaTimeSetting()
    {
        $this->getLogger()->operation('単価時間帯設定 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf591Dao($this);

        try {

            //再計算対象ワーク登録処理
            $this->insertReCalculateTargetWork($dao, $updateDataList, '2');

            $count = 0;
            $this->transaction(function () use ($dao, $updateDataList, &$count) {
                //M_単価時間設定
                $dao->deleteTankaTimeSetting($updateDataList);

                //M_単価時間設定適用期間
                $dao->deleteTankaTimeSettingApplyRange($updateDataList, '2');

                //再計算対象を実テーブルに登録
                $count = $dao->insertKintaiReCalculatePersonalCost($updateDataList['updateDatetime']);

                //[TMP_日別店舗別単価時間設定]削除
                $dao->deleteTmpTankaTimeSettingByTenpoByDay();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            if ($e->getMessage() === '適用区分が最大数を超えています。') {
                $resultMessage = '設定数が上限を超えています ' . bcadd(self::MAX_COUNT_APPLY_KUBUN, '1', 0) . '個まで ';
            } else {
                $resultMessage = $this->getMessage(CODE_DB_ERROR);
            }
        }

        $this->set(compact('resultCode',
            'resultMessage', 'count'));

    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf591/loadLayerTankaTimeSetting で呼ばれる。
     */
    public function loadLayerTankaTimeSetting()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tmf591Controller->loadLayerTankaTimeSetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $meisaiFormData = $this->request->getData();
        $meisaiFormData['todayDate'] = date_create('now')->format(DateTimeUtility::DATE);

        try {

            //時刻・時リスト
            $hourList = [];
            $hourList[''] = '';
            for ($idx = 0; $idx < 24; $idx++) {
                $hourList[str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            }

            //時刻・分リスト
            $minuteList[''] = '';
            $minuteList['00'] = '00';
            $minuteList['15'] = '15';
            $minuteList['30'] = '30';
            $minuteList['45'] = '45';

            //月
            $monthList[''] = '';
            for ($idx = 1; $idx <= 12; $idx++) {
                $monthList[str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = (string)$idx;
            }
            //日
            $dayList[''] = '';
            for ($idx = 1; $idx <= 31; $idx++) {
                $dayList[str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = (string)$idx;
            }

            $selectBoxDataList = [
                'hourList'   => $hourList,
                'minuteList' => $minuteList,
                'monthList'  => $monthList,
                'dayList'    => $dayList,
            ];
            $kintaiMasterDao = new KintaiMasterDao($this);

            //TMP_店舗別勤怠基本作成処理

            /* @var KintaiMaster $kintaiMaster */
            $kintaiMaster = $kintaiMasterDao->selectTmpKintaiMaster($this->getAspitSession()->workComCode(), ['0' => $meisaiFormData['tenpo']])[$meisaiFormData['tenpo']];

            if ($meisaiFormData['insertMode'] === '1') {
                //新規登録モード

                $tankaTimeSetting['複写フラグ'] = 0;
                $tankaTimeSetting['登録モード'] = 1;
                $tankaTimeSetting['企業CD'] = $this->getAspitSession()->workComCode();
                $tankaTimeSetting['業態CD'] = $meisaiFormData['gyotai'];
                $tankaTimeSetting['店舗CD'] = $meisaiFormData['tenpo'];
                $tankaTimeSetting['適用区分'] = '-1';
                $tankaTimeSetting['適用区分名'] = '';
                $tankaTimeSetting['適用区分略称'] = '';
                $tankaTimeSetting['優先順位'] = '';
                $tankaTimeSetting['曜日単価乗算係数'] = '';
                $tankaTimeSetting['曜日単価加算係数'] = '';
                $tankaTimeSetting['曜日単価UP設定区分'] = '1';
                $tankaTimeSetting['特別単価UP適用'] = '0';
                $tankaTimeSetting['時間帯単価開始時間1'] = '';
                $tankaTimeSetting['深夜区分1'] = '0';
                $tankaTimeSetting['時間帯単価乗算係数1'] = '';
                $tankaTimeSetting['時間帯単価加算係数1'] = '';
                $tankaTimeSetting['時間帯単価UP設定区分1'] = '1';
                $tankaTimeSetting['時間帯単価開始時間2'] = '';
                $tankaTimeSetting['深夜区分2'] = '0';
                $tankaTimeSetting['時間帯単価乗算係数2'] = '';
                $tankaTimeSetting['時間帯単価加算係数2'] = '';
                $tankaTimeSetting['時間帯単価UP設定区分2'] = '1';
                $tankaTimeSetting['時間帯単価開始時間3'] = '';
                $tankaTimeSetting['深夜区分3'] = '0';
                $tankaTimeSetting['時間帯単価乗算係数3'] = '';
                $tankaTimeSetting['時間帯単価加算係数3'] = '';
                $tankaTimeSetting['時間帯単価UP設定区分3'] = '1';
                $tankaTimeSetting['時間帯単価開始時間4'] = '';
                $tankaTimeSetting['深夜区分4'] = '0';
                $tankaTimeSetting['時間帯単価乗算係数4'] = '';
                $tankaTimeSetting['時間帯単価加算係数4'] = '';
                $tankaTimeSetting['時間帯単価UP設定区分4'] = '1';
                $tankaTimeSetting['残業単価乗算係数'] = '';
                $tankaTimeSetting['残業単価加算係数'] = '';
                $tankaTimeSetting['残業単価UP設定区分'] = '1';
                $tankaTimeSetting['適用対象月曜'] = '0';
                $tankaTimeSetting['適用対象火曜'] = '0';
                $tankaTimeSetting['適用対象水曜'] = '0';
                $tankaTimeSetting['適用対象木曜'] = '0';
                $tankaTimeSetting['適用対象金曜'] = '0';
                $tankaTimeSetting['適用対象土曜'] = '0';
                $tankaTimeSetting['適用対象日曜'] = '0';
                $tankaTimeSetting['適用対象祝前日'] = '0';
                $tankaTimeSetting['適用対象祝日'] = '0';
                $tankaTimeSetting['適用対象期間区分'] = '0';
                $tankaTimeSetting['単価時間帯名称1'] = $kintaiMaster->getByColName('単価時間帯1名称');
                $tankaTimeSetting['単価時間帯名称2'] = $kintaiMaster->getByColName('単価時間帯2名称');
                $tankaTimeSetting['単価時間帯名称3'] = $kintaiMaster->getByColName('単価時間帯3名称');
                $tankaTimeSetting['単価時間帯名称4'] = $kintaiMaster->getByColName('単価時間帯4名称');

                $tankaTimeSetting['適用対象期間区分'] = '0';

            } elseif ($meisaiFormData['insertMode'] === '3') {
                $tankaTimeSetting['複写フラグ'] = 1;
                $tankaTimeSetting['登録モード'] = 1;
                $tankaTimeSetting['企業CD'] = $this->getAspitSession()->workComCode();
                $tankaTimeSetting['業態CD'] = $meisaiFormData['gyotai'];
                $tankaTimeSetting['店舗CD'] = $meisaiFormData['tenpo'];
                $tankaTimeSetting['適用区分'] = '-1';
                $tankaTimeSetting['適用区分名'] = $meisaiFormData['applyKubunName'];
                $tankaTimeSetting['適用区分略称'] = $meisaiFormData['applyKubunShortName'];
                $tankaTimeSetting['優先順位'] = $meisaiFormData['priorityRanking'];
                $tankaTimeSetting['曜日単価乗算係数'] = $meisaiFormData['weekDayTankaUp'];
                $tankaTimeSetting['曜日単価加算係数'] = $meisaiFormData['weekDayTankaUp'];
                $tankaTimeSetting['曜日単価UP設定区分'] = $meisaiFormData['weekDayTankaUpKubun'];
                $tankaTimeSetting['特別単価UP適用'] = $meisaiFormData['specialTankaUpApply'];
                $tankaTimeSetting['時間帯単価開始時間1'] = $meisaiFormData['timeRangeStartTimeHour1'] . ':' . $meisaiFormData['timeRangeStartTimeMinute1'];
                $tankaTimeSetting['深夜区分1'] = $meisaiFormData['midnightSetting1'];
                $tankaTimeSetting['時間帯単価乗算係数1'] = $meisaiFormData['timeRangeTanka1'];
                $tankaTimeSetting['時間帯単価加算係数1'] = $meisaiFormData['timeRangeTanka1'];
                $tankaTimeSetting['時間帯単価UP設定区分1'] = $meisaiFormData['timeRangeTankaKubun1'];
                $tankaTimeSetting['時間帯単価開始時間2'] = $meisaiFormData['timeRangeStartTimeHour2'] . ':' . $meisaiFormData['timeRangeStartTimeMinute2'];
                $tankaTimeSetting['深夜区分2'] = $meisaiFormData['midnightSetting2'];
                $tankaTimeSetting['時間帯単価乗算係数2'] = $meisaiFormData['timeRangeTanka2'];
                $tankaTimeSetting['時間帯単価加算係数2'] = $meisaiFormData['timeRangeTanka2'];
                $tankaTimeSetting['時間帯単価UP設定区分2'] = $meisaiFormData['timeRangeTankaKubun2'];
                $tankaTimeSetting['時間帯単価開始時間3'] = $meisaiFormData['timeRangeStartTimeHour3'] . ':' . $meisaiFormData['timeRangeStartTimeMinute3'];
                $tankaTimeSetting['深夜区分3'] = $meisaiFormData['midnightSetting3'];
                $tankaTimeSetting['時間帯単価乗算係数3'] = $meisaiFormData['timeRangeTanka3'];
                $tankaTimeSetting['時間帯単価加算係数3'] = $meisaiFormData['timeRangeTanka3'];
                $tankaTimeSetting['時間帯単価UP設定区分3'] = $meisaiFormData['timeRangeTankaKubun3'];
                $tankaTimeSetting['時間帯単価開始時間4'] = $meisaiFormData['timeRangeStartTimeHour4'] . ':' . $meisaiFormData['timeRangeStartTimeMinute4'];
                $tankaTimeSetting['深夜区分4'] = $meisaiFormData['midnightSetting4'];
                $tankaTimeSetting['時間帯単価乗算係数4'] = $meisaiFormData['timeRangeTanka4'];
                $tankaTimeSetting['時間帯単価加算係数4'] = $meisaiFormData['timeRangeTanka4'];
                $tankaTimeSetting['時間帯単価UP設定区分4'] = $meisaiFormData['timeRangeTankaKubun4'];
                $tankaTimeSetting['残業単価乗算係数'] = $meisaiFormData['overtimeWorkTankaUp'];
                $tankaTimeSetting['残業単価加算係数'] = $meisaiFormData['overtimeWorkTankaUp'];
                $tankaTimeSetting['残業単価UP設定区分'] = $meisaiFormData['overtimeWorkTankaUpKubun'];
                $tankaTimeSetting['適用対象月曜'] = '0';
                $tankaTimeSetting['適用対象火曜'] = '0';
                $tankaTimeSetting['適用対象水曜'] = '0';
                $tankaTimeSetting['適用対象木曜'] = '0';
                $tankaTimeSetting['適用対象金曜'] = '0';
                $tankaTimeSetting['適用対象土曜'] = '0';
                $tankaTimeSetting['適用対象日曜'] = '0';
                $tankaTimeSetting['適用対象祝前日'] = '0';
                $tankaTimeSetting['適用対象祝日'] = '0';
                $tankaTimeSetting['適用対象期間区分'] = $meisaiFormData['applyTargetTermKubun'];
                $tankaTimeSetting['単価時間帯名称1'] = $kintaiMaster->getByColName('単価時間帯1名称');
                $tankaTimeSetting['単価時間帯名称2'] = $kintaiMaster->getByColName('単価時間帯2名称');
                $tankaTimeSetting['単価時間帯名称3'] = $kintaiMaster->getByColName('単価時間帯3名称');
                $tankaTimeSetting['単価時間帯名称4'] = $kintaiMaster->getByColName('単価時間帯4名称');

                $tankaTimeTerm = [];
                for ($idx = 1; $idx <= $meisaiFormData['lineCount']; $idx++) {
                    $tankaTimeTerm[$idx]['適用期間NO'] = $idx;
                    $tankaTimeTerm[$idx]['適用範囲区分'] = $meisaiFormData["applyTermRangeKubun-" . $idx];
                    $tankaTimeTerm[$idx]['適用単位区分'] = $meisaiFormData["applyTermUnitKubun-" . $idx];
                    $tankaTimeTerm[$idx]['適用開始年月日'] = $meisaiFormData["applyTermSettingDateFrom-" . $idx . "_Y"] . '/' . $meisaiFormData["applyTermSettingDateFrom-" . $idx . "_M"] . '/' . $meisaiFormData["applyTermSettingDateFrom-" . $idx . "_D"];
                    $tankaTimeTerm[$idx]['適用終了年月日'] = $meisaiFormData["applyTermSettingDateTo-" . $idx . "_Y"] . '/' . $meisaiFormData["applyTermSettingDateTo-" . $idx . "_M"] . '/' . $meisaiFormData["applyTermSettingDateTo-" . $idx . "_D"];

                    $tankaTimeTerm[$idx]['適用開始月日'] = $meisaiFormData["applyTermSettingMonthFrom-" . $idx] . '/' . $meisaiFormData["applyTermSettingDayFrom-" . $idx];
                    $tankaTimeTerm[$idx]['適用終了月日'] = $meisaiFormData["applyTermSettingMonthTo-" . $idx] . '/' . $meisaiFormData["applyTermSettingDayTo-" . $idx];
                }
            } else {
                //更新モード

                $dao = new Tmf591Dao($this);
                $tankaTimeSetting = $dao->selectTankaTimeSettingInformation($meisaiFormData);
                //設定がない場合(現状基本設定のみありえる)、企業設定を取得
                if ($tankaTimeSetting['設定有フラグ'] === '0') {
                    $tankaTimeSetting = $dao->selectTankaTimeSettingInformation_KigyoSetting();
                }

                $tankaTimeSetting['複写フラグ'] = 0;
                $tankaTimeSetting['登録モード'] = 2;
                $tankaTimeSetting['店舗CD'] = $meisaiFormData['tenpo'];
                $tankaTimeSetting['業態CD'] = $meisaiFormData['gyotai'];

                $tankaTimeTerm = [];
                if ($tankaTimeSetting['適用対象期間区分'] === '1') { //適用対象期間区分が1(適用期間)の場合のみ取得
                    $tankaTimeTerm = $dao->selectTankaTimeSettingTerm($meisaiFormData);
                }

            }

        } catch (AspitException $e) {
            $resultCode = CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'tankaTimeSetting', 'tankaTimeTerm', 'selectBoxDataList'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf591/loadLayerSearch で呼ばれる。
     */
    public function loadLayerSearch()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tmf591Controller->loadLayerSearch：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();
        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $limit = $requestData['pageLimit'];
        $displayOrder = $requestData['displayOrder'];

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'limit', 'displayOrder'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf591/loadLayerSearchMeisai で呼ばれる。
     */
    public function loadLayerSearchMeisai()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchlayerController->loadLayerMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        //$currentSelected = explode(',', $requestData['currentSelected']);
        // リストデータ取得処理
        try {
            $dao = new Tmf591Dao($this);

            $criteria['codeFrom'] = $requestData['codeFrom'];
            if ($requestData['tenpoCodeMethod'] === '1') {
                $criteria['codeTo'] = $requestData['codeFrom'];
            } else {
                $criteria['codeTo'] = $requestData['codeTo'];
            }
            if ($requestData['tenpoName']) {
                switch ($requestData['tenpoNameMethod']) {
                    case '1':
                        $criteria['name'] = '%' . $requestData['tenpoName'] . '%';
                        break;
                    case '2':
                        $criteria['name'] = $requestData['tenpoName'];
                        break;
                    case '3':
                        $criteria['name'] = $requestData['tenpoName'] . '%';
                        break;
                    case '4':
                        $criteria['name'] = '%' . $requestData['tenpoName'];
                        break;
                }
            }
            $criteria['settingMethod'] = $requestData['settingMethod'];
            $criteria['displayOrder'] = $requestData['displayOrder'];
            $pagingData = new PagingItem();
            if (!($requestData['limit'])) {
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }
            $criteria['kigyoCode'] = $this->getAspitSession()->workComCode();
            $pagingData = $dao->selectSearchLayerPageData($criteria, $pagingData);
            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total > 0) {
                $this->set(compact('requestData', 'pagingData', 'currentSelected'));
            } else {
                $this->viewBuilder()->setTemplate("error");
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
                $this->set(compact('resultMessage'));
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
