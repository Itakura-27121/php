<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Urikake;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUrikakeController;
use App\Controller\Food\Urikake\Dao\Tuf010Dao;


/**
 * 「売掛照合」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/urikake/tuf010/ と対応。
 *
 *
 * @category Controller
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 * @version  Rev 25.1.28 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257）by メーダーヴィ
 * @version  Rev 25.4.28 V2A9-1224 help-13740 売掛照合で違算消込ができずステータスが変わる by 高柳
 * @version  Rev 25.5.15 V2A9-1235 売掛照合と買掛照合で差がある（help-13799） by 高柳
 */
class Tuf010Controller extends BaseAspitUrikakeController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.5.15';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //endregion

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
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/urikake/tuf010/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tuf010Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(19003, 0);

            //・変数初期化処理
            $dao = new Tuf010Dao($this);

            $pageLimit = self::PAGE_LIMIT_DEFAULT;


            //・必須マスタ存在チェック
            $criteria = [
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate(),
                'kigyoTenpo' => $this->getKigyoTenpo(),
                'eigyosho'   => '9999',
            ];

            $todayDate = date_create_immutable('today');
            $defaultDate = date_create()->format('Y/m/d');
            $searchFormData = [
                'today'             => $todayDate->format(DateTimeUtility::DATE),
                'minYear'           => $todayDate->modify('-2 year')->format('Y'),
                'maxYear'           => $todayDate->modify('+1 day')->format('Y'),
                'targetDateTo'      => $defaultDate,
                'logonEigyoshoCode' => $this->getAspitSession()->workBrcCode(),
            ];
            $searchFormData['targetGetsudo'] = $todayDate->format('Y/m');
            $searchFormData['targetDateFrom'] = $todayDate->modify('first day of -1 month')->format('Y/m/d');
            //・設定リストの取得
            $settingList = $dao->selectSettingList($criteria);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tuf010', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tuf010', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DETAIL', 'tuf010', 'loadLayerDetail');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tuf010', 'updateRecords');
            $this->addJsStringParameter('KIGYO_SELECTION_KIGYO_SHIIRESAKI', KigyoTenpoSelection::KIGYO_SELECTION_KIGYO_SHIIRESAKI);
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

            //全ての企業の場合の月度,FROM,TOの値で配列を初期化
            $targetDateGetsudoMap[0] = $todayDate->format('Y/m');
            $targetDateFromMap[0] = $todayDate->modify('first day of -1 month')->format('Y/m/d');
            $targetDateToMap[0] = $todayDate->format('Y/m/d');

            //・企業の買掛締、締日、月度ﾌﾗｸﾞを取得
            $kigyoShimeDayList = $dao->selectKigyoShimeDay();
            foreach ($kigyoShimeDayList as $data) {

                //企業ごとの月度,FROM,TO設定
                if (IS_NULL($data['締年月日'])) {
                    //買掛締データない時 システム日で月度を取得し、その前の月度とその開始日,終了日を取得
                    $getGetsudoBySystemDay = $this->getGetsudo('today', $data['締日'], $data['月度ﾌﾗｸﾞ']) . '/01';
                    $targetDateGetsudo = date_create_immutable($getGetsudoBySystemDay)->modify('-1 month')->format('Y/m');
                    $targetDateFromTo = $this->getGetsudoDate(date_create_immutable($getGetsudoBySystemDay)->modify('-1 month')->format('Y/m'), $data['締日'], $data['月度ﾌﾗｸﾞ']);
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
                    $targetDateGetsudo = $this->getGetsudo($tempYmd, $data['締日'], $data['月度ﾌﾗｸﾞ']);
                    $targetDateFromTo = $this->getGetsudoDateByDate($tempYmd, $data['締日']);

                    //本来選択される年がセレクトボックスに存在しない場合、システム日付－１か月の年月～システム日付の年月
                    if (substr($tempYmd, 0, 4) < $searchFormData['minYear'] || substr($tempYmd, 0, 4) > $searchFormData['maxYear']) {
                        $targetDateFromTo['from'] = $todayDate->modify('-1 month')->format('Y/m') . substr($targetDateFromTo['from'], 7);
                        $targetDateFromTo['to'] = $todayDate->format('Y/m') . substr($targetDateFromTo['to'], 7);
                    }
                }

                //システム日以降の場合、システム日に成形
                if ($todayDate->format('Y/m/d') < $targetDateFromTo['to']) {
                    $targetDateFromTo['to'] = $todayDate->format('Y/m/d');
                }

                //求めた月度,FROM,TOを配列に格納
                $targetDateGetsudoMap[$data['企業CD']] = $targetDateGetsudo;
                $targetDateFromMap[$data['企業CD']] = $targetDateFromTo['from'];
                $targetDateToMap[$data['企業CD']] = $targetDateFromTo['to'];
            }

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'searchFormData', 'targetDateGetsudoMap', 'targetDateFromMap', 'targetDateToMap', 'pageLimit'));


        } catch (AspitException $e) {
            $this->logger->error('Tuf010Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/urikake/tuf010/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tuf010Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'kingakuDisplayKubun' => '0',
            'createDateTime'      => '',
            'isChoai'             => '0',
        ];
        $dao = new Tuf010Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tuf010Controller->loadMeisai：[WU_売掛照合]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tuf010Controller->loadMeisai：[WU_売掛照合]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tuf010Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }


    /**
     * 詳細レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/urikake/tuf010/loadLayerDetail で呼ばれる。
     */
    public function loadLayerDetail()
    {
        $this->logger->operation('詳細レイヤHTML読み込み処理');
        $this->logger->debug('Tuf010Controller->loadLayerDetail：詳細レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tuf010Dao($this);
        $headerData = [];
        $settingList = [];
        //出荷訂正ボタン・違算消込ボタン制御（true:表示/false:非表示）
        $shukkaCorrect = true;
        $isanClearing = true;

        try {
            $headerData = $dao->selectHeaderData($requestData['createDateTime'], $requestData['rowNumber']);
            $settingList = $dao->selectMeisaiList($headerData['企業CD'], $headerData['企業伝票番号'], $requestData['kingakuDisplayKubun']);

            //ボタン制御
            if (empty($headerData['売上日']) or empty($headerData['精算仕入日']) or $headerData['買掛締ﾌﾗｸﾞ']) {
                $shukkaCorrect = false;
                $isanClearing = false;
            }
            if (($headerData['伝票制御区分'] == '1' and !empty($headerData['発注日']))
                or ($headerData['伝票制御区分'] == '2' and (!empty($headerData['発注日']) or !empty($headerData['精算仕入日'])))
                or ($headerData['伝票制御区分'] == '3' and !empty($headerData['精算仕入日']))) {
                $shukkaCorrect = false;
            }
            if (!$dao->selectExistsIsanMeisai($headerData['企業CD'], $headerData['企業伝票番号'])) {
                $isanClearing = false;
            }

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tuf010Controller->loadLayerDetail：詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'headerData', 'settingList', 'shukkaCorrect', 'isanClearing'));
    }

    /**
     * 違算消込処理。
     *
     * URL:/ASPIT_BASE/food/urikake/tuf010/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('違算消込処理');
        $this->logger->debug('Tuf010Controller->updateRecords：違算消込処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tuf010Dao($this);
        $kigyoCode = $requestData['kigyoCode'];
        $denpyoNumber = $requestData['denpyoNumber'];
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //伝票更新チェック
            $tempMessage = $dao->validateUpdateDateTime($kigyoCode, $denpyoNumber, $createDateTime);

            //処理続行可能ならば更新処理
            if ($tempMessage == '') {
                //・トランザクションテーブルの更新
                $this->transaction(function () use ($dao, $kigyoCode, $denpyoNumber) {
                    $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                    $dao->insertUriageDenpyoMF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateUriageDenpyoHF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateUriageDenpyoSubHF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateNyushukkaYoteiDenpyoMF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateNyushukkaYoteiDenpyoHF($kigyoCode, $denpyoNumber, $updateDateTime);
                    $dao->updateNyushukkaYoteiDenpyoSubHF($kigyoCode, $denpyoNumber);
                    $dao->deleteIsanDenpyoMeisai($kigyoCode, $denpyoNumber);
                    $dao->executePJUriageDenpyoUpdate($kigyoCode, $denpyoNumber);
                }, $dao->getConnectionNo());

                $this->logger->debug('Tuf010Controller->updateRecords：違算消込処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '違算消込が完了しました。';
            } else {
                $resultCode = CODE_UPDATE_FAILED;
                $resultMessage = $tempMessage;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tuf010Controller->updateRecords：違算消込処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }


    //region 画面の仕様に合わせて実装が必要な３～４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SELECTION_KIGYO_SHIIRESAKI;
    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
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
