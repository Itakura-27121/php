<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tafd00Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「販売チャネル別利益管理」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tafd00/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．説明コメントの基本情報の修正（RevisionのＸＸを修正者名に）
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tafd00Controller->initialize() の整備（詳細設計を確認してください）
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
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
class Tafd00Controller extends BaseAspitUriageController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '22.8.6';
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
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tafd00Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            //TODO: mainTitleは[MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ﾌﾟﾛｸﾞﾗﾑ名]でなければならないので、通常は上記の引数を修正後に以下を削除すること
            $this->mainTitle = '販売チャネル別利益管理';

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $dao = new Tafd00Dao($this);
            $today = date_create_immutable('today');
            $kigyoDao = new MKigyoDao($this);
            $itemKigyo = $kigyoDao->selectByKigyoCode($this->getAspitSession()->workComCode());
            $getsudo = $this->getGetsudo($today->format(DateTimeUtility::DATE), $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
            $getGetsudoDateFrom = $this->getGetsudoDate($getsudo, $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ'])['from'];
            $getGetsudoDateTo = $this->getGetsudoDate($getsudo, $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ'])['to'];
            $nendo = $this->getNendoByGetsudo($getsudo, $itemKigyo['決算月'], $itemKigyo['年度ﾌﾗｸﾞ']);

            $searchFormData = [
                'pageLimit' => self::PAGE_LIMIT_DEFAULT,
                'nowYear'             => $nendo,
                'nowGetsudo'          => $getsudo,
                'minYear'             => (string)((int)$nendo - 3),
                'maxYear'             => (string)((int)$nendo + 1),
                'targetDateFrom'      => $getGetsudoDateFrom,
                'targetDateTo'        => $getGetsudoDateTo,
            ];

            //・必須マスタ存在チェック
            //TODO: 店舗セレクトがある場合に店舗リストの存在チェックなど
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(),'kigyoCode' => $this->getAspitSession()->workComCode()];
            //-->損益基本マスタの存在チェック
            if (!$dao->selectExistIncomeBase($criteria['kigyoCode'])) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '損益基本マスタ'));
                return;
            }
            //-->販売チャネルマスタの存在チェック
            if (!$dao->selectExistSalesChannel($criteria['kigyoCode'])) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '販売チャネルマスタ'));
                return;
            }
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
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tafd00', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tafd00', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tafd00', 'updateRecords');
            $this->addJsUrlParameter('URL_KICK_EXE_CREATE_WORK', 'tafd00', 'kickExeCreateWork');
            $this->addJsUrlParameter('URL_WAIT_CREATE_WORK', 'tafd00', 'waitCreateWork');
            $this->addJsUrlParameter('URL_KICK_EXE_PREVIEW', 'tafd00', 'kickExePreview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tafd00', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tafd00', 'loadHistoryLayer');
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

            $this->addJsNumberParameter('minAmount', $settingList['数量最小値']);
            $this->addJsNumberParameter('maxAmount', $settingList['数量最大値']);

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('searchFormData', 'settingList'));
        } catch (AspitException $e) {
            $this->logger->error('Tafd00Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tafd00Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
        ];
        $dao = new Tafd00Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tafd00Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tafd00Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tafd00Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tafd00Controller->loadMeisai：ワーク操作処理エラー', $e);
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
     * URL:/ASPIT_BASE/food/uriage/tafd00/loadMeisaiForAppend で呼ばれる。
     */
    public function loadMeisaiForAppend()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面追加HTML読み込み処理');
        $this->logger->debug('Tafd00Controller->loadMeisaiForAppend：明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Tafd00Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Tafd00Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tafd00Controller->loadMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('更新処理');
        $this->logger->debug('Tafd00Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tafd00Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tafd00Controller->updateRecords：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tafd00Controller->updateRecords：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tafd00Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tafd00Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }
    /**
     * ワーク生成用Exe起動。
     *
     * URL:/ASPIT_BASE/food/hacchu/tafd00/kickExeCreateWork で呼ばれる。
     */
    public function kickExeCreateWork()
    {
        $this->logger->operation('ワーク生成用Exe起動');
        $this->logger->debug('Tafd00Controller->kickExeCreateWork：ワーク生成用Exe起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $targetDateText = "";
        $targetDateFromTo = [];
        $kigyoDao = new MKigyoDao($this);
        $itemKigyo = $kigyoDao->selectByKigyoCode($this->getAspitSession()->workComCode());

        $requestData = $this->request->getData();
        switch ($requestData['dateMethod']){
            case "0":
                $targetDateText = $requestData['targetYear']."年度";
                //選択年度を年月日に変換し、対象期間を出す
                $targetDateFromTo = $this->getNendoDateByNendo($requestData['targetYear'], $itemKigyo['決算月'], $itemKigyo['決算日'], $itemKigyo['年度ﾌﾗｸﾞ'], $itemKigyo['月度ﾌﾗｸﾞ']);
                break;
            case "1":
                $targetDateText = $requestData['targetMonthFrom_Y']."年" . $requestData['targetMonthFrom_M']. "月度～" . $requestData['targetMonthTo_Y']."年" . $requestData['targetMonthTo_M']. "月度";
                //選択月度から月度開始日・月度終了日を取得(開始・終了)し、対象期間を求める
                $getsudoDateFrom = $this->getGetsudoDate($requestData['targetMonthFrom'],  $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
                $getsudoDateTo = $this->getGetsudoDate($requestData['targetMonthTo'],  $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
                $targetDateFromTo = [
                    'from'        => $getsudoDateFrom['from'],
                    'to'          => $getsudoDateTo['to'],
                ];
                break;
            case "2":
                $targetDateFromText = date('Y年m月d日',  strtotime($requestData['targetDateFrom']));
                $targetDateToText = date('Y年m月d日',  strtotime($requestData['targetDateTo']));
                $targetDateText = $targetDateFromText . "～" . $targetDateToText;
                //選択日
                $targetDateFromTo = [
                    'from'        => $requestData['targetDateFrom'],
                    'to'          => $requestData['targetDateTo'],
                ];
                break;
        }
        $requestData += [
            'targetDateText'          => $targetDateText,
            'targetDateFrom'          => $targetDateFromTo['from'],
            'targetDateTo'            => $targetDateFromTo['to'],
            'fcmode'                  => $this->getFCMode(),
            'tenpoKubun'              => $this->getTenpoKubun(),
            'baseDate'                => $this->getBaseDate(),
        ];
        $dao = new Tafd00Dao($this);
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
        $batchId = '';

        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・抽出条件を登録（[W_バッチ連携抽出条件]、[W_バッチ連携抽出条件_選択店舗]）
                $dao->insertWBatchCriteria($createDateTime, $requestData);
                //・プレビューログテーブルに保存（確認するため仮設置）
                return $dao->insertPreviewLogTables($createDateTime, $requestData, $this->getProgramId());
            }, $dao->getConnectionNo());

            //・販売チャネル別利益管理作成バッチを起動： TAPD40/TAPD40.exe バッチ処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TAPD40' . DS . 'TAPD40.exe '  . $shoriId;
            $this->logger->debug('Tafd00Controller->kickExeCreateWork：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tafd00Controller->kickExeCreateWork：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'createDateTime'));
    }

    /**
     * ワーク生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thr190/waitCreateWork で呼ばれる。
     */
    public function waitCreateWork()
    {
        $this->logger->operation('ワーク生成待ち合わせ処理');
        $this->logger->debug('Thr190Controller->waitCreateWork：ワーク生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $batchId = $this->request->getData('batchId', '');
        $createDateTime = $this->request->getData('createDateTime', '');

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];
        if ($resultCode === CODE_COMMAND_ERROR) {
            $status = (int)LStatusCode::NG;
        } else {
            $status = (int)$batchStatus['processingRate'];
            if (!$resultMessage) {
                switch ($batchStatus['processingRate']) {
                    case LStatusCode::NO_DATA:
                        $resultMessage = $this->getMessage(CODE_NO_RECORD);
                        break;
                    case LStatusCode::NG:
                        $resultMessage = $this->getMessage(CODE_COMMAND_ERROR);
                        break;
                }
            }
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'createDateTime', 'status'));
    }

    /**
     * 帳票生成処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/kickExePreview で呼ばれる。
     */
    public function kickExePreview()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票生成処理');
        $this->logger->debug('Tafd00Controller->kickExePreview：帳票生成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'protoName' => '',
        ];
        $dao = new Tafd00Dao($this);
        $shoriId = '';
        $batchId = '';

        //TODO: 業務要件に応じて実装してください。
        try {
            //・設定リストの取得
            $settingList = $dao->selectSettingList();

            //・トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData, $settingList) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

                //・ワークデータの登録SQLを[Z_バッチ実行SQL]に登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWork($createDateTime, $requestData);
                //・プレビューログテーブルに保存
                $shoriId = $dao->insertPreviewLogTables($createDateTime, $requestData, $settingList, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //帳票出力形式の設定値取得
            list($formatPage, $formatDate, $formatTime) = $dao->selectConfigurePdfData();

            //・プレビュー用サンプルバッチを起動： SPL060/SPL060.exe 帳票出力モード 処理ID バッチSQLID 出力形式(ページ番号) 出力形式(出力日付) 出力形式(出力時間)
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL060' . DS . 'SPL060.exe 2 ' . $shoriId . ' ' . $batchSqlId . ' ' . $formatPage . ' ' . $formatDate . ' ' . $formatTime;
            $this->logger->debug('Tafd00Controller->kickExePreview：バッチ起動：' . $command);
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
            $this->logger->error('Tafd00Controller->kickExePreview：帳票生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 帳票生成待ち合わせ処理。
     *
     * TODO: 帳票生成待ち合わせでは、'batchId' と 'shoriId' が必須です。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd00/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票生成待ち合わせ処理');
        $this->logger->debug('Tafd00Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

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
        $dao = new Tafd00Dao($this);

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
            $this->logger->error('Tafd00Controller->waitPreview：帳票生成待ち合わせ処理エラー', $e);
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
     * URL:/ASPIT_BASE/food/uriage/tafd00/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tafd00Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tafd00Dao($this);
        $downloadKeepDays = Tafd00Controller::DOWNLOAD_HISTORY_KEEP_DAYS;
        $limitCount = Tafd00Controller::UPLOAD_HISTORY_LIMIT_COUNT;
        $previewKeepDays = Tafd00Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Tafd00Controller->loadHistoryLayer：ダウンロードログテーブルのレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), $downloadKeepDays);
            if ($downloadLogList) {
                $this->logger->debug('Tafd00Controller->loadHistoryLayer：ダウンロード検索条件テーブルのレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), $downloadKeepDays);
            }

            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Tafd00Controller->loadHistoryLayer：アップロードログテーブルのレコード取得');
            $uploadLogList = $dao->selectUploadHistory($limitCount);

            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Tafd00Controller->loadHistoryLayer：プレビューログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $previewKeepDays);
            if ($previewLogList) {
                $this->logger->debug('Tafd00Controller->loadHistoryLayer：プレビュー検索条件テーブルのレコード取得');
                $previewCriteriaList = $dao->selectPreviewCriteria($this->getFCMode(), $previewKeepDays);
            }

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
            if (!$existsProcessing) {
                foreach ($previewLogList as $previewLog) {
                    if ($previewLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($previewLog['作成日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tafd00Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'uploadLogList', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'downloadKeepDays', 'limitCount', 'previewKeepDays'));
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
