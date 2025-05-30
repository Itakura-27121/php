<?php
/**
 * Aspit
 *
 * @noinspection PhpIllegalPsrClassPathInspection PSR-0/PSR-4のプロジェクト構造が一致しないという警告を抑止
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu\Item;

//インポート
use App\Common\Enum\Food\DenpyoKubun;
use App\Common\Enum\Food\Juchu\DenpyoShubetsu;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use App\Common\Utility\DateTimeUtility;

/**
 * 売上伝票画面用の画面引継値の管理クラス。
 *
 * @category Item
 * @version  Rev 19.3.11  No.18_015 軽減税率対応 s-57 新規作成 by 村井
 * @version  Rev 19.5.9   No.18_015 軽減税率対応 s-57 ロジック実装 by 川村
 * @version  Rev 23.12.1  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 吉村
 * @version  Rev 24.3.13  V2A9-1008 伝票の複写登録機能（s-1309）by 川上
 * @version  Rev 25.1.6   V2A9-1081 トーホー様買掛案件の追加対応2次（s-1343） by 川村
 */
class Tjf060RequestData
{
    //region 遷移元プログラムの定数
    /** @const string 未出荷一覧(tjf040) */
    const MOTO_PROGRAM_ID_TJF040 = 'tjf040';
    /** @const string 出荷確定一覧(tjf050) */
    const MOTO_PROGRAM_ID_TJF050 = 'tjf050';
    /** @const string 売掛明細照合(guf020) */
    const MOTO_PROGRAM_ID_GUF020 = 'guf020';
    //endregion

    //region フィールド（引継パラメータ）
    /** @var AspitSession セッション情報 */
    private $aspitSession;
    /** @var string 遷移元画面プログラムID */
    private $motoProgramId;
    /** @var bool 訂正モード（false:新規伝票、true:伝票訂正） */
    private $isModify;
    /** @var string 企業CD */
    private $kigyoCode;
    /** @var string 仕入先CD */
    private $shiiresakiCode;
    /** @var string 企業伝票番号 */
    private $denpyoNumber;
    /** @var string 元企業伝票番号 */
    private $motoDenpyoNumber;
    /** @var string ポップアップ判定 */
    private $popup;
    /** @var string 選択日付 */
    private $targetDate;
    /** @var string 遷移元画面プログラムID（保持用） */
    private $tempMotoProgramId;
    /** @var string 納品日 */
    private $nouhinDate;
    /** @var string 売上日 */
    private $uriageDate;
    /** @var string ﾋﾟｯｷﾝｸﾞ日 */
    private $pickingDate;
    /** @var string 使用日 */
    private $usefulDate;
    /** @var string 店舗CD */
    private $tenpoCode;
    /** @var string 部門CD */
    private $bumonCode;
    /** @var string 科目CD */
    private $kamokuCode;
    /** @var string 配送パターンCD */
    private $shiiresakiDeliveryPatternCode;
    /** @var string 営業所CD */
    private $eigyoshoCode;
    /** @var string 受注仕入先CD */
    private $juchuShiiresakiCode;
    /** @var string 受注営業所CD */
    private $juchuEigyoshoCode;
    /** @var string 帳合仕入先CD */
    private $choaiSakiCode;
    /** @var string 伝票種別 */
    private $denpyoType = DenpyoShubetsu::NORMAL;
    /** @var string 直送先名 */
    private $directDelivery;
    /** @var string 伝票区分 */
    private $denpyoKubun;
    /** @var string 支払区分 */
    private $paymentKubun;
    /** @var string 備考 */
    private $headerRemarks;
    /** @var string ｿﾌﾒﾘ利用ﾌﾗｸﾞ */
    private $isSoftMeritUseful;
    /** @var string 使用日利用区分 */
    private $isUseDateUsable;
    /** @var string 小分け入力利用区分 */
    private $kowakeInputUseKubun;
    /** @var string 返品元年月 */
    private $henpinMotoNengetsu;
    /** @var string 旧税率フラグ */
    private $oldTaxRateFlag;
    /** @var string 伝票の更新日付 */
    private $updateDateTime_backup;
    /** @var string 現在日時（インスタンス生成時点） */
    private $nowDateTime;
    /** @var string 売上日ラベル名称 */
    private $uriageDateLabel;
    /** @var string 科目チェック済みフラグ */
    private $kamokuCheckedFlag;
    /** @var string 違算消込済みフラグ */
    private $isIsanClearing;
    /** @var string [S_ﾄｰﾎｰ発注伝票付加情報HF]の登録/更新が必要かどうか */
    private $requireTohoAdditionalInformation;
    /** @var array 明細データリスト */
    private $meisaiDataList;
    /** @var bool 明細ﾃﾞｰﾀ保持フラグ */
    private $meisaiKeepFlag;
    //endregion

    //region 訂正可否判断用
    /** @const string 訂正可 */
    const EDIT_KUBUN_SUCCESS = '0';
    /** @const string 訂正可（ヘッダ部分のみ） */
    const EDIT_KUBUN_HEADER_ONLY = '1';
    /** @const string 訂正不可（差分(返品)伝票登録ボタン表示） */
    const EDIT_KUBUN_CONTINUE = '2';
    /** @const string 訂正不可（差分(返品)伝票登録ボタン非表示） */
    const EDIT_KUBUN_ERROR = '3';
    /** @var bool 訂正可否フラグ */
    private $editKubun;
    //endregion

    //region コンストラクタ
    /**
     * コンストラクタ。
     *
     * @param array        $requestData  遷移元画面からのリクエストデータ
     * @param AspitSession $aspitSession セッション情報
     */
    public function __construct(array $requestData, AspitSession $aspitSession)
    {
        //セッション情報の保持
        $this->aspitSession = $aspitSession;

        if ($requestData['isInitialize']) {
            $this->initializeForIndex($requestData);
        } else {
            $this->initializeForUpdate($requestData);
        }
    }

    /**
     * 初期化処理。
     *
     * ・初期表示時に呼ばれる。
     *
     * @param array $requestData
     */
    private function initializeForIndex(array $requestData): void
    {
        // デフォルト値の設定
        $requestData += [
            'isModify'                      => '0',
            'motoProgramId'                 => '',
            'kigyoCode'                     => '0',
            'shiiresakiCode'                => '0',
            'denpyoNumber'                  => '0',
            'denpyoKubun'                   => DenpyoKubun::STANDARD,
            'motoDenpyoNumber'              => '',
            'targetDate'                    => '',
            'popup'                         => '0',
            'nouhinDate'                    => '',
            'uriageDate'                    => '',
            'pickingDate'                   => '',
            'usefulDate'                    => '',
            'tenpoCode'                     => '0',
            'bumonCode'                     => '0',
            'kamokuCode'                    => '0',
            'shiiresakiDeliveryPatternCode' => '0',
            'paymentKubun'                  => '0',
            'oldTaxRateFlag'                => '0',
            'tempMotoProgramId'             => '',
            'eigyoshoCode'                  => '-1',
            'juchuShiiresakiCode'           => '0',
            'juchuEigyoshoCode'             => '-1',
            'choaiSakiCode'                 => '0',
            'denpyoType'                    => DenpyoShubetsu::NORMAL,
            'directDelivery'                => '',
            'meisaiKeepFlag'                => '0',
        ];
        $aspitSession = $this->aspitSession;
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $requestData['kigyoCode'] = $aspitSession->workComCode();
        } else {
            $requestData['shiiresakiCode'] = $aspitSession->workComCode();
            if ($requestData['eigyoshoCode'] === '-1') {
                $requestData['eigyoshoCode'] = $aspitSession->workBrcCode();
            }
        }
        $this->isModify = $requestData['isModify'] === '1';
        $this->motoProgramId = $requestData['motoProgramId'];
        $this->kigyoCode = $requestData['kigyoCode'];
        $this->shiiresakiCode = $requestData['shiiresakiCode'];
        $this->denpyoKubun = $requestData['denpyoKubun'];
        $this->denpyoNumber = $requestData['denpyoNumber'];
        $this->motoDenpyoNumber = $requestData['motoDenpyoNumber'] === '' ? '0' : $requestData['motoDenpyoNumber'];
        $this->targetDate = $requestData['targetDate'] ?: date_create('today')->format(DateTimeUtility::DATE);
        $this->popup = $requestData['popup'];
        $this->nouhinDate = $requestData['nouhinDate'] ?: $this->targetDate();
        $this->uriageDate = $requestData['uriageDate'] ?: $this->targetDate();
        $this->pickingDate = $requestData['pickingDate'];
        $this->usefulDate = $requestData['usefulDate'];
        $this->tenpoCode = $requestData['tenpoCode'];
        $this->bumonCode = $requestData['bumonCode'];
        $this->kamokuCode = $requestData['kamokuCode'];
        $this->shiiresakiDeliveryPatternCode = max($requestData['shiiresakiDeliveryPatternCode'], '0');
        $this->eigyoshoCode = $requestData['eigyoshoCode'];
        $this->juchuShiiresakiCode = $requestData['juchuShiiresakiCode'];
        $this->juchuEigyoshoCode = $requestData['juchuEigyoshoCode'];
        $this->choaiSakiCode = $requestData['choaiSakiCode'];
        $this->denpyoType = $requestData['denpyoType'];
        $this->directDelivery = $requestData['directDelivery'];
        $this->paymentKubun = $requestData['paymentKubun'];
        $this->oldTaxRateFlag = $requestData['oldTaxRateFlag'];
        $this->tempMotoProgramId = $requestData['tempMotoProgramId'] ?: $this->motoProgramId();
        $this->meisaiKeepFlag = $requestData['meisaiKeepFlag'] === '1';
    }

    /**
     * 初期化処理。
     *
     * ・更新時に呼ばれる。
     *
     * @param array $requestData
     * @noinspection PhpUnnecessaryCurlyVarSyntaxInspection 波括弧が不要な個所があるが、警告を抑止
     */
    private function initializeForUpdate(array $requestData)
    {
        // デフォルト値の設定
        $requestData += [
            'isModify'                      => '0',
            'motoProgramId'                 => '',
            'kigyo'                         => '0',
            'shiiresaki'                    => '',
            'denpyoNumber'                  => '0',
            'denpyoKubun'                   => DenpyoKubun::STANDARD,
            'motoDenpyoNumber'              => '',
            'returnMotoYM'                  => '',
            'tenpo'                         => '0',
            'bumon'                         => '0',
            'kamoku'                        => '0',
            'shiiresakiDeliveryPatternCode' => '0',
            'targetDate'                    => '',
            'nouhinDate'                    => '',
            'uriageDate'                    => '',
            'pickingDate'                   => '',
            'usefulDate'                    => '',
            'eigyosho'                      => '-1',
            'juchuShiiresaki'               => '0',
            'juchuEigyosho'                 => '-1',
            'choaiSakiCode'                 => '0',
            'denpyoType'                    => DenpyoShubetsu::NORMAL,
            'directDeliveryList'            => '',
            'directDelivery'                => '',
            'popup'                         => '0',
            'meisaiKeepFlag'                => '0',
        ];
        if ($this->aspitSession->workUserType() === UserType::HONBU) {
            $requestData['kigyo'] = $this->aspitSession->workComCode();
        } else {
            $requestData['shiiresaki'] = $this->aspitSession->workComCode();
        }
        $this->isModify = $requestData['isModify'] === '1';
        $this->motoProgramId = $requestData['motoProgramId'];
        $this->kigyoCode = $requestData['kigyo'];
        $this->shiiresakiCode = $requestData['shiiresaki'];
        $this->denpyoKubun = $requestData['denpyoKubun'];
        $this->denpyoNumber = $requestData['denpyoNumber'];
        $this->motoDenpyoNumber = $requestData['motoDenpyoNumber'] === '' ? '0' : $requestData['motoDenpyoNumber'];
        $this->targetDate = $requestData['targetDate'] ?: date_create('today')->format(DateTimeUtility::DATE);
        $this->popup = $requestData['popup'];
        $this->nouhinDate = $requestData['nouhinDate'] ?: $this->targetDate();
        $this->uriageDate = $requestData['uriageDate'] ?: $this->targetDate();
        $this->pickingDate = $requestData['pickingDate'];
        $this->usefulDate = $requestData['usefulDate'];
        $this->tenpoCode = $requestData['tenpo'];
        $this->bumonCode = $requestData['bumon'];
        $this->kamokuCode = $requestData['kamoku'];
        $this->shiiresakiDeliveryPatternCode = $requestData['shiiresakiDeliveryPattern'];
        $this->eigyoshoCode = $requestData['eigyosho'];
        $this->juchuShiiresakiCode = $requestData['juchuShiiresaki'];
        $this->juchuEigyoshoCode = $requestData['juchuEigyosho'];
        $this->choaiSakiCode = $requestData['choaiSakiCode'];
        $this->denpyoType = $requestData['denpyoType'];
        $this->directDelivery = $requestData['directDeliveryList'] ?: $requestData['directDelivery'];
        $this->paymentKubun = $requestData['paymentKubun'];
        $this->headerRemarks = $requestData['header_remarks'];
        $this->henpinMotoNengetsu = $requestData['returnMotoYM'];
        $this->oldTaxRateFlag = $requestData['oldTaxRateFlag'];
        $this->updateDateTime_backup = $requestData['updateDateTime_backup'];
        $this->nowDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        $this->uriageDateLabel = $requestData['uriageDateLabel'];
        $this->kamokuCheckedFlag = $requestData['kamokuCheckedFlag'];
        $this->isIsanClearing = $requestData['isIsanClearing'];
        $this->requireTohoAdditionalInformation = $requestData['requireTohoAdditionalInformation'];
        $this->meisaiKeepFlag = $requestData['meisaiKeepFlag'] === '1';

        //明細データのセット（不足分は後ほどDBから取得して setMeisaiDataList() でセット）
        $meisaiDataList = [];
        $rowNumber = 0;
        for ($idx = 1; $idx <= 6; $idx++) {
            if (key_exists("gyoshaShokuzaiCode_{$idx}", $requestData) && ($requestData["gyoshaShokuzaiCode_{$idx}"] || $requestData["gyoshaShokuzaiCode_{$idx}"] === '0')) {
                $rowNumber++;
                //データを受け取っていれば値をセット
                $meisaiDataList[$rowNumber]['gyoshaShokuzaiCode'] = $requestData["gyoshaShokuzaiCode_{$idx}"];
                $meisaiDataList[$rowNumber]['gyoshaShokuzaiName'] = $requestData["gyoshaShokuzaiName_{$idx}"];
                $meisaiDataList[$rowNumber]['shukkaAmount'] = str_replace(',', '', $requestData["shukkaAmount_{$idx}"]);
                $meisaiDataList[$rowNumber]['honbuTanka'] = str_replace(',', '', $requestData["textHonbuTanka_{$idx}"]);
                $meisaiDataList[$rowNumber]['tenpoTanka'] = str_replace(',', '', $requestData["textTenpoTanka_{$idx}"]);
                $meisaiDataList[$rowNumber]['meisaiRemarks'] = $requestData["meisai_remarks_{$idx}"];
                $meisaiDataList[$rowNumber]['conductDate'] = $requestData["conductDate_{$idx}"];
                $meisaiDataList[$rowNumber]['foodTypeName'] = $requestData["foodTypeName_{$idx}"];
                $meisaiDataList[$rowNumber]['provideTime'] = $requestData["provideTime_{$idx}"];
                $meisaiDataList[$rowNumber]['cookingName'] = $requestData["cookingName_{$idx}"];
                $meisaiDataList[$rowNumber]['taxKubun'] = $requestData["taxKubun_{$idx}"];
                $meisaiDataList[$rowNumber]['taxRateKubun'] = $requestData["taxRateKubun_{$idx}"];
            }
        }
        $this->meisaiDataList = $meisaiDataList;
    }
    //endregion

    //region データ参照用メソッド
    /**
     * 遷移元画面プログラムID を返却する。
     *
     * @return string 遷移元画面プログラムID
     */
    public function motoProgramId(): string
    {
        return $this->motoProgramId;
    }

    /**
     * 訂正モード を返却する。
     *
     * @return bool 訂正モード（false:新規伝票、true:伝票訂正）
     *              ※伝票訂正画面から差分・返品伝票登録画面に遷移した場合は、伝票登録でも True になる
     */
    public function isModify(): bool
    {
        return $this->isModify;
    }

    /**
     * 企業CD を返却する。
     *
     * @return string 企業CD
     */
    public function kigyoCode(): string
    {
        return $this->kigyoCode;
    }

    /**
     * 仕入先CD を返却する。
     *
     * @return string 仕入先CD
     * @noinspection PhpMissingReturnTypeInspection 互換性維持のため警告抑止
     */
    public function shiiresakiCode()
    {
        if ($this->juchuShiiresakiCode) {
            //受注仕入先がある＝帳合仕入先ユーザ・・・の場合、受注仕入先CDを仕入先CDとして扱う
            return $this->juchuShiiresakiCode;
        }
        return $this->shiiresakiCode;
    }

    /**
     * 営業所CD を返却する。
     *
     * @return string 営業所CD
     */
    public function eigyoshoCode(): string
    {
        if ($this->juchuShiiresakiCode) {
            //受注仕入先がある＝帳合仕入先ユーザ・・・の場合、受注営業所CDを営業所CDとして扱う
            return $this->juchuEigyoshoCode;
        }
        return $this->eigyoshoCode;
    }

    /**
     * 企業伝票番号 を返却する。
     *
     * @return string 企業伝票番号
     */
    public function denpyoNumber(): string
    {
        return $this->denpyoNumber;
    }

    /**
     * 元企業伝票番号 を返却する。
     *
     * @return string 元企業伝票番号
     */
    public function motoDenpyoNumber(): string
    {
        return $this->motoDenpyoNumber;
    }

    /**
     * ポップアップ判定 を返却する。
     *
     * @return string ポップアップ判定
     */
    public function popup(): string
    {
        return $this->popup;
    }

    /**
     * 選択日付 を返却する。
     *
     * @return string 選択日付
     */
    public function targetDate(): string
    {
        return $this->targetDate;
    }

    /**
     * 遷移元画面プログラムID（保持用） を返却する。
     *
     * @return string 遷移元画面プログラムID（保持用）
     */
    public function tempMotoProgramId(): string
    {
        return $this->tempMotoProgramId;
    }

    /**
     * 選択納品日 を返却する。
     *
     * @return string 選択納品日
     */
    public function nouhinDate(): string
    {
        return $this->nouhinDate;
    }

    /**
     * 選択売上日 を返却する。
     *
     * @return string 選択売上日
     */
    public function uriageDate(): string
    {
        return $this->uriageDate;
    }

    /**
     * 選択ﾋﾟｯｷﾝｸﾞ日 を返却する。
     *
     * @return string 選択ﾋﾟｯｷﾝｸﾞ日
     */
    public function pickingDate(): string
    {
        return $this->pickingDate;
    }

    /**
     * 選択使用日 を返却する。
     *
     * @return string 選択使用日
     */
    public function usefulDate(): string
    {
        return $this->usefulDate;
    }

    /**
     * 選択店舗CD を返却する。
     *
     * @return string 選択店舗CD
     */
    public function tenpoCode(): string
    {
        return $this->tenpoCode;
    }

    /**
     * 選択部門CD を返却する。
     *
     * @return string 選択部門CD
     */
    public function bumonCode(): string
    {
        return $this->bumonCode;
    }

    /**
     * 選択科目CD を返却する。
     *
     * @return string 選択科目CD
     */
    public function kamokuCode(): string
    {
        return $this->kamokuCode;
    }

    /**
     * 選択配送ﾊﾟﾀｰﾝCD を返却する。
     *
     * @return string 選択配送ﾊﾟﾀｰﾝCD
     */
    public function shiiresakiDeliveryPatternCode(): string
    {
        return $this->shiiresakiDeliveryPatternCode;
    }

    /**
     * 帳合仕入先CD を返却する。
     *
     * @return string 帳合仕入先CD
     */
    public function choaiSakiCode(): string
    {
        if ($this->juchuShiiresakiCode) {
            //受注仕入先がある＝帳合仕入先ユーザ・・・の場合、帳合仕入先CDはworkComCode
            return $this->aspitSession->workComCode();
        }
        return $this->choaiSakiCode;
    }

    /**
     * 伝票種別 を返却する。
     *
     * @return string 伝票種別
     */
    public function denpyoType(): string
    {
        return $this->denpyoType;
    }

    /**
     * 直送先名 を返却する。
     *
     * @return string 直送先名
     */
    public function directDelivery(): string
    {
        return $this->directDelivery;
    }

    /**
     * 伝票区分 を返却する。
     *
     * @return string 伝票区分
     */
    public function denpyoKubun(): string
    {
        return $this->denpyoKubun;
    }

    /**
     * 支払区分 を返却する。
     *
     * @return string 支払区分
     */
    public function paymentKubun(): string
    {
        return $this->paymentKubun;
    }

    /**
     * 備考 を返却する。
     *
     * @return string 備考
     */
    public function headerRemarks(): string
    {
        return $this->headerRemarks;
    }

    /**
     * ｿﾌﾒﾘ使用ﾌﾗｸﾞ を返却する。
     *
     * @return string ｿﾌﾒﾘ使用ﾌﾗｸﾞ
     */
    public function softMeritUseFlag(): string
    {
        return $this->isSoftMeritUseful;
    }

    /**
     * 使用日利用区分 を返却する。
     *
     * @return string 使用日利用区分
     */
    public function useDateUseKubun(): string
    {
        return $this->isUseDateUsable;
    }

    /**
     * 小分け入力利用区分 を返却する。
     *
     * @return string 小分け入力利用区分
     */
    public function kowakeInputUseKubun(): string
    {
        return $this->kowakeInputUseKubun;
    }

    /**
     * 返品元年月 を返却する。
     *
     * @return string 返品元年月
     */
    public function henpinMotoNengetsu(): string
    {
        return $this->henpinMotoNengetsu;
    }

    /**
     * 旧税率フラグ を返却する。
     *
     * @return string 旧税率フラグ
     */
    public function oldTaxRateFlag(): string
    {
        return $this->oldTaxRateFlag;
    }

    /**
     * 伝票の更新日付 を返却する。
     *
     * @return string 更新日付
     */
    public function updateDateTime_backup(): string
    {
        return $this->updateDateTime_backup;
    }

    /**
     * 現在日時 を返却する。
     *
     * @return string 現在日時
     */
    public function nowDateTime(): string
    {
        return $this->nowDateTime;
    }

    /**
     * 売上ラベル名称 を返却する。
     *
     * @return string 売上日ラベル名称
     */
    public function uriageDateLabel(): string
    {
        return $this->uriageDateLabel;
    }

    /**
     * 科目チェック済みかどうか。
     *
     * @return bool 科目チェック済みのときTrue
     */
    public function isKamokuChecked(): bool
    {
        return $this->kamokuCheckedFlag === '1';
    }

    /**
     * 違算消込済みかどうか。
     *
     * @return bool 違算消込済みのときTrue
     */
    public function isIsanClearing(): bool
    {
        return $this->isIsanClearing === '1';
    }

    /**
     * 返品伝票登録かどうか。
     *
     * @return bool 返品伝票登録の場合True
     */
    public function isHenpinDenpyo(): bool
    {
        return $this->denpyoKubun() === DenpyoKubun::HENPIN;
    }

    /**
     * [S_ﾄｰﾎｰ発注伝票付加情報HF]の登録/更新が必要かどうか
     *
     * ※帳合仕入先ユーザか、帳合食材がある仕入先か、TOHO企業と取引のある仕入先の場合true
     *
     * @return bool [S_ﾄｰﾎｰ発注伝票付加情報HF]の登録/更新が必要の場合true
     */
    public function requireTohoAdditionalInformation(): bool
    {
        return boolval($this->requireTohoAdditionalInformation);
    }

    /**
     * 明細データリスト を返却する。
     *
     * @return array 明細データリスト
     */
    public function meisaiDataList(): array
    {
        return $this->meisaiDataList;
    }

    //endregion

    //region 表示制御用メソッド
    /**
     * TJF040（未出荷一覧）からの遷移かどうか を返却する。
     */
    public function fromTjf040(): bool
    {
        return $this->motoProgramId() === self::MOTO_PROGRAM_ID_TJF040;
    }

    /**
     * 差分伝票登録画面かどうか を返却する。
     *
     * @return bool （true：差分伝票登録、false：それ以外）
     */
    public function isRegisterDefferDenpyo(): bool
    {
        return !$this->isHenpinDenpyo() && $this->isReturnOrDiffer();
    }

    /**
     * 訂正モードでの返品・差分伝票登録かどうか を返却する。
     *
     * @return bool true:訂正モードでの返品・差分伝票登録、false:それ以外
     */
    public function isReturnOrDiffer(): bool
    {
        return $this->motoDenpyoNumber() <> '0';
    }

    /**
     * 画面のタイトル を返却する。
     *
     * @return string タイトル
     */
    public function mainTitle(): string
    {
        $mode = '登録';
        if ($this->isRegisterDefferDenpyo()) {
            //差分伝票登録の場合、固定文言
            $kubun = '差分';
        } else {
            if (!$this->isReturnOrDiffer()) {
                if ($this->isModify()) {
                    $mode = '訂正';
                }
            }
            if (!$this->isHenpinDenpyo()) {
                $kubun = '売上';
            } else {
                $kubun = '返品';
            }
        }
        return '伝票' . $mode . '（' . $kubun . '伝票）';
    }

    /**
     * 画面のタイトルのクラス を返却する
     *
     * @return string 画面のタイトルのクラス
     */
    public function getTitleClass(): string
    {
        switch (true) {
            case $this->isRegisterDefferDenpyo():
            case !$this->isHenpinDenpyo():
                return '';
            default:
                return 'title-henpin-denpyo';
        }
    }

    /**
     * 指定画面への戻るボタン表示判定 を返却する。
     *
     * @param string $programId プログラムID
     * @return bool (true：表示、false：非表示)
     */
    public function isReturnMotoProgramId(string $programId): bool
    {
        if ($this->motoProgramId() === $programId) {
            // 指定画面から遷移している場合
            if (!$this->isReturnOrDiffer()) {
                // 訂正モードでの差分・返品伝票の登録画面でない場合
                if (!$this->isModify()) {
                    // 訂正モードでない場合
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * 設定状況確認ボタンの表示判定 を返却する。
     *
     * ・タイトル：伝票訂正の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandOpenTmfk20(): bool
    {
        return $this->isModify() && !$this->isReturnOrDiffer() && $this->aspitSession->isPc();
    }

    /**
     * 未出荷一覧ボタンの表示判定 を返却する。
     *
     * ・Tjf040(未出荷一覧)から遷移した場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTjf040(): bool
    {
        return $this->isReturnMotoProgramId(self::MOTO_PROGRAM_ID_TJF040);
    }

    /**
     * 出荷伝票一覧ボタンの表示判定 を返却する。
     *
     * ・メニュー画面から遷移した場合表示する。
     * ・Tjf050(出荷確定一覧)から遷移した場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTjf050(): bool
    {
        return $this->isReturnMotoProgramId(self::MOTO_PROGRAM_ID_TJF050) || $this->motoProgramId() === '';
    }

    /**
     * 差分伝票登録ボタンの表示判定 を返却する。
     *
     * ・タイトル：伝票訂正の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     * @noinspection PhpStrictComparisonWithOperandsOfDifferentTypesInspection 互換性維持のため警告抑止
     */
    public function showCommandGotoTjf060_DifferDenpyo(): bool
    {
        return $this->isModify() && !$this->isReturnOrDiffer() && $this->denpyoType() !== DenpyoShubetsu::REBATE && $this->editKubun() !== self::EDIT_KUBUN_ERROR;
    }

    /**
     * 返品伝票登録ボタンの表示判定 を返却する。
     *
     * ・タイトル：伝票訂正の場合表示する。
     * ・売上伝票登録の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     * @noinspection PhpStrictComparisonWithOperandsOfDifferentTypesInspection 互換性維持のため警告抑止
     */
    public function showCommandGotoTjf060_HenpinDenpyo(): bool
    {
        return !$this->isReturnOrDiffer() && ($this->isModify() || !$this->isHenpinDenpyo()) && $this->editKubun() !== self::EDIT_KUBUN_ERROR;
    }

    /**
     * 返品伝票登録ボタンの表示判定 を返却する。（スマホ：登録時）
     *
     * ・タイトル：伝票訂正の場合表示する。
     * ・売上伝票登録の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTjf060_HenpinDenpyoForRegisterIsSmartphone(): bool
    {
        return !$this->isReturnOrDiffer() && !$this->isModify() && !$this->isHenpinDenpyo();
    }

    /**
     * 返品伝票登録ボタンの表示判定 を返却する。（スマホ：訂正時）
     *
     * ・タイトル：伝票訂正の場合表示する。
     * ・売上伝票登録の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     * @noinspection PhpStrictComparisonWithOperandsOfDifferentTypesInspection 互換性維持のため警告抑止
     */
    public function showCommandGotoTjf060_HenpinDenpyoForModifyIsSmartphone(): bool
    {
        return !$this->isReturnOrDiffer() && $this->isModify() && $this->editKubun() !== self::EDIT_KUBUN_ERROR;
    }

    /**
     * 売上伝票登録ボタンの表示判定 を返却する。
     *
     * ・新規返品伝票登録の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTjf060_UriageDenpyo(): bool
    {
        return !$this->isModify() && $this->isHenpinDenpyo();
    }

    /**
     * 一覧に戻るボタンの表示判定 を返却する。
     *
     * ・Tjf040、Tjf050から新規登録画面として遷移した場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showActionGoBack(): bool
    {
        return !$this->isModify() && ($this->tempMotoProgramId() === self::MOTO_PROGRAM_ID_TJF040 || $this->tempMotoProgramId() === self::MOTO_PROGRAM_ID_TJF050);
    }

    /**
     * 明細：出荷数量(受注単位)の表示判定 を返却する。
     *
     * ・確定不可の場合非表示にする。
     * ・登録モードまたは入数が1以外の食材が存在する場合表示する。
     *
     * @param array $meisaiDataList 明細リスト
     * @return bool 表示する場合true
     */
    public function showShukkaAmountJuchuUnit(array $meisaiDataList): bool
    {
        if (!$this->isEditHeader()) {
            return false;
        }
        if (!$this->isModify()) {
            return true;
        }
        foreach ($meisaiDataList as $meisaiData) {
            if ($meisaiData['追加済行ﾌﾗｸﾞ'] && $meisaiData['発注入数'] != 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * 明細：摘要名称の表示判定 を返却する。
     *
     * ・訂正モードかつ、ソフメリ使用 or 備考区分 in (1,3)　の場合表示する。
     *
     * @param array $settingList マスタ設定値のリスト
     * @param bool  $isModify    訂正モード時true
     * @return bool 表示する場合true
     */
    public static function isShowSummaryName(array $settingList, bool $isModify): bool
    {
        if ($isModify) {
            if ($settingList['isSoftMeritUseful']) {
                //表示
                return true;
            }
            switch ($settingList['summaryUseKubun']) {
                case '1':
                case '3':   //表示
                    return true;
                default:
                    break;
            }
        }
        //非表示
        return false;
    }

    /**
     * 明細：摘要文言の表示判定 を返却する。
     *
     * ・訂正モードかつ、ソフメリ使用 or 備考区分 in (2,3)　の場合表示する。
     *
     * @param array $settingList マスタ設定値のリスト
     * @param bool  $isModify    訂正モード時true
     * @return bool 表示する場合true
     */
    public static function isShowSummaryText(array $settingList, bool $isModify): bool
    {
        if ($isModify) {
            if ($settingList['isSoftMeritUseful']) {
                //表示
                return true;
            }
            switch ($settingList['summaryUseKubun']) {
                case '2':
                case '3':   //表示
                    return true;
                default:
                    break;
            }
        }
        //非表示
        return false;
    }

    /**
     * 売価項目の小数部２桁のフォーマット処理。
     *
     * @param mixed $baika 売価項目
     * @return mixed フォーマット後の売価項目
     */
    public static function formatBaika($baika)
    {
        return $baika ? number_format(($baika - 0), 2) : $baika;
    }

    /**
     * 年月日の「Y年m月d日（W）」のフォーマット処理。
     *
     * ・変更不可時のラベル表示用。
     *
     * @param string $date 年月日
     * @return string フォーマット後の年月日
     */
    public static function formatDate(string $date): string
    {
        if (!$date) {
            return '';
        }
        $xDate = date_create($date);
        return $xDate->format(DateTimeUtility::DATE_JP) . '(' . DateTimeUtility::getWeekdayAbbr($xDate) . ')';
    }
    //endregion

    //region 訂正可否の参照用メソッド
    /**
     * 訂正可否区分 を返却する。
     *
     * @noinspection PhpMissingReturnTypeInspection 互換性維持のため警告抑止
     */
    public function editKubun()
    {
        return $this->editKubun;
    }

    /**
     * 明細部が編集可能である場合True を返却する。
     *
     * @return bool 訂正可の場合True
     * @noinspection PhpStrictComparisonWithOperandsOfDifferentTypesInspection 互換性維持のため警告抑止
     */
    public function isEditMeisai(): bool
    {
        return $this->editKubun() === self::EDIT_KUBUN_SUCCESS;
    }

    /**
     * ヘッダ部が編集可能である場合True を返却する。
     *
     * @return bool 表示する場合True
     * @noinspection PhpStrictComparisonWithOperandsOfDifferentTypesInspection 互換性維持のため警告抑止
     */
    public function isEditHeader(): bool
    {
        return $this->editKubun() === self::EDIT_KUBUN_SUCCESS || $this->editKubun() === self::EDIT_KUBUN_HEADER_ONLY;
    }

    //endregion

    //region データ設定用メソッド
    /**
     * 企業伝票番号 をセットする。
     *
     * @param string $denpyoNumber 企業伝票番号
     */
    public function setDenpyoNumber(string $denpyoNumber)
    {
        $this->denpyoNumber = $denpyoNumber;
    }

    /**
     * ピッキング日 をセットする。
     *
     * @param string $pickingDate ピッキング日
     */
    public function setPickingDate(string $pickingDate)
    {
        $this->pickingDate = $pickingDate;
    }

    /**
     * 選択科目CD をセットする。
     *
     * @param string $kamokuCode
     */
    public function setKamokuCode(string $kamokuCode)
    {
        $this->kamokuCode = $kamokuCode;
    }

    /**
     * 取得したヘッダ情報をもとに必要なデータをセットする。
     *
     * ・仕入先CD - 本部ログオン時
     * ・伝票区分
     * ・伝票種別
     *
     * @param array $headerData ヘッダ情報
     */
    public function setHeaderData(array $headerData)
    {
        if ($this->aspitSession->workUserType() === UserType::HONBU) {
            $this->shiiresakiCode = $headerData['仕入先CD'];
        }
        if (!$this->isReturnOrDiffer()) {
            //差分・返品伝票登録時はリクエストデータ（コンストラクタ時にセット済み）
            $this->denpyoKubun = $headerData['伝票区分'];
        }
        $this->denpyoType = $headerData['伝票種別'];
    }

    /**
     * 変動値設定リストから必要な値をセットする。
     *
     * ・確定処理時に利用を想定。
     * ・取得項目：ｿﾌﾒﾘ使用ﾌﾗｸﾞ、小分け入力利用区分、使用日利用区分
     *
     * @param array $settingList 変動値設定リスト
     */
    public function setVariableSettingList(array $settingList)
    {
        $this->isSoftMeritUseful = $settingList['isSoftMeritUseful'];
        $this->kowakeInputUseKubun = $settingList['kowakeInputUseKubun'];
        $this->isUseDateUsable = $settingList['usefulDateUseKubun'];
    }

    /**
     * 抽出した食材データをもとに明細データをセットする
     *
     * @param array $shokuzaiDataList    食材データリスト
     * @param array $kigyoShiiresakiData M_企業仕入先のデータリスト
     */
    public function setMeisaiDataList(array $shokuzaiDataList, array $kigyoShiiresakiData)
    {
        foreach ($this->meisaiDataList as &$meisaiData) {
            foreach ($shokuzaiDataList as $shokuzaiData) {
                if ($meisaiData['gyoshaShokuzaiCode'] === $shokuzaiData['業者食材CD']) {
                    //業者食材CDが一致していればデータのセット
                    $meisaiData['kigyoShokuzaiCode'] = $shokuzaiData['企業食材CD'];
                    $meisaiData['kamokuCode'] = $shokuzaiData['科目CD'];
                    $meisaiData['soubahinKubun'] = $shokuzaiData['相場品区分'];
                    $meisaiData['taxKubun'] = $shokuzaiData['消費税区分'];
                    $meisaiData['taxRateKubun'] = $shokuzaiData['消費税率区分'];
                    //入出荷予定伝票にセットするマスタ単価の考慮
                    if ($shokuzaiData['相場品区分'] === '2') {
                        //入力値を反映
                        $meisaiData['masterHonbuTanka'] = $meisaiData['honbuTanka'];
                        $meisaiData['masterTenpoTanka'] = $meisaiData['tenpoTanka'];
                    } else {
                        if (!$this->isModify) {
                            //新規伝票登録の場合、マスタ単価を反映
                            $meisaiData['masterHonbuTanka'] = $shokuzaiData['本部売価'];
                            $meisaiData['masterTenpoTanka'] = $shokuzaiData['店舗売価'];
                        } else if ($kigyoShiiresakiData['ﾏｽﾀ単価自動反映区分'] === '1') {
                            //伝票訂正 かつ ﾏｽﾀ単価を自動反映する設定の場合
                            if ((float)$meisaiData['honbuTanka'] === (float)$shokuzaiData['本部売価']) {
                                //マスタ単価と入力値が一致する場合、その値をセット
                                $meisaiData['masterHonbuTanka'] = $shokuzaiData['本部売価'];
                            } else {
                                //それ以外の場合、現在入出荷予定伝票に設定されている値をセット
                                $meisaiData['masterHonbuTanka'] = $shokuzaiData['入出荷_仕入単価'];
                            }
                            //以下、店舗売価も同様
                            if ((float)$meisaiData['tenpoTanka'] === (float)$shokuzaiData['店舗売価']) {
                                $meisaiData['masterTenpoTanka'] = $shokuzaiData['店舗売価'];
                            } else {
                                $meisaiData['masterTenpoTanka'] = $shokuzaiData['入出荷_店舗仕入単価'];
                            }
                        } else {
                            //ﾏｽﾀ単価を自動反映しない場合、現在入出荷予定伝票に設定されている値をセット
                            $meisaiData['masterHonbuTanka'] = $shokuzaiData['入出荷_仕入単価'];
                            $meisaiData['masterTenpoTanka'] = $shokuzaiData['入出荷_店舗仕入単価'];
                        }
                    }
                }
            }
        }
    }

    /**
     * 訂正可否区分 をセットする。
     *
     * @param int $editKubun 訂正可否区分
     * @noinspection PhpMissingParamTypeInspection 互換性維持のため警告抑止
     */
    public function setEditKubun($editKubun)
    {
        $this->editKubun = $editKubun;
    }

    /**
     * 明細保持フラグ を返却する。
     *
     * @return  bool $meisaiKeepFlag 明細保持フラグ
     */
    public function meisaiKeepFlag(): bool
    {
        return $this->meisaiKeepFlag;
    }

    //endregion
}
