<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Master\ButsuryuKubun;
use App\Common\Enum\Food\Master\DecimalHacchu;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Enum\Food\Master\FuteikanTargetKubun;
use App\Common\Enum\Food\Master\HacchuKubun;
use App\Common\Enum\Food\Master\InfoKanriKubun;
use App\Common\Enum\Food\Master\ShokuchiKubun;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\Master\SoubahinKubun;
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Enum\Food\Master\TaxKubun;
use App\Common\Enum\Food\Master\TaxRateKubun;
use App\Common\Enum\Food\Master\TemperatureZone;
use App\Common\Utility\DateTimeUtility;


/**
 * 「業者食材一覧」画面の項目の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 23.10.03  V2A9-98 食の安心情報サービス リニューアル by 村山
 *
 */
class Tmf490ColumnDefine
{
    /**
     * 項目毎の'left or right or center'を返却する。
     *
     * @return array 項目毎の'left or right or center'
     */
    public static function getColumnAlignInfo(): array
    {
        return [
            '削除予定日付'        => 'center',
            '確認ﾌﾗｸﾞ'        => 'left',
            'ｽﾃｰﾀｽ'         => 'center',
            '仕入先CD'         => 'right',
            '食材ID'          => 'left',
            '仕入先食材CD'       => 'left',
            '仕入先食材名称'       => 'left',
            '仕入先食材ｶﾅ名称'     => 'left',
            '規格'            => 'left',
            '規格ｶﾅ名称'        => 'left',
            '仕入先大分類CD'      => 'right',
            '仕入先中分類CD'      => 'right',
            '配送ﾊﾟﾀｰﾝCD'     => 'right',
            '配送ﾊﾟﾀｰﾝ名称'     => 'left',
            '企業CD'          => 'right',
            '企業略称'          => 'left',
            '企業食材CD'        => 'left',
            '企業食材名称'        => 'left',
            '企業食材ｶﾅ名称'      => 'left',
            '大分類CD'         => 'right',
            '中分類CD'         => 'right',
            '大分類名称'         => 'left',
            '中分類名称'         => 'left',
            '取扱開始日'         => 'center',
            '取扱終了日'         => 'center',
            '諸口区分'          => 'center',
            '仕入先相場品区分'      => 'center',
            '相場品区分'         => 'center',
            '仕入先JANCD'      => 'left',
            'JANCD'             => 'left',
            '仕入先本部旧売価'      => 'right',
            '仕入先店舗旧売価'      => 'right',
            '仕入先店舗旧単価適用区分'  => 'right',
            '仕入先新単価開始日'     => 'center',
            '仕入先本部新売価'      => 'right',
            '仕入先店舗新売価'      => 'right',
            '仕入先店舗新単価適用区分'  => 'right',
            '仕入先本部旧売価2'     => 'right',
            '仕入先店舗旧売価2'     => 'right',
            '仕入先店舗旧単価適用区分2' => 'right',
            '仕入先本部新売価2'     => 'right',
            '仕入先店舗新売価2'     => 'right',
            '仕入先店舗新単価適用区分2' => 'right',
            '仕入先本部旧売価3'     => 'right',
            '仕入先店舗旧売価3'     => 'right',
            '仕入先店舗旧単価適用区分3' => 'right',
            '仕入先本部新売価3'     => 'right',
            '仕入先店舗新売価3'     => 'right',
            '仕入先店舗新単価適用区分3' => 'right',
            '本部旧売価'         => 'right',
            '店舗旧売価'         => 'right',
            '店舗旧単価適用区分'     => 'right',
            '新単価開始日'        => 'center',
            '本部新売価'         => 'right',
            '店舗新売価'         => 'right',
            '店舗新単価適用区分'     => 'right',
            '本部旧売価2'        => 'right',
            '店舗旧売価2'        => 'right',
            '店舗旧単価適用区分2'    => 'right',
            '本部新売価2'        => 'right',
            '店舗新売価2'        => 'right',
            '店舗新単価適用区分2'    => 'right',
            '本部旧売価3'        => 'right',
            '店舗旧売価3'        => 'right',
            '店舗旧単価適用区分3'    => 'right',
            '本部新売価3'        => 'right',
            '店舗新売価3'        => 'right',
            '店舗新単価適用区分3'    => 'right',
            '仕入先単価単位'       => 'right',
            '仕入先単価単位名称'     => 'left',
            '仕入先発注入数'       => 'right',
            '仕入先発注単位'       => 'right',
            '仕入先発注単位名称'     => 'left',
            '仕入先発注入数2'      => 'right',
            '仕入先発注単位2'      => 'right',
            '仕入先発注単位名称2'    => 'left',
            '仕入先発注入数3'      => 'right',
            '仕入先発注単位3'      => 'right',
            '仕入先発注単位名称3'    => 'left',
            '仕入先小数発注'       => 'center',
            '仕入先消費税区分'      => 'center',
            '仕入先発注区分'       => 'center',
            '仕入先物流区分'       => 'center',
            '単価単位'          => 'right',
            '単価単位名称'        => 'left',
            '発注入数'          => 'right',
            '発注単位'          => 'right',
            '発注単位名称'        => 'left',
            '発注入数2'         => 'right',
            '発注単位2'         => 'right',
            '発注単位名称2'       => 'left',
            '発注入数3'         => 'right',
            '発注単位3'         => 'right',
            '発注単位名称3'       => 'left',
            '小数発注'          => 'center',
            '消費税区分'         => 'center',
            '発注区分'          => 'center',
            '物流区分'          => 'center',
            '追加配送ﾊﾟﾀｰﾝCD1'  => 'right',
            '追加配送ﾊﾟﾀｰﾝ名称1'  => 'left',
            '追加配送ﾊﾟﾀｰﾝCD2'  => 'right',
            '追加配送ﾊﾟﾀｰﾝ名称2'  => 'left',
            '追加配送ﾊﾟﾀｰﾝCD3'  => 'right',
            '追加配送ﾊﾟﾀｰﾝ名称3'  => 'left',
            '追加配送ﾊﾟﾀｰﾝCD4'  => 'right',
            '追加配送ﾊﾟﾀｰﾝ名称4'  => 'left',
            '企業更新ﾌﾗｸﾞ'      => 'left',
            '商品情報管理区分'      => 'center',
            '承認区分'          => 'left',
            '単価ｱﾝﾏｯﾁ区分'     => 'left',
            '食材FLG'         => 'left',
            '大分類FLG'        => 'left',
            '中分類FLG'        => 'left',
            '2価使用区分'        => 'left',
            '3価使用区分'        => 'left',
            '備考'            => 'left',
            '仕入先備考'         => 'left',
            '備考2'           => 'left',
            '仕入先備考2'        => 'left',
            '備考3'           => 'left',
            '仕入先備考3'        => 'left',
            '温度帯'           => 'center',
            '不定貫対象区分'       => 'left',
            '伝票明細入力対象区分'    => 'left',
            '消費税率区分'        => 'left',
            '新消費税区分開始日'     => 'center',
            '業者新消費税区分開始日'   => 'center',
            '新消費税区分'        => 'left',
            '業者新消費税区分'      => 'left',
            '食材承認ﾙｰﾄCD'     => 'right',
            '食材承認ﾙｰﾄ名称'     => 'left',
            '添付ﾌｧｲﾙID1'     => 'left',
            '添付ﾌｧｲﾙ名称1'     => 'left',
            '添付ﾌｧｲﾙID2'     => 'left',
            '添付ﾌｧｲﾙ名称2'     => 'left',
            '添付ﾌｧｲﾙID3'     => 'left',
            '添付ﾌｧｲﾙ名称3'     => 'left',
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
                //使用不可食材
                return "shokuzai-cell-discontinued";

            case $row['単価ｱﾝﾏｯﾁ区分'] === '1':
                //アンマッチ（企業・仕入先の単価など）
                return "shokuzai-cell-unmatched";

            case $row['承認区分'] === ShoninStatus::REJECTED_INSERT:
            case $row['承認区分'] === ShoninStatus::REJECTED_UPDATE:
                //却下
                return "shokuzai-cell-rejected";

            case $row['承認区分'] === ShoninStatus::UNAPPROVED_INSERT:
            case $row['承認区分'] === ShoninStatus::UNAPPROVED_UPDATE:
            case $row['承認区分'] === ShoninStatus::FIRST_APPROVED_INSERT:
            case $row['承認区分'] === ShoninStatus::FIRST_APPROVED_UPDATE:
            case $row['承認区分'] === ShoninStatus::REMANDED_INSERT:
            case $row['承認区分'] === ShoninStatus::REMANDED_UPDATE:
                //未承認（※一次承認済や差し戻しも未承認扱い）
                return "shokuzai-cell-unapproved";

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
        if ($columnName === '仕入先食材CD' || $columnName === '仕入先食材名称') {
            //リンク表示にする
            return '<span class="link-text" data-key="' . $key . '">' . h($value) . '</span>';
        } else if ($columnName === '企業食材名称' || $columnName === '企業食材ｶﾅ名称') {
            if ($row['食材FLG']) {
                return '<span class="different">' . h($value) . '</span>';
            }
            return h($value);
        } else if ($columnName === '大分類CD' || $columnName === '大分類名称') {
            if ($row['大分類FLG']) {
                return '<span class="different">' . h($value) . '</span>';
            }
            return h($value);
        } else if ($columnName === '中分類CD' || $columnName === '中分類名称') {
            if ($row['中分類FLG']) {
                return '<span class="different">' . h($value) . '</span>';
            }
            return h($value);
        } else {
            if (is_numeric($value)) {
                $number = (float)$value;
                if (strContains($columnName, '旧売価') ||
                    strContains($columnName, '新売価')) {
                    //単価
                    return number_format($number, 2, '.', ',');
                } else if (strContains($columnName, '入数')) {
                    //入数
                    return number_format($number, 3, '.', ',');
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
            case 'ｽﾃｰﾀｽ':
                switch ($row['承認区分']) {
                    case ShoninStatus::UNAPPROVED_INSERT:
                    case ShoninStatus::UNAPPROVED_UPDATE:
                    case ShoninStatus::FIRST_APPROVED_INSERT:
                    case ShoninStatus::FIRST_APPROVED_UPDATE:
                    case ShoninStatus::REMANDED_INSERT:
                    case ShoninStatus::REMANDED_UPDATE:
                        return '未承';
                    case ShoninStatus::REJECTED_INSERT:
                    case ShoninStatus::REJECTED_UPDATE:
                        return '却下';
                    case ShoninStatus::APPROVED:
                    case ShoninStatus::CONFIRMED:
                        return '承済';
                    default:
                        return '';
                }
            case '仕入先大分類CD':
            case '仕入先中分類CD':
            case '大分類CD':
            case '中分類CD':
                if (!$value) {
                    return '';
                }
                return h($value);
            case '取扱終了日':
                if ($value === '9999/99/99') {
                    return '';
                }
                return $value;
            case '諸口区分':
                return ShokuchiKubun::getText($value);
            case '仕入先相場品区分':
            case '相場品区分':
                if ($row['諸口区分'] === '1') {
                    return '諸口';
                }
                return SoubahinKubun::getText($value);
            case '仕入先店舗旧単価適用区分':
                return self::formatValue('ワーク仕入先店舗旧売価', $row) . '(' . TankaKubun::getText($value) . ')';
            case '仕入先新単価開始日':
            case '仕入先本部新売価':
            case '仕入先店舗新売価':
                if ($row['仕入先新単価開始日'] === '9999/99/99') {
                    return '';
                }
                return $value;
            case '仕入先店舗新単価適用区分':
                if ($row['仕入先新単価開始日'] === '9999/99/99') {
                    return '';
                }
                return self::formatValue('ワーク仕入先店舗新売価', $row) . '(' . TankaKubun::getText($value) . ')';
            case '店舗旧単価適用区分':
                return self::formatValue('ワーク店舗旧売価', $row) . '(' . TankaKubun::getText($value) . ')';
            case '新単価開始日':
            case '本部新売価':
            case '店舗新売価':
                if ($row['新単価開始日'] === '9999/99/99') {
                    return '';
                }
                return $value;
            case '店舗新単価適用区分':
                if ($row['新単価開始日'] === '9999/99/99') {
                    return '';
                }
                return self::formatValue('ワーク店舗新売価', $row) . '(' . TankaKubun::getText($value) . ')';
            case '仕入先小数発注':
                return DecimalHacchu::getText($value);
            case '仕入先消費税区分':
                return TaxKubun::getText($value);
            case '仕入先発注区分':
                return HacchuKubun::getText($value);
            case '仕入先物流区分':
                return ButsuryuKubun::getText($value);
            case '小数発注':
                return DecimalHacchu::getText($value);
            case '消費税区分':
                return TaxKubun::getText($value);
            case '発注区分':
                return HacchuKubun::getText($value);
            case '物流区分':
                return ButsuryuKubun::getText($value);
            case '商品情報管理区分':
                return InfoKanriKubun::getText($value);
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
            case '食材承認ﾙｰﾄCD':
                if (!$value) {
                    return '';
                }
                return $value;
            case '仕入先本部旧売価2':
            case '仕入先店舗旧売価2':
            case 'ワーク仕入先店舗旧売価2':
            case '仕入先店舗旧単価適用区分2':
            case '仕入先本部新売価2':
            case '仕入先店舗新売価2':
            case 'ワーク仕入先店舗新売価2':
            case '仕入先店舗新単価適用区分2':
            case '本部旧売価2':
            case '店舗旧売価2':
            case 'ワーク店舗旧売価2':
            case '店舗旧単価適用区分2':
            case '本部新売価2':
            case '店舗新売価2':
            case 'ワーク店舗新売価2':
            case '店舗新単価適用区分2':
            case '仕入先発注入数2':
            case '仕入先発注単位2':
            case '仕入先発注単位名称2':
            case '発注入数2':
            case '発注単位2':
            case '発注単位名称2':
            case '備考2':
            case '仕入先備考2':
                if ($row['2価使用区分'] !== '1') {
                    return '';
                }
                switch ($columnName) {
                    case '仕入先店舗旧単価適用区分2':
                        return self::formatValue('ワーク仕入先店舗旧売価2', $row) . '(' . TankaKubun::getText($value) . ')';
                    case '仕入先本部新売価2':
                    case '仕入先店舗新売価2':
                        if ($row['仕入先新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return $value;
                    case '仕入先店舗新単価適用区分2':
                        if ($row['仕入先新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return self::formatValue('ワーク仕入先店舗新売価2', $row) . '(' . TankaKubun::getText($value) . ')';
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
                }
                return $value;
            case '仕入先本部旧売価3':
            case '仕入先店舗旧売価3':
            case 'ワーク仕入先店舗旧売価3':
            case '仕入先店舗旧単価適用区分3':
            case '仕入先本部新売価3':
            case '仕入先店舗新売価3':
            case 'ワーク仕入先店舗新売価3':
            case '仕入先店舗新単価適用区分3':
            case '本部旧売価3':
            case '店舗旧売価3':
            case 'ワーク店舗旧売価3':
            case '店舗旧単価適用区分3':
            case '本部新売価3':
            case '店舗新売価3':
            case 'ワーク店舗新売価3':
            case '店舗新単価適用区分3':
            case '仕入先発注入数3':
            case '仕入先発注単位3':
            case '仕入先発注単位名称3':
            case '発注入数3':
            case '発注単位3':
            case '発注単位名称3':
            case '備考3':
            case '仕入先備考3':
                if ($row['3価使用区分'] !== '1') {
                    return '';
                }
                switch ($columnName) {
                    case '仕入先店舗旧単価適用区分3':
                        return self::formatValue('ワーク仕入先店舗旧売価3', $row) . '(' . TankaKubun::getText($value) . ')';
                    case '仕入先本部新売価3':
                    case '仕入先店舗新売価3':
                        if ($row['仕入先新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return $value;
                    case '仕入先店舗新単価適用区分3':
                        if ($row['仕入先新単価開始日'] === '9999/99/99') {
                            return '';
                        }
                        return self::formatValue('ワーク仕入先店舗新売価3', $row) . '(' . TankaKubun::getText($value) . ')';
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
                }
                return $value;
        }
        return $value;
    }
}
