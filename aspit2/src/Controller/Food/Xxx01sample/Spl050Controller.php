<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitXxx01sampleController;
use App\Controller\Food\Xxx01sample\Dao\Spl050Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「サンプル画面(明細再表示)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx01sample/spl050/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．説明コメントの基本情報の修正（RevisionのＸＸを修正者名に）
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Spl050Controller->initialize() の整備（詳細設計を確認してください）
 * TODO: ３．ＵＲＬアクセスによる画面表示確認（レイアウトはまだ修正しないでください）
 *
 * TODO: 以降は、以下の手順での作業を推奨します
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
 * @version  Rev YY.M.D   No.nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
class Spl050Controller extends BaseAspitXxx01sampleController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //TODO: 不要な場合は削除してください
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    //TODO: 不要な場合は削除してください
    /** アップロード履歴表示件数　直近100件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 100;
    //TODO: 不要な場合は削除してください
    /** 帳票履歴表示日数　直近7日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 7;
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
        //TODO: 対応不可端末がある場合、以下のうち必要な行を有効にしてそれ以外を削除すること。 そうでない場合、この行と以下の行をコメントごと削除すること。
        //$this->AspitAuth->disablePc();
        //$this->AspitAuth->disableTablet();
        //$this->AspitAuth->disableSmartphone();
        //TODO: 通常のプログラムは、メニュー定義にプログラムを登録して、この行と次の行をコメントごと削除すること。
        //$this->AspitAuth->disableAuthorizeValidator();
        //TODO: ポップアップ画面の場合、$this->setIsPopup()を呼び出すこと。
        //TODO: 常にポップアップ画面の場合、判定無しで$this->setIsPopup()を呼び出すこと。
        //TODO: ポップアップになりえない場合は、まるごと削除すること。
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl050/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Spl050Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            //TODO: mainTitleは[MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ﾌﾟﾛｸﾞﾗﾑ名]でなければならないので、通常は上記の引数を修正後に以下を削除すること
            $this->mainTitle = 'サンプル画面(明細再表示)';

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $dao = new Spl050Dao($this);
            $searchFormData = [
                'pageLimit' => self::PAGE_LIMIT_DEFAULT,
            ];

            //・必須マスタ存在チェック
            //TODO: 店舗セレクトがある場合に店舗リストの存在チェックなど
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・設定リストの取得
            //TODO: 画面表示に必要な情報の取得など必要に応じて
            $settingList = $dao->selectSettingList();

            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'spl050', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'spl050', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_LOAD_LAYER_INSERT', 'spl050', 'loadLayerInsert');
            $this->addJsUrlParameter('URL_INSERT_RECORD', 'spl050', 'insertRecord');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'spl050', 'updateRecords');

            $this->addJsNumberParameter('minAmount', $settingList['数量最小値']);
            $this->addJsNumberParameter('maxAmount', $settingList['数量最大値']);

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('searchFormData', 'settingList'));
        } catch (AspitException $e) {
            $this->logger->error('Spl050Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * サンプル明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl050/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('サンプル明細画面HTML読み込み処理');
        $this->logger->debug('Spl050Controller->loadMeisai：サンプル明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'page'           => '1',
            'limit'          => '',
            'protoName'      => '',
        ];
        $dao = new Spl050Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Spl050Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //初回は１ページ目を表示
                //TODO: Spl051からの更新処理の場合、ページを維持する
                $pagingData->limit = $requestData['limit'] ? (int)$requestData['limit'] : (int)$requestData['pageLimit'];
                $pagingData->page = (int)$requestData['page'];
            } else {
                //・ワークデータ更新
                $this->logger->debug('Spl050Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Spl050Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {

                //TODO: 表示対象が無い場合、１ページ目に移動し再取得（Spl051の更新処理時）
                if (count($pagingData->data) === 0) {
                    $pagingData->page = 1;
                    $this->logger->debug('Spl050Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを再取得');
                    $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
                }

                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Spl050Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * サンプル明細画面追加HTML読み込み処理（スマートフォン用）。
     *
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     * TODO: スマートフォン画面の無限スクロール機能なしの場合は削除してください。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl050/loadMeisaiForAppend で呼ばれる。
     */
    public function loadMeisaiForAppend()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('サンプル明細画面追加HTML読み込み処理');
        $this->logger->debug('Spl050Controller->loadMeisaiForAppend：サンプル明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Spl050Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Spl050Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Spl050Controller->loadMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }

    /**
     * 登録用レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl050/loadLayerInsert で呼ばれる。
     */
    public function loadLayerInsert()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('登録用レイヤHTML読み込み処理');
        $this->logger->debug('Spl050Controller->loadLayerInsert：登録用レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Spl050Dao($this);
        $settingList = [];

        try {
            //TODO: 画面表示に必要な情報の取得
            $settingList = $dao->selectSettingList();

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Spl050Controller->loadLayerInsert：登録用レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'settingList'));
    }

    /**
     * 登録処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl050/insertRecord で呼ばれる。
     */
    public function insertRecord()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('登録処理');
        $this->logger->debug('Spl050Controller->insertRecord：登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Spl050Dao($this);

        //・登録処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクションテーブルへの登録
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->insertRecord($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Spl050Controller->insertRecord：登録処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Spl050Controller->insertRecord：登録処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl050/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('更新処理');
        $this->logger->debug('Spl050Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Spl050Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Spl050Controller->updateRecords：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Spl050Controller->updateRecords：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Spl050Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Spl050Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        if ($this->isSmartphone()) {
            $this->viewTheme = 'Smartphone';
        }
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
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
        //TODO: 仕入先ログオンの場合は以下のような固定記述で良い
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
