<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Other;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitOtherController;
use App\Controller\Food\Other\Dao\Tzf030Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「内部設定画面」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/other/tzf030/ と対応。
 *
 * @category Controller
 * @version  Rev 23.10.2  V2A9-505 内部設定画面の作成（s-1230） 新規作成 by 森口
 */
class Tzf030Controller extends BaseAspitOtherController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.10.2';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** DB接続先区分 勤怠DB */
    public const DB_CONNECTION_KINTAI = '2';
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
        //PCのみ
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 内部設定一覧検索条件入力初期表示。
     *
     * URL:/ASPIT_BASE/food/other/tzf030/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('内部設定一覧検索条件入力初期表示');
        $this->logger->debug('Tzf030Controller->index：内部設定一覧検索条件入力初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(21001, 0);

            //・変数初期化処理
            $dao = new Tzf030Dao($this, ConnectionNo::STANDARD);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            // モジュールセレクトボックス用リスト取得
            $moduleList = $dao->selectModuleSettingList();

            // マスタ設定がない場合
            if (empty($moduleList)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '内部設定を使用する場合は、内部設定マスタに対象データを設定してください。');
                return;
            }
            array_unshift($moduleList, '');
            $moduleList = array_combine($moduleList, $moduleList);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tzf030', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tzf030', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SETTING_MEISAI', 'tzf030', 'loadLayerSettingMeisai');
            $this->addJsUrlParameter('URL_LOAD_SETTING_MEISAI', 'tzf030', 'loadSettingMeisai');
            $this->addJsUrlParameter('URL_LOAD_SETTING_MEISAI_FOR_APPEND', 'tzf030', 'loadSettingMeisaiForAppend');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DESCRIPTION', 'tzf030', 'loadLayerDescription');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tzf030', 'updateRecords');

            //・画面固有View変数の初期化
            $this->set(compact('moduleList', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tzf030Controller->index：内部設定一覧検索条件入力初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 内部設定一覧HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf030/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('内部設定一覧HTML読み込み処理');
        $this->logger->debug('Tzf030Controller->loadMeisai：内部設定一覧HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'recordNo'       => '',
            'module'         => '',
        ];

        $dao = new Tzf030Dao($this, ConnectionNo::STANDARD);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }
            $pagingData = $dao->selectSearchMeisai($requestData, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tzf030Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 内部設定明細検索条件入力HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf030/loadLayerSettingMeisai で呼ばれる。
     */
    public function loadLayerSettingMeisai()
    {
        $this->logger->operation('内部設定明細検索条件入力HTML読み込み処理');
        $this->logger->debug('Tzf030Controller->loadLayerSettingMeisai：内部設定明細検索条件入力HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tzf030Dao($this, ConnectionNo::STANDARD);
        $searchConditionList = [];
        $recodeNo = $requestData["selectRecodeNo"];

        try {
            //検索条件の取得
            $tmpSearchConditionList = $dao->selectSearchCondition($recodeNo);
            $searchConditionList = array_map(function ($searchCondition) {
                if (strstr($searchCondition, '.')) {
                    // 検索項目にテーブル名が設定してある場合を考慮
                    $ret = mb_substr($searchCondition, mb_strrpos($searchCondition, '.') + 1, mb_strlen($searchCondition));
                } else {
                    $ret = $searchCondition;
                }
                return $ret;
            }, $tmpSearchConditionList);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tzf030Controller->loadLayerSettingMeisai：内部設定明細検索条件入力HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'searchConditionList', 'recodeNo'));
    }

    /**
     * 内部設定明細項目説明HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf030/loadLayerDescription で呼ばれる。
     */
    public function loadLayerDescription()
    {
        $this->logger->operation('内部設定明細項目説明HTML読み込み処理');
        $this->logger->debug('Tzf030Controller->loadLayerDescription：内部設定明細項目説明HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tzf030Dao($this, ConnectionNo::STANDARD);
        $itemDescription = '';

        try {
            //項目説明の取得
            $itemDescription = $dao->selectItemDescription($requestData['recodeNo'], $requestData['itemName']);
            if (empty($itemDescription['内部設定方法'])) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tzf030Controller->loadLayerDescription：内部設定明細項目説明HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tzf030Controller->loadLayerDescription：内部設定明細項目説明HTML読み込み処理エラー', $e);
            $resultCode = CODE_DB_ERROR;
        }
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'itemDescription'));
    }

    /**
     * 内部設定明細HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf030/loadSettingMeisai で呼ばれる。
     */
    public function loadSettingMeisai()
    {
        $this->logger->operation('内部設定明細HTML読み込み処理');
        $this->logger->debug('Tzf030Controller->loadSettingMeisai：内部設定明細HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'codeFrom_'      => '',
            'codeTo_'        => '',
        ];
        $dao = new Tzf030Dao($this, ConnectionNo::STANDARD);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $searchConditionData = [];
        $searchConditionMeisai = [];
        $workDao = new Tzf030Dao($this, ConnectionNo::STANDARD);

        try {
            //内部設定データの取得
            $this->logger->debug('Tzf030Controller->loadSettingMeisai：内部設定データのレコードを取得');
            $searchConditionData = $dao->selectSettingDataList($requestData['recodeNo']);
            $searchConditionMeisai = $dao->selectSettingDataMeisaiList($requestData['recodeNo']);
            if ($searchConditionData['DB接続先区分'] == self::DB_CONNECTION_KINTAI) {
                //・DB接続（勤怠DB接続）
                $this->connectDatabase(ConnectionNo::KINTAI);
                $dao = new Tzf030Dao($this, ConnectionNo::KINTAI);
            }
            // 更新対象データ取得
            $updateDataList = $dao->selectUpdateItemList($searchConditionData, $searchConditionMeisai, $requestData);
            // 表示項目取得
            $displayItemList = $dao->selectDisplayItemList($searchConditionData, $requestData);

            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                // ワークテーブル登録
                $this->logger->debug('Spl020Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $workDao->insertWorkTable($createDateTime, $updateDataList, $requestData['recodeNo'], $searchConditionData, $searchConditionMeisai);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                // ワークテーブル更新
                for ($i = 0; $i < $requestData['detailCount']; $i++) {
                    $keyData = $requestData['searchItem_' . $requestData['itemSuffix_' . $i]];
                    $itemSuffix = implode('_', $keyData);
                    $dao->updateWorkByMeisaiData($createDateTime, $requestData);
                }

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            // 画面表示ﾃﾞｰﾀの取得
            $workDao->selectSearchSettingMeisai($requestData['createDateTime'], $pagingData, $displayItemList);

            if (count($searchConditionMeisai) === 0) {
                $resultCode = CODE_DB_ERROR;
            } elseif ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException|AspitException $e) {
            $this->logger->error('Tzf030Controller->loadSettingMeisai：データ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'searchConditionData', 'searchConditionMeisai'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf030/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tzf030Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tzf030Dao($this, ConnectionNo::STANDARD);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $searchConditionData = $dao->selectSettingDataList($requestData['recodeNo']);
            $searchConditionMeisai = $dao->selectSettingDataMeisaiList($requestData['recodeNo']);

            $rowCount = $this->transaction(function () use ($dao, $searchConditionData, $searchConditionMeisai, $requestData) {
                $result = 0;
                $searchConditionList = array_map(function ($searchCondition) {
                    if (strstr($searchCondition, '.')) {
                        // 検索項目にテーブル名が設定してある場合を考慮
                        $ret = mb_substr($searchCondition, mb_strrpos($searchCondition, '.') + 1, mb_strlen($searchCondition));
                    } else {
                        $ret = $searchCondition;
                    }
                    return $ret;
                }, explode(',', $searchConditionData['検索項目']));
                $updateItemList = array_map(function ($data) {
                    return $data['項目名'];
                }, $searchConditionMeisai);

                // ワークテーブルの登録
                for ($i = 0; $i < $requestData['detailCount']; $i++) {
                    $keyData = $requestData['searchItem_' . $requestData['itemSuffix_' . $i]];
                    $itemSuffix = implode('_', $keyData);
                    $dao->insertWorkTable($requestData, $itemSuffix);
                }

                // 内部設定明細ワークデータ取得
                $searchConditionMeisaiWorkList = $dao->selectWorkTable($requestData['recodeNo']);

                foreach ($searchConditionMeisaiWorkList as $searchConditionMeisaiWork) {

                    $keyData = explode(',', $searchConditionMeisaiWork['primaryKey']);
                    if ($searchConditionData['DB接続先区分'] == self::DB_CONNECTION_KINTAI) {
                        //・DB接続（勤怠DB接続）
                        $this->connectDatabase(ConnectionNo::KINTAI);
                        $dao = new Tzf030Dao($this, ConnectionNo::KINTAI);
                    }
                    if ($searchConditionMeisaiWork['削除区分'] == 1) {
                        // 実テーブル削除処理
                        $result += $dao->deleteTable($requestData['updateTable'], $searchConditionList, $keyData);
                    } else {
                        // 実テーブル登録・更新処理
                        $result += $dao->updateRecords($requestData['updateTable'], $searchConditionList, $updateItemList, $keyData, $searchConditionMeisaiWork['updateData']);
                    }
                }

                if ($searchConditionData['DB接続先区分'] == self::DB_CONNECTION_KINTAI) {
                    //・DB接続（通常DB接続）
                    $this->connectDatabase(ConnectionNo::STANDARD);
                    $dao = new Tzf030Dao($this, ConnectionNo::STANDARD);
                }
                // ワークテーブル事後削除
                $dao->deleteWorkTable();
                return $result;
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tzf030Controller->updateRecords：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tzf030Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tzf030Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = 'データの登録に失敗しました。登録内容をご確認ください。';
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
