<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf598Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠基本マスタ 有休パターン」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf598/ と対応。
 *
 * @category Controller
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 * @version  Rev 24.1.26  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 */
class Tmf598Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.8.3';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** ステータス。 */
    /** 自動付与しない。 */
    const CODE_ERROR_NOT_USE_AUTO_ADD = 1;

    /** 登録モード*/
    /** 新規登録*/
    const LAYER_MODE_INSERT = "1";
    /** 更新*/
    const LAYER_MODE_UPDATE = "2";
    /** 複写*/
    const LAYER_MODE_DUPLICATE = "3";

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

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
    public function beforeFilter(Event $event): ?Response
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf598/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠基本マスタ 有休パターン」画面初期表示');
        $this->logger->debug('Tmf598Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13055, 8);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        $dao = new Tmf598Dao($this);
        $kintaiMaster = $dao->selectKintaiMasterPaidHolidayUseKubun();

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_PAID_HOLIDAY_ADD_PATTERN_MEISAI', 'tmf598', 'loadPaidHolidayAddPatternMeisai');
        $this->addJsUrlParameter('URL_LOAD_LAYER_PAID_HOLIDAY_PATTERN_SETTING', 'tmf598', 'loadLayerPaidHolidayPatternSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE', 'tmf598', 'insertUpdatePaidHolidayPattern');
        $this->addJsUrlParameter('URL_DELETE', 'tmf598', 'deletePaidHolidayPattern');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());


        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'kintaiMaster'));
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf598/loadPaidHolidayAddPatternMeisai で呼ばれる。
     */
    public function loadPaidHolidayAddPatternMeisai()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf598Controller->loadPaidHolidayAddPatternMeisai：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => '',
            ];
        if ($meisaiFormData['createDateTime'] === '') {
            $meisaiFormData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        }
        $resultCode = '';
        $meisaiData = [];
        $dao = new Tmf598Dao($this);
        try {

            $kintaiMaster = $dao->selectKintaiMasterPaidHolidayUseKubun();
            if ($kintaiMaster['有休管理設定ﾌﾗｸﾞ'] !== '2') {
                $resultCode = self::CODE_ERROR_NOT_USE_AUTO_ADD;
            } else {
                //自動付与する場合
                $meisaiData = $dao->selectPaidHolidayAddPatternMeisai();

                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitException $e) {
            $this->logger->error(sprintf("loadPaidHolidayAddPatternMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), $e, var_export($meisaiFormData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiData', 'meisaiFormData'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf598/loadLayerPaidHolidayPatternSetting で呼ばれる。
     */
    public function loadLayerPaidHolidayPatternSetting()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tmf598Controller->loadLayerPaidHolidayPatternSetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $requestData = [];
        $selectBox = [];
        $radioButton = [];
        $automaticSelectionList = [];
        $dao = new Tmf598Dao($this);
        try {
            if ($meisaiFormData['mode'] === self::LAYER_MODE_DUPLICATE) {
                $requestData['モード'] = $meisaiFormData['mode'];
                $requestData['企業CD'] = $this->getAspitSession()->workComCode();
                if ($meisaiFormData['patternCode'] !== '-2') {
                    $requestData['有給ﾊﾟﾀｰﾝCD'] = $meisaiFormData['patternCode'];
                    $requestData['有給ﾊﾟﾀｰﾝ名称'] = $meisaiFormData['patternName'];
                } else {
                    $requestData['有給ﾊﾟﾀｰﾝCD'] = '';
                    $requestData['有給ﾊﾟﾀｰﾝ名称'] = '';
                }
                $requestData['初回付与日区分'] = $meisaiFormData['firstAddDayKubun'];
                if ($meisaiFormData['firstAddDayKubun'] === '1') {
                    $requestData['二回目以降付与日区分'] = $meisaiFormData['otherAddDayKubun-1'];
                } elseif ($meisaiFormData['firstAddDayKubun'] === '2') {
                    $requestData['二回目以降付与日区分'] = $meisaiFormData['otherAddDayKubun-2'];
                } else {
                    $requestData['二回目以降付与日区分'] = '1';
                }
                $requestData['有給付与基準日_1'] = $meisaiFormData['firstAddDayKubun-baseDateMonth'] . '/' . $meisaiFormData['firstAddDayKubun-baseDateDay'];
                $requestData['有給付与基準日_2'] = $meisaiFormData['otherAddDayKubun-baseDateMonth'] . '/' . $meisaiFormData['otherAddDayKubun-baseDateDay'];
                if ($meisaiFormData['addPattern'] === '0') {
                    $requestData['付与日数1'] = $meisaiFormData['addDayCount-1'];
                    $requestData['付与日数2'] = $meisaiFormData['addDayCount-2'];
                    $requestData['付与日数3'] = $meisaiFormData['addDayCount-3'];
                    $requestData['付与日数4'] = $meisaiFormData['addDayCount-4'];
                    $requestData['付与日数5'] = $meisaiFormData['addDayCount-5'];
                    $requestData['付与日数6'] = $meisaiFormData['addDayCount-6'];
                    $requestData['付与日数7'] = $meisaiFormData['addDayCount-7'];
                    //複写しないほうの付与日数に初期表示の値を設定
                    $initialPatternCode = '-1';
                    $initialKigyoSettingKubun = '1';
                    $automaticSelectionList = $dao->selectPaidHolidayAddPatternAutomaticSelection($initialPatternCode, $initialKigyoSettingKubun, '0');
                } else {
                    foreach (range(1, 5) as $rangeNum) {
                        $automaticSelectionList[$rangeNum]['所定労働日数From'] = $meisaiFormData["workDaysFrom-range{$rangeNum}"];
                        $automaticSelectionList[$rangeNum]['付与日数1'] = $meisaiFormData["addDayCount-range{$rangeNum}-1"];
                        $automaticSelectionList[$rangeNum]['付与日数2'] = $meisaiFormData["addDayCount-range{$rangeNum}-2"];
                        $automaticSelectionList[$rangeNum]['付与日数3'] = $meisaiFormData["addDayCount-range{$rangeNum}-3"];
                        $automaticSelectionList[$rangeNum]['付与日数4'] = $meisaiFormData["addDayCount-range{$rangeNum}-4"];
                        $automaticSelectionList[$rangeNum]['付与日数5'] = $meisaiFormData["addDayCount-range{$rangeNum}-5"];
                        $automaticSelectionList[$rangeNum]['付与日数6'] = $meisaiFormData["addDayCount-range{$rangeNum}-6"];
                        $automaticSelectionList[$rangeNum]['付与日数7'] = $meisaiFormData["addDayCount-range{$rangeNum}-7"];
                    }
                    //複写しないほうの付与日数に初期表示の値を設定
                    $requestData['付与日数1'] = '10';
                    $requestData['付与日数2'] = '11';
                    $requestData['付与日数3'] = '12';
                    $requestData['付与日数4'] = '14';
                    $requestData['付与日数5'] = '16';
                    $requestData['付与日数6'] = '18';
                    $requestData['付与日数7'] = '20';
                }
                $requestData['企業設定区分'] = '1';
                $requestData['企業設定区分対象'] = '';
                $requestData['自動選択ﾌﾗｸﾞ'] = $meisaiFormData['addPattern'];
                $requestData['出勤率加味ﾌﾗｸﾞ'] = $meisaiFormData['workRate'];
            } else {
                $requestData = $dao->selectPaidHolidayAddPattern($meisaiFormData['patternCode'], $meisaiFormData['kigyoSettingKubun']);
                $automaticSelectionList = $dao->selectPaidHolidayAddPatternAutomaticSelection($meisaiFormData['patternCode'], $meisaiFormData['kigyoSettingKubun'], $requestData['自動選択ﾌﾗｸﾞ']);
                $requestData['モード'] = $meisaiFormData['mode'];
            }

            //**************SelectBoxリスト******************
            for ($idx = 1; $idx <= 12; $idx++) {
                $selectBox['Month'][str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = (string)$idx;
            }
            for ($idx = 1; $idx <= 31; $idx++) {
                $selectBox['Day'][str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = (string)$idx;
            }
            //**************Radioボタンリスト****************
            if ($requestData['モード'] !== self::LAYER_MODE_UPDATE) {
                $kigyoSetting = $dao->selectPaidHolidayAddPatternKigyoSetting();
                if (count($kigyoSetting) === 0) {
                    $radioButton['企業基本設定'] = ['2' => '社員の企業基本設定', '3' => 'PAの企業基本設定', '1' => 'パターン設定'];
                    $requestData['企業設定区分'] = '2';
                } elseif (count($kigyoSetting) === 1) {
                    if ($kigyoSetting[0] === '2') {
                        $radioButton['企業基本設定'] = ['3' => 'PAの企業基本設定', '1' => 'パターン設定'];
                        $requestData['企業設定区分'] = '3';
                    } else {
                        $radioButton['企業基本設定'] = ['2' => '社員の企業基本設定', '1' => 'パターン設定'];
                        $requestData['企業設定区分'] = '2';
                    }
                }
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error(sprintf("loadLayerPaidHolidayPatternSetting失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), $e, var_export($meisaiFormData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        } catch (AspitNoRecordException $e) {
            $resultMessage = $this->getMessage(CODE_DELETED, '有休自動付与パターン', $meisaiFormData['patternCode']);
            $this->set(compact('resultMessage'));
        }

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'selectBox', 'radioButton', 'automaticSelectionList'));
    }

    /**
     * 有休自動付与パターン登録更新処理
     */
    public function insertUpdatePaidHolidayPattern()
    {
        $this->getLogger()->operation('有休自動付与パターン 登録更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create()->format(DateTimeUtility::DATE_TIME);
        $dao = new Tmf598Dao($this);
        if ($updateDataList['kigyoSettingKubun'] !== '1') {
            $updateDataList['patternCode'] = '-2';
            $updateDataList['patternName'] = '企業基本設定';
        }

        try {
            $this->transaction(function () use ($dao, $updateDataList, &$resultCode, &$resultMessage) {

                if ($updateDataList['mode'] === self::LAYER_MODE_INSERT || $updateDataList['mode'] === self::LAYER_MODE_DUPLICATE) {
                    //新規登録
                    if ($dao->selectExistPaidHolidayAddPattern($updateDataList['patternCode'], $updateDataList['kigyoSettingKubun'])) {
                        //あるとき
                        $resultCode = CODE_INSERTED;
                        throw new AspitException(getAspitMessage(CODE_INSERTED, 'パターン', $updateDataList['patternCode']));
                    } else {
                        //ないとき
                        $dao->insertPaidHolidayAddPattern($updateDataList);
                        $dao->deletePaidHolidayAddPatternAutomaticSelection($updateDataList);
                        if ($updateDataList['addPattern']) {
                            $dao->insertPaidHolidayAddPatternAutomaticSelection($updateDataList);
                        }
                    }
                } else {
                    //更新
                    if ($dao->selectExistPaidHolidayAddPattern($updateDataList['patternCode'], $updateDataList['kigyoSettingKubun'])) {
                        //あるとき
                        $dao->updatePaidHolidayAddPattern($updateDataList);
                        $dao->deletePaidHolidayAddPatternAutomaticSelection($updateDataList);
                        if ($updateDataList['addPattern']) {
                            $dao->insertPaidHolidayAddPatternAutomaticSelection($updateDataList);
                        }
                    } else {
                        //ないとき
                        $resultCode = CODE_DELETED;
                        throw new AspitException(getAspitMessage(CODE_DELETED, 'パターン', $updateDataList['patternCode']));
                    }
                }

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            if ($resultCode === CODE_SUCCESSFUL) {
                $resultCode = CODE_DB_ERROR;
                $resultMessage = $this->getMessage(CODE_DB_ERROR);
            } else {
                $resultMessage = $e->getMessage();
            }
        }

        $this->set(compact('resultCode',
            'resultMessage'));

    }

    /**
     * 有休自動付与パターン削除処理
     */
    public function deletePaidHolidayPattern()
    {
        $this->getLogger()->operation('有休自動付与パターン 削除処理');

        $updateDataList = $this->request->getData();
        $dao = new Tmf598Dao($this);

        try {
            $this->transaction(function () use ($dao, $updateDataList) {

                $dao->deletePaidHolidayAddPatternAutomaticSelection($updateDataList);
                $dao->deleteTankaTimeSettingBySetting($updateDataList);

            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = CODE_DB_ERROR;
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode', 'resultMessage'));

    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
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
