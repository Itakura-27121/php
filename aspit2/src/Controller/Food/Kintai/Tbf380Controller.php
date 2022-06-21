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
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Component\AspitAuthComponent;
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
            $authenticationMethodFlags = $dao->selectAuthenticationMethodFlagsFromTimeRecorderMaster($this->getWorkComCode());
            if (!$this->notEmpty($authenticationMethodFlags)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'タイムレコーダー'));
                return;
            }
            if (!in_array('4', $authenticationMethodFlags) && !in_array('5', $authenticationMethodFlags)) {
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
            $this->addJsUrlParameter('URL_DELETE_MASTER_FACE_IMAGE', 'aize', 'deletePerson', 'food/api');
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
        $message = '';
        $dakokuMessage = '';

        try {
            //選択行情報の取得
            $row = $dao->selectMeisaiRow($requestData['createDateTime'], $requestData['rowNumber']);
            switch ($requestData['imageType']) {
                case 'person':
                    $patternIdList = $dao->selectPatternIdList($row['企業CD'], $row['社員CD']);
                    foreach ($patternIdList as $patternId) {
                        try {
                            $faceImageList[] = [
                                'patternId' => $patternId,
                                'fileUrl'   => $this->getPersonImage($row['企業CD'], $row['社員CD'], $patternId),
                            ];
                        } catch (AspitException $e) {
                            $this->logger->error('Tbf380Controller->loadLayerFaceImage：マスタ顔画像取得エラー', $e);
                        }
                    }
                    if (empty($faceImageList)) {
                        $message = 'マスタ顔画像が登録されていません';
                    }
                    break;
                case 'identify':
                    if ($row['打刻日時']) {
                        $dakokuMessage = sprintf('この認証後%sに打刻を行っています。', $requestData['打刻日時']);
                    } else {
                        if ($row['認証成否フラグ']) {
                            $dakokuMessage = 'この認証後、打刻は行われていません。';
                        } else {
                            $dakokuMessage = 'この認証は失敗しています。';
                        }
                    }
                    try {
                        $faceImageList[] = [
                            'patternId' => '',
                            'fileUrl'   => $this->getIdentityImage($row['企業CD'], $row['社員CD'], $row['認証日時']),
                        ];
                    } catch (AspitException $e) {
                        $this->logger->error('Tbf380Controller->loadLayerFaceImage：認証時顔画像取得エラー', $e);
                        $message = '認証時顔画像が登録されていません';
                    }
                    break;
            }

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $this->logger->error('Tbf380Controller->loadLayerFaceImage：顔画像照会レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'row', 'faceImageList', 'message', 'dakokuMessage'));
    }

    /**
     * 登録されたマスタ顔画像を取得する。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $patternId パターンID
     * @return string 画像URL
     * @throws AspitException API呼び出し失敗時
     */
    private function getPersonImage(string $kigyoCode, string $shainCode, string $patternId): string
    {
        return $this->getImageUrl(AspitPath::getBaseUrlOfPhp() . '/food/api/aize/get-person-image?kigyoCode=' . urlencode($kigyoCode) . '&shainCode=' . urlencode($shainCode) . '&patternId=' . urlencode($patternId));
    }

    /**
     * 登録された打刻時顔画像を取得する。
     *
     * @param string $kigyoCode              企業CD
     * @param string $shainCode              社員CD
     * @param string $identificationDateTime 認証日時
     * @return string 画像URL
     * @throws AspitException API呼び出し失敗時
     */
    private function getIdentityImage(string $kigyoCode, string $shainCode, string $identificationDateTime): string
    {
        return $this->getImageUrl(AspitPath::getBaseUrlOfPhp() . '/food/api/aize/get-identify-image?kigyoCode=' . urlencode($kigyoCode) . '&shainCode=' . urlencode($shainCode) . '&identificationDateTime=' . urlencode($identificationDateTime));
    }

    /**
     * 画像取得APIの呼び出し処理。
     *
     * @param string $url URL
     * @return string 画像URL
     * @throws AspitException API呼び出し失敗時
     */
    private function getImageUrl(string $url): string
    {
        $this->logger->debug('Tbf380Controller->getImageUrl()：' . $url);
        $curl = curl_init();
        try {
            $cookie = [];
            $cookie[] = AspitAuthComponent::COOKIE_ASPIT_ID . '=' . $this->Cookie->read(AspitAuthComponent::COOKIE_ASPIT_ID) . ';';
            $cookie[] = AspitAuthComponent::COOKIE_SESSION_UPDATE . '=' . $this->Cookie->read(AspitAuthComponent::COOKIE_SESSION_UPDATE) . ';';
            $cookie[] = AspitAuthComponent::COOKIE_MENU_ID . '=' . $this->Cookie->read(AspitAuthComponent::COOKIE_MENU_ID) . ';';
            $header = ['Cookie: ' . implode(' ', $cookie)];
            $options = [
                CURLOPT_URL            => $url,
                CURLOPT_CUSTOMREQUEST  => 'GET',
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => $header,
            ];
            curl_setopt_array($curl, $options);
            $apiResult = curl_exec($curl);

            if ($apiResult === false) {
                //API呼び出し失敗
                throw new AspitException(curl_error($curl));
            }
            $responseCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            //$this->logger->debug('AizeController->callAizeApi：RESPONSE_CODE=' . $responseCode);
            if ($responseCode >= 200 && $responseCode < 400) {
                $apiResponse = json_decode($apiResult, true);
                if ($apiResponse['result']) {
                    return $apiResponse['fileUrl'];
                } else {
                    throw new AspitException($apiResponse['resultMessage']);
                }
            } else {
                throw new AspitException($apiResult);
            }
        } finally {
            curl_close($curl);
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
