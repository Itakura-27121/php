<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * 「発注締詳細情報」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
class Tjf390Dao extends BaseAspitFoodDao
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
     * 発注区分（受取方法）を取得する
     *
     * @param string $shiiresakiCode ﾛｸﾞｵﾝ仕入先CD
     * @param string $eigyoshoCode   ﾛｸﾞｵﾝ営業所CD
     * @return string 発注区分
     * @throws AspitException DBエラー発生時。
     */
    public function selectHacchuKubun(string $shiiresakiCode, string $eigyoshoCode): string
    {
        $sql = <<<SQL
SELECT
  ISNULL(M_仕入先営業所.発注区分, M_仕入先.発注区分) 発注区分 
FROM
  M_仕入先 WITH (NOLOCK) 
  LEFT JOIN M_仕入先営業所 WITH (NOLOCK) 
    ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD 
    AND M_仕入先営業所.営業所CD = :eigyoshoCode
WHERE
  M_仕入先.仕入先CD = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        return $stmt->selectFirstData();
    }

    /**
     * H_締対象店舗Fから該当発注日締時間のレコードを取得する
     *
     * @param string $hacchuDate            発注日
     * @param string $shimeTime             締時間
     * @param string $shiiresakiCode        ﾛｸﾞｵﾝ仕入先CD
     * @param string $eigyoshoCode          ﾛｸﾞｵﾝ営業所CD
     * @param string $shimeTargetHacchuDate 締対象発注日
     * @return array 発注締日、締ﾚｺｰﾄﾞ件数、仕入先営業所ﾚｺｰﾄﾞ件数
     * @throws AspitException DBエラー発生時
     */
    public function selectHacchuShimeData_Shiire(string $hacchuDate, string $shimeTime, string $shiiresakiCode, string $eigyoshoCode, string $shimeTargetHacchuDate): array
    {
        $sql = <<<SQL
SELECT
  H_発注締監視F.発注締日
  , 締ﾚｺｰﾄﾞ件数.締ﾚｺｰﾄﾞ件数
  , 仕入先営業所ﾚｺｰﾄﾞ件数.仕入先営業所ﾚｺｰﾄﾞ件数
FROM
  H_発注締監視F WITH (NOLOCK) 
  , (SELECT COUNT(*) 締ﾚｺｰﾄﾞ件数 FROM H_締対象店舗F WITH (NOLOCK) 
      WHERE 発注日 = :shimeTargetHacchuDate_1 AND 締時間 = :shimeTime_1 AND H_締対象店舗F.新旧区分 = 1
    ) 締ﾚｺｰﾄﾞ件数
  , (SELECT COUNT(*) 仕入先営業所ﾚｺｰﾄﾞ件数 FROM H_締対象店舗F WITH (NOLOCK)
      WHERE 発注日 = :shimeTargetHacchuDate_2 AND 締時間 = :shimeTime_2 
        AND 仕入先CD = :shiiresakiCode and 営業所CD = :eigyoshoCode
    ) 仕入先営業所ﾚｺｰﾄﾞ件数
WHERE
  H_発注締監視F.発注締日 = :hacchuDate
  AND H_発注締監視F.発注締時間 = :shimeTime_3
  AND 終了時間 = '' 
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shimeTargetHacchuDate_1', $shimeTargetHacchuDate);
        $stmt->bindStrValue('shimeTargetHacchuDate_2', $shimeTargetHacchuDate);
        $stmt->bindStrValue('shimeTime_1', $shimeTime);
        $stmt->bindStrValue('shimeTime_2', $shimeTime);
        $stmt->bindStrValue('shimeTime_3', $shimeTime);
        $stmt->bindStrValue('hacchuDate', $hacchuDate);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        return $stmt->selectArrayData();
    }

    /**
     * 画面照会可の企業数を取得する
     *
     * @param string $shimeTargetHacchuDate 締対象発注日
     * @param string $shimeTime             締時間
     * @param string $shiiresakiCode        ﾛｸﾞｵﾝ仕入先CD
     * @param string $eigyoshoCode          ﾛｸﾞｵﾝ営業所CD
     * @return string 画面照会可の企業数
     * @throws AspitException DBエラー発生時。
     */
    public function selectKigyoCount(string $shimeTargetHacchuDate, string $shimeTime, string $shiiresakiCode, string $eigyoshoCode): string
    {
        $sql = <<<SQL
SELECT
  COUNT(DISTINCT 企業CD) 
FROM
  H_締対象店舗F WITH (NOLOCK) 
WHERE
  発注日 = :shimeTargetHacchuDate
  AND 締時間 = :shimeTime
  AND 仕入先CD = :shiiresakiCode
  AND 営業所CD = :eigyoshoCode
  AND 処理ﾌﾗｸﾞ >= 7
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shimeTargetHacchuDate', $shimeTargetHacchuDate);
        $stmt->bindStrValue('shimeTime', $shimeTime);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        return $stmt->selectFirstData();
    }

    /**
     * 受注データファイル作成状況を取得する
     *
     * @param string $shimeTargetHacchuDate 締対象発注日
     * @param string $shimeTime             締時間
     * @param string $shiiresakiCode        ﾛｸﾞｵﾝ仕入先CD
     * @param string $eigyoshoCode          ﾛｸﾞｵﾝ営業所CD
     * @return string 最大処理フラグ
     * @throws AspitException DBエラー発生時。
     */
    public function selectJuchuDataStatus(string $shimeTargetHacchuDate, string $shimeTime, string $shiiresakiCode, string $eigyoshoCode): string
    {
        $sql = <<<SQL
SELECT
  ISNULL(MAX(処理ﾌﾗｸﾞ),-1) 最大処理フラグ
FROM
  H_締対象店舗F WITH (NOLOCK) 
WHERE
  発注日 = :shimeTargetHacchuDate
  AND 締時間 = :shimeTime
  AND 仕入先CD = :shiiresakiCode
  AND 営業所CD = :eigyoshoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shimeTargetHacchuDate', $shimeTargetHacchuDate);
        $stmt->bindStrValue('shimeTime', $shimeTime);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        return $stmt->selectFirstData();
    }

    /**
     * 発注締処理対象企業情報を取得する
     *
     * @param string $shimeTargetHacchuDate 締対象発注日
     * @param string $shimeTime             締時間
     * @param string $shiiresakiCode        ﾛｸﾞｵﾝ仕入先CD
     * @param string $eigyoshoCode          ﾛｸﾞｵﾝ営業所CD
     * @return array 処理ﾌﾗｸﾞ、企業CD、企業名称
     * @throws AspitException DBエラー発生時。
     */
    public function selectHacchuShimeDataList_Shiire(string $shimeTargetHacchuDate, string $shimeTime, string $shiiresakiCode, string $eigyoshoCode): array
    {
        $sql = <<<SQL
SELECT DISTINCT
  処理ﾌﾗｸﾞ
  , 企業CD
  , 企業名 企業名称
FROM
  H_締対象店舗F WITH (NOLOCK) 
WHERE
  発注日 = :shimeTargetHacchuDate
  AND 締時間 = :shimeTime
  AND 仕入先CD = :shiiresakiCode
  AND 営業所CD = :eigyoshoCode
ORDER BY
  企業CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shimeTargetHacchuDate', $shimeTargetHacchuDate);
        $stmt->bindStrValue('shimeTime', $shimeTime);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        return $stmt->selectArrayData();
    }

    /**
     * H_締対象店舗F（TMP含む）から該当発注日締時間のレコードを取得する
     *
     * @param string $hacchuDate            発注日
     * @param string $shimeTime             締時間
     * @param string $shimeTargetHacchuDate 締対象発注日
     * @return array 発注締日、終了日時、現在締ﾚｺｰﾄﾞ件数、過去締ﾚｺｰﾄﾞ件数
     * @throws AspitException DBエラー発生時
     */
    public function selectHacchuShimeData_Aspit(string $hacchuDate, string $shimeTime, string $shimeTargetHacchuDate): array
    {
        $sql = <<<SQL
SELECT
  H_発注締監視F.発注締日
  , ISNULL(H_発注締監視F.終了時間, '') AS 終了日時
  , COUNT(H_締対象店舗F.発注日) AS 現在締ﾚｺｰﾄﾞ件数
  , COUNT(TMP_H_締対象店舗F.発注日) AS 過去締ﾚｺｰﾄﾞ件数
FROM
  H_発注締監視F WITH (NOLOCK) 
  LEFT JOIN H_締対象店舗F WITH (NOLOCK) 
    ON H_締対象店舗F.発注日 = :shimeTargetHacchuDate_1
    AND H_発注締監視F.発注締時間 = H_締対象店舗F.締時間 
  LEFT JOIN TMP_H_締対象店舗F WITH (NOLOCK) 
    ON TMP_H_締対象店舗F.発注日 = :shimeTargetHacchuDate_2
    AND H_発注締監視F.発注締時間 = TMP_H_締対象店舗F.締時間
WHERE
  H_発注締監視F.発注締日 = :hacchuDate
  AND H_発注締監視F.発注締時間 = :shimeTime
GROUP BY
  H_発注締監視F.発注締日
  , ISNULL(H_発注締監視F.終了時間, '')
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('hacchuDate', $hacchuDate);
        $stmt->bindStrValue('shimeTime', $shimeTime);
        $stmt->bindStrValue('shimeTargetHacchuDate_1', $shimeTargetHacchuDate);
        $stmt->bindStrValue('shimeTargetHacchuDate_2', $shimeTargetHacchuDate);
        return $stmt->selectArrayData();
    }

    /**
     * 発注締処理対象情報を取得する（ストアドに引数を渡して対象データを取得する）
     *
     * @param string $displayContent        指定表示内容（0:仕入先情報のみ、1:仕入先+企業情報）
     * @param string $shimeStatus           指定締状況（0:未処理・処理中、1:済、2:全て）
     * @param string $hacchuDate            発注日
     * @param string $shimeTargetHacchuDate 締対象発注日
     * @param string $shimeTime             締時間
     * @return array 発注締処理対象情報
     * @throws AspitException DBエラー発生時
     */
    public function selectHacchuShimeDataList_Aspit(string $displayContent, string $shimeStatus, string $hacchuDate, string $shimeTargetHacchuDate, string $shimeTime): array
    {
        $sql = <<<SQL
EXECUTE [dbo].[PJ_発注締詳細情報]
   :displayContent
  ,:shimeStatus
  ,:hacchuDate
  ,:shimeTargetHacchuDate
  ,:shimeTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayContent', $displayContent);
        $stmt->bindIntValue('shimeStatus', $shimeStatus);
        $stmt->bindStrValue('hacchuDate', $hacchuDate);
        $stmt->bindStrValue('shimeTargetHacchuDate', $shimeTargetHacchuDate);
        $stmt->bindStrValue('shimeTime', $shimeTime);
        return $stmt->selectArrayData();
    }
}
