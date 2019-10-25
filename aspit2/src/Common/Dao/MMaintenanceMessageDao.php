<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao;

//App\Common
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * [M_ﾒﾝﾃﾅﾝｽﾒｯｾｰｼﾞ]のDAOクラス。
 *
 * @category DataAccessObject
 */
class MMaintenanceMessageDao extends BaseAspitDao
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
     * ログオン不可メッセージの取得（使用ﾌﾗｸﾞ＝９）
     *
     * @return array [ﾌﾟﾛｸﾞﾗﾑ名],[ｻﾌﾞﾀｲﾄﾙ]を持つ配列
     * @throws AspitException DBエラー発生時
     */
    public function selectMaintenanceMessage(): array
    {
        return $this->selectMaintenanceMessageByUseFlag(9);
    }

    /**
     * SSO用ログオン不可メッセージの取得（使用ﾌﾗｸﾞ＝１）
     *
     * @return array [ﾌﾟﾛｸﾞﾗﾑ名],[ｻﾌﾞﾀｲﾄﾙ]を持つ配列
     * @throws AspitException DBエラー発生時
     */
    public function selectSSOMaintenanceMessage(): array
    {
        return $this->selectMaintenanceMessageByUseFlag(1);
    }

    /**
     * ログオン画面通常メッセージの取得（使用ﾌﾗｸﾞ＝２）
     *
     * @return array [ﾌﾟﾛｸﾞﾗﾑ名],[ｻﾌﾞﾀｲﾄﾙ]を持つ配列
     * @throws AspitException DBエラー発生時
     */
    public function selectNormalMessage(): array
    {
        return $this->selectMaintenanceMessageByUseFlag(2);
    }

    /**
     * メンテナンスチェック処理（使用ﾌﾗｸﾞ＝１のメッセージ有無で判定）
     *
     * @return bool true：メンテナンス中
     * @throws AspitException DBエラー発生時
     */
    public function selectIsMaintenance(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_ﾒﾝﾃﾅﾝｽﾒｯｾｰｼﾞ] WITH(NOLOCK)
 WHERE [使用ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_ﾒﾝﾃﾅﾝｽﾒｯｾｰｼﾞ].[ﾒｯｾｰｼﾞ]の取得
     *
     * @param int $useFlag [M_ﾒﾝﾃﾅﾝｽﾒｯｾｰｼﾞ].[使用ﾌﾗｸﾞ]
     * @return array [M_ﾒﾝﾃﾅﾝｽﾒｯｾｰｼﾞ].[ﾒｯｾｰｼﾞ]の配列
     * @throws AspitException DBエラー発生時
     */
    private function selectMaintenanceMessageByUseFlag(int $useFlag): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾒｯｾｰｼﾞ]
 FROM [M_ﾒﾝﾃﾅﾝｽﾒｯｾｰｼﾞ] WITH(NOLOCK)
 WHERE [使用ﾌﾗｸﾞ] = :useFlag
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('useFlag', $useFlag);
        //１項目の全行を[行INDEX => 値]形式の１次元配列で読み込む
        $row = $stmt->selectFirstCol();
        return $row;
    }

}