<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitShiireController;
use App\Controller\Food\Shiire\Dao\Tsr330Dao;
use Cake\Core\Configure;
use Exception;


/**
 * 「電子帳簿」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/shiire/tsr330/ と対応。
 *
 * @category Controller
 * @version  Rev 18.1.10  No.17_002 電子帳簿保存（s-599） 新規作成 by 岩武
 * @version  Rev 18.6.1   月度判定不具合対応・初期値を修正 by 吉村
 * @version  Rev 19.7.25  No.18_015 軽減税率対応(s-57) - ③受発注：出力機能 by 村井
 * @version  Rev 25.1.14  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303） by メーダーヴィ
 * @varsion  Rev 25.6.19  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303）-テストリリース後対応 by 山下
 */
class Tsr330Controller extends BaseAspitShiireController
{
    /** 画面Revision。 */
    const REVISION = '25.6.19';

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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('電子帳簿画面初期表示');
        $this->logger->debug('Tsr330Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(18013, 0);

        //・変数初期化処理
        $minYear = date_create('now')->modify('-11 year')->format('Y');
        $maxYear = date_create('now')->modify('+1 year')->format('Y');
        //前月同日
        $beforeMonth = DateTimeUtility::modifySameDay('today', '-1 month');
        $dao = new Tsr330Dao($this);

        //[M_企業修正]データ取得
        $this->logger->debug('Tsr330Controller->index：[M_企業修正]データ取得');
        $kigyoInfo = $dao->selectReportUseInfo($this->getWorkComCode());
        if (count($kigyoInfo) === 0) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', '当画面はご利用できません。利用されたい場合はアスピット管理者にご連絡ください。');
            return;
        }
        $useReportType = $kigyoInfo['電子帳簿利用帳票'];
        $useReportStartYM = $kigyoInfo['電子帳簿利用開始年月'];

        //電子帳簿利用開始年を設定する
        if ($minYear <= substr($useReportStartYM, 0, 4)) {
            $minYear = substr($useReportStartYM, 0, 4);
        }

        //[M_企業]データ取得
        $this->logger->debug('Tsr330Controller->index：[M_企業]データ取得');
        $shimeDay = $dao->selectShimeDay($this->getWorkComCode());

        //前月同日の月度開始日・月度終了日を取得
        $getsudoDate = $this->getGetsudoDateByDate($beforeMonth->format(DateTimeUtility::DATE), $shimeDay);

        $searchFormData = [
            'shiiresakiCodeFrom_k'      => '',
            'houseShiiresakiCodeFrom_k' => '',
            'shiiresakiCodeFrom_s'      => '',
            'houseShiiresakiCodeFrom_s' => '',
            'tenpoCodeFrom_s'           => '',
            'bumonCodeFrom_s'           => '',
            'eigyoushoCodeFrom_s'       => '',
            'kamokuCodeFrom_s'          => '',
            'voucherNumberFrom_s'       => '',
            'voucherSumAmountFrom_s'    => '',
            'kigyoShokuzaiCodeFrom_s'   => '',
            'shiireTankaFrom_s'         => '',
            'shiireAmountFrom_s'        => '',
            'shiiresakiCodeTo_k'        => '',
            'houseShiiresakiCodeTo_k'   => '',
            'shiiresakiCodeTo_s'        => '',
            'houseShiiresakiCodeTo_s'   => '',
            'tenpoCodeTo_s'             => '',
            'bumonCodeTo_s'             => '',
            'eigyoushoCodeTo_s'         => '',
            'kamokuCodeTo_s'            => '',
            'voucherNumberTo_s'         => '',
            'voucherSumAmountTo_s'      => '',
            'kigyoShokuzaiCodeTo_s'     => '',
            'shiireTankaTo_s'           => '',
            'shiireAmountTo_s'          => '',
            'shiiresakiCodeList_k'      => '',
            'houseShiiresakiCodeList_k' => '',
            'shiiresakiCodeList_s'      => '',
            'houseShiiresakiCodeList_s' => '',
            'tenpoCodeList_s'           => '',
            'bumonCodeList_s'           => '',
            'eigyoushoCodeList_s'       => '',
            'kamokuCodeList_s'          => '',
            'voucherNumberList_s'       => '',
            'kigyoShokuzaiCodeList_s'   => '',
            'shiiresakiName_k'          => '',
            'shiiresakiName_s'          => '',
            'tenpoName_s'               => '',
            'bumonName_s'               => '',
            'eigyoushoName_s'           => '',
            'kamokuName_s'              => '',
            'remarks_s'                 => '',
            'kigyoShokuzaiName_s'       => '',
            'summary_s'                 => '',
            'targetDateFrom_s'          => $getsudoDate['from'],
            'targetDateTo_s'            => $getsudoDate['to'],
            'defaultGetsudo'            => $beforeMonth,
        ];

        // 設定リストの取得
        $settingList = $dao->selectSettingList();

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tsr330', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tsr330', 'loadView03');
        $this->addJsUrlParameter('URL_INSERT_VIEW02', 'tsr330', 'insertView02');
        $this->addJsUrlParameter('URL_INSERT_VIEW03', 'tsr330', 'insertView03');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_VIEW02', 'tsr330', 'updateCheckView02');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_VIEW03', 'tsr330', 'updateCheckView03');
        $this->addJsUrlParameter('URL_GET_OVER_REDUCED_TAX_START_GETSUDO', 'tsr330', 'getOverReducedTaxRateStartGetsudo');
        $this->addJsUrlParameter('URL_GET_OVER_TAX_CALC_METHOD_SWITCH_GETSUDO', 'tsr330', 'getOverTaxCalcMethodSwitchGetsudo');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);
        //・画面固有View変数の初期化
        $this->set(compact('minYear', 'maxYear', 'searchFormData', 'useReportType', 'useReportStartYM', 'settingList'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tsr330Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'subtotalGyotaiCheckBox_k'        => '0',
                'subtotalChikuCheckBox_k'         => '0',
                'subtotalTenpoCheckBox_k'         => '0',
                'subtotalBumonCheckBox_k'         => '0',
                'subtotalEigyoushoCheckBox_k'     => '0',
                'subtotalKamokuCheckBox_k'        => '0',
                'subtotalVoucherCheckBox_k'       => '0',
                'meisaiOutputContentsCheckBox_s'  => '0',
                'meisaiOutputContentsCheckBox2_s' => '0',
                'subtotalGyotaiCheckBox_s'        => '0',
                'subtotalChikuCheckBox_s'         => '0',
                'subtotalTenpoCheckBox_s'         => '0',
                'subtotalBumonCheckBox_s'         => '0',
                'subtotalEigyoushoCheckBox_s'     => '0',
                'subtotalKamokuCheckBox_s'        => '0',
                'subtotalVoucherCheckBox_s'       => '0',
                'tenpoCodeMethod_s'               => '0',
                'bumonCodeMethod_s'               => '0',
                'eigyoushoCodeMethod_s'           => '0',
                'kamokuCodeMethod_s'              => '0',
                'paymentKubunMethod_s'            => '0',
                'voucherKubunMethod_s'            => '0',
                'voucherIssueKubunMethod_s'       => '0',
                'voucherNumberMethod_s'           => '0',
                'voucherSumAmountMethod_s'        => '0',
                'kigyoShokuzaiCodeMethod_s'       => '0',
                'shiireTankaMethod_s'             => '0',
                'shiireAmountMethod_s'            => '0',
                'createDateTime'                  => '',
            ];
        $dao = new Tsr330Dao($this);

        try {
            //指定した期間と軽減税率開始日との関係を判断する
            if ($meisaiFormData['targetDateModeMethod_s'] === '1') {
                $from = sprintf('%04d', $meisaiFormData['targetYMFrom_s_Y']) . '/' . sprintf('%02d', $meisaiFormData['targetYMFrom_s_M']);
                $to = sprintf('%04d', $meisaiFormData['targetYMTo_s_Y']) . '/' . sprintf('%02d', $meisaiFormData['targetYMTo_s_M']);
                $targetDateCheck = $dao->selectTargetDateAndReducedTaxRateStartGetsudo_getsudo($from, $to, $meisaiFormData['reducedTaxRateStartDate']);
            } else {
                $targetDateCheck = $dao->selectTargetDateAndReducedTaxRateStartGetsudo_date($meisaiFormData['targetDateFrom_s'], $meisaiFormData['targetDateTo_s'], $meisaiFormData, $meisaiFormData['reducedTaxRateStartDate']);
            }
            //テーブル区分(1:SVS_電子帳簿, 2:SVS_電子帳簿k)を取得
            $this->logger->debug('Tsr330Controller->loadView02：テーブル区分(1:SVS_電子帳簿, 2:SVS_電子帳簿k)を取得');
            $tableKubun = $dao->selectTableKubun($meisaiFormData['createDateTime']);
            if ($tableKubun === '1') {
                //SVS_電子帳簿
                $reducedTaxRateStartFlag = false;
            } else {
                //SVS_電子帳簿k
                $reducedTaxRateStartFlag = true;
            }
            //注意メッセージの表示判断
            $isShowAttentionMessage = $targetDateCheck === 'over';
            //総ページ数を取得
            if (!$reducedTaxRateStartFlag) {
                $this->logger->debug('Tsr330Controller->loadView02：[SVS_電子帳簿]総ページ数を取得');
                $totalPageNumber = $dao->selectTotalPageNumber_old($meisaiFormData['createDateTime']);
            } else {
                $this->logger->debug('Tsr330Controller->loadView02：[SVS_電子帳簿k]総ページ数を取得');
                $totalPageNumber = $dao->selectTotalPageNumber_reducedTaxRateStart($meisaiFormData['createDateTime']);
            }
            //改ページリスト用のレコード取得
            if (!$reducedTaxRateStartFlag) {
                $this->logger->debug('Tsr330Controller->loadView02：[SVS_電子帳簿]改ページリスト用のレコード取得');
                $newPageUnit = $dao->selectNewPageUnit_old($meisaiFormData['newPageMethod'], $meisaiFormData['createDateTime']);
            } else {
                $this->logger->debug('Tsr330Controller->loadView02：[SVS_電子帳簿k]改ページリスト用のレコード取得');
                $newPageUnit = $dao->selectNewPageUnit_reducedTaxRateStart($meisaiFormData['newPageMethod'], $meisaiFormData['createDateTime']);
            }
            //検索結果表示用のレコード取得
            $pageNumber = $meisaiFormData['pageNumber'];
            if (!$reducedTaxRateStartFlag) {
                $this->logger->debug('Tsr330Controller->loadView02：[SVS_電子帳簿]検索結果表示用のレコード取得');
                $searchResult = $dao->selectSearchResult_old($meisaiFormData['meisaiOutputContentsMethod'], $meisaiFormData['meisaiOutputContentsCheckBox'],
                    $meisaiFormData['createDateTime'], $pageNumber);
            } else {
                $this->logger->debug('Tsr330Controller->loadView02：[SVS_電子帳簿k]検索結果表示用のレコード取得');
                $searchResult = $dao->selectSearchResult_reducedTaxRateStart($meisaiFormData['meisaiOutputContentsMethod'], $meisaiFormData['meisaiOutputContentsCheckBox'],
                    $meisaiFormData['createDateTime'], $pageNumber);
            }
            if ($searchResult) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
                $isShowAttentionMessage = false;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tsr330Controller->loadView02：明細表示処理失敗：' . strval($e));
        }
        $createDateTime = $meisaiFormData['createDateTime'];
        $newPageMethod = $meisaiFormData['newPageMethod'];
        $meisaiOutputContentsMethod = $meisaiFormData['meisaiOutputContentsMethod'];
        $meisaiOutputContentsCheckBox = $meisaiFormData['meisaiOutputContentsCheckBox'];

        //View変数の初期化
        $this->set(compact('searchResult', 'resultCode', 'newPageUnit', 'pageNumber', 'totalPageNumber', 'createDateTime', 'newPageMethod', 'meisaiOutputContentsMethod', 'meisaiOutputContentsCheckBox', 'meisaiFormData', 'isShowAttentionMessage', 'reducedTaxRateStartFlag'));
    }

    /**
     * 出力履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        $this->logger->operation('出力履歴レイヤ表示');
        $this->logger->debug('Tsr330Controller->loadView03：出力履歴レイヤ表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $insertFormData = $this->request->getData();
        $commandType = $insertFormData["commandType"];
        $maxCountView03 = '20,000';
        $dao = new Tsr330Dao($this);

        try {
            //[L_電子帳簿検索実行履歴ログ]のレコード取得
            $this->logger->debug('Tsr330Controller->loadView03：[L_電子帳簿検索実行履歴ログ]のレコード取得');
            $searchLog = $dao->selectSearchLog();
            if ($searchLog) {
                $resultCodeView03 = CODE_SUCCESSFUL;
            } else {
                $resultCodeView03 = CODE_NO_RECORD_OUTPUT_HISTORY;
            }

            //・消費税計算方法切替月度がM_ｺﾝﾄﾛｰﾙ.軽減税率開始日の年月ではない仕入先の存在有無を判定する
            $taxCalcGetsudoChangedShiiresakiExistFlg = $dao->selectExistFlgCalcGetsudoChangedShiiresaki();

            //[L_電子帳簿検索実行履歴ログ_検索条件]のレコード取得
            $this->logger->debug('Tsr330Controller->loadView03：[L_電子帳簿検索実行履歴ログ_検索条件]のレコード取得');
            $searchCondition = $dao->selectSearchCondition();
        } catch (AspitException $e) {
            $resultCodeView03 = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //View変数の初期化
        $this->set(compact('searchLog', 'searchCondition', 'maxCountView03', 'commandType', 'resultCodeView03', 'taxCalcGetsudoChangedShiiresakiExistFlg'));
    }

    /**
     * 登録実行処理(View02)。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/insertView02 で呼ばれる。
     */
    public function insertView02()
    {
        $this->logger->operation('登録実行処理(View02)');
        $this->logger->debug('Tsr330Controller->insertView02：登録実行処理(View02)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'subtotalGyotaiCheckBox_k'        => '0',
                'subtotalChikuCheckBox_k'         => '0',
                'subtotalTenpoCheckBox_k'         => '0',
                'subtotalBumonCheckBox_k'         => '0',
                'subtotalEigyoushoCheckBox_k'     => '0',
                'subtotalKamokuCheckBox_k'        => '0',
                'subtotalVoucherCheckBox_k'       => '0',
                'meisaiOutputContentsCheckBox_s'  => '0',
                'meisaiOutputContentsCheckBox2_s' => '0',
                'subtotalGyotaiCheckBox_s'        => '0',
                'subtotalChikuCheckBox_s'         => '0',
                'subtotalTenpoCheckBox_s'         => '0',
                'subtotalBumonCheckBox_s'         => '0',
                'subtotalEigyoushoCheckBox_s'     => '0',
                'subtotalKamokuCheckBox_s'        => '0',
                'subtotalVoucherCheckBox_s'       => '0',
                'tenpoCodeMethod_s'               => '0',
                'bumonCodeMethod_s'               => '0',
                'eigyoushoCodeMethod_s'           => '0',
                'kamokuCodeMethod_s'              => '0',
                'paymentKubunMethod_s'            => '0',
                'voucherKubunMethod_s'            => '0',
                'voucherIssueKubunMethod_s'       => '0',
                'voucherNumberMethod_s'           => '0',
                'voucherSumAmountMethod_s'        => '0',
                'kigyoShokuzaiCodeMethod_s'       => '0',
                'shiireTankaMethod_s'             => '0',
                'shiireAmountMethod_s'            => '0',
                'createDateTime'                  => '',
            ];
        $dao = new Tsr330Dao($this);
        $shoriID = "";

        try {
            $meisaiFormData['createDateTime'] = date_create('now')->format('Y/m/d H:i:s');
            $createDateTime = $meisaiFormData['createDateTime'];
            $newPageMethod = $meisaiFormData['newPageMethod_s'];
            $meisaiOutputContentsMethod = $meisaiFormData['meisaiOutputContentsMethod_s'];
            if ($meisaiFormData['meisaiOutputContentsMethod_s'] === '5') {
                $meisaiOutputContentsCheckBox = $meisaiFormData['meisaiOutputContentsCheckBox_s'];
            } else {
                $meisaiOutputContentsCheckBox = $meisaiFormData['meisaiOutputContentsCheckBox2_s'];
            }
            //[WS_電子帳簿_検索条件_仕入帳]ワークデータを作成
            $this->logger->debug('Tsr330Controller->insertView02：[WS_電子帳簿_検索条件_仕入帳]ワークデータを作成');
            $dao->insertShiireWorkBySearchCriteria($meisaiFormData['createDateTime'], $meisaiFormData);

            //[L_電子帳簿検索実行履歴ログ]ログデータを作成
            $this->logger->debug('Tsr330Controller->insertView02：[L_電子帳簿検索実行履歴ログ]ログデータを作成');
            $shoriID = $this->transaction(function () use ($dao, $meisaiFormData) {
                return $dao->insertShiireDisplayLogBySearchCriteria($meisaiFormData['createDateTime'], $meisaiFormData);
            }, $dao->getConnectionNo());

            //バッチ起動
            $command = Configure::read('Aspit.path.batch.dotNet') . '\TSP340\TSP340.exe ' . $shoriID;
            $result = $this->requestBatchCommand($command);

            $resultCode = 0;
            $resultMessage = '';
            $batchId = $result['batchId'];
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tsr330Controller->insertView02：ワーク、ログデータ登録失敗：' . strval($e));
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'createDateTime', 'newPageMethod', 'meisaiOutputContentsMethod', 'meisaiOutputContentsCheckBox', 'shoriID', 'batchId'));
    }

    /**
     * 登録実行処理(VIEW03)。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/insertView03 で呼ばれる。
     */
    public function insertView03()
    {
        $this->logger->operation('登録実行処理(VIEW03)');
        $this->logger->debug('Tsr330Controller->insertView03：登録実行処理(VIEW03)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $insertFormData = $this->request->getData()
            + [
                'subtotalGyotaiCheckBox_k'        => '0',
                'subtotalChikuCheckBox_k'         => '0',
                'subtotalTenpoCheckBox_k'         => '0',
                'subtotalBumonCheckBox_k'         => '0',
                'subtotalEigyoushoCheckBox_k'     => '0',
                'subtotalKamokuCheckBox_k'        => '0',
                'subtotalVoucherCheckBox_k'       => '0',
                'meisaiOutputContentsCheckBox_s'  => '0',
                'meisaiOutputContentsCheckBox2_s' => '0',
                'subtotalGyotaiCheckBox_s'        => '0',
                'subtotalChikuCheckBox_s'         => '0',
                'subtotalTenpoCheckBox_s'         => '0',
                'subtotalBumonCheckBox_s'         => '0',
                'subtotalEigyoushoCheckBox_s'     => '0',
                'subtotalKamokuCheckBox_s'        => '0',
                'subtotalVoucherCheckBox_s'       => '0',
                'tenpoCodeMethod_s'               => '0',
                'bumonCodeMethod_s'               => '0',
                'eigyoushoCodeMethod_s'           => '0',
                'kamokuCodeMethod_s'              => '0',
                'paymentKubunMethod_s'            => '0',
                'voucherKubunMethod_s'            => '0',
                'voucherIssueKubunMethod_s'       => '0',
                'voucherNumberMethod_s'           => '0',
                'voucherSumAmountMethod_s'        => '0',
                'kigyoShokuzaiCodeMethod_s'       => '0',
                'shiireTankaMethod_s'             => '0',
                'shiireAmountMethod_s'            => '0',
                'createDateTime'                  => '',
            ];
        $dao = new Tsr330Dao($this);
        $shoriID = "";

        try {
            //処理IDが未発行(再表示ではない)場合はワークとログの登録およびバッチ起動を行う
            if (!$this->notEmpty($insertFormData['shoriID'])) {
                $insertFormData['createDateTime'] = date_create('now')->format('Y/m/d H:i:s');
                if ($insertFormData['dummyTabPage'] === "1") {
                    //[WS_電子帳簿_検索条件_買掛元帳]ワークデータを作成
                    $this->logger->debug('Tsr330Controller->insertView03：[WS_電子帳簿_検索条件_買掛元帳]ワークデータを作成');
                    $dao->insertKaikakeWorkBySearchCriteria($insertFormData['createDateTime'], $insertFormData);
                } else {
                    //[WS_電子帳簿_検索条件_仕入帳]ワークデータを作成
                    $this->logger->debug('Tsr330Controller->insertView03：[WS_電子帳簿_検索条件_仕入帳]ワークデータを作成');
                    $dao->insertShiireWorkBySearchCriteria($insertFormData['createDateTime'], $insertFormData);
                }

                // プレビュー、ダウンロード押下時はログデータを登録
                switch ($insertFormData['commandType']) {
                    case "1":
                        // プレビュー
                        $this->logger->debug('Tsr330Controller->insertView03：[L_電子帳簿検索実行履歴ログ]ログデータを作成(プレビュー)');
                        if ($insertFormData['dummyTabPage'] === "1") {
                            // 買掛元帳
                            $shoriID = $this->transaction(function () use ($dao, $insertFormData) {
                                return $dao->insertKaikakeLogBySearchCriteria($insertFormData['createDateTime'], $insertFormData);
                            }, $dao->getConnectionNo());
                        } else {
                            // 仕入帳
                            $shoriID = $this->transaction(function () use ($dao, $insertFormData) {
                                return $dao->insertShiirePreviewDownloadLogBySearchCriteria($insertFormData['createDateTime'], "2", $insertFormData);
                            }, $dao->getConnectionNo());
                        }
                        break;
                    case "2":
                        // ダウンロード
                        $this->logger->debug('Tsr330Controller->insertView03：[L_電子帳簿検索実行履歴ログ]ログデータを作成(ダウンロード)');
                        $shoriID = $this->transaction(function () use ($dao, $insertFormData) {
                            return $dao->insertShiirePreviewDownloadLogBySearchCriteria($insertFormData['createDateTime'], "3", $insertFormData);
                        }, $dao->getConnectionNo());
                        break;
                }

                //バッチ起動
                $command = Configure::read('Aspit.path.batch.dotNet') . '\TSP340\TSP340.exe ' . $shoriID;
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
            } else {
                $shoriID = $insertFormData['shoriID'];
            }
            //登録成功
            $resultCode = 0;
            $resultMessage = '';
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tsr330Controller->insertView03：ワーク、ログデータ登録失敗：' . strval($e));
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriID', 'batchId'));
    }

    /**
     * 処理ステータス更新チェック処理(View02)。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/updateCheckView02 で呼ばれる。
     */
    public function updateCheckView02()
    {
        $this->logger->operation('処理ステータス更新チェック処理(View02)');
        $this->logger->debug('Tsr330Controller->updateCheckView02：処理ステータス更新チェック処理(View02)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $insertFormData = $this->request->getData();
        $dao = new Tsr330Dao($this);
        $maxCountView02 = "5,000";

        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($insertFormData['batchId'])) {
                $result = $this->selectBatchStatus($insertFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tsr330Controller->updateCheckView02：バッチ起動失敗：' . $result['resultMessage']);
                    $exeStatusFlag = 'retry';
                    $resultMessage = $result['resultMessage'];
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'exeStatusFlag'));
                    return;
                }
            }

            //[L_電子帳簿検索実行履歴ログ]より処理ステータスを取得
            $this->logger->debug('Tsr330Controller->updateCheckView02：[L_電子帳簿検索実行履歴ログ]より処理ステータスを取得');
            $shoriStatus = $dao->selectShoriStatus($insertFormData['shoriID']);

            //データチェック
            if ($shoriStatus >= 100) {
                switch ($shoriStatus) {
                    case 100:
                        $exeStatusFlag = 'success';
                        $resultMessage = '';
                        break;
                    case 996:
                        $exeStatusFlag = 'error';
                        $resultMessage = $this->getMessage(CODE_SQL_TIMEOUT);
                        break;
                    case 997:
                        $exeStatusFlag = 'error';
                        $resultMessage = '表示件数 ' . $maxCountView02 . '件 をオーバーしました。条件を絞って再度検索してください。';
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
            $this->logger->error('Tsr330Controller->updateCheckView02：処理ステータス取得失敗：' . strval($e));
        }
        //View変数の初期化
        $this->set(compact('resultMessage', 'exeStatusFlag'));
    }

    /**
     * 処理ステータス更新チェック処理(VIEW03)。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/updateCheckView03 で呼ばれる。
     */
    public function updateCheckView03()
    {
        $this->logger->operation('処理ステータス更新チェック処理(VIEW03)');
        $this->logger->debug('Tsr330Controller->updateCheckView03：処理ステータスチェック処理(VIEW03)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $insertFormData = $this->request->getData();
        $dao = new Tsr330Dao($this);
        $isBatchErr = false;

        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($insertFormData['batchId'])) {
                $result = $this->selectBatchStatus($insertFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tsr330Controller->updateCheckView03：バッチ起動失敗：' . $result['resultMessage']);
                    $resultCode = $result['resultCode'];
                    $resultMessage = $result['resultMessage'];
                    $isRedisplay = false;
                    $isBatchErr = true;
                    //View変数の初期化
                    $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
                    return;
                }
            }

            //[L_電子帳簿検索実行履歴ログ]より処理ステータスを取得
            $this->logger->debug('Tsr330Controller->updateCheckView03：[L_電子帳簿検索実行履歴ログ]より処理ステータスを取得');
            $shoriStatus = $dao->selectShoriStatus($insertFormData['shoriID']);

            // 処理IDが100未満の場合は再表示
            if ($shoriStatus < 100) {
                $isRedisplay = true;
            } else {
                $isRedisplay = false;
            }

            //取得成功
            $resultCode = 0;
            $resultMessage = '';
        } catch (AspitException $e) {
            //取得失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tsr330Controller->updateCheckView03：処理ステータス取得失敗：' . strval($e));
        }
        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
    }

    /**
     * 軽減税率開始月度を跨ぐ範囲指定かどうかを確認。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/getOverReducedTaxRateStartGetsudo で呼ばれる。
     */
    public function getOverReducedTaxRateStartGetsudo()
    {
        $requestData = $this->request->getData();
        $requestData += [
            'shiiresakiCodeFrom' => '',
            'shiiresakiCodeTo'   => '',
            'shiiresakiCodeList' => '',
            'shiiresakiName'     => '',
        ];

        $dao = new Tsr330Dao($this);
        try {
            $result = '';
            switch ($requestData['dummyTabPage']) {
                case '1': // 買掛元帳タブ
                    $targetYearFrom = $requestData['targetYearFrom_k'];
                    $targetMonthFrom = $requestData['targetMonthFrom_k'];
                    $tmp = (int)$requestData['targetMonthFrom_k'] + (int)$requestData['targetPeriod_k'] - 1;
                    if ($tmp > 12) {
                        $targetYearTo = (int)$requestData['targetYearFrom_k'] + 1;
                        $targetMonthTo = $tmp - 12;
                    } else {
                        $targetYearTo = $requestData['targetYearFrom_k'];
                        $targetMonthTo = $tmp;
                    }
                    $from = sprintf('%04d', (string)$targetYearFrom) . '/' . sprintf('%02d', (string)$targetMonthFrom);
                    $to = sprintf('%04d', (string)$targetYearTo) . '/' . sprintf('%02d', (string)$targetMonthTo);
                    $result = $dao->selectTargetDateAndReducedTaxRateStartGetsudo_getsudo($from, $to, $requestData['reducedTaxRateStartDate']);
                    break;
                case '2': // 仕入帳タブ
                    if ($requestData['targetDateModeMethod_s'] === '1') {
                        $targetYearFrom = $requestData['targetYMFrom_s_Y'];
                        $targetMonthFrom = $requestData['targetYMFrom_s_M'];
                        $targetYearTo = $requestData['targetYMTo_s_Y'];
                        $targetMonthTo = $requestData['targetYMTo_s_M'];
                        $from = sprintf('%04d', (string)$targetYearFrom) . '/' . sprintf('%02d', (string)$targetMonthFrom);
                        $to = sprintf('%04d', (string)$targetYearTo) . '/' . sprintf('%02d', (string)$targetMonthTo);
                        $result = $dao->selectTargetDateAndReducedTaxRateStartGetsudo_getsudo($from, $to, $requestData['reducedTaxRateStartDate']);
                    } else {
                        $result = $dao->selectTargetDateAndReducedTaxRateStartGetsudo_date($requestData['targetDateFrom_s'], $requestData['targetDateTo_s'], $requestData, $requestData['reducedTaxRateStartDate']);
                    }
                    break;
            }
            if ($result === 'over') {
                $isOver = '1';
            } else {
                $isOver = '0';
            }
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'isOver'));
    }

    /**
     * 消費税計算方法切替月度を跨ぐ範囲指定かどうかを確認。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/getOverTaxCalcMethodSwitchGetsudo で呼ばれる。
     */
    public function getOverTaxCalcMethodSwitchGetsudo()
    {
        $requestData = $this->request->getData();
        $requestData += [
            'shiiresakiCodeFrom' => '',
            'shiiresakiCodeTo'   => '',
            'shiiresakiCodeList' => '',
            'shiiresakiName'     => '',
        ];

        $dao = new Tsr330Dao($this);
        try {
            $result = '';
            switch ($requestData['dummyTabPage']) {
                case '1': // 買掛元帳タブ
                    $targetYearFrom = $requestData['targetYearFrom_k'];
                    $targetMonthFrom = $requestData['targetMonthFrom_k'];
                    $tmp = (int)$requestData['targetMonthFrom_k'] + (int)$requestData['targetPeriod_k'] - 1;
                    if ($tmp > 12) {
                        $targetYearTo = (int)$requestData['targetYearFrom_k'] + 1;
                        $targetMonthTo = $tmp - 12;
                    } else {
                        $targetYearTo = $requestData['targetYearFrom_k'];
                        $targetMonthTo = $tmp;
                    }
                    $from = sprintf('%04d', (string)$targetYearFrom) . '/' . sprintf('%02d', (string)$targetMonthFrom);
                    $to = sprintf('%04d', (string)$targetYearTo) . '/' . sprintf('%02d', (string)$targetMonthTo);
                    $result = $dao->selectTargetDateAndTaxCalcMethodSwitchGetsudo_getsudo($from, $to, $requestData);
                    break;
                case '2': // 仕入帳タブ
                    if ($requestData['targetDateModeMethod_s'] === '1') {
                        $targetYearFrom = $requestData['targetYMFrom_s_Y'];
                        $targetMonthFrom = $requestData['targetYMFrom_s_M'];
                        $targetYearTo = $requestData['targetYMTo_s_Y'];
                        $targetMonthTo = $requestData['targetYMTo_s_M'];
                        $from = sprintf('%04d', (string)$targetYearFrom) . '/' . sprintf('%02d', (string)$targetMonthFrom);
                        $to = sprintf('%04d', (string)$targetYearTo) . '/' . sprintf('%02d', (string)$targetMonthTo);
                        $result = $dao->selectTargetDateAndTaxCalcMethodSwitchGetsudo_getsudo($from, $to, $requestData);
                    } else {
                        $result = $dao->selectTargetDateAndTaxCalcMethodSwitchGetsudo_date($requestData['targetDateFrom_s'], $requestData['targetDateTo_s'], $requestData);
                    }
                    break;
            }
            if ($result === 'over') {
                $isOver = '1';
            } else {
                $isOver = '0';
            }
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'isOver'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr330/download-file で呼ばれる。
     */
    public function downloadFile()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tsr330Controller->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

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
            $this->logger->error('Tsr330Controller->download：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    //↓以下の３つは各画面で個別に実装する事。

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodController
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
     * @see \App\Controller\Food\BaseAspitFoodController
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
     * @see \App\Controller\Food\BaseAspitFoodController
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
