<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfg20Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;


/**
 * 「店舗価格マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfg20/ と対応。
 *
 *
 * @category Controller
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 * @version  Rev 24.12.25  help-13032 店舗価格マスタ複写のタイムアウト, help-13047 店舗価格マスタ検索エラー by 中間
 * @version  Rev 25.3.5  help-13400 伝票訂正ができない by 中間
 * @version  Rev 25.4.4  help-13615 （調査依頼）店舗価格マスタのタイムアウトエラー by 中間
 */
class Tmfg20Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.12.25';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果上限値。 */
    const SEARCH_RESULT_LIMIT = 1000;
    /** 設定区分。 */
    const SETTING_KBN_UP_RATE  = 'UP率(%)';
    const SETTING_KBN_UP_PRICE = 'UP額';
    const SETTING_KBN_KINGAKU  = '金額';
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    /** アップロード履歴表示件数　直近100件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 100;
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
        //タブレット対応不可
        $this->AspitAuth->disableTablet();
        //スマートフォン対応不可
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmfg20Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13083, 0);

            //・変数初期化処理
            $dao = new Tmfg20Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'tankaKubunFilter' => '1'];
            //-->企業リストの存在チェック
            if (!$dao->selectExistKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            //-->店舗リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }

            $minYear = date_create()->modify('-1 year')->format('Y');
            $maxYear = date_create()->modify('+2 year')->format('Y');

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfg20', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_INSERT', 'tmfg20', 'loadLayerInsert');
            $this->addJsUrlParameter('URL_LOAD_LAYER_INSERT_COPY', 'tmfg20', 'loadLayerInsertCopy');
            $this->addJsUrlParameter('URL_LOAD_INSERT_COPY_MEISAI', 'tmfg20', 'loadInsertCopyMeisai');
            $this->addJsUrlParameter('URL_INSERT_RECORD_COPY', 'tmfg20', 'insertRecordCopy');
            $this->addJsUrlParameter('URL_INSERT_RECORD', 'tmfg20', 'insertRecord');
            $this->addJsUrlParameter('URL_DELETE_RECORD', 'tmfg20', 'deleteRecord');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'tmfg20', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tmfg20', 'waitDownload');
            $this->addJsUrlParameter('URL_LOAD_UPLOAD_LAYER', 'tmfg20', 'loadUploadLayer');
            $this->addJsUrlParameter('URL_UPLOAD_FORM', 'tmfg20', 'uploadForm');
            $this->addJsUrlParameter('URL_WAIT_UPLOAD', 'tmfg20', 'waitUpload');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tmfg20', 'loadHistoryLayer');
            $this->addJsNumberParameter('SEARCH_RESULT_LIMIT', self::SEARCH_RESULT_LIMIT);
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);

            //・画面固有View変数の初期化
            $this->set(compact('pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfg20Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'           => '',
            'kensakuDisplay_daibunrui' => '0',
            'kensakuDisplay_shokuzai'  => '0',
            'handingEnd'               => '0',
            'fcmode'                   => $this->getFCMode(),
            'tenpoKubun'               => $this->getTenpoKubun(),
            'baseDate'                 => $this->getBaseDate(),
        ];
        $dao = new Tmfg20Dao($this);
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

            // PHP実行タイムアウトの防止設定
            // 大量データを扱うクエリ(クエリタイムアウト秒数:180秒)の実行時に、デフォルトの実行時間制限(180秒)では
            // 処理が完了せずPHPがタイムアウトする可能性があるため、制限時間を240秒に延長する。
            // この設定はこの後の処理にのみ適用され、php.iniの設定は変更されない。
            ini_set('max_execution_time', '240');

            //レコードを取得
            $this->logger->debug('Tmfg20Controller->loadMeisai：店舗価格設定明細を取得');
            // help-13615 （調査依頼）店舗価格マスタのタイムアウトエラー
            // ログオン企業CDがウオクニ様の場合の暫定対応
            if ($this->getAspitSession()->workComCode() === '7755') {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->deleteWorkShokuzaiData_UokuniOnly();
                $dao->insertWorkShokuzaiData_UokuniOnly($requestData, $updateDateTime);
                $pagingData = $dao->selectSearchMeisai_UokuniOnly($pagingData, $requestData, $updateDateTime);
            } else {
                $pagingData = $dao->selectSearchMeisai($pagingData, $requestData);
            }
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } elseif ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            } else {
                $resultCode = CODE_SUCCESSFUL;
                $pagingData->data = array_map(function ($data) {
                    //取得したデータを加工
                    //現情報
                    if ($data['現_UP率'] <> '.0000' && $data['現_UP額'] === '.0000') {
                        $data['現_設定区分'] = self::SETTING_KBN_UP_RATE;
                        $data['現_価格設定'] = ($data['現_UP率'] - 1) * 100 . '%';
                    } elseif ($data['現_UP率'] === '1.0000' && $data['現_UP額'] <> '.0000') {
                        $data['現_設定区分'] = self::SETTING_KBN_UP_PRICE;
                        $data['現_価格設定'] = $data['現_UP額'];
                    } elseif ($data['現_UP率'] === '.0000' || $data['現_UP額'] === '.0000') {
                        $data['現_設定区分'] = self::SETTING_KBN_KINGAKU;
                        $data['現_価格設定'] = $data['現_UP額'];
                    } else {
                        $data['現_設定区分'] = '';
                        $data['現_価格設定'] = '';
                    }
                    //新情報
                    if ($data['新_UP率'] <> '.0000' && $data['新_UP額'] === '.0000') {
                        $data['新_設定区分'] = self::SETTING_KBN_UP_RATE;
                        $data['新_価格設定'] = ($data['新_UP率'] - 1) * 100 . '%';
                    } elseif ($data['新_UP率'] === '1.0000' && $data['新_UP額'] <> '.0000') {
                        $data['新_設定区分'] = self::SETTING_KBN_UP_PRICE;
                        $data['新_価格設定'] = $data['新_UP額'];
                    } elseif ($data['新_UP率'] === '.0000' || $data['新_UP額'] === '.0000') {
                        $data['新_設定区分'] = self::SETTING_KBN_KINGAKU;
                        $data['新_価格設定'] = $data['新_UP額'];
                    } else {
                        $data['新_設定区分'] = '';
                        $data['新_価格設定'] = '';
                    }
                    return $data;
                }, $pagingData->data);
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg20Controller->loadMeisai：マスタ操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }


    /**
     * 店舗価格登録レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadLayerInsert で呼ばれる。
     */
    public function loadLayerInsert()
    {
        $this->logger->operation('店舗価格登録レイヤHTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadLayerInsert：店舗価格登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData();
        $requestData += [
            'baseDate' => $this->getBaseDate(),
        ];

        //・変数初期化処理
        $dao = new Tmfg20Dao($this);
        $settingList = [];

        try {
            //デフォルト値設定
            $requestData['shiiresakiCode'] = empty($requestData['shiiresakiCode']) ? '0' : $requestData['shiiresakiCode'];
            $requestData['fcOwnerCode'] = empty($requestData['fcOwnerCode']) ? '0' : $requestData['fcOwnerCode'];
            $requestData['tenpoCode'] = empty($requestData['tenpoCode']) ? '0' : $requestData['tenpoCode'];
            $requestData['daibunruiCode'] = empty($requestData['daibunruiCode']) ? '0' : $requestData['daibunruiCode'];
            $settingList = $dao->selectPriceSettingData($requestData);

            $settingList['hasOldSetting'] = !is_null($settingList['現_UP率']);
            $settingList['hasNewSetting'] = !is_null($settingList['新_UP率']);

            //該当レコードなしの場合
            $settingList += [
                '現_UP率'   => '.0000',
                '現_UP額'   => '.0000',
                '新_開始日' => '0000/00/00',
                '新_UP率'   => '.0000',
                '新_UP額'   => '.0000',
            ];
            //現情報
            if ($settingList['現_UP率'] <> '.0000' && $settingList['現_UP額'] === '.0000') {
                $settingList['旧_設定区分セレクト'] = 0;
                $settingList['旧_設定区分'] = self::SETTING_KBN_UP_RATE;
                $settingList['旧_価格設定'] = ($settingList['現_UP率'] - 1) * 100;
            } elseif ($settingList['現_UP率'] === '1.0000' && $settingList['現_UP額'] <> '.0000') {
                $settingList['旧_設定区分セレクト'] = 1;
                $settingList['旧_設定区分'] = self::SETTING_KBN_UP_PRICE;
                $settingList['旧_価格設定'] = $settingList['現_UP額'];
            } elseif ($settingList['現_UP率'] === '.0000' && $settingList['現_UP額'] <> '.0000') {
                $settingList['旧_設定区分セレクト'] = 2;
                $settingList['旧_設定区分'] = self::SETTING_KBN_KINGAKU;
                $settingList['旧_価格設定'] = $settingList['現_UP額'];
            } else {
                $settingList['旧_設定区分セレクト'] = 0;
                $settingList['旧_設定区分'] = '';
                $settingList['旧_価格設定'] = '';
            }
            //新情報
            if ($settingList['新_UP率'] <> '.0000' && $settingList['新_UP額'] === '.0000') {
                $settingList['新_設定区分セレクト'] = 0;
                $settingList['新_設定区分'] = self::SETTING_KBN_UP_RATE;
                $settingList['新_価格設定'] = ($settingList['新_UP率'] - 1) * 100;
            } elseif ($settingList['新_UP率'] === '1.0000' && $settingList['新_UP額'] <> '.0000') {
                $settingList['新_設定区分セレクト'] = 1;
                $settingList['新_設定区分'] = self::SETTING_KBN_UP_PRICE;
                $settingList['新_価格設定'] = $settingList['新_UP額'];
            } elseif ($settingList['新_UP率'] === '.0000' && $settingList['新_UP額'] <> '.0000') {
                $settingList['新_設定区分セレクト'] = 2;
                $settingList['新_設定区分'] = self::SETTING_KBN_KINGAKU;
                $settingList['新_価格設定'] = $settingList['新_UP額'];
            } else {
                $settingList['新_設定区分セレクト'] = 0;
                $settingList['新_設定区分'] = '';
                $settingList['新_価格設定'] = '';
            }
            $settingList['新_開始日'] = empty($settingList['新_開始日']) ? '' : date('Y/m/d', strtotime($settingList['新_開始日']));
            $settingList['minYear'] = date_create()->modify('-1 year')->format('Y');
            $settingList['maxYear'] = date_create()->modify('+2 year')->format('Y');
            $settingList['nengappi'] = date('Y/m/d');
            $resultCode = CODE_SUCCESSFUL;

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg20Controller->loadLayerInsert：店舗価格登録レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'settingList'));
    }

    /**
     * 複写登録レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadLayerInsertCopy で呼ばれる。
     */
    public function loadLayerInsertCopy()
    {
        $this->logger->operation('複写登録レイヤHTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadLayerInsertCopy：複写登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData();
        //・変数初期化処理
        $dao = new Tmfg20Dao($this);
        $settingList = [];
        $requestData += [
            'handingEnd' => '0',
            'baseDate'   => $this->getBaseDate(),
        ];

        try {
            //画面表示に必要な情報の取得
            if ($requestData['priceSettingTani'] < '3') {
                //価格設定単位：FC or FC+仕入先
                $settingList = $dao->selectSettingListCopy_fc($requestData);
            } else {
                //価格設定単位：店舗 or 店舗+仕入先
                $settingList = $dao->selectSettingListCopy_tenpo($requestData);
            }
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg20Controller->loadLayerInsertCopy：複写登録レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'settingList', 'requestData'));
    }

    /**
     * 複写登録明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadInsertCopyMeisai で呼ばれる。
     */
    public function loadInsertCopyMeisai()
    {
        $this->logger->operation('複写登録明細画面HTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisai：複写登録明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'handingEnd'     => '0',
            'baseDate'       => $this->getBaseDate(),
        ];
        $dao = new Tmfg20Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                // PHP実行タイムアウトの防止設定
                // 大量データを扱うクエリ(クエリタイムアウト秒数:180秒)の実行時に、デフォルトの実行時間制限(180秒)では
                // 処理が完了せずPHPがタイムアウトする可能性があるため、制限時間を240秒に延長する。
                // この設定はこの後の処理にのみ適用され、php.iniの設定は変更されない。
                ini_set('max_execution_time', '240');

                //・ワークデータを登録
                $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisai：[WM_店舗価格複写登録先選択]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimitCopy'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisai：[WM_店舗価格複写登録先選択]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisai：店舗価格設定件数を取得');
            //複写先の情報取得
            $pagingData = $dao->selectSearchMeisaiCopy($createDateTime, $pagingData);
            //複写先選択の有無を取得
            $requestData['existsSelected'] = $dao->selectExistCopyFlag($createDateTime, $pagingData);

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg20Controller->loadInsertCopyMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 店舗価格複写登録処理。
     * URL:/ASPIT_BASE/food/master/tmfg20/insertRecordCopy で呼ばれる。
     */
    public function insertRecordCopy()
    {
        $this->logger->operation('店舗価格複写登録処理');
        $this->logger->debug('Tmfg20Controller->insertRecordCopy：店舗価格複写登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfg20Dao($this);

        $requestData += [
            'createDateTime' => '',
            'handingEnd'     => '0',
            'baseDate'       => $this->getBaseDate(),
        ];


        //・登録処理
        try {

            //・ワークデータ更新
            $this->logger->debug('Tmfg20Controller->insertRecordCopy：[WM_店舗価格複写登録先選択]ワークデータ更新');
            $dao->updateWorkByRequestData($requestData['createDateTime'], $requestData);

            //・トランザクションテーブルへの登録
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->insertRecordCopy($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfg20Controller->insertRecordCopy：店舗価格複写登録処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tmfg20Controller->insertRecordCopy：店舗価格複写登録処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 店舗価格登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/insertRecord で呼ばれる。
     */
    public function insertRecord()
    {
        $this->logger->operation('店舗価格登録処理');
        $this->logger->debug('Tmfg20Controller->insertRecord：店舗価格登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfg20Dao($this);

        //・登録処理
        try {
            //・トランザクションテーブルへの登録
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->insertRecord($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfg20Controller->insertRecord：店舗価格登録処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tmfg20Controller->insertRecord：店舗価格登録処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/deleteRecord で呼ばれる。
     */
    public function deleteRecord()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfg20Controller->deleteRecord：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfg20Dao($this);

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                $dao->deleteRecord($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfg20Controller->deleteRecord：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * ダウンロード開始処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Tmfg20Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'kensakuDisplay_daibunrui' => '0',
            'kensakuDisplay_shokuzai'  => '0',
            'handingEnd'               => '0',
            'fcmode'                   => $this->getFCMode(),
            'tenpoKubun'               => $this->getTenpoKubun(),
            'baseDate'                 => $this->getBaseDate(),
        ];
        $dao = new Tmfg20Dao($this);
        $shoriId = '';
        $batchId = '';

        try {
            //・トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                // PHP実行タイムアウトの防止設定
                // 大量データを扱うクエリ(クエリタイムアウト秒数:180秒)の実行時に、デフォルトの実行時間制限(180秒)では
                // 処理が完了せずPHPがタイムアウトする可能性があるため、制限時間を240秒に延長する。
                // この設定はこの後の処理にのみ適用され、php.iniの設定は変更されない。
                ini_set('max_execution_time', '240');

                //ダウンロードデータ取得SQLの登録
                $batchSqlId = $dao->insertBatchSql_ForSelectData($requestData);
                //ダウンロードログに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $requestData, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //・ダウンロードバッチを起動： TMPG40/TMPG40.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMPG40' . DS . 'TMPG40.exe ' . $shoriId . ' ' . $batchSqlId;
            $this->logger->debug('Tmfg20Controller->kickExeDownload：バッチ起動：' . $command);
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
        } catch (AspitException $e) {
            $this->logger->error('Tmfg20Controller->kickExeDownload：ダウンロード開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tmfg20Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tmfg20Dao($this);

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
            $this->logger->error('Tmfg20Controller->waitDownload：ダウンロード待ち合わせ処理エラー', $e);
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
     * 無条件にHTML返すだけなので特に処理なし。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadUploadLayer で呼ばれる。
     */
    public function loadUploadLayer()
    {
        $this->logger->operation('アップロードレイヤHTML読み込み処理');
    }

    /**
     * アップロードフォーム。
     *
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/uploadForm で呼ばれる。
     */
    public function uploadForm()
    {
        $this->logger->operation('アップロードフォーム');
        //・iFrame専用の共通初期化処理を実施
        $this->initializeForIFrame();
    }

    /**
     * ファイルアップロード処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/uploadFile で呼ばれる。
     */
    public function uploadFile()
    {
        $this->logger->operation('ファイルアップロード処理');
        $this->logger->debug('Tmfg20Controller->uploadFile：ファイルアップロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfg20Dao($this);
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

            //・バッチを起動： TMPG30/TMPG30.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMPG30' . DS . 'TMPG30.exe ' . $shoriId;
            $this->logger->debug('Tmfg20Controller->uploadFile：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            if ($result['batchId'] === '') {
                $this->logger->debug('Tmfg20Controller->uploadFile：バッチ起動エラー');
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
            $this->logger->error('Tmfg20Controller->uploadFile：ファイルアップロード処理エラー', $e);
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
     * URL:/ASPIT_BASE/food/master/tmfg20/waitUpload で呼ばれる。
     */
    public function waitUpload()
    {
        $this->logger->operation('アップロード待ち合わせ処理');
        $this->logger->debug('Tmfg20Controller->waitUpload：アップロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $dao = new Tmfg20Dao($this);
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
            $this->logger->error('Tmfg20Controller->waitUpload：アップロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmfg20Dao($this);
        $downloadLogList = [];
        $downloadCriteriaList = [];
        $uploadLogList = [];
        $downloadKeepDays = Tmfg20Controller::DOWNLOAD_HISTORY_KEEP_DAYS;
        $limitCount = Tmfg20Controller::UPLOAD_HISTORY_LIMIT_COUNT;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Tmfg20Controller->loadHistoryLayer：ダウンロードログテーブルのレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), $downloadKeepDays);
            if ($downloadLogList) {
                $this->logger->debug('Tmfg20Controller->loadHistoryLayer：ダウンロード検索条件テーブルのレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), $downloadKeepDays);
            }

            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Tmfg20Controller->loadHistoryLayer：アップロードログテーブルのレコード取得');
            $uploadLogList = $dao->selectUploadHistory($limitCount);

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($downloadLogList as $downloadLog) {
                if ($downloadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($downloadLog['作成日時'])) {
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
            $this->logger->error('Tmfg20Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'uploadLogList', 'existsProcessing', 'openTimestamp', 'downloadKeepDays', 'limitCount'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile(): ?Response
    {
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Tmfg20Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tmfg20Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            switch ($sourceType) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($shoriId, $this->getFCMode(), $this->getProgramId());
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
                $this->logger->error('Tmfg20Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitDatabaseException|AspitUnexpectedException|AspitNoRecordException $e) {
            $this->logger->error('Tmfg20Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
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
        return TenpoKubun::TENPO;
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
