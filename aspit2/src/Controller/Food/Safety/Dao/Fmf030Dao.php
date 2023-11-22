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
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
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

    //region indexで利用するメソッド

    /**
     * 食の安心機能使用区分の取得処理。
     *
     * @return string 食の安心機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     */
    public
    function selectFDBKubun(): string
    {
        //SQL構築
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::SHIIRE:
                $sql = <<<SHIIRE
SELECT [M_仕入先].[FDB使用区分]
 FROM [M_仕入先] WITH(NOLOCK)
 WHERE [M_仕入先].[仕入先CD] = :workComCode
SHIIRE;
                break;
            case UserType::HONBU:
                $sql = <<<HONBU
SELECT [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分]
FROM [M_企業修正] WITH(NOLOCK)
WHERE [M_企業修正].[企業CD] = :workComCode
HONBU;
                break;
            default:
                //サポート無し
                throw new AspitUnexpectedException();
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 仕入先リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiDao($this->info);
        return $dao->selectExistList($criteria);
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

    //region [WM_FDB商品業者食材情報]操作関連メソッド
    /**
     * [WM_FDB商品業者食材情報]登録処理。
     *
     * @param string $createDateTime [WM_FDB商品業者食材情報].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param array  $reSearchList   再検索リスト
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria, array $reSearchList): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        if ($criteria['shokuzaiKbn'] === "1") {
            //自社管理食材
            $rowCount = $this->insertInHouseShokuzaiWork($createDateTime, $criteria, $reSearchList);
        } else {
            $rowCount = $this->insertShiiresakiWorkByCriteria($createDateTime, $criteria, $reSearchList);
        }
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_FDB商品業者食材情報].[作成日時]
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
     * @param string $createDateTime [WM_FDB商品業者食材情報].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param array  $reSearchList   再検索リスト
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShiiresakiWorkByCriteria(string $createDateTime, array $criteria, array $reSearchList): int
    {
        $parameterInfoList = new ParameterInfoList();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品業者食材情報]
 ([AspitID]
 , [作成日時]
 , [業者食材CD]
 , [業者食材名称]
 , [業者CD]
 , [業者名称]
 , [規格]
 , [企業CD]
 , [企業名称]
 , [メーカーコード]
 , [メーカープライベートコード]
 , [共通商品コード]
 , [FDBFLG]
 , [FDB商品名称]
 , [選択ﾌﾗｸﾞ]
 , [関連依頼]
 , [全企業メーカーコード]
 , [全企業メーカープライベートコード]
 , [全企業共通商品コード]
 , [全企業FDBFLG]
 , [全企業選択ﾌﾗｸﾞ]
 , [新規ﾌﾗｸﾞ]
 , [KeyCD]
 , [業者企業食材JANCD]
 , [行番号]
 )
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
 , [M_FDB商品情報_商品基本他].[商品名・長] AS FDB商品名称
 , 0 AS 選択ﾌﾗｸﾞ
 , CASE WHEN [FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ] IS NULL THEN 0 ELSE 1 END AS 関連依頼
 , [全企業FDB商品関連].[メーカーコード]
 , [全企業FDB商品関連].[メーカープライベートコード]
 , [全企業FDB商品関連].[共通商品コード]
 , CASE WHEN [FDB商品情報].[業者CD] = 0 THEN 1 ELSE 0 END
 , CASE WHEN [同一業者食材CD].[業者食材CD] IS NULL THEN '0' ELSE '9' END
 , 0 AS 新規ﾌﾗｸﾞ
 , 0 AS KeyCD
 , [M_業者企業食材].[JANCD]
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
        // 自動関連付け失敗食材 再検索リスト
        //--------------------
        $shokuzaiCodeParameterList = [];
        $kigyoCodeParameterList = [];
        if (count($reSearchList) > 0) {
            foreach ($reSearchList as $i => $value) {
                $number = str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT);
                $shokuzaiCodeParameterList[] = ":reSearchShokuzaiCode_" . $number;
                $parameterInfoList->addStrValue('reSearchShokuzaiCode_' . $number, $value['shokuzaiCode']);
                if ($value['kigyoCode'] !== '0') {
                    $kigyoCodeParameterList[] = ":reSearchKigyoCode_" . $number;
                    $parameterInfoList->addStrValue('reSearchKigyoCode_' . $number, $value['kigyoCode']);
                }
            }
            $sql .= " AND [M_業者企業食材].[業者食材CD] IN (" . implode(",", $shokuzaiCodeParameterList) . ")";
            if (count($kigyoCodeParameterList) > 0) {
                $sql .= " AND [M_業者企業食材].[企業CD] IN (" . implode(",", $kigyoCodeParameterList) . ")";
            }
        }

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
        $shokuzaiCodeList = [];
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] = :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                }
                if ($shokuzaiCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                        $parameter = 'shokuzaiCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $shokuzaiCodeList[$idx]);
                    }
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] LIKE :shokuzaiCodeLike';
                    //TODO: 前方一致検索では formatToForwardMatch() を使うこと
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $parameterInfoList->addStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] >= :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] <= :shokuzaiCodeTo';
                    $parameterInfoList->addStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 業者食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shokuzaiName']))));
            $tmpList = [];
            foreach ($shokuzaiNameList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([M_業者企業食材].[企業食材名称] like :shokuzaiName_$suffix)";
                    $shokuzaiNameLike = $this->formatToFuzzySearch($value);
                    $parameterInfoList->addStrValue('shokuzaiName_' . $suffix, $shokuzaiNameLike);
                }
            }
            if ($tmpList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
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
 , ''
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
     * 検索条件指定によるワークテーブル登録処理(自社管理食材)。
     *
     * @param string $createDateTime [WM_FDB商品業者食材情報].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param array  $reSearchList   再検索リスト
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertInHouseShokuzaiWork(string $createDateTime, array $criteria, array $reSearchList): int
    {
        $parameterInfoList = new ParameterInfoList();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品業者食材情報]
 ([AspitID]
 , [作成日時]
 , [業者食材CD]
 , [業者食材名称]
 , [業者CD]
 , [業者名称]
 , [規格]
 , [企業CD]
 , [企業名称]
 , [メーカーコード]
 , [メーカープライベートコード]
 , [共通商品コード]
 , [FDBFLG]
 , [FDB商品名称]
 , [選択ﾌﾗｸﾞ]
 , [関連依頼]
 , [全企業メーカーコード]
 , [全企業メーカープライベートコード]
 , [全企業共通商品コード]
 , [全企業FDBFLG]
 , [全企業選択ﾌﾗｸﾞ]
 , [新規ﾌﾗｸﾞ]
 , [KeyCD]
 , [業者企業食材JANCD]
 , [行番号]
 )
 SELECT
 :aspitId01
 , :createDateTime01
 , [M_仕入先自社管理食材].[自社管理食材CD]
 , [M_仕入先自社管理食材].[食材名称]
 , :loginKigyoCode01
 , :loginKigyoName01
 , [M_仕入先自社管理食材].[規格]
 , 0 AS 企業CD
 , '' AS 企業名称
 , [M_FDB商品関連_仕入先自社管理食材].[メーカーコード]
 , [M_FDB商品関連_仕入先自社管理食材].[メーカープライベートコード]
 , [M_FDB商品関連_仕入先自社管理食材].[共通商品コード]
 , CASE WHEN [M_FDB商品情報_商品基本他].[業者CD] = 0 THEN 1 ELSE 0 END
 , [M_FDB商品情報_商品基本他].[商品名・長] AS FDB商品名称
 , 0 AS 選択ﾌﾗｸﾞ
 , 0 AS 関連依頼
 , [M_FDB商品関連_仕入先自社管理食材].[メーカーコード]
 , [M_FDB商品関連_仕入先自社管理食材].[メーカープライベートコード]
 , [M_FDB商品関連_仕入先自社管理食材].[共通商品コード]
 , CASE WHEN [M_FDB商品情報_商品基本他].[業者CD] = 0 THEN 1 ELSE 0 END
 , 0 AS 全企業選択ﾌﾗｸﾞ
 , 0 AS 新規ﾌﾗｸﾞ
 , 0 AS KeyCD
 , [M_仕入先自社管理食材].[JANCD]
 , NULL
 FROM
 [M_仕入先自社管理食材] WITH(NOLOCK)

 LEFT JOIN [M_FDB商品関連_仕入先自社管理食材] WITH(NOLOCK)
 ON [M_仕入先自社管理食材].[仕入先CD] = [M_FDB商品関連_仕入先自社管理食材].[仕入先CD]
 AND [M_仕入先自社管理食材].[自社管理食材CD] = [M_FDB商品関連_仕入先自社管理食材].[自社管理食材CD]
 LEFT JOIN [M_FDB商品情報_商品基本他] WITH(NOLOCK)
 ON [M_FDB商品情報_商品基本他].[業者CD] = (
 CASE
 WHEN [M_FDB商品関連_仕入先自社管理食材].[FDBFLG] = 1
 THEN 0
 ELSE [M_FDB商品関連_仕入先自社管理食材].[仕入先CD]
 END
 )
 AND [M_FDB商品関連_仕入先自社管理食材].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDB商品関連_仕入先自社管理食材].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDB商品関連_仕入先自社管理食材].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
 WHERE
 [M_仕入先自社管理食材].[仕入先CD] = :loginKigyoCode02
SQL;
        //--------------------
        // 自動関連付け失敗食材 再検索リスト
        //--------------------
        $shokuzaiCodeParameterList = [];
        if (count($reSearchList) > 0) {
            foreach ($reSearchList as $i => $value) {
                $number = str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT);
                $shokuzaiCodeParameterList[] = ":reSearchShokuzaiCode_" . $number;
                $parameterInfoList->addStrValue('reSearchShokuzaiCode_' . $number, $value['shokuzaiCode']);
            }
            $sql .= " AND [M_仕入先自社管理食材].[自社管理食材CD] IN (" . implode(",", $shokuzaiCodeParameterList) . ")";
        }

        //--------------------
        // 自社管理食材CD
        //--------------------
        $shokuzaiCodeList = [];
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] = :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                }
                if ($shokuzaiCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                        $parameter = 'shokuzaiCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $shokuzaiCodeList[$idx]);
                    }
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] LIKE :shokuzaiCodeLike';
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $parameterInfoList->addStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] >= :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] <= :shokuzaiCodeTo';
                    $parameterInfoList->addStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shokuzaiName']))));
            $tmpList = [];
            foreach ($shokuzaiNameList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([M_仕入先自社管理食材].[食材名称] like :shokuzaiName_$suffix)";
                    $shokuzaiNameLike = $this->formatToFuzzySearch($value);
                    $parameterInfoList->addStrValue('shokuzaiName_' . $suffix, $shokuzaiNameLike);
                }
            }
            if ($tmpList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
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
            $sql .= ' AND [M_仕入先自社管理食材].[更新日付] >= :updateDate01';
            $parameterInfoList->addStrValue('updateDate01', $criteria['updateDate']);
        }

        //--------------------
        // FDB関連商品有無
        //--------------------
        switch ($criteria['shohinUmu']) {
            case 1:
                $sql .= " AND ([M_FDB商品関連_仕入先自社管理食材].[自社管理食材CD] IS NULL)";
                break;
            case 2:
                $sql .= " AND ([M_FDB商品関連_仕入先自社管理食材].[自社管理食材CD] IS NOT NULL)";
                break;
        }

        $sql .= ' ORDER BY [自社管理食材CD]';

        $parameterInfoList->addStrValue('createDateTime01', $createDateTime);
        $parameterInfoList->addStrValue('aspitId01', $this->getAspitID());
        $parameterInfoList->addStrValue('loginKigyoCode01', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoCode02', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoName01', $this->getAspitSession()->workComName());

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WM_FDB商品業者食材情報].[作成日時]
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
     * [WM_FDB商品業者食材情報]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_FDB商品業者食材情報].[作成日時]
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
,[WM_FDB商品業者食材情報].[業者企業食材JANCD]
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
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region [WM_FDB商品企業食材情報]操作関連メソッド
    /**
     * [WM_FDB商品業者食材情報]登録処理。
     *
     * @param string $createDateTime [WM_FDB商品企業食材情報].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param array  $reSearchList   再検索リスト
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertKigyoWorkTable(string $createDateTime, array $criteria, array $reSearchList): int
    {
        //事前削除
        $this->deleteKigyoWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertKigyoWorkByCriteria($createDateTime, $criteria, $reSearchList);
        //行番号の更新
        $this->updateKigyoWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_FDB商品企業食材情報].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteKigyoWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品企業食材情報]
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
     * 検索条件指定によるワークテーブル登録処理(企業本部ログイン)。
     *
     * @param string $createDateTime [WM_FDB商品企業食材情報].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param array  $reSearchList   再検索リスト
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertKigyoWorkByCriteria(string $createDateTime, array $criteria, array $reSearchList): int
    {
        $parameterInfoList = new ParameterInfoList();
        //SQL構築
        $sql = <<<SQL
 INSERT
 INTO [WM_FDB商品企業食材情報] (
 [AspitID]
 , [作成日時]
 , [企業CD]
 , [企業食材CD]
 , [企業食材名称]
 , [企業食材規格]
 , [業者CD]
 , [業者名称]
 , [業者食材CD]
 , [業者食材名称]
 , [業者食材規格]
 , [メーカーコード]
 , [メーカープライベートコード]
 , [共通商品コード]
 , [FDBFLG]
 , [FDB商品名称]
 , [選択ﾌﾗｸﾞ]
 , [企業関連ﾌﾗｸﾞ]
 , [業者企業食材JANCD]
 , [行番号]
 )
 SELECT
 :aspitId01 AS AspitID
 , :createDateTime01 AS 作成日時
 , :loginKigyoCode01 AS 企業CD
 , [M_業者企業食材].[企業食材CD]
 , [M_業者企業食材].[企業食材名称]
 , [M_業者企業食材].[規格] AS 企業食材規格
 , [M_業者企業食材].[業者CD]
 , [M_仕入先].[仕入先略称] AS 業者名称
 , [M_業者企業食材].[業者食材CD]
 , [M_業者企業食材].[業者食材名称]
 , [M_業者企業食材].[規格] AS 業者食材規格
 , ISNULL([M_関連].[メーカーコード], '') AS メーカーコード
 , ISNULL([M_関連].[メーカープライベートコード], '') AS メーカープライベートコード
 , ISNULL([M_関連].[共通商品コード], '') AS 共通商品コード
 , ISNULL([M_関連].[FDBFLG], 0) AS FDBFLG
 , ISNULL([M_関連].[商品名・長], '') AS FDB商品名称
 , 0 AS 選択ﾌﾗｸﾞ
 , ISNULL(M_関連.企業関連ﾌﾗｸﾞ, 0) AS 企業関連ﾌﾗｸﾞ
 , [M_業者企業食材].[JANCD]
 , NULL
 FROM
 [M_業者企業食材]
 INNER JOIN [M_企業選択]
 ON [M_業者企業食材].[業者CD] = [M_企業選択].[仕入先CD]
 AND [M_業者企業食材].[企業CD] = [M_企業選択].[企業CD]
 LEFT JOIN [M_仕入先]
 ON [M_業者企業食材].[業者CD] = [M_仕入先].[仕入先CD]
 LEFT JOIN (
 SELECT
 ISNULL([WK_関連_企業].[業者CD], [WK_関連].[業者CD]) AS 業者CD
 , ISNULL([WK_関連_企業].[企業CD], [WK_関連].[企業CD]) AS 企業CD
 , ISNULL([WK_関連_企業].[業者食材CD], [WK_関連].[業者食材CD]) AS 業者食材CD
 , ISNULL([WK_関連_企業].[メーカーコード], [WK_関連].[メーカーコード]) AS メーカーコード
 , ISNULL(
 [WK_関連_企業].[メーカープライベートコード]
 , [WK_関連].[メーカープライベートコード]
 ) AS メーカープライベートコード
 , ISNULL([WK_関連_企業].[共通商品コード], [WK_関連].[共通商品コード]) AS [共通商品コード]
 , ISNULL([WK_関連_企業].[ITFコード], [WK_関連].[ITFコード]) AS [ITFコード]
 , ISNULL([WK_関連_企業].[FDBFLG], [WK_関連].[FDBFLG]) AS [FDBFLG]
 , ISNULL([WK_関連_企業].[商品情報有無], [WK_関連].[商品情報有無]) AS [商品情報有無]
 , ISNULL([WK_関連_企業].[商品名・長], [WK_関連].[商品名・長]) AS [商品名・長]
 , 1 AS 企業関連ﾌﾗｸﾞ
 FROM
 (
 SELECT
 [M_FDB商品関連].*
 , 1 AS [商品情報有無]
 , ISNULL([M_FDB商品情報_商品基本他].[商品名・長], '') AS [商品名・長]
 FROM
 [M_FDB商品関連]
 INNER JOIN (
 SELECT
 MAX([企業CD]) AS 企業CD
 , [業者CD]
 , [業者食材CD]
 FROM
 [M_FDB商品関連]
 WHERE
 ([企業CD] = :loginKigyoCode02 OR [企業CD] = 0)
 GROUP BY
 [業者CD]
 , 業者食材CD
 ) [WK_TBL]
 ON [M_FDB商品関連].[企業CD] = [WK_TBL].[企業CD]
 AND [M_FDB商品関連].[業者CD] = [WK_TBL].[業者CD]
 AND [M_FDB商品関連].[業者食材CD] = [WK_TBL].[業者食材CD]
 INNER JOIN [M_FDB商品情報_商品基本他]
 ON [M_FDB商品関連].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDB商品関連].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDB商品関連].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
 AND [M_FDB商品情報_商品基本他].[業者CD] = (
 SELECT
 CASE
 WHEN [M_FDB商品関連].[FDBFLG] = 1
     THEN 0
 ELSE [M_FDB商品関連].[業者CD]
 END
 )
 LEFT JOIN [M_FDBASPIT使用期間] WITH (NOLOCK) --ASPIT使用期間考慮
 ON [M_FDB商品情報_商品基本他].[業者CD] = [M_FDBASPIT使用期間].[業者CD]
 AND [M_FDB商品情報_商品基本他].[メーカーコード] = [M_FDBASPIT使用期間].[メーカーコード]
 AND [M_FDB商品情報_商品基本他].[メーカープライベートコード] = [M_FDBASPIT使用期間].[メーカープライベートコード]
 AND [M_FDB商品情報_商品基本他].[共通商品コード] = [M_FDBASPIT使用期間].[共通商品コード]
 WHERE
 (
 [M_FDB商品関連].[企業CD] = :loginKigyoCode03
 OR [M_FDB商品関連].[企業CD] = 0
 )
 AND CASE
 WHEN ISNULL([M_FDBASPIT使用期間].[ASPIT使用開始日], '') = ''
 THEN '0000/00/00'
 ELSE [M_FDBASPIT使用期間].[ASPIT使用開始日]
 END <= :createDateTime02
 AND CASE
 WHEN ISNULL([M_FDBASPIT使用期間].[ASPIT使用終了日], '') = ''
 THEN '9999/99/99'
 ELSE [M_FDBASPIT使用期間].[ASPIT使用終了日]
 END >= :endDateTime
 ) [WK_関連]
 FULL OUTER JOIN (
 SELECT
 [M_FDB商品関連_企業].*
 , CASE
 WHEN [M_FDB商品情報_商品基本他].[業者CD] IS NOT NULL
 OR [M_FDB商品情報_商品基本他_企業].[企業CD] IS NOT NULL
 THEN 1
 ELSE 0
 END AS [商品情報有無]
 , ISNULL(
 [M_FDB商品情報_商品基本他_企業].[商品名・長]
 , ISNULL([M_FDB商品情報_商品基本他].[商品名・長], '')
 ) AS [商品名・長]
 FROM
 [M_FDB商品関連_企業]
 INNER JOIN (
 SELECT
 MAX([企業CD]) AS 企業CD
 , [業者CD]
 , [業者食材CD]
 FROM
 [M_FDB商品関連_企業]
 WHERE
 ([企業CD] = :loginKigyoCode04 OR [企業CD] = 0)
 GROUP BY
 [業者CD]
 , [業者食材CD]
 ) [WK_TBL]
 ON [M_FDB商品関連_企業].[企業CD] = [WK_TBL].[企業CD]
 AND [M_FDB商品関連_企業].[業者CD] = [WK_TBL].[業者CD]
 AND [M_FDB商品関連_企業].[業者食材CD] = [WK_TBL].[業者食材CD]
 LEFT JOIN [M_FDB商品情報_商品基本他]
 ON [M_FDB商品関連_企業].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDB商品関連_企業].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDB商品関連_企業].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
 AND [M_FDB商品情報_商品基本他].[業者CD] = (
 SELECT
 CASE
 WHEN [M_FDB商品関連_企業].[FDBFLG] = 1
     THEN 0
 ELSE [M_FDB商品関連_企業].[業者CD]
 END
 )
 LEFT JOIN [M_FDB商品情報_商品基本他_企業]
 ON [M_FDB商品関連_企業].[企業CD] = [M_FDB商品情報_商品基本他_企業].[企業CD]
 AND [M_FDB商品関連_企業].[メーカーコード] = [M_FDB商品情報_商品基本他_企業].[メーカーコード]
 AND [M_FDB商品関連_企業].[メーカープライベートコード] = [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード]
 AND [M_FDB商品関連_企業].[共通商品コード] = [M_FDB商品情報_商品基本他_企業].[共通商品コード]
 AND [M_FDB商品情報_商品基本他_企業].[企業CD] = (
 SELECT
 CASE
 WHEN [M_FDB商品関連_企業].[FDBFLG] = 1
     THEN 0
 ELSE [M_FDB商品関連_企業].[企業CD]
 END
 )
 LEFT JOIN [M_FDBASPIT使用期間_企業] [M_FDBASPIT使用期間] WITH (NOLOCK) --ASPIT使用期間考慮
 ON ISNULL([M_FDB商品情報_商品基本他_企業].企業CD, [M_FDB商品情報_商品基本他].[業者CD]) = [M_FDBASPIT使用期間].[企業CD]
 AND [M_FDB商品関連_企業].[メーカーコード] = [M_FDBASPIT使用期間].[メーカーコード]
 AND [M_FDB商品関連_企業].[メーカープライベートコード] = [M_FDBASPIT使用期間].[メーカープライベートコード]
 AND [M_FDB商品関連_企業].[共通商品コード] = [M_FDBASPIT使用期間].[共通商品コード]
 WHERE
 (
 [M_FDB商品関連_企業].[企業CD] = :loginKigyoCode05
 OR [M_FDB商品関連_企業].[企業CD] = 0
 )
 AND CASE
 WHEN ISNULL([M_FDBASPIT使用期間].[ASPIT使用開始日], '') = ''
 THEN '0000/00/00'
 ELSE [M_FDBASPIT使用期間].[ASPIT使用開始日]
 END <= :createDateTime03
 AND CASE
 WHEN ISNULL([M_FDBASPIT使用期間].[ASPIT使用終了日], '') = ''
 THEN '9999/99/99'
 ELSE [M_FDBASPIT使用期間].[ASPIT使用終了日]
 END >= :createDateTime04
 ) [WK_関連_企業]
 ON [WK_関連].[業者CD] = [WK_関連_企業].[業者CD]
 AND [WK_関連].[業者食材CD] = [WK_関連_企業].[業者食材CD]
 ) [M_関連]
 ON [M_業者企業食材].[業者食材CD] = [M_関連].[業者食材CD]
 AND [M_業者企業食材].[業者CD] = [M_関連].[業者CD]
 AND ([M_業者企業食材].[企業CD] = [M_関連].[企業CD] OR [M_関連].[企業CD] = 0)
 WHERE
 [M_業者企業食材].[企業CD] = :loginKigyoCode06
 AND [M_業者企業食材].[商品情報管理区分] = 0
 AND [M_業者企業食材].[企業反映日付] IS NOT NULL

SQL;
        //--------------------
        // 自動関連付け失敗食材 再検索リスト
        //--------------------
        $shokuzaiCodeParameterList = [];
        $kigyoCodeParameterList = [];
        if (count($reSearchList) > 0) {
            foreach ($reSearchList as $i => $value) {
                $number = str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT);
                $shokuzaiCodeParameterList[] = ":reSearchShokuzaiCode_" . $number;
                $parameterInfoList->addStrValue('reSearchShokuzaiCode_' . $number, $value['shokuzaiCode']);
                $kigyoCodeParameterList[] = ":reSearchKigyoCode_" . $number;
                $parameterInfoList->addStrValue('reSearchKigyoCode_' . $number, $value['kigyoCode']);
            }
            $sql .= " AND [M_業者企業食材].[業者食材CD] IN (" . implode(",", $shokuzaiCodeParameterList) . ")";
            if (count($kigyoCodeParameterList) > 0) {
                $sql .= " AND [M_業者企業食材].[業者CD] IN (" . implode(",", $kigyoCodeParameterList) . ")";
            }
        }

        //--------------------
        // 選択仕入先CD
        //--------------------
        $len = count($criteria['shiiresakiCode']);
        if ($criteria['shiiresakiCode'][0] !== "0") {
            for ($i = 0; $i < $len; $i++) {
                $parameterInfoList->addStrValue('shiiresakiCode' . $i . '_1', $criteria['shiiresakiCode'][$i]);
                if ($len === 1) {
                    $sql .= " AND [M_業者企業食材].[業者CD] = :shiiresakiCode" . $i . '_1';
                    break;
                }
                switch ($i) {
                    case 0:
                        $sql .= " AND ([M_業者企業食材].[業者CD] = :shiiresakiCode" . $i . '_1';
                        break;
                    case $len - 1:
                        $sql .= " OR [M_業者企業食材].[業者CD] = :shiiresakiCode" . $i . '_1' . ")";
                        break;
                    default:
                        $sql .= " OR [M_業者企業食材].[業者CD] = :shiiresakiCode" . $i . '_1';
                        break;
                }
            }
        }

        //--------------------
        // 企業食材CD
        //--------------------
        $shokuzaiCodeList = [];
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] = :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                }
                if ($shokuzaiCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                        $parameter = 'shokuzaiCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $shokuzaiCodeList[$idx]);
                    }
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] LIKE :shokuzaiCodeLike';
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $parameterInfoList->addStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] >= :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] <= :shokuzaiCodeTo';
                    $parameterInfoList->addStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 企業食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shokuzaiName']))));
            $tmpList = [];
            foreach ($shokuzaiNameList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([M_業者企業食材].[企業食材名称] like :shokuzaiName_$suffix)";
                    $shokuzaiNameLike = $this->formatToFuzzySearch($value);
                    $parameterInfoList->addStrValue('shokuzaiName_' . $suffix, $shokuzaiNameLike);
                }
            }
            if ($tmpList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //--------------------
        // 食材更新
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
                $sql .= " AND [M_関連].[業者食材CD] IS NULL";
                break;
            case 2:
                $sql .= " AND [M_関連].[業者食材CD] IS NOT NULL";
                break;
        }

        $sql .= ' ORDER BY [M_業者企業食材].[企業食材CD],[M_仕入先].[仕入先CD]';

        $formattedDate = date('Y/m/d', strtotime($createDateTime));
        $endDateTime = date('Y/m/d', strtotime($createDateTime . ' +1 year'));
        $parameterInfoList->addStrValue('createDateTime01', $createDateTime);
        $parameterInfoList->addStrValue('createDateTime02', $formattedDate);
        $parameterInfoList->addStrValue('createDateTime03', $formattedDate);
        $parameterInfoList->addStrValue('createDateTime04', $formattedDate);
        $parameterInfoList->addStrValue('endDateTime', $endDateTime);
        $parameterInfoList->addStrValue('aspitId01', $this->getAspitID());
        $parameterInfoList->addStrValue('loginKigyoCode01', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoCode02', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoCode03', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoCode04', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoCode05', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('loginKigyoCode06', $this->getAspitSession()->workComCode());

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WM_FDB商品業者食材情報].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateKigyoWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品企業食材情報] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WM_FDB商品企業食材情報].[作成日時]
,[WM_FDB商品企業食材情報].[AspitID]
,[WM_FDB商品企業食材情報].[業者食材CD]
,[WM_FDB商品企業食材情報].[企業CD]
,ROW_NUMBER() OVER (ORDER BY [WM_FDB商品企業食材情報].[業者食材CD],[WM_FDB商品企業食材情報].[業者食材名称],[WM_FDB商品企業食材情報].[企業CD]) AS 行番号
 FROM [WM_FDB商品企業食材情報]
 WHERE [WM_FDB商品企業食材情報].[作成日時] = :createDateTime
 AND [WM_FDB商品企業食材情報].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_FDB商品企業食材情報].[作成日時]
 AND TMP.[AspitID] = [WM_FDB商品企業食材情報].[AspitID]
 AND TMP.[業者食材CD] = [WM_FDB商品企業食材情報].[業者食材CD]
 AND TMP.[企業CD] = [WM_FDB商品企業食材情報].[企業CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WM_FDB商品企業食材情報]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_FDB商品企業食材情報].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchKigyoMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_FDB商品企業食材情報] WITH(NOLOCK)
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
 [WM_FDB商品企業食材情報].[企業CD]
,[WM_FDB商品企業食材情報].[企業食材CD]
,[WM_FDB商品企業食材情報].[企業食材名称]
,[WM_FDB商品企業食材情報].[業者CD]
,[WM_FDB商品企業食材情報].[業者名称]
,[WM_FDB商品企業食材情報].[業者食材CD]
,[WM_FDB商品企業食材情報].[業者食材名称]
,[WM_FDB商品企業食材情報].[メーカーコード]
,[WM_FDB商品企業食材情報].[メーカープライベートコード]
,[WM_FDB商品企業食材情報].[共通商品コード]
,[WM_FDB商品企業食材情報].[FDBFLG]
,[WM_FDB商品企業食材情報].[選択ﾌﾗｸﾞ]
,[WM_FDB商品企業食材情報].[企業関連ﾌﾗｸﾞ]
,[WM_FDB商品企業食材情報].[行番号]
 FROM [WM_FDB商品企業食材情報] WITH(NOLOCK)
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

    //region 関連付け依頼確認メソッド
    /**
     * [FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ]の更新
     *
     * @param string $kigyoCode      企業CD
     * @param string $shokuzaiCode   仕入先食材CD
     * @param string $shokuzaiName   仕入先食材名称
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateMailList(string $kigyoCode, string $shokuzaiCode, string $shokuzaiName, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [FD_ﾒｰﾙ送信ﾘｽﾄ] SET
 [送信ﾌﾗｸﾞ] = 2
,[新規ﾌﾗｸﾞ] = 0
,[確認ﾕｰｻﾞID] = :logonUserName
,[確認日時] = :updateDateTime
 WHERE [業者食材CD] = :shokuzaiCode
 AND [業者食材名称] = :shokuzaiName
 AND [業者CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [送信ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('logonUserName', $this->getAspitSession()->logonUserName());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('shokuzaiCode', $shokuzaiCode);
        $stmt->bindStrValue('shokuzaiName', $shokuzaiName);
        $stmt->bindStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        //SQL実行
        $stmt->executeSql();
    }
    //endregion

    //region 自動関連付けのメソッド
    /**
     * [WM_FDB商品情報]レコード取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WM_FDB商品情報].[作成日時]
     * @param string $janCode        JANCODE
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getShohinInfoAutoRelation(string $createDateTime, string $janCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [WM_FDB商品情報].[メーカーコード]
 , [WM_FDB商品情報].[メーカープライベートコード]
 , [WM_FDB商品情報].[共通商品コード]
 , [WM_FDB商品情報].[FDBFLG]
 , [WM_FDB商品情報].[メーカー名]
 , [WM_FDB商品情報].[商品名]
 ,  ISNULL(STRING_AGG([M_FDBITF情報].[ITFコード], ','),'0') AS ITFコード
 FROM
 [WM_FDB商品情報] WITH (NOLOCK)
 LEFT JOIN [M_FDBITF情報]
 ON [M_FDBITF情報].[業者CD] = [WM_FDB商品情報].[業者CD]
 AND [M_FDBITF情報].[メーカーコード] = [WM_FDB商品情報].[メーカーコード]
 AND [M_FDBITF情報].[メーカープライベートコード] = [WM_FDB商品情報].[メーカープライベートコード]
 AND [M_FDBITF情報].[共通商品コード] = [WM_FDB商品情報].[共通商品コード]
 WHERE
 [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [WM_FDB商品情報].[共通商品コード] = :janCode
 GROUP BY
 [WM_FDB商品情報].[メーカーコード]
 , [WM_FDB商品情報].[メーカープライベートコード]
 , [WM_FDB商品情報].[共通商品コード]
 , [WM_FDB商品情報].[FDBFLG]
 , [WM_FDB商品情報].[メーカー名]
 , [WM_FDB商品情報].[商品名]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('janCode', $janCode);

        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region 商品関連付けの削除メソッド
    /**
     * [M_FDB商品関連]の削除
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function delete(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_FDB商品関連]
 WHERE [業者食材CD] = :shokuzaiCode
 AND [業者CD] = :gyoshaCode
 AND [企業CD] = :kigyoCode
 AND [FDBFLG] = :fdbFlg
SQL;
        if ($requestData['shokuzaiKbn'] === "1") {
            $sql = str_replace('[M_FDB商品関連]', '[M_FDB商品関連_仕入先自社管理食材]', $sql);
            $sql = str_replace('[業者CD]', '[仕入先CD]', $sql);
            $sql = str_replace('[業者食材CD]', '[自社管理食材CD]', $sql);
            $sql = str_replace('AND [企業CD] = :kigyoCode', '', $sql);
        }
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $sql = str_replace('[M_FDB商品関連]', '[M_FDB商品関連_企業]', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //仕入先ログイン
            $stmt->bindStrValue('gyoshaCode', $this->getAspitSession()->workComCode());
        } else {
            //企業ログイン
            $stmt->bindStrValue('gyoshaCode', $requestData['kigyoCode']);
        }

        if ($requestData['shokuzaiKbn'] === "0") {
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                //仕入先ログイン
                $stmt->bindStrValue('kigyoCode', $requestData['kigyoCode']);
            } else {
                //企業ログイン
                $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
            }
        }
        $stmt->bindStrValue('fdbFlg', $requestData['fdbFlg']);
        //SQL実行
        $stmt->executeSql();
    }
    //endregion

    //region [WM_FDB商品情報出力条件]操作関連メソッド
    /**
     * [WM_FDB商品情報出力条件]登録処理。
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
     * [WM_FDB商品情報出力条件]事前削除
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
     * 検索条件指定による[WM_FDB商品情報出力条件]登録処理。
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
)
VALUES
(:aspitId
,:createDateTime
,0
,''
,''
,''
,0
,0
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
,1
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
)

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //ﾒｰｶｰ名
        $stmt->bindStrValue('makerName', $criteria['makerName']);

        //メーカーコード
        $stmt->bindStrValue('makerCode01', $criteria['makerCode']);
        $stmt->bindStrValue('makerCode02', $criteria['makerCode']);

        //メーカープライベートコード
        $stmt->bindStrValue('makerPrivateCode01', $criteria['makerPrivateCode']);
        $stmt->bindStrValue('makerPrivateCode02', $criteria['makerPrivateCode']);

        //共通商品コード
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
     * @param string $createDateTime [WM_FDB商品情報].[作成日時]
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
     * [WM_FDB商品情報]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_FDB商品情報].[作成日時]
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
 , [WM_FDB商品情報].[メーカープライベートコード]
 , [WM_FDB商品情報].[共通商品コード]
 , [WM_FDB商品情報].[行番号]
 , [WM_FDB商品情報].[FDBFLG]
 , [WM_FDB商品情報].[メーカー名]
 , [WM_FDB商品情報].[商品名]
 , [WM_FDB商品情報].[品質非公開ﾌﾗｸﾞ]
 , [WM_FDB商品情報].[価格非公開ﾌﾗｸﾞ]
 ,  ISNULL(STRING_AGG([M_FDBITF情報].[ITFコード], ',') WITHIN GROUP (ORDER BY [M_FDBITF情報].[ITFコード]),'0') AS ITFコード
 ,  ISNULL(STRING_AGG([M_FDBITF情報].[商品名・長], ',') WITHIN GROUP (ORDER BY [M_FDBITF情報].[ITFコード]),'') AS ITF_Name
 FROM
 [WM_FDB商品情報] WITH (NOLOCK)
 LEFT JOIN [M_FDBITF情報]
 ON [M_FDBITF情報].[業者CD] = [WM_FDB商品情報].[業者CD]
 AND [M_FDBITF情報].[メーカーコード] = [WM_FDB商品情報].[メーカーコード]
 AND [M_FDBITF情報].[メーカープライベートコード] = [WM_FDB商品情報].[メーカープライベートコード]
 AND [M_FDBITF情報].[共通商品コード] = [WM_FDB商品情報].[共通商品コード]
 WHERE
 [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 GROUP BY
 [WM_FDB商品情報].[メーカーコード]
 , [WM_FDB商品情報].[メーカープライベートコード]
 , [WM_FDB商品情報].[共通商品コード]
 , [WM_FDB商品情報].[行番号]
 , [WM_FDB商品情報].[FDBFLG]
 , [WM_FDB商品情報].[メーカー名]
 , [WM_FDB商品情報].[商品名]
 , [WM_FDB商品情報].[品質非公開ﾌﾗｸﾞ]
 , [WM_FDB商品情報].[価格非公開ﾌﾗｸﾞ]
 ORDER BY
 [行番号];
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
     * @param array $requestData 画面からのリクエストデータ
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShohinRelation(array $requestData): bool
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 *
 FROM [M_FDB商品関連] WITH(NOLOCK)
 WHERE [業者CD] = :shiiresakiCode
 AND [企業CD] = 0
 AND [業者食材CD] = :shokuzaiCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :janCode
 AND [ITFコード] = :itfCode
 AND [FDBFLG] = :fdbFlg
SQL;
        if ($requestData['shokuzaiKbn'] === "1") {
            $sql = str_replace('[M_FDB商品関連]', '[M_FDB商品関連_仕入先自社管理食材]', $sql);
            $sql = str_replace('[業者CD]', '[仕入先CD]', $sql);
            $sql = str_replace('[業者食材CD]', '[自社管理食材CD]', $sql);
            $sql = str_replace('AND [企業CD] = 0', '', $sql);
        }
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('janCode', $requestData['janCode']);
        $stmt->bindStrValue('itfCode', $requestData['itfCode']);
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
 AND [業者食材CD] = :shokuzaiCode
SQL;
        if ($requestData['shokuzaiKbn'] === "1") {
            $sql = str_replace('[M_FDB商品関連]', '[M_FDB商品関連_仕入先自社管理食材]', $sql);
            $sql = str_replace('[業者CD]', '[仕入先CD]', $sql);
            $sql = str_replace('[業者食材CD]', '[自社管理食材CD]', $sql);
            $sql = str_replace('AND [企業CD] = :kigyoCode', '', $sql);
        }
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $sql = str_replace('[M_FDB商品関連]', '[M_FDB商品関連_企業]', $sql);
        }

        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //仕入先ログイン
            $stmt->bindStrValue('shiiresakiCode', $aspitSession->workComCode());
        } else {
            //企業ログイン
            $stmt->bindStrValue('shiiresakiCode', $kigyoCode);
        }

        if ($requestData['shokuzaiKbn'] === "0") {
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                //仕入先ログイン
                $stmt->bindStrValue('kigyoCode', $kigyoCode);
            } else {
                //企業ログイン
                $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
            }
        }
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);

        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_FDB商品関連]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $kigyoCode      企業CD
     * @param string $updateDateTime 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShohinRelation(array $requestData, string $kigyoCode, string $updateDateTime): int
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
,:shokuzaiCode
,:makerCode
,:makerPrivateCode
,:janCode
,:itfCode
,:fdbFlg
,:logonUserId
,:updateDateTime
);
SQL;
        if ($requestData['shokuzaiKbn'] === "1") {
            $sql = str_replace('[M_FDB商品関連]', '[M_FDB商品関連_仕入先自社管理食材]', $sql);
            $sql = str_replace(',[企業CD]', '', $sql);
            $sql = str_replace('[業者CD]', '[仕入先CD]', $sql);
            $sql = str_replace('[業者食材CD]', '[自社管理食材CD]', $sql);
            $sql = str_replace(',:kigyoCode', '', $sql);
        }
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $sql = str_replace('[M_FDB商品関連]', '[M_FDB商品関連_企業]', $sql);
            $sql = str_replace(',[更新日付]', ',[更新日付] ,[TBLFLG]', $sql);
            $sql = str_replace(',:updateDateTime', ',:updateDateTime ,0', $sql);
        }

        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //仕入先ログイン
            $stmt->bindStrValue('shiiresakiCode', $aspitSession->workComCode());
        } else {
            //企業ログイン
            $stmt->bindStrValue('shiiresakiCode', $kigyoCode);
        }

        if ($requestData['shokuzaiKbn'] === "0") {
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                //仕入先ログイン
                $stmt->bindStrValue('kigyoCode', $kigyoCode);
            } else {
                //企業ログイン
                $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
            }
        }
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('janCode', $requestData['janCode']);
        $stmt->bindStrValue('itfCode', $requestData['itfCode']);
        $stmt->bindStrValue('fdbFlg', $requestData['fdbFlg']);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }

    //endregion

    //region CSV情報取得
    /**
     * CSV登録レコード取得処理
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $kigyoCode      企業CD
     * @param string $shokuzaiCode   仕入先食材CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadFileInfo(string $kigyoCode, string $shokuzaiCode, string $createDateTime): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [メーカーコード] AS メーカーコード
,[メーカープライベートコード] AS メーカープライベートコード
,[共通商品コード] AS 共通商品コード
,[FDB商品名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
 FROM [WM_FDB商品業者食材情報] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [業者食材CD] =:shokuzaiCode
 AND [企業CD] = :kigyoCode
SQL;
        if ($kigyoCode === "0") {
            $sql = str_replace('[メーカーコード]', '[全企業メーカーコード]', $sql);
            $sql = str_replace('[メーカープライベートコード]', '[全企業メーカープライベートコード]', $sql);
            $sql = str_replace('[共通商品コード]', '[全企業共通商品コード]', $sql);
            $sql = str_replace('AND [企業CD] = :kigyoCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('shokuzaiCode', $shokuzaiCode);
        if ($kigyoCode !== "0") {
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
        }

        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region previewメソッドでの利用を想定したサンプルメソッド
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

    //region 商品情報登録依頼関連
    /**
     * [WM_FDB商品登録依頼情報]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRegisterShohinRequestInfo(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT
 INTO [WM_FDB商品登録依頼情報] ([AspitID], [作成日時], [発信元])
 SELECT
 :aspitId
 , :createDateTime
 , CONCAT(
 [M_仕入先].[仕入先名称]
 , CHAR (13) + CHAR (10)
 , '〒'
 , [M_仕入先].[所在地郵便番号]
 , CHAR (13) + CHAR (10)
 , [M_仕入先].[所在地1]
 , CHAR (13) + CHAR (10)
 , [M_仕入先].[所在地2]
 , CHAR (13) + CHAR (10)
 , 'TEL：'
 , [M_仕入先].[電話番号]
 , CHAR (13) + CHAR (10)
 , 'FAX：'
 , [M_仕入先].[FAX番号]
 , CHAR (13) + CHAR (10)
 , '担当：'
 )
 FROM
 [M_仕入先]
 WHERE
 [M_仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        return $stmt->executeSql();
    }

    /**
     * [WM_FDB商品登録依頼情報]取得処理。
     *
     * @param string $createDateTime 作成日時
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectRegisterShohinRequestInfo(string $createDateTime): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [WM_FDB商品登録依頼情報].[送信先]
 , [WM_FDB商品登録依頼情報].[コメント]
 , [WM_FDB商品登録依頼情報].[発信元]
 FROM
 [WM_FDB商品登録依頼情報] WITH (NOLOCK)
 WHERE
 [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [WM_FDB商品登録依頼情報]更新処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRegisterShohinRequestInfo(array $requestData): int
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
UPDATE [WM_FDB商品登録依頼情報] SET
 [WM_FDB商品登録依頼情報].[送信先] = :address
 , [WM_FDB商品登録依頼情報].[コメント] = :comment
 , [WM_FDB商品登録依頼情報].[発信元] = :sender
 WHERE
 [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTimeShohinRequest']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('address', str_replace("\n", "\r\n", $requestData['address']));
        $stmt->bindStrValue('comment', str_replace("\n", "\r\n", $requestData['comment']));
        $stmt->bindStrValue('sender', str_replace("\n", "\r\n", $requestData['sender']));
        return $stmt->executeSql();
    }

    /**
     * [SVM_FDB商品情報登録依頼表]作成処理。
     *
     * @param string $kigyoCode                   企業CD
     * @param string $shokuzaiCode                業者食材CD
     * @param string $createDateTimePDF           [SVM_FDB商品情報登録依頼表].[作成日時]
     * @param string $createDateTime              [WM_FDB商品業者食材情報].[作成日時]
     * @param string $createDateTimeShohinRequest [WM_FDB商品登録依頼情報].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForPdf(string $kigyoCode, string $shokuzaiCode, string $createDateTimePDF, string $createDateTimeShohinRequest, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVM_FDB商品情報登録依頼表]
([AspitID]
,[作成日時]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[FDB商品名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[送信先]
,[コメント]
,[発信元]
)
 SELECT DISTINCT
 [WM_FDB商品業者食材情報].[AspitID]
,:createDateTimePDF
,ISNULL([WM_FDB商品業者食材情報].[メーカーコード], '') AS [メーカーコード]
,ISNULL([WM_FDB商品業者食材情報].[メーカープライベートコード], '') AS [メーカープライベートコード]
,ISNULL([WM_FDB商品業者食材情報].[共通商品コード], '') AS [共通商品コード]
,[WM_FDB商品業者食材情報].[FDB商品名称]
,[WM_FDB商品業者食材情報].[業者食材CD]
,[WM_FDB商品業者食材情報].[業者食材名称]
,[WM_FDB商品業者食材情報].[規格]
,[WM_FDB商品登録依頼情報].[送信先]
,[WM_FDB商品登録依頼情報].[コメント]
,[WM_FDB商品登録依頼情報].[発信元]
 FROM [WM_FDB商品業者食材情報]
 LEFT JOIN [WM_FDB商品登録依頼情報]
 ON [WM_FDB商品業者食材情報].[AspitID] = [WM_FDB商品登録依頼情報].[AspitID]
 AND [WM_FDB商品登録依頼情報].[作成日時] = :createDateTimeShohinRequest
 WHERE
 [WM_FDB商品業者食材情報].[作成日時] = :createDateTime
 AND [WM_FDB商品業者食材情報].[AspitID] = :aspitId
 AND [WM_FDB商品業者食材情報].[業者食材CD] =:shokuzaiCode
 AND [WM_FDB商品業者食材情報].[企業CD] = :kigyoCode
SQL;
        //企業CDが0の場合、カラムを全企業に書き換え、企業CD絞り込みを削除
        if ($kigyoCode === "0") {
            $sql = str_replace('[WM_FDB商品業者食材情報].[メーカーコード]', '[WM_FDB商品業者食材情報].[全企業メーカーコード]', $sql);
            $sql = str_replace('[WM_FDB商品業者食材情報].[メーカープライベートコード]', '[WM_FDB商品業者食材情報].[全企業メーカープライベートコード]', $sql);
            $sql = str_replace('[WM_FDB商品業者食材情報].[共通商品コード]', '[WM_FDB商品業者食材情報].[全企業共通商品コード]', $sql);
            $sql = str_replace('AND [WM_FDB商品業者食材情報].[企業CD] = :kigyoCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTimePDF', $createDateTimePDF);
        $stmt->bindStrValue('createDateTimeShohinRequest', $createDateTimeShohinRequest);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('shokuzaiCode', $shokuzaiCode);
        //企業CDが0以外の場合パラメータ設定
        if ($kigyoCode !== "0") {
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
        }

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * ワーク存在チェックと帳票用SQL取得処理。
     *
     * @param string $createDateTime [SVM_FDB商品情報登録依頼表].[作成日時]
     * @return string 帳票用SQL（※データなし時は空文字・※帳票用SQLはアドホッククエリ）
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkAndGetPdfSql(string $createDateTime): string
    {
        $AspitId = $this->getAspitID();
        //SQL構築
        $sql = <<<SQL
SELECT
 [SVM_FDB商品情報登録依頼表].*
 FROM [SVM_FDB商品情報登録依頼表] WITH(NOLOCK)
 WHERE [AspitID] = '$AspitId'
 AND [作成日時] = '$createDateTime'
 ORDER BY
 [メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        if ($stmt->selectExistData()) {
            return $sql;
        } else {
            throw new AspitNoRecordException();
        }
    }

    /**
     * L_プレビューログFの登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $fileName       ファイル名
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertPreviewLogF(string $createDateTime, string $fileName): string
    {
        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, 'fmf030', $fileName);

        //SQL構築（保存先ﾌｧｲﾙﾊﾟｽのセット）
        $sql = <<<SQL
UPDATE [L_プレビューログF]
   SET [保存先ﾌｧｲﾙﾊﾟｽ] = :filePath
 WHERE [処理ID] = :shoriId
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('filePath', AspitPath::getPathOfPdf() . DS . $fileName);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->executeSql();

        return $shoriId;
    }

    //endregion

}
