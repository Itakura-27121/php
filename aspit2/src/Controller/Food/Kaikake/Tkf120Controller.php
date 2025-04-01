<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake;

//インポート
use App\Common\Dao\Food\Shiire\ShiireDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKaikakeController;
use App\Controller\Food\Kaikake\Dao\Tkf120Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「買掛照合」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kaikake/tkf120/ と対応。
 *
 * @category Controller
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */
class Tkf120Controller extends BaseAspitKaikakeController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.10.10b';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
        //対応不可端末
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf120/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tkf120Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(11006, 0);

            //・変数初期化処理
            $dao = new Tkf120Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;


            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'                    => $this->getFCMode(),
                'tenpoKubun'                => $this->getTenpoKubun(),
                'baseDate'                  => $this->getBaseDate(),
                'filterAspitShiiresakiOnly' => 1,
                'shiiresakiFilter'          => 1,
            ];

            if ($this->fcMode === fcmode::FC_SEE) {
                //-->FCジー企業の存在チェック
                if (!$dao->selectExistFcSeeKigyoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                    return;
                }
            }
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }
            //-->仕入先リストの存在チェック
            if (!$dao->selectExistShiiresakiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
                return;
            }


            $todayDate = date_create_immutable('today');
            $searchFormData = [
                'minYear'      => $todayDate->modify('-2 year')->format('Y'),
                'maxYear'      => $todayDate->modify('+1 day')->format('Y'),
                'targetDateTo' => $todayDate->format('Y/m/d'),
            ];
            $searchFormData['targetGetsudo'] = $todayDate->format('Y/m');
            if ($this->getFCMode() === FcMode::NORMAL) {
                $data = $dao->selectKigyoShimeDay($this->getWorkComCode(), '0');
                $searchFormData['targetDateFrom'] = $this->getGetsudoDate(date_create_immutable($this->getGetsudo('today', $data['企業締日'], $data['月度ﾌﾗｸﾞ']) . '/01')
                    ->modify('-1 month')->format('Y/m'), $data['企業締日'], $data['月度ﾌﾗｸﾞ'])['from'];
            } else {
                $searchFormData['targetDateFrom'] = $todayDate->modify('first day of -1 month')->format('Y/m/d');
            }

            //・設定リストの取得
            $settingList = $dao->selectSettingList($this->getFCMode());

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tkf120', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tkf120', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DETAIL', 'tkf120', 'loadLayerDetail');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tkf120', 'updateRecords');
            $this->addJsUrlParameter('URL_GET_SEISAN_SHIIRE_DAY', 'tkf120', 'getSeisanShiireDay');
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'searchFormData', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tkf120Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf120/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tkf120Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //金額表示区分のデフォルト値
        if ($this->isTenpo() || $this->getFCMode() === FcMode::FC_SEE) {
            $kingakuDisplayKubun = '1';
        } else {
            $kingakuDisplayKubun = '0';
        }
        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'kigyo'               => $this->getWorkComCode(),
            'tenpo'               => $this->getWorkBrcCode(),
            'createDateTime'      => '',
            'kingakuDisplayKubun' => $kingakuDisplayKubun,
        ];
        $dao = new Tkf120Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tkf120Controller->loadMeisai：[WK_買掛照合]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $this->getFCMode(), $this->getTenpoKubun(), $this->getBaseDate(), $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tkf120Controller->loadMeisai：[WK_買掛照合]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tkf120Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 詳細レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf120/loadLayerDetail で呼ばれる。
     */
    public function loadLayerDetail()
    {
        $this->logger->operation('詳細レイヤHTML読み込み処理');
        $this->logger->debug('Tkf120Controller->loadLayerDetail：詳細レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tkf120Dao($this);
        $headerData = [];
        $settingList = [];
        //仕入訂正ボタン・違算消込ボタン制御（true:表示/false:非表示）
        $shiireCorrect = false;
        $isanClearing = false;
        $controlKbn = false;

        try {
            $headerData = $dao->selectHeaderData($requestData['createDateTime'], $requestData['rowNumber']);
            $settingList = $dao->selectMeisaiList($headerData['企業CD'], $headerData['企業伝票番号'], $requestData['kingakuDisplayKubun']);
            $shimeDayData = $dao->selectKigyoShimeDay($headerData['企業CD'], $headerData['仕入先CD']);

            //ボタン制御
            if (!empty($headerData['精算仕入日']) and !$headerData['買掛締ﾌﾗｸﾞ']) {
                //検品済み && 買掛締をしていない
                if (($headerData['伝票制御区分'] == '1' and !empty($headerData['発注日']))
                    or ($headerData['伝票制御区分'] == '2' and !empty($headerData['発注日']))
                    or ($headerData['伝票制御区分'] == '2' and empty($headerData['発注日']) and !empty($headerData['売上日']))
                    or ($headerData['伝票制御区分'] == '3' and !empty($headerData['売上日']))) {
                    $controlKbn = true;
                }
                //仕入訂正(FC不可)
                if (!$controlKbn and $requestData['fcmode'] === FcMode::NORMAL) {
                    $shiireCorrect = true;
                }
                //違算消込(店舗ユーザ不可)
                if (!$this->isTenpo()) {
                    if ($dao->selectExistsIsanMeisai($headerData['企業CD'], $headerData['企業伝票番号']) and !$controlKbn) {
                        $isanClearing = true;
                    }
                }
                //月度違いの場合は仕入訂正・違算消込可
                if (!empty($headerData['売上日'])) {
                    $shiireGetsudo = $this->getGetsudo($headerData['精算仕入日'], $shimeDayData['企業仕入先締日'], $shimeDayData['月度ﾌﾗｸﾞ']);
                    $uriageGetsudo = $this->getGetsudo($headerData['売上日'], $shimeDayData['企業仕入先締日'], $shimeDayData['月度ﾌﾗｸﾞ']);
                    if ($shiireGetsudo <> $uriageGetsudo and !$controlKbn) {
                        if ($requestData['fcmode'] === FcMode::NORMAL) {
                            $shiireCorrect = true;
                        }
                        if (!$this->isTenpo()) {
                            $isanClearing = true;
                        }
                    }
                }
            }

            $resultCode = CODE_SUCCESSFUL;
        } catch
        (AspitException $e) {
            $this->logger->error('Tkf120Controller->loadLayerDetail：詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'headerData', 'settingList', 'shiireCorrect', 'isanClearing'));
    }

    /**
     * 違算消込処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf120/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('違算消込処理');
        $this->logger->debug('Tkf120Controller->updateRecords：違算消込処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $aspitSession = $this->getAspitSession();

        $dao = new Tkf120Dao($this);
        $shiireDao = new ShiireDao($this);

        $kigyoCode = $requestData['kigyoCode'];
        $denpyoNumber = $requestData['denpyoNumber'];
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //在庫締処理の最新状況を取得（トランザクション前）
            $zaikoShimeStatus_PreTransaction = $shiireDao->selectZaikoShimeStatus($aspitSession->workComCode());
            if ($zaikoShimeStatus_PreTransaction['処理ｽﾃｰﾀｽ'] === '1') {
                throw new AspitException('在庫締処理中のため更新できませんでした。時間をおいて再度実行してください。', CODE_UPDATE_FAILED);
            }

            //更新処理
            //・トランザクションテーブルの更新
            $tempMessage = $this->transaction(function () use ($dao, $shiireDao, $kigyoCode, $denpyoNumber, $createDateTime, $requestData, $aspitSession, $zaikoShimeStatus_PreTransaction) {
                //伝票更新チェック
                $tempMessage = $dao->validateUpdateDateTime($kigyoCode, $denpyoNumber, $createDateTime);
                if ($tempMessage !== '') {
                    return $tempMessage;
                }
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                // [W_仕入伝票更新2019HF] の登録
                $dao->insertWorkForUpdateShiireDenpyoHF($kigyoCode, $denpyoNumber, $updateDateTime);
                // [W_仕入伝票更新2019MF] の登録
                $dao->insertWorkForUpdateShiireDenpyoMF($kigyoCode, $denpyoNumber, $updateDateTime);
                // [PS_仕入伝票更新2019] の実行
                $intError = $dao->executeUpdateShiireDenpyoProcedure($updateDateTime);
                if ($intError <> 0) {
                    throw new AspitException($this->getErrorMessageByProcedureErrorCode((string)$intError));
                }
                // [S_違算伝票明細] の削除
                $dao->deleteIsanDenpyoMeisai($kigyoCode, $denpyoNumber);

                // 在庫締処理の最新状況を取得（コミット前）
                $zaikoShimeStatus_PreCommit = $shiireDao->selectZaikoShimeStatus($aspitSession->workComCode());
                if (($zaikoShimeStatus_PreTransaction['締年月'] !== $zaikoShimeStatus_PreCommit['締年月']) || ($zaikoShimeStatus_PreTransaction['処理ｽﾃｰﾀｽ'] !== $zaikoShimeStatus_PreCommit['処理ｽﾃｰﾀｽ'])) {
                    throw new AspitException('在庫締処理中のため更新できませんでした。時間をおいて再度実行してください。', CODE_UPDATE_FAILED);
                }
                return '';
            }, $dao->getConnectionNo());
            if ($tempMessage == '') {
                $this->logger->debug('Tkf120Controller->updateRecords：違算消込処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '違算消込が完了しました。';
            } else {
                $resultCode = CODE_UPDATE_FAILED;
                $resultMessage = $tempMessage;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tkf120Controller->updateRecords：違算消込処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 月度,月度開始日,月度終了日取得処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkf120/getSeisanShiireDay で呼ばれる。
     */
    public function getSeisanShiireDay()
    {
        $this->logger->operation('月度,月度開始日,月度終了日取得処理');
        $this->logger->debug('Tkf120Controller->getSeisanShiireDay：月度,月度開始日,月度終了日取得処理' . var_export($this->request->getData(), TRUE));

        //変数の初期化
        $dao = new Tkf120Dao($this);
        $fcmode = $this->request->getData('fcmode');
        if ($fcmode === FcMode::NORMAL) {
            $kigyoCode = $this->getWorkComCode();
        } else {
            $kigyoCode = $this->request->getData('kigyoCode');
        }
        $shiiresakiCode = $this->request->getData('shiiresakiCode');
        $todayDate = date_create_immutable('today');
        $seisanShiireGetsudo = '';
        $seisanShiireDayFrom = '';
        $seisanShiireDayTo = '';
        $resultCode = CODE_SUCCESSFUL;

        if ($kigyoCode === '0') {
            //全ての企業
            $seisanShiireGetsudo = $todayDate->format('Y/m');
            $seisanShiireDayFrom = $todayDate->modify('first day of -1 month')->format('Y/m/d');
            $seisanShiireDayTo = $todayDate->format('Y/m/d');
        } else {
            try {
                //企業の締日,月度ﾌﾗｸﾞ,仕入先との買掛締日を取得
                $data = $dao->selectKigyoShimeDay($kigyoCode, $shiiresakiCode);

                //月度,FROM,TO設定
                if (IS_NULL($data['締年月日'])) {
                    //買掛締データない時 システム日で月度を取得し、その前の月度とその開始日,終了日を取得
                    if ($shiiresakiCode === '0') {
                        //全ての仕入先の時は企業締日 TOはシステム日
                        $getGetsudoBySystemDay = $this->getGetsudo('today', $data['企業締日'], $data['月度ﾌﾗｸﾞ']) . '/01';
                        $seisanShiireDayFrom = $this->getGetsudoDate(date_create_immutable($getGetsudoBySystemDay)->modify('-1 month')->format('Y/m'), $data['企業締日'], $data['月度ﾌﾗｸﾞ'])['from'];
                        $seisanShiireDayTo = $todayDate->format('Y/m/d');
                    } else {
                        //仕入先選択時は企業仕入先締日
                        $getGetsudoBySystemDay = $this->getGetsudo('today', $data['企業仕入先締日'], $data['月度ﾌﾗｸﾞ']) . '/01';
                        $getsudoDate = $this->getGetsudoDate(date_create_immutable($getGetsudoBySystemDay)->modify('-1 month')->format('Y/m'), $data['企業仕入先締日'], $data['月度ﾌﾗｸﾞ']);
                        $seisanShiireDayFrom = $getsudoDate['from'];
                        $seisanShiireDayTo = $getsudoDate['to'];
                    }
                    $seisanShiireGetsudo = date_create_immutable($getGetsudoBySystemDay)->modify('-1 month')->format('Y/m');
                } else {
                    //買掛締データある時
                    if (substr($data['締年月日'], 8) == 99) {
                        //買掛締日=99の場合、翌月の1日を基点日にする
                        $tempYmd = date_create_immutable(substr($data['締年月日'], 0, 7) . '/01')->modify('+1 month')->format(DateTimeUtility::DATE);
                    } else {
                        //買掛締日<>99の場合、翌日を基点日にする
                        $tempYmd = date_create_immutable($data['締年月日'])->modify('+1 day')->format(DateTimeUtility::DATE);
                    }
                    //基点日を元に月度,月度開始日,月度終了日を取得
                    $seisanShiireGetsudo = $this->getGetsudo($tempYmd, $data['企業仕入先締日'], $data['月度ﾌﾗｸﾞ']);
                    $getsudoDate = $this->getGetsudoDateByDate($tempYmd, $data['企業仕入先締日']);

                    //本来選択される年がセレクトボックスに存在しない場合、システム日付－１か月の年月～システム日付の年月
                    if (substr($tempYmd, 0, 4) < date_create_immutable('today')->modify('-2 year')->format('Y') ||
                        substr($tempYmd, 0, 4) > date_create_immutable('today')->modify('+1 day')->format('Y')) {
                        $getsudoDate['from'] = $todayDate->modify('-1 month')->format('Y/m') . substr($getsudoDate['from'], 7);
                        $getsudoDate['to'] = $todayDate->format('Y/m') . substr($getsudoDate['to'], 7);
                    }

                    $seisanShiireDayFrom = $getsudoDate['from'];
                    $seisanShiireDayTo = $getsudoDate['to'];
                }
                //システム日以降の場合、システム日に成形
                if ($todayDate->format('Y/m/d') < $seisanShiireDayTo) {
                    $seisanShiireDayTo = $todayDate->format('Y/m/d');
                }
            } catch (AspitException $e) {
                $resultCode = $e->getCode();
                $this->logger->error('Tkf120Controller->getSeisanShiireDay：月度,月度開始日,月度終了日取得失敗', $e);
            }
        }
        //結果返却
        $this->set(compact('resultCode', 'seisanShiireGetsudo', 'seisanShiireDayFrom', 'seisanShiireDayTo'));
    }

    /**
     * エラーメッセージの返却
     *
     * @param string $errorCode エラーコード
     * @return string エラーメッセージ
     */
    private function getErrorMessageByProcedureErrorCode(string $errorCode): string
    {
        switch ($errorCode) {
            case 100:
                return "企業マスタに必要なデータが存在しませんでした";
            default:
                $message = '';
                switch (substr($errorCode, 0, 1)) {
                    case 7:
                        $message = "在庫締済みです。";
                        break;
                    case 8:
                        $message = "在庫締以降２ヶ月間のデータのみ修正可能です。";
                        break;
                    case 9:
                        $message = "買掛締済みです。";
                        break;
                }
                if (substr($errorCode, 7, 2) === '99') {
                    $temp = DateTimeUtility::modifySameDay(substr($errorCode, 1, 4) . '/' . substr($errorCode, 5, 2) . '/01', '+1 month');
                    $temp = $temp->modify('-1 day')->format(DateTimeUtility::DATE);
                } else {
                    $temp = substr($errorCode, 1, 4) . '/' . substr($errorCode, 5, 2) . '/' . substr($errorCode, 7, 2);
                }
                switch (substr($errorCode, 0, 1)) {
                    case 5:
                    case 8:
                        return $message . "『{$temp}』以降の精算仕入日の登録および訂正はできません。";
                    default:
                        return $message . "『{$temp}』以前の精算仕入日の登録および訂正はできません。";
                }
        }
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
