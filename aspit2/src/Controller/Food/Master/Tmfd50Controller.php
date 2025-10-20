<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfd50Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「FC管理マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfd50/ と対応。
 *
 * @category Controller
 * @version  Rev 23.6.16  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 鷺山
 * @version  Rev 24.1.22  V2A9-862 FC請求の適格請求書対応（２次）（s-1264） by 阿部
 * @version  Rev 25.4.14  V2A9-1105 スマートフォン・タブレット端末のAndroid14対応（s-1366 by メーダーヴィ
 * @version  Rev 25.6.30  V2A9-1188 FC請求書への印影登録（s-1403） by 高柳
 * @version  Rev 25.10.17 V2A9-1273 印影アップロード後に請求書発行エラー(help-14650) by 高柳
 */
class Tmfd50Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.10.17';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 許可拡張子のリスト */
    const EXTENSION_LIST = ['.png'];
    /** アップロードファイル上限サイズ(MByte)。 */
    const LIMIT_SIZE_MB = 3;
    /** アップロードファイル名上限(全角文字数)。 */
    const LIMIT_FILENAME_LENGTH = 100;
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
     * URL:/ASPIT_BASE/food/master/tmfd50/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmfd50Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13074, 0);

            //・変数初期化処理
            $searchFormData = [
                'pageLimit' => self::PAGE_LIMIT_DEFAULT,
            ];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfd50', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_FC_KANRI_MASTER', 'tmfd50', 'updateFcKanriMaster');
            $this->addJsUrlParameter('URL_UPDATE_FC_KANRI_MASTER_FC_TENPO_CONFIG', 'tmfd50', 'updateFcKanriMasterFcTenpoConfig');
            $this->addJsUrlParameter('URL_DELETE_FC_KANRI_MASTER_FC_TENPO_CONFIG', 'tmfd50', 'deleteFcKanriMasterFcTenpoConfig');
            $this->addJsUrlParameter('URL_LOAD_LAYER_FC_KANRI_MASTER', 'tmfd50', 'loadLayerFcKanriMaster');
            $this->addJsUrlParameter('URL_LOAD_LAYER_FC_TENPO_LIST', 'tmfd50', 'loadLayerFcTenpoList');
            $this->addJsUrlParameter('URL_LOAD_LAYER_FC_KANRI_MASTER_FC_TENPO_CONFIG', 'tmfd50', 'loadLayerFcKanriMasterFcTenpoConfig');
            $this->addJsUrlParameter('URL_LOAD_LAYER_CHOICE_SHIIRESAKI', 'tmfd50', 'loadLayerChoiceShiiresaki');
            $this->addJsUrlParameter('URL_GET_SETTING_LIST', 'tmfd50', 'getSettingList');
            $this->addJsUrlParameter('URL_LOAD_LAYER_IMAGE', 'tmfd50', 'loadLayerImage');
            $this->addJsUrlParameter('URL_UPLOAD_FILE', 'tmfd50', 'uploadFile');
            $this->addJsUrlParameter('URL_DELETE_FILE', 'tmfd50', 'deleteFile');

            $this->addJsNumberParameter('LIMIT_FILENAME_LENGTH', self::LIMIT_FILENAME_LENGTH);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfd50Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmfd50Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'     => '',
            'page'               => '1',
            'limit'              => '',
            'fcSeeKigyoCodeFrom' => 0,
            'fcSeeKigyoCodeTo'   => 99999999,
            'fcSeeKigyoName'     => '',
            'setting'            => ExistsFilter::ALL,
        ];
        $dao = new Tmfd50Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tmfd50Controller->loadMeisai：[W_FC管理]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                //更新処理後の再表示の場合、ページを維持する。
                $pagingData->limit = ($requestData['limit'] ? (int)$requestData['limit'] : (int)$requestData['pageLimit']);
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
            }
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfd50Controller->loadMeisai：[W_FC管理]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfd50Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/updateFcKanriMaster で呼ばれる。
     */
    public function updateFcKanriMaster()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfd50Controller->updateFcKanriMaster：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'seikyuOutputUnit'         => '0',
                'seikyuMotoInfoCheckbox1'  => '0',
                'seikyuMotoInfoCheckbox2'  => '0',
                'seikyuMotoInfoCheckbox3'  => '0',
                'paymentDayRadio'          => '0',
                'outputType'               => '1',
                'taxCalculateMethod'       => '1',
                'hasuShori'                => '1',
                'taxCalculateUnit'         => '1',
                'sumHasuDigit'             => '1',
                'sumHasuShori'             => '1',
                'sumOutputUnit_date'       => '0',
                'sumOutputUnit_shiiresaki' => '0',
                'sumOutputUnit_tenpo'      => '0',
                'pageBreak_shiiresaki'     => '0',
                'pageBreak_tenpo'          => '0',
                'pageBreak_total'          => '0',
                'headerDisplay'            => '1',
                'royaltyUriage'            => '0',
                'royaltyHasuDigit'         => '1',
                'royaltyHasuShori'         => '1',
            ];
        $dao = new Tmfd50Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //FC管理2023マスタ更新
                $rowCount = $dao->updateFCKanri($requestData, $updateDateTime);
                //FC個別請求設定2023マスタ更新
                $dao->updateFCSeikyuSetting($requestData, $updateDateTime);
                //FC課金対象外仕入先2023マスタ更新
                $dao->updateFCNotTargetShiiresaki($requestData, $updateDateTime);
                return $rowCount;
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmfd50Controller->updateFcKanriMaster：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmfd50Controller->updateFcKanriMaster：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfd50Controller->updateFcKanriMaster：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->withType('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/updateFcKanriMasterFcTenpoConfig で呼ばれる。
     */
    public function updateFcKanriMasterFcTenpoConfig()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfd50Controller->updateFcKanriMasterFcTenpoConfig：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'seikyuInfoUseOptions'                                 => '0',
                'royaltyUseOptions'                                    => '0',
                'royaltyUriage_loadLayerFcKanriMasterFcTenpoConfig'    => '0',
                'royaltyHasuDigit_loadLayerFcKanriMasterFcTenpoConfig' => '1',
                'royaltyHasuShori_loadLayerFcKanriMasterFcTenpoConfig' => '1',
                'eachSeikyuSettingUseOptions'                          => '0',
            ];
        $dao = new Tmfd50Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //M_FC管理2023_店舗単位 更新
                $rowCount = $dao->updateFCKanriFcTenpoConfig($requestData, $updateDateTime);
                //M_FC個別請求設定2023_店舗単位 更新
                $dao->updateFCSeikyuSettingFcTenpoConfig($requestData, $updateDateTime);
                return $rowCount;
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmfd50Controller->updateFcKanriMasterFcTenpoConfig：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmfd50Controller->updateFcKanriMasterFcTenpoConfig：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfd50Controller->updateFcKanriMasterFcTenpoConfig：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->withType('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * ＦＣ管理マスタ設定（店舗設定）削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/deleteFcKanriMasterFcTenpoConfig で呼ばれる。
     */
    public function deleteFcKanriMasterFcTenpoConfig()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfd50Controller->deleteFcKanriMasterFcTenpoConfig：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfd50Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの削除
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                //M_FC管理2023_店舗単位 削除
                $rowCount = $dao->deleteFCKanriFcTenpoConfig($requestData);
                //M_FC個別請求設定2023_店舗単位 削除
                $dao->deleteFCSeikyuSettingFcTenpoConfig($requestData);

                return $rowCount;
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmfd50Controller->deleteFcKanriMasterFcTenpoConfig：削除処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmfd50Controller->deleteFcKanriMasterFcTenpoConfig：削除処理データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfd50Controller->deleteFcKanriMasterFcTenpoConfig：削除処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->withType('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * FC管理マスタメンテレイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/loadLayerFcKanriMaster で呼ばれる。
     */
    public function loadLayerFcKanriMaster()
    {
        $this->logger->operation('FC管理マスタメンテレイヤHTML読み込み処理');
        $this->logger->debug('Tmfd50Controller->loadLayerFcKanriMaster：FC管理マスタメンテレイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'fcSeeKigyoCode' => '0',
                'fcSeeKigyoName' => '',
            ];
        $dao = new Tmfd50Dao($this);
        $fcSeeKigyoCode = $requestData['fcSeeKigyoCode'];
        $fcSeeKigyoName = $requestData['fcSeeKigyoName'];

        $fcKanriList = '';
        $fcSeikyuSettingList = '';
        $shiiresakiOptions = '';
        $selectedOptions = '';
        try {
            //・マスタ情報の取得
            //対象仕入先の取得
            $list = $dao->selectShiiresakiList($fcSeeKigyoCode);
            if ($list) {
                //M_FC管理2023 > M_FC管理 の取得
                $fcKanriList = $dao->selectFCKanriData($fcSeeKigyoCode);
                //M_FC個別請求設定2023 > M_FC個別請求設定 の取得
                $fcSeikyuSettingList = $dao->selectFCSeikyuSettingData($fcSeeKigyoCode, $fcKanriList['FC管理2023利用フラグ']);
                //M_FC課金対象外仕入先2023 > M_FC課金対象外仕入先 の取得
                $fcNotTargetShiiresakiList = $dao->selectFCNotTargetShiiresakiData($fcSeeKigyoCode, $fcKanriList['FC管理2023利用フラグ']);

                //課金対象仕入先セレクト用オプション配列
                $shiiresakiOptions = array_column($list, '仕入先名称', '仕入先CD');
                //初期選択仕入先リスト
                $selectedOptions = array_diff(array_keys($shiiresakiOptions), $fcNotTargetShiiresakiList);

                $resultCode = CODE_SUCCESSFUL;
            } else {
                //「仕入先関連マスタに必要なデータが存在しませんでした。」
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfd50Controller->loadLayerFcKanriMaster：FC管理マスタメンテレイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'fcSeeKigyoName', 'fcKanriList', 'fcSeikyuSettingList', 'shiiresakiOptions', 'selectedOptions'));
    }

    /**
     * 店舗一覧レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/loadLayerFcTenpoList で呼ばれる。
     */
    public function loadLayerFcTenpoList()
    {
        $this->logger->operation('店舗一覧レイヤHTML読み込み処理');
        $this->logger->debug('Tmfd50Controller->loadLayerFcTenpoList：店舗一覧レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'page'           => '1',
                'limit'          => '',
                'fcSeeKigyoCode' => '0',
                'pageLimit'      => self::PAGE_LIMIT_DEFAULT,
            ];
        $dao = new Tmfd50Dao($this);
        $pagingData = new PagingItem();
        $fcSeeKigyoCode = $requestData['fcSeeKigyoCode'];

        try {
            //・初回は１ページ目を表示
            //更新処理後の再表示の場合、ページを維持する。
            $pagingData->limit = ($requestData['limit'] ? (int)$requestData['limit'] : (int)$requestData['pageLimit']);
            $pagingData->page = (int)$requestData['page'];

            $this->logger->debug('Tmfd50Controller->loadLayerFcTenpoList：[M_店舗]のレコードを取得');
            $pagingData = $dao->selectTenpoList($fcSeeKigyoCode, $pagingData);

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfd50Controller->loadLayerFcTenpoList：店舗一覧レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData'));
    }

    /**
     * FC管理マスタ個別請求_店舗設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/loadLayerFcKanriMasterFcTenpoConfigで呼ばれる。
     */
    public function loadLayerFcKanriMasterFcTenpoConfig()
    {
        $this->logger->operation('FC管理マスタ個別請求_店舗設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmfd50Controller->loadLayerFcKanriMasterFcTenpoConfig：FC管理マスタ個別請求_店舗設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $dao = new Tmfd50Dao($this);

        $requestData = $this->request->getData();
        $fcSeeKigyoName = $requestData['fcSeeKigyoName'];
        $tenpoCode = $requestData['tenpoCode'];
        $tenpoName = $requestData['tenpoName'];
        $fcKanriList = '';
        $fcSeikyuSettingList = '';

        try {
            //・マスタ情報の取得
            //M_FC管理2023_店舗単位の取得
            $fcKanriList = $dao->selectFCKanri2023TenpoData($requestData);

            //M_FC個別請求設定2023_店舗単位 の取得
            $fcSeikyuSettingList = $dao->selectFCSeikyuSetting2023TenpoData($requestData, $fcKanriList);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfd50Controller->loadLayerFcKanriMaster：FC管理マスタメンテレイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'tenpoCode', 'tenpoName', 'fcSeeKigyoName', 'fcKanriList', 'fcSeikyuSettingList'));
    }

    /**
     * 課金対象仕入先選択レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/loadLayerChoiceShiiresaki で呼ばれる。
     */
    public function loadLayerChoiceShiiresaki()
    {
        $this->logger->operation('課金対象仕入先選択レイヤHTML読み込み処理');
        $this->logger->debug('Tmfd50Controller->loadLayerChoiceShiiresaki：課金対象仕入先選択レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'fcSeeKigyoCode'  => '0',
                'fcSeeKigyoName'  => '',
                'currentSelected' => '',
            ];
        $dao = new Tmfd50Dao($this);
        $fcSeeKigyoCode = $requestData['fcSeeKigyoCode'];
        $fcSeeKigyoName = $requestData['fcSeeKigyoName'];

        $shiiresakiList = '';
        $currentSelected = '';
        try {
            //課金対象仕入先の取得
            $shiiresakiList = $dao->selectShiiresakiList($fcSeeKigyoCode);
            //選択済み仕入先を配列化
            $currentSelected = explode(',', $requestData['currentSelected']);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfd50Controller->loadLayerChoiceShiiresaki：課金対象仕入先選択レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'fcSeeKigyoName', 'shiiresakiList', 'currentSelected'));
    }

    /**
     * 設定リスト取得処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tmfd50/getSettingList で呼ばれる。
     */
    public function getSettingList()
    {
        $this->logger->operation('設定リスト取得処理');
        $this->logger->debug('tmfd50Controller->getSettingList：設定リスト取得処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new tmfd50Dao($this);
        $requestData = $this->request->getData() + [
                'fcSeeKigyoCode'  => '0',
                'currentSelected' => '',
            ];

        // - 仕入先請求消費税計算方法…[M_企業仕入先].[消費税計算方法区分]が 全て一致する 場合、その値。それ以外の場合、-1とする。
        // - 請求消費税端数処理      …[M_企業仕入先].[消費税端数処理区分]が 全て一致する 場合、その値。それ以外の場合、-1とする。
        // - 仕入分消費税計算単位    …[M_企業仕入先].[消費税計算区分]が 全て1:伝票単位 もしくは、企業仕入先マスタが無い場合、True。  それ以外の場合、Falseとする。
        $isExistSetting = false;
        $calcMethod = '';
        $hasuShori = '';
        $isDenpyoUnit = true;
        try {
            //・M_企業仕入先リストの取得
            $settingList = $dao->selectKigyoShiiresaki($requestData['fcSeeKigyoCode'], $requestData['currentSelected']);
            if ($settingList) {
                $isExistSetting = true;
                /**
                 * 指定値の比較を行う。
                 *
                 * 比較元が未代入 or 一致する場合、比較先を返す。異なる場合 '-1'を返す。
                 *
                 * @param string $temp  比較元
                 * @param string $value 比較先
                 * @return string
                 */
                $funcDiff = function (string $temp, string $value) {
                    if ($temp === '' || $temp === $value) {
                        return $value;
                    } else {
                        return '-1';
                    }
                };
                foreach ($settingList as $row) {
                    $calcMethod = $funcDiff($calcMethod, $row['消費税計算方法区分']);
                    $hasuShori = $funcDiff($hasuShori, $row['消費税端数処理区分']);
                    if ($row['消費税計算区分'] !== '1') {
                        $isDenpyoUnit = false;
                    }
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('tmfd50Controller->getSettingList：設定リスト取得失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'isExistSetting', 'calcMethod', 'hasuShori', 'isDenpyoUnit'));
    }

    //region 画像アップロード機能

    /**
     * 画像登録レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/load-layer-image で呼ばれる。
     */
    public function loadLayerImage()
    {
        $this->logger->operation('画像登録レイヤHTML読み込み処理');
        $this->logger->debug('Tmfd50Controller->loadLayerImage：画像登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理（ファイルサイズ上限・許可する拡張子など）
        $existingImage = null;

        try {
            //・既存の画像ファイルが存在する場合、WebアクセスURL用のパスを生成
            $folderPath = AspitPath::getPathOfFileServerUpload() . DS . 'TMFD50' . DS . $this->getAspitSession()->workComCode();
            // 一時ファイルが存在する場合NG
            if (!empty(glob($folderPath . DS . '*.backup*'))) {
                throw new AspitException('一時ファイル存在エラー');
            }
            $pngFiles = glob($folderPath . DS . '*.png');
            if (empty($pngFiles)) {
                //ファイル無しケース：正常
            } else {
                //ファイル有りケース：1個ならば正常、複数ならばエラー
                if (count($pngFiles) > 1) {
                    throw new AspitException('.pngファイル複数存在エラー');
                }
                $pngFile = $pngFiles[0];
                $fileName = basename($pngFile);
                $existingImage = [
                    'fileName' => $fileName,
                    'webPath'  => AspitPath::getBaseUrlOfFileServer() . 'TMFD50/' . $this->getAspitSession()->workComCode() . '/' . $fileName . '?' . date_create_immutable()->format(DateTimeUtility::TIME_STRING_FORMAT)
                ];
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';

        } catch (AspitException $e) {
            $this->logger->error('Tmfd50Controller->loadLayerImage：印影アップロードレイヤHTML読み込み処理エラー：' . $e->getMessage());
            $resultCode = CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'existingImage'));
    }

    /**
     * アップロード処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/upload-file で呼ばれる。
     */
    public function uploadFile()
    {
        $this->logger->operation('アップロード処理');

        try {
            $this->logger->debug('Tmfd50Controller->uploadFile：処理開始');

            // アップロードされたファイルを取得
            $uploadedFile = $this->request->getUploadedFile('fileUpload_file');
            if (!$uploadedFile || $uploadedFile->getError() !== UPLOAD_ERR_OK) {
                throw new AspitException('ファイルアップロードエラー');
            }

            // 変数初期化処理
            $fileName = $uploadedFile->getClientFilename();
            $uploadFolderPath = AspitPath::getPathOfFileServerUpload() . DS . 'TMFD50' . DS . $this->getAspitSession()->workComCode();
            $backupFolderPath = $uploadFolderPath . DS . 'backup';
            $pngFiles = glob($uploadFolderPath . DS . '*.png');
            $oldPngFile = !empty($pngFiles) ? $pngFiles[0] : null;
            $backupPngFile = $oldPngFile . '.backup' . date_create_immutable()->format(DateTimeUtility::TIME_STRING_FORMAT);
            $savePath = $uploadFolderPath . DS . $fileName;

            // フォルダが存在しない場合は作成
            if (!is_dir($backupFolderPath)) {
                mkdir($backupFolderPath, 0777, true);
            }

            // ファイルを保存
            if (empty($oldPngFile)) {
                // 企業フォルダ配下に.pngファイルが存在しない場合
                if (file_put_contents($savePath, $uploadedFile->getStream()->getContents()) === false) {
                    throw new AspitException($savePath, CODE_UPDATE_FAILED);
                }
            } else {
                // 企業フォルダ配下に.pngファイルが存在する場合
                // 一時ファイルの作成
                if (rename($oldPngFile, $backupPngFile) === false) {
                    throw new AspitException('backup作成失敗', CODE_UPDATE_FAILED);
                }
                // アップロードされたファイルを保存
                if (file_put_contents($savePath, $uploadedFile->getStream()->getContents()) === false) {
                    // アップロード失敗時、一時ファイルの拡張子を戻す
                    if (rename($backupPngFile, $oldPngFile) === false) {
                        throw new AspitException('backup復元失敗:' . $backupPngFile, CODE_DB_ERROR);
                    }
                    throw new AspitException($savePath, CODE_UPDATE_FAILED);
                }
                // 一時ファイルをbackupフォルダに保存
                if (rename($backupPngFile, $backupFolderPath . DS . pathinfo($backupPngFile)['basename']) === true) {
                    // 最新以外のbackupファイルを削除
                    $this->deletebackupFiles($backupFolderPath);
                }
            }
            $this->logger->debug('Tmfd50Controller->uploadFile：ファイルアップロード成功：' . $savePath);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = 'ファイルの登録が完了しました。';

        } catch (AspitException $e) {
            $this->logger->error('Tmfd50Controller->uploadFile：ファイルアップロード失敗：ファイルアップロードエラー：' . $e->getMessage());
            $resultCode = $e->getCode();
            $resultMessage = $resultCode === CODE_UPDATE_FAILED ? 'ファイルの登録に失敗しました。' : $this->getMessage($resultCode);
        }

        // JSON形式でレスポンスを返す
        $this->response->withType('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfd50/delete-file で呼ばれる。
     */
    public function deleteFile()
    {
        $this->logger->operation('削除処理');

        try {
            $this->logger->debug('Tmfd50Controller->deleteFile：処理開始');

            // 変数初期化処理
            $folderPath = AspitPath::getPathOfFileServerUpload() . DS . 'TMFD50' . DS . $this->getAspitSession()->workComCode();
            $backupFolderPath = $folderPath . DS . 'backup';
            $pngFiles = glob($folderPath . DS . '*.png');
            $pngFile = !empty($pngFiles) ? $pngFiles[0] : null;

            // ファイルを削除
            if (!empty($pngFile)) {
                $backupPngFile = $backupFolderPath . DS . pathinfo($pngFile)['basename'] . '.backup' . date_create_immutable()->format(DateTimeUtility::TIME_STRING_FORMAT);
                if (rename($pngFile, $backupPngFile) === false) {
                    throw new AspitException('ファイル削除エラー' . $pngFile);
                }
                // 最新以外のbackupファイルを削除
                $this->deletebackupFiles($backupFolderPath);
            } else {
                // ファイルが存在しない場合
                throw new AspitNoRecordException();
            }

            $this->logger->debug('Tmfd50Controller->deleteFile：ファイル削除成功：' . $pngFile);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = 'ファイルの削除が完了しました。';

        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmfd50Controller->deleteFile：ファイル不存在エラー');
            $resultCode = CODE_DELETE_FAILED;
            $resultMessage = '登録済みのファイルが存在しません。';
        } catch (AspitException $e) {
            $this->logger->error('Tmfd50Controller->deleteFile：ファイル削除失敗：' . $e->getMessage());
            $resultCode = CODE_DELETE_FAILED;
            $resultMessage = 'ファイルの削除に失敗しました。';
        }

        // JSON形式でレスポンスを返す
        $this->response->withType('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * フォルダ配下のbackupを最新以外削除
     *
     * @param String $folderPath 削除対象のフォルダパス
     */
    private function deleteBackupFiles(string $folderPath)
    {
        $backupFiles = glob($folderPath . DS . '*.backup*');
        // 更新日時でソート(降順)
        if (!empty($backupFiles)) {
            usort($backupFiles, function ($a, $b) {
                return filemtime($b) - filemtime($a);
            });
            // backup削除失敗してもOK
            for ($i = 1; $i < count($backupFiles); $i++) {
                if (is_file($backupFiles[$i])) {
                    unlink($backupFiles[$i]);
                }
            }
        }
    }

    //endregion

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
