<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Urikake;

//インポート
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUrikakeController;
use App\Controller\Food\Urikake\Dao\Tuf010Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「売掛照合」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/urikake/tuf010/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．masterブランチでないことの確認
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tuf010Controller->initialize() の整備（詳細設計を確認してください）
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
class Tuf010Controller extends BaseAspitUrikakeController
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
     * URL:/ASPIT_BASE/food/urikake/tuf010/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tuf010Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            //TODO: mainTitleは[MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ﾌﾟﾛｸﾞﾗﾑ名]でなければならないので、通常は上記の引数を修正後に以下を削除すること
            $this->mainTitle = '売掛照合';

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $dao = new Tuf010Dao($this);

            $pageLimit = self::PAGE_LIMIT_DEFAULT;


            //・必須マスタ存在チェック
            //TODO: 店舗セレクトがある場合に店舗リストの存在チェックなど
            $criteria = [
                'fcmode'     => $this->getFCMode(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate(),
                'kigyoTenpo' => $this->getKigyoTenpo(),
                'eigyosho'   => '9999',
            ];

            //TODO: ▼▼▼動きの確認の為にとりあえずのデータを入れているので修正必須▼▼▼
            $todayDate = date_create_immutable('today');
            $defaultDate = date_create('now')->format('Y/m/d');
            $searchFormData = [
                'todayDate'         => $todayDate->format(DateTimeUtility::DATE),
                'minYear'           => $todayDate->modify('-20 year')->format('Y'),
                'maxYear'           => $todayDate->modify('+2 year')->format('Y'),
                'targetDateTo'      => $defaultDate,
                'fcMode'            => $this->getFCMode(),
                'logonEigyoshoCode' => $this->getAspitSession()->workBrcCode(),
            ];
            $searchFormData['targetGetsudo'] = $todayDate->modify('- 1 month')->format('Y/m');
            $searchFormData['targetDateFrom'] = $todayDate->modify('-1 month')->format('Y/m') . '/01';
            //・設定リストの取得
            //TODO: 画面表示に必要な情報の取得など必要に応じて
            $settingList = $dao->selectSettingList($criteria);


            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tuf010', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tuf010', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DETAIL', 'tuf010', 'loadLayerDetail');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tuf010', 'updateRecords');
            $this->addJsStringParameter('KIGYO_SHIIRESAKI', KigyoTenpoSelection::KIGYO_SHIIRESAKI);

            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

            //TODO: 注）以下の定数は共通側で準備されます
            //TODO: ・PROGRAMID、BASE_DATE、FC_MODE、KIGYO_TENPO、TENPO_KUBUN、isAspit、isTenpo、isDebug

            //TODO: ▼▼▼関数作る??▼▼▼
            //企業ごとの売上日の月度・FROM・TOを設定
            $array_key = array_keys($settingList['kigyoShimeDay']);
            $array_value = array_values($settingList['kigyoShimeDay']);
            array_push($array_key, 0);
            array_push($array_value, $todayDate->format('Y/m/d'));
            $array_getsudoDate = [];
            $array_targetDateFrom = [];
            $array_targetDateTo = [];


            foreach ($array_key as $key => $val) {
                //締日99の時true
                $shimeDay_lastDayFlag = false;
                //買掛締データがないときtrue
                $kaikakeShimeDate_notExsistFlag = false;

                //買掛締データがないとき -> システム月/システム年/締日に成形
                if (strlen($array_value[$key]) == 2) {
                    $array_value[$key] = $todayDate->format('Y/m') . '/' . $array_value[$key];
                    //締日99の時システム日付に成形
                    if (substr($array_value[$key], 8, 2) == '99') {
                        $array_value[$key] = $todayDate->format('Y/m/d');
                        $shimeDay_lastDayFlag = true;
                    }
                    $kaikakeShimeDate_notExsistFlag = true;
                }//買掛締めデータ有り、締日99
                else if (substr($array_value[$key], 8, 2) == '99') {
                    $array_value[$key] = substr($array_value[$key], 0, 7) . '/01';
                    //↓成形済み
                    $array_value[$key] = date_create_immutable($array_value[$key])->modify('+1 month')->format('Y/m/d');
                    $shimeDay_lastDayFlag = true;
                }//買掛締めデータ有り、締日99以外
                else {
                    $array_value[$key] = date_create_immutable($array_value[$key])->format('Y/m/d');
                }

                //全ての企業または買掛締データがなく、締日99
                if ($array_key[$key] === 0 || ($kaikakeShimeDate_notExsistFlag && $shimeDay_lastDayFlag)) {
                    $targetDateFrom = date_create_immutable($array_value[$key])->modify('-1 month')->format('Y/m') . '/01';
                    if ($shimeDay_lastDayFlag) {
                        $targetDateTo = date_create_immutable($array_value[$key])->modify('last day of -1 month')->format('Y/m/d');
                    } else {
                        $targetDateTo = date_create_immutable($array_value[$key])->format('Y/m/d');
                    }
                } else {
                    //買掛締めデータがなし
                    if ($kaikakeShimeDate_notExsistFlag) {
                        //締日>システム日付
                        if (substr($array_value[$key], 8, 2) > $todayDate->format('d')) {
                            $targetDateFrom = date_create_immutable($array_value[$key])->modify('-2 month +1 day')->format('Y/m/d');
                            $targetDateTo = date_create_immutable($array_value[$key])->modify('-1 month')->format('Y/m/d');
                        } else {
                            $targetDateFrom = date_create_immutable($array_value[$key])->modify('-1 month +1 day')->format('Y/m/d');
                            $targetDateTo = date_create_immutable($array_value[$key])->format('Y/m/d');
                        }
                    } else {
                        //買掛締日99
                        if ($shimeDay_lastDayFlag) {
                            $targetDateFrom = date_create_immutable($array_value[$key])->format('Y/m') . '/01';
                            $targetDateTo = date_create_immutable($array_value[$key])->modify('last day of')->format('Y/m/d');
                        } else {
                            $targetDateFrom = date_create_immutable($array_value[$key])->modify('+1 day')->format('Y/m/d');
                            $targetDateTo = date_create_immutable($array_value[$key])->modify('+1 month')->format('Y/m/d');
                        }
                    }
                }

                $array_getsudoDate += [$key => date_create_immutable($targetDateTo)->format('Y/m')];
                $array_targetDateFrom += [$key => date_create_immutable($targetDateFrom)->format('Y/m/d')];
                $array_targetDateTo += [$key => date_create_immutable($targetDateTo)->format('Y/m/d')];
            }
            $targetDateGetsudoMap = array_combine($array_key, $array_getsudoDate);
            $targetDateFromMap = array_combine($array_key, $array_targetDateFrom);
            $targetDateToMap = array_combine($array_key, $array_targetDateTo);
            //TODO: ▲▲▲関数作る??▲▲▲

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('settingList', 'searchFormData', 'targetDateGetsudoMap', 'targetDateFromMap', 'targetDateToMap', 'pageLimit'));

            //TODO: ▲▲▲動きの確認の為にとりあえずのデータを入れているので修正必須▲▲▲

        } catch (AspitException $e) {
            $this->logger->error('Tuf010Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/urikake/tuf010/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tuf010Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
            'isChoai'        => '0',
        ];
        $dao = new Tuf010Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tuf010Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tuf010Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tuf010Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tuf010Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }


    /**
     * 詳細レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/urikake/tuf010/loadLayerDetail で呼ばれる。
     */
    public function loadLayerDetail()
    {
        $this->logger->operation('詳細レイヤHTML読み込み処理');
        $this->logger->debug('Tuf010Controller->loadLayerDetail：詳細レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tuf010Dao($this);
        $headerData = [];
        $settingList = [];
        //出荷訂正ボタン・違算消込ボタン制御（true:表示/false:非表示）
        $shukkaCorrect = true;
        $isanClearing = true;

        try {
            $headerData = $dao->selectHeaderData($requestData['createDateTime'], $requestData['rowNumber']);
            $settingList = $dao->selectMeisaiList($headerData['企業CD'], $headerData['企業伝票番号'], $requestData['kingakuDisplayKubun']);

            //ボタン制御
            if (empty($headerData['売上日']) or empty($headerData['精算仕入日']) or $headerData['買掛締ﾌﾗｸﾞ']) {
                $shukkaCorrect = false;
                $isanClearing = false;
            }
            if (($headerData['伝票制御区分'] == '1' and !empty($headerData['発注日']))
                or ($headerData['伝票制御区分'] == '2' and (!empty($headerData['発注日']) or !empty($headerData['精算仕入日'])))
                or ($headerData['伝票制御区分'] == '3' and !empty($headerData['精算仕入日']))) {
                $shukkaCorrect = false;
            }
            if (!$dao->selectExistsIsanMeisai($headerData['企業CD'], $headerData['企業伝票番号'])) {
                $isanClearing = false;
            }

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tuf010Controller->loadLayerDetail：詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'headerData', 'settingList', 'shukkaCorrect', 'isanClearing'));
    }

    /**
     * 違算消込処理。
     *
     * URL:/ASPIT_BASE/food/urikake/tuf010/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('違算消込処理');
        $this->logger->debug('Tuf010Controller->updateRecords：違算消込処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tuf010Dao($this);
        $kigyoCode = $requestData['kigyoCode'];
        $denpyoNumber = $requestData['denpyoNumber'];
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //伝票更新チェック
            $tempMessage = $dao->validateUpdateDateTime($kigyoCode, $denpyoNumber, $createDateTime);

            //処理続行可能ならば更新処理
            if ($tempMessage == '') {
                //・トランザクションテーブルの更新
                $this->transaction(function () use ($dao, $kigyoCode, $denpyoNumber) {
                    $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                    $dao->insertUriageDenpyoMF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateUriageDenpyoHF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateUriageDenpyoSubHF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateNyushukkaYoteiDenpyoMF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateNyushukkaYoteiDenpyoHF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateNyushukkaYoteiDenpyoSubHF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->deleteIsanDenpyoMeisai($kigyoCode, $denpyoNumber);
                }, $dao->getConnectionNo());

                $this->logger->debug('Tuf010Controller->updateRecords：違算消込処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '違算消込が完了しました。';
            } else {
                $resultCode = CODE_UPDATE_FAILED;
                $resultMessage = $tempMessage;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tuf010Controller->updateRecords：違算消込処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
