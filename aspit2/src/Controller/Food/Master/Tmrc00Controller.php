<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmrc00Dao;
use App\Controller\Food\Master\Item\Tmrc00Define;


/**
 * 「配送確認カレンダ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmrc00/ と対応。
 *
 * @category Controller
 * @version  Rev 20.5.27  No.134 配送確認カレンダー画面のタブレット対応（s-1057） 新規作成 by 吉村
 */
class Tmrc00Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '20.5.27';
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
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmrc00/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmrc00Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13006, 0);

            //・変数初期化処理
            $dao = new Tmrc00Dao($this);
            $today = date_create_immutable('today');
            $searchFormData = [
                'minYear'    => $today->format('Y'),
                'maxYear'    => $today->format('Y') + 1,
                'targetDate' => $today->format(DateTimeUtility::DATE),
            ];
            if ($this->isAspit()) {
                //管理者は3年前までの日付も指定可能
                $searchFormData['minYear'] -= 3;
            }

            $aspitSession = $this->getAspitSession();
            $workUserType = $aspitSession->workUserType();
            switch ($workUserType) {
                case UserType::SHIIRE:
                case UserType::HONBU:
                case UserType::TENPO:
                case UserType::SVR:
                    break;
                default:
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_UNEXPECTED_ERROR));
                    return;
            }

            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'     => $this->getFCMode(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate(),
                'kigyoTenpo' => $this->getKigyoTenpo(),
            ];
            if ($workUserType === UserType::SHIIRE || $this->getFCMode() === FcMode::FC_SEE || $this->getFCMode() === FcMode::FC_SER) {
                //-->企業リストの存在チェック
                if (!$dao->selectExistKigyoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                    return;
                }
            }
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }
            if ($workUserType !== UserType::SHIIRE) {
                //-->仕入先リストの存在チェック
                if (!$dao->selectExistShiiresakiList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmrc00', 'loadMeisai');
            $this->addJsUrlParameter('URL_KICK_EXE_CREATE_WORK', 'tmrc00', 'kickExeCreateWork');
            $this->addJsUrlParameter('URL_WAIT_CREATE_WORK', 'tmrc00', 'waitCreateWork');
            $this->addJsUrlParameter('URL_KICK_EXE_PREVIEW', 'tmrc00', 'kickExePreview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tmrc00', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tmrc00', 'loadHistoryLayer');
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'workUserType'));
        } catch (AspitException $e) {
            $this->logger->error('Tmrc00Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmrc00/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmrc00Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'pattern'        => Tmrc00Define::PATTERN_HAISOU_SHIME,
            'targetDate'     => '',
            'kigyo'          => '',
            'kigyoName'      => '',
            'tenpo'          => '',
            'tenpoName'      => '',
            'shiiresaki'     => '',
            'shiiresakiName' => '',
            'pageUnit'       => '',
            'fcmode'         => FcMode::NORMAL,
            'createDateTime' => '',
            'pageCode'       => '',
        ];
//        $dao = new Tmrc00Dao($this);
        $aspitSession = $this->getAspitSession();
        $workUserType = $aspitSession->workUserType();
        $fcmode = $requestData['fcmode'];
        $isTenpo = $this->isTenpo();
        $pageList = [];
        $pageCode = '';
        $rowList = [];
        $colList = [];
        $detailList = [];
//        try {
//            if ($createDateTime === '') {
//                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
//                $requestData['createDateTime'] = $createDateTime;
//
//                //・ワークデータを登録
//                $this->logger->debug('Tmrc00Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
//                $dao->insertWorkTable($createDateTime, $requestData);
//
//                //・初回は１ページ目を表示
//                $pagingData->limit = (int)$requestData['pageLimit'];
//                $pagingData->page = 1;
//            } else {
//                //・ワークデータ更新
//                $this->logger->debug('Tmrc00Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
//                $dao->updateWorkByRequestData($createDateTime, $requestData);
//
//                //・指定ページへのページネーション
//                $pagingData->limit = (int)$requestData['limit'];
//                $pagingData->page = (int)$requestData['page'];
//            }
//
//            //・ワークデータのレコードを取得
//            $this->logger->debug('Tmrc00Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
//            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
//            if ($pagingData->total === 0) {
//                $resultCode = CODE_NO_RECORD;
//            } else {
//                $resultCode = CODE_SUCCESSFUL;
//            }
//        } catch (AspitDatabaseException $e) {
//            $this->logger->error('Tmrc00Controller->loadMeisai：ワーク操作処理エラー', $e);
//            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
//        }
        if (1 > 0) {
            //TODO: 現時点ではダミー値
            $pageList = [
                '446000000001' => 'yosi_k0_本_文字数限界まで長く!',
                '446000002222' => '弐弐弐弐弐弐弐弐弐弐弐弐弐弐弐',
                '446000002224' => 'yosi_k0_店4',
                '446000002225' => 'yosi_k0_店5',
            ];
            if ($requestData['pageCode']) {
                $pageCode = $requestData['pageCode'];
            } else {
                $pageCode = array_keys($pageList)[0];
            }
            $rowList[] = [
                'level_1' => ['code' => '44606666', 'name' => '試行仕入先_yosi_s6'],
                'level_2' => [['code' => '0', 'name' => '基本配送']],
            ];
            $rowList[] = [
                'level_1' => ['code' => '44607777', 'name' => '試行仕入先_yosi_s7'],
                'level_2' => [['code' => '0', 'name' => '基本配送']],
            ];
            $rowList[] = [
                'level_1' => ['code' => '2235', 'name' => '(配送)yosi_k0_配送15'],
                'level_2' => [['code' => '0', 'name' => '基本配送'], ['code' => '1', 'name' => '配送パターン1']],
            ];
            $date = date_create_immutable($requestData['targetDate']);
            for ($diff = 0; $diff < 31; $diff++) {
                $colList[] = $date->modify("+{$diff} day");
            }
        }

        $resultCode = CODE_SUCCESSFUL;

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'workUserType', 'fcmode', 'isTenpo'
            , 'pageList'
            , 'pageCode'
            , 'rowList'
            , 'colList'
            , 'detailList'
        ));
    }

    /**
     * ワーク生成処理。
     *
     * URL:/ASPIT_BASE/food/master/tmrc00/as_kickExeCreateWork で呼ばれる。
     */
    public function kickExeCreateWork()
    {
        $this->logger->operation('ワーク生成処理');
        $this->logger->debug('Tmrc00Controller->as_kickExeCreateWork' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'pattern'        => Tmrc00Define::PATTERN_HAISOU_SHIME,
            'targetDate'     => '',
            'kigyo'          => '',
            'tenpo'          => '',
            'shiiresaki'     => '',
            'pageUnit'       => '',
            'fcmode'         => $this->getFCMode(),
            'tenpoKubun'     => $this->getTenpoKubun(),
            'baseDate'       => $this->getBaseDate(),
            'kigyoTenpo'     => $this->getKigyoTenpo(),
            'createDateTime' => '',
            'pageCode'       => '0',
        ];
        $dao = new Tmrc00Dao($this);
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
        $aspitId = $this->getAspitSession()->aspitId();
        $batchId = '';

        try {
            //・トランザクション処理
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・抽出条件を登録（[W_バッチ連携抽出条件]、[W_バッチ連携抽出条件_選択店舗]）
                $dao->insertWBatchCriteria($createDateTime, $requestData);
            }, $dao->getConnectionNo());

            //・配送確認カレンダバッチを起動： TMPC00/TMPC00.exe 実行区分 バッチ処理ID 0 "抽出条件ワーク作成日時" "AspitId"
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMPC00' . DS . 'TMPC00.exe ' . Tmrc00Define::CREATE_WORK . ' {batchId} 0 "' . $createDateTime . '" "' . $aspitId . '"';
            $this->logger->debug('Tmrc00Controller->as_kickExeCreateWork：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmrc00Controller->as_kickExeCreateWork：帳票生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'createDateTime'));
    }

    /**
     * ワーク生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmrc00/as_waitCreateWork で呼ばれる。
     */
    public function waitCreateWork()
    {
        $this->logger->operation('ワーク生成待ち合わせ処理');
        $this->logger->debug('Tmrc00Controller->as_waitCreateWork：ワーク生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $batchId = $this->request->getData('batchId', '');
        $createDateTime = $this->request->getData('createDateTime', '');

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];
        if ($resultCode === CODE_COMMAND_ERROR) {
            $status = (int) LStatusCode::NG;
        } else {
            $status = (int) $batchStatus['processingRate'];
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'createDateTime', 'status'));
    }

    /**
     * 帳票生成処理。
     *
     * URL:/ASPIT_BASE/food/master/tmrc00/kickExePreview で呼ばれる。
     */
    public function kickExePreview()
    {
        $this->logger->operation('帳票生成処理');
        $this->logger->debug('Tmrc00Controller->kickExePreview：帳票生成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'pattern'        => Tmrc00Define::PATTERN_HAISOU_SHIME,
            'targetDate'     => '',
            'kigyo'          => '',
            'kigyoName'      => '',
            'tenpo'          => '',
            'tenpoName'      => '',
            'shiiresaki'     => '',
            'shiiresakiName' => '',
            'pageUnit'       => '',
            'fcmode'         => $this->getFCMode(),
            'tenpoKubun'     => $this->getTenpoKubun(),
            'baseDate'       => $this->getBaseDate(),
            'kigyoTenpo'     => $this->getKigyoTenpo(),
            'createDateTime' => '',
            'pageCode'       => '0',
            'pageName'       => '',
        ];
        $dao = new Tmrc00Dao($this);
        $execKubun = $requestData['createDateTime'] ? Tmrc00Define::CREATE_PDF : Tmrc00Define::CREATE_WORK_AND_PDF;
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
        $aspitId = $this->getAspitSession()->aspitId();
        $shoriId = '';
        $batchId = '';

        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・帳票出力形式の設定値取得
                $configurePdfData = $dao->selectConfigurePdfData();
                //・抽出条件を登録（[W_バッチ連携抽出条件]、[W_バッチ連携抽出条件_選択店舗]）
                $dao->insertWBatchCriteria($createDateTime, $requestData, $configurePdfData);
                //・プレビューログテーブルに保存
                return $dao->insertPreviewLogTables($createDateTime, $requestData, $this->getProgramId());
            }, $dao->getConnectionNo());

            //・配送確認カレンダバッチを起動： TMPC00/TMPC00.exe 実行区分 バッチ処理ID ログ処理ID "抽出条件ワーク作成日時" "AspitId"
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMPC00' . DS . 'TMPC00.exe ' . $execKubun . ' {batchId} ' . $shoriId. ' "' . $createDateTime . '" "' . $aspitId . '"';
            $this->logger->debug('Tmrc00Controller->kickExePreview：バッチ起動：' . $command);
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
            $this->logger->error('Tmrc00Controller->kickExePreview：帳票生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 帳票生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmrc00/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        $this->logger->operation('帳票生成待ち合わせ処理');
        $this->logger->debug('Tmrc00Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tmrc00Dao($this);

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
            $this->logger->error('Tmrc00Controller->waitPreview：帳票生成待ち合わせ処理エラー', $e);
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
     * URL:/ASPIT_BASE/food/master/tmrc00/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tmrc00Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmrc00Dao($this);
        $previewKeepDays = Tmrc00Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Tmrc00Controller->loadHistoryLayer：プレビューログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $previewKeepDays);
            if ($previewLogList) {
                $this->logger->debug('Tmrc00Controller->loadHistoryLayer：プレビュー検索条件テーブルのレコード取得');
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
            $this->logger->error('Tmrc00Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'previewKeepDays'));
    }


    //region 画面の仕様に合わせて実装が必要な４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION;
    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                $this->fcMode = FcMode::NORMAL;
            } else {
                $this->fcMode = $this->getFCModeByRequest();
            }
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
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            } else {
                $dao = new MKigyoDao($this);
                try {
                    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
                } catch (AspitException $e) {
                    $this->baseDate = '';
                }
            }
        }
        return $this->baseDate;
    }

    //endregion
}
