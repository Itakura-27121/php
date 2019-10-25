<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\Food\Master\ShokuzaiDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl10Dao;


/**
 * 「割戻設定マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl10/ と対応。
 *
 * @category Controller
 * @version  Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
class Tmfl10Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '17.12.13';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl10/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('割戻設定マスタ画面初期表示');
        $this->logger->debug('Tmfl10Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13052, 0);

        //・変数初期化処理
        $minYear = date_create('now')->modify('-1 year')->format('Y');
        $maxYear = date_create('now')->modify('+1 year')->format('Y');

        $searchFormData = [
            'pageLimit'                   => self::PAGE_LIMIT_DEFAULT,
            'shiiresakiCode'              => 0,
            'daibunruiCode'               => 0,
            'shokuzaiCodeFrom'            => '',
            'shokuzaiCodeTo'              => '',
            'shokuzaiCodeList'            => '',
            'shokuzaiCodeMethod'          => CodeMethod::VALUE,
            'shokuzaiName'                => '',
            'dateBaseDate'                => date_create('now')->format('Y/m/d'),
            'baseDateLater'               => 0,
            'extractionNotConfigured'     => False,
            'displayData_Shiiresaki'      => ExistsFilter::ALL,
            'nonDisplayMeisai_Shiiresaki' => False,
            'displayData_Daibunrui'       => ExistsFilter::ALL,
            'nonDisplayMeisai_Daibunrui'  => False,
            'displayData_Shokuzai'        => ExistsFilter::ALL,
            'nonDisplayMeisai_Shokuzai'   => False,
            'displayHandlingEndShokuzai'  => False,
            'displayRebateRate'           => False,
            'displaySettings'             => 0,
        ];

        //・必須マスタ存在チェック
        //-->仕入先リストの存在チェック
        $selectboxShiiresakiDao = new SelectboxShiiresakiDao($this);
        if (!$selectboxShiiresakiDao->selectExistList($searchFormData)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
            return;
        }

        //-->大分類リストの存在チェック
        $selectboxDaibunruiDao = new SelectboxDaibunruiDao($this);
        if (!$selectboxDaibunruiDao->selectExistList($searchFormData)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'));
            return;
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tmfl10', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tmfl10', 'loadView03');
        $this->addJsUrlParameter('URL_INSERT', 'tmfl10', 'insert');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);
        //・画面固有View変数の初期化
        $this->set(compact('minYear', 'maxYear', 'searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl10/loadView02 で呼ばれる。
     *
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmfl10Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => '',
            ];
        $dao = new Tmfl10Dao($this);
        $pagingData = new PagingItem();
        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create('now')->format('Y/m/d H:i:s');
                //[WTM_割戻設定]ワークデータを作成
                $this->logger->debug('Tmfl10Controller->loadView02：[WTM_割戻設定]ワークデータを作成');
                $dao->insertWorkBySearchCriteria($meisaiFormData['createDateTime'], $meisaiFormData);
                //割戻設定登録後の次回検索の場合はページ数をキープする(それ以外[初回検索]の場合は１ページ目を表示)
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                if ($meisaiFormData['holdPageNum_updateRebateSettings'] !== "0") {
                    $pagingData->page = $meisaiFormData['holdPageNum_updateRebateSettings'] - 0;
                } else {
                    $pagingData->page = 1;
                }
            } else {
                //[WTM_割戻設定]ワークデータ更新
                $this->logger->debug('Tmfl10Controller->loadView02：[WTM_割戻設定]ワークデータ更新');
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            }
            //[WTM_割戻設定]ワークデータのレコードを取得
            $this->logger->debug('Tmfl10Controller->loadView02：[WTM_割戻設定]ワークデータのレコードを取得');
            $pagingData = $dao->selectWorkPagingItem($meisaiFormData['createDateTime'], $pagingData);

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } elseif ($pagingData->total > 10000) {
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData'));
    }

    /**
     * 割戻設定レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl10/loadView03 で呼ばれる。
     * @throws AspitException
     */
    public function loadView03()
    {
        $this->logger->operation('割戻設定レイヤ表示');
        $this->logger->debug('Tmfl10Controller->loadView03：割戻設定レイヤ表示処理');

        $resultMessage = "";

        $dao = new Tmfl10Dao($this);

        $rebateSettingsHeaderData = $this->request->getData();

        //[M_割戻基本設定]存在チェック
        if (!$dao->selectExistsRebateBaseSettingMasterByKey($rebateSettingsHeaderData['shiiresakiCode'])) {
            $resultMessage = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED,"割戻基本設定");
        }

        //・必須マスタ存在チェック
        switch ($rebateSettingsHeaderData["settingUnit"]) {
            case "1":
                //-->仕入先リストの存在チェック
                $selectboxShiiresakiDao = new SelectboxShiiresakiDao($this);
                if (!$selectboxShiiresakiDao->selectExistList(["codeFrom" => $rebateSettingsHeaderData["shiiresakiCode"], "codeTo" => $rebateSettingsHeaderData["shiiresakiCode"]])) {
                    $resultMessage = "企業仕入先マスタが削除されています。検索実行からやり直してください。";
                }
                break;
            case "2":
                //-->大分類リストの存在チェック
                $selectboxDaibunruiDao = new SelectboxDaibunruiDao($this);
                if (!$selectboxDaibunruiDao->selectExistList(["codeFrom" => $rebateSettingsHeaderData["daibunruiCode"], "codeTo" => $rebateSettingsHeaderData["daibunruiCode"]])) {
                    $resultMessage = "大分類マスタが削除されています。検索実行からやり直してください。";
                }
                break;
            case "3":
                //-->M_業者企業食材リストの存在チェック
                $shokuzaiDao = new ShokuzaiDao($this);
                if (!$shokuzaiDao->selectExistMGyoshaKigyoShokuzaiByKey($rebateSettingsHeaderData["shiiresakiCode"], $rebateSettingsHeaderData["kigyoShokuzaiCode"], $rebateSettingsHeaderData["gyoshaShokuzaiCode"])) {
                    $resultMessage = "食材が削除されています。検索実行からやり直してください。";
                }
                break;
        }

		//エラーが無い場合、レイヤの中身の取得処理を行う
        if($resultMessage == ""){

            $rebateSettings = $dao->selectRebateSettingItemByShokuzaiCode($rebateSettingsHeaderData["shiiresakiCode"], "0", "", "");
            if ($rebateSettingsHeaderData["settingUnit"] !== "1") {
                $rebateSettings = array_merge($rebateSettings,
                    $dao->selectRebateSettingItemByShokuzaiCode($rebateSettingsHeaderData["shiiresakiCode"], $rebateSettingsHeaderData["daibunruiCode"], "", ""));
                if ($rebateSettingsHeaderData["settingUnit"] !== "2") {
                    $rebateSettings = array_merge($rebateSettings,
                        $dao->selectRebateSettingItemByShokuzaiCode($rebateSettingsHeaderData["shiiresakiCode"], $rebateSettingsHeaderData["daibunruiCode"], $rebateSettingsHeaderData["kigyoShokuzaiCode"], $rebateSettingsHeaderData["gyoshaShokuzaiCode"]));
                }
            }

            foreach ($rebateSettings as $key => $arr) {
                /* 有効設定項目の編集 */
                if ($arr["設定単位"] === "3"
                    && $arr["開始日"] <= $rebateSettingsHeaderData["dateBaseDate"] && $rebateSettingsHeaderData["dateBaseDate"] <= $arr["終了日"]) {
                    $rebateSettings[$key]["有効設定"] = "*";
                    break;
                }
            }

        }

        //View変数の初期化
        $this->set(compact('rebateSettings', 'rebateSettingsHeaderData', 'resultMessage'));
    }

    /**
     * 登録実行処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl10/insert で呼ばれる。
     */
    public function insert()
    {
        $this->logger->operation('登録実行処理');
        $this->logger->debug('Tmfl10Controller->insert：登録実行処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmfl10Dao($this);

        //[M_割戻価格設定]の更新処理
        $this->getConn()->beginTransaction();
        try {
            $data = $this->request->getData();
            $data['userId'] = $this->getLogonUserId();
            $data['updateDateTime'] = date_create('now')->format('Y/m/d H:i:s');

            //登録予定マスタレコードの重複キーデータを削除
            $dao->DeleteTranData($data);

            //登録予定マスタレコードを1件ずつ登録
            for ($i = 0; $i < $data["rowCount_insertTable"]; $i++) {
                if ($data['rowUpperSettingFlg_' . $i] == "0" && $data['rowDeleteFlg_' . $i] == "0") {
                    //適用終了日・適用開始日について登録する形に整形する
                    if (empty($data['dateRebateSettingStartDate_' . $i])) {
                        $data['dateRebateSettingStartDate_' . $i] = "0000/00/00";
                    }
                    if (empty($data['dateRebateSettingEndDate_' . $i])) {
                        $data['dateRebateSettingEndDate_' . $i] = "9999/99/99";
                    }
                    //登録実行
                    if (!empty($data['rebateSettingValue_' . $i] && !$dao->selectExistsRebateSettingMasterByKey($data, $i))) {
                        $dao->insertTranData($data, $i);
                    }
                }
            }
            //登録成功
            $this->getConn()->commit();
            $resultCode = 0;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL)
                . "<br/> 一覧を最新の情報で表示するには再度検索を押してください。";
        } catch (AspitException $e) {
            $this->getConn()->rollback();
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl10Controller->insert：dao->insertTranData失敗：' . strval($e));
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //↓以下の３つは各画面で個別に実装する事。

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @throws AspitException DBエラー発生時
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }
}
