<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\MntSubtitleDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxChubunruiDao;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf420Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Cake\Network\Exception\NotFoundException;


/**
 * 「食材承認一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf420/ と対応。
 *
 * 食材マスタの項目修正・追加時にやるべきことメモ
 * ・類似項目名の物理名と表示名をsrc配下とwebroot配下と"plugins"配下で全検索（PhpStormでは「Ctrl+Shift+F」が便利）
 * ・項目の左寄せ中央揃え右寄せは load_meisai.ctpやload_meisai_history.ctp の<td>のclassに直接"table-cell-center"などを記述
 * ・その他さまざまな表示に関わる処理は、Tmf420Dao->convertShoninListData() を確認
 * ※ソースコードの構成としてはTmf480やTmf490の方が良いのでTmf420の構成を真似て画面製造しないコト。
 *
 * @category Controller
 * @version  Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version  Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 19.6.11  JS入力チェック処理の修正 by 吉村
 * @version  Rev 20.1.20  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version  Rev 22.7.7   V2A9-301 iOS15・iPadOS15対応(s-1139) by 中間
 * @version  Rev 23.12.4  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 24.1.29  （help-10920） チェックをしていない商品が承認されてしまう対応 by 山下
 * @version  Rev 24.7.10  V2A9-856 iOS17・Android13対応（s-1248）by 高栁
 * @version  Rev 25.5.13  V2A9-1105 スマートフォン・タブレット端末のAndroid14対応（s-1366）by 川﨑
 * @version  Rev 25.8.7 V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 */
class Tmf420Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.8.7';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果上限値。 */
    const SEARCH_RESULT_LIMIT = 100000;
    /** ダウンロード履歴表示　直近3日 */
    const DOWNLOAD_HISTORY_LIMIT = 3;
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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf420/index で呼ばれる。
     */
    public function index()
    {

        $this->logger->operation('「食材承認一覧」画面初期表示');
        $this->logger->debug('Tmf420Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13064, 0);
            // タイトル・サブタイトルを見出しにより切り替えるため、別途取得する
            $subtitleDao = new MntSubtitleDao($this);
            $title0 = $subtitleDao->selectTitle(13064, 0);
            $mainTitleList = $title0['ﾌﾟﾛｸﾞﾗﾑ名'];
            $subTitleList = $title0['ｻﾌﾞﾀｲﾄﾙ'];
            $title1 = $subtitleDao->selectTitle(13064, 1);
            $mainTitleHistory = $title1['ﾌﾟﾛｸﾞﾗﾑ名'];
            $subTitleHistory = $title1['ｻﾌﾞﾀｲﾄﾙ'];

            //・変数初期化処理
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $minYear = date_create('now')->modify('-2 year')->format('Y');
            $maxYear = date_create('now')->format('Y');
            $searchFormData = [
                'pageLimit'             => self::PAGE_LIMIT_DEFAULT,
                'status'                => 3,
                'onlyEndDateUpdate'     => 0,
                'expectEndDateUpdate'   => 0,
                'statusHistory'         => 1,
                'isYet'                 => 1,
                'isAlready'             => 1,
                'isShoninAndNotChecked' => 0,
                'isShonin'              => 0,
                'isRemand'              => 1,
                'isReject'              => 0,
                'isShoninAndChecked'    => 0,
                'notShonin'             => 0,
                'radioShoninUser'       => 1,
                'selectShoninUser'      => 0,
                'daibunrui'             => 0,
                'chubunrui'             => 0,
                'shokuzaiCodeFrom'      => '',
                'shokuzaiCodeTo'        => '',
                'shokuzaiCodeList'      => '',
                'shokuzaiCodeMethod'    => CodeMethod::VALUE,
                'shokuzaiName'          => '',
                'shokuzaiNameCondition' => 1,
                'dateBaseDateFrom'      => date_create(' -1month +1day')->format('Y/m/d'),
                'dateBaseDateTo'        => date_create('now')->format('Y/m/d'),
                'sequence'              => 0,
                'sequenceHistory'       => 4,
                'searchType'            => 0,
            ];

            $dao = new Tmf420Dao($this);

            //・必須マスタ存在チェック
            //-->企業リストの存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$dao->selectExistKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            //-->仕入先リストの存在チェック
            if (!$dao->selectExistShiiresakiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業仕入先'));
                return;
            }

            //-->大分類リストの存在チェック
            if (!$dao->selectExistDaibunruiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'));
                return;
            }

            //-->中分類リストの存在チェック
            $chubunruiExists = $dao->selectExistChubunruiList($criteria);

            // 承認ルート、チェック機能の使用有無の取得
            $kigyoMasterSetting = $dao->selectKigyoMasterSetting($this->getFCMode());

            // チェック機能で遷移されたかどうか
            $isCheckMode = ($this->request->getQuery('checkMode') == 1);
            if ($isCheckMode) {
                if (!$kigyoMasterSetting['食材承認確認機能_使用有無']) {
                    $this->viewBuilder()->setTemplate('error');
                    if ($this->getFCMode() === FcMode::SVR) {
                        //SVRログオンでチェック機能を利用しない企業が存在する場合
                        $this->set('resultMessage', "設定が異なる企業が存在するため、チェック機能は利用できません。\nお手数ですがアスピットまでお問い合わせください。");
                    } else {
                        $this->set('resultMessage', 'チェック機能は使用できません');
                    }
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmf420', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_HISTORY', 'tmf420', 'loadMeisaiHistory');
            $this->addJsUrlParameter('URL_KICK_EXE_SHONIN_AND_CHECK', 'tmf420', 'kickExeShoninAndCheck');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'tmf420', 'kickExeDownload');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHONIN_HISTORY', 'tmf420', 'loadLayerShoninHistory');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DOWNLOAD_HISTORY', 'tmf420', 'loadLayerDownloadHistory');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tmf420', 'waitDownload');
            $this->addJsUrlParameter('URL_WAIT_SHONIN', 'tmf420', 'waitShonin');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_ITEM', 'tmf420', 'loadMeisaiItem');
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('SEARCH_RESULT_LIMIT', self::SEARCH_RESULT_LIMIT);

            //・画面固有View変数の初期化
            $this->set(compact('mainTitleList', 'subTitleList', 'mainTitleHistory', 'subTitleHistory', 'searchFormData', 'minYear', 'maxYear',
                'isCheckMode', 'kigyoMasterSetting', 'chubunruiExists'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf420Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 食材承認一覧の検索結果表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf420/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('食材承認一覧の検索結果表示処理');
        $this->logger->debug('Tmf420Controller->loadMeisai：食材承認一覧の検索結果表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $fcmode = $this->getFCMode();
        $dao = new Tmf420Dao($this);
        $requestData = $this->request->getData()
            + [
                'createDateTime'        => '',
                'shokuzaiCodeFrom'      => '',
                'shokuzaiCodeTo'        => '',
                'shokuzaiCodeList'      => '',
                'shokuzaiCodeMethod'    => '',
                'checkMode'             => '0',
                'shoriMode'             => false,
                'radioShoninUser'       => '0',
                'chubunrui'             => '0',
                'isYet'                 => '0',
                'isAlready'             => '0',
                'isShoninAndNotChecked' => '0',
                'isShonin'              => '0',
                'isRemand'              => '0',
                'isReject'              => '0',
                'isShoninAndChecked'    => '0',
                'onlyEndDateUpdate'     => '0',
                'expectEndDateUpdate'   => '0',
                'kigyo'                 => '0',
            ];

        // チェック機能で遷移されたかどうか
        $isCheckMode = ($requestData['checkMode'] == 1);

        try {
            // 大分類リスト・中分類有無の取得
            $criteria = [
                'fcmode'     => $this->getFCMode(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate(),
                'kigyoCode'  => $requestData['kigyo'],
            ];
            $selectboxDaibunruiDao = new SelectboxDaibunruiDao($this);
            $daibunruiList = $this->createDaibunruiSelectOptions($selectboxDaibunruiDao->selectList($criteria));
            $selectboxChubunruiDao = new SelectboxChubunruiDao($this);
            $chubunruiExists = $selectboxChubunruiDao->selectExistList($criteria);

            // 承認ルート、チェック機能の使用有無の取得
            $kigyoMasterSetting = $dao->selectKigyoMasterSetting($this->getFCMode());

            // ページ処理
            $pagingData = new PagingItem();
            if ($requestData['createDateTime'] === '') {
                $requestData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //処理中データのクリア
                $dao->deleteProcessing();
                //ワークデータの登録
                $dao->insertWorkTableShoninList($requestData['createDateTime'], $requestData, $isCheckMode, $kigyoMasterSetting, $this->getFCMode());
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                // ページ遷移に伴い、チェック等の情報をワークに保存
                $this->logger->debug('Tmf420Controller->loadMeisai：[WM_食材承認一覧]ワークデータ更新');
                $dao->updateWorkTable($requestData);
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            // 表示データをワークより取得
            $pagingData = $dao->selectSearchMeisaiShoninList($requestData['createDateTime'], $pagingData, $kigyoMasterSetting, $this->getFCMode());

            if ($pagingData->total === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else if ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
                // 件数オーバー
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            } else {
                // MAX食材ID枝番の取得
                $maxTankaNum = array_reduce($pagingData->data, function ($carry, $row) {
                    if ($carry < 2 && $row['仕入先企業食材_単価_2価目有無']) {
                        $carry = 2;
                    }
                    if ($carry < 3 && $row['仕入先企業食材_単価_3価目有無']) {
                        $carry = 3;
                    }
                    return $carry;
                }, 1);

                //チェックがページ外にあるかどうかを取得
                $existCheck = $dao->selectExistWorkTableCheck($requestData['createDateTime'], $pagingData);

                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf420Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'requestData', 'isCheckMode', 'maxTankaNum',
            'kigyoMasterSetting', 'chubunruiExists', 'daibunruiList', 'existCheck', 'fcmode'));
    }

    /**
     * 食材承認履歴の検索結果表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf420/loadMeisaiHistory で呼ばれる。
     */
    public function loadMeisaiHistory()
    {
        $this->logger->operation('食材承認履歴の検索結果表示処理');
        $this->logger->debug('Tmf420Controller->loadMeisaiHistory：食材承認履歴の検索結果表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $fcmode = $this->getFCMode();
        $dao = new Tmf420Dao($this);
        $requestData = $this->request->getData()
            + [
                'createDateTime'     => '',
                'shokuzaiCodeFrom'   => '',
                'shokuzaiCodeTo'     => '',
                'shokuzaiCodeList'   => '',
                'shokuzaiCodeMethod' => '',
                'checkMode'          => '0',
                'radioShoninUser'    => '0',
                'chubunrui'          => '0'
            ];

        // チェック機能で遷移されたかどうか
        $isCheckMode = ($requestData['checkMode'] == 1);

        // ページ処理
        $pagingData = new PagingItem();

        try {
            // 中分類リストの存在チェック
            $chubunruiExists = ($dao->selectExistChubunruiList([
                'fcmode'     => $this->getFCMode(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate(),
                'kigyoCode'  => $requestData['kigyo'],
            ]));

            // 承認ルート、チェック機能の使用有無の取得
            $kigyoMasterSetting = $dao->selectKigyoMasterSetting($this->getFCMode());

            if ($requestData['createDateTime'] === '') {
                $requestData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //ワークデータの登録
                $dao->insertWorkTableShoninHistory($requestData['createDateTime'], $requestData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            // 表示データをワークより取得
            $pagingData = $dao->selectSearchMeisaiHistory($requestData['createDateTime'], $pagingData);

            if ($pagingData->total === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else if ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
                // 件数オーバー
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            } else {
                // MAX食材ID枝番の取得
                $maxTankaNum = array_reduce($pagingData->data, function ($carry, $row) {
                    if ($carry < 2 && $this->notEmpty($row['発注単位名称2'])) {
                        $carry = 2;
                    }
                    if ($carry < 3 && $this->notEmpty($row['発注単位名称3'])) {
                        $carry = 3;
                    }
                    return $carry;
                }, 1);

                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf420Controller->loadMeisaiHistory：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'requestData', 'isCheckMode', 'maxTankaNum', 'kigyoMasterSetting', 'chubunruiExists', 'fcmode'));
    }

    //region 承認・チェック要求関連

    /**
     * 承認・チェック要求処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf420/kickExeShoninAndCheck で呼ばれる。
     */
    public function kickExeShoninAndCheck()
    {
        $this->logger->operation('承認・チェック要求処理');
        $this->logger->debug('Tmf420Controller->kickExeShoninAndCheck：承認・チェック要求処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf420Dao($this);

        //画面から検索値を取得
        $requestData = $this->request->getData()
            + [
                'createDateTime'     => '',
                'shokuzaiCodeFrom'   => '',
                'shokuzaiCodeTo'     => '',
                'shokuzaiCodeList'   => '',
                'shokuzaiCodeMethod' => '',
                'checkMode'          => '0',
                'fcmode'             => $this->getFCMode(),
            ];

        // チェック機能で遷移されたかどうか
        $isCheckMode = ($requestData['checkMode'] == 1);

        // 動作モードの確認（承認／一括承認／チェック／一括チェック）
        $shoriMode = $requestData["shoriMode"];
        $requestData["shoriMode"] = $isCheckMode ? 1 : 0;

        try {
            // チェックの状態、食材名、大分類、中分類の入力反映
            $this->logger->debug('Tmf420Controller->loadMeisai：[WM_食材承認一覧]ワークデータ更新');
            $dao->updateWorkTable($requestData);

            // 一括承認／一括チェックの場合の処理対象反映
            if ($shoriMode === 'shoninAll' || $shoriMode === 'checkAll') {
                $dao->updateShoriFlagAll($requestData['createDateTime'], $isCheckMode);
            }

            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                //食材承認実行ログに保存
                $shoriId = $dao->insertShoninLogTables($requestData);

                // 処理中データの作成
                $dao->insertProcessing($shoriId, $requestData['createDateTime']);

                return $shoriId;
            });

            //・食材承認バッチを起動： TMPK70/TMPK70.exe [L_食材承認実行ログ].[処理ID]
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMPK70' . DS . 'TMPK70.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            $resultCode = $result['resultCode'];
            $resultMessage = $result['resultMessage'];
            if ($batchId !== '') {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }
        } catch (AspitException $e) {
            switch ($e->getCode()) {
                case CODE_DELETED:
                    //処理対象がすでに削除されているエラー
                    $resultCode = $e->getCode();
                    $resultMessage = "ユーザによりデータが削除されています。\n検索をやり直してください。";
                    break;
                default:
                    //その他エラー
                    $resultCode = CODE_DB_ERROR;
                    $resultMessage = $e->getMessage();
                    break;
            }
            $this->logger->error('Tmf420Controller->update：更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
    }

    /**
     * 承認待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf420/waitShonin で呼ばれる。
     */
    public function waitShonin()
    {
        $this->logger->operation('承認待ち合わせ処理');
        $this->logger->debug('Tmf420Controller->waitShonin：承認待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //処理IDをもとに処理ステータスを取得
                    $dao = new Tmf420Dao($this);
                    $status = $dao->selectShoninStatus($shoriId);
                    break;
                default:
                    $status = LStatusCode::NG;
                    break;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf420Controller->waitShonin：承認待ち合わせ処理要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }
    //endregion

    //region ダウンロード関連

    /**
     * 検索結果ダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf420/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('kickExeDownload読み込み処理');
        $this->logger->debug('Tmf420Controller->kickExeDownload：検索結果ダウンロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf420Dao($this);
        $shoriId = '';
        $batchId = '';

        $requestData = $this->request->getData()
            + [
                'createDateTime'        => '',
                'shokuzaiCodeFrom'      => '',
                'shokuzaiCodeTo'        => '',
                'shokuzaiCodeList'      => '',
                'shokuzaiCodeMethod'    => '',
                'checkMode'             => '0',
                'shoriMode'             => false,
                'isYet'                 => '0',
                'isAlready'             => '0',
                'isShoninAndNotChecked' => '0',
                'isShonin'              => '0',
                'isRemand'              => '0',
                'isReject'              => '0',
                'isShoninAndChecked'    => '0',
                'onlyEndDateUpdate'     => '0',
                'expectEndDateUpdate'   => '0',
                'fcmode'                => $this->getFCMode(),
                'kigyo'                 => '0',
            ];

        try {
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                /** @noinspection SpellCheckingInspection アスピット指定のファイル名なのでスペルチェックの例外 */
                $fileName = 'shoninrireki_' . date_create_immutable($requestData['createDateTime'])->format('YmdHis') . '.csv';

                //ワークデータの登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWorkTableShoninHistory($createDateTime, $requestData);

                //ダウンロードログに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $fileName, $requestData, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //バッチ起動
            //・食材承認ダウンロードバッチを起動： TMPL80/TMPL80.exe 処理ID バッチSQLID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMPL80' . DS . 'TMPL80.exe ' . $shoriId . ' ' . $batchSqlId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf420Controller->kickExeDownload：ダウンロード処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
    }


    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf420/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tmf420Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            $dao = new LDownloadLogDao($this);
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //処理IDをもとに処理ステータスを取得
                    $status = $dao->selectDownloadStatus($shoriId);
                    break;
                default:
                    //バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //[L_ダウンロードログF].[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf420Controller->waitDownload：ダウンロード待ち合わせ処理要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }
    //endregion

    /**
     * ダウンロード履歴レイヤーHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf420/loadLayerDownloadHistory で呼ばれる。
     */
    public function loadLayerDownloadHistory()
    {
        $this->logger->operation('ダウンロード履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Tmf420Controller->loadLayerDownloadHistory：ダウンロード履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;
        try {
            //・変数初期化処理
            $dao = new Tmf420Dao($this);

            //[L_ダウンロードログF]のレコード取得
            $this->logger->debug('Tmf420Controller->loadLayerDownloadHistory：[L_ダウンロードログF]のレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), self::DOWNLOAD_HISTORY_LIMIT);
            if ($downloadLogList) {
                //[L_ダウンロード検索条件F]のレコード取得
                $this->logger->debug('Tmf420Controller->loadLayerDownloadHistory：[L_ダウンロード検索条件F]のレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), self::DOWNLOAD_HISTORY_LIMIT);

                //現在日時-1時間のタイムスタンプ
                $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();

                foreach ($downloadLogList as $downloadLog) {
                    if ($downloadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($downloadLog['作成日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }

                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            } else {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
                $resultMessage = 'ダウンロード履歴はありません。';
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf420Controller->loadLayerDownloadHistory：レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'existsProcessing', 'openTimestamp'));
    }

    /**
     * 承認履歴レイヤーHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf420/loadLayerShoninHistory で呼ばれる。
     */
    public function loadLayerShoninHistory()
    {
        $this->logger->operation('承認履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Tmf420Controller->loadLayerShoninHistory：承認履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        // チェック機能で遷移されたかどうか
        $isCheckMode = ($this->request->getData('checkMode') == 1);

        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・変数初期化処理
            $dao = new Tmf420Dao($this);

            //[L_食材承認実行ログ]のレコード取得
            $this->logger->debug('Tmf420Controller->loadLayerShoninHistory：[L_食材承認実行ログ]のレコード取得');
            $shoninLogList = $dao->selectShoninLog(self::DOWNLOAD_HISTORY_LIMIT, $isCheckMode);
            if ($shoninLogList) {
                //エラーファイル存在チェック
                foreach ($shoninLogList as &$shoninLogRef) {
                    if ($shoninLogRef['保存先ﾌｧｲﾙﾊﾟｽ'] && file_exists($shoninLogRef['保存先ﾌｧｲﾙﾊﾟｽ'])) {
                        $shoninLogRef['エラーファイル有無'] = true;
                    } else {
                        $shoninLogRef['エラーファイル有無'] = false;
                    }
                }
                //[L_食材承認実行ログ_検索条件]のレコード取得
                $this->logger->debug('Tmf420Controller->loadLayerShoninHistory：[L_食材承認実行ログ_検索条件]のレコード取得');
                $shoninCriteriaList = $dao->selectShoninCriteria(self::DOWNLOAD_HISTORY_LIMIT, $isCheckMode);

                //[L_食材承認実行ログ_未承認件数]のレコード取得
                $this->logger->debug('Tmf420Controller->loadLayerShoninHistory：[L_食材承認実行ログ_未承認件数]のレコード取得');
                $shoninUnapprovedList = $dao->selectShoninUnapproved(self::DOWNLOAD_HISTORY_LIMIT, $isCheckMode);

                //現在日時-1時間のタイムスタンプ
                $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();

                foreach ($shoninLogList as $shoninLog) {
                    if ($shoninLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($shoninLog['実行日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }

                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            } else {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
                if ($isCheckMode) {
                    $resultMessage = 'チェック実行履歴はありません。';
                } else {
                    $resultMessage = '承認実行履歴はありません。';
                }
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf420Controller->loadLayerShoninHistory：承認履歴レイヤーHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'shoninLogList', 'shoninCriteriaList', 'shoninUnapprovedList', 'existsProcessing', 'openTimestamp', 'isCheckMode'));
    }

    /**
     * スマートフォン用：一行だけ表示する
     *
     * URL:/ASPIT_BASE/food/master/tmf420/loadMeisaiItem で呼ばれる。
     *
     * @throws AspitException ※本来許されないが修正できないので保留
     */
    public function loadMeisaiItem()
    {
        //変数を初期化
        $dao = new Tmf420Dao($this);

        // 情報を取得
        $requestData = $this->request->getData() + ['checkMode' => '0'];

        // チェック機能で遷移されたかどうか
        $isCheckMode = ($requestData['checkMode'] == 1);
        $kigyoMasterSetting = $dao->selectKigyoMasterSetting($this->getFCMode());

        $offset = $requestData['count'] + 1;
        $pagingData = new PagingItem();
        $pagingData->limit = 1;
        $pagingData->page = $offset;
        $pagingData = $dao->selectSearchMeisaiShoninList($requestData['createDateTime'], $pagingData, $kigyoMasterSetting, $this->getFCMode());

        //表示用に変数を準備

        // 大分類リスト・中分類有無の取得
        $criteria = [
            'fcmode'     => $this->getFCMode(),
            'tenpoKubun' => $this->getTenpoKubun(),
            'baseDate'   => $this->getBaseDate(),
            'kigyoCode'  => $requestData['kigyo'],
        ];
        $selectboxDaibunruiDao = new SelectboxDaibunruiDao($this);
        $daibunruiList = $this->createDaibunruiSelectOptions($selectboxDaibunruiDao->selectList($criteria));
        $selectboxChubunruiDao = new SelectboxChubunruiDao($this);
        $chubunruiExists = $selectboxChubunruiDao->selectExistList($criteria);

        if ($pagingData->total === 0) {
            // 結果0件
            $resultCode = CODE_NO_RECORD;
        } else if ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
            // 件数オーバー
            $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
        } else {
            // MAX食材ID枝番の取得
            $maxTankaNum = array_reduce($pagingData->data, function ($carry, $row) {
                if ($carry < 2 && $row['仕入先企業食材_単価_3価目有無']) {
                    $carry = 2;
                }
                if ($carry < 3 && $row['仕入先企業食材_単価_3価目有無']) {
                    $carry = 3;
                }
                return $carry;
            }, 1);

            $resultCode = CODE_SUCCESSFUL;
        }

        //結果返却
        $this->set(compact('resultCode', 'pagingData', 'offset', 'isCheckMode', 'maxTankaNum', 'kigyoMasterSetting', 'chubunruiExists', 'daibunruiList'));
        $this->render('load_meisai_item');
    }

    /**
     * 指定ファイルのダウンロードレスポンス生成
     *
     * URL:/ASPIT_BASE/food/master/tmf420/download-file で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile()
    {
        $this->logger->operation('ファイルダウンロード処理');
        $this->logger->debug('Tmf420Controller->downloadFile：ファイルダウンロード処理：' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();

        try {
            $dao = new Tmf420Dao($this);

            //処理IDをもとにﾌｧｲﾙ名・保存先ファイルパスを取得
            switch ($requestData['sourceType']) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($requestData['shoriId'], $this->getFCMode(), $this->getProgramId());
                    break;
                case 'shoninError':
                    list($fileName, $filePath) = $dao->selectShoninErrorFileInfo($requestData['shoriId']);
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Tmf480Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }
            if (!$file->readable()) {
                $this->logger->error('Tmf480Controller->downloadFile：ダウンロード失敗：ファイルの読み込みができません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitException $e) {
            $this->logger->error('Tmf420Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (NotFoundException $e) {
            $this->logger->error('Tmf420Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 大分類を企業CD毎にグループ分けして、オプション形式で返却
     *
     * @return array 大分類セレクトのオプション配列
     */
    private function createDaibunruiSelectOptions(array $daibunruiList): array
    {
        $resultList = [];
        foreach ($daibunruiList as $item) {
            $kigyoCode = substr($item['pkey'], 0, 8);
            if (!isset($resultList[$kigyoCode])) {
                $resultList[$kigyoCode] = [];
                $resultList[$kigyoCode][0] = '選択してください';
            }
            $resultList[$kigyoCode][$item['code']] = $item['name'];
        }
        return $resultList;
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
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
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
