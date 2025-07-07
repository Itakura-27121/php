<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDuplicateException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfm80Dao;


/**
 * 「APIクライアントマスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfm80/ と対応。
 *
 *
 * @category Controller
 * @version  Rev 25.5.16 V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
class Tmfm80Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.5.16';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //endregion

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
     * URL:/ASPIT_BASE/food/master/tmfm80/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmfm80Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13092, 0);

            //・変数初期化処理
            $pageLimit = self::PAGE_LIMIT_DEFAULT;


            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfm80', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_INSERT', 'tmfm80', 'loadLayerInsert');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DETAIL', 'tmfm80', 'loadLayerDetail');
            $this->addJsUrlParameter('URL_INSERT_RECORD', 'tmfm80', 'insertRecord');
            $this->addJsUrlParameter('URL_UPDATE_RECORD_STATUS', 'tmfm80', 'updateRecordStatus');
            $this->addJsUrlParameter('URL_UPDATE_RECORD_CLIENT_SECRET', 'tmfm80', 'updateRecordClientSecret');
            $this->addJsUrlParameter('URL_UPDATE_RECORD', 'tmfm80', 'updateRecord');
            $this->addJsUrlParameter('URL_DELETE_RECORD', 'tmfm80', 'deleteRecord');

            //・画面固有View変数の初期化
            $this->set(compact('pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmfm80Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tmfm80Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tmfm80Controller->loadMeisai：[WM_APIクライアントマスタ]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfm80Controller->loadMeisai：[WM_APIクライアントマスタ]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm80Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 新規登録レイヤHTML読み込み処理。
     *
     * 利用者区分が増えたらradio変更時に再度呼び出し
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/loadLayerInsert で呼ばれる。
     */
    public function loadLayerInsert()
    {
        $this->logger->operation('新規登録レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm80Controller->loadLayerInsert：新規登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['userType' => '3'];
        $dao = new Tmfm80Dao($this);
        $userType = $requestData['userType'];
        $dataList = [];

        try {
            $dataList = $dao->selectUtilizationFeature_insertTable($requestData['userType']);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm80Controller->loadLayerDetail：新規登録レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'dataList', 'userType'));
    }

    /**
     * 詳細レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/loadLayerDetail で呼ばれる。
     */
    public function loadLayerDetail()
    {
        $this->logger->operation('詳細レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm80Controller->loadLayerDetail：詳細レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm80Dao($this);
        $clientDetail = [];
        $utilizationFeatures = [];
        $createDateTime = $requestData['createDateTime'];

        try {
            $clientDetail = $dao->selectClientDetail($requestData['clientId']);
            $utilizationFeatures = $dao->selectClientUtilizationFeatureList($requestData['clientId'], $clientDetail['利用者区分']);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm81Controller->loadLayerDetail：詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->getCode();
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm80Controller->loadLayerDetail：詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'clientDetail', 'utilizationFeatures', 'createDateTime'));
    }

    /**
     * 登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/insertRecord で呼ばれる。
     */
    public function insertRecord()
    {
        $this->logger->operation('登録処理');
        $this->logger->debug('Tmfm80Controller->insertRecord：登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        //nullの可能性があるcheckboxはデフォルト値設定
        $requestData += ['useSales' => ''];
        // 利用機能を1つの配列にまとめる　※今後利用機能が増えたら、ここに追加すると画面でチェックした項目はすべてINSERTされる
        $requestData += ['utilizationFeatures' => [$requestData['useSales']]];
        $resultData = [];
        $dao = new Tmfm80Dao($this);

        //・登録処理
        try {
            //・トランザクションテーブルへの登録
            $clientId = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                // M_APIクライアント.クライアント名称 重複チェック(テーブルロック有)
                if ($dao->selectExistsAPIClient($requestData, true, false)) {
                    throw new AspitDuplicateException("データが重複するため登録ができませんでした。");
                }
                // M_APIクライアント INSERT実行
                $clientId = $dao->insertRecordApiClient($requestData, $updateDateTime);
                // M_APIクライアント利用機能 INSERT実行
                $dao->insertRecordApiClientUtilizationFeatures($requestData, $clientId, $updateDateTime);
                return $clientId;
            });
            $this->logger->debug('Tmfm80Controller->insertRecord：登録処理成功');
            //画面表示用データ取得
            $resultData = $dao->selectAPIClient($clientId);
            //利用者区分成形 企業（本部）の（本部）を削除
            $index = mb_strpos($resultData['userType'], '（');
            if ($index) {
                $resultData['userType'] = mb_substr($resultData['userType'], 0, $index);
            }
            //利用機能成形
            $resultData['UtilizationFeature'] = implode(",", $dao->selectUtilizationFeature($clientId));
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "登録が完了しました。内容は以下の通りとなります。";
        } catch (AspitDuplicateException $e) {
            $this->logger->error('Tmfm80Controller->insertRecord：登録処理エラー', $e);
            $resultCode = CODE_SQL_DUPLICATE_KEY;
            $resultMessage = $e->getMessage();
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm80Controller->insertRecord：登録処理エラー', $e);
            $resultCode = CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->insertRecord：登録処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'resultData'));
    }

    /**
     * 利用停止フラグ更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/updateRecordStatus で呼ばれる。
     */
    public function updateRecordStatus()
    {
        $this->logger->operation('利用停止フラグ更新処理');
        $this->logger->debug('Tmfm80Controller->updateRecordStatus：利用停止フラグ更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm80Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIClint($requestData, $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                //更新
                return $dao->updateRecordStatus($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfm80Controller->updateRecordStatus：利用停止フラグ更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm80Controller->updateRecordStatus：利用停止フラグ更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = "他のユーザによりデータが削除または変更されているため、" . ($requestData['suspend'] == "true" ? "利用再開" : "利用停止") . "が行えませんでした。";
        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->updateRecordStatus：利用停止フラグ更新処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * クライアントシークレット再生成処理処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/updateRecordClientSecret で呼ばれる。
     */
    public function updateRecordClientSecret()
    {
        $this->logger->operation('クライアントシークレット再生成処理');
        $this->logger->debug('Tmfm80Controller->updateRecordClientSecret：クライアントシークレット再生成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm80Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIClint($requestData, $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                //更新
                $dao->updateRecordClientSecret($requestData, $updateDateTime);
                //クライアントシークレット再発行前のアクセストークン・リフレッシュトークンを無効化
                $dao->deleteAccessTokenAndRefreshToken($requestData['clientId']);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfm80Controller->updateRecordClientSecret：クライアントシークレット再生成処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm80Controller->updateRecordClientSecret：クライアントシークレット再生成処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = "他のユーザによりデータが削除または変更されているため、クライアントシークレットの再生成が行えませんでした。";
        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->updateRecordClientSecret：クライアントシークレット再生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/updateRecord で呼ばれる。
     */
    public function updateRecord()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfm80Controller->updateRecord：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        //nullの可能性があるcheckboxはデフォルト値設定
        $requestData += ['useSales' => ''];
        // 利用機能を1つの配列にまとめる　※今後利用機能が増えたら、ここに追加すると画面でチェックした項目はすべてupdateされる
        $requestData += ['utilizationFeatures' => [$requestData['useSales']]];
        $dao = new Tmfm80Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                // M_APIクライアント.クライアント名称 重複チェック(テーブルロック無)
                if ($dao->selectExistsAPIClient($requestData, false, true)) {
                    throw new AspitDuplicateException("データが重複するため登録ができませんでした。");
                }
                //M_APIクライアント 更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIClint($requestData, $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                //M_APIクライアント利用機能 更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIClientUtilizationFeature($requestData, $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                // M_APIクライアント UPDATE実行
                $dao->updateRecordClientName($requestData, $updateDateTime);
                // M_APIクライアント利用機能 UPDATE実行
                $dao->deleteInsertRecordUtilizationFeatures($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfm80Controller->updateRecord：更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm80Controller->updateRecord：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = "他のユーザによりデータが削除または変更されているため、更新が行えませんでした。";
        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->updateRecord：更新処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/deleteRecord で呼ばれる。
     */
    public function deleteRecord()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfm80Controller->deleteRecord：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $createDateTime = $requestData['createDateTime'];
        $dao = new Tmfm80Dao($this);

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //更新チェックと行ロックの取得
                //M_APIクライアント 更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIClint($requestData, $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                //M_APIクライアント利用機能 更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIClientUtilizationFeature($requestData, $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                //M_APIユーザ 更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIUser($requestData, $createDateTime)) {
                    throw new AspitException('有効なAPIユーザが紐づいているため削除できませんでした。');
                }
                return $dao->deleteTable($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm80Controller->deleteRecord：削除処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = "他のユーザによりデータが削除または変更されているため、削除が行えませんでした。";
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm80Controller->deleteRecord：削除処理', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->deleteRecord：削除処理', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
        return FcMode::NORMAL;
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
