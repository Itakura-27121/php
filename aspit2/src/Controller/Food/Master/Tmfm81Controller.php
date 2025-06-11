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
use App\Controller\Food\Master\Dao\Tmfm81Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「APIユーザマスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfm81/ と対応。
 *
 *
 * @category Controller
 * @version  Rev 25.5.27  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
class Tmfm81Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.5.27';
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
        $this->setIsPopup();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfm81/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmfm81Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13092, 1);

            //・変数初期化処理
            $requestData = $this->request->getData() + ['clientId' => ''];
            $dao = new Tmfm81Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            if (empty($requestData['clientId'])) {
                //必須のclientIdが無い時エラー画面表示
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '引継ぎ情報が正しく取得できませんでした。');
                return;
            }

            //・クライアント名称/IDの取得
            $dataList = $dao->selectClientNameByClientIdList($requestData['clientId']);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfm81', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_INSERT', 'tmfm81', 'loadLayerInsert');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DETAIL', 'tmfm81', 'loadLayerDetail');
            $this->addJsUrlParameter('URL_INSERT_RECORD', 'tmfm81', 'insertRecord');
            $this->addJsUrlParameter('URL_UPDATE_RECORD_STATUS', 'tmfm81', 'updateRecordStatus');
            $this->addJsUrlParameter('URL_UPDATE_RECORD_PASSWORD', 'tmfm81', 'updateRecordPassword');
            $this->addJsUrlParameter('URL_DELETE_RECORD', 'tmfm81', 'deleteRecord');

            //・画面固有View変数の初期化
            $this->set(compact('dataList', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfm81Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm81/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmfm81Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tmfm81Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tmfm81Controller->loadMeisai：[WM_APIユーザマスタ]ワークデータ登録');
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
            $this->logger->debug('Tmfm81Controller->loadMeisai：[WM_APIユーザマスタ]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm81Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 新規登録レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm81/loadLayerInsert で呼ばれる。
     */
    public function loadLayerInsert()
    {
        $this->logger->operation('新規登録レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm81Controller->loadLayerInsert：新規登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm81Dao($this);
        $dataList = '';

        try {
            $dataList = $dao->selectClientNameByClientIdList($requestData['clientId']);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm81Controller->loadLayerInsert：新規登録レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'dataList'));
    }

    /**
     * 詳細レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm81/loadLayerDetail で呼ばれる。
     */
    public function loadLayerDetail()
    {
        $this->logger->operation('詳細レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm81Controller->loadLayerDetail：詳細レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm81Dao($this);
        $detailList = [];

        try {
            $detailList = $dao->selectDetailList($requestData['userId']);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm81Controller->loadLayerDetail：詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->getCode();
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm81Controller->loadLayerDetail：詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'detailList'));
    }

    /**
     * 登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm81/insertRecord で呼ばれる。
     */
    public function insertRecord()
    {
        $this->logger->operation('登録処理');
        $this->logger->debug('Tmfm81Controller->insertRecord：登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm81Dao($this);
        $resultData = [];

        //・登録処理
        try {
            //・トランザクションテーブルへの登録
            $apiUserId = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                // M_APIユーザ存在チェック 企業重複NG(テーブルロック有)
                if ($dao->selectExistsAPIClient($requestData)) {
                    throw new AspitDuplicateException("データが重複するため登録ができませんでした。");
                }
                return $dao->insertRecordApiUser($requestData, $updateDateTime);
            }, $dao->getConnectionNo());
            $this->logger->debug('Tmfm81Controller->insertRecord：登録処理成功');
            //画面表示用データ取得
            $resultData = $dao->selectAPIUser($requestData['clientId'], $apiUserId);
            switch ($resultData['fcMode']) {
                case FcMode::NORMAL;
                    $resultData['fcMode'] = '通常';
                    break;
                case FcMode::FC_SEE;
                    $resultData['fcMode'] = 'FCジー';
                    break;
                case FcMode::FC_SER;
                    $resultData['fcMode'] = 'FCザー';
                    break;
            }
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "登録が完了しました。内容は以下の通りとなります。";
        } catch (AspitDuplicateException $e) {
            $this->logger->error('Tmfm81Controller->insertRecord：登録処理エラー', $e);
            $resultCode = CODE_SQL_DUPLICATE_KEY;
            $resultMessage = $e->getMessage();
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm81Controller->insertRecord：登録処理エラー', $e);
            $resultCode = CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        } catch (AspitException $e) {
            $this->logger->error('Tmfm81Controller->insertRecord：登録処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'resultData'));
    }

    /**
     * 利用停止フラグ更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm81/updateRecordStatus で呼ばれる。
     */
    public function updateRecordStatus()
    {
        $this->logger->operation('利用停止フラグ更新処理');
        $this->logger->debug('Tmfm81Controller->updateRecordStatus：利用停止フラグ更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm81Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIUser($requestData['clientId'], $requestData['userId'], $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                //更新
                $dao->updateRecordStatus($requestData['clientId'], $requestData['userId'], $requestData['isSuspend'], $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfm81Controller->updateRecord：利用停止フラグ更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm81Controller->updateRecord：利用停止フラグ更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = "他のユーザによりデータが削除または変更されているため、" . ($requestData['suspend'] == "true" ? "利用再開" : "利用停止") . "が行えませんでした。";
        } catch (AspitException $e) {
            $this->logger->error('Tmfm81Controller->updateRecord：利用停止フラグ更新処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * パスワード再生成処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm81/updateRecordPassword で呼ばれる。
     */
    public function updateRecordPassword()
    {
        $this->logger->operation('パスワード再生成処理');
        $this->logger->debug('Tmfm81Controller->updateRecordPassword：パスワード再生成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm81Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIUser($requestData['clientId'], $requestData['userId'], $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                //更新
                $dao->updateRecordPassword($requestData['clientId'], $requestData['userId'], $updateDateTime);
                //APIユーザパスワード再発行前のアクセストークン・リフレッシュトークンを無効化
                $dao->deleteAccessTokenAndRefreshToken($requestData['clientId'], $requestData['userId']);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfm81Controller->updateRecordPassword：パスワード再生成処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm81Controller->updateRecordPassword：パスワード再生成処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = "他のユーザによりデータが削除または変更されているため、パスワードの再生成が行えませんでした。";
        } catch (AspitException $e) {
            $this->logger->error('Tmfm81Controller->updateRecordPassword：パスワード再生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm81/deleteRecord で呼ばれる。
     */
    public function deleteRecord()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfm81Controller->deleteRecord：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $createDateTime = $requestData['createDateTime'];
        $dao = new Tmfm81Dao($this);

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //M_APIユーザ 更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime_APIUser($requestData['clientId'], $requestData['userId'], $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                return $dao->deleteTable($requestData['clientId'], $requestData['userId']);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm81Controller->deleteRecord：削除処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = "他のユーザによりデータが削除または変更されているため、削除が行えませんでした。";
        } catch (AspitException $e) {
            $this->logger->error('Tmfm81Controller->deleteRecord：削除処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
