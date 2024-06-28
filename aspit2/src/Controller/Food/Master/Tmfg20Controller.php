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
use Exception;


/**
 * 「店舗価格マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfg20/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．masterブランチでないことの確認
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tmfg20Controller->initialize() の整備（詳細設計を確認してください）
 * TODO: ３．ＵＲＬアクセスによる画面表示確認（レイアウトはまだ修正しないでください）
 *
 * TODO: 以降は、以下の手順での作業を「推奨」します
 * TODO: ・「CTPファイル＆CSSファイル」だけを修正し、CTPファイルに書いたダミー値で見た目だけ作成 → コミット
 * TODO: ・「CTPファイル＆CSSファイル＆JSファイル」だけを修正し、見た目の動きを作成＆修正 → コミット
 * TODO: ・「CTPファイル＆Controller」だけを修正し、CTPファイルに書いたダミー値をController側へ引っ越し＆簡単なController処理を実装 → コミット
 * TODO: ・「JSファイル＆Controller」だけを修正し、JSファイルとControllerの入出力を定義 → コミット
 * TODO: ・「Controller＆Dao」だけを修正し、ＤＢ呼び出しの入出力を作成（※ＳＱＬはまだ書かずダミー処理とする） → コミット
 * TODO: ・「Dao」だけを修正し、ＳＱＬを実装 → コミット
 * TODO: ・何かしら実装漏れやミスがあるはずなので修正 → コミット
 * TODO: ※プログラム内の画面数が多い場合は、一度に実装せずに上記の流れを複数回繰り返すこと
 * TODO: ※PHPエラーや警告が無い状態であれば、画面が完成していなくてもマージしても良い。
 * TODO: ※コミットが重なると差分が大きくなるため、適切な頻度でプッシュ～マージを心がける。
 *
 * TODO: 製造に取り掛かる前に…
 * TODO: ・以下のURLから、ソースコードやコメントなどのルールを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/242436 - サンプルコード/PHP
 *
 * @category Controller
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
class Tmfg20Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.5.24';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果上限値。 */
    const SEARCH_RESULT_LIMIT = 1000;
    /** 設定区分。 */
    const SETTING_KBN_UP_RATE  = 'UP率(%)';
    const SETTING_KBN_UP_PRICE = 'UP額';
    const SETTING_KBN_KINGAKU  = '金額';
    /** 初期ロード件数。TODO:スマートフォンの無限スクロールが無ければ不要。画面デザインに合わせて要調整 */
    const FIRST_LOAD_COUNT = 50;
    //TODO: 不要な場合は削除してください
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    //TODO: 不要な場合は削除してください
    /** アップロード履歴表示件数　直近100件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 100;
    //TODO: 不要な場合は削除してください
    /** 帳票履歴表示日数　直近7日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 7;
    //TODO: 使わない定数は削除すること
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
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmfg20Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13083, 0);

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $dao = new Tmfg20Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //-->店舗リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //-->FCｵｰﾅｰリストの存在チェック
            if (!$dao->selectExistFcOwnerList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'FCｵｰﾅｰ'));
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


            //・設定リストの取得
            //TODO: 画面表示に必要な情報の取得など必要に応じて
            $settingList = $dao->selectSettingList();

            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_GET_DATABASE_TIME', 'tmfg20', 'getDatabaseTime');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfg20', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tmfg20', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tmfg20', 'updateRecords');
            $this->addJsUrlParameter('URL_LOAD_LAYER_INSERT', 'tmfg20', 'loadLayerInsert');
            $this->addJsUrlParameter('URL_LOAD_LAYER_INSERT_COPY', 'tmfg20', 'loadLayerInsertCopy');
            $this->addJsUrlParameter('URL_LOAD_INSERT_COPY_MEISAI', 'tmfg20', 'loadInsertCopyMeisai');
            $this->addJsUrlParameter('URL_LOAD_INSERT_COPY_MEISAI_FOR_APPEND', 'tmfg20', 'loadInsertCopyMeisaiForAppend');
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

            //TODO: 注）以下の定数は共通側で準備されます
            //TODO: ・PROGRAMID、BASE_DATE、FC_MODE、KIGYO_TENPO、TENPO_KUBUN、isAspit、isTenpo、isDebug
            $this->addJsNumberParameter('minAmount', $settingList['数量最小値']);
            $this->addJsNumberParameter('maxAmount', $settingList['数量最大値']);

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('settingList', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfg20Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 現在日時取得処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/getDatabaseTime で呼ばれる。
     */
    public function getDatabaseTime()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('現在日時取得処理');
        $this->logger->debug('Tmfg20Controller->getDatabaseTime：現在日時取得処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tmfg20Dao($this);

        try {
            //TODO: 返却データの取得
            $databaseTime = $dao->selectDatabaseTime()->format(DateTimeUtility::DATE_TIME);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg20Controller->getDatabaseTime：現在日時取得処理エラー', $e);
            $databaseTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        }

        //・JSON形式で結果返却
        $this->set(compact('databaseTime'));
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        //TODO: 渡ってくる値の調整
        $requestData += [
            'createDateTime'           => '',//←TODO：テンプレート
            'protoName'                => '',//←TODO：テンプレート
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

                //・ワークデータを登録　TODO：ワーク使用しない予定
                //$this->logger->debug('Tmfg20Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                //$dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新 TODO：ワーク使用しない予定
                //$this->logger->debug('Tmfg20Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
                //$dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //レコードを取得
            $this->logger->debug('Tmfg20Controller->loadMeisai：店舗価格設定明細を取得');
            $pagingData = $dao->selectSearchMeisai($pagingData, $requestData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } elseif ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
                //TODO:表示件数越えのメッセージ表示上手くいってない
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
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 明細画面追加HTML読み込み処理（スマートフォン用）。
     *
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     * TODO: スマートフォン画面の無限スクロール機能なしの場合は削除してください。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadMeisaiForAppend で呼ばれる。
     */
    public function loadMeisaiForAppend()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面追加HTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadMeisaiForAppend：明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Tmfg20Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfg20Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg20Controller->loadMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }

    /**
     * 店舗価格更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('店舗価格更新処理');
        $this->logger->debug('Tmfg20Controller->updateRecords：店舗価格更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tmfg20Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tmfg20Controller->updateRecords：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmfg20Controller->updateRecords：店舗価格更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmfg20Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfg20Controller->updateRecords：店舗価格更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 店舗価格登録レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadLayerInsert で呼ばれる。
     */
    public function loadLayerInsert()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('店舗価格登録レイヤHTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadLayerInsert：店舗価格登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData();

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tmfg20Dao($this);
        $settingList = [];

        try {
            //TODO: 画面表示に必要な情報の取得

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
            } elseif ($settingList['現_UP率'] === '.0000' || $settingList['現_UP額'] === '.0000') {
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
            } elseif ($settingList['新_UP率'] === '.0000' || $settingList['新_UP額'] === '.0000') {
                $settingList['新_設定区分セレクト'] = 2;
                $settingList['新_設定区分'] = self::SETTING_KBN_KINGAKU;
                $settingList['新_価格設定'] = $settingList['新_UP額'];
            } else {
                $settingList['新_設定区分セレクト'] = 0;
                $settingList['新_設定区分'] = '';
                $settingList['新_価格設定'] = '';
            }
            $settingList['新_開始日'] = empty($settingList['新_開始日']) ? '' : $settingList['新_開始日'];
            $resultCode = CODE_SUCCESSFUL;

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg20Controller->loadLayerInsert：店舗価格登録レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'settingList'));
    }

    /**
     * 複写登録レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadLayerInsertCopy で呼ばれる。
     */
    public function loadLayerInsertCopy()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('複写登録レイヤHTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadLayerInsertCopy：複写登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tmfg20Dao($this);
        $settingList = [];

        try {
            //TODO: 画面表示に必要な情報の取得
            $settingList = $dao->selectSettingList();

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg20Controller->loadLayerInsertCopy：複写登録レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'settingList'));
    }

    /**
     * 複写登録明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadInsertCopyMeisai で呼ばれる。
     */
    public function loadInsertCopyMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('複写登録明細画面HTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisai：複写登録明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
        ];
        $dao = new Tmfg20Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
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
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 複写登録明細画面追加HTML読み込み処理（スマートフォン用）。
     *
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     * TODO: スマートフォン画面の無限スクロール機能なしの場合は削除してください。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/loadInsertCopyMeisaiForAppend で呼ばれる。
     */
    public function loadInsertCopyMeisaiForAppend()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('複写登録明細画面追加HTML読み込み処理');
        $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisaiForAppend：複写登録明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Tmfg20Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfg20Controller->loadInsertCopyMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg20Controller->loadInsertCopyMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }

    /**
     * 店舗価格複写登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/insertRecordCopy で呼ばれる。
     */
    public function insertRecordCopy()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('店舗価格複写登録処理');
        $this->logger->debug('Tmfg20Controller->insertRecordCopy：店舗価格複写登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tmfg20Dao($this);

        //・登録処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクションテーブルへの登録
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->insertRecord($requestData, $updateDateTime);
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
        //TODO: 業務要件に応じて実装してください。
        try {
            $this->transaction(function () use ($dao,$requestData) {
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
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Tmfg20Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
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

        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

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
     * TODO: ダウンロード待ち合わせでは、'batchId' と 'shoriId' が必須です。
     *
     * URL:/ASPIT_BASE/food/master/tmfg20/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tmfg20Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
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
     * TODO: <iframe>内となるため、initializeForIFrame()の呼び出しが必要。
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
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Tmfg20Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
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
            //TODO: 詳しくは、https://book.cakephp.org/3.0/ja/controllers/request-response.html#cake-response-file を参照
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException $e) {
            $this->logger->error('Tmfg20Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Tmfg20Controller->downloadFile：ダウンロード失敗：' . $e);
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
        //・テーマを指定 TODO: 不要な場合は削除してください
        //if ($this->isSmartphone()) {
        //    $this->viewTheme = 'Smartphone';
        //}
        //if ($this->isTablet()) {
        //    $this->viewTheme = 'Tablet';
        //}
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

//TODO: 仕入先ログオンの場合に必要。そうでない場合は削除してください。
//    /**
//     * 企業店舗選択の返却。
//     *
//     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
//     *
//     * @return string 企業店舗選択。
//     * @see BaseAspitFoodController
//     */
//    public function getKigyoTenpo(): string
//    {
//        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO;
//    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
        if ($this->fcMode === NULL) {
            //TODO: 引数依存の場合
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
        //TODO: FCModeの指定がない場合（仕入先用画面の場合など）は以下のような固定記述で良い
        //TODO: return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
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
            //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
            //TODO: 企業ユーザログオンの場合、決算日を元に閉店基点日を求める以下のような実装も定番
            //$dao = new MKigyoDao($this);
            //try {
            //    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            //} catch (AspitException $e) {
            //    $this->baseDate = '';
            //}
        }
        return $this->baseDate;
    }

    //endregion
}
