<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf100Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「商品情報条件設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf100/ と対応。
 *
 * @category Controller
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.1.20  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） ※アレルゲン対応 by 川村
 * @version  Rev 25.3.12  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 川村
 */
class Fmf100Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.3.12';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 定期バッチ最大件数。 */
    const CON_MAX_BATCH_CNT = 1;
    /** 検索結果上限値。 */
    const SEARCH_RESULT_LIMIT = 100000;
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
        $this->AspitAuth->disableTablet();

        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }

        //店舗はポップアップでのみ遷移可（商品データ照会）
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $this->AspitAuth->disableAuthorizeValidator();
        }

    }

    /**
     * 検索条件入力画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/index で呼ばれる。
     */
    public function index()
    {
        $setListData = [];
        $alwaysListData = [];

        $this->logger->operation('検索条件入力画面初期表示');
        $this->logger->debug('Fmf100Controller->index：検索条件入力画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22012, 0);

            //・変数初期化処理
            $dao = new Fmf100Dao($this);

            // 食の安心機能の使用区分チェック
            if (!($dao->selectExistFDBKubun())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
            }

            //店舗ログインの場合
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //ワークデータを登録
                $this->logger->debug('Fmf100Controller->loadMeisaiRequired：[必須項目設定]ワークデータ確認');
                $dao->insertWorkTableList_requiredItem($createDateTime);

                //ワークデータのレコードを取得
                $this->logger->debug('Fmf100Controller->loadMeisaiRequired：[必須項目設定]ワークデータのレコードを取得');
                $workData = $dao->selectSearchMeisai_item($createDateTime);

                foreach ($workData as $value) {
                    //常時表示項目を取得
                    if ($value['常時表示ﾌﾗｸﾞ'] === "1") {
                        $alwaysListData[] = [
                            "ﾏｽﾀ識別CD"    => $value['ﾏｽﾀ識別CD'],
                            "項目連番"     => $value['項目連番'],
                            "表示順"       => $value['表示順'],
                            "表示用項目名" => $value['表示用項目名']
                        ];
                    }
                    //登録済み項目を取得
                    if ($value['選択ﾌﾗｸﾞ'] === "1" && $value['常時表示ﾌﾗｸﾞ'] === "0") {
                        $setListData[] = [
                            "ﾏｽﾀ識別CD"      => $value['ﾏｽﾀ識別CD'],
                            "項目連番"       => $value['項目連番'],
                            "表示順"         => $value['表示順'],
                            "表示用項目名"   => $value['表示用項目名'],
                            "注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ" => $value['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']
                        ];
                    }
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            //必須項目設定
            $this->addJsUrlParameter('URL_LOAD_MEISAI_REQUIRED', 'fmf100', 'loadMeisaiRequired');
            $this->addJsUrlParameter('URL_UPDATE_REQUIRED', 'fmf100', 'updateRequired');
            //非公開項目制御/公開項目制御
            $this->addJsUrlParameter('URL_UPDATE_PRIVATE_ITEM', 'fmf100', 'updatePrivateItem');
            //非公開商品制御
            $this->addJsUrlParameter('URL_LOAD_MEISAI_PRIVATE', 'fmf100', 'loadMeisaiPrivate');
            $this->addJsUrlParameter('URL_KICK_EXE_LOAD_MEISAI', 'fmf100', 'kickExeLoadMeisai');
            $this->addJsUrlParameter('URL_WAIT_LOAD_MEISAI', 'fmf100', 'waitLoadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_PRIVATE_SHOHIN', 'fmf100', 'loadMeisaiPrivateShohin');
            $this->addJsUrlParameter('URL_UPDATE_PRIVATE_SHOHIN', 'fmf100', 'updatePrivateShohin');
            //DL/ULパターン（明細共通）
            $this->addJsUrlParameter('URL_DELETE_PATTERN', 'fmf100', 'deletePattern');
            //DLパターン（明細）
            $this->addJsUrlParameter('URL_LOAD_MEISAI_DL_PATTERN', 'fmf100', 'loadMeisaiDlPattern');
            //ULパターン（明細）
            $this->addJsUrlParameter('URL_LOAD_MEISAI_UL_PATTERN', 'fmf100', 'loadMeisaiUlPattern');
            //DL/ULパターン(選択)
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SELECT_ITEM', 'fmf100', 'loadMeisaiSelectItem');
            //DLパターン(設定)
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SET_DL', 'fmf100', 'loadMeisaiSetDl');
            $this->addJsUrlParameter('URL_UPDATE_DL_PATTERN', 'fmf100', 'updateDlPattern');
            //ULパターン(設定)
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SET_UL', 'fmf100', 'loadMeisaiSetUl');
            $this->addJsUrlParameter('URL_UPDATE_UL_PATTERN', 'fmf100', 'updateUlPattern');

        } catch (AspitException $e) {
            $this->logger->error('Fmf100Controller->index：検索条件入力画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }

        //ログインユーザー
        $userType = $this->getAspitSession()->workUserType();

        //・画面固有View変数の初期化
        $this->set(compact('alwaysListData', 'setListData', 'userType'));
    }

    //region 必須項目設定

    /**
     * 必須項目設定HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiRequired で呼ばれる。
     */
    public function loadMeisaiRequired()
    {
        $alwaysListData = [];
        $setListData = [];
        $categoryData = [];
        $shohinListData = [];
        $defaultData = [];
        $caution = "";
        $label = "";

        $this->logger->operation('必須項目設定HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiRequired：必須項目設定HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'condition'      => '0',
            'targetTenpo'    => '0',
            'settingType'    => '0',
            'privateType'    => '0',
            'shohinType'     => '9'
        ];
        $dao = new Fmf100Dao($this);

        try {
            $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

            switch ($requestData['pageStatus']) {
                case "0":
                    $label = "必須項目選択";
                    //ワークデータを登録
                    $this->logger->debug('Fmf100Controller->loadMeisaiRequired：[必須項目設定]ワークデータ登録');
                    $dao->insertWorkTableList_requiredItem($createDateTime);
                    break;
                case "1":
                    $caution = "指定した対象店舗に対して「非公開」とする\n項目を選択してください。";
                    $label = "非公開項目設定";
                    $this->logger->debug('Fmf100Controller->非公開項目設定：[必須項目設定]ワークデータ登録');
                    $dao->insertWorkTableList_privateItem($requestData, $createDateTime);
                    break;
                case "2":
                    $caution = "指定した対象店舗に対して「公開」とする\n項目を選択してください。";
                    $label = "公開項目設定";
                    $dao->insertWorkTableList_privateItem($requestData, $createDateTime);
                    break;
            }

            //ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadMeisaiRequired：[必須項目設定]ワークデータのレコードを取得');
            $workData = $dao->selectSearchMeisai_item($createDateTime);

            foreach ($workData as $value) {
                //常時表示項目を取得
                if ($value['常時表示ﾌﾗｸﾞ'] === "1") {
                    $alwaysListData[] = [
                        "ﾏｽﾀ識別CD"    => $value['ﾏｽﾀ識別CD'],
                        "項目連番"     => $value['項目連番'],
                        "表示順"       => $value['表示順'],
                        "項目名"       => $value['項目名'],
                        "表示用項目名" => $value['表示用項目名']
                    ];
                }
                //登録済み項目を取得
                if ($value['選択ﾌﾗｸﾞ'] === "1" && $value['常時表示ﾌﾗｸﾞ'] === "0") {
                    $setListData[] = [
                        "ﾏｽﾀ識別CD"      => $value['ﾏｽﾀ識別CD'],
                        "項目連番"       => $value['項目連番'],
                        "表示順"         => $value['表示順'],
                        "表示用項目名"   => $value['表示用項目名'],
                        "注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ" => $value['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'],
                        "非表示真偽"     => $this->isHideColumn($value['ﾏｽﾀ識別CD'], $value['項目連番']),
                    ];
                }
            }

            //項目選択一覧を取得（常時表示項目を除外）
            $shohinListData = $dao->selectShohinListData($alwaysListData);

            if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
                foreach ($shohinListData as $key => $value) {
                    //フィルター
                    //ﾏｽﾀ識別CD
                    $filter = "master_" . $value["ﾏｽﾀ識別CD"];

                    //ｶﾃｺﾞﾘｰCD=0 は ｶﾃｺﾞﾘｰCD=1として扱う
                    if ($value["ｶﾃｺﾞﾘｰCD"] === "0") {
                        $filter .= " category_1";
                    } else {
                        $filter .= " category_" . $value["ｶﾃｺﾞﾘｰCD"];
                    }
                    if ($value["家庭用商品_基本"] === "1") {
                        $filter .= " home_basic";
                    }
                    if ($value["家庭用商品_品質"] === "1") {
                        $filter .= " home_quality";
                    }
                    if ($value["業務用商品_基本"] === "1") {
                        $filter .= " business_basic";
                    }
                    if ($value["業務用商品_品質"] === "1") {
                        $filter .= " business_quality";
                    }
                    if ($value["酒類_基本"] === "1") {
                        $filter .= " liquor_basic";
                    }
                    if ($value["PITS標準項目"] === "1") {
                        $filter .= " pits";
                    }
                    if ($value["家庭用商品_基本"] === "0" && $value["家庭用商品_品質"] === "0" && $value["業務用商品_基本"] === "0" && $value["業務用商品_品質"] === "0" && $value["酒類_基本"] === "0" && $value["PITS標準項目"] === "0") {
                        $filter .= " category_none";
                    }
                    // 非表示項目はフィルタリング対象外
                    $shohinListData[$key]["フィルター"] = !$this->isHideColumn($value['ﾏｽﾀ識別CD'], $value['項目連番']) ? $filter : '';
                }

                //商品情報一覧を取得
                $rows = $dao->selectCategoryData();
                foreach ($rows as $value) {
                    $categoryData[$value["ﾏｽﾀ識別CD"]][] = [
                        "ｶﾃｺﾞﾘｰCD"   => $value["ｶﾃｺﾞﾘｰCD"],
                        "ｶﾃｺﾞﾘｰ名称" => $value["ｶﾃｺﾞﾘｰ名称"]
                    ];
                }

                //項目絞込みの初期値を取得
                $defaultData = $dao->selectDefaultData();
            }

            $resultCode = CODE_SUCCESSFUL;

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiRequired：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'createDateTime', 'categoryData', 'alwaysListData', 'shohinListData', 'setListData', 'caution', 'label', 'defaultData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/updateRequired で呼ばれる。
     */
    public function updateRequired()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf100Controller->updateRequired：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf100Dao($this);
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //・更新処理
        try {

            $this->transaction(function () use ($dao, $requestData, $createDateTime) {

                //[M_FDB商品情報条件設定_必須項目] の該当データを削除する
                $dao->deleteRequiredSetting();
                //[M_FDB商品情報条件設定_必須項目] の該当データを登録する
                $dao->insertRequiredSetting($requestData, $createDateTime);

            }, $dao->getConnectionNo());

            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);

        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $this->logger->error('fmf100Controller->updateRequired：登録・更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //・結果返却
        $this->set(compact('resultMessage'));
    }
    //endregion

    //region 非公開項目制御
    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/updatePrivateItem で呼ばれる。
     */
    public function updatePrivateItem()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf100Controller->updatePrivateItem：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'pageType'       => '',
            'actionType'     => '',
            'pageStatus'     => '0',
            'targetTenpo'    => '0',
            'shohinType'     => '9',
            'createDateTime' => ''
        ];

        $dao = new Fmf100Dao($this);
        $createDateTime = $requestData["createDateTime"];

        //・更新処理
        try {

            $this->transaction(function () use ($dao, $requestData, $createDateTime) {

                //[M_FDB商品情報条件設定_非公開項目] の該当データを削除する
                $dao->deletePrivateItem($requestData);
                //[WM_FDB商品情報条件設定_項目設定]の更新
                $dao->updateWorkTable_privateItem($requestData, $createDateTime);
                //[M_FDB商品情報条件設定_非公開項目] に選択データを登録する
                $dao->insertPrivateItem($requestData, $createDateTime);

            }, $dao->getConnectionNo());

            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);

        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $this->logger->error('fmf100Controller->updatePrivateItem：登録・更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //・結果返却
        $this->set(compact('resultMessage'));
    }
    //endregion

    //region 非公開商品制御

    /**
     * 非公開商品制御HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiPrivate で呼ばれる。
     */
    public function loadMeisaiPrivate()
    {
        $this->logger->operation('非公開商品制御HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiPrivate：非公開商品制御HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();

        $dao = new Fmf100Dao($this);
        $privateShohinListData = [];
        //非公開商品一覧を取得
        try {
            $privateShohinListData = $dao->selectPrivateShohinListData($requestData);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiRequired：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //jsで選択リストのボタンの表示も変える

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'privateShohinListData'));
    }

    /**
     * 検索実行開始処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/kickExeLoadMeisai で呼ばれる。
     */
    public function kickExeLoadMeisai()
    {
        $this->logger->operation('検索実行開始処理');
        $this->logger->debug('Fmf100Controller->kickExeLoadMeisai：明細ワークデータ作成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'        => '',
            'makerCodeFrom'         => '',
            'makerCodeTo'           => '',
            'makerPrivateCodeFrom'  => '',
            'makerPrivateCodeTo'    => '',
            'commonShohinCodeFrom'  => '',
            'commonShohinCodeTo'    => '',
            'makerName'             => '',
            'kigyoShokuzaiCodeFrom' => '',
            'kigyoShokuzaiCodeTo'   => '',
            'kigyoShokuzaiName'     => '',
            'shiiresaki'            => '',
            'pb_nbCode'             => '',
            'shohinName'            => '',
        ];
        $dao = new Fmf100Dao($this);
        $shoriId = '';
        $batchId = '';

        $createDateTime = '';
        $aspitId = $this->getAspitSession()->aspitId();

        try {
            //・トランザクション処理
            $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                //・ワークデータを登録
                $this->logger->debug('Fmf100Controller->kickExeLoadMeisai：ワークデータ登録');
                $dao->insertWorkTable_privateShohin($createDateTime, $requestData);
                //ログテーブルへ登録
                $dao->insertSearchLog($createDateTime);
            }, $dao->getConnectionNo());

            //・商品情報抽出用用バッチを起動： FMP080/FMP080.exe AspitID 作成日時
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP080' . DS . 'FMP080.exe ' . $aspitId . ' ' . '"' . $createDateTime . '"';
            $this->logger->debug('Fmf100Controller->kickExeLoadMeisai：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitException $e) {
            $this->logger->error('Fmf100Controller->kickExeLoadMeisai：検索実行開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'createDateTime'));

    }

    /**
     * 検索実行待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/waitLoadMeisai で呼ばれる。
     */
    public function waitLoadMeisai()
    {
        $this->logger->operation('検索実行待ち合わせ処理');
        $this->logger->debug('Fmf100Controller->waitLoadMeisai：検索実行待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Fmf100Dao($this);

        $requestData += [
            'createDateTime' => '',
        ];

        $createDateTime = $requestData['createDateTime'];

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //検索実行ログテーブルから処理ステータスを取得
                    $status = $dao->selectSearchStatus($createDateTime);
                    break;
                default:
                    //・検索実行ログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateSearchLogStatus_ProcessingToFailed($createDateTime);
                    $status = LStatusCode::NG;
                    break;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->waitLoadMeisai：検索実行待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'createDateTime', 'status'));
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiPrivateShohin で呼ばれる。
     */
    public function loadMeisaiPrivateShohin()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiPrivateShohin：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf100Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($requestData['detailCount'] === "") {
                //・初回は１ページ目を表示
                $pagingData->page = 1;

                //重複した項目の削除
                $dao->deleteWorkDuplicate_privateShohin($createDateTime);

                //行番号の更新
                $dao->updateWorkRowNumber_privateShohin($createDateTime);
            } else {

                //・指定ページへのページネーション
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadMeisaiPrivateShohin：[WM_FDB商品情報]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai_privateShohin($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/updatePrivateShohin で呼ばれる。
     */
    public function updatePrivateShohin()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf100Controller->updatePrivateShohin：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf100Dao($this);
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //・更新処理
        try {

            $this->transaction(function () use ($dao, $requestData, $createDateTime) {

                //[M_FDB商品情報条件設定_非公開商品] の該当データを削除する
                $dao->deletePrivateShohin($requestData);
                //[M_FDB商品情報条件設定_非公開商品] の該当データを登録する
                $dao->insertPrivateShohin($requestData, $createDateTime);

            }, $dao->getConnectionNo());

            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);

        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $this->logger->error('fmf100Controller->updatePrivateShohin：登録・更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //・結果返却
        $this->set(compact('resultMessage'));
    }

    //endregion

    //region DLパターン明細

    /**
     * DLパターン明細HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiDlPattern で呼ばれる。
     */
    public function loadMeisaiDlPattern()
    {
        $this->logger->operation('DLパターン明細HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiDlPattern：DLパターン明細HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();

        $meisaiData = [];
        $dao = new Fmf100Dao($this);
        try {

            //DLパターン一覧の取得
            $this->logger->debug('Fmf100Controller->loadMeisaiDlPattern：表示DLパターン一覧取得');
            $meisaiData = $dao->selectDLPatternSettingList();

            if (count($meisaiData) === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiDlPattern：表示DLパターン一覧取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'meisaiData'));
    }

    /**
     * DLパターン削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/deletePattern で呼ばれる。
     */
    public function deletePattern()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Fmf100Controller->delete：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf100Dao($this);

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                if ($requestData["pageType"] === "DL") {
                    //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定] の該当データを削除する
                    $dao->deleteDlPatternSettingRelease($requestData);
                }
                //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] / [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ]の該当データを更新する
                $dao->deletePatternSetting($requestData);
                //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] / [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]の該当データを削除する
                $dao->deletePatternSettingMeisai($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Fmf100Controller->delete：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }
    //endregion

    //region ULパターン明細

    /**
     * ULパターン明細HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiUlPattern で呼ばれる。
     */
    public function loadMeisaiUlPattern()
    {
        $this->logger->operation('ULパターン明細HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiUlPattern：ULパターン明細HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();

        $dao = new Fmf100Dao($this);
        $meisaiData = [];
        try {
            //ULパターンの取得
            $this->logger->debug('Fmf100Controller->loadMeisaiUlPattern：表示ULパターン一覧取得');
            $meisaiData = $dao->selectULPatternSettingList();

            if (count($meisaiData) === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiUlPattern：表示ULパターン一覧取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'meisaiData'));
    }

    //endregion

    //region DL/ULパターン項目
    /**
     * DL/ULパターン項目選択HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiSelectItem で呼ばれる。
     */
    public function loadMeisaiSelectItem()
    {
        $this->logger->operation('DL/ULパターン項目選択HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiSelectItem：DL/ULパターン項目選択HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $alwaysListData = [];
        $setListData = [];
        $categoryData = [];
        $shohinListData = [];
        $shokuzaiListData = [];
        $defaultData = [];
        $createDateTime = "";

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf100Dao($this);

        try {

            if ($requestData['patternId'] !== "") {
                if (!$dao->selectExist_pattern($requestData)) {
                    //編集、複製
                    //M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ/M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝの存在チェック
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', '選択されたパターンIDのデータが消去されています。');
                    return;
                }
            }

            //設定画面から「戻る」ボタンでの遷移(既存のワークデータを使用)
            if ($requestData['createDateTime'] === "") {
                //ワーク登録、更新用日付
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //ワークデータを登録
                $this->logger->debug('Fmf100Controller->loadMeisaiSelectItem：[DL/ULパターン項目選択HTML読み込み処理]ワークデータ登録');
                $dao->insertWorkTableList_patternMeisai($createDateTime, $requestData);
                $existWorkFlag = 0;
            } else {
                //明細画面からの遷移
                $createDateTime = $requestData['createDateTime'];
                $existWorkFlag = 1;
            }

            //ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadMeisaiSelectItem：[DL/ULパターン項目選択HTML読み込み処理]ワークデータのレコードを取得');
            //DL/UL項目選択の一覧を取得
            $workData = $dao->selectSearchMeisai_patternMeisai($createDateTime, $requestData, $existWorkFlag);

            foreach ($workData as $value) {
                $isSetData = "0";
                //登録済み項目を取得
                if (($value['選択ﾌﾗｸﾞ'] === "1" && $value['常時表示ﾌﾗｸﾞ'] === "0") ||
                    ((($requestData['actionType'] === "modify" || $requestData['actionType'] === "duplicate") && $value['選択ﾌﾗｸﾞ'] === "1" && $value['常時表示ﾌﾗｸﾞ'] === "1"))) {
                    $setListData[] = [
                        "ﾏｽﾀ識別CD"      => $value['ﾏｽﾀ識別CD'],
                        "項目連番"       => $value['項目連番'],
                        "表示用項目名"   => $value['項目名'],
                        "注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ" => $value['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'],
                        "表示順_設定"    => $value['表示順_設定'],
                        "必須区分"       => $value['必須区分'],
                        "常時表示ﾌﾗｸﾞ"   => $value['常時表示ﾌﾗｸﾞ'],
                        "非表示真偽"     => $this->isHideColumn($value['ﾏｽﾀ識別CD'], $value['項目連番']),
                    ];
                    $isSetData = "1";
                }
                //常時表示項目を取得
                if (($value['常時表示ﾌﾗｸﾞ'] === "1" && $value['ﾏｽﾀ識別CD'] === "0") || ($value['常時表示ﾌﾗｸﾞ'] === "1" && $value['ﾏｽﾀ識別CD'] === "9")) {
                    $alwaysListData[] = [
                        "ﾏｽﾀ識別CD"      => $value['ﾏｽﾀ識別CD'],
                        "項目連番"       => $value['項目連番'],
                        "表示用項目名"   => $value['項目名'],
                        "表示順_設定"    => $value['表示順_設定'],
                        "UL項目区分名称" => $value['UL項目区分名称'],
                        "ｾｯﾄ済みﾌﾗｸﾞ"    => $isSetData
                    ];
                }
                //項目選択一覧（商品情報）（常時表示項目を除外）
                if ($value['常時表示ﾌﾗｸﾞ'] === "0" && $value['ﾏｽﾀ識別CD'] !== "9") {
                    $shohinListData[] = [
                        "ﾏｽﾀ識別CD"       => $value['ﾏｽﾀ識別CD'],
                        "項目連番"        => $value['項目連番'],
                        "表示用項目名"    => $value['項目名'],
                        "ｶﾃｺﾞﾘｰCD"        => $value['ｶﾃｺﾞﾘｰCD'],
                        "注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ"  => $value['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'],
                        "UL項目区分名称"  => $value['UL項目区分名称'],
                        "必須区分"        => $value['必須区分'],
                        "家庭用商品_基本" => $value['家庭用商品_基本'],
                        "家庭用商品_品質" => $value['家庭用商品_品質'],
                        "業務用商品_基本" => $value['業務用商品_基本'],
                        "業務用商品_品質" => $value['業務用商品_品質'],
                        "酒類_基本"       => $value['酒類_基本'],
                        "PITS標準項目"    => $value['PITS標準項目'],
                    ];
                }
                //項目選択一覧（食材情報）（常時表示項目を除外）
                if ($value['常時表示ﾌﾗｸﾞ'] === "0" && $value['ﾏｽﾀ識別CD'] === "9") {
                    $shokuzaiListData[] = [
                        "ﾏｽﾀ識別CD"      => $value['ﾏｽﾀ識別CD'],
                        "項目連番"       => $value['項目連番'],
                        "表示用項目名"   => $value['項目名'],
                        "ｶﾃｺﾞﾘｰCD"       => $value['ｶﾃｺﾞﾘｰCD'],
                        "注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ" => $value['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'],
                        "UL項目区分名称" => $value['UL項目区分名称'],
                    ];
                }
            }

            //商品情報について、カテゴリによるフィルター用クラスを定義
            foreach ($shohinListData as $key => $value) {
                //フィルター
                //ﾏｽﾀ識別CD
                $filter = "master_" . $value["ﾏｽﾀ識別CD"];

                //ｶﾃｺﾞﾘｰCD=0 は ｶﾃｺﾞﾘｰCD=1として扱う
                if ($value["ｶﾃｺﾞﾘｰCD"] === "0") {
                    $filter .= " category_1";
                } else {
                    $filter .= " category_" . $value["ｶﾃｺﾞﾘｰCD"];
                }
                if ($value["家庭用商品_基本"] === "1") {
                    $filter .= " home_basic";
                }
                if ($value["家庭用商品_品質"] === "1") {
                    $filter .= " home_quality";
                }
                if ($value["業務用商品_基本"] === "1") {
                    $filter .= " business_basic";
                }
                if ($value["業務用商品_品質"] === "1") {
                    $filter .= " business_quality";
                }
                if ($value["酒類_基本"] === "1") {
                    $filter .= " liquor_basic";
                }
                if ($value["PITS標準項目"] === "1") {
                    $filter .= " pits";
                }
                if ($value["家庭用商品_基本"] === "0" && $value["家庭用商品_品質"] === "0" && $value["業務用商品_基本"] === "0" && $value["業務用商品_品質"] === "0" && $value["酒類_基本"] === "0" && $value["PITS標準項目"] === "0") {
                    $filter .= " category_none";
                }
                // 非表示項目はフィルタリング対象外
                $shohinListData[$key]["フィルター"] = !$this->isHideColumn($value['ﾏｽﾀ識別CD'], $value['項目連番']) ? $filter : '';
            }

            //商品情報一覧を取得
            $rows = $dao->selectCategoryData();
            foreach ($rows as $value) {
                $categoryData[$value["ﾏｽﾀ識別CD"]][] = [
                    "ｶﾃｺﾞﾘｰCD"   => $value["ｶﾃｺﾞﾘｰCD"],
                    "ｶﾃｺﾞﾘｰ名称" => $value["ｶﾃｺﾞﾘｰ名称"]
                ];
            }

            //項目絞込みの初期値を取得
            $defaultData = $dao->selectDefaultData();

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiSelectItem：[DL/ULパターン項目選択HTML読み込み処理]ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'createDateTime', 'categoryData', 'alwaysListData', 'shohinListData', 'shokuzaiListData', 'setListData', 'defaultData'));
    }
    //endregion

    //region DLパターン設定
    /**
     * DLパターン内容設定HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiSetDl で呼ばれる。
     */
    public function loadMeisaiSetDl()
    {
        $this->logger->operation('DLパターン内容設定HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiSetDl：DLパターン内容設定' . var_export($this->request->getData(), TRUE));

        $patternData = [];
        $hourList = [];
        $minuteList = [];
        $releaseData = [];

        //・変数初期化処理
        $requestData = $this->request->getData();

        $dao = new Fmf100Dao($this);
        $createDateTime = $requestData['createDateTime'];

        try {
            //ワークデータを更新
            $this->logger->debug('Fmf100Controller->loadMeisaiSetDl：[DLパターン内容設定]ワークデータ更新');
            $dao->updateWorkTable_patternMeisai($createDateTime, $requestData);

            //編集時
            if ($requestData["patternId"]) {
                //編集時
                //登録済みのパターンを取得
                $this->logger->debug('Fmf100Controller->loadMeisaiSetDl：DLパターン設定取得');
                $patternData = $dao->selectDLPatternSettingData($requestData["patternId"]);
            }
            //初期値の設定
            $patternData += [
                'ﾌｧｲﾙ形式'                => '0',
                '出力形式'                => '0',
                '圧縮形式'                => '1',
                '商品情報ﾌｧｲﾙ名'          => 'data1',
                'ITF情報ﾌｧｲﾙ名'           => 'data2',
                '内訳情報ﾌｧｲﾙ名'          => 'data3',
                '画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名'  => 'data4',
                '項目名出力ﾌﾗｸﾞ'          => '1',
                '画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ'     => '0',
                'ｱﾚﾙｷﾞｰ情報出力ﾊﾟﾀｰﾝ区分' => '1',
            ];

            //企業ログオンの場合のみ公開設定の取得
            if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
                $this->logger->debug('Fmf100Controller->loadMeisaiSetDl：公開設定取得');
                $releaseData = $dao->selectReleaseData($requestData["patternId"]);
            }

            //時刻セレクトボックス
            for ($idx = 0; $idx < 24; $idx++) {
                $hourList[sprintf('%02d', $idx)] = sprintf('%02d', $idx);
            }

            //分セレクトボックス
            $minuteList = [
                "00" => "00",
                "30" => "30"
            ];
            $resultCode = CODE_SUCCESSFUL;

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiSetDl：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'patternData', 'hourList', 'minuteList', 'releaseData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/updateDlPattern で呼ばれる。
     */
    public function updateDlPattern()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf100Controller->updateDlPattern：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'allergy_include'    => '',
            'allergy_notInclude' => '',
            'allergy_notEntered' => '',
            'allergy_later'      => '',
        ];

        $dao = new Fmf100Dao($this);
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //ファイル名の成形
        $fileType = ($requestData["fileType"] === "0") ? ".CSV" : ".DAT";
        $requestData["shohin"] = $requestData["shohin"] . $fileType;
        $requestData["itf"] = $requestData["itf"] . $fileType;
        $requestData["breakdown"] = $requestData["breakdown"] . $fileType;
        $requestData["attached"] = $requestData["attached"] . $fileType;
        //項目名出力ﾌﾗｸﾞ
        $requestData["itemName"] = ($requestData["itemName"]) ? "1" : "0";
        //食材情報ﾌｧｲﾙ名が入力されている場合
        if ($requestData["shokuzai"] !== "") {
            $requestData["shokuzai"] = $requestData["shokuzai"] . $fileType;
        }
        //出力時刻
        $requestData["outputTime"] = "";
        if ($requestData["outputType"] !== "0") {
            $requestData["outputTime"] = $requestData["outputHour"] . ":" . $requestData["outputMinute"];
        }

        //・更新処理
        try {

            $check = $this->transaction(function () use ($dao, $requestData, $createDateTime) {

                if ($requestData["outputTypeBefore"] !== "2" && $requestData["outputType"] === "2") {
                    //定期パッチの件数をカウント
                    $this->logger->debug('Fmf100Controller->updateDlPattern：定期バッチ数カウント');
                    $count = $dao->countRegularBatch();
                    if ($count + 1 > self::CON_MAX_BATCH_CNT) {
                        //最大件数以上の場合はエラー
                        $this->viewBuilder()->setTemplate('error');
                        return false;
                    }
                }

                //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定]の削除フラグ設定
                $deleteFlag = 0;
                if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
                    if ($requestData["outputType"] !== "0" && $requestData["patternId"] !== "") {
                        //バッチ選択時
                        $deleteFlag = 2;
                    } else if ($requestData["patternId"] !== "") {
                        //更新時
                        $deleteFlag = 1;
                    }
                }

                if ($requestData["patternId"] === "" || $requestData["actionType"] === "duplicate") {
                    //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] の新規登録、または複写時
                    $this->logger->debug('Fmf100Controller->updateDlPattern：[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] の新規登録');
                    //TODO マージに変更
                    $dao->insertDlPatternSetting($requestData, $createDateTime);
                    //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]の最大値を取得
                    $requestData["patternId"] = $dao->getMaxPatternId($requestData);
                } else {
                    //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] の更新
                    $this->logger->debug('Fmf100Controller->updateDlPattern：[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] の更新');
                    //TODO マージに変更
                    $dao->updateDlPatternSetting($requestData, $createDateTime);
                    //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] の削除
                    $this->logger->debug('Fmf100Controller->updateDlPattern：[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] の削除');
                    $dao->deletePatternSettingMeisai($requestData);
                }
                //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] の登録(ワークより取得)
                $dao->insertDlPatternSettingMeisai($requestData);

                //企業ログイン時のみ（M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定）
                if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
                    if ($deleteFlag === 1 || $deleteFlag === 2) {
                        //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定] の削除
                        $this->logger->debug('Fmf100Controller->updateDlPattern：[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定] の削除');
                        $dao->deleteDlPatternSettingRelease($requestData);
                    }
                    if ($deleteFlag === 0 || $deleteFlag === 1) {
                        //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定] の登録
                        $this->logger->debug('Fmf100Controller->updateDlPattern：[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定] の登録');
                        $dao->insertDlPatternSettingRelease($requestData, $createDateTime);
                    }
                }
                return true;
            }, $dao->getConnectionNo());

            if ($check) {
                $resultCode = CODE_SUCCESSFUL;
                if ($requestData["patternId"] === "") {
                    $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
                } else {
                    $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                }
            } else {
                $resultCode = CODE_DB_ERROR;
                $resultMessage = "項目「出力形式」で設定できる\n定期(パッチ)の件数は最大" . self::CON_MAX_BATCH_CNT . "件までです。";
            }
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Fmf100Controller->updateDlPattern：登録・更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //・結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }
    //endregion

    //region ULパターン設定
    /**
     * ULパターン内容設定HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiSetUl で呼ばれる。
     */
    public function loadMeisaiSetUl()
    {
        $this->logger->operation('ULパターン内容設定HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiSetUl：ULパターン内容設定' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $patternData = [];
        $requestData = $this->request->getData();

        $dao = new Fmf100Dao($this);
        $createDateTime = $requestData['createDateTime'];

        try {
            //ワークデータを更新
            $this->logger->debug('Fmf100Controller->loadMeisaiSetUl：[ULパターン内容設定]ワークデータ更新');
            $dao->updateWorkTable_patternMeisai($createDateTime, $requestData);

            //編集時
            if ($requestData["patternId"]) {
                //編集時
                //登録済みのパターンを取得
                $this->logger->debug('Fmf100Controller->loadMeisaiSetUl：ULパターン設定取得');
                $patternData = $dao->selectULPatternSettingData($requestData["patternId"]);
            }

            $resultCode = CODE_SUCCESSFUL;

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiSetUl：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'patternData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/updateUlPattern で呼ばれる。
     */
    public function updateUlPattern()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf100Controller->updateUlPattern：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf100Dao($this);
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //・更新処理
        try {
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {

                if ($requestData["patternId"] === "" || $requestData["actionType"] === "duplicate") {
                    //[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] の新規登録、または複写時
                    $this->logger->debug('Fmf100Controller->updateUlPattern：[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] の新規登録');
                    $dao->insertUlPatternSetting($requestData, $createDateTime);
                    //M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ]の最大値を取得
                    $requestData["patternId"] = $dao->getMaxPatternId($requestData);
                } else {
                    //[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] の更新
                    $this->logger->debug('Fmf100Controller->updateUlPattern：[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] の更新');
                    $dao->updateUlPatternSetting($requestData, $createDateTime);
                    //[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細] の削除
                    $this->logger->debug('Fmf100Controller->updateUlPattern：[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細] の削除');
                    $dao->deletePatternSettingMeisai($requestData);
                }
                //[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細] の登録(ワークより取得)
                $dao->insertUlPatternSettingMeisai($requestData);

            }, $dao->getConnectionNo());

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);

        } catch (AspitException $e) {
            $resultCode = CODE_DB_ERROR;
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $this->logger->error('Fmf100Controller->updateUlPattern：登録・更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //・結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //endregion

    /**
     * 特定の項目を非表示にするかどうか判定する
     *
     * ★ マスタに設定を残すが更新はさせないようにする特殊な対応
     *
     * @param string $keyCode ﾏｽﾀ識別CD
     * @param string $number  項目連番
     * @return bool 非表示の場合true
     */
    private function isHideColumn(string $keyCode, string $number): bool
    {
        // アレルギー物質：まつたけ（ﾏｽﾀ識別CD=0、項目連番=189）
        return $keyCode == 0 && $number == 189;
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
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
