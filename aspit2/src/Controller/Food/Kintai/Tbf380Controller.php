<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf380Dao;


/**
 * 「マスタ／認証時画像照会」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf380/ と対応。
 *
 * @category Controller
 * @version  Rev 22.6.14  No.196 (株)トリプルアイズ顔認証システム連携機能追加（s-1083） 新規作成 by 吉村
 */
class Tbf380Controller extends BaseAspitKintaiController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '22.6.14';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
     * URL:/ASPIT_BASE/food/kintai/tbf380/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tbf380Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(2018, 0);

            //・変数初期化処理
            $dao = new Tbf380Dao($this);
            $today = date_create_immutable('today');
            $searchFormData = [
                'pageLimit'      => self::PAGE_LIMIT_DEFAULT,
                'minYear'        => $today->modify('-1 year')->format('Y'),
                'maxYear'        => $today->modify('+1 year')->format('Y'),
                'targetDateFrom' => $today->format(DateTimeUtility::DATE),
                'targetDateTo'   => $today->format(DateTimeUtility::DATE),
            ];

            //・必須マスタ存在チェック
            //->勤怠基本マスタ
            if (!$dao->selectExistKintaiMaster($this->getWorkComCode())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
                return;
            }
            //->[M_ﾀｲﾑﾚｺｰﾀﾞｰ]
            if (!$dao->selectExistTimeRecorderMaster($this->getWorkComCode())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'タイムレコーダー'));
                return;
            }
            if (!$dao->selectExistFaceIdentify($this->getWorkComCode())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '勤怠基本マスタで顔認証を使用しない設定となっています。本画面は利用できません。');
                return;
            }
            //->店舗マスタ
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbf380', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_FACE_IMAGE', 'tbf380', 'loadLayerFaceImage');
            $this->addJsUrlParameter('URL_DELETE_MASTER_FACE_IMAGE', 'tbf380', 'deleteMasterFaceImage');
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tbf380Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf380/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tbf380Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'  => '',
            'pageLimit'       => self::PAGE_LIMIT_DEFAULT,
            'imageType'       => 'person',
            'tenpo'           => '',
            'employeeCode'    => '',
            'targetDateRange' => CodeMethod::VALUE,
            'targetDateFrom'  => '',
            'targetDateTo'    => '',
            'identifyResult'  => EnableFilter::ENABLE,
        ];
        $dao = new Tbf380Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tbf380Controller->loadMeisai：[WB_マスタ認証時画像照会]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tbf380Controller->loadMeisai：[WB_マスタ認証時画像照会]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbf380Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 顔画像照会レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf380/loadLayerFaceImage で呼ばれる。
     */
    public function loadLayerFaceImage()
    {
        $this->logger->operation('顔画像照会レイヤHTML読み込み処理');
        $this->logger->debug('Tbf380Controller->loadLayerFaceImage：顔画像照会レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'imageType'      => 'person',
            'createDateTime' => '',
            'rowNumber'      => '0',
        ];
        $dao = new Tbf380Dao($this);
        $row = [];
        $faceImageList = [];

        try {
            //選択行情報の取得
            $row = $dao->selectMeisaiRow($requestData['createDateTime'], $requestData['rowNumber']);
            switch ($requestData['imageType']) {
                case 'person':
                    $patternIdList = $dao->selectPatternIdList($row['企業CD'], $row['社員CD']);
                    foreach ($patternIdList as $patternId) {
                        $faceImageList[] = [
                            'patternId' => $patternId,
                            'fileUrl'   => $this->getPersonImage($row['企業CD'], $row['社員CD'], $patternId),
                        ];
                    }
                    break;
                case 'identify':
                    $faceImageList[] = [
                        'patternId' => '',
                        'fileUrl'   => $this->getIdentityImage($row['企業CD'], $row['社員CD'], $row['認証日時']),
                    ];
                    break;
            }

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbf380Controller->loadLayerFaceImage：顔画像照会レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'row', 'faceImageList'));
    }

    /**
     * 登録されたマスタ顔画像を取得する。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $patternId パターンID
     * @return string 画像URL
     */
    private function getPersonImage(string $kigyoCode, string $shainCode, string $patternId): string
    {
        //TODO API呼んで結果を返す
        return 'http://cos1151/AspFileBackup_Kaihatsu/TBF380/44600000/person/bf2aa053-7fe3-4a5a-9b3a-c4573e4ea4d5.jpeg';
    }

    /**
     * 登録された打刻時顔画像を取得する。
     *
     * @param string $kigyoCode        企業CD
     * @param string $shainCode        社員CD
     * @param string $identifyDateTime 認証日時
     * @return string 画像URL
     */
    private function getIdentityImage(string $kigyoCode, string $shainCode, string $identifyDateTime): string
    {
        //TODO API呼んで結果を返す
        return 'http://cos1151/AspFileBackup_Kaihatsu/TBF380/44600000/person/bf2aa053-7fe3-4a5a-9b3a-c4573e4ea4d5.jpeg';
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf380/deleteMasterFaceImage で呼ばれる。
     */
    public function deleteMasterFaceImage()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('削除処理');
        $this->logger->debug('Tbf380Controller->deleteMasterFaceImage：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $dao = new Tbf380Dao($this);

        //・削除処理
        //TODO: 業務要件に応じて実装してください。
        try {
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf380Controller->deleteMasterFaceImage：削除処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
        return FCMode::NORMAL;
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
            try {
                $dao = new MKigyoDao($this);
                $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            } catch (AspitException $e) {
                $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            }
        }
        return $this->baseDate;
    }

    //endregion
}
