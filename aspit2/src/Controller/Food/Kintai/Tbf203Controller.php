<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf203Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠データ適用区分設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf203/ と対応。
 *
 * @category Controller
 * @version  Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
class Tbf203Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '19.4.2a';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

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
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf203/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('適用区分設定：抽出条件入力画面初期表示');
        $this->logger->debug('「勤怠データ適用区分設定」画面初期表示');
        $this->logger->debug('Tbf203Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2010, 3);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_APPLY_KUBUN_SETTING', 'tbf203', 'loadApplyKubunSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_APPLY_KUBUN_SETTING', 'tbf203', 'loadLayerApplyKubunSetting');
        $this->addJsUrlParameter('URL_UPDATE', 'tbf203', 'update');
        $this->addJsUrlParameter('URL_DELETE', 'tbf203', 'delete');
        $this->addJsStringParameter('FC_MODE', $this->getFCMode());
        $this->addJsBoolParameter('TENPO_LOGON', $this->getAspitSession()->workUserType() === UserType::TENPO);
        $this->addJsStringParameter('TENPO_CODE', $this->getAspitSession()->workBrcCode());
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf203/loadApplyKubunSetting で呼ばれる。
     */
    public function loadApplyKubunSetting()
    {
        $this->logger->operation('適用区分設定：店舗一覧画面表示');
        $this->logger->debug('Tbf203Controller->loadApplyKubunSetting：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData() + [
                'createDateTime' => '',
            ];

        $dao = new Tbf203Dao($this);
        $pagingData = new PagingItem();

        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
                //検索条件を明細の値から複写
                $meisaiFormData['codeFrom'] = $meisaiFormData['searchCodeFrom'];
                $meisaiFormData['codeTo'] = $meisaiFormData['searchCodeTo'];
                $meisaiFormData['tenpoName'] = $meisaiFormData['searchTenpoName'];
                $meisaiFormData['settingMethod'] = $meisaiFormData['searchSettingMethod'];
            }
            $pagingData = $dao->selectPagingItem($pagingData, $meisaiFormData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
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
     * 登録レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf203/loadLayerApplyKubunSetting で呼ばれる。
     */
    public function loadLayerApplyKubunSetting()
    {
        $this->logger->operation('適用区分設定画面表示');
        $this->logger->debug('Tbf203Controller->loadLayerApplyKubunSetting：レイヤ表示処理');

        $meisaiFormData = $this->request->getData();
        $resultCode = CODE_SUCCESSFUL;

        $dao = new Tbf203Dao($this);
        try {

            //単価時間設定取得
            $applyKubunSelect['-1'] = '';
            $count = 0;
            $firstSelect = [
                0 => '-1',
                1 => '-1',
                2 => '-1',
                3 => '-1',
                4 => '-1',
                5 => '-1',
            ];

            if($meisaiFormData['tenpoCode'] === '0'){
                //企業設定の場合、企業設定以外確認する必要なし
                $indexFrom = 4;
            }else{
                $indexFrom = 1;
            }
            for ($i = $indexFrom; $i <= 4; $i++) {
                $applyKubunSelectTemp = $dao->selectTankaTimeSetting($meisaiFormData['tenpoCode'], $i);

                if (count($applyKubunSelectTemp) !== 0) {
                    foreach ($applyKubunSelectTemp as $key => $row) {
                        $applyKubunSelect[$row['適用区分']] = $row['適用区分名'];
                        $firstSelect[$count] = $row['適用区分'];
                        $count += 1;
                    }
                    break;
                } else {
                    if ($i === 4) {
                        throw new AspitException('取得できる設定なし');
                    }
                }
            }
            $requestData = $dao->selectApplyKubunSetting($meisaiFormData['tenpoCode'], $firstSelect);

        } catch (AspitException $e) {
            $this->logger->error(sprintf("loadLayerApplyKubunSetting失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($meisaiFormData, TRUE)));
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->set(compact('resultCode'));
        }

        //View変数の初期化
        $this->set(compact('meisaiFormData', 'requestData', 'applyKubunSelect', 'resultCode'));

    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf203/update で呼ばれる。
     *
     */
    public function update()
    {
        $this->logger->operation('適用区分更新処理');
        $this->logger->debug('Tbf203Controller->update：明細更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $insertFormData = $this->request->getData();
        $dao = new Tbf203Dao($this);

        //[M_勤怠データ_DL六適用区分_変換設定]更新
        $this->logger->debug('Tbf203Controller->update：[M_勤怠データ_DL六適用区分_変換設定]更新');
        try {
            $rowCount = $this->transaction(function () use ($dao, $insertFormData) {
                $dao->deleteKintaiBaseTrafficCostMaster($insertFormData['tenpoCode_loadLayerApplyKubunSetting']);

                return $dao->insertKintaiBaseTrafficCostMaster($insertFormData);
            }, $dao->getConnectionNo());
            if ($rowCount > 0) {
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf203Controller->update：dao->update失敗：' . strval($e));
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * 明細削除処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf203/delete で呼ばれる。
     *
     */
    public function delete()
    {
        $this->logger->operation('適用区分削除処理');
        $this->logger->debug('Tbf203Controller->update：明細削除処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $insertFormData = $this->request->getData();
        $dao = new Tbf203Dao($this);

        //[M_勤怠データ_DL六適用区分_変換設定]更新
        $this->logger->debug('Tbf203Controller->update：[M_勤怠データ_DL六適用区分_変換設定]削除');
        try {
            $rowCount = $this->transaction(function () use ($dao, $insertFormData) {
                return $dao->deleteKintaiBaseTrafficCostMaster($insertFormData['tenpoCode_loadLayerApplyKubunSetting']);
            }, $dao->getConnectionNo());
            if ($rowCount > 0) {
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf203Controller->update：dao->delete失敗：' . strval($e));
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
