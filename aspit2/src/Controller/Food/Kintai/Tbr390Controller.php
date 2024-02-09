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
    const REVISION = '23.8.18';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_KICK_EXE_TBP390', 'tbr390', 'kickExeTbp390');
            $this->addJsUrlParameter('URL_WAIT_TBP390', 'tbr390', 'waitTbp390');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbr390', 'loadMeisai');
            $this->addJsUrlParameter('URL_PREVIEW_MEISAI', 'tbr390', 'previewMeisai');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tbr390', 'loadHistoryLayer');
            $this->addJsNumberParameter('SORT_ORDER_BUSHO_EMPLOYEE', Tbr390Controller::SORT_ORDER_BUSHO_EMPLOYEE);

        } catch (AspitException $e) {
            $this->logger->error('Tbr390Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 有休管理表バッチ起動処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/kickExeTbp390 で呼ばれる。
     */
    public function kickExeTbp390()
    {
        $this->logger->operation('有休管理表バッチ起動処理');
        $this->logger->debug('Tbr390Controller->kickExeTbp390：有休管理表バッチ起動処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() +
            [
                'createDateTime' => date_create_immutable()->format(DateTimeUtility::DATE_TIME),
                'kigyo'          => '0',
                'tenpo'          => '',
                'busho'          => '',
                'employeeKubun'  => '9',
                'employeeCode'   => '',
                'filterUnused'   => '',
                'sortOrder'      => Tbr390Controller::SORT_ORDER_EMPLOYEE,
                'outputBusho'    => '',
            ];
        $dao = new Tbr390Dao($this);
        $batchId = '';

        try {
            //・ワークに処理対象従業員を登録
            $this->logger->debug('Tbr390Controller->kickExeTbp390：[WB_有休管理表]へワークデータ登録');
            $dao->insertWBPaidHolidayKanriHyoByCriteria($requestData);

            if ($dao->selectExistWBPaidHolidayKanriHyo($requestData['createDateTime'])) {
                //・ワークに抽出条件を登録
                $this->logger->debug('Tbr390Controller->kickExeTbp390：[W_抽出条件]へワークデータ登録');
                $dao->insertWConditionByCriteria($requestData);

                //・有休管理表バッチを起動： TBP390/TBP390.exe 実行区分（1:検索実行） バッチ処理ID プレビューログID ワーク作成日時 AspitId
                $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP390' . DS . 'TBP390.exe 1 {batchId} 0 "' . $requestData['createDateTime'] . '" "' . $this->getAspitSession()->aspitId() . '"';
                $this->logger->debug('Tbr390Controller->kickExeTbp390：バッチ起動：' . $command);
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
                if ($batchId === '') {
                    $resultCode = $result['resultCode'];
                } else {
                    $resultCode = CODE_SUCCESSFUL;
                }
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr390Controller->kickExeTbp390：有休管理表バッチ起動エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId'));
    }

    /**
     * 有休管理表バッチ待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/waitTbp390 で呼ばれる。
     */
    public function waitTbp390()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('{ProgramId}Controller->waitTbp390：有休管理表バッチ待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['batchId' => ''];

        //・バッチ処理の問い合わせ結果を取得（resultCode、resultMessage、processingRate）
        $batchStatus = $this->selectBatchStatus($requestData['batchId']);

        //・JSON形式で結果返却
        $this->set($batchStatus);
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tbr390Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => '', 'kigyo' => '0', 'kigyoName' => '', 'tenpo' => '0', 'filterUnused' => '', 'outputBusho' => '', 'pageCode_loadMeisai' => ''];
        $dao = new Tbr390Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        $criteriaViewData = [];
        $pageList = [];
        $detailDataList = [];

        try {
            if ($requestData['createDateTime'] === '') {
                $requestData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //・ワークデータを登録
                $this->logger->debug('Tbr390Controller->loadMeisai：[WB_有休管理表]ワークデータ登録');
                $dao->insertWorkTables($requestData);
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tbr390Controller->loadMeisai：[WB_有休管理表]ワークデータからページリストを取得');
            $pageList = $dao->selectPageList($requestData);
            if ($this->notEmpty($pageList)) {
                if ($requestData['pageCode_loadMeisai'] === '') {
                    $requestData['pageCode_loadMeisai'] = array_key_first($pageList);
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
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pageList', 'detailDataList'));
    }

    /**
     * プレビュー。
     *
     * TODO: このサンプルでは、共通関数requestPdf() により帳票生成をバッチ処理にリクエストします。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/previewMeisai で呼ばれる。
     */
    public function previewMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('プレビュー');
        $this->logger->debug('Tbr390Controller->previewMeisai：プレビュー' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tbr390Dao($this);
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータを登録
            $dao->insertWorkForPdf($createDateTime);
            //・ワーク抽出ＳＱＬ構築と存在チェック
            $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTime);
        } catch (AspitException $e) {
            $this->logger->error('Tbr390Controller->previewMeisai：プレビューエラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $batchId = '';
            $fileName = '';

            //・JSON形式で結果返却
            $this->set(compact('resultCode', 'resultMessage', 'batchId', 'fileName'));
            return;
        }
        //・帳票出力要求の送信－＞待ち合わせ用の処理IDの取得
        $result = $this->requestPdf('sample_2.xml', $pdfSql);

        //・JSON形式で結果返却
        $this->set($result);
    }

    /**
     * 出力履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr390/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('出力履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tbr390Controller->loadHistoryLayer：出力履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tbr390Dao($this);
        $downloadLogList = [];
        $downloadCriteriaList = [];
        $uploadLogList = [];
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
            foreach ($downloadLogList as $downloadLog) {
                if ($downloadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($downloadLog['作成日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }
            if (!$existsProcessing) {
                foreach ($uploadLogList as $uploadLog) {
                    if ($uploadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($uploadLog['実行日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }
            }
            if (!$existsProcessing) {
                foreach ($previewLogList as $previewLog) {
                    if ($previewLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($previewLog['作成日時'])) {
                        $existsProcessing = true;
                        break;
                    }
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
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'uploadLogList', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'previewKeepDays'));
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
