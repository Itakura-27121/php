<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxChikuDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKoguchiController;
use App\Controller\Food\Koguchi\Dao\Tff150Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「経費売上予算入力」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/koguchi/tff150/ と対応。
 *
 * @category Controller
 * @version  Rev 19.1.17  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version  Rev 19.1.30  No.18_057  Be BLOOM様開発案件 by 川村
 */
class Tff150Controller extends BaseAspitKoguchiController
{
    /** 画面Revision。 */
    const REVISION = '19.1.30';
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

        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff150/index で呼ばれる。
     *
     */
    public function index()
    {
        $this->logger->operation('「経費売上予算入力」画面初期表示');
        $this->logger->debug('Tff150Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(6003, 0);

            // 年度目標ボタン押下時、Popup=1
            $hidPopup = $this->isPopupRequest() ? '1' : '0';

            //・変数初期化処理
            $today = date_create_immutable('today');
            $kigyoDao = new MKigyoDao($this);
            $itemKigyo = $kigyoDao->selectByKigyoCode($this->getAspitSession()->workComCode());
            $getsudo = $this->getGetsudo($today->format(DateTimeUtility::DATE), $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
            $this->baseDate = $this->getGetsudoDate($getsudo, $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ'])['to'];
            $nendo = $this->getNendoByGetsudo($getsudo, $itemKigyo['決算月'], $itemKigyo['年度ﾌﾗｸﾞ']);

            //初期表示は次月
            $nextGetsudo = substr(date_create_immutable($getsudo . '/01 1 month')->format(DateTimeUtility::DATE), 0, 7);
            $searchFormData = [
                'pageLimit' => self::PAGE_LIMIT_DEFAULT,
                'nowYear'   => $nendo,
                'minYear'   => $today->modify('-1 year')->format('Y'),
                'maxYear'   => $today->modify('+1 year')->format('Y'),
                'getsudo'   => $nextGetsudo
            ];

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'kigyoCode' => $this->getAspitSession()->workComCode()];
            //-->店舗リストの存在チェック
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            if (!$selectboxTenpoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //-->地区リストの存在チェック
            $selectboxChikuDao = new SelectboxChikuDao($this);
            if (!$selectboxChikuDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '地区'));
                return;
            }

            if ($hidPopup === "0") {
                //コマンドボタン用の遷移先URL
                $urlIndexPopup = AspitPath::getBaseUrlOfPhp() . '/food/koguchi/tff150/index?popup=1&fcmode=' . $this->getFCMode();
                //・画面JavaScriptの変数初期化用配列への追加
                $this->addJsStringParameter('URL_INDEX_POPUP', $urlIndexPopup);
            }
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tff150', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_NENDO_GOAL', 'tff150', 'loadNendoGoal');
            $this->addJsUrlParameter('URL_UPDATE', 'tff150', 'update');

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'hidPopup'));
        } catch (AspitException $e) {
            $this->logger->error('Tff150Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面読み込み処理(共通処理)。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff150/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面読み込み処理(共通処理)');
        $this->logger->debug('Tff150Controller->loadMeisai：明細画面読み込み処理(共通処理)' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'   => '',
                'tenpoKubun'       => $this->getTenpoKubun(),
                'nengetsuSelect'   => '',
                'nengetsuSelect_Y' => '',
                'nengetsuSelect_M' => '',
                'selectChikuCode'  => '',
                'selectTenpoCode'  => '',
                'chikuPKey'        => [0],
                'chikuNameList'    => [],
                'chikuCodeList'    => [],
            ];

        if (!$this->isTenpo()) {
            //選択地区の整形
            $meisaiFormData['chikuCodeList'] = explode(',', $meisaiFormData['chikuCodeList']);
            $meisaiFormData['chikuNameList'] = explode(',', $meisaiFormData['chikuNameList']);
        } else {
            //店舗ログオン時は疑似的に検索条件を準備
            $kigyoCode = $this->getAspitSession()->workComCode();
            $tenpoCode = $this->getAspitSession()->workBrcCode();
            $tenpoPkey = str_pad($kigyoCode, 8, '0', STR_PAD_LEFT)
                . str_pad($tenpoCode, 4, '0', STR_PAD_LEFT);
            $meisaiFormData['tenpoPKey'][] = $tenpoPkey;
            $meisaiFormData['selectTenpoCode'] = $tenpoPkey;
        }

        $kigyoDao = new MKigyoDao($this);
        try {
            //年度：抽出範囲の設定
            $itemKigyo = $kigyoDao->selectByKigyoCode($this->getAspitSession()->workComCode());
            //選択年度を年月日に変換
            $meisaiFormData['nengappiRange'] = ($meisaiFormData['periodMethod'] === '0')
                ? $this->getNendoDateByNendo($meisaiFormData['nendoSelect'], $itemKigyo['決算月'], $itemKigyo['決算日'], $itemKigyo['年度ﾌﾗｸﾞ'], $itemKigyo['月度ﾌﾗｸﾞ'])
                : $this->getGetsudoDate($meisaiFormData['nengetsuSelect'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);

            //選択年度の前年度：年月日
            $meisaiFormData['nengappiRange_lastY'] = [
                'from' => date_create_immutable($meisaiFormData['nengappiRange']['from'] . ' -1 year')->format(DateTimeUtility::DATE),
                'to'   => date_create_immutable($meisaiFormData['nengappiRange']['to'] . ' -1 year')->format(DateTimeUtility::DATE)
            ];

            //選択年度を月度に変換
            $meisaiFormData['getsudoRange'] = ($meisaiFormData['periodMethod'] === '0')
                ? $this->getNendoGetsudoByNendo($meisaiFormData['nendoSelect'], $itemKigyo['決算月'], $itemKigyo['年度ﾌﾗｸﾞ'])
                : ['from' => $meisaiFormData['nengetsuSelect'], 'to' => $meisaiFormData['nengetsuSelect']];

            //選択年度の前年度：月度
            $meisaiFormData['getsudoRange_lastY'] = [
                'from' => substr(date_create_immutable($meisaiFormData['getsudoRange']['from'] . '/01' . ' -1 year')->format(DateTimeUtility::DATE), 0, 7),
                'to'   => substr(date_create_immutable($meisaiFormData['getsudoRange']['to'] . '/01' . ' -1 year')->format(DateTimeUtility::DATE), 0, 7)
            ];

            if ($meisaiFormData['createDateTime'] === '') {
                //INSERTでのみ使う
                //指定前年度の決算日を考慮した月度別の年月日リスト(キーは選択年度)
                for ($month = 1; $month <= 12; $month++) {
                    $strMonth = str_pad((string)$month, 2, '0', STR_PAD_LEFT);
                    if ($month >= (int)substr($meisaiFormData['getsudoRange_lastY']['from'], 6, 2)) {
                        $getsudo = substr($meisaiFormData['getsudoRange']['from'], 0, 4) . '/' . $strMonth;
                        $getsudo_lastY = substr($meisaiFormData['getsudoRange_lastY']['from'], 0, 4) . '/' . $strMonth;
                    } else {
                        $getsudo = substr($meisaiFormData['getsudoRange']['to'], 0, 4) . '/' . $strMonth;
                        $getsudo_lastY = substr($meisaiFormData['getsudoRange_lastY']['to'], 0, 4) . '/' . $strMonth;
                    }
                    $meisaiFormData['nengappiList'][$getsudo] = $this->getGetsudoDate($getsudo_lastY, $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
                }
            }

            //年度 or 月度／地区 or 店舗 で処理分岐
            if ($meisaiFormData['periodMethod'] === '0') {
                //対象期間：年度
                if ($meisaiFormData['kubunMethod'] === '0') {
                    //表示対象：地区
                    $this->loadMeisai_nendo_chiku($meisaiFormData);
                    return;
                } else {
                    //表示対象：店舗
                    $this->loadMeisai_nendo_tenpo($meisaiFormData);
                    return;
                }
            } else {
                //対象期間：月度
                $this->loadMeisai_getsudo($meisaiFormData);
                return;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tff150Controller->loadMeisai：明細画面読み込み処理(共通処理)エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            //・画面固有View変数の初期化
            $this->set(compact('resultCode'));
        }
    }

    /**
     * 明細画面読み込み処理(年度->地区指定検索)。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff150/loadMeisai で呼ばれる。
     *
     * @param array $meisaiFormData 検索条件
     */
    private function loadMeisai_nendo_chiku(array $meisaiFormData)
    {
        $this->logger->operation('明細画面読み込み処理(年度->地区指定検索)');
        $this->logger->debug('Tff150Controller->loadMeisai_nendo_chiku：明細画面読み込み処理(年度->地区指定検索)' . var_export($this->request->getData(), TRUE));

        $dao = new Tff150Dao($this);

        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //------------------------------------------//
                //--         検索実行：初回               --//
                //------------------------------------------//
                // [WK_経費売上予算]の事前削除
                $dao->deleteWKKeihiUriageBudget($meisaiFormData['createDateTime']);
                $this->logger->debug('Tff150Controller->loadMeisai_nendo_chiku：[WK_経費売上予算]の事前削除');
                // [WK_経費売上予算]の登録
                $dao->insertWKKeihiUriageBudget($meisaiFormData);
                $this->logger->debug('Tff150Controller->loadMeisai_nendo_chiku：[WK_経費売上予算]の登録');
            } else {
                //------------------------------------------//
                //--         検索実行：ページ遷移         --//
                //------------------------------------------//
                //地区セレクト再構築のために初期化
                $meisaiFormData['chikuSelect'] = [];
            }
            //-- 明細セレクトの配列準備 --
            //地区CD => 地区名に変換
            foreach ($meisaiFormData['chikuCodeList'] as $index => $data) {
                $meisaiFormData['chikuSelect'][$data] = $meisaiFormData['chikuNameList'][$index];
            }

            //明細データ取得
            $resultMeisaiData = $dao->selectMeisaiDataList($meisaiFormData);
            $this->logger->debug('Tff150Controller->loadMeisai_nendo_chiku：明細データの取得');

            if (count($resultMeisaiData['meisaiData']) === 0) {
                //店舗が無い
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tff150Controller->loadMeisai_nendo_chiku：明細画面読み込み処理(年度->地区指定検索)エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'resultMeisaiData'));
    }

    /**
     * 明細画面読み込み処理(年度->店舗指定検索)。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff150/loadMeisai で呼ばれる。
     *
     * @param array $meisaiFormData 検索条件
     */
    private function loadMeisai_nendo_tenpo(array $meisaiFormData)
    {
        $this->logger->operation('明細画面読み込み処理(年度->店舗指定検索)');
        $this->logger->debug('Tff150Controller->loadMeisai_nendo_tenpo：明細画面読み込み処理(年度->店舗指定検索)' . var_export($this->request->getData(), TRUE));

        $dao = new Tff150Dao($this);
        $pagingData = new PagingItem();
        $chikuTenpoList = [];
        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //------------------------------------------//
                //--         検索実行：初回               --//
                //------------------------------------------//
                // [WK_経費売上予算]の事前削除
                $dao->deleteWKKeihiUriageBudget($meisaiFormData['createDateTime']);
                $this->logger->debug('Tff150Controller->loadMeisai_nendo_tenpo：[WK_経費売上予算]の事前削除');

                // [WK_経費売上予算]の登録
                $dao->insertWKKeihiUriageBudget($meisaiFormData);
                $this->logger->debug('Tff150Controller->loadMeisai_nendo_tenpo：[WK_経費売上予算]の登録');

                if (!$this->isTenpo()) {
                    //-- 明細セレクトの配列準備 --
                    foreach ($meisaiFormData['chikuCodeList'] as $index => $data) {
                        $meisaiFormData['chikuSelect'][$data] = $meisaiFormData['chikuNameList'][$index];
                    }
                    //ワークから選択地区の地区・店舗を取得
                    $chikuTenpoList = $dao->selectChikuAndTenpoForMeisaiSelect($meisaiFormData);
                    if ($chikuTenpoList) {
                        //初回は選択店舗のうち、先頭のデータ
                        $meisaiFormData['selectTenpoCode'] = str_pad($chikuTenpoList[0]['企業CD'], 8, '0', STR_PAD_LEFT)
                            . str_pad($chikuTenpoList[0]['店舗CD'], 4, '0', STR_PAD_LEFT);
                    }
                } else {
                    $meisaiFormData['tenpoSelect'] = [];
                }
            } else {
                //------------------------------------------//
                //--         検索実行：ページ遷移         --//
                //------------------------------------------//
                $meisaiFormData['selectChikuCode'] = $meisaiFormData['chikuSelect'];
                //地区セレクトの再構築
                $meisaiFormData['chikuSelect'] = [];
                //地区CD => 地区名に変換
                foreach ($meisaiFormData['chikuCodeList'] as $index => $data) {
                    $meisaiFormData['chikuSelect'][$data] = $meisaiFormData['chikuNameList'][$index];
                }
                //ワークから選択地区の地区・店舗を取得
                $chikuTenpoList = $dao->selectChikuAndTenpoForMeisaiSelect($meisaiFormData);
                if (!$this->notEmpty($meisaiFormData['selectTenpoCode'])) {
                    //地区変更時は先頭店舗のデータ
                    if ($chikuTenpoList) {
                        //地区配下に店舗がある場合、先頭のデータ
                        $meisaiFormData['selectTenpoCode'] = str_pad($chikuTenpoList[0]['企業CD'], 8, '0', STR_PAD_LEFT)
                            . str_pad($chikuTenpoList[0]['店舗CD'], 4, '0', STR_PAD_LEFT);
                    }
                }
            }

            $page_tenpo = 1;
            if ($chikuTenpoList) {
                //店舗セレクト用の配列作成
                foreach ($chikuTenpoList as $index => $data) {
                    $chikuPKey = str_pad($data['企業CD'], 8, '0', STR_PAD_LEFT)
                        . str_pad($data['地区CD'], 4, '0', STR_PAD_LEFT);
                    $tenpoPKey = str_pad($data['企業CD'], 8, '0', STR_PAD_LEFT)
                        . str_pad($data['店舗CD'], 4, '0', STR_PAD_LEFT);
                    if ($meisaiFormData['selectChikuCode'] === $chikuPKey) {
                        //選択地区配下の選択店舗のみセレクトに追加
                        $meisaiFormData['tenpoSelect'][$tenpoPKey] = $data['店舗名称'];
                    }
                }
                // 選択店舗のページ番号を返す
                foreach ($meisaiFormData['tenpoSelect'] as $pkey => $name) {
                    if ($meisaiFormData['selectTenpoCode'] === (string)$pkey) break;
                    $page_tenpo++;
                }
            }

            //明細データ取得
            $resultMeisaiData = $dao->selectMeisaiDataList($meisaiFormData);
            $this->logger->debug('Tff150Controller->loadMeisai_nendo_tenpo：明細データの取得');

            if (count($resultMeisaiData['meisaiData']) === 0 || !key_exists('tenpoSelect', $meisaiFormData)) {
                //店舗が無い
                $resultCode = CODE_NO_RECORD;
            } else {
                //指定ページへのページネーション
                $pagingData->maxpage = count($meisaiFormData['tenpoSelect']);
                $pagingData->page = $page_tenpo;

                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tff150Controller->loadMeisai_nendo_tenpo：明細画面読み込み処理(年度->店舗指定検索)エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'meisaiFormData', 'resultMeisaiData'));
    }

    /**
     * 明細画面読み込み処理(月度指定検索)。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff150/loadMeisai で呼ばれる。
     *
     * @param array $meisaiFormData 検索条件
     */
    private function loadMeisai_getsudo(array $meisaiFormData)
    {
        $this->logger->operation('明細画面読み込み処理(月度指定検索)');
        $this->logger->debug('Tff150Controller->loadMeisai_getsudo：明細画面読み込み処理(月度指定検索)' . var_export($this->request->getData(), TRUE));

        $dao = new Tff150Dao($this);
        $pagingData = new PagingItem();
        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //------------------------------------------//
                //--         検索実行：初回               --//
                //------------------------------------------//
                // [WK_経費売上予算]の事前削除
                $dao->deleteWKKeihiUriageBudget($meisaiFormData['createDateTime']);
                $this->logger->debug('Tff150Controller->loadMeisai_getsudo：[WK_経費売上予算]の事前削除');

                // [WK_経費売上予算]の登録
                $dao->insertWKKeihiUriageBudget($meisaiFormData);
                $this->logger->debug('Tff150Controller->loadMeisai_getsudo：[WK_経費売上予算]の登録');

                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //------------------------------------------//
                //--         検索実行：ページ遷移         --//
                //------------------------------------------//
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            }

            //明細データ取得
            $pagingData = $dao->selectMeisaiPagingItem($meisaiFormData, $pagingData);
            $this->logger->debug('Tff150Controller->loadMeisai_getsudo：明細データの取得');
            $resultMeisaiData = $pagingData->data;

            if (count($resultMeisaiData['meisaiData']) === 0) {
                //店舗が無い
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tff150Controller->loadMeisai_getsudo：明細画面読み込み処理(月度指定検索)エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'meisaiFormData', 'resultMeisaiData'));
    }

    /**
     * 年度目標入力画面読み込み処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff150/loadNendoGoal で呼ばれる。
     *
     */
    public function loadNendoGoal()
    {
        $this->logger->operation('年度目標入力画面読み込み処理');
        $this->logger->debug('Tff150Controller->loadNendoGoal：年度目標入力画面読み込み処理' . var_export($this->request->getData(), TRUE));

        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => '',
                'tenpoKubun'     => $this->getTenpoKubun()
            ];
        $kigyoDao = new MKigyoDao($this);
        $dao = new Tff150Dao($this);
        try {
            $itemKigyo = $kigyoDao->selectByKigyoCode($this->getAspitSession()->workComCode());
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //------------------------------------------//
                //--               初回表示               --//
                //------------------------------------------//
                //・変数初期化処理
                $nextYearDay = date_create_immutable('today +1 year');
                $getsudo = $this->getGetsudo($nextYearDay->format(DateTimeUtility::DATE), $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
                $nextNendo = $this->getNendoByGetsudo($getsudo, $itemKigyo['決算月'], $itemKigyo['年度ﾌﾗｸﾞ']);
                //年度ボタン：基準年度
                $meisaiFormData['thisYear'] = $nextNendo;
                //年度ボタン：選択年度
                $meisaiFormData['selectNendo'] = $nextNendo;
            }

            //年度：抽出範囲の設定
            //選択年度を年月日に変換
            $meisaiFormData['nengappiRange'] = $this->getNendoDateByNendo($meisaiFormData['selectNendo'], $itemKigyo['決算月'], $itemKigyo['決算日'], $itemKigyo['年度ﾌﾗｸﾞ'], $itemKigyo['月度ﾌﾗｸﾞ']);
            //選択年度の前年度
            $meisaiFormData['nengappiRange_lastY'] = [
                'from' => date_create_immutable($meisaiFormData['nengappiRange']['from'] . ' -1 year')->format(DateTimeUtility::DATE),
                'to'   => date_create_immutable($meisaiFormData['nengappiRange']['to'] . ' -1 year')->format(DateTimeUtility::DATE)
            ];
            //選択年度を月度に変換
            $meisaiFormData['getsudoRange'] = $this->getNendoGetsudoByNendo($meisaiFormData['selectNendo'], $itemKigyo['決算月'], $itemKigyo['年度ﾌﾗｸﾞ']);

            //選択年度の前年度：月度
            $meisaiFormData['getsudoRange_lastY'] = [
                'from' => substr(date_create_immutable($meisaiFormData['getsudoRange']['from'] . '/01' . ' -1 year')->format(DateTimeUtility::DATE), 0, 7),
                'to'   => substr(date_create_immutable($meisaiFormData['getsudoRange']['to'] . '/01' . ' -1 year')->format(DateTimeUtility::DATE), 0, 7)
            ];

            //明細データ取得
            $resultMeisaiList = $dao->selectMeisaiForNendoGoal($meisaiFormData);
            $this->logger->debug('Tff150Controller->loadNendoGoal：明細データの取得');

            if (count($resultMeisaiList['meisaiData']) === 0) {
                //店舗が無い
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tff150Controller->loadNendoGoal：年度目標入力画面エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'resultMeisaiList'));
    }

    /**
     * 年度利益目標更新処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff150/update で呼ばれる。
     *
     */
    public function update()
    {
        $this->logger->operation('年度利益目標更新処理');
        $this->logger->debug('Tff150Controller->update：年度利益目標更新処理：' . var_export($this->request->getData(), TRUE));

        $meisaiFormData = $this->request->getData();
        $dao = new Tff150Dao($this);
        try {
            //更新処理
            $dao->mergeFChikuNendoProfitGoal($meisaiFormData);
            $this->logger->debug('Tff150Controller->update：[F_地区別年度利益目標]への更新処理');

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $this->logger->error('Tff150Controller->update：年度利益目標更新エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode'));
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
