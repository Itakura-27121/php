<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

/**
 * [MNT_画面別サービス利用可否]のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.9.13  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1053） by 吉村
 */
class MntServiceUseByProgramDao extends BaseAspitFoodDao
{
    /** 1:チャットボット */
    const chatbot = 1;
    /** 2:fullstar */
    const fullstar = 2;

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
     * 指定サービスが使用可能か否か判定するための存在チェック処理
     *
     * @param string $programId    [MNT_画面別サービス利用可否].[ProgramId]
     * @param int    $serviceKubun [MNT_画面別サービス利用可否].[サービス区分]
     * @return bool 指定サービスが使用可能か否か
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsService(string $programId, int $serviceKubun): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [MNT_画面別サービス利用可否] WITH(NOLOCK)
 WHERE [ProgramId] = :programId
 AND [利用者区分] = :userType
 AND [サービス区分] = :serviceKubun
 AND [利用可否] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $programId);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('serviceKubun', $serviceKubun);
        return $stmt->selectExistData();
    }
}
