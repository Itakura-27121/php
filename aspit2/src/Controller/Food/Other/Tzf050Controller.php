<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Other;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitOtherController;
use App\Controller\Food\Other\Dao\Tzf050Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「ASPIT使用状況測定データダウンロード」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/other/tzf050/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．masterブランチでないことの確認
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tzf050Controller->initialize() の整備（詳細設計を確認してください）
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
 * @version  Rev 24.10.8  V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) 新規作成 by 横尾
 */
class Tzf050Controller extends BaseAspitOtherController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.10.8';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** ﾊﾟﾀｰﾝCD。 */
    const PATTERN_CODE = 1;
    //endregion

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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tzf050Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(21003, 0);

            //・変数初期化処理
            $dao = new Tzf050Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            // マスタ設定がない場合
            if (empty($dao->selectExistPatternList(self::PATTERN_CODE))) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '内部設定マスタに対象データを設定してください。');
                return;
            }

            //・設定リストの取得
            $settingList['minYear'] = date_create()->modify('-1 year')->format('Y');
            $settingList['maxYear'] = date_create()->modify('+2 year')->format('Y');

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tzf050', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tzf050', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'tzf050', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tzf050', 'waitDownload');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DOWNLOAD', 'tzf050', 'loadLayerDownload');

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tzf050Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tzf050Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
        ];
        $dao = new Tzf050Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $meisaiHeaderList = [];
        try {
            $meisaiHeaderList = $dao->selectMeisaiHeaderList(self::PATTERN_CODE);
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

            //・ワークデータのレコードを取得
            $this->logger->debug('Tzf050Controller->loadMeisai：明細画面用のデータを取得');
            $pagingData = $dao->selectSearchMeisai($requestData, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tzf050Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'meisaiHeaderList'));
    }

    /**
     * ダウンロード開始処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Tzf050Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'protoName' => '',
        ];
        $dao = new Tzf050Dao($this);
        $shoriId = '';
        $batchId = '';

        //TODO: 業務要件に応じて実装してください。
        try {
            //・設定リストの取得
            $settingList = $dao->selectSettingList();

            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData, $settingList) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //・ワークデータを登録
                //TODO: 抽出条件を[W_バッチ連携抽出条件]等に登録してexe側でワーク登録するパターンもよくあるので要件に合わせて実装
                $this->logger->debug('Spl020Controller->kickExeDownload：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);
                //・ダウンロードログテーブルに保存
                return $dao->insertDownloadLogTables($createDateTime, $requestData, $settingList, $this->getProgramId());
            }, $dao->getConnectionNo());

            //・ダウンロード用サンプルバッチを起動： SPL070/SPL070.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL070' . DS . 'SPL070.exe ' . $shoriId;
            $this->logger->debug('Tzf050Controller->kickExeDownload：バッチ起動：' . $command);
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
            $this->logger->error('Tzf050Controller->kickExeDownload：ダウンロード開始処理エラー', $e);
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
     * URL:/ASPIT_BASE/food/other/tzf050/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tzf050Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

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
        $dao = new Tzf050Dao($this);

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
            $this->logger->error('Tzf050Controller->waitDownload：ダウンロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * ダウンロードレイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/loadLayerDownload で呼ばれる。
     */
    public function loadLayerDownload()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロードレイヤHTML読み込み処理');
        $this->logger->debug('Tzf050Controller->loadLayerDownload：ダウンロードレイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tzf050Dao($this);
        $downloadLogList = [];
        $downloadCriteriaList = [];
        $downloadKeepDays = 1;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Tzf050Controller->loadHistoryLayer：ダウンロードログテーブルのレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), $downloadKeepDays);
            if ($downloadLogList) {
                $this->logger->debug('Tzf050Controller->loadHistoryLayer：ダウンロード検索条件テーブルのレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), $downloadKeepDays);
            }

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($downloadLogList as $downloadLog) {
                if ($downloadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($downloadLog['作成日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tzf050Controller->loadHistoryLayer：ダウンロードレイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'existsProcessing', 'openTimestamp', 'downloadKeepDays'));

    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile(): ?Response
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Tzf050Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tzf050Dao($this);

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
                $this->logger->error('Tzf050Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            //TODO: 詳しくは、https://book.cakephp.org/3.0/ja/controllers/request-response.html#cake-response-file を参照
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException $e) {
            $this->logger->error('Tzf050Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Tzf050Controller->downloadFile：ダウンロード失敗：' . $e);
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
