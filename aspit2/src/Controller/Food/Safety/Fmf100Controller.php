<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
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
 */
class Fmf100Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 初期ロード件数。TODO:スマートフォンの無限スクロールが無ければ不要。画面デザインに合わせて要調整 */
    const FIRST_LOAD_COUNT = 50;
    //TODO: 不要な場合は削除してください
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    //TODO: 不要な場合は削除してください
    /** アップロード履歴表示件数　直近100件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 100;
    //TODO: 不要な場合は削除してください
    /** 帳票履歴表示日数　直近7日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 7;
    //TODO: 使わない定数は削除すること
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
        //TODO: 対応不可端末がある場合、以下のうち必要な行を有効にしてそれ以外を削除すること。 そうでない場合、この行と以下の行をコメントごと削除すること。
        //$this->AspitAuth->disablePc();
        //$this->AspitAuth->disableTablet();
        //$this->AspitAuth->disableSmartphone();
        //TODO: 通常のプログラムは、メニュー定義にプログラムを登録して、この行と次の行をコメントごと削除すること。
        //$this->AspitAuth->disableAuthorizeValidator();
        //TODO: ポップアップ画面の場合、$this->setIsPopup()を呼び出すこと。
        //TODO: 常にポップアップ画面の場合、判定無しで$this->setIsPopup()を呼び出すこと。
        //TODO: ポップアップになりえない場合は、まるごと削除すること。
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件入力画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件入力画面初期表示');
        $this->logger->debug('Fmf100Controller->index：検索条件入力画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            //TODO: mainTitleは[MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ﾌﾟﾛｸﾞﾗﾑ名]でなければならないので、通常は上記の引数を修正後に以下を削除すること
            $this->mainTitle = '商品情報条件設定';

            $searchFormData = [
                'createDateTime' => '',
                'condition'      => '0',
                'targetTenpo'    => '0',
                'settingType'    => '0',
                'privateType'    => '0',
                'itemType'       => '0'
            ];
            $dao = new Fmf100Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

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
            //必須項目設定
            $this->addJsUrlParameter('URL_LOAD_MEISAI_REQUIRED', 'fmf100', 'loadMeisaiRequired');
            $this->addJsUrlParameter('URL_UPDATE_REQUIRED', 'fmf100', 'updateRequired');
            //非公開商品制御
            $this->addJsUrlParameter('URL_LOAD_MEISAI_PRIVATE', 'fmf100', 'loadMeisaiPrivate');
            //DLパターン設定（明細）
            $this->addJsUrlParameter('URL_LOAD_MEISAI_DL_PATTERN', 'fmf100', 'loadMeisaiDlPattern');
            $this->addJsUrlParameter('URL_DELETE_DL_PATTERN', 'fmf100', 'deleteDlPattern');
            //ULパターン設定（明細）
            $this->addJsUrlParameter('URL_LOAD_MEISAI_UL_PATTERN', 'fmf100', 'loadMeisaiUlPattern');
            //DL/ULパターン設定(設定画面)
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SELECT_ITEM', 'fmf100', 'loadMeisaiSelectItem');

            //DLパターン設定
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SET_DL', 'fmf100', 'loadMeisaiSetDl');
            //ULパターン設定
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SET_UL', 'fmf100', 'loadMeisaiSetUl');

        } catch (AspitException $e) {
            $this->logger->error('Fmf100Controller->index：検索条件入力画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 必須項目設定HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiRequired で呼ばれる。
     */
    public function loadMeisaiRequired()
    {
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
            'itemType'       => '0'
        ];
        $dao = new Fmf100Dao($this);

        try {
            $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
            $requestData['createDateTime'] = $createDateTime;

            //表示情報を取得
            $this->logger->debug('Fmf100Controller->loadMeisaiRequired：[必須項目設定]商品情報一覧');

            //ワークデータを登録
            $this->logger->debug('Fmf100Controller->loadMeisaiRequired：[必須項目設定]ワークデータ登録');
            $dao->insertWorkTableList_required($createDateTime);

            //ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadMeisaiSelectItem：[必須項目設定]ワークデータのレコードを取得');
            $setListData = $dao->selectSearchMeisai_required($createDateTime);

            //選択リストから除外する項目(常時表示項目）
            foreach ($setListData as $value) {
                if ($value['常時表示ﾌﾗｸﾞ'] === "1") {
                    $excludeData[] = [
                        "ﾏｽﾀ識別CD" => $value['ﾏｽﾀ識別CD'],
                        "項目連番"  => $value['項目連番']
                    ];
                }
            }

            //項目選択一覧を取得（必須項目を除外）
            $shohinListData = $dao->selectShohinListData($excludeData);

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
                $shohinListData[$key]["フィルター"] = $filter;
            }

            //商品情報一覧を取得
            $rows = $dao->selectCategoryData();
            foreach ($rows as $value) {
                $categoryData[$value["ﾏｽﾀ識別CD"]][] = [
                    "ｶﾃｺﾞﾘｰCD"   => $value["ｶﾃｺﾞﾘｰCD"],
                    "ｶﾃｺﾞﾘｰ名称" => $value["ｶﾃｺﾞﾘｰ名称"]
                ];
            }


        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiRequired：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'categoryData', 'shohinListData', 'setListData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/updateRequired で呼ばれる。
     */
    public function updateRequired()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf2100Controller->updateRequired：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf100Dao($this);
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);

        //・更新処理
        try {

            $this->transaction(function () use ($dao, $requestData, $createDateTime) {

                //[M_FDB商品情報条件設定_必須項目] の該当データを削除する
                $dao->deleteRequiredSetting();
                //[M_FDB商品情報条件設定_必須項目] の該当データを登録する
                $dao->insertRequiredSetting($requestData, $createDateTime);

            }, $dao->getConnectionNo());

            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
            $resultCode = CODE_SUCCESSFUL;

        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $this->logger->error('fmf251Controller->updateRequired：登録・更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //・結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 非公開商品制御HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiPrivate で呼ばれる。
     */
    public function loadMeisaiPrivate()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('非公開商品制御HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiPrivate：非公開商品制御HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
        ];
        $dao = new Fmf100Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                /*
                //・ワークデータを登録
                $this->logger->debug('Fmf100Controller->loadMeisaiPrivate：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
                */
            } else {
                //・ワークデータ更新
                /*
                $this->logger->debug('Fmf100Controller->loadMeisaiPrivate：[WZ_PHPプロトタイプ用]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
                */
            }

            /*
            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadMeisaiPrivate：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            */
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiPrivate：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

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

        $dao = new Fmf100Dao($this);
        try {

            //DLパターン一覧の取得
            $this->logger->debug('Fmf100Controller->loadMeisaiDlPattern：表示DLパターン一覧取得');
            $meisaiData = $dao->selectDLPatternData();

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
     * URL:/ASPIT_BASE/food/safety/fmf100/deleteDlPattern で呼ばれる。
     */
    public function deleteDlPattern()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Fmf100Controller->delete：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf100Dao($this);

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] の該当データを更新する
                $dao->deleteDlPatternSetting($requestData);
                //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] の該当データを削除する
                $dao->deleteDlPatternSettingMeisai($requestData);
                //[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定] の該当データを削除する
                $dao->deleteDlPatternSettingRelease($requestData);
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

    /**
     * DL/ULパターン項目選択HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiSelectItem で呼ばれる。
     */
    public function loadMeisaiSelectItem()
    {
        $this->logger->operation('DL/ULパターン項目選択HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiSelectItem：DL/ULパターン項目選択HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();

        $dao = new Fmf100Dao($this);

        try {

            //ワーク登録、更新用日付
            //hiddenに保持
            $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

            if ($requestData['patternId']) {
                //編集、複製
                $phase = 1;
                //M_FDB商品情報条件設定_ﾊﾟﾀｰﾝの存在チェック
                if (!$dao->selectExist_pattern($requestData)) {
                    //TODO:存在しない場合はエラー　「選択されたパターンIDのデータが消去されています。」
                }
            } else {
                //新規登録
                $phase = 0;
            }

            //内容設定画面から「戻る」ボタンでの遷移(既存のワークデータを使用)
            /*
            if ($requestData['existWork'] <> "1") {
            }
            */
            //ワークデータを登録
            $this->logger->debug('Fmf100Controller->loadMeisaiSelectItem：[DL/ULパターン項目選択HTML読み込み処理]ワークデータ登録');
            $dao->insertWorkTableList_patternMeisai($createDateTime, $requestData, $phase);

            //ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadMeisaiSelectItem：[DL/ULパターン項目選択HTML読み込み処理]ワークデータのレコードを取得');
            //DL/UL項目選択の一覧を取得
            $setListData = $dao->selectSearchMeisai_patternMeisai($createDateTime);

            //選択リストから除外する項目(常時表示項目）
            foreach ($setListData as $value) {
                if ($value['常時表示ﾌﾗｸﾞ'] === "1") {
                    $excludeData[] = [
                        "ﾏｽﾀ識別CD" => $value['ﾏｽﾀ識別CD'],
                        "項目連番"  => $value['項目連番']
                    ];
                }
            }

            //項目選択一覧（商品情報）を取得（常時表示項目を除外）
            $shohinListData = $dao->selectShohinListData($excludeData);
            //項目選択一覧（食材情報）を取得（常時表示項目を除外）
            $shokuzaiListData = $dao->selectShokuzaiListData($excludeData);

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

                $shohinListData[$key]["フィルター"] = $filter;
            }

            //商品情報一覧を取得
            $rows = $dao->selectCategoryData();
            foreach ($rows as $value) {
                $categoryData[$value["ﾏｽﾀ識別CD"]][] = [
                    "ｶﾃｺﾞﾘｰCD"   => $value["ｶﾃｺﾞﾘｰCD"],
                    "ｶﾃｺﾞﾘｰ名称" => $value["ｶﾃｺﾞﾘｰ名称"]
                ];
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiSelectItem：[DL/ULパターン項目選択HTML読み込み処理]ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'categoryData', 'shohinListData', 'shokuzaiListData', 'setListData', 'createDateTime'));
    }

    /**
     * DLパターン内容設定HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiSetDl で呼ばれる。
     */
    public function loadMeisaiSetDl()
    {
        $this->logger->operation('DLパターン内容設定HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiSetDl：DLパターン内容設定' . var_export($this->request->getData(), TRUE));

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
                $this->logger->debug('Fmf100Controller->loadMeisaiSetDl：DLパターン取得');
                $patternData = $dao->selectDLPatternData_forUpdate($requestData["patternId"]);
            } else {
                //新規登録時
            }

            $releaseData = [];
            //企業ログオンの場合のみ公開設定の取得
            if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
                $this->logger->debug('Fmf100Controller->loadMeisaiSetDl：公開設定取得');
                $releaseData = $dao->selectReleaseData($requestData["patternId"]);
            }

            //時刻セレクトボックス
            $hourList = [];
            for ($idx = 0; $idx < 24; $idx++) {
                $hourList[sprintf('%02d', $idx)] = sprintf('%02d', $idx);
            }

            //分セレクトボックス
            $minuteList = [
                "00" => "00",
                "30" => "30"
            ];

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiSetDl：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'patternData', 'hourList', 'minuteList', 'releaseData'));
    }

    /**
     * DLパターン内容設定追加HTML読み込み処理（スマートフォン用）。
     *
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     * TODO: スマートフォン画面の無限スクロール機能なしの場合は削除してください。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadSetDlPatternForAppend で呼ばれる。
     */
    public function loadSetDlPatternForAppend()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('DLパターン内容設定追加HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadSetDlPatternForAppend：DLパターン内容設定追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Fmf100Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadSetDlPattern：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadSetDlPatternForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }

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

        try {
            //ULパターンの取得
            $this->logger->debug('Fmf100Controller->loadMeisaiUlPattern：表示ULパターン一覧取得');
            $meisaiData = $dao->selectULPatternData();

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

    /**
     * ULパターン明細追加HTML読み込み処理（スマートフォン用）。
     *
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     * TODO: スマートフォン画面の無限スクロール機能なしの場合は削除してください。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadMeisaiUlPatternForAppend で呼ばれる。
     */
    public function loadMeisaiUlPatternForAppend()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ULパターン明細追加HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadMeisaiUlPatternForAppend：ULパターン明細追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Fmf100Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadMeisaiUlPattern：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadMeisaiUlPatternForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }

    /**
     * ULパターン内容設定HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadSetUlPattern で呼ばれる。
     */
    public function loadSetUlPattern()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ULパターン内容設定HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadSetUlPattern：ULパターン内容設定HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
        ];
        $dao = new Fmf100Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Fmf100Controller->loadSetUlPattern：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Fmf100Controller->loadSetUlPattern：[WZ_PHPプロトタイプ用]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadSetUlPattern：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadSetUlPattern：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * ULパターン内容設定追加HTML読み込み処理（スマートフォン用）。
     *
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     * TODO: スマートフォン画面の無限スクロール機能なしの場合は削除してください。
     *
     * URL:/ASPIT_BASE/food/safety/fmf100/loadSetUlPatternForAppend で呼ばれる。
     */
    public function loadSetUlPatternForAppend()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ULパターン内容設定追加HTML読み込み処理');
        $this->logger->debug('Fmf100Controller->loadSetUlPatternForAppend：ULパターン内容設定追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $dao = new Fmf100Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];

            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf100Controller->loadSetUlPattern：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf100Controller->loadSetUlPatternForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('requestData', 'resultCode', 'pagingData'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        //if ($this->isSmartphone()) {
        //    $this->viewTheme = 'Smartphone';
        //}
        //if ($this->isTablet()) {
        //    $this->viewTheme = 'Tablet';
        //}
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

//TODO: 仕入先ログオンの場合に必要。そうでない場合は削除してください。
//    /**
//     * 企業店舗選択の返却。
//     *
//     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
//     *
//     * @return string 企業店舗選択。
//     * @see BaseAspitFoodController
//     */
//    public function getKigyoTenpo(): string
//    {
//        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO;
//    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
        if ($this->fcMode === NULL) {
            //TODO: 引数依存の場合
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
        //TODO: FCModeの指定がない場合（仕入先用画面の場合など）は以下のような固定記述で良い
        //TODO: return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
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
            //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
            //TODO: 企業ユーザログオンの場合、決算日を元に閉店基点日を求める以下のような実装も定番
            //$dao = new MKigyoDao($this);
            //try {
            //    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            //} catch (AspitException $e) {
            //    $this->baseDate = '';
            //}
        }
        return $this->baseDate;
    }

    //endregion
}
