<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * [WZ_操作監視履歴]のDAOクラス。
 *
 * @category DataAccessObject
 */
class WZOperationMonitorHistoryDao extends BaseAspitFoodDao
{
    /** フォーマット用文字列（YYYY/MM/DD HH:MM:SS）。 */
    const DATE_TIME = 'Y/m/d H:i:s';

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
     * [WZ_操作監視履歴]レコード登録処理（操作監視開始用）。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertForBegin(string $createDateTime): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        /** @noinspection SpellCheckingInspection 「GrobalIP」はスペルミスだがDB項目なのでやむなし */
        $sql = <<<SQL
INSERT INTO [WZ_操作監視履歴] 
([SESSIONID]
,[作成日時]
,[企業CD]
,[店舗CD]
,[ProgramID]
,[ﾕｰｻﾞID]
,[GrobalIP]
,[UserAgent]
) VALUES 
(:AspitID
,:createDateTime
,:kigyoCode
,:tenpoCode
,:programID
,:userId
,:GlobalIp
,:UserAgent
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('AspitID', $aspitSession->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('programID', $this->programId);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('GlobalIp', env('REMOTE_ADDR'));
        $stmt->bindStrValue('UserAgent', env('HTTP_USER_AGENT'));
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WZ_操作監視履歴]レコード登録処理（操作監視終了用）。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateForEnd(string $createDateTime): int
    {
        $now = date_create('now');
        //秒数の差を取得
        $diff = $now->getTimestamp() - date_create($createDateTime)->getTimestamp();

        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_操作監視履歴] SET
 [検索完了] = :endDateTime
,[経過時間] = :diff
 WHERE [WZ_操作監視履歴].[SESSIONID] = :AspitID
 AND [WZ_操作監視履歴].[作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('AspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('endDateTime', $now->format(self::DATE_TIME));
        $stmt->bindIntValue('diff', $diff);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
}
