<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Master;

//インポート


/**
 * [M_食材登録ﾙｰﾙ]のアイテムクラス
 *
 * @category Item
 * @version  Rev 18.12.13 No.18_041  食材マスタ関連機能改修 新規作成 by 吉村
 */
class ShokuzaiRuleMaster
{
    //region 定数
    //region 設定有無区分
    /** 設定有無区分・1:指定なし */
    Const SETTING_NONE = "1";
    /** 設定有無区分・2:指定あり */
    Const SETTING_EXISTS = "2";
    //endregion

    //region 食材中分類入力制御
    /** 食材中分類入力制御・1:設定不可 */
    Const CHUBUNRUI_DISABLE = "1";
    /** 食材中分類入力制御・2:設定必須 */
    Const CHUBUNRUI_REQUIRED = "2";
    /** 食材中分類入力制御・3:設定任意 */
    Const CHUBUNRUI_OPTIONAL = "3";
    //endregion

    //region 自動付番区分
    /** 自動付番区分・1:自動付番しない */
    Const AUTO_NUMBER_NONE = "1";
    /** 自動付番区分・2:使用コード範囲にしたがって自動付番する */
    Const AUTO_NUMBER_RANGE = "2";
    /** 自動付番区分・3:頭文字 + 業者食材コード で自動付番する */
    Const AUTO_NUMBER_PREFIX = "3";
    //endregion
    //endregion


    //region フィールド
    /** @var array [M_食材登録ﾙｰﾙ]のレコードデータ */
    private $data;
    //endregion


    //region コンストラクタ
    /**
     * コンストラクタ。
     *
     * このクラスはShokuzaiRuleMasterDao->selectShokuzaiRuleMaster()で生成される前提。
     *
     * @param array $data [M_食材登録ﾙｰﾙ]のレコードデータ
     */
    public function __construct(array $data)
    {
        if (!$data) {
            //既定値で初期化
            $data = [
                '企業CD'           => '0',
                '仕入先CD'          => '0',
                '企業食材CD桁数区分'     => '1',
                '企業食材CD桁数'       => '0',
                '企業食材CD頭文字区分'    => '1',
                '企業食材CD頭文字'      => '',
                '使用コード範囲区分'      => '1',
                '使用コード範囲開始'      => '',
                '使用コード範囲終了'      => '',
                '自動付番区分'         => '1',
                '食材名称登録ルール'      => '',
                '新規登録権限区分'       => '3',
                '更新権限区分'         => '3',
                '企業食材CD入力制御'     => '3',
                '企業食材名称入力制御'     => '3',
                '企業食材ｶﾅ名称入力制御'   => '3',
                '規格入力制御'         => '3',
                '食材大分類入力制御'      => '3',
                '食材大分類入力制御初期値区分' => '1',
                '食材大分類入力制御初期値'   => '0',
                '食材中分類入力制御'      => '3',
                '食材中分類入力制御初期値区分' => '1',
                '食材中分類入力制御初期値'   => '0',
                '企業規格委任区分'       => '1',
                '業者食材CD承認通知'     => '1',
                '業者食材名称承認通知'     => '1',
                '業者食材ｶﾅ名称承認通知'   => '1',
                '規格承認通知'         => '2',
                '規格ｶﾅ承認通知'       => '1',
                '配送ﾊﾟﾀｰﾝ承認通知'    => '1',
                '相場品の売価変更承認通知'   => '1',
                '商品情報管理更新権限区分'   => '3',
                '添付ﾌｧｲﾙ編集権限区分'   => '3',
                '食材中分類必須区分'      => '0',
                'ﾕｰｻﾞID'         => '',
                '更新日付'           => '',
            ];
        }
        $this->data = $data;
    }
    //endregion


    //region データ参照用メソッド
    /**
     * 汎用の値参照用メソッド。
     *
     * @param string $name [M_食材登録ﾙｰﾙ]の項目名
     * @return string 値
     */
    public function get(string $name): string
    {
        return $this->data[$name];
    }

    /**
     * 中分類が設定必須かどうか
     *
     * @return bool 設定必須の場合、true
     */
    public function isRequiredChubunrui(): bool
    {
        return $this->data['食材中分類入力制御'] === self::CHUBUNRUI_REQUIRED;
    }

    /**
     * 自動付番するかどうか
     *
     * @return bool 自動付番する場合、true
     */
    public function isAutoNumber(): bool
    {
        return $this->data['自動付番区分'] !== self::AUTO_NUMBER_NONE;
    }

    /**
     * 使用コード範囲にしたがって自動付番するかどうか
     *
     * @return bool 使用コード範囲にしたがって自動付番する場合、true
     */
    public function isAutoNumberRange(): bool
    {
        return $this->data['自動付番区分'] === self::AUTO_NUMBER_RANGE;
    }

    /**
     * 業者食材CDで自動付番するかどうか
     *
     * @return bool 業者食材CDで自動付番する場合、true
     */
    public function isAutoNumberPrefix(): bool
    {
        return $this->data['自動付番区分'] === self::AUTO_NUMBER_PREFIX;
    }

    /**
     * 使用コード範囲指定が有効化どうか
     *
     * @return bool true:有効、false:無効
     */
    public function isCodeRange(): bool
    {
        return $this->data['使用コード範囲区分'] === self::SETTING_EXISTS;
    }

    /**
     * 企業食材CDプレフィックスの取得
     *
     * @return string 企業食材CDプレフィックス
     */
    public function getShokuzaiCodePrefix(): string
    {
        if ($this->data['企業食材CD頭文字区分'] === self::SETTING_EXISTS) {
            return $this->data['企業食材CD頭文字'];
        } else {
            return '';
        }
    }

    /**
     * 企業食材CDプレフィックス桁数の取得
     *
     * @return int 桁数
     */
    public function getShokuzaiCodePrefixLength(): int
    {
        return strlen($this->getShokuzaiCodePrefix());
    }

    /**
     * 企業食材CD桁数に指定があるか
     *
     * @return bool true:指定あり、false:指定なし
     */
    public function hasShokuzaiCodeLength(): bool
    {
        return $this->data['企業食材CD桁数区分'] === self::SETTING_EXISTS;
    }

    /**
     * 企業食材CDサフィックスの桁数の取得
     *
     * @return int 桁数
     */
    public function getShokuzaiCodeSuffixLength(): int
    {
        if ($this->data['企業食材CD桁数区分'] === self::SETTING_EXISTS) {
            $temp = (int)$this->data['企業食材CD桁数'];
        } else {
            $temp = 13;
        }
        return $temp - $this->getShokuzaiCodePrefixLength();
    }

    /**
     * 企業食材CD（From）の取得
     *
     * @return string 企業食材CD（From）
     */
    public function getShokuzaiCodeFrom(): string
    {
        if ($this->data['企業食材CD頭文字区分'] === self::SETTING_EXISTS) {
            return $this->data['企業食材CD頭文字'] . $this->data['使用コード範囲開始'];
        } else {
            return $this->data['使用コード範囲開始'];
        }
    }

    /**
     * 企業食材CD（To）の取得
     *
     * @return string 企業食材CD（To）
     */
    public function getShokuzaiCodeTo(): string
    {
        if ($this->data['企業食材CD頭文字区分'] === self::SETTING_EXISTS) {
            return $this->data['企業食材CD頭文字'] . $this->data['使用コード範囲終了'];
        } else {
            return $this->data['使用コード範囲終了'];
        }
    }

    /**
     * 企業食材CD（検索用パターン）の取得
     *
     * @return string 企業食材CD（検索用パターン）
     */
    public function getShokuzaiCodePattern(): string
    {
        $shokuzaiCodePattern = $this->getShokuzaiCodePrefix();
        for ($index = 0; $index < $this->getShokuzaiCodeSuffixLength(); $index++) {
            $shokuzaiCodePattern .= '[0-9]';
        }
        return $shokuzaiCodePattern;
    }

    /**
     * [M_食材登録ﾙｰﾙ]情報をJavaScript向け配列データで返却するメソッド。
     *
     * @return array [M_食材登録ﾙｰﾙ]情報のJavaScript向け配列データ
     */
    public function getJsArrayData(): array
    {
        return [
            'kigyoCode'                          => $this->data['企業CD'],
            'shiiresakiCode'                     => $this->data['仕入先CD'],
            'kigyoShokuzaiCodeDigitKubun'        => $this->data['企業食材CD桁数区分'],
            'kigyoShokuzaiCodeDigit'             => $this->data['企業食材CD桁数'],
            'kigyoShokuzaiCodePrefixKubun'       => $this->data['企業食材CD頭文字区分'],
            'kigyoShokuzaiCodePrefix'            => $this->data['企業食材CD頭文字'],
            'useCodeRangeKubun'                  => $this->data['使用コード範囲区分'],
            'useCodeRangeFrom'                   => $this->data['使用コード範囲開始'],
            'useCodeRangeTo'                     => $this->data['使用コード範囲終了'],
            'autoNumberKubun'                    => $this->data['自動付番区分'],
            'shokuzaiNameRegisterRule'           => $this->data['食材名称登録ルール'],
            'authorityInsert'                    => $this->data['新規登録権限区分'],
            'authorityUpdate'                    => $this->data['更新権限区分'],
            'inputControl_KigyoShokuzaiCode'     => $this->data['企業食材CD入力制御'],
            'inputControl_KigyoShokuzaiName'     => $this->data['企業食材名称入力制御'],
            'inputControl_KigyoShokuzaiKana'     => $this->data['企業食材ｶﾅ名称入力制御'],
            'inputControl_Kikaku'                => $this->data['規格入力制御'],
            'inputControl_Daibunrui'             => $this->data['食材大分類入力制御'],
            'inputControlDefaultKubun_Daibunrui' => $this->data['食材大分類入力制御初期値区分'],
            'inputControlDefault_Daibunrui'      => $this->data['食材大分類入力制御初期値'],
            'inputControl_Chubunrui'             => $this->data['食材中分類入力制御'],
            'inputControlDefaultKubun_Chubunrui' => $this->data['食材中分類入力制御初期値区分'],
            'inputControlDefault_Chubunrui'      => $this->data['食材中分類入力制御初期値'],
            'kigyoKikakuTrustKubun'              => $this->data['企業規格委任区分'],
            'approvalNotice_GyoshaShokuzaiCode'  => $this->data['業者食材CD承認通知'],
            'approvalNotice_GyoshaShokuzaiName'  => $this->data['業者食材名称承認通知'],
            'approvalNotice_GyoshaShokuzaiKana'  => $this->data['業者食材ｶﾅ名称承認通知'],
            'approvalNotice_Kikaku'              => $this->data['規格承認通知'],
            'approvalNotice_KikakuKana'          => $this->data['規格ｶﾅ承認通知'],
            'approvalNotice_DeliveryPattern'     => $this->data['配送ﾊﾟﾀｰﾝ承認通知'],
            'approvalNotice_Soubahin'            => $this->data['相場品の売価変更承認通知'],
            'authorityUpdate_ItemInfoKanri'      => $this->data['商品情報管理更新権限区分'],
            'authorityEdit_AttachmentFile'       => $this->data['添付ﾌｧｲﾙ編集権限区分'],
            'required_Chubunrui'                 => $this->data['食材中分類必須区分'],
            'shokuzaiCodeSuffixLength'           => $this->getShokuzaiCodeSuffixLength(),
        ];
    }

    /**
     * [M_食材登録ﾙｰﾙ]情報をJSON 形式文字列データで返却するメソッド。
     *
     * @return string [M_食材登録ﾙｰﾙ]情報のJSON 形式文字列
     */
    public function getJsonEncoded(): string
    {
        return json_encode($this->getJsArrayData());
    }

    /**
     * 企業食材CDの入力が不可かどうか
     *
     * @return bool 企業食材CD入力制御が1（入力不可）の場合にtrue
     */
    public function isKigyoOnly_inputKigyoShokuzaiCode(): bool
    {
        return $this->data['企業食材CD入力制御'] === '1';

    }

    /**
     * 商品情報管理更新権限区分が仕入先側で変更不可かどうか
     *
     * @return bool 商品情報管理更新権限区分が1（企業でのみ許可する）の場合にtrue
     */
    public function isKigyoOnly_changeAuthorityUpdate_itemInfoKanri(): bool
    {
        return $this->data['商品情報管理更新権限区分'] === '1';
    }

    /**
     * 添付ﾌｧｲﾙ編集権限区分が仕入先側で変更不可かどうか
     *
     * @return bool 添付ﾌｧｲﾙ編集権限区分が1（企業でのみ許可する）の場合にtrue
     */
    public function isKigyoOnly_changeAuthorityEdit_attachmentFile(): bool
    {
        return $this->data['添付ﾌｧｲﾙ編集権限区分'] === '1';
    }

    /**
     * 相場品の売価変更承認通知が不要かどうか
     *
     * @return bool 相場品の売価変更承認通知が1:不要の場合にtrue
     */
    public function isApprovalNotice_soubahinTankaChange(): bool
    {
        return $this->data['相場品の売価変更承認通知'] === '1';
    }

    /**
     * 業者食材CDにて承認通知があるかどうか
     *
     * @return bool 通知ありの場合にtrue
     */
    public function isApprovalNotice_GyoshaShokuzaiCode(): bool
    {
        return $this->data['業者食材CD承認通知'] === '2';
    }

    /**
     * 業者食材名称にて承認通知があるかどうか
     *
     * @return bool 通知ありの場合にtrue
     */
    public function isApprovalNotice_GyoshaShokuzaiName(): bool
    {
        return $this->data['業者食材名称承認通知'] === '2';
    }

    /**
     * 業者食材ｶﾅ名称にて承認通知があるかどうか
     *
     * @return bool 通知ありの場合にtrue
     */
    public function isApprovalNotice_GyoshaShokuzaiKana(): bool
    {
        return $this->data['業者食材ｶﾅ名称承認通知'] === '2';
    }

    /**
     * 規格にて承認通知があるかどうか
     *
     * @return bool 通知ありの場合にtrue
     */
    public function isApprovalNotice_Kikaku(): bool
    {
        return $this->data['規格承認通知'] === '2';
    }

    /**
     * 規格ｶﾅにて承認通知があるかどうか
     *
     * @return bool 通知ありの場合にtrue
     */
    public function isApprovalNotice_KikakuKana(): bool
    {
        return $this->data['規格ｶﾅ承認通知'] === '2';
    }

    /**
     * 配送ﾊﾟﾀｰﾝにて承認通知があるかどうか
     *
     * @return bool 通知ありの場合にtrue
     */
    public function isApprovalNotice_DeliveryPattern(): bool
    {
        return $this->data['配送ﾊﾟﾀｰﾝ承認通知'] === '2';
    }

    //endregion
}