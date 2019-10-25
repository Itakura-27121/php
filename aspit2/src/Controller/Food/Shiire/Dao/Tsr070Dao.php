<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\PreviewLog;

/**
 * 「分類別仕入実績表」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 * @version  Rev 18.9.12  【保守対応】タイムアウト延長対応 by たむら
 * @version  Rev 18.10.5  【保守対応】タイムアウトエラー(分類別仕入実績表)Help3209対応・insertRecalculateTarget()のSQL大幅見直し by 吉村
 */
class Tsr070Dao extends BaseAspitFoodDao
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
     * 「仕入日」ラベルの取得処理。
     *
     * @return string 「仕入日」ラベル
     * @throws AspitException DBエラー発生時
     */
    public function selectShiireDateLabel(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [置換ﾗﾍﾞﾙ] FROM [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK)
 WHERE [企業区分] = 3
 AND [企業CD] = :kigyoCode
 AND [元ﾗﾍﾞﾙ] = '仕入日'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectFirstData();
        } catch (AspitException $e) {
            return '仕入日';
        }
    }

    /**
     * 集計分類の存在チェック
     *
     * @param string $fcmode
     * @return boolean
     * @throws AspitException
     */
    public function selectExistSummaryBunrui(string $fcmode): bool
    {
        //SQL構築
        $sql = '';
        $sql .= 'SELECT * FROM [M_集計分類] WITH(NOLOCK) ';
        switch ($fcmode) {
            case FcMode::NORMAL:
                $sql .= ' WHERE [企業CD] = :kigyoCode ';
                break;
            case FcMode::FC_SEE:
                $sql .= ' WHERE [M_集計分類].[企業CD] IN ( ';
                $sql .= '                   SELECT ISNULL([M_店舗].[企業CD], 0) FROM [M_店舗] WITH(NOLOCK) ';
                $sql .= '                    WHERE [M_店舗].[FCｵｰﾅｰ企業CD] = :kigyoCode ';
                $sql .= '                   ) ';
                break;
            case FcMode::FC_SER:
                $sql .= ' WHERE [企業CD] IN ( ';
                $sql .= '                   SELECT ISNULL([M_店舗].[企業CD], 0) FROM [M_店舗] WITH(NOLOCK) ';
                $sql .= '                    WHERE [M_店舗].[FCｻﾞｰ企業CD] = :kigyoCode_1 ';
                $sql .= '                       OR [M_店舗].[企業CD]      = :kigyoCode_2 ';
                $sql .= '                   ) ';
                break;
            case FcMode::SVR:
                $sql .= ' WHERE [企業CD] IN ( ';
                $sql .= '                   SELECT ISNULL([M_SVR担当店舗].[企業CD], 0) FROM [M_SVR担当店舗] WITH(NOLOCK) ';
                $sql .= '                    WHERE [M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :kigyoCode ';
                $sql .= '                       OR [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :logonUserId ';
                $sql .= '                   ) ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($fcmode === FcMode::FC_SER) {
            $stmt->bindStrValue('kigyoCode_1', $this->getAspitSession()->workComCode());
            $stmt->bindStrValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        } else {
            $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        }
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        }
        return $stmt->selectExistData();
    }

    /**
     * 再計算対象の有無判断
     *
     * @param array  $searchFormData
     * @param array  $targetTenpoList
     * @param string $createDateTime
     * @param string $sessionId
     * @return bool
     * @throws AspitException
     */
    public function selectExistsRecalculateTarget(array $searchFormData, array $targetTenpoList, string $createDateTime, string $sessionId): bool
    {
        //SQL構築
        $sql = $this->getRecalculateTargetSubQuery($searchFormData, $targetTenpoList);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt = $this->setRecalculateTargetSubQueryParameter($stmt, $searchFormData, $targetTenpoList, $createDateTime, $sessionId);

        return $stmt->selectExistData();
    }


    /**
     * 再計算対象を [WS_仕入実績集計F] に登録
     *
     * @param array  $searchFormData
     * @param array  $targetTenpoList
     * @param string $createDateTime
     * @param string $sessionId
     * @throws AspitException
     */
    public function insertRecalculateTarget(array $searchFormData, array $targetTenpoList, string $createDateTime, string $sessionId)
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [WS_仕入実績集計F] USING 
(SELECT DISTINCT
 [S_仕入伝票HF].[企業CD]
,[S_仕入伝票HF].[企業伝票番号]
,[S_仕入伝票HF].[店舗CD]
,[S_仕入伝票HF].[部門CD]
,[S_仕入伝票HF].[仕入先CD]
,[S_仕入伝票HF].[精算仕入日]
,[S_仕入伝票HF].[伝票区分]
,:executeUserId AS ユーザID
,REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/') AS 更新日付
 FROM [S_仕入伝票HF] WITH(NOLOCK)
 WHERE EXISTS 
    (SELECT * FROM [S_仕入日次実績F] WITH(NOLOCK)
     WHERE [S_仕入日次実績F].[企業CD] = [S_仕入伝票HF].[企業CD]
     AND [S_仕入日次実績F].[店舗CD] = [S_仕入伝票HF].[店舗CD]
     AND [S_仕入日次実績F].[仕入日] = [S_仕入伝票HF].[精算仕入日]
     AND '店舗絞込条件'
     AND [S_仕入日次実績F].[仕入日] BETWEEN :targetRangeDateFrom AND :targetRangeDateTo
     AND [S_仕入日次実績F].[税抜仕入実績金額] IS NULL  
    )
) AS TMP
 ON TMP.[企業CD] = [WS_仕入実績集計F].[企業CD]
 AND TMP.[企業伝票番号] = [WS_仕入実績集計F].[企業伝票番号]
 AND TMP.[精算仕入日] = [WS_仕入実績集計F].[精算仕入日]
 WHEN NOT MATCHED THEN
 INSERT 
([企業CD]
,[企業伝票番号]
,[店舗CD]
,[部門CD]
,[仕入先CD]
,[精算仕入日]
,[伝票区分]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES 
(TMP.[企業CD]
,TMP.[企業伝票番号]
,TMP.[店舗CD]
,TMP.[部門CD]
,TMP.[仕入先CD]
,TMP.[精算仕入日]
,TMP.[伝票区分]
,TMP.ユーザID
,TMP.更新日付
);
SQL;
        $search = "AND '店舗絞込条件'";
        if ($searchFormData['selectedTenpo'] !== '0') {
            //選択店舗あり
            $replace = <<<'PARTS'
AND EXISTS
    (SELECT * FROM [SVS_分類別仕入実績表検索条件_選択店舗] WITH(NOLOCK)
      WHERE [SVS_分類別仕入実績表検索条件_選択店舗].[作成日時] = :createDateTime
        AND [SVS_分類別仕入実績表検索条件_選択店舗].[AspitID] = :sessionId
        AND [SVS_分類別仕入実績表検索条件_選択店舗].[選択企業CD] = [S_仕入日次実績F].[企業CD]
        AND [SVS_分類別仕入実績表検索条件_選択店舗].[選択店舗CD] = [S_仕入日次実績F].[店舗CD]
    )
PARTS;
        } else {
            if ($targetTenpoList) {
                //FCMode≠０ の場合、$targetTenpoList の企業・店舗（閉店店舗含む）で絞り込む
                $list = [];
                foreach ($targetTenpoList as $key => $target) {
                    $list[] = '([S_仕入日次実績F].[企業CD] = :targetKigyoCode_' . $target['pkey'] . ' AND [S_仕入日次実績F].[店舗CD] = :targetTenpoCode_' . $target['pkey'] . ')';
                }
                $replace = 'AND (' . implode(' OR ', $list) . ')';
            } else {
                //FCMode＝０の場合、ログオン企業CD
                $replace = 'AND [S_仕入日次実績F].[企業CD] = :logonKigyoCode';
            }
        }
        $sql = str_replace($search, $replace, $sql);


        //プリペアドステートメント
        $stmt = $this->prepare($sql,150);
        $stmt->bindStrValue('executeUserId', $this->getAspitSession()->logonUserId());
        if ($searchFormData['selectedTenpo'] !== '0') {
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('sessionId', $sessionId);
        } elseif ($targetTenpoList) {
            if ($targetTenpoList) {
                foreach ($targetTenpoList as $target) {
                    $targetKigyoCode = substr($target['pkey'], 0, 8);
                    $targetTenpoCode = substr($target['pkey'], 8);
                    $stmt->bindIntValue('targetKigyoCode_' . $target['pkey'], $targetKigyoCode);
                    $stmt->bindIntValue('targetTenpoCode_' . $target['pkey'], $targetTenpoCode);
                }
            }
        } else {
            $stmt->bindIntValue('logonKigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('targetRangeDateFrom', $searchFormData['targetRangeDateFrom']);
        $stmt->bindStrValue('targetRangeDateTo', $searchFormData['targetRangeDateTo']);

        $stmt->executeSql();
    }

    /**
     * 再計算対象抽出サブクエリ
     *
     * @param array $searchFormData
     * @param array $targetTenpoList
     * @return string
     */
    public function getRecalculateTargetSubQuery(array $searchFormData, array $targetTenpoList): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [S_仕入日次実績F].[企業CD]
      ,[S_仕入日次実績F].[店舗CD]
      ,[S_仕入日次実績F].[仕入日]
  FROM [S_仕入日次実績F] WITH(NOLOCK)
SQL;
        if ($searchFormData['selectedTenpo'] !== '0') {
            //選択店舗がある場合 -> [SVS_分類別仕入実績表検索条件_選択店舗] で検索対象を絞り込む
            $sql .= ' INNER JOIN [SVS_分類別仕入実績表検索条件_選択店舗] WITH(NOLOCK) ';
            $sql .= '    ON [SVS_分類別仕入実績表検索条件_選択店舗].[作成日時] = :createDateTime ';
            $sql .= '   AND [SVS_分類別仕入実績表検索条件_選択店舗].[AspitID] = :sessionId ';
            $sql .= '   AND [SVS_分類別仕入実績表検索条件_選択店舗].[選択企業CD] = [S_仕入日次実績F].[企業CD] ';
            $sql .= '   AND [SVS_分類別仕入実績表検索条件_選択店舗].[選択店舗CD] = [S_仕入日次実績F].[店舗CD] ';
            $sql .= ' WHERE ';
        } elseif ($targetTenpoList) {
            // 以下、「全ての店舗」指定の場合
            // FC区分 = SEE, SER, SVR いずれかの場合 -> 閉店店舗も含めた表示店舗を検索対象とする
            if ($targetTenpoList) {
                foreach ($targetTenpoList as $key => $target) {
                    $sql .= $key === 0 ? ' WHERE ( ' : ' OR ';
                    $sql .= ' (   [S_仕入日次実績F].[企業CD] = :targetKigyoCode_' . $target['pkey'] . ' ';
                    $sql .= ' AND [S_仕入日次実績F].[店舗CD] = :targetTenpoCode_' . $target['pkey'] . ') ';
                }
                $sql .= ' ) AND ';
            }
        } else {
            // FC区分 = NORMAL の場合 -> 自企業の全店舗を検索対象とする
            $sql .= ' WHERE [S_仕入日次実績F].[企業CD] = :logonKigyoCode ';
            $sql .= '   AND ';
        }
        $sql .= ' [仕入日] BETWEEN :targetRangeDateFrom AND :targetRangeDateTo ';
        $sql .= ' AND [税抜仕入実績金額] IS NULL ';

        return $sql;
    }

    /**
     * 再計算対象抽出サブクエリにパラメータをセットする
     *
     * @param AspitStatement $stmt
     * @param array          $searchFormData
     * @param array          $targetTenpoList
     * @param string         $createDateTime
     * @param string         $sessionId
     * @return AspitStatement パラメータをセットしたAspitStatement
     * @throws AspitException
     */
    public function setRecalculateTargetSubQueryParameter(AspitStatement $stmt, array $searchFormData, array $targetTenpoList, string $createDateTime, string $sessionId): AspitStatement
    {
        if ($searchFormData['selectedTenpo'] !== '0') {
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('sessionId', $sessionId);
        } elseif ($targetTenpoList) {
            if ($targetTenpoList) {
                foreach ($targetTenpoList as $target) {
                    $stmt->bindIntValue('targetKigyoCode_' . $target['pkey'], substr($target['pkey'], 0, 8));
                    $stmt->bindIntValue('targetTenpoCode_' . $target['pkey'], substr($target['pkey'], 8));
                }
            }
        } else {
            $stmt->bindIntValue('logonKigyoCode', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('targetRangeDateFrom', $searchFormData['targetRangeDateFrom']);
        $stmt->bindStrValue('targetRangeDateTo', $searchFormData['targetRangeDateTo']);

        return $stmt;
    }

    /**
     * [SVS_分類別仕入実績表検索条件]、[SVS_分類別仕入実績表検索条件_選択店舗]に検索データを登録する。
     *
     * @param array  $searchFormData
     * @param int    $executeKubun 0:WK作成のみ, 1:PDF出力のみ, 2:WK作成 & PDF出力, 3:WK作成 & PDF出力(選択データ出力)
     * @param string $createDateTime
     * @param string $sessionId
     * @return string 処理ID
     * @throws AspitException
     */
    public function insertPDFWorkTable(array $searchFormData, int $executeKubun, string $createDateTime, string $sessionId): string
    {
        //SQL構築（検索条件をINSERT）
        $sql = <<<SQL
INSERT INTO [SVS_分類別仕入実績表検索条件]
      ([作成日時]
      ,[AspitID]
      ,[企業CD]
      ,[対象期間指定区分]
      ,[対象期間From]
      ,[対象期間To]
      ,[集計単位]
      ,[出力単位]
      ,[明細単位]
      ,[業態地区計]
      ,[総合計]
      ,[科目集計]
      ,[大分類構成比]
      ,[選択企業]
      ,[選択店舗]
      ,[実行区分]
      ,[改ページリストCD]
      ,[実行ユーザ]
      ,[利用者区分]
      ,[更新日付])
VALUES( :createDateTime
       ,:sessionId
       ,:logonKigyoCode
       ,:targetRangeDateKubun
       ,:targetRangeDateFrom
       ,:targetRangeDateTo
       ,:summaryUnit
       ,:outputUnit
       ,:meisaiUnit
       ,:summaryOnOff
       ,:totalOnOff
       ,:kamokuSummaryType
       ,:daibunruiRatioType
       ,:selectedKigyo
       ,:selectedTenpo
       ,:executeKubun
       ,:pagingCode
       ,:executeUserId
       ,:fcMode
       ,:updateDateTime)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('sessionId', $sessionId);
        $stmt->bindIntValue('logonKigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('targetRangeDateKubun', $searchFormData['targetRangeDateKubun']);
        if ($searchFormData['targetRangeDateKubun'] === '1') {
            $stmt->bindStrValue('targetRangeDateFrom', $searchFormData['targetRangeDateFrom']);
            $stmt->bindStrValue('targetRangeDateTo', $searchFormData['targetRangeDateTo']);
        } else {
            $stmt->bindStrValue('targetRangeDateFrom', $searchFormData['targetDate']);
            $stmt->bindStrValue('targetRangeDateTo', $searchFormData['targetDate']);
        }
        $stmt->bindIntValue('summaryUnit', $searchFormData['summaryUnit']);
        $stmt->bindIntValue('outputUnit', $searchFormData['outputUnit']);
        $stmt->bindIntValue('meisaiUnit', $searchFormData['meisaiUnit']);
        $stmt->bindIntValue('summaryOnOff', $searchFormData['summaryOnOff']);
        $stmt->bindIntValue('totalOnOff', $searchFormData['totalOnOff']);
        $stmt->bindIntValue('kamokuSummaryType', $searchFormData['kamokuSummaryType']);
        $stmt->bindIntValue('daibunruiRatioType', $searchFormData['daibunruiRatioType']);
        $stmt->bindIntValue('selectedKigyo', $searchFormData['kigyoCode'] !== '0' ? 1 : 0);
        $stmt->bindIntValue('selectedTenpo', $searchFormData['selectedTenpo']);
        $stmt->bindIntValue('executeKubun', $executeKubun);
        $stmt->bindStrValue('pagingCode', $searchFormData['pageCode']);
        $stmt->bindStrValue('executeUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('fcMode', $searchFormData['fcMode']);
        $stmt->bindStrValue('updateDateTime', $searchFormData['now']);
        $stmt->executeSql();
        $resultShoriId = $this->conn->lastInsertId();

        if ($executeKubun !== 1) {
            //SQL構築（選択店舗 または 店舗ログオン）
            $sql = <<<SQL
INSERT INTO [SVS_分類別仕入実績表検索条件_選択店舗]
      (作成日時, AspitID, 選択企業CD, 選択企業名称, 選択店舗CD, 選択店舗名称)
SELECT DISTINCT
       :createDateTime
      ,:sessionId
      ,[M_企業].[企業CD]
      ,[M_企業].[企業名称]
      ,[M_店舗].[店舗CD]
      ,[M_店舗].[店舗名称]
  FROM [M_企業] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [M_企業].[企業CD]
SQL;
            $tenpoPkeyList = [];
            if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
                if (in_array('0', $searchFormData['tenpoPkey']) || current($searchFormData['tenpoPkey']) === '99999') {
                    //SQL構築（全ての店舗）
                    $sql = <<<SQL
INSERT INTO [SVS_分類別仕入実績表検索条件_選択店舗]
      (作成日時, AspitID, 選択企業CD, 選択企業名称, 選択店舗CD, 選択店舗名称)
SELECT DISTINCT
       :createDateTime
      ,:sessionId
      ,:kigyoCode
      ,:kigyoName
      ,0
      ,''
  FROM [M_企業] WITH(NOLOCK)
SQL;
                } else {
                    $tenpoPkeyList = $searchFormData['tenpoPkey'];
                    foreach ($tenpoPkeyList as $key => $kigyoTenpoCode) {
                        $sql .= $key === 0 ? ' WHERE ( ' : ' OR ';
                        $sql .= '([M_店舗].[企業CD] = :kigyoCode_' . $kigyoTenpoCode . ' AND [M_店舗].[店舗CD] = :tenpoCode_' . $kigyoTenpoCode . ' ) ';
                    }
                    $sql .= ' ) ';
                }
            } else {
                //ログオン店舗
                $sql .= ' WHERE ([M_店舗].[企業CD] = :kigyoCode AND [M_店舗].[店舗CD] = :tenpoCode)';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('sessionId', $sessionId);
            if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
                if (in_array('0', $searchFormData['tenpoPkey']) || current($searchFormData['tenpoPkey']) === '99999') {
                    $stmt->bindIntValue('kigyoCode', $searchFormData['kigyoCode']);
                    $stmt->bindStrValue('kigyoName', $searchFormData['stringKigyoName']);
                } else {
                    foreach ($tenpoPkeyList as $kigyoTenpoCode) {
                        $stmt->bindIntValue('kigyoCode_' . $kigyoTenpoCode, substr($kigyoTenpoCode, 0, 8));
                        $stmt->bindIntValue('tenpoCode_' . $kigyoTenpoCode, substr($kigyoTenpoCode, -4));
                    }
                }
            } else {
                $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
            }
            $stmt->executeSql();
        }
        return $resultShoriId;
    }

    /**
     * 処理IDから、L_プレビューログFの処理ステータスとファイル名を取得する
     *
     * @param string $shoriId
     * @return array {処理ｽﾃｰﾀｽ, ﾌｧｲﾙ名}
     * @throws AspitException
     */
    public
    function selectReportDataByShoriId(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理ｽﾃｰﾀｽ], [ﾌｧｲﾙ名]
  FROM [L_プレビューログF] WITH(NOLOCK)
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $result = $stmt->selectArrayData();
        if (count($result) > 0) {
            return [
                '処理ｽﾃｰﾀｽ' => current($result)['処理ｽﾃｰﾀｽ'],
                'ﾌｧｲﾙ名'   => current($result)['ﾌｧｲﾙ名'],
            ];
        } else {
            return [
                '処理ｽﾃｰﾀｽ' => '0',
                'ﾌｧｲﾙ名'   => ''
            ];
        }
    }

    /**
     * 処理IDから、L_プレビュー検索条件Fの検索条件を取得する
     *
     * @param string $shoriId
     * @return array 検索条件データリスト
     * @throws AspitException
     */
    public
    function selectLPreviewCriteriaInformation(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [検索条件名], [検索条件値] FROM [L_プレビュー検索条件F] WITH(NOLOCK)
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        return $stmt->selectKeyValueData();
    }

    /**
     * 処理IDから、店舗リストを生成するか、全ての店舗とするか判定する
     *
     * @param PreviewLog $previewLog
     * @return bool （true：店舗リスト生成  false：全ての店舗）
     * @throws AspitException
     */
    public
    function checkSelectedTenpo(PreviewLog $previewLog): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT [選択店舗CD]
  FROM [SVS_分類別仕入実績表検索条件_選択店舗] WITH(NOLOCK)
 WHERE [SVS_分類別仕入実績表検索条件_選択店舗].[作成日時] = :createDateTime
   AND [SVS_分類別仕入実績表検索条件_選択店舗].[AspitID]  = :sessionId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $previewLog->getCreateDateTime());
        $stmt->bindStrValue('sessionId', substr($previewLog->getSessionId(), 0, 20));
        try {
            $result = $stmt->selectFirstData();
            return $result !== '0';
        } catch (AspitNoRecordException $e) {
            return false;
        }
    }

    /**
     * 企業リストの抽出
     *
     * @param string $shoriId
     * @return array 企業リスト
     * @throws AspitException
     */
    public
    function selectSelectedKigyoList(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [SVS_分類別仕入実績].[企業CD]
      ,[M_企業].[企業略称]
  FROM [SVS_分類別仕入実績] WITH(NOLOCK)
 INNER JOIN [SVS_分類別仕入実績表検索条件] WITH(NOLOCK)
    ON [SVS_分類別仕入実績表検索条件].[処理ID] = :shoriId
 INNER JOIN [M_企業] WITH(NOLOCK)
    ON [M_企業].[企業CD] = [SVS_分類別仕入実績].[企業CD]
 WHERE [SVS_分類別仕入実績].[作成日時] = [SVS_分類別仕入実績表検索条件].[作成日時]
   AND [SVS_分類別仕入実績].[SESSIONID] = LEFT([SVS_分類別仕入実績表検索条件].[AspitID], 20)
 ORDER BY [企業CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $list = $stmt->selectKeyValueData();
        return $list;
    }

    /**
     * 改ページリストの抽出
     *
     * @param string $shoriId
     * @param string $kigyoCode
     * @return array 改ページリスト
     * @throws AspitException
     */
    public
    function selectPagingList(string $shoriId, string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [地区CD]
      ,[地区名]
  FROM [SVS_分類別仕入実績] WITH(NOLOCK)
 INNER JOIN [SVS_分類別仕入実績表検索条件] WITH(NOLOCK)
    ON [SVS_分類別仕入実績表検索条件].[処理ID] = :shoriId
 WHERE [SVS_分類別仕入実績].[作成日時] = [SVS_分類別仕入実績表検索条件].[作成日時]
   AND [SVS_分類別仕入実績].[SESSIONID] = LEFT([SVS_分類別仕入実績表検索条件].[AspitID], 20)
   AND [SVS_分類別仕入実績].[企業CD] = :kigyoCode
   AND [SVS_分類別仕入実績].[地区CD] <> 99999
 ORDER BY [地区CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $list = $stmt->selectKeyValueData();
        //データの整形
        foreach ($list as $key => $data) {
            $list[$key] = $key . ' ' . $data;
        }
        return $list;
    }

    /**
     * 処理IDから、抽出された店舗リストを取得する
     *
     * @param PreviewLog $previewLog 指定しない場合は null を渡す
     * @param string     $PDFWorkTableShoriId
     * @param string     $chikuCode
     * @param array      $formData
     * @return array 選択店舗リスト
     * @throws AspitException
     */
    public
    function selectSelectedTenpoList($previewLog, string $PDFWorkTableShoriId, string $chikuCode, array $formData): array
    {
        if (!is_null($previewLog)) {
            //SQL構築（[SVS_分類別仕入実績表検索条件_選択店舗] から抽出 -> 出力履歴表示のとき）
            $sql = <<<SQL
SELECT RIGHT('00000000' + CONVERT(VARCHAR, [選択企業CD]), 8) + RIGHT('0000' + CONVERT(VARCHAR, [選択店舗CD]), 4) AS [選択店舗CD]
      ,[選択店舗名称]
  FROM [SVS_分類別仕入実績表検索条件_選択店舗] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [SVS_分類別仕入実績表検索条件_選択店舗].[選択企業CD]
   AND [M_店舗].[店舗CD] = [SVS_分類別仕入実績表検索条件_選択店舗].[選択店舗CD]
 INNER JOIN [SVS_分類別仕入実績表検索条件] WITH(NOLOCK)
    ON [SVS_分類別仕入実績表検索条件].[作成日時] = [SVS_分類別仕入実績表検索条件_選択店舗].[作成日時]
   AND [SVS_分類別仕入実績表検索条件].[AspitID]  = [SVS_分類別仕入実績表検索条件_選択店舗].[AspitID]
   AND [SVS_分類別仕入実績表検索条件].[作成日時] = :createDateTime
   AND [SVS_分類別仕入実績表検索条件].[AspitID]  = :sessionId
SQL;
            if ($chikuCode !== 'search' && $chikuCode !== 'preview') {
                if ($formData['outputUnit'] === '2') {
                    $sql .= ' WHERE [M_店舗].[業態CD] = :chikuCode ';
                } else {
                    $sql .= ' WHERE [M_店舗].[地区CD] = :chikuCode ';
                }
                $sql .= ' AND [M_店舗].[企業CD] = :kigyoCode ';
            }
            if ($chikuCode === 'preview') {
                $sql .= '   AND [SVS_分類別仕入実績表検索条件].[利用者区分] <> 4 ';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $previewLog->getCreateDateTime());
            $stmt->bindStrValue('sessionId', substr($previewLog->getSessionId(), 0, 20));
            if ($chikuCode !== 'search' && $chikuCode !== 'preview') {
                if (strlen($chikuCode) < 5) {
                    $stmt->bindIntValue('chikuCode', $chikuCode);
                } else {
                    $stmt->bindIntValue('chikuCode', 99999);
                }
                $stmt->bindIntValue('kigyoCode', $formData['selectKigyoList']);
            }
            return $stmt->selectKeyValueData();
        } else {
            //SQL構築（[SVS_分類別仕入実績] から抽出 -> 検索実行のとき）
            $sql = <<<SQL
SELECT DISTINCT
       RIGHT('00000000' + CONVERT(VARCHAR, [M_店舗].[企業CD]), 8) + RIGHT('0000' + CONVERT(VARCHAR, [SVS_分類別仕入実績].[店舗CD]), 4) AS [選択店舗CD]
      ,[M_店舗].[店舗名称] AS [選択店舗名称]
  FROM [SVS_分類別仕入実績] WITH(NOLOCK)
 INNER JOIN [SVS_分類別仕入実績表検索条件] WITH(NOLOCK)
    ON [SVS_分類別仕入実績表検索条件].[処理ID] = :shoriId
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [SVS_分類別仕入実績].[企業CD]
   AND [M_店舗].[店舗CD] = [SVS_分類別仕入実績].[店舗CD]
 WHERE [SVS_分類別仕入実績].[作成日時] = [SVS_分類別仕入実績表検索条件].[作成日時]
   AND [SVS_分類別仕入実績].[SESSIONID] = LEFT([SVS_分類別仕入実績表検索条件].[AspitID], 20)
SQL;
            if ($chikuCode !== 'search' && $chikuCode !== 'preview') {
                if ($formData['outputUnit'] === '2') {
                    $sql .= ' AND [M_店舗].[業態CD] = :chikuCode ';
                } else {
                    $sql .= ' AND [M_店舗].[地区CD] = :chikuCode ';
                }
                $sql .= ' AND [M_店舗].[企業CD] = :kigyoCode ';
            }
            if ($chikuCode === 'preview') {
                $sql .= '   AND [SVS_分類別仕入実績表検索条件].[利用者区分] <> 4 ';
            }
            $sql .= ' ORDER BY [選択店舗CD] ';

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $PDFWorkTableShoriId);
            if ($chikuCode !== 'search' && $chikuCode !== 'preview') {
                if (strlen($chikuCode) < 5) {
                    $stmt->bindIntValue('chikuCode', $chikuCode);
                } else {
                    $stmt->bindIntValue('chikuCode', 99999);
                }
                $stmt->bindIntValue('kigyoCode', $formData['selectKigyoList']);
            }
            return $stmt->selectKeyValueData();
        }
    }

    /**
     * 表示データリストの抽出
     *
     * @param string $shoriId
     * @param string $kigyoCode
     * @param string $kigyoTenpoCode
     * @param string $pageCode
     * @param string $device
     * @return array 表示データリスト
     * @throws AspitException
     */
    public
    function selectViewDataList(string $shoriId, string $kigyoCode, string $kigyoTenpoCode, string $pageCode, string $device): array
    {
        //企業店舗CDを分解
        $tenpoCode = '';
        if ($kigyoTenpoCode === '99999') {
            $tenpoCode = $kigyoTenpoCode;
        } elseif ($kigyoTenpoCode !== 'check') {
            $tenpoCode = substr($kigyoTenpoCode, 8, 4);
        }

        //SQL構築
        $sql = "SELECT ";
        $sql .= '       [SVS_分類別仕入実績].[SESSIONID] ';
        $sql .= '      ,[SVS_分類別仕入実績].[作成日時] ';
        $sql .= '      ,[大分類CD1], [大分類CD2], [大分類CD3], [大分類CD4], [大分類CD5], [大分類CD6], [大分類CD7], [大分類CD8] ';
        $sql .= '      ,[地区CD] AS [WK地区CD] ';
        $sql .= '      ,[店舗CD] AS [WK店舗CD] ';
        $sql .= '      ,[部門CD] AS [WK部門CD] ';
        $sql .= '      ,[SVS_分類別仕入実績].[企業CD] ';
        $sql .= '      ,[M_企業].[企業略称] AS [企業名称] ';
        $sql .= '      ,CASE WHEN :device_1 = \'smartphone\' THEN CASE WHEN [地区CD] = 99999 THEN -1 ELSE [地区CD] END ELSE [地区CD] END AS [地区CD] ';
        $sql .= '      ,[企業名称R] ';
        $sql .= '      ,[地区名] ';
        $sql .= '      ,CASE WHEN :device_2 = \'smartphone\' THEN CASE WHEN [店舗CD] = 99999 THEN -1 ELSE [店舗CD] END ELSE [店舗CD] END AS [店舗CD] ';
        $sql .= '      ,[店舗名] ';
        $sql .= '      ,CASE WHEN :device_3 = \'smartphone\' THEN CASE WHEN [部門CD] = 99999 THEN -1 ELSE [部門CD] END ELSE [部門CD] END AS [部門CD] ';
        $sql .= '      ,[部門名] ';
        $sql .= '      ,[科目CD] ';
        $sql .= '      ,[科目名] ';
        $sql .= '      ,[大分類名1], [大分類名2], [大分類名3], [大分類名4], [大分類名5], [大分類名6], [大分類名7], [大分類名8] ';
        $sql .= '      ,[比率1], [比率2], [比率3], [比率4], [比率5], [比率6], [比率7], [比率8] ';
        $sql .= '      ,[仕入額1], [仕入額2], [仕入額3], [仕入額4], [仕入額5], [仕入額6], [仕入額7], [仕入額8] ';
        $sql .= '      ,[店舗合計金額] ';
        $sql .= '      ,[科目合計金額] ';
        $sql .= '      ,[構成比] ';
        $sql .= '  FROM [SVS_分類別仕入実績] WITH(NOLOCK) ';
        $sql .= ' INNER JOIN [SVS_分類別仕入実績表検索条件] WITH(NOLOCK) ';
        $sql .= '    ON [SVS_分類別仕入実績表検索条件].[処理ID] = :shoriId_main ';
        $sql .= ' INNER JOIN [M_企業] WITH(NOLOCK) ';
        $sql .= '    ON [M_企業].[企業CD] = [SVS_分類別仕入実績].[企業CD] ';
        $sql .= ' WHERE [SVS_分類別仕入実績].[作成日時] = [SVS_分類別仕入実績表検索条件].[作成日時] ';
        $sql .= '   AND [SVS_分類別仕入実績].[SESSIONID] = LEFT([SVS_分類別仕入実績表検索条件].[AspitID], 20) ';
        if ($device === 'pc' && $kigyoCode !== 'check') {
            $sql .= '   AND [SVS_分類別仕入実績].[企業CD] = :kigyoCode ';
        }
        if ($device === 'pc') {
            if ($pageCode !== '' && $pageCode !== '00000' && $pageCode !== 'check') {
                if ($pageCode !== '99999' && $kigyoTenpoCode !== 'check') {
                    $sql .= ' AND [SVS_分類別仕入実績].[店舗CD] = :tenpoCode ';
                }
                $sql .= ' AND [SVS_分類別仕入実績].[地区CD] = :pageCode ';
            } elseif ($pageCode === '00000') {
                $sql .= ' AND [SVS_分類別仕入実績].[地区CD] <> 99999 ';
                $sql .= ' AND [SVS_分類別仕入実績].[店舗CD]  = 99999 ';
            }
        } elseif ($device === 'smartphone') {
            $sql .= ' AND CONVERT(varchar, [SVS_分類別仕入実績].[企業CD]) + ';
            $sql .= '     CONVERT(varchar, [SVS_分類別仕入実績].[地区CD]) + ';
            $sql .= '     CONVERT(varchar, [SVS_分類別仕入実績].[店舗CD]) + ';
            $sql .= '     CONVERT(varchar, [SVS_分類別仕入実績].[部門CD]) IN ( ';
            $sql .= '     SELECT [SUB_TABLE].[キー項目] ';
            $sql .= '       FROM ( ';
            $sql .= '            SELECT DISTINCT TOP 3 ';
            $sql .= '                   CONVERT(varchar, [SVS_分類別仕入実績].[企業CD]) + ';
            $sql .= '                   CONVERT(varchar, [SVS_分類別仕入実績].[地区CD]) + ';
            $sql .= '                   CONVERT(varchar, [SVS_分類別仕入実績].[店舗CD]) + ';
            $sql .= '                   CONVERT(varchar, [SVS_分類別仕入実績].[部門CD]) AS [キー項目], ';
            $sql .= '                   [SVS_分類別仕入実績].[企業CD], ';
            $sql .= '                   CASE WHEN [SVS_分類別仕入実績].[地区CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[地区CD] END AS [地区CD], ';
            $sql .= '                   CASE WHEN [SVS_分類別仕入実績].[店舗CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[店舗CD] END AS [店舗CD], ';
            $sql .= '                   CASE WHEN [SVS_分類別仕入実績].[部門CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[部門CD] END AS [部門CD] ';
            $sql .= '              FROM [SVS_分類別仕入実績] WITH(NOLOCK) ';
            $sql .= '             INNER JOIN [SVS_分類別仕入実績表検索条件] WITH(NOLOCK) ';
            $sql .= '                ON [SVS_分類別仕入実績表検索条件].[処理ID] = :shoriId_sub ';
            $sql .= '             WHERE [SVS_分類別仕入実績].[作成日時] = [SVS_分類別仕入実績表検索条件].[作成日時] ';
            $sql .= '               AND [SVS_分類別仕入実績].[SESSIONID] = LEFT([SVS_分類別仕入実績表検索条件].[AspitID], 20) ';
            $sql .= '               AND ISNULL([SVS_分類別仕入実績].[読込済フラグ], 0)  = 0 ';
            $sql .= '             ORDER BY [SVS_分類別仕入実績].[企業CD], ';
            $sql .= '                      CASE WHEN [SVS_分類別仕入実績].[地区CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[地区CD] END, ';
            $sql .= '                      CASE WHEN [SVS_分類別仕入実績].[店舗CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[店舗CD] END, ';
            $sql .= '                      CASE WHEN [SVS_分類別仕入実績].[部門CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[部門CD] END ';
            $sql .= '            ) AS SUB_TABLE ';
            $sql .= '     ) ';
        }
        $sql .= ' ORDER BY [企業CD], [地区CD], [店舗CD], [部門CD], [科目CD], [大分類CD1]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('device_1', $device);
        $stmt->bindStrValue('device_2', $device);
        $stmt->bindStrValue('device_3', $device);
        $stmt->bindIntValue('shoriId_main', $shoriId);
        if ($device === 'pc' && $kigyoCode !== 'check') {
            $stmt->bindIntValue('kigyoCode', (int)$kigyoCode);
        }
        if ($device === 'pc') {
            if ($pageCode !== '' && $pageCode !== '00000' && $pageCode !== 'check') {
                if ($pageCode !== '99999' && $kigyoTenpoCode !== 'check') {
                    $stmt->bindIntValue('tenpoCode', (int)$tenpoCode);
                }
                $stmt->bindIntValue('pageCode', $pageCode);
            }
        } elseif ($device === 'smartphone') {
            $stmt->bindIntValue('shoriId_sub', $shoriId);
        }
        $result = $stmt->selectArrayData();

        if ($device === 'smartphone' && $pageCode !== 'check') {
            //・読込済フラグの更新
            //SQL構築
            $sql = <<<SQL
UPDATE [SVS_分類別仕入実績]
   SET [SVS_分類別仕入実績].[読込済フラグ] = 1
SQL;
            $sql .= '  FROM [SVS_分類別仕入実績] WITH(NOLOCK) ';
            $sql .= ' INNER JOIN [SVS_分類別仕入実績表検索条件] WITH(NOLOCK) ';
            $sql .= '    ON [SVS_分類別仕入実績表検索条件].[処理ID] = :shoriId_main ';
            $sql .= ' WHERE [SVS_分類別仕入実績].[作成日時] = [SVS_分類別仕入実績表検索条件].[作成日時] ';
            $sql .= '   AND [SVS_分類別仕入実績].[SESSIONID] = LEFT([SVS_分類別仕入実績表検索条件].[AspitID], 20) ';
            $sql .= ' AND CONVERT(varchar, [SVS_分類別仕入実績].[企業CD]) + ';
            $sql .= '     CONVERT(varchar, [SVS_分類別仕入実績].[地区CD]) + ';
            $sql .= '     CONVERT(varchar, [SVS_分類別仕入実績].[店舗CD]) + ';
            $sql .= '     CONVERT(varchar, [SVS_分類別仕入実績].[部門CD]) IN ( ';
            $sql .= '     SELECT [SUB_TABLE].[キー項目] ';
            $sql .= '       FROM ( ';
            $sql .= '            SELECT DISTINCT TOP 3 ';
            $sql .= '                   CONVERT(varchar, [SVS_分類別仕入実績].[企業CD]) + ';
            $sql .= '                   CONVERT(varchar, [SVS_分類別仕入実績].[地区CD]) + ';
            $sql .= '                   CONVERT(varchar, [SVS_分類別仕入実績].[店舗CD]) + ';
            $sql .= '                   CONVERT(varchar, [SVS_分類別仕入実績].[部門CD]) AS [キー項目], ';
            $sql .= '                   [SVS_分類別仕入実績].[企業CD], ';
            $sql .= '                   CASE WHEN [SVS_分類別仕入実績].[地区CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[地区CD] END AS [地区CD], ';
            $sql .= '                   CASE WHEN [SVS_分類別仕入実績].[店舗CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[店舗CD] END AS [店舗CD], ';
            $sql .= '                   CASE WHEN [SVS_分類別仕入実績].[部門CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[部門CD] END AS [部門CD] ';
            $sql .= '              FROM [SVS_分類別仕入実績] WITH(NOLOCK) ';
            $sql .= '             INNER JOIN [SVS_分類別仕入実績表検索条件] WITH(NOLOCK) ';
            $sql .= '                ON [SVS_分類別仕入実績表検索条件].[処理ID] = :shoriId_sub ';
            $sql .= '             WHERE [SVS_分類別仕入実績].[作成日時] = [SVS_分類別仕入実績表検索条件].[作成日時] ';
            $sql .= '               AND [SVS_分類別仕入実績].[SESSIONID] = LEFT([SVS_分類別仕入実績表検索条件].[AspitID], 20) ';
            $sql .= '               AND ISNULL([SVS_分類別仕入実績].[読込済フラグ], 0)  = 0 ';
            $sql .= '             ORDER BY [SVS_分類別仕入実績].[企業CD], ';
            $sql .= '                      CASE WHEN [SVS_分類別仕入実績].[地区CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[地区CD] END, ';
            $sql .= '                      CASE WHEN [SVS_分類別仕入実績].[店舗CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[店舗CD] END, ';
            $sql .= '                      CASE WHEN [SVS_分類別仕入実績].[部門CD] = 99999 THEN -1 ELSE [SVS_分類別仕入実績].[部門CD] END ';
            $sql .= '            ) AS SUB_TABLE ';
            $sql .= '     ) ';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId_main', $shoriId);
            $stmt->bindIntValue('shoriId_sub', $shoriId);
            $stmt->executeSql();
        }
        return $result;
    }

    /**
     * バッチ起動失敗時、[L_買掛締処理ログ] の処理ｽﾃｰﾀｽを更新
     *
     * @param string $shoriId 処理ID
     * @throws AspitException DBエラー発生時
     */
    public
    function updateShoriLogToError(string $shoriId)
    {
        //SQL構築
        $sql = <<< SQL
UPDATE [L_プレビューログF]
   SET [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', (int)$shoriId);
            //UPDATE実行
            $stmt->executeSql();
            $stmt = NULL;
        } catch (AspitException $e) {
            throw $e;
        }
    }

}