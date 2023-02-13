<?php
/**
 * Aspit
 */
declare(strict_types = 1);

namespace App\Controller\Portal\Dao\Bbs;

// App\Common
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Utility\Portal\CountUpIdx;
use App\Common\Enum\Portal\FileExtentionsImageType;
use App\Common\Enum\Portal\FileExtentionsPdfType;
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Portal\BaseAspitPortalDao;
use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Utility\AspitPath;
use Cake\I18n\Date;
use Cake\Utility\Text;


/**
 * 掲示板用のDAOクラス。
 *
 * @category DataAccessObject
 */
class BbsDao extends BaseAspitPortalDao {

	const P_CON_USER_TYPE_KIGYO      = 1;	//企業ユーザ
	const P_CON_USER_TYPE_SHIIRESAKI = 2;	//仕入先ユーザ
	private $i;

	/**
	 * コンストラクタ。
	 *
	 * @param AspitItem $info
	 *			Aspit基盤情報。
	 */
	public function __construct(AspitItem $info)
	{
		$this->i = new CountUpIdx();
		parent::__construct ( $info );
		$session = $this->getAspitSession();
		$this->data = [
				'userId' => $session->logonUserId(),
				'comCd' => $session->logonComCode(),
				'brcCd' => $session->logonBrcCode(),
				'userType' => $session->logonUserType(),
				'kubun' => $this->getRiyoKubunForKigyo(),
				'sysDate' => date('Y/m/d'),
				'sysDatetime' => date('Y/m/d H:i:s'),
		];
	}
	/**
	 * 企業向けの利用者区分を返す
	 * @return string
	 */
	private function getRiyoKubunForKigyo(){
		$userType = $this->getAspitSession()->logonUserType();
		if($userType == UserType::TENPO || $userType == UserType::SVR){
			return UserType::HONBU;
		}
		return $userType;
	}

	/**
	 * 掲示板新規取得
	 * @param string $apstrToukouCd [投稿番号]
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function afGetSinkiDispData($apstrToukouCd) {
		$aspitSession = $this->info->getAspitSession();
		// ログイン種別の設定
		$logonComCode = $aspitSession->logonComCode();	// 企業CD取得
		$xintComType = $logonUserType = $aspitSession->logonUserType(); // 利用者区分取得
		$logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得

		if($xintComType == 4){
			$xintComType = 3;
		}

		$xSql = "";
		$xSql .= "SELECT TBL_投稿者名称.名称 AS 投稿者名";
		$xSql .= "     , IsNull(PO_掲示板新規_社外.ﾒｰﾙｱﾄﾞﾚｽ, '') AS ﾒｰﾙｱﾄﾞﾚｽ";
		$xSql .= "     , Convert(Varchar, PO_掲示板新規_社外.投稿日,120) AS 投稿日時";
		$xSql .= "     , PO_掲示板新規_社外.ﾀｲﾄﾙ";
		$xSql .= "     , PO_掲示板新規_社外.要回答ﾌﾗｸﾞ";
		$xSql .= "     , PO_掲示板新規_社外.内容";
		$xSql .= "     , PO_掲示板新規_社外.掲載期間開始日";
		$xSql .= "     , PO_掲示板新規_社外.掲載期間終了日";
		$xSql .= "     , CASE WHEN PO_掲示板新規_社外.添付ﾌﾗｸﾞ <> 0";
		$xSql .= "            THEN 1 ELSE 0";
		$xSql .= "        END AS 添付ﾌｧｲﾙ存在ﾌﾗｸﾞ";
		$xSql .= "     , CASE WHEN (    PO_掲示板新規_社外.企業区分 = :xint_com_type_1";
		$xSql .= "                  AND PO_掲示板新規_社外.企業CD   = :comcd_1";
		$xSql .= "                  AND PO_掲示板新規_社外.店舗CD   = :brccd_1";
		$xSql .= "                 )";
		$xSql .= "            THEN 1 ELSE 0";
		$xSql .= "        END AS 自投稿ﾌﾗｸﾞ";
		$xSql .= "     , CASE WHEN (    (   PO_掲示板新規_社外.企業区分 <> :xint_com_type_2";
		$xSql .= "                       OR PO_掲示板新規_社外.企業CD   <> :comcd_2";
		$xSql .= "                       OR PO_掲示板新規_社外.店舗CD   <> :brccd_2";
		$xSql .= "                      )";
		$xSql .= "                  AND TBL_自回答.投稿番号 Is Null";
		$xSql .= "                  AND Convert(Varchar,ISNULL(PO_掲示板新規_社外.回答期限日,GetDate()),111) >= Convert(Varchar,Getdate(),111)";
		$xSql .= "                  AND :com_type_1 <> 1";
		$xSql .= "                 )";
		$xSql .= "            THEN 1 ELSE 0";
		$xSql .= "        END AS 回答可能ﾌﾗｸﾞ";
		$xSql .= "     , CASE WHEN (    PO_掲示板新規_社外.企業区分 = :xint_com_type_3";
		$xSql .= "                  AND PO_掲示板新規_社外.企業CD   = :comcd_3";
		$xSql .= "                  AND PO_掲示板新規_社外.店舗CD   = :brccd_3";
		$xSql .= "                  AND :com_type_2 <> 1";
		$xSql .= "                 )";
		$xSql .= "            THEN 1 ELSE 0";
		$xSql .= "        END AS 修正可能ﾌﾗｸﾞ";
		$xSql .= "     , CASE WHEN TBL_被回答.投稿番号 Is Not Null";
		$xSql .= "            THEN 1 ELSE 0";
		$xSql .= "        END AS 被回答ﾌﾗｸﾞ";
		$xSql .= "  FROM PO_掲示板新規_社外";
		$xSql .= "  LEFT JOIN"	;
		$xSql .= "       (" . $this->afGetSqlToukousyaName(0);
		$xSql .= "       ) AS TBL_投稿者名称";
		$xSql .= "    ON PO_掲示板新規_社外.企業区分 = TBL_投稿者名称.企業区分";
		$xSql .= "   AND PO_掲示板新規_社外.企業CD   = TBL_投稿者名称.企業CD";
		$xSql .= "   AND PO_掲示板新規_社外.店舗CD   = TBL_投稿者名称.店舗CD";
		$xSql .= "  LEFT JOIN";
		$xSql .= "       (SELECT DISTINCT 投稿番号";
		$xSql .= "          FROM PO_掲示板回答_社外";
		$xSql .= "         WHERE PO_掲示板回答_社外.階層CD = 1";
		$xSql .= "           AND PO_掲示板回答_社外.回答元企業区分 = :xint_com_type_4";
		$xSql .= "           AND PO_掲示板回答_社外.回答元企業CD   = :comcd_4";
		$xSql .= "           AND PO_掲示板回答_社外.回答元店舗CD   = :brccd_4";
		$xSql .= "           AND PO_掲示板回答_社外.投稿番号 = :apstr_toukou_cd_1";
		$xSql .= "       ) TBL_自回答";
		$xSql .= "    ON PO_掲示板新規_社外.投稿番号 = TBL_自回答.投稿番号";
		$xSql .= "  LEFT JOIN";
		$xSql .= "       (SELECT DISTINCT 投稿番号";
		$xSql .= "          FROM PO_掲示板回答_社外";
		$xSql .= "         WHERE PO_掲示板回答_社外.階層CD = 1";
		$xSql .= "           AND PO_掲示板回答_社外.回答先企業区分 = :xint_com_type_5";
		$xSql .= "           AND PO_掲示板回答_社外.回答先企業CD   = :comcd_5";
		$xSql .= "           AND PO_掲示板回答_社外.回答先店舗CD   = :brccd_5";
		$xSql .= "           AND PO_掲示板回答_社外.投稿番号 = :apstr_toukou_cd_2";
		$xSql .= "       ) TBL_被回答";
		$xSql .= "    ON PO_掲示板新規_社外.投稿番号 = TBL_被回答.投稿番号";
		$xSql .= " WHERE PO_掲示板新規_社外.投稿番号 = :apstr_toukou_cd_3";

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('apstr_toukou_cd_1', $apstrToukouCd);
		$stmt->bindStrValue('apstr_toukou_cd_2', $apstrToukouCd);
		$stmt->bindStrValue('apstr_toukou_cd_3', $apstrToukouCd);

		$stmt->bindIntValue('com_type_1', $logonUserType);
		$stmt->bindIntValue('com_type_2', $logonUserType);

		$stmt->bindIntValue('xint_com_type_1', $xintComType);
		$stmt->bindIntValue('xint_com_type_2', $xintComType);
		$stmt->bindIntValue('xint_com_type_3', $xintComType);
		$stmt->bindIntValue('xint_com_type_4', $xintComType);
		$stmt->bindIntValue('xint_com_type_5', $xintComType);

		$stmt->bindIntValue('comcd_1', $logonComCode);
		$stmt->bindIntValue('comcd_2', $logonComCode);
		$stmt->bindIntValue('comcd_3', $logonComCode);
		$stmt->bindIntValue('comcd_4', $logonComCode);
		$stmt->bindIntValue('comcd_5', $logonComCode);

		$stmt->bindIntValue('brccd_1', $logonBrcCode);
		$stmt->bindIntValue('brccd_2', $logonBrcCode);
		$stmt->bindIntValue('brccd_3', $logonBrcCode);
		$stmt->bindIntValue('brccd_4', $logonBrcCode);
		$stmt->bindIntValue('brccd_5', $logonBrcCode);

		$rows = $stmt->selectFirstRow();
		$stmt = null;
		return $rows;
	}


	/**
	 * 掲示板回答取得
	 * @param string $apstrToukouCd [投稿番号]
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function afGetKaitouDispData($apstrToukouCd) {
		$aspitSession = $this->info->getAspitSession();
		// ログイン種別の設定
		$logonComCode = $aspitSession->logonComCode();	// 企業CD取得
		$xintComType = $logonUserType = $aspitSession->logonUserType(); // 利用者区分取得
		$logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得

		if($xintComType == 4){
			$xintComType = 3;
		}
		$xSql = "";
		$xSql .= "SELECT PO_掲示板回答_社外.連番";
		$xSql .= "     , PO_掲示板回答_社外.階層CD";
		$xSql .= "     , TBL_投稿者名称.名称 AS 回答者名";
		$xSql .= "     , PO_掲示板回答_社外.更新日付";
		$xSql .= "     , CASE WHEN PO_掲示板回答_社外.更新日付 > TBL_下位回答.最古更新日時";
		$xSql .= "            THEN 1 ELSE 0";
		$xSql .= "        END AS 日付赤字ﾌﾗｸﾞ";
		$xSql .= "     , PO_掲示板回答_社外.ﾀｲﾄﾙ";
		$xSql .= "     , PO_掲示板回答_社外.要回答ﾌﾗｸﾞ";
		$xSql .= "     , PO_掲示板回答_社外.内容";
		$xSql .= "     , PO_掲示板回答_社外.添付ﾌﾗｸﾞ";
		$xSql .= "     , CASE WHEN (    TBL_回答済み.投稿番号 Is Null";
		$xSql .= "                  AND PO_掲示板回答_社外.回答先企業区分 = :xint_com_type_1";
		$xSql .= "                  AND PO_掲示板回答_社外.回答先企業CD   = :comcd_1";
		$xSql .= "                  AND PO_掲示板回答_社外.回答先店舗CD   = :brccd_1";
		$xSql .= "                  AND Convert(Varchar,ISNULL(PO_掲示板新規_社外.回答期限日,GetDate()),111) >= Convert(Varchar,Getdate(),111)";
		$xSql .= "                  AND :com_type_1 <> 1";
		$xSql .= "                 )";
		$xSql .= "            THEN 1 ELSE 0";
		$xSql .= "        END AS 回答可能ﾌﾗｸﾞ";
		$xSql .= "     , CASE WHEN (    PO_掲示板回答_社外.回答元企業区分 = :xint_com_type_2";
		$xSql .= "                  AND PO_掲示板回答_社外.回答元企業CD   = :comcd_2";
		$xSql .= "                  AND PO_掲示板回答_社外.回答元店舗CD   = :brccd_2";
		$xSql .= "                  AND Convert(Varchar,ISNULL(PO_掲示板新規_社外.回答期限日,GetDate()),111) >= Convert(Varchar,Getdate(),111)";
		$xSql .= "                  AND :com_type_2 <> 1";
		$xSql .= "                 )";
		$xSql .= "            THEN 1 ELSE 0";
		$xSql .= "        END AS 修正可能ﾌﾗｸﾞ";
		$xSql .= "     , CASE WHEN TBL_回答済み.投稿番号 Is Not Null";
		$xSql .= "            THEN 1 ELSE 0";
		$xSql .= "        END AS 被回答ﾌﾗｸﾞ";
		$xSql .= "  FROM PO_掲示板新規_社外";
		$xSql .= "  LEFT JOIN";
		$xSql .= "       PO_掲示板回答_社外";
		$xSql .= "    ON PO_掲示板新規_社外.投稿番号 = PO_掲示板回答_社外.投稿番号";
		$xSql .= "  LEFT JOIN"	;
		$xSql .= "       (" . $this->afGetSqlToukousyaName(0);
		$xSql .= "       ) AS TBL_投稿者名称";
		$xSql .= "    ON PO_掲示板回答_社外.回答元企業区分 = TBL_投稿者名称.企業区分";
		$xSql .= "   AND PO_掲示板回答_社外.回答元企業CD   = TBL_投稿者名称.企業CD";
		$xSql .= "   AND PO_掲示板回答_社外.回答元店舗CD   = TBL_投稿者名称.店舗CD";
		$xSql .= "  LEFT JOIN";
		$xSql .= "       (SELECT PO_掲示板回答_社外.投稿番号";
		$xSql .= "             , PO_掲示板回答_社外.連番";
		$xSql .= "             , CASE WHEN TBL_下位回答.投稿番号 Is Null";
		$xSql .= "                    THEN '9999/99/99'";
		$xSql .= "                    ELSE MIN(TBL_下位回答.更新日付)";
		$xSql .= "                END AS 最古更新日時";
		$xSql .= "          FROM PO_掲示板回答_社外";
		$xSql .= "          LEFT JOIN";
		$xSql .= "               PO_掲示板回答_社外 AS TBL_下位回答";
		$xSql .= "            ON PO_掲示板回答_社外.投稿番号   = TBL_下位回答.投稿番号";
		$xSql .= "           AND PO_掲示板回答_社外.回答親連番 = TBL_下位回答.回答親連番";
		$xSql .= "           AND PO_掲示板回答_社外.階層CD     < TBL_下位回答.階層CD";
		$xSql .= "         GROUP BY";
		$xSql .= "               PO_掲示板回答_社外.投稿番号";
		$xSql .= "             , PO_掲示板回答_社外.連番";
		$xSql .= "             , TBL_下位回答.投稿番号";
		$xSql .= "       ) AS TBL_下位回答";
		$xSql .= "    ON PO_掲示板回答_社外.投稿番号 = TBL_下位回答.投稿番号";
		$xSql .= "   AND PO_掲示板回答_社外.連番 = TBL_下位回答.連番";
		$xSql .= "  LEFT JOIN";
		$xSql .= "       PO_掲示板回答_社外 AS TBL_回答済み";
		$xSql .= "    ON PO_掲示板回答_社外.投稿番号 = TBL_回答済み.投稿番号";
		$xSql .= "   AND PO_掲示板回答_社外.連番 = TBL_回答済み.回答対象連番";
		$xSql .= " WHERE PO_掲示板新規_社外.投稿番号 = :apstr_toukou_cd_1";
		$xSql .= "   AND PO_掲示板回答_社外.投稿番号 Is Not Null";
		If($xintComType <> 1){
			$xSql .= "   AND (   PO_掲示板新規_社外.閲覧ﾌﾗｸﾞ = 1";
			$xSql .= "        OR (    PO_掲示板回答_社外.回答元企業区分 = :xint_com_type_3";
			$xSql .= "            AND PO_掲示板回答_社外.回答元企業CD   = :comcd_3";
			$xSql .= "            AND PO_掲示板回答_社外.回答元店舗CD   = :brccd_3";
			$xSql .= "           )";
			$xSql .= "        OR (    PO_掲示板回答_社外.回答先企業区分 = :xint_com_type_4";
			$xSql .= "            AND PO_掲示板回答_社外.回答先企業CD   = :comcd_4";
			$xSql .= "            AND PO_掲示板回答_社外.回答先店舗CD   = :brccd_4";
			$xSql .= "           )";
			$xSql .= "       )";
		}
		$xSql .= " ORDER BY ";
		$xSql .= "       PO_掲示板新規_社外.投稿番号 desc";
		$xSql .= "     , PO_掲示板回答_社外.回答親連番";
		$xSql .= "     , PO_掲示板回答_社外.階層CD";

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('apstr_toukou_cd_1', $apstrToukouCd);

		$stmt->bindStrValue('com_type_1', $logonUserType);
		$stmt->bindStrValue('com_type_2', $logonUserType);

		$stmt->bindIntValue('xint_com_type_1', $xintComType);
		$stmt->bindIntValue('xint_com_type_2', $xintComType);

		$stmt->bindIntValue('comcd_1', $logonComCode);
		$stmt->bindIntValue('comcd_2', $logonComCode);

		$stmt->bindIntValue('brccd_1', $logonBrcCode);
		$stmt->bindIntValue('brccd_2', $logonBrcCode);

		If($xintComType <> 1){
			$stmt->bindIntValue('xint_com_type_3', $xintComType);
			$stmt->bindIntValue('xint_com_type_4', $xintComType);

			$stmt->bindIntValue('comcd_3', $logonComCode);
			$stmt->bindIntValue('comcd_4', $logonComCode);

			$stmt->bindIntValue('brccd_3', $logonBrcCode);
			$stmt->bindIntValue('brccd_4', $logonBrcCode);
		}

		$rows = $stmt->selectArrayData();
		$stmt = null;
		return $rows;
	}

	/**
	 * 掲示板既読処理
	 * @param string $apstrToukouCd [投稿番号]
	 * @return true
	 * @throws AspitException DBエラー発生時
	 */
	public function afUpdateStatusWhenIsNotAspitAdmin($apstrToukouCd){
		$aspitSession = $this->info->getAspitSession();
		// ログイン種別の設定
		$logonComCode = $aspitSession->logonComCode();	// 企業CD取得
		$xintComType = $aspitSession->logonUserType(); // 利用者区分取得
		$logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得
		$logonId = $aspitSession->logonUserId();

		if($xintComType == 1){
			return true;
		}

		if($xintComType == 4){
			$xintComType = 3;
		}

		$xSql = "";
		$xSql .= "INSERT INTO PO_掲示板ｽﾃｰﾀｽ_社外";
		$xSql .= "     ( 投稿番号";
		$xSql .= "     , 連番";
		$xSql .= "     , 投稿元企業区分";
		$xSql .= "     , 投稿元企業CD";
		$xSql .= "     , 投稿元店舗CD";
		$xSql .= "     , 投稿先企業区分";
		$xSql .= "     , 投稿先企業CD";
		$xSql .= "     , 投稿先店舗CD";
		$xSql .= "     , 回答ﾌﾗｸﾞ";
		$xSql .= "     , 既読ﾌﾗｸﾞ";
		$xSql .= "     , ﾕｰｻﾞID";
		$xSql .= "     , 更新日付)";
		$xSql .= "SELECT TBL_被投稿データ.投稿番号";
		$xSql .= "     , TBL_被投稿データ.連番";
		$xSql .= "     , TBL_被投稿データ.元企業区分";
		$xSql .= "     , TBL_被投稿データ.元企業CD";
		$xSql .= "     , TBL_被投稿データ.元店舗CD";
		$xSql .= "     , :xint_com_type_1";
		$xSql .= "     , :comcd_1";
		$xSql .= "     , :brccd_1";
		$xSql .= "     , 0";
		$xSql .= "     , 1";
		$xSql .= "     , :logon_id";
		$xSql .= "     , ". date_create('now')->format('Y/m/d H:i:s');
		$xSql .= "  FROM (SELECT PO_掲示板新規_社外.投稿番号 AS 投稿番号";
		$xSql .= "             , 0                     AS 連番";
		$xSql .= "             , PO_掲示板新規_社外.企業区分 AS 元企業区分";
		$xSql .= "             , PO_掲示板新規_社外.企業CD   AS 元企業CD";
		$xSql .= "             , PO_掲示板新規_社外.店舗CD   AS 元店舗CD";
		$xSql .= "          FROM PO_掲示板新規_社外";
		$xSql .= "         WHERE PO_掲示板新規_社外.投稿番号 = :apstr_toukou_cd_1";
		$xSql .= "           AND (   PO_掲示板新規_社外.企業区分 <> :xint_com_type_2";
		$xSql .= "                OR PO_掲示板新規_社外.企業CD   <> :comcd_2";
		$xSql .= "                OR PO_掲示板新規_社外.店舗CD   <> :brccd_2";
		$xSql .= "               )";
		$xSql .= "         UNION ";
		$xSql .= "        SELECT PO_掲示板回答_社外.投稿番号       AS 投稿番号";
		$xSql .= "             , PO_掲示板回答_社外.連番           AS 連番";
		$xSql .= "             , PO_掲示板回答_社外.回答元企業区分 AS 元企業区分";
		$xSql .= "             , PO_掲示板回答_社外.回答元企業CD   AS 元企業CD";
		$xSql .= "             , PO_掲示板回答_社外.回答元店舗CD   AS 元店舗CD";
		$xSql .= "          FROM PO_掲示板回答_社外";
		$xSql .= "         WHERE PO_掲示板回答_社外.投稿番号 = :apstr_toukou_cd_2";
		$xSql .= "           AND PO_掲示板回答_社外.回答先企業区分 = :xint_com_type_3";
		$xSql .= "           AND PO_掲示板回答_社外.回答先企業CD   = :comcd_3";
		$xSql .= "           AND PO_掲示板回答_社外.回答先店舗CD   = :brccd_3";
		$xSql .= "       ) AS TBL_被投稿データ";
		$xSql .= "  LEFT JOIN";
		$xSql .= "       PO_掲示板ｽﾃｰﾀｽ_社外";
		$xSql .= "    ON TBL_被投稿データ.投稿番号    = PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号";
		$xSql .= "   AND TBL_被投稿データ.連番        = PO_掲示板ｽﾃｰﾀｽ_社外.連番";
		$xSql .= "   AND TBL_被投稿データ.元企業区分  = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元企業区分";
		$xSql .= "   AND TBL_被投稿データ.元企業CD    = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元企業CD";
		$xSql .= "   AND TBL_被投稿データ.元店舗CD    = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元店舗CD";
		$xSql .= "   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :xint_com_type_4";
		$xSql .= "   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comcd_4";
		$xSql .= "   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brccd_4";

		$stmt = $this->prepare($xSql);

		$stmt->bindStrValue('apstr_toukou_cd_1', $apstrToukouCd);
		$stmt->bindStrValue('apstr_toukou_cd_2', $apstrToukouCd);

		$stmt->bindIntValue('xint_com_type_1', $xintComType);
		$stmt->bindIntValue('xint_com_type_2', $xintComType);
		$stmt->bindIntValue('xint_com_type_3', $xintComType);
		$stmt->bindIntValue('xint_com_type_4', $xintComType);

		$stmt->bindIntValue('comcd_1', $logonComCode);
		$stmt->bindIntValue('comcd_2', $logonComCode);
		$stmt->bindIntValue('comcd_3', $logonComCode);
		$stmt->bindIntValue('comcd_4', $logonComCode);

		$stmt->bindIntValue('brccd_1', $logonBrcCode);
		$stmt->bindIntValue('brccd_2', $logonBrcCode);
		$stmt->bindIntValue('brccd_3', $logonBrcCode);
		$stmt->bindIntValue('brccd_4', $logonBrcCode);

		$stmt->bindStrValue('logon_id', $logonId);

		$stmt->executeSql();
		$stmt = null;

		$xSql = "";
		$xSql .= "UPDATE PO_掲示板ｽﾃｰﾀｽ_社外";
		$xSql .= "   SET 既読ﾌﾗｸﾞ = 1";
		$xSql .= "     , ﾕｰｻﾞID   = :logon_id";
		$xSql .= "     , 更新日付 = ". date_create('now')->format('Y/m/d H:i:s');
		$xSql .= " WHERE PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号 = :apstr_toukou_cd";
		$xSql .= "   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :xint_com_type";
		$xSql .= "   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comcd";
		$xSql .= "   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brccd";

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('logon_id', $logonId);
		$stmt->bindStrValue('apstr_toukou_cd', $apstrToukouCd);
		$stmt->bindIntValue('xint_com_type', $xintComType);
		$stmt->bindIntValue('comcd', $logonComCode);
		$stmt->bindIntValue('brccd', $logonBrcCode);

		$stmt->executeSql();
		$stmt = null;

		return true;
	}

	/**
	 * ファイル情報の取得
	 * @param string $apstrToukouCd [投稿番号]
	 * @param string $apstrSysDate [更新日時]
	 * @param string $seqNo [連番]
	 * @return array ファイル情報の配列
	 */
	public function afGetFileInfo($apstrToukouCd, $apstrSysDate, $apintSeqNo) {
		$xSql = "";
		$stmt = null;
		if(!empty($apstrSysDate)){
			$xSql .= "SELECT ﾌｧｲﾙ名 AS hidFileName";
			$xSql .= "     , 1 AS 添付ﾌﾗｸﾞ";
			$xSql .= "     , '' AS hidOldFileName";
			$xSql .= "  FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外";
			$xSql .= " WHERE SESSIONID = :session_id";
			$xSql .= "   AND 作成日時  = :apstr_sys_date";

			$stmt = $this->prepare($xSql);
			$stmt->bindStrValue('session_id', $this->getAspitId());
			$stmt->bindStrValue('apstr_sys_date', $apintSeqNo);
		}else if(empty($seqNo)){
			$xSql .= "SELECT ﾌｧｲﾙ名1K AS hidFileName";
			$xSql .= "     , 添付ﾌﾗｸﾞ";
			$xSql .= "     , ﾌｧｲﾙ名1 AS hidOldFileName";
			$xSql .= "  FROM PO_掲示板新規_社外";
			$xSql .= " WHERE 投稿番号 = :apstr_toukou_cd";

			$stmt = $this->prepare($xSql);
			$stmt->bindStrValue('apstr_toukou_cd', $apstrToukouCd);
		}else{
			$xSql .= "SELECT ﾌｧｲﾙ名 AS hidFileName";
			$xSql .= "     , 添付ﾌﾗｸﾞ";
			$xSql .= "     , '' AS hidOldFileName";
			$xSql .= "  FROM PO_掲示板回答_社外";
			$xSql .= " WHERE 投稿番号 = :apstr_toukou_cd";
			$xSql .= "   AND 連番     =  :apint_seq_no";

			$stmt = $this->prepare($xSql);
			$stmt->bindStrValue('apstr_toukou_cd', $apstrToukouCd);
			$stmt->bindStrValue('apint_seq_no', $apintSeqNo);
		}

		$row = $stmt->selectFirstRow();


		$row['hidFlgImage'] = 0;
		$row['hidFlgPdf'] = 0;

		$row['hidFlgOldData'] = $row['添付ﾌﾗｸﾞ'] == 2 ? 1 : 0;

		if($row['hidFlgOldData']){
			return;
		}

		// ファイルの拡張子取得
		$ext = substr($row['hidFileName'], strrpos($row['hidFileName'], '.') + 1);

		if(in_array(strtolower($ext), array_map('strtolower', FileExtentionsImageType::getList()))){
			$row['hidFlgImage'] = 1; // 画像ファイル
		}
		if(in_array(strtolower($ext), array_map('strtolower', FileExtentionsPdfType::getList () ) )) {
			$row ['hidFlgPdf'] = 1; // PDFファイル
		}

		return $row;
	}

	public function asDownload($apstrToukouCd, $apstrSysDate, $seqNo){
		$xSql = "";
		$sessionId  = $this->getAspitID();
		if(!empty($apstrSysDate)){
			$xSql .= "SELECT ﾌｧｲﾙ";
			$xSql .= "  FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外";
			$xSql .= " WHERE SESSIONID = :sessionId1str";
			$xSql .= "   AND 作成日時  = :apstrSysDate1str";
		}else if(empty($seqNo)){
			$xSql .= "SELECT 添付ﾌｧｲﾙ";
			$xSql .= "  FROM PO_掲示板新規_社外";
			$xSql .= " WHERE 投稿番号 = :apstrToukouCd1str";
		}else{
			$xSql .= "SELECT 添付ﾌｧｲﾙ";
			$xSql .= "  FROM PO_掲示板回答_社外";
			$xSql .= " WHERE 投稿番号 = :apstrToukouCd1str";
			$xSql .= "   AND 連番     =  :seqNo1int";
		}
		return $this->prepareAndBindValueArray($xSql
			,compact('apstrToukouCd', 'apstrSysDate', 'seqNo', 'sessionId')
		)->selectFirstData();
	}

	public function afGetInitKaitouData($apstrToukouCd, $apstrSysDate, $seqNo, $isUpdate) {
		$xSql = "";

		if ($isUpdate) {
			// ☆ 回答修正の場合 ☆;
			// 添付ファイルがある場合ワークに登録;
			// TODO データベースのSessionIDの型を変更する
			/*
			$xSql .= "INSERT INTO PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外";
			$xSql .= "     ( SESSIONID";
			$xSql .= "     , 作成日時";
			$xSql .= "     , ﾌｧｲﾙ名";
			$xSql .= "     , ﾌｧｲﾙ ) ";
			$xSql .= "SELECT :session_id";
			$xSql .= "     , :apstr_sys_date";
			$xSql .= "     , PO_掲示板回答_社外.ﾌｧｲﾙ名";
			$xSql .= "     , PO_掲示板回答_社外.添付ﾌｧｲﾙ";
			$xSql .= "  FROM PO_掲示板回答_社外";
			$xSql .= " WHERE PO_掲示板回答_社外.投稿番号 = :apstr_toukou_cd";
			$xSql .= "   AND PO_掲示板回答_社外.連番 = :apint_seq_no";
			$xSql .= "   AND PO_掲示板回答_社外.添付ﾌﾗｸﾞ <> 0";

			$stmt = $this->prepare($xSql);
			$stmt->bindStrValue('apstr_toukou_cd', $apstrToukouCd);
			$stmt->bindStrValue('apint_seq_no', $seqNo);
			$stmt->bindStrValue('session_id', $this->aspitId());
			$stmt->bindStrValue('apstr_sys_date', $seqNo);


			$stmt->executeSql();

			*/

			$stmt = null;
			$xSql = "";

			// 回答データ取得;
			$xSql .= "SELECT PO_掲示板回答_社外.ﾀｲﾄﾙ AS txtTitle";
			$xSql .= "     , PO_掲示板回答_社外.要回答ﾌﾗｸﾞ AS chkMustRes";
			$xSql .= "     , PO_掲示板回答_社外.重要ﾌﾗｸﾞ AS chkImportant";
			$xSql .= "     , PO_掲示板回答_社外.内容 AS txtNaiyou";
			$xSql .= "     , CASE WHEN TBL_回答.投稿番号 Is Not Null";
			$xSql .= "            THEN 1";
			$xSql .= "            ELSE 0 END AS hidIsAnswered";
			$xSql .= "  FROM PO_掲示板回答_社外";
			$xSql .= "  LEFT JOIN";
			$xSql .= "       PO_掲示板回答_社外 AS TBL_回答";
			$xSql .= "    ON PO_掲示板回答_社外.投稿番号 = TBL_回答.投稿番号";
			$xSql .= "   AND PO_掲示板回答_社外.連番     = TBL_回答.回答対象連番";
			$xSql .= " WHERE PO_掲示板回答_社外.投稿番号 = :apstr_toukou_cd";
			$xSql .= "   AND PO_掲示板回答_社外.連番 = :apint_seq_no";


			$stmt = $this->prepare($xSql);
			$stmt->bindStrValue('apstr_toukou_cd', $apstrToukouCd);
			$stmt->bindStrValue('apint_seq_no', $seqNo);

			return $stmt->selectFirstRow();
		}

		// ☆ 新規回答の場合 ☆
		// 初期表示用の値を取得;
		if($seqNo == 0){
			$xSql .= "SELECT 'Re:' + CONVERT (varchar(100), PO_掲示板新規_社外.ﾀｲﾄﾙ) AS txtTitle";
			$xSql .= "     , 0 AS chkMustRes";
			$xSql .= "     , 0 AS chkImportant";
			$xSql .= "     , '' AS txtNaiyou";
			$xSql .= "     , 0 AS hidIsAnswered";
			$xSql .= "  FROM PO_掲示板新規_社外";
			$xSql .= " WHERE PO_掲示板新規_社外.投稿番号 = :apstr_toukou_cd";

			$stmt = $this->prepare($xSql);
			$stmt->bindStrValue('apstr_toukou_cd', $apstrToukouCd);

			return $stmt->selectFirstRow();
		}

		$xSql .= "SELECT 'Re:' + CONVERT (varchar(100), PO_掲示板回答_社外.ﾀｲﾄﾙ) AS txtTitle";
		$xSql .= "     , 0 AS chkMustRes";
		$xSql .= "     , 0 AS chkImportant";
		$xSql .= "     , '' AS txtNaiyou";
		$xSql .= "     , 0 AS hidIsAnswered";
		$xSql .= "  FROM PO_掲示板回答_社外";
		$xSql .= " WHERE PO_掲示板回答_社外.投稿番号 = :apstr_toukou_cd";
		$xSql .= "   AND PO_掲示板回答_社外.連番 = :apint_seq_no";

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('apstr_toukou_cd', $apstrToukouCd);
		$stmt->bindStrValue('apint_seq_no', $seqNo);

		return $stmt->selectFirstRow();

	}

	public function afKaitou($data, $isUpdate){
		$data['hidSessionID'] = $this->getAspitID();

		$aspitSession = $this->getAspitSession();

		$data['ComCd'] = $aspitSession->logonComCode();
		$data['BrcCd'] = $aspitSession->logonComCode();
		$data['LoginID'] = $aspitSession->logonUserId();
		$data['ComName'] = $aspitSession->logonComName();
		$data['BrcName'] = $aspitSession->logonBrcName();
		$data['xintComType'] = $aspitSession->logonUserType();
		if($data['xintComType'] == 4){
			$data['xintComType'] = 3;
		}
		$data['cfSetDatetime'] = date('Y/m/d H:i:s');
		$data['hidKaisou']++;


		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		if(!$isUpdate){
			if($data['chkMustRes'] == 1 && $data['hidKaisou'] >= 99 - 1){
				throw new AspitException("これ以上回答要求はできません。\n投稿画面から新規に登録を行ってください。");
			}

			$xSql = <<< EOM
				INSERT INTO PO_掲示板回答_社外 (
				       投稿番号
				     , 連番
				     , 回答元企業区分
				     , 回答元企業CD
				     , 回答元店舗CD
				     , 回答先企業区分
				     , 回答先企業CD
				     , 回答先店舗CD
				     , 回答者名称
				     , 回答日
				     , ﾀｲﾄﾙ
				     , 内容
				     , 回答対象連番
				     , 回答親連番
				     , 階層CD
				     , 要回答ﾌﾗｸﾞ
				     , 重要ﾌﾗｸﾞ
				     , 添付ﾌﾗｸﾞ
				     , 添付ﾌｧｲﾙ
				     , ﾌｧｲﾙ名
				     , 回答ﾌﾗｸﾞ
				     , ﾕｰｻﾞID
				     , 更新日付 )
EOM;
			if($data['hidSeqNo'] == 0){
				$xSql .= <<< EOM
					SELECT PO_掲示板新規_社外.投稿番号
					     , (SELECT IsNull(Max(Convert(Numeric, 連番)) + 1, 1)
					          FROM PO_掲示板回答_社外
					         WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str
					       ) AS 連番
					     , :xintComType{$i}int
					     , :ComCd{$i}int
					     , :BrcCd{$i}int
					     , PO_掲示板新規_社外.企業区分
					     , PO_掲示板新規_社外.企業CD
					     , PO_掲示板新規_社外.店舗CD
					     , :ComName{$i}str + :BrcName{$i}str
					     , GetDate()
					     , :txtTitle{$i}str
					     , :txtNaiyou{$i}str
					     ,  :hidSeqNo{$i}int
					     , (SELECT IsNull(Max(連番) + 1, 1)
					          FROM PO_掲示板回答_社外
					         WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str
					       ) AS 連番
					     , :hidKaisou{$i}int
					     , :chkMustRes{$i}int
					     , :chkImportant{$i}int
					     , CASE WHEN WM_ﾌｧｲﾙ.投稿番号 Is Not Null
					            THEN 1
					            ELSE 0 END
					     , WM_ﾌｧｲﾙ.ﾌｧｲﾙ
					     , WM_ﾌｧｲﾙ.ﾌｧｲﾙ名
					     , 0
					     , :LoginID{$i}str
					     , :cfSetDatetime{$i}str
					  FROM PO_掲示板新規_社外
					  LEFT JOIN
					       (SELECT :hidToukouCd{$i}str AS 投稿番号
					             , ﾌｧｲﾙ名
					             , ﾌｧｲﾙ
					          FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
					         WHERE SESSIONID = :hidSessionId{$i}str
					           AND 作成日時  = :hidSysDate{$i}str
					       ) WM_ﾌｧｲﾙ
					    ON PO_掲示板新規_社外.投稿番号 = WM_ﾌｧｲﾙ.投稿番号
					 WHERE PO_掲示板新規_社外.投稿番号 = :hidToukouCd{$i}str
EOM;
			}else{
				$xSql .= <<< EOM
					SELECT PO_掲示板回答_社外.投稿番号
					     , (SELECT IsNull(Max(Convert(Numeric, 連番)) + 1, 1)
					          FROM PO_掲示板回答_社外
					         WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str
					       ) AS 連番
					     , :xintComType{$i}int
					     , :ComCd{$i}int
					     , :BrcCd{$i}int
					     , PO_掲示板回答_社外.回答元企業区分
					     , PO_掲示板回答_社外.回答元企業CD
					     , PO_掲示板回答_社外.回答元店舗CD
					     , :ComName{$i}str + :BrcName{$i}str
					     , GetDate()
					     , :txtTitle{$i}str
					     , :txtNaiyou{$i}str
					     , :hidSeqNo{$i}int
					     , PO_掲示板回答_社外.回答親連番
					     , :hidKaisou{$i}int
					     , :chkMustRes{$i}int
					     , :chkImportant{$i}int
					     , CASE WHEN WM_ﾌｧｲﾙ.投稿番号 Is Not Null
					            THEN 1
					            ELSE 0 END
					     , WM_ﾌｧｲﾙ.ﾌｧｲﾙ
					     , WM_ﾌｧｲﾙ.ﾌｧｲﾙ名
					     , 0
					     , :LoginID{$i}str
					     , :cfSetDatetime{$i}str
					  FROM PO_掲示板回答_社外
					  LEFT JOIN
					       (SELECT :hidToukouCd{$i}str AS 投稿番号
					             ,  :hidSeqNo{$i}int AS 連番
					             , ﾌｧｲﾙ名
					             , ﾌｧｲﾙ
					          FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
					         WHERE SESSIONID = :hidSessionId{$i}str
					           AND 作成日時  = :hidSysDate{$i}str
					       ) WM_ﾌｧｲﾙ
					    ON PO_掲示板回答_社外.投稿番号 = WM_ﾌｧｲﾙ.投稿番号
					   AND PO_掲示板回答_社外.連番 = WM_ﾌｧｲﾙ.連番
					 WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str
					   AND PO_掲示板回答_社外.連番 = :hidSeqNo{$i}int
EOM;
			}
			$this->prepareAndBindValueArray($xSql, $data)->executeSql();

			if($data['hidSeqNo'] != 0){
				$xSql = <<< EOM
					UPDATE PO_掲示板回答_社外
					   SET 回答ﾌﾗｸﾞ = 1
					 WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str
					   AND PO_掲示板回答_社外.連番 = :hidSeqNo{$i}str
EOM;
				// SQLの実行
				$this->prepareAndBindValueArray($xSql, $data)->executeSql();
			}

			$xSql = <<< EOM
				UPDATE PO_掲示板ｽﾃｰﾀｽ_社外
				   SET 回答ﾌﾗｸﾞ = 1
				 WHERE 投稿番号       = :hidToukouCd{$i}str
				   AND 連番           =  :hidSeqNo{$i}int
				   AND 投稿先企業区分 =  :xintComType{$i}int
				   AND 投稿先企業CD   =  :ComCd{$i}int
				   AND 投稿先店舗CD   =  :BrcCd{$i}int
EOM;

			// SQLの実行
			$this->prepareAndBindValueArray($xSql, $data)->executeSql();
			return;
		}

		$xSql = <<< EOM
			UPDATE PO_掲示板回答_社外
			   SET ﾀｲﾄﾙ       = :txtTitle{$i}str
			     , 内容       = :txtNaiyou{$i}str
			     , 要回答ﾌﾗｸﾞ = :chkMustRes{$i}int
			     , 重要ﾌﾗｸﾞ   = :chkImportant{$i}int
			     , 添付ﾌﾗｸﾞ   = CASE WHEN TBL_添付ﾌｧｲﾙ.投稿番号 Is Null
			                         THEN 0
			                         ELSE 1 END
			     , 添付ﾌｧｲﾙ   = TBL_添付ﾌｧｲﾙ.ﾌｧｲﾙ
			     , ﾌｧｲﾙ名     = TBL_添付ﾌｧｲﾙ.ﾌｧｲﾙ名
			     , ﾕｰｻﾞID     = :LoginID{$i}str
			     , 更新日付   = :cfSetDatetime{$i}str
			  FROM PO_掲示板回答_社外
			  LEFT JOIN
			       (SELECT :hidToukouCd{$i}str AS 投稿番号
			             ,  :hidSeqNo{$i}str AS 連番
			             , PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.ﾌｧｲﾙ名
			             , PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.ﾌｧｲﾙ
			          FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			         WHERE PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.SESSIONID = :hidSessionId{$i}str
			           AND PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.作成日時  = :hidSysDate{$i}str
			       ) AS TBL_添付ﾌｧｲﾙ
			    ON PO_掲示板回答_社外.投稿番号 = TBL_添付ﾌｧｲﾙ.投稿番号
			   AND PO_掲示板回答_社外.連番 = TBL_添付ﾌｧｲﾙ.連番
			 WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str
			   AND PO_掲示板回答_社外.連番 = :hidSeqNo{$i}int
EOM;
		// SQL実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		$xSql = <<< EOM
			UPDATE PO_掲示板ｽﾃｰﾀｽ_社外
			   SET 回答ﾌﾗｸﾞ = 0
			 WHERE PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号 = :hidToukouCd{$i}str
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.連番 = :hidSeqNo{$i}int
EOM;
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();
	}

	/**
	 * 投稿先データ取得
	 * @param $vlngUserType
	 * @param $vstrToukouCd
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function afCreateSQLKaitouToukousakiData($data, $isUpdate, $vlngUserType): array {
		$data['ComCd'] = $aspitSession->logonComCode();
		$data['BrcCd'] = $aspitSession->logonComCode();

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		$xSql = "";
		if($vlngUserType == P_CON_USER_TYPE_KIGYO){
			$xSql .= <<< SQL
				 SELECT PO_掲示板回答_社外.回答先企業CD AS 仕入先CD
				      , PO_掲示板回答_社外.回答先店舗CD AS 営業所CD
				      , M_企業.企業略称
				      , M_店舗.店舗名称
				      , PO_掲示板回答_社外.回答日
				      , PO_掲示板回答_社外.ﾀｲﾄﾙ
				      , PO_掲示板回答_社外.内容
				      , PO_掲示板回答_社外.要回答ﾌﾗｸﾞ
				      , PO_掲示板回答_社外.重要ﾌﾗｸﾞ
				      , PO_掲示板回答_社外.添付ﾌﾗｸﾞ
				   FROM PO_掲示板回答_社外
				  INNER JOIN (SELECT M_送信ﾒｰﾙ管理.仕入先CD
				                FROM M_送信ﾒｰﾙ管理
				               INNER JOIN M_企業仕入先
				                  ON M_送信ﾒｰﾙ管理.仕入先CD = M_企業仕入先.仕入先CD
				                 AND M_企業仕入先.企業CD = :ComCd{$i}int
				               WHERE M_送信ﾒｰﾙ管理.業務区分 = 1
				                 AND M_送信ﾒｰﾙ管理.企業CD IN (0, :ComCd{$i}int )
				                 AND M_送信ﾒｰﾙ管理.店舗CD IN (0, :BrcCd{$i}int )
				               GROUP BY M_送信ﾒｰﾙ管理.仕入先CD
				             ) TMP_仕入先
				     ON PO_掲示板回答_社外.回答先企業CD = TMP_仕入先.仕入先CD
				   LEFT JOIN M_企業
				     ON M_企業.企業CD = :ComCd{$i}int
				   LEFT JOIN M_店舗
				     ON M_店舗.企業CD = M_企業.企業CD
				    AND M_店舗.店舗CD = :BrcCd{$i}int
				  WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str
SQL;
			if(!$isUpdate){
				$xSql .= <<< SQL
					 AND PO_掲示板回答_社外.連番 = (SELECT Max(連番)
					                             FROM PO_掲示板回答_社外
					                            WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str )
SQL;
			}else{
				$xSql .= " AND PO_掲示板回答_社外.連番 = :hidSeqNo{$i}int";
			}

			$xSql .= <<< SQL
				    AND PO_掲示板回答_社外.回答元企業区分 = 3
				    AND PO_掲示板回答_社外.回答先企業区分 = 2
SQL;
		}else{
			$xSql .= <<< SQL
				 SELECT PO_掲示板回答_社外.回答先企業CD AS 企業CD
				      , PO_掲示板回答_社外.回答先店舗CD AS 店舗CD
				      , M_仕入先.仕入先略称
				      , M_仕入先営業所.営業所名称
				      , PO_掲示板回答_社外.回答日
				      , PO_掲示板回答_社外.ﾀｲﾄﾙ
				      , PO_掲示板回答_社外.内容
				      , PO_掲示板回答_社外.要回答ﾌﾗｸﾞ
				      , PO_掲示板回答_社外.重要ﾌﾗｸﾞ
				      , PO_掲示板回答_社外.添付ﾌﾗｸﾞ
				   FROM PO_掲示板回答_社外
				  INNER JOIN (SELECT M_送信ﾒｰﾙ管理.企業CD
				                FROM M_送信ﾒｰﾙ管理
				               INNER JOIN M_企業仕入先
				                  ON M_送信ﾒｰﾙ管理.企業CD = M_企業仕入先.企業CD
				                 AND M_企業仕入先.仕入先CD = :ComCd{$i}int
				               WHERE M_送信ﾒｰﾙ管理.業務区分 = 1
				                 AND M_送信ﾒｰﾙ管理.仕入先CD IN (0, :ComCd{$i}int )
				                 AND M_送信ﾒｰﾙ管理.営業所CD IN (9999, :BrcCd{$i}int )
				               GROUP BY M_送信ﾒｰﾙ管理.企業CD
				             ) TMP_企業
				     ON PO_掲示板回答_社外.回答先企業CD = TMP_企業.企業CD
				   LEFT JOIN M_仕入先
				     ON M_仕入先.仕入先CD = :ComCd{$i}int
				   LEFT JOIN M_仕入先営業所
				     ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD
				    AND M_仕入先営業所.営業所CD = :BrcCd{$i}int
				  WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str
SQL;
			if(!$isUpdate){
				$xSql .= <<< SQL
					 AND PO_掲示板回答_社外.連番 = (SELECT Max(連番)
					                             FROM PO_掲示板回答_社外
					                            WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str )
SQL;
			}else{
				$xSql .= " AND PO_掲示板回答_社外.連番 = :hidSeqNo{$i}int";
				}

				$xSql .= <<< SQL
				    AND PO_掲示板回答_社外.回答元企業区分 = 2
				    AND PO_掲示板回答_社外.回答先企業区分 = 3
SQL;
		}
		return $this->prepareAndBindValueArray($xSql, $data)->selectArrayData();
	}

	/**
	 * ファイルをワークテーブルに追加する
	 * @param array $data
	 */
	public function fileUploadInsertFile($data){
		$data['hidSessionId'] =$this->getAspitID();
		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		$sql = '';
		$sql .= 'DELETE';
		$sql .= ' FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外';
		$sql .= " WHERE [SESSIONID] = :hidSessionId{$i}str";
		$sql .= " AND [作成日時] = :hidSysDate{$i}str";
		//プリペアドステートメント
		$this->prepareAndBindValueArray($sql, $data)->executeSql();

		if(empty($data['fileInput'])){
			return;
		}

		$data['fileName'] = $data['fileInput']['name'];
		$data['file'] = file_get_contents($data['fileInput']['tmp_name']);

		$sql = '';
		$sql .= "INSERT INTO PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外 (";
		$sql .= "       SESSIONID";
		$sql .= "     , 作成日時";
		$sql .= "     , ﾌｧｲﾙ名";
		$sql .= "     , ﾌｧｲﾙ";
		$sql .= ") VALUES ( :hidSessionId{$i}str,:hidSysDate{$i}str,:fileName{$i}str, :file{$i}lob )";
		//プリペアドステートメント
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}

	/**
	 * ワークテーブルからデータを削除する
	 * @param array $data
	 */
	public function fileUploadDeleteFile($data){
		$sql = '';
		$sql .= 'DELETE';
		$sql .= ' FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外';
		$sql .= ' WHERE [SESSIONID] = :hidSessionId';
		$sql .= ' AND [作成日時] = :hisSysDate';
		$sql .= ' AND [ﾌｧｲﾙ名] = :hidFileName';

		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('hidSessionId', $this->getAspitID());
		$stmt->bindStrValue('hisSysDate', $data['hidSysDate']);
		$stmt->bindStrValue('hidFileName', $data['hidFileName']);
		$stmt->executeSql();
	}

	/**
	 * ワークテーブルに存在するデータをダウンロードする
	 * @param string $fileName
	 * @param string $sysDate
	 * @param number $seqNo
	 * @param string $toukouCd
	 * @return array
	 */
	public function wkFileDownloadGetWKfile($fileName, $sysDate, $seqNo = 0, $toukouCd = null){
		$sessionId = $this->getAspitID();

		$sql = <<< SQL
			SELECT
			  [ﾌｧｲﾙ名]
			  , [ﾌｧｲﾙ]
			FROM
			  PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			WHERE
			  SESSIONID = :sessionId
			  and [作成日時] = :sysDate
			  and [ﾌｧｲﾙ名] = :fileName
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('sysDate', $sysDate);
		$stmt->bindStrValue('fileName', $fileName);

		$file = $stmt->selectFirstRow();

		if($file['ﾌｧｲﾙ'] === null){
			$sql = <<< SQL
				SELECT
				  [ファイル名] AS ﾌｧｲﾙ名
				  , [フルパス]
				FROM
				  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
				WHERE
				  [投稿番号] = :toukouCd
				  and [連番] = :seqNo
				  and [ファイル名] = :fileName
SQL;
			$stmt = $this->prepare($sql);
			$stmt->bindStrValue('toukouCd', $toukouCd);
			$stmt->bindStrValue('fileName', $fileName);
			$stmt->bindIntValue('seqNo', $seqNo);

			$file = $stmt->selectFirstRow();
		}
		return $file;
	}

	/**
	 * (共通機能)ワークテーブルのファイル情報の削除
	 * @param array $data
	 */
	public function commonDeleteWkFiles($data) {

		$xSql = <<< SQL
			DELETE
			FROM
				[PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
			WHERE
				[SESSIONID] = :sessionID
			AND [作成日時] = :sysDate
SQL;

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('sessionID', $this->getAspitID());
		$stmt->bindStrValue('sysDate', $data['hidSysDate']);

		// SQLの実行
		$stmt->executeSql();
	}

	/**
	 * 投稿者名称取得用のｲﾝﾗｲﾝﾃｰﾌﾞﾙのSQLを取得
	 * @param $vintKigyoKbn 取得企業区分(0:全て 2:仕入先 3:企業 6:メーカー)
	 * @return string
	 */
	private function afGetSqlToukousyaName($vintKigyoKbn)
	{
		$xSql = "";
		if($vintKigyoKbn == 4) {
			//企業店舗の区分が渡された場合、企業とみなす
			$vintKigyoKbn = 3;
		}

		if($vintKigyoKbn == 0 || $vintKigyoKbn == 2){
			$xSql .= "SELECT 2 AS 企業区分";
			$xSql .= "     , M_仕入先.仕入先CD AS 企業CD";
			$xSql .= "     , 0 AS 店舗CD";
			$xSql .= "     , M_仕入先.仕入先略称 AS 名称";
			$xSql .= "  FROM M_仕入先";
			$xSql .= " UNION ";
			$xSql .= "SELECT 2 AS 企業区分";
			$xSql .= "     , M_仕入先.仕入先CD AS 企業CD";
			$xSql .= "     , M_仕入先営業所.営業所CD AS 店舗CD";
			$xSql .= "     , M_仕入先.仕入先略称 + M_仕入先営業所.営業所名称 AS 名称";
			$xSql .= "  FROM M_仕入先";
			$xSql .= "  LEFT JOIN";
			$xSql .= "       M_仕入先営業所";
			$xSql .= "    ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD";
		}
		if($vintKigyoKbn == 0){
			$xSql .= " UNION ";
		}
		if($vintKigyoKbn == 0 || $vintKigyoKbn == 3){
			$xSql .= "SELECT 3 AS 企業区分";
			$xSql .= "     , M_企業.企業CD AS 企業CD";
			$xSql .= "     , M_店舗.店舗CD AS 店舗CD";
			$xSql .= "     , M_企業.企業略称 + M_店舗.店舗名称 AS 名称";
			$xSql .= "  FROM M_企業";
			$xSql .= "  LEFT JOIN";
			$xSql .= "       M_店舗";
			$xSql .= "    ON M_企業.企業CD = M_店舗.企業CD";
		}
		if($vintKigyoKbn == 0){
			$xSql .= " UNION ";
		}
		if($vintKigyoKbn == 0 || $vintKigyoKbn == 6){
			$xSql .= "SELECT 6 AS 企業区分";
			$xSql .= "     , M_ﾒｰｶｰ.ASPITﾒｰｶｰCD AS 企業CD";
			$xSql .= "     , 0 AS 店舗CD";
			$xSql .= "     , M_ﾒｰｶｰ.ﾒｰｶｰ名称 AS 名称";
			$xSql .= "  FROM M_ﾒｰｶｰ";
		}
		return $xSql;
	}

	/**
	 * 未回答・回答待ち件数取得
	 * @param $xintComType
	 * @param $apstrtProcid
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function kensakuGetAnswerAmount($xintComType, $apstrtProcid = 'bbs'): array {

		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$comCd = $aspitSession->logonComCode();
		$brcCd =  $aspitSession->logonBrcCode();
		$nowDate = date("Y/m/d");

		//ログイン企業区分の設定
		If ($xintComType == 4) {
			//企業店舗ログイン時は企業本部ログインと同じ区分にする
			$xintComType = 3;
		}

		$xSql = "";
		$xSql .= "SELECT DISTINCT";
		$xSql .= "	   [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号]";
		$xSql .= "  FROM [PO_掲示板ｽﾃｰﾀｽ_社外]";
		$xSql .= " INNER JOIN";
		$xSql .= "	   [PO_掲示板新規_社外]";
		$xSql .= "	ON [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号] = [PO_掲示板新規_社外].[投稿番号]";
		$xSql .= " WHERE [PO_掲示板ｽﾃｰﾀｽ_社外].[連番]		   = 0";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[回答ﾌﾗｸﾞ ]	  = 0";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業区分] = :xintComType_1";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業CD]   = :comCd_1";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先店舗CD]   = :brcCd_1";
		$xSql .= "   AND [PO_掲示板新規_社外].[要回答ﾌﾗｸﾞ ] = 1";
		$xSql .= "   AND (   [PO_掲示板新規_社外].[企業区分] <> :xintComType_2";
		$xSql .= "		OR [PO_掲示板新規_社外].[企業CD] <> :comCd_2";
		$xSql .= "		OR [PO_掲示板新規_社外].[店舗CD] <> :brcCd_2";
		$xSql .= "	   )";
		$xSql .= "   AND [PO_掲示板新規_社外].[掲載期間開始日] <= :nowDate_1";
		$xSql .= "   AND [PO_掲示板新規_社外].[掲載期間終了日] >= :nowDate_2";
		$xSql .= "   AND Convert(Varchar, IsNull([PO_掲示板新規_社外].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .= " UNION ";
		$xSql .= "SELECT DISTINCT";
		$xSql .= "	   [PO_掲示板回答_社外].[投稿番号]";
		$xSql .= "  FROM [PO_掲示板回答_社外]";
		$xSql .= " INNER JOIN";
		$xSql .= "	   [PO_掲示板新規_社外]";
		$xSql .= "	ON [PO_掲示板回答_社外].[投稿番号] = [PO_掲示板新規_社外].[投稿番号]";
		$xSql .= " WHERE [PO_掲示板回答_社外].[要回答ﾌﾗｸﾞ ] = 1";
		$xSql .= "   AND [PO_掲示板回答_社外].[回答ﾌﾗｸﾞ ] = 0";
		$xSql .= "   AND [PO_掲示板回答_社外].[回答先企業区分] = :xintComType_3";
		$xSql .= "   AND [PO_掲示板回答_社外].[回答先企業CD] = :comCd_3";
		$xSql .= "   AND [PO_掲示板回答_社外].[回答先店舗CD] = :brcCd_3";
		$xSql .= "   AND [PO_掲示板新規_社外].[掲載期間開始日] <= :nowDate_3";
		$xSql .= "   AND [PO_掲示板新規_社外].[掲載期間終了日] >= :nowDate_4";
		$xSql .= "   AND Convert(Varchar, IsNull([PO_掲示板新規_社外].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";

		//プリペアドステートメント
		$stmt = $this->prepare($xSql);
		$stmt->bindIntValue('xintComType_1', $xintComType);
		$stmt->bindStrValue('comCd_1', $comCd);
		$stmt->bindStrValue('brcCd_1', $brcCd);
		$stmt->bindIntValue('xintComType_2', $xintComType);
		$stmt->bindStrValue('comCd_2', $comCd);
		$stmt->bindStrValue('brcCd_2', $brcCd);
		$stmt->bindIntValue('xintComType_3', $xintComType);
		$stmt->bindStrValue('comCd_3', $comCd);
		$stmt->bindStrValue('brcCd_3', $brcCd);
		$stmt->bindStrValue('nowDate_1', $nowDate);
		$stmt->bindStrValue('nowDate_2', $nowDate);
		$stmt->bindStrValue('nowDate_3', $nowDate);
		$stmt->bindStrValue('nowDate_4', $nowDate);

		//データ取得
		$arr = $stmt->selectArrayData();
		$apintAmountUnanswer = count($arr);
		$stmt = null;

		$xSql = "";
		$xSql .= "SELECT DISTINCT";
		$xSql .= "	   [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号]";
		$xSql .= "  FROM [PO_掲示板ｽﾃｰﾀｽ_社外]";
		$xSql .= " INNER JOIN";
		$xSql .= "	   [PO_掲示板新規_社外]";
		$xSql .= "	ON [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号] = [PO_掲示板新規_社外].[投稿番号]";
		$xSql .= " WHERE [PO_掲示板ｽﾃｰﾀｽ_社外].[連番]		   = 0";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[回答ﾌﾗｸﾞ]	   = 0";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿元企業区分] = :xintComType_1";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿元企業CD]   = :comCd_1";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿元店舗CD]   = :brcCd_1";
		$xSql .= "   AND [PO_掲示板新規_社外].[要回答ﾌﾗｸﾞ]	  = 1";
		$xSql .= "   AND [PO_掲示板新規_社外].[企業区分]		= :xintComType_2";
		$xSql .= "   AND [PO_掲示板新規_社外].[企業CD]		  = :comCd_2";
		$xSql .= "   AND [PO_掲示板新規_社外].[店舗CD]		  = :brcCd_2";
		$xSql .= "   AND [PO_掲示板新規_社外].[掲載期間開始日] <= :nowDate_1";
		$xSql .= "   AND [PO_掲示板新規_社外].[掲載期間終了日] >= :nowDate_2";
		$xSql .= "   AND Convert(Varchar, IsNull([PO_掲示板新規_社外].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .= " UNION ";
		$xSql .= "SELECT DISTINCT";
		$xSql .= "	   [PO_掲示板回答_社外].[投稿番号]";
		$xSql .= "  FROM [PO_掲示板回答_社外]";
		$xSql .= " INNER JOIN";
		$xSql .= "	   [PO_掲示板新規_社外]";
		$xSql .= "	ON [PO_掲示板回答_社外].[投稿番号] = [PO_掲示板新規_社外].[投稿番号]";
		$xSql .= " WHERE [PO_掲示板回答_社外].[要回答ﾌﾗｸﾞ]	  = 1";
		$xSql .= "   AND [PO_掲示板回答_社外].[回答ﾌﾗｸﾞ]		= 0";
		$xSql .= "   AND [PO_掲示板回答_社外].[回答元企業区分]  = :xintComType_3";
		$xSql .= "   AND [PO_掲示板回答_社外].[回答元企業CD]	= :comCd_3";
		$xSql .= "   AND [PO_掲示板回答_社外].[回答元店舗CD]	= :brcCd_3";
		$xSql .= "   AND [PO_掲示板新規_社外].[掲載期間開始日] <= :nowDate_3";
		$xSql .= "   AND [PO_掲示板新規_社外].[掲載期間終了日] >= :nowDate_4";
		$xSql .= "   AND Convert(Varchar, IsNull([PO_掲示板新規_社外].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";

		//プリペアドステートメント
		$stmt = $this->prepare($xSql);
		$stmt->bindIntValue('xintComType_1', $xintComType);
		$stmt->bindStrValue('comCd_1', $comCd);
		$stmt->bindStrValue('brcCd_1', $brcCd);
		$stmt->bindIntValue('xintComType_2', $xintComType);
		$stmt->bindStrValue('comCd_2', $comCd);
		$stmt->bindStrValue('brcCd_2', $brcCd);
		$stmt->bindIntValue('xintComType_3', $xintComType);
		$stmt->bindStrValue('comCd_3', $comCd);
		$stmt->bindStrValue('brcCd_3', $brcCd);
		$stmt->bindStrValue('nowDate_1', $nowDate);
		$stmt->bindStrValue('nowDate_2', $nowDate);
		$stmt->bindStrValue('nowDate_3', $nowDate);
		$stmt->bindStrValue('nowDate_4', $nowDate);

		//データ取得
		$arr = $stmt->selectArrayData();
		$apintAmountWait = count($arr);
		$stmt = null;

		return array($apintAmountUnanswer, $apintAmountWait);
	}

	/**
	 * 表示対象データリスト取得処理
	 * @param $xｓｔｒComType
	 * @param $apstrtProcid
	 * @param $apstrSqlWhere
	 * @param $apintDispMode
	 * @param $apintKjCntAll
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function commonGetListData($apintDispMode, $data): array {
		$i = new CountUpIdx();

		if($data['txtKeyword'] ?? false){
			// キーワードのエスケープ処理
			$data['txtKeyword'] = mb_convert_kana($data['txtKeyword'], 's');
			$data['txtKeyword'] = preg_split('/ +/', $data['txtKeyword'], -1, PREG_SPLIT_NO_EMPTY) ?? [];
			array_walk($data['txtKeyword'], function(&$val){ $val = $this->formatToFuzzySearch($val); });
		}

		$data['nowDate'] = date("Y/m/d");
		//利用者区分設定を取得
		switch (intval($this->getAspitSession()->logonUserType())) {
			case 1:
				$xintUserKbn = 1;
				break;
			case 2:
				$xintUserKbn = 2;
				break;
			case 3:
			case 4:
				$xintUserKbn = 3;
				break;
			case 6:
				$xintUserKbn = 6;
				break;
		}
		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得

		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] =  $aspitSession->logonBrcCode();
		$data['xintUserKbn'] = $xintUserKbn;
		$xSql = "";
		if($data['xintUserKbn'] == UserType::ASPIT){
			$xSql = <<< SQL
SELECT DISTINCT
       PO_掲示板新規_社外.投稿番号
      FROM (
       SELECT PO_掲示板新規_社外.投稿番号
             ,PO_掲示板新規_社外.掲示板種類
             ,PO_掲示板新規_社外.対象企業CD
             ,PO_掲示板新規_社外.企業区分
             ,PO_掲示板新規_社外.企業CD
             ,PO_掲示板新規_社外.店舗CD
             ,PO_掲示板新規_社外.投稿者名称
             ,PO_掲示板新規_社外.投稿日
             ,PO_掲示板新規_社外.ﾀｲﾄﾙ
             ,PO_掲示板新規_社外.回答期限日
             ,PO_掲示板新規_社外.内容
             ,PO_掲示板新規_社外.ﾒｰﾙｱﾄﾞﾚｽ
             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1
             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1K
             ,PO_掲示板新規_社外.閲覧ﾌﾗｸﾞ
             ,PO_掲示板新規_社外.要回答ﾌﾗｸﾞ
             ,PO_掲示板新規_社外.重要ﾌﾗｸﾞ
             ,PO_掲示板新規_社外.掲載期間開始日
             ,PO_掲示板新規_社外.掲載期間終了日
             ,PO_掲示板新規_社外.添付ﾌﾗｸﾞ
             ,PO_掲示板新規_社外.投稿先件数
             ,PO_掲示板新規_社外.更新日付
             , 0 AS 自投稿ﾌﾗｸﾞ
          FROM PO_掲示板新規_社外
         INNER JOIN
               (SELECT PO_掲示板新規_社外.投稿番号
                  FROM PO_掲示板新規_社外
                 INNER JOIN
                       (
{$this->commonGetRelationalClientForSerch($data, $i)}
                       ) AS TBL_取引先
                    ON PO_掲示板新規_社外.企業区分 = TBL_取引先.企業区分
                   AND PO_掲示板新規_社外.企業CD   = TBL_取引先.企業CD
                   AND PO_掲示板新規_社外.店舗CD   = TBL_取引先.店舗CD
               ) PO_掲示板投稿先_社外
            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号
	       ) AS PO_掲示板新規_社外
	  LEFT JOIN
	       (SELECT PO_掲示板回答_社外.投稿番号
	              ,PO_掲示板回答_社外.連番
	              ,PO_掲示板回答_社外.回答元企業区分
	              ,PO_掲示板回答_社外.回答元企業CD
	              ,PO_掲示板回答_社外.回答元店舗CD
	              ,PO_掲示板回答_社外.回答先企業区分
	              ,PO_掲示板回答_社外.回答先企業CD
	              ,PO_掲示板回答_社外.回答先店舗CD
	              ,PO_掲示板回答_社外.回答者名称
	              ,PO_掲示板回答_社外.回答日
	              ,PO_掲示板回答_社外.ﾀｲﾄﾙ
	              ,PO_掲示板回答_社外.内容
	              ,PO_掲示板回答_社外.回答対象連番
	              ,PO_掲示板回答_社外.回答親連番
	              ,PO_掲示板回答_社外.階層CD
	              ,PO_掲示板回答_社外.要回答ﾌﾗｸﾞ
	              ,PO_掲示板回答_社外.重要ﾌﾗｸﾞ
	              ,PO_掲示板回答_社外.添付ﾌﾗｸﾞ
	              ,PO_掲示板回答_社外.添付ﾌｧｲﾙ
	              ,PO_掲示板回答_社外.ﾌｧｲﾙ名
	              ,PO_掲示板回答_社外.回答ﾌﾗｸﾞ
	              ,PO_掲示板回答_社外.更新日付
	          FROM PO_掲示板新規_社外
	          LEFT JOIN
	               PO_掲示板回答_社外
	            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板回答_社外.投稿番号
	       ) AS PO_掲示板回答_社外
	    ON PO_掲示板新規_社外.投稿番号 = PO_掲示板回答_社外.投稿番号
SQL;
		}else{
			$xSql = <<< SQL
SELECT DISTINCT
       PO_掲示板新規_社外.投稿番号
      FROM (
SQL;
			if($data['chkJitoukou']){
				$xSql .= <<< SQL
	/** リクエストパラメータ値：対象投稿に自投稿のチェックがある場合 **/
	       SELECT PO_掲示板新規_社外.投稿番号
	             ,PO_掲示板新規_社外.掲示板種類
	             ,PO_掲示板新規_社外.対象企業CD
	             ,PO_掲示板新規_社外.企業区分
	             ,PO_掲示板新規_社外.企業CD
	             ,PO_掲示板新規_社外.店舗CD
	             ,PO_掲示板新規_社外.投稿者名称
	             ,PO_掲示板新規_社外.投稿日
	             ,PO_掲示板新規_社外.ﾀｲﾄﾙ
	             ,PO_掲示板新規_社外.回答期限日
	             ,PO_掲示板新規_社外.内容
	             ,PO_掲示板新規_社外.ﾒｰﾙｱﾄﾞﾚｽ
	             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1
	             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1K
	             ,PO_掲示板新規_社外.閲覧ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.要回答ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.重要ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.掲載期間開始日
	             ,PO_掲示板新規_社外.掲載期間終了日
	             ,PO_掲示板新規_社外.添付ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.投稿先件数
	             ,PO_掲示板新規_社外.更新日付
	             , 1 AS 自投稿ﾌﾗｸﾞ
	          FROM PO_掲示板新規_社外
	          LEFT JOIN
	               PO_掲示板投稿先_社外
	            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号
	         WHERE PO_掲示板新規_社外.企業区分 = :xintUserKbn{$i}int
	           AND PO_掲示板新規_社外.企業CD   = :comCd{$i}
	           AND PO_掲示板新規_社外.店舗CD   = :brcCd{$i}
SQL;
			}
			if($this->commonGetRelationalClientForSerch($data, $i)){
				if($data['chkJitoukou']){
					$xSql .= ' UNION ';
				}

				$xSql .= <<< SQL
	       SELECT PO_掲示板新規_社外.投稿番号
	             ,PO_掲示板新規_社外.掲示板種類
	             ,PO_掲示板新規_社外.対象企業CD
	             ,PO_掲示板新規_社外.企業区分
	             ,PO_掲示板新規_社外.企業CD
	             ,PO_掲示板新規_社外.店舗CD
	             ,PO_掲示板新規_社外.投稿者名称
	             ,PO_掲示板新規_社外.投稿日
	             ,PO_掲示板新規_社外.ﾀｲﾄﾙ
	             ,PO_掲示板新規_社外.回答期限日
	             ,PO_掲示板新規_社外.内容
	             ,PO_掲示板新規_社外.ﾒｰﾙｱﾄﾞﾚｽ
	             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1
	             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1K
	             ,PO_掲示板新規_社外.閲覧ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.要回答ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.重要ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.掲載期間開始日
	             ,PO_掲示板新規_社外.掲載期間終了日
	             ,PO_掲示板新規_社外.添付ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.投稿先件数
	             ,PO_掲示板新規_社外.更新日付
	             , 0 AS 自投稿ﾌﾗｸﾞ
	          FROM PO_掲示板新規_社外
	         INNER JOIN
	               (SELECT PO_掲示板新規_社外.投稿番号
	                  FROM PO_掲示板新規_社外
	                 INNER JOIN
	                       (
	{$this->commonGetRelationalClientForSerch($data, $i)}
	                       ) AS TBL_取引先
	                    ON PO_掲示板新規_社外.企業区分 = TBL_取引先.企業区分
	                   AND PO_掲示板新規_社外.企業CD   = TBL_取引先.企業CD
	                   AND PO_掲示板新規_社外.店舗CD   = TBL_取引先.店舗CD
	                  LEFT JOIN
	                       PO_掲示板投稿先_社外
	                    ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号
	                 WHERE PO_掲示板投稿先_社外.投稿先企業区分 = :xintUserKbn{$i}int
	                   AND PO_掲示板投稿先_社外.投稿先企業CD   = :comCd{$i}
	                   AND PO_掲示板投稿先_社外.投稿先店舗CD   = :brcCd{$i}
	               ) PO_掲示板投稿先_社外
	            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号
	         UNION
	       SELECT PO_掲示板新規_社外.投稿番号
	             ,PO_掲示板新規_社外.掲示板種類
	             ,PO_掲示板新規_社外.対象企業CD
	             ,PO_掲示板新規_社外.企業区分
	             ,PO_掲示板新規_社外.企業CD
	             ,PO_掲示板新規_社外.店舗CD
	             ,PO_掲示板新規_社外.投稿者名称
	             ,PO_掲示板新規_社外.投稿日
	             ,PO_掲示板新規_社外.ﾀｲﾄﾙ
	             ,PO_掲示板新規_社外.回答期限日
	             ,PO_掲示板新規_社外.内容
	             ,PO_掲示板新規_社外.ﾒｰﾙｱﾄﾞﾚｽ
	             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1
	             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1K
	             ,PO_掲示板新規_社外.閲覧ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.要回答ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.重要ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.掲載期間開始日
	             ,PO_掲示板新規_社外.掲載期間終了日
	             ,PO_掲示板新規_社外.添付ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.投稿先件数
	             ,PO_掲示板新規_社外.更新日付
	             , 0 AS 自投稿ﾌﾗｸﾞ
	          FROM PO_掲示板新規_社外
	         INNER JOIN
	               (SELECT PO_掲示板新規_社外.投稿番号
	                  FROM PO_掲示板新規_社外
	                 INNER JOIN
	                       (
	{$this->commonGetRelationalClientForSerch($data, $i)}
	                       ) AS TBL_取引先
	                    ON PO_掲示板新規_社外.企業区分 = TBL_取引先.企業区分
	                   AND PO_掲示板新規_社外.企業CD   = TBL_取引先.企業CD
	                   AND PO_掲示板新規_社外.店舗CD   = TBL_取引先.店舗CD
	                  LEFT JOIN
	                       PO_掲示板投稿先_社外
	                    ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号
	                 WHERE PO_掲示板投稿先_社外.投稿先企業区分 = :xintUserKbn{$i}int
	                   AND PO_掲示板投稿先_社外.投稿先企業CD   = :comCd{$i}
	                   AND PO_掲示板投稿先_社外.投稿先店舗CD   = 99999
	               ) PO_掲示板投稿先_社外
	            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号
	         UNION
	       SELECT PO_掲示板新規_社外.投稿番号
	             ,PO_掲示板新規_社外.掲示板種類
	             ,PO_掲示板新規_社外.対象企業CD
	             ,PO_掲示板新規_社外.企業区分
	             ,PO_掲示板新規_社外.企業CD
	             ,PO_掲示板新規_社外.店舗CD
	             ,PO_掲示板新規_社外.投稿者名称
	             ,PO_掲示板新規_社外.投稿日
	             ,PO_掲示板新規_社外.ﾀｲﾄﾙ
	             ,PO_掲示板新規_社外.回答期限日
	             ,PO_掲示板新規_社外.内容
	             ,PO_掲示板新規_社外.ﾒｰﾙｱﾄﾞﾚｽ
	             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1
	             ,PO_掲示板新規_社外.ﾌｧｲﾙ名1K
	             ,PO_掲示板新規_社外.閲覧ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.要回答ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.重要ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.掲載期間開始日
	             ,PO_掲示板新規_社外.掲載期間終了日
	             ,PO_掲示板新規_社外.添付ﾌﾗｸﾞ
	             ,PO_掲示板新規_社外.投稿先件数
	             ,PO_掲示板新規_社外.更新日付
	             , 0 AS 自投稿ﾌﾗｸﾞ
	          FROM PO_掲示板新規_社外
	         INNER JOIN
	               (SELECT PO_掲示板新規_社外.投稿番号
	                  FROM PO_掲示板新規_社外
	                 INNER JOIN
	                       (
	{$this->commonGetRelationalClientForSerch($data, $i)}
	                       ) AS TBL_取引先
	                    ON PO_掲示板新規_社外.企業区分 = TBL_取引先.企業区分
	                   AND PO_掲示板新規_社外.企業CD   = TBL_取引先.企業CD
	                   AND PO_掲示板新規_社外.店舗CD   = TBL_取引先.店舗CD
	                  LEFT JOIN
	                       PO_掲示板投稿先_社外
	                    ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号
	                 WHERE PO_掲示板投稿先_社外.投稿先企業区分 = :xintUserKbn{$i}int
	                   AND PO_掲示板投稿先_社外.投稿先企業CD = 999999999
	                   AND PO_掲示板投稿先_社外.投稿先店舗CD = 99999
	               ) PO_掲示板投稿先_社外
	            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号

SQL;
			}
		$xSql .= <<< SQL
	       ) AS PO_掲示板新規_社外
	  LEFT JOIN
	       (SELECT PO_掲示板回答_社外.投稿番号
	              ,PO_掲示板回答_社外.連番
	              ,PO_掲示板回答_社外.回答元企業区分
	              ,PO_掲示板回答_社外.回答元企業CD
	              ,PO_掲示板回答_社外.回答元店舗CD
	              ,PO_掲示板回答_社外.回答先企業区分
	              ,PO_掲示板回答_社外.回答先企業CD
	              ,PO_掲示板回答_社外.回答先店舗CD
	              ,PO_掲示板回答_社外.回答者名称
	              ,PO_掲示板回答_社外.回答日
	              ,PO_掲示板回答_社外.ﾀｲﾄﾙ
	              ,PO_掲示板回答_社外.内容
	              ,PO_掲示板回答_社外.回答対象連番
	              ,PO_掲示板回答_社外.回答親連番
	              ,PO_掲示板回答_社外.階層CD
	              ,PO_掲示板回答_社外.要回答ﾌﾗｸﾞ
	              ,PO_掲示板回答_社外.重要ﾌﾗｸﾞ
	              ,PO_掲示板回答_社外.添付ﾌﾗｸﾞ
	              ,PO_掲示板回答_社外.添付ﾌｧｲﾙ
	              ,PO_掲示板回答_社外.ﾌｧｲﾙ名
	              ,PO_掲示板回答_社外.回答ﾌﾗｸﾞ
	              ,PO_掲示板回答_社外.更新日付
	          FROM PO_掲示板新規_社外
	          LEFT JOIN
	               PO_掲示板回答_社外
	            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板回答_社外.投稿番号
	         WHERE (   PO_掲示板新規_社外.閲覧ﾌﾗｸﾞ = 1
	                OR (    PO_掲示板回答_社外.回答元企業区分 = :xintUserKbn{$i}int
	                    AND PO_掲示板回答_社外.回答元企業CD   = :comCd{$i}
	                    AND PO_掲示板回答_社外.回答元店舗CD   = :brcCd{$i}
	                   )
	                OR (    PO_掲示板回答_社外.回答先企業区分 = :xintUserKbn{$i}int
	                    AND PO_掲示板回答_社外.回答先企業CD   = :comCd{$i}
	                    AND PO_掲示板回答_社外.回答先店舗CD   = :brcCd{$i}
	                   )
	               )
	       ) AS PO_掲示板回答_社外
	    ON PO_掲示板新規_社外.投稿番号 = PO_掲示板回答_社外.投稿番号
SQL;
			//				↓↓↓ 検索条件用JOIN ↓↓↓
		}
		//○ 重要ﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 重要ﾌﾗｸﾞがたっている投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社外]";
		$xSql .="		 WHERE [PO_掲示板新規_社外].[重要ﾌﾗｸﾞ] = 1";
		$xSql .="	   ) AS [TBL_重要投稿]";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_重要投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 重要ﾌﾗｸﾞがたっている回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社外]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   [PO_掲示板回答_社外]";
		$xSql .="			ON [PO_掲示板新規_社外].[投稿番号] = [PO_掲示板回答_社外].[投稿番号]";
		$xSql .="		 WHERE (   [PO_掲示板新規_社外].[閲覧ﾌﾗｸﾞ] = 1";
		$xSql .="				OR (	[PO_掲示板回答_社外].[回答元企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社外].[回答元企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社外].[回答元店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="				OR (	[PO_掲示板回答_社外].[回答先企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社外].[回答先企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社外].[回答先店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="			   )";
		$xSql .="		   AND [PO_掲示板回答_社外].[重要ﾌﾗｸﾞ] <> 0";
		$xSql .="	   ) AS [TBL_重要回答]";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_重要回答].[投稿番号]";
		//○ 添付ﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 添付ﾌﾗｸﾞがたっている投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社外]";
		$xSql .="		 WHERE [PO_掲示板新規_社外].[添付ﾌﾗｸﾞ] <> 0";
		$xSql .="	   ) AS [TBL_添付投稿]";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_添付投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 添付ﾌﾗｸﾞがたっている回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社外]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   [PO_掲示板回答_社外]";
		$xSql .="			ON [PO_掲示板新規_社外].[投稿番号] = [PO_掲示板回答_社外].[投稿番号]";
		$xSql .="		 WHERE (   [PO_掲示板新規_社外].[閲覧ﾌﾗｸﾞ] = 1";
		$xSql .="				OR (	[PO_掲示板回答_社外].[回答元企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社外].[回答元企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社外].[回答元店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="				OR (	[PO_掲示板回答_社外].[回答先企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社外].[回答先企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社外].[回答先店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="			   )";
		$xSql .="		   AND [PO_掲示板回答_社外].[添付ﾌﾗｸﾞ] <> 0";
		$xSql .="	   ) AS [TBL_添付回答]";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_添付回答].[投稿番号]";
		//○ 未読ﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 被投稿かつ既読ﾌﾗｸﾞがたっていない投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社外]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   (SELECT DISTINCT";
		$xSql .="					   [投稿番号]";
		$xSql .="				  FROM [PO_掲示板ｽﾃｰﾀｽ_社外]";
		$xSql .="				 WHERE [PO_掲示板ｽﾃｰﾀｽ_社外].[連番] = 0";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業区分] = :xintUserKbn{$i}int";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業CD]   = :comCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先店舗CD]   = :brcCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[既読ﾌﾗｸﾞ]	   = 1";
		$xSql .="			   ) [TBL_既読投稿]";
		$xSql .="			ON [PO_掲示板新規_社外].[投稿番号]	 = [TBL_既読投稿].[投稿番号]";
		$xSql .="		 WHERE (   [PO_掲示板新規_社外].[企業区分] <> :xintUserKbn{$i}int";
		$xSql .="				OR [PO_掲示板新規_社外].[企業CD]   <> :comCd{$i}";
		$xSql .="				OR [PO_掲示板新規_社外].[店舗CD]   <> :brcCd{$i}";
		$xSql .="			   )";
		$xSql .="		   AND [TBL_既読投稿].[投稿番号] Is Null";
		$xSql .="	   ) AS [TBL_未読投稿]";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_未読投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 被回答かつ既読ﾌﾗｸﾞがたっていない回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板回答_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板回答_社外]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   (SELECT DISTINCT";
		$xSql .="					   [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号]";
		$xSql .="					 , [PO_掲示板ｽﾃｰﾀｽ_社外].[連番]";
		$xSql .="				  FROM [PO_掲示板ｽﾃｰﾀｽ_社外]";
		$xSql .="				 WHERE [PO_掲示板ｽﾃｰﾀｽ_社外].[連番] <> 0";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業区分] = :xintUserKbn{$i}int";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業CD]   = :comCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先店舗CD]   = :brcCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[既読ﾌﾗｸﾞ]	   = 1";
		$xSql .="			   ) [TBL_既読回答]";
		$xSql .="			ON [PO_掲示板回答_社外].[投稿番号]	   = [TBL_既読回答].[投稿番号]";
		$xSql .="		   AND [PO_掲示板回答_社外].[連番]		   = [TBL_既読回答].[連番]";
		$xSql .="		 WHERE [TBL_既読回答].[投稿番号] Is Null";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答先企業区分] = :xintUserKbn{$i}int";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答先企業CD]   = :comCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答先店舗CD]   = :brcCd{$i}";
		$xSql .="	   ) AS [TBL_未読回答]";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_未読回答].[投稿番号]";
		//○ 未回答ﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 被投稿かつ要回答かつ回答ﾌﾗｸﾞがたっていない投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社外]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   (SELECT DISTINCT [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号]";
		$xSql .="				  FROM [PO_掲示板ｽﾃｰﾀｽ_社外]";
		$xSql .="				 WHERE [PO_掲示板ｽﾃｰﾀｽ_社外].[連番] = 0";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業区分] = :xintUserKbn{$i}int";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業CD]   = :comCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先店舗CD]   = :brcCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[回答ﾌﾗｸﾞ]	   = 1";
		$xSql .="			   ) [TBL_回答済投稿]";
		$xSql .="			ON [PO_掲示板新規_社外].[投稿番号]	 = [TBL_回答済投稿].[投稿番号]";
		$xSql .="		 WHERE (   [PO_掲示板新規_社外].[企業区分] <> :xintUserKbn{$i}int";
		$xSql .="				OR [PO_掲示板新規_社外].[企業CD]   <> :comCd{$i}";
		$xSql .="				OR [PO_掲示板新規_社外].[店舗CD]   <> :brcCd{$i}";
		$xSql .="			   )";
		$xSql .="		   AND [PO_掲示板新規_社外].[要回答ﾌﾗｸﾞ]   = 1";
		$xSql .="		   AND Convert(Varchar, IsNull([PO_掲示板新規_社外].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .="		   AND [TBL_回答済投稿].[投稿番号] Is Null";
		$xSql .="	   ) AS [TBL_未回答投稿]";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_未回答投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 被回答かつ要回答かつ回答ﾌﾗｸﾞがたっていない回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社外]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   [PO_掲示板回答_社外]";
		$xSql .="			ON [PO_掲示板新規_社外].[投稿番号] = [PO_掲示板回答_社外].[投稿番号]";
		$xSql .="		 WHERE Convert(Varchar, IsNull([PO_掲示板新規_社外].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答先企業区分] = :xintUserKbn{$i}int";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答先企業CD]   = :comCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答先店舗CD]   = :brcCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社外].[要回答ﾌﾗｸﾞ]	 = 1";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答ﾌﾗｸﾞ]	   = 0";
		$xSql .="	   ) AS [TBL_未回答回答]";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_未回答回答].[投稿番号]";
		//○ 回答待ちﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 自投稿かつ要回答かつ回答ﾌﾗｸﾞがたっていない投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社外]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   (SELECT DISTINCT [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号]";
		$xSql .="				  FROM [PO_掲示板ｽﾃｰﾀｽ_社外]";
		$xSql .="				 WHERE [PO_掲示板ｽﾃｰﾀｽ_社外].[連番]	 = 0";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[回答ﾌﾗｸﾞ] = 0";
		$xSql .="			   ) [TBL_未回答存在投稿]";
		$xSql .="			ON [PO_掲示板新規_社外].[投稿番号]	 = [TBL_未回答存在投稿].[投稿番号]";
		$xSql .="		 WHERE [PO_掲示板新規_社外].[企業区分]	 = :xintUserKbn{$i}int";
		$xSql .="		   AND [PO_掲示板新規_社外].[企業CD]	   = :comCd{$i}";
		$xSql .="		   AND [PO_掲示板新規_社外].[店舗CD]	   = :brcCd{$i}";
		$xSql .="		   AND [PO_掲示板新規_社外].[要回答ﾌﾗｸﾞ]   = 1";
		$xSql .="		   AND Convert(Varchar, IsNull([PO_掲示板新規_社外].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .="		   AND [TBL_未回答存在投稿].[投稿番号] Is Not Null";
		$xSql .="	   ) AS TBL_回答待ち投稿";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_回答待ち投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 自回答かつ要回答かつ回答ﾌﾗｸﾞがたっていない回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社外].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社外]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   PO_掲示板回答_社外";
		$xSql .="			ON [PO_掲示板新規_社外].[投稿番号] = [PO_掲示板回答_社外].[投稿番号]";
		$xSql .="		 WHERE Convert(Varchar, IsNull([PO_掲示板新規_社外].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答元企業区分] = :xintUserKbn{$i}int";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答元企業CD]   = :comCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答元店舗CD]   = :brcCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社外].[要回答ﾌﾗｸﾞ]	 = 1";
		$xSql .="		   AND [PO_掲示板回答_社外].[回答ﾌﾗｸﾞ]	   = 0";
		$xSql .="	   ) AS TBL_回答待ち回答";
		$xSql .="	ON [PO_掲示板新規_社外].[投稿番号] = [TBL_回答待ち回答].[投稿番号]";
		//**********************↓ WHERE句 ↓**********************
		//表示モード別に検索条件SQLの設定
		$xSqlWhere = " WHERE [PO_掲示板新規_社外].[投稿番号] <> '' ";
		//○ キーワード -- 入力がある and タイトル・内容・投稿者のいずれかにチェックがある場合
		if ((!empty($data["txtKeyword"]) <> "") And ($data["chkKeywordTitle"] or $data["chkKeywordNaiyou"] or $data["chkKeywordToukou"])) {
			//SQL文作成開始
			$xSqlWhere .= " AND (";
			$txtKeywordSql = [];
			//タイトル -- (チェック有の場合のみ)
			if ($data["chkKeywordTitle"]) {
				$paramSql = [];
				foreach ($data['txtKeyword'] as $num => $keyword){
					$data['keyword'.$num.'title'] = $keyword;
					$paramSql[] = '([PO_掲示板新規_社外].[タイトル] LIKE :keyword'.$num.'title'.$i." ESCAPE '?' )";
				}
				$txtKeywordSql[] = implode($data['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
			}
			//内容 -- (チェック有の場合のみ)
			if ($data["chkKeywordNaiyou"]) {
				$paramSql = [];
				foreach ($data['txtKeyword'] as $num => $keyword){
					$data['keyword'.$num.'naiyou'] = $keyword;
					$paramSql[] = '([PO_掲示板新規_社外].[内容] LIKE :keyword'.$num.'naiyou'.$i." ESCAPE '?' )";
				}
				$txtKeywordSql[] = implode($data['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
			}
			//投稿者 -- (チェック有の場合のみ)
			if ($data["chkKeywordToukou"]) {
				$paramSql = [];
				foreach ($data['txtKeyword'] as $num => $keyword){
					$data['keyword'.$num.'toukousya'] = $keyword;
					$paramSql[] = '([PO_掲示板新規_社外].[投稿者名称] LIKE :keyword'.$num.'toukousya'.$i."  ESCAPE '?' )";
				}
				$txtKeywordSql[] = implode($data['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
				$paramSql = [];
				foreach ($data['txtKeyword'] as $num => $keyword){
					$data['keyword'.$num.'kaitousya'] = $keyword;
					$paramSql[] = '([PO_掲示板回答_社外].[回答者名称] LIKE :keyword'.$num.'kaitousya'.$i."  ESCAPE '?' )";
				}
				$txtKeywordSql[] = implode($data['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
			}
			$xSqlWhere .= implode(' OR ', $txtKeywordSql);
			$xSqlWhere .= ")";
		}

		//○ 掲載日From -- 入力がある場合
		if ($data["selFromYear"] <> "") {
			$data["selFrom"] = (new \DateTime())->setDate((int)$data["selFromYear"], (int)$data["selFromMonth"], (int)$data["selFromDay"])->format('Y/m/d');
			$xSqlWhere .= " AND [PO_掲示板新規_社外].[掲載期間終了日] >= :selFrom{$i}";
		}
		//○ 掲載日To -- 入力がある場合
		if ($data["selToYear"] <> "") {
			$data["selTo"] = (new \DateTime())->setDate((int)$data["selToYear"], (int)$data["selToMonth"], (int)$data["selToDay"])->format('Y/m/d');
			$xSqlWhere .= " AND [PO_掲示板新規_社外].[掲載期間開始日] <= :selTo{$i} ";
		}
		//○ 重要・添付資料有 -- いずれかにチェックがある場合
		$chkSqls = [];
		//重要 -- (チェック有の場合のみ)
		if (($data["chkSearchImportant"])) {
			$chkSql = "(   [TBL_重要投稿].[投稿番号] Is Not Null";
			$chkSql .= " OR [TBL_重要回答].[投稿番号] Is Not Null";
			$chkSql .= ")";
			$chkSqls[] = $chkSql;
		}
		//添付資料有 -- (チェック有の場合のみ)
		if (($data["chkSearchFile"])) {
			$chkSql = "(   [TBL_添付投稿].[投稿番号] Is Not Null";
			$chkSql .= " OR [TBL_添付回答].[投稿番号] Is Not Null";
			$chkSql .= ")";
			$chkSqls[] = $chkSql;
		}
		//未読 -- (チェック有の場合のみ)
		if (($data["chkSearchUnread"])) {
			$chkSql = "(   [TBL_未読投稿].[投稿番号] Is Not Null";
			$chkSql .= " OR [TBL_未読回答].[投稿番号] Is Not Null";
			$chkSql .= ")";
			$chkSqls[] = $chkSql;
		}
		//未回答 -- (チェック有の場合のみ)
		if (($data["chkSearchUnanswer"] )) {
			$chkSql = "(   [TBL_未回答投稿].[投稿番号] Is Not Null";
			$chkSql .= " OR [TBL_未回答回答].[投稿番号] Is Not Null";
			$chkSql .= ")";
			$chkSqls[] = $chkSql;
		}
		//回答待ち -- (チェック有の場合のみ)
		if (($data["chkSearchWait"])) {
			$chkSql = "(   [TBL_回答待ち投稿].[投稿番号] Is Not Null";
			$chkSql .= " OR [TBL_回答待ち回答].[投稿番号] Is Not Null";
			$chkSql .= ")";
			$chkSqls[] = $chkSql;
		}
		if(!empty($chkSqls)){
			$xSqlWhere .= ' AND (' . implode(' OR ', $chkSqls) . ' ) ';
		}

		//検索条件が未入力の場合、全て抽出
		if ($xSqlWhere == "") {
			$xSqlWhere = " AND [PO_掲示板新規_社外].[投稿番号] Is Not Null";
		}

		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$xSqlWhere .= " AND (   [PO_掲示板新規_社外].[自投稿ﾌﾗｸﾞ] = 1";
			$xSqlWhere .= "	  OR (	[PO_掲示板新規_社外].[自投稿ﾌﾗｸﾞ] = 0";
			$xSqlWhere .= "		  AND [PO_掲示板新規_社外].[掲載期間開始日] <= :nowDate{$i}";
			$xSqlWhere .= "		 )";
			$xSqlWhere .= "	 )";
		}

		if($data['chkSearchAgain']) {
			foreach ($data['ref'] as $refNum => &$refineData){
				if($refineData['txtKeyword'] ?? false){
					// キーワードのエスケープ処理
					$refineData['txtKeyword'] = mb_convert_kana($refineData['txtKeyword'], 's');
					$refineData['txtKeyword'] = preg_split('/ +/', $refineData['txtKeyword'], -1, PREG_SPLIT_NO_EMPTY) ?? [];
					array_walk($refineData['txtKeyword'], function(&$val){ $val = $this->formatToFuzzySearch($val); });
				}

				//○ キーワード -- 入力がある and タイトル・内容・投稿者のいずれかにチェックがある場合
				if ((!empty($refineData["txtKeyword"]) <> "") And ($refineData["chkKeywordTitle"] or $refineData["chkKeywordNaiyou"] or $refineData["chkKeywordToukou"])) {
					//SQL文作成開始
					$xSqlWhere .= " AND (";
					$txtKeywordSql = [];
					//タイトル -- (チェック有の場合のみ)
					if ($refineData["chkKeywordTitle"]) {
						$paramSql = [];
						foreach ($refineData['txtKeyword'] as $num => $keyword){
							$refineData['keyword'.$num.'title'] = $keyword;
							$paramSql[] = '([PO_掲示板新規_社外].[タイトル] LIKE :ref'.$refNum.'keyword'.$num.'title'.$i." ESCAPE '?' )";
						}
						$txtKeywordSql[] = implode($refineData['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
					}
					//内容 -- (チェック有の場合のみ)
					if ($refineData["chkKeywordNaiyou"]) {
						$paramSql = [];
						foreach ($refineData['txtKeyword'] as $num => $keyword){
							$refineData['keyword'.$num.'naiyou'] = $keyword;
							$paramSql[] = '([PO_掲示板新規_社外].[内容] LIKE :ref'.$refNum.'keyword'.$num.'naiyou'.$i." ESCAPE '?' )";
						}
						$txtKeywordSql[] = implode($refineData['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
					}
					//投稿者 -- (チェック有の場合のみ)
					if ($refineData["chkKeywordToukou"]) {
						$paramSql = [];
						foreach ($refineData['txtKeyword'] as $num => $keyword){
							$refineData['keyword'.$num.'toukousya'] = $keyword;
							$paramSql[] = '([PO_掲示板新規_社外].[投稿者名称] LIKE :ref'.$refNum.'keyword'.$num.'toukousya'.$i."  ESCAPE '?' )";
						}
						$txtKeywordSql[] = implode($refineData['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);

						$paramSql = [];
						foreach ($refineData['txtKeyword'] as $num => $keyword){
							$refineData['keyword'.$num.'kaitousya'] = $keyword;
							$paramSql[] = '([PO_掲示板回答_社外].[回答者名称] LIKE :ref'.$refNum.'keyword'.$num.'kaitousya'.$i."  ESCAPE '?' )";
						}
						$txtKeywordSql[] = implode($refineData['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
					}
					$xSqlWhere .= implode(' OR ', $txtKeywordSql);
					$xSqlWhere .= ")";

				}

				//○ 掲載日From -- 入力がある場合
				if ($refineData["selFromYear"] <> "") {
					$refineData["selFrom"] = (new \DateTime())->setDate((int)$refineData["selFromYear"], (int)$refineData["selFromMonth"], (int)$refineData["selFromDay"])->format('Y/m/d');
					$xSqlWhere .= " AND [PO_掲示板新規_社外].[掲載期間終了日] >= :ref{$refNum}selFrom{$i}";
				}
				//○ 掲載日To -- 入力がある場合
				if ($refineData["selToYear"] <> "") {
					$refineData["selTo"] = (new \DateTime())->setDate((int)$refineData["selToYear"], (int)$refineData["selToMonth"], (int)$refineData["selToDay"])->format('Y/m/d');
					$xSqlWhere .= " AND [PO_掲示板新規_社外].[掲載期間開始日] <= :ref{$refNum}selTo{$i} ";
				}
				//○ 重要・添付資料有 -- いずれかにチェックがある場合
				$chkSqls = [];
				//重要 -- (チェック有の場合のみ)
				if (($refineData["chkSearchImportant"])) {
					$chkSql = "(   [TBL_重要投稿].[投稿番号] Is Not Null";
					$chkSql .= " OR [TBL_重要回答].[投稿番号] Is Not Null";
					$chkSql .= ")";
					$chkSqls[] = $chkSql;
				}
				//添付資料有 -- (チェック有の場合のみ)
				if (($refineData["chkSearchFile"])) {
					$chkSql = "(   [TBL_添付投稿].[投稿番号] Is Not Null";
					$chkSql .= " OR [TBL_添付回答].[投稿番号] Is Not Null";
					$chkSql .= ")";
					$chkSqls[] = $chkSql;
				}
				//未読 -- (チェック有の場合のみ)
				if (($refineData["chkSearchUnread"])) {
					$chkSql = "(   [TBL_未読投稿].[投稿番号] Is Not Null";
					$chkSql .= " OR [TBL_未読回答].[投稿番号] Is Not Null";
					$chkSql .= ")";
					$chkSqls[] = $chkSql;
				}
				//未回答 -- (チェック有の場合のみ)
				if (($refineData["chkSearchUnanswer"] )) {
					$chkSql = "(   [TBL_未回答投稿].[投稿番号] Is Not Null";
					$chkSql .= " OR [TBL_未回答回答].[投稿番号] Is Not Null";
					$chkSql .= ")";
					$chkSqls[] = $chkSql;
				}
				//回答待ち -- (チェック有の場合のみ)
				if (($refineData["chkSearchWait"])) {
					$chkSql = "(   [TBL_回答待ち投稿].[投稿番号] Is Not Null";
					$chkSql .= " OR [TBL_回答待ち回答].[投稿番号] Is Not Null";
					$chkSql .= ")";
					$chkSqls[] = $chkSql;
				}
				if(!empty($chkSqls)){
					$xSqlWhere .= ' AND (' . implode(' OR ', $chkSqls) . ' ) ';
				}
				$data += Hash::flatten(['ref' => $data['ref']], '');
			}
		}
		//作成したWhere句を結合
		$xSql .= $xSqlWhere;
		//**********************↓ ORDER BY句 ↓**********************
		$xSql .=" ORDER BY ";
		$xSql .="	   [PO_掲示板新規_社外].[投稿番号] DESC";
		//SQL実行
		//プリペアドステートメント
		$stmt = $this->prepareAndBindValueArray($xSql,$data);
		$rows = $stmt->selectArrayData();
		$stmt = null;

		//抽出総件数を保持
		$apintKjCntAll = count($rows);

		$from = $data["dispNum"] * (($data["hidMovePage"] ?? 1) -1);
		$viewRows = Hash::flatten(array_slice($rows, $from, $data["dispNum"]));
		$apstrCsv = implode("','", Hash::flatten($rows));

		$xSql = <<< SQL
			SELECT PO_掲示板新規_社外.投稿番号
			     , PO_掲示板新規_社外.ﾀｲﾄﾙ
			     , TBL_投稿者名称.名称
			     , PO_掲示板新規_社外.更新日付
			     , PO_掲示板新規_社外.重要ﾌﾗｸﾞ
			     , CASE WHEN PO_掲示板新規_社外.添付ﾌﾗｸﾞ<> 0
			            THEN 1 ELSE 0
			        END AS 添付ﾌﾗｸﾞ
			     , CASE WHEN TBL_回答待ち.投稿番号 Is Not Null
			            THEN 1 ELSE 0
			        END AS 回答待ちﾌﾗｸﾞ
			     , CASE WHEN TBL_未回答.投稿番号 Is Not Null
			            THEN 1 ELSE 0
			        END AS 未回答ﾌﾗｸﾞ
			     , CASE WHEN (    PO_掲示板新規_社外.企業区分 = :xintUserKbn{$i}int
			                  AND PO_掲示板新規_社外.企業CD   = :comCd{$i}
			                  AND PO_掲示板新規_社外.店舗CD   = :brcCd{$i}
			                 )
			            THEN 1 ELSE 0
			        END AS 自投稿
			     , CASE WHEN TBL_投稿既読.投稿番号 Is Not Null
			            THEN 1 ELSE 0
			        END AS 既読ﾌﾗｸﾞ
			     , IsNull(TBL_要回答数.要回答数,0) AS 要回答数

			     , IsNull(TBL_回答数.回答数,0) AS 回答数

			     , CASE WHEN TBL_回答存在投稿.投稿番号 Is Not Null
			            THEN 1 ELSE 0
			        END AS 回答存在ﾌﾗｸﾞ
			     , CASE WHEN PO_掲示板新規_社外.更新日付 > IsNull(TBL_回答存在投稿.最古更新日付, '2999/12/31 00:00:00')
			            THEN 1 ELSE 0
			        END AS 更新日付赤字表示ﾌﾗｸﾞ
			     , IsNull(TBL_添付.ファイルサイズ,0) AS ファイルサイズ
			     , CASE WHEN (    CONVERT(NVARCHAR, PO_掲示板新規_社外.更新日付, 111) >= CONVERT(NVARCHAR, DATEADD(DAY, TBL_NEW表示期間.NEW表示期間 * -1, GETDATE()), 111)
			                   OR PO_掲示板新規_社外.掲載期間開始日 >= CONVERT(NVARCHAR, DATEADD(DAY, TBL_NEW表示期間.NEW表示期間 * -1, GETDATE()), 111)
			                 )
			            THEN 1 ELSE 0
			        END AS NEW表示ﾌﾗｸﾞ
			-- '**********************↓ FROM句 ↓**********************
			  FROM PO_掲示板新規_社外
			-- '○ 投稿者名称取得要JOIN
			  LEFT JOIN
			       ( {$this->afGetSqlToukousyaName(0)}
			       ) AS TBL_投稿者名称
			    ON PO_掲示板新規_社外.企業区分 = TBL_投稿者名称.企業区分
			   AND PO_掲示板新規_社外.企業CD   = TBL_投稿者名称.企業CD
			   AND PO_掲示板新規_社外.店舗CD   = TBL_投稿者名称.店舗CD
			--○ 回答待ちﾌﾗｸﾞ取得用JOIN -- 自投稿かつ要回答かつ回答期限内の掲示板にひもつくPO_掲示板ｽﾃｰﾀｽ_社外のなかに、回答ﾌﾗｸﾞ=0のデータがある場合回答待ち
			  LEFT JOIN
			       (SELECT DISTINCT TBL_自投稿.投稿番号
			          FROM (SELECT *
			                  FROM PO_掲示板新規_社外
			                 WHERE 企業区分 = :xintUserKbn{$i}int
			                   AND 企業CD   = :comCd{$i}
			                   AND 店舗CD   = :brcCd{$i}
			                   AND Convert(Varchar,IsNull(回答期限日,GetDate()),111) >= Convert(Varchar,Getdate(),111)
			                   AND 要回答ﾌﾗｸﾞ = 1
			               ) TBL_自投稿
			         INNER JOIN
			               PO_掲示板ｽﾃｰﾀｽ_社外
			            ON TBL_自投稿.投稿番号 = PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号
			         WHERE PO_掲示板ｽﾃｰﾀｽ_社外.連番      = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.回答ﾌﾗｸﾞ  = 0
			       ) AS TBL_回答待ち
			    ON PO_掲示板新規_社外.投稿番号 = TBL_回答待ち.投稿番号
			--○ 未回答ﾌﾗｸﾞ取得用JOIN -- 被投稿かつ要回答かつ回答期限内の掲示板にひもつくPO_掲示板ｽﾃｰﾀｽ_社外の回答ﾌﾗｸﾞ=0の場合、未回答
			  LEFT JOIN
			       (SELECT DISTINCT TBL_被投稿.投稿番号
			          FROM (SELECT *
			                  FROM PO_掲示板新規_社外
			                 WHERE (   企業区分 <> :xintUserKbn{$i}int
			                        OR 企業CD   <> :comCd{$i}
			                        OR 店舗CD   <> :brcCd{$i}
			                       )
			                   AND Convert(Varchar,IsNull(回答期限日,GetDate()),111) >= Convert(Varchar,Getdate(),111)
			                   AND 要回答ﾌﾗｸﾞ = 1
			               ) TBL_被投稿
			          LEFT JOIN
			               PO_掲示板ｽﾃｰﾀｽ_社外
			            ON TBL_被投稿.投稿番号  = PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号
			           AND TBL_被投稿.企業区分  = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元企業区分
			           AND TBL_被投稿.企業CD    = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元企業CD
			           AND TBL_被投稿.店舗CD    = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元店舗CD
			         WHERE PO_掲示板ｽﾃｰﾀｽ_社外.連番           = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.回答ﾌﾗｸﾞ       = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :xintUserKbn{$i}int
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comCd{$i}
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brcCd{$i}
			       ) AS TBL_未回答
			    ON PO_掲示板新規_社外.投稿番号 = TBL_未回答.投稿番号
			--○ 投稿既読ﾌﾗｸﾞ用JOIN -- 掲示板にひもつく掲示板ｽﾃｰﾀｽのうち自分あてかつ既読ﾌﾗｸﾞ=1のデータがある場合、既読
			  LEFT JOIN
			       (SELECT PO_掲示板新規_社外.投稿番号
			          FROM PO_掲示板新規_社外
			         INNER JOIN
			               PO_掲示板ｽﾃｰﾀｽ_社外
			            ON PO_掲示板新規_社外.投稿番号   = PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号
			           AND PO_掲示板新規_社外.企業区分   = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元企業区分
			           AND PO_掲示板新規_社外.企業CD     = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元企業CD
			           AND PO_掲示板新規_社外.店舗CD     = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元店舗CD
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :xintUserKbn{$i}int
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comCd{$i}
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brcCd{$i}
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.連番 = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.既読ﾌﾗｸﾞ = 1
			       ) AS TBL_投稿既読
			    ON PO_掲示板新規_社外.投稿番号 = TBL_投稿既読.投稿番号
			--○ 要回答数取得用JOIN -- 自投稿かつ要回答の掲示板にひもつくPO_掲示板ｽﾃｰﾀｽ_社外の件数
			  LEFT JOIN
			       (SELECT PO_掲示板新規_社外.投稿番号
			             , IsNull(COUNT(PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号), 0) AS 要回答数
			          FROM PO_掲示板新規_社外
			          LEFT JOIN
			               PO_掲示板ｽﾃｰﾀｽ_社外
			            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.連番 = 0
			         WHERE PO_掲示板新規_社外.企業区分   = :xintUserKbn{$i}int
			           AND PO_掲示板新規_社外.企業CD     = :comCd{$i}
			           AND PO_掲示板新規_社外.店舗CD     = :brcCd{$i}
			           AND PO_掲示板新規_社外.要回答ﾌﾗｸﾞ = 1
			           AND Convert(Varchar,ISNULL(PO_掲示板新規_社外.回答期限日,GetDate()),111) >= Convert(Varchar,Getdate(),111)
			         GROUP BY
			               PO_掲示板新規_社外.投稿番号
			       ) AS TBL_要回答数
			    ON PO_掲示板新規_社外.投稿番号 = TBL_要回答数.投稿番号
			--○ 回答数取得用JOIN -- 自投稿の掲示板にひもつく掲示板回答_社外の件数
			  LEFT JOIN
			       (SELECT PO_掲示板新規_社外.投稿番号
			             , COUNT(PO_掲示板回答_社外.投稿番号) AS 回答数
			          FROM PO_掲示板新規_社外
			          LEFT JOIN
			               PO_掲示板回答_社外
			            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板回答_社外.投稿番号
			           AND 回答対象連番 = 0
			         WHERE PO_掲示板新規_社外.企業区分   = :xintUserKbn{$i}int
			           AND PO_掲示板新規_社外.企業CD     = :comCd{$i}
			           AND PO_掲示板新規_社外.店舗CD     = :brcCd{$i}
			         GROUP BY
			               PO_掲示板新規_社外.投稿番号
			       ) AS TBL_回答数
			    ON PO_掲示板新規_社外.投稿番号 = TBL_回答数.投稿番号
			--○ ファイルサイズ用JOIN -- 掲示板にひもつく添付ファイルのサイズ
			  LEFT JOIN
			       (SELECT PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号
			              ,SUM(PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.ファイルサイズ) AS ファイルサイズ
			          FROM PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			         GROUP BY PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号
			       ) AS TBL_添付
			            ON PO_掲示板新規_社外.投稿番号 = TBL_添付.投稿番号
			--○ 回答存在ﾌﾗｸﾞ用JOIN -- 掲示板にひもつく回答ﾃﾞｰﾀが存在するかしないか
			  LEFT JOIN
			       (SELECT DISTINCT
			               PO_掲示板新規_社外.投稿番号
			             , MIN(PO_掲示板回答_社外.更新日付) AS 最古更新日付
			          FROM PO_掲示板新規_社外
			          LEFT JOIN
			               PO_掲示板回答_社外
			            ON PO_掲示板新規_社外.投稿番号 = PO_掲示板回答_社外.投稿番号
			         WHERE PO_掲示板回答_社外.投稿番号 Is Not Null
		           AND (   PO_掲示板新規_社外.閲覧ﾌﾗｸﾞ = 1
		                OR (    PO_掲示板回答_社外.回答元企業区分 = :xintUserKbn{$i}int
		                    AND PO_掲示板回答_社外.回答元企業CD   = :comCd{$i}
		                    AND PO_掲示板回答_社外.回答元店舗CD   = :brcCd{$i}
		                   )
		                OR (    PO_掲示板回答_社外.回答先企業区分 = :xintUserKbn{$i}int
		                    AND PO_掲示板回答_社外.回答先企業CD   = :comCd{$i}
		                    AND PO_掲示板回答_社外.回答先店舗CD   = :brcCd{$i}
		                   )
		               )
        		GROUP BY
			               PO_掲示板新規_社外.投稿番号
			       ) AS TBL_回答存在投稿
			    ON PO_掲示板新規_社外.投稿番号 = TBL_回答存在投稿.投稿番号
			  ,(SELECT NEW表示期間
			      FROM M_ﾎﾟｰﾀﾙｺﾝﾄﾛｰﾙ
			     WHERE REC_KEY = 1
			  ) AS TBL_NEW表示期間
				WHERE PO_掲示板新規_社外.投稿番号 IN (
SQL;
		$toukouCds = [];
		foreach (array_values($viewRows) as $num => $cd){
			$data['cd'.$num.'csv'] = $cd;
			$toukouCds[] = ':cd'.$num.'csv'.$i;
		}

		if(!empty($toukouCds)){
			$xSql .= implode(' , ', $toukouCds);
		}else{
			$xSql .= "''";
		}
		$xSql .= <<< SQL
			 )
			--**********************↓ WHERE句以下 ↓**********************
			 ORDER BY
			       PO_掲示板新規_社外.投稿番号 DESC
SQL;
		//プリペアドステートメント
		$stmt = $this->prepareAndBindValueArray($xSql,$data);

		$rows = $stmt->selectArrayData();
		return [$rows, $apintKjCntAll, $apstrCsv];
	}

	/**
	 * 投稿パターンの一覧を返す
	 * @return array
	 */
	public function commonPatternList(){
		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$logonID = $aspitSession->logonUserId();
		$comCd = $aspitSession->logonComCode();
		$brcCd =  $aspitSession->logonBrcCode();

		$xSql = <<< SQL
			SELECT '00000000' AS cd, '' AS name, '' AS method, 1 AS [disp_rank]
			UNION
			SELECT PO_投稿先ﾊﾟﾀｰﾝ_社外.投稿先パターンCD AS cd
			      ,PO_投稿先ﾊﾟﾀｰﾝ_社外.投稿先パターン名 AS name
				  ,STR([PO_投稿先ﾊﾟﾀｰﾝ_社外].[設定方法], 1) AS method
				  ,3 AS [disp_rank]
			  FROM PO_投稿先ﾊﾟﾀｰﾝ_社外
			 WHERE PO_投稿先ﾊﾟﾀｰﾝ_社外.企業CD = :comCd
			   AND PO_投稿先ﾊﾟﾀｰﾝ_社外.店舗CD = :brcCd
			   AND PO_投稿先ﾊﾟﾀｰﾝ_社外.ﾕｰｻﾞID = :logonId
			   ORDER BY [disp_rank], [cd]
SQL;
		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('logonId', $logonID);
		$stmt->bindStrValue('comCd', $comCd);
		$stmt->bindStrValue('brcCd', $brcCd);
		return $stmt->selectArrayData();
	}
	/**
	 * 初期表示値取得処理
	 *
	 * @param $data
	 * @return void
	 * @exception AspitException DBエラー発生時
	 */
	public Function tourokuInitData($data) {
		//初期表示値設定処理
		switch ($data['apintDispMode']) {
			case 1:	//★ 新規登録の場合 ★
			    $nextMonth = Date::now()->addMonth(1)->subDay(1)->getTimestamp();
				$res = [
						'apstrToukouCd' => '',
						'apstrTitle' => '',
						'apblnMustRes' => false,
						'apblnImportant' => false,
						'apstrNaiyou' => '',
						'apblnAccessOk' => '0',
						'apintFromYear' => date('Y'),
						'apintFromMonth' => date('m'),
						'apintFromDay' => date('d'),
						'apintToYear' => date('Y', $nextMonth),
						'apintToMonth' => date('m',$nextMonth),
						'apintToDay' => date('d', $nextMonth),
						'apintLimitYear' => '0',
						'apintLimitMonth' => '0',
						'apintLimitDay' => '0',
						'apintToukouSbt' => 0,
						'apintToukouPtn' => '0',
						'apstrChikuList' => '',
						'apstrGyotaiList' => '',
						'apblnChkKigyo' => true,
						'apblnChkShiire' => true,
						'apblnChkMaker' => true,
						'apstrSelKigyo' => '99999999999999',
						'apstrSelShiire' =>'99999999999999',
						'apstrSelMaker' => '99999999999999',
						'apstrToukouDay' => '',
						'wkFile' => []
				];
				//Eメール初期値をM_ユーザから取得
				$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
				$logonID = $aspitSession->logonUserId();
				$comCd = $aspitSession->logonComCode();
				$brcCd =  $aspitSession->logonBrcCode();
				$comType = $aspitSession->logonUserType();
				$xSql = "";
				$xSql .= "SELECT [M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ]";
				$xSql .= "  FROM [M_ユーザ]";
				$xSql .= " WHERE [M_ユーザ].[ﾕｰｻﾞID] = :logonId";
				$xSql .= "   AND [M_ユーザ].[企業CD] = :comCd";
				$xSql .= "   AND [M_ユーザ].[店舗CD] = :brcCd";
				//SQL実行
				//プリペアドステートメント
				$stmt = $this->prepare($xSql);
				$stmt->bindStrValue('logonId', $logonID);
				$stmt->bindStrValue('comCd', $comCd);
				$stmt->bindStrValue('brcCd', $brcCd);

				$res['apstrEMail']  = $stmt->selectFirstRow(); //NULL対応
				$stmt = null;

				//投稿者名をマスタから取得
				$xSql = "";
				$xSql .= "SELECT [TBL_投稿者名].[名称]";
				$xSql .= "  FROM (" . $this->afGetSqlToukousyaName($comType);
				$xSql .= "       ) AS [TBL_投稿者名]";
				$xSql .= " WHERE [TBL_投稿者名].[企業CD] = :comCd";
				$xSql .= "   AND [TBL_投稿者名].[店舗CD] = :brcCd";
				//SQL実行
				//プリペアドステートメント
				$stmt = $this->prepare($xSql);
				$stmt->bindStrValue('comCd', $comCd);
				$stmt->bindStrValue('brcCd', $brcCd);

				$res['apstrToukouSha'] = $stmt->selectFirstData();
				$stmt = null;
				break;
			case 2:	//★ 初期修正の場合 ★
				//① PO_掲示板新規_社外からデータを取得
				$xSql = "";
				$xSql .= "SELECT [TBL_投稿者名称].[名称]";
				$xSql .= "     , [PO_掲示板新規_社外].[ﾀｲﾄﾙ]";
				$xSql .= "     , Convert(Varchar, [PO_掲示板新規_社外].[投稿日],120) [投稿日]";//20190315追加
				$xSql .= "     , [PO_掲示板新規_社外].[要回答ﾌﾗｸﾞ]";
				$xSql .= "     , [PO_掲示板新規_社外].[重要ﾌﾗｸﾞ]";
				$xSql .= "     , [PO_掲示板新規_社外].[内容]";
				$xSql .= "     , [PO_掲示板新規_社外].[閲覧ﾌﾗｸﾞ]";
				$xSql .= "     , [PO_掲示板新規_社外].[ﾒｰﾙｱﾄﾞﾚｽ]";
				$xSql .= "     , [PO_掲示板新規_社外].[掲載期間開始日]";
				$xSql .= "     , [PO_掲示板新規_社外].[掲載期間終了日]";
				$xSql .= "     , Isnull(Convert(Varchar, [PO_掲示板新規_社外].[回答期限日], 111), '') AS 回答期限日";
				$xSql .= "     , [PO_掲示板新規_社外].[添付ﾌﾗｸﾞ]";
				$xSql .= "     , [PO_掲示板新規_社外].[ﾌｧｲﾙ名1]";
				$xSql .= "     , [PO_掲示板新規_社外].[ﾌｧｲﾙ名1K]";
				$xSql .= "     , [PO_掲示板新規_社外].[投稿先種別]";
				$xSql .= "     , [PO_掲示板新規_社外].[投稿先パターンCD]";
				$xSql .= "  FROM [PO_掲示板新規_社外]";
				$xSql .= "  LEFT JOIN";
				$xSql .= "       (" . $this->afGetSqlToukousyaName(0);
				$xSql .= "       ) AS TBL_投稿者名称";
				$xSql .= "    ON [PO_掲示板新規_社外].[企業区分] = [TBL_投稿者名称].[企業区分]";
				$xSql .= "   AND [PO_掲示板新規_社外].[企業CD]   = [TBL_投稿者名称].[企業CD]";
				$xSql .= "   AND [PO_掲示板新規_社外].[店舗CD]   = [TBL_投稿者名称].[店舗CD]";
				$xSql .= " WHERE [PO_掲示板新規_社外].[投稿番号] = :apstrToukouCd";
				//SQL実行
				//プリペアドステートメント
				$stmt = $this->prepare($xSql);
				$stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);

				$row = $stmt->selectFirstRow();
				$stmt = null;

				//取得データを表示変数に格納
				$res = [
						'apstrToukouCd' => $data['hidToukouCd'],
						'apstrToukouSha' => $row['名称'],
						'apstrTitle' => $row['ﾀｲﾄﾙ'],
				        'apstrToukouDay' => $row['投稿日'],//20190315追加
						'apblnMustRes' => $row['要回答ﾌﾗｸﾞ'],
						'apblnImportant' => $row['重要ﾌﾗｸﾞ'],
						'apstrNaiyou' => $row['内容'],
						'apblnAccessOk' => $row['閲覧ﾌﾗｸﾞ'],
						'apstrEMail' => $row['ﾒｰﾙｱﾄﾞﾚｽ'],
						'apintFromYear' => date('Y', strtotime($row['掲載期間開始日'])),
						'apintFromMonth' => date('m', strtotime($row['掲載期間開始日'])),
						'apintFromDay' => date('d', strtotime($row['掲載期間開始日'])),
						'apintToYear' => date('Y', strtotime($row['掲載期間終了日'])),
						'apintToMonth' => date('m', strtotime($row['掲載期間終了日'])),
						'apintToDay' => date('d', strtotime($row['掲載期間終了日'])),
						'apintLimitYear' => $row['回答期限日'] ? date('Y', strtotime($row['回答期限日'])) : 0,
						'apintLimitMonth' => $row['回答期限日'] ? date('m', strtotime($row['回答期限日'])) : 0,
						'apintLimitDay' => $row['回答期限日'] ? date('d', strtotime($row['回答期限日'])) : 0,
						'apblnChkKigyo'  => true,
						'apblnChkShiire' => true,
						'apblnChkMaker'  => true,
						'apintToukouSbt' => $row['投稿先種別'] ?: '0',
						'apintToukouPtn' => $row['投稿先パターンCD'] ?:'0',
				];

				$xSql = <<< SQL
					SELECT PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.ファイル名 AS ﾌｧｲﾙ名
					     , PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.フルパス
					  FROM PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
					 WHERE PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号 = :apstrToukouCd
					   AND PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.連番 = 0
					 ORDER BY PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.枝番
SQL;
				//SQL実行
				//プリペアドステートメント
				$stmt = $this->prepare($xSql);
				$stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);

				$res['wkFile'] = $stmt->selectArrayData()[0] ?? null;
				$stmt = null;

				if($res['wkFile']){
					// Workファイルの削除
					$sql = '';
					$sql .= 'DELETE FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]';
					$sql .= ' WHERE [SESSIONID] =  :sessionId';
					$sql .= ' AND [作成日時] = :agstrCreateDate';

					// プリペアドステートメント
					$stmt = $this->prepare($sql);
					$stmt->bindStrValue('sessionId', $this->getAspitID());
					$stmt->bindStrValue('agstrCreateDate', $data['hidSysDate']);
					$stmt->executeSql();

					$xSql = <<< SQL
						INSERT INTO PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外 (
						       SESSIONID
						     , 作成日時
						     , ﾌｧｲﾙ名
						) VALUES
SQL;
					$xSql .= "( :sessionId , :sysData , :fileName ) ";
					$bindValue = [
							"sessionId" => $this->getAspitID(),
							"sysData" => $data['hidSysDate'],
							"fileName" => $res['wkFile']['ﾌｧｲﾙ名']
							];


					$stmt = $this->prepare($xSql);
					foreach ($bindValue as $key => $value){
						$stmt->bindStrValue($key, $value);
					}
					$stmt->executeSql();
				}

				$res['apintToukouInf'] = '個別';

				//③ M_掲示板投稿から投稿先を取得
				//0:企業分 1:仕入先分 2:ﾒｰｶｰ分
				for ($xIdx = 0; $xIdx <= 2; $xIdx++) {
					$xSql = "";
					$xSql .= "SELECT Right('000000000' + Cast([PO_掲示板投稿先_社外].[投稿先企業CD] AS Varchar), 9)";
					$xSql .= "       + Right('00000' + Cast([PO_掲示板投稿先_社外].[投稿先店舗CD] AS Varchar), 5)";
					$xSql .= "  FROM [PO_掲示板投稿先_社外]";
					$xSql .= " WHERE [PO_掲示板投稿先_社外].[投稿番号] = :apstrToukouCd";
					switch ($xIdx) {
						case 0:
							$xSql .= "   AND [PO_掲示板投稿先_社外].[投稿先企業区分] = 3";
							break;
						case 1:
							$xSql .= "   AND [PO_掲示板投稿先_社外].[投稿先企業区分] = 2";
							break;
						case 2:
							$xSql .= "   AND [PO_掲示板投稿先_社外].[投稿先企業区分] = 6";
							break;
					}
					//SQL実行
					//プリペアドステートメント
					$stmt = $this->prepare($xSql);
					$stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);

					$rows = $stmt->selectArrayData();
					$xintTempCnt = count($rows);
					$stmt = null;
					//選択項目のCSV文字列を作成
					$xstrSelTemp = "";
					If ($xintTempCnt > 0) {
						$xstrSelTemp = implode(',', Hash::flatten($rows));
					}
					switch ($xIdx) {
						Case 0:
							$res['apstrSelKigyo'] = $xstrSelTemp;
							$res['apblnChkKigyo'] = ($xstrSelTemp <> "");
							break;
						Case 1:
							$res['apstrSelShiire'] = $xstrSelTemp;
							$res['apblnChkShiire'] = ($xstrSelTemp <> "");
							break;
						Case 2:
							$res['apstrSelMaker'] = $xstrSelTemp;
							$res['apblnChkMaker'] = ($xstrSelTemp <> "");
							break;
					}
				}
				break;
			case 4:	//★ 複写登録の場合 ★
			    //① PO_掲示板新規_社外からデータを取得
			    $xSql = "";
			    $xSql .= "SELECT [TBL_投稿者名称].[名称]";
			    $xSql .= "     , [PO_掲示板新規_社外].[ﾀｲﾄﾙ]";
			    $xSql .= "     , [PO_掲示板新規_社外].[要回答ﾌﾗｸﾞ]";
			    $xSql .= "     , [PO_掲示板新規_社外].[重要ﾌﾗｸﾞ]";
			    $xSql .= "     , [PO_掲示板新規_社外].[内容]";
			    $xSql .= "     , [PO_掲示板新規_社外].[閲覧ﾌﾗｸﾞ]";
			    $xSql .= "     , [PO_掲示板新規_社外].[ﾒｰﾙｱﾄﾞﾚｽ]";
			    $xSql .= "     , [PO_掲示板新規_社外].[掲載期間開始日]";
			    $xSql .= "     , [PO_掲示板新規_社外].[掲載期間終了日]";
			    $xSql .= "     , Isnull(Convert(Varchar, [PO_掲示板新規_社外].[回答期限日], 111), '') AS 回答期限日";
			    $xSql .= "     , [PO_掲示板新規_社外].[投稿先種別]";
			    $xSql .= "     , [PO_掲示板新規_社外].[投稿先パターンCD]";
			    $xSql .= "  FROM [PO_掲示板新規_社外]";
			    $xSql .= "  LEFT JOIN";
			    $xSql .= "       (" . $this->afGetSqlToukousyaName(0);
			    $xSql .= "       ) AS TBL_投稿者名称";
			    $xSql .= "    ON [PO_掲示板新規_社外].[企業区分] = [TBL_投稿者名称].[企業区分]";
			    $xSql .= "   AND [PO_掲示板新規_社外].[企業CD]   = [TBL_投稿者名称].[企業CD]";
			    $xSql .= "   AND [PO_掲示板新規_社外].[店舗CD]   = [TBL_投稿者名称].[店舗CD]";
			    $xSql .= " WHERE [PO_掲示板新規_社外].[投稿番号] = :apstrToukouCd";
			    //SQL実行
			    //プリペアドステートメント
			    $stmt = $this->prepare($xSql);
			    $stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);

			    $row = $stmt->selectFirstRow();
			    $stmt = null;

			    $nextMonth = Date::now()->addMonth(1)->subDay(1)->getTimestamp();
			    //取得データを表示変数に格納
			    $res = [
			        'apstrToukouCd' => '',
			        'apstrToukouSha' => $row['名称'],
			        'apstrTitle' => $row['ﾀｲﾄﾙ'],
			        'apblnMustRes' => $row['要回答ﾌﾗｸﾞ'],
			        'apblnImportant' => $row['重要ﾌﾗｸﾞ'],
			        'apstrNaiyou' => $row['内容'],
			        'apblnAccessOk' => $row['閲覧ﾌﾗｸﾞ'],
			        'apstrEMail' => $row['ﾒｰﾙｱﾄﾞﾚｽ'],
			        'apintFromYear' => date('Y'),
			        'apintFromMonth' => date('m'),
			        'apintFromDay' => date('d'),
			        'apintToYear' => date('Y', $nextMonth),
			        'apintToMonth' => date('m', $nextMonth),
			        'apintToDay' => date('d', $nextMonth),
			        'apintLimitYear' => '0',
			        'apintLimitMonth' =>'0',
			        'apintLimitDay' => '0',
			        'apblnChkKigyo'  => true,
			        'apblnChkShiire' => true,
			        'apblnChkMaker'  => true,
			        'apintToukouSbt' => $row['投稿先種別'] ?: '0',
			        'apintToukouPtn' => $row['投稿先パターンCD'] ?:'0',
			        'wkFile' => []
			    ];

			    $res['apintToukouInf'] = '個別';

			    //③ M_掲示板投稿から投稿先を取得
			    //0:企業分 1:仕入先分 2:ﾒｰｶｰ分
			    for ($xIdx = 0; $xIdx <= 2; $xIdx++) {
			        $xSql = "";
			        $xSql .= "SELECT Right('000000000' + Cast([PO_掲示板投稿先_社外].[投稿先企業CD] AS Varchar), 9)";
			        $xSql .= "       + Right('00000' + Cast([PO_掲示板投稿先_社外].[投稿先店舗CD] AS Varchar), 5)";
			        $xSql .= "  FROM [PO_掲示板投稿先_社外]";
			        $xSql .= " WHERE [PO_掲示板投稿先_社外].[投稿番号] = :apstrToukouCd";
			        switch ($xIdx) {
			            case 0:
			                $xSql .= "   AND [PO_掲示板投稿先_社外].[投稿先企業区分] = 3";
			                break;
			            case 1:
			                $xSql .= "   AND [PO_掲示板投稿先_社外].[投稿先企業区分] = 2";
			                break;
			            case 2:
			                $xSql .= "   AND [PO_掲示板投稿先_社外].[投稿先企業区分] = 6";
			                break;
			        }
			        //SQL実行
			        //プリペアドステートメント
			        $stmt = $this->prepare($xSql);
			        $stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);

			        $rows = $stmt->selectArrayData();
			        $xintTempCnt = count($rows);
			        $stmt = null;
			        //選択項目のCSV文字列を作成
			        $xstrSelTemp = "";
			        If ($xintTempCnt > 0) {
			            $xstrSelTemp = implode(',', Hash::flatten($rows));
			        }
			        switch ($xIdx) {
			            Case 0:
			                $res['apstrSelKigyo'] = $xstrSelTemp;
			                $res['apblnChkKigyo'] = ($xstrSelTemp <> "");
			                break;
			            Case 1:
			                $res['apstrSelShiire'] = $xstrSelTemp;
			                $res['apblnChkShiire'] = ($xstrSelTemp <> "");
			                break;
			            Case 2:
			                $res['apstrSelMaker'] = $xstrSelTemp;
			                $res['apblnChkMaker'] = ($xstrSelTemp <> "");
			                break;
			        }
			    }
			    break;
			case 3:	//★ 修正の場合 ★
				// 複数行取得
				$rows = $this->commonGetFileName($data['hidSysDate']);

				$res = [
						'apstrToukouSha' => $data['hidToukouSha'],
						'apstrToukouCd' => $data['hidToukouCd'],
						'apstrTitle' => $data['hidTitle'],
						'apblnMustRes' => $data['hidMustRes'],
						'apblnImportant' => $data['hidImportant'],
						'apstrNaiyou' => $data['hidNaiyou'],
						'apblnAccessOk' => $data['hidAccessOk'],
						'apstrEMail' => $data['hidEMail'],
						'apintFromYear' => $data['hidFromYear'],
						'apintFromMonth' => $data['hidFromMonth'],
						'apintFromDay' => $data['hidFromDay'],
						'apintToYear' => $data['hidToYear'],
						'apintToMonth' => $data['hidToMonth'],
						'apintToDay' => $data['hidToDay'],
						'apintLimitYear' => $data['hidLimitYear'],
						'apintLimitMonth' => $data['hidLimitMonth'],
						'apintLimitDay' => $data['hidLimitDay'],
						'apintToukouSbt' => $data['hidToukouSbt'],
						'apintToukouPtn' => $data['hidToukouPtn'],
						'apblnChkKigyo' => $data['hidUseKigyo'],
						'apstrSelKigyo' => $data['hidSelKigyo'],
						'apblnChkShiire' => $data['hidUseShiire'],
						'apstrSelShiire' => $data['hidSelShiire'],
						'apblnChkMaker' => $data['hidUseMaker'],
						'apstrSelMaker' => $data['hidSelMaker'],
						'wkFile' => $rows,
				        'apstrToukouDay' => $data['hidToukouDay']//20190315追加
				];
				break;
		}

		$res['selToukouLst'] = $this->tourokuToukousakiList($res);
		return $res;
	}

	/**
	 * 投稿先の一覧を返す
	 * @param array $data
	 * @return array
	 */
	public function tourokuToukousakiList($data){
		$rows = [];
		foreach([3 => $data['apstrSelKigyo'] ?? [] ,2 => $data['apstrSelShiire'] ?? [], 6 => $data['apstrSelMaker'] ?? []] as $key => $value){
			$i = new CountUpIdx();
			$selectData = $data;
			$selectData['comCd'] = $this->getAspitSession()->logonComCode();
			$selectData['brcCd'] = $this->getAspitSession()->logonBrcCode();
			$inlineSql = $this->commonGetSqlToukouSelectList($key, true, 'bbs', $i);
			if(!$inlineSql){
				continue;
			}
			$xSql = <<< SQL
			SELECT TBL_MAIN.ｺｰﾄﾞ
			     , TBL_MAIN.名称
SQL;
// SQLで選択フラグを取得するのは、速度的に問題あり
// 			if(!empty($value)){
// 				$xSql .= <<< SQL
// 				     , CASE WHEN TBL_SUB.ｺｰﾄﾞ Is Null
// 				            THEN 0
// 				            ELSE 1 END AS 選択ﾌﾗｸﾞ
// SQL;
// 			}else{
				$xSql .= <<< SQL
				  , 0 AS 選択ﾌﾗｸﾞ
SQL;
			// }
			$xSql .= <<< SQL
		 	 FROM (
				{$this->commonGetSqlToukouSelectList($key, true, 'bbs', $i)}
				) AS TBL_MAIN
SQL;
// SQLで選択フラグを取得するのは、速度的に問題あり
// 			if(!empty($value)){
// 				$selects = explode(',', $value);
// 				$csvs = [];
// 				foreach ($selects as $num => $item){
// 					$selectData['csv'.$num.'item'] = $item;
// 					$csvs[] = ':csv'.$num.'item'.$i;
// 				}
// 				$csv2string = implode(' , ', $csvs);

// 				$xSql .= <<<SQL
// 						LEFT JOIN
// 							(SELECT ｺｰﾄﾞ
// 									, 名称
// 								FROM ({$this->commonGetSqlToukouSelectList($key, true, 'bbs', $i)}) AS WK
// 								WHERE ｺｰﾄﾞ IN ( {$csv2string} )
// 							) TBL_SUB
// 						ON TBL_MAIN.ｺｰﾄﾞ = TBL_SUB.ｺｰﾄﾞ
// SQL;
// 				}
			$xSql .= <<< SQL
			 ORDER BY
			       TBL_MAIN.ｿｰﾄ順1
			     , TBL_MAIN.ｿｰﾄ順2
			     , TBL_MAIN.ｺｰﾄﾞ
SQL;
			// $rows = array_merge($rows, $this->prepareAndBindValueArray($xSql, $selectData)->selectArrayData());
			$rows[$key] = $this->prepareAndBindValueArray($xSql, $selectData)->selectArrayData();
		}
		return $rows;
	}

	public function commonGetFileName($createDate){

		$sessionId = $this->getAspitID();	// セッションID取得

		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' ﾌｧｲﾙ名';
		$sql .= ' FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外';
		$sql .= ' WHERE [SESSIONID] = :sessionId';
		$sql .= ' AND [作成日時] = :createDate';
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('createDate', $createDate);
		try{
			return $stmt->selectFirstRow();
		}catch(\App\Common\Exception\AspitNoRecordException $e){
			return [];
		}
	}

	/**
	 *  投稿先選択リスト取得処理(現在未使用)
	 *  @param $comType
	 *  @param $data
	 *  @return array
	 * @exception AspitException DBエラー発生時
	 */
	public function afGetSelectData($comType, $data): array {

		// 使用されていない //

		$apstrtProcid  = $data["hidProcid"];

		//企業区分ごとに投稿先リストを取得（0:企業 1:仕入先 2:メーカー）
		for ($xIdx = 0; $xIdx < 2; $xIdx++) {

			//企業区分別のインラインビュー、修正の場合既に登録されている投稿先を取得
			switch ($xIdx) {
				Case 0:
					$xstrInlineSql = $this->commonGetSqlToukouSelectList($comType, 3, true, $apstrtProcid);
					$xstrSelCsv = $apstrSelKigyo;
					break;
				Case 1:
					$xstrInlineSql = $this->commonGetSqlToukouSelectList($comType, 2, true, $apstrtProcid);
					$xstrSelCsv = $apstrSelShiire;
					break;
				Case 2:
					$xstrInlineSql = $this->commonGetSqlToukouSelectList($comType, 6, true, $apstrtProcid);
					$xstrSelCsv = $apstrSelMaker;
					break;
			}

			//投稿先一覧のインラインビューが存在する場合のみ処理を行う
			If ($xstrInlineSql <> "") {
				//SQL作成
				$xSql = "";
				$xSql .= "SELECT [TBL_MAIN].[ｺｰﾄﾞ]";
				$xSql .= "     , [TBL_MAIN].[名称]";
				If ($xstrSelCsv <> "") {
					$xSql .= "     , CASE WHEN [TBL_SUB].[ｺｰﾄﾞ] Is Null";
					$xSql .= "            THEN 0";
					$xSql .= "            ELSE 1 END AS 選択ﾌﾗｸﾞ";
				} else {
					$xSql .= "     , 0 AS 選択ﾌﾗｸﾞ";
				}
				$xSql .= "  FROM (" . $xstrInlineSql . ") AS TBL_MAIN";
				If ($xstrSelCsv <> "") {
					$xSql .= "  LEFT JOIN";
					$xSql .= "       (SELECT [ｺｰﾄﾞ]";
					$xSql .= "             , [名称]";
					$xSql .= "          FROM (" . $xstrInlineSql . ") AS WK";
					$xSql .= "         WHERE ｺｰﾄﾞ IN (" . $xstrSelCsv . ")";
					$xSql .= "       ) TBL_SUB";
					$xSql .= "    ON [TBL_MAIN].[ｺｰﾄﾞ] = [TBL_SUB].[ｺｰﾄﾞ]";
				}
				$xSql .= " ORDER BY";
				$xSql .= "       [TBL_MAIN].[ｿｰﾄ順1]";
				$xSql .= "     , [TBL_MAIN].[ｿｰﾄ順2]";
				$xSql .= "     , [TBL_MAIN].[ｺｰﾄﾞ]";
				//SQL実行
				//プリペアドステートメント
				$stmt = $this->prepare($xSql);

				//データ取得
				$rows = $stmt->selectArrayData();
				switch ($xIdx) {
					Case 0:
						$apintKigyoCnt = count($rows);
						$aparrKigyoData = $rows;
						break;
					Case 1:
						$apintShiireCnt = count($rows);
						$aparrShiireData = $rows;
						break;
					Case 2:
						$apintMakerCnt = count($rows);
						$aparrMakerData = $rows;
						break;
				}
				$stmt = null;
			}
		}

		return array($apintKigyoCnt, $aparrKigyoData, $apintShiireCnt, $aparrShiireData, $apintMakerCnt, $aparrMakerData);
	}

	/**
	 * ログイン者が選択可能な投稿先のリストを取得する
	 * @param $comType
	 * @param $vintKigyoKbn
	 * @param $vblnFlgAll
	 * @param $vbProcid
	 * @param $i
	 * @return string
	 * @throws AspitException DBエラー発生時
	 */
	private function commonGetSqlToukouSelectList($vintKigyoKbn, $vblnFlgAll, $vbProcid, $i): string {

		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$comCd = $aspitSession->logonComCode();
		$brcCd =  $aspitSession->logonBrcCode();
		$comType = $aspitSession->logonUserType();

		//プログラム区分を設定
		If ($vbProcid == "bbs") {
			$xintPgKbn = 1;
		} else {
			$xintPgKbn = 2;
		}
		$xSql = "";

		//仮で空文字を返却
		$afGetSqlToukouSelectList = "";

		//取得対象リスト別処理
		switch ($vintKigyoKbn) {
			Case 2:	//☆ 仕入先 ☆
				//仕入先を投稿先として利用可能な場合のみ返却する
				//　　⇒　掲示板に企業本部ログイン時
				//　　⇒　掲示板に企業店舗ログイン時
				//　　⇒　掲示板にメーカーログイン時
				//　　⇒　社内情報交換に仕入先ログイン時
				If (   (($xintPgKbn == 1) And (intval($comType) == 3))
				Or (($xintPgKbn == 1) And (intval($comType) == 4))
				Or (($xintPgKbn == 1) And (intval($comType) == 6))
				Or (($xintPgKbn == 2) And (intval($comType) == 2))) {

					//SQL作成
					$xSql .= "SELECT Right('000000000' + Convert(Varchar, [M_投稿先].[企業CD]), 9) + Right('00000' + Convert(Varchar, [M_投稿先].[店舗CD]), 5) AS ｺｰﾄﾞ";
					$xSql .= "     , CASE WHEN [M_投稿先].[店舗CD] = 0";
					$xSql .= "            THEN [M_投稿先].[企業名称]";
					$xSql .= "            ELSE [M_投稿先].[企業名称] + '(' + [M_投稿先].[店舗名称] + ')'";
					$xSql .= "        END AS 名称";
					$xSql .= "     , [M_投稿先].[企業CD] AS ｿｰﾄ順1";
					$xSql .= "     , 2 AS ｿｰﾄ順2";
					$xSql .= "     , [M_投稿先].[企業CD]";
					$xSql .= "     , [M_投稿先].[企業名称]";
					$xSql .= "     , [M_投稿先].[店舗CD]";
					$xSql .= "     , [M_投稿先].[店舗名称]";
					$xSql .= "  FROM (";
					$xSql .= $this->commonGetSqlInlineTableRelationalClient($comType, $comCd, $brcCd, $xintPgKbn, $vintKigyoKbn, $i);
					$xSql .= "       ) AS [M_投稿先]";
					//仕入先毎指定を行う場合、項目を追加
					//　　⇒　掲示板に企業本部ログイン時
					//　　⇒　掲示板にメーカーログイン時
					If (   (($xintPgKbn == 1) And (intval($comType) == 3))
							Or (($xintPgKbn == 1) And (intval($comType) == 6))) {
								$xSql .= " UNION ";
								$xSql .= "SELECT Right('000000000' + Convert(Varchar, [M_投稿先].[企業CD]), 9) + '99999' AS ｺｰﾄﾞ";
								$xSql .= "     , [M_投稿先].[企業名称] + '(全営業所)' AS 名称";
								$xSql .= "     , [M_投稿先].[企業CD] AS ｿｰﾄ順1";
								$xSql .= "     , 1 AS ｿｰﾄ順2";
								$xSql .= "     , [M_投稿先].[企業CD]";
								$xSql .= "     , [M_投稿先].[企業名称]";
								$xSql .= "     , 99999 AS 店舗CD";
								$xSql .= "     , '' AS 店舗名称";
								$xSql .= "  FROM (";
								$xSql .= $this->commonGetSqlInlineTableRelationalClient($comType, $comCd, $brcCd, $xintPgKbn, $vintKigyoKbn, $i);
								$xSql .= "       ) AS [M_投稿先]";
								$xSql .= "  LEFT JOIN";
								$xSql .= "       [M_仕入先営業所]";
								$xSql .= "    ON [M_投稿先].[企業CD] = [M_仕入先営業所].[仕入先CD]";
								$xSql .= " WHERE [M_仕入先営業所].[仕入先CD] Is Not Null";
								$xSql .= " GROUP BY";
								$xSql .= "       [M_投稿先].[企業CD]";
								$xSql .= "     , [M_投稿先].[企業名称]";
					}

				} else {
					//それ以外の場合処理を抜ける
					return "";
				}
				break;
			Case 3:	//☆ 企業 ☆
				//企業を投稿先として利用可能な場合のみ返却する
				//　　⇒　掲示板に仕入先ログイン時
				//　　⇒　掲示板に企業本部ログイン時
				//　　⇒　社内情報交換に企業本部ログイン時
				//　　⇒　社内情報交換に企業店舗ログイン時
				If (   (($xintPgKbn == 1) And (intval($comType) == 2))
				Or (($xintPgKbn == 1) And (intval($comType) == 3))
				Or (($xintPgKbn == 2) And (intval($comType) == 3))
				Or (($xintPgKbn == 2) And (intval($comType) == 4))) {

					//SQL作成
					//ﾛｸﾞｲﾝ企業
					$xSql .= "SELECT Right('000000000' + Convert(Varchar, [M_投稿先].[企業CD]), 9) + Right('00000' + Convert(Varchar, [M_投稿先].[店舗CD]), 5) AS ｺｰﾄﾞ";
					$xSql .= "     , [M_投稿先].[店舗名称] AS 名称";
					$xSql .= "     , [M_投稿先].[企業CD] AS ｿｰﾄ順1";
					$xSql .= "     , 2 AS ｿｰﾄ順2";
					$xSql .= "     , [M_投稿先].[企業CD]";
					$xSql .= "     , [M_投稿先].[企業名称]";
					$xSql .= "     , [M_投稿先].[店舗CD]";
					$xSql .= "     , [M_投稿先].[店舗名称]";
					$xSql .= "  FROM (";
					$xSql .= $this->commonGetSqlInlineTableRelationalClient($comType, $comCd, $brcCd, $xintPgKbn, $vintKigyoKbn, $i);
					$xSql .= "       ) AS [M_投稿先]";
					$xSql .= " LEFT JOIN [M_店舗詳細] ";
					$xSql .= "   ON [M_投稿先].[企業CD] = [M_店舗詳細].[企業CD] ";
					$xSql .= "  AND [M_投稿先].[店舗CD] = [M_店舗詳細].[店舗CD] ";
					$xSql .= "  AND [M_投稿先].[企業区分] = 3 ";
					$xSql .= " LEFT JOIN [M_企業修正] ";
					$xSql .= "   ON [M_投稿先].[企業CD] = [M_企業修正].[企業CD] ";
					$xSql .= "  AND [M_投稿先].[企業区分] = 3 ";
					$xSql .= " WHERE :comCd{$i} = [M_投稿先].[企業CD] ";
					$xSql .= "   AND ( CASE WHEN [M_店舗詳細].[aspitデータ終了日付]<>'9999/99/99' ";
					$xSql .= "              THEN CONVERT(VARCHAR,DATEADD(MONTH,[M_企業修正].[終了店舗表示期間],[M_店舗詳細].[aspitデータ終了日付]),111) ";
					$xSql .= "              ELSE '9999/99/99' ";
					$xSql .= "         END ";
					$xSql .= "       ) >= '" . date("Y/m/d") . "'";
					//ﾛｸﾞｲﾝ企業以外(FC)
					$xSql .= "UNION SELECT Right('000000000' + Convert(Varchar, [M_投稿先].[企業CD]), 9) + Right('00000' + Convert(Varchar, [M_投稿先].[店舗CD]), 5) AS ｺｰﾄﾞ";
					$xSql .= "     , [M_投稿先].[店舗名称] + '(' + [M_投稿先].[企業名称] + ')' AS 名称";
					$xSql .= "     , [M_投稿先].[企業CD] AS ｿｰﾄ順1";
					$xSql .= "     , 2 AS ｿｰﾄ順2";
					$xSql .= "     , [M_投稿先].[企業CD]";
					$xSql .= "     , [M_投稿先].[企業名称]";
					$xSql .= "     , [M_投稿先].[店舗CD]";
					$xSql .= "     , [M_投稿先].[店舗名称]";
					$xSql .= "  FROM (";
					$xSql .= $this->commonGetSqlInlineTableRelationalClient($comType, $comCd, $brcCd, $xintPgKbn, $vintKigyoKbn, $i);
					$xSql .= "       ) AS [M_投稿先]";
					$xSql .= " LEFT JOIN [M_店舗詳細] ";
					$xSql .= "   ON [M_投稿先].[企業CD] = [M_店舗詳細].[企業CD] ";
					$xSql .= "  AND [M_投稿先].[店舗CD] = [M_店舗詳細].[店舗CD] ";
					$xSql .= "  AND [M_投稿先].[企業区分] = 3 ";
					$xSql .= " LEFT JOIN [M_企業修正] ";
					$xSql .= "   ON [M_投稿先].[企業CD] = [M_企業修正].[企業CD] ";
					$xSql .= "  AND [M_投稿先].[企業区分] = 3 ";
					$xSql .= " WHERE :comCd{$i} <> [M_投稿先].[企業CD] ";
					$xSql .= "   AND ( CASE WHEN [M_店舗詳細].[aspitデータ終了日付]<>'9999/99/99' ";
					$xSql .= "              THEN CONVERT(VARCHAR,DATEADD(MONTH,[M_企業修正].[終了店舗表示期間],[M_店舗詳細].[aspitデータ終了日付]),111) ";
					$xSql .= "              ELSE '9999/99/99' ";
					$xSql .= "         END ";
					$xSql .= "       ) >= '" . date("Y/m/d") . "'";
					If (   ($xintPgKbn == 1) And (intval($comType) == 2) AND (intval($brcCd) == 0) ) {
								$xSql .= " UNION ";
								$xSql .= "SELECT Right('000000000' + Convert(Varchar, [M_投稿先].[企業CD]), 9) + '99999' AS ｺｰﾄﾞ";
								$xSql .= "     , [M_投稿先].[企業名称] + '(全店舗)' AS 名称";
								$xSql .= "     , [M_投稿先].[企業CD] AS ｿｰﾄ順1";
								$xSql .= "     , 1 AS ｿｰﾄ順2";
								$xSql .= "     , [M_投稿先].[企業CD]";
								$xSql .= "     , [M_投稿先].[企業名称]";
								$xSql .= "     , 99999 AS 店舗CD";
								$xSql .= "     , '' AS 店舗名称";
								$xSql .= "  FROM (";
								$xSql .= $this->commonGetSqlInlineTableRelationalClient($comType, $comCd, $brcCd, $xintPgKbn, $vintKigyoKbn, $i);
								$xSql .= "       ) AS [M_投稿先]";
								$xSql .= "  LEFT JOIN";
								$xSql .= "       [M_店舗]";
								$xSql .= "    ON [M_投稿先].[企業CD] = [M_店舗].[企業CD]";
								$xSql .= " WHERE [M_店舗].[企業CD] Is Not Null";
								$xSql .= " GROUP BY";
								$xSql .= "       [M_投稿先].[企業CD]";
								$xSql .= "     , [M_投稿先].[企業名称]";
					}
				} else {
					//それ以外の場合処理を抜ける
					return "";
				}
				break;
			Case 6:	//☆ メーカ ☆
				//メーカーを投稿先として利用可能な場合のみ返却する
				//　　⇒　掲示板に仕入先ログイン時
				If (($xintPgKbn == 1) And (intval($comType) == 2)) {
					//SQL作成
					$xSql .= "SELECT Right('000000000' + Convert(Varchar, [M_投稿先].[企業CD]), 9) + '00000' AS ｺｰﾄﾞ";
					$xSql .= "     , [M_投稿先].[企業名称]    AS 名称";
					$xSql .= "     , [M_投稿先].[企業CD] AS ｿｰﾄ順1";
					$xSql .= "     , 1 AS ｿｰﾄ順2";
					$xSql .= "     , [M_投稿先].[企業CD]";
					$xSql .= "     , [M_投稿先].[企業名称]";
					$xSql .= "     , 0 AS 店舗CD";
					$xSql .= "     , '' AS 店舗名称";
					$xSql .= "  FROM (";
					$xSql .= $this->commonGetSqlInlineTableRelationalClient($comType, $comCd, $brcCd, $xintPgKbn, $vintKigyoKbn, $i);
					$xSql .= "       ) AS M_投稿先";
				} else {
					//それ以外の場合処理を抜ける
					return "";
				}
				break;
		}

		//『全て』フラグが立っている場合、投稿対象リストに全てを追加する
		If ($vblnFlgAll) {
			$xSql .= " UNION ";
			$xSql .= "SELECT '99999999999999' AS ｺｰﾄﾞ";
			$xSql .= "     , '全て' AS 名称";
			$xSql .= "     , 0 AS ｿｰﾄ順1";
			$xSql .= "     , 0 AS ｿｰﾄ順2";
			$xSql .= "     , 0 AS 企業CD";
			$xSql .= "     , '' AS 企業名称";
			$xSql .= "     , 0 AS 店舗CD";
			$xSql .= "     , '' AS 店舗名称";
		}
		//SQL文字列を返却
		return $xSql;

	}


	private function commonGetRelationalClientForSerch($data, $i){
		$userType = $this->getAspitSession()->logonUserType();

		$sqls = [];

		if($userType == UserType::SHIIRE || $userType == UserType::ASPIT) {
			//$xSql .= "    '☆ パラメータ.企業区分が仕入先もしくはASPIT管理者の場合";
			$xSql = '';
			if($data['chkMaker']){
			//$xSql .= "        '○ 投稿対象：メーカーにチェックがある場合";
				//$xSql .= "            'メーカー検索用SQL";
				$xSql .= "            SELECT 6                  AS 企業区分";
				$xSql .= "                 , M_ﾒｰｶｰ.ASPITﾒｰｶｰCD AS 企業CD";
				$xSql .= "                 , 0                  AS 店舗CD";
				$xSql .= "                 , M_ﾒｰｶｰ.ﾒｰｶｰ名称    AS 企業名称";
				$xSql .= "                 , ''                 AS 店舗名称";
				$xSql .= "              FROM M_ﾒｰｶｰ仕入先";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_ﾒｰｶｰ";
				$xSql .= "                ON M_ﾒｰｶｰ仕入先.ASPITﾒｰｶｰCD = M_ﾒｰｶｰ.ASPITﾒｰｶｰCD";
				if($userType != UserType::ASPIT){
					$xSql .= "             WHERE M_ﾒｰｶｰ仕入先.関連仕入先CD = :comCd{$i}";
				}
				$sqls[] = $xSql;
			}

			$xSql = '';
			if($data['chkGaishoku'] && ($data['brcCd'] == 0 || $userType == UserType::ASPIT)){
				//$xSql .= "        '○ 投稿対象：外食企業にチェックがある場合";
				//$xSql .= "            '営業所指定無しの場合";
				//$xSql .= "                '企業検索用サブSQL";
				$xSql .= "                SELECT 3               AS 企業区分";
				$xSql .= "                     , M_企業.企業CD   AS 企業CD";
				$xSql .= "                     , M_店舗.店舗CD   AS 店舗CD";
				$xSql .= "                     , M_企業.企業略称 AS 企業名称";
				$xSql .= "                     , M_店舗.店舗名称 AS 店舗名称";
				$xSql .= "                  FROM M_企業選択";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_企業仕入先";
				$xSql .= "                    ON M_企業選択.企業CD   = M_企業仕入先.企業CD";
				$xSql .= "                   AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_企業";
				$xSql .= "                    ON M_企業仕入先.企業CD = M_企業.企業CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_店舗";
				$xSql .= "                    ON M_企業.企業CD = M_店舗.企業CD";

				$xSql .= "                 WHERE ";
				if($userType != UserType::ASPIT){
					$xSql .= "                 M_企業選択.仕入先CD = :comCd{$i}  AND ";
				}
				$xSql .= "                  M_店舗.店舗区分 = 1";
				$xSql .= "                 UNION ";
				$xSql .= "                SELECT 3               AS 企業区分";
				$xSql .= "                     , M_企業.企業CD   AS 企業CD";
				$xSql .= "                     , M_店舗.店舗CD   AS 店舗CD";
				$xSql .= "                     , M_企業.企業略称 AS 企業名称";
				$xSql .= "                     , M_店舗.店舗名称 AS 店舗名称";
				$xSql .= "                  FROM M_企業選択";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_企業仕入先";
				$xSql .= "                    ON M_企業選択.企業CD   = M_企業仕入先.企業CD";
				$xSql .= "                   AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_店舗仕入先選択";
				$xSql .= "                    ON M_企業仕入先.企業CD   = M_店舗仕入先選択.企業CD";
				$xSql .= "                   AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_企業";
				$xSql .= "                    ON M_企業仕入先.企業CD = M_企業.企業CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_店舗";
				$xSql .= "                    ON M_企業.企業CD = M_店舗.企業CD";
				$xSql .= "                   AND M_店舗仕入先選択.店舗CD = M_店舗.店舗CD";

				$xSql .= "                 WHERE ";
				if($userType != UserType::ASPIT){
					$xSql .= "                 M_企業選択.仕入先CD = :comCd{$i}  AND ";
				}
				$xSql .= "                   M_店舗.店舗区分 <> 1";
				$sqls[] = $xSql;
			}

			$xSql = '';
			if($data['chkGaishoku'] && ($data['brcCd'] != 0 || $userType == UserType::ASPIT)){
				//$xSql .= "            '営業所指定有りの場合";
				//$xSql .= "                '企業検索用サブSQL";
				$xSql .= "                SELECT 3               AS 企業区分";
				$xSql .= "                     , M_企業.企業CD   AS 企業CD";
				$xSql .= "                     , M_店舗.店舗CD   AS 店舗CD";
				$xSql .= "                     , M_企業.企業略称 AS 企業名称";
				$xSql .= "                     , M_店舗.店舗名称 AS 店舗名称";
				$xSql .= "                  FROM M_企業選択";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_企業仕入先";
				$xSql .= "                    ON M_企業選択.企業CD   = M_企業仕入先.企業CD";
				$xSql .= "                   AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_仕入先営業所";
				$xSql .= "                    ON M_企業選択.仕入先CD = M_仕入先営業所.仕入先CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_仕入先営業所設定";
				$xSql .= "                    ON M_仕入先営業所.仕入先CD = M_仕入先営業所設定.仕入先CD";
				$xSql .= "                   AND M_仕入先営業所.営業所CD = M_仕入先営業所設定.営業所CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_店舗仕入先選択";
				$xSql .= "                    ON M_仕入先営業所設定.企業CD   = M_店舗仕入先選択.企業CD";
				$xSql .= "                   AND M_仕入先営業所設定.仕入先CD = M_店舗仕入先選択.仕入先CD";
				$xSql .= "                   AND M_仕入先営業所設定.店舗CD   = M_店舗仕入先選択.店舗CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_企業";
				$xSql .= "                    ON M_企業選択.企業CD = M_企業.企業CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_店舗";
				$xSql .= "                    ON M_企業.企業CD = M_店舗.企業CD";
				$xSql .= "                   AND M_仕入先営業所設定.店舗CD = M_店舗.店舗CD";

				if($userType != UserType::ASPIT){
					$xSql .= "               WHERE  M_企業選択.仕入先CD = :comCd{$i} ";
					$xSql .= "                   AND M_仕入先営業所設定.営業所CD = :brcCd{$i}";
				}
				$xSql .= "                 UNION ";
				$xSql .= "                SELECT 3               AS 企業区分";
				$xSql .= "                     , M_企業.企業CD   AS 企業CD";
				$xSql .= "                     , M_店舗.店舗CD   AS 店舗CD";
				$xSql .= "                     , M_企業.企業略称 AS 企業名称";
				$xSql .= "                     , M_店舗.店舗名称 AS 店舗名称";
				$xSql .= "                  FROM M_企業選択";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_企業仕入先";
				$xSql .= "                    ON M_企業選択.企業CD = M_企業仕入先.企業CD";
				$xSql .= "                   AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_企業";
				$xSql .= "                    ON M_企業仕入先.企業CD = M_企業.企業CD";
				$xSql .= "                 INNER JOIN";
				$xSql .= "                       M_店舗";
				$xSql .= "                    ON M_企業.企業CD = M_店舗.企業CD WHERE";

				if($userType != UserType::ASPIT){
					$xSql .= "                 M_企業選択.仕入先CD = :comCd{$i}  AND ";
				}
				$xSql .= "                   M_店舗.店舗区分 = 1";
				$sqls[] = $xSql;
			}
		}

		if($userType == UserType::HONBU || $userType == UserType::ASPIT || $userType == UserType::TENPO){
			//$xSql .= "    '☆ パラメータ.企業区分が企業(本部)もしくはASPIT管理者の場合";
			//$xSql .= "        '○ 投稿対象：FC企業にチェックがある場合";
			//$xSql .= "            '企業検索用サブSQL";

			$xSql = '';
			if($data['chkFc']){
				$xSql .= "            SELECT 3               AS 企業区分";
				$xSql .= "                 , M_企業.企業CD   AS 企業CD";
				$xSql .= "                 , M_店舗.店舗CD   AS 店舗CD";
				$xSql .= "                 , M_企業.企業略称 AS 企業名称";
				$xSql .= "                 , M_店舗.店舗名称 AS 店舗名称";
				$xSql .= "              FROM M_企業";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_店舗";
				$xSql .= "                ON M_企業.企業CD = M_店舗.企業CD";
				$xSql .= "             WHERE M_店舗.店舗区分 = 1";
				$xSql .= "               AND M_企業.企業CD IN (SELECT M_店舗.企業CD";
				$xSql .= "                                       FROM M_店舗";

				if($userType != UserType::ASPIT){
					$xSql .= "                                      WHERE M_店舗.FCｵｰﾅｰ企業CD = :comCd{$i}";
					$xSql .= "                                         OR M_店舗.FCｻﾞｰ企業CD = :comCd{$i}";
				}
				$xSql .= "                                      UNION ";
				$xSql .= "                                     SELECT M_店舗.FCｵｰﾅｰ企業CD";
				$xSql .= "                                       FROM M_店舗";

				if($userType != UserType::ASPIT){
					$xSql .= "                                      WHERE M_店舗.企業CD = :comCd{$i}";
				}
				$xSql .= "                                      UNION ";
				$xSql .= "                                     SELECT M_店舗.FCｻﾞｰ企業CD";
				$xSql .= "                                       FROM M_店舗";

				if($userType != UserType::ASPIT){
					$xSql .= "                                      WHERE M_店舗.企業CD = :comCd{$i}";
				}
				$xSql .= "                                    )";
				$sqls[] = $xSql;
			}

			$xSql = '';

			if($data['chkShiiresaki'] && ($userType == UserType::HONBU || $userType == UserType::ASPIT)){
				//$xSql .= "        '○ 投稿対象：仕入先にチェックがある場合";
				//$xSql .= "            '仕入先検索用サブSQL";
				$xSql .= "            SELECT 2                   AS 企業区分";
				$xSql .= "                 , M_仕入先.仕入先CD   AS 企業CD";
				$xSql .= "                 , 0                   AS 店舗CD";
				$xSql .= "                 , M_仕入先.仕入先略称 AS 企業名称";
				$xSql .= "                 , ''                  AS 店舗名称";
				$xSql .= "              FROM M_企業選択";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_企業仕入先";
				$xSql .= "                ON M_企業選択.企業CD   = M_企業仕入先.企業CD";
				$xSql .= "               AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先";
				$xSql .= "                ON M_企業仕入先.仕入先CD = M_仕入先.仕入先CD";

				if($userType != UserType::ASPIT){
					$xSql .= "             WHERE M_企業選択.企業CD = :comCd{$i}";
				}
				$xSql .= "             UNION ";
				$xSql .= "            SELECT 2                         AS 企業区分";
				$xSql .= "                 , M_仕入先.仕入先CD         AS 企業CD";
				$xSql .= "                 , M_仕入先営業所.営業所CD   AS 店舗CD";
				$xSql .= "                 , M_仕入先.仕入先略称       AS 企業名称";
				$xSql .= "                 , M_仕入先営業所.営業所名称 AS 店舗名称";
				$xSql .= "              FROM M_企業選択";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_企業仕入先";
				$xSql .= "                ON M_企業選択.企業CD   = M_企業仕入先.企業CD";
				$xSql .= "               AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先";
				$xSql .= "                ON M_企業仕入先.仕入先CD = M_仕入先.仕入先CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先営業所";
				$xSql .= "                ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD";

				if($userType != UserType::ASPIT){
					$xSql .= "             WHERE M_企業選択.企業CD = :comCd{$i}";
				}
				$sqls[] = $xSql;
			}

			//$xSql .= "    '☆ パラメータ.企業区分が企業(店舗)もしくはASPIT管理者の場合";
			//$xSql .= "        '○ 投稿対象：仕入先にチェックがある場合";
			//$xSql .= "            '仕入先検索用サブSQL";


			$xSql = '';
			if($data['chkShiiresaki'] &&  ($userType == UserType::ASPIT || $userType == UserType::TENPO)){
				$xSql .= "            SELECT 2                   AS 企業区分";
				$xSql .= "                 , M_仕入先.仕入先CD   AS 企業CD";
				$xSql .= "                 , 0                   AS 店舗CD";
				$xSql .= "                 , M_仕入先.仕入先略称 AS 企業名称";
				$xSql .= "                 , ''                  AS 店舗名称";
				$xSql .= "              FROM M_企業選択";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_企業仕入先";
				$xSql .= "                ON M_企業選択.企業CD   = M_企業仕入先.企業CD";
				$xSql .= "               AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_店舗仕入先選択";
				$xSql .= "                ON M_企業仕入先.企業CD   = M_店舗仕入先選択.企業CD";
				$xSql .= "               AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先";
				$xSql .= "                ON M_店舗仕入先選択.仕入先CD = M_仕入先.仕入先CD";
				$xSql .= "              LEFT JOIN";
				$xSql .= "                   M_仕入先営業所設定";
				$xSql .= "                ON M_店舗仕入先選択.企業CD   = M_仕入先営業所設定.企業CD";
				$xSql .= "               AND M_店舗仕入先選択.仕入先CD = M_仕入先営業所設定.仕入先CD";
				$xSql .= "               AND M_店舗仕入先選択.店舗CD   = M_仕入先営業所設定.店舗CD";
				if($userType != UserType::ASPIT){
					$xSql .= "             WHERE M_店舗仕入先選択.企業CD = :comCd{$i}";
					$xSql .= "               AND M_店舗仕入先選択.店舗CD = :brcCd{$i}";
				}
				$xSql .= "             UNION ";
				$xSql .= "            SELECT 2                         AS 企業区分";
				$xSql .= "                 , M_仕入先.仕入先CD         AS 企業CD";
				$xSql .= "                 , M_仕入先営業所.営業所CD   AS 店舗CD";
				$xSql .= "                 , M_仕入先.仕入先略称       AS 企業名称";
				$xSql .= "                 , M_仕入先営業所.営業所名称 AS 店舗名称";
				$xSql .= "              FROM M_企業選択";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_企業仕入先";
				$xSql .= "                ON M_企業選択.企業CD   = M_企業仕入先.企業CD";
				$xSql .= "               AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_店舗仕入先選択";
				$xSql .= "                ON M_企業仕入先.企業CD   = M_店舗仕入先選択.企業CD";
				$xSql .= "               AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先営業所設定";
				$xSql .= "                ON M_店舗仕入先選択.企業CD   = M_仕入先営業所設定.企業CD";
				$xSql .= "               AND M_店舗仕入先選択.仕入先CD = M_仕入先営業所設定.仕入先CD";
				$xSql .= "               AND M_店舗仕入先選択.店舗CD   = M_仕入先営業所設定.店舗CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先";
				$xSql .= "                ON M_仕入先営業所設定.仕入先CD = M_仕入先.仕入先CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先営業所";
				$xSql .= "                ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD";
				$xSql .= "               AND M_仕入先営業所設定.営業所CD = M_仕入先営業所.営業所CD";

				if($userType != UserType::ASPIT){
					$xSql .= "             WHERE M_店舗仕入先選択.企業CD = :comCd{$i}";
					$xSql .= "               AND M_店舗仕入先選択.店舗CD = :brcCd{$i}";
				}
				$sqls[] = $xSql;
			}
		}

		if($userType == UserType::MAKER || $userType == UserType::ASPIT){
			//$xSql .= "    '☆ パラメータ.企業区分がメーカーもしくはASPIT管理者の場合";
			//$xSql .= "        '○ 投稿対象：仕入先にチェックがある場合";

			$xSql = '';
			if($data['chkTorihikisaki']){
				//$xSql .= "            '仕入先検索用サブSQL";
				$xSql .= "            SELECT 2                   AS 企業区分";
				$xSql .= "                 , M_仕入先.仕入先CD   AS 企業CD";
				$xSql .= "                 , 0                   AS 店舗CD";
				$xSql .= "                 , M_仕入先.仕入先略称 AS 企業名称";
				$xSql .= "                 , ''                  AS 店舗名称";
				$xSql .= "              FROM M_ﾒｰｶｰ仕入先";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先";
				$xSql .= "                ON M_ﾒｰｶｰ仕入先.関連仕入先CD = M_仕入先.仕入先CD";
				if($userType != UserType::ASPIT){
					$xSql .= "             WHERE M_ﾒｰｶｰ仕入先.AspitﾒｰｶｰCD = :comCd{$i}";
				}
				$xSql .= "             UNION ";
				$xSql .= "            SELECT 2                         AS 企業区分";
				$xSql .= "                 , M_仕入先.仕入先CD         AS 企業CD";
				$xSql .= "                 , M_仕入先営業所.営業所CD   AS 店舗CD";
				$xSql .= "                 , M_仕入先.仕入先略称       AS 企業名称";
				$xSql .= "                 , M_仕入先営業所.営業所名称 AS 店舗名称";
				$xSql .= "              FROM M_ﾒｰｶｰ仕入先";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先営業所";
				$xSql .= "                ON M_ﾒｰｶｰ仕入先.関連仕入先CD = M_仕入先営業所.仕入先CD";
				$xSql .= "             INNER JOIN";
				$xSql .= "                   M_仕入先";
				$xSql .= "                ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD";
				if($userType != UserType::ASPIT){
					$xSql .= "             WHERE M_ﾒｰｶｰ仕入先.AspitﾒｰｶｰCD = :comCd{$i}";
				}
				$sqls[] = $xSql;
			}

			$xSql = '';
		}
		return implode(' UNION ', $sqls);
	}

	/**
	 * 関連取引先一覧のテーブル作成用SQL文字列を返却する
	 * @param $vstrKigyoKbn
	 * @param $vstrKigyoCd
	 * @param $vstrTenpoCd
	 * @param $vintGetPgKbn
	 * @param $vintGetKigyoKbn
	 * @return string
	 * @throws AspitException DBエラー発生時
	 */
	private function commonGetSqlInlineTableRelationalClient($vstrKigyoKbn, $vstrKigyoCd, $vstrTenpoCd, $vintGetPgKbn, $vintGetKigyoKbn, $i, $torihiki = false): string {

		//初期化
		$xSql       = "";
		$xSqlKigyo  = "";
		$xSqlShiire = "";
		$xSqlMaker  = "";

		//◆ 関連取引先取得 ◆
		if (($vintGetPgKbn == 0) Or ($vintGetPgKbn == 1)) {
			switch (intval($vstrKigyoKbn)) {
				Case UserType::SHIIRE:	//☆ 仕入先の場合
					//○ メーカー
					$xSqlMaker .= "SELECT 6                  AS 企業区分";
					$xSqlMaker .= "     , [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] AS 企業CD";
					$xSqlMaker .= "     , 0                  AS 店舗CD";
					$xSqlMaker .= "     , [M_ﾒｰｶｰ].[ﾒｰｶｰ名称]    AS 企業名称";
					$xSqlMaker .= "     , ''                 AS 店舗名称";
					$xSqlMaker .= "     , [M_ﾒｰｶｰ].[ﾒｰｶｰｶﾅ名称]  AS 企業カナ名称";
					$xSqlMaker .= "     , ''                 AS 店舗カナ名称";
					$xSqlMaker .= "  FROM [M_ﾒｰｶｰ仕入先]";
					$xSqlMaker .= " INNER JOIN";
					$xSqlMaker .= "       [M_ﾒｰｶｰ]";
					$xSqlMaker .= "    ON [M_ﾒｰｶｰ仕入先].[ASPITﾒｰｶｰCD] = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]";
					$xSqlMaker .= " WHERE [M_ﾒｰｶｰ仕入先].[関連仕入先CD] = :comCd{$i}";
					//○ 企業
					if ($vstrTenpoCd == "0") {
						//営業所指定無しの場合
						$xSqlKigyo .= "SELECT 3               AS 企業区分";
						$xSqlKigyo .= "     , [M_企業].[企業CD]   AS 企業CD";
						$xSqlKigyo .= "     , [M_店舗].[店舗CD]   AS 店舗CD";
						$xSqlKigyo .= "     , [M_企業].[企業略称] AS 企業名称";
						$xSqlKigyo .= "     , [M_店舗].[店舗名称] AS 店舗名称";
						$xSqlKigyo .= "     , [M_企業].[企業ｶﾅ名称] AS 企業カナ名称";
						$xSqlKigyo .= "     , [M_店舗].[店舗ｶﾅ名称] AS 店舗カナ名称";
						$xSqlKigyo .= "  FROM [M_企業選択]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_企業仕入先]";
						$xSqlKigyo .= "    ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]";
						$xSqlKigyo .= "   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_企業]";
						$xSqlKigyo .= "    ON [M_企業仕入先].[企業CD] = [M_企業].[企業CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_店舗]";
						$xSqlKigyo .= "    ON [M_企業].[企業CD] = [M_店舗].[企業CD]";
						$xSqlKigyo .= " WHERE [M_企業選択].[仕入先CD] = :comCd{$i}";
						$xSqlKigyo .= "   AND [M_店舗].[店舗区分] = 1";
						$xSqlKigyo .= " UNION ";
						$xSqlKigyo .= "SELECT 3               AS 企業区分";
						$xSqlKigyo .= "     , [M_企業].[企業CD]   AS 企業CD";
						$xSqlKigyo .= "     , [M_店舗].[店舗CD]   AS 店舗CD";
						$xSqlKigyo .= "     , [M_企業].[企業略称] AS 企業名称";
						$xSqlKigyo .= "     , [M_店舗].[店舗名称] AS 店舗名称";
						$xSqlKigyo .= "     , [M_企業].[企業ｶﾅ名称] AS 企業カナ名称";
						$xSqlKigyo .= "     , [M_店舗].[店舗ｶﾅ名称] AS 店舗カナ名称";
						$xSqlKigyo .= "  FROM [M_企業選択]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_企業仕入先]";
						$xSqlKigyo .= "    ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]";
						$xSqlKigyo .= "   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_店舗仕入先選択]";
						$xSqlKigyo .= "    ON [M_企業仕入先].[企業CD]   = [M_店舗仕入先選択].[企業CD]";
						$xSqlKigyo .= "   AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_企業]";
						$xSqlKigyo .= "    ON [M_企業仕入先].[企業CD] = [M_企業].[企業CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_店舗]";
						$xSqlKigyo .= "    ON [M_企業].[企業CD] = [M_店舗].[企業CD]";
						$xSqlKigyo .= "   AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]";
						$xSqlKigyo .= " WHERE [M_企業選択].[仕入先CD] = :comCd{$i}";
						$xSqlKigyo .= "   AND [M_店舗].[店舗区分] <> 1";

					} else {
						//営業所指定有りの場合
						$xSqlKigyo .= "SELECT 3               AS 企業区分";
						$xSqlKigyo .= "     , [M_企業].[企業CD]   AS 企業CD";
						$xSqlKigyo .= "     , [M_店舗].[店舗CD]   AS 店舗CD";
						$xSqlKigyo .= "     , [M_企業].[企業略称] AS 企業名称";
						$xSqlKigyo .= "     , [M_店舗].[店舗名称] AS 店舗名称";
						$xSqlKigyo .= "     , [M_企業].[企業ｶﾅ名称] AS 企業カナ名称";
						$xSqlKigyo .= "     , [M_店舗].[店舗ｶﾅ名称] AS 店舗カナ名称";
						$xSqlKigyo .= "  FROM [M_企業選択]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_企業仕入先]";
						$xSqlKigyo .= "    ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]";
						$xSqlKigyo .= "   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_仕入先営業所]";
						$xSqlKigyo .= "    ON [M_企業選択].[仕入先CD] = [M_仕入先営業所].[仕入先CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_仕入先営業所設定]";
						$xSqlKigyo .= "    ON [M_仕入先営業所].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]";
						$xSqlKigyo .= "   AND [M_仕入先営業所].[営業所CD] = [M_仕入先営業所設定].[営業所CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_店舗仕入先選択]";
						$xSqlKigyo .= "    ON [M_仕入先営業所設定].[企業CD]   = [M_店舗仕入先選択].[企業CD]";
						$xSqlKigyo .= "   AND [M_仕入先営業所設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
						$xSqlKigyo .= "   AND [M_仕入先営業所設定].[店舗CD]   = [M_店舗仕入先選択].[店舗CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_企業]";
						$xSqlKigyo .= "    ON [M_企業選択].[企業CD] = [M_企業].[企業CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_店舗]";
						$xSqlKigyo .= "    ON [M_企業].[企業CD] = [M_店舗].[企業CD]";
						$xSqlKigyo .= "   AND [M_仕入先営業所設定].[店舗CD] = [M_店舗].[店舗CD]";
						$xSqlKigyo .= " WHERE [M_企業選択].[仕入先CD] = :comCd{$i}";
						$xSqlKigyo .= "   AND [M_仕入先営業所設定].[営業所CD] = :brcCd{$i}";
						$xSqlKigyo .= " UNION ";
						$xSqlKigyo .= "SELECT 3               AS 企業区分";
						$xSqlKigyo .= "     , [M_企業].[企業CD]   AS 企業CD";
						$xSqlKigyo .= "     , [M_店舗].[店舗CD]   AS 店舗CD";
						$xSqlKigyo .= "     , [M_企業].[企業略称] AS 企業名称";
						$xSqlKigyo .= "     , [M_店舗].[店舗名称] AS 店舗名称";
						$xSqlKigyo .= "     , [M_企業].[企業ｶﾅ名称] AS 企業カナ名称";
						$xSqlKigyo .= "     , [M_店舗].[店舗ｶﾅ名称] AS 店舗カナ名称";
						$xSqlKigyo .= "  FROM [M_企業選択]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_企業仕入先]";
						$xSqlKigyo .= "    ON [M_企業選択].[企業CD] = [M_企業仕入先].[企業CD]";
						$xSqlKigyo .= "   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_企業]";
						$xSqlKigyo .= "    ON [M_企業仕入先].[企業CD] = [M_企業].[企業CD]";
						$xSqlKigyo .= " INNER JOIN";
						$xSqlKigyo .= "       [M_店舗]";
						$xSqlKigyo .= "    ON [M_企業].[企業CD] = [M_店舗].[企業CD]";
						$xSqlKigyo .= " WHERE [M_企業選択].[仕入先CD] = :comCd{$i}";
						$xSqlKigyo .= "   AND [M_店舗].[店舗区分] = 1";

					}
					break;
				Case UserType::HONBU:	//☆ 企業(本部)の場合
					//○ 企業
					$xSqlKigyo .= "SELECT 3               AS 企業区分";
					$xSqlKigyo .= "     , [M_企業].[企業CD]   AS 企業CD";
					$xSqlKigyo .= "     , [M_店舗].[店舗CD]   AS 店舗CD";
					$xSqlKigyo .= "     , [M_企業].[企業略称] AS 企業名称";
					$xSqlKigyo .= "     , [M_店舗].[店舗名称] AS 店舗名称";
					$xSqlKigyo .= "     , [M_企業].[企業ｶﾅ名称] AS 企業カナ名称";
					$xSqlKigyo .= "     , [M_店舗].[店舗ｶﾅ名称] AS 店舗カナ名称";
					$xSqlKigyo .= "  FROM [M_企業]";
					$xSqlKigyo .= " INNER JOIN";
					$xSqlKigyo .= "       [M_店舗]";
					$xSqlKigyo .= "    ON [M_企業].[企業CD] = [M_店舗].[企業CD]";
					$xSqlKigyo .= " WHERE [M_店舗].[店舗区分] = 1";
					$xSqlKigyo .= "   AND [M_企業].[企業CD] IN (SELECT [M_店舗].[企業CD]";
					$xSqlKigyo .= "                           FROM M_店舗";
					$xSqlKigyo .= "                          WHERE [M_店舗].[FCｵｰﾅｰ企業CD] = :comCd{$i}";
					$xSqlKigyo .= "                             OR [M_店舗].[FCｻﾞｰ企業CD] = :comCd{$i}";
					$xSqlKigyo .= "                          UNION ";
					$xSqlKigyo .= "                         SELECT [M_店舗].[FCｵｰﾅｰ企業CD]";
					$xSqlKigyo .= "                           FROM M_店舗";
					$xSqlKigyo .= "                          WHERE [M_店舗].[企業CD] = :comCd{$i}";
					$xSqlKigyo .= "                          UNION ";
					$xSqlKigyo .= "                         SELECT [M_店舗].[FCｻﾞｰ企業CD]";
					$xSqlKigyo .= "                           FROM M_店舗";
					$xSqlKigyo .= "                          WHERE [M_店舗].[企業CD] = :comCd{$i}";
					$xSqlKigyo .= "                        )";
					//○ 仕入先
					$xSqlShiire .= "SELECT 2                   AS 企業区分";
					$xSqlShiire .= "     , [M_仕入先].[仕入先CD]   AS 企業CD";
					$xSqlShiire .= "     , 0                   AS 店舗CD";
					$xSqlShiire .= "     , [M_仕入先].[仕入先略称] AS 企業名称";
					$xSqlShiire .= "     , ''                  AS 店舗名称";
					$xSqlShiire .= "     , [M_仕入先].[仕入先ｶﾅ名称] AS 企業カナ名称";
					$xSqlShiire .= "     , ''                        AS 店舗カナ名称";
					$xSqlShiire .= "  FROM [M_企業選択]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_企業仕入先]";
					$xSqlShiire .= "    ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]";
					$xSqlShiire .= "   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先]";
					$xSqlShiire .= "    ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]";
					$xSqlShiire .= " WHERE [M_企業選択].[企業CD] = :comCd{$i}";
					$xSqlShiire .= " UNION ";
					$xSqlShiire .= "SELECT 2                         AS 企業区分";
					$xSqlShiire .= "     , [M_仕入先].[仕入先CD]         AS 企業CD";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所CD]   AS 店舗CD";
					$xSqlShiire .= "     , [M_仕入先].[仕入先略称]       AS 企業名称";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所名称] AS 店舗名称";
					$xSqlShiire .= "     , [M_仕入先].[仕入先ｶﾅ名称] AS 企業カナ名称";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所ｶﾅ名称] AS 店舗カナ名称";
					$xSqlShiire .= "  FROM [M_企業選択]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_企業仕入先]";
					$xSqlShiire .= "    ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]";
					$xSqlShiire .= "   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先]";
					$xSqlShiire .= "    ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先営業所]";
					$xSqlShiire .= "    ON [M_仕入先].[仕入先CD] = [M_仕入先営業所].[仕入先CD]";
					if ($torihiki == true){
						$xSqlShiire .= " INNER JOIN";
						$xSqlShiire .= "       [M_店舗仕入先選択]";
						$xSqlShiire .= "    ON [M_企業仕入先].[企業CD]   = [M_店舗仕入先選択].[企業CD]";
						$xSqlShiire .= "   AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
						$xSqlShiire .= " INNER JOIN";
						$xSqlShiire .= "       [M_仕入先営業所設定]";
						$xSqlShiire .= "    ON [M_店舗仕入先選択].[企業CD]   = [M_仕入先営業所設定].[企業CD]";
						$xSqlShiire .= "   AND [M_店舗仕入先選択].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]";
						$xSqlShiire .= "   AND [M_店舗仕入先選択].[店舗CD]   = [M_仕入先営業所設定].[店舗CD]";
						$xSqlShiire .= "   AND [M_仕入先営業所].[仕入先CD]   = [M_仕入先営業所設定].[仕入先CD]";
						$xSqlShiire .= "   AND [M_仕入先営業所].[営業所CD]   = [M_仕入先営業所設定].[営業所CD]";
					}
					$xSqlShiire .= " WHERE [M_企業選択].[企業CD] = :comCd{$i}";
					break;
				Case UserType::TENPO:	//☆ 企業(店舗)の場合
					//○ 仕入先
					$xSqlShiire .= "SELECT 2                   AS 企業区分";
					$xSqlShiire .= "     , [M_仕入先].[仕入先CD]   AS 企業CD";
					$xSqlShiire .= "     , 0                   AS 店舗CD";
					$xSqlShiire .= "     , [M_仕入先].[仕入先略称] AS 企業名称";
					$xSqlShiire .= "     , ''                  AS 店舗名称";
					$xSqlShiire .= "     , [M_仕入先].[仕入先ｶﾅ名称] AS 企業カナ名称";
					$xSqlShiire .= "     , ''                        AS 店舗カナ名称";
					$xSqlShiire .= "  FROM [M_企業選択]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_企業仕入先]";
					$xSqlShiire .= "    ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]";
					$xSqlShiire .= "   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_店舗仕入先選択]";
					$xSqlShiire .= "    ON [M_企業仕入先].[企業CD]   = [M_店舗仕入先選択].[企業CD]";
					$xSqlShiire .= "   AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先]";
					$xSqlShiire .= "    ON [M_店舗仕入先選択].[仕入先CD] = [M_仕入先].[仕入先CD]";
					$xSqlShiire .= "  LEFT JOIN";
					$xSqlShiire .= "       [M_仕入先営業所設定]";
					$xSqlShiire .= "    ON [M_店舗仕入先選択].[企業CD]   = [M_仕入先営業所設定].[企業CD]";
					$xSqlShiire .= "   AND [M_店舗仕入先選択].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]";
					$xSqlShiire .= "   AND [M_店舗仕入先選択].[店舗CD]   = [M_仕入先営業所設定].[店舗CD]";
					$xSqlShiire .= " WHERE [M_店舗仕入先選択].[企業CD] = :comCd{$i}";
					$xSqlShiire .= "   AND [M_店舗仕入先選択].[店舗CD] = :brcCd{$i}";
					$xSqlShiire .= " UNION ";
					$xSqlShiire .= "SELECT 2                         AS 企業区分";
					$xSqlShiire .= "     , [M_仕入先].[仕入先CD]         AS 企業CD";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所CD]   AS 店舗CD";
					$xSqlShiire .= "     , [M_仕入先].[仕入先略称]       AS 企業名称";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所名称] AS 店舗名称";
					$xSqlShiire .= "     , [M_仕入先].[仕入先ｶﾅ名称] AS 企業カナ名称";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所ｶﾅ名称] AS 店舗カナ名称";
					$xSqlShiire .= "  FROM [M_企業選択]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_企業仕入先]";
					$xSqlShiire .= "    ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]";
					$xSqlShiire .= "   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       M_店舗仕入先選択";
					$xSqlShiire .= "    ON [M_企業仕入先].[企業CD]   = [M_店舗仕入先選択].[企業CD]";
					$xSqlShiire .= "   AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先営業所設定]";
					$xSqlShiire .= "    ON [M_店舗仕入先選択].[企業CD]   = [M_仕入先営業所設定].[企業CD]";
					$xSqlShiire .= "   AND [M_店舗仕入先選択].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]";
					$xSqlShiire .= "   AND [M_店舗仕入先選択].[店舗CD]   = [M_仕入先営業所設定].[店舗CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先]";
					$xSqlShiire .= "    ON [M_仕入先営業所設定].[仕入先CD] = [M_仕入先].[仕入先CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先営業所]";
					$xSqlShiire .= "    ON [M_仕入先].[仕入先CD] = [M_仕入先営業所].[仕入先CD]";
					$xSqlShiire .= "   AND [M_仕入先営業所設定].[営業所CD] = [M_仕入先営業所].[営業所CD]";
					$xSqlShiire .= " WHERE [M_店舗仕入先選択].[企業CD] = :comCd{$i}";
					$xSqlShiire .= "   AND [M_店舗仕入先選択].[店舗CD] = :brcCd{$i}";
					break;
				Case UserType::MAKER:	//☆ メーカーの場合
					//○ 仕入先
					$xSqlShiire .= "SELECT 2                   AS 企業区分";
					$xSqlShiire .= "     , [M_仕入先].[仕入先CD]   AS 企業CD";
					$xSqlShiire .= "     , 0                   AS 店舗CD";
					$xSqlShiire .= "     , [M_仕入先].[仕入先略称] AS 企業名称";
					$xSqlShiire .= "     , ''                  AS 店舗名称";
					$xSqlShiire .= "     , [M_仕入先].[仕入先ｶﾅ名称] AS 企業カナ名称";
					$xSqlShiire .= "     , ''                        AS 店舗カナ名称";
					$xSqlShiire .= "  FROM [M_ﾒｰｶｰ仕入先]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先]";
					$xSqlShiire .= "    ON [M_ﾒｰｶｰ仕入先].[関連仕入先CD] = [M_仕入先].[仕入先CD]";
					$xSqlShiire .= " WHERE [M_ﾒｰｶｰ仕入先].[AspitﾒｰｶｰCD] = :comCd{$i}";
					$xSqlShiire .= " UNION ";
					$xSqlShiire .= "SELECT 2                         AS 企業区分";
					$xSqlShiire .= "     , [M_仕入先].[仕入先CD]         AS 企業CD";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所CD]   AS 店舗CD";
					$xSqlShiire .= "     , [M_仕入先].[仕入先略称]       AS 企業名称";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所名称] AS 店舗名称";
					$xSqlShiire .= "     , [M_仕入先].[仕入先ｶﾅ名称] AS 企業カナ名称";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所ｶﾅ名称] AS 店舗カナ名称";
					$xSqlShiire .= "  FROM [M_ﾒｰｶｰ仕入先]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先営業所]";
					$xSqlShiire .= "    ON [M_ﾒｰｶｰ仕入先].[関連仕入先CD] = [M_仕入先営業所].[仕入先CD]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先]";
					$xSqlShiire .= "    ON [M_仕入先営業所].[仕入先CD] = [M_仕入先].[仕入先CD]";
					$xSqlShiire .= " WHERE [M_ﾒｰｶｰ仕入先].[AspitﾒｰｶｰCD] = :comCd{$i}";
					break;
			}
		}

		//◆ 自企業関連取得 ◆
		if (($vintGetPgKbn == 0) Or ($vintGetPgKbn == 2)) {
			switch (intval($vstrKigyoKbn)) {
				Case UserType::SHIIRE:	//☆ 仕入先の場合
					if ($xSqlShiire <> "") {
						$xSqlShiire .= " UNION ";
					}
					if ($vstrTenpoCd <> 0) {
						$xSqlShiire .= "SELECT 2                   AS 企業区分";
						$xSqlShiire .= "     , [M_仕入先].[仕入先CD]   AS 企業CD";
						$xSqlShiire .= "     , 0                   AS 店舗CD";
						$xSqlShiire .= "     , [M_仕入先].[仕入先略称] AS 企業名称";
						$xSqlShiire .= "     , ''                  AS 店舗名称";
						$xSqlShiire .= "     , [M_仕入先].[仕入先ｶﾅ名称] AS 企業カナ名称";
						$xSqlShiire .= "     , ''                        AS 店舗カナ名称";
						$xSqlShiire .= "  FROM [M_仕入先]";
						$xSqlShiire .= " WHERE [M_仕入先].[仕入先CD] = :comCd{$i}";
						$xSqlShiire .= " UNION ";
					}
					$xSqlShiire .= "SELECT 2                         AS 企業区分";
					$xSqlShiire .= "     , [M_仕入先].[仕入先CD]         AS 企業CD";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所CD]   AS 店舗CD";
					$xSqlShiire .= "     , [M_仕入先].[仕入先略称]       AS 企業名称";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所名称] AS 店舗名称";
					$xSqlShiire .= "     , [M_仕入先].[仕入先ｶﾅ名称] AS 企業カナ名称";
					$xSqlShiire .= "     , [M_仕入先営業所].[営業所ｶﾅ名称] AS 店舗カナ名称";
					$xSqlShiire .= "  FROM [M_仕入先営業所]";
					$xSqlShiire .= " INNER JOIN";
					$xSqlShiire .= "       [M_仕入先]";
					$xSqlShiire .= "    ON [M_仕入先営業所].[仕入先CD] = [M_仕入先].[仕入先CD]";
					$xSqlShiire .= " WHERE [M_仕入先].[仕入先CD] = :comCd{$i}";
					if ($vintGetPgKbn <> 0) {
						$xSqlShiire .= "   AND [M_仕入先営業所].[営業所CD] <> :brcCd{$i}";
					}
					break;
				Case UserType::HONBU:	//☆ 企業(本部)の場合
					if ($xSqlKigyo <> "") {
						$xSqlKigyo .= " UNION ";
					}
					$xSqlKigyo .= "SELECT 3               AS 企業区分";
					$xSqlKigyo .= "     , [M_企業].[企業CD]   AS 企業CD";
					$xSqlKigyo .= "     , [M_店舗].[店舗CD]   AS 店舗CD";
					$xSqlKigyo .= "     , [M_企業].[企業略称] AS 企業名称";
					$xSqlKigyo .= "     , [M_店舗].[店舗名称] AS 店舗名称";
					$xSqlKigyo .= "     , [M_企業].[企業ｶﾅ名称] AS 企業カナ名称";
					$xSqlKigyo .= "     , [M_店舗].[店舗ｶﾅ名称] AS 店舗カナ名称";
					$xSqlKigyo .= "  FROM [M_企業]";
					$xSqlKigyo .= " INNER JOIN";
					$xSqlKigyo .= "       [M_店舗]";
					$xSqlKigyo .= "    ON [M_企業].[企業CD] = [M_店舗].[企業CD]";
					$xSqlKigyo .= " WHERE (    [M_店舗].[企業CD] =  :comCd{$i}";
					if ($vintGetPgKbn <> 0) {
						$xSqlKigyo .= "        AND [M_店舗].[店舗CD] <> :brcCd{$i}";
					}
					$xSqlKigyo .= "       )";
					$xSqlKigyo .= "    OR (    [M_店舗].[店舗区分] <> 1";
					$xSqlKigyo .= "        AND (   [M_店舗].[FCｵｰﾅｰ企業CD] = :comCd{$i}";
					$xSqlKigyo .= "             OR [M_店舗].[FCｻﾞｰ企業CD]  = :comCd{$i}";
					$xSqlKigyo .= "            )";
					$xSqlKigyo .= "       )";
					break;
				Case UserType::TENPO:	//☆ 企業(店舗)の場合
					if ($xSqlKigyo <> "") {
						$xSqlKigyo .= " UNION ";
					}
					$xSqlKigyo .= "SELECT 3               AS 企業区分";
					$xSqlKigyo .= "     , [M_企業].[企業CD]   AS 企業CD";
					$xSqlKigyo .= "     , [M_店舗].[店舗CD]   AS 店舗CD";
					$xSqlKigyo .= "     , [M_企業].[企業略称] AS 企業名称";
					$xSqlKigyo .= "     , [M_店舗].[店舗名称] AS 店舗名称";
					$xSqlKigyo .= "     , [M_企業].[企業ｶﾅ名称] AS 企業カナ名称";
					$xSqlKigyo .= "     , [M_店舗].[店舗ｶﾅ名称] AS 店舗カナ名称";
					$xSqlKigyo .= "  FROM [M_企業]";
					$xSqlKigyo .= " INNER JOIN";
					$xSqlKigyo .= "       [M_店舗]";
					$xSqlKigyo .= "    ON [M_企業].[企業CD] = [M_店舗].[企業CD]";
					$xSqlKigyo .= " WHERE (    [M_店舗].[企業CD] =  :comCd{$i}";
					if ($vintGetPgKbn <> 0) {
						$xSqlKigyo .= "        AND [M_店舗].[店舗CD] <> :brcCd{$i}";
					}
					$xSqlKigyo .= "       )";
					$xSqlKigyo .= "    OR (    [M_店舗].[店舗区分] = 1";
					$xSqlKigyo .= "        AND (   [M_店舗].[企業CD] IN (SELECT DISTINCT [M_店舗].[FCｻﾞｰ企業CD]";
					$xSqlKigyo .= "                                    FROM M_店舗";
					$xSqlKigyo .= "                                   WHERE [M_店舗].[企業CD] = :comCd{$i}";
					$xSqlKigyo .= "                                     AND [M_店舗].[店舗CD] = :brcCd{$i}";
					$xSqlKigyo .= "                                 )";
					$xSqlKigyo .= "             OR [M_店舗].[企業CD] IN (SELECT DISTINCT [M_店舗].[FCｵｰﾅｰ企業CD]";
					$xSqlKigyo .= "                                    FROM M_店舗";
					$xSqlKigyo .= "                                   WHERE [M_店舗].[企業CD] = :comCd{$i}";
					$xSqlKigyo .= "                                     AND [M_店舗].[店舗CD] = :brcCd{$i}";
					$xSqlKigyo .= "                                 )";
					$xSqlKigyo .= "            )";
					$xSqlKigyo .= "       )";
					break;
			}
		}

		//◆ 出力対象企業区分に応じて出力SQLを作成 ◆
		switch ($vintGetKigyoKbn) {
			Case 2:
				$xSql = $xSqlShiire;
				break;
			Case 3:
				$xSql = $xSqlKigyo;
				break;
			Case 6:
				$xSql = $xSqlMaker;
				break;
			default:
				$xSql = $xSqlKigyo;
				if ($xSqlShiire <> "") {
					if ($xSql <> "") {
						$xSql .= " UNION ";
					}
					$xSql .= $xSqlShiire;
				}
				if ($xSqlMaker <> "") {
					if ($xSql <> "") {
						$xSql .= " UNION ";
					}
					$xSql .= $xSqlMaker;
				}
				break;
		}

		//SQL文字列を返却
		return $xSql;
	}

	/**
	 * 添付ファイル存在チェック
	 * @param $apstrtSessionId
	 * @param $apstrSysDate
	 * @return bool
	 * @throws AspitException DBエラー発生時
	 */
	public function afIsExistsTempFile($apstrtSessionId, $apstrSysDate): bool {

		//SQL文作成
		$xSql = "";
		$xSql .= "SELECT [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ﾌｧｲﾙ名]";
		$xSql .= "  FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]";
		$xSql .= " WHERE [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[SESSIONID] = :apstrtSessionId";
		$xSql .= "   AND [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[作成日時]  = :apstrSysDate";

		//SQL実行
		//プリペアドステートメント
		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('apstrtSessionId', $apstrtSessionId);
		$stmt->bindStrValue('apstrSysDate', $apstrSysDate);

		$bRet = $stmt->selectExistData();
		$stmt = null;

		return $bRet;
	}

	/**
	 * 掲示板新規を登録する
	 *
	 * @param array $data リクエストデータの配列
	 * @param bool $isUpdate 更新処理の場合True
	 * @return array [復活した回答が存在する場合true, 投稿番号]
	 */
	public function kakuninTouroku(array $data, bool $isUpdate) : array{
		$isHukkatu = false;

		$session = $this->getAspitSession ();
		$data ['userType'] = $session->logonUserType ();
		$data ['kubun'] = $data ['userType'] == 4 ? '3' : $data ['userType'];
		$data ['brcCd'] = $session->logonBrcCode ();
		$data ['comCd'] = $session->logonComCode ();
		$data ['comName'] = $session->logonComName ();
		$data ['brcName'] = $session->logonBrcName ();
		$data ['nowDate'] = date ( 'Y/m/d H:i:s' );
		$data ['logonId'] = $session->logonUserId();

		if ($data ['hidLimitYear']) {
			$limitDate = new \DateTime($data ['hidLimitYear'].'/'.$data['hidLimitMonth'].'/'.$data['hidLimitDay']);
			$data ['limitDate'] = $limitDate->format('Y/m/d');
		}

		$fromDate = new \DateTime($data ['hidFromYear'].'/'.$data['hidFromMonth'].'/'.$data['hidFromDay']);
		$data ['fromDate'] = $fromDate->format('Y/m/d');
		$toDate = (new \DateTime($data ['hidToYear'].'/'.$data['hidToMonth'].'/'.$data['hidToDay']));
		$data ['toDate'] = $toDate->format('Y/m/d');


		$this->kakuninInsertFile($data, 0);

		if(!$isUpdate){
			$this->kakuninToukouSinki($data);
		}else{
			$this->kakuninToukouSyuusei($data);
		}
		$this->insertToukousaki($data, $isUpdate);
		if($isUpdate){
			$isHukkatu = $this->kakuninKaitouHukkatu($data);
		}
		$this->kakuninDeleteToukousakiTyohuku($data);
		$this->kakuninUpdOrInsertBbsStatus($data, $isUpdate);
		return [$isHukkatu, $data['hidToukouCd']];
	}

	private function kakuninDeleteToukousakiTyohuku($data){
		$i = new CountUpIdx();

		$sql = <<< SQL
			DELETE
			  FROM PO_掲示板投稿先_社外
			  FROM PO_掲示板投稿先_社外
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿先企業CD = 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL企業
			    ON PO_掲示板投稿先_社外.投稿番号       = TBL_ALL企業.投稿番号
			   AND PO_掲示板投稿先_社外.投稿先企業区分 = TBL_ALL企業.投稿先企業区分
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿先企業CD <> 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL店舗
			    ON PO_掲示板投稿先_社外.投稿番号       = TBL_ALL店舗.投稿番号
			   AND PO_掲示板投稿先_社外.投稿先企業区分 = TBL_ALL店舗.投稿先企業区分
			   AND PO_掲示板投稿先_社外.投稿先企業CD   = TBL_ALL店舗.投稿先企業CD
			 WHERE PO_掲示板投稿先_社外.投稿番号 = :hidToukouCd{$i}
			   AND (   (    TBL_ALL企業.投稿番号 Is Not Null
			            AND PO_掲示板投稿先_社外.投稿先企業CD <> 999999999
			           )
			        OR (    TBL_ALL店舗.投稿番号 Is Not Null
			            AND PO_掲示板投稿先_社外.投稿先企業CD <> 999999999
			            AND PO_掲示板投稿先_社外.投稿先店舗CD <> 99999
			           )
			       )
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}
	/**
	 * 掲示板の最新番号を返す
	 * @return 最新の投稿番号
	 */
	public function kakuninGetToukouNo() : string{
		$contentsID = "SGK";
		$toukouNo = "";
		$sql = <<< SQL
			SELECT 最新番号
			  FROM M_投稿用採番
			 WHERE ｺﾝﾃﾝﾂID = :contentsID
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('contentsID', $contentsID);
		try{
			$toukouNo = $stmt->selectFirstData();
		}catch(\App\Common\Exception\AspitNoRecordException $e){
			$sql = <<< SQL
				INSERT INTO M_投稿用採番
				     ( ｺﾝﾃﾝﾂID
				     , ｺﾝﾃﾝﾂ名称
				     , 最新番号
				     , 更新日付
				) VALUES (
				       :contentsID
				     , '社外掲示板'
				     , '00000001'
				     , :date
				)
SQL;
			$stmt = $this->prepare($sql);
			$stmt->bindStrValue('contentsID', $contentsID);
			$stmt->bindStrValue('date', date('Y/m/d H:i:s'));
			$stmt->executeSql();
			return $contentsID . '00000001';
		}
		$sql = <<< SQL
			UPDATE M_投稿用採番
			   SET 最新番号 = :bango
			     , 更新日付 = :date
			 WHERE ｺﾝﾃﾝﾂID = :contentsID
SQL;
		//取得データから投稿番号を設定
		$toukouCode = $contentsID . substr("00000000" . ($toukouNo + 1), -8);

		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('bango', substr($toukouCode, -8));
		$stmt->bindStrValue('date', date('Y/m/d H:i:s'));
		$stmt->bindStrValue('contentsID', $contentsID);
		$stmt->executeSql();
		return $toukouCode;
	}

	/**
	 * ファイルを登録する
	 * @param array $data
	 * @param int|string $seqNo
	 */
	private function kakuninInsertFile($data, $seqNo){
		$sessionId = $this->getAspitID();

		$sql = <<< SQL
			SELECT
			  [ﾌｧｲﾙ名],
			  [ﾌｧｲﾙ]
			FROM
			  PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			WHERE
			  SESSIONID = :sessionId
			  and [作成日時] = :sysDate
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('sysDate', $data['hidSysDate']);

		$wkFiles = $stmt->selectArrayData();
		$upFiles = [];

		$sql = <<< SQL
			SELECT
			  [ファイル名]
			  , [フルパス]
			  , [ファイルサイズ]
			FROM
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			WHERE
			  [投稿番号] = :hidToukouCd
		  	  and [連番] = :seqNo
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('hidToukouCd', $data['hidToukouCd']);
		$stmt->bindIntValue('seqNo', $seqNo);

		$upFiles = $stmt->selectArrayData();

		$sql = <<< SQL
			DELETE
			FROM
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			WHERE
			  [投稿番号] = :hidToukouCd
		  	  and [連番] = :seqNo
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('hidToukouCd', $data['hidToukouCd']);
		$stmt->bindIntValue('seqNo', $seqNo);
		$stmt->executeSql();


		$saveFiles = [];

		foreach ($wkFiles as $braNo => $wkFile){
			if($wkFile['ﾌｧｲﾙ'] === null ){
				$saveFiles[] = current(Hash::extract($upFiles, "{n}[ファイル名={$wkFile['ﾌｧｲﾙ名']}]"));
				$upFiles = Hash::remove($upFiles, "{n}[ファイル名={$wkFile['ﾌｧｲﾙ名']}]");
				continue;
			}

			$saveFiles[] = [
					'ファイル名' => $wkFile['ﾌｧｲﾙ名'],
					'ファイル' => $wkFile['ﾌｧｲﾙ']
			];
		}

		$root = AspitPath::getPathOfFileServerUpload();
		foreach ($upFiles as $file) {
			if(file_exists($root.$file['フルパス'])){
				unlink($root.$file['フルパス']);
			}
		}

		if(empty($wkFiles)) return;

		$subDir = DS.'portal'.DS.'bbs'.DS;

		foreach ($saveFiles as $key => $file) {
			if(!empty($file['フルパス'])){
				continue;
			}
			$ext = substr($file['ファイル名'], strrpos($file['ファイル名'], '.'));
			$fileName = $data['hidToukouCd'].'-'.$seqNo.'-'.(Text::uuid()).$ext;

			// ドライバが古かった場合、16進数で返る為変換処理を行う
			if(ctype_xdigit($file['ファイル'])){
				$file['ファイル'] = hex2bin($file['ファイル']);
			}
			file_put_contents($root.$subDir.$fileName , $file['ファイル']);
			$saveFiles[$key]['フルパス'] = $subDir.$fileName;
			$saveFiles[$key]['ファイルサイズ'] = sprintf("%.5f",filesize($root.$subDir.$fileName) / 1000 / 1000);
		}

		$sql = <<< SQL
			INSERT
			INTO PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外(
			  [投稿番号]
			  , [連番]
			  , [枝番]
			  , [ファイル名]
			  , [フルパス]
			  , [ファイルサイズ]
			  , [ﾕｰｻﾞID]
			  , [更新日付]
			)
			VALUES
SQL;
		$values = [];
		foreach ($saveFiles as $key => $file){
			$values[] = <<< SQL
			(
			  :hidToukouCd_$key
			  , :seqNo_$key
			  , :braNo_$key
			  , :fileName_$key
			  , :fullPath_$key
			  , :fileSize_$key
			  , :userId_$key
			  , :nowDate_$key
			)
SQL;
		}
		$sql .= implode(',', $values);
		$stmt = $this->prepare($sql);

		foreach ($saveFiles as $key => $file){
			$stmt->bindStrValue("hidToukouCd_$key",  $data['hidToukouCd']);
			$stmt->bindIntValue("seqNo_$key", $seqNo);
			$stmt->bindIntValue("braNo_$key", ($key+1));
			$stmt->bindStrValue("fileName_$key", $file['ファイル名']);
			$stmt->bindStrValue("fullPath_$key", $file['フルパス']);
			$stmt->bindDecValue("fileSize_$key", $file['ファイルサイズ']);
			$stmt->bindStrValue("userId_$key", $this->getAspitSession()->logonUserId());
			$stmt->bindStrValue("nowDate_$key", date('Y/m/d H:i:s'));
		}
		$stmt->executeSql();

		$sql = '';
		$sql .= 'DELETE FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]';
		$sql .= ' WHERE [SESSIONID] =  :sessionId';
		$sql .= ' AND [作成日時] = :agstrCreateDate';

		// プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $this->getAspitID());
		$stmt->bindStrValue('agstrCreateDate', $data['hidSysDate']);
		$stmt->executeSql();
	}


	/**
	 * 投稿先を登録する
	 * @param array $data リクエストデータの配列
	 * @param array $isUpdate 更新処理の時true
	 */
	private function insertToukousaki($data, $isUpdate){
		$i = new CountUpIdx();
		if($isUpdate){
			$sql = <<< SQL
				DELETE
				  FROM PO_掲示板投稿先_社外
				 WHERE 投稿番号 = :hidToukouCd{$i}
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();
		}

		if(empty($data['hidSelKigyo']) && empty($data['hidSelShiire']) && empty($data['hidSelMaker'])){
			return;
		}

		$sql = <<< SQL
			INSERT INTO PO_掲示板投稿先_社外
			     ( 投稿番号
			     , 投稿先企業区分
			     , 投稿先企業CD
			     , 投稿先店舗CD
			     , ﾕｰｻﾞID
			     , 更新日付
			) VALUES
SQL;
		$insertValues = [];
		foreach([3 => $data['hidSelKigyo'] ?? [] ,2 => $data['hidSelShiire'] ?? [], 6 => $data['hidSelMaker'] ?? []] as $kbn => $value){
			if(!$value){
				continue;
			}
			$data["kbn{$kbn}mode"] = $kbn;

			foreach (explode(',', $value) as $key => $value2){
				$data["comCd{$kbn}kbn{$key}saki"] = substr($value2, 0, 9);
				$data["brcCd{$kbn}kbn{$key}saki"] = substr($value2, -5);
				$insertValues[] = <<< SQL
				( :hidToukouCd{$i}
				, :kbn{$kbn}mode{$i}int
				, :comCd{$kbn}kbn{$key}saki{$i}
				, :brcCd{$kbn}kbn{$key}saki{$i}
				, :logonId{$i}
				, :nowDate{$i}
				)
SQL;
			}
		}
		$this->logger->debug(print_r($insertValues, true));
		
		// SQLServerパラメータ2100制限対応
		$insertValuesChunk = array_chunk($insertValues,300);
		
		foreach($insertValuesChunk as $value){
		$this->prepareAndBindValueArray($sql.implode(' , ', $value),$data)->executeSql();
		}
		
	}
	/**
	 * 掲示板新規_社外を修正する
	 * @param array $data リクエストデータの配列
	 */
	private function kakuninToukouSyuusei(array $data){
		$i = new CountUpIdx();
		$sql = <<< SQL
			UPDATE PO_掲示板新規_社外
			   SET ﾀｲﾄﾙ           = :hidTitle{$i}
SQL;
		if ($data ['hidLimitYear']) {
			$sql .= ", 回答期限日     = Cast( :limitDate{$i} AS DateTime)";
		} else {
			$sql .= ', 回答期限日     = Null';
		}
		$sql .= <<< SQL
			     , 内容           = :hidNaiyou{$i}
			     , ﾒｰﾙｱﾄﾞﾚｽ       = :hidEMail{$i}
			     , ﾌｧｲﾙ名1        = ''
			     , 閲覧ﾌﾗｸﾞ       = :hidAccessOk{$i}
			     , 要回答ﾌﾗｸﾞ     = :hidMustRes{$i}
			     , 重要ﾌﾗｸﾞ       = :hidImportant{$i}
			     , 掲載期間開始日 = :fromDate{$i}
			     , 掲載期間終了日 = :toDate{$i}
			     , 添付ﾌﾗｸﾞ       = CASE WHEN PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号 Is Null
			                             THEN 0
			                             ELSE 1 END
			     , 添付ﾌｧｲﾙ       = Null
			     , 投稿先件数     = 0
				 , 投稿先種別       = :hidToukouSbt{$i}
				 , 投稿先パターンCD = :hidToukouPtn{$i}
			     , ﾕｰｻﾞID         = :logonId{$i}
			     , 更新日付       = :nowDate{$i}
			  FROM ( SELECT
			        :hidToukouCd{$i} AS 投稿番号
			       ) AS MAIN
			  LEFT JOIN
			       PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			    ON MAIN.投稿番号 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号
			 WHERE PO_掲示板新規_社外.投稿番号 = :hidToukouCd{$i}
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}

	/**
	 * 掲示板新規を追加する
	 * @param array $data リクエストデータの配列
	 */
	private function kakuninToukouSinki($data) {
		$i = new CountUpIdx();
		$sql = <<< SQL
			INSERT INTO PO_掲示板新規_社外
			     ( 投稿番号
			     , 対象企業CD
			     , 企業区分
			     , 企業CD
			     , 店舗CD
			     , 投稿者名称
			     , 投稿日
			     , ﾀｲﾄﾙ
			     , 回答期限日
			     , 内容
			     , ﾒｰﾙｱﾄﾞﾚｽ
			     , ﾌｧｲﾙ名1K
			     , 閲覧ﾌﾗｸﾞ
			     , 要回答ﾌﾗｸﾞ
			     , 重要ﾌﾗｸﾞ
			     , 掲載期間開始日
			     , 掲載期間終了日
			     , 添付ﾌﾗｸﾞ
			     , 添付ﾌｧｲﾙ
			     , 投稿先件数
			     , ﾕｰｻﾞID
			     , 更新日付
				 , 投稿先種別
				 , 投稿先パターンCD )
			SELECT :hidToukouCd{$i}
				 , 0
				 , :kubun{$i}int
			     , :comCd{$i}int
			     , :brcCd{$i}int
			     , :comName{$i} + :brcName{$i}
			     , GETDATE()
			     , :hidTitle{$i}
SQL;

		if ($data ['hidLimitYear']) {
			$sql .= ", Cast( :limitDate{$i} AS DateTime)";
		} else {
			$sql .= ',Null';
		}
		$sql .= <<< SQL
			     , :hidNaiyou{$i}
			     , :hidEMail{$i}
			     , ''
			     , :hidAccessOk{$i}
			     , :hidMustRes{$i}
			     , :hidImportant{$i}
			     , :fromDate{$i}
			     , :toDate{$i}
			     , CASE WHEN PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号 Is Null
			            THEN 0
			            ELSE 1 END
			     , Null
			     , 0
			     , :logonId{$i}
			     , :nowDate{$i}
			     , :hidToukouSbt{$i}
SQL;
		if($data['hidToukouSbt'] == 2){
			$sql .= ", :hidToukouPtn{$i}";
		}else{
			$sql .= ", null";
		}
		$sql .= <<< SQL
			  FROM ( SELECT
			        :hidToukouCd{$i} AS 投稿番号
			       ) AS MAIN
			  LEFT JOIN
			       PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			    ON MAIN.投稿番号 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号
SQL;

		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}

	/**
	 * 掲示板ｽﾃｰﾀｽを最新情報に更新する
	 * @param array $data リクエストデータの配列
	 * @param array $isUpdate 更新処理の時true
	 */
	private function kakuninUpdOrInsertBbsStatus($data, $isUpdate) {
		$i = new CountUpIdx();
		if (! $isUpdate) {
			$sql = <<< SQL
			INSERT INTO PO_掲示板ｽﾃｰﾀｽ_社外
			     ( 投稿番号
			     , 連番
			     , 投稿元企業区分
			     , 投稿元企業CD
			     , 投稿元店舗CD
			     , 投稿先企業区分
			     , 投稿先企業CD
			     , 投稿先店舗CD
			     , 回答ﾌﾗｸﾞ
			     , 既読ﾌﾗｸﾞ
			     , ﾕｰｻﾞID
			     , 更新日付)
			SELECT :hidToukouCd{$i}
			     , 0
				 , :kubun{$i}
			     , :comCd{$i}
			     , :brcCd{$i}
			     , M_取引先.企業区分
			     , M_取引先.企業CD
			     , M_取引先.店舗CD
			     , 0
			     , 0
			     , :logonId{$i}
			     , :nowDate{$i}
			  FROM (
			{$this->commonGetSqlInlineTableRelationalClient($data['userType'], $data['comCd'], $data['brcCd'], 1, 0, $i)}
			       ) AS M_取引先
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿番号     = :hidToukouCd{$i}
			           AND 投稿先企業CD = 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL企業
			    ON M_取引先.企業区分 = TBL_ALL企業.投稿先企業区分
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			             , 投稿先企業CD
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿番号     = :hidToukouCd{$i}
			           AND 投稿先企業CD <> 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL店舗
			    ON M_取引先.企業区分 = TBL_ALL店舗.投稿先企業区分
			   AND M_取引先.企業CD   = TBL_ALL店舗.投稿先企業CD
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			             , 投稿先企業CD
			             , 投稿先店舗CD
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿番号     = :hidToukouCd{$i}
			           AND 投稿先企業CD <> 999999999
			           AND 投稿先店舗CD <> 99999
			       ) TBL_個別
			    ON M_取引先.企業区分 = TBL_個別.投稿先企業区分
			   AND M_取引先.企業CD   = TBL_個別.投稿先企業CD
			   AND M_取引先.店舗CD   = TBL_個別.投稿先店舗CD
			 WHERE (   TBL_ALL企業.投稿先企業区分 Is Not Null
			        OR TBL_ALL店舗.投稿先企業区分 Is Not Null
			        OR TBL_個別.投稿先企業区分 Is Not Null
			       )
SQL;
			$this->prepareAndBindValueArray ( $sql, $data )->executeSql ();
			return;
		}

		$sql = <<< SQL
					DELETE
			  FROM PO_掲示板ｽﾃｰﾀｽ_社外
			 WHERE PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号 = :hidToukouCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.連番 = 0
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.回答ﾌﾗｸﾞ = 0
SQL;
		$this->prepareAndBindValueArray ( $sql, $data )->executeSql ();
		$sql = <<< SQL
			INSERT INTO PO_掲示板ｽﾃｰﾀｽ_社外
			     ( 投稿番号
			     , 連番
			     , 投稿元企業区分
			     , 投稿元企業CD
			     , 投稿元店舗CD
			     , 投稿先企業区分
			     , 投稿先企業CD
			     , 投稿先店舗CD
			     , 回答ﾌﾗｸﾞ
			     , 既読ﾌﾗｸﾞ
			     , ﾕｰｻﾞID
			     , 更新日付)
			SELECT :hidToukouCd{$i}
			     , 0
				 , :kubun{$i}
			     , :comCd{$i}
			     , :brcCd{$i}
			     , M_取引先.企業区分
			     , M_取引先.企業CD
			     , M_取引先.店舗CD
			     , 0
			     , 0
			     , :logonCd{$i}
			     , :nowDate{$i}
			  FROM (
			{$this->commonGetSqlInlineTableRelationalClient($data['userType'], $data['comCd'], $data['brcCd'], 1, 0, $i)}
			       ) AS M_取引先
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿番号     = :hidToukouCd{$i}
			           AND 投稿先企業CD = 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL企業
			    ON M_取引先.企業区分 = TBL_ALL企業.投稿先企業区分
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			             , 投稿先企業CD
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿番号     = :hidToukouCd{$i}
			           AND 投稿先企業CD <> 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL店舗
			    ON M_取引先.企業区分 = TBL_ALL店舗.投稿先企業区分
			   AND M_取引先.企業CD   = TBL_ALL店舗.投稿先企業CD
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			             , 投稿先企業CD
			             , 投稿先店舗CD
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿番号     = :hidToukouCd{$i}
			           AND 投稿先企業CD <> 999999999
			           AND 投稿先店舗CD <> 99999
			       ) TBL_個別
			    ON M_取引先.企業区分 = TBL_個別.投稿先企業区分
			   AND M_取引先.企業CD   = TBL_個別.投稿先企業CD
			   AND M_取引先.店舗CD   = TBL_個別.投稿先店舗CD
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			             , 投稿先企業CD
			             , 投稿先店舗CD
			          FROM PO_掲示板ｽﾃｰﾀｽ_社外
			         WHERE 投稿番号 = :hidToukouCd{$i}
			           AND 連番 = 0
			       ) TBL_ｽﾃｰﾀｽ
			    ON M_取引先.企業区分 = TBL_ｽﾃｰﾀｽ.投稿先企業区分
			   AND M_取引先.企業CD   = TBL_ｽﾃｰﾀｽ.投稿先企業CD
			   AND M_取引先.店舗CD   = TBL_ｽﾃｰﾀｽ.投稿先店舗CD
			 WHERE (   TBL_ALL企業.投稿先企業区分 Is Not Null
			        OR TBL_ALL店舗.投稿先企業区分 Is Not Null
			        OR TBL_個別.投稿先企業区分 Is Not Null
			       )
			   AND TBL_ｽﾃｰﾀｽ.投稿先企業区分 Is Null
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();

		$sql = <<< SQL
			UPDATE PO_掲示板ｽﾃｰﾀｽ_社外
			   SET 既読ﾌﾗｸﾞ = 0
			 WHERE PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号 = :hidToukouCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.連番 = 0
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}

	 /**
	 * 修正で投稿先から外れた回答を復活する
	 * @param array $data リクエストデータの配列
	 * @return bool
	 */
	private function kakuninKaitouHukkatu($data):bool{
		$i = new CountUpIdx();
		$sql = <<< SQL
			SELECT CASE WHEN (    TBL_回答.投稿番号 Is Not Null
			                  AND TBL_全体投稿.投稿番号 Is Null
			                  AND TBL_全店舗投稿.投稿番号 Is Null
			                  AND TBL_店舗別投稿.投稿番号 Is Null
			                 )
			            THEN 1 ELSE 0
			        END AS 復活投稿先存在ﾌﾗｸﾞ
			  FROM (SELECT :hidToukouCd{$i} AS 投稿番号
			       ) AS TBL_投稿番号
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板回答_社外
			         WHERE :hidToukouCd{$i} = 投稿番号
			           AND 回答対象連番 = 0
			       ) AS TBL_回答
			    ON TBL_回答.投稿番号       = TBL_投稿番号.投稿番号
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿先企業CD = 999999999
			           AND 投稿先店舗CD = 99999
			       ) AS TBL_全体投稿
			    ON TBL_回答.投稿番号       = TBL_全体投稿.投稿番号
			   AND TBL_回答.回答元企業区分 = TBL_全体投稿.投稿先企業区分
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿先企業CD = 999999999
			           AND 投稿先店舗CD <> 99999
			       ) AS TBL_全店舗投稿
			    ON TBL_回答.投稿番号       = TBL_全体投稿.投稿番号
			   AND TBL_回答.回答元企業区分 = TBL_全体投稿.投稿先企業区分
			   AND TBL_回答.回答元企業CD   = TBL_全体投稿.投稿先企業CD
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿先企業CD <> 999999999
			           AND 投稿先店舗CD <> 99999
			       ) AS TBL_店舗別投稿
			    ON TBL_回答.投稿番号       = TBL_全体投稿.投稿番号
			   AND TBL_回答.回答元企業区分 = TBL_全体投稿.投稿先企業区分
			   AND TBL_回答.回答元企業CD   = TBL_全体投稿.投稿先企業CD
			   AND TBL_回答.回答元店舗CD   = TBL_全体投稿.投稿先店舗CD
SQL;
		$isHukkatu = $this->prepareAndBindValueArray($sql, $data)->selectFirstData();

		$sql = <<< SQL
			INSERT INTO PO_掲示板投稿先_社外
			     ( 投稿番号
			     , 投稿先企業区分
			     , 投稿先企業CD
			     , 投稿先店舗CD
			     , ﾕｰｻﾞID
			     , 更新日付 )
			SELECT TBL_回答.投稿番号
			     , TBL_回答.回答元企業区分
			     , TBL_回答.回答元企業CD
			     , TBL_回答.回答元店舗CD
			     , :logonId{$i}
			     , :nowDate{$i}
			  FROM (SELECT *
			          FROM PO_掲示板回答_社外
			         WHERE 投稿番号 = :hidToukouCd{$i}
			           AND 回答対象連番 = 0
			       ) AS TBL_回答
			  LEFT JOIN
			       PO_掲示板投稿先_社外
			    ON TBL_回答.投稿番号       = PO_掲示板投稿先_社外.投稿番号
			   AND TBL_回答.回答元企業区分 = PO_掲示板投稿先_社外.投稿先企業区分
			   AND TBL_回答.回答元企業CD   = PO_掲示板投稿先_社外.投稿先企業CD
			   AND TBL_回答.回答元店舗CD   = PO_掲示板投稿先_社外.投稿先店舗CD
			 WHERE PO_掲示板投稿先_社外.投稿先企業区分 Is Null
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();

		return (bool)$isHukkatu;
	}


	/**
	 * メール内容取得
	 * @param $vlngUserType
	 * @param $vstrTargetKigyo
	 * @param $vstrTargetTenpo
	 * @param $vblnAllTargetFlg
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function commonCreateSQLMailContent($vlngUserType, $vstrTargetKigyo, $vstrTargetTenpo, $vblnAllTargetFlg): array {

		$aspitSession = $this->info->getAspitSession();
		$comCd = $aspitSession->logonComCode();
		$brcCd =  $aspitSession->logonBrcCode();
		$xSql ='';

		If ($vlngUserType == UserType::HONBU) {
			$xSql .= " SELECT M_送信ﾒｰﾙ管理.企業CD ";
			$xSql .= "      , M_送信ﾒｰﾙ管理.店舗CD ";
			$xSql .= "      , M_送信ﾒｰﾙ管理.仕入先CD ";
			$xSql .= "      , M_送信ﾒｰﾙ管理.営業所CD ";
			$xSql .= "      , M_送信ﾒｰﾙｱﾄﾞﾚｽ管理.ﾒｰﾙｱﾄﾞﾚｽ ";
			$xSql .= "      , M_仕入先.仕入先略称 ";
			$xSql .= "      , CASE WHEN M_送信ﾒｰﾙ管理.営業所CD = 9999 THEN '全営業所' ";
			$xSql .= "             WHEN M_送信ﾒｰﾙ管理.営業所CD = 0 THEN '' ";
			$xSql .= "             ELSE M_仕入先営業所.営業所名称 END AS 営業所名称 ";
			$xSql .= "   FROM M_送信ﾒｰﾙ管理 ";
			$xSql .= "   LEFT JOIN M_仕入先 ";
			$xSql .= "     ON M_仕入先.仕入先CD = M_送信ﾒｰﾙ管理.仕入先CD ";
			$xSql .= "   LEFT JOIN M_仕入先営業所 ";
			$xSql .= "     ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD ";
			$xSql .= "    AND M_仕入先営業所.営業所CD = M_送信ﾒｰﾙ管理.営業所CD ";
			$xSql .= "   INNER JOIN M_送信ﾒｰﾙｱﾄﾞﾚｽ管理 ";
			$xSql .= "     ON M_送信ﾒｰﾙｱﾄﾞﾚｽ管理.ﾒｰﾙｱﾄﾞﾚｽID = M_送信ﾒｰﾙ管理.ﾒｰﾙｱﾄﾞﾚｽID ";
			$xSql .= "  WHERE M_送信ﾒｰﾙ管理.業務区分 = 1";
			$xSql .= "    AND M_送信ﾒｰﾙ管理.企業CD IN (0, :comCd) ";
			$xSql .= "    AND M_送信ﾒｰﾙ管理.店舗CD IN (0, :brcCd) ";
			$xSql .= "    AND M_送信ﾒｰﾙ管理.仕入先CD = :vstrTargetKigyo_1";
			$xSql .= "    AND M_送信ﾒｰﾙｱﾄﾞﾚｽ管理.ﾛｸﾞｲﾝ仕入先CD = :vstrTargetKigyo_2";
			If (!$vblnAllTargetFlg) {
				$xSql .= " AND M_送信ﾒｰﾙ管理.営業所CD IN (:vstrTargetTenpo, 9999) ";
			}
		} else {
			$xSql .= " SELECT M_送信ﾒｰﾙ管理.仕入先CD ";
			$xSql .= "      , M_送信ﾒｰﾙ管理.営業所CD ";
			$xSql .= "      , M_送信ﾒｰﾙ管理.企業CD ";
			$xSql .= "      , M_送信ﾒｰﾙ管理.店舗CD ";
			$xSql .= "      , M_送信ﾒｰﾙｱﾄﾞﾚｽ管理.ﾒｰﾙｱﾄﾞﾚｽ ";
			$xSql .= "      , M_企業.企業略称 ";
			$xSql .= "      , CASE WHEN M_送信ﾒｰﾙ管理.店舗CD = 0 THEN '全店舗' ";
			$xSql .= "             ELSE M_店舗.店舗名称 END AS 店舗名称 ";
			$xSql .= "   FROM M_送信ﾒｰﾙ管理 ";
			$xSql .= "   LEFT JOIN M_企業 ";
			$xSql .= "     ON M_企業.企業CD = M_送信ﾒｰﾙ管理.企業CD ";
			$xSql .= "   LEFT JOIN M_店舗 ";
			$xSql .= "     ON M_店舗.企業CD = M_企業.企業CD ";
			$xSql .= "    AND M_店舗.店舗CD = M_送信ﾒｰﾙ管理.店舗CD ";
			$xSql .= "   INNER JOIN M_送信ﾒｰﾙｱﾄﾞﾚｽ管理 ";
			$xSql .= "     ON M_送信ﾒｰﾙｱﾄﾞﾚｽ管理.ﾒｰﾙｱﾄﾞﾚｽID = M_送信ﾒｰﾙ管理.ﾒｰﾙｱﾄﾞﾚｽID ";
			$xSql .= "  WHERE M_送信ﾒｰﾙ管理.業務区分 = 1";
			$xSql .= "    AND M_送信ﾒｰﾙ管理.仕入先CD IN (0, :comCd) ";
			$xSql .= "    AND M_送信ﾒｰﾙ管理.営業所CD IN (9999, :brcCd) ";
			$xSql .= "    AND M_送信ﾒｰﾙ管理.企業CD = :vstrTargetKigyo_1";
			$xSql .= "    AND M_送信ﾒｰﾙｱﾄﾞﾚｽ管理.ﾛｸﾞｲﾝ企業CD = :vstrTargetKigyo_2";
			If (!$vblnAllTargetFlg) {
				$xSql .= " AND M_送信ﾒｰﾙ管理.店舗CD IN (:vstrTargetTenpo, 0) ";
			}
		}

		//プリペアドステートメント
		$stmt = $this->prepare($xSql);
		$stmt->bindIntValue('comCd', $comCd);
		$stmt->bindStrValue('brcCd', $brcCd);
		$stmt->bindStrValue('vstrTargetKigyo_1', $vstrTargetKigyo);
		$stmt->bindStrValue('vstrTargetKigyo_2', $vstrTargetKigyo);
		If (!$vblnAllTargetFlg) {
			$stmt->bindStrValue('vstrTargetTenpo', $vstrTargetTenpo);
		}

		//データ取得
		$arr = $stmt->selectArrayData();
		$stmt = null;

		return $arr;
	}

	/**
	 * 投稿先データ取得
	 * @param $vlngUserType
	 * @param $vstrToukouCd
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function commonCreateSQLToukousakiData($vlngUserType, $vstrToukouCd): array {
		$i = new CountUpIdx();

		$aspitSession = $this->info->getAspitSession();
		$comCd = $aspitSession->logonComCode();
		$brcCd =  $aspitSession->logonBrcCode();

		If ($vlngUserType == UserType::HONBU || $vlngUserType == UserType::TENPO) {
			$sql = <<< SQL
				 SELECT CASE WHEN PO_掲示板投稿先_社外.投稿先企業CD <> 999999999
				             THEN PO_掲示板投稿先_社外.投稿先企業CD
				             ELSE TMP_仕入先.仕入先CD
				        END AS 仕入先CD
				      , PO_掲示板投稿先_社外.投稿先店舗CD AS 営業所CD
				      , M_企業.企業略称
				      , M_店舗.店舗名称
				      , PO_掲示板新規_社外.投稿日
				      , PO_掲示板新規_社外.ﾀｲﾄﾙ
				      , ISNULL(CONVERT(VARCHAR,PO_掲示板新規_社外.回答期限日,111), '') AS 回答期限日
				      , PO_掲示板新規_社外.内容
				      , PO_掲示板新規_社外.要回答ﾌﾗｸﾞ
				      , PO_掲示板新規_社外.重要ﾌﾗｸﾞ
				      , PO_掲示板新規_社外.掲載期間開始日
				      , PO_掲示板新規_社外.掲載期間終了日
				      , PO_掲示板新規_社外.添付ﾌﾗｸﾞ
				   FROM PO_掲示板投稿先_社外
				  INNER JOIN PO_掲示板新規_社外
				     ON PO_掲示板投稿先_社外.投稿番号 = PO_掲示板新規_社外.投稿番号
				  INNER JOIN (SELECT M_送信ﾒｰﾙ管理.仕入先CD
				                FROM M_送信ﾒｰﾙ管理
				               INNER JOIN M_企業仕入先
				                  ON M_送信ﾒｰﾙ管理.仕入先CD = M_企業仕入先.仕入先CD
				                 AND M_企業仕入先.企業CD = :comCd{$i}
				               WHERE M_送信ﾒｰﾙ管理.業務区分  = 1
				                 AND M_送信ﾒｰﾙ管理.企業CD IN (0, :comCd{$i} )
				                 AND M_送信ﾒｰﾙ管理.店舗CD IN (0, :brcCd{$i} )
				               GROUP BY M_送信ﾒｰﾙ管理.仕入先CD
				             ) TMP_仕入先
				     ON ( PO_掲示板投稿先_社外.投稿先企業CD = TMP_仕入先.仕入先CD
				          OR
				          PO_掲示板投稿先_社外.投稿先企業CD = 999999999 )
				   LEFT JOIN M_企業
				     ON M_企業.企業CD = :comCd{$i}
				   LEFT JOIN M_店舗
				     ON M_店舗.企業CD = M_企業.企業CD
				    AND M_店舗.店舗CD = :brcCd{$i}
				  WHERE PO_掲示板投稿先_社外.投稿番号 =  :vstrToukouCd{$i}
				    AND PO_掲示板投稿先_社外.投稿先企業区分 = 2
SQL;
		} else {
			$sql = <<< SQL
				SELECT
				  CASE
				    WHEN PO_掲示板投稿先_社外.投稿先企業CD <> 999999999
				    THEN PO_掲示板投稿先_社外.投稿先企業CD
				    ELSE TMP_企業.企業CD
				    END AS 企業CD
				  , PO_掲示板投稿先_社外.投稿先店舗CD AS 営業所CD
				  , M_仕入先.仕入先略称
				  , M_仕入先営業所.営業所略称
				  , PO_掲示板新規_社外.投稿日
				  , PO_掲示板新規_社外.ﾀｲﾄﾙ
				  , ISNULL(CONVERT(VARCHAR, PO_掲示板新規_社外.回答期限日, 111), '') AS 回答期限日
				  , PO_掲示板新規_社外.内容
				  , PO_掲示板新規_社外.要回答ﾌﾗｸﾞ
				  , PO_掲示板新規_社外.重要ﾌﾗｸﾞ
				  , PO_掲示板新規_社外.掲載期間開始日
				  , PO_掲示板新規_社外.掲載期間終了日
				  , PO_掲示板新規_社外.添付ﾌﾗｸﾞ
				FROM PO_掲示板投稿先_社外 WITH(NOLOCK)
				  INNER JOIN PO_掲示板新規_社外
				    ON PO_掲示板投稿先_社外.投稿番号 = PO_掲示板新規_社外.投稿番号
				  INNER JOIN (
				    SELECT
				      M_送信ﾒｰﾙ管理.企業CD
				    FROM M_送信ﾒｰﾙ管理 WITH(NOLOCK)
				      INNER JOIN M_企業仕入先
				        ON M_送信ﾒｰﾙ管理.企業CD = M_企業仕入先.企業CD
				        AND M_企業仕入先.仕入先CD = :comCd{$i}
				    WHERE
				      M_送信ﾒｰﾙ管理.業務区分 = 1
				      AND M_送信ﾒｰﾙ管理.仕入先CD IN (0, :comCd{$i} )
				      AND M_送信ﾒｰﾙ管理.営業所CD IN (9999, :brcCd{$i} )  /* '営業所は9999が全営業所のため(0は営業所指定なし) */
				    GROUP BY
				      M_送信ﾒｰﾙ管理.企業CD
				  ) TMP_企業
				    ON (
				      PO_掲示板投稿先_社外.投稿先企業CD = TMP_企業.企業CD
				      OR PO_掲示板投稿先_社外.投稿先企業CD = 999999999
				    )
				  LEFT JOIN M_仕入先
				    ON M_仕入先.仕入先CD = :comCd{$i}
				  LEFT JOIN M_仕入先営業所
				    ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD
				    AND M_仕入先営業所.営業所CD = :brcCd{$i}
				WHERE
				  PO_掲示板投稿先_社外.投稿番号 = :vstrToukouCd{$i}
				  AND PO_掲示板投稿先_社外.投稿先企業区分 = 3
SQL;
	    }

		//データ取得
		return $this->prepareAndBindValueArray(
				$sql
				, compact('comCd','brcCd','vstrToukouCd')
				)->selectArrayData();
	}

	/**
	 * 投稿番号で掲示板投稿データを検索・取得する
	 * @param array $data
	 * @return array [レコード]
	 */
	public function commonGetBBSDataSingleRecord($data) {

		$i = $this->i;

		$sql = <<< SQL
				SELECT [TBL_投稿者名称].[名称]
				    , IsNull([PO_掲示板新規_社外].[ﾒｰﾙｱﾄﾞﾚｽ], '') [ﾒｰﾙｱﾄﾞﾚｽ]
				    , Convert(Varchar, [PO_掲示板新規_社外].[投稿日],120) [投稿日]
				    , [PO_掲示板新規_社外].[ﾀｲﾄﾙ]
				    , [PO_掲示板新規_社外].[要回答ﾌﾗｸﾞ]
				    , [PO_掲示板新規_社外].[内容]
				    , [PO_掲示板新規_社外].[掲載期間開始日]
				    , [PO_掲示板新規_社外].[掲載期間終了日]
				    , [PO_掲示板新規_社外].[回答期限日]
				    , [PO_掲示板新規_社外].[閲覧ﾌﾗｸﾞ]
				    , [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ﾌｧｲﾙ名] AS ファイル名1
				 	, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ファイルサイズ]
				    , [PO_掲示板新規_社外].[重要ﾌﾗｸﾞ]
				    , [PO_投稿先ﾊﾟﾀｰﾝ_社外].[投稿先パターン名]
				    , CASE WHEN [PO_掲示板新規_社外].[添付ﾌﾗｸﾞ] <> 0
				           THEN 1 ELSE 0
				       END AS [添付ﾌｧｲﾙ存在ﾌﾗｸﾞ]
				    , CASE WHEN (    [PO_掲示板新規_社外].[企業区分] = :xintComType{$i}int
				                 AND [PO_掲示板新規_社外].[企業CD]   = :comCd{$i}int
				                 AND [PO_掲示板新規_社外].[店舗CD]   = :brcCd{$i}int
				                )
				           THEN 1 ELSE 0
				       END AS [自投稿ﾌﾗｸﾞ]
				    , CASE WHEN (    (   [PO_掲示板新規_社外].[企業区分] <> :xintComType{$i}int
				                      OR [PO_掲示板新規_社外].[企業CD]   <> :comCd{$i}int
				                      OR [PO_掲示板新規_社外].[店舗CD]   <> :brcCd{$i}int
				                     )
				                 AND [TBL_自回答].[投稿番号] Is Null
				                 AND Convert(Varchar,ISNULL([PO_掲示板新規_社外].[回答期限日],GetDate()),111) >= Convert(Varchar,Getdate(),111)
				                 AND :userType{$i}int <> 1
				                )
				           THEN 1 ELSE 0
				       END AS [回答可能ﾌﾗｸﾞ]
				    , CASE WHEN (    [PO_掲示板新規_社外].[企業区分] = :xintComType{$i}int
				                 AND [PO_掲示板新規_社外].[企業CD]   = :comCd{$i}int
				                 AND [PO_掲示板新規_社外].[店舗CD]   = :brcCd{$i}int
				                 AND :userType{$i}int <> 1
				                )
				           THEN 1 ELSE 0
				       END AS [修正可能ﾌﾗｸﾞ]
				    , CASE WHEN [TBL_被回答].[投稿番号] Is Not Null
				           THEN 1 ELSE 0
				       END AS [被回答ﾌﾗｸﾞ]
					, CASE
					  WHEN [PO_掲示板新規_社外].[企業区分] = 3
					    THEN (SELECT [M_店舗].[店舗名称] FROM [M_店舗] WHERE [企業CD] = [PO_掲示板新規_社外].[企業CD] AND [店舗CD] = [PO_掲示板新規_社外].[店舗CD])
					  WHEN [PO_掲示板新規_社外].[企業区分] = 2
					    THEN (SELECT [仕入先名称] FROM [M_仕入先] WHERE [仕入先CD] = [PO_掲示板新規_社外].[企業CD])
					  END AS [店舗名称]
				, ISNULL(TBL_既読投稿.既読ﾌﾗｸﾞ , 0) AS 既読ﾌﾗｸﾞ
				 FROM [PO_掲示板新規_社外]
				 LEFT JOIN
				      (
						SELECT 2 AS [企業区分]
						     , [M_仕入先].[仕入先CD] AS [企業CD]
						     , 0 AS [店舗CD]
						     , [M_仕入先].[仕入先略称] AS [名称]
						  FROM [M_仕入先]
						 UNION
						SELECT 2 AS [企業区分]
						     , [M_仕入先].[仕入先CD] AS [企業CD]
						     , [M_仕入先営業所].[営業所CD] AS [店舗CD]
						     , [M_仕入先].[仕入先略称] + [M_仕入先営業所].[営業所名称] AS [名称]
						  FROM [M_仕入先]
						  LEFT JOIN
						       [M_仕入先営業所]
						    ON [M_仕入先].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
						UNION
						SELECT 3 AS [企業区分]
						     , [M_企業].[企業CD] AS [企業CD]
						     , [M_店舗].[店舗CD] AS [店舗CD]
						     , [M_企業].[企業略称] + [M_店舗].[店舗名称] AS [名称]
						  FROM [M_企業]
						  LEFT JOIN
						       [M_店舗]
						    ON [M_企業].[企業CD] = [M_店舗].[企業CD]
						UNION
						SELECT 6 AS [企業区分]
						     , [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] AS [企業CD]
						     , 0 AS [店舗CD]
						     , [M_ﾒｰｶｰ].[ﾒｰｶｰ名称] AS [名称]
						  FROM [M_ﾒｰｶｰ]
				      ) AS [TBL_投稿者名称]
				   ON [PO_掲示板新規_社外].[企業区分] = [TBL_投稿者名称].[企業区分]
				  AND [PO_掲示板新規_社外].[企業CD]   = [TBL_投稿者名称].[企業CD]
				  AND [PO_掲示板新規_社外].[店舗CD]   = [TBL_投稿者名称].[店舗CD]
				 LEFT JOIN
				      (SELECT DISTINCT [投稿番号]
				         FROM [PO_掲示板回答_社外]
				        WHERE [PO_掲示板回答_社外].[回答元企業区分] = :xintComType{$i}int
				          AND [PO_掲示板回答_社外].[回答元企業CD]   = :comCd{$i}int
				          AND [PO_掲示板回答_社外].[回答元店舗CD]   = :brcCd{$i}int
				          AND [PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
				      ) [TBL_自回答]
				   ON [PO_掲示板新規_社外].[投稿番号] = [TBL_自回答].[投稿番号]
				 LEFT JOIN
				      (SELECT DISTINCT [投稿番号]
				         FROM [PO_掲示板回答_社外]
				        WHERE [PO_掲示板回答_社外].[回答先企業区分] = :xintComType{$i}int
				          AND [PO_掲示板回答_社外].[回答先企業CD]   = :comCd{$i}int
				          AND [PO_掲示板回答_社外].[回答先店舗CD]   = :brcCd{$i}int
				          AND [PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
				      ) [TBL_被回答]
				   ON [PO_掲示板新規_社外].[投稿番号] = [TBL_被回答].[投稿番号]
				  LEFT JOIN [M_ユーザ]
				    ON [PO_掲示板新規_社外].[ﾕｰｻﾞID] = [M_ユーザ].[ﾕｰｻﾞID]
				    and [PO_掲示板新規_社外].[企業CD] = [M_ユーザ].[企業CD]
				    and [PO_掲示板新規_社外].[店舗CD] = [M_ユーザ].[店舗CD]
				  LEFT JOIN [PO_投稿先ﾊﾟﾀｰﾝ_社外]
				    ON [PO_掲示板新規_社外].[投稿先パターンCD] = [PO_投稿先ﾊﾟﾀｰﾝ_社外].[投稿先パターンCD]
				    and [PO_掲示板新規_社外].[ﾕｰｻﾞID] = [PO_投稿先ﾊﾟﾀｰﾝ_社外].[ﾕｰｻﾞID]
				    and [PO_掲示板新規_社外].[企業CD] = [PO_投稿先ﾊﾟﾀｰﾝ_社外].[企業CD]
				    and [PO_掲示板新規_社外].[店舗CD] = [PO_投稿先ﾊﾟﾀｰﾝ_社外].[店舗CD]
				  LEFT JOIN
	                  (SELECT DISTINCT
	                         投稿番号, 既読ﾌﾗｸﾞ
	                    FROM PO_掲示板ｽﾃｰﾀｽ_社外
	                   WHERE PO_掲示板ｽﾃｰﾀｽ_社外.連番 = 0
	                     AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :kubun{$i}
	                     AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comCd{$i}
	                     AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brcCd{$i}
	                     AND PO_掲示板ｽﾃｰﾀｽ_社外.既読ﾌﾗｸﾞ       = 1
	                  ) TBL_既読投稿
	                    ON PO_掲示板新規_社外.投稿番号     = TBL_既読投稿.投稿番号
				  LEFT JOIN
				       PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
				    ON PO_掲示板新規_社外.投稿番号 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号
				   AND PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.連番 = 0
				WHERE [PO_掲示板新規_社外].[投稿番号] = :hidToukouCd{$i}str
SQL;

		// プリペアドステートメント
		return $this->prepareWithData($sql, $data)->selectArrayData();
	}


	/**
	 * 既読ﾌﾗｸﾞを立てる
	 */
	public function detailAsRead($toukouCd){
		$i = new CountUpIdx();

		$sql = <<< SQL
			UPDATE PO_掲示板ｽﾃｰﾀｽ_社外
			   SET 既読ﾌﾗｸﾞ = 1
			     , ﾕｰｻﾞID   = :userId{$i}
			     , 更新日付 = :sysDatetime{$i}
			 WHERE PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号 = :toukouCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 =  :kubun{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   =  :comCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   =  :brcCd{$i}
SQL;
		$this->prepareWithData($sql, compact('toukouCd'))->executeSql();
	}

	/**
	 * 自分あての投稿・回答でPO_掲示板ｽﾃｰﾀｽ_社外が存在しない場合未読状態でデータを作成
	 * @param unknown $toukouCd
	 */
	public function detailCreateStatus($toukouCd) {
		$i = new CountUpIdx();

		$sql = <<< SQL
			INSERT INTO PO_掲示板ｽﾃｰﾀｽ_社外
			     ( 投稿番号
			     , 連番
			     , 投稿元企業区分
			     , 投稿元企業CD
			     , 投稿元店舗CD
			     , 投稿先企業区分
			     , 投稿先企業CD
			     , 投稿先店舗CD
			     , 回答ﾌﾗｸﾞ
			     , 既読ﾌﾗｸﾞ
			     , ﾕｰｻﾞID
			     , 更新日付)
			SELECT TBL_被投稿データ.投稿番号
			     , TBL_被投稿データ.連番
			     , TBL_被投稿データ.元企業区分
			     , TBL_被投稿データ.元企業CD
			     , TBL_被投稿データ.元店舗CD
			     , :kubun{$i}
			     , :comCd{$i}
			     , :brcCd{$i}
			     , 0
			     , 0
			     , :userId{$i}
			     , :sysDatetime{$i}
			  FROM (SELECT PO_掲示板新規_社外.投稿番号 AS 投稿番号
			             , 0                     AS 連番
			             , PO_掲示板新規_社外.企業区分 AS 元企業区分
			             , PO_掲示板新規_社外.企業CD   AS 元企業CD
			             , PO_掲示板新規_社外.店舗CD   AS 元店舗CD
			          FROM PO_掲示板新規_社外
			         WHERE PO_掲示板新規_社外.投稿番号 = :toukouCd{$i}
			           AND (   PO_掲示板新規_社外.企業区分 <>  :kubun{$i}
			                OR PO_掲示板新規_社外.企業CD   <>  :comCd{$i}
			                OR PO_掲示板新規_社外.店舗CD   <>  :brcCd{$i}
			               )
			         UNION
			        SELECT PO_掲示板回答_社外.投稿番号       AS 投稿番号
			             , PO_掲示板回答_社外.連番           AS 連番
			             , PO_掲示板回答_社外.回答元企業区分 AS 元企業区分
			             , PO_掲示板回答_社外.回答元企業CD   AS 元企業CD
			             , PO_掲示板回答_社外.回答元店舗CD   AS 元店舗CD
			          FROM PO_掲示板回答_社外
			         WHERE PO_掲示板回答_社外.投稿番号 = :toukouCd{$i}
			           AND PO_掲示板回答_社外.回答先企業区分 =  :kubun{$i}
			           AND PO_掲示板回答_社外.回答先企業CD   =  :comCd{$i}
			           AND PO_掲示板回答_社外.回答先店舗CD   =  :brcCd{$i}
			       ) AS TBL_被投稿データ
			  LEFT JOIN
			       PO_掲示板ｽﾃｰﾀｽ_社外
			    ON TBL_被投稿データ.投稿番号    = PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号
			   AND TBL_被投稿データ.連番        = PO_掲示板ｽﾃｰﾀｽ_社外.連番
			   AND TBL_被投稿データ.元企業区分  = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元企業区分
			   AND TBL_被投稿データ.元企業CD    = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元企業CD
			   AND TBL_被投稿データ.元店舗CD    = PO_掲示板ｽﾃｰﾀｽ_社外.投稿元店舗CD
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 =  :kubun{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   =  :comCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   =  :brcCd{$i}
			 WHERE PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号 Is Null
SQL;

		$this->prepareWithData($sql, compact('toukouCd'))->executeSql();
	}

	/**
	 * 添付ファイル取得
	 * @param array $data
	 * @return array
	 */
	public function filedownloadGetFile($data) {

		$i = $this->i;

		//SQL構築(表示用リスト取得)
		$sql = <<< SQL
			SELECT
			  [ファイル名] AS ﾌｧｲﾙ名
			  , [フルパス]
			FROM
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			WHERE
			  [投稿番号] = :toukouCd{$i}
			  and [連番] = :seqNo{$i}
			  and [ファイル名] = :fileName{$i}
SQL;

		//プリペアドステートメント
		return $this->prepareAndBindValueArray($sql, $data)->selectFirstRow();
	}

	/**
	 * 掲示板から指定のデータを削除する
	 * @param array $data
	 * @throws AspitException
	 */
	public function deleteDeleteData($data) {

		$i = $this->i;

		$sql = <<< SQL
			SELECT
			  [回答ﾌﾗｸﾞ]
			FROM
			  [PO_掲示板回答_社外]
			WHERE
			  [投稿番号] = :hidToukouCd{$i}str
SQL;

		//プリペアドステートメント
		$cols = $this->prepareAndBindValueArray($sql, $data)->selectFirstCol();

		if (($cols[0] ?? 0) == 1) return false;

		$this->conn->beginTransaction();

		try {
			$sql = <<< SQL
			DELETE
			FROM
			[PO_掲示板新規_社外]
			WHERE
			[投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			//ファイルデータの削除
			$sql = <<< SQL
				SELECT [フルパス]
				FROM
				  [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
				WHERE [投稿番号] = :hidToukouCd{$i}str
SQL;
			// プリペアドステートメント
			$files = $this->prepareAndBindValueArray($sql, $data)->selectFirstCol();

			foreach($files as $file){
				if(file_exists(AspitPath::getPathOfFileServerUpload().$file)){
					unlink(AspitPath::getPathOfFileServerUpload().$file);
				}
			}

			$sql = <<< SQL
			DELETE
			FROM
			[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
			WHERE
			[投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();


			$sql = <<< SQL
			DELETE
			FROM
			[PO_掲示板投稿先_社外]
			WHERE
			[投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
			DELETE
			FROM
			[PO_掲示板ｽﾃｰﾀｽ_社外]
			WHERE
			[投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$this->conn->commit();

			return true;
		}catch (AspitException $e){
			$this->conn->rollBack();
			throw $e;
		}
	}

	/**
	 * 回答連番を取得する
	 * @param array $data
	 * @return array
	 */
	public function detailGetRenbanKaitou($data) {

		$i = $this->i;

		$sql = <<< SQL
			SELECT [PO_掲示板回答_社外].[連番]
				   ,[PO_掲示板回答_社外].[要回答ﾌﾗｸﾞ]
			  FROM [PO_掲示板新規_社外]
			  LEFT JOIN
				   [PO_掲示板回答_社外]
				ON [PO_掲示板新規_社外].[投稿番号] = [PO_掲示板回答_社外].[投稿番号]
			 WHERE [PO_掲示板新規_社外].[投稿番号] = :hidToukouCd{$i}str
			   AND [PO_掲示板回答_社外].[投稿番号] Is Not Null

SQL;
		if ($data['userType'] != '1') {
			$sql .= <<< SQL
			   AND (   [PO_掲示板新規_社外].[閲覧ﾌﾗｸﾞ] = 1
					OR (	[PO_掲示板回答_社外].[回答元企業区分] = :xintComType{$i}int
						AND [PO_掲示板回答_社外].[回答元企業CD]   = :comCd{$i}int
						AND [PO_掲示板回答_社外].[回答元店舗CD]   = :brcCd{$i}int
					   )
					OR (	[PO_掲示板回答_社外].[回答先企業区分] = :xintComType{$i}int
						AND [PO_掲示板回答_社外].[回答先企業CD]   = :comCd{$i}int
						AND [PO_掲示板回答_社外].[回答先店舗CD]   = :brcCd{$i}int
					   )
				   )

SQL;
		}
		$sql .= <<< SQL
			 ORDER BY
				   [PO_掲示板回答_社外].[連番]
SQL;

		// プリペアドステートメント
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	/**
	 * 回答の一覧を取得する
	 * @param array $data
	 * @return array
	 */
	public function detailGetKaitouList($data) {

		$i = $this->i;

		$sql = <<< SQL
			SELECT [PO_掲示板回答_社外].[連番]
				 , [PO_掲示板回答_社外].[階層CD]
				 , [TBL_投稿者名称].[名称]
				 , [PO_掲示板回答_社外].[更新日付]
				 , [PO_掲示板回答_社外].[回答日]
				 , CASE WHEN [PO_掲示板回答_社外].[更新日付] > [TBL_下位回答].[最古更新日時]
						THEN 1 ELSE 0
					END AS [日付赤字ﾌﾗｸﾞ]
				 , [PO_掲示板回答_社外].[ﾀｲﾄﾙ]
				 , [PO_掲示板回答_社外].[要回答ﾌﾗｸﾞ]
				 , [PO_掲示板回答_社外].[重要ﾌﾗｸﾞ]
				 , [PO_掲示板回答_社外].[内容]
				 , [PO_掲示板回答_社外].[添付ﾌﾗｸﾞ]
				 , [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ﾌｧｲﾙ名] AS ﾌｧｲﾙ名
				 , [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ファイルサイズ]
				 , [PO_掲示板回答_社外].[回答親連番]
				 , [PO_掲示板回答_社外].[回答対象連番]
				 , CASE WHEN (	[TBL_回答済み].[投稿番号] Is Null
							  AND [PO_掲示板回答_社外].[回答先企業区分] = :xintComType{$i}int
							  AND [PO_掲示板回答_社外].[回答先企業CD]   = :comCd{$i}int
							  AND [PO_掲示板回答_社外].[回答先店舗CD]   = :brcCd{$i}int
							  AND Convert(Varchar,ISNULL([PO_掲示板新規_社外].[回答期限日],GetDate()),111) >= Convert(Varchar,Getdate(),111)
							  AND :userType{$i}int <> 1
							 )
						THEN 1 ELSE 0
					END AS [回答可能ﾌﾗｸﾞ]
				 , CASE WHEN (	[PO_掲示板回答_社外].[回答元企業区分]   = :xintComType{$i}int
							  AND [PO_掲示板回答_社外].[回答元企業CD]   = :comCd{$i}int
							  AND [PO_掲示板回答_社外].[回答元店舗CD]   = :brcCd{$i}int
							  AND Convert(Varchar,ISNULL([PO_掲示板新規_社外].[回答期限日],GetDate()),111) >= Convert(Varchar,Getdate(),111)
							  AND :userType{$i}int <> 1
							 )
						THEN 1 ELSE 0
					END AS [修正可能ﾌﾗｸﾞ]
				 , CASE WHEN (	[PO_掲示板回答_社外].[回答元企業区分]   = :xintComType{$i}int
							  AND [PO_掲示板回答_社外].[回答元企業CD]   = :comCd{$i}int
							  AND [PO_掲示板回答_社外].[回答元店舗CD]   = :brcCd{$i}int
							 )
						THEN 1 ELSE 0
					END AS [自投稿ﾌﾗｸﾞ]
				 , CASE WHEN [TBL_回答済み].[投稿番号] Is Not Null
						THEN 1 ELSE 0
					END AS [被回答ﾌﾗｸﾞ]
				,  CASE WHEN [TBL_既読回答].[投稿番号] Is Null
						THEN 1 ELSE 0
					END AS [無関係ﾌﾗｸﾞ]
				,  ISNULL(TBL_既読回答.既読ﾌﾗｸﾞ, 0) AS 既読ﾌﾗｸﾞ
			  FROM [PO_掲示板新規_社外]
			  LEFT JOIN
				   [PO_掲示板回答_社外]
				ON [PO_掲示板新規_社外].[投稿番号] = [PO_掲示板回答_社外].[投稿番号]
			  LEFT JOIN
				   (
					SELECT 2 AS [企業区分]
					     , [M_仕入先].[仕入先CD] AS [企業CD]
					     , 0 AS [店舗CD]
					     , [M_仕入先].[仕入先略称] AS [名称]
					  FROM [M_仕入先]
					 UNION
					SELECT 2 AS [企業区分]
					     , [M_仕入先].[仕入先CD] AS [企業CD]
					     , [M_仕入先営業所].[営業所CD] AS [店舗CD]
					     , [M_仕入先].[仕入先略称] + [M_仕入先営業所].[営業所名称] AS [名称]
					  FROM [M_仕入先]
					  LEFT JOIN
					       [M_仕入先営業所]
					    ON [M_仕入先].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
					UNION
					SELECT 3 AS [企業区分]
					     , [M_企業].[企業CD] AS [企業CD]
					     , [M_店舗].[店舗CD] AS [店舗CD]
					     , [M_企業].[企業略称] + [M_店舗].[店舗名称] AS [名称]
					  FROM [M_企業]
					  LEFT JOIN
					       [M_店舗]
					    ON [M_企業].[企業CD] = [M_店舗].[企業CD]
					UNION
					SELECT 6 AS [企業区分]
					     , [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] AS [企業CD]
					     , 0 AS 店舗CD
					     , [M_ﾒｰｶｰ].[ﾒｰｶｰ名称] AS [名称]
					  FROM [M_ﾒｰｶｰ]
				   ) AS [TBL_投稿者名称]
				ON [PO_掲示板回答_社外].[回答元企業区分] = [TBL_投稿者名称].[企業区分]
			   AND [PO_掲示板回答_社外].[回答元企業CD]   = [TBL_投稿者名称].[企業CD]
			   AND [PO_掲示板回答_社外].[回答元店舗CD]   = [TBL_投稿者名称].[店舗CD]
			  LEFT JOIN
				   (SELECT [PO_掲示板回答_社外].[投稿番号]
						 , [PO_掲示板回答_社外].[連番]
						 , CASE WHEN [TBL_下位回答].[投稿番号] Is Null
								THEN '9999/99/99'
								ELSE MIN([TBL_下位回答].[更新日付])
							END AS [最古更新日時]
					  FROM [PO_掲示板回答_社外]
					  LEFT JOIN
						   [PO_掲示板回答_社外] AS [TBL_下位回答]
						ON [PO_掲示板回答_社外].[投稿番号]   = [TBL_下位回答].[投稿番号]
					   AND [PO_掲示板回答_社外].[回答親連番] = [TBL_下位回答].[回答親連番]
					   AND [PO_掲示板回答_社外].[階層CD]	 < [TBL_下位回答].[階層CD]
					 GROUP BY
						   [PO_掲示板回答_社外].[投稿番号]
						 , [PO_掲示板回答_社外].[連番]
						 , [TBL_下位回答].[投稿番号]
				   ) AS [TBL_下位回答]
				ON [PO_掲示板回答_社外].[投稿番号] = [TBL_下位回答].[投稿番号]
			   AND [PO_掲示板回答_社外].[連番]     = [TBL_下位回答].[連番]
			  LEFT JOIN (
					SELECT  投稿番号, 連番, 既読ﾌﾗｸﾞ
					  FROM
							 PO_掲示板ｽﾃｰﾀｽ_社外
				  	 WHERE
                          PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :kubun{$i}
                          AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comCd{$i}
                          AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brcCd{$i}
					) AS TBL_既読回答
	            ON [PO_掲示板回答_社外].[投稿番号]       = TBL_既読回答.投稿番号
	           AND [PO_掲示板回答_社外].[連番]           = TBL_既読回答.連番
			  LEFT JOIN
				   [PO_掲示板回答_社外] AS [TBL_回答済み]
				ON [PO_掲示板回答_社外].[投稿番号] = [TBL_回答済み].[投稿番号]
			   AND [PO_掲示板回答_社外].[連番]     = [TBL_回答済み].[回答対象連番]
			  LEFT JOIN
			       PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			    ON PO_掲示板回答_社外.投稿番号 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号
			   AND PO_掲示板回答_社外.連番 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.連番
			 WHERE [PO_掲示板新規_社外].[投稿番号] = :hidToukouCd{$i}str
			   AND [PO_掲示板回答_社外].[投稿番号] Is Not Null
SQL;
			if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
				$sql .= <<< SQL
			   AND (   PO_掲示板新規_社外.閲覧ﾌﾗｸﾞ = 1
			        OR (    PO_掲示板回答_社外.回答元企業区分 =  :kubun{$i}
			            AND PO_掲示板回答_社外.回答元企業CD   =  :comCd{$i}
			            AND PO_掲示板回答_社外.回答元店舗CD   =  :brcCd{$i}
			           )
			        OR (    PO_掲示板回答_社外.回答先企業区分 =  :kubun{$i}
			            AND PO_掲示板回答_社外.回答先企業CD   =  :comCd{$i}
			            AND PO_掲示板回答_社外.回答先店舗CD   =  :brcCd{$i}
			           )
			       )
SQL;
			}
			$sql .= <<< SQL
			 ORDER BY
				   [PO_掲示板新規_社外].[投稿番号] desc
				 , [PO_掲示板回答_社外].[回答親連番]
				 , [PO_掲示板回答_社外].[階層CD]
SQL;

		if ($data['selHyoujiKensuList'] != '0') {
			$data['hidHoziKensu'] = $data['selHyoujiKensuList'];
			$data['hidRcdNumber'] = $data['selHyoujiKensuList'] * ($data['hidPageNo'] - 1);
			$sql .= <<< SQL
			OFFSET :hidRcdNumber{$i}int ROWS FETCH NEXT :hidHoziKensu{$i}int ROWS ONLY
SQL;
		}

		// プリペアドステートメント
		return $this->prepareWithData($sql, $data)->selectArrayData();
	}

	/**
	 * 添付ファイル取得
	 * @param array $data
	 * @return array
	 */
	public function filedownloadKaitoGetFile($data) {

		$i = $this->i;

		//SQL構築(表示用リスト取得)
		$sql = <<< SQL
		SELECT [添付ﾌｧｲﾙ]
		FROM [PO_掲示板回答_社外]
		WHERE [投稿番号] = :hidToukouCd{$i}str
		  AND [連番] = :hidSeqNo{$i}str
SQL;

		//プリペアドステートメント
		return $this->prepareAndBindValueArray($sql, $data)->selectFirstRow();
	}

	/**
	 * 投稿先の一覧を取得する
	 * @param array $data
	 * @return array
	 */
	public function sendListGetToukousakiList($data) {

		$i = $this->i;

		$sql = <<< SQL
			SELECT
			    [TBL_取引先].[企業CD]
			  , [TBL_取引先].[企業名称]
			  , [TBL_取引先].[店舗CD]
			  , [TBL_取引先].[店舗名称]
			  , CASE
				WHEN [TBL_回答済み].[回答元企業区分] Is Not Null
				  THEN 1
				ELSE 0
				END AS [回答済みﾌﾗｸﾞ]
			  , CASE
				WHEN [TBL_既読].[投稿先企業区分] Is Not Null
				  THEN 1
				ELSE 0
				END AS [閲覧済みﾌﾗｸﾞ]
			FROM
			  (
				SELECT
				  [TBL_取引先].*
				FROM
				  (

SQL;

		$sql .= $this->commonGetSqlInlineTableRelationalClient($data['userType'] , $data['comCd'] , $data['brcCd'] , 1, 0, $this->i);

		$sql .= <<< SQL

				  ) AS [TBL_取引先]

SQL;

		if ($data['xintComType'] == '2' || $data['xintComType'] == '3') {
			$sql .= <<< SQL
				  LEFT JOIN [M_店舗詳細]
					ON [TBL_取引先].[企業CD] = [M_店舗詳細].[企業CD]
					AND [TBL_取引先].[店舗CD] = [M_店舗詳細].[店舗CD]
					AND [TBL_取引先].[企業区分] = 3
				  LEFT JOIN [M_企業修正]
					ON [TBL_取引先].[企業CD] = [M_企業修正].[企業CD]
					AND [TBL_取引先].[企業区分] = 3
				WHERE
				  (
					CASE
					  WHEN [M_店舗詳細].[aspitデータ終了日付] <> '9999/99/99'
						THEN CONVERT(
						VARCHAR
						, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付])
						, 111
					  )
					  ELSE '9999/99/99'
					  END
				  ) >= Convert(Varchar, GetDate(), 111)
SQL;
		}

		$sql .= <<< SQL
			) AS [TBL_取引先]
			  LEFT JOIN (
				SELECT
				  [PO_掲示板投稿先_社外].[投稿先企業区分]
				FROM
				  [PO_掲示板投稿先_社外]
				WHERE
				  [投稿番号] = :hidToukouCd{$i}str
				  AND [投稿先企業CD] = 999999999
				  AND [投稿先店舗CD] = 99999
			  ) [TBL_ALL企業]
				ON [TBL_取引先].[企業区分] = [TBL_ALL企業].[投稿先企業区分]
			  LEFT JOIN (
				SELECT
				  [投稿先企業区分]
				  , [投稿先企業CD]
				FROM
				  [PO_掲示板投稿先_社外]
				WHERE
				  [投稿番号] = :hidToukouCd{$i}str
				  AND [投稿先企業CD] <> 999999999
				  AND [投稿先店舗CD] = 99999
			  ) [TBL_ALL店舗]
				ON [TBL_取引先].[企業区分] = [TBL_ALL店舗].[投稿先企業区分]
				AND [TBL_取引先].[企業CD] = [TBL_ALL店舗].[投稿先企業CD]
			  LEFT JOIN (
				SELECT
				  [投稿先企業区分]
				  , [投稿先企業CD]
				  , [投稿先店舗CD]
				FROM
				  [PO_掲示板投稿先_社外]
				WHERE
				  [投稿番号] = :hidToukouCd{$i}str
				  AND [投稿先企業CD] <> 999999999
				  AND [投稿先店舗CD] <> 99999
			  ) [TBL_個別]
				ON [TBL_取引先].[企業区分] = [TBL_個別].[投稿先企業区分]
				AND [TBL_取引先].[企業CD] = [TBL_個別].[投稿先企業CD]
				AND [TBL_取引先].[店舗CD] = [TBL_個別].[投稿先店舗CD]
			  LEFT JOIN (
				SELECT
				  [回答元企業区分]
				  , [回答元企業CD]
				  , [回答元店舗CD]
				FROM
				  [PO_掲示板回答_社外]
				WHERE
				  [投稿番号] = :hidToukouCd{$i}str
				  AND [回答対象連番] = 0
				  AND [回答先企業区分] = :xintComType{$i}int
				  AND [回答先企業CD] = :comCd{$i}int
				  AND [回答先店舗CD] = :brcCd{$i}int
			  ) AS [TBL_回答済み]
				ON [TBL_取引先].[企業区分] = [TBL_回答済み].[回答元企業区分]
			   AND [TBL_取引先].[企業CD]   = [TBL_回答済み].[回答元企業CD]
			   AND [TBL_取引先].[店舗CD]   = [TBL_回答済み].[回答元店舗CD]
			  LEFT JOIN
				   (SELECT [投稿先企業区分]
						 , [投稿先企業CD]
						 , [投稿先店舗CD]
					  FROM [PO_掲示板ｽﾃｰﾀｽ_社外]
					 WHERE [投稿番号]	   = :hidToukouCd{$i}str
					   AND [連番]		   = 0
					   AND [投稿元企業区分] =  :xintComType{$i}int
					   AND [投稿元企業CD]   = :comCd{$i}int
					   AND [投稿元店舗CD]   = :brcCd{$i}int
					   AND [既読ﾌﾗｸﾞ]	   = 1
				   ) AS [TBL_既読]
				ON [TBL_取引先].[企業区分] = [TBL_既読].[投稿先企業区分]
			   AND [TBL_取引先].[企業CD]   = [TBL_既読].[投稿先企業CD]
			   AND [TBL_取引先].[店舗CD]   = [TBL_既読].[投稿先店舗CD]
			 WHERE (   [TBL_ALL企業].[投稿先企業区分] Is Not Null
					OR [TBL_ALL店舗].[投稿先企業区分] Is Not Null
					OR [TBL_個別].[投稿先企業区分] Is Not Null
				   )

SQL;

		if ($data['chkUnReaded'] == 1) {
			//未読
			$sql .= <<< SQL
			  AND [TBL_既読].[投稿先企業区分] Is Null

SQL;

		}
		if ($data['apblnUnAnswered'] == 1) {
			//未回答
			$sql .= <<< SQL
			  AND [TBL_回答済み].[回答元企業区分] Is Null
SQL;
		}
		$this->logger->debug("SQL = [" . $sql . "]");

		// プリペアドステートメント
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	/**
	 * 関連取引先一覧のテーブル作成用SQL文字列を返却する
	 * @param array $data
	 * @return string
	 */
	private function sendListGetSqlInlineTable_RelationalClient2($data) {

		$i = $this->i;

		$xSqlMaker = "";
		$xSqlKigyo = "";
		$xSqlShiire = "";

		if ($data['xintComType'] == 2) {
			//ユーザのセッション情報の企業区分値 2：仕入先の場合　
			$xSqlMaker = <<< SQL
				SELECT 6					  AS [企業区分]
					 , [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] AS [企業CD]
					 , 0					  AS [店舗CD]
					 , [M_ﾒｰｶｰ].[ﾒｰｶｰ名称]	  AS [企業名称]
					 , ''					  AS [店舗名称]
				  FROM [M_ﾒｰｶｰ仕入先]
				 INNER JOIN
					   [M_ﾒｰｶｰ]
					ON [M_ﾒｰｶｰ仕入先].[ASPITﾒｰｶｰCD]  = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]
				 WHERE [M_ﾒｰｶｰ仕入先].[関連仕入先CD] = :comCd{$i}int

SQL;

			if ($data['brcCd'] == 0) {
				//営業所指定無し
				$xSqlKigyo = <<< SQL
					SELECT 3				   AS [企業区分]
						 , [M_企業].[企業CD]   AS [企業CD]
						 , [M_店舗].[店舗CD]   AS [店舗CD]
						 , [M_企業].[企業略称] AS [企業名称]
						 , [M_店舗].[店舗名称] AS [店舗名称]
					  FROM [M_企業選択]
					 INNER JOIN
						   [M_企業仕入先]
						ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]
					   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
					 INNER JOIN
						   [M_企業]
						ON [M_企業仕入先].[企業CD] = [M_企業].[企業CD]
					 INNER JOIN
						   [M_店舗]
						ON [M_企業].[企業CD]       = [M_店舗].[企業CD]
					 WHERE [M_企業選択].[仕入先CD] = :comCd{$i}int
					   AND [M_店舗].[店舗区分]     = 1
					 UNION
					SELECT 3				   AS [企業区分]
						 , [M_企業].[企業CD]   AS [企業CD]
						 , [M_店舗].[店舗CD]   AS [店舗CD]
						 , [M_企業].[企業略称] AS [企業名称]
						 , [M_店舗].[店舗名称] AS [店舗名称]
					  FROM [M_企業選択]
					 INNER JOIN
						   [M_企業仕入先]
						ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]
					   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
					 INNER JOIN
						   [M_店舗仕入先選択]
						ON [M_企業仕入先].[企業CD]   = [M_店舗仕入先選択].[企業CD]
					   AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
					 INNER JOIN
						   [M_企業]
						ON [M_企業仕入先].[企業CD] = [M_企業].[企業CD]
					 INNER JOIN
						   [M_店舗]
						ON [M_企業].[企業CD]           = [M_店舗].[企業CD]
					   AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
					 WHERE [M_企業選択].[仕入先CD]     = :comCd{$i}int
					   AND [M_店舗].[店舗区分] <> 1

SQL;
			} else {
				//営業所指定有り
				$xSqlKigyo = <<< SQL
					SELECT 3				   AS [企業区分]
						 , [M_企業].[企業CD]   AS [企業CD]
						 , [M_店舗].[店舗CD]   AS [店舗CD]
						 , [M_企業].[企業略称] AS [企業名称]
						 , [M_店舗].[店舗名称] AS [店舗名称]
					  FROM [M_企業選択]
					 INNER JOIN
						   [M_企業仕入先]
						ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]
					   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
					 INNER JOIN
						   [M_仕入先営業所]
						ON [M_企業選択].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
					 INNER JOIN
						   [M_仕入先営業所設定]
						ON [M_仕入先営業所].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
					   AND [M_仕入先営業所].[営業所CD] = [M_仕入先営業所設定].[営業所CD]
					 INNER JOIN
						   [M_店舗仕入先選択]
						ON [M_仕入先営業所設定].[企業CD]   = [M_店舗仕入先選択].[企業CD]
					   AND [M_仕入先営業所設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
					   AND [M_仕入先営業所設定].[店舗CD]   = [M_店舗仕入先選択].[店舗CD]
					 INNER JOIN
						   [M_企業]
						ON [M_企業選択].[企業CD] = [M_企業].[企業CD]
					 INNER JOIN
						   [M_店舗]
						ON [M_企業].[企業CD]               = [M_店舗].[企業CD]
					   AND [M_仕入先営業所設定].[店舗CD]   = [M_店舗].[店舗CD]
					 WHERE [M_企業選択].[仕入先CD]         = :comCd{$i}int
					   AND [M_仕入先営業所設定].[営業所CD] = :brcCd{$i}int
					 UNION
					SELECT 3				   AS [企業区分]
						 , [M_企業].[企業CD]   AS [企業CD]
						 , [M_店舗].[店舗CD]   AS [店舗CD]
						 , [M_企業].[企業略称] AS [企業名称]
						 , [M_店舗].[店舗名称] AS [店舗名称]
					  FROM [M_企業選択]
					 INNER JOIN
						   [M_企業仕入先]
						ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]
					   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
					 INNER JOIN
						   [M_企業]
						ON [M_企業仕入先].[企業CD] = [M_企業].[企業CD]
					 INNER JOIN
						   [M_店舗]
						ON [M_企業].[企業CD]       = [M_店舗].[企業CD]
					 WHERE [M_企業選択].[仕入先CD] = :comCd{$i}int
					   AND [M_店舗].[店舗区分]     = 1

SQL;
			}
		}

		if ($data['xintComType'] == 3) {
			//ユーザのセッション情報の企業区分値 3：本部の場合
			$xSqlKigyo = <<< SQL
				SELECT 3				   AS [企業区分]
					 , [M_企業].[企業CD]   AS [企業CD]
					 , [M_店舗].[店舗CD]   AS [店舗CD]
					 , [M_企業].[企業略称] AS [企業名称]
					 , [M_店舗].[店舗名称] AS [店舗名称]
				  FROM [M_企業]
				 INNER JOIN
					   [M_店舗]
					ON [M_企業].[企業CD]   = [M_店舗].[企業CD]
				 WHERE [M_店舗].[店舗区分] = 1
				   AND [M_企業].[企業CD] IN
						(
							SELECT [M_店舗].[企業CD]
							  FROM [M_店舗]
							 WHERE [M_店舗].[FCｵｰﾅｰ企業CD] = :comCd{$i}int
							    OR [M_店舗].[FCｻﾞｰ企業CD]  = :comCd{$i}int
						UNION
							SELECT [M_店舗].[FCｵｰﾅｰ企業CD]
							  FROM [M_店舗]
							 WHERE [M_店舗].[企業CD] = :comCd{$i}int
						UNION
							SELECT [M_店舗].[FCｻﾞｰ企業CD]
							  FROM [M_店舗]
							 WHERE [M_店舗].[企業CD] = :comCd{$i}int
						)

SQL;
			$xSqlShiire = <<< SQL
				SELECT 2					   AS [企業区分]
					 , [M_仕入先].[仕入先CD]   AS [企業CD]
					 , 0					   AS [店舗CD]
					 , [M_仕入先].[仕入先略称] AS [企業名称]
					 , ''					   AS [店舗名称]
				  FROM [M_企業選択]
				 INNER JOIN
					   [M_企業仕入先]
					ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]
				   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
				 INNER JOIN
					   [M_仕入先]
					ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
				 WHERE [M_企業選択].[企業CD]     = :comCd{$i}int
				 UNION
				SELECT 2							 AS [企業区分]
					 , [M_仕入先].[仕入先CD]		 AS [企業CD]
					 , [M_仕入先営業所].[営業所CD]	 AS [店舗CD]
					 , [M_仕入先].[仕入先略称]		 AS [企業名称]
					 , [M_仕入先営業所].[営業所名称] AS [店舗名称]
				  FROM [M_企業選択]
				 INNER JOIN
					   [M_企業仕入先]
					ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]
				   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
				 INNER JOIN
					   [M_仕入先]
					ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
				 INNER JOIN
					   [M_仕入先営業所]
					ON [M_仕入先].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
				 WHERE [M_企業選択].[企業CD] = :comCd{$i}int

SQL;
		}

		if ($data['xintComType'] == 4) {
			//ユーザのセッション情報の企業区分値 4：企業（店舗）の場合
			$xSqlShiire = <<< SQL
				SELECT 2					   AS [企業区分]
					 , [M_仕入先].[仕入先CD]   AS [企業CD]
					 , 0					   AS [店舗CD]
					 , [M_仕入先].[仕入先略称] AS [企業名称]
					 , ''					   AS [店舗名称]
				  FROM [M_企業選択]
				 INNER JOIN
					   [M_企業仕入先]
					ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]
				   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
				 INNER JOIN
					   [M_店舗仕入先選択]
					ON [M_企業仕入先].[企業CD]   = [M_店舗仕入先選択].[企業CD]
				   AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
				 INNER JOIN
					   [M_仕入先]
					ON [M_店舗仕入先選択].[仕入先CD] = [M_仕入先].[仕入先CD]
				  LEFT JOIN
					   [M_仕入先営業所設定]
					ON [M_店舗仕入先選択].[企業CD]   = [M_仕入先営業所設定].[企業CD]
				   AND [M_店舗仕入先選択].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
				   AND [M_店舗仕入先選択].[店舗CD]   = [M_仕入先営業所設定].[店舗CD]
				 WHERE [M_店舗仕入先選択].[企業CD]   = :comCd{$i}int
				   AND [M_店舗仕入先選択].[店舗CD]   = :brcCd{$i}int
				 UNION
				SELECT 2							 AS [企業区分]
					 , [M_仕入先].[仕入先CD]		 AS [企業CD]
					 , [M_仕入先営業所].[営業所CD]   AS [店舗CD]
					 , [M_仕入先].[仕入先略称]	     AS [企業名称]
					 , [M_仕入先営業所].[営業所名称] AS [店舗名称]
				  FROM [M_企業選択]
				 INNER JOIN
					   [M_企業仕入先]
					ON [M_企業選択].[企業CD]   = [M_企業仕入先].[企業CD]
				   AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
				 INNER JOIN
					   [M_店舗仕入先選択]
					ON [M_企業仕入先].[企業CD]   = [M_店舗仕入先選択].[企業CD]
				   AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
				 INNER JOIN
					   [M_仕入先営業所設定]
					ON [M_店舗仕入先選択].[企業CD]   = [M_仕入先営業所設定].[企業CD]
				   AND [M_店舗仕入先選択].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
				   AND [M_店舗仕入先選択].[店舗CD]   = [M_仕入先営業所設定].[店舗CD]
				 INNER JOIN
					   [M_仕入先]
					ON [M_仕入先営業所設定].[仕入先CD] = [M_仕入先].[仕入先CD]
				 INNER JOIN
					   [M_仕入先営業所]
					ON [M_仕入先].[仕入先CD]           = [M_仕入先営業所].[仕入先CD]
				   AND [M_仕入先営業所設定].[営業所CD] = [M_仕入先営業所].[営業所CD]
				 WHERE [M_店舗仕入先選択].[企業CD]     = :comCd{$i}int
				   AND [M_店舗仕入先選択].[店舗CD]     = :brcCd{$i}int

SQL;
		}

		$xSql = $xSqlKigyo;
		if ($xSqlShiire != "" && $xSql != "") {
			$xSql .= " UNION ";
		}
		$xSql .= $xSqlShiire;
		if ($xSqlMaker != "" && $xSql != "") {
			$xSql .= " UNION ";
		}
		$xSql .= $xSqlMaker;
$this->logger->debug("xSql = [" . $xSql . "]");

		return $xSql;
	}

	/**
	 * 回答データ１レコードの取得
	 * @param array $data
	 * @return array
	 */
	public function henshinDelGetKaitouDataSingleRecord($data) {

		$i = $this->i;

		$sql = <<< SQL
			SELECT
				 [PO_掲示板回答_社外].[投稿番号]
				,[PO_掲示板回答_社外].[連番]
				,[PO_掲示板回答_社外].[ﾀｲﾄﾙ]
				,[TBL_投稿者名称].[名称] AS [回答者名称]
				,[PO_掲示板回答_社外].[重要ﾌﾗｸﾞ]
				,[M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ]
				,[PO_掲示板回答_社外].[更新日付]
				,CASE WHEN [PO_掲示板回答_社外].[更新日付] > [TBL_下位回答].[最古更新日時]
					THEN 1 ELSE 0
				END AS [日付赤字ﾌﾗｸﾞ]
				,[PO_掲示板回答_社外].[回答日]
				,[PO_掲示板回答_社外].[要回答ﾌﾗｸﾞ]
				,format([PO_掲示板回答_社外].[回答日], 'yyyy年MM月dd日 HH時mm分') as [変換済回答日]
				,[PO_掲示板回答_社外].[内容]
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ファイル名] as 'ﾌｧｲﾙ名'
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ファイルサイズ] as 'ファイルサイズ'
			FROM [PO_掲示板回答_社外]
			INNER JOIN [M_ユーザ]
			   ON [PO_掲示板回答_社外].[ﾕｰｻﾞID] = [M_ユーザ].[ﾕｰｻﾞID]
			  AND [PO_掲示板回答_社外].[回答元企業CD] = [M_ユーザ].[企業CD]
			  AND [PO_掲示板回答_社外].[回答元店舗CD] = [M_ユーザ].[店舗CD]
		     LEFT JOIN [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
		       ON [PO_掲示板回答_社外].[投稿番号] = [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[投稿番号]
			  AND [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[連番] = [PO_掲示板回答_社外].[連番]
			 LEFT JOIN
				(
					SELECT 2 AS [企業区分]
						, [M_仕入先].[仕入先CD] AS [企業CD]
						, 0 AS [店舗CD]
						, [M_仕入先].[仕入先略称] AS [名称]
					FROM [M_仕入先]
					UNION
					SELECT 2 AS [企業区分]
						, [M_仕入先].[仕入先CD] AS [企業CD]
						, [M_仕入先営業所].[営業所CD] AS [店舗CD]
						, [M_仕入先].[仕入先略称] + [M_仕入先営業所].[営業所名称] AS [名称]
					FROM [M_仕入先]
					LEFT JOIN
						[M_仕入先営業所]
						ON [M_仕入先].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
					UNION
					SELECT 3 AS [企業区分]
						, [M_企業].[企業CD] AS [企業CD]
						, [M_店舗].[店舗CD] AS [店舗CD]
						, [M_企業].[企業略称] + [M_店舗].[店舗名称] AS [名称]
					FROM [M_企業]
					LEFT JOIN
						[M_店舗]
						ON [M_企業].[企業CD] = [M_店舗].[企業CD]
					UNION
					SELECT 6 AS [企業区分]
						, [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] AS [企業CD]
						, 0 AS [店舗CD]
						, [M_ﾒｰｶｰ].[ﾒｰｶｰ名称] AS [名称]
					FROM [M_ﾒｰｶｰ]
				) AS [TBL_投稿者名称]
			   ON [PO_掲示板回答_社外].[回答元企業区分] = [TBL_投稿者名称].[企業区分]
			  AND [PO_掲示板回答_社外].[回答元企業CD]   = [TBL_投稿者名称].[企業CD]
			  AND [PO_掲示板回答_社外].[回答元店舗CD]   = [TBL_投稿者名称].[店舗CD]
			 LEFT JOIN
				(
					SELECT [PO_掲示板回答_社外].[投稿番号]
						 , [PO_掲示板回答_社外].[連番]
						 , CASE WHEN [TBL_下位回答].[投稿番号] Is Null
								THEN '9999/99/99'
								ELSE MIN([TBL_下位回答].[更新日付])
							END AS [最古更新日時]
					FROM [PO_掲示板回答_社外]
					LEFT JOIN [PO_掲示板回答_社外] AS [TBL_下位回答]
					  ON [PO_掲示板回答_社外].[投稿番号]   = [TBL_下位回答].[投稿番号]
					 AND [PO_掲示板回答_社外].[回答親連番] = [TBL_下位回答].[回答親連番]
					 AND [PO_掲示板回答_社外].[階層CD]	 < [TBL_下位回答].[階層CD]
					GROUP BY
						[PO_掲示板回答_社外].[投稿番号]
						, [PO_掲示板回答_社外].[連番]
						, [TBL_下位回答].[投稿番号]
				) AS [TBL_下位回答]
			   ON [PO_掲示板回答_社外].[投稿番号] = [TBL_下位回答].[投稿番号]
			  AND [PO_掲示板回答_社外].[連番]     = [TBL_下位回答].[連番]
			WHERE [PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
			  AND [PO_掲示板回答_社外].[連番] = :hidSeqNo{$i}str
SQL;

		// プリペアドステートメント
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	/**
	 * 回答ﾌﾗｸﾞを取得する
	 * @param array $data
	 * @return string
	 */
	public function henshinDelGetKaitouFlagString($data) {

		$i = $this->i;

		$sql = <<< SQL
			SELECT
			  [回答ﾌﾗｸﾞ]
			FROM
			  [PO_掲示板回答_社外]
			WHERE [投稿番号] = :hidToukouCd{$i}str
			  AND [連番] = :hidSeqNo{$i}str
SQL;

		// プリペアドステートメント
		return $this->prepareAndBindValueArray($sql, $data)->selectFirstData();
	}

	/**
	 * 回答を削除する
	 * @param array $data
	 * @throws AspitException
	 */
	public function deleteKaitou($data) {

		$i = $this->i;

		$this->conn->beginTransaction();

		try {
			//削除する回答データの回答対象の回答ﾌﾗｸﾞを０にする
			$sql = <<< SQL
				UPDATE [PO_掲示板回答_社外]
				   SET [回答ﾌﾗｸﾞ] = 0
				WHERE [投稿番号] = :hidToukouCd{$i}str
				  AND [連番] = (
				    SELECT
				      [回答対象連番]
				    FROM
				      [PO_掲示板回答_社外]
				    WHERE [投稿番号] = :hidToukouCd{$i}str
				      AND [連番] = :hidSeqNo{$i}str
				  )
SQL;
			// プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
				UPDATE [PO_掲示板ｽﾃｰﾀｽ_社外]
				SET
				  [PO_掲示板ｽﾃｰﾀｽ_社外].[回答ﾌﾗｸﾞ] = 0
				FROM
				  [PO_掲示板ｽﾃｰﾀｽ_社外]
				  LEFT JOIN [PO_掲示板回答_社外]
				    ON [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号]       = [PO_掲示板回答_社外].[投稿番号]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[連番]           = [PO_掲示板回答_社外].[回答対象連番]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿元企業区分] = [PO_掲示板回答_社外].[回答先企業区分]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿元企業CD]   = [PO_掲示板回答_社外].[回答先企業CD]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿元店舗CD]   = [PO_掲示板回答_社外].[回答先店舗CD]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業区分] = [PO_掲示板回答_社外].[回答元企業区分]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先企業CD]   = [PO_掲示板回答_社外].[回答元企業CD]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿先店舗CD]   = [PO_掲示板回答_社外].[回答元店舗CD]
				WHERE [PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号] = :hidToukouCd{$i}str
				  AND [PO_掲示板回答_社外].[連番] = :hidSeqNo{$i}str
SQL;
			// プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			//回答データの削除
			$sql = <<< SQL
				DELETE
				FROM
				  [PO_掲示板回答_社外]
				WHERE [投稿番号] = :hidToukouCd{$i}str
				  AND [連番] = :hidSeqNo{$i}str
SQL;
			// プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			//ファイルデータの削除
			$sql = <<< SQL
				SELECT [フルパス]
				FROM
				  [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
				WHERE [投稿番号] = :hidToukouCd{$i}str
				  AND [連番] = :hidSeqNo{$i}str
SQL;
			// プリペアドステートメント
			$files = $this->prepareAndBindValueArray($sql, $data)->selectFirstCol();

			foreach($files as $file){
				if(file_exists(AspitPath::getPathOfFileServerUpload().$file)){
					unlink(AspitPath::getPathOfFileServerUpload().$file);
				}
			}
			//回答ﾌｧｲﾙの削除
			$sql = <<< SQL
				DELETE
				FROM
				  [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
				WHERE [投稿番号] = :hidToukouCd{$i}str
				  AND [連番] = :hidSeqNo{$i}str
SQL;
			// プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();



			//回答ｽﾃｰﾀｽの削除
			$sql = <<< SQL
				DELETE
				FROM
				  [PO_掲示板ｽﾃｰﾀｽ_社内]
				WHERE [投稿番号] = :hidToukouCd{$i}str
				  AND [連番] = :hidSeqNo{$i}str
SQL;
			// プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();


			$this->conn->commit();
		}catch (AspitException $e){
			$this->conn->rollBack();
			throw $e;
		}
	}

	/**
	 * (社外掲示板返信画面)掲示板情報取得
	 * @param array $data
	 * @return array
	 */
	public function kaitouGetBbsInfomations($data): array {

		$aspitSession = $this->getAspitSession();

		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] = $aspitSession->logonBrcCode();
		$data['xintComType'] = $aspitSession->logonUserType();
		if ($data['xintComType'] == UserType::TENPO) {
			$data['xintComType'] = UserType::HONBU;
		}

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		$xSql = <<< SQL
			SELECT [TBL_投稿者名称].[名称]
				, IsNull([PO_掲示板新規_社外].[ﾒｰﾙｱﾄﾞﾚｽ], '') AS [ﾒｰﾙｱﾄﾞﾚｽ]
				, Convert(Varchar, [PO_掲示板新規_社外].[投稿日], 120) AS [投稿日]
				, [PO_掲示板新規_社外].[ﾀｲﾄﾙ]
				, [PO_掲示板新規_社外].[要回答ﾌﾗｸﾞ]
				, [PO_掲示板新規_社外].[重要ﾌﾗｸﾞ]
				, [PO_掲示板新規_社外].[内容]
				, Convert(Varchar, [PO_掲示板新規_社外].[回答期限日], 120) AS [回答期限日]
				, [PO_掲示板新規_社外].[掲載期間開始日]
				, [PO_掲示板新規_社外].[掲載期間終了日]
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ファイル名] as 'ﾌｧｲﾙ名'
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ファイルサイズ] as 'ファイルサイズ'
				, CASE WHEN [PO_掲示板新規_社外].[添付ﾌﾗｸﾞ] <> 0
						THEN 1 ELSE 0
					END AS [添付ﾌｧｲﾙ存在ﾌﾗｸﾞ]
				, CASE WHEN (   [PO_掲示板新規_社外].[企業区分] = :xintComType{$i}int
							AND [PO_掲示板新規_社外].[企業CD]   = :comCd{$i}int
							AND [PO_掲示板新規_社外].[店舗CD]   = :brcCd{$i}int

							)
						THEN 1 ELSE 0
					END AS [自投稿ﾌﾗｸﾞ]
				, CASE WHEN (   (  [PO_掲示板新規_社外].[企業区分] <>  :xintComType{$i}int
								OR [PO_掲示板新規_社外].[企業CD]   <> :comCd{$i}int
								OR [PO_掲示板新規_社外].[店舗CD]   <> :brcCd{$i}int

								)
							AND [TBL_自回答].[投稿番号] Is Null
							AND Convert(Varchar,ISNULL([PO_掲示板新規_社外].[回答期限日],GetDate()),111) >= Convert(Varchar,Getdate(),111)
							AND :xintComType{$i}int <> 1
							)
						THEN 1 ELSE 0
					END AS [回答可能ﾌﾗｸﾞ]
				, CASE WHEN (   [PO_掲示板新規_社外].[企業区分] =  :xintComType{$i}int
							AND [PO_掲示板新規_社外].[企業CD]   = :comCd{$i}int
							AND [PO_掲示板新規_社外].[店舗CD]   = :brcCd{$i}int

							AND :xintComType{$i}int <> 1
							)
						THEN 1 ELSE 0
					END AS [修正可能ﾌﾗｸﾞ]
				, CASE WHEN [TBL_被回答].[投稿番号] Is Not Null
						THEN 1 ELSE 0
					END AS [被回答ﾌﾗｸﾞ]
			FROM [PO_掲示板新規_社外]
			LEFT JOIN
				(
					SELECT 2 AS [企業区分]
					     , [M_仕入先].[仕入先CD] AS [企業CD]
					     , 0 AS [店舗CD]
					     , [M_仕入先].[仕入先略称] AS [名称]
					  FROM [M_仕入先]
					 UNION
					SELECT 2 AS [企業区分]
					     , [M_仕入先].[仕入先CD] AS [企業CD]
					     , [M_仕入先営業所].[営業所CD] AS [店舗CD]
					     , [M_仕入先].[仕入先略称] + [M_仕入先営業所].[営業所名称] AS [名称]
					  FROM [M_仕入先]
					  LEFT JOIN
					       [M_仕入先営業所]
					    ON [M_仕入先].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
					UNION
					SELECT 3 AS [企業区分]
					     , [M_企業].[企業CD] AS [企業CD]
					     , [M_店舗].[店舗CD] AS [店舗CD]
					     , [M_企業].[企業略称] + [M_店舗].[店舗名称] AS [名称]
					  FROM [M_企業]
					  LEFT JOIN
					       [M_店舗]
					    ON [M_企業].[企業CD] = [M_店舗].[企業CD]
					UNION
					SELECT 6 AS [企業区分]
					     , [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] AS [企業CD]
					     , 0 AS [店舗CD]
					     , [M_ﾒｰｶｰ].[ﾒｰｶｰ名称] AS [名称]
					  FROM [M_ﾒｰｶｰ]
				) AS [TBL_投稿者名称]
				ON [PO_掲示板新規_社外].[企業区分] = [TBL_投稿者名称].[企業区分]
			AND [PO_掲示板新規_社外].[企業CD]   = [TBL_投稿者名称].[企業CD]
			AND [PO_掲示板新規_社外].[店舗CD]   = [TBL_投稿者名称].[店舗CD]
			LEFT JOIN
				(SELECT DISTINCT [投稿番号]
					FROM [PO_掲示板回答_社外]
					WHERE [PO_掲示板回答_社外].[階層CD] = 1
					AND [PO_掲示板回答_社外].[回答元企業区分] = :xintComType{$i}int
					AND [PO_掲示板回答_社外].[回答元企業CD]   = :comCd{$i}int
					AND [PO_掲示板回答_社外].[回答元店舗CD]   = :brcCd{$i}int

					AND [PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
				) [TBL_自回答]
				ON [PO_掲示板新規_社外].[投稿番号] = [TBL_自回答].[投稿番号]
			LEFT JOIN
				(SELECT DISTINCT [投稿番号]
					FROM [PO_掲示板回答_社外]
					WHERE [PO_掲示板回答_社外].[階層CD] = 1
					AND [PO_掲示板回答_社外].[回答先企業区分] = :xintComType{$i}int
					AND [PO_掲示板回答_社外].[回答先企業CD]   = :comCd{$i}int
					AND [PO_掲示板回答_社外].[回答先店舗CD]   = :brcCd{$i}int

					AND [PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
				) [TBL_被回答]
				ON [PO_掲示板新規_社外].[投稿番号] = [TBL_被回答].[投稿番号]
			  LEFT JOIN
			       PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			    ON PO_掲示板新規_社外.投稿番号 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号
			   AND PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.連番 = 0
			WHERE [PO_掲示板新規_社外].[投稿番号] = :hidToukouCd{$i}str
SQL;

		// SQLの実行
		return $this->prepareAndBindValueArray($xSql, $data)->selectArrayData();
	}

	/**
	 * (社外掲示板返信画面)回答情報取得
	 * @param array $data
	 * @return array
	 */
	public function kaitouGetKaitouInfomations($data): array {

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		$xSql = <<< SQL
			SELECT
				[PO_掲示板回答_社外].[連番]
				, [PO_掲示板回答_社外].[階層CD]
				, [PO_掲示板回答_社外].[ﾀｲﾄﾙ]
				, [TBL_投稿者名称].[名称] AS [回答者名称]
				, [PO_掲示板回答_社外].[回答日]
				, [PO_掲示板回答_社外].[内容]
				, [PO_掲示板回答_社外].[要回答ﾌﾗｸﾞ]
				, [PO_掲示板回答_社外].[重要ﾌﾗｸﾞ]
				, [PO_掲示板回答_社外].[更新日付]
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ファイル名] as 'ﾌｧｲﾙ名'
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ファイルサイズ] as 'ファイルサイズ'
				, [M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ]
			FROM
				[PO_掲示板回答_社外]
				LEFT JOIN [M_ユーザ]
					ON [PO_掲示板回答_社外].[ユーザID] = [M_ユーザ].[ユーザID]
				LEFT JOIN
					PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
					ON PO_掲示板回答_社外.投稿番号 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.投稿番号
				AND PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外.連番 = PO_掲示板回答_社外.連番
				LEFT JOIN
					(
						SELECT 2 AS [企業区分]
							, [M_仕入先].[仕入先CD] AS [企業CD]
							, 0 AS [店舗CD]
							, [M_仕入先].[仕入先略称] AS [名称]
						FROM [M_仕入先]
						UNION
						SELECT 2 AS [企業区分]
							, [M_仕入先].[仕入先CD] AS [企業CD]
							, [M_仕入先営業所].[営業所CD] AS [店舗CD]
							, [M_仕入先].[仕入先略称] + [M_仕入先営業所].[営業所名称] AS [名称]
						FROM [M_仕入先]
						LEFT JOIN
							[M_仕入先営業所]
							ON [M_仕入先].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
						UNION
						SELECT 3 AS [企業区分]
							, [M_企業].[企業CD] AS [企業CD]
							, [M_店舗].[店舗CD] AS [店舗CD]
							, [M_企業].[企業略称] + [M_店舗].[店舗名称] AS [名称]
						FROM [M_企業]
						LEFT JOIN
							[M_店舗]
							ON [M_企業].[企業CD] = [M_店舗].[企業CD]
						UNION
						SELECT 6 AS [企業区分]
							, [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] AS [企業CD]
							, 0 AS [店舗CD]
							, [M_ﾒｰｶｰ].[ﾒｰｶｰ名称] AS [名称]
						FROM [M_ﾒｰｶｰ]
					) AS [TBL_投稿者名称]
					ON [PO_掲示板回答_社外].[回答元企業区分] = [TBL_投稿者名称].[企業区分]
				AND [PO_掲示板回答_社外].[回答元企業CD]   = [TBL_投稿者名称].[企業CD]
				AND [PO_掲示板回答_社外].[回答元店舗CD]   = [TBL_投稿者名称].[店舗CD]
			WHERE
				[PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
SQL;

		if ($data['hidUpdFlg'] == 1) {
			// 修正モードで、画面一覧表示部分取得の場合
			$xSql .= <<< SQL
				AND [PO_掲示板回答_社外].[連番] = :hidParentSeqNo{$i}str
SQL;
		} else {
			// それ以外の場合
			$xSql .= <<< SQL
				AND [PO_掲示板回答_社外].[連番] = :hidSeqNo{$i}str
				AND [PO_掲示板回答_社外].[階層CD] = :hidKaisou{$i}str
SQL;
		}

		// SQLの実行
		return $this->prepareAndBindValueArray($xSql, $data)->selectArrayData();
	}

	/**
	 * (社外掲示板返信画面)ファイル情報取得
	 * @param array $data
	 * @return array
	 */
	public function kaitouGetFileInfomations($data): array {

		$xSql = <<< SQL
			SELECT
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[ファイル名] as [ﾌｧｲﾙ名]
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[フルパス]
			FROM
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
			WHERE
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[投稿番号] = :toukouCd
			AND	[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[連番]     = :seqNo
			ORDER BY
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[枝番]
SQL;

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('toukouCd', $data['hidToukouCd']);
		$stmt->bindStrValue('seqNo', $data['hidSeqNo']);

		// SQLの実行
		$wkFiles = $stmt->selectArrayData();

		if (empty($wkFiles)) return $wkFiles;

		// ワーク情報の削除（リフレッシュ）
		$xSql = <<< SQL
			DELETE
			FROM
				[PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
			WHERE
				[SESSIONID] = :sessionID
			AND [作成日時] = :sysDate
SQL;

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('sessionID', $this->getAspitID());
		$stmt->bindStrValue('sysDate', $data['hidSysDate']);

		// SQLの実行
		$stmt->executeSql();

		// 現在のファイル情報を該当レコード分ワークテーブルへ格納
		$xSql = <<< SQL
			INSERT
			INTO [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外] ([SESSIONID], [作成日時], [ﾌｧｲﾙ名])
			VALUES (
				:sessionID
				, :sysDate
				, :fileName
			);
SQL;

		$stmt = $this->prepare($xSql);

		foreach ($wkFiles as $file) {
			$stmt->bindStrValue('sessionID', $this->getAspitID());
			$stmt->bindStrValue('sysDate', $data['hidSysDate']);
			$stmt->bindStrValue('fileName', $file['ﾌｧｲﾙ名']);
			// SQLの実行
			$stmt->executeSql();
		}

		return $wkFiles;
	}

	/**
	 * (社外掲示板返信確認画面)ユーザ情報取得
	 * @param array $data
	 * @return array
	 */
	public function kaitouKakuninGetUserInfomations($data): array {
		// EメールをM_ユーザから取得
		$aspitSession = $this->info->getAspitSession();

		$logonId = $aspitSession->logonUserId();
		$comCd = $aspitSession->logonComCode();
		$brcCd =  $aspitSession->logonBrcCode();
		$userType = $aspitSession->logonUserType();

		if ($userType == UserType::TENPO) {
			$userType = UserType::HONBU;
		}

		$xSql = <<< SQL
			SELECT
				[TBL_投稿者名称].[名称]
				, [M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ]
			FROM
				[M_ユーザ]
			LEFT JOIN
				(
					SELECT 2 AS [企業区分]
							, [M_仕入先].[仕入先CD] AS [企業CD]
							, 0 AS [店舗CD]
							, [M_仕入先].[仕入先略称] AS [名称]
						FROM [M_仕入先]
						UNION
					SELECT 2 AS [企業区分]
							, [M_仕入先].[仕入先CD] AS [企業CD]
							, [M_仕入先営業所].[営業所CD] AS [店舗CD]
							, [M_仕入先].[仕入先略称] + [M_仕入先営業所].[営業所名称] AS [名称]
						FROM [M_仕入先]
						LEFT JOIN
							[M_仕入先営業所]
						ON [M_仕入先].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
					UNION
					SELECT 3 AS [企業区分]
							, [M_企業].[企業CD] AS [企業CD]
							, [M_店舗].[店舗CD] AS [店舗CD]
							, [M_企業].[企業略称] + [M_店舗].[店舗名称] AS [名称]
						FROM [M_企業]
						LEFT JOIN
							[M_店舗]
						ON [M_企業].[企業CD] = [M_店舗].[企業CD]
					UNION
					SELECT 6 AS [企業区分]
							, [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] AS [企業CD]
							, 0 AS [店舗CD]
							, [M_ﾒｰｶｰ].[ﾒｰｶｰ名称] AS [名称]
						FROM [M_ﾒｰｶｰ]
					) AS [TBL_投稿者名称]
				ON :userType = [TBL_投稿者名称].[企業区分]
				AND [M_ユーザ].[企業CD]   = [TBL_投稿者名称].[企業CD]
				AND [M_ユーザ].[店舗CD]   = [TBL_投稿者名称].[店舗CD]
			WHERE
				[M_ユーザ].[ﾕｰｻﾞID] = :logonId
			AND	[M_ユーザ].[企業CD] = :comCd
			AND	[M_ユーザ].[店舗CD] = :brcCd
SQL;

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('userType', $userType);
		$stmt->bindStrValue('logonId', $logonId);
		$stmt->bindStrValue('comCd', $comCd);
		$stmt->bindStrValue('brcCd', $brcCd);

		// SQLの実行
		return $stmt->selectArrayData();
	}

	/**
	 * (社外掲示板返信確認画面)ワークテーブルのファイル情報の取得
	 * @param array $data
	 * @return array
	 */
	public function kaitouKakuninGetWkTableFileInfomations($data): array {

		$xSql = <<< SQL
			SELECT
				[ﾌｧｲﾙ名]
			FROM
				[PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
			WHERE
				[SESSIONID] = :sessionID
			AND [作成日時] = :sysDate
SQL;

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('sessionID', $this->getAspitID());
		$stmt->bindStrValue('sysDate', $data['hidSysDate']);

		// SQLの実行
		return $stmt->selectArrayData();
	}

	/**
	 * (社外掲示板返信確認画面)回答の登録処理
	 * @param array $data
	 * @return string 新連番
	 */
	public function kaitouKakuninInsertKaitou($data): string {

		$aspitSession = $this->getAspitSession();

		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] = $aspitSession->logonBrcCode();
		$data['comName'] = $aspitSession->logonComName();
		$data['brcName'] = $aspitSession->logonBrcName();
		$data['userId'] = $aspitSession->logonUserId();
		$data['xintComType'] = $aspitSession->logonUserType();
		if ($data['xintComType'] == UserType::TENPO) {
			$data['xintComType'] = UserType::HONBU;
		}
		$data['cfSetDatetime'] = date('Y/m/d H:i:s');
		$data['sessionID'] = $this->getAspitID();

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		// PO_掲示板回答_社外テーブルに回答内容を登録
		$xSql = <<< SQL
			INSERT
			INTO [PO_掲示板回答_社外] (
				[投稿番号]
				, [連番]
				, [回答元企業区分]
				, [回答元企業CD]
				, [回答元店舗CD]
				, [回答先企業区分]
				, [回答先企業CD]
				, [回答先店舗CD]
				, [回答者名称]
				, [回答日]
				, [ﾀｲﾄﾙ]
				, [内容]
				, [回答対象連番]
				, [回答親連番]
				, [階層CD]
				, [要回答ﾌﾗｸﾞ]
				, [重要ﾌﾗｸﾞ]
				, [添付ﾌﾗｸﾞ]
				, [回答ﾌﾗｸﾞ]
				, [ﾕｰｻﾞID]
				, [更新日付]
			)
SQL;
		if($data['hidSeqNo'] == 0) {
			/** 掲示板投稿への回答の場合 **/
			$xSql .= <<< SQL
				SELECT [PO_掲示板新規_社外].[投稿番号]
					, [WM_新連番].[新連番]
					, :xintComType{$i}int
					, :comCd{$i}int
					, :brcCd{$i}int
					, [PO_掲示板新規_社外].[企業区分]
					, [PO_掲示板新規_社外].[企業CD]
					, [PO_掲示板新規_社外].[店舗CD]
					, :comName{$i}str + :brcName{$i}str
					, GetDate()
					, :txtTitle{$i}str
					, :txtNaiyou{$i}str
					, :hidSeqNo{$i}str
					, [WM_新連番].[新連番]
					, :hidKaisou{$i}int + 1
					, :chkMustRes{$i}str
					, :chkImportant{$i}str
					, CASE WHEN [WM_ﾌｧｲﾙ].[投稿番号] Is Not Null
						THEN 1
						ELSE 0 END
					, 0
					, :userId{$i}str
					, :cfSetDatetime{$i}str
				FROM [PO_掲示板新規_社外]
				INNER JOIN
						(SELECT :hidToukouCd{$i}str AS [投稿番号]
							, IsNull(Max(Convert(Numeric, [PO_掲示板回答_社外].[連番])) + 1, 1) AS [新連番]
							FROM [PO_掲示板回答_社外]
							WHERE [PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
						) [WM_新連番]
					ON [PO_掲示板新規_社外].[投稿番号] = [WM_新連番].[投稿番号]
				LEFT JOIN
					(SELECT :hidToukouCd{$i}str AS [投稿番号]
						FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
						WHERE [SESSIONID] = :sessionID{$i}str
						AND [作成日時]  = :hidSysDate{$i}str
					) [WM_ﾌｧｲﾙ]
					ON [PO_掲示板新規_社外].[投稿番号] = [WM_ﾌｧｲﾙ].[投稿番号]
				WHERE
					[PO_掲示板新規_社外].[投稿番号] = :hidToukouCd{$i}str
SQL;
		} else {
			/** 回答への回答の場合 **/
			$xSql .= <<< SQL
				SELECT
					[PO_掲示板回答_社外].[投稿番号]
					, [WM_新連番].[新連番]
					, :xintComType{$i}int
					, :comCd{$i}int
					, :brcCd{$i}int
					, [PO_掲示板回答_社外].[回答元企業区分]
					, [PO_掲示板回答_社外].[回答元企業CD]
					, [PO_掲示板回答_社外].[回答元店舗CD]
					, :comName{$i}str + :brcName{$i}str
					, GetDate()
					, :txtTitle{$i}str
					, :txtNaiyou{$i}str
					, :hidSeqNo{$i}str
					, [PO_掲示板回答_社外].[回答親連番]
					, :hidKaisou{$i}int + 1
					, :chkMustRes{$i}str
					, :chkImportant{$i}str
					, CASE WHEN [WM_ﾌｧｲﾙ].[投稿番号] Is Not Null
						THEN 1
						ELSE 0 END
					, 0
					, :userId{$i}str
					, :cfSetDatetime{$i}str
					FROM [PO_掲示板回答_社外]
					INNER JOIN
						(SELECT :hidToukouCd{$i}str AS [投稿番号]
							, IsNull(Max(Convert(Numeric, [PO_掲示板回答_社外].[連番])) + 1, 1) AS [新連番]
							FROM [PO_掲示板回答_社外]
							WHERE [PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
						) [WM_新連番]
						ON [PO_掲示板回答_社外].[投稿番号] = [WM_新連番].[投稿番号]
					LEFT JOIN
						(SELECT :hidToukouCd{$i}str AS [投稿番号]
							FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
							WHERE [SESSIONID] = :sessionID{$i}str
							AND [作成日時]  = :hidSysDate{$i}str
						) [WM_ﾌｧｲﾙ]
						ON [PO_掲示板回答_社外].[投稿番号] = [WM_ﾌｧｲﾙ].[投稿番号]
					WHERE
						[PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
					AND [PO_掲示板回答_社外].[連番] = :hidSeqNo{$i}str
SQL;
		}

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		if ($data['hidSeqNo'] != 0) {
			// 回答に対する回答の場合は、元となる対象回答に回答ﾌﾗｸﾞを立てる
			$xSql = <<< SQL
				UPDATE [PO_掲示板回答_社外]
				SET
					[回答ﾌﾗｸﾞ] = 1
				WHERE
					[PO_掲示板回答_社外].[投稿番号] = :toukouCd
				AND	[PO_掲示板回答_社外].[連番] = :seqNo
SQL;

			$stmt = $this->prepare($xSql);
			$stmt->bindStrValue('toukouCd', $data['hidToukouCd']);
			$stmt->bindStrValue('seqNo', $data['hidSeqNo']);

			// SQLの実行
			$stmt->executeSql();
		}

		// 回答対象のPO_掲示板ｽﾃｰﾀｽ_社外.回答ﾌﾗｸﾞを1にする(連番=0のデータしかない)
		$xSql = <<< SQL
			UPDATE [PO_掲示板ｽﾃｰﾀｽ_社外]
			SET
				[回答ﾌﾗｸﾞ] = 1
			WHERE
				[投稿番号] = :toukouCd
			AND	[連番] = :seqNo
			AND	[投稿先企業区分] = :comType
			AND	[投稿先企業CD] = :comCd
			AND	[投稿先店舗CD] = :brcCd
SQL;

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('toukouCd', $data['hidToukouCd']);
		$stmt->bindStrValue('seqNo', $data['hidSeqNo']);
		$stmt->bindStrValue('comType', $data['xintComType']);
		$stmt->bindStrValue('comCd', $data['comCd']);
		$stmt->bindStrValue('brcCd', $data['brcCd']);

		// SQLの実行
		$stmt->executeSql();

		// 最後に新連番を取得する(添付ファイル用)
		$xSql = <<< SQL
			SELECT Max(Convert(Numeric, [PO_掲示板回答_社外].[連番])) AS [新連番]
			FROM [PO_掲示板回答_社外]
			WHERE [PO_掲示板回答_社外].[投稿番号] = :toukouCd
			GROUP BY [PO_掲示板回答_社外].[投稿番号]
SQL;

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('toukouCd', $data['hidToukouCd']);

		// SQLの実行
		$newSeqNo = $stmt->selectFirstRow();

		return $newSeqNo['新連番'];
	}

	/**
	 * (社外掲示板返信確認画面)回答の修正処理
	 * @param array $data
	 */
	public function kaitouKakuninUpdateKaitou($data) {

		$data['sessionID'] = $this->getAspitID();
		$data['cfSetDatetime'] = date('Y/m/d H:i:s');
		$data['userId'] = $this->getAspitSession()->logonUserId();

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		// 回答データの更新を行う
		$xSql = <<< SQL
			UPDATE [PO_掲示板回答_社外]
				SET [ﾀｲﾄﾙ] = :txtTitle{$i}str
					, [内容] = :txtNaiyou{$i}str
					, [要回答ﾌﾗｸﾞ] = :chkMustRes{$i}str
					, [重要ﾌﾗｸﾞ] = :chkImportant{$i}str
					, [添付ﾌﾗｸﾞ] = CASE WHEN [TBL_添付ﾌｧｲﾙ].[投稿番号] Is Null
										THEN 0
										ELSE 1 END
					, [ﾕｰｻﾞID] = :userId{$i}str
					, [更新日付] = :cfSetDatetime{$i}str
				FROM [PO_掲示板回答_社外]
				LEFT JOIN
					(SELECT :hidToukouCd{$i}str AS [投稿番号]
							, :hidSeqNo{$i}str AS [連番]
						FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]
						WHERE [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[SESSIONID] = :sessionID{$i}str
						AND [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外].[作成日時] = :hidSysDate{$i}str
					) AS [TBL_添付ﾌｧｲﾙ]
				ON [PO_掲示板回答_社外].[投稿番号] = [TBL_添付ﾌｧｲﾙ].[投稿番号]
				AND [PO_掲示板回答_社外].[連番] = [TBL_添付ﾌｧｲﾙ].[連番]
				WHERE [PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
				AND [PO_掲示板回答_社外].[連番] = :hidSeqNo{$i}str
SQL;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		// ステータスデータの更新を行う
		$xSql = <<< SQL
			UPDATE [PO_掲示板ｽﾃｰﾀｽ_社外]
			SET
				[既読ﾌﾗｸﾞ] = 0
			WHERE
				[PO_掲示板ｽﾃｰﾀｽ_社外].[投稿番号] = :hidToukouCd{$i}str
			AND	[PO_掲示板ｽﾃｰﾀｽ_社外].[連番] = :hidSeqNo{$i}str
SQL;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();
	}

	/**
	 * (社外掲示板返信確認画面)添付ファイルの登録
	 * @param array $data
	 * @throws AspitException DBエラー発生時
	 */
	 public function kaitouKakuninInsertAttachFile($data) {

		$seqNo = trim($data['newSeqNo']);

		$sessionId = $this->getAspitID();

		$sql = <<< SQL
			SELECT
			  [ﾌｧｲﾙ名],
			  [ﾌｧｲﾙ]
			FROM
			  PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			WHERE
			  SESSIONID = :sessionId
			  and [作成日時] = :sysDate
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('sysDate', $data['hidSysDate']);

		$wkFiles = $stmt->selectArrayData();
		$upFiles = [];

		$sql = <<< SQL
			SELECT
			  [ファイル名]
			  , [フルパス]
			  , [ファイルサイズ]
			FROM
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			WHERE
			  [投稿番号] = :hidToukouCd
		  	  and [連番] = :seqNo
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('hidToukouCd', $data['hidToukouCd']);
		$stmt->bindIntValue('seqNo', $seqNo);

		$upFiles = $stmt->selectArrayData();

		$sql = <<< SQL
			DELETE
			FROM
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外
			WHERE
			  [投稿番号] = :hidToukouCd
		  	  and [連番] = :seqNo
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('hidToukouCd', $data['hidToukouCd']);
		$stmt->bindIntValue('seqNo', $seqNo);
		$stmt->executeSql();


		$saveFiles = [];

		foreach ($wkFiles as $braNo => $wkFile){
			if(is_null($wkFile['ﾌｧｲﾙ'])){
				$saveFiles[] = current(Hash::extract($upFiles, "{n}[ファイル名={$wkFile['ﾌｧｲﾙ名']}]"));
				$upFiles = Hash::remove($upFiles, "{n}[ファイル名={$wkFile['ﾌｧｲﾙ名']}]");
				continue;
			}

			$saveFiles[] = [
					'ファイル名' => $wkFile['ﾌｧｲﾙ名'],
					'ファイル' => $wkFile['ﾌｧｲﾙ']
			];
		}

		$root = AspitPath::getPathOfFileServerUpload();
		foreach ($upFiles as $file) {
			if(file_exists($root.$file['フルパス'])){
				unlink($root.$file['フルパス']);
			}
		}

		if(empty($wkFiles)) return;

		$subDir = DS.'portal'.DS.'bbs'.DS;

		foreach ($saveFiles as $key => $file) {
			if(!empty($file['フルパス'])){
				continue;
			}
			$ext = substr($file['ファイル名'], strrpos($file['ファイル名'], '.'));
			$fileName = $data['hidToukouCd'].'-'.$seqNo.'-'.(Text::uuid()).$ext;


			// ドライバが古かった場合、16進数で返る為変換処理を行う
			if(ctype_xdigit($file['ファイル'])){
				$file['ファイル'] = hex2bin($file['ファイル']);
			}
			file_put_contents($root.$subDir.$fileName , $file['ファイル']);
			$saveFiles[$key]['フルパス'] = $subDir.$fileName;
			$saveFiles[$key]['ファイルサイズ'] = sprintf("%.5f",filesize($root.$subDir.$fileName) / 1000 / 1000);
		}

		$sql = <<< SQL
			INSERT
			INTO PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外(
			  [投稿番号]
			  , [連番]
			  , [枝番]
			  , [ファイル名]
			  , [フルパス]
			  , [ファイルサイズ]
			  , [ﾕｰｻﾞID]
			  , [更新日付]
			)
			VALUES
SQL;
		$values = [];
		foreach ($saveFiles as $key => $file){
			$values[] = <<< SQL
			(
			  :hidToukouCd_$key
			  , :seqNo_$key
			  , :braNo_$key
			  , :fileName_$key
			  , :fullPath_$key
			  , :fileSize_$key
			  , :userId_$key
			  , :nowDate_$key
			)
SQL;
		}
		$sql .= implode(',', $values);
		$stmt = $this->prepare($sql);

		foreach ($saveFiles as $key => $file){
			$stmt->bindStrValue("hidToukouCd_$key",  $data['hidToukouCd']);
			$stmt->bindIntValue("seqNo_$key", $seqNo);
			$stmt->bindIntValue("braNo_$key", ($key+1));
			$stmt->bindStrValue("fileName_$key", $file['ファイル名']);
			$stmt->bindStrValue("fullPath_$key", $file['フルパス']);
			$stmt->bindDecValue("fileSize_$key", $file['ファイルサイズ']);
			$stmt->bindStrValue("userId_$key", $this->getAspitSession()->logonUserId());
			$stmt->bindStrValue("nowDate_$key", date('Y/m/d H:i:s'));
		}
		$stmt->executeSql();

		$sql = '';
		$sql .= 'DELETE FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社外]';
		$sql .= ' WHERE [SESSIONID] =  :sessionId';
		$sql .= ' AND [作成日時] = :agstrCreateDate';

		// プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $this->getAspitID());
		$stmt->bindStrValue('agstrCreateDate', $data['hidSysDate']);
		$stmt->executeSql();
	}

	/**
	 * (社外掲示板返信確認画面)回答内容メール送信処理
	 * @param array $data
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function kaitouKakuninGetToukousakiData($data): array {

		$aspitSession = $this->info->getAspitSession();
		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] = $aspitSession->logonBrcCode();

		// プリペアドステートメント連番用
		$i = new CountUpIdx();
		$xSql = '';

		if ($aspitSession->logonUserType() == UserType::HONBU || $aspitSession->logonUserType() == UserType::TENPO) {
			$xSql = <<< SQL
				SELECT
					[PO_掲示板回答_社外].[回答先企業CD] AS [仕入先CD]
					, [PO_掲示板回答_社外].[回答先店舗CD] AS [営業所CD]
					, [M_企業].[企業略称]
					, [M_店舗].[店舗名称]
					, [PO_掲示板回答_社外].[回答日]
					, [PO_掲示板回答_社外].[ﾀｲﾄﾙ]
					, [PO_掲示板回答_社外].[内容]
					, [PO_掲示板回答_社外].[要回答ﾌﾗｸﾞ]
					, [PO_掲示板回答_社外].[重要ﾌﾗｸﾞ]
					, [PO_掲示板回答_社外].[添付ﾌﾗｸﾞ]
				FROM
					[PO_掲示板回答_社外]
					INNER JOIN (
						SELECT
							[M_送信ﾒｰﾙ管理].[仕入先CD]
						FROM
							[M_送信ﾒｰﾙ管理]
							INNER JOIN [M_企業仕入先]
								ON [M_送信ﾒｰﾙ管理].[仕入先CD] = [M_企業仕入先].[仕入先CD]
								AND [M_企業仕入先].[企業CD] = :comCd{$i}int
						WHERE
							[M_送信ﾒｰﾙ管理].[業務区分] = 1
							AND [M_送信ﾒｰﾙ管理].[企業CD] IN (0, :comCd{$i}int)
							AND [M_送信ﾒｰﾙ管理].[店舗CD] IN (0, :brcCd{$i}int)
						GROUP BY
							[M_送信ﾒｰﾙ管理].[仕入先CD]
					) [TMP_仕入先]
						ON [PO_掲示板回答_社外].[回答先企業CD] = [TMP_仕入先].[仕入先CD]
					LEFT JOIN [M_企業]
						ON [M_企業].[企業CD] = :comCd{$i}int
					LEFT JOIN [M_店舗]
						ON [M_店舗].[企業CD] = [M_企業].[企業CD]
						AND [M_店舗].[店舗CD] = :brcCd{$i}int
				WHERE
					[PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
SQL;
			if($data['hidUpdFlg'] == 0) {
				/** 新規回答の場合 **/
				$xSql .= <<< SQL
					AND [PO_掲示板回答_社外].[連番] = (
						SELECT
							Max([連番])
						FROM
							[PO_掲示板回答_社外]
						WHERE
							[PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
					)
SQL;
			} else {
				/** 修正の場合 **/
				$xSql .= <<< SQL
					AND [PO_掲示板回答_社外].[連番] = :hidSeqNo{$i}str
SQL;
			}

			$xSql .= <<< SQL
				AND [PO_掲示板回答_社外].[回答元企業区分] = 3
				AND [PO_掲示板回答_社外].[回答先企業区分] = 2
SQL;
		}else{
			$xSql = <<< SQL
				SELECT PO_掲示板回答_社外.回答先企業CD AS 企業CD
				     , PO_掲示板回答_社外.回答先店舗CD AS 店舗CD
				     , M_仕入先.仕入先略称
				     , M_仕入先営業所.営業所名称
				     , PO_掲示板回答_社外.回答日
				     , PO_掲示板回答_社外.ﾀｲﾄﾙ
				     , PO_掲示板回答_社外.内容
				     , PO_掲示板回答_社外.要回答ﾌﾗｸﾞ
				     , PO_掲示板回答_社外.重要ﾌﾗｸﾞ
				     , PO_掲示板回答_社外.添付ﾌﾗｸﾞ
				  FROM PO_掲示板回答_社外
				 INNER JOIN (SELECT M_送信ﾒｰﾙ管理.企業CD
				               FROM M_送信ﾒｰﾙ管理
				              INNER JOIN M_企業仕入先
				                 ON M_送信ﾒｰﾙ管理.企業CD = M_企業仕入先.企業CD
				                AND M_企業仕入先.仕入先CD = :comCd{$i}int
				              WHERE M_送信ﾒｰﾙ管理.業務区分 = 1
				                AND M_送信ﾒｰﾙ管理.仕入先CD IN (0, :comCd{$i}int )
				                AND M_送信ﾒｰﾙ管理.営業所CD IN (9999, :brcCd{$i}int )
				              GROUP BY M_送信ﾒｰﾙ管理.企業CD
				            ) TMP_企業
				    ON PO_掲示板回答_社外.回答先企業CD = TMP_企業.企業CD
				  LEFT JOIN M_仕入先
				    ON M_仕入先.仕入先CD = :comCd{$i}int
				  LEFT JOIN M_仕入先営業所
				    ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD
				   AND M_仕入先営業所.営業所CD = :brcCd{$i}int
				 WHERE PO_掲示板回答_社外.投稿番号 = :hidToukouCd{$i}str
SQL;
			if($data['hidUpdFlg'] == 0) {
				/** 新規回答の場合 **/
				$xSql .= <<< SQL
					AND [PO_掲示板回答_社外].[連番] = (
						SELECT
							Max([連番])
						FROM
							[PO_掲示板回答_社外]
						WHERE
							[PO_掲示板回答_社外].[投稿番号] = :hidToukouCd{$i}str
					)
SQL;
			} else {
				/** 修正の場合 **/
				$xSql .= <<< SQL
					AND [PO_掲示板回答_社外].[連番] = :hidSeqNo{$i}str
SQL;
			}

			$xSql .= <<< SQL
				AND [PO_掲示板回答_社外].[回答元企業区分] = 2
				AND [PO_掲示板回答_社外].[回答先企業区分] = 3
SQL;
		}

		// SQLの実行
		return $this->prepareAndBindValueArray($xSql, $data)->selectArrayData();
	}

	/**
	 * メール内容取得
	 * @param $vstrTargetKigyo
	 * @param $vstrTargetTenpo
	 * @param $vblnAllTargetFlg
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function kaitouKakuninGetMailContents($vstrTargetKigyo, $vstrTargetTenpo, $vblnAllTargetFlg): array {

		$aspitSession = $this->info->getAspitSession();
		$comCd = $aspitSession->logonComCode();
		$brcCd =  $aspitSession->logonBrcCode();

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		$xSql = <<< SQL
			SELECT
				[M_送信ﾒｰﾙ管理].[企業CD]
				, [M_送信ﾒｰﾙ管理].[店舗CD]
				, [M_送信ﾒｰﾙ管理].[仕入先CD]
				, [M_送信ﾒｰﾙ管理].[営業所CD]
				, [M_送信ﾒｰﾙｱﾄﾞﾚｽ管理].[ﾒｰﾙｱﾄﾞﾚｽ]
				, [M_仕入先].[仕入先略称]
				, CASE
					WHEN [M_送信ﾒｰﾙ管理].[営業所CD] = 9999
						THEN '全営業所'
					WHEN [M_送信ﾒｰﾙ管理].[営業所CD] = 0
						THEN ''
					ELSE [M_仕入先営業所].[営業所名称]
					END AS [営業所名称]
			FROM
				[M_送信ﾒｰﾙ管理]
				LEFT JOIN [M_仕入先]
					ON [M_仕入先].[仕入先CD] = [M_送信ﾒｰﾙ管理].[仕入先CD]
				LEFT JOIN [M_仕入先営業所]
					ON [M_仕入先営業所].[仕入先CD] = [M_仕入先].[仕入先CD]
					AND [M_仕入先営業所].[営業所CD] = [M_送信ﾒｰﾙ管理].[営業所CD]
				INNER JOIN [M_送信ﾒｰﾙｱﾄﾞﾚｽ管理]
					ON [M_送信ﾒｰﾙｱﾄﾞﾚｽ管理].[ﾒｰﾙｱﾄﾞﾚｽID] = [M_送信ﾒｰﾙ管理].[ﾒｰﾙｱﾄﾞﾚｽID]
			WHERE
				[M_送信ﾒｰﾙ管理].[業務区分] = 1
				AND [M_送信ﾒｰﾙ管理].[企業CD] IN (0, :comCd)
				AND [M_送信ﾒｰﾙ管理].[店舗CD] IN (0, :brcCd)
				AND [M_送信ﾒｰﾙ管理].[仕入先CD] = :vstrTargetKigyo
				AND [M_送信ﾒｰﾙ管理].[営業所CD] IN (:vstrTargetTenpo, 9999)
SQL;

		//プリペアドステートメント
		$stmt = $this->prepare($xSql);
		$stmt->bindIntValue('comCd', $comCd);
		$stmt->bindIntValue('brcCd', $brcCd);
		$stmt->bindStrValue('vstrTargetKigyo', $vstrTargetKigyo);
		$stmt->bindStrValue('vstrTargetTenpo', $vstrTargetTenpo);

		// SQLの実行
		return $stmt->selectArrayData();
	}

	/**
	 * クラス変数をバインドしたstmtを返す
	 * @param string $sql
	 * @return AspitStatement
	 */
	private function prepareWithData(string $sql, array $data = []): AspitStatement {
		return $this->prepareAndBindValueArray($sql, $data + $this->data);
	}

	/**
	 * 投稿先選択の検索結果取得
	 *
	 *
	 */
	public function kensakuToukousaki($data) : array {

		//:セッションから取得したログインユーザーの利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] =  $aspitSession->logonBrcCode();
		$logonUserType = $aspitSession->logonUserType(); // 企業区分
		$data['comType'] = $logonUserType;
		//ログイン企業区分の設定
		// If ($data['comType'] == UserType::TENPO) {
		// 	//企業店舗ログイン時は企業本部ログインと同じ区分にする
		// 	$data['comType'] = UserType::HONBU;
		// }
		$vintKigyoKbn = 0; // 0:全て、2:仕入先、3：企業、6:メーカー
		$xintPgKbn = 1; // 社内は2, 社外は1
		$i = new CountUpIdx();

		// データ取得
		if ($data['hidSelectMode'] == '0') {
			// 企業本部
			if ($data['chkFCKigyou'] == '1' && $data['chkShiire'] == '1') {
				$vintKigyoKbn = 0;
			} elseif ($data['chkFCKigyou'] == '1') {
				$vintKigyoKbn = 3;
			} elseif ($data['chkShiire'] == '1') {
				$vintKigyoKbn = 2;
			}
		} else if ($data['hidSelectMode'] == '1' || $data['hidSelectMode'] == '3') {
			// 企業店舗/メーカー
			$vintKigyoKbn = 2;
		} else if ($data['hidSelectMode'] == '2') {
			// 仕入先
			if ($data['chkKigyou'] == '1' && $data['chkMaker'] == '1') {
				$vintKigyoKbn = 0;
			} elseif ($data['chkKigyou'] == '1') {
				$vintKigyoKbn = 3;
			} elseif ($data['chkMaker'] == '1') {
				$vintKigyoKbn = 6;
			}
		}
		// 自社と取引のある営業所のみ
		$torihiki = false;
		if ($data['hidSelectMode'] == '0' && $data['chkTorihiki'] == '1') {
			$torihiki = true;
		}

$sql = <<< SQL
		SELECT
			[WK_投稿先].[企業CD] AS [CD]
			, [WK_投稿先].[企業名称] AS [名称]
			, [WK_投稿先].[企業区分]
			, IsNull([WK_店舗数].[店舗数], 0) AS [店舗数]
			, CASE [WK_投稿先].[企業区分]
				WHEN 6 THEN 0
				ELSE IsNull(CONVERT(NUMERIC(5,0),[WK_投稿先].[店舗CD]), 99999)
			END AS [店舗CD]
			, CASE
				WHEN [WK_投稿先].[企業区分] = 6 THEN ''
				WHEN IsNull([WK_店舗数].[店舗数], 0) = 0 THEN '登録店舗なし'
				WHEN [WK_投稿先].[店舗名称] = '' THEN '営業所選択なし'
				ELSE IsNull([WK_投稿先].[店舗名称], '')
			END AS [店舗名称]
		FROM (
			{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i, $torihiki)}
			) [WK_投稿先]
		LEFT JOIN [M_店舗詳細]
			ON  [WK_投稿先].[企業CD] = [M_店舗詳細].[企業CD]
			AND [WK_投稿先].[店舗CD] = [M_店舗詳細].[店舗CD]
			AND [WK_投稿先].[企業区分] = 3
		LEFT JOIN [M_企業修正]
			ON  [WK_投稿先].[企業CD] = [M_企業修正].[企業CD]
			AND [WK_投稿先].[企業区分] = 3
		LEFT JOIN (
			SELECT
				[作業ワーク].[企業CD]
				, [作業ワーク].[企業区分]
				, COUNT([作業ワーク].[店舗CD]) AS [店舗数]
			FROM (
				{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i, $torihiki)}
				) [作業ワーク]
			GROUP BY
				[作業ワーク].[企業CD],[作業ワーク].[企業区分]
		) [WK_店舗数]
			ON [WK_投稿先].[企業CD] = [WK_店舗数].[企業CD]
			AND [WK_投稿先].[企業区分] = [WK_店舗数].[企業区分]
		WHERE
			0 = 0
SQL;

		$kigyoSql = "";
		$prefix = "";

		// 終了店舗は表示しない
		$kigyoSql .= " ( CASE WHEN [M_店舗詳細].[aspitデータ終了日付]<>'9999/99/99' ";
		$kigyoSql .= "   THEN CONVERT(VARCHAR,DATEADD(MONTH,[M_企業修正].[終了店舗表示期間],[M_店舗詳細].[aspitデータ終了日付]),111) ";
		$kigyoSql .= "   ELSE '9999/99/99' ";
		$kigyoSql .= "   END ) >= '" . date("Y/m/d") . "'";
		$prefix = " AND ";

		if ($vintKigyoKbn == 0 || $vintKigyoKbn == 3) {
			// 企業
			if(!empty($data['txtKigyouCodeFrom'])){
				$kigyoSql .= $prefix."([WK_投稿先].[企業CD] >= :txtKigyouCodeFrom{$i}int ) ";
				$prefix = " AND ";
			}
			if(!empty($data['txtKigyouCodeTo'])){
				$kigyoSql .= $prefix."([WK_投稿先].[企業CD] <= :txtKigyouCodeTo{$i}int ) ";
				$prefix = " AND ";
			}
			if($data['txtKigyouMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtKigyouMeisho = trim(str_replace("　", " ", $data['txtKigyouMeisho']));
				$txtKigyouMeisho = explode(" ", $txtKigyouMeisho);
				$xAndOr = " OR ";
				$kigyoSql .= $prefix."(";
				$prefix = " AND ";
				for($i = 0; $i < count($txtKigyouMeisho); $i++){ // 営業所名
					if(strval($txtKigyouMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$kigyoSql .= " (([WK_投稿先].[企業名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtKigyouMeisho[$i]))). "%' ESCAPE '?') ";
							$kigyoSql .= " OR ([WK_投稿先].[企業カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtKigyouMeisho[$i]))). "%' ESCAPE '?')) ";
							$xShokiFlg = 1;
						} else {
							$kigyoSql .= $xAndOr. " (([WK_投稿先].[企業名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtKigyouMeisho[$i]))). "%' ESCAPE '?') ";
							$kigyoSql .= " OR ([WK_投稿先].[企業カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtKigyouMeisho[$i]))). "%' ESCAPE '?')) ";
						}
					}
				}
				$kigyoSql .= ") ";
			}
		}
		if (($vintKigyoKbn == 0 || $vintKigyoKbn == 3) && $data['hidSelectMode'] == '2') {
			// 店舗
			if(!empty($data['txtTenpoCodeFrom'])){
				$kigyoSql .= $prefix."([WK_投稿先].[店舗CD] >= :txtTenpoCodeFrom{$i}int ) ";
				$prefix = " AND ";
			}
			if(!empty($data['txtTenpoCodeTo'])){
				$kigyoSql .= $prefix."([WK_投稿先].[店舗CD] <= :txtTenpoCodeTo{$i}int ) ";
				$prefix = " AND ";
			}
			if($data['txtTenpoMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtTenpoMeisho = trim(str_replace("　", " ", $data['txtTenpoMeisho']));
				$txtTenpoMeisho = explode(" ", $txtTenpoMeisho);
				$xAndOr = " OR ";
				$kigyoSql .= $prefix."(";
				$prefix = " AND ";
				for($i = 0; $i < count($txtTenpoMeisho); $i++){ // 店舗名
					if(strval($txtTenpoMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$kigyoSql .= " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$kigyoSql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
							$xShokiFlg = 1;
						} else {
							$kigyoSql .= $xAndOr. " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$kigyoSql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
						}
					}
				}
				$kigyoSql .= ") ";
			}
		}
		if ($kigyoSql <> "") {
			if ($vintKigyoKbn == 0) {
				$sql .= " AND ([WK_投稿先].[企業区分] <> 3 OR (".$kigyoSql.")) ";
			} else {
				$sql .= " AND ".$kigyoSql;
			}
		}

		$shiireSql = "";
		$prefix = "";
		if ($vintKigyoKbn == 0 || $vintKigyoKbn == 2) {
			// 仕入先
			if(!empty($data['txtShiireCodeFrom'])){
				$shiireSql .= $prefix."([WK_投稿先].[企業CD] >= :txtShiireCodeFrom{$i}int ) ";
				$prefix = " AND ";
			}
			if(!empty($data['txtShiireCodeTo'])){
				$shiireSql .= $prefix."([WK_投稿先].[企業CD] <= :txtShiireCodeTo{$i}int ) ";
				$prefix = " AND ";
			}
			if($data['txtShiireMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtShiireMeisho = trim(str_replace("　", " ", $data['txtShiireMeisho']));
				$txtShiireMeisho = explode(" ", $txtShiireMeisho);
				$xAndOr = " OR ";
				$shiireSql .= $prefix."(";
				$prefix = " AND ";
				for($i = 0; $i < count($txtShiireMeisho); $i++){ // 営業所名
					if(strval($txtShiireMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$shiireSql .= " (([WK_投稿先].[企業名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtShiireMeisho[$i]))). "%' ESCAPE '?') ";
							$shiireSql .= " OR ([WK_投稿先].[企業カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtShiireMeisho[$i]))). "%' ESCAPE '?')) ";
							$xShokiFlg = 1;
						} else {
							$shiireSql .= $xAndOr. " (([WK_投稿先].[企業名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtShiireMeisho[$i]))). "%' ESCAPE '?') ";
							$shiireSql .= " OR ([WK_投稿先].[企業カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtShiireMeisho[$i]))). "%' ESCAPE '?')) ";
						}
					}
				}
				$shiireSql .= ") ";
			}
			// 営業所
			if(!empty($data['txtEigyoushoCodeFrom'])){
				$shiireSql .= $prefix."([WK_投稿先].[店舗CD] >= :txtEigyoushoCodeFrom{$i}int ) ";
				$prefix = " AND ";
			}
			if(!empty($data['txtEigyoushoCodeTo'])){
				$shiireSql .= $prefix."([WK_投稿先].[店舗CD] <= :txtEigyoushoCodeTo{$i}int ) ";
				$prefix = " AND ";
			}
			if($data['txtEigyoushoMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtEigyoushoMeisho = trim(str_replace("　", " ", $data['txtEigyoushoMeisho']));
				$txtEigyoushoMeisho = explode(" ", $txtEigyoushoMeisho);
				$xAndOr = " OR ";
				$shiireSql .= $prefix."(";
				$prefix = " AND ";
				for($i = 0; $i < count($txtEigyoushoMeisho); $i++){ // 店舗名
					if(strval($txtEigyoushoMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$shiireSql .= " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtEigyoushoMeisho[$i]))). "%' ESCAPE '?') ";
							$shiireSql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtEigyoushoMeisho[$i]))). "%' ESCAPE '?')) ";
							$xShokiFlg = 1;
						} else {
							$shiireSql .= $xAndOr. " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtEigyoushoMeisho[$i]))). "%' ESCAPE '?') ";
							$shiireSql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtEigyoushoMeisho[$i]))). "%' ESCAPE '?')) ";
						}
					}
				}
				$shiireSql .= ") ";
			}
			if (($data['hidSelectMode'] == '0' || $data['hidSelectMode'] == '1') && $data['chkTorihiki'] == '1') {
				$shiireSql .= $prefix."([WK_投稿先].[店舗CD] != 0 ) ";
			}
		}
		if ($shiireSql <> "") {
			if ($vintKigyoKbn == 0) {
				$sql .= " AND ([WK_投稿先].[企業区分] <> 2 OR (".$shiireSql.")) ";
			} else {
				$sql .= " AND ".$shiireSql;
			}
		}

		$makerSql = "";
		$prefix = "";
		if ($vintKigyoKbn == 0 || $vintKigyoKbn == 6) {
			// メーカー
			if(!empty($data['txtMakerCodeFrom'])){
				$makerSql .= $prefix."([WK_投稿先].[企業CD] >= :txtMakerCodeFrom{$i}int ) ";
				$prefix = " AND ";
			}
			if(!empty($data['txtMakerCodeTo'])){
				$makerSql .= $prefix."([WK_投稿先].[企業CD] <= :txtMakerCodeTo{$i}int ) ";
				$prefix = " AND ";
			}
			if($data['txtMakerMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtMakerMeisho = trim(str_replace("　", " ", $data['txtMakerMeisho']));
				$txtMakerMeisho = explode(" ", $txtMakerMeisho);
				$xAndOr = " OR ";
				$makerSql .= $prefix."(";
				$prefix = " AND ";
				for($i = 0; $i < count($txtMakerMeisho); $i++){ // 営業所名
					if(strval($txtMakerMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$makerSql .= " (([WK_投稿先].[企業名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtMakerMeisho[$i]))). "%' ESCAPE '?') ";
							$makerSql .= " OR ([WK_投稿先].[企業カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtMakerMeisho[$i]))). "%' ESCAPE '?')) ";
							$xShokiFlg = 1;
						} else {
							$makerSql .= $xAndOr. " (([WK_投稿先].[企業名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtMakerMeisho[$i]))). "%' ESCAPE '?') ";
							$makerSql .= " OR ([WK_投稿先].[企業カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtMakerMeisho[$i]))). "%' ESCAPE '?')) ";
						}
					}
				}
				$makerSql .= ") ";
			}
		}
		if ($makerSql <> "") {
			if ($vintKigyoKbn == 0) {
				$sql .= " AND ([WK_投稿先].[企業区分] <> 6 OR (".$makerSql.")) ";
			} else {
				$sql .= " AND ".$makerSql;
			}
		}

$sql .= <<< SQL
			ORDER BY
				[WK_投稿先].[企業区分]
				, [WK_投稿先].[企業CD]
				, [WK_投稿先].[店舗CD]
SQL;

		$this->logger->debug("SQL = [" . $sql . "]");
		$rows = $this->prepareAndBindValueArray($sql, $data)->selectArrayData();

		return $rows;
	}

	/**
	 * (社外掲示板投稿先パターン登録画面)投稿先パターンの登録処理
	 * @param array $data
	 * @return パターンCD
	 */
	public function patternTourokuInsertPattern($data) {

		$aspitSession = $this->info->getAspitSession();
		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] =  $aspitSession->logonBrcCode();
		$data['userId'] = $this->getAspitSession()->logonUserId();
		$data['cfSetDatetime'] = date('Y/m/d H:i:s');
		$data['contentsID'] = 'PCD';

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		// パターンCDの採番
		$patternCd = "";
$xSql = <<< SQL
			SELECT
				Right ('00000000' + Convert(Varchar, [最新番号] + 1), 8)
			  FROM
			  	[M_投稿用採番]
			 WHERE
			 	[ｺﾝﾃﾝﾂID] = :contentsID{$i}str
SQL;
		// SQLの実行
		$patternCd = $this->prepareAndBindValueArray($xSql, $data)->selectFirstData();

		// 採番したパターンCDで採番マスタを更新
$xSql = <<< SQL
			UPDATE
				[M_投稿用採番]
			SET
				[最新番号] = :patternCd{$i}str
				, [更新日付] = :cfSetDatetime{$i}str
			WHERE
				[ｺﾝﾃﾝﾂID] = :contentsID{$i}str
SQL;
		$data['patternCd'] = $patternCd;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		// 投稿先ﾊﾟﾀｰﾝの更新を行う
$xSql = <<< SQL
			INSERT
			INTO [PO_投稿先ﾊﾟﾀｰﾝ_社外] (
				[投稿先パターンCD]
				, [企業CD]
				, [店舗CD]
				, [ﾕｰｻﾞID]
				, [設定方法]
				, [投稿先パターン名]
				, [更新日付]
			) VALUES (
				:patternCd{$i}str
				, :comCd{$i}int
				, :brcCd{$i}int
				, :userId{$i}str
				, :selectMode{$i}int
				, :patternName{$i}str
				, :cfSetDatetime{$i}str
			)
SQL;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		// 投稿先ﾊﾟﾀｰﾝｻﾌﾞの登録を行う
$xSql = <<< SQL
			INSERT
			INTO [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外] (
				[投稿先パターンCD]
				, [企業CD]
				, [店舗CD]
				, [ﾕｰｻﾞID]
				, [連番]
				, [投稿先企業区分]
				, [投稿先企業CD]
				, [投稿先店舗CD]
				, [更新日付]
			) VALUES (
				:patternCd
				, :comCd
				, :brcCd
				, :userId
				, :cnt
				, :kbn
				, :cd
				, :tcd
				, :cfSetDatetime
			)
SQL;

		$stmt = $this->prepare($xSql);
		$cnt = 0;
		foreach ($data['toukousakiList'] as $tempo) {
			$cnt++;
			$stmt->bindStrValue('patternCd', $data['patternCd']);
			$stmt->bindIntValue('comCd', $data['comCd']);
			$stmt->bindIntValue('brcCd', $data['brcCd']);
			$stmt->bindStrValue('userId', $data['userId']);
			$stmt->bindIntValue('cnt', $cnt);
			$stmt->bindIntValue('kbn', $tempo['kbn']);
			$stmt->bindIntValue('cd', $tempo['cd']);
			$stmt->bindIntValue('tcd', $tempo['tcd']);
			$stmt->bindStrValue('cfSetDatetime', $data['cfSetDatetime']);
			// SQLの実行
			$stmt->executeSql();
		}
		return $patternCd;
	}

	/**
	 * (社外掲示板投稿先パターン修正画面)投稿先パターンの修正処理
	 * @param array $data
	 */
	public function patternTeiseiUpdatePattern($data) {

		$aspitSession = $this->info->getAspitSession();
		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] =  $aspitSession->logonBrcCode();
		$data['userId'] = $this->getAspitSession()->logonUserId();
		$data['cfSetDatetime'] = date('Y/m/d H:i:s');

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		// 投稿先ﾊﾟﾀｰﾝの更新を行う
$xSql = <<< SQL
			UPDATE [PO_投稿先ﾊﾟﾀｰﾝ_社外]
				SET [設定方法] = :selectMode{$i}int
					, [投稿先パターン名] = :patternName{$i}str
					, [更新日付] = :cfSetDatetime{$i}str
			WHERE
				[投稿先パターンCD] = :patternCd{$i}str
				AND [企業CD] = :comCd{$i}int
				AND [店舗CD] = :brcCd{$i}int
				AND [ﾕｰｻﾞID] = :userId{$i}str
SQL;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		// 投稿先ﾊﾟﾀｰﾝｻﾌﾞの削除を行う
$xSql = <<< SQL
			DELETE
			FROM
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外]
			WHERE
				[投稿先パターンCD] = :patternCd{$i}str
				AND [企業CD] = :comCd{$i}int
				AND [店舗CD] = :brcCd{$i}int
				AND [ﾕｰｻﾞID] = :userId{$i}str
SQL;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		// 投稿先ﾊﾟﾀｰﾝｻﾌﾞの登録を行う
$xSql = <<< SQL
			INSERT
			INTO [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外] (
				[投稿先パターンCD]
				, [企業CD]
				, [店舗CD]
				, [ﾕｰｻﾞID]
				, [連番]
				, [投稿先企業区分]
				, [投稿先企業CD]
				, [投稿先店舗CD]
				, [更新日付]
			) VALUES (
				:patternCd
				, :comCd
				, :brcCd
				, :userId
				, :cnt
				, :kbn
				, :cd
				, :tcd
				, :cfSetDatetime
			)
SQL;

		$stmt = $this->prepare($xSql);
		$cnt = 0;
		foreach ($data['toukousakiList'] as $tempo) {
			$cnt++;
			$stmt->bindStrValue('patternCd', $data['patternCd']);
			$stmt->bindIntValue('comCd', $data['comCd']);
			$stmt->bindIntValue('brcCd', $data['brcCd']);
			$stmt->bindStrValue('userId', $data['userId']);
			$stmt->bindIntValue('cnt', $cnt);
			$stmt->bindIntValue('kbn', $tempo['kbn']);
			$stmt->bindIntValue('cd', $tempo['cd']);
			$stmt->bindIntValue('tcd', $tempo['tcd']);
			$stmt->bindStrValue('cfSetDatetime', $data['cfSetDatetime']);

			// SQLの実行
			$stmt->executeSql();
		}
	}

	/**
	 * (社外掲示板投稿先パターン修正画面)投稿先パターンの削除処理
	 * @param array $data
	 */
	public function patternTeiseiDeletePattern($data) {

		$aspitSession = $this->info->getAspitSession();
		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] =  $aspitSession->logonBrcCode();
		$data['userId'] = $this->getAspitSession()->logonUserId();

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		// 投稿先ﾊﾟﾀｰﾝの削除を行う
$xSql = <<< SQL
			DELETE
			FROM
				[PO_投稿先ﾊﾟﾀｰﾝ_社外]
			WHERE
				[投稿先パターンCD] = :patternCd{$i}str
				AND [企業CD] = :comCd{$i}int
				AND [店舗CD] = :brcCd{$i}int
				AND [ﾕｰｻﾞID] = :userId{$i}str
SQL;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		// 投稿先ﾊﾟﾀｰﾝｻﾌﾞの削除を行う
$xSql = <<< SQL
			DELETE
			FROM
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外]
			WHERE
				[投稿先パターンCD] = :patternCd{$i}str
				AND [企業CD] = :comCd{$i}int
				AND [店舗CD] = :brcCd{$i}int
				AND [ﾕｰｻﾞID] = :userId{$i}str
SQL;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();
	}

	/**
	 * 投稿先パターン取得
	 * @param array $data
	 * @return int,array()
	 */
	public function kensakuSelectPattern($data) {

		$aspitSession = $this->info->getAspitSession();
		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] =  $aspitSession->logonBrcCode();
		$data['userId'] = $this->getAspitSession()->logonUserId();
		$data['comType'] = $aspitSession->logonUserType();
		//ログイン企業区分の設定
		If ($data['comType'] == UserType::TENPO) {
			//企業店舗ログイン時は企業本部ログインと同じ区分にする
			$data['comType'] = UserType::HONBU;
		}
		$vintKigyoKbn = 0; // 0:企業、1:仕入先、2：ﾒｰｶｰ
		$xintPgKbn = 1; // 社内は2, 社外は1？

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

			// 投稿先
$xSql = <<< SQL
		SELECT
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[連番]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先企業区分]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先企業CD]
			, [WK_投稿先].[企業名称]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先店舗CD]
			, CASE
				WHEN [WK_投稿先].[企業区分] = 6 THEN ''
				WHEN [WK_投稿先].[店舗CD] = 0 THEN '営業所選択なし'
				ELSE IsNull([WK_投稿先].[店舗名称], '登録店舗なし')
			END AS [店舗名称]
			, 0 AS [全ﾌﾗｸﾞ]
		FROM
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外]
		INNER JOIN (
			{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
		) [WK_投稿先]
			ON [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先企業区分] = [WK_投稿先].[企業区分]
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先企業CD] = [WK_投稿先].[企業CD]
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先店舗CD] = [WK_投稿先].[店舗CD]
		WHERE
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先パターンCD] = :patternCd{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[企業CD] = :comCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[店舗CD] = :brcCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[ﾕｰｻﾞID] = :userId{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先店舗CD] != 99999
		UNION
		SELECT
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[連番]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先企業区分]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先企業CD]
			, [WK_投稿先].[企業名称]
			, IsNull(CONVERT(NUMERIC(5,0), [WK_投稿先].[店舗CD]), 99999) AS [投稿先店舗CD]
			, CASE
				WHEN [WK_投稿先].[企業区分] = 6 THEN ''
				WHEN [WK_投稿先].[店舗CD] = 0 THEN '営業所選択なし'
				ELSE IsNull([WK_投稿先].[店舗名称], '登録店舗なし')
			END AS [店舗名称]
			, 1 AS [全ﾌﾗｸﾞ]
		FROM
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外]
		LEFT JOIN (
			{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
		) [WK_投稿先]
			ON [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先企業区分] = [WK_投稿先].[企業区分]
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先企業CD] = [WK_投稿先].[企業CD]
		WHERE
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先パターンCD] = :patternCd{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[企業CD] = :comCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[店舗CD] = :brcCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[ﾕｰｻﾞID] = :userId{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社外].[投稿先店舗CD] = 99999
		ORDER BY
			[連番], [投稿先店舗CD]
SQL;

		// SQL実行
		$rows = $this->prepareAndBindValueArray($xSql, $data)->selectArrayData();

		return $rows;
	}

}
