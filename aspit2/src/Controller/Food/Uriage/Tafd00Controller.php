<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tafd00Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「販売チャネル別利益管理」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tafd00/ と対応。
 *
 * @category Controller
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 * @version  Rev 25.4.15  V2A9-1105 スマートフォン・タブレット端末のAndroid14対応（s-1366）by 川﨑
 */
class Tafd00Controller extends BaseAspitUriageController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.4.15';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 20;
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
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tafd00Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(1013, 0);

            //・変数初期化処理
            $dao = new Tafd00Dao($this);
            $today = date_create_immutable('today');
            $kigyoDao = new MKigyoDao($this);
            $itemKigyo = $kigyoDao->selectByKigyoCode($this->getAspitSession()->workComCode());
            $getsudo = $this->getGetsudo($today->format(DateTimeUtility::DATE), $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
            $getGetsudoDateFrom = $this->getGetsudoDate($getsudo, $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ'])['from'];
            $getGetsudoDateTo = $this->getGetsudoDate($getsudo, $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ'])['to'];
            $nendo = $this->getNendoByGetsudo($getsudo, $itemKigyo['決算月'], $itemKigyo['年度ﾌﾗｸﾞ']);

            $searchFormData = [
                'pageLimit'      => self::PAGE_LIMIT_DEFAULT,
                'nowYear'        => $nendo,
                'nowGetsudo'     => $getsudo,
                'minYear'        => (string)((int)$nendo - 3),
                'maxYear'        => (string)((int)$nendo + 1),
                'targetDateFrom' => $getGetsudoDateFrom,
                'targetDateTo'   => $getGetsudoDateTo,
            ];

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'kigyoCode' => $this->getAspitSession()->workComCode()];
            //-->損益基本マスタの存在チェック
            if (!$dao->selectExistIncomeBase($criteria['kigyoCode'])) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '損益基本'));
                return;
            }

            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tafd00', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tafd00', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_KICK_EXE_CREATE_WORK', 'tafd00', 'kickExeCreateWork');
            $this->addJsUrlParameter('URL_WAIT_CREATE_WORK', 'tafd00', 'waitCreateWork');
            $this->addJsUrlParameter('URL_KICK_EXE_PREVIEW', 'tafd00', 'kickExePreview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tafd00', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tafd00', 'loadHistoryLayer');
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);


            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tafd00Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tafd00Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
            'kigyoCode'      => $this->getAspitSession()->workComCode(),
            'tenpo'          => $this->getAspitSession()->workBrcCode(),
            'pageCode'       => '',
        ];
        $dao = new Tafd00Dao($this);
        $pagingData = new PagingItem();
        $pagingData->limit = self::PAGE_LIMIT_DEFAULT;
        $pageCode = '';
        $detailList = [];
        $pageList = [];
        $tenpoDetailList = [];
        $totalAndKoteihiList = [];

        try {
            //・ワークデータのレコードを取得
            $this->logger->debug('Tafd00Controller->loadMeisai：ワークデータのレコードを取得');
            $pagingData = $dao->selectPageList($requestData, $this->isSmartphone(), $pagingData);

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                if ($this->isSmartphone()) {
                    //店舗リスト取得
                    $pageList = $this->getTenpoList($pagingData->data);
                } else {
                    //「総合計」→「★総合計★」に変更
                    $pageList = $pagingData->data;
                    if (!empty($pageList[99999])) {
                        $pageList[99999] = '★' . $pageList[99999] . '★';
                    }

                    if ($requestData['pageCode']) {
                        $pageCode = $requestData['pageCode'];
                    } else {
                        if ($pageList) {
                            $pageCode = (string)array_keys($pageList)[0];
                        }
                    }
                }

                //詳細データ取得
                $detailList = $dao->selectDetailList($requestData, $pageCode, $this->isSmartphone(), $pagingData);
                if (count($detailList) > 0) {
                    //・レコード取得ＯＫ
                    $resultCode = CODE_SUCCESSFUL;
                } else {
                    $resultCode = CODE_NO_RECORD;
                }
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tafd00Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //hidden値用に配列を文字列にする
        if (is_array($requestData['tenpo'])) {
            $requestData['tenpo'] = implode(',', $requestData['tenpo']);
        }

        if ($this->isSmartphone()) {
            //スマホ時、店舗ごとに詳細データを持つように配列を作成
            $tenpoDetailList = $this->getTenpoDetailList($pageList, $detailList);
            $totalAndKoteihiList = $this->getTenpoDetailTotalAndKoteihilList($pageList, $detailList);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'pageList', 'detailList', 'pageCode', 'tenpoDetailList', 'totalAndKoteihiList'));
    }

    /**
     * 明細画面追加HTML読み込み処理（スマートフォン用）。
     *
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/loadMeisaiForAppend で呼ばれる。
     */
    public function loadMeisaiForAppend()
    {
        $this->logger->operation('明細画面追加HTML読み込み処理');
        $this->logger->debug('Tafd00Controller->loadMeisaiForAppend：明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
            'kigyoCode'      => $this->getAspitSession()->workComCode(),
            'tenpo'          => $this->getAspitSession()->workBrcCode(),
            'pageCode'       => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Tafd00Dao($this);
        $pagingData = new PagingItem();
        $detailList = [];
        $pageList = [];
        $tenpoDetailList = [];
        $totalAndKoteihiList = [];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Tafd00Controller->loadMeisai：[SVA_販売チャネル別損益管理]ワークデータのレコードを取得');
            $pagingData = $dao->selectPageList($requestData, $this->isSmartphone(), $pagingData);
            if (count($pagingData->data) === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                //「総合計」→「★総合計★」に変更
                $pageList = $this->getTenpoList($pagingData->data);
                //詳細データ取得
                $detailList = $dao->selectDetailList($requestData, '', $this->isSmartphone(), $pagingData);
                if (count($detailList) > 0) {
                    //・レコード取得ＯＫ
                    $resultCode = CODE_SUCCESSFUL;
                } else {
                    $resultCode = CODE_NO_RECORD;
                }
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tafd00Controller->loadMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //スマホ時、店舗ごとに詳細データを持つように配列を作成
        $tenpoDetailList = $this->getTenpoDetailList($pageList, $detailList);
        $totalAndKoteihiList = $this->getTenpoDetailTotalAndKoteihilList($pageList, $detailList);

        //・画面固有View変数の初期化
        $this->set(compact('requestData', 'resultCode', 'pagingData', 'pageList', 'tenpoDetailList', 'totalAndKoteihiList'));
    }

    /**
     * ワーク生成用Exe起動。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/kickExeCreateWork で呼ばれる。
     */
    public function kickExeCreateWork()
    {
        $this->logger->operation('ワーク生成用Exe起動');
        $this->logger->debug('Tafd00Controller->kickExeCreateWork：ワーク生成用Exe起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $targetDateFromTo = $this->getTargetDateFromTo($requestData);

        $requestData += [
            'targetDateText' => $targetDateFromTo['targetDateText'],
            'selectDateFrom' => $targetDateFromTo['from'],
            'selectDateTo'   => $targetDateFromTo['to'],
            'fcmode'         => $this->getFCMode(),
            'tenpoKubun'     => $this->getTenpoKubun(),
            'baseDate'       => $this->getBaseDate(),
            'isTenpo'        => $this->isTenpo(),
        ];
        $dao = new Tafd00Dao($this);
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
        $aspitId = $this->getAspitSession()->aspitId();
        $batchId = '';

        // 対象期間：範囲指定以外は固定費日割は使用しない
        if ($requestData['dateMethod'] !== '2') {
            $requestData['hiwariType'] = '0';
        };

        // 店舗ログイン時：出力対象は店舗明細にする
        if ($requestData['isTenpo']) {
            $requestData['reportType'] = '1';
        };

        try {
            //・トランザクション処理
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・抽出条件を登録（[W_バッチ連携抽出条件]、[W_バッチ連携抽出条件_選択店舗]）
                $dao->insertWBatchCriteria($createDateTime, $requestData);
            }, $dao->getConnectionNo());

            //・販売チャネル別利益管理作成バッチを起動： TAPD40/TAPD40.exe 実行区分 [Z_バッチ起動サービス管理].[処理ID] 0 ワーク作成日時 AspitId
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TAPD40' . DS . 'TAPD40.exe ' . '1' . ' {batchId} 0' . ' "' . $createDateTime . '" "' . $aspitId . '"';
            $this->logger->debug('Tafd00Controller->kickExeCreateWork：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tafd00Controller->kickExeCreateWork：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'createDateTime'));
    }

    /**
     * ワーク生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/waitCreateWork で呼ばれる。
     */
    public function waitCreateWork()
    {
        $this->logger->operation('ワーク生成待ち合わせ処理');
        $this->logger->debug('Tafd00Controller->waitCreateWork：ワーク生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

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
     * 帳票生成処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/kickExePreview で呼ばれる。
     */
    public function kickExePreview()
    {
        $this->logger->operation('帳票生成処理');
        $this->logger->debug('Tafd00Controller->kickExePreview：帳票生成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理

        $requestData = $this->request->getData();
        $targetDateFromTo = $this->getTargetDateFromTo($requestData);
        $requestData += [
            'targetDateText' => $targetDateFromTo['targetDateText'],
            'selectDateFrom' => $targetDateFromTo['from'],
            'selectDateTo'   => $targetDateFromTo['to'],
            'fcmode'         => $this->getFCMode(),
            'tenpoKubun'     => $this->getTenpoKubun(),
            'baseDate'       => $this->getBaseDate(),
            'isTenpo'        => $this->isTenpo(),
            'pageCode'       => '',
        ];
        $dao = new Tafd00Dao($this);
        $execKubun = $requestData['createDateTime'] ? '2' : '3';
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
        $aspitId = $this->getAspitSession()->aspitId();
        $shoriId = '';
        $batchId = '';

        // 対象期間：範囲指定以外は固定費日割は使用しない
        if ($requestData['dateMethod'] !== '2') {
            $requestData['hiwariType'] = '0';
        };

        // 店舗ログイン時：出力対象は店舗明細にする
        if ($requestData['isTenpo']) {
            $requestData['reportType'] = '1';
        };

        if ($execKubun === '2') {
            $requestData['tenpo'] = explode(',', $requestData['pageCode']);
            $workCreateDateTime = $requestData['createDateTime'];
        } else {
            $workCreateDateTime = $createDateTime;
        }
        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime, $execKubun, $workCreateDateTime) {
                //・帳票出力形式の設定値取得
                $configurePdfData = $dao->selectConfigurePdfData();

                if ($execKubun == '2') {
                    $selectedKigyoCode = $this->getAspitSession()->workComCode();
                    $selectedTenpoCode = $requestData['pageCode'];

                    //・[W_バッチ連携抽出条件]のオプション条件を更新
                    $dao->updateWBatchCriteria($workCreateDateTime, $selectedKigyoCode, $selectedTenpoCode, $configurePdfData);
                } else {
                    //・抽出条件を登録（[W_バッチ連携抽出条件]、[W_バッチ連携抽出条件_選択店舗]）
                    $dao->insertWBatchCriteria($createDateTime, $requestData, $configurePdfData);
                }
                //・プレビューログテーブルに保存（確認するため仮設置）
                return $dao->insertPreviewLogTables($createDateTime, $requestData, $this->getProgramId());
            }, $dao->getConnectionNo());

            //・販売チャネル別利益管理作成バッチを起動： TAPD40/TAPD40.exe 実行区分 [Z_バッチ起動サービス管理].[処理ID] [L_プレビューログF].[処理ID] ワーク作成日時 AspitId
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TAPD40' . DS . 'TAPD40.exe ' . $execKubun . ' {batchId} ' . $shoriId . ' "' . $workCreateDateTime . '" "' . $aspitId . '"';
            $this->logger->debug('Tafd00Controller->kickExeCreateWork：バッチ起動：' . $command);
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
            $this->logger->error('Tafd00Controller->kickExePreview：帳票生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 帳票生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        $this->logger->operation('帳票生成待ち合わせ処理');
        $this->logger->debug('Tafd00Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tafd00Dao($this);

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
            $this->logger->error('Tafd00Controller->waitPreview：帳票生成待ち合わせ処理エラー', $e);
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
     * URL:/ASPIT_BASE/food/uriage/tafd00/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tafd00Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tafd00Dao($this);
        $previewKeepDays = Tafd00Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {

            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Tafd00Controller->loadHistoryLayer：プレビューログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $previewKeepDays);
            if ($previewLogList) {
                $this->logger->debug('Tafd00Controller->loadHistoryLayer：プレビュー検索条件テーブルのレコード取得');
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
            $this->logger->error('Tafd00Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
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
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }

    /**
     * 対象期間の返却。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array  [対象期間（年月日）,対象期間テキスト]
     */
    public function getTargetDateFromTo($requestData): array
    {
        $targetDateFromTo = [];
        $kigyoDao = new MKigyoDao($this);
        $itemKigyo = $kigyoDao->selectByKigyoCode($this->getAspitSession()->workComCode());
        switch ($requestData['dateMethod']) {
            case "0":
                $targetDateText = $requestData['targetYear_Y'] . "年度";
                //選択年度を年月日に変換し、対象期間を出す
                $targetDateFromTo = $this->getNendoDateByNendo($requestData['targetYear_Y'], $itemKigyo['決算月'], $itemKigyo['決算日'], $itemKigyo['年度ﾌﾗｸﾞ'], $itemKigyo['月度ﾌﾗｸﾞ']);
                $targetDateFromTo += ['targetDateText' => $targetDateText,];
                break;
            case "1":
                $targetDateText = $requestData['targetMonthFrom_Y'] . "年" . $requestData['targetMonthFrom_M'] . "月度～" . $requestData['targetMonthTo_Y'] . "年" . $requestData['targetMonthTo_M'] . "月度";
                //選択月度から月度開始日・月度終了日を取得(開始・終了)し、対象期間を求める
                $getsudoDateFrom = $this->getGetsudoDate($requestData['targetMonthFrom'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
                $getsudoDateTo = $this->getGetsudoDate($requestData['targetMonthTo'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
                $targetDateFromTo = [
                    'from'           => $getsudoDateFrom['from'],
                    'to'             => $getsudoDateTo['to'],
                    'targetDateText' => $targetDateText,
                ];
                break;
            case "2":
                $targetDateFromText = date('Y年m月d日', strtotime($requestData['targetDateFrom']));
                $targetDateToText = date('Y年m月d日', strtotime($requestData['targetDateTo']));
                $targetDateText = $targetDateFromText . "～" . $targetDateToText;
                //選択日
                $targetDateFromTo = [
                    'from'           => $requestData['targetDateFrom'],
                    'to'             => $requestData['targetDateTo'],
                    'targetDateText' => $targetDateText,
                ];
                break;
        }
        return $targetDateFromTo;
    }

    /**
     * 店舗リストの返却。
     *
     * @param array $selectTenpoData 店舗リスト
     * @return array   [店舗リスト]
     */
    public function getTenpoList($selectTenpoData): array
    {
        $tenpoList = [];
        //「総合計」→「★総合計★」に変更
        foreach ($selectTenpoData as $key => $pageLists) {
            $tenpoList[$key] = $pageLists;
            if ($pageLists['店舗CD'] === '99999') {
                $tenpoList[$key]['店舗名称'] = '★' . $pageLists['店舗名称'] . '★';
            }
        }
        return $tenpoList;
    }

    /**
     * 店舗ごとの詳細情報リストの返却。
     *
     * @param array $selectTenpoData 画面からのリクエストデータ
     * @param array $detailList      画面からのリクエストデータ
     * @return array   [店舗ごとの詳細情報リスト]
     */
    public function getTenpoDetailList($selectTenpoData, $detailList): array
    {
        $tenpoDetailList = [];

        foreach ($selectTenpoData as $tenpoData) {
            $tenpoDetailList += [$tenpoData['店舗CD'] => []];
            foreach ($detailList as $row) {
                if ($row['店舗CD'] === $tenpoData['店舗CD']) {
                    $tenpoDetailList[$tenpoData['店舗CD']][] = $row;
                }
            }
        }
        return $tenpoDetailList;
    }

    /**
     * 店舗ごとの詳細情報リストの返却。
     *
     * @param array $selectTenpoData 画面からのリクエストデータ
     * @param array $detailList      画面からのリクエストデータ
     * @return array   [店舗ごとの詳細情報リスト]
     */
    public function getTenpoDetailTotalAndKoteihilList($selectTenpoData, $detailList): array
    {
        $totalAndKoteihiList = [];

        foreach ($selectTenpoData as $tenpoData) {
            $totalAndKoteihiList += [$tenpoData['店舗名称'] => []];
            $count = 0;
            foreach ($detailList as $row) {
                if ($row['店舗CD'] === (string)$tenpoData['店舗CD']) {
                    if ($count === 0) {
                        $totalAndKoteihiList[$tenpoData['店舗名称']] += [
                            '合計売上'         => $row['合計売上'],
                            '合計原価額'       => $row['合計原価額'],
                            '合計原価率'       => $row['合計原価率'],
                            '合計人件費'       => $row['合計人件費'],
                            '合計人件費率'     => $row['合計人件費率'],
                            '合計包材代'       => $row['合計包材代'],
                            '合計包材代率'     => $row['合計包材代率'],
                            '合計販売手数料'   => $row['合計販売手数料'],
                            '合計販売手数料率' => $row['合計販売手数料率'],
                            '合計限界利益額'   => $row['合計限界利益額'],
                            '合計限界利益率'   => $row['合計限界利益率'],
                            '家賃'             => $row['家賃'],
                            '家賃率'           => $row['家賃率'],
                            '減価償却費'       => $row['減価償却費'],
                            '減価償却費率'     => $row['減価償却費率'],
                            '諸経費'           => $row['諸経費'],
                            '諸経費率'         => $row['諸経費率'],
                            '固定費'           => $row['固定費'],
                            '固定費率'         => $row['固定費率'],
                            '営業利益'         => $row['営業利益'],
                            '営業利益率'       => $row['営業利益率'],
                        ];
                    }
                    $count++;
                }
            }
        }
        return $totalAndKoteihiList;
    }

//endregion
}
