<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\Food\Shiire\ShiireDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxChikuDao;
use App\Controller\Food\Api\Dao\SelectboxGyotaiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitShiireController;
use App\Controller\Food\Shiire\Dao\Tsf030Dao;
use App\Controller\Food\Shiire\Item\Tsf030Define;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「未検品一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/shiire/tsf030/ と対応。
 *
 * @category Controller
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジック追加 by 村井
 * @version  Rev 20.1.20  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version  Rev 21.1.22  No.181 在庫締と在庫操作のタイミング重複時の不正データ生成回避対応（s-1078） by 鈴木
 */
class Tsf030Controller extends BaseAspitShiireController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '21.1.22';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 15;
    /** 検索結果表示件数上限値 */
    const MEISAI_MAX_COUNT = 1000;
    /** 伝票リストの検品処理の上限 */
    const DENPYO_LIST_LIMIT_BYTE = 4000;
    /** 伝票リストの検品処理の上限を超えた際のエラーコード */
    const CODE_TSF030_ERROR_OVERFLOW = 9999;
    /** 同店舗でデータ出力処理実行中の際のエラーコード */
    const CODE_TSF030_ERROR_DUPLICATE_DOWNLOAD = 9998;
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
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf030/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tsf030Controller->index：検索条件画面初期表示');
        //アクションログ出力
        $this->logger->action('Tsf030Controller->index：未検品一覧画面表示');
        $this->logger->action('  企業CD    ：' . $this->getWorkComCode());
        $this->logger->action('  店舗CD    ：' . $this->getWorkBrcCode());

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(18003, 0);

            if ($this->isAspit()) {
                $minYear = DateTimeUtility::MIN_YEAR;
                $maxYear = DateTimeUtility::MAX_YEAR;
            } else {
                $minYear = date_create('-1 year')->format('Y');
                $maxYear = date_create('+1 year')->format('Y');
            }

            //・変数初期化処理
            $today = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $searchFormData = [
                'pageLimit'               => self::PAGE_LIMIT_DEFAULT,
                'shukkaFixed'             => ExistsFilter::EXISTS,
                'denpyoKubun'             => ExistsFilter::ALL,
                'shiireDate'              => $today,
                'includingBefore'         => '1',
                'denpyoNoMethod'          => CodeMethod::VALUE,
                'hacchuNouhinNoMethod'    => CodeMethod::VALUE,
                'hacchuNouhinNo'          => '',
                'masterTankaDifference'   => ExistsFilter::ALL,
                'existsSummary'           => ExistsFilter::ALL,
                'existsRemarks'           => ExistsFilter::ALL,
                'remarksMethod'           => NameMethod::FUZZY_SEARCH,
                'hacchuDifference'        => ExistsFilter::ALL,
                'displayMethod'           => Tsf030Define::DISPLAY_METHOD_NORMAL,
                'amountDisplay'           => Tsf030Define::AMOUNT_DISPLAY_TANKA,
                'display_taxIncluded'     => '0',
                'display_uchizeiIncluded' => '1',
                'display_taxExcluded'     => '0',
            ];

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];

            //-->業態リストの存在チェック
            $dao = new SelectboxGyotaiDao($this);
            if (!$dao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '業態'));
                return;
            }
            //-->地区リストの存在チェック
            $dao = new SelectboxChikuDao($this);
            if (!$dao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '地区'));
                return;
            }
            //-->店舗リストの存在チェック
            $dao = new SelectboxTenpoDao($this);
            if (!$dao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //-->仕入先リストの存在チェック
            $dao = new SelectboxShiiresakiDao($this);
            if (!$dao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
                return;
            }

            $dao = new Tsf030Dao($this);
            //・設定リストの取得
            $settingList = $dao->selectSettingList();
            if ($settingList['ソフメリ使用フラグ']) {
                // ソフメリ使用の場合は表示方法の初期値を設定
                $searchFormData['displayMethod'] = Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tsf030', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_CHECK_ALL', 'tsf030', 'updateCheckAll');
            $this->addJsUrlParameter('URL_GET_DENPYO_EXISTS', 'tsf030', 'getDenpyoExists');
            $this->addJsUrlParameter('URL_UPDATE_KENPIN', 'tsf030', 'updateKenpin');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'tsf030', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tsf030', 'waitDownload');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tsf030', 'loadMeisaiForAppend');
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('MEISAI_MAX_COUNT', self::MEISAI_MAX_COUNT);
            $this->addJsNumberParameter('CODE_TSF030_ERROR_DUPLICATE_DOWNLOAD', self::CODE_TSF030_ERROR_DUPLICATE_DOWNLOAD);
            $this->addJsNumberParameter('AUTO_SEARCH_FLAG', $settingList['自動検索フラグ'] ? '1' : '0');
            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'settingList', 'minYear', 'maxYear'));
        } catch (AspitException $e) {
            $this->logger->error('Tsf030Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf030/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tsf030Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'             => '',
            'page'                       => '1',
            'limit'                      => '',
            'includingBefore'            => '0',
            'denpyoNoMethod'             => null,
            'denpyoNoFrom'               => null,
            'denpyoNoTo'                 => null,
            'gyotai'                     => null,
            'chiku'                      => null,
            'shiiresaki'                 => null,
            'shiiresakiDeliveryPattern'  => null,
            'hacchuNouhinNoMethod'       => null,
            'existsSummary'              => ExistsFilter::ALL,
            'existsRemarks'              => ExistsFilter::ALL,
            'remarksMethod'              => null,
            'displayMethod'              => Tsf030Define::DISPLAY_METHOD_NORMAL,
            'display_taxIncluded'        => null,
            'display_uchizeiIncluded'    => null,
            'display_taxExcluded'        => null,
            'fcmode'                     => $this->getFCMode(),
            'tenpoKubun'                 => $this->getTenpoKubun(),
            'baseDate'                   => $this->getBaseDate(),
            'isanDenpyoNoCSV'            => null,
            'denpyoTotalKingaku_changed' => null,
        ];
        // 店舗ログオン時
        if ($this->isTenpo()) {
            $requestData['tenpo'] = $this->getWorkBrcCode();
        }
        $dao = new Tsf030Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            //・設定リストの取得
            $settingList = $dao->selectSettingList();

            if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_NORMAL) {
                // ソフメリ不使用時
                if ($createDateTime === '') {
                    $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                    $requestData['createDateTime'] = $createDateTime;

                    //アクションログ出力
                    $this->logger->action('Tsf030Controller->loadMeisai：検索処理開始');
                    $this->logger->action('  出荷確定     ：' . Tsf030Define::getShukkaFixedOptions()[$requestData['shukkaFixed']]);
                    $this->logger->action('  伝票区分     ：' . Tsf030Define::getDenpyoKubunOptions()[$requestData['denpyoKubun']]);
                    $this->logger->action('  仕入年月日   ：' . $requestData['shiireDate'] . ($requestData['includingBefore'] === '1' ? ' 以前を含む' : ''));
                    $this->logger->action('  店舗CD       ：' . $requestData['tenpo']);
                    $this->logger->action('  仕入先CD     ：' . $requestData['shiiresaki']);
                    $this->logger->action('  部門CD       ：' . $requestData['bumon']);
                    $this->logger->action('  配送ﾊﾟﾀｰﾝCD  ：' . $requestData['shiiresakiDeliveryPattern']);
                    $this->logger->action('  伝票番号     ：' . $requestData['denpyoNoFrom'] . ' - ' . $requestData['denpyoNoTo']);
                    $this->logger->action('  摘要         ：' . Tsf030Define::getExistsFilterShort()[$requestData['existsSummary']]);
                    $this->logger->action('  備考         ：' . Tsf030Define::getExistsFilterShort()[$requestData['existsRemarks']]);
                    $this->logger->action('  発注差異         ：' . Tsf030Define::getExistsFilterShort()[$requestData['hacchuDifference']]);

                    //・ワークデータを登録
                    $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧]ワークデータ登録");
                    $rowCount = $dao->insertWorkTable_normal($createDateTime, $requestData);

                    //アクションログ出力
                    $this->logger->action('Tsf030Controller->loadMeisai：検索処理終了 [' . $rowCount . '件]');

                    //・初回は１ページ目を表示（仕入伝票からの確定処理の場合ページは維持）
                    $pagingData->limit = $requestData['limit'] ? (int)$requestData['limit'] : (int)$requestData['pageLimit'];
                    $pagingData->page = (int)$requestData['page'];
                } else {
                    //・ワークデータ更新
                    $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧]ワークデータ更新");
                    $dao->updateWorkByRequestData_normal($createDateTime, $requestData);

                    //・指定ページへのページネーション
                    $pagingData->limit = (int)$requestData['limit'];
                    $pagingData->page = (int)$requestData['page'];
                }

                // ワークデータのレコードを取得
                $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧]ワークデータのレコードを取得");
                $pagingData = $dao->selectSearchMeisai_normal($createDateTime, $pagingData);
                if ($pagingData->total === 0) {
                    $resultCode = CODE_NO_RECORD;
                } else {

                    //表示対象が無い場合、1ページ目に移動し再取得（仕入伝票からの確定処理時に発生）
                    if (count($pagingData->data) === 0) {
                        $pagingData->page = 1;
                        $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧]ワークデータのレコードを再取得");
                        $pagingData = $dao->selectSearchMeisai_normal($createDateTime, $pagingData);
                    }

                    $resultCode = CODE_SUCCESSFUL;
                    // 合計金額の取得
                    $denpyoTotalData = $dao->selectTotalKingaku_normal($createDateTime);
                }
            } else {
                // ソフメリ使用時
                if ($createDateTime === '') {
                    $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                    $requestData['createDateTime'] = $createDateTime;

                    //アクションログ出力
                    $this->logger->action('Tsf030Controller->loadMeisai：検索処理開始');
                    $this->logger->action('  出荷確定     ：' . Tsf030Define::getShukkaFixedOptions()[$requestData['shukkaFixed']]);
                    $this->logger->action('  伝票区分     ：' . Tsf030Define::getDenpyoKubunOptions()[$requestData['denpyoKubun']]);
                    $this->logger->action('  仕入年月日   ：' . $requestData['shiireDate'] . ($requestData['includingBefore'] === '1' ? ' 以前を含む' : ''));
                    $this->logger->action('  店舗CD       ：' . $requestData['tenpo']);
                    $this->logger->action('  仕入先CD     ：' . $requestData['shiiresaki']);
                    $this->logger->action('  部門CD       ：' . $requestData['bumon']);
                    $this->logger->action('  配送ﾊﾟﾀｰﾝCD  ：' . $requestData['shiiresakiDeliveryPattern']);
                    $this->logger->action('  伝票番号     ：' . $requestData['denpyoNoFrom'] . ' - ' . $requestData['denpyoNoTo']);
                    $this->logger->action('  摘要         ：' . Tsf030Define::getExistsFilterShort()[$requestData['existsSummary']]);
                    $this->logger->action('  備考         ：' . Tsf030Define::getExistsFilterShort()[$requestData['existsRemarks']]);
                    $this->logger->action('  発注差異     ：' . Tsf030Define::getExistsFilterShort()[$requestData['hacchuDifference']]);

                    //・ワークデータを登録
                    $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧_ｻﾌﾞ]ワークデータ登録");
                    $rowCount = $dao->insertWorkTable_useSoftMerit($createDateTime, $requestData);
                    // 違算発生時、入力値をワークに反映
                    if ($this->notEmpty($requestData['isanDenpyoNoCSV'])) {
                        $dao->updateWorkByUnregisteredRequestData_meisai($createDateTime, $requestData);
                    }

                    //アクションログ出力
                    $this->logger->action('Tsf030Controller->loadMeisai：検索処理終了 [' . $rowCount . '件]');

                    //・初回は１ページ目を表示（仕入伝票からの確定処理の場合ページは維持）
                    $pagingData->limit = $requestData['limit'] ? (int)$requestData['limit'] : (int)$requestData['pageLimit'];
                    $pagingData->page = (int)$requestData['page'];
                    $requestData['denpyoTotalKingaku_changed'] = '';
                } else {
                    //・ワークデータ更新
                    $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧_ｻﾌﾞ]ワークデータ更新");
                    if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO) {
                        $dao->updateWorkByRequestData_hacchuNouhinNo($createDateTime, $requestData);
                    } else {
                        $dao->updateWorkByRequestData_meisai($createDateTime, $requestData);
                    }
                    //・指定ページへのページネーション
                    $pagingData->limit = (int)$requestData['limit'];
                    $pagingData->page = (int)$requestData['page'];
                }

                // ワークデータのレコードを取得
                $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧_ｻﾌﾞ]ワークデータのレコードを取得");
                if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO) {
                    $pagingData = $dao->selectSearchMeisai_hacchuNouhinNo($createDateTime, $pagingData);
                } else {
                    $pagingData = $dao->selectSearchMeisai_meisai($createDateTime, $pagingData);
                    $provideTimeList = $dao->selectProvideTimeList();
                }
                if ($pagingData->total === 0) {
                    $resultCode = CODE_NO_RECORD;
                } else {

                    //表示対象が無い場合、1ページ目に移動し再取得（仕入伝票からの確定処理時に発生）
                    if (count($pagingData->data) === 0) {
                        $pagingData->page = 1;
                        $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧_ｻﾌﾞ]ワークデータのレコードを取得");
                        if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO) {
                            $pagingData = $dao->selectSearchMeisai_hacchuNouhinNo($createDateTime, $pagingData);
                        } else {
                            $pagingData = $dao->selectSearchMeisai_meisai($createDateTime, $pagingData);
                        }
                    }

                    $resultCode = CODE_SUCCESSFUL;
                    if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_MEISAI) {
                        // 明細ヘッダーを計算
                        $summaryData = $dao->selectSearchSummary_meisai($createDateTime, $pagingData);
                    }
                    // 合計金額の取得
                    $denpyoTotalData = $dao->selectTotalKingaku_softMerit($createDateTime);
                    $requestData['denpyoTotalKingaku_changed'] = ($requestData['denpyoTotalKingaku_changed'] === '') ? $denpyoTotalData['伝票合計金額_内税込'] : $requestData['denpyoTotalKingaku_changed'];
                }
            }

            //表示中伝票以外で検品対象があるかどうか
            if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_NORMAL) {
                $requestData['existCheck'] = $dao->selectExistCheck_normal($createDateTime, $pagingData);
            } else {
                $requestData['existCheck'] = $dao->selectExistCheck_useSoftMerit($createDateTime, $pagingData);
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsf030Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        } catch (AspitRecordLimitOverException $e) {
            $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
        }

        if ($requestData['displayMethod'] !== Tsf030Define::DISPLAY_METHOD_NORMAL) {
            // ソフメリ使用時は専用のテンプレートを使用　
            $this->viewBuilder()->setTemplate('load_meisai_soft_merit');
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'summaryData', 'denpyoTotalData', 'settingList', 'provideTimeList', 'tenpoFCKubunList'));
        $this->set('isTenpo', $this->isTenpo());
    }

    /**
     * 未検品一覧明細画面追加HTML読み込み処理（スマートフォン用）。
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf030/loadMeisaiForAppend で呼ばれる。
     */
    public function loadMeisaiForAppend()
    {
        $this->logger->operation('未検品一覧明細画面追加HTML読み込み処理');
        $this->logger->debug('Tsf030Controller->loadMeisaiForAppend：未検品一覧明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
            'useSoftMerit'   => ''
        ];
        $dao = new Tsf030Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧]ワークデータのレコードを取得");
            // ワークデータのレコードを取得
            $pagingData = $dao->selectSearchMeisai_normal($createDateTime, $pagingData);

            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsf030Controller->loadMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'summaryData', 'denpyoTotalData', 'provideTimeList', 'tenpoFCKubunList'));
        $this->set('isTenpo', $this->isTenpo());
    }

    /**
     * 選択フラグの全選択・全選択解除承認処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf030/updateCheckAll で呼ばれる。
     */
    public function updateCheckAll()
    {
        $this->logger->operation('選択フラグ更新処理');
        $this->logger->debug('tsf030Controller->updateCheckAll：選択フラグ更新処理' . var_export($this->request->getData(), TRUE));
        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new tsf030Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $checked = $requestData['checked'];

        //・更新処理
        try {
            if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_NORMAL) {
                //・ワークデータ更新
                $this->logger->debug("tsf030Controller->updateCheckAll：[WTS_未検品一覧]ワークデータ更新");
                $kenpinCount = $dao->updateWorkCheck_normal($createDateTime, $checked === '1');
            } else {
                //・ワークデータ更新
                $this->logger->debug("tsf030Controller->updateCheckAll：[WTS_未検品一覧_ｻﾌﾞ]ワークデータ更新");
                $kenpinCount = $dao->updateWorkCheck_useSoftMerit($createDateTime, $checked === '1');
                if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO) {
                    //件数取得：グループされた結果を取得
                    $kenpinCount = $dao->selectWorkCheck_useSoftMerit($createDateTime);
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('tsf030Controller->updateCheckAll：選択フラグ更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'kenpinCount'));
    }

    /**
     * 伝票検索処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf040/getDenpyoExists で呼ばれる。
     */
    public function getDenpyoExists()
    {
        $requestData = $this->request->getData();
        $requestData += [
            'kigyo' => $this->getWorkComCode(),
            'tenpo' => '',
        ];
        // 店舗ログオン時
        if ($this->isTenpo()) {
            $requestData['tenpo'] = $this->getWorkBrcCode();
        }

        $dao = new Tsf030Dao($this);
        try {
            $result = $dao->selectExistDenpyo($requestData['kigyo'], $requestData['tenpo'], $requestData['denpyoNo']);
            if ($result) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 検品処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf030/updateKenpin で呼ばれる。
     */
    public function updateKenpin()
    {
        $this->logger->operation('検品処理');
        $this->logger->debug('Tsf030Controller->updateKenpin：検品処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tsf030Dao($this);
        $shiireDao = new ShiireDao($this);
        $createDateTime = $requestData['createDateTime'];
        $isanDenpyoList = [];

        try {
            if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_NORMAL) {
                //・ワークデータ更新
                $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧]ワークデータ更新");
                // 検品チェックをワークテーブルに登録
                $dao->updateWorkByRequestData_normal($createDateTime, $requestData);
                // 検品対象の伝票番号リストを抽出
                $targetDenpyoList = $dao->selectTargetDenpyoList($createDateTime);
                $targetDenpyoListCSV = implode(',', $targetDenpyoList);
                if (strlen($targetDenpyoListCSV) > self::DENPYO_LIST_LIMIT_BYTE) {
                    throw new AspitException('', self::CODE_TSF030_ERROR_OVERFLOW);
                }

                // 違算ワーク作成処理
                $dao->insertIsanCheckTargetDenpyo($createDateTime, $targetDenpyoList);

                // 在庫締処理の最新状況を取得（トランザクション前）
                $aspitSession = $this->getAspitSession();
                $zaikoShimeStatus_PreTransaction = $shiireDao->selectZaikoShimeStatus($aspitSession->workComCode());
                if ($zaikoShimeStatus_PreTransaction['処理ｽﾃｰﾀｽ'] === '1') {
                    throw new AspitDatabaseException('在庫締処理中のため検品処理を行えませんでした。時間をおいて再度実行してください。', CODE_UPDATE_FAILED);
                }

                $this->transaction(function () use ($dao, $shiireDao, $aspitSession, $createDateTime, $targetDenpyoList, $zaikoShimeStatus_PreTransaction) {
                    // 検品処理
                    $dao->executePSCheckInventoryProcessing($targetDenpyoList);

                    // 違算ストアド呼び出し
                    $dao->executePWIsanCheckMultipleDenpyo($createDateTime);

                    // 在庫締処理の最新状況を取得（コミット前）
                    $zaikoShimeStatus_PreCommit = $shiireDao->selectZaikoShimeStatus($aspitSession->workComCode());
                    if (($zaikoShimeStatus_PreTransaction['締年月'] !== $zaikoShimeStatus_PreCommit['締年月']) || ($zaikoShimeStatus_PreTransaction['処理ｽﾃｰﾀｽ'] !== $zaikoShimeStatus_PreCommit['処理ｽﾃｰﾀｽ'])) {
                        throw new AspitDatabaseException('在庫締処理中のため検品処理を行えませんでした。時間をおいて再度実行してください。', CODE_UPDATE_FAILED);
                    }

                }, $dao->getConnectionNo());

            } else {
                //・ワークデータ更新
                $this->logger->debug("Tsf030Controller->loadMeisai：[WTS_未検品一覧_ｻﾌﾞ]ワークデータ更新");
                // 検品チェック、入力情報をワークテーブルに登録
                if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO) {
                    $dao->updateWorkByRequestData_hacchuNouhinNo($createDateTime, $requestData);
                } else {
                    $dao->updateWorkByRequestData_meisai($createDateTime, $requestData);
                }
                // 伝票単位での検品指定フラグ更新
                $dao->updateWorkKenpinFlagHF_useSoftMerit($createDateTime);
                if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_MEISAI) {
                    // 違算発生している伝票リストを抽出
                    $isanDenpyoList = $dao->selectIsanDenpyoList_useSoftMerit($createDateTime);
                }
                // 検品対象の伝票番号リストを抽出
                $targetDenpyoList = $dao->selectTargetDenpyoList_useSoftMerit($createDateTime, $isanDenpyoList);
                $targetDenpyoListCSV = implode(',', $targetDenpyoList);

                if (strlen($targetDenpyoListCSV) > self::DENPYO_LIST_LIMIT_BYTE) {
                    // 検品処理の上限を超えた場合
                    throw new AspitException('', self::CODE_TSF030_ERROR_OVERFLOW);
                }

                if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_MEISAI) {
                    // 金額、消費税計算共通処理の呼び出し
                    $dao->insertHFDataForProcedure($createDateTime, $targetDenpyoList);
                    $dao->insertMFDataForProcedure($createDateTime);
                    $dao->executePWTaxCalculateDenpyo($createDateTime);
                    if ($dao->selectExistsIsNullOutTenpoDenpyoSummaryKingaku($createDateTime)) {
                        throw new AspitDatabaseException('店舗伝票合計金額が正しくないため登録できません', CODE_COMMAND_ERROR);
                    };
                }

                if ($this->notEmpty($targetDenpyoList)) {
                    // 違算ワーク作成処理
                    $dao->insertIsanCheckTargetDenpyo($createDateTime, $targetDenpyoList);
                }

                // 在庫締処理の最新状況を取得（トランザクション前）
                $aspitSession = $this->getAspitSession();
                $zaikoShimeStatus_PreTransaction = $shiireDao->selectZaikoShimeStatus($aspitSession->workComCode());
                if ($zaikoShimeStatus_PreTransaction['処理ｽﾃｰﾀｽ'] === '1') {
                    throw new AspitDatabaseException('在庫締処理中のため検品処理を行えませんでした。時間をおいて再度実行してください。', CODE_UPDATE_FAILED);
                }

                $this->transaction(function () use ($dao, $shiireDao, $aspitSession, $createDateTime, $requestData, $isanDenpyoList, $targetDenpyoList, $zaikoShimeStatus_PreTransaction) {
                    // 入出荷予定伝票の更新
                    if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO) {
                        $dao->updateNyuShukkaYoteiDenpyo_hacchuNouhinN($createDateTime);
                    } else {
                        $dao->updateNyuShukkaYoteiDenpyo_meisai($createDateTime, $requestData, $isanDenpyoList);
                    }
                    if ($this->notEmpty($targetDenpyoList)) {
                        // 検品処理を実行
                        $dao->executePSCheckInventoryProcessing($targetDenpyoList);
                    }

                    // 違算ストアド呼び出し
                    $dao->executePWIsanCheckMultipleDenpyo($createDateTime);

                    // 在庫締処理の最新状況を取得（コミット前）
                    $zaikoShimeStatus_PreCommit = $shiireDao->selectZaikoShimeStatus($aspitSession->workComCode());
                    if (($zaikoShimeStatus_PreTransaction['締年月'] !== $zaikoShimeStatus_PreCommit['締年月']) || ($zaikoShimeStatus_PreTransaction['処理ｽﾃｰﾀｽ'] !== $zaikoShimeStatus_PreCommit['処理ｽﾃｰﾀｽ'])) {
                        throw new AspitDatabaseException('在庫締処理中のため検品処理を行えませんでした。時間をおいて再度実行してください。', CODE_UPDATE_FAILED);
                    }

                }, $dao->getConnectionNo());
            }

            $this->logger->debug('Tsf030Controller->updateKenpin：検品処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            if ($e->getCode() === self::CODE_TSF030_ERROR_OVERFLOW) {
                $this->logger->error('Tsf030Controller->updateKenpin：伝票処理件数オーバー', $e);
                $resultCode = $e->getCode();
                $resultMessage = "処理対象件数が多すぎます。\n条件を絞り込んで対象件数を減らして処理を行ってください。";
            } else {
                $this->logger->error('Tsf030Controller->updateKenpin：検品処理エラー', $e);
                $resultCode = $e->getCode();
                if ($resultCode === CODE_COMMAND_ERROR) {
                    $resultMessage = getAspitMessage(CODE_COMMAND_ERROR);
                } else {
                    $resultMessage = $e->getMessage();
                }
            }
        }

        //・JSON形式で結果返却
        $isanDenpyoList = $this->convertIsanListJSON($isanDenpyoList);
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'isanDenpyoList'));
    }

    /**
     * 違算リストをJSON対応形式に変換
     *
     * @param array $data 違算リスト（日本語Key）
     * @return array  違算リスト（英語Key）
     */
    private function convertIsanListJSON(array $data): array
    {
        $result = [];
        foreach ($data as $row) {
            $item = [];
            $item['hacchuNouhinNo'] = $row['発注書兼納品書番号'] !== '0' ? $row['発注書兼納品書番号'] : '';
            $item['denpyoNo'] = $row['伝票番号'];
            $result[] = $item;
        }
        return $result;
    }

    /**
     * データ出力処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf030/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('データ出力処理');
        $this->logger->debug('Tsf030Controller->kickExeDownload：データ出力処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $shoriId = '';
        $batchId = '';
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
        $dao = new Tsf030Dao($this);
        try {
            $settingList = $dao->selectSettingList();
            // ダウンロード処理中のものがあるか確認
            if ($dao->selectExistProcessingDownload($settingList['パターンCD'], $this->getWorkBrcCode())) {
                // 同店舗でデータ出力処理実行中
                $this->logger->error('Tsf030Controller->kickExeDownload：データ出力処理エラー');
                $resultCode = self::CODE_TSF030_ERROR_DUPLICATE_DOWNLOAD;
                $resultMessage = "同店舗でデータ出力処理が行われています。\n時間をおいて処理を実行して下さい。";
            } else {
                //・トランザクション処理
                $shoriId = $this->transaction(function () use ($dao, $createDateTime) {
                    //・ダウンロードログの登録
                    return $dao->insertDownloadLogTables($createDateTime);
                }, $dao->getConnectionNo());

                //・データ出力バッチを起動
                $command = AspitPath::getPathOfBatchDotNet() . DS . 'TSP180' . DS . 'TSP180.exe 4 ' . $shoriId;
                $this->logger->debug('Tsf030Controller->kickExeDownload：バッチ起動：' . $command);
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
                $resultMessage = '';
            }
        } catch (AspitException $e) {
            $this->logger->error('Tsf030Controller->kickExeDownload：データ出力処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'createDateTime'));
    }

    /**
     * データ出力処理の進捗状況を確認
     *
     * URL:/ASPIT_BASE/food/shiire/tsf030/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tsf030Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tsf030Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);

        try {
            switch ($batchStatus['resultCode']) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectDownloadStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsf030Controller->waitDownload：ダウンロード待ち合わせ処理エラー', $e);
            $status = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('batchId', 'shoriId', 'status'));
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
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
