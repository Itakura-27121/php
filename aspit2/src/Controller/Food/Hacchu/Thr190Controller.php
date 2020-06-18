<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Hacchu;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitHacchuController;
use App\Controller\Food\Hacchu\Dao\Thr190Dao;
use App\Controller\Food\Hacchu\Item\Thr190Define;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「入荷予定／発注実績一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/hacchu/thr190/ と対応。
 *
 * @category Controller
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */
class Thr190Controller extends BaseAspitHacchuController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '20.6.15';
    /** 帳票履歴表示日数　直近3日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 3;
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
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/hacchu/thr190/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Thr190Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(8014, 0);

            //・変数初期化処理
            $dao = new Thr190Dao($this);
            $today = date_create_immutable('today');
            $searchFormData = [
                'minYear'         => $today->modify('-1 year')->format(DateTimeUtility::FORMAT_YEAR),
                'maxYear'         => $today->modify('+1 year')->format(DateTimeUtility::FORMAT_YEAR),
                'targetDateFrom'  => $today->format(DateTimeUtility::DATE),
                'nouhinDateLabel' => '納品日',
                'hideKingaku'     => false,
                'workUserType'    => $this->getAspitSession()->workUserType(),
            ];
            if ($this->isAspit()) {
                //管理者は4年前までの日付も指定可能
                $searchFormData['minYear'] -= 3;
            }

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if ($this->getFCMode() === FcMode::FC_SEE || $this->getFCMode() === FcMode::FC_SER) {
                //-->企業リストの存在チェック
                if (!$dao->selectExistKigyoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                    return;
                }
            }
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }
            //-->科目リストの存在チェック
            if (!$dao->selectExistKamokuList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '科目'));
                return;
            }
            //-->仕入先リストの存在チェック
            if (!$dao->selectExistShiiresakiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
                return;
            }

            //・納品日ラベルを取得する
            $searchFormData['nouhinDateLabel'] = $dao->selectNouhinDateLabel();
            //・入荷予定金額非表示区分を取得する
            $searchFormData['hideKingaku'] = $dao->selectHideKingaku($this->getFCMode());

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'thr190', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'thr190', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_KICK_EXE_CREATE_WORK', 'thr190', 'kickExeCreateWork');
            $this->addJsUrlParameter('URL_WAIT_CREATE_WORK', 'thr190', 'waitCreateWork');
            $this->addJsUrlParameter('URL_KICK_EXE_PREVIEW', 'thr190', 'kickExePreview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'thr190', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'thr190', 'loadHistoryLayer');
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);
            $this->addJsStringParameter('NOUHIN_DATE_LABEL', $searchFormData['nouhinDateLabel']);
            $this->addJsStringParameter('EXCLUDE_SHOKUZAI_LIST_STRING', implode(',', Thr190Define::getSortOrderListExcludeShokuzai()));

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Thr190Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thr190/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Thr190Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() +
            [
                'dataKubun'               => Thr190Define::DATA_KUBUN_HACCHU_RESULT,
                'showHacchuComment'       => '0',
                'unitKubun'               => Thr190Define::UNIT_KUBUN_HACCHU,
                'showShokuzaiCode'        => Thr190Define::SHOW_KUBUN_HIDE,
                'meisaiDataKubun'         => Thr190Define::MEISAI_DATA_KUBUN_QUANTITY,
                'targetDateFrom'          => '',
                'targetDateRange'         => '7',
                'kigyo'                   => '',
                'kigyoName'               => '',
                'tenpo'                   => '',
                'tenpoName'               => '',
                'bumon'                   => '',
                'bumonName'               => '',
                'kamoku'                  => '',
                'kamokuName'              => '',
                'shiiresaki'              => '',
                'shiiresakiName'          => '',
                'sortOrder_normal'        => '',
                'sortOrder_hacchuComment' => '',
                'fcmode'                  => $this->getFCMode(),
                'tenpoKubun'              => $this->getTenpoKubun(),
                'baseDate'                => $this->getBaseDate(),
                'createDateTime'          => '',
            ];
        $requestData['sortOrder'] = $requestData['showHacchuComment'] ? $requestData['sortOrder_hacchuComment'] : $requestData['sortOrder_normal'];
        $dao = new Thr190Dao($this);
        $aspitSession = $this->getAspitSession();
        $workUserType = $aspitSession->workUserType();
        $colList = [];
        $detailList = [];

        try {
            $nouhinDateLabel = $dao->selectNouhinDateLabel();
            $date = date_create_immutable($requestData['targetDateFrom']);
            for ($diff = 0; $diff < $requestData['targetDateRange']; $diff++) {
                $colList[] = $date->modify("+{$diff} day");
            }

            //TODO: 後で実装
            $dataL1 = ['text' => '部門：999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'list' => []];
            $dataL2 = ['text' => '科目：999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'list' => []];
            $dataL3 = ['text' => '仕入先：99999999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'list' => []];
            $dataL4 = ['commentList' => [], 'list' => []];
            $dataL4['commentList'][] = ['date' => '99/99', 'week' => 'Ｎ', 'comment' => ['ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ']];
            $dataL4['commentList'][] = ['date' => '99/99', 'week' => 'Ｎ', 'comment' => ['ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ']];
            $row = [
                'rowCode'       => 'XXXXXXXXXXXXX',
                'rowName'       => 'ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ',
                'totalQuantity' => '1',
                'totalKingaku'  => '100',
                'unitName'      => 'ＮＮＮＮ',
            ];
            $quantityList = ['99.9', '0', '2.5', '10', '12', '10.3', '1'];
            $kingakuList = ['99,999', '0', '1,000', '1', '10,000', '2', '1'];
            foreach ($colList as $idx => $date) {
                $row[$date->format(DateTimeUtility::DATE) . 'Quantity'] = $quantityList[$idx];
                $row[$date->format(DateTimeUtility::DATE) . 'Kingaku'] = $kingakuList[$idx];
            }
            $dataL4['list'][] = $row;
            $dataL4['list'][] = $row;
            $dataL3['list'][] = $dataL4;
            $dataL2['list'][] = $dataL3;
            $dataL3 = ['text' => '仕入先：99999999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'list' => []];
            $dataL4 = ['commentList' => [], 'list' => []];
            $row = [
                'rowCode'       => 'XXXXXXXXXXXXX',
                'rowName'       => 'ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ',
                'totalQuantity' => '71',
                'totalKingaku'  => '777',
                'unitName'      => 'ＮＮＮＮ',
            ];
            $quantityList = ['0', '1', '2.5', '33', '4.4', '55.3', '6.1'];
            $kingakuList = ['0', '1,111', '22', '333', '4', '55,555', '66'];
            foreach ($colList as $idx => $date) {
                $row[$date->format(DateTimeUtility::DATE) . 'Quantity'] = $quantityList[$idx];
                $row[$date->format(DateTimeUtility::DATE) . 'Kingaku'] = $kingakuList[$idx];
            }
            $dataL4['list'][] = $row;
            $dataL4['list'][] = $row;
            $dataL4['list'][] = $row;
            $dataL4['list'][] = $row;
            $dataL3['list'][] = $dataL4;
            $dataL2['list'][] = $dataL3;
            $dataL1['list'][] = $dataL2;
            $detailList[] = $dataL1;
            $dataL1 = ['text' => '部門：999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'list' => []];
            $dataL2 = ['text' => '科目：999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'list' => []];
            $dataL3 = ['text' => '仕入先：99999999 ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ', 'list' => []];
            $dataL4 = ['commentList' => [], 'list' => []];
            $row = [
                'rowCode'       => 'XXXXXXXXXXXXX',
                'rowName'       => 'ＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮＮ',
                'totalQuantity' => '99,999.9',
                'totalKingaku'  => '99,999,999',
                'unitName'      => 'ＮＮＮＮ',
            ];
            $quantityList = ['0', '1', '99,999.9', '33', '4.4', '55.3', '6.1'];
            $kingakuList = ['99,999', '0', '99,999,999', '1', '10,000', '2', '1'];
            foreach ($colList as $idx => $date) {
                $row[$date->format(DateTimeUtility::DATE) . 'Quantity'] = $quantityList[$idx];
                $row[$date->format(DateTimeUtility::DATE) . 'Kingaku'] = $kingakuList[$idx];
            }
            $dataL4['list'][] = $row;
            $dataL4['list'][] = $row;
            $dataL4['list'][] = $row;
            $dataL3['list'][] = $dataL4;
            $dataL2['list'][] = $dataL3;
            $dataL1['list'][] = $dataL2;
            $detailList[] = $dataL1;


            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Thr190Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'workUserType'
            , 'nouhinDateLabel'
            , 'colList'
            , 'detailList'
        ));
    }

    /**
     * ワーク生成用Exe起動。
     *
     * URL:/ASPIT_BASE/food/hacchu/thr190/kickExeCreateWork で呼ばれる。
     */
    public function kickExeCreateWork()
    {
        $this->logger->operation('ワーク生成用Exe起動');
        $this->logger->debug('Thr190Controller->kickExeCreateWork：ワーク生成用Exe起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() +
            [
                'dataKubun'               => Thr190Define::DATA_KUBUN_HACCHU_RESULT,
                'showHacchuComment'       => '0',
                'unitKubun'               => Thr190Define::UNIT_KUBUN_HACCHU,
                'showShokuzaiCode'        => Thr190Define::SHOW_KUBUN_HIDE,
                'meisaiDataKubun'         => Thr190Define::MEISAI_DATA_KUBUN_QUANTITY,
                'targetDateFrom'          => '',
                'targetDateRange'         => '7',
                'kigyo'                   => '',
                'kigyoName'               => '',
                'tenpo'                   => '',
                'tenpoName'               => '',
                'bumon'                   => '',
                'bumonName'               => '',
                'kamoku'                  => '',
                'kamokuName'              => '',
                'shiiresaki'              => '',
                'shiiresakiName'          => '',
                'sortOrder_normal'        => '',
                'sortOrder_hacchuComment' => '',
                'fcmode'                  => $this->getFCMode(),
                'tenpoKubun'              => $this->getTenpoKubun(),
                'baseDate'                => $this->getBaseDate(),
                'createDateTime'          => '',
            ];
        $requestData['sortOrder'] = $requestData['showHacchuComment'] ? $requestData['sortOrder_hacchuComment'] : $requestData['sortOrder_normal'];
        $dao = new Thr190Dao($this);
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
        $aspitId = $this->getAspitSession()->aspitId();
        $batchId = '';

        try {
            //トランザクション処理
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・抽出条件を登録（[W_バッチ連携抽出条件]、[W_バッチ連携抽出条件_選択店舗]）
                $dao->insertWBatchCriteria($createDateTime, $requestData);
            }, $dao->getConnectionNo());

            //・入荷予定／発注実績一覧バッチを起動： THP190/THP190.exe 実行区分 バッチ処理ID 0 "抽出条件ワーク作成日時" "AspitId"
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'THP190' . DS . 'THP190.exe ' . Thr190Define::CREATE_WORK . ' {batchId} 0 "' . $createDateTime . '" "' . $aspitId . '"';
            $this->logger->debug('Thr190Controller->kickExeCreateWork：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitException $e) {
            $this->logger->error('Thr190Controller->kickExeCreateWork：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'createDateTime'));
    }

    /**
     * ワーク生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thr190/waitCreateWork で呼ばれる。
     */
    public function waitCreateWork()
    {
        $this->logger->operation('ワーク生成待ち合わせ処理');
        $this->logger->debug('Thr190Controller->waitCreateWork：ワーク生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $batchId = $this->request->getData('batchId', '');
        $createDateTime = $this->request->getData('createDateTime', '');

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];
        if ($resultCode === CODE_COMMAND_ERROR) {
            $status = (int)LStatusCode::NG;
        } else {
            $status = (int)$batchStatus['processingRate'];
            if (!$resultMessage) {
                switch ($batchStatus['processingRate']) {
                    case LStatusCode::NO_DATA:
                        $resultMessage = $this->getMessage(CODE_NO_RECORD);
                        break;
                    case LStatusCode::NG:
                        $resultMessage = $this->getMessage(CODE_COMMAND_ERROR);
                        break;
                }
            }
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'createDateTime', 'status'));
    }

    /**
     * 帳票生成用Exe起動。
     *
     * URL:/ASPIT_BASE/food/hacchu/thr190/kickExePreview で呼ばれる。
     */
    public function kickExePreview()
    {
        $this->logger->operation('帳票生成用Exe起動');
        $this->logger->debug('Thr190Controller->kickExePreview：帳票生成用Exe起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() +
            [
                'dataKubun'               => Thr190Define::DATA_KUBUN_HACCHU_RESULT,
                'showHacchuComment'       => '0',
                'unitKubun'               => Thr190Define::UNIT_KUBUN_HACCHU,
                'showShokuzaiCode'        => Thr190Define::SHOW_KUBUN_HIDE,
                'meisaiDataKubun'         => Thr190Define::MEISAI_DATA_KUBUN_QUANTITY,
                'targetDateFrom'          => '',
                'targetDateRange'         => '7',
                'kigyo'                   => '',
                'kigyoName'               => '',
                'tenpo'                   => '',
                'tenpoName'               => '',
                'bumon'                   => '',
                'bumonName'               => '',
                'kamoku'                  => '',
                'kamokuName'              => '',
                'shiiresaki'              => '',
                'shiiresakiName'          => '',
                'sortOrder_normal'        => '',
                'sortOrder_hacchuComment' => '',
                'fcmode'                  => $this->getFCMode(),
                'tenpoKubun'              => $this->getTenpoKubun(),
                'baseDate'                => $this->getBaseDate(),
                'createDateTime'          => '',
            ];
        $dao = new Thr190Dao($this);
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
        $aspitId = $this->getAspitSession()->aspitId();
        $shoriId = '';
        $batchId = '';

        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・帳票出力形式の設定値取得
                $configurePdfData = $dao->selectConfigurePdfData();
                //・抽出条件を登録（[W_バッチ連携抽出条件]、[W_バッチ連携抽出条件_選択店舗]）
                $dao->insertWBatchCriteria($createDateTime, $requestData, $configurePdfData);
                //・プレビューログテーブルに保存
                return $dao->insertPreviewLogTables($createDateTime, $requestData, $this->getProgramId());
            }, $dao->getConnectionNo());

            //・入荷予定／発注実績一覧バッチを起動： THP190/THP190.exe 実行区分 バッチ処理ID ログ処理ID "抽出条件ワーク作成日時" "AspitId"
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'THP190' . DS . 'THP190.exe 3 {batchId} ' . $shoriId . ' "' . $createDateTime . '" "' . $aspitId . '"';
            $this->logger->debug('Thr190Controller->kickExePreview：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //・バッチエラー時、ログから削除
                $dao->deletePreviewLogTables($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Thr190Controller->kickExePreview：帳票生成用Exe起動エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 帳票生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thr190/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        $this->logger->operation('帳票生成待ち合わせ処理');
        $this->logger->debug('Thr190Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Thr190Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectPreviewStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・プレビューログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Thr190Controller->waitPreview：帳票生成待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thr190/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Thr190Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Thr190Dao($this);
        $previewKeepDays = Thr190Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Thr190Controller->loadHistoryLayer：プレビューログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $previewKeepDays);
            if ($previewLogList) {
                $this->logger->debug('Thr190Controller->loadHistoryLayer：プレビュー検索条件テーブルのレコード取得');
                $previewCriteriaList = $dao->selectPreviewCriteria($this->getFCMode(), $previewKeepDays);
            }

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($previewLogList as $previewLog) {
                if ($previewLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($previewLog['作成日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Thr190Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'previewKeepDays'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定
        if ($this->isSmartphone()) {
            $this->viewTheme = 'Smartphone';
        }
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
