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
use DateTime;

/**
 * 「発注締状況一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.12.8  No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 * @version  Rev 21.9.28  【保守対応】 No.290 発注締状況一覧で一度「済」になったものが「未」に戻る（help-7015） by 鈴木
 * @version  Rev 23.7.3   V2A9-488トーホー様買掛システム（1次フェーズ）M_FTP企業管理_新の追加  by 山下
 */
class Tjf370Dao extends BaseAspitFoodDao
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
     * 特殊発注企業のデータを取得する
     *
     * @param int      $shiiresakiCode ﾛｸﾞｵﾝ仕入先CD
     * @param DateTime $twelveHoursAgo 現在日時の12時間前
     * @return array 特殊発注企業のデータ
     * @throws AspitException DBエラー発生時
     */
    public function selectSpecialKigyoDataList(int $shiiresakiCode, DateTime $twelveHoursAgo): array
    {
        $sql = <<<SQL
SELECT
    M_FTP企業管理.企業CD FTP企業CD,
    M_企業.企業略称 特殊発注企業,
    ISNULL(WK_ｽﾃｰﾀｽ.発注締時間,'') 直近締時間,
    CASE WHEN WK_ｽﾃｰﾀｽ.終了時間 IS NULL THEN '未'
	     WHEN WK_ｽﾃｰﾀｽ.終了時間 = '' THEN '処理中' ELSE '済' END 締処理,
	M_FTP企業管理_新.企業CD FTP新企業CD
FROM
    M_企業選択 WITH(NOLOCK)
    INNER JOIN
    M_企業 WITH(NOLOCK)
    ON  M_企業選択.企業CD = M_企業.企業CD
    LEFT JOIN
        M_FTP企業管理 WITH(NOLOCK)
    ON  M_企業選択.企業CD = M_FTP企業管理.企業CD
    LEFT JOIN
        M_FTP企業管理_新 WITH(NOLOCK)
    ON  M_企業選択.企業CD = M_FTP企業管理_新.企業CD
    LEFT JOIN
        (
            SELECT
                H_FTP発注締監視F.企業CD,
                H_FTP発注締監視F.発注締時間,
                終了時間
            FROM
                H_FTP発注締監視F WITH(NOLOCK)
                INNER JOIN
                    (
                        SELECT
                            企業CD,
                            MAX(開始時間) AS 開始時間
                        FROM
                            H_FTP発注締監視F WITH(NOLOCK)
                        WHERE
                            開始時間 > :twelveHoursAgo
                        GROUP BY
                            企業CD
                    ) AS WK_最新締時間
                ON  H_FTP発注締監視F.企業CD = WK_最新締時間.企業CD
                AND H_FTP発注締監視F.開始時間 = WK_最新締時間.開始時間
        ) AS WK_ｽﾃｰﾀｽ
    ON  M_企業選択.企業CD = WK_ｽﾃｰﾀｽ.企業CD
WHERE
    M_企業選択.仕入先CD = :shiiresakiCode
    AND (M_FTP企業管理.企業CD IS NOT NULL OR M_FTP企業管理_新.企業CD IS NOT NULL)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('twelveHoursAgo', $twelveHoursAgo->format('Y/m/d H:i:s'));
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        return $stmt->selectArrayData();
    }

    /**
     * ノーマル企業との取引があるか存在チェックを行う
     *
     * @param int $shiiresakiCode ﾛｸﾞｵﾝ仕入先CD
     * @return bool レコード有無
     * @throws AspitException DBエラー発生時
     */
    public function selectExistNormalKigyoData(int $shiiresakiCode): bool
    {
        $sql = <<<SQL
SELECT TOP 1
  M_企業選択.企業CD
FROM
  M_企業選択 WITH (NOLOCK)
  INNER JOIN M_企業 WITH (NOLOCK)
    ON M_企業選択.企業CD = M_企業.企業CD
WHERE
  M_企業選択.仕入先CD = :shiiresakiCode
  AND (
    NOT EXISTS (
      SELECT
        *
      FROM
        M_FTP企業管理 WITH (NOLOCK)
      WHERE
        企業CD = M_企業選択.企業CD
    )
    AND NOT EXISTS (
      SELECT
        *
      FROM
        M_FTP企業管理_新
      WHERE
        企業CD = M_企業選択.企業CD
    )
  )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 発注締め状況データを取得する
     *
     * @param int      $shiiresakiCode ﾛｸﾞｵﾝ仕入先CD
     * @param int      $eigyoshoCode   ﾛｸﾞｵﾝ営業所CD
     * @param DateTime $threeHoursAgo  現在日時の3時間前
     * @param DateTime $twoHoursAgo    現在日時の2時間前
     * @return array 発注締日、発注締時間、締処理ステータス
     * @throws AspitException DBエラー発生時。
     */
    public function selectHacchuShimeDataList(int $shiiresakiCode, int $eigyoshoCode, DateTime $threeHoursAgo, DateTime $twoHoursAgo): array
    {
        $sql = <<<SQL
SELECT
   発注締日,
   発注締時間,
    CASE
        WHEN ISNULL(終了時間, '') <> ''
    OR  処理フラグ_仕入先 = 9
    OR  (
            ISNULL(開始時間, '') <> ''
        AND ISNULL(終了時間, '') = ''
        AND 全ﾚｺｰﾄﾞ件数 > 0
        AND IsNull(処理フラグ_全, 0) > 0
        AND 処理フラグ_仕入先 IS NULL
        ) THEN '済'
        ELSE '処理中'
    END 締処理ステータス
FROM
    H_発注締監視F WITH(NOLOCK)
    LEFT JOIN
        (
            SELECT
                発注日,
                締時間,
                COUNT(仕入先CD) 全ﾚｺｰﾄﾞ件数,
                MIN(処理ﾌﾗｸﾞ) 処理フラグ_全
            FROM
                H_締対象店舗F WITH(NOLOCK)
            WHERE
                更新日付 >= :threeHoursAgo_1
            GROUP BY
                発注日,
                締時間
        ) AS H_締対象店舗F_全
    ON  H_発注締監視F.発注締時間 = H_締対象店舗F_全.締時間
    LEFT JOIN
        (
            SELECT
                発注日,
                締時間,
                MIN(処理ﾌﾗｸﾞ) 処理フラグ_仕入先
            FROM
                H_締対象店舗F WITH(NOLOCK)
            WHERE
                  仕入先CD = :shiiresakiCode
            AND  営業所CD = :eigyoshoCode
            AND  更新日付 >= :threeHoursAgo_2
            GROUP BY
                発注日,
                締時間
        ) AS H_締対象店舗F_仕入先
    ON  H_発注締監視F.発注締時間 = H_締対象店舗F_仕入先.締時間
WHERE
    H_発注締監視F.発注締日 >= :twoHoursAgoDate_1
    AND (H_発注締監視F.発注締日 > :twoHoursAgoDate_2 OR H_発注締監視F.発注締時間 >= :twoHoursAgoTime)
ORDER BY
    発注締日,
    発注締時間,
    開始時間
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindStrValue('threeHoursAgo_1', $threeHoursAgo->format('Y/m/d H:i:s'));
        $stmt->bindStrValue('threeHoursAgo_2', $threeHoursAgo->format('Y/m/d H:i:s'));
        $stmt->bindStrValue('twoHoursAgoDate_1', $twoHoursAgo->format('Y/m/d'));
        $stmt->bindStrValue('twoHoursAgoDate_2', $twoHoursAgo->format('Y/m/d'));
        $stmt->bindStrValue('twoHoursAgoTime', $twoHoursAgo->format('H:00'));
        return $stmt->selectArrayData();
    }
}
