<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;


/**
 * 「従業員アップロード」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.11.30 No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
class Tmf670Dao extends BaseKintaiDao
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
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員]レコード登録処理
     *
     * @param string $createDateTime [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員].[実行日時]
     * @param string $uploadFilePath [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員].[アップロードファイルパス]
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertUploadLogForEmployee(string $createDateTime, string $uploadFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員
(実行日時
,処理終了日時
,実行ユーザID
,企業CD
,店舗CD
,利用者区分
,アップロードファイルパス
,アップロード履歴表示区分
,処理ステータス
)
 VALUES 
(:createDateTime
,''
,:userId
,:kigyoCode
,:tenpoCode
,:userType
,:uploadFilePath
,:uploadHistoryDisplayKubun
,0
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
        $stmt->bindStrValue('uploadFilePath', $uploadFilePath);
        if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) {
            $stmt->bindIntValue('uploadHistoryDisplayKubun', '2');
        } else {
            $stmt->bindIntValue('uploadHistoryDisplayKubun', '1');
        }

        //INSERT実行
        $stmt->executeSql();

        //処理ID取得
        return $this->conn->lastInsertId();
    }
}
