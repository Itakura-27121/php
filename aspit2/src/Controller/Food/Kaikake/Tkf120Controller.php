<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKaikakeController;
use App\Controller\Food\Kaikake\Dao\Tkf120Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「買掛照合」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kaikake/tkf120/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．masterブランチでないことの確認
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tkf120Controller->initialize() の整備（詳細設計を確認してください）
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
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */
class Tkf120Controller extends BaseAspitKaikakeController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.10.10';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
     * URL:/ASPIT_BASE/food/kaikake/tkf120/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tkf120Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            //TODO: mainTitleは[MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ﾌﾟﾛｸﾞﾗﾑ名]でなければならないので、通常は上記の引数を修正後に以下を削除すること
            $this->mainTitle = '買掛照合';

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $dao = new Tkf120Dao($this);
            //TODO: スマートフォンの無限スクロールがない場合、PAGE_LIMIT_DEFAULTに固定で良い。
            if ($this->isSmartphone()) {
                $pageLimit = self::FIRST_LOAD_COUNT;
            } else {
                $pageLimit = self::PAGE_LIMIT_DEFAULT;
            }

            //・必須マスタ存在チェック
            //TODO: 店舗セレクトがある場合に店舗リストの存在チェックなど
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //-->企業マスタの存在チェック
            $kigyoDao = new MKigyoDao($this);
            try {
                $kigyoDao->selectByKigyoCode($this->getWorkComCode());
            } catch (AspitNoRecordException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            //-->店舗リストの存在チェック
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            if (!$selectboxTenpoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //-->仕入先リストの存在チェック
            $selectboxShiiresakiDao = new SelectboxShiiresakiDao($this);
            if (!$selectboxShiiresakiDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
                return;
            }
            //-->FCジー企業の存在チェック
            if (!$dao->selectExistFcSeeKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'FCジー企業'));
                return;
            }

            $todayDate = date_create_immutable('today');
            $searchFormData = [
                'minYear'      => $todayDate->modify('-2 year')->format('Y'),
                'maxYear'      => $todayDate->modify('+2 year')->format('Y'),
                'targetDateTo' => $todayDate->format('Y/m/d'),
            ];
            $searchFormData['targetGetsudo'] = $todayDate->format('Y/m');
            if ($this->getFCMode() === FcMode::NORMAL) {
                $data = $dao->selectKigyoShimeDay($this->getWorkComCode(), '0');
                $searchFormData['targetDateFrom'] = $this->getGetsudoDate(date_create_immutable($this->getGetsudo('today', $data['企業締日'], $data['月度ﾌﾗｸﾞ']) . '/01')
                                                             ->modify('-1 month')->format('Y/m'), $data['企業締日'], $data['月度ﾌﾗｸﾞ'])['from'];
            }else{
                $searchFormData['targetDateFrom'] = $todayDate->modify('first day of -1 month')->format('Y/m/d');
            }

            //・設定リストの取得
            //TODO: 画面表示に必要な情報の取得など必要に応じて
            $settingList = $dao->selectSettingList($this->getFCMode());

            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tkf120', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tkf120', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DETAIL', 'tkf120', 'loadLayerDetail');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tkf120', 'updateRecords');
            $this->addJsUrlParameter('URL_GET_SEISAN_SHIIRE_DAY', 'tkf120', 'getSeisanShiireDay');
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);
            $this->addJsStringParameter('FC_MODE', $this->getFCMode());

            //TODO: 注）以下の定数は共通側で準備されます
            //TODO: ・PROGRAMID、BASE_DATE、FC_MODE、KIGYO_TENPO、TENPO_KUBUN、isAspit、isTenpo、isDebug


            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('settingList', 'searchFormData', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tkf120Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf120/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tkf120Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。

        //金額表示区分のデフォルト値
        if ($this->isTenpo() || $this->getFCMode() === FcMode::FC_SEE) {
            $kingakuDisplayKubun = '1';
        } else {
            $kingakuDisplayKubun = '0';
        }
        $requestData = $this->request->getData();
        $requestData += [
            'kigyo'               => $this->getWorkComCode(),
            'tenpo'               => $this->getWorkBrcCode(),
            'createDateTime'      => '',
            'kingakuDisplayKubun' => $kingakuDisplayKubun,
        ];
        $dao = new Tkf120Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tkf120Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $this->getFCMode(), $this->getTenpoKubun(), $this->getBaseDate(), $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tkf120Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tkf120Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tkf120Controller->loadMeisai：ワーク操作処理エラー', $e);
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
     * URL:/ASPIT_BASE/food/kaikake/tkf120/loadMeisaiForAppend で呼ばれる。
     */
    public function loadMeisaiForAppend()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面追加HTML読み込み処理');
        $this->logger->debug('Tkf120Controller->loadMeisaiForAppend：明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Tkf120Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Tkf120Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tkf120Controller->loadMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }

    /**
     * 詳細レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf120/loadLayerDetail で呼ばれる。
     */
    public function loadLayerDetail()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('詳細レイヤHTML読み込み処理');
        $this->logger->debug('Tkf120Controller->loadLayerDetail：詳細レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tkf120Dao($this);
        $settingList = [];

        try {
            //TODO: 画面表示に必要な情報の取得
            $settingList = $dao->selectSettingList();

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tkf120Controller->loadLayerDetail：詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'settingList'));
    }

    /**
     * 違算消込処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf120/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('違算消込処理');
        $this->logger->debug('Tkf120Controller->updateRecords：違算消込処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tkf120Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tkf120Controller->updateRecords：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tkf120Controller->updateRecords：違算消込処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tkf120Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tkf120Controller->updateRecords：違算消込処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 月度,月度開始日,月度終了日取得処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf120/getSeisanShiireDay で呼ばれる。
     */
    public function getSeisanShiireDay()
    {
        $this->logger->operation('月度,月度開始日,月度終了日取得処理');
        $this->logger->debug('Tkf120Controller->getSeisanShiireDay：月度,月度開始日,月度終了日取得処理' . var_export($this->request->getData(), TRUE));

        //変数の初期化
        $dao = new Tkf120Dao($this);
        $fcmode = $this->request->getData('fcmode');
        if ($fcmode === FcMode::NORMAL) {
            $kigyoCode = $this->getWorkComCode();
        } else {
            $kigyoCode = $this->request->getData('kigyoCode');
        }
        $shiiresakiCode = $this->request->getData('shiiresakiCode');
        $todayDate = date_create_immutable('today');
        $seisanShiireGetsudo = '';
        $seisanShiireDayFrom = '';
        $seisanShiireDayTo = '';
        $resultCode = CODE_SUCCESSFUL;

        if ($kigyoCode === '0') {
            //全ての企業
            $seisanShiireGetsudo = $todayDate->format('Y/m');
            $seisanShiireDayFrom = $todayDate->modify('first day of -1 month')->format('Y/m/d');
            $seisanShiireDayTo = $todayDate->format('Y/m/d');
        } else {
            try {
                //企業の締日,月度ﾌﾗｸﾞ,仕入先との買掛締日を取得
                $data = $dao->selectKigyoShimeDay($kigyoCode, $shiiresakiCode);

                //月度,FROM,TO設定
                if (IS_NULL($data['締年月日'])) {
                    //買掛締データない時 システム日で月度を取得し、その前の月度とその開始日,終了日を取得
                    if ($shiiresakiCode === '0') {
                        //全ての仕入先の時は企業締日 TOはシステム日
                        $getGetsudoBySystemDay = $this->getGetsudo('today', $data['企業締日'], $data['月度ﾌﾗｸﾞ']) . '/01';
                        $seisanShiireDayFrom = $this->getGetsudoDate(date_create_immutable($getGetsudoBySystemDay)->modify('-1 month')->format('Y/m'), $data['企業締日'], $data['月度ﾌﾗｸﾞ'])['from'];
                        $seisanShiireDayTo = $todayDate->format('Y/m/d');
                    } else {
                        //仕入先選択時は企業仕入先締日
                        $getGetsudoBySystemDay = $this->getGetsudo('today', $data['企業仕入先締日'], $data['月度ﾌﾗｸﾞ']) . '/01';
                        $seisanShiireDayFrom = $this->getGetsudoDate(date_create_immutable($getGetsudoBySystemDay)->modify('-1 month')->format('Y/m'), $data['企業仕入先締日'], $data['月度ﾌﾗｸﾞ'])['from'];
                        $seisanShiireDayTo = $this->getGetsudoDate(date_create_immutable($getGetsudoBySystemDay)->modify('-1 month')->format('Y/m'), $data['企業仕入先締日'], $data['月度ﾌﾗｸﾞ'])['to'];
                    }
                    $seisanShiireGetsudo = date_create_immutable($getGetsudoBySystemDay)->modify('-1 month')->format('Y/m');
                } else {
                    //買掛締データある時
                    if (substr($data['締年月日'], 8) == 99) {
                        //買掛締日=99の場合、翌月の1日を基点日にする
                        $tempYmd = date_create_immutable(substr($data['締年月日'], 0, 7) . '/01')->modify('+1 month')->format(DateTimeUtility::DATE);
                    } else {
                        //買掛締日<>99の場合、翌日を基点日にする
                        $tempYmd = date_create_immutable($data['締年月日'])->modify('+1 day')->format(DateTimeUtility::DATE);
                    }
                    //基点日を元に月度,月度開始日,月度終了日を取得
                    $seisanShiireGetsudo = $this->getGetsudo($tempYmd, $data['企業仕入先締日'], $data['月度ﾌﾗｸﾞ']);
                    $seisanShiireDayFrom = $this->getGetsudoDateByDate($tempYmd, $data['企業仕入先締日'])['from'];
                    $seisanShiireDayTo = $this->getGetsudoDateByDate($tempYmd, $data['企業仕入先締日'])['to'];
                }
                //システム日以降の場合、システム日に成形
                if ($todayDate->format('Y/m/d') < $seisanShiireDayTo) {
                    $seisanShiireDayTo = $todayDate->format('Y/m/d');
                }
            } catch (AspitException $e) {
                $resultCode = $e->getCode();
                $this->logger->error('Tkf120Controller->getSeisanShiireDay：月度,月度開始日,月度終了日取得失敗', $e);
            }
        }
        //結果返却
        $this->set(compact('resultCode', 'seisanShiireGetsudo', 'seisanShiireDayFrom', 'seisanShiireDayTo'));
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
