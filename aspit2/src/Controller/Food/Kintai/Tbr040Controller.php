<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxKanriKubunDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbr040Dao;
use Cake\Event\Event;
use Cake\Http\Response;
use Exception;


/**
 * 「勤怠集計表(従業員)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbr040/ と対応。
 *
 * @category Controller
 * @version  Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version  Rev 20.1.30  No.19_017 警告機能追加(s-939、s-1006)  警告者一覧への遷移と戻り処理追加 by 力久
 * @version  Rev 20.8.27  No.152 PHPバージョンアップ（s-1065） バッチ起動エラー時のリトライ処理修正 by 鈴木
 * @version  Rev 22.7.5   V2A9-285 勤怠集計表（従業員）における所属店舗表示の仕様変更 by 大隈
 * @version  Rev 22.8.1   V2A9-412 勤怠一覧表の帳票設定・勤怠集計表検索画面での表示設定修正 by 大隈 & 吉村
 * @version  Rev 23.2.28  V2A9-419 iOS16・Android12対応（s-1161） by メーダーヴィ
 * @version  Rev 23.8.21  【保守対応】V2A9-877 勤怠集計表検索後のダウンロードについて（help-10016） by 松尾
 * @version  Rev 24.12.4  V2A9-454 勤怠申請時の通知・表示機能追加（s-1205） by 堺
 */
class Tbr040Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '24.12.4';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //検索条件：日付指定
    /** @var string 日付指定：月度指定 */
    const DATE_METHOD_GETSUDO = '0';
    /** @var string 日付指定：日付範囲指定 */
    const DATE_METHOD_DATE = '1';

    //検索条件：管理区分条件
    /** @var string 管理区分条件：OR */
    const KANRI_KUBUN_CONDITIONS_OR = '0';
    /** @var string 管理区分条件：AND */
    const KANRI_KUBUN_CONDITIONS_AND = '1';

    //検索条件：従業員区分
    /** @var string 従業員区分：社員 */
    const SHAIN_KUBUN_SHAIN = '0';
    /** @var string 従業員区分：PA */
    const SHAIN_KUBUN_PA = '1';
    /** @var string 従業員区分：全員 */
    const SHAIN_KUBUN_ALL = '2';

    //検索条件：人件費警告
    /** @var string 人件費警告：警告設定がある従業員のみ表示 */
    const PERSONAL_COST_WARNING_WARNING_ONLY = '0';
    /** @var string 人件費警告：全員 */
    const PERSONAL_COST_WARNING_ALL = '1';

    //検索条件：表示対象データ
    /** @var string 表示対象データ：現在の所属の店舗で集約して表示 */
    const DISPLAY_TARGET_DATA_TENPO_BELONGING = '0';
    /** @var string 表示対象データ：入力実績の店舗で表示 */
    const DISPLAY_TARGET_DATA_TENPO_INPUT = '1';

    //検索条件：応援
    /** @var string 応援：応援表示無し */
    const OUEN_HIDE = '0';
    /** @var string 応援：応援表示有り(出勤日数表示1) */
    const OUEN_SHOW_1 = '1';
    /** @var string 応援：応援表示有り(出勤日数表示2) */
    const OUEN_SHOW_2 = '2';

    //検索条件：交通費表示
    /** @var string 交通費表示：人件費に含む */
    const TRAFFIC_COST_PERSONAL_COST_INCLUDE = '0';
    /** @var string 交通費表示：人件費に含まない */
    const TRAFFIC_COST_PERSONAL_COST_NOT_INCLUDE = '1';

    //検索条件：カウント金額
    /** @var string カウント金額：人件費に含む */
    const COUNT_KINGAKU_PERSONAL_COST_INCLUDE = '0';
    /** @var string カウント金額：人件費に含まない */
    const COUNT_KINGAKU_PERSONAL_COST_NOT_INCLUDE = '1';

    //応援区分
    /** @var string 応援区分：応援表示無し */
    const OUEN_KUBUN_OUEN_HIDE = '0';
    /** @var string 応援区分：応援出ﾃﾞｰﾀ */
    const OUEN_KUBUN_OUEN_EXIT = '1';
    /** @var string 応援区分：応援入ﾃﾞｰﾀ */
    const OUEN_KUBUN_OUEN_ENTER = '2';

    //適用区分
    /** @var string 適用区分：基本 */
    const APPLY_KUBUN_BASE = '0';
    /** @var string 適用区分：応援 */
    const APPLY_KUBUN_OUEN = '99';

    //[L_出力履歴ログ_検索条件F].[表示順]
    /** @var string 表示順：企業名 */
    const DISPLAY_ORDER_KIGYO = '2';
    /** @var string 表示順：店舗名 */
    const DISPLAY_ORDER_TENPO = '3';
    /** @var string 表示順：部署名 */
    const DISPLAY_ORDER_BUSHO = '4';
    /** @var string 表示順：管理区分名 */
    const DISPLAY_ORDER_KANRI_KUBUN = '6';

    /** フラグ */
    /** False(しない) */
    const FLG_OFF = '0';
    /** True(する) */
    const FLG_ON = '1';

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
     * URL:/ASPIT_BASE/food/kintai/tbr040/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠集計表(従業員)」画面初期表示');
        $this->logger->debug('Tbr040Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2004, 0);

        //・必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        if ($this->getFCMode() === FcMode::FC_SEE || $this->getFCMode() === FcMode::FC_SER) {
            //企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
        }
        //店舗リストの存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
            return;
        }
        //部署リストの存在チェック
        $selectboxBushoDao = new SelectboxBushoDao($this);
        if (!$selectboxBushoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '部署'));
            return;
        }
        //[M_勤怠基本]の存在チェック
        $dao = new Tbr040Dao($this);
        $existKintaiMaster = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$existKintaiMaster) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }

        //・変数初期化処理
        $now = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'minYear'                 => date_create_immutable($now)->modify('-2 year')->format('Y'),
            'maxYear'                 => date_create_immutable($now)->modify('+1 year')->format('Y'),
            'fcMode'                  => $this->getFCMode(),
            'dateMethod'              => '0',
            'kigyo'                   => '0',
            'tenpo'                   => '0',
            'busho'                   => '0',
            'kanriKubunConditions'    => '0',
            'kanriKubun'              => '0',
            'kanriKubun1'             => '0',
            'kanriKubun2'             => '0',
            'kanriKubun3'             => '0',
            'shainKubun'              => '2',
            'personalCostWarning'     => '1',
            'personalCostKingakuFrom' => '',
            'personalCostKingakuTo'   => '',
            'displayTargetData'       => '1',
            'ouen'                    => '0',
            'trafficCost'             => '0',
            'countKingaku'            => '0',
            'sortList'                => '0',
            'pdfFormatList'           => '0',
            'itemList1'               => '0',
            'itemList2'               => '0',
            'itemList3'               => '0',
            'dayList'                 => '31',
            'hidShoriId'              => '',
            'createDateTime'          => '',
            'hidTenpo'                => '0',
            'hidBusho'                => '0',
            'hidKanriKubun'           => '0',
            'backUrl'                 => '',
            'criteriaJson'            => '',
        ];
        //締日、月度ﾌﾗｸﾞを取得する
        $KintaiMasterDao = new KintaiMasterDao($this);
        $tenpoList[] = '0';
        $tenpoDataList = $selectboxTenpoDao->selectList($criteria);
        foreach ($tenpoDataList as $tenpoData) {
            $tenpoList[] = substr($tenpoData['pkey'], -4);
        }
        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), $tenpoList);
        $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, '0');
        $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
        $getsudoFlag = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');

        $searchFormData['initializeTargetGetsudo'] = $this->getGetsudo($now, $shimeDay, $getsudoFlag);
        $searchFormData['initializeTargetDateFrom'] = $this->getGetsudoDate($searchFormData['initializeTargetGetsudo'], $shimeDay, $getsudoFlag)['from'];

        $searchFormData['targetPeriodAttributes'] = [];
        if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) {
            //管理者ログオンの場合、年はtext入力
            $searchFormData['targetPeriodAttributes']['unlimitedYear'] = true;
        }
        //日のリスト作成
        for ($i = 1; $i <= 31; $i++) {
            $searchFormData['dayListDefault'][$i] = $i;
        }
        //ソート(改頁)順のリスト作成
        $searchFormData['sortListDefault'][Tbr040Dao::SORT_TENPO_SHAIN_KUBUN] = '0:店舗(改頁), 従業員区分';
        $searchFormData['sortListDefault'][Tbr040Dao::SORT_TENPO_SHAIN_CODE] = '1:店舗(改頁), 従業員コード';
        $searchFormData['sortListDefault'][Tbr040Dao::SORT_TENPO_BUSHO_SHAIN_KUBUN] = '2:店舗, 部署(改頁), 従業員区分';
        $searchFormData['sortListDefault'][Tbr040Dao::SORT_TENPO_BUSHO_SHAIN_CODE] = '3:店舗, 部署(改頁), 従業員コード';
        $searchFormData['sortListDefault'][Tbr040Dao::SORT_TENPO_BUSHO_KANRI_SHAIN_KUBUN] = '4:店舗, 部署, 管理区分(改頁), 従業員区分';
        $searchFormData['sortListDefault'][Tbr040Dao::SORT_TENPO_BUSHO_KANRI_SHAIN_CODE] = '5:店舗, 部署, 管理区分(改頁), 従業員コード';
        //帳票出力フォーマットのリスト作成
        //[M_勤怠集計表ﾊﾟﾀｰﾝ]取得処理
        $kintaiTotalPatternList = $dao->selectKintaiTotalPatternList();
        $searchFormData['pdfFormatListDefault'] = [0 => '固定出力項目'] + $kintaiTotalPatternList + [999 => '項目選択'];
        //項目のリスト作成
        //[M_勤怠集計表設定項目]取得処理
        $kintaiTotalItemList = $dao->selectKintaiTotalItemList();
        $searchFormData['itemList'] = [0 => '選択無し'] + $kintaiTotalItemList;
        //M_勤怠集計表ﾊﾟﾀｰﾝ詳細取得
        $kintaiTotalPatternDetailDataList = $dao->selectKintaiTotalPatternDetailDataList();
        $searchFormData['patternDetailList'] = [];
        foreach ($kintaiTotalPatternDetailDataList as $kintaiTotalPatternDetailData) {
            if ($kintaiTotalPatternDetailData['項目CD'] === null) {
                $kintaiTotalPatternDetailData['項目CD'] = '';
            }
            $searchFormData['patternDetailList'][$kintaiTotalPatternDetailData['ﾊﾟﾀｰﾝCD']][] = $kintaiTotalPatternDetailData['項目CD'];
        }

        //画面遷移関連
        $initializeSearchFlag = false; //初期表示時に検索するかどうか
        $requestData = $this->request->getData() + [
                'isReturnToThis' => 0, //戻る遷移かどうか
                'moveFrom'       => '', //遷移元プログラムID
                'criteriaJson'   => '', //戻る遷移用の情報
                'backUrl'        => '', //戻る遷移用のURL
            ];
        if ($requestData['isReturnToThis']) {
            //戻るボタン(勤怠一覧表)により遷移
            $pageMoveTBR040Criteria = json_decode($requestData['criteriaJson'], true);
            $searchFormData = $pageMoveTBR040Criteria + $searchFormData;
            $initializeSearchFlag = true;
        } else if ($requestData['backUrl']) {
            // 他画面からの遷移－＞初期表示時に検索する
            $searchFormData['criteriaJson'] = $requestData['criteriaJson'];
            $searchFormData['backUrl'] = $requestData['backUrl'];
            $initializeSearchFlag = true;
        }

        //------画面遷移用検索条件取得処理------
        //他画面からの条件($requestData)優先
        $jsInitValues = [
            'dateMethod'              => '0',
            'targetGetsudo'           => $searchFormData['initializeTargetGetsudo'],
            'targetDateFrom'          => $searchFormData['initializeTargetDateFrom'],
            'dayList'                 => '31',
            'kigyo'                   => '0',
            'tenpo'                   => '0',
            'busho'                   => '0',
            'kanriKubunConditions'    => '0',
            'kanriKubun'              => '0',
            'kanriKubun1'             => '0',
            'kanriKubun2'             => '0',
            'kanriKubun3'             => '0',
            'shainKubun'              => '2',
            'personalCostWarning'     => '1',
            'personalCostKingakuFrom' => '',
            'personalCostKingakuTo'   => '',
            'displayTargetData'       => '1',
            'ouen'                    => '0',
            'trafficCost'             => '0',
            'countKingaku'            => '0',
            'sortList'                => '0',
            'pdfFormatList'           => '0',
            'itemList1'               => '0',
            'itemList2'               => '0',
            'itemList3'               => '0',
        ];

        if ($requestData['isReturnToThis']) {
            //戻るボタン(勤怠一覧表)により遷移
            $jsInitValues['dateMethod'] = $searchFormData['dateMethod'];
            $jsInitValues['targetGetsudo'] = $searchFormData['targetGetsudo'];
            $jsInitValues['targetDateFrom'] = $searchFormData['targetDateFrom'];
            $jsInitValues['dayList'] = $searchFormData['dayList'];
            if (array_key_exists('kigyo', $requestData)) {
                $jsInitValues['kigyo'] = $requestData['kigyo'];
            }
            if (is_array($searchFormData['tenpo'])) {
                $searchFormData['hidTenpo'] = implode(',', $searchFormData['tenpo']);
                $jsInitValues['tenpo'] = implode(',', $searchFormData['tenpo']);
            }
            if (is_array($searchFormData['busho'])) {
                $searchFormData['hidBusho'] = implode(',', $searchFormData['busho']);
                $jsInitValues['busho'] = implode(',', $searchFormData['busho']);
            }
            $jsInitValues['kanriKubunConditions'] = $searchFormData['kanriKubunConditions'];
            if (is_array($searchFormData['kanriKubun'])) {
                $searchFormData['hidKanriKubun'] = implode(',', $searchFormData['kanriKubun']);
                $jsInitValues['kanriKubun'] = implode(',', $searchFormData['kanriKubun']);
            }
            $jsInitValues['kanriKubun1'] = $searchFormData['kanriKubun1'];
            $jsInitValues['kanriKubun2'] = $searchFormData['kanriKubun2'];
            $jsInitValues['kanriKubun3'] = $searchFormData['kanriKubun3'];
            $jsInitValues['shainKubun'] = $searchFormData['shainKubun'];
            $jsInitValues['personalCostWarning'] = $searchFormData['personalCostWarning'];
            $jsInitValues['personalCostKingakuFrom'] = $searchFormData['personalCostKingakuFrom'];
            $jsInitValues['personalCostKingakuTo'] = $searchFormData['personalCostKingakuTo'];
            $jsInitValues['displayTargetData'] = $searchFormData['displayTargetData'];
            $jsInitValues['ouen'] = $searchFormData['ouen'];
            $jsInitValues['trafficCost'] = $searchFormData['trafficCost'];
            $jsInitValues['countKingaku'] = $searchFormData['countKingaku'];
            $jsInitValues['sortList'] = $searchFormData['sortList'];
            $jsInitValues['pdfFormatList'] = $searchFormData['pdfFormatList'];
            $jsInitValues['itemList1'] = $searchFormData['itemList1'];
            $jsInitValues['itemList2'] = $searchFormData['itemList2'];
            $jsInitValues['itemList3'] = $searchFormData['itemList3'];

        } else if ($requestData['backUrl']) {
            // 他画面からの遷移－＞初期表示時に検索する
            //検索条件
            if (array_key_exists('dateMethod', $requestData)) {
                $jsInitValues['dateMethod'] = $requestData['dateMethod'];
            }
            //対象期間(月度)
            if (array_key_exists('targetGetsudo', $requestData)) {
                if ($requestData['targetGetsudo'] !== '') {
                    $jsInitValues['targetGetsudo'] = $requestData['targetGetsudo'];
                }
            }
            //対象期間(日付From)
            if (array_key_exists('targetDateFrom', $requestData)) {
                if ($requestData['targetDateFrom'] !== '') {
                    $jsInitValues['targetDateFrom'] = $requestData['targetDateFrom'];
                }
            }
            //対象期間(日付範囲)
            if (array_key_exists('dayList', $requestData)) {
                if ($requestData['dayList'] !== '') {
                    $jsInitValues['dayList'] = $requestData['dayList'];
                }
            }
            //企業リスト
            if (array_key_exists('kigyo', $requestData)) {
                $jsInitValues['kigyo'] = $requestData['kigyo'];
            }
            //店舗リスト
            if (array_key_exists('tenpo', $requestData)) {
                $jsInitValues['tenpo'] = $requestData['tenpo'];
            }
            //従業員区分
            if (array_key_exists('shainKubun', $requestData)) {
                $jsInitValues['shainKubun'] = $requestData['shainKubun'];
            }
        }

        //勤怠一覧表への遷移の為のURL
        $searchFormData['pageMoveToTBR020Url'] = '/food/kintai/tbr020';
        if ($searchFormData['fcMode'] !== FcMode::NORMAL) {
            $searchFormData['pageMoveToTBR020Url'] .= '?fcmode=' . $searchFormData['fcMode'];
        }
        if ($this->isPopupRequest()) {
            if ($searchFormData['fcMode'] === FcMode::NORMAL) {
                $searchFormData['pageMoveToTBR020Url'] .= '?popup=1';
            } else {
                $searchFormData['pageMoveToTBR020Url'] .= '&popup=1';
            }
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbr040', 'loadMeisai');
        $this->addJsUrlParameter('URL_LOAD_LAYER_OUTPUT_LOG', 'tbr040', 'loadLayerOutputLog');
        $this->addJsUrlParameter('URL_LOAD_LAYER_PDF_PATTERN', 'tbr040', 'loadLayerPdfPattern');
        $this->addJsUrlParameter('URL_INSERT_MEISAI', 'tbr040', 'insertMeisai');
        $this->addJsUrlParameter('URL_INSERT_OUTPUT_LOG', 'tbr040', 'insertOutputLog');
        $this->addJsUrlParameter('URL_INSERT_OUTPUT_DATA', 'tbr040', 'insertOutputData');
        $this->addJsUrlParameter('URL_INSERT_KINTAI_RESULT_LIST', 'tbr040', 'insertKintaiResultList');
        $this->addJsUrlParameter('URL_UPDATE_PDF_PATTERN', 'tbr040', 'updatePdfPattern');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_OUTPUT_LOG', 'tbr040', 'updateCheckOutputLog');
        $this->addJsUrlParameter('URL_WAIT_KINTAI_COMMON_BATCH', 'tbr040', 'waitKintaiCommonBatch');
        $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
        $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

        $this->addJsBoolParameter('INITIALIZE_SEARCH_FLAG', $initializeSearchFlag);
        $this->addJsBoolParameter('IS_RETURN_TO_THIS', ($requestData['isReturnToThis'] === '1'));
        $this->addJsStringParameter('INIT_VALUE_DATE_METHOD', $jsInitValues['dateMethod']);
        $this->addJsStringParameter('INIT_VALUE_TARGET_GETSUDO', $jsInitValues['targetGetsudo']);
        $this->addJsStringParameter('INIT_VALUE_TARGET_DATE_FROM', $jsInitValues['targetDateFrom']);
        $this->addJsStringParameter('INIT_VALUE_TARGET_DAY_LIST', $jsInitValues['dayList']);
        $this->addJsStringParameter('INIT_VALUE_KIGYO_CODE', $jsInitValues['kigyo']);
        $this->addJsStringParameter('INIT_VALUE_TENPO_PKEY', $jsInitValues['tenpo']);
        $this->addJsStringParameter('INIT_VALUE_BUSHO_PKEY', $jsInitValues['busho']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_CONDITIONS', $jsInitValues['kanriKubunConditions']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_KUBUN', $jsInitValues['kanriKubun']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_KUBUN1', $jsInitValues['kanriKubun1']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_KUBUN2', $jsInitValues['kanriKubun2']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_KUBUN3', $jsInitValues['kanriKubun3']);
        $this->addJsStringParameter('INIT_VALUE_SHAIN_KUBUN', $jsInitValues['shainKubun']);
        $this->addJsStringParameter('INIT_VALUE_PERSONAL_COST_WARNING', $jsInitValues['personalCostWarning']);
        $this->addJsStringParameter('INIT_VALUE_PERSONAL_COST_KINGAKU_FROM', $jsInitValues['personalCostKingakuFrom']);
        $this->addJsStringParameter('INIT_VALUE_PERSONAL_COST_KINGAKU_TO', $jsInitValues['personalCostKingakuTo']);
        $this->addJsStringParameter('INIT_VALUE_DISPLAY_TARGET_DATA', $jsInitValues['displayTargetData']);
        $this->addJsStringParameter('INIT_VALUE_OUEN', $jsInitValues['ouen']);
        $this->addJsStringParameter('INIT_VALUE_TRAFFIC_COST', $jsInitValues['trafficCost']);
        $this->addJsStringParameter('INIT_VALUE_COUNT_KINGAKU', $jsInitValues['countKingaku']);
        $this->addJsStringParameter('INIT_VALUE_SORT_LIST', $jsInitValues['sortList']);

        $this->addJsStringParameter('INIT_VALUE_PDF_FORMAT_LIST', $jsInitValues['pdfFormatList']);
        $this->addJsStringParameter('INIT_VALUE_ITEM_LIST1', $jsInitValues['itemList1']);
        $this->addJsStringParameter('INIT_VALUE_ITEM_LIST2', $jsInitValues['itemList2']);
        $this->addJsStringParameter('INIT_VALUE_ITEM_LIST3', $jsInitValues['itemList3']);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/loadMeisai で呼ばれる。
     * @throws \App\Common\Exception\AspitDatabaseException
     * @throws AspitException
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tbr040Controller->loadMeisai：明細表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tbr040Dao($this);
        //企業CDを取得する
        if (!array_key_exists('kigyo', $meisaiFormData)) {
            $meisaiFormData['kigyo'] = $this->getWorkComCode();
        }
        //明細部の上の部分のデータを取得する
        $searchData = $dao->selectSearchData($meisaiFormData['hidShoriId']);
        //改ページリストを生成する
        $newPageKeyList = $dao->selectNewPageKeyList($meisaiFormData['sortList'], $meisaiFormData['createDateTime']);
        if (!$newPageKeyList) {
            $resultCode = CODE_DB_ERROR;
        } else {
            $resultCode = CODE_SUCCESSFUL;
            if ($meisaiFormData['newPageKey'] === '') {
                //初期表示の場合、先頭の改ページキーを取得する
                $newPageKeyList_keys = array_keys($newPageKeyList);
                $newPageKey = reset($newPageKeyList_keys);
                //アクセスログの出力
                $this->logger->access('勤怠集計表（従業員）');
            } else {
                //ページ遷移時
                $newPageKey = $meisaiFormData['newPageKey'];
            }
            $meisaiFormData['showPagePrev'] = false;
            $meisaiFormData['showPageNext'] = false;
            $result = array_flip(array_keys($newPageKeyList));
            if ((string)(array_search(0, $result)) !== (string)($newPageKey)) {
                //前のデータボタンを表示する
                $meisaiFormData['showPagePrev'] = true;
            }
            if ((string)(array_search(count($newPageKeyList) - 1, $result)) !== (string)($newPageKey)) {
                //次のデータボタンを表示する
                $meisaiFormData['showPageNext'] = true;
            }
            //明細出力データを取得する
            $this->logger->debug('Tbr040Controller->loadMeisai：明細出力データを取得する');
            //表示用
            $kintaiTotalDataList = $dao->selectKintaiTotalDataList($meisaiFormData, (string)$newPageKey);
            //計算用
            $tempKintaiTotalDataList = $kintaiTotalDataList;
            //時間表示方法により、表示用データにフォーマットをかける
            foreach ($kintaiTotalDataList as &$kintaiTotalData) {
                if ($kintaiTotalDataList[0]['時間表示方法'] === KintaiMaster::TIME_DISPLAY_METHOD_TEN) {
                    //時間表示方法：10進表示
                    $kintaiTotalData['実労働時間'] = number_format((float)$kintaiTotalData['実労働時間'], 2, '.', '');
                    $kintaiTotalData['実労働時間応援'] = number_format((float)$kintaiTotalData['実労働時間応援'], 2, '.', '');
                    for ($i = 1; $i <= (int)$kintaiTotalData['単価時間帯使用数']; $i++) {
                        if ($kintaiTotalData['単価' . $i . '時間'] !== NULL) {
                            $kintaiTotalData['単価' . $i . '時間'] = number_format((float)$kintaiTotalData['単価' . $i . '時間'], 2, '.', '');
                        }
                        if ($kintaiTotalData['単価' . $i . '時間応援'] !== NULL) {
                            $kintaiTotalData['単価' . $i . '時間応援'] = number_format((float)$kintaiTotalData['単価' . $i . '時間応援'], 2, '.', '');
                        }
                    }
                    if ($kintaiTotalData['早出時間'] !== NULL) {
                        $kintaiTotalData['早出時間'] = number_format((float)$kintaiTotalData['早出時間'], 2, '.', '');
                    }
                    if ($kintaiTotalData['残業時間'] !== NULL) {
                        $kintaiTotalData['残業時間'] = number_format((float)$kintaiTotalData['残業時間'], 2, '.', '');
                    }
                    if ($kintaiTotalData['深夜時間'] !== NULL) {
                        $kintaiTotalData['深夜時間'] = number_format((float)$kintaiTotalData['深夜時間'], 2, '.', '');
                    }
                    if ($kintaiTotalData['深夜残業時間'] !== NULL) {
                        $kintaiTotalData['深夜残業時間'] = number_format((float)$kintaiTotalData['深夜残業時間'], 2, '.', '');
                    }
                    if ($kintaiTotalData['遅刻早退時間'] !== NULL) {
                        $kintaiTotalData['遅刻早退時間'] = number_format((float)$kintaiTotalData['遅刻早退時間'], 2, '.', '');
                    }
                } else {
                    //時間表示方法：60進表示
                    if ($kintaiTotalData['実労働時間'] !== NULL) {
                        $kintaiTotalData['実労働時間'] = DateTimeUtility::convertHourValueToHHMM($kintaiTotalData['実労働時間']);
                    }
                    if ($kintaiTotalData['実労働時間応援'] !== NULL) {
                        $kintaiTotalData['実労働時間応援'] = DateTimeUtility::convertHourValueToHHMM($kintaiTotalData['実労働時間応援']);
                    }
                    for ($i = 1; $i <= (int)$kintaiTotalData['単価時間帯使用数']; $i++) {
                        if ($kintaiTotalData['単価' . $i . '時間'] !== NULL) {
                            $kintaiTotalData['単価' . $i . '時間'] = DateTimeUtility::convertHourValueToHHMM($kintaiTotalData['単価' . $i . '時間']);
                        }
                        if ($kintaiTotalData['単価' . $i . '時間応援'] !== NULL) {
                            $kintaiTotalData['単価' . $i . '時間応援'] = DateTimeUtility::convertHourValueToHHMM($kintaiTotalData['単価' . $i . '時間応援']);
                        }
                    }
                    if ($kintaiTotalData['早出時間'] !== NULL) {
                        $kintaiTotalData['早出時間'] = DateTimeUtility::convertHourValueToHHMM($kintaiTotalData['早出時間']);
                    }
                    if ($kintaiTotalData['残業時間'] !== NULL) {
                        $kintaiTotalData['残業時間'] = DateTimeUtility::convertHourValueToHHMM($kintaiTotalData['残業時間']);
                    }
                    if ($kintaiTotalData['深夜時間'] !== NULL) {
                        $kintaiTotalData['深夜時間'] = DateTimeUtility::convertHourValueToHHMM($kintaiTotalData['深夜時間']);
                    }
                    if ($kintaiTotalData['深夜残業時間'] !== NULL) {
                        $kintaiTotalData['深夜残業時間'] = DateTimeUtility::convertHourValueToHHMM($kintaiTotalData['深夜残業時間']);
                    }
                    if ($kintaiTotalData['遅刻早退時間'] !== NULL) {
                        $kintaiTotalData['遅刻早退時間'] = DateTimeUtility::convertHourValueToHHMM($kintaiTotalData['遅刻早退時間']);
                    }
                }
                if ($kintaiTotalData['有休日数'] !== NULL) {
                    $kintaiTotalData['有休日数'] = number_format((float)$kintaiTotalData['有休日数'], 1);
                }
                for ($i = 1; $i <= (int)$kintaiTotalData['単価時間帯使用数']; $i++) {
                    if ($kintaiTotalData['単価' . $i] === NULL) {
                        //時給者以外は単価は空白
                        $kintaiTotalData['単価' . $i] = '';
                    } else {
                        $kintaiTotalData['単価' . $i] = number_format((float)$kintaiTotalData['単価' . $i], 0);
                    }
                    if ($kintaiTotalData['単価' . $i . '時間'] === NULL) {
                        $kintaiTotalData['単価' . $i . '時間'] = '';
                    }
                }
                for ($i = 1; $i <= (int)$kintaiTotalData['カウント使用数']; $i++) {
                    $kintaiTotalData['ｶｳﾝﾄ' . $i . '金額'] = number_format((float)$kintaiTotalData['ｶｳﾝﾄ' . $i . '金額'], 0);
                    $kintaiTotalData['ｶｳﾝﾄ' . $i . '金額_集計用'] = number_format((float)$kintaiTotalData['ｶｳﾝﾄ' . $i . '金額_集計用'], 0);
                }
                $kintaiTotalData['ｶｳﾝﾄ金額合計'] = number_format((float)$kintaiTotalData['ｶｳﾝﾄ金額合計'], 0);
                $kintaiTotalData['ｶｳﾝﾄ金額合計_集計用'] = number_format((float)$kintaiTotalData['ｶｳﾝﾄ金額合計_集計用'], 0);
                $kintaiTotalData['交通費'] = number_format((float)$kintaiTotalData['交通費'], 0);
                $kintaiTotalData['交通費_集計用'] = number_format((float)$kintaiTotalData['交通費_集計用'], 0);
                if ($kintaiTotalData['人件費'] === NULL) {
                    $kintaiTotalData['人件費'] = '';
                } else {
                    $kintaiTotalData['人件費'] = number_format((float)$kintaiTotalData['人件費'], 0);
                }
                if ($kintaiTotalData['人件費累計'] === NULL) {
                    $kintaiTotalData['人件費累計'] = '';
                } else {
                    $kintaiTotalData['人件費累計'] = number_format((float)$kintaiTotalData['人件費累計'], 0);
                }
                if ($kintaiTotalData['人件費応援'] === NULL) {
                    $kintaiTotalData['人件費応援'] = '';
                } else {
                    $kintaiTotalData['人件費応援'] = number_format((float)$kintaiTotalData['人件費応援'], 0);
                }
                if ($kintaiTotalData['人件費累計応援'] === NULL) {
                    $kintaiTotalData['人件費累計応援'] = '';
                } else {
                    $kintaiTotalData['人件費累計応援'] = number_format((float)$kintaiTotalData['人件費累計応援'], 0);
                }
            }
            //表示用
            $meisaiDataList = [];
            $meisaiOuenDataList = [];
            foreach ($kintaiTotalDataList as $data) {
                if ($data['適用区分'] !== self::APPLY_KUBUN_OUEN || ($data['適用区分'] === self::APPLY_KUBUN_OUEN && $data['応援区分'] === self::OUEN_KUBUN_OUEN_EXIT)) {
                    //自店舗分
                    $meisaiDataList[] = $data;
                } else {
                    //他店からの応援分
                    $meisaiOuenDataList[] = $data;
                }
            }
            //計算用
            $tempMeisaiDataList = [];
            $tempMeisaiOuenDataList = [];
            foreach ($tempKintaiTotalDataList as $tempData) {
                if ($tempData['適用区分'] !== self::APPLY_KUBUN_OUEN || ($tempData['適用区分'] === self::APPLY_KUBUN_OUEN && $tempData['応援区分'] === self::OUEN_KUBUN_OUEN_EXIT)) {
                    //自店舗分
                    $tempMeisaiDataList[] = $tempData;
                } else {
                    //他店からの応援分
                    $tempMeisaiOuenDataList[] = $tempData;
                }
            }
            //明細の応援出以外の小計を取得する
            $meisaiDataListTotal = $this->getMeisaiTotal($tempMeisaiDataList, FALSE, $kintaiTotalDataList[0]['単価時間帯使用数'], $kintaiTotalDataList[0]['カウント使用数']);
            //明細の応援入の小計を取得する
            $meisaiOuenDataListTotal = $this->getMeisaiTotal($tempMeisaiOuenDataList, TRUE, $kintaiTotalDataList[0]['単価時間帯使用数'], $kintaiTotalDataList[0]['カウント使用数']);
            //明細の合計(応援出以外の小計＋応援入の小計)を取得する
            $kintaiTotalDataTotal = $this->getMeisaiTotal($tempKintaiTotalDataList, FALSE, $kintaiTotalDataList[0]['単価時間帯使用数'], $kintaiTotalDataList[0]['カウント使用数']);
            $kintaiTotalDataTotal['実労働時間'] = number_format(((float)array_sum(array_column($tempMeisaiDataList, '実労働時間')) + (float)array_sum(array_column($tempMeisaiOuenDataList, '実労働時間応援'))), 2, '.', '');
            for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['単価時間帯使用数']; $i++) {
                $kintaiTotalDataTotal['単価' . $i . '時間'] = number_format(((float)array_sum(array_column($tempMeisaiDataList, '単価' . $i . '時間')) + (float)array_sum(array_column($tempMeisaiOuenDataList, '単価' . $i . '時間応援'))), 2, '.', '');
            }
            $kintaiTotalDataTotal['出勤日数'] = array_sum(array_column($tempMeisaiDataList, '出勤日数')) + array_sum(array_column($tempMeisaiOuenDataList, '出勤日数応援'));
            $kintaiTotalDataTotal['人件費'] = number_format(((float)array_sum(array_column($tempMeisaiDataList, '人件費')) + (float)array_sum(array_column($tempMeisaiOuenDataList, '人件費応援'))), 0);
            $kintaiTotalDataTotal['人件費累計'] = number_format(((float)array_sum(array_column($tempMeisaiDataList, '人件費累計')) + (float)array_sum(array_column($tempMeisaiOuenDataList, '人件費累計応援'))), 0);
            $kintaiTotalDataTotal['勤怠申請件数'] = array_sum(array_column($tempMeisaiDataList, '勤怠申請件数_表示集計用')) + array_sum(array_column($tempMeisaiOuenDataList, '勤怠申請件数_表示集計用'));

            if ($kintaiTotalDataList[0]['時間表示方法'] === KintaiMaster::TIME_DISPLAY_METHOD_SIXTY) {
                //時間表示方法：60進表示の場合、合計のデータにフォーマットをかける
                //明細の応援出以外の小計
                $meisaiDataListTotal = $this->getConvertHourValueToHHMM($meisaiDataListTotal, FALSE, $kintaiTotalDataList[0]['単価時間帯使用数']);
                //明細の応援入の小計
                $meisaiOuenDataListTotal = $this->getConvertHourValueToHHMM($meisaiOuenDataListTotal, TRUE, $kintaiTotalDataList[0]['単価時間帯使用数']);
                //明細の合計(応援出以外の小計＋応援入の小計)
                $kintaiTotalDataTotal = $this->getConvertHourValueToHHMM($kintaiTotalDataTotal, FALSE, $kintaiTotalDataList[0]['単価時間帯使用数']);
            }

            // 勤怠申請の表示制御設定
            if ($kintaiTotalDataList) {
                $kintaiShiftAppUseFlag = $kintaiTotalDataList[0]['勤怠シフトアプリ使用フラグ'];
            } else {
                $kintaiShiftAppUseFlag = self::FLG_OFF;
            }

            if ($meisaiFormData['newPageKey'] === '') {
                //データ取得成功時アクセスログの出力
                $this->logger->accessSuccess('勤怠集計表（従業員）');
            }
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'kintaiTotalDataList', 'meisaiFormData', 'searchData', 'newPageKeyList', 'newPageKey', 'meisaiDataList', 'meisaiOuenDataList', 'kintaiTotalDataTotal', 'meisaiDataListTotal', 'meisaiOuenDataListTotal', 'kintaiShiftAppUseFlag'));
    }

    /**
     * 登録実行処理(明細)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/insertMeisai で呼ばれる。
     */
    public function insertMeisai()
    {
        $this->logger->operation('登録実行処理(明細)');
        $this->logger->debug('Tbr040Controller->insertMeisai：登録実行処理(明細)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $shoriId = "";
        $meisaiFormData = $this->request->getData();
        $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
        try {
            //ワーク、ログデータ登録
            $shoriId = $this->insertCriteria($meisaiFormData);

            //操作監視開始
            $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
            $opeMonitorDao->insertForBegin($meisaiFormData['createDateTime']);

            //バッチ起動
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP040' . DS . 'TBP040.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
            $batchId = $result['batchId'];
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr040Controller->insertMeisai：ワーク、ログデータ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId'));
    }

    /**
     * 登録実行処理(出力データ)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/insertOutputData で呼ばれる。
     */
    public function insertOutputData()
    {
        $this->logger->operation('登録実行処理(出力データ)');
        $this->logger->debug('Tbr040Controller->insertOutputData：登録実行処理(出力データ)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $shoriId = "";
        $meisaiFormData = $this->request->getData();
        $dao = new Tbr040Dao($this);
        $createDateTime = $meisaiFormData['createDateTime'];
        try {
            if ($meisaiFormData['buttonType'] === 'selectDataOutput') {
                //選択データ出力の場合、改ページキーを取得する
                $newPageKey = $meisaiFormData['newPageUnit'];
            } else {
                $newPageKey = '';
            }

            try {
                //[M_ユーザ別画面別帳票表示設定]の取得処理
                $outputFormat = $dao->selectOutputFormat($this->getProgramId());
            } catch (AspitNoRecordException $e) {
                //[M_ユーザ別画面別帳票表示設定]のレコードが無いため、初期値をセット
                $outputFormat['出力形式_ページ番号'] = '2';
                $outputFormat['出力形式_日付'] = '3';
                $outputFormat['出力形式_時刻'] = '1';
            }

            //[L_勤怠集計表_従業員_履歴ログ]の登録処理
            $shoriId = $dao->insertKintaiTotal_shain_log($meisaiFormData['fcMode'], Tbr040Dao::EXECUTE_KUBUN_DATA_OUTPUT, $createDateTime, $outputFormat, $meisaiFormData['aspitID'], $newPageKey);
            //[L_出力履歴ログ_検索条件F]の登録処理
            $dao->insertDataOutputLog($shoriId, $meisaiFormData['hidShoriId']);

            if ($meisaiFormData['buttonType'] === 'selectDataOutput') {
                //選択データ出力の場合、[L_出力履歴ログ_検索条件F]の更新処理
                if ($meisaiFormData['fcMode'] === FcMode::FC_SEE || $meisaiFormData['fcMode'] === FcMode::FC_SER) {
                    //ジー・ザーログオン
                    //企業名を更新
                    $dao->updateKintaiTotal_shain_log_searchConditions($shoriId, self::DISPLAY_ORDER_KIGYO, $meisaiFormData['hidKigyoName']);
                }
                if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
                    //店舗ログオン以外
                    //店舗名を更新
                    $dao->updateKintaiTotal_shain_log_searchConditions($shoriId, self::DISPLAY_ORDER_TENPO, $meisaiFormData['hidTenpoName']);
                }
                if ($meisaiFormData['sortList'] >= Tbr040Dao::SORT_TENPO_BUSHO_SHAIN_KUBUN) {
                    //部署名を更新
                    $dao->updateKintaiTotal_shain_log_searchConditions($shoriId, self::DISPLAY_ORDER_BUSHO, $meisaiFormData['hidBushoName']);
                }
                if ($meisaiFormData['sortList'] >= Tbr040Dao::SORT_TENPO_BUSHO_KANRI_SHAIN_KUBUN) {
                    //管理区分名を更新
                    $dao->updateKintaiTotal_shain_log_searchConditions($shoriId, self::DISPLAY_ORDER_KANRI_KUBUN, $meisaiFormData['hidKanriKubunName']);
                }
            }

            //操作監視開始
            $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
            $opeMonitorDao->insertForBegin(date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));

            //バッチ起動
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP040' . DS . 'TBP040.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
            $batchId = $result['batchId'];
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr040Controller->insertOutputData：ワーク、ログデータ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId'));
    }

    /**
     * 登録実行処理(勤怠一覧表)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/insertKintaiResultList で呼ばれる。
     */
    public function insertKintaiResultList()
    {
        $this->logger->operation('登録実行処理(勤怠一覧表)');
        $this->logger->debug('Tbr040Controller->insertKintaiResultList：登録実行処理(勤怠一覧表)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $shoriId = "";
        $meisaiFormData = $this->request->getData();
        $dao = new Tbr040Dao($this);
        $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
        $createDateTime = $meisaiFormData['createDateTime'];
        try {
            //[SVB_勤怠実績一覧表_検索条件].[検索条件]の値を取得する
            switch ($meisaiFormData['dateMethod']) {
                case self::DATE_METHOD_GETSUDO:
                    //日付指定：月度指定
                    $meisaiFormData['searchConditions'] = '1';
                    $meisaiFormData['searchConditionsLabel'] = '従業員別(月度)';
                    break;
                case self::DATE_METHOD_DATE:
                    //日付指定：日付範囲指定
                    $meisaiFormData['searchConditions'] = '2';
                    $meisaiFormData['searchConditionsLabel'] = '従業員別(範囲指定)';
                    break;
            }
            //[SVB_勤怠実績一覧表_検索条件]の削除処理
            $dao->deleteKintaiResultList_searchConditions($createDateTime);
            //[SVB_勤怠実績一覧表_検索条件]の登録処理
            $dao->insertKintaiResultList_searchConditions($meisaiFormData);
            //[W_抽出条件_選択店舗]の削除処理
            $dao->deleteWorkCriteriaSearchTenpo($createDateTime);
            //[W_抽出条件_選択店舗]の登録処理
            $dao->insertWorkCriteriaSearchTenpo($meisaiFormData['kigyoCode']
                , ($meisaiFormData['applyKubun'] === self::APPLY_KUBUN_OUEN && $meisaiFormData['ouenKubun'] === self::OUEN_KUBUN_OUEN_ENTER) ? $meisaiFormData['ouenMotoTenpoCode'] : $meisaiFormData['tenpoCode']
                , $meisaiFormData['createDateTime']);

            //[L_勤怠実績一覧表_履歴ログ_検索条件]の登録処理のための検索条件を取得する
            //検索条件
            $searchData[1]['検索条件名'] = '検索条件';
            $searchData[1]['検索条件値'] = $meisaiFormData['searchConditionsLabel'];
            //対象期間
            $searchData[2]['検索条件名'] = '対象期間';
            switch ($meisaiFormData['dateMethod']) {
                case self::DATE_METHOD_GETSUDO:
                    //日付指定：月度指定
                    $searchData[2]['検索条件値'] = substr($meisaiFormData['targetGetsudo'], -7, 4) . '年' . substr($meisaiFormData['targetGetsudo'], -2) . '月度';
                    break;
                case self::DATE_METHOD_DATE:
                    //日付指定：日付範囲指定
                    $searchData[2]['検索条件値'] = date_create_immutable($meisaiFormData['targetDateFrom'])->format(DateTimeUtility::DATE_JP) . '～' . date_create_immutable($meisaiFormData['targetDateTo'])->format(DateTimeUtility::DATE_JP);
                    break;
            }
            //企業名
            if ($meisaiFormData['fcMode'] === FcMode::FC_SEE || $meisaiFormData['fcMode'] === FcMode::FC_SER) {
                //ジー・ザーログオン
                $searchData[3]['検索条件名'] = '企業名';
                $searchData[3]['検索条件値'] = $meisaiFormData['kigyoName'];
            }
            //店舗名
            if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
                //店舗ログオン以外
                $searchData[4]['検索条件名'] = '店舗名';
                $searchData[4]['検索条件値'] = $meisaiFormData['tenpoName'];
            }
            //部署名
            $searchData[5]['検索条件名'] = '部署名';
            $searchData[5]['検索条件値'] = '全ての部署';
            //管理区分条件
            $searchData[6]['検索条件名'] = '管理区分条件';
            $searchData[6]['検索条件値'] = 'OR';
            //管理区分名
            $searchData[7]['検索条件名'] = '管理区分名';
            $searchData[7]['検索条件値'] = '全ての管理区分';
            //従業員区分
            $searchData[8]['検索条件名'] = '従業員区分';
            $searchData[8]['検索条件値'] = '全員';
            //表示所属
            $searchData[10]['検索条件名'] = '表示所属';
            $searchData[10]['検索条件値'] = '現所属';
            //従業員
            $searchData[11]['検索条件名'] = '従業員';
            $searchData[11]['検索条件値'] = $meisaiFormData['displayShainCode'] . ' ' . $meisaiFormData['shainName'];
            //打刻差異表示
            $searchData[12]['検索条件名'] = '打刻差異表示';
            $searchData[12]['検索条件値'] = 'しない';
            //明細打刻表示
            $searchData[13]['検索条件名'] = '明細打刻表示';
            $searchData[13]['検索条件値'] = 'しない';
            //打刻時刻年月日表示
            $searchData[14]['検索条件名'] = '打刻時刻年月日表示';
            $searchData[14]['検索条件値'] = 'しない';
            //実績「0」表示
            $searchData[15]['検索条件名'] = '実績「0」表示';
            $searchData[15]['検索条件値'] = 'しない';

            try {
                //[M_ユーザ別画面別帳票表示設定]の取得処理
                $outputFormat = $dao->selectOutputFormat('tbr020');
            } catch (AspitNoRecordException $e) {
                //[M_ユーザ別画面別帳票表示設定]のレコードが無いため、初期値をセット
                $outputFormat['出力形式_ページ番号'] = '2';
                $outputFormat['出力形式_日付'] = '3';
                $outputFormat['出力形式_時刻'] = '1';
            }

            //[L_勤怠実績一覧表_履歴ログ]の登録処理
            $shoriId = $dao->insertKintaiResultList_log($meisaiFormData['fcMode'], Tbr040Dao::EXECUTE_KUBUN_KINTAI_RESULT_LIST, $createDateTime, $outputFormat);
            foreach ($searchData as $key => $value) {
                //[L_勤怠実績一覧表_履歴ログ_検索条件]の登録処理
                $dao->insertKintaiResultList_log_searchConditions($shoriId, (string)$key, $createDateTime, $value);
            }

            //操作監視開始
            $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
            $opeMonitorDao->insertForBegin($createDateTime);

            //バッチ起動
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP020' . DS . 'TBP020.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
            $batchId = $result['batchId'];
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr040Controller->insertKintaiResultList：ワーク、ログデータ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId'));
    }

    /**
     * 勤怠共通確認処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/waitKintaiCommonBatch で呼ばれる。
     */
    public function waitKintaiCommonBatch()
    {
        $shoriId = $this->request->getData('shoriId');
        $batchId = $this->request->getData('batchId');
        $programId = $this->request->getData('programId');

        //バッチ処理終了確認
        $result = $this->waitBatchFinish_TBR040($shoriId, $batchId, $programId);

        //処理終了か判断
        if (!$result['finishFlag']) {
            //処理終了していない場合

            //返却形式をJSON指定
            $this->response->type('json');

            $this->set([
                'resultCode'     => $result['resultCode'],
                'resultMessage'  => '',
                'createDateTime' => '',
                'fileName'       => '',
                'shoriId'        => '',
            ]);
            return;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set([
            'resultCode'     => $result['resultCode'],
            'resultMessage'  => $result['resultMessage'],
            'createDateTime' => $result['createDateTime'],
            'fileName'       => $result['fileName'],
            'shoriId'        => $shoriId,
        ]);
    }

    /**
     * バッチ処理終了確認処理。
     *
     * @param string $shoriId
     * @param string $batchId
     * @param string $programId
     * @return array
     */
    public function waitBatchFinish_TBR040(string $shoriId, string $batchId, string $programId): array
    {
        //バッチが終了したか確認
        try {
            $dao = new Tbr040Dao($this);
            $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
            $result = $this->selectBatchStatus($batchId);
            $result['finishFlag'] = false;

            if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                //エラー発生時

                $result['finishFlag'] = true;
                return $result;
            } elseif ($result['resultCode'] === CODE_SUCCESSFUL) {
                //正常終了時、処理結果を起動元に返す
                $log = [];
                switch ($programId) {
                    case "TBP040":
                        $log = $dao->selectKintaiTotal_shain_log($shoriId);
                        break;
                    case "TBP020":
                        $log = $dao->selectKintaiResultList_log($shoriId);
                        break;
                }
                $result['fileName'] = $log['ﾌｧｲﾙ名称'];
                $result['createDateTime'] = $log['作成日時'];
                $result['finishFlag'] = true;

                switch ($log['処理ｽﾃｰﾀｽ']) {
                    case Tbr040Dao::SHORI_STATUS_SUCCESS:
                        //正常終了
                        //操作監視終了
                        $opeMonitorDao->updateForEnd($result['createDateTime']);
                        break;
                    case Tbr040Dao::SHORI_STATUS_NO_RECORD:
                        //抽出データ無し
                        $result['resultMessage'] = $this->getMessage(CODE_NO_RECORD);
                        //操作監視終了
                        $opeMonitorDao->updateForEnd($result['createDateTime']);
                        break;
                    case Tbr040Dao::SHORI_STATUS_ERROR:
                        //異常終了
                        $result['resultMessage'] = $this->getMessage(CODE_DB_ERROR);
                        break;
                }
                return $result;
            }
        } catch (AspitException $e) {
            $result['resultMessage'] = $e->getMessage();
            $result['finishFlag'] = true;
            return $result;
        }

        return $result;
    }

    /**
     * 出力履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/loadLayerOutputLog で呼ばれる。
     * @throws \App\Common\Exception\AspitDatabaseException
     * @throws AspitException
     */
    public function loadLayerOutputLog()
    {
        $this->logger->operation('出力履歴レイヤ表示');
        $this->logger->debug('Tbr040Controller->loadLayerOutputLog：出力履歴レイヤ表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $outputLogFormData = $this->request->getData();
        $dao = new Tbr040Dao($this);
        $createDateTime = date_create_immutable('now')->modify('-3day')->format(DateTimeUtility::DATE_TIME);

        //[L_勤怠集計表_従業員_履歴ログ]の取得処理
        $this->logger->debug('Tbr040Controller->loadLayerOutputLog：[L_勤怠集計表_従業員_履歴ログ]の取得処理');
        $searchLog = $dao->selectSearchLog($createDateTime);
        if ($searchLog) {
            $resultCode = CODE_SUCCESSFUL;
        } else {
            $resultCode = CODE_NO_RECORD_OUTPUT_HISTORY;
        }

        //[L_出力履歴ログ_検索条件F]の取得処理
        $this->logger->debug('Tbr040Controller->loadLayerOutputLog：[L_出力履歴ログ_検索条件F]の取得処理');
        $searchCondition = $dao->selectSearchCondition($createDateTime);

        if ($outputLogFormData['commandType'] === 'preview' || $outputLogFormData['commandType'] === 'download') {
            //コマンドタイプ：プレビュー or ダウンロードの場合、レイヤにメッセージを表示する
            $showMessage = true;
        } else {
            $showMessage = false;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'searchLog', 'searchCondition', 'showMessage'));
    }

    /**
     * 登録実行処理(出力履歴レイヤ)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/insertOutputLog で呼ばれる。
     */
    public function insertOutputLog()
    {
        $this->logger->operation('登録実行処理(出力履歴レイヤ)');
        $this->logger->debug('Tbr040Controller->insertOutputLog：登録実行処理(出力履歴レイヤ)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $shoriId = "";
        try {
            //処理IDが未発行(再表示ではない)場合はワークとログの登録およびバッチ起動を行う
            if (!$this->notEmpty($meisaiFormData['shoriId'])) {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $createDateTime = $meisaiFormData['createDateTime'];

                //ワーク、ログデータ登録
                $shoriId = $this->insertCriteria($meisaiFormData);

                //操作監視開始
                $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
                $opeMonitorDao->insertForBegin($createDateTime);

                //バッチ起動
                $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP040' . DS . 'TBP040.exe ' . $shoriId;
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
            } else {
                $shoriId = $meisaiFormData['shoriId'];
            }
            //登録成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr040Controller->insertOutputLog：ワーク、ログデータ登録失敗：' . strval($e));
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId', 'createDateTime'));
    }

    /**
     * 処理ステータス更新チェック処理(出力履歴レイヤ)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/updateCheckOutputLog で呼ばれる。
     */
    public function updateCheckOutputLog()
    {
        $this->logger->operation('処理ステータス更新チェック処理(出力履歴レイヤ)');
        $this->logger->debug('Tbr040Controller->updateCheckOutputLog：処理ステータスチェック処理(出力履歴レイヤ)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tbr040Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
        $isBatchErr = false;

        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($meisaiFormData['batchId'])) {
                $result = $this->selectBatchStatus($meisaiFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tbr040Controller->updateCheckOutputLog：バッチ起動失敗：' . $result['resultMessage']);
                    $resultCode = $result['resultCode'];
                    $resultMessage = $result['resultMessage'];
                    $isRedisplay = false;
                    $isBatchErr = true;
                    //View変数の初期化
                    $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
                    return;
                }
            }

            //[L_勤怠集計表_従業員_履歴ログ]より処理ステータスを取得
            $this->logger->debug('Tbr040Controller->updateCheckOutputLog：[L_勤怠集計表_従業員_履歴ログ]より処理ステータスを取得');
            $shoriStatus = $dao->selectShoriStatus($meisaiFormData['shoriId']);

            //処理ｽﾃｰﾀｽが「正常終了」でない場合は再表示
            if ($shoriStatus < Tbr040Dao::SHORI_STATUS_SUCCESS) {
                $isRedisplay = true;
            } else {
                $isRedisplay = false;
                if ($meisaiFormData['commandType'] === 'preview') {
                    //データ取得成功時アクセスログの出力
                    $this->logger->accessSuccess('勤怠集計表（従業員）（帳票）');
                }
                //操作監視終了
                $opeMonitorDao->updateForEnd($meisaiFormData['createDateTime']);
            }

            //取得成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //取得失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr040Controller->updateCheckOutputLog：処理ステータス取得失敗：' . strval($e));
        }
        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
    }

    /**
     * 帳票出力ﾊﾟﾀｰﾝレイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/loadLayerPdfPattern で呼ばれる。
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function loadLayerPdfPattern()
    {
        $this->logger->operation('帳票出力ﾊﾟﾀｰﾝレイヤ表示処理');
        $this->logger->debug('Tbr040Controller->loadLayerPdfPattern：帳票出力ﾊﾟﾀｰﾝレイヤ表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $dao = new Tbr040Dao($this);
        //帳票出力フォーマットのリスト作成
        //[M_勤怠集計表ﾊﾟﾀｰﾝ]取得処理
        $kintaiTotalPatternList = $dao->selectKintaiTotalPatternList();
        $kintaiTotalPatternList = [0 => '新規作成'] + $kintaiTotalPatternList;
        //項目のリスト作成
        //[M_勤怠集計表設定項目]取得処理
        $kintaiTotalItemList = $dao->selectKintaiTotalItemList();
        $kintaiTotalItemList = [0 => '選択無し'] + $kintaiTotalItemList;
        //M_勤怠集計表ﾊﾟﾀｰﾝ詳細取得
        $kintaiTotalPatternDetailDataList = $dao->selectKintaiTotalPatternDetailDataList();
        $patternDetailList = [];
        foreach ($kintaiTotalPatternDetailDataList as $kintaiTotalPatternDetailData) {
            if ($kintaiTotalPatternDetailData['項目CD'] === null) {
                $kintaiTotalPatternDetailData['項目CD'] = '';
            }
            $patternDetailList[$kintaiTotalPatternDetailData['ﾊﾟﾀｰﾝCD']][] = $kintaiTotalPatternDetailData['項目CD'];
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'kintaiTotalPatternList', 'kintaiTotalItemList', 'patternDetailList'));
    }

    /**
     * 帳票出力ﾊﾟﾀｰﾝレイヤ更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/updatePdfPattern で呼ばれる。
     *
     */
    public function updatePdfPattern()
    {
        $this->logger->operation('帳票出力ﾊﾟﾀｰﾝレイヤ更新処理');
        $this->logger->debug('Tbr040Controller->updatePdfPattern：帳票出力ﾊﾟﾀｰﾝレイヤ更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
        $dao = new Tbr040Dao($this);
        $requestData = $this->request->getData();
        try {
            $rowCount = $this->transaction(function () use ($dao, $createDateTime, $requestData) {
                $count = 0;
                switch ($requestData['shoriMode']) {
                    case'update':
                        //更新ボタン押下処理
                        if ($requestData['patternList'] === '0') {
                            //新規作成の場合、登録
                            $count = $dao->insertKintaiTotalPattern($requestData['patternName'], $createDateTime);
                            $patternCode = $dao->selectKintaiTotalMaxPatternCode();
                            for ($i = 1; $i <= 3; $i++) {
                                $count += $dao->insertKintaiTotalPatternDetail($patternCode, (string)$i, $requestData['item' . (string)$i], $createDateTime);
                            }
                        } else {
                            //更新
                            $count = $dao->updateKintaiTotalPattern($requestData['patternList'], $requestData['patternName'], $createDateTime);
                            for ($i = 1; $i <= 3; $i++) {
                                $count += $dao->updateKintaiTotalPatternDetail($requestData['patternList'], (string)$i, $requestData['item' . (string)$i], $createDateTime);
                            }
                        }
                        break;
                    case'delete':
                        //削除ボタン押下処理
                        $count = $dao->deleteKintaiTotalPattern($requestData['patternList']);
                        $count += $dao->deleteKintaiTotalPatternDetail($requestData['patternList']);
                        break;
                }
                return $count;
            }, $dao->getConnectionNo());
            if ($rowCount === 4) {
                $resultCode = CODE_SUCCESSFUL;
                switch ($requestData['shoriMode']) {
                    case'update':
                        //更新成功
                        $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                        break;
                    case'delete':
                        //削除成功
                        $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
                        break;
                }
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr040Controller->updatePdfPattern：dao->updateTranData失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr040/downloadFile で呼ばれる。
     */
    public function downloadFile()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tbr040Controller->downloadFile：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $downloadFileFormData = $this->request->getData();

        try {
            $fileName = $downloadFileFormData['fileName'];
            $isFileServer = $downloadFileFormData['isFileServer'];
            $filePath = '';
            if ($fileName) {
                if ($isFileServer) {
                    $filePath = AspitPath::getPathOfFileServerPdf() . DS . $fileName;
                } else {
                    $filePath = AspitPath::getPathOfPdf() . DS . $fileName;
                }
            }
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            //レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            //データ取得成功時アクセスログの出力
            $this->logger->accessSuccess('勤怠集計表（従業員）（csv）');
            return $response;
        } catch (Exception $e) {
            $this->logger->error('Tbr040Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 検索条件の登録処理。
     *
     * @param array $meisaiFormData
     * @return string [L_勤怠集計表_従業員_履歴ログ].[処理ID]
     * @throws AspitException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     * @throws \App\Common\Exception\AspitUnexpectedException
     */
    public function insertCriteria(array $meisaiFormData): string
    {
        $dao = new Tbr040Dao($this);

        //企業CDを取得する
        if (!array_key_exists('kigyo', $meisaiFormData)) {
            $meisaiFormData['kigyo'] = $this->getWorkComCode();
        }
        if ($meisaiFormData['fcMode'] === FcMode::SVR) {
            //SVRの場合
            $meisaiFormData['kigyo'] = '0';
        }
        if ($meisaiFormData['kanriKubunConditions'] === self::KANRI_KUBUN_CONDITIONS_OR) {
            //管理区分条件：OR
            $meisaiFormData['kanriKubun1'] = '0';
            $meisaiFormData['kanriKubun2'] = '0';
            $meisaiFormData['kanriKubun3'] = '0';
        } else {
            //管理区分条件：AND
            if ($meisaiFormData['kanriKubun1'] !== '0') {
                $meisaiFormData['kanriKubun1'] = substr($meisaiFormData['kanriKubun1'], -2);
            }
            if ($meisaiFormData['kanriKubun2'] !== '0') {
                $meisaiFormData['kanriKubun2'] = substr($meisaiFormData['kanriKubun2'], -2);
            }
            if ($meisaiFormData['kanriKubun3'] !== '0') {
                $meisaiFormData['kanriKubun3'] = substr($meisaiFormData['kanriKubun3'], -2);
            }
        }
        //人件費累計金額
        if ($meisaiFormData['personalCostKingakuFrom'] === '' && $meisaiFormData['personalCostKingakuTo'] === '') {
            //From、To入力無し
            $meisaiFormData['personalCostKingakuInput'] = '0';
        } else {
            if ($meisaiFormData['personalCostKingakuFrom'] !== '' && $meisaiFormData['personalCostKingakuTo'] !== '') {
                //From、To入力有り
                $meisaiFormData['personalCostKingakuInput'] = '3';
            } else {
                if ($meisaiFormData['personalCostKingakuFrom'] === '') {
                    //Toのみ
                    $meisaiFormData['personalCostKingakuInput'] = '2';
                } else {
                    //Fromのみ
                    $meisaiFormData['personalCostKingakuInput'] = '1';
                }
            }
        }
        //人件費累計金額From
        if ($meisaiFormData['personalCostKingakuFrom'] === '') {
            $meisaiFormData['personalCostKingakuFrom'] = '0';
        }
        //人件費累計金額To
        if ($meisaiFormData['personalCostKingakuTo'] === '') {
            $meisaiFormData['personalCostKingakuTo'] = '9999';
        }
        if ($meisaiFormData['pdfFormatList'] === '0') {
            //帳票出力フォーマット：固定出力項目
            $meisaiFormData['itemName1'] = '';
            $meisaiFormData['itemName2'] = '';
            $meisaiFormData['itemName3'] = '';
        } else {
            $meisaiFormData['pdfFormatList'] = '1';
            $itemList = [0 => '選択無し'] + $dao->selectKintaiTotalItemNameList();
            if ($meisaiFormData['itemList1'] === '0') {
                //選択無し
                $meisaiFormData['itemName1'] = '';
            } else {
                $meisaiFormData['itemName1'] = $itemList[$meisaiFormData['itemList1']];
            }
            if ($meisaiFormData['itemList2'] === '0') {
                //選択無し
                $meisaiFormData['itemName2'] = '';
            } else {
                $meisaiFormData['itemName2'] = $itemList[$meisaiFormData['itemList2']];
            }
            if ($meisaiFormData['itemList3'] === '0') {
                //選択無し
                $meisaiFormData['itemName3'] = '';
            } else {
                $meisaiFormData['itemName3'] = $itemList[$meisaiFormData['itemList3']];
            }
        }
        //セレクトボックスの取得条件
        $criteria = ['fcmode' => $meisaiFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun(), 'kigyoCode' => $meisaiFormData['kigyo'], 'pkey' => true];

        //[SVB_勤怠集計表_従業員_検索条件]の削除処理
        $dao->deleteKintaiTotal_shain_searchConditions($meisaiFormData['createDateTime']);
        //[SVB_勤怠集計表_従業員_検索条件]の登録処理
        $dao->insertKintaiTotal_shain_searchConditions($meisaiFormData);

        //[W_抽出条件_選択店舗]の削除処理
        $dao->deleteWorkCriteriaSearchTenpo($meisaiFormData['createDateTime']);
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオン
            //[W_抽出条件_選択店舗]の登録処理
            $dao->insertWorkCriteriaSearchTenpo($this->getWorkComCode(), $this->getWorkBrcCode(), $meisaiFormData['createDateTime']);
        } else {
            $keys = array_keys($meisaiFormData['tenpo'], '0', true);
            if (count($keys) === 0) {
                //選択店舗
                foreach ($meisaiFormData['tenpo'] as $tenpo) {
                    $kigyoCode = substr($tenpo, -12, 8);
                    $tenpoCode = substr($tenpo, -4);
                    //[W_抽出条件_選択店舗]の登録処理
                    $dao->insertWorkCriteriaSearchTenpo($kigyoCode, $tenpoCode, $meisaiFormData['createDateTime']);
                }
            } else {
                //全ての店舗
                $selectboxTenpoDao = new SelectboxTenpoDao($this);
                $tenpoList = $selectboxTenpoDao->selectList($criteria);
                foreach ($tenpoList as $tenpo) {
                    $kigyoCode = substr($tenpo['pkey'], -12, 8);
                    $tenpoCode = substr($tenpo['pkey'], -4);
                    //[W_抽出条件_選択店舗]の登録処理
                    $dao->insertWorkCriteriaSearchTenpo($kigyoCode, $tenpoCode, $meisaiFormData['createDateTime']);
                }
            }
        }

        $keys = array_keys($meisaiFormData['busho'], '0', true);
        if (count($keys) === 0) {
            //選択部署
            //[W_抽出条件_選択部署]の削除処理
            $dao->deleteWorkCriteriaSearchBusho($meisaiFormData['createDateTime']);
            foreach ($meisaiFormData['busho'] as $busho) {
                $kigyoCode = substr($busho, -12, 8);
                $bushoCode = substr($busho, -4);
                //[W_抽出条件_選択部署]の登録処理
                $dao->insertWorkCriteriaSearchBusho($kigyoCode, $bushoCode, $meisaiFormData['createDateTime']);
            }
        }

        if ($meisaiFormData['kanriKubunConditions'] === self::KANRI_KUBUN_CONDITIONS_OR) {
            //管理区分条件：OR
            $keys = array_keys($meisaiFormData['kanriKubun'], '0', true);
            if (count($keys) === 0) {
                //選択管理区分
                //[W_抽出条件_選択管理区分]の削除処理
                $dao->deleteWorkCriteriaSearchKanriKubun($meisaiFormData['createDateTime']);
                foreach ($meisaiFormData['kanriKubun'] as $kanriKubun) {
                    $kigyoCode = substr($kanriKubun, -10, 8);
                    $kanriKubunCode = substr($kanriKubun, -2);
                    //[W_抽出条件_選択管理区分]の登録処理
                    $dao->insertWorkCriteriaSearchKanriKubun($kigyoCode, $kanriKubunCode, $meisaiFormData['createDateTime']);
                }
            }
        }

        //[L_出力履歴ログ_検索条件F]の登録処理のための検索条件を取得する
        //対象期間
        $searchData[1]['検索条件名'] = '対象期間';
        switch ($meisaiFormData['dateMethod']) {
            case self::DATE_METHOD_GETSUDO:
                //日付指定：月度指定
                $searchData[1]['検索条件値'] = $meisaiFormData['targetGetsudo_Y'] . '年' . $meisaiFormData['targetGetsudo_M'] . '月度';
                break;
            case self::DATE_METHOD_DATE:
                //日付指定：日付範囲指定
                $weekdays = ['(日)', '(月)', '(火)', '(水)', '(木)', '(金)', '(土)'];
                $weekdayFrom = date_create_immutable($meisaiFormData['targetDateFrom'])->format('w');
                $weekdayTo = date_create_immutable($meisaiFormData['targetDateTo'])->format('w');
                $searchData[1]['検索条件値'] = date_create_immutable($meisaiFormData['targetDateFrom'])->format(DateTimeUtility::DATE_JP) . $weekdays[$weekdayFrom] . '～'
                    . date_create_immutable($meisaiFormData['targetDateTo'])->format(DateTimeUtility::DATE_JP) . $weekdays[$weekdayTo];
                break;
        }
        //企業名
        if ($meisaiFormData['fcMode'] === FcMode::FC_SEE || $meisaiFormData['fcMode'] === FcMode::FC_SER) {
            //ジー・ザーログオン
            $searchData[2]['検索条件名'] = '企業名';
            $searchData[2]['検索条件値'] = $meisaiFormData['kigyoName'];
        }
        //店舗名
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            //店舗ログオン以外
            $searchData[3]['検索条件名'] = '店舗名';
            $keys = array_keys($meisaiFormData['tenpo'], '0', true);
            if (count($keys) === 0) {
                //選択店舗
                $selectboxTenpoDao = new SelectboxTenpoDao($this);
                $list = $selectboxTenpoDao->selectList($criteria);
                $tenpoList = [];
                foreach ($list as $tenpo) {
                    $tenpoList[$tenpo['pkey']] = $tenpo['name'];
                }
                //「店舗名」
                $searchData[3]['検索条件値'] = $tenpoList[$meisaiFormData['tenpo'][0]];
                if (count($meisaiFormData['tenpo']) > 1) {
                    //「店舗名　他○○店舗」
                    $searchData[3]['検索条件値'] .= '  他' . (string)(count($meisaiFormData['tenpo']) - 1) . '店舗';
                }
            } else {
                //「全ての店舗」
                $searchData[3]['検索条件値'] = '全ての店舗';
            }
        }
        //部署名
        $searchData[4]['検索条件名'] = '部署名';
        $keys = array_keys($meisaiFormData['busho'], '0', true);
        if (count($keys) === 0) {
            //選択部署
            $selectboxBushoDao = new SelectboxBushoDao($this);
            $list = $selectboxBushoDao->selectList($criteria);
            $bushoList = [];
            foreach ($list as $busho) {
                $bushoList[$busho['pkey']] = $busho['name'];
            }
            //「部署名」
            $searchData[4]['検索条件値'] = $bushoList[$meisaiFormData['busho'][0]];
            if (count($meisaiFormData['busho']) > 1) {
                //「部署名　他○○部署」
                $searchData[4]['検索条件値'] .= '  他' . (string)(count($meisaiFormData['busho']) - 1) . '部署';
            }
        } else {
            //「全ての部署」
            $searchData[4]['検索条件値'] = '全ての部署';
        }
        //管理区分条件
        $searchData[5]['検索条件名'] = '管理区分条件';
        switch ($meisaiFormData['kanriKubunConditions']) {
            case self::KANRI_KUBUN_CONDITIONS_OR:
                //管理区分条件：OR
                $searchData[5]['検索条件値'] = 'OR';
                break;
            case self::KANRI_KUBUN_CONDITIONS_AND:
                //管理区分条件：AND
                $searchData[5]['検索条件値'] = 'AND';
                break;
        }
        //管理区分名
        $searchData[6]['検索条件名'] = '管理区分名';
        $keys = array_keys($meisaiFormData['kanriKubun'], '0', true);
        if (count($keys) === 0) {
            //選択管理区分
            $selectboxKanriKubunDao = new SelectboxKanriKubunDao($this);
            $list = $selectboxKanriKubunDao->selectList($criteria);
            $kanriKubunList = [];
            foreach ($list as $kanriKubun) {
                $kanriKubunList[$kanriKubun['pkey']] = $kanriKubun['name'];
            }
            //「管理区分名」
            $searchData[6]['検索条件値'] = $kanriKubunList[$meisaiFormData['kanriKubun'][0]];
            if (count($meisaiFormData['kanriKubun']) > 1) {
                //「管理区分名　他○○管理区分」
                $searchData[6]['検索条件値'] .= '  他' . (string)(count($meisaiFormData['kanriKubun']) - 1) . '管理区分';
            }
        } else {
            //「全ての管理区分」
            $searchData[6]['検索条件値'] = '全ての管理区分';
        }
        //従業員区分
        $searchData[7]['検索条件名'] = '従業員区分';
        switch ($meisaiFormData['shainKubun']) {
            case self::SHAIN_KUBUN_SHAIN:
                //従業員区分：社員
                $searchData[7]['検索条件値'] = '社員';
                break;
            case self::SHAIN_KUBUN_PA:
                //従業員区分：PA
                $searchData[7]['検索条件値'] = 'PA';
                break;
            case self::SHAIN_KUBUN_ALL:
                //従業員区分：全員
                $searchData[7]['検索条件値'] = '全員';
                break;
        }
        //人件費警告
        $searchData[8]['検索条件名'] = '人件費警告';
        switch ($meisaiFormData['personalCostWarning']) {
            case self::PERSONAL_COST_WARNING_WARNING_ONLY:
                //人件費警告：警告設定がある従業員のみ表示
                $searchData[8]['検索条件値'] = '警告設定がある従業員のみ表示';
                break;
            case self::PERSONAL_COST_WARNING_ALL:
                //人件費警告：全員
                $searchData[8]['検索条件値'] = '全員';
                break;
        }
        //人件費累計金額
        $searchData[9]['検索条件名'] = '人件費累計金額';
        switch ($meisaiFormData['personalCostKingakuInput']) {
            case '0':
                //From、To入力無し
                $searchData[9]['検索条件値'] = '指定なし';
                break;
            case '1':
                //Fromのみ
                $searchData[9]['検索条件値'] = '人件費累計金額が' . $meisaiFormData['personalCostKingakuFrom'] . '万円～の従業員を表示';
                break;
            case '2':
                //Toのみ
                $searchData[9]['検索条件値'] = '人件費累計金額が～' . $meisaiFormData['personalCostKingakuTo'] . '万円の従業員を表示';
                break;
            case '3':
                //From、To入力有り
                $searchData[9]['検索条件値'] = '人件費累計金額が' . $meisaiFormData['personalCostKingakuFrom'] . '万～' . $meisaiFormData['personalCostKingakuTo'] . '万円の従業員を表示';
                break;
        }
        //表示対象データ
        $searchData[10]['検索条件名'] = '表示対象データ';
        switch ($meisaiFormData['displayTargetData']) {
            case self::DISPLAY_TARGET_DATA_TENPO_BELONGING:
                //表示対象データ：現在の所属の店舗で集約して表示
                $searchData[10]['検索条件値'] = '現在の所属の店舗で集約して表示';
                break;
            case self::DISPLAY_TARGET_DATA_TENPO_INPUT:
                //表示対象データ：入力実績の店舗で表示
                $searchData[10]['検索条件値'] = '入力実績の店舗で表示';
                break;
        }
        //応援
        $searchData[11]['検索条件名'] = '応援';
        switch ($meisaiFormData['ouen']) {
            case self::OUEN_HIDE:
                //応援：応援表示無し
                $searchData[11]['検索条件値'] = '応援表示無し';
                break;
            case self::OUEN_SHOW_1:
                //応援：応援表示有り(出勤日数表示1)
                $searchData[11]['検索条件値'] = '応援表示有り(出勤日数表示1)';
                break;
            case self::OUEN_SHOW_2:
                //応援：応援表示有り(出勤日数表示2)
                $searchData[11]['検索条件値'] = '応援表示有り(出勤日数表示2)';
                break;
        }
        //交通費表示
        $searchData[12]['検索条件名'] = '交通費表示';
        switch ($meisaiFormData['trafficCost']) {
            case self::TRAFFIC_COST_PERSONAL_COST_INCLUDE:
                //交通費表示：人件費に含む
                $searchData[12]['検索条件値'] = '人件費に含む';
                break;
            case self::TRAFFIC_COST_PERSONAL_COST_NOT_INCLUDE:
                //交通費表示：人件費に含まない
                $searchData[12]['検索条件値'] = '人件費に含まない';
                break;
        }
        //カウント金額
        $searchData[13]['検索条件名'] = 'カウント金額';
        switch ($meisaiFormData['countKingaku']) {
            case self::COUNT_KINGAKU_PERSONAL_COST_INCLUDE:
                //交通費表示：人件費に含む
                $searchData[13]['検索条件値'] = '人件費に含む';
                break;
            case self::COUNT_KINGAKU_PERSONAL_COST_NOT_INCLUDE:
                //交通費表示：人件費に含まない
                $searchData[13]['検索条件値'] = '人件費に含まない';
                break;
        }
        //ソート(改頁)順
        $searchData[14]['検索条件名'] = 'ソート(改頁)順';
        $meisaiFormData['hidSortList'] = explode('_', $meisaiFormData['hidSortList']);
        $searchData[14]['検索条件値'] = $meisaiFormData['hidSortList'][$meisaiFormData['sortList']];
        //出力フォーマット
        $searchData[15]['検索条件名'] = '出力フォーマット';
        if ($meisaiFormData['pdfFormatList'] === '0') {
            //帳票出力フォーマット：固定出力項目
            $searchData[15]['検索条件値'] = '固定出力項目';
        } else {
            $patternList = $dao->selectKintaiTotalPatternList();
            $itemList = [0 => '選択無し'] + $dao->selectKintaiTotalItemList();
            $searchData[15]['検索条件値'] = $patternList[$meisaiFormData['pdfFormatList']] . '  ' . $itemList[$meisaiFormData['itemList1']] . ',' . $itemList[$meisaiFormData['itemList2']] . ',' . $itemList[$meisaiFormData['itemList3']];;
        }

        $executeKubun = '';
        switch ($meisaiFormData['commandType']) {
            case 'preview':
                //プレビュー
                $executeKubun = Tbr040Dao::EXECUTE_KUBUN_PREVIEW;
                //アクセスログの出力
                $this->logger->access('勤怠集計表（従業員）（帳票）');
                break;
            case 'download':
                //ダウンロード
                $executeKubun = Tbr040Dao::EXECUTE_KUBUN_DOWNLOAD;
                //アクセスログの出力
                $this->logger->access('勤怠集計表（従業員）（csv）');
                break;
            case 'searchExecute':
                //検索実行
                $executeKubun = Tbr040Dao::EXECUTE_KUBUN_SEARCH_EXECUTE;
                break;
        }

        try {
            //[M_ユーザ別画面別帳票表示設定]の取得処理
            $outputFormat = $dao->selectOutputFormat($this->getProgramId());
        } catch (AspitNoRecordException $e) {
            //[M_ユーザ別画面別帳票表示設定]のレコードが無いため、初期値をセット
            $outputFormat['出力形式_ページ番号'] = '2';
            $outputFormat['出力形式_日付'] = '3';
            $outputFormat['出力形式_時刻'] = '1';
        }

        //[TMP_店舗別勤怠基本]を生成
        $criteria = ['fcmode' => $meisaiFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun()];
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);
        $temp = $selectboxTenpoDao->selectList($criteria);
        $tenpoCodeList = [];
        $tenpoCodeList[] = '0'; //0は企業設定
        foreach ($temp as $key => $row) {
            $tenpoCodeList[] = $row['code'];
        }
        $KintaiMasterDao->selectTmpKintaiMaster($meisaiFormData['kigyo'], $tenpoCodeList);

        //[L_勤怠集計表_従業員_履歴ログ]の登録処理
        $shoriId = $dao->insertKintaiTotal_shain_log($meisaiFormData['fcMode'], $executeKubun, $meisaiFormData['createDateTime'], $outputFormat);
        foreach ($searchData as $key => $value) {
            //[L_出力履歴ログ_検索条件F]の登録処理
            $dao->insertKintaiTotal_shain_log_searchConditions($shoriId, (string)$key, $meisaiFormData['createDateTime'], $value);
        }
        return $shoriId;
    }

    /**
     * 指定した店舗の[TMP_店舗別勤怠基本]の返却。
     *
     * @param array  $kintaiMasterList
     * @param string $tenpoCode
     * @return KintaiMaster
     */
    public function getKintaiMaster_tenpo(array $kintaiMasterList, string $tenpoCode): KintaiMaster
    {
        return $kintaiMasterList[$tenpoCode];
    }

    /**
     * 明細の合計の返却。
     *
     * @param array  $dataList      明細データ
     * @param bool   $ouenFlag      (true:応援入データのみ, false:応援出データ含まない)
     * @param string $tankaUseCount 単価時間帯使用数
     * @param string $countUseCount カウント使用数
     * @return array
     */
    public function getMeisaiTotal(array $dataList, bool $ouenFlag, string $tankaUseCount, string $countUseCount): array
    {
        if ($ouenFlag) {
            //応援入データのみ
            $totalDataList['実労働時間応援'] = number_format((float)array_sum(array_column($dataList, '実労働時間応援')), 2, '.', '');
            for ($i = 1; $i <= (int)$tankaUseCount; $i++) {
                $totalDataList['単価' . $i . '時間応援'] = number_format((float)array_sum(array_column($dataList, '単価' . $i . '時間応援')), 2, '.', '');
            }
            $totalDataList['出勤日数応援'] = array_sum(array_column($dataList, '出勤日数応援'));
            $totalDataList['人件費応援'] = number_format((float)array_sum(array_column($dataList, '人件費応援')), 0);
            $totalDataList['人件費累計応援'] = number_format((float)array_sum(array_column($dataList, '人件費累計応援')), 0);
            $totalDataList['有休日数'] = '';
            $totalDataList['欠勤日数'] = '';
            $totalDataList['早出時間'] = '';
            $totalDataList['残業時間'] = '';
            $totalDataList['深夜時間'] = '';
            $totalDataList['深夜残業時間'] = '';
            $totalDataList['遅刻早退時間'] = '';
            for ($i = 1; $i <= (int)$countUseCount; $i++) {
                $totalDataList['ｶｳﾝﾄ' . $i . '回数'] = array_sum(array_column($dataList, 'ｶｳﾝﾄ' . $i . '回数'));
                $totalDataList['ｶｳﾝﾄ' . $i . '金額'] = number_format((float)array_sum(array_column($dataList, 'ｶｳﾝﾄ' . $i . '金額')), 0);
            }
            $totalDataList['ｶｳﾝﾄ金額合計'] = number_format((float)array_sum(array_column($dataList, 'ｶｳﾝﾄ金額合計')), 0);
            $totalDataList['交通費'] = number_format((float)array_sum(array_column($dataList, '交通費')), 0);
            $totalDataList['勤怠申請件数'] = 0;
        } else {
            //応援出データ含まない
            $totalDataList['実労働時間'] = number_format((float)array_sum(array_column($dataList, '実労働時間')), 2, '.', '');
            for ($i = 1; $i <= (int)$tankaUseCount; $i++) {
                $totalDataList['単価' . $i . '時間'] = number_format((float)array_sum(array_column($dataList, '単価' . $i . '時間')), 2, '.', '');
            }
            $totalDataList['出勤日数'] = array_sum(array_column($dataList, '出勤日数'));
            $totalDataList['人件費'] = number_format((float)array_sum(array_column($dataList, '人件費')), 0);
            $totalDataList['人件費累計'] = number_format((float)array_sum(array_column($dataList, '人件費累計')), 0);
            $totalDataList['有休日数'] = number_format((float)array_sum(array_column($dataList, '有休日数')), 1);
            $totalDataList['欠勤日数'] = array_sum(array_column($dataList, '欠勤日数'));
            $totalDataList['早出時間'] = number_format((float)array_sum(array_column($dataList, '早出時間')), 2, '.', '');
            $totalDataList['残業時間'] = number_format((float)array_sum(array_column($dataList, '残業時間')), 2, '.', '');
            $totalDataList['深夜時間'] = number_format((float)array_sum(array_column($dataList, '深夜時間')), 2, '.', '');
            $totalDataList['深夜残業時間'] = number_format((float)array_sum(array_column($dataList, '深夜残業時間')), 2, '.', '');
            $totalDataList['遅刻早退時間'] = number_format((float)array_sum(array_column($dataList, '遅刻早退時間')), 2, '.', '');
            for ($i = 1; $i <= (int)$countUseCount; $i++) {
                $totalDataList['ｶｳﾝﾄ' . $i . '回数_集計用'] = array_sum(array_column($dataList, 'ｶｳﾝﾄ' . $i . '回数_集計用'));
                $totalDataList['ｶｳﾝﾄ' . $i . '金額_集計用'] = number_format((float)array_sum(array_column($dataList, 'ｶｳﾝﾄ' . $i . '金額_集計用')), 0);
            }
            $totalDataList['ｶｳﾝﾄ金額合計_集計用'] = number_format((float)array_sum(array_column($dataList, 'ｶｳﾝﾄ金額合計_集計用')), 0);
            $totalDataList['交通費_集計用'] = number_format((float)array_sum(array_column($dataList, '交通費_集計用')), 0);
            $totalDataList['勤怠申請件数'] = array_sum(array_column($dataList, '勤怠申請件数_表示集計用'));
        }

        return $totalDataList;
    }

    /**
     * 時分表示（HH:mm）変換処理。
     *
     * @param array  $dataList      明細データ
     * @param bool   $ouenFlag      (true:応援入データのみ, false:応援出データ含まない)
     * @param string $tankaUseCount 単価時間帯使用数
     * @return array
     */
    public function getConvertHourValueToHHMM(array $dataList, bool $ouenFlag, string $tankaUseCount): array
    {
        if ($ouenFlag) {
            //応援入データのみ
            if ($dataList['実労働時間応援'] !== NULL) {
                $dataList['実労働時間応援'] = DateTimeUtility::convertHourValueToHHMM($dataList['実労働時間応援']);
            }
            for ($i = 1; $i <= (int)$tankaUseCount; $i++) {
                if ($dataList['単価' . $i . '時間応援'] !== NULL) {
                    $dataList['単価' . $i . '時間応援'] = DateTimeUtility::convertHourValueToHHMM($dataList['単価' . $i . '時間応援']);
                }
            }
        } else {
            //応援出データ含まない
            if ($dataList['実労働時間'] !== NULL) {
                $dataList['実労働時間'] = DateTimeUtility::convertHourValueToHHMM($dataList['実労働時間']);
            }
            for ($i = 1; $i <= (int)$tankaUseCount; $i++) {
                if ($dataList['単価' . $i . '時間'] !== NULL) {
                    $dataList['単価' . $i . '時間'] = DateTimeUtility::convertHourValueToHHMM($dataList['単価' . $i . '時間']);
                }
            }
        }
        if ($dataList['早出時間'] !== '' && $dataList['早出時間'] !== NULL) {
            $dataList['早出時間'] = DateTimeUtility::convertHourValueToHHMM($dataList['早出時間']);
        }
        if ($dataList['残業時間'] !== '' && $dataList['残業時間'] !== NULL) {
            $dataList['残業時間'] = DateTimeUtility::convertHourValueToHHMM($dataList['残業時間']);
        }
        if ($dataList['深夜時間'] !== '' && $dataList['深夜時間'] !== NULL) {
            $dataList['深夜時間'] = DateTimeUtility::convertHourValueToHHMM($dataList['深夜時間']);
        }
        if ($dataList['深夜残業時間'] !== '' && $dataList['深夜残業時間'] !== NULL) {
            $dataList['深夜残業時間'] = DateTimeUtility::convertHourValueToHHMM($dataList['深夜残業時間']);
        }
        if ($dataList['遅刻早退時間'] !== '' && $dataList['遅刻早退時間'] !== NULL) {
            $dataList['遅刻早退時間'] = DateTimeUtility::convertHourValueToHHMM($dataList['遅刻早退時間']);
        }

        return $dataList;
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
