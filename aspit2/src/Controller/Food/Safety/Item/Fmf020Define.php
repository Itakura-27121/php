<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Item;

//インポート
use App\Common\Enum\Food\Safety\MasterKeyCode;

/**
 * 「商品情報登録」画面用の定義情報管理用アイテムクラス。
 *
 * TODO: 各〇〇情報をアイテムクラス化する場合、そっちに移動する関数があると思う
 *
 * @category Item
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
class Fmf020Define
{
    //region 遷移元定数
    /** メニュー */
    const FROM_PAGE_MENU = 'menu';
    /** 業者食材マスタ */
    const FROM_PAGE_TMF210 = 'tmf210';
    /** 企業食材マスタ */
    const FROM_PAGE_TMF430 = 'tmf430';
    /** 商品データ照会 */
    const FROM_PAGE_FMF050 = 'fmf050';
    //endregion

    //region VIEWタイプ定数
    /** 入力画面 */
    const VIEW_TYPE_INPUT = '0';
    /** 入力画面（更新） */
    const VIEW_TYPE_UPDATE = '1';
    /** 確認画面 */
    const VIEW_TYPE_CONFIRM = '2';
    /** 確認画面（入力後） */
    const VIEW_TYPE_RECONFIRM = '3';
    /** 公開設定画面 */
    const VIEW_TYPE_PUBLISH = '6';
    /** 完了画面 */
    const VIEW_TYPE_COMPLETE = '9';
    /** 一時保存データ読込画面 */
    const VIEW_TYPE_TEMP = '10';
    /** 承認画面 */
    const VIEW_TYPE_SHONIN = '20';
    //endregion

    /**
     * 遷移元が食材マスタ判定
     * TODO: サンプル関数
     *
     * @param string $from 遷移元
     * @return bool 食材マスタから遷移した場合true
     */
    public static function isFromTMF(string $from): bool
    {
        switch ($from) {
            case self::FROM_PAGE_TMF210:
            case self::FROM_PAGE_TMF430:
                return true;
            default:
                return false;
        }
    }

    /**
     * 表示項目絞り込みリストの取得処理
     *
     * @param string $prefix      nameプレフィックス
     * @param array  $requestData リクエストデータ
     * @return array 表示項目絞り込みリスト
     */
    public static function getFilterColumns(string $prefix, array $requestData): array
    {
        $labelList = [
            '業務用商品（基本）',
            '業務用商品（品質）',
            '家庭用商品（基本）',
            '家庭用商品（品質）',
            '酒類（基本）',
            '必須項目',
            'カテゴリーなし',
            'PITS標準項目',
        ];
        return array_map(function ($label, $index) use ($prefix, $requestData) {
            $name = "{$prefix}_$index";
            return [
                'name'    => $name,
                'label'   => $label,
                'checked' => $requestData[$name] ? 1 : 0,
            ];
        }, $labelList, range(1, count($labelList)));
    }

    /**
     * 画像情報のタブ内カテゴリCDリストの取得処理
     *
     * @return array 画像情報カテゴリCDリスト（タブ内）
     */
    public static function getCategoriesInImageTab(): array
    {
        return [
            'G01' => '外観情報',
            'G02' => '棚割画像(正面)',
            'G03' => '棚割画像(上面)',
            'G04' => '棚割画像(右側面)',
            'G05' => '棚割画像(左側面)',
            'G06' => '棚割画像(裏面)',
            'G07' => '棚割画像(底面)',
            'G08' => '高精細画像',
            'G09' => '製造工程図',
            'G10' => '品質規格と管理基準',
            'G11' => 'ケース外観画像',
            'G12' => '調理済み外観画像',
            'G13' => '原型バラ画像',
            'G99' => 'その他添付',
        ];
    }

    /**
     * 項目連番の非活性判定処理
     *
     * TODO: ASPコピペ
     * TODO: 判定はこれがベストか？
     *　TODO:見直し予定 → Fmf020FdbDataに移動
     *
     * @param string $masterKey ﾏｽﾀ識別CD
     * @param string $number    項目連番
     * @param bool   $isUpdate  更新フラグ
     * @param bool   $isMaker   メーカーログオン
     * @return bool true:活性／false:非活性
     */
    public static function isDisabledColumn(string $masterKey, string $number, bool $isUpdate, bool $isMaker): bool
    {
        $disabled = false;

        //・必ず非活性になる項目
        switch ($masterKey) {
            case MasterKeyCode::SHOHIN:
                $disabled = in_array($number, [15, 54, 61, 66, 69, 70, 91, 92, 93, 109, 133, 313, 340, 354]);
                break;
            case MasterKeyCode::ITF:
                $disabled = in_array($number, [8, 86, 87, 92]);
                break;
            case MasterKeyCode::UCHIWAKE:
                break;
            case MasterKeyCode::IMAGE:
                $disabled = $number == 27;
                break;
        }
        //・更新の場合、キー項目が非活性
        if ($isUpdate) {
            switch ($masterKey) {
                case MasterKeyCode::SHOHIN:
                case MasterKeyCode::UCHIWAKE:
                case MasterKeyCode::IMAGE:
                    $disabled = in_array($number, [0, 1, 2, 3]);
                    break;
                case MasterKeyCode::ITF:
                    $disabled = in_array($number, [1, 2, 3, 4]);
                    break;
            }
        }
        //・メーカーログインの場合、メーカー情報が非活性
        if ($isMaker) {
            switch ($masterKey) {
                case MasterKeyCode::SHOHIN:
                    $disabled = in_array($number, [1, 2, 73, 74]);
                    break;
                case MasterKeyCode::ITF:
                    $disabled = in_array($number, [2, 3]);
                    break;
                case MasterKeyCode::UCHIWAKE:
                case MasterKeyCode::IMAGE:
                    $disabled = in_array($number, [1, 2]);
                    break;
            }
        }
        return $disabled;
    }

    /**
     * 表入力ボタンを表示する項目連番の判定処理
     *
     * TODO: ASPコピペ
     * TODO: 判定はこれがベストか？
     *　TODO:見直し予定 → Fmf020FdbDataに移動
     *
     * @param string $masterKey ﾏｽﾀ識別CD
     * @param string $number    項目連番
     * @return bool true:表入力表示／false:表示しない
     */
    public static function isInputInTableLayer(string $masterKey, string $number): bool
    {
        if ($masterKey === MasterKeyCode::SHOHIN) {
            if (in_array($number, [309, 310])) { //使用資材
                return true;
            }
            if (in_array($number, [366, 367, 368])) { //品質規格
                return true;
            }
            if (in_array($number, [336, 337, 338])) { //産地表示
                return true;
            }
            if (in_array($number, [351, 352])) { //原材料
                return true;
            }
        }
        return false;
    }
}
