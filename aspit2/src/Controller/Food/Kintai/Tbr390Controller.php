<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbr390Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「有休管理表」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbr390/ と対応。
 *
 * @category Controller
 * @version  Rev 23.8.18  V2A9-276 有休管理新機能の追加（s-1106） 新規作成 by 吉村
 */
class Tbr390Controller extends BaseAspitKintaiController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.8.18.';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** ワーク登録上限件数 */
    const INSERT_LIMIT = 10000;
    /** 帳票履歴表示日数　直近7日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 7;
    /** 表示順：従業員コード */
    const SORT_ORDER_EMPLOYEE = 1;
    /** 表示順：部署コード／従業員コード */
    const SORT_ORDER_BUSHO_EMPLOYEE = 2;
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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tbr390Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(2019, 0);

            //・変数初期化処理
            $dao = new Tbr390Dao($this);

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・システム年度の取得
            $sysNendo = $dao->selectSysNendo();
            $this->logger->debug('Tbr390Controller->index：$sysNendo＝' . $sysNendo);

            //・有休取得目標警告月数の取得
            $monthCount = $dao->selectMonthCount();
            $this->logger->debug('Tbr390Controller->index：$monthCount＝' . $monthCount);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_KICK_EXE_CREATE_WORK', 'tbr390', 'kickExeCreateWork');
            $this->addJsUrlParameter('URL_WAIT_CREATE_WORK', 'tbr390', 'waitCreateWork');
            $this->addJsUrlParameter('URL_KICK_EXE_PREVIEW', 'tbr390', 'kickExePreview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tbr390', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbr390', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_PAID_HOLIDAY_HISTORY', 'tmf611', 'loadLayerPaidHolidayHistory', 'food/master');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tbr390', 'loadHistoryLayer');
            $this->addJsNumberParameter('SYSTEM_NENDO', $sysNendo);
            $this->addJsNumberParameter('SORT_ORDER_BUSHO_EMPLOYEE', Tbr390Controller::SORT_ORDER_BUSHO_EMPLOYEE);

            //・JSON形式で結果返却
            $this->set(compact('sysNendo', 'monthCount'));
        } catch (AspitException $e) {
            $this->logger->error('Tbr390Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * ワーク生成用Exe起動。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/kickExeCreateWork で呼ばれる。
     */
    public function kickExeCreateWork()
    {
        $this->logger->operation('ワーク生成用Exe起動');
        $this->logger->debug('Tbr390Controller->kickExeCreateWork：ワーク生成用Exe起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() +
            [
                'createDateTime' => date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS),
                'nendo'          => '',
                'kigyo'          => '0',
                'tenpo'          => [],
                'busho'          => [],
                'employeeKubun'  => '9',
                'employeeCode'   => '',
                'filterUnused'   => '0',
                'sortOrder'      => Tbr390Controller::SORT_ORDER_EMPLOYEE,
                'outputBusho'    => '0',
            ];
        $dao = new Tbr390Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $resultCode = -1;
        $resultMessage = '';
        $batchId = '';

        try {
            //・ワークに処理対象従業員を登録（※[TMP_店舗別勤怠基本]のレコード作成も行う）
            $this->logger->debug('Tbr390Controller->kickExeCreateWork：[WB_有休管理表]へワークデータ登録');
            if ($dao->insertWBPaidHolidayKanriHyoByCriteria($requestData) > Tbr390Controller::INSERT_LIMIT) {
                //上限オーバー
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
                $resultMessage = $this->getMessage($resultCode, Tbr390Controller::INSERT_LIMIT);
            }
            if ($resultCode < 0 && !$dao->selectExistWBPaidHolidayKanriHyo($requestData['createDateTime'])) {
                //０件
                $resultCode = CODE_NO_RECORD;
                $resultMessage = $this->getMessage($resultCode);
            }
            if ($resultCode < 0) {
                //・ワークに抽出条件を登録
                $this->logger->debug('Tbr390Controller->kickExeCreateWork：[W_抽出条件]へワークデータ登録');
                $dao->insertWConditionByCriteria($requestData);

                //・有休管理表バッチを起動： TBP390/TBP390.exe 実行区分（1:検索実行） バッチ処理ID プレビューログID ワーク作成日時 AspitId
                $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP390' . DS . 'TBP390.exe 1 {batchId} 0 "' . $requestData['createDateTime'] . '" "' . $this->getAspitSession()->aspitId() . '"';
                $this->logger->debug('Tbr390Controller->kickExeCreateWork：バッチ起動：' . $command);
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
                if ($batchId === '') {
                    $resultCode = $result['resultCode'];
                } else {
                    $resultCode = CODE_SUCCESSFUL;
                }
                $resultMessage = $result['resultMessage'];
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr390Controller->kickExeCreateWork：ワーク生成用Exe起動エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'createDateTime'));
    }

    /**
     * ワーク生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/waitCreateWork で呼ばれる。
     */
    public function waitCreateWork()
    {
        $this->logger->operation('ワーク生成待ち合わせ処理');
        $this->logger->debug('{ProgramId}Controller->waitCreateWork：ワーク生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['batchId' => ''];

        //・バッチ処理の問い合わせ結果を取得（resultCode、resultMessage、processingRate）
        $batchStatus = $this->selectBatchStatus($requestData['batchId']);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];
        $status = +$batchStatus['processingRate'];
        if ($status > 100 && empty($resultMessage)) {
            $resultMessage = $this->getMessage(CODE_COMMAND_ERROR);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'status'));
    }

    /**
     * 帳票生成処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/kickExePreview で呼ばれる。
     */
    public function kickExePreview()
    {
        $this->logger->operation('帳票生成処理');
        $this->logger->debug('Tbr390Controller->kickExePreview：帳票生成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() +
            [
                'createDateTime'     => '',
                'nendo'              => '',
                'kigyo'              => '0',
                'kigyoName'          => '',
                'tenpo'              => [],
                'tenpoFirstSelected' => '',
                'busho'              => [],
                'bushoFirstSelected' => '',
                'employeeKubun'      => '9',
                'employeeCode'       => '',
                'filterUnused'       => '0',
                'sortOrder'          => Tbr390Controller::SORT_ORDER_EMPLOYEE,
                'outputBusho'        => '0',
                'selectedPageCode'   => '0',
                'selectedTenpoName'  => '',
                'selectedBushoCode'  => '0',
                'selectedBushoName'  => '',
            ];
        $dao = new Tbr390Dao($this);
        $resultCode = -1;
        $resultMessage = '';
        $batchId = '';
        $shoriId = '';

        try {
            if ($requestData['createDateTime']) {
                //ワーク作成済：出力のみ
                $execKubun = '2';
            } else {
                //プレビュー：ワーク作成と出力
                $execKubun = '3';
                $requestData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS);
                //・ワークに処理対象従業員を登録
                $this->logger->debug('Tbr390Controller->kickExePreview：[WB_有休管理表]へワークデータ登録');
                if ($dao->insertWBPaidHolidayKanriHyoByCriteria($requestData) > Tbr390Controller::INSERT_LIMIT) {
                    //上限オーバー
                    $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
                    $resultMessage = $this->getMessage($resultCode, Tbr390Controller::INSERT_LIMIT);
                }
            }
            if ($resultCode < 0 && !$dao->selectExistWBPaidHolidayKanriHyo($requestData['createDateTime'])) {
                //０件
                $resultCode = CODE_NO_RECORD;
                $resultMessage = $this->getMessage($resultCode);
            }
            if ($resultCode < 0) {
                //・帳票出力形式の設定値取得
                $configurePdfData = $dao->selectConfigurePdfData();
                //・ワークに抽出条件を登録
                $this->logger->debug('Tbr390Controller->kickExeCreateWork：[W_抽出条件]へワークデータ登録');
                $dao->insertWConditionByCriteria($requestData, $configurePdfData);
            }
            if ($resultCode < 0) {
                //プレビューログテーブルに登録
                $shoriId = $dao->insertPreviewLogTables($requestData['createDateTime'], $requestData, $this->getProgramId());

                //・有休管理表バッチを起動： TBP390/TBP390.exe 実行区分（2:出力のみ、3:プレビュー） バッチ処理ID プレビューログID ワーク作成日時 AspitId
                $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP390' . DS . 'TBP390.exe ' . $execKubun . ' {batchId} ' . $shoriId . ' "' . $requestData['createDateTime'] . '" "' . $this->getAspitSession()->aspitId() . '"';
                $this->logger->debug('Tbr390Controller->kickExeCreateWork：バッチ起動：' . $command);
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
                if ($batchId === '') {
                    $resultCode = $result['resultCode'];
                } else {
                    $resultCode = CODE_SUCCESSFUL;
                }
                $resultMessage = $result['resultMessage'];
                if ($resultCode !== CODE_SUCCESSFUL) {
                    //・バッチエラー時、ログから削除
                    $dao->deletePreviewLogTables($shoriId);
                }
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr390Controller->kickExeCreateWork：帳票生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
    }

    /**
     * 帳票生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        $this->logger->operation('帳票生成待ち合わせ処理');
        $this->logger->debug('Tbr390Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tbr390Dao($this);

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
            $this->logger->error('Tbr390Controller->waitPreview：帳票生成待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * TBP390.exeによる[WB_有休管理表]作成後に呼ばれる前提
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tbr390Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() +
            [
                'createDateTime' => '',
                'nendo'          => '',
                'kigyo'          => '0',
                'tenpo'          => [],
                'busho'          => [],
                'employeeKubun'  => '9',
                'employeeCode'   => '',
                'filterUnused'   => '0',
                'sortOrder'      => Tbr390Controller::SORT_ORDER_EMPLOYEE,
                'outputBusho'    => '0',
                'pageCode'       => '',
            ];
        $dao = new Tbr390Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        $monthCount = 3;
        $pageList = [];
        $detailDataList = [];

        try {
            //・有休取得目標警告月数の取得
            $monthCount = $dao->selectMonthCount();

            //・ワークデータのレコードを取得
            $this->logger->debug('Tbr390Controller->loadMeisai：[WB_有休管理表]ワークデータからページリストを取得');
            $pageList = $dao->selectPageList($requestData);
            if ($this->notEmpty($pageList)) {
                if ($requestData['pageCode'] === '') {
                    $requestData['pageCode'] = array_key_first($pageList);
                }

                $this->logger->debug('Tbr390Controller->loadMeisai：[WB_有休管理表]ワークデータのレコードを取得');
                $detailDataList = $dao->selectDetailDataList($requestData);
                if ($this->notEmpty($requestData['employeeCode'])) {
                    $requestData['employeeName'] = sprintf('(%s)%s', $requestData['employeeCode'], $detailDataList[0]['氏名']);
                } else {
                    $requestData['employeeName'] = '';
                }
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbr390Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'monthCount', 'pageList', 'detailDataList'));
    }

    /**
     * 出力履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('出力履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tbr390Controller->loadHistoryLayer：出力履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbr390Dao($this);
        $previewLogList = [];
        $previewCriteriaList = [];
        $previewKeepDays = Tbr390Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Tbr390Controller->loadHistoryLayer：プレビューログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $previewKeepDays);
            if ($previewLogList) {
                $this->logger->debug('Tbr390Controller->loadHistoryLayer：プレビュー検索条件テーブルのレコード取得');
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
            $this->logger->error('Tbr390Controller->loadHistoryLayer：出力履歴レイヤHTML読み込み処理エラー', $e);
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
    public function beforeRender(Event $event): ?Response
    {
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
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
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
