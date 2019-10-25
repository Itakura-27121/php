<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//App\Common
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * [MNT_ｻﾌﾞﾀｲﾄﾙ管理]のDAOクラス。
 *
 * @category DataAccessObject
 */
class MntSubtitleDao extends BaseAspitFoodDao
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
     * [ﾌﾟﾛｸﾞﾗﾑ名],[ｻﾌﾞﾀｲﾄﾙ] の取得処理
     *
     * @param int $titleId [MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ID]
     * @param int $titleNo [MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ID枝番]
     * @return array [ﾌﾟﾛｸﾞﾗﾑ名],[ｻﾌﾞﾀｲﾄﾙ]を持つ配列
     * @throws AspitException DBエラー発生時
     */
    public function selectTitle(int $titleId, int $titleNo): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾌﾟﾛｸﾞﾗﾑID]
,[ﾌﾟﾛｸﾞﾗﾑ名]
,[ｻﾌﾞﾀｲﾄﾙ]
 FROM [MNT_ｻﾌﾞﾀｲﾄﾙ管理] WITH(NOLOCK)
 WHERE [ID] = :titleId
 AND [ID枝番] = :titleNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('titleId', $titleId);
        $stmt->bindIntValue('titleNo', $titleNo);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //レコードなし時、デフォルト値
            $row = ['ﾌﾟﾛｸﾞﾗﾑID' => '', 'ﾌﾟﾛｸﾞﾗﾑ名' => '', 'ｻﾌﾞﾀｲﾄﾙ' => ''];
        }
        $stmt = NULL;
        return $row;
    }
}
