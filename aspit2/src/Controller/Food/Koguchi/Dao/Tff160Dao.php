<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「経費売上予算入力」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.1.10  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version  Rev 20.1.6   No.19_016  BeBloom カンファレ２次 by 松尾
 */
class Tff160Dao extends BaseAspitFoodDao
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
     * 地区名称取得取得処理。
     *
     * @param  array $criteria 引継ぎ値
     * @return string intValueの値
     * @throws AspitNoRecordException レコードなし時。null時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectChikuName(array $criteria): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_地区].[地区名称]
  FROM [M_地区] WITH(NOLOCK)
 WHERE [M_地区].[企業CD] = :kigyoCode
   AND [M_地区].[地区CD] = :chikuCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $criteria['hidKigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['hidChikuCode']);

        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * 店舗リスト取得処理
     *
     * @param  array $criteria 検索フォームの情報
     * @return array 明細データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectTenpoList(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
SELECT [WF_経費売上予算].[店舗CD]
        ,[WF_経費売上予算].[店舗名称]
  FROM [WF_経費売上予算] WITH(NOLOCK)
 WHERE [WF_経費売上予算].[作成日時] = :createDate
   AND [WF_経費売上予算].[AspitId] = :aspitId
   AND [WF_経費売上予算].[企業CD] = :kigyoCode
   AND [WF_経費売上予算].[地区CD] = :chikuCode
   AND [WF_経費売上予算].[年月] = :nengetsu
   AND [WF_経費売上予算].[閉店店舗フラグ] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //作成日時
        $stmt->bindStrValue('createDate', $criteria['hidCreateDateTime']);
        //AspitId
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //企業CD
        $stmt->bindIntValue('kigyoCode', $criteria['hidKigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['hidChikuCode']);
        //年月
        $stmt->bindStrValue('nengetsu', $criteria['hidNengetsu']);

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 利益目標金額取得取得処理。
     *
     * @param  array  $criteria 引継ぎ値
     * @param  string $nengetsu 年月
     * @return string intValueの値
     * @throws AspitNoRecordException レコードなし時。null時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectProfitGoal(array $criteria, $nengetsu): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [F_地区別月度利益目標].[利益目標金額]
  FROM [F_地区別月度利益目標] WITH(NOLOCK)
 WHERE [F_地区別月度利益目標].[企業CD] = :kigyoCode
   AND [F_地区別月度利益目標].[地区CD] = :chikuCode
   AND [F_地区別月度利益目標].[年月] = :nengetsu
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $criteria['hidKigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['hidChikuCode']);
        //年月
        $stmt->bindStrValue('nengetsu', $nengetsu);

        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * 「経費実績取得規定値」取得処理。
     *
     * @param  array $kigyoCode 引継ぎ値
     * @return string intValueの値
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKeihiResultDefaultValue($kigyoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT ISNULL([M_損益基本].[経費実績取得既定値],'3')
  FROM [M_損益基本] WITH(NOLOCK)
 WHERE [M_損益基本].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $kigyoCode);

        //単一項目取得
        try {
            $result = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $result = '3';
        }
        return $result;
    }

    /**
     * [WF_月度別経費売上予算]削除処理。
     * @param array $criteria 引継ぎ値
     * @return int 削除した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteWorkKeihiUriageBudget(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[WF_月度別経費売上予算]
 WHERE dbo.[WF_月度別経費売上予算].[作成日時] = :createDate
   AND dbo.[WF_月度別経費売上予算].[AspitId] = :aspitId
   AND dbo.[WF_月度別経費売上予算].[企業CD] = :kigyoCode
   AND dbo.[WF_月度別経費売上予算].[地区CD] = :chikuCode
   AND dbo.[WF_月度別経費売上予算].[年月] = :nengetsu

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //作成日時
        $stmt->bindStrValue("createDate", $criteria['createDate']);
        //AspitID
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //企業CD
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);
        //年月
        $stmt->bindStrValue('nengetsu', $criteria['nengetsu']);
        //削除処理
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 未承認店舗存在チェック処理。
     *
     * @param  array $criteria 引継ぎ値
     * @return array ステータス
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectNotShoninTenpoExist(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [F_店舗別月度売上予算申請].[ステータス]
  FROM [F_店舗別月度売上予算申請] WITH(NOLOCK)
 WHERE [F_店舗別月度売上予算申請].[企業CD] = :kigyoCode
   AND [F_店舗別月度売上予算申請].[地区CD] = :chikuCode
   AND [F_店舗別月度売上予算申請].[売上年月] = :nengetsu
SQL;
        if ($criteria['selectTenpoCode'] !== '0') {
            //店舗指定
            $sql .= ' AND [F_店舗別月度売上予算申請].[店舗CD] = :tenpoCode';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);
        //売上年月
        $stmt->bindStrValue('nengetsu', $criteria['nengetsu']);
        if ($criteria['selectTenpoCode'] !== '0') {
            //店舗CD
            $stmt->bindIntValue('tenpoCode', $criteria['selectTenpoCode']);
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [WF_月度別経費売上予算]登録処理。(未承認店舗あり)
     *
     * @param  array $criteria      引継ぎ値
     * @param  array $tenpoCodeList 店舗CD
     * @return int 実行結果
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertWorkKeihiUriageBudget_notAllShonin(array $criteria, array $tenpoCodeList)
    {
        //SQL構築
        $sql = ' INSERT INTO  WF_月度別経費売上予算'
            . '   ( 作成日時'
            . '    , AspitId'
            . '    , 企業CD'
            . '    , 地区CD'
            . '    , 地区名称'
            . '    , 店舗CD'
            . '    , 店舗名称'
            . '    , 年月'
            . '    , 売上予算金額'
            . '    , 客数'
            . '    , 科目CD'
            . '    , 科目名称'
            . '    , 入力履歴区分'
            . '    , 経費予算金額'
            . '   )'
            . '  SELECT :dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy';
        if ($criteria['selectTenpoCode'] === '0') {
            $sql .= '  :createDate_0'
                . '    ,:aspitId_0'
                . '    ,:kigyoCode_0'
                . '    ,:chikuCode_0'
                . '    ,M_地区.地区名称'
                . '    ,:selectTenpoCode_0'
                . '    ,:selectTenpoName'
                . '    ,:nengetsu_0'
                . '    ,WT_経費売上予算.売上予算金額'
                . '    ,WT_経費売上予算.客数'
                . '    ,WT_経費売上予算.科目CD'
                . '    ,WT_経費売上予算.科目名称'
                . '    ,CASE WT_経費売上予算.[経費区分] WHEN 0 THEN 2'
                . '                                     ELSE CASE WT_経費売上予算.[予算区分] WHEN 3 THEN 0'
                . '                                                                          WHEN 2 THEN CASE WT_経費売上予算.[利率] WHEN 0 THEN 1'
                . '                                                                                                                  ELSE 3'
                . '                                                                                      END '
                . '                                                                          WHEN 1 THEN 0 '
                . '                                          END '
                . '    END AS 入力履歴区分 '
                . '    ,WT_経費売上予算.経費予算金額';
        } else {
            $sql .= '  :createDate_1'
                . '    ,:aspitId_1'
                . '    ,:kigyoCode_1'
                . '    ,:chikuCode_1'
                . '    ,M_地区.地区名称'
                . '    ,:selectTenpoCode_1'
                . '    ,M_店舗.店舗名称'
                . '    ,:nengetsu_1'
                . '    ,WT_経費売上予算.売上予算金額'
                . '    ,WT_経費売上予算.客数'
                . '    ,WT_経費売上予算.科目CD'
                . '    ,WT_経費売上予算.科目名称'
                . '    ,CASE WT_経費売上予算.[経費区分] WHEN 0 THEN 2'
                . '                                     ELSE CASE WT_経費売上予算.[予算区分] WHEN 3 THEN 0'
                . '                                                                          WHEN 2 THEN CASE WT_経費売上予算.[利率] WHEN 0 THEN 1'
                . '                                                                                                                  ELSE 3'
                . '                                                                                      END '
                . '                                                                          WHEN 1 THEN 0 '
                . '                                          END '
                . '    END AS 入力履歴区分 '
                . '    ,WT_経費売上予算.経費予算金額';
        };
        $sql .= '    FROM( '
            . '         SELECT MAIN.企業CD'
            . '         ,MAIN.地区CD';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '   ,MAIN.店舗CD';

        }
        $sql .= '       ,ISNULL(売上予算.予算金額,0) 売上予算金額  '
            . '         ,ISNULL(売上予算.客数,0) 客数 '
            . '         ,MAIN.科目CD'
            . '         ,MAIN.科目名称 '
            . '         ,MAIN.経費区分 '
            . '         ,MAIN.予算区分 '
            . '         ,MAIN.利率 '
            . '         ,MAIN.年月 '
            . '         ,SUM(ISNULL(経費予算.予算金額,0)) 経費予算金額'
            . '         FROM('
            . '             SELECT SRC.企業CD'
            . '             ,SRC.地区CD'
            . '             ,SRC.店舗CD'
            . '             ,MST.科目CD'
            . '             ,MST.科目名称'
            . '             ,MST.経費区分'
            . '             ,MST.予算区分'
            . '             ,MST.利率'
            . '             ,SRC.年月'
            . '             FROM WF_経費売上予算 SRC WITH(NOLOCK)'
            . '             INNER JOIN M_科目 MST'
            . '                ON SRC.企業CD = MST.企業CD'
            . '             WHERE MST.集計区分 = 0'
            . '               AND MST.経費区分 <> 2'
            . '               AND SRC.作成日時 = :createDate_2'
            . '               AND SRC.AspitId = :aspitId_2'
            . '               AND SRC.企業CD = :kigyoCode_2'
            . '               AND SRC.地区CD = :chikuCode_2'
            . '               AND SRC.年月 = :nengetsu_2'
            . '         ) MAIN '
            . '         LEFT JOIN F_店舗別月度経費予算申請 経費予算'
            . '           ON MAIN.企業CD = 経費予算.企業CD'
            . '          AND MAIN.地区CD = 経費予算.地区CD'
            . '          AND MAIN.店舗CD = 経費予算.店舗CD'
            . '          AND MAIN.年月 = 経費予算.年月'
            . '          AND MAIN.科目CD = 経費予算.科目CD'
            . '         LEFT JOIN ('
            . '                   SELECT 企業CD'
            . '                          ,地区CD'
            . '                          ,売上年月'
            . '                          ,SUM(予算金額) AS 予算金額'
            . '                          ,SUM(客数) AS 客数';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '                    ,店舗CD ';
        }
        $sql .= '                   FROM [F_店舗別月度売上予算申請] WITH(NOLOCK) '
            . '                    WHERE [F_店舗別月度売上予算申請].[企業CD] = :kigyoCode_3'
            . '                      AND [F_店舗別月度売上予算申請].[地区CD] = :chikuCode_3'
            . '                      AND [F_店舗別月度売上予算申請].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':tenpoCode_' . $key;
        }
        $sql .= ')'
            . '                      AND [F_店舗別月度売上予算申請].[売上年月] = :nengetsu_3'
            . '                    GROUP BY 企業CD '
            . '                             ,地区CD '
            . '                             ,売上年月 ';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '                             ,店舗CD ';
        }
        $sql .= '         ) AS 売上予算'

            . '           ON MAIN.企業CD = 売上予算.企業CD'
            . '          AND MAIN.地区CD = 売上予算.地区CD';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '    AND MAIN.店舗CD = 売上予算.店舗CD';
        }
        $sql .= '        AND MAIN.年月 = 売上予算.売上年月'
            . '        WHERE MAIN.企業CD = :kigyoCode_4'
            . '          AND MAIN.地区CD = :chikuCode_4';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '    AND MAIN.店舗CD = :selectTenpoCode_2';
        };
        $sql .= '        AND MAIN.年月 = :nengetsu_4'
            . '    GROUP BY MAIN.企業CD'
            . '              ,MAIN.地区CD'
            . '              ,MAIN.科目CD'
            . '              ,MAIN.科目名称'
            . '              ,MAIN.経費区分'
            . '              ,MAIN.予算区分'
            . '              ,MAIN.利率'
            . '              ,MAIN.年月'
            . '              ,売上予算.予算金額'
            . '              ,売上予算.客数';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '        ,MAIN.店舗CD'
                . '        ,売上予算.予算金額'
                . '        ,売上予算.客数';
        }
        $sql .= '    ) WT_経費売上予算'
            . '    LEFT JOIN M_地区'
            . '      ON WT_経費売上予算.企業CD = M_地区.企業CD'
            . '     AND WT_経費売上予算.地区CD = M_地区.地区CD';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '    LEFT JOIN M_店舗'
                . '      ON WT_経費売上予算.企業CD = M_店舗.企業CD'
                . '     AND WT_経費売上予算.地区CD = M_店舗.地区CD'
                . '     AND WT_経費売上予算.店舗CD = M_店舗.店舗CD';
        }
        $sql = str_replace(":dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy", "", $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $aspitId = $this->getAspitID();

        if ($criteria['selectTenpoCode'] === '0') {
            //作成日時
            $stmt->bindStrValue("createDate_0", $criteria['createDate']);
            //AspitID
            $stmt->bindStrValue('aspitId_0', $aspitId);
            //企業CD
            $stmt->bindIntValue('kigyoCode_0', $criteria['kigyoCode']);
            //地区CD
            $stmt->bindIntValue('chikuCode_0', $criteria['chikuCode']);
            //店舗CD
            $stmt->bindIntValue('selectTenpoCode_0', $criteria['selectTenpoCode']);
            //店舗名称
            $stmt->bindStrValue('selectTenpoName', $criteria['selectTenpoName'] === "地区計" ? "" : $criteria['selectTenpoName']);
            //年月
            $stmt->bindStrValue('nengetsu_0', $criteria['nengetsu']);
        } else {
            //作成日時
            $stmt->bindStrValue("createDate_1", $criteria['createDate']);
            //AspitID
            $stmt->bindStrValue('aspitId_1', $aspitId);
            //企業CD
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
            //地区CD
            $stmt->bindIntValue('chikuCode_1', $criteria['chikuCode']);
            //店舗CD
            $stmt->bindIntValue('selectTenpoCode_1', $criteria['selectTenpoCode']);
            $stmt->bindIntValue('selectTenpoCode_2', $criteria['selectTenpoCode']);
            //年月
            $stmt->bindStrValue('nengetsu_1', $criteria['nengetsu']);
        }
        //作成日時
        $stmt->bindStrValue("createDate_2", $criteria['createDate']);
        //AspitID
        $stmt->bindStrValue('aspitId_2', $aspitId);
        //企業CD
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode_2', $criteria['chikuCode']);
        $stmt->bindIntValue('chikuCode_3', $criteria['chikuCode']);
        $stmt->bindIntValue('chikuCode_4', $criteria['chikuCode']);
        //年月
        $stmt->bindStrValue('nengetsu_2', $criteria['nengetsu']);
        $stmt->bindStrValue('nengetsu_3', $criteria['nengetsu']);
        $stmt->bindStrValue('nengetsu_4', $criteria['nengetsu']);
        // 店舗CD
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            $stmt->bindStrValue('tenpoCode_' . $key, $tenpoCode);
        }
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WF_月度別経費売上予算]登録処理。(全店舗承認済み)
     *
     * @param  array $criteria 引継ぎ値
     * @return int 実行結果
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertWorkKeihiUriageBudget_allShonin(array $criteria)
    {
        //SQL構築
        $sql = ' INSERT INTO  WF_月度別経費売上予算'
            . '   ( 作成日時'
            . '    , AspitId'
            . '    , 企業CD'
            . '    , 地区CD'
            . '    , 地区名称'
            . '    , 店舗CD'
            . '    , 店舗名称'
            . '    , 年月'
            . '    , 売上予算金額'
            . '    , 客数'
            . '    , 科目CD'
            . '    , 科目名称'
            . '    , 入力履歴区分'
            . '    , 経費予算金額'
            . '   )'
            . '  SELECT :dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy';
        if ($criteria['selectTenpoCode'] === '0') {
            $sql .= '  :createDate_0'
                . '    ,:aspitId_0'
                . '    ,:kigyoCode_0'
                . '    ,:chikuCode_0'
                . '    ,M_地区.地区名称'
                . '    ,:selectTenpoCode_0'
                . '    ,:selectTenpoName'
                . '    ,:nengetsu_0'
                . '    ,WT_経費売上予算.売上予算金額'
                . '    ,WT_経費売上予算.客数'
                . '    ,WT_経費売上予算.科目CD'
                . '    ,WT_経費売上予算.科目名称'
                . '    ,WT_経費売上予算.入力履歴区分'
                . '    ,WT_経費売上予算.経費予算金額';
        } else {
            $sql .= '  :createDate_1'
                . '    ,:aspitId_1'
                . '    ,:kigyoCode_1'
                . '    ,:chikuCode_1'
                . '    ,M_地区.地区名称'
                . '    ,:selectTenpoCode_1'
                . '    ,M_店舗.店舗名称'
                . '    ,:nengetsu_1'
                . '    ,WT_経費売上予算.売上予算金額'
                . '    ,WT_経費売上予算.客数'
                . '    ,WT_経費売上予算.科目CD'
                . '    ,WT_経費売上予算.科目名称'
                . '    ,CASE WHEN WT_経費売上予算.[経費区分] IS NULL THEN WT_経費売上予算.入力履歴区分'
                . '    ELSE CASE WT_経費売上予算.[経費区分] WHEN 0 THEN 2'
                . '                                     ELSE CASE WT_経費売上予算.[予算区分] WHEN 3 THEN 0'
                . '                                                                          WHEN 2 THEN CASE WT_経費売上予算.[利率] WHEN 0 THEN 1'
                . '                                                                                                                  ELSE 3'
                . '                                                                                      END '
                . '                                                                          WHEN 1 THEN 0 '
                . '                                          END '
                . '    END END AS 入力履歴区分 '
                . '    ,WT_経費売上予算.経費予算金額';
        };
        $sql .= '    FROM( '
            . '         SELECT SRC.企業CD'
            . '         ,SRC.地区CD';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '   ,SRC.店舗CD';
        }
        $sql .= '       ,('
            . '          SELECT SUM(売上予算.予算金額)'
            . '            FROM WF_経費売上予算 SRC WITH(NOLOCK)'
            . '           INNER JOIN F_店舗別月度売上予算申請 売上予算'
            . '              ON SRC.企業CD = 売上予算.企業CD'
            . '             AND SRC.地区CD = 売上予算.地区CD'
            . '             AND SRC.店舗CD = 売上予算.店舗CD'
            . '             AND SRC.年月 = 売上予算.売上年月'
            . '           WHERE SRC.AspitId = :aspitId_2'
            . '             AND SRC.作成日時 = :createDate_2'
            . '             AND SRC.企業CD = :kigyoCode_2'
            . '             AND SRC.地区CD = :chikuCode_2';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '       AND SRC.店舗CD = :selectTenpoCode_2';
        }
        $sql .= '           AND SRC.年月 = :nengetsu_2'
            . '          ) 売上予算金額'
            . '         ,('
            . '          SELECT SUM(売上予算.客数)'
            . '            FROM WF_経費売上予算 SRC WITH(NOLOCK)'
            . '           INNER JOIN F_店舗別月度売上予算申請 売上予算'
            . '              ON SRC.企業CD = 売上予算.企業CD'
            . '             AND SRC.地区CD = 売上予算.地区CD'
            . '             AND SRC.店舗CD = 売上予算.店舗CD'
            . '             AND SRC.年月 = 売上予算.売上年月'
            . '           WHERE SRC.AspitId = :aspitId_3'
            . '             AND SRC.作成日時 = :createDate_3'
            . '             AND SRC.企業CD = :kigyoCode_3'
            . '             AND SRC.地区CD = :chikuCode_3';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '       AND SRC.店舗CD = :selectTenpoCode_3';
        }
        $sql .= '           AND SRC.年月 = :nengetsu_3'
            . '          ) 客数'
            . '         ,経費予算.科目CD ';
        if ($criteria['selectTenpoCode'] === '0') {
            $sql .= '   ,3 AS 入力履歴区分';
        } else {
            $sql .= '   ,経費予算.入力履歴区分';
        }
        $sql .= '       ,MST.科目名称 '
            . '         ,MST.経費区分 '
            . '         ,MST.予算区分 '
            . '         ,MST.利率 '
            . '         ,SRC.年月 '
            . '         ,SUM(ISNULL(経費予算.予算金額,0)) 経費予算金額'
            . '         FROM WF_経費売上予算 SRC WITH(NOLOCK)'
            . '        LEFT JOIN F_店舗別月度経費予算申請 経費予算'
            . '           ON SRC.企業CD = 経費予算.企業CD'
            . '          AND SRC.地区CD = 経費予算.地区CD'
            . '          AND SRC.店舗CD = 経費予算.店舗CD'
            . '          AND SRC.年月 = 経費予算.年月'
            . '         LEFT JOIN M_科目 MST'
            . '           ON SRC.企業CD = MST.企業CD'
            . '          AND 経費予算.科目CD = MST.科目CD'
            . '        WHERE SRC.企業CD = :kigyoCode_4'
            . '          AND SRC.AspitId = :aspitId_4'
            . '          AND SRC.作成日時 = :createDate_4'
            . '          AND SRC.地区CD = :chikuCode_4';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '    AND SRC.店舗CD = :selectTenpoCode_4';
        };
        $sql .= '        AND 経費予算.年月 = :nengetsu_4'
            . '          AND MST.科目CD IS NOT NULL'
            . '        GROUP BY SRC.企業CD'
            . '              ,SRC.地区CD';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '        ,SRC.店舗CD'
                . '          ,経費予算.入力履歴区分';
        }
        $sql .= '            ,経費予算.科目CD'
            . '              ,MST.科目名称'
            . '              ,MST.経費区分'
            . '              ,MST.予算区分'
            . '              ,MST.利率'
            . '              ,SRC.年月'
            . '    ) WT_経費売上予算'
            . '    LEFT JOIN M_地区'
            . '      ON WT_経費売上予算.企業CD = M_地区.企業CD'
            . '     AND WT_経費売上予算.地区CD = M_地区.地区CD';
        if ($criteria['selectTenpoCode'] !== '0') {
            $sql .= '    LEFT JOIN M_店舗'
                . '      ON WT_経費売上予算.企業CD = M_店舗.企業CD'
                . '     AND WT_経費売上予算.地区CD = M_店舗.地区CD'
                . '     AND WT_経費売上予算.店舗CD = M_店舗.店舗CD';
        }
        $sql = str_replace(":dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy,:dummy", "", $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $aspitId = $this->getAspitID();

        if ($criteria['selectTenpoCode'] === '0') {
            //作成日時
            $stmt->bindStrValue("createDate_0", $criteria['createDate']);
            //AspitID
            $stmt->bindStrValue('aspitId_0', $aspitId);
            //企業CD
            $stmt->bindIntValue('kigyoCode_0', $criteria['kigyoCode']);
            //地区CD
            $stmt->bindIntValue('chikuCode_0', $criteria['chikuCode']);
            //店舗CD
            $stmt->bindIntValue('selectTenpoCode_0', $criteria['selectTenpoCode']);
            //店舗名称
            $stmt->bindStrValue('selectTenpoName', $criteria['selectTenpoName'] === "地区計" ? "" : $criteria['selectTenpoName']);
            //年月
            $stmt->bindStrValue('nengetsu_0', $criteria['nengetsu']);
        } else {
            //作成日時
            $stmt->bindStrValue("createDate_1", $criteria['createDate']);
            //AspitID
            $stmt->bindStrValue('aspitId_1', $aspitId);
            //企業CD
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
            //地区CD
            $stmt->bindIntValue('chikuCode_1', $criteria['chikuCode']);
            //店舗CD
            $stmt->bindIntValue('selectTenpoCode_1', $criteria['selectTenpoCode']);
            $stmt->bindIntValue('selectTenpoCode_2', $criteria['selectTenpoCode']);
            $stmt->bindIntValue('selectTenpoCode_3', $criteria['selectTenpoCode']);
            $stmt->bindIntValue('selectTenpoCode_4', $criteria['selectTenpoCode']);
            //年月
            $stmt->bindStrValue('nengetsu_1', $criteria['nengetsu']);
        }
        //作成日時
        $stmt->bindStrValue("createDate_2", $criteria['createDate']);
        $stmt->bindStrValue("createDate_3", $criteria['createDate']);
        $stmt->bindStrValue("createDate_4", $criteria['createDate']);
        //AspitID
        $stmt->bindStrValue('aspitId_2', $aspitId);
        $stmt->bindStrValue('aspitId_3', $aspitId);
        $stmt->bindStrValue('aspitId_4', $aspitId);
        //企業CD
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode_2', $criteria['chikuCode']);
        $stmt->bindIntValue('chikuCode_3', $criteria['chikuCode']);
        $stmt->bindIntValue('chikuCode_4', $criteria['chikuCode']);
        //年月
        $stmt->bindStrValue('nengetsu_2', $criteria['nengetsu']);
        $stmt->bindStrValue('nengetsu_3', $criteria['nengetsu']);
        $stmt->bindStrValue('nengetsu_4', $criteria['nengetsu']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * 売上実績取得取得処理
     *
     * @param  string $kigyoCode        引継ぎ値
     * @param  array  $tenpoCodeList    店舗コード
     * @param  string $beforeNengetsu   (経費実績取得既定値)か月前の売上年月
     * @param  string $lastYearNengetsu 前年の売上年月
     * @return array 明細データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectUriageResults($kigyoCode, array $tenpoCodeList, $beforeNengetsu, $lastYearNengetsu)
    {
        //SQL構築
        $sql = 'SELECT [A_月別売上F].[売上年月]'
            . ',SUM([A_月別売上F].[純売上]) AS 純売上'
            . ',SUM([A_月別売上F].[客数]) AS 客数'
            . ' FROM [A_月別売上F] WITH(NOLOCK)'
            . ' WHERE [A_月別売上F].[企業CD] = :kigyoCode'
            . '   AND [A_月別売上F].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':tenpoCode_' . $key;
        }
        $sql .= ')'
            . '   AND ('
            . '        [A_月別売上F].[売上年月] = :beforeNengetsu'
            . '        OR [A_月別売上F].[売上年月] = :lastYearNengetsu'
            . '        )'
            . ' GROUP BY [A_月別売上F].[売上年月]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        // 店舗CD
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            $stmt->bindStrValue('tenpoCode_' . $key, $tenpoCode);
        }
        //売上年月(表示年月の「経費実績取得既定値」か月前)
        $stmt->bindStrValue('beforeNengetsu', $beforeNengetsu);
        //売上年月(表示年月の1年前)
        $stmt->bindStrValue('lastYearNengetsu', $lastYearNengetsu);

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 売上予算取得処理。
     *
     * @param  array $criteria 引継ぎ値
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectUriageBudget(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 [売上予算金額]
,[客数]
FROM [dbo].[WF_月度別経費売上予算] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [AspitId] = :aspitId
   AND [企業CD] = :kigyoCode
   AND [地区CD] = :chikuCode
   AND [店舗CD] = :tenpoCode
   AND [年月] = :nengetsu
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //作成日時
        $stmt->bindStrValue("createDate", $criteria['createDate']);
        //AspitID
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //企業CD
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);
        //店舗CD
        $stmt->bindIntValue('tenpoCode', $criteria['selectTenpoCode']);
        //年月
        $stmt->bindStrValue('nengetsu', $criteria['nengetsu']);
        //１行の全項目取得
        return $stmt->selectFirstRow();
    }


    /**
     * ヘッダー部表示用経費実績合計取得処理
     *
     * @param  array $criteria            引継ぎ値
     * @param  array $beforeGetsudoDate   (経費実績取得既定値)か月前の月度開始日・終了日
     * @param  array $lastYearGetsudoDate 前年の月度開始日・終了日
     * @param  array $tenpoCodeList       表示対象の店舗CDのリスト
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKeihiResultsSum(array $criteria, array $beforeGetsudoDate, array $lastYearGetsudoDate, array $tenpoCodeList)
    {
        //SQL構築
        $sql = ' SELECT SUM(経費実績.過去経費実績金額) AS 過去経費実績金額'
            . '  ,SUM(経費実績.前年経費実績金額) AS 前年経費実績金額'
            . '  FROM'
            . '  ('
            . '     SELECT ISNULL(過去経費実績.過去経費実績金額,0) + ISNULL(過去仕入実績.過去仕入実績金額,0)  AS 過去経費実績金額'
            . '            ,ISNULL(前年経費実績.前年経費実績金額,0) + ISNULL(前年仕入実績.前年仕入実績金額,0)  AS 前年経費実績金額'
            . '       FROM [M_店舗]'
            . '       LEFT JOIN ('
            . '              SELECT [F_経費実績F].[企業CD]'
            . '                     ,[F_経費実績F].[店舗CD]'
            . '                     ,SUM([F_経費実績F].[実績金額]) AS 過去経費実績金額'
            . '                FROM [F_経費実績F] WITH(NOLOCK)'
            . '               WHERE [F_経費実績F].[企業CD] = :kigyoCode_0'
            . '                 AND [F_経費実績F].[年月日] BETWEEN :beforeGetsudoDate_from_0 AND :beforeGetsudoDate_to_0'
            . '               GROUP BY [F_経費実績F].[企業CD]'
            . '                     ,[F_経費実績F].[店舗CD]'
            . '   ) AS 過去経費実績'
            . '    ON [M_店舗].[企業CD] = [過去経費実績].[企業CD]'
            . '   AND [M_店舗].[店舗CD] = [過去経費実績].[店舗CD]'
            . '  LEFT JOIN ('
            . '              SELECT [F_経費実績F].[企業CD]'
            . '                     ,[F_経費実績F].[店舗CD]'
            . '                     ,SUM([F_経費実績F].[実績金額]) AS 前年経費実績金額'
            . '                FROM [F_経費実績F] WITH(NOLOCK)'
            . '               WHERE [F_経費実績F].[企業CD] = :kigyoCode_1'
            . '                 AND [F_経費実績F].[年月日] BETWEEN :lastYearGetsudoDate_from_0 AND :lastYearGetsudoDate_to_0'
            . '               GROUP BY [F_経費実績F].[企業CD]'
            . '                     ,[F_経費実績F].[店舗CD]'
            . '   ) AS 前年経費実績'
            . '  　ON [M_店舗].[企業CD] = [前年経費実績].[企業CD]'
            . '   AND [M_店舗].[店舗CD] = [前年経費実績].[店舗CD]'
            . '  LEFT JOIN ( '
            . '              SELECT [S_仕入伝票HF].[企業CD]'
            . '                     ,[S_仕入伝票HF].[店舗CD]'
            . '                     ,SUM(CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ( [S_仕入伝票HF].[店舗伝票合計金額]- [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])) AS 過去仕入実績金額'
            . '                FROM [S_仕入伝票HF] WITH(NOLOCK)'
            . '                LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)'
            . '                  ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票ｻﾌﾞHF].[企業CD]'
            . '                 AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞHF].[企業伝票番号]'
            . '                LEFT JOIN [M_科目]'
            . '                  ON [S_仕入伝票HF].[企業CD] = [M_科目].[企業CD]'
            . '                 AND [S_仕入伝票HF].[科目CD] = [M_科目].[科目CD]'
            . '               WHERE [S_仕入伝票HF].[精算仕入日] BETWEEN :beforeGetsudoDate_from_1 AND :beforeGetsudoDate_to_1'
            . '                 AND [M_科目].[経費区分] = 0'
            . '               GROUP BY [S_仕入伝票HF].[企業CD]'
            . '                     ,[S_仕入伝票HF].[店舗CD]'
            . '   ) AS 過去仕入実績'
            . '    ON [M_店舗].[企業CD] = [過去仕入実績].[企業CD]'
            . '   AND [M_店舗].[店舗CD] = [過去仕入実績].[店舗CD]'
            . '  LEFT JOIN ( '
            . '              SELECT [S_仕入伝票HF].[企業CD]'
            . '                     ,[S_仕入伝票HF].[店舗CD]'
            . '                     ,SUM(CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ( [S_仕入伝票HF].[店舗伝票合計金額]- [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])) AS 前年仕入実績金額'
            . '                FROM [S_仕入伝票HF] WITH(NOLOCK)'
            . '                LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)'
            . '                  ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票ｻﾌﾞHF].[企業CD]'
            . '                 AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞHF].[企業伝票番号]'
            . '                LEFT JOIN [M_科目]'
            . '                  ON [S_仕入伝票HF].[企業CD] = [M_科目].[企業CD]'
            . '                 AND [S_仕入伝票HF].[科目CD] = [M_科目].[科目CD]'
            . '               WHERE [S_仕入伝票HF].[精算仕入日] BETWEEN :lastYearGetsudoDate_from_1 AND :lastYearGetsudoDate_to_1'
            . '                 AND [M_科目].[経費区分] = 0'
            . '               GROUP BY [S_仕入伝票HF].[企業CD]'
            . '                     ,[S_仕入伝票HF].[店舗CD]'
            . '   ) AS 前年仕入実績'
            . '    ON [M_店舗].[企業CD] = [前年仕入実績].[企業CD]'
            . '   AND [M_店舗].[店舗CD] = [前年仕入実績].[店舗CD]'
            . ' WHERE [M_店舗].[企業CD] = :kigyoCode_2 '
            . '   AND [M_店舗].[地区CD] = :chikuCode'
            . '   AND [M_店舗].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':tenpoCode_' . $key;
        }
        $sql .= ')'
            . ' GROUP BY [過去経費実績].[過去経費実績金額]     '
            . '          ,[前年経費実績].[前年経費実績金額]'
            . '          ,[過去仕入実績].[過去仕入実績金額]'
            . '          ,[前年仕入実績].[前年仕入実績金額]'
            . '          ,[M_店舗].[店舗CD]'
            . ') AS 経費実績';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD
        $stmt->bindIntValue('kigyoCode_0', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);

        //(経費実績取得既定値)か月前の月度開始日
        $stmt->bindStrValue('beforeGetsudoDate_from_0', $beforeGetsudoDate['from']);
        $stmt->bindStrValue('beforeGetsudoDate_from_1', $beforeGetsudoDate['from']);
        //(経費実績取得既定値)か月前の月度終了日
        $stmt->bindStrValue('beforeGetsudoDate_to_0', $beforeGetsudoDate['to']);
        $stmt->bindStrValue('beforeGetsudoDate_to_1', $beforeGetsudoDate['to']);
        //前年の月度開始日
        $stmt->bindStrValue('lastYearGetsudoDate_from_0', $lastYearGetsudoDate['from']);
        $stmt->bindStrValue('lastYearGetsudoDate_from_1', $lastYearGetsudoDate['from']);
        //前年の月度終了日
        $stmt->bindStrValue('lastYearGetsudoDate_to_0', $lastYearGetsudoDate['to']);
        $stmt->bindStrValue('lastYearGetsudoDate_to_1', $lastYearGetsudoDate['to']);
        // 店舗CD
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            //店舗CD
            $stmt->bindStrValue('tenpoCode_' . $key, $tenpoCode);
        }
        //１行の全項目取得
        return $stmt->selectFirstRow();
    }


    /**
     * 経費実績・経費予算の明細情報取得処理
     *
     * @param  array $criteria            引継ぎ値
     * @param  array $beforeGetsudoDate   (経費実績取得既定値)か月前の月度開始日・終了日
     * @param  array $lastYearGetsudoDate 前年の月度開始日・終了日
     * @param  array $tenpoCodeList       表示対象の店舗CDのリスト
     * @return array 明細データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKeihiMeisai(array $criteria, array $beforeGetsudoDate, array $lastYearGetsudoDate, array $tenpoCodeList)
    {
        //SQL構築
        $sql = ' SELECT [集計科目].[科目CD] AS 集計科目CD'
            . ' ,[集計科目].[科目名称] AS 集計科目名称'
            . ' ,[WF_月度別経費売上予算].[科目CD]'
            . ' ,[WF_月度別経費売上予算].[科目名称]'
            . ' ,ISNULL([集計科目].[行番号],[M_科目].[行番号]) AS 集計科目行番号'
            . ' ,ISNULL([WF_月度別経費売上予算].[入力履歴区分], '
            . ' CASE [M_科目].[経費区分] WHEN 0 THEN 2'
            . '                           ELSE CASE [M_科目].[予算区分] WHEN 3 THEN 0'
            . '                                                         WHEN 2 THEN CASE [M_科目].[利率] WHEN 0 THEN 1'
            . '                                                                                          ELSE 3'
            . '                                                                     END '
            . '                                                         WHEN 1 THEN   0 '
            . '                               END '
            . '  END) AS 入力履歴区分 '
            . ' ,[WF_月度別経費売上予算].[経費予算金額]'
            . ' ,ISNULL(SUM([過去経費実績].[実績金額]),0) + ISNULL(過去仕入実績.過去仕入実績金額,0)  AS 過去経費実績金額'
            . ' ,ISNULL(SUM([前年経費実績].[実績金額]),0) + ISNULL(前年仕入実績.前年仕入実績金額,0)  AS 前年経費実績金額'
            . ' ,[M_科目].[利率]'
            . ' ,[M_科目].[経費区分]'
            . ' ,[M_科目].[予算区分]'
            . ' ,CASE WHEN [M_科目].[科目CD] IS NULL THEN [WF_月度別経費売上予算].[経費予算金額]'
            . '       ELSE ISNULL(経費予算.[予算金額]'
            . ' , CASE [M_科目].[予算区分]'
            . ' WHEN 3 THEN [WF_月度別経費売上予算].[経費予算金額]'
            . ' WHEN 2 THEN [WF_月度別経費売上予算].[売上予算金額] * [M_科目].[利率] / 100'
            . ' WHEN 1 THEN ISNULL(SUM([過去経費実績].[実績金額]), 0) + ISNULL(過去仕入実績.過去仕入実績金額, 0) '
            . ' WHEN 0 THEN [WF_月度別経費売上予算].[経費予算金額]'
            . ' END) END AS 当月入力'
            . ' ,CASE WHEN [M_科目].[科目CD] IS NULL THEN '
            . ' CASE WHEN [WF_月度別経費売上予算].[売上予算金額] <> 0 THEN [WF_月度別経費売上予算].[経費予算金額] / [WF_月度別経費売上予算].[売上予算金額] * 100 ELSE 0 END '
            . ' ELSE ISNULL(経費予算.[予算比率]'
            . ' , CASE [M_科目].[予算区分]'
            . ' WHEN 3 THEN CASE WHEN [WF_月度別経費売上予算].[売上予算金額] = 0 THEN 0 ELSE [WF_月度別経費売上予算].[経費予算金額] /[WF_月度別経費売上予算].[売上予算金額] * 100 END'
            . ' WHEN 2 THEN [M_科目].[利率]'
            . ' WHEN 1 THEN CASE WHEN [WF_月度別経費売上予算].[売上予算金額] = 0 THEN 0 ELSE (ISNULL(SUM([過去経費実績].[実績金額]), 0) + ISNULL(過去仕入実績.過去仕入実績金額, 0) )/[WF_月度別経費売上予算].[売上予算金額]*100 END'
            . ' WHEN 0 THEN [M_科目].[利率]'
            . ' END) END AS 当月比率'
            . ' ,CASE WHEN [F_店舗別月度売上予算シミュレータ結果].[企業CD] IS NULL THEN 0 ELSE 1 END AS シミュレータ使用実績'
            . '  FROM [WF_月度別経費売上予算] WITH(NOLOCK)'
            . ' LEFT JOIN ('
            . ' SELECT 企業CD,地区CD,店舗CD,科目CD,入力履歴区分,予算金額,予算比率 '
            . '   FROM F_店舗別月度経費予算申請 AS 経費予算'
            . '  WHERE [企業CD] = :kigyoCode_0'
            . '    AND [地区CD] = :chikuCode'
            . '    AND [店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':TenpoCode_budget_' . $key;
        }
        $sql .= ' ) '
            . ' AND [年月] = :nengetsu'
            . ' GROUP BY 企業CD,地区CD,店舗CD,科目CD,入力履歴区分,予算金額,予算比率 '
            . ' ) 経費予算'
            . '　ON 経費予算.企業CD=WF_月度別経費売上予算.企業CD'
            . ' AND 経費予算.地区CD=WF_月度別経費売上予算.地区CD'
            . ' AND 経費予算.店舗CD=WF_月度別経費売上予算.店舗CD'
            . ' AND 経費予算.科目CD=WF_月度別経費売上予算.科目CD'
            . '  LEFT JOIN '
            . '       (SELECT [F_経費実績F].[企業CD]'
            . '               ,[M_店舗].[地区CD]'
            . '               ,[F_経費実績F].[店舗CD]'
            . '               ,[F_経費実績F].[科目CD]'
            . '               ,SUM([F_経費実績F].[実績金額]) AS 実績金額'
            . '        FROM [F_経費実績F] WITH(NOLOCK)'
            . '        LEFT JOIN [M_店舗] WITH(NOLOCK)'
            . '          ON [F_経費実績F].[企業CD] = [M_店舗].[企業CD]'
            . '         AND [F_経費実績F].[店舗CD] = [M_店舗].[店舗CD]'
            . '       WHERE [F_経費実績F].[企業CD] = :kigyoCode_1 '
            . '         AND [M_店舗].[地区CD] = :beforeChikuCode '
            . '         AND [F_経費実績F].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':beforeResultTenpoCode_' . $key;
        }
        $sql .= ')'
            . '         AND [F_経費実績F].[年月日] BETWEEN :beforeGetsudoDate_from_0 AND :beforeGetsudoDate_to_0 '
            . '       GROUP BY [F_経費実績F].[企業CD]'
            . '                ,[M_店舗].[地区CD]'
            . '          ,[F_経費実績F].[店舗CD]'
            . '              ,[F_経費実績F].[科目CD]'
            . ' ) AS 過去経費実績'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [過去経費実績].[企業CD]'
            . '  AND [WF_月度別経費売上予算].[地区CD] = [過去経費実績].[地区CD]'
            . '  AND [WF_月度別経費売上予算].[店舗CD] = [過去経費実績].[店舗CD]'
            . '  AND [WF_月度別経費売上予算].[科目CD] = [過去経費実績].[科目CD]'
            . '  LEFT JOIN '
            . '       (SELECT [F_経費実績F].[企業CD]'
            . '               ,[M_店舗].[地区CD]'
            . '               ,[F_経費実績F].[店舗CD]'
            . '               ,[F_経費実績F].[科目CD]'
            . '               ,SUM([F_経費実績F].[実績金額]) AS 実績金額'
            . '        FROM [F_経費実績F] WITH(NOLOCK)'
            . '        LEFT JOIN [M_店舗] WITH(NOLOCK)'
            . '          ON [F_経費実績F].[企業CD] = [M_店舗].[企業CD]'
            . '         AND [F_経費実績F].[店舗CD] = [M_店舗].[店舗CD]'
            . '       WHERE [F_経費実績F].[企業CD] = :kigyoCode_2 '
            . '         AND [M_店舗].[地区CD] = :lastYearChikuCode '
            . '         AND [F_経費実績F].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':lastYearResultTenpoCode_' . $key;
        }
        $sql .= ')'
            . '         AND [F_経費実績F].[年月日] BETWEEN :lastYearGetsudoDate_from_0 AND :lastYearGetsudoDate_to_0 '
            . '       GROUP BY [F_経費実績F].[企業CD]'
            . '                ,[M_店舗].[地区CD]'
            . '                ,[F_経費実績F].[店舗CD]'
            . '                ,[F_経費実績F].[科目CD]'
            . '         ) AS 前年経費実績'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [前年経費実績].[企業CD]'
            . '  AND [WF_月度別経費売上予算].[地区CD] = [前年経費実績].[地区CD]'
            . '  AND [WF_月度別経費売上予算].[店舗CD] = [前年経費実績].[店舗CD]'
            . '  AND [WF_月度別経費売上予算].[科目CD] = [前年経費実績].[科目CD]'
            . '  LEFT JOIN [M_科目] WITH(NOLOCK)'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [M_科目].[企業CD]'
            . '   AND [WF_月度別経費売上予算].[科目CD] = [M_科目].[科目CD]'
            . '  LEFT JOIN '
            . '       (SELECT [M_科目].[企業CD]'
            . '               ,[M_科目].[科目CD]'
            . '               ,[M_科目].[科目名称]'
            . '               ,[M_科目].[行番号]'
            . '          FROM M_科目 WITH(NOLOCK) '
            . '         WHERE [M_科目].[集計区分] = 1 '
            . '    ) AS 集計科目'
            . '    ON [M_科目].[企業CD] = [集計科目].[企業CD]'
            . '   AND [M_科目].[集計科目CD] = [集計科目].[科目CD]'
            . '  LEFT JOIN '
            . '       (SELECT [S_仕入伝票HF].[企業CD]'
            . '               ,[S_仕入伝票HF].[科目CD]'
            . '               ,SUM(CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ( [S_仕入伝票HF].[店舗伝票合計金額]- [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])) AS 過去仕入実績金額'
            . '          FROM S_仕入伝票HF WITH(NOLOCK) '
            . '          LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)'
            . '            ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票ｻﾌﾞHF].[企業CD]'
            . '           AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞHF].[企業伝票番号]'
            . '         WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_3'
            . '           AND [S_仕入伝票HF].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':beforeTenpoCode_' . $key;
        }
        $sql .= ')'
            . '           AND [S_仕入伝票HF].[精算仕入日] BETWEEN :beforeGetsudoDate_from_1 AND :beforeGetsudoDate_to_1 '
            . '         GROUP BY [S_仕入伝票HF].[企業CD]'
            . '                  ,[S_仕入伝票HF].[科目CD]'
            . '    ) AS 過去仕入実績'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [過去仕入実績].[企業CD]'
            . '   AND [WF_月度別経費売上予算].[科目CD] = [過去仕入実績].[科目CD]'
            . '   AND [M_科目].[経費区分] = 0'
            . '  LEFT JOIN '
            . '       (SELECT [S_仕入伝票HF].[企業CD]'
            . '               ,[S_仕入伝票HF].[科目CD]'
            . '               ,SUM(CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ( [S_仕入伝票HF].[店舗伝票合計金額]- [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])) AS 前年仕入実績金額'
            . '          FROM S_仕入伝票HF WITH(NOLOCK) '
            . '          LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)'
            . '            ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票ｻﾌﾞHF].[企業CD]'
            . '           AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞHF].[企業伝票番号]'
            . '         WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_4'
            . '           AND [S_仕入伝票HF].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':lastYearTenpoCode_' . $key;
        }
        $sql .= ')'
            . '           AND [S_仕入伝票HF].[精算仕入日] BETWEEN :lastYearGetsudoDate_from_1 AND :lastYearGetsudoDate_to_1 '
            . '         GROUP BY [S_仕入伝票HF].[企業CD]'
            . '                  ,[S_仕入伝票HF].[科目CD]'
            . '    ) AS 前年仕入実績'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [前年仕入実績].[企業CD]'
            . '   AND [WF_月度別経費売上予算].[科目CD] = [前年仕入実績].[科目CD]'
            . '   AND [M_科目].[経費区分] = 0'
            . '  LEFT JOIN [F_店舗別月度売上予算シミュレータ結果] '
            . '    ON [F_店舗別月度売上予算シミュレータ結果].[企業CD]   = [WF_月度別経費売上予算].[企業CD] '
            . '   AND [F_店舗別月度売上予算シミュレータ結果].[店舗CD]   = [WF_月度別経費売上予算].[店舗CD] '
            . '   AND [F_店舗別月度売上予算シミュレータ結果].[売上年月] = [WF_月度別経費売上予算].[年月] '
            . ' WHERE [WF_月度別経費売上予算].[作成日時] = :createDate'
            . '   AND [WF_月度別経費売上予算].[AspitId] = :aspitId'
            . '   AND [WF_月度別経費売上予算].[企業CD] = :kigyoCode_5'
            . '   AND [WF_月度別経費売上予算].[地区CD] = :whereChikuCode'
            . '   AND [WF_月度別経費売上予算].[店舗CD] = :selectTenpoCode'
            . '   AND [WF_月度別経費売上予算].[年月] = :whereNengetsu'
            . ' GROUP BY [WF_月度別経費売上予算].[科目CD]'
            . ' ,[WF_月度別経費売上予算].[科目名称]'
            . ' ,[WF_月度別経費売上予算].[入力履歴区分]'
            . ' ,[WF_月度別経費売上予算].[経費予算金額]'
            . ' ,[M_科目].[利率]'
            . ' ,[M_科目].[科目CD]'
            . ' ,[M_科目].[行番号]'
            . ' ,[集計科目].[科目CD]'
            . ' ,[集計科目].[科目名称]'
            . ' ,[集計科目].[行番号]'
            . ' ,[M_科目].[予算区分]'
            . ' ,[M_科目].[経費区分]'
            . ' ,[過去仕入実績].[過去仕入実績金額]'
            . ' ,[前年仕入実績].[前年仕入実績金額]'
            . ' ,[WF_月度別経費売上予算].[売上予算金額]'
            . ' , 経費予算.予算金額'
            . ' , 経費予算.予算比率'
            . ' , [F_店舗別月度売上予算シミュレータ結果].[企業CD]'
            . ' ORDER BY '
            . ' [集計科目行番号]'
            . ' ,[集計科目].[科目CD]'
            . ' ,[M_科目].[行番号]'
            . ' ,[M_科目].[科目CD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //作成日時
        $stmt->bindStrValue('createDate', $criteria['createDate']);
        //AspitId
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //企業CD
        $stmt->bindIntValue('kigyoCode_0', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);
        $stmt->bindIntValue('beforeChikuCode', $criteria['chikuCode']);
        $stmt->bindIntValue('lastYearChikuCode', $criteria['chikuCode']);
        $stmt->bindIntValue('whereChikuCode', $criteria['chikuCode']);
        //選択されている店舗CD
        $stmt->bindIntValue('selectTenpoCode', $criteria['selectTenpoCode']);
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            //店舗CD(過去経費実績)部分
            $stmt->bindStrValue('beforeResultTenpoCode_' . $key, $tenpoCode);
            //店舗CD(前年経費実績)部分
            $stmt->bindStrValue('lastYearResultTenpoCode_' . $key, $tenpoCode);
            //店舗CD(過去仕入実績)部分
            $stmt->bindStrValue('beforeTenpoCode_' . $key, $tenpoCode);
            //店舗CD(前年仕入実績)部分
            $stmt->bindStrValue('lastYearTenpoCode_' . $key, $tenpoCode);
            //店舗CD!
            $stmt->bindStrValue('TenpoCode_budget_' . $key, $tenpoCode);
        }
        //年月
        $stmt->bindStrValue('nengetsu', $criteria['nengetsu']);
        $stmt->bindStrValue('whereNengetsu', $criteria['nengetsu']);
        //(経費実績取得既定値)か月前の月度開始日
        $stmt->bindStrValue('beforeGetsudoDate_from_0', $beforeGetsudoDate['from']);
        $stmt->bindStrValue('beforeGetsudoDate_from_1', $beforeGetsudoDate['from']);
        //(経費実績取得既定値)か月前の月度終了日
        $stmt->bindStrValue('beforeGetsudoDate_to_0', $beforeGetsudoDate['to']);
        $stmt->bindStrValue('beforeGetsudoDate_to_1', $beforeGetsudoDate['to']);
        //前年の月度開始日
        $stmt->bindStrValue('lastYearGetsudoDate_from_0', $lastYearGetsudoDate['from']);
        $stmt->bindStrValue('lastYearGetsudoDate_from_1', $lastYearGetsudoDate['from']);
        //前年の月度終了日
        $stmt->bindStrValue('lastYearGetsudoDate_to_0', $lastYearGetsudoDate['to']);
        $stmt->bindStrValue('lastYearGetsudoDate_to_1', $lastYearGetsudoDate['to']);

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 経費実績・経費予算の地区計の明細情報取得処理
     *
     * @param  array $criteria            引継ぎ値
     * @param  array $beforeGetsudoDate   (経費実績取得既定値)か月前の月度開始日・終了日
     * @param  array $lastYearGetsudoDate 前年の月度開始日・終了日
     * @param  array $tenpoCodeList       表示対象の店舗CDのリスト
     * @return array 明細データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public
    function selectChikuKeihiMeisai(array $criteria, array $beforeGetsudoDate, array $lastYearGetsudoDate, array $tenpoCodeList)
    {
        //SQL構築
        $sql = ' SELECT [集計科目].[科目CD] AS 集計科目CD'
            . ' ,[集計科目].[科目名称] AS 集計科目名称'
            . ' ,[WF_月度別経費売上予算].[科目CD]'
            . ' ,[WF_月度別経費売上予算].[科目名称]'
            . ' ,ISNULL([集計科目].[行番号], [M_科目].[行番号]) AS 集計科目行番号'
            . ' ,[WF_月度別経費売上予算].入力履歴区分'
            . ' ,[WF_月度別経費売上予算].経費予算金額 AS 当月入力'
            . ' ,CASE WHEN [WF_月度別経費売上予算].[売上予算金額] <> 0 THEN [WF_月度別経費売上予算].[経費予算金額] / [WF_月度別経費売上予算].[売上予算金額] * 100'
            . ' ELSE 0 END AS 当月比率'
            . ' , ISNULL(SUM([過去経費実績].[実績金額]), 0) + ISNULL(過去仕入実績.過去仕入実績金額, 0) AS 過去経費実績金額'
            . ' , ISNULL(SUM([前年経費実績].[実績金額]), 0) + ISNULL(前年仕入実績.前年仕入実績金額, 0) AS 前年経費実績金額'
            . '  FROM [WF_月度別経費売上予算] WITH(NOLOCK)'
            . '  LEFT JOIN '
            . '       (SELECT [F_経費実績F].[企業CD]'
            . '               ,[M_店舗].[地区CD]'
            . '             ,[F_経費実績F].[科目CD]'
            . '               ,SUM([F_経費実績F].[実績金額]) AS 実績金額'
            . '        FROM [F_経費実績F] WITH(NOLOCK)'
            . '        LEFT JOIN [M_店舗] WITH(NOLOCK)'
            . '          ON [F_経費実績F].[企業CD] = [M_店舗].[企業CD]'
            . '         AND [F_経費実績F].[店舗CD] = [M_店舗].[店舗CD]'

            . '       WHERE [F_経費実績F].[企業CD] = :kigyoCode_1 '
            . '         AND [M_店舗].[地区CD] = :beforeChikuCode '
            . '         AND [F_経費実績F].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':beforeResultTenpoCode_' . $key;
        }
        $sql .= ')'
            . '         AND [F_経費実績F].[年月日] BETWEEN :beforeGetsudoDate_from_0 AND :beforeGetsudoDate_to_0 '
            . '       GROUP BY [F_経費実績F].[企業CD]'
            . '                ,[M_店舗].[地区CD]'
            . '              ,[F_経費実績F].[科目CD]'
            . ' ) AS 過去経費実績'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [過去経費実績].[企業CD]'
            . '  AND [WF_月度別経費売上予算].[地区CD] = [過去経費実績].[地区CD]'
            . ' AND [WF_月度別経費売上予算].[科目CD] = [過去経費実績].[科目CD]'
            . '  LEFT JOIN '
            . '       (SELECT [F_経費実績F].[企業CD]'
            . '               ,[M_店舗].[地区CD]'
            . '             ,[F_経費実績F].[科目CD]'
            . '               ,SUM([F_経費実績F].[実績金額]) AS 実績金額'
            . '        FROM [F_経費実績F] WITH(NOLOCK)'
            . '        LEFT JOIN [M_店舗] WITH(NOLOCK)'
            . '          ON [F_経費実績F].[企業CD] = [M_店舗].[企業CD]'
            . '         AND [F_経費実績F].[店舗CD] = [M_店舗].[店舗CD]'
            . '       WHERE [F_経費実績F].[企業CD] = :kigyoCode_2 '
            . '         AND [M_店舗].[地区CD] = :lastYearChikuCode '
            . '         AND [F_経費実績F].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':lastYearResultTenpoCode_' . $key;
        }
        $sql .= ')'
            . '         AND [F_経費実績F].[年月日] BETWEEN :lastYearGetsudoDate_from_0 AND :lastYearGetsudoDate_to_0 '
            . '       GROUP BY [F_経費実績F].[企業CD]'
            . '                ,[M_店舗].[地区CD]'
            . '              ,[F_経費実績F].[科目CD]'
            . ' ) AS 前年経費実績'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [前年経費実績].[企業CD]'
            . '  AND [WF_月度別経費売上予算].[地区CD] = [前年経費実績].[地区CD]'
            . ' AND [WF_月度別経費売上予算].[科目CD] = [前年経費実績].[科目CD]'
            . '  LEFT JOIN [M_科目] WITH(NOLOCK)'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [M_科目].[企業CD]'
            . '   AND [WF_月度別経費売上予算].[科目CD] = [M_科目].[科目CD]'
            . '  LEFT JOIN '
            . '       (SELECT [M_科目].[企業CD]'
            . '               ,[M_科目].[科目CD]'
            . '               ,[M_科目].[科目名称]'
            . '               ,[M_科目].[行番号]'
            . '          FROM M_科目 WITH(NOLOCK) '
            . '         WHERE [M_科目].[集計区分] = 1 '
            . '    ) AS 集計科目'
            . '    ON [M_科目].[企業CD] = [集計科目].[企業CD]'
            . '   AND [M_科目].[集計科目CD] = [集計科目].[科目CD]'
            . '  LEFT JOIN '
            . '       (SELECT [S_仕入伝票HF].[企業CD]'
            . '               ,[S_仕入伝票HF].[科目CD]'
            . '               ,SUM(CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ( [S_仕入伝票HF].[店舗伝票合計金額]- [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])) AS 過去仕入実績金額'
            . '          FROM S_仕入伝票HF WITH(NOLOCK) '
            . '          LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)'
            . '            ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票ｻﾌﾞHF].[企業CD]'
            . '           AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞHF].[企業伝票番号]'
            . '         WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_3'
            . '           AND [S_仕入伝票HF].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':beforeTenpoCode_' . $key;
        }
        $sql .= ')'
            . '           AND [S_仕入伝票HF].[精算仕入日] BETWEEN :beforeGetsudoDate_from_1 AND :beforeGetsudoDate_to_1 '
            . '         GROUP BY [S_仕入伝票HF].[企業CD]'
            . '                  ,[S_仕入伝票HF].[科目CD]'
            . '    ) AS 過去仕入実績'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [過去仕入実績].[企業CD]'
            . '   AND [WF_月度別経費売上予算].[科目CD] = [過去仕入実績].[科目CD]'
            . '   AND [M_科目].[経費区分] = 0'
            . '  LEFT JOIN '
            . '       (SELECT [S_仕入伝票HF].[企業CD]'
            . '               ,[S_仕入伝票HF].[科目CD]'
            . '               ,SUM(CASE WHEN [S_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1 END * ( [S_仕入伝票HF].[店舗伝票合計金額]- [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])) AS 前年仕入実績金額'
            . '          FROM S_仕入伝票HF WITH(NOLOCK) '
            . '          LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)'
            . '            ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票ｻﾌﾞHF].[企業CD]'
            . '           AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞHF].[企業伝票番号]'
            . '         WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_4'
            . '           AND [S_仕入伝票HF].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':lastYearTenpoCode_' . $key;
        }
        $sql .= ')'
            . '           AND [S_仕入伝票HF].[精算仕入日] BETWEEN :lastYearGetsudoDate_from_1 AND :lastYearGetsudoDate_to_1 '
            . '         GROUP BY [S_仕入伝票HF].[企業CD]'
            . '                  ,[S_仕入伝票HF].[科目CD]'
            . '    ) AS 前年仕入実績'
            . '    ON [WF_月度別経費売上予算].[企業CD] = [前年仕入実績].[企業CD]'
            . '   AND [WF_月度別経費売上予算].[科目CD] = [前年仕入実績].[科目CD]'
            . '   AND [M_科目].[経費区分] = 0'
            . ' WHERE [WF_月度別経費売上予算].[作成日時] = :createDate'
            . '   AND [WF_月度別経費売上予算].[AspitId] = :aspitId'
            . '   AND [WF_月度別経費売上予算].[企業CD] = :KigyoCode_0'
            . '   AND [WF_月度別経費売上予算].[地区CD] = :chikuCode'
            . '   AND [WF_月度別経費売上予算].[店舗CD] = :selectTenpoCode'
            . '   AND [WF_月度別経費売上予算].[年月] = :nengetsu'
            . ' GROUP BY [WF_月度別経費売上予算].[科目CD]'
            . ' ,[WF_月度別経費売上予算].[科目名称]'
            . ' ,[WF_月度別経費売上予算].[入力履歴区分]'
            . ' ,[WF_月度別経費売上予算].[経費予算金額]'
            . ' ,[M_科目].[科目CD]'
            . ' ,[M_科目].[行番号]'
            . ' ,[集計科目].[科目CD]'
            . ' ,[集計科目].[科目名称]'
            . ' ,[集計科目].[行番号]'
            . ' ,[過去仕入実績].[過去仕入実績金額]'
            . ' ,[前年仕入実績].[前年仕入実績金額]'
            . ' ,[WF_月度別経費売上予算].[売上予算金額]'
            . ' ORDER BY '
            . ' [集計科目行番号]'
            . ' ,[集計科目].[科目CD]'
            . ' ,[M_科目].[行番号]'
            . ' ,[M_科目].[科目CD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //作成日時
        $stmt->bindStrValue('createDate', $criteria['createDate']);
        //AspitId
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //企業CD
        $stmt->bindIntValue('KigyoCode_0', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);
        $stmt->bindIntValue('beforeChikuCode', $criteria['chikuCode']);
        $stmt->bindIntValue('lastYearChikuCode', $criteria['chikuCode']);
        //選択されている店舗CD
        $stmt->bindIntValue('selectTenpoCode', $criteria['selectTenpoCode']);
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            //店舗CD(過去経費実績)部分
            $stmt->bindStrValue('beforeResultTenpoCode_' . $key, $tenpoCode);
            //店舗CD(前年経費実績)部分
            $stmt->bindStrValue('lastYearResultTenpoCode_' . $key, $tenpoCode);
            //店舗CD(過去仕入実績)部分
            $stmt->bindStrValue('beforeTenpoCode_' . $key, $tenpoCode);
            //店舗CD(前年仕入実績)部分
            $stmt->bindStrValue('lastYearTenpoCode_' . $key, $tenpoCode);
        }
        //年月
        $stmt->bindStrValue('nengetsu', $criteria['nengetsu']);
        //(経費実績取得既定値)か月前の月度開始日
        $stmt->bindStrValue('beforeGetsudoDate_from_0', $beforeGetsudoDate['from']);
        $stmt->bindStrValue('beforeGetsudoDate_from_1', $beforeGetsudoDate['from']);
        //(経費実績取得既定値)か月前の月度終了日
        $stmt->bindStrValue('beforeGetsudoDate_to_0', $beforeGetsudoDate['to']);
        $stmt->bindStrValue('beforeGetsudoDate_to_1', $beforeGetsudoDate['to']);
        //前年の月度開始日
        $stmt->bindStrValue('lastYearGetsudoDate_from_0', $lastYearGetsudoDate['from']);
        $stmt->bindStrValue('lastYearGetsudoDate_from_1', $lastYearGetsudoDate['from']);
        //前年の月度終了日
        $stmt->bindStrValue('lastYearGetsudoDate_to_0', $lastYearGetsudoDate['to']);
        $stmt->bindStrValue('lastYearGetsudoDate_to_1', $lastYearGetsudoDate['to']);

        //複数項目取得
        return $stmt->selectArrayData();
    }


    /**
     * 削除科目の経費予算取得処理。
     *
     * @param  array $criteria      引継ぎ値
     * @param  array $tenpoCodeList 店舗CDリスト
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectDeleteKamokuBudget(array $criteria, $tenpoCodeList): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT ISNULL(SUM([F_店舗別月度経費予算申請].[予算金額]),0)
  FROM [F_店舗別月度経費予算申請] WITH(NOLOCK)
  LEFT JOIN [M_科目] WITH(NOLOCK)
    ON  [F_店舗別月度経費予算申請].[企業CD] = [M_科目].[企業CD]
    AND  [F_店舗別月度経費予算申請].[科目CD] = [M_科目].[科目CD]
 WHERE [F_店舗別月度経費予算申請].[企業CD] = :kigyoCode
   AND [F_店舗別月度経費予算申請].[地区CD] = :chikuCode
   AND [F_店舗別月度経費予算申請].[年月] = :nengetsu
   AND [M_科目].[科目CD] IS NULL
SQL;
        $sql .= ' AND [F_店舗別月度経費予算申請].[店舗CD] IN (';
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ':tenpoCode_' . $key;
        }
        $sql .= ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);
        $stmt->bindStrValue('nengetsu', $criteria['nengetsu']);
        foreach ($tenpoCodeList as $key => $tenpoCode) {
            //店舗CD(過去経費実績)部分
            $stmt->bindStrValue('tenpoCode_' . $key, $tenpoCode);
        }
        //１行の全項目取得
        return $stmt->selectFirstData();
    }


    /**
     * 「F_店舗別月度売上予算申請」への登録または更新処理。
     * @param array   $criteria       入力フォームの情報
     * @param  string $tenpoCode      店舗CD
     * @param  string $loginUserId    ログインユーザID
     * @param  string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function uriageBudgetRequestMerge($criteria, $tenpoCode, $loginUserId, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE [F_店舗別月度売上予算申請] USING 
(SELECT
 :kigyoCode AS [企業CD]
,:chikuCode AS [地区CD]
,:tenpoCode AS [店舗CD]
,:nengetsu AS [売上年月]
,:uriageBudget AS [予算金額]
,:uriageCustomer AS [客数]
,1 AS [ステータス]
,:userId AS [ユーザID]
,:createDateTime AS [更新日時]
) AS WORK
  ON WORK.[企業CD] = [F_店舗別月度売上予算申請].[企業CD]
 AND WORK.[地区CD] = [F_店舗別月度売上予算申請].[地区CD]
 AND WORK.[店舗CD] = [F_店舗別月度売上予算申請].[店舗CD]
 AND WORK.[売上年月] = [F_店舗別月度売上予算申請].[売上年月]
 WHEN MATCHED
 THEN
     UPDATE SET
     [予算金額] = WORK.[予算金額]
    ,[客数] = WORK.[客数]
    ,[ステータス] = WORK.[ステータス]
    ,[ユーザID] = WORK.[ユーザID]
    ,[更新日時] = WORK.[更新日時]
 WHEN NOT MATCHED
 THEN
     INSERT
    ([企業CD]
    ,[地区CD]
    ,[店舗CD]
    ,[売上年月]
    ,[予算金額]
    ,[客数]
    ,[ステータス]
    ,[ユーザID]
    ,[更新日時]
    ) VALUES 
    (WORK.[企業CD]
    ,WORK.[地区CD]
    ,WORK.[店舗CD]
    ,WORK.[売上年月]
    ,WORK.[予算金額]
    ,WORK.[客数]
    ,WORK.[ステータス]
    ,WORK.ユーザID
    ,WORK.[更新日時]
    );

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //予算金額
        $stmt->bindIntValue('uriageBudget', $criteria['hiddenUriageBudget']);
        //客数
        $stmt->bindIntValue('uriageCustomer', $criteria['hiddenUriageCustomer']);
        //ユーザID
        $stmt->bindStrValue('userId', $loginUserId);
        //更新日時
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        //地区CD
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);
        //店舗CD
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //売上年月
        $stmt->bindStrValue('nengetsu', $criteria['nengetsu']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * 「F_店舗別月度経費予算申請」への登録または更新処理。
     * @param array   $requestData    リクエストデータ
     * @param  string $tenpoCode      店舗CD
     * @param  string $loginUserId    ログインユーザID
     * @param  string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function keihiBudgetRequestMerge($requestData, $tenpoCode, $loginUserId, $createDateTime): int
    {
        $dataList = [];
        for ($num = 0; $num < (int)$requestData['detailCount']; $num++) {
            //更新用に整形
            $dataList[$num]['kamokuCode'] = $requestData['kamokuCode' . $num];
            $dataList[$num]['inputKubun'] = $requestData['hiddenInputKubun' . $num];
            $dataList[$num]['budget'] = $requestData['hiddenKeihiBudget' . $num];
            $dataList[$num]['ratio'] = $requestData['hiddenThisMonthKeihiBudgetRatio' . $num];
        }
        //SQL構築
        $sql = <<<SQL
MERGE [F_店舗別月度経費予算申請] USING 
(SELECT
 :kigyoCode AS [企業CD]
,:chikuCode AS [地区CD]
,:tenpoCode AS [店舗CD]
,:nengetsu AS [年月]
,:kamokuCode AS [科目CD]
,:inputKubun AS [入力履歴区分]
,:budget AS [予算金額]
,:ratio AS [予算比率]
,:userId AS [ユーザID]
,:createDateTime AS [更新日時]
) AS WORK
  ON WORK.[企業CD] = [F_店舗別月度経費予算申請].[企業CD]
 AND WORK.[地区CD] = [F_店舗別月度経費予算申請].[地区CD]
 AND WORK.[店舗CD] = [F_店舗別月度経費予算申請].[店舗CD]
 AND WORK.[年月] = [F_店舗別月度経費予算申請].[年月]
 AND WORK.[科目CD] = [F_店舗別月度経費予算申請].[科目CD]
 WHEN MATCHED AND (WORK.予算金額 <> [F_店舗別月度経費予算申請].予算金額 OR WORK.予算比率 <> [F_店舗別月度経費予算申請].予算比率)
 THEN
     UPDATE SET
     [入力履歴区分] = WORK.[入力履歴区分]
    ,[予算金額] = WORK.[予算金額]
    ,[予算比率] = WORK.[予算比率]
    ,[ユーザID] = WORK.[ユーザID]
    ,[更新日時] = WORK.[更新日時]
 WHEN NOT MATCHED AND (WORK.予算金額 <> 0 OR WORK.予算比率 <> '0.00')
 THEN
     INSERT
    ([企業CD]
    ,[地区CD]
    ,[店舗CD]
    ,[年月]
    ,[科目CD]
    ,[入力履歴区分]
    ,[予算金額]
    ,[予算比率]
    ,[ユーザID]
    ,[更新日時]
    ) VALUES 
    (WORK.[企業CD]
    ,WORK.[地区CD]
    ,WORK.[店舗CD]
    ,WORK.[年月]
    ,WORK.[科目CD]
    ,WORK.[入力履歴区分]
    ,WORK.[予算金額]
    ,WORK.[予算比率]
    ,WORK.ユーザID
    ,WORK.[更新日時]
    );
SQL;
        $count = 0;
        foreach ($dataList as $data) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
            $stmt->bindIntValue('chikuCode', $requestData['chikuCode']);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('nengetsu', $requestData['nengetsu']);
            $stmt->bindIntValue('kamokuCode', $data['kamokuCode']);
            $stmt->bindIntValue('inputKubun', $data['inputKubun']);
            $stmt->bindIntValue('budget', $data['budget']);
            $stmt->bindDecValue('ratio', $data['ratio']);
            $stmt->bindStrValue('userId', $loginUserId);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            //更新処理
            $count += $stmt->executeSql();
        }
        return $count;
    }

    /**
     * 「F_地区別月度利益目標」への登録または更新処理。
     * @param array   $requestData    リクエストデータ
     * @param  string $loginUserId    ログインユーザID
     * @param  string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function chikuProfitGoalMerge($requestData, $loginUserId, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE [F_地区別月度利益目標] USING 
(SELECT
 :kigyoCode AS [企業CD]
,:chikuCode AS [地区CD]
,:nengetsu AS [年月]
,:profitGoal AS [利益目標金額]
,:userId AS [ユーザID]
,:createDateTime AS [更新日時]
) AS WORK
  ON WORK.[企業CD] = [F_地区別月度利益目標].[企業CD]
 AND WORK.[地区CD] = [F_地区別月度利益目標].[地区CD]
 AND WORK.[年月] = [F_地区別月度利益目標].[年月]
 WHEN MATCHED
 THEN
     UPDATE SET
     [利益目標金額] = WORK.[利益目標金額]
    ,[ユーザID] = WORK.[ユーザID]
    ,[更新日時] = WORK.[更新日時]
 WHEN NOT MATCHED
 THEN
     INSERT
    ([企業CD]
    ,[地区CD]
    ,[年月]
    ,[利益目標金額]
    ,[ユーザID]
    ,[更新日時]
    ) VALUES 
    (WORK.[企業CD]
    ,WORK.[地区CD]
    ,WORK.[年月]
    ,WORK.[利益目標金額]
    ,WORK.ユーザID
    ,WORK.[更新日時]
    );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('chikuCode', $requestData['chikuCode']);
        $stmt->bindStrValue('nengetsu', $requestData['nengetsu']);
        $stmt->bindIntValue('profitGoal', $requestData['profitGoal']);
        $stmt->bindStrValue('userId', $loginUserId);
        $stmt->bindStrValue('createDateTime', $createDateTime);

        return $stmt->executeSql();
    }

    /**
     * ステータス更新処理。
     *
     * @param array  $requestData  リクエストデータ
     * @param string $shoninStatus ステータス
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateStatus($requestData, $shoninStatus): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [F_店舗別月度売上予算申請]
    SET [ステータス] = :shoninStatus
  WHERE [企業CD] = :kigyoCode
    AND [地区CD] = :chikuCode
    AND [店舗CD] = :tenpoCode
    AND [売上年月] = :nengetsu
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoninStatus', $shoninStatus);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('chikuCode', $requestData['chikuCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['selectTenpoCode']);
        $stmt->bindStrValue('nengetsu', $requestData['nengetsu']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * 月度予算申請取得処理。
     *
     * @param  array $criteria 引継ぎ値
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectGetsudoBudget(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [F_店舗別月度売上予算申請].[予算金額]
        ,[F_店舗別月度売上予算申請].[客数]
  FROM [F_店舗別月度売上予算申請] WITH(NOLOCK)
 WHERE [F_店舗別月度売上予算申請].[企業CD] = :kigyoCode
   AND [F_店舗別月度売上予算申請].[地区CD] = :chikuCode
   AND [F_店舗別月度売上予算申請].[店舗CD] = :tenpoCode
   AND [F_店舗別月度売上予算申請].[売上年月] = :nengetsu
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);
        $stmt->bindIntValue('tenpoCode', $criteria['selectTenpoCode']);
        $stmt->bindStrValue('nengetsu', $criteria['nengetsu']);
        //１行の全項目取得
        return $stmt->selectFirstRow();
    }


    /**
     * 曜日金額比率取得処理。
     *
     * @param  array  $criteria 引継ぎ値
     * @param  string $nendo    年度
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectWeekRatio(array $criteria, $nendo): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_曜日別売上比率].[曜日金額比率1]
        ,[M_曜日別売上比率].[曜日金額比率2]
        ,[M_曜日別売上比率].[曜日金額比率3]
        ,[M_曜日別売上比率].[曜日金額比率4]
        ,[M_曜日別売上比率].[曜日金額比率5]
        ,[M_曜日別売上比率].[曜日金額比率6]
        ,[M_曜日別売上比率].[曜日金額比率7]
        ,[M_曜日別売上比率].[曜日客数比率1]
        ,[M_曜日別売上比率].[曜日客数比率2]
        ,[M_曜日別売上比率].[曜日客数比率3]
        ,[M_曜日別売上比率].[曜日客数比率4]
        ,[M_曜日別売上比率].[曜日客数比率5]
        ,[M_曜日別売上比率].[曜日客数比率6]
        ,[M_曜日別売上比率].[曜日客数比率7]
        ,[M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
        ,[M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
  FROM [M_曜日別売上比率] WITH(NOLOCK)
  LEFT JOIN [M_店舗] WITH(NOLOCK)
    ON [M_曜日別売上比率].[企業CD] = [M_店舗].[企業CD]
   AND [M_曜日別売上比率].[業態CD] = [M_店舗].[業態CD]
 WHERE [M_曜日別売上比率].[企業CD] = :kigyoCode
   AND [M_店舗].[地区CD] = :chikuCode
   AND [M_店舗].[店舗CD] = :tenpoCode
   AND [M_曜日別売上比率].[年度] = :nendo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('chikuCode', $criteria['chikuCode']);
        $stmt->bindIntValue('tenpoCode', $criteria['selectTenpoCode']);
        $stmt->bindStrValue('nendo', $nendo);
        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * 祝祭日取得処理。
     *
     * @param  string $from
     * @param  string $to
     * @return array ステータス
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectGetsudoHoliday($from, $to): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_祝祭日].[年月日]
  FROM [M_祝祭日] WITH(NOLOCK)
 WHERE [M_祝祭日].[年月日] BETWEEN :getsudoDateFrom AND :getsudoDateTo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('getsudoDateFrom', $from);
        $stmt->bindStrValue('getsudoDateTo', $to);
        return $stmt->selectArrayData();
    }

    /**
     * 「A_日別売上予算F」への登録または更新処理。
     * @param array   $requestData    リクエストデータ
     * @param array   $dateBudget     日別売上予算データ
     * @param  string $loginUserId    ログインユーザID
     * @param  string $nendo          年度
     * @param  string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function dayUriageBudgetMerge($requestData, $dateBudget, $nendo, $loginUserId, $createDateTime): int
    {
        $dataList = [];
        for ($num = 0; $num < count($dateBudget); $num++) {
            //更新用に整形
            $dataList[$num]['uriageDate'] = $dateBudget[$num]['売上日'];
            $dataList[$num]['budget'] = $dateBudget[$num]['日別予算金額'];
            $dataList[$num]['customer'] = $dateBudget[$num]['日別予算客数'];
        }
        //SQL構築
        $sql = <<<SQL
MERGE [A_日別売上予算F] USING 
(SELECT
 :kigyoCode AS [企業CD]
,:tenpoCode AS [店舗CD]
,:uriageDate AS [売上日]
,:uriageNendo AS [売上年度]
,:customer AS [客数]
,:budget AS [金額]
,0 AS [値引金額]
,:userId AS [ﾕｰｻﾞID]
,:createDateTime AS [更新日付]
) AS WORK
  ON WORK.[企業CD] = [A_日別売上予算F].[企業CD]
 AND WORK.[店舗CD] = [A_日別売上予算F].[店舗CD]
 AND WORK.[売上日] = [A_日別売上予算F].[売上日]
 WHEN MATCHED
 THEN
     UPDATE SET
     [売上年度] = WORK.[売上年度]
    ,[客数] = WORK.[客数]
    ,[金額] = WORK.[金額]
    ,[値引金額] = WORK.[値引金額]
    ,[ﾕｰｻﾞID] = WORK.[ﾕｰｻﾞID]
    ,[更新日付] = WORK.[更新日付]
 WHEN NOT MATCHED
 THEN
     INSERT
    ([企業CD]
    ,[店舗CD]
    ,[売上日]
    ,[売上年度]
    ,[客数]
    ,[金額]
    ,[値引金額]
    ,[ﾕｰｻﾞID]
    ,[更新日付]
    ) VALUES 
    (WORK.[企業CD]
    ,WORK.[店舗CD]
    ,WORK.[売上日]
    ,WORK.[売上年度]
    ,WORK.[客数]
    ,WORK.[金額]
    ,WORK.[値引金額]
    ,WORK.[ﾕｰｻﾞID]
    ,WORK.[更新日付]
    );
SQL;
        $count = 0;
        foreach ($dataList as $data) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $requestData['selectTenpoCode']);
            $stmt->bindStrValue('uriageDate', $data['uriageDate']);
            $stmt->bindIntValue('uriageNendo', $nendo);
            $stmt->bindIntValue('budget', $data['budget']);
            $stmt->bindIntValue('customer', $data['customer']);
            $stmt->bindStrValue('userId', $loginUserId);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            //更新処理
            $count += $stmt->executeSql();
        }
        return $count;
    }

    /**
     * 「A_月別売上予算F」への登録または更新処理。
     * @param array   $requestData    リクエストデータ
     * @param  string $nendo          年度
     * @param  string $loginUserId    ログインユーザID
     * @param  string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function uriageBudgetMerge($requestData, $nendo, $loginUserId, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE [A_月別売上予算F] USING 
(SELECT
 [企業CD]
,[店舗CD]
,[売上年月]
,:nendo AS [売上年度]
,[客数]
,[予算金額] AS [金額]
,0 AS [値引金額]
,0 AS [売上件数]
,:userId AS [ユーザID]
,:createDateTime AS [更新日付]
 FROM [F_店舗別月度売上予算申請] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode 
  AND [地区CD] = :chikuCode
  AND [店舗CD] = :tenpoCode
  AND [売上年月] = :nengetsu
) AS WORK
  ON WORK.[企業CD] = [A_月別売上予算F].[企業CD]
 AND WORK.[店舗CD] = [A_月別売上予算F].[店舗CD]
 AND WORK.[売上年月] = [A_月別売上予算F].[売上年月]
 WHEN MATCHED
 THEN
     UPDATE SET
     [売上年度] = WORK.[売上年度]
    ,[客数] = WORK.[客数]
    ,[金額] = WORK.[金額]
	,[値引金額] = WORK.[値引金額]
	,[売上件数] = WORK.[売上件数]
    ,[ユーザID] = WORK.[ユーザID]
    ,[更新日付] = WORK.[更新日付]
 WHEN NOT MATCHED
 THEN
     INSERT
    ([企業CD]
    ,[店舗CD]
    ,[売上年月]
    ,[売上年度]
    ,[客数]
    ,[金額]
    ,[値引金額]
	,[売上件数]
    ,[ユーザID]
    ,[更新日付]
    ) VALUES 
    (WORK.[企業CD]
    ,WORK.[店舗CD]
    ,WORK.[売上年月]
    ,WORK.[売上年度]
    ,WORK.[客数]
    ,WORK.[金額]
    ,WORK.[値引金額]
	,WORK.[売上件数]
    ,WORK.ユーザID
    ,WORK.[更新日付]
    );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('chikuCode', $requestData['chikuCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['selectTenpoCode']);
        $stmt->bindStrValue('nengetsu', $requestData['nengetsu']);
        $stmt->bindIntValue('nendo', $nendo);
        $stmt->bindStrValue('userId', $loginUserId);
        $stmt->bindStrValue('createDateTime', $createDateTime);

        return $stmt->executeSql();
    }

    /**
     * 「F_経費予算F」への登録または更新処理。
     * @param array   $requestData    リクエストデータ
     * @param  string $loginUserId    ログインユーザID
     * @param  string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function keihiBudgetMerge($requestData, $loginUserId, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE [F_経費予算F] USING 
(SELECT
 [企業CD]
,[店舗CD]
,[年月]
,[科目CD]
,[予算金額]
,:userId AS [ユーザID]
,:createDateTime AS [更新日付]
 FROM [F_店舗別月度経費予算申請] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode 
  AND [地区CD] = :chikuCode
  AND [店舗CD] = :tenpoCode
  AND [年月] = :nengetsu
) AS WORK
  ON WORK.[企業CD] = [F_経費予算F].[企業CD]
 AND WORK.[店舗CD] = [F_経費予算F].[店舗CD]
 AND WORK.[年月] = [F_経費予算F].[年月]
 AND WORK.[科目CD] = [F_経費予算F].[科目CD]
 WHEN MATCHED
 THEN
     UPDATE SET
     [予算金額] = WORK.[予算金額]
    ,[ユーザID] = WORK.[ユーザID]
    ,[更新日付] = WORK.[更新日付]
 WHEN NOT MATCHED
 THEN
     INSERT
    ([企業CD]
    ,[店舗CD]
    ,[年月]
    ,[科目CD]
    ,[予算金額]
    ,[ユーザID]
    ,[更新日付]
    ) VALUES 
    (WORK.[企業CD]
    ,WORK.[店舗CD]
    ,WORK.[年月]
    ,WORK.[科目CD]
    ,WORK.[予算金額]
    ,WORK.[ユーザID]
    ,WORK.[更新日付]
    );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('chikuCode', $requestData['chikuCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['selectTenpoCode']);
        $stmt->bindStrValue('nengetsu', $requestData['nengetsu']);
        $stmt->bindStrValue('userId', $loginUserId);
        $stmt->bindStrValue('createDateTime', $createDateTime);

        return $stmt->executeSql();
    }

    /**
     * SVR担当店舗フラグ取得処理。
     *
     * @param array  $meisaiFormData 企業CD
     * @param string $workComCode    ﾛｸﾞｲﾝ企業CD
     * @param string $logonUserId    ﾛｸﾞｲﾝﾕｰｻﾞID
     * @return bool レコードありの場合true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectSvrTenpoFlag($meisaiFormData, $workComCode, $logonUserId): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_SVR担当店舗] WITH(NOLOCK)
 WHERE ﾛｸﾞｲﾝ企業CD = :workComCode
   AND ﾛｸﾞｲﾝﾕｰｻﾞID = :logonUserId
   AND 企業CD = :kigyoCode
   AND 店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('logonUserId', $logonUserId);
        $stmt->bindIntValue('kigyoCode', $meisaiFormData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $meisaiFormData['selectTenpoCode']);

        //存在チェック
        return $stmt->selectExistData();
    }
}
