<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\Food\Kintai\KintaiCommonResult;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf010Dao;
use Cake\Core\Configure;

/**
 * 「応援入力」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf010/ と対応。
 *
 * @category Controller
 * @version  Rev 18.2.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村み
 * @version  Rev 20.4.8   No.113 応援用部署セレクト修正（s-1050） メソッドの実装箇所移動 by 吉村
 * @version  Rev 20.4.10  No.113 店舗ログオン時応援先店舗に紐付く部署が表示されるようにする改修 店舗ログオンかつ入力店舗が応援先の場合、エラーになる不具合解消 by 力久
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 22.7.7  V2A9-301 iOS15・iPadOS15対応(s-1139) by中間
 * @version  Rev 24.7.31  V2A9-856 iOS17・Android13対応（s-1248）by 高栁
 * @version  Rev 24.8.8   V2A9-1102 勤怠共通tmpテーブル作成時リトライ処理見直し by 松本
 * @version  Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
 * @version  Rev 25.4.28  V2A9-1105_スマートフォン_タブレットのandroid14対応（s-1366） by メーダーヴィ
 */
class Tbf010Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '25.4.28';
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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf010/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('初期表示');
        $this->logger->debug('応援入力画面初期表示');
        $this->logger->debug('Tbf010Controller->index：検索画面');
        try {
            //業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(2001, 0);

            //変数初期化処理
            $now = date_create('now')->format(DateTimeUtility::DATE);
            $searchFormData = [
                'minYear'            => date_create($now)->modify('-2 year')->format('Y'),
                'maxYear'            => date_create($now)->modify('+1 year')->format('Y'),
                'targetDate'         => $now,
                'pageLimit'          => self::PAGE_LIMIT_DEFAULT,
                'showErrorDataRadio' => FALSE,
                'fcMode'             => $this->getFCMode(),
                'kigyoCode'          => '',
                'showErrorDataOnly'  => FALSE,
            ];
            $dao = new Tbf010Dao($this);
            $retryMaxCount = Configure::read('Aspit.inner.retry.kickExeKintai2Batch.maxCount');

            //必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if ($this->getFCMode() === FcMode::FC_SEE) {
                //企業リストの存在チェック
                if (!$dao->selectExistKigyoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                    return;
                }
            }
            //店舗リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //部署リストの存在チェック
            if (!$dao->selectExistBushoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '部署'));
                return;
            }
            //[M_勤怠基本]の存在チェック
            $existKintaiMaster = $dao->selectExistKintaiMaster($this->getWorkComCode());
            if (!$existKintaiMaster) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
                return;
            }
            try {
                $tmpKintaiMaster = $dao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
                $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());
            } catch (AspitException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $e->getMessage());
                return;
            }
            //全ての店舗で部署管理単位が企業単位で管理か否かを求める
            $isOnlyKigyoBusho = $dao->selectIsOnlyKigyoBusho($criteria);
            if (!$isOnlyKigyoBusho) {
                //全ての店舗で部署管理単位が店舗単位の場合、「応援先部署不明エラーデータ」ラジオボタンを表示する
                $searchFormData['showErrorDataRadio'] = TRUE;
            }

            //WEB修正区分を取得する
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                //店舗ログオンの場合、[M_勤怠基本].[WEB修正区分]を取得する
                $searchFormData['webModifyKubun'] = $kintaiMaster_tenpo->getByColName('WEB修正区分');
            } else {
                //それ以外の場合、常に0とする
                $searchFormData['webModifyKubun'] = '0';
            }

            //日付の初期値を取得する（※日付切替区分対応）
            $dateSwitchingTime = $kintaiMaster_tenpo->getByColName('日付切替時刻');
            $dateSwitchingKubun = $kintaiMaster_tenpo->getByColName('日付切替区分');
            if ($dateSwitchingTime !== '00:00') {
                $time = date_create('now')->format('H:i');
                if ($dateSwitchingKubun === '0') {
                    if ($time < $dateSwitchingTime) {
                        $searchFormData['targetDate'] = date_create($searchFormData['targetDate'])->modify('-1 day')->format(DateTimeUtility::DATE);
                    }
                } else {
                    if ($time >= $dateSwitchingTime) {
                        $searchFormData['targetDate'] = date_create($searchFormData['targetDate'])->modify('+1 day')->format(DateTimeUtility::DATE);
                    }
                }
            }
            $searchFormData['targetDateFrom'] = $searchFormData['targetDate'];
            $searchFormData['targetDateTo'] = $searchFormData['targetDate'];

            //月度を取得
            $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
            $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
            $searchFormData['targetGetsudo'] = $this->getGetsudo($searchFormData['targetDate'], $shimeDay, $getsudoFlg);

            //画面遷移関連
            $initializeSearchFlag = false; //初期表示時に検索するかどうか
            $searchFormData['returnToTBF080'] = FALSE;
            $requestData = $this->request->getData() + [
                    'isReturnToThis' => 0, //戻る遷移かどうか
                    'moveFrom'       => '', //遷移元プログラムID
                    'criteriaJson'   => '', //戻る遷移用の情報
                ];
            if (!$requestData['isReturnToThis']) {
                switch ($requestData['moveFrom']) {
                    case 'pageMoveTBF080':
                        //勤怠締により遷移
                        $initializeSearchFlag = true;
                        $searchFormData['returnToTBF080'] = TRUE;
                        $searchFormData['criteriaJson'] = $requestData['criteriaJson'];
                        //勤怠締の検索条件を引き継ぐ
                        $searchFormData['targetDateFrom'] = $requestData['targetDateFrom'];
                        $searchFormData['targetDateTo'] = $requestData['targetDateTo'];
                        $searchFormData['kigyoCode'] = $requestData['kigyoCode'];
                        //締処理のエラー確認のための遷移なので、「エラーデータのみ表示」をチェックする
                        $searchFormData['showErrorDataOnly'] = TRUE;
                        //勤怠締への「戻る」遷移の為のURL
                        $searchFormData['returnToTBF080Url'] = '/food/kintai/tbf080';
                        if ($searchFormData['fcMode'] !== FcMode::NORMAL) {
                            $searchFormData['returnToTBF080Url'] .= '?fcmode=' . $searchFormData['fcMode'];
                        }
                        if ($this->isPopupRequest()) {
                            if ($searchFormData['fcMode'] === FcMode::NORMAL) {
                                $searchFormData['returnToTBF080Url'] .= '?popup=1';
                            } else {
                                $searchFormData['returnToTBF080Url'] .= '&popup=1';
                            }
                        }
                        break;
                    default:
                        //データ引継なし
                        break;
                }
            }

            //画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tbf010', 'loadView02');
            $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tbf010', 'loadView03');
            $this->addJsUrlParameter('URL_GET_OUEN_JSON_DATA', 'tbf010', 'getOuenJsonData');
            $this->addJsUrlParameter('URL_GET_OUEN_TRAFFIC_COST', 'tbf010', 'getOuenTrafficCost');
            $this->addJsUrlParameter('URL_INSERT', 'tbf010', 'insert');
            $this->addJsUrlParameter('URL_WAIT_KINTAI_COMMON_BATCH', 'tbf010', 'waitKintaiCommonBatch');
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);
            $this->addJsNumberParameter('RETRY_MAX_COUNT', in_array($retryMaxCount, range(0, 10), true) ? $retryMaxCount : 3);
            $this->addJsBoolParameter('INITIALIZE_SEARCH_FLAG', $initializeSearchFlag);

            //画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tbf010Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf010/loadView02 で呼ばれる。
     * @throws AspitException
     */
    public function loadView02()
    {
        $this->logger->operation('検索実行');
        $this->logger->debug('明細表示処理');
        $this->logger->debug('Tbf010Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'targetGetsudoPrev' => date_create($this->request->getData()['targetGetsudo'] . '/01')->modify('-1 month')->format('Y/m'),
                'targetGetsudoNext' => date_create($this->request->getData()['targetGetsudo'] . '/01')->modify('+1 month')->format('Y/m'),
                'createDateTime'    => '',
                'tenpoCode'         => '0',
                'kintaiShimeDay'    => '',
                'kintaiShimeDayPA'  => '',
                'kintaiModifyKubun' => '',
                'baseDate'          => $this->getBaseDate(),
                'isMeisai'          => TRUE,  //明細表示処理 or 応援設定レイヤ表示処理を判断
            ];
        //企業CDを取得する
        if (!array_key_exists('kigyoCode', $meisaiFormData)) {
            $meisaiFormData['kigyoCode'] = $this->getWorkComCode();
        }
        //店舗CDを取得する
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオンの場合、ログオン店舗CDをセット
            $meisaiFormData['tenpoCode'] = $this->getWorkBrcCode();
            $meisaiFormData['tenpoPkey'] = '';
        } else {
            if ($meisaiFormData['tenpoPkey'] !== '0') {
                //店舗が選択されていれば、セット
                $meisaiFormData['tenpoCode'] = substr($meisaiFormData['tenpoPkey'], -4);
            }
        }
        if (!array_key_exists('errorData', $meisaiFormData)) {
            //「応援先部署不明エラーデータ」ラジオボタンが非表示の場合
            $meisaiFormData['errorData'] = '';
        }
        $dao = new Tbf010Dao($this);
        $pagingData = new PagingItem();

        try {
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
            $KintaiMasterDao->selectTmpKintaiMaster($meisaiFormData['kigyoCode'], $tenpoCodeList);
            if ($meisaiFormData['showErrorDataOnly'] === Tbf010Dao::SHOW_ERROR_DATA_ONLY_CHECKED) {
                //エラーデータのみ表示の場合、勤怠締日を取得する
                $meisaiFormData['kintaiShimeDay'] = '1900/01/01';
                $meisaiFormData['kintaiShimeDayPA'] = '1900/01/01';
                //[TMP_店舗別勤怠基本]のリスト取得
                $tenpoList[] = $meisaiFormData['tenpoCode'];
                $tenpoList[] = $this->getWorkBrcCode();
                $KintaiMasterDao = new KintaiMasterDao($this);
                $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($meisaiFormData['kigyoCode'], $tenpoList);
                $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $meisaiFormData['tenpoCode']);
                try {
                    //[B_勤怠実績締F].[締年月度]を取得する
                    $shimeNenGetsudo = $dao->selectShimeNenGetsudo($meisaiFormData['kigyoCode'], $meisaiFormData['tenpoCode'], Tbf010Dao::SHAIN_KUBUN_SHAIN);
                    //勤怠締日を取得する
                    $kintaiBaseMasterData['締日'] = $kintaiMaster_tenpo->getByColName('締日');
                    $kintaiBaseMasterData['月度ﾌﾗｸﾞ'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
                    $meisaiFormData['kintaiShimeDay'] = $this->getGetsudoDate($shimeNenGetsudo, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'])['to'];
                } catch (AspitNoRecordException $e) {
                }
                try {
                    //[B_勤怠実績締F].[締年月度PA]を取得する
                    $shimeNenGetsudoPA = $dao->selectShimeNenGetsudo($meisaiFormData['kigyoCode'], $meisaiFormData['tenpoCode'], Tbf010Dao::SHAIN_KUBUN_PA);
                    //勤怠締日PAを取得する
                    $kintaiBaseMasterData['締日PA'] = $kintaiMaster_tenpo->getByColName('締日PA');
                    $kintaiBaseMasterData['月度ﾌﾗｸﾞPA'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
                    $meisaiFormData['kintaiShimeDayPA'] = $this->getGetsudoDate($shimeNenGetsudoPA, $kintaiBaseMasterData['締日PA'], $kintaiBaseMasterData['月度ﾌﾗｸﾞPA'])['to'];
                } catch (AspitNoRecordException $e) {
                }
            }
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                try {
                    //[TMP_店舗別勤怠基本]のリスト取得
                    $KintaiMasterDao = new KintaiMasterDao($this);
                    $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
                    //[M_勤怠基本].[勤怠修正区分]を取得する
                    $meisaiFormData['kintaiModifyKubun'] = $dao->selectKintaiModifyKubun($this->getWorkComCode(), $this->getWorkBrcCode());
                } catch (AspitNoRecordException $e) {
                    $meisaiFormData['kintaiModifyKubun'] = KintaiMaster::KINTAI_MODIFY_KUBUN_MODIFIABLE;
                }
            }
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
                $firstFlag = TRUE;
                //アクセスログの出力
                $this->logger->access('応援入力');
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
                $firstFlag = FALSE;
            }
            //応援データリストを取得する
            $this->logger->debug('Tbf010Controller->loadView02：応援データリストを取得する');
            $pagingData = $dao->selectOuenPagingItem($meisaiFormData, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
                if ($firstFlag) {
                    //データ取得成功時アクセスログの出力
                    $this->logger->accessSuccess('応援入力');
                }
                $tempPagingData = $pagingData->data;
                foreach ($tempPagingData as &$row) {
                    if ($row['時間表示方法'] === KintaiMaster::TIME_DISPLAY_METHOD_TEN) {
                        //10進表示
                        $row['応援時間'] = number_format((float)$row['応援時間'], 2);
                    } else {
                        //60進表示
                        $row['応援時間'] = DateTimeUtility::convertHourValueToHHMM($row['応援時間']);
                    }
                }
                $pagingData->data = $tempPagingData;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData'));
    }

    /**
     * 応援設定レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf010/loadView03 で呼ばれる。
     * @throws AspitException
     */
    public function loadView03()
    {
        $this->logger->operation('応援設定レイヤ表示');
        $this->logger->debug('Tbf010Controller->loadView03：応援設定レイヤ表示処理');

        //変数初期化処理
        $requestData = $this->request->getData()
            + [
                'baseDate' => $this->getBaseDate(),
                'isMeisai' => FALSE,  //明細表示処理 or 応援設定レイヤ表示処理 を判断
            ];

        //企業CDを取得する
        if (!array_key_exists('kigyoCode', $requestData)) {
            $requestData['kigyoCode'] = $this->getWorkComCode();
        }
        $dao = new Tbf010Dao($this);
        $resultMessage = '';
        $ouenDataList = [];
        $isEditable = TRUE;

        //[TMP_店舗別勤怠基本]のリスト取得
        $KintaiMasterDao = new KintaiMasterDao($this);
        //TODO:ジーログオンでも自企業CDでよいのかどうか
        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
        $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());

        //新規登録 or 更新 を判断
        $isNewInsert = FALSE;
        if (!array_key_exists('update', $requestData)) {
            //リクエストデータに「update」が存在しなければ、新規登録とする
            $isNewInsert = TRUE;
            //対象年月を取得する
            if ($requestData['searchConditions'] === Tbf010Dao::TARGET_PERIOD_GETSUDO) {
                //検索条件：月度
                $requestData['targetNengetsu'] = $requestData['targetGetsudo'];
            } else {
                //検索条件：日付
                if ($requestData['employee'] === Tbf010Dao::SHAIN_KUBUN_PA) {
                    $shimeDay = $kintaiMaster_tenpo->getByColName('締日PA');
                    $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
                } else {
                    $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
                    $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
                }
                $requestData['targetNengetsu'] = $this->getGetsudo($requestData['targetDate'], $shimeDay, $getsudoFlg);
            }
            $requestData['targetGetsudoPrev'] = date_create($requestData['targetNengetsu'] . '/01')->modify('-1 month')->format('Y/m');
            $requestData['targetGetsudoNext'] = date_create($requestData['targetNengetsu'] . '/01')->modify('+1 month')->format('Y/m');
            try {
                //検索条件から対象となる年月日リストを取得する
                $targetDateList = $dao->selectTargetDateList($requestData);
                if (!$targetDateList) {
                    $resultMessage = '指定された期間は勤怠データがありません。';
                } else {
                    //レイヤ初期表示時に最初に表示する直近の対象日を取得する
                    $tmp = array_keys($targetDateList);
                    $recentlyTargetDate = end($tmp);
                    try {
                        //TODO:ジーログオンでも自企業CDでよいのかどうか
                        //[M_勤怠基本].[勤怠修正区分]を取得する
                        $kintaiModifyKubun = $dao->selectKintaiModifyKubun($this->getWorkComCode(), $this->getWorkBrcCode());
                    } catch (AspitNoRecordException $e) {
                        $kintaiModifyKubun = KintaiMaster::KINTAI_MODIFY_KUBUN_MODIFIABLE;
                    }
                    //レイヤ初期表示時の年月日から応援元店舗リストを取得する
                    $tmpOuenMotoTenpoList = $dao->selectOuenMotoTenpoList_ForLoad($requestData['kigyoCode'], $recentlyTargetDate, $requestData['fcMode'], $requestData['inputTenpo']);
                    if ($tmpOuenMotoTenpoList) {
                        //セレクトボックス用に応援元店舗を編集
                        $ouenMotoTenpoList = array_combine(array_column($tmpOuenMotoTenpoList, '店舗CD'), array_column($tmpOuenMotoTenpoList, '店舗名称'));
                        //レイヤ初期表示時に最初に表示する応援元店舗情報を取得する
                        $initializeOuenMotoTenpoInfo = $tmpOuenMotoTenpoList[0];
                        //従業員リストを取得する
                        $employeeList = $dao->selectEmployeeList_ForLoad($recentlyTargetDate, $requestData['employee'], $requestData['fcMode'], $kintaiModifyKubun, $requestData['inputTenpo'], $initializeOuenMotoTenpoInfo);//応援可能な従業員の存在チェックを行う
                        if (count($employeeList) === 0) {
                            $resultMessage = '応援可能な従業員が存在しません。';
                        } else {
                            //先頭の従業員を取得する
                            $tmp = array_keys($employeeList);
                            $topEmployee = reset($tmp);

                            $requestData['nengappi'] = $recentlyTargetDate;
                            $requestData['shainCode'] = (string)$topEmployee;
                        }
                    } else {
                        $resultMessage = '応援可能な店舗が存在しません。';
                    }
                }
            } catch (AspitException $e) {
                $resultMessage = $e->getMessage();
            }
        } else {
            //更新の場合、$requestData['shainKubun']を$requestData['employee']とする（※新規登録時と合わせるため）
            $requestData['employee'] = $requestData['shainKubun'];
            $requestData['targetDate'] = $requestData['nengappi'];
            //月度開始日・月度終了日を取得する
            $KintaiMasterDao = new KintaiMasterDao($this);
            $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($requestData['kigyoCode'], ['0' => $requestData['ouenMotoTenpo']]);
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $requestData['ouenMotoTenpo']);

            if ($requestData['shainKubun'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
                $requestData['shainFlag'] = '0';
                $kintaiBaseMasterData['締日'] = $kintaiMaster_tenpo->getByColName('締日');
                $kintaiBaseMasterData['月度ﾌﾗｸﾞ'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
                $getsudo = $this->getGetsudo($requestData['targetDate'], $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
            } else {
                $requestData['shainFlag'] = '1';
                $kintaiBaseMasterData['締日PA'] = $kintaiMaster_tenpo->getByColName('締日PA');
                $kintaiBaseMasterData['月度ﾌﾗｸﾞPA'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
                $getsudo = $this->getGetsudo($requestData['targetDate'], $kintaiBaseMasterData['締日PA'], $kintaiBaseMasterData['月度ﾌﾗｸﾞPA']);
            }
            //勤怠締日を取得する
            $kintaiShimeDay = '1900/01/01';
            if ($requestData['shainKubun'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
                try {
                    //[B_勤怠実績締F].[締年月度]を取得する
                    $shimeNenGetsudo = $dao->selectShimeNenGetsudo($requestData['kigyoCode'], $requestData['ouenMotoTenpo'], Tbf010Dao::SHAIN_KUBUN_SHAIN);
                    $kintaiShimeDay = $this->getGetsudoDate($shimeNenGetsudo, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'])['to'];
                } catch (AspitNoRecordException $e) {
                    $shimeNenGetsudo = FALSE;
                }
            } else {
                try {
                    //[B_勤怠実績締F].[締年月度PA]を取得する
                    $shimeNenGetsudo = $dao->selectShimeNenGetsudo($requestData['kigyoCode'], $requestData['ouenMotoTenpo'], Tbf010Dao::SHAIN_KUBUN_PA);
                    $kintaiShimeDay = $this->getGetsudoDate($shimeNenGetsudo, $kintaiBaseMasterData['締日PA'], $kintaiBaseMasterData['月度ﾌﾗｸﾞPA'])['to'];
                } catch (AspitNoRecordException $e) {
                    $shimeNenGetsudo = FALSE;
                }
            }
            //勤怠締チェック
            if ($shimeNenGetsudo) {
                if ($kintaiShimeDay >= $requestData['targetDate']) {
                    $isEditable = FALSE;
                }
            }
            if ($isEditable) {
                if ($this->getAspitSession()->workUserType() === UserType::TENPO || $this->getAspitSession()->workUserType() === UserType::HONBU) {
                    //勤怠入力制御マスタチェック
                    try {
                        //[M_勤怠ｺﾝﾄﾛｰﾙ]を取得する
                        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                            //店舗ログオンの場合
                            $kintaiControlMaster = $dao->selectKintaiControlMaster($requestData['kigyoCode'], $requestData['ouenMotoTenpo'], $requestData['shainFlag']);
                        } else {
                            //本部ログオンの場合(※企業設定は参照しない)
                            $kintaiControlMaster = $dao->selectKintaiControlMaster($requestData['kigyoCode'], $this->getWorkBrcCode(), $requestData['shainFlag']);
                        }
                        //本部ログオン かつ 企業設定 の場合、参照しない
                        if ($this->getAspitSession()->workUserType() !== UserType::HONBU || $kintaiControlMaster['店舗CD'] !== '0') {
                            switch ($kintaiControlMaster['区分']) {
                                case '1':
                                    //日数指定
                                    $shimeEndDay = date_create('now')->modify('-' . $kintaiControlMaster['日数'] . ' day')->format(DateTimeUtility::DATE);
                                    if ($shimeEndDay >= $requestData['targetDate']) {
                                        $isEditable = FALSE;
                                    }
                                    break;
                                case '2':
                                    //日付指定
                                    if ($kintaiControlMaster['日付'] >= $requestData['targetDate']) {
                                        $isEditable = FALSE;
                                    }
                                    break;
                            }
                        }
                    } catch (AspitNoRecordException $e) {
                        //[M_勤怠ｺﾝﾄﾛｰﾙ]にレコードがないため、勤怠入力制御なし
                    }
                }
            }
            if ($isEditable) {
                //WEB修正区分チェック
                if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                    $webModifyKubun = $kintaiMaster_tenpo->getByColName('WEB修正区分');
                    switch ($webModifyKubun) {
                        case KintaiMaster::WEB_MODIFY_KUBUN_MODIFIABLE_PA:
                            //P/Aのみ修正可
                            if ($requestData['shainKubun'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
                                $isEditable = FALSE;
                                $this->logger->debug('WEB修正区分：' . $webModifyKubun);
                            }
                            break;
                        case KintaiMaster::WEB_MODIFY_KUBUN_UNMODIFIABLE_ALL:
                            //全員修正不可
                            $isEditable = FALSE;
                            $this->logger->debug('WEB修正区分：' . $webModifyKubun);
                            break;
                    }
                }
            }
            if ($isEditable) {
                //勤怠確認区分チェック
                if ((int)($kintaiMaster_tenpo->getByColName('勤怠確認区分')) > 0) {
                    try {
                        $confirmDate = $dao->selectConfirmDate($requestData, $getsudo);
                        if ($confirmDate !== NULL) {
                            $isEditable = FALSE;
                        }
                    } catch (AspitNoRecordException $e) {
                        //[B_勤怠実績確認F]にレコードがないため、勤怠入力制御なし
                    }
                }
            }
        }

        if ($resultMessage === '') {
            try {
                //勤怠データを取得する
                $this->logger->debug('Tbf010Controller->loadView03：勤怠データを取得する');
                //[TMP_店舗別勤怠基本]のリスト取得
                if ($requestData['isMeisai']) {
                    $tenpoList[] = $requestData['tenpoCode'];
                } else {
                    $tenpoList[] = $this->getWorkBrcCode();
                }
                $KintaiMasterDao = new KintaiMasterDao($this);
                $KintaiMasterDao->selectTmpKintaiMaster($requestData['kigyoCode'], $tenpoList);
                $kintaiData = $dao->selectKintaiData($requestData['kigyoCode'], $requestData['shainCode'], $requestData['nengappi']);
                //自店交通費のカンマフォーマット
                $kintaiData['自店交通費'] = number_format((int)$kintaiData['自店交通費'], 0);
                //[TMP_店舗別勤怠基本]のリスト取得
                $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($requestData['kigyoCode'], ['0' => $kintaiData['応援元店舗コード']]);
                //[M_勤怠基本]を取得する
                $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $kintaiData['応援元店舗コード']);
                try {
                    //[M_勤怠基本].[勤怠修正区分]を取得する
                    $kintaiBaseMasterData['カウント使用数'] = $dao->selectMaxCount($requestData['kigyoCode']);
                } catch (AspitNoRecordException $e) {
                    $kintaiBaseMasterData['カウント使用数'] = '0';
                }
                $countName = $dao->selectCountName($requestData['kigyoCode']);
                for ($i = 1; $i <= (int)$kintaiBaseMasterData['カウント使用数']; $i++) {
                    if (count($countName) === 1) {
                        $kintaiBaseMasterData['ｶｳﾝﾄ' . $i . '名称'] = $countName[0]['ｶｳﾝﾄ' . $i . '名称'];
                    } else {
                        $kintaiBaseMasterData['ｶｳﾝﾄ' . $i . '名称'] = 'カウント' . $i;
                    }
                }
                $kintaiBaseMasterData['応援時間まるめ適用区分'] = $kintaiMaster_tenpo->getByColName('応援時間まるめ適用区分');
                if ($requestData['employee'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
                    $kintaiOuenKubun = $kintaiMaster_tenpo->getByColName('勤怠応援区分');
                } else {
                    $kintaiOuenKubun = $kintaiMaster_tenpo->getByColName('勤怠応援区分PA');
                }
                if ($kintaiBaseMasterData['応援時間まるめ適用区分'] === KintaiMaster::OUEN_ROUND_KUBUN_REST && $kintaiOuenKubun === KintaiMaster::KINTAI_OUEN_KUBUN_KINTAI_REST) {
                    //休憩まるめ適用 かつ 全休憩の場合
                    $kintaiBaseMasterData['出勤時間'] = $kintaiMaster_tenpo->getByColName('休憩時間まるめ分');
                    $kintaiBaseMasterData['退勤時間'] = $kintaiMaster_tenpo->getByColName('休憩時間まるめ分');
                } else {
                    //出退勤まるめ適用の場合
                    $kintaiBaseMasterData['出勤時間'] = $kintaiMaster_tenpo->getByColName('出勤時間まるめ分');
                    $kintaiBaseMasterData['退勤時間'] = $kintaiMaster_tenpo->getByColName('退勤時間まるめ分');
                }
                $kintaiBaseMasterData['交通費加算区分'] = $kintaiMaster_tenpo->getByColName('交通費加算区分');
                //応援データリストを取得する
                $this->logger->debug('Tbf010Controller->loadView03：応援データリストを取得する');
                $ouenDataList = $dao->selectOuenDataList($requestData);
                foreach ($ouenDataList as &$ouenData) {
                    //応援交通費のカンマフォーマット
                    $ouenData['表示用応援交通費'] = number_format((int)$ouenData['応援交通費'], 0);
                    $ouenData['応援交通費'] = (int)$ouenData['応援交通費'];
                }
                if ($this->getAspitSession()->workUserType() !== UserType::TENPO || $requestData['inputTenpo'] === Tbf010Dao::INPUT_TENPO_OUEN_MOTO) {
                    //応援先店舗リストを取得する
                    $this->logger->debug('Tbf010Controller->loadView03：応援先店舗リストを取得する');
                    if ($kintaiData['応援区分'] === ShainMaster::OUEN_KUBUN_POSSIBLE) {
                        //応援区分：有
                        $ouenSakiTenpoList = $dao->selectOuenSakiTenpoList($requestData['kigyoCode'], $kintaiData['社員CD'], $requestData['fcMode'], $this->getBaseDate(), $requestData['nengappi']);
                        if (!array_key_exists((int)$kintaiData['応援元店舗コード'], $ouenSakiTenpoList)) {
                            //所属店舗がリストに存在しない場合、追加する
                            $ouenSakiTenpoList = $ouenSakiTenpoList + [(int)$kintaiData['応援元店舗コード'] => $kintaiData['応援元店舗名']];
                        }
                        foreach ($ouenDataList as &$ouenData) {
                            if (!array_key_exists((int)$ouenData['応援先店舗コード'], $ouenSakiTenpoList)) {
                                //応援データの応援先店舗がリストに存在しない場合、追加する
                                $ouenSakiTenpoList = $ouenSakiTenpoList + [(int)$ouenData['応援先店舗コード'] => $ouenData['応援先店舗名']];
                            }
                        }
                    } else {
                        //応援区分：無
                        //所属店舗のみ
                        $ouenSakiTenpoList = [(int)$kintaiData['応援元店舗コード'] => $kintaiData['応援元店舗名']];
                    }
                } else {
                    $ouenSakiTenpoList = [];
                }
            } catch (AspitException $e) {
                $resultMessage = $e->getMessage();
            }
        }

        //View変数の初期化
        $this->set(compact('ouenDataList', 'kintaiData', 'isNewInsert', 'kintaiBaseMasterData', 'targetDateList', 'employeeList', 'requestData', 'ouenSakiTenpoList', 'resultMessage', 'isEditable', 'ouenMotoTenpoList'));
    }

    /**
     * 応援設定レイヤのJsonデータ取得処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf010/getOuenJsonData で呼ばれる。
     * @throws AspitException
     */
    public function getOuenJsonData()
    {
        $this->logger->operation('応援設定レイヤのJsonデータ取得');
        $this->logger->debug('Tbf010Controller->getOuenJsonData：応援設定レイヤのJsonデータ取得処理');

        //変数初期化処理
        $requestData = $this->request->getData()
            + [
                'baseDate' => $this->getBaseDate(),
                'isMeisai' => FALSE,  //明細表示処理 or 応援設定レイヤ表示処理 を判断
            ];
        $dao = new Tbf010Dao($this);
        $resultMessage = '';

        try {
            if (!array_key_exists('ouenMotoTenpoList', $requestData)) {
                //リクエストデータに応援元店舗が存在しない場合
                //応援元店舗リストを取得する
                $ouenMotoTenpoRows = $dao->selectOuenMotoTenpoList($requestData['kigyoCode'], $requestData['targetDate'], $requestData['fcMode'], $requestData['inputTenpo']);
                $tmp = array_keys($ouenMotoTenpoRows);
                $ouenMotoTenpoCode = reset($tmp);
                $ouenMotoTenpoList = [];
                foreach ($ouenMotoTenpoRows as $key => $value) {
                    $item = [
                        'code' => $key,
                        'name' => $value,
                    ];
                    $ouenMotoTenpoList[] = $item;
                }
            } else {
                $ouenMotoTenpoList = [];
                $ouenMotoTenpoCode = $requestData['ouenMotoTenpoList'];
            }
            if (!array_key_exists('employee', $requestData)) {
                //リクエストデータに従業員が存在しない場合
                try {
                    //[TMP_店舗別勤怠基本]のリスト取得
                    $KintaiMasterDao = new KintaiMasterDao($this);
                    $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
                    //[M_勤怠基本].[勤怠修正区分]を取得する
                    $kintaiModifyKubun = $dao->selectKintaiModifyKubun($this->getWorkComCode(), $this->getWorkBrcCode());
                } catch (AspitNoRecordException $e) {
                    $kintaiModifyKubun = KintaiMaster::KINTAI_MODIFY_KUBUN_MODIFIABLE;
                }
                //従業員リストを取得する
                $selectTenpoInfo = ['企業CD' => $requestData['kigyoCode'],
                                    '店舗CD' => $ouenMotoTenpoCode];
                $employeeRows = $dao->selectEmployeeList_ForLoad($requestData['targetDate'], $requestData['employeeKubun'], $requestData['fcMode'], $kintaiModifyKubun, $requestData['inputTenpo'], $selectTenpoInfo);
                $employeeRows_keys = array_keys($employeeRows);
                //先頭の従業員を取得する
                $topEmployee = reset($employeeRows_keys);
                $requestData['shainCode'] = (string)$topEmployee;
                $employeeList = [];
                foreach ($employeeRows as $key => $value) {
                    $item = [
                        'code' => $key,
                        'name' => $value,
                    ];
                    $employeeList[] = $item;
                }
            } else {
                $employeeList = [];
                $requestData['shainCode'] = $requestData['employee'];
            }
            $requestData['nengappi'] = $requestData['targetDate'];
            //勤怠データを取得する
            $this->logger->debug('Tbf010Controller->getOuenJsonData：勤怠データを取得する');
            $kintaiData = $dao->selectKintaiData($requestData['kigyoCode'], $requestData['shainCode'], $requestData['nengappi']);
            //自店交通費のカンマフォーマット
            $kintaiData['自店交通費'] = number_format((int)$kintaiData['自店交通費'], 0);
            //応援データリストを取得する
            $this->logger->debug('Tbf010Controller->getOuenJsonData：応援データリストを取得する');
            $ouenDataList = $dao->selectOuenDataList($requestData);
            if ($this->getAspitSession()->workUserType() !== UserType::TENPO || $requestData['inputTenpo'] === Tbf010Dao::INPUT_TENPO_OUEN_MOTO) {
                //応援先店舗リストを取得する
                $this->logger->debug('Tbf010Controller->loadView03：応援先店舗リストを取得する');
                if ($kintaiData['応援区分'] === ShainMaster::OUEN_KUBUN_POSSIBLE) {
                    //応援区分：有
                    $ouenSakiTenpoRows = $dao->selectOuenSakiTenpoList($requestData['kigyoCode'], $kintaiData['社員CD'], $requestData['fcMode'], $this->getBaseDate(), $requestData['nengappi']);
                    if (!array_key_exists((int)$kintaiData['応援元店舗コード'], $ouenSakiTenpoRows)) {
                        //所属店舗がリストに存在しない場合、追加する
                        $ouenSakiTenpoRows = $ouenSakiTenpoRows + [(int)$kintaiData['応援元店舗コード'] => $kintaiData['応援元店舗名']];
                    }
                    foreach ($ouenDataList as &$ouenData) {
                        if (!array_key_exists((int)$ouenData['応援先店舗コード'], $ouenSakiTenpoRows)) {
                            //応援データの応援先店舗がリストに存在しない場合、追加する
                            $ouenSakiTenpoRows = $ouenSakiTenpoRows + [(int)$ouenData['応援先店舗コード'] => $ouenData['応援先店舗名']];
                        }
                        //応援交通費のカンマフォーマット
                        $ouenData['表示用応援交通費'] = number_format((int)$ouenData['応援交通費'], 0);
                        $ouenData['応援交通費'] = (int)$ouenData['応援交通費'];
                    }
                } else {
                    //応援区分：無
                    //所属店舗のみ
                    $ouenSakiTenpoRows = [(int)$kintaiData['応援元店舗コード'] => $kintaiData['応援元店舗名']];
                }
            } else {
                $ouenSakiTenpoRows = [];
            }
            $ouenSakiTenpoList = [];
            foreach ($ouenSakiTenpoRows as $key => $value) {
                $item = [
                    'code' => $key,
                    'name' => $value,
                ];
                $ouenSakiTenpoList[] = $item;
            }
        } catch (AspitException $e) {
            $resultMessage = $e->getMessage();
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('employeeList', 'kintaiData', 'ouenDataList', 'requestData', 'resultMessage', 'ouenSakiTenpoList', 'ouenMotoTenpoList'));
    }

    /**
     * 応援交通費の取得処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf010/getOuenTrafficCost で呼ばれる。
     */
    public function getOuenTrafficCost()
    {
        $this->logger->operation('応援交通費取得');
        $this->logger->debug('Tbf010Controller->getOuenTrafficCost：応援交通費取得処理');

        //変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf010Dao($this);
        $resultMessage = '';
        $ouenSakiTenpoData = [];
        try {
            //応援先店舗CDを取得する
            $ouenSakiTenpoCode = $requestData['ouenSakiTenpo'];
            //[TMP_店舗別勤怠基本]のリスト取得
            $KintaiMasterDao = new KintaiMasterDao($this);
            $KintaiMasterDao->selectTmpKintaiMaster($requestData['kigyoCode'], ['0' => $ouenSakiTenpoCode]);
            //応援先店舗データを取得する
            $this->logger->debug('Tbf010Controller->getOuenTrafficCost：応援交通費を取得する');
            $ouenSakiTenpoData = $dao->selectOuenSakiTenpoData($requestData['kigyoCode'], $ouenSakiTenpoCode, $requestData['employee'], $requestData['fcMode'], $this->getBaseDate(), $requestData['targetDate']);
            //応援交通費のカンマフォーマット
            $ouenSakiTenpoData['表示用応援交通費'] = number_format((int)$ouenSakiTenpoData['応援交通費'], 0);
            $ouenSakiTenpoData['応援交通費'] = (int)$ouenSakiTenpoData['応援交通費'];
        } catch (AspitNoRecordException $e) {
            //応援データ無しの場合、処理不要
        } catch (AspitException $e) {
            $resultMessage = $e->getMessage();
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('ouenSakiTenpoData', 'resultMessage'));
    }

    /**
     * 登録実行処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf010/insert で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function insert()
    {
        $this->logger->debug('Tbf010Controller->insert：登録実行処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $dao = new Tbf010Dao($this);
        $requestData = $this->request->getData() + ['retryCount' => 0];
        $requestData['userId'] = $this->getLogonUserId();
        $requestData['updateDateTime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);
        $resultMessage = '';
        $result['shoriId'] = '';
        $result['batchId'] = '';

        if ($requestData['shoriMode'] === 'insert') {
            $this->logger->operation('登録処理');
        } else {
            $this->logger->operation('削除処理');
        }

        //月度開始日・月度終了日を取得する
        $KintaiMasterDao = new KintaiMasterDao($this);
        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($requestData['kigyoCode'], ['0' => $requestData['ouenMotoTenpo']]);
        $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $requestData['ouenMotoTenpo']);

        if ($requestData['shainKubun'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
            $requestData['shainFlag'] = '0';
            $kintaiBaseMasterData['締日'] = $kintaiMaster_tenpo->getByColName('締日');
            $kintaiBaseMasterData['月度ﾌﾗｸﾞ'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
            $getsudo = $this->getGetsudo($requestData['targetDate'], $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
            $getsudoDate = $this->getGetsudoDate($getsudo, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
        } else {
            $requestData['shainFlag'] = '1';
            $kintaiBaseMasterData['締日PA'] = $kintaiMaster_tenpo->getByColName('締日PA');
            $kintaiBaseMasterData['月度ﾌﾗｸﾞPA'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
            $getsudoPA = $this->getGetsudo($requestData['targetDate'], $kintaiBaseMasterData['締日PA'], $kintaiBaseMasterData['月度ﾌﾗｸﾞPA']);
            $getsudoDate = $this->getGetsudoDate($getsudoPA, $kintaiBaseMasterData['締日PA'], $kintaiBaseMasterData['月度ﾌﾗｸﾞPA']);
        }
        //勤怠締日を取得する
        $kintaiShimeDay = '1900/01/01';
        if ($requestData['shainKubun'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
            try {
                //[B_勤怠実績締F].[締年月度]を取得する
                $shimeNenGetsudo = $dao->selectShimeNenGetsudo($requestData['kigyoCode'], $requestData['ouenMotoTenpo'], Tbf010Dao::SHAIN_KUBUN_SHAIN);
                $kintaiShimeDay = $this->getGetsudoDate($shimeNenGetsudo, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'])['to'];
            } catch (AspitNoRecordException $e) {
                $shimeNenGetsudo = FALSE;
            }
        } else {
            try {
                //[B_勤怠実績締F].[締年月度PA]を取得する
                $shimeNenGetsudo = $dao->selectShimeNenGetsudo($requestData['kigyoCode'], $requestData['ouenMotoTenpo'], Tbf010Dao::SHAIN_KUBUN_PA);
                $kintaiShimeDay = $this->getGetsudoDate($shimeNenGetsudo, $kintaiBaseMasterData['締日PA'], $kintaiBaseMasterData['月度ﾌﾗｸﾞPA'])['to'];
            } catch (AspitNoRecordException $e) {
                $shimeNenGetsudo = FALSE;
            }
        }
        //勤怠締チェック
        $isEditable = TRUE;
        if ($shimeNenGetsudo) {
            if ($kintaiShimeDay >= $requestData['targetDate']) {
                $isEditable = FALSE;
            }
        }
        if (!$isEditable) {
            if ($requestData['shainKubun'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
                $resultMessage = $this->getMessage(CODE_FOOD_VALIDATE_INPUT_KINTAI_FIXED, '社員', $kintaiShimeDay);
            } else {
                $resultMessage = $this->getMessage(CODE_FOOD_VALIDATE_INPUT_KINTAI_FIXED, 'パート･アルバイト', $kintaiShimeDay);
            }
        }

        if ($resultMessage === '') {
            if ($this->getAspitSession()->workUserType() === UserType::TENPO || $this->getAspitSession()->workUserType() === UserType::HONBU) {
                //勤怠入力制御マスタチェック
                try {
                    //[M_勤怠ｺﾝﾄﾛｰﾙ]を取得する
                    if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                        //店舗ログオンの場合
                        $kintaiControlMaster = $dao->selectKintaiControlMaster($requestData['kigyoCode'], $requestData['ouenMotoTenpo'], $requestData['shainFlag']);
                    } else {
                        //本部ログオンの場合(※企業設定は参照しない)
                        $kintaiControlMaster = $dao->selectKintaiControlMaster($requestData['kigyoCode'], $this->getWorkBrcCode(), $requestData['shainFlag']);
                    }
                    //本部ログオン かつ 企業設定 の場合、参照しない
                    if ($this->getAspitSession()->workUserType() !== UserType::HONBU || $kintaiControlMaster['店舗CD'] !== '0') {
                        switch ($kintaiControlMaster['区分']) {
                            case '1':
                                //日数指定
                                $shimeEndDay = date_create('now')->modify('-' . $kintaiControlMaster['日数'] . ' day')->format(DateTimeUtility::DATE);
                                if ($shimeEndDay >= $requestData['targetDate']) {
                                    $isEditable = FALSE;
                                }
                                break;
                            case '2':
                                //日付指定
                                if ($kintaiControlMaster['日付'] >= $requestData['targetDate']) {
                                    $isEditable = FALSE;
                                }
                                break;
                        }
                    }
                } catch (AspitNoRecordException $e) {
                    //[M_勤怠ｺﾝﾄﾛｰﾙ]にレコードがないため、勤怠入力制御なし
                }
                if (!$isEditable) {
                    $resultMessage = $this->getMessage(CODE_INPUT_DISABLED_DATA_FIXED, $requestData['targetDate']);
                }
            }
        }

        if ($resultMessage === '') {
            try {
                //自店交通費
                if ($requestData['trafficCost'] === '') {
                    $requestData['trafficCost'] = 0;
                }

                //単価店舗リストを取得する
                $tankaTenpoCodeList = [];
                $tankaTenpoCodeList[] = $requestData['ouenMotoTenpo'];
                for ($i = 0; $i < (int)$requestData['meisaiCount']; $i++) {
                    if ($requestData['ouenSakiTenpo_' . $i] !== NULL) {
                        $tankaTenpoCodeList[] = $requestData['ouenSakiTenpo_' . $i];
                    }
                }
                $tankaTenpoCodeList = array_unique($tankaTenpoCodeList);
                //所属店舗・応援先店舗の単価時間設定の登録を行う
                $this->recreateTmpTankaTimeConfig($requestData['kigyoCode'], $tankaTenpoCodeList, date_create($getsudoDate['from']), date_create($getsudoDate['to']));

                //[WB_勤怠実績ﾃﾞｰﾀ更新F]の事前削除
                $dao->deleteTranData($requestData['updateDateTime']);
                //勤怠データを登録する
                $dao->insertTranKintaiData($requestData);

                if ($requestData['shoriMode'] === 'insert') {
                    //「保存」ボタン押下時（※「削除」ボタン押下時は、応援データは登録しない）
                    //[WB_勤怠実績ﾃﾞｰﾀ更新F]に登録する応援データの項目を配列に格納する
                    $insertData = [];
                    for ($i = 0; $i < (int)$requestData['meisaiCount']; $i++) {
                        if ($requestData['ouenSakiTenpo_' . $i] !== NULL) {
                            //応援先店舗CDが選択されている場合、 登録の対象とする
                            //出勤時間
                            $insertData[$i]['workStart'] = $requestData['workStart_' . $i];
                            //退勤時間
                            $insertData[$i]['workEnd'] = $requestData['workEnd_' . $i];
                            //応援先店舗CD
                            $insertData[$i]['ouenSakiTenpo'] = $requestData['ouenSakiTenpo_' . $i];
                            //応援先部署CD
                            $insertData[$i]['ouenSakiBusho'] = $requestData['ouenSakiBusho_' . $i];
                            //応援交通費
                            if ($requestData['ouenTrafficCost_' . $i] === '') {
                                $insertData[$i]['ouenTrafficCost'] = 0;
                            } else {
                                $insertData[$i]['ouenTrafficCost'] = $requestData['ouenTrafficCost_' . $i];
                            }
                            //交通費支払元
                            if (array_key_exists('trafficCostPaymentMoto_' . $i, $requestData)) {
                                $insertData[$i]['trafficCostPaymentMoto'] = $requestData['trafficCostPaymentMoto_' . $i];
                            } else {
                                $insertData[$i]['trafficCostPaymentMoto'] = 0;
                            }
                            //交通費変更フラグ
                            if ($requestData['trafficCost'] === $requestData['trafficCostDefault']) {
                                $insertData[$i]['isModifiedTrafficCost'] = 0;  //変更なし
                            } else {
                                $insertData[$i]['isModifiedTrafficCost'] = 1;  //変更あり
                            }
                            //ｶｳﾝﾄ1～5
                            for ($j = 1; $j <= 5; $j++) {
                                if (array_key_exists('count' . $j . '_' . $i, $requestData)) {
                                    if ($requestData['count' . $j . '_' . $i] === '') {
                                        $insertData[$i]['count' . $j] = 0;
                                    } else {
                                        $insertData[$i]['count' . $j] = $requestData['count' . $j . '_' . $i];
                                    }
                                } else {
                                    $insertData[$i]['count' . $j] = 0;  //固定で0とする
                                }
                            }
                        }
                    }
                    if ($insertData) {
                        //応援データを登録する
                        $dao->insertTranOuenData($requestData, $insertData);
                    }
                }

                //勤怠共通更新処理
                $kintaiDao = new KintaiDao($this);
                $criteria = new PersonalCostCriteria([
                    'createDateTime' => $requestData['updateDateTime'],
                    'kigyoCode'      => $requestData['kigyoCode'],
                    'shainCode'      => $requestData['employee'],
                    'nengappi'       => $requestData['targetDate'],
                    'exeStartKubun'  => PersonalCostCriteria::EXE_START_KUBUN_KINTAI
                ]);
                if ($requestData['retryCount'] > 0) {
                    //実際のリトライの制御はJS側で行う
                    $this->logger->debug("バッチ起動リトライ{$requestData['retryCount']}回目");
                }
                $result = $this->kickExeKintai2Batch($kintaiDao, $criteria);
            } catch (AspitException $e) {
                $resultMessage = $e->getMessage();
                $this->logger->error('Tbf010Controller->insert：dao->insertByWork失敗：' . strval($e));
            }
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set([
            'shoriId'        => $result['shoriId'],
            'batchId'        => $result['batchId'],
            'resultCode'     => $result['resultCode'],
            'resultMessage'  => $resultMessage,
            'requestData'    => $requestData,
            'kintaiShimeDay' => $kintaiShimeDay,
        ]);
    }

    /**
     * 勤怠共通確認処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf010/waitKintaiCommonBatch で呼ばれる。
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function waitKintaiCommonBatch()
    {
        $kintaiDao = new KintaiDao($this);
        $shoriId = $this->request->getData('shoriId');
        $batchId = $this->request->getData('batchId');
        $requestData['updateDateTime'] = $this->request->getData('updateDateTime');
        $requestData['shoriMode'] = $this->request->getData('shoriMode');
        $requestData['shainKubun'] = $this->request->getData('shainKubun');
        $kintaiShimeDay = $this->request->getData('kintaiShimeDay');

        //バッチ処理終了確認
        $result = $this->waitBatchFinish($kintaiDao, $shoriId, $batchId);

        //処理終了か判断
        if (!$result['finishFlag']) {
            //処理終了していない場合

            //返却形式をJSON指定
            $this->response->type('json');

            $this->set([
                'resultCode'    => $result['resultCode'],
                'resultMessage' => ''
            ]);
            return;
        }

        /* @var KintaiCommonResult $kintaiResult */
        $kintaiResult = $result['kintaiResult'];

        $resultCode = $kintaiResult->getResultCode();
        switch ($resultCode) {
            case KintaiCommonResultCode::FINISH:
                //正常終了した場合
                //[M_社員].[交通費区分]が日単位(上限有り)の社員の自店交通費が上限値を超えたﾚｺｰﾄﾞを取得する
                //※上限値を超えている場合、共通処理側で[B_勤怠実績F].[交通費]には上限値を超えない値が登録される
                $dao = new Tbf010Dao($this);
                $trafficCostMoreThanUpperLimitData = $dao->selectTrafficCostMoreThanUpperLimitData($requestData['updateDateTime']);

                if ($requestData['shoriMode'] === 'insert') {
                    $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                } else {
                    $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
                }

                //自店交通費が上限値を超えていた場合、対象レコード情報を取得する
                if ($trafficCostMoreThanUpperLimitData) {
                    $resultMessage .= '<br><br>自店交通費が上限値を超えた為、入力値とは異なる交通費で更新されています。';
                }

                $weekdays = ['(日)', '(月)', '(火)', '(水)', '(木)', '(金)', '(土)'];
                foreach ($trafficCostMoreThanUpperLimitData as $row) {
                    $weekday = date_create($row['年月日'])->format('w');
                    $date = date_create($row['年月日'])->format(DateTimeUtility::DATE_JP) . $weekdays[$weekday];
                    $resultMessage .= '<br><br>' . $date . '    従業員ｺｰﾄﾞ：' . $row['社員CD'] . '    氏名：' . $row['氏名'] . '    自店交通費：《入力値》 ' . number_format((int)$row['入力値'], 0) . '円  《更新値》' . number_format((int)$row['更新値'], 0) . '円';
                }
                break;
            case KintaiCommonResultCode::ERROR_KEY_DUPLICATE:
                //「同一社員、年月日」でシフトがかぶる場合
                $resultMessage = "シフト重複のため処理できません。";
                break;
            case KintaiCommonResultCode::ERROR_SHIME_FINISH:
                //勤怠締済みの場合
                if ($requestData['shainKubun'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
                    $resultMessage = $this->getMessage(CODE_FOOD_VALIDATE_INPUT_KINTAI_FIXED, '社員', $kintaiShimeDay);
                } else {
                    $resultMessage = $this->getMessage(CODE_FOOD_VALIDATE_INPUT_KINTAI_FIXED, 'パート･アルバイト', $kintaiShimeDay);
                }
                break;
            case KintaiCommonResultCode::ERROR_OUEN_TIME_DUPLICATE:
                //複数の応援データの時間範囲がかぶる場合
                $resultMessage = $this->getMessage(CODE_FOOD_VALIDATE_OVERLAP_OUEN);
                break;
            case KintaiCommonResultCode::ERROR_CHECK_FINISH:
                //確認締済みの場合
                $resultMessage = "勤怠確認済みのため処理できません。";
                break;
            case KintaiCommonResultCode::ERROR_CAN_NOT_MERGE:
                //打刻反映不可（マージできない）の場合
                $resultMessage = "打刻マージエラーのため処理できません。";
                break;
            case KintaiCommonResultCode::ERROR_DATABASE:
                //DBエラーの場合
                $resultMessage = $this->getMessage(CODE_SQL_TIMEOUT);
                break;
            default:
                //その他エラー
                $resultMessage = $this->getMessage(CODE_DB_ERROR);
                break;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set([
            'resultCode'    => $result['resultCode'],
            'resultMessage' => $resultMessage
        ]);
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

    //↓以下の３つは各画面で個別に実装する事。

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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }

}
