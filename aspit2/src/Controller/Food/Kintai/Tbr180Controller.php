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
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbr180Dao;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;
use Exception;


/**
 * 「タイムカード」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbr180/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
class Tbr180Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '18.8.16';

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
     * URL:/ASPIT_BASE/food/kintai/tbr180/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「タイムカード」画面初期表示');
        $this->logger->debug('Tbr180Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2008, 0);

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
        $dao = new Tbr180Dao($this);
        $existKintaiMaster = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$existKintaiMaster) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $now = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $KintaiMasterDao = new KintaiMasterDao($this);

        //[TMP_店舗別勤怠基本]データ作成(全店舗分)
        $this->logger->debug('Tbr180Controller->index：[TMP_店舗別勤怠基本]データ作成(全店舗分)');
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'kigyoCode' => $this->getWorkComCode()];
        $temp = $selectboxTenpoDao->selectList($criteria);
        $tenpoCodeArray = array();
        $tenpoCodeArray[] = '0'; //0は企業設定
        foreach ($temp as $key => $row) {
            $tenpoCodeArray[] = $row['code'];
        }
        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), $tenpoCodeArray);

        //締日、月度ﾌﾗｸﾞを取得する
        if ($this->isTenpo()) {
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());
        } else {
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, '0');
        }
        $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
        $getsudoFlag = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
        $shimeDayPa = $kintaiMaster_tenpo->getByColName('締日PA');
        $getsudoFlagPa = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
        $modifyKubun = $kintaiMaster_tenpo->getByColName('勤怠修正区分');
        $dateChangeTime = $kintaiMaster_tenpo->getByColName('日付切替時刻');
        $dateChangeKubun = $kintaiMaster_tenpo->getByColName('日付切替区分');

        //日付切替時刻・区分から基準日を算出
        if ($dateChangeTime === '00:00') {
            $defaultDate = date_create('now')->format('Y/m/d');
        } else {
            if ($dateChangeKubun === KintaiMaster::DATE_CHANGE_KUBUN_PREVIOUS_DAY) {
                if (date_create('now')->format('H:i') < $dateChangeTime) {
                    $defaultDate = date_create('now')->modify('-1 day')->format('Y/m/d');
                } else {
                    $defaultDate = date_create('now')->format('Y/m/d');
                }
            } else {
                if (date_create('now')->format('H:i') < $dateChangeTime) {
                    $defaultDate = date_create('now')->format('Y/m/d');
                } else {
                    $defaultDate = date_create('now')->modify('+1 day')->format('Y/m/d');
                }
            }
        }
        $searchFormData = [
            'minYear'      => date_create_immutable($now)->modify('-2 year')->format('Y'),
            'maxYear'      => date_create_immutable($now)->modify('+1 year')->format('Y'),
            'targetDateTo' => $defaultDate,
            'fcMode'       => $this->getFCMode(),
        ];

        $searchFormData['targetGetsudo'] = $this->getGetsudo($now, $shimeDay, $getsudoFlag);
        $searchFormData['targetDateFrom'] = $this->getGetsudoDate($searchFormData['targetGetsudo'], $shimeDay, $getsudoFlag)['from'];

        $getsudoPa = $this->getGetsudo($now, $shimeDayPa, $getsudoFlagPa);
        if ($searchFormData['targetGetsudo'] < $getsudoPa) {
            $searchFormData['targetGetsudo'] = $getsudoPa;
        }

        $searchFormData['targetPeriodAttributes'] = [];
        if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) {
            //管理者ログオンの場合、年はtext入力
            $searchFormData['targetPeriodAttributes'] = ['unlimitedYear' => true];
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_INSERT_CHECK_MEISAI', 'tbr180', 'insertCheckMeisai');
        $this->addJsUrlParameter('URL_INSERT_MEISAI', 'tbr180', 'insertMeisai');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_MEISAI', 'tbr180', 'updateCheckMeisai');
        $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbr180', 'loadMeisai');
        $this->addJsUrlParameter('URL_INSERT_OUTPUT_LOG', 'tbr180', 'insertOutputLog');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_OUTPUT_LOG', 'tbr180', 'updateCheckOutputLog');
        $this->addJsUrlParameter('URL_LOAD_LAYER_OUTPUT_LOG', 'tbr180', 'loadLayerOutputLog');
        $this->addJsUrlParameter('URL_LOAD_MEISAI_SHAIN_LIST', 'tbr180', 'loadMeisaiShainList');
        $this->addJsUrlParameter('URL_INSERT_REPORT', 'tbr180', 'insertReport');
        $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
        $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);
        $this->addJsStringParameter('DEFAULT_DATE', $searchFormData['targetDateTo']);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'modifyKubun'));
    }

    /**
     * 登録処理前チェック処理(明細)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/insertCheckMeisai で呼ばれる。
     */
    public function insertCheckMeisai()
    {
        $this->logger->operation('登録処理前チェック処理(明細)');
        $this->logger->debug('Tbr180Controller->insertCheckMeisai：登録処理前チェック処理(明細)' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData()
            + [
                'kigyo' => $this->getWorkComCode(),
            ];
        $dao = new Tbr180Dao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);

        try {
            if ($this->notEmpty($searchFormData['employeeCode'])) {
                //[M_社員]データ取得
                $this->logger->debug('Tbr180Controller->insertCheckMeisai：[M_社員]データ取得');
                $employeeInfo = $dao->selectEmployeeMaster($searchFormData['kigyo'], $searchFormData['employeeCode']);

                if (!$employeeInfo) {
                    //検索データなし
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_NO_RECORD));
                    return;
                } else {
                    if ($searchFormData['isTenpo'] === '1') {
                        //店舗ログインの場合は勤怠修正区分を取得
                        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
                        $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());
                        if ($kintaiMaster_tenpo->getByColName('勤怠修正区分') === '1' && $employeeInfo['社員区分'] === '0') {
                            //勤怠修正区分=1(社員は非表示)の場合はエラー
                            $this->viewBuilder()->setTemplate('error');
                            $this->set('resultMessage', '対象となる社員が存在しません。');
                            return;
                        }
                    }
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr180Controller->insertCheckMeisai：チェック処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 登録処理(明細)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/insertMeisai で呼ばれる。
     */
    public function insertMeisai()
    {
        $this->logger->operation('登録処理(明細)');
        $this->logger->debug('Tbr180Controller->insertMeisai：登録処理(明細)' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData()
            + [
                'createDateTime'    => date_create('now')->format('Y/m/d H:i:s'),
                'kigyo'             => $this->getWorkComCode(),
                'dateMethod'        => '0',
                'displayTargetData' => '0',
                'executeKubun'      => Tbr180Dao::EXEC_SEARCH,
                'shainKubun'        => '1',
            ];
        $dao = new Tbr180Dao($this);
        $selectboxKigyoDao = new SelectboxKigyoDao($this);
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
        $tenpoPkeyArray = array();

        try {
            if ($searchFormData['fcMode'] == FcMode::FC_SEE || $searchFormData['fcMode'] == FcMode::FC_SER) {
                $kigyoCode = $searchFormData['kigyo'];
            } else {
                $kigyoCode = $this->getWorkComCode();
            }

            //全店舗のPKEYを取得
            if ($searchFormData['tenpo'] === $dao::DEFAULT_ALL) {
                if ($kigyoCode === '0') {
                    //企業が未指定の場合
                    $criteria1 = ['fcmode' => $searchFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
                    $temp1 = $selectboxKigyoDao->selectList($criteria1);
                    foreach ($temp1 as $key1 => $row1) {
                        $criteria2 = ['fcmode' => $searchFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'kigyoCode' => $row1['code']];
                        $temp2 = $selectboxTenpoDao->selectList($criteria2);
                        foreach ($temp2 as $key2 => $row2) {
                            $tenpoPkeyArray[] = $row2['pkey'];
                        }
                    }
                } else {
                    //企業が指定されている場合
                    if ($searchFormData['fcMode'] == FcMode::SVR) {
                        $criteria = ['fcmode' => $searchFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'kigyoCode' => '0'];
                    } else {
                        $criteria = ['fcmode' => $searchFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'kigyoCode' => $kigyoCode];
                    }
                    $temp = $selectboxTenpoDao->selectList($criteria);
                    foreach ($temp as $key => $row) {
                        $tenpoPkeyArray[] = $row['pkey'];
                    }
                }
            }

            //[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]登録処理
            $this->logger->debug('Tbr180Controller->insertMeisai：[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]登録処理');
            $dao->registerTimeCardSearchCondition($searchFormData, $tenpoPkeyArray);

            //[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]登録処理
            $this->logger->debug('Tbr180Controller->insertMeisai：[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]登録処理');
            $shoriId = $this->transaction(function () use ($dao, $searchFormData) {
                return $dao->registerTimeCardLog($searchFormData, $searchFormData['executeKubun']);
            }, $dao->getConnectionNo());

            //操作監視開始
            $opeMonitorDao->insertForBegin($searchFormData['createDateTime']);

            //バッチ起動
            $command = Configure::read('Aspit.path.batch.dotNet') . '\TBP180\TBP180.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            $createDateTime = $searchFormData['createDateTime'];

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr180Controller->insertMeisai：データ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId', 'createDateTime'));
    }

    /**
     * 処理ステータス更新チェック処理(明細)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/updateCheckMeisai で呼ばれる。
     */
    public function updateCheckMeisai()
    {
        $this->logger->operation('処理ステータス更新チェック処理(明細)');
        $this->logger->debug('Tbr180Controller->updateCheckMeisai：処理ステータス更新チェック処理(明細)' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData();
        $dao = new Tbr180Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);

        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($searchFormData['batchId'])) {
                $result = $this->selectBatchStatus($searchFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tbr180Controller->updateCheckMeisai：バッチ起動失敗：' . $result['resultMessage']);
                    $exeStatusFlag = 'retry';
                    $resultMessage = $result['resultMessage'];
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'exeStatusFlag'));
                    return;
                }
            }

            //[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]より処理ステータスを取得
            $this->logger->debug('Tbr180Controller->updateCheckMeisai：[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]より処理ステータスを取得');
            $shoriStatus = $dao->selectTimeCardLogForCheckStatus($searchFormData['shoriId']);

            //データチェック
            if ($shoriStatus['処理ｽﾃｰﾀｽ'] >= 100) {
                switch ($shoriStatus['処理ｽﾃｰﾀｽ']) {
                    case 100:
                        $exeStatusFlag = 'success';
                        $resultMessage = '';
                        $fileName = $shoriStatus['ﾌｧｲﾙ名称'];
                        //操作監視終了
                        $opeMonitorDao->updateForEnd($searchFormData['createDateTime']);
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
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr180Controller->updateCheckMeisai：処理ステータス取得失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'exeStatusFlag', 'fileName'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tbr180Controller->loadMeisai：明細表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'headerTargetDate'        => '',
                'headerTenpoName'         => '',
                'headerDisplayTargetData' => '',
                'headerBushoName'         => '',
                'headerBushoCode'         => '',
                'headerKanriKubun'        => '',
                'headerEmployeeKubun'     => '',
                'changeEmployee'          => '0',
            ];
        $dao = new Tbr180Dao($this);
        $meisaiShainList = array();

        //アクセスログの出力
        $this->logger->access('タイムカード');

        try {
            //明細ヘッダの店舗リスト取得処理
            $meisaiTenpoList = $dao->selectMeisaiTenpoList($meisaiFormData['searchType'], $meisaiFormData['createDateTime']);
            //明細ヘッダの社員リスト取得処理
            $temp = $dao->selectMeisaiShainList($meisaiFormData['searchType'], $meisaiFormData['createDateTime'],
                substr((string)array_keys($meisaiTenpoList)[0], 0, 8), substr((string)array_keys($meisaiTenpoList)[0], 8, 5), $meisaiFormData['fcMode']);
            foreach ($temp as $key => $row) {
                $meisaiShainList[$row['社員CD']] = $row['氏名'];
            }

            //[SVB_ﾀｲﾑｶｰﾄﾞ実績]より、企業、店舗、社員で集約した一覧の取得
            $TimeCardInfo = $dao->selectTimeCardResultInfo($meisaiFormData['searchType'], $meisaiFormData['createDateTime']);

            //検索のための企業CD、店舗CD、社員CDを取得
            if ($meisaiFormData['changeEmployee']) {
                //店舗、社員セレクト変更時
                if ($meisaiFormData['isTenpo'] === '1') {
                    $kigyoCode = $this->getWorkComCode();
                    $tenpoCode = $this->getWorkBrcCode();
                } else {
                    $kigyoCode = ltrim(substr($meisaiFormData['meisaiTenpo'], 0, 8), '0');
                    $tenpoCode = ltrim(substr($meisaiFormData['meisaiTenpo'], 8, 5), '0');
                }
                $employeeCode = $meisaiFormData['meisaiEmployee'];

                //ページ番号取得
                foreach ($TimeCardInfo as $key => $row) {
                    if ($row['企業CD'] === $kigyoCode && $row['店舗CD'] === $tenpoCode && $row['社員CD'] === $employeeCode) {
                        $meisaiFormData['pageNumber'] = $key + 1;
                        break;
                    }
                }
            } else {
                //初期表示＆ページ移動時
                $kigyoCode = $TimeCardInfo[$meisaiFormData['pageNumber'] - 1]['企業CD'];
                $tenpoCode = $TimeCardInfo[$meisaiFormData['pageNumber'] - 1]['店舗CD'];
                $employeeCode = $TimeCardInfo[$meisaiFormData['pageNumber'] - 1]['社員CD'];
            }
            //選択された店舗PKEY、社員CDを取得(セレクトボックス用)
            $selectedTenpoPkey = sprintf('%08d', $kigyoCode) . sprintf('%05d', $tenpoCode);
            $selectedEmployeeCode = $employeeCode;

            $meisaiDataList = [];
            switch ($meisaiFormData['searchType']) {
                case Tbr180Dao::SEARCH_TYPE_RESULT:
                    //検索条件：実績
                    //明細出力データの取得処理（実績）
                    $meisaiDataList = $dao->selectMeisaiDataResult($meisaiFormData['createDateTime'], $kigyoCode, $tenpoCode, $employeeCode);
                    break;
                case Tbr180Dao::SEARCH_TYPE_DAKOKU:
                    //検索条件：打刻詳細(エラー含む)
                    //明細出力データの取得処理（打刻詳細(エラー含む)）
                    $meisaiDataList = $dao->selectMeisaiDataDakoku($meisaiFormData['createDateTime'], $kigyoCode, $tenpoCode, $employeeCode);
                    break;
            }
            if (!$meisaiDataList) {
                $resultCode = CODE_NO_RECORD;
            } else {
                //対象期間(明細ヘッダ)
                switch ($meisaiFormData['searchType']) {
                    case Tbr180Dao::SEARCH_TYPE_RESULT:
                        $term = $meisaiDataList[0]['期間'];
                        switch ($meisaiFormData['dateMethod']) {
                            case Tbr180Dao::DATE_METHOD_GETSUDO:
                                $meisaiFormData['headerTargetDate'] = date_create($meisaiFormData['targetGetsudo'] . '/01')->format('Y年m月') . '度[' . $term . ']';
                                break;
                            case Tbr180Dao::DATE_METHOD_RANGE:
                                $meisaiFormData['headerTargetDate'] = $term;
                                break;
                        }
                        break;
                    case Tbr180Dao::SEARCH_TYPE_DAKOKU:
                        $meisaiFormData['headerTargetDate'] = date_create(substr($meisaiDataList[0]['年月日'], 0, 10))->format('Y年m月d日');
                        break;
                }

                //企業名
                if ($meisaiFormData['fcMode'] === FcMode::FC_SER && $meisaiDataList[0]['企業CD'] === $this->getWorkComCode()) {
                    $meisaiFormData['selectedKigyoName'] = '(自企業)';
                } else {
                    $meisaiFormData['selectedKigyoName'] = $dao->selectKigyoName($meisaiDataList[0]['企業CD']);
                }

                //店舗名
                $meisaiFormData['headerTenpoName'] = $meisaiDataList[0]['店舗名称'];

                //表示対象データ(明細ヘッダ)
                if ($meisaiFormData['searchType'] === Tbr180Dao::SEARCH_TYPE_RESULT) {
                    switch ($meisaiFormData['displayTargetData']) {
                        case Tbr180Dao::DISPLAY_TARGET_CURRENT:
                            $meisaiFormData['headerDisplayTargetData'] = '現在の所属の店舗で集約して表示';
                            break;
                        case Tbr180Dao::DISPLAY_TARGET_INPUT:
                            $meisaiFormData['headerDisplayTargetData'] = '入力実績の店舗で表示';
                            break;
                    }
                }

                //部署名
                $meisaiFormData['headerBushoName'] = $meisaiDataList[0]['部署名称'];
                $meisaiFormData['headerBushoCode'] = $meisaiDataList[0]['部署CD'];

                //管理区分
                if ($meisaiFormData['kanriKubunConditions'] === '0') {
                    //OR条件の場合
                    if ($meisaiFormData['kanriKubun'][0] !== '0') {
                        $meisaiFormData['headerKanriKubun'] = $meisaiFormData['hidSelectedKanriKubunName'];
                    }
                } else {
                    //AND条件の場合
                    if ($meisaiFormData['kanriKubun1'] !== '0' || $meisaiFormData['kanriKubun1'] !== '0' || $meisaiFormData['kanriKubun1'] !== '0') {
                        $meisaiFormData['headerKanriKubun'] = $meisaiFormData['hidSelectedKanriKubunName'];
                    }
                }

                //従業員区分
                switch ($meisaiFormData['shainKubun']) {
                    case Tbr180Dao::EMPLOYEE_SHAIN:
                        $meisaiFormData['headerEmployeeKubun'] = '社員';
                        break;
                    case Tbr180Dao::EMPLOYEE_PA:
                        $meisaiFormData['headerEmployeeKubun'] = 'ＰＡ';
                        break;
                    case Tbr180Dao::EMPLOYEE_ALL:
                        $meisaiFormData['headerEmployeeKubun'] = '全員';
                        break;
                }

                //従業員名
                $meisaiFormData['headerEmployeeName'] = '（' . $meisaiDataList[0]['表示用社員CD'] . '）' . $meisaiDataList[0]['氏名'];

                //ページ数・全ページ数を取得
                $pageNumber = $meisaiFormData['pageNumber'];
                $totalPageNumber = count($TimeCardInfo);

                $resultCode = CODE_SUCCESSFUL;
                //データ取得成功時アクセスログの出力
                $this->logger->accessSuccess('タイムカード');
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbr180Controller->loadMeisai：データ取得失敗：' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiDataList', 'meisaiFormData', 'meisaiTenpoList', 'meisaiShainList',
            'pageNumber', 'totalPageNumber', 'selectedTenpoPkey', 'selectedEmployeeCode'));
    }

    /**
     * 登録処理(出力履歴)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/insertOutputLog で呼ばれる。
     */
    public function insertOutputLog()
    {
        $this->logger->operation('登録処理(出力履歴)');
        $this->logger->debug('Tbr180Controller->insertOutputLog：登録処理(出力履歴)' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData()
            + [
                'createDateTime' => date_create('now')->format('Y/m/d H:i:s'),
                'kigyo'          => $this->getWorkComCode(),
                'executeKubun'   => Tbr180Dao::EXEC_PREVIEW,
                'shainKubun'     => '1',
            ];
        $dao = new Tbr180Dao($this);
        $selectboxKigyoDao = new SelectboxKigyoDao($this);
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
        $tenpoPkeyArray = array();

        //アクセスログの出力
        $this->logger->access('タイムカード（帳票）');

        try {
            //処理IDが未発行(再表示ではない)場合はワークとログの登録およびバッチ起動を行う
            if (!$this->notEmpty($searchFormData['shoriId'])) {
                if ($searchFormData['fcMode'] == FcMode::FC_SEE || $searchFormData['fcMode'] == FcMode::FC_SER) {
                    $kigyoCode = $searchFormData['kigyo'];
                } else {
                    $kigyoCode = $this->getWorkComCode();
                }

                //全店舗のPKEYを取得
                if ($searchFormData['tenpo'] === $dao::DEFAULT_ALL) {
                    if ($kigyoCode === '0') {
                        //企業が未指定の場合
                        $criteria1 = ['fcmode' => $searchFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
                        $temp1 = $selectboxKigyoDao->selectList($criteria1);
                        foreach ($temp1 as $key1 => $row1) {
                            $criteria2 = ['fcmode' => $searchFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'kigyoCode' => $row1['code']];
                            $temp2 = $selectboxTenpoDao->selectList($criteria2);
                            foreach ($temp2 as $key2 => $row2) {
                                $tenpoPkeyArray[] = $row2['pkey'];
                            }
                        }
                    } else {
                        //企業が指定されている場合
                        $criteria = ['fcmode' => $searchFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'kigyoCode' => $kigyoCode];
                        $temp = $selectboxTenpoDao->selectList($criteria);
                        foreach ($temp as $key => $row) {
                            $tenpoPkeyArray[] = $row['pkey'];
                        }
                    }
                }

                //[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]登録処理
                $this->logger->debug('Tbr180Controller->insertOutputLog：[SVB_ﾀｲﾑｶｰﾄﾞ_検索条件]登録処理');
                $dao->registerTimeCardSearchCondition($searchFormData, $tenpoPkeyArray);

                //[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]登録処理
                $this->logger->debug('Tbr180Controller->insertOutputLog：[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]登録処理');
                $shoriId = $this->transaction(function () use ($dao, $searchFormData) {
                    return $dao->registerTimeCardLog($searchFormData, $searchFormData['executeKubun']);
                }, $dao->getConnectionNo());

                //操作監視開始
                $opeMonitorDao->insertForBegin($searchFormData['createDateTime']);

                //バッチ起動
                $command = Configure::read('Aspit.path.batch.dotNet') . '\TBP180\TBP180.exe ' . $shoriId;
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
                $createDateTime = $searchFormData['createDateTime'];
            } else {
                $shoriId = $searchFormData['shoriId'];
                $createDateTime = $searchFormData['hidCreateDateTime'];
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr180Controller->insertOutputLog：データ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId', 'createDateTime'));
    }

    /**
     * 処理ステータス更新チェック処理(出力履歴)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/updateCheckOutputLog で呼ばれる。
     */
    public function updateCheckOutputLog()
    {
        $this->logger->operation('処理ステータス更新チェック処理(出力履歴)');
        $this->logger->debug('Tbr180Controller->updateCheckOutputLog：処理ステータス更新チェック処理(出力履歴)' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $outputLogFormData = $this->request->getData();
        $dao = new Tbr180Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
        $isBatchErr = false;

        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($outputLogFormData['batchId'])) {
                $result = $this->selectBatchStatus($outputLogFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tbr180Controller->updateCheckOutputLog：バッチ起動失敗：' . $result['resultMessage']);
                    $resultCode = $result['resultCode'];
                    $resultMessage = $result['resultMessage'];
                    $isRedisplay = false;
                    $isBatchErr = true;
                    //View変数の初期化
                    $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
                    return;
                }
            }

            //[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]より処理ステータスを取得
            $this->logger->debug('Tbr180Controller->updateCheckOutputLog：[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]より処理ステータスを取得');
            $shoriStatus = $dao->selectTimeCardLogForCheckStatus($outputLogFormData['shoriId']);

            // 処理IDが100未満の場合は再表示
            if ($shoriStatus['処理ｽﾃｰﾀｽ'] < 100) {
                $isRedisplay = true;
            } else {
                //操作監視終了
                $opeMonitorDao->updateForEnd($outputLogFormData['hidCreateDateTime']);
                $isRedisplay = false;
                //データ取得成功時アクセスログの出力
                $this->logger->accessSuccess('タイムカード（帳票）');
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr180Controller->updateCheckOutputLog：処理ステータス取得失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
    }

    /**
     * 出力履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/loadLayerOutputLog で呼ばれる。
     */
    public function loadLayerOutputLog()
    {
        $this->logger->operation('出力履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tbr180Controller->loadLayerOutputLog：出力履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbr180Dao($this);

        try {
            //[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]のレコード取得
            $this->logger->debug('Tbr180Controller->loadLayerOutputLog：[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]のレコード取得');
            $outputLog = $dao->selectTimeCardLog($this->request->getData('fcMode'));

            if ($outputLog) {
                //[L_出力履歴ログ_検索条件F]のレコード取得
                $this->logger->debug('Tbr180Controller->loadLayerOutputLog：[L_出力履歴ログ_検索条件F]のレコード取得');
                $outputLogCondition = $dao->selectTimeCardLogCondition($this->request->getData('fcMode'));

                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD_OUTPUT_HISTORY;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbr180Controller->loadLayerOutputLog：データ取得失敗：' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'outputLog', 'outputLogCondition'));
    }

    /**
     * 明細の社員リスト取得処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/loadMeisaiShainList で呼ばれる。
     */
    public function loadMeisaiShainList()
    {
        $this->logger->operation('明細の社員リスト取得処理');
        $this->logger->debug('Tbr180Controller->loadMeisaiShainList：明細の社員リスト取得処理' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbr180Dao($this);
        $resultMessage = '';
        $meisaiShainList = array();

        //企業CD、店舗CDを取得する
        if ($this->notEmpty($requestData['tenpo'])) {
            $requestData['kigyo'] = substr($requestData['tenpo'], 0, 8);
            $requestData['tenpo'] = substr($requestData['tenpo'], 8, 5);
        } else {
            $requestData['kigyo'] = $this->getWorkComCode();
            $requestData['tenpo'] = $this->getWorkBrcCode();
        }
        try {
            $this->logger->debug('Tbr180Controller->loadMeisaiShainList：明細の社員リスト取得処理');
            $meisaiShainData = $dao->selectMeisaiShainList($requestData['searchType'], $requestData['createDateTime'], $requestData['kigyo'], $requestData['tenpo'], $requestData['fcMode']);
            $meisaiShainList = [];
            foreach ($meisaiShainData as $key => $row) {
                $item = [
                    'code' => $row['社員CD'],
                    'name' => $row['氏名'],
                ];
                $meisaiShainList[] = $item;
            }
        } catch (AspitException $e) {
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr180Controller->loadMeisaiShainList：明細の社員リスト取得失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('meisaiShainList', 'resultMessage'));
    }

    /**
     * 登録実行処理(帳票出力)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/insertReport で呼ばれる。
     */
    public function insertReport()
    {
        $this->logger->operation('登録実行処理(帳票出力)');
        $this->logger->debug('Tbr180Controller->insertReport：登録実行処理(帳票出力)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData() + [
                'createDateTime' => $this->request->getData('hidCreateDateTime_meisai'),
            ];
        $dao = new Tbr180Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);

        //アクセスログの出力
        $this->logger->access('タイムカード（帳票）');

        try {
            //[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]登録処理
            $this->logger->debug('Tbr180Controller->insertReport：[L_ﾀｲﾑｶｰﾄﾞ_履歴ログ]登録処理');
            $shoriId = $this->transaction(function () use ($dao, $searchFormData) {
                return $dao->registerTimeCardLog($searchFormData, $dao::EXEC_OUTPUT);
            }, $dao->getConnectionNo());

            //操作監視開始
            $createDateTime = date_create('now')->format('Y/m/d H:i:s');
            $opeMonitorDao->insertForBegin($createDateTime);

            //バッチ起動
            $command = Configure::read('Aspit.path.batch.dotNet') . '\TBP180\TBP180.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
            //データ取得成功時アクセスログの出力
            $this->logger->accessSuccess('タイムカード（帳票）');
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr180Controller->insertReport：データ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId', 'createDateTime'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr180/download-file で呼ばれる。
     */
    public function downloadFile()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tbr180Controller->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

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
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => $fileName]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (Exception $e) {
            $this->logger->error('Tbr180Controller->download：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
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
