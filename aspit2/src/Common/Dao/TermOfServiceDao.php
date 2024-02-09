<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * 「アスピット利用規約画面」の表示に関わる処理のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 吉村
 * @version  Rev 23.6.26  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 坊野
 * @version  Rev 24.2.8   V2A9-965 食の安心情報サービス　メーカー無償化に伴うASPIT利用開始時の規約表示機能（s-1292） by 森口
 */
class TermOfServiceDao extends BaseAspitDao
{
    public const RESTRICTED_LOGON_KEY = 'termOfServiceId';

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
     * 「アスピット利用規約画面」の表示が必要かどうかを取得する
     *
     * @param string $shiiresakiCode 仕入先CD
     * @return bool 「アスピット利用規約画面」の表示が必要な場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectIsNecessary(string $shiiresakiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    TOP 1 *
FROM [M_仕入先] WITH(NOLOCK)
WHERE [仕入先CD] = :shiiresakiCode
  AND [利用規約表示区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $shiiresakiCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 「アスピット利用規約画面」の表示が必要かどうかを取得する（ログオンユーザがメーカーの場合）
     *
     * @param string $makerCode ASPITﾒｰｶｰCD
     * @return bool 「アスピット利用規約画面」の表示が必要な場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectIsNecessaryByMaker(string $makerCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    TOP 1 *
FROM [M_ﾒｰｶｰ] WITH(NOLOCK)
WHERE [ASPITﾒｰｶｰCD] = :makerCode
  AND [利用規約表示区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('makerCode', $makerCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * アスピット利用規約同意処理
     *
     * @param string $shiiresakiCode 仕入先CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateForAgree(string $shiiresakiCode)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_仕入先] SET
    [利用規約表示区分] = 2
WHERE [仕入先CD] = :shiiresakiCode
  AND [利用規約表示区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $shiiresakiCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * アスピット利用規約同意処理（ログオンユーザがメーカーの場合）
     *
     * @param string $makerCode ASPITﾒｰｶｰCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateForAgreeByMaker(string $makerCode)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_ﾒｰｶｰ] SET
    [利用規約表示区分] = 2
WHERE [ASPITﾒｰｶｰCD] = :makerCode
  AND [利用規約表示区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('makerCode', $makerCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ユーザ情報による、制限ログオン用AspitID生成＆[Z_ログオン情報_制限]への登録処理
     *
     * @param array $userInfo ユーザ情報の配列
     * @return string 制限ログオン用AspitID
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException         AspitID生成失敗時
     */
    public function restrictedLogon(array $userInfo): string
    {
        $dao = new AspitAuthDao($this->info);
        return $dao->insertZ_LogonInformation_Restricted_ByUserInfo(TermOfServiceDao::RESTRICTED_LOGON_KEY, $userInfo, '0');
    }
}
