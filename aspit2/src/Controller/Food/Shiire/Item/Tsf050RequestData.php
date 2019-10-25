<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Item;

//インポート
use App\Common\Enum\Food\DenpyoKubun;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;

/**
 * 「仕入伝票」画面用の画面引継値の管理クラス。
 *
 * @category Item
 * @version  Rev 19.6.24  No.18_015 軽減税率対応(s-57) ロジック実装 by 川村
 */
class Tsf050RequestData
{
    //region リクエストモード(遷移元の要求識別用)の定数
    /** @const string 仕入伝票一覧・買掛明細照合から遷移（伝票訂正） */
    const REQUEST_MODE_SHIIRE_MODIFY = '0';
    /** @const string 未検品一覧から遷移（伝票訂正） */
    const REQUEST_MODE_KENPIN_MODIFY = '1';
    /** @const string 未検品一覧から遷移（差分・返品伝票登録） */
    const REQUEST_MODE_KENPIN_ADD_REGISTER = '2';
    /** @const string メニュー・仕入伝票一覧から遷移 （仕入伝票登録） */
    const REQUEST_MODE_NEW_REGISTER = '3';
    /** @const string 仕入伝票一覧から遷移（差分・返品伝票登録） */
    const REQUEST_MODE_SHIIRE_ADD_REGISTER = '4';
    //endregion

    //region フィールド（引継パラメータ）
    /** @var AspitSession セッション情報 */
    private $aspitSession;
    /** @var string FCMode */
    private $fcmode;
    /** @var string 企業CD */
    private $kigyoCode;
    /** @var string 企業伝票番号 */
    private $denpyoNo;
    /** @var string 元企業伝票番号 */
    private $motoDenpyoNo;
    /** @var string リクエストモード */
    private $requestMode;
    /** @var bool 新規登録押下ﾌﾗｸﾞ */
    private $isShiireNew;
    /** @var string 伝票区分 */
    private $denpyoKubun;
    /** @var string 支払区分 */
    private $paymentKubun;
    /** @var string 備考 */
    private $headerRemarks;
    /** @var string 店舗CD */
    private $tenpoCode;
    /** @var string 部門CD */
    private $bumonCode;
    /** @var string 部門名称 */
    private $bumonName;
    /** @var string 仕入先CD */
    private $shiiresakiCode;
    /** @var string 科目CD */
    private $kamokuCode;
    /** @var string 仕入日 */
    private $shiireDate;
    /** @var string 精算仕入日 */
    private $seisanShiireDate;
    /** @var string 使用日 */
    private $usefulDate;
    /** @var string 返品元年月 */
    private $henpinMotoNengetsu;
    /** @var string 旧税率フラグ */
    private $oldTaxRateFlag;
    /** @var array 明細データリスト */
    private $meisaiDataList;
    /** @var string 現在日時（インスタンス生成時点） */
    private $nowDateTime;
    //endregion

    //region 訂正可否判断用
    /** @var bool 差分・返品伝票登録可否フラグ */
    private $isRegisterDifferHenpin = true;
    /** @var string 差分・返品伝票登録不可時のメッセージ */
    private $unregisterMessage;
    /** @var bool ヘッダ編集可否フラグ */
    private $isEditableHeader = true;
    /** @var bool 明細編集可否フラグ */
    private $isEditableMeisai = true;
    /** @var string ヘッダ編集不可時のメッセージ */
    private $editableMessage;
    /** @var bool 違算情報表示フラグ */
    private $isShowIsanInfo;
    /** @var bool 伝票取消ボタン表示フラグ */
    private $isShowResetDenpyo;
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

        //引継情報の初期化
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
     * ・メニューより起動時は全て初期値になる。
     *
     * - fcmode             ：引継ぎFCMode（FCザー用画面の遷移用）
     * - kigyoCode          ：FCザー用画面の場合、引継ぎ企業CD　それ以外の場合、ログオン企業CD
     * - denpyoNo           ：引継ぎ企業伝票番号
     * - requestMode        ：引継ぎリクエストモード（メニューより遷移時は、tsf040（仕入伝票一覧）新規作成押下時と同等）
     * - denpyoKubun        ：引継ぎ伝票区分
     * - tenpoCode          ：店舗ログオンの場合、ログオン店舗CD　それ以外の場合、引継ぎ店舗CD
     * - bumonCode          ：引継ぎ部門CD（店舗CDが指定されていない場合、0固定）
     * - bumonName          ：引継ぎ部門名（店舗CDが指定されていない場合、''固定。tsf040（仕入伝票一覧）新規作成押下でのみ渡ってくる）
     * - shiiresakiCode     ：引継ぎ仕入先CD（店舗CDが指定されていない場合、0固定）
     * - kamokuCode         ：引継ぎ科目CD
     * - shiireDate         ：引継ぎ仕入日（初期値の場合、システム日付）
     * - seisanShiireDate   ：引継ぎ精算仕入日（初期値の場合、初期化後の仕入日）
     * - usefulDate         ：引継ぎ使用日
     * - isShiireNew        ：tsf040（仕入伝票一覧）新規作成押下での遷移かどうかの判断（確定処理後の「一覧に戻る」表示判断に利用）
     * - paymentKubun       ：支払区分（確定処理後の続けて新規伝票登録をするなど、選択値を引き継ぐ）
     * - oldTaxRateFlag     ：旧税率ﾌﾗｸﾞ（確定処理後の続けて新規伝票登録をするなど、選択値を引き継ぐ）
     *
     * @param array $requestData
     */
    private function initializeForIndex(array $requestData): void
    {
        //引継値に初期値をマージ
        $requestData += [
            'fcmode'           => FcMode::NORMAL,
            'kigyoCode'        => '0',
            'denpyoNo'         => '0',
            'requestMode'      => '',
            'denpyoKubun'      => DenpyoKubun::STANDARD,
            'tenpoCode'        => '0',
            'bumonCode'        => '0',
            'bumonName'        => '',
            'shiiresakiCode'   => '0',
            'kamokuCode'       => '0',
            'shiireDate'       => '',
            'seisanShiireDate' => '',
            'usefulDate'       => '',
            'isShiireNew'      => '',
            'paymentKubun'     => '0',
            'oldTaxRateFlag'   => '0',
        ];
        $this->fcmode = $requestData['fcmode'];
        $this->kigyoCode = $this->isFcSer() ? $requestData['kigyoCode'] : $this->aspitSession->workComCode();
        $this->denpyoNo = $requestData['denpyoNo'];
        $this->requestMode = ($requestData['requestMode'] > '' ? $requestData['requestMode'] : self::REQUEST_MODE_NEW_REGISTER);
        $this->denpyoKubun = $requestData['denpyoKubun'];
        $this->tenpoCode = ($this->aspitSession->workUserType() === UserType::TENPO ? $this->aspitSession->workBrcCode() : $requestData['tenpoCode']);
        $this->bumonCode = ($this->tenpoCode() > '0' ? $requestData['bumonCode'] : '0'); //店舗選択済みが前提
        $this->bumonName = ($this->tenpoCode() > '0' ? $requestData['bumonName'] : '');  //店舗選択済みが前提
        $this->shiiresakiCode = ($this->tenpoCode() > '0' ? $requestData['shiiresakiCode'] : '0'); //店舗選択済みが前提
        $this->kamokuCode = $requestData['kamokuCode'];
        $this->shiireDate = $requestData['shiireDate'] ? $requestData['shiireDate'] : date_create('today')->format(DateTimeUtility::DATE);
        $this->seisanShiireDate = $requestData['seisanShiireDate'] ? $requestData['seisanShiireDate'] : $this->shiireDate();
        $this->usefulDate = $requestData['usefulDate'];
        $this->isShiireNew = ($requestData['isShiireNew'] > '' ? !!$requestData['isShiireNew'] : ($requestData['requestMode'] === self::REQUEST_MODE_NEW_REGISTER));
        $this->paymentKubun = $requestData['paymentKubun'];
        $this->oldTaxRateFlag = $requestData['oldTaxRateFlag'];
    }

    /**
     * 初期化処理。
     *
     * ・更新時に呼ばれる。
     *
     * @param array $requestData
     */
    private function initializeForUpdate(array $requestData)
    {
        $requestData += [
            'fcmode'           => FcMode::NORMAL,
            'kigyoCode'        => '0',
            'denpyoNo'         => '0',
            'motoDenpyoNo'     => '0',
            'requestMode'      => '',
            'tenpo'            => $this->aspitSession->workBrcCode(),
            'bumon'            => '0',
            'shiiresaki'       => '0',
            'kamoku'           => '0',
            'shiireDate'       => '',
            'seisanShiireDate' => '',
            'usefulDate'       => '',
            'henpinMotoYM'     => '',
            'oldTaxRateFlag'   => '0',
        ];
        $this->fcmode = $requestData['fcmode'];
        $this->kigyoCode = $requestData['kigyoCode'];
        $this->requestMode = ($requestData['requestMode'] > '' ? $requestData['requestMode'] : self::REQUEST_MODE_NEW_REGISTER);
        $this->denpyoNo = $requestData['denpyoNo'];
        $this->motoDenpyoNo = ($this->isHenpinOrDiffer() ? $requestData['denpyoNo'] : ($requestData['motoDenpyoNo'] !== '' ? $requestData['motoDenpyoNo'] : '0'));
        $this->denpyoKubun = $requestData['denpyoKubun'];
        $this->paymentKubun = $requestData['paymentKubun'];
        $this->headerRemarks = $requestData['header_remarks'];
        $this->tenpoCode = $requestData['tenpo'];
        $this->bumonCode = $requestData['bumon'];
        $this->shiiresakiCode = $requestData['shiiresaki'];
        $this->kamokuCode = $requestData['kamoku'];
        $this->shiireDate = $requestData['shiireDate'];
        $this->seisanShiireDate = $requestData['seisanShiireDate'];
        $this->usefulDate = $requestData['usefulDate'];
        $this->henpinMotoNengetsu = $requestData['henpinMotoYM'];
        $this->oldTaxRateFlag = $requestData['oldTaxRateFlag'];
        $this->nowDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

        //明細データのセット（不足分は後ほどDBから取得して setMeisaiDataList() でセット）
        $this->meisaiDataList = [1 => [], 2 => [], 3 => [], 4 => [], 5 => [], 6 => []];
        $meisaiDataList = [];
        $rowNumber = 0;
        for ($idx = 1; $idx <= 6; $idx++) {
            if (key_exists("kigyoShokuzaiCode_{$idx}", $requestData) && ($requestData["kigyoShokuzaiCode_{$idx}"] || $requestData["kigyoShokuzaiCode_{$idx}"] === '0')) {
                $rowNumber++;
                //データを受け取っていれば値をセット
                $meisaiDataList[$rowNumber]['kigyoShokuzaiCode'] = $requestData["kigyoShokuzaiCode_{$idx}"];
                $meisaiDataList[$rowNumber]['kigyoShokuzaiName'] = $requestData["kigyoShokuzaiName_{$idx}"];
                $meisaiDataList[$rowNumber]['shiireAmount'] = str_replace(',', '', $requestData["shiireAmount_{$idx}"]);
                $meisaiDataList[$rowNumber]['honbuTanka'] = str_replace(',', '', $requestData["textHonbuTanka_{$idx}"]);
                $meisaiDataList[$rowNumber]['tenpoTanka'] = str_replace(',', '', $requestData["textTenpoTanka_{$idx}"]);
                $meisaiDataList[$rowNumber]['conductDate'] = $requestData["conductDate_{$idx}"];
                $meisaiDataList[$rowNumber]['foodTypeName'] = $requestData["foodTypeName_{$idx}"];
                $meisaiDataList[$rowNumber]['provideTime'] = $requestData["provideTime_{$idx}"];
                $meisaiDataList[$rowNumber]['cookingName'] = $requestData["cookingName_{$idx}"];
            }
        }
        $this->meisaiDataList = $meisaiDataList;
    }
    //endregion

    //region データ参照用メソッド
    /**
     * FCMode を返却する。
     *
     * @return string FCMode
     */
    public function fcmode(): string
    {
        return $this->fcmode;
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
     * 企業伝票番号 を返却する。
     *
     * @return string 企業伝票番号
     */
    public function denpyoNo(): string
    {
        return $this->denpyoNo;
    }

    /**
     * 元企業伝票番号 を返却する。
     *
     * @return string 元企業伝票番号
     */
    public function motoDenpyoNo(): string
    {
        return $this->motoDenpyoNo;
    }

    /**
     * リクエストモード を返却する。
     *
     * @return string リクエストモード
     */
    public function requestMode(): string
    {
        return $this->requestMode;
    }

    /**
     * 新規登録押下ﾌﾗｸﾞ を返却する。
     *
     * @return bool 新規登録押下ﾌﾗｸﾞ
     */
    public function isShiireNew(): bool
    {
        return $this->isShiireNew;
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
     * 店舗CD を返却する。
     *
     * @return string 店舗CD
     */
    public function tenpoCode(): string
    {
        return $this->tenpoCode;
    }

    /**
     * 部門CD を返却する。
     *
     * @return string 部門CD
     */
    public function bumonCode(): string
    {
        return $this->bumonCode;
    }

    /**
     * 部門名称 を返却する。
     *
     * @return string 部門名称
     */
    public function bumonName(): string
    {
        return $this->bumonName;
    }

    /**
     * 仕入先CD を返却する。
     *
     * @return string 仕入先CD
     */
    public function shiiresakiCode(): string
    {
        return $this->shiiresakiCode;
    }

    /**
     * 科目CD を返却する。
     *
     * @return string 科目CD
     */
    public function kamokuCode(): string
    {
        return $this->kamokuCode;
    }

    /**
     * 仕入日 を返却する。
     *
     * @return string 仕入日
     */
    public function shiireDate(): string
    {
        return $this->shiireDate;
    }

    /**
     * 精算仕入日 を返却する。
     *
     * @return string 精算仕入日
     */
    public function seisanShiireDate(): string
    {
        return $this->seisanShiireDate;
    }

    /**
     * 使用日 を返却する。
     *
     * @return string 仕入日
     */
    public function usefulDate(): string
    {
        return $this->usefulDate;
    }

    /**
     * 未検品一覧(Tsf030)からの遷移であるかを判定する。
     *
     * @return bool Tsf030からの遷移である場合true
     */
    public function isFromTsf030()
    {
        return $this->requestMode() === Tsf050RequestData::REQUEST_MODE_KENPIN_ADD_REGISTER ||
            $this->requestMode() === Tsf050RequestData::REQUEST_MODE_KENPIN_MODIFY;
    }

    /**
     * 伝票訂正の遷移であるかを判定する。
     *
     * @return bool 伝票訂正の遷移である場合true
     *              ※伝票訂正画面から差分・返品伝票登録画面に遷移した場合は、伝票登録でも True になる
     */
    public function isModify()
    {
        return $this->requestMode() !== self::REQUEST_MODE_NEW_REGISTER;
    }

    /**
     * 伝票登録画面であるかを判定する。
     *
     * ・仕入、差分、返品伝票登録画面。
     *
     * @return bool 伝票登録画面である場合true
     */
    public function isDenpyoRegister()
    {
        switch ($this->requestMode()) {
            case self::REQUEST_MODE_KENPIN_ADD_REGISTER:
            case self::REQUEST_MODE_NEW_REGISTER:
            case self::REQUEST_MODE_SHIIRE_ADD_REGISTER:
                return true;
            default:
                return false;
        }
    }

    /**
     * 訂正モードでの返品・差分伝票登録かどうか を返却する。
     *
     * @return bool true:訂正モードでの返品・差分伝票登録、false:それ以外
     */
    public function isHenpinOrDiffer(): bool
    {
        switch ($this->requestMode()) {
            case self::REQUEST_MODE_KENPIN_ADD_REGISTER:
            case self::REQUEST_MODE_SHIIRE_ADD_REGISTER:
                return true;
            default:
                return false;
        }
    }

    /**
     * 返品伝票かどうか を返却する。
     *
     * @return bool 返品伝票に場合true
     */
    public function isHenpinDenpyo(): bool
    {
        return $this->denpyoKubun() === DenpyoKubun::HENPIN;
    }

    /**
     * 返品伝票の登録かどうか を返却する。
     *
     * @return bool 返品伝票の登録である場合true
     */
    public function isRegisterHenpinDenpyo(): bool
    {
        return $this->isHenpinDenpyo() && $this->isDenpyoRegister();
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
     * 現在日時 を返却する。
     *
     * @return string 現在日時
     */
    public function nowDateTime(): string
    {
        return $this->nowDateTime;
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

    /**
     * 仕入伝票を参照するかを判定する。
     *
     * ・主に伝票情報取得時の制御に用いる。
     *
     * @return bool 仕入伝票を参照する場合true
     */
    public function isSelectShiireDenpyo(): bool
    {
        switch ($this->requestMode()) {
            case self::REQUEST_MODE_SHIIRE_MODIFY:
            case self::REQUEST_MODE_NEW_REGISTER:
            case self::REQUEST_MODE_SHIIRE_ADD_REGISTER:
                return true;
            default:
                return false;
        }
    }

    /**
     * FCザーであるかを判定する。
     *
     * @return bool FCザーである場合True
     */
    public function isFcSer(): bool
    {
        return $this->fcmode() === FcMode::FC_SER;
    }

    /**
     * FcMode を返却する。（URL用）
     *
     * @return string URL用の付加文字列
     */
    public function fcmodeForUrl(): string
    {
        return $this->isFcSer() ? '?fcmode=' . $this->fcmode() : '';
    }

    /**
     * 画面のタイトル を返却する。
     *
     * @return string タイトル
     */
    public function mainTitle(): string
    {
        if ($this->isHenpinDenpyo()) {
            $denpyo = '返品伝票';
        } else {
            if ($this->isHenpinOrDiffer()) {
                $denpyo = '差分伝票';
            } else {
                $denpyo = '仕入伝票';
            }
        }
        if ($this->isDenpyoRegister()) {
            return "伝票登録（{$denpyo}）";
        } else {
            return "伝票訂正（{$denpyo}）";
        }
    }

    /**
     * 画面のタイトルのクラス を返却する
     *
     * @return string 画面のタイトルのクラス
     */
    public function getTitleClass(): string
    {
        switch ($this->denpyoKubun()) {
            case DenpyoKubun::STANDARD:
                return '';
            default:
                return 'title-henpin-denpyo';
        }
    }

    /**
     * 設定状況確認ボタンの表示判定 を返却する。
     *
     * ・伝票訂正の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandOpenTmfk20(): bool
    {
        return $this->isModify() && $this->aspitSession->isPc();
    }

    /**
     * 仕入伝票一覧ボタンの表示判定 を返却する。
     *
     * ・新規伝票登録の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTsf040(): bool
    {
        return !$this->isModify();
    }

    /**
     * 差分伝票登録ボタンの表示判定 を返却する。
     *
     * ・伝票訂正の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTsf050_DifferDenpyo(): bool
    {
        return !$this->isDenpyoRegister() && $this->isRegisterDifferHenpin();
    }

    /**
     * 返品伝票登録ボタンの表示判定 を返却する。
     *
     * ・伝票訂正の場合表示する。
     * ・新規伝票登録の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTsf050_HenpinDenpyo(): bool
    {
        return !$this->isModify() && $this->denpyoKubun() === DenpyoKubun::STANDARD || !$this->isDenpyoRegister() && $this->isRegisterDifferHenpin();
    }

    /**
     * 返品伝票登録ボタンの表示判定 を返却する。（スマホ：コマンド部）
     *
     * ・伝票訂正の場合表示する。
     * ・新規伝票登録の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTsf050_HenpinDenpyoForRegisterIsSmartphone(): bool
    {
        return !$this->isModify() && $this->denpyoKubun() === DenpyoKubun::STANDARD;
    }

    /**
     * 返品伝票登録ボタンの表示判定 を返却する。（スマホ：訂正時）
     *
     * ・伝票訂正の場合表示する。
     * ・新規伝票登録の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTsf050_HenpinDenpyoForModifyIsSmartphone(): bool
    {
        return !$this->isDenpyoRegister() && $this->isRegisterDifferHenpin();
    }

    /**
     * 仕入伝票登録ボタンの表示判定 を返却する。
     *
     * ・新規返品伝票登録の場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showCommandGotoTsf050_ShiireDenpyo(): bool
    {
        return !$this->isModify() && $this->isHenpinDenpyo();
    }

    /**
     * 納品（返品）明細書を出力するボタンの表示判定 を返却する。
     *
     * ・伝票登録時かつ、FCザーでない場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showActionPreviewPdf(): bool
    {
        return $this->isDenpyoRegister() && $this->fcmode() !== FcMode::FC_SER;
    }

    /**
     * 一覧に戻るボタンの表示判定 を返却する。
     *
     * ・Tsf040から新規登録で遷移した場合表示する。
     *
     * @return bool (true：表示、false：非表示)
     */
    public function showActionGoBack(): bool
    {
        return $this->isShiireNew();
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
        return $xDate->format('Y年 n月 j日') . ' (' . DateTimeUtility::getWeekdayAbbr($xDate) . ')';
    }

    /**
     * ※！仕入伝票特有の表示方法。参考にしないこと！
     *
     * 年月日のフォーマット後の[年、月、日、曜日]の取得処理。
     *
     * ・変更不可時のラベル表示用。
     *
     * @param string $date 年月日
     * @return array フォーマット後の年,月,日,曜日を格納した配列
     *
     */
    public static function formatDateList(string $date): array
    {
        if (!$date) {
            return [];
        }
        $xDate = date_create($date);
        $year = $xDate->format('Y');
        $month = $xDate->format('n');
        $day = $xDate->format('j');
        $week = DateTimeUtility::getWeekdayAbbr($xDate);
        return ['year' => $year, 'month' => $month, 'day' => $day, 'week' => $week];
    }

    /**
     * 明細：摘要名称の表示判定 を返却する。
     *
     * ・伝票訂正かつ、ソフメリ使用 or 備考区分 in (1,3)　の場合表示する。
     *
     * @param string $summaryUseKubun   摘要区分
     * @param bool   $isSoftMeritUseful ソフメリ使用ﾌﾗｸﾞ
     * @param bool   $isModify          伝票訂正の場合true
     * @return bool 表示する場合true
     */
    public static function isShowSummaryName(string $summaryUseKubun, bool $isSoftMeritUseful, bool $isModify): bool
    {
        if ($isModify) {
            if ($isSoftMeritUseful) {
                //表示
                return true;
            }
            switch ($summaryUseKubun) {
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
     * ・伝票訂正かつ、ソフメリ使用 or 備考区分 in (2,3)　の場合表示する。
     *
     * @param string $summaryUseKubun   摘要区分
     * @param bool   $isSoftMeritUseful ソフメリ使用ﾌﾗｸﾞ
     * @param bool   $isModify          伝票訂正の場合true
     * @return bool 表示する場合true
     */
    public static function isShowSummaryText(string $summaryUseKubun, bool $isSoftMeritUseful, bool $isModify): bool
    {
        if ($isModify) {
            if ($isSoftMeritUseful) {
                //表示
                return true;
            }
            switch ($summaryUseKubun) {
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

    //endregion

    //region データセット用メソッド
    /**
     * 企業伝票番号 をセットする。
     *
     * @param string $denpyoNo 企業伝票番号
     */
    public function setDenpyoNo(string $denpyoNo)
    {
        $this->denpyoNo = $denpyoNo;
    }

    /**
     * 部門CD をセットする。
     *
     * @param string $bumonCode 部門CD
     */
    public function setBumonCode(string $bumonCode)
    {
        $this->bumonCode = $bumonCode;
    }

    /**
     * 取得したヘッダ情報をもとに必要なデータをセットする。
     *
     * ・伝票訂正（差分・返品伝票登録含む）に利用。
     * ・店舗CD、部門CD、仕入先CD、科目CD、伝票区分
     *
     * @param array $headerData ヘッダ情報
     */
    public function setHeaderData(array $headerData)
    {
        $this->tenpoCode = $headerData['店舗CD'];
        $this->bumonCode = $headerData['部門CD'];
        $this->shiiresakiCode = $headerData['仕入先CD'];
        $this->kamokuCode = $headerData['科目CD'];
        if (!$this->isHenpinOrDiffer()) {
            //差分・返品伝票登録時はリクエストデータ（コンストラクタ時にセット済み）
            $this->denpyoKubun = $headerData['伝票区分'];
        }
    }

    /**
     * 抽出した食材データをもとに明細データをセットする
     *
     * @param array $shokuzaiDataList 食材データリスト
     */
    public function setMeisaiDataList(array $shokuzaiDataList)
    {
        foreach ($this->meisaiDataList as $rowNumber => &$meisaiData) {
            foreach ($shokuzaiDataList as $shokuzaiData) {
                if ($meisaiData['kigyoShokuzaiCode'] === $shokuzaiData['企業食材CD']) {
                    $meisaiData['kigyoShokuzaiName'] = $shokuzaiData['企業食材名称'];
                    $meisaiData['gyoshaShokuzaiCode'] = $shokuzaiData['業者食材CD'];
                    $meisaiData['shokuchiKubun'] = $shokuzaiData['諸口区分'];
                    $meisaiData['soubahinKubun'] = $shokuzaiData['相場品区分'];
                    $meisaiData['taxKubun'] = $shokuzaiData['消費税区分'];
                    $meisaiData['taxRateKubun'] = $shokuzaiData['消費税率区分'];
                }
            }
        }
    }
    //endregion

    //region 訂正可否の制御用メソッド
    /**
     * 差分・返品伝票登録可否フラグ を返却する。
     *
     * @return  bool 差分・返品伝票登録可否フラグ
     */
    public function isRegisterDifferHenpin(): bool
    {
        return $this->isRegisterDifferHenpin;
    }

    /**
     * ヘッダ編集可否フラグ を返却する。
     *
     * @return  bool ヘッダ編集可否フラグ
     */
    public function isEditableHeader(): bool
    {
        return $this->isEditableHeader;
    }

    /**
     * 明細編集可否フラグ を返却する。
     *
     * @return  bool 明細編集可否フラグ
     */
    public function isEditableMeisai(): bool
    {
        return $this->isEditableMeisai;
    }

    /**
     * 違算情報表示フラグ を返却する。
     *
     * @return  bool 違算情報表示フラグ
     */
    public function isShowIsanInfo(): bool
    {
        return $this->isShowIsanInfo;
    }

    /**
     *伝票取消ボタン表示フラグ を返却する。
     *
     * @return  bool 伝票取消ボタン表示フラグ
     */
    public function isShowResetDenpyo(): bool
    {
        return $this->isShowResetDenpyo;
    }

    /**
     * 差分・返品伝票登録不可時のメッセージ を返却する。
     *
     * @return string 差分・返品伝票登録不可時のメッセージ
     */
    public function unregisterMessage(): string
    {
        return $this->unregisterMessage;
    }

    /**
     * ヘッダ編集不可時のメッセージ を返却する。
     *
     * @return string ヘッダ編集不可時のメッセージ
     */
    public function editableMessage(): string
    {
        return $this->editableMessage;
    }

    /**
     * 差分・返品伝票登録可否フラグ をセットする。
     *
     * ・メッセージも保持しておく。
     *
     * @param array $headerData ヘッダ情報
     */
    public function setIsRegisterDifferHenpin(array $headerData)
    {
        $isRegister = true;
        $message = '';
        if (!$this->isDenpyoRegister()) {
            if ($headerData['検品制御区分'] === '1') {
                $isRegister = false;
                $message = "企業仕入先マスタにて「検品制御区分：未出荷時は検品不可」と設定されているため、\n返品/差分伝票は登録できません。";
            }
            if ($headerData['自動検品区分'] === '1') {
                $isRegister = false;
                $message = "企業仕入先選択マスタにて「自動検品区分：委任」と設定されているため、\n返品/差分伝票は登録できません。";
            }
            if ($this->aspitSession->workUserType() === UserType::TENPO && ($headerData['新規伝票登録制御区分'] === '1' || $headerData['新規伝票登録制御区分'] === '2') ||
                $this->aspitSession->workUserType() !== UserType::TENPO && $headerData['新規伝票登録制御区分'] === '2') {
                $isRegister = false;
                $message = "企業仕入先マスタにて 新規伝票登録不可と設定されているため、\n返品/差分伝票は登録できません。";
            }
        }
        //チェック結果の保持
        $this->isRegisterDifferHenpin = $isRegister;
        $this->unregisterMessage = $message;
    }

    /**
     * 編集可否フラグ をセットする。
     *
     * ・ヘッダ・明細編集可否フラグを決定する。
     *
     * @param array  $headerData       ヘッダ情報
     * @param array  $meisaiDataList   明細情報リスト
     * @param string $kaikakeShimeDate 買掛締日
     * @param string $seisanShiireDate 精算仕入日
     */
    public function setIsEditable(array $headerData, array $meisaiDataList, string $kaikakeShimeDate, string $seisanShiireDate)
    {
        $isEditableHeader = true;
        $isEditableMeisai = true;
        $message = '';
        if (!$this->isDenpyoRegister()) {
            //・在庫締済チェック js内で実施。
            //-- 買掛締済チェックに関するメッセージはjs内処理で表示

            //・買掛締済チェック
            if ($kaikakeShimeDate >= $seisanShiireDate) {
                if ($this->requestMode() === self::REQUEST_MODE_SHIIRE_MODIFY) {
                    //-- 買掛締済チェックに関するメッセージはjs内処理で表示
                    $isEditableHeader = false;
                    $isEditableMeisai = false;
                }
            }

            //・検品制御区分チェック
            if ($headerData['出荷確定ﾌﾗｸﾞ'] === '0' && $headerData['検品制御区分'] === '1') {
                $message = "企業仕入先マスタにて「検品制御区分：未出荷時は検品不可」と設定されているため、\n未出荷の当伝票は訂正できません。";
                $this->unregisterMessage = '';
                $isEditableHeader = false;
                $isEditableMeisai = false;
            }

            //・伝票制御区分チェック
            if ($headerData['発注日'] !== '' && ($headerData['伝票制御区分'] === '1' || $headerData['伝票制御区分'] === '2')) {
                //明細部：編集不可
                $isEditableMeisai = false;

            } else if ($this->requestMode() !== self::REQUEST_MODE_KENPIN_MODIFY && $headerData['出荷確定ﾌﾗｸﾞ'] === '1' && ($headerData['伝票制御区分'] === '2' || $headerData['伝票制御区分'] === '3')) {
                $message = "マスタ設定にて「伝票制御区分：双方確定後」と設定されているため、\n既に検品済・出荷済の伝票は訂正できません。";
                $isEditableHeader = false;
                $isEditableMeisai = false;
            }

            //・検品済みチェック
            if ($this->requestMode() === self::REQUEST_MODE_KENPIN_MODIFY) {
                if ($headerData['検品済ﾌﾗｸﾞ'] === '1') {
                    $message = "対象の伝票は既に検品済みです。";
                    $isEditableHeader = false;
                    $isEditableMeisai = false;
                }
            }

            //・使用不可食材チェック
            foreach ($meisaiDataList as $row) {
                if ($row['食材削除ﾌﾗｸﾞ'] === '1') {
                    $message = '使用できない食材が含まれるため伝票の訂正はできません。';
                    $isEditableHeader = false;
                    $isEditableMeisai = false;
                    break;
                }
            }
        }
        //チェック結果の保持
        $this->isEditableHeader = $isEditableHeader;
        $this->isEditableMeisai = $isEditableMeisai;
        $this->editableMessage = $message;
    }

    /**
     * 違算情報を表示するかどうか判断する。
     *
     * @param array  $headerData       ヘッダ情報
     * @param string $kaikakeShimeDate 買掛締日
     */
    public function setIsShowIsanInfo(array $headerData, string $kaikakeShimeDate)
    {
        if (!$this->isEditableHeader()) {
            //ヘッダが編集できない場合、違算情報は表示しない
            $this->isShowIsanInfo = false;
            return;
        }

        if ($this->isDenpyoRegister() || $this->aspitSession->workUserType() === UserType::TENPO) {
            //伝票登録時、または店舗ログオン時は表示しない
            $this->isShowIsanInfo = false;
        } else {
            if ($headerData['違算ﾌﾗｸﾞ'] === '0') {
                $this->isShowIsanInfo = false;
                return;
            }
            if ($headerData['出荷確定ﾌﾗｸﾞ'] === '0') {
                $this->isShowIsanInfo = false;
                return;
            }
            if ($this->requestMode() === self::REQUEST_MODE_SHIIRE_MODIFY) {
                if ($kaikakeShimeDate > $headerData['売上日']) {
                    $this->isShowIsanInfo = false;
                    return;
                }
            }
            //違算情報表示
            $this->isShowIsanInfo = true;
        }
    }

    /**
     * 伝票取消ボタンを表示するかどうか判断する。
     *
     * @param array $headerData ヘッダ情報
     */
    public function setIsShowResetDenpyo(array $headerData)
    {
        if (!$this->isEditableHeader() || $this->isDenpyoRegister()) {
            //ヘッダが編集できない場合、伝票登録の場合は表示しない
            $this->isShowResetDenpyo = false;
            return;
        }

        switch (true) {
            case $headerData['検品区分'] === '1':
            case $headerData['出荷確定ﾌﾗｸﾞ'] === '0' && $headerData['検品制御区分'] === '1':
            case $headerData['出荷確定ﾌﾗｸﾞ'] === '1' && $headerData['伝票制御区分'] === '2' && $this->requestMode() === self::REQUEST_MODE_SHIIRE_MODIFY:
            case $headerData['発注日'] !== '' && ($headerData['伝票制御区分'] === '1' || $headerData['伝票制御区分'] === '2'):
                $this->isShowResetDenpyo = false;
                return;
            default:
                $this->isShowResetDenpyo = true;
                return;
        }
    }

    //endregion

    //トレイトの追加
    use GetsudoTrait;
}
