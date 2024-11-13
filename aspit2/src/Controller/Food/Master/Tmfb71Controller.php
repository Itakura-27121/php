<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfb71Dao;
use App\Controller\Food\Master\Item\Tmfb70Define;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「配送部門用配送・締時間設定(複写登録)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfb71/ と対応。
 *
 * @category Controller
 * @version  Rev 24.8.21  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
class Tmfb71Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.8.21';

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
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfb71/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmfb71Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13087, 0);

            //・変数初期化処理
            /*--------------------------------------------------------------------------------
             * ■ 引継値の取得
             *--------------------------------------------------------------------------------*/
            $requestData = $this->request->getData();

            //・変数初期化処理
            $dao = new Tmfb71Dao($this);
            $copyFromList = [];
            $leadTimeList = [];

            //・引継ぎ値存在チェック
            if (!$this->notEmpty($requestData)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
                return;
            }

            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'     => $this->getFCMode(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate()
            ];

            //本部または配送センターかのチェック用データ取得
            $isLogonHaisou = $dao->selectExistKigyoHaisouList();

            //作業ユーザが本部または配送センターかのチェック
            if ($this->isTenpo() && !$isLogonHaisou) {
                //店舗の場合
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '本部または配送センター以外は利用できません');
                return;
            }

            //-->店舗リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            $criteria['tenpoKubun'] = TenpoKubun::HAISOU;
            //-->配送部門リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '配送部門'));
                return;
            }

            //配送パターンセレクトボックス用データ取得
            $haisouPatternList = $dao->selectHaisouPatternList();
            array_unshift($haisouPatternList, '基本配送');

            //リードタイムリスト（曜日ごと）
            for ($i = 1; $i <= 7; $i++) {
                $leadTimeList[$i] = $dao->selectPreviousDaysList(14, $i);
            }
            //ピッキングリスト
            $pickingList = $dao->selectPreviousDaysList(7);
            //締時間リスト
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

            if ($requestData['chikuCode']) {
                $rowType = Tmfb70Define::ROW_TYPE_CHIKU;
                $code = $requestData['chikuCode'];
            } else if ($requestData['tenpoCode']) {
                $rowType = Tmfb70Define::ROW_TYPE_TENPO;
                $code = $requestData['tenpoCode'];
            } else {
                $rowType = Tmfb70Define::ROW_TYPE_BASIC;
                $code = $requestData['kigyoCode'];
            }

            if ($requestData['searchType'] === Tmfb70Define::SEARCH_TYPE_HAISOU) {
                //・複写元発注データ取得
                $copyFromHacchuList = $dao->selectTargetHacchuInfo($requestData);
                //・複写元ピッキング日取得
                $copyFromPickingData = $dao->selectTargetPickingInfo($requestData);
                //・複写元休日設定データ取得
                $copyFromHolidayList = $dao->selectTargetHolidayInfo($requestData);

                $copyFromList += [
                    'hacchu'     => $copyFromHacchuList,
                    'picking'    => $copyFromPickingData,
                    'holiday'    => $copyFromHolidayList,
                    'rowType'    => $rowType,
                    'code'       => $code,
                    'targetName' => $requestData['targetName'],
                ];

            } else {
                //・複写元締時間データ取得
                $copyFromShimeTimeList = $dao->selectTargetShimeTimeInfo($requestData);

                $copyFromList += [
                    'shimeTime'  => $copyFromShimeTimeList,
                    'rowType'    => $rowType,
                    'code'       => $code,
                    'targetName' => $requestData['targetName'],
                ];
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfb71', 'loadMeisai');
            $this->addJsUrlParameter('URL_GET_VALIDATION_CONFIRM_HAISOU', 'tmfb71', 'getValidationConfirmHaisou');
            $this->addJsUrlParameter('URL_GET_VALIDATION_CONFIRM_SHIME_TIME', 'tmfb71', 'getValidationConfirmShimeTime');
            $this->addJsUrlParameter('URL_LOAD_CONFIRM', 'tmfb71', 'loadConfirm');
            $this->addJsUrlParameter('URL_INSERT_HAISOU_COPY', 'tmfb71', 'insertHaisouCopy');
            $this->addJsUrlParameter('URL_INSERT_SHIME_TIME_COPY', 'tmfb71', 'insertShimeTimeCopy');
            $this->addJsBoolParameter('isLogonHaisou', $isLogonHaisou);
            $this->addJsNumberParameter('logonTenpoCode', $this->getWorkBrcCode());

            //・画面固有View変数の初期化
            $this->set(compact('requestData', 'copyFromList', 'leadTimeList', 'pickingList', 'shimeTimeList', 'haisouPatternList', 'isLogonHaisou'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfb71Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb71/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmfb71Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'      => '',
            'customOnly'          => ExistsFilter::ALL,
            'overwriteWithParent' => EnableFilter::DISABLE,
            'activeTenpoOnly'     => ExistsFilter::ALL,
            'searchType'          => Tmfb70Define::SEARCH_TYPE_HAISOU,
            'hacchuType'          => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb71Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $resultData = [];
        $leadTimeList = [];
        $pickingList = [];
        $shimeTimeList = [];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;
                $requestData['systemDate'] = date_create_immutable('today')->format(DateTimeUtility::DATE);
                if ($this->isTenpo()) {
                    //配送部門ログオン時
                    $haisouBumonCode = $this->getWorkBrcCode();
                } else {
                    //選択した配送部門CDを取得
                    $haisouBumonCode = substr($requestData['haisouBumon'], 8);
                }

                //・ワークデータを登録
                $this->logger->debug('Tmfb71Controller->loadMeisai：[WM_配送部門用配送締時間基本設定_複写]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData + [
                        'fcmode'          => $this->getFCMode(),
                        'tenpoKubun'      => $this->getTenpoKubun(),
                        'baseDate'        => $this->getBaseDate(),
                        'haisouBumonCode' => $haisouBumonCode
                    ]);
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tmfb71Controller->loadMeisai：[WM_配送部門用配送締時間基本設定_複写]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);
            }

            //リードタイムリスト、ピッキング日リスト（曜日ごと）
            for ($i = 1; $i <= 7; $i++) {
                $leadTimeList[$i] = $dao->selectPreviousDaysList(14, $i);
            }

            //ピッキングリスト
            $pickingList = $dao->selectPreviousDaysList(7);

            //締時間リスト
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfb71Controller->loadMeisai：[WM_配送部門用配送締時間基本設定_複写]ワークデータのレコードを取得');
            $resultData = $dao->selectSearchMeisai($createDateTime);
            if (count($resultData) === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfb71Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'resultData', 'leadTimeList', 'pickingList', 'shimeTimeList'));
    }

    /**
     * 配送チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmfb71/getValidationConfirmHaisou で呼ばれる。
     */
    public function getValidationConfirmHaisou()
    {
        $this->logger->operation('配送更新前チェック結果取得');
        $this->logger->debug('tmfb71Controller->getValidationConfirmHaisou：配送更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'hacchuType'     => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb71Dao($this);
        $resultType = '';
        $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;

        try {
            //・ワークデータ更新
            $this->logger->debug('tmfb71Controller->getValidationConfirmHaisou：[WM_配送部門用配送締時間基本設定_複写]ワークデータ更新');
            $dao->updateWorkByRequestData($requestData['createDateTime'], $requestData);
            //・明細で選択した複写先レコードを取得
            $copyToList = $dao->selectCopyTarget($requestData['createDateTime']);

            //・複写元を取得
            $copyFromData = $dao->selectHaisouData($requestData['copyFromKigyoCode'], $requestData['copyFromChikuCode'],
                $requestData['copyFromTenpoCode'], $requestData['copyFromHaisouBumonCode'], $requestData['copyFromHaisouPatternCode'], $isAdditional);

            //納品日に対する締時間が設定しているかチェック(上位情報含む)
            [$resultType, $resultMessage] = $dao->validateExistShimeTimeAndGetMessage($copyFromData, $copyToList);

            if ($resultType === Tmfb70Define::RESULT_TYPE_VALID) {
                //OK
                //・ピッキング日の相関チェック
                [$resultType, $resultMessage] = $dao->validateExistPickingAndGetMessage($requestData, $copyToList, $isAdditional);

                if ($resultType === Tmfb70Define::RESULT_TYPE_VALID) {
                    //OK
                    foreach ($copyToList as $copyToData) {
                        //・チェック結果の取得
                        if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL) {
                            //通常発注用のチェック処理
                            [$resultType, $resultMessage] = $dao->selectValidationConfirmHaisou_Normal($copyFromData, $copyToData);
                        } else {
                            //追加発注用のチェック処理
                            [$resultType, $resultMessage] = $dao->selectValidationConfirmHaisou_Additional($copyFromData, $copyToData);
                        }
                        if ($resultType === Tmfb70Define::RESULT_TYPE_ERROR) {
                            break;
                        }
                    }
                }
            }
        } catch (AspitException $e) {
            $this->logger->error('tmfb71Controller->getValidationConfirmHaisou：配送更新前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage'));
    }

    /**
     * 締時間チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/Tmfb71/getValidationConfirmShimeTime で呼ばれる。
     */
    public function getValidationConfirmShimeTime()
    {
        $this->logger->operation('締時間更新前チェック結果取得');
        $this->logger->debug('Tmfb71Controller->getValidationConfirmShimeTime：締時間更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'hacchuType'     => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb71Dao($this);
        $resultType = '';
        $resultMessage = '';
        $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;

        try {
            //・ワークデータ更新
            $this->logger->debug('Tmfb71Controller->getValidationConfirmShimeTime：[WM_配送部門用配送締時間基本設定_複写]ワークデータ更新');
            $dao->updateWorkByRequestData($requestData['createDateTime'], $requestData);
            //・明細で選択した複写先レコードを取得
            $copyToList = $dao->selectCopyTarget($requestData['createDateTime']);

            //複写元を取得
            $copyFromData = $dao->selectShimeTimeData($requestData['copyFromKigyoCode'], $requestData['copyFromChikuCode'],
                $requestData['copyFromTenpoCode'], $requestData['copyFromHaisouBumonCode'], $requestData['copyFromHaisouPatternCode'], $isAdditional);

            foreach ($copyToList as $copyToData) {
                //・チェック結果の取得
                if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL) {
                    //通常発注用のチェック処理
                    [$resultType, $resultMessage] = $dao->selectValidationConfirmShimeTime_normal($copyFromData, $copyToData);
                } else {
                    //追加発注用のチェック処理
                    [$resultType, $resultMessage] = $dao->selectValidationConfirmShimeTime_additional($copyFromData, $copyToData);
                }
                if ($resultType === Tmfb70Define::RESULT_TYPE_ERROR) {
                    break;
                }
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfb71Controller->getValidationConfirmShimeTime：締時間更新前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage'));
    }

    /**
     * 確認画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb71/loadConfirm で呼ばれる。
     */
    public function loadConfirm()
    {
        $this->logger->operation('確認画面HTML読み込み処理');
        $this->logger->debug('Tmfb71Controller->loadConfirm：確認画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $resultData = [];
        $dao = new Tmfb71Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $leadTimeList = [];
        $pickingList = [];
        $shimeTimeList = [];
        try {
            //リードタイムリスト、ピッキング日リスト（曜日ごと）
            for ($i = 1; $i <= 7; $i++) {
                $leadTimeList[$i] = $dao->selectPreviousDaysList(14, $i);
            }

            //ピッキングリスト
            $pickingList = $dao->selectPreviousDaysList(7);

            //締時間リスト
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfb71Controller->loadConfirm：[WM_配送部門用配送締時間基本設定_複写]ワークデータのレコードを取得');
            //複写先の情報取得
            $resultData = $dao->selectCopyTarget($createDateTime);

            if (count($resultData) === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfb71Controller->loadConfirm：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        $this->set(compact('resultCode', 'requestData', 'resultData', 'createDateTime', 'leadTimeList', 'pickingList', 'shimeTimeList'));
    }

    /**
     * 配送複写登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb71/insertHaisouCopy で呼ばれる。
     */
    public function insertHaisouCopy()
    {
        $this->logger->operation('配送更新処理');
        $this->logger->debug('Tmfb71Controller->insertHaisouCopy：配送更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tmfb71Dao($this);
        $resultMessage = "";

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->insertHaisouRecordCopy($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfb71Controller->insertHaisouCopy：配送複写登録処理成功');
            $resultCode = CODE_INSERT_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            if ($resultCode === CODE_INSERT_FAILED) {
                $this->logger->error('Tmfb71Controller->insertHaisouCopy：配送複写登録処理チェックエラー', $e);
            } else {
                $this->logger->error('Tmfb71Controller->insertHaisouCopy：配送複写登録処理エラー', $e);
                $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 締時間複写登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb71/insertShimeTimeCopy で呼ばれる。
     */
    public function insertShimeTimeCopy()
    {
        $this->logger->operation('締時間更新処理');
        $this->logger->debug('Tmfb71Controller->insertShimeTimeCopy：締時間更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tmfb71Dao($this);
        $resultMessage = "";

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->insertShimeTimeRecordCopy($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfb71Controller->insertShimeTimeCopy：締時間複写登録処理成功');
            $resultCode = CODE_INSERT_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            if ($resultCode === CODE_INSERT_FAILED) {
                $this->logger->error('Tmfb71Controller->insertShimeTimeCopy：締時間複写登録処理チェックエラー', $e);
            } else {
                $this->logger->error('Tmfb71Controller->insertShimeTimeCopy：締時間複写登録処理エラー', $e);
                $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            }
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
