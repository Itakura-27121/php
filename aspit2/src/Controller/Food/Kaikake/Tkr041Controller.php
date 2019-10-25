<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKaikakeController;
use App\Controller\Food\Kaikake\Dao\Tkr041Dao;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「買掛元帳（FC）」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kaikake/tkr041/ と対応。
 *
 * @category Controller
 * @version  Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version  Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
 */
class Tkr041Controller extends BaseAspitKaikakeController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.9.20';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 出力履歴表示日数　直近3日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 3;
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
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr041/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tkr041Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(11001, 0);

            //・変数初期化処理
            $dao = new Tkr041Dao($this);
            $minYear = date_create('today')->modify('-2 year')->format('Y');
            $maxYear = date_create('today')->modify('+1 year')->format('Y');
            //月度フラグ="1"固定
            $getsudoFlg = "1";
            //システム日付の一か月前を取得
            $oneMonthAgo = date_create_immutable('today -1 month')->format(DateTimeUtility::DATE);
            //ログイン企業情報取得
            $itemKigyo = $dao->selectItemKigyo();
            //月度・開始日／終了日の取得
            $getsudo = $this->getGetsudo($oneMonthAgo, $itemKigyo['締日'], $getsudoFlg);
            $getsudoDate = $this->getGetsudoDateByDate($oneMonthAgo, $itemKigyo['締日']);
            $searchFormData = [
                'targetGetsudo'              => $getsudo,
                'targetDateFrom'             => $getsudoDate['from'],
                'targetDateTo'               => $getsudoDate['to'],
                'meisaiOutputContentsMethod' => '4',
            ];

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            $notExistsListName = $dao->selectNotExistsListName($criteria);
            if ($notExistsListName !== '') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, $notExistsListName));
                return;
            };

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_PREVIEW', 'tkr041', 'preview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tkr041', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tkr041', 'loadHistoryLayer');
            $this->addJsUrlParameter('URL_GET_KIGYO_SHIIRE_DATA', 'tkr041', 'getItemListKigyoShiire');

            $this->addJsStringParameter('LOGON_TARGET_GETSUDO', $getsudo);
            $this->addJsStringParameter('LOGON_TARGET_DATE_FROM', $getsudoDate['from']);
            $this->addJsStringParameter('LOGON_TARGET_DATE_TO', $getsudoDate['to']);

            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'minYear', 'maxYear'));
        } catch (AspitException $e) {
            $this->logger->error('Tkr041Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $e->getMessage());
        }
    }

    /**
     * 企業、仕入先企業情報のデータ取得処理
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr041/getItemListKigyoShiire で呼ばれる。
     */
    public function getItemListKigyoShiire()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('tkr041Controller->getItemListKigyoShiire： 企業、仕入先企業情報のデータ取得処理');
        //システム日付の一か月前を取得
        $oneMonthAgo = date_create_immutable('today -1 month')->format(DateTimeUtility::DATE);
        //月度フラグ="1"固定
        $getsudoFlg = "1";
        $list = [];
        $resultCode = CODE_SUCCESSFUL;
        // データ取得処理
        try {
            $dao = new Tkr041Dao($this);
            $getItemList = $dao->selectItemKigyoShiire($this->getAspitSession()->workComCode(), $oneMonthAgo, $getsudoFlg);
            foreach ($getItemList as $key => $item) {
                $list[$key] = [
                    'kigyoCode'                    => $item['企業CD'],
                    'shiiresakiCode'               => $item['仕入先CD'],
                    'kigyoShimeDay'                => $item['企業締日'],
                    'shiiresakiShimeDay'           => $item['仕入先締日'],
                    'shimeNengetsu'                => $item['締年月'],
                    'kigyoGetsudo'                 => $item['選択企業月度'],
                    'kigyoGetsudoFromTo'           => $item['選択企業月度範囲'],
                    'shiiresakiKigyoGetsudo'       => $item['選択仕入先企業月度'],
                    'shiiresakiKigyoGetsudoFromTo' => $item['選択仕入先企業月度範囲'],
                ];
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("tkr041Controller->getItemListKigyoShiire失敗：呼び出し元：%s\nエラー情報：\n%s", $this->referer(), strval($e)));
            $resultCode = $e->getCode();
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('list', 'resultCode'));
    }

    /**
     * 帳票生成。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr041/preview で呼ばれる。
     */
    public function preview()
    {
        $this->logger->operation('帳票生成');
        $this->logger->debug('Tkr041Controller->preview：帳票生成' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tkr041Dao($this);
        $shoriId = '';
        $batchId = '';

        //画面から検索値を取得
        $requestData = $this->request->getData();

        try {
            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //・[L_プレビューログF], [L_プレビュー検索条件F] 登録処理と処理IDの取得
                $shoriId = $dao->insertPreviewLogTables($createDateTime, $requestData, $this->getProgramId());
                //帳票出力用のワーク作成
                $dao->insertWorkForPdf($createDateTime, $requestData, $this->getFCMode(), $this->getTenpoKubun(), $this->getBaseDate());
                return $shoriId;
            }, $dao->getConnectionNo());

            //バッチ起動
            $command = AspitPath::getPathOfBatchDotNet() . '\TKP050\TKP050.exe ' . $shoriId;
            $this->logger->debug('Tkr040Controller->preview：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deletePreviewLogTables($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tkr041Controller->preview：帳票生成エラーー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 帳票生成待ち合わせ。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr041/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tkr041Controller->waitPreview：帳票生成待ち合わせ' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        $dao = new Tkr041Dao($this);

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
            $this->logger->error('Tkr041Controller->waitDownload：プレビュー待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 出力履歴レイヤーHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr041/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('出力履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Tkr041Controller->loadHistoryLayer：出力履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tkr041Dao($this);
        $keepDays = Tkr041Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Tkr041Controller->loadHistoryLayer：ダウンロードログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $keepDays);
            if ($previewLogList) {
                $this->logger->debug('Tkr041Controller->loadHistoryLayer：ダウンロード検索条件テーブルのレコード取得');
                $previewCriteriaList = $dao->selectPreviewCriteria($this->getFCMode(), $keepDays);
            }

            //・現在日時から１時間以内に開始された未処理レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($previewLogList as $previewLog) {
                if ($previewLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($previewLog['作成日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            //・消費税計算方法切替月度がM_ｺﾝﾄﾛｰﾙ.軽減税率開始日の年月ではない仕入先の存在有無を判定する
            $taxCalcGetsudoChangedShiiresakiExistFlg = $dao->selectExistFlgCalcGetsudoChangedShiiresaki();

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tkr041Controller->loadHistoryLayer：出力履歴レイヤーHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'keepDays','taxCalcGetsudoChangedShiiresakiExistFlg'));
    }

    /**
     * 帳票ファイルダウンロード。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr041/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile()
    {
        $this->logger->operation('帳票ファイルダウンロード');
        $this->logger->debug('Tkr041Controller->downloadFile：帳票ファイルダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tkr041Dao($this);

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
                $this->logger->error('Tkr041Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitException $e) {
            $this->logger->error('Tkr041Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Tkr041Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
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
        return FcMode::FC_SEE;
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
        }
        return $this->baseDate;
    }

    //endregion
}
