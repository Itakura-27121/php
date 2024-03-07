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
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．masterブランチでないことの確認
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tmf301Controller->initialize() の整備（詳細設計を確認してください）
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
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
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
            if (!$dao->selectExistMenuBumon($criteria)) {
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
            'mode' => '',
        ];
        $resultCode = -1;
        $settingList = [
            'MIN_YEAR' => DateTimeUtility::MIN_YEAR,
            'MAX_YEAR' => DateTimeUtility::MAX_YEAR,
            'mode'     => $requestData['mode'],
        ];
        $dao = new Tmf301Dao($this);

        try {
            //M_メニューのデータ取得
            if ($requestData['mode'] !== "showInsert") {
                try {
                    $menuData = $dao->selectMenuData($requestData);
                } catch (AspitNoRecordException $e) {
                    $this->logger->error('Tmf301Controller->loadEditable：レコードが存在しないエラー', $e);
                    $resultCode = CODE_NO_RECORD;
                }
            }
            if ($resultCode < 0) {
                // メニュー分類1、メニュー分類2の取得
                $menuCategoryList_1 = [0 => ''] + $dao->selectMenuCategoryList(1);
                $menuCategoryList_2 = [0 => ''] + $dao->selectMenuCategoryList(2);
                $menuCategory_1 = $requestData['menuCategory_1'];
                $menuCategory_2 = $requestData['menuCategory_2'];
                // 販売チャネルの取得
                $saleChannelList = $dao->selectSalesChannelList();
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf301Controller->loadEditable：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'menuData', 'menuCategoryList_1', 'menuCategory_1', 'menuCategoryList_2', 'menuCategory_2', 'saleChannelList', 'settingList'));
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
        ];
        //編集画面から日本語で取得
        $menuCode = $requestData['menuCode'];
        $gyotaiCode = $requestData['gyotaiCode'];
        $menuCategoryName_1 = "";
        $menuCategoryName_2 = "";
        $dao = new Tmf301Dao($this);

        try {
            //M_メニューのデータ取得
            $menuData = $dao->selectMenuData($requestData);

            //[M_メニュー分類選択].[Key区分]取得
            $selectMenuBunruiKeyKubun = $dao->selectMenuBunruiSettingByMenuCode($menuCode);
            // TMF300→TMF301初期表示時のメニュー分類1・2取得
            $selectMenuCategoryByMenuCode1 = $dao->selectMenuCategoryByMenuCode(1, $menuCode, $selectMenuBunruiKeyKubun, $gyotaiCode);
            $selectMenuCategoryByMenuCode2 = $dao->selectMenuCategoryByMenuCode(2, $menuCode, $selectMenuBunruiKeyKubun, $gyotaiCode);
            $selectMenuCategory1 = "";
            foreach ($selectMenuCategoryByMenuCode1 as $value) {
                $selectMenuCategory1 .= $value['ﾒﾆｭｰ分類名称'] . "\n";
            }
            $selectMenuCategory2 = "";
            foreach ($selectMenuCategoryByMenuCode2 as $value) {
                $selectMenuCategory2 .= $value['ﾒﾆｭｰ分類名称'] . "\n";
            }
            // メニュー分類1・2の選択項目取得
            $menuCategory_1 = $requestData['menuCategory_1'];
            $menuCategory_2 = $requestData['menuCategory_2'];
            // メニュー分類1・2の選択項目名称取得
            $menuCategoryName_1 = $requestData['menuCategoryName1'] ?? $selectMenuCategory1;
            $menuCategoryName_2 = $requestData['menuCategoryName2'] ?? $selectMenuCategory2;
            //名称を取得
            $menuData += [
                'menuBunruiSettingName' => $selectMenuBunruiKeyKubun === 0 ? "業態" : "共通",
                'abcKubunOldName'       => $menuData['abcKubunOld'] === 0 ? "商品別集計" : "単価別集計",
                'abcKubunNewName'       => $menuData['abcKubunNew'] === 0 ? "商品別集計" : "単価別集計",
                'taxKubunOldName'       => $menuData['taxKubunOld'] === 0 ? "外税" : $menuData['taxKubunOld'] === 1 ? "内税" : "非課税",
                'taxKubunNewName'       => $menuData['taxKubunNew'] === 0 ? "外税" : $menuData['taxKubunNew'] === 1 ? "内税" : "非課税",
                'taxRateKubunOldName'   => $menuData['taxRateKubunOld'] === 0 ? "軽減税率" : "標準税率",
                'taxRateKubunNewName'   => $menuData['taxRateKubunNew'] === 0 ? "軽減税率" : "標準税率",
            ];

            switch ($requestData['mode']) {
                case 'showRefer':
                case 'confirmUpdate':
                case 'confirmDelete':
                    if ($dao->selectExistMenuMaster($gyotaiCode, $menuCode)) {
                        //参照時・更新時・削除時なのでM_メニューにレコードがあればＯＫなければＮＧ
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = '';
                    } else {
                        $resultCode = CODE_NO_RECORD;
                        $resultMessage = $this->getMessage(CODE_NO_RECORD);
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
            $resultMessage = $this->getMessage(CODE_DELETED, 'M_ﾒﾆｭｰ', $menuCode);
        }
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'requestData', 'menuData', 'menuCategory_1', 'menuCategory_2', 'menuCategoryName_1', 'menuCategoryName_2'));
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
        $menuCategoryName_1 = $requestData['menuCategoryName_1'];
        $menuCategoryName_2 = $requestData['menuCategoryName_2'];
        $saleChannelName = $requestData['saleChannelName'];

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
        $this->set(compact('resultCode', 'resultMessage', 'gyotaiName', 'menuCode', 'menuBunruiSettingName', 'menuCategoryName_1', 'menuCategoryName_2', 'saleChannelName'));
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
        $menuCategoryName_1 = $requestData['menuCategoryName_1'];
        $menuCategoryName_2 = $requestData['menuCategoryName_2'];
        $saleChannelName = $requestData['saleChannelName'];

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
        $this->set(compact('resultCode', 'resultMessage', 'gyotaiName', 'menuCode', 'menuBunruiSettingName', 'menuCategoryName_1', 'menuCategoryName_2', 'saleChannelName'));
    }

    /**
     * レシピ展開DLLバッチ起動処理
     *
     * URL:/ASPIT_BASE/food/master/tmf301/kickExeTwp320 で呼ばれる。
     */
    public function kickExeTwp320()
    {
        $this->logger->operation('レシピ展開DLLバッチ起動処理');
        $this->logger->debug('Tmf301Controller->recipeGenkaReflectExe：レシピ展開DLLバッチ起動処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf301Dao($this);
        //バッチ用変数
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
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
            $command .= ' "' . $requestData['gyotaiCode'] . '"'; //対象業態CD
            $command .= ' "' . $requestData['menuCode'] . '"'; //対象メニューCD
            $command .= ' "1"'; //派生更新フラグ
            $command .= ' "TMF300"'; //プログラムID
            $command .= ' "' . $shoriId . '"'; //処理ID
            $this->logger->debug('Tjf210Controller->loadEditable：レシピ展開DLLバッチ起動：' . $command);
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
                //バッチエラー時、[L_原価更新ログF] の更新
                $dao->updateGenkaUpdateLog();
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf301Controller->delete：削除処理', $e);
        }


        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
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
        $status = '';
        $recipeGenka = '';
        $recipeGenkaRate = '';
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
                        $recipeData = $dao->selectRecipeData();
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
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //L_原価更新ログFの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateBatchProgressLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf301Controller->waitTwp320：Twp320.exe更新待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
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
        $dao = new Tmf301Dao($this);

        try {

            $this->logger->debug('Tmf301Controller->loadLayerSetMenuBunrui：[M_メニュー分類]のレコードを取得');
            // TODO:画面で選択済みのメニュー分類1・2取得
//            $settingList = $dao->selectMenuBunrui($requestData, $pagingData);
            // TODO:Dao製造後消す：ダミー値
            $menuBunruiList = [
                ["menuBunrui" => "メニュー分類1", "menuBunruiCheck" => true, "bunruiCode" => "1", "bunruiName" => "分類名称1"],
                ["menuBunrui" => "メニュー分類1", "menuBunruiCheck" => false, "bunruiCode" => "2", "bunruiName" => "分類名称2"],
                ["menuBunrui" => "メニュー分類2", "menuBunruiCheck" => true, "bunruiCode" => "3", "bunruiName" => "分類名称3"],
            ];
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
