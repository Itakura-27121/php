<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu\Item;

//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Item\PagingItem;


/**
 * 「食材別/店舗別出荷入力」画面の定義情報管理用アイテムクラス。
 *
 * インスタンス化はしない。
 *
 * @category Item
 * @version  Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 */
class Tjf210Define
{
    //region 検索条件
    /** 食材を指定 */
    const CRITERIA_KUBUN_SHOKUZAI = '1';
    /** 食材別に店舗ごと */
    const CRITERIA_KUBUN_TENPO_PER_SHOKUZAI = '2';
    /** 店舗別に食材ごと */
    const CRITERIA_KUBUN_SHOKUZAI_PER_TENPO = '3';

    /**
     * 「値 => テキスト」の検索条件一覧の返却。
     *
     * @return array 「値 => テキスト」の検索条件一覧。
     */
    public static function getCriteriaKubunList(): array
    {
        return [
            Tjf210Define::CRITERIA_KUBUN_SHOKUZAI           => '食材を指定して出荷入力をする',
            Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI => '食材別に店舗ごとの出荷入力をする',
            Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO => '店舗別に食材ごとの出荷入力をする',
        ];
    }
    //endregion

    //region 日付指定
    /** 受注日指定 */
    const DATE_KUBUN_JUCHU = '1';
    /** 納品日指定 */
    const DATE_KUBUN_NOUHIN = '2';
    /** ピッキング日指定 */
    const DATE_KUBUN_PICKING = '3';

    /**
     * 「値 => テキスト」の日付指定一覧の返却。
     *
     * @return array 「値 => テキスト」の日付指定一覧。
     */
    public static function getDateKubunList(): array
    {
        return [
            Tjf210Define::DATE_KUBUN_JUCHU   => '受注日指定',
            Tjf210Define::DATE_KUBUN_NOUHIN  => '納品日指定',
            Tjf210Define::DATE_KUBUN_PICKING => 'ピッキング日指定',
        ];
    }
    //endregion

    //region 明細出荷確定区分
    /** 全て */
    const SHUKKA_FIXED_FILTER_ALL = '9';
    /** 未出荷分のみ */
    const SHUKKA_FIXED_FILTER_YET = '1';
    /** 出荷確定分のみ */
    const SHUKKA_FIXED_FILTER_DONE = '2';

    /**
     * 「値 => テキスト」の明細出荷確定区分一覧の返却。
     *
     * @return array 「値 => テキスト」の明細出荷確定区分一覧。
     */
    public static function getShukkaFixedFilterList(): array
    {
        return [
            Tjf210Define::SHUKKA_FIXED_FILTER_ALL  => '全て',
            Tjf210Define::SHUKKA_FIXED_FILTER_YET  => '未出荷分のみ',
            Tjf210Define::SHUKKA_FIXED_FILTER_DONE => '出荷確定分のみ',
        ];
    }
    //endregion

    //region 明細表示用情報取得
    /**
     * テーブルの固定列数の取得。
     *
     * @param array $criteria         検索条件（画面からのリクエストデータ）
     * @param array $meisaiHeaderData 明細表示用情報
     * @return int テーブルの固定列数
     */
    public static function getFixedCols(array $criteria, array $meisaiHeaderData): int
    {
        switch ($criteria['criteriaKubun']) {
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI:
            case Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI:
                //出荷確定、店舗コード、店舗名称(部門名)、納品日
                return 4;
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO:
                if ($meisaiHeaderData['部門有無']) {
                    //出荷確定、部門名、納品日、食材コード、食材名称
                    return 5;
                } else {
                    //出荷確定、納品日、食材コード、食材名称
                    return 4;
                }
        }
        return 0;
    }

    /**
     * 摘要表示可否の取得。
     *
     * @param PagingItem $pagingData ページネーション用のアイテム
     * @return bool 摘要表示可否
     */
    public static function getShowSummary(PagingItem $pagingData): bool
    {
        return array_reduce($pagingData->data, function ($carry, $row) {
            if ($row['摘要名称'] || $row['摘要文言']) {
                $carry = true;
            }
            return $carry;
        }, false);
    }

    /**
     * 明細<table>幅の取得。
     *
     * @param array $criteria         検索条件（画面からのリクエストデータ）
     * @param array $meisaiHeaderData 明細表示用情報
     * @param bool  $showSummary      摘要表示可否
     * @return string <table>幅
     */
    public static function getMeisaiTableWidth(array $criteria, array $meisaiHeaderData, bool $showSummary): string
    {
        $width = 0;
        switch ($criteria['criteriaKubun']) {
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI:
            case Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI:
                if ($meisaiHeaderData['店舗単価表示有無']) {
                    if ($showSummary) {
                        $width = 2350;
                    } else {
                        $width = 1908;
                    }
                } else {
                    if ($showSummary) {
                        $width = 2076;
                    } else {
                        $width = 1635;
                    }
                }
                break;
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO:
                if ($meisaiHeaderData['部門有無']) {
                    if ($meisaiHeaderData['店舗単価表示有無']) {
                        if ($showSummary) {
                            $width = 2741;
                        } else {
                            $width = 2299;
                        }
                    } else {
                        if ($showSummary) {
                            $width = 2468;
                        } else {
                            $width = 2026;
                        }
                    }
                } else {
                    if ($meisaiHeaderData['店舗単価表示有無']) {
                        if ($showSummary) {
                            $width = 2470;
                        } else {
                            $width = 2028;
                        }
                    } else {
                        if ($showSummary) {
                            $width = 2197;
                        } else {
                            $width = 1755;
                        }
                    }
                }
                break;
        }
        return "{$width}px";
    }

    /**
     * 「単価を修正する」領域の左マージン幅の取得。
     *
     * @param array $criteria         検索条件（画面からのリクエストデータ）
     * @param array $meisaiHeaderData 明細表示用情報
     * @return string <table>幅
     */
    public static function getModifyTankaAreaLeftMargin(array $criteria, array $meisaiHeaderData): string
    {
        $margin = 0;
        switch ($criteria['criteriaKubun']) {
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI:
            case Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI:
                $margin = 5;
                break;
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO:
                if ($meisaiHeaderData['部門有無']) {
                    $margin = 340;
                } else {
                    $margin = 70;
                }
                break;
        }
        return "{$margin}px";
    }

    /**
     * 「明細備考の入力」領域の左マージン幅の取得。
     *
     * @param array $criteria         検索条件（画面からのリクエストデータ）
     * @param array $meisaiHeaderData 明細表示用情報
     * @return string <table>幅
     */
    public static function getMeisaiRemarksInputAreaLeftMargin(array $criteria, array $meisaiHeaderData): string
    {
        $margin = 0;
        switch ($criteria['criteriaKubun']) {
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI:
            case Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI:
                if ($meisaiHeaderData['店舗単価表示有無']) {
                    $margin = 370;
                } else {
                    $margin = 100;
                }
                break;
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO:
                if ($meisaiHeaderData['部門有無']) {
                    if ($meisaiHeaderData['店舗単価表示有無']) {
                        $margin = 760;
                    } else {
                        $margin = 490;
                    }
                } else {
                    if ($meisaiHeaderData['店舗単価表示有無']) {
                        $margin = 490;
                    } else {
                        $margin = 215;
                    }
                }
                break;
        }
        return "{$margin}px";
    }

    /**
     * 「明細備考の反映ボタン」領域の左マージン幅の取得。
     *
     * @param array $criteria         検索条件（画面からのリクエストデータ）
     * @param array $meisaiHeaderData 明細表示用情報
     * @return string <table>幅
     */
    public static function getMeisaiRemarksButtonAreaLeftMargin(array $criteria, array $meisaiHeaderData): string
    {
        $margin = 0;
        switch ($criteria['criteriaKubun']) {
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI:
            case Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI:
                if ($meisaiHeaderData['店舗単価表示有無']) {
                    $margin = 310;
                } else {
                    $margin = 40;
                }
                break;
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO:
                if ($meisaiHeaderData['部門有無']) {
                    if ($meisaiHeaderData['店舗単価表示有無']) {
                        $margin = 365;
                    } else {
                        $margin = 95;
                    }
                } else {
                    if ($meisaiHeaderData['店舗単価表示有無']) {
                        $margin = 365;
                    } else {
                        $margin = 90;
                    }
                }
                break;
        }
        return "{$margin}px";
    }

    /**
     * カテゴライズグループのcolspan値の取得。
     *
     * @param array $meisaiHeaderData 明細表示用情報
     * @param bool  $showSummary      摘要表示可否
     * @return int カテゴライズグループのcolspan値
     */
    public static function getGroupColspan(array $meisaiHeaderData, bool $showSummary): int
    {
        //伝票番号、区分、受注数、受注単位、出荷数量、出荷単位、単価、マスタ単価、金額、入数、マスタとの単価差異、明細備考、ボタン
        $groupColspan = 13;
        if ($meisaiHeaderData['店舗単価表示有無']) {
            //店舗単価、マスタ店舗単価、店舗金額
            $groupColspan += 3;
        }
        if ($showSummary) {
            //摘要名称、摘要文言
            $groupColspan += 2;
        }
        return $groupColspan;
    }

    /**
     * カテゴライズグループのキーリストの取得。
     *
     * load_meisai.ctpでのカテゴリ行表示用。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array カテゴライズグループのキーリスト
     */
    public static function getGroupKeyList(array $criteria): array
    {
        $count = 0;
        switch ($criteria['criteriaKubun']) {
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI:
                $count++;
                break;
            case Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI:
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO:
                if ($criteria['perShiwakeGroup']) {
                    $count++;
                }
                if ($criteria['perLocation']) {
                    $count++;
                }
                if ($criteria['perDaibunrui']) {
                    $count++;
                }
                $count++;
                break;
        }
        $groupKeyList = [];
        for ($index = 1; $index <= $count; $index++) {
            $groupKeyList[] = 'group' . $index;
        }
        return $groupKeyList;
    }

    /**
     * カテゴライズグループデータのリスト取得
     *
     * Tjf210Dao->selectSearchMeisai()でのカテゴライズグループ項目の追加用
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array カテゴライズグループデータのリスト
     */
    public static function getCategorizeGroupDataList(array $criteria): array
    {
        $categorizeGroupDataList = [];
        $index = 0;
        if ($criteria['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO) {
            $index++;
            $categorizeGroupDataList[] = [
                'index' => $index,
                'type'  => '店舗：',
                'key'   => '店舗CD',
                'code'  => '店舗CD',
                'name'  => '店舗名称',
            ];
        }
        if ($criteria['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI ||
            $criteria['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO) {
            if ($criteria['perShiwakeGroup']) {
                $index++;
                $categorizeGroupDataList[] = [
                    'index' => $index,
                    'type'  => '仕分け：',
                    'key'   => '仕分ｸﾞﾙｰﾌﾟ識別KEY',
                    'code'  => '仕分ｸﾞﾙｰﾌﾟCD',
                    'name'  => '仕分ｸﾞﾙｰﾌﾟ名称',
                ];
            }
            if ($criteria['perLocation']) {
                $index++;
                $categorizeGroupDataList[] = [
                    'index' => $index,
                    'type'  => 'ﾛｹｰｼｮﾝ：',
                    'key'   => 'ﾛｹｰｼｮﾝCD',
                    'code'  => 'ﾛｹｰｼｮﾝCD',
                    'name'  => 'ﾛｹｰｼｮﾝ名称',
                ];
            }
            if ($criteria['perDaibunrui']) {
                $index++;
                $categorizeGroupDataList[] = [
                    'index' => $index,
                    'type'  => '大分類：',
                    'key'   => '大分類CD',
                    'code'  => '大分類CD',
                    'name'  => '大分類名称',
                ];
            }
        }
        if ($criteria['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI ||
            $criteria['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI) {
            $index++;
            $categorizeGroupDataList[] = [
                'index' => $index,
                'type'  => '食材：',
                'key'   => '業者食材CD',
                'code'  => '業者食材CD',
                'name'  => '業者食材名称',
            ];
        }
        return $categorizeGroupDataList;
    }

    /**
     * 明細行のclass取得処理
     *
     * @param array $row 行データ
     * @return string 明細行のclass
     */
    public static function getMeisaiRowClass(array $row): string
    {
        if ($row['新規区分']) {
            //新規追加行
            if ($row['伝票区分'] === '1') {
                return 'new-added';
            } else {
                return 'new-added add-row-group';
            }
        } else {
            if ($row['明細出荷確定ﾌﾗｸﾞ']) {
                return 'shukka-done';
            } else {
                return 'shukka-yet';
            }
        }
    }
    //endregion

    //region 出荷確定区分定数
    /** 未出荷(ﾁｪｯｸOFF) */
    const SHUKKA_FIXED_KUBUN_CHECK_OFF = '0';
    /** 出荷予定(ﾁｪｯｸON) */
    const SHUKKA_FIXED_KUBUN_CHECK_ON = '1';
    /** 出荷済 */
    const SHUKKA_FIXED_KUBUN_SHUKKA = '2';
    /** 企業仕入先マスタ無し */
    const SHUKKA_FIXED_KUBUN_NO_RECORD_KIGYO_SHIIRESAKI = '7';
    /** 業者食材マスタ無し */
    const SHUKKA_FIXED_KUBUN_NO_RECORD_GYOSHA_SHOKUZAI = '8';
    /** 買掛締済 */
    const SHUKKA_FIXED_KUBUN_FIXED = '9';
    //endregion

    //region 判定用メソッド等

    /**
     * 明細追加可否を返却する
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return bool 明細追加可否
     */
    public static function enableAddMeisai(array $criteria): bool
    {
        return ($criteria['dateKubun'] === Tjf210Define::DATE_KUBUN_NOUHIN && $criteria['dateMethod'] === CodeMethod::VALUE);
    }

    /**
     * ？アイコンを表示するか否かを返却する
     *
     * @param array $row 行データ
     * @return bool true:？アイコンを表示する
     */
    public static function showQuestionIcon(array $row): bool
    {
        /** @noinspection PhpUnusedLocalVariableInspection */
        list($showQuestion, $showCheckbox, $editable) = Tjf210Define::getSetting($row);
        return $showQuestion;
    }

    /**
     * 出荷確定のチェックボックスを表示するか否かを返却する
     *
     * @param array $row 行データ
     * @return bool true:出荷確定のチェックボックスを表示する
     */
    public static function showShukkaFixCheckbox(array $row): bool
    {
        /** @noinspection PhpUnusedLocalVariableInspection */
        list($showQuestion, $showCheckbox, $editable) = Tjf210Define::getSetting($row);
        return $showCheckbox;
    }

    /**
     * 単価・店舗単価をラベル表示するか否かを返却する
     *
     * @param array $row 行データ
     * @return bool true:ラベル表示する
     */
    public static function showTankaLabel(array $row): bool
    {
        /** @noinspection PhpUnusedLocalVariableInspection */
        list($showQuestion, $showCheckbox, $editable) = Tjf210Define::getSetting($row);
        if ($editable) {
            switch ($row['相場品区分']) {
                case '0':
                    //通常品の場合はラベル表示する
                    return true;
                case '1':
                case '2':
                default:
                    //相場品の場合はラベル表示せずテキスト表示固定
                    return false;
            }
        } else {
            return true;
        }
    }

    /**
     * 出荷数量・単価・店舗単価の編集可否を返却する
     *
     * @param array $row 行データ
     * @return bool true:編集可
     */
    public static function isEditable(array $row): bool
    {
        /** @noinspection PhpUnusedLocalVariableInspection */
        list($showQuestion, $showCheckbox, $editable) = Tjf210Define::getSetting($row);
        return $editable;
    }

    /**
     * 明細備考の編集可否を返却する
     *
     * @param array $row 行データ
     * @return bool true:編集可
     */
    public static function isEditableRemarks(array $row): bool
    {
        if ($row['新規区分']) {
            $editableRemarks = true;
        } else {
            switch ($row['出荷確定区分']) {
                case Tjf210Define::SHUKKA_FIXED_KUBUN_CHECK_OFF:
                case Tjf210Define::SHUKKA_FIXED_KUBUN_CHECK_ON:
                    $editableRemarks = true;
                    break;
                case Tjf210Define::SHUKKA_FIXED_KUBUN_SHUKKA:
                    $editableRemarks = true;
                    if ($row['伝票制御区分'] === '1' || $row['伝票制御区分'] === '2') {
                        if ($row['発注日'] > '') {
                            //明細備考編集不可
                            $editableRemarks = false;
                        }
                    }
                    if ($row['伝票制御区分'] === '2' || $row['伝票制御区分'] === '3') {
                        if ($row['検品フラグ'] === '1') {
                            //明細備考編集不可
                            $editableRemarks = false;
                        }
                    }
                    //編集不可条件に引っかからない場合は、編集可
                    break;
                case Tjf210Define::SHUKKA_FIXED_KUBUN_NO_RECORD_KIGYO_SHIIRESAKI:
                case Tjf210Define::SHUKKA_FIXED_KUBUN_NO_RECORD_GYOSHA_SHOKUZAI:
                case Tjf210Define::SHUKKA_FIXED_KUBUN_FIXED:
                default:
                    //明細備考編集不可
                    $editableRemarks = false;
                    break;
            }
        }
        if ($editableRemarks) {
            switch ($row['伝票明細入力対象区分']) {
                case DenpyoMeisaiInputTargetKubun::NOT_TARGET:
                    //明細備考編集不可
                    $editableRemarks = false;
                    break;
                case DenpyoMeisaiInputTargetKubun::REQUIRED:
                case DenpyoMeisaiInputTargetKubun::OPTIONAL:
                    //明細備考編集可
                    $editableRemarks = true;
                    break;
            }
        }
        return $editableRemarks;
    }

    /**
     * 返品ボタン表示可否を返却する
     *
     * @param array $row 行データ
     * @return bool 返品ボタン表示可否
     */
    public static function enableHenpin(array $row): bool
    {
        if ($row['新規区分']) {
            return false;
        } else {
            switch ($row['出荷確定区分']) {
                case Tjf210Define::SHUKKA_FIXED_KUBUN_NO_RECORD_KIGYO_SHIIRESAKI:
                case Tjf210Define::SHUKKA_FIXED_KUBUN_NO_RECORD_GYOSHA_SHOKUZAI:
                case Tjf210Define::SHUKKA_FIXED_KUBUN_FIXED:
                    return false;
                default:
                    return true;
            }
        }
    }

    /**
     * 内部用の判定ロジック
     *
     * @param array $row 行データ
     * @return array 判定結果
     */
    private static function getSetting(array $row): array
    {
        $showQuestion = false;
        $showCheckbox = false;
        $editable = true;
        if ($row['新規区分']) {
            //チェックボックスを表示し、編集可
            $showCheckbox = true;
            $editable = true;
        } else {
            switch ($row['出荷確定区分']) {
                case Tjf210Define::SHUKKA_FIXED_KUBUN_CHECK_OFF:
                case Tjf210Define::SHUKKA_FIXED_KUBUN_CHECK_ON:
                    //チェックボックスを表示、以下の条件の場合を除き編集可
                    $showCheckbox = true;
                    if ($row['伝票制御区分'] === '1' || $row['伝票制御区分'] === '2') {
                        if ($row['発注日'] > '') {
                            //編集不可
                            $editable = false;
                        }
                    }
                    break;
                case Tjf210Define::SHUKKA_FIXED_KUBUN_SHUKKA:
                    if ($row['伝票制御区分'] === '1' || $row['伝票制御区分'] === '2') {
                        if ($row['発注日'] > '') {
                            //？アイコンを表示し、編集不可
                            $showQuestion = true;
                            $editable = false;
                        }
                    }
                    if ($row['伝票制御区分'] === '2' || $row['伝票制御区分'] === '3') {
                        if ($row['検品フラグ'] === '1') {
                            //？アイコンを表示し、編集不可
                            $showQuestion = true;
                            $editable = false;
                        }
                    }
                    //？アイコンを表示しない場合は、編集可
                    break;
                case Tjf210Define::SHUKKA_FIXED_KUBUN_NO_RECORD_KIGYO_SHIIRESAKI:
                case Tjf210Define::SHUKKA_FIXED_KUBUN_NO_RECORD_GYOSHA_SHOKUZAI:
                case Tjf210Define::SHUKKA_FIXED_KUBUN_FIXED:
                default:
                    //？アイコンを表示し、編集不可
                    $showQuestion = true;
                    $editable = false;
                    break;
            }
        }
        return [$showQuestion, $showCheckbox, $editable];
    }
    //endregion

    //region 明細部のフォーマット用メソッド等
    /**
     * 金額文字列のフォーマット処理（カンマ区切りする）。
     *
     * @param mixed $string 売価文字列
     * @return string フォーマット済み文字列
     */
    public static function format_Kingaku($string): string
    {
        return Tjf210Define::formatNumber($string, 0, true);
    }

    /**
     * 受注数量文字列の小数部１桁のフォーマット処理（カンマ区切りする）。
     *
     * @param mixed $string 受注数量文字列
     * @return string フォーマット済み文字列
     */
    public static function format_JuchuAmount($string): string
    {
        return Tjf210Define::formatNumber($string, 1, true);
    }

    /**
     * 出荷数量文字列の小数部３桁のフォーマット処理（カンマ区切りする）。
     *
     * @param mixed $string 出荷数量文字列
     * @return string フォーマット済み文字列
     */
    public static function format_ShukkaAmount($string): string
    {
        return Tjf210Define::formatNumber($string, 3, true);
    }

    /**
     * 売価文字列の小数部２桁のフォーマット処理（カンマ区切りする）。
     *
     * @param mixed $string 売価文字列
     * @return string フォーマット済み文字列
     */
    public static function format_Tanka($string): string
    {
        return Tjf210Define::formatNumber($string, 2, true);
    }

    /**
     * 入数文字列の小数部３桁のフォーマット処理（カンマ区切りする）。
     *
     * @param mixed $string 入数文字列
     * @return string フォーマット済み文字列
     */
    public static function format_Irisu($string): string
    {
        return Tjf210Define::formatNumber($string, 3, true);
    }

    /**
     * 受注数量文字列の小数部１桁のフォーマット処理（カンマ区切りしない）。
     *
     * @param mixed $string 受注数量文字列
     * @return string フォーマット済み文字列
     */
    public static function toData_JuchuAmount($string): string
    {
        return Tjf210Define::formatNumber($string, 1, false);
    }

    /**
     * 出荷数量文字列の小数部３桁のフォーマット処理（カンマ区切りしない）。
     *
     * @param mixed $string 出荷数量文字列
     * @return string フォーマット済み文字列
     */
    public static function toData_ShukkaAmount($string): string
    {
        return Tjf210Define::formatNumber($string, 3, false);
    }

    /**
     * 売価文字列の小数部２桁のフォーマット処理（カンマ区切りしない）。
     *
     * @param mixed $string 売価文字列
     * @return string フォーマット済み文字列
     */
    public static function toData_Tanka($string): string
    {
        return Tjf210Define::formatNumber($string, 2, false);
    }

    /**
     * 入数文字列の小数部３桁のフォーマット処理（カンマ区切りしない）。
     *
     * @param mixed $string 入数文字列
     * @return string フォーマット済み文字列
     */
    public static function toData_Irisu($string): string
    {
        return Tjf210Define::formatNumber($string, 3, false);
    }

    /**
     * 数値文字列のフォーマット処理。
     *
     * @param mixed $string   数値文字列
     * @param int   $decimals 小数部桁数
     * @param bool  $separate カンマ区切り要否
     * @return string フォーマット済み文字列
     */
    private static function formatNumber($string, int $decimals, bool $separate): string
    {
        $thousands_sep = $separate ? ',' : '';
        $string = str_replace(",", "", "" . $string);
        if (is_numeric($string)) {
            return number_format((float)$string, $decimals, '.', $thousands_sep);
        } else {
            return $string;
        }
    }
    //endregion
}