<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf596Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠基本マスタ 店舗別応援設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf596/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
class Tmf596Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.8.3-4';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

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
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf596/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠入力 店舗別応援設定」画面初期表示');
        $this->logger->debug('Tmf596Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13055, 6);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        $dao = new Tmf596Dao($this);
        $kintaiMaster = $dao->selectMKintaiMasterOwnKigyo();

        //・必須マスタ存在チェック

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_OUEN_SETTING_BY_TENPO', 'tmf596', 'loadOuenSettingByTenpo');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH', 'tmf596', 'loadLayerSearch');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH_MEISAI', 'tmf596', 'loadLayerSearchMeisai');
        $this->addJsUrlParameter('URL_LOAD_OUEN_SETTING_BY_TENPO_MEISAI', 'tmf596', 'loadOuenSettingByTenpoMeisai');
        $this->addJsUrlParameter('URL_INSERT_UPDATE', 'tmf596', 'insertUpdateOuenTenpo');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());


        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'kintaiMaster'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf596/loadLayerSearch で呼ばれる。
     */
    public function loadLayerSearch()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tmf596Controller->loadLayerSearch：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();
        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $limit = $requestData['pageLimit'];
        $displayOrder = $requestData['displayOrder'];

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'limit', 'displayOrder'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf596/loadLayerSearchMeisai で呼ばれる。
     */
    public function loadLayerSearchMeisai()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchlayerController->loadLayerMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        //$currentSelected = explode(',', $requestData['currentSelected']);
        // リストデータ取得処理
        try {
            $dao = new Tmf596Dao($this);

            $criteria['codeFrom'] = $requestData['codeFrom'];
            if ($requestData['tenpoCodeMethod'] === '1') {
                $criteria['codeTo'] = $requestData['codeFrom'];
            } else {
                $criteria['codeTo'] = $requestData['codeTo'];
            }
            if ($requestData['tenpoName']) {
                switch ($requestData['tenpoNameMethod']) {
                    case '1':
                        $criteria['name'] = '%' . $requestData['tenpoName'] . '%';
                        break;
                    case '2':
                        $criteria['name'] = $requestData['tenpoName'];
                        break;
                    case '3':
                        $criteria['name'] = $requestData['tenpoName'] . '%';
                        break;
                    case '4':
                        $criteria['name'] = '%' . $requestData['tenpoName'];
                        break;
                }
            }
            $criteria['settingMethod'] = $requestData['settingMethod'];
            $criteria['displayOrder'] = $requestData['displayOrder'];
            $pagingData = new PagingItem();
            if (!($requestData['limit'])) {
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }
            $criteria['kigyoCode'] = $this->getAspitSession()->workComCode();
            $pagingData = $dao->selectSearchLayerPageData($criteria, $pagingData);
            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total > 0) {
                $this->set(compact('requestData', 'pagingData', 'currentSelected'));
            } else {
                $this->viewBuilder()->setTemplate("error");
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
                $this->set(compact('resultMessage'));
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf596/loadOuenSettingByTenpo で呼ばれる。
     */
    public function loadOuenSettingByTenpo()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf596Controller->loadOuenSettingByTenpo：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();
        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;

        try {
            $dao = new Tmf596Dao($this);

            $tenpoInfo = $dao->selectSettingTenpoInfo($requestData['tenpoCode']);

        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadOuenSettingByTenpo失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'tenpoInfo'));
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf596/loadOuenSettingByTenpoMeisai で呼ばれる。
     */
    public function loadOuenSettingByTenpoMeisai()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf596Controller->loadOuenSettingByTenpoMeisai：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();
        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;

        try {
            $dao = new Tmf596Dao($this);

            if ($requestData['chiku'][0] === '0') {
                $criteria['chiku'][0] = '0';
            } else {
                $criteria['chiku'] = $requestData['chiku'];
            }
            if ($requestData['gyotai'][0] === '0') {
                $criteria['gyotai'][0] = '0';
            } else {
                $criteria['gyotai'] = $requestData['gyotai'];
            }
            $criteria['codeFrom'] = $requestData['codeFrom'];
            if ($requestData['tenpoCodeMethod'] === '1') {
                $criteria['codeTo'] = $requestData['codeFrom'];
            } else {
                $criteria['codeTo'] = $requestData['codeTo'];
            }
            if ($requestData['tenpoName']) {
                switch ($requestData['tenpoNameMethod']) {
                    case '1':
                        $criteria['name'] = '%' . $requestData['tenpoName'] . '%';
                        break;
                    case '2':
                        $criteria['name'] = $requestData['tenpoName'];
                        break;
                    case '3':
                        $criteria['name'] = $requestData['tenpoName'] . '%';
                        break;
                    case '4':
                        $criteria['name'] = '%' . $requestData['tenpoName'];
                        break;
                }
            }
            $ownTenpoCode = $requestData['tenpoCode'];
            $meisaiFormData = $dao->selectOuenTenpo($ownTenpoCode, $criteria);
            if (!$meisaiFormData) {
                $resultCode = CODE_NO_RECORD;
            }
            $allTenpoOuenFlag = '1';
            foreach ($meisaiFormData as $key => $row) {
                if ($row['応援可否設定フラグ'] !== '0') {
                    //１店舗でも設定があれば全店舗ﾌﾗｸﾞをfalseに
                    $allTenpoOuenFlag = '0';
                    break;
                }
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadOuenSettingByTenpoMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'ownTenpoCode', 'allTenpoOuenFlag'));
    }

    /**
     * [M_店舗別応援先店舗]登録処理
     */
    public function insertUpdateOuenTenpo()
    {
        $this->getLogger()->operation('所定時間所定日数 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf596Dao($this);

        try {

            $count = 0;

            //再計算対象ワーク登録処理
            $masterDataList = $dao->selectOuenTenpoByTenpo($updateDataList);
            $this->insertReCalculateTargetWork($dao, $updateDataList, $masterDataList);

            $this->transaction(function () use ($dao, $updateDataList, $masterDataList, &$count) {

                $dao->deleteOuenTenpo($updateDataList);

                if (!$updateDataList['ouenFlag_All']) {
                    for ($idx = 1; $idx <= $updateDataList['lineCount']; $idx++) {
                        if ($updateDataList['ouenFlagCheck_' . $idx]) {
                            $dao->insertOuenTenpo($updateDataList,
                                $updateDataList['tenpoCode_' . $idx],
                                $updateDataList['tankaUpSetting_' . $idx],
                                $updateDataList['tankaUpSettingKubun_' . $idx]);
                        }
                    }
                }

                //再計算対象を実テーブルに登録
                $count = $dao->insertKintaiReCalculatePersonalCost($updateDataList['updateDatetime']);

                $allTenpo = $dao->selectAllTenpo();
                $masterDataExistFlag = [];
                $updateDataExistFlag = [];

                //初期化
                foreach ($allTenpo as $key => $row) {
                    $masterDataExistFlag[$row['店舗CD']] = false;
                    if ($updateDataList['ouenFlag_All']) {
                        //全店舗応援にチェックが入っていた場合、true
                        $updateDataExistFlag[$row['店舗CD']] = true;
                    } else {
                        $updateDataExistFlag[$row['店舗CD']] = false;
                    }
                }

                //マスタデータにする店舗をtrueに
                if($masterDataList === []){
                    //レコードがない場合、全店舗応援につき全てtrue
                    foreach ($masterDataExistFlag as $key => $row) {
                        $masterDataExistFlag[$key] = true;
                    }
                }else{
                    foreach ($masterDataList as $key => $row) {
                        $masterDataExistFlag[$row['応援先店舗CD']] = true;
                    }
                }

                //全店舗応援にチェックが入っていない場合、チェックが入っている店舗分trueに
                if (!$updateDataList['ouenFlag_All']) {
                    for ($idx = 1; $idx <= $updateDataList['lineCount']; $idx++) {
                        if ($updateDataList['ouenFlagCheck_' . $idx]) {
                            $updateDataExistFlag[$updateDataList['tenpoCode_' . $idx]] = true;
                        }
                    }
                }

                //自店舗分更新
                $dao->deleteEmployeeInformationUpdateControl($updateDataList['ownTenpoCode']);
                $dao->insertEmployeeInformationUpdateControl($updateDataList['ownTenpoCode'], $updateDataList);

                for ($idx = 1; $idx <= $updateDataList['lineCount']; $idx++) {
                    if ($masterDataExistFlag[$updateDataList['tenpoCode_' . $idx]] !== $updateDataExistFlag[$updateDataList['tenpoCode_' . $idx]]) {
                        //Z_従業員情報更新管理
                        $dao->deleteEmployeeInformationUpdateControl($updateDataList['tenpoCode_' . $idx]);

                        $dao->insertEmployeeInformationUpdateControl($updateDataList['tenpoCode_' . $idx], $updateDataList);
                    }
                }

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode',
            'resultMessage', 'count'));

    }

    /**
     * 再計算対象登録処理
     *
     * @param Tmf596Dao $dao データベースアクセス
     * @param array     $dataList
     * @param array     $masterDataList
     * @return bool true:成功 false:失敗
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function insertReCalculateTargetWork(Tmf596Dao $dao, array $dataList, array $masterDataList)
    {

        try {
            $kintaiMasterDataList = $dao->selectKintaiMaster();
        } catch (AspitDatabaseException $e) {
            $kintaiMasterDataList = [];
        }

        //ない場合、新規として再計算対象なし
        if (!$kintaiMasterDataList) {
            return true;
        }

        //人件費に関わる項目に変更がない場合、再計算対象なし
        if (!$this->validateChangePersonalCostColumn($dataList, $masterDataList)) {
            return true;
        }

        $shoriDate = date_create_immutable($dataList['updateDatetime'])->format(DateTimeUtility::DATE);

        //今月度の取得
        $baseGetsudo = $this->getGetsudo($shoriDate, $kintaiMasterDataList['締日'], $kintaiMasterDataList['月度ﾌﾗｸﾞ']);
        //今月度PAの取得
        $baseGetsudoPa = $this->getGetsudo($shoriDate, $kintaiMasterDataList['締日PA'], $kintaiMasterDataList['月度ﾌﾗｸﾞPA']);

        //月度単位のループ
        for ($idx = 0; $idx <= 2; $idx++) {
            //対象月度の設定
            $getsudo = date_create_immutable($baseGetsudo . '/01')->modify("-{$idx} month")->format('Y/m');
            $getsudoPa = date_create_immutable($baseGetsudoPa . '/01')->modify("-{$idx} month")->format('Y/m');

            //対象月度開始日、終了日の取得
            $getsudoDate = $this->getGetsudoDate($getsudo, $kintaiMasterDataList['締日'], $kintaiMasterDataList['月度ﾌﾗｸﾞ']);
            $getsudoDatePa = $this->getGetsudoDate($getsudoPa, $kintaiMasterDataList['締日PA'], $kintaiMasterDataList['月度ﾌﾗｸﾞPA']);

            //今月度の場合、月度終了日に処理日を設定
            if ($idx === 0) {
                $getsudoDate['to'] = $shoriDate;
                $getsudoDatePa['to'] = $shoriDate;
            }

            $dao->insertKintaiReCalculatePersonalCost_Work($dataList, $getsudo, $getsudoDate, true);
            $dao->insertKintaiReCalculatePersonalCost_Work($dataList, $getsudoPa, $getsudoDatePa, false);

        }

        return true;
    }

    /**
     * 人件費に関わる項目が変更されているか
     *
     * @param array $dataList       更新値
     * @param array $masterDataList マスタ値
     * @return bool true:変更あり false:変更なし
     */
    public function validateChangePersonalCostColumn(array $dataList, array $masterDataList)
    {
        $changeFlag = true;
        $count = 0;
        for ($idx = 1; $idx <= $dataList['lineCount']; $idx++) {
            if ($dataList['ouenFlagCheck_' . $idx] && $dataList['tankaUpSetting_' . $idx] !== '') {
                $count++;
                $changeFlag = true;
            } else {
                $changeFlag = false;
                continue;
            }
            for ($idx2 = 0; $idx2 <= count($masterDataList); $idx2++) {
                if ($dataList['tenpoCode_' . $idx] === $masterDataList[$idx2]['応援先店舗CD']) {
                    if ($masterDataList[$idx2]['単価UP設定区分'] === '1') {
                        $UpSetting = bcmul($masterDataList[$idx2]['単価UP設定'], '100');
                    } else {
                        $UpSetting = $masterDataList[$idx2]['単価UP設定'];
                    }
                    if ($dataList['tankaUpSetting_' . $idx] === $UpSetting &&
                        $dataList['tankaUpSettingKubun_' . $idx] === $masterDataList[$idx2]['単価UP設定区分']) {
                        $changeFlag = false;
                    }
                    break;
                }
            }
            //同じ設定が一つもなければ、変更されている
            if ($changeFlag) {
                return true;
            }
        }

        //設定数チェック
        if (!$changeFlag && $count !== count($masterDataList)) {
            $changeFlag = true;
        }

        //同じ設定が一つもなければ、変更されている
        return $changeFlag;
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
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
