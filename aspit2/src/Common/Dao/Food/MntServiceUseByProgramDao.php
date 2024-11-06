<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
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
     * 指定サービスについての設定情報（利用可否、サービスID）を取得処理
     *
     * @param string $programId    [MNT_画面別サービス利用可否].[ProgramId]
     * @param int    $serviceKubun [MNT_画面別サービス利用可否].[サービス区分]
     * @return array [利用可否, サービスID]
     */
    public function select(string $programId, int $serviceKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [利用可否]
,[サービスID]
 FROM [MNT_画面別サービス利用可否] WITH(NOLOCK)
 WHERE [ProgramId] = :programId
 AND [利用者区分] = :userType
 AND [サービス区分] = :serviceKubun
SQL;
        //プリペアドステートメント
        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('programId', $programId);
            $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
            $stmt->bindIntValue('serviceKubun', $serviceKubun);
            $row = $stmt->selectFirstRow();
            return [boolval($row['利用可否']), $row['サービスID']];
        } catch (AspitDatabaseException|AspitNoRecordException $e) {
            return [false, ''];
        }
    }
}
