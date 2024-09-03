<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use Exception;

/**
 * Aspitのログオン認証用コンポーネント用のDAOクラス
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.10  No.17_081 新サーバー移行作業 (s-823) メニュー定義の存在チェックにFCModeの考慮を追加。 by 吉村
 * @version  Rev 18.4.12  No.17_081 新サーバー移行作業 (s-823) CXD NEXTシステムのログオン対応で「selectCxdNextUserInfoListByRequestData()」を追加 by 吉村
 * @version  Rev 18.6.20  No.18_014 ポータル機能強化・ユーザログオンの実装 by 吉村
 * @version  Rev 18.8.8   No.17_001 勤怠大改修PJ_1次（s-682） deleteZ_LogonInformationRestricted()の追加。 by 吉村
 * @version  Rev 18.8.10  No.18_027 【ウオクニ】(s-845、s-857、s-869) selectExistMenuDefinition()に引数を追加。 by 吉村
 * @version  Rev 18.10.16 No.17_088 勤怠大改修PJ_2次（s-682） insertZ_LogonInformation_Restricted_ByUserInfo()の追加。 by 吉村
 * @version  Rev 18.10.16 No.17_088 勤怠大改修PJ_2次（s-682） selectTenpoPassAuthorizeInfo()、selectTenpoPass()の追加。 by 吉村
 * @version  Rev 18.12.21 No.17_088 勤怠大改修PJ_2次（s-682） selectExistMenuDefinition()の修正・6文字の$programIdは5文字でチェックする。 by 吉村
 * @version  Rev 19.9.25  No.18_015 軽減税率対応(s-57) selectExistMenuDefinition()に例外対応追加 by 吉村
 * @version  Rev 20.8.12  No.33 【インテック様案件】メニュー刷新に伴うリダイレクト処理追加（s-982） by 鈴木
 * @version  Rev 23.2.10  V2A9-478 ユーザー利用端末判定処理追加対応（s-1218） by 吉村
 * @version  Rev 23.9.2   V2A9-1013 商品情報検索 ユーザ判定仕様の変更（s-1313） by 村山
 */
class AspitAuthDao extends BaseAspitDao
{

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit業務基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    //region ログオン処理用
    //region ユーザ情報取得処理
    /**
     * ユーザ情報取得処理。
     *
     * @param array $requestData リクエスト情報
     * @return array ユーザ情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectUserInfoByRequestData(array $requestData): array
    {
        switch ($requestData['logonPageType']) {
            case AspitPath::PORTAL_TFS:
                return $this->selectUserInfoByTfsUserId($requestData['UserID']);
            case AspitPath::PORTAL_P:
                return $this->selectUserInfoByPocketUserId($requestData['UserID']);
            default:
                return $this->selectUserInfoByUserIdAndKigyoCode($requestData['UserID'], $requestData['KigyoCD']);
        }
    }

    /**
     * (SSO用)ユーザ情報取得処理。
     *
     * @param array $requestData リクエスト情報
     * @return array ユーザ情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectSSOUserInfoByRequestData(array $requestData): array
    {
        switch ($requestData['ssoUserIDHenkan']) {
            case '1':
                //ユーザ変換あり
                return $this->selectUserInfoBySSOUserIdAndKigyoCode($requestData['ssoUserID'], $requestData['ssoKigyoCd']);
            case '0':
                //ユーザ変換なし
                return $this->selectUserInfoByUserIdAndKigyoCode($requestData['ssoUserID'], $requestData['ssoKigyoCd']);
            default:
                //到達しないはず
                throw new AspitException('ssoUserIDHenkan=0,1以外 は ログオン不可');
        }
    }

    /**
     * ユーザ情報取得処理。
     *
     * @param string $userId    ユーザID
     * @param string $kigyoCode 企業CD
     * @return array ユーザ情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectUserInfoByUserIdAndKigyoCode(string $userId, string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_ユーザ].[ﾕｰｻﾞID] AS ユーザID
,[M_ユーザ].[企業CD]
,[M_ユーザ].[店舗CD]
,ISNULL([M_ユーザ].[企業名称], ' ') AS 企業名称
,ISNULL([M_ユーザ].[店舗名称], ' ') AS 店舗名称
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], ' ') AS ユーザ名
,ISNULL([M_ユーザ].[ﾊﾟｽﾜｰﾄﾞ], ' ') AS パスワード
,[M_ユーザ].[利用者区分]
,ISNULL([M_ユーザ].[IPｱﾄﾞﾚｽ], '') AS IPアドレス
,ISNULL([M_ユーザ].[urlcheck], '') AS urlcheck
 FROM [M_ユーザ] WITH(NOLOCK)
 WHERE [M_ユーザ].[ﾕｰｻﾞID] = :userId
 AND [M_ユーザ].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        $row = $stmt->selectFirstRow();
        $stmt = NULL;
        return $row;
    }

    /**
     * ユーザ情報取得処理（FDBメニュー・トーホーフードサービス（portal_tfs）向け画面用）。
     *
     * @param string $userId ユーザID
     * @return array ユーザ情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    private function selectUserInfoByTfsUserId(string $userId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_FDBﾕｰｻﾞ].[ﾕｰｻﾞID] AS ユーザID
,[M_FDBﾕｰｻﾞ].[企業CD]
,0 AS 店舗CD
,[M_FDBﾕｰｻﾞ].[企業名称] AS 企業名称
,'' AS 店舗名称
,[M_FDBﾕｰｻﾞ].[ﾕｰｻﾞ名] AS ユーザ名
,[M_FDBﾕｰｻﾞ].[ﾊﾟｽﾜｰﾄﾞ] AS パスワード
,[M_FDBﾕｰｻﾞ].[利用者区分]
,ISNULL([M_FDBﾕｰｻﾞ].[IPｱﾄﾞﾚｽ], '') AS IPアドレス
,'' AS urlcheck
 FROM [M_FDBﾕｰｻﾞ] WITH(NOLOCK)
 WHERE [M_FDBﾕｰｻﾞ].[ﾕｰｻﾞID] = :userId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $userId);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        $row = $stmt->selectFirstRow();
        $stmt = NULL;
        return $row;
    }

    /**
     * ユーザ情報取得処理（ポケットフーズ（portal_p）向け用）。
     *
     * @param string $userId ユーザID
     * @return array ユーザ情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    private function selectUserInfoByPocketUserId(string $userId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_ユーザ].[ﾕｰｻﾞID] AS ユーザID
,[M_ユーザ].[企業CD]
,[M_ユーザ].[店舗CD]
,ISNULL([M_ユーザ].[企業名称], ' ') AS 企業名称
,ISNULL([M_ユーザ].[店舗名称], ' ') AS 店舗名称
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], ' ') AS ユーザ名
,ISNULL([M_ユーザ].[ﾊﾟｽﾜｰﾄﾞ], ' ') AS パスワード
,[M_ユーザ].[利用者区分]
,ISNULL([M_ユーザ].[IPｱﾄﾞﾚｽ], '') AS IPアドレス
,ISNULL([M_ユーザ].[urlcheck], '') AS urlcheck
 FROM [M_ユーザ] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [M_個別ﾒﾆｭｰ] WITH(NOLOCK)
 WHERE [M_個別ﾒﾆｭｰ].[企業CD] = [M_ユーザ].[企業CD]
 AND [M_個別ﾒﾆｭｰ].[備考] = 'ポケットフーズ用'
)
 AND [M_ユーザ].[ﾕｰｻﾞID] = :userId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $userId);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        $row = $stmt->selectFirstRow();
        $stmt = NULL;
        return $row;
    }


    /**
     * ユーザ情報取得処理（ユーザ変換あり）。
     *
     * @param string $ssoUserId SSOユーザID
     * @param string $kigyoCode 企業CD
     * @return array ユーザ情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    private function selectUserInfoBySSOUserIdAndKigyoCode(string $ssoUserId, string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_ユーザ].[ﾕｰｻﾞID] AS ユーザID
     , [M_ユーザ].[企業CD]
     , [M_ユーザ].[店舗CD]
     , ISNULL([M_ユーザ].[企業名称], '') AS 企業名称
     , ISNULL([M_ユーザ].[店舗名称], '') AS 店舗名称
     , ISNULL([M_ユーザ].[ﾕｰｻﾞ名], '') AS ユーザ名
     , ISNULL([M_ユーザ].[ﾊﾟｽﾜｰﾄﾞ], '') AS パスワード
     , [M_ユーザ].[利用者区分]
     , ISNULL([M_ユーザ].[IPｱﾄﾞﾚｽ], '') AS IPアドレス
     , ISNULL([M_ユーザ].[urlcheck], '') AS urlcheck
  FROM [M_ユーザ] WITH(NOLOCK)
  LEFT JOIN [MT_環境設定_SSOﾕｰｻﾞ変換] WITH(NOLOCK)
    ON [MT_環境設定_SSOﾕｰｻﾞ変換].[企業CD] = [M_ユーザ].[企業CD]
   AND [MT_環境設定_SSOﾕｰｻﾞ変換].[ﾕｰｻﾞID] = [M_ユーザ].[ﾕｰｻﾞID]
 WHERE [MT_環境設定_SSOﾕｰｻﾞ変換].[企業CD] = :kigyoCode
   AND [MT_環境設定_SSOﾕｰｻﾞ変換].[POSTﾕｰｻﾞID] = :ssoUserId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('ssoUserId', $ssoUserId);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        $row = $stmt->selectFirstRow();
        $stmt = NULL;
        return $row;
    }

    /**
     * CXD NEXTのユーザ情報リスト取得処理。
     *
     * メモ：紛らわしいが、[M_ユーザ].[CXDネクストSSO使用区分]は『0:使用する　1:使用しない』
     *
     * @param array $requestData リクエスト情報
     * @return array ユーザ情報の配列のリスト（1行だけ取得が正常だがそのまま返却）。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectCxdNextUserInfoListByRequestData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_ユーザ].[ﾕｰｻﾞID] AS ユーザID
,[M_ユーザ].[企業CD]
,[M_ユーザ].[店舗CD]
,ISNULL([M_ユーザ].[企業名称], ' ') AS 企業名称
,ISNULL([M_ユーザ].[店舗名称], ' ') AS 店舗名称
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], ' ') AS ユーザ名
,ISNULL([M_ユーザ].[ﾊﾟｽﾜｰﾄﾞ], ' ') AS パスワード
,[M_ユーザ].[利用者区分]
,ISNULL([M_ユーザ].[IPｱﾄﾞﾚｽ], '') AS IPアドレス
,ISNULL([M_ユーザ].[urlcheck], '') AS urlcheck
 FROM [M_ユーザ] WITH(NOLOCK)
 WHERE [M_ユーザ].[CXDネクストSSO使用区分] = 0
 AND [M_ユーザ].[CXDネクスト顧客CD] = :CCODE
 AND [M_ユーザ].[CXDネクスト店舗CD] = :SCODE
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('CCODE', $requestData['CCODE']);
        $stmt->bindStrValue('SCODE', $requestData['SCODE']);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion

    /**
     * [M_個別ﾒﾆｭｰ]の存在チェック処理（ポケットフーズ（portal_p）向け用）。
     *
     * @param string $kigyoCode 企業CD
     * @param string $userId    ﾕｰｻﾞID
     * @return bool レコードありの場合true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistMasterPocketMenu(string $kigyoCode, string $userId): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_個別ﾒﾆｭｰ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND ([ﾕｰｻﾞID] = :userId OR [ﾕｰｻﾞID] = '0')
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('userId', $userId);

        //存在チェック
        return $stmt->selectExistData();
    }

    //region SSO用

    /**
     * SSO使用区分, SSO遷移先URL取得処理。
     *
     * @param array $requestData リクエスト情報
     * @return array SSO使用区分とSSO遷移先URLの配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectSSOInfoByRequestData(array $requestData): array
    {
        //SQL構築
        if ($requestData['ssoUrlKbn'] === '') {
            $sql = <<<SQL
SELECT SSO使用区分
     , SSO遷移先URL
  FROM [M_環境設定_ﾎﾟｰﾀﾙ_基本設定] WITH(NOLOCK)
 WHERE 利用者区分 = :ssoKigyoKbn
   AND 企業CD = :ssoKigyoCd
   AND ｼｽﾃﾑID = :ssoSystemId
SQL;
        } else {
            $sql = <<<SQL
SELECT 基本設定.SSO使用区分
     , CASE WHEN IsNull(特殊設定.SSO遷移先URL, '') = ''
            THEN 基本設定.SSO遷移先URL
            ELSE 特殊設定.SSO遷移先URL
        END AS SSO遷移先URL
  FROM [M_環境設定_ﾎﾟｰﾀﾙ_基本設定] AS 基本設定 WITH(NOLOCK)
  LEFT JOIN
       [M_環境設定_ﾎﾟｰﾀﾙ_SSO特殊遷移先] AS 特殊設定 WITH(NOLOCK)
    ON 基本設定.企業CD = 特殊設定.企業CD
   AND 基本設定.ｼｽﾃﾑID = 特殊設定.ｼｽﾃﾑID
   AND 特殊設定.遷移先区分 = :ssoUrlKbn
 WHERE 基本設定.利用者区分 = :ssoKigyoKbn
   AND 基本設定.企業CD = :ssoKigyoCd
   AND 基本設定.ｼｽﾃﾑID = :ssoSystemId
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($requestData['ssoUrlKbn'] === '') {
            $stmt->bindIntValue('ssoKigyoKbn', $requestData['ssoKigyoKbn']);
            $stmt->bindIntValue('ssoKigyoCd', $requestData['ssoKigyoCd']);
            $stmt->bindIntValue('ssoSystemId', $requestData['ssoSystemId']);
        } else {
            $stmt->bindIntValue('ssoUrlKbn', $requestData['ssoUrlKbn']);
            $stmt->bindIntValue('ssoKigyoKbn', $requestData['ssoKigyoKbn']);
            $stmt->bindIntValue('ssoKigyoCd', $requestData['ssoKigyoCd']);
            $stmt->bindIntValue('ssoSystemId', $requestData['ssoSystemId']);
        }
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        $row = $stmt->selectFirstRow();
        $stmt = NULL;
        return $row;
    }

    /**
     * ポータル使用区分取得処理。
     *
     * @param array $requestData リクエスト情報
     * @return string ポータル使用区分。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectSSOPortalKbnByRequestData(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT IsNull(MAX(ﾎﾟｰﾀﾙ使用区分), 0) AS ﾎﾟｰﾀﾙ使用区分
  FROM (SELECT ﾎﾟｰﾀﾙ使用区分
          FROM MNT_環境設定_ﾎﾟｰﾀﾙ_遷移
         WHERE ｼｽﾃﾑID = 3
           AND 企業区分 = 0
           AND 設定企業CD = 0
           AND 遷移先URL = (SELECT SSO遷移先URL
                              FROM M_環境設定_ﾎﾟｰﾀﾙ_基本設定
                             WHERE 利用者区分 = :ssoKigyoKbn_1
                               AND 企業CD = :ssoKigyoCd_1
                               AND ｼｽﾃﾑID = :ssoSystemId_1
                           )
           AND NOT EXISTS
                           (SELECT *
                              FROM MNT_環境設定_ﾎﾟｰﾀﾙ_遷移
                             WHERE ｼｽﾃﾑID = 3
                               AND 企業区分 = :ssoKigyoKbn_2
                               AND 設定企業CD = :ssoKigyoCd_2
                           )
         UNION
        SELECT ﾎﾟｰﾀﾙ使用区分
          FROM MNT_環境設定_ﾎﾟｰﾀﾙ_遷移
         WHERE ｼｽﾃﾑID = 3
           AND 企業区分 = :ssoKigyoKbn_3
           AND 設定企業CD = :ssoKigyoCd_3
           AND 遷移先URL = (SELECT SSO遷移先URL
                              FROM M_環境設定_ﾎﾟｰﾀﾙ_基本設定
                             WHERE 利用者区分 = :ssoKigyoKbn_4
                               AND 企業CD = :ssoKigyoCd_4
                               AND ｼｽﾃﾑID = :ssoSystemId_2
                           )
       ) AS TMP
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('ssoKigyoKbn_1', $requestData['ssoKigyoKbn']);
        $stmt->bindIntValue('ssoKigyoKbn_2', $requestData['ssoKigyoKbn']);
        $stmt->bindIntValue('ssoKigyoKbn_3', $requestData['ssoKigyoKbn']);
        $stmt->bindIntValue('ssoKigyoKbn_4', $requestData['ssoKigyoKbn']);
        $stmt->bindIntValue('ssoKigyoCd_1', $requestData['ssoKigyoCd']);
        $stmt->bindIntValue('ssoKigyoCd_2', $requestData['ssoKigyoCd']);
        $stmt->bindIntValue('ssoKigyoCd_3', $requestData['ssoKigyoCd']);
        $stmt->bindIntValue('ssoKigyoCd_4', $requestData['ssoKigyoCd']);
        $stmt->bindIntValue('ssoSystemId_1', $requestData['ssoSystemId']);
        $stmt->bindIntValue('ssoSystemId_2', $requestData['ssoSystemId']);
        //ﾎﾟｰﾀﾙ使用区分の取得
        $data = $stmt->selectFirstData();
        $stmt = NULL;
        return $data;
    }
    //endregion

    /**
     * AspitID生成＆[Z_ログオン情報]への登録処理。
     *
     * @param array  $userInfo     ユーザ情報の配列。
     * @param int    $deviceNumber デバイス定数
     * @param string $ssoLogonID   SSOログオンID
     * @return string 生成したAspitID。
     * @throws AspitException DBエラー発生時および、AspitID生成失敗時。
     */
    public function insertZ_LogonInformation(array $userInfo, int $deviceNumber, string $ssoLogonID): string
    {
        $aspitID = '';

        for ($xIdx = 0; $aspitID == '' && $xIdx < 10; $xIdx++) {
            //AspitID生成
            $aspitID = $this->createAspitID($userInfo);

            //SQL構築
            $sql = <<<SQL
MERGE INTO [Z_ログオン情報] USING
(SELECT
 :AspitID AS [AspitID]
,:GlobalIp AS [GrobalIP]
,CONVERT(nvarchar(256), :UserAgent) AS [UserAgent]
,:LogonId AS [Session_LogonId]
,:UserName AS [Session_UserName]
,:ComType AS [Session_ComType]
,:ComCD AS [Session_ComCD]
,:ComName AS [Session_ComName]
,:BrcCD AS [Session_BrcCD]
,:BrcName AS [Session_BrcName]
,:DeviceNumber AS [Session_DeviceNumber]
,:SSOLogonID AS [Session_SSOLogonID]
) AS TMP
 ON TMP.[AspitID] = [Z_ログオン情報].[AspitID]
 WHEN NOT MATCHED THEN
 INSERT
([AspitID]
,[GrobalIP]
,[UserAgent]
,[Session_LogonId]
,[Session_UserName]
,[Session_ComType]
,[Session_ComCD]
,[Session_ComName]
,[Session_BrcCD]
,[Session_BrcName]
,[Session_DeviceNumber]
,[Session_WK_ComType]
,[Session_WK_ComCD]
,[Session_WK_ComName]
,[Session_WK_BrcCD]
,[Session_WK_BrcName]
,[Session_SSOLogonID]
) VALUES
(TMP.[AspitID]
,TMP.[GrobalIP]
,TMP.[UserAgent]
,TMP.[Session_LogonId]
,TMP.[Session_UserName]
,TMP.[Session_ComType]
,TMP.[Session_ComCD]
,TMP.[Session_ComName]
,TMP.[Session_BrcCD]
,TMP.[Session_BrcName]
,TMP.[Session_DeviceNumber]
,TMP.[Session_ComType]
,TMP.[Session_ComCD]
,TMP.[Session_ComName]
,TMP.[Session_BrcCD]
,TMP.[Session_BrcName]
,TMP.[Session_SSOLogonID]
);
SQL;
            $secChUaModel = env('HTTP_SEC_CH_UA_MODEL');
            if ($secChUaModel) {
                $xUserAgent = sprintf("%s\t%s", $secChUaModel, env('HTTP_USER_AGENT'));
            } else {
                $xUserAgent = env('HTTP_USER_AGENT');
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('AspitID', $aspitID);
            $stmt->bindStrValue('GlobalIp', env('REMOTE_ADDR'));
            $stmt->bindStrValue('UserAgent', $xUserAgent);
            $stmt->bindStrValue('LogonId', $userInfo['ユーザID']);
            $stmt->bindStrValue('UserName', $userInfo['ユーザ名']);
            $stmt->bindIntValue('ComType', $userInfo['利用者区分']);
            $stmt->bindIntValue('ComCD', $userInfo['企業CD']);
            $stmt->bindStrValue('ComName', $userInfo['企業名称']);
            $stmt->bindIntValue('BrcCD', $userInfo['店舗CD']);
            $stmt->bindStrValue('BrcName', $userInfo['店舗名称']);
            $stmt->bindStrValue('DeviceNumber', (string)$deviceNumber);
            $stmt->bindStrValue('SSOLogonID', $ssoLogonID);
            //UPDATE実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount === 0) {
                //AspitID衝突？AspitID生成からリトライ
                $aspitID = '';
            }
        }
        if ($aspitID == '') {
            //リトライオーバー
            throw new AspitException('AspitID生成に失敗しました。');
        }
        return $aspitID;
    }

    /**
     * AspitID生成処理。
     *
     * @param array $userInfo ユーザ情報。
     * @return string AspitID
     */
    private function createAspitID(array $userInfo): string
    {
        return $this->createAspitIdByComCodeAndUserId($userInfo['企業CD'], $userInfo['ユーザID']);
    }

    /**
     * [Z_ログオン情報_ASP拡張]の登録処理。
     * KokubuGroupTypeの場合、0：国分ｸﾞﾙｰﾌﾟ 1：国分ｸﾞﾙｰﾌﾟ外 (sso.aspより取得)
     * @param string  $aspitID  AspitID
     * @param string  $key      [Z_ログオン情報_ASP拡張].[キー]
     * @param string  $value    [Z_ログオン情報_ASP拡張].[値]
     * @return int 登録件数
     * @throws AspitException DBエラー発生時および、AspitID生成失敗時。
     */
    public function insertZ_LogonInformation_ASPExpansion(string $aspitID, string $key, string $value): int
    {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [Z_ログオン情報_ASP拡張] ([AspitID], [キー], [値])
VALUES (:AspitID, :sessionKey, :sessionValue)
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('AspitID', $aspitID);
            $stmt->bindStrValue('sessionKey', $key);
            $stmt->bindStrValue('sessionValue', $value);
            //INSERT実行
            return $stmt->executeSql();
    }

    /**
     * AspitID生成処理。
     *
     * @param string $logonComCode 企業CD
     * @param string $logonUserId  ユーザID
     * @return string AspitID
     */
    private function createAspitIdByComCodeAndUserId(string $logonComCode, string $logonUserId)
    {
        $currentTimeString = date_create('now')->format(DateTimeUtility::TIME_STRING_FORMAT);
        $baseString = $currentTimeString . $logonComCode . $logonUserId;
        //60 文字の文字列に変換
        return password_hash($baseString, PASSWORD_BCRYPT);
    }

    /**
     * [Z_ログオン情報_制限]の削除処理。
     *
     * ※この関数は発生したエラーを無視する。
     *
     * @param string $restrictedAspitId 制限ログオン用AspitID
     * @return int 削除行数
     */
    public function deleteZ_LogonInformationRestricted(string $restrictedAspitId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
DELETE FROM [dbo].[Z_ログオン情報_制限]
 WHERE [dbo].[Z_ログオン情報_制限].[AspitID] = :AspitID
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('AspitID', $restrictedAspitId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (Exception $e) {
            $this->logger->debug('[Z_ログオン情報_制限]の削除エラー（処理続行）');
            $this->logger->debug($e->getTraceAsString());
            return 0;
        }
    }

    /**
     * 操作監視履歴登録処理。
     *
     * @param string $aspitID  AspitID。
     * @param array  $userInfo ユーザ情報の配列。
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertWZ_OperationMonitorHistory(string $aspitID, array $userInfo): int
    {
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);
        //SQL構築(事前削除)
        $sql = <<<SQL
DELETE FROM [dbo].[WZ_操作監視履歴]
 WHERE [dbo].[WZ_操作監視履歴].[SESSIONID] = :AspitID
 AND [dbo].[WZ_操作監視履歴].[作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('AspitID', $aspitID);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //DELETE実行
        $stmt->executeSql();
        $stmt = NULL;

        //SQL構築(INSERT)
        /** @noinspection SpellCheckingInspection 「GrobalIP」はスペルミスだがDB項目なのでやむなし */
        $sql = <<<SQL
INSERT INTO [WZ_操作監視履歴]
([SESSIONID]
,[作成日時]
,[検索完了]
,[企業CD]
,[店舗CD]
,[ProgramID]
,[ﾕｰｻﾞID]
,[GrobalIP]
,[UserAgent]
) VALUES
(:AspitID
,:createDateTime_1
,:createDateTime_2
,:kigyoCode
,:tenpoCode
,:serverName
,:userId
,:GlobalIp
,:UserAgent
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('AspitID', $aspitID);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $userInfo['企業CD']);
        if ($userInfo['利用者区分'] === UserType::ASPIT) {
            $stmt->bindIntValue('tenpoCode', 0);
        } else {
            $stmt->bindIntValue('tenpoCode', $userInfo['店舗CD']);
        }
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindStrValue('userId', $userInfo['ユーザID']);
        $stmt->bindStrValue('GlobalIp', env('REMOTE_ADDR'));
        $stmt->bindStrValue('UserAgent', env('HTTP_USER_AGENT'));
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * ログオン失敗履歴登録処理。
     *
     * @param array $logonRequest ['sessionId' => PHPのセッションID,'kigyoCode' => 企業CD,'tenpoCode' => 店舗CD,'userId' => ユーザID]
     * @return int
     */
    public function insertL_LogonFailureHistory(array $logonRequest): int
    {
        //SQL構築
        /** @noinspection SpellCheckingInspection 「GrobalIP」はスペルミスだがDB項目なのでやむなし */
        $sql = <<<SQL
INSERT INTO [L_ログオン失敗履歴]
([SESSIONID]
,[作成日時]
,[企業CD]
,[店舗CD]
,[ProgramId]
,[ﾕｰｻﾞID]
,[GrobalIP]
,[CXDネクスト顧客CD]
,[CXDネクスト店舗CD]
) VALUES
(:sessionId
,:createDateTime
,:kigyoCode
,:tenpoCode
,:serverName
,:userId
,:GlobalIp
,:CCODE
,:SCODE
)
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('sessionId', $logonRequest['sessionId']);
            $stmt->bindStrValue('createDateTime', date_create('now')->format(DateTimeUtility::DATE_TIME));
            $stmt->bindIntValue('kigyoCode', $logonRequest['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $logonRequest['tenpoCode']);
            $stmt->bindStrValue('serverName', gethostname());
            $stmt->bindStrValue('userId', $logonRequest['userId']);
            $stmt->bindStrValue('GlobalIp', env('REMOTE_ADDR'));
            $stmt->bindStrValue('CCODE', $logonRequest['CCODE']);
            $stmt->bindStrValue('SCODE', $logonRequest['SCODE']);
            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            return $rowCount;
        } catch (AspitException $e) {
            //ignore
            return 0;
        }
    }
    //endregion

    //region ログオフ処理用
    /**
     * [Z_ログオン情報]からのAspitID削除処理。
     *
     * @param string $aspitID AspitID。
     * @return int
     * @throws AspitException DBエラー発生時。
     */
    public function deleteZ_LogonInformation(string $aspitID): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[Z_ログオン情報]
 WHERE [dbo].[Z_ログオン情報].[AspitID] = :AspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('AspitID', $aspitID);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [Z_ログオン情報_制限]からのレコード削除処理。
     *
     * @param string $restrictedAspitId 制限ログオン用AspitID。
     * @return int
     * @throws AspitException DBエラー発生時。
     */
    public function deleteZ_LogonInformation_Restricted(string $restrictedAspitId): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[Z_ログオン情報_制限]
 WHERE [dbo].[Z_ログオン情報_制限].[AspitID] = :restrictedAspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('restrictedAspitId', $restrictedAspitId);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
    //endregion

    //region ログオンチェック処理用
    /**
     * ログオン情報取得処理。
     *
     * @param string $aspitID AspitID。
     * @return array ログオン情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectLogonInfoByAspitId(string $aspitID): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [AspitID]
,[Session_LogonId]
,[Session_UserName]
,[Session_ComType]
,[Session_ComCD]
,[Session_ComName]
,[Session_BrcCD]
,[Session_BrcName]
,[Session_DeviceNumber]
,[Session_Admin_LogonID]
,[Session_Admin_UserName]
,[Session_Admin_ComType]
,[Session_Admin_ComCD]
,[Session_Admin_ComName]
,[Session_Admin_BrcCD]
,[Session_Admin_BrcName]
,[Session_WK_ComType]
,[Session_WK_ComCD]
,[Session_WK_ComName]
,[Session_WK_BrcCD]
,[Session_WK_BrcName]
,[Session_SSOLogonID]
 FROM [Z_ログオン情報]
 WHERE [AspitID] = :AspitID
 AND [有効期限日時] > GETDATE()
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('AspitID', $aspitID);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        $row = $stmt->selectFirstRow();
        $stmt = NULL;
        return $row;
    }

    /**
     * [Z_ログオン情報]テーブルの最終アクセス日時の更新処理。
     *
     * @param string $aspitID   AspitID。
     * @param string $kigyoCode 簡単ログオン時、企業CD
     * @param string $userId    簡単ログオン時、ユーザID
     * @return int 更新レコード数
     * @throws AspitException DBエラー発生時。
     */
    public function updateLastAccessTimeLogonTable(string $aspitID, string $kigyoCode = '', string $userId = ''): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_ログオン情報] SET
 [最終アクセス日時] = GETDATE()
 WHERE [AspitID] = :AspitID
 AND [有効期限日時] > GETDATE()
SQL;
        if ($kigyoCode && $userId) {
            $sql .= ' AND [Session_ComCD] = :kigyoCode';
            $sql .= ' AND [Session_LogonId] = :userId';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('AspitID', $aspitID);
        if ($kigyoCode && $userId) {
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('userId', $userId);
        }
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
    //endregion

    //region 制限ログオンチェック処理用
    /**
     * 制限ログオン用AspitID指定による、ログオン情報取得処理。
     *
     * @param string $restrictedAspitId 制限ログオン用AspitID。
     * @return array ログオン情報の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectLogonInfoByRestrictedAspitId(string $restrictedAspitId)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [AspitID]
,[Session_LogonId]
,[Session_UserName]
,[Session_ComType]
,[Session_ComCD]
,[Session_ComName]
,[Session_BrcCD]
,[Session_BrcName]
,[Session_DeviceNumber]
,[Session_Admin_LogonID]
,[Session_Admin_UserName]
,[Session_Admin_ComType]
,[Session_Admin_ComCD]
,[Session_Admin_ComName]
,[Session_Admin_BrcCD]
,[Session_Admin_BrcName]
,[Session_WK_ComType]
,[Session_WK_ComCD]
,[Session_WK_ComName]
,[Session_WK_BrcCD]
,[Session_WK_BrcName]
,[Session_SSOLogonID]
 FROM [Z_ログオン情報_制限]
 WHERE [AspitID] = :restrictedAspitId
 AND [有効期限日時] > GETDATE()
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('restrictedAspitId', $restrictedAspitId);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }

    /**
     * [Z_ログオン情報_制限]テーブルの最終アクセス日時の更新処理。
     *
     * @param string $restrictedAspitId  制限ログオン用AspitID。
     * @param string $restrictedLogonKey 制限ログオンキー
     * @return int 更新レコード数
     * @throws AspitDatabaseException
     */
    public function updateLastAccessTimeLogonRestrictedTable(string $restrictedAspitId, string $restrictedLogonKey)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_ログオン情報_制限] SET
 [最終アクセス日時] = GETDATE()
 WHERE [AspitID] = :restrictedAspitId
 AND [制限ログオンキー] = :restrictedLogonKey
 AND [有効期限日時] > GETDATE()
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('restrictedAspitId', $restrictedAspitId);
        $stmt->bindStrValue('restrictedLogonKey', $restrictedLogonKey);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * 制限ログオン用AspitID生成＆[Z_ログオン情報_制限]への登録処理。
     *
     * @param string $restrictedLogonKey 制限ログオンキー
     * @return string 制限ログオン用AspitID。
     * @throws AspitException DBエラー発生時および、AspitID生成失敗時。
     */
    public function insertZ_LogonInformation_Restricted(string $restrictedLogonKey)
    {
        $restrictedAspitId = '';
        $aspitSession = $this->getAspitSession();

        for ($xIdx = 0; $restrictedAspitId == '' && $xIdx < 10; $xIdx++) {
            //制限ログオン用AspitID生成
            $restrictedAspitId = $this->createAspitIdByComCodeAndUserId($aspitSession->logonComCode(), $aspitSession->logonUserId());

            //SQL構築
            /** @noinspection SpellCheckingInspection 「GrobalIP」はスペルミスだがDB項目なのでやむなし */
            $sql = <<<SQL
MERGE INTO [Z_ログオン情報_制限] USING
(SELECT
 :restrictedAspitId AS AspitID
,:restrictedLogonKey AS 制限ログオンキー
,[GrobalIP]
,[UserAgent]
,[Session_LogonId]
,[Session_UserName]
,[Session_ComType]
,[Session_ComCD]
,[Session_ComName]
,[Session_BrcCD]
,[Session_BrcName]
,[Session_DeviceNumber]
,[Session_Admin_LogonID]
,[Session_Admin_UserName]
,[Session_Admin_ComType]
,[Session_Admin_ComCD]
,[Session_Admin_ComName]
,[Session_Admin_BrcCD]
,[Session_Admin_BrcName]
,[Session_WK_ComType]
,[Session_WK_ComCD]
,[Session_WK_ComName]
,[Session_WK_BrcCD]
,[Session_WK_BrcName]
,[Session_SSOLogonID]
 FROM [Z_ログオン情報]
 WHERE [AspitID] = :aspitId
) AS TMP
 ON TMP.[AspitID] = [Z_ログオン情報_制限].[AspitID]
 WHEN NOT MATCHED THEN
 INSERT
([AspitID]
,[制限ログオンキー]
,[GrobalIP]
,[UserAgent]
,[Session_LogonId]
,[Session_UserName]
,[Session_ComType]
,[Session_ComCD]
,[Session_ComName]
,[Session_BrcCD]
,[Session_BrcName]
,[Session_DeviceNumber]
,[Session_Admin_LogonID]
,[Session_Admin_UserName]
,[Session_Admin_ComType]
,[Session_Admin_ComCD]
,[Session_Admin_ComName]
,[Session_Admin_BrcCD]
,[Session_Admin_BrcName]
,[Session_WK_ComType]
,[Session_WK_ComCD]
,[Session_WK_ComName]
,[Session_WK_BrcCD]
,[Session_WK_BrcName]
,[Session_SSOLogonID]
) VALUES
(TMP.[AspitID]
,TMP.[制限ログオンキー]
,TMP.[GrobalIP]
,TMP.[UserAgent]
,TMP.[Session_LogonId]
,TMP.[Session_UserName]
,TMP.[Session_ComType]
,TMP.[Session_ComCD]
,TMP.[Session_ComName]
,TMP.[Session_BrcCD]
,TMP.[Session_BrcName]
,TMP.[Session_DeviceNumber]
,TMP.[Session_Admin_LogonID]
,TMP.[Session_Admin_UserName]
,TMP.[Session_Admin_ComType]
,TMP.[Session_Admin_ComCD]
,TMP.[Session_Admin_ComName]
,TMP.[Session_Admin_BrcCD]
,TMP.[Session_Admin_BrcName]
,TMP.[Session_WK_ComType]
,TMP.[Session_WK_ComCD]
,TMP.[Session_WK_ComName]
,TMP.[Session_WK_BrcCD]
,TMP.[Session_WK_BrcName]
,TMP.[Session_SSOLogonID]
);
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('restrictedAspitId', $restrictedAspitId);
            $stmt->bindStrValue('restrictedLogonKey', $restrictedLogonKey);
            $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount === 0) {
                //AspitID衝突？制限ログオン用AspitID生成からリトライ
                $restrictedAspitId = '';
            }
        }
        if ($restrictedAspitId == '') {
            //リトライオーバー
            throw new AspitException('制限ログオン用AspitID生成に失敗しました。');
        }
        return $restrictedAspitId;
    }

    /**
     * ユーザ情報による、制限ログオン用AspitID生成＆[Z_ログオン情報_制限]への登録処理。
     *
     * 当面はローカルタイムレコーダー用。
     *
     * @param string $restrictedLogonKey 制限ログオンキー
     * @param array  $userInfo           ユーザ情報の配列。
     * @param string $longTimeSession    長時間セッションの指定（'0':デフォルト(10080分＝168時間＝7日)、'9':約190年(100,000,000分)）
     * @return string 制限ログオン用AspitID。
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException         AspitID生成失敗時
     */
    public function insertZ_LogonInformation_Restricted_ByUserInfo(string $restrictedLogonKey, array $userInfo, string $longTimeSession)
    {
        $restrictedAspitId = '';
        $aspitSession = $this->getAspitSession();
        switch ($longTimeSession) {
            case '9':
                //100,000,000分≒1,666,666時間≒69444日≒190年
                $effectiveDurationMinutes = 100000000;
                break;
            default:
                //10080分＝168時間＝7日
                $effectiveDurationMinutes = 10080;
                break;
        }

        for ($xIdx = 0; $restrictedAspitId == '' && $xIdx < 10; $xIdx++) {
            //制限ログオン用AspitID生成
            $restrictedAspitId = $this->createAspitIdByComCodeAndUserId($aspitSession->logonComCode(), $aspitSession->logonUserId());

            //SQL構築
            $sql = <<<SQL
MERGE INTO [Z_ログオン情報_制限] USING
(SELECT
 :restrictedAspitId AS AspitID
,:restrictedLogonKey AS 制限ログオンキー
,:effectiveDurationMinutes AS 有効期間_分
,:GlobalIp AS [GrobalIP]
,CONVERT(nvarchar(256), :UserAgent) AS [UserAgent]
,:LogonId AS [Session_LogonId]
,:UserName AS [Session_UserName]
,:ComType AS [Session_ComType]
,:ComCD AS [Session_ComCD]
,:ComName AS [Session_ComName]
,:BrcCD AS [Session_BrcCD]
,:BrcName AS [Session_BrcName]
) AS TMP
 ON TMP.[AspitID] = [Z_ログオン情報_制限].[AspitID]
 WHEN NOT MATCHED THEN
 INSERT
([AspitID]
,[制限ログオンキー]
,[有効期間_分]
,[GrobalIP]
,[UserAgent]
,[Session_LogonId]
,[Session_UserName]
,[Session_ComType]
,[Session_ComCD]
,[Session_ComName]
,[Session_BrcCD]
,[Session_BrcName]
,[Session_WK_ComType]
,[Session_WK_ComCD]
,[Session_WK_ComName]
,[Session_WK_BrcCD]
,[Session_WK_BrcName]
) VALUES
(TMP.[AspitID]
,TMP.[制限ログオンキー]
,TMP.[有効期間_分]
,TMP.[GrobalIP]
,TMP.[UserAgent]
,TMP.[Session_LogonId]
,TMP.[Session_UserName]
,TMP.[Session_ComType]
,TMP.[Session_ComCD]
,TMP.[Session_ComName]
,TMP.[Session_BrcCD]
,TMP.[Session_BrcName]
,TMP.[Session_ComType]
,TMP.[Session_ComCD]
,TMP.[Session_ComName]
,TMP.[Session_BrcCD]
,TMP.[Session_BrcName]
);
SQL;
            $secChUaModel = env('HTTP_SEC_CH_UA_MODEL');
            if ($secChUaModel) {
                $xUserAgent = sprintf("%s\t%s", $secChUaModel, env('HTTP_USER_AGENT'));
            } else {
                $xUserAgent = env('HTTP_USER_AGENT');
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('restrictedAspitId', $restrictedAspitId);
            $stmt->bindStrValue('restrictedLogonKey', $restrictedLogonKey);
            $stmt->bindIntValue('effectiveDurationMinutes', $effectiveDurationMinutes);
            $stmt->bindStrValue('GlobalIp', env('REMOTE_ADDR'));
            $stmt->bindStrValue('UserAgent', $xUserAgent);
            $stmt->bindStrValue('LogonId', $userInfo['ユーザID']);
            $stmt->bindStrValue('UserName', $userInfo['ユーザ名']);
            $stmt->bindIntValue('ComType', $userInfo['利用者区分']);
            $stmt->bindIntValue('ComCD', $userInfo['企業CD']);
            $stmt->bindStrValue('ComName', $userInfo['企業名称']);
            $stmt->bindIntValue('BrcCD', $userInfo['店舗CD']);
            $stmt->bindStrValue('BrcName', $userInfo['店舗名称']);
            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount === 0) {
                //AspitID衝突？制限ログオン用AspitID生成からリトライ
                $restrictedAspitId = '';
            }
        }
        if ($restrictedAspitId == '') {
            //リトライオーバー
            throw new AspitException('制限ログオン用AspitID生成に失敗しました。');
        }
        return $restrictedAspitId;
    }
    //endregion

    //region 画面利用可否チェック処理用
    /**
     * メニュー定義の存在チェック処理。
     *
     * @param string $fcMode    FCMode
     * @param string $programId プログラムID
     * @return bool メニュー定義のレコード有無
     * @throws AspitDatabaseException
     */
    public function selectExistMenuDefinition(string $fcMode, string $programId = ''): bool
    {
        if ($programId) {
            $programIdLike = $this->formatToFuzzySearch($programId);
        } else {
            $programId = $this->info->getProgramId();
            if (strlen($programId) === 6) {
                switch ($programId) {
                    case 'tkr040':
                    case 'tkr041':
                    case 'tkr042':
                        //末尾ID違いで別プログラムとなっている定義ミスプログラム
                        $programIdLike = $this->formatToFuzzySearch($programId);
                        break;
                    default:
                        //通常は末尾違いを同一プログラムと見なす
                        $programIdLike = $this->formatToFuzzySearch(substr($programId, 0, 5));
                        break;
                }
            } else {
                //Thf020Controllerから呼ばれる
                $programIdLike = $this->formatToFuzzySearch($programId);
            }
        }
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_ﾒﾆｭｰ定義] WITH(NOLOCK)
 WHERE [M_ﾒﾆｭｰ定義].[GPID] = :logonUserType_1
 AND [M_ﾒﾆｭｰ定義].[LinkURL] LIKE :programIdLike_1
 AND NOT [M_ﾒﾆｭｰ定義].[LinkURL] LIKE '%fcmode%'
 AND NOT [M_ﾒﾆｭｰ定義].[LinkURL] LIKE '%.asp%'
 AND EXISTS
(SELECT * FROM [M_ﾒﾆｭｰ管理] WITH(NOLOCK)
 WHERE [M_ﾒﾆｭｰ管理].[企業CD] = :logonComCode_1
 AND [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID] = :logonUserId_1
 AND [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号] = [M_ﾒﾆｭｰ定義].[ﾒﾆｭｰID]
)
 AND NOT EXISTS
(SELECT * FROM [M_未使用PGﾒﾆｭｰ] WITH(NOLOCK)
 WHERE [M_未使用PGﾒﾆｭｰ].[企業CD] = :logonComCode_2
 AND [M_未使用PGﾒﾆｭｰ].[ﾕｰｻﾞID] = :logonUserId_2
 AND [M_未使用PGﾒﾆｭｰ].[GPID] = [M_ﾒﾆｭｰ定義].[GPID]
 AND [M_未使用PGﾒﾆｭｰ].[ﾒﾆｭｰID] = [M_ﾒﾆｭｰ定義].[ﾒﾆｭｰID]
 AND [M_未使用PGﾒﾆｭｰ].[LinkURL] LIKE :programIdLike_2
 AND NOT [M_未使用PGﾒﾆｭｰ].[LinkURL] LIKE '%fcmode%'
 AND NOT [M_未使用PGﾒﾆｭｰ].[LinkURL] LIKE '%.asp%'
 AND [M_未使用PGﾒﾆｭｰ].[表示ﾌﾗｸﾞ] = 0
)
SQL;
        if ($fcMode !== FcMode::NORMAL) {
            //FcMode::NORMALの場合は、[LinkURL] に 「fcmode」を含まない
            //FcMode::NORMAL以外の場合は、[LinkURL] に 「fcmode=$fcMode」を含む
            $sql = str_replace("AND NOT [M_ﾒﾆｭｰ定義].[LinkURL] LIKE '%fcmode%'", 'AND [M_ﾒﾆｭｰ定義].[LinkURL] LIKE :fcModeLike_1', $sql);
            $sql = str_replace("AND NOT [M_未使用PGﾒﾆｭｰ].[LinkURL] LIKE '%fcmode%'", 'AND [M_未使用PGﾒﾆｭｰ].[LinkURL] LIKE :fcModeLike_2', $sql);
        }
        if ($programId === 'thf01p') {
            //TODO: thf01pのPHP化までの例外措置
            $sql = str_replace("AND NOT [M_ﾒﾆｭｰ定義].[LinkURL] LIKE '%.asp%'", '', $sql);
            $sql = str_replace("AND NOT [M_未使用PGﾒﾆｭｰ].[LinkURL] LIKE '%.asp%'", '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $aspitSession = $this->info->getAspitSession();
        $logonComCode = $aspitSession->logonComCode();
        $logonUserId = $aspitSession->logonUserId();
        $logonUserType = $aspitSession->logonUserType();
        $stmt->bindStrValue('logonComCode_1', $logonComCode);
        $stmt->bindStrValue('logonComCode_2', $logonComCode);
        $stmt->bindStrValue('logonUserId_1', $logonUserId);
        $stmt->bindStrValue('logonUserId_2', $logonUserId);
        $stmt->bindStrValue('logonUserType_1', $logonUserType);
        $stmt->bindStrValue('programIdLike_1', $programIdLike);
        $stmt->bindStrValue('programIdLike_2', $programIdLike);
        if ($fcMode !== FcMode::NORMAL) {
            $fcModeLike = $this->formatToFuzzySearch('fcmode=' . $fcMode);
            $stmt->bindStrValue('fcModeLike_1', $fcModeLike);
            $stmt->bindStrValue('fcModeLike_2', $fcModeLike);
        }

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 画面使用権限チェックの要否情報取得処理。
     *
     * @param string $programId プログラムID
     * @return array            画面使用権限チェックの要否情報
     *                          [
     *                          '画面使用権限チェック不要フラグ' => '店舗単位のパスワードも企業単位のパスワードも未定義の場合チェック不要',
     *                          '画面使用権限チェック要否'       => '店舗・画面単位のレコード有無',
     *                          ]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectTenpoPassAuthorizeInfo(string $programId): array
    {
        $result = [
            '画面使用権限チェック不要フラグ' => false,
            '画面使用権限チェック要否'    => false,
        ];

        //SQL構築（パスワード定義チェック）
        $sql = <<<SQL
SELECT * FROM [M_画面使用権限_パスワード] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode_1
 AND [店舗CD] = :workBrcCode_1
 AND [パスワード] >= ''

UNION ALL

SELECT * FROM [M_画面使用権限_パスワード] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode_2
 AND [店舗CD] = 0
 AND [パスワード] >= ''
 AND NOT EXISTS
(SELECT * FROM [M_画面使用権限_店舗画面管理] AS 店舗単位 WITH(NOLOCK)
 WHERE 店舗単位.[企業CD] = [M_画面使用権限_パスワード].[企業CD]
 AND 店舗単位.[店舗CD] = :workBrcCode_2
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $aspitSession = $this->info->getAspitSession();
        $workComCode = $aspitSession->workComCode();
        $workBrcCode = $aspitSession->workBrcCode();
        $stmt->bindStrValue('workComCode_1', $workComCode);
        $stmt->bindStrValue('workComCode_2', $workComCode);
        $stmt->bindStrValue('workBrcCode_1', $workBrcCode);
        $stmt->bindStrValue('workBrcCode_2', $workBrcCode);
        $result['画面使用権限チェック不要フラグ'] = !($stmt->selectExistData());

        if ($result['画面使用権限チェック不要フラグ']) {
            return $result;
        }

        //SQL構築（プログラムID定義チェック）
        $sql = <<<SQL
SELECT * FROM [M_画面使用権限_店舗画面管理] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode_1
 AND [店舗CD] = :workBrcCode_1
 AND [ProgramId] = :programId_1

UNION ALL

SELECT * FROM [M_画面使用権限_店舗画面管理] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode_2
 AND [店舗CD] = 0
 AND [ProgramId] = :programId_2
 AND NOT EXISTS
(SELECT * FROM [M_画面使用権限_店舗画面管理] AS 店舗単位 WITH(NOLOCK)
 WHERE 店舗単位.[企業CD] = [M_画面使用権限_店舗画面管理].[企業CD]
 AND 店舗単位.[店舗CD] = :workBrcCode_2
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $programIdPrefix = subStr($programId, 0, 5);
        $stmt->bindStrValue('workComCode_1', $workComCode);
        $stmt->bindStrValue('workComCode_2', $workComCode);
        $stmt->bindStrValue('workBrcCode_1', $workBrcCode);
        $stmt->bindStrValue('workBrcCode_2', $workBrcCode);
        $stmt->bindStrValue('programId_1', $programIdPrefix);
        $stmt->bindStrValue('programId_2', $programIdPrefix);
        $result['画面使用権限チェック要否'] = $stmt->selectExistData();
        return $result;
    }

    /**
     * 画面使用権限チェック用の店舗パスワード取得処理。
     *
     * @param string $programId プログラムID
     * @return string 画面使用権限チェック用の店舗パスワード
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectTenpoPass(
        /** @noinspection PhpUnusedParameterInspection */
        string $programId): string
    {
        //SQL構築（パスワード定義チェック）
        $sql = <<<SQL
SELECT TOP 1 [パスワード]
 FROM [M_画面使用権限_パスワード] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [店舗CD] IN (0, :workBrcCode)
 AND [パスワード] >= ''
 ORDER BY
 [店舗CD] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $aspitSession = $this->info->getAspitSession();
        $workComCode = $aspitSession->workComCode();
        $workBrcCode = $aspitSession->workBrcCode();
        $stmt->bindStrValue('workComCode', $workComCode);
        $stmt->bindStrValue('workBrcCode', $workBrcCode);
        //単一項目取得用
        return $stmt->selectFirstData();
    }
    //endregion

    //region ログオン情報更新時用
    /**
     * [Z_ログオン情報]テーブルのセッション値の更新処理。
     *
     * @return int 更新レコード数
     * @throws AspitException DBエラー発生時。
     */
    public function updateSessionValuesLogonTable(): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_ログオン情報] SET
 [Session_LogonId] = :logonUserId
,[Session_UserName] = :logonUserName
,[Session_ComType] = :logonUserType
,[Session_ComCD] = :logonComCode
,[Session_ComName] = :logonComName
,[Session_BrcCD] = :logonBrcCode
,[Session_BrcName] = :logonBrcName
,[Session_DeviceNumber] = :deviceNumber
,[Session_Admin_LogonID] = :adminUserId
,[Session_Admin_UserName] = :adminUserName
,[Session_Admin_ComType] = :adminUserType
,[Session_Admin_ComCD] = :adminComCode
,[Session_Admin_ComName] = :adminComName
,[Session_Admin_BrcCD] = :adminBrcCode
,[Session_Admin_BrcName] = :adminBrcName
,[Session_WK_ComType] = :workUserType
,[Session_WK_ComCD] = :workComCode
,[Session_WK_ComName] = :workComName
,[Session_WK_BrcCD] = :workBrcCode
,[Session_WK_BrcName] = :workBrcName
,[Session_SSOLogonID] = :ssoLogonID
 WHERE [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserName', $aspitSession->logonUserName());
        $stmt->bindStrValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindStrValue('logonComCode', $aspitSession->logonComCode());
        $stmt->bindStrValue('logonComName', $aspitSession->logonComName());
        $stmt->bindStrValue('logonBrcCode', $aspitSession->logonBrcCode());
        $stmt->bindStrValue('logonBrcName', $aspitSession->logonBrcName());
        /** @noinspection PhpDeprecationInspection 共通処理なのでdeviceNumber()参照可 */
        $stmt->bindStrValue('deviceNumber', $aspitSession->deviceNumber());
        $stmt->bindStrValue('adminUserId', $aspitSession->adminUserId());
        $stmt->bindStrValue('adminUserName', $aspitSession->adminUserName());
        $stmt->bindStrValue('adminUserType', $aspitSession->adminUserType());
        $stmt->bindStrValue('adminComCode', $aspitSession->adminComCode());
        $stmt->bindStrValue('adminComName', $aspitSession->adminComName());
        $stmt->bindStrValue('adminBrcCode', $aspitSession->adminBrcCode());
        $stmt->bindStrValue('adminBrcName', $aspitSession->adminBrcName());
        $stmt->bindStrValue('workUserType', $aspitSession->workUserType());
        $stmt->bindStrValue('workComCode', $aspitSession->workComCode());
        $stmt->bindStrValue('workComName', $aspitSession->workComName());
        $stmt->bindStrValue('workBrcCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('workBrcName', $aspitSession->workBrcName());
        $stmt->bindStrValue('ssoLogonID', $aspitSession->ssoLogonID());
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
    //endregion

    //region 作業ユーザ情報取得用
    /**
     * 作業ユーザ（企業）情報取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array 作業ユーザ情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectWorkUserInfo_Kigyo(string $kigyoCode, string $tenpoCode): array
    {
        if ($tenpoCode === '0') {
            //SQL構築
            $sql = <<<SQL
SELECT
 3 AS 利用者区分
,[M_企業].[企業CD]
,[M_企業].[企業略称]
,0 AS 店舗CD
,'選択なし' AS 店舗名称
 FROM [M_企業] WITH(NOLOCK)
 WHERE [M_企業].[企業CD] = :kigyoCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 CASE WHEN [M_店舗].[店舗区分] = 1 THEN 3 ELSE 4 END AS 利用者区分
,[M_企業].[企業CD]
,[M_企業].[企業略称]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
 FROM [M_企業] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業].[企業CD]
 WHERE [M_企業].[企業CD] = :kigyoCode
 AND [M_店舗].[店舗CD] = :tenpoCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }

    /**
     * 作業ユーザ（仕入先）情報取得処理。
     *
     * @param string $shiiresakiCode 仕入先CD
     * @param string $eigyoshoCode   営業所CD
     * @return array 作業ユーザ情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectWorkUserInfo_Shiiresaki(string $shiiresakiCode, string $eigyoshoCode)
    {
        if ($eigyoshoCode === '0') {
            //SQL構築
            $sql = <<<SQL
SELECT
 2 AS 利用者区分
,[M_仕入先].[仕入先CD]
,[M_仕入先].[仕入先略称]
,0 AS 営業所CD
,'選択なし' AS 営業所名称
 FROM [M_仕入先] WITH(NOLOCK)
 WHERE [M_仕入先].[仕入先CD] = :shiiresakiCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 2 AS 利用者区分
,[M_仕入先].[仕入先CD]
,[M_仕入先].[仕入先略称]
,[M_仕入先営業所].[営業所CD]
,[M_仕入先営業所].[営業所名称]
 FROM [M_仕入先] WITH(NOLOCK)
 INNER JOIN [M_仕入先営業所] WITH(NOLOCK)
 ON [M_仕入先営業所].[仕入先CD] = [M_仕入先].[仕入先CD]
 WHERE [M_仕入先].[仕入先CD] = :shiiresakiCode
 AND [M_仕入先営業所].[営業所CD] = :eigyoshoCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
            $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        }
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }

    /**
     * 作業ユーザ（メーカー）情報取得処理。
     *
     * @param string $makerCode メーカーCD
     * @return array 作業ユーザ情報の配列。
     * @throws AspitException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectWorkUserInfo_Maker(string $makerCode)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 6 AS 利用者区分
,[M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]
,[M_ﾒｰｶｰ].[ﾒｰｶｰ略称]
,0 AS 店舗CD
,'' AS 店舗名称
 FROM [M_ﾒｰｶｰ] WITH(NOLOCK)
 WHERE [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $makerCode);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }
    //endregion

    //selectAndGetDeviceNumber()を追加
    use DeviceDaoTrait;
}
