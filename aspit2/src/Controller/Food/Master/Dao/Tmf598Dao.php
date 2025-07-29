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
 * @version  Rev 25.7.28  V2A9-1058 労働実績を加味した有休付与日数自動選択機能の追加（s-1121） by 藤原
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
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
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
  , [M_有休管理ﾊﾟﾀｰﾝ設定].[自動選択区分]
FROM [M_有休管理ﾊﾟﾀｰﾝ設定] WITH(NOLOCK)
WHERE [M_有休管理ﾊﾟﾀｰﾝ設定].企業CD = :kigyoCode
ORDER BY [M_有休管理ﾊﾟﾀｰﾝ設定].[有給ﾊﾟﾀｰﾝCD]

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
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
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定].[自動選択区分],1) AS 自動選択区分
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定].有給ﾊﾟﾀｰﾝCD = :patternCode
 AND [M_有休管理ﾊﾟﾀｰﾝ設定].企業設定区分 = :kigyoSettingKubun
WHERE [M_企業].企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindIntValue('kigyoSettingKubun', $kigyoSettingKubun);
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
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号], 1) AS 労働日数番号
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数], 48) AS 労働日数From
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
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号] = 1
WHERE [M_企業].[企業CD] = :kigyoCode_1
UNION ALL
SELECT
    [M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分], 1) AS 企業設定区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号], 2) AS 労働日数番号
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数], 0), 73) AS 労働日数From
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数1], 0), 3) AS 付与日数1
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数2], 0), 4) AS 付与日数2
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数3], 0), 4) AS 付与日数3
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数4], 0), 5) AS 付与日数4
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数5], 0), 6) AS 付与日数5
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数6], 0), 6) AS 付与日数6
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数7], 0), 7) AS 付与日数7
FROM [M_企業] WITH(NOLOCK)
CROSS JOIN (SELECT $automaticSelectionFlg AS [自動選択フラグ]) AS 定数値
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD] = :patternCode_2
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分] = :kigyoSettingKubun_2
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号] = 2
WHERE [M_企業].[企業CD] = :kigyoCode_2
UNION ALL
SELECT
[M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分], 1) AS 企業設定区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号], 3) AS 労働日数番号
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数], 0), 121) AS 労働日数From
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数1], 0), 5) AS 付与日数1
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数2], 0), 6) AS 付与日数2
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数3], 0), 6) AS 付与日数3
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数4], 0), 8) AS 付与日数4
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数5], 0), 9) AS 付与日数5
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数6], 0), 10) AS 付与日数6
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数7], 0), 11) AS 付与日数7
FROM [M_企業] WITH(NOLOCK)
CROSS JOIN (SELECT $automaticSelectionFlg AS [自動選択フラグ]) AS 定数値
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD] = :patternCode_3
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分] = :kigyoSettingKubun_3
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号] = 3
WHERE [M_企業].[企業CD] = :kigyoCode_3
UNION ALL
SELECT
[M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分], 1) AS 企業設定区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号], 4) AS 労働日数番号
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数], 0), 169) AS 労働日数From
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数1], 0), 7) AS 付与日数1
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数2], 0), 8) AS 付与日数2
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数3], 0), 9) AS 付与日数3
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数4], 0), 10) AS 付与日数4
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数5], 0), 12) AS 付与日数5
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数6], 0), 13) AS 付与日数6
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数7], 0), 15) AS 付与日数7
FROM [M_企業] WITH(NOLOCK)
CROSS JOIN (SELECT $automaticSelectionFlg AS [自動選択フラグ]) AS 定数値
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD] = :patternCode_4
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分] = :kigyoSettingKubun_4
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号] = 4
WHERE [M_企業].[企業CD] = :kigyoCode_4
UNION ALL
SELECT
[M_企業].[企業CD]
  , ISNULL(CONVERT(VARCHAR, [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD]), '') AS 有給ﾊﾟﾀｰﾝCD
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分], 1) AS 企業設定区分
  , ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号], 5) AS 労働日数番号
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数], 0), 217) AS 労働日数From
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数1], 0), 10) AS 付与日数1
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数2], 0), 11) AS 付与日数2
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数3], 0), 12) AS 付与日数3
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数4], 0), 14) AS 付与日数4
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数5], 0), 16) AS 付与日数5
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数6], 0), 18) AS 付与日数6
  , IIF([自動選択フラグ] = 1, ISNULL([M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[付与日数7], 0), 20) AS 付与日数7
FROM [M_企業] WITH(NOLOCK)
CROSS JOIN (SELECT $automaticSelectionFlg AS [自動選択フラグ]) AS 定数値
LEFT JOIN [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] WITH(NOLOCK)
  ON [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業CD] = [M_企業].[企業CD]
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[有給ﾊﾟﾀｰﾝCD] = :patternCode_5
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[企業設定区分] = :kigyoSettingKubun_5
 AND [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数].[労働日数番号] = 5
WHERE [M_企業].[企業CD] = :kigyoCode_5

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach (range(1, 5) as $rangeNum) {
            $stmt->bindIntValue('kigyoCode_' . $rangeNum, $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('patternCode_' . $rangeNum, $patternCode);
            $stmt->bindIntValue('kigyoSettingKubun_' . $rangeNum, $kigyoSettingKubun);
        }
        //複数項目取得
        $list = $stmt->selectArrayData();
        //労働日数番号をキーとする配列にする
        return array_reduce($list, function (array $carry, array $item) {
            $key = $item['労働日数番号'];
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
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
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
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindIntValue('kigyoSettingKubun', $kigyoSettingKubun);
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
  , [自動選択区分] = :addKubun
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
  , [自動選択区分]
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
  , :addKubun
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

        $stmt->bindIntValue('patternCode', $dataList['patternCode']);
        $stmt->bindIntValue('kigyoSettingKubun', $dataList['kigyoSettingKubun']);
        $stmt->bindStrValue('patternName', $dataList['patternName']);
        $stmt->bindIntValue('firstAddDayKubun', $dataList['firstAddDayKubun']);
        if ($dataList['firstAddDayKubun'] === '1') {
            $stmt->bindIntValue('otherAddDayKubun', $dataList['otherAddDayKubun-1']);
        } elseif ($dataList['firstAddDayKubun'] === '2') {
            $stmt->bindIntValue('otherAddDayKubun', $dataList['otherAddDayKubun-2']);
        } else {
            $stmt->bindIntValue('otherAddDayKubun', '1');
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
            foreach (range(1, 7) as $idx) {
                $stmt->bindIntValue("addDay$idx", $dataList["addDayCount-$idx"]);
            }
        } else {
            //労働日数より自動選択する場合、0を登録
            foreach (range(1, 7) as $idx) {
                $stmt->bindIntValue("addDay$idx", '0');
            }
        }
        $stmt->bindBoolValue('addPattern', ($dataList['addPattern'] === '1'));
        $stmt->bindBoolValue('workRate', ($dataList['workRate'] === '1'));
        $stmt->bindStrValue('addKubun', $dataList['addKubun']);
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
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $dataList['patternCode']);
        $stmt->bindIntValue('kigyoSettingKubun', $dataList['kigyoSettingKubun']);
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
        //労働日数Fromと付与日数の2次元配列を取得
        $dataListByRange = [];
        foreach (range(1, 5) as $rangeNum) {
            if ($dataList["workDaysFrom-range$rangeNum"] === '') {
                //労働日数Fromに入力がある行のみ登録
                break;
            }
            $dataListByRange[$rangeNum]['workDaysFrom'] = $dataList["workDaysFrom-range$rangeNum"];
            foreach (range(1, 7) as $idx) {
                $dataListByRange[$rangeNum]["addDayCount-$idx"] = $dataList["addDayCount-range$rangeNum-$idx"];
            }
        }
        //SQL構築
        $sql = /** @lang text */
            <<<SQL_INSERT
INSERT INTO [M_有休管理ﾊﾟﾀｰﾝ設定_自動選択付与日数] (
  企業CD
  , [有給ﾊﾟﾀｰﾝCD]
  , [企業設定区分]
  , [労働日数番号]
  , [労働日数]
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
            $stmt->bindIntValue("kigyoCode_$rangeNum", $this->getAspitSession()->workComCode());
            $stmt->bindIntValue("patternCode_$rangeNum", $dataList['patternCode']);
            $stmt->bindIntValue("kigyoSettingKubun_$rangeNum", $dataList['kigyoSettingKubun']);
            $stmt->bindIntValue("workDays_$rangeNum", $data['workDaysFrom']);
            foreach (range(1, 7) as $idx) {
                $stmt->bindIntValue("addDay{$idx}_$rangeNum", $data["addDayCount-$idx"]);
            }
            $stmt->bindStrValue("userId_$rangeNum", $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue("updateDatetime_$rangeNum", $dataList['updateDatetime']);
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
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $dataList['patternCode']);
        $stmt->bindIntValue('kigyoSettingKubun', $dataList['kigyoSettingKubun']);
        //SQL実行
        return $stmt->executeSql();
    }

    //endregion
}
