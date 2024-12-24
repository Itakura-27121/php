<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKaikakeController;
use App\Controller\Food\Kaikake\Dao\Tkr040Dao;


/**
 * 「買掛元帳」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kaikake/tkr040/ と対応。
 *
 * @category Controller
 * @version  Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version  Rev 19.6.26  No.18_015 軽減税率対応(s-57) バッチ呼び出し部分の実装など by 松尾
 * @version  Rev 23.3.9  V2A9-419 iOS16・Android12対応(s-1161) by 川上
 * @version  Rev 23.6.22  V2A9-464 適格請求書事業者管理機能の追加（s-1213） by 吉田
 * @version  Rev 24.12.17  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303） by 吉田
 */
class Tkr040Controller extends BaseAspitKaikakeController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.12.17';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 出力履歴表示日数 直近3日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 3;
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
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr040/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tkr040Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(11001, 0);

            //・変数初期化処理
            $dao = new Tkr040Dao($this);
            $minYear = date_create('today')->modify('-2 year')->format('Y');
            $maxYear = date_create('today')->modify('+1 year')->format('Y');
            $today = date_create_immutable('today');
            $itemKigyo = $dao->selectItemKigyo();
            $getsudo = $this->getGetsudo($today->format(DateTimeUtility::DATE), $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
            $getsudoDate = $this->getGetsudoDateByDate($today->format(DateTimeUtility::DATE), $itemKigyo['決算日']);
            $searchFormData = [
                'targetGetsudo'              => $getsudo,
                'targetDateFrom'             => $getsudoDate['from'],
                'targetDateTo'               => $getsudoDate['to'],
                'meisaiOutputContentsMethod' => '1',
                'kingakuDisplayKubun'        => '0',
            ];

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                $criteria += ['tenpoCode' => $this->getWorkBrcCode()];
            }
            $notExistsListName = $dao->selectNotExistsListName($criteria);
            if ($notExistsListName !== '') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, $notExistsListName));
                return;
            };
            //・設定リストの取得
            $settingList = $dao->selectSettingList();

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_PREVIEW', 'tkr040', 'preview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tkr040', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tkr040', 'loadHistoryLayer');
            $this->addJsBoolParameter('IS_TENPO', $this->isTenpo());
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);


            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'searchFormData', 'minYear', 'maxYear'));
        } catch (AspitException $e) {
            $this->logger->error('Tkr040Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $e->getMessage());
        }
    }

    /**
     *  帳票生成処理
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr040/preview で呼ばれる。
     */
    public function preview()
    {
        $this->logger->operation('帳票生成処理');
        $this->logger->debug('Tkr040Controller->preview：帳票生成処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $dao = new Tkr040Dao($this);
        $shoriId = '';
        $batchId = '';

        //画面から検索値を取得
        $requestData = $this->request->getData()
            + [
                'subtotalKamokuCheckBox' => '0',
                'subtotalTenpoCheckBox'  => '0',
                'subtotalBumonCheckBox'  => '0',
                'subtotalGyotaiCheckBox' => '0',
                'subtotalChikuCheckBox'  => '0',
                'subtotalDenpyoCheckBox' => '0',
                'subtotalEigyoushoCheckBox' => '0',
            ];

        try {
            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //・設定リストの取得
                $settingList = $dao->selectSettingList();
                $settingList += [
                    'isTenpo' => $this->isTenpo(),
                ];

                //[L_プレビューログF], [L_プレビュー検索条件F] 登録処理と処理IDの取得
                $shoriId = $dao->insertPreviewLogTables($createDateTime, $requestData, $settingList, $this->getProgramId());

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
            $this->logger->error('Tkr040Controller->preview：帳票生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 帳票生成待ち合わせ。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr040/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tkr040Controller->waitPreview：帳票生成待ち合わせ' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tkr040Dao($this);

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
            $this->logger->error('Tkr040Controller->waitDownload：プレビュー待ち合わせ処理エラー', $e);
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
     * URL:/ASPIT_BASE/food/kaikake/tkr040/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('出力履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Tkr040Controller->loadHistoryLayer：出力履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tkr040Dao($this);
        $keepDays = Tkr040Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Tkr040Controller->loadHistoryLayer：プレビューログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $keepDays);
            if ($previewLogList) {
                $this->logger->debug('Tkr040Controller->loadHistoryLayer：プレビュー検索条件テーブルのレコード取得');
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
            $this->logger->error('Tkr040Controller->loadHistoryLayer：出力履歴レイヤーHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'keepDays', 'taxCalcGetsudoChangedShiiresakiExistFlg'));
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
