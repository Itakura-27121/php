<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf340Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠データ移行」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf340/ と対応。
 *
 * @category Controller
 * @version  Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
class Tbf340Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '18.11.1';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 15;
    /** 同時予約件数の上限。 */
    const RESERVE_DUPLICATION_LIMIT = 5;

    /** データ移行ステータス */
    /** 未処理 */
    const DATA_MIGRATION_UNTREATED = '0';
    /** 移行済み */
    const DATA_MIGRATION_TREATED = '1';
    /** 移行失敗 */
    const DATA_MIGRATION_FAILED = '9';

    /** 勤怠使用区分 */
    /** 勤怠2018以前 */
    const KINTAI_USE_KUBUN_BEFORE = '1';
    /** 勤怠2018移行済み */
    const KINTAI_USE_KUBUN_AFTER = '2';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** @var array 予約日時(時間)のリスト(※5～6は除外)。 */
    private $targetTimeList = [
        '-1' => '',
        '0'  => '0',
        '1'  => '1',
        '2'  => '2',
        '3'  => '3',
        '4'  => '4',
        '7'  => '7',
        '8'  => '8',
        '9'  => '9',
        '10' => '10',
        '11' => '11',
        '12' => '12',
        '13' => '13',
        '14' => '14',
        '15' => '15',
        '16' => '16',
        '17' => '17',
        '18' => '18',
        '19' => '19',
        '20' => '20',
        '21' => '21',
        '22' => '22',
        '23' => '23',
    ];

    /** @var array 表示件数のリスト。 */
    private $pageLimitList = [
        '5'  => '5',
        '10' => '10',
        '15' => '15',
        '20' => '20',
        '25' => '25',
    ];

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
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（通常接続）
        $this->connectDatabase(ConnectionNo::STANDARD);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf340/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('「勤怠データ移行」画面初期表示');
        $this->logger->debug('Tbf340Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2014, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];
        $minYear = date_create_immutable('today')->format('Y');
        $maxYear = date_create_immutable('today')->modify('+1 year')->format('Y');
        $dao = new Tbf340Dao($this);
        $targetTimeList = $this->targetTimeList;
        $pageLimitList = $this->pageLimitList;

        //[M_営業担当者]データ取得
        $this->logger->debug('Tbf340Controller->index：[M_営業担当者]データ取得');
        $salesList = $dao->selectSalesMaster();
        $salesList = ['0' => ''] + $salesList;

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbf340', 'loadMeisai');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_DATA_MIGRATION_RESERVATION', 'tbf340', 'loadLayerKintaiDataMigrationReservation');
        $this->addJsUrlParameter('URL_INSERT_RESERVATION', 'tbf340', 'insertReservation');
        $this->addJsUrlParameter('URL_UPDATE_RESERVATION', 'tbf340', 'updateReservation');
        $this->addJsUrlParameter('URL_DELETE_RESERVATION', 'tbf340', 'deleteReservation');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'pageLimitList', 'minYear', 'maxYear', 'targetTimeList', 'salesList'));
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf340/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tbf340Controller->loadMeisai：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf340Dao($this);
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => '',
                'reserved'       => '',
                'unreserved'     => '',
            ];
        $pagingData = new PagingItem();

        try {
            //[B_勤怠移行管理2018]のレコードを取得
            $this->logger->debug('Tbf340Controller->loadMeisai：[B_勤怠移行管理2018]のレコードを取得');
            $migrationReserveList = $dao->selectMigrationReserveList($meisaiFormData);

            if ($migrationReserveList) {
                if ($meisaiFormData['createDateTime'] === '') {
                    $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                    //初回は１ページ目を表示
                    $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                    $pagingData->limitList = $this->pageLimitList;
                    $pagingData->page = 1;
                } else {
                    //指定ページへのページネーション
                    $pagingData->limit = (int)$meisaiFormData['limit'];
                    $pagingData->limitList = $this->pageLimitList;
                    $pagingData->page = (int)$meisaiFormData['page'];
                }

                $pagingData->total = count($migrationReserveList);
                $resultList = [];
                for ($idx = $pagingData->rowNumberFrom(); $idx <= $pagingData->rowNumberTo(); $idx++) {
                    if ($idx <= $pagingData->total) {
                        //予約日時の設定
                        if ($migrationReserveList[$idx - 1]['直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ'] !== self::DATA_MIGRATION_TREATED && $this->notEmpty($migrationReserveList[$idx - 1]['予約日']) && $this->notEmpty($migrationReserveList[$idx - 1]['予約時刻'])) {
                            $reserveDateTime = date_create($migrationReserveList[$idx - 1]['予約日'])->format('Y年m月d日') .
                                '(' . DateTimeUtility::getWeekdayAbbr(date_create($migrationReserveList[$idx - 1]['予約日'])) . ') ' .
                                sprintf('%02d', $migrationReserveList[$idx - 1]['予約時刻']) . '時';
                        } else {
                            $reserveDateTime = '';
                        }

                        $resultList[] = [
                            '予約番号'          => $migrationReserveList[$idx - 1]['予約番号'],
                            '営業担当'          => $migrationReserveList[$idx - 1]['営業担当'],
                            '企業コード'         => $migrationReserveList[$idx - 1]['企業コード'],
                            '企業名称'          => $migrationReserveList[$idx - 1]['企業名称'],
                            '移行状況'          => $migrationReserveList[$idx - 1]['移行状況'],
                            '予約日時'          => $reserveDateTime,
                            '予約日'           => $migrationReserveList[$idx - 1]['予約日'],
                            '予約時刻'          => $migrationReserveList[$idx - 1]['予約時刻'],
                            '移行完了日時'        => $migrationReserveList[$idx - 1]['移行完了日時'],
                            '直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ' => $migrationReserveList[$idx - 1]['直近ﾃﾞｰﾀ移行ｽﾃｰﾀｽ'],
                            '過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ' => $migrationReserveList[$idx - 1]['過去ﾃﾞｰﾀ移行ｽﾃｰﾀｽ'],
                            '勤怠使用区分'        => $migrationReserveList[$idx - 1]['勤怠使用区分'],
                        ];
                    } else {
                        break;
                    }
                }

                $pagingData->data = $resultList;
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf340Controller->loadMeisai：データ取得失敗：' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'meisaiFormData'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf340/loadLayerKintaiDataMigrationReservation で呼ばれる。
     */
    public function loadLayerKintaiDataMigrationReservation()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tbf340Controller->loadLayerKintaiDataMigrationReservation：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $insertFormData = $this->request->getData();
        $targetTimeList = $this->targetTimeList;
        $dao = new Tbf340Dao($this);

        //予約なしの場合、予約日はシステム日付＋3日
        if (!$this->notEmpty($insertFormData['reserveDate'])) {
            $insertFormData['reserveDate'] = date_create_immutable('today')->modify('+3 day')->format(DateTimeUtility::DATE);
        }

        try {
            //FCｵｰﾅｰ企業の一覧を取得
            $this->logger->debug('Tbf340Controller->loadLayerKintaiDataMigrationReservation：FCｵｰﾅｰ企業の一覧を取得');
            $fcOwnerKigyoList = $dao->selectFcOwnerKigyoList($insertFormData['kigyoCode']);

            //SVRユーザーの一覧を取得
            $this->logger->debug('Tbf340Controller->loadLayerKintaiDataMigrationReservation：SVRユーザーの一覧を取得');
            $svrUserList = $dao->selectSvrUserList($insertFormData['kigyoCode']);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf340Controller->loadMeisai：データ取得失敗：' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'insertFormData', 'targetTimeList', 'fcOwnerKigyoList', 'svrUserList'));
    }

    /**
     * 登録処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf340/insertReservation で呼ばれる。
     */
    public function insertReservation()
    {
        $this->logger->operation('登録処理');
        $this->logger->debug('Tbf340Controller->insertReservation：登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $insertFormData = $this->request->getData();
        $dao = new Tbf340Dao($this);

        try {
            //同一日時のデータ移行予約件数を取得
            $this->logger->debug('Tbf340Controller->insertReservation：同一日時のデータ移行予約件数を取得');
            $count = $dao->selectReserveCount($insertFormData['targetDateForInsertForm'], $insertFormData['targetTimeForInsertForm']);

            if ($count >= self::RESERVE_DUPLICATION_LIMIT) {
                $checkError = '1';
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '同じ日時の予約設定が既に' . self::RESERVE_DUPLICATION_LIMIT . '件（上限）存在するため登録できません。';
            } else {
                //データ移行予約登録処理
                $this->logger->debug('Tbf340Controller->insertReservation：データ移行予約登録処理');
                $this->transaction(function () use ($dao, $insertFormData) {
                    return $dao->insertKintaiMigrationReservation($insertFormData);
                }, $dao->getConnectionNo());

                $checkError = '0';
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf340Controller->insertReservation：データ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'checkError'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf340/updateReservation で呼ばれる。
     */
    public function updateReservation()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tbf340Controller->updateReservation：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $updateFormData = $this->request->getData();
        $dao = new Tbf340Dao($this);

        try {
            //同一日時のデータ移行予約件数を取得
            $this->logger->debug('Tbf340Controller->updateReservation：同一日時のデータ移行予約件数を取得');
            $count = $dao->selectReserveCount($updateFormData['targetDateForInsertForm'], $updateFormData['targetTimeForInsertForm']);

            if ($count >= self::RESERVE_DUPLICATION_LIMIT) {
                $checkError = '1';
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '同じ日時の予約設定が既に' . self::RESERVE_DUPLICATION_LIMIT . '件（上限）存在するため更新できません。';
            } else {
            //データ移行予約更新処理
            $this->logger->debug('Tbf340Controller->updateReservation：データ移行予約更新処理');
            $this->transaction(function () use ($dao, $updateFormData) {
                return $dao->updateKintaiMigrationReservation($updateFormData);
            }, $dao->getConnectionNo());

                $checkError = '0';
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf340Controller->updateReservation：データ更新失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'checkError'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf340/deleteReservation で呼ばれる。
     */
    public function deleteReservation()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tbf340Controller->deleteReservation：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $deleteFormData = $this->request->getData();
        $dao = new Tbf340Dao($this);

        try {
            //データ移行予約削除処理
            $this->logger->debug('Tbf340Controller->deleteReservation：データ移行予約削除処理');
            $this->transaction(function () use ($dao, $deleteFormData) {
                return $dao->deleteKintaiMigrationReservation($deleteFormData);
            }, $dao->getConnectionNo());

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf340Controller->deleteReservation：データ削除失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
