<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「勤怠基本マスタ 有休パターン」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 * @version  Rev 24.1.26  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 */
class Tmf598Dao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

    //region loadPaidHolidayAddPatternMeisai

    /**
     * [勤怠基本マスタ]取得
     *
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectKintaiMasterPaidHolidayUseKubun(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
    [M_勤怠基本].[有休管理設定ﾌﾗｸﾞ]
FROM [M_勤怠基本] WITH(NOLOCK)
WHERE [M_勤怠基本].企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定]取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectPaidHolidayAddPatternMeisai(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
    [M_有休管理ﾊﾟﾀｰﾝ設定].[企業CD]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[有給ﾊﾟﾀｰﾝCD]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分]
  , CASE [M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分] WHEN 2 THEN '社員の'
                                               WHEN 3 THEN 'PAの'
                                               ELSE ''
    END AS 企業設定区分対象
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[有給ﾊﾟﾀｰﾝ名称]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[初回付与日区分]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[二回目以降付与日区分]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[有給付与基準日]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数1]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数2]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数3]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数4]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数5]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数6]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数7]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[自動選択ﾌﾗｸﾞ]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[出勤率加味ﾌﾗｸﾞ]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[ﾕｰｻﾞID]
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[更新日付]
FROM [M_有休管理ﾊﾟﾀｰﾝ設定] WITH(NOLOCK)
WHERE [M_有休管理ﾊﾟﾀｰﾝ設定].企業CD = :kigyoCode
ORDER BY [M_有休管理ﾊﾟﾀｰﾝ設定].[有給ﾊﾟﾀｰﾝCD]

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion

    //region loadLayerPaidHolidayPatternSetting

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定]取得
     *
     * @param string $patternCode       取得ﾊﾟﾀｰﾝCD
     * @param string $kigyoSettingKubun 企業設定区分
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     * @throws AspitDatabaseArgumentException
     */
    public function selectPaidHolidayAddPattern(string $patternCode, string $kigyoSettingKubun): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
    [M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分], 1) AS 企業設定区分
  , CASE WHEN ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分], 1) = 1 THEN ''
          WHEN [M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分] = 2 THEN '社員の'
          ELSE 'PAの'
    END AS 企業設定区分対象
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[有給ﾊﾟﾀｰﾝ名称], '') AS 有給ﾊﾟﾀｰﾝ名称
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[初回付与日区分], 1) AS 初回付与日区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[二回目以降付与日区分], 1) AS 二回目以降付与日区分
  , CASE WHEN ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[有給付与基準日], '') = ''
          THEN '01/01'
          ELSE [M_有休管理ﾊﾟﾀｰﾝ設定].[有給付与基準日]
    END AS 有給付与基準日_1
  , CASE WHEN ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[有給付与基準日], '') = ''
          THEN '01/01'
          ELSE [M_有休管理ﾊﾟﾀｰﾝ設定].[有給付与基準日]
    END AS 有給付与基準日_2
  , ISNULL(NULLIF([M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数1], 0), 10) AS 付与日数1
  , ISNULL(NULLIF([M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数2], 0), 11) AS 付与日数2
  , ISNULL(NULLIF([M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数3], 0), 12) AS 付与日数3
  , ISNULL(NULLIF([M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数4], 0), 14) AS 付与日数4
  , ISNULL(NULLIF([M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数5], 0), 16) AS 付与日数5
  , ISNULL(NULLIF([M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数6], 0), 18) AS 付与日数6
  , ISNULL(NULLIF([M_有休管理ﾊﾟﾀｰﾝ設定].[付与日数7], 0), 20) AS 付与日数7
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[自動選択ﾌﾗｸﾞ], 0) AS 自動選択ﾌﾗｸﾞ
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[出勤率加味ﾌﾗｸﾞ], 0) AS 出勤率加味ﾌﾗｸﾞ
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定].有給ﾊﾟﾀｰﾝCD = :patternCode
 AND [M_有休管理ﾊﾟﾀｰﾝ設定].企業設定区分 = :kigyoSettingKubun
WHERE [M_企業].企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('patternCode', $patternCode);
        $stmt->bindDecValue('kigyoSettingKubun', $kigyoSettingKubun);
        //複数項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数]取得
     *
     * @param string $patternCode           取得ﾊﾟﾀｰﾝCD
     * @param string $kigyoSettingKubun     企業設定区分
     * @param string $automaticSelectionFlg 自動選択ﾌﾗｸﾞ
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectPaidHolidayAddPatternAutomaticSelection(string $patternCode, string $kigyoSettingKubun, string $automaticSelectionFlg): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
    [M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分], 1) AS 企業設定区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号], 1) AS 所定労働日数番号
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数], 48) AS 所定労働日数From
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数1], 1) AS 付与日数1
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数2], 2) AS 付与日数2
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数3], 2) AS 付与日数3
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数4], 2) AS 付与日数4
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数5], 3) AS 付与日数5
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数6], 3) AS 付与日数6
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数7], 3) AS 付与日数7
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD] = :patternCode_1
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分] = :kigyoSettingKubun_1
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号] = 1
WHERE [M_企業].[企業CD] = :kigyoCode_1
UNION ALL
SELECT
    [M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分], 1) AS 企業設定区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号], 2) AS 所定労働日数番号
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数], 0), 73) AS 所定労働日数From
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数1], 0), 3) AS 付与日数1
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数2], 0), 4) AS 付与日数2
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数3], 0), 4) AS 付与日数3
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数4], 0), 5) AS 付与日数4
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数5], 0), 6) AS 付与日数5
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数6], 0), 6) AS 付与日数6
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数7], 0), 7) AS 付与日数7
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD] = :patternCode_2
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分] = :kigyoSettingKubun_2
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号] = 2
WHERE [M_企業].[企業CD] = :kigyoCode_2
UNION ALL
SELECT
[M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分], 1) AS 企業設定区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号], 3) AS 所定労働日数番号
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数], 0), 121) AS 所定労働日数From
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数1], 0), 5) AS 付与日数1
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数2], 0), 6) AS 付与日数2
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数3], 0), 6) AS 付与日数3
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数4], 0), 8) AS 付与日数4
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数5], 0), 9) AS 付与日数5
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数6], 0), 10) AS 付与日数6
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数7], 0), 11) AS 付与日数7
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD] = :patternCode_3
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分] = :kigyoSettingKubun_3
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号] = 3
WHERE [M_企業].[企業CD] = :kigyoCode_3
UNION ALL
SELECT
[M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分], 1) AS 企業設定区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号], 4) AS 所定労働日数番号
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数], 0), 169) AS 所定労働日数From
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数1], 0), 7) AS 付与日数1
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数2], 0), 8) AS 付与日数2
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数3], 0), 9) AS 付与日数3
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数4], 0), 10) AS 付与日数4
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数5], 0), 12) AS 付与日数5
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数6], 0), 13) AS 付与日数6
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数7], 0), 15) AS 付与日数7
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD] = :patternCode_4
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分] = :kigyoSettingKubun_4
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号] = 4
WHERE [M_企業].[企業CD] = :kigyoCode_4
UNION ALL
SELECT
[M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分], 1) AS 企業設定区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号], 5) AS 所定労働日数番号
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数], 0), 217) AS 所定労働日数From
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数1], 0), 10) AS 付与日数1
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数2], 0), 11) AS 付与日数2
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数3], 0), 12) AS 付与日数3
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数4], 0), 14) AS 付与日数4
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数5], 0), 16) AS 付与日数5
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数6], 0), 18) AS 付与日数6
  , IIF($automaticSelectionFlg = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数7], 0), 20) AS 付与日数7
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD] = :patternCode_5
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分] = :kigyoSettingKubun_5
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[所定労働日数番号] = 5
WHERE [M_企業].[企業CD] = :kigyoCode_5

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $rowNumber = 1;
        while ($rowNumber <= 5) {
            $stmt->bindDecValue('kigyoCode_' . $rowNumber, $this->getAspitSession()->workComCode());
            $stmt->bindDecValue('patternCode_' . $rowNumber, $patternCode);
            $stmt->bindDecValue('kigyoSettingKubun_' . $rowNumber, $kigyoSettingKubun);
            $rowNumber++;
        }
        //複数項目取得
        $list = $stmt->selectArrayData();
        //所定労働日数Toを追加
        foreach ($list as $key => $data) {
            if ($key === array_key_last($list) || $list[$key + 1]['所定労働日数From'] === '0') {
                $list[$key]['所定労働日数To'] = '';
            } else {
                $list[$key]['所定労働日数To'] = $list[$key + 1]['所定労働日数From'] - 1 . '日';
            }
        }
        //所定労働日数番号をキーとする配列にする
        return array_reduce($list, function (array $carry, array $item) {
            $key = $item['所定労働日数番号'];
            $carry[$key] = $item;
            return $carry;
        }, []);
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定]企業基本設定取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectPaidHolidayAddPatternKigyoSetting(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
    [M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分]
FROM [M_有休管理ﾊﾟﾀｰﾝ設定] WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 有給ﾊﾟﾀｰﾝCD = -2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectFirstCol();
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定]存在チェック
     *
     * @param string $patternCode       取得ﾊﾟﾀｰﾝCD
     * @param string $kigyoSettingKubun 企業設定区分
     * @return bool
     * @throws AspitDatabaseException
     */
    public function selectExistPaidHolidayAddPattern(string $patternCode, string $kigyoSettingKubun): bool
    {

        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_有休管理ﾊﾟﾀｰﾝ設定] WITH(NOLOCK)
WHERE [M_有休管理ﾊﾟﾀｰﾝ設定].企業CD = :kigyoCode
  AND [M_有休管理ﾊﾟﾀｰﾝ設定].有給ﾊﾟﾀｰﾝCD = :patternCode
  AND [M_有休管理ﾊﾟﾀｰﾝ設定].企業設定区分 = :kigyoSettingKubun

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('patternCode', $patternCode);
        $stmt->bindDecValue('kigyoSettingKubun', $kigyoSettingKubun);
        //複数項目取得
        return $stmt->selectExistData();
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定]更新処理
     *
     * @param array $dataList 更新値
     * @return int
     * @throws AspitDatabaseException
     */
    public function updatePaidHolidayAddPattern(array $dataList): int
    {
        $sql = <<<SQL
        UPDATE [dbo].[M_有休管理ﾊﾟﾀｰﾝ設定]
SET
  [有給ﾊﾟﾀｰﾝ名称] = :patternName
  , [初回付与日区分] = :firstAddDayKubun
  , [二回目以降付与日区分] = :otherAddDayKubun
  , [有給付与基準日] = :baseDate
  , [付与日数1] = :addDay1
  , [付与日数2] = :addDay2
  , [付与日数3] = :addDay3
  , [付与日数4] = :addDay4
  , [付与日数5] = :addDay5
  , [付与日数6] = :addDay6
  , [付与日数7] = :addDay7
  , [自動選択ﾌﾗｸﾞ] = :addPattern
  , [出勤率加味ﾌﾗｸﾞ] = :workRate
  , [ﾕｰｻﾞID] = :userId
  , [更新日付] = :updateDatetime
WHERE
  [企業CD] = :kigyoCode
  AND [有給ﾊﾟﾀｰﾝCD] = :patternCode
  AND [企業設定区分] = :kigyoSettingKubun

SQL;
        $stmt = $this->prepare($sql);
        $stmt = $this->bindPaidControlPatternSetting($stmt, $dataList);

        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定]登録処理
     *
     * @param array $dataList 登録値
     * @return int
     * @throws AspitDatabaseException
     */
    public function insertPaidHolidayAddPattern(array $dataList): int
    {
        $sql = <<<SQL
        INSERT INTO [M_有休管理ﾊﾟﾀｰﾝ設定] (
  企業CD
  , [有給ﾊﾟﾀｰﾝCD]
  , [企業設定区分]
  , [有給ﾊﾟﾀｰﾝ名称]
  , [初回付与日区分]
  , [二回目以降付与日区分]
  , [有給付与基準日]
  , [付与日数1]
  , [付与日数2]
  , [付与日数3]
  , [付与日数4]
  , [付与日数5]
  , [付与日数6]
  , [付与日数7]
  , [自動選択ﾌﾗｸﾞ]
  , [出勤率加味ﾌﾗｸﾞ]
  , [ﾕｰｻﾞID]
  , [更新日付]
)
VALUES (
  :kigyoCode
  , :patternCode
  , :kigyoSettingKubun
  , :patternName
  , :firstAddDayKubun
  , :otherAddDayKubun
  , :baseDate
  , :addDay1
  , :addDay2
  , :addDay3
  , :addDay4
  , :addDay5
  , :addDay6
  , :addDay7
  , :addPattern
  , :workRate
  , :userId
  , :updateDatetime
)

SQL;

        $stmt = $this->prepare($sql);
        $stmt = $this->bindPaidControlPatternSetting($stmt, $dataList);

        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定]登録更新用パラメータ
     *
     * @param AspitStatement $stmt     ステートメントクラス
     * @param array          $dataList 登録更新値
     * @return AspitStatement
     * @throws AspitDatabaseException
     */
    public function bindPaidControlPatternSetting(AspitStatement $stmt, array $dataList): AspitStatement
    {

        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);

        $stmt->bindStrValue('patternCode', $dataList['patternCode']);
        $stmt->bindStrValue('kigyoSettingKubun', $dataList['kigyoSettingKubun']);
        $stmt->bindStrValue('patternName', $dataList['patternName']);
        $stmt->bindStrValue('firstAddDayKubun', $dataList['firstAddDayKubun']);
        if ($dataList['firstAddDayKubun'] === '1') {
            $stmt->bindStrValue('otherAddDayKubun', $dataList['otherAddDayKubun-1']);
        } elseif ($dataList['firstAddDayKubun'] === '2') {
            $stmt->bindStrValue('otherAddDayKubun', $dataList['otherAddDayKubun-2']);
        } else {
            $stmt->bindStrValue('otherAddDayKubun', '1');
        }

        if ($dataList['firstAddDayKubun'] === '3') {
            $firstBaseDate = $dataList['firstAddDayKubun-baseDateMonth'] . '/' . $dataList['firstAddDayKubun-baseDateDay'];
            $stmt->bindStrValue('baseDate', $firstBaseDate);
        } elseif ($dataList['firstAddDayKubun'] === '1' && $dataList['otherAddDayKubun-1'] === '3') {
            $otherBaseDate = $dataList['otherAddDayKubun-baseDateMonth'] . '/' . $dataList['otherAddDayKubun-baseDateDay'];
            $stmt->bindStrValue('baseDate', $otherBaseDate);
        } else {
            $stmt->bindStrValue('baseDate', '');
        }
        if ($dataList['addPattern'] === '0') {
            $stmt->bindStrValue('addDay1', $dataList['addDayCount-1']);
            $stmt->bindStrValue('addDay2', $dataList['addDayCount-2']);
            $stmt->bindStrValue('addDay3', $dataList['addDayCount-3']);
            $stmt->bindStrValue('addDay4', $dataList['addDayCount-4']);
            $stmt->bindStrValue('addDay5', $dataList['addDayCount-5']);
            $stmt->bindStrValue('addDay6', $dataList['addDayCount-6']);
            $stmt->bindStrValue('addDay7', $dataList['addDayCount-7']);
        } else {
            //所定労働日数より自動選択する場合、0を登録
            $stmt->bindStrValue('addDay1', '0');
            $stmt->bindStrValue('addDay2', '0');
            $stmt->bindStrValue('addDay3', '0');
            $stmt->bindStrValue('addDay4', '0');
            $stmt->bindStrValue('addDay5', '0');
            $stmt->bindStrValue('addDay6', '0');
            $stmt->bindStrValue('addDay7', '0');
        }
        $stmt->bindStrValue('addPattern', $dataList['addPattern']);
        if ($dataList['workRate'] === '1') {
            $stmt->bindStrValue('workRate', $dataList['workRate']);
        } else {
            $stmt->bindStrValue('workRate', '0');
        }
        return $stmt;
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定]削除処理
     *
     * @param array $dataList 更新用データ
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteTankaTimeSettingBySetting(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_有休管理ﾊﾟﾀｰﾝ設定
WHERE [dbo].M_有休管理ﾊﾟﾀｰﾝ設定.企業CD = :kigyoCode
  AND [dbo].M_有休管理ﾊﾟﾀｰﾝ設定.有給ﾊﾟﾀｰﾝCD = :patternCode
  AND [dbo].M_有休管理ﾊﾟﾀｰﾝ設定.企業設定区分 = :kigyoSettingKubun
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('patternCode', $dataList['patternCode']);
        $stmt->bindDecValue('kigyoSettingKubun', $dataList['kigyoSettingKubun']);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数]登録処理
     *
     * @param array $dataList 登録値
     * @return int
     * @throws AspitDatabaseException
     */
    public function insertPaidHolidayAddPatternAutomaticSelection(array $dataList): int
    {
        //所定労働日数Fromと付与日数の2次元配列を取得
        $dataListByRange = [];
        for ($rangeNum = 1; $rangeNum <= 5; $rangeNum++) {
            if ($dataList['workDaysFrom-range' . $rangeNum] === '') {
                //所定労働日数Fromに入力がある行のみ登録
                break;
            }
            $dataListByRange[$rangeNum]['workDaysFrom'] = $dataList['workDaysFrom-range' . $rangeNum];
            $dataListByRange[$rangeNum]['addDayCount-1'] = $dataList['addDayCount-range' . $rangeNum . '-1'];
            $dataListByRange[$rangeNum]['addDayCount-2'] = $dataList['addDayCount-range' . $rangeNum . '-2'];
            $dataListByRange[$rangeNum]['addDayCount-3'] = $dataList['addDayCount-range' . $rangeNum . '-3'];
            $dataListByRange[$rangeNum]['addDayCount-4'] = $dataList['addDayCount-range' . $rangeNum . '-4'];
            $dataListByRange[$rangeNum]['addDayCount-5'] = $dataList['addDayCount-range' . $rangeNum . '-5'];
            $dataListByRange[$rangeNum]['addDayCount-6'] = $dataList['addDayCount-range' . $rangeNum . '-6'];
            $dataListByRange[$rangeNum]['addDayCount-7'] = $dataList['addDayCount-range' . $rangeNum . '-7'];
        }
        //SQL構築
        $sql = /** @lang text */
            <<<SQL_INSERT
INSERT INTO [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] (
  企業CD
  , [有給ﾊﾟﾀｰﾝCD]
  , [企業設定区分]
  , [所定労働日数番号]
  , [所定労働日数]
  , [付与日数1]
  , [付与日数2]
  , [付与日数3]
  , [付与日数4]
  , [付与日数5]
  , [付与日数6]
  , [付与日数7]
  , [ﾕｰｻﾞID]
  , [更新日付]
)
VALUES
SQL_INSERT;
        $valuesList = [];
        foreach ($dataListByRange as $rangeNum => $data) {
            $valuesList[] = <<<SQL_VALUES
 (
  :kigyoCode_$rangeNum
  , :patternCode_$rangeNum
  , :kigyoSettingKubun_$rangeNum
  , $rangeNum
  , :workDays_$rangeNum
  , :addDay1_$rangeNum
  , :addDay2_$rangeNum
  , :addDay3_$rangeNum
  , :addDay4_$rangeNum
  , :addDay5_$rangeNum
  , :addDay6_$rangeNum
  , :addDay7_$rangeNum
  , :userId_$rangeNum
  , :updateDatetime_$rangeNum
 )
SQL_VALUES;
        }
        $sql .= implode(',', $valuesList);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($dataListByRange as $rangeNum => $data) {
            $stmt->bindIntValue('kigyoCode_' . $rangeNum, $this->getAspitSession()->workComCode());
            $stmt->bindStrValue('patternCode_' . $rangeNum, $dataList['patternCode']);
            $stmt->bindStrValue('kigyoSettingKubun_' . $rangeNum, $dataList['kigyoSettingKubun']);
            $stmt->bindStrValue('workDays_' . $rangeNum, $data['workDaysFrom']);
            $stmt->bindStrValue('addDay1_' . $rangeNum, $data['addDayCount-1']);
            $stmt->bindStrValue('addDay2_' . $rangeNum, $data['addDayCount-2']);
            $stmt->bindStrValue('addDay3_' . $rangeNum, $data['addDayCount-3']);
            $stmt->bindStrValue('addDay4_' . $rangeNum, $data['addDayCount-4']);
            $stmt->bindStrValue('addDay5_' . $rangeNum, $data['addDayCount-5']);
            $stmt->bindStrValue('addDay6_' . $rangeNum, $data['addDayCount-6']);
            $stmt->bindStrValue('addDay7_' . $rangeNum, $data['addDayCount-7']);
            $stmt->bindStrValue('userId_' . $rangeNum, $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDatetime_' . $rangeNum, $dataList['updateDatetime']);
        }

        //SQL実行
        return $stmt->executeSql();

    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数]削除処理
     *
     * @param array $dataList 更新用データ
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deletePaidHolidayAddPatternAutomaticSelection(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数
WHERE [dbo].M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数.企業CD = :kigyoCode
  AND [dbo].M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数.有給ﾊﾟﾀｰﾝCD = :patternCode
  AND [dbo].M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数.企業設定区分 = :kigyoSettingKubun
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('patternCode', $dataList['patternCode']);
        $stmt->bindDecValue('kigyoSettingKubun', $dataList['kigyoSettingKubun']);
        //SQL実行
        return $stmt->executeSql();
    }

    //endregion
}
