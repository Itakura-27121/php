<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf050Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「商品データ照会」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf050/ と対応。
 *
 * @category Controller
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.3.14  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 鈴木隆士
 * @version  Rev 25.6.13  V2A9-1090 食の安心情報サービス通知機能追加（s-1329） by 伊藤
 */
class Fmf050Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.6.13';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    /** アップロード履歴表示件数　直近100件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 100;
    /** 手動ダウンロード */
    const DOWNLOAD_MANUAL = '0';
    /** 自動ダウンロード */
    const DOWNLOAD_AUTO = '1';
    /** 定期ダウンロード */
    const DOWNLOAD_REGULAR = '2';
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
     * URL:/ASPIT_BASE/food/safety/fmf050/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Fmf050Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22007, 0);

            //・変数初期化処理
            $dao = new Fmf050Dao($this);

            // 利用者区分を取得
            $workUserType = $this->getAspitSession()->workUserType();

            // 自動検索時に必要な変数の初期化
            $paramType = '0';
            $paramOwner = '0';
            $paramAutoSearch = false;
            $lastUpdateDateTo = '';
            $requiredItem = '0';

            // パラメータを取得
            // TODO:postかget未確定のため確定次第修正
            if ($this->request->is('get')) {
                $paramType = $this->request->getQuery('type') ? $this->request->getQuery('type') : '0';
                $paramOwner = $this->request->getQuery('owner') ? $this->request->getQuery('owner') : '0';
                $paramAutoSearch = (bool)filter_var($this->request->getQuery('auto_search'), FILTER_VALIDATE_BOOLEAN);
            }
            if ($this->request->is('post')) {
                $paramType = $this->request->getData('type');
                $paramOwner = $this->request->getData('owner');
                $paramAutoSearch = $this->request->getData('auto_search');
            }

            // ・自動検索時に必要な検索条件を設定
            // 商品関連有無 更新依頼または必須項目登録依頼の場合true
            $shohinConnection = $paramType === '1' || $paramType === '2';

            if ($paramType === '1' && ($paramOwner === UserType::HONBU || $paramOwner === UserType::SHIIRE || $paramOwner === UserType::MAKER)) {
                // 最終更新日付、最終確認日付Toにセットする日付を取得
                $lastUpdateDateTo = $dao->selectShohinInfoNotification($this->getSettingKubun($paramOwner));
            }
            if ($paramType === '2') {
                $lastUpdateDateTo = '';
                $requiredItem = '2';
            }

            // 食の安心機能の使用区分チェック
            if (!$dao->selectFDBKubun()) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
            }

            $currentYear = DateTimeUtility::MAX_YEAR;

            //・システム日時と最大年・最小年を取得
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            if ($this->isAspit()) {
                $shiireAchievementsMinYear = DateTimeUtility::MIN_YEAR;
                $shiireAchievementsMaxYear = DateTimeUtility::MAX_YEAR;
                $handlingDateMinYear = DateTimeUtility::MIN_YEAR;
                $handlingDateMaxYear = DateTimeUtility::MAX_YEAR;
            } else {
                $shiireAchievementsMinYear = date_create()->modify('-2 year')->format('Y');
                $shiireAchievementsMaxYear = date_create()->format('Y');
                // 最終更新日付・最終確認日付用の最大年取得
                $currentYear = date_create()->format('Y');

                $handlingDateMinYear = date_create()->modify('-2 year')->format('Y');
                $handlingDateMaxYear = date_create()->modify('+2 year')->format('Y');
            }

            if ($workUserType !== UserType::MAKER && !$this->isTenpo()) {
                //・必須マスタ存在チェック
                $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・設定リストの取得

            // 仕入先自社管理食材の存在ﾌﾗｸﾞ
            $isExistShiireJishaShokuzai = false;
            if ($workUserType === UserType::SHIIRE) {
                // ログオン仕入先の仕入先自社管理食材の有無を確認
                $isExistShiireJishaShokuzai = $dao->selectExistJishaShokuzai();
            }
            // 原産国コードリストの取得
            $countryList = $dao->selectCountryList();
            // 主原料の遺伝子組換区分の取得
            $geneticRecombinationList = $dao->selectGeneticRecombinationList();
            // アレルギー物質区分の取得
            $allergenKubunList = $dao->selectAllergenKubunList();
            // アレルギー物質一覧の取得
            $allergenList = $dao->selectAllergenList();
            // 栄養成分一覧の取得
            $nutritionList = $dao->selectNutritionList();
            // ﾒｰｶｰ仕入先の取得(メーカーログオン時のみ使用)
            $makerShiiresakiList = ['*' => '自社', 0 => '全ての仕入先'];
            $makerShiiresakiList += $dao->selectMakerShiiresakiList();
            // 必須項目絞込の選択肢
            $requiredItemConditionList = [0 => '指定無し',
                                          1 => '全て入力済み',
                                          2 => '一部未入力'];
            // 企業仕入先公開状態の選択肢
            $publicationStatusConditionList = [
                0 => '全て',
                1 => '公開中のみ',
                2 => '非公開のみ',
            ];
            // 検索項目の選択肢
            $settingList = [
                'referenceTargetList'            => self::referenceTargetList($workUserType, $isExistShiireJishaShokuzai),
                'isExistShiireJishaShokuzai'     => $isExistShiireJishaShokuzai,
                'countryList'                    => $countryList,
                'geneticRecombinationList'       => $geneticRecombinationList,
                'allergenKubunList'              => $allergenKubunList,
                'allergenList'                   => $allergenList,
                'nutritionList'                  => $nutritionList,
                'makerShiiresakiList'            => $makerShiiresakiList,
                'requiredItemConditionList'      => $requiredItemConditionList,
                'publicationStatusConditionList' => $publicationStatusConditionList,
            ];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_KICK_EXE_LOAD_MEISAI', 'fmf050', 'kickExeLoadMeisai');
            $this->addJsUrlParameter('URL_LOAD_DOWNLOAD_LAYER', 'fmf050', 'loadDownloadLayer');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'fmf050', 'loadMeisai');
            $this->addJsUrlParameter('URL_WAIT_LOAD_MEISAI', 'fmf050', 'waitLoadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'fmf050', 'updateRecords');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'fmf050', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'fmf050', 'waitDownload');
            $this->addJsUrlParameter('URL_LOAD_UPLOAD_LAYER', 'fmf050', 'loadUploadLayer');
            $this->addJsUrlParameter('URL_UPLOAD_FORM', 'fmf050', 'uploadForm');
            $this->addJsUrlParameter('URL_WAIT_UPLOAD', 'fmf050', 'waitUpload');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'fmf050', 'loadHistoryLayer');
            $this->addJsUrlParameter('URL_DELETE_DOWNLOAD_HISTORY', 'fmf050', 'deleteDownloadHistory');

            $this->addJsNumberParameter('WORK_USER_TYPE', $this->getAspitSession()->workUserType());
            $this->addJsNumberParameter('WORK_KIGYO_CODE', $this->getAspitSession()->workComCode());
            $this->addJsNumberParameter('WORK_TENPO_CODE', $this->getAspitSession()->workBrcCode());
            $this->addJsNumberParameter('SHIIRE_MIN_YEAR', $shiireAchievementsMinYear);
            $this->addJsNumberParameter('SHIIRE_MAX_YEAR', $shiireAchievementsMaxYear);
            $this->addJsNumberParameter('MIN_YEAR_HANDLING_DATE', $handlingDateMinYear);
            $this->addJsNumberParameter('MAX_YEAR_HANDLING_DATE', $handlingDateMaxYear);
            // 最終更新日付と最終確認日付で使用
            $this->addJsNumberParameter('MIN_YEAR_LAST_UPDATE_DATE', DateTimeUtility::MIN_YEAR);
            $this->addJsNumberParameter('MAX_YEAR_LAST_UPDATE_DATE', $currentYear);
            // 自動検索時に使用
            $this->addJsStringParameter('LAST_UPDATE_DATE_TO', $lastUpdateDateTo);
            $this->addJsBoolParameter('SHOHIN_CONNECTION', $shohinConnection);
            $this->addJsNumberParameter('REQUIRED_ITEM', $requiredItem);
            $this->addJsNumberParameter('REGISTERED_BY', $paramOwner);
            $this->addJsBoolParameter('AUTO_SEARCH', $paramAutoSearch);

            //検索初期値
            $searchFormData = [
                'pageLimit'                   => self::PAGE_LIMIT_DEFAULT,
                'baseDate'                    => date_create_immutable('today')->format(DateTimeUtility::DATE),
                'shokuzaiCodeMethod'          => CodeMethod::VALUE,
                'shokuzaiNameCondition'       => 1,
                'referenceTarget'             => 0,
                'relationShohinKbn'           => 2,
                'shiireAchievementsKbn'       => 1,
                'makerPrivateCodeMethod'      => CodeMethod::VALUE,
                'commonShohinCodeMethod'      => CodeMethod::VALUE,
                'shohinNameCondition'         => 1,
                'kikakuCondition'             => 1,
                'genzairyoCondition'          => 1,
                'genzairyoGensanchiCondition' => 1,
                'shiireAchievementsMinYear'   => $shiireAchievementsMinYear,
                'shiireAchievementsMaxYear'   => $shiireAchievementsMaxYear,
                'handlingDateMinYear'         => $handlingDateMinYear,
                'handlingDateMaxYear'         => $handlingDateMaxYear,
                'lastUpdateDateMinYear'       => DateTimeUtility::MIN_YEAR,
                'lastUpdateDateMaxYear'       => $currentYear,
                'requiredItemCondition'       => 0,
                'publicationStatusCondition'  => 0,
            ];

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'searchFormData', 'workUserType'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Fmf050Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'  => '',
            'referenceTarget' => '0'
        ];
        $dao = new Fmf050Dao($this);
        $pagingData = new PagingItem();
        $checkedRecordFlg = false;
        $createDateTime = $requestData['createDateTime'];
        $isUseShonin = '0';

        try {
            if ($requestData['kensakuFlg'] === '0') {
                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
                //行番号の更新
                $dao->updateWorkRowNumber($createDateTime);
            } else {
                //・ワーク「最新確認日付更新フラグ」の更新
                $dao->updateWorkConfirmDate($createDateTime, $requestData);
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
                $checkedRecordFlg = $dao->selectExistCheckedRecord($createDateTime, $pagingData);
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf050Controller->loadMeisai：[WM_FDB商品情報]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);

            // 承認機能使用区分の取得
            $isUseShonin = $dao->selectIsUseShonin();

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf050Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        unset($requestData['page']);
        unset($requestData['limit']);
        unset($requestData['checkConfirm']);

        // チェックが入っている行があるかのフラグ
        $checkedRecordFlg = $checkedRecordFlg ? '1' : '0';

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'checkedRecordFlg', 'isUseShonin'));
    }

    /**
     * 検索実行開始処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/kickExeLoadMeisai で呼ばれる。
     */
    public function kickExeLoadMeisai()
    {
        $this->logger->operation('検索実行開始処理');
        $this->logger->debug('Fmf050Controller->kickExeLoadMeisai：商品情報抽出バッチ実行開始処理' . var_export($this->request->getData(), TRUE));

        $aspitSession = $this->getAspitSession();
        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'             => '',
            'kigyo'                      => '0',
            'shiiresaki'                 => '0',
            'daibunrui'                  => '0',
            'shokuzaiCodeFrom'           => '',
            'shokuzaiCodeTo'             => '',
            'shokuzaiCodeMethod'         => '0',
            'shokuzaiName'               => '',
            'shokuzaiNameCondition'      => '1',
            'referenceTarget'            => '0',
            'relationShohinKbn'          => $aspitSession->workUserType() === UserType::TENPO ? '0' : '2',
            'dateHandlingBaseDate'       => '',
            'dateShiireBaseDateFrom'     => '',
            'dateShiireBaseDateTo'       => '',
            'makerPrivateCodeMethod'     => '0',
            'commonShohinCodeMethod'     => '0',
            'gensankokuNotIncluded'      => '0',
            'registeredByKigyo'          => '0',
            'registeredByShiiresaki'     => '0',
            'registeredByMaker'          => $aspitSession->workUserType() === UserType::MAKER ? '1' : '0',
            'allergenIncluded'           => '0',
            'nutritionIncluded'          => '0',
            'requiredItemCondition'      => '0',
            'kigyo-requiredItem'         => '*',
            'publicationStatusCondition' => '0',
        ];
        $dao = new Fmf050Dao($this);
        $shoriId = '';
        $batchId = '';
        $createDateTime = '';
        $aspitId = $aspitSession->aspitId();
        $tableName = self::getTableList();

        try {
            //・トランザクション処理
            $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime, $tableName) {
                //・ワークデータを登録
                $this->logger->debug('Fmf050Controller->kickExeLoadMeisai：ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData, $tableName);
                //ログテーブルへ登録
                $dao->insertSearchLog($createDateTime);
            }, $dao->getConnectionNo());

            //・商品情報抽出用用バッチを起動： FMP080/FMP080.exe AspitID 作成日時
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP080' . DS . 'FMP080.exe ' . $aspitId . ' ' . '"' . $createDateTime . '"';
            $this->logger->debug('Fmf050Controller->kickExeLoadMeisai：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->kickExeLoadMeisai：検索実行開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'createDateTime'));
    }

    /**
     * 検索実行待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/waitLoadMeisai で呼ばれる。
     */
    public function waitLoadMeisai()
    {
        $this->logger->operation('検索実行待ち合わせ処理');
        $this->logger->debug('Fmf050Controller->waitLoadMeisai：検索実行待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        $requestData += [
            'createDateTime' => '',
        ];

        $createDateTime = $requestData['createDateTime'];
        $dao = new Fmf050Dao($this);

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectSearchStatus($createDateTime);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・検索実行ログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateSearchLogStatus_ProcessingToFailed($createDateTime);
                    break;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf050Controller->waitLoadMeisai：検索実行待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'createDateTime', 'status'));
    }
    //endregion

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf050Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf050Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Fmf050Controller->updateRecords：最新確認日付の更新');
            $dao->updateWorkConfirmDate($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                return $dao->updateLastUpdateDate($createDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf050Controller->updateRecords：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '商品情報の最新確認日付を更新しました。';
            } else {
                $this->logger->debug('Fmf050Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = "商品情報の確認に失敗しました。\n再度検索を行ったうえで対象を指定してください。";
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * ダウンロード開始処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Fmf050Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));

        $aspitSession = $this->getAspitSession();
        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'         => '',
            'kigyo'                  => '0',
            'shiiresaki'             => '0',
            'daibunrui'              => '0',
            'shokuzaiCodeFrom'       => '',
            'shokuzaiCodeTo'         => '',
            'shokuzaiCodeMethod'     => '0',
            'shokuzaiName'           => '',
            'shokuzaiNameCondition'  => '1',
            'referenceTarget'        => '0',
            'relationShohinKbn'      => $aspitSession->workUserType() === UserType::TENPO ? '0' : '2',
            'dateHandlingBaseDate'   => '',
            'dateShiireBaseDateFrom' => '',
            'dateShiireBaseDateTo'   => '',
            'makerPrivateCodeMethod' => '0',
            'commonShohinCodeMethod' => '0',
            'gensankokuNotIncluded'  => '0',
            'registeredByKigyo'      => '0',
            'registeredByShiiresaki' => '0',
            'registeredByMaker'      => $aspitSession->workUserType() === UserType::MAKER ? '1' : '0',
            'allergenIncluded'       => '0',
            'nutritionIncluded'      => '0',
            'requiredItemCondition'  => '0',
            'kigyo-requiredItem'     => '*',
        ];
        $dao = new Fmf050Dao($this);
        $shoriId = '';
        $batchId = '';
        $aspitId = $aspitSession->aspitId();
        $createDateTime = '';
        $outputKubun = self::DOWNLOAD_MANUAL;
        $outputDateTime = '';
        //・アップロードフォーマットを使用するかのフラグ
        $downLoadPatternFlg = $requestData['downloadPatternCondition'] === '4' ? '1' : '0';

        try {

            //・DLパターンの出力形式と出力時刻を取得する
            if (!$downLoadPatternFlg) {
                $patternData = $dao->selectOutputKubun($requestData['patternId']);
                $outputKubun = $patternData['出力形式'];
                $outputDateTime = $patternData['出力時刻'];
            }
            $requestData += [
                'outputKubun'    => $outputKubun,
                'outputDateTime' => $outputDateTime
            ];

            //・トランザクション処理
            $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・ワークデータを登録
                $this->logger->debug('Fmf050Controller->kickExeDownload：検索条件ワーク登録');
                $dao->insertWorkTable($createDateTime, $requestData, self::getTableList());
                $dao->insertShohinShori($createDateTime, $requestData);
                //・ダウンロードログテーブルに保存
                return $dao->insertDownloadLogTables($createDateTime, $requestData);
            }, $dao->getConnectionNo());

            if ($outputKubun === '0') {
                //・商品情報抽出バッチを起動： FMF080/FMF080.exe AspitID 作成日時 処理ID ｱｯﾌﾟﾛｰﾄﾞﾌｫｰﾏｯﾄを使用するかのﾌﾗｸﾞ
                $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP080' . DS . 'FMP080.exe ' . $aspitId . ' ' . '"' . $createDateTime . '" ' . $shoriId . ' ' . $downLoadPatternFlg;
                $this->logger->debug('Fmf050Controller->kickExeDownload：バッチ起動：' . $command);
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];
                if ($batchId === '') {
                    $resultCode = $result['resultCode'];
                } else {
                    $resultCode = CODE_SUCCESSFUL;
                }
                if ($resultCode !== CODE_SUCCESSFUL) {
                    //・バッチエラー時、ログから削除
                    $dao->deleteDownloadLogTables($shoriId);
                }
            } else {
                //自動DLの場合はバッチを起動しない
                $this->logger->debug('Fmf050Controller->kickExeDownload：自動DL実行予約完了');
                $resultCode = CODE_INSERT_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->kickExeDownload：ダウンロード開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData', 'createDateTime', 'outputKubun', 'outputDateTime'));
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Fmf050Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Fmf050Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectDownloadStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・ダウンロードログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf050Controller->waitDownload：ダウンロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * アップロードレイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/loadUploadLayer で呼ばれる。
     */
    public function loadUploadLayer()
    {
        $this->logger->operation('アップロードレイヤHTML読み込み処理');
    }

    /**
     * アップロードフォーム。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/uploadForm で呼ばれる。
     */
    public function uploadForm()
    {
        $this->logger->operation('アップロードフォーム');
        //・iFrame専用の共通初期化処理を実施
        $this->initializeForIFrame();

        $approvalRoute = ['' => '選択してください'];
        $dao = new Fmf050Dao($this);

        try {
            //モジュール判定
            $modulePattern = $dao->selectModule();
            switch ($modulePattern) {
                case '0': // 通常モジュール
                case '1': // NBモジュール
                    $approvalRoute += [0 => '承認機能を使用しない'];
                    break;
                case '2': // PBモジュール
                    // 「承認機能を使用しない」の追加無し
                    break;
            }
            $approvalRoute += $dao->selectApprovalPattern($modulePattern);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf050Controller->waitDownload：承認ルート取得処理エラー', $e);
        }
        //・JSON形式で結果返却
        $this->set(compact('approvalRoute'));
    }

    /**
     * ファイルアップロード処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/uploadFile で呼ばれる。
     */
    public function uploadFile()
    {
        $this->logger->operation('ファイルアップロード処理');
        $this->logger->debug('Fmf050Controller->uploadFile：ファイルアップロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf050Dao($this);
        $shoriId = '';
        $batchId = '';

        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                //・アップロードフォルダパスを準備
                $uploadFolder = self::getUploadFolderPath();
                if (!file_exists($uploadFolder)) {
                    mkdir($uploadFolder, 0777, TRUE);
                }
                $uploadFile = $requestData['uploadFile'];
                $fileName = $uploadFile['name'];
                if ($uploadFile['size'] === 0) {
                    throw new AspitUnexpectedException();
                }
                $uploadFilePath = $uploadFolder . basename($uploadFile['tmp_name']);

                //・一時ファイルをアップロードフォルダへ移動する
                move_uploaded_file($uploadFile['tmp_name'], $uploadFilePath);

                //・アップロードログテーブルに保存
                return $dao->insertUploadLog($fileName, $uploadFilePath);
            }, $dao->getConnectionNo());

            //・アップロードバッチを起動： FMP190/FMP190.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP190' . DS . 'FMP190.exe ' . $shoriId . ' ' . $requestData['approveRouteSelect'];
            $this->logger->debug('Fmf050Controller->uploadFile：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            if ($result['batchId'] === '') {
                $this->logger->debug('Fmf050Controller->uploadFile：バッチ起動エラー');
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $batchId = $result['batchId'];
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //・バッチ起動リクエストのエラー時、ステータスを異常終了に更新
                $dao->updateUploadLogStatusFailed($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->uploadFile：ファイルアップロード処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・iFrame専用の共通初期化処理を実施
        parent::initializeForIFrame();

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
    }

    /**
     * アップロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/waitUpload で呼ばれる。
     */
    public function waitUpload()
    {
        $this->logger->operation('アップロード待ち合わせ処理');
        $this->logger->debug('Fmf050Controller->waitUpload：アップロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $dao = new Fmf050Dao($this);
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectUploadLogStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・アップロードログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateUploadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf050Controller->waitUpload：アップロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * ダウンロードレイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/loadDownloadLayer で呼ばれる。
     */
    public function loadDownloadLayer()
    {
        $this->logger->operation('ダウンロードレイヤHTML読み込み処理');
        $this->logger->debug('Fmf050Controller->loadDownloadLayer：ダウンロードレイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf050Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'displayMassageFlg' => '0',
            'outputDateTime'    => ''
        ];

        $basicPattern = [];
        $jishaRegisteredPattern = [];
        $commonPattern = [];
        $uploadFormatPattern = [];
        $downloadFormatList = [];

        try {
            // ダウンロードパターンの取得
            $basicPattern = $dao->selectBasicDownloadPattern();
            $jishaRegisteredPattern = $dao->selectJishaDownloadPattern();
            $uploadFormatPattern = $dao->selectUploadFormatDownloadPattern();
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                $commonPattern = $dao->selectCommonDownloadPattern();
            }
            $downloadFormatList = [1 => '基本パターン'];
            if ($jishaRegisteredPattern) {
                $downloadFormatList += [2 => '自社登録パターン'];
            }
            if ($commonPattern) {
                $downloadFormatList += [3 => '共通パターン'];
            }
            if ($uploadFormatPattern) {
                $downloadFormatList += [4 => 'アップロードパターン'];
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf050Controller->loadDownloadLayer：ダウンロードレイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('basicPattern', 'jishaRegisteredPattern', 'commonPattern', 'uploadFormatPattern', 'downloadFormatList', 'requestData'));
    }

    /**
     * UL／DL履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('UL／DL履歴レイヤHTML読み込み処理');
        $this->logger->debug('Fmf050Controller->loadHistoryLayer：UL／DL履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf050Dao($this);
        $downloadLogList = [];
        $downloadCriteriaList = [];
        $uploadLogList = [];
        $downloadKeepDays = Fmf050Controller::DOWNLOAD_HISTORY_KEEP_DAYS;
        $limitCount = Fmf050Controller::UPLOAD_HISTORY_LIMIT_COUNT;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Fmf050Controller->loadHistoryLayer：ダウンロードログテーブルのレコード取得');
            $downloadLogList = $dao->selectDownloadLog($downloadKeepDays);
            if ($downloadLogList) {
                $this->logger->debug('Fmf050Controller->loadHistoryLayer：ダウンロード検索条件テーブルのレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($downloadKeepDays);
            }

            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Fmf050Controller->loadHistoryLayer：アップロードログテーブルのレコード取得');
            $uploadLogList = $dao->selectUploadHistory($limitCount);

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($downloadLogList as $downloadLog) {
                if ($downloadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($downloadLog['作成日時']) &&
                    $downloadLog['出力形式'] === self::DOWNLOAD_MANUAL) {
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

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf050Controller->loadHistoryLayer：UL／DL履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'uploadLogList', 'existsProcessing', 'openTimestamp', 'downloadKeepDays', 'limitCount'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile(): ?Response
    {
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Fmf050Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Fmf050Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            switch ($sourceType) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($shoriId);
                    break;
                case 'upload':
                    list($fileName, $filePath) = $dao->selectUploadFileInfo($shoriId);
                    break;
                case 'uploadError':
                    list($fileName, $filePath) = $dao->selectUploadErrorFileInfo($shoriId);
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Fmf050Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Fmf050Controller->downloadFile：ダウンロード失敗：' . $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 自動ダウンロードキャンセルボタン押下時のダウンロード履歴削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/deleteDownloadHistory で呼ばれる。
     */
    public function deleteDownloadHistory()
    {
        $this->logger->operation('自動ダウンロードキャンセル処理');
        $this->logger->debug('Fmf050Controller->deleteDownloadHistory：自動ダウンロードキャンセル処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf050Dao($this);
        $requestData = $this->request->getData();
        $requestData += ['shoriId' => '0'];
        $tableName = self::getTableList();
        $rowCount = 0;

        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData, $tableName) {
                return $dao->deleteDownloadLogRecord($requestData['shoriId'], $tableName);
            }, $dao->getConnectionNo());
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->deleteDownloadHistory：自動ダウンロードキャンセル処理', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('rowCount'));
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

    /**
     * 参照対象の列挙型。
     * @param string $workUserType
     * @param bool   $isExistShiireJishaShokuzai
     * @return array 参照対象の列挙配列。
     */
    private static function referenceTargetList(string $workUserType, bool $isExistShiireJishaShokuzai): array
    {
        $array = [
            0 => "全商品情報",
            1 => "企業食材マスタ登録分",
        ];

        if ($workUserType === UserType::SHIIRE && $isExistShiireJishaShokuzai) {
            $array += [
                2 => '自社登録食材マスタ登録分'
            ];
        }
        return $array;
    }

    /**
     * 出力形式を返却する。
     *
     * @param string $formatKubun 出力形式番号
     * @return string 出力形式。
     */
    public static function getDownloadFormat(string $formatKubun): string
    {
        $array = [
            self::DOWNLOAD_MANUAL  => "手動出力",
            self::DOWNLOAD_AUTO    => "自動出力",
            self::DOWNLOAD_REGULAR => "定期出力",
        ];
        return $array[$formatKubun];
    }

    /**
     * 承認ステータスを返却する。
     *
     * @param string $approvalStatus 承認ステータス区分値
     * @return string 出力形式。
     */
    public static function getApprovalStatus(string $approvalStatus): string
    {
        $array = [
            '0'  => '承認待ち',
            '1'  => '承認済',
            '9'  => '却下',
            '10' => ''
        ];
        return $array[$approvalStatus];
    }

    /**
     * 事前削除テーブル名。
     * @return array 事前削除テーブル名の列挙配列。
     */
    private static function getTableList(): array
    {
        return [
            0  => 'WM_FDB商品情報出力条件',
            1  => 'WM_FDB商品情報出力条件_JICFS',
            2  => 'WM_FDB商品情報出力条件_ﾒｰｶｰ',
            3  => 'WM_FDB商品情報出力条件_ｱﾚﾙｹﾞﾝ',
            4  => 'WM_FDB商品情報条件設定_項目設定_DL用',
            5  => 'WM_商品情報出力処理対象',
            6  => 'WM_FDB商品情報出力条件_地区',
            7  => 'WM_FDB商品情報出力条件_業態',
            8  => 'WM_FDB商品情報出力条件_店舗',
            9  => 'WM_FDB商品情報出力条件_部門',
            10 => 'WM_FDB商品情報出力条件_栄養成分',
            11 => 'WM_FDB商品情報出力条件_食材ｺｰﾄﾞ',
            12 => 'WM_FDB商品情報出力条件_ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ',
            13 => 'WM_FDB商品情報出力条件_共通商品ｺｰﾄﾞ'
        ];
    }

    /**
     * 設定区分を返却する。
     *
     * @param string $owner 商品登録元
     * @return int 設定区分。
     */
    public function getSettingKubun(string $owner): int
    {
        $array = [
            UserType::HONBU  => 1,
            UserType::SHIIRE => 2,
            UserType::MAKER  => 3,
        ];
        return $array[$owner];
    }
}
