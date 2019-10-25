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
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf592Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠基本マスタ 勤務区分設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf592/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
class Tmf592Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.8.3-4';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    const MAX_LINE_NUMBER = 26;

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
     * URL:/ASPIT_BASE/food/master/tmf592/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠入力 勤務区分設定」画面初期表示');
        $this->logger->debug('Tmf592Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13055, 2);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        $dao = new Tmf592Dao($this);
        $kintaiMaster = $dao->selectMKintaiMasterOwnKigyo();

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_WORK_KUBUN_SETTING', 'tmf592', 'loadWorkKubunSetting');
        $this->addJsUrlParameter('URL_UPDATE', 'tmf592', 'updateWorkKubunSetting');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());


        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'kintaiMaster'));
    }

    /**
     * 再計算対象登録処理
     *
     * @param Tmf592Dao $dao データベースアクセス
     * @param array     $dataList
     * @return bool true:成功 false:失敗
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function insertReCalculateTargetWork(Tmf592Dao $dao, array $dataList)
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

        $masterDataList = $dao->selectKintaiBaseWorkKubunSetting($dataList['holidayShiftFlag']);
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
        for ($idx = 0; $idx <= self::MAX_LINE_NUMBER; $idx++) {
            $holidayShiftTankaUp = $dataList['holidayShiftTankaUp_' . $idx] !== null ? $dataList['holidayShiftTankaUp_' . $idx] : '';
            if ($holidayShiftTankaUp !== $masterDataList[$idx]['掛率']) {
                return true;
            }
        }
        return false;
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf592/loadWorkKubunSetting で呼ばれる。
     */
    public function loadWorkKubunSetting()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf592Controller->loadWorkKubunSetting：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理

        $resultCode = CODE_SUCCESSFUL;

        $dao = new Tmf592Dao($this);
        try {
            $tempWorkKubun = $dao->selectMntKintaiBaseWorkKubunBunrui();

            //通常勤務
            $workKubun[0]['1'] = '通常';

            $workKubun[1]['0'] = '使用しない';
            $workKubun[1]['3'] = '休日出勤(加算無し)';

            $workKubun[2]['11'] = '休日';

            $workKubun[3]['0'] = '使用しない';
            $workKubun[3]['6'] = '休暇(有給・残管理無し)';

            $workKubun[4]['0'] = '使用しない';
            $workKubun[4]['10'] = '休暇(無給)';

            $workKubun[5]['0'] = '使用しない';
            $workKubun[5]['9'] = '欠勤';

            $workKubun[6]['0'] = '使用しない';
            $workKubun[6]['6'] = '休暇(有給・残管理無し)';

            for ($idx = 7; $idx <= 26; $idx++) {
                foreach ($tempWorkKubun As $key => $row) {
                    $workKubun[$idx][$row['分類']] = $row['分類名称'];
                }
            }

            $kintaiMaster = $dao->selectKintaiMaster();

            $resultList = $dao->selectKintaiBaseWorkKubunSetting($kintaiMaster['休日出勤ﾌﾗｸﾞ']);

        } catch (AspitException $e) {
            $resultCode = CODE_DB_ERROR;
        }


        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'workKubun', 'resultList', 'kintaiMaster'));
    }

    /**
     * [M_勤怠基本勤務区分設定]登録処理
     */
    public function updateWorkKubunSetting()
    {
        $this->getLogger()->operation('勤務区分 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf592Dao($this);

        try {

            //再計算対象ワーク登録処理
            $this->insertReCalculateTargetWork($dao, $updateDataList);

            $count = 0;
            $this->transaction(function () use ($dao, $updateDataList, &$count) {

                $validateBunrui = $dao->selectKintaiUsingWorkKubun($updateDataList);

                //分類ごとの種別取得
                $tempWorkType = $dao->selectMntKintaiBaseWorkKubunBunrui();
                $workTypeList = [];
                foreach ($tempWorkType As $key => $row) {
                    $workTypeList[$row['分類']] = $row['種別'];
                }

                //設定削除
                $dao->deleteWorkKubunSetting();
                $dao->deleteWorkKubunSettingKigyo();

                for ($idx = 0; $idx <= 26; $idx++) {

                    if ($idx === 0) {
                        $bunrui = '1'; //通常勤務
                    } elseif ($idx === 2) {
                        $bunrui = '11'; //休日
                    } else {
                        $bunrui = $updateDataList['bunrui_' . $idx];
                    }

                    if ($validateBunrui[(string)$idx]) {
                        if ($bunrui !== $validateBunrui[(string)$idx]) {
                            Throw new AspitException('勤怠実績がある勤務区分は「使用しない」に設定できません。');
                        }
                    }

                    if ($updateDataList['holidayShiftFlag'] === '1' && $bunrui === '2' && $updateDataList['holidayShiftTankaUp_' . $idx] !== '') {
                        //休日出勤ﾌﾗｸﾞが1かつ分類が2か3(休日出勤)の場合のみ掛率設定
                        $holidayShiftTankaUp = $updateDataList['holidayShiftTankaUp_' . $idx];
                    } else {
                        $holidayShiftTankaUp = '0';
                    }

                    //表示順が空文字の場合、99として登録
                    if($updateDataList['displayOrder_' . $idx] === ''){
                        $updateDataList['displayOrder_' . $idx] = '99';
                    }

                    if ($idx <= 6) {
                        //区分が0～6は分類が使用しないの場合でも、登録は行う
                        //区分が0～6の場合、登録先は[M_勤怠基本勤務区分設定_企業固定]
                        $dao->insertWorkKubunKigyoSetting($updateDataList,
                            (string)$idx,
                            $updateDataList['workKubunName_' . $idx],
                            $workTypeList[$bunrui],
                            $bunrui,
                            $updateDataList['workKubunShortName_' . $idx],
                            $holidayShiftTankaUp,
                            $updateDataList['displayOrder_' . $idx]);

                    } else {
                        //区分が7～26は分類が使用しないの場合、登録自体行わない
                        if ($bunrui !== '0') {
                            //区分が7～26の場合、登録先は[M_勤怠基本勤務区分設定]
                            $dao->insertWorkKubunSetting($updateDataList,
                                (string)$idx,
                                $updateDataList['workKubunName_' . $idx],
                                $workTypeList[$bunrui],
                                $bunrui,
                                $updateDataList['workKubunShortName_' . $idx],
                                $holidayShiftTankaUp,
                                $updateDataList['displayOrder_' . $idx]);
                        }
                    }
                }

                //再計算対象を実テーブルに登録
                $count = $dao->insertKintaiReCalculatePersonalCost($updateDataList['updateDatetime']);

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            if ($e->getMessage() === '勤怠実績がある勤務区分は「使用しない」に設定できません。') {
                $resultMessage = '勤怠実績がある勤務区分は「使用しない」に設定できません。';
            } else {
                $resultMessage = $this->getMessage(CODE_DB_ERROR);
            }
        }

        $this->set(compact('resultCode',
            'resultMessage', 'count'));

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
