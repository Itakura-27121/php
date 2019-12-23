<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbr250Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「警告者一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbr250/ と対応。
 *
 * @category Controller
 * @version  Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
 */
class Tbr250Controller extends BaseAspitKintaiController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.12.4';
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    //endregion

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
        //スマートフォンは不可
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う。
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tbr250Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(2016, 0);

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
            if (!$this->isTenpo()) {
                if (!$selectboxTenpoDao->selectExistList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }
            //警告チェック設定の存在チェック
            $dao = new Tbr250Dao($this);
            if (!$dao->selectExistWarningCheckSetting()) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '環境設定より警告設定の登録を行ってください。');
                return;
            }
            //警告カテゴリデータの取得
            $warningCategoryList = $this->getWarningCategoryList();

            //・変数初期化処理
            $now = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $userType = $this->getAspitSession()->workUserType();
            $searchFormData = [
                'fcMode'                   => $this->getFCMode(),
                'minYear',
                'maxYear',
                'targetDate'               => date_create_immutable($now)->format('Y/m/d'),
                'targetGetsudo',
                'targetDateFrom',
                'warningCategoryList'      => $warningCategoryList,
                'warningCategoryListCount' => (string)sizeof($warningCategoryList),
                'warningCategoryListRowSpan',
            ];

            //対象期間(年)の最大・最小
            if ($this->isAspit()) {
                $searchFormData['minYear'] = DateTimeUtility::MIN_YEAR;
                $searchFormData['maxYear'] = DateTimeUtility::MAX_YEAR;
            } else {
                $searchFormData['minYear'] = date_create('-1 year')->format('Y');
                $searchFormData['maxYear'] = date_create('+2 year')->format('Y');
            }

            //警告カテゴリの数から警告表示条件のRowSpanを設定
            if (bcmod($searchFormData['warningCategoryListCount'], '2') === '0') {
                $searchFormData['warningCategoryListRowSpan'] = $searchFormData['warningCategoryListCount'] + 1;
            } else {
                $searchFormData['warningCategoryListRowSpan'] = $searchFormData['warningCategoryListCount'] + 2;
            }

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

            $searchFormData['targetGetsudo'] = $this->getGetsudo($now, $shimeDay, $getsudoFlag);
            $searchFormData['targetDateFrom'] = $this->getGetsudoDate($searchFormData['targetGetsudo'], $shimeDay, $getsudoFlag)['from'];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_GET_OVERTIME_WORK_LIMIT_OVER_FOR_1MONTH_LIST', 'tbr250', 'getOvertimeWorkLimitOverFor1MonthList');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbr250', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tbr250', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_PREVIEW', 'tbr250', 'preview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tbr250', 'waitPreview');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'tbr250', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tbr250', 'waitDownload');
            $this->addJsUrlParameter('URL_KICK_EXE_TBP_280', 'tbr250', 'kickExeTbp280');
            $this->addJsUrlParameter('URL_WAIT_TBP_280', 'tbr250', 'waitTbp280');
            $this->addJsUrlParameter('URL_KICK_EXE_TBP_290', 'tbr250', 'kickExeTbp290');
            $this->addJsUrlParameter('URL_WAIT_TBP_290', 'tbr250', 'waitTbp290');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tbr250', 'loadHistoryLayer');
            $this->addJsStringParameter('USER_TYPE', $userType);
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);
            $this->addJsNumberParameter('WARNING_CATEGORY_LIST_COUNT', $searchFormData['warningCategoryListCount']);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 一か月時間外労働リスト取得。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/getOvertimeWorkLimitOverFor1MonthList で呼ばれる。
     */
    public function getOvertimeWorkLimitOverFor1MonthList()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('一か月時間外労働リスト取得');
        $this->logger->debug('Tbr250Controller->getOvertimeWorkLimitOverFor1MonthList：一か月時間外労働リスト取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tbr250Dao($this);

        try {
            //TODO: 返却データの取得
            $databaseTime = $dao->selectDatabaseTime()->format(DateTimeUtility::DATE_TIME);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbr250Controller->getOvertimeWorkLimitOverFor1MonthList：一か月時間外労働リスト取得エラー', $e);
            $databaseTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('databaseTime'));
    }

    /**
     * 警告カテゴリデータの取得
     */
    public function getWarningCategoryList()
    {
        $this->logger->operation('警告カテゴリデータの取得');
        $this->logger->debug('Tbr250Controller->getWarningCategoryList：警告カテゴリデータの取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbr250Dao($this);
        $warningCategoryList = array();

        try {
            $warningList = $dao->selectWarningList();
            $tmpCategoryCode = $warningList[0]['カテゴリCD'];
            $tmpWarningContent = array('全て', '未選択');

            foreach ($warningList as $key => $row) {
                if ($row['カテゴリCD'] != $tmpCategoryCode) {
                    if ($row['法令フラグ']) {
                        $row['カテゴリ名称'] .= "【法令】";
                    }

                    array_push($warningCategoryList, array(
                        '警告CD'   => $row['警告CD'],
                        '警告内容'   => $tmpWarningContent,
                        'カテゴリCD' => $row['カテゴリCD'],
                        '法令フラグ'  => $row['法令フラグ'],
                        'カテゴリ名称' => $row['カテゴリ名称'],
                    ));

                    $tmpCategoryCode = $row['カテゴリCD'];
                    $tmpWarningContent = array('全て', '未選択');
                }

                array_push($tmpWarningContent, $row['警告内容']);

                if ($row === end($warningList)) {
                    array_push($warningCategoryList, array(
                        '警告CD'   => $row['警告CD'],
                        '警告内容'   => $tmpWarningContent,
                        'カテゴリCD' => $row['カテゴリCD'],
                        '法令フラグ'  => $row['法令フラグ'],
                        'カテゴリ名称' => $row['カテゴリ名称'],
                    ));
                }
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->getWarningCategoryList：警告カテゴリデータの取得エラー', $e);
        }

        return $warningCategoryList;
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tbr250Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・リクエストパラメータチェック
        if (false) { // 検索条件が「対象月度指定」かつ従業員区分が「全員」かつ従業員CDが指定なしの場合
            // 社員・PAの締日を検索する
            if (false) { // 締日が同じでない場合エラー
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'エラーメッセージ');
                return;
            }
        }

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tbr250Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ログテーブルを登録
                $this->logger->debug('Tbr250Controller->loadMeisai：[L_警告者一覧_履歴ログ]登録');
                //TODO: L_警告者一覧_履歴ログ 登録処理
                $this->logger->debug('Tbr250Controller->loadMeisai：[SVB_警告者一覧_勤怠実績_検索条件]登録');
                //TODO: SVB_警告者一覧_勤怠実績_検索条件 登録処理
                $this->logger->debug('Tbr250Controller->loadMeisai：[SVB_警告者一覧_勤怠実績_検索条件_警告表示条件]登録');
                //TODO: SVB_警告者一覧_勤怠実績_検索条件_警告表示条件 登録処理

                //・処理ID取得
                //TODO:登録した[L_警告者一覧_履歴ログ]から処理IDを取得

                //・バッチ起動（TBP250.exe）
                //TODO: バッチ起動処理
                //TODO: バッチ待ち合わせ処理

                //・初回は１ページ目を表示
                $pagingData->page = 1;
            } else {
                //・表示用データ更新
                $this->logger->debug('Tbr250Controller->loadMeisai：[SVB_警告者一覧_勤怠実績]表示用データ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->page = (int)$requestData['page'];
            }

            //・画面表示用データ取得
            $this->logger->debug('Tbr250Controller->loadMeisai：[SVB_警告者一覧_勤怠実績]から表示用データを取得');
            //TODO: 表示用データ取得処理（PagingItemを返す）
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbr250Controller->loadMeisai：明細読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 帳票生成処理。
     *
     * TODO: このサンプルでは、共通関数requestPdf() により帳票生成をバッチ処理にリクエストします。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/preview で呼ばれる。
     */
    public function preview()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票生成処理');
        $this->logger->debug('Tbr250Controller->preview：帳票生成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tbr250Dao($this);
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータを登録
            $dao->insertWorkForPdf($createDateTime);
            //・ワーク抽出ＳＱＬ構築と存在チェック
            $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTime);
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->preview：帳票生成処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $batchId = '';
            $fileName = '';

            //・JSON形式で結果返却
            $this->response->type('json');
            $this->set(compact('resultCode', 'resultMessage', 'batchId', 'fileName'));
            return;
        }
        //・帳票出力要求の送信－＞待ち合わせ用の処理IDの取得
        $result = $this->requestPdf('sample_2.xml', $pdfSql);

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set($result);
    }

    /**
     * 帳票生成待ち合わせ処理。
     *
     * TODO: 帳票生成待ち合わせでは、'batchId' と 'fileName' が必須です。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tbr250Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'batchId'  => '',
            'fileName' => '',
        ];
        $batchId = $requestData['batchId'];
        $fileName = $requestData['fileName'];

        //・バッチ処理の問い合わせ結果取得および、帳票ファイルの存在チェック
        $result = $this->selectBatchStatusAndCheckPdf($batchId, $fileName);

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set($result);
    }

    /**
     * ダウンロード開始処理。
     *
     * TODO: まだダウンロードファイルを作成するサンプルEXEは用意出来ていません。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Tbr250Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $dao = new Tbr250Dao($this);
        $shoriId = '';
        $batchId = '';

        //TODO: 業務要件に応じて実装してください。
        try {
            //・設定リストの取得
            $settingList = $dao->selectSettingList();

            //・トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData, $settingList) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

                //・ワークデータの登録SQLを[Z_バッチ実行SQL]に登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWork($createDateTime, $requestData);
                //・ダウンロードログテーブルに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $requestData, $settingList, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //・ダウンロード用サンプルバッチを起動： SPL070/SPL070.exe 処理ID バッチSQLID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL070' . DS . 'SPL070.exe ' . $shoriId . ' ' . $batchSqlId;
            $this->logger->debug('Tbr250Controller->kickExeDownload：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //・バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->kickExeDownload：ダウンロード開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * TODO: ダウンロード待ち合わせでは、'batchId' と 'shoriId' が必須です。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tbr250Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tbr250Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectDownloadStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・ダウンロードログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbr250Controller->waitDownload：ダウンロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * TBP280バッチ起動。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/kickExeTbp280 で呼ばれる。
     */
    public function kickExeTbp280()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('TBP280バッチ起動');
        $this->logger->debug('Tbr250Controller->kickExeTbp280：TBP280バッチ起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $dao = new Tbr250Dao($this);
        $shoriId = '';
        $batchId = '';

        //画面から検索値を取得
        $requestData = $this->request->getData();

        try {
            //TODO: 以下の部分はサンプルなので、実処理に合わせて修正すること

            //トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

                //ワークデータの登録SQLを[Z_バッチ実行SQL]に登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWork($createDateTime, $requestData);
                //ダウンロードログテーブルに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $requestData, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //・ダミーバッチを起動： Dummy/Dummy.exe 処理ID バッチSQLID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'Dummy' . DS . 'Dummy.exe ' . $shoriId . ' ' . $batchSqlId;
            $this->logger->debug('Tbr250Controller->kickExeTbp280：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }

        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->kickExeTbp280：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/waitTbp280 で呼ばれる。
     */
    public function waitTbp280()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tbr250Controller->waitTbp280：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りや Tbr250Dao からデータ取得など
        //TODO: 帳票待ち合わせ処理ならば、$this->selectBatchStatusAndCheckPdf($this->request->getData('batchId'), $this->request->getData('fileName'));
        $result = [
            'resultCode'    => CODE_SUCCESSFUL,
            'resultMessage' => '',
        ];

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * TBP290バッチ起動。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/kickExeTbp290 で呼ばれる。
     */
    public function kickExeTbp290()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('TBP290バッチ起動');
        $this->logger->debug('Tbr250Controller->kickExeTbp290：TBP290バッチ起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $dao = new Tbr250Dao($this);
        $shoriId = '';
        $batchId = '';

        //画面から検索値を取得
        $requestData = $this->request->getData();

        try {
            //TODO: 以下の部分はサンプルなので、実処理に合わせて修正すること

            //トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

                //ワークデータの登録SQLを[Z_バッチ実行SQL]に登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWork($createDateTime, $requestData);
                //ダウンロードログテーブルに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $requestData, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //・ダミーバッチを起動： Dummy/Dummy.exe 処理ID バッチSQLID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'Dummy' . DS . 'Dummy.exe ' . $shoriId . ' ' . $batchSqlId;
            $this->logger->debug('Tbr250Controller->kickExeTbp290：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }

        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->kickExeTbp290：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/waitTbp290 で呼ばれる。
     */
    public function waitTbp290()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tbr250Controller->waitTbp290：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りや Tbr250Dao からデータ取得など
        //TODO: 帳票待ち合わせ処理ならば、$this->selectBatchStatusAndCheckPdf($this->request->getData('batchId'), $this->request->getData('fileName'));
        $result = [
            'resultCode'    => CODE_SUCCESSFUL,
            'resultMessage' => '',
        ];

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tbr250Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tbr250Dao($this);

        try {
            //[L_警告者一覧_履歴ログ]のレコード取得
            $this->logger->debug('Tbr250Controller->loadHistoryLayer：[L_警告者一覧_履歴ログ]のレコード取得');
            $outputLog = $dao->selectWarningListLog();

            if ($outputLog) {
                //[L_出力履歴ログ_検索条件F]のレコード取得
                $this->logger->debug('Tbr250Controller->loadHistoryLayer：[L_警告者一覧_履歴ログ]のレコード取得');
                $outputLogCondition = $dao->selectWarningListLogCondition();

                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD_OUTPUT_HISTORY;
            }
        } catch (/*AspitException*/ Exception $e) {
            //TODO:daoからAspitExceptionをthrowするようになったら修正
            //$resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbr250Controller->loadHistoryLayer：データ取得失敗；' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'outputLog', 'outputLogCondition'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        //if ($this->isSmartphone()) {
        //    $this->viewTheme = 'Smartphone';
        //}
        //if ($this->isTablet()) {
        //    $this->viewTheme = 'Tablet';
        //}
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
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

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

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
