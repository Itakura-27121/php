<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKaikakeController;
use App\Controller\Food\Kaikake\Dao\Tkf220Dao;


/**
 * 「買掛締承認」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kaikake/tkf220/ と対応。
 *
 * @category Controller
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 村井
 *           Rev 20.2.17   No.86 「請求書」「買掛承認」の画面仕様変更の件（s-1044）by 田中 瑞也
 */
class Tkf220Controller extends BaseAspitKaikakeController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '20.2.17';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    /** アップロード履歴表示件数　直近100件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 100;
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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }

    /**
     * 検索条件入力初期表示。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf220/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件入力初期表示');
        $this->logger->debug('Tkf220Controller->index：検索条件入力初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(11003, 0);

            //・変数初期化処理
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $searchFormData = [
                'pageLimit'       => self::PAGE_LIMIT_DEFAULT,
                'minYear'         => date_create('now')->modify('-2 year')->format('Y'),
                'maxYear'         => date_create('now')->modify('+2 year')->format('Y'),
                'defaultNengetsu' => substr($this->baseDate, 0, 7),
            ];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tkf220', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_CHECK_ALL', 'tkf220', 'updateCheckAll');
            $this->addJsUrlParameter('URL_UPDATE_SHONIN', 'tkf220', 'updateShonin');

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tkf220Controller->index：検索条件入力初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf220/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tkf220Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => ''
        ];
        $createDateTime = $requestData['createDateTime'];

        try {
            $dao = new Tkf220Dao($this);
            $pagingData = new PagingItem();

            if ($createDateTime === '') {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tkf220Controller->loadMeisai：[WK_買掛締承認]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tkf220Controller->loadMeisai：[WK_買掛締承認]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tkf220Controller->loadMeisai：[WK_買掛締承認]ワークデータのレコードを取得');

            // 表示対象データのうち、売掛金額・差異金額が未取得のものを更新
            $dao->updateWorkCalculated($createDateTime, $requestData['shimeNengetsu'], $pagingData);

            // ワークデータにチェックボックス表示のデータがあるか
            $existMeisaiCheckboxAll = $dao->selectExistMeisaiCheckboxAll($createDateTime);

            // 表示対象外データのチェック有無を取得
            if ($existMeisaiCheckboxAll) {
                $existMeisaiSelectCheck = $dao->selectExistMeisaiSelectCheck($createDateTime, $pagingData);
            } else {
                $existMeisaiSelectCheck = false;
            }

            // 画面表示用のレコードを取得
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

            // 軽減税率開始日を取得
            $newTaxRateStartDate = $dao->selectNewTaxRateStartDate();

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tkf220Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'newTaxRateStartDate', 'existMeisaiCheckboxAll', 'existMeisaiSelectCheck'));
    }

    /**
     * 選択フラグの全選択・全選択解除承認処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf220/updateCheckAll で呼ばれる。
     */
    public function updateCheckAll()
    {
        $this->logger->operation('選択フラグ更新処理');
        $this->logger->debug('Tkf220Controller->updateCheckAll：選択フラグ更新処理' . var_export($this->request->getData(), TRUE));
        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tkf220Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $checked = $requestData['checked'];

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tkf220Controller->updateCheckAll：[WK_買掛締承認]ワークデータ更新');
            $dao->updateWorkCheck($createDateTime, $checked === '1');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('Tkf220Controller->updateCheckAll：選択フラグ更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 承認処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf220/updateShonin で呼ばれる。
     */
    public function updateShonin()
    {
        $this->logger->operation('承認処理');
        $this->logger->debug('Tkf220Controller->updateShonin：承認処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tkf220Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tkf220Controller->updateShonin：[WK_買掛締承認]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $createDateTime, $requestData) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->updateShonin($createDateTime, $requestData['shimeNengetsu'], $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tkf220Controller->updateShonin：承認処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tkf220Controller->updateShonin：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tkf220Controller->updateShonin：承認処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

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
