<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Master\BrandKubun;
use App\Common\Enum\Food\Master\ButsuryuKubun;
use App\Common\Enum\Food\Master\DecimalHacchu;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Enum\Food\Master\ExpensesKubun;
use App\Common\Enum\Food\Master\FuteikanTargetKubun;
use App\Common\Enum\Food\Master\HacchuKubun;
use App\Common\Enum\Food\Master\HanseihinKubun;
use App\Common\Enum\Food\Master\InfoKanriKubun;
use App\Common\Enum\Food\Master\KowakeTargetFlag;
use App\Common\Enum\Food\Master\LossKanriTargetKubun;
use App\Common\Enum\Food\Master\ShiireKubun;
use App\Common\Enum\Food\Master\ShokuchiKubun;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\Master\SoubahinKubun;
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Enum\Food\Master\TaxKubun;
use App\Common\Enum\Food\Master\TaxRateKubun;
use App\Common\Enum\Food\Master\TemperatureZone;
use App\Common\Utility\DateTimeUtility;


/**
 * 「企業食材一覧」画面の項目の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 23.5.9   V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 25.9.1  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */
class Tmf480ColumnDefine
{
    /**
     * 項目毎の'left or right or center'を返却する。
     *
     * @return array 項目毎の'left or right or center'
     */
    public static function getColumnAlignInfo(): array
    {
        return [
            '承認ｽﾃｰﾀｽ'               => 'center',
            '企業CD'                  => 'right',
            '企業略称'                => 'left',
            '企業食材CD'              => 'left',
            '企業食材名称'            => 'left',
            '企業食材ｶﾅ名称'          => 'left',
            '半製品区分'              => 'center',
            '大分類CD'                => 'right',
            '大分類名称'              => 'left',
            '中分類CD'                => 'right',
            '中分類名称'              => 'left',
            '業者CD'                  => 'right',
            '業者名称'                => 'left',
            '業者食材CD'              => 'left',
            '業者食材名称'            => 'left',
            '業者食材ｶﾅ名称'          => 'left',
            '規格'                    => 'left',
            '規格ｶﾅ名称'              => 'left',
            '取扱開始日'              => 'center',
            '取扱終了日'              => 'center',
            '本部旧売価'              => 'right',
            '店舗旧売価'              => 'right',
            '店舗旧単価適用区分'      => 'right',
            '新単価開始日'            => 'center',
            '本部新売価'              => 'right',
            '店舗新売価'              => 'right',
            '店舗新単価適用区分'      => 'right',
            '単価単位'                => 'right',
            '単価単位名称'            => 'left',
            '発注入数'                => 'right',
            '発注単位'                => 'right',
            '発注単位名称'            => 'left',
            '消費税区分'              => 'center',
            '発注区分'                => 'center',
            '物流区分'                => 'center',
            '諸口区分'                => 'center',
            '相場品区分'              => 'center',
            'JANCD'                   => 'left',
            '配送ﾊﾟﾀｰﾝCD'             => 'right',
            '配送区分'                => 'left',
            '配送部門CD'              => 'right',
            '配送部門名称'            => 'left',
            '調理単位CD'              => 'right',
            '調理単位名称'            => 'left',
            '調理倍率'                => 'right',
            '廃棄率'                  => 'right',
            '仕入区分'                => 'center',
            '経費区分'                => 'center',
            '棚番CD'                  => 'right',
            '棚番名称'                => 'left',
            '商品区分'                => 'left',
            '自社管理項目'            => 'left',
            'ロス管理対象区分'          => 'left',
            '本部配送ﾊﾟﾀｰﾝCD'         => 'right',
            '本部在庫単位'            => 'right',
            '本部在庫単位名称'        => 'left',
            '本部発注単位'            => 'right',
            '本部発注単位名称'        => 'left',
            '本部入数'                => 'right',
            '振替単価'                => 'right',
            '振替単価適用区分'        => 'center',
            '新振替単価開始日'        => 'center',
            '新振替単価'              => 'right',
            '新振替単価適用区分'      => 'center',
            '半製品原価'              => 'right',
            '新半製品開始日'          => 'center',
            '新半製品原価'            => 'right',
            '業者本部旧売価'          => 'right',
            '業者店舗旧売価'          => 'right',
            '業者店舗旧単価適用区分'  => 'right',
            '業者新単価開始日'        => 'center',
            '業者本部新売価'          => 'right',
            '業者店舗新売価'          => 'right',
            '業者店舗新単価適用区分'  => 'right',
            '業者単価単位'            => 'right',
            '業者発注入数'            => 'right',
            '業者発注単位'            => 'left',
            '業者消費税区分'          => 'center',
            '業者発注区分'            => 'center',
            '業者物流区分'            => 'center',
            '業者相場品区分'          => 'center',
            '業者JANCD'               => 'left',
            '本部旧売価2'             => 'right',
            '店舗旧売価2'             => 'right',
            '店舗旧単価適用区分2'     => 'right',
            '本部新売価2'             => 'right',
            '店舗新売価2'             => 'right',
            '店舗新単価適用区分2'     => 'right',
            '発注入数2'               => 'right',
            '発注単位2'               => 'right',
            '発注単位名称2'           => 'left',
            '業者本部旧売価2'         => 'right',
            '業者店舗旧売価2'         => 'right',
            '業者店舗旧単価適用区分2' => 'right',
            '業者本部新売価2'         => 'right',
            '業者店舗新売価2'         => 'right',
            '業者店舗新単価適用区分2' => 'right',
            '業者発注入数2'           => 'right',
            '業者発注単位2'           => 'right',
            '本部旧売価3'             => 'right',
            '店舗旧売価3'             => 'right',
            '店舗旧単価適用区分3'     => 'right',
            '本部新売価3'             => 'right',
            '店舗新売価3'             => 'right',
            '店舗新単価適用区分3'     => 'right',
            '発注入数3'               => 'right',
            '発注単位3'               => 'right',
            '発注単位名称3'           => 'left',
            '業者本部旧売価3'         => 'right',
            '業者店舗旧売価3'         => 'right',
            '業者店舗旧単価適用区分3' => 'right',
            '業者本部新売価3'         => 'right',
            '業者店舗新売価3'         => 'right',
            '業者店舗新単価適用区分3' => 'right',
            '業者発注入数3'           => 'right',
            '業者発注単位3'           => 'right',
            '追加配送ﾊﾟﾀｰﾝCD1'        => 'right',
            '追加配送ﾊﾟﾀｰﾝCD2'        => 'right',
            '追加配送ﾊﾟﾀｰﾝCD3'        => 'right',
            '追加配送ﾊﾟﾀｰﾝCD4'        => 'right',
            '本部追加配送ﾊﾟﾀｰﾝCD1'    => 'right',
            '本部追加配送ﾊﾟﾀｰﾝCD2'    => 'right',
            '本部追加配送ﾊﾟﾀｰﾝCD3'    => 'right',
            '本部追加配送ﾊﾟﾀｰﾝCD4'    => 'right',
            '小数発注'                => 'center',
            '業者小数発注'            => 'center',
            '備考'                    => 'left',
            '業者備考'                => 'left',
            '配送ﾊﾟﾀｰﾝ名称'           => 'left',
            '追加配送ﾊﾟﾀｰﾝ名称1'      => 'left',
            '追加配送ﾊﾟﾀｰﾝ名称2'      => 'left',
            '追加配送ﾊﾟﾀｰﾝ名称3'      => 'left',
            '追加配送ﾊﾟﾀｰﾝ名称4'      => 'left',
            '本部配送ﾊﾟﾀｰﾝ名称'       => 'left',
            '本部追加配送ﾊﾟﾀｰﾝ名称1'  => 'left',
            '本部追加配送ﾊﾟﾀｰﾝ名称2'  => 'left',
            '本部追加配送ﾊﾟﾀｰﾝ名称3'  => 'left',
            '本部追加配送ﾊﾟﾀｰﾝ名称4'  => 'left',
            '業者単価単位名称'        => 'left',
            '業者発注単位名称'        => 'left',
            '業者発注単位名称2'       => 'left',
            '業者発注単位名称3'       => 'left',
            '備考2'                   => 'left',
            '業者備考2'               => 'left',
            '備考3'                   => 'left',
            '業者備考3'               => 'left',
            '商品情報管理区分'        => 'center',
            '小分け対象区分'           => 'center',
            '温度帯'                  => 'center',
            '不定貫対象区分'          => 'center',
            '伝票明細入力対象区分'    => 'center',
            '消費税率区分'            => 'center',
            '新消費税区分開始日'      => 'center',
            '業者新消費税区分開始日'  => 'center',
            '新消費税区分'            => 'center',
            '業者新消費税区分'        => 'center',
            '食材承認ルートCD'           => 'right',
            '食材承認ルート名'           => 'left',
            '相場品初期単価'          => 'right',
            '調理単位2CD'             => 'right',
            '調理単位2名称'           => 'left',
            '調理倍率2'               => 'right',
            '廃棄率2'                 => 'right',
            '調理単位3CD'             => 'right',
            '調理単位3名称'           => 'left',
            '調理倍率3'               => 'right',
            '廃棄率3'                 => 'right',
            '添付ﾌｧｲﾙID1'             => 'right',
            '添付ﾌｧｲﾙ名称1'           => 'left',
            '添付ﾌｧｲﾙID2'             => 'right',
            '添付ﾌｧｲﾙ名称2'           => 'left',
            '添付ﾌｧｲﾙID3'             => 'right',
            '添付ﾌｧｲﾙ名称3'           => 'left',
        ];
    }

    /**
     * 行データを元にCSSのclassを取得する処理。
     *
     * 行の色指定用。
     *
     * @param array $row 行データ
     * @return string CSSのclass
     */
    public static function getCssClass(array $row): string
    {
        $today = date_create_immutable('today')->format(DateTimeUtility::DATE);
        //※上から順に判定優先度が高い
        switch (true) {
            case $row['削除予定日付'] !== '9999/99/99':
                //削除予定
                return "shokuzai-cell-delete";

            case $row['取扱終了日'] < $today:
                //使用不可食材（その１）
                return "shokuzai-cell-prohibited";

            case $row['店舗別食材終了日'] < $today:
            case $row['食材設定FLG'] !== '0':
            case $row['仕入先選択FLG'] === '0':
                //全店未使用
                return "shokuzai-cell-unused";

            case $row['単価ｱﾝﾏｯﾁ区分'] === '1':
                //アンマッチ（企業・仕入先の単価など）
                return "shokuzai-cell-unmatched";

            case $row['承認ｽﾃｰﾀｽ'] === ShoninStatus::REJECTED_INSERT:
            case $row['承認ｽﾃｰﾀｽ'] === ShoninStatus::REJECTED_UPDATE:
                //却下
                return "shokuzai-cell-rejected";

            case $row['承認ｽﾃｰﾀｽ'] === ShoninStatus::UNAPPROVED_INSERT:
            case $row['承認ｽﾃｰﾀｽ'] === ShoninStatus::UNAPPROVED_UPDATE:
            case $row['承認ｽﾃｰﾀｽ'] === ShoninStatus::FIRST_APPROVED_INSERT:
            case $row['承認ｽﾃｰﾀｽ'] === ShoninStatus::FIRST_APPROVED_UPDATE:
            case $row['承認ｽﾃｰﾀｽ'] === ShoninStatus::REMANDED_INSERT:
            case $row['承認ｽﾃｰﾀｽ'] === ShoninStatus::REMANDED_UPDATE:
                //未承認（※一次承認済や差し戻しも未承認扱い）
                return "shokuzai-cell-unapproved";

            case $row['使用区分'] === '0':
                //使用不可食材（その２）
                return "shokuzai-cell-prohibited";

            default:
                //通常
                return "shokuzai-cell-normal";
        }
    }

    /**
     * 渡された処理ステータスから処理ステータスのCSSのclassを返す
     *
     * @param string $shoriStatus 処理ステータス
     * @return string 処理ステータスの色クラス名
     */
    public static function getStatusColorClass($shoriStatus): string
    {
        if ($shoriStatus < LStatusCode::SUCCESSFUL) {
            return "status-processing";
        } elseif ($shoriStatus === LStatusCode::SUCCESSFUL) {
            //100：正常終了
            return "";
        } else {
            return "status-processing-error";
        }
    }

    /**
     * 渡されたダウンロード処理ステータスから処理ステータスの表示名称を返す
     *
     * @param string $shoriStatus 処理ステータス
     * @return string 処理ステータス名
     */
    public static function getDownloadStatusName($shoriStatus): string
    {
        if ($shoriStatus < LStatusCode::SUCCESSFUL) {
            return "処理中";
        } else {
            switch ($shoriStatus) {
                case LStatusCode::SUCCESSFUL:
                    return "正常終了";
                case LStatusCode::NO_DATA:
                    return "抽出データ無し";
                case LStatusCode::TIMEOUT_ERROR:
                    return "時間切れ";
                default:
                    return "異常終了";
            }
        }
    }

    /**
     * 渡されたアップロード処理ステータスから処理ステータスの表示名称を返す
     *
     * @param string $shoriStatus 処理ステータス
     * @return string 処理ステータス名
     */
    public static function getUploadStatusName($shoriStatus): string
    {
        if ($shoriStatus < LStatusCode::SUCCESSFUL) {
            return "処理中";
        } else {
            switch ($shoriStatus) {
                case LStatusCode::SUCCESSFUL: //100
                    return "正常終了";
                case "101":
                    return "エラーデータ有";
                case "102":
                    return "ファイルフォーマットエラー";
                default:
                    return "異常終了";
            }
        }
    }

    /**
     * 指定項目について、行データから値を取り出し整形して返却する処理。
     * @param string $columnName テーブル項目名
     * @param array  $row        行データ
     * @param int    $key        行のキー
     * @return string 整形後の文字列
     */
    public static function formatValue(string $columnName, array $row, int $key = -1): string
    {
        $value = self::convertValue($columnName, $row);
        if ($columnName === '企業食材CD' || $columnName === '企業食材名称') {
            $shoninStatus = $row['承認ｽﾃｰﾀｽ'];
            if ($shoninStatus === ShoninStatus::APPROVED || $shoninStatus === ShoninStatus::CONFIRMED) {
                //リンク表示にする
                return '<span class="link-text" data-key="' . $key . '">' . h($value) . '</span>';
            }
            return h($value);
        } else {
            if (is_numeric($value)) {
                $number = (float)$value;
                if (strContains($columnName, '旧売価') ||
                    strContains($columnName, '新売価') ||
                    strContains($columnName, '振替単価') ||
                    $columnName === '半製品原価' ||
                    $columnName === '新半製品原価' ||
                    $columnName === '相場品初期単価') {
                    //単価
                    return number_format($number, 2, '.', ',');
                } else if (strContains($columnName, '入数') || strContains($columnName, '調理倍率')) {
                    //入数・調理倍率
                    return number_format($number, 3, '.', ',');
                } else if (strContains($columnName, '廃棄率')) {
                    //廃棄率
                    return number_format($number, 1, '.', ',');
                }
            }
        }
        return h($value);
    }

    /**
     * 指定項目について、行データから値を取り出し変換して返却する処理。
     *
     * @param string $columnName テーブル項目名
     * @param array  $row        行データ
     * @return string 整形後の文字列
     */
    private static function convertValue(string $columnName, array $row): string
    {
        if (array_key_exists($columnName, $row)) {
            $value = $row[$columnName];
        } else {
            return '';
        }
        if (is_null($value)) {
            $value = '';
        }

        switch ($columnName) {
            case '承認ｽﾃｰﾀｽ':
                switch ($value) {
                    case ShoninStatus::UNAPPROVED_INSERT:
                    case ShoninStatus::UNAPPROVED_UPDATE:
                    case ShoninStatus::FIRST_APPROVED_INSERT:
                    case ShoninStatus::FIRST_APPROVED_UPDATE:
                    case ShoninStatus::REMANDED_INSERT:
                    case ShoninStatus::REMANDED_UPDATE:
                        return '未';
                    case ShoninStatus::REJECTED_INSERT:
                    case ShoninStatus::REJECTED_UPDATE:
                        return '却';
                    case ShoninStatus::APPROVED:
                    case ShoninStatus::CONFIRMED:
                    default:
                        return '';
                }
            case '半製品区分':
                return HanseihinKubun::getText($value);
            case '中分類CD':
                if (!$value) {
                    return '';
                }
                return $value;
            case '取扱開始日':
                if ($value === '0000/00/00') {
                    return '';
                }
                return $value;
            case '取扱終了日':
                if ($value === '9999/99/99') {
                    return '';
                }
                return $value;
            case '店舗旧単価適用区分':
                if ($row['半製品区分'] === '1') {
                    return '';
                }
                return self::formatValue('ワーク店舗旧売価', $row) . '(' . TankaKubun::getText($value) . ')';
            case '新単価開始日':
            case '本部新売価':
            case '店舗新売価':
                if ($row['新単価開始日'] === '9999/99/99') {
                    return '';
                }
                return $value;
            case '店舗新単価適用区分':
                if ($row['半製品区分'] === '1') {
                    return '';
                }
                if ($row['新単価開始日'] === '9999/99/99') {
                    return '';
                }
                return self::formatValue('ワーク店舗新売価', $row) . '(' . TankaKubun::getText($value) . ')';
            case '消費税区分':
                return TaxKubun::getText($value);
            case '発注区分':
                return HacchuKubun::getText($value);
            case '物流区分':
                return ButsuryuKubun::getText($value);
            case '諸口区分':
                return ShokuchiKubun::getText($value);
            case '相場品区分':
                if ($row['諸口区分'] === '1') {
                    return '諸口';
                }
                return SoubahinKubun::getText($value);
            case '配送区分':
                if ($row['配送区分'] === '1' && $row['配送部門CD'] === '0') {
                    return '店舗配送部門';
                } elseif ($row['配送区分'] === '0' && $row['配送部門CD'] > '0') {
                    return '特定配送部門';
                } else {
                    return '';
                }
            case '配送部門CD':
                if ($row['配送区分'] === '0' && $row['配送部門CD'] === '0') {
                    return '';
                } else {
                    return $value;
                }
            case '配送部門名称':
                if ($row['配送区分'] === '1' && $row['配送部門CD'] === '0') {
                    return '店舗配送部門';
                } elseif ($row['配送区分'] === '0' && $row['配送部門CD'] !== '0') {
                    return $value;
                } else {
                    return '';
                }
            case '仕入区分':
                return ShiireKubun::getText($value);
            case '経費区分':
                return ExpensesKubun::getText($value);
            case '棚番CD':
                if (!$value) {
                    return '';
                }
                return $value;
            case '商品区分':
                return BrandKubun::getText($value);
            case 'ロス管理対象区分':
                if (is_null($value) || $value === '') {
                    $value = '1';
                }
                return LossKanriTargetKubun::getText($value);
            case '本部配送ﾊﾟﾀｰﾝCD':
            case '本部在庫単位':
            case '本部在庫単位名称':
            case '本部発注単位':
            case '本部発注単位名称':
            case '本部入数':
            case '振替単価':
                if ($row['配送区分'] === '0' && !$row['配送部門CD']) {
                    return '';
                }
                return $value;
            case '振替単価適用区分':
                if ($row['配送区分'] === '0' && !$row['配送部門CD']) {
                    return '';
                }
                return TankaKubun::getText($value);
            case '新振替単価開始日':
            case '新振替単価':
                if ($row['配送区分'] === '0' && !$row['配送部門CD']) {
                    return '';
                }
                if ($row['新振替単価開始日'] === '9999/99/99') {
                    return '';
                }
                return $value;
            case '新振替単価適用区分':
                if ($row['配送区分'] === '0' && !$row['配送部門CD']) {
                    return '';
                }
                if ($row['新振替単価開始日'] === '9999/99/99') {
                    return '';
                }
                return TankaKubun::getText($value);
            case '半製品原価':
                if ($row['半製品区分'] === '0') {
                    return '';
                }
                return $value;
            case '新半製品開始日':
            case '新半製品原価':
                if ($row['新半製品開始日'] === '9999/99/99') {
                    return '';
                }
                return $value;
            case '業者店舗旧単価適用区分':
                if ($row['半製品区分'] === '1') {
                    return '';
                }
                return self::formatValue('ワーク業者店舗旧売価', $row) . '(' . TankaKubun::getText($value) . ')';
            case '業者新単価開始日':
            case '業者本部新売価':
            case '業者店舗新売価':
                if ($row['業者新単価開始日'] === '9999/99/99') {
                    return '';
                }
                return $value;
            case '業者店舗新単価適用区分':
                if ($row['半製品区分'] === '1') {
                    return '';
                }
                if ($row['業者新単価開始日'] === '9999/99/99') {
                    return '';
                }
                return self::formatValue('ワーク業者店舗新売価', $row) . '(' . TankaKubun::getText($value) . ')';
            case '業者消費税区分':
                return TaxKubun::getText($value);
            case '業者発注区分':
                return HacchuKubun::getText($value);
            case '業者物流区分':
                return ButsuryuKubun::getText($value);
            case '業者相場品区分':
                if ($row['諸口区分'] === '1') {
                    return '諸口';
                }
                return SoubahinKubun::getText($value);
            case '小数発注':
            case '業者小数発注':
                return DecimalHacchu::getText($value);
            case '本部配送ﾊﾟﾀｰﾝ名称':
                if ($row['配送区分'] === '0' && $row['配送部門CD'] === '0') {
                    return '';
                }
                return $value;
            case '商品情報管理区分':
                return InfoKanriKubun::getText($value);
            case '小分け対象区分':
                return KowakeTargetFlag::getText($value);
            case '温度帯':
                return TemperatureZone::getText($value);
            case '不定貫対象区分':
                return FuteikanTargetKubun::getText($value);
            case '伝票明細入力対象区分':
                return DenpyoMeisaiInputTargetKubun::getText($value);
            case '消費税率区分':
                return TaxRateKubun::getText($value);
            case '新消費税区分開始日':
            case '業者新消費税区分開始日':
                if ($value === '9999/99/99') {
                    return '';
                }
                return $value;
            case '新消費税区分':
                if ($row['新消費税区分開始日'] === '9999/99/99') {
                    return '';
                }
                return TaxKubun::getText($value);
            case '業者新消費税区分':
                if ($row['業者新消費税区分開始日'] === '9999/99/99') {
                    return '';
                }
                return TaxKubun::getText($value);
            case '食材承認ルートCD':
                if (!$value) {
                    return '';
                }
                return $value;
            case '調理単位2CD':
            case '調理単位2名称':
            case '調理倍率2':
            case '廃棄率2':
                if (!$row['調理単位2使用区分']) {
                    return '';
                }
                return $value;
            case '調理単位3CD':
            case '調理単位3名称':
            case '調理倍率3':
            case '廃棄率3':
                if (!$row['調理単位3使用区分']) {
                    return '';
                }
                return $value;
            case '本部旧売価2':
            case '店舗旧売価2':
            case 'ワーク店舗旧売価2':
            case '店舗旧単価適用区分2':
            case '本部新売価2':
            case '店舗新売価2':
            case 'ワーク店舗新売価2':
            case '店舗新単価適用区分2':
            case '発注入数2':
            case '発注単位2':
            case '発注単位名称2':
            case '業者本部旧売価2':
            case '業者店舗旧売価2':
            case 'ワーク業者店舗旧売価2':
            case '業者店舗旧単価適用区分2':
            case '業者本部新売価2':
            case '業者店舗新売価2':
            case 'ワーク業者店舗新売価2':
            case '業者店舗新単価適用区分2':
            case '業者発注入数2':
            case '業者発注単位2':
            case '業者発注単位名称2':
            case '備考2':
            case '業者備考2':
                if ($row['2価使用区分'] !== '1') {
                    return '';
                }
                switch ($columnName) {
                    case '店舗旧単価適用区分2':
                        return self::formatValue('ワーク店舗旧売価2', $row) . '(' . TankaKubun::getText($value) . ')';
                    case '本部新売価2':
                    case '店舗新売価2':
                        if ($row['新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return $value;
                    case '店舗新単価適用区分2':
                        if ($row['新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return self::formatValue('ワーク店舗新売価2', $row) . '(' . TankaKubun::getText($value) . ')';
                    case '業者店舗旧単価適用区分2':
                        return self::formatValue('ワーク業者店舗旧売価2', $row) . '(' . TankaKubun::getText($value) . ')';
                    case '業者本部新売価2':
                    case '業者店舗新売価2':
                        if ($row['業者新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return $value;
                    case '業者店舗新単価適用区分2':
                        if ($row['業者新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return self::formatValue('ワーク業者店舗新売価2', $row) . '(' . TankaKubun::getText($value) . ')';
                }
                return $value;
            case '本部旧売価3':
            case '店舗旧売価3':
            case 'ワーク店舗旧売価3':
            case '店舗旧単価適用区分3':
            case '本部新売価3':
            case '店舗新売価3':
            case 'ワーク店舗新売価3':
            case '店舗新単価適用区分3':
            case '発注入数3':
            case '発注単位3':
            case '発注単位名称3':
            case '業者本部旧売価3':
            case '業者店舗旧売価3':
            case 'ワーク業者店舗旧売価3':
            case '業者店舗旧単価適用区分3':
            case '業者本部新売価3':
            case '業者店舗新売価3':
            case 'ワーク業者店舗新売価3':
            case '業者店舗新単価適用区分3':
            case '業者発注入数3':
            case '業者発注単位3':
            case '業者発注単位名称3':
            case '備考3':
            case '業者備考3':
                if ($row['3価使用区分'] !== '1') {
                    return '';
                }
                switch ($columnName) {
                    case '店舗旧単価適用区分3':
                        return self::formatValue('ワーク店舗旧売価3', $row) . '(' . TankaKubun::getText($value) . ')';
                    case '本部新売価3':
                    case '店舗新売価3':
                        if ($row['新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return $value;
                    case '店舗新単価適用区分3':
                        if ($row['新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return self::formatValue('ワーク店舗新売価3', $row) . '(' . TankaKubun::getText($value) . ')';
                    case '業者店舗旧単価適用区分3':
                        return self::formatValue('ワーク業者店舗旧売価3', $row) . '(' . TankaKubun::getText($value) . ')';
                    case '業者本部新売価3':
                    case '業者店舗新売価3':
                        if ($row['業者新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return $value;
                    case '業者店舗新単価適用区分3':
                        if ($row['業者新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return self::formatValue('ワーク業者店舗新売価3', $row) . '(' . TankaKubun::getText($value) . ')';
                }
                return $value;
        }
        return $value;
    }
}
