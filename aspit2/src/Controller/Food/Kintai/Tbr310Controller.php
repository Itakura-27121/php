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
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbr310Dao;
use Cake\Core\Exception\Exception;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「研修者一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbr310/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.22  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 *            Rev 18.11.1  No.17_088 勤怠大改修PJ_2次（s-682） by 川村
 *            Rev 20.5.27  No.112  テストデータ作成自動化 by 力久
 *            Rev 24.8.20  V2A9-856 iOS17・Android13対応（s-1248）by 高栁
 * @version  Rev 25.5.20  V2A9-1176 研修者一覧の検索条件追加改修（s-1397） by 松本
 */
class Tbr310Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '25.5.20a';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 20;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //[SVB_研修者一覧].[研修完了ﾌﾗｸﾞ]
    /** @var string 研修完了ﾌﾗｸﾞ：チェックなし */
    const TRAINING_END_FLAG_CHECK_NONE = '0';
    /** @var string 研修完了ﾌﾗｸﾞ：チェックあり */
    const TRAINING_END_FLAG_CHECK = '1';
    /** @var string 研修完了ﾌﾗｸﾞ：チェック不可 */
    const TRAINING_END_FLAG_CHECK_IMPOSSIBLE = '9';

    //[SVB_研修者一覧].[研修期間区分]
    /** @var string 研修期間区分：設定なし */
    const TRAINING_TERM_SETTING_NONE = '9';

    //出力履歴レイヤ表示対象過去日数
    const KEEP_DAYS = 3;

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
     * URL:/ASPIT_BASE/food/kintai/tbr310/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('「研修者一覧」画面初期表示');
        $this->logger->debug('Tbr310Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2009, 0);
        try {
            //・変数初期化処理
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $now = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $searchFormData = [
                'pageLimit' => self::PAGE_LIMIT_DEFAULT,
                'minYear'   => date_create_immutable($now)->modify('-1 year')->format('Y'),
                'maxYear'   => date_create_immutable($now)->modify('+1 year')->format('Y'),
                'fcmode'    => $this->getFCMode(),
                'now'       => $now,
            ];
            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if ($this->getFCMode() === FcMode::FC_SEE) {
                //企業リストの存在チェック
                $selectboxKigyoDao = new SelectboxKigyoDao($this);
                if (!$selectboxKigyoDao->selectExistList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                    return;
                }
            }
            //店舗リストの存在チェック
            $tenpoListCriteria = $criteria;
            if ($this->isTenpo()) {
                $tenpoListCriteria += ['codeFrom' => $this->getWorkBrcCode(), 'codeTo' => $this->getWorkBrcCode()];
            }
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            if (!$selectboxTenpoDao->selectExistList($tenpoListCriteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //[M_勤怠基本]の存在チェック
            $dao = new Tbr310Dao($this);
            $existKintaiMaster = $dao->selectExistKintaiMaster($this->getWorkComCode());
            if (!$existKintaiMaster) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_INSERT_WORK_LOG', 'tbr310', 'insertWorkLog');
            $this->addJsUrlParameter('URL_INSERT_LOG_OUTPUT', 'tbr310', 'insertLogOutput');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SEARCH', 'tbr310', 'loadMeisaiSearch');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_CONFIRM', 'tbr310', 'loadMeisaiConfirm');
            $this->addJsUrlParameter('URL_LOAD_LAYER_OUTPUT_LOG', 'tbr310', 'loadLayerOutputLog');
            $this->addJsUrlParameter('URL_UPDATE', 'tbr310', 'update');
            $this->addJsUrlParameter('URL_WAIT_FOR_MEISAI', 'tbr310', 'waitForMeisai');
            $this->addJsUrlParameter('URL_WAIT_FOR_OUTPUT', 'tbr310', 'waitForOutput');
            $this->addJsUrlParameter('URL_INSERT_REPORT', 'tbr020', 'insertReport');
            $this->addJsUrlParameter('URL_UPDATE_CHECK_REPORT', 'tbr020', 'updateCheckView02');
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tbr310Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
            return;
        }
    }

    /**
     * ログ登録処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr310/insertWorkLog で呼ばれる。
     */
    public function insertWorkLog()
    {
        $this->logger->operation('ログ登録処理');
        $this->logger->debug('Tbr310Controller->insertWorkLog：ログ登録処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => ''
            ];
        switch ($meisaiFormData['shoriMode']) {
            case 'search':
                //アクセスログの出力
                $this->logger->access('研修者一覧');
                break;
            case 'preview':
                //アクセスログの出力
                $this->logger->access('研修者一覧（帳票）');
                break;
        }
        //'kigyo' をマージ
        if ($meisaiFormData['fcmode'] !== FcMode::FC_SEE) {
            //ジーログオン時以外、選択企業CDに自企業CDを格納
            $meisaiFormData += ['kigyo' => $this->getWorkComCode()];
        }

        $dao = new Tbr310Dao($this);
        try {
            //TMP_店舗別勤怠基本の登録
            //企業リスト取得
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            $kigyoList = $selectboxKigyoDao->selectList($criteria);
            foreach ($kigyoList as $kigyoKey => $kigyoRow) {
                //店舗リスト取得
                $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'kigyoCode' => $kigyoRow['code']];
                $selectboxTenpoDao = new SelectboxTenpoDao($this);
                $tenpoList = $selectboxTenpoDao->selectList($criteria);
                $tenpoCodeList = array();
                $tenpoCodeList[] = '0'; //0は企業設定
                foreach ($tenpoList as $tenpoKey => $tenpoRow) {
                    $tenpoCodeList[] = $tenpoRow['code'];
                }
                //[TMP_店舗別勤怠基本]データ登録
                $this->logger->debug('Tbr310Controller->insertWorkLog：[TMP_店舗別勤怠基本]データ登録');
                $KintaiMasterDao = new KintaiMasterDao($this);
                $KintaiMasterDao->selectTmpKintaiMaster($kigyoRow['code'], $tenpoCodeList);
            }
            if (!(!$meisaiFormData['shoriMode'] === 'search' && !$meisaiFormData['shoriMode'] === 'preview')) {
                //　検索 / プレビュー押下時
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);

                if (!$this->notEmpty($meisaiFormData['employeeCode'])) {
                    // 未指定なら'0'にする
                    $meisaiFormData['employeeCode'] = '0';
                } else {
                    //従業員名取得
                    $meisaiFormData['employeeName'] = $dao->selectEmployeeInfo($meisaiFormData['kigyo'], $meisaiFormData['employeeCode']);
                }
                //ワークテーブルの削除・登録
                $dao->registerTraineeResultListSearchCondition($meisaiFormData);

                // ログテーブルの登録／処理IDの取得
                $shoriId = $this->transaction(function () use ($dao, $meisaiFormData) {
                    //出力形式取得
                    $aspitSession = $this->getAspitSession();
                    $configurePdfDao = new ConfigurePdfDao($this);
                    $configureSetData = $configurePdfDao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), 'tbr310');

                    $shoriId = $dao->registerTraineeListLog($meisaiFormData, $configureSetData);
                    return $shoriId;
                });
                $this->logger->debug('tbr310->insertWorkLog：処理ID = ' . $shoriId);
                // [WZ_操作監視履歴]レコード登録処理
                $operationMonitorHistoryDao = new WZOperationMonitorHistoryDao($this);
                $operationMonitorHistoryDao->insertForBegin(date_create_immutable($meisaiFormData['createDateTime'])->format(DateTimeUtility::DATE_TIME));

                // 実行対象のバッチEXEを取得
                $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP310' . DS . 'TBP310.exe ' . $shoriId;
                //バッチ起動
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr310Controller->insertWorkLog：ログ登録処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'meisaiFormData'));
    }

    /**
     * 待ち合わせ処理（検索実行）。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr310/waitForMeisai で呼ばれる。
     */
    public function waitForMeisai()
    {
        $this->logger->operation('待ち合わせ処理（検索実行）');
        $this->logger->debug('Tbr310Controller->waitForMeisai：待ち合わせ処理（検索実行）：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $shoriId = $meisaiFormData['shoriId'];
        $batchId = $meisaiFormData['batchId'];

        $dao = new Tbr310Dao($this);
        try {
            $getData = $dao->selectTraineeListHistoryLogByStatus($shoriId);
            $status = $getData['処理ｽﾃｰﾀｽ'];

            // バッチの状態を取得
            $batchStatus = $this->selectBatchStatus($batchId);
            $resultCode = $batchStatus['resultCode'];

        } catch (AspitException $e) {
            $this->logger->error('Tbr310Controller->waitForPreview：帳票待ち合わせ要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $status = '999';
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'shoriId', 'status'));
    }

    /**
     * 明細表示処理（検索実行）。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr310/loadMeisaiSearch で呼ばれる。
     */
    public function loadMeisaiSearch()
    {
        $this->logger->operation('明細表示処理（検索実行）');
        $this->logger->debug('Tbr310Controller->loadMeisaiSearch：明細表示処理（検索実行）：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => ''
            ];
        //'kigyo' をマージ
        if ($meisaiFormData['fcmode'] !== FcMode::FC_SEE) {
            //ジーログオン時以外、選択企業CDに自企業CDを格納
            $meisaiFormData += ['kigyo' => $this->getWorkComCode()];
        }


        if (!$this->notEmpty($meisaiFormData['employeeCode'])) {
            // 未指定なら'0'にする
            $meisaiFormData['employeeCode'] = '0';
        }

        $dao = new Tbr310Dao($this);
        $pagingData = new PagingItem();
        try {
            $meisaiFormData['targetGetsudo'] = $meisaiFormData['now'];
            $meisaiFormData['minYear'] = date_create_immutable($meisaiFormData['now'])->modify('-2 year')->format('Y');
            $meisaiFormData['maxYear'] = date_create_immutable($meisaiFormData['now'])->modify('+1 year')->format('Y');

            if ($meisaiFormData['shoriMode'] === 'pagination') {
                $traineeList = [];
                for ($i = 0; $i < (int)$meisaiFormData['detailCount']; $i++) {
                    if ($meisaiFormData['trainingEndFlag_' . $i] !== self::TRAINING_END_FLAG_CHECK_IMPOSSIBLE) {
                        //チェック可( 0 or 1 )の研修者をリスト化
                        $traineeList[] = [
                            'trainingEndFlag'       => $meisaiFormData['trainingEndFlag_' . $i],
                            'selectTrainingEndDate' => $meisaiFormData['selectTrainingEndDate_' . $i],
                            'shainCode'             => $meisaiFormData['shainCode_' . $i],
                        ];
                    }
                }
                if ($traineeList) {
                    //[SVB_研修者実績一覧]の更新処理
                    $dao->updateTraineeListFirstRow($meisaiFormData['createDateTime'], $meisaiFormData['kigyo'], $meisaiFormData['tenpo'], $traineeList);
                }
            }
            if ($meisaiFormData['shoriMode'] === 'search') {
                // [WZ_操作監視履歴]レコード更新処理
                $operationMonitorHistoryDao = new WZOperationMonitorHistoryDao($this);
                $operationMonitorHistoryDao->updateForEnd(date_create_immutable($meisaiFormData['createDateTime'])->format(DateTimeUtility::DATE_TIME));

                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;

                //引継ぎ用の店舗CD（初回はカンマ区切り）
                if ($meisaiFormData['tenpo'] && !in_array('0', $meisaiFormData['tenpo'])) {
                    $tenpoCode = implode(',', $meisaiFormData['tenpo']);
                } else {
                    $tenpoCode = '0';
                }
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];

                //引継ぎ用の店舗CD
                $tenpoCode = $meisaiFormData['tenpo'];
            }

            //[SVB_研修者実績一覧]のレコードを取得
            $this->logger->debug('Tbr310Controller->loadMeisaiSearch：[SVB_研修者一覧]のレコードを取得');
            $pagingData = $dao->selectMeisaiPagingItem($meisaiFormData, $pagingData);

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $tempPagingData = $pagingData->data;
                foreach ($tempPagingData as &$row) {
                    //研修完了日設定リスト
                    if ($row['前回出勤日'] !== '‐') {
                        $row['研修完了日設定リスト'][$row['前回出勤日']] = $row['前回出勤日'];
                    }
                    $row['研修完了日設定リスト'][$row['研修完了日']] = $row['研修完了日'];
                    //実績値単位
                    if ($row['研修期間区分'] === ShainMaster::TRAINING_TERM_KUBUN_ENTRY_TERM) {
                        //在籍期間
                        if ($row['研修在籍期間月日区分'] === ShainMaster::TRAINING_ENTRY_TERM_KUBUN_MONTH) {
                            //月
                            $row['実績値単位'] = ' ヶ月';
                        } else {
                            //日
                            $row['実績値単位'] = ' 日';
                        }
                    } elseif ($row['研修期間区分'] === ShainMaster::TRAINING_TERM_KUBUN_WORK_DAY) {
                        //勤怠日数
                        $row['実績値単位'] = ' 日';
                    } elseif ($row['研修期間区分'] === ShainMaster::TRAINING_TERM_KUBUN_WORK_TIME) {
                        //勤怠時間
                        $row['実績値単位'] = ' 時間';
                    } else {
                        //研修者情報なし
                        $row['実績値単位'] = '';
                    }
                    //研修完了日実績値
                    if ((string)((float)$row['研修完了日実績値']) === '0') {
                        $row['研修完了日実績値'] = '';
                    } else {
                        $row['研修完了日実績値'] = (string)((float)$row['研修完了日実績値']) . $row['実績値単位'];
                    }
                    //前回出勤日実績値
                    if ((string)((float)$row['前回出勤日実績値']) === '0') {
                        $row['前回出勤日実績値'] = '‐';
                    } else {
                        $row['前回出勤日実績値'] = (string)((float)$row['前回出勤日実績値']) . $row['実績値単位'];
                    }
                    //出力時点実績値
                    if ($row['研修期間区分'] === self::TRAINING_TERM_SETTING_NONE) {
                        //研修期間区分：設定なし
                        $row['出力時点実績値'] = '';
                    } else {
                        $row['出力時点実績値'] = (string)((float)$row['出力時点実績値']) . $row['実績値単位'];
                    }
                }
                $pagingData->data = $tempPagingData;

                $resultCode = CODE_SUCCESSFUL;
                //データ取得成功時アクセスログの出力
                $this->logger->accessSuccess('研修者一覧');
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData', 'tenpoCode'));
    }

    /**
     * 明細表示処理（確認）。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr310/loadMeisaiConfirm で呼ばれる。
     */
    public function loadMeisaiConfirm()
    {
        $this->logger->operation('明細表示処理（確認）');
        $this->logger->debug('Tbr310Controller->loadMeisaiConfirm：明細表示処理（確認）：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => '',
            ];
        $dao = new Tbr310Dao($this);
        try {
            $traineeList = [];

            for ($i = 0; $i < (int)$meisaiFormData['detailCount']; $i++) {
                $traineeList[] = [
                    'trainingEndFlag'       => $meisaiFormData['trainingEndFlag_' . $i],
                    'selectTrainingEndDate' => $meisaiFormData['selectTrainingEndDate_' . $i],
                    'shainCode'             => $meisaiFormData['shainCode_' . $i],
                ];
            }
            if ($traineeList) {
                //[SVB_研修者実績一覧]の更新処理
                $dao->updateTraineeListFirstRow($meisaiFormData['createDateTime'], $meisaiFormData['kigyo'], $meisaiFormData['tenpo'], $traineeList);
            }

            //[SVB_研修者一覧]のレコードを取得 / WHERE 研修完了ﾌﾗｸﾞ = 1
            $this->logger->debug('Tbr310Controller->loadMeisaiConfirm：[SVB_研修者実績一覧]のレコードを取得');
            $meisaiDataList = $dao->selectMeisaiDataList($meisaiFormData);

            if (!$meisaiDataList) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
                foreach ($meisaiDataList as &$row) {
                    //実績値単位
                    if ($row['研修期間区分'] === ShainMaster::TRAINING_TERM_KUBUN_ENTRY_TERM) {
                        //在籍期間
                        if ($row['研修在籍期間月日区分'] === ShainMaster::TRAINING_ENTRY_TERM_KUBUN_MONTH) {
                            //月
                            $row['実績値単位'] = ' ヶ月';
                        } else {
                            //日
                            $row['実績値単位'] = ' 日';
                        }
                    } elseif ($row['研修期間区分'] === ShainMaster::TRAINING_TERM_KUBUN_WORK_DAY) {
                        //勤怠日数
                        $row['実績値単位'] = ' 日';
                    } elseif ($row['研修期間区分'] === ShainMaster::TRAINING_TERM_KUBUN_WORK_TIME) {
                        //勤怠時間
                        $row['実績値単位'] = ' 時間';
                    } else {
                        //研修者情報なし
                        $row['実績値単位'] = '';
                    }
                    //研修完了日実績値
                    if ((string)((float)$row['研修完了日実績値']) !== '0') {
                        if ($row['選択研修完了日'] === $row['研修完了日']) {
                            $row['研修完了日実績値'] = (string)((float)$row['研修完了日実績値']) . $row['実績値単位'];
                        } else {
                            $row['研修完了日実績値'] = (string)((float)$row['前回出勤日実績値']) . $row['実績値単位'];
                        }
                    } else {
                        $row['研修完了日実績値'] = '';
                    }
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('meisaiDataList', 'resultCode', 'meisaiFormData'));
    }

    /**
     * ログ登録処理（研修完了処理対象者一覧を出力する）。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr310/insertLogOutput で呼ばれる。
     */
    public function insertLogOutput()
    {
        $this->logger->operation('ログ登録処理（研修完了処理対象者一覧を出力する）');
        $this->logger->debug('Tbr310Controller->insertLogOutput：ログ登録処理（研修完了処理対象者一覧を出力する）：' . var_export($this->request->getData(), TRUE));
        //アクセスログの出力
        $this->logger->access('研修者一覧（帳票）');
        //・変数初期化処理
        $registerShoriId = $this->request->getData('shoriId');

        try {
            // ログテーブルの登録／処理IDの取得
            $shoriId = $this->transaction(function () use ($registerShoriId) {
                //出力形式取得
                $aspitSession = $this->getAspitSession();
                $configurePdfDao = new ConfigurePdfDao($this);
                $configureSetData = $configurePdfDao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), 'tbr310');
                $dao = new Tbr310Dao($this);
                $shoriId = $dao->registerTraineeListLogByOutput($registerShoriId, $configureSetData);
                return $shoriId;
            });
            $this->logger->debug('tbr310->insertLogOutput：処理ID = ' . $shoriId);

            // 実行対象のバッチEXEを取得
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP310' . DS . 'TBP310.exe ' . $shoriId;
            //バッチ起動
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            $resultCode = $result['resultCode'];
            //データ取得成功時アクセスログの出力
            $this->logger->accessSuccess('研修者一覧（帳票）');

        } catch (AspitException $e) {
            $this->logger->error('Tbr310Controller->insertWorkLog：ログ登録処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'shoriId', 'batchId'));
    }

    /**
     * 待ち合わせ処理（研修完了処理対象者一覧を出力する）。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr310/waitForOutput で呼ばれる。
     */
    public function waitForOutput()
    {
        $this->logger->operation('待ち合わせ処理（研修完了処理対象者一覧を出力する）');
        $this->logger->debug('Tbr310Controller->waitForOutput：待ち合わせ処理（研修完了処理対象者一覧を出力する）：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $shoriId = $meisaiFormData['shoriId'];
        $batchId = $meisaiFormData['batchId'];

        $dao = new Tbr310Dao($this);
        try {
            $getData = $dao->selectTraineeListHistoryLogByStatus($shoriId);
            $status = $getData['処理ｽﾃｰﾀｽ'];
            $fileName = $getData['ﾌｧｲﾙ名称'];

            // バッチの状態を取得
            $batchStatus = $this->selectBatchStatus($batchId);
            $resultCode = $batchStatus['resultCode'];

        } catch (AspitException $e) {
            $this->logger->error('Tbr310Controller->waitForOutput：帳票待ち合わせ要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $status = '999';
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'shoriId', 'status', 'fileName'));
    }

    /**
     * 出力履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr310/loadLayerOutputLog で呼ばれる。
     */
    public function loadLayerOutputLog()
    {
        $this->logger->operation('出力履歴レイヤ表示');
        $this->logger->debug('Tbr310Controller->loadLayerOutputLog：出力履歴レイヤ表示処理' . var_export($this->request->getData(), TRUE));

        //レイヤを開いた日付
        $openTimestamp = date_create_immutable('now')->getTimestamp();

        $requestData = $this->request->getData()
            + [
                'createDateTime' => ''
            ];
        $createDateTime = $requestData['createDateTime'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tbr310Dao($this);
        try {
            //[L_研修者実績一覧_履歴ログ]を取得する。
            $resultLogList = $dao->selectTraineeListHistoryLog($requestData['fcmode'], self::KEEP_DAYS);
            if ($resultLogList) {
                //[L_出力履歴ログ_検索条件F]を取得する。
                $resultSearchList = $dao->selectTraineeListHistoryLogCriteria($requestData['fcmode'], 'tbr310', self::KEEP_DAYS);
                //色クラス追加
                foreach ($resultLogList as $index => $row) {
                    if ($row['処理ｽﾃｰﾀｽ'] < '100') {
                        $colorClass = 'status-processing';
                    } elseif ($row['処理ｽﾃｰﾀｽ'] >= '998') {
                        $colorClass = 'status-error';
                    } else {
                        $colorClass = '';
                    }
                    $resultLogList[$index] += [
                        '処理ｽﾃｰﾀｽ名称色クラス' => $colorClass
                    ];
                }
                if ($shoriId) {
                    $status = $resultLogList[0]['処理ｽﾃｰﾀｽ'];
                    if ($status >= '100') {
                        // [WZ_操作監視履歴]レコード更新処理
                        $operationMonitorHistoryDao = new WZOperationMonitorHistoryDao($this);
                        $operationMonitorHistoryDao->updateForEnd(date_create_immutable($createDateTime)->format(DateTimeUtility::DATE_TIME));
                        //データ取得成功時アクセスログの出力
                        $this->logger->accessSuccess('研修者一覧（帳票）');
                    }
                }
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            } else {
                $resultCode = CODE_NO_RECORD_OUTPUT_HISTORY;
                $resultMessage = $this->getMessage($resultCode);
            }

        } catch (AspitException $e) {
            $this->logger->error('Tbr310Controller->loadLayerOutputLog：出力履歴レイヤ表示処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'resultLogList', 'resultSearchList', 'shoriId', 'createDateTime', 'openTimestamp'));
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr310/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('明細更新処理');
        $this->logger->debug('Tbr310Controller->update：明細更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbr310Dao($this);
        try {
            $this->transaction(function () use ($dao, $requestData) {
                //[M_社員][B_勤怠実績F]の更新処理
                $dao->updateShainMasterKintaiResult($requestData['kigyo'], $requestData['createDateTime']);
            }, $dao->getConnectionNo());

            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbr310Controller->update：dao->updateShainMasterKintaiResult失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 帳票出力処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tbr310/download で呼ばれる。
     *
     * @return Response
     * @throws AspitException
     */
    public function download()
    {
        $this->logger->operation('帳票出力処理');
        $this->logger->debug('Tbr310Controller->download：帳票出力処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $fileName = $requestData['fileName'];
        $isFileServer = $requestData['isFileServer'];
        try {
            if ($fileName) {
                if ($isFileServer) {
                    $filePath = AspitPath::getPathOfFileServerPdf() . DS . $fileName;
                } else {
                    $filePath = AspitPath::getPathOfPdf() . DS . $fileName;
                }
                //URLエンコード
                $fileName = urlencode($fileName);
                //・ダウンロード処理
                $response = $this->response->withFile($filePath, ['download' => true, 'name' => $fileName]);
                // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
                return $response;
            } else {
                throw new AspitException('ファイル情報取得エラー');
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr310Controller->download：帳票出力処理エラー', $e);
            throw $e;
        } catch (Exception $e) {
            $this->logger->error('Tbr310Controller->download：帳票出力処理エラー', $e);
            throw new AspitException('帳票出力処理エラー', CODE_UNEXPECTED_ERROR, $e);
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
