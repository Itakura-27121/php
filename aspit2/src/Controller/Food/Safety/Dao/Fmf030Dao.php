<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;


/**
 * 「商品関連付けマスタ」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
class Fmf030Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したサンプルメソッド群

    /**
     * 店舗リストの存在チェック処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 設定リストの取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        //TODO: 以下はログオン毎に1レコードになる値を取得するSQLのサンプルです
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_仕入先].[FDB使用区分]
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_仕入先] WITH(NOLOCK)
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_仕入先].[仕入先CD] = :kigyoCode
SQL;
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_企業].[決算日]
,[M_企業].[月度ﾌﾗｸﾞ]
,[M_企業修正].[終了店舗表示期間]
,CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_企業] WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [M_企業].[企業CD]
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_企業].[企業CD] = :kigyoCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region getメソッドでの利用を想定したサンプルメソッド
    /**
     * DBシステム日時の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return DateTimeImmutable DBシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss.fff') AS currentDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            return date_create_immutable($stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品業者食材情報]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WM_FDB商品業者食材情報].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        $parameterInfoList = new ParameterInfoList();
        //SQL構築
        $sql = <<<SQL
INSERT
 INTO [WM_FDB商品業者食材情報]
 SELECT
 :aspitId01
 , :createDateTime01
 , [M_業者企業食材].[業者食材CD]
 , [M_業者企業食材].[業者食材名称]
 , :loginKigyoCode01
 , :loginKigyoName01
 , [M_業者企業食材].[規格]
 , [M_業者企業食材].[企業CD]
 , [M_企業].[企業略称]
 , CASE WHEN [M_FDB商品関連].[業者食材CD] IS NULL THEN '' ELSE [M_FDB商品関連].[メーカーコード] END
 , CASE WHEN [M_FDB商品関連].[業者食材CD] IS NULL THEN '' ELSE [M_FDB商品関連].[メーカープライベートコード] END
 , CASE WHEN [M_FDB商品関連].[業者食材CD] IS NULL THEN '' ELSE [M_FDB商品関連].[共通商品コード] END
 , CASE WHEN [M_FDB商品情報_商品基本他].[業者CD] = 0 THEN 1 ELSE 0 END
 , [M_FDB商品情報_商品基本他].[商品名・長]
 , 0
 , CASE WHEN [FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ] IS NULL THEN 0 ELSE 1 END
 , CASE WHEN [全企業FDB商品関連].[業者食材CD] IS NULL THEN '' ELSE [全企業FDB商品関連].[メーカーコード] END
 , CASE WHEN [全企業FDB商品関連].[業者食材CD] IS NULL THEN '' ELSE [全企業FDB商品関連].[メーカープライベートコード] END
 , CASE WHEN [全企業FDB商品関連].[業者食材CD] IS NULL THEN '' ELSE [全企業FDB商品関連].[共通商品コード] END
 , CASE WHEN [FDB商品情報].[業者CD] = 0 THEN 1 ELSE 0 END
 , CASE WHEN [同一業者食材CD].[業者食材CD] IS NULL THEN '0' ELSE '9' END
 , 0 AS 新規ﾌﾗｸﾞ
 , 0 AS KeyCD
 , NULL
 FROM
 [M_業者企業食材]
 INNER JOIN [M_企業選択]
 ON [M_業者企業食材].[業者CD] = [M_企業選択].仕入先CD
 AND [M_業者企業食材].[企業CD] = [M_企業選択].[企業CD]
 LEFT JOIN (
 SELECT
 [M_FDB商品関連].*
 FROM
 [M_FDB商品情報_商品基本他]
 INNER JOIN [M_FDB商品関連]
 ON (
 [M_FDB商品情報_商品基本他].[メーカーコード] = [M_FDB商品関連].[メーカーコード]
 AND [M_FDB商品情報_商品基本他].[メーカープライベートコード] = [M_FDB商品関連].[メーカープライベートコード]
 AND [M_FDB商品情報_商品基本他].[共通商品コード] = [M_FDB商品関連].[共通商品コード]
 AND [M_FDB商品情報_商品基本他].[業者CD] = (SELECT CASE WHEN [M_FDB商品関連].[FDBFLG] = 1 THEN 0 ELSE [M_FDB商品関連].[業者CD] END ))
 LEFT JOIN [M_FDBASPIT使用期間]
 ON (
 [M_FDB商品情報_商品基本他].[メーカーコード] = [M_FDBASPIT使用期間].[メーカーコード]
 AND [M_FDB商品情報_商品基本他].[メーカープライベートコード] = [M_FDBASPIT使用期間].[メーカープライベートコード]
 AND [M_FDB商品情報_商品基本他].[共通商品コード] = [M_FDBASPIT使用期間].[共通商品コード]
 AND [M_FDB商品情報_商品基本他].[業者CD] = [M_FDBASPIT使用期間].[業者CD]
 )
 WHERE
 ISNULL([M_FDBASPIT使用期間].[ASPIT使用開始日], '0000/00/00') <= :aspitUseStartTime01
 AND ISNULL([M_FDBASPIT使用期間].[ASPIT使用終了日], '9999/99/99') >= :aspitUseEndTime01
 ) [M_FDB商品関連]
 ON [M_業者企業食材].[業者食材CD] = [M_FDB商品関連].[業者食材CD]
 AND [M_業者企業食材].[業者CD] = [M_FDB商品関連].[業者CD]
 AND [M_業者企業食材].[企業CD] = [M_FDB商品関連].[企業CD]
 LEFT JOIN (
 SELECT
 [M_FDB商品関連].*
 FROM
 [M_FDB商品情報_商品基本他]
 INNER JOIN [M_FDB商品関連]
 ON (
 [M_FDB商品情報_商品基本他].[メーカーコード] = [M_FDB商品関連].[メーカーコード]
 AND [M_FDB商品情報_商品基本他].[メーカープライベートコード] = [M_FDB商品関連].[メーカープライベートコード]
 AND [M_FDB商品情報_商品基本他].[共通商品コード] = [M_FDB商品関連].[共通商品コード]
 AND [M_FDB商品情報_商品基本他].[業者CD] = (
 SELECT
 CASE
 WHEN [M_FDB商品関連].[FDBFLG] = 1
 THEN 0
 ELSE [M_FDB商品関連].[業者CD]
 END
 )
 )
 LEFT JOIN [M_FDBASPIT使用期間]
 ON (
 [M_FDB商品情報_商品基本他].[メーカーコード] = [M_FDBASPIT使用期間].[メーカーコード]
 AND [M_FDB商品情報_商品基本他].[メーカープライベートコード] = [M_FDBASPIT使用期間].[メーカープライベートコード]
 AND [M_FDB商品情報_商品基本他].[共通商品コード] = [M_FDBASPIT使用期間].[共通商品コード]
 AND [M_FDB商品情報_商品基本他].[業者CD] = [M_FDBASPIT使用期間].[業者CD]
 )
 WHERE
 ISNULL([M_FDBASPIT使用期間].ASPIT使用開始日, '0000/00/00') <= :aspitUseStartTime02
 AND ISNULL([M_FDBASPIT使用期間].ASPIT使用終了日, '9999/99/99') >= :aspitUseEndTime02
 ) [全企業FDB商品関連]
 ON [M_業者企業食材].[業者食材CD] = [全企業FDB商品関連].[業者食材CD]
 AND [M_業者企業食材].[業者CD] = [全企業FDB商品関連].[業者CD]
 AND [全企業FDB商品関連].[企業CD] = 0
 LEFT JOIN (
 SELECT DISTINCT
 [企業CD]
 , [業者CD]
 , [業者名称]
 , [業者食材CD]
 , [送信ﾌﾗｸﾞ]
 FROM
 [FD_ﾒｰﾙ送信ﾘｽﾄ]
 WHERE
 [送信ﾌﾗｸﾞ] = 1
 ) [FD_ﾒｰﾙ送信ﾘｽﾄ]
 ON [M_業者企業食材].[業者食材CD] = [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材CD]
 AND [M_業者企業食材].[業者CD] = [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD]
 AND [M_業者企業食材].[企業CD] = [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD]
 LEFT JOIN [M_企業]
 ON [M_業者企業食材].[企業CD] = [M_企業].[企業CD]
 LEFT JOIN [M_企業修正]
 ON [M_業者企業食材].[企業CD] = [M_企業修正].[企業CD]
 LEFT JOIN [M_FDB商品情報_商品基本他]
 ON [M_FDB商品情報_商品基本他].[業者CD] = (
 CASE
 WHEN [M_FDB商品関連].[FDBFLG] = 1
 THEN 0
 ELSE [M_FDB商品関連].[業者CD]
 END
 )
 AND [M_FDB商品関連].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDB商品関連].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDB商品関連].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
 LEFT JOIN [M_FDB商品情報_商品基本他] [FDB商品情報]
 ON [FDB商品情報].[業者CD] = (
 CASE
 WHEN [全企業FDB商品関連].[FDBFLG] = 1
 THEN 0
 ELSE [全企業FDB商品関連].[業者CD]
 END
 )
 AND [全企業FDB商品関連].[メーカーコード] = [FDB商品情報].[メーカーコード]
 AND [全企業FDB商品関連].[メーカープライベートコード] = [FDB商品情報].[メーカープライベートコード]
 AND [全企業FDB商品関連].[共通商品コード] = [FDB商品情報].[共通商品コード]
 LEFT JOIN (
 SELECT
 [M_業者企業食材].[業者CD]
 , [M_業者企業食材].[業者食材CD]
 FROM
 [M_業者企業食材]
 INNER JOIN [M_業者企業食材] [同一業者食材CD]
 ON [M_業者企業食材].[業者CD] = [同一業者食材CD].[業者CD]
 AND [M_業者企業食材].[業者食材CD] = [同一業者食材CD].[業者食材CD]
 AND [M_業者企業食材].[業者食材名称] <> [同一業者食材CD].[業者食材名称]
 GROUP BY
 [M_業者企業食材].[業者CD]
 , [M_業者企業食材].[業者食材CD]
 ) [同一業者食材CD]
 ON [M_業者企業食材].[業者食材CD] = [同一業者食材CD].[業者食材CD]
 AND [M_業者企業食材].[業者CD] = [同一業者食材CD].[業者CD]
 WHERE
 [M_業者企業食材].[業者CD] = :loginKigyoCode02
 AND [M_業者企業食材].[商品情報管理区分] = 0
 AND [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1
SQL;

        //--------------------
        // 選択企業CD
        //--------------------
        $len = count($criteria['kigyoCode']);
        if ($criteria['kigyoCode'][0] !== "0") {
            for ($i = 0; $i < $len; $i++) {
                $parameterInfoList->addStrValue('kigyoCode' . $i . '_1', $criteria['kigyoCode'][$i]);
                if ($len === 1) {
                    $sql .= " AND [M_業者企業食材].[企業CD] = :kigyoCode" . $i . '_1';
                    break;
                }
                switch ($i) {
                    case 0:
                        $sql .= " AND ([M_業者企業食材].[企業CD] = :kigyoCode" . $i . '_1';
                        break;
                    case $len - 1:
                        $sql .= " OR [M_業者企業食材].[企業CD] = :kigyoCode" . $i . '_1' . ")";
                        break;
                    default:
                        $sql .= " OR [M_業者企業食材].[企業CD] = :kigyoCode" . $i . '_1';
                        break;
                }
            }
        }

        //--------------------
        // 業者食材CD
        //--------------------
        $shiiresakiShokuzaiCodeList = [];
        switch ($criteria['shiiresakiShokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shiiresakiShokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] = :shiiresakiShokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shiiresakiShokuzaiCodeFrom', $criteria['shiiresakiShokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shiiresakiShokuzaiCodeList'])) {
                    $shiiresakiShokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shiiresakiShokuzaiCodeList']));
                }
                if ($shiiresakiShokuzaiCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($shiiresakiShokuzaiCodeList); $idx++) {
                        $parameter = 'shiiresakiShokuzaiCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $shiiresakiShokuzaiCodeList[$idx]);
                    }
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shiiresakiShokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] LIKE :shiiresakiShokuzaiCodeLike';
                    //TODO: 前方一致検索では formatToForwardMatch() を使うこと
                    $shiiresakiShokuzaiCodeLike = $this->formatToForwardMatch($criteria['shiiresakiShokuzaiCodeFrom']);
                    $parameterInfoList->addStrValue('shiiresakiShokuzaiCodeLike', $shiiresakiShokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shiiresakiShokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] >= :shiiresakiShokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shiiresakiShokuzaiCodeFrom', $criteria['shiiresakiShokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shiiresakiShokuzaiCodeTo'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] <= :shiiresakiShokuzaiCodeTo';
                    $parameterInfoList->addStrValue('shiiresakiShokuzaiCodeTo', $criteria['shiiresakiShokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 業者食材名称
        //--------------------
        if ($this->notEmpty($criteria['shiiresakiShokuzaiName'])) {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shiiresakiShokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shiiresakiShokuzaiName']))));
            $tmpList = [];
            foreach ($shiiresakiShokuzaiNameList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([M_業者企業食材].[企業食材名称] like :shiiresakiShokuzaiName_{$suffix})";
                    $shiiresakiShokuzaiNameLike = $this->formatToFuzzySearch($value);
                    $parameterInfoList->addStrValue('shiiresakiShokuzaiName_' . $suffix, $shiiresakiShokuzaiNameLike);
                }
            }
            if ($tmpList) {
                if ($criteria['shiiresakiShokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //--------------------
        // 業者食材更新
        //--------------------
        if ($criteria['updateDate'] !== "") {
            $sql .= ' AND ([M_業者企業食材].[修正日付] >= :updateDate01 OR [M_業者企業食材].[登録日付] >= :updateDate02)';
            $parameterInfoList->addStrValue('updateDate01', $criteria['updateDate']);
            $parameterInfoList->addStrValue('updateDate02', $criteria['updateDate']);
        }

        //--------------------
        // FDB関連商品有無
        //--------------------
        switch ($criteria['shohinUmu']) {
            case 1:
                $sql .= " AND ([M_FDB商品関連].[業者食材CD] IS NULL AND [全企業FDB商品関連].[業者食材CD] IS NULL)";
                break;
            case 2:
                $sql .= " AND ([M_FDB商品関連].[業者食材CD] IS NOT NULL OR [全企業FDB商品関連].[業者食材CD] IS NOT NULL)";
                break;
        }

        //--------------------
        // 商品関連付け依頼
        //--------------------
        switch ($criteria['shohinRequest']) {
            case 1:
                $sql .= " AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ] IS NULL";
                break;
            case 2:
                $sql .= " AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ] = 1";
                break;
        }

        $sql .= " UNION ";

        $sql .= <<<SQL
 SELECT
 :aspitId02
 , :createDateTime02
 , [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材CD]
 , [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材名称]
 , :loginKigyoCode03
 , :loginKigyoName02
 , ''
 , [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD]
 , [M_企業].企業略称
 , ''
 , ''
 , ''
 , 0 AS [FDBFLG]
 , ''
 , 0
 , (CASE WHEN [FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ] = 1 THEN 1 ELSE 0 END)
 , ''
 , ''
 , ''
 , 0 AS [FDBFLG]
 , 0
 , 1 AS 新規ﾌﾗｸﾞ
 , [FD_ﾒｰﾙ送信ﾘｽﾄ].[KeyCD]
 , NULL
 FROM
 [FD_ﾒｰﾙ送信ﾘｽﾄ]
 LEFT JOIN [M_企業]
 ON [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = [M_企業].[企業CD]
 LEFT JOIN [M_FDB商品関連]
 ON [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = [M_FDB商品関連].[企業CD]
 AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] = [M_FDB商品関連].[業者CD]
 AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材CD] = [M_FDB商品関連].[業者食材CD]
 LEFT JOIN [M_FDB商品関連] [全企業FDB商品関連]
 ON [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = [全企業FDB商品関連].[企業CD]
 AND [全企業FDB商品関連].[企業CD] = 0
 AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] = [全企業FDB商品関連].[業者CD]
 AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材CD] = [全企業FDB商品関連].[業者食材CD]
 LEFT JOIN [M_業者企業食材]
 ON [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = [M_業者企業食材].[企業CD]
 AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] = [M_業者企業食材].[業者CD]
 AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材CD] = [M_業者企業食材].[業者食材CD]
 AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材名称] = [M_業者企業食材].[業者食材名称]
 WHERE
 [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] = :loginKigyoCode04
 AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[新規ﾌﾗｸﾞ] = 1
 AND [M_業者企業食材].[業者食材CD] IS NULL
 SQL;
        //--------------------
        // 選択企業CD
        //--------------------
        $len = count($criteria['kigyoCode']);
        if ($criteria['kigyoCode'][0] !== "0") {
            for ($i = 0; $i < $len; $i++) {
                $parameterInfoList->addStrValue('kigyoCode' . $i . '_2', $criteria['kigyoCode'][$i]);
                if ($len === 1) {
                    $sql .= " AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = :kigyoCode" . $i . '_2';
                    break;
                }
                switch ($i) {
                    case 0:
                        $sql .= " AND ([FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = :kigyoCode" . $i . '_2';
                        break;
                    case $len - 1:
                        $sql .= " OR [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = :kigyoCode" . $i . '_2' . ")";
                        break;
                    default:
                        $sql .= " OR [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = :kigyoCode" . $i . '_2';
                        break;
                }
            }
        }

        //--------------------
        // FDB関連商品有無
        //--------------------
        switch ($criteria['shohinUmu']) {
            case 1:
                $sql .= " AND ([M_FDB商品関連].[業者食材CD] IS NULL AND [全企業FDB商品関連].[業者食材CD] IS NULL)";
                break;
            case 2:
                $sql .= " AND ([M_FDB商品関連].[業者食材CD] IS NOT NULL OR [全企業FDB商品関連].[業者食材CD] IS NOT NULL)";
                break;
        }

        //--------------------
        // 商品関連付け依頼
        //--------------------
        switch ($criteria['shohinRequest']) {
            case 1:
                $sql .= " AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ] <> 1";
                break;
            case 2:
                $sql .= " AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ] = 1";
                break;
        }

        $sql .= <<<PARTS
 ORDER BY [新規ﾌﾗｸﾞ] DESC
 , [業者食材CD]
 , [企業CD]
PARTS;
        $aspitUseEndTime = date('Y/m/d H:i:s', strtotime($createDateTime . ' -1 year'));
        //TODO: ParameterInfoListの利用は条件分岐パラメータが多い場合に推奨

        $parameterInfoList->addStrValue('createDateTime01', $createDateTime);
        $parameterInfoList->addStrValue('createDateTime02', $createDateTime);
        $parameterInfoList->addStrValue('aspitId01', $this->getAspitID());
        $parameterInfoList->addStrValue('aspitId02', $this->getAspitID());
        $parameterInfoList->addStrValue('loginKigyoCode01', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoCode02', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoCode03', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoCode04', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoName01', $this->getAspitSession()->workComName());
        $parameterInfoList->addStrValue('loginKigyoName02', $this->getAspitSession()->workComName());
        $parameterInfoList->addStrValue('aspitUseStartTime01', $createDateTime);
        $parameterInfoList->addStrValue('aspitUseStartTime02', $createDateTime);
        $parameterInfoList->addStrValue('aspitUseEndTime01', $aspitUseEndTime);
        $parameterInfoList->addStrValue('aspitUseEndTime02', $aspitUseEndTime);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: 並び替えを動的に変更する場合、このメソッドに引数を増やして対応することを想定
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品業者食材情報] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WM_FDB商品業者食材情報].[作成日時]
,[WM_FDB商品業者食材情報].[AspitID]
,[WM_FDB商品業者食材情報].[業者食材CD]
,[WM_FDB商品業者食材情報].[企業CD]
,[WM_FDB商品業者食材情報].[新規ﾌﾗｸﾞ]
,[WM_FDB商品業者食材情報].[KeyCD]
,ROW_NUMBER() OVER (ORDER BY [WM_FDB商品業者食材情報].[新規ﾌﾗｸﾞ] DESC,[WM_FDB商品業者食材情報].[業者食材CD],[WM_FDB商品業者食材情報].[業者食材名称],[WM_FDB商品業者食材情報].[企業CD]) AS 行番号
 FROM [WM_FDB商品業者食材情報]
 WHERE [WM_FDB商品業者食材情報].[作成日時] = :createDateTime
 AND [WM_FDB商品業者食材情報].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_FDB商品業者食材情報].[作成日時]
 AND TMP.[AspitID] = [WM_FDB商品業者食材情報].[AspitID]
 AND TMP.[業者食材CD] = [WM_FDB商品業者食材情報].[業者食材CD]
 AND TMP.[企業CD] = [WM_FDB商品業者食材情報].[企業CD]
 AND TMP.[新規ﾌﾗｸﾞ] = [WM_FDB商品業者食材情報].[新規ﾌﾗｸﾞ]
 AND TMP.[KeyCD] = [WM_FDB商品業者食材情報].[KeyCD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_FDB商品業者食材情報] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [WM_FDB商品業者食材情報].[業者食材CD]
,[WM_FDB商品業者食材情報].[業者食材名称]
,[WM_FDB商品業者食材情報].[企業CD]
,[WM_FDB商品業者食材情報].[企業名称]
,[WM_FDB商品業者食材情報].[選択ﾌﾗｸﾞ]
,[WM_FDB商品業者食材情報].[メーカーコード]
,[WM_FDB商品業者食材情報].[メーカープライベートコード]
,[WM_FDB商品業者食材情報].[共通商品コード]
,[WM_FDB商品業者食材情報].[行番号]
,[WM_FDB商品業者食材情報].[FDBFLG]
,[関連依頼]
,[全企業メーカーコード]
,[全企業メーカープライベートコード]
,[全企業共通商品コード]
,[全企業FDBFLG]
,[全企業選択ﾌﾗｸﾞ]
,[新規ﾌﾗｸﾞ]
,ISNULL([企業_FDB商品関連].[ITFコード],0) AS 企業ITFコード
,ISNULL([全企業_FDB商品関連].[ITFコード],0) AS 全企業ITFコード
 FROM [WM_FDB商品業者食材情報] WITH(NOLOCK)
 LEFT JOIN [M_FDB商品関連] [企業_FDB商品関連]
 ON [企業_FDB商品関連].[業者CD] = :gyoshaCode01
 AND [企業_FDB商品関連].[企業CD] = [WM_FDB商品業者食材情報].[企業CD]
 AND [企業_FDB商品関連].[業者食材CD] = [WM_FDB商品業者食材情報].[業者食材CD]
 AND [企業_FDB商品関連].[メーカーコード] = [WM_FDB商品業者食材情報].[メーカーコード]
 AND [企業_FDB商品関連].[メーカープライベートコード] = [WM_FDB商品業者食材情報].[メーカープライベートコード]
 AND [企業_FDB商品関連].[共通商品コード] = [WM_FDB商品業者食材情報].[共通商品コード]
 LEFT JOIN [M_FDB商品関連] [全企業_FDB商品関連]
 ON [全企業_FDB商品関連].[業者CD] = :gyoshaCode02
 AND [全企業_FDB商品関連].[企業CD] = 0
 AND [全企業_FDB商品関連].[業者食材CD] = [WM_FDB商品業者食材情報].[業者食材CD]
 AND [全企業_FDB商品関連].[メーカーコード] = [WM_FDB商品業者食材情報].[全企業メーカーコード]
 AND [全企業_FDB商品関連].[メーカープライベートコード] = [WM_FDB商品業者食材情報].[全企業メーカープライベートコード]
 AND [全企業_FDB商品関連].[共通商品コード] = [WM_FDB商品業者食材情報].[全企業共通商品コード]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        $stmt->bindIntValue('gyoshaCode01', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyoshaCode02', $this->getAspitSession()->workComCode());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_プロトタイプ設定]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ設定] SET
 [名称検索可否] = :enableSearchName
,[数量最小値] = :minAmount
,[数量最大値] = :maxAmount
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [ID] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindBoolValue('enableSearchName', $requestData['enableSearchName'] === EnableFilter::ENABLE);
        $stmt->bindIntValue('minAmount', $requestData['minAmount']);
        $stmt->bindIntValue('maxAmount', $requestData['maxAmount']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]による[Z_プロトタイプ用]のレコード更新・削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: ※MERGE文のサンプルとしてINSERTも書いておく。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [Z_プロトタイプ用] USING
(SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[削除フラグ]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 ON TMP.[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 WHEN MATCHED AND [削除フラグ] = 1 THEN
 DELETE
 WHEN MATCHED AND [削除フラグ] = 0 THEN
 UPDATE SET
 [プロトタイプ名称] = TMP.[プロトタイプ名称]
,[プロトタイプ区分] = TMP.[プロトタイプ区分]
,[プロトタイプ数量] = TMP.[プロトタイプ数量]
,[プロトタイプ倍率] = TMP.[プロトタイプ倍率]
,[プロトタイプファイル名] = TMP.[プロトタイプファイル名]
 WHEN NOT MATCHED THEN
 INSERT
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[プロトタイプCD]
,TMP.[プロトタイプ名称]
,TMP.[プロトタイプ区分]
,TMP.[プロトタイプ数量]
,TMP.[プロトタイプ倍率]
,TMP.[プロトタイプファイル名]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:prototypeCode
,:prototypeName
,:prototypeKubun
,:prototypeAmount
,:prototypeRate
,:prototypeFileName
,:logonUserId
,:updateDateTime
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('prototypeCode', $requestData['code']);
        $stmt->bindStrValue('prototypeName', $requestData['name']);
        $stmt->bindIntValue('prototypeKubun', $requestData['kubun']);
        $stmt->bindIntValue('prototypeAmount', $requestData['amount']);
        $stmt->bindDecValue('prototypeRate', $requestData['rate']);
        $stmt->bindStrValue('prototypeFileName', $requestData['fileName']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }
    //endregion

    //region previewメソッドでの利用を想定したサンプルメソッド
    /**
     * [SVJ_納品明細書_通常伝票]作成処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * サンプルなのでべたべたに固定値。
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForPdf(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書_通常伝票]
([SESSIONID]
,[作成日時]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[消費税]
,[合計金額]
,[伝票金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[摘要文言]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
)
 VALUES
(:sessionId
,:createDateTime
,0
,''
,0
,0
,''
,0
,''
,0
,''
,0
,0
,0
,''
,0
,''
,''
,''
,''
,0
,''
,''
,''
,''
,''
,0
,0
,''
,''
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,1
,''
,''
,''
,0
,0
,''
,0
,''
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', substr($this->getAspitID(), 0, 20));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * ワーク存在チェックと帳票用SQL取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return string 帳票用SQL（※データなし時は空文字・※帳票用SQLはアドホッククエリ）
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkAndGetPdfSql(string $createDateTime): string
    {
        $sessionId = substr($this->getAspitID(), 0, 20);
        //SQL構築
        $sql = <<<SQL
SELECT
 [SVJ_納品明細書_通常伝票].*
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業CD] ELSE ISNULL([FCｵｰﾅｰ企業CD],[企業CD]) END)
 ELSE [企業CD]
 END AS 表示企業CD
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業名] ELSE ISNULL([FCｵｰﾅｰ企業名],[企業名]) END)
 ELSE [企業名]
 END AS 表示企業名
 FROM [SVJ_納品明細書_通常伝票] WITH(NOLOCK)
 WHERE [SESSIONID] = $sessionId
 AND [作成日時] = $createDateTime
 AND [選択ﾌﾗｸﾞ] = 1
 ORDER BY
 [企業CD]
,[伝票番号]
,[納品日]
,[行番号]
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        if ($stmt->selectExistData()) {
            return $sql;
        } else {
            throw new AspitNoRecordException();
        }
    }
    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->deletePreviewLogAndCriteria($shoriId);
    }

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array [出力形式(ページ番号), 出力形式(出力日付), 出力形式(出力時間)]
     * @throws AspitDatabaseException
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $result = $dao->selectData($this->getAspitSession()->workComCode(), $this->getAspitSession()->logonUserId(), $this->programId);
        return [$result['formatPage'], $result['formatDate'], $result['formatTime']];
    }
    //endregion

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewStatus($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }
    //endregion

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region uploadFileメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFileName, string $targetFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_アップロードログF]
([実行日時]
,[ProgramId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
,[ファイル名]
,[処理対象ファイルパス]
)
VALUES
(replace(CONVERT(varchar, getdate(), 121), '-', '/')
,:programId
,:logonUserId
,:logonUserType
,:kigyoCode
,:tenpoCode
,CONVERT(varchar(200), :targetFileName)
,:targetFilePath
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region waitUploadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_アップロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_アップロードログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_アップロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[エラー件数]
,[ファイル名]
,[処理対象ファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
 AND ログ.[ログオン利用者区分] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_プレビューログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[バックアップファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名'];
        $filePath = $fileInfo['バックアップファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
    }
    //endregion

    //region M_FDB商品関連の削除メソッド
    /**
     * M_FDB商品関連の削除
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function delete(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_FDB商品関連]
 WHERE [業者食材CD] = :shiiresakiShokuzaiCode
 AND [業者CD] = :gyoshaCode
 AND [企業CD] = :kigyoCode
 AND [FDBFLG] = :fdbFlg
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
        $stmt->bindStrValue('gyoshaCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindStrValue('fdbFlg', $requestData['fdbFlg']);
        //SQL実行
        $stmt->executeSql();
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertFmp080WorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteFmp080WorkTable($createDateTime);

        //INSERT実行
        return $this->insertFmp080WorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFmp080WorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品情報出力条件]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertFmp080WorkByCriteria(string $createDateTime, array $criteria): int
    {
        //[WM_FDB商品情報出力条件]の登録

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品情報出力条件]
([AspitID]
,[作成日時]
,[企業CD]
,[業者食材CDFROM]
,[業者食材CDTO]
,[業者食材名称]
,[仕入先CD]
,[大分類CD]
,[企業食材CDFROM]
,[企業食材CDTO]
,[企業食材名称]
,[商品関連付]
,[自社登録商品]
,[取扱終了食材]
,[ﾒｰｶｰ名]
,[ﾒｰｶｰｺｰﾄﾞFROM]
,[ﾒｰｶｰｺｰﾄﾞTO]
,[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞFROM]
,[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞTO]
,[共通商品ｺｰﾄﾞFROM]
,[共通商品ｺｰﾄﾞTO]
,[商品名称]
,[商品名称条件]
,[規格]
,[規格条件]
,[ｱﾚﾙｹﾞﾝ情報]
,[ｱﾚﾙｹﾞﾝｺﾝﾀﾐ]
,[原産国ｺｰﾄﾞ]
,[原産国_曖昧]
,[原産国条件]
,[原材料]
,[原材料条件]
,[原材料原産地]
,[原材料原産地条件]
,[主原料の遺伝子組換]
,[最終更新日付]
,[必須項目_全て]
,[必須項目_一部]
,[必須項目_取引先]
,[店舗区分]
,[参照対象]
,[取扱食材基準日]
,[商品情報登録元_企業]
,[商品情報登録元_仕入先]
,[商品情報登録元_ﾒｰｶｰ]
,[仕入実績期間区分]
,[仕入実績期間From]
,[仕入実績期間To]
,[最終更新日付From]
,[最終更新日付To]
,[最終確認日付From]
,[最終確認日付To]
,[栄養成分区分]
,[表示用栄養成分]
,[食材名称区分]
,[食材ｺｰﾄﾞ検索区分]
,[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ検索区分]
,[共通商品ｺｰﾄﾞ検索区分]
,[自社管理食材CDFROM]
,[自社管理食材CDTO]
,[食材ｺｰﾄﾞ種別区分]
)
VALUES
(:aspitId
,:createDateTime
,:kigyoCode
,''
,''
,''
,:shiiresakiCode
,NULL
,''
,''
,''
,NULL
,NULL
,NULL
,:makerName
,:makerCode01
,:makerCode02
,:makerPrivateCode01
,:makerPrivateCode02
,:janCode01
,:janCode02
,:shohinName
,2
,''
,NULL
,''
,NULL
,'0'
,''
,0
,''
,NULL
,''
,NULL
,NULL
,''
,NULL
,NULL
,NULL
,NULL
,0
,''
,NULL
,NULL
,NULL
,NULL
,''
,''
,:lastUpdateDate
,''
,''
,''
,NULL
,NULL
,NULL
,NULL
,1
,1
,''
,''
,NULL
)

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //利用者区分
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //仕入先CD
            $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('kigyoCode', 0);
        } else {
            //企業CD
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('shiiresakiCode', 0);
        }

        //ﾒｰｶｰ名
        $stmt->bindStrValue('makerName', $criteria['makerName']);

        //ﾒｰｶｰｺｰﾄﾞ
        $stmt->bindStrValue('makerCode01', $criteria['makerCode']);
        $stmt->bindStrValue('makerCode02', $criteria['makerCode']);


        //ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ
        $stmt->bindStrValue('makerPrivateCode01', $criteria['makerPrivateCode']);
        $stmt->bindStrValue('makerPrivateCode02', $criteria['makerPrivateCode']);

        //共通商品ｺｰﾄﾞ
        $stmt->bindStrValue('janCode01', $criteria['janCode']);
        $stmt->bindStrValue('janCode02', $criteria['janCode']);

        //商品名称
        $stmt->bindStrValue('shohinName', $criteria['shohinName']);
        //最終更新日付
        $stmt->bindStrValue('lastUpdateDate', $criteria['updateDate_loadLayerShohinInfoSelect']);

        //登録処理
        $stmt->executeSql();

        $sql = <<<SQL
INSERT INTO [WM_FDB商品情報出力条件_ﾒｰｶｰ]
([AspitID]
,[作成日時]
,[ﾒｰｶｰ名]
)
VALUES
(:aspitId
,:createDateTime
,:makerName
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //ﾒｰｶｰ名
        $stmt->bindStrValue('makerName', $criteria['makerName']);

        return $stmt->executeSql();
    }


    /**
     * [L_商品情報検索実行ﾛｸﾞF]の更新処理
     *
     * @param string $createDateTime 作成日時
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSearchLog(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_商品情報検索実行ﾛｸﾞF] (
    [AspitID]
  , [作成日時]
  , [処理ｽﾃｰﾀｽ]
  , [利用者区分]
  , [企業CD]
  , [店舗CD]
  , [ﾕｰｻﾞID]
)
VALUES (
  :aspitId
, :createDateTime
, 0
, :workUserType
, :kigyoCode
, :tenpoCode
, :logonUserId
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->logonBrcCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //INSERT実行
        $stmt->executeSql();

        //挿入された最後のID値を返す(@@IDENTIFY)
        return $this->conn->lastInsertId();
    }


    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WM_FDB商品情報].[作成日時]
     * @param array  $requestData    明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFmp080WorkConfirmDate(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報]
SET
    [最新確認日付更新ﾌﾗｸﾞ] = TMP.[最新確認日付更新ﾌﾗｸﾞ]
FROM
    (
        SELECT
              [作成日時]
            , [AspitID]
            , [行番号]
            , CASE WHEN [行番号] IN (1,2) THEN 1 ELSE 0 END AS [最新確認日付更新ﾌﾗｸﾞ]
        FROM
            [WM_FDB商品情報]
        WHERE
            [WM_FDB商品情報].[作成日時] = :createDateTime
            AND [WM_FDB商品情報].[AspitID] = :aspitId
            AND [行番号] BETWEEN :firstRowNumber AND :lastRowNumber
    ) AS TMP
WHERE
    TMP.[作成日時] = [WM_FDB商品情報].[作成日時]
    AND TMP.[AspitID] = [WM_FDB商品情報].[AspitID]
    AND TMP.[行番号] = [WM_FDB商品情報].[行番号]
SQL;

        if ($requestData['checkConfirm']) {
            $rowNumberList = implode(',', $requestData['checkConfirm']);
        } else {
            $rowNumberList = '0';
        }

        $sql = str_replace('(1,2)', '( ' . $rowNumberList . ' )', $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('firstRowNumber', $requestData['firstRowNumber']);
        $stmt->bindIntValue('lastRowNumber', $requestData['lastRowNumber']);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 表示明細以外にチェック済みの行が無いかを確認する。
     *
     * @param string $createDateTime [WM_FDB商品情報].[作成日時]
     * @param array  $requestData    明細データ
     * @return boolean バッチのステータス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistCheckedRecord(string $createDateTime, array $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    *
FROM
    [WM_FDB商品情報] WITH (NOLOCK)
WHERE
    [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
    AND [行番号] NOT BETWEEN :firstRowNumber AND :lastRowNumber
    AND [最新確認日付更新ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('firstRowNumber', $requestData['firstRowNumber']);
        $stmt->bindIntValue('lastRowNumber', $requestData['lastRowNumber']);

        try {
            return $stmt->selectExistData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 検索実行時のバッチのステータスの確認

    /**
     * 検索実行時のバッチのステータスを確認する。
     *
     * @return string バッチのステータス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchStatus($createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [処理ｽﾃｰﾀｽ]
FROM
    [L_商品情報検索実行ﾛｸﾞF] WITH (NOLOCK)
WHERE
    [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region [WM_FDB商品情報]取得メソッド
    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: 並び替えを動的に変更する場合、このメソッドに引数を増やして対応することを想定
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFmp080WorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WM_FDB商品情報].[作成日時]
,[WM_FDB商品情報].[AspitID]
,[WM_FDB商品情報].[業者食材CD]
,[WM_FDB商品情報].[企業CD]
,[WM_FDB商品情報].[メーカーコード]
,[WM_FDB商品情報].[メーカープライベートコード]
,[WM_FDB商品情報].[共通商品コード]
,[WM_FDB商品情報].[FDBFLG]
,[WM_FDB商品情報].[業者食材名称]
,[WM_FDB商品情報].[業者CD]

,ROW_NUMBER() OVER (ORDER BY [WM_FDB商品情報].[メーカーコード] DESC,[WM_FDB商品情報].[メーカープライベートコード],[WM_FDB商品情報].[共通商品コード],[WM_FDB商品情報].[FDBFLG],[WM_FDB商品情報].[業者食材CD],[WM_FDB商品情報].[業者食材名称],[WM_FDB商品情報].[業者CD]) AS 行番号
 FROM [WM_FDB商品情報]
 WHERE [WM_FDB商品情報].[作成日時] = :createDateTime
 AND [WM_FDB商品情報].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_FDB商品情報].[作成日時]
 AND TMP.[AspitID] = [WM_FDB商品情報].[AspitID]
 AND TMP.[業者食材CD] = [WM_FDB商品情報].[業者食材CD]
 AND TMP.[企業CD] = [WM_FDB商品情報].[企業CD]
 AND TMP.[メーカーコード] = [WM_FDB商品情報].[メーカーコード]
 AND TMP.[メーカープライベートコード] = [WM_FDB商品情報].[メーカープライベートコード]
 AND TMP.[共通商品コード] = [WM_FDB商品情報].[共通商品コード]
 AND TMP.[FDBFLG] = [WM_FDB商品情報].[FDBFLG]
 AND TMP.[業者食材名称] = [WM_FDB商品情報].[業者食材名称]
 AND TMP.[業者食材名称] = [WM_FDB商品情報].[業者食材名称]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getShohinInfo(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_FDB商品情報] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[WM_FDB商品情報].[メーカーコード]
,[WM_FDB商品情報].[メーカープライベートコード]
,[WM_FDB商品情報].[共通商品コード]
,[WM_FDB商品情報].[行番号]
,[WM_FDB商品情報].[FDBFLG]
,[WM_FDB商品情報].[メーカー名]
,[WM_FDB商品情報].[商品名]
 FROM [WM_FDB商品情報] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());

        //複数項目取得
        $data = $stmt->selectArrayData();

        $pagingData->data = $data;

        return $pagingData;
    }

    //endregion

    //region 関連付け更新メソッド
    /**
     * 関連付け存在チェック。
     *
     * @param array  $requestData 画面からのリクエストデータ
     * @param string $itfCode     IFTｺｰﾄﾞ
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShohinRelation(array $requestData, string $itfCode): bool
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 *
 FROM [M_FDB商品関連] WITH(NOLOCK)
 WHERE [業者CD] = :shiiresakiCode
 AND [企業CD] = 0
 AND [業者食材CD] = :shiiresakiShokuzaiCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :janCode
 AND [ITFコード] = :itfCode
 AND [FDBFLG] = :fdbFlg
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('janCode', $requestData['janCode']);
        $stmt->bindStrValue('itfCode', $itfCode);
        $stmt->bindStrValue('fdbFlg', $requestData['fdbFlg']);
        return $stmt->selectExistData();
    }


    /**
     * [M_FDB商品関連]のレコード削除処理。
     *
     * @param array  $requestData 画面からのリクエストデータ
     * @param string $kigyoCode   企業CD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteShohinRelation(array $requestData, string $kigyoCode): int
    {
        //SQL構築
        $sql = <<<SQL
    DELETE FROM [M_FDB商品関連]
    WHERE [業者CD] = :shiiresakiCode
    AND [企業CD] = :kigyoCode
    AND [業者食材CD] = :shiiresakiShokuzaiCode
SQL;

        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $aspitSession->workComCode());
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);

        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_FDB商品関連]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $kigyoCode      企業CD
     * @param string $itfCode        IFTｺｰﾄﾞ
     * @param string $updateDateTime 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShohinRelation(array $requestData, string $kigyoCode, string $itfCode, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB商品関連]
([業者CD]
,[企業CD]
,[業者食材CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ITFコード]
,[FDBFLG]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:shiiresakiCode
,:kigyoCode
,:shiiresakiShokuzaiCode
,:makerCode
,:makerPrivateCode
,:janCode
,:itfCode
,:fdbFlg
,:logonUserId
,:updateDateTime
);
SQL;

        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $aspitSession->workComCode());
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('janCode', $requestData['janCode']);
        $stmt->bindStrValue('itfCode', $itfCode);
        $stmt->bindStrValue('fdbFlg', $requestData['fdbFlg']);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }


    //endregion

}
