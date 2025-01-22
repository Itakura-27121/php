<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitShiireController;
use App\Controller\Food\Shiire\Dao\Tsr350Dao;
use App\Controller\Food\Shiire\Dao\Tsr350ShiiresakiDao;
use Cake\Event\Event;
use Cake\Http\Response;
use Exception;


/**
 * 「訂正伝票・削除履歴画面」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/shiire/tsr350/ と対応。
 *
 *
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
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */
class Tsr350Controller extends BaseAspitShiireController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.11.22';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 帳票履歴表示日数　直近1日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 1;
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
        //タブレット、スマートフォン対応不可
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr350/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tsr350Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(18014, 0);

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $dao = $this->createTsr350Dao();
            $pageLimit = self::PAGE_LIMIT_DEFAULT;
            $isShiiresaki = ($this->getAspitSession()->workUserType() == UserType::SHIIRE);
            $defaultDateTime = date_create_immutable('today');
            $minYear = $defaultDateTime->modify('-10 year')->format('Y');
            $maxYear = $defaultDateTime->modify('+1 year')->format('Y');
            $defaultYear = $defaultDateTime->format('Y');
            $defaultDate = $defaultDateTime->format('Y/m/d');
            $reducedTaxRateStartDate = $dao->selectTaxRateStartDate();

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if ($isShiiresaki) {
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
                //-->科目リストの存在チェック
                if (!$dao->selectExistKamokuList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '科目'));
                    return;
                }
                //-->電子帳簿利用区分_納品明細書を利用する仕入先かチェック
                if (!$dao->selectExistFlgDenshiChobo()) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', '>電子帳簿利用区分_納品明細書を利用する仕入先ではありません');
                    return;
                }
            } else {
                if (!$this->isTenpo()) {
                    //-->店舗リストの存在チェック
                    if (!$dao->selectExistTenpoList($criteria)) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                        return;
                    }
                }
                //-->仕入先リストの存在チェック
                if ($this->isTenpo()) {
                    $criteria += ['tenpoCode' => $this->getWorkBrcCode()];
                }
                //-->仕入先リストの存在チェック
                if (!$dao->selectExistShiiresakiList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
                    return;
                }
                //-->電子帳簿利用区分_納品明細書を利用する企業かチェック
                if (!$dao->selectExistFlgDenshiChobo()) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', '電子帳簿利用区分_納品明細書を利用する仕入先ではありません');
                    return;
                }
            }
            //・設定リストの取得
            $settingList = $dao->selectIndexSettingList($criteria);

            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tsr350', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tsr350', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_KICK_EXE_PREVIEW', 'tsr350', 'kickExePreview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tsr350', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tsr350', 'loadHistoryLayer');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DENPYO_DETAILS', 'tsr350', 'loadLayerDenpyoDetails');
            $this->addJsUrlParameter('URL_UPDATE_CHECK_ALL', 'tsr350', 'updateCheckAll');
            $this->addJsBoolParameter('isShiiresaki', $isShiiresaki);
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsStringParameter('REDUCED_TAX_RATE_START_DATE', $reducedTaxRateStartDate);
            $this->addJsBoolParameter('isEdge', $this->isEdge());

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('pageLimit', 'settingList', 'minYear', 'maxYear', 'defaultYear', 'defaultDate', 'isShiiresaki'));
        } catch (AspitException $e) {
            $this->logger->error('Tsr350Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr350/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tsr350Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
        ];
        $shiiresakiNameKubun = $requestData['shiiresakiNameKubun'];
        $isShiiresaki = ($this->getAspitSession()->workUserType() == UserType::SHIIRE);
        $dao = $this->createTsr350Dao();
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・明細一覧表示用ワークデータを登録
                $this->logger->debug('Tsr350Controller->loadMeisai：明細一覧表示用ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・明細一覧表示用ワークデータ更新
                $this->logger->debug('Tsr350Controller->loadMeisai：明細一覧表示用ワークデータ更新');
                $dao->updateMeisaiWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tsr350Controller->loadMeisai：明細一覧表示用ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsr350Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'shiiresakiNameKubun', 'isShiiresaki', 'createDateTime'));
    }

    /**
     * 帳票生成処理。
     * TSP340.exeにより帳票生成を行うようにリクエスト
     *
     * URL:/ASPIT_BASE/food/shiire/tsr350/kickExePreview で呼ばれる。
     */
    public function kickExePreview()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票生成処理');
        $this->logger->debug('Tsr350Controller->kickExePreview：帳票生成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        //previewType  1:伝票詳細履歴レイヤのプレビュー押下 , 2:選択データ出力押下 , 3:プレビューコマンド押下 , 4:1伝票を表示するボタン押下
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'batchId'        => '',
            'previewType'    => '',
            'revisionNo'     => null,
        ];
        $isShiiresaki = ($this->getAspitSession()->workUserType() == UserType::SHIIRE);
        $dao = $this->createTsr350Dao();
        $shoriId = '';
        $batchId = '';

        //TODO: 業務要件に応じて実装してください。
        try {

            if ($requestData['createDateTime'] === '') {
                $requestData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
            }

            //・帳票出力用データを登録
            switch ($requestData['previewType']) {
                case "1"://伝票詳細履歴レイヤのプレビュー押下
                    $requestData['outputMethod'] = "0";
                    $this->logger->debug('Tsr350Controller->loadMeisai：SVS_納品明細書kの登録');
                    $dao->insertSingleWorkTableFromDenpyoLayer($requestData['createDateTime'], $requestData);
                    break;
                case 2://選択データ出力押下
                    //・明細一覧表示用ワークデータ更新
                    $this->logger->debug('Tsr350Controller->loadMeisai：明細一覧表示用ワークデータ更新');
                    $dao->updateMeisaiWorkByRequestData($requestData['createDateTime'], $requestData);
                    $this->logger->debug('Tsr350Controller->loadMeisai：SVS_納品明細書k・SVS_納品明細書k4伝票の登録');
                    $dao->insertSVSTableFromWork($requestData['createDateTime'], $requestData);
                    if ($requestData['outputMethod'] == "1") {
                        //出力形式が「一覧（6行明細×4伝票）」の場合
                        //各種合計データを登録
                        $this->logger->debug('Tsr350Controller->kickExePreview：SVS_納品明細書k4伝票の更新[各種合計データを登録]');
                        $dao->insertTotalListTable($requestData['createDateTime'], $requestData);
                    }
                    break;
                case 3://プレビューコマンド押下
                    $this->logger->debug('Tsr350Controller->loadMeisai：SVS_納品明細書k・SVS_納品明細書k4伝票の登録');
                    $dao->insertSVSTable($requestData['createDateTime'], $requestData);
                    if ($requestData['outputMethod'] == "1") {
                        //出力形式が「一覧（6行明細×4伝票）」の場合
                        //各種合計データを登録
                        $this->logger->debug('Tsr350Controller->kickExePreview：SVS_納品明細書k4伝票の更新[各種合計データを登録]');
                        $dao->insertTotalListTable($requestData['createDateTime'], $requestData);
                    }
                    break;
                case 4://1伝票を表示するボタン押下
                    $this->logger->debug('Tsr350Controller->loadMeisai：SVS_納品明細書k・SVS_納品明細書k4伝票の登録');
                    $dao->insertSVSTableOne($requestData['createDateTime'], $requestData);
                    if ($requestData['outputMethod'] == "1") {
                        //出力形式が「一覧（6行明細×4伝票）」の場合
                        //各種合計データを登録
                        $this->logger->debug('Tsr350Controller->kickExePreview：SVS_納品明細書k4伝票の更新[各種合計データを登録]');
                        $dao->insertTotalListTable($requestData['createDateTime'], $requestData);
                    }
                    break;
            }

            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                //・抽出条件を登録（[W_バッチ連携抽出条件]）
                $dao->insertWBatchCriteria($requestData['createDateTime'], $requestData);
                //・L_電子帳簿納品明細書ログ_検索条件に抽出条件を登録
                $this->logger->debug('Tsr350Controller->kickExePreview：[L_電子帳簿納品明細書ログ][L_電子帳簿納品明細書ログ_検索条件]へ登録');
                return $dao->insertPreviewLogTables($requestData['createDateTime'], $requestData);
            }, $dao->getConnectionNo());


            //・プレビュー用バッチを起動： TSP340/TSP340.exe  処理ID 起動元プログラムID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TSP340' . DS . 'TSP340.exe ' . " {$shoriId} " . 'TSR350';
            $this->logger->debug('Tsr350Controller->kickExePreview：バッチ起動：' . $command);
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
            $this->logger->error('Tsr350Controller->kickExePreview：帳票生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId'));
    }

    /**
     * 帳票生成待ち合わせ処理。
     *
     * TODO: 帳票生成待ち合わせでは、'batchId' と 'shoriId' が必須です。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr350/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票生成待ち合わせ処理');
        $this->logger->debug('Tsr350Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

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
        $dao = $this->createTsr350Dao();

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
                    //・ログテーブルの[処理ステータス]を999(異常終了)に更新
                    $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsr350Controller->waitPreview：帳票生成待ち合わせ処理エラー', $e);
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
     * URL:/ASPIT_BASE/food/shiire/tsr350/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tsr350Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'isShiiresaki' => ($this->getAspitSession()->workUserType() == UserType::SHIIRE),
        ];
        $dao = $this->createTsr350Dao();
        $previewLogList = [];
        $previewCriteriaList = [];
        $previewKeepDays = Tsr350Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Tsr350Controller->loadHistoryLayer：[L_電子帳簿納品明細書ログ]のレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $previewKeepDays);
            if ($previewLogList) {
                $this->logger->debug('Tsr350Controller->loadHistoryLayer：[L_電子帳簿納品明細書ログ_検索条件]のレコード取得');
                $previewCriteriaList = $dao->selectPreviewCriteria($this->getFCMode(), $previewKeepDays);
            }

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($previewLogList as $previewLog) {
                if ($previewLog['処理ステータス'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($previewLog['作成日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsr350Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'resultMessage', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'previewKeepDays'));
    }

    /**
     * 伝票詳細履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr350/loadLayerDenpyoDetails で呼ばれる。
     */
    public function loadLayerDenpyoDetails()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('伝票詳細履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tsr350Controller->loadLayerDenpyoDetails：伝票詳細履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = $this->createTsr350Dao();
        $latestDenpyo = [];
        $historyDenpyoList = [];

        try {
            //最新伝票を取得
            $latestDenpyo = $dao->selectSettingList(true, $requestData);
            //履歴伝票取得
            $historyDenpyoList = $dao->selectSettingList(false, $requestData);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsr350Controller->loadLayerDenpyoDetails：伝票詳細履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tsr350Controller->loadLayerDenpyoDetails：伝票詳細履歴レイヤHTML読み込み処理エラー：レコードが存在しない', $e);
            $resultCode = CODE_NO_RECORD;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'latestDenpyo', 'historyDenpyoList'));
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

    /**
     * 出力フラグの全選択・全選択解除処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr350/updateCheckAll で呼ばれる。
     */

    public function updateCheckAll()
    {
        $this->logger->operation('出力フラグ更新処理');
        $this->logger->debug('Tsr350Controller->updateCheckAll：出力フラグ更新処理' . var_export($this->request->getData(), TRUE));
        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tsr350Dao($this);

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug("Tsr350Controller->updateCheckAll：ワークデータ更新");
            $dao->updateWorkCheck($requestData['createDateTime'], $requestData['checked'] === '1');

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('Tsr350Controller->updateCheckAll：出力フラグ更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->withType('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr350/download-file で呼ばれる。
     */
    public function downloadFile(): ?Response
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('tsr350Controller->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $downloadFileFormData = $this->request->getData();

        try {
            $fileName = $downloadFileFormData['fileName'];
            $isFileServer = $downloadFileFormData['isFileServer'];
            $filePath = '';
            if ($fileName) {
                if ($isFileServer) {
                    $filePath = AspitPath::getPathOfFileServerPdf() . DS . $fileName;
                } else {
                    $filePath = AspitPath::getPathOfPdf() . DS . $fileName;
                }
            }
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => $fileName]);
        } catch (Exception $e) {
            $this->logger->error('tsr350Controller->download：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO;
    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            //引数依存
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
            if ($this->getAspitSession()->workUserType() == UserType::SHIIRE) {
                //仕入先ユーザの場合
                $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
            } else {
                //企業ユーザの場合
                $dao = new MKigyoDao($this);
                try {
                    //月度開始日を取得
                    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
                } catch (AspitException $e) {
                    $this->baseDate = '';
                }
            }
        }
        return $this->baseDate;
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            return 'Food/Juchu.css';
        } else {
            return parent::getModuleCss();
        }
    }

    /**
     * 利用者区分に応じた、Daoの初期化処理。
     *
     * @return Tsr350Dao Daoオブジェクト
     */
    private function createTsr350Dao(): Tsr350Dao
    {
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            return new Tsr350ShiiresakiDao($this);
        } else {
            return new Tsr350Dao($this);
        }
    }

    //endregion
}
