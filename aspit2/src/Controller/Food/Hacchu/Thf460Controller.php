<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Hacchu;

//インポート
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\Hacchu\DeliveryType;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\Food\Hacchu\HacchuShimeTimeCriteria;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBumonDao;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxHacchuBunruiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiAndDeliveryBumonDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitHacchuController;
use App\Controller\Food\Hacchu\Dao\Thf460Dao;
use Cake\Event\Event;


/**
 * 「売上予測発注」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/hacchu/thf460/ と対応。
 *
 * @category Controller
 * @version  Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 * @version  Rev 18.4.23  No.18_011  棚卸数の原価への反映と食材管理マスタの改修(s-833) 同一発注日・複数納品日に対応 by 吉村
 * @version  Rev 18.12.18 保守対応・「isRegistered：発注入力済み検索かどうか」の取り扱いを修正 by 吉村
 * @version  Rev 22.5.17　V2A9-291 売上予測発注のスマホ・タブレット対応（s-1132） by 横尾
 * @version  Rev 23.2.28  V2A9-419 iOS16・Android12対応（s-1161） by メーダーヴィ
 * @version  Rev 24.06.17 V2A9-856 iOS17・Android13対応 by メーダーヴィ
 * @version  Rev 24.8.22  V2A9-856 iOS17・Android13対応（s-1248）by 高栁
 * @version  Rev 24.10.31  V2A9-856 iOS17・Android13対応（s-1248）by メーダーヴィ
 * @version  Rev 25.4.3   V2A9-1201 不正発注データの制御の件 (s-1409) by 山下
 * @version  Rev 25.4.23  V2A9-1105 スマートフォン・タブレット端末のAndroid14対応（s-1366）by 川﨑
 */
class Thf460Controller extends BaseAspitHacchuController
{
    /** 画面Revision。 */
    const REVISION = '25.4.23';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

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
     * URL:/ASPIT_BASE/food/hacchu/thf460/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->debug('売上予測発注画面初期表示');
        $this->logger->debug('Thf460Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(8013, 0);

            //・変数初期化処理
            $searchFormData = [
                'shokuzaiCodeFrom'        => '',
                'shokuzaiCodeTo'          => '',
                'shokuzaiCodeList'        => '',
                'shokuzaiCodeMethod'      => CodeMethod::VALUE,
                'shokuzaiName'            => '',
                'hacchuDate'              => '',
                'pageLimit'               => self::PAGE_LIMIT_DEFAULT,
                'inputWay'                => 0,
                'tanaoroshiNotInputCheck' => 0,
                'tenpoCode'               => $this->getAspitSession()->workBrcCode(),
                'tenpoName'               => '',
            ];

            // 発注基本マスタ情報を取得する
            $thf460dao = new Thf460Dao($this);
            try {
                $mHacchuControl = $thf460dao->selectMHacchuControl();
            } catch (AspitNoRecordException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '発注基本'));
                return;
            }

            if ($mHacchuControl["ｿﾌﾒﾘ使用ﾌﾗｸﾞ"] == 1) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_FOOD_DISABLED_BY_USE_SOFT_MERIT));
                return;
            }


            // 通常発注方法データを取得する
            try {
                $defaultHacchuSetting = $thf460dao->selectDefaultHacchuSetting($searchFormData["tenpoCode"]);
            } catch (AspitNoRecordException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
                return;
            }
            $searchFormData["tenpoName"] = $defaultHacchuSetting["店舗名称"];

            // 各マスタデータの存在チェックを行う

            //-->大分類リストの存在チェック
            $selectboxDaibunruiDao = new SelectboxDaibunruiDao($this);
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'tenpoCode' => $searchFormData["tenpoCode"]];
            if (!$selectboxDaibunruiDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'));
                return;
            }
            //--> 仕入先マスタの存在チェック
            $selectboxShiiresakiAndDeliveryBumonDao = new SelectboxShiiresakiAndDeliveryBumonDao($this);
            if (!$selectboxShiiresakiAndDeliveryBumonDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '発注可能な仕入先・配送部門データが存在しません。');
                return;
            }
            //--> 発注分類マスタの存在チェック
            $selectboxHacchuBunruiDao = new SelectboxHacchuBunruiDao($this);
            $criteriaHacchuBunrui = [
                'outputType'           => '0',
                'contentNoSelect'      => $mHacchuControl['発注分類表示内容_選択なし'],
                'contentRegistered'    => $mHacchuControl['発注分類表示内容_全食材'],
                'contentUnregistered'  => $mHacchuControl['発注分類表示内容_未登録'],
                'contentPerShiiresaki' => $mHacchuControl['発注分類表示制御使用ﾌﾗｸﾞ_仕入先'],
                'contentPerBumon'      => $mHacchuControl['発注分類表示制御使用ﾌﾗｸﾞ_部門'],
                'tenpoCode'            => $searchFormData["tenpoCode"],
            ];
            $hacchuBunruiList = $selectboxHacchuBunruiDao->selectList($criteriaHacchuBunrui);
            if (!$hacchuBunruiList) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '発注分類'));
                return;
            }

            //--> 表示順マスタの取得
            try {
                $searchFormData["sortOrderList"] = $thf460dao->selectSortOrderList();
            } catch (AspitNoRecordException $e) {
                $searchFormData["sortOrderList"] = [0 => '大分類CD、中分類CD、食材CD、配送パターンCD順'];
            }
            $searchFormData["sortOrderDefault"] = $defaultHacchuSetting['既定表示順'];

            // 部門マスタデータを取得する(存在フラグの設定)
            $selectboxBumonDao = new SelectboxBumonDao($this);
            $bumonList = $selectboxBumonDao->selectList($criteria);
            $searchFormData["bumonExistFlg"] = (Count($bumonList) > 0);

            // 発注棚卸差異日数を取得する
            $diffOfHacchuAndTanaoroshi = $thf460dao->selectDiffOfHacchuAndTanaoroshi($searchFormData["tenpoCode"]);

            // 発注想定日を取得する
            $this->baseDate = $thf460dao->selectHacchuSouteiDate();
            $searchFormData["hacchuDate"] = $this->baseDate;

            // 検索部の発注日の年の範囲
            $minYear = date_create($this->baseDate)->format('Y');
            $maxYear = date_create($this->baseDate)->modify('+1 year')->format('Y');


            //以下の条件を満たす場合、自動検索フラグを立てる
            //  ・取得した通常発注方法データの自動表示区分が 1(自動表示する)であること
            //  ・(規定部門CDが部門マスタに存在する) OR (規定部門CD=0 かつ 部門リスト非表示)
            //  ・規定発注分類CDが発注分類マスタに存在する
            $autoSearchFlg = false;
            if ($defaultHacchuSetting["既定自動表示区分"] === "1") {
                if ((in_array($defaultHacchuSetting["既定部門CD"], array_column($bumonList, 'code')) || ($defaultHacchuSetting["既定部門CD"] === "0" && !$searchFormData["bumonExistFlg"]))) {
                    switch ($defaultHacchuSetting["既定発注分類"]) {
                        case '0':
                        case '0999998':
                        case '0999999':
                            break;
                        default:
                            if (in_array($defaultHacchuSetting["既定発注分類"], array_column($hacchuBunruiList, 'value'))) {
                                $autoSearchFlg = true;
                            }
                            break;
                    }
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_VIEW02', 'thf460', 'loadView02');
            $this->addJsUrlParameter('URL_LOAD_VIEW03', 'thf460', 'loadView03');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'thf460', 'loadMeisai');
            $this->addJsUrlParameter('URL_GET_DB_TIME', 'thf460', 'getDatabaseTime');
            $this->addJsUrlParameter('URL_UPDATE_TANAOROSHI_AMOUNT', 'thf460', 'updateWorkByTanaoroshiAmount');
            $this->addJsUrlParameter('URL_UPDATE', 'thf460', 'update');
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('DIFF_DATE_OF_TANAOROSHI', $diffOfHacchuAndTanaoroshi);
            $this->addJsNumberParameter('TENPO_CODE', $searchFormData["tenpoCode"]);
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_NO_SELECT', $mHacchuControl['発注分類表示内容_選択なし']);
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_REGISTERED', $mHacchuControl['発注分類表示内容_全食材']);
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_UNREGISTERED', $mHacchuControl['発注分類表示内容_未登録']);
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_PER_SHIIRESAKI', $mHacchuControl['発注分類表示制御使用ﾌﾗｸﾞ_仕入先']);
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_PER_BUMON', $mHacchuControl['発注分類表示制御使用ﾌﾗｸﾞ_部門']);
            $this->addJsStringParameter('DEFAULT_SAVED_BUMON', $defaultHacchuSetting['既定部門CD']);
            $this->addJsStringParameter('DEFAULT_SAVED_HACCHU_BUNRUI', $defaultHacchuSetting['既定発注分類']);
            $this->addJsBoolParameter('EXIST_BUMON', $searchFormData["bumonExistFlg"]);
            $this->addJsBoolParameter('AUTO_SEARCH_FLG', $autoSearchFlg);
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_HACCHU_BUNRUI', ($defaultHacchuSetting["発注分類表示区分"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_SHIIRESAKI', ($defaultHacchuSetting["仕入先表示区分"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_DELIVERY_PATTERN', ($defaultHacchuSetting["配送ﾊﾟﾀｰﾝ表示区分"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_DAIBUNRUI', ($defaultHacchuSetting["食材大分類表示区分"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_CHUBUNRUI', ($defaultHacchuSetting["食材中分類表示区分"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_SHOKUZAI_CODE', ($defaultHacchuSetting["食材コード表示区分"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_SHOKUZAI_NAME', ($defaultHacchuSetting["食材名称表示区分"] === "1"));
            //・画面固有View変数の初期化
            $this->set(compact('minYear', 'maxYear', 'searchFormData', 'mHacchuControl'));
        } catch (AspitException $e) {
            $this->logger->error('Thf460Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
            return;
        }
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf460/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Thf460Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'hacchuDate'                 => '',
                'tenpoCode'                  => '0',
                'pageLimit'                  => '10',
                'bumonCode'                  => '0',
                'hacchuBunrui'               => '0',
                'shiiresakiAndDeliveryBumon' => '0',
                'deliveryPatternCode'        => '',
                'daiBunruiCode'              => '0',
                'chuBunruiCode'              => '0',
                'shokuzaiCodeFrom'           => '',
                'shokuzaiCodeTo'             => '',
                'shokuzaiCodeList'           => '',
                'shokuzaiCodeMethod'         => CodeMethod::VALUE,
                'shokuzaiName'               => '',
                'displayOrder'               => '0',
                'inputWay'                   => '0',
                'tanaoroshiNotInputCheck'    => '0',
                'isRegistered'               => '0',
                'createDateTime'             => '',
            ];
        $operationMonitorHistoryDao = null;
        $dao = new Thf460Dao($this);
        $pagingData = new PagingItem();

        $createDateTime = $meisaiFormData['createDateTime'];
        try {
            $hacchuSouteiDate = $dao->selectHacchuSouteiDate();
            if ($meisaiFormData['hacchuDate'] < $hacchuSouteiDate) {
                //入力した発注日を過ぎました。発注条件設定からやり直してください。
                $resultCode = CODE_FOOD_HACCHU_DATE_OVER;
                $this->set(compact('pagingData', 'resultCode'));
                return;
            }

            // 部門毎に発注分類表示する 設定時、検索条件で選択した部門-発注分類の設定が存在しない（発注分類セレクト連動失敗時）場合はＮＧ
            if ($meisaiFormData['bumonCode'] == '0') {
                //店舗の部門存在判定検証処理
                if ($dao->validateExistsBumon($meisaiFormData)) {
                    $this->logger->error("Thf020Controller->loadView02：部門の指定は必須です。");
                    $resultCode = CODE_VALIDATE_SELECTION_REQUIRED;
                    $this->set(compact('pagingData', 'resultCode'));
                    return;
                }
            } else {
                $meisaiFormData += ['hacchuBunruiCode' => substr($meisaiFormData['hacchuBunrui'], 2),];
                // ※発注分類選択なし OR 発注分類未登録食材選択 OR 発注分類全登録食材選択の場合はチェックスルー
                if ($meisaiFormData['hacchuBunruiCode'] !== '0'
                    && $meisaiFormData['hacchuBunruiCode'] !== '99998'
                    && $meisaiFormData['hacchuBunruiCode'] !== '99999') {
                    //部門CDと発注分類CDとの妥当性検証処理
                    if (!$dao->validateBumonHacchuBunrui($meisaiFormData)) {
                        $this->logger->error('Thf020Controller->loadView02：選択した部門-発注分類の設定が存在しません。部門CD:' . $meisaiFormData['bumonCode'] . '、発注分類CD:' . $meisaiFormData['hacchuBunruiCode']);
                        $resultCode = CODE_FOOD_VALIDATE_COMBINATION_OF_BUMON_AND_HACCHU_BUNRUI;
                        $this->set(compact('pagingData', 'resultCode'));
                        return;
                    }
                }
            }

            $nouhinDateLabel = $dao->selectNouhinDateLabel();

            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create('now')->format('Y/m/d H:i:s');
                $createDateTime = $meisaiFormData['createDateTime'];
                // 操作監視開始
                $operationMonitorHistoryDao = new WZOperationMonitorHistoryDao($this);
                $operationMonitorHistoryDao->insertForBegin($createDateTime);

                //抽出最大件数を取得
                $limit = $dao->selectShokuzaiLimit();

                // [WH_売上予測発注_入力更新]ワークデータを作成
                $this->logger->debug('Thf460Controller->loadView02：[WH_売上予測発注_入力更新]ワークデータを作成');
                $resultCode = $dao->insertWorkBySearchCriteria($createDateTime, $meisaiFormData, $limit);
                if ($resultCode !== CODE_SUCCESSFUL) {
                    //処理中断
                    $this->set(compact('pagingData', 'resultCode', 'limit'));
                    return;
                }
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                if ($meisaiFormData['inputWay'] === '0') {
                    //[WH_売上予測発注_入力更新]ワークデータ更新
                    $this->logger->debug('Thf460Controller->loadView02：[WH_売上予測発注_入力更新]ワークデータ更新');
                    $dao->updateWorkByMeisaiData($createDateTime, $meisaiFormData);
                }
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            }
            //[WH_売上予測発注_入力更新]ワークデータのレコードを取得
            $this->logger->debug('Thf460Controller->loadView02：[WH_売上予測発注_入力更新]ワークデータのレコードを取得');
            $pagingData = $dao->selectWorkPagingItem($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
                //発注合計金額を取得
                $total = $dao->selectHacchuTotalKingaku($createDateTime);
                //発注ページ内合計金額を算出
                $page = array_sum(array_column($pagingData->data, '発注金額'));
                //差分
                $diff = $total - $page;
                $hacchuKingakuData = compact('total', 'page', 'diff');

                //ページ外の棚卸未入力有無を取得
                $existTanaoroshiNotInputOutOfPage = $dao->selectExistTanaoroshiNotInputOutOfPage($createDateTime, $pagingData->rowNumberFrom(), $pagingData->rowNumberTo());

                //複数納品日の食材データ有無を取得
                $existMultipleNouhinDate = $dao->selectExistMultipleNouhinDate($createDateTime);
            }
        } catch (AspitException $e) {
            $this->logger->error('Thf460Controller->loadView02：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        } finally {
            if ($operationMonitorHistoryDao) {
                //操作監視終了
                try {
                    $operationMonitorHistoryDao->updateForEnd($createDateTime);
                } catch (AspitException $e) {
                    $this->logger->error('Thf460Controller->loadView02：操作監視終了エラー', $e);
                }
            }
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'nouhinDateLabel', 'hacchuKingakuData', 'resultCode', 'meisaiFormData', 'existTanaoroshiNotInputOutOfPage', 'existMultipleNouhinDate'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf460/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Thf460Controller->loadMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'hacchuDate'                 => '',
                'tenpoCode'                  => '0',
                'pageLimit'                  => '10',
                'bumonCode'                  => '0',
                'hacchuBunrui'               => '0',
                'shiiresakiAndDeliveryBumon' => '0',
                'deliveryPatternCode'        => '',
                'daiBunruiCode'              => '0',
                'chuBunruiCode'              => '0',
                'shokuzaiCodeFrom'           => '',
                'shokuzaiCodeTo'             => '',
                'shokuzaiCodeList'           => '',
                'shokuzaiCodeMethod'         => CodeMethod::VALUE,
                'shokuzaiName'               => '',
                'displayOrder'               => '0',
                'inputWay'                   => '0',
                'tanaoroshiNotInputCheck'    => '0',
                'isRegistered'               => '0',
                'createDateTime'             => '',
            ];
        $operationMonitorHistoryDao = null;
        $dao = new Thf460Dao($this);
        $pagingData = new PagingItem();

        $createDateTime = $meisaiFormData['createDateTime'];
        try {
            $hacchuSouteiDate = $dao->selectHacchuSouteiDate();
            if ($meisaiFormData['hacchuDate'] < $hacchuSouteiDate) {
                //入力した発注日を過ぎました。発注条件設定からやり直してください。
                $resultCode = CODE_FOOD_HACCHU_DATE_OVER;
                $this->set(compact('pagingData', 'resultCode'));
                return;
            }

            $nouhinDateLabel = $dao->selectNouhinDateLabel();

            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create('now')->format('Y/m/d H:i:s');
                $createDateTime = $meisaiFormData['createDateTime'];
                // 操作監視開始
                $operationMonitorHistoryDao = new WZOperationMonitorHistoryDao($this);
                $operationMonitorHistoryDao->insertForBegin($createDateTime);

                //抽出最大件数を取得
                $limit = $dao->selectShokuzaiLimit();

                // [WH_売上予測発注_入力更新]ワークデータを作成
                $this->logger->debug('Thf460Controller->loadView02：[WH_売上予測発注_入力更新]ワークデータを作成');
                $resultCode = $dao->insertWorkBySearchCriteria($createDateTime, $meisaiFormData, $limit);
                if ($resultCode !== CODE_SUCCESSFUL) {
                    //処理中断
                    $this->set(compact('pagingData', 'resultCode', 'limit'));
                    return;
                }
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                if ($meisaiFormData['inputWay'] === '0') {
                    //[WH_売上予測発注_入力更新]ワークデータ更新
                    $this->logger->debug('Thf460Controller->loadView02：[WH_売上予測発注_入力更新]ワークデータ更新');
                    $dao->updateWorkByMeisaiData($createDateTime, $meisaiFormData);
                }
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            }
            //[WH_売上予測発注_入力更新]ワークデータのレコードを取得
            $this->logger->debug('Thf460Controller->loadView02：[WH_売上予測発注_入力更新]ワークデータのレコードを取得');
            $pagingData = $dao->selectWorkPagingItem($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
                //発注合計金額を取得
                $total = $dao->selectHacchuTotalKingaku($createDateTime);
                //発注ページ内合計金額を算出
                $page = array_sum(array_column($pagingData->data, '発注金額'));
                //差分
                $diff = $total - $page;
                $hacchuKingakuData = compact('total', 'page', 'diff');

                //ページ外の棚卸未入力有無を取得
                $existTanaoroshiNotInputOutOfPage = $dao->selectExistTanaoroshiNotInputOutOfPage($createDateTime, $pagingData->rowNumberFrom(), $pagingData->rowNumberTo());

                //複数納品日の食材データ有無を取得
                $existMultipleNouhinDate = $dao->selectExistMultipleNouhinDate($createDateTime);
            }
        } catch (AspitException $e) {
            $this->logger->error('Thf460Controller->loadView02：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        } finally {
            if ($operationMonitorHistoryDao) {
                //操作監視終了
                try {
                    $operationMonitorHistoryDao->updateForEnd($createDateTime);
                } catch (AspitException $e) {
                    $this->logger->error('Thf460Controller->loadView02：操作監視終了エラー', $e);
                }
            }
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'nouhinDateLabel', 'hacchuKingakuData', 'resultCode', 'meisaiFormData', 'existTanaoroshiNotInputOutOfPage', 'existMultipleNouhinDate'));
    }

    /**
     * 発注必要数レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf460/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        $this->logger->operation('発注必要数レイヤ表示');
        $this->logger->debug('Thf460Controller->loadView03：発注必要数レイヤ表示処理');

        $resultCode = CODE_SUCCESSFUL;

        //・変数初期化処理
        $Layer03Header = $this->request->getData()
            + [
                'createDateTime'   => '', //作成日時
                'rowIndex'         => '0', //行番号
                'hacchuAmount'     => '',  //発注数
                'tanaoroshiAmount' => '',  //棚卸数
                'inputWay'         => '',  //入力方法
            ];

        try {
            $dao = new Thf460Dao($this);
            $this->logger->debug('Thf460Controller->loadView03：[WH_売上予測発注_日別必要数]ワークデータのレコードを取得');
            $Layer03Meisai = $dao->selectWorkLayerMeisaiList(
                $Layer03Header['createDateTime'],
                $Layer03Header['rowIndex']);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Thf460Controller->loadView03：ワークデータ取得エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('Layer03Header', 'Layer03Meisai', 'resultCode'));
    }

    /**
     * 現在のDB日時（yyyy/MM/dd HH:mm:ss）の取得処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf460/getDatabaseTime で呼ばれる。
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getDatabaseTime()
    {
        $dao = new Thf460Dao($this);
        $databaseTime = $dao->selectDatabaseTime()->format(DateTimeUtility::DATE_TIME);
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('databaseTime'));
    }

    /**
     * 棚卸数入力によるワーク更新処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf460/updateWorkByTanaoroshiAmount で呼ばれる。
     */
    public function updateWorkByTanaoroshiAmount()
    {
        $this->logger->debug('Thf460Controller->updateWorkByTanaoroshiAmount：棚卸数入力によるワーク更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => ''];
        $dao = new Thf460Dao($this);
        try {
            //ワーク更新処理
            $result = $dao->updateWorkByTanaoroshiAmount($requestData);
        } catch (AspitDatabaseException $e) {
            $result = [
                'resultCode'        => $e->getCode(),
                'resultMessage'     => $e->getMessage(),
                'zaikoAmountBefore' => '',
                'necessaryAmount'   => '',
                'hacchuAmount'      => '',
                'hacchuKingaku'     => '',
            ];
            $this->logger->error('Thf460Controller->updateWorkByTanaoroshiAmount：ワーク更新処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf460/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('明細更新処理');
        $this->logger->debug('Thf460Controller->update：明細更新処理：' . var_export($this->request->getData(), TRUE));
        //画面は「update_view04.ctp」指定
        $this->viewBuilder()->setTemplate('update_view04');

        //・変数初期化処理
        $requestData = $this->request->getData();
        $createDateTime = $requestData['createDateTime'];
        $tenpoCode = $requestData['tenpoCode'];
        $bumonCode = $requestData['bumonCode'];
        $allBumon = boolval($requestData['allBumon']);
        $recordTotal = $requestData['recordTotal'];
        $dao = new Thf460Dao($this);

        try {
            //既存（thf020など）互換で発注想定日を取得
            $hacchuDate = $dao->selectHacchuSouteiDate();

            if ($requestData['inputWay'] === '0') {
                //[WH_売上予測発注_入力更新]ワークデータ更新
                $this->logger->debug('Thf460Controller->update：[WH_売上予測発注_入力更新]ワークデータ更新');
                $dao->updateWorkByMeisaiData($requestData['createDateTime'], $requestData);
            }

            //・棚卸データを更新する
            $updateTanaoroshiCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->updateTanaoroshiByWork($createDateTime, $this->getLogonUserId(), $updateDateTime);
            }, $dao->getConnectionNo());

            //・日付跨ぎチェックを行う
            if (!$dao->checkDateOver($createDateTime)) {
                $resultCode = CODE_FOOD_HACCHU_DATE_OVER;
                if ($updateTanaoroshiCount > 0) {
                    $resultMessage = "日付を跨いでの発注入力はできません。\n検索からやり直してください。\n※棚卸数の入力データは更新されています。（{$updateTanaoroshiCount} / {$recordTotal}）";
                } else {
                    $resultMessage = $this->getMessage(CODE_FOOD_HACCHU_DATE_OVER);
                }
                $this->set(compact('resultCode', 'resultMessage'));
                return;
            }

            //・発注数の更新対象データを取得する
            $updateRecordList = $dao->selectUpdateRecordList($createDateTime);
            if (!$updateRecordList) {
                $resultCode = CODE_UPDATE_NO_RECORD;
                if ($updateTanaoroshiCount > 0) {
                    $resultMessage = "{$updateTanaoroshiCount} / {$recordTotal} 件の棚卸数データを確かに更新しました。（発注数の更新対象のデータはありませんでした。）";
                } else {
                    $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
                }
                $this->set(compact('resultCode', 'resultMessage'));
                return;
            }

            /*-----------------------------------------------------------------
             * 配送パターン単位に締時間チェック等行い、チェックOKの場合発注データを更新。
             * チェックNGの場合はエラー情報をためておく。
             * ※$errorListOfNotExistShimeTimeはデータが入ることが無くなった。
             */
            $errorListOfNotExistShimeTime = [];
            $errorListOfShimeTimeTimeOver = [];
            $errorListOfExistShimeFinished = [];
            $errorListOfExistUpdatedOther = [];
            $errorListOfUpdateHacchu = [];
            $updateHacchuCount = 0;
            foreach ($updateRecordList as $updateRecord) {
                $updateDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);

                //・対象配送パターンの発注締時間を取得する
                $hacchuShimeTime = $dao->selectHacchuShimeTime($this->createHacchuShimeTimeCriteria($updateRecord, $tenpoCode, $hacchuDate));
                $updateRecord['締時間'] = $hacchuShimeTime;

                if ($hacchuShimeTime) {
                    //・締時間跨ぎチェックを行う
                    if (!$dao->checkShimeTimeOver($hacchuShimeTime, $createDateTime, $updateDateTime)) {
                        $errorListOfShimeTimeTimeOver[] = $updateRecord;
                        continue;
                    }
                }

                //・食材単位の締済みチェックを行う
                if ($dao->selectExistShimeFinished($tenpoCode, $allBumon, $bumonCode, $updateRecord['仕入先CD'], $updateRecord['配送部門CD'], $updateRecord['配送パターンCD'], $updateRecord['納品日'], $createDateTime)) {
                    $errorListOfExistShimeFinished[] = $updateRecord;
                    continue;
                }

                //・他ユーザ更新チェックを行う
                if ($dao->selectExistUpdatedOther($tenpoCode, $allBumon, $bumonCode, $updateRecord['仕入先CD'], $updateRecord['配送部門CD'], $updateRecord['配送パターンCD'], $updateRecord['納品日'], $createDateTime)) {
                    $errorListOfExistUpdatedOther[] = $updateRecord;
                    continue;
                }

                //・H_発注Fへ登録更新する
                try {
                    $tempCount = $this->transaction(function () use ($dao, $createDateTime, $updateRecord, $updateDateTime) {
                        return $dao->updateHacchuByWork($createDateTime, $updateRecord, $this->getLogonUserId(), $updateDateTime);
                    }, $dao->getConnectionNo());
                    $updateHacchuCount += $tempCount;
                } catch (AspitException $e) {
                    $this->logger->error('Thf460Controller->update：レコード更新失敗：' . $updateRecord . '：' . strval($e));
                    $errorListOfUpdateHacchu[] = $updateRecord;
                    continue;
                }
            }
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $updateMessageList = [];
            if ($updateTanaoroshiCount > 0) {
                $updateMessageList[] = "{$updateTanaoroshiCount} / {$recordTotal} 件の棚卸数データを確かに更新しました。";
            }
            $updateMessageList[] = "{$updateHacchuCount} / {$recordTotal} 件の発注データを確かに更新しました。";
            //結果返却
            $this->set(compact('resultCode', 'updateMessageList',
                'errorListOfNotExistShimeTime',
                'errorListOfShimeTimeTimeOver',
                'errorListOfExistShimeFinished',
                'errorListOfExistUpdatedOther',
                'errorListOfUpdateHacchu'));
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $this->getMessage($resultCode);
            $this->logger->error('Thf460Controller->update：更新失敗：' . strval($e));
            //結果返却
            $this->set(compact('resultCode', 'resultMessage'));
        }
    }

    /**
     * 発注締時間の抽出条件の作成処理。
     *
     * @param array  $updateRecord 更新対象指定用のパラメータ
     * @param string $tenpoCode    店舗CD
     * @param string $hacchuDate   発注想定日
     * @return HacchuShimeTimeCriteria 発注締時間の抽出条件
     */
    private function createHacchuShimeTimeCriteria(array $updateRecord, string $tenpoCode, string $hacchuDate): HacchuShimeTimeCriteria
    {
        $hacchuShimeTimeCriteria = new HacchuShimeTimeCriteria();
        if ($updateRecord['仕入先CD'] > 0) {
            $hacchuShimeTimeCriteria->setDeliveryType(DeliveryType::SHIIRESAKI);
        } else {
            $hacchuShimeTimeCriteria->setDeliveryType(DeliveryType::DELIVERY_BUMON);
        }
        $hacchuShimeTimeCriteria->setTenpoCode($tenpoCode);
        $hacchuShimeTimeCriteria->setDeliveryPatternCode($updateRecord['配送パターンCD']);
        $hacchuShimeTimeCriteria->setHacchuDate($hacchuDate);
        $hacchuShimeTimeCriteria->setShiiresakiCode($updateRecord['仕入先CD']);
        $hacchuShimeTimeCriteria->setEigyoshoCode($updateRecord['営業所CD']);
        $hacchuShimeTimeCriteria->setDeliveryBumonCode($updateRecord['配送部門CD']);
        return $hacchuShimeTimeCriteria;
    }

    //↓以下の３つは各画面で個別に実装する事。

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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・発注想定日を基点日とする
            $thf460dao = new Thf460Dao($this);
            $this->baseDate = $thf460dao->selectHacchuSouteiDate();
        }
        return $this->baseDate;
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
        if ($this->isTablet()) {
            $this->viewTheme = 'Tablet';
        }
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }
}
