<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfb70Dao;
use App\Controller\Food\Master\Item\Tmfb70Define;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「配送部門用配送・締時間設定(基本)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfb70/ と対応。
 *
 * @category Controller
 * @version  Rev 24.8.21  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
class Tmfb70Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.8.21';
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
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmfb70Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13086, 0);

            //・変数初期化処理
            $requestData = $this->request->getData();
            $requestData += [
                'isCopied' => 0,
            ];
            $dao = new Tmfb70Dao($this);
            $daoKigyo = new MKigyoDao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            //・企業マスタ存在チェック
            if (!$daoKigyo->selectExistData($this->getWorkComCode())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }

            //本部または配送センターかのチェック
            $isLogonHaisou = $dao->selectExistKigyoHaisouList();

            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'     => $this->getFCMode(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate()
            ];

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

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfb70', 'loadMeisai');
            $this->addJsUrlParameter('URL_GET_VALIDATION_UPDATE_HAISOU', 'tmfb70', 'getValidationUpdateHaisou');
            $this->addJsUrlParameter('URL_GET_VALIDATION_UPDATE_SHIME_TIME', 'tmfb70', 'getValidationUpdateShimeTime');
            $this->addJsUrlParameter('URL_GET_VALIDATION_DELETE_HAISOU', 'tmfb70', 'getValidationDeleteHaisou');
            $this->addJsUrlParameter('URL_GET_VALIDATION_DELETE_SHIME_TIME', 'Tmfb70', 'getValidationDeleteShimeTime');
            $this->addJsUrlParameter('URL_UPDATE_HAISOU', 'tmfb70', 'updateHaisou');
            $this->addJsUrlParameter('URL_UPDATE_SHIME_TIME', 'tmfb70', 'updateShimeTime');
            $this->addJsUrlParameter('URL_DELETE_HAISOU', 'tmfb70', 'deleteHaisou');
            $this->addJsUrlParameter('URL_DELETE_SHIME_TIME', 'tmfb70', 'deleteShimeTime');
            $this->addJsUrlParameter('URL_LOAD_LAYER_HAISOU', 'tmfb70', 'loadLayerHaisou');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHIME_TIME', 'tmfb70', 'loadLayerShimeTime');
            $this->addJsBoolParameter('isLogonHaisou', $isLogonHaisou);
            $this->addJsBoolParameter('isCopied', (bool)$requestData['isCopied']);
            $this->addJsNumberParameter('logonTenpoCode', $this->getWorkBrcCode());

            //・画面固有View変数の初期化
            $this->set(compact('isLogonHaisou', 'pageLimit', 'haisouPatternList'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfb70Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmfb70Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'      => '',
            'page'                => 1,
            'customOnly'          => ExistsFilter::ALL,
            'overwriteWithParent' => EnableFilter::DISABLE,
            'activeTenpoOnly'     => ExistsFilter::ALL,
            'searchType'          => Tmfb70Define::SEARCH_TYPE_HAISOU,
            'hacchuType'          => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb70Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $leadTimeList = [];
        $pickingList = [];
        $shimeTimeList = [];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;
                if ($this->isTenpo()) {
                    //配送部門ログオン時
                    $haisouBumonCode = $this->getWorkBrcCode();
                } else {
                    //選択した配送部門CDを取得
                    $haisouBumonCode = substr($requestData['haisouBumon'], 8);
                }

                //・ワークデータを登録
                $this->logger->debug('Tmfb70Controller->loadMeisai：[WM_配送部門用配送締時間基本設定]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData + [
                        'fcmode'          => $this->getFCMode(),
                        'tenpoKubun'      => $this->getTenpoKubun(),
                        'baseDate'        => $this->getBaseDate(),
                        'haisouBumonCode' => $haisouBumonCode
                    ]);

                //・初回は検索時の表示件数
                $pagingData->limit = (int)$requestData['pageLimit'];
            } else {
                //・ワークデータ更新なし
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
            }
            //・更新後の明細再表示にページを維持する／指定ページへのページネーション
            $pagingData->page = (int)$requestData['page'];

            //リードタイムリスト（曜日ごと）
            for ($i = 1; $i <= 7; $i++) {
                $leadTimeList[$i] = $dao->selectPreviousDaysList(14, $i);
            }
            //ピッキングリスト
            $pickingList = $dao->selectPreviousDaysList(7);
            //締時間リスト
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfb70Controller->loadMeisai：[WM_配送部門用配送締時間基本設定]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfb70Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'leadTimeList', 'pickingList', 'shimeTimeList'));
    }

    /**
     * 配送更新前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/getValidationUpdateHaisou で呼ばれる。
     * updateHaisou()を呼び出す前に呼び出されて、resultTypeとして処理続行/確認/エラーの結果情報をレスポンスで返す。
     */
    public function getValidationUpdateHaisou()
    {
        $this->logger->operation('配送更新前チェック結果取得');
        $this->logger->debug('Tmfb70Controller->getValidationUpdateHaisou：配送更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
            'hacchuType'     => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb70Dao($this);

        try {
            //・明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //・チェック結果の取得
            if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL) {
                //通常発注用のチェック処理
                $resultData = $dao->selectValidationUpdateHaisou_normal($requestData, $workData);
            } else {
                //追加発注用のチェック処理
                $resultData = $dao->selectValidationUpdateHaisou_additional($requestData, $workData);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfb70Controller->getValidationUpdateHaisou：配送更新前チェック結果取得エラー', $e);
            $resultData = ['resultMessage' => $this->getMessage($e->getCode())];
        }

        //・JSON形式で結果返却
        $this->set(compact('resultData'));
    }

    /**
     * 締時間更新前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/getValidationUpdateShimeTime で呼ばれる。
     * updateShimeTime()を呼び出す前に呼び出されて、resultTypeとして処理続行/確認/エラーの結果情報をレスポンスで返す。
     */
    public function getValidationUpdateShimeTime()
    {
        $this->logger->operation('締時間更新前チェック結果取得');
        $this->logger->debug('Tmfb70Controller->getValidationUpdateShimeTime：締時間更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
            'hacchuType'     => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb70Dao($this);

        try {
            //・明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //・チェック結果の取得
            if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL) {
                //通常発注用のチェック処理
                $resultData = $dao->selectValidationUpdateShimeTime_normal($requestData, $workData);
            } else {
                //追加発注用のチェック処理
                $resultData = $dao->selectValidationUpdateShimeTime_additional($requestData, $workData);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfb70Controller->getValidationUpdateShimeTime：締時間更新前チェック結果取得エラー', $e);
            $resultData = ['resultMessage' => $this->getMessage($e->getCode())];
        }

        //・JSON形式で結果返却
        $this->set(compact('resultData'));
    }

    /**
     * 配送削除前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/Tmfb70/getValidationDeleteHaisou で呼ばれる。
     * deleteHaisou()を呼び出す前に呼び出されて、resultTypeとして処理続行/確認/エラーの結果情報をレスポンスで返す。
     */
    public function getValidationDeleteHaisou()
    {
        $this->logger->operation('配送削除前チェック結果取得');
        $this->logger->debug('Tmfb70Controller->getValidationDeleteHaisou：配送削除前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
            'hacchuType'     => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb70Dao($this);

        try {
            //・明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //・チェック結果の取得
            if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL) {
                //通常発注用のチェック処理
                $resultData = $dao->selectValidationDeleteHaisou_normal($workData);
            } else {
                //追加発注用のチェック処理
                $resultData = $dao->selectValidationDeleteHaisou_additional($workData);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfb70Controller->getValidationDeleteHaisou：配送削除前チェック結果取得エラー', $e);
            $resultData = ['resultMessage' => $this->getMessage($e->getCode())];
        }

        //・JSON形式で結果返却
        $this->set(compact('resultData'));
    }

    /**
     * 締時間削除前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/Tmfb70/getValidationDeleteShimeTime で呼ばれる。
     * deleteShimeTime()を呼び出す前に呼び出されて、resultTypeとして処理続行/確認/エラーの結果情報をレスポンスで返す。
     */
    public function getValidationDeleteShimeTime()
    {
        $this->logger->operation('締時間削除前チェック結果取得');
        $this->logger->debug('Tmfb70Controller->getValidationDeleteShimeTime：締時間削除前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
            'hacchuType'     => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb70Dao($this);

        try {
            //・明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //・チェック結果の取得
            if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL) {
                //通常発注用のチェック処理
                $resultData = $dao->selectValidationDeleteShimeTime_normal($workData);
            } else {
                //追加発注用のチェック処理
                $resultData = $dao->selectValidationDeleteShimeTime_additional($workData);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfb70Controller->getValidationDeleteShimeTime：締時間削除前チェック結果取得エラー', $e);
            $resultData = ['resultMessage' => $this->getMessage($e->getCode())];
        }

        //・JSON形式で結果返却
        $this->set(compact('resultData'));
    }

    /**
     * 配送更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/updateHaisou で呼ばれる。
     */
    public function updateHaisou()
    {
        $this->logger->operation('配送更新処理');
        $this->logger->debug('Tmfb70Controller->updateHaisou：配送更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmfb70Dao($this);

        //・更新処理
        try {
            //・明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData, $workData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //更新処理を実行
                return $dao->updateHaisou($requestData, $workData, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                //更新成功
                $this->logger->debug('Tmfb70Controller->updateHaisou：配送更新処理成功');
                $resultCode = CODE_UPDATE_SUCCESSFUL;
                $resultMessage = $this->getMessage($resultCode);
                $resultMessage .= "\n\n登録内容を確認するには\n上の「配送確認カレンダ」を押してください。";
            } else {
                $this->logger->debug('Tmfb70Controller->updateHaisou：配送更新処理失敗');
                $resultCode = CODE_UPDATE_FAILED;
                $resultMessage = $this->getMessage($resultCode);
            }

            $resultData = ['resultCode' => $resultCode, 'resultMessage' => $resultMessage];
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            if ($resultCode === CODE_UPDATE_FAILED) {
                $this->logger->error('Tmfb70Controller->updateHaisou：配送更新処理チェックエラー', $e);
                //"メッセージ,エラー種別,曜日"で結果メッセージを受け取る
                $result = explode(',', $e->getMessage());
                $resultData = ['resultCode' => $resultCode, 'resultMessage' => $result[0], 'errorType' => $result[1], 'errorWeekday' => $result[2]];
            } else {
                $this->logger->error('Tmfb70Controller->updateHaisou：配送更新処理エラー', $e);
                $resultData = ['resultCode' => $resultCode, 'resultMessage' => $e->getMessage()];
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultData'));
    }

    /**
     * 締時間更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/updateShimeTime で呼ばれる。
     */
    public function updateShimeTime()
    {
        $this->logger->operation('締時間更新処理');
        $this->logger->debug('Tmfb70Controller->updateShimeTime：締時間更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmfb70Dao($this);

        //・更新処理
        try {
            //・明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData, $workData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //更新処理を実行
                return $dao->updateShimeTime($requestData, $workData, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                //更新成功
                $this->logger->debug('Tmfb70Controller->updateShimeTime：締時間更新処理成功');
                $resultCode = CODE_UPDATE_SUCCESSFUL;
                $resultMessage = $this->getMessage($resultCode);
                $resultMessage .= "\n\n登録内容を確認するには\n上の「配送確認カレンダ」を押してください。";
            } else {
                $this->logger->debug('Tmfb70Controller->updateShimeTime：締時間更新処理失敗');
                $resultCode = CODE_UPDATE_FAILED;
                $resultMessage = $this->getMessage($resultCode);
            }

            $resultData = ['resultCode' => $resultCode, 'resultMessage' => $resultMessage];
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            if ($resultCode === CODE_UPDATE_FAILED) {
                $this->logger->error('Tmfb70Controller->updateShimeTime：締時間更新処理チェックエラー', $e);
                //"メッセージ,エラー種別,曜日"で結果メッセージを受け取る
                $result = explode(',', $e->getMessage());
                $resultData = ['resultCode' => $resultCode, 'resultMessage' => $result[0], 'errorType' => $result[1], 'errorWeekday' => $result[2]];
            } else {
                $this->logger->error('Tmfb70Controller->updateShimeTime：締時間更新処理エラー', $e);
                $resultData = ['resultCode' => $resultCode, 'resultMessage' => $e->getMessage()];
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultData'));
    }

    /**
     * 配送削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/deleteHaisou で呼ばれる。
     */
    public function deleteHaisou()
    {
        $this->logger->operation('配送削除処理');
        $this->logger->debug('Tmfb70Controller->deleteHaisou：配送削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmfb70Dao($this);

        //・削除処理
        try {
            //・明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData, $workData) {
                //削除処理を実行
                return $dao->deleteHaisou($requestData, $workData);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                //削除成功
                $this->logger->debug('Tmfb70Controller->deleteHaisou：配送削除処理成功');
                $resultCode = CODE_DELETE_SUCCESSFUL;
            } else {
                $this->logger->debug('Tmfb70Controller->deleteHaisou：配送削除処理失敗');
                $resultCode = CODE_DELETE_FAILED;
            }

            $resultData = ['resultCode' => $resultCode, 'resultMessage' => $this->getMessage($resultCode)];
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            if ($resultCode === CODE_DELETE_FAILED) {
                $this->logger->error('Tmfb70Controller->deleteHaisou：配送削除処理チェックエラー', $e);
                //"メッセージ,エラー種別,曜日"で結果メッセージを受け取る
                $result = explode(',', $e->getMessage());
                $resultData = ['resultCode' => $resultCode, 'resultMessage' => $result[0], 'errorType' => $result[1], 'errorWeekday' => $result[2]];
            } else {
                $this->logger->error('Tmfb70Controller->deleteHaisou：配送削除処理エラー', $e);
                $resultData = ['resultCode' => $resultCode, 'resultMessage' => $e->getMessage()];
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultData'));
    }

    /**
     * 締時間削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/deleteShimeTime で呼ばれる。
     */
    public function deleteShimeTime()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfb70Controller->deleteShimeTime：締時間削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmfb70Dao($this);

        //・削除処理
        try {
            //・明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData, $workData) {
                //削除処理を実行
                return $dao->deleteShimeTime($requestData, $workData);
            }, $dao->getConnectionNo());
            if ($rowCount > 0) {
                //削除成功
                $this->logger->debug('Tmfb70Controller->deleteShimeTime：締時間削除処理成功');
                $resultCode = CODE_DELETE_SUCCESSFUL;
            } else {
                $this->logger->debug('Tmfb70Controller->deleteShimeTime：締時間削除処理失敗');
                $resultCode = CODE_DELETE_FAILED;
            }

            $resultData = ['resultCode' => $resultCode, 'resultMessage' => $this->getMessage($resultCode)];
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            if ($resultCode === CODE_DELETE_FAILED) {
                $this->logger->error('Tmfb70Controller->deleteShimeTime：締時間削除処理チェックエラー', $e);
                //"メッセージ,エラー種別,曜日"で結果メッセージを受け取る
                $result = explode(',', $e->getMessage());
                $resultData = ['resultCode' => $resultCode, 'resultMessage' => $result[0], 'errorType' => $result[1], 'errorWeekday' => $result[2]];
            } else {
                $this->logger->error('Tmfb70Controller->deleteShimeTime：締時間削除処理エラー', $e);
                $resultData = ['resultCode' => $resultCode, 'resultMessage' => $e->getMessage()];
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultData'));
    }

    /**
     * 配送設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/loadLayerHaisou で呼ばれる。
     */
    public function loadLayerHaisou()
    {
        $this->logger->operation('配送設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmfb70Controller->loadLayerHaisou：配送設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
            'isModifyButton' => 0,
            'hacchuType'     => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb70Dao($this);
        $targetInfo = [];
        $parentData = [];
        $singleData = [];
        $leadTimeList = [];
        $pickingList = [];
        $shimeTimeList = [];

        try {
            //明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);
            if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL && !$dao->selectExistNormalHaisou($workData)) {
                //表示情報：即受け追加発注かつ通常発注配送が存在しない場合
                //・レイヤは表示しない
                //・アラート表示「基本配送が設定されていないため、即受け追加発注の登録更新処理はできません。」
                $resultCode = CODE_INSERT_NO_RECORD;
            } else {
                //リードタイムリスト（曜日ごと）
                for ($i = 0; $i <= 7; $i++) {
                    //$i=0は、一括反映用
                    $leadTimeList[$i] = $dao->selectPreviousDaysList(14, $i);
                }
                //ピッキング日リスト
                $pickingList = $dao->selectPreviousDaysList(7);
                //締時間リスト
                $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

                //レイヤ表示用のデータ群を取得する
                //・名称取得
                $targetInfo = $dao->selectTargetInfo($workData);
                //・上位設定取得
                $parentData = $dao->selectParentDataHaisou($requestData, $workData, $leadTimeList, $pickingList, $shimeTimeList);
                //・個別設定取得
                $singleData = $dao->selectSingleDataHaisou($requestData, $workData);

                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfb70Controller->loadLayerHaisou：配送設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'targetInfo', 'parentData', 'singleData', 'leadTimeList', 'pickingList', 'shimeTimeList'));
    }

    /**
     * 締時間設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfb70/loadLayerShimeTime で呼ばれる。
     */
    public function loadLayerShimeTime()
    {
        $this->logger->operation('締時間設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmfb70Controller->loadLayerShimeTime：締時間設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
            'isModifyButton' => 0,
            'hacchuType'     => Tmfb70Define::HACCHU_TYPE_NORMAL,
        ];
        $dao = new Tmfb70Dao($this);
        $targetInfo = [];
        $parentData = [];
        $singleData = [];
        $shimeTimeList = [];

        try {
            //明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);
            //表示情報：即受け追加発注の場合に通常発注締時間の存在チェック
            if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL && !$dao->selectExistNormalShimeTime($workData)) {
                //表示情報：即受け追加発注かつ通常発注配送が存在しない場合
                //・レイヤは表示しない
                //・アラート表示「基本配送が設定されていないため、即受け追加発注の登録更新処理はできません。」
                $resultCode = CODE_INSERT_NO_RECORD;
            } else {
                //締時間リスト
                $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

                //レイヤ表示用のデータ群を取得する
                //・名称取得
                $targetInfo = $dao->selectTargetInfo($workData);
                //・上位設定取得
                $parentData = $dao->selectParentDataShimeTime($requestData, $workData, $shimeTimeList);
                //・個別設定取得
                $singleData = $dao->selectSingleDataShimeTime($requestData, $workData);

                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfb70Controller->loadLayerShimeTime：締時間設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'targetInfo', 'parentData', 'singleData', 'shimeTimeList'));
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
            $dao = new MKigyoDao($this);
            try {
                $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            } catch (AspitException $e) {
                $this->baseDate = '';
            }
        }
        return $this->baseDate;
    }

    //endregion
}
