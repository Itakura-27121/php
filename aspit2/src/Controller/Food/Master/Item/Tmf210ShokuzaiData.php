<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート
use App\Common\Enum\Food\Master\ButsuryuKubun;
use App\Common\Enum\Food\Master\DecimalHacchu;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Enum\Food\Master\FuteikanTargetKubun;
use App\Common\Enum\Food\Master\HacchuKubun;
use App\Common\Enum\Food\Master\InfoKanriKubun;
use App\Common\Enum\Food\Master\ShokuchiKubun;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\Master\SoubahinKubun;
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Enum\Food\Master\TaxKubun;
use App\Common\Enum\Food\Master\TaxRateKubun;
use App\Common\Enum\Food\Master\TemperatureZone;
use App\Common\Exception\AspitArgumentException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\Food\Master\ShoriPhase;
use App\Common\Utility\DateTimeUtility;

/**
 * 仕入先食材マスタ画面用の食材関連情報のアイテムクラス。
 *
 * @category Item
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成（原案） by 吉村
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成 by 田原
 * @version  Rev 23.4.24  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） by 川村
 * @version  Rev 24.2.6   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 川村
 */
class Tmf210ShokuzaiData
{
    /** 企業データ更新区分 */
    const KIGYO_DATA_UPDATE_KUBUN_INSERT               = '0';
    const KIGYO_DATA_UPDATE_KUBUN_UPDATE_AUTO_APPROVED = '1';
    const KIGYO_DATA_UPDATE_KUBUN_UPDATE_SOUBAHIN      = '2';
    const KIGYO_DATA_UPDATE_KUBUN_UPDATE_NORMAL        = '3';


    /** 関連商品情報区分 */
    const RELATED_ITEM_INFO_KIGYO = '0';    //企業毎
    const RELATED_ITEM_INFO_ALL   = '1';    //全企業

    //region フィールド
    /** @var string 処理モード */
    private $shoriMode;
    /** @var string 食材ID */
    private $shokuzaiId;
    /** @var array 設定データ */
    private $shokuzaiData = [];
    //endregion

    //region コンストラクタ
    /**
     * privateコンストラクタ。
     *
     * このクラスはコンストラクタで生成する代わりに、後述のファクトリメソッドでインスタンス生成する。
     *
     * @param string $shoriMode 処理モード（仮称）
     */
    private function __construct(string $shoriMode)
    {
        $this->shoriMode = $shoriMode;
        $this->shokuzaiId = '0';
    }
    //endregion

    //region ファクトリメソッド
    /**
     * 初期表示用に食材関連情報を生成して返却する。
     *
     * INSERT・INSERT_WITH_FDB用
     *
     * @param array $requestData リクエストデータ
     * @return Tmf210ShokuzaiData 食材データ
     * @throws AspitException 初期化エラー時
     */
    public static function createInitializeMode(array $requestData): Tmf210ShokuzaiData
    {
        switch ($requestData['shoriMode']) {
            case ShokuzaiMasterShoriMode::INSERT:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::INSERT);
                break;
            case ShokuzaiMasterShoriMode::INSERT_WITH_FDB:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::INSERT_WITH_FDB);
                break;
            default:
                throw new AspitArgumentException($requestData['shoriMode']);
        }
        $instance->shokuzaiData = self::getDefaultShokuzaiData();
        $instance->shokuzaiData['shiiresakiCode'] = $requestData['workShiiresakiCode'];
        if ($instance->shoriMode === ShokuzaiMasterShoriMode::INSERT) {
            //仕入先食材一覧からの新規登録の場合、引継企業CDがあれば初期値に設定
            $instance->shokuzaiData['kigyoCode'] = $requestData['selectedKigyoCode']; //企業CD
            $instance->shokuzaiData['shiiresakiShokuzaiCode'] = $requestData['defaultShokuzaiCode'];
            $instance->shokuzaiData['shiiresakiShokuzaiName'] = $requestData['defaultShokuzaiName'];
            $instance->shokuzaiData['kigyoShokuzaiName'] = $requestData['defaultShokuzaiName'];
        }
        if ($instance->shoriMode === ShokuzaiMasterShoriMode::INSERT_WITH_FDB) {
            //FDBありの場合、遷移元画面からの引継ぎ情報を元に初期値を設定
            $instance->shokuzaiData['shiiresakiShokuzaiName'] = $requestData['defaultShokuzaiName']; //・業者食材名称：[ﾒｰｶｰ名] + [商品名・長]
            $instance->shokuzaiData['shiiresakiShokuzaiKana'] = $requestData['shohinNameKana']; //・業者食材ｶﾅ名称：[ﾒｰｶｰ正式商品名(ｶﾅ)]
            $instance->shokuzaiData['kigyoShokuzaiName'] = $requestData['defaultShokuzaiName']; //・企業食材名称：[ﾒｰｶｰ名] + [商品名・長]
            $instance->shokuzaiData['shohinInfo_shohinName'] = $instance->shokuzaiData['shohinInfo_shohinNameOriginal'] = $requestData['shohinNameLong']; // 業者食材名称：[商品名・長]
            $instance->shokuzaiData['kigyoShokuzaiKana'] = $requestData['shohinNameKana']; //・企業食材ｶﾅ名称：[ﾒｰｶｰ正式商品名(ｶﾅ)]
            $instance->shokuzaiData['shohinInfo_makerCode'] = $requestData['makerCode']; //・メーカーコード
            $instance->shokuzaiData['shohinInfo_makerPrivateCode'] = $requestData['makerPrivateCode']; //・メーカープライベートコード
            /** @noinspection SpellCheckingInspection ASPからのパラメータ名なので特例 */
            $instance->shokuzaiData['shohinInfo_commonShohinCode'] = $requestData['kyotuShohinCode']; //・共通コード
            $instance->shokuzaiData['shohinInfo_FDBFLG'] = $requestData['FDBFLG']; //・FDBﾌﾗｸﾞ
            $instance->shokuzaiData['shohinInfo_ITFCode'] = 0;
        }
        return $instance;
    }

    /**
     * 初期表示用に食材関連情報を生成して返却する。
     *
     * UPDATE_SHOKUZAI用
     *
     * @param array $requestData リクエストデータ
     * @param array $recordData  食材マスタのレコードデータ
     * @return Tmf210ShokuzaiData 食材データ
     * @throws AspitException 初期化エラー時
     */
    public static function createInitializeModeWithRecordData(array $requestData, array $recordData): Tmf210ShokuzaiData
    {
        switch ($requestData['shoriMode']) {
            case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI);
                break;
            case ShokuzaiMasterShoriMode::COMPLETE:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::COMPLETE);
                break;
            default:
                throw new AspitArgumentException($requestData['shoriMode']);
        }
        $instance->shokuzaiId = $requestData['shokuzaiId'];
        $instance->shokuzaiData = self::getShokuzaiDataByRecordData($recordData);
        return $instance;
    }

    /**
     * 初期表示用に食材関連情報を生成して返却する。
     *
     * INSERT_WITH_SOFT_MERIT用
     *
     * @param array $requestData   リクエストデータ
     * @param array $softMeritData [WJ_食材登録依頼一覧]のデータ
     * @return Tmf210ShokuzaiData 食材データ
     * @throws AspitException 初期化エラー時
     */
    public static function createInitializeModeWithSoftMeritData(array $requestData, array $softMeritData): Tmf210ShokuzaiData
    {
        switch ($requestData['shoriMode']) {
            case ShokuzaiMasterShoriMode::INSERT_WITH_SOFT_MERIT:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::INSERT_WITH_SOFT_MERIT);
                break;
            default:
                throw new AspitArgumentException($requestData['shoriMode']);
        }
        $instance->shokuzaiData = self::getDefaultShokuzaiData();
        $instance->shokuzaiData['shiiresakiCode'] = $requestData['workShiiresakiCode'];
        $instance->shokuzaiData['kigyoCode'] = $softMeritData['企業CD'];
        $instance->shokuzaiData['kigyoShokuzaiCode'] = $softMeritData['企業食材CD'];
        $instance->shokuzaiData['kigyoShokuzaiName'] = $instance->shokuzaiData['shiiresakiShokuzaiName'] = $softMeritData['企業食材名称'];
        $instance->shokuzaiData['kigyoShokuzaiKana'] = $instance->shokuzaiData['shiiresakiShokuzaiKana'] = $softMeritData['企業食材ｶﾅ名称'];
        $instance->shokuzaiData['kikaku'] = $softMeritData['規格'];
        $instance->shokuzaiData['daibunruiCode'] = $softMeritData['大分類CD'];
        $instance->shokuzaiData['honbuTanka'] = $softMeritData['本部単価'];
        $instance->shokuzaiData['tenpoTanka'] = $softMeritData['店舗単価'];
        $instance->shokuzaiData['hacchuTani'] = $instance->shokuzaiData['tankaTani'] = $softMeritData['発注単位CD'];
        return $instance;
    }

    /**
     * 初期表示用に食材関連情報を生成して返却する。
     *
     * UPDATE_WITH_SOFT_MERIT用
     *
     * @param array $requestData   リクエストデータ
     * @param array $recordData    食材マスタのレコードデータ
     * @param array $softMeritData [WJ_食材登録依頼一覧]のデータ
     * @return Tmf210ShokuzaiData 食材データ
     * @throws AspitException 初期化エラー時
     */
    public static function createInitializeModeWithRecordDataAndSoftMeritData(array $requestData, array $recordData, array $softMeritData): Tmf210ShokuzaiData
    {
        switch ($requestData['shoriMode']) {
            case ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT);
                break;
            default:
                throw new AspitArgumentException($requestData['shoriMode']);
        }
        $instance->shokuzaiId = $requestData['shokuzaiId'];
        $instance->shokuzaiData = self::getShokuzaiDataByRecordData($recordData);
        $instance->shokuzaiData['layerNewTankaBeginDate'] = $softMeritData['単価開始日'];
        $tankaEndDate = $softMeritData['単価終了日'];
        $isLimitOver = $softMeritData['備考文字数超過ﾌﾗｸﾞ'];
        if ($tankaEndDate === '9999/99/99') {
            //何もしない
        } else if (mb_substr($instance->shokuzaiData['memo'], 0, 6, "UTF-8") === '単価終了日：') {
            $instance->shokuzaiData['memo'] = '単価終了日：' . $tankaEndDate . ' ' . mb_substr($instance->shokuzaiData['memo'], 17, NULL, "UTF-8");
        } else if (!$isLimitOver) {
            $instance->shokuzaiData['memo'] = '単価終了日：' . $tankaEndDate . ' ' . $instance->shokuzaiData['memo'];
        }
        return $instance;
    }

    /**
     * 画面遷移時用に食材関連情報を生成して返却する。
     *
     * @param array $requestData リクエストデータ
     * @return Tmf210ShokuzaiData 食材データ
     * @throws AspitException 初期化エラー時
     */
    public static function createByRequestData(array $requestData): Tmf210ShokuzaiData
    {
        switch ($requestData['shoriMode']) {
            case ShokuzaiMasterShoriMode::INSERT:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::INSERT);
                break;
            case ShokuzaiMasterShoriMode::INSERT_WITH_FDB:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::INSERT_WITH_FDB);
                break;
            case ShokuzaiMasterShoriMode::INSERT_WITH_SOFT_MERIT:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::INSERT_WITH_SOFT_MERIT);
                break;
            case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI);
                break;
            case ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT:
                $instance = new Tmf210ShokuzaiData(ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT);
                break;
            default:
                throw new AspitArgumentException($requestData['shoriMode']);
        }

        //引継値をセット
        $instance->shokuzaiId = $requestData['shokuzaiId'];
        $instance->shokuzaiData = $requestData;
        $instance->shokuzaiData['shiiresakiCode'] = $requestData['workShiiresakiCode'];
        $instance->shokuzaiData['handlingDateStart'] = $requestData['handlingDateStart'] !== '' ? $requestData['handlingDateStart'] : '9999/99/99';
        $instance->shokuzaiData['handlingDateEnd'] = $requestData['handlingDateEnd'] !== '' ? $requestData['handlingDateEnd'] : '9999/99/99';
        $instance->shokuzaiData['newTankaBeginDate'] = $requestData['newTankaBeginDate'] !== '' ? $requestData['newTankaBeginDate'] : '9999/99/99';
        $instance->shokuzaiData['newTaxKubunBeginDate'] = $requestData['newTaxKubunBeginDate'] !== '' ? $requestData['newTaxKubunBeginDate'] : '9999/99/99';

        $instance->shokuzaiData['shohinInfo_makerCode'] = $requestData['hidMakerCd'];
        $instance->shokuzaiData['shohinInfo_makerPrivateCode'] = $requestData['hidMakerPCd'];
        $instance->shokuzaiData['shohinInfo_commonShohinCode'] = $requestData['hidCoShohin'];
        $instance->shokuzaiData['shohinInfo_shohinName'] = $requestData['hidShohinName'];
        $instance->shokuzaiData['shohinInfo_FDBFLG'] = $requestData['hidFDBFLG'];
        $instance->shokuzaiData['shohinInfo_ITFCode'] = $requestData['hidITFCode'];
        if ($instance->shokuzaiData['newTankaBeginDate'] === '9999/99/99') {
            $instance->shokuzaiData['newHonbuTanka'] = '0';
            $instance->shokuzaiData['newTenpoTanka'] = '0';
            $instance->shokuzaiData['newTenpoTankaKubun'] = '2';
            $instance->shokuzaiData['newHonbuTanka_2'] = '0';
            $instance->shokuzaiData['newTenpoTanka_2'] = '0';
            $instance->shokuzaiData['newTenpoTankaKubun_2'] = '2';
            $instance->shokuzaiData['newHonbuTanka_3'] = '0';
            $instance->shokuzaiData['newTenpoTanka_3'] = '0';
            $instance->shokuzaiData['newTenpoTankaKubun_3'] = '2';
        }
        //非活性で渡ってこなかったものを考慮
        $instance->shokuzaiData += self::getDefaultShokuzaiData();
        return $instance;
    }

    //endregion

    //region データ参照用メソッド
    /**
     * 却下理由が存在するかの判定。
     *
     * @return bool
     */
    public function existRejectReason(): bool
    {
        return $this->shokuzaiData['rejectReason'] !== '';
    }

    /**
     * 2価項目欄を表示するかどうかの判定
     *
     * @return bool
     */
    public function getTanka2ShowFlag(): bool
    {
        $tanka2Flag = $this->getValue('tankaExistFlag_2');
        $tanka3Flag = $this->getValue('tankaExistFlag_3');
        return ($tanka2Flag || $tanka3Flag);
    }

    /**
     * 3価項目欄を表示するかどうかの判定
     *
     * @return bool
     */
    public function getTanka3ShowFlag(): bool
    {
        return (boolean)$this->getValue('tankaExistFlag_3');
    }

    /**
     * 企業食材コードのラベル表示内容を取得
     * ・基本的には企業食材CDの登録内容（orこれから登録する内容）をそのまま表示
     * ・企業食材CDが空白の場合で自動付番有りのときのラベル表示内容を考慮
     * ・承認ステータスが「新規・未承認」の場合で「頭文字＋仕入先食材コード」で自動付番の場合のみ確認画面には自動付番予定の値を表示する
     *
     * @param ShokuzaiRuleMaster $shokuzaiRuleMaster
     * @param ShoriPhase         $shoriPhase
     * @return string 企業食材コード（参照・確認モード時のラベル表示内容）
     */
    public function getKigyoShokuzaiCodeLabel(ShokuzaiRuleMaster $shokuzaiRuleMaster, ShoriPhase $shoriPhase): string
    {
        if ($this->getValue('kigyoShokuzaiCode') === '') {
            //企業食材CDが未設定の場合
            if ($shoriPhase->isRefer() || $shoriPhase->isComplete()) {
                if ($shokuzaiRuleMaster->isAutoNumber()) {
                    return '(自動付番)';
                }
            }
            if ($shoriPhase->isInput()) {
                if (!$this->isUnapprovedInsert() && $shokuzaiRuleMaster->isAutoNumber()) {
                    return '(自動付番)';
                }
            }
            if ($shoriPhase->isConfirm()) {
                if ($shokuzaiRuleMaster->isAutoNumberRange()) {
                    return '(自動付番)';
                }
                if ($shokuzaiRuleMaster->isAutoNumberPrefix()) {
                    if ($this->isUnapprovedInsert()) {
                        //確認処理で自動付番した企業食材CDをラベル表示する
                        return $this->getValue('kigyoShokuzaiCodeForValidate');
                    } else {
                        return '(自動付番)';
                    }
                }
            }
        }

        return $this->getValue('kigyoShokuzaiCode');
    }

    /**
     * 頭文字を除いた企業食材CDを取得
     * （企業食材CDの頭文字部分が登録ルールの頭文字と一致していた場合に、頭文字を除いて取得する）
     *
     * @param ShokuzaiRuleMaster $shokuzaiRuleMaster
     * @return string 企業食材コード（入力モード時のテキストボックス表示内容）
     */
    public function getKigyoShokuzaiCodeSuffix(ShokuzaiRuleMaster $shokuzaiRuleMaster): string
    {
        if (substr($this->getValue('kigyoShokuzaiCode'), 0, $shokuzaiRuleMaster->getShokuzaiCodePrefixLength()) === $shokuzaiRuleMaster->getShokuzaiCodePrefix()) {
            return substr($this->getValue('kigyoShokuzaiCode'), $shokuzaiRuleMaster->getShokuzaiCodePrefixLength());
        }

        return $this->getValue('kigyoShokuzaiCode');
    }


    /**
     * 食材関連情報の各項目値取得用。
     *
     * @param string $name 項目名
     * @return string 項目値
     */
    public function getValue(string $name): string
    {
        if (array_key_exists($name, $this->shokuzaiData)) {
            $result = $this->shokuzaiData[$name];
            // boolean型の場合は、stringに変換する
            if (is_bool($result)) {
                $result = $result ? '1' : '0';
            }
            // nullの場合は、stringに変換する
            if (is_null($result)) {
                $result = '';
            }
            return (string)$result;
        } else {
            return '';
        }
    }

    /**
     * 食材関連情報の日付項目の取得用。
     *
     * @param string $name 項目名
     * @return string 項目値
     */
    public function getDateValue(string $name): string
    {
        if (array_key_exists($name, $this->shokuzaiData)) {
            $result = $this->shokuzaiData[$name];
            // nullの場合は、stringに変換する
            if (is_null($result)) {
                $result = '';
            }
            // 9999/99/99は空文字として返す
            $result = $result !== '9999/99/99' ? $result : '';
            return (string)$result;
        } else {
            return '';
        }
    }

    /**
     * 食材関連情報の日付項目の取得用（YYYY年MM月NN日形式で返却）。
     *
     * @param string $name 項目名
     * @param string $text あとにつける文言
     * @return string 項目値
     */
    public function getDateValueFormatted(string $name, string $text = ''): string
    {
        $date = $this->getDateValue($name);
        if ($date !== '') {
            return date_create($date)->format(DateTimeUtility::DATE_JP) . $text;
        } else {
            return '';
        }
    }

    /**
     * 食材IDを返す。
     *
     * @return int 食材ID
     */
    public function getShokuzaiId(): int
    {
        return (int)$this->shokuzaiId;
    }


    /**
     * 追加配送パターンを配列で返す
     *
     * @return array 追加配送パターン
     */
    public function getOptionalDeliveryPatternCodeArray(): array
    {
        $optionalDeliveryPatternCodeList = $this->shokuzaiData['optionalDeliveryPatternCodeList'];
        if ($optionalDeliveryPatternCodeList !== '') {
            return explode(',', $optionalDeliveryPatternCodeList);
        } else {
            return [];
        }
    }

    /**
     * 追加配送パターンを配列で返す（Original）
     *
     * @return array 追加配送パターン
     */
    public function getOptionalDeliveryPatternCodeArrayOriginal(): array
    {
        $optionalDeliveryPatternCodeList = $this->shokuzaiData['optionalDeliveryPatternCodeListOriginal'];
        if ($optionalDeliveryPatternCodeList !== '') {
            return explode(',', $optionalDeliveryPatternCodeList);
        } else {
            return [];
        }
    }

    /**
     * 追加された追加配送パターンを配列で返す
     *
     * @return array 追加配送パターン
     */
    public function getOptionalDeliveryPatternCodeArrayAdded(): array
    {
        $addTargetDeliveryPatternCode = [];  //追加されることになる配送ﾊﾟﾀｰﾝCD

        $deliveryPatternCodeArray = $this->getOptionalDeliveryPatternCodeArray(); //登録予定の配送ﾊﾟﾀｰﾝ設定
        $originalDeliveryPatternCodeArray = $this->getOptionalDeliveryPatternCodeArrayOriginal(); //現在登録されている配送ﾊﾟﾀｰﾝ設定
        foreach ($deliveryPatternCodeArray as $value) {
            if (!in_array($value, $originalDeliveryPatternCodeArray, true)) {
                $addTargetDeliveryPatternCode[] = $value;
            }
        }
        return $addTargetDeliveryPatternCode;
    }

    /**
     * 単価終了日を返す（新単価開始日の前日を返却）
     *
     * @param string $beginDate 新単価開始日
     * @return string 項目値
     */
    public function getCurrentTankaEndDate(string $beginDate): string
    {
        if ($beginDate !== '') {
            $date = date_create($beginDate)->modify('-1 day')->format('Y/m/d');
            return date('Y年n月j日', strtotime($date)) . 'まで適用されます';
        } else {
            return '';
        }
    }

    /**
     * 更新系の処理モードか否か。（M_業者企業食材が存在するか否か）
     *
     * 利用例）更新系の場合、「登録先企業名称」は編集不可。
     *
     * @return bool 更新系の処理モードの場合true
     */
    public function isUpdateMode(): bool
    {
        switch ($this->shoriMode) {
            case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
            case ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT:
            case ShokuzaiMasterShoriMode::COMPLETE:
                return true;
            default:
                return false;
        }
    }

    /**
     * 自動承認するか否か
     * 今回の登録処理で承認処理まで合わせて行うかどうかの判断
     *
     * @param string $autoShoninKubun M_企業仕入先.自動承認区分(0:承認なし 1:承認あり(新規食材のみ) 2:承認あり(更新食材のみ)3:承認あり(新規食材・更新食材両方))
     * @return bool 自動承認する（承認処理まで行う）場合true
     */
    public function isAutoShonin(string $autoShoninKubun): bool
    {
        //「企業食材自動切替DB処理区分」が 0:NOT_UPDATE の場合は、必ず 0:承認なし として扱う
        //（確認フェーズ時など「企業食材自動切替DB処理区分」未取得の場合は空文字扱いなのでこの考慮は通らない）
        if ($this->getValue('kigyoDataAutoSwitchDBKubun') === '0') {
            return false;
        }

        switch ($autoShoninKubun) {
            case "3":
                //承認あり(新規食材・更新食材両方)⇒承認ステータスに関わらず自動承認
                return true;
            case "2":
                //承認あり(更新食材のみ)⇒承認ステータスが新規未承認でなければ自動承認
                if ($this->isInsertShoninStatus()) {
                    return false;
                } else {
                    return true;
                }
            case "1":
                //承認あり(新規食材のみ)⇒承認ステータスが新規未承認ならば自動承認
                if ($this->isInsertShoninStatus()) {
                    return true;
                } else {
                    return false;
                }
            default :
                return false;
        }
    }

    /**
     * 承認ステータスが新規か否か（M_業者企業食材.企業反映日付 is null の承認ステータスかどうか）
     *
     * 企業側で一度も承認されていない(新規食材）かどうかの判断に利用
     * @return bool 新規未承認の場合true
     */
    public function isInsertShoninStatus(): bool
    {
        switch ($this->getValue('shoninStatus')) {
            case ShoninStatus::UNAPPROVED_INSERT:
            case ShoninStatus::FIRST_APPROVED_INSERT:
            case ShoninStatus::REMANDED_INSERT:
            case ShoninStatus::REJECTED_INSERT:
                return true;
            default :
                return false;
        }
    }

    /**
     * 新規未承認か否か
     *
     * 企業側で一度も承認処理されていないか（却下や一次承認もされていないか）どうかの判断に利用
     * @return bool 新規未承認の場合true
     */
    public function isUnapprovedInsert(): bool
    {
        return $this->getValue('shoninStatus') === ShoninStatus::UNAPPROVED_INSERT;
    }


    /**
     * 承認済か否か
     *
     * @return bool 新規未承認の場合true
     */
    public function isApproved(): bool
    {
        switch ($this->getValue('shoninStatus')) {
            case ShoninStatus::APPROVED:
            case ShoninStatus::CONFIRMED:
                return true;
            default :
                return false;
        }
    }

    /**
     * 承認通知フラグを返却する
     *
     * @param string $autoShoninKubun 食材自動承認区分
     * @param string $differenceType  更新対象項目区分
     * @param string $commandId       直前のページ
     * @return bool 承認通知する場合true
     */
    public
    function isShoninAlert(string $autoShoninKubun, string $differenceType, string $commandId): bool
    {
        $autoShoninFlag = $this->isAutoShonin($autoShoninKubun);
        if (!$autoShoninFlag) {
            // 未承認の食材は未承認のままとする
            if (!$this->isApproved()) {
                return true;
            }
            if ($commandId === 'commandRequest' && $differenceType === '1') {
                return true;
            }
        }
        return false;
    }

    /**
     * 単価の情報が存在するか
     *
     * @param int $N N価（2 or 3）
     * @return bool 設定がある場合true
     */
    public function isTankaExist(int $N): bool
    {
        return $this->shokuzaiData['tankaExistFlag_' . $N] === '1';
    }

    /**
     * 仕入先側に新単価設定があるか
     *
     * @return bool 設定がある（新単価開始日<>'9999/99/99'）場合true
     */
    public function hasNewTankaSettingShiiresaki(): bool
    {
        return $this->shokuzaiData['newTankaBeginDate'] <> '9999/99/99';
    }

    /**
     * 新消費税区分の設定があるか（企業側 or 業者側に設定があればtrue）
     *
     * @return bool 存在する場合true
     */
    public function hasNewTaxKubun(): bool
    {
        return $this->shokuzaiData['newTaxKubunBeginDate'] <> '9999/99/99'
            || $this->shokuzaiData['newTaxKubunBeginDate_kigyo'] <> '9999/99/99';
    }

    /**
     * 商品情報の設定があるか
     *
     * @return bool 存在する場合true
     */
    public function hasShohinInfoSetting(): bool
    {
        if ($this->shokuzaiData['itemInfoKanriKubun'] === '0' && $this->shokuzaiData['shohinInfo_shohinName'] <> '') {
            return true;
        }
        return false;
    }

    /**
     * 前回単価情報があるか（単価設定レイヤで新単価設定をしたか）
     *
     * @return bool 存在する場合true
     */
    public function hasPrevTankaInfo(): bool
    {
        return $this->shokuzaiData['prevTankaInfoFlag'] === '1';
    }

    /**
     * 商品情報の変更があるか
     *
     * @return bool 変更がある場合true
     */
    public function IsChangedShohinInfoSetting(): bool
    {
        if ($this->shokuzaiData['shohinInfo_shohinName'] !== $this->shokuzaiData['shohinInfo_shohinNameOriginal']) {
            return true;
        }
        if ($this->shokuzaiData['shohinInfo_makerCode'] !== $this->shokuzaiData['shohinInfo_makerCodeOriginal']) {
            return true;
        }
        if ($this->shokuzaiData['shohinInfo_makerPrivateCode'] !== $this->shokuzaiData['shohinInfo_makerPrivateCodeOriginal']) {
            return true;
        }
        if ($this->shokuzaiData['shohinInfo_commonShohinCode'] !== $this->shokuzaiData['shohinInfo_commonShohinCodeOriginal']) {
            return true;
        }
        if ($this->shokuzaiData['shohinInfo_FDBFLG'] !== $this->shokuzaiData['shohinInfo_FDBFLGOriginal']) {
            return true;
        }
        if ($this->shokuzaiData['shohinInfo_ITFCode'] !== $this->shokuzaiData['shohinInfo_ITFCodeOriginal']) {
            return true;
        }
        if ($this->shokuzaiData['shohinInfo_shohinName'] !== '') {
            //関連付け企業情報の変更は商品情報を登録する場合のみ比較する
            if ($this->shokuzaiData['relatedItemInfo'] !== $this->shokuzaiData['relatedItemInfoOriginal']) {
                return true;
            }
        }

        return false;
    }

    /**
     * 企業情報と値を比較し、表示に適切なClassを返す
     *
     * @param string $itemName 要素名
     * @return string
     */
    public function getTankaInfoClass(string $itemName): string
    {
        if (!$this->isUpdateMode()) {
            return '';
        }
        $numberList = ["newHonbuTanka", "newHonbuTanka_2", "newHonbuTanka_3", "honbuTanka", "honbuTanka_2", "honbuTanka_3", "hacchuIrisu", "hacchuIrisu_2", "hacchuIrisu_3"];
        $kubunList = ["newTenpoTanka", "newTenpoTanka_2", "newTenpoTanka_3", "tenpoTanka", "tenpoTanka_2", "tenpoTanka_3"];
        $cautionList = ["hacchuTani", "hacchuTani_2", "hacchuTani_3", "hacchuIrisu", "hacchuIrisu_2", "hacchuIrisu_3"];
        $value = $this->getValue($itemName);
        $value_kigyo = $this->getValue($itemName . '_kigyo');
        $kubun = $kubun_kigyo = 0;

        //本部単価等は数値として比較する
        if (in_array($itemName, $numberList, true)) {
            $value = (float)$value;
            $value_kigyo = (float)$value_kigyo;
        }
        //店舗単価等は単価区分も見る
        if (in_array($itemName, $kubunList, true)) {
            $value = (float)$value;
            $value_kigyo = (float)$value_kigyo;
            $kubun = $this->getValue($itemName . 'Kubun');
            $kubun_kigyo = $this->getValue($itemName . 'Kubun' . '_kigyo');
        }
        //相場品区分は諸口を考慮した値で比較する(諸口の場合、DB上は相場品区分=2(相場品）で登録されているので)
        if ($itemName === "soubahinKubun") {
            if ($this->getValue('shokuchiKubun') === ShokuchiKubun::SHOKUCHI) {
                $value = SoubahinKubun::SOUBAHIN;
            }
        }
        // 「発注単位」と「発注入数」の場合は赤く
        if (in_array($itemName, $cautionList, true)) {
            $class = 'shokuzai-cell-caution';
        } else {
            $class = 'shokuzai-cell-changed';
        }

        if ($value !== $value_kigyo || $kubun !== $kubun_kigyo) {
            return $class;
        } else {
            return '';
        }
    }

    //endregion

    //region データ操作用メソッド
    /**
     * 食材関連情報の各項目値設定用。
     *
     * @param string $name  項目名
     * @param string $value 項目値
     */
    public function setValue(string $name, string $value)
    {
        $this->shokuzaiData[$name] = $value;
    }

    /**
     * 食材IDを代入する。
     *
     * @param int $shokuzaiId
     */
    public function setShokuzaiId(int $shokuzaiId)
    {
        $this->shokuzaiId = $shokuzaiId;
    }
    //endregion

    //region static メソッド
    /**
     * 温度帯リストを返却する
     *
     * @return array 温度帯リスト
     */
    public
    static function getTemperatureZoneList(): array
    {
        //食材マスタ用リストの取得
        return TemperatureZone::getListForShokuzaiMaster();
    }

    /**
     * 商品情報管理区分リストを返却する
     *
     * @return array 商品情報管理区分リスト
     */
    public
    static function getItemInfoKanriKubunList(): array
    {
        return InfoKanriKubun::getList();
    }

    /**
     * 小数発注リストを返却する
     *
     * @return array 小数発注リスト
     */
    public
    static function getDecimalHacchuList(): array
    {
        //食材マスタ用リストの取得
        return DecimalHacchu::getListForShokuzaiMaster();
    }

    /**
     * 消費税率区分リストを返却する
     *
     * @return array 消費税率区分リスト
     */
    public
    static function getTaxRateKubunList(): array
    {
        return TaxRateKubun::getList();
    }

    /**
     * 消費税区分リストを返却する
     *
     * @return array 消費税区分リスト
     */
    public
    static function getTaxKubunList(): array
    {
        return TaxKubun::getList();
    }


    /**
     * 発注区分リストを返却する
     *
     * @return array 発注区分リスト
     */
    public
    static function getHacchuKubunList(): array
    {
        return HacchuKubun::getList();
    }

    /**
     * 物流区分リストを返却する
     *
     * @return array 物流区分リスト
     */
    public
    static function getButsuryuKubunList(): array
    {
        return ButsuryuKubun::getList();
    }

    /**
     * 諸口区分リストを返却する
     *
     * @return array 諸口区分リスト
     */
    public
    static function getShokuchiKubunList(): array
    {
        //食材マスタ用リストの取得
        return ShokuchiKubun::getListForShokuzaiMaster();
    }

    /**
     * 相場品区分リストを返却する
     * 諸口の場合は「空白」を固定で返却
     *
     * @param string $shokuchiKubun 諸口区分
     * @return array 相場品区分リスト
     */
    public
    static function getSoubahinKubunList(string $shokuchiKubun = ShokuchiKubun::NORMAL): array
    {
        if ($shokuchiKubun === ShokuchiKubun::SHOKUCHI) {
            return [
                SoubahinKubun::NORMAL   => "",
                SoubahinKubun::SOUBAHIN => "",
            ];
        } else {
            //食材マスタ用リストの取得（※「相場品（通常）」を含まない）
            return SoubahinKubun::getLimitedList();
        }
    }

    /**
     * 不定貫対象区分リストを返却する
     *
     * @return array 伝票明細入力対象区分リスト
     */
    public
    static function getFuteikanTargetKubunList(): array
    {
        return FuteikanTargetKubun::getList();
    }

    /**
     * 伝票明細入力対象区分リストを返却する
     *
     * @return array 伝票明細入力対象区分リスト
     */
    public
    static function getDenpyoMeisaiInputTargetKubunList(): array
    {
        return DenpyoMeisaiInputTargetKubun::getList();
    }

    /**
     * 店舗単価適用区分リストを返却する
     *
     * @return array 店舗単価適用区分リスト
     */
    public
    static function getTankaKubunList(): array
    {
        return TankaKubun::getList();
    }

    /**
     * 数値フォーマット
     *
     * @param mixed $data           フォーマット対象データ
     * @param int   $decimals       小数表示桁数
     * @param bool  $separate       カンマ区切り有無
     * @param bool  $conversionFlag true:数値評価できない場合、ゼロで初期化する
     * @return string
     */
    public
    static function getNumberFormat($data, int $decimals, bool $separate, bool $conversionFlag = false): string
    {
        $data = str_replace(',', '', $data);
        if (is_numeric($data)) {
            return number_format((float)$data, $decimals, '.', $separate ? ',' : '');
        } else {
            return $conversionFlag ? '0' : '';
        }
    }

    //endregion

    //region shokuzaiDataの初期化

    /**
     * デフォルトのshokuzaiDataの取得処理
     *
     * @return array デフォルトのshokuzaiData
     */
    private
    static function getDefaultShokuzaiData(): array
    {
        $result = [
            'shiiresakiCode'                          => '',
            'shiiresakiShokuzaiCode'                  => '',
            'shiiresakiShokuzaiCodeOriginal'          => '',
            'kigyoCode'                               => '',
            'kigyoName'                               => '',
            'kigyoShokuzaiCode'                       => '',
            'shiiresakiShokuzaiName'                  => '',
            'shiiresakiShokuzaiKana'                  => '',
            'kigyoShokuzaiName'                       => '',
            'kigyoShokuzaiKana'                       => '',
            'kikaku'                                  => '',
            'kikakuKana'                              => '',
            'daibunruiCode'                           => '0',
            'daibunruiName'                           => '',
            'chubunruiCode'                           => '0',
            'chubunruiName'                           => '',
            'handlingDateStart'                       => date_create()->format('Y/m/d'),
            'handlingDateEnd'                         => '',
            'handlingDateStart_kigyo'                 => '',
            'handlingDateEnd_kigyo'                   => '',
            'deliveryPatternCode'                     => '0',
            'deliveryPatternCodeOriginal'             => '0',
            'optionalDeliveryPatternCodeList'         => '',
            'optionalDeliveryPatternCodeListOriginal' => '',
            'optionalDeliveryPatternNameList'         => '',
            'optionalDeliveryPatternNameListOriginal' => '',
            'temperatureZone'                         => '0',
            'itemInfoKanriKubun'                      => '0',
            'itemInfoKanriKubunOriginal'              => '0',
            'relatedItemInfo'                         => '1',
            'relatedItemInfoOriginal'                 => '1',
            'shokuzaiShoninRouteCode'                 => '0',
            'shokuzaiShoninRouteName'                 => '',
            'honbuTanka'                              => '',
            'tenpoTanka'                              => '',
            'tenpoTankaKubun'                         => '2',
            'newTankaBeginDate'                       => '',
            'newHonbuTanka'                           => '',
            'newTenpoTanka'                           => '',
            'newTenpoTankaKubun'                      => '2',
            'hacchuTani'                              => '-1',
            'hacchuTaniName'                          => '',
            'hacchuIrisu'                             => '1.000',
            'honbuTanka_kigyo'                        => '0',
            'tenpoTanka_kigyo'                        => '0',
            'tenpoTankaKubun_kigyo'                   => '2',
            'newTankaBeginDate_kigyo'                 => '',
            'newHonbuTanka_kigyo'                     => '0',
            'newTenpoTanka_kigyo'                     => '0',
            'newTenpoTankaKubun_kigyo'                => '2',
            'hacchuTani_kigyo'                        => '-1',
            'hacchuTaniName_kigyo'                    => '',
            'tankaTani'                               => '-1',
            'tankaTaniName'                           => '',
            'tankaTani_kigyo'                         => '-1',
            'tankaTaniName_kigyo'                     => '',
            'decimalHacchu'                           => '0',
            'decimalHacchu_kigyo'                     => '0',
            'taxRateKubun'                            => '-1',
            'taxKubun'                                => '0',
            'taxKubun_kigyo'                          => '0',
            'newTaxKubunBeginDate'                    => '9999/99/99',
            'newTaxKubunBeginDate_kigyo'              => '9999/99/99',
            'newTaxKubun'                             => '0',
            'newTaxKubun_kigyo'                       => '0',
            'hacchuKubun'                             => '0',
            'hacchuKubun_kigyo'                       => '0',
            'butsuryuKubun'                           => '0',
            'butsuryuKubun_kigyo'                     => '0',
            'shokuchiKubun'                           => '0',
            'soubahinKubun'                           => '0',
            'soubahinKubun_kigyo'                     => '0',
            'JANCode'                                 => '',
            'JANCode_kigyo'                           => '',
            'futeikanTargetKubun'                     => '0',
            'denpyoMeisaiInputTargetKubun'            => '0',
            'attachmentFile1'                         => '',
            'attachmentFile2'                         => '',
            'attachmentFile3'                         => '',
            'attachmentFileName1'                     => '',
            'attachmentFileName2'                     => '',
            'attachmentFileName3'                     => '',
            'rejectReason'                            => '',

            'deleteDate'                          => '9999/99/99',
            'kigyoUpdateFlag'                     => '0',
            'shoninStatus'                        => '0',
            'layerNewTankaBeginDate'              => '9999/99/99',
            'prevTankaInfoFlag'                   => '0',
            'modifiedFlag'                        => '',
            'tankaExistFlag_2'                    => '0',
            'tankaExistFlagOriginal_2'            => '0',
            'tankaExistFlag_3'                    => '0',
            'tankaExistFlagOriginal_3'            => '0',
            'shohinInfo_makerCode'                => '',
            'shohinInfo_makerCodeOriginal'        => '',
            'shohinInfo_makerPrivateCode'         => '',
            'shohinInfo_makerPrivateCodeOriginal' => '',
            'shohinInfo_commonShohinCode'         => '',
            'shohinInfo_commonShohinCodeOriginal' => '',
            'shohinInfo_shohinName'               => '',
            'shohinInfo_shohinNameOriginal'       => '',
            'shohinInfo_FDBFLG'                   => '',
            'shohinInfo_FDBFLGOriginal'           => '',
            'shohinInfo_ITFCode'                  => '',
            'shohinInfo_ITFCodeOriginal'          => '',
            'shohinInfo_kigyoCode'                => '0',
        ];
        $result += self::getDefaultShokuzaiDataTankaN(2);
        $result += self::getDefaultShokuzaiDataTankaN(3);

        return $result;
    }

    /**
     * 食材マスタのレコードデータを元にしたshokuzaiDataの取得処理
     *
     * @param array $recordData 食材マスタのレコードデータ
     * @return array レコードデータを元にしたshokuzaiData
     */
    private
    static function getShokuzaiDataByRecordData(array $recordData): array
    {
        $result = [
            'shiiresakiCode'                          => $recordData['仕入先CD'],
            'shiiresakiShokuzaiCode'                  => $recordData['仕入先食材CD'],
            'shiiresakiShokuzaiCodeOriginal'          => $recordData['仕入先食材CD'],
            'kigyoCode'                               => $recordData['企業CD'],
            'kigyoName'                               => $recordData['企業名称'],
            'kigyoShokuzaiCode'                       => $recordData['企業食材CD'],
            'shiiresakiShokuzaiName'                  => $recordData['業者食材名称'],
            'shiiresakiShokuzaiKana'                  => $recordData['業者食材ｶﾅ名称'],
            'kigyoShokuzaiName'                       => $recordData['企業食材名称'],
            'kigyoShokuzaiKana'                       => $recordData['企業食材ｶﾅ名称'],
            'kikaku'                                  => $recordData['規格'],
            'kikakuKana'                              => $recordData['規格ｶﾅ名称'],
            'daibunruiCode'                           => $recordData['大分類CD'],
            'daibunruiName'                           => '',
            'chubunruiCode'                           => $recordData['中分類CD'],
            'chubunruiName'                           => '',
            'handlingDateStart'                       => $recordData['業者取扱開始日'],
            'handlingDateEnd'                         => $recordData['業者取扱終了日'],
            'handlingDateStart_kigyo'                 => $recordData['取扱開始日'],
            'handlingDateEnd_kigyo'                   => $recordData['取扱終了日'],
            'deliveryPatternCode'                     => $recordData['配送ﾊﾟﾀｰﾝCD'],
            'deliveryPatternCodeOriginal'             => $recordData['配送ﾊﾟﾀｰﾝCD'],
            'deliveryPatternName'                     => '',
            'optionalDeliveryPatternCodeList'         => $recordData['追加配送ﾊﾟﾀｰﾝCD一覧'],
            'optionalDeliveryPatternCodeListOriginal' => $recordData['追加配送ﾊﾟﾀｰﾝCD一覧'],
            'optionalDeliveryPatternNameList'         => $recordData['追加配送ﾊﾟﾀｰﾝ名称一覧'],
            'optionalDeliveryPatternNameListOriginal' => $recordData['追加配送ﾊﾟﾀｰﾝ名称一覧'],
            'temperatureZone'                         => $recordData['温度帯'],
            'itemInfoKanriKubun'                      => $recordData['商品情報管理区分'],
            'itemInfoKanriKubunOriginal'              => $recordData['商品情報管理区分'],
            'relatedItemInfo'                         => '1',
            'relatedItemInfoOriginal'                 => '1',
            'shokuzaiShoninRouteCode'                 => $recordData['食材承認ﾙｰﾄCD'],
            'shokuzaiShoninRouteName'                 => '',
            'honbuTanka'                              => $recordData['業者本部旧売価'],
            'tenpoTanka'                              => $recordData['業者店舗旧売価'],
            'tenpoTankaKubun'                         => $recordData['業者店舗旧単価適用区分'],
            'newTankaBeginDate'                       => $recordData['業者新単価開始日'],
            'newHonbuTanka'                           => $recordData['業者本部新売価'],
            'newTenpoTanka'                           => $recordData['業者店舗新売価'],
            'newTenpoTankaKubun'                      => $recordData['業者店舗新単価適用区分'],
            'hacchuTani'                              => $recordData['業者発注単位'],
            'hacchuTaniName'                          => '',
            'hacchuIrisu'                             => $recordData['業者発注入数'],
            'honbuTanka_kigyo'                        => $recordData['企業本部旧売価'],
            'tenpoTanka_kigyo'                        => $recordData['企業店舗旧売価'],
            'tenpoTankaKubun_kigyo'                   => $recordData['企業店舗単価適用区分'],
            'newTankaBeginDate_kigyo'                 => $recordData['企業新単価開始日'],
            'newHonbuTanka_kigyo'                     => $recordData['企業本部新単価'],
            'newTenpoTanka_kigyo'                     => $recordData['企業店舗新単価'],
            'newTenpoTankaKubun_kigyo'                => $recordData['企業店舗新単価適用区分'],
            'hacchuTani_kigyo'                        => $recordData['企業発注単位'],
            'hacchuTaniName_kigyo'                    => '',
            'hacchuIrisu_kigyo'                       => $recordData['企業発注入数'],
            'memo'                                    => $recordData['備考'],
            'memoOriginal'                            => $recordData['備考'],
            'memo_kigyo'                              => $recordData['企業備考'],
            'tankaTani'                               => $recordData['業者単価単位'],
            'tankaTaniName'                           => '',
            'tankaTani_kigyo'                         => $recordData['単価単位'],
            'tankaTaniName_kigyo'                     => '',
            'decimalHacchu'                           => $recordData['業者小数発注'],
            'decimalHacchu_kigyo'                     => $recordData['企業小数発注'],
            'taxRateKubun'                            => $recordData['消費税率区分'],
            'taxKubun'                                => $recordData['業者消費税区分'],
            'taxKubun_kigyo'                          => $recordData['消費税区分'],
            'newTaxKubunBeginDate'                    => $recordData['業者新消費税区分開始日'],
            'newTaxKubunBeginDate_kigyo'              => $recordData['新消費税区分開始日'],
            'newTaxKubun'                             => $recordData['業者新消費税区分'],
            'newTaxKubun_kigyo'                       => $recordData['新消費税区分'],
            'hacchuKubun'                             => $recordData['業者発注区分'],
            'hacchuKubun_kigyo'                       => $recordData['発注区分'],
            'butsuryuKubun'                           => $recordData['業者物流区分'],
            'butsuryuKubun_kigyo'                     => $recordData['物流区分'],
            'shokuchiKubun'                           => $recordData['諸口区分'],
            'soubahinKubun'                           => $recordData['業者相場品区分'],
            'soubahinKubun_kigyo'                     => $recordData['相場品区分'],
            'JANCode'                                 => $recordData['業者JANCD'],
            'JANCode_kigyo'                           => $recordData['JANCD'],
            'futeikanTargetKubun'                     => $recordData['不定貫対象区分'],
            'denpyoMeisaiInputTargetKubun'            => $recordData['伝票明細入力対象区分'],
            'attachmentFile1'                         => $recordData['添付ﾌｧｲﾙID1'],
            'attachmentFile2'                         => $recordData['添付ﾌｧｲﾙID2'],
            'attachmentFile3'                         => $recordData['添付ﾌｧｲﾙID3'],
            'attachmentFileName1'                     => $recordData['添付ﾌｧｲﾙ名称1'],
            'attachmentFileName2'                     => $recordData['添付ﾌｧｲﾙ名称2'],
            'attachmentFileName3'                     => $recordData['添付ﾌｧｲﾙ名称3'],
            'rejectReason'                            => '',

            'deleteDate'               => $recordData['削除予定日付'],
            'kigyoUpdateFlag'          => $recordData['企業更新ﾌﾗｸﾞ'],
            'shoninStatus'             => $recordData['承認ステータス'],
            'layerNewTankaBeginDate'   => '9999/99/99',
            'prevTankaInfoFlag'        => '0',
            'modifiedFlag'             => '',
            'tankaExistFlag_2'         => $recordData['2価存在ﾌﾗｸﾞ'],
            'tankaExistFlagOriginal_2' => $recordData['2価存在ﾌﾗｸﾞ'],
            'tankaExistFlag_3'         => $recordData['3価存在ﾌﾗｸﾞ'],
            'tankaExistFlagOriginal_3' => $recordData['3価存在ﾌﾗｸﾞ'],
        ];

        if (!empty($recordData['企業食材削除ﾌﾗｸﾞ'])) {
            $result['kigyoShokuzaiDeleteFlag'] = $recordData['企業食材削除ﾌﾗｸﾞ'];
        }
        if (!empty($recordData['却下理由'])) {
            $result['rejectReason'] = $recordData['却下理由'];
        }
        if (!empty($recordData['配送ﾊﾟﾀｰﾝ名称'])) {
            $result['deliveryPatternName'] = $recordData['配送ﾊﾟﾀｰﾝ名称'];
        }
        if (!empty($recordData['大分類名称'])) {
            $result['daibunruiName'] = $recordData['大分類名称'];
        }
        if (!empty($recordData['中分類名称'])) {
            $result['chubunruiName'] = $recordData['中分類名称'];
        }
        if (!empty($recordData['業者発注単位名称'])) {
            $result['hacchuTaniName'] = $recordData['業者発注単位名称'];
        }
        if (!empty($recordData['企業発注単位名称'])) {
            $result['hacchuTaniName_kigyo'] = $recordData['企業発注単位名称'];
        }
        if (!empty($recordData['業者単価単位名称'])) {
            $result['tankaTaniName'] = $recordData['業者単価単位名称'];
        }
        if (!empty($recordData['企業単価単位名称'])) {
            $result['tankaTaniName_kigyo'] = $recordData['企業単価単位名称'];
        }
        if (!empty($recordData['添付ﾌｧｲﾙ名称一覧'])) {
            $result['attachmentFileNameList'] = $recordData['添付ﾌｧｲﾙ名称一覧'];
        }
        if (!empty($recordData['食材承認ﾙｰﾄ名称'])) {
            $result['shokuzaiShoninRouteName'] = $recordData['食材承認ﾙｰﾄ名称'];
        }
        if ($recordData['2価存在ﾌﾗｸﾞ']) {
            $result += self::getShokuzaiDataTankaNByRecordData(2, $recordData);
        } else {
            $result += self::getDefaultShokuzaiDataTankaN(2);
        }
        if ($recordData['3価存在ﾌﾗｸﾞ']) {
            $result += self::getShokuzaiDataTankaNByRecordData(3, $recordData);
        } else {
            $result += self::getDefaultShokuzaiDataTankaN(3);
        }
        if ($recordData['FDB使用区分'] === '1') {
            $result['relatedItemInfo'] = $result['relatedItemInfoOriginal'] = $recordData['FDB企業CD'] === '0' ? '1' : '0'; // 関連商品情報区分
            $result['shohinInfo_makerCode'] = $recordData['メーカーコード'];
            $result['shohinInfo_makerPrivateCode'] = $recordData['メーカープライベートコード'];
            $result['shohinInfo_commonShohinCode'] = $recordData['共通商品コード'];
            $result['shohinInfo_shohinName'] = $recordData['FDB商品名称'];
            $result['shohinInfo_FDBFLG'] = $recordData['FDBFLG'];
            $result['shohinInfo_ITFCode'] = $recordData['ITFコード'];
            $result['shohinInfo_kigyoCode'] = $recordData['FDB企業CD'];
            if ($recordData['商品情報管理区分'] === '0') {
                //商品情報管理区分が「対象」の時のみ設定済みの商品情報を保持しておく（「対象外」の食材を更新したときに他の同一業者食材CDの設定が消えないようにするため）
                $result['shohinInfo_makerCodeOriginal'] = $recordData['メーカーコード'];
                $result['shohinInfo_makerPrivateCodeOriginal'] = $recordData['メーカープライベートコード'];
                $result['shohinInfo_commonShohinCodeOriginal'] = $recordData['共通商品コード'];
                $result['shohinInfo_shohinNameOriginal'] = $recordData['FDB商品名称'];
                $result['shohinInfo_FDBFLGOriginal'] = $recordData['FDBFLG'];
                $result['shohinInfo_ITFCodeOriginal'] = $recordData['ITFコード'];
            }
        }

        return $result;
    }

    /**
     * デフォルトのN価の設定処理
     *
     * @param int $N 2価 or 3価
     * @return array レコードデータを元にしたshokuzaiData
     */
    private
    static function getDefaultShokuzaiDataTankaN(int $N): array
    {
        return [
            "tankaDeleteNGFlag_$N"          => false,
            "honbuTanka_$N"                 => '',
            "tenpoTanka_$N"                 => '',
            "tenpoTankaKubun_$N"            => '2',
            "newTankaBeginDate_$N"          => '',
            "newHonbuTanka_$N"              => '',
            "newTenpoTanka_$N"              => '',
            "newTenpoTankaKubun_$N"         => '2',
            "hacchuTani_$N"                 => "-1",
            "hacchuTaniName_$N"             => '',
            "hacchuIrisu_$N"                => '1.000',
            "memo_$N"                       => '',
            "memoOriginal_$N"               => '',
            "honbuTanka_{$N}_kigyo"         => '0',
            "tenpoTanka_{$N}_kigyo"         => '0',
            "tenpoTankaKubun_{$N}_kigyo"    => '0',
            "newTankaBeginDate_{$N}_kigyo"  => '',
            "newHonbuTanka_{$N}_kigyo"      => '0',
            "newTenpoTanka_{$N}_kigyo"      => '0',
            "newTenpoTankaKubun_{$N}_kigyo" => '2',
            "hacchuTani_{$N}_kigyo"         => '-1',
            "hacchuTaniName_{$N}_kigyo"     => '',
            "hacchuIrisu_{$N}_kigyo"        => '1.000',
            "memo_{$N}_kigyo"               => '',
        ];
    }

    /**
     * N価の取得処理
     *
     * @param int   $N          2価 or 3価
     * @param array $recordData 食材マスタのレコードデータ
     * @return array レコードデータを元にしたshokuzaiData
     */
    private
    static function getShokuzaiDataTankaNByRecordData(int $N, array $recordData): array
    {
        $tankaN = $recordData["{$N}価単価"];
        return [
            "tankaDeleteNGFlag_$N"          => $recordData["{$N}価使用中ﾌﾗｸﾞ"],
            "honbuTanka_$N"                 => $tankaN['業者本部旧売価'],
            "tenpoTanka_$N"                 => $tankaN['業者店舗旧売価'],
            "tenpoTankaKubun_$N"            => $tankaN['業者店舗旧単価適用区分'],
            "newTankaBeginDate_$N"          => $tankaN['業者新単価開始日'],
            "newHonbuTanka_$N"              => $tankaN['業者本部新売価'],
            "newTenpoTanka_$N"              => $tankaN['業者店舗新売価'],
            "newTenpoTankaKubun_$N"         => $tankaN['業者店舗新単価適用区分'],
            "hacchuTani_$N"                 => $tankaN['業者発注単位'],
            "hacchuTaniName_$N"             => $tankaN['業者発注単位名称'],
            "hacchuIrisu_$N"                => $tankaN['業者発注入数'],
            "memo_$N"                       => $tankaN['業者備考'],
            "memoOriginal_$N"               => $tankaN['業者備考'],
            "honbuTanka_{$N}_kigyo"         => $tankaN['本部旧売価'],
            "tenpoTanka_{$N}_kigyo"         => $tankaN['店舗旧売価'],
            "tenpoTankaKubun_{$N}_kigyo"    => $tankaN['店舗旧単価適用区分'],
            "newTankaBeginDate_{$N}_kigyo"  => $tankaN['新単価開始日'],
            "newHonbuTanka_{$N}_kigyo"      => $tankaN['本部新売価'],
            "newTenpoTanka_{$N}_kigyo"      => $tankaN['店舗新売価'],
            "newTenpoTankaKubun_{$N}_kigyo" => $tankaN['店舗新単価適用区分'],
            "hacchuTani_{$N}_kigyo"         => $tankaN['発注単位'],
            "hacchuTaniName_{$N}_kigyo"     => $tankaN['発注単位名称'],
            "hacchuIrisu_{$N}_kigyo"        => $tankaN['発注入数'],
            "memo_{$N}_kigyo"               => $tankaN['備考'],
        ];
    }

    //endregion
}
