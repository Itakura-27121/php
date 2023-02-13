<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\HakkoStatus;
use App\Common\Enum\Food\Seikyu\NyuryokuKbn;
use App\Common\Enum\Food\Seikyu\UketoriStatus;
use App\Common\Enum\Food\Seikyu\ModuleKind;
use App\Common\Enum\Food\Seikyu\ApprobalFlowUseKbn;
use Cake\Utility\Text;
use PDO;

/**
 * 請求書一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 田井中
 */
class Ashw017Dao extends BaseSeikyuDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
        //$this->kigyoCode = $this->getAspitSession()->workComCode();
    }

    /*
    * M_企業仕入先 取得処理
    *
    *
    * @return array 仕入先CD=>仕入先略称のリスト
    * @throws AspitException DBエラー発生時
    */
    public function getUketoriList(): array
    {
        //SQL構築
        $sql = <<<SQL

 SELECT
     [K].[受取先階層1CD]
    ,[M].[名称]
 FROM [dbo].[M_請求書契約] K WITH (NOLOCK)
 INNER JOIN [dbo].[M_請求階層1] M
 ON [K].[受取先利用者区分] = [M].[利用者区分]
 AND [K].[受取先階層1CD] = [M].[階層1CD]
 WHERE [K].[利用者区分] = :userType
 AND [K].[階層1CD] = :kigyoCD
 SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $stmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());

        //データ取得
        $data = $stmt->selectArrayData();
        $ret = [];
        foreach($data as $item) {
            $ret[$item['受取先階層1CD']] = $item['名称'];
        }
        return $ret;
    }

    /**
     * 営業所 取得処理
     *
     *
     * @return array 営業所リスト
     * @throws AspitException DBエラー発生時
     */
    public function getEigyosyoList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
     [階層2CD]
    ,[名称]
FROM [dbo].[M_請求階層2] WITH (NOLOCK)
WHERE
    [利用者区分] = :userType
AND [階層1CD] = :kigyoCD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $stmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());
        //データ取得
        $data = $stmt->selectArrayData();
        $ret = [];
        foreach($data as $item) {
            $ret[$item['階層2CD']] = $item['名称'];
        }
        return $ret;
    }

    /**
     * 店舗マスタ取得処理
     *
     *
     * @return array 店舗リスト
     * @throws AspitException DBエラー発生時
     */
    public function getTenpoList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [KE].[受取先階層1CD] AS 階層1CD
    ,[SC].[階層2CD]
    ,[SC].[名称]
FROM
    [dbo].[M_請求階層2] SC WITH(NOLOCK)
    INNER JOIN
        [dbo].[M_請求書契約] KE
    ON  [SC].[利用者区分] = [KE].[受取先利用者区分]
    AND [SC].[階層1CD] = [KE].[受取先階層1CD]
WHERE
    [KE].[利用者区分] = :userType
AND [KE].[階層1CD] = :kigyoCD
ORDER BY
    [SC].[利用者区分]
    ,[SC].[階層1CD]
    ,[SC].[階層2CD]

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        //ログインユーザで企業CD制限
        $stmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $stmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());

        //データ取得
        $data = $stmt->selectArrayData();

        return $data;
    }


    /**
     * 部門マスタ取得処理
     *
     *
     * @return array 店舗リスト
     * @throws AspitException DBエラー発生時
     */
    public function getBumonList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [KE].[受取先階層1CD] AS 階層1CD
    ,[SC].[階層2CD]
    ,[SC].[階層3CD]
    ,[SC].[名称]
FROM [dbo].[M_請求階層3] SC WITH(NOLOCK)
    INNER JOIN
        [dbo].[M_請求書契約] KE
    ON  [SC].[利用者区分] = [KE].[受取先利用者区分]
    AND [SC].[階層1CD] = [KE].[受取先階層1CD]
WHERE
    [KE].[利用者区分] = :userType
AND [KE].[階層1CD] = :kigyoCD
ORDER BY
    [SC].[利用者区分]
    ,[SC].[階層1CD]
    ,[SC].[階層2CD]
    ,[SC].[階層3CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $stmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());
        //データ取得
        $data = $stmt->selectArrayData();
        return $data;
    }

    /**
     * ユーザマスタ取得処理
     *
     *
     * @return array ﾕｰｻﾞｰマスタリスト
     * @throws AspitException DBエラー発生時
     */
    public function geUserList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
     [ﾕｰｻﾞID]
    ,[ﾕｰｻﾞ名]
FROM [dbo].[M_ユーザ] WITH (NOLOCK)
WHERE [ﾕｰｻﾞID] = :loginUser
AND   [企業CD] = :kaiso1Cd
AND   [店舗CD] = :kaiso2Cd
AND   ISNULL([ﾕｰｻﾞ名],'') <> ''
UNION ALL
SELECT
     [ﾕｰｻﾞID]
    ,[ﾕｰｻﾞ名]
FROM [dbo].[M_ユーザ] WITH (NOLOCK)
WHERE [ﾕｰｻﾞID] <> :loginUser_Other
AND   [企業CD] = :kaiso1Cd_Other
AND   [店舗CD] = :kaiso2Cd_Other
AND   ISNULL([ﾕｰｻﾞ名],'') <> ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ﾕｰｻﾞID
        $stmt->bindStrValue('loginUser', $this->getAspitSession()->logonUserId());
        //企業CD
        $stmt->bindStrValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //店舗CD
        $stmt->bindStrValue('kaiso2Cd', $this->getAspitSession()->workBrcCode());
        //ﾕｰｻﾞID他ユーザ取得）
        $stmt->bindStrValue('loginUser_Other', $this->getAspitSession()->logonUserId());
        //企業CD（他ユーザ取得）
        $stmt->bindStrValue('kaiso1Cd_Other', $this->getAspitSession()->workComCode());
        //店舗CD（他ユーザ取得）
        $stmt->bindStrValue('kaiso2Cd_Other', $this->getAspitSession()->workBrcCode());
        //データ取得
        $data = $stmt->selectArrayData();
        $ret = [];
        foreach($data as $item) {
            $ret[$item['ﾕｰｻﾞID']] = $item['ﾕｰｻﾞ名'];
        }
        return $ret;
    }


    /**
     * 請求データ取得 取得処理
     *
     * @param array $arrSearchParams 検索条件
     * @param PagingItem $pagingData ページング情報
     * @return PagingItem ページング情報
     * @throws AspitException DBエラー発生時
     */
    public function selectSeikyuData(array $arrSearchParams, PagingItem $pagingData): PagingItem
    {
        //ヒアドキュメント内に定数を展開
        $_ = function($s){return $s;};

        //SQL構築
        $sql = <<<SQL
SELECT
    T.[請求書番号]
    ,T.[改訂番号]
    ,T.[利用者区分]
    ,T.[階層1CD]
    ,T.[階層2CD]
    ,T.[階層3CD]
    ,T.[階層2CD] AS '営業所コード'
    ,T.[受取先階層1CD] AS '受取側発行先コード'
    ,T.[受取先階層2CD] AS '受取側店舗コード'
    ,T.[受取先階層3CD] AS '受取側部門コード'
    ,CASE WHEN ISNULL(T.[発行元階層2名称],'') = '' THEN VMH.階層2名称 ELSE T.[発行元階層2名称] END AS '営業所名'
    ,CASE WHEN ISNULL(T.[受取先階層1名称],'') = '' THEN VMU.階層1名称 ELSE T.[受取先階層1名称] END AS '発行先名'
    ,CASE WHEN ISNULL(T.[受取先階層2名称],'') = '' THEN VMU.階層2名称 ELSE T.[受取先階層2名称] END AS '店舗名'
    ,CASE WHEN ISNULL(T.[受取先階層3名称],'') = '' THEN VMU.階層3名称 ELSE T.[受取先階層3名称] END AS '部門名'
    ,FORMAT(T.[公開日時],'yyyy/MM/dd') AS '発行日'
    ,CASE WHEN IsDate( CONVERT(varchar,T.[請求締日]) ) = '0'
    THEN    Null
    ELSE    FORMAT(CONVERT(datetime,CONVERT(varchar,T.[請求締日])),'yyyy/MM/dd')
    END AS 締日
    ,CASE WHEN IsDate( CONVERT(varchar,T.[入金期限]) ) = '0'
    THEN    Null
    ELSE    FORMAT(CONVERT(datetime,CONVERT(varchar,T.[入金期限])),'yyyy/MM/dd')
    END AS 入金期限
	,CONVERT(varchar,FORMAT(T.[請求金額], '#,###')) AS '請求金額'
    ,CASE WHEN ISNULL(T.[添付ﾌｧｲﾙUUID1],'') = ''
          AND  ISNULL(T.[添付ﾌｧｲﾙUUID2],'') = ''
          AND  ISNULL(T.[添付ﾌｧｲﾙUUID3],'') = ''
          AND  ISNULL(T.[添付ﾌｧｲﾙUUID4],'') = ''
          AND  ISNULL(T.[添付ﾌｧｲﾙUUID5],'') = ''
          THEN '無'
      ELSE    '有'
     END AS '添付資料有無'
    ,CASE WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::UNTREATED)} THEN '未処理'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::APPROVAL)} THEN '承認中'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::APPROVED)} THEN '承認完了'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::RELEASE_WAIT)} THEN '公開待ち'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::RELEASE)} THEN '公開'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::SEND_BACK)} THEN '差戻'
      ELSE    ''
    END AS '発行処理状況'
    ,CASE WHEN  T.[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::RELEASE_UNREAD)} THEN '未読'
          WHEN  T.[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::RELEASE_READ)} THEN '既読'
          WHEN  T.[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::SEND_BACK_HAKKO)} THEN '発行元へ差戻'
      ELSE    ''
    END AS '受取処理状況'
    FROM [T_請求] AS T
    LEFT OUTER JOIN [VM_請求階層] AS VMH
        ON T.[利用者区分] = VMH.[利用者区分]
        AND T.[階層1CD] = VMH.[階層1CD]
        AND T.[階層2CD] = VMH.[階層2CD]
        AND T.[階層3CD] = VMH.[階層3CD]
        AND VMH.[企業情報参照階層] IS NOT NULL
    LEFT OUTER JOIN [VM_請求階層] AS VMU
        ON T.[受取先利用者区分] = VMU.[利用者区分]
        AND T.[受取先階層1CD] = VMU.[階層1CD]
        AND T.[受取先階層2CD] = VMU.[階層2CD]
        AND T.[受取先階層3CD] = VMU.[階層3CD]
        AND VMU.[企業情報参照階層] IS NOT NULL
    LEFT OUTER JOIN [T_承認ﾌﾛｰ] AS FL
        ON T.[請求書番号] = FL.[請求書番号]
        AND FL.[種別] = 1
        AND T.[階層1CD] = FL.[階層1CD]
        AND T.[利用者区分] = FL.[利用者区分]
        AND FL.[最新ﾌﾗｸﾞ] = 1
  WHERE T.[利用者区分] = :riyosyaKbn
  AND   T.[階層1CD] = :kaiso1Cd

SQL;
        if (!empty($arrSearchParams['sel_EigyoshoCd'])) {
            $sql .= "AND   T.[階層2CD] = :kaiso2Cd ";
        }
        if (!empty($arrSearchParams['sel_Uketori'])) {
            $sql .= "AND   T.[受取先階層1CD] = :ukeKaiso1Cd ";
        }
        if (!empty($arrSearchParams['sel_TenpoCd'])) {
            $sql .= "AND   T.[受取先階層2CD] = :ukeKaiso2Cd ";
        }
        if (!empty($arrSearchParams['sel_BumonCd'])) {
            $sql .= "AND   T.[受取先階層3CD] = :ukeKaiso3Cd ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateSt'])) {
            $sql .= "AND   T.[公開日時] >= :koukaiDateS ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateEd'])) {
            $sql .= "AND   T.[公開日時] <= :koukaiDateE ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateSt'])) {
            $sql .= "AND   T.[請求締日] >= :shimeDateS ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateEd'])) {
            $sql .= "AND   T.[請求締日] <= :shimeDateE ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateSt'])) {
            $sql .= "AND   T.[入金期限] >= :nyukinKigenS ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateEd'])) {
            $sql .= "AND   T.[入金期限] <= :nyukinKigenE ";
        }
        if (!empty($arrSearchParams['txt_TourokuDateSt'])) {
            $sql .= "AND   T.[登録日時] >= :tourokuDateS ";
        }
        if (!empty($arrSearchParams['txt_TourokuDateEd'])) {
            $sql .= "AND   T.[登録日時] <= :tourokuDateE ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoSt'])) {
            $sql .= "AND   T.[請求書番号] >= :seikyusyoNoS ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoEd'])) {
            $sql .= "AND   T.[請求書番号] <= :seikyusyoNoE ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinSt'])) {
            $sql .= "AND   T.[請求金額] >= :seikyuKingakuS ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinEd'])) {
            $sql .= "AND   T.[請求金額] <= :seikyuKingakuE ";
        }
        if (!empty($arrSearchParams['chk_hakko_st'])) {
            $sql .= "AND   ( ";

            for ($i = 0; $i < count($arrSearchParams['chk_hakko_st']); $i++){
                if($i === 0)
                {
                    $sql .= "  T.[発行ｽﾃｰﾀｽ] = :hakkoSt_" . $i;
                }
                else
                {
                    $sql .= " OR T.[発行ｽﾃｰﾀｽ] = :hakkoSt_" . $i;
                }
            }
            $sql .= "  ) ";
        }
        if (!empty($arrSearchParams['chk_uketori_st'])) {
            $i = 0;

            $sql .= "AND   ( ";
            foreach ($arrSearchParams['chk_uketori_st'] as $strCheckedVal){
                //カンマ区切り文字列を配列に変換する
                $arrUketoriSt = explode(',', $strCheckedVal);

                foreach ($arrUketoriSt as $strUketoriSt){
                    if($i === 0)
                    {
                        $sql .= "  T.[受取ｽﾃｰﾀｽ] = :uketoriSt_" . $i;
                    }
                    else
                    {
                        $sql .= " OR T.[受取ｽﾃｰﾀｽ] = :uketoriSt_" . $i;
                    }
                    $i++;
                }
            }
            $sql .= "  ) ";
        }
        if (!empty($arrSearchParams['sel_Tanto'])) {
            $sql .= "AND   FL.[承認ﾕｰｻﾞID] = :syoninId ";
        }
        if (!is_null($arrSearchParams['sel_SyoninRoot'])) {
            switch($arrSearchParams['sel_SyoninRoot']){
                case '2':
                    $sql .= "AND   T.[承認ﾌﾛｰ利用有無] = 1 ";
                    break;
                case '3':
                    $sql .= "AND   T.[承認ﾌﾛｰ利用有無] = 0 ";
                    break;

            }
        }
        //チェック有時、条件除外
        if (empty($arrSearchParams['chk_sakujo_flg'])) {
            $sql .= "AND   T.[削除ﾌﾗｸﾞ] = 0 ";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //パラメータ
        if (!empty($arrSearchParams['sel_EigyoshoCd']))
            $stmt->bindIntValue('kaiso2Cd', (int)$arrSearchParams['sel_EigyoshoCd']);
        if (!empty($arrSearchParams['sel_Uketori']))
            $stmt->bindIntValue('ukeKaiso1Cd', (int)$arrSearchParams['sel_Uketori']);
        if (!empty($arrSearchParams['sel_TenpoCd']))
            $stmt->bindIntValue('ukeKaiso2Cd', (int)$arrSearchParams['sel_TenpoCd']);
        if (!empty($arrSearchParams['sel_BumonCd']))
            $stmt->bindIntValue('ukeKaiso3Cd', (int)$arrSearchParams['sel_BumonCd']);
        if (!empty($arrSearchParams['txt_HakkouDateSt']))
            $stmt->bindStrValue('koukaiDateS', $arrSearchParams['txt_HakkouDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_HakkouDateEd']))
            $stmt->bindStrValue('koukaiDateE', $arrSearchParams['txt_HakkouDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_ShimeDateSt']))
            $stmt->bindIntValue('shimeDateS', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateSt']) );
        if (!empty($arrSearchParams['txt_ShimeDateEd']))
            $stmt->bindIntValue('shimeDateE', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateEd']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateSt']))
            $stmt->bindIntValue('nyukinKigenS', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateSt']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateEd']))
            $stmt->bindIntValue('nyukinKigenE', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateEd']) );
        if (!empty($arrSearchParams['txt_TourokuDateSt']))
            $stmt->bindStrValue('tourokuDateS', $arrSearchParams['txt_TourokuDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_TourokuDateEd']))
            $stmt->bindStrValue('tourokuDateE', $arrSearchParams['txt_TourokuDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_SeikyuNoSt']))
            $stmt->bindStrValue('seikyusyoNoS', $arrSearchParams['txt_SeikyuNoSt']);
        if (!empty($arrSearchParams['txt_SeikyuNoEd']))
            $stmt->bindStrValue('seikyusyoNoE', $arrSearchParams['txt_SeikyuNoEd']);
        if (!empty($arrSearchParams['txt_SeikyukinSt']))
            $stmt->bindIntValue('seikyuKingakuS', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinSt']));
        if (!empty($arrSearchParams['txt_SeikyukinEd']))
            $stmt->bindIntValue('seikyuKingakuE', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinEd']));
        if (!empty($arrSearchParams['chk_hakko_st'])) {
            $i = 0;
            foreach($arrSearchParams['chk_hakko_st'] as $strCheckedVal){
                $stmt->bindIntValue('hakkoSt_'.$i, $strCheckedVal);
                $i++;
            }
        }
        if (!empty($arrSearchParams['chk_uketori_st'])) {
            $i = 0;
            foreach ($arrSearchParams['chk_uketori_st'] as $strCheckedVal){
                //カンマ区切り文字列を配列に変換する
                $arrUketoriSt = explode(',', $strCheckedVal);

                foreach ($arrUketoriSt as $strUketoriSt){
                    $stmt->bindIntValue('uketoriSt_'.$i, $strUketoriSt);
                    $i++;
                }
            }
        }
        if (!empty($arrSearchParams['sel_Tanto']))
            $stmt->bindStrValue('syoninId', $arrSearchParams['sel_Tanto']);
        //データ取得
        return $stmt->selectPageDataForVariable($pagingData);
    }


    /**
     * T_請求添付ファイル用UUID情報取得
     *
     * @param array $arrSeikyu T_請求キー情報連想配列
     * @return array UUIDリスト
     * @throws AspitException DBエラー発生時
     */
    public function setUUIDList(array $arrSeikyu): array
    {
        //パラメータチェック
        if(empty($arrSeikyu)) return array();

        //SQL構築
        $sql = <<<SQL
SELECT
       ISNULL([添付ﾌｧｲﾙUUID1],'') AS UUID1
      ,ISNULL([添付ﾌｧｲﾙUUID2],'') AS UUID2
      ,ISNULL([添付ﾌｧｲﾙUUID3],'') AS UUID3
      ,ISNULL([添付ﾌｧｲﾙUUID4],'') AS UUID4
      ,ISNULL([添付ﾌｧｲﾙUUID5],'') AS UUID5
FROM [dbo].[T_請求] WITH (NOLOCK)
WHERE [利用者区分] = :riyosyaKbn
    AND [階層1CD] = :kaiso1Cd
    AND [請求書番号] = :seikyusyoNo
    AND [改訂番号] = :kaiteiNo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD制限
        $stmt->bindIntValue('riyosyaKbn', (int)$arrSeikyu['利用者区分']);
        //仕入先CD
        $stmt->bindIntValue('kaiso1Cd', (int)$arrSeikyu['階層1CD']);
        //買掛締年月
        $stmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //買掛締年月
        $stmt->bindIntValue('kaiteiNo', (int)$arrSeikyu['改訂番号']);

        //データ取得
        $data = $stmt->selectArrayData();
        $ret = [];
        foreach($data as $item) {
            array_push($ret,$item['UUID1'],$item['UUID2'],$item['UUID3'],$item['UUID4'],$item['UUID5']);
        }
        return $ret;
    }


    /**
     * T_請求添付ファイル更新
     *
     * @param string $strUUID UUID
     * @param string $objFileData ファイルオブジェクト
     * @param string $strFileName ファイル名
     * @return int true/成功 false/失敗
     * @throws AspitException DBエラー発生時
     */
    public function updateTenpuFile(string $strUUID,string $objFileData,string $strFileName): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [dbo].[T_請求添付]
   SET [ﾌｧｲﾙ名称] = :fileNm
      ,[添付ﾌｧｲﾙ] = {$objFileData}
      ,[更新ﾕｰｻﾞID] = :updateUser
      ,[更新日時] = getDate()
 WHERE [UUID] = :uuid
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ﾌｧｲﾙ名称
        $stmt->bindStrValue('fileNm', $strFileName);
        //添付ﾌｧｲﾙ
        // $stmt->bindStrValue('tenpuFile', $objFileData);
        //更新ﾕｰｻﾞID
        $stmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //UUID
        $stmt->bindStrValue('uuid', $strUUID);

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * T_請求添付ファイル登録
     *
     * @param array $arrSeikyu T_請求キー情報連想配列
     * @param string $objFileData ファイルオブジェクト
     * @param string $strFileName ファイル名
     * @param int $intFileCnt 添付ファイルカウント
     * @return int true/成功 false/失敗
     * @throws AspitException DBエラー発生時
     */
    public function insertTenpuFile(array $arrSeikyu,string $objFileData,string $strFileName,int $intFileCnt): int
    {
        //一意になるUUIDを取得
        $strUUID = Text::uuid();

        //SQL構築
        $sql = <<<SQL
UPDATE [dbo].[T_請求]
   SET [添付ﾌｧｲﾙUUID{$intFileCnt}] = :uuid
      ,[更新ﾕｰｻﾞID] = :updateUser
      ,[更新日時] = getDate()
 WHERE [利用者区分] = :riyosyaKbn
 AND   [階層1CD] = :kaiso1Cd
 AND   [請求書番号] = :seikyusyoNo
 AND   [改訂番号] = :kaiteiNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //添付ﾌｧｲﾙUUID
        $stmt->bindStrValue('uuid', $strUUID);
        //更新ﾕｰｻﾞID
        $stmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //利用者区分
        $stmt->bindIntValue('riyosyaKbn', (int)$arrSeikyu['利用者区分']);
        //階層1CD
        $stmt->bindIntValue('kaiso1Cd', (int)$arrSeikyu['階層1CD']);
        //請求書番号
        $stmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //改訂番号
        $stmt->bindIntValue('kaiteiNo', (int)$arrSeikyu['改訂番号']);


        $stmt->executeSql();
        $stmt = null;

        //SQL構築
        $sql = <<<SQL

INSERT INTO [dbo].[T_請求添付]
           ([UUID]
           ,[ﾌｧｲﾙ名称]
           ,[添付ﾌｧｲﾙ]
           ,[利用者区分]
           ,[階層1CD]
           ,[登録ﾕｰｻﾞID]
           ,[登録日時]
           ,[更新ﾕｰｻﾞID]
           ,[更新日時])
     VALUES
           (:uuid
           ,:fileNm
           ,{$objFileData}
           ,:riyosyaKbn
           ,:kaiso1Cd
           ,:insertUser
           ,getDate()
           ,:updateUser
           ,getDate())
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //UUID
        $stmt->bindStrValue('uuid', $strUUID);
        //ﾌｧｲﾙ名称
        $stmt->bindStrValue('fileNm', $strFileName);
        //添付ﾌｧｲﾙ
        // $stmt->bindStrValue('tenpuFile', $objFileData);
        //利用者区分
        $stmt->bindIntValue('riyosyaKbn', $arrSeikyu['利用者区分']);
        //階層1CD
        $stmt->bindIntValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //登録ﾕｰｻﾞID
        $stmt->bindStrValue('insertUser', $this->getAspitSession()->logonUserId());
        //更新ﾕｰｻﾞID
        $stmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * T_承認フロー更新
     *
     * @param array $arrSeikyu 請求キー情報
     * @param array $arrSyoninUserInfo 承認ユーザ情報
     * @param string $strApprovalMessage 承認メッセージ
     * @return int true/成功 false/失敗
     * @throws AspitException DBエラー発生時
     */
    public function updateSyoninFlow(array $arrSeikyu,array $arrSyoninUserInfo, string $strApprovalMessage): int
    {
        //SQL構築
        $strSql = <<<SQL
UPDATE
    [dbo].[T_承認ﾌﾛｰ]
SET
    [承認ﾕｰｻﾞID] = :nextUserId
SQL;

        if(!(empty($arrSyoninUserInfo['階層1CD']) && $arrSyoninUserInfo['階層1CD'] !== "0"))
        {
            $strSql .= <<<SQL
            ,[承認階層1CD] = :syoninKaiso1Cd
            
SQL;
        }
        if(!(empty($arrSyoninUserInfo['階層2CD']) && $arrSyoninUserInfo['階層2CD'] !== "0"))
        {
            $strSql .= <<<SQL
            ,[承認階層2CD] = :syoninKaiso2Cd
            
SQL;
        }
        $strSql .= <<<SQL
    ,[承認ﾒｯｾｰｼﾞ_{$arrSyoninUserInfo['ログインユーザ承認順']}] = :approvalMessage
    ,[ｱｸｼｮﾝ_{$arrSyoninUserInfo['ログインユーザ承認順']}] = :actionCd
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
WHERE
    [利用者区分] = :riyosyaKbn
AND [階層1CD] = :kaiso1Cd
AND [請求書番号] = :seikyusyoNo
AND [最新ﾌﾗｸﾞ] = :latestFlg
AND [種別] = :syubetsu

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //承認ﾕｰｻﾞID
        //次の承認ﾕｰｻﾞがいない場合はNULLセット
        if(empty($arrSyoninUserInfo['ユーザID']))
        {
            $objStmt->getPDOStatement()->bindValue(':nextUserId', null, PDO::PARAM_NULL);
        }
        else
        {
            $objStmt->bindStrValue('nextUserId', $arrSyoninUserInfo['ユーザID']);
        }
        //承認階層1CD
        if(!(empty($arrSyoninUserInfo['階層1CD']) && $arrSyoninUserInfo['階層1CD'] !== "0"))
        {
            $objStmt->bindStrValue('syoninKaiso1Cd', $arrSyoninUserInfo['階層1CD']);
        }
        //承認階層2CD
        if(!(empty($arrSyoninUserInfo['階層2CD']) && $arrSyoninUserInfo['階層2CD'] !== "0"))
        {
            $objStmt->bindStrValue('syoninKaiso2Cd', $arrSyoninUserInfo['階層2CD']);
        }
        //承認ﾒｯｾｰｼﾞ
        $objStmt->bindStrValue('approvalMessage', $strApprovalMessage);
        //承認ﾒｯｾｰｼﾞ
        $objStmt->bindIntValue('actionCd', OnOff::ON);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', $arrSeikyu['利用者区分']);
        //階層1CD
        $objStmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //最新ﾌﾗｸﾞ
        $objStmt->bindIntValue('latestFlg', OnOff::ON);
        //種別
        $objStmt->bindIntValue('syubetsu', ModuleKind::HAKKOU);

        //UPDATE実行
        return $objStmt->executeSql();
    }
    
    /**
     * T_請求更新（一括承認時）
     *
     * @param array $arrSeikyu 請求キー情報
     * @param array $arrSyoninUserInfo 承認ユーザ情報
     * @return int 0以外/成功 0/失敗
     */
    public function updateSeikyuApproval(array $arrSeikyu, array $arrSyoninUserInfo): int
    {
        $intHakkoSt = NULL;

        //ログインユーザーが最初の承認者の場合
        if ($arrSyoninUserInfo['ログインユーザ承認順'] === 1) $intHakkoSt = HakkoStatus::APPROVAL;
        //次の承認者情報がない場合
        if (empty($arrSyoninUserInfo['ユーザID'])) $intHakkoSt = HakkoStatus::APPROVED;
        //条件に当てはまらない場合は更新しない
        if (is_null($intHakkoSt)) return 0;

        //SQL構築
        $strSql = <<<SQL
UPDATE
    [dbo].[T_請求]
SET
    発行ｽﾃｰﾀｽ = :HakkoSt
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
WHERE
    [利用者区分] = :riyosyaKbn
AND [階層1CD] = :kaiso1Cd
AND [請求書番号] = :seikyusyoNo
AND [最新ﾌﾗｸﾞ] = :latestFlg

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //発行ｽﾃｰﾀｽ
        $objStmt->bindIntValue('HakkoSt', $intHakkoSt);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', (int)$arrSeikyu['利用者区分']);
        //階層1CD
        $objStmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //最新ﾌﾗｸﾞ
        $objStmt->bindIntValue('latestFlg', OnOff::ON);

        //UPDATE実行
        return $objStmt->executeSql();
    }
    
    /**
     * T_承認ﾌﾛｰの次承認ﾕｰｻﾞ情報の取得
     *
     * @param array $arrSeikyu 請求キー情報
     * @return array $arrSyoninUser ユーザー情報
     */
    public function selectSyoninUserInfo(array $arrSeikyu): array
    {
        $strUserId = $this->getAspitSession()->logonUserId();
        //承認ﾌﾛｰ更新条件
        $arrSyoninUser = [
            '階層1CD' => '',
            '階層2CD' => '',
            'ユーザID' => '',
            'ログインユーザ承認順' => 0
        ];

        //承認フロー情報取得
        $strSql = <<<SQL
SELECT
    [請求書番号]
    ,[種別]
    ,[ﾕｰｻﾞID_1]
    ,[階層1CD_1]
    ,[階層2CD_1]
    ,[ﾕｰｻﾞID_2]
    ,[階層1CD_2]
    ,[階層2CD_2]
    ,[ﾕｰｻﾞID_3]
    ,[階層1CD_3]
    ,[階層2CD_3]
    ,[ﾕｰｻﾞID_4]
    ,[階層1CD_4]
    ,[階層2CD_4]
    ,[ﾕｰｻﾞID_5]
    ,[階層1CD_5]
    ,[階層2CD_5]
FROM
    [dbo].[T_承認ﾌﾛｰ]
WHERE
    利用者区分 = :riyosyaKbn
AND 階層1CD = :kaiso1Cd
AND 請求書番号 = :seikyusyoNo
AND 最新ﾌﾗｸﾞ = :latestFlg
AND 種別 = :syubetsu
AND 承認階層1CD = :syoninKaiso1Cd
AND 承認階層2CD = :syoninKaiso2Cd
AND 承認ﾕｰｻﾞID = :userId
ORDER BY
    ﾘﾋﾞｼﾞｮﾝ DESC

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', $arrSeikyu['利用者区分']);
        //階層1CD
        $objStmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //最新ﾌﾗｸﾞ
        $objStmt->bindIntValue('latestFlg', OnOff::ON);
        //種別
        $objStmt->bindIntValue('syubetsu', ModuleKind::HAKKOU);
        //承認階層1CD
        $objStmt->bindStrValue('syoninKaiso1Cd', $this->getAspitSession()->workComCode());
        //承認階層2CD
        $objStmt->bindStrValue('syoninKaiso2Cd', $this->getAspitSession()->workBrcCode());
        //承認ﾕｰｻﾞID
        $objStmt->bindStrValue('userId', $strUserId);
        //データ取得
        $arrSyoninFlow = $objStmt->selectArrayData();
        
        //承認ﾌﾛｰにデータが存在しない場合、空データを送信
        if(empty($arrSyoninFlow)){
            return $arrSyoninUser;
        }

        //ログインユーザーの承認対象が何番目かを取得
        switch($strUserId){
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_1']:
                if (!is_null($arrSyoninFlow[0]['ﾕｰｻﾞID_2'])) $arrSyoninUser['ユーザID'] = $arrSyoninFlow[0]['ﾕｰｻﾞID_2'];
                if (!is_null($arrSyoninFlow[0]['階層1CD_2'])) $arrSyoninUser['階層1CD'] = $arrSyoninFlow[0]['階層1CD_2'];
                if (!is_null($arrSyoninFlow[0]['階層2CD_2'])) $arrSyoninUser['階層2CD'] = $arrSyoninFlow[0]['階層2CD_2'];
                $arrSyoninUser['ログインユーザ承認順'] = 1;
                break;
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_2']:
                if (!is_null($arrSyoninFlow[0]['ﾕｰｻﾞID_3'])) $arrSyoninUser['ユーザID'] = $arrSyoninFlow[0]['ﾕｰｻﾞID_3'];
                if (!is_null($arrSyoninFlow[0]['階層1CD_3'])) $arrSyoninUser['階層1CD'] = $arrSyoninFlow[0]['階層1CD_3'];
                if (!is_null($arrSyoninFlow[0]['階層2CD_3'])) $arrSyoninUser['階層2CD'] = $arrSyoninFlow[0]['階層2CD_3'];
                $arrSyoninUser['ログインユーザ承認順'] = 2;
                break;
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_3']:
                if (!is_null($arrSyoninFlow[0]['ﾕｰｻﾞID_4'])) $arrSyoninUser['ユーザID'] = $arrSyoninFlow[0]['ﾕｰｻﾞID_4'];
                if (!is_null($arrSyoninFlow[0]['階層1CD_4'])) $arrSyoninUser['階層1CD'] = $arrSyoninFlow[0]['階層1CD_4'];
                if (!is_null($arrSyoninFlow[0]['階層2CD_4'])) $arrSyoninUser['階層2CD'] = $arrSyoninFlow[0]['階層2CD_4'];
                $arrSyoninUser['ログインユーザ承認順'] = 3;
                break;
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_4']:
                if (!is_null($arrSyoninFlow[0]['ﾕｰｻﾞID_5'])) $arrSyoninUser['ユーザID'] = $arrSyoninFlow[0]['ﾕｰｻﾞID_5'];
                if (!is_null($arrSyoninFlow[0]['階層1CD_5'])) $arrSyoninUser['階層1CD'] = $arrSyoninFlow[0]['階層1CD_5'];
                if (!is_null($arrSyoninFlow[0]['階層2CD_5'])) $arrSyoninUser['階層2CD'] = $arrSyoninFlow[0]['階層2CD_5'];
                $arrSyoninUser['ログインユーザ承認順'] = 4;
                break;
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_5']:
                $arrSyoninUser['ログインユーザ承認順'] = 5;
                break;
        }
        //データが存在しない場合、空データを送信
        if(empty($arrSyoninUser['ユーザID'])){
            return $arrSyoninUser;
        }
        //データ取得
        return $arrSyoninUser;
    }


    /**
     * T_請求更新
     *
     * @param array $arrSeikyu 請求書情報
     * @param string $strReleseDate 承認メッセージ
     * @param string $strReleseMessage 承認メッセージ
     * @return int true/成功 false/失敗
     * @throws AspitException DBエラー発生時
     */
    public function updateSeikyuTran(array $arrSeikyu, string $strReleseDate, string $strReleseMessage): int
    {
        //ヒアドキュメント内に定数を展開
        $_ = function($s){return $s;};

        //更新用名称等を取得（発行側情報）
        $sql = <<<SQL
SELECT
     [階層1名称]
    ,[階層2名称]
    ,[階層3名称]
    ,[階層1CD]
    ,[階層2CD]
    ,[階層3CD]
    ,[郵便番号]
    ,[住所1]
    ,[住所2]
    ,[電話番号]
    ,[ﾒｰﾙｱﾄﾞﾚｽ1]
    ,[銀行CD]
    ,[銀行名]
    ,[銀行支店CD]
    ,[銀行支店名]
    ,[口座種別]
    ,[口座番号]
    ,[口座名]
    ,[ﾛｺﾞｲﾒｰｼﾞUUID]
    ,[印鑑ｲﾒｰｼﾞUUID]
FROM [dbo].[VM_請求階層]
WHERE
    利用者区分 = :riyosyaKbn
    AND 階層1CD = :kaiso1Cd
    AND 階層2CD = :kaiso2Cd
    AND 階層3CD = :kaiso3Cd

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //請求書番号
        $stmt->bindIntValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $stmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //階層2CD
        $stmt->bindIntValue('kaiso2Cd', $arrSeikyu['階層2CD']);
        //階層3CD
        $stmt->bindStrValue('kaiso3Cd', $arrSeikyu['階層3CD']);
        //データ取得
        $arrKaisou = $stmt->selectArrayData();

        //プリペアドステートメントの破棄
        $stmt = null;

        //更新用名称等を取得（受取側情報）
        $sql = <<<SQL
SELECT
     VM.[階層1名称]
    ,VM.[階層2名称]
    ,VM.[階層3名称]
    ,VM.[階層1CD]
    ,VM.[階層2CD]
    ,VM.[階層3CD]
FROM [dbo].[T_請求] AS T
LEFT OUTER JOIN [dbo].[VM_請求階層] AS VM
    ON T.[受取先利用者区分] = VM.[利用者区分]
    AND T.[受取先階層1CD] = VM.[階層1CD]
    AND T.[受取先階層2CD] = VM.[階層2CD]
    AND T.[受取先階層3CD] = VM.[階層3CD]
    AND VM.[企業情報参照階層] IS NOT NULL
WHERE
        T.[請求書番号] = :seikyusyoNo
    AND T.[改訂番号] = :kaiteiNo
    AND T.[利用者区分] = :riyosyaKbn
    AND T.[階層1CD] = :kaiso1Cd

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //請求書番号
        $stmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //改訂番号
        $stmt->bindIntValue('kaiteiNo', $arrSeikyu['改訂番号'] );
        //利用者区分
        $stmt->bindIntValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $stmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //データ取得
        $arrUkeKaisou = $stmt->selectArrayData();

        //プリペアドステートメントの破棄
        $stmt = null;

        //登録番号情報取得
        $sql = <<<SQL
SELECT
     [登録番号]
FROM [dbo].[M_請求書発行基本設定]
WHERE
        利用者区分 = :riyosyaKbn
    AND 階層1CD = :kaiso1Cd

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //利用者区分
        $stmt->bindStrValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $stmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        $arrTourokuNo = $stmt->selectArrayData();

        //プリペアドステートメントの破棄
        $stmt = null;

        //T_請求伝票更新用の入力区分を取得
        //SQL構築
        $sql = <<<SQL
SELECT
    [入力区分]
    FROM [dbo].[T_請求]
WHERE
        利用者区分 = :riyosyaKbn
    AND 階層1CD = :kaiso1Cd
    AND 請求書番号 = :seikyusyoNo
    AND 改訂番号 = :kaiteiNo
    AND (  (承認ﾌﾛｰ利用有無 = {$_(ApprobalFlowUseKbn::USE)} AND 発行ｽﾃｰﾀｽ = {$_(HakkoStatus::APPROVED)})
        OR (承認ﾌﾛｰ利用有無 = {$_(ApprobalFlowUseKbn::NOT_USE)} AND 発行ｽﾃｰﾀｽ = {$_(HakkoStatus::UNTREATED)})
        )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //利用者区分
        $stmt->bindStrValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $stmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //請求書番号
        $stmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //改訂番号
        $stmt->bindIntValue('kaiteiNo', $arrSeikyu['改訂番号'] );

        $arrNyuryokuKbn = $stmt->selectArrayData();
        //プリペアドステートメントの破棄
        $stmt = null;

        //更新対象がない場合、更新件数0を返す
        if(empty($arrNyuryokuKbn)){
            return 0;
        }

        //SQL構築
        $sql = <<<SQL
UPDATE [dbo].[T_請求]
  SET
     [公開日時] = CONVERT(datetime, :koukaiDate)
    ,[公開ｺﾒﾝﾄ] = :koukaiComment
    ,[発行元階層1名称] = :kaiso1Nm
    ,[発行元階層2名称] = :kaiso2Nm
    ,[発行元階層3名称] = :kaiso3Nm
    ,[発行元郵便番号] = :postCd
    ,[発行元住所1] = :address1
    ,[発行元住所2] = :address2
    ,[発行元電話番号] = :telNo
    ,[発行元ﾒｰﾙｱﾄﾞﾚｽ] = :mailAddress
    ,[発行元登録番号] = :torokuNo
    ,[発行元ﾛｺﾞｲﾒｰｼﾞUUID] = :logoUuid
    ,[発行元印鑑ｲﾒｰｼﾞUUID] = :inkanUuid
SQL;
    //入力区分=2（外部請求）の場合、一部更新は行わない
        if((int)$arrNyuryokuKbn[0]['入力区分'] !== NyuryokuKbn::EXTERNAL_CSV){
            $sql .= <<<SQL
                ,[発行元振込先銀行ｺｰﾄﾞ] = :ginkoCd
                ,[発行元振込先銀行名] = :ginkoNm
                ,[発行元振込先支店ｺｰﾄﾞ] = :shitenCd
                ,[発行元振込先支店名] = :shitenNm
                ,[発行元振込先口座種別] = :kozaSyubetsu
                ,[発行元振込先口座番号] = :kozaNo
                ,[発行元振込先口座名義] = :kozaNm
                ,[受取先階層1名称] = :ukeKaiso1Nm
                ,[受取先階層2名称] = :ukeKaiso2Nm
                ,[受取先階層3名称] = :ukeKaiso3Nm
SQL;
    }

$sql .= <<<SQL
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
    WHERE
            [利用者区分] = :riyosyaKbn
        AND [階層1CD] = :kaiso1Cd
        AND [請求書番号] = :seikyusyoNo
        AND [改訂番号] = :kaiteiNo
        AND (  (承認ﾌﾛｰ利用有無 = {$_(ApprobalFlowUseKbn::USE)} AND 発行ｽﾃｰﾀｽ = {$_(HakkoStatus::APPROVED)})
            OR (承認ﾌﾛｰ利用有無 = {$_(ApprobalFlowUseKbn::NOT_USE)} AND 発行ｽﾃｰﾀｽ = {$_(HakkoStatus::UNTREATED)})
            )

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //公開日時
        $stmt->bindStrValue('koukaiDate', $strReleseDate);//・・画面.公開日+画面.公開時間+画面.
        //公開ｺﾒﾝﾄ
        $stmt->bindStrValue('koukaiComment', $strReleseMessage);//・・画面.公開コメント
        //階層1名称
        if(is_null($arrKaisou[0]['階層1名称'])){
            $stmt->getPDOStatement()->bindValue(':kaiso1Nm', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('kaiso1Nm', $arrKaisou[0]['階層1名称']);
        }
        //階層2名称
        if(is_null($arrKaisou[0]['階層2名称'])){
            $stmt->getPDOStatement()->bindValue(':kaiso2Nm', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('kaiso2Nm', $arrKaisou[0]['階層2名称']);
        }
        //階層3名称
        if(is_null($arrKaisou[0]['階層3名称'])){
            $stmt->getPDOStatement()->bindValue(':kaiso3Nm', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('kaiso3Nm', $arrKaisou[0]['階層3名称']);
        }
        //郵便番号
        if(is_null($arrKaisou[0]['郵便番号'])){
            $stmt->getPDOStatement()->bindValue(':postCd', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('postCd', $arrKaisou[0]['郵便番号']);
        }
        //住所1
        if(is_null($arrKaisou[0]['住所1'])){
            $stmt->getPDOStatement()->bindValue(':address1', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('address1', $arrKaisou[0]['住所1']);
        }
        //住所2
        if(is_null($arrKaisou[0]['住所2'])){
            $stmt->getPDOStatement()->bindValue(':address2', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('address2', $arrKaisou[0]['住所2']);
        }
        //電話番号
        if(is_null($arrKaisou[0]['電話番号'])){
            $stmt->getPDOStatement()->bindValue(':telNo', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('telNo', $arrKaisou[0]['電話番号']);
        }
        //ﾒｰﾙｱﾄﾞﾚｽ
        if(is_null($arrKaisou[0]['ﾒｰﾙｱﾄﾞﾚｽ1'])){
            $stmt->getPDOStatement()->bindValue(':mailAddress', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('mailAddress', $arrKaisou[0]['ﾒｰﾙｱﾄﾞﾚｽ1']);
        }
        //登録番号
        if(is_null($arrTourokuNo[0]['登録番号'])){
            $stmt->getPDOStatement()->bindValue(':torokuNo', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('torokuNo', $arrTourokuNo[0]['登録番号']);
        }
        //ﾛｺﾞｲﾒｰｼﾞUUID
        if(is_null($arrKaisou[0]['ﾛｺﾞｲﾒｰｼﾞUUID'])){
            $stmt->getPDOStatement()->bindValue(':logoUuid', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('logoUuid', $arrKaisou[0]['ﾛｺﾞｲﾒｰｼﾞUUID']);
        }
        //印鑑ｲﾒｰｼﾞUUID
        if(is_null($arrKaisou[0]['印鑑ｲﾒｰｼﾞUUID'])){
            $stmt->getPDOStatement()->bindValue(':inkanUuid', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('inkanUuid', $arrKaisou[0]['印鑑ｲﾒｰｼﾞUUID']);
        }

        //入力区分=2（外部請求）の場合、一部更新は行わない
        if((int)$arrNyuryokuKbn[0]['入力区分'] !== NyuryokuKbn::EXTERNAL_CSV){
            //振込先銀行ｺｰﾄﾞ
            if(is_null($arrKaisou[0]['銀行CD'])){
                $stmt->getPDOStatement()->bindValue(':ginkoCd', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ginkoCd', $arrKaisou[0]['銀行CD']);
            }
            //振込先銀行名
            if(is_null($arrKaisou[0]['銀行名'])){
                $stmt->getPDOStatement()->bindValue(':ginkoNm', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ginkoNm', $arrKaisou[0]['銀行名']);
            }
            //振込先支店名コード
            if(is_null($arrKaisou[0]['銀行支店CD'])){
                $stmt->getPDOStatement()->bindValue(':shitenCd', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('shitenCd', $arrKaisou[0]['銀行支店CD']);
            }
            //振込先支店名
            if(is_null($arrKaisou[0]['銀行支店名'])){
                $stmt->getPDOStatement()->bindValue(':shitenNm', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('shitenNm', $arrKaisou[0]['銀行支店名']);
            }
            //振込先口座種別
            if(is_null($arrKaisou[0]['口座種別'])){
                $stmt->getPDOStatement()->bindValue(':kozaSyubetsu', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('kozaSyubetsu', $arrKaisou[0]['口座種別']);
            }
            //振込先口座番号
            if(is_null($arrKaisou[0]['口座番号'])){
                $stmt->getPDOStatement()->bindValue(':kozaNo', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('kozaNo', $arrKaisou[0]['口座番号']);
            }
            //振込先口座名義
            if(is_null($arrKaisou[0]['口座名'])){
                $stmt->getPDOStatement()->bindValue(':kozaNm', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('kozaNm', $arrKaisou[0]['口座名']);
            }
            //受取先階層1名称
            if(is_null($arrUkeKaisou[0]['階層1名称'])){
                $stmt->getPDOStatement()->bindValue(':ukeKaiso1Nm', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ukeKaiso1Nm', $arrUkeKaisou[0]['階層1名称']);
            }
            //受取先階層2名称
            if(is_null($arrUkeKaisou[0]['階層2名称'])){
                $stmt->getPDOStatement()->bindValue(':ukeKaiso2Nm', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ukeKaiso2Nm', $arrUkeKaisou[0]['階層2名称']);
            }
            //受取先階層3名称
            if(is_null($arrUkeKaisou[0]['階層3名称'])){
                $stmt->getPDOStatement()->bindValue(':ukeKaiso3Nm', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ukeKaiso3Nm', $arrUkeKaisou[0]['階層3名称']);
            }
        }

        //更新ﾕｰｻﾞID
        $stmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        //利用者区分
        $stmt->bindStrValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $stmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //請求書番号
        $stmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //改訂番号
        $stmt->bindIntValue('kaiteiNo', $arrSeikyu['改訂番号'] );

        //UPDATE実行
        if(!$stmt->executeSql()){
            //更新対象がない場合はT_請求伝票更新をしない
            return 0;
        }
        //プリペアドステートメントの破棄
        $stmt = null;

        //SQL構築
        $sql = <<<SQL
        UPDATE [dbo].[T_請求]
            SET
                 [請求書ﾀｲﾄﾙ] = [MK].[請求書ﾀｲﾄﾙ]
                ,[請求書金額ﾀｲﾄﾙ] = [MK].[請求書金額ﾀｲﾄﾙ]
                ,[入金期限ﾀｲﾄﾙ] = [MK].[支払期限ﾀｲﾄﾙ]
                ,[前回請求金額ﾀｲﾄﾙ] = [MK].[前回請求金額ﾀｲﾄﾙ]
                ,[前回入金額ﾀｲﾄﾙ] = [MK].[前回入金額ﾀｲﾄﾙ]
                ,[調整金額ﾀｲﾄﾙ] = [MK].[調整金額ﾀｲﾄﾙ]
                ,[差引繰越金額ﾀｲﾄﾙ] = [MK].[差引繰越金額ﾀｲﾄﾙ]
                ,[請求書文言] = [MK].[請求書文言]
                ,[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::RELEASE_WAIT)}
            FROM [T_請求] AS TS
            INNER JOIN
                [M_請求書発行基本設定] AS MK
            ON  [MK].[利用者区分] = [TS].[利用者区分]
            AND [MK].[階層1CD] = [TS].[階層1CD]
            AND [MK].[請求書書式] = [TS].[請求書書式]
        WHERE
            [TS].[利用者区分] = :riyosyaKbn
        AND [TS].[階層1CD] = :kaiso1Cd
        AND [TS].[請求書番号] = :seikyusyoNo
        AND [TS].[改訂番号] = :kaiteiNo
        AND (  ([TS].[承認ﾌﾛｰ利用有無] = {$_(ApprobalFlowUseKbn::USE)} AND [発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::APPROVED)})
            OR ([TS].[承認ﾌﾛｰ利用有無] = {$_(ApprobalFlowUseKbn::NOT_USE)} AND [発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::UNTREATED)})
            )

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //利用者区分
        $stmt->bindStrValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $stmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //請求書番号
        $stmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //改訂番号
        $stmt->bindIntValue('kaiteiNo', $arrSeikyu['改訂番号'] );


        //UPDATE実行
        if($stmt->executeSql()){
            //更新完了した場合はT_請求伝票更新
            return $this->updateSeikyuDenpyoTran($arrSeikyu, $arrKaisou, $arrUkeKaisou, $arrNyuryokuKbn);
        }else{
            //更新対象がない場合はT_請求伝票更新をしない
            return 0;
        }
    }

    /**
     * T_請求伝票更新
     *
     * @param array $arrSeikyu 請求書情報
     * @param array $arrKaisou VM_請求階層（発行）
     * @param array $arrUkeKaisou VM_請求階層（受取）
     * @param array $arrNyuryokuKbn 入力区分
     * @return int true/成功 false/失敗
     * @throws AspitException DBエラー発生時
     */
    public function updateSeikyuDenpyoTran(array $arrSeikyu, array $arrKaisou, array $arrUkeKaisou, array $arrNyuryokuKbn): int
    {
        //ヒアドキュメント内に定数を展開
        $_ = function($s){return $s;};

        //SQL構築
        $sql = <<<SQL
UPDATE [dbo].[T_請求伝票]
  SET  [発行元階層1CD] = :hakkoKaiso1Cd
      ,[発行元階層2CD] = :hakkoKaiso2Cd
      ,[発行元階層3CD] = :hakkoKaiso3Cd
SQL;
        //入力区分=2（外部請求）の場合、一部更新は行わない
        if((int)$arrNyuryokuKbn[0]['入力区分'] !== NyuryokuKbn::EXTERNAL_CSV){
            $sql .= <<<SQL
        ,[受取先階層1CD] = :ukeKaiso1Cd
        ,[受取先階層2CD] = :ukeKaiso2Cd
        ,[受取先階層3CD] = :ukeKaiso3Cd
        ,[受取先階層1名称] = :ukeKaiso1Nm
        ,[受取先階層2名称] = :ukeKaiso2Nm
        ,[受取先階層3名称] = :ukeKaiso3Nm
SQL;
        }

        $sql .= <<<SQL
      ,[更新ﾕｰｻﾞID] = :updateUser
      ,[更新日時] = getdate()
WHERE
        利用者区分 = :riyosyaKbn
    AND 階層1CD = :kaiso1Cd
    AND 請求書番号 = :seikyusyoNo
    AND 改訂番号 = :kaiteiNo

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //発行元階層1CD
        if(is_null($arrKaisou[0]['階層1CD'])){
            $stmt->getPDOStatement()->bindValue('hakkoKaiso1Cd', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('hakkoKaiso1Cd', $arrKaisou[0]['階層1CD']);
        }
        //発行元階層2CD
        if(is_null($arrKaisou[0]['階層2CD'])){
            $stmt->getPDOStatement()->bindValue('hakkoKaiso2Cd', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('hakkoKaiso2Cd', $arrKaisou[0]['階層2CD']);
        }
        //発行元階層3CD
        if(is_null($arrKaisou[0]['階層3CD'])){
            $stmt->getPDOStatement()->bindValue('hakkoKaiso3Cd', null, PDO::PARAM_NULL);
        }else{
            $stmt->bindStrValue('hakkoKaiso3Cd', $arrKaisou[0]['階層3CD']);
        }
        //入力区分=2（外部請求）の場合、一部更新は行わない
        if((int)$arrNyuryokuKbn[0]['入力区分'] !== NyuryokuKbn::EXTERNAL_CSV){
            //受取先階層1CD
            if(is_null($arrUkeKaisou[0]['階層1CD'])){
                $stmt->getPDOStatement()->bindValue('ukeKaiso1Cd', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ukeKaiso1Cd', $arrUkeKaisou[0]['階層1CD']);
            }
            //受取先階層2CD
            if(is_null($arrUkeKaisou[0]['階層2CD'])){
                $stmt->getPDOStatement()->bindValue('ukeKaiso2Cd', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ukeKaiso2Cd', $arrUkeKaisou[0]['階層2CD']);
            }
            //受取先階層3CD
            if(is_null($arrUkeKaisou[0]['階層3CD'])){
                $stmt->getPDOStatement()->bindValue('ukeKaiso3Cd', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ukeKaiso3Cd', $arrUkeKaisou[0]['階層3CD']);
            }
            //受取先階層1名称
            if(is_null($arrUkeKaisou[0]['階層1名称'])){
                $stmt->getPDOStatement()->bindValue(':ukeKaiso1Nm', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ukeKaiso1Nm', $arrUkeKaisou[0]['階層1名称']);
            }
            //受取先階層2名称
            if(is_null($arrUkeKaisou[0]['階層2名称'])){
                $stmt->getPDOStatement()->bindValue(':ukeKaiso2Nm', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ukeKaiso2Nm', $arrUkeKaisou[0]['階層2名称']);
            }
            //受取先階層3名称
            if(is_null($arrUkeKaisou[0]['階層3名称'])){
                $stmt->getPDOStatement()->bindValue(':ukeKaiso3Nm', null, PDO::PARAM_NULL);
            }else{
                $stmt->bindStrValue('ukeKaiso3Nm', $arrUkeKaisou[0]['階層3名称']);
            }
        }
        //更新ﾕｰｻﾞID
        $stmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //利用者区分
        $stmt->bindStrValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $stmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //請求書番号
        $stmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //改訂番号
        $stmt->bindIntValue('kaiteiNo', $arrSeikyu['改訂番号'] );

        //UPDATE実行
        return $stmt->executeSql();
    }
    /**
     * CSV出力用
     *
     * @param array $arrSearchParams 検索条件
     * @return array 取得データ
     * @throws AspitException DBエラー発生時
     */
    public function selectSeikyuDataCSV(array $arrSearchParams): array
    {
        //ヒアドキュメント内に定数を展開
        $_ = function($s){return $s;};

        $sql = <<<SQL
SELECT
	 T.[請求書番号]
    ,T.[改訂番号]
    ,T.[階層2CD] AS '営業所コード'
    ,T.[受取先階層1CD] AS '受取側発行先コード'
    ,T.[受取先階層2CD] AS '受取側店舗コード'
    ,T.[受取先階層3CD] AS '受取側部門コード'
    ,'"' + CASE WHEN ISNULL(T.[発行元階層1名称],'') = '' THEN VMH.階層2名称 ELSE T.[発行元階層1名称] END + '"' AS '営業所名'
    ,'"' + CASE WHEN ISNULL(T.[受取先階層1名称],'') = '' THEN VMU.階層1名称 ELSE T.[受取先階層1名称] END + '"' AS '発行先名'
    ,'"' + CASE WHEN ISNULL(T.[受取先階層2名称],'') = '' THEN VMU.階層2名称 ELSE T.[受取先階層2名称] END + '"' AS '店舗名'
    ,'"' + CASE WHEN ISNULL(T.[受取先階層3名称],'') = '' THEN VMU.階層3名称 ELSE T.[受取先階層3名称] END + '"' AS '部門名'
    ,FORMAT(T.[公開日時],'yyyy/MM/dd') AS '発行日'
    ,CASE WHEN IsDate( CONVERT(varchar,T.[請求締日]) ) = '0'
    THEN    Null
    ELSE    FORMAT(CONVERT(datetime,CONVERT(varchar,T.[請求締日])),'yyyy/MM/dd')
    END AS 締日
    ,CASE WHEN IsDate( CONVERT(varchar,T.[入金期限]) ) = '0'
    THEN    Null
    ELSE    FORMAT(CONVERT(datetime,CONVERT(varchar,T.[入金期限])),'yyyy/MM/dd')
    END AS 入金期限
	,'"' + CONVERT(varchar,FORMAT(T.[請求金額], '#,###')) + '"' AS '請求金額'
    ,CASE WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::UNTREATED)} THEN '未処理'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::APPROVAL)} THEN '承認中'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::APPROVED)} THEN '承認完了'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::RELEASE_WAIT)} THEN '公開待ち'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::RELEASE)} THEN '公開'
          WHEN  T.[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::SEND_BACK)} THEN '差戻'
      ELSE    ''
    END AS '発行処理状況'
    ,CASE WHEN  T.[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::RELEASE_UNREAD)} THEN '未読'
          WHEN  T.[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::RELEASE_READ)} THEN '既読'
          WHEN  T.[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::SEND_BACK_HAKKO)} THEN '受取側から差戻'
      ELSE    ''
    END AS '受取処理状況'
    ,CASE WHEN ISNULL(T.[添付ﾌｧｲﾙUUID1],'') = ''
          AND  ISNULL(T.[添付ﾌｧｲﾙUUID2],'') = ''
          AND  ISNULL(T.[添付ﾌｧｲﾙUUID3],'') = ''
          AND  ISNULL(T.[添付ﾌｧｲﾙUUID4],'') = ''
          AND  ISNULL(T.[添付ﾌｧｲﾙUUID5],'') = ''
          THEN '無'
      ELSE    '有'
     END AS '添付資料有無'
    FROM [dbo].[T_請求] AS T
    LEFT OUTER JOIN [dbo].[VM_請求階層] AS VMH
        ON T.[利用者区分] = VMH.[利用者区分]
        AND T.[階層1CD] = VMH.[階層1CD]
        AND T.[階層2CD] = VMH.[階層2CD]
        AND T.[階層3CD] = VMH.[階層3CD]
        AND VMH.[企業情報参照階層] IS NOT NULL
    LEFT OUTER JOIN [dbo].[VM_請求階層] AS VMU
        ON T.[受取先利用者区分] = VMU.[利用者区分]
        AND T.[受取先入力階層1CD] = VMU.[階層1CD]
        AND T.[受取先入力階層2CD] = VMU.[階層2CD]
        AND T.[受取先入力階層3CD] = VMU.[階層3CD]
        AND VMH.[企業情報参照階層] IS NOT NULL
    LEFT OUTER JOIN [dbo].[T_承認ﾌﾛｰ] AS FL
        ON T.[請求書番号] = FL.[請求書番号]
        AND FL.[種別] = 1
        AND T.[階層1CD] = FL.[階層1CD]
        AND T.[利用者区分] = FL.[利用者区分]
        AND FL.[最新ﾌﾗｸﾞ] = 1
  WHERE T.[利用者区分] = :riyosyaKbn
  AND   T.[階層1CD] = :kaiso1Cd

SQL;
        if (!empty($arrSearchParams['sel_EigyoshoCd'])) {
            $sql .= "AND   T.[階層2CD] = :kaiso2Cd ";
        }
        if (!empty($arrSearchParams['sel_Uketori'])) {
            $sql .= "AND   T.[受取先階層1CD] = :ukeKaiso1Cd ";
        }
        if (!empty($arrSearchParams['sel_TenpoCd'])) {
            $sql .= "AND   T.[受取先階層2CD] = :ukeKaiso2Cd ";
        }
        if (!empty($arrSearchParams['sel_BumonCd'])) {
            $sql .= "AND   T.[受取先階層3CD] = :ukeKaiso3Cd ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateSt'])) {
            $sql .= "AND   T.[公開日時] >= :koukaiDateS ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateEd'])) {
            $sql .= "AND   T.[公開日時] <= :koukaiDateE ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateSt'])) {
            $sql .= "AND   T.[請求締日] >= :shimeDateS ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateEd'])) {
            $sql .= "AND   T.[請求締日] <= :shimeDateE ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateSt'])) {
            $sql .= "AND   T.[入金期限] >= :nyukinKigenS ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateEd'])) {
            $sql .= "AND   T.[入金期限] <= :nyukinKigenE ";
        }
        if (!empty($arrSearchParams['txt_TourokuDateSt'])) {
            $sql .= "AND   T.[登録日時] >= :tourokuDateS ";
        }
        if (!empty($arrSearchParams['txt_TourokuDateEd'])) {
            $sql .= "AND   T.[登録日時] <= :tourokuDateE ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoSt'])) {
            $sql .= "AND   T.[請求書番号] >= :seikyusyoNoS ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoEd'])) {
            $sql .= "AND   T.[請求書番号] <= :seikyusyoNoE ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinSt'])) {
            $sql .= "AND   T.[請求金額] >= :seikyuKingakuS ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinEd'])) {
            $sql .= "AND   T.[請求金額] <= :seikyuKingakuE ";
        }
        if (!empty($arrSearchParams['chk_hakko_st'])) {
            $sql .= "AND   ( ";

            for ($i = 0; $i < count($arrSearchParams['chk_hakko_st']); $i++){
                if($i === 0)
                {
                    $sql .= "  T.[発行ｽﾃｰﾀｽ] = :hakkoSt_" . $i;
                }
                else
                {
                    $sql .= " OR T.[発行ｽﾃｰﾀｽ] = :hakkoSt_" . $i;
                }
            }
            $sql .= "  ) ";
        }
        if (!empty($arrSearchParams['chk_uketori_st'])) {
            $i = 0;

            $sql .= "AND   ( ";
            foreach ($arrSearchParams['chk_uketori_st'] as $strCheckedVal){
                //カンマ区切り文字列を配列に変換する
                $arrUketoriSt = explode(',', $strCheckedVal);

                foreach ($arrUketoriSt as $strUketoriSt){
                    if($i === 0)
                    {
                        $sql .= "  T.[受取ｽﾃｰﾀｽ] = :uketoriSt_" . $i;
                    }
                    else
                    {
                        $sql .= " OR T.[受取ｽﾃｰﾀｽ] = :uketoriSt_" . $i;
                    }
                    $i++;
                }
            }
            $sql .= "  ) ";
        }
        if (!empty($arrSearchParams['sel_Tanto'])) {
            $sql .= "AND   FL.[承認ﾕｰｻﾞID] = :syoninId ";
        }
        if (!is_null($arrSearchParams['sel_SyoninRoot'])) {
            switch($arrSearchParams['sel_SyoninRoot']){
                case '2':
                    $sql .= "AND   T.[承認ﾌﾛｰ利用有無] = 1 ";
                    break;
                case '3':
                    $sql .= "AND   T.[承認ﾌﾛｰ利用有無] = 0 ";
                    break;

            }
        }
        //チェック有時、条件除外
        if (empty($arrSearchParams['chk_sakujo_flg'])) {
            $sql .= "AND   T.[削除ﾌﾗｸﾞ] = 0 ";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //パラメータ
        if (!empty($arrSearchParams['sel_EigyoshoCd']))
            $stmt->bindIntValue('kaiso2Cd', (int)$arrSearchParams['sel_EigyoshoCd']);
        if (!empty($arrSearchParams['sel_Uketori']))
            $stmt->bindIntValue('ukeKaiso1Cd', (int)$arrSearchParams['sel_Uketori']);
        if (!empty($arrSearchParams['sel_TenpoCd']))
            $stmt->bindIntValue('ukeKaiso2Cd', (int)$arrSearchParams['sel_TenpoCd']);
        if (!empty($arrSearchParams['sel_BumonCd']))
            $stmt->bindIntValue('ukeKaiso3Cd', (int)$arrSearchParams['sel_BumonCd']);
        if (!empty($arrSearchParams['txt_HakkouDateSt']))
            $stmt->bindStrValue('koukaiDateS', $arrSearchParams['txt_HakkouDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_HakkouDateEd']))
            $stmt->bindStrValue('koukaiDateE', $arrSearchParams['txt_HakkouDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_ShimeDateSt']))
            $stmt->bindIntValue('shimeDateS', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateSt']) );
        if (!empty($arrSearchParams['txt_ShimeDateEd']))
            $stmt->bindIntValue('shimeDateE', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateEd']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateSt']))
            $stmt->bindIntValue('nyukinKigenS', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateSt']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateEd']))
            $stmt->bindIntValue('nyukinKigenE', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateEd']) );
        if (!empty($arrSearchParams['txt_TourokuDateSt']))
            $stmt->bindStrValue('tourokuDateS', $arrSearchParams['txt_TourokuDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_TourokuDateEd']))
            $stmt->bindStrValue('tourokuDateE', $arrSearchParams['txt_TourokuDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_SeikyuNoSt']))
            $stmt->bindStrValue('seikyusyoNoS', $arrSearchParams['txt_SeikyuNoSt']);
        if (!empty($arrSearchParams['txt_SeikyuNoEd']))
            $stmt->bindStrValue('seikyusyoNoE', $arrSearchParams['txt_SeikyuNoEd']);
        if (!empty($arrSearchParams['txt_SeikyukinSt']))
            $stmt->bindIntValue('seikyuKingakuS', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinSt']));
        if (!empty($arrSearchParams['txt_SeikyukinEd']))
            $stmt->bindIntValue('seikyuKingakuE', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinEd']));
        if (!empty($arrSearchParams['chk_hakko_st'])) {
            $i = 0;
            foreach($arrSearchParams['chk_hakko_st'] as $strCheckedVal){
                $stmt->bindIntValue('hakkoSt_'.$i, $strCheckedVal);
                $i++;
            }
        }
        if (!empty($arrSearchParams['chk_uketori_st'])) {
            $i = 0;
            foreach ($arrSearchParams['chk_uketori_st'] as $strCheckedVal){
                //カンマ区切り文字列を配列に変換する
                $arrUketoriSt = explode(',', $strCheckedVal);

                foreach ($arrUketoriSt as $strUketoriSt){
                    $stmt->bindIntValue('uketoriSt_'.$i, $strUketoriSt);
                    $i++;
                }
            }
        }
        if (!empty($arrSearchParams['sel_Tanto']))
            $stmt->bindStrValue('syoninId', $arrSearchParams['sel_Tanto']);

        //データ取得
        return $stmt->selectArrayData();
    }



    /**
     * チェックボックス情報保持用
     *
     * @param array $arrSearchParams 検索条件
     * @return array 取得データ
     * @throws AspitException DBエラー発生時
     */
    public function selectSeikyuDataCheck(array $arrSearchParams): array
    {
        //ヒアドキュメント内に定数を展開
        $_ = function($s){return $s;};

        $sql = <<<SQL
SELECT
    T.[請求書番号]
    ,T.[改訂番号]
    ,T.[利用者区分]
    ,T.[階層1CD]
    ,T.[階層2CD]
    ,T.[階層3CD]
    FROM [dbo].[T_請求] AS T
    LEFT OUTER JOIN [dbo].[VM_請求階層] AS VMH
        ON T.[利用者区分] = VMH.[利用者区分]
        AND T.[階層1CD] = VMH.[階層1CD]
        AND T.[階層2CD] = VMH.[階層2CD]
        AND T.[階層3CD] = VMH.[階層3CD]
        AND VMH.[企業情報参照階層] IS NOT NULL
    LEFT OUTER JOIN [dbo].[VM_請求階層] AS VMU
        ON T.[受取先利用者区分] = VMU.[利用者区分]
        AND T.[受取先入力階層1CD] = VMU.[階層1CD]
        AND T.[受取先入力階層2CD] = VMU.[階層2CD]
        AND T.[受取先入力階層3CD] = VMU.[階層3CD]
        AND VMH.[企業情報参照階層] IS NOT NULL
    LEFT OUTER JOIN [dbo].[T_承認ﾌﾛｰ] AS FL
        ON T.[請求書番号] = FL.[請求書番号]
        AND FL.[種別] = 1
        AND T.[階層1CD] = FL.[階層1CD]
        AND T.[利用者区分] = FL.[利用者区分]
        AND FL.[最新ﾌﾗｸﾞ] = 1
  WHERE T.[利用者区分] = :riyosyaKbn
  AND   T.[階層1CD] = :kaiso1Cd

SQL;
        if (!empty($arrSearchParams['sel_EigyoshoCd'])) {
            $sql .= "AND   T.[階層2CD] = :kaiso2Cd ";
        }
        if (!empty($arrSearchParams['sel_Uketori'])) {
            $sql .= "AND   T.[受取先階層1CD] = :ukeKaiso1Cd ";
        }
        if (!empty($arrSearchParams['sel_TenpoCd'])) {
            $sql .= "AND   T.[受取先階層2CD] = :ukeKaiso2Cd ";
        }
        if (!empty($arrSearchParams['sel_BumonCd'])) {
            $sql .= "AND   T.[受取先階層3CD] = :ukeKaiso3Cd ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateSt'])) {
            $sql .= "AND   T.[公開日時] >= :koukaiDateS ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateEd'])) {
            $sql .= "AND   T.[公開日時] <= :koukaiDateE ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateSt'])) {
            $sql .= "AND   T.[請求締日] >= :shimeDateS ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateEd'])) {
            $sql .= "AND   T.[請求締日] <= :shimeDateE ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateSt'])) {
            $sql .= "AND   T.[入金期限] >= :nyukinKigenS ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateEd'])) {
            $sql .= "AND   T.[入金期限] <= :nyukinKigenE ";
        }
        if (!empty($arrSearchParams['txt_TourokuDateSt'])) {
            $sql .= "AND   T.[登録日時] >= :tourokuDateS ";
        }
        if (!empty($arrSearchParams['txt_TourokuDateEd'])) {
            $sql .= "AND   T.[登録日時] <= :tourokuDateE ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoSt'])) {
            $sql .= "AND   T.[請求書番号] >= :seikyusyoNoS ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoEd'])) {
            $sql .= "AND   T.[請求書番号] <= :seikyusyoNoE ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinSt'])) {
            $sql .= "AND   T.[請求金額] >= :seikyuKingakuS ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinEd'])) {
            $sql .= "AND   T.[請求金額] <= :seikyuKingakuE ";
        }
        if (!empty($arrSearchParams['chk_hakko_st'])) {
            $sql .= "AND   ( ";

            for ($i = 0; $i < count($arrSearchParams['chk_hakko_st']); $i++){
                if($i === 0)
                {
                    $sql .= "  T.[発行ｽﾃｰﾀｽ] = :hakkoSt_" . $i;
                }
                else
                {
                    $sql .= " OR T.[発行ｽﾃｰﾀｽ] = :hakkoSt_" . $i;
                }
            }
            $sql .= "  ) ";
        }
        if (!empty($arrSearchParams['chk_uketori_st'])) {
            $i = 0;

            $sql .= "AND   ( ";
            foreach ($arrSearchParams['chk_uketori_st'] as $strCheckedVal){
                //カンマ区切り文字列を配列に変換する
                $arrUketoriSt = explode(',', $strCheckedVal);

                foreach ($arrUketoriSt as $strUketoriSt){
                    if($i === 0)
                    {
                        $sql .= "  T.[受取ｽﾃｰﾀｽ] = :uketoriSt_" . $i;
                    }
                    else
                    {
                        $sql .= " OR T.[受取ｽﾃｰﾀｽ] = :uketoriSt_" . $i;
                    }
                    $i++;
                }
            }
            $sql .= "  ) ";
        }
        if (!empty($arrSearchParams['sel_Tanto'])) {
            $sql .= "AND   FL.[承認ﾕｰｻﾞID] = :syoninId ";
        }
        if (isset($arrSearchParams['sel_SyoninRoot'])) {
            switch($arrSearchParams['sel_SyoninRoot']){
                case '2':
                    $sql .= "AND   T.[承認ﾌﾛｰ利用有無] = 1 ";
                    break;
                case '3':
                    $sql .= "AND   T.[承認ﾌﾛｰ利用有無] = 0 ";
                    break;

            }
        }
        //チェック有時、条件除外
        if (empty($arrSearchParams['chk_sakujo_flg'])) {
            $sql .= "AND   T.[削除ﾌﾗｸﾞ] = 0 ";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //パラメータ
        if (!empty($arrSearchParams['sel_EigyoshoCd']))
            $stmt->bindIntValue('kaiso2Cd', (int)$arrSearchParams['sel_EigyoshoCd']);
        if (!empty($arrSearchParams['sel_Uketori']))
            $stmt->bindIntValue('ukeKaiso1Cd', (int)$arrSearchParams['sel_Uketori']);
        if (!empty($arrSearchParams['sel_TenpoCd']))
            $stmt->bindIntValue('ukeKaiso2Cd', (int)$arrSearchParams['sel_TenpoCd']);
        if (!empty($arrSearchParams['sel_BumonCd']))
            $stmt->bindIntValue('ukeKaiso3Cd', (int)$arrSearchParams['sel_BumonCd']);
        if (!empty($arrSearchParams['txt_HakkouDateSt']))
            $stmt->bindStrValue('koukaiDateS', $arrSearchParams['txt_HakkouDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_HakkouDateEd']))
            $stmt->bindStrValue('koukaiDateE', $arrSearchParams['txt_HakkouDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_ShimeDateSt']))
            $stmt->bindIntValue('shimeDateS', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateSt']) );
        if (!empty($arrSearchParams['txt_ShimeDateEd']))
            $stmt->bindIntValue('shimeDateE', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateEd']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateSt']))
            $stmt->bindIntValue('nyukinKigenS', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateSt']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateEd']))
            $stmt->bindIntValue('nyukinKigenE', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateEd']) );
        if (!empty($arrSearchParams['txt_TourokuDateSt']))
            $stmt->bindStrValue('tourokuDateS', $arrSearchParams['txt_TourokuDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_TourokuDateEd']))
            $stmt->bindStrValue('tourokuDateE', $arrSearchParams['txt_TourokuDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_SeikyuNoSt']))
            $stmt->bindStrValue('seikyusyoNoS', $arrSearchParams['txt_SeikyuNoSt']);
        if (!empty($arrSearchParams['txt_SeikyuNoEd']))
            $stmt->bindStrValue('seikyusyoNoE', $arrSearchParams['txt_SeikyuNoEd']);
        if (!empty($arrSearchParams['txt_SeikyukinSt']))
            $stmt->bindIntValue('seikyuKingakuS', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinSt']));
        if (!empty($arrSearchParams['txt_SeikyukinEd']))
            $stmt->bindIntValue('seikyuKingakuE', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinEd']));
        if (!empty($arrSearchParams['chk_hakko_st'])) {
            $i = 0;
            foreach($arrSearchParams['chk_hakko_st'] as $strCheckedVal){
                $stmt->bindIntValue('hakkoSt_'.$i, $strCheckedVal);
                $i++;
            }
        }
        if (!empty($arrSearchParams['chk_uketori_st'])) {
            $i = 0;
            foreach ($arrSearchParams['chk_uketori_st'] as $strCheckedVal){
                //カンマ区切り文字列を配列に変換する
                $arrUketoriSt = explode(',', $strCheckedVal);

                foreach ($arrUketoriSt as $strUketoriSt){
                    $stmt->bindIntValue('uketoriSt_'.$i, $strUketoriSt);
                    $i++;
                }
            }
        }
        if (!empty($arrSearchParams['sel_Tanto']))
            $stmt->bindStrValue('syoninId', $arrSearchParams['sel_Tanto']);

        //データ取得
        return $stmt->selectArrayData();
    }
}
