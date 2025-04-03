<?php
/**
 * Aspit
 *
 * @noinspection SpellCheckingInspection 発注入力ではASP互換の名前を使っているためスペルチェックしない
 */
declare(strict_types=1);

namespace App\Controller\Food\Hacchu;

//インポート
use App\Common\Dao\AspitAuthDao;
use App\Common\Dao\Food\Hacchu\HacchuDao;
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\Hacchu\DailyShowItemID;
use App\Common\Enum\Food\Hacchu\DeliveryType;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Item\Food\Hacchu\HacchuShimeTimeCriteria;
use App\Common\Item\PagingItem;
use App\Common\Logger\AspitLogger;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\NumberUtility;
use App\Controller\Food\Api\Dao\SelectboxBumonDao;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxHacchuBunruiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiAndDeliveryBumonDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitHacchuController;
use App\Controller\Food\Hacchu\Dao\Thf020Dao;
use App\Controller\Food\Hacchu\Item\Thf020ItemForLogger;


/**
 * 「発注入力」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/hacchu/thf020/ と対応。
 *
 * @category Controller
 * @version  Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 * @version  Rev 20.5.25  No.131 PHP発注画面への「お気に入り」機能と「単価」列の追加（s-1061） by 吉村
 * @version  Rev 20.11.30 No.212 【保守対応】発注入力画面更新対象なしについて（help-6168） by 松尾
 * @version  Rev 21.2.3   No.228 【保守対応】発注入力特定食材の誤作動（help-6288） by 鈴木
 * @version  Rev 21.9.3   No.261 発注支援機能の強化（s-1122） by 鈴木
 * @version  Rev 22.3.10  No.318 レスポンス向上対応（s-1144） by 松尾
 * @version  Rev 22.7.7  V2A9-301 iOS15・iPadOS15対応(s-1139) by 中間
 * @version  Rev 23.10.31  V2A9-450 レスポンス向上対応 第2フェーズ（s-1208） by 阿部
 * @version  Rev 24.8.7   V2A9-856 iOS17・Android13対応 by 高柳
 * @version  Rev 24.8.21  V2A9-856 iOS17・Android13対応 by 堺
 * @version  Rev 25.4.2   V2A9-1201 不正発注データの制御の件 (s-1409) by 山下
 */
class Thf020Controller extends BaseAspitHacchuController
{
    /** 画面Revision。 */
    const REVISION = '24.8.21';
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
        $this->AspitAuth->disableSmartphone();

        //画面利用可否チェックは個別に行うため、共通のチェックは無効化する
        $this->AspitAuth->disableAuthorizeValidator();
        //簡単ログオン用にタイトルをセット
        $this->browserTitle = '発注入力';

        //ログ初期化
        $thf020ItemForLogger = new Thf020ItemForLogger();
        $thf020ItemForLogger->setThf020Controller($this);
        $this->logger = new AspitLogger($thf020ItemForLogger);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/index で呼ばれる。
     */
    public function index()
    {
        //POSTでの遷移の場合はCSRFトークンが生成され無い為、GETでアクセスしなおす
        if ($this->request->is('post')) {
            //パラメータはセッションキャッシュに保存（階層名：post）
            $postParams = $this->request->getData();
            $this->deleteSessionCache('post');
            foreach ($postParams as $key => $data) {
                $this->saveSessionCache("post." . $key, $data);
            }
            //indexにリダイレクト
            $this->redirect(AspitPath::getBaseUrlOfPhp() . '/food/hacchu/thf020', 302, true);
            return;
        }

        $this->logger->debug('発注入力画面初期表示');
        $this->logger->debug('Thf020Controller->index：検索画面');
        $searchFormData = [];
        $parameterShortnessFlag = '0';
        //コマンドボタン用の遷移先URL
        $urlHacchuStatusList = AspitPath::getBaseUrlOfAsp() . '/food/th_order/thf10p/default.asp';
        $urlHacchuConditionSetting = AspitPath::getBaseUrlOfAsp() . '/food/th_order/thf01p/default.asp';
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(8002, 0);


            $thf020dao = new Thf020Dao($this);
            //・画面JavaScriptの変数初期化用配列への追加（「発注条件設定」画面遷移先URL）
            $this->addJsStringParameter('URL_HACCHU_CONDITION_SETTING', $urlHacchuConditionSetting);

            // セッション単位で保持できるマスタ情報をセッションキャッシュに取得する
            $this->setSessionCacheByMHacchuControl($thf020dao, TRUE);
            if (!$this->loadSessionCache("")) {
                //マスタ情報が取得されていなければ発注基本マスタの存在チェックＮＧとする
                $this->goToError($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '発注基本'), $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                return;
            }

            //・引継ぎ値の取得
            $searchFormData = $this->request->getData();
            if (!$searchFormData && $this->loadSessionCache('post')) {
                $searchFormData = $this->loadSessionCache('post');
                $this->deleteSessionCache('post');
            }
            foreach ($searchFormData as $key => $data) {
                $searchFormData[$key] = mb_convert_encoding($data, 'utf8', 'sjis');
            }
            $searchFormData += [
                'hidSenimoto'     => '',
                'hidTenpoCD'      => '',
                'tanaoroshiDate'  => '',
                'dayCount_Master' => '0',
                'dayCount_Fact'   => '0',
            ];
            try {
                $result = $this->setRequestValue($searchFormData, $thf020dao);
                foreach ($result as $key => $item) {
                    $searchFormData[$key] = $item;
                }
            } catch (AspitNoRecordException $e) {
                $this->goToError($this->getMessage(CODE_DB_ERROR), $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                return;
            } catch (AspitException $e) {
                if ($e->getMessage() === 'param_error') {
                    // パラメータ不足エラー
                    $parameterShortnessFlag = '1';
                    $this->addJsBoolParameter('ERROR_CODE_PARAMETER_SHORTNESS', ($parameterShortnessFlag === '1'));
                    $this->set(compact('parameterShortnessFlag', 'resultCode'));
                    return;
                } else {
                    $this->goToError($e->getMessage(), $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                    return;
                }
            }

            //管理者ログオンでは画面利用可否チェックを行わない
            if ($this->getAspitSession()->logonUserType() !== UserType::ASPIT) {
                $authDao = new AspitAuthDao($this);
                try {
                    if ($this->getAspitSession()->logonUserType() === UserType::HONBU) {
                        //本部ログオン時「thf01p」で画面利用可否チェック
                        if (!$authDao->selectExistMenuDefinition($this->getFCMode(), 'thf01p')) {
                            throw new UnauthorizedAccessException(AspitPath::getMenuUrl($this->getAspitSession()->workUserType()));
                        }
                    } else if ($searchFormData['hidWorkCreateDateTime_THF100'] === "") {
                        //上記以外の場合「thf020」で画面利用可否チェック（ただし、発注状況一覧からの遷移時はチェックを行わない）
                        if (!$authDao->selectExistMenuDefinition($this->getFCMode(), 'thf020')) {
                            throw new UnauthorizedAccessException(AspitPath::getMenuUrl($this->getAspitSession()->workUserType()));
                        }
                    }
                } catch (AspitDatabaseException $e) {
                    throw new UnauthorizedAccessException(AspitPath::getMenuUrl($this->getAspitSession()->workUserType()));
                }
            }

            //【Rev 18.5.15 : 即受追加は対応しない】
            if ($searchFormData['hidTuikaHaisoKubun'] === '1') {
                $resultMessage = '即受け追加発注には対応していません。';
                $this->goToError($resultMessage, $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
            }

            //使用日の指定無しを許可しない かつ 使用日初期値が設定されていなければエラー
            if ($this->loadSessionCache('使用日利用区分') === '2' && is_null($this->loadSessionCache('使用日初期値'))) {
                $resultMessage = '使用日指定が必須の場合、使用日初期値を設定して下さい。';
                $this->goToError($resultMessage, $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
            }

            // 発注処理が可能かチェック
            $result = $thf020dao->checkKamokuHenkanSetting($searchFormData);
            $resultMessage = $result['resultMessage'];
            $searchFormData['hacchuCriteriaSettingCommandDisplayFlag'] = $result['hacchuCriteriaSettingCommandDisplayFlag'];
            $searchFormData['hacchuStatusListCommandDisplayFlag'] = $result['hacchuStatusListCommandDisplayFlag'];
            if ($resultMessage !== '') {
                $this->goToError($resultMessage, $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                return;
            }

            //発注支援機能を使用するかを判断する
            $searchFormData['useHacchuSupportFlag'] = $thf020dao->checkHacchuSupportUse($searchFormData, (string)$this->loadSessionCache('発注支援区分'), (string)$this->loadSessionCache('発注支援方式_発注点発注方式'));
            // エラーメッセージが返却されていた場合はエラー画面へ
            if (strlen($searchFormData['useHacchuSupportFlag']) > 1) {
                $this->goToError($searchFormData['useHacchuSupportFlag'], $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                return;
            }

            // 初期画面表示に使うデータのセット
            $chubunruiDisplayFlag = $this->loadSessionCache('食材中分類表示');
            $nowDateTime = $this->loadSessionCache('現在日時');
            $useDateUseKubun = $this->loadSessionCache('使用日利用区分');
            $now = date_create_immutable('now')->format(DateTimeUtility::DATE);

            if ($this->loadSessionCache("ｿﾌﾒﾘ使用ﾌﾗｸﾞ") === '1') {
                //ｿﾌﾒﾘ使用ﾌﾗｸﾞでNGの場合、発注状況一覧への遷移ボタンは非表示
                $searchFormData['hacchuStatusListCommandDisplayFlag'] = false;
                $this->goToError($this->getMessage(CODE_FOOD_DISABLED_BY_USE_SOFT_MERIT), $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                return;
            }
            if ($this->loadSessionCache('使用日利用区分') !== '0' && $this->loadSessionCache('発注支援区分') === '1') {
                $this->goToError('使用日と発注支援機能を同時に利用することは出来ません。', $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                return;
            }

            //アクションログ出力
            $this->logger->action('Thf020Controller->index：初期表示処理：' . var_export($this->getParameterForActionLog('Start', $searchFormData), TRUE));

            //発注想定日が引継ぎ値で渡っていなければ取得する
            if ($searchFormData['hidHatchuSoteibi'] === '') {
                $searchFormData['hidHatchuSoteibi'] = $thf020dao->selectHacchuSouteiDate();
            }
            //指定納品日があれば指定納品日を基準日にセット（無ければ発注想定日をセット）
            if ($searchFormData['hidNohimbi'] !== '') {
                $this->baseDate = $searchFormData['hidNohimbi'];
                $date = date_create_immutable($this->baseDate);
                $searchFormData['stringNouhinDate'] = $date->format(DateTimeUtility::DATE_JP) . '(' . DateTimeUtility::getWeekdayAbbr($date) . ')';
            } else {
                $this->baseDate = $searchFormData['hidHatchuSoteibi'];
            }
            $date = date_create_immutable($searchFormData['hidHatchuSoteibi']);
            $searchFormData["stringHacchuDate"] = $date->format(DateTimeUtility::DATE_JP) . '(' . DateTimeUtility::getWeekdayAbbr($date) . ')';

            // アスピットメニュー選択のデータより、発注状況一覧・発注条件設定ボタンの表示可否を判断
            $result = $thf020dao->getNotUsedPGMenu($searchFormData);
            $searchFormData['hacchuCriteriaSettingCommandDisplayFlag'] = $result['hacchuCriteriaSettingCommandDisplayFlag'];
            $searchFormData['hacchuStatusListCommandDisplayFlag'] = $result['hacchuStatusListCommandDisplayFlag'];

            // 各マスタデータの存在チェックを行う
            //--> 発注分類マスタの存在チェック（「部門/仕入先ごとの発注分類表示」は考慮しない → 部門CD, 仕入先CDは指定しない）
            $selectboxHacchuBunruiDao = new SelectboxHacchuBunruiDao($this);
            $criteriaHacchuBunrui = [
                'outputType'           => '0',
                'contentNoSelect'      => $this->loadSessionCache('発注分類表示内容_選択なし'),
                'contentRegistered'    => $this->loadSessionCache('発注分類表示内容_全食材'),
                'contentUnregistered'  => $this->loadSessionCache('発注分類表示内容_未登録'),
                'contentPerShiiresaki' => $this->loadSessionCache('発注分類表示制御使用ﾌﾗｸﾞ_仕入先'),
                'contentPerBumon'      => $this->loadSessionCache('発注分類表示制御使用ﾌﾗｸﾞ_部門'),
                'tenpoCode'            => $searchFormData["hidTenpoCD"],
            ];
            if (!$selectboxHacchuBunruiDao->selectExistList($criteriaHacchuBunrui)) {
                $this->goToError($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '発注分類'), $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                return;
            }
            //各セレクトボックスのデータ取得用条件
            $criteria = [
                'fcmode'        => $this->getFCMode(),
                'tenpoKubun'    => $this->getTenpoKubun(),
                'baseDate'      => $this->getBaseDate(),
                'tenpoCode'     => $searchFormData["hidTenpoCD"],
                'bumonBaseDate' => date_create_immutable('now')->format('Y/m/d'),
            ];
            //--> 大分類リストの存在チェック
            $selectboxDaibunruiDao = new SelectboxDaibunruiDao($this);
            if (!$selectboxDaibunruiDao->selectExistList($criteria)) {
                $this->goToError($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'), $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                return;
            }
            if ($searchFormData['hidSenimoto'] !== 'THF100_Circle') {
                //--> 仕入先マスタの存在チェック
                $selectboxShiiresakiAndDeliveryBumonDao = new SelectboxShiiresakiAndDeliveryBumonDao($this);
                if (!$selectboxShiiresakiAndDeliveryBumonDao->selectExistList($criteria)) {
                    $this->goToError('発注可能な仕入先・配送部門データが存在しません。', $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                    return;
                }
            }
            //--> 表示順マスタの取得
            try {
                $searchFormData["sortOrderList"] = $thf020dao->selectSortOrderList();
            } catch (AspitNoRecordException $e) {
                $this->goToError($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '表示順マスタ'), $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
                return;
            }
            $searchFormData["hyojijunMeisho"] = $searchFormData['sortOrderList'][$searchFormData['hidHyojiJun']]['表示順名称'];
            $searchFormData["hyojijunSQL"] = $searchFormData['sortOrderList'][$searchFormData['hidHyojiJun']]['表示順SQL'];
            //食材CD -> 企業食材CD に置換
            $searchFormData["hyojijunSQL"] = str_replace('食材CD', '企業食材CD', $searchFormData["hyojijunSQL"]);

            //自動検索フラグの操作
            $autoSearchFlg = false;
            if ($searchFormData["hidJidoHyojiKubun"] === "1") {
                if ($this->loadSessionCache('使用日利用区分') === '0' || $this->notEmpty($this->loadSessionCache('使用日初期値')))
                    $autoSearchFlg = true;
            }

            if ($searchFormData['useHacchuSupportFlag'] === '1') {
                // 発注点数量パターンリストを取得する
                $hacchuAmountPatternDataList = $thf020dao->getHacchuAmountPatternDataList($searchFormData['hidTenpoCD']);
                $searchFormData['hacchuAmountSettingKubun'] = $hacchuAmountPatternDataList['settingKubun'];
                $searchFormData['hacchuAmountPatternDataList'] = $hacchuAmountPatternDataList['dataList'];
                if ($searchFormData['hacchuAmountSettingKubun'] === '0') {
                    $searchFormData['useHacchuSupportFlag'] = '0';
                }
                // 発注棚卸差異日数を取得する
                $result = $thf020dao->getHacchuTanaoroshiDifference($searchFormData);
                $searchFormData['tanaoroshiDate'] = $result['tanaoroshiDate'];
                $searchFormData['dayCount_Master'] = $result['dayCount_Master'];
                $searchFormData['dayCount_Fact'] = $result['dayCount_Fact'];
            }

            // 部門マスタデータを取得する(存在フラグの設定)
            $selectboxBumonDao = new SelectboxBumonDao($this);
            $bumonList = $selectboxBumonDao->selectList($criteria);
            $searchFormData["bumonExistFlag"] = (count($bumonList) > 0);

            //部門集計単位の小数チェックを行う設定ならば 部門指定の発注入力はＮＧ
            //（全部門発注が選べない場合 → 部門数が 1 以下 または [M_発注ｺﾝﾄﾛｰﾙ].[複数部門発注機能] = 0 の場合 はチェック無視）
            if (count($bumonList) > 1 && $this->loadSessionCache('複数部門発注機能') === '1' &&
                $this->loadSessionCache('小数発注区分_部門集計単位') !== '2' && $searchFormData['hidZenBumonFlag'] === '0') {
                $url = '/food/th_order/thf01p/default.asp?hidBumonCheck=6';
                $this->redirect(AspitPath::getBaseUrlOfAsp() . $url, 302, true);
            }

            //部門数チェック
            $bumonNumberLimit = $this->isPc() ? 10 : 5;
            if ($searchFormData['hidZenBumonFlag'] === '1' && count($bumonList) > $bumonNumberLimit) {
                $url = AspitPath::getBaseUrlOfAsp() . '/food/th_order/thf01p/default.asp?hidBumonCheck=2';
                $this->redirect($url, 302, true);
            }

            //抽出最大件数を取得
            $searchRecordLimit = $thf020dao->selectShokuzaiLimit();

            // 検索部の発注日の年の範囲
            $minYear = date_create($this->baseDate)->format('Y');
            $maxYear = date_create($this->baseDate)->modify('+1 year')->format('Y');

            // 使用日選択の初期値をセット
            if ($this->notEmpty($this->loadSessionCache('使用日初期値'))) {
                $searchFormData['useDateYMD'] = date_create_immutable($this->baseDate)
                    ->modify('+' . $this->loadSessionCache('使用日初期値') . ' day')
                    ->format('Y/m/d');
                $searchFormData['useDateSubDay'] = $this->loadSessionCache('使用日初期値');
            } else {
                $searchFormData['useDateYMD'] = date_create_immutable($this->baseDate)
                    ->modify('+1 day')->format('Y/m/d');
                $searchFormData['useDateSubDay'] = '1';
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_VIEW02', 'thf020', 'loadView02');
            $this->addJsUrlParameter('URL_LOAD_VIEW03', 'thf020', 'loadView03');
            $this->addJsUrlParameter('URL_LOAD_VIEW04', 'thf020', 'loadView04');
            $this->addJsUrlParameter('URL_UPDATE_VIEW03', 'thf020', 'updateView03');
            $this->addJsUrlParameter('URL_UPDATE_VIEW04', 'thf020', 'updateView04');
            $this->addJsUrlParameter('URL_GET_DB_TIME', 'thf020', 'getDatabaseTime');
            $this->addJsUrlParameter('URL_UPDATE', 'thf020', 'update');
            $this->addJsUrlParameter('URL_GET_TANAOROSHI_DATE', 'thf020', 'getTanaoroshiDate');
            $this->addJsUrlParameter('URL_INSERT_ACTION_LOG', 'thf020', 'insertActionLog');
            $this->addJsUrlParameter('URL_UPDATE_FAVORITE', 'thf020', 'updateFavorite');
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('TENPO_CODE', $searchFormData["hidTenpoCD"]);
            $this->addJsNumberParameter('BUMON_COUNT', $searchFormData['hidZenBumonFlag'] === '1' ? count($bumonList) : 1);
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_NO_SELECT', $this->loadSessionCache('発注分類表示内容_選択なし'));
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_REGISTERED', $this->loadSessionCache('発注分類表示内容_全食材'));
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_UNREGISTERED', $this->loadSessionCache('発注分類表示内容_未登録'));
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_PER_SHIIRESAKI', $this->loadSessionCache('発注分類表示制御使用ﾌﾗｸﾞ_仕入先'));
            $this->addJsNumberParameter('HACCHU_BUNRUI_CONTENT_PER_BUMON', $this->loadSessionCache('発注分類表示制御使用ﾌﾗｸﾞ_部門'));
            $this->addJsStringParameter('BASE_DATE', $this->baseDate);
            $this->addJsStringParameter('BUMON_BASE_DATE', $criteria['bumonBaseDate']);
            $this->addJsStringParameter('CREATE_DATE_TIME_OF_THF100', $searchFormData['hidWorkCreateDateTime_THF100']);
            $this->addJsStringParameter('ASP_SESSION_ID', $searchFormData['hidAspSessionId']);
            $this->addJsStringParameter('DEFAULT_SAVED_BUMON', $searchFormData['hidBumonCD']);
            $this->addJsStringParameter('DEFAULT_SAVED_HACCHU_BUNRUI', $searchFormData['hidHatchuBunruiCD']);
            $this->addJsBoolParameter('EXIST_BUMON', $searchFormData["bumonExistFlag"]);
            $this->addJsBoolParameter('IS_ZEN_BUMON', $searchFormData["hidZenBumonFlag"] === '1');
            $this->addJsBoolParameter('AUTO_SEARCH_FLG', $autoSearchFlg);
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_HACCHU_BUNRUI', ($searchFormData["hidKensakuHyojiKubun_HatchuBunrui"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_SHIIRESAKI', ($searchFormData["hidKensakuHyojiKubun_Shiiresaki"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_DELIVERY_PATTERN', ($searchFormData["hidKensakuHyojiKubun_HaisoPattern"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_DAIBUNRUI', ($searchFormData["hidKensakuHyojiKubun_Daibunrui"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_CHUBUNRUI', ($searchFormData["hidKensakuHyojiKubun_Chubunrui"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_SHOKUZAI_CODE', ($searchFormData["hidKensakuHyojiKubun_ShokuzaiCD"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_SHOKUZAI_NAME', ($searchFormData["hidKensakuHyojiKubun_ShokuzaiMeisho"] === "1"));
            $this->addJsBoolParameter('KEEP_DISPLAY_CRITERIA_HACCHU_POINT', ($searchFormData['useHacchuSupportFlag'] === '1'));
            $this->addJsBoolParameter('ERROR_CODE_PARAMETER_SHORTNESS', ($parameterShortnessFlag === '1'));
            $this->addJsBoolParameter('IS_EDGE', $this->isEdge());
            //・画面固有View変数の初期化
            $this->set(compact('minYear', 'maxYear', 'searchFormData', 'chubunruiDisplayFlag',
                'nowDateTime', 'useDateUseKubun', 'now', 'searchRecordLimit', 'urlHacchuStatusList', 'parameterShortnessFlag'));
        } catch (AspitException $e) {
            $this->logger->error('Thf020Controller->index：検索画面エラー', $e);
            $this->goToError($e->getMessage(), $searchFormData, $urlHacchuStatusList, $parameterShortnessFlag === '1');
            return;
        }
    }

    /**
     * [M_発注ｺﾝﾄﾛｰﾙ]から設定値を取得し、セッションキャッシュにセットする
     *
     * @param Thf020Dao $thf020dao
     * @param bool      $indexFlag index()からの呼び出しの場合 TRUE
     * @throws AspitDatabaseException DBエラー時
     * @throws AspitException         表示項目無し時
     */
    private function setSessionCacheByMHacchuControl(Thf020Dao $thf020dao, bool $indexFlag = FALSE)
    {
        // index()からの呼び出し（初期表示処理）または セッションキャッシュが空の場合 → 設定値の再取得を行う
        if ($indexFlag || !$this->loadSessionCache("")) {
            $tempData = $thf020dao->selectMHacchuControl();
            foreach ($tempData as $key => $value) {
                $this->saveSessionCache($key, $value);
            }
            // 表示項目データリストをセッションキャッシュに取得する
            $data = $thf020dao->selectColLabelDataList($this->isTablet(), $this->loadSessionCache('小分け入力利用区分') !== '0');
            $this->saveSessionCache('colLabelDataList', $data);
        }
    }

    /**
     * エラー画面遷移処理
     *
     * @param string $resultMessage          : エラーメッセージ
     * @param array  $formData
     * @param string $urlHacchuStatusList    : 発注状況一覧への遷移先URL
     * @param bool   $parameterShortnessFlag : パラメータ不足エラー時true
     */
    private function goToError(string $resultMessage, array $formData, string $urlHacchuStatusList, bool $parameterShortnessFlag)
    {
        $this->viewBuilder()->setTemplate('error');
        $this->addJsBoolParameter('ERROR_CODE_PARAMETER_SHORTNESS', ($parameterShortnessFlag));
        $this->set(compact('resultMessage', 'formData', 'urlHacchuStatusList'));
    }

    /**
     * 棚卸日取得処理
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/getTanaoroshiDate で呼ばれる。
     */
    public function getTanaoroshiDate()
    {
        $this->logger->operation('棚卸日取得処理');
        $this->logger->debug('Thf020Controller->getTanaoroshiDate：棚卸日取得処理');

        //・変数初期化処理
        $searchFormData = $this->request->getData();
        $thf020dao = new Thf020Dao($this);
        $resultData = [];
        $resultCode = CODE_SUCCESSFUL;

        //棚卸日取得処理
        try {
            $resultData = $thf020dao->getHacchuTanaoroshiDifference($searchFormData);
        } catch (AspitException $e) {
            $this->logger->error('Thf020Controller->getTanaoroshiDate：棚卸日取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却用に変数にセット
        $tanaoroshiDate = $resultData['tanaoroshiDate'];
        $dayCount_Fact = $resultData['dayCount_Fact'];
        $dayCount_Master = $resultData['dayCount_Master'];
        //返却形式をJSON指定
        $this->response->type('json');
        //View変数の初期化
        $this->set(compact('resultCode', 'tanaoroshiDate', 'dayCount_Fact', 'dayCount_Master'));
    }

    /**
     * 明細表示処理。
     *
     * ■各種フラグについて■
     * ・jsonFlag -------> 更新処理、また使用日変更/追加処理の前処理としてワークを更新するため呼ばれるとき 'true'（処理前チェック、明細データ取得を行わず、結果をJSON形式で返す）
     * ・scrollLoadFlag -> 使用日変更/追加処理において、タブレットでスクロール読み込みの場合 'true'（現在表示しているところまでの全ての明細データを取得し直す）
     * ・reloadFlag -----> 使用日変更/追加処理後の明細再表示のため呼ばれるとき 'true'（ワークの更新は完了しているので、処理前チェックと明細データ取得のみ行う）
     * ・scrollPagingFlag -> タブレットで検索条件.改ページ方法 = スクロール読込の場合に、スクロールによる明細行読込が行われたとき 'true'
     * URL:/ASPIT_BASE/food/hacchu/thf020/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        //画面からのパラメータ数が膨大なので、パラメータのログ出力は無し
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Thf020Controller->loadView02：明細表示処理');

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'hidZenBumonFlag'                   => '0',
                'hidHatchuSoteibi'                  => '',
                'limit'                             => '0',
                'searchRecordLimit'                 => '0',
                'preLimit'                          => '0',
                'hacchuAmountPattern'               => '0',
                'overwriteCheckbox'                 => '0',
                'hyojijunMeisho'                    => '',
                'tenpoCode'                         => '0',
                'pageLimit'                         => '10',
                'bumonCode'                         => '0',
                'hacchuBunrui'                      => '0',
                'shiiresakiAndDeliveryBumon'        => '0',
                'shiiresakiCode'                    => '0',
                'deliveryBumonCode'                 => '0',
                'deliveryPatternCode'               => '0',
                'daiBunruiCode'                     => '0',
                'chuBunruiCode'                     => '0',
                'shokuzaiCodeFrom'                  => '',
                'shokuzaiCodeTo'                    => '',
                'shokuzaiCodeList'                  => '',
                'shokuzaiCodeMethod'                => CodeMethod::VALUE,
                'shokuzaiName'                      => '',
                'displayOrder'                      => '0',
                'tanaoroshiNotInputCheck'           => '0',
                'isUseDateAdd'                      => '0',
                'isRegistered'                      => '0',
                'createDateTime'                    => '',
                'tanaoroshiDate'                    => '2018/01/01',
                'meisaiOnlyFlag'                    => '0',
                'jsonFlag'                          => 'false',
                'scrollLoadFlag'                    => 'false',
                'reloadFlag'                        => 'false',
                'hacchuBunruiOrderBookControlKubun' => '0',
                'favorite'                          => 'all',
                'scrollPagingFlag'                  => 'false',
                'bumonBaseDate'                     => date_create_immutable('now')->format('Y/m/d'),
            ];
        $targetDataList = [
            'INSERT対象データリスト'    => [],
            'UPDATE対象データリスト'    => [],
            'DELETE対象データリスト'    => [],
            '行番号-小分け行番号リスト' => [],
        ];

        try {
            // セッションキャッシュの再取得が必要であれば再取得する
            $thf020Dao = new Thf020Dao($this);
            $this->setSessionCacheByMHacchuControl($thf020Dao);

            $addRowInputUseKubun = $this->loadSessionCache('小分け入力利用区分');
            $useFavorite = $this->loadSessionCache('発注入力お気に入り機能使用有無') && !$this->isAspit();
            //jsonFlag が true の場合（更新処理前のワーク更新など、再表示が不要な場合）JSON形式で結果を返却
            if ($meisaiFormData['jsonFlag'] === 'true') {
                $this->response->type('json');
            }

            $operationMonitorHistoryDao = null;
            $pagingData = new PagingItem();
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "";
            $parameterShortnessFlag = '0';
            $createDateTime = $meisaiFormData['createDateTime'];

            /*-------------------------------------------------
             * ▼ 処理前チェック
             *-------------------------------------------------*/
            if ($meisaiFormData['jsonFlag'] === 'false') {
                // 全部門でない かつ 部門指定が無い -> エラー
                if ($meisaiFormData['hidZenBumonFlag'] === '0' && !$this->notEmpty($meisaiFormData['bumonCode'])) {
                    // パラメータ不足エラー
                    $parameterShortnessFlag = '1';
                    $this->set(compact('pagingData', 'parameterShortnessFlag', 'resultCode'));
                    return;
                }

                //アクションログ出力
                $this->logger->action('Thf020Controller->loadView02：検索開始：' . var_export($this->getParameterForActionLog('SearchStart', $meisaiFormData), TRUE));

                $hacchuSouteiDate = $thf020Dao->selectHacchuSouteiDate();
                if ($meisaiFormData['hacchuSouteiDate'] < $hacchuSouteiDate) {
                    //入力した発注日を過ぎました。発注条件設定からやり直してください。
                    $resultCode = CODE_FOOD_HACCHU_DATE_OVER;
                    $this->set(compact('pagingData', 'resultCode', 'resultMessage'));
                    return;
                }

                // 部門毎に発注分類表示する 設定時、検索条件で選択した部門-発注分類の設定が存在しない（発注分類セレクト連動失敗時）場合はＮＧ
                if ($meisaiFormData['hidZenBumonFlag'] === '0') {
                    if ($meisaiFormData['bumonCode'] == '0') {
                        //店舗の部門存在判定検証処理
                        if ($thf020Dao->validateExistsBumon($meisaiFormData)) {
                            $this->logger->error("Thf020Controller->loadView02：部門の指定は必須です。");
                            $resultMessage = $this->getMessage(CODE_VALIDATE_SELECTION_REQUIRED, '部門');
                            $this->set(compact('pagingData', 'resultCode', 'resultMessage'));
                            return;
                        }
                    } else {
                        // ※発注分類選択なし OR 発注分類未登録食材選択 OR 発注分類全登録食材選択の場合はチェックスルー
                        if ($meisaiFormData['hacchuBunruiCode'] !== '0'
                            && $meisaiFormData['hacchuBunruiCode'] !== '99998'
                            && $meisaiFormData['hacchuBunruiCode'] !== '99999') {
                            //部門CDと発注分類CDとの妥当性検証処理
                            if (!$thf020Dao->validateBumonHacchuBunrui($meisaiFormData)) {
                                $this->logger->error('Thf020Controller->loadView02：選択した部門-発注分類の設定が存在しません。部門CD:' . $meisaiFormData['bumonCode'] . '、発注分類CD:' . $meisaiFormData['hacchuBunruiCode']);
                                $resultMessage = $this->getMessage(CODE_FOOD_VALIDATE_COMBINATION_OF_BUMON_AND_HACCHU_BUNRUI);
                                $this->set(compact('pagingData', 'resultCode', 'resultMessage'));
                                return;
                            }
                        }
                    }
                }
            }
            //部門マスタから全部門表示用の情報を取得
            $zenBumonDataList = $thf020Dao->selectZenBumonDataList($meisaiFormData, $this->isTablet() && $meisaiFormData['hidZenBumonFlag'] === '1');
            //明細表示の前処理
            $result = $this->prepareDisplayMeisai($meisaiFormData);
            foreach ($result as $key => $item) {
                $meisaiFormData += [$key => $item];
            }
            //表示項目リストの取得（ワークデータの取得が必要無ければ処理の必要なし）
            $colLabelDataList = [];
            if ($meisaiFormData['jsonFlag'] === 'false') {
                $colLabelDataList = $this->getColLabelDataList($meisaiFormData['hidZenBumonFlag'] === '1');
            }

            if ($meisaiFormData['createDateTime'] === '') {
                /*-------------------------------------------------
                 * ▼ ワークデータ作成（検索実行時のみ）
                 *-------------------------------------------------*/
                $meisaiFormData['createDateTime'] = date_create('now')->format('Y/m/d H:i:s');
                $createDateTime = $meisaiFormData['createDateTime'];

                // 操作監視開始
                $operationMonitorHistoryDao = new WZOperationMonitorHistoryDao($this);
                $operationMonitorHistoryDao->insertForBegin($createDateTime);

                // [WH_発注入力更新2018]を作成
                $this->logger->debug('Thf020Controller->loadView02：[WH_発注入力_入力更新]ワークデータを作成');
                $resultCode = $thf020Dao->insertWorkBySearchCriteria($createDateTime, $meisaiFormData, $zenBumonDataList, $colLabelDataList);
                if ($resultCode !== CODE_SUCCESSFUL) {
                    //処理中断
                    $this->set(compact('meisaiFormData', 'pagingData', 'resultCode', 'resultMessage'));
                    return;
                }

                //掛率を取得する（前週同曜日実績を自動表示する かつ 発注支援機能を使用しない 場合のみ）
                $priceRate = '1';
                if ($meisaiFormData['hidZenshuJissekiHyojiKubun'] === '1' && $meisaiFormData['hacchuAmountPattern'] === '0') {
                    $priceRate = $thf020Dao->getPriceRate($meisaiFormData);
                }

                // [WH_発注入力更新2018_実績]を作成
                $thf020Dao->insertWorkByHacchuData($meisaiFormData, $createDateTime, (string)$this->loadSessionCache('使用日初期値'), (int)$meisaiFormData['searchRecordLimit'] * count($zenBumonDataList));
                if ($addRowInputUseKubun <> '0') {
                    // [WH_発注入力更新2018_小分け行追加]を作成
                    $thf020Dao->insertWorkByHacchuDataSub($createDateTime, $meisaiFormData['hidZenBumonFlag'] === '1');
                }
                // [WH_発注入力更新2018_実績]の行番号、小分け行数を更新
                $thf020Dao->updateRowNumber($createDateTime, $meisaiFormData['hyojijunSQL']);
                $thf020Dao->updateAdditionalRowNumber($createDateTime);

                if ($meisaiFormData['hidZenshuJissekiHyojiKubun'] === '1' && $meisaiFormData['hacchuAmountPattern'] === '0' ||
                    $meisaiFormData['previousWeekJissekiDisplayFlag'] === '1') {
                    // 仕入伝票分を更新
                    $thf020Dao->updateWorkByShiireData($meisaiFormData, $createDateTime);

                    if ($thf020Dao->checkExistTransferFile($meisaiFormData)) {
                        // [G_振替F]にデータが存在する場合、振替伝票分を更新（振替先, 振替元で2回実行）
                        $thf020Dao->updateWorkByTransferData($meisaiFormData, $createDateTime, true);
                        $thf020Dao->updateWorkByTransferData($meisaiFormData, $createDateTime, false);
                    }
                    //発注量、金額、前週実績を更新
                    $thf020Dao->updateWorkByPriceRate($meisaiFormData, $createDateTime, $priceRate);
                }

                if ($meisaiFormData['previousHacchuAmountDisplayFlag'] === '1' || $meisaiFormData['previousHacchuDateDisplayFlag'] === '1') {
                    //前回発注日、前回実績の更新
                    $thf020Dao->updateWorkByPreviousData($meisaiFormData, $createDateTime);
                }

                if ($meisaiFormData['summaryDisplayFlag'] === '1') {
                    //摘要を表示する場合、摘要関連項目の更新
                    $thf020Dao->updateWorkForSummaryData($meisaiFormData, $createDateTime);
                }
                if ($meisaiFormData['hacchuAmountPattern'] !== '0') {
                    //発注支援機能を使用する場合、発注支援関連項目の更新
                    $thf020Dao->updateWorkForSupportData($meisaiFormData, $createDateTime, (string)$this->loadSessionCache('発注支援方式_発注点発注方式_小数以下切上フラグ'));
                }
                //[WH_発注入力更新2018_サブクエリ] の再作成
                $thf020Dao->insertWorkSubQuery($createDateTime);

                //合計金額を取得
                $result = $thf020Dao->selectTotalKingaku($meisaiFormData, $createDateTime);
                $meisaiFormData += [
                    'displayContentTotalCount'            => '0',
                    'displayContentTotalKingaku'          => '0',
                    'displayContentHacchuShimeComplete'   => '0',
                    'displayContentHacchuShimeIncomplete' => '0',
                ];
                $meisaiFormData['displayContentTotalCount'] = current($result)['合計金額表示内容_件数'];
                $meisaiFormData['displayContentTotalKingaku'] = current($result)['合計金額表示内容_合算金額'];
                $meisaiFormData['displayContentHacchuShimeComplete'] = current($result)['合計金額表示内容_発注締済'];
                $meisaiFormData['displayContentHacchuShimeIncomplete'] = current($result)['合計金額表示内容_未締'];

                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
                if ($useFavorite) {
                    if ($this->loadSessionCache('発注入力初期表示抽出区分') == '1') {
                        //お気に入りのみ表示
                        $meisaiFormData['favorite'] = 'on';
                    }
                }
            } else {
                /*-------------------------------------------------
                 * ▼ ワークデータ更新
                 *-------------------------------------------------*/
                if ($meisaiFormData['jsonFlag'] === 'false') {
                    if ($meisaiFormData['scrollLoadFlag'] === 'true') {
                        //スクロール読み込みでの再読み込み処理時は表示中の明細データすべてを再読み込みする
                        $meisaiFormData['meisaiOnlyFlag'] = '0';
                        //使用日追加時は表示中の件数 + 1件読み込む
                        $pagingData->limit = (int)$meisaiFormData['meisaiRowCount'] + ($meisaiFormData['isUseDateAdd'] === '1' ? 1 : 0);
                        $pagingData->page = 1;
                    } else {
                        //指定ページへのページネーション
                        $pagingData->limit = (int)$meisaiFormData['limit'];
                        $pagingData->page = (int)$meisaiFormData['page'];
                    }
                }
                if ($meisaiFormData['reloadFlag'] === 'false') {
                    //[WH_発注入力_入力更新]ワークデータ更新
                    $this->logger->debug('Thf020Controller->loadView02：[WH_発注入力更新2018]ワークデータ更新');
                    //受け取った明細行の入力データをもとに処理対象データリストを生成する
                    $targetDataList = $this->createTargetDataList($meisaiFormData);
                    //処理対象データリストをもとにワークデータ更新
                    $needUpdateAdditionalRowNumber = false;
                    if ($targetDataList['INSERT対象データリスト']) {
                        $thf020Dao->insertWorkByTargetDataList($targetDataList['INSERT対象データリスト']);
                        $needUpdateAdditionalRowNumber = true;
                    }
                    if ($targetDataList['UPDATE対象データリスト']) {
                        $thf020Dao->updateWorkByTargetDataList($targetDataList['UPDATE対象データリスト']);
                    }
                    if ($targetDataList['DELETE対象データリスト']) {
                        $thf020Dao->deleteWorkByTargetDataList($targetDataList['DELETE対象データリスト']);
                        $needUpdateAdditionalRowNumber = true;
                    }
                    if ($needUpdateAdditionalRowNumber) {
                        // 小分け行数が増減していた場合、[WH_発注入力更新2018_実績]の小分け行数を更新
                        $thf020Dao->updateAdditionalRowNumber($createDateTime);
                    }
                }

                //タブレット使用時、検索条件.改ページ方法 = スクロール読込 の場合にスクロールによる明細行読込が行われたとき、WH_発注入力更新2018_サブクエリ作成をスキップ
                //スクロール操作と、「全表示」「お気に入りのみ表示」等のボタン押下を同時実行した場合にキー重複エラーが起きる事があるため
                if ($meisaiFormData['scrollPagingFlag'] === 'false') {
                    //[WH_発注入力更新2018_サブクエリ] の再作成
                    $thf020Dao->insertWorkSubQuery($createDateTime);
                }

                //使用日変更/追加後の再読み込み処理時
                if ($meisaiFormData['reloadFlag'] === 'true') {
                    //合計金額を取得
                    $result = $thf020Dao->selectTotalKingaku($meisaiFormData, $createDateTime);
                    $meisaiFormData['displayContentTotalCount'] = current($result)['合計金額表示内容_件数'];
                    $meisaiFormData['displayContentTotalKingaku'] = current($result)['合計金額表示内容_合算金額'];
                    $meisaiFormData['displayContentHacchuShimeComplete'] = current($result)['合計金額表示内容_発注締済'];
                    $meisaiFormData['displayContentHacchuShimeIncomplete'] = current($result)['合計金額表示内容_未締'];
                }
            }
            /*-------------------------------------------------
             * ▼ 明細データ取得（jsonFlag = trueの場合でも、データ件数の取得までは行う）
             *-------------------------------------------------*/
            //[WH_発注入力_入力更新]ワークデータのレコードを取得
            $this->logger->debug('Thf020Controller->loadView02：[WH_発注入力更新2018]ワークデータのレコードを取得');
            $pagingData = $thf020Dao->selectWorkPagingItem($meisaiFormData, $createDateTime, $pagingData, $useFavorite);
            //未更新データの有無を取得
            $existsInputData = $thf020Dao->selectExistsInputData($createDateTime) === true ? '1' : '0';
            $searchResultCount = 0;
            if ($pagingData->total === 0 && $meisaiFormData['favorite'] === 'all') {
                $resultCode = CODE_NO_RECORD;
            } else {
                //追加行の取得
                $additionalRowDataList = $thf020Dao->selectWorkAdditionalRowDataList($createDateTime, $meisaiFormData['hidZenBumonFlag']);
                //データ件数の取得
                $searchResultCount = $pagingData->total + count($additionalRowDataList);
                if ($meisaiFormData['hidZenBumonFlag'] === '1') {
                    //全部門の場合、データ件数に部門数をかける
                    $searchResultCount = $searchResultCount * count($zenBumonDataList);
                }
                if ($meisaiFormData['jsonFlag'] === 'false') {
                    //発注支援機能を使用しない場合、発注支援区分 = 1 の表示項目を除外する
                    if ($meisaiFormData['hacchuAmountPattern'] === '0') {
                        $workList = [];
                        foreach ($colLabelDataList as $col) {
                            if ($col['発注支援区分'] === '0') {
                                array_push($workList, $col);
                            }
                        }
                        $colLabelDataList = $workList;
                    }
                    //$colLabelDataListをメイン項目とサブ項目に分ける
                    $colLabelDataList = $this->formatColLabelDataList($colLabelDataList);
                    //$pagingData->dataの整形（追加行データの挿入と各項目のフォーマット）
                    $tempPagingData = $this->formatPagingDataByAdditionalRow($meisaiFormData, $pagingData->data, $additionalRowDataList);

                    if ($meisaiFormData['hidZenBumonFlag'] === '1') {
                        //全部門発注量を取得
                        $zenBumonHacchuAmountDataList = [];
                        if ($tempPagingData) {
                            $zenBumonHacchuAmountDataList = $thf020Dao->selectZenBumonHacchuAmountDataList($meisaiFormData, $createDateTime, $tempPagingData);
                        }
                        //全部門発注量、検索時発注量のフォーマット
                        foreach ($zenBumonHacchuAmountDataList as $addRowID => $addRowData) {
                            foreach ($addRowData as $bumonKey => $bumonData) {
                                if ($bumonKey === '合計発注量') {
                                    //合計発注量のフォーマット（nullは空白表示）
                                    if (is_null($bumonData)) {
                                        $tempTotalHacchu = '';
                                    } else {
                                        $tempTotalHacchu = number_format_trim_zero((float)$bumonData, 1);
                                    }
                                    $zenBumonHacchuAmountDataList[$addRowID][$bumonKey] = $tempTotalHacchu;
                                } else {
                                    //発注量、検索時発注量のフォーマット
                                    if (!is_null($bumonData['発注量'])) {
                                        $tempHacchu = number_format_trim_zero((float)$bumonData['発注量'], 1);
                                        $zenBumonHacchuAmountDataList[$addRowID][$bumonKey]['発注量'] = $tempHacchu;
                                    }
                                    if (!is_null($bumonData['検索時発注量'])) {
                                        $tempSearchHacchu = number_format_trim_zero((float)$bumonData['検索時発注量'], 1);
                                        $zenBumonHacchuAmountDataList[$addRowID][$bumonKey]['検索時発注量'] = $tempSearchHacchu;
                                    }
                                }
                            }
                        }
                    }
                    $pagingData->data = $tempPagingData;
                }
            }
            //アクションログ出力
            $this->logger->action('Thf020Controller->loadView02：検索終了 (' . $searchResultCount . '件)');
            if ($operationMonitorHistoryDao) {
                //操作監視終了
                try {
                    $operationMonitorHistoryDao->updateForEnd($createDateTime);
                } catch (AspitException $e) {
                    $this->logger->error('Thf020Controller->loadView02：操作監視終了エラー', $e);
                }
            }
        } catch (AspitRecordLimitOverException $e) {
            $this->logger->error('Thf020Controller->loadView02：表示件数オーバー', $e);
            $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            $resultMessage = $this->getMessage($resultCode, $meisaiFormData['searchRecordLimit']);
        } catch (AspitException $e) {
            $this->logger->error('Thf020Controller->loadView02：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }
        //View変数の初期化
        switch ($meisaiFormData['jsonFlag']) {
            case 'true':
                $this->set(compact('resultCode', 'resultMessage', 'searchResultCount'));
                break;
            case 'false':
                //$safeOfFoodDisplayFlag = $this->loadSessionCache('食の安心情報ｻｰﾋﾞｽ使用区分');
                $safeOfFoodDisplayFlag = false; //【Rev 18.5.15 : 対応しない（常に非表示）】
                $this->set(compact('pagingData',
                        'meisaiFormData',
                        'resultCode',
                        'resultMessage',
                        'zenBumonHacchuAmountDataList',
                        'targetDataList',
                        'existsInputData',
                        'safeOfFoodDisplayFlag',
                        'createDateTime',
                        'colLabelDataList',
                        'zenBumonDataList',
                        'parameterShortnessFlag',
                        'searchResultCount',
                        'addRowInputUseKubun',
                        'useFavorite')
                );
        }
    }

    /**
     * 食材レイヤ - 摘要表示処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        $this->logger->debug('Thf020Controller->loadView03：食材レイヤ表示処理');

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $thf020dao = new Thf020Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = '';
        $summaryNameList = [];
        $summaryData = [];
        $workSummaryData = [];

        try {
            if ($meisaiFormData['summaryKubun'] === '1' || $meisaiFormData['summaryKubun'] === '3') {
                //摘要名称を表示する場合
                $summaryData = $thf020dao->selectSummaryNameData($meisaiFormData);
                $summaryNameList = [];
                foreach ($summaryData as $value) {
                    $summaryNameList += [$value['摘要CD'] => $value['摘要名称']];
                }
            }
            if ($meisaiFormData['summaryKubun'] !== '0') {
                //摘要を表示する場合
                $workSummaryData = $thf020dao->selectWorkSummaryData($meisaiFormData);
            }
        } catch (AspitException $e) {
            $this->logger->error('Thf020Controller->loadView03：摘要情報取得エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //View変数の初期化
        $this->set(compact('summaryNameList', 'summaryData', 'workSummaryData', 'meisaiFormData', 'resultCode', 'resultMessage'));
    }

    /**
     * 食材レイヤ - 摘要更新処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/updateView03 で呼ばれる。
     */
    public function updateView03()
    {
        $this->logger->operation('食材レイヤ更新処理');
        $this->logger->debug('Thf020Controller->updateView03：食材レイヤ更新処理');

        //・変数初期化処理
        $shokuzaiFormData = $this->request->getData();
        $thf020dao = new Thf020Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        $summaryUpdateFlag = '0';

        //アクションログ出力
        $this->logger->action('摘要登録開始');

        //摘要更新処理
        try {
            //🔻トランザクション処理▼
            $this->transaction(function () use ($thf020dao, $shokuzaiFormData, &$summaryUpdateFlag) {
                $baseParamList = $this->getParameterForActionLog('SummaryUpdateStart', $shokuzaiFormData);
                for ($loop = 0; $loop < $shokuzaiFormData['rowNumber']; $loop++) {
                    $paramList = $baseParamList + [
                            '納品日'   => $shokuzaiFormData['nouhinDate_' . $loop],
                            '摘要CD'   => $shokuzaiFormData['summaryCode_' . $loop],
                            '摘要文言' => $shokuzaiFormData['summaryMessage_' . $loop],
                        ];
                    //アクションログ出力
                    $this->logger->action('Thf020Controller->updateView03：摘要登録開始：' . var_export($paramList, TRUE));
                    if ($thf020dao->updateSummary($shokuzaiFormData, (string)$loop)) {
                        $summaryUpdateFlag = '1';
                    }
                }
            }, $thf020dao->getConnectionNo());
            //▲トランザクション処理▲
        } catch (AspitException $e) {
            $this->logger->error('Thf020Controller->updateView03：摘要更新処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //アクションログ出力
        $this->logger->action('Thf020Controller->updateView03：摘要登録終了 (' . $shokuzaiFormData['rowNumber'] . '件)');

        //返却形式をJSON指定
        $this->response->type('json');
        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'summaryUpdateFlag'));
    }

    /**
     * 使用日選択レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/loadView04 で呼ばれる。
     */
    public function loadView04()
    {
        $this->logger->debug('Thf020Controller->loadView04：使用日選択レイヤ表示処理');

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $nouhinDate = date_create_immutable($meisaiFormData['nouhinDate']);
        $resultMessage = '';
        //現在設定中の使用日をセット
        if ($meisaiFormData['shoriMode'] === 'change') {
            if ($meisaiFormData['useDate'] !== '') {
                $settingDate = date_create_immutable($meisaiFormData['useDate']);
            } else {
                $settingDate = '';
            }
        } else {
            $settingDate = 'add';
        }
        try {
            // セッションキャッシュの再取得が必要であれば再取得する
            $thf020Dao = new Thf020Dao($this);
            $this->setSessionCacheByMHacchuControl($thf020Dao);

            //データの存在する使用日のリストを生成
            $useDateExistList = $thf020Dao->selectExistUseDateList($meisaiFormData);

            $workDate = date_create_immutable($meisaiFormData['nouhinDate']);
            $lastDate = DateTimeUtility::modifySameDay($meisaiFormData['nouhinDate'], '+1 month');
            $useDateList = [];
            //最初の日付より前のセルを空白で埋める用のデータ挿入
            for ($loop = 1; $loop < DateTimeUtility::getWeekdayNumber($workDate); $loop++) {
                array_push($useDateList, 'empty');
            }
            //選択対象の日付データを挿入
            while ($workDate < $lastDate) {
                array_push($useDateList, $workDate);
                if (DateTimeUtility::getWeekdayAbbr($workDate) === '土') {
                    //改行用のダミーデータを挿入
                    array_push($useDateList, 'return');
                }
                $workDate = $workDate->modify('+1 day');
            }
            //最後の日付より後のセルを空白で埋める用のデータ挿入（次の日付が日曜→先頭のときは処理しない）
            if (DateTimeUtility::getWeekdayAbbr($workDate) !== '日') {
                for ($loop = 7; $loop >= DateTimeUtility::getWeekdayNumber($workDate); $loop--) {
                    array_push($useDateList, 'empty');
                }
            }
        } catch (AspitException $e) {
            $this->logger->error('Thf020Controller->loadView04：使用日選択レイヤ表示エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //使用日利用区分の取得
        $useDateUseKubun = $this->loadSessionCache('使用日利用区分');

        //View変数の初期化
        $this->set(compact('nouhinDate', 'useDateList', 'settingDate', 'useDateExistList', 'useDateUseKubun', 'meisaiFormData', 'resultMessage'));
    }

    /**
     * 使用日選択レイヤ更新処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/updateView04 で呼ばれる。
     */
    public function updateView04()
    {
        $this->logger->operation('使用日選択レイヤ更新処理');
        $this->logger->debug('Thf020Controller->loadView04：使用日選択レイヤ更新処理');

        //・変数初期化処理
        $useDateFormData = $this->request->getData();
        $resultCode = CODE_SUCCESSFUL;

        //指定無しの場合は選択日を '' に設定
        if ($useDateFormData['selectDate'] === 'useDateNotSelectCell') {
            $useDateFormData['selectDate'] = '';
        }

        //使用日更新処理
        $thf020Dao = new Thf020Dao($this);
        try {
            //🔻トランザクション処理▼
            $this->transaction(function () use ($thf020Dao, $useDateFormData) {
                if ($useDateFormData['shoriMode'] === 'change') {
                    //使用日変更モード
                    $thf020Dao->updateUseDate($useDateFormData);
                } else {
                    //使用日追加モード
                    $thf020Dao->insertUseDate($useDateFormData);
                }
                //表示順の更新
                $thf020Dao->updateRowNumber($useDateFormData['createDateTime'], $useDateFormData['hyojijunSQL']);
            }, $thf020Dao->getConnectionNo());
            //▲トランザクション処理▲
        } catch (AspitException $e) {
            $this->logger->error('Thf020Controller->index：使用日選択レイヤ表示エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //View変数の初期化
        $this->set(compact('resultCode'));
    }

    /**
     * 現在のDB日時（yyyy/MM/dd HH:mm:ss）の取得処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/getDatabaseTime で呼ばれる。
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getDatabaseTime()
    {
        $dao = new Thf020Dao($this);
        $databaseTime = $dao->selectDatabaseTime()->format(DateTimeUtility::DATE_TIME);
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('databaseTime'));
    }

    /**
     * 他画面へのページ遷移時アクションログ出力
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/insertActionLog で呼ばれる。
     */
    public function insertActionLog()
    {
        $requestData = $this->request->getData();
        //アクションログ出力
        $this->logger->action('Thf020Controller->insertActionLog：他画面遷移：' . var_export($this->getParameterForActionLog('Transition', $requestData), TRUE));
        //返却形式をJSON指定
        $this->response->type('json');
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('明細更新処理');
        $this->logger->debug('Thf020Controller->update：明細更新処理：' . var_export($this->request->getData(), TRUE));
        //アクションログ出力
        $this->logger->action('Thf020Controller->loadView02：更新開始');

        //・変数初期化処理
        $requestData = $this->request->getData();
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = '';
        $parameterShortnessFlag = '0';
        $recordTotal = 0;
        $errorList = [
            'shimeTimeOverErrorList'    => [
                'list'    => [],
                'message' => $this->getMessage(CODE_FOOD_NOT_UPDATED_HACCHU_SHIME_TIME_OVER),
            ],
            'shimeFinishedErrorList'    => [
                'list'    => [],
                'message' => $this->getMessage(CODE_FOOD_NOT_UPDATED_DATA_FIXED),
            ],
            'existUpdateOtherErrorList' => [
                'list'    => [],
                'message' => $this->getMessage(CODE_UPDATED),
            ],
            'updateHacchuFErrorList'    => [
                'list'    => [],
                'message' => $this->getMessage(CODE_FOOD_UPDATE_FAILED_HACCHU_DATA),
            ],
        ];

        $dao = new HacchuDao($this);
        $thf020Dao = new Thf020Dao($this);

        //作成日時の妥当性チェック
        $createDateTime = date_create_immutable($requestData['createDateTime']);
        if ($createDateTime->format(DateTimeUtility::DATE_TIME) !== $requestData['createDateTime']) {
            // パラメータ不足エラー
            $parameterShortnessFlag = '1';
            //結果返却
            $this->viewBuilder()->setTemplate('update_view05');
            $this->set(compact('resultCode', 'resultMessage', 'recordTotal', 'parameterShortnessFlag', 'errorList', 'requestData'));
            return;
        }

        try {
            //発注想定日の取得
            $hacchuDate = $dao->selectHacchuSouteiDate();

            //日付跨ぎチェック
            if (!$dao->checkDateOver($requestData['createDateTime'])) {
                $resultCode = CODE_FOOD_HACCHU_DATE_OVER;
                $resultMessage = $this->getMessage($resultCode);
                //結果返却
                $this->viewBuilder()->setTemplate('update_view05');
                $this->set(compact('resultCode', 'resultMessage', 'recordTotal', 'parameterShortnessFlag', 'errorList', 'requestData'));
                return;
            }

            //更新対象データの取得
            $targetDataList = $thf020Dao->selectUpdateTargetDataList($requestData);
            if (!$targetDataList) {
                //対象データ無しのとき処理を抜ける
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage($resultCode);
                //結果返却
                $this->viewBuilder()->setTemplate('update_view05');
                $this->set(compact('resultCode', 'resultMessage', 'recordTotal', 'parameterShortnessFlag', 'errorList', 'requestData'));
                return;
            }

            foreach ($targetDataList as $target) {
                $this->logger->action('[処理対象] :   仕入先CD: ' . $target['仕入先CD'] . ',   配送部門CD: ' . $target['配送部門CD'] . ',   配送パターンCD: ' . $target['配送ﾊﾟﾀｰﾝCD'] . ',   納品日: ' . $target['納品日']);
                //発注締時間の取得
                $hacchuShimeTimeCriteria = $this->createHacchuShimeTimeCriteria($target, $requestData['tenpoCode'], $hacchuDate);
                if (true) {
                    //通常発注の場合
                    $hacchuShimeTime = $dao->selectHacchuShimeTime($hacchuShimeTimeCriteria, false);
                } else {
                    //即受追加発注の場合【Rev 18.5.15 : 即受追加は対応しない】
                    $hacchuShimeTime = $dao->selectHacchuShimeTime($hacchuShimeTimeCriteria, true);
                }
                if ($hacchuShimeTime) {
                    //締時間設定有りの場合、締時間跨ぎチェックを行う
                    if (!$dao->checkShimeTimeOver($hacchuShimeTime, $requestData['createDateTime'], date(DateTimeUtility::DATE_TIME))) {
                        $this->logger->action('[更新前チェック] :   締時間跨ぎチェック NG');
                        //エラー配列に情報をセットし、次のループ処理へ
                        array_push($errorList['shimeTimeOverErrorList']['list'], $this->createErrorInformationData($target, $hacchuShimeTime));
                        continue;
                    }
                    $this->logger->action('[更新前チェック] :   締時間跨ぎチェック OK');
                }
                if (true) {
                    //通常発注の場合
                    //締済みチェック
                    if ($dao->selectExistShimeFinished($requestData['tenpoCode'], $requestData['hidZenBumonFlag'] === '1', $requestData['bumonCode'],
                        $target['仕入先CD'], $target['配送部門CD'], $target['配送ﾊﾟﾀｰﾝCD'], $target['納品日'], $requestData['createDateTime'])) {
                        $this->logger->action('[更新前チェック] :   締済みチェック NG');
                        //締済データ有り -> エラー配列に情報をセットし、次のループ処理へ
                        array_push($errorList['shimeFinishedErrorList']['list'], $this->createErrorInformationData($target, $hacchuShimeTime));
                        continue;
                    }
                    $this->logger->action('[更新前チェック] :   締済みチェック OK');
                    //他ユーザ更新チェック
                    if ($dao->selectExistUpdatedOther($requestData['tenpoCode'], $requestData['hidZenBumonFlag'] === '1', $requestData['bumonCode'],
                        $target['仕入先CD'], $target['配送部門CD'], $target['配送ﾊﾟﾀｰﾝCD'], $target['納品日'], $requestData['createDateTime'])) {
                        $this->logger->action('[更新前チェック] :   他ユーザ更新チェック NG');
                        //締済データ有り -> エラー配列に情報をセットし、次のループ処理へ
                        array_push($errorList['existUpdateOtherErrorList']['list'], $this->createErrorInformationData($target, $hacchuShimeTime));
                        continue;
                    }
                    $this->logger->action('[更新前チェック] :   他ユーザ更新チェック OK');
                    //チェックOKの場合、H_発注Fへの登録更新処理を行う
                    try {
                        $recordTotal += $dao->updateHacchuF($requestData['tenpoCode'], $requestData['hidZenBumonFlag'] === '1', $requestData['bumonCode'],
                            $target['仕入先CD'], $target['配送部門CD'], $target['配送ﾊﾟﾀｰﾝCD'], $target['納品日'], $requestData['createDateTime'], date(DateTimeUtility::DATE_TIME));
                    } catch (AspitDatabaseException $e) {
                        //エラー配列に情報をセットし、次のループ処理へ
                        array_push($errorList['updateHacchuFErrorList']['list'], $this->createErrorInformationData($target, $hacchuShimeTime));
                        continue;
                    }
                }/* else {
                    即受追加発注の場合【Rev 18.5.15 : 即受追加は対応しない】
                }*/
            }
            //アクションログ出力
            $this->logger->action('[更新処理結果] :   更新処理終了（ ' . $recordTotal . ' 件）');

            //更新成功
            if ($recordTotal === 0) {
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
            //結果返却
            $this->viewBuilder()->setTemplate('update_view05');
            $this->set(compact('resultCode', 'resultMessage', 'recordTotal', 'parameterShortnessFlag', 'errorList', 'requestData'));
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->logger->error('Thf020Controller->update：更新失敗：' . strval($e));
            //結果返却
            $this->viewBuilder()->setTemplate('update_view05');
            $this->set(compact('resultCode', 'resultMessage', 'recordTotal', 'parameterShortnessFlag', 'errorList', 'requestData'));
            return;
        }
    }

    /**
     * お気に入り更新処理。
     *
     * URL:/ASPIT_BASE/food/hacchu/thf020/updateFavorite で呼ばれる。
     */
    public function updateFavorite()
    {
        $this->logger->debug('Thf020Controller->updateFavorite：お気に入り更新処理：' . str_replace("\n", ' ', var_export($this->request->getData(), TRUE)));

        //・変数初期化処理
        $shokuzaiCode = $this->request->getData('shokuzaiCode', '');
        $checked = $this->request->getData('checked', '0') === '1';
        $dao = new Thf020Dao($this);

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Thf020Controller->updateFavorite：[M_発注入力_お気に入り食材]更新');
            $dao->updateFavorite($shokuzaiCode, $checked);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Thf020Controller->updateFavorite：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * 発注締時間の抽出条件の作成処理。
     *
     * @param array $formData
     * @return array  $result
     */
    private function prepareDisplayMeisai(array $formData): array
    {
        //初期化
        $result = [
            'summaryDisplayFlag'                             => '0',
            'hacchuShimeCompleteDisplayFlag'                 => '0',
            'previousWeekJissekiDisplayFlag'                 => '0',
            'previousHacchuDateDisplayFlag'                  => '0',
            'previousHacchuAmountDisplayFlag'                => '0',
            'hacchuCommentDisplayFlag'                       => '0',
            'displayContentTotalKingakuDisplayFlag'          => '0',
            'displayContentHacchuShimeCompleteDisplayFlag'   => '0',
            'displayContentHacchuShimeIncompleteDisplayFlag' => '0',
            'shimeChanceKubun'                               => '0',
            'orderBookSettingDisplayFlag'                    => '0',
            'orderBookSettingKubun'                          => '0',
        ];
        foreach ($this->getColLabelDataList($formData['hidZenBumonFlag'] === '1') as $item) {
            //摘要
            if ($item['項目ID'] === DailyShowItemID::SUMMARY) {
                $result['summaryDisplayFlag'] = '1';
            }
            //発注締済量
            if ($item['項目ID'] === DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT) {
                $result['hacchuShimeCompleteDisplayFlag'] = '1';
            }
            //前週実績
            if ($item['項目ID'] === DailyShowItemID::PREVIOUS_WEEK_AMOUNT) {
                $result['previousWeekJissekiDisplayFlag'] = '1';
            }
            //前回発注日
            if ($item['項目ID'] === DailyShowItemID::PREVIOUS_HACCHU_DATE) {
                $result['previousHacchuDateDisplayFlag'] = '1';
            }
            //前回発注量
            if ($item['項目ID'] === DailyShowItemID::PREVIOUS_AMOUNT) {
                $result['previousHacchuAmountDisplayFlag'] = '1';
            }
        }
        $result['displayContentTotalKingakuDisplayFlag'] = $this->loadSessionCache('合計金額表示内容_合算金額');
        $result['displayContentHacchuShimeCompleteDisplayFlag'] = $this->loadSessionCache('合計金額表示内容_発注締済');
        $result['displayContentHacchuShimeIncompleteDisplayFlag'] = $this->loadSessionCache('合計金額表示内容_未締');
        $result['shimeChanceKubun'] = $this->loadSessionCache('発注入力ﾃﾞｰﾀの締時機');

        //OB設定
        if ($this->loadSessionCache('ｵｰﾀﾞｰﾌﾞｯｸ設定有無') === '0') {
            $result['orderBookSettingDisplayFlag'] = '0';
        } elseif ($this->getAspitSession()->workUserType() === UserType::TENPO &&
            $formData['tenGyoKubunOfHacchuBunrui'] === '0' && $formData['hacchuBunruiOrderBookControlKubun'] === '9') {
            //店舗ログオン かつ 選択発注分類 = 0（店舗発注分類） かつ 選択発注分類のOB制御区分 = 9（制御不可）のとき
            $result['orderBookSettingDisplayFlag'] = '0';
        } else {
            //上記以外の場合はOB設定列を表示する
            switch ($this->loadSessionCache('ｵｰﾀﾞｰﾌﾞｯｸ設定有無')) {
                case 1:
                    //簡易オーダーブック機能を利用する場合
                    if ($formData['hacchuBunruiCode'] === '0' ||
                        $formData['hacchuBunruiCode'] === '99998' || $formData['hacchuBunruiCode'] === '99999') {
                        //画面発注分類が選択無し または 発注分類未登録食材 OR 発注分類全登録食材 -> 追加ボタンを表示
                        $result['orderBookSettingKubun'] = '1';
                    } elseif ($formData['tenGyoKubunOfHacchuBunrui'] === '0') {
                        //画面発注分類がマスタ上の店舗発注分類を選択の場合 -> 削除ボタンを表示
                        $result['orderBookSettingKubun'] = '2';
                    } elseif ($formData['tenGyoKubunOfHacchuBunrui'] === '1') {
                        //画面発注分類がマスタ上の業態発注分類を選択の場合 -> ボタン非表示
                        $result['orderBookSettingKubun'] = '0';
                    }
                    break;
                case 2:
                    //オーダーブック（食材指定）画面をポップアップで表示する場合 -> 設定ボタンを表示
                    $result['orderBookSettingKubun'] = '3';
            }
        }
        if ($result['summaryDisplayFlag'] === '1') {
            //摘要表示の場合、摘要管理マスタ情報を取得
            if (!$this->loadSessionCache('checkSummaryKubun')) {
                return $result;
            }
        }
        //発注コメント【Rev 18.5.15 : 対応しない（常に非表示）】

        return $result;
    }

    /**
     * 発注締時間の抽出条件の作成処理。
     *
     * @param array  $updateTarget 更新対象データ
     * @param string $tenpoCode    店舗CD
     * @param string $hacchuDate   発注想定日
     * @return HacchuShimeTimeCriteria 発注締時間の抽出条件
     */
    private function createHacchuShimeTimeCriteria(array $updateTarget, string $tenpoCode, string $hacchuDate): HacchuShimeTimeCriteria
    {
        $hacchuShimeTimeCriteria = new HacchuShimeTimeCriteria();
        if ($updateTarget['仕入先CD'] > 0) {
            $hacchuShimeTimeCriteria->setDeliveryType(DeliveryType::SHIIRESAKI);
        } else {
            $hacchuShimeTimeCriteria->setDeliveryType(DeliveryType::DELIVERY_BUMON);
        }
        $hacchuShimeTimeCriteria->setTenpoCode($tenpoCode);
        $hacchuShimeTimeCriteria->setDeliveryPatternCode($updateTarget['配送ﾊﾟﾀｰﾝCD']);
        $hacchuShimeTimeCriteria->setHacchuDate($hacchuDate);
        $hacchuShimeTimeCriteria->setShiiresakiCode($updateTarget['仕入先CD']);
        $hacchuShimeTimeCriteria->setEigyoshoCode($updateTarget['営業所CD']);
        $hacchuShimeTimeCriteria->setDeliveryBumonCode($updateTarget['配送部門CD']);
        return $hacchuShimeTimeCriteria;
    }

    /**
     * 更新処理のエラー情報データ生成
     *
     * @param array  $updateTarget 更新対象データ
     * @param string $shimeTime    締時間
     * @return array エラー情報
     */
    private function createErrorInformationData(array $updateTarget, string $shimeTime): array
    {
        return [
            '仕入先名'     => $updateTarget['仕入先名'],
            '配送パターン' => $updateTarget['配送ﾊﾟﾀｰﾝ名称'],
            '納品日'       => $updateTarget['納品日'],
            '締時間'       => $shimeTime,
            '対象件数'     => $updateTarget['件数'],
        ];
    }

    /**
     * 受け取った入力データをもとに、処理対象データリストを生成して返却する
     *
     * @param array $formData
     * @return array $result
     */
    private function createTargetDataList(array $formData): array
    {
        $result = [
            'INSERT対象データリスト'    => [],
            'UPDATE対象データリスト'    => [],
            'DELETE対象データリスト'    => [],
            '行番号-小分け行番号リスト' => [],
        ];

        //処理対象データのセット
        $this->logger->debug('Thf020Controller->createTargetDataList：対象行 ' . (int)$formData['minRowNumber'] . "～" . (int)$formData['maxRowNumber']);
        for ($rowIndex = (int)$formData['minRowNumber']; $rowIndex <= (int)$formData['maxRowNumber']; $rowIndex++) {
            //発注入力済検索では行番号が飛び飛びになるので、行の存在チェック
            if (array_key_exists('meisaiRowNumber_' . $rowIndex, $formData)) {
                for ($bumonIndex = 1; $bumonIndex <= (int)$formData['bumonDataListCount']; $bumonIndex++) {
                    $totalHacchuAmount = 0;
                    for ($addRowIndex = (int)$formData['rowCount_' . $rowIndex]; $addRowIndex > 0; $addRowIndex--) {
                        $id = $rowIndex . '_' . (string)$bumonIndex . '_' . str_pad((string)$addRowIndex, 2, '0', STR_PAD_LEFT);
                        //集計項目の集計（小分け行番号 = 1 のデータにのみ集計値がセットされる）
                        $totalHacchuAmount += (float)($formData['hacchuAmount_' . $id] === '' ? '0' : $formData['hacchuAmount_' . $id]);
                        if (!is_null($formData['hacchuAmount_' . $id])) {
                            $item = [
                                '作成日時'     => $formData['createDateTime'],
                                'AspitID'      => $this->getAspitSession()->aspitId(),
                                '企業CD'       => $this->getAspitSession()->workComCode(),
                                '店舗CD'       => $formData['tenpoCode'],
                                '部門CD'       => $formData['hidZenBumonFlag'] === '1' ? $formData['bumonCode_' . $id] : $formData['bumonCode'],
                                '納品日'       => $formData['nouhinDate_' . $rowIndex],
                                '指定科目CD'   => $formData['hidShiteiKamokuCD'],
                                '企業食材CD'   => $formData['shokuzaiCode_' . $rowIndex],
                                '仕入先CD'     => $formData['shiiresakiCode_' . $rowIndex],
                                '配送部門CD'   => $formData['haisouBumonCode_' . $rowIndex],
                                '配送ﾊﾟﾀｰﾝCD'  => $formData['haisouPatternCode_' . $rowIndex],
                                '使用日'       => $formData['useDate_' . $rowIndex],
                                '小分け行番号' => $addRowIndex,
                                '行番号'       => $rowIndex,
                                '発注量'       => $formData['hacchuAmount_' . $id],
                                '合計発注量'   => $addRowIndex === 1 ? (string)$totalHacchuAmount : '',
                                '更新ﾌﾗｸﾞ'     => $formData['updateFlag_' . $id],
                                '小分け行数'   => '1',   //小分け行数は後の処理で更新する
                            ];
                            if (key_exists('initialExist_' . $rowIndex . '-' . $addRowIndex, $formData)) {
                                if ($item['更新ﾌﾗｸﾞ'] !== '0') {
                                    //更新のときは変更のあったもののみ更新対象
                                    array_push($result['UPDATE対象データリスト'], $item);
                                }
                            } else {
                                if ($item['更新ﾌﾗｸﾞ'] === '2') {
                                    //登録のときは更新ﾌﾗｸﾞ 2 のものは更新ﾌﾗｸﾞ 0 として登録する
                                    $item['更新ﾌﾗｸﾞ'] = '0';
                                }
                                array_push($result['INSERT対象データリスト'], $item);
                            }
                            array_push($result['行番号-小分け行番号リスト'], $rowIndex . '-' . $addRowIndex);
                        }
                    }
                }
            }
        }
        //前回の画面表示時点でワークに存在していて、削除されたものを探して処理対象データに追加
        foreach ($formData as $key => $item) {
            if ($item === 'initialExist') {
                if (!in_array(substr($key, 13), $result['行番号-小分け行番号リスト'])) {
                    $keyArray = explode('-', explode('_', $key)[1]);
                    $item = [
                        '作成日時'     => $formData['createDateTime'],
                        'AspitID'      => $this->getAspitSession()->aspitId(),
                        '企業CD'       => $this->getAspitSession()->workComCode(),
                        '店舗CD'       => $formData['tenpoCode'],
                        '部門CD'       => 0,
                        '納品日'       => $formData['nouhinDate_' . $keyArray[0]],
                        '指定科目CD'   => $formData['hidShiteiKamokuCD'],
                        '企業食材CD'   => $formData['shokuzaiCode_' . $keyArray[0]],
                        '仕入先CD'     => $formData['shiiresakiCode_' . $keyArray[0]],
                        '配送部門CD'   => $formData['haisouBumonCode_' . $keyArray[0]],
                        '配送ﾊﾟﾀｰﾝCD'  => $formData['haisouPatternCode_' . $keyArray[0]],
                        '使用日'       => $formData['useDate_' . $keyArray[0]],
                        '小分け行番号' => $keyArray[1],
                        '行番号'       => $keyArray[0],
                        '発注量'       => 0,
                        '更新ﾌﾗｸﾞ'     => 0,
                    ];
                    array_push($result['DELETE対象データリスト'], $item);
                }
            }
        }

        return $result;
    }

    /**
     * $pagingData->dataの整形（追加行データの挿入と各項目のフォーマット）
     *
     * @param array $formData
     * @param array $pagingItemData        追加行を持たないpagingItem->data
     * @param array $additionalRowDataList 追加行のデータリスト
     * @return array メイン項目、サブ項目、追加行にデータを分類して整形された配列
     */
    private function formatPagingDataByAdditionalRow(array $formData, array $pagingItemData, array $additionalRowDataList): array
    {
        $result = [];
        foreach ($pagingItemData as $rowKey => $rowItem) {
            $result += [$rowKey => []];
            //各項目のフォーマット
            foreach ($rowItem as $cellKey => $cellItem) {
                // null は空白に変換しておく（発注量、検索時発注量はnullと''を区別したいので除く）
                if ($cellKey != DailyShowItemID::HACCHU_AMOUNT && $cellKey !== '検索時発注量') {
                    $cellItem = $this->notEmpty($cellItem) ? $cellItem : '';
                }
                switch ($cellKey) {
                    case DailyShowItemID::SUMMARY:  //摘要（表示する場合のみ表示）
                        if ($formData['summaryDisplayFlag'] === '0') {
                            $cellItem = "notDisplay";
                        }
                        break;
                    case DailyShowItemID::SHOKUZAI_CODE:  //食材CD
                    case DailyShowItemID::HAISOU_PATTERN_CODE:  //配送ﾊﾟﾀｰﾝCD
                    case DailyShowItemID::HACCHU_UNIT_CODE: //発注単位CD
                    case DailyShowItemID::SHIIRESAKI_CODE: //仕入先CD
                    case DailyShowItemID::DAIBUNRUI_CODE: //大分類CD
                    case DailyShowItemID::CHUBUNRUI_CODE: //中分類CD
                    case DailyShowItemID::UNIT_CODE: //単位CD
                    case '業者食材CD':
                    case '配送部門CD':
                    case '営業所CD':
                    case '科目CD':
                    case '発注分類CD': //コードは数値フォーマットしない
                    case DailyShowItemID::TOTAL_HACCHU_AMOUNT: //合計発注量は集計後にフォーマットするので、ここではしない
                        break;
                    case DailyShowItemID::HACCHU_AMOUNT:  //発注量
                    case '検索時発注量':  //（nullは空白表示）
                        if (is_null($cellItem)) {
                            $cellItem = '';
                        } else {
                            $temp = number_format_trim_zero((float)$cellItem, 1);
                            $cellItem = $temp;
                        }
                        break;
                    case DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT:  //発注締済量
                    case DailyShowItemID::PREVIOUS_WEEK_AMOUNT: //前週実績
                    case DailyShowItemID::PREVIOUS_AMOUNT: //前回実績
                    case DailyShowItemID::ZAIKO: //適正在庫（0 は空白表示）
                        $temp = number_format_trim_zero((float)$cellItem, 1);
                        $cellItem = $temp === '0' ? '' : $temp;
                        break;
                    case DailyShowItemID::AUTO_CALCULATE_AMOUNT: //自動計算分（発注方法 or 棚卸数が空白のときは空白表示）
                    case DailyShowItemID::CONST_AMOUNT: //定量数（0 は空白表示） に加えて、入数を考慮して発注単位の数値表示制御
                        //自動計算分は小数表示
                        if ($cellKey == DailyShowItemID::AUTO_CALCULATE_AMOUNT) {
                            $temp = number_format_trim_zero((float)$cellItem, 1);
                        } else {
                            $temp = number_format((float)$cellItem, 0, '.', '');
                        }
                        if (($cellKey == DailyShowItemID::AUTO_CALCULATE_AMOUNT && ($rowItem[DailyShowItemID::TANAOROSHI_NUMBER] === '' || $rowItem[DailyShowItemID::HACCHU_METHOD] === '')) ||
                            ($cellKey == DailyShowItemID::CONST_AMOUNT && $temp === '0')) {
                            $cellItem = '';
                        } else {
                            switch ($rowItem[DailyShowItemID::IRISU]) {
                                case 0:
                                case 1:  //発注単位の数値は表示しない
                                    $cellItem = $temp;
                                    break;
                                default: //発注単位の数値も表示する（自動計算分 !== 0 の場合のみ）
                                    if ($temp !== '0') {
                                        $hacchuUnitAmount = NumberUtility::calculateHasuByDigit(number_format($temp / (float)$rowItem[DailyShowItemID::IRISU], 0, '.', ''), 1, NumberUtility::HASU_SHORI_METHOD_ROUND);
                                        $hacchuUnitAmount = str_replace('.0', '', $hacchuUnitAmount);
                                        $cellItem = $temp . '(' . $hacchuUnitAmount . ')';
                                    }
                            }
                        }
                        break;
                    case DailyShowItemID::HACCHU_POINT: //発注点（発注方法が空白のときは空白表示）
                        $temp = $rowItem[DailyShowItemID::HACCHU_METHOD] === '' ? '' : number_format_trim_zero((float)$cellItem, 1);
                        $cellItem = $temp;
                        break;
                    case DailyShowItemID::TANKA: //小数第2位まで表示
                        if (is_numeric($cellItem)) {
                            $temp = number_format_trim_zero((float)$cellItem, 2);
                            $cellItem = $temp;
                        }
                        break;
                    case DailyShowItemID::IRISU:
                    case DailyShowItemID::HACCHU_TANKA: //小数第4位まで（発注単価の表示は小数第2位だが、計算用に小数第4位まで保持）
                        $temp = number_format_trim_zero((float)$cellItem, 4);
                        $cellItem = $temp;
                        break;
                    default: //値が数値である場合はフォーマット
                        if (is_numeric($cellItem)) {
                            if ($cellKey == DailyShowItemID::KINGAKU) {
                                //カンマ区切り
                                $cellItem = number_format((float)$cellItem, 0);
                            } else {
                                $cellItem = number_format((float)$cellItem, 0, '.', '');
                            }
                        }
                }
                if ($cellItem !== "notDisplay") {
                    $result[$rowKey] += [$cellKey => $cellItem];
                }
            }
            //追加行データのセット
            $result[$rowKey] += ['追加行リスト' => []];
            foreach ($additionalRowDataList as $addKey => $addItem) {
                if ($rowItem[DailyShowItemID::NOUHIN_DATE] === $addItem['納品日']
                    && $rowItem[DailyShowItemID::SHOKUZAI_CODE] === $addItem['企業食材CD']
                    && $rowItem[DailyShowItemID::SHIIRESAKI_CODE] === $addItem['仕入先CD']
                    && $rowItem['配送部門CD'] === $addItem['配送部門CD']
                    && $rowItem[DailyShowItemID::HAISOU_PATTERN_CODE] === $addItem['配送ﾊﾟﾀｰﾝCD']
                    && $rowItem['使用日'] === $addItem['使用日']) {
                    //発注量、検索時発注量をフォーマットして追加行リストに追加
                    if (!is_null($addItem['発注量'])) {
                        $tempHacchu = number_format_trim_zero((float)$addItem['発注量'], 1);
                        $addItem['発注量'] = $tempHacchu;
                    }
                    if (!is_null($addItem['検索時発注量'])) {
                        $tempSearchHacchu = number_format_trim_zero((float)$addItem['検索時発注量'], 1);
                        $addItem['検索時発注量'] = $tempSearchHacchu;
                    }
                    array_push($result[$rowKey]['追加行リスト'], $addItem);
                    if ($formData['hidZenBumonFlag'] !== '1') {
                        //全部門でないとき、合計発注量の集計
                        if (!(is_null($result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT]) || $result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT] === '')
                            || !(is_null($addItem['発注量']) || $addItem['発注量'] === '')) {
                            //発注量か合計発注量のどちらかに値がセットされていれば集計を行う
                            $result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT] =
                                ($result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT] ? (float)$result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT] : 0)
                                + (float)($addItem['発注量'] ? $addItem['発注量'] : 0);
                        }
                    }
                }
            }
            //合計発注量のフォーマット
            if (is_null($result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT]) || $result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT] === '') {
                //集計値が数値でなければ実績が無いので空文字表示
                $result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT] = '';
            } else {
                $result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT] = number_format_trim_zero($result[$rowKey][DailyShowItemID::TOTAL_HACCHU_AMOUNT], 1);
            }
        }
        return $result;
    }

    /**
     * 発注締時間の抽出条件の作成処理。
     *
     * @param array $colLabelDataList 表示項目リスト
     * @return array メイン項目、サブ項目、追加行にデータを分類して整形された配列
     */
    private function formatColLabelDataList(array $colLabelDataList): array
    {
        $result = [
            'メイン項目' => [],
            'サブ項目'   => [],
        ];
        //タブレットのとき、▲ボタン押下で表示するサブ項目をセット（PCのときは空）
        $subColumnList = [
            DailyShowItemID::SUMMARY,               //2:摘要
            DailyShowItemID::SHOKUZAI_CODE,         //3:食材コード
            DailyShowItemID::TOTAL_HACCHU_AMOUNT,   //10:合計発注量
            DailyShowItemID::IRISU,                 //13:入数
            DailyShowItemID::HACCHU_TANKA,          //15:発注単価
            DailyShowItemID::KINGAKU,               //16:金額
            DailyShowItemID::PREVIOUS_WEEK_AMOUNT,  //17:前週実績
            DailyShowItemID::PREVIOUS_HACCHU_DATE,  //18:前回発注日
            DailyShowItemID::PREVIOUS_AMOUNT,       //19:前回実績
            DailyShowItemID::SHIIRESAKI_NAME,       //21:仕入先名
            DailyShowItemID::DAIBUNRUI_NAME,        //23:大分類名
            DailyShowItemID::CHUBUNRUI_NAME,        //25:中分類名
            DailyShowItemID::UNIT,                  //27:単位
            DailyShowItemID::AUTO_CALCULATE_AMOUNT, //28:自動計算分（発注単位）
            DailyShowItemID::TANAOROSHI_NUMBER,     //29:棚卸数
            DailyShowItemID::HACCHU_METHOD,         //30:発注方法
            DailyShowItemID::HACCHU_POINT,          //31:発注点
            DailyShowItemID::ZAIKO,                 //32:適正在庫
            DailyShowItemID::CONST_AMOUNT,          //33:定量数（発注単位）
        ];
        foreach ($colLabelDataList as $item) {
            if ($this->isTablet() &&
                in_array($item['項目ID'], $subColumnList)) {
                //摘要はサブ項目に「摘要入力」として固定表示のため、除外
                if ($item['項目ID'] !== DailyShowItemID::SUMMARY) {
                    array_push($result['サブ項目'], $item);
                }
            } else {
                array_push($result['メイン項目'], $item);
            }
        }
        return $result;
    }

    /**
     * セッションキャッシュから項目リストを取得し、全部門か否かで項目の中身を整形した状態の項目リストを返す
     *
     * @param bool $isZenBumon
     * @return array $result
     */
    private function getColLabelDataList(bool $isZenBumon): array
    {
        $colLabelDataList = $this->loadSessionCache('colLabelDataList');

        $result = [];
        if ($isZenBumon) {
            foreach ($colLabelDataList as $key => $value) {
                if (in_array($value['項目ID'], ['1', '2', '3', '4', '5', '7', '8', '12', '13', '14', '15', '16'])) {
                    $result += [$key => $value];
                }
            }
        } else {
            $result = $colLabelDataList;
        }

        return $result;
    }

    /**
     * 引継ぎ値をセットする
     *
     * @param array     $searchFormData   入力配列
     * @param Thf020Dao $thf020dao
     * @return array $result
     *                                    1番目の要素はエラーメッセージ それ以外は入力と同じ構造
     *
     * @throws AspitNoRecordException  取得レコード無し時
     * @throws AspitException  DBエラー時
     */
    private function setRequestValue(array $searchFormData, Thf020Dao $thf020dao): array
    {
        //引継ぎ値の取得
        $result = $searchFormData;
        //取得しなかった値を初期化するための配列
        $initializeArray = [
            'hidSenimoto_Start'                       => '',
            'hidTenpoMeisho'                          => '',
            'hidBumonCD'                              => '0',
            'hidBumonCDChangedFlg'                    => '0',
            'hidShiiresakiCD'                         => '0',
            'hidHaisoKubun'                           => '0',
            'hidZenBumonFlag'                         => '0',
            'hidBumonMeisho'                          => '',
            'hidHatchuBunruiShubetsu'                 => '0',
            'hidHatchuBunruiCD'                       => '0',
            'hidZenshuJissekiHyojiKubun'              => '0',
            'hidJidoHyojiKubun'                       => '0',
            'hidHyojiJun'                             => '0',
            'hidHatchuSoteibi'                        => '',
            'hidShiteiKamokuCD'                       => '0',
            'hidShiteiKamokuMeisho'                   => '',
            'hidKensakuHyojiKubun_HatchuBunrui'       => '0',
            'hidKensakuHyojiKubun_Shiiresaki'         => '0',
            'hidKensakuHyojiKubun_HaisoPattern'       => '0',
            'hidKensakuHyojiKubun_Daibunrui'          => '0',
            'hidKensakuHyojiKubun_Chubunrui'          => '0',
            'hidKensakuHyojiKubun_ShokuzaiCD'         => '0',
            'hidKensakuHyojiKubun_ShokuzaiMeisho'     => '0',
            'hidWorkCreateDateTime_THF100'            => '',
            'hidAspSessionId'                         => '',
            'hidBackInfo'                             => '',
            'hidTuikaHaisoKubun'                      => '0',
            'shokuzaiCodeFrom'                        => '',
            'shokuzaiCodeTo'                          => '',
            'shokuzaiCodeList'                        => '',
            'shokuzaiCodeMethod'                      => CodeMethod::VALUE,
            'shokuzaiName'                            => '',
            'stringHacchuDate'                        => '',
            'stringNouhinDate'                        => '',
            'hidNohimbi'                              => '',
            'hacchuCriteriaSettingCommandDisplayFlag' => false,
            'hacchuStatusListCommandDisplayFlag'      => false,
            'hacchuAmountSettingKubun'                => '0',
            'hacchuAmountPatternDataList'             => [],
            'hyojijunMeisho'                          => '',
            'shiteiKamokuName'                        => '',
            'useDateYMD'                              => '',
            'useDateSubDay'                           => '1',
            'pageLimit'                               => self::PAGE_LIMIT_DEFAULT,
        ];

        $hacchuDao = new HacchuDao($this);

        if ($this->getAspitSession()->workUserType() === UserType::TENPO && $result['hidSenimoto'] === '') {
            // 店舗ログオン かつ メニューから直接起動 → 通常発注方法データを取得
            $result['hidTenpoCD'] = $this->getWorkBrcCode();
            $defaultHacchuSetting = $hacchuDao->selectDefaultHacchuSetting($result["hidTenpoCD"]);
            $result += [
                'hidTenpoMeisho'                      => $defaultHacchuSetting['店舗名称'],
                'hidBumonCD'                          => $defaultHacchuSetting['既定部門CD'],
                'hidBumonMeisho'                      => '',
                'bumonCodeExistFlag'                  => '0',
                'hidZenBumonFlag'                     => $defaultHacchuSetting['部門別入力区分'],
                'hidHatchuBunruiShubetsu'             => $defaultHacchuSetting['既定発注分類種別'],
                'hidHatchuBunruiCD'                   => $defaultHacchuSetting['既定発注分類'],
                'hidZenshuJissekiHyojiKubun'          => $defaultHacchuSetting['既定前週実績表示区分'],
                'hidJidoHyojiKubun'                   => $defaultHacchuSetting['既定自動表示区分'],
                'hidHyojiJun'                         => $defaultHacchuSetting['既定表示順'],
                'hidKensakuHyojiKubun_HatchuBunrui'   => $defaultHacchuSetting['発注分類表示区分'],
                'hidKensakuHyojiKubun_Shiiresaki'     => $defaultHacchuSetting['仕入先表示区分'],
                'hidKensakuHyojiKubun_HaisoPattern'   => $defaultHacchuSetting['配送ﾊﾟﾀｰﾝ表示区分'],
                'hidKensakuHyojiKubun_Daibunrui'      => $defaultHacchuSetting['食材大分類表示区分'],
                'hidKensakuHyojiKubun_Chubunrui'      => $defaultHacchuSetting['食材中分類表示区分'],
                'hidKensakuHyojiKubun_ShokuzaiCD'     => $defaultHacchuSetting['食材コード表示区分'],
                'hidKensakuHyojiKubun_ShokuzaiMeisho' => $defaultHacchuSetting['食材名称表示区分'],
                'hidShiteiKamokuCD'                   => '0',
            ];
        } elseif ($result['hidSenimoto'] === 'THF100_Circle' || $result['hidSenimoto'] === 'THF100_Input') {
            if ($result['hidBumonCDChangedFlg'] !== '1' && $result['hidSenimoto_Start'] !== 'THF010') {
                // 上記以外で 発注状況一覧の部門セレクトが変更されていない かつ 遷移元のスタートが発注条件設定でない → 通常発注方法データを取得
                $defaultHacchuSetting = $hacchuDao->selectDefaultHacchuSetting($result["hidTenpoCD"]);
                $result += [
                    'hacchuBunruiCodeInitValue_Second' => $defaultHacchuSetting['既定発注分類'],
                ];
            }
        }
        //取得していない値を初期化配列で初期化
        $result += $initializeArray;

        // パラメータチェック（異常時はパラメータ不足エラーとする）
        if (!($this->notEmpty($result['hidTenpoCD']) && is_numeric($result['hidTenpoCD']))) {
            throw new aspitexception('param_error');
        }
        if (!($this->notEmpty($result['hidHyojiJun']))) {
            throw new aspitexception('param_error');
        }

        // 部門チェック
        $url = '';
        if ($result['hidZenBumonFlag'] === '1') {
            if ($this->isSmartphone()) {
                $url = '/food/th_order/thf01p/default.asp?hidBumonCheck=4';
            }
            if ($this->getAspitSession()->workUserType() === UserType::TENPO && $result['hidSenimoto'] === '') {
                $url = '/food/th_order/thf01p/default.asp?hidBumonCheck=5';
            }
        }
        if ($url !== '') {
            $this->redirect(AspitPath::getBaseUrlOfAsp() . $url, 302, true);
        }

        $bumonCheckResult = $thf020dao->checkBumon($result);
        if (!array_shift($bumonCheckResult)) {
            return $result;
        }
        // セットした値で$resultを更新する
        if ($bumonCheckResult['bumonCodeExistFlag'] === '0') {
            $result['bumonCodeExistFlag'] = '0';
            $result['hidBumonCode'] = '0';
            $result['hidBumonMeisho'] = '';
        } else {
            $result['bumonCodeExistFlag'] = '1';
        }

        if ($result['hidShiteiKamokuCD'] !== '0') {
            //指定科目が存在する場合は科目名を取得する
            $result['shiteiKamokuName'] = $thf020dao->getKamokuNameByKamokuCode($result['hidShiteiKamokuCD']);
        }

        // 全部門発注の場合は前週実績の自動表示を行わない
        if ($result['hidZenBumonFlag'] === '1') {
            $result['hidZenshuJissekiHyojiKubun'] = '0';
            $result['hidBumonCD'] = '0';
        }
        // 検索語表示検索条件の有無をセット
        if ($result['hidKensakuHyojiKubun_HatchuBunrui'] === '0' &&
            $result['hidKensakuHyojiKubun_Shiiresaki'] === '0' &&
            $result['hidKensakuHyojiKubun_HaisoPattern'] === '0' &&
            $result['hidKensakuHyojiKubun_Daibunrui'] === '0' &&
            $result['hidKensakuHyojiKubun_Chubunrui'] === '0' &&
            $result['hidKensakuHyojiKubun_ShokuzaiCD'] === '0' &&
            $result['hidKensakuHyojiKubun_ShokuzaiMeisho'] === '0') {
            // 表示検索項目が存在しない
            $result['searchCriteriaDisplayFlag'] = '0';
        } else {
            // 表示検索項目が存在する
            $result['searchCriteriaDisplayFlag'] = '1';
        }
        return $result;
    }

    /**
     * アクションログで出力するパラメータを返す
     *
     * @param string $timing     : アクションログを出力するタイミング
     *                           （画面起動     : 'Start'
     *                           検索開始     : 'SearchStart'
     *                           更新開始     : 'UpdateStart'
     *                           更新対象     : 'UpdateTarget'
     *                           更新チェック : 'UpdateCheck'
     *                           更新終了     : 'UpdateEnd'
     *                           摘要更新開始 : 'SummaryUpdateStart'
     *                           摘要更新終了 : 'SummaryUpdateEnd'）
     * @param array  $formData
     * @return array : アクションログで出力するパラメータ配列
     */
    private function getParameterForActionLog(string $timing, array $formData): array
    {
        $paramList = [];
        switch ($timing) {
            case 'Start':
                $paramList += [
                    '遷移元情報' => $formData['hidSenimoto'],
                    '企業CD'     => $this->getAspitSession()->workComCode(),
                    '店舗CD'     => $formData['hidTenpoCD'],
                    '部門CD'     => $formData['hidBumonCD'],
                    '科目CD'     => $formData['hidShiteiKamokuCD'],
                    '発注想定日' => $formData['hidHatchuSoteibi']
                ];
                break;
            case 'SearchStart':
                $paramList += [
                    '処理モード'     => $formData['isRegistered'] === '1' ? '発注入力済検索モード' : '通常検索モード',
                    '表示件数'       => $formData['pageLimit'],
                    '発注分類'       => $formData['hacchuBunrui'],
                    '仕入先CD'       => $formData['shiiresakiCode'],
                    '配送パターンCD' => $formData['deliveryPatternCode'],
                    '大分類CD'       => $formData['daiBunruiCode'],
                    '中分類CD'       => $formData['chuBunruiCode']
                ];
                switch ($formData['shokuzaiCodeMethod']) {
                    case '1':
                        $paramList += ['検索区分' => '値指定'];
                        break;
                    case '2':
                        $paramList += ['検索区分' => '複数指定'];
                        break;
                    case '3':
                        $paramList += ['検索区分' => '前方一致'];
                        break;
                    default:
                        $paramList += ['検索区分' => '範囲指定'];
                        break;
                }
                $paramList += [
                    '食材CD_From'  => $formData['shokuzaiCodeFrom'],
                    '食材CD_To'    => $formData['shokuzaiCodeTo'],
                    '食材CD_Multi' => $formData['shokuzaiCodeList'],
                    '食材名称'     => $formData['shokuzaiName'],
                ];
                break;
            case 'SummaryUpdateStart':
                $paramList += [
                    '食材CD'         => $formData['shokuzaiCode'],
                    '配送パターンCD' => $formData['haisouPatternCode'],
                ];
                break;
            case 'Transition':
                $paramList += [
                    '遷移先'       => $formData['senisaki'] === 'THF010' ? '発注条件設定' : '発注状況一覧',
                    '未更新データ' => $formData['isModified'] === 'true' ? '有り' : '無し',
                ];
                break;
            default:
                $paramList += $formData;
        }
        return $paramList;
    }

    //↓以下の３つは各画面で個別に実装する事。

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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・発注想定日を基点日とする
            $thf020dao = new Thf020Dao($this);
            $this->baseDate = $thf020dao->selectHacchuSouteiDate();
        }
        return $this->baseDate;
    }
}
