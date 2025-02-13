<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\Food\Shiire\ShiireDao;
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Enum\Food\DenpyoKubun;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitShiireController;
use App\Controller\Food\Shiire\Dao\Tsf050Dao;
use App\Controller\Food\Shiire\Item\Tsf050RequestData;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「仕入伝票」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/shiire/tsf050/ と対応。
 *
 * @category Controller
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック未実装) by 白水
 * @version  Rev 19.6.24  No.18_015 軽減税率対応(s-57) ロジック実装 by 川村
 * @version  Rev 19.9.10  No.18_015 軽減税率対応(s-57) 食材選択レイヤのパラメータに"cookiePrefix"追加 by 吉村
 * @version  Rev 20.8.12  No.156 イートアンド様ホールディングス化に伴う分社化対応（s-1067） by 松尾
 * @version  Rev 20.12.25 No.219 【保守】携帯の検品画面に本部単価合計が表示されている by 松尾
 * @version  Rev 21.1.27  No.181 在庫締と在庫操作のタイミング重複時の不正データ生成回避対応（s-1078） by 松尾
 * @version  Rev 24.11.8 V2A9-1065 取扱開始日前の食材が伝票登録されることを防ぐ改修（s-1199） by 伊藤
 * @version  Rev 25.2.4   V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） by 山下
 */
class Tsf050Controller extends BaseAspitShiireController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.11.8';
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

        $requestData = $this->request->getData() + [
                'requestMode' => '',
            ];
        if ($requestData['requestMode'] > '') {
            //画面遷移の場合、画面利用可否チェック無効
            $this->AspitAuth->disableAuthorizeValidator();
        }

        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }

    /**
     * リクエストからの伝票区分取得処理。
     *
     * @return string 伝票区分
     */
    public function getDenpyoKubunByRequest(): string
    {
        $denpyoKubun = null;
        if ($this->request->is('get')) {
            $denpyoKubun = $this->request->getQuery('denpyoKubun');
        }
        if ($this->request->is('post')) {
            $denpyoKubun = $this->request->getData('denpyoKubun');
        }
        return ($denpyoKubun === DenpyoKubun::HENPIN ? $denpyoKubun : DenpyoKubun::STANDARD);
    }

    /**
     * 伝票登録画面初期表示。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf050/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('伝票登録画面初期表示');
        $this->logger->debug('Tsf050Controller->index：伝票登録画面初期表示');
        //・画面固有View変数の初期化
        $dao = new Tsf050Dao($this);

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(18001, 0);

            //・変数初期化処理
            $requestData = $this->request->getData() + [
                    'isInitialize' => '1',
                    'fcmode'       => $this->getFCMode(),
                    'denpyoKubun'  => $this->getDenpyoKubunByRequest(),
                ];
            $Tsf050requestData = new Tsf050RequestData($requestData, $this->getAspitSession());
            if ($Tsf050requestData->bumonName() > '') {
                //部門名称から部門CDを取得する。
                $Tsf050requestData->setBumonCode($dao->selectBumonCodeByBumonName($Tsf050requestData));
            }

            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'            => $this->getFCMode(),
                'tenpoKubun'        => $this->getTenpoKubun(),
                'baseDate'          => $this->getBaseDate(),
                'kigyoCode'         => $Tsf050requestData->kigyoCode(), //ザーログオン時の考慮：Jsの各種セレクト生成処理に合わせる。
                'summaryKubun'      => '0', //集計区分 0:集計科目以外
                'costKubun'         => '9', //経費区分 9:全て
                'displayGyomuKubun' => '0', //表示業務区分 0:全てで使用
            ];
            $name = $dao->selectExistMasterList($criteria, $Tsf050requestData->isModify());
            if ($name !== '') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, $name));
                return;
            };

            //固定値設定リストの取得
            $fixedSettingList = $dao->selectFixedSettingList($Tsf050requestData->kigyoCode());

            if (!$fixedSettingList['zaikoShime']) {
                //締年月の設定がない場合エラー
                $this->logger->error('Tsf050Controller->index：[M_在庫ｺﾝﾄﾛｰﾙ].[締年月]取得失敗エラー');
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', "在庫基本マスタの締年月が設定されていません。\n管理者に連絡してください。");
                return;
            }

            //＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝
            // ヘッダデータ（$headerData）と明細データリスト（$meisaiDataList）の初期化
            //＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝
            if ($Tsf050requestData->isModify()) {
                //●伝票訂正（差分返品伝票登録含む）
                // ヘッダデータ取得　（引継情報より）
                $headerData = $dao->selectHeaderDataByRequestMode($Tsf050requestData);

                if (!$headerData || !$headerData['仕入日']) {
                    //伝票情報取得失敗エラー
                    $this->logger->error('Tsf050Controller->index：伝票情報取得失敗エラー');
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', "対象伝票がありません。再度検索してください。");
                    return;
                }

                //取得したヘッダ情報を保持
                $Tsf050requestData->setHeaderData($headerData);

                // 明細データ取得　　（引継情報より）
                $meisaiDataList = $dao->selectMeisaiDataByRequestMode($Tsf050requestData, $fixedSettingList['isSoftMeritUseful']);
            } else {
                //●伝票登録
                // ヘッダデータの初期値
                $headerData = $dao->getInitializeHeaderData($Tsf050requestData);
                // 明細リストの初期値
                $meisaiDataList = $dao->getDefaultMeisaiData(0);
            }

            //変動値設定リストの取得
            $variableSettingList = $dao->selectVariableSettingListByRequestData($Tsf050requestData);

            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            // 各指定日用の初期化処理
            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            //使用日の設定（登録時、使用日初期値を考慮）
            if ($fixedSettingList['usefulDateUseKubun'] !== '0') {
                if ($headerData['使用日'] === '' && $headerData['企業CD_ｻﾌﾞMF'] === '0') {
                    $usefulDay = $fixedSettingList['default_usefulDay'];
                    if ($usefulDay !== '') {
                        //（日）仕入日 + 使用日初期値
                        $headerData['使用日'] = date_create($headerData['仕入日'])->modify("+{$usefulDay} day")->format(DateTimeUtility::DATE);
                    }
                }
            }

            //各指定日の最小年・最大年を取得
            $minYear = date_create('-1 year')->format('Y');
            $maxYear = date_create('+1 year')->format('Y');
            $rangeYearList = [
                'shiire'       => ['date' => $headerData['仕入日']],
                'seisanShiire' => ['date' => $headerData['精算仕入日']],
                'useful'       => ['date' => $headerData['使用日']],
                'henpinMoto'   => ['date' => ($headerData['返品元年月'] !== '' ? $headerData['返品元年月'] . '/01' : '')],
            ];
            foreach ($rangeYearList as $name => &$rangeYear) {
                if ($name === 'useful' && $rangeYear['date'] === '') {
                    //使用日：空文字の場合、最小年・最大年は仕入日と同値
                    $rangeYear['minYear'] = $rangeYearList['shiire']['minYear'];
                    $rangeYear['maxYear'] = $rangeYearList['shiire']['maxYear'];
                } else if ($name === 'henpinMoto' && $rangeYear['date'] === '') {
                    //返品元年月：空文字の場合、最小年・最大年は精算仕入日と同値
                    $rangeYear['minYear'] = $rangeYearList['seisanShiire']['minYear'];
                    $rangeYear['maxYear'] = $rangeYearList['seisanShiire']['maxYear'];
                } else {
                    $rangeYear['minYear'] = date_create($rangeYear['date'])->modify('-1 year')->format('Y');
                    $rangeYear['maxYear'] = date_create($rangeYear['date'])->modify('+1 year')->format('Y');
                }
            }

            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            // 各種判定処理　
            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            //・差分・返品伝票登録可否チェック
            $Tsf050requestData->setIsRegisterDifferHenpin($headerData);

            //・編集可否チェック
            $Tsf050requestData->setIsEditable($headerData, $meisaiDataList, $variableSettingList['kaikakeShimeDate'], $rangeYearList['seisanShiire']['date']);

            //・違算情報表示可否チェック
            $Tsf050requestData->setIsShowIsanInfo($headerData, $variableSettingList['kaikakeShimeDate']);

            //・伝票取消ボタン表示可否チェック
            $Tsf050requestData->setIsShowResetDenpyo($headerData);

            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            // 後続処理向け
            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'tsf050', 'update');
            $this->addJsUrlParameter('URL_GET_SETTING_LIST', 'tsf050', 'getSettingList');
            $this->addJsUrlParameter('URL_PREVIEW', 'tsf050', 'preview');
            $this->addJsUrlParameter('URL_WAIT_PDF', 'tsf050', 'waitPdf');
            $this->addJsNumberParameter('REQUEST_MODE', $Tsf050requestData->requestMode());
            $this->addJsBoolParameter('IS_MODIFY', $Tsf050requestData->isModify());
            $this->addJsNumberParameter('KIGYO_CODE', $Tsf050requestData->kigyoCode());
            $this->addJsNumberParameter('DENPYO_KUBUN', $Tsf050requestData->denpyoKubun());
            $this->addJsNumberParameter('DEFAULT_TENPO_CODE', $Tsf050requestData->tenpoCode());
            $this->addJsNumberParameter('DEFAULT_BUMON_CODE', $Tsf050requestData->bumonCode());
            $this->addJsNumberParameter('DEFAULT_SHIIRESAKI_CODE', $Tsf050requestData->shiiresakiCode());
            $this->addJsNumberParameter('DEFAULT_KAMOKU_CODE', $Tsf050requestData->kamokuCode());
            $this->addJsBoolParameter('IS_EDITABLE_HEADER', $Tsf050requestData->isEditableHeader());
            $this->addJsBoolParameter('IS_EDITABLE_MEISAI', $Tsf050requestData->isEditableMeisai());
            $this->addJsBoolParameter('EXIST_EDITABLE_MESSAGE', ($Tsf050requestData->editableMessage() > ''));
            $this->addJsBoolParameter('IS_SHOW_ISAN_INFO', $Tsf050requestData->isShowIsanInfo());
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('MIN_YEAR_SHIIRE', $rangeYearList['shiire']['minYear']);
            $this->addJsNumberParameter('MAX_YEAR_SHIIRE', $rangeYearList['shiire']['maxYear']);
            $this->addJsNumberParameter('MIN_YEAR_SEISAN_SHIIRE', $rangeYearList['seisanShiire']['minYear']);
            $this->addJsNumberParameter('MAX_YEAR_SEISAN_SHIIRE', $rangeYearList['seisanShiire']['maxYear']);
            $this->addJsNumberParameter('MIN_YEAR_USEFUL', $rangeYearList['useful']['minYear']);
            $this->addJsNumberParameter('MAX_YEAR_USEFUL', $rangeYearList['useful']['maxYear']);
            $this->addJsNumberParameter('FC_KUBUN', $variableSettingList['fcKubun']);
            $this->addJsBoolParameter('IS_SOFT_MERIT_USEFUL', !!$fixedSettingList['isSoftMeritUseful']);
            $this->addJsNumberParameter('USEFUL_DATE_USE_KUBUN', $fixedSettingList['usefulDateUseKubun']);
            $this->addJsStringParameter('DEFAULT_USEFUL_DAY', $fixedSettingList['default_usefulDay']);

            //・画面固有View変数の初期化
            $this->set(compact('Tsf050requestData', 'headerData', 'meisaiDataList', 'fixedSettingList', 'variableSettingList', 'rangeYearList'));
        } catch (AspitException $e) {
            $this->logger->error('Tsf050Controller->index：伝票登録画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 設定リスト取得処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tsf050/getSettingList で呼ばれる。
     */
    public function getSettingList()
    {
        $this->logger->operation('設定リスト取得処理');
        $this->logger->debug('Tsf050Controller->getSettingList：設定リスト取得処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tsf050Dao($this);
        $requestData = $this->request->getData() + [
                'kigyoCode'         => '0',
                'tenpoCode'         => '0',
                'shiiresakiCode'    => '0',
                'isModify'          => '0',
                'isSoftMeritUseful' => '0',
            ];
        try {
            //・変動値設定リストの取得
            $variableSettingList = $dao->selectVariableSettingList($requestData['kigyoCode'], $requestData['tenpoCode'], $requestData['shiiresakiCode'], (!!$requestData['isModify']));

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tsf050Controller->getSettingList：設定リスト取得失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'variableSettingList'));
    }

    /**
     * 確定処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf050/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('確定処理');
        $this->logger->debug('Tsf050Controller->update：確定処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $aspitSession = $this->getAspitSession();
        $requestData = $this->request->getData()
            + [
                'isInitialize'   => '0',         //画面の初期表示判定
                'oldTaxRateFlag' => '0',         //旧税率フラグ
                'kigyo'          => $aspitSession->workComCode(), //企業CD
                'tenpo'          => $aspitSession->workBrcCode(), //店舗CD
            ];
        $tsf050RequestData = new Tsf050RequestData($requestData, $aspitSession);
        $dao = new Tsf050Dao($this);
        $shiireDao = new ShiireDao($this);
        $resultMessage = '';

        //・更新処理
        try {
            $settingList = $dao->selectFixedSettingList($tsf050RequestData->kigyoCode());

            $validateResult = [
                'resultType'    => 'success',
                'resultMessage' => '',
            ];

            //未検品一覧(Tsf030)からの遷移時、未検品チェック
            if ($tsf050RequestData->isFromTsf030()) {
                if ($dao->selectExistsShiireDenpyo($tsf050RequestData)) {
                    //検品済エラー
                    $validateResult['resultType'] = 'error';
                    $validateResult['resultMessage'] = '他ユーザからの更新があったため更新できませんでした。検索処理から再度行ってください。';
                }
            }

            //マスタ存在チェック
            if ($validateResult['resultType'] === 'success') {
                $validateResult = $dao->selectExistsMasterData($tsf050RequestData);
            }

            if ($validateResult['resultType'] === 'success') {
                //食材データチェック
                $validateResult = $dao->selectErrorShokuzaiList($tsf050RequestData);
            }

            //★↓Rev.20.8.12 イートアンド企業移行対応↓★
            //移行完了後、[MNT_イートアンド移行店舗情報] テーブル削除時に合わせてこのロジックも削除すること。
            if ($validateResult['resultType'] === 'success') {
                $validateResult = $dao->selectExistsCheckForEatAnd($tsf050RequestData);
            }
            //★↑Rev.20.8.12 イートアンド企業移行対応↑★

            //処理続行可能ならば更新処理
            if ($validateResult['resultType'] === 'success') {
                //備考区分の取得
                if ($settingList['isSoftMeritUseful']) {
                    //ソフメリ使用時は備考を必ず表示
                    $remarksKubun = '1';
                } else {
                    $temp = $dao->selectRemarksAndSummaryUseKubun($tsf050RequestData->kigyoCode(), $tsf050RequestData->shiiresakiCode());
                    $remarksKubun = $temp['備考区分'];
                }

                // 在庫締処理の最新状況を取得（トランザクション前）
                $zaikoShimeStatus_PreTransaction = $shiireDao->selectZaikoShimeStatus($aspitSession->workComCode());
                if ($zaikoShimeStatus_PreTransaction['処理ｽﾃｰﾀｽ'] === '1') {
                    throw new AspitException('在庫締処理中のため更新できませんでした。時間をおいて再度実行してください。', CODE_UPDATE_FAILED);
                }

                //トランザクション処理
                $this->transaction(function () use ($dao, $shiireDao, $aspitSession, $tsf050RequestData, $settingList, $remarksKubun, $zaikoShimeStatus_PreTransaction) {
                    if ($tsf050RequestData->isDenpyoRegister()) {
                        //伝票番号の更新・取得
                        $tsf050RequestData->setDenpyoNo($dao->updateAndSelectDenpyoNumber($tsf050RequestData));
                        //[W_消費税計算_伝票単位] の伝票番号更新
                        $dao->updateDenpyoNumberForCalculateTax($tsf050RequestData);
                    }
                    // [W_仕入伝票更新2019HF(MF)] の登録
                    $dao->insertWorkForUpdateShiireDenpyo($tsf050RequestData, $settingList, $remarksKubun);
                    // [W_違算チェック_対象伝票] の登録
                    $dao->insertIsanCheckTargetDenpyo($tsf050RequestData);
                    // [PS_仕入伝票更新2019] の実行
                    $intError = $dao->executeUpdateShiireDenpyoProcedure($tsf050RequestData);
                    if ($intError <> 0) {
                        throw new AspitException($this->getErrorMessageByProcedureErrorCode((string)$intError, $tsf050RequestData));
                    }
                    //違算チェック
                    $dao->executePWIsanCheckMultipleDenpyo($tsf050RequestData->nowDateTime());

                    // 在庫締処理の最新状況を取得（コミット前）
                    $zaikoShimeStatus_PreCommit = $shiireDao->selectZaikoShimeStatus($aspitSession->workComCode());
                    if (($zaikoShimeStatus_PreTransaction['締年月'] !== $zaikoShimeStatus_PreCommit['締年月']) || ($zaikoShimeStatus_PreTransaction['処理ｽﾃｰﾀｽ'] !== $zaikoShimeStatus_PreCommit['処理ｽﾃｰﾀｽ'])) {
                        throw new AspitException('在庫締処理中のため更新できませんでした。時間をおいて再度実行してください。', CODE_UPDATE_FAILED);
                    }
                }, $dao->getConnectionNo());

                //更新成功
                if ($tsf050RequestData->isDenpyoRegister()) {
                    $resultMessage = "仕入伝票を登録しました。" . ($this->isSmartphone() ? "\n" : "") . "【伝票番号：{$tsf050RequestData->denpyoNo()}】";
                } else {
                    $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                }
                if ($dao->selectOldTaxRateDenpyo($tsf050RequestData)) {
                    //更新（登録）した伝票の旧税率ﾌﾗｸﾞが 1 かつ 売上日が軽減税率開始日以降であるなら完了メッセージに消費税率を表示
                    $oldTaxRate = (float)$settingList['oldTaxRate'];
                    $resultMessage .= "\n(消費税率 {$oldTaxRate}％)";
                }
                $resultMessage .= "\n\n";
            }
            $resultType = $validateResult['resultType'];
            $resultMessage .= $validateResult['resultMessage'];
            $updatedInfoMessage = $validateResult['updatedInfoMessage'] > '' ? $validateResult['updatedInfoMessage'] : '';
        } catch (AspitException $e) {
            $resultType = 'error';
            if ($e->getCode() === CODE_COMMAND_ERROR) {
                $resultMessage = getAspitMessage(CODE_COMMAND_ERROR);
            } else {
                $resultMessage = $e->getMessage();
            }
            $this->logger->error('Tsf050Controller->update：確定処理エラー', $e);
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $denpyoNo = $tsf050RequestData->denpyoNo();
        $this->set(compact('resultType', 'resultMessage', 'updatedInfoMessage', 'denpyoNo'));
    }

    /**
     * 納品明細書出力処理。
     *
     * @param string            $errorCode         エラーコード
     * @param Tsf050RequestData $tsf050RequestData 画面引継値
     * @return string エラーメッセージ
     *
     * ※当画面では履歴レイヤ無しで即時帳票出力
     */
    private function getErrorMessageByProcedureErrorCode(string $errorCode, Tsf050RequestData $tsf050RequestData)
    {
        switch ($errorCode) {
            case 100:
                return "企業マスタに必要なデータが存在しませんでした";
            case 900:
                return "伝票番号『{$tsf050RequestData->denpyoNo()}』は\n他のユーザにより検品済みです";
            case 990:
                return "伝票番号『{$tsf050RequestData->denpyoNo()}』は\n他のユーザにより更新されています";
            case 200:
                return "データの更新に失敗しました";
            default:
                $message = '';
                switch (substr($errorCode, 0, 1)) {
                    case 4:
                        $temp = substr($errorCode, 1, 4) . '年' . substr($errorCode, 5, 2) . "月";
                        return "{$temp}の在庫締処理が行われていません";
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
     * 納品明細書出力処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tsf050/preview で呼ばれる。
     *
     * ※当画面では履歴レイヤ無しで即時帳票出力
     */
    public function preview()
    {
        $this->logger->operation('納品明細書処理');
        $this->logger->debug('Tsf050Controller->preview：納品明細書出力処理' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $request = $this->request->getData();
        $dao = new Tsf050Dao($this);
        $operationMonitorHistoryDao = new WZOperationMonitorHistoryDao($this);

        try {
            //精算仕入日と軽減税率開始日を含む月度開始日を比較
            $fixedSettingList = $dao->selectFixedSettingList($request['kigyoCode']);
            $variableSettingList = $dao->selectVariableSettingList($request['kigyoCode'], $request['tenpoCode'], $request['shiiresakiCode'], false);
            $reducedTaxRateStartGetsudoDate = $this->getGetsudoDateByDate($fixedSettingList['reducedTaxRateStartDate'], $variableSettingList['shimeDay']);
            $reducedTaxRateStartFlag = $request['seisanShiireDate'] >= $reducedTaxRateStartGetsudoDate['from'];

            $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
            //電子帳簿利用ユーザ判定
            $isDenshiChoboUser = $dao->selectDenshiChobo();
            if ($isDenshiChoboUser && $dao->selectExistDenshiChobo($request)) {
                //電子帳簿データが存在する場合
                //ワークの削除登録
                $dao->insertWorkForPdfFromDenshiChobo($createDateTime, $request, $reducedTaxRateStartFlag);
                if ($reducedTaxRateStartFlag) {
                    //軽減税率開始日以降の場合、伝票別税種別合計情報の取得と更新
                    $denpyoSumInfo = $dao->selectDenpyoSumInfo($createDateTime);
                    if ($denpyoSumInfo) {
                        $dao->updateDenpyoSumInfo($createDateTime, $denpyoSumInfo);
                    }
                }
            } else {
                //ワークの削除登録
                $dao->insertWorkForPdf($createDateTime, $request, $reducedTaxRateStartFlag);
                if ($reducedTaxRateStartFlag) {
                    //軽減税率開始日以降の場合、伝票別税種別合計情報の取得と更新
                    $denpyoSumInfo = $dao->selectDenpyoSumInfo($createDateTime);
                    if ($denpyoSumInfo) {
                        $dao->updateDenpyoSumInfo($createDateTime, $denpyoSumInfo);
                    }
                }
                if ($isDenshiChoboUser && $reducedTaxRateStartFlag) {
                    //電子帳簿利用企業かつ、軽減税率開始日以降
                    //電子帳簿保存
                    $dao->executePrcDenshiChobo($createDateTime);
                }
            }

            //操作監視履歴（開始）
            $operationMonitorHistoryDao->insertForBegin($createDateTime);

            //データ存在チェックと帳票用SQLの取得
            $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTime, $reducedTaxRateStartFlag);
            //伝票発行区分の更新（トランザクション）
            $this->transaction(function () use ($dao, $createDateTime, $reducedTaxRateStartFlag, $isDenshiChoboUser) {
                $dao->updateDenpyoPublishKubun($createDateTime, $reducedTaxRateStartFlag,$isDenshiChoboUser);
            }, $dao->getConnectionNo());

            //帳票出力要求の送信→処理IDの取得
            $result = $this->requestPdf($reducedTaxRateStartFlag ? 'tsr140k.xml' : 'tsr140.xml', $pdfSql);
            //L_プレビューログFの登録（帳票表示用）
            $result['shoriId'] = $dao->insertPreviewLogF($createDateTime, $result['fileName']);
        } catch (AspitException $e) {
            $this->logger->error('Tsf050Controller->preview：帳票出力要求失敗：' . strval($e));
            $result = [
                'resultCode'    => $e->getCode(),
                'resultMessage' => $e->getMessage(),
                'batchId'       => '',
                'fileName'      => '',
                'shoriId'       => '',
            ];
            //返却形式をJSON指定
            $this->response->type('json');
            //結果返却
            $this->set($result);
            return;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $result += ['createDateTime' => $createDateTime];
        $this->set($result);
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tsf050/wait-pdf で呼ばれる。
     *
     * ※当画面では履歴レイヤ無しで即時帳票出力
     */
    public function waitPdf()
    {
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('Tsf050Controller->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        //終了判定処理
        $requestData = $this->request->getData();
        $result = $this->selectBatchStatusAndCheckPdf($requestData['batchId'], $requestData['fileName']);

        if ($result['resultCode'] === CODE_SUCCESSFUL) {
            try {
                //[L_プレビューログF].[処理ID]のセット
                $result['shoriId'] = $requestData['shoriId'];
                //操作監視履歴（終了）
                $dao = new WZOperationMonitorHistoryDao($this);
                $dao->updateForEnd($requestData['createDateTime']);
            } catch (AspitException $ignore) {
                //操作監視履歴の更新エラーは無視する
            }
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定
        if ($this->isSmartphone()) {
            $this->viewTheme = 'Smartphone';
        }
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
            try {
                //・決算日・月度フラグから起点日取得
                $dao = new MKigyoDao($this);
                $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            } catch (AspitException $e) {
                $this->baseDate = '';
            }
        }
        return $this->baseDate;
    }

    //endregion
}
