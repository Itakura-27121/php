<?php
/**
 * Aspit
 */
declare(strict_types = 1);

namespace App\Controller\Portal\Dao\BbsInt;

use App\Common\Exception\AspitException;
use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Utility\Portal\CountUpIdx;
use Cake\Utility\Hash;
use App\Common\Enum\UserType;
use App\Common\Dao\AspitStatement;
use App\Common\Item\AspitItem;
use Cake\Collection\Iterator\InsertIterator;
use App\Common\Utility\AspitPath;
use PDO;
use Cake\Utility\Text;
use Cake\I18n\Date;

/**
 * 掲示板用のDAOクラス。
 *
 * @category DataAccessObject
 */
class BbsIntDao extends BaseAspitPortalDao {

	private $i;

	/**
	 * コンストラクタ。
	 *
	 * @param AspitItem $info Aspit基盤情報。
	 */
	public function __construct(AspitItem $info)
	{
		$this->i = new CountUpIdx();
		parent::__construct($info);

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
	 * 未回答・回答待ち件数取得
	 * @param $xintComType
	 * @param $apstrtProcid
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function kensakuMikaitouKensu($xintComType): array {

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
		$xSql .= "	   [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号]";
		$xSql .= "  FROM [PO_掲示板ｽﾃｰﾀｽ_社内]";
		$xSql .= " INNER JOIN";
		$xSql .= "	   [PO_掲示板新規_社内]";
		$xSql .= "	ON [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号] = [PO_掲示板新規_社内].[投稿番号]";
		$xSql .= " WHERE [PO_掲示板ｽﾃｰﾀｽ_社内].[連番]		   = 0";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[回答ﾌﾗｸﾞ ]	  = 0";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業区分] = :xintComType_1";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業CD]   = :comCd_1";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先店舗CD]   = :brcCd_1";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲示板種類]	= 99";
		$xSql .= "   AND [PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ ] = 1";
		$xSql .= "   AND (   [PO_掲示板新規_社内].[企業区分] <> :xintComType_2";
		$xSql .= "		OR [PO_掲示板新規_社内].[企業CD] <> :comCd_2";
		$xSql .= "		OR [PO_掲示板新規_社内].[店舗CD] <> :brcCd_2";
		$xSql .= "	   )";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲載期間開始日] <= :nowDate_1";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲載期間終了日] >= :nowDate_2";
		$xSql .= "   AND Convert(Varchar, IsNull([PO_掲示板新規_社内].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .= " UNION ";
		$xSql .= "SELECT DISTINCT";
		$xSql .= "	   [PO_掲示板回答_社内].[投稿番号]";
		$xSql .= "  FROM [PO_掲示板回答_社内]";
		$xSql .= " INNER JOIN";
		$xSql .= "	   [PO_掲示板新規_社内]";
		$xSql .= "	ON [PO_掲示板回答_社内].[投稿番号] = [PO_掲示板新規_社内].[投稿番号]";
		$xSql .= " WHERE [PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ ] = 1";
		$xSql .= "   AND [PO_掲示板回答_社内].[回答ﾌﾗｸﾞ ] = 0";
		$xSql .= "   AND [PO_掲示板回答_社内].[回答先企業区分] = :xintComType_3";
		$xSql .= "   AND [PO_掲示板回答_社内].[回答先企業CD] = :comCd_3";
		$xSql .= "   AND [PO_掲示板回答_社内].[回答先店舗CD] = :brcCd_3";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲載期間開始日] <= :nowDate_3";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲載期間終了日] >= :nowDate_4";
		$xSql .= "   AND Convert(Varchar, IsNull([PO_掲示板新規_社内].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";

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
		$xSql .= "	   [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号]";
		$xSql .= "  FROM [PO_掲示板ｽﾃｰﾀｽ_社内]";
		$xSql .= " INNER JOIN";
		$xSql .= "	   [PO_掲示板新規_社内]";
		$xSql .= "	ON [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号] = [PO_掲示板新規_社内].[投稿番号]";
		$xSql .= " WHERE [PO_掲示板ｽﾃｰﾀｽ_社内].[連番]		   = 0";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[回答ﾌﾗｸﾞ]	   = 0";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿元企業区分] = :xintComType_1";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿元企業CD]   = :comCd_1";
		$xSql .= "   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿元店舗CD]   = :brcCd_1";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲示板種類]	= 99";
		$xSql .= "   AND [PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ]	  = 1";
		$xSql .= "   AND [PO_掲示板新規_社内].[企業区分]		= :xintComType_2";
		$xSql .= "   AND [PO_掲示板新規_社内].[企業CD]		  = :comCd_2";
		$xSql .= "   AND [PO_掲示板新規_社内].[店舗CD]		  = :brcCd_2";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲載期間開始日] <= :nowDate_1";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲載期間終了日] >= :nowDate_2";
		$xSql .= "   AND Convert(Varchar, IsNull([PO_掲示板新規_社内].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .= " UNION ";
		$xSql .= "SELECT DISTINCT";
		$xSql .= "	   [PO_掲示板回答_社内].[投稿番号]";
		$xSql .= "  FROM [PO_掲示板回答_社内]";
		$xSql .= " INNER JOIN";
		$xSql .= "	   [PO_掲示板新規_社内]";
		$xSql .= "	ON [PO_掲示板回答_社内].[投稿番号] = [PO_掲示板新規_社内].[投稿番号]";
		$xSql .= " WHERE [PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ]	  = 1";
		$xSql .= "   AND [PO_掲示板回答_社内].[回答ﾌﾗｸﾞ]		= 0";
		$xSql .= "   AND [PO_掲示板回答_社内].[回答元企業区分]  = :xintComType_3";
		$xSql .= "   AND [PO_掲示板回答_社内].[回答元企業CD]	= :comCd_3";
		$xSql .= "   AND [PO_掲示板回答_社内].[回答元店舗CD]	= :brcCd_3";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲示板種類]	= 99";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲載期間開始日] <= :nowDate_3";
		$xSql .= "   AND [PO_掲示板新規_社内].[掲載期間終了日] >= :nowDate_4";
		$xSql .= "   AND Convert(Varchar, IsNull([PO_掲示板新規_社内].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";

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
	 * @param $apstrSqlWhere
	 * @param $apintDispMode
	 * @param $apintKjCntAll
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function kensakuKeizibanData($apintDispMode, $data): array {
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

		//☆☆ 通常検索時 ☆☆
		$xSql .="SELECT DISTINCT";
		$xSql .="	   [PO_掲示板新規_社内].[投稿番号]";
		//**********************↓ FROM句 ↓**********************

		$xSql .="  FROM (";		//▽▽▽ 自投稿データ
		$xSql .="	   SELECT [PO_掲示板新規_社内].[投稿番号] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲示板種類] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[対象企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業区分] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[店舗CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿者名称] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾀｲﾄﾙ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[回答期限日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[内容] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾒｰﾙｱﾄﾞﾚｽ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1K] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[重要ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間開始日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間終了日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[添付ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿先件数] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[更新日付] ";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板カテゴリCD";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板CD";
		$xSql .="			 , 1 AS 自投稿ﾌﾗｸﾞ";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   [PO_掲示板投稿先_社内]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板投稿先_社内].[投稿番号]";
		$xSql .="		 WHERE [PO_掲示板新規_社内].[企業区分] = :xintUserKbn{$i}int";
		$xSql .="		   AND [PO_掲示板新規_社内].[企業CD]   = :comCd{$i}";
		$xSql .="		   AND [PO_掲示板新規_社内].[店舗CD]   = :brcCd{$i}";
		$xSql .="		 UNION ";	//▽▽▽ 自分あて投稿データ
		$xSql .="	   SELECT [PO_掲示板新規_社内].[投稿番号] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲示板種類] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[対象企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業区分] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[店舗CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿者名称] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾀｲﾄﾙ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[回答期限日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[内容] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾒｰﾙｱﾄﾞﾚｽ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1K] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[重要ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間開始日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間終了日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[添付ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿先件数] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[更新日付] ";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板カテゴリCD";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板CD";
		$xSql .="			 , 0 AS 自投稿ﾌﾗｸﾞ";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		 INNER JOIN";
		//							 ↓投稿元が自分と関連のある投稿データのうち、自分あて投稿分
		$xSql .="			   (SELECT [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="				  FROM [PO_掲示板新規_社内]";
		$xSql .="				 INNER JOIN";
		$xSql .="					   (";
		$xSql .= $this->commonGetSqlInlineTableRelationalClient($this->getAspitSession()->logonUserType(), $data['comCd'], $data['brcCd'], 2, 0, $i);
		$xSql .="					   ) AS [TBL_取引先]";
		$xSql .="					ON [PO_掲示板新規_社内].[企業区分] = [TBL_取引先].[企業区分]";
		$xSql .="				   AND [PO_掲示板新規_社内].[企業CD]   = [TBL_取引先].[企業CD]";
		$xSql .="				   AND [PO_掲示板新規_社内].[店舗CD]   = [TBL_取引先].[店舗CD]";
		$xSql .="				  LEFT JOIN";
		$xSql .="					   [PO_掲示板投稿先_社内]";
		$xSql .="					ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板投稿先_社内].[投稿番号]";
		$xSql .="				 WHERE [PO_掲示板投稿先_社内].[投稿先企業区分] = :xintUserKbn{$i}int";
		$xSql .="				   AND [PO_掲示板投稿先_社内].[投稿先企業CD]   = :comCd{$i}";
		$xSql .="				   AND [PO_掲示板投稿先_社内].[投稿先店舗CD]   = :brcCd{$i}";
		$xSql .="			   ) [PO_掲示板投稿先_社内]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板投稿先_社内].[投稿番号]";
		$xSql .="		 UNION ";	//▽▽▽ 自分あて投稿データ(ALL店舗投稿)
		$xSql .="	   SELECT [PO_掲示板新規_社内].[投稿番号] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲示板種類] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[対象企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業区分] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[店舗CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿者名称] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾀｲﾄﾙ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[回答期限日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[内容] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾒｰﾙｱﾄﾞﾚｽ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1K] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[重要ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間開始日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間終了日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[添付ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿先件数] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[更新日付] ";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板カテゴリCD";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板CD";
		$xSql .="			 , 0 AS 自投稿ﾌﾗｸﾞ";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		 INNER JOIN";
		//							 ↓投稿元が自分と関連のある投稿データのうち、企業のみ指定での投稿分
		$xSql .="			   (SELECT [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="				  FROM [PO_掲示板新規_社内]";
		$xSql .="				 INNER JOIN";
		$xSql .="					   (";
		$xSql .= $this->commonGetSqlInlineTableRelationalClient($this->getAspitSession()->logonUserType(), $data['comCd'], $data['brcCd'], 2, 0, $i);
		$xSql .="					   ) AS [TBL_取引先]";
		$xSql .="					ON [PO_掲示板新規_社内].[企業区分] = [TBL_取引先].[企業区分]";
		$xSql .="				   AND [PO_掲示板新規_社内].[企業CD]   = [TBL_取引先].[企業CD]";
		$xSql .="				   AND [PO_掲示板新規_社内].[店舗CD]   = [TBL_取引先].[店舗CD]";
		$xSql .="				  LEFT JOIN";
		$xSql .="					   [PO_掲示板投稿先_社内]";
		$xSql .="					ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板投稿先_社内].[投稿番号]";
		$xSql .="				 WHERE [PO_掲示板投稿先_社内].[投稿先企業区分] = :xintUserKbn{$i}int";
		$xSql .="				   AND [PO_掲示板投稿先_社内].[投稿先企業CD]   = :comCd{$i}";
		$xSql .="				   AND [PO_掲示板投稿先_社内].[投稿先店舗CD]   = 99999";
		$xSql .="			   ) [PO_掲示板投稿先_社内]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板投稿先_社内].[投稿番号]";
		$xSql .="		 UNION ";	//▽▽▽ 自分あて投稿データ(ALL企業投稿)
		$xSql .="	   SELECT [PO_掲示板新規_社内].[投稿番号] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲示板種類] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[対象企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業区分] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[店舗CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿者名称] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾀｲﾄﾙ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[回答期限日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[内容] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾒｰﾙｱﾄﾞﾚｽ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1K] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[重要ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間開始日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間終了日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[添付ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿先件数] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[更新日付] ";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板カテゴリCD";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板CD";
		$xSql .="			 , 0 AS 自投稿ﾌﾗｸﾞ";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		 INNER JOIN";
		//							 ↓投稿元が自分と関連のある投稿データのうち、『全て』での投稿分
		$xSql .="			   (SELECT [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="				  FROM [PO_掲示板新規_社内]";
		$xSql .="				 INNER JOIN";
		$xSql .="					   (";
		$xSql .= $this->commonGetSqlInlineTableRelationalClient($this->getAspitSession()->logonUserType(), $data['comCd'], $data['brcCd'], 2, 0, $i);
		$xSql .="					   ) AS [TBL_取引先]";
		$xSql .="					ON [PO_掲示板新規_社内].[企業区分] = [TBL_取引先].[企業区分]";
		$xSql .="				   AND [PO_掲示板新規_社内].[企業CD]   = [TBL_取引先].[企業CD]";
		$xSql .="				   AND [PO_掲示板新規_社内].[店舗CD]   = [TBL_取引先].[店舗CD]";
		$xSql .="				  LEFT JOIN";
		$xSql .="					   [PO_掲示板投稿先_社内]";
		$xSql .="					ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板投稿先_社内].[投稿番号]";
		$xSql .="				 WHERE [PO_掲示板投稿先_社内].[投稿先企業区分] = :xintUserKbn{$i}int";
		$xSql .="				   AND [PO_掲示板投稿先_社内].[投稿先企業CD] = 999999999";
		$xSql .="				   AND [PO_掲示板投稿先_社内].[投稿先店舗CD] = 99999";
		$xSql .="			   ) [PO_掲示板投稿先_社内]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板投稿先_社内].[投稿番号]";
		$xSql .="		 UNION ";	//▽▽▽ 自分あて投稿データ(業態・地区投稿)
		$xSql .="	   SELECT [PO_掲示板新規_社内].[投稿番号] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲示板種類] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[対象企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業区分] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[企業CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[店舗CD] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿者名称] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾀｲﾄﾙ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[回答期限日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[内容] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾒｰﾙｱﾄﾞﾚｽ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[ﾌｧｲﾙ名1K] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[重要ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間開始日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[掲載期間終了日] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[添付ﾌﾗｸﾞ] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[投稿先件数] ";
		$xSql .="			 ,[PO_掲示板新規_社内].[更新日付] ";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板カテゴリCD";
		$xSql .="			 ,PO_掲示板新規_社内.掲示板CD";
		$xSql .="			 , 0 AS 自投稿ﾌﾗｸﾞ";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		 INNER JOIN";
		//							 ↓投稿元が自分と関連のある投稿データのうち、『業態および地区』での投稿分
		$xSql .= <<< SQL
						(
			                SELECT PO_掲示板新規_社内.投稿番号
			                  FROM PO_掲示板新規_社内
			                 INNER JOIN PO_投稿先ﾊﾟﾀｰﾝ_社内
			                    ON PO_掲示板新規_社内.企業CD = PO_投稿先ﾊﾟﾀｰﾝ_社内.企業CD
			                   AND PO_掲示板新規_社内.店舗CD = PO_投稿先ﾊﾟﾀｰﾝ_社内.店舗CD
			                   AND PO_掲示板新規_社内.ﾕｰｻﾞID = PO_投稿先ﾊﾟﾀｰﾝ_社内.ﾕｰｻﾞID
			                   AND PO_掲示板新規_社内.投稿先パターンCD = PO_投稿先ﾊﾟﾀｰﾝ_社内.投稿先パターンCD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.設定方法 = 0
			                 INNER JOIN PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内
			                    ON PO_投稿先ﾊﾟﾀｰﾝ_社内.企業CD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.企業CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.店舗CD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.店舗CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.ﾕｰｻﾞID = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.ﾕｰｻﾞID
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.投稿先パターンCD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先パターンCD
			                 INNER JOIN M_店舗
			                    ON PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.業態CD = M_店舗.業態CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先企業CD = M_店舗.企業CD
			                   AND PO_掲示板新規_社内.投稿先種別 = 2
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先企業CD = :comCd{$i}
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先店舗CD = 99999
			                   AND M_店舗.店舗CD = :brcCd{$i}
			                 UNION
			                SELECT PO_掲示板新規_社内.投稿番号
			                  FROM PO_掲示板新規_社内
			                 INNER JOIN PO_投稿先ﾊﾟﾀｰﾝ_社内
			                    ON PO_掲示板新規_社内.企業CD = PO_投稿先ﾊﾟﾀｰﾝ_社内.企業CD
			                   AND PO_掲示板新規_社内.店舗CD = PO_投稿先ﾊﾟﾀｰﾝ_社内.店舗CD
			                   AND PO_掲示板新規_社内.ﾕｰｻﾞID = PO_投稿先ﾊﾟﾀｰﾝ_社内.ﾕｰｻﾞID
			                   AND PO_掲示板新規_社内.投稿先パターンCD = PO_投稿先ﾊﾟﾀｰﾝ_社内.投稿先パターンCD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.設定方法 = 1
			                 INNER JOIN PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内
			                    ON PO_投稿先ﾊﾟﾀｰﾝ_社内.企業CD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.企業CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.店舗CD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.店舗CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.ﾕｰｻﾞID = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.ﾕｰｻﾞID
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.投稿先パターンCD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先パターンCD
			                 INNER JOIN M_店舗
			                    ON PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.地区CD = M_店舗.地区CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先企業CD = M_店舗.企業CD
			                   AND PO_掲示板新規_社内.投稿先種別 = 2
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先企業CD = :comCd{$i}
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先店舗CD = 99999
			                   AND M_店舗.店舗CD = :brcCd{$i}
							) [PO_掲示板投稿先_社内]
SQL;
		$xSql .="			ON PO_掲示板新規_社内.投稿番号 = PO_掲示板投稿先_社内.投稿番号 ";
		$xSql .="	   ) AS PO_掲示板新規_社内";
		$xSql .="  LEFT JOIN";
		$xSql .="	   (SELECT [PO_掲示板回答_社内].[投稿番号] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[連番] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答元企業区分] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答元企業CD] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答元店舗CD] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答先企業区分] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答先企業CD] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答先店舗CD] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答者名称] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答日] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[ﾀｲﾄﾙ] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[内容] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答対象連番] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答親連番] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[階層CD] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[重要ﾌﾗｸﾞ] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[添付ﾌﾗｸﾞ] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[添付ﾌｧｲﾙ] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[ﾌｧｲﾙ名] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[回答ﾌﾗｸﾞ] ";
		$xSql .="			  ,[PO_掲示板回答_社内].[更新日付] ";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   [PO_掲示板回答_社内]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板回答_社内].[投稿番号]";
		$xSql .="		 WHERE (   [PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ] = 1";
		$xSql .="				OR (	[PO_掲示板回答_社内].[回答元企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社内].[回答元企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社内].[回答元店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="				OR (	[PO_掲示板回答_社内].[回答先企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社内].[回答先企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社内].[回答先店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="			   )";
		$xSql .="	   ) AS [PO_掲示板回答_社内]";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板回答_社内].[投稿番号]";
		//				↓↓↓ 検索条件用JOIN ↓↓↓
		//○ 重要ﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 重要ﾌﾗｸﾞがたっている投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		 WHERE [PO_掲示板新規_社内].[重要ﾌﾗｸﾞ] = 1";
		$xSql .="	   ) AS [TBL_重要投稿]";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_重要投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 重要ﾌﾗｸﾞがたっている回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   [PO_掲示板回答_社内]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板回答_社内].[投稿番号]";
		$xSql .="		 WHERE (   [PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ] = 1";
		$xSql .="				OR (	[PO_掲示板回答_社内].[回答元企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社内].[回答元企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社内].[回答元店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="				OR (	[PO_掲示板回答_社内].[回答先企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社内].[回答先企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社内].[回答先店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="			   )";
		$xSql .="		   AND [PO_掲示板回答_社内].[重要ﾌﾗｸﾞ] <> 0";
		$xSql .="	   ) AS [TBL_重要回答]";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_重要回答].[投稿番号]";
		//○ 添付ﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 添付ﾌﾗｸﾞがたっている投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		 WHERE [PO_掲示板新規_社内].[添付ﾌﾗｸﾞ] <> 0";
		$xSql .="	   ) AS [TBL_添付投稿]";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_添付投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 添付ﾌﾗｸﾞがたっている回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   [PO_掲示板回答_社内]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板回答_社内].[投稿番号]";
		$xSql .="		 WHERE (   [PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ] = 1";
		$xSql .="				OR (	[PO_掲示板回答_社内].[回答元企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社内].[回答元企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社内].[回答元店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="				OR (	[PO_掲示板回答_社内].[回答先企業区分] = :xintUserKbn{$i}int";
		$xSql .="					AND [PO_掲示板回答_社内].[回答先企業CD]   = :comCd{$i}";
		$xSql .="					AND [PO_掲示板回答_社内].[回答先店舗CD]   = :brcCd{$i}";
		$xSql .="				   )";
		$xSql .="			   )";
		$xSql .="		   AND [PO_掲示板回答_社内].[添付ﾌﾗｸﾞ] <> 0";
		$xSql .="	   ) AS [TBL_添付回答]";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_添付回答].[投稿番号]";
		//○ 未読ﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 被投稿かつ既読ﾌﾗｸﾞがたっていない投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   (SELECT DISTINCT";
		$xSql .="					   [投稿番号]";
		$xSql .="				  FROM [PO_掲示板ｽﾃｰﾀｽ_社内]";
		$xSql .="				 WHERE [PO_掲示板ｽﾃｰﾀｽ_社内].[連番] = 0";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業区分] = :xintUserKbn{$i}int";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業CD]   = :comCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先店舗CD]   = :brcCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[既読ﾌﾗｸﾞ]	   = 1";
		$xSql .="			   ) [TBL_既読投稿]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号]	 = [TBL_既読投稿].[投稿番号]";
		$xSql .="		 WHERE (   [PO_掲示板新規_社内].[企業区分] <> :xintUserKbn{$i}int";
		$xSql .="				OR [PO_掲示板新規_社内].[企業CD]   <> :comCd{$i}";
		$xSql .="				OR [PO_掲示板新規_社内].[店舗CD]   <> :brcCd{$i}";
		$xSql .="			   )";
		$xSql .="		   AND [TBL_既読投稿].[投稿番号] Is Null";
		$xSql .="	   ) AS [TBL_未読投稿]";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_未読投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 被回答かつ既読ﾌﾗｸﾞがたっていない回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板回答_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板回答_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   (SELECT DISTINCT";
		$xSql .="					   [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号]";
		$xSql .="					 , [PO_掲示板ｽﾃｰﾀｽ_社内].[連番]";
		$xSql .="				  FROM [PO_掲示板ｽﾃｰﾀｽ_社内]";
		$xSql .="				 WHERE [PO_掲示板ｽﾃｰﾀｽ_社内].[連番] <> 0";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業区分] = :xintUserKbn{$i}int";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業CD]   = :comCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先店舗CD]   = :brcCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[既読ﾌﾗｸﾞ]	   = 1";
		$xSql .="			   ) [TBL_既読回答]";
		$xSql .="			ON [PO_掲示板回答_社内].[投稿番号]	   = [TBL_既読回答].[投稿番号]";
		$xSql .="		   AND [PO_掲示板回答_社内].[連番]		   = [TBL_既読回答].[連番]";
		$xSql .="		 WHERE [TBL_既読回答].[投稿番号] Is Null";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答先企業区分] = :xintUserKbn{$i}int";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答先企業CD]   = :comCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答先店舗CD]   = :brcCd{$i}";
		$xSql .="	   ) AS [TBL_未読回答]";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_未読回答].[投稿番号]";
		//○ 未回答ﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 被投稿かつ要回答かつ回答ﾌﾗｸﾞがたっていない投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   (SELECT DISTINCT [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号]";
		$xSql .="				  FROM [PO_掲示板ｽﾃｰﾀｽ_社内]";
		$xSql .="				 WHERE [PO_掲示板ｽﾃｰﾀｽ_社内].[連番] = 0";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業区分] = :xintUserKbn{$i}int";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業CD]   = :comCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先店舗CD]   = :brcCd{$i}";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[回答ﾌﾗｸﾞ]	   = 1";
		$xSql .="			   ) [TBL_回答済投稿]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号]	 = [TBL_回答済投稿].[投稿番号]";
		$xSql .="		 WHERE (   [PO_掲示板新規_社内].[企業区分] <> :xintUserKbn{$i}int";
		$xSql .="				OR [PO_掲示板新規_社内].[企業CD]   <> :comCd{$i}";
		$xSql .="				OR [PO_掲示板新規_社内].[店舗CD]   <> :brcCd{$i}";
		$xSql .="			   )";
		$xSql .="		   AND [PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ]   = 1";
		$xSql .="		   AND Convert(Varchar, IsNull([PO_掲示板新規_社内].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .="		   AND [TBL_回答済投稿].[投稿番号] Is Null";
		$xSql .="	   ) AS [TBL_未回答投稿]";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_未回答投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 被回答かつ要回答かつ回答ﾌﾗｸﾞがたっていない回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   [PO_掲示板回答_社内]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板回答_社内].[投稿番号]";
		$xSql .="		 WHERE Convert(Varchar, IsNull([PO_掲示板新規_社内].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答先企業区分] = :xintUserKbn{$i}int";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答先企業CD]   = :comCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答先店舗CD]   = :brcCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ]	 = 1";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答ﾌﾗｸﾞ]	   = 0";
		$xSql .="	   ) AS [TBL_未回答回答]";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_未回答回答].[投稿番号]";
		//○ 回答待ちﾁｪｯｸ用JOIN
		$xSql .="  LEFT JOIN";	//▽▽▽ 自投稿かつ要回答かつ回答ﾌﾗｸﾞがたっていない投稿が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   (SELECT DISTINCT [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号]";
		$xSql .="				  FROM [PO_掲示板ｽﾃｰﾀｽ_社内]";
		$xSql .="				 WHERE [PO_掲示板ｽﾃｰﾀｽ_社内].[連番]	 = 0";
		$xSql .="				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[回答ﾌﾗｸﾞ] = 0";
		$xSql .="			   ) [TBL_未回答存在投稿]";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号]	 = [TBL_未回答存在投稿].[投稿番号]";
		$xSql .="		 WHERE [PO_掲示板新規_社内].[企業区分]	 = :xintUserKbn{$i}int";
		$xSql .="		   AND [PO_掲示板新規_社内].[企業CD]	   = :comCd{$i}";
		$xSql .="		   AND [PO_掲示板新規_社内].[店舗CD]	   = :brcCd{$i}";
		$xSql .="		   AND [PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ]   = 1";
		$xSql .="		   AND Convert(Varchar, IsNull([PO_掲示板新規_社内].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .="		   AND [TBL_未回答存在投稿].[投稿番号] Is Not Null";
		$xSql .="	   ) AS TBL_回答待ち投稿";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_回答待ち投稿].[投稿番号]";
		$xSql .="  LEFT JOIN";	//▽▽▽ 自回答かつ要回答かつ回答ﾌﾗｸﾞがたっていない回答が存在する投稿番号
		$xSql .="	   (SELECT DISTINCT";
		$xSql .="			   [PO_掲示板新規_社内].[投稿番号]";
		$xSql .="		  FROM [PO_掲示板新規_社内]";
		$xSql .="		  LEFT JOIN";
		$xSql .="			   PO_掲示板回答_社内";
		$xSql .="			ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板回答_社内].[投稿番号]";
		$xSql .="		 WHERE Convert(Varchar, IsNull([PO_掲示板新規_社内].[回答期限日],GetDate()), 111) >= Convert(Varchar, GetDate(), 111)";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答元企業区分] = :xintUserKbn{$i}int";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答元企業CD]   = :comCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答元店舗CD]   = :brcCd{$i}";
		$xSql .="		   AND [PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ]	 = 1";
		$xSql .="		   AND [PO_掲示板回答_社内].[回答ﾌﾗｸﾞ]	   = 0";
		$xSql .="	   ) AS TBL_回答待ち回答";
		$xSql .="	ON [PO_掲示板新規_社内].[投稿番号] = [TBL_回答待ち回答].[投稿番号]";
		//**********************↓ WHERE句 ↓**********************
		//社内情報交換の場合
		$xSql .=" WHERE [PO_掲示板新規_社内].[掲示板種類] = 99 ";
		//表示モード別に検索条件SQLの設定
		$xSqlWhere = "";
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
					$paramSql[] = '([PO_掲示板新規_社内].[タイトル] LIKE :keyword'.$num.'title'.$i." ESCAPE '?' )";
				}
				$txtKeywordSql[] = implode($data['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
			}
			//内容 -- (チェック有の場合のみ)
			if ($data["chkKeywordNaiyou"]) {
				$paramSql = [];
				foreach ($data['txtKeyword'] as $num => $keyword){
					$data['keyword'.$num.'naiyou'] = $keyword;
					$paramSql[] = '([PO_掲示板新規_社内].[内容] LIKE :keyword'.$num.'naiyou'.$i." ESCAPE '?' )";
				}
				$txtKeywordSql[] = implode($data['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
			}
			//投稿者 -- (チェック有の場合のみ)
			if ($data["chkKeywordToukou"]) {
				$paramSql = [];
				foreach ($data['txtKeyword'] as $num => $keyword){
					$data['keyword'.$num.'toukousya'] = $keyword;
					$paramSql[] = '([PO_掲示板新規_社内].[投稿者名称] LIKE :keyword'.$num.'toukousya'.$i."  ESCAPE '?' )";
				}
				$txtKeywordSql[] = implode($data['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
				$paramSql = [];
				foreach ($data['txtKeyword'] as $num => $keyword){
					$data['keyword'.$num.'kaitousya'] = $keyword;
					$paramSql[] = '([PO_掲示板回答_社内].[回答者名称] LIKE :keyword'.$num.'kaitousya'.$i."  ESCAPE '?' )";
				}
				$txtKeywordSql[] = implode($data['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
			}
			$xSqlWhere .= implode(' OR ', $txtKeywordSql);
			$xSqlWhere .= ")";
		}
		//'○ 掲示板カテゴリ -- 全て以外の場合
		if($data['categoryCd']){
			$xSqlWhere .= " AND PO_掲示板新規_社内.掲示板カテゴリCD = :categoryCd{$i}";
		}
		//'○ 掲示板 -- 全て以外の場合
		if($data['bbsCd']){
			$xSqlWhere .= " AND PO_掲示板新規_社内.掲示板CD =:bbsCd{$i}";
		}

		//○ 掲載日From -- 入力がある場合
		if ($data["selFromYear"] <> "") {
			$data["selFrom"] = (new \DateTime())->setDate((int)$data["selFromYear"], (int)$data["selFromMonth"], (int)$data["selFromDay"])->format('Y/m/d');
			$xSqlWhere .= " AND [PO_掲示板新規_社内].[掲載期間終了日] >= :selFrom{$i}";
		}
		//○ 掲載日To -- 入力がある場合
		if ($data["selToYear"] <> "") {
			$data["selTo"] = (new \DateTime())->setDate((int)$data["selToYear"], (int)$data["selToMonth"], (int)$data["selToDay"])->format('Y/m/d');
			$xSqlWhere .= " AND [PO_掲示板新規_社内].[掲載期間開始日] <= :selTo{$i} ";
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
			$xSqlWhere = " AND [PO_掲示板新規_社内].[投稿番号] Is Not Null";
		}

		$xSqlWhere .= " AND (   [PO_掲示板新規_社内].[自投稿ﾌﾗｸﾞ] = 1";
		$xSqlWhere .= "	  OR (	[PO_掲示板新規_社内].[自投稿ﾌﾗｸﾞ] = 0";
		$xSqlWhere .= "		  AND [PO_掲示板新規_社内].[掲載期間開始日] <= :nowDate{$i}";
		$xSqlWhere .= "		 )";
		$xSqlWhere .= "	 )";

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
							$paramSql[] = '([PO_掲示板新規_社内].[タイトル] LIKE :ref'.$refNum.'keyword'.$num.'title'.$i." ESCAPE '?' )";
						}
						$txtKeywordSql[] = implode($refineData['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
					}
					//内容 -- (チェック有の場合のみ)
					if ($refineData["chkKeywordNaiyou"]) {
						$paramSql = [];
						foreach ($refineData['txtKeyword'] as $num => $keyword){
							$refineData['keyword'.$num.'naiyou'] = $keyword;
							$paramSql[] = '([PO_掲示板新規_社内].[内容] LIKE :ref'.$refNum.'keyword'.$num.'naiyou'.$i." ESCAPE '?' )";
						}
						$txtKeywordSql[] = implode($refineData['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
					}
					//投稿者 -- (チェック有の場合のみ)
					if ($refineData["chkKeywordToukou"]) {
						$paramSql = [];
						foreach ($refineData['txtKeyword'] as $num => $keyword){
							$refineData['keyword'.$num.'toukousya'] = $keyword;
							$paramSql[] = '([PO_掲示板新規_社内].[投稿者名称] LIKE :ref'.$refNum.'keyword'.$num.'toukousya'.$i."  ESCAPE '?' )";
						}
						$txtKeywordSql[] = implode($refineData['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);

						$paramSql = [];
						foreach ($refineData['txtKeyword'] as $num => $keyword){
							$refineData['keyword'.$num.'kaitousya'] = $keyword;
							$paramSql[] = '([PO_掲示板回答_社内].[回答者名称] LIKE :ref'.$refNum.'keyword'.$num.'kaitousya'.$i."  ESCAPE '?' )";
						}
						$txtKeywordSql[] = implode($refineData['keywordRdoAnd'] != 1 ?'AND' : 'OR', $paramSql);
					}
					$xSqlWhere .= implode(' OR ', $txtKeywordSql);
					$xSqlWhere .= ")";

				}
				//'○ 掲示板カテゴリ -- 全て以外の場合
				if($refineData['categoryCd']){
					$xSqlWhere .= " AND PO_掲示板新規_社内.掲示板カテゴリCD = :ref{$refNum}categoryCd{$i}";
				}
				//'○ 掲示板 -- 全て以外の場合
				if($refineData['bbsCd']){
					$xSqlWhere .= " AND PO_掲示板新規_社内.掲示板CD =:ref{$refNum}bbsCd{$i}";
				}

				//○ 掲載日From -- 入力がある場合
				if ($refineData["selFromYear"] <> "") {
					$refineData["selFrom"] = (new \DateTime())->setDate((int)$refineData["selFromYear"], (int)$refineData["selFromMonth"], (int)$refineData["selFromDay"])->format('Y/m/d');
					$xSqlWhere .= " AND [PO_掲示板新規_社内].[掲載期間終了日] >= :ref{$refNum}selFrom{$i}";
				}
				//○ 掲載日To -- 入力がある場合
				if ($refineData["selToYear"] <> "") {
					$refineData["selTo"] = (new \DateTime())->setDate((int)$refineData["selToYear"], (int)$refineData["selToMonth"], (int)$refineData["selToDay"])->format('Y/m/d');
					$xSqlWhere .= " AND [PO_掲示板新規_社内].[掲載期間開始日] <= :ref{$refNum}selTo{$i} ";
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
		$xSql .="	   [PO_掲示板新規_社内].[投稿番号] DESC";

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
			SELECT PO_掲示板新規_社内.投稿番号
			     , PO_掲示板新規_社内.ﾀｲﾄﾙ
				 , PO_掲示板ﾏｽﾀ_社内.掲示板名称
			     , TBL_投稿者名称.名称
			     , PO_掲示板新規_社内.更新日付
			     , PO_掲示板新規_社内.重要ﾌﾗｸﾞ
			     , CASE WHEN PO_掲示板新規_社内.添付ﾌﾗｸﾞ<> 0
			            THEN 1 ELSE 0
			        END AS 添付ﾌﾗｸﾞ
			     , CASE WHEN TBL_回答待ち.投稿番号 Is Not Null
			            THEN 1 ELSE 0
			        END AS 回答待ちﾌﾗｸﾞ
			     , CASE WHEN TBL_未回答.投稿番号 Is Not Null
			            THEN 1 ELSE 0
			        END AS 未回答ﾌﾗｸﾞ
			     , CASE WHEN (    PO_掲示板新規_社内.企業区分 = :xintUserKbn{$i}int
			                  AND PO_掲示板新規_社内.企業CD   = :comCd{$i}
			                  AND PO_掲示板新規_社内.店舗CD   = :brcCd{$i}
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
			     , CASE WHEN PO_掲示板新規_社内.更新日付 > IsNull(TBL_回答存在投稿.最古更新日付, '2999/12/31 00:00:00')
			            THEN 1 ELSE 0
			        END AS 更新日付赤字表示ﾌﾗｸﾞ
			     , IsNull(TBL_添付.ファイルサイズ,-1) AS ファイルサイズ
			     , CASE WHEN (    CONVERT(NVARCHAR, PO_掲示板新規_社内.更新日付, 111) >= CONVERT(NVARCHAR, DATEADD(DAY, TBL_NEW表示期間.NEW表示期間 * -1, GETDATE()), 111)
			                   OR PO_掲示板新規_社内.掲載期間開始日 >= CONVERT(NVARCHAR, DATEADD(DAY, TBL_NEW表示期間.NEW表示期間 * -1, GETDATE()), 111)
			                 )
			            THEN 1 ELSE 0
			        END AS NEW表示ﾌﾗｸﾞ
			-- '**********************↓ FROM句 ↓**********************
			  FROM PO_掲示板新規_社内
			-- '○ 投稿者名称取得要JOIN
			  LEFT JOIN
			       ( {$this->commonGetSqlToukousyaName(0)}
			       ) AS TBL_投稿者名称
			    ON PO_掲示板新規_社内.企業区分 = TBL_投稿者名称.企業区分
			   AND PO_掲示板新規_社内.企業CD   = TBL_投稿者名称.企業CD
			   AND PO_掲示板新規_社内.店舗CD   = TBL_投稿者名称.店舗CD
			--○ 掲示板名称取得要JOIN
			  LEFT JOIN
			       PO_掲示板ﾏｽﾀ_社内
			    ON PO_掲示板新規_社内.掲示板カテゴリCD = PO_掲示板ﾏｽﾀ_社内.掲示板カテゴリCD
			   AND PO_掲示板新規_社内.掲示板CD   = PO_掲示板ﾏｽﾀ_社内.掲示板CD
			   AND PO_掲示板新規_社内.企業CD = PO_掲示板ﾏｽﾀ_社内.企業CD
			   AND PO_掲示板新規_社内.企業区分   = PO_掲示板ﾏｽﾀ_社内.企業区分
			--○ 回答待ちﾌﾗｸﾞ取得用JOIN -- 自投稿かつ要回答かつ回答期限内の掲示板にひもつくPO_掲示板ｽﾃｰﾀｽ_社内のなかに、回答ﾌﾗｸﾞ=0のデータがある場合回答待ち
			  LEFT JOIN
			       (SELECT DISTINCT TBL_自投稿.投稿番号
			          FROM (SELECT *
			                  FROM PO_掲示板新規_社内
			                 WHERE 企業区分 = :xintUserKbn{$i}int
			                   AND 企業CD   = :comCd{$i}
			                   AND 店舗CD   = :brcCd{$i}
			                   AND Convert(Varchar,IsNull(回答期限日,GetDate()),111) >= Convert(Varchar,Getdate(),111)
			                   AND 要回答ﾌﾗｸﾞ = 1
			               ) TBL_自投稿
			         INNER JOIN
			               PO_掲示板ｽﾃｰﾀｽ_社内
			            ON TBL_自投稿.投稿番号 = PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号
			         WHERE PO_掲示板ｽﾃｰﾀｽ_社内.連番      = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.回答ﾌﾗｸﾞ  = 0
			       ) AS TBL_回答待ち
			    ON PO_掲示板新規_社内.投稿番号 = TBL_回答待ち.投稿番号
			--○ 未回答ﾌﾗｸﾞ取得用JOIN -- 被投稿かつ要回答かつ回答期限内の掲示板にひもつくPO_掲示板ｽﾃｰﾀｽ_社内の回答ﾌﾗｸﾞ=0の場合、未回答
			  LEFT JOIN
			       (SELECT DISTINCT TBL_被投稿.投稿番号
			          FROM (SELECT *
			                  FROM PO_掲示板新規_社内
			                 WHERE (   企業区分 <> :xintUserKbn{$i}int
			                        OR 企業CD   <> :comCd{$i}
			                        OR 店舗CD   <> :brcCd{$i}
			                       )
			                   AND Convert(Varchar,IsNull(回答期限日,GetDate()),111) >= Convert(Varchar,Getdate(),111)
			                   AND 要回答ﾌﾗｸﾞ = 1
			               ) TBL_被投稿
			          LEFT JOIN
			               PO_掲示板ｽﾃｰﾀｽ_社内
			            ON TBL_被投稿.投稿番号  = PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号
			           AND TBL_被投稿.企業区分  = PO_掲示板ｽﾃｰﾀｽ_社内.投稿元企業区分
			           AND TBL_被投稿.企業CD    = PO_掲示板ｽﾃｰﾀｽ_社内.投稿元企業CD
			           AND TBL_被投稿.店舗CD    = PO_掲示板ｽﾃｰﾀｽ_社内.投稿元店舗CD
			         WHERE PO_掲示板ｽﾃｰﾀｽ_社内.連番           = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.回答ﾌﾗｸﾞ       = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 = :xintUserKbn{$i}int
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   = :comCd{$i}
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   = :brcCd{$i}
			       ) AS TBL_未回答
			    ON PO_掲示板新規_社内.投稿番号 = TBL_未回答.投稿番号
			--○ 投稿既読ﾌﾗｸﾞ用JOIN -- 掲示板にひもつく掲示板ｽﾃｰﾀｽのうち自分あてかつ既読ﾌﾗｸﾞ=1のデータがある場合、既読
			  LEFT JOIN
			       (SELECT PO_掲示板新規_社内.投稿番号
			          FROM PO_掲示板新規_社内
			         INNER JOIN
			               PO_掲示板ｽﾃｰﾀｽ_社内
			            ON PO_掲示板新規_社内.投稿番号   = PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号
			           AND PO_掲示板新規_社内.企業区分   = PO_掲示板ｽﾃｰﾀｽ_社内.投稿元企業区分
			           AND PO_掲示板新規_社内.企業CD     = PO_掲示板ｽﾃｰﾀｽ_社内.投稿元企業CD
			           AND PO_掲示板新規_社内.店舗CD     = PO_掲示板ｽﾃｰﾀｽ_社内.投稿元店舗CD
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 = :xintUserKbn{$i}int
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   = :comCd{$i}
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   = :brcCd{$i}
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.連番 = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.既読ﾌﾗｸﾞ = 1
			       ) AS TBL_投稿既読
			    ON PO_掲示板新規_社内.投稿番号 = TBL_投稿既読.投稿番号
			--○ 要回答数取得用JOIN -- 自投稿かつ要回答の掲示板にひもつくPO_掲示板ｽﾃｰﾀｽ_社内の件数
			  LEFT JOIN
			       (SELECT PO_掲示板新規_社内.投稿番号
			             , IsNull(COUNT(PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号), 0) AS 要回答数
			          FROM PO_掲示板新規_社内
			          LEFT JOIN
			               PO_掲示板ｽﾃｰﾀｽ_社内
			            ON PO_掲示板新規_社内.投稿番号 = PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号
			           AND PO_掲示板ｽﾃｰﾀｽ_社内.連番 = 0
			         WHERE PO_掲示板新規_社内.企業区分   = :xintUserKbn{$i}int
			           AND PO_掲示板新規_社内.企業CD     = :comCd{$i}
			           AND PO_掲示板新規_社内.店舗CD     = :brcCd{$i}
			           AND PO_掲示板新規_社内.要回答ﾌﾗｸﾞ = 1
			           AND Convert(Varchar,ISNULL(PO_掲示板新規_社内.回答期限日,GetDate()),111) >= Convert(Varchar,Getdate(),111)
			         GROUP BY
			               PO_掲示板新規_社内.投稿番号
			       ) AS TBL_要回答数
			    ON PO_掲示板新規_社内.投稿番号 = TBL_要回答数.投稿番号
			--○ 回答数取得用JOIN -- 自投稿の掲示板にひもつく掲示板回答の件数
			  LEFT JOIN
			       (SELECT PO_掲示板新規_社内.投稿番号
			             , COUNT(PO_掲示板回答_社内.投稿番号) AS 回答数
			          FROM PO_掲示板新規_社内
			          LEFT JOIN
			               PO_掲示板回答_社内
			            ON PO_掲示板新規_社内.投稿番号 = PO_掲示板回答_社内.投稿番号
			           AND 回答対象連番 = 0
			         WHERE PO_掲示板新規_社内.企業区分   = :xintUserKbn{$i}int
			           AND PO_掲示板新規_社内.企業CD     = :comCd{$i}
			           AND PO_掲示板新規_社内.店舗CD     = :brcCd{$i}
			         GROUP BY
			               PO_掲示板新規_社内.投稿番号
			       ) AS TBL_回答数
			    ON PO_掲示板新規_社内.投稿番号 = TBL_回答数.投稿番号
			--○ ファイルサイズ用JOIN -- 掲示板にひもつく添付ファイルのサイズ
			  LEFT JOIN
			       (SELECT PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.投稿番号
			              ,SUM(PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.ファイルサイズ) AS ファイルサイズ
			          FROM PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
			         GROUP BY PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.投稿番号
			       ) AS TBL_添付
			            ON PO_掲示板新規_社内.投稿番号 = TBL_添付.投稿番号
			--○ 回答存在ﾌﾗｸﾞ用JOIN -- 掲示板にひもつく回答ﾃﾞｰﾀが存在するかしないか
			  LEFT JOIN
			       (SELECT DISTINCT
			               PO_掲示板新規_社内.投稿番号
			             , MIN(PO_掲示板回答_社内.更新日付) AS 最古更新日付
			          FROM PO_掲示板新規_社内
			          LEFT JOIN
			               PO_掲示板回答_社内
			            ON PO_掲示板新規_社内.投稿番号 = PO_掲示板回答_社内.投稿番号
			         WHERE PO_掲示板回答_社内.投稿番号 Is Not Null
		           AND (   PO_掲示板新規_社内.閲覧ﾌﾗｸﾞ = 1
		                OR (    PO_掲示板回答_社内.回答元企業区分 = :xintUserKbn{$i}int
		                    AND PO_掲示板回答_社内.回答元企業CD   = :comCd{$i}
		                    AND PO_掲示板回答_社内.回答元店舗CD   = :brcCd{$i}
		                   )
		                OR (    PO_掲示板回答_社内.回答先企業区分 = :xintUserKbn{$i}int
		                    AND PO_掲示板回答_社内.回答先企業CD   = :comCd{$i}
		                    AND PO_掲示板回答_社内.回答先店舗CD   = :brcCd{$i}
		                   )
		               )
        		GROUP BY
			               PO_掲示板新規_社内.投稿番号
			       ) AS TBL_回答存在投稿
			    ON PO_掲示板新規_社内.投稿番号 = TBL_回答存在投稿.投稿番号
			  ,(SELECT NEW表示期間
			      FROM M_ﾎﾟｰﾀﾙｺﾝﾄﾛｰﾙ
			     WHERE REC_KEY = 1
			  ) AS TBL_NEW表示期間
				WHERE PO_掲示板新規_社内.投稿番号 IN (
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
			       PO_掲示板新規_社内.投稿番号 DESC
SQL;
		//プリペアドステートメント
		$stmt = $this->prepareAndBindValueArray($xSql,$data);

		$rows = $stmt->selectArrayData();
		return [$rows, $apintKjCntAll, $apstrCsv];
	}



	/**
	 * 投稿者名称取得用のｲﾝﾗｲﾝﾃｰﾌﾞﾙのSQLを取得
	 * @param $vintKigyoKbn 取得企業区分(0:全て 2:仕入先 3:企業 6:メーカー)
	 * @return string
	 */
	private function commonGetSqlToukousyaName($vintKigyoKbn)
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
	 * PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内を取得する
	 * @return array
	 */
	public function commonCategoryList(){
		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$comCd = $aspitSession->logonComCode();
		$xintComType = $aspitSession->logonUserType();

		//ログイン企業区分の設定
		If ($xintComType == 4) {
			//企業店舗ログイン時は企業本部ログインと同じ区分にする
			$xintComType = 3;
		}
		$xSql = <<< SQL
			SELECT
			      PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD AS cd
			     ,PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリ名称 AS name
			  FROM PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内
			 WHERE PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業区分  = :comtype
			   AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業CD    = :comcd
			 ORDER BY
			      PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.表示順
			     ,PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD

SQL;
		$stmt = $this->prepare($xSql);
		$stmt->bindIntValue('comtype', $xintComType);
		$stmt->bindStrValue('comcd', $comCd);
		return $stmt->selectArrayData();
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
			SELECT [PO_投稿先ﾊﾟﾀｰﾝ_社内].[投稿先パターンCD] AS cd
			      ,[PO_投稿先ﾊﾟﾀｰﾝ_社内].[投稿先パターン名] AS name
				  ,STR([PO_投稿先ﾊﾟﾀｰﾝ_社内].[設定方法], 1) AS method
				  ,3 AS [disp_rank]
			  FROM [PO_投稿先ﾊﾟﾀｰﾝ_社内]
			 WHERE [PO_投稿先ﾊﾟﾀｰﾝ_社内].[企業CD] = :comCd
			   AND [PO_投稿先ﾊﾟﾀｰﾝ_社内].[店舗CD] = :brcCd
			   AND [PO_投稿先ﾊﾟﾀｰﾝ_社内].[ﾕｰｻﾞID] = :logonId
			 ORDER BY [disp_rank], [cd]
SQL;
		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('logonId', $logonID);
		$stmt->bindStrValue('comCd', $comCd);
		$stmt->bindStrValue('brcCd', $brcCd);
		return $stmt->selectArrayData();
	}


	/**
	 * PO_掲示板ﾏｽﾀ_社内の一覧を返す
	 * @param mixed $category categoryID
	 * @return array
	 */
	public function kensakuKeizibanMasterList($category = null){
		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$comCd = $aspitSession->logonComCode();
		$xintComType = $aspitSession->logonUserType();

		//ログイン企業区分の設定
		If ($xintComType == 4) {
			//企業店舗ログイン時は企業本部ログインと同じ区分にする
			$xintComType = 3;
		}
		$xSql = <<< SQL
			SELECT
			      PO_掲示板ﾏｽﾀ_社内.掲示板CD AS cd
			     ,PO_掲示板ﾏｽﾀ_社内.掲示板名称 AS name
			  FROM PO_掲示板ﾏｽﾀ_社内
			 WHERE PO_掲示板ﾏｽﾀ_社内.企業区分  = :comtype
			   AND PO_掲示板ﾏｽﾀ_社内.企業CD    = :comcd
SQL;
		if($category) {
			// 掲示板カテゴリセレクトボックスが、"全て"以外の場合
			$xSql .= " AND PO_掲示板ﾏｽﾀ_社内.掲示板カテゴリCD = :category";
		}

		$xSql .= <<< SQL
			 ORDER BY
			      PO_掲示板ﾏｽﾀ_社内.掲示板カテゴリCD
			     ,PO_掲示板ﾏｽﾀ_社内.表示順
			     ,PO_掲示板ﾏｽﾀ_社内.掲示板CD
SQL;
		$stmt = $this->prepare($xSql);
		if($category){
			$stmt->bindStrValue('category', (string)$category);
		}
		$stmt->bindIntValue('comtype', $xintComType);
		$stmt->bindStrValue('comcd', $comCd);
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
					'apintToukouInf' => '',
					'apintToukouPtn' => '0',
					'apstrChikuList' => '',
					'apstrGyotaiList' => '',
					'apblnChkKigyo' => true,
					'apblnChkShiire' => true,
					'apstrSelKigyo' => '99999999999999',
					'apblnChkMaker' => true,
					'apstrSelShiire' =>'99999999999999',
					'apstrSelMaker' => '',
					'apstrToukouDay' => '',
					'wkFiles' => [],
					'apintCategory' => $data['apintCategory'] ?? $data['hidSrcSelCategory'] ?? null,
					'apintBbs' => $data['apintBbs'] ?? $data['hidSrcSelBbs'] ?? null,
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
				//ﾒｰﾙｱﾄﾞﾚｽがNULLの場合空文字を入れる
				$res['apstrEMail'] = $stmt->selectFirstRow();//NULL対応
				$stmt = null;

				//投稿者名をマスタから取得
				$xSql = "";
				$xSql .= "SELECT [TBL_投稿者名].[名称]";
				$xSql .= "  FROM (" . $this->commonGetSqlToukousyaName($comType);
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
				//① PO_掲示板新規_社内からデータを取得
				$xSql = "";
				$xSql .= "SELECT [TBL_投稿者名称].[名称]";
				$xSql .= "	   , [PO_掲示板新規_社内].[掲示板カテゴリCD]";
				$xSql .= "     , [PO_掲示板新規_社内].[掲示板CD]";
				$xSql .= "     , Convert(Varchar, [PO_掲示板新規_社内].[投稿日],120) [投稿日]"; //20190315 追加
				$xSql .= "     , [PO_掲示板新規_社内].[ﾀｲﾄﾙ]";
				$xSql .= "     , [PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ]";
				$xSql .= "     , [PO_掲示板新規_社内].[重要ﾌﾗｸﾞ]";
				$xSql .= "     , [PO_掲示板新規_社内].[内容]";
				$xSql .= "     , [PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ]";
				$xSql .= "     , [PO_掲示板新規_社内].[ﾒｰﾙｱﾄﾞﾚｽ]";
				$xSql .= "     , [PO_掲示板新規_社内].[掲載期間開始日]";
				$xSql .= "     , [PO_掲示板新規_社内].[掲載期間終了日]";
				$xSql .= "     , Isnull(Convert(Varchar, [PO_掲示板新規_社内].[回答期限日], 111), '') AS 回答期限日";
				$xSql .= "     , [PO_掲示板新規_社内].[添付ﾌﾗｸﾞ]";
				$xSql .= "     , [PO_掲示板新規_社内].[ﾌｧｲﾙ名1]";
				$xSql .= "     , [PO_掲示板新規_社内].[ﾌｧｲﾙ名1K]";
				$xSql .= "     , [PO_掲示板新規_社内].[投稿先種別]";
				$xSql .= "     , [PO_掲示板新規_社内].[投稿先パターンCD]";
				$xSql .= "  FROM [PO_掲示板新規_社内]";
				$xSql .= "  LEFT JOIN";
				$xSql .= "       (" . $this->commonGetSqlToukousyaName(0);
				$xSql .= "       ) AS TBL_投稿者名称";
				$xSql .= "    ON [PO_掲示板新規_社内].[企業区分] = [TBL_投稿者名称].[企業区分]";
				$xSql .= "   AND [PO_掲示板新規_社内].[企業CD]   = [TBL_投稿者名称].[企業CD]";
				$xSql .= "   AND [PO_掲示板新規_社内].[店舗CD]   = [TBL_投稿者名称].[店舗CD]";
				$xSql .= " WHERE [PO_掲示板新規_社内].[投稿番号] = :apstrToukouCd";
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
						'apintCategory' => $row['掲示板カテゴリCD'],
						'apintBbs' => $row['掲示板CD'],
				        'apstrToukouDay' => $row['投稿日'], //20190315追加
						'apstrTitle' => $row['ﾀｲﾄﾙ'],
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
						'apstrChikuList' => '',
						'apstrGyotaiList' => '',
				];

				$xSql = <<< SQL
					SELECT PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.ファイル名 AS ﾌｧｲﾙ名
					     , PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.フルパス
					  FROM PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
					 WHERE PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.投稿番号 = :apstrToukouCd
					   AND PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.連番 = 0
					 ORDER BY PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.枝番
SQL;
				//SQL実行
				//プリペアドステートメント
				$stmt = $this->prepare($xSql);
				$stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);

				$res['wkFiles'] = $stmt->selectArrayData();
				$stmt = null;

				if($res['wkFiles']){
					// Workファイルの削除
					$sql = '';
					$sql .= 'DELETE FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]';
					$sql .= ' WHERE [SESSIONID] =  :sessionId';
					$sql .= ' AND [作成日時] = :agstrCreateDate';

					// プリペアドステートメント
					$stmt = $this->prepare($sql);
					$stmt->bindStrValue('sessionId', $this->getAspitID());
					$stmt->bindStrValue('agstrCreateDate', $data['hidSysDate']);
					$stmt->executeSql();

					$xSql = <<< SQL
						INSERT INTO PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内 (
						       SESSIONID
						     , 作成日時
						     , ﾌｧｲﾙ名
						) VALUES
SQL;
					$fileSqls = [];
					$bindValues = [];
					foreach ($res['wkFiles'] as $key => $files){
						$fileSqls[] = "( :sessionId{$key} , :sysData{$key} , :fileName{$key} ) ";
						$bindValues += [
								"sessionId{$key}" => $this->getAspitID(),
								"sysData{$key}" => $data['hidSysDate'],
								"fileName{$key}" => $files['ﾌｧｲﾙ名']
						];
					}

					$xSql .= implode(' , ', $fileSqls);

					$stmt = $this->prepare($xSql);
					foreach ($bindValues as $key => $value){
						$stmt->bindStrValue($key, $value);
					}
					$stmt->executeSql();
				}


/*
				$xSql = <<< SQL
					SELECT 掲示板地区.地区CD AS cd
					      ,M_地区.地区名称 AS name
					  FROM 掲示板地区
					 INNER JOIN M_地区
					    ON 掲示板地区.地区CD = M_地区.地区CD
					 WHERE 掲示板地区.投稿番号 = :apstrToukouCd
					 ORDER BY 掲示板地区.地区CD
SQL;
				//SQL実行
				//プリペアドステートメント
				$stmt = $this->prepare($xSql);
				$stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);
				$chiku = $stmt->selectArrayData();

				$res['apstrChikuList'] = implode(',', Hash::format($chiku,['{n}.cd'], '%1$s'));
				$stmt = null;

				$xSql = <<< SQL
					SELECT 掲示板業態.業態CD AS cd
					      ,M_業態.業態名称 AS name
					  FROM 掲示板業態
					 INNER JOIN M_業態
					    ON 掲示板業態.業態CD = M_業態.業態CD
					 WHERE 掲示板業態.投稿番号 = :apstrToukouCd
					 ORDER BY 掲示板業態.業態CD
SQL;
				//SQL実行
				//プリペアドステートメント
				$stmt = $this->prepare($xSql);
				$stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);
				$gyodai = $stmt->selectArrayData();

				$res['apstrGyotaiList'] = implode(',', Hash::format($chiku,['{n}.cd'], '%1$s'));
				$stmt = null;
*/
				// switch ($res['apintToukouSbt']){
				// 	case 1:
				// 		$res['apintToukouInf'] = implode(' ',Hash::format($chiku,['{n}.name'], '%1$s'));
				// 		break;
				// 	case 2:
				// 		$res['apintToukouInf'] = implode(' ',Hash::format($chiku,['{n}.name'], '%1$s'));
				// 		break;
				// 	case 3:
				 		$res['apintToukouInf'] = '個別';
				// 		break;
				// }

				//③ M_掲示板投稿から投稿先を取得
				//0:企業分 1:仕入先分 2:ﾒｰｶｰ分
				for ($xIdx = 0; $xIdx <= 2; $xIdx++) {
					$xSql = "";
					$xSql .= "SELECT Right('000000000' + Cast([PO_掲示板投稿先_社内].[投稿先企業CD] AS Varchar), 9)";
					$xSql .= "       + Right('00000' + Cast([PO_掲示板投稿先_社内].[投稿先店舗CD] AS Varchar), 5)";
					$xSql .= "  FROM [PO_掲示板投稿先_社内]";
					$xSql .= " WHERE [PO_掲示板投稿先_社内].[投稿番号] = :apstrToukouCd";
					switch ($xIdx) {
						case 0:
							$xSql .= "   AND [PO_掲示板投稿先_社内].[投稿先企業区分] = 3";
							break;
						case 1:
							$xSql .= "   AND [PO_掲示板投稿先_社内].[投稿先企業区分] = 2";
							break;
						case 2:
							$xSql .= "   AND [PO_掲示板投稿先_社内].[投稿先企業区分] = 6";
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
			    //① PO_掲示板新規_社内からデータを取得
			    $xSql = "";
			    $xSql .= "SELECT [TBL_投稿者名称].[名称]";
			    $xSql .= "	   , [PO_掲示板新規_社内].[掲示板カテゴリCD]";
			    $xSql .= "     , [PO_掲示板新規_社内].[掲示板CD]";
			    $xSql .= "     , [PO_掲示板新規_社内].[ﾀｲﾄﾙ]";
			    $xSql .= "     , [PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ]";
			    $xSql .= "     , [PO_掲示板新規_社内].[重要ﾌﾗｸﾞ]";
			    $xSql .= "     , [PO_掲示板新規_社内].[内容]";
			    $xSql .= "     , [PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ]";
			    $xSql .= "     , [PO_掲示板新規_社内].[ﾒｰﾙｱﾄﾞﾚｽ]";
			    $xSql .= "     , [PO_掲示板新規_社内].[掲載期間開始日]";
			    $xSql .= "     , [PO_掲示板新規_社内].[掲載期間終了日]";
			    $xSql .= "     , Isnull(Convert(Varchar, [PO_掲示板新規_社内].[回答期限日], 111), '') AS 回答期限日";
			    $xSql .= "     , [PO_掲示板新規_社内].[投稿先種別]";
			    $xSql .= "     , [PO_掲示板新規_社内].[投稿先パターンCD]";
			    $xSql .= "  FROM [PO_掲示板新規_社内]";
			    $xSql .= "  LEFT JOIN";
			    $xSql .= "       (" . $this->commonGetSqlToukousyaName(0);
			    $xSql .= "       ) AS TBL_投稿者名称";
			    $xSql .= "    ON [PO_掲示板新規_社内].[企業区分] = [TBL_投稿者名称].[企業区分]";
			    $xSql .= "   AND [PO_掲示板新規_社内].[企業CD]   = [TBL_投稿者名称].[企業CD]";
			    $xSql .= "   AND [PO_掲示板新規_社内].[店舗CD]   = [TBL_投稿者名称].[店舗CD]";
			    $xSql .= " WHERE [PO_掲示板新規_社内].[投稿番号] = :apstrToukouCd";
			    //SQL実行
			    //プリペアドステートメント
			    $stmt = $this->prepare($xSql);
			    $stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);

			    $row = $stmt->selectFirstRow();
			    $stmt = null;

			    $nextMonth = Date::now()->addMonth(1)->subDay(1)->getTimestamp();
			    //複写登録時　投稿番号：新規採番、掲載期間：当日～1ヶ月、回答期限：空、添付ファイル：なし
			    $res = [
			        'apstrToukouCd' => '',
			        'apstrToukouSha' => $row['名称'],
			        'apintCategory' => $row['掲示板カテゴリCD'],
			        'apintBbs' => $row['掲示板CD'],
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
			        'apintToMonth' => date('m',$nextMonth),
			        'apintToDay' => date('d', $nextMonth),
			        'apintLimitYear' => '0',
			        'apintLimitMonth' => '0',
			        'apintLimitDay' => '0',
			        'apblnChkKigyo'  => true,
			        'apblnChkShiire' => true,
			        'apblnChkMaker'  => true,
			        'apintToukouSbt' => $row['投稿先種別'] ?: '0',
			        'apintToukouPtn' => $row['投稿先パターンCD'] ?:'0',
			        'wkFiles' => [],
			        'apstrChikuList' => '',
			        'apstrGyotaiList' => '',
			    ];

			    /*
			     $xSql = <<< SQL
			     SELECT 掲示板地区.地区CD AS cd
			     ,M_地区.地区名称 AS name
			     FROM 掲示板地区
			     INNER JOIN M_地区
			     ON 掲示板地区.地区CD = M_地区.地区CD
			     WHERE 掲示板地区.投稿番号 = :apstrToukouCd
			     ORDER BY 掲示板地区.地区CD
			     SQL;
			     //SQL実行
			     //プリペアドステートメント
			     $stmt = $this->prepare($xSql);
			     $stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);
			     $chiku = $stmt->selectArrayData();

			     $res['apstrChikuList'] = implode(',', Hash::format($chiku,['{n}.cd'], '%1$s'));
			     $stmt = null;

			     $xSql = <<< SQL
			     SELECT 掲示板業態.業態CD AS cd
			     ,M_業態.業態名称 AS name
			     FROM 掲示板業態
			     INNER JOIN M_業態
			     ON 掲示板業態.業態CD = M_業態.業態CD
			     WHERE 掲示板業態.投稿番号 = :apstrToukouCd
			     ORDER BY 掲示板業態.業態CD
			     SQL;
			     //SQL実行
			     //プリペアドステートメント
			     $stmt = $this->prepare($xSql);
			     $stmt->bindStrValue('apstrToukouCd', $data['hidToukouCd']);
			     $gyodai = $stmt->selectArrayData();

			     $res['apstrGyotaiList'] = implode(',', Hash::format($chiku,['{n}.cd'], '%1$s'));
			     $stmt = null;
			     */
			    // switch ($res['apintToukouSbt']){
			    // 	case 1:
			    // 		$res['apintToukouInf'] = implode(' ',Hash::format($chiku,['{n}.name'], '%1$s'));
			        // 		break;
			        // 	case 2:
			        // 		$res['apintToukouInf'] = implode(' ',Hash::format($chiku,['{n}.name'], '%1$s'));
			        // 		break;
			    // 	case 3:
			    $res['apintToukouInf'] = '個別';
			    // 		break;
			    // }

			    //③ M_掲示板投稿から投稿先を取得
			    //0:企業分 1:仕入先分 2:ﾒｰｶｰ分
			    for ($xIdx = 0; $xIdx <= 2; $xIdx++) {
			        $xSql = "";
			        $xSql .= "SELECT Right('000000000' + Cast([PO_掲示板投稿先_社内].[投稿先企業CD] AS Varchar), 9)";
			        $xSql .= "       + Right('00000' + Cast([PO_掲示板投稿先_社内].[投稿先店舗CD] AS Varchar), 5)";
			        $xSql .= "  FROM [PO_掲示板投稿先_社内]";
			        $xSql .= " WHERE [PO_掲示板投稿先_社内].[投稿番号] = :apstrToukouCd";
			        switch ($xIdx) {
			            case 0:
			                $xSql .= "   AND [PO_掲示板投稿先_社内].[投稿先企業区分] = 3";
			                break;
			            case 1:
			                $xSql .= "   AND [PO_掲示板投稿先_社内].[投稿先企業区分] = 2";
			                break;
			            case 2:
			                $xSql .= "   AND [PO_掲示板投稿先_社内].[投稿先企業区分] = 6";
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
			case 3:	//★ 修正の場合 ★(確認画面からの戻り用？)
				// 複数行取得
				$rows = $this->commonFileNames($data['hidSysDate']);

				$res = [
					'apstrToukouSha' => $data['hidToukouSha'],
					'apstrToukouCd' => $data['hidToukouCd'],
					'apintCategory' => $data['hidCategory'],
					'apintBbs' => $data['hidBbs'],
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
					'apstrChikuList' => $data['hidChikuList'],
					'apstrGyotaiList' => $data['hidGyotaiList'],
					'apintToukouInf' => $data['hidToukouInf'],
				    'apstrToukouDay' => $data['hidToukouDay'],//20190315追加
					'wkFiles' => $rows
				];
				break;
		}

		$res['selToukouLst'] = $this->tourokuToukousakiList($res);
		return $res;
	}

	/**
	 * Workテーブルからファイル名の列を取得する
	 */
	public function commonFileNames($createDate){

		$sessionId = $this->getAspitID();	// セッションID取得

		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' ﾌｧｲﾙ名';
		$sql .= ' FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内';
		$sql .= ' WHERE [SESSIONID] = :sessionId';
		$sql .= ' AND [作成日時] = :createDate';
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('createDate', $createDate);
		return $stmt->selectArrayData();
	}


	/**
	 * ワークテーブルにファイルを登録する
	 * @param array $data
	 */
	public function fileUploadInsertWKFile($data){
		$data['hidSessionId'] = $this->getAspitID();
		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		if(empty($data['fileInput'])){
			return;
		}

		$data['fileName'] = $data['fileInput']['name'];
		$data['file'] = file_get_contents($data['fileInput']['tmp_name']);
		$data['filesize'] = sprintf("%.5f",filesize($data['fileInput']['tmp_name']) / 1000 / 1000);

		$sql = '';
		$sql .= "INSERT INTO PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内 (";
		$sql .= "       SESSIONID";
		$sql .= "     , 作成日時";
		$sql .= "     , ﾌｧｲﾙ名";
		$sql .= "     , ﾌｧｲﾙ";
		$sql .= "     , ﾌｧｲﾙｻｲｽﾞ";
		$sql .= ") VALUES ( :hidSessionId{$i}str,:hidSysDate{$i}str,:fileName{$i}str, :file{$i}lob , :filesize{$i}str )";
		//プリペアドステートメント
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}

	/**
	 * ワークテーブルからファイルを削除する
	 * @param array $data
	 */
	public function fileUploadDeleteFile($data){
		$sql = '';
		$sql .= 'DELETE';
		$sql .= ' FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内';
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
	 * 関連取引先一覧のテーブル作成用SQL文字列を返却する
	 * @param unknown $vstrKigyoKbn
	 * @param unknown $vstrKigyoCd
	 * @param unknown $vstrTenpoCd
	 * @param unknown $vintGetPgKbn
	 * @param unknown $vintGetKigyoKbn
	 * @param CountUpIdx $i
	 * @return string
	 */
	 private function commonGetSqlInlineTableRelationalClient($vstrKigyoKbn, $vstrKigyoCd, $vstrTenpoCd, $vintGetPgKbn, $vintGetKigyoKbn,CountUpIdx $i): string {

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
					// 社内掲示板は、FC企業は表示しない
					//○ 企業
					// $xSqlKigyo .= "SELECT 3               AS 企業区分";
					// $xSqlKigyo .= "     , [M_企業].[企業CD]   AS 企業CD";
					// $xSqlKigyo .= "     , [M_店舗].[店舗CD]   AS 店舗CD";
					// $xSqlKigyo .= "     , [M_企業].[企業略称] AS 企業名称";
					// $xSqlKigyo .= "     , [M_店舗].[店舗名称] AS 店舗名称";
					// $xSqlKigyo .= "     , [M_企業].[企業ｶﾅ名称] AS 企業カナ名称";
					// $xSqlKigyo .= "     , [M_店舗].[店舗ｶﾅ名称] AS 店舗カナ名称";
					// $xSqlKigyo .= "  FROM [M_企業]";
					// $xSqlKigyo .= " INNER JOIN";
					// $xSqlKigyo .= "       [M_店舗]";
					// $xSqlKigyo .= "    ON [M_企業].[企業CD] = [M_店舗].[企業CD]";
					// $xSqlKigyo .= " WHERE [M_店舗].[店舗区分] = 1";
					// $xSqlKigyo .= "   AND [M_企業].[企業CD] IN (SELECT [M_店舗].[企業CD]";
					// $xSqlKigyo .= "                           FROM M_店舗";
					// $xSqlKigyo .= "                          WHERE [M_店舗].[FCｵｰﾅｰ企業CD] = :comCd{$i}";
					// $xSqlKigyo .= "                             OR [M_店舗].[FCｻﾞｰ企業CD] = :comCd{$i}";
					// $xSqlKigyo .= "                          UNION ";
					// $xSqlKigyo .= "                         SELECT [M_店舗].[FCｵｰﾅｰ企業CD]";
					// $xSqlKigyo .= "                           FROM M_店舗";
					// $xSqlKigyo .= "                          WHERE [M_店舗].[企業CD] = :comCd{$i}";
					// $xSqlKigyo .= "                          UNION ";
					// $xSqlKigyo .= "                         SELECT [M_店舗].[FCｻﾞｰ企業CD]";
					// $xSqlKigyo .= "                           FROM M_店舗";
					// $xSqlKigyo .= "                          WHERE [M_店舗].[企業CD] = :comCd{$i}";
					// $xSqlKigyo .= "                        )";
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
					$xSqlKigyo .= "     , [M_店舗].[業態CD] AS コード";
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
					// 社内掲示板は、FC企業は表示しない
					// $xSqlKigyo .= "    OR (    [M_店舗].[店舗区分] <> 1";
					// $xSqlKigyo .= "        AND (   [M_店舗].[FCｵｰﾅｰ企業CD] = :comCd{$i}";
					// $xSqlKigyo .= "             OR [M_店舗].[FCｻﾞｰ企業CD]  = :comCd{$i}";
					// $xSqlKigyo .= "            )";
					// $xSqlKigyo .= "       )";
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
					// 社内掲示板は、FC企業は表示しない
					// $xSqlKigyo .= "    OR (    [M_店舗].[店舗区分] = 1";
					// $xSqlKigyo .= "        AND (   [M_店舗].[企業CD] IN (SELECT DISTINCT [M_店舗].[FCｻﾞｰ企業CD]";
					// $xSqlKigyo .= "                                    FROM M_店舗";
					// $xSqlKigyo .= "                                   WHERE [M_店舗].[企業CD] = :comCd{$i}";
					// $xSqlKigyo .= "                                     AND [M_店舗].[店舗CD] = :brcCd{$i}";
					// $xSqlKigyo .= "                                 )";
					// $xSqlKigyo .= "             OR [M_店舗].[企業CD] IN (SELECT DISTINCT [M_店舗].[FCｵｰﾅｰ企業CD]";
					// $xSqlKigyo .= "                                    FROM M_店舗";
					// $xSqlKigyo .= "                                   WHERE [M_店舗].[企業CD] = :comCd{$i}";
					// $xSqlKigyo .= "                                     AND [M_店舗].[店舗CD] = :brcCd{$i}";
					// $xSqlKigyo .= "                                 )";
					// $xSqlKigyo .= "            )";
					// $xSqlKigyo .= "       )";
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
	 * ログイン者が選択可能な投稿先のリストを取得する為のSQLを返す
	 *
	 * @param unknown $vintKigyoKbn
	 * @param unknown $vblnFlgAll
	 * @param unknown $vbProcid
	 * @param unknown $i
	 * @return string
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
			$inlineSql = $this->commonGetSqlToukouSelectList($key, true, 'Intra', $i);
			if(!$inlineSql){
				continue;
			}
			$xSql = <<< SQL
			SELECT TBL_MAIN.ｺｰﾄﾞ
			     , TBL_MAIN.名称
SQL;
// 社外に合す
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
					  {$this->commonGetSqlToukouSelectList($key, true, 'Intra', $i)}
					  ) AS TBL_MAIN
SQL;
// 社外に合す
// 			if(!empty($value)){
// 				$selects = explode(',', $value);
// 				$csvs = [];
// 				foreach ($selects as $num => $item){
// 					$selectData['csv'.$num.'item'] = $item;
// 					$csvs[] = ':csv'.$num.'item'.$i;
// 				}
// 				$csv2string = implode(' , ', $csvs);

// 				$xSql .= <<< SQL
// 						  LEFT JOIN
// 						       (SELECT ｺｰﾄﾞ
// 						             , 名称
// 						          FROM ({$this->commonGetSqlToukouSelectList($key, true, 'Intra', $i)}) AS WK
// 						         WHERE ｺｰﾄﾞ IN ( {$csv2string} )
// 						       ) TBL_SUB
// 						    ON TBL_MAIN.ｺｰﾄﾞ = TBL_SUB.ｺｰﾄﾞ
// SQL;
// 			}
			$xSql .= <<< SQL
				 ORDER BY
				       TBL_MAIN.ｿｰﾄ順1
				     , TBL_MAIN.ｿｰﾄ順2
				     , TBL_MAIN.ｺｰﾄﾞ
SQL;

			$rows[$key] = $this->prepareAndBindValueArray($xSql, $selectData)->selectArrayData();
		}

		return $rows;
	}

	/**
	 * 掲示板新規を登録する
	 *
	 * @param array $data リクエストデータの配列
	 * @param bool $isUpdate 更新処理の場合True
	 * @return boolean 復活した回答が存在する場合true
	 */
	public function kakuninKeizibanTouroku(array $data, bool $isUpdate) : bool{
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
			$this->kakuninInsertToukouSinki($data);
		}else{
			$this->kakuninUpdateToukouSinki($data);
		}
		// $this->kakuninInsertTiku($data, $isUpdate);
		// $this->kakuninInsertGyotai($data, $isUpdate);
		$this->kakuninInsertToukousaki($data, $isUpdate);
		if($isUpdate){
			$isHukkatu = $this->kakuninKaitouHukkatu($data);
		}
		$this->kakuninDeleteToukousakiTyohuku($data);
		$this->kakuninUpdOrInsertBbsStatus($data, $isUpdate);
		return $isHukkatu;
	}

	private function kakuninDeleteToukousakiTyohuku($data){
		$i = new CountUpIdx();

		$sql = <<< SQL
			DELETE
			  FROM PO_掲示板投稿先_社内
			  FROM PO_掲示板投稿先_社内
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社内
			         WHERE 投稿先企業CD = 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL企業
			    ON PO_掲示板投稿先_社内.投稿番号       = TBL_ALL企業.投稿番号
			   AND PO_掲示板投稿先_社内.投稿先企業区分 = TBL_ALL企業.投稿先企業区分
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社内
			         WHERE 投稿先企業CD <> 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL店舗
			    ON PO_掲示板投稿先_社内.投稿番号       = TBL_ALL店舗.投稿番号
			   AND PO_掲示板投稿先_社内.投稿先企業区分 = TBL_ALL店舗.投稿先企業区分
			   AND PO_掲示板投稿先_社内.投稿先企業CD   = TBL_ALL店舗.投稿先企業CD
			 WHERE PO_掲示板投稿先_社内.投稿番号 = :hidToukouCd{$i}
			   AND (   (    TBL_ALL企業.投稿番号 Is Not Null
			            AND PO_掲示板投稿先_社内.投稿先企業CD <> 999999999
			           )
			        OR (    TBL_ALL店舗.投稿番号 Is Not Null
			            AND PO_掲示板投稿先_社内.投稿先企業CD <> 999999999
			            AND PO_掲示板投稿先_社内.投稿先店舗CD <> 99999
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
		$contentsID = "SNK";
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
				     , '掲示板'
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
	 * 掲示板新規を追加する
	 * @param array $data リクエストデータの配列
	 */
	private function kakuninInsertToukouSinki($data) {
		$i = new CountUpIdx();
		$sql = <<< SQL
			INSERT INTO PO_掲示板新規_社内
			     ( 投稿番号
			     , 掲示板種類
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
			     , 掲示板カテゴリCD
			     , 掲示板CD
				 , 投稿先種別
				 , 投稿先パターンCD )
			SELECT :hidToukouCd{$i}
				 , 99
			     , 0
				 , :kubun{$i}
			     , :comCd{$i}
			     , :brcCd{$i}
			     , :comName{$i} + :brcName{$i}
			     , GETDATE()
			     , :hidTitle{$i}
SQL;

		if ($data ['hidLimitYear']) {
			$sql .= ", Cast( :limitDate{$i} AS DateTime)";
		} else {
			$sql .= ", Null";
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
			     , CASE WHEN [SUB].[投稿番号] Is Null
			            THEN 0
			            ELSE 1 END
			     , Null
			     , 0
			     , :logonId{$i}
			     , :nowDate{$i}
			     , :hidCategory{$i}
			     , :hidBbs{$i}
			     , :hidToukouSbt{$i}
SQL;
		if($data['hidToukouSbt'] == 2){
			$sql .= ", :hidToukouPtn{$i}";
		}else{
			$sql .= ", null";
		}
		$sql .= <<< SQL
			  FROM ( SELECT
			        :hidToukouCd{$i} AS [投稿番号]
			       ) [MAIN]
			  LEFT JOIN
					( SELECT
						Distinct
						[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[投稿番号]
						FROM
				       		[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
						WHERE
						[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[投稿番号] = :hidToukouCd{$i}
					) [SUB]
			    ON [MAIN].[投稿番号] = [SUB].[投稿番号]
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}

	/**
	 * 掲示板新規を修正する
	 * @param array $data リクエストデータの配列
	 */
	private function kakuninUpdateToukouSinki(array $data){
		$i = new CountUpIdx();
		$sql = <<< SQL
			UPDATE PO_掲示板新規_社内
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
			     , 添付ﾌﾗｸﾞ       = CASE WHEN PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.投稿番号 Is Null
			                             THEN 0
			                             ELSE 1 END
			     , 添付ﾌｧｲﾙ       = Null
			     , 投稿先件数     = 0
				 , 投稿先種別       = :hidToukouSbt{$i}
				 , 投稿先パターンCD = :hidToukouPtn{$i}
			     , ﾕｰｻﾞID         = :logonId{$i}
			     , 更新日付       = :nowDate{$i}
			     , 掲示板カテゴリCD = :hidCategory{$i}
			     , 掲示板CD   = :hidBbs{$i}
			  FROM ( SELECT
			        :hidToukouCd{$i} AS 投稿番号
			       ) AS MAIN
			  LEFT JOIN
			       PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
			    ON MAIN.投稿番号 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.投稿番号
			 WHERE PO_掲示板新規_社内.投稿番号 = :hidToukouCd{$i}
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}

	/**
	 * 地区を追加する
	 * @param array $data リクエストデータの配列
	 * @param array $isUpdate 更新処理の時true
	 */
/*	private function kakuninInsertTiku(array $data, bool $isUpdate){
		$i = new CountUpIdx();
		if($isUpdate){
			$sql = <<< SQL
				DELETE
				  FROM 掲示板地区
				 WHERE 投稿番号 = :hidToukouCd{$i}
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();
		}

		if($data['hidToukouSbt'] != 1){
			return;
		}

		$sql = <<< SQL
			INSERT INTO 掲示板地区
			     ( 投稿番号
			     , 地区CD
			     , ﾕｰｻﾞID
			     , 更新日付
			) VALUES
SQL;
		$tikuList = explode(',', $data['hidChikuList']);
		$insertValues = [];
		foreach ($tikuList as $key => $value){
			$data['tiku'.$key.'csv'] = $value;
			$insertValues[] = <<< SQL
			(
			       :hidToukouCd{$i}
			     , :tiku{$key}csv{$i}
			     , :logonId{$i}
			     , :nowDate{$i}
			)
SQL;
		}

		$sql .= implode(',', $insertValues );
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}
*/

	/**
	 * 業態を追加する
	 * @param array $data リクエストデータの配列
	 * @param array $isUpdate 更新処理の時true
	 */
/*	private function kakuninInsertGyotai($data, $isUpdate){
		$i = new CountUpIdx();
		if($isUpdate){
			$sql = <<< SQL
				DELETE
				  FROM 掲示板業態
				 WHERE 投稿番号 = :hidToukouCd{$i}
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();
		}


		if($data['hidToukouSbt'] != 2){
			return;
		}

		$sql = <<< SQL
			INSERT INTO 掲示板業態
			     ( 投稿番号
			     , 業態CD
			     , ﾕｰｻﾞID
			     , 更新日付
			) VALUES
SQL;
		$tikuList = explode(',', $data['hidGyotaiList']);
		$insertValues = [];
		foreach ($tikuList as $key => $value){
			$data['gyotai'.$key.'csv'] = $value;
			$insertValues[] = <<< SQL
			(
			       :hidToukouCd{$i}
			     , :gyotai{$key}csv{$i}
			     , :logonId{$i}
			     , :nowDate{$i}
			)
SQL;
		}

		$sql .= implode(',', $insertValues );
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}
*/

	/**
	 * 投稿先を追加する
	 * @param array $data リクエストデータの配列
	 * @param array $isUpdate 更新処理の時true
	 */
	private function kakuninInsertToukousaki($data, $isUpdate){
		$i = new CountUpIdx();
		if($isUpdate){
			$sql = <<< SQL
				DELETE
				  FROM PO_掲示板投稿先_社内
				 WHERE 投稿番号 = :hidToukouCd{$i}
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();
		}

		if(empty($data['hidSelKigyo']) && empty($data['hidSelShiire']) && empty($data['hidSelMaker'])){
			return;
		}

		$sql = <<< SQL
			INSERT INTO PO_掲示板投稿先_社内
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
	 * 修正で投稿先から外れた回答先を復活する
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
			          FROM PO_掲示板回答_社内
			         WHERE :hidToukouCd{$i} = 投稿番号
			           AND 回答対象連番 = 0
			       ) AS TBL_回答
			    ON TBL_回答.投稿番号       = TBL_投稿番号.投稿番号
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社内
			         WHERE 投稿先企業CD = 999999999
			           AND 投稿先店舗CD = 99999
			       ) AS TBL_全体投稿
			    ON TBL_回答.投稿番号       = TBL_全体投稿.投稿番号
			   AND TBL_回答.回答元企業区分 = TBL_全体投稿.投稿先企業区分
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社内
			         WHERE 投稿先企業CD = 999999999
			           AND 投稿先店舗CD <> 99999
			       ) AS TBL_全店舗投稿
			    ON TBL_回答.投稿番号       = TBL_全体投稿.投稿番号
			   AND TBL_回答.回答元企業区分 = TBL_全体投稿.投稿先企業区分
			   AND TBL_回答.回答元企業CD   = TBL_全体投稿.投稿先企業CD
			  LEFT JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社内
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
			INSERT INTO PO_掲示板投稿先_社内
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
			          FROM PO_掲示板回答_社内
			         WHERE 投稿番号 = :hidToukouCd{$i}
			           AND 回答対象連番 = 0
			       ) AS TBL_回答
			  LEFT JOIN
			       PO_掲示板投稿先_社内
			    ON TBL_回答.投稿番号       = PO_掲示板投稿先_社内.投稿番号
			   AND TBL_回答.回答元企業区分 = PO_掲示板投稿先_社内.投稿先企業区分
			   AND TBL_回答.回答元企業CD   = PO_掲示板投稿先_社内.投稿先企業CD
			   AND TBL_回答.回答元店舗CD   = PO_掲示板投稿先_社内.投稿先店舗CD
			 WHERE PO_掲示板投稿先_社内.投稿先企業区分 Is Null
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();

		return (bool)$isHukkatu;
	}


	/**
	 * 掲示板ｽﾃｰﾀｽを更新する
	 * @param array $data リクエストデータの配列
	 * @param array $isUpdate 更新処理の時true
	 */
	private function kakuninUpdOrInsertBbsStatus($data, $isUpdate) {
		$i = new CountUpIdx();
		if (! $isUpdate) {
			$sql = <<< SQL
			INSERT INTO PO_掲示板ｽﾃｰﾀｽ_社内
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
			{$this->commonGetSqlInlineTableRelationalClient($data['userType'], $data['comCd'], $data['brcCd'], 2, 0, $i)}
			       ) AS M_取引先
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			          FROM PO_掲示板投稿先_社内
			         WHERE 投稿番号     = :hidToukouCd{$i}
			           AND 投稿先企業CD = 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL企業
			    ON M_取引先.企業区分 = TBL_ALL企業.投稿先企業区分
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			             , 投稿先企業CD
			          FROM PO_掲示板投稿先_社内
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
			          FROM PO_掲示板投稿先_社内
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
			  FROM PO_掲示板ｽﾃｰﾀｽ_社内
			 WHERE PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号 = :hidToukouCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社内.連番 = 0
			   AND PO_掲示板ｽﾃｰﾀｽ_社内.回答ﾌﾗｸﾞ = 0
SQL;
		$this->prepareAndBindValueArray ( $sql, $data )->executeSql ();

		$sql = <<< SQL
			INSERT INTO PO_掲示板ｽﾃｰﾀｽ_社内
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
			{$this->commonGetSqlInlineTableRelationalClient($data['userType'], $data['comCd'], $data['brcCd'], 2, 0, $i)}
			       ) AS M_取引先
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			          FROM PO_掲示板投稿先_社内
			         WHERE 投稿番号     = :hidToukouCd{$i}
			           AND 投稿先企業CD = 999999999
			           AND 投稿先店舗CD = 99999
			       ) TBL_ALL企業
			    ON M_取引先.企業区分 = TBL_ALL企業.投稿先企業区分
			  LEFT JOIN
			       (SELECT 投稿先企業区分
			             , 投稿先企業CD
			          FROM PO_掲示板投稿先_社内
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
			          FROM PO_掲示板投稿先_社内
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
			          FROM PO_掲示板ｽﾃｰﾀｽ_社内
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
			UPDATE PO_掲示板ｽﾃｰﾀｽ_社内
			   SET 既読ﾌﾗｸﾞ = 0
			 WHERE PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号 = :hidToukouCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社内.連番 = 0
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}

	/**
	 * ファイルを取得する
	 * @param unknown $fileName
	 * @param unknown $sysDate
	 * @param number $seqNo
	 * @param unknown $toukouCd
	 * @return array
	 */
	public function WKfileDownloadGetFile($fileName, $sysDate, $seqNo = 0, $toukouCd = null){
		$sessionId = $this->getAspitID();

		$sql = <<< SQL
			SELECT
			  [ﾌｧｲﾙ名]
			  , [ﾌｧｲﾙ]
			FROM
			  PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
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
				  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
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
	 * ワークテーブルのデータをPO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内テーブルに追加する
	 * @param unknown $data
	 * @param unknown $seqNo
	 */
	private function kakuninInsertFile($data, $seqNo){
		$sessionId = $this->getAspitID();

		$sql = <<< SQL
			SELECT
			  [ﾌｧｲﾙ名],
			  [ﾌｧｲﾙ]
			FROM
			  PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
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
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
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
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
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

		$subDir = DS.'portal'.DS.'bbsint'.DS;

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
			INTO PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内(
			  [投稿番号]
			  , [連番]
			  , [枝番]
			  , [ファイル名]
			  , [フルパス]
			  , [ファイルサイズ]
			  , [ﾕｰｻﾞID]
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
		}
		$stmt->executeSql();

		$sql = '';
		$sql .= 'DELETE FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]';
		$sql .= ' WHERE [SESSIONID] =  :sessionId';
		$sql .= ' AND [作成日時] = :agstrCreateDate';

		// プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $this->getAspitID());
		$stmt->bindStrValue('agstrCreateDate', $data['hidSysDate']);
		$stmt->executeSql();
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
			    , IsNull([PO_掲示板新規_社内].[ﾒｰﾙｱﾄﾞﾚｽ], '') [ﾒｰﾙｱﾄﾞﾚｽ]
			    , Convert(Varchar, [PO_掲示板新規_社内].[投稿日],120) [投稿日]
			    , [PO_掲示板新規_社内].[ﾀｲﾄﾙ]
			    , [PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ]
			    , [PO_掲示板新規_社内].[内容]
			    , [PO_掲示板新規_社内].[掲載期間開始日]
			    , [PO_掲示板新規_社内].[掲載期間終了日]
			    , [PO_掲示板新規_社内].[回答期限日]
			    , [PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ]
			    , [PO_掲示板新規_社内].[ファイル名1]
			    , [PO_掲示板新規_社内].[重要ﾌﾗｸﾞ]
			    , [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板カテゴリ名称]
			    , [PO_掲示板ﾏｽﾀ_社内].[掲示板名称]
			    , [PO_投稿先ﾊﾟﾀｰﾝ_社内].[投稿先パターン名]
			    , CASE WHEN [PO_掲示板新規_社内].[添付ﾌﾗｸﾞ] <> 0
			           THEN 1 ELSE 0
			       END AS [添付ﾌｧｲﾙ存在ﾌﾗｸﾞ]
			    , CASE WHEN (    [PO_掲示板新規_社内].[企業区分] = :xintComType{$i}int
			                 AND [PO_掲示板新規_社内].[企業CD]   = :comCd{$i}int
			                 AND [PO_掲示板新規_社内].[店舗CD]   = :brcCd{$i}int
			                )
			           THEN 1 ELSE 0
			       END AS [自投稿ﾌﾗｸﾞ]
			    , CASE WHEN (    (   [PO_掲示板新規_社内].[企業区分] <> :xintComType{$i}int
			                      OR [PO_掲示板新規_社内].[企業CD]   <> :comCd{$i}int
			                      OR [PO_掲示板新規_社内].[店舗CD]   <> :brcCd{$i}int
			                     )
			                 AND [TBL_自回答].[投稿番号] Is Null
			                 AND Convert(Varchar,ISNULL([PO_掲示板新規_社内].[回答期限日],GetDate()),111) >= Convert(Varchar,Getdate(),111)
			                 AND :userType{$i}int <> 1
			                )
			           THEN 1 ELSE 0
			       END AS [回答可能ﾌﾗｸﾞ]
			    , CASE WHEN (    [PO_掲示板新規_社内].[企業区分] = :xintComType{$i}int
			                 AND [PO_掲示板新規_社内].[企業CD]   = :comCd{$i}int
			                 AND [PO_掲示板新規_社内].[店舗CD]   = :brcCd{$i}int
			                 AND :userType{$i}int <> 1
			                )
			           THEN 1 ELSE 0
			       END AS [修正可能ﾌﾗｸﾞ]
			    , CASE WHEN [TBL_被回答].[投稿番号] Is Not Null
			           THEN 1 ELSE 0
			       END AS [被回答ﾌﾗｸﾞ]
				, CASE
				  WHEN [PO_掲示板新規_社内].[企業区分] = 3 THEN
				  	(select [M_店舗].[店舗名称] from  [M_店舗] where [企業CD] = [PO_掲示板新規_社内].[企業CD] and [店舗CD] = [PO_掲示板新規_社内].[店舗CD])
				  WHEN [PO_掲示板新規_社内].[企業区分] = 2 THEN
				  	(select [仕入先名称] from [M_仕入先] where [仕入先CD] = [PO_掲示板新規_社内].[企業CD])
				  END AS [店舗名称]
				, ISNULL(TBL_既読投稿.既読ﾌﾗｸﾞ , 0) AS 既読ﾌﾗｸﾞ
			 FROM [PO_掲示板新規_社内]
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
			   ON [PO_掲示板新規_社内].[企業区分] = [TBL_投稿者名称].[企業区分]
			  AND [PO_掲示板新規_社内].[企業CD]   = [TBL_投稿者名称].[企業CD]
			  AND [PO_掲示板新規_社内].[店舗CD]   = [TBL_投稿者名称].[店舗CD]
			 LEFT JOIN
			      (SELECT DISTINCT [投稿番号]
			         FROM [PO_掲示板回答_社内]
			        WHERE [PO_掲示板回答_社内].[回答元企業区分] = :xintComType{$i}int
			          AND [PO_掲示板回答_社内].[回答元企業CD]   = :comCd{$i}int
			          AND [PO_掲示板回答_社内].[回答元店舗CD]   = :brcCd{$i}int
			          AND [PO_掲示板回答_社内].[投稿番号]       = :hidToukouCd{$i}str
			      ) [TBL_自回答]
			   ON [PO_掲示板新規_社内].[投稿番号] = [TBL_自回答].[投稿番号]
			 LEFT JOIN
			      (SELECT DISTINCT [投稿番号]
			         FROM [PO_掲示板回答_社内]
			        WHERE [PO_掲示板回答_社内].[回答先企業区分] = :xintComType{$i}int
			          AND [PO_掲示板回答_社内].[回答先企業CD]   = :comCd{$i}int
			          AND [PO_掲示板回答_社内].[回答先店舗CD]   = :brcCd{$i}int
			          AND [PO_掲示板回答_社内].[投稿番号]       = :hidToukouCd{$i}str
			      ) [TBL_被回答]
			   ON [PO_掲示板新規_社内].[投稿番号] = [TBL_被回答].[投稿番号]
			  LEFT JOIN [M_ユーザ]
			    ON [PO_掲示板新規_社内].[ﾕｰｻﾞID] = [M_ユーザ].[ﾕｰｻﾞID]
			    and [PO_掲示板新規_社内].[企業CD] = [M_ユーザ].[企業CD]
			    and [PO_掲示板新規_社内].[店舗CD] = [M_ユーザ].[店舗CD]
			  LEFT JOIN [PO_投稿先ﾊﾟﾀｰﾝ_社内]
			    ON [PO_掲示板新規_社内].[投稿先パターンCD] = [PO_投稿先ﾊﾟﾀｰﾝ_社内].[投稿先パターンCD]
			    and [PO_掲示板新規_社内].[ﾕｰｻﾞID] = [PO_投稿先ﾊﾟﾀｰﾝ_社内].[ﾕｰｻﾞID]
			    and [PO_掲示板新規_社内].[企業CD] = [PO_投稿先ﾊﾟﾀｰﾝ_社内].[企業CD]
			    and [PO_掲示板新規_社内].[店舗CD] = [PO_投稿先ﾊﾟﾀｰﾝ_社内].[店舗CD]
			  LEFT JOIN [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内]
			    ON [PO_掲示板新規_社内].[企業区分] = [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業区分]
			    and [PO_掲示板新規_社内].[企業CD] = [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業CD]
			    and [PO_掲示板新規_社内].[掲示板カテゴリCD] = [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板カテゴリCD]
			  LEFT JOIN [PO_掲示板ﾏｽﾀ_社内]
			    ON [PO_掲示板新規_社内].[企業区分] = [PO_掲示板ﾏｽﾀ_社内].[企業区分]
			    and [PO_掲示板新規_社内].[企業CD] = [PO_掲示板ﾏｽﾀ_社内].[企業CD]
			    and [PO_掲示板新規_社内].[掲示板CD] = [PO_掲示板ﾏｽﾀ_社内].[掲示板CD]
			    and [PO_掲示板新規_社内].[掲示板カテゴリCD] = [PO_掲示板ﾏｽﾀ_社内].[掲示板カテゴリCD]
			  LEFT JOIN
                  (SELECT DISTINCT
                         投稿番号, 既読ﾌﾗｸﾞ
                    FROM PO_掲示板ｽﾃｰﾀｽ_社内
                   WHERE PO_掲示板ｽﾃｰﾀｽ_社内.連番 = 0
                     AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 = :kubun{$i}
                     AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   = :comCd{$i}
                     AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   = :brcCd{$i}
                     AND PO_掲示板ｽﾃｰﾀｽ_社内.既読ﾌﾗｸﾞ       = 1
                  ) TBL_既読投稿
                    ON PO_掲示板新規_社内.投稿番号     = TBL_既読投稿.投稿番号
			WHERE [PO_掲示板新規_社内].[投稿番号] = :hidToukouCd{$i}str
SQL;

		// プリペアドステートメント
		return $this->prepareWithData($sql, $data)->selectArrayData();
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
			  , [ファイルサイズ]
			FROM
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
			WHERE
			  [投稿番号] = :toukouCd{$i}
			  and [連番] = :seqNo{$i}
			  and [ファイル名] = :fileName{$i}
SQL;

		//プリペアドステートメント
		return $this->prepareAndBindValueArray($sql, $data)->selectFirstRow();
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
		FROM [PO_掲示板回答_社内]
		WHERE [投稿番号] = :hidToukouCd{$i}str
		  AND [連番] = :hidSeqNo{$i}str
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

		$this->conn->beginTransaction();

		try {
			$sql = <<< SQL
			DELETE
			FROM
			[PO_掲示板新規_社内]
			WHERE
			[投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
			DELETE
			FROM
			[PO_掲示板回答_社内]
			WHERE
			[投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();


			//ファイルデータの削除
			$sql = <<< SQL
				SELECT [フルパス]
				FROM
				  [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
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
			[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
			WHERE
			[投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

/*			$sql = <<< SQL
			DELETE
			FROM [掲示板地区]
			WHERE [投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
			DELETE
			FROM [掲示板業態]
			WHERE [投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();
*/
			$sql = <<< SQL
			DELETE
			FROM
			[PO_掲示板投稿先_社内]
			WHERE
			[投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
			DELETE
			FROM
			[PO_掲示板ｽﾃｰﾀｽ_社内]
			WHERE
			[投稿番号] = :hidToukouCd{$i}str
SQL;
			//プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$this->conn->commit();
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
			SELECT [PO_掲示板回答_社内].[連番]
				   ,[PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ]
			  FROM [PO_掲示板新規_社内]
			  LEFT JOIN
				   [PO_掲示板回答_社内]
				ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板回答_社内].[投稿番号]
			 WHERE [PO_掲示板新規_社内].[投稿番号] = :hidToukouCd{$i}str
			   AND [PO_掲示板回答_社内].[投稿番号] Is Not Null

SQL;
		if ($data['userType'] != '1') {
			$sql .= <<< SQL
			   AND (   [PO_掲示板新規_社内].[閲覧ﾌﾗｸﾞ] = 1
					OR (	[PO_掲示板回答_社内].[回答元企業区分] = :xintComType{$i}int
						AND [PO_掲示板回答_社内].[回答元企業CD]   = :comCd{$i}int
						AND [PO_掲示板回答_社内].[回答元店舗CD]   = :brcCd{$i}int
					   )
					OR (	[PO_掲示板回答_社内].[回答先企業区分] = :xintComType{$i}int
						AND [PO_掲示板回答_社内].[回答先企業CD]   = :comCd{$i}int
						AND [PO_掲示板回答_社内].[回答先店舗CD]   = :brcCd{$i}int
					   )
				   )

SQL;
		}
		$sql .= <<< SQL
			 ORDER BY
				   [PO_掲示板回答_社内].[連番]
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
			SELECT [PO_掲示板回答_社内].[連番]
				 , [PO_掲示板回答_社内].[階層CD]
				 , [TBL_投稿者名称].[名称]
				 , [PO_掲示板回答_社内].[更新日付]
				 , [PO_掲示板回答_社内].[回答日]
				 , CASE WHEN [PO_掲示板回答_社内].[更新日付] > [TBL_下位回答].[最古更新日時]
						THEN 1 ELSE 0
					END AS [日付赤字ﾌﾗｸﾞ]
				 , [PO_掲示板回答_社内].[ﾀｲﾄﾙ]
				 , [PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ]
				 , [PO_掲示板回答_社内].[重要ﾌﾗｸﾞ]
				 , [PO_掲示板回答_社内].[内容]
				 , [PO_掲示板回答_社内].[添付ﾌﾗｸﾞ]
				 , [PO_掲示板回答_社内].[回答親連番]
				 , [PO_掲示板回答_社内].[回答対象連番]
				 , [M_ﾕｰｻﾞ].[ﾒｰﾙｱﾄﾞﾚｽ]
				 , CASE WHEN (	[TBL_回答済み].[投稿番号] Is Null
							  AND [PO_掲示板回答_社内].[回答先企業区分] = :xintComType{$i}int
							  AND [PO_掲示板回答_社内].[回答先企業CD]   = :comCd{$i}int
							  AND [PO_掲示板回答_社内].[回答先店舗CD]   = :brcCd{$i}int
							  AND Convert(Varchar,ISNULL([PO_掲示板新規_社内].[回答期限日],GetDate()),111) >= Convert(Varchar,Getdate(),111)
							  AND :userType{$i}int <> 1
							 )
						THEN 1 ELSE 0
					END AS [回答可能ﾌﾗｸﾞ]
				 , CASE WHEN (	[PO_掲示板回答_社内].[回答元企業区分]   = :xintComType{$i}int
							  AND [PO_掲示板回答_社内].[回答元企業CD]   = :comCd{$i}int
							  AND [PO_掲示板回答_社内].[回答元店舗CD]   = :brcCd{$i}int
							  AND Convert(Varchar,ISNULL([PO_掲示板新規_社内].[回答期限日],GetDate()),111) >= Convert(Varchar,Getdate(),111)
							  AND :userType{$i}int <> 1
							 )
						THEN 1 ELSE 0
					END AS [修正可能ﾌﾗｸﾞ]
				 , CASE WHEN (	[PO_掲示板回答_社内].[回答元企業区分]   = :xintComType{$i}int
							  AND [PO_掲示板回答_社内].[回答元企業CD]   = :comCd{$i}int
							  AND [PO_掲示板回答_社内].[回答元店舗CD]   = :brcCd{$i}int
							 )
						THEN 1 ELSE 0
					END AS [自投稿ﾌﾗｸﾞ]
				 , CASE WHEN [TBL_回答済み].[投稿番号] Is Not Null
						THEN 1 ELSE 0
					END AS [被回答ﾌﾗｸﾞ]
				,  ISNULL(TBL_既読回答.既読ﾌﾗｸﾞ, 0) AS 既読ﾌﾗｸﾞ
				,  CASE WHEN [TBL_既読回答].[投稿番号] Is Null
						THEN 1 ELSE 0
					END AS [無関係ﾌﾗｸﾞ]
			  FROM [PO_掲示板新規_社内]
			  LEFT JOIN
				   [PO_掲示板回答_社内]
				ON [PO_掲示板新規_社内].[投稿番号] = [PO_掲示板回答_社内].[投稿番号]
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
				ON [PO_掲示板回答_社内].[回答元企業区分] = [TBL_投稿者名称].[企業区分]
			   AND [PO_掲示板回答_社内].[回答元企業CD]   = [TBL_投稿者名称].[企業CD]
			   AND [PO_掲示板回答_社内].[回答元店舗CD]   = [TBL_投稿者名称].[店舗CD]
			  LEFT JOIN [M_ユーザ]
				ON [PO_掲示板回答_社内].[ﾕｰｻﾞID] = [M_ユーザ].[ﾕｰｻﾞID]
			   AND [PO_掲示板回答_社内].[回答元企業CD]   = [M_ユーザ].[企業CD]
			   AND [PO_掲示板回答_社内].[回答元店舗CD]   = [M_ユーザ].[店舗CD]
			  LEFT JOIN
				   (SELECT [PO_掲示板回答_社内].[投稿番号]
						 , [PO_掲示板回答_社内].[連番]
						 , CASE WHEN [TBL_下位回答].[投稿番号] Is Null
								THEN '9999/99/99'
								ELSE MIN([TBL_下位回答].[更新日付])
							END AS [最古更新日時]
					  FROM [PO_掲示板回答_社内]
					  LEFT JOIN
						   [PO_掲示板回答_社内] AS [TBL_下位回答]
						ON [PO_掲示板回答_社内].[投稿番号]   = [TBL_下位回答].[投稿番号]
					   AND [PO_掲示板回答_社内].[回答親連番] = [TBL_下位回答].[回答親連番]
					   AND [PO_掲示板回答_社内].[階層CD]	 < [TBL_下位回答].[階層CD]
					 GROUP BY
						   [PO_掲示板回答_社内].[投稿番号]
						 , [PO_掲示板回答_社内].[連番]
						 , [TBL_下位回答].[投稿番号]
				   ) AS [TBL_下位回答]
				ON [PO_掲示板回答_社内].[投稿番号] = [TBL_下位回答].[投稿番号]
			   AND [PO_掲示板回答_社内].[連番]     = [TBL_下位回答].[連番]
			  LEFT JOIN (
					SELECT  投稿番号, 連番, 既読ﾌﾗｸﾞ
					  FROM
							 PO_掲示板ｽﾃｰﾀｽ_社内
				  	 WHERE
                          PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 = :kubun{$i}
                          AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   = :comCd{$i}
                          AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   = :brcCd{$i}
					) AS TBL_既読回答
	            ON [PO_掲示板回答_社内].[投稿番号]       = TBL_既読回答.投稿番号
	           AND [PO_掲示板回答_社内].[連番]           = TBL_既読回答.連番
			  LEFT JOIN
				   [PO_掲示板回答_社内] AS [TBL_回答済み]
				ON [PO_掲示板回答_社内].[投稿番号] = [TBL_回答済み].[投稿番号]
			   AND [PO_掲示板回答_社内].[連番]     = [TBL_回答済み].[回答対象連番]
			 WHERE [PO_掲示板新規_社内].[投稿番号] = :hidToukouCd{$i}
			   AND [PO_掲示板回答_社内].[投稿番号] Is Not Null
			   AND (   PO_掲示板新規_社内.閲覧ﾌﾗｸﾞ = 1
			        OR (    PO_掲示板回答_社内.回答元企業区分 =  :kubun{$i}
			            AND PO_掲示板回答_社内.回答元企業CD   =  :comCd{$i}
			            AND PO_掲示板回答_社内.回答元店舗CD   =  :brcCd{$i}
			           )
			        OR (    PO_掲示板回答_社内.回答先企業区分 =  :kubun{$i}
			            AND PO_掲示板回答_社内.回答先企業CD   =  :comCd{$i}
			            AND PO_掲示板回答_社内.回答先店舗CD   =  :brcCd{$i}
			           )
			       )
			 ORDER BY
				   [PO_掲示板新規_社内].[投稿番号] desc
				 , [PO_掲示板回答_社内].[回答親連番]
				 , [PO_掲示板回答_社内].[階層CD]
SQL;

		if ($data['selHyoujiKensuList'] != '0') {
			$data['hidHoziKensu'] = $data['selHyoujiKensuList'];
			$data['hidRcdNumber'] = $data['selHyoujiKensuList'] * ($data['hidPageNo'] - 1);
			$sql .= <<< SQL
			OFFSET :hidRcdNumber{$i}int ROWS FETCH NEXT :hidHoziKensu{$i}int ROWS ONLY
SQL;
		}
		$kaitouArray = $this->prepareWithData($sql, $data)->selectArrayData();
		if(!$kaitouArray){
			return [];
		}

		$sql = <<< SQL
			SELECT
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[連番]
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[ファイル名] as [ﾌｧｲﾙ名]
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[ファイルサイズ]
			FROM
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
			WHERE
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[投稿番号] = :hidToukouCd{$i}
			AND	[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[連番]     <> 0
			ORDER BY
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[枝番]
SQL;
		$fileArray = $this->prepareWithData($sql, $data)->selectArrayData();
		if(!$fileArray){
			return $kaitouArray;
		}

		return Hash::Map($kaitouArray, '{n}', function($array) use ($fileArray){
			$array['ﾌｧｲﾙ'] = Hash::extract($fileArray, '{n}[連番='.trim($array['連番']).']');
			return $array;
		});
	}

	/**
	 * 掲示板新規のファイルの一覧を取得する
	 */
	public function detailGetFileList($data){
		$i = new CountUpIdx();
		$sql = <<< SQL
		SELECT
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[ファイル名] as [ﾌｧｲﾙ名]
				,[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[ファイルサイズ]
			FROM
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
			WHERE
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[投稿番号] = :hidToukouCd{$i}
			AND [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[連番] = 0
			ORDER BY
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[枝番]
SQL;
		return $this->prepareWithData($sql, $data)->selectArrayData();
	}


	/**
	 * 掲示板回答のファイルの一覧を取得する
	 */
	public function detailGetKaitouFileList($data){
		$i = new CountUpIdx();
		$sql = <<< SQL
		SELECT
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[ファイル名] as [ﾌｧｲﾙ名]
				,[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[ファイルサイズ]
			FROM
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
			WHERE
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[投稿番号] = :hidToukouCd{$i}
			AND [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[連番] = :hidSeqNo{$i}
			ORDER BY
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[枝番]
SQL;
		return $this->prepareWithData($sql, $data)->selectArrayData();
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

		$sql .= $this->sendListGetSqlInlineTable_RelationalClient2($data);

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
				  [PO_掲示板投稿先_社内].[投稿先企業区分]
				FROM
				  [PO_掲示板投稿先_社内]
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
				  [PO_掲示板投稿先_社内]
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
				  [PO_掲示板投稿先_社内]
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
				  [PO_掲示板回答_社内]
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
					  FROM [PO_掲示板ｽﾃｰﾀｽ_社内]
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
		$sql = '';

		if ($this->isUserType ( UserType::SHIIRE ) && $this->data['brcCd'] == 0 ) {
			$sql .= <<< SQL
		                SELECT 2                         AS 企業区分
		                     , M_仕入先.仕入先CD         AS 企業CD
		                     , M_仕入先営業所.営業所CD   AS 店舗CD
		                     , M_仕入先.仕入先略称       AS 企業名称
		                     , M_仕入先営業所.営業所名称 AS 店舗名称
		                  FROM M_仕入先営業所
		                 INNER JOIN
		                       M_仕入先
		                    ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD
		                 WHERE M_仕入先.仕入先CD = :comCd{$i}
SQL;
		} elseif ($this->isUserType ( UserType::SHIIRE )) {
			$sql .= <<< SQL
		                SELECT 2                   AS 企業区分
		                     , M_仕入先.仕入先CD   AS 企業CD
		                     , 0                   AS 店舗CD
		                     , M_仕入先.仕入先略称 AS 企業名称
		                     , ''                  AS 店舗名称
		                  FROM M_仕入先
		                 WHERE M_仕入先.仕入先CD = :comCd{$i}
		                 UNION
		                SELECT 2                         AS 企業区分
		                     , M_仕入先.仕入先CD         AS 企業CD
		                     , M_仕入先営業所.営業所CD   AS 店舗CD
		                     , M_仕入先.仕入先略称       AS 企業名称
		                     , M_仕入先営業所.営業所名称 AS 店舗名称
		                  FROM M_仕入先営業所
		                 INNER JOIN
		                       M_仕入先
		                    ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD
		                 WHERE M_仕入先.仕入先CD = :comCd{$i}
		                   AND M_仕入先営業所.営業所CD <> :brcCd{$i}
SQL;
		} elseif ($this->isUserType ( UserType::HONBU )) {
			$sql .= <<< SQL
	                SELECT 3               AS 企業区分
	                     , M_企業.企業CD   AS 企業CD
	                     , M_店舗.店舗CD   AS 店舗CD
	                     , M_企業.企業略称 AS 企業名称
	                     , M_店舗.店舗名称 AS 店舗名称
	                  FROM M_企業
	                 INNER JOIN
	                       M_店舗
	                    ON M_企業.企業CD = M_店舗.企業CD
	                 WHERE (    M_店舗.企業CD =  :comCd{$i}
	                        AND M_店舗.店舗CD <> :brcCd{$i}
	                       )
SQL;
		} elseif ($this->isUserType ( UserType::TENPO )) {
			$sql .= <<< SQL
	                SELECT 3               AS 企業区分
	                     , M_企業.企業CD   AS 企業CD
	                     , M_店舗.店舗CD   AS 店舗CD
	                     , M_企業.企業略称 AS 企業名称
	                     , M_店舗.店舗名称 AS 店舗名称
	                  FROM M_企業
	                 INNER JOIN
	                       M_店舗
	                    ON M_企業.企業CD = M_店舗.企業CD
	                 WHERE (    M_店舗.企業CD =  :comCd{$i}
	                        AND M_店舗.店舗CD <> :brcCd{$i}
                       )
SQL;
		}

		return $sql;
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
				 [PO_掲示板回答_社内].[投稿番号]
				,[PO_掲示板回答_社内].[連番]
				,[PO_掲示板回答_社内].[ﾀｲﾄﾙ]
				,[TBL_投稿者名称].[名称] AS [回答者名称]
				,[PO_掲示板回答_社内].[重要ﾌﾗｸﾞ]
				,[M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ]
				,[PO_掲示板回答_社内].[更新日付]
				,CASE WHEN [PO_掲示板回答_社内].[更新日付] > [TBL_下位回答].[最古更新日時]
					THEN 1 ELSE 0
				END AS [日付赤字ﾌﾗｸﾞ]
				,[PO_掲示板回答_社内].[回答日]
				,[PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ]
				,format([PO_掲示板回答_社内].[回答日], 'yyyy年MM月dd日 HH時mm分') as [変換済回答日]
				,[PO_掲示板回答_社内].[内容]
			FROM [PO_掲示板回答_社内]
			INNER JOIN [M_ユーザ]
			   ON [PO_掲示板回答_社内].[ﾕｰｻﾞID] = [M_ユーザ].[ﾕｰｻﾞID]
			  AND [PO_掲示板回答_社内].[回答元企業CD] = [M_ユーザ].[企業CD]
			  AND [PO_掲示板回答_社内].[回答元店舗CD] = [M_ユーザ].[店舗CD]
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
				) AS [TBL_投稿者名称]
			   ON [PO_掲示板回答_社内].[回答元企業区分] = [TBL_投稿者名称].[企業区分]
			  AND [PO_掲示板回答_社内].[回答元企業CD]   = [TBL_投稿者名称].[企業CD]
			  AND [PO_掲示板回答_社内].[回答元店舗CD]   = [TBL_投稿者名称].[店舗CD]
			 LEFT JOIN
				(
					SELECT [PO_掲示板回答_社内].[投稿番号]
						 , [PO_掲示板回答_社内].[連番]
						 , CASE WHEN [TBL_下位回答].[投稿番号] Is Null
								THEN '9999/99/99'
								ELSE MIN([TBL_下位回答].[更新日付])
							END AS [最古更新日時]
					  FROM [PO_掲示板回答_社内]
					  LEFT JOIN
						   [PO_掲示板回答_社内] AS [TBL_下位回答]
						ON [PO_掲示板回答_社内].[投稿番号]   = [TBL_下位回答].[投稿番号]
					   AND [PO_掲示板回答_社内].[回答親連番] = [TBL_下位回答].[回答親連番]
					   AND [PO_掲示板回答_社内].[階層CD]	 < [TBL_下位回答].[階層CD]
					 GROUP BY
						   [PO_掲示板回答_社内].[投稿番号]
						 , [PO_掲示板回答_社内].[連番]
						 , [TBL_下位回答].[投稿番号]
				) AS [TBL_下位回答]
			   ON [PO_掲示板回答_社内].[投稿番号] = [TBL_下位回答].[投稿番号]
			  AND [PO_掲示板回答_社内].[連番]     = [TBL_下位回答].[連番]
			WHERE [PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
			  AND [PO_掲示板回答_社内].[連番] = :hidSeqNo{$i}str
SQL;

		$kaitou = $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
		$sql = <<< SQL
			SELECT
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[ファイル名] as [ﾌｧｲﾙ名]
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[ファイルサイズ]
			FROM
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
			WHERE
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[投稿番号] = :hidToukouCd{$i}
			AND	[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[連番]    = :hidSeqNo{$i}str
			ORDER BY
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[枝番]
SQL;
		$kaitou[0]['ﾌｧｲﾙ'] = $this->prepareWithData($sql, $data)->selectArrayData();

		// プリペアドステートメント
		return $kaitou;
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
			  [PO_掲示板回答_社内]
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
	public function henshinDelDeleteKaitou($data) {

		$i = $this->i;

		$this->conn->beginTransaction();

		try {
			//削除する回答データの回答対象の回答ﾌﾗｸﾞを０にする
			$sql = <<< SQL
				UPDATE [PO_掲示板回答_社内]
				   SET [回答ﾌﾗｸﾞ] = 0
				WHERE [投稿番号] = :hidToukouCd{$i}str
				  AND [連番] = (
				    SELECT
				      [回答対象連番]
				    FROM
				      [PO_掲示板回答_社内]
				    WHERE [投稿番号] = :hidToukouCd{$i}str
				      AND [連番] = :hidSeqNo{$i}str
				  )
SQL;
			// プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
				UPDATE [PO_掲示板ｽﾃｰﾀｽ_社内]
				SET
				  [PO_掲示板ｽﾃｰﾀｽ_社内].[回答ﾌﾗｸﾞ] = 0
				FROM
				  [PO_掲示板ｽﾃｰﾀｽ_社内]
				  LEFT JOIN [PO_掲示板回答_社内]
				    ON [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号]       = [PO_掲示板回答_社内].[投稿番号]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[連番]           = [PO_掲示板回答_社内].[回答対象連番]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿元企業区分] = [PO_掲示板回答_社内].[回答先企業区分]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿元企業CD]   = [PO_掲示板回答_社内].[回答先企業CD]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿元店舗CD]   = [PO_掲示板回答_社内].[回答先店舗CD]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業区分] = [PO_掲示板回答_社内].[回答元企業区分]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先企業CD]   = [PO_掲示板回答_社内].[回答元企業CD]
				   AND [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿先店舗CD]   = [PO_掲示板回答_社内].[回答元店舗CD]
				WHERE [PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号] = :hidToukouCd{$i}str
				  AND [PO_掲示板回答_社内].[連番] = :hidSeqNo{$i}str
SQL;
			// プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();



			//ファイルデータの削除
			$sql = <<< SQL
				SELECT [フルパス]
				FROM
				  [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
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


			//ファイルデータの削除
			$sql = <<< SQL
				DELETE
				FROM
				  [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
				WHERE [投稿番号] = :hidToukouCd{$i}str
				  AND [連番] = :hidSeqNo{$i}str
SQL;
			// プリペアドステートメント
			$this->prepareAndBindValueArray($sql, $data)->executeSql();


			//回答の削除
			$sql = <<< SQL
				DELETE
				FROM
				  [PO_掲示板回答_社内]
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
	 * 社内PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内を検索する
	 *
	 * @param array $data リクエストデータの配列
	 * @param bool $isUpdate 更新処理の場合True
	 * @return boolean 復活した回答が存在する場合true
	 */
	public function afGetCateMasData($data,$DispDispMode):array{

	$data['userType'] = $this->getAspitSession()->logonUserType(); // 利用者区分取得
	$data['comCd'] = $this->getAspitSession()->logonComCode();	// 企業CD取得
    $i = new CountUpIdx(); //カウントアップ用変数
	$data['nowDate'] = date("Y/m/d");
	//利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	if($data['userType'] == 4 || $data['userType'] == 5){
	    $data['userType'] = 3;
	}

	    //検索キーワードの分割＆曖昧検索用処理
	    if($data['txtKeyword'] ?? false){
	        // option's'によって全角スペースを半角に変換
	        $data['txtKeyword'] = mb_convert_kana($data['txtKeyword'], 's');
	        //正規表現での文字列分割
	        $data['txtKeyword'] = preg_split('/ +/', $data['txtKeyword'], -1, PREG_SPLIT_NO_EMPTY) ?? [];
	        //全ての切り出した文字列に&val（曖昧検索用の%）をつけている
	        array_walk($data['txtKeyword'], function(&$val){ $val = $this->formatToFuzzySearch($val); });
	    }
	    //echo '<pre>'.print_r($data,true).'</pre>';


	    $xSql = "";
	    $xSql .= "SELECT ";
	    $xSql .= "	   [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]";
	    $xSql .= "    ,[PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘ名称]";
	    $xSql .= "    ,[PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[表示順]";

	    $xSql .= " FROM ";
	    $xSql .= "	   [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内]";

	    $xSql .= " WHERE [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業区分]		   = :userType{$i}";
	    $xSql .= "   AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業CD]	   = :comCd{$i}";


	    //$xSqlWhere開始~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
	    $xSqlWhere = "";

	    //○ コードFrom -- 入力がある場合
	    if ($data["selcodeFrom"] <> "") {
	        $xSqlWhere .= " AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] >= :selcodeFrom{$i}";
	    }
	    //○ コードTo -- 入力がある場合
	    if ($data["selcodeTo"] <> "") {
	        $xSqlWhere .= " AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] <= :selcodeTo{$i}";
	    }

	    //○キーワードが入力されている場合
	    if (!empty($data["txtKeyword"])) {

	        //SQL文作成開始
	        $xSqlWhere .= " AND ";
	        $txtKeywordSql = [];

	        $paramSql = [];
	        foreach ($data['txtKeyword'] as $num => $keyword){
	            //キーワードに配列のキーである数と名前をつけて割り当てている
	            $data['keyword'.$num.'naiyouA'] = $keyword;

	            //文字結合してキーワードの数だけ作成している
	            $paramSql[] = '([PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘ名称] LIKE :keyword'.$num.'naiyouA'.$i." ESCAPE '?' )";
	        }

	        $txtKeywordSql[] = implode(' AND ', $paramSql);

	        $xSqlWhere .= implode(' OR', $txtKeywordSql);
	    }


	    //作成したWhere句を結合
	    $xSql .= $xSqlWhere;

	    //OREDER BY句//
	    if ($data['apintHyoujijunjo'] == 0){
    	    $xSql .= " ORDER BY";
    	    $xSql .= "        [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]";
    	    $xSql .= "     ,  [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[表示順]";
	    }
	    elseif ($data['apintHyoujijunjo'] == 1){
	        $xSql .= " ORDER BY";
	        $xSql .= "        [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[表示順]";
	        $xSql .= "     ,  [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]";
	    }

	    //SQL実行
	    //複数のプリペアドステートメントを行う
	    $stmt = $this->prepareAndBindValueArray($xSql,$data);

	    // 複数行取得
	    $rows = $stmt->selectArrayData();
	    $stmt = null;

	    //検索結果トップメッセージ総件数
	    $SearchDataCount = count($rows);
	    //表示件数によって検索結果の1ページを切り抜く
	    $from = $data["dispNum"] * (($data["hidMovePage"] ?? 1) -1);
	    $viewRows = array_slice($rows, $from, $data["dispNum"]);

	    return [$viewRows,$SearchDataCount];

	}

	/**
	 * 社内PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内初期値取得　（編集・削除）
	 * @param $data
	 * @return array
	 */
	public function afGetCateToukouInitData($data): array{
	    $aspitSession = $this->info->getAspitSession();
	    // ログイン種別の設定
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();   // 利用者区分取得
	    $rows = array();

	    $xSql = "";
	    $xSql .= "SELECT ";
	    $xSql .= "	   [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]";
	    $xSql .= "    ,[PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘ名称]";
	    $xSql .= "    ,[PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[表示順]";

	    $xSql .= " FROM ";
	    $xSql .= "	   [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内]";

	    $xSql .= " WHERE [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業区分]   = :userType";
	    $xSql .= "   AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業CD]	   = :comCd";
	    $xSql .= "   AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]  = :cateCd";
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('cateCd', $data['hidcateCd']);

	    // 1行取得
	    $rows = $stmt->selectFirstRow();
	    $stmt = null;

	    return $rows;
	}

	/**
	 * 社内PO_掲示板ﾏｽﾀ_社内存在確認
	 * @param $hidcateCd
	 * @return bool
	 */
	public function afCateDeleteChk($hidcateCd): bool{
	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();   // ユーザID取得

	    $xSql = "";
	    $xSql .= " SELECT TOP(1)* ";
	    $xSql .= "  FROM [PO_掲示板ﾏｽﾀ_社内]";
	    $xSql .= " WHERE [PO_掲示板ﾏｽﾀ_社内].[企業区分] = :userType";
	    $xSql .= "  AND [PO_掲示板ﾏｽﾀ_社内].[企業CD] = :comCd";
	    $xSql .= "  AND [PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] = :cateCd";

	    //利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	    if($logonUserType == 4 || $logonUserType == 5){
	        $logonUserType = 3;
	    }
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('cateCd', $hidcateCd);
	    // 1行取得
	    return  $stmt->selectExistData();
	}



	/**
	 * 社内PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内削除処理
	 * @param $data
	 * @return int
	 */
	public function afCateDelete($data): int{
	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();   // ユーザID取得

	    $xSql = "";
	    $xSql .= " DELETE";
	    $xSql .= "  FROM [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内]";
	    $xSql .= " WHERE [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業区分] = :userType";
	    $xSql .= "  AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業CD] = :comCd";
	    $xSql .= "  AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] = :cateCd";

	    //利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	    if($logonUserType == 4 || $logonUserType == 5){
	        $logonUserType = 3;
	    }
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('cateCd', $data['hidcateCd']);

	    // DELETE実行
	    $rowCount = $stmt->executeSql();
	    $stmt = NULL;

	    return $rowCount;
	}



	/**
	 * 社内PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内更新処理
	 * @param $data
	 * @return int
	 */
	public function afCateUpdate($data): int{
	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();	// 利用者区分取得
	    //システム日付取得
	    $date = date_create();
	    $nowDate = date('Y/m/d H:i:s');

	    $xSql = "";
	    $xSql .= " UPDATE [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内]";
	    $xSql .= "  SET  [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘ名称] = :meishou";
	    $xSql .= "      ,[PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[表示順] = :hyoujijun";
	    $xSql .= "      ,[PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[更新日付] = :nowdate";

	    $xSql .= " WHERE [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業区分] = :userType";
	    $xSql .= "   AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業CD] = :comCd";
	    $xSql .= "   AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] = :cateCd";

	    //利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	    if($logonUserType == 4 || $logonUserType == 5){
	        $logonUserType = 3;
	    }
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('meishou', $data['meishou']);
	    $stmt->bindIntValue('hyoujijun', $data['hyoujijun']);
	    $stmt->bindStrValue('nowdate', $nowDate);

	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('cateCd', $data['cateCd']);

	    // UPDATE実行
	    $rowCount = $stmt->executeSql();
	    $stmt = NULL;

	    return $rowCount;
	}

	/**
	 * 社内PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内新規登録
	 * @param$data
	 * @return int
	 */
	public function afShinkiCate($data) : int{

	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();	// 利用者区分取得
	    $logonUserId = $aspitSession->logonUserId();   // ユーザID取得
	    //システム日付取得
	    $date = date_create();
	    $nowDate = date('Y/m/d H:i:s');

	    $sql = <<< SQL
			INSERT INTO  [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内]
                        ([PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業区分]
                        , [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業CD]
                        , [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]
                        , [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘ名称]
                        , [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[表示順]
                        , [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[ﾕｰｻﾞID]
                        , [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[更新日付]
                        )
                          VALUES
                        ( :userType
                        , :comCd
                        , :cateCd
                        , :meishou
                        , :hyoujijun
                        , :userid
                        , :nowdate
                        )
SQL;

	    //利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	    if($logonUserType == 4 || $logonUserType == 5){
	       $logonUserType = 3;
	    }
	    //プリペアドステートメント
	    $stmt = $this->prepare($sql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('cateCd', $data['cateCd']);
	    $stmt->bindStrValue('meishou', $data['meishou']);
	    $stmt->bindIntValue('hyoujijun', $data['hyoujijun']);
	    $stmt->bindStrValue('userid', $logonUserId);
	    $stmt->bindStrValue('nowdate', $nowDate);

	    $rowCount = $stmt->executeSql();
	    return $rowCount;
	}

	/**
	 * 社内PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内コード重複チェック　
	 * @param $apintcode
	 * @return array
	 */
	public function afGetCatecodeChk($apintcode): bool{
	    $aspitSession = $this->info->getAspitSession();
	    // ログイン種別の設定
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();   // 利用者区分取得
	    $rows = array();

	    $xSql = "";
	    $xSql .= "SELECT TOP(1)*";

	    $xSql .= " FROM ";
	    $xSql .= "	   [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内]";

	    $xSql .= " WHERE [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業区分]   = :userType";
	    $xSql .= "   AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業CD]	   = :comCd";
	    $xSql .= "   AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]  = :cateCd";
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('cateCd', $apintcode);

	    return  $stmt->selectExistData();
	}


	/**
	 * PO_掲示板ﾏｽﾀ_社内
	 */

	/**
	 * PO_掲示板ﾏｽﾀ_社内を検索する
	 *
	 * @param $data,$DispDispMode
	 * @return array
	 */
	public function afGetMasterData($data,$DispDispMode):array{

	    $data['userType'] = $this->getAspitSession()->logonUserType(); // 利用者区分取得
	    $data['comCd'] = $this->getAspitSession()->logonComCode();	// 企業CD取得
	    $i = new CountUpIdx(); //カウントアップ用変数
	    $data['nowDate'] = date("Y/m/d");
	    //利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	    if($data['userType'] == 4 || $data['userType'] == 5){
	        $data['userType'] = 3;
	    }

	    //検索キーワードの分割＆曖昧検索用処理
	    if($data['txtKeyword'] ?? false){
	        // option's'によって全角スペースを半角に変換
	        $data['txtKeyword'] = mb_convert_kana($data['txtKeyword'], 's');
	        //正規表現での文字列分割
	        $data['txtKeyword'] = preg_split('/ +/', $data['txtKeyword'], -1, PREG_SPLIT_NO_EMPTY) ?? [];
	        //全ての切り出した文字列に&val（曖昧検索用の%）をつけている
	        array_walk($data['txtKeyword'], function(&$val){ $val = $this->formatToFuzzySearch($val); });
	    }
	    //echo '<pre>'.print_r($data,true).'</pre>';


	    $xSql = "";
	    $xSql .= "SELECT ";
	    $xSql .= "	   [PO_掲示板ﾏｽﾀ_社内].[掲示板CD]";
	    $xSql .= "    ,[PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]";
	    $xSql .= "    ,[PO_掲示板ﾏｽﾀ_社内].[掲示板名称]";
	    $xSql .= "    ,[PO_掲示板ﾏｽﾀ_社内].[表示順]";
	    $xSql .= "    ,[PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘ名称]";

	    $xSql .= " FROM ";
	    $xSql .= "	   [PO_掲示板ﾏｽﾀ_社内]";

	    $xSql .= " INNER JOIN ";
	    $xSql .= "	   [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内]";
	    $xSql .= "	   ON [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] = [PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]";

	    $xSql .= " WHERE [PO_掲示板ﾏｽﾀ_社内].[企業区分]    = :userType{$i}";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[企業CD]	   = :comCd{$i}";
	    $xSql .= "   AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業区分]	= :userType{$i}";
	    $xSql .= "   AND [PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内].[企業CD]	   = :comCd{$i}";


	    //$xSqlWhere開始~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
	    $xSqlWhere = "";

	    //○ コードFrom -- 入力がある場合
	    if ($data["selcodeFrom"] <> "") {
	        $xSqlWhere .= " AND [PO_掲示板ﾏｽﾀ_社内].[掲示板CD] >= :selcodeFrom{$i}";
	    }
	    //○ コードTo -- 入力がある場合
	    if ($data["selcodeTo"] <> "") {
	        $xSqlWhere .= " AND [PO_掲示板ﾏｽﾀ_社内].[掲示板CD] <= :selcodeTo{$i}";
	    }

	    //○キーワードが入力されている場合
	    if (!empty($data["txtKeyword"])) {

	        //SQL文作成開始
	        $xSqlWhere .= " AND ";
	        $txtKeywordSql = [];

	        $paramSql = [];
	        foreach ($data['txtKeyword'] as $num => $keyword){
	            //キーワードに配列のキーである数と名前をつけて割り当てている
	            $data['keyword'.$num.'naiyouA'] = $keyword;

	            //文字結合してキーワードの数だけ作成している
	            $paramSql[] = '([PO_掲示板ﾏｽﾀ_社内].[掲示板名称] LIKE :keyword'.$num.'naiyouA'.$i." ESCAPE '?' )";
	        }

	        $txtKeywordSql[] = implode(' AND ', $paramSql);

	        $xSqlWhere .= implode(' OR', $txtKeywordSql);
	    }

	    //○ 掲示板カテゴリ名称　-- 0以外の場合
	    if ($data["selCateCd"] <> "") {
	        $xSqlWhere .= " AND [PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] = :selCateCd{$i}";
	    }

	    //作成したWhere句を結合
	    $xSql .= $xSqlWhere;

	    //OREDER BY句//
	    if ($data['apintHyoujijunjo'] == 0){
	        $xSql .= " ORDER BY";
	        $xSql .= "        [PO_掲示板ﾏｽﾀ_社内].[掲示板CD]";
	        $xSql .= "     ,  [PO_掲示板ﾏｽﾀ_社内].[表示順]";
	    }
	    elseif ($data['apintHyoujijunjo'] == 1){
	        $xSql .= " ORDER BY";
	        $xSql .= "        [PO_掲示板ﾏｽﾀ_社内].[表示順]";
	        $xSql .= "     ,  [PO_掲示板ﾏｽﾀ_社内].[掲示板CD]";
	    }

	    //SQL実行
	    //複数のプリペアドステートメントを行う
	    $stmt = $this->prepareAndBindValueArray($xSql,$data);

	    // 複数行取得
	    $rows = $stmt->selectArrayData();
	    $stmt = null;

	    //検索結果トップメッセージ総件数
	    $SearchDataCount = count($rows);
	    //表示件数によって検索結果の1ページを切り抜く
	    $from = $data["dispNum"] * (($data["hidMovePage"] ?? 1) -1);
	    $viewRows = array_slice($rows, $from, $data["dispNum"]);

	    return [$viewRows,$SearchDataCount];

	}

	/**
	 * PO_掲示板ﾏｽﾀ_社内初期値取得　（編集・削除）
	 * @param $data
	 * @return array
	 */
	public function afGetMasterTourokuInitData($data): array{
	    $aspitSession = $this->info->getAspitSession();
	    // ログイン種別の設定
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();   // 利用者区分取得
	    $rows = array();

	    $xSql = "";
	    $xSql .= "SELECT ";
	    $xSql .= "	   [PO_掲示板ﾏｽﾀ_社内].[掲示板CD]";
	    $xSql .= "    ,[PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]";
	    $xSql .= "    ,[PO_掲示板ﾏｽﾀ_社内].[掲示板名称]";
	    $xSql .= "    ,[PO_掲示板ﾏｽﾀ_社内].[表示順]";

	    $xSql .= " FROM ";
	    $xSql .= "	   [PO_掲示板ﾏｽﾀ_社内]";

	    $xSql .= " WHERE [PO_掲示板ﾏｽﾀ_社内].[企業区分]   = :userType";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[企業CD]	   = :comCd";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]  = :cateCd";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[掲示板CD]  = :masterCd";
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('cateCd', $data['hidCateCd']);
	    $stmt->bindIntValue('masterCd', $data['hidMasterCd']);

	    // 1行取得
	    $rows = $stmt->selectFirstRow();
	    $stmt = null;

	    return $rows;
	}

	/**
	 * 社内掲示板存在確認
	 * @param $hidcateCd,$hidmasterCd
	 * @return bool
	 */
	public function afMasterDeleteChk($hidcateCd,$hidmasterCd): bool{
	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();   // ユーザID取得

	    $xSql = "";
	    $xSql .= " SELECT TOP(1)* ";
	    $xSql .= "  FROM [PO_掲示板新規_社内]";
	    $xSql .= " WHERE [PO_掲示板新規_社内].[企業区分] = :userType";
	    $xSql .= "  AND [PO_掲示板新規_社内].[企業CD] = :comCd";
	    $xSql .= "  AND [PO_掲示板新規_社内].[掲示板ｶﾃｺﾞﾘCD] = :CateCd";
	    $xSql .= "  AND [PO_掲示板新規_社内].[掲示板CD] = :MasterCd";

	    //利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	    if($logonUserType == 4 || $logonUserType == 5){
	        $logonUserType = 3;
	    }
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('CateCd', $hidcateCd);
	    $stmt->bindIntValue('MasterCd', $hidmasterCd);
	    // 1行取得
	    return  $stmt->selectExistData();
	}

	/**
	 * 社内PO_掲示板ﾏｽﾀ_社内コード重複チェック　
	 * @param $apintcode,$apintcatecd
	 * @return array
	 */
	public function afGetMastercodeChk($apintcode,$apintcatecd): bool{
	    $aspitSession = $this->info->getAspitSession();
	    // ログイン種別の設定
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();   // 利用者区分取得
	    $rows = array();

	    $xSql = "";
	    $xSql .= "SELECT TOP(1)*";

	    $xSql .= " FROM ";
	    $xSql .= "	   [PO_掲示板ﾏｽﾀ_社内]";

	    $xSql .= " WHERE [PO_掲示板ﾏｽﾀ_社内].[企業区分]   = :userType";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[企業CD]	   = :comCd";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]  = :CateCd";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[掲示板CD]  = :MasterCd";

	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('CateCd', $apintcatecd);
	    $stmt->bindIntValue('MasterCd', $apintcode);

	    return  $stmt->selectExistData();
	}


	/**
	 * 社内PO_掲示板ﾏｽﾀ_社内削除処理
	 * @param $data
	 * @return int
	 */
	public function afMasterDelete($data): int{
	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();   // ユーザID取得

	    $xSql = "";
	    $xSql .= " DELETE";
	    $xSql .= "  FROM [PO_掲示板ﾏｽﾀ_社内]";
	    $xSql .= " WHERE [PO_掲示板ﾏｽﾀ_社内].[企業区分] = :userType";
	    $xSql .= "  AND [PO_掲示板ﾏｽﾀ_社内].[企業CD] = :comCd";
	    $xSql .= "  AND [PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] = :CateCd";
	    $xSql .= "  AND [PO_掲示板ﾏｽﾀ_社内].[掲示板CD] = :MasterCd";

	    //利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	    if($logonUserType == 4 || $logonUserType == 5){
	        $logonUserType = 3;
	    }
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('CateCd', $data['hidCateCd']);
	    $stmt->bindIntValue('MasterCd', $data['hidMasterCd']);

	    // DELETE実行
	    $rowCount = $stmt->executeSql();
	    $stmt = NULL;

	    return $rowCount;
	}


	/**
	 * 社内PO_掲示板ﾏｽﾀ_社内更新処理
	 * @param $data
	 * @return array
	 */
	public function afMasterUpdate($data): int{
	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();	// 利用者区分取得
        //システム日付取得
	    $date = date_create();
	    $nowDate = date('Y/m/d H:i:s');

	    $xSql = "";
	    $xSql .= " UPDATE [PO_掲示板ﾏｽﾀ_社内]";
	    $xSql .= "  SET  [PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] = :CateCd";
	    $xSql .= "      ,[PO_掲示板ﾏｽﾀ_社内].[掲示板名称] = :meishou";
	    $xSql .= "      ,[PO_掲示板ﾏｽﾀ_社内].[表示順] = :hyoujijun";
	    $xSql .= "      ,[PO_掲示板ﾏｽﾀ_社内].[更新日付] = :nowdate";

	    $xSql .= " WHERE [PO_掲示板ﾏｽﾀ_社内].[企業区分] = :userType";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[企業CD] = :comCd";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD] = :hidCateCd";
	    $xSql .= "   AND [PO_掲示板ﾏｽﾀ_社内].[掲示板CD] = :MasterCd";

	    //利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	    if($logonUserType == 4 || $logonUserType == 5){
	        $logonUserType = 3;
	    }
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindIntValue('CateCd', $data['CateCd']);
	    $stmt->bindStrValue('meishou', $data['meishou']);
	    $stmt->bindIntValue('hyoujijun', $data['hyoujijun']);
	    $stmt->bindStrValue('nowdate', $nowDate);

	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('hidCateCd', $data['hidCateCd']);
	    $stmt->bindIntValue('MasterCd', $data['hidMasterCd']);

	    // UPDATE実行
	    $rowCount = $stmt->executeSql();
	    $stmt = NULL;

	    return $rowCount;
	}

	/**
	 * 社内PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内新規登録
	 *
	 * @param array $data リクエストデータの配列
	 * @param bool $isUpdate 更新処理の場合True
	 * @return boolean 復活した回答が存在する場合true
	 */
	public function afShinkiMaster($data) : int{

	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserType = $aspitSession->logonUserType();	// 利用者区分取得
	    $logonUserId = $aspitSession->logonUserId();   // ユーザID取得
	    //システム日付取得
	    $date = date_create();
	    $nowDate = date('Y/m/d H:i:s');

	    $sql = <<< SQL
			INSERT INTO  [PO_掲示板ﾏｽﾀ_社内]
                        ([PO_掲示板ﾏｽﾀ_社内].[企業区分]
                        , [PO_掲示板ﾏｽﾀ_社内].[企業CD]
                        , [PO_掲示板ﾏｽﾀ_社内].[掲示板CD]
                        , [PO_掲示板ﾏｽﾀ_社内].[掲示板ｶﾃｺﾞﾘCD]
                        , [PO_掲示板ﾏｽﾀ_社内].[掲示板名称]
                        , [PO_掲示板ﾏｽﾀ_社内].[表示順]
                        , [PO_掲示板ﾏｽﾀ_社内].[ﾕｰｻﾞID]
                        , [PO_掲示板ﾏｽﾀ_社内].[更新日付]
                        )
                          VALUES
                        ( :userType
                        , :comCd
                        , :MasterCd
                        , :CateCd
                        , :meishou
                        , :hyoujijun
                        , :userid
                        , :nowdate
                        )
SQL;

	    //利用者区分(利用者区分が4(店舗)または5(SV)である場合は3(本部)とする)
	    if($logonUserType == 4 || $logonUserType == 5){
	        $logonUserType = 3;
	    }
	    //プリペアドステートメント
	    $stmt = $this->prepare($sql);
	    $stmt->bindStrValue('userType', $logonUserType);
	    $stmt->bindIntValue('comCd', $logonComCode);
	    $stmt->bindIntValue('MasterCd', $data['MasterCd']);
	    $stmt->bindIntValue('CateCd', $data['CateCd']);
	    $stmt->bindStrValue('meishou', $data['meishou']);
	    $stmt->bindIntValue('hyoujijun', $data['hyoujijun']);
	    $stmt->bindStrValue('userid', $logonUserId);
	    $stmt->bindStrValue('nowdate', $nowDate);

	    $rowCount = $stmt->executeSql();
	    return $rowCount;
	}

	/**
	 * (社内掲示板返信画面)掲示板情報取得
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
				, IsNull([PO_掲示板新規_社内].[ﾒｰﾙｱﾄﾞﾚｽ], '') AS [ﾒｰﾙｱﾄﾞﾚｽ]
				, Convert(Varchar, [PO_掲示板新規_社内].[投稿日], 120) AS [投稿日]
				, [PO_掲示板新規_社内].[ﾀｲﾄﾙ]
				, [PO_掲示板新規_社内].[要回答ﾌﾗｸﾞ]
				, [PO_掲示板新規_社内].[重要ﾌﾗｸﾞ]
				, [PO_掲示板新規_社内].[内容]
				, Convert(Varchar, [PO_掲示板新規_社内].[回答期限日], 120) AS [回答期限日]
				, [PO_掲示板新規_社内].[掲載期間開始日]
				, [PO_掲示板新規_社内].[掲載期間終了日]
				, CASE WHEN [PO_掲示板新規_社内].[添付ﾌﾗｸﾞ] <> 0
						THEN 1 ELSE 0
					END AS [添付ﾌｧｲﾙ存在ﾌﾗｸﾞ]
				, CASE WHEN (   [PO_掲示板新規_社内].[企業区分] = :xintComType{$i}int
							AND [PO_掲示板新規_社内].[企業CD]   = :comCd{$i}int
							AND [PO_掲示板新規_社内].[店舗CD]   = :brcCd{$i}int

							)
						THEN 1 ELSE 0
					END AS [自投稿ﾌﾗｸﾞ]
				, CASE WHEN (   (  [PO_掲示板新規_社内].[企業区分] <>  :xintComType{$i}int
								OR [PO_掲示板新規_社内].[企業CD]   <> :comCd{$i}int
								OR [PO_掲示板新規_社内].[店舗CD]   <> :brcCd{$i}int

								)
							AND [TBL_自回答].[投稿番号] Is Null
							AND Convert(Varchar,ISNULL([PO_掲示板新規_社内].[回答期限日],GetDate()),111) >= Convert(Varchar,Getdate(),111)
							AND :xintComType{$i}int <> 1
							)
						THEN 1 ELSE 0
					END AS [回答可能ﾌﾗｸﾞ]
				, CASE WHEN (   [PO_掲示板新規_社内].[企業区分] =  :xintComType{$i}int
							AND [PO_掲示板新規_社内].[企業CD]   = :comCd{$i}int
							AND [PO_掲示板新規_社内].[店舗CD]   = :brcCd{$i}int

							AND :xintComType{$i}int <> 1
							)
						THEN 1 ELSE 0
					END AS [修正可能ﾌﾗｸﾞ]
				, CASE WHEN [TBL_被回答].[投稿番号] Is Not Null
						THEN 1 ELSE 0
					END AS [被回答ﾌﾗｸﾞ]
			FROM [PO_掲示板新規_社内]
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
				ON [PO_掲示板新規_社内].[企業区分] = [TBL_投稿者名称].[企業区分]
			AND [PO_掲示板新規_社内].[企業CD]   = [TBL_投稿者名称].[企業CD]
			AND [PO_掲示板新規_社内].[店舗CD]   = [TBL_投稿者名称].[店舗CD]
			LEFT JOIN
				(SELECT DISTINCT [投稿番号]
					FROM [PO_掲示板回答_社内]
					WHERE [PO_掲示板回答_社内].[階層CD] = 1
					AND [PO_掲示板回答_社内].[回答元企業区分] = :xintComType{$i}int
					AND [PO_掲示板回答_社内].[回答元企業CD]   = :comCd{$i}int
					AND [PO_掲示板回答_社内].[回答元店舗CD]   = :brcCd{$i}int

					AND [PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
				) [TBL_自回答]
				ON [PO_掲示板新規_社内].[投稿番号] = [TBL_自回答].[投稿番号]
			LEFT JOIN
				(SELECT DISTINCT [投稿番号]
					FROM [PO_掲示板回答_社内]
					WHERE [PO_掲示板回答_社内].[階層CD] = 1
					AND [PO_掲示板回答_社内].[回答先企業区分] = :xintComType{$i}int
					AND [PO_掲示板回答_社内].[回答先企業CD]   = :comCd{$i}int
					AND [PO_掲示板回答_社内].[回答先店舗CD]   = :brcCd{$i}int

					AND [PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
				) [TBL_被回答]
				ON [PO_掲示板新規_社内].[投稿番号] = [TBL_被回答].[投稿番号]
			WHERE [PO_掲示板新規_社内].[投稿番号] = :hidToukouCd{$i}str
SQL;
		$row = $this->prepareAndBindValueArray($xSql, $data)->selectArrayData();
		$row[0]['ファイル'] = $this->detailGetFileList($data);
		// SQLの実行
		return $row;
	}

	/**
	 * (社内掲示板返信画面)回答情報取得
	 * @param array $data
	 * @return array
	 */
	public function kaitouGetKaitouInfomations($data): array {

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		$xSql = <<< SQL
			SELECT
				[PO_掲示板回答_社内].[連番]
				, [PO_掲示板回答_社内].[階層CD]
				, [PO_掲示板回答_社内].[ﾀｲﾄﾙ]
				, [TBL_投稿者名称].[名称] AS [回答者名称]
				, [PO_掲示板回答_社内].[回答日]
				, [PO_掲示板回答_社内].[内容]
				, [PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ]
				, [PO_掲示板回答_社内].[重要ﾌﾗｸﾞ]
				, [PO_掲示板回答_社内].[更新日付]
				, [M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ]
			FROM
				[PO_掲示板回答_社内]
				LEFT JOIN [M_ユーザ]
					ON [PO_掲示板回答_社内].[ユーザID] = [M_ユーザ].[ユーザID]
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
					) AS [TBL_投稿者名称]
					ON [PO_掲示板回答_社内].[回答元企業区分] = [TBL_投稿者名称].[企業区分]
				AND [PO_掲示板回答_社内].[回答元企業CD]   = [TBL_投稿者名称].[企業CD]
				AND [PO_掲示板回答_社内].[回答元店舗CD]   = [TBL_投稿者名称].[店舗CD]
			WHERE
				[PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
SQL;

		if ($data['hidUpdFlg'] == 1) {
			// 修正モードで、画面一覧表示部分取得の場合
			$xSql .= <<< SQL
				AND [PO_掲示板回答_社内].[連番] = :hidParentSeqNo{$i}str
SQL;
		} else {
			// それ以外の場合
			$xSql .= <<< SQL
				AND [PO_掲示板回答_社内].[連番] = :hidSeqNo{$i}str
				AND [PO_掲示板回答_社内].[階層CD] = :hidKaisou{$i}str
SQL;
		}

		$row = $this->prepareAndBindValueArray($xSql, $data)->selectArrayData();

		if ($data['hidUpdFlg'] == 1) {
			$row[0]['ファイル'] = $this->detailGetKaitouFileList(['hidSeqNo' => $data['hidParentSeqNo']] + $data);
		}else{
			$row[0]['ファイル'] = $this->detailGetKaitouFileList($data);
		}

		// SQLの実行
		return $row;
	}

	/**
	 * (社内掲示板返信画面)ファイル情報取得
	 * @param array $data
	 * @return array
	 */
	public function kaitouGetFileInfomations($data): array {

		$xSql = <<< SQL
			SELECT
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[ファイル名] as [ﾌｧｲﾙ名]
				, [PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[フルパス]
			FROM
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
			WHERE
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[投稿番号] = :toukouCd
			AND	[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[連番]     = :seqNo
			ORDER BY
				[PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[枝番]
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
				[PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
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
			INTO [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内] ([SESSIONID], [作成日時], [ﾌｧｲﾙ名])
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
	 * (社内掲示板返信確認画面)ユーザ情報取得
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
		return $stmt->selectArraydata();
	}

	/**
	 * (社内掲示板返信確認画面)ワークテーブルのファイル情報の取得
	 * @param array $data
	 * @return array
	 */
	public function kaitouKakuninGetWkTableFileInfomations($data): array {

		$xSql = <<< SQL
			SELECT
				[ﾌｧｲﾙ名]
				, [ﾌｧｲﾙｻｲｽﾞ]
			FROM
				[PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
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
	 * (共通機能)ワークテーブルのファイル情報の削除
	 * @param array $data
	 */
	public function commonDeleteWkFiles($data) {

		$xSql = <<< SQL
			DELETE
			FROM
				[PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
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
	 * (社内掲示板返信確認画面)回答の登録処理
	 * @param array $data
	 * @return string 新連番
	 */
	public function kaitouKakuninInsertKaitou($data): string {

		$aspitSession = $this->getAspitSession();

		$data['comCd'] = $aspitSession->logonComCode();
		$data['brcCd'] = $aspitSession->logonBrcCode();
		$data['comName'] = $aspitSession->logonComName();
		$data['brcName'] = $aspitSession->logonBrcName();
		$data['xintComType'] = $aspitSession->logonUserType();
		$data['userId'] = $aspitSession->logonUserId();
		if ($data['xintComType'] == UserType::TENPO) {
			$data['xintComType'] = UserType::HONBU;
		}
		$data['cfSetDatetime'] = date('Y/m/d H:i:s');
		$data['sessionID'] = $this->getAspitID();

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		// PO_掲示板回答_社内テーブルに回答内容を登録
		$xSql = <<< SQL
			INSERT
			INTO [PO_掲示板回答_社内] (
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
				SELECT [PO_掲示板新規_社内].[投稿番号]
					, [WM_新連番].[新連番]
					, :xintComType{$i}int
					, :comCd{$i}int
					, :brcCd{$i}int
					, [PO_掲示板新規_社内].[企業区分]
					, [PO_掲示板新規_社内].[企業CD]
					, [PO_掲示板新規_社内].[店舗CD]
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
				FROM [PO_掲示板新規_社内]
				INNER JOIN
						(SELECT :hidToukouCd{$i}str AS [投稿番号]
							, IsNull(Max(Convert(Numeric, [PO_掲示板回答_社内].[連番])) + 1, 1) AS [新連番]
							FROM [PO_掲示板回答_社内]
							WHERE [PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
						) [WM_新連番]
					ON [PO_掲示板新規_社内].[投稿番号] = [WM_新連番].[投稿番号]
				LEFT JOIN
					(SELECT TOP 1 :hidToukouCd{$i}str AS [投稿番号]
						FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
						WHERE [SESSIONID] = :sessionID{$i}str
						AND [作成日時]  = :hidSysDate{$i}str
					) [WM_ﾌｧｲﾙ]
					ON [PO_掲示板新規_社内].[投稿番号] = [WM_ﾌｧｲﾙ].[投稿番号]
				WHERE
					[PO_掲示板新規_社内].[投稿番号] = :hidToukouCd{$i}str
SQL;
		} else {
			/** 回答への回答の場合 **/
			$xSql .= <<< SQL
				SELECT
					[PO_掲示板回答_社内].[投稿番号]
					, [WM_新連番].[新連番]
					, :xintComType{$i}int
					, :comCd{$i}int
					, :brcCd{$i}int
					, [PO_掲示板回答_社内].[回答元企業区分]
					, [PO_掲示板回答_社内].[回答元企業CD]
					, [PO_掲示板回答_社内].[回答元店舗CD]
					, :comName{$i}str + :brcName{$i}str
					, GetDate()
					, :txtTitle{$i}str
					, :txtNaiyou{$i}str
					, :hidSeqNo{$i}str
					, [PO_掲示板回答_社内].[回答親連番]
					, :hidKaisou{$i}int + 1
					, :chkMustRes{$i}str
					, :chkImportant{$i}str
					, CASE WHEN [WM_ﾌｧｲﾙ].[投稿番号] Is Not Null
						THEN 1
						ELSE 0 END
					, 0
					, :userId{$i}str
					, :cfSetDatetime{$i}str
					FROM [PO_掲示板回答_社内]
					INNER JOIN
						(SELECT :hidToukouCd{$i}str AS [投稿番号]
							, IsNull(Max(Convert(Numeric, [PO_掲示板回答_社内].[連番])) + 1, 1) AS [新連番]
							FROM [PO_掲示板回答_社内]
							WHERE [PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
						) [WM_新連番]
						ON [PO_掲示板回答_社内].[投稿番号] = [WM_新連番].[投稿番号]
					LEFT JOIN
						(SELECT TOP 1 :hidToukouCd{$i}str AS [投稿番号]
							FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
							WHERE [SESSIONID] = :sessionID{$i}str
							AND [作成日時]  = :hidSysDate{$i}str
						) [WM_ﾌｧｲﾙ]
						ON [PO_掲示板回答_社内].[投稿番号] = [WM_ﾌｧｲﾙ].[投稿番号]
					WHERE
						[PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
					AND [PO_掲示板回答_社内].[連番] = :hidSeqNo{$i}str
SQL;
		}

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		if ($data['hidSeqNo'] != 0) {
			// 回答に対する回答の場合は、元となる対象回答に回答ﾌﾗｸﾞを立てる
			$xSql = <<< SQL
				UPDATE [PO_掲示板回答_社内]
				SET
					[回答ﾌﾗｸﾞ] = 1
				WHERE
					[PO_掲示板回答_社内].[投稿番号] = :toukouCd
				AND	[PO_掲示板回答_社内].[連番] = :seqNo
SQL;

			$stmt = $this->prepare($xSql);
			$stmt->bindStrValue('toukouCd', $data['hidToukouCd']);
			$stmt->bindStrValue('seqNo', $data['hidSeqNo']);

			// SQLの実行
			$stmt->executeSql();
		}

		// 回答対象のPO_掲示板ｽﾃｰﾀｽ_社内.回答ﾌﾗｸﾞを1にする(連番=0のデータしかない)
		$xSql = <<< SQL
			UPDATE [PO_掲示板ｽﾃｰﾀｽ_社内]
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
			SELECT Max(Convert(Numeric, [PO_掲示板回答_社内].[連番])) AS [新連番]
			FROM [PO_掲示板回答_社内]
			WHERE [PO_掲示板回答_社内].[投稿番号] = :toukouCd
			GROUP BY [PO_掲示板回答_社内].[投稿番号]
SQL;

		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('toukouCd', $data['hidToukouCd']);

		// SQLの実行
		$newSeqNo = $stmt->selectFirstRow();

		return $newSeqNo['新連番'];
	}

	/**
	 * (社内掲示板返信確認画面)回答の修正処理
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
			UPDATE [PO_掲示板回答_社内]
				SET [ﾀｲﾄﾙ] = :txtTitle{$i}str
					, [内容] = :txtNaiyou{$i}str
					, [要回答ﾌﾗｸﾞ] = :chkMustRes{$i}str
					, [重要ﾌﾗｸﾞ] = :chkImportant{$i}str
					, [添付ﾌﾗｸﾞ] = CASE WHEN [TBL_添付ﾌｧｲﾙ].[投稿番号] Is Null
										THEN 0
										ELSE 1 END
					, [ﾕｰｻﾞID] = :userId{$i}str
					, [更新日付] = :cfSetDatetime{$i}str
				FROM [PO_掲示板回答_社内]
				LEFT JOIN
					(SELECT TOP 1 :hidToukouCd{$i}str AS [投稿番号]
							, :hidSeqNo{$i}str AS [連番]
						FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]
						WHERE [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[SESSIONID] = :sessionID{$i}str
						AND [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内].[作成日時] = :hidSysDate{$i}str
					) AS [TBL_添付ﾌｧｲﾙ]
				ON [PO_掲示板回答_社内].[投稿番号] = [TBL_添付ﾌｧｲﾙ].[投稿番号]
				AND [PO_掲示板回答_社内].[連番] = [TBL_添付ﾌｧｲﾙ].[連番]
				WHERE [PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
				AND [PO_掲示板回答_社内].[連番] = :hidSeqNo{$i}str
SQL;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();

		// ステータスデータの更新を行う
		$xSql = <<< SQL
			UPDATE [PO_掲示板ｽﾃｰﾀｽ_社内]
			SET
				[既読ﾌﾗｸﾞ] = 0
			WHERE
				[PO_掲示板ｽﾃｰﾀｽ_社内].[投稿番号] = :hidToukouCd{$i}str
			AND	[PO_掲示板ｽﾃｰﾀｽ_社内].[連番] = :hidSeqNo{$i}str
SQL;

		// SQLの実行
		$this->prepareAndBindValueArray($xSql, $data)->executeSql();
	}

	/**
	 * (社内掲示板返信確認画面)添付ファイルの登録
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
			  PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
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
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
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
			  PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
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

		$subDir = DS.'portal'.DS.'bbsint'.DS;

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
			INTO PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内(
			  [投稿番号]
			  , [連番]
			  , [枝番]
			  , [ファイル名]
			  , [フルパス]
			  , [ファイルサイズ]
			  , [ﾕｰｻﾞID]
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
		}
		$stmt->executeSql();

		$sql = '';
		$sql .= 'DELETE FROM [PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内]';
		$sql .= ' WHERE [SESSIONID] =  :sessionId';
		$sql .= ' AND [作成日時] = :agstrCreateDate';

		// プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $this->getAspitID());
		$stmt->bindStrValue('agstrCreateDate', $data['hidSysDate']);
		$stmt->executeSql();
	}

	/**
	 * (社内掲示板返信確認画面)回答内容メール送信処理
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

		$xSql = <<< SQL
			SELECT
				[PO_掲示板回答_社内].[回答先企業CD] AS [仕入先CD]
				, [PO_掲示板回答_社内].[回答先店舗CD] AS [営業所CD]
				, [M_企業].[企業略称]
				, [M_店舗].[店舗名称]
				, [PO_掲示板回答_社内].[回答日]
				, [PO_掲示板回答_社内].[ﾀｲﾄﾙ]
				, [PO_掲示板回答_社内].[内容]
				, [PO_掲示板回答_社内].[要回答ﾌﾗｸﾞ]
				, [PO_掲示板回答_社内].[重要ﾌﾗｸﾞ]
				, [PO_掲示板回答_社内].[添付ﾌﾗｸﾞ]
			FROM
				[PO_掲示板回答_社内]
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
					ON [PO_掲示板回答_社内].[回答先企業CD] = [TMP_仕入先].[仕入先CD]
				LEFT JOIN [M_企業]
					ON [M_企業].[企業CD] = :comCd{$i}int
				LEFT JOIN [M_店舗]
					ON [M_店舗].[企業CD] = [M_企業].[企業CD]
					AND [M_店舗].[店舗CD] = :brcCd{$i}int
			WHERE
				[PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
SQL;
		if($data['hidUpdFlg'] == 0) {
			/** 新規回答の場合 **/
			$xSql .= <<< SQL
				AND [PO_掲示板回答_社内].[連番] = (
					SELECT
						Max([連番])
					FROM
						[PO_掲示板回答_社内]
					WHERE
						[PO_掲示板回答_社内].[投稿番号] = :hidToukouCd{$i}str
				)
SQL;
		} else {
			/** 修正の場合 **/
			$xSql .= <<< SQL
				AND [PO_掲示板回答_社内].[連番] = :hidSeqNo{$i}str
SQL;
		}

		$xSql .= <<< SQL
			AND [PO_掲示板回答_社内].[回答元企業区分] = 3
			AND [PO_掲示板回答_社内].[回答先企業区分] = 2
SQL;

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
	 * 社内掲示板情報を取得する：
	 * このSQLを修正したら必ず、TopDao.phpのindexGetInfList()のSQLも修正すること。
	 * @return array
	 */
	public function indexGetBbsIntraList($data):array{
		$i = new CountUpIdx();

		if($this->isUserType(UserType::ASPIT, UserType::SVR)){
			return [];
		}
		$sql = <<< SQL
			SELECT *
			  FROM (SELECT NULL as 投稿番号
			              ,NULL as 重要ﾌﾗｸﾞ
			              ,NULL as 更新日付
			              ,NULL as 添付ﾌﾗｸﾞ
			              ,NULL as 掲載期間開始日
			              ,NULL as 投稿先名称
			              ,NULL as ｱｲｺﾝ判定
			              ,NULL as ﾀｲﾄﾙ
			              ,NULL as ﾒｰﾙｱﾄﾞﾚｽ
			              ,NULL as 自投稿ﾌﾗｸﾞ
			              ,NULL as 未読投稿数
			              ,NULL as 未読回答数
			              ,0 AS 未読投稿数ｽﾃｰﾀｽ有
			              ,NULL as 回答数
			              , PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD
			              , PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板ｶﾃｺﾞﾘ名称
			              , PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.表示順 AS 掲示板ｶﾃｺﾞﾘﾏｽﾀ表示順
			              , PO_掲示板ﾏｽﾀ_社内.掲示板CD
			              , PO_掲示板ﾏｽﾀ_社内.掲示板名称
			              , PO_掲示板ﾏｽﾀ_社内.表示順 AS 掲示板ﾏｽﾀ表示順
					  FROM PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内
					  LEFT JOIN PO_掲示板ﾏｽﾀ_社内
						ON PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業区分 = PO_掲示板ﾏｽﾀ_社内.企業区分
					   AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業CD    = PO_掲示板ﾏｽﾀ_社内.企業CD
					   AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD    = PO_掲示板ﾏｽﾀ_社内.掲示板カテゴリCD
					 WHERE PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業区分  = :kubun{$i}
					   AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業CD    = :comCd{$i}
					 UNION
			        SELECT PO_掲示板新規_社内.投稿番号
			              ,PO_掲示板新規_社内.重要ﾌﾗｸﾞ
			              ,PO_掲示板新規_社内.更新日付
			              ,PO_掲示板新規_社内.添付ﾌﾗｸﾞ
			              ,PO_掲示板新規_社内.掲載期間開始日
			              ,M_投稿先名称.投稿先名称
			              ,ISNULL(M_回答待ち.投稿番号, 0) As ｱｲｺﾝ判定
			              ,PO_掲示板新規_社内.ﾀｲﾄﾙ
			              ,'' As ﾒｰﾙｱﾄﾞﾚｽ
			              ,1 As 自投稿ﾌﾗｸﾞ
			              ,0 AS 未読投稿数
			              ,0 AS 未読投稿数ｽﾃｰﾀｽ有
			              ,ISNULL(TBL_未読回答.未読回答数, 0) AS 未読回答数
			              ,ISNULL(TBL_掲示板回答.回答数, 0) AS 回答数
			              , PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD
			              , PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板ｶﾃｺﾞﾘ名称
			              , PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.表示順 AS 掲示板ｶﾃｺﾞﾘﾏｽﾀ表示順
			              , PO_掲示板ﾏｽﾀ_社内.掲示板CD
			              , PO_掲示板ﾏｽﾀ_社内.掲示板名称
			              , PO_掲示板ﾏｽﾀ_社内.表示順 AS 掲示板ﾏｽﾀ表示順
			          FROM (SELECT *
			                  FROM PO_掲示板新規_社内
			                 WHERE 企業区分        = :kubun{$i}
			                   AND 企業CD          = :comCd{$i}
			                   AND 店舗CD          = :brcCd{$i}
			                   AND 掲載期間開始日 <= :sysDate{$i}
			                   AND 掲載期間終了日 >= :sysDate{$i}
			               ) PO_掲示板新規_社内
			          LEFT JOIN
			               (SELECT PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号
			                  FROM PO_掲示板ｽﾃｰﾀｽ_社内
			                  LEFT JOIN
			                       PO_掲示板新規_社内
			                    ON PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号 = PO_掲示板新規_社内.投稿番号
			                 WHERE PO_掲示板新規_社内.要回答ﾌﾗｸﾞ = 1
			                   AND PO_掲示板ｽﾃｰﾀｽ_社内.連番 = 0
			                   AND PO_掲示板ｽﾃｰﾀｽ_社内.回答ﾌﾗｸﾞ = 0
			                   AND (   IsNull(PO_掲示板新規_社内.回答期限日, '') = ''
			                        OR PO_掲示板新規_社内.回答期限日 >= :sysDate{$i}
			                       )
			                UNION
			                SELECT PO_掲示板回答_社内.投稿番号
			                  FROM PO_掲示板回答_社内
			                  LEFT JOIN
			                       PO_掲示板新規_社内
			                    ON PO_掲示板回答_社内.投稿番号 = PO_掲示板新規_社内.投稿番号
			                 WHERE PO_掲示板回答_社内.回答元企業区分 = :kubun{$i}
			                   AND PO_掲示板回答_社内.回答元企業CD   = :comCd{$i}
			                   AND PO_掲示板回答_社内.回答元店舗CD   = :brcCd{$i}
			                   AND PO_掲示板回答_社内.要回答ﾌﾗｸﾞ     = 1
			                   AND PO_掲示板回答_社内.回答ﾌﾗｸﾞ       = 0
			                   AND (   IsNull(PO_掲示板新規_社内.回答期限日, '') = ''
			                        OR PO_掲示板新規_社内.回答期限日 >= :sysDate{$i}
			                       )
			               ) M_回答待ち
			            ON PO_掲示板新規_社内.投稿番号 = M_回答待ち.投稿番号
			          LEFT JOIN
			               (
SQL;
		if ($this->isUserType ( UserType::SHIIRE )) {
			$sql .= <<< SQL
			                SELECT WK_掲示板投稿先.投稿番号
			                     , CASE WHEN WK_掲示板投稿先.企業CD = 999999999
			                            THEN '全営業所'
			                            ELSE CASE WK_掲示板投稿先.店舗CD
			                                      WHEN 99999 THEN '全営業所'
			                                      WHEN 0 THEN M_仕入先.仕入先略称
			                                      ELSE M_仕入先営業所.営業所名称
			                                  END
			                        END + WK_掲示板投稿先.投稿先名称末尾 AS 投稿先名称
			                  FROM (SELECT 投稿番号
			                             , CASE WHEN COUNT(投稿番号) = 1
			                                    THEN ' へ'
			                                    ELSE ' （他）へ'
			                                END 投稿先名称末尾
			                             , MIN(投稿先企業CD) AS 企業CD
			                             , MIN(投稿先店舗CD) AS 店舗CD
			                          FROM PO_掲示板投稿先_社内
			                         WHERE 投稿先企業区分= 2
			                         GROUP BY
			                               投稿番号
			                       ) WK_掲示板投稿先
			                  LEFT JOIN
			                       M_仕入先
			                    ON WK_掲示板投稿先.企業CD = M_仕入先.仕入先CD
			                  LEFT JOIN
			                       M_仕入先営業所
			                    ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD
			                   AND WK_掲示板投稿先.店舗CD = M_仕入先営業所.営業所CD
SQL;
		} elseif ($this->isUserType ( UserType::TENPO, UserType::HONBU, UserType::SVR )) {
			$sql .= <<< SQL
			                SELECT WK_掲示板投稿先.投稿番号
			                     , CASE WHEN WK_掲示板投稿先.企業CD = 999999999
			                            THEN '全店舗'
			                            ELSE CASE WHEN WK_掲示板投稿先.店舗CD = 99999
			                                      THEN M_企業.企業略称 +'（全店舗）'
			                                      ELSE M_店舗.店舗名称
			                                  END
			                        END + WK_掲示板投稿先.投稿先名称末尾 AS 投稿先名称
			                  FROM (SELECT 投稿番号
			                             , CASE WHEN COUNT(投稿番号) = 1
			                                    THEN ' へ'
			                                    ELSE ' （他）へ'
			                                END 投稿先名称末尾
			                             , MIN(投稿先企業CD) AS 企業CD
			                             , MIN(投稿先店舗CD) AS 店舗CD
			                          FROM PO_掲示板投稿先_社内
			                         WHERE 投稿先企業区分= 3
			                         GROUP BY
			                               投稿番号
			                       ) WK_掲示板投稿先
			                  LEFT JOIN
			                       M_企業
			                    ON WK_掲示板投稿先.企業CD = M_企業.企業CD
			                  LEFT JOIN
			                       M_店舗
			                    ON M_企業.企業CD = M_店舗.企業CD
			                   AND WK_掲示板投稿先.店舗CD = M_店舗.店舗CD
SQL;
			}
			$sql .= <<< SQL
			               ) M_投稿先名称
			            ON PO_掲示板新規_社内.投稿番号 = M_投稿先名称.投稿番号
			          INNER JOIN PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内
			            ON PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業区分 = PO_掲示板新規_社内.企業区分
			           AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業CD = PO_掲示板新規_社内.企業CD
			           AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD = PO_掲示板新規_社内.掲示板カテゴリCD
			          INNER JOIN PO_掲示板ﾏｽﾀ_社内
			            ON PO_掲示板ﾏｽﾀ_社内.企業区分 = PO_掲示板新規_社内.企業区分
			           AND PO_掲示板ﾏｽﾀ_社内.企業CD = PO_掲示板新規_社内.企業CD
			           AND PO_掲示板ﾏｽﾀ_社内.掲示板カテゴリCD = PO_掲示板新規_社内.掲示板カテゴリCD
			           AND PO_掲示板ﾏｽﾀ_社内.掲示板CD = PO_掲示板新規_社内.掲示板CD
			          LEFT JOIN
			              (SELECT PO_掲示板回答_社内.投稿番号
			                     ,COUNT(PO_掲示板回答_社内.投稿番号) AS 回答数
			                 FROM PO_掲示板回答_社内
			        		WHERE PO_掲示板回答_社内.回答対象連番 = 0
			                GROUP BY PO_掲示板回答_社内.投稿番号
			              ) AS TBL_掲示板回答
			           ON PO_掲示板新規_社内.投稿番号 = TBL_掲示板回答.投稿番号
			          LEFT JOIN
			              (SELECT PO_掲示板回答_社内.投稿番号
			                     ,COUNT(PO_掲示板回答_社内.投稿番号) AS 未読回答数
			                 FROM PO_掲示板回答_社内
			                 LEFT JOIN
			                      (SELECT DISTINCT
			                              投稿番号
			                            , 連番
			                         FROM PO_掲示板ｽﾃｰﾀｽ_社内
			                        WHERE PO_掲示板ｽﾃｰﾀｽ_社内.連番 <> 0
			                          AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 = :kubun{$i}
			                          AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   = :comCd{$i}
			                          AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   = :brcCd{$i}
			                          AND PO_掲示板ｽﾃｰﾀｽ_社内.既読ﾌﾗｸﾞ       = 1
			                      ) TBL_既読回答
			                   ON PO_掲示板回答_社内.投稿番号       = TBL_既読回答.投稿番号
			                  AND PO_掲示板回答_社内.連番           = TBL_既読回答.連番
			                WHERE TBL_既読回答.投稿番号 Is Null
			                  AND PO_掲示板回答_社内.回答先企業区分 = :kubun{$i}
			                  AND PO_掲示板回答_社内.回答先企業CD   = :comCd{$i}
			                  AND PO_掲示板回答_社内.回答先店舗CD   = :brcCd{$i}
			                GROUP BY PO_掲示板回答_社内.投稿番号
			              ) AS TBL_未読回答
			           ON PO_掲示板新規_社内.投稿番号 = TBL_未読回答.投稿番号
			         UNION
			        SELECT PO_掲示板新規_社内.投稿番号
			              ,PO_掲示板新規_社内.重要ﾌﾗｸﾞ
			              ,PO_掲示板新規_社内.更新日付
			              ,PO_掲示板新規_社内.添付ﾌﾗｸﾞ
			              ,PO_掲示板新規_社内.掲載期間開始日
			              ,CASE WHEN M_取引先.企業区分 = :kubun{$i} AND M_取引先.企業CD=:comCd{$i} AND M_取引先.店舗名称 <> ''
			                    THEN M_取引先.店舗名称
			                    ELSE M_取引先.企業名称 + 店舗名称
			                END + 'より'
			              ,ISNULL(M_未回答.投稿番号, 0) AS ｱｲｺﾝ判定
			              ,PO_掲示板新規_社内.ﾀｲﾄﾙ
			              ,PO_掲示板新規_社内.ﾒｰﾙｱﾄﾞﾚｽ
			              ,0 自投稿ﾌﾗｸﾞ
			              ,ISNULL(TBL_未読投稿.未読投稿数, 0) AS 未読投稿数
			              ,ISNULL(TBL_未読投稿.未読投稿数ｽﾃｰﾀｽ有, 0) AS 未読投稿数ｽﾃｰﾀｽ有
			              ,ISNULL(TBL_未読回答.未読回答数, 0) AS 未読回答数
			              ,ISNULL(TBL_掲示板回答.回答数, 0) AS 回答数
			              , PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD
			              , PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板ｶﾃｺﾞﾘ名称
			              , PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.表示順 AS 掲示板ｶﾃｺﾞﾘﾏｽﾀ表示順
			              , PO_掲示板ﾏｽﾀ_社内.掲示板CD
			              , PO_掲示板ﾏｽﾀ_社内.掲示板名称
			              , PO_掲示板ﾏｽﾀ_社内.表示順 AS 掲示板ﾏｽﾀ表示順
			          FROM (SELECT *
			                  FROM PO_掲示板新規_社内
			                 WHERE 掲載期間開始日 <= :sysDate{$i}
			                   AND 掲載期間終了日 >= :sysDate{$i}
			               ) PO_掲示板新規_社内
			         INNER JOIN
			               (SELECT 投稿番号
			                  FROM PO_掲示板投稿先_社内
			                 WHERE 投稿先企業区分 = :kubun{$i}
			                   AND (投稿先企業CD = :comCd{$i} OR 投稿先企業CD = 999999999)
			                   AND (投稿先店舗CD = :brcCd{$i} OR 投稿先店舗CD = 99999)
SQL;
			if($this->isUserType ( UserType::TENPO, UserType::HONBU, UserType::SVR)){
				$sql .= <<< SQL
			                 UNION
			                SELECT PO_掲示板新規_社内.投稿番号
			                  FROM PO_掲示板新規_社内
			                 INNER JOIN PO_投稿先ﾊﾟﾀｰﾝ_社内
			                    ON PO_掲示板新規_社内.企業CD = PO_投稿先ﾊﾟﾀｰﾝ_社内.企業CD
			                   AND PO_掲示板新規_社内.店舗CD = PO_投稿先ﾊﾟﾀｰﾝ_社内.店舗CD
			                   AND PO_掲示板新規_社内.ﾕｰｻﾞID = PO_投稿先ﾊﾟﾀｰﾝ_社内.ﾕｰｻﾞID
			                   AND PO_掲示板新規_社内.投稿先パターンCD = PO_投稿先ﾊﾟﾀｰﾝ_社内.投稿先パターンCD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.設定方法 = 0
			                 INNER JOIN PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内
			                    ON PO_投稿先ﾊﾟﾀｰﾝ_社内.企業CD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.企業CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.店舗CD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.店舗CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.ﾕｰｻﾞID = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.ﾕｰｻﾞID
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.投稿先パターンCD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先パターンCD
			                 INNER JOIN M_店舗
			                    ON PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.業態CD = M_店舗.業態CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先企業CD = M_店舗.企業CD
			                 WHERE PO_掲示板新規_社内.掲載期間開始日 <= :sysDate{$i}
			                   AND PO_掲示板新規_社内.掲載期間終了日 >= :sysDate{$i}
			                   AND PO_掲示板新規_社内.投稿先種別 = 2
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先企業CD = :comCd{$i}
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先店舗CD = 99999
			                   AND M_店舗.店舗CD = :brcCd{$i}

			                 UNION
			                SELECT PO_掲示板新規_社内.投稿番号
			                  FROM PO_掲示板新規_社内
			                 INNER JOIN PO_投稿先ﾊﾟﾀｰﾝ_社内
			                    ON PO_掲示板新規_社内.企業CD = PO_投稿先ﾊﾟﾀｰﾝ_社内.企業CD
			                   AND PO_掲示板新規_社内.店舗CD = PO_投稿先ﾊﾟﾀｰﾝ_社内.店舗CD
			                   AND PO_掲示板新規_社内.ﾕｰｻﾞID = PO_投稿先ﾊﾟﾀｰﾝ_社内.ﾕｰｻﾞID
			                   AND PO_掲示板新規_社内.投稿先パターンCD = PO_投稿先ﾊﾟﾀｰﾝ_社内.投稿先パターンCD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.設定方法 = 1
			                 INNER JOIN PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内
			                    ON PO_投稿先ﾊﾟﾀｰﾝ_社内.企業CD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.企業CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.店舗CD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.店舗CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.ﾕｰｻﾞID = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.ﾕｰｻﾞID
			                   AND PO_投稿先ﾊﾟﾀｰﾝ_社内.投稿先パターンCD = PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先パターンCD
			                 INNER JOIN M_店舗
			                    ON PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.地区CD = M_店舗.地区CD
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先企業CD = M_店舗.企業CD
			                 WHERE PO_掲示板新規_社内.掲載期間開始日 <= :sysDate{$i}
			                   AND PO_掲示板新規_社内.掲載期間終了日 >= :sysDate{$i}
			                   AND PO_掲示板新規_社内.投稿先種別 = 2
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先企業CD = :comCd{$i}
			                   AND PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内.投稿先店舗CD = 99999
			                   AND M_店舗.店舗CD = :brcCd{$i}
SQL;
			}
			$sql .= <<< SQL
			               ) PO_掲示板投稿先_社内
			            ON PO_掲示板新規_社内.投稿番号 = PO_掲示板投稿先_社内.投稿番号
			         INNER JOIN
			               (
SQL;
			if ($this->isUserType ( UserType::SHIIRE ) && $this->data['brcCd'] == 0 ) {
				$sql .= <<< SQL
			                SELECT 2                         AS 企業区分
			                     , M_仕入先.仕入先CD         AS 企業CD
			                     , M_仕入先営業所.営業所CD   AS 店舗CD
			                     , M_仕入先.仕入先略称       AS 企業名称
			                     , M_仕入先営業所.営業所名称 AS 店舗名称
			                  FROM M_仕入先営業所
			                 INNER JOIN
			                       M_仕入先
			                    ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD
			                 WHERE M_仕入先.仕入先CD = :comCd{$i}
SQL;
			} elseif ($this->isUserType ( UserType::SHIIRE )) {
				$sql .= <<< SQL
			                SELECT 2                   AS 企業区分
			                     , M_仕入先.仕入先CD   AS 企業CD
			                     , 0                   AS 店舗CD
			                     , M_仕入先.仕入先略称 AS 企業名称
			                     , ''                  AS 店舗名称
			                  FROM M_仕入先
			                 WHERE M_仕入先.仕入先CD = :comCd{$i}
			                 UNION
			                SELECT 2                         AS 企業区分
			                     , M_仕入先.仕入先CD         AS 企業CD
			                     , M_仕入先営業所.営業所CD   AS 店舗CD
			                     , M_仕入先.仕入先略称       AS 企業名称
			                     , M_仕入先営業所.営業所名称 AS 店舗名称
			                  FROM M_仕入先営業所
			                 INNER JOIN
			                       M_仕入先
			                    ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD
			                 WHERE M_仕入先.仕入先CD = :comCd{$i}
			                   AND M_仕入先営業所.営業所CD <> :brcCd{$i}
SQL;
				} elseif ($this->isUserType ( UserType::TENPO, UserType::HONBU, UserType::SVR )) {
						$sql .= <<< SQL
			                SELECT 3               AS 企業区分
			                     , M_企業.企業CD   AS 企業CD
			                     , M_店舗.店舗CD   AS 店舗CD
			                     , M_企業.企業略称 AS 企業名称
			                     , M_店舗.店舗名称 AS 店舗名称
			                  FROM M_企業
			                 INNER JOIN
			                       M_店舗
			                    ON M_企業.企業CD = M_店舗.企業CD
			                 WHERE (    M_店舗.企業CD =  :comCd{$i}
			                        AND M_店舗.店舗CD <> :brcCd{$i}
			                       )
SQL;
				}
					$sql .= <<< SQL
			               ) M_取引先
			            ON PO_掲示板新規_社内.企業区分=M_取引先.企業区分
			           AND PO_掲示板新規_社内.企業CD=M_取引先.企業CD
			           AND PO_掲示板新規_社内.店舗CD=M_取引先.店舗CD
			          INNER JOIN PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内
			            ON PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業区分 = PO_掲示板新規_社内.企業区分
			           AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業CD = PO_掲示板新規_社内.企業CD
			           AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD = PO_掲示板新規_社内.掲示板カテゴリCD
			          INNER JOIN PO_掲示板ﾏｽﾀ_社内
			            ON PO_掲示板ﾏｽﾀ_社内.企業区分 = PO_掲示板新規_社内.企業区分
			           AND PO_掲示板ﾏｽﾀ_社内.企業CD = PO_掲示板新規_社内.企業CD
			           AND PO_掲示板ﾏｽﾀ_社内.掲示板カテゴリCD = PO_掲示板新規_社内.掲示板カテゴリCD
			           AND PO_掲示板ﾏｽﾀ_社内.掲示板CD = PO_掲示板新規_社内.掲示板CD
			          LEFT JOIN
			               (SELECT PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号
			                  FROM PO_掲示板ｽﾃｰﾀｽ_社内
			                  LEFT JOIN
			                       PO_掲示板新規_社内
			                    ON PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号 = PO_掲示板新規_社内.投稿番号
			                 WHERE PO_掲示板新規_社内.要回答ﾌﾗｸﾞ = 1
			                   AND PO_掲示板ｽﾃｰﾀｽ_社内.連番 = 0
			                   AND PO_掲示板ｽﾃｰﾀｽ_社内.回答ﾌﾗｸﾞ = 0
			                   AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 = :kubun{$i}
			                   AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD = :comCd{$i}
			                   AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD = :brcCd{$i}
			                   AND (IsNull(回答期限日, '') = '' OR 回答期限日 >= :sysDate{$i})
			                UNION
			                SELECT PO_掲示板回答_社内.投稿番号
			                  FROM PO_掲示板回答_社内
			                  LEFT JOIN
			                       PO_掲示板新規_社内
			                    ON PO_掲示板回答_社内.投稿番号 = PO_掲示板新規_社内.投稿番号
			                 WHERE PO_掲示板回答_社内.回答先企業区分 = :kubun{$i}
			                   AND PO_掲示板回答_社内.回答先企業CD = :comCd{$i}
			                   AND PO_掲示板回答_社内.回答先店舗CD = :brcCd{$i}
			                   AND PO_掲示板回答_社内.要回答ﾌﾗｸﾞ = 1
			                   AND PO_掲示板回答_社内.回答ﾌﾗｸﾞ = 0
			                   AND (IsNull(回答期限日, '') = '' OR 回答期限日 >= :sysDate{$i})
			               ) M_未回答
			            ON PO_掲示板新規_社内.投稿番号 = M_未回答.投稿番号
			          LEFT JOIN
			              (SELECT PO_掲示板回答_社内.投稿番号
			                     ,COUNT(PO_掲示板回答_社内.投稿番号) AS 回答数
			                 FROM PO_掲示板回答_社内
			        		WHERE PO_掲示板回答_社内.回答対象連番 = 0
			                GROUP BY PO_掲示板回答_社内.投稿番号
			              ) AS TBL_掲示板回答
			           ON PO_掲示板新規_社内.投稿番号 = TBL_掲示板回答.投稿番号
			          LEFT JOIN
			               (SELECT PO_掲示板新規_社内.投稿番号
			                      ,COUNT(PO_掲示板新規_社内.投稿番号) AS 未読投稿数
			                      ,SUM(CASE WHEN TBL_未読ｽﾃｰﾀｽ.投稿番号 IS NULL THEN 0 ELSE 1 END) AS 未読投稿数ｽﾃｰﾀｽ有
			                  FROM PO_掲示板新規_社内
			                  LEFT JOIN
			                       (SELECT DISTINCT
			                               投稿番号
			                          FROM PO_掲示板ｽﾃｰﾀｽ_社内
			                         WHERE PO_掲示板ｽﾃｰﾀｽ_社内.連番 = 0
			                           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 = :kubun{$i}
			                           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   = :comCd{$i}
			                           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   = :brcCd{$i}
			                           AND PO_掲示板ｽﾃｰﾀｽ_社内.既読ﾌﾗｸﾞ       = 1
			                       ) TBL_既読投稿
			                    ON PO_掲示板新規_社内.投稿番号     = TBL_既読投稿.投稿番号
			                  LEFT JOIN
			                       (SELECT DISTINCT
			                               投稿番号
			                          FROM PO_掲示板ｽﾃｰﾀｽ_社内
			                         WHERE PO_掲示板ｽﾃｰﾀｽ_社内.連番 = 0
			                           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 = :kubun{$i}
			                           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   = :comCd{$i}
			                           AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   = :brcCd{$i}
			                           AND PO_掲示板ｽﾃｰﾀｽ_社内.既読ﾌﾗｸﾞ       = 0
			                       ) TBL_未読ｽﾃｰﾀｽ
			                    ON PO_掲示板新規_社内.投稿番号     = TBL_未読ｽﾃｰﾀｽ.投稿番号
			                 WHERE (   PO_掲示板新規_社内.企業区分 <> :kubun{$i}
			                        OR PO_掲示板新規_社内.企業CD   <> :comCd{$i}
			                        OR PO_掲示板新規_社内.店舗CD   <> :brcCd{$i}
			                       )
			                   AND TBL_既読投稿.投稿番号 Is Null
			                GROUP BY PO_掲示板新規_社内.投稿番号
			               ) AS TBL_未読投稿
			            ON PO_掲示板新規_社内.投稿番号 = TBL_未読投稿.投稿番号
			          LEFT JOIN
			              (SELECT PO_掲示板回答_社内.投稿番号
			                     ,COUNT(PO_掲示板回答_社内.投稿番号) AS 未読回答数
			                 FROM PO_掲示板回答_社内
			                 LEFT JOIN
			                      (SELECT DISTINCT
			                              投稿番号
			                            , 連番
			                         FROM PO_掲示板ｽﾃｰﾀｽ_社内
			                        WHERE PO_掲示板ｽﾃｰﾀｽ_社内.連番 <> 0
			                          AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 = :kubun{$i}
			                          AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   = :comCd{$i}
			                          AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   = :brcCd{$i}
			                          AND PO_掲示板ｽﾃｰﾀｽ_社内.既読ﾌﾗｸﾞ       = 1
			                      ) TBL_既読回答
			                   ON PO_掲示板回答_社内.投稿番号       = TBL_既読回答.投稿番号
			                  AND PO_掲示板回答_社内.連番           = TBL_既読回答.連番
			                WHERE TBL_既読回答.投稿番号 Is Null
			                  AND PO_掲示板回答_社内.回答先企業区分 = :kubun{$i}
			                  AND PO_掲示板回答_社内.回答先企業CD   = :comCd{$i}
			                  AND PO_掲示板回答_社内.回答先店舗CD   = :brcCd{$i}
			                GROUP BY PO_掲示板回答_社内.投稿番号
			              ) AS TBL_未読回答
			           ON PO_掲示板新規_社内.投稿番号 = TBL_未読回答.投稿番号
			       ) M_INTRA
SQL;

	if(!empty($data['apintCategoryCd'])){

$sql .= <<< SQL
		WHERE
			M_INTRA.掲示板カテゴリCD = :apintCategoryCd{$i}
SQL;
	}
$sql .= <<< SQL
		ORDER BY
			M_INTRA.掲示板ｶﾃｺﾞﾘﾏｽﾀ表示順 ASC
			, M_INTRA.掲示板ｶﾃｺﾞﾘ名称 ASC
			, M_INTRA.掲示板ﾏｽﾀ表示順 ASC
			, M_INTRA.掲示板名称 ASC
			, M_INTRA.掲載期間開始日 DESC
			, M_INTRA.更新日付 DESC
SQL;

		$toukouData = $this->prepareWithData($sql, $data)->selectArrayData();
		foreach( $toukouData as $key => $val ){
			if(!isset($toukouData[$key]['未読総数'])){
				$toukouData[$key]['未読総数'] = 0;
			}
			$toukouData[$key]['未読総数'] += !empty($val['未読投稿数ｽﾃｰﾀｽ有']) ? (int)$val['未読投稿数ｽﾃｰﾀｽ有'] : 0;
			$toukouData[$key]['未読総数'] += !empty($val['未読回答数']) ? (int)$val['未読回答数'] : 0;

		}

		return $toukouData;
	}


	/**
	 * ポータル設定情報の取得
	 *
	 * @return array
	 */
	public function commonPortalConfigData() :array {

		$data = array();
		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$data['comCd'] = $aspitSession->logonComCode();
		$logonUserType = $aspitSession->logonUserType(); // 企業区分
		$comType = $logonUserType;
		//ログイン企業区分の設定
		if($comType == 4) {
			//企業店舗ログイン時は企業本部ログインと同じ区分にする
			$comType = "3";
		}
		$data['comType'] = $comType;

		$i = new CountUpIdx();
		$rows = array();
		$row = array();

$sql = <<< SQL
		SELECT
			  企業CD
			 ,企業ﾛｺﾞﾌｧｲﾙ名
			 ,企業ﾛｺﾞﾌｧｲﾙ名ﾌﾙﾊﾟｽ
			 ,企業ﾛｺﾞﾘﾝｸ用URL
			 ,表示行数_社内掲示板
			 ,表示行数_社外掲示板_自投稿
			 ,表示行数_社外掲示板_仕入先
			 ,表示行数_社外掲示板_FC企業
			 ,表示行数_社外掲示板_外食企業
			 ,表示行数_社外掲示板_ﾒｰｶｰ
			 ,表示行数_社外掲示板_取引先
			 ,表示順_未処理ﾃﾞｰﾀ
			 ,表示順_社外掲示板
			 ,表示順_社内掲示板
			 ,表示順_ASPITからのお知らせ
			 ,社内掲示板設定容量
		 FROM PO_企業ポータル設定
		 WHERE 企業CD = :comCd{$i}
			 AND 企業区分 = :comType{$i}
SQL;
		$rows = $this->prepareWithData($sql, $data)->selectArrayData();

		// 初期値設定
		if(empty($rows[0])){
			$row['社内掲示板設定容量'] = 50 * 1024 * 1024;
		} else {
			$row = $rows[0];
			$row += [
					'社内掲示板設定容量' => $row[0]['社内掲示板設定容量'] ?? 50 * 1024 * 1024,
			];
		}
		return  $row;
	}


	/**
	 * ポータル情報を取得する
	 * @return array
	 */
	public function commonFindPortalControl() : array{

		$sql = <<< SQL
			SELECT NEW表示期間
				 ,お知らせ表示件数
				 ,掲示板表示件数
				 ,ｲﾝﾄﾗ表示件数
				 ,管理者ﾒｰﾙｱﾄﾞﾚｽ
				 ,UPD表示期間
				 ,ﾊﾟｽﾜｰﾄﾞ期限初期値
				 ,ﾊﾟｽﾜｰﾄﾞ期限警告初期値
			 FROM M_ﾎﾟｰﾀﾙｺﾝﾄﾛｰﾙ
			 WHERE REC_KEY = 1
SQL;
		return $this->prepare($sql)->selectFirstRow();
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
		If ($data['comType'] == UserType::TENPO) {
			//企業店舗ログイン時は企業本部ログインと同じ区分にする
			$data['comType'] = UserType::HONBU;
		}
		$vintKigyoKbn = 0; // 0:全て、2:仕入先、3：企業
		$xintPgKbn = 2; // 社内は2, 社外は1
		$i = new CountUpIdx();

		// データ取得
		if($data['hidSelectMode'] == 3) {
			// メーカー(未使用)

$sql = <<< SQL
		SELECT
			[WK_投稿先].[企業CD] AS [CD]
			, [WK_投稿先].[企業名称] AS [名称]
			, [WK_投稿先].[企業CD]
			, IsNull([WK_店舗数].[店舗数], 0) AS [店舗数]
			, IsNull(CONVERT(NUMERIC(5,0),[WK_投稿先].[店舗CD]), 99999) AS [店舗CD]
			, CASE IsNull([WK_店舗数].[店舗数], 0)
				WHEN 0 THEN '登録店舗なし'
				ELSE IsNull([WK_投稿先].[店舗名称], '')
			END AS [店舗名称]
		FROM (
			{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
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
				, COUNT([作業ワーク].[店舗CD]) AS [店舗数]
			FROM (
				{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
				) [作業ワーク]
			GROUP BY
				[作業ワーク].[企業CD]
		) [WK_店舗数]
			ON [WK_投稿先].[企業CD] = [WK_店舗数].[企業CD]
		WHERE
			[WK_投稿先].[企業CD] = :comCd{$i}
SQL;

			// 終了店舗は表示しない
			$sql .= " AND ( CASE WHEN [M_店舗詳細].[aspitデータ終了日付]<>'9999/99/99' ";
			$sql .= "       THEN CONVERT(VARCHAR,DATEADD(MONTH,[M_企業修正].[終了店舗表示期間],[M_店舗詳細].[aspitデータ終了日付]),111) ";
			$sql .= "       ELSE '9999/99/99' ";
			$sql .= "       END ) >= '" . date("Y/m/d") . "'";

			if(!empty($data['txtTenpoCodeFrom'])){
				$sql .= " AND ([WK_投稿先].[店舗CD] >= :txtTenpoCodeFrom{$i}int ) ";
			}
			if(!empty($data['txtTenpoCodeTo'])){
				$sql .= " AND ([WK_投稿先].[店舗CD] <= :txtTenpoCodeTo{$i}int ) ";
			}
			if($data['txtTenpoMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtTenpoMeisho = trim(str_replace("　", " ", $data['txtTenpoMeisho']));
				$txtTenpoMeisho = explode(" ", $txtTenpoMeisho);
				$xAndOr = " OR ";
				$sql .= " AND (";
				for($i = 0; $i < count($txtTenpoMeisho); $i++){ // 営業所名
					if(strval($txtTenpoMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$sql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$sql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
						}
					}
				}
				$sql .= ") ";
			}

$sql .= <<< SQL
			ORDER BY
				[WK_投稿先].[企業CD]
				, [WK_投稿先].[店舗CD]
SQL;

		} else if($data['hidSelectMode'] == 2) {
			// 仕入先
$sql = <<< SQL
		SELECT
			[WK_投稿先].[企業CD] AS [CD]
			, [WK_投稿先].[企業名称] AS [名称]
			, [WK_投稿先].[企業CD]
			, IsNull([WK_店舗数].[店舗数], 0) AS [店舗数]
			, IsNull(CONVERT(NUMERIC(5,0),[WK_投稿先].[店舗CD]), 99999) AS [店舗CD]
			, CASE
				WHEN IsNull([WK_店舗数].[店舗数], 0) = 0 THEN '登録営業所なし'
				WHEN [WK_投稿先].[店舗名称] = '' THEN '営業所選択なし'
				ELSE IsNull([WK_投稿先].[店舗名称], '')
			END AS [店舗名称]
		FROM (
			{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
			) [WK_投稿先]
		LEFT JOIN (
			SELECT
				[作業ワーク].[企業CD]
				, COUNT([作業ワーク].[店舗CD]) AS [店舗数]
			FROM (
				{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
				) [作業ワーク]
			GROUP BY
				[作業ワーク].[企業CD]
		) [WK_店舗数]
			ON [WK_投稿先].[企業CD] = [WK_店舗数].[企業CD]
		WHERE
			[WK_投稿先].[企業CD] = :comCd{$i}
SQL;

			if(!empty($data['txtTenpoCodeFrom'])){
				$sql .= " AND ([WK_投稿先].[店舗CD] >= :txtTenpoCodeFrom{$i}int ) ";
			}
			if(!empty($data['txtTenpoCodeTo'])){
				$sql .= " AND ([WK_投稿先].[店舗CD] <= :txtTenpoCodeTo{$i}int ) ";
			}
			if($data['txtTenpoMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtTenpoMeisho = trim(str_replace("　", " ", $data['txtTenpoMeisho']));
				$txtTenpoMeisho = explode(" ", $txtTenpoMeisho);
				$xAndOr = " OR ";
				$sql .= " AND (";
				for($i = 0; $i < count($txtTenpoMeisho); $i++){ // 店舗名
					if(strval($txtTenpoMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$sql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$sql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
						}
					}
				}
				$sql .= ") ";
			}

$sql .= <<< SQL
			ORDER BY
				[WK_投稿先].[企業CD]
				, [WK_投稿先].[店舗CD]
SQL;

		} else if($data['hidSelectMode'] == 1) {
			// 地区
$sql = <<< SQL
		SELECT
			[M_地区].[地区CD] AS [CD]
			, [M_地区].[地区名称] AS [名称]
			, [M_地区].[企業CD]
			, IsNull([WK_店舗数].[店舗数], 0) AS [店舗数]
			, IsNull(CONVERT(NUMERIC(5,0),[WK_投稿先].[店舗CD]), 99999) AS [店舗CD]
			, CASE IsNull([WK_店舗数].[店舗数], 0)
				WHEN 0 THEN '登録店舗なし'
					ELSE IsNull([WK_投稿先].[店舗名称], '')
				END AS [店舗名称]
		FROM
			[M_地区]
		LEFT JOIN (
			SELECT
				[M_店舗].[企業CD]
				, [M_店舗].[地区CD]
				, [WK_店舗].[企業区分]
				, [WK_店舗].[店舗CD]
				, [WK_店舗].[店舗名称]
				, [WK_店舗].[企業カナ名称]
				, [WK_店舗].[店舗カナ名称]
			FROM
				[M_店舗]
			INNER JOIN (
				{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
			) [WK_店舗]
				ON [M_店舗].[企業CD] = [WK_店舗].[企業CD]
				AND [M_店舗].[店舗CD] = [WK_店舗].[店舗CD]
		) [WK_投稿先]
			ON [M_地区].[企業CD] = [WK_投稿先].[企業CD]
			AND [M_地区].[地区CD] = [WK_投稿先].[地区CD]
		LEFT JOIN [M_店舗詳細]
			ON  [WK_投稿先].[企業CD] = [M_店舗詳細].[企業CD]
			AND [WK_投稿先].[店舗CD] = [M_店舗詳細].[店舗CD]
			AND [WK_投稿先].[企業区分] = 3
		LEFT JOIN [M_企業修正]
			ON  [WK_投稿先].[企業CD] = [M_企業修正].[企業CD]
			AND [WK_投稿先].[企業区分] = 3
		LEFT JOIN (
			SELECT
				[M_地区].[企業CD]
				, [M_地区].[地区CD]
				, COUNT([WK_店舗].[店舗CD]) AS [店舗数]
			FROM
				[M_地区]
			LEFT JOIN (
				SELECT
					[M_店舗].[企業CD]
					, [M_店舗].[店舗CD]
					, [M_店舗].[地区CD]
				FROM
					[M_店舗]
				INNER JOIN (
					{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
				) [WK_投稿先]
					ON [M_店舗].[企業CD] = [WK_投稿先].[企業CD]
					AND [M_店舗].[店舗CD] = [WK_投稿先].[店舗CD]
			) [WK_店舗]
				ON [M_地区].[企業CD] = [WK_店舗].[企業CD]
				AND [M_地区].[地区CD] = [WK_店舗].[地区CD]
			GROUP BY
				[M_地区].[企業CD]
				, [M_地区].[地区CD]
		) [WK_店舗数]
			ON [M_地区].[企業CD] = [WK_店舗数].[企業CD]
			AND [M_地区].[地区CD] = [WK_店舗数].[地区CD]
		WHERE
			[M_地区].[企業CD] = :comCd{$i}
SQL;

			// 終了店舗は表示しない
			$sql .= " AND ( CASE WHEN [M_店舗詳細].[aspitデータ終了日付]<>'9999/99/99' ";
			$sql .= "       THEN CONVERT(VARCHAR,DATEADD(MONTH,[M_企業修正].[終了店舗表示期間],[M_店舗詳細].[aspitデータ終了日付]),111) ";
			$sql .= "       ELSE '9999/99/99' ";
			$sql .= "       END ) >= '" . date("Y/m/d") . "'";

			/*
			 AND [M_地区].[地区CD] >= パラメータ地区コード(From) の値        -- 地区コード(To)が指定されている場合
			 AND [M_地区].[地区CD] <= パラメータ地区コード(To) の値          -- 地区名称が指定されている場合
			 AND [M_地区].[地区名称] Like ''
			 */
			if(!empty($data['txtCodeFrom'])){
				$sql .= " AND ([M_地区].[地区CD] >= :txtCodeFrom{$i}int ) ";
			}
			if(!empty($data['txtCodeTo'])){
				$sql .= " AND ([M_地区].[地区CD] <= :txtCodeTo{$i}int ) ";
			}
			if($data['txtMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtMeisho = trim(str_replace("　", " ", $data['txtMeisho']));
				$txtMeisho = explode(" ", $txtMeisho);
				$xAndOr = " OR ";
				$sql .= " AND (";
				for($i = 0; $i < count($txtMeisho); $i++){ // タイトル
					if(strval($txtMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " ([M_地区].[地区名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtMeisho[$i]))). "%' ESCAPE '?') ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " ([M_地区].[地区名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtMeisho[$i]))). "%' ESCAPE '?') ";
						}
					}
				}
				$sql .= ") ";
			}
			if(!empty($data['txtTenpoCodeFrom'])){
				$sql .= " AND ([WK_投稿先].[店舗CD] >= :txtTenpoCodeFrom{$i}int ) ";
			}
			if(!empty($data['txtTenpoCodeTo'])){
				$sql .= " AND ([WK_投稿先].[店舗CD] <= :txtTenpoCodeTo{$i}int ) ";
			}
			if($data['txtTenpoMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtTenpoMeisho = trim(str_replace("　", " ", $data['txtTenpoMeisho']));
				$txtTenpoMeisho = explode(" ", $txtTenpoMeisho);
				$xAndOr = " OR ";
				$sql .= " AND (";
				for($i = 0; $i < count($txtTenpoMeisho); $i++){ // 店舗名
					if(strval($txtTenpoMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$sql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$sql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
						}
					}
				}
				$sql .= ") ";
			}

$sql .= <<< SQL
			ORDER BY
				[M_地区].[地区CD]
				, [WK_投稿先].[店舗CD]
SQL;

		} else {
			// 業態
$sql = <<< SQL
		SELECT
			[M_業態].[業態CD] AS [CD]
			, [M_業態].[業態名称] AS [名称]
			, [M_業態].[企業CD]
			, IsNull([WK_店舗数].[店舗数], 0) AS [店舗数]
			, IsNull(CONVERT(NUMERIC(5,0),[WK_投稿先].[店舗CD]), 99999) AS [店舗CD]
			, CASE IsNull([WK_店舗数].[店舗数], 0)
				WHEN 0 THEN '登録店舗なし'
				ELSE IsNull([WK_投稿先].[店舗名称], '')
			END AS [店舗名称]
		FROM
			[M_業態]
		LEFT JOIN (
			SELECT
				[M_店舗].[企業CD]
				, [M_店舗].[業態CD]
				, [WK_店舗].[企業区分]
				, [WK_店舗].[店舗CD]
				, [WK_店舗].[店舗名称]
				, [WK_店舗].[企業カナ名称]
				, [WK_店舗].[店舗カナ名称]
			FROM
				[M_店舗]
			INNER JOIN (
				{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
			) [WK_店舗]
				ON [M_店舗].[企業CD] = [WK_店舗].[企業CD]
				AND [M_店舗].[店舗CD] = [WK_店舗].[店舗CD]
		) [WK_投稿先]
			ON [M_業態].[企業CD] = [WK_投稿先].[企業CD]
			AND [M_業態].[業態CD] = [WK_投稿先].[業態CD]
		LEFT JOIN [M_店舗詳細]
			ON  [WK_投稿先].[企業CD] = [M_店舗詳細].[企業CD]
			AND [WK_投稿先].[店舗CD] = [M_店舗詳細].[店舗CD]
			AND [WK_投稿先].[企業区分] = 3
		LEFT JOIN [M_企業修正]
			ON  [WK_投稿先].[企業CD] = [M_企業修正].[企業CD]
			AND [WK_投稿先].[企業区分] = 3
		LEFT JOIN (
			SELECT
				[M_業態].[企業CD]
				, [M_業態].[業態CD]
				, COUNT([WK_店舗].[店舗CD]) AS [店舗数]
			FROM
				[M_業態]
			LEFT JOIN (
				SELECT
					[M_店舗].[企業CD]
					, [M_店舗].[店舗CD]
					, [M_店舗].[業態CD]
				FROM
					[M_店舗]
				INNER JOIN (
					{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
				) [WK_投稿先]
					ON [M_店舗].[企業CD] = [WK_投稿先].[企業CD]
					AND [M_店舗].[店舗CD] = [WK_投稿先].[店舗CD]
			) [WK_店舗]
				ON [M_業態].[企業CD] = [WK_店舗].[企業CD]
				AND [M_業態].[業態CD] = [WK_店舗].[業態CD]
			GROUP BY
				[M_業態].[企業CD]
				, [M_業態].[業態CD]
		) [WK_店舗数]
			ON [M_業態].[企業CD] = [WK_店舗数].[企業CD]
			AND [M_業態].[業態CD] = [WK_店舗数].[業態CD]
		WHERE
			[M_業態].[企業CD] = :comCd{$i}
SQL;

			// 終了店舗は表示しない
			$sql .= " AND ( CASE WHEN [M_店舗詳細].[aspitデータ終了日付]<>'9999/99/99' ";
			$sql .= "       THEN CONVERT(VARCHAR,DATEADD(MONTH,[M_企業修正].[終了店舗表示期間],[M_店舗詳細].[aspitデータ終了日付]),111) ";
			$sql .= "       ELSE '9999/99/99' ";
			$sql .= "       END ) >= '" . date("Y/m/d") . "'";

			/*
			 AND [M_業態].[業態CD] >= パラメータ業態コード(From) の値        -- 業態コード(To)が指定されている場合
			 AND [M_業態].[業態CD] <= パラメータ業態コード(To) の値          -- 業態名称が指定されている場合
			 AND [M_業態].[業態名称] Like ''
			 */

			if(!empty($data['txtCodeFrom'])){
				$sql .= " AND ([M_業態].[業態CD] >= :txtCodeFrom{$i}int ) ";
			}
			if(!empty($data['txtCodeTo'])){
				$sql .= " AND ([M_業態].[業態CD] <= :txtCodeTo{$i}int ) ";
			}
			if($data['txtMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtMeisho = trim(str_replace("　", " ", $data['txtMeisho']));
				$txtMeisho = explode(" ", $txtMeisho);
				$xAndOr = " OR ";
				$sql .= " AND (";
				for($i = 0; $i < count($txtMeisho); $i++){ // タイトル
					if(strval($txtMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " ([M_業態].[業態名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtMeisho[$i]))). "%' ESCAPE '?') ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " ([M_業態].[業態名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtMeisho[$i]))). "%' ESCAPE '?') ";
						}
					}
				}
				$sql .= ") ";
			}
			if(!empty($data['txtTenpoCodeFrom'])){
				$sql .= " AND ([WK_投稿先].[店舗CD] >= :txtTenpoCodeFrom{$i}int ) ";
			}
			if(!empty($data['txtTenpoCodeTo'])){
				$sql .= " AND ([WK_投稿先].[店舗CD] <= :txtTenpoCodeTo{$i}int ) ";
			}
			if($data['txtTenpoMeisho'] <> ""){
				$xShokiFlg = 0;
				$txtTenpoMeisho = trim(str_replace("　", " ", $data['txtTenpoMeisho']));
				$txtTenpoMeisho = explode(" ", $txtTenpoMeisho);
				$xAndOr = " OR ";
				$sql .= " AND (";
				for($i = 0; $i < count($txtTenpoMeisho); $i++){ // 店舗名
					if(strval($txtTenpoMeisho[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$sql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " (([WK_投稿先].[店舗名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?') ";
							$sql .= " OR ([WK_投稿先].[店舗カナ名称] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $txtTenpoMeisho[$i]))). "%' ESCAPE '?')) ";
						}
					}
				}
				$sql .= ") ";
			}

$sql .= <<< SQL
		ORDER BY
			[M_業態].[業態CD]
			, [WK_投稿先].[店舗CD]
SQL;

		}

		$this->logger->debug("SQL = [" . $sql . "]");
		$rows = $this->prepareAndBindValueArray($sql, $data)->selectArrayData();

		return $rows;
	}

	/**
	 * ファイルアップロード容量取得
	 * @param
	 * @return int
	 */
	public function getFileuploadCapacity($round = true){

		// 企業CD取得
		$aspitSession = $this->info->getAspitSession();
		$comCd = $aspitSession->logonComCode();

		$logonUserType = $aspitSession->logonUserType(); // 企業区分
		$comType = $logonUserType;
		//ログイン企業区分の設定
		If ($comType == 4) {
			//企業店舗ログイン時は企業本部ログインと同じ区分にする
			$comType = 3;
		}


		if(empty($comCd)){
			return false;
		}
$sql = <<< SQL
			SELECT
				SUM(ファイルサイズ) as ファイルサイズ合計
			FROM
				PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
			WHERE
				投稿番号 IN (
					SELECT
						投稿番号
					FROM
						PO_掲示板新規_社内
					WHERE
						企業CD = :comCd
						and 企業区分 = :comType
				)
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindIntValue('comCd', $comCd);
		$stmt->bindIntValue('comType', $comType);
		$res = $stmt->selectFirstRow();
		if($res){
			if($round){
				return round((float)$res['ファイルサイズ合計'], 3);
			}else{
				return $res['ファイルサイズ合計'];
			}
		} else {
			return 0;
		}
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
	 * ユーザー区分と一致するか返す
	 * @param UserType $type
	 * @return bool
	 */
	private function isUserType(string ... $types) :bool{
		return in_array($this->data['userType'], $types);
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
	 * 既読ﾌﾗｸﾞを立てる
	 */
	public function detailAsRead($toukouCd){
		$i = new CountUpIdx();

		$sql = <<< SQL
			UPDATE PO_掲示板ｽﾃｰﾀｽ_社内
			   SET 既読ﾌﾗｸﾞ = 1
			     , ﾕｰｻﾞID   = :userId{$i}
			     , 更新日付 = :sysDatetime{$i}
			 WHERE PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号 = :toukouCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 =  :kubun{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   =  :comCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   =  :brcCd{$i}
SQL;
		$this->prepareWithData($sql, compact('toukouCd'))->executeSql();
	}

	/**
	 * 自分あての投稿・回答でPO_掲示板ｽﾃｰﾀｽ_社内が存在しない場合未読状態でデータを作成
	 * @param unknown $toukouCd
	 */
	public function detailCreateStatus($toukouCd) {
		$i = new CountUpIdx();

		$sql = <<< SQL
			INSERT INTO PO_掲示板ｽﾃｰﾀｽ_社内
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
			  FROM (SELECT PO_掲示板新規_社内.投稿番号 AS 投稿番号
			             , 0                     AS 連番
			             , PO_掲示板新規_社内.企業区分 AS 元企業区分
			             , PO_掲示板新規_社内.企業CD   AS 元企業CD
			             , PO_掲示板新規_社内.店舗CD   AS 元店舗CD
			          FROM PO_掲示板新規_社内
			         WHERE PO_掲示板新規_社内.投稿番号 = :toukouCd{$i}
			           AND (   PO_掲示板新規_社内.企業区分 <>  :kubun{$i}
			                OR PO_掲示板新規_社内.企業CD   <>  :comCd{$i}
			                OR PO_掲示板新規_社内.店舗CD   <>  :brcCd{$i}
			               )
			         UNION
			        SELECT PO_掲示板回答_社内.投稿番号       AS 投稿番号
			             , PO_掲示板回答_社内.連番           AS 連番
			             , PO_掲示板回答_社内.回答元企業区分 AS 元企業区分
			             , PO_掲示板回答_社内.回答元企業CD   AS 元企業CD
			             , PO_掲示板回答_社内.回答元店舗CD   AS 元店舗CD
			          FROM PO_掲示板回答_社内
			         WHERE PO_掲示板回答_社内.投稿番号 = :toukouCd{$i}
			           AND PO_掲示板回答_社内.回答先企業区分 =  :kubun{$i}
			           AND PO_掲示板回答_社内.回答先企業CD   =  :comCd{$i}
			           AND PO_掲示板回答_社内.回答先店舗CD   =  :brcCd{$i}
			       ) AS TBL_被投稿データ
			  LEFT JOIN
			       PO_掲示板ｽﾃｰﾀｽ_社内
			    ON TBL_被投稿データ.投稿番号    = PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号
			   AND TBL_被投稿データ.連番        = PO_掲示板ｽﾃｰﾀｽ_社内.連番
			   AND TBL_被投稿データ.元企業区分  = PO_掲示板ｽﾃｰﾀｽ_社内.投稿元企業区分
			   AND TBL_被投稿データ.元企業CD    = PO_掲示板ｽﾃｰﾀｽ_社内.投稿元企業CD
			   AND TBL_被投稿データ.元店舗CD    = PO_掲示板ｽﾃｰﾀｽ_社内.投稿元店舗CD
			   AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業区分 =  :kubun{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先企業CD   =  :comCd{$i}
			   AND PO_掲示板ｽﾃｰﾀｽ_社内.投稿先店舗CD   =  :brcCd{$i}
			 WHERE PO_掲示板ｽﾃｰﾀｽ_社内.投稿番号 Is Null
SQL;

		$this->prepareWithData($sql, compact('toukouCd'))->executeSql();
	}


	/**
	 * (社内掲示板投稿先パターン登録画面)投稿先パターンの登録処理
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
			INTO [PO_投稿先ﾊﾟﾀｰﾝ_社内] (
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
			INTO [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内] (
				[投稿先パターンCD]
				, [企業CD]
				, [店舗CD]
				, [ﾕｰｻﾞID]
				, [連番]
				, [投稿先企業区分]
				, [業態CD]
				, [地区CD]
				, [投稿先企業CD]
				, [投稿先店舗CD]
				, [更新日付]
			) VALUES (
				:patternCd
				, :comCd
				, :brcCd
				, :userId
				, :cnt
				, :kubun
				, :gyoutai
				, :chiku
				, :kcd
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
			$stmt->bindIntValue('kubun', $data['kubun']);
			// お願いです、NULLをBindするメソッドを作ってください
			if ($data['selectMode'] == '0') {
				$stmt->bindIntValue('gyoutai', $tempo['cd']);
				$stmt->getPDOStatement()->bindValue(':chiku', null, PDO::PARAM_NULL);
			} elseif ($data['selectMode'] == '1') {
				$stmt->getPDOStatement()->bindValue(':gyoutai', null, PDO::PARAM_NULL);
				$stmt->bindIntValue('chiku', $tempo['cd']);
			} else {
				$stmt->getPDOStatement()->bindValue(':gyoutai', null, PDO::PARAM_NULL);
				$stmt->getPDOStatement()->bindValue(':chiku', null, PDO::PARAM_NULL);
			}
			$stmt->bindIntValue('kcd', $tempo['kcd']);
			$stmt->bindIntValue('tcd', $tempo['tcd']);
			$stmt->bindStrValue('cfSetDatetime', $data['cfSetDatetime']);
			// SQLの実行
			$stmt->executeSql();
		}
		return $patternCd;
	}

	/**
	 * (社内掲示板投稿先パターン修正画面)投稿先パターンの修正処理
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
			UPDATE [PO_投稿先ﾊﾟﾀｰﾝ_社内]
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
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内]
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
			INTO [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内] (
				[投稿先パターンCD]
				, [企業CD]
				, [店舗CD]
				, [ﾕｰｻﾞID]
				, [連番]
				, [投稿先企業区分]
				, [業態CD]
				, [地区CD]
				, [投稿先企業CD]
				, [投稿先店舗CD]
				, [更新日付]
			) VALUES (
				:patternCd
				, :comCd
				, :brcCd
				, :userId
				, :cnt
				, :kubun
				, :gyoutai
				, :chiku
				, :kcd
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
			$stmt->bindIntValue('kubun', $data['kubun']);
			// お願いです、NULLをBindするメソッドを作ってください
			if ($data['selectMode'] == '0') {
				$stmt->bindIntValue('gyoutai', $tempo['cd']);
				$stmt->getPDOStatement()->bindValue(':chiku', null, PDO::PARAM_NULL);
			} elseif ($data['selectMode'] == '1') {
				$stmt->getPDOStatement()->bindValue(':gyoutai', null, PDO::PARAM_NULL);
				$stmt->bindIntValue('chiku', $tempo['cd']);
			} else {
				$stmt->getPDOStatement()->bindValue(':gyoutai', null, PDO::PARAM_NULL);
				$stmt->getPDOStatement()->bindValue(':chiku', null, PDO::PARAM_NULL);
			}
			$stmt->bindIntValue('kcd', $tempo['kcd']);
			$stmt->bindIntValue('tcd', $tempo['tcd']);
			$stmt->bindStrValue('cfSetDatetime', $data['cfSetDatetime']);

			// SQLの実行
			$stmt->executeSql();
		}
	}

	/**
	 * (社内掲示板投稿先パターン修正画面)投稿先パターンの削除処理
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
				[PO_投稿先ﾊﾟﾀｰﾝ_社内]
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
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内]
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
		$vintKigyoKbn = 0; // 0:全て、2:仕入先、3：企業
		$xintPgKbn = 2; // 社内は2, 社外は1？

		// プリペアドステートメント連番用
		$i = new CountUpIdx();

		// 投稿先ﾊﾟﾀｰﾝマスタの検索
$xSql = <<< SQL
			SELECT
				[設定方法]
			FROM
				[PO_投稿先ﾊﾟﾀｰﾝ_社内]
			WHERE
				[投稿先パターンCD] = :patternCd{$i}str
				AND [企業CD] = :comCd{$i}int
				AND [店舗CD] = :brcCd{$i}int
				AND [ﾕｰｻﾞID] = :userId{$i}str
SQL;
		// SQLの実行
		$settei =  $this->prepareAndBindValueArray($xSql, $data)->selectFirstData();

		// 投稿先ﾊﾟﾀｰﾝｻﾌﾞマスタの検索()
		if ($settei == 0) {
			// 業態
$xSql = <<< SQL
		SELECT
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[連番]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[業態CD] AS [CD]
			, [M_業態].[業態名称] AS [名称]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD]
			, [WK_投稿先].[店舗名称]
			, 0 AS [全ﾌﾗｸﾞ]
		FROM
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内]
		INNER JOIN (
			{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
		) [WK_投稿先]
			ON [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分] = [WK_投稿先].[企業区分]
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD] = [WK_投稿先].[企業CD]
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD] = [WK_投稿先].[店舗CD]
		LEFT JOIN
			[M_業態]
			ON [M_業態].[業態CD] = [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[業態CD]
			AND [M_業態].[企業CD] = [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
		WHERE
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先パターンCD] = :patternCd{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[企業CD] = :comCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[店舗CD] = :brcCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[ﾕｰｻﾞID] = :userId{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD] != 99999
		UNION
		SELECT
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[連番]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[業態CD] AS [CD]
			, [M_業態].[業態名称] AS [名称]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
			, IsNull(CONVERT(NUMERIC(5,0),[WK_投稿先].[店舗CD]), 99999) AS [投稿先店舗CD]
			, IsNull([WK_投稿先].[店舗名称], '登録店舗なし') AS [店舗名称]
			, 1 AS [全ﾌﾗｸﾞ]
		FROM
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内]
		INNER JOIN
			[M_業態]
			ON [M_業態].[業態CD] = [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[業態CD]
			AND [M_業態].[企業CD] = [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
		LEFT JOIN
			[M_店舗]
			ON [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[企業CD] = [M_店舗].[企業CD]
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[業態CD] = [M_店舗].[業態CD]
			AND ([M_店舗].[企業CD] = :comCd{$i}int AND [M_店舗].[店舗CD] <> :brcCd{$i}int )
		LEFT JOIN (
			{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
		) [WK_投稿先]
			ON [M_店舗].[企業CD] = [WK_投稿先].[企業CD]
			AND [M_店舗].[店舗CD] = [WK_投稿先].[店舗CD]
		WHERE
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先パターンCD] = :patternCd{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[企業CD] = :comCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[店舗CD] = :brcCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[ﾕｰｻﾞID] = :userId{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD] = 99999
		ORDER BY
			[連番], [投稿先店舗CD]
SQL;
		} elseif ($settei == 1) {
			// 地区
$xSql = <<< SQL
		SELECT
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[連番]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[地区CD] AS [CD]
			, [M_地区].[地区名称] AS [名称]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD]
			, [WK_投稿先].[店舗名称]
			, 0 AS [全ﾌﾗｸﾞ]
		FROM
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内]
		INNER JOIN (
			{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
		) [WK_投稿先]
			ON [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分] = [WK_投稿先].[企業区分]
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD] = [WK_投稿先].[企業CD]
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD] = [WK_投稿先].[店舗CD]
		LEFT JOIN
			[M_地区]
			ON [M_地区].[地区CD] = [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[地区CD]
			AND [M_地区].[企業CD] = [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
		WHERE
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先パターンCD] = :patternCd{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[企業CD] = :comCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[店舗CD] = :brcCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[ﾕｰｻﾞID] = :userId{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD] != 99999
		UNION
		SELECT
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[連番]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[地区CD] AS [CD]
			, [M_地区].[地区名称] AS [名称]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分]
			, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
			, IsNull(CONVERT(NUMERIC(5,0),[WK_投稿先].[店舗CD]), 99999) AS [投稿先店舗CD]
			, IsNull([WK_投稿先].[店舗名称], '登録店舗なし') AS [店舗名称]
			, 1 AS [全ﾌﾗｸﾞ]
		FROM
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内]
		INNER JOIN
			[M_地区]
			ON [M_地区].[地区CD] = [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[地区CD]
			AND [M_地区].[企業CD] = [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
		LEFT JOIN
			[M_店舗]
			ON [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[企業CD] = [M_店舗].[企業CD]
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[地区CD] = [M_店舗].[地区CD]
			AND ([M_店舗].[企業CD] = :comCd{$i}int AND [M_店舗].[店舗CD] <> :brcCd{$i}int )
		LEFT JOIN (
			{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
		) [WK_投稿先]
			ON [M_店舗].[企業CD] = [WK_投稿先].[企業CD]
			AND [M_店舗].[店舗CD] = [WK_投稿先].[店舗CD]
		WHERE
			[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先パターンCD] = :patternCd{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[企業CD] = :comCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[店舗CD] = :brcCd{$i}int
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[ﾕｰｻﾞID] = :userId{$i}str
			AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD] = 99999
		ORDER BY
			[連番], [投稿先店舗CD]
SQL;
		} else {
			// 投稿先
$xSql = <<< SQL
			SELECT
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[連番]
				, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD] AS [CD]
				, [WK_投稿先].[企業名称] AS [名称]
				, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分]
				, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
				, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD]
				, CASE
					WHEN [WK_投稿先].[店舗CD] = 0 THEN '営業所選択なし'
					ELSE IsNull([WK_投稿先].[店舗名称], '登録店舗なし')
				END AS [店舗名称]
				, 0 AS [全ﾌﾗｸﾞ]
			FROM
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内]
			INNER JOIN (
				{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
			) [WK_投稿先]
				ON [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分] = [WK_投稿先].[企業区分]
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD] = [WK_投稿先].[企業CD]
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD] = [WK_投稿先].[店舗CD]
			WHERE
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先パターンCD] = :patternCd{$i}str
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[企業CD] = :comCd{$i}int
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[店舗CD] = :brcCd{$i}int
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[ﾕｰｻﾞID] = :userId{$i}str
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD] != 99999
			UNION
			SELECT
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[連番]
				, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD] AS [CD]
				, [WK_投稿先].[企業名称] AS [名称]
				, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分]
				, [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD]
				, IsNull(CONVERT(NUMERIC(5,0),[WK_投稿先].[店舗CD]), 99999) AS [投稿先店舗CD]
				, CASE
					WHEN [WK_投稿先].[店舗CD] = 0 THEN '営業所選択なし'
					ELSE IsNull([WK_投稿先].[店舗名称], '登録店舗なし')
				END AS [店舗名称]
				, 1 AS [全ﾌﾗｸﾞ]
			FROM
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内]
			LEFT JOIN (
				{$this->commonGetSqlInlineTableRelationalClient($data['comType'], $data['comCd'], $data['brcCd'], $xintPgKbn, $vintKigyoKbn, $i)}
			) [WK_投稿先]
				ON [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業区分] = [WK_投稿先].[企業区分]
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先企業CD] = [WK_投稿先].[企業CD]
				AND [WK_投稿先].[店舗CD] != 0
			WHERE
				[PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先パターンCD] = :patternCd{$i}str
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[企業CD] = :comCd{$i}int
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[店舗CD] = :brcCd{$i}int
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[ﾕｰｻﾞID] = :userId{$i}str
				AND [PO_投稿先ﾊﾟﾀｰﾝｻﾌﾞ_社内].[投稿先店舗CD] = 99999
			ORDER BY
				[連番], [投稿先店舗CD]
SQL;
		}

		// SQL実行
		$rows = $this->prepareAndBindValueArray($xSql, $data)->selectArrayData();

		return [$settei, $rows];
	}

	/**
	 * ファイルを送信できるかを返す
	 */
	public function fileUploadIsUploadable($data){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT 社内掲示板設定容量
			  FROM PO_企業ﾎﾟｰﾀﾙ設定
			 WHERE 企業CD = :comCd{$i}
	    	   AND 企業区分 = :kubun{$i}
SQL;
		try{
			$limit = $this->prepareWithData($sql)->selectFirstData();
		}catch (\App\Common\Exception\AspitNoRecordException $e){
			$limit = 50 * 1025 * 1024;
		}

		$uploaded = $this->getFileuploadCapacity(false) * 1024 * 1024;

		$sql = <<< SQL
			SELECT isnull(sum(DATALENGTH(ﾌｧｲﾙ)), '0')
			  FROM PO_WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
			 WHERE SESSIONID = :sessionId{$i}
			   AND 作成日時 = :hidSysDate{$i}
SQL;
		$work = $this->prepareWithData($sql, $data)->selectFirstData();
		return ($uploaded + $work + ($data['fileInput']['size'] ?? 0)) < $limit;
	}

	/**
	 * カテゴリとマスタの一覧を取得する
	 */
	public function commonGetCategoryMasterList(){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT
			      PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD
			     ,PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリ名称
			      PO_掲示板ﾏｽﾀ_社内.掲示板CD
			     ,PO_掲示板ﾏｽﾀ_社内.掲示板名称
			  FROM PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内
			  LEFT JOIN PO_掲示板ﾏｽﾀ_社内
				ON PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業区分 = PO_掲示板ﾏｽﾀ_社内.企業区分
			   AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業CD    = PO_掲示板ﾏｽﾀ_社内.企業CD
			   AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.掲示板カテゴリCD    = PO_掲示板ﾏｽﾀ_社内.掲示板カテゴリCD
			 WHERE PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業区分  = :kubun{$i}
			   AND PO_掲示板ｶﾃｺﾞﾘﾏｽﾀ_社内.企業CD    = :comCd{$i}
SQL;
		$row = $this->prepareWithData($sql)->selectArrayData();
	}
}
