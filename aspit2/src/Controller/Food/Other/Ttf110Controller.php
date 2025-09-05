<?php

/**
 * Aspit
 */

declare(strict_types=1);

namespace App\Controller\Food\Other;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitOtherController;
use App\Controller\Food\Other\Dao\Ttf110Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「得意先特別条件承認・確認画面」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/other/ttf110/ と対応。
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Ttf110Controller->initialize() の整備（詳細設計を確認してください）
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
 * @version  Rev 25.5.19  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下、森口
 */
class Ttf110Controller extends BaseAspitOtherController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.5.19';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    /** 帳票履歴表示日数　直近3日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 3;
    /** 検索結果表示件数上限値 */
    const SEARCH_RECORD_LIMIT = 1000;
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
        //タブレット・スマートフォン対応不可
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/other/ttf110/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Ttf110Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(23001, 0);

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $isShiiresaki = ($this->getAspitSession()->workUserType() == UserType::SHIIRE);
            $defaultDate = date_create()->format(DateTimeUtility::DATE);
            if ($this->isAspit()) {
                $minYear = DateTimeUtility::MIN_YEAR;
                $maxYear = DateTimeUtility::MAX_YEAR;
            } else {
                $minYear = date_create('-3 year')->format('Y');
                $maxYear = date_create('+1 year')->format('Y');
            }
            $dao = new Ttf110Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            //表示順
            $displayOrderVal = [
                '1' => '回答希望日',
                '2' => '開始日',
                '3' => '依頼日',
                '4' => $isShiiresaki ? '企業担当者' : '仕入先担当者',
                '5' => '申請No',
            ];

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //-->企業仕入先マスタの存在チェック
            if (!$dao->selectExistKigyoShiiresaki($isShiiresaki)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業仕入先'));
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

            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'ttf110', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'ttf110', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'ttf110', 'updateRecords');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DETAILS', 'ttf110', 'loadLayerDetails');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'ttf110', 'loadHistoryLayer');
            $this->addJsUrlParameter('URL_KICK_EXE_PREVIEW', 'ttf110', 'kickExePreview');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'ttf110', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'ttf110', 'waitPreview');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'ttf110', 'waitDownload');
            $this->addJsBoolParameter('isShiiresaki', $isShiiresaki);
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);

            //TODO: 注）以下の定数は共通側で準備されます
            //TODO: ・PROGRAMID、BASE_DATE、FC_MODE、KIGYO_TENPO、TENPO_KUBUN、isAspit、isTenpo、isDebug

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('pageLimit', 'isShiiresaki', 'minYear', 'maxYear', 'defaultDate', 'displayOrderVal'));
        } catch (AspitException $e) {
            $this->logger->error('Ttf110Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * TODO:仕様確定待ち。
     * URL:/ASPIT_BASE/food/other/ttf110/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Ttf110Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $isShiiresaki = ($this->getAspitSession()->workUserType() == UserType::SHIIRE);
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
        ];
        $dao = new Ttf110Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $answerType = [
            '0' => '',
            '1' => '否認',
            '2' => '承認',
            '3' => '変更',
        ];
        //回答区分一括設定チェックボックス表示判定
        $isShowAnswerTypeSelect = ($isShiiresaki && $requestData['isCompletedMethod'] === '0');

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Ttf110Controller->loadMeisai：[WTM_得意先特別条件承認確認]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData, $isShiiresaki);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Ttf110Controller->loadMeisai：[WTM_得意先特別条件承認確認]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Ttf110Controller->loadMeisai：[WTM_得意先特別条件承認確認]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitRecordLimitOverException $e) {
            $this->logger->error('Ttf110Controller->loadMeisai：検索結果件数上限エラー', $e);
            $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Ttf110Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'isShiiresaki', 'answerType', 'isShowAnswerTypeSelect'));
    }

    /**
     * 更新処理。
     *
     * TODO:仕様確定待ち。
     * URL:/ASPIT_BASE/food/other/ttf110/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('更新処理');
        $this->logger->debug('Ttf110Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Ttf110Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Ttf110Controller->updateRecords：[WTM_得意先特別条件承認確認]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            $resultCode = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                if ($dao->selectExistsOtherUserUpdate($createDateTime)) {
                    $this->logger->debug('Ttf110Controller->updateRecords：排他処理エラー');
                    return CODE_UPDATED;
                } else {
                    if ($dao->updateRecords($createDateTime, $updateDateTime) > 0) {
                        $this->logger->debug('Ttf110Controller->updateRecords：更新処理成功');
                        return CODE_UPDATE_SUCCESSFUL;
                    } else {
                        $this->logger->debug('Ttf110Controller->updateRecords：更新対象データ無し');
                        return CODE_UPDATE_NO_RECORD;
                    }
                }
            }, $dao->getConnectionNo());

            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitException $e) {
            $this->logger->error('Ttf110Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 詳細レイヤ画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/ttf110/loadLayerDetails で呼ばれる。
     */
    public function loadLayerDetails()
    {
        $this->logger->operation('詳細レイヤ画面HTML読み込み処理');
        $this->logger->debug('Ttf110Controller->loadLayerDetails：詳細レイヤ画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Ttf110Dao($this);
        $historyList = [];

        try {
            //[T_WF_得意先特別条件情報][T_WF_得意先特別条件情報_履歴]の取得
            $historyList = $dao->selectHistoryList($requestData);

            if ($historyList) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                //[T_WF_得意先特別条件情報][T_WF_得意先特別条件情報_履歴]が存在しないためエラー（運用上起こりえない）
                $this->logger->error('Ttf110Controller->loadLayerDetails：[T_WF_得意先特別条件情報][T_WF_得意先特別条件情報_履歴]が存在しないためエラー');
                $resultCode = CODE_COMMAND_ERROR;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Ttf110Controller->loadLayerDetails：詳細レイヤ画面HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'historyList'));
    }

    /**
     * 出力履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/ttf110/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('出力履歴レイヤHTML読み込み処理');
        $this->logger->debug('Ttf110Controller->loadHistoryLayer：出力履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Ttf110Dao($this);
        $downloadLogList = [];
        $downloadCriteriaList = [];
        $previewLogList = [];
        $previewCriteriaList = [];
        $downloadKeepDays = Ttf110Controller::DOWNLOAD_HISTORY_KEEP_DAYS;
        $previewKeepDays = Ttf110Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Ttf110Controller->loadHistoryLayer：ダウンロードログテーブルのレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), $downloadKeepDays);
            if ($downloadLogList) {
                $this->logger->debug('Ttf110Controller->loadHistoryLayer：ダウンロード検索条件テーブルのレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), $downloadKeepDays);
            }

            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Ttf110Controller->loadHistoryLayer：プレビューログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $previewKeepDays);
            if ($previewLogList) {
                $this->logger->debug('Ttf110Controller->loadHistoryLayer：プレビュー検索条件テーブルのレコード取得');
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
            $this->logger->error('Ttf110Controller->loadHistoryLayer：出力履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'downloadKeepDays', 'previewKeepDays'));
    }

    /**
     * 帳票生成処理。
     *
     * URL:/ASPIT_BASE/food/other/ttf110/kickExePreview で呼ばれる。
     */
    public function kickExePreview()
    {
        $this->logger->operation('帳票生成処理');
        $this->logger->debug('Ttf110Controller->kickExePreview：帳票生成処理' . var_export($this->request->getData(), TRUE));
        $this->kickExePreviewOrDownload(true);
    }

    /**
     * ダウンロード開始処理。
     *
     * URL:/ASPIT_BASE/food/other/ttf110/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Ttf110Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));
        $this->kickExePreviewOrDownload(false);
    }

    /**
     * 帳票生成/ダウンロードexe用。
     *
     * @param bool $isPreview True:帳票出力処理、False:ダウンロード処理
     */
    private function kickExePreviewOrDownload(bool $isPreview)
    {
        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $isShiiresaki = ($this->getAspitSession()->workUserType() == UserType::SHIIRE);
        $requestData = $this->request->getData();
        $requestData += [
            'fcmode'             => $this->getFCMode(),
            'tenpoKubun'         => $this->getTenpoKubun(),
            'kigyo'              => $isShiiresaki ? '' : $this->getAspitSession()->workComCode(),
            'kigyoName'          => '',
            'shiiresakiName'     => '',
            'tenpoFirstSelected' => '',
        ];
        $dao = new Ttf110Dao($this);
        $shoriId = '';
        $batchId = '';

        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData, $isPreview, $isShiiresaki) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //・ワークデータを登録
                $this->logger->debug('Ttf110Controller->kickExePreviewOrDownload：[W_バッチ連携抽出条件][W_バッチ連携抽出条件_選択店舗]ワークデータ登録');
                $dao->insertWConditionByCriteria($createDateTime, $requestData, $isShiiresaki);
                //・ログテーブルに保存
                return $dao->insertLogTables($createDateTime, $requestData, $isPreview, $isShiiresaki, $this->getProgramId());
            }, $dao->getConnectionNo());

            //・帳票生成/ダウンロード用バッチを起動： TTP110/TTP110.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TTP110' . DS . 'TTP110.exe ' . $shoriId;
            $this->logger->debug('Ttf110Controller->kickExePreviewOrDownload：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //・バッチエラー時、ログから削除
                $dao->deleteLogTables($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Ttf110Controller->kickExePreviewOrDownload：帳票生成/ダウンロード開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 帳票生成待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/other/ttf110/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        $this->logger->operation('帳票生成待ち合わせ処理');
        $this->logger->debug('Ttf110Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));
        $this->waitPreviewOrDownload(true);
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/other/ttf110/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Ttf110Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));
        $this->waitPreviewOrDownload(false);
    }

    /**
     * 帳票生成帳票生成/ダウンロード待ち合わせ処理。
     *
     * @param bool $isPreview True:帳票出力処理、False:ダウンロード処理
     */
    private function waitPreviewOrDownload(bool $isPreview)
    {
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
        $dao = new Ttf110Dao($this);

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
                    //・ログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Ttf110Controller->waitDownload：帳票生成帳票生成/ダウンロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/other/ttf110/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile(): ?Response
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Ttf110Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Ttf110Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            switch ($sourceType) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($shoriId, $this->getFCMode(), $this->getProgramId());
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Ttf110Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            //TODO: 詳しくは、https://book.cakephp.org/3.0/ja/controllers/request-response.html#cake-response-file を参照
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException $e) {
            $this->logger->error('Ttf110Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Ttf110Controller->downloadFile：ダウンロード失敗：' . $e);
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
     * 企業店舗選択の返却。
     *
     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SHIIRESAKI;
    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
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
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
