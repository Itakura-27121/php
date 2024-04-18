<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf030Dao;
use Cake\Event\Event;
use Cake\Http\Response;
use Exception;


/**
 * 「商品関連付けマスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf030/ と対応。
 *
 * @category Controller
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
class Fmf030Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.9.26.a';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * FDB商品業者食材情報 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Fmf030Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22013, 0);

            //・変数初期化処理
            $dao = new Fmf030Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;
            $requestData = $this->request->getData();

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!($dao->selectFDBKubun() === '1')) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
                return;
            }
            if ($this->getAspitSession()->workUserType() === UserType::HONBU && !$dao->selectExistShiiresakiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '仕入先マスタが登録されていません');
                return;
            } else if ($this->getAspitSession()->workUserType() === UserType::SHIIRE && !$dao->selectExistKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '企業マスタが登録されていません');
                return;
            }
            // 自社管理食材の存在チェック
            $ExistInHouseShokuzai = false;
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                $ExistInHouseShokuzai = $dao->selectExistInHouseShokuzai();
            }

            //・設定リストの取得
            $settingList = ['fromTransName' => $requestData['fromTransName'] ?? '0', 'ExistInHouseShokuzai' => $ExistInHouseShokuzai];
            $minYear = date_create()->modify('-1 year')->format('Y');
            $maxYear = date_create()->modify('+1 year')->format('Y');
            $handlingDateMinYear = date_create()->modify('-1 year')->format('Y');
            $handlingDateMaxYear = date_create()->modify('+1 year')->format('Y');

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'fmf030', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'fmf030', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'fmf030', 'updateRecords');
            $this->addJsUrlParameter('URL_DELETE_RECORDS', 'fmf030', 'deleteRecords');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHOHIN_INFO_SELECT', 'fmf030', 'loadLayerShohinInfoSelect');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHOHIN_INFO_MEISAI', 'fmf030', 'loadLayerShohinInfoMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHOHIN_REQUEST', 'fmf030', 'loadLayerShohinRequest');
            $this->addJsUrlParameter('URL_KICK_EXE_FMP_080', 'fmf030', 'kickExeFmp080');
            $this->addJsUrlParameter('URL_WAIT_FMP_080', 'fmf030', 'waitFmp080');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHOHIN_INFO_MEISAI', 'fmf030', 'loadLayerShohinInfoMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_ITF_CODE_SELECT', 'fmf030', 'loadLayerItfCodeSelect');
            $this->addJsUrlParameter('URL_UPDATE_RELATION_REQUEST', 'fmf030', 'updateRelationRequest');
            $this->addJsUrlParameter('URL_LOAD_AUTO_RELATION_RESULT', 'fmf030', 'loadAutoRelationResult');
            $this->addJsUrlParameter('URL_DOWNLOAD_PDF', 'fmf030', 'downloadPDF');
            $this->addJsUrlParameter('URL_WAIT_PDF', 'fmf030', 'waitPdf');
            $this->addJsUrlParameter('URL_DOWNLOAD_FILE_CSV', 'fmf030', 'downloadFileCSV');
            //Js側でも判定したい定数
            $this->addJsNumberParameter('MIN_YEAR_HANDLING_DATE', $handlingDateMinYear);
            $this->addJsNumberParameter('MAX_YEAR_HANDLING_DATE', $handlingDateMaxYear);
            $this->addJsNumberParameter('GYOSHA_CODE', $this->getAspitSession()->workComCode());
            $this->addJsNumberParameter('USER_TYPE', $this->getAspitSession()->workUserType());

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'pageLimit', 'maxYear', 'minYear'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * FDB商品業者食材情報 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Fmf030Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'kigyoCode'             => ['0'],
            'shokuzaiCodeFrom'      => '',
            'shokuzaiCodeMethod'    => '1',
            'shokuzaiName'          => '',
            'shokuzaiNameCondition' => '',
            'updateDate'            => '',
            'shohinUmu'             => '0',
            'shohinRequest'         => '0',
            'createDateTime'        => '',
            'shokuzaiKbn'           => '0',
        ];
        $dao = new Fmf030Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $shokuzaiKbn = $requestData['shokuzaiKbn'];
        $reSearchList = [];
        foreach ($requestData as $key => $value) {
            if (strpos($key, 'resultArray') === 0) {
                $valueArray = explode(',', $value);
                $xArray = [
                    'kigyoCode'    => $valueArray[0],
                    'shokuzaiCode' => $valueArray[1],
                    'shokuzaiName' => $valueArray[2]
                ];
                $reSearchList[] = $xArray;
            }
        }

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                    $this->logger->debug('Fmf030Controller->loadMeisai：[WM_FDB商品業者食材情報]ワークデータ登録');
                    $dao->insertWorkTable($createDateTime, $requestData, $reSearchList);
                } else {
                    $this->logger->debug('Fmf030Controller->loadMeisai：[WM_FDB商品企業食材情報]ワークデータ登録');
                    $dao->insertKigyoWorkTable($createDateTime, $requestData, $reSearchList);
                }

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                $this->logger->debug('Fmf030Controller->loadMeisai：[WM_FDB商品業者食材情報]ワークデータのレコードを取得');
                $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            } else {
                $this->logger->debug('Fmf030Controller->loadMeisai：[WM_FDB商品企業食材情報]ワークデータのレコードを取得');
                $pagingData = $dao->selectSearchKigyoMeisai($createDateTime, $pagingData);
            }

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf030Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'shokuzaiKbn'));
    }

    /**
     * 関連付け依頼確認。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/updateRelationRequest で呼ばれる。
     */
    public function updateRelationRequest()
    {
        $this->logger->operation('関連付け依頼確認');
        $this->logger->debug('Fmf030Controller->updateRelationRequest：関連付け依頼確認' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf030Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $kigyoCode = explode(',', $requestData['kigyoCode']);
                $shokuzaiCode = explode(',', $requestData['shokuzaiCode']);
                $shokuzaiName = explode(',', $requestData['shokuzaiName']);
                $count = 0;
                for ($i = 0; $i < count($kigyoCode); $i++) {
                    $count += $dao->updateMailList($kigyoCode[$i], $shokuzaiCode[$i], $shokuzaiName[$i], $updateDateTime);
                }
                return $count;
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf030Controller->updateRecords：関連付け依頼確認成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf030Controller->updateRecords：対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->updateRecords：関連付け依頼確認エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 自動関連付け。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadAutoRelationResult で呼ばれる。
     */
    public function loadAutoRelationResult()
    {
        $this->logger->operation('自動関連付け');
        $this->logger->debug('Fmf030Controller->updateRecords：自動関連付け' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $createDateTime = $requestData['createDateTime'];
        $resultArrayData = array_slice($requestData, 3);
        $dao = new Fmf030Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $noJanCodeData = [];
            $noShohinData = [];
            $multipleShohinData = [];
            $multipleItfCodeData = [];
            $shokuzaiKbn = "";

            $rowCount = 0;
            foreach ($resultArrayData as $value) {
                $resultArray = array();
                $names = array('shokuzaiKbn', 'kigyoCode', 'kigyoName', 'shokuzaiCode', 'shokuzaiName', 'janCode');
                $result = explode(",", $value);
                for ($i = 0; $i < count($result); $i++) {
                    $resultArray[$names[$i]] = $result[$i];
                }
                if ($shokuzaiKbn === "") {
                    $shokuzaiKbn = $resultArray['shokuzaiKbn'];
                }
                if ($resultArray['janCode'] === "") {
                    $noJanCodeData[] = $resultArray;
                } else {
                    $shohinInfo = $dao->getShohinInfoAutoRelation($createDateTime, $resultArray['janCode']);
                    if (count($shohinInfo) === 0) {
                        $noShohinData[] = $resultArray;
                        continue;
                    } elseif (count($shohinInfo) > 1) {
                        $multipleShohinData[] = $resultArray;
                        continue;
                    } elseif (count(explode(',', $shohinInfo[0]['ITFコード'])) > 1) {
                        $multipleItfCodeData[] = $resultArray;
                        continue;
                    }

                    $resultArray += [
                        'makerCode'        => $shohinInfo[0]['メーカーコード'],
                        'makerPrivateCode' => $shohinInfo[0]['メーカープライベートコード'],
                        'janCode'          => $shohinInfo[0]['共通商品コード'],
                        'itfCode'          => $shohinInfo[0]['ITFコード'],
                        'fdbFlg'           => $shohinInfo[0]['FDBFLG'],
                        'tblFlg'           => $shohinInfo[0]['企業登録商品フラグ'],
                    ];

                    $rowCount += $this->transaction(function () use ($dao, $resultArray) {
                        $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                        $dao->deleteShohinRelation($resultArray, $resultArray['kigyoCode']);
                        $count = 0;
                        if ($resultArray['kigyoCode'] === '0'
                            or !$dao->selectExistShohinRelation($resultArray)
                            or $this->getAspitSession()->workUserType() === UserType::HONBU) {
                            $count = $dao->insertShohinRelation($resultArray, $resultArray['kigyoCode'], $updateDateTime);
                        }
                        return $count;
                    }, $dao->getConnectionNo());
                }
            }

            if ($rowCount > 0) {
                $this->logger->debug('Fmf030Controller->updateRecords：関連付け更新成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf030Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->updateRecords：関連付け更新エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode',
            'resultMessage', 'noJanCodeData', 'noShohinData', 'multipleShohinData', 'multipleItfCodeData', 'shokuzaiKbn'));
    }

    /**
     * 関連付け削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/deleteRecords で呼ばれる。
     */
    public function deleteRecords()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Fmf030Controller->deleteRecords：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf030Dao($this);

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                $dao->delete($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Fmf030Controller->deleteRecords：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 商品情報選択HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadLayerShohinInfoSelect で呼ばれる。
     */
    public function loadLayerShohinInfoSelect()
    {
        $this->logger->operation('商品情報選択HTML読み込み処理');
        $this->logger->debug('Fmf030Controller->loadLayerShohinInfoSelect：商品情報選択HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $resultCode = CODE_SUCCESSFUL;
        //・画面固有View変数の初期化
        $minYear = date_create()->modify('-1 year')->format('Y');
        $maxYear = date_create()->modify('+1 year')->format('Y');

        $this->set(compact('resultCode', 'requestData', 'maxYear', 'minYear'));
    }

    /**
     * FMP080起動。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/kickExeFmp080 で呼ばれる。
     */
    public function kickExeFmp080()
    {
        $this->logger->operation('FMP080起動');
        $this->logger->debug('Fmf030Controller->kickExeFmp080：FMP080起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf030Dao($this);
        $shoriId = '';
        $batchId = '';
        $createDateTime = '';
        $aspitId = $this->getAspitSession()->aspitId();

        //画面から検索値を取得
        $requestData = $this->request->getData();
        $requestData += [
            'makerName'                            => '',
            'makerCode'                            => '',
            'makerPrivateCode'                     => '',
            'janCode'                              => '',
            'shohinName'                           => '',
            'updateDate_loadLayerShohinInfoSelect' => '',
        ];
        $pageLimit = $requestData['pageLimit_loadLayerShohinInfoSelect'];

        try {
            //・トランザクション処理
            $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・ワークデータを登録
                $this->logger->debug('Fmf030Controller->kickExeFmp080：ワークデータ登録');
                $dao->insertFmp080WorkTable($createDateTime, $requestData);
                //ログテーブルへ登録
                $dao->insertSearchLog($createDateTime);
            }, $dao->getConnectionNo());

            //・商品情報抽出用用バッチを起動： FMP080/FMP080.exe AspitID 作成日時
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP080' . DS . 'FMP080.exe ' . $aspitId . ' ' . '"' . $createDateTime . '"';
            $this->logger->debug('Fmf030Controller->kickExeFmp080：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->kickExeFmp080：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData', 'createDateTime', 'pageLimit'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/waitFmp080 で呼ばれる。
     */
    public function waitFmp080()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Fmf030Controller->waitFmp080：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];

        $requestData += [
            'createDateTime' => '',
        ];

        $createDateTime = $requestData['createDateTime'];
        $dao = new Fmf030Dao($this);

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];
        $pagingData = new PagingItem();

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                    $status = $dao->selectSearchStatus($createDateTime);
                    //・ワークデータの行番号更新
                    if ($status === LStatusCode::SUCCESSFUL) {
                        $dao->deleteFmp080WorkDupData($createDateTime);
                        $dao->updateFmp080WorkRowNumber($createDateTime);
                    } else {
                        $resultMessage = LStatusCode::getDisplayName($status);
                    }
                    break;
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectSearchStatus($createDateTime);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    $resultMessage = LStatusCode::getDisplayName($status);
                    //・検索実行ログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateSearchLogStatus_ProcessingToFailed($createDateTime);
                    break;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf050Controller->waitFmp080：待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'createDateTime', 'status', 'requestData', 'pagingData'));
    }

    /**
     * 商品情報取得。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadLayerShohinInfoMeisai で呼ばれる。
     */
    public function loadLayerShohinInfoMeisai()
    {
        $this->logger->operation('商品情報取得');
        $this->logger->debug('Fmf030Controller->loadLayerShohinInfoMeisai：商品情報取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf030Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];

        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            //・指定ページへのページネーション
            if ((int)$requestData['limit']) {
                $pagingData->limit = (int)$requestData['limit'];
            } else {
                $pagingData->limit = (int)$requestData['pageLimit'];
            }
            if ((int)$requestData['page']) {
                $pagingData->page = (int)$requestData['page'];
            } else {
                $pagingData->page = 1;
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf030Controller->loadLayerShohinInfoMeisai：[WM_FDB商品情報]ワークデータのレコードを取得');
            $pagingData = $dao->getShohinInfo($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf030Controller->loadLayerShohinInfoMeisai：明細表示エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * ITFコード選択HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadLayerItfCodeSelect で呼ばれる。
     */
    public function loadLayerItfCodeSelect()
    {
        $this->logger->operation('ITFコード選択HTML読み込み処理');
        $this->logger->debug('Fmf030Controller->loadLayerShohinInfoSelect：ITFコード選択HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $itfCode = explode(',', $requestData['itfCode']);
        $itfName = explode(',', $requestData['itfName']);
        $key = $requestData['key'];
        $resultCode = CODE_SUCCESSFUL;
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'itfCode', 'itfName', 'key'));
    }

    /**
     * 関連付け更新。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('関連付け更新');
        $this->logger->debug('Fmf030Controller->updateRecords：関連付け更新' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf030Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $kigyoCode = explode(',', $requestData['kigyoCode']);
                $count = 0;
                for ($i = 0; $i < count($kigyoCode); $i++) {
                    $dao->deleteShohinRelation($requestData, $kigyoCode[$i]);
                    if ($kigyoCode[$i] === '0'
                        or !$dao->selectExistShohinRelation($requestData)
                        or $this->getAspitSession()->workUserType() === UserType::HONBU) {
                        $count += $dao->insertShohinRelation($requestData, $kigyoCode[$i], $updateDateTime);
                    }
                }
                return $count;
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf030Controller->updateRecords：関連付け更新成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf030Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->updateRecords：関連付け更新エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 商品情報登録依頼表HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/loadLayerShohinRequest で呼ばれる。
     */
    public function loadLayerShohinRequest()
    {
        $this->logger->operation('商品情報登録依頼表HTML読み込み処理');
        $this->logger->debug('Fmf030Controller->loadLayerShohinRequest：商品情報登録依頼表HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf030Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime_shohinRequest' => '',
        ];
        $createDateTime = $requestData['createDateTime_shohinRequest'];
        $resultData = [];
        try {
            if ($createDateTime === "") {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->insertRegisterShohinRequestInfo($createDateTime);
            }
            $resultData = $dao->selectRegisterShohinRequestInfo($createDateTime);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf030Controller->loadLayerShohinRequest：商品情報登録依頼表HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'resultData', 'createDateTime'));
    }

    /**
     * 商品情報登録依頼表PDF出力。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/downloadPDF で呼ばれる。
     */
    public function downloadPDF()
    {
        $this->logger->operation('商品情報登録依頼');
        $this->logger->debug('Fmf030Controller->downloadPDF：商品情報登録依頼' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf030Dao($this);
        $requestData = $this->request->getData();
        $createDateTimePDF = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        $createDateTimeShohinRequest = $requestData['createDateTimeShohinRequest'];
        $createDateTime = $requestData['createDateTime'];
        $resultArrayData = array_slice($requestData, 5);

        try {
            $this->transaction(function () use ($dao, $requestData, $resultArrayData, $createDateTimePDF, $createDateTimeShohinRequest, $createDateTime) {
                //商品登録依頼情報更新
                $dao->updateRegisterShohinRequestInfo($requestData);
                //・ワークデータを登録
                foreach ($resultArrayData as $value) {
                    $resultArray = array();
                    $names = array('kigyoCode', 'shokuzaiCode');
                    $result = explode(",", $value);
                    for ($i = 0; $i < count($result); $i++) {
                        $resultArray[$names[$i]] = $result[$i];
                    }
                    $dao->insertWorkForPdf($resultArray["kigyoCode"], $resultArray["shokuzaiCode"], $createDateTimePDF, $createDateTimeShohinRequest, $createDateTime);
                }
            }, $dao->getConnectionNo());
            //・ワーク抽出ＳＱＬ構築と存在チェック
            $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTimePDF);

            //・帳票出力要求の送信－＞待ち合わせ用の処理IDの取得
            $result = $this->requestPdf('fmf030.xml', $pdfSql);

            //L_プレビューログFの登録（帳票表示用）
            $result['shoriId'] = $dao->insertPreviewLogF($createDateTime, $result['fileName']);
            $result['resultCode'] = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->downloadPDF：商品情報登録依頼エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $batchId = '';
            $fileName = '';

            //・JSON形式で結果返却
            $this->set(compact('resultCode', 'resultMessage', 'batchId', 'fileName'));
            return;
        }

        //・JSON形式で結果返却
        $this->set($result);
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf060/wait-pdf で呼ばれる。
     *
     * ※当画面では履歴レイヤ無しで即時帳票出力
     */
    public function waitPdf()
    {
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('FMF030Controller->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        //終了判定処理
        $requestData = $this->request->getData();
        $result = $this->selectBatchStatusAndCheckPdf($requestData['batchId'], $requestData['fileName']);

        if ($result['resultCode'] === CODE_SUCCESSFUL) {
            try {
                //[L_プレビューログF].[処理ID]のセット
                $result['shoriId'] = $requestData['shoriId'];
                //操作監視履歴（終了）
                $dao = new WZOperationMonitorHistoryDao($this);
                $dao->updateForEnd($requestData['createDateTime']);
            } catch (AspitException $ignore) {
                //操作監視履歴の更新エラーは無視する
            }
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set($result);
    }


    /**
     * 登録依頼CSV。
     *
     * URL:/ASPIT_BASE/food/safety/fmf030/downloadFileCSV で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFileCSV(): ?Response
    {
        $this->logger->operation('登録依頼CSV');
        $this->logger->debug('Fmf030Controller->downloadFileCSV：登録依頼CSV' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf030Dao($this);

        $createDateTime = $requestData['createDateTime'];
        $resultArrayData = array_slice($requestData, 1);

        try {
            $header = ['"メーカーコード"', '"メーカープライベートコード"', '"共通商品コード"', '"商品名称"', '"業者食材コード"', '"業者食材名称"', '"規格"'];

            $csvData = implode(",", $header) . ",\n";
            $dataRowCount = 0;
            foreach ($resultArrayData as $value) {
                $resultArray = array();
                $names = array('kigyoCode', 'shokuzaiCode');
                $result = explode(",", $value);
                for ($i = 0; $i < count($result); $i++) {
                    $resultArray[$names[$i]] = $result[$i];
                }
                $record = $dao->selectDownloadFileInfo($resultArray["kigyoCode"], $resultArray["shokuzaiCode"], $createDateTime);
                $csvRow = [
                    '"' . $record['メーカーコード'] . '"',
                    '"' . $record['メーカープライベートコード'] . '"',
                    '"' . $record['共通商品コード'] . '"',
                    '"' . $record['FDB商品名称'] . '"',
                    '"' . $record['業者食材CD'] . '"',
                    '"' . $record['業者食材名称'] . '"',
                    '"' . $record['規格'] . '"'
                ];
                // CSVデータに追加
                $csvData .= implode(",", $csvRow) . ",\n";
                $dataRowCount++;
            }

            if ($dataRowCount === 0) {
                $this->logger->error('Fmf030Controller->downloadFileCSV：ダウンロード失敗：ファイルが見つからないかアクセスできません');
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            return $this->response->withType('json')->withStringBody(json_encode(['csvData' => $csvData]));
        } catch (AspitException $e) {
            $this->logger->error('Fmf030Controller->downloadFileCSV：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Fmf030Controller->downloadFileCSV：ダウンロード失敗：' . $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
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
