<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf590Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠基本マスタ　基本設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf590/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 20.8.11  【保守】No.180 交通費が反映してる日としていない日がある(help-5843) by 松尾
 * @version  Rev 21.7.13  No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 * @version  Rev 21.8.12  No.230 シフト管理表示用社員CD使用可能対応（s-1101） by 倉元
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 22.2.2   No.332 勤怠基本マスタ画面で更新時にエラー（help-7474） by 松尾
 *           Rev 22.6.27  V2A9-400 勤怠基本マスタにて内部エラーが発生する不具合 by 大隈
 * @version  Rev 23.10.23 V2A9-512 時間外計算機能の機能向上（s-1216） by 松本
 * @version  Rev 24.6.19  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 * @version  Rev 24.6.24  V2A9-1067 休憩打刻支援ボタンの時間数追加対応（s-1340） by 白水
 * @version  Rev 24.11.20 V2A9-1157 勤怠シフトアプリの申請機能強化_フェーズ１（s-1176） by 吉村
 */
class Tmf590Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '24.11.20';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    private const RECORD_TYPE_GYOTAI = '1';
    private const RECORD_TYPE_TENPO  = '3';

    /** 日付切替。 */
    private const TENPO_SETTING_DATE_CHANGE_SETTING = '1';
    /** 勤怠修正。 */
    private const TENPO_SETTING_KINTAI_DATA_RETOUCH = '2';
    /** 単価時間帯名称。 */
    private const TENPO_SETTING_TANKA_TIME_RANGE_NAME = '3';
    /** カウント名称。 */
    private const TENPO_SETTING_COUNT_NAME = '4';
    /** 人件費表示。 */
    private const TENPO_SETTING_PERSONAL_COST_DISPLAY = '5';
    /** 交通費上限。 */
    private const TENPO_SETTING_TRAFFIC_COST_LIMIT = '6';
    /** 休憩打刻支援。 */
    private const TENPO_SETTING_REST_DAKOKU_SUPPORT = '7';
    /** シフト時間。 */
    private const TENPO_SETTING_SHIFT_TIME = '8';
    /** シフト申請設定。 */
    private const TENPO_SETTING_SHIFT_APPLY_SETTING = '9';

    /** 店舗別登録削除モード*/
    /** 1:登録更新 */
    private const TENPO_SETTING_INSERT = '1';
    /** 2:削除 */
    private const TENPO_SETTING_DELETE = '2';

    /** 違算人件費再計算対象 削除モード*/
    /** 0:削除無し */
    private const TENPO_SETTING_DELETE_NONE = '0';
    /** 1:人件費項目削除 */
    private const TENPO_SETTING_DELETE_PERSONAL_COST = '1';
    /** 2:交通費項目削除 */
    private const TENPO_SETTING_DELETE_TRAFFIC_COST = '2';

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
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠基本マスタ」画面初期表示');
        $this->logger->debug('Tmf590Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13055, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・必須マスタ存在チェック

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_INSERT_UPDATE', 'tmf590', 'insertUpdateKintaiMasterBaseInformation');

        $this->addJsUrlParameter('URL_LOAD_TAB_BASE_METHOD', 'tmf590', 'loadTabBaseMethod');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH', 'tmf590', 'loadLayerSearch');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH_MEISAI', 'tmf590', 'loadLayerSearchMeisai');

        $this->addJsUrlParameter('URL_LOAD_LAYER_TANKA_TIME_NAME_SETTING', 'tmf590', 'loadLayerTankaTimeNameSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_COUNT_SETTING', 'tmf590', 'loadLayerCountSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_DATE_CHANGE_TIME_SETTING', 'tmf590', 'loadLayerDateChangeTimeSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_DATA_RETOUCH_SETTING', 'tmf590', 'loadLayerKintaiDataRetouchSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_PERSONAL_COST_DISPLAY_SETTING', 'tmf590', 'loadLayerPersonalCostDisplaySetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_TRAFFIC_COST_LIMIT', 'tmf590', 'loadLayerTrafficCostLimit');
        $this->addJsUrlParameter('URL_LOAD_LAYER_REST_DAKOKU_SUPPORT_SETTING', 'tmf590', 'loadLayerRestDakokuSupportSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SHIFT_TIME_SETTING', 'tmf590', 'loadLayerShiftTimeSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SHIFT_APPLY_SETTING', 'tmf590', 'loadLayerShiftApplySetting');

        $this->addJsUrlParameter('URL_INSERT_UPDATE_TANKA_TIME_NAME_SETTING', 'tmf590', 'insertUpdateTankaTimeNameSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE_COUNT_SETTING', 'tmf590', 'insertUpdateCountSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE_DATE_CHANGE_TIME_SETTING', 'tmf590', 'insertUpdateDateChangeTimeSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE_KINTAI_DATA_RETOUCH_SETTING', 'tmf590', 'insertUpdateKintaiDataRetouchSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE_PERSONAL_COST_DISPLAY_SETTING', 'tmf590', 'insertUpdatePersonalCostDisplaySetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE_TRAFFIC_COST_LIMIT', 'tmf590', 'insertUpdateTrafficCostLimit');
        $this->addJsUrlParameter('URL_INSERT_UPDATE_REST_DAKOKU_SUPPORT_SETTING', 'tmf590', 'insertUpdateRestDakokuSupportSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE_SHIFT_TIME_SETTING', 'tmf590', 'insertUpdateShiftTimeSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE_SHIFT_APPLY_SETTING', 'tmf590', 'insertUpdateShiftApplySetting');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());


        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 更新処理。
     */
    public function insertUpdateKintaiMasterBaseInformation()
    {
        $this->getLogger()->operation('更新処理');

        $baseInformationDataList = $this->request->getData();
        $baseInformationDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);
        $baseInformationDataList['fcTenpoSetting'] = $baseInformationDataList['fcTenpoSetting'] ? $baseInformationDataList['fcTenpoSetting'] : '0';
        $baseInformationDataList['holidayShiftIn40Hour'] = $baseInformationDataList['calculateTargetHolidayShift'] ? $baseInformationDataList['holidayShiftIn40Hour'] : '1';
        $baseInformationDataList['myCarLitterTanka'] = $baseInformationDataList['myCarLitterTanka'] !== '' ? $baseInformationDataList['myCarLitterTanka'] : '0';
        if ($baseInformationDataList['myCarTankaChangeDate'] !== '') {
            $baseInformationDataList['myCarLitterNewTanka'] = $baseInformationDataList['myCarLitterNewTanka'] !== '' ? $baseInformationDataList['myCarLitterNewTanka'] : '0';
        } else {
            $baseInformationDataList['myCarLitterNewTanka'] = '0';
        }
        $baseInformationDataList['enterCompanyWaitTerm'] = $baseInformationDataList['enterCompanyWaitTerm'] !== '' ? $baseInformationDataList['enterCompanyWaitTerm'] : '0';
        $baseInformationDataList['leaveCompanyWaitTerm'] = $baseInformationDataList['leaveCompanyWaitTerm'] !== '' ? $baseInformationDataList['leaveCompanyWaitTerm'] : '0';
        $dao = new Tmf590Dao($this);

        try {
            //マスタ値取得
            $kintaiMasterDataList = $dao->selectKintaiMasterBaseInformation();

            if ($this->getAspitSession()->logonUserType() === UserType::ASPIT && $baseInformationDataList['shiftUseKubun'] === '1') {
                $DifferentDisplayShainCode = $dao->selectExistSyainMasterDifferentDisplayShainCode();
                if ($DifferentDisplayShainCode) {
                    $this->set('resultMessage', 'シフト使用区分を「する(表示用社員CD使用しない)」には変更できません');
                    return null;
                }
            }

            //TODO:シフト画面実装まで
            if ($this->getAspitSession()->logonUserType() !== UserType::ASPIT) {
                //管理者ログオンじゃない場合、[シフト使用区分]はマスタ値を使用
                $baseInformationDataList['shiftUseKubun'] = $kintaiMasterDataList['シフト使用区分'];
            }

            //再計算対象ワーク登録
            $this->insertReCalculateTargetWork($dao, $baseInformationDataList, $kintaiMasterDataList);

            $count = 0;
            $this->transaction(function () use ($dao, $baseInformationDataList, $kintaiMasterDataList, &$count) {
                //勤怠基本マスタ
                $kintaiDao = new KintaiDao($this);
                if ($kintaiDao->selectExistKintaiMaster($this->getAspitSession()->workComCode())) {
                    $dao->updateKintaiMaster($baseInformationDataList);
                } else {
                    $dao->insertKintaiMaster($baseInformationDataList);
                }

                //シフト基本マスタ
                if ($dao->selectExistsShiftBaseMaster()) {
                    $dao->updateShiftBaseMaster($baseInformationDataList);
                } else {
                    $dao->insertShiftBaseMaster($baseInformationDataList);
                }

                //企業修正マスタ
                if ($dao->selectExistsKigyoRetouchMaster()) {
                    $dao->updateKigyoRetouchMaster($baseInformationDataList);
                } else {
                    $dao->insertKigyoRetouchMaster($baseInformationDataList);
                }

                //シフトコントロールマスタ
                if ($dao->selectExistsShiftControlMaster()) {
                    $dao->updateShiftControlMaster($baseInformationDataList);
                } else {
                    $dao->insertShiftControlMaster($baseInformationDataList);
                }

                //単価時間設定マスタ
                if (!$dao->selectExistsTankaTimeSettingMaster()) {
                    $dao->insertTankaTimeSettingMaster($baseInformationDataList);
                }

                //M_勤怠基本交通費
                if ($baseInformationDataList['trafficCostKigyoLimitSetting'] === '0') {
                    //交通費上限が0の場合、レコード削除
                    $dao->deleteKintaiBaseTrafficCostMaster('0');
                } else {
                    if ($dao->selectExistsKintaiBaseTrafficCostMaster('0')) {
                        $dao->updateKintaiBaseTrafficCostMaster($baseInformationDataList, '0');
                    } else {
                        $dao->insertKintaiBaseTrafficCostMaster($baseInformationDataList, '0');
                    }
                }

                //M_勤怠基本ｶｳﾝﾄ単価設定
                if ($baseInformationDataList['countTanka1'] === '' &&
                    $baseInformationDataList['countTanka2'] === '' &&
                    $baseInformationDataList['countTanka3'] === '') {
                    //ｶｳﾝﾄ単価が全て0の場合、レコード削除
                    $dao->deleteConfigKintaiBaseSetting('0');
                } else {
                    if ($dao->selectExistsKintaiBaseCountTankaSettingMaster('0')) {
                        $dao->updateKintaiBaseCountTankaSettingMaster($baseInformationDataList, '0');
                    } else {
                        $dao->insertKintaiBaseCountTankaSettingMaster($baseInformationDataList, '0');
                    }
                }

                //M_環境設定_勤怠_基本設定
                if ($dao->selectExistsConfigKintaiBaseSetting()) {
                    $dao->updateConfigKintaiBaseSetting($baseInformationDataList);
                } else {
                    $dao->insertConfigKintaiBaseSetting($baseInformationDataList);
                }
                //[M_環境設定_勤怠_基本設定]が未登録の場合、登録は行わない

                //Z_従業員情報更新管理の登録or更新
                $dao->updateEmployeeInformationUpdateControl($baseInformationDataList);

                $dao->insertEmployeeInformationUpdateControl($baseInformationDataList);

                //再計算対象を実テーブルに登録（タイムアウト回避のため、企業単位でループ処理）
                $reCalculateKigyoList = $dao->selectWorkReCalculateTargetKigyo($baseInformationDataList['updateDatetime']);
                foreach ($reCalculateKigyoList as $kigyoCode) {
                    $count = $count + $dao->insertKintaiReCalculatePersonalCost($baseInformationDataList, $kintaiMasterDataList, $kigyoCode);
                    $count = $count + $dao->updateKintaiReCalculatePersonalCost($baseInformationDataList, $kigyoCode);
                    $count = $count + $dao->insertKintaiReCalculateTrafficCost($baseInformationDataList, $kigyoCode, '0');
                }

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $hidPaidHolidayKubun = $baseInformationDataList['gainfulControlSettingFlag'];

        $this->set(compact('resultCode',
            'resultMessage', 'count', 'hidPaidHolidayKubun'));

    }

    /**
     * 再計算対象登録処理
     *
     * @param Tmf590Dao $dao                     データベースアクセス
     * @param array     $baseInformationDataList 更新値
     * @param array     $kintaiMasterDataList    マスタ値
     * @return bool true:成功 false:失敗
     * @throws AspitDatabaseException
     */
    public function insertReCalculateTargetWork(Tmf590Dao $dao, array $baseInformationDataList, array $kintaiMasterDataList)
    {

        //ない場合、新規として再計算対象なし
        if (!$kintaiMasterDataList) {
            return true;
        }
        //人件費に関わる項目に変更がない場合、再計算対象なし
        if (!$this->validateChangePersonalCostColumn($kintaiMasterDataList, $baseInformationDataList)) {
            return true;
        }

        $shoriDate = date_create_immutable($baseInformationDataList['updateDatetime'])->format(DateTimeUtility::DATE);

        //今月度の取得
        $baseGetsudo = $this->getGetsudo($shoriDate, $kintaiMasterDataList['締日'], $kintaiMasterDataList['月度ﾌﾗｸﾞ']);
        //今月度PAの取得
        $baseGetsudoPa = $this->getGetsudo($shoriDate, $kintaiMasterDataList['締日PA'], $kintaiMasterDataList['月度ﾌﾗｸﾞPA']);

        $dao->deleteKintaiReCalculatePersonalCost_Work($baseInformationDataList['updateDatetime']);

        //2か月前の月度開始日～3か月後の月度終了日
        $getsudoFrom = date_create_immutable($baseGetsudo . '/01')->modify("-2 month")->format('Y/m');
        $getsudoTo = date_create_immutable($baseGetsudo . '/01')->modify('+3 month')->format('Y/m');
        $getsudoDateFrom = $this->getGetsudoDate($getsudoFrom, $kintaiMasterDataList['締日'], $kintaiMasterDataList['月度ﾌﾗｸﾞ']);
        $getsudoDateTo = $this->getGetsudoDate($getsudoTo, $kintaiMasterDataList['締日'], $kintaiMasterDataList['月度ﾌﾗｸﾞ']);

        //[WM_勤怠実績再計算対象勤怠実績]登録処理
        $dao->deleteWM_KintaiReCalculate($baseInformationDataList);
        $dao->insertWM_KintaiReCalculate($baseInformationDataList, $getsudoDateFrom['from'], $getsudoDateTo['to']);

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

            //人件費再計算対象をワークテーブルに登録
            //----社員
            //社員の人件費関連に変更があった場合
            if ($kintaiMasterDataList['締日'] !== $baseInformationDataList['shimeDayShain'] ||
                $kintaiMasterDataList['月度ﾌﾗｸﾞ'] !== $baseInformationDataList['getsudoFlag'] ||
                $kintaiMasterDataList['出勤時間まるめ分'] !== $baseInformationDataList['hasuShoriWorkStart'] ||
                $kintaiMasterDataList['退勤時間まるめ分'] !== $baseInformationDataList['hasuShoriWorkEnd'] ||
                $kintaiMasterDataList['休憩時間まるめ分'] !== $baseInformationDataList['hasuShoriRestTime'] ||
                $kintaiMasterDataList['休憩時間まるめ区分'] !== $baseInformationDataList['hasuShoriRestTimeKubun'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ1単価'] !== (double)$baseInformationDataList['countTanka1'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ2単価'] !== (double)$baseInformationDataList['countTanka2'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ3単価'] !== (double)$baseInformationDataList['countTanka3'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ4単価'] !== (double)$baseInformationDataList['countTanka4'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ5単価'] !== (double)$baseInformationDataList['countTanka5'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ1計上区分'] !== $baseInformationDataList['countCalculateMethod1'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ2計上区分'] !== $baseInformationDataList['countCalculateMethod2'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ3計上区分'] !== $baseInformationDataList['countCalculateMethod3'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ4計上区分'] !== $baseInformationDataList['countCalculateMethod4'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ5計上区分'] !== $baseInformationDataList['countCalculateMethod5'] ||
                $kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting'] ||

                $kintaiMasterDataList['単価まるめ区分'] !== $baseInformationDataList['tankaRound'] ||
                $kintaiMasterDataList['時間外休出深夜計算順'] !== $baseInformationDataList['tankaCalculatePriorityTimeRange'] ||
                $kintaiMasterDataList['曜日計算順'] !== $baseInformationDataList['tankaCalculatePriorityWeek'] ||
                $kintaiMasterDataList['応援計算順'] !== $baseInformationDataList['tankaCalculatePriorityOuen'] ||
                $kintaiMasterDataList['人件費計算対象時間外区分'] !== $baseInformationDataList['calculateTargetOvertimeWork'] ||
                $kintaiMasterDataList['人件費計算対象週40時間超過ﾌﾗｸﾞ'] !== $baseInformationDataList['overtimeWork40HourOver'] ||
                $kintaiMasterDataList['週40時間計算対象休出加算ありﾌﾗｸﾞ'] !== $baseInformationDataList['holidayShiftIn40Hour'] ||
                $kintaiMasterDataList['人件費計算対象深夜時間ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetMidnightTime'] ||
                $kintaiMasterDataList['人件費計算対象休日出勤ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetHolidayShift'] ||
                $kintaiMasterDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetAbsence'] ||
                $kintaiMasterDataList['人件費計算対象休暇適用ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetHoliday'] ||

                $kintaiMasterDataList['人件費まるめ区分'] !== $baseInformationDataList['personalCostRound'] ||
                $kintaiMasterDataList['人件費適用区分'] !== $baseInformationDataList['personalCostApply'] ||
                $kintaiMasterDataList['人件費まるめ区分'] !== $baseInformationDataList['personalCostRound'] ||
                $kintaiMasterDataList['人件費端数'] !== $baseInformationDataList['personalCostHasu'] ||
                $kintaiMasterDataList['月給計上'] !== $baseInformationDataList['salaryOfMonthCalculateMethod'] ||
                $kintaiMasterDataList['月給変動単価算出区分'] !== $baseInformationDataList['salaryOfMonthTankaCalculate'] ||
                $kintaiMasterDataList['社員研修期間区分'] !== $baseInformationDataList['trainTermKubunShain'] ||
                $kintaiMasterDataList['社員研修在籍期間月日区分'] !== $baseInformationDataList['trainTermUnitShain'] ||
                $kintaiMasterDataList['社員研修期間'] !== $baseInformationDataList['trainTermValueShain']) {

                //----人件費
                $dao->insertKintaiReCalculatePersonalCost_Work($baseInformationDataList, $kintaiMasterDataList, $getsudo, $getsudoDate, true);
            }

            //---- PA
            //PAの人件費関連に変更があった場合
            if ($kintaiMasterDataList['締日PA'] !== $baseInformationDataList['shimeDayPA'] ||
                $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] !== $baseInformationDataList['getsudoFlagPA'] ||
                $kintaiMasterDataList['出勤時間まるめ分'] !== $baseInformationDataList['hasuShoriWorkStart'] ||
                $kintaiMasterDataList['退勤時間まるめ分'] !== $baseInformationDataList['hasuShoriWorkEnd'] ||
                $kintaiMasterDataList['休憩時間まるめ分'] !== $baseInformationDataList['hasuShoriRestTime'] ||
                $kintaiMasterDataList['休憩時間まるめ区分'] !== $baseInformationDataList['hasuShoriRestTimeKubun'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ1単価'] !== (double)$baseInformationDataList['countTanka1'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ2単価'] !== (double)$baseInformationDataList['countTanka2'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ3単価'] !== (double)$baseInformationDataList['countTanka3'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ4単価'] !== (double)$baseInformationDataList['countTanka4'] ||
                (double)$kintaiMasterDataList['ｶｳﾝﾄ5単価'] !== (double)$baseInformationDataList['countTanka5'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ1計上区分'] !== $baseInformationDataList['countCalculateMethod1'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ2計上区分'] !== $baseInformationDataList['countCalculateMethod2'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ3計上区分'] !== $baseInformationDataList['countCalculateMethod3'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ4計上区分'] !== $baseInformationDataList['countCalculateMethod4'] ||
                $kintaiMasterDataList['ｶｳﾝﾄ5計上区分'] !== $baseInformationDataList['countCalculateMethod5'] ||
                $kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting'] ||

                $kintaiMasterDataList['単価まるめ区分'] !== $baseInformationDataList['tankaRound'] ||
                $kintaiMasterDataList['時間外休出深夜計算順'] !== $baseInformationDataList['tankaCalculatePriorityTimeRange'] ||
                $kintaiMasterDataList['曜日計算順'] !== $baseInformationDataList['tankaCalculatePriorityWeek'] ||
                $kintaiMasterDataList['応援計算順'] !== $baseInformationDataList['tankaCalculatePriorityOuen'] ||
                $kintaiMasterDataList['人件費計算対象時間外区分'] !== $baseInformationDataList['calculateTargetOvertimeWork'] ||
                $kintaiMasterDataList['人件費計算対象週40時間超過ﾌﾗｸﾞ'] !== $baseInformationDataList['overtimeWork40HourOver'] ||
                $kintaiMasterDataList['週40時間計算対象休出加算ありﾌﾗｸﾞ'] !== $baseInformationDataList['holidayShiftIn40Hour'] ||
                $kintaiMasterDataList['人件費計算対象深夜時間ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetMidnightTime'] ||
                $kintaiMasterDataList['人件費計算対象休日出勤ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetHolidayShift'] ||
                $kintaiMasterDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetAbsence'] ||
                $kintaiMasterDataList['人件費計算対象休暇適用ﾌﾗｸﾞ'] !== $baseInformationDataList['calculateTargetHoliday'] ||

                $kintaiMasterDataList['人件費適用区分'] !== $baseInformationDataList['personalCostApply'] ||
                $kintaiMasterDataList['人件費まるめ区分'] !== $baseInformationDataList['personalCostRound'] ||
                $kintaiMasterDataList['人件費端数'] !== $baseInformationDataList['personalCostHasu'] ||
                $kintaiMasterDataList['月給計上'] !== $baseInformationDataList['salaryOfMonthCalculateMethod'] ||
                $kintaiMasterDataList['月給変動単価算出区分'] !== $baseInformationDataList['salaryOfMonthTankaCalculate'] ||
                $kintaiMasterDataList['パート研修期間区分'] !== $baseInformationDataList['trainTermKubunPart'] ||
                $kintaiMasterDataList['パート研修在籍期間月日区分'] !== $baseInformationDataList['trainTermUnitPart'] ||
                $kintaiMasterDataList['パート研修期間'] !== $baseInformationDataList['trainTermValuePart'] ||
                $kintaiMasterDataList['アルバイト研修期間区分'] !== $baseInformationDataList['trainTermKubunArbeit'] ||
                $kintaiMasterDataList['アルバイト研修在籍期間月日区分'] !== $baseInformationDataList['trainTermUnitArbeit'] ||
                $kintaiMasterDataList['アルバイト研修期間'] !== $baseInformationDataList['trainTermValueArbeit']) {

                //----人件費
                $dao->insertKintaiReCalculatePersonalCost_Work($baseInformationDataList, $kintaiMasterDataList, $getsudoPa, $getsudoDatePa, false);
            }

            //交通費再計算対象をワークテーブルに登録
            //----社員
            //社員の交通費関連に変更があった場合
            $masterTrafficCostLimit = number_format((double)$kintaiMasterDataList['交通費上限'], 4);
            $updateTrafficCostLimit = number_format((double)$baseInformationDataList['trafficCostKigyoLimitSetting'], 4);
            if ($kintaiMasterDataList['締日'] !== $baseInformationDataList['shimeDayShain'] ||
                $kintaiMasterDataList['月度ﾌﾗｸﾞ'] !== $baseInformationDataList['getsudoFlag'] ||
                $kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting'] ||
                $kintaiMasterDataList['ﾏｲｶｰ交通費単価切替日'] !== $baseInformationDataList['myCarTankaChangeDate'] ||
                (double)$kintaiMasterDataList['ﾘｯﾀｰ旧単価'] !== (double)$baseInformationDataList['myCarLitterTanka'] ||
                (double)$kintaiMasterDataList['ﾘｯﾀｰ新単価'] !== (double)$baseInformationDataList['myCarLitterNewTanka'] ||
                (double)$kintaiMasterDataList['走行距離'] !== (double)$baseInformationDataList['mileagePerLiter'] ||

                $kintaiMasterDataList['交通費計上'] !== $baseInformationDataList['trafficCostCalculateMethod'] ||
                $masterTrafficCostLimit !== $updateTrafficCostLimit) {
                //----交通費
                $dao->insertKintaiReCalculateTrafficCost_Work($baseInformationDataList, $kintaiMasterDataList, $getsudo, $getsudoDate, true);

            }

            //---- PA
            //PAの交通費関連に変更があった場合
            if ($kintaiMasterDataList['締日PA'] !== $baseInformationDataList['shimeDayPA'] ||
                $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] !== $baseInformationDataList['getsudoFlagPA'] ||
                $kintaiMasterDataList['ＦＣ店舗設定'] !== $baseInformationDataList['fcTenpoSetting'] ||
                $kintaiMasterDataList['ﾏｲｶｰ交通費単価切替日'] !== $baseInformationDataList['myCarTankaChangeDate'] ||
                (double)$kintaiMasterDataList['ﾘｯﾀｰ旧単価'] !== (double)$baseInformationDataList['myCarLitterTanka'] ||
                (double)$kintaiMasterDataList['ﾘｯﾀｰ新単価'] !== (double)$baseInformationDataList['myCarLitterNewTanka'] ||
                (double)$kintaiMasterDataList['走行距離'] !== (double)$baseInformationDataList['mileagePerLiter'] ||

                $kintaiMasterDataList['交通費計上'] !== $baseInformationDataList['trafficCostCalculateMethod'] ||
                $masterTrafficCostLimit !== $updateTrafficCostLimit) {
                //----交通費
                $dao->insertKintaiReCalculateTrafficCost_Work($baseInformationDataList, $kintaiMasterDataList, $getsudoPa, $getsudoDatePa, false);

            }

        }

        return true;
    }

    /**
     * 店舗別再計算対象登録処理
     *
     * @param Tmf590Dao $dao        データベースアクセス
     * @param array     $dataList   ['マスタ']マスタ値 ['更新値']更新値
     * @param string    $deleteMode 店舗設定削除モード(削除の場合、再計算対象となる)0:削除なし 1:人件費設定削除 2:交通費設定削除
     * @return bool true:成功 false:失敗
     * @throws AspitDatabaseException
     */
    public function insertReCalculateTargetWorkByTenpo(Tmf590Dao $dao, array $dataList, string $deleteMode)
    {

        //人件費に関わる項目に変更がない場合、再計算対象なし
        if (!($deleteMode !== self::TENPO_SETTING_DELETE_NONE)) {
            if (!$this->validateChangePersonalCostColumnByTenpo($dataList)) {
                return true;
            }
        }

        $shoriDate = date_create_immutable($dataList['updateDatetime'])->format(DateTimeUtility::DATE);

        //今月度の取得
        $baseGetsudo = $this->getGetsudo($shoriDate, $dataList['マスタ']['締日'], $dataList['マスタ']['月度ﾌﾗｸﾞ']);
        //今月度PAの取得
        $baseGetsudoPa = $this->getGetsudo($shoriDate, $dataList['マスタ']['締日PA'], $dataList['マスタ']['月度ﾌﾗｸﾞPA']);

        $dao->deleteKintaiReCalculatePersonalCost_Work($dataList['updateDatetime']);

        //2か月前の月度開始日～今月度の月度終了日(※)
        //※未来日には休みの勤怠実績が存在しうるが、カウント設定、交通費上限が影響しないため、未来日は見ない
        $getsudoFrom = date_create_immutable($baseGetsudo . '/01')->modify("-2 month")->format('Y/m');
        $getsudoTo = date_create_immutable($baseGetsudo . '/01')->format('Y/m');
        $getsudoDateFrom = $this->getGetsudoDate($getsudoFrom, $dataList['マスタ']['締日'], $dataList['マスタ']['月度ﾌﾗｸﾞ']);
        $getsudoDateTo = $this->getGetsudoDate($getsudoTo, $dataList['マスタ']['締日'], $dataList['マスタ']['月度ﾌﾗｸﾞ']);

        //[WM_勤怠実績再計算対象勤怠実績]登録処理
        $dao->deleteWM_KintaiReCalculate($dataList);
        $dao->insertWM_KintaiReCalculate($dataList, $getsudoDateFrom['from'], $getsudoDateTo['to']);

        //月度単位のループ
        for ($idx = 0; $idx <= 2; $idx++) {
            //対象月度の設定
            $getsudo = date_create_immutable($baseGetsudo . '/01')->modify("-{$idx} month")->format('Y/m');
            $getsudoPa = date_create_immutable($baseGetsudoPa . '/01')->modify("-{$idx} month")->format('Y/m');

            //対象月度開始日、終了日の取得
            $getsudoDate = $this->getGetsudoDate($getsudo, $dataList['マスタ']['締日'], $dataList['マスタ']['月度ﾌﾗｸﾞ']);
            $getsudoDatePa = $this->getGetsudoDate($getsudoPa, $dataList['マスタ']['締日PA'], $dataList['マスタ']['月度ﾌﾗｸﾞPA']);

            //今月度の場合、月度終了日に処理日を設定
            if ($idx === 0) {
                $getsudoDate['to'] = $shoriDate;
                $getsudoDatePa['to'] = $shoriDate;
            }

            //人件費再計算対象をワークテーブルに登録
            if ($deleteMode === self::TENPO_SETTING_DELETE_PERSONAL_COST ||
                $dataList['マスタ']['ｶｳﾝﾄ単価1'] !== $dataList['更新値']['ｶｳﾝﾄ単価1'] ||
                $dataList['マスタ']['ｶｳﾝﾄ単価2'] !== $dataList['更新値']['ｶｳﾝﾄ単価2'] ||
                $dataList['マスタ']['ｶｳﾝﾄ単価3'] !== $dataList['更新値']['ｶｳﾝﾄ単価3'] ||
                $dataList['マスタ']['ｶｳﾝﾄ単価4'] !== $dataList['更新値']['ｶｳﾝﾄ単価4'] ||
                $dataList['マスタ']['ｶｳﾝﾄ単価5'] !== $dataList['更新値']['ｶｳﾝﾄ単価5'] ||
                $dataList['マスタ']['ｶｳﾝﾄ計上区分1'] !== $dataList['更新値']['ｶｳﾝﾄ計上区分1'] ||
                $dataList['マスタ']['ｶｳﾝﾄ計上区分2'] !== $dataList['更新値']['ｶｳﾝﾄ計上区分2'] ||
                $dataList['マスタ']['ｶｳﾝﾄ計上区分3'] !== $dataList['更新値']['ｶｳﾝﾄ計上区分3'] ||
                $dataList['マスタ']['ｶｳﾝﾄ計上区分4'] !== $dataList['更新値']['ｶｳﾝﾄ計上区分4'] ||
                $dataList['マスタ']['ｶｳﾝﾄ計上区分5'] !== $dataList['更新値']['ｶｳﾝﾄ計上区分5']) {

                //----人件費

                //----社員
                //社員の人件費関連に変更があった場合
                $dao->insertKintaiReCalculatePersonalCost_WorkByTenpo($dataList, $getsudo, $getsudoDate, true);
                //---- PA
                //PAの人件費関連に変更があった場合
                $dao->insertKintaiReCalculatePersonalCost_WorkByTenpo($dataList, $getsudoPa, $getsudoDatePa, false);
            }


            //交通費再計算対象をワークテーブルに登録
            if ($deleteMode === self::TENPO_SETTING_DELETE_TRAFFIC_COST ||
                $dataList['マスタ']['交通費上限'] !== $dataList['更新値']['交通費上限']) {
                //----交通費
                //----社員
                //社員の交通費関連に変更があった場合
                $dao->insertKintaiReCalculateTrafficCost_WorkByTenpo($dataList, $getsudo, $getsudoDate, true);
                //---- PA
                //PAの交通費関連に変更があった場合
                $dao->insertKintaiReCalculateTrafficCost_WorkByTenpo($dataList, $getsudoPa, $getsudoDatePa, false);

            }

        }

        return true;
    }

    /**
     * 店舗別再計算対象用配列作成処理
     *
     * @param array  $masterDataList   マスタ値
     * @param array  $updateDataList   更新値
     * @param string $tenpoSettingMode 設定を行う対象機能
     * @return array
     */
    public function createVariableForReCalculateTargetByTenpo(array $masterDataList, array $updateDataList, string $tenpoSettingMode): array
    {

        $returnDataList['マスタ']['締日'] = $masterDataList['締日'];
        $returnDataList['マスタ']['締日PA'] = $masterDataList['締日PA'];
        $returnDataList['マスタ']['月度ﾌﾗｸﾞ'] = $masterDataList['月度ﾌﾗｸﾞ'];
        $returnDataList['マスタ']['月度ﾌﾗｸﾞPA'] = $masterDataList['月度ﾌﾗｸﾞPA'];
        $returnDataList['マスタ']['年度ﾌﾗｸﾞ'] = $masterDataList['年度ﾌﾗｸﾞ'];

        $returnDataList['マスタ']['交通費上限'] = '';
        $returnDataList['更新値']['交通費上限'] = '';

        $returnDataList['マスタ']['ｶｳﾝﾄ単価1'] = '';
        $returnDataList['マスタ']['ｶｳﾝﾄ単価2'] = '';
        $returnDataList['マスタ']['ｶｳﾝﾄ単価3'] = '';
        $returnDataList['マスタ']['ｶｳﾝﾄ単価4'] = '';
        $returnDataList['マスタ']['ｶｳﾝﾄ単価5'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ単価1'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ単価2'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ単価3'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ単価4'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ単価5'] = '';
        $returnDataList['マスタ']['ｶｳﾝﾄ計上区分1'] = '';
        $returnDataList['マスタ']['ｶｳﾝﾄ計上区分2'] = '';
        $returnDataList['マスタ']['ｶｳﾝﾄ計上区分3'] = '';
        $returnDataList['マスタ']['ｶｳﾝﾄ計上区分4'] = '';
        $returnDataList['マスタ']['ｶｳﾝﾄ計上区分5'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ計上区分1'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ計上区分2'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ計上区分3'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ計上区分4'] = '';
        $returnDataList['更新値']['ｶｳﾝﾄ計上区分5'] = '';

        switch ($tenpoSettingMode) {
            case self::TENPO_SETTING_COUNT_NAME:
                $returnDataList['マスタ']['ｶｳﾝﾄ単価1'] = number_format((double)$masterDataList['ｶｳﾝﾄ1単価'], 4);
                $returnDataList['マスタ']['ｶｳﾝﾄ単価2'] = number_format((double)$masterDataList['ｶｳﾝﾄ2単価'], 4);
                $returnDataList['マスタ']['ｶｳﾝﾄ単価3'] = number_format((double)$masterDataList['ｶｳﾝﾄ3単価'], 4);
                $returnDataList['マスタ']['ｶｳﾝﾄ単価4'] = number_format((double)$masterDataList['ｶｳﾝﾄ4単価'], 4);
                $returnDataList['マスタ']['ｶｳﾝﾄ単価5'] = number_format((double)$masterDataList['ｶｳﾝﾄ5単価'], 4);
                $returnDataList['更新値']['ｶｳﾝﾄ単価1'] = number_format((double)$updateDataList['countTanka1_loadLayerCountSetting'], 4);
                $returnDataList['更新値']['ｶｳﾝﾄ単価2'] = number_format((double)$updateDataList['countTanka2_loadLayerCountSetting'], 4);
                $returnDataList['更新値']['ｶｳﾝﾄ単価3'] = number_format((double)$updateDataList['countTanka3_loadLayerCountSetting'], 4);
                $returnDataList['更新値']['ｶｳﾝﾄ単価4'] = number_format((double)$updateDataList['countTanka4_loadLayerCountSetting'], 4);
                $returnDataList['更新値']['ｶｳﾝﾄ単価5'] = number_format((double)$updateDataList['countTanka5_loadLayerCountSetting'], 4);
                $returnDataList['マスタ']['ｶｳﾝﾄ計上区分1'] = $masterDataList['ｶｳﾝﾄ1計上区分'];
                $returnDataList['マスタ']['ｶｳﾝﾄ計上区分2'] = $masterDataList['ｶｳﾝﾄ2計上区分'];
                $returnDataList['マスタ']['ｶｳﾝﾄ計上区分3'] = $masterDataList['ｶｳﾝﾄ3計上区分'];
                $returnDataList['マスタ']['ｶｳﾝﾄ計上区分4'] = $masterDataList['ｶｳﾝﾄ4計上区分'];
                $returnDataList['マスタ']['ｶｳﾝﾄ計上区分5'] = $masterDataList['ｶｳﾝﾄ5計上区分'];
                $returnDataList['更新値']['ｶｳﾝﾄ計上区分1'] = $updateDataList['calculateMethodKubunCount1_loadLayerCountSetting'];
                $returnDataList['更新値']['ｶｳﾝﾄ計上区分2'] = $updateDataList['calculateMethodKubunCount2_loadLayerCountSetting'];
                $returnDataList['更新値']['ｶｳﾝﾄ計上区分3'] = $updateDataList['calculateMethodKubunCount3_loadLayerCountSetting'];
                $returnDataList['更新値']['ｶｳﾝﾄ計上区分4'] = $updateDataList['calculateMethodKubunCount4_loadLayerCountSetting'];
                $returnDataList['更新値']['ｶｳﾝﾄ計上区分5'] = $updateDataList['calculateMethodKubunCount5_loadLayerCountSetting'];
                break;
            case self::TENPO_SETTING_TRAFFIC_COST_LIMIT:
                $returnDataList['マスタ']['交通費上限'] = number_format((double)$masterDataList['交通費上限'], 4);
                $returnDataList['更新値']['交通費上限'] = number_format((double)$updateDataList['trafficCostLimit_loadLayerTrafficCostLimit'], 4);
                break;
        }

        return $returnDataList;
    }

    /**
     * 人件費に関わる項目が変更されているか
     *
     * @param array $kintaiMasterDataList    マスタ値
     * @param array $baseInformationDataList 更新値
     * @return bool true:変更あり false:変更なし
     */
    public function validateChangePersonalCostColumn(array $kintaiMasterDataList, array $baseInformationDataList)
    {

        if ($kintaiMasterDataList['締日'] === $baseInformationDataList['shimeDayShain'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞ'] === $baseInformationDataList['getsudoFlag'] &&
            $kintaiMasterDataList['締日PA'] === $baseInformationDataList['shimeDayPA'] &&
            $kintaiMasterDataList['月度ﾌﾗｸﾞPA'] === $baseInformationDataList['getsudoFlagPA'] &&
            $kintaiMasterDataList['出勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkStart'] &&
            $kintaiMasterDataList['退勤時間まるめ分'] === $baseInformationDataList['hasuShoriWorkEnd'] &&
            $kintaiMasterDataList['休憩時間まるめ分'] === $baseInformationDataList['hasuShoriRestTime'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ1単価'] === (double)$baseInformationDataList['countTanka1'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ2単価'] === (double)$baseInformationDataList['countTanka2'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ3単価'] === (double)$baseInformationDataList['countTanka3'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ4単価'] === (double)$baseInformationDataList['countTanka4'] &&
            (double)$kintaiMasterDataList['ｶｳﾝﾄ5単価'] === (double)$baseInformationDataList['countTanka5'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ1計上区分'] === $baseInformationDataList['countCalculateMethod1'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ2計上区分'] === $baseInformationDataList['countCalculateMethod2'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ3計上区分'] === $baseInformationDataList['countCalculateMethod3'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ4計上区分'] === $baseInformationDataList['countCalculateMethod4'] &&
            $kintaiMasterDataList['ｶｳﾝﾄ5計上区分'] === $baseInformationDataList['countCalculateMethod5'] &&
            $kintaiMasterDataList['ＦＣ店舗設定'] === $baseInformationDataList['fcTenpoSetting'] &&

            $kintaiMasterDataList['単価まるめ区分'] === $baseInformationDataList['tankaRound'] &&
            $kintaiMasterDataList['時間外休出深夜計算順'] === $baseInformationDataList['tankaCalculatePriorityTimeRange'] &&
            $kintaiMasterDataList['曜日計算順'] === $baseInformationDataList['tankaCalculatePriorityWeek'] &&
            $kintaiMasterDataList['応援計算順'] === $baseInformationDataList['tankaCalculatePriorityOuen'] &&
            $kintaiMasterDataList['人件費計算対象時間外区分'] === $baseInformationDataList['calculateTargetOvertimeWork'] &&
            $kintaiMasterDataList['人件費計算対象週40時間超過ﾌﾗｸﾞ'] === $baseInformationDataList['overtimeWork40HourOver'] &&
            $kintaiMasterDataList['週40時間計算対象休出加算ありﾌﾗｸﾞ'] === $baseInformationDataList['holidayShiftIn40Hour'] &&
            $kintaiMasterDataList['人件費計算対象深夜時間ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetMidnightTime'] &&
            $kintaiMasterDataList['人件費計算対象休日出勤ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHolidayShift'] &&
            $kintaiMasterDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetAbsence'] &&
            $kintaiMasterDataList['人件費計算対象休暇適用ﾌﾗｸﾞ'] === $baseInformationDataList['calculateTargetHoliday'] &&

            $kintaiMasterDataList['人件費適用区分'] === $baseInformationDataList['personalCostApply'] &&
            $kintaiMasterDataList['人件費まるめ区分'] === $baseInformationDataList['personalCostRound'] &&
            $kintaiMasterDataList['人件費端数'] === $baseInformationDataList['personalCostHasu'] &&
            $kintaiMasterDataList['月給計上'] === $baseInformationDataList['salaryOfMonthCalculateMethod'] &&
            $kintaiMasterDataList['月給変動単価算出区分'] === $baseInformationDataList['salaryOfMonthTankaCalculate'] &&
            $kintaiMasterDataList['交通費計上'] === $baseInformationDataList['trafficCostCalculateMethod'] &&
            (int)$kintaiMasterDataList['交通費上限'] === (int)$baseInformationDataList['trafficCostKigyoLimitSetting'] &&

            $kintaiMasterDataList['ﾏｲｶｰ交通費単価切替日'] === $baseInformationDataList['myCarTankaChangeDate'] &&
            (double)$kintaiMasterDataList['ﾘｯﾀｰ旧単価'] === (double)$baseInformationDataList['myCarLitterTanka'] &&
            (double)$kintaiMasterDataList['ﾘｯﾀｰ新単価'] === (double)$baseInformationDataList['myCarLitterNewTanka'] &&
            (double)$kintaiMasterDataList['走行距離'] === (double)$baseInformationDataList['mileagePerLiter'] &&

            $kintaiMasterDataList['社員研修期間区分'] === $baseInformationDataList['trainTermKubunShain'] &&
            $kintaiMasterDataList['社員研修在籍期間月日区分'] === $baseInformationDataList['trainTermUnitShain'] &&
            $kintaiMasterDataList['社員研修期間'] === $baseInformationDataList['trainTermValueShain'] &&
            $kintaiMasterDataList['ﾊﾟｰﾄ研修期間区分'] === $baseInformationDataList['trainTermKubunPart'] &&
            $kintaiMasterDataList['ﾊﾟｰﾄ研修在籍期間月日区分'] === $baseInformationDataList['trainTermUnitPart'] &&
            $kintaiMasterDataList['ﾊﾟｰﾄ研修期間'] === $baseInformationDataList['trainTermValuePart'] &&
            $kintaiMasterDataList['ｱﾙﾊﾞｲﾄ研修期間区分'] === $baseInformationDataList['trainTermKubunArbeit'] &&
            $kintaiMasterDataList['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分'] === $baseInformationDataList['trainTermUnitArbeit'] &&
            $kintaiMasterDataList['ｱﾙﾊﾞｲﾄ研修期間'] === $baseInformationDataList['trainTermValueArbeit']) {
            return false;
        } else {
            return true;
        }

    }

    /**
     * 人件費に関わる項目が変更されているか(店舗別)
     *
     * @param array $dataList ['マスタ']マスタ値 ['更新値']更新値
     * @return bool true:変更あり false:変更なし
     */
    public function validateChangePersonalCostColumnByTenpo(array $dataList)
    {

        if ($dataList['マスタ']['ｶｳﾝﾄ単価1'] === $dataList['更新値']['ｶｳﾝﾄ単価1'] &&
            $dataList['マスタ']['ｶｳﾝﾄ単価2'] === $dataList['更新値']['ｶｳﾝﾄ単価2'] &&
            $dataList['マスタ']['ｶｳﾝﾄ単価3'] === $dataList['更新値']['ｶｳﾝﾄ単価3'] &&
            $dataList['マスタ']['ｶｳﾝﾄ単価4'] === $dataList['更新値']['ｶｳﾝﾄ単価4'] &&
            $dataList['マスタ']['ｶｳﾝﾄ単価5'] === $dataList['更新値']['ｶｳﾝﾄ単価5'] &&
            $dataList['マスタ']['ｶｳﾝﾄ計上区分1'] === $dataList['更新値']['ｶｳﾝﾄ計上区分1'] &&
            $dataList['マスタ']['ｶｳﾝﾄ計上区分2'] === $dataList['更新値']['ｶｳﾝﾄ計上区分2'] &&
            $dataList['マスタ']['ｶｳﾝﾄ計上区分3'] === $dataList['更新値']['ｶｳﾝﾄ計上区分3'] &&
            $dataList['マスタ']['ｶｳﾝﾄ計上区分4'] === $dataList['更新値']['ｶｳﾝﾄ計上区分4'] &&
            $dataList['マスタ']['ｶｳﾝﾄ計上区分5'] === $dataList['更新値']['ｶｳﾝﾄ計上区分5'] &&
            $dataList['マスタ']['交通費上限'] === $dataList['更新値']['交通費上限']) {
            return false;
        } else {
            return true;
        }

    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadTabBaseMethod で呼ばれる。
     */
    public function loadTabBaseMethod()
    {
        $this->getLogger()->operation('初期表示');
        $this->logger->debug('Tmf590Controller->loadTabBaseMethod：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理

        //画面表示値取得
        $dao = new Tmf590Dao($this);
        try {
            $baseInformationDataList = $dao->selectKintaiMasterBaseInformation();

            $isExistFcSetting = $dao->selectExistFcSetting();

            $minYear = date_create_immutable('today')->modify('-2 year')->format('Y');
            $maxYear = date_create_immutable('today')->modify('+1 year')->format('Y');

            //**************SelectBoxリスト******************
            //締日リスト
            $shimeDayList = [];
            for ($idx = 1; $idx < 28; $idx++) {
                $shimeDayList[(string)$idx] = (string)$idx;
            }
            $shimeDayList['99'] = '月末';

            //時刻・時リスト
            $hourList = [];
            for ($idx = 0; $idx < 24; $idx++) {
                $hourList[str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            }

            //時刻・分リスト
            $minuteList['00'] = '00';
            $minuteList['15'] = '15';
            $minuteList['30'] = '30';
            $minuteList['45'] = '45';

            //まるめ分リスト
            $roundMinuteList['1'] = '1';
            $roundMinuteList['5'] = '5';
            $roundMinuteList['6'] = '6';
            $roundMinuteList['10'] = '10';
            $roundMinuteList['15'] = '15';
            $roundMinuteList['30'] = '30';
            $roundMinuteList['60'] = '60';

            //打刻支援リスト
            $dakokuSupportList['0'] = '';
            $dakokuSupportList['10'] = '10';
            $dakokuSupportList['15'] = '15';
            $dakokuSupportList['20'] = '20';
            $dakokuSupportList['30'] = '30';
            $dakokuSupportList['40'] = '40';
            $dakokuSupportList['45'] = '45';
            $dakokuSupportList['50'] = '50';
            $dakokuSupportList['60'] = '60';
            $dakokuSupportList['70'] = '70';
            $dakokuSupportList['80'] = '80';
            $dakokuSupportList['90'] = '90';

            //シフト申請開始リスト
            $shiftApplyStartList['0'] = '設定なし';
            $shiftApplyStartList['1'] = '翌週';
            $shiftApplyStartList['2'] = '翌々週';
            $shiftApplyStartList['3'] = '翌月';

            //シフト申請期間リスト
            $shiftApplyTermList['0'] = '設定なし';
            $shiftApplyTermList['1'] = '１週間';
            $shiftApplyTermList['2'] = '２週間';
            $shiftApplyTermList['3'] = '１ヶ月間';

            //シフト申請期限リスト
            $shiftApplyLimitList['0'] = '設定なし';
            for ($idx = 1; $idx < 32; $idx++) {
                $shiftApplyLimitList[(string)$idx] = (string)$idx;
            }

            $meisaiFormData = $this->request->getData()
                + [
                    'shimeDayList'        => $shimeDayList,
                    'hourList'            => $hourList,
                    'minuteList'          => $minuteList,
                    'roundMinuteList'     => $roundMinuteList,
                    'dakokuSupportList'   => $dakokuSupportList,
                    'shiftApplyStartList' => $shiftApplyStartList,
                    'shiftApplyTermList'  => $shiftApplyTermList,
                    'shiftApplyLimitList' => $shiftApplyLimitList,
                ];
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }


        //・画面固有View変数の初期化
        $this->set(compact('resultCode',
            'baseInformationDataList',
            'isExistFcSetting',
            'meisaiFormData',
            'minYear',
            'maxYear'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerSearch で呼ばれる。
     */
    public function loadLayerSearch()
    {
        $this->logger->operation('(店舗検索)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerSearch：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $requestData = $this->request->getData();
        $mode = $requestData['mode'];
        $limit = $requestData['pageLimit'];
        $displayOrder = $requestData['displayOrder'];

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'mode', 'limit', 'displayOrder'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerSearchMeisai で呼ばれる。
     */
    public function loadLayerSearchMeisai()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchlayerController->loadLayerMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        $resultCode = CODE_SUCCESSFUL;
        //$currentSelected = explode(',', $requestData['currentSelected']);
        // リストデータ取得処理
        try {
            $dao = new Tmf590Dao($this);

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
            $pagingData = $dao->selectSearchLayerPageData($criteria, $pagingData, $requestData['mode']);
            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total > 0) {
                $this->set(compact('requestData', 'pagingData', 'currentSelected', 'resultCode'));
            } else {
                $resultCode = CODE_NO_RECORD;
                $this->set(compact('resultCode'));
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->set(compact('resultCode'));
        }
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerTankaTimeNameSetting で呼ばれる。
     */
    public function loadLayerTankaTimeNameSetting()
    {
        $this->logger->operation('(単価時間帯名称)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerTankaTimeNameSetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $dao = new Tmf590Dao($this);
        try {

            $requestData = $this->request->getData();

            $resultList = $dao->selectKintaiMasterByTenpo($requestData['mode'], $requestData['type'], $requestData['value']);

        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData'));
    }

    /**
     * 店舗別単価時間名称更新処理。(削除処理も兼用)
     */
    public function insertUpdateTankaTimeNameSetting()
    {
        $this->getLogger()->operation('単価時間帯名称 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf590Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {
                $updateMode = $updateDataList['updateMode'];

                //削除処理でも更新するため、値の初期化処理
                if ($updateMode === self::TENPO_SETTING_DELETE) {
                    $updateDataList['tankaTimeName1_loadLayerTankaTimeNameSetting'] = '';
                    $updateDataList['tankaTimeName2_loadLayerTankaTimeNameSetting'] = '';
                    $updateDataList['tankaTimeName3_loadLayerTankaTimeNameSetting'] = '';
                    $updateDataList['tankaTimeName4_loadLayerTankaTimeNameSetting'] = '';
                }

                //M_勤怠基本_業態店舗
                if ($dao->selectExistsKintaiMasterByTenpo($updateDataList)) {
                    $dao->updateKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_TANKA_TIME_RANGE_NAME, $updateMode);
                } else {
                    if ($updateMode === self::TENPO_SETTING_INSERT) {
                        $dao->insertKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_TANKA_TIME_RANGE_NAME);
                    }
                }

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }


        $this->set(compact('resultCode',
            'resultMessage'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerCountSetting で呼ばれる。
     */
    public function loadLayerCountSetting()
    {
        $this->logger->operation('(カウント設定)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerCountSetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $dao = new Tmf590Dao($this);
        try {

            $requestData = $this->request->getData();

            $resultList = $dao->selectKintaiMasterByTenpo($requestData['mode'], $requestData['type'], $requestData['value']);

        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData'));
        $this->set(compact('resultCode', 'resultList', 'requestData'));
    }

    /**
     * 店舗別ｶｳﾝﾄ更新処理。
     */
    public function insertUpdateCountSetting()
    {
        $this->getLogger()->operation('カウント設定 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf590Dao($this);

        try {
            //マスタ値取得
            if ($updateDataList['tenpoCode'] !== '0') {
                $type = '3'; //店舗設定
                $value = $updateDataList['tenpoCode'];
            } else {
                $type = '1'; //業態設定
                $value = $updateDataList['gyotaiCode'];
            }
            $kintaiMasterByTenpo = $dao->selectKintaiMasterByTenpo(self::TENPO_SETTING_COUNT_NAME, $type, $value);

            $reCalculateDataList = $this->createVariableForReCalculateTargetByTenpo($kintaiMasterByTenpo, $updateDataList, self::TENPO_SETTING_COUNT_NAME);
            $reCalculateDataList['updateDatetime'] = $updateDataList['updateDatetime'];
            $reCalculateDataList['tenpoCode'] = $updateDataList['tenpoCode'];

            //再計算対象ワーク登録
            $this->insertReCalculateTargetWorkByTenpo($dao, $reCalculateDataList,
                $updateDataList['updateMode'] === self::TENPO_SETTING_DELETE ? self::TENPO_SETTING_DELETE_PERSONAL_COST : self::TENPO_SETTING_DELETE_NONE);

            $count = 0;
            $this->transaction(function () use ($dao, $updateDataList, $reCalculateDataList, &$count) {
                $updateMode = $updateDataList['updateMode'];

                //削除処理でも更新するため、値の初期化処理
                if ($updateMode === self::TENPO_SETTING_DELETE) {
                    $updateDataList['countTankaName1_loadLayerCountSetting'] = '';
                    $updateDataList['countTankaName2_loadLayerCountSetting'] = '';
                    $updateDataList['countTankaName3_loadLayerCountSetting'] = '';
                    $updateDataList['countTankaName4_loadLayerCountSetting'] = '';
                    $updateDataList['countTankaName5_loadLayerCountSetting'] = '';
                    $updateDataList['countTanka1_loadLayerCountSetting'] = '0';
                    $updateDataList['countTanka2_loadLayerCountSetting'] = '0';
                    $updateDataList['countTanka3_loadLayerCountSetting'] = '0';
                    $updateDataList['countTanka4_loadLayerCountSetting'] = '0';
                    $updateDataList['countTanka5_loadLayerCountSetting'] = '0';
                    $updateDataList['calculateMethodKubunCount1_loadLayerCountSetting'] = '0';
                    $updateDataList['calculateMethodKubunCount2_loadLayerCountSetting'] = '0';
                    $updateDataList['calculateMethodKubunCount3_loadLayerCountSetting'] = '0';
                    $updateDataList['calculateMethodKubunCount4_loadLayerCountSetting'] = '0';
                    $updateDataList['calculateMethodKubunCount5_loadLayerCountSetting'] = '0';
                }

                //M_勤怠基本_業態店舗
                if ($dao->selectExistsKintaiMasterByTenpo($updateDataList)) {
                    $dao->updateKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_COUNT_NAME, $updateMode);
                } else {
                    if ($updateMode === self::TENPO_SETTING_INSERT) {
                        $dao->insertKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_COUNT_NAME);
                    }
                }

                //M_勤怠基本ｶｳﾝﾄ単価設定登録
                for ($idx = 1; $idx <= 3; $idx++) {
                    //配列の格納を企業単位と合わせる
                    $updateDataList['countTanka' . $idx] = $updateDataList['countTanka' . $idx . '_loadLayerCountSetting'];
                    $updateDataList['countCalculateMethod' . $idx] = $updateDataList['calculateMethodKubunCount' . $idx . '_loadLayerCountSetting'];
                }
                if ($updateDataList['countTanka1'] === '0' &&
                    $updateDataList['countTanka2'] === '0' &&
                    $updateDataList['countTanka3'] === '0') {
                    //ｶｳﾝﾄ単価が全て0の場合、レコード削除
                    $dao->deleteConfigKintaiBaseSetting($updateDataList['tenpoCode']);
                } else {
                    if ($dao->selectExistsKintaiBaseCountTankaSettingMaster($updateDataList['tenpoCode'])) {
                        $dao->updateKintaiBaseCountTankaSettingMaster($updateDataList, $updateDataList['tenpoCode']);
                    } else {
                        $dao->insertKintaiBaseCountTankaSettingMaster($updateDataList, $updateDataList['tenpoCode']);
                    }
                }

                //再計算対象を実テーブルに登録
                $count = $count + $dao->insertKintaiReCalculatePersonalCostByTenpo($reCalculateDataList['updateDatetime'], $updateDataList['tenpoCode']);
                $count = $count + $dao->insertKintaiReCalculateTrafficCost($updateDataList, $this->getAspitSession()->workComCode(), $updateDataList['tenpoCode']);

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }


        $this->set(compact('resultCode',
            'resultMessage', 'count'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerDateChangeTimeSetting で呼ばれる。
     */
    public function loadLayerDateChangeTimeSetting()
    {
        $this->logger->operation('(日付切替)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerDateChangeTimeSetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;

        $dao = new Tmf590Dao($this);
        try {

            //時刻・時リスト
            $hourList = [];
            for ($idx = 0; $idx < 24; $idx++) {
                $hourList[str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            }

            //時刻・分リスト
            $minuteList['00'] = '00';
            $minuteList['15'] = '15';
            $minuteList['30'] = '30';
            $minuteList['45'] = '45';

            $requestData = $this->request->getData()
                + [
                    'hourList'   => $hourList,
                    'minuteList' => $minuteList,
                ];

            $resultList = $dao->selectKintaiMasterByTenpo($requestData['mode'], $requestData['type'], $requestData['value']);

        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }


        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData'));
    }

    /**
     * 店舗別日付切替更新処理。
     */
    public function insertUpdateDateChangeTimeSetting()
    {
        $this->getLogger()->operation('日付切替 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf590Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {
                $updateMode = $updateDataList['updateMode'];

                //削除処理でも更新するため、値の初期化処理
                if ($updateMode === self::TENPO_SETTING_DELETE) {
                    $updateDataList['dateChangeTimeHour_loadLayerDateChangeTimeSetting'] = '00';
                    $updateDataList['dateChangeTimeMinute_loadLayerDateChangeTimeSetting'] = '00';
                    $updateDataList['dateChangeTimeKubun_loadLayerDateChangeTimeSetting'] = '0';
                }

                //M_勤怠基本_業態店舗
                if ($dao->selectExistsKintaiMasterByTenpo($updateDataList)) {
                    $dao->updateKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_DATE_CHANGE_SETTING, $updateMode);
                } else {
                    if ($updateMode === self::TENPO_SETTING_INSERT) {
                        $dao->insertKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_DATE_CHANGE_SETTING);
                    }
                }

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }


        $this->set(compact('resultCode',
            'resultMessage'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerKintaiDataRetouchSetting で呼ばれる。
     */
    public function loadLayerKintaiDataRetouchSetting()
    {
        $this->logger->operation('(勤怠データ修正)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerKintaiDataRetouchSetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;

        $dao = new Tmf590Dao($this);
        try {

            $requestData = $this->request->getData();
            $resultList = $dao->selectKintaiMasterByTenpo($requestData['mode'], $requestData['type'], $requestData['value']);

        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData'));
    }

    /**
     * 店舗別勤怠データ修正更新処理。
     */
    public function insertUpdateKintaiDataRetouchSetting()
    {
        $this->getLogger()->operation('勤怠データ修正 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf590Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {

                $updateMode = $updateDataList['updateMode'];

                //削除処理でも更新するため、値の初期化処理
                if ($updateMode === self::TENPO_SETTING_DELETE) {
                    $updateDataList['webRetouch_loadLayerKintaiDataRetouchSetting'] = '0';
                    $updateDataList['shainDisplay_loadLayerKintaiDataRetouchSetting'] = '0';
                }

                //M_勤怠基本_業態店舗
                if ($dao->selectExistsKintaiMasterByTenpo($updateDataList)) {
                    $dao->updateKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_KINTAI_DATA_RETOUCH, $updateMode);
                } else {
                    if ($updateMode === self::TENPO_SETTING_INSERT) {
                        $dao->insertKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_KINTAI_DATA_RETOUCH);
                    }
                }

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }


        $this->set(compact('resultCode',
            'resultMessage'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerPersonalCostDisplaySetting で呼ばれる。
     */
    public function loadLayerPersonalCostDisplaySetting()
    {
        $this->logger->operation('(人件費表示)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerPersonalCostDisplaySetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $dao = new Tmf590Dao($this);
        try {

            $requestData = $this->request->getData();

            $resultList = $dao->selectKintaiMasterByTenpo($requestData['mode'], $requestData['type'], $requestData['value']);

        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData'));
    }

    /**
     * 店舗別人件費表示更新処理。
     */
    public function insertUpdatePersonalCostDisplaySetting()
    {
        $this->getLogger()->operation('人件費表示 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf590Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {

                $updateMode = $updateDataList['updateMode'];

                //削除処理でも更新するため、値の初期化処理
                if ($updateMode === self::TENPO_SETTING_DELETE) {
                    $updateDataList['salaryOfHour_loadLayerPersonalCostDisplaySetting'] = '1';
                    $updateDataList['salaryOfDay_loadLayerPersonalCostDisplaySetting'] = '1';
                    $updateDataList['salaryOfMonth_loadLayerPersonalCostDisplaySetting'] = '1';
                }

                //M_勤怠基本_業態店舗
                if ($dao->selectExistsKintaiMasterByTenpo($updateDataList)) {
                    $dao->updateKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_PERSONAL_COST_DISPLAY, $updateMode);
                } else {
                    if ($updateMode === self::TENPO_SETTING_INSERT) {
                        $dao->insertKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_PERSONAL_COST_DISPLAY);
                    }
                }

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }


        $this->set(compact('resultCode',
            'resultMessage'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerTrafficCostLimit で呼ばれる。
     */
    public function loadLayerTrafficCostLimit()
    {
        $this->logger->operation('(交通費上限)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerTrafficCostLimit：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;

        $dao = new Tmf590Dao($this);
        try {

            $requestData = $this->request->getData();

            $resultList = $dao->selectKintaiMasterByTenpo($requestData['mode'], $requestData['type'], $requestData['value']);

        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData'));
    }

    /**
     * 店舗別交通費上限更新処理。
     */
    public function insertUpdateTrafficCostLimit()
    {
        $this->getLogger()->operation('交通費上限 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf590Dao($this);

        try {
            //マスタ値取得
            if ($updateDataList['tenpoCode'] !== '0') {
                $type = '3'; //店舗設定
                $value = $updateDataList['tenpoCode'];
            } else {
                $type = '1'; //業態設定
                $value = $updateDataList['gyotaiCode'];
            }
            $kintaiMasterByTenpo = $dao->selectKintaiMasterByTenpo(self::TENPO_SETTING_TRAFFIC_COST_LIMIT, $type, $value);

            $reCalculateDataList = $this->createVariableForReCalculateTargetByTenpo($kintaiMasterByTenpo, $updateDataList, self::TENPO_SETTING_TRAFFIC_COST_LIMIT);
            $reCalculateDataList['updateDatetime'] = $updateDataList['updateDatetime'];
            $reCalculateDataList['tenpoCode'] = $updateDataList['tenpoCode'];

            //再計算対象ワーク登録
            $this->insertReCalculateTargetWorkByTenpo($dao, $reCalculateDataList,
                $updateDataList['updateMode'] === self::TENPO_SETTING_DELETE ? self::TENPO_SETTING_DELETE_TRAFFIC_COST : self::TENPO_SETTING_DELETE_NONE);

            $count = 0;
            $this->transaction(function () use ($dao, $updateDataList, $reCalculateDataList, &$count) {

                $updateMode = $updateDataList['updateMode'];

                //削除処理でも更新するため、値の初期化処理
                if ($updateMode === self::TENPO_SETTING_DELETE) {
                    $updateDataList['trafficCostLimit_loadLayerTrafficCostLimit'] = '0';
                }

                //M_勤怠基本_業態店舗
                if ($dao->selectExistsKintaiMasterByTenpo($updateDataList)) {
                    $dao->updateKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_TRAFFIC_COST_LIMIT, $updateMode);
                } else {
                    if ($updateMode === self::TENPO_SETTING_INSERT) {
                        $dao->insertKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_TRAFFIC_COST_LIMIT);
                    }
                }

                //M_勤怠基本交通費登録
                //配列の格納を企業単位と合わせる
                $updateDataList['trafficCostKigyoLimitSetting'] = $updateDataList['trafficCostLimit_loadLayerTrafficCostLimit'];
                if ($updateDataList['trafficCostKigyoLimitSetting'] === '0') {
                    //交通費上限が0の場合、レコード削除
                    $dao->deleteKintaiBaseTrafficCostMaster($updateDataList['tenpoCode']);
                } else {
                    if ($dao->selectExistsKintaiBaseTrafficCostMaster($updateDataList['tenpoCode'])) {
                        $dao->updateKintaiBaseTrafficCostMaster($updateDataList, $updateDataList['tenpoCode']);
                    } else {
                        $dao->insertKintaiBaseTrafficCostMaster($updateDataList, $updateDataList['tenpoCode']);
                    }
                }

                //再計算対象を実テーブルに登録
                $count = $count + $dao->insertKintaiReCalculatePersonalCostByTenpo($reCalculateDataList['updateDatetime'], $updateDataList['tenpoCode']);
                $count = $count + $dao->insertKintaiReCalculateTrafficCost($updateDataList, $this->getAspitSession()->workComCode(), $updateDataList['tenpoCode']);

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }


        $this->set(compact('resultCode',
            'resultMessage', 'count'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerRestDakokuSupportSetting で呼ばれる。
     */
    public function loadLayerRestDakokuSupportSetting()
    {
        $this->logger->operation('(休憩打刻支援)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerRestDakokuSupportSetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;

        $dao = new Tmf590Dao($this);
        try {

            //打刻支援リスト
            $dakokuSupportList['0'] = '';
            $dakokuSupportList['10'] = '10';
            $dakokuSupportList['15'] = '15';
            $dakokuSupportList['20'] = '20';
            $dakokuSupportList['30'] = '30';
            $dakokuSupportList['40'] = '40';
            $dakokuSupportList['45'] = '45';
            $dakokuSupportList['50'] = '50';
            $dakokuSupportList['60'] = '60';
            $dakokuSupportList['70'] = '70';
            $dakokuSupportList['80'] = '80';
            $dakokuSupportList['90'] = '90';

            $requestData = $this->request->getData()
                + [
                    'dakokuSupportList' => $dakokuSupportList,
                ];

            $resultList = $dao->selectKintaiMasterByTenpo($requestData['mode'], $requestData['type'], $requestData['value']);

        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData'));
    }

    /**
     * 店舗別休憩打刻支援更新処理。
     */
    public function insertUpdateRestDakokuSupportSetting()
    {
        $this->getLogger()->operation('休憩打刻支援 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf590Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {

                $updateMode = $updateDataList['updateMode'];

                //削除処理でも更新するため、値の初期化処理
                if ($updateMode === self::TENPO_SETTING_DELETE) {
                    $updateDataList['restDakokuSupportExists_loadLayerRestDakokuSupportSetting'] = '0';
                    $updateDataList['restButtonDisplayKubun_loadLayerRestDakokuSupportSetting'] = '1';
                    $updateDataList['restDakokuSupportSetting1_loadLayerRestDakokuSupportSetting'] = '0';
                    $updateDataList['restDakokuSupportSetting2_loadLayerRestDakokuSupportSetting'] = '0';
                }

                //M_勤怠基本_業態店舗
                if ($dao->selectExistsKintaiMasterByTenpo($updateDataList)) {
                    $dao->updateKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_REST_DAKOKU_SUPPORT, $updateMode);
                } else {
                    if ($updateMode === self::TENPO_SETTING_INSERT) {
                        $dao->insertKintaiMasterByTenpo($updateDataList, self::TENPO_SETTING_REST_DAKOKU_SUPPORT);
                    }
                }

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }


        $this->set(compact('resultCode',
            'resultMessage'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerShiftTimeSetting で呼ばれる。
     */
    public function loadLayerShiftTimeSetting()
    {
        $this->logger->operation('(シフト時間)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerShiftTimeSetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $dao = new Tmf590Dao($this);
        try {

            //時刻・時リスト
            $hourList = [];
            for ($idx = 0; $idx < 24; $idx++) {
                $hourList[str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            }

            $requestData = $this->request->getData()
                + [
                    'hourList' => $hourList,
                ];

            switch ($requestData['type']) {
                case self::RECORD_TYPE_GYOTAI:
                    //業態設定が増えた場合、[TMP_店舗別勤怠基本]は使用できないので、取得SQLから変更する必要あり.
                    break;
                case self::RECORD_TYPE_TENPO:
                    $tenpoCode = $requestData['value'];
                    $kintaiMasterDao = new KintaiMasterDao($this);
                    //TMP_店舗別勤怠基本作成処理
                    $kintaiMasterDao->selectTmpKintaiMaster($this->getAspitSession()->workComCode(), ['0' => $tenpoCode])[$tenpoCode];

                    break;
            }

            $resultList = $dao->selectKintaiMasterByTenpo($requestData['mode'], $requestData['type'], $requestData['value']);

        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData'));
    }

    /**
     * 店舗別シフト時間設定更新処理。
     */
    public function insertUpdateShiftTimeSetting()
    {
        $this->getLogger()->operation('シフト時間 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf590Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {

                $updateMode = $updateDataList['updateMode'];

                //削除処理でも更新するため、値の初期化処理
                if ($updateMode === self::TENPO_SETTING_DELETE) {
                    $updateDataList['shiftStartTimeHour_loadLayerShiftTimeSetting'] = '00';
                    $updateDataList['shiftStartTimeMinute_loadLayerShiftTimeSetting'] = '00';
                    $updateDataList['shiftEndTimeHour_loadLayerShiftTimeSetting'] = '00';
                    $updateDataList['shiftEndTimeMinute_loadLayerShiftTimeSetting'] = '00';
                }

                //M_ｼﾌﾄ基本_業態店舗
                if ($dao->selectExistsShiftBaseMasterByTenpo($updateDataList)) {
                    $dao->updateShiftBaseMasterByTenpo($updateDataList, self::TENPO_SETTING_SHIFT_TIME, $updateMode);
                } else {
                    if ($updateMode === self::TENPO_SETTING_INSERT) {
                        $dao->insertShiftBaseMasterByTenpo($updateDataList, self::TENPO_SETTING_SHIFT_TIME);
                    }
                }

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }


        $this->set(compact('resultCode',
            'resultMessage'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf590/loadLayerShiftApplySetting で呼ばれる。
     */
    public function loadLayerShiftApplySetting()
    {
        $this->logger->operation('(シフト申請)レイヤHTML読み込み処理');
        $this->logger->debug('Tmf590Controller->loadLayerShiftApplySetting：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $dao = new Tmf590Dao($this);
        try {

            //シフト申請開始リスト
            $shiftApplyStartList['0'] = '設定なし';
            $shiftApplyStartList['1'] = '翌週';
            $shiftApplyStartList['2'] = '翌々週';
            $shiftApplyStartList['3'] = '翌月';

            //シフト申請期間リスト
            $shiftApplyTermList['0'] = '設定なし';
            $shiftApplyTermList['1'] = '１週間';
            $shiftApplyTermList['2'] = '２週間';
            $shiftApplyTermList['3'] = '１ヶ月間';

            //シフト申請期限リスト
            $shiftApplyLimitList['0'] = '設定なし';
            for ($idx = 1; $idx < 32; $idx++) {
                $shiftApplyLimitList[(string)$idx] = (string)$idx;
            }

            $requestData = $this->request->getData()
                + [
                    'shiftApplyStartList' => $shiftApplyStartList,
                    'shiftApplyTermList'  => $shiftApplyTermList,
                    'shiftApplyLimitList' => $shiftApplyLimitList,
                ];
            $resultList = $dao->selectKintaiMasterByTenpo($requestData['mode'], $requestData['type'], $requestData['value']);

        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'requestData'));
    }

    /**
     * 店舗別シフト承認設定更新処理。
     */
    public function insertUpdateShiftApplySetting()
    {
        $this->getLogger()->operation('シフト申請 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf590Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {

                $updateMode = $updateDataList['updateMode'];

                //削除処理でも更新するため、値の初期化処理
                if ($updateMode === self::TENPO_SETTING_DELETE) {
                    $updateDataList['shiftApplyFrom_loadLayerShiftApplySetting'] = '0';
                    $updateDataList['shiftApplyToNone_loadLayerShiftApplySetting'] = '0';
                    $updateDataList['shiftApplyToWeek_loadLayerShiftApplySetting'] = '0';
                    $updateDataList['shiftApplyToMonth_loadLayerShiftApplySetting'] = '0';
                    $updateDataList['weekStartDay_loadLayerShiftApplySetting'] = '0';
                    $updateDataList['applyLimit_loadLayerShiftApplySetting'] = '0';
                    $updateDataList['shiftApplyLimitKubun_loadLayerShiftApplySetting'] = '0';
                }

                //M_勤怠基本_業態店舗
                if ($dao->selectExistsShiftBaseMasterByTenpo($updateDataList)) {
                    $dao->updateShiftBaseMasterByTenpo($updateDataList, self::TENPO_SETTING_SHIFT_APPLY_SETTING, $updateMode);
                } else {
                    if ($updateMode === self::TENPO_SETTING_INSERT) {
                        $dao->insertShiftBaseMasterByTenpo($updateDataList, self::TENPO_SETTING_SHIFT_APPLY_SETTING);
                    }
                }

                //[TMP_店舗別勤怠基本]削除
                $dao->deleteTmpKintaiMasterByTenpo();

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }


        $this->set(compact('resultCode',
            'resultMessage'));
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
