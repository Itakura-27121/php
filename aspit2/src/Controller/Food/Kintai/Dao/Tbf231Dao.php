<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\TimeRecorderDao;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 「ﾀｲﾑﾚｺｰﾀﾞｰ_勤務中一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.7.9   No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
class Tbf231Dao extends TimeRecorderDao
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
     * PDF保存情報を取得する
     *
     * @param string $execId 処理ID
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectPdfSaveInfo(string $execId): array
    {
        // SQL構築
        $sql = <<<SQL
SELECT
      処理ｽﾃｰﾀｽ AS StatusCode
     ,保存先ﾌｧｲﾙﾊﾟｽ AS FilePath 
     ,ﾌｧｲﾙ名称 AS FileName 
FROM L_勤怠実績一覧表_履歴ログ
WHERE
    処理ID = :execId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('execId', $execId);

        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }
}
