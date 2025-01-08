<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Fcseikyu;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitFcseikyuController;
use App\Controller\Food\Fcseikyu\Dao\Tof020Dao;

/**
 * 「FC入金入力」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/fcseikyu/tof020/ と対応。
 *
 * @category Controller
 * @version  Rev 23.4.27  V2A9-72 FC請求の適格請求書対応 新規作成 by 鷺山
 * @version  Rev 25.1.6   V2A9-1177 【保守対応】FC入金入力の調整金額チェック修正対応（help-12980） by 末永
 */
class Tof020Controller extends BaseAspitFcseikyuController
{
    //region 定数

    /** 画面Revision。 */
    const REVISION = '25.1.6';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //endregion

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
     * URL:/ASPIT_BASE/food/fcseikyu/tof020/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tof020Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(15001, 0);

            //・変数初期化処理
            $dao = new Tof020Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;
            $minYear = date_create()->modify('-2 year')->format('Y');
            $maxYear = date_create()->modify('+1 year')->format('Y');
            $searchFormData = date_create()->format('Y/m/d');

            //-->対象FCｼﾞｰ企業の存在チェック
            $this->logger->operation('対象企業取得');
            $this->logger->debug('Tof020Controller->index：対象企業取得');
            try {
                $kigyoList = $dao->selectFCSeeList();
                if ($kigyoList) {
                    $kigyoList = ['0' => '全ての企業'] + $kigyoList;
                    $resultCode = CODE_SUCCESSFUL;
                    $resultMessage = '';
                }
                else {
                    $resultCode = CODE_NO_RECORD;
                    $this->viewBuilder()->setTemplate('error');
                    $resultMessage = '残高管理機能を利用している企業が存在しません。';
                }
            } catch (AspitDatabaseException $e) {
                $this->logger->error('Tof020Controller->index：対象企業取得処理失敗', $e);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR));
                return;
            }
            $this->logger->debug('Tof020Controller->loadMeisai：対象企業取得：END：' . $resultCode);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tof020', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_NYUKIN', 'tof020', 'updateNyukin');
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);

            //・画面固有View変数の初期化
            $this->set(compact('pageLimit','minYear', 'maxYear', 'searchFormData', 'kigyoList', 'resultCode', 'resultMessage'));
        } catch (AspitException $e) {
            $this->logger->error('Tof020Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面表示処理HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof020/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面表示処理HTML読み込み処理');
        $this->logger->debug('Tof020Controller->loadMeisai：明細画面表示処理HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tof020Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tof020Controller->loadMeisai：[WO_入金2023]ワークデータ作成');
                $dao->insertWorkTable($createDateTime, $requestData);
                $this->logger->debug('Tof020Controller->loadMeisai：[WO_入金2023]ワークデータ作成.成功');

                //・今回の入金予定額計算用項目を取得
                $this->logger->debug('Tof020Controller->loadMeisai：今回入金予定額計算用項目取得');
                $calcItem = $dao->selectCalcItem($requestData);

                //・今回の入金予定額を取得
                $this->logger->debug('Tof020Controller->loadMeisai：今回入金予定額取得');
                for($idx = 0; $idx < count($calcItem); $idx++ ) {
                    $requestData['idx'] = $idx;
                    $this->logger->debug('Tof020Controller->loadMeisai：今回残高・請求日取得');
                        $zandakaSeikyu = $dao->selectZandaka($requestData, $calcItem);
                        if (!empty($zandakaSeikyu)) {
                            if ($zandakaSeikyu['締日'] === '99') {
                                //締日＝99の場合yyyy/MM/99となっているため
                                $zandakaSeikyu['請求締日'] = date_create_immutable(substr($zandakaSeikyu['請求締日'], 0, 7) . '/01')->modify('-1 day')->format('Y/m/d');
                            } else {
                                $zandakaSeikyu['請求締日'] = date_create_immutable($zandakaSeikyu['請求締日'])->modify('-1 month')->format('Y/m/d');
                            }
                            $nyukinKingaku = $dao->selectNyukinKingaku($requestData, $calcItem, $zandakaSeikyu);
                            $nyukinYoteiGaku = $zandakaSeikyu['今回残高'] - $nyukinKingaku;

                            if($zandakaSeikyu['今回残高'] === '0' && $nyukinKingaku === '0') {
                                $this->logger->debug('Tof020Controller->loadMeisai：今回残高・請求日取得-データなし更新スキップ');
                            } else {
                                //・今回の入金予定額取得によるワークデータ更新
                                $this->logger->debug('Tof020Controller->loadMeisai：[WO_入金2023]ワークデータ更新');
                                $dao->updateWorkByNyukinYoteiGaku($createDateTime, $calcItem, $requestData, $nyukinYoteiGaku);
                            }
                        }
                }

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tof020Controller->loadMeisai：[WO_入金2023]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・明細データを取得
            $this->logger->debug('Tof020Controller->loadMeisai：明細データを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tof020Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 入金予定額更新処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof020/updateNyukin で呼ばれる。
     */
    public function updateNyukin()
    {
        $this->logger->operation('入金予定額更新処理');
        $this->logger->debug('Tof020Controller->updateNyukin：入金予定額更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tof020Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tof020Controller->updateNyukin：[WO_入金]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);
            //・トランザクションテーブルの更新
            list($deleteCount, $insertCount) = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateNyukin($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($deleteCount > 0 || $insertCount > 0) {
                $this->logger->debug('Tof020Controller->updateNyukin：入金予定額更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tof020Controller->updateNyukin：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tof020Controller->updateNyukin：入金予定額更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //endregion

    //region 実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::FC_SER;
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
