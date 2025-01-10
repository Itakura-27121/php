<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbr020Dao;
use Cake\Core\Configure;
use Exception;


/**
 * 「勤怠一覧表」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbr020/ と対応。
 *
 * @category Controller
 * @version  Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  Rev 19.1.8   No.17_089 勤怠大改修PJ_3次 打刻差異(抽出条件)追加 by 岩武
 * @version  Rev 19.10.21 No.19_015 サーバーOSバージョンアップ(2019) (従業員アイコンが一部条件時に動作しない不具合修正) by 藤本
 * @version  Rev 20.1.30  No.19_017 警告機能追加(s-939、s-1006)  警告者一覧への遷移と戻り処理追加 by 力久
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 20.6.22  No.162 勤怠一覧表の出力履歴の表示件数制御(help-5655)  by 吉村み
 * @version  Rev 22.6.3  V2A9-383 勤怠一覧表の従業員CDの表示順修正対応  by 川上
 * @version  Rev 22.8.1  V2A9-412 勤怠一覧表の帳票設定・勤怠集計表検索画面での表示設定修正 by 大隈
 * @version  Rev 24.11.22 V2A9-454 勤怠申請時の通知・表示機能追加（s-1205） by 堺
 * @version  Rev 25.01.08 V2A9-454 勤怠申請時の通知・表示機能追加（s-1205）SVRログオンかつ全ての店舗選択時、ログオン企業の店舗のみ抽出される既存不具合対応 by 高柳
 */
class Tbr020Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '25.01.08';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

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

        // 勤務中従業員照会からの呼び出しの場合、制限ログオンによるログオンチェックを行う
        if ($this->isRestrictedLogonRequest()) {
            //・ログオンチェック無効・制限ログオンチェック有効（timeRecorderId）
            $this->AspitAuth->disableLogonValidator();
            $this->setRestrictedLogonKey('timeRecorderId');
        }
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠一覧表」画面初期表示');
        $this->logger->debug('Tbr020Controller->index：検索画面：' . var_export($this->request->getData(), TRUE));

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2005, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $dao = new Tbr020Dao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);
        $selectboxKigyoDao = new SelectboxKigyoDao($this);
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        $selectboxBushoDao = new SelectboxBushoDao($this);
        $minYear = date_create('now')->modify('-2 year')->format('Y');
        $maxYear = date_create('now')->modify('+1 year')->format('Y');
        $initializeSearchFlag = false; //初期表示時に検索するかどうか
        $requestData = $this->request->getData() + [
                'isReturnToThis' => 0, //戻る遷移かどうか
                'moveFrom'       => '', //遷移元プログラムID
                'criteriaJson'   => '', //戻る遷移用の情報
                'backUrl'        => '', //戻る遷移用のURL
            ];

        //[M_勤怠基本]データ取得
        $this->logger->debug('Tbr020Controller->index：[M_勤怠基本]データ取得');
        $kintaiBase = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$kintaiBase) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }

        //企業リスト取得
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        $kigyoList = $selectboxKigyoDao->selectList($criteria);
        foreach ($kigyoList as $key1 => $row1) {
            //店舗リスト取得
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'kigyoCode' => $row1['code']];
            $tenpoList = $selectboxTenpoDao->selectList($criteria);
            $tenpoCodeArray = array();
            $tenpoCodeArray[] = '0'; //0は企業設定
            foreach ($tenpoList as $key2 => $row2) {
                $tenpoCodeArray[] = $row2['code'];
            }
            //[TMP_店舗別勤怠基本]データ登録
            $this->logger->debug('Tbr020Controller->index：[TMP_店舗別勤怠基本]データ登録');
            $KintaiMasterDao->selectTmpKintaiMaster($row1['code'], $tenpoCodeArray);
        }

        //[TMP_店舗別勤怠基本]データ取得
        $this->logger->debug('Tbr020Controller->index：[TMP_店舗別勤怠基本]データ取得');
        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
        $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());

        //フォームデータ作成
        $getsudo = $this->getGetsudoDateByDate('today', $kintaiMaster_tenpo->getByColName('締日'));
        $searchFormData = [
            'pageLimit'             => self::PAGE_LIMIT_DEFAULT,
            'initializeTargetDate'  => date_create('now')->format('Y/m/d'),
            'initializeTargetYm'    => $this->getGetsudo('today', $kintaiMaster_tenpo->getByColName('締日'), $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ')),
            'initializeGetsudoFrom' => $getsudo['from'],
            'tenpoPkey'             => '',
            'returnToTbr040Url'     => '/food/kintai/tbr040',
            'criteriaJson'          => '',
            'backUrl'               => '',
            'moveFrom'              => '',
        ];

        //勤怠集計表の戻るためのURL
        //↓この「fcmode」「popup」の渡し方は非推奨なので、真似しないこと(getでなくpostで渡す) ココカラ↓
        if ($this->getFCMode() !== FcMode::NORMAL) {
            $searchFormData['returnToTbr040Url'] .= '?fcmode=' . $this->getFCMode();
        }
        if ($this->isPopupRequest()) {
            if ($this->getFCMode() === FcMode::NORMAL) {
                $searchFormData['returnToTbr040Url'] .= '?popup=1';
            } else {
                $searchFormData['returnToTbr040Url'] .= '&popup=1';
            }
        }
        //↑この「fcmode」「popup」の渡し方は非推奨なので、真似しないこと(getでなくpostで渡す) ココマデ↑

        //店舗ログイン時は店舗コードを設定する
        if ($this->isTenpo()) {
            $searchFormData["tenpoPkey"] = sprintf('%08d', $this->getWorkComCode()) . sprintf('%04d', $this->getWorkBrcCode());
        }

        //・必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        if ($this->getFCMode() == FcMode::FC_SEE || $this->getFCMode() == FcMode::FC_SER) {
            //企業リストの存在チェック
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
        }
        //店舗リストの存在チェック
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
            return;
        }
        //部署リストの存在チェック
        if (!$selectboxBushoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '部署'));
            return;
        }

        if ($requestData['isReturnToThis']) {
            // 戻るボタンにより遷移してきた－＞検索条件を復元して、初期表示時に検索する
            $pageMoveTbr020Criteria = json_decode($requestData['criteriaJson'], true);
            $searchFormData = $pageMoveTbr020Criteria + $searchFormData;
            $initializeSearchFlag = true;
        } else {
            if ($requestData['backUrl']) {
                // 他画面からの遷移－＞初期表示時に検索する
                $searchFormData['criteriaJson'] = $requestData['criteriaJson'];
                $searchFormData['backUrl'] = $requestData['backUrl'];
                $initializeSearchFlag = true;
            } else {
                switch ($requestData['moveFrom']) {
                    case 'pageMoveTBR040':
                        // 勤怠集計表からの遷移－＞初期表示時に検索する
                        $searchFormData['backUrl'] = '/food/kintai/tbr040'; //勤怠集計表からもらった方がよい
                        $searchFormData['moveFrom'] = $requestData['moveFrom'];
                        $searchFormData['criteriaJson'] = $requestData['criteriaJson'];
                        $searchFormData['kanriKubunCondition'] = $requestData['kanriKubunConditions'];
                        $searchFormData['employeeKubun'] = $requestData['shainKubun'];
                        $initializeSearchFlag = true;
                        break;
                    default:
                        // データ引継なし
                        break;
                }
            }
        }

        //------画面遷移用検索条件取得処理------
        //他画面からの条件($requestData)優先
        $jsInitValues = [
            'searchCondition'         => '',
            'targetDateFrom'          => '',
            'targetDateTo'            => '',
            'targetYm'                => '',
            'kigyoCode'               => '',
            'tenpoPkey'               => '',
            'bushoPkey'               => '',
            'kanriKubunCondition'     => '0',
            'kanriKubun'              => '',
            'kanriKubun1'             => '',
            'kanriKubun2'             => '',
            'kanriKubun3'             => '',
            'displayAffiliation'      => '1',
            'employeeKubun'           => '',
            'employeeCode'            => '',
            'dakokuDifference'        => '1',
            'dakokuDifferenceDisplay' => '0',
            'includeAutoCreation'     => '1',
            'meisaiDakokuDisplay'     => '0',
            'dakokuDateDisplay'       => '0',
            'zeroDisplay'             => '1',
            'moveFrom'                => '',
        ];

        if ($requestData['isReturnToThis']) {
            // 戻るボタンにより遷移
            $jsInitValues['searchCondition'] = $searchFormData['searchCondition'];
            $jsInitValues['targetDateFrom'] = $searchFormData['targetDateFrom'];
            $jsInitValues['targetDateTo'] = $searchFormData['targetDateTo'];
            $jsInitValues['targetYm'] = $searchFormData['targetYm'];
            if (array_key_exists('kigyoCode', $searchFormData)) {
                $jsInitValues['kigyoCode'] = $searchFormData['kigyoCode'];
            }
            if (is_array($searchFormData['tenpoPkey'])) {
                $jsInitValues['tenpoPkey'] = implode(',', $searchFormData['tenpoPkey']);
            }
            if (is_array($searchFormData['bushoPkey'])) {
                $jsInitValues['bushoPkey'] = implode(',', $searchFormData['bushoPkey']);
            }
            $jsInitValues['kanriKubunCondition'] = $searchFormData['kanriKubunCondition'];
            if (is_array($searchFormData['kanriKubun'])) {
                $jsInitValues['kanriKubun'] = implode(',', $searchFormData['kanriKubun']);
            }
            $jsInitValues['kanriKubun1'] = $searchFormData['kanriKubun1'];
            $jsInitValues['kanriKubun2'] = $searchFormData['kanriKubun2'];
            $jsInitValues['kanriKubun3'] = $searchFormData['kanriKubun3'];
            $jsInitValues['employeeKubun'] = $searchFormData['employeeKubun'];
            $jsInitValues['employeeCode'] = $searchFormData['employeeCode'];
            $jsInitValues['displayAffiliation'] = $searchFormData['displayAffiliation'];
            $jsInitValues['dakokuDifference'] = $searchFormData['dakokuDifference'];
            $jsInitValues['dakokuDifferenceDisplay'] = $searchFormData['dakokuDifferenceDisplay'];
            $jsInitValues['includeAutoCreation'] = $searchFormData['includeAutoCreation'];
            $jsInitValues['meisaiDakokuDisplay'] = $searchFormData['meisaiDakokuDisplay'];
            $jsInitValues['dakokuDateDisplay'] = $searchFormData['dakokuDateDisplay'];
            $jsInitValues['zeroDisplay'] = $searchFormData['zeroDisplay'];

        } elseif ($requestData['backUrl'] || $requestData['moveFrom']) {
            // 他画面からの遷移
            //検索条件
            if (array_key_exists('dateMethod', $requestData)) {
                $jsInitValues['searchCondition'] = $requestData['dateMethod'];
            }
            //対象期間
            if (array_key_exists('targetDateFrom', $requestData)) {
                $jsInitValues['targetDateFrom'] = $requestData['targetDateFrom'];
            }
            if (array_key_exists('targetDateTo', $requestData)) {
                $jsInitValues['targetDateTo'] = $requestData['targetDateTo'];
            }
            if (array_key_exists('targetGetsudo', $requestData)) {
                $jsInitValues['targetYm'] = $requestData['targetGetsudo'];
            }
            //企業リスト
            if (array_key_exists('kigyo', $requestData)) {
                $jsInitValues['kigyoCode'] = $requestData['kigyo'];
            }
            //店舗リスト
            if (array_key_exists('tenpo', $requestData)) {
                $jsInitValues['tenpoPkey'] = $requestData['tenpo'];
            }
            //部署リスト
            if (array_key_exists('busho', $requestData)) {
                $jsInitValues['bushoPkey'] = $requestData['busho'];
            }
            //管理区分マルチリスト(管理区分条件：OR)
            if (array_key_exists('kanriKubun', $requestData)) {
                $jsInitValues['kanriKubun'] = $requestData['kanriKubun'];
            }
            //管理区分リスト1(管理区分条件：AND)
            if (array_key_exists('kanriKubun1', $requestData)) {
                $jsInitValues['kanriKubun1'] = $requestData['kanriKubun1'];
            }
            //管理区分リスト2(管理区分条件：AND)
            if (array_key_exists('kanriKubun2', $requestData)) {
                $jsInitValues['kanriKubun2'] = $requestData['kanriKubun2'];
            }
            //管理区分リスト3(管理区分条件：AND)
            if (array_key_exists('kanriKubun3', $requestData)) {
                $jsInitValues['kanriKubun3'] = $requestData['kanriKubun3'];
            }
            //従業員区分
            if (array_key_exists('employeeKubun', $requestData)) {
                $jsInitValues['employeeKubun'] = $requestData['employeeKubun'];
            }
            //従業員
            if (array_key_exists('employeeCode', $requestData)) {
                $jsInitValues['employeeCode'] = $requestData['employeeCode'];
            }
            //遷移元
            if (array_key_exists('moveFrom', $requestData)) {
                $jsInitValues['moveFrom'] = $requestData['moveFrom'];
            }
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tbr020', 'loadView02');
        $this->addJsUrlParameter('URL_INSERT_CHECK_VIEW02', 'tbr020', 'insertCheckView02');
        $this->addJsUrlParameter('URL_INSERT_VIEW02', 'tbr020', 'insertView02');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_VIEW02', 'tbr020', 'updateCheckView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tbr020', 'loadView03');
        $this->addJsUrlParameter('URL_INSERT_VIEW03', 'tbr020', 'insertView03');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_VIEW03', 'tbr020', 'updateCheckView03');
        $this->addJsUrlParameter('URL_INSERT_REPORT', 'tbr020', 'insertReport');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);

        $this->addJsBoolParameter('INITIALIZE_SEARCH_FLAG', $initializeSearchFlag);
        $this->addJsBoolParameter('IS_RETURN_TO_THIS', ($requestData['isReturnToThis'] === '1'));
        $this->addJsStringParameter('INIT_VALUE_SEARCH_CONDITION', $jsInitValues['searchCondition']);
        $this->addJsStringParameter('INIT_VALUE_TARGET_DATE_FROM', $jsInitValues['targetDateFrom']);
        $this->addJsStringParameter('INIT_VALUE_TARGET_DATE_TO', $jsInitValues['targetDateTo']);
        $this->addJsStringParameter('INIT_VALUE_TARGET_YM', $jsInitValues['targetYm']);
        $this->addJsStringParameter('INIT_VALUE_KIGYO_CODE', $jsInitValues['kigyoCode']);
        $this->addJsStringParameter('INIT_VALUE_TENPO_PKEY', $jsInitValues['tenpoPkey']);
        $this->addJsStringParameter('INIT_VALUE_BUSHO_PKEY', $jsInitValues['bushoPkey']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_KUBUN_CONDITION', $jsInitValues['kanriKubunCondition']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_KUBUN', $jsInitValues['kanriKubun']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_KUBUN1', $jsInitValues['kanriKubun1']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_KUBUN2', $jsInitValues['kanriKubun2']);
        $this->addJsStringParameter('INIT_VALUE_KANRI_KUBUN3', $jsInitValues['kanriKubun3']);
        $this->addJsStringParameter('INIT_VALUE_DISPLAY_AFFILIATION', $jsInitValues['displayAffiliation']);
        $this->addJsStringParameter('INIT_VALUE_EMPLOYEE_KUBUN', $jsInitValues['employeeKubun']);
        $this->addJsStringParameter('INIT_VALUE_EMPLOYEE_CODE', $jsInitValues['employeeCode']);
        $this->addJsStringParameter('INIT_VALUE_DAKOKU_DIFFERENCE', $jsInitValues['dakokuDifference']);
        $this->addJsStringParameter('INIT_VALUE_DAKOKU_DIFFERENCE_DISPLAY', $jsInitValues['dakokuDifferenceDisplay']);
        $this->addJsStringParameter('INIT_VALUE_INCLUDE_AUTO_CREATION', $jsInitValues['includeAutoCreation']);
        $this->addJsStringParameter('INIT_VALUE_MEISAI_DAKOKU_DISPLAY', $jsInitValues['meisaiDakokuDisplay']);
        $this->addJsStringParameter('INIT_VALUE_DAKOKU_DATA_DISPLAY', $jsInitValues['dakokuDateDisplay']);
        $this->addJsStringParameter('INIT_VALUE_ZERO_DISPLAY', $jsInitValues['zeroDisplay']);

        $this->addJsStringParameter('MOVE_FROM', $jsInitValues['moveFrom']);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'minYear', 'maxYear'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tbr020Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'bushoUnit'                => '0',
                'kanriKubunUnit'           => '0',
                'headerTargetDate'         => '',
                'headerKigyoCode'          => '0',
                'headerKigyoName'          => '',
                'headerTenpoPkey'          => '',
                'headerTenpoCode'          => '0',
                'headerTenpoName'          => '',
                'headerBushoCode'          => '0',
                'headerBushoName'          => '',
                'headerKanriKbnName'       => '',
                'headerKanriKbnList'       => '',
                'headerKanriKbnCode'       => '',
                'headerOutputUnit'         => '',
                'headerDisplayAffiliation' => '',
                'headerEmployeeKubun'      => '',
                'headerEmployeeCode'       => '',
                'headerEmployeeName'       => '',
                'selectedTenpoPkey'        => '',
                'selectedBushoPkey'        => '0',
                'dakokuDateDisplay'        => '0',
                'employeeKubunForPageMove' => '',
                'changeTenpo'              => '0',
                'pageMove'                 => '0',
                'includeAutoCreation'      => '0',
            ];
        $dao = new Tbr020Dao($this);
        $tenpoInfo = array();
        $employeeList = array();
        $selectedBushoPkey = '';
        $selectedEmployeeCode = '';
        $ouenInData = array();
        $ouenOutData = array();
        $fcmode = $meisaiFormData['fcmode'];
        $employeeCodeForGetsudo = '';

        //出力単位、表示所属の設定
        if ($meisaiFormData['searchCondition'] === $dao::SEARCH_DATE) {
            if ($meisaiFormData['bushoUnit'] === $dao::FLG_ON && $meisaiFormData['kanriKubunUnit'] === $dao::FLG_ON) {
                $meisaiFormData['headerOutputUnit'] = '部署、管理区分';
            } elseif ($meisaiFormData['bushoUnit'] === $dao::FLG_ON && $meisaiFormData['kanriKubunUnit'] === $dao::FLG_OFF) {
                $meisaiFormData['headerOutputUnit'] = '部署';
            } elseif ($meisaiFormData['bushoUnit'] === $dao::FLG_OFF && $meisaiFormData['kanriKubunUnit'] === $dao::FLG_ON) {
                $meisaiFormData['headerOutputUnit'] = '管理区分';
            } else {
                $meisaiFormData['headerOutputUnit'] = '';
            }
        } else {
            if ($meisaiFormData['displayAffiliation'] === '0') {
                $meisaiFormData['headerDisplayAffiliation'] = '現所属';
            } else {
                $meisaiFormData['headerDisplayAffiliation'] = '入力実績';
            }
        }

        //従業員区分の設定
        switch ($meisaiFormData['employeeKubun']) {
            case $dao::EMPLOYEE_SHAIN:
                $meisaiFormData['headerEmployeeKubun'] = '社員';
                break;
            case $dao::EMPLOYEE_PA:
                $meisaiFormData['headerEmployeeKubun'] = 'PA';
                break;
            case $dao::EMPLOYEE_ALL:
                $meisaiFormData['headerEmployeeKubun'] = '全員';
                break;
        }

        try {
            //店舗名取得
            if (!$this->isTenpo()) {
                $this->logger->debug('Tbr020Controller->loadView02：店舗名取得');
                $tenpoInfo = $dao->selectTenpoInfoFromKintaiResultReport($meisaiFormData['hidCreateDateTime']);
                foreach ($tenpoInfo as $key => $row) {
                    if ($key === 0) {
                        $meisaiFormData['headerTenpoPkey'] = sprintf('%08d', $row['企業CD']) . sprintf('%04d', $row['店舗CD1']);
                        $meisaiFormData['headerTenpoName'] = $row['店舗名称1'];
                    }
                    //店舗PKEYにページ番号を付与する
                    $tenpoList[sprintf('%08d', $row['企業CD']) . sprintf('%04d', $row['店舗CD1']) . $key] = $row['店舗名称1'];
                }
                //店舗数を取得
                $tenpoCount = count($tenpoInfo);
            } else {
                //店舗ログイン時は自店舗を設定
                $meisaiFormData['headerTenpoPkey'] = sprintf('%08d', $this->getWorkComCode()) . sprintf('%04d', $this->getWorkBrcCode());
                //店舗数を取得
                $tenpoCount = '1';
            }

            //従業員名取得
            $this->logger->debug('Tbr020Controller->loadView02：従業員名取得');
            $employeeInfo = $dao->selectEmployeeInfoFromKintaiResultReport($meisaiFormData['hidCreateDateTime']);
            //従業員数を取得
            $employeeCount = count($employeeInfo);

            if ($meisaiFormData['searchCondition'] === $dao::SEARCH_DATE) {
                //店舗CDをリストから取得
                if (!$this->isTenpo()) {
                    $kigyoCode = $tenpoInfo[$meisaiFormData['pageNumber'] - 1]['企業CD'];
                    $tenpoCode = $tenpoInfo[$meisaiFormData['pageNumber'] - 1]['店舗CD1'];
                } else {
                    $kigyoCode = $this->getWorkComCode();
                    $tenpoCode = $this->getWorkBrcCode();
                }

                //選択した部署PKEYを取得
                $selectedBushoPkey = $meisaiFormData['selectedBushoPkey'];
                if ($selectedBushoPkey === $dao::DEFAULT_ALL) {
                    $bushoCode = $selectedBushoPkey;
                } else {
                    $bushoCode = substr($selectedBushoPkey, 8, 4);
                }

                //検索条件：日付指定の明細情報(勤怠)を取得
                $this->logger->debug('Tbr020Controller->loadView02：検索条件：日付指定の明細情報(勤怠)を取得');
                $meisaiData = $dao->selectKintaiResultReportByDailyForKintai($meisaiFormData['hidCreateDateTime'], $kigyoCode, $tenpoCode, $bushoCode,
                    $meisaiFormData['bushoUnit'], $meisaiFormData['kanriKubunUnit'], $meisaiFormData['zeroDisplay'],
                    $meisaiFormData['dakokuDateDisplay'], $meisaiFormData['dakokuDifferenceDisplay'], $meisaiFormData['includeAutoCreation']);

                //検索条件：日付指定の明細情報(応援入)を取得
                $this->logger->debug('Tbr020Controller->loadView02：検索条件：日付指定の明細情報(応援入)を取得');
                $ouenInData = $dao->selectKintaiResultReportByDailyForOuen($meisaiFormData['hidCreateDateTime'], $tenpoCode, $bushoCode,
                    $meisaiFormData['bushoUnit'], $meisaiFormData['kanriKubunUnit'], $meisaiFormData['zeroDisplay'], '1');

                //検索条件：日付指定の明細情報(応援出)を取得
                $this->logger->debug('Tbr020Controller->loadView02：検索条件：日付指定の明細情報(応援出)を取得');
                $ouenOutData = $dao->selectKintaiResultReportByDailyForOuen($meisaiFormData['hidCreateDateTime'], $tenpoCode, $bushoCode,
                    $meisaiFormData['bushoUnit'], $meisaiFormData['kanriKubunUnit'], $meisaiFormData['zeroDisplay'], '2');
            } else {
                if ($meisaiFormData['changeTenpo'] === '1' && $this->notEmpty($meisaiFormData['selectedTenpoPkey'])) {
                    //検索条件：日付指定以外の場合は、選択した店舗PKEYから社員CDを取得する
                    $temp = $dao->selectEmployeeInfoFromKintaiResultReportByTenpo($meisaiFormData['hidCreateDateTime'],
                        substr($meisaiFormData['selectedTenpoPkey'], 0, 8), substr($meisaiFormData['selectedTenpoPkey'], 8, 4));
                    $employeeCode = $temp[0]['社員CD'];
                    //現在ページ番号を取得
                    foreach ($employeeInfo as $key => $row) {
                        if ($employeeCode === $row['社員CD']) {
                            $meisaiFormData['pageNumber'] = $key + 1;
                        }
                    }
                } else {
                    //社員CDをリストから取得
                    $employeeCode = $employeeInfo[$meisaiFormData['pageNumber'] - 1]['社員CD'];
                }

                //店舗CDをリストから取得
                if (!$this->isTenpo()) {
                    if ($this->notEmpty($meisaiFormData['selectedTenpoPkey'])) {
                        $tenpoCode = substr($meisaiFormData['selectedTenpoPkey'], 8, 4);
                    } elseif ($meisaiFormData['pageMove'] === '1') {
                        $tenpoCode = $employeeInfo[$meisaiFormData['pageNumber'] - 1]['店舗CD1'];
                    } else {
                        $tenpoCode = $tenpoInfo[0]['店舗CD1'];
                    }
                } else {
                    $tenpoCode = $this->getWorkBrcCode();
                }

                //検索条件：従業員別・警告者の明細情報を取得
                $this->logger->debug('Tbr020Controller->loadView02：検索条件：従業員別・警告者の明細情報を取得');
                $meisaiData = $dao->selectKintaiResultReportByEmployee($meisaiFormData['hidCreateDateTime'], $employeeCode,
                    $meisaiFormData['zeroDisplay'], $meisaiFormData['dakokuDateDisplay'], $tenpoCode, $meisaiFormData['dakokuDifferenceDisplay'], $meisaiFormData['includeAutoCreation']);
            }

            if ($meisaiData || $ouenInData || $ouenOutData) {
                //企業名取得
                if (!$this->isTenpo()) {
                    if ($this->getFCMode() == FcMode::FC_SEE || $this->getFCMode() == FcMode::FC_SER) {
                        if ($meisaiData) {
                            $meisaiFormData['headerKigyoName'] = $meisaiData[0]['企業略称'];
                        } elseif ($ouenInData) {
                            //勤怠が存在せず、応援(入)が存在する場合
                            $meisaiFormData['headerKigyoName'] = $ouenInData[0]['企業略称'];
                        } else {
                            //勤怠と応援(入)が存在せず、応援(出)が存在する場合
                            $meisaiFormData['headerKigyoName'] = $ouenOutData[0]['企業略称'];
                        }
                    }
                }

                //部署名・管理区分名取得
                if ($meisaiFormData['searchCondition'] === $dao::SEARCH_DATE) {
                    //部署名取得
                    $this->logger->debug('Tbr020Controller->loadView02：部署名取得');
                    if ($meisaiData) {
                        $bushoInfo = $dao->selectBushoInfoFromKintaiResultReport($meisaiFormData['hidCreateDateTime'], $meisaiData[0]['企業CD'], $meisaiData[0]['店舗CD1']);
                    } elseif ($ouenInData) {
                        //勤怠が存在せず、応援(入)が存在する場合
                        $bushoInfo = $dao->selectBushoInfoFromKintaiResultReport($meisaiFormData['hidCreateDateTime'], $ouenInData[0]['企業CD'], $ouenInData[0]['店舗CD1']);
                    } else {
                        //勤怠と応援(入)が存在せず、応援(出)が存在する場合
                        $bushoInfo = $dao->selectBushoInfoFromKintaiResultReport($meisaiFormData['hidCreateDateTime'], $ouenOutData[0]['企業CD'], $ouenOutData[0]['店舗CD1']);
                    }
                    foreach ($bushoInfo as $key => $row) {
                        if ($key === 0) {
                            $bushoList['0'] = '全ての部署';
                            $meisaiFormData['headerBushoName'] = $row['部署名称'];
                        }
                        $bushoList[sprintf('%08d', $row['企業CD']) . sprintf('%04d', $row['部署CD'])] = $row['部署名称'];
                    }

                    //管理区分名取得
                    if (($meisaiFormData['kanriKubunCondition'] === '0' && $meisaiFormData['kanriKubun'][0] !== $dao::DEFAULT_ALL) ||
                        ($meisaiFormData['kanriKubunCondition'] === '1' && ($meisaiFormData['kanriKubun1'] !== $dao::DEFAULT_ALL || $meisaiFormData['kanriKubun2'] !== $dao::DEFAULT_ALL || $meisaiFormData['kanriKubun3'] !== $dao::DEFAULT_ALL))) {
                        $this->logger->debug('Tbr020Controller->loadView02：管理区分名取得');
                        if ($meisaiData) {
                            $kanriKbnInfo = $dao->selectKanriKbnInfoFromKintaiResultReport($meisaiFormData['hidCreateDateTime'], $meisaiData[0]['企業CD']);
                        } elseif ($ouenInData) {
                            //勤怠が存在せず、応援(入)が存在する場合
                            $kanriKbnInfo = $dao->selectKanriKbnInfoFromKintaiResultReport($meisaiFormData['hidCreateDateTime'], $ouenInData[0]['企業CD']);
                        } else {
                            //勤怠と応援(入)が存在せず、応援(出)が存在する場合
                            $kanriKbnInfo = $dao->selectKanriKbnInfoFromKintaiResultReport($meisaiFormData['hidCreateDateTime'], $ouenOutData[0]['企業CD']);
                        }
                        foreach ($kanriKbnInfo as $key => $row) {
                            if ($key === 0) {
                                $meisaiFormData['headerKanriKbnName'] = $row['管理区分名称'];
                                $meisaiFormData['headerKanriKbnList'] = $row['管理区分名称'];
                                $meisaiFormData['headerKanriKbnCode'] = $row['管理区分CD'];
                            } else {
                                $meisaiFormData['headerKanriKbnList'] .= "\n" . $row['管理区分名称'];
                                $meisaiFormData['headerKanriKbnCode'] .= ',' . $row['管理区分CD'];
                            }
                        }
                        if (count($kanriKbnInfo) > 1) {
                            $meisaiFormData['headerKanriKbnName'] .= '、その他' . strval(count($kanriKbnInfo) - 1) . '項目';
                        }
                    }
                } elseif ($meisaiFormData['searchCondition'] !== $dao::SEARCH_DATE) {
                    $meisaiFormData['headerBushoName'] = $meisaiData[0]['部署名称'];
                    if (($meisaiFormData['kanriKubunCondition'] === '0' && $meisaiFormData['kanriKubun'][0] !== $dao::DEFAULT_ALL) ||
                        ($meisaiFormData['kanriKubunCondition'] === '1' && ($meisaiFormData['kanriKubun1'] !== $dao::DEFAULT_ALL || $meisaiFormData['kanriKubun2'] !== $dao::DEFAULT_ALL || $meisaiFormData['kanriKubun3'] !== $dao::DEFAULT_ALL))) {
                        $meisaiFormData['headerKanriKbnName'] = $meisaiData[0]['管理区分名称'];
                        $meisaiFormData['headerKanriKbnList'] = $meisaiData[0]['管理区分名称'];
                        $meisaiFormData['headerKanriKbnCode'] = $meisaiData[0]['管理区分CD'];
                    }
                }

                //従業員名取得
                if ($meisaiFormData['searchCondition'] === $dao::SEARCH_DATE) {
                    if ($this->notEmpty($meisaiFormData['employeeCode'])) {
                        $meisaiFormData['headerEmployeeName'] = '（' . $employeeInfo[0]['表示用社員CD'] . '）' . $employeeInfo[0]['氏名'];
                    }
                } else {
                    if ($this->notEmpty($meisaiFormData['employeeCode'])) {
                        $meisaiFormData['headerEmployeeName'] = '（' . $employeeInfo[0]['表示用社員CD'] . '）' . $employeeInfo[0]['氏名'];
                        $employeeCodeForGetsudo = $employeeInfo[0]['社員CD'];
                    } else {
                        $employeeByTenpoInfo = $dao->selectEmployeeInfoFromKintaiResultReportByTenpo($meisaiFormData['hidCreateDateTime'], $meisaiData[0]['企業CD'], $meisaiData[0]['店舗CD1']);
                        foreach ($employeeByTenpoInfo as $key1 => $row1) {
                            foreach ($employeeInfo as $key2 => $row2) {
                                //社員CDにページ番号を付与する
                                if ($row1['社員CD'] === $row2['社員CD'] && $row1['店舗CD1'] === $row2['店舗CD1']) {
                                    $employeeList[sprintf('%09d', $row1['社員CD']) . $key2] = $row1['氏名'];
                                }
                                //従業員セレクトの選択従業員を取得
                                if ($meisaiData[0]['社員CD'] === $row2['社員CD'] && $meisaiData[0]['店舗CD1'] === $row2['店舗CD1']) {
                                    $selectedEmployeeCode = sprintf('%09d', $row2['社員CD']) . $key2;
                                    $employeeCodeForGetsudo = sprintf('%09d', $row2['社員CD']);
                                }
                            }
                        }
                    }
                }

                //対象期間の設定
                if ($meisaiFormData['searchCondition'] === $dao::SEARCH_DATE) {
                    $meisaiFormData['headerTargetDate'] = date_create($meisaiFormData['targetDateFrom'])->format('Y年m月d日') . '(' . DateTimeUtility::getWeekdayAbbr(date_create($meisaiFormData['targetDateFrom'])) . ')';
                } elseif ($meisaiFormData['searchCondition'] === $dao::SEARCH_EMPLOYEE_GETSUDO) {
                    //月度期間取得
                    $this->logger->debug('Tbr020Controller->loadView02：月度期間取得');
                    $getsudoInfo = $dao->selectGetsudoInfoFromKintaiResultReport($meisaiFormData['hidCreateDateTime'], $employeeCodeForGetsudo);
                    if (!$getsudoInfo) {
                        //取得データなしの場合
                        $resultCode = CODE_NO_RECORD;
                        $this->set(compact('resultCode', 'meisaiFormData'));
                        return;
                    }
                    $term = date_create($getsudoInfo['期間FROM'])->format('Y年m月d日') . ' ～ ' . date_create($getsudoInfo['期間TO'])->format('Y年m月d日');
                    $meisaiFormData['headerTargetDate'] = date_create($meisaiFormData['targetYm'] . '/01')->format('Y年m月') . '度　' . $term;
                } else {
                    $meisaiFormData['headerTargetDate'] = date_create($meisaiFormData['targetDateFrom'])->format('Y年m月d日') . '(' . DateTimeUtility::getWeekdayAbbr(date_create($meisaiFormData['targetDateFrom'])) . ') ～ '
                        . date_create($meisaiFormData['targetDateTo'])->format('Y年m月d日') . '(' . DateTimeUtility::getWeekdayAbbr(date_create($meisaiFormData['targetDateTo'])) . ')';
                }

                //店舗名セレクトの選択店舗を取得
                $selectedTenpoPkey = '';
                foreach ($tenpoInfo as $key => $row) {
                    if ($meisaiData) {
                        $tenpoPkey = $meisaiData[0]['店舗PKEY'];
                    } elseif ($ouenInData) {
                        //勤怠が存在せず、応援(入)が存在する場合
                        $tenpoPkey = $ouenInData[0]['店舗PKEY'];
                    } else {
                        //勤怠と応援(入)が存在せず、応援(出)が存在する場合
                        $tenpoPkey = $ouenOutData[0]['店舗PKEY'];
                    }
                    if ($tenpoPkey === sprintf('%08d', $row['企業CD']) . sprintf('%04d', $row['店舗CD1'])) {
                        $selectedTenpoPkey = sprintf('%08d', $row['企業CD']) . sprintf('%04d', $row['店舗CD1']) . $key;
                    }
                }

                //ページ数・全ページ数を取得
                $pageNumber = $meisaiFormData['pageNumber'];
                if ($meisaiFormData['searchCondition'] === $dao::SEARCH_DATE) {
                    //日付指定の場合は店舗単位
                    $totalPageNumber = $tenpoCount;
                } else {
                    //日付指定以外の場合は従業員単位
                    $totalPageNumber = $employeeCount;
                }

                //選択項目を取得
                if ($meisaiData) {
                    $meisaiFormData['headerKigyoCode'] = $meisaiData[0]['企業CD'];
                    $meisaiFormData['headerTenpoCode'] = $meisaiData[0]['店舗CD1'];
                    $meisaiFormData['headerBushoCode'] = $meisaiData[0]['部署CD'];
                    $meisaiFormData['headerTenpoName'] = $meisaiData[0]['店舗名称1'];
                    $meisaiFormData['headerBushoName'] = $meisaiData[0]['部署名称'];
                    $meisaiFormData['employeeKubunForPageMove'] = $meisaiData[0]['社員区分'];
                } elseif ($ouenInData) {
                    //勤怠が存在せず、応援(入)が存在する場合
                    $meisaiFormData['headerKigyoCode'] = $ouenInData[0]['企業CD'];
                    $meisaiFormData['headerTenpoCode'] = $ouenInData[0]['店舗CD1'];
                    $meisaiFormData['headerBushoCode'] = $ouenInData[0]['部署CD'];
                    $meisaiFormData['headerTenpoName'] = $ouenInData[0]['店舗名称1'];
                    $meisaiFormData['headerBushoName'] = $ouenInData[0]['部署名称'];
                } else {
                    //勤怠と応援(入)が存在せず、応援(出)が存在する場合
                    $meisaiFormData['headerKigyoCode'] = $ouenOutData[0]['企業CD'];
                    $meisaiFormData['headerTenpoCode'] = $ouenOutData[0]['店舗CD1'];
                    $meisaiFormData['headerBushoCode'] = $ouenOutData[0]['部署CD'];
                    $meisaiFormData['headerTenpoName'] = $ouenOutData[0]['店舗名称1'];
                    $meisaiFormData['headerBushoName'] = $ouenOutData[0]['部署名称'];
                }
                if ($meisaiFormData['searchCondition'] !== $dao::SEARCH_DATE) {
                    $meisaiFormData['headerEmployeeName'] = '（' . $meisaiData[0]['表示用社員CD'] . '）' . $meisaiData[0]['氏名'];
                }
                if ($this->notEmpty($meisaiFormData['employeeCode'])) {
                    if ($meisaiFormData['searchCondition'] === $dao::SEARCH_DATE || !$employeeList) {
                        if ($meisaiData) {
                            $meisaiFormData['headerEmployeeCode'] = $meisaiData[0]['社員CD'];
                        } elseif ($ouenInData) {
                            $meisaiFormData['headerEmployeeCode'] = $ouenInData[0]['社員CD'];
                        } else {
                            $meisaiFormData['headerEmployeeCode'] = $ouenOutData[0]['社員CD'];
                        }
                    }
                }

                //単価時間帯、カウントの名称設定
                //基本(所属)情報、応援情報(出)
                if ($meisaiData) {
                    $tankaName = [
                        '単価時間帯1名称' => $meisaiData[0]['単価時間帯1名称'],
                        '単価時間帯2名称' => $meisaiData[0]['単価時間帯2名称'],
                        '単価時間帯3名称' => $meisaiData[0]['単価時間帯3名称'],
                        '単価時間帯4名称' => $meisaiData[0]['単価時間帯4名称'],
                    ];
                    $countName = [
                        'ｶｳﾝﾄ1名称' => $meisaiData[0]['ｶｳﾝﾄ1名称'],
                        'ｶｳﾝﾄ2名称' => $meisaiData[0]['ｶｳﾝﾄ2名称'],
                        'ｶｳﾝﾄ3名称' => $meisaiData[0]['ｶｳﾝﾄ3名称'],
                        'ｶｳﾝﾄ4名称' => $meisaiData[0]['ｶｳﾝﾄ4名称'],
                        'ｶｳﾝﾄ5名称' => $meisaiData[0]['ｶｳﾝﾄ5名称'],
                    ];
                }
                //応援情報(入)
                if ($ouenInData) {
                    $tankaNameOuenIn = [
                        '単価時間帯1名称' => $ouenInData[0]['単価時間帯1名称'],
                        '単価時間帯2名称' => $ouenInData[0]['単価時間帯2名称'],
                        '単価時間帯3名称' => $ouenInData[0]['単価時間帯3名称'],
                        '単価時間帯4名称' => $ouenInData[0]['単価時間帯4名称'],
                    ];
                    if (!$meisaiData) {
                        $tankaName = $tankaNameOuenIn;
                        $countName = [
                            'ｶｳﾝﾄ1名称' => $ouenInData[0]['ｶｳﾝﾄ1名称'],
                            'ｶｳﾝﾄ2名称' => $ouenInData[0]['ｶｳﾝﾄ2名称'],
                            'ｶｳﾝﾄ3名称' => $ouenInData[0]['ｶｳﾝﾄ3名称'],
                            'ｶｳﾝﾄ4名称' => $ouenInData[0]['ｶｳﾝﾄ4名称'],
                            'ｶｳﾝﾄ5名称' => $ouenInData[0]['ｶｳﾝﾄ5名称'],
                        ];
                    }
                }
                //応援情報(出)
                if ($ouenOutData) {
                    $tankaNameOuenOut = [
                        '単価時間帯1名称' => $ouenOutData[0]['単価時間帯1名称'],
                        '単価時間帯2名称' => $ouenOutData[0]['単価時間帯2名称'],
                        '単価時間帯3名称' => $ouenOutData[0]['単価時間帯3名称'],
                        '単価時間帯4名称' => $ouenOutData[0]['単価時間帯4名称'],
                    ];
                    if (!$meisaiData && !$ouenInData) {
                        $tankaName = $tankaNameOuenOut;
                        $countName = [
                            'ｶｳﾝﾄ1名称' => $ouenOutData[0]['ｶｳﾝﾄ1名称'],
                            'ｶｳﾝﾄ2名称' => $ouenOutData[0]['ｶｳﾝﾄ2名称'],
                            'ｶｳﾝﾄ3名称' => $ouenOutData[0]['ｶｳﾝﾄ3名称'],
                            'ｶｳﾝﾄ4名称' => $ouenOutData[0]['ｶｳﾝﾄ4名称'],
                            'ｶｳﾝﾄ5名称' => $ouenOutData[0]['ｶｳﾝﾄ5名称'],
                        ];
                    }
                }

                //単価時間帯、カウントの使用数設定
                if ($meisaiData) {
                    $tankaNumber = $meisaiData[0]['単価時間帯使用数'];
                    $countNumber = $meisaiData[0]['カウント使用数'];
                } elseif ($ouenInData) {
                    //勤怠が存在せず、応援(入)が存在する場合
                    $tankaNumber = $ouenInData[0]['単価時間帯使用数'];
                    $countNumber = $ouenInData[0]['カウント使用数'];
                } else {
                    //勤怠と応援(入)が存在せず、応援(出)が存在する場合
                    $tankaNumber = $ouenOutData[0]['単価時間帯使用数'];
                    $countNumber = $ouenOutData[0]['カウント使用数'];
                }

                // 勤怠申請の表示制御設定
                if ($meisaiData) {
                    $kintaiShiftAppUseFlag = $meisaiData[0]['勤怠シフトアプリ使用フラグ'];
                } else {
                    $kintaiShiftAppUseFlag = Tbr020Dao::FLG_OFF;
                }

                //検索画面からの引継ぎ項目
                $searchCondition = $meisaiFormData['searchCondition'];
                if ($searchCondition === $dao::SEARCH_DATE) {
                    $targetDate = $meisaiFormData['targetDateFrom'];
                } elseif ($searchCondition === $dao::SEARCH_EMPLOYEE_GETSUDO) {
                    $targetDate = $meisaiFormData['targetYm'];
                } else {
                    $KintaiMasterDao = new KintaiMasterDao($this);
                    $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($meisaiFormData['headerKigyoCode'], ['0' => $meisaiFormData['headerTenpoCode']]);
                    $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $meisaiFormData['headerTenpoCode']);
                    if ($meisaiFormData['employeeKubunForPageMove'] === '0') {
                        $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
                        $getsudoFlag = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
                    } else {
                        $shimeDay = $kintaiMaster_tenpo->getByColName('締日PA');
                        $getsudoFlag = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
                    }
                    $targetDate = $this->getGetsudo($meisaiFormData['targetDateFrom'], $shimeDay, $getsudoFlag);
                }
                $meisaiDakokuDisplay = $meisaiFormData['meisaiDakokuDisplay'];
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_NO_RECORD));
                return;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbr020Controller->loadView02：データ取得失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'tenpoList', 'bushoList', 'employeeList', 'meisaiData', 'ouenInData', 'ouenOutData',
            'pageNumber', 'totalPageNumber', 'selectedTenpoPkey', 'selectedBushoPkey', 'selectedEmployeeCode', 'tankaNumber', 'countNumber', 'tankaName',
            'countName', 'tankaNameOuenIn', 'tankaNameOuenOut', 'searchCondition', 'targetDate', 'meisaiDakokuDisplay', 'fcmode', 'kintaiShiftAppUseFlag'));

        $this->logger->accessSuccess('勤怠一覧表');
    }

    /**
     * 処理前チェック処理(VIEW02)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/insertCheckView02 で呼ばれる。
     */
    public function insertCheckView02()
    {
        $this->logger->operation('処理前チェック処理(検索)');
        $this->logger->access('勤怠一覧表');
        $this->logger->debug('Tbr020Controller->insertCheckView02：処理前チェック処理(VIEW02)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData();
        $dao = new Tbr020Dao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);

        try {
            //[TMP_店舗別勤怠基本]データ取得
            $this->logger->debug('Tbr020Controller->insertCheckView02：[TMP_店舗別勤怠基本]データ取得');
            $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());
            $kintaiModifyKbn = $kintaiMaster_tenpo->getByColName('勤怠修正区分');

            if ($this->isTenpo() && $this->notEmpty($searchFormData['employeeCode'])) {
                if ($kintaiModifyKbn === '1') {
                    //[M_社員]データ取得
                    $this->logger->debug('Tbr020Controller->insertCheckView02：[M_社員]データ取得');
                    $employeeInfo = $dao->selectEmployeeInfo($this->getWorkComCode(), $searchFormData['employeeCode']);
                    if ($employeeInfo['社員区分'] === ShainMaster::SHAIN_KUBUN_SHAIN) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', '対象となる社員がいません。');
                        return;
                    }
                }
            }

            //取得成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr020Controller->insertView03：データ登録失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 登録実行処理(VIEW02)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/insertView02 で呼ばれる。
     */
    public function insertView02()
    {
        $this->logger->operation('登録実行処理(検索)');
        $this->logger->debug('Tbr020Controller->insertView02：登録実行処理(VIEW02)：' . var_export($this->request->getData(), TRUE));

        if ($this->getFCMode() === FcMode::SVR) {
            $kigyoCode = '0';
        } else {
            $kigyoCode = $this->getWorkComCode();
        }

        //・変数初期化処理
        $searchFormData = $this->request->getData()
            + [
                'createDateTime'      => date_create('now')->format('Y/m/d H:i:s'),
                'kigyoCode'           => $kigyoCode,
                'bushoUnit'           => '0',
                'kanriKubunUnit'      => '0',
                'includeAutoCreation' => '0',
                'dakokuDateDisplay'   => '0',
            ];
        $dao = new Tbr020Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
        $selectboxTenpoDao = new SelectboxTenpoDao($this);

        try {
            //店舗リスト取得
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'kigyoCode' => $searchFormData['kigyoCode']];
            $tenpoList = $selectboxTenpoDao->selectList($criteria);
            $tenpoPKeyAll = array_column($tenpoList, 'pkey');

            //[SVB_勤怠実績一覧表_検索条件]登録処理
            $this->logger->debug('Tbr020Controller->insertView02：[SVB_勤怠実績一覧表_検索条件]登録処理');
            $dao->registerKintaiResultListSearchCondition($searchFormData, $tenpoPKeyAll);

            //[L_勤怠実績一覧表_履歴ログ]登録処理
            $this->logger->debug('Tbr020Controller->insertView02：[L_勤怠実績一覧表_履歴ログ]登録処理');
            $shoriId = $this->transaction(function () use ($dao, $searchFormData) {
                return $dao->registerKintaiResultListLog($searchFormData, $dao::EXEC_SEARCH);
            }, $dao->getConnectionNo());

            //操作監視開始
            $opeMonitorDao->insertForBegin($searchFormData['createDateTime']);

            //バッチ起動
            $command = Configure::read('Aspit.path.batch.dotNet') . '\TBP020\TBP020.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            $createDateTime = $searchFormData['createDateTime'];

            //登録成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr020Controller->insertView02：データ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId', 'createDateTime'));
    }

    /**
     * 処理ステータス更新チェック処理(VIEW02)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/updateCheckView02 で呼ばれる。
     */
    public function updateCheckView02()
    {
        $this->logger->operation('処理ステータス更新チェック処理(検索)');
        $this->logger->debug('Tbr020Controller->updateCheckView02：処理ステータスチェック処理(VIEW02)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData();
        $dao = new Tbr020Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);

        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($searchFormData['batchId'])) {
                $result = $this->selectBatchStatus($searchFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tbr020Controller->updateCheckView02：バッチ起動失敗：' . $result['resultMessage']);
                    $exeStatusFlag = 'retry';
                    $resultMessage = $result['resultMessage'];
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'exeStatusFlag'));
                    return;
                }
            }

            //[L_勤怠実績一覧表_履歴ログ]より処理ステータスを取得
            $this->logger->debug('Tbr020Controller->updateCheckView02：[L_勤怠実績一覧表_履歴ログ]より処理ステータスを取得');
            $shoriStatus = $dao->selectShoriStatus($searchFormData['shoriId']);

            //データチェック
            if ($shoriStatus['処理ｽﾃｰﾀｽ'] >= 100) {
                switch ($shoriStatus['処理ｽﾃｰﾀｽ']) {
                    case 100:
                        $exeStatusFlag = 'success';
                        $resultMessage = '';
                        $fileName = $shoriStatus['ﾌｧｲﾙ名称'];
                        //操作監視終了
                        $opeMonitorDao->updateForEnd($searchFormData['hidCreateDateTime']);
                        break;
                    case 998:
                        $exeStatusFlag = 'error';
                        $resultMessage = $this->getMessage(CODE_NO_RECORD);
                        break;
                    case 999:
                        $exeStatusFlag = 'error';
                        $resultMessage = $this->getMessage(CODE_DB_ERROR);
                        break;
                }
            } else {
                $exeStatusFlag = 'process';
                $resultMessage = '';
            }
        } catch (AspitException $e) {
            //取得失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr020Controller->updateCheckView02：処理ステータス取得失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'exeStatusFlag', 'fileName'));
    }

    /**
     * 出力履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        $this->logger->operation('出力履歴レイヤ表示');
        $this->logger->debug('Tbr020Controller->loadView03：出力履歴レイヤ表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbr020Dao($this);

        try {
            //[L_勤怠実績一覧表_履歴ログ]のレコード取得
            $this->logger->debug('Tbr020Controller->loadView03：[L_勤怠実績一覧表_履歴ログ]のレコード取得');
            $searchLog = $dao->selectKintaiResultListLog($this->getFCMode());
            if ($searchLog) {
                //[L_出力履歴ログ_検索条件F]のレコード取得
                $this->logger->debug('Tbr020Controller->loadView03：[L_出力履歴ログ_検索条件F]のレコード取得');
                $searchCondition = $dao->selectKintaiResultListCondition($this->getFCMode());
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD_OUTPUT_HISTORY;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbr020Controller->loadView03：データ取得失敗：' . strval($e));
        }
        //View変数の初期化
        $this->set(compact('resultCode', 'searchLog', 'searchCondition'));
    }

    /**
     * 登録実行処理(VIEW03)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/insertView03 で呼ばれる。
     */
    public function insertView03()
    {
        $this->logger->operation('登録実行処理(出力履歴)');
        $this->logger->access('勤怠一覧表（帳票）');
        $this->logger->debug('Tbr020Controller->insertView03：登録実行処理(VIEW03)：' . var_export($this->request->getData(), TRUE));

        if ($this->getFCMode() === FcMode::SVR) {
            $kigyoCode = '0';
        } else {
            $kigyoCode = $this->getWorkComCode();
        }

        //・変数初期化処理
        $outputLogFormData = $this->request->getData()
            + [
                'createDateTime'      => date_create('now')->format('Y/m/d H:i:s'),
                'kigyoCode'           => $kigyoCode,
                'bushoUnit'           => '0',
                'kanriKubunUnit'      => '0',
                'includeAutoCreation' => '0',
                'dakokuDateDisplay'   => '0',
                'dakokuDifference'    => '1',
                'executeKubun'        => Tbr020Dao::EXEC_PREVIEW
            ];
        $dao = new Tbr020Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
        $selectboxTenpoDao = new SelectboxTenpoDao($this);

        try {
            //処理IDが未発行(再表示ではない)場合はワークとログの登録およびバッチ起動を行う
            if (!$this->notEmpty($outputLogFormData['shoriId'])) {
                //店舗リスト取得
                $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'kigyoCode' => $outputLogFormData['kigyoCode']];
                $tenpoList = $selectboxTenpoDao->selectList($criteria);
                $tenpoPKeyAll = array_column($tenpoList, 'pkey');

                //[SVB_勤怠実績一覧表_検索条件]登録処理
                $this->logger->debug('Tbr020Controller->insertView03：[SVB_勤怠実績一覧表_検索条件]登録処理');
                $dao->registerKintaiResultListSearchCondition($outputLogFormData, $tenpoPKeyAll);

                //[L_勤怠実績一覧表_履歴ログ]登録処理
                $this->logger->debug('Tbr020Controller->insertView03：[L_勤怠実績一覧表_履歴ログ]登録処理');
                $shoriId = $this->transaction(function () use ($dao, $outputLogFormData) {
                    return $dao->registerKintaiResultListLog($outputLogFormData, $outputLogFormData['executeKubun']);
                }, $dao->getConnectionNo());

                //操作監視開始
                $opeMonitorDao->insertForBegin($outputLogFormData['createDateTime']);

                //バッチ起動
                $command = Configure::read('Aspit.path.batch.dotNet') . '\TBP020\TBP020.exe ' . $shoriId;
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
                $createDateTime = $outputLogFormData['createDateTime'];
            } else {
                $shoriId = $outputLogFormData['shoriId'];
                $createDateTime = $outputLogFormData['hidCreateDateTime'];
            }
            //登録成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr020Controller->insertView03：データ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId', 'createDateTime'));
    }

    /**
     * 処理ステータス更新チェック処理(VIEW03)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/updateCheckView03 で呼ばれる。
     */
    public function updateCheckView03()
    {
        $this->logger->operation('処理ステータス更新チェック処理(出力履歴)');
        $this->logger->debug('Tbr020Controller->updateCheckView03：処理ステータスチェック処理(VIEW03)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $outputLogFormData = $this->request->getData();
        $dao = new Tbr020Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
        $isBatchErr = false;

        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($outputLogFormData['batchId'])) {
                $result = $this->selectBatchStatus($outputLogFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tbr020Controller->updateCheckView03：バッチ起動失敗：' . $result['resultMessage']);
                    $resultCode = $result['resultCode'];
                    $resultMessage = $result['resultMessage'];
                    $isRedisplay = false;
                    $isBatchErr = true;
                    //View変数の初期化
                    $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
                    return;
                }
            }

            //[L_勤怠実績一覧表_履歴ログ]より処理ステータスを取得
            $this->logger->debug('Tbr020Controller->updateCheckView03：[L_勤怠実績一覧表_履歴ログ]より処理ステータスを取得');
            $shoriStatus = $dao->selectShoriStatus($outputLogFormData['shoriId']);

            // 処理IDが100未満の場合は再表示
            if ($shoriStatus['処理ｽﾃｰﾀｽ'] < 100) {
                $isRedisplay = true;
            } else {
                //操作監視終了
                $opeMonitorDao->updateForEnd($outputLogFormData['hidCreateDateTime']);
                $isRedisplay = false;
            }

            //取得成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //取得失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr020Controller->updateCheckView03：処理ステータス取得失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/download-file で呼ばれる。
     */
    public function downloadFile()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tbr020Controller->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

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
            $this->logger->accessSuccess('勤怠一覧表（帳票）');
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => $fileName]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (Exception $e) {
            $this->logger->error('Tbr020Controller->download：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 登録実行処理(帳票出力)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr020/insertReport で呼ばれる。
     */
    public function insertReport()
    {
        $this->logger->operation('登録実行処理(帳票出力)');
        $this->logger->access('勤怠一覧表（帳票）');
        $this->logger->debug('Tbr020Controller->insertReport：登録実行処理(帳票出力)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData() + [
                'createDateTime'      => $this->request->getData('hidCreateDateTime'),
                'kigyoCode'           => $this->getWorkComCode(),
                'bushoUnit'           => '0',
                'kanriKubunUnit'      => '0',
                'includeAutoCreation' => '0',
                'dakokuDateDisplay'   => '0',
            ];
        $dao = new Tbr020Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
        $createDateTime = $searchFormData['createDateTime'];

        try {
            if ($searchFormData['programId'] !== 'tbr020') {
                //勤怠一覧表以外からの場合は作成日時を取得
                $searchFormData['createDateTime'] = date_create('now')->format('Y/m/d H:i:s');
                $createDateTime = $searchFormData['createDateTime'];

                //[SVB_勤怠実績一覧表_検索条件]登録処理
                $this->logger->debug('Tbr020Controller->insertReport：[SVB_勤怠実績一覧表_検索条件]登録処理');
                $dao->registerKintaiResultListSearchConditionForReport($searchFormData);
            }

            if ($searchFormData['programId'] === 'tbr020') {
                $execKubun = $dao::EXEC_OUTPUT;
            } else {
                $execKubun = $dao::EXEC_OUTPUT_TBF050;
            }
            //[L_勤怠実績一覧表_履歴ログ]登録処理
            $this->logger->debug('Tbr020Controller->insertReport：[L_勤怠実績一覧表_履歴ログ]登録処理');
            $shoriId = $this->transaction(function () use ($dao, $searchFormData, $execKubun) {
                return $dao->registerKintaiResultListLog($searchFormData, $execKubun);
            }, $dao->getConnectionNo());

            //操作監視開始
            if ($searchFormData['programId'] !== 'tbr020') {
                $opeMonitorDao->insertForBegin($createDateTime);
            }

            //バッチ起動
            $command = Configure::read('Aspit.path.batch.dotNet') . '\TBP020\TBP020.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];

            //登録成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr020Controller->insertReport：データ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId', 'createDateTime'));
    }

    /**
     * 指定した店舗の[TMP_店舗別勤怠基本]の返却。
     *
     * @param array  $kintaiMasterList
     * @param string $tenpoCode
     * @return KintaiMaster
     */
    private function getKintaiMaster_tenpo(array $kintaiMasterList, string $tenpoCode): KintaiMaster
    {
        return $kintaiMasterList[$tenpoCode];
    }

    /**
     * 制限ログオンの利用するかどうかの判断
     *
     * @return bool 制限ログオンを利用する場合はTrue
     */
    private function isRestrictedLogonRequest(): bool
    {
        if ($this->request->getQuery('restrictedLogonRequest') === '1' || $this->request->getData('restrictedLogonRequest') === '1') {
            //「restrictedLogonRequest=1」が指定された場合、制限ログオンとして扱う
            return true;
        } else {
            return false;
        }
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
