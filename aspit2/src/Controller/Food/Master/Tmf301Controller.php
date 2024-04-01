<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf301Dao;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * 「メニューマスタ詳細」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf301/ と対応。
 *
 *
 * @category Controller
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.3.25  V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 */
class Tmf301Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.1.31';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** M_メニュー登録済みエラー */
    const CODE_TMF301_ERROR_REGISTERED_MENU = 11;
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
        //PCのみ
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        //画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
        //ポップアップ画面のため、$this->setIsPopup()を常に呼び出す
        $this->setIsPopup();
    }


    /**
     * メニュー詳細初期表示画面初期表示。
     * 他画面からの遷移時に受け取るパラメータは以下の通り。
     * ・mode                         ：処理モード
     *
     * URL:/ASPIT_BASE/food/master/tmf301/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('メニュー詳細初期表示画面初期表示');
        $this->logger->debug('Tmf301Controller->index：メニュー詳細初期表示画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13080, 0);

            //・変数初期化処理
            /*--------------------------------------------------------------------------------
             * ■ 引継値の取得
             *--------------------------------------------------------------------------------*/
            $requestData = $this->request->getData();
            $requestData += [
                'mode'       => '',
                'menuCode'   => '',
                'gyotaiCode' => '',
            ];
            $dao = new Tmf301Dao($this);

            if (!in_array($requestData['mode'], ['showRefer', 'showInsert'])) {
                $this->logger->error('Tmf301Controller->index："showRefer"でも"showInsert"でもない場合エラー');
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
                return;
            }

            if ($this->isTenpo()) {
                //本部ユーザ以外は利用不可
                throw new UnauthorizedAccessException('');
            }

            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'     => $this->getFCMode(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate(),
            ];
            //M_業態
            if (!$dao->selectExistGyotai($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '業態'));
                return;
            }
            //M_メニュー部門
            if (!$dao->selectExistMenuBumon($criteria, $requestData)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'メニュー部門'));
                return;
            }

            //M_ｺﾝﾄﾛｰﾙの消費税率を取得
            $controlMaster = $dao->selectControlMaster();


            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_EDITABLE', 'tmf301', 'loadEditable');
            $this->addJsUrlParameter('URL_LOAD_CONFIRM', 'tmf301', 'loadConfirm');
            $this->addJsUrlParameter('URL_UPDATE', 'tmf301', 'update');
            $this->addJsUrlParameter('URL_DELETE', 'tmf301', 'delete');
            $this->addJsUrlParameter('URL_KICK_EXE_RECIPE_GENKA_REFLECT', 'tmf301', 'kickExeTwp320');
            $this->addJsUrlParameter('URL_WAIT_RECIPE_GENKA_REFLECT', 'tmf301', 'waitTwp320');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SET_MENU_BUNRUI', 'tmf301', 'loadLayerSetMenuBunrui');
            $this->addJsNumberParameter('CODE_TMF301_ERROR_REGISTERED_MENU', Tmf301Controller::CODE_TMF301_ERROR_REGISTERED_MENU);
            $this->addJsNumberParameter('MIN_YEAR', DateTimeUtility::MIN_YEAR);
            $this->addJsNumberParameter('MAX_YEAR', DateTimeUtility::MAX_YEAR);
            $this->addJsStringParameter('INITIAL_MODE', $requestData['mode']);
            $this->addJsStringParameter('TO_DATE', date_create_immutable()->format(DateTimeUtility::DATE));
            $this->addJsNumberParameter('STANDARD_TAX_RATE_NEW', $controlMaster['新消費税率']);
            $this->addJsNumberParameter('STANDARD_TAX_RATE_OLD', $controlMaster['旧消費税率']);
            $this->addJsNumberParameter('REDUCED_TAX_RATE_NEW', $controlMaster['新軽減税率']);
            $this->addJsNumberParameter('REDUCED_TAX_RATE_OLD', $controlMaster['旧軽減税率']);
            $this->addJsStringParameter('TAX_START_DATE_NEW', $controlMaster['新消費税開始日']);
            if ($requestData['mode'] === "showRefer") {
                $this->addJsStringParameter('INITIAL_MENU_CODE', $requestData['menuCode']);
                $this->addJsStringParameter('INITIAL_GYOTAI_CODE', $requestData['gyotaiCode']);
            } else {
                $this->addJsStringParameter('INITIAL_GYOTAI_CODE', '');
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf301Controller->index：メニュー詳細初期表示画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 編集画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf301/loadEditable で呼ばれる。
     */
    public function loadEditable()
    {
        $this->logger->operation('編集画面HTML読み込み処理');
        $this->logger->debug('Tmf301Controller->loadEditable：編集画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'mode'              => '',
            'menuCode'          => '',
            'gyotaiCode'        => '',
            'menuBunruiSetting' => '',
        ];
        $resultCode = -1;
        $nextMode = $requestData['nextMode'];
        $menuData = [];
        $menuBunruiList_1 = [];
        $menuBunruiList_2 = [];
        $selectMenuBunruiByMenuCode1 = [];
        $selectMenuBunruiByMenuCode2 = [];
        $menuBunrui_1 = [];
        $menuBunrui_2 = [];
        $saleChannelList = [];
        $menuCode = $requestData['menuCode'];
        $gyotaiCode = $requestData['gyotaiCode'];
        $dao = new Tmf301Dao($this);

        try {
            //M_メニューのデータ取得
            if ($requestData['nextMode'] !== "showInsert") {
                try {
                    $menuData = $dao->selectMenuData($requestData);
                } catch (AspitNoRecordException $e) {
                    $this->logger->error('Tmf301Controller->loadEditable：レコードが存在しないエラー', $e);
                    $resultCode = CODE_NO_RECORD;
                }
            } else {
                try {
                    $menuData['menuGenkaDecimalFlg'] = $dao->selectGenkaDecimalFlg();
                } catch (AspitNoRecordException $e) {
                    $this->logger->error('Tmf301Controller->loadEditable：レコードが存在しないエラー', $e);
                    $resultCode = CODE_NO_RECORD;
                }
            }
            if ($resultCode < 0) {
                // メニュー分類1、メニュー分類2の取得
                $menuBunruiList_1 = [0 => ''] + $dao->selectMenuBunruiList(1);
                $menuBunruiList_2 = [0 => ''] + $dao->selectMenuBunruiList(2);
                if (!in_array($requestData['nextMode'], ['showInsert', 'backToInsert'])) {
                    //[M_メニュー分類選択].[Key区分]取得
                    if ($requestData['menuBunruiSetting'] > '') {
                        $selectMenuBunruiKeyKubun = $requestData['menuBunruiSetting'];
                    } else {
                        $selectMenuBunruiKeyKubun = $dao->selectMenuBunruiSettingByMenuCode($menuCode);
                        $menuData['menuBunruiSetting'] = $selectMenuBunruiKeyKubun;
                    }
                    // TMF300→TMF301初期表示時のメニュー分類1・2取得
                    $selectMenuBunruiByMenuCode1 = $dao->selectMenuBunruiByMenuCode(1, $menuCode, $selectMenuBunruiKeyKubun, $gyotaiCode);
                    $selectMenuBunruiByMenuCode2 = $dao->selectMenuBunruiByMenuCode(2, $menuCode, $selectMenuBunruiKeyKubun, $gyotaiCode);
                }
                $selectMenuBunrui1 = [];
                foreach ($selectMenuBunruiByMenuCode1 as $value) {
                    $selectMenuBunrui1[] = $value['ﾒﾆｭｰ分類CD'];
                }
                $selectMenuBunrui2 = [];
                foreach ($selectMenuBunruiByMenuCode2 as $value) {
                    $selectMenuBunrui2[] = $value['ﾒﾆｭｰ分類CD'];
                }
                $menuBunrui_1 = $requestData['menuBunrui_1'] ?? $selectMenuBunrui1;
                $menuBunrui_2 = $requestData['menuBunrui_2'] ?? $selectMenuBunrui2;
                // 販売チャネルの取得
                $saleChannelList = [0 => '選択なし'] + $dao->selectSalesChannelList();
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf301Controller->loadEditable：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'menuData', 'menuBunruiList_1', 'menuBunrui_1', 'menuBunruiList_2', 'menuBunrui_2', 'saleChannelList', 'nextMode'));
    }

    /**
     * 参照確認画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf301/loadConfirm で呼ばれる。
     */
    public function loadConfirm()
    {
        $this->logger->operation('参照確認画面HTML読み込み処理');
        $this->logger->debug('Tmf301Controller->loadConfirm：参照確認画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'mode'       => '',
            'menuCode'   => '',
            'gyotaiCode' => '',
            'fcmode'     => $this->getFCMode(),
            'tenpoKubun' => $this->getTenpoKubun(),
            'baseDate'   => $this->getBaseDate(),
        ];
        $menuCode = $requestData['menuCode'];
        $gyotaiCode = $requestData['gyotaiCode'];
        $menuData = [];
        $menuBunruiName_1 = "";
        $menuBunruiName_2 = "";
        $menuBunrui_1 = [];
        $menuBunrui_2 = [];
        $dao = new Tmf301Dao($this);

        try {
            //M_メニューのデータ取得
            $menuData = $dao->selectMenuData($requestData);

            //[M_メニュー分類選択].[Key区分]取得
            if ($requestData['menuBunruiSetting'] > '') {
                $selectMenuBunruiKeyKubun = $requestData['menuBunruiSetting'];
            } else {
                $selectMenuBunruiKeyKubun = $dao->selectMenuBunruiSettingByMenuCode($menuCode);
            }
            $menuData['menuBunruiSettingName'] = $selectMenuBunruiKeyKubun === '2' ? "共通" : "業態";
            // TMF300→TMF301初期表示時のメニュー分類1・2取得
            $selectMenuBunruiByMenuCode1 = $dao->selectMenuBunruiByMenuCode(1, $menuCode, $selectMenuBunruiKeyKubun, $gyotaiCode);
            $selectMenuBunruiByMenuCode2 = $dao->selectMenuBunruiByMenuCode(2, $menuCode, $selectMenuBunruiKeyKubun, $gyotaiCode);
            $selectMenuBunrui1 = "";
            foreach ($selectMenuBunruiByMenuCode1 as $value) {
                $selectMenuBunrui1 .= $value['ﾒﾆｭｰ分類名称'] . "\n";
            }
            $selectMenuBunrui2 = "";
            foreach ($selectMenuBunruiByMenuCode2 as $value) {
                $selectMenuBunrui2 .= $value['ﾒﾆｭｰ分類名称'] . "\n";
            }
            // メニュー分類1・2の選択項目取得
            $menuBunrui_1 = $requestData['menuBunrui_1'];
            $menuBunrui_2 = $requestData['menuBunrui_2'];
            // メニュー分類1・2の選択項目名称取得
            $menuBunruiName_1 = $requestData['menuBunruiName1'] ?? $selectMenuBunrui1;
            $menuBunruiName_2 = $requestData['menuBunruiName2'] ?? $selectMenuBunrui2;

            switch ($requestData['nextMode']) {
                case 'showRefer':
                case 'cancelDelete':
                case 'confirmUpdate':
                    if ($dao->selectExistMenuMaster($gyotaiCode, $menuCode)) {
                        //参照時・更新時・削除時なのでM_メニューにレコードがあればＯＫなければＮＧ
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = '';
                    } else {
                        if ($requestData['nextMode'] === 'showRefer') {
                            $resultCode = CODE_NO_RECORD;
                            $resultMessage = $this->getMessage(CODE_NO_RECORD);
                        } else {
                            //「メニューコード「$menuCode」は、他のユーザによりデータが削除されています。」
                            $resultCode = CODE_DELETED;
                            $resultMessage = $this->getMessage(CODE_DELETED, 'メニュー', $menuCode);
                        }
                    }
                    break;
                case 'confirmCopy':
                case 'confirmInsert':
                    if ($dao->selectExistMenuMaster($gyotaiCode, $menuCode)) {
                        //複写登録時・新規登録時なのでM_メニューにレコードがあればＮＧなければＯＫ
                        $resultCode = Tmf301Controller::CODE_TMF301_ERROR_REGISTERED_MENU;
                        $resultMessage = "メニューコード「" . $menuCode . "」は、他のユーザーにより登録済みです。";
                    } else {
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = '';
                    }
                    break;
                case 'confirmDelete':
                    if ($dao->selectExistDeleteMaster($requestData)) {
                        //レシピ情報／調理工程表／生産計画／生産実績いづれかにレコードがあればＮＧなければＯＫ
                        $resultCode = CODE_DELETE_FAILED;
                        $resultMessage = '削除対象のメニューに対して以下のいずれかのデータが存在するため削除できません。<br>レシピ情報／調理工程表／生産計画／生産実績';
                    } else {
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = '';
                    }
                    break;
                case "confirmData":
                    $resultCode = CODE_SUCCESSFUL;
                    $resultMessage = '';
                    break;
                default:
                    //想定しない処理モードの場合
                    $resultCode = CODE_UNEXPECTED_ERROR;
                    $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
                    break;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf301Controller->loadConfirm：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        } catch (AspitNoRecordException $e) {
            //指定されたメニューが存在しない
            $this->logger->error('Tmf301Controller->loadConfirm：M_ﾒﾆｭｰのレコードが存在しないエラー', $e);
            $resultCode = CODE_DELETED;
            $resultMessage = $this->getMessage(CODE_DELETED, 'メニュー', $menuCode);
        }
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'requestData', 'menuData', 'menuBunrui_1', 'menuBunrui_2', 'menuBunruiName_1', 'menuBunruiName_2'));
    }

    /**
     * 登録・更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf301/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('登録・更新処理');
        $this->logger->debug('Tmf301Controller->update：登録・更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf301Dao($this);

        //完了画面表示用
        $gyotaiName = $requestData['gyotaiName'];
        $menuCode = $requestData['menuCode'];
        $menuBunruiSettingName = $requestData['menuBunruiSettingName'];
        $menuBunruiName_1 = $requestData['menuBunruiName_1'] ?: "選択なし";
        $menuBunruiName_2 = $requestData['menuBunruiName_2'] ?: "選択なし";
        $saleChannelName = $requestData['saleChannelName'] ?: "選択なし";

        //登録内容の確認画面表示用
        $gyotaiCode = $requestData['gyotaiCode'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //[M_ﾒﾆｭｰ]、[M_ﾒﾆｭｰ_販売チャネル]、[M_ﾒﾆｭｰ分類選択]に画面入力内容を登録更新
                return $dao->mergeMenuData($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmf301Controller->update：登録・更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmf301Controller->update：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf301Controller->update：登録・更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'gyotaiName', 'menuCode', 'menuBunruiSettingName', 'menuBunruiName_1', 'menuBunruiName_2', 'saleChannelName', 'gyotaiCode'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf301/delete で呼ばれる。
     */
    public function delete()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmf301Controller->delete：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'fcmode'     => $this->getFCMode(),
            'tenpoKubun' => $this->getTenpoKubun(),
            'baseDate'   => $this->getBaseDate(),
        ];
        $dao = new Tmf301Dao($this);

        //完了画面表示用
        $gyotaiName = $requestData['gyotaiName'];
        $menuCode = $requestData['menuCode'];
        $menuBunruiSettingName = $requestData['menuBunruiSettingName'];
        $menuBunruiName_1 = $requestData['menuBunruiName_1'] ?: "選択なし";
        $menuBunruiName_2 = $requestData['menuBunruiName_2'] ?: "選択なし";
        $saleChannelName = $requestData['saleChannelName'] ?: "選択なし";

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                //[M_ﾒﾆｭｰ]、[M_ﾒﾆｭｰ_販売チャネル]、[M_ﾒﾆｭｰ分類選択]を削除
                $dao->deleteMenu($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf301Controller->delete：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'gyotaiName', 'menuCode', 'menuBunruiSettingName', 'menuBunruiName_1', 'menuBunruiName_2', 'saleChannelName'));
    }

    /**
     * レシピ展開DLLバッチ起動処理
     *
     * URL:/ASPIT_BASE/food/master/tmf301/kickExeTwp320 で呼ばれる。
     */
    public function kickExeTwp320()
    {
        $this->logger->operation('レシピ展開DLLバッチ起動処理');
        $this->logger->debug('Tmf301Controller->kickExeTwp320：レシピ展開DLLバッチ起動処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf301Dao($this);
        //バッチ用変数
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        $gyotaiCode = $requestData['gyotaiCode'];
        $menuCode = $requestData['menuCode'];
        $batchId = '';
        $shoriId = '';

        try {
            //トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $createDateTime) {
                //L_原価更新ログFへの登録
                //処理IDを取得
                return $dao->insertGenkaUpdateLog($createDateTime);
            }, $dao->getConnectionNo());
            //・レシピ展開DLLバッチを起動： TWP320.exe "CalculationGenka_GyotaiMenu" "SESSIONID" "作成日時" "企業CD" "業態CD" "メニューCD" "派生更新フラグ" "ProgramID" "処理ID" "サーバー名"
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TWP320' . DS . 'TWP320.exe ';
            $command .= ' "CalculationGenka_GyotaiMenu"'; //起動引数
            $command .= ' "' . $this->getAspitSession()->aspitId() . '"'; //セッションID（AspitId）
            $command .= ' "' . $createDateTime . '"'; //作成日時
            $command .= ' "' . $this->getAspitSession()->workComCode() . '"'; //対象企業CD
            $command .= ' "' . $gyotaiCode . '"'; //対象業態CD
            $command .= ' "' . $menuCode . '"'; //対象メニューCD
            $command .= ' "1"'; //派生更新フラグ
            $command .= ' "TMF300"'; //プログラムID
            $command .= ' "' . $shoriId . '"'; //処理ID
            $this->logger->debug('Tmf301Controller->kickExeTwp320：レシピ展開DLLバッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                $this->logger->debug('Tmf301Controller->kickExeTwp320：バッチ起動要求失敗エラー');
                //バッチ起動処理エラー時、[L_原価更新ログF] の更新
                $dao->updateBatchProgressLogStatus_ProcessingToFailed($shoriId);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf301Controller->kickExeTwp320：処理ID取得エラー', $e);
        }


        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'createDateTime', 'gyotaiCode', 'menuCode'));
    }

    /**
     * Twp320.exe更新待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tmf301/waitTwp320 で呼ばれる。
     */
    public function waitTwp320()
    {
        $this->logger->operation('Twp320.exe更新待ち合わせ処理');
        $this->logger->debug('Tmf301Controller->waitTwp320：Twp320.exe更新待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $createDateTime = $requestData['createDateTime'];
        $gyotaiCode = $requestData['gyotaiCode'];
        $menuCode = $requestData['menuCode'];
        $recipeGenkaOld = '';
        $recipeGenkaNew = '';
        $status = '';
        $dao = new Tmf301Dao($this);

        //バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                    $resultCode = CODE_SUCCESSFUL;
                    //処理IDをもとに処理ステータスを取得
                    $status = $dao->selectBatchProgressStatus($shoriId);
                    if ($status === "100") {
                        //レシピ展開DLLバッチによって計算された原価を取得する
                        $recipeData = $dao->selectCalculatedGenka($createDateTime, $gyotaiCode, $menuCode);
                        $recipeGenkaOld = $recipeData['recipeGenkaOld'];
                        $recipeGenkaNew = $recipeData['recipeGenkaNew'];
                    }
                    break;
                case CODE_PROCESSING:
                    $resultCode = CODE_PROCESSING;
                    //処理IDをもとに処理ステータスを取得
                    $status = $dao->selectBatchProgressStatus($shoriId);
                    break;
                default:
                    //バッチ起動処理エラー
                    $status = LStatusCode::NG;
                    $this->logger->debug('Tmf301Controller->waitTwp320：バッチ起動エラー');
                    //L_原価更新ログFの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateBatchProgressLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf301Controller->waitTwp320：Twp320.exe更新待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        } catch (AspitNoRecordException $e) {
            //WM_原価更新対象にレコードが存在しない
            $this->logger->error('Tmf301Controller->waitTwp320：WM_原価更新対象のレコードが存在しないエラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status', 'recipeGenkaOld', 'recipeGenkaNew'));
    }

    /**
     * メニュー分類選択レイヤーHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tmf301/loadLayerSetMenuBunrui で呼ばれる。
     */
    public function loadLayerSetMenuBunrui()
    {
        $this->logger->operation('メニュー分類選択レイヤーHTML読み込み処理');
        $this->logger->debug('Tmf301Controller->loadLayerSetMenuBunrui：メニュー分類選択レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $menuBunruiList = [];
        $dao = new Tmf301Dao($this);

        try {

            $this->logger->debug('Tmf301Controller->loadLayerSetMenuBunrui：[M_メニュー分類]のレコードを取得');
            $menuBunruiList = $dao->selectMenuBunruiListForLayer($requestData);
            if ($menuBunruiList) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $this->logger->error('Tmf301Controller->loadLayerSetMenuBunrui：メニュー分類選択レイヤーHTML読み込み処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'menuBunruiList'));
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
            $dao = new MKigyoDao($this);
            try {
                //・決算日・月度フラグから起点日取得
                $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            } catch (AspitException $e) {
                $this->baseDate = '';
            }
        }
        return $this->baseDate;
    }

    //endregion
}
