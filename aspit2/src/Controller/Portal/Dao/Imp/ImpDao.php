<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal\Dao\Imp;

//App\Common
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Enum\Portal\FileExtentionsImageType;
use App\Common\Enum\Portal\FileExtentionsPdfType;
use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Utility\Portal\CountUpIdx;
use App\Common\Enum\UserType;
/**
 * ASPITからの重要なお知らせ用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 山口
 * @version  Rev 18.12.25  障害対応（企業店舗・SVで他企業への企業指定投稿が見える） by 河野
 */
class ImpDao extends BaseAspitPortalDao
{
	private $i;
	const CON_ASPIT    = "1";

	/**
	 * コンストラクタ。
	 *
	 * @param AspitItem $info Aspit基盤情報。
	 */
	public function __construct(AspitItem $info)
	{
		$this->i = new CountUpIdx();
		parent::__construct($info);
	}

	/**
	 * お知らせ情報取得(/meisai)
	 * @param string $agstrToukouNumber [投稿番号]
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function commonGetOshiraseMeisaiData(string $toukouNumber): array
	{
		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' FORMAT([掲載開始日], \'yyyy/MM/dd\') [掲載開始日]';								//0
		$sql .= ',FORMAT([掲載終了日], \'yyyy/MM/dd\') [掲載終了日]';								//1
		$sql .= ',[ﾀｲﾄﾙ]';										//2
		$sql .= ',[ｻﾌﾞﾀｲﾄﾙ]';									//3
		$sql .= ',[内容]';										//4
		$sql .= ',isnull([ﾒｰﾙｱﾄﾞﾚｽ],\'\') as [ﾒｰﾙｱﾄﾞﾚｽ]';		//5
		$sql .= ',[PO_重要なお知らせ].[ｶﾃｺﾞﾘCD] as [ｶﾃｺﾞﾘCD]';		//6
		$sql .= ',isnull([ﾒｰﾙ送信ﾌﾗｸﾞ],0) as [ﾒｰﾙ送信ﾌﾗｸﾞ]';	//9
		$sql .= ',isnull([投稿対象区分],0) as [投稿対象区分]';	//10
		$sql .= ',[PO_重要なお知らせｶﾃｺﾞﾘ].[ｶﾃｺﾞﾘ名称]';				//11
		$sql .= ',[投稿者名称]';								//12
		$sql .= ',isnull([ﾌｧｲﾙ名1K],\'\') as [ﾌｧｲﾙ名1K]';//13
		$sql .= ',isnull([ﾌｧｲﾙ名1],\'\') as [ﾌｧｲﾙ名1]';	//14
		$sql .= ',[PO_重要なお知らせ].[更新日付]';					//15
		$sql .= ' FROM [PO_重要なお知らせ]';
		$sql .= ' LEFT JOIN [PO_重要なお知らせｶﾃｺﾞﾘ]';
		$sql .= ' ON [PO_重要なお知らせ].[ｶﾃｺﾞﾘCD] = [PO_重要なお知らせｶﾃｺﾞﾘ].[ｶﾃｺﾞﾘCD]';
		$sql .= ' WHERE [投稿番号] = :toukouNumber';
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('toukouNumber', $toukouNumber);
		//複数項目取得
		$rows = $stmt->selectFirstRow();
		$stmt = NULL;
		return $rows;
	}

	/**
	 * 【検索機能】お知らせ一覧取得(/list)
	 * @param string[] $data [ポストデータ]
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function indexGetOshiraseListData($data): array
	{
		$aspitSession = $this->info->getAspitSession();

		// ログイン種別の設定
		$logonComCode = $aspitSession->logonComCode();		// 企業CD
		$logonUserType = $aspitSession->logonUserType();	// 利用者区分
		$logonBrcCode = $aspitSession->logonBrcCode();		// 店舗CD取得
		$logonUserId = $aspitSession->logonUserId();		// ユーザーID

		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT ';
		$sql .= ' isnull([PO_重要なお知らせ].[ﾌｧｲﾙ名1K],\'\') as [ﾌｧｲﾙ名1K] ';				//1
		$sql .= ',[PO_重要なお知らせ].[ﾀｲﾄﾙ] ';												//2
		$sql .= ',[PO_重要なお知らせ].[ｻﾌﾞﾀｲﾄﾙ] ';											//3
		$sql .= ',FORMAT([PO_重要なお知らせ].[掲載開始日],\'yyyy/MM/dd\') as [掲載開始日] ';	//4
		$sql .= ',[PO_重要なお知らせ].[投稿番号]' ;											//5
		$sql .= ' FROM [PO_重要なお知らせ]' ;
		$sql .= ' WHERE  LEFT ([投稿番号], 3) = \'JSI\' ';
		If (intval($logonUserType) <> intval(self::CON_ASPIT)) {
			$sql .= '   AND [PO_重要なお知らせ].[投稿番号] IN (' . $this->commonCreateSubQuery() .  ') ';
		}
		$sql .= $this->commonCreateWhereStatement($data);
		$sql .= 'ORDER BY [PO_重要なお知らせ].[掲載開始日] desc, [PO_重要なお知らせ].[更新日付] desc ';
		if (!empty($data['hidHoziKensu'])) {
			$sql .= " OFFSET :hidRcdNumber ROWS FETCH NEXT :hidHoziKensu ROWS ONLY";
		}
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		If (intval($logonUserType) <> intval(self::CON_ASPIT)) {
			if($logonUserType != UserType::TENPO && $logonUserType != UserType::SVR){
				$stmt->bindStrValue('logonUserType_1', $logonUserType);
				//Rev 18.12.25 del ++
				//$stmt->bindStrValue('logonComCode_1', $logonComCode);
				//Rev 18.12.25 del --
			}
			//Rev 18.12.25 add ++
			$stmt->bindStrValue('logonComCode_1', $logonComCode);
			//Rev 18.12.25 add --
			$stmt->bindStrValue('logonComCode_2', $logonComCode);
			$stmt->bindStrValue('logonUserId_2', $logonUserId);
			$stmt->bindStrValue('logonComCode_3', $logonComCode);
			$stmt->bindStrValue('logonBrcCode_3', $logonBrcCode);
			$stmt->bindStrValue('logonUserId_3', $logonUserId);
			$stmt->bindStrValue('logonUserType_2', $logonUserType);
		}
		$stmt = $this->commonBindStrAll($data, $stmt);
		if (!empty($data['hidHoziKensu'])) {
			$stmt->bindIntValue('hidRcdNumber', $data['hidRcdNumber']);
			$stmt->bindIntValue('hidHoziKensu', $data['hidHoziKensu']);
		}

		$rows = $stmt->selectArrayData();
		$stmt = NULL;
		return $rows;
	}

	/**
	 * 【検索機能】重要なお知らせ一覧件数取得
	 * @param string[] $data [ポストデータ]
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function indexGetOshiraseListCount($data): int
	{
		$aspitSession = $this->info->getAspitSession();

		// ログイン種別の設定
		$logonComCode = $aspitSession->logonComCode();		// 企業CD
		$logonUserType = $aspitSession->logonUserType();	// 利用者区分
		$logonBrcCode = $aspitSession->logonBrcCode();		// 店舗CD取得
		$logonUserId = $aspitSession->logonUserId();		// ユーザーID

		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT ';
		$sql .= ' COUNT(*) ';					//0
		$sql .= ' FROM [PO_重要なお知らせ]' ;
		$sql .= ' WHERE  LEFT ([投稿番号], 3) = \'JSI\' ';
		If (intval($logonUserType) <> intval(self::CON_ASPIT)) {
			$sql .= '   AND [PO_重要なお知らせ].[投稿番号] IN (' . $this->commonCreateSubQuery() .  ') ';
		}
		$sql .= $this->commonCreateWhereStatement($data);

		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		If (intval($logonUserType) <> intval(self::CON_ASPIT)) {
			if($logonUserType != UserType::TENPO && $logonUserType != UserType::SVR){
				$stmt->bindStrValue('logonUserType_1', $logonUserType);
				//Rev 18.12.25 del ++
				//$stmt->bindStrValue('logonComCode_1', $logonComCode);
				//Rev 18.12.25 del --
			}
			//Rev 18.12.25 add ++
			$stmt->bindStrValue('logonComCode_1', $logonComCode);
			//Rev 18.12.25 add --
			$stmt->bindStrValue('logonComCode_2', $logonComCode);
			$stmt->bindStrValue('logonUserId_2', $logonUserId);
			$stmt->bindStrValue('logonComCode_3', $logonComCode);
			$stmt->bindStrValue('logonBrcCode_3', $logonBrcCode);
			$stmt->bindStrValue('logonUserId_3', $logonUserId);
			$stmt->bindStrValue('logonUserType_2', $logonUserType);
		}
		$stmt = $this->commonBindStrAll($data, $stmt);

		$cnt = $stmt->selectCaluculateFirst();
		$stmt = NULL;
		return $cnt;
	}

	//一覧検索のサブクエリを組み立てる
	private function commonCreateSubQuery() :String {
		$aspitSession = $this->info->getAspitSession();

		$xintComType = $aspitSession->logonUserType(); // 利用者区分取得

		$sql = '	SELECT [PO_重要なお知らせ].[投稿番号]  ';
		$sql .= '	FROM [PO_重要なお知らせ]  ';
		$sql .= '	WHERE [PO_重要なお知らせ].[投稿対象区分] = 1  ';
		$sql .= 'UNION  ';
		$sql .= '	SELECT [PO_重要なお知らせ投稿先].[投稿番号]  ';
		$sql .= '	FROM [PO_重要なお知らせ]  ';
		$sql .= '	LEFT JOIN [PO_重要なお知らせ投稿先]  ';
		$sql .= '	ON [PO_重要なお知らせ].[投稿番号] = [PO_重要なお知らせ投稿先].[投稿番号]  ';
		$sql .= '	WHERE [PO_重要なお知らせ].[投稿対象区分] = 2  ';
		$sql .= '	  AND [PO_重要なお知らせ投稿先].[利用区分] = :logonUserType_2 ';
		$sql .= 'UNION  ';
		$sql .= '	SELECT [PO_重要なお知らせ投稿先].[投稿番号]  ';
		$sql .= '	FROM [PO_重要なお知らせ]  ';
		$sql .= '	LEFT JOIN [PO_重要なお知らせ投稿先]  ';
		$sql .= '	ON [PO_重要なお知らせ].[投稿番号] = [PO_重要なお知らせ投稿先].[投稿番号] ';
		//Rev 18.12.25 add ++
		$sql .= '	WHERE [PO_重要なお知らせ].[投稿対象区分] = 3  ';
		$sql .= '	  AND [PO_重要なお知らせ投稿先].[企業CD] = :logonComCode_1 ';
		//Rev 18.12.25 add --
		if ($xintComType == 4 || $xintComType == 5) {
			//セッションの利用者区分が４：店舗区分の場合
			//Rev 18.12.25 del ++
			//$sql .= '	WHERE [PO_重要なお知らせ].[投稿対象区分] = 3  ';
			//Rev 18.12.25 del --
			$sql .= '	  AND [PO_重要なお知らせ投稿先].[企業区分] = 3 ';
		} else {
			//それ以外の場合
			//Rev 18.12.25 del ++
			//$sql .= '	WHERE [PO_重要なお知らせ].[投稿対象区分] = 3 ';
			//Rev 18.12.25 del --
			$sql .= '	  AND [PO_重要なお知らせ投稿先].[企業区分] = :logonUserType_1 ';
			//Rev 18.12.25 del ++
			//$sql .= '	  AND [PO_重要なお知らせ投稿先].[企業CD] = :logonComCode_1 ';
			//Rev 18.12.25 del --
		}
		$sql .= 'UNION  ';
		$sql .= '	SELECT [PO_重要なお知らせ投稿先].[投稿番号]  ';
		$sql .= '	FROM [PO_重要なお知らせ]  ';
		$sql .= '	LEFT JOIN [PO_重要なお知らせ投稿先]  ';
		$sql .= '	  ON [PO_重要なお知らせ].[投稿番号] = [PO_重要なお知らせ投稿先].[投稿番号]  ';
		$sql .= '	LEFT JOIN [M_ﾒﾆｭｰ管理]  ';
		$sql .= '	  ON [PO_重要なお知らせ投稿先].[ﾒﾆｭｰ番号] = [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号]  ';
		$sql .= '	WHERE [PO_重要なお知らせ].[投稿対象区分] = 4 ';
		$sql .= '	  AND [M_ﾒﾆｭｰ管理].[企業CD] = :logonComCode_2 ';
		$sql .= '	  AND [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID] = :logonUserId_2 ';
		$sql .= 'UNION  ';
		$sql .= '	SELECT [PO_重要なお知らせ投稿先].[投稿番号]  ';
		$sql .= '	FROM [PO_重要なお知らせ]  ';
		$sql .= '	LEFT JOIN [PO_重要なお知らせ投稿先]  ';
		$sql .= '	  ON [PO_重要なお知らせ].[投稿番号] = [PO_重要なお知らせ投稿先].[投稿番号]  ';
		$sql .= '	WHERE [PO_重要なお知らせ].[投稿対象区分] = 5  ';
		$sql .= '	  AND [PO_重要なお知らせ投稿先].[企業CD] = :logonComCode_3 ';
		$sql .= '	  AND [PO_重要なお知らせ投稿先].[店舗CD] = :logonBrcCode_3 ';
		$sql .= '	  AND [PO_重要なお知らせ投稿先].[ﾕｰｻﾞID] = :logonUserId_3 ';

		return $sql;
	}

	//一覧検索のWHEREを組み立てる
	private function commonCreateWhereStatement($data) :String {

		$sql = '';
		if (!empty($data['selCategory'])) {
			$sql .= '   AND [PO_重要なお知らせ].[ｶﾃｺﾞﾘCD] = :selCategory ';
		}
		if (!empty($data['selToukoutaishou'])) {
			$sql .= '   AND [PO_重要なお知らせ].[投稿対象区分] = :selToukoutaishou ';
		}
		if ((!empty($data['selKeisaiFrom_Y']) && !empty($data['selKeisaiFrom_M']) && !empty($data['selKeisaiFrom_D'])) OR
				(!empty($data['selKeisaiTo_Y']) && !empty($data['selKeisaiTo_M']) && !empty($data['selKeisaiTo_D']))){
					$sql .= '   AND (   [PO_重要なお知らせ].[掲載開始日] BETWEEN convert(datetime, :selDateFromYMD1) AND convert(datetime, :selDateToYMD1) ';
				$sql .= '        OR [PO_重要なお知らせ].[掲載終了日] BETWEEN convert(datetime, :selDateFromYMD2) AND convert(datetime, :selDateToYMD2) ';
				$sql .= '        OR ([PO_重要なお知らせ].[掲載開始日] <= convert(datetime, :selDateFromYMD3) AND [PO_重要なお知らせ].[掲載終了日] >= convert(datetime, :selDateToYMD3))) ';
		}
		if ($data['rdoTemp'] != '') {
			switch ($data['rdoTemp']) {
				case '0':	//なし
					$sql .= '   AND isnull([PO_重要なお知らせ].[ﾌｧｲﾙ名1K], \'\') = \'\' ';
					break;
				case '1':	//あり
					$sql .= '   AND isnull([PO_重要なお知らせ].[ﾌｧｲﾙ名1K], \'\') <> \'\' ';
					break;
				case '2':	//すべて
					//条件なし
					break;
			}
		}
		if(!empty(trim(str_replace("　", " ", $data['txtKeyword'])))){
			$apstrKeyword = trim(str_replace("　", " ", $data['txtKeyword']));
			$apstrKeyword = explode(" ", $apstrKeyword);
			$xAndOr = "";
			$statAndOr = $data['rdoAndOr'];
			if($statAndOr == "1"){
				$xAndOr = " OR ";
			} else {
				$xAndOr = " AND ";
			}
			$sql .= " AND (";
			// タイトル・内容　両チェック--------------------------------------------------------
			$statTitle = $data['chkTitle'];
			$statNaiyou = $data['chkNaiyou'];
			if($statTitle == "1" && $statNaiyou == "1"){
				$sql .= "(";
				$xShokiFlg = 0;
				for($i = 0; $i < count($apstrKeyword); $i++){ // タイトル
					if(strval($apstrKeyword[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " ([タイトル] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " ([タイトル] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
						}
					}
				}
				$sql .= ") or (";
				$xShokiFlg = 0;
				for($i = 0; $i < count($apstrKeyword); $i++){ // 内容
					if(strval($apstrKeyword[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " ([内容] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " ([内容] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
						}
					}
				}
				$sql .= ")";
			}
			// ----------------------------------------------------------------------------------
			// タイトルのみチェック--------------------------------------------------------------
			if($statTitle == "1" && $statNaiyou <> "1"){
				$xShokiFlg = 0;
				for($i = 0; $i < count($apstrKeyword); $i++){ // タイトル
					if(strval($apstrKeyword[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " ([タイトル] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " ([タイトル] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
						}
					}
				}
			}
			// ----------------------------------------------------------------------------------
			// 内容のみチェック--------------------------------------------------------------
			if($statTitle <> "1" && $statNaiyou == "1"){
				$xShokiFlg = 0;
				for($i = 0; $i < count($apstrKeyword); $i++){ // 内容
					if(strval($apstrKeyword[$i]) <> ""){
						if($xShokiFlg == 0){
							$sql .= " ([内容] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
							$xShokiFlg = 1;
						} else {
							$sql .= $xAndOr. " ([内容] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
						}
					}
				}
			}
			// ----------------------------------------------------------------------------------
			$sql .= ") ";
		}

		if ($data['chkExtraSearch']) {
			//更に絞り込み選択時
			foreach ($data['ref'] as $refNum => &$refData){
				if (!empty($refData['selCategory'])) {
					$sql .= '   AND [PO_重要なお知らせ].[ｶﾃｺﾞﾘCD] = :selCategory'.$refNum.' ';
				}
				if (!empty($refData['selToukoutaishou'])) {
					$sql .= '   AND [PO_重要なお知らせ].[投稿対象区分] = :selToukoutaishou'.$refNum.' ';
				}
				if ((!empty($refData['selKeisaiFrom_Y']) && !empty($refData['selKeisaiFrom_M']) && !empty($refData['selKeisaiFrom_D'])) OR
					(!empty($refData['selKeisaiTo_Y']) && !empty($refData['selKeisaiTo_M']) && !empty($refData['selKeisaiTo_D']))){
						$sql .= '   AND (   [PO_重要なお知らせ].[掲載開始日] BETWEEN convert(datetime, :selDateFromYMD1'.$refNum.') AND convert(datetime, :selDateToYMD1'.$refNum.') ';
						$sql .= '        OR [PO_重要なお知らせ].[掲載終了日] BETWEEN convert(datetime, :selDateFromYMD2'.$refNum.') AND convert(datetime, :selDateToYMD2'.$refNum.') ';
						$sql .= '        OR ([PO_重要なお知らせ].[掲載開始日] <= convert(datetime, :selDateFromYMD3'.$refNum.') AND [PO_重要なお知らせ].[掲載終了日] >= convert(datetime, :selDateToYMD3'.$refNum.'))) ';
				}
				if ($refData['rdoTemp'] != '') {
					switch ($refData['rdoTemp']) {
						case '0':	//なし
							$sql .= '   AND isnull([PO_重要なお知らせ].[ﾌｧｲﾙ名1K], \'\') = \'\' ';
							break;
						case '1':	//あり
							$sql .= '   AND isnull([PO_重要なお知らせ].[ﾌｧｲﾙ名1K], \'\') <> \'\' ';
							break;
						case '2':	//すべて
							//条件なし
							break;
					}
				}
				if(!empty($refData['txtKeyword'])){
					$apstrKeyword = trim(str_replace("　", " ", $refData['txtKeyword']));
					$apstrKeyword = explode(" ", $apstrKeyword);
					$xAndOr = "";
					if($refData['rdoAndOr'] == "1"){
						$xAndOr = " OR ";
					} else {
						$xAndOr = " AND ";
					}
					$sql .= " AND (";
					// タイトル・内容　両チェック--------------------------------------------------------
					if(strval($refData['chkTitle'] == "1" && strval($refData['chkNaiyou'] == "1"))){
						$sql .= "(";
						$xShokiFlg = 0;
						for($x = 0; $x < count($apstrKeyword); $x++){ // タイトル
							if(strval($apstrKeyword[$x]) <> ""){
								if($xShokiFlg == 0){
									$sql .= " ([タイトル] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$x]))). "%' ESCAPE '?') ";
									$xShokiFlg = 1;
								} else {
									$sql .= $xAndOr. " ([タイトル] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$x]))). "%' ESCAPE '?') ";
								}
							}
						}
						$sql .= ") or (";
						$xShokiFlg = 0;
						for($i = 0; $i < count($apstrKeyword); $i++){ // 内容
							if(strval($apstrKeyword[$i]) <> ""){
								if($xShokiFlg == 0){
									$sql .= " ([内容] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
									$xShokiFlg = 1;
								} else {
									$sql .= $xAndOr. " ([内容] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
								}
							}
						}
						$sql .= ")";
					}
					// ----------------------------------------------------------------------------------
					// タイトルのみチェック--------------------------------------------------------------
					if(strval($refData['chkTitle'] == "1" && strval($refData['chkNaiyou'] <> "1"))){
						$xShokiFlg = 0;
						for($i = 0; $i < count($apstrKeyword); $i++){ // タイトル
							if(strval($apstrKeyword[$i]) <> ""){
								if($xShokiFlg == 0){
									$sql .= " ([タイトル] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
									$xShokiFlg = 1;
								} else {
									$sql .= $xAndOr. " ([タイトル] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
								}
							}
						}
					}
					// ----------------------------------------------------------------------------------
					// 内容のみチェック--------------------------------------------------------------
					if(strval($refData['chkTitle'] <> "1" && strval($refData['chkNaiyou'] == "1"))){
						$xShokiFlg = 0;
						for($i = 0; $i < count($apstrKeyword); $i++){ // 内容
							if(strval($apstrKeyword[$i]) <> ""){
								if($xShokiFlg == 0){
									$sql .= " ([内容] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
									$xShokiFlg = 1;
								} else {
									$sql .= $xAndOr. " ([内容] LIKE '%". str_replace("_","?_", str_replace("%","?%", str_replace("?","??", $apstrKeyword[$i]))). "%' ESCAPE '?') ";
								}
							}
						}
					}
					// ----------------------------------------------------------------------------------
					$sql .= ") ";
				}
			}
		}

		return $sql;
	}

	//一覧検索のBIND変数を組み立てる
	private function commonBindStrAll($data, $stmt)  {

		if (!empty($data['selCategory'])) {
			$stmt->bindStrValue('selCategory', $data['selCategory']);
		}
		if (!empty($data['selToukoutaishou'])) {
			$stmt->bindStrValue('selToukoutaishou', $data['selToukoutaishou']);
		}
		if (!empty($data['selKeisaiFrom_Y']) && !empty($data['selKeisaiFrom_M']) && !empty($data['selKeisaiFrom_D'])){
			$selDateFromYMD = $data['selKeisaiFrom_Y'] . "/" . sprintf("%02d", $data['selKeisaiFrom_M']) . "/" . sprintf("%02d", $data['selKeisaiFrom_D']);
			$stmt->bindStrValue('selDateFromYMD1', $selDateFromYMD);
			$stmt->bindStrValue('selDateFromYMD2', $selDateFromYMD);
			$stmt->bindStrValue('selDateFromYMD3', $selDateFromYMD);
			if (!empty($data['selKeisaiTo_Y']) && !empty($data['selKeisaiTo_M']) && !empty($data['selKeisaiTo_D'])){
				$selDateToYMD = $data['selKeisaiTo_Y'] . "/" . sprintf("%02d", $data['selKeisaiTo_M']) . "/" . sprintf("%02d", $data['selKeisaiTo_D']);
				$stmt->bindStrValue('selDateToYMD1', $selDateToYMD);
				$stmt->bindStrValue('selDateToYMD2', $selDateToYMD);
				$stmt->bindStrValue('selDateToYMD3', $selDateToYMD);
			} else {
				$selDateToYMD = "9999/12/31";	//HighValue
				$stmt->bindStrValue('selDateToYMD1', $selDateToYMD);
				$stmt->bindStrValue('selDateToYMD2', $selDateToYMD);
				$stmt->bindStrValue('selDateToYMD3', $selDateToYMD);
			}
		} else {
			if (!empty($data['selKeisaiTo_Y']) && !empty($data['selKeisaiTo_M']) && !empty($data['selKeisaiTo_D'])){
				$selDateFromYMD = "1900/01/01";	//LowValue
				$stmt->bindStrValue('selDateFromYMD1', $selDateFromYMD);
				$stmt->bindStrValue('selDateFromYMD2', $selDateFromYMD);
				$stmt->bindStrValue('selDateFromYMD3', $selDateFromYMD);
				$selDateToYMD = $data['selKeisaiTo_Y'] . "/" . sprintf("%02d", $data['selKeisaiTo_M']) . "/" . sprintf("%02d", $data['selKeisaiTo_D']);
				$stmt->bindStrValue('selDateToYMD1', $selDateToYMD);
				$stmt->bindStrValue('selDateToYMD2', $selDateToYMD);
				$stmt->bindStrValue('selDateToYMD3', $selDateToYMD);
			} else {
			}
		}
		if ($data['chkExtraSearch']) {
			//更に絞り込み選択時
			foreach ($data['ref'] as $refNum => &$refData){
				if (!empty($refData['selCategory'])) {
					$stmt->bindStrValue('selCategory'.$refNum, $refData['selCategory']);
				}
				if (!empty($refData['selToukoutaishou'])) {
					$stmt->bindStrValue('selToukoutaishou'.$refNum, $refData['selToukoutaishou']);
				}
				if (!empty($refData['selKeisaiFrom_Y']) && !empty($refData['selKeisaiFrom_M']) && !empty($refData['selKeisaiFrom_D'])){
					$selDateFromYMD = $refData['selKeisaiFrom_Y'] . "/" . sprintf("%02d", $refData['selKeisaiFrom_M']) . "/" . sprintf("%02d", $refData['selKeisaiFrom_D']);
					$stmt->bindStrValue('selDateFromYMD1'.$refNum, $selDateFromYMD);
					$stmt->bindStrValue('selDateFromYMD2'.$refNum, $selDateFromYMD);
					$stmt->bindStrValue('selDateFromYMD3'.$refNum, $selDateFromYMD);
					if (!empty($refData['selKeisaiTo_Y']) && !empty($refData['selKeisaiTo_M']) && !empty($refData['selKeisaiTo_D'])){
						$selDateToYMD = $refData['selKeisaiTo_Y'] . "/" . sprintf("%02d", $refData['selKeisaiTo_M']) . "/" . sprintf("%02d", $refData['selKeisaiTo_D']);
						$stmt->bindStrValue('selDateToYMD1'.$refNum, $selDateToYMD);
						$stmt->bindStrValue('selDateToYMD2'.$refNum, $selDateToYMD);
						$stmt->bindStrValue('selDateToYMD3'.$refNum, $selDateToYMD);
					} else {
						$selDateToYMD = "9999/12/31";	//HighValue
						$stmt->bindStrValue('selDateToYMD1'.$refNum, $selDateToYMD);
						$stmt->bindStrValue('selDateToYMD2'.$refNum, $selDateToYMD);
						$stmt->bindStrValue('selDateToYMD3'.$refNum, $selDateToYMD);
					}
				} else {
					if (!empty($refData['selKeisaiTo_Y']) && !empty($refData['selKeisaiTo_M']) && !empty($refData['selKeisaiTo_D'])){
						$selDateFromYMD = "1900/01/01";	//LowValue
						$stmt->bindStrValue('selDateFromYMD1'.$refNum, $selDateFromYMD);
						$stmt->bindStrValue('selDateFromYMD2'.$refNum, $selDateFromYMD);
						$stmt->bindStrValue('selDateFromYMD3'.$refNum, $selDateFromYMD);
						$selDateToYMD = $refData['selKeisaiTo_Y'] . "/" . sprintf("%02d", $refData['selKeisaiTo_M']) . "/" . sprintf("%02d", $refData['selKeisaiTo_D']);
						$stmt->bindStrValue('selDateToYMD1'.$refNum, $selDateToYMD);
						$stmt->bindStrValue('selDateToYMD2'.$refNum, $selDateToYMD);
						$stmt->bindStrValue('selDateToYMD3'.$refNum, $selDateToYMD);
					} else {
					}
				}
			}
		}

		return $stmt;
	}

	/**
	 * お知らせマスタ情報取得（ファイル）(/meisai)
	 * @param string $agstrToukouNumber [投稿番号]
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function meisaiGetOshiraseFileData(string $agstrToukouNumber): array
	{

		$rows = array();
		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' isnull([ファイル名1K],\'\') as [ファイル名1K]';                   //0：ファイル名
		$sql .= ',isnull([ファイル名1],\'\') as [ファイル名1]';                    //1：旧ファイル形式？
		$sql .= ' FROM [PO_重要なお知らせ]';
		$sql .= ' WHERE [投稿番号] = :agstrToukouNumber';
		$sql .= ' AND isnull(ファイル名1K,\'\') <> \'\'';
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('agstrToukouNumber', $agstrToukouNumber);
		// 複数行取得
		$result = $stmt->selectArrayData();
		$stmt = NULL;

		// 取得したデータからファイルタイプを取得して区分値を設定、返す。
		if($result){
			$rows = $result[0];
			// ファイルの拡張子取得
			$ext = substr($rows['ファイル名1K'], strrpos($rows['ファイル名1K'], '.') + 1);
			$rows['agstrImageFlg'] = 0;
			$rows['agstrPdfFlg'] = 0;

			if(in_array(strtolower($ext), array_map('strtolower', FileExtentionsImageType::getList()))){
				$rows['agstrImageFlg'] = 1; // 画像ファイル
			}
			if(in_array(strtolower($ext), array_map('strtolower', FileExtentionsPdfType::getList()))){
				$rows['agstrPdfFlg'] = 1; // PDFファイル
			}
			if(trim(strval($rows['ファイル名1'])) <> ""){ // 旧ファイル形式
				$rows['agstrImageFlg'] = 0;
				$rows['agstrPdfFlg'] = 0;
			}
		} else {
			$rows['agstrImageFlg'] = "";
			$rows['agstrPdfFlg'] = "";
			$rows['agintUploadFileCnt'] = 0;
			$rows['ファイル名1K'] = "";
			$rows['ファイル名1'] = "";
		}
		return $rows;
	}

	/**
	 * 投稿先情報取得(/meisai)
	 * @param string $agstrToukouNumber [投稿番号]
	 * @param string $params お知らせマスタ情報
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function meisaiGetDataToukousaki($agstrToukouNumber, $params): array
	{
		$sql = "";
		switch($params['投稿対象区分']){
			case 2:
				$sql = "SELECT [PO_重要なお知らせ投稿先].[利用区分] as riyoukubun FROM [PO_重要なお知らせ投稿先] ";
				break;
			case 3:
				$sql = "SELECT convert(varchar,[PO_重要なお知らせ投稿先].[企業CD]) + ':'";
				$sql .= " + CASE WHEN [PO_重要なお知らせ投稿先].[企業区分]=3 THEN convert(varchar,[M_企業].[企業名称]) ELSE ";
				$sql .= " (CASE WHEN [PO_重要なお知らせ投稿先].[企業区分]=2 THEN convert(varchar,[M_仕入先].[仕入先名称]) ELSE convert(varchar,M_メーカー.メーカー名称) END) END ";
				$sql .= " as riyoukubun";
				$sql .= " FROM [PO_重要なお知らせ投稿先] ";
				$sql .= " LEFT JOIN [M_企業] ON [PO_重要なお知らせ投稿先].[企業CD] = [M_企業].[企業CD] ";
				$sql .= " LEFT JOIN [M_仕入先] ON [PO_重要なお知らせ投稿先].[企業CD] = [M_仕入先].[仕入先CD] ";
				$sql .= " LEFT JOIN [M_メーカー] ON [PO_重要なお知らせ投稿先].[企業CD] = [M_メーカー].[ASPITメーカーCD] ";
				break;
			case 4:
				$sql = "SELECT convert(varchar,[PO_重要なお知らせ投稿先].[ﾒﾆｭｰ番号]) + ':' + convert(varchar,[M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ].[ﾒﾆｭｰ名])";
				$sql .= " as riyoukubun";
				$sql .= " FROM [PO_重要なお知らせ投稿先] ";
				$sql .= " LEFT JOIN [M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ] ON [PO_重要なお知らせ投稿先].[ﾒﾆｭｰ番号] = [M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ].[ﾒﾆｭｰ番号] ";
				break;
			case 5:
				$sql = "SELECT convert(varchar,[PO_重要なお知らせ投稿先].[企業CD]) + ':' + convert(varchar,[PO_重要なお知らせ投稿先].[店舗CD]) + ':'";
				$sql .= " + convert(varchar,CASE WHEN isnull([M_ユーザ].[ユーザ名],'') = '' THEN isnull([M_ユーザ].[企業名称],'') + ' ' + isnull([M_ユーザ].[店舗名称],'') ELSE [M_ユーザ].[ユーザ名] END) ";
				$sql .= " as riyoukubun";
				$sql .= " FROM [PO_重要なお知らせ投稿先] ";
				$sql .= " LEFT JOIN [M_ユーザ] ON [PO_重要なお知らせ投稿先].[ユーザID] = [M_ユーザ].[ユーザID] ";
				$sql .= " AND [PO_重要なお知らせ投稿先].[企業CD] = [M_ユーザ].[企業CD] ";
				$sql .= " AND [PO_重要なお知らせ投稿先].[店舗CD] = [M_ユーザ].[店舗CD] ";
				break;
			default:
				$sql = "SELECT * FROM [PO_重要なお知らせ投稿先] ";
		}
		$sql .= " WHERE [投稿番号] = :agstrToukouNumber";
		switch($params['投稿対象区分']){
			case 2:
				$sql .= " ORDER BY [PO_重要なお知らせ投稿先].[利用区分]";
				break;
			case 3:
				$sql .= " ORDER BY [PO_重要なお知らせ投稿先].[企業区分],[PO_重要なお知らせ投稿先].[企業CD]";
				break;
			case 4:
				$sql .= " ORDER BY [PO_重要なお知らせ投稿先].[ﾒﾆｭｰ番号] ";
				break;
			case 5:
				$sql .= " ORDER BY [PO_重要なお知らせ投稿先].[企業CD],[PO_重要なお知らせ投稿先].[店舗CD]";
				break;
			default:
		}
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('agstrToukouNumber', $agstrToukouNumber);
		// 複数行取得
		$rows = $stmt->selectArrayData();
		$stmt = NULL;
		return $rows;
	}

	/**
	 * [投稿番号]取得(/meisai)
	 * @param string $data お知らせマスタ情報
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function meisaiGetToukouNo($data): array
	{
		$aspitSession = $this->info->getAspitSession();

		// ログイン種別の設定
		$logonComCode = $aspitSession->logonComCode();		// 企業CD
		$logonUserType = $aspitSession->logonUserType();	// 利用者区分
		$logonBrcCode = $aspitSession->logonBrcCode();		// 店舗CD取得
		$logonUserId = $aspitSession->logonUserId();		// ユーザーID

		$now = date_create('now')->format('Y/m/d');

		$sql = "";
		$sql .= " SELECT row_number() over(order by [掲載開始日],[更新日付]) as [row_number],[投稿番号] ";
		$sql .= " FROM [PO_重要なお知らせ] ";
		$sql .= " WHERE LEFT([投稿番号],3) = 'JSI'";
		If (intval($logonUserType) <> intval(self::CON_ASPIT)) {
			$sql .= '   AND [PO_重要なお知らせ].[投稿番号] IN (' . $this->commonCreateSubQuery() .  ') ';
		}
		$sql .= $this->commonCreateWhereStatement($data);
		$sql .= 'ORDER BY [PO_重要なお知らせ].[掲載開始日] desc, [PO_重要なお知らせ].[更新日付] desc ';

		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		If (intval($logonUserType) <> intval(self::CON_ASPIT)) {
			if($logonUserType != UserType::TENPO && $logonUserType != UserType::SVR){
				$stmt->bindStrValue('logonUserType_1', $logonUserType);
				//Rev 18.12.25 del ++
				//$stmt->bindStrValue('logonComCode_1', $logonComCode);
				//Rev 18.12.25 del --
			}
			//Rev 18.12.25 add ++
			$stmt->bindStrValue('logonComCode_1', $logonComCode);
			//Rev 18.12.25 add --
			$stmt->bindStrValue('logonComCode_2', $logonComCode);
			$stmt->bindStrValue('logonUserId_2', $logonUserId);
			$stmt->bindStrValue('logonComCode_3', $logonComCode);
			$stmt->bindStrValue('logonBrcCode_3', $logonBrcCode);
			$stmt->bindStrValue('logonUserId_3', $logonUserId);
			$stmt->bindStrValue('logonUserType_2', $logonUserType);
		}
		$stmt = $this->commonBindStrAll($data, $stmt);

		// 複数行取得
		$rows = $stmt->selectArrayData();
		$stmt = NULL;
		return $rows;
	}

	/**
	 * お知らせデータ削除(/meisai)
	 * @param $agstrToukouNumber [投稿番号]
	 * @return
	 * @throws AspitException DBエラー発生時
	 */
	public function meisaiDeleteOshiraseData($agstrToukouNumber): int
	{
		// レコード削除処理
		$this->logger->debug('ImpDao->meisaiDeleteOshiraseData：[PO_重要なお知らせ]削除処理');
		// SQL構築:PO_重要なお知らせ
		$sql = '';
		$sql .= 'DELETE FROM [PO_重要なお知らせ]';
		$sql .= ' WHERE [投稿番号] =  :agstrToukouNumber';
		// プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('agstrToukouNumber', $agstrToukouNumber);
		// DELETE実行
		$rowCount = $stmt->executeSql();
		$stmt = NULL;
		if ($rowCount == 0) {
			throw new AspitException($this->getMessage(CODE_DELETED, '投稿', $agstrToukouNumber), CODE_DELETED);
		}

		// SQL構築：PO_重要なお知らせ投稿先
		$this->logger->debug('ImpDao->meisaiDeleteOshiraseData：[PO_重要なお知らせ投稿先]削除処理');
		$sql = '';
		$sql .= 'DELETE FROM [PO_重要なお知らせ投稿先]';
		$sql .= ' WHERE [投稿番号] =  :agstrToukouNumber';
		// プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('agstrToukouNumber', $agstrToukouNumber);
		// DELETE実行
		$rowCount = $stmt->executeSql();
		$stmt = NULL;

		return $rowCount;
	}

	/**
	 * WKポータル投稿先の登録（/toukou）
	 * @param String $hidToukouNo
	 * @param String $agstrCreateDate
	 * @return boolean
	 * @throws AspitException DBエラー発生時
	 */
	public function toukouInsToukousakiWk($hidToukouNo, $agstrCreateDate): bool
	{
		$aspitId = $this->getAspitID();	// セッションID取得
		$sessionId = substr($aspitId, 0, 20);

		// レコード登録処理
		$this->logger->debug('ImpDao->fInsToukousakiW：レコード登録処理');
		// SQL構築:WM_ポータル投稿先
		$sql = '';
		$sql .= 'INSERT INTO [WM_ポータル投稿先]';
		$sql .= ' ([SESSIONID]';
		$sql .= ',[作成日時]';
		$sql .= ',[確定ﾌﾗｸﾞ]';
		$sql .= ',[投稿対象区分]';
		$sql .= ',[利用区分]';
		$sql .= ',[企業区分]';
		$sql .= ',[企業CD]';
		$sql .= ',[店舗CD]';
		$sql .= ',[ﾒﾆｭｰ番号]';
		$sql .= ',[ﾕｰｻﾞID]';
		$sql .= ') ';
		$sql .= ' SELECT';
		$sql .= ' :sessionId';
		$sql .= ',:agstrCreateDate';
		$sql .= ',1';
		$sql .= ',[PO_重要なお知らせ].[投稿対象区分]';
		$sql .= ',[PO_重要なお知らせ投稿先].[利用区分]';
		$sql .= ',[PO_重要なお知らせ投稿先].[企業区分]';
		$sql .= ',[PO_重要なお知らせ投稿先].[企業CD]';
		$sql .= ',[PO_重要なお知らせ投稿先].[店舗CD]';
		$sql .= ',[PO_重要なお知らせ投稿先].[ﾒﾆｭｰ番号]';
		$sql .= ',[PO_重要なお知らせ投稿先].[ﾕｰｻﾞID]';
		$sql .= ' FROM [PO_重要なお知らせ]';
		$sql .= ' INNER JOIN [PO_重要なお知らせ投稿先] ';
		$sql .= ' ON [PO_重要なお知らせ].[投稿番号] = [PO_重要なお知らせ投稿先].[投稿番号] ';
		$sql .= ' WHERE [PO_重要なお知らせ].[投稿番号] = :hidToukouNo';

		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('agstrCreateDate', $agstrCreateDate);
		$stmt->bindStrValue('hidToukouNo', $hidToukouNo);

		//INSERT実行
		$rowCount = $stmt->executeSql();
		$stmt = NULL;
		return true;
	}

	/**
	 * WM_ファイルアップロードの登録(toukou)
	 * @param $agstrCreateDate [システム日付]
	 * @return boolean
	 * @throws AspitException DBエラー発生時
	 */
	public function toukouInsFileUploadWk($hidToukouNo, $agstrCreateDate): bool
	{
		$aspitId = $this->getAspitID();	// セッションID取得
		$sessionId = substr($aspitId, 0, 20);

		$sql = '';
		$sql .= "INSERT INTO [WM_ファイルアップロード]";
		$sql .= " ([SESSIONID]";
		$sql .= ",[作成日時]";
		$sql .= ",[ファイル名]";
		$sql .= ",[ファイル]";
		$sql .= ") ";
		$sql .= "SELECT";
		$sql .= " :sessionId";
		$sql .= ",:agstrCreateDate";
		$sql .= ",[ファイル名1K]";
		$sql .= ",[添付ファイル]";
		$sql .= " FROM [PO_重要なお知らせ]";
		$sql .= " WHERE [投稿番号] = :hidToukouNo";
		$sql .= " AND isnull(ファイル名1K,'') <> '' ";
		$sql .= " AND isnull(ファイル名1,'') = '' ";

		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('agstrCreateDate', $agstrCreateDate);
		$stmt->bindStrValue('hidToukouNo', $hidToukouNo);

		//INSERT実行
		$rowCount = $stmt->executeSql();
		$stmt = NULL;
		return true;

	}


	/**
	 * ファイルをワークに登録(/fileupload)
	 * @param $agstrCreateDate [システム日付]
	 * @return boolean
	 * @throws AspitException DBエラー発生時
	 */
	public function fileuploadInsert($data)
	{
		$data['hidSessionId'] = substr($this->getAspitID(), 0, 20);
		// プリペアドステートメント連番用
		$i = $this->i;

		if(empty($data['fileInput'])){
			return;
		}

		$data['fileName'] = $data['fileInput']['name'];
		$data['file'] = file_get_contents($data['fileInput']['tmp_name']);

		//まず過去にアップロードされているものがあれば削除
		$sql = '';
		$sql .= "DELETE FROM WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ  ";
		$sql .= "WHERE SESSIONID = :hidSessionId{$i}str ";
		$sql .= "  AND 作成日時 = :hidCreateDate{$i}str ";
		//プリペアドステートメント
		$this->prepareAndBindValueArray($sql, $data)->executeSql();

		//新しいアップロードファイルを追加
		$sql = '';
		$sql .= "INSERT INTO WM_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ (";
		$sql .= "       SESSIONID";
		$sql .= "     , 作成日時";
		$sql .= "     , ﾌｧｲﾙ名";
		$sql .= "     , ﾌｧｲﾙ";
		$sql .= ") VALUES ( :hidSessionId{$i}str,:hidCreateDate{$i}str,:fileName{$i}str, :file{$i}lob )";
		//プリペアドステートメント
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
		return;
	}


	/**
	 * ログインユーザアドレス取得(/toukou)
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function toukouGetUserAdressData(): array
	{
		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$logonUserId = $aspitSession->logonUserId();	// ユーザID取得
		$logonComCode = $aspitSession->logonComCode();	// 企業CD取得
		$logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得

		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' [ﾒｰﾙｱﾄﾞﾚｽ]';                    //0
		$sql .= ' FROM [M_ﾕｰｻﾞ]';
		$sql .= ' WHERE [ﾕｰｻﾞID] = :logonUserId';
		$sql .= " AND [企業CD] = :logonComCode";
		$sql .= " AND [店舗CD] = :logonBrcCode";
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('logonUserId', $logonUserId);
		$stmt->bindStrValue('logonComCode', $logonComCode);
		$stmt->bindStrValue('logonBrcCode', $logonBrcCode);
		//１行の全項目取得
		$rows = $stmt->selectFirstRow();
		$stmt = NULL;
		// ダミー用
		return $rows;
	}

	/**
	 * お知らせカテゴリマスタ情報取得(ALL)
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function commonGetCategoryData(): array
	{
		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' [ｶﾃｺﾞﾘCD]';
		$sql .= ',[ｶﾃｺﾞﾘ名称]';
		$sql .= ',[初期値_ﾀｲﾄﾙ]';
		$sql .= ',[初期値_概要]';
		$sql .= ',[初期値_内容]';
		$sql .= ' FROM [PO_重要なお知らせｶﾃｺﾞﾘ]';
		$sql .= ' ORDER BY [ｶﾃｺﾞﾘCD]';
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		// 複数行取得
		$rows = $stmt->selectArrayData();
		$stmt = NULL;
		return $rows;
	}

	/**
	 * 投稿先件数取得(/toukou)
	 * @param string システム日付
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function commonGetToukousakiKensu($agstrCreateDate): array
	{
		$aspitId = $this->getAspitID();	// セッションID取得
		$sessionId = substr($aspitId, 0, 20);
		$rows = array();

		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' [投稿対象区分]';
		$sql .= ',COUNT([投稿対象区分]) as [投稿対象区分件数]';
		$sql .= ' FROM [WM_ポータル投稿先]';
		$sql .= ' WHERE [SESSIONID] = :sessionId';
		$sql .= ' AND [作成日時] = :agStrCreateDate';
		$sql .= ' AND [確定ﾌﾗｸﾞ] = 1';
		$sql .= ' GROUP BY [投稿対象区分]';
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('agStrCreateDate', $agstrCreateDate);
		// 複数行取得
		$rows = $stmt->selectArrayData();

		$stmt = NULL;
		return $rows;
	}

	/**
	 * 添付ファイルの取得(/filedownload)
	 * @param unknown $requestData
	 * @return array
	 */
	public function filedownloadGetFile($requestData): string
	{
		$hidToukouNo = $requestData['hidToukouNo'];
		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' [添付ファイル]';
		$sql .= ' FROM [PO_重要なお知らせ]';
		$sql .= ' WHERE [投稿番号] = :hidToukouNo';

		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('hidToukouNo', $hidToukouNo);
		// 複数行取得
		$results = $stmt->selectArrayData()[0] ?? [];
		if(!empty($results['添付ファイル'])){
			$res = $results['添付ファイル'];
			return $res;
		} else {
			return "";
		}
	}

	/**
	 * ワーク添付ファイルの取得(/filedownload)
	 * @param unknown $requestData
	 * @return array
	 */
	public function filedownloadGetWmFile($createDate): string
	{
		$rows = array();
		$aspitId = $this->getAspitID();	// セッションID取得
		$sessionId = substr($aspitId, 0, 20);

		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' [ファイル]';
		$sql .= ' FROM [WM_ファイルアップロード]';
		$sql .= ' WHERE [SESSIONID] = :sessionId';
		$sql .= ' AND [作成日時] = :createDate';
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('createDate', $createDate);
		// 複数行取得
		$results = $stmt->selectFirstData();
		if($results){
			return $results;
		}
		return "";
		//return $stmt->selectFirstData();
	}

	/**
	 * ワーク添付ファイル情報の取得(/kakunin,/file)
	 * @param string $createDate
	 * @return array
	 */
	public function kakuninGetWmFileName($createDate): array
	{
		$rows = array();
		$aspitId = $this->getAspitID();	// セッションID取得
		$sessionId = substr($aspitId, 0, 20);

		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' [ファイル名] as [file]';
		$sql .= ' FROM [WM_ファイルアップロード]';
		$sql .= ' WHERE [SESSIONID] = :sessionId';
		$sql .= ' AND [作成日時] = :createDate';
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('createDate', $createDate);
		// 複数行取得
		$results = $stmt->selectArrayData()[0] ?? [];
		// ファイルの拡張子取得
		if(!empty($results)){
			$ext = substr($results['file'], strrpos($results['file'], '.') + 1);
			if(in_array(strtolower($ext), array_map('strtolower', FileExtentionsImageType::getList()))){
				$results['agstrImageFlg'] = 1; // 画像ファイル
				$results['agstrPdfFlg'] = 0; // PDFファイル
			}
			if(in_array(strtolower($ext), array_map('strtolower', FileExtentionsPdfType::getList()))){
				$results['agstrImageFlg'] = 0; // 画像ファイル
				$results['agstrPdfFlg'] = 1; // PDFファイル
			}
		} else {
			$results['file'] = "";
			$results['agstrImageFlg'] = 0; // 画像ファイル
			$results['agstrPdfFlg'] = 0; // PDFファイル
		}
		$stmt = NULL;
		return $results;
	}

	/**
	 * ワークファイル削除(/file)
	 */
	public function toukouDeleteUploadFileData($agStrCreateDate): bool
	{
		$aspitId = $this->getAspitID();	// セッションID取得
		$sessionId = substr($aspitId, 0, 20);

		// ワークファイル削除
		$this->logger->debug('ImpDao->toukouDeleteUploadFileData：ワークテーブル削除処理');
		// SQL構築:WM_ファイルアップロード
		$sql = '';
		$sql .= 'DELETE FROM [WM_ファイルアップロード]';
		$sql .= ' WHERE [SESSIONID] =  :sessionId';
		$sql .= ' AND [作成日時] = :agstrCreateDate';

		// プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('agstrCreateDate', $agStrCreateDate);

		// DELETE実行
		$rowCount = $stmt->executeSql();
		$stmt = NULL;
		return true;
	}

	/**
	 * ワーク情報取得(/kakunin)
	 * @param $agStrToukoutaishou [投稿対象区分値]
	 * @param $agStrCreateDate [作成日時]
	 * @return array
	 */
	public function kakuninGetWKDataToukousaki($agStrToukoutaishou, $agStrCreateDate): array
	{
		$rows = array();
		$aspitId = $this->getAspitID();	// セッションID取得
		$sessionId = substr($aspitId, 0, 20);

		$sql = "";
		switch($agStrToukoutaishou){
			case 2:
				$sql .= "SELECT [WM_ポータル投稿先].[利用区分] FROM [WM_ポータル投稿先] ";
				break;
			case 3:
				$sql .= "SELECT convert(varchar,[WM_ポータル投稿先].[企業CD]) + ':'";
				$sql .= " + CASE WHEN [WM_ポータル投稿先].[企業区分]=3 THEN convert(varchar,[M_企業].[企業名称]) ELSE ";
				$sql .= " (CASE WHEN [WM_ポータル投稿先].[企業区分]=2 THEN convert(varchar,[M_仕入先].[仕入先名称]) ELSE convert(varchar,[M_メーカー].[メーカー名称]) END) END ";
				$sql .= " FROM [WM_ポータル投稿先] ";
				$sql .= " LEFT JOIN [M_企業] ON [WM_ポータル投稿先].[企業CD] = [M_企業].[企業CD] ";
				$sql .= " LEFT JOIN [M_仕入先] ON [WM_ポータル投稿先].[企業CD] = [M_仕入先].[仕入先CD] ";
				$sql .= " LEFT JOIN [M_メーカー] ON [WM_ポータル投稿先].[企業CD] = [M_メーカー].[ASPITメーカーCD] ";
				break;
			case 4:
				$sql .= "SELECT convert(varchar,[WM_ポータル投稿先].[ﾒﾆｭｰ番号]) + ':' + convert(varchar,[M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ].[ﾒﾆｭｰ名]) FROM [WM_ポータル投稿先] ";
				$sql .= " LEFT JOIN [M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ] ON [WM_ポータル投稿先].[ﾒﾆｭｰ番号] = [M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ].[ﾒﾆｭｰ番号] ";
				break;
			case 5:
				$sql .= "SELECT convert(varchar,[WM_ポータル投稿先].[企業CD]) + ':' + convert(varchar,[WM_ポータル投稿先].[店舗CD]) + ':'";
				$sql .= " + convert(varchar,CASE WHEN isnull([M_ユーザ].[ユーザ名],'') = '' THEN isnull([M_ユーザ].[企業名称],'') + ' ' + isnull([M_ユーザ].[店舗名称],'') ELSE [M_ユーザ].[ユーザ名] END) ";
				$sql .= " FROM [WM_ポータル投稿先] ";
				$sql .= " LEFT JOIN [M_ユーザ] ON [WM_ポータル投稿先].[ユーザID] = [M_ユーザ].[ユーザID] ";
				$sql .= " AND [WM_ポータル投稿先].[企業CD] = [M_ユーザ].[企業CD] ";
				$sql .= " AND [WM_ポータル投稿先].[店舗CD] = [M_ユーザ].[店舗CD] ";
				break;
			default:
				$sql .= "SELECT [利用区分] FROM [WM_ポータル投稿先] ";
				break;
		}
		$sql .= " WHERE [SESSIONID] = :sessionId ";
		$sql .= " AND [作成日時] = :agStrCreateDate ";
		$sql .= " AND [投稿対象区分] = :agStrToukoutaishou ";
		$sql .= " AND 確定ﾌﾗｸﾞ = 1 ";
		switch($agStrToukoutaishou){
			case 2:
				$sql .= " ORDER BY [WM_ポータル投稿先].[利用区分]";
				break;
			case 3:
				$sql .= " ORDER BY [WM_ポータル投稿先].[企業区分], [WM_ポータル投稿先].[企業CD]";
				break;
			case 4:
				$sql .= " ORDER BY [WM_ポータル投稿先].[ﾒﾆｭｰ番号]";
				break;
			case 5:
				$sql .= " ORDER BY [WM_ポータル投稿先].[企業CD], [WM_ポータル投稿先].[店舗CD]";
				break;
			default:
				break;
		}
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('sessionId', $sessionId);
		$stmt->bindStrValue('agStrCreateDate', $agStrCreateDate);
		$stmt->bindStrValue('agStrToukoutaishou', $agStrToukoutaishou);
		// 複数行取得
		$results = $stmt->selectArrayData();
		// 複数行取得
		$rows = $stmt->selectArrayData();
		$stmt = NULL;

		return $rows;
	}


	/**
	 * WMポータル投稿先の登録(/toukou)
	 * @param $agStrSessionIDBefore [投稿者のセッションID]
	 * @param $agstrCreateDate [現在の日付]
	 * @param $agStrCreateDateBefore [システム日付]
	 * @param $toukouTaishou [投稿対象区分値]
	 * @return bool
	 */
	public function toukouInsToukousakiWk2($agStrSessionIDBefore, $agstrCreateDate, $agStrCreateDateBefore, $toukouTaishou): bool
	{
		$aspitId = $this->getAspitID();	// セッションID取得
		$sessionId = substr($aspitId, 0, 20);

		$this->logger->debug('ImpDao->toukouInsToukousakiWk2：ワークレコード登録処理');
		$sql = "";
		$sql .= "INSERT INTO [WM_ポータル投稿先] (";
		$sql .= " [SESSIONID]";
		$sql .= ",[作成日時]";
		$sql .= ",[確定ﾌﾗｸﾞ]";
		$sql .= ",[投稿対象区分]";
		$sql .= ",[利用区分]";
		$sql .= ",[企業区分]";
		$sql .= ",[企業CD]";
		$sql .= ",[店舗CD]";
		$sql .= ",[ﾒﾆｭｰ番号]";
		$sql .= ",[ﾕｰｻﾞID]";
		$sql .= ") ";
		$sql .= " SELECT";
		$sql .= " :agStrSessionId"; // 複写なので、現在の投稿者のセッションIDをセットする。
		$sql .= ",:agStrCreateDate"; // 複写なので、現在の投稿時間をセットする。
		$sql .= ",1 ";
		$sql .= ",[投稿対象区分]";
		$sql .= ",[利用区分]";
		$sql .= ",[企業区分]";
		$sql .= ",[企業CD]";
		$sql .= ",[店舗CD]";
		$sql .= ",[ﾒﾆｭｰ番号]";
		$sql .= ",[ﾕｰｻﾞID] ";
		$sql .= " FROM [WM_ポータル投稿先] ";
		$sql .= " WHERE [SESSIONID] = :agStrSessionIDBefore ";
		$sql .= " AND 作成日時 = :agStrCreateDateBefore ";
		$sql .= " AND 確定ﾌﾗｸﾞ = 1 ";
		$sql .= " AND 投稿対象区分 = :toukouTaishou";

		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('agStrSessionId', $sessionId);
		$stmt->bindStrValue('agStrCreateDate', $agstrCreateDate);
		$stmt->bindStrValue('agStrSessionIDBefore', $agStrSessionIDBefore);
		$stmt->bindStrValue('agStrCreateDateBefore', $agStrCreateDateBefore);
		$stmt->bindStrValue('toukouTaishou', $toukouTaishou);

		//INSERT実行
		$rowCount = $stmt->executeSql();
		$stmt = NULL;
		return true;
	}

	/**
	 * お知らせ登録処理(/kakunin)
	 *
	 */
	public function kakuninInsert($data, $addressSql)
	{
		$data['hidSessionId'] = substr($this->getAspitID(), 0, 20);

		$aspitSession = $this->getAspitSession();

		$data['ComCd'] = $aspitSession->logonComCode();
		$data['BrcCd'] = $aspitSession->logonBrcCode();
		$data['LogonID'] = $aspitSession->logonUserId();
		$data['ComName'] = $aspitSession->logonComName();
		$data['BrcName'] = $aspitSession->logonBrcName();

		$data['cfSetDatetime'] = date('Y/m/d H:i:s');


		// プリペアドステートメント連番用
		$i = $this->i;

		try {
			$xSql = "";
			if($data['hidPhase'] == 3 || $data['hidPhase'] == 5){
				$xSql = "DELETE FROM PO_重要なお知らせ WHERE 投稿番号 = :hidToukouNo{$i}str";
				$this->prepareAndBindValueArray($xSql, $data)->executeSql();

				$xSql = "DELETE FROM PO_重要なお知らせ投稿先 WHERE 投稿番号 = :hidToukouNo{$i}str";
				$this->prepareAndBindValueArray($xSql, $data)->executeSql();

				$xSql = "DELETE FROM M_お知らせ表示済ﾕｰｻﾞ WHERE 投稿番号 = :hidToukouNo{$i}str";
				$this->prepareAndBindValueArray($xSql, $data)->executeSql();
			}else{
				$xSql = <<<SQL
					SELECT Right('00000000' + Convert(Varchar, 最新番号 + 1), 8)
					  FROM M_投稿用採番 WHERE ｺﾝﾃﾝﾂID = 'JSI'
SQL;
				$data['xToukouNo'] = $this->prepare($xSql)->selectFirstData();
				$data['hidToukouNo'] = 'JSI'.$data['xToukouNo'];


				$xSql = <<<SQL
					UPDATE M_投稿用採番
					   SET 最新番号 = :xToukouNo{$i}str
					      ,更新日付 = :cfSetDateTime{$i}str
					 WHERE ｺﾝﾃﾝﾂID = 'JSI'
SQL;
				$this->prepareAndBindValueArray($xSql, $data)->executeSql();
			}

			if (!empty($data["hidToukouKikanYFrom"])){
				$data['xDateFrom'] = $data["hidToukouKikanYFrom"]."/".$data["hidToukouKikanMFrom"];
				$data['xDateFrom'] .=  "/". $data["hidToukouKikanDFrom"] . " 00:00:00.000";
			}else{
				$data['xDateFrom'] = "1753/1/1 00:00:00.000";
			}

			if (!empty($data["hidToukouKikanYTo"])){
				$data['xDateTo'] = $data["hidToukouKikanYTo"]."/".$data["hidToukouKikanMTo"];
				$data['xDateTo'] .=  "/". $data["hidToukouKikanDTo"] . " 00:00:00.000";
			}else{
				$data['xDateTo'] = "9999/12/31 00:00:00.000";
			}

			$xSql = <<<SQL
				INSERT INTO PO_重要なお知らせ (
							投稿番号,利用者区分,対象区分,企業CD,店舗CD,投稿者名称,掲載開始日,掲載終了日
							,ﾀｲﾄﾙ,ｻﾌﾞﾀｲﾄﾙ,内容,ﾒｰﾙｱﾄﾞﾚｽ,ｶﾃｺﾞﾘCD,ﾒｰﾙ送信ﾌﾗｸﾞ,投稿対象区分
							,ﾕｰｻﾞID,更新日付) VALUES (
							:hidToukouNo{$i}str ,NULL,NULL
							,:ComCd{$i}int,:BrcCd{$i}int
							,:ComName{$i}str + '  ' + :BrcName{$i}str
							,:xDateFrom{$i}str ,:xDateTo{$i}str
							,:hidTitle{$i}str,:hidGaiyou{$i}str,:hidNaiyou{$i}str
							,:hidEMail{$i}str,:hidCategoryCd{$i}int
							,:hidSoushin{$i}int, :selToukoutaishou{$i}str
							,:LogonID{$i}str,:cfSetDatetime{$i}str )
SQL;
			$this->prepareAndBindValueArray($xSql, $data)->executeSql();

			if(!empty($data['fileName'])){
				$xSql = <<<SQL
					UPDATE PO_重要なお知らせ SET
						   ファイル名1K = WM.ファイル名
						   ,添付ファイル = WM.ファイル
					  FROM (SELECT ファイル名,ファイル FROM WM_ファイルアップロード
					 WHERE SESSIONID= :hidSessionId{$i}str AND 作成日時 = :hidCreateDate{$i}str) WM
					 WHERE 投稿番号 = :hidToukouNo{$i}str
SQL;
				$this->prepareAndBindValueArray($xSql, $data)->executeSql();
			}

			$xSql = <<<SQL
				INSERT INTO PO_重要なお知らせ投稿先 (
					   投稿番号,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID,更新ﾕｰｻﾞID,更新日付)
				SELECT :hidToukouNo{$i}str,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID
					   ,:LogonID{$i}str , :cfSetDateTime{$i}str
				  FROM WM_ポータル投稿先
				 WHERE SESSIONID=:hidSessionId{$i}str AND 作成日時 = :hidCreateDate{$i}str
				   AND 投稿対象区分=:selToukoutaishou{$i}str AND 確定ﾌﾗｸﾞ = 1
SQL;

			$this->prepareAndBindValueArray($xSql, $data)->executeSql();

			if($data['hidSoushin'] == 1 && $addressSql != ''){
				$xSql = <<<SQL
					INSERT INTO L_ﾒｰﾙF (ProgramId,ﾒｰﾙｱﾄﾞﾚｽ,行番号,ﾒｯｾｰｼﾞ)
					SELECT 'imp',WK_ｱﾄﾞﾚｽ.ﾒｰﾙｱﾄﾞﾚｽ,WM_緊急.行番号,WM_緊急.ﾒｯｾｰｼﾞ
					  FROM ({$addressSql}) WK_ｱﾄﾞﾚｽ,
						(SELECT * FROM WM_緊急連絡先_ﾒｰﾙ
						  WHERE SESSIONID = :hidSessionId{$i}str AND 作成日時 = :hidCreateDate{$i}str) WM_緊急
				  ORDER BY WK_ｱﾄﾞﾚｽ.ﾒｰﾙｱﾄﾞﾚｽ,WM_緊急.行番号
SQL;
				$this->prepareAndBindValueArray($xSql, $data)->executeSql();
			}
		}catch (AspitException $e){
			$this->conn->rollBack();
			$this->logger->error('ImpController->kakunin：dao->afInsert失敗：' . strval($e));
			throw $e;
		}
	}

	/**
	 * メール送信処理(/kakunin)
	 */
	public function kakuninMailSend($data): string
	{
		if (array_key_exists('hidSessionId', $data)) {
			$kept = $data['hidSessionId'];
		}
		$data['hidSessionId'] = substr($this->getAspitID(), 0, 20);

		$aspitSession = $this->getAspitSession();

		// プリペアドステートメント連番用
		$i = $this->i;

		$addressSql = '';

		//①送信対象ｱﾄﾞﾚｽを取得□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□
		switch ($data['selToukoutaishou']){
			case 1:// 全利用者
				$addressSql = <<<SQL
					SELECT ﾒｰﾙｱﾄﾞﾚｽ FROM (
						SELECT ﾒｰﾙｱﾄﾞﾚｽ FROM M_緊急連絡先_企業 WHERE isnull(ﾒｰﾙｱﾄﾞﾚｽ,'') <> ''
						 UNION
						SELECT Eﾒｰﾙｱﾄﾞﾚｽ1 ﾒｰﾙｱﾄﾞﾚｽ FROM M_緊急連絡先_取引先 WHERE isnull(Eﾒｰﾙｱﾄﾞﾚｽ1,'') <> ''
						 UNION
						SELECT Eﾒｰﾙｱﾄﾞﾚｽ2 ﾒｰﾙｱﾄﾞﾚｽ FROM M_緊急連絡先_取引先 WHERE isnull(Eﾒｰﾙｱﾄﾞﾚｽ2,'') <> ''
					) M_ｱﾄﾞﾚｽ GROUP BY ﾒｰﾙｱﾄﾞﾚｽ
SQL;
				break;
			case 2:// 利用区分選択投稿
				$isTargetSiire = false;
				$isTargetKigyo = false;
				$xSql = <<<SQL
					SELECT 投稿対象区分 FROM WM_ポータル投稿先 WHERE 投稿対象区分 = 2 AND 利用区分 IN (3,4)
					AND SESSIONID=:hidSessionId{$i}str AND 作成日時 =:hidCreateDate{$i}str
SQL;
				$isTargetKigyo = $this->prepareAndBindValueArray($xSql, $data)->selectExistData();

				$xSql = <<<SQL
					SELECT 投稿対象区分 FROM WM_ポータル投稿先 WHERE 投稿対象区分 = 2 AND 利用区分 = 2
					AND SESSIONID=:hidSessionId{$i}str AND 作成日時 =:hidCreateDate{$i}str
SQL;
				$isTargetSiire = $this->prepareAndBindValueArray($xSql, $data)->selectExistData();

				if($isTargetSiire && $isTargetKigyo){
					$addressSql = <<<SQL
						SELECT ﾒｰﾙｱﾄﾞﾚｽ FROM (
							SELECT ﾒｰﾙｱﾄﾞﾚｽ FROM M_緊急連絡先_企業 WHERE isnull(ﾒｰﾙｱﾄﾞﾚｽ,'') <> ''
							 UNION
							SELECT Eﾒｰﾙｱﾄﾞﾚｽ1 ﾒｰﾙｱﾄﾞﾚｽ FROM M_緊急連絡先_取引先 WHERE isnull(Eﾒｰﾙｱﾄﾞﾚｽ1,'') <> ''
							 UNION
							SELECT Eﾒｰﾙｱﾄﾞﾚｽ2 ﾒｰﾙｱﾄﾞﾚｽ FROM M_緊急連絡先_取引先 WHERE isnull(Eﾒｰﾙｱﾄﾞﾚｽ2,'') <> ''
						) M_ｱﾄﾞﾚｽ GROUP BY ﾒｰﾙｱﾄﾞﾚｽ
SQL;
				}else if($isTargetKigyo){
					$addressSql = "SELECT ﾒｰﾙｱﾄﾞﾚｽ FROM M_緊急連絡先_企業 WHERE isnull(ﾒｰﾙｱﾄﾞﾚｽ,'') <> '' GROUP BY ﾒｰﾙｱﾄﾞﾚｽ ";
					}else if($isTargetSiire){
						$addressSql = <<<SQL
						SELECT ﾒｰﾙｱﾄﾞﾚｽ FROM (
							SELECT Eﾒｰﾙｱﾄﾞﾚｽ1 ﾒｰﾙｱﾄﾞﾚｽ FROM M_緊急連絡先_取引先 WHERE isnull(Eﾒｰﾙｱﾄﾞﾚｽ1,'') <> ''
							 UNION
							SELECT Eﾒｰﾙｱﾄﾞﾚｽ2 ﾒｰﾙｱﾄﾞﾚｽ FROM M_緊急連絡先_取引先 WHERE isnull(Eﾒｰﾙｱﾄﾞﾚｽ2,'') <> ''
						) M_ｱﾄﾞﾚｽ GROUP BY ﾒｰﾙｱﾄﾞﾚｽ
SQL;
					}
					break;
			default:
				return '';
		}

		// ②送信ﾒｰﾙ内容をWKに登録□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□□
		try{
			$xSql = <<<SQL
				DELETE FROM WM_緊急連絡先_ﾒｰﾙ
				 WHERE SESSIONID= :hidSessionId{$i}str AND 作成日時 = :hidCreateDate{$i}str
SQL;
			$this->prepareAndBindValueArray($xSql, $data)->executeSql();

			$xSql = <<<SQL
				INSERT INTO WM_緊急連絡先_ﾒｰﾙ (SESSIONID,作成日時,行番号,ﾒｯｾｰｼﾞ)
				VALUES( :hidSessionId{$i}str, :hidCreateDate{$i}str ,0, :hidTitle{$i}str )
SQL;
			$this->prepareAndBindValueArray($xSql, $data)->executeSql();

			$xSql = <<<SQL
				INSERT INTO WM_緊急連絡先_ﾒｰﾙ (SESSIONID,作成日時,行番号,ﾒｯｾｰｼﾞ)
				VALUES( :hidSessionId{$i}str , :hidCreateDate{$i}str ,99999, :hidNaiyou{$i}str )
SQL;
			$this->prepareAndBindValueArray($xSql, $data)->executeSql();
		}catch (AspitException $e){
			$this->conn->rollBack();
			throw $e;
		}

		if (isset($kept)) {
			$data['hidSessionId'] = $kept;
		}
		return $addressSql;
	}

	/**
	 * 投稿先選択各種処理(/pop,/popKensaku)
	 * @param array $data
	 * @throws AspitException
	 * @return array[]
	 */
	public function popMeisaiAsMailn($data){
		$data['hidSessionId'] = substr($this->getAspitID(),0,20);
		try{
			switch ($data['hidPhase']){
				case 0:		//初期表示
					$this->popMeisaiAsMailnInsertWkKari($data);
					return ['agstrWkDataRight' => $this->popMeisaiAsMailnGetPopMeisaiWorkInitData($data)];
				case 1:		//設定
					if ($data['hidToukoutaishou'] == '2') {
						//利用者区分選択
						$arr = $this->popMeisaiAsMailnCombineCheckboxValue($data);
						$data['hidRiyouKbn'] = implode(",", $arr);
					}
					$this->conn->beginTransaction();
					$agintKensu = $this->popMeisaiAsMailnPopMeisaiInsartData($data);
					$this->conn->commit();
					return compact('agintKensu');
				case 2:		//検索
				case 10:	//全削除
				case 20:	//全選択
				case 11:	//削除
				case 21:	//選択
					return $this->popMeisaiAsMailnGetPopMeisaiWorkData($data);
			}
		}catch(AspitException $e){
			if($this->conn->inTransaction()){
				$this->conn->rollBack();
			}
			throw $e;
		}

		return [];
	}

	/*
	 * 利用者区分選択投稿のチェックボックス値を結合
	 */
	private function popMeisaiAsMailnCombineCheckboxValue($data) :array {
		$arr = array();

		if ($data['select2check1'] != '0') {
			$arr[] = 1;
		}
		if ($data['select2check2'] != '0') {
			$arr[] = 2;
		}
		if ($data['select2check3'] != '0') {
			$arr[] = 3;
		}
		if ($data['select2check4'] != '0') {
			$arr[] = 4;
		}
		if ($data['select2check5'] != '0') {
			$arr[] = 5;
		}
		if ($data['select2check6'] != '0') {
			$arr[] = 6;
		}

		return $arr;
	}

	//投稿先選択初期処理
	private function popMeisaiAsMailnInsertWkKari($data){
		// プリペアドステートメント連番用
		$i = $this->i;

		$this->conn->beginTransaction();

		try{
			$sql = <<< SQL
				DELETE FROM WM_ポータル投稿先
				 WHERE SESSIONID = :hidSessionId{$i}str AND 作成日時 = :hidCreateDate{$i}str
				   AND 確定ﾌﾗｸﾞ = 0 AND 投稿対象区分 = :hidToukoutaishou{$i}int
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
				INSERT INTO WM_ポータル投稿先 (
					SESSIONID,作成日時,確定ﾌﾗｸﾞ,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID
				)
				SELECT SESSIONID,作成日時,0,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID
				  FROM WM_ポータル投稿先
				 WHERE SESSIONID = :hidSessionId{$i}str AND 作成日時 = :hidCreateDate{$i}str
				   AND 確定ﾌﾗｸﾞ = 1 AND 投稿対象区分 = :hidToukoutaishou{$i}int
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$this->conn->commit();
		}catch (AspitException $e){
			$this->conn->rollBack();
			throw $e;
		}
	}

	//投稿先選択　選択ボタン処理
	private function popMeisaiAsMailnGetPopMeisaiWorkData($data){
		$result = [];
		switch ($data['hidToukoutaishou']){
			case 2:
				if($data['hidPhase'] == 2){
					$result['agstrWkDataRight'] = $this->popMeisaiAsMailnGetWKDataRiyousha($data);
				}
				break;
			case 3:
				$data['txtKeyword3'] = $this->popMeisaiAsMailnConvertTxtKeyword($data['txtKeyword3']);
				$sql = $this->popMeisaiAsMailnGetWKDataKigyoSQL($data);
				if(in_array( $data['hidPhase'], [10,20,11,21])){
					$this->popMeisaiAsMailnInsDelWkKigyo($data,$sql);
				}
				if ($data['txtKeyword3'] == '' && $data['hidPhase'] == 10) {
					$sql = '';
				} else {
					$result['agstrWkDataRight'] = $this->popMeisaiAsMailnGetWKDataKigyo($data);
					$result['agstrWkDataLeft'] = $this->popMeisaiAsMailnGetWKDataKigyo2($data, $sql);
				}
				break;
			case 4:
				$data['txtKeyword4'] = $this->popMeisaiAsMailnConvertTxtKeyword($data['txtKeyword4']);
				$sql = $this->popMeisaiAsMailnGetWKDataMenuSQL($data);
				if(in_array( $data['hidPhase'], [10,20,11,21])){
					$this->popMeisaiAsMailnInsDelWkMenu($data,$sql);
				}
				if ($data['txtKeyword4'] == '' && $data['hidPhase'] == 10) {
					$sql = '';
				} else {
					$result['agstrWkDataRight'] = $this->popMeisaiAsMailnGetWKDataMenu($data);
					$result['agstrWkDataLeft'] = $this->popMeisaiAsMailnGetWKDataMenu2($data, $sql);
				}
				break;
			case 5:
				$data['txtKeyword5'] = $this->popMeisaiAsMailnConvertTxtKeyword($data['txtKeyword5']);
				$sql = $this->popMeisaiAsMailnGetWKDataUserSQL($data);
				if(in_array( $data['hidPhase'], [10,20,11,21])){
					$this->popMeisaiAsMailnInsDelWkUser($data,$sql);
				}
				if ($data['txtKeyword5'] == '' && $data['hidPhase'] == 10) {
					$sql = '';
				} else {
					$result['agstrWkDataRight'] = $this->popMeisaiAsMailnGetWKDataUser($data);
					$result['agstrWkDataLeft'] = $this->popMeisaiAsMailnGetWKDataUser2($data, $sql);
				}
				break;
		}
		return $result;
	}

	private function popMeisaiAsMailnConvertTxtKeyword($source) {
		$target = mb_convert_kana($source, 's');
		$target = preg_split('/ +/', $target, -1, PREG_SPLIT_NO_EMPTY) ?? [];
		array_walk($target, function(&$val){ $val = $this->formatToFuzzySearch($val); });

		return $target;
	}

	//企業選択データ取得
	private function popMeisaiAsMailnGetWKDataKigyo($data){
		// プリペアドステートメント連番用
		$i = $this->i;
		$sql = <<< SQL
			SELECT 企業区分,CD,名称,FLG FROM (
				/* 企業データ */
				SELECT 3 企業区分,M_企業.企業CD CD,M_企業.企業名称 名称,1 FLG
				  FROM (SELECT * FROM WM_ポータル投稿先
				 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=3 AND 企業区分=3 AND 確定ﾌﾗｸﾞ=0) WM_ポータル投稿先
				  LEFT JOIN M_企業 ON WM_ポータル投稿先.企業CD = M_企業.企業CD
				/* 仕入先データ */
				 UNION
				SELECT 2 企業区分,M_仕入先.仕入先CD CD,M_仕入先.仕入先名称 名称,2 FLG
				  FROM (SELECT * FROM WM_ポータル投稿先
				 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=3 AND 企業区分=2 AND 確定ﾌﾗｸﾞ=0) WM_ポータル投稿先
				  LEFT JOIN M_仕入先 ON WM_ポータル投稿先.企業CD = M_仕入先.仕入先CD
				/* メーカーデータ */
				 UNION
				SELECT 6 企業区分,M_メーカー.ASPITメーカーCD CD,M_メーカー.メーカー名称 名称,3 FLG
				  FROM (SELECT * FROM WM_ポータル投稿先
				 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=3 AND 企業区分=6 AND 確定ﾌﾗｸﾞ=0) WM_ポータル投稿先
				  LEFT JOIN M_メーカー ON WM_ポータル投稿先.企業CD = M_メーカー.ASPITメーカーCD

			) WK
			 ORDER BY WK.FLG,WK.CD
SQL;
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	//企業選択データ取得
	private function popMeisaiAsMailnGetWKDataKigyo2($data, $strSql){
		$sql = $strSql . "ORDER BY WK.FLG,WK.企業CD ";
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	//企業選択データ取得
	private function popMeisaiAsMailnGetWKDataKigyoSQL($data){
		// プリペアドステートメント連番用
		$i = $this->i;

		$sql = "SELECT 企業CD,名称,企業区分,FLG,0 利用区分,0 店舗CD,0 ﾒﾆｭｰ番号,'' ﾕｰｻﾞID FROM (";
		$sqls = [];

		if($data['chkGaishoku']){
			$sqlTmp = <<< SQL
				SELECT 企業CD 企業CD,企業名称 名称,3 企業区分,1 FLG FROM M_企業
				 WHERE M_企業.企業CD NOT IN
					(SELECT 企業CD FROM WM_ポータル投稿先 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
					    AND 投稿対象区分=3 AND 企業区分=3 AND 確定ﾌﾗｸﾞ=0)
SQL;
			if(!empty($data['txtKeyword3'])){
				$sqlTmp .= "AND (((M_企業.企業名称 LIKE '" .
					(is_array($data['txtKeyword3']) ? implode("' ) " . ($data['rdoAndOr3'] == 1 ? 'OR' : 'AND') . " (M_企業.企業名称 LIKE '", $data['txtKeyword3']) : $data['txtKeyword3'])
					. "') ) ";
				$sqlTmp .= "OR ((M_企業.企業ｶﾅ名称 LIKE '" .
					(is_array($data['txtKeyword3']) ? implode("' ) " . ($data['rdoAndOr3'] == 1 ? 'OR' : 'AND') . " (M_企業.企業ｶﾅ名称 LIKE '", $data['txtKeyword3']) : $data['txtKeyword3'])
					. "') ) ) ";
			}
			$sqls[] = $sqlTmp;
		}

		if($data['chkTorihikisaki']){
			$sqlTmp = <<< SQL
				SELECT M_仕入先.仕入先CD 企業CD,M_仕入先.仕入先名称 名称,2 企業区分,2 FLG FROM M_仕入先
				 WHERE M_仕入先.仕入先CD NOT IN
					(SELECT 企業CD FROM WM_ポータル投稿先 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
				 	    AND 投稿対象区分=3 AND 企業区分=2 AND 確定ﾌﾗｸﾞ=0)
SQL;
			if(!empty($data['txtKeyword3'])){
				$sqlTmp .= "AND (((M_仕入先.仕入先名称 LIKE '" .
					(is_array($data['txtKeyword3']) ? implode("' ) " . ($data['rdoAndOr3'] == 1 ? 'OR' : 'AND') . " (M_仕入先.仕入先名称 LIKE '", $data['txtKeyword3']) : $data['txtKeyword3'])
					. "') ) ";
				$sqlTmp .= "OR ((M_仕入先.仕入先ｶﾅ名称 LIKE '" .
					(is_array($data['txtKeyword3']) ? implode("' ) " . ($data['rdoAndOr3'] == 1 ? 'OR' : 'AND') . " (M_仕入先.仕入先ｶﾅ名称 LIKE '", $data['txtKeyword3']) : $data['txtKeyword3'])
					. "') ) ) ";
				}
			$sqls[] = $sqlTmp;
		}
		if($data['chkMaker']){
			$sqlTmp = <<< SQL
				SELECT M_メーカー.ASPITメーカーCD 企業CD,M_メーカー.メーカー名称 名称,6 企業区分,3 FLG FROM M_メーカー
				 WHERE M_メーカー.ASPITメーカーCD NOT IN
					(SELECT 企業CD FROM WM_ポータル投稿先 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
					    AND 投稿対象区分=3 AND 企業区分=6 AND 確定ﾌﾗｸﾞ=0)
SQL;
			if(!empty($data['txtKeyword3'])){
				$sqlTmp .= "AND (((M_メーカー.メーカー名称 LIKE '" .
					(is_array($data['txtKeyword3']) ? implode("' ) " . ($data['rdoAndOr3'] == 1 ? 'OR' : 'AND') . " (M_メーカー.メーカー名称  LIKE '", $data['txtKeyword3']) : $data['txtKeyword3'])
					. "') ) ";
				$sqlTmp .= "OR ((M_メーカー.メーカーカナ名称 LIKE '" .
					(is_array($data['txtKeyword3']) ? implode("' ) " . ($data['rdoAndOr3'] == 1 ? 'OR' : 'AND') . " (M_メーカー.メーカーカナ名称  LIKE '", $data['txtKeyword3']) : $data['txtKeyword3'])
					. "') ) ) ";
			}

			$sqls[] = $sqlTmp;
		}
		$sql .= implode(' UNION ', $sqls);
		$sql .= ') WK ';

		return $sql;
	}

	//企業選択　選択ボタン処理
	private function popMeisaiAsMailnInsDelWkKigyo($data, $strSql){
		//sessionからログオンユーザーIDを取得
		$aspitSession = $this->getAspitSession();
		$data['logonUserId'] = $aspitSession->logonUserId();

		// プリペアドステートメント連番用
		$i = $this->i;

		$this->conn->beginTransaction();
		switch ($data['hidPhase']){
			case 10:
				$sql = <<< SQL
				DELETE FROM WM_ポータル投稿先
				 WHERE SESSIONID = :hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
				   AND 確定ﾌﾗｸﾞ = 0 AND 投稿対象区分 = :hidToukoutaishou{$i}int
SQL;
				break;
			case 11:
				$sql = <<< SQL
				DELETE FROM WM_ポータル投稿先
				 WHERE SESSIONID = :hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
				   AND 確定ﾌﾗｸﾞ = 0
				   AND 企業区分 =  :hidTaishouKigyouKbn{$i}
				   AND 企業CD =  :hidTaishouKigyouCd{$i}
				   AND 投稿対象区分 = :hidToukoutaishou{$i}int
SQL;
				break;
			case 20:
				$sql = <<< SQL
				INSERT INTO WM_ポータル投稿先 (
					SESSIONID,作成日時,確定ﾌﾗｸﾞ,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID)
				SELECT :hidSessionId{$i},:hidCreateDate{$i},0, :hidToukoutaishou{$i}int
					,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID
				  FROM ( {$strSql} ) WK
SQL;
				break;
			case 21:
				$sql = <<< SQL
					INSERT INTO WM_ポータル投稿先 (
						SESSIONID,作成日時,確定ﾌﾗｸﾞ,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID) VALUES (
						:hidSessionId{$i},:hidCreateDate{$i},0, :hidToukoutaishou{$i}int
						,0,:hidTaishouKigyouKbn{$i},:hidTaishouKigyouCd{$i},0,0,:logonUserId{$i})
SQL;
				break;
		}
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
		$this->conn->commit();
	}

	//ユーザー選択投稿　設定ボタン
	private function popMeisaiAsMailnInsertWk($data){
		// プリペアドステートメント連番用
		$i = $this->i;

		$sql = <<< SQL
DELETE FROM WM_ポータル投稿先
 WHERE SESSIONID = :hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
 AND 確定ﾌﾗｸﾞ=1 AND 投稿対象区分 = :hidToukoutaishou{$i}int
SQL;

		$this->prepareAndBindValueArray($sql, $data)->executeSql();

		$sql = <<< SQL
INSERT INTO WM_ポータル投稿先 (
SESSIONID,作成日時,確定ﾌﾗｸﾞ,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID)
SELECT SESSIONID,作成日時,1,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID FROM WM_ポータル投稿先
WHERE SESSIONID = :hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
AND 確定ﾌﾗｸﾞ=0 AND 投稿対象区分 = :hidToukoutaishou{$i}int
SQL;

		return $this->prepareAndBindValueArray($sql, $data)->executeSql();


	}

	//利用者選択投稿　データ取得
	private function popMeisaiAsMailnGetWKDataRiyousha($data){
		// プリペアドステートメント連番用
		$i = $this->i;

		$sql = <<< SQL
			SELECT 利用区分 FROM WM_ポータル投稿先
			 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=2 AND 確定ﾌﾗｸﾞ=1
SQL;
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	private function popMeisaiAsMailnInsertWkRiyousha($data){

		//sessionからログオンユーザーIDを取得
		$aspitSession = $this->getAspitSession();
		$data['logonUserId'] = $aspitSession->logonUserId();

		// プリペアドステートメント連番用
		$i = $this->i;

		$sql = <<< SQL
			DELETE FROM WM_ポータル投稿先
			 WHERE SESSIONID = :hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
			   AND 投稿対象区分 = :hidToukoutaishou{$i}int
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();

		$riyouKbn = explode(',', $data['hidRiyouKbn']);

		foreach ($riyouKbn as $kbn){
			$sql = <<< SQL
				INSERT INTO WM_ポータル投稿先 (
					SESSIONID,作成日時,確定ﾌﾗｸﾞ,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID
				) VALUES (
					:hidSessionId{$i},
					:hidCreateDate{$i},1,
					:hidToukoutaishou{$i}int,
					:apstrRiyouKbn,
					0,0,0,0,:logonUserId{$i}
				)
SQL;
			//TODO hapstrriyoukubun
			$stmt = $this->prepareAndBindValueArray($sql, $data);
			$stmt->bindStrValue(':apstrRiyouKbn', $kbn);
			$stmt->executeSql();
		}
		return count($riyouKbn);
	}

	private function popMeisaiAsMailnGetWKDataUser($data){
		// プリペアドステートメント連番用
		$i = $this->i;

		$sql = <<< SQL
			SELECT ﾕｰｻﾞID,CASE WHEN isnull(ﾕｰｻﾞ名,'') = '' THEN isnull(企業名称,'') + ' ' + isnull(店舗名称,'') ELSE ﾕｰｻﾞ名 END ﾕｰｻﾞ名
					,企業名称,店舗名称,DATA,企業CD,店舗CD FROM (
				SELECT M_ﾕｰｻﾞ.ﾕｰｻﾞID,M_ﾕｰｻﾞ.ﾕｰｻﾞ名,M_ﾕｰｻﾞ.企業名称,M_ﾕｰｻﾞ.店舗名称
						,CASE WHEN WM_ポータル投稿先.ﾕｰｻﾞID IS NULL THEN 0 ELSE 1 END DATA,M_ﾕｰｻﾞ.企業CD,M_ﾕｰｻﾞ.店舗CD
				  FROM (SELECT * FROM WM_ポータル投稿先
				 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=5 AND 確定ﾌﾗｸﾞ=0) WM_ポータル投稿先
				  LEFT JOIN M_ﾕｰｻﾞ
				    ON M_ﾕｰｻﾞ.ﾕｰｻﾞID = WM_ﾎﾟｰﾀﾙ投稿先.ﾕｰｻﾞID
				   AND M_ﾕｰｻﾞ.企業CD = WM_ﾎﾟｰﾀﾙ投稿先.企業CD
				   AND M_ﾕｰｻﾞ.店舗CD = WM_ﾎﾟｰﾀﾙ投稿先.店舗CD
			) WK
			ORDER BY WK.企業名称,WK.店舗名称,WK.DATA,WK.ﾕｰｻﾞID
SQL;

		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();

	}

	private function popMeisaiAsMailnInsDelWkUser($data, $strSql){
		// プリペアドステートメント連番用
		$i = $this->i;

		$this->conn->beginTransaction();
		switch ($data['hidPhase']){
			case 10:
				$sql = <<< SQL
				DELETE FROM WM_ポータル投稿先
				 WHERE SESSIONID = :hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
				   AND 確定ﾌﾗｸﾞ = 0 AND 投稿対象区分 = :hidToukoutaishou{$i}int
SQL;
				break;
			case 11:
				$sql = <<< SQL
				DELETE FROM WM_ポータル投稿先
				 WHERE SESSIONID = :hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
				 AND 確定ﾌﾗｸﾞ = 0
				 AND ﾕｰｻﾞID = :hidTaishouUserId{$i}
				 AND 企業CD =  :hidTaishouKigyouCd{$i}
				 AND 店舗CD =  :hidTaishouTenpoCd{$i}
				 AND 投稿対象区分 =  :hidToukoutaishou{$i}int
SQL;
				break;
			case 20:
				$sql = <<< SQL
				INSERT INTO WM_ポータル投稿先 (
					SESSIONID,作成日時,確定ﾌﾗｸﾞ,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID)
				SELECT :hidSessionId{$i},:hidCreateDate{$i},0, :hidToukoutaishou{$i}int
					,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID
				  FROM ( {$strSql} ) WK
SQL;
				break;
			case 21:
				$sql = <<< SQL
				INSERT INTO WM_ポータル投稿先 (
				SESSIONID,作成日時,確定ﾌﾗｸﾞ,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID) VALUES (
				:hidSessionId{$i},:hidCreateDate{$i},0,:hidToukoutaishou{$i}int
				,0,:hidTaishouKigyouKbn{$i}, :hidTaishouKigyouCd{$i}
				,:hidTaishouTenpoCd{$i},0,:hidTaishouUserId{$i})
SQL;
		}
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
		$this->conn->commit();
	}

	private function popMeisaiAsMailnGetWKDataUser2($data, $strSql){
		$sql = $strSql . "ORDER BY WK.企業名称,WK.店舗名称,WK.DATA,WK.ﾕｰｻﾞID";
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	private function popMeisaiAsMailnGetWKDataUserSQL($data){
		// プリペアドステートメント連番用
		$i = $this->i;
		$whereSql = '';
		if(!empty($data['txtKeyword5'])){
			$where = [];
			$whereSql .= "WHERE (";

			if($data['chkKeyGaishoku']){
				$where[] =  "(M_ユーザ.企業名称 LIKE '"
					.implode(
						"' ) ".($data['rdoAndOr5']  == 1 ?  'OR' : 'AND') . " (M_ユーザ.企業名称 LIKE '"
						, $data['txtKeyword5']
						)."')";;
			}

			if($data['chkKeyTenpo']){
				$where[] =  "(M_ユーザ.店舗名称 LIKE '"
					.implode(
						"' ) ".($data['rdoAndOr5']  == 1 ? 'OR' : 'AND') . " (M_ユーザ.店舗名称 LIKE '"
						, $data['txtKeyword5']
						)."')";;
			}
			if($data['chkKeyUser']){
				$where[] =  "(M_ユーザ.ﾕｰｻﾞID LIKE '"
					.implode(
						"' ) ".($data['rdoAndOr5']  == 1 ? 'OR' : 'AND') . " (M_ユーザ.ﾕｰｻﾞID LIKE '"
						, $data['txtKeyword5']
						)."')";;
						$where[] =  "(M_ユーザ.ﾕｰｻﾞ名 LIKE '"
							.implode(
								"' ) ".($data['rdoAndOr5']  == 1 ? 'OR' : 'AND') . " (M_ユーザ.ﾕｰｻﾞ名 LIKE '"
								, $data['txtKeyword5']
								)."')";;
			}

			$whereSql .= implode(' OR ', $where);
			$whereSql .= ')';
		}

		$sql = "SELECT ﾕｰｻﾞID,ﾕｰｻﾞ名,企業名称,店舗名称,DATA,企業CD,店舗CD,利用区分,企業区分,ﾒﾆｭｰ番号 FROM (";
		$sqls =[];

		if($data['chkGaishokuHonbu']){
			$sqls[] = <<< SQL
						SELECT M_ﾕｰｻﾞ.ﾕｰｻﾞID,M_ﾕｰｻﾞ.ﾕｰｻﾞ名,M_ﾕｰｻﾞ.企業名称,M_ﾕｰｻﾞ.店舗名称
							,CASE WHEN WM_ポータル投稿先.ﾕｰｻﾞID IS NULL THEN 0 ELSE 1 END DATA,M_ﾕｰｻﾞ.企業CD,M_ﾕｰｻﾞ.店舗CD
							,0 利用区分,3 企業区分,0 ﾒﾆｭｰ番号
						  FROM (SELECT * FROM M_ﾕｰｻﾞ WHERE 利用者区分=3) M_ﾕｰｻﾞ
						  	LEFT JOIN (SELECT * FROM WM_ポータル投稿先
								WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=5 AND 確定ﾌﾗｸﾞ=0) WM_ポータル投稿先
							ON M_ﾕｰｻﾞ.ﾕｰｻﾞID = WM_ﾎﾟｰﾀﾙ投稿先.ﾕｰｻﾞID
							AND M_ﾕｰｻﾞ.企業CD = WM_ﾎﾟｰﾀﾙ投稿先.企業CD
							AND M_ﾕｰｻﾞ.店舗CD = WM_ﾎﾟｰﾀﾙ投稿先.店舗CD
						{$whereSql}
SQL;
		}

		if($data['chkGaishokuTenpo']){
			$sqls[] = <<< SQL
						SELECT M_ﾕｰｻﾞ.ﾕｰｻﾞID,M_ﾕｰｻﾞ.ﾕｰｻﾞ名,M_ﾕｰｻﾞ.企業名称,M_ﾕｰｻﾞ.店舗名称
							,CASE WHEN WM_ポータル投稿先.ﾕｰｻﾞID IS NULL THEN 0 ELSE 1 END DATA,M_ﾕｰｻﾞ.企業CD,M_ﾕｰｻﾞ.店舗CD
							,0 利用区分,4 企業区分,0 ﾒﾆｭｰ番号
							FROM (SELECT * FROM M_ﾕｰｻﾞ WHERE 利用者区分=4) M_ﾕｰｻﾞ
							LEFT JOIN (SELECT * FROM WM_ポータル投稿先
								WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=5 AND 確定ﾌﾗｸﾞ=0) WM_ポータル投稿先
							ON M_ﾕｰｻﾞ.ﾕｰｻﾞID = WM_ﾎﾟｰﾀﾙ投稿先.ﾕｰｻﾞID
							AND M_ﾕｰｻﾞ.企業CD = WM_ﾎﾟｰﾀﾙ投稿先.企業CD
							AND M_ﾕｰｻﾞ.店舗CD = WM_ﾎﾟｰﾀﾙ投稿先.店舗CD
						{$whereSql}
SQL;
		}

		if($data['chkTorihikisaki']){
			$sqls[] = <<< SQL
						SELECT M_ﾕｰｻﾞ.ﾕｰｻﾞID,M_ﾕｰｻﾞ.ﾕｰｻﾞ名,M_ﾕｰｻﾞ.企業名称,M_ﾕｰｻﾞ.店舗名称
							,CASE WHEN WM_ポータル投稿先.ﾕｰｻﾞID IS NULL THEN 0 ELSE 1 END DATA,M_ﾕｰｻﾞ.企業CD,M_ﾕｰｻﾞ.店舗CD
							,0 利用区分,2 企業区分,0 ﾒﾆｭｰ番号
							FROM (SELECT * FROM M_ﾕｰｻﾞ WHERE 利用者区分=2 AND 店舗CD=0) M_ﾕｰｻﾞ
							LEFT JOIN (SELECT * FROM WM_ポータル投稿先
								WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=5 AND 確定ﾌﾗｸﾞ=0) WM_ポータル投稿先
							ON M_ﾕｰｻﾞ.ﾕｰｻﾞID = WM_ﾎﾟｰﾀﾙ投稿先.ﾕｰｻﾞID
							AND M_ﾕｰｻﾞ.企業CD = WM_ﾎﾟｰﾀﾙ投稿先.企業CD
							AND M_ﾕｰｻﾞ.店舗CD = WM_ﾎﾟｰﾀﾙ投稿先.店舗CD
						{$whereSql}
SQL;
		}

		if($data['chkTorihikisakiEigyo']){
			$sqls[] = <<< SQL
						SELECT M_ﾕｰｻﾞ.ﾕｰｻﾞID,M_ﾕｰｻﾞ.ﾕｰｻﾞ名,M_ﾕｰｻﾞ.企業名称,M_ﾕｰｻﾞ.店舗名称
							,CASE WHEN WM_ポータル投稿先.ﾕｰｻﾞID IS NULL THEN 0 ELSE 1 END DATA,M_ﾕｰｻﾞ.企業CD,M_ﾕｰｻﾞ.店舗CD
							,0 利用区分,2 企業区分,0 ﾒﾆｭｰ番号
							FROM (SELECT * FROM M_ﾕｰｻﾞ WHERE 利用者区分=2 AND 店舗CD<>0) M_ﾕｰｻﾞ
							LEFT JOIN (SELECT * FROM WM_ポータル投稿先
								WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=5 AND 確定ﾌﾗｸﾞ=0) WM_ポータル投稿先
							ON M_ﾕｰｻﾞ.ﾕｰｻﾞID = WM_ﾎﾟｰﾀﾙ投稿先.ﾕｰｻﾞID
							AND M_ﾕｰｻﾞ.企業CD = WM_ﾎﾟｰﾀﾙ投稿先.企業CD
							AND M_ﾕｰｻﾞ.店舗CD = WM_ﾎﾟｰﾀﾙ投稿先.店舗CD
						{$whereSql}
SQL;
		}

		if($data['chkMaker']){
			$sqls[] = <<< SQL
						SELECT M_ﾕｰｻﾞ.ﾕｰｻﾞID,M_ﾕｰｻﾞ.ﾕｰｻﾞ名,M_ﾕｰｻﾞ.企業名称,M_ﾕｰｻﾞ.店舗名称
							,CASE WHEN WM_ポータル投稿先.ﾕｰｻﾞID IS NULL THEN 0 ELSE 1 END DATA,M_ﾕｰｻﾞ.企業CD,M_ﾕｰｻﾞ.店舗CD
							,0 利用区分,6 企業区分,0 ﾒﾆｭｰ番号
							FROM (SELECT * FROM M_ﾕｰｻﾞ WHERE 利用者区分=6) M_ﾕｰｻﾞ
							LEFT JOIN (SELECT * FROM WM_ポータル投稿先
								WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=5 AND 確定ﾌﾗｸﾞ=0) WM_ポータル投稿先
							ON M_ﾕｰｻﾞ.ﾕｰｻﾞID = WM_ﾎﾟｰﾀﾙ投稿先.ﾕｰｻﾞID
							AND M_ﾕｰｻﾞ.企業CD = WM_ﾎﾟｰﾀﾙ投稿先.企業CD
							AND M_ﾕｰｻﾞ.店舗CD = WM_ﾎﾟｰﾀﾙ投稿先.店舗CD
						{$whereSql}
SQL;
		}
		$sql .= implode(' UNION ', $sqls);


		$sql .= ") WK ";
		$sql .= "WHERE WK.DATA = 0 ";

		return $sql;
	}

	//ﾒﾆｭｰ選択投稿　データ取得
	private function popMeisaiAsMailnGetWKDataMenu($data){
		// プリペアドステートメント連番用
		$i = $this->i;

		//TODO SQL調査
		//ASPの記述で1行目が代入され無効になっていたため
		//バグor不要な処理化の調査
		$sql = <<< SQL
			SELECT FLG,CD,名称,DATA,isnull(ｺﾒﾝﾄ,''),0 企業区分  FROM (
				SELECT 0 FLG,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号 CD,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ名 名称,CASE WHEN WM_ポータル投稿先.ﾒﾆｭｰ番号 IS NULL THEN 0 ELSE 1 END DATA,ｺﾒﾝﾄ
				FROM (
					SELECT * FROM WM_ポータル投稿先
					 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i} AND 投稿対象区分=4 AND 確定ﾌﾗｸﾞ=0
				) WM_ポータル投稿先
				  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
				   ON WM_ポータル投稿先.ﾒﾆｭｰ番号=M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			) WK
			GROUP BY WK.FLG,WK.CD,WK.名称,WK.DATA,WK.ｺﾒﾝﾄ
			ORDER BY WK.FLG,WK.CD
SQL;
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	//ﾒﾆｭｰ選択投稿　データ取得
	private function popMeisaiAsMailnGetWKDataMenu2($data, $strSql){
		$strSql .= "ORDER BY WK.ﾒﾆｭｰ番号";

		return $this->prepareAndBindValueArray($strSql, $data)->selectArrayData();
	}

	//ﾒﾆｭｰ選択投稿　データ取得
	private function popMeisaiAsMailnGetWKDataMenuSQL($data) {
		// プリペアドステートメント連番用
		$i = $this->i;

		$xWheres = [];
		$xWhere = "";
		if($data["chkGaishokuHonbu"] == "1" ){
			$xWheres[] = " 企業本部使用ﾌﾗｸﾞ=1 ";
		}
		if($data["chkGaishokuTenpo"] == "1" ){
			$xWheres[] = " 企業店舗使用ﾌﾗｸﾞ=1 ";
		}
		if($data["chkTorihikisaki"] == "1" ){
			$xWheres[] = " 仕入先使用ﾌﾗｸﾞ=1 ";
		}
		if($data["chkMaker"] == "1" ){
			$xWheres[] = " ﾒｰｶｰ使用ﾌﾗｸﾞ=1 ";
		}

		if(!empty($xWheres)){
			$xWhere = ' WHERE '. implode(' OR ', $xWheres);
		}

		$sql = <<< SQL
			SELECT ﾒﾆｭｰ番号,名称,0 企業区分,0 企業CD,0 利用区分,0 店舗CD,'' ﾕｰｻﾞID,isnull(ｺﾒﾝﾄ,'') ｺﾒﾝﾄ FROM (
			SELECT ﾒﾆｭｰ番号,ﾒﾆｭｰ名 名称,ｺﾒﾝﾄ
			  FROM (SELECT ﾒﾆｭｰ番号,ﾒﾆｭｰ名,ｺﾒﾝﾄ FROM M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ {$xWhere})M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
			 WHERE M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号 NOT IN
				(SELECT ﾒﾆｭｰ番号 FROM WM_ポータル投稿先 WHERE SESSIONID=:hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
				    AND 投稿対象区分=4 AND 確定ﾌﾗｸﾞ=0)
SQL;
		if(!empty($data['txtKeyword4'])){
			$sql .= "AND ((M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ名 LIKE '"
				.implode(
					"' ) ".($data['rdoAndOr4']  == 1 ?  'OR' : 'AND') . " (M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ名 LIKE '"
					, $data['txtKeyword4']
					)."'))";;
		}

		$sql .= ") WK ";

		return $sql;
	}

	//WM_ポータル投稿先データ削除
	private function popMeisaiAsMailnInsDelWkMenu($data, $strSql){
		// プリペアドステートメント連番用
		$i = $this->i;

		$this->conn->beginTransaction();
		switch ($data['hidPhase']){
			case 10:
				$sql = <<< SQL
				DELETE FROM WM_ポータル投稿先
				 WHERE SESSIONID = :hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
				   AND 確定ﾌﾗｸﾞ = 0 AND 投稿対象区分 = :hidToukoutaishou{$i}int
SQL;
				break;
			case 11:
				$sql = <<< SQL
				DELETE FROM WM_ポータル投稿先
				 WHERE SESSIONID = :hidSessionId{$i} AND 作成日時 = :hidCreateDate{$i}
				   AND 確定ﾌﾗｸﾞ = 0
				   AND ﾒﾆｭｰ番号 =  :hidTaishouMenuId{$i}int
				   AND 投稿対象区分 =  :hidToukoutaishou{$i}int
SQL;
				break;
			case 20:
				$sql = <<< SQL
				INSERT INTO WM_ポータル投稿先 (
					SESSIONID,作成日時,確定ﾌﾗｸﾞ,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID)
				SELECT :hidSessionId{$i},:hidCreateDate{$i},0, :hidToukoutaishou{$i}int
					,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID
				  FROM ( {$strSql} ) WK
SQL;
				break;
			case 21:
				$sql = <<< SQL
				INSERT INTO WM_ポータル投稿先 (
					SESSIONID,作成日時,確定ﾌﾗｸﾞ,投稿対象区分,利用区分,企業区分,企業CD,店舗CD,ﾒﾆｭｰ番号,ﾕｰｻﾞID) VALUES (
					:hidSessionId{$i},:hidCreateDate{$i},0, :hidToukoutaishou{$i}int
					,0,0,0,0,:hidTaishouMenuId{$i} ,'')
SQL;
		}
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
		$this->conn->commit();
	}

	//投稿先選択　初期処理　各データ取得
	private function popMeisaiAsMailnGetPopMeisaiWorkInitData($data){
		switch ($data['hidToukoutaishou']){
			case 2:
				return $this->popMeisaiAsMailnGetWKDataRiyousha($data);
			case 3:
				return $this->popMeisaiAsMailnGetWKDataKigyo($data);
			case 4:
				return $this->popMeisaiAsMailnGetWKDataMenu($data);
			case 5:
				return $this->popMeisaiAsMailnGetWKDataUser($data);
		}
	}

	//投稿先選択設定ボタン処理
	private function popMeisaiAsMailnPopMeisaiInsartData($data){
		switch ($data['hidToukoutaishou']){
			case 2:
				return $this->popMeisaiAsMailnInsertWkRiyousha($data);
			case 3:
			case 4:
			case 5:
				return $this->popMeisaiAsMailnInsertWk($data);
		}
	}

	/**
	 * SPﾕｰｻﾞ区分取得処理
	 * @param array $data
	 * @throws AspitException
	 * @return String
	 */
	public function commonGetSPUserKubun($data): String {
		// プリペアドステートメント連番用
		$i = $this->i;

		$spKubun = '0';

		$aspitSession = $this->getAspitSession();

		$strSql = <<< SQL
SELECT SPﾕｰｻﾞ区分
FROM M_ユーザ
WHERE ﾕｰｻﾞID=:LogonID{$i}
  AND 企業CD=:ComCd{$i}
  AND 店舗CD=:BrcCd{$i}
SQL;
		$data['LogonID'] = $aspitSession->logonUserId();
		$data['ComCd'] = $aspitSession->logonComCode();
		$data['BrcCd'] = $aspitSession->logonBrcCode();
		try {
			$spKubun = $this->prepareAndBindValueArray($strSql, $data)->selectFirstData();
		}catch (AspitException $e){
			$this->logger->error('ImpController->index->commonGetSPUserKubun失敗：' . strval($e));
			throw $e;
		}
		return $spKubun;
	}
}
