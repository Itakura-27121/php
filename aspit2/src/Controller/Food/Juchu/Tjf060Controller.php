<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu;

//インポート
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Enum\Food\DenpyoKubun;
use App\Common\Enum\Food\DenpyoTypeKubun;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitJuchuController;
use App\Controller\Food\Juchu\Dao\Tjf060Dao;
use App\Controller\Food\Juchu\Item\Tjf060RequestData;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「売上伝票」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/juchu/tjf060/ と対応。
 *
 * @category Controller
 * @version  Rev 19.3.11  No.18_015 軽減税率対応 s-57 新規作成 by 村井
 * @version  Rev 19.5.9   No.18_015 軽減税率対応 s-57 ロジック実装 by 川村
 * @version  Rev 19.9.10  No.18_015 軽減税率対応 s-57 食材選択レイヤのパラメータに"cookiePrefix"追加 by 吉村
 * @version  Rev 20.1.22  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version  Rev 20.8.12  No.156 イートアンド様ホールディングス化に伴う分社化対応（s-1067） by 松尾
 * @version  Rev 22.3.10  No.318 レスポンス向上対応（s-1144） by 松尾
 * @version  Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.12.1  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 吉村
 * @version  Rev 24.3.13  V2A9-1008 伝票の複写登録機能（s-1309）by 川上
 * @version  Rev 24.4.5   V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11339) by 阿部
 * @version  Rev 24.7.19  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 吉村
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 24.11.13 V2A9-1065 取扱開始日前の食材が伝票登録されることを防ぐ改修（s-1199） by 伊藤
 * @version  Rev 25.1.6   V2A9-1081 トーホー様買掛案件の追加対応2次（s-1343） by 川村
 * @version  Rev 25.2.4   V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） by 山下
 * @version  Rev 25.3.4   V2A9-1092 トーホー様買掛案件の追加対応（3次）（s-1353）by メーダーヴィ
 */
class Tjf060Controller extends BaseAspitJuchuController
{
    /** 画面Revision。 */
    const REVISION = '25.3.4b';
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

        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }

    /**
     * リクエストからの伝票区分取得処理。
     *
     * @return string 伝票区分
     */
    private function getDenpyoKubunByRequest(): string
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
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf060/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('「売上伝票」画面初期表示');
        $this->logger->debug('Tjf060Controller->index：検索画面');
        //・画面固有View変数の初期化
        $dao = new Tjf060Dao($this);

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(10004, 0);

            //・変数初期化処理
            $requestData = $this->request->getData() + [
                    'isInitialize' => '1',
                    'denpyoKubun'  => $this->getDenpyoKubunByRequest(),
                    'isChoai'      => $this->isChoai(),
                ];
            $requestMode = new Tjf060RequestData($requestData, $this->getAspitSession());
            $workBrcName = $this->getAspitSession()->workBrcName();

            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'             => $this->getFCMode(),
                'kigyoTenpo'         => $this->getKigyoTenpo(),
                'tenpoKubun'         => $this->getTenpoKubun(),
                'baseDate'           => $this->getBaseDate(),
                'isChoai'            => $this->isChoai(),
                'excludeUnavailable' => '1', //参照不可店舗を省く
                'summaryKubun'       => '0', //集計区分：0:集計科目以外
                'displayGyomuKubun'  => '0', //表示業務区分：0:全てで使用
                'hasShokuzaiZaiko'   => '1', //[M_食材在庫情報_卸]あり仕入先に絞り込む
            ];
            $name = $dao->selectExistMasterList($criteria);
            if ($name !== '') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, $name));
                return;
            }

            //固定値設定リストの取得
            $fixedSettingList = $dao->selectFixedSettingList();

            //発注グループ利用有無/帳合先表示要否/TOHO取引有無の取得
            if ($fixedSettingList['isKigyo']) {
                $existHacchuGroup = false;
                $showChoaiSaki = false;
                $showDenpyoType = false;
            } else {
                $existHacchuGroup = $dao->selectExistHacchuGroup($this->isChoai());
                if ($this->isChoai()) {
                    $showChoaiSaki = false;
                    //帳合モードかつ返品伝票の場合、伝票種別を表示
                    $showDenpyoType = ($requestMode->denpyoKubun() === DenpyoKubun::HENPIN);
                } else {
                    //帳合仕入先と取引がある場合、帳合先名表示要
                    $showChoaiSaki = $dao->selectExistChoaiShokuzai();
                    //TOHO企業と取引のある仕入先の場合のみ、伝票種別を表示
                    $showDenpyoType = $dao->selectExistTohoTradeKigyo();
                }
            }

            //＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝
            // ヘッダデータ（$headerData）と明細データリスト（$meisaiDataList）の初期化
            //＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝＝
            if ($requestMode->isModify()) {
                //●訂正モード
                if (!$requestMode->denpyoNumber()) {
                    //伝票番号が指定されていない
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_UNEXPECTED_ERROR));
                    return;
                }

                // ヘッダデータ取得　（引継情報より）
                $headerData = $dao->selectHeaderDataByRequestMode($requestMode);

                //-- 伝票チェック（HF）
                if ($requestMode->fromTjf040()) {
                    //明細表示から伝票番号押下までに出荷確定されているかどうかチェック
                    if ($headerData['出荷確定ﾌﾗｸﾞ'] === '1') {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', '対象の伝票は出荷確定されています。');
                        return;
                    }
                }

                //取得したヘッダ情報を保持
                $requestMode->setHeaderData($headerData);

                // 明細データ取得　（引継ぎ情報より）
                $meisaiDataList = $dao->selectMeisaiDataByRequestMode($requestMode, $headerData['店舗CD']);

                //-- 伝票チェック（MF）
                $isExist = array_reduce($meisaiDataList, function ($carry, $meisaiData) {
                    if ($meisaiData['追加済行ﾌﾗｸﾞ'] === '1') {
                        $carry = true;
                    }
                    return $carry;
                }, false);
                if (!$isExist) {
                    //伝票データの存在チェック
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', 'マスタに必要なデータが存在しませんでした。');
                    return;
                }

                if (!$headerData['帳合仕入先CD']) {
                    //訂正モードの場合、帳合先無しの伝票ならば帳合先名非表示
                    $showChoaiSaki = false;
                }

            } else {
                //●登録モード
                // ヘッダデータの初期値
                $headerData = $dao->getInitializeHeaderData($requestMode);
                if (!$requestMode->meisaiKeepFlag()) {
                    //明細を保持して新規伝票登録を行う以外の場合
                    // 明細リストの初期値
                    $meisaiDataList = $dao->getDefaultMeisaiData(0);
                } else {
                    //明細を保持して新規伝票登録を行う
                    if ($showChoaiSaki) {
                        //帳合先の引継ぎ
                        $headerData['帳合仕入先CD'] = ($requestMode->choaiSakiCode() ?: '0');
                        $headerData['帳合先名'] = $dao->selectChoaiSakiName($headerData['帳合仕入先CD']);
                    }
                    // 明細データ取得　（引継ぎ情報より）
                    $meisaiDataList = $dao->selectMeisaiDataByRequestMode($requestMode, $headerData['店舗CD']);
                }
            }

            //帳合先モードの場合、受注営業所名称を取得
            if ($this->isChoai()) {
                $juchuEigyosho = $dao->selectJuchuEigyosho($headerData['企業CD'], $headerData['店舗CD'], $headerData['仕入先CD']);
                $headerData['受注営業所名称'] = $juchuEigyosho['juchuEigyoshoName'];
            } else {
                $headerData['受注営業所名称'] = '';
            }

            //直送先名リストの初期化
            $directDeliveryList = [];
            if ($headerData['店舗CD'] > 0) {
                //直送先名リストの取得
                $directDeliveryList = $dao->selectDirectDeliveryList($headerData['企業CD'], $headerData['店舗CD'], $headerData['仕入先CD']);
            }
            //TOHO取引有無の取得
            if ($fixedSettingList['isKigyo']) {
                $isTohoTradeKigyo = false;
            } else {
                //TOHO企業と取引のある仕入先の場合のみ、伝票種別が有効
                $isTohoTradeKigyo = $dao->selectIsTohoTradeKigyo($headerData['企業CD']);
            }

            //変動値設定リストの取得
            $variableSettingList = $dao->selectVariableSettingList($requestMode->kigyoCode(), $requestMode->shiiresakiCode(), $headerData['FC区分'], $requestMode->isModify());

            //科目違い伝票登録否認区分による科目CDの制御
            if (!$requestMode->isModify()) {
                if ($variableSettingList['isDisable_kamokuSelect']) {
                    $headerData['科目CD'] = '0';
                }
            }

            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            // 各指定日用の初期化処理
            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            //・使用日の設定
            if ($variableSettingList['usefulDateUseKubun'] !== '0') {
                if ($headerData['使用日'] === '' && $headerData['企業CD_ｻﾌﾞMF'] === '0') {
                    $usefulDay = $variableSettingList['default_usefulDay'];
                    if ($usefulDay !== '') {
                        //（日）納品日 + 使用日初期値
                        $headerData['使用日'] = date_create($headerData['納品日'])->modify("+$usefulDay day")->format(DateTimeUtility::DATE);
                    }
                }
            }

            //・各指定日の最小年・最大年を取得
            $minYear = date_create('-1 year')->format('Y');
            $maxYear = date_create('+1 year')->format('Y');
            $rangeYearList = [
                'nouhin'     => ['date' => $headerData['納品日']],
                'uriage'     => ['date' => $headerData['売上日']],
                'picking'    => ['date' => $headerData['ﾋﾟｯｷﾝｸﾞ日']],
                'useful'     => ['date' => $headerData['使用日']],
                'returnMoto' => ['date' => ($headerData['返品元年月'] !== '' ? $headerData['返品元年月'] . '/01' : '')],
            ];
            foreach ($rangeYearList as $name => &$rangeYear) {
                if ($name === 'picking' && $rangeYear['date'] === '') {
                    //ﾋﾟｯｷﾝｸﾞ日：空文字の場合、最小年・最大年は売上日と同値
                    $rangeYear['minYear'] = $rangeYearList['uriage']['minYear'];
                    $rangeYear['maxYear'] = $rangeYearList['uriage']['maxYear'];
                } else if ($name === 'useful' && $rangeYear['date'] === '') {
                    //使用日：空文字の場合、最小年・最大年は納品日と同値
                    $rangeYear['minYear'] = $rangeYearList['nouhin']['minYear'];
                    $rangeYear['maxYear'] = $rangeYearList['nouhin']['maxYear'];
                } else if ($name === 'returnMoto' && $rangeYear['date'] === '') {
                    //返品元年月：空文字の場合、最小年・最大年は売上日と同値
                    $rangeYear['minYear'] = $rangeYearList['uriage']['minYear'];
                    $rangeYear['maxYear'] = $rangeYearList['uriage']['maxYear'];
                } else {
                    $rangeYear['minYear'] = date_create($rangeYear['date'])->modify('-1 year')->format('Y');
                    $rangeYear['maxYear'] = date_create($rangeYear['date'])->modify('+1 year')->format('Y');
                }
            }

            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            // 各種判定処理　
            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            $resultMessage = '';
            $editKubun = Tjf060RequestData::EDIT_KUBUN_SUCCESS;
            if ($requestMode->isModify() && !$requestMode->isReturnOrDiffer()) {
                //-- 訂正可否チェック
                if ($variableSettingList['kaikakeShimeDate'] >= $rangeYearList['uriage']['date'] && $headerData['検品ﾌﾗｸﾞ'] === '1') {
                    $kaikakeShimeDate = $variableSettingList['kaikakeShimeDate'];
                    if (substr($kaikakeShimeDate, 8, 2) === '99') {
                        $kaikakeShimeDate = substr($kaikakeShimeDate, 0, 8) . '末日';
                    }
                    $resultMessage = '買掛締済みです。『' . $kaikakeShimeDate . '』以前の' . $fixedSettingList['replaceUriageDate'] . 'の入力および修正はできません。';
                    $editKubun = Tjf060RequestData::EDIT_KUBUN_CONTINUE;

                } else if ($requestMode->fromTjf040() && $variableSettingList['kaikakeShimeDate'] > $rangeYearList['uriage']['date']) {
                    $resultMessage = '既に該当年月の買掛締め処理が行われているため、伝票は訂正できません。';
                    $editKubun = Tjf060RequestData::EDIT_KUBUN_CONTINUE;

                } else if (!$requestMode->fromTjf040() && $headerData['伝票制御区分'] > '1' && $headerData['検品ﾌﾗｸﾞ'] === '1') {
                    $resultMessage = '「伝票制御区分：双方確定後」と設定されているため、既に出荷確定済みの当伝票は訂正できません。';
                    $editKubun = Tjf060RequestData::EDIT_KUBUN_CONTINUE;

                } else if (($headerData['伝票制御区分'] === '2' || $headerData['伝票制御区分'] === '1') && $headerData['発注日'] !== '') {
                    $editKubun = Tjf060RequestData::EDIT_KUBUN_HEADER_ONLY;
                } else if ($headerData['在庫管理制御ﾌﾗｸﾞ'] === '1') {
                    $resultMessage = '在庫管理対象でない業者食材があるため入力および修正はできません。';
                    $editKubun = Tjf060RequestData::EDIT_KUBUN_CONTINUE;
                }

                $deletedList = [];
                foreach ($meisaiDataList as $idx => $row) {
                    if ($row['食材削除ﾌﾗｸﾞ'] === '1') {
                        $deletedList[] = ($idx + 1) . '行目';
                    }
                }
                if ($this->notEmpty($deletedList)) {
                    $resultMessage = '使用できない食材が含まれるため伝票の訂正はできません。（' . implode(',', $deletedList) . '）';
                    $editKubun = Tjf060RequestData::EDIT_KUBUN_ERROR;
                }
                //チェック結果を保持
                $requestMode->setEditKubun($editKubun);

                //-- 違算の表示チェック・・・違算アリ ＆ 検品済 の場合に違算表示、ただし例外アリ
                $isShowIsanInfo = false;
                if ($headerData['違算ﾌﾗｸﾞ'] === '1' && $headerData['検品ﾌﾗｸﾞ'] === '1') {
                    $isShowIsanInfo = true;
                    if (($headerData['伝票制御区分'] === '1' || $headerData['伝票制御区分'] === '2') && $headerData['発注日'] !== '') {
                        $isShowIsanInfo = false;
                    } else if ($headerData['伝票制御区分'] >= '2' && !$requestMode->fromTjf040()) {
                        $isShowIsanInfo = false;
                    }
                }

                //-- 伝票取消ボタン表示制御・・・通常は表示、ただし例外アリ
                $isShowResetDenpyo = true;
                if (($headerData['伝票制御区分'] === '1' || $headerData['伝票制御区分'] === '2') && $headerData['発注日'] !== '') {
                    $isShowResetDenpyo = false;
                } else if ($headerData['検品ﾌﾗｸﾞ'] === '1' && $variableSettingList['kaikakeShimeDate'] >= $headerData['仕入_精算仕入日']) {
                    $isShowResetDenpyo = false;
                }

            } else {
                //新規伝票の場合または訂正モードでの返品・差分伝票登録の場合は判定無しで固定
                $requestMode->setEditKubun(Tjf060RequestData::EDIT_KUBUN_SUCCESS);
                $isShowIsanInfo = false;
                $isShowResetDenpyo = false;
            }

            //発注Noの登録が存在する伝票の場合、出荷明細備考が未入力状態であれば画面表示時に自動で発注Noの値を出荷明細備考テキストボックスにセットする
            if ($requestMode->isEditHeader() && $headerData['発注NO'] <> '') {
                foreach ($meisaiDataList as &$meisaiData) {
                    if (empty($meisaiData['明細備考']) && $meisaiData['伝票明細入力対象区分'] > DenpyoMeisaiInputTargetKubun::NOT_TARGET) {
                        $meisaiData['明細備考'] = $headerData['発注NO'];
                    }
                }
            }

            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            // 後続処理向け
            //＝＝＝＝＝＝＝＝＝＝＝＝＝
            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'tjf060', 'update');
            $this->addJsUrlParameter('URL_PREVIEW', 'tjf060', 'preview');
            $this->addJsUrlParameter('URL_WAIT_PDF', 'tjf060', 'waitPdf');
            $this->addJsUrlParameter('URL_GET_SETTING_LIST', 'tjf060', 'getSettingList');
            $this->addJsUrlParameter('URL_GET_USE_HACCHU_GROUP', 'tjf060', 'getUseHacchuGroup');
            $this->addJsBoolParameter('REQUEST_DATA_IS_MODIFY', $requestMode->isModify());
            $this->addJsStringParameter('REQUEST_DATA_MOTO_PROGRAM_ID', $requestMode->motoProgramId());
            $this->addJsStringParameter('REQUEST_DATA_DENPYO_NUMBER', $requestMode->denpyoNumber());
            $this->addJsStringParameter('REQUEST_DATA_DENPYO_KUBUN', $requestMode->denpyoKubun());
            $this->addJsStringParameter('TEMP_MOTO_PROGRAM_ID', $requestMode->tempMotoProgramId());
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('MIN_YEAR_NOUHIN', $rangeYearList['nouhin']['minYear']);
            $this->addJsNumberParameter('MAX_YEAR_NOUHIN', $rangeYearList['nouhin']['maxYear']);
            $this->addJsNumberParameter('MIN_YEAR_URIAGE', $rangeYearList['uriage']['minYear']);
            $this->addJsNumberParameter('MAX_YEAR_URIAGE', $rangeYearList['uriage']['maxYear']);
            $this->addJsNumberParameter('MIN_YEAR_PICKING', $rangeYearList['picking']['minYear']);
            $this->addJsNumberParameter('MAX_YEAR_PICKING', $rangeYearList['picking']['maxYear']);
            $this->addJsNumberParameter('MIN_YEAR_USEFUL', $rangeYearList['useful']['minYear']);
            $this->addJsNumberParameter('MAX_YEAR_USEFUL', $rangeYearList['useful']['maxYear']);
            $this->addJsNumberParameter('DEFAULT_KIGYO_CODE', $headerData['企業CD']);
            $this->addJsNumberParameter('DEFAULT_SHIIRESAKI_CODE', $headerData['仕入先CD']);
            $this->addJsNumberParameter('DEFAULT_TENPO_CODE', $headerData['店舗CD']);
            $this->addJsNumberParameter('DEFAULT_BUMON_CODE', $headerData['部門CD']);
            $this->addJsNumberParameter('DEFAULT_KAMOKU_CODE', $headerData['科目CD']);
            $this->addJsNumberParameter('DEFAULT_SHIIRESAKI_DELIVERY_PATTERN_CODE', $headerData['配送ﾊﾟﾀｰﾝCD']);
            $this->addJsNumberParameter('DEFAULT_EIGYOSHO_CODE', $headerData['仕入先営業所CD']);
            if ($this->isChoai()) {
                $this->addJsNumberParameter('DEFAULT_JUCHU_SHIIRESAKI_CODE', $headerData['仕入先CD']);
                $this->addJsNumberParameter('DEFAULT_JUCHU_EIGYOSHO_CODE', $headerData['仕入先営業所CD']);
            }
            $this->addJsNumberParameter('EDIT_KUBUN', $editKubun);
            $this->addJsStringParameter('RESULT_MESSAGE_FOR_EDIT_KUBUN', $resultMessage);
            $this->addJsNumberParameter('FC_KUBUN', $variableSettingList['fcKubun']);
            $this->addJsBoolParameter('IS_SHOW_TENPO_COLUMN', !!$variableSettingList['isShowTenpoColumn']);
            $this->addJsBoolParameter('IS_SOFT_MERIT_USEFUL', !!$variableSettingList['isSoftMeritUseful']);
            $this->addJsNumberParameter('USEFUL_DATE_USE_KUBUN', $variableSettingList['usefulDateUseKubun']);
            $this->addJsBoolParameter('IS_DISABLE_KAMOKU_SELECT', !!$variableSettingList['isDisable_kamokuSelect']);
            $this->addJsBoolParameter('IS_SHOW_ISAN_INFO', $isShowIsanInfo);
            $this->addJsBoolParameter('isKigyo', $fixedSettingList['isKigyo']);
            $this->addJsBoolParameter('existHacchuGroup', $existHacchuGroup);
            $this->addJsBoolParameter('showChoaiSaki', $showChoaiSaki);
            $this->addJsBoolParameter('existAllEigyoshoControlFlg', $fixedSettingList['existAllEigyoshoControlFlg']);

            //・画面固有View変数の初期化
            $this->set(compact('requestMode', 'headerData',
                'meisaiDataList',
                'fixedSettingList',
                'variableSettingList',
                'rangeYearList',
                'minYear',
                'maxYear',
                'isShowIsanInfo',
                'isShowResetDenpyo',
                'existHacchuGroup',
                'workBrcName',
                'showChoaiSaki',
                'showDenpyoType',
                'isTohoTradeKigyo',
                'directDeliveryList'));
        } catch (AspitException $e) {
            $this->logger->error('Tjf060Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 設定リスト取得処理。
     *
     * 画面の企業セレクト・仕入先セレクト・店舗セレクト変更時に呼ばれる処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf060/getSettingList で呼ばれる。
     */
    public function getSettingList()
    {
        $this->logger->operation('設定リスト取得処理');
        $this->logger->debug('Tjf060Controller->getSettingList：設定リスト取得処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tjf060Dao($this);
        $requestData = $this->request->getData() + [
                'kigyoCode'      => '0',
                'shiiresakiCode' => '0',
                'tenpoCode'      => '0',
                'isModify'       => '0',
                'isChoai'        => '0'
            ];
        $aspitSession = $this->getAspitSession();
        $variableSettingList = [];
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $requestData['kigyoCode'] = $aspitSession->workComCode();
        } else {
            if (!$requestData['isChoai']) {
                $requestData['shiiresakiCode'] = $aspitSession->workComCode();
            }
        }
        try {
            //引数設定
            $isModify = $requestData['isModify'] === '1';
            $fcKubun = $dao->selectFCKubun($requestData['kigyoCode'], $requestData['tenpoCode']);
            //・変動値設定リストの取得
            $variableSettingList = $dao->selectVariableSettingList($requestData['kigyoCode'], $requestData['shiiresakiCode'], $fcKubun, $isModify);
            if ($aspitSession->workUserType() === UserType::SHIIRE) {
                //TOHO企業と取引のある仕入先の場合のみ、伝票種別が有効
                $variableSettingList['isTohoTradeKigyo'] = $dao->selectIsTohoTradeKigyo($requestData['kigyoCode']);
                //直送先名リストの取得
                $variableSettingList['directDeliveryList'] = $dao->selectDirectDeliveryList($requestData['kigyoCode'], $requestData['tenpoCode'], $requestData['shiiresakiCode']);
            } else {
                $variableSettingList['isTohoTradeKigyo'] = false;
                $variableSettingList['directDeliveryList'] = [];
            }
            if ($requestData['isChoai']) {
                $variableSettingList += $dao->selectJuchuEigyosho($requestData['kigyoCode'], $requestData['tenpoCode'], $requestData['shiiresakiCode']);
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tjf060Controller->getSettingList：設定リスト取得失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'variableSettingList'));
    }

    /**
     * 発注グループ利用判定処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf060/getUseHacchuGroup で呼ばれる。
     */
    public function getUseHacchuGroup()
    {
        $this->logger->operation('発注グループ利用判定処理');
        $this->logger->debug('Tjf060Controller->getUseHacchuGroup：発注グループ利用判定処理' . var_export($this->request->getData(), TRUE));

        //変数の初期化
        $dao = new Tjf060Dao($this);
        $kigyoCode = $this->request->getData('kigyoCode');
        $shiiresakiCode = $this->isChoai() ? $this->request->getData('shiiresakiCode') : $this->getAspitSession()->workComCode();
        $resultCode = CODE_SUCCESSFUL;
        $useHacchuGroup = false;

        try {
            //[M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ]の判定処理
            $useHacchuGroup = $dao->selectUseHacchuGroup($kigyoCode, $shiiresakiCode);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $this->logger->error('Tjf060Controller->getUseHacchuGroup：発注グループ利用判定処理失敗', $e);
        }

        //結果返却
        $this->set(compact('resultCode', 'useHacchuGroup'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf060/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tjf060Controller->update：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData()
            + [
                'isInitialize'      => '0',         //画面の初期表示判定
                'oldTaxRateFlag'    => '0',         //旧税率フラグ
                'isIsanClearing'    => '0',         //違算消込実行フラグ
                'kamokuCheckedFlag' => '0',         //科目チェック済みフラグ
            ];
        $aspitSession = $this->getAspitSession();
        $tjf060RequestData = new Tjf060RequestData($requestData, $aspitSession);
        $dao = new Tjf060Dao($this);
        $resultMessage = '';
        //※Tjf060RequestData->motoDenpyoNumber() は、新規登録でない場合は常に 0 となるので、それとは別に元伝票番号を保持している
        $motoDenpyoNumber = $requestData['hiddenMotoDenpyoNumber'];

        //・更新処理
        try {
            $settingList = $dao->selectFixedSettingList();

            if (!$tjf060RequestData->isModify() && $tjf060RequestData->pickingDate() === '') {
                //新規伝票登録 かつ ピッキング日の指定無しの場合、配送設定情報をもとにピッキング日を求める
                $tjf060RequestData->setPickingDate($dao->getPickingDate($tjf060RequestData));
            }

            //・変動値設定リストの取得／セット
            $fcKubun = $dao->selectFCKubun($tjf060RequestData->kigyoCode(), $tjf060RequestData->tenpoCode());
            $variableSettingList = $dao->selectVariableSettingList($tjf060RequestData->kigyoCode(), $tjf060RequestData->shiiresakiCode(), $fcKubun, $tjf060RequestData->isModify());
            $tjf060RequestData->setVariableSettingList($variableSettingList);

            //食材データチェック（使用可否、科目、単価のチェック）
            $validateResult = $dao->validateShokuzaiData($tjf060RequestData);

            //★↓Rev.20.8.12 イートアンド企業移行対応↓★
            //移行完了後、[MNT_イートアンド移行店舗情報] テーブル削除時に合わせてこのロジックも削除すること。
            if ($validateResult['resultType'] === 'success') {
                $validateResult = $dao->selectExistsCheckForEatAnd($tjf060RequestData);
            }
            //★↑Rev.20.8.12 イートアンド企業移行対応↑★

            //処理続行可能ならば画面入力値チェック
            if ($validateResult['resultType'] === 'success') {
                if ($aspitSession->workUserType() === UserType::HONBU or $settingList['existAllEigyoshoControlFlg']) {
                    $eigyoshoCode = $dao->selectEigyoshoCode($tjf060RequestData);
                } else {
                    $eigyoshoCode = $aspitSession->workBrcCode();
                }
                if ($tjf060RequestData->eigyoshoCode() > -1 && $tjf060RequestData->eigyoshoCode() < 9999) {
                    $eigyoshoCode = $tjf060RequestData->eigyoshoCode();
                }

                //消費税計算処理のための情報登録
                $dao->insertWTaxCalculate($tjf060RequestData, $eigyoshoCode, DenpyoTypeKubun::NYUSHUKKA);
                $dao->insertWTaxCalculate($tjf060RequestData, $eigyoshoCode, DenpyoTypeKubun::URIAGE);
                //消費税計算（ストアド）
                $dao->executePWTaxCalculate($tjf060RequestData->nowDateTime());

                //画面入力値チェック
                $validateResult = $dao->validateInputData($tjf060RequestData, $validateResult);
            }

            //処理続行可能ならば更新処理
            if ($validateResult['resultType'] === 'success') {
                //自動検品区分の取得
                $autoKenpinKubun = $dao->selectAutoKenpinKubun($tjf060RequestData);

                //トランザクション処理
                $this->transaction(function () use ($dao, $tjf060RequestData, $autoKenpinKubun, $motoDenpyoNumber) {
                    if (!$tjf060RequestData->isModify() || $tjf060RequestData->isReturnOrDiffer()) {
                        //伝票登録時(売上・返品・差分)、伝票番号の更新・取得
                        $tjf060RequestData->setDenpyoNumber($dao->updateAndSelectDenpyoNumber($tjf060RequestData));
                        //[W_消費税計算_伝票単位] の伝票番号更新
                        $dao->updateDenpyoNumberForCalculateTax($tjf060RequestData);
                    }
                    //伝票登録/更新処理
                    $dao->executeTransactionSql($tjf060RequestData, $autoKenpinKubun, $motoDenpyoNumber);
                }, $dao->getConnectionNo());

                //更新成功
                if ($tjf060RequestData->fromTjf040() || !$tjf060RequestData->isModify() || $tjf060RequestData->isReturnOrDiffer()) {
                    $resultMessage = "売上伝票を登録しました。" . ($this->isSmartphone() ? "\n" : "") . "【伝票番号：{$tjf060RequestData->denpyoNumber()}】";
                } else {
                    $resultMessage = "売上伝票を更新しました。";
                }
                if ($dao->selectOldTaxRateDenpyo($tjf060RequestData)) {
                    //更新（登録）した伝票の旧税率ﾌﾗｸﾞが 1 かつ 売上日が軽減税率開始日以降であるなら完了メッセージに消費税率を表示
                    $oldTaxRate = (float)$settingList['oldTaxRate'];
                    $resultMessage .= "\n(消費税率 {$oldTaxRate}％)";
                }
            }
            $resultType = $validateResult['resultType'];
            $resultMessage .= $validateResult['resultMessage'];
        } catch (AspitException $e) {
            $resultType = 'error';
            if ($e->getCode() === CODE_COMMAND_ERROR) {
                $resultMessage = getAspitMessage(CODE_COMMAND_ERROR);
            } else {
                $resultMessage = $e->getMessage();
            }
            $this->logger->error('Tjf060Controller->update：更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却（resultTypeの各値については Tjf060Dao->validateShokuzaiData() のコメント参照）
        $denpyoNumber = $tjf060RequestData->denpyoNumber();
        $this->set(compact('resultType', 'resultMessage', 'denpyoNumber'));
    }

    /**
     * 納品明細書出力処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf060/preview で呼ばれる。
     *
     * ※当画面では履歴レイヤ無しで即時帳票出力
     */
    public function preview()
    {
        $this->logger->operation('納品明細書処理');
        $this->logger->debug('Tjf060Controller->preview：納品明細書出力処理' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $requestData = $this->request->getData();
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $requestData['kigyoCode'] = $aspitSession->workComCode();
        } else {
            $requestData['shiiresakiCode'] = $aspitSession->workComCode();
        }
        $dao = new Tjf060Dao($this);
        $operationMonitorHistoryDao = new WZOperationMonitorHistoryDao($this);
        try {
            //売上日と軽減税率開始日を含む月度開始日を比較
            $fixedSettingList = $dao->selectFixedSettingList();
            $variableSettingList = $dao->selectVariableSettingList($requestData['kigyoCode'], $requestData['shiiresakiCode'], $this->getFCMode(), false);
            $reducedTaxRateStartGetsudoDate = $this->getGetsudoDateByDate($fixedSettingList['reducedTaxRateStartDate'], $variableSettingList['shimeDay']);
            $reducedTaxRateStartFlag = $requestData['uriageDate'] >= $reducedTaxRateStartGetsudoDate['from'];

            $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
            //電子帳簿利用ユーザ判定
            $isDenshiChoboUser = $dao->selectDenshiChobo();
            if ($isDenshiChoboUser && $dao->selectExistDenshiChobo($requestData)) {
                //電子帳簿データが存在する場合
                //ワークの削除登録
                $dao->insertWorkForPdfFromDenshiChobo($createDateTime, $requestData, $reducedTaxRateStartFlag);
                if ($reducedTaxRateStartFlag) {
                    //軽減税率開始日以降の場合、伝票別税種別合計情報の取得と更新
                    $dao->updateDenpyoSumInfo($createDateTime);
                }
            } else {
                //ワークの削除登録
                $dao->insertWorkForPdf($createDateTime, $requestData, $reducedTaxRateStartFlag);
                if ($reducedTaxRateStartFlag) {
                    //軽減税率開始日以降の場合、伝票別税種別合計情報の取得と更新
                    $dao->updateDenpyoSumInfo($createDateTime);
                }
                if ($isDenshiChoboUser && $reducedTaxRateStartFlag) {
                    //電子帳簿利用仕入先かつ、軽減税率開始日以降
                    //電子帳簿保存
                    $dao->executePrcDenshiChobo($createDateTime, $requestData);
                }
            }

            //操作監視履歴（開始）
            $operationMonitorHistoryDao->insertForBegin($createDateTime);

            //データ存在チェックと帳票用SQLの取得
            $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTime, $reducedTaxRateStartFlag);
            //伝票発行区分の更新（トランザクション）
            $this->transaction(function () use ($dao, $createDateTime, $reducedTaxRateStartFlag, $isDenshiChoboUser) {
                $dao->updateDenpyoPublishKubun($createDateTime, $reducedTaxRateStartFlag, $isDenshiChoboUser);
            }, $dao->getConnectionNo());

            //帳票出力要求の送信→処理IDの取得
            $result = $this->requestPdf($reducedTaxRateStartFlag ? 'tjr080k.xml' : 'tjr080.xml', $pdfSql);
            //L_プレビューログFの登録（帳票表示用）
            $result['shoriId'] = $dao->insertPreviewLogF($createDateTime, $result['fileName']);
        } catch (AspitException $e) {
            $this->logger->error('Tjf060Controller->preview：帳票出力要求失敗：' . $e);
            $result = [
                'resultCode'    => $e->getCode(),
                'resultMessage' => $e->getMessage(),
                'batchId'       => '',
                'fileName'      => '',
                'shoriId'       => '',
            ];
            //返却形式をJSON指定
            $this->response->withType('json');
            //結果返却
            $this->set($result);
            return;
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $result += ['createDateTime' => $createDateTime];
        $this->set($result);
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf060/wait-pdf で呼ばれる。
     *
     * ※当画面では履歴レイヤ無しで即時帳票出力
     */
    public function waitPdf()
    {
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('Tjf060Controller->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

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
        $this->response->withType('json');
        //結果返却
        $this->set($result);
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・テーマを指定
        if ($this->isSmartphone()) {
            $this->viewTheme = 'Smartphone';
        }
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※[M_店舗仕入先選択]と[M_仕入先営業所設定]を参照([M_企業仕入先]必須)。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI;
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
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
