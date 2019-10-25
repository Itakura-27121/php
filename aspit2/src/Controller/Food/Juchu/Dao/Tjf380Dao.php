<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu\Dao;

// インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use DateTime;

/**
 * 「発注締状況一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
class Tjf380Dao extends BaseAspitFoodDao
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
     * 締監視データを取得する
     *
     * @param DateTime $targetDate 対象日付
     * @return array
     * @throws AspitException DBエラー発生時。
     */
    public function selectHacchuShimeDataList(DateTime $targetDate): array
    {
        $sql = <<<SQL
SELECT
  :targetDate_1 発注締日
  , Z_時間.時間
  , CASE WHEN ISNULL(H_発注締監視F.開始時間,'') = '' THEN 0
    ELSE CASE WHEN ISNULL(H_発注締監視F.終了時間,'') <> '' THEN 9 ELSE 1 END
    END 締処理フラグ
  , CASE WHEN ISNULL(H_発注締監視F.開始時間,'') = '' THEN '未'
    ELSE CASE WHEN ISNULL(H_発注締監視F.終了時間,'') <> '' THEN '済' ELSE '処理中' END
    END 締処理ステータス
  , H_発注締監視F.経過時間
  , H_発注締監視F.伝票枚数
  , H_発注締監視F.発行行数
FROM
  Z_時間 WITH(NOLOCK)
  LEFT JOIN H_発注締監視F WITH(NOLOCK)
  ON Z_時間.時間 = H_発注締監視F.発注締時間
  AND H_発注締監視F.発注締日 = :targetDate_2
WHERE
  Z_時間.発注締使用フラグ = 1
ORDER BY
  Z_時間.時間
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('targetDate_1', $targetDate->format('Y/m/d'));
        $stmt->bindStrValue('targetDate_2', $targetDate->format('Y/m/d'));
        return $stmt->selectArrayData();
    }
}
