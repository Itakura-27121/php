<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage\Dao;

//インポート
use App\Common\Enum\UserType;
use App\Common\Enum\Food\Uriage\UploadHistoryDisplayKubun;
use App\Common\Exception\AspitException;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;

/**
 * 「売上データアップロード」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
class Tafc20Dao extends BaseAspitFoodDao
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
     * ログオン企業CDの返却。
     *
     * @return string ログオン企業CD。
     */
    public function getWorkComCode(): string
    {
        return $this->getAspitSession()->workComCode();
    }

    /**
     * ログオン店舗CDの数値型返却。
     *
     * @return string ログオン店舗CD。
     */
    public function getWorkBrcCode(): string
    {
        return $this->getAspitSession()->workBrcCode();
    }

    /**
     * ログオンユーザIDの返却。
     *
     * @return string ログオンユーザID。
     */
    public function getLogonUserId(): string
    {
        return $this->getAspitSession()->logonUserId();
    }

    /**
     * Aspit管理者か否かの返却。
     *
     * @return bool Aspit管理者の場合True。
     */
    public function isAspit(): bool
    {
        return ($this->getAspitSession()->logonUserType() === UserType::ASPIT);
    }

    /**
     * 店舗ユーザログインか否かの返却。
     *
     * @return bool 店舗ユーザログインの場合True。
     */
    public function isTenpo(): bool
    {
        return ($this->getAspitSession()->workUserType() === UserType::TENPO);
    }

    /**
     * M_売上基本 存在チェック処理
     *
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistUriageBaseMaster(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
 FROM [M_売上基本] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * アップロード処理中データ存在チェック
     *
     * @param  mixed $vMinutes 実行日時の抽出対象分数
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistLUploadLogF_Processing($vMinutes): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上] WITH(NOLOCK)
 WHERE [実行ﾕｰｻﾞID] = :executeUserId
   AND 処理ｽﾃｰﾀｽ < 100
   AND 実行日時 > :ExecuteDateTimeFrom
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('executeUserId', $this->getLogonUserId());
        $stmt->bindStrValue('ExecuteDateTimeFrom', date_create_immutable("now -{$vMinutes} minutes")->format(DateTimeUtility::DATE_TIME));
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 売上データULパターン情報 取得処理
     * ([MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別]の情報と、それに紐づく企業設定有無のフラグを取得する)
     *
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectList_uriageDataUploadPattern(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別].ﾃﾞｰﾀ種別
  , [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別].ﾃﾞｰﾀ種別名
  , [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別].表示順
  , [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別].作業ﾌｫﾙﾀﾞ名 
  , CASE WHEN [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ].企業CD IS NOT NULL 
          THEN 1 ELSE 0 END AS 企業設定フラグ
FROM
  [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別] WITH (NOLOCK) 
  LEFT JOIN [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ] WITH (NOLOCK) 
    ON [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別].ﾃﾞｰﾀ種別 = [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ].ﾃﾞｰﾀ種別 
    AND [M_売上ﾃﾞｰﾀULﾊﾟﾀｰﾝ].企業CD = :kigyoCode
ORDER BY 
    [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別].表示順
  , [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別].ﾃﾞｰﾀ種別
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());

        //データ取得
        return $stmt->selectArrayData();
    }


    /**
     * L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上 登録処理
     *
     * @return string
     * @throws AspitException DBエラー発生時
     */
    public function insertLUploadUriage(): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上] ( 
    [実行ﾕｰｻﾞID]
  , [企業CD]
  , [店舗CD]
  , [ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分]
) 
VALUES ( 
    :executeUserId
  , :kigyoCode
  , :tenpoCode
  , :administratorExecuteKubun
) 
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('executeUserId', $this->getLogonUserId());
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('tenpoCode', $this->getWorkBrcCode());
        $stmt->bindIntValue('administratorExecuteKubun'
            , ($this->isAspit() ? UploadHistoryDisplayKubun::DISPLAY_ADMIN_ONLY : UploadHistoryDisplayKubun::DISPLAY_ALL_USER));

        //INSERT実行
        $stmt->executeSql();

        //挿入された最後のID値を返す(@@IDENTIFY)
        return $this->conn->lastInsertId();
    }

    /**
     * L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上_ﾃﾞｰﾀ種別詳細 登録処理
     *
     * @param  mixed  $shoriId          処理ID
     * @param  int    $dataKind         データ種別
     * @param  string $filePhysicalPath 物理ファイルのフルパス(=処理対象ﾌｧｲﾙﾊﾟｽ)
     * @param  string $fileLogicalName  論理ファイル名(=ULﾌｧｲﾙ名)
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertLUploadUriageDetail($shoriId, $dataKind, $filePhysicalPath, $fileLogicalName): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上_ﾃﾞｰﾀ種別詳細] ( 
  [処理ID]
  , [ﾃﾞｰﾀ種別]
  , [処理対象ﾌｧｲﾙﾊﾟｽ]
  , [ULﾌｧｲﾙ名]
) 
VALUES ( 
  :shoriId
  , :dataKind
  , :shoriFilePath
  , :ULFileName
) 
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('dataKind', $dataKind);
        $stmt->bindStrValue('shoriFilePath', $filePhysicalPath);
        $stmt->bindStrValue('ULFileName', $fileLogicalName);

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * バッチ起動失敗時、[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上] の処理ｽﾃｰﾀｽを更新
     *
     * @param string $shoriId 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function updateShoriLogToError(string $shoriId)
    {
        //SQL構築
        $sql = <<< SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上]
   SET [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', (int)$shoriId);
            //UPDATE実行
            $stmt->executeSql();
            $stmt = NULL;
        } catch (AspitException $e) {
            throw $e;
        }

        return;
    }

    /**
     * バッチ起動失敗時、[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上] の処理ｽﾃｰﾀｽを更新
     *
     * @param string $shoriId 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function updateShoriLogDetailToError(string $shoriId)
    {
        //SQL構築
        $sql = <<< SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上_ﾃﾞｰﾀ種別詳細]
   SET [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', (int)$shoriId);
            //UPDATE実行
            $stmt->executeSql();
            $stmt = NULL;
        } catch (AspitException $e) {
            throw $e;
        }

        return;
    }

    /**
     * L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上 および L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上_ﾃﾞｰﾀ種別詳細 取得処理
     *
     * @param int $displayCountRecently 取得件数指定(直近何回分)
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectLUploadLogDetailForView02(int $displayCountRecently): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ﾛｸﾞ.処理ID
  ,ﾛｸﾞ.実行日時
  ,ﾛｸﾞ.実行ﾕｰｻﾞID 
  ,ﾃﾞｰﾀ種別MNT.ﾃﾞｰﾀ種別名
  ,ﾛｸﾞ詳細.ULﾌｧｲﾙ名
  ,ﾛｸﾞ詳細.ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名
  ,ﾛｸﾞ詳細.処理ｽﾃｰﾀｽ
  ,ﾛｸﾞ詳細.UL行数
  ,ﾛｸﾞ詳細.正常取込行数
  ,ﾛｸﾞ詳細.ｴﾗｰ行数
  ,ﾛｸﾞ詳細.更新店舗数
  ,ﾛｸﾞ詳細.更新対象日数
  ,ﾛｸﾞ詳細.更新結果ﾌｧｲﾙ名
  ,ﾛｸﾞ詳細件数.詳細件数 
FROM
  L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上 ﾛｸﾞ 
  CROSS JOIN (SELECT :kigyoCode AS 企業CD, :tenpoCode AS 店舗CD) AS パラメータ 
  LEFT JOIN L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上_ﾃﾞｰﾀ種別詳細 ﾛｸﾞ詳細 
    ON ﾛｸﾞ.処理ID = ﾛｸﾞ詳細.処理ID 
  LEFT JOIN [MNT_売上ﾃﾞｰﾀUL_ﾃﾞｰﾀ種別] ﾃﾞｰﾀ種別MNT 
    ON ﾃﾞｰﾀ種別MNT.ﾃﾞｰﾀ種別 = ﾛｸﾞ詳細.ﾃﾞｰﾀ種別     
  LEFT JOIN ( 
    SELECT 処理ID, COUNT(*) AS 詳細件数 
    FROM L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上_ﾃﾞｰﾀ種別詳細
    GROUP BY 処理ID
  ) ﾛｸﾞ詳細件数
    ON ﾛｸﾞ.処理ID = ﾛｸﾞ詳細件数.処理ID 
WHERE ﾛｸﾞ.企業CD = パラメータ.企業CD 
  AND ﾛｸﾞ.店舗CD = パラメータ.店舗CD 
  AND ﾛｸﾞ.ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分 = 1
  AND NOT EXISTS ( 
    SELECT COUNT(*) 
    FROM L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上 TMPﾛｸﾞ 
    WHERE TMPﾛｸﾞ.企業CD = パラメータ.企業CD 
      AND TMPﾛｸﾞ.店舗CD = パラメータ.店舗CD 
      AND TMPﾛｸﾞ.ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分 = 1
      AND TMPﾛｸﾞ.処理ID > ﾛｸﾞ.処理ID 
    HAVING COUNT(*) >= :displayCountRecently
  ) 
ORDER BY 
    ﾛｸﾞ.処理ID DESC
  , ﾃﾞｰﾀ種別MNT.表示順
  , ﾃﾞｰﾀ種別MNT.ﾃﾞｰﾀ種別
SQL;
        // 管理者ログオンの場合は、全ﾕｰｻﾞおよび管理者のみの表示のどちらもを表示する
        if ($this->isAspit()) {
            $sql = str_replace('ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分 = ' . UploadHistoryDisplayKubun::DISPLAY_ALL_USER
                , 'ｱｯﾌﾟﾛｰﾄﾞ履歴表示区分 <> ' . UploadHistoryDisplayKubun::DISPLAY_NONE, $sql);
        }
        // 店舗ログインでない（または管理者ログインの）場合は店舗を指定しない
        if (!$this->isTenpo() || $this->isAspit()) {
            $sql = str_replace(' AND ﾛｸﾞ.店舗CD = パラメータ.店舗CD ', '', $sql);
            $sql = str_replace(' AND TMPﾛｸﾞ.店舗CD = パラメータ.店舗CD ', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getWorkComCode());
        $stmt->bindIntValue('tenpoCode', $this->getWorkBrcCode());
        $stmt->bindIntValue('displayCountRecently', $displayCountRecently);


        //データ取得
        $data = $stmt->selectArrayData();

        $tempShoriId = 0;
        foreach ($data as $key => $row) {
            if ($row["処理ID"] !== $tempShoriId) {
                $data[$key]["処理ID単位先頭ﾌﾗｸﾞ"] = "1";
            } else {
                $data[$key]["処理ID単位先頭ﾌﾗｸﾞ"] = "0";
            }
            $tempShoriId = $row["処理ID"];

            /* フォーマットエラーの場合は、UL行数以降の項目について空白とする */
            if ($row["処理ｽﾃｰﾀｽ"] === "102") {
                $data[$key]["UL行数"] = "";
                $data[$key]["正常取込行数"] = "";
                $data[$key]["ｴﾗｰ行数"] = "";
                $data[$key]["更新店舗数"] = "";
                $data[$key]["更新対象日数"] = "";
                $data[$key]["更新結果ﾌｧｲﾙ名"] = "";
            }
        }

        return $data;
    }

}
