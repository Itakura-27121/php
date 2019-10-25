<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//App\Common
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitDuplicateException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「割戻設定マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 * @version  Rev 19.4.3   No.18_015 軽減税率対応(s-57)  by 藤本
 */
class Tmfl10Dao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * [WTM_割戻設定]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime [WTM_割戻設定].[作成日時]
     * @param array  $criteria       検索条件
     *                               $searchFormData = [
     *                               'pageLimit'                   => '表示件数',
     *                               'shiiresakiCode'              => '仕入先CD',
     *                               'daibunruiCode'               => '大分類CD',
     *                               'shokuzaiCodeFrom'            => '食材コードFrom',
     *                               'shokuzaiCodeTo'              => '食材コードTo',
     *                               'shokuzaiCodeList'            => '食材コード(List)',
     *                               'shokuzaiCodeMethod'          => '食材コード指定区分'
     *                               'shokuzaiName'                => '食材名称',
     *                               'dateBaseDate'                => '基準日',
     *                               'baseDateLater'               => '時点 or 以降',
     *                               'extractionNotConfigured'     => '未設定分抽出可否'
     *                               'displayData_Shiiresaki'      => '表示対象データ区分_仕入先',
     *                               'nonDisplayMeisai_Shiiresaki' => '明細表示可否_仕入先',
     *                               'displayData_Daibunrui'       => '表示対象データ区分_大分類',
     *                               'nonDisplayMeisai_Daibunrui'  => '明細表示可否_大分類',
     *                               'displayData_Shokuzai'        => '表示対象データ区分_食材',
     *                               'nonDisplayMeisai_Shokuzai'   => '明細表示可否_食材',
     *                               'displayHandlingEndShokuzai'  => '取扱終了食材表示可否',
     *                               'displayRebateRate'           => '割戻率(%)表示可否',
     *                               'displaySettings'             => '設定内容表示区分',
     *                               ];
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function insertWorkBySearchCriteria(string $createDateTime, array $criteria)
    {
        // ワークテーブル内のデータ事前削除
        $this->logger->debug('Tmfl10Dao->deleteWorkByKey：ワークテーブル内のデータ事前削除');
        $this->deleteWTM_RebateSettingsByCreateDate($createDateTime);
        // 検索結果を全てワークテーブルに登録
        $this->logger->debug('Tmfl10Dao->insertWorkByCriteria：検索結果を全てワークテーブルに登録');

        // 登録行ﾌﾗｸﾞを設定する(登録行が0件の場合は、次の設定が下位となる)
        $criteria["lowerSettingsNothingFlg"] = true;
        if ($criteria["nonDisplayMeisai_Shokuzai"] != "1") {
            $lowerSettingsInsertRowCount = $this->insertWTM_RebateSettingsByCriteria($createDateTime, $criteria, "3");
            if ($lowerSettingsInsertRowCount != 0) {
                $criteria["lowerSettingsNothingFlg"] = false;
            }
        }
        if ($criteria["nonDisplayMeisai_Daibunrui"] != "1") {
            $lowerSettingsInsertRowCount = $this->insertWTM_RebateSettingsByCriteria($createDateTime, $criteria, "2");
            if ($lowerSettingsInsertRowCount != 0) {
                $criteria["lowerSettingsNothingFlg"] = false;
            }
        }
        if ($criteria["nonDisplayMeisai_Shiiresaki"] != "1") {
            $this->insertWTM_RebateSettingsByCriteria($createDateTime, $criteria, "1");
        }
    }

    /**
     * [WTM_割戻設定]レコード削除処理。
     *
     * @param string $createDateTime [WTM_割戻設定].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteWTM_RebateSettingsByCreateDate(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_割戻設定]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_割戻設定]に対する検索条件を使用した[WTM_割戻設定]レコード登録処理
     *
     * @param string $createDateTime [WTM_割戻設定].[作成日時]
     * @param array  $criteria       検索条件
     * @param string $higherPhase    1:仕入先   2:大分類   3:食材
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWTM_RebateSettingsByCriteria(string $createDateTime, array $criteria, string $higherPhase): int
    {
        //SQL構築
        $sql = "";
        $sql .= /** @lang text */
            " INSERT INTO [WTM_割戻設定] " .
            " ( " .
            "  [作成日時] " .
            "  , [AspitID] " .
            "  , [企業CD] " .
            "  , [仕入先CD] " .
            "  , [大分類CD] " .
            "  , [企業食材CD] " .
            "  , [業者食材CD] " .
            "  , [開始日] " .
            "  , [終了日] " .
            "  , [設定単位] " .
            "  , [有効設定] " .
            "  , [仕入先名] " .
            "  , [大分類名] " .
            "  , [企業食材名称] " .
            "  , [規格] " .
            "  , [価格設定] " .
            "  , [価格] " .
            "  , [本部旧売価] " .
            "  , [本部新売価] " .
            "  , [新単価開始日] " .
            "  , [行番号] " .
            ") " .
            "SELECT " .
            " :createDateTime AS [作成日時] " .
            ",:aspitID AS [AspitID] " .
            "  , M_業者企業食材.[企業CD] " .
            "  , M_業者企業食材.[業者CD] " .
            "  , " . ($higherPhase == "2" || $higherPhase == "3" ? "M_企業食材.[大分類CD]" : "0") .
            "  , " . ($higherPhase == "3" ? "M_業者企業食材.[企業食材CD]" : "''") .
            "  , " . ($higherPhase == "3" ? "M_業者企業食材.[業者食材CD]" : "''");

        /* 上位設定を加味する場合は、有効設定で有効な情報を引き継ぐ */
        if ($higherPhase == "3" && $criteria["displaySettings"] == "1") {
            $sql .= "  , MIN(ISNULL(有効設定_食材.開始日,ISNULL(有効設定_大分類.開始日,ISNULL(有効設定_仕入先.開始日,'0000/00/00')))) " .
                "      , MIN(ISNULL(有効設定_食材.終了日,ISNULL(有効設定_大分類.終了日,ISNULL(有効設定_仕入先.終了日,'9999/99/99')))) ";
        } else {
            $sql .= "  , ISNULL(M_割戻価格設定.[開始日],'0000/00/00') " .
                "      , ISNULL(M_割戻価格設定.[終了日],'9999/99/99') ";
        }

        $sql .= /** @lang text */
            "  , " . $higherPhase . " AS 設定単位 " .
            "  , " . ($higherPhase == "3" ? " CASE WHEN MIN(有効設定_食材.企業CD) IS NOT NULL THEN 3 ELSE " : "") .
            ($higherPhase == "2" || $higherPhase == "3" ? " CASE WHEN MIN(有効設定_大分類.企業CD) IS NOT NULL THEN 2 ELSE " : "") .
            "    CASE WHEN MIN(有効設定_仕入先.企業CD) IS NOT NULL THEN 1 ELSE 0 END " .
            ($higherPhase == "2" || $higherPhase == "3" ? " END " : "") .
            ($higherPhase == "3" ? " END " : "") .
            "    AS 有効設定 " .
            "  , M_企業仕入先.[仕入先略称] " .
            "  , " . ($higherPhase == "2" || $higherPhase == "3" ? "ISNULL(M_大分類.[大分類名称],'')" : "''") .
            "  , " . ($higherPhase == "3" ? "M_企業食材.[企業食材名称]" : "''") .
            "  , " . ($higherPhase == "3" ? "M_業者企業食材.[規格]" : "''");
        /* 上位設定を加味する場合は、有効設定で有効な情報を引き継ぐ */
        if ($higherPhase == "3" && $criteria["displaySettings"] == "1") {
            $sql .= "  , MIN(ISNULL(有効設定_食材.価格設定,ISNULL(有効設定_大分類.価格設定,ISNULL(有効設定_仕入先.価格設定,0)))) " .
                "      , MIN(ISNULL(有効設定_食材.価格,ISNULL(有効設定_大分類.価格,ISNULL(有効設定_仕入先.価格,0)))) ";
        } else {
            $sql .= "  , ISNULL(M_割戻価格設定.価格設定,0) " .
                "      , ISNULL(M_割戻価格設定.価格,0) ";
        }

        $groupBaikaAndStartDateQuery = "";
        if ($higherPhase == "3") {
            /* 消費税区分が内税の場合は、すでに税込である単価から税を抜く処理を入れる */
            /*      軽減税率開始日を含む月度の開始日以前  → CEILING(整数に切り上げ)を使い、M_業者企業食材.[本部旧売価] を コントロール.消費税率 で割り、小数第3位を切り上げる */
            /*      軽減税率開始日を含む月度の開始日以降  → 消費税率区分によって税率を判断し、fn_金額計算_単価消費税取得を使った消費税計算を行い、税抜計算を行う */

            $taxKubunQuery = " CASE WHEN (CASE WHEN ISNULL(新消費税区分開始日, '') = '' THEN '9999/99/99' ELSE 新消費税区分開始日 END) <= パラメータ.基準日 THEN 新消費税区分 ELSE M_業者企業食材.消費税区分 END ";

            $groupBaikaAndStartDateQuery
                .= " ,   CASE WHEN ${taxKubunQuery} = 1 "
                /* 月度フラグ→"1"固定 */
                . "           THEN CASE WHEN LEFT(dbo.fn_GetGetsudoHanni2(LEFT(ｺﾝﾄﾛｰﾙ.軽減税率開始日, 7),M_企業仕入先.締日,1),10) <= パラメータ.基準日 "
                . "                     THEN M_業者企業食材.[本部旧売価] "
                . "                          -  dbo.fn_金額計算_単価消費税取得(M_業者企業食材.[本部旧売価] "
                . "                                                         ,CASE WHEN M_業者企業食材.消費税率区分 = 0 THEN コントロール.軽減税率 ELSE コントロール.消費税率 END "
                . "                                                         ,1,M_企業仕入先.消費税端数処理区分) "
                . "                     ELSE CEILING(M_業者企業食材.[本部旧売価] * 10000 / ( 100 + コントロール.消費税率)) / 100 END  "
                . "           ELSE M_業者企業食材.[本部旧売価] END  "
                . "  ,   CASE WHEN ${taxKubunQuery} = 1 "
                . "           THEN CASE WHEN LEFT(dbo.fn_GetGetsudoHanni2(LEFT(ｺﾝﾄﾛｰﾙ.軽減税率開始日, 7),M_企業仕入先.締日,1),10) <= パラメータ.基準日 "
                . "                     THEN M_業者企業食材.[本部新売価] "
                . "                          -  dbo.fn_金額計算_単価消費税取得(M_業者企業食材.[本部新売価] "
                . "                                                         ,CASE WHEN M_業者企業食材.消費税率区分 = 0 THEN コントロール.軽減税率 ELSE コントロール.消費税率 END "
                . "                                                         ,1,M_企業仕入先.消費税端数処理区分) "
                . "                     ELSE CEILING(M_業者企業食材.[本部新売価] * 10000 / ( 100 + コントロール.消費税率)) / 100 END  "
                . "           ELSE M_業者企業食材.[本部新売価] END  "
                . "  , M_業者企業食材.[新単価開始日] ";
            $sql .= $groupBaikaAndStartDateQuery;
        } else {
            $sql .= ", 0 AS 本部旧売価 "
                . "  , 0 AS 本部新売価 "
                . "  , '' AS 新単価開始日 ";
        }

        /* 上位設定の登録の場合は、行番号は0をセットする */
        if ((($criteria["nonDisplayMeisai_Shokuzai"] != "1" && ($higherPhase == "2" || $higherPhase == "1"))
                || ($criteria["nonDisplayMeisai_Daibunrui"] != "1" && $higherPhase == "1"))
            && (!$criteria["lowerSettingsNothingFlg"])) {
            $sql .= "  , 0 AS 行番号 ";
        } else {
            $sql .= "  , ROW_NUMBER() OVER( ORDER BY " .
                "             M_業者企業食材.企業CD " .
                "            ,M_業者企業食材.業者CD ";
            if ($higherPhase == "3") {
                $sql .= "  ,M_企業食材.大分類CD,M_業者企業食材.企業食材CD ";
            } elseif ($higherPhase == "2") {
                $sql .= "  ,M_企業食材.大分類CD ";
            }
            $sql .= "    ) AS 行番号 ";
        }

        $sql .= "FROM " .
            "  M_業者企業食材 WITH(NOLOCK) " .
            "  CROSS JOIN ( " .
            "  SELECT :kigyoCode AS 企業CD " .
            "       , :shokuzaiNameLike AS 食材名称 " .
            "       , :dateBaseDate_1 AS 基準日 " .
            "  ) パラメータ " .
            "  INNER JOIN ( " .
            "      SELECT" .
            "        ID" .
            "        , CASE WHEN 新消費税開始日 <= :dateBaseDate_2 " .
            "          THEN 新消費税率 ELSE 旧消費税率 END AS 消費税率" .
            "        , 軽減税率開始日 " .
            "        , CASE WHEN 軽減税率開始日 <= :dateBaseDate_5 " .
            "          THEN 新軽減税率 ELSE 旧軽減税率 END AS 軽減税率" .
            "      FROM M_コントロール WITH (NOLOCK) " .
            "  ) コントロール " .
            "  ON ID = 1 " .
            "  INNER JOIN M_企業食材 WITH(NOLOCK) " .
            "   ON M_企業食材.企業CD     = M_業者企業食材.企業CD " .
            "  AND M_企業食材.企業食材CD = M_業者企業食材.企業食材CD " .
            "  INNER JOIN M_企業仕入先 WITH(NOLOCK) " .
            "   ON M_企業仕入先.企業CD   = M_業者企業食材.企業CD " .
            "  AND M_企業仕入先.仕入先CD = M_業者企業食材.業者CD " .
            "  LEFT JOIN M_大分類 WITH(NOLOCK) " .
            "   ON M_大分類.企業CD   = M_企業食材.[企業CD] " .
            "  AND M_大分類.大分類CD = M_企業食材.[大分類CD] " .
            "  LEFT JOIN M_割戻価格設定 WITH(NOLOCK) " .
            "   ON M_割戻価格設定.企業CD     = M_業者企業食材.企業CD " .
            "  AND M_割戻価格設定.仕入先CD   = M_業者企業食材.業者CD " .
            ($higherPhase == "2" || $higherPhase == "3" ?
                " AND M_割戻価格設定.大分類CD = M_企業食材.[大分類CD] " :
                " AND M_割戻価格設定.大分類CD = 0 ") .
            ($higherPhase == "3" ?
                " AND M_割戻価格設定.企業食材CD = M_業者企業食材.企業食材CD AND M_割戻価格設定.業者食材CD = M_業者企業食材.業者食材CD " :
                " AND M_割戻価格設定.企業食材CD = '' ");
        if ($criteria['baseDateLater'] == "0") {
            // "時点"が選択されている場合は適用開始日が基準日以降で絞り込む
            $sql .= " AND ISNULL(M_割戻価格設定.[開始日],'0000/00/00') <= パラメータ.基準日 ";
        }
        $sql .= " AND ISNULL(M_割戻価格設定.[終了日],'9999/99/99') >= パラメータ.基準日 ";

        $sql .= "  LEFT JOIN M_割戻価格設定 有効設定_仕入先 WITH(NOLOCK) " .
            "   ON 有効設定_仕入先.企業CD     = M_業者企業食材.企業CD " .
            "  AND 有効設定_仕入先.仕入先CD   = M_業者企業食材.業者CD " .
            "  AND 有効設定_仕入先.大分類CD   = 0 " .
            "  AND 有効設定_仕入先.企業食材CD = '' " .
            ($criteria['baseDateLater'] == "0" ? "  AND ISNULL(有効設定_仕入先.[開始日],'0000/00/00') <= パラメータ.基準日 " : "") .
            "  AND ISNULL(有効設定_仕入先.[終了日],'9999/99/99') >= パラメータ.基準日 " .
            "  LEFT JOIN M_割戻価格設定 有効設定_大分類 WITH(NOLOCK) " .
            "   ON 有効設定_大分類.企業CD     = M_業者企業食材.企業CD " .
            "  AND 有効設定_大分類.仕入先CD   = M_業者企業食材.業者CD " .
            "  AND 有効設定_大分類.大分類CD   = M_企業食材.[大分類CD] " .
            "  AND 有効設定_大分類.企業食材CD = '' " .
            ($criteria['baseDateLater'] == "0" ? "  AND ISNULL(有効設定_大分類.[開始日],'0000/00/00') <= パラメータ.基準日 " : "") .
            "  AND ISNULL(有効設定_大分類.[終了日],'9999/99/99') >= パラメータ.基準日 " .
            "  LEFT JOIN M_割戻価格設定 有効設定_食材 WITH(NOLOCK) " .
            "   ON 有効設定_食材.企業CD     = M_業者企業食材.企業CD " .
            "  AND 有効設定_食材.仕入先CD   = M_業者企業食材.業者CD " .
            "  AND 有効設定_食材.大分類CD   = M_企業食材.[大分類CD] " .
            "  AND 有効設定_食材.企業食材CD = M_業者企業食材.企業食材CD " .
            "  AND 有効設定_食材.業者食材CD = M_業者企業食材.業者食材CD " .
            ($criteria['baseDateLater'] == "0" ? "  AND ISNULL(有効設定_食材.[開始日],'0000/00/00') <= パラメータ.基準日 " : "") .
            "  AND ISNULL(有効設定_食材.[終了日],'9999/99/99') >= パラメータ.基準日 " .

            " WHERE M_業者企業食材.[企業CD] = パラメータ.企業CD ";
        if ($criteria['shiiresaki'] != "0") {
            $sql .= " AND M_業者企業食材.業者CD = :shiiresakiCode ";
        }
        if ($criteria['daibunrui'] != "0") {
            $sql .= " AND M_企業食材.[大分類CD] = :daibunruiCode ";
        }

        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if (!empty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND M_業者企業食材.[企業食材CD] = :shokuzaiCodeFrom';
                }
                break;
            case CodeMethod::MULTIPLE:
                if (!empty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeListArray = explode("\r\n", $criteria['shokuzaiCodeList']);
                    $sql .= ' AND ( ';
                    foreach ($shokuzaiCodeListArray as $key => $value) {
                        $sql .= ($key !== 0 ? " OR " : "") . " M_業者企業食材.[企業食材CD] = :shokuzaiCode_" . $key;
                    }
                    $sql .= ' ) ';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if (!empty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND M_業者企業食材.[企業食材CD] LIKE :shokuzaiCodeLike';
                }
                break;
            case CodeMethod::RANGE:
                if (!empty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND M_業者企業食材.[企業食材CD] >= :shokuzaiCodeFrom';
                }
                if (!empty($criteria['shokuzaiCodeTo'])) {
                    $sql .= ' AND M_業者企業食材.[企業食材CD] <= :shokuzaiCodeTo';
                }
                break;
        }
        if ($criteria['shokuzaiName'] != "") {
            $sql .= " AND (M_企業食材.[企業食材名称] LIKE パラメータ.食材名称 OR M_企業食材.[企業食材ｶﾅ名称] LIKE パラメータ.食材名称) ";
        }

        /* 表示対象データ(対象設定) 未設定分抽出 絞り込み  */
        if ($criteria['extractionNotConfigured'] == "1") {
            $sql .= /** @lang text */
                "     AND 有効設定_食材.企業CD IS NULL "
                . "   AND 有効設定_大分類.企業CD IS NULL "
                . "   AND 有効設定_仕入先.企業CD IS NULL ";
        } else {
            /* 表示対象データ(仕入先/大分類/食材) 絞り込み */
            switch ($higherPhase) {
                case "1":  /* 仕入先 */
                    /* 未設定 or 設定済 */
                    if ($criteria["displayData_Shiiresaki"] == "0" || $criteria["displayData_Shiiresaki"] == "1") {
                        $sql .= /** @lang text */
                            " AND " . ($criteria["displayData_Shiiresaki"] == "0" ? " NOT " : "") . " EXISTS ( "
                            . "  SELECT 'X' FROM M_割戻価格設定 割戻設定_仕入先 "
                            . "       WHERE M_業者企業食材.企業CD = 割戻設定_仕入先.企業CD "
                            . "         AND M_業者企業食材.業者CD = 割戻設定_仕入先.仕入先CD "
                            . "         AND 割戻設定_仕入先.大分類CD = 0 "
                            . "         AND 割戻設定_仕入先.企業食材CD = '' ";
                        if ($criteria['baseDateLater'] == "0") {
                            // "時点"が選択されている場合は適用開始日が基準日以降で絞り込む
                            $sql .= " AND ISNULL(割戻設定_仕入先.[開始日],'0000/00/00') <= :dateBaseDate_3 ";
                        }
                        $sql .= " AND ISNULL(割戻設定_仕入先.[終了日],'9999/99/99') >= :dateBaseDate_4 ";
                        $sql .= "     ) ";
                    }
                    break;
                case "2": /* 大分類 */
                    /* 未設定 or 設定済 */
                    if ($criteria["displayData_Daibunrui"] == "0" || $criteria["displayData_Daibunrui"] == "1") {
                        $sql .= /** @lang text */
                            " AND " . ($criteria["displayData_Daibunrui"] == "0" ? " NOT " : "") . " EXISTS ( "
                            . " SELECT 'X' FROM M_割戻価格設定 割戻設定_大分類 "
                            . "       WHERE M_業者企業食材.企業CD = 割戻設定_大分類.企業CD "
                            . "         AND M_業者企業食材.業者CD = 割戻設定_大分類.仕入先CD "
                            . "         AND M_企業食材.[大分類CD] = 割戻設定_大分類.大分類CD "
                            . "         AND 割戻設定_大分類.企業食材CD = '' ";
                        if ($criteria['baseDateLater'] == "0") {
                            // "時点"が選択されている場合は適用開始日が基準日以降で絞り込む
                            $sql .= " AND ISNULL(割戻設定_大分類.[開始日],'0000/00/00') <= :dateBaseDate_3 ";
                        }
                        $sql .= " AND ISNULL(割戻設定_大分類.[終了日],'9999/99/99') >= :dateBaseDate_4 ";
                        $sql .= "     ) ";
                    }
                    break;
                case "3": /* 食材 */
                    /* 未設定 or 設定済 */
                    if ($criteria["displayData_Shokuzai"] == "0" || $criteria["displayData_Shokuzai"] == "1") {
                        $sql .= /** @lang text */
                            " AND " . ($criteria["displayData_Shokuzai"] == "0" ? " NOT " : "") . " EXISTS ( "
                            . " SELECT 'X' FROM M_割戻価格設定 割戻設定_食材 "
                            . "       WHERE M_業者企業食材.企業CD = 割戻設定_食材.企業CD "
                            . "         AND M_業者企業食材.業者CD = 割戻設定_食材.仕入先CD "
                            . "         AND M_企業食材.[大分類CD]   = 割戻設定_食材.大分類CD "
                            . "         AND M_業者企業食材.[企業食材CD] = 割戻設定_食材.企業食材CD "
                            . "         AND M_業者企業食材.[業者食材CD] = 割戻設定_食材.業者食材CD ";
                        if ($criteria['baseDateLater'] == "0") {
                            // "時点"が選択されている場合は適用開始日が基準日以降で絞り込む
                            $sql .= " AND ISNULL(割戻設定_食材.[開始日],'0000/00/00') <= :dateBaseDate_3 ";
                        }
                        $sql .= " AND ISNULL(割戻設定_食材.[終了日],'9999/99/99') >= :dateBaseDate_4 ";
                        $sql .= "     ) ";
                    }
                    break;
                default:
            }
        }

        /* 表示対象データ(取扱食材) 取扱終了食材表示可否について絞り込み */
        if ($criteria["displayHandlingEndShokuzai"] !== "1") {
            $sql .= " AND M_業者企業食材.取扱終了日 >= パラメータ.基準日 ";
        }

        $sql .= "  GROUP BY  " .
            "    M_業者企業食材.[企業CD] " .
            "  , M_業者企業食材.[業者CD] " .
            ($higherPhase == "2" || $higherPhase == "3" ? " , M_企業食材.[大分類CD]" : "") .
            ($higherPhase == "3" ? " , M_業者企業食材.[企業食材CD]" : "") .
            ($higherPhase == "3" ? " , M_業者企業食材.[業者食材CD]" : "") .
            "  , ISNULL(M_割戻価格設定.[開始日],'0000/00/00') " .
            "  , ISNULL(M_割戻価格設定.[終了日],'9999/99/99') " .
            "  , M_企業仕入先.[仕入先略称] " .
            ($higherPhase == "2" || $higherPhase == "3" ? " , ISNULL(M_大分類.[大分類名称],'')" : "") .
            ($higherPhase == "3" ? " , M_企業食材.[企業食材名称]" : "") .
            ($higherPhase == "3" ? " , M_業者企業食材.[規格]" : "") .
            "  , ISNULL(M_割戻価格設定.価格設定,0) " .
            "  , ISNULL(M_割戻価格設定.価格,0) ";
        if ($higherPhase == "3") {
            /* 本部旧売価,本部新売価,新単価開始日 */
            $sql .= $groupBaikaAndStartDateQuery;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($criteria['shiiresaki'] != "0") {
            $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresaki']);
        }
        if ($criteria['daibunrui'] != "0") {
            $stmt->bindIntValue('daibunruiCode', Substr($criteria['daibunrui'], 8, 4));
        }
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if (!empty($criteria['shokuzaiCodeFrom'])) {
                    $stmt->bindStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if (!empty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeListArray = explode("\r\n", $criteria['shokuzaiCodeList']);
                    foreach ($shokuzaiCodeListArray as $key => $value) {
                        $stmt->bindStrValue('shokuzaiCode_' . $key, $value);
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if (!empty($criteria['shokuzaiCodeFrom'])) {
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $stmt->bindStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if (!empty($criteria['shokuzaiCodeFrom'])) {
                    $stmt->bindStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if (!empty($criteria['shokuzaiCodeTo'])) {
                    $stmt->bindStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }
        $shokuzaiNameLike = "";
        if (!empty($criteria['shokuzaiName'])) {
            $shokuzaiNameLike = $this->formatToFuzzySearch($criteria['shokuzaiName']);
        }
        $stmt->bindStrValue('shokuzaiNameLike', $shokuzaiNameLike);
        $stmt->bindStrValue('dateBaseDate_1', $criteria['dateBaseDate']);
        $stmt->bindStrValue('dateBaseDate_2', $criteria['dateBaseDate']);
        if (strpos($sql, 'dateBaseDate_3')) {
            $stmt->bindStrValue('dateBaseDate_3', $criteria['dateBaseDate']);
        }
        if (strpos($sql, 'dateBaseDate_4')) {
            $stmt->bindStrValue('dateBaseDate_4', $criteria['dateBaseDate']);
        }
        $stmt->bindStrValue('dateBaseDate_5', $criteria['dateBaseDate']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WTM_割戻設定]レコード取得処理（割戻設定レイヤ用）。
     *\
     * @param string $shiiresakiCode     仕入先コード
     * @param string $daibunruiCode      大分類コード
     * @param string $kigyoShokuzaiCode  企業食材コード
     * @param string $gyoshaShokuzaiCode 業者食材コード
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectRebateSettingItemByShokuzaiCode(string $shiiresakiCode, string $daibunruiCode, string $kigyoShokuzaiCode, string $gyoshaShokuzaiCode): array
    {
        //SQL構築(表示用リスト取得)
        $sql = "SELECT "
            . "    M_割戻価格設定.[企業CD]"
            . "    , M_割戻価格設定.[仕入先CD]"
            . "    , M_割戻価格設定.[大分類CD]"
            . "    , M_割戻価格設定.[企業食材CD]"
            . "    , M_割戻価格設定.[業者食材CD]"
            . "    , M_割戻価格設定.[開始日]"
            . "    , M_割戻価格設定.[終了日]"
            . "    , M_割戻価格設定.[価格設定]"
            . "    , M_割戻価格設定.[価格]"
            . "    , CASE WHEN M_割戻価格設定.[企業食材CD] <> '' THEN 3"
            . "      ELSE CASE WHEN M_割戻価格設定.[大分類CD] <> 0"
            . "           THEN 2 ELSE 1 END END AS 設定単位"
            . "    , '' AS 有効設定"
            . "  FROM"
            . "    M_割戻価格設定 WITH(NOLOCK)"
            . "  WHERE"
            . "    M_割戻価格設定.[企業CD] = :kigyoCode"
            . "    AND M_割戻価格設定.[仕入先CD] = :shiiresakiCode"
            . "    AND M_割戻価格設定.[大分類CD] = :daibunruiCode"
            . "    AND M_割戻価格設定.[企業食材CD] = :kigyoShokuzaiCode"
            . "    AND M_割戻価格設定.[業者食材CD] = :gyoshaShokuzaiCode"
            . "  ORDER BY"
            . "    M_割戻価格設定.[企業CD]"
            . "    , M_割戻価格設定.[仕入先CD]"
            . "    , M_割戻価格設定.[大分類CD]"
            . "    , M_割戻価格設定.[企業食材CD]"
            . "    , M_割戻価格設定.[業者食材CD]"
            . "    , M_割戻価格設定.[開始日]";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindStrValue('daibunruiCode', $daibunruiCode);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $gyoshaShokuzaiCode);
        //複数項目取得
        $data = $stmt->selectArrayData();
        $stmt = NULL;

        //大分類/仕入先設定で、データがないものに関しては空白表示をさせるため行を１つ追加する
        if ($kigyoShokuzaiCode === '' && COUNT($data) === 0) {
            $data += array(["企業CD"   => $this->getAspitSession()->workComCode(),
                            "仕入先CD"  => $shiiresakiCode,
                            "大分類CD"  => $daibunruiCode,
                            "企業食材CD" => $kigyoShokuzaiCode,
                            "業者食材CD" => $gyoshaShokuzaiCode,
                            "開始日"    => "0000/00/00",
                            "終了日"    => "9999/99/99",
                            "価格設定"   => "",
                            "価格"     => "",
                            "本部旧売価"  => "",
                            "本部新売価"  => "",
                            "新単価開始日" => "",
                            "設定単位"   => (!empty($kigyoShokuzaiCode) ? "3" : ($daibunruiCode !== "0" ? "2" : "1")),
                            "有効設定"   => "",]);
        }
        return $data;
    }

    /**
     * [WTM_割戻設定]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WTM_割戻設定].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectWorkPagingItem(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WTM_割戻設定] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] <> 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //集約結果取得
        $pagingData->total = $stmt->selectCaluculateFirst();
        $stmt = NULL;

        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        // 開始行上位仕入先フラグ --> 表示明細開始行の上位仕入先の行であれば1、そうでなければ0をセット
        // 開始行上位大分類フラグ --> 表示明細開始行の上位大分類の行であれば1、そうでなければ0をセット
        $sql =
            " SELECT " .
            "  WTM_割戻設定.[作成日時] " .
            "  , WTM_割戻設定.[AspitID] " .
            "  , WTM_割戻設定.[企業CD] " .
            "  , WTM_割戻設定.[仕入先CD] " .
            "  , WTM_割戻設定.[大分類CD] " .
            "  , WTM_割戻設定.[企業食材CD] " .
            "  , WTM_割戻設定.[業者食材CD] " .
            "  , WTM_割戻設定.[開始日] " .
            "  , WTM_割戻設定.[終了日] " .
            "  , WTM_割戻設定.[設定単位] " .
            "  , CASE WTM_割戻設定.[設定単位] " .
            "    WHEN 1 THEN CONVERT(varchar,WTM_割戻設定.[仕入先CD]) " .
            "    WHEN 2 THEN CONVERT(varchar,WTM_割戻設定.[大分類CD]) " .
            "           ELSE WTM_割戻設定.[企業食材CD] END AS コード " .
            "  , WTM_割戻設定.[有効設定] " .
            "  , WTM_割戻設定.[仕入先名] " .
            "  , WTM_割戻設定.[大分類名] " .
            "  , WTM_割戻設定.[企業食材名称] " .
            "  , WTM_割戻設定.[規格] " .
            "  , WTM_割戻設定.[価格設定] " .
            "  , WTM_割戻設定.[価格] " .
            "  , WTM_割戻設定.[本部旧売価] " .
            "  , WTM_割戻設定.[本部新売価] " .
            "  , WTM_割戻設定.[新単価開始日] " .
            "  , ISNULL(M_割戻基本設定.[割戻単価桁数],0) AS 割戻単価桁数 " .
            "  , ISNULL(M_割戻基本設定.[割戻単価端数処理],0) AS 割戻単価端数処理 " .
            "  , WTM_割戻設定.[行番号] " .
            "  , CASE WHEN 開始行仕入先設定.仕入先CD IS NOT NULL THEN 1 ELSE 0 END AS 開始行上位仕入先フラグ" .
            "  , CASE WHEN 開始行大分類設定.大分類CD IS NOT NULL THEN 1 ELSE 0 END AS 開始行上位大分類フラグ" .
            "  , 0 AS 行表示フラグ " .
            " FROM [WTM_割戻設定] WITH(NOLOCK) " .
            "  CROSS JOIN ( " .
            "  SELECT  :createDateTime AS 作成日時 " .
            "        , :aspitID AS AspitID " .
            "        , :rowNumberFrom AS 開始行番号 " .
            "        , :rowNumberTo   AS 終了行番号 " .
            "  ) パラメータ " .
            " LEFT JOIN [M_割戻基本設定] WITH(NOLOCK) " .
            "  ON M_割戻基本設定.企業CD  = WTM_割戻設定.企業CD " .
            " AND M_割戻基本設定.仕入先CD = WTM_割戻設定.仕入先CD " .
            " LEFT JOIN [WTM_割戻設定] 開始行仕入先設定" .
            "    ON [WTM_割戻設定].[作成日時] = 開始行仕入先設定.[作成日時] " .
            "   AND [WTM_割戻設定].[AspitID] = 開始行仕入先設定.[AspitID] " .
            "   AND [WTM_割戻設定].[仕入先CD] = 開始行仕入先設定.[仕入先CD] " .
            "   AND [WTM_割戻設定].大分類CD = 0" .
            "   AND 開始行仕入先設定.行番号 = パラメータ.開始行番号 " .
            " LEFT JOIN [WTM_割戻設定] 開始行大分類設定" .
            "    ON [WTM_割戻設定].[作成日時] = 開始行大分類設定.[作成日時] " .
            "   AND [WTM_割戻設定].[AspitID] = 開始行大分類設定.[AspitID] " .
            "   AND [WTM_割戻設定].[仕入先CD] = 開始行大分類設定.[仕入先CD] " .
            "   AND [WTM_割戻設定].大分類CD   = 開始行大分類設定.[大分類CD] " .
            "   AND 開始行大分類設定.行番号 = パラメータ.開始行番号 " .
            " WHERE WTM_割戻設定.[作成日時] = パラメータ.作成日時 " .
            "   AND WTM_割戻設定.[AspitID] = パラメータ.AspitID " .
            "   AND ( (WTM_割戻設定.[行番号] BETWEEN パラメータ.開始行番号 AND パラメータ.終了行番号) OR WTM_割戻設定.[行番号] = 0 ) " .
            "  ORDER BY " .
            "      WTM_割戻設定.企業CD " .
            "      ,WTM_割戻設定.仕入先CD " .
            "      ,WTM_割戻設定.大分類CD " .
            "      ,WTM_割戻設定.企業食材CD " .
            "      ,WTM_割戻設定.行番号 ";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        // 上位設定(行番号=0)を表示する都合上、load_view02.ctp側で表示の終了判定に使うため、開始番号～終了番号+1の範囲および行番号=0を持ってくる
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo() + 1);
        //複数項目取得
        $xArray = $stmt->selectArrayData();
        $pagingData->data = $stmt->selectArrayData();
        $stmt = NULL;

        /* 出すべき上位設定データと下位設定データの判断を、[行表示フラグ]にまとめる */
        $meisaiStartFlg = false;
        foreach ($xArray as $key => $row) {
            /* 上位設定(行番号=0)のうち、開始行に関係のない上位設定は出さない */
            if ($row["開始行上位仕入先フラグ"] === "0" && $row["開始行上位大分類フラグ"] === "0" && !$meisaiStartFlg) {
                continue;
            }
            /* 明細行が始まれば明細スタートフラグを立てる */
            if ($row["行番号"] !== "0") {
                $meisaiStartFlg = true;
            }
            /* 行番号が終了番号を超えたら書き出し終了 */
            if ($row["行番号"] > $pagingData->rowNumberTo()) {
                break;
            }
            /* 上記条件をくぐり抜けたデータが表示対象となる */
            $xArray[$key]["行表示フラグ"] = "1";

            /* 表示最終行でかつ、次ページのデータがある場合はここで表示終了（次ページが存在しない場合は、残りの行番号=0(上位設定をすべて出したい)） */
            if ($row["行番号"] == $pagingData->rowNumberTo() && $pagingData->maxpage !== $pagingData->page) {
                break;
            }
        }

        $pagingData->data = $xArray;
        return $pagingData;
    }

    /**
     * [M_割戻価格設定]レコード削除処理。
     *
     * @param array $data [M_割戻価格設定]の項目を保持する配列
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function DeleteTranData(array $data): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE [M_割戻価格設定]
WHERE 企業CD = :kigyoCode
  AND 仕入先CD = :shiiresakiCode
  AND 大分類CD = :daibunruiCode
  AND 企業食材CD = :kigyoShokuzaiCode
  AND 業者食材CD = :gyoshaShokuzaiCode
SQL;
        //登録予定マスタレコードを1件ずつ登録
        $whereOrList = [];
        for ($i = 0; $i < $data["rowCount_insertTable"]; $i++) {
            if ($data['rowUpperSettingFlg_' . $i] == "0" && $data['rowDeleteFlg_' . $i] == "0" && !empty($data['rebateSettingValue_' . $i])) {
                $whereOrList += [$i => " ( 価格設定 = :rebateSetting_" . $i . " AND 価格 = :rebateSettingValue_" . $i . " AND 開始日 = :startDate_" . $i . " AND 終了日 = :endDate_" . $i . " ) "];
            }
        }
        if (COUNT($whereOrList) > 0) {
            $sql .= " AND NOT ( " . implode(" OR ", $whereOrList) . " ) ";
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $data['shiiresakiCode_insertTable']);
        $stmt->bindIntValue('daibunruiCode', $data['daibunruiCode_insertTable']);
        $stmt->bindStrValue('kigyoShokuzaiCode', $data['kigyoShokuzaiCode_insertTable']);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $data['gyoshaShokuzaiCode_insertTable']);
        for ($i = 0; $i < $data["rowCount_insertTable"]; $i++) {
            if ($data['rowUpperSettingFlg_' . $i] == "0" && $data['rowDeleteFlg_' . $i] == "0" && !empty($data['rebateSettingValue_' . $i])) {
                $stmt->bindDecValue('rebateSetting_' . $i, $data['rebateSetting_yenOrPercent_' . $i]);
                $stmt->bindDecValue('rebateSettingValue_' . $i, $data['rebateSettingValue_' . $i]);
                $stmt->bindStrValue('startDate_' . $i, (!empty($data['dateRebateSettingStartDate_' . $i]) ? $data['dateRebateSettingStartDate_' . $i] : "0000/00/00"));
                $stmt->bindStrValue('endDate_' . $i, (!empty($data['dateRebateSettingEndDate_' . $i]) ? $data['dateRebateSettingEndDate_' . $i] : "9999/99/99"));
            }
        }
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_割戻価格設定]レコード存在チェック。
     *
     * @param array $data     [M_割戻価格設定]の項目を保持する配列
     * @param int   $rowIndex 行番号
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistsRebateSettingMasterByKey($data, $rowIndex): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_割戻価格設定] WITH(NOLOCK) 
WHERE M_割戻価格設定.[企業CD] = :kigyoCode
  AND M_割戻価格設定.[仕入先CD] = :shiiresakiCode
  AND M_割戻価格設定.[大分類CD] = :daibunruiCode
  AND M_割戻価格設定.[企業食材CD] = :kigyoShokuzaiCode
  AND M_割戻価格設定.[業者食材CD] = :gyoshaShokuzaiCode
SQL;

        if ($data['rowUpperSettingFlg_' . $rowIndex] == "0" && $data['rowDeleteFlg_' . $rowIndex] == "0") {
            $sql .= " AND M_割戻価格設定.価格設定 = :rebateSetting "
                . "   AND M_割戻価格設定.価格 = :rebateSettingValue "
                . "   AND M_割戻価格設定.開始日 = :startDate "
                . "   AND M_割戻価格設定.終了日 = :endDate ";
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $data['shiiresakiCode_insertTable']);
        $stmt->bindIntValue('daibunruiCode', $data['daibunruiCode_insertTable']);
        $stmt->bindStrValue('kigyoShokuzaiCode', $data['kigyoShokuzaiCode_insertTable']);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $data['gyoshaShokuzaiCode_insertTable']);
        if ($data['rowDeleteFlg_' . $rowIndex] == "0") {
            $stmt->bindDecValue('rebateSetting', $data['rebateSetting_yenOrPercent_' . $rowIndex]);
            $stmt->bindDecValue('rebateSettingValue', $data['rebateSettingValue_' . $rowIndex]);
            $stmt->bindStrValue('startDate', $data['dateRebateSettingStartDate_' . $rowIndex]);
            $stmt->bindStrValue('endDate', $data['dateRebateSettingEndDate_' . $rowIndex]);
        }

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_割戻価格設定]レコード登録処理。
     *
     * @param array $data     [M_割戻価格設定]の項目を保持する配列
     * @param int   $rowIndex 行番号
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertTranData(array $data, int $rowIndex): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_割戻価格設定]
(  [企業CD]
  , [仕入先CD]
  , [大分類CD]
  , [企業食材CD]
  , [業者食材CD]
  , [開始日]
  , [終了日]
  , [価格設定]
  , [価格]
  , [ﾕｰｻﾞID]
  , [更新日付]
) 
SELECT
  :kigyoCode AS 企業CD
  , :shiiresakiCode AS 仕入先CD
  , :daibunruiCode AS 大分類CD
  , :kigyoShokuzaiCode AS 企業食材CD
  , :gyoshaShokuzaiCode AS 業者食材CD
  , :startDate AS 開始日
  , :endDate AS 終了日
  , :rebateSetting AS 価格設定
  , :rebateSettingValue AS 価格
  , :userId AS ﾕｰｻﾞID
  , :updateDateTime AS 更新日付
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $data['shiiresakiCode_insertTable']);
        $stmt->bindIntValue('daibunruiCode', $data['daibunruiCode_insertTable']);
        $stmt->bindStrValue('kigyoShokuzaiCode', $data['kigyoShokuzaiCode_insertTable']);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $data['gyoshaShokuzaiCode_insertTable']);
        $stmt->bindStrValue('startDate', $data['dateRebateSettingStartDate_' . $rowIndex]);
        $stmt->bindStrValue('endDate', $data['dateRebateSettingEndDate_' . $rowIndex]);
        $stmt->bindIntValue('rebateSetting', $data['rebateSetting_yenOrPercent_' . $rowIndex]);
        $stmt->bindDecValue('rebateSettingValue', $data['rebateSettingValue_' . $rowIndex]);
        $stmt->bindStrValue('userId', $data['userId']);
        $stmt->bindStrValue('updateDateTime', $data['updateDateTime']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        if ($rowCount > 0) {
            return $rowCount;
        } else {
            throw new AspitDuplicateException($this->getMessage(CODE_INSERTED, '', trim($data['kigyoShokuzaiCode'])), CODE_INSERTED);
        }
    }

    /**
     * [M_割戻基本設定]の存在チェックを行う
     *
     * @param string $shiiresakiCode 仕入先CD
     * @return bool [M_割戻基本設定]存在時:true  [M_割戻基本設定]未存在時:false
     * @throws AspitException DBエラー発生時
     */
    public function selectExistsRebateBaseSettingMasterByKey(string $shiiresakiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_割戻基本設定] WITH(NOLOCK) 
WHERE M_割戻基本設定.[企業CD] = :kigyoCode
  AND M_割戻基本設定.[仕入先CD] = :shiiresakiCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);

        //存在チェック
        return $stmt->selectExistData();
    }
}
