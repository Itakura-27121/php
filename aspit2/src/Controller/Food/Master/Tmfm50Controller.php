<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfm50Dao;


/**
 * 「日報内訳・明細入力マスタ(POS非連動)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfm50/ と対応。
 *
 *
 * @category Controller
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */
class Tmfm50Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '22.9.20';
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
        //スマホは対応不可
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 初期表示画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('初期表示画面初期表示');
        $this->logger->debug('Tmfm50Controller->index：初期表示画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13076, 0);

            //・変数初期化処理
            $dao = new Tmfm50Dao($this);

            //・必須マスタ存在チェック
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
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfm50', 'loadMeisai');
            $this->addJsUrlParameter('URL_GET_VALIDATE_UPDATE', 'tmfm50', 'getValidateUpdate');
            $this->addJsUrlParameter('URL_UPDATE_INPUT_CATEGORY_SETTINGS', 'tmfm50', 'updateInputCategorySettings');
            $this->addJsUrlParameter('URL_UPDATE_OUTPUT_CATEGORY_SETTINGS', 'tmfm50', 'updateOutputCategorySettings');
            $this->addJsUrlParameter('URL_LOAD_LAYER_VIEW_03', 'tmfm50', 'loadLayerView03');
            $this->addJsUrlParameter('URL_LOAD_LAYER_VIEW_05', 'tmfm50', 'loadLayerView05');
            $this->addJsUrlParameter('URL_LOAD_LAYER_VIEW_04', 'tmfm50', 'loadLayerView04');
            $this->addJsUrlParameter('URL_LOAD_LAYER_VIEW_06', 'tmfm50', 'loadLayerView06');
            $this->addJsUrlParameter('URL_INSERT_CATEGORY_MEISAI', 'tmfm50', 'insertCategoryMeisai');
            $this->addJsUrlParameter('URL_INSERT_OUTPUT_CATEGORY_GROUP', 'tmfm50', 'insertOutputCategoryGroup');

        } catch (AspitException $e) {
            $this->logger->error('Tmfm50Controller->index：初期表示画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細表示処理HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理HTML読み込み処理');
        $this->logger->debug('Tmfm50Controller->loadMeisai：明細表示処理HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'fcMode'         => $this->getFCMode(),
            'baseDate'       => $this->getBaseDate()
        ];
        $dao = new Tmfm50Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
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
                $requestData['tenpoCodeList'] = explode(',', $requestData['tenpoCodeList']);
            }

            //・明細データを取得
            $this->logger->debug('Tmfm50Controller->loadMeisai：明細データを取得');
            $pagingData = $dao->selectPageData_Tenpo($requestData, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm50Controller->loadMeisai：データ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 入力設定更新前チェック処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/getValidateUpdate で呼ばれる。
     */
    public function getValidateUpdate()
    {
        $this->logger->operation('入力設定更新前チェック処理');
        $this->logger->debug('Tmfm50Controller->getValidateUpdate：入力設定更新前チェック処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm50Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = '';
        $categoryCodeList = [];

        //削除チェックされているカテゴリコードを配列に格納
        for ($xIdx = 0; $xIdx < $requestData['preDetailCount']; $xIdx++) {
            if ($requestData['delete_loadLayerView03_' . $xIdx]) {
                $categoryCodeList[] = $requestData['categoryCode_loadLayerView03_' . $xIdx];
            }
        }

        if ($categoryCodeList) {
            //削除チェックがあった場合、使用中チェックを実施
            try {
                if ($dao->selectExistOutputSetting($requestData['tenpoCode_loadLayerView03'], $categoryCodeList)) {
                    $resultCode = CODE_DELETE_FAILED;
                    $resultMessage = '営業日報出力設定のカテゴリ集計設定で使用されているため削除できません。';
                }
            } catch (AspitException $e) {
                $this->logger->error('Tmfm50Controller->getValidateUpdate：入力設定更新前チェック処理エラー', $e);
                $resultCode = $e->getCode();
                $resultMessage = $e->getMessage();
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 入力設定更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/updateInputCategorySettings で呼ばれる。
     */
    public function updateInputCategorySettings()
    {
        $this->logger->operation('入力設定更新処理');
        $this->logger->debug('Tmfm50Controller->updateInputCategorySettings：入力設定更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm50Dao($this);
        $tenpoCodeFrom = '0';
        $copyFlag = $requestData['copyFlag'] === "1";
        if ($copyFlag) {
            $tenpoCodeFrom = $requestData['tenpoCode_loadLayerView03'];
            $tenpoCode = $requestData['copyToTenpo_loadLayerView03'];
        } else {
            $tenpoCode = $requestData['tenpoCode_loadLayerView03'];
        }


        //・更新処理
        try {
            //・ワークデータ更新
            if ($requestData['insertFlag']) {
                $this->logger->debug('Tmfm50Controller->updateInputCategorySettings：[WM_営業日報内訳カテゴリ明細]ワークデータ更新');
                $dao->updateWorkByInputRequestData($requestData);
            }

            //・トランザクションテーブルの更新
            list($inputSettingCount, $outputSettingCount) = $this->transaction(function () use ($dao, $requestData, $tenpoCode, $tenpoCodeFrom, $copyFlag) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $inputSettingCount = $dao->updateInputCategory($requestData, $tenpoCode, $updateDateTime);
                if ($copyFlag) {
                    $outputSettingCount = $dao->copyOutputCategorySettings($tenpoCode, $updateDateTime, $tenpoCodeFrom);
                } else {
                    $outputSettingCount = 0;
                }
                return [$inputSettingCount, $outputSettingCount];
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfm50Controller->updateInputCategorySettings：入力設定更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            if ($inputSettingCount > 0) {
                $existInputSettings = true;
            } else {
                $existInputSettings = false;
            }
            if ($outputSettingCount > 0) {
                $existOutputSettings = true;
            } else {
                $existOutputSettings = false;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfm50Controller->updateInputCategorySettings：入力設定更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $existInputSettings = false;
            $existOutputSettings = false;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'existInputSettings', 'existOutputSettings', 'tenpoCode', 'copyFlag'));
    }

    /**
     * 出力設定更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/updateOutputCategorySettings で呼ばれる。
     */
    public function updateOutputCategorySettings()
    {
        $this->logger->operation('出力設定更新処理');
        $this->logger->debug('Tmfm50Controller->updateOutputCategorySettings：出力設定更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm50Dao($this);
        $tenpoCode = $requestData['tenpoCode_loadLayerView05'];

        //・更新処理
        try {
            //・ワークデータ更新
            if ($requestData['insertFlag']) {
                $this->logger->debug('Tmfm50Controller->updateOutputCategorySettings：[WM_営業日報内訳出力カテゴリ集計設定]ワークデータ更新');
                $dao->updateWorkByOutputRequestData($requestData);
            }

            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateOutputCategory($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfm50Controller->updateOutputCategorySettings：出力設定更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            if ($rowCount > 0) {
                $existOutputSettings = true;
            } else {
                $existOutputSettings = false;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfm50Controller->updateOutputCategorySettings：出力設定更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $existOutputSettings = false;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'existOutputSettings', 'tenpoCode'));
    }

    /**
     * 入力設定登録用レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/loadLayerView03 で呼ばれる。
     */
    public function loadLayerView03()
    {
        $this->logger->operation('入力設定登録用レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm50Controller->loadLayerView03：入力設定登録用レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmfm50Dao($this);
        $copyTenpoList = [];
        $settingList = [];
        $requestData = $this->request->getData();
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        $tenpoName = '';

        try {
            //店舗名取得
            if ($requestData['tenpoCode'] > 0) {
                $tenpoName = $dao->selectTenpoName($requestData['tenpoCode']);
            } else {
                $tenpoName = '企業基本設定';
            }
            //ワークテーブル作成
            $dao->createWorkCategoryMeisai($createDateTime, $requestData['tenpoCode']);
            //画面表示に必要な情報の取得
            $copyTenpoList = $dao->selectCopyTenpoList($requestData['tenpoCode']);
            $settingList = $dao->selectInputSettingList($requestData['tenpoCode']);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "";
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm50Controller->loadLayerView03：入力設定登録用レイヤHTML読み込み処理エラー', $e);
            $resultCode = CODE_NO_RECORD;
            $resultMessage = "";
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm50Controller->loadLayerView03：入力設定登録用レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //・画面固有View変数の初期化
        //CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'resultMessage', 'settingList', 'requestData', 'copyTenpoList', 'tenpoName', 'createDateTime'));
    }

    /**
     * 出力設定登録用レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/loadLayerView05 で呼ばれる。
     */
    public function loadLayerView05()
    {
        $this->logger->operation('出力設定登録用レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm50Controller->loadLayerView05：出力設定登録用レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmfm50Dao($this);
        $settingList = [];
        $requestData = $this->request->getData();
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        $tenpoName = '';

        try {
            //店舗名取得
            if ($requestData['tenpoCode'] > 0) {
                $tenpoName = $dao->selectTenpoName($requestData['tenpoCode']);
            } else {
                $tenpoName = '企業基本設定';
            }
            //ワークテーブル作成
            $dao->createWorkOutputCategorySettings($createDateTime, $requestData['tenpoCode']);
            //画面表示に必要な情報の取得
            $settingList = $dao->selectOutputSettingList($requestData['tenpoCode']);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "";
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfm50Controller->loadLayerView03：出力設定登録用レイヤHTML読み込み処理エラー', $e);
            $resultCode = CODE_NO_RECORD;
            $resultMessage = "";
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm50Controller->loadLayerView05：出力設定登録用レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //・画面固有View変数の初期化
        //CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'resultMessage', 'settingList', 'requestData', 'tenpoName', 'createDateTime'));
    }

    /**
     * 事前明細項目登録用レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/loadLayerView04 で呼ばれる。
     */
    public function loadLayerView04()
    {
        $this->logger->operation('事前明細項目登録用レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm50Controller->loadLayerView04：事前明細項目登録用レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmfm50Dao($this);
        $requestData = $this->request->getData();
        $settingList = [];
        try {
            //画面表示に必要な情報の取得
            $settingList = $dao->selectMeisaiSettingList($requestData['createDateTime'], $requestData['index']);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "";
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm50Controller->loadLayerView04：事前明細項目登録用レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'requestData', 'settingList'));
    }

    /**
     * カテゴリ集計設定登録用レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/loadLayerView06 で呼ばれる。
     */
    public function loadLayerView06()
    {
        $this->logger->operation('カテゴリ集計設定登録用レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm50Controller->loadLayerView06：カテゴリ集計設定登録用レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm50Dao($this);
        $settingList = [];
        $categoryList = [];

        try {
            //画面表示に必要な情報の取得
            $settingList = $dao->selectOutputGroupSettingList($requestData['createDateTime'], $requestData['index']);
            $categoryList = $dao->selectCategoryList($requestData['tenpoCode']);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "";
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm50Controller->loadLayerView06：カテゴリ集計設定登録用レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'requestData', 'settingList', 'categoryList'));
    }

    /**
     * 事前明細項目一時保存処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/insertCategoryMeisai で呼ばれる。
     */
    public function insertCategoryMeisai()
    {
        $this->logger->operation('事前明細項目一時保存処理');
        $this->logger->debug('Tmfm50Controller->insertCategoryMeisai：事前明細項目一時保存処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm50Dao($this);

        //・登録処理
        try {
            $meisaiCount = $dao->insertWorkTempCategoryMeisai($requestData);

            $this->logger->debug('Tmfm50Controller->insertCategoryMeisai：事前明細項目一時保存処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '一時保存しました。一時保存の内容は、入力カテゴリ設定画面の登録時に本登録が行われます。';
        } catch (AspitException $e) {
            $this->logger->error('Tmfm50Controller->insertCategoryMeisai：事前明細項目一時保存処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $meisaiCount = '';
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'meisaiCount'));
    }

    /**
     * 出力カテゴリ集計設定一時保存処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm50/insertOutputCategoryGroup で呼ばれる。
     */
    public function insertOutputCategoryGroup()
    {
        $this->logger->operation('出力カテゴリ集計設定一時保存処理');
        $this->logger->debug('Tmfm50Controller->insertOutputCategoryGroup：出力カテゴリ集計設定一時保存処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm50Dao($this);

        //・登録処理
        try {
            //・トランザクションテーブルへの登録

            $dao->insertWorkTempCategoryGroup($requestData);

            $this->logger->debug('Tmfm50Controller->insertOutputCategoryGroup：出力カテゴリ集計設定一時保存処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '一時保存しました。一時保存の内容は、出力カテゴリ設定画面の登録時に本登録が行われます。';
            $meisaiGroupNameList = $dao->selectMeisaiGroupName($requestData);
        } catch (AspitException $e) {
            $this->logger->error('Tmfm50Controller->insertOutputCategoryGroup：出力カテゴリ集計設定一時保存処理処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $meisaiGroupNameList = [];
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'meisaiGroupNameList'));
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
        return TenpoKubun::TENPO;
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
