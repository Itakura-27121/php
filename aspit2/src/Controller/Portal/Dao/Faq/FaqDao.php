<?php
namespace App\Controller\Portal\Dao\Faq;

use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Utility\Portal\CountUpIdx;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use Cake\Utility\Hash;
use App\Controller\Food\Xxx03test\SqlapitestController;
use Cake\Utility\Text;
use App\Common\Utility\AspitPath;

class FaqDao extends BaseAspitPortalDao
{
	/**
	 * 全てのFAQマスタを取得する。
	 * 管理者以外の場合、閲覧できるFAQマスタのみを取得する
	 * @return array
	 */
	public function commonGetAllFaqMaster(){
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$i = new CountUpIdx();

			$sql = <<< SQL
				select
				  FAQマスタ番号
				  , FAQマスタ名
				from
				  PO_FAQﾏｽﾀ
				where
				  	FAQマスタ番号 IN (
			            select
						  PO_FAQﾊﾟｯｹｰｼﾞ分類.FAQマスタ番号
						from
						  PO_FAQﾊﾟｯｹｰｼﾞ分類
						  LEFT join M_ｼｽﾃﾑ設定ﾓｼﾞｭｰﾙﾒﾆｭｰ関連
						    on M_ｼｽﾃﾑ設定ﾓｼﾞｭｰﾙﾒﾆｭｰ関連.ｼｽﾃﾑID = PO_FAQﾊﾟｯｹｰｼﾞ分類.パッケージ分類番号
						  LEFT join M_メニュー管理
						    on M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ｼｽﾃﾑ設定ﾓｼﾞｭｰﾙﾒﾆｭｰ関連.ﾒﾆｭｰ番号
						where
						  M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
						  AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
						group by
						  FAQマスタ番号
					)
				order by
				  表示順 ASC, FAQマスタ番号 ASC;
SQL;
			$userId = $this->getAspitSession()->logonUserId();
			$comCd = $this->getAspitSession()->logonComCode();
			return $this->prepareAndBindValueArray($sql, compact('userId', 'comCd'))->selectArrayData();
		}
		$sql = <<< SQL
			select
			  FAQマスタ番号
			  , FAQマスタ名
			  , 表示順
			from
			  PO_FAQﾏｽﾀ
			order by
			  表示順 ASC, FAQマスタ番号 ASC
SQL;
		return $this->prepare($sql)->selectArrayData();
	}

	/**
	 * 指定したコードのFAQマスタを取得する
	 * @param mixed $masterCd
	 * @return array
	 */
	public function commonGetFaqMaster($masterCd){
		$sql = <<< SQL
			select
			  PO_FAQﾏｽﾀ.FAQマスタ番号 AS faqMasterNo
			  , PO_FAQﾏｽﾀ.表示順 AS dispNo
			  , PO_FAQﾏｽﾀ.FAQマスタ名 AS faqMasterName
			  , PO_FAQﾊﾟｯｹｰｼﾞ分類.パッケージ分類番号 AS packageGroup
			from
			  [PO_FAQﾏｽﾀ]
			  left join [PO_FAQﾊﾟｯｹｰｼﾞ分類]
			    ON PO_FAQﾏｽﾀ.FAQマスタ番号 = PO_FAQﾊﾟｯｹｰｼﾞ分類.FAQマスタ番号
			where
			  PO_FAQﾏｽﾀ.FAQマスタ番号 = :masterCd
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('masterCd', $masterCd);
		$rows = $stmt->selectArrayData();

		$master = array_intersect_key(current($rows),array_flip(['faqMasterNo','dispNo', 'faqMasterName']));
		$master['packageGroup'] = Hash::filter(array_column($rows, 'packageGroup'));

		return $master;
	}

	/**
	 * 全てのパッケージ分類を取得する
	 * @return array
	 */
	public function commonGetPackages(){
		$sql = <<< SQL
			SELECT
			  [ｼｽﾃﾑID]
			  , [ｼｽﾃﾑ略称]
			FROM
			  MNT_ｼｽﾃﾑ設定
			ORDER BY
			  [表示順]
SQL;
		return $this->prepare($sql)->selectArrayData();
	}

	/**
	 * FAQマスタ.表示順の最大値+1を返す。
	 * @return array
	 */
	public function masterInputGetNextMasterDispNum(){
		$sql = <<< SQL
			select
			  isnull(max(表示順), 0) + 1 as dispNo
			from
			  [PO_FAQﾏｽﾀ];
SQL;
		return $this->prepare($sql)->selectFirstRow();
	}

	/**
	 * FAQマスタの最新番号を返す
	 * @return string [最新の投稿番号]
	 */
	private function masterConfirmGetMasterToukouNo() : string{
		$toukouNo = "";
		$sql = <<< SQL
			SELECT 最新番号
			  FROM M_投稿用採番
			 WHERE ｺﾝﾃﾝﾂID = 'QMT'
SQL;
		try{
			$toukouNo = $this->prepare($sql)->selectFirstData();
		}catch(\App\Common\Exception\AspitNoRecordException $e){
			$sql = <<< SQL
				INSERT INTO M_投稿用採番
				     ( ｺﾝﾃﾝﾂID
				     , ｺﾝﾃﾝﾂ名称
				     , 最新番号
				     , 更新日付
				) VALUES (
				       'QMT'
				     , 'FAQマスタ'
				     , '00000001'
				     , :date
				)
SQL;
			$stmt = $this->prepare($sql);
			$stmt->bindStrValue('date', date('Y/m/d H:i:s'));
			$stmt->executeSql();
			return 'QMT00000001';
		}
		$sql = <<< SQL
			UPDATE M_投稿用採番
			   SET 最新番号 = :bango
			     , 更新日付 = :date
			 WHERE ｺﾝﾃﾝﾂID = 'QMT'
SQL;
		//取得データから投稿番号を設定
		$toukouCode = "QMT" . substr("00000000" . ($toukouNo + 1), -8);

		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('bango', substr($toukouCode, -8));
		$stmt->bindStrValue('date', date('Y/m/d H:i:s'));
		$stmt->executeSql();
		return $toukouCode;
	}

	/**
	 * FAQマスタを登録する
	 * @param array $data リクエストデータ
	 */
	private function masterConfirmInsertFaqMaster($data){
		$i = new CountUpIdx();

		$sql = <<< SQL
			INSERT
			INTO PO_FAQﾏｽﾀ(FAQマスタ番号, 表示順, FAQマスタ名, ﾕｰｻﾞID )
			values (
			  :faqMasterNo{$i}
			  , :dispNo{$i}
			  , :faqMasterName{$i}
			  , :userId{$i}
			);
SQL;
		$faqMasterNo = $this->masterConfirmGetMasterToukouNo();
		$userId = $this->getAspitSession()->logonUserId();

		$this->prepareAndBindValueArray($sql, $data + compact('faqMasterNo', 'userId'))->executeSql();

		$this->masterConfirmInsertPackage($faqMasterNo, $data['packageGroup'] ?? []);
	}

	/**
	 * FAQマスタを更新する
	 * @param array $data リクエストデータ
	 */
	private function masterConfirmUpdateFaqMaster($data){
		$i = new CountUpIdx();

		$sql = <<< SQL
			update PO_FAQﾏｽﾀ
			set
			  表示順 = :dispNo{$i}
			  , FAQマスタ名 = :faqMasterName{$i}
			  , ﾕｰｻﾞID = :userId{$i}
			  , 更新日付 = :nowDate{$i}
			where
			  FAQマスタ番号 = :faqMasterNo{$i} ;
SQL;
		$userId = $this->getAspitSession()->logonUserId();
		$nowDate = date('Y/m/d H:i:s');

		$this->prepareAndBindValueArray($sql, $data + compact('userId', 'nowDate'))->executeSql();
		$this->masterConfirmDeletePakage($data['faqMasterNo']);
		$this->masterConfirmInsertPackage($data['faqMasterNo'], $data['packageGroup'] ?? []);
	}

	/**
	 * パッケージとFAQマスタの接続テーブルを追加する
	 * @param string $bango
	 * @param array $packages
	 */
	private function masterConfirmInsertPackage($bango, $packages){
		$i = new CountUpIdx();

		if(empty($packages)){
			return;
		}

		$valueArray = [];
		$bindArray = [];
		foreach ($packages as $key => $pack){
			$bindKey =
			$valueArray[] = " ( :bango{$i} ,:pack{$key}id{$i} ,:userId{$i}	)";
			$bindArray["pack{$key}id"] = $pack;
		}
		$values = implode(',', $valueArray);
		$userId = $this->getAspitSession()->logonUserId();

		$sql = <<< SQL
			INSERT
			INTO PO_FAQﾊﾟｯｹｰｼﾞ分類(FAQマスタ番号, パッケージ分類番号, ﾕｰｻﾞID )
			values {$values}
SQL;
		$this->prepareAndBindValueArray($sql, $bindArray + compact('bango', 'userId') )->executeSql();
	}
	/**
	 * 指定したFAQマスタに紐づくパッケージ分類を削除する
	 * @param string $bango
	 */
	private function masterConfirmDeletePakage($bango){
		$i = new CountUpIdx();

		$sql = <<< SQL
			delete
			from
			  PO_FAQﾊﾟｯｹｰｼﾞ分類
			where
			  FAQマスタ番号 = :bango{$i}
SQL;
		$this->prepareAndBindValueArray($sql, compact('bango'))->executeSql();
	}

	/**
	 * 指定したFAQマスタを削除する
	 *
	 * @param string $bango
	 * @return string
	 */
	public function masterConfirmDeleteFaqMaster($bango){
		$i = new CountUpIdx();

		$sql = <<< SQL
			delete
			from
			  PO_FAQﾏｽﾀ
			where
			  FAQマスタ番号 = :bango{$i}
SQL;
		$this->prepareAndBindValueArray($sql, compact('bango'))->executeSql();
		$this->masterConfirmDeletePakage($bango);
		return CODE_DELETE_SUCCESSFUL;
	}

	/**
	 * FAQマスタを保存する
	 * 主キーが設定されていれば更新、なければ新規作成(cakephpのsave相当)
	 *
	 * @param array $data
	 * @return string
	 */
	public function masterConfirmSaveFaqMaster($data){
		if(empty($data['faqMasterNo'])){
			$this->masterConfirmInsertFaqMaster($data);
			return CODE_INSERT_SUCCESSFUL;
		}else{
			$this->masterConfirmUpdateFaqMaster($data);
			return CODE_UPDATE_SUCCESSFUL;
		}
	}

	/**
	 * サジェストに表示するFAQタイトルを取得する
	 * @param array $data
	 * @return array
	 */
	public function indexGetFaqSearchSuggest($data){
		$i = new CountUpIdx();

		$sql = <<< SQL
			select
			  タイトル
			from
			  (
			    select DISTINCT
			      PO_FAQ投稿.FAQ番号
			      , タイトル
				  , 未公開
			    from
			      PO_FAQ投稿
			      INNER JOIN PO_FAQ投稿_FAQﾏｽﾀ
			        ON PO_FAQ投稿.FAQ番号 = PO_FAQ投稿_FAQﾏｽﾀ.FAQ番号
SQL;
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$sql .= <<< SQL
		    where
		      PO_FAQ投稿_FAQﾏｽﾀ.FAQ番号 IN (
		        select
				  PO_FAQ投稿_FAQﾏｽﾀ.FAQ番号
		        from
		          PO_FAQ投稿_FAQﾏｽﾀ
		        where
		          FAQマスタ番号 IN (
			           select
						  PO_FAQﾊﾟｯｹｰｼﾞ分類.FAQマスタ番号
						from
						  PO_FAQﾊﾟｯｹｰｼﾞ分類
						  inner join M_ｼｽﾃﾑ設定ﾓｼﾞｭｰﾙﾒﾆｭｰ関連
						    on M_ｼｽﾃﾑ設定ﾓｼﾞｭｰﾙﾒﾆｭｰ関連.ｼｽﾃﾑID = PO_FAQﾊﾟｯｹｰｼﾞ分類.パッケージ分類番号
						  inner join M_メニュー管理
						    on M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ｼｽﾃﾑ設定ﾓｼﾞｭｰﾙﾒﾆｭｰ関連.ﾒﾆｭｰ番号
						where
						  M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
						  AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
					)
		      )
SQL;
		}
		$sql .= <<< SQL
			  )  AS PO_FAQ投稿
SQL;
		$whereSqls = [];
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$whereSqls[] = <<< SQL
 			   未公開 = 0
SQL;
		}

		if(!empty($data['selCategory'])){
			$whereSqls[] = <<< SQL
 			   FAQ番号 IN ( select FAQ番号 from PO_FAQ投稿_FAQﾏｽﾀ where FAQマスタ番号 = :selCategory{$i} )
SQL;
		}

		if($whereSqls){
			$sql .= ' where '.implode(' AND ', $whereSqls);
		}

		$sql .= <<< SQL
			 order by FAQ番号
SQL;
		$userId = $this->getAspitSession()->logonUserId();
		$comCd = $this->getAspitSession()->logonComCode();
		return $this->prepareAndBindValueArray($sql, $data + compact('userId', 'comCd'))->selectFirstCol();
	}

	/**
	 * FAQを検索する
	 * @param array $data
	 * @return array
	 */
	public function indexSerchFaqList($data){
		$i = new CountUpIdx();

		$sql = <<< SQL
			select
			  FAQ番号
			  , タイトル
			from
			  (
			    select
			      PO_FAQ投稿.FAQ番号
			      , max(CONVERT(NVARCHAR(Max), タイトル)) as タイトル
				  , max(CONVERT(NVARCHAR(Max), 内容)) as 内容
				  , max(CONVERT(NVARCHAR(Max), 未公開))as 未公開
				  , max(表示順)as 表示順
				  , max(CONVERT(NVARCHAR(Max), FAQコード))as FAQコード
				  , max(CONVERT(NVARCHAR(Max), 検索キーワード)) as 検索キーワード
			    from
			      PO_FAQ投稿
			      inner join PO_FAQ投稿_FAQﾏｽﾀ
			        ON PO_FAQ投稿.FAQ番号 = PO_FAQ投稿_FAQﾏｽﾀ.FAQ番号

SQL;
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$sql .= <<< SQL
			      inner join PO_FAQﾊﾟｯｹｰｼﾞ分類 
				on PO_FAQ投稿_FAQﾏｽﾀ.FAQマスタ番号 = PO_FAQﾊﾟｯｹｰｼﾞ分類.FAQマスタ番号 
			      inner join M_ｼｽﾃﾑ設定ﾓｼﾞｭｰﾙﾒﾆｭｰ関連 
				on M_ｼｽﾃﾑ設定ﾓｼﾞｭｰﾙﾒﾆｭｰ関連.ｼｽﾃﾑID = PO_FAQﾊﾟｯｹｰｼﾞ分類.パッケージ分類番号 
			      inner join M_メニュー管理 
				on M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ｼｽﾃﾑ設定ﾓｼﾞｭｰﾙﾒﾆｭｰ関連.ﾒﾆｭｰ番号 
			where
				M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
				AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i} 

SQL;
		}
		$sql .= <<< SQL
			group by
			PO_FAQ投稿.FAQ番号
			  )  AS PO_FAQ投稿
			
SQL;
		$whereArray = [];
		
		if(!empty(trim($data['txtKeyword']))){
			// キーワードのエスケープ処理
			$data['txtKeyword'] = mb_convert_kana($data['txtKeyword'], 's');
			$data['txtKeyword'] = preg_split('/ +/', $data['txtKeyword'], -1, PREG_SPLIT_NO_EMPTY) ?? [];
			array_walk($data['txtKeyword'], function(&$val){ $val = $this->formatToFuzzySearch($val); });

			$paramSql = [];
			foreach ($data['txtKeyword'] as $num => $keyword){
				$data['keyword'.$num.'faq'] = $keyword;
				$paramSql[] = <<< SQL
				( (タイトル like :keyword{$num}faq{$i} ESCAPE '?') or (検索キーワード like :keyword{$num}faq{$i} ESCAPE '?')
					or (内容 like :keyword{$num}faq{$i}  ESCAPE '?') or (FAQコード like :keyword{$num}faq{$i} ESCAPE '?') )
SQL;
			}

			$whereArray[] = '('.implode($data['rdoAndOr'] == 0 ?' AND ' : ' OR ', $paramSql).')';
		}
		if(!empty($data['selCategory'])){
			$whereArray[] = " PO_FAQ投稿.FAQ番号 in ( select FAQ番号 from PO_FAQ投稿_FAQﾏｽﾀ where FAQマスタ番号 = :selCategory{$i} )";
		}

		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$whereArray[] = ' 未公開 = 0';
		}

		if($data['chkSearchAgain']) {
			foreach ($data['ref'] as $refNum => &$refineData){
				if(!empty($refineData['txtKeyword'])){
					// キーワードのエスケープ処理
					$refineData['txtKeyword'] = mb_convert_kana($refineData['txtKeyword'], 's');
					$refineData['txtKeyword'] = preg_split('/ +/', $refineData['txtKeyword'], -1, PREG_SPLIT_NO_EMPTY) ?? [];
					array_walk($refineData['txtKeyword'], function(&$val){ $val = $this->formatToFuzzySearch($val); });

					$paramSql = [];
					foreach ($refineData['txtKeyword'] as $num => $keyword){
						$refineData['keyword'.$num.'faq'] = $keyword;
						$paramSql[] = <<< SQL
					( (タイトル like :ref{$refNum}keyword{$num}faq{$i} ESCAPE '?') or (検索キーワード like :ref{$refNum}keyword{$num}faq{$i} ESCAPE '?')
						or (内容 like :ref{$refNum}keyword{$num}faq{$i}  ESCAPE '?') or (FAQコード like :ref{$refNum}keyword{$num}faq{$i} ESCAPE '?') )
SQL;
					}

					$whereArray[] = '('.implode($refineData['rdoAndOr'] == 0 ?' AND ' : ' OR ', $paramSql).')';
				}
				if(!empty(trim($refineData['selCategory']))){
					$whereArray[] = " PO_FAQ投稿.FAQ番号 in ( select FAQ番号 from PO_FAQ投稿_FAQﾏｽﾀ where FAQマスタ番号 = :ref{$refNum}selCategory{$i} )";
					$refineData["ref{$refNum}selCategory"] = $refineData['selCategory']; 
				}
			}
		}
		
		if(!empty($whereArray)){
			$sql .= ' where ' . implode(' AND ', $whereArray);
		}
		
		$sql .= <<< SQL
			order by PO_FAQ投稿.表示順 ASC
SQL;

		$userId = $this->getAspitSession()->logonUserId();
		$comCd = $this->getAspitSession()->logonComCode();
		return $this->prepareAndBindValueArray($sql, Hash::flatten($data, '') + compact('userId', 'comCd'))->selectArrayData();

	}

	/**
	 * 検索履歴をURLクエリ形式で保存する
	 * @param array $data
	 * @return number
	 */
	public function indexInsertSearchHistory($data){
		$i = new CountUpIdx();

		$sql = <<< SQL
			INSERT
			INTO PO_FAQ検索履歴(
			  SESSIONID
			  , 作成日時
			  , 企業CD
			  , 店舗CD
			  , ﾕｰｻﾞID
			  , 企業名称
			  , 店舗名称
			  , 利用者区分
			  , 検索条件
			)
			SELECT 
			  :sessionId{$i}
			  , :nowDate{$i}
			  , :comCd{$i}
			  , :brcCd{$i}
			  , :userId{$i}
			  , :comName{$i}
			  , :brcName{$i}
			  , :userType{$i}
			  , :searchData{$i}
			WHERE NOT EXISTS ( 
				SELECT TOP (1) SESSIONID
				  FROM PO_FAQ検索履歴
				 WHERE SESSIONID = :sessionId{$i}
				   AND 作成日時 = :nowDate{$i}
			)
SQL;
		$session =  $this->getAspitSession();
		
		$bindData['sessionId'] =$this->getAspitID();
		$bindData['nowDate'] =date('Y/m/d H:i:s');
		$bindData['comCd'] =$session->logonComCode();
		$bindData['brcCd'] =$session->logonBrcCode();
		$bindData['userId'] =$session->logonUserId();
		$bindData['comName'] =$session->logonComName();
		$bindData['brcName'] =$session->logonBrcName();
		$bindData['userType'] =$session->logonUserType();
		$bindData['searchData'] =http_build_query($data);
		return $this->prepareAndBindValueArray($sql, $bindData)->executeSql();
	}

	/**
	 * FAQを1件取得する
	 * @param string $hidToukouNo
	 * @return mixed
	 */
	public function meisaiGetFaq($hidToukouNo){
		$sql = <<< SQL
			select
			  PO_FAQ投稿.FAQ番号
			  , PO_FAQ投稿.タイトル
			  , PO_FAQ投稿.内容
			  , PO_FAQ投稿.FAQコード
			  , PO_FAQ投稿.検索キーワード
			  , PO_FAQ投稿.表示順
			  , PO_FAQ投稿.未公開
			  , PO_FAQ投稿.更新日付
			  , PO_FAQﾏｽﾀ.FAQマスタ名
			from
			  PO_FAQ投稿
			  left join PO_FAQ投稿_FAQﾏｽﾀ
			    ON PO_FAQ投稿.FAQ番号 = PO_FAQ投稿_FAQﾏｽﾀ.FAQ番号
			  left join PO_FAQﾏｽﾀ
				ON PO_FAQﾏｽﾀ.FAQマスタ番号 = PO_FAQ投稿_FAQﾏｽﾀ.FAQマスタ番号
			where
			  PO_FAQ投稿.FAQ番号 = :hidToukouNo
SQL;

		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('hidToukouNo', $hidToukouNo);
		$rows = $stmt->selectArrayData();
		$row = $rows[0];
		$row['FAQマスタ名'] = array_column($rows, 'FAQマスタ名');
		return $row;
	}

	/**
	 * FAQ集計を登録する
	 * @param array $data
	 */
	private function meisaiInsertAggregate($data){
		$i = new CountUpIdx();
		$sql = <<< SQL
			insert
			into PO_FAQ集計(
			  FAQ番号
			  , ユーザID
			  , アクセス日時
			  , 企業CD
			  , 店舗CD
			  , 端末情報
SQL;
		if($data['hidPhase'] == 3){
			$sql .= " , コメント文";
			$sql .= " , コメント時間";
		}
		// コメント文が投稿された場合
		else if($data['hidPhase'] != 0){
			$sql .= " , 役に立ったか";
			$sql .= " , 役に立った時間";
		}
  		$sql .= <<< SQL
			)
			values (
			  :hidToukouNo{$i}
			  , :userId{$i}
			  , :hidSysDate{$i}
			  , :comCd{$i}
			  , :brcCd{$i}
			  , :userAgent{$i}
SQL;
  		if($data['hidPhase'] == 3){
  			$sql .= "  , :txtComment{$i} ";
  			$sql .= "  , :nowDateTime{$i} ";
		}
		// コメント文が投稿された場合
		else if($data['hidPhase'] != 0){
			$sql .= "  , :hidPhase{$i} ";
  			$sql .= "  , :nowDateTime{$i} ";
		}

		$sql .= <<< SQL
);
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}


	/**
	 * FAQ集計を更新する
	 * @param array $data
	 */
	private function meisaiUpdateAggregate($data){
		$i = new CountUpIdx();
		$sql = <<< SQL
			update PO_FAQ集計
			set
SQL;
		if($data['hidPhase'] == 3){
			$sql .= "  PO_FAQ集計.コメント文 = :txtComment{$i} ";
			$sql .= "  ,PO_FAQ集計.コメント時間 = :nowDateTime{$i} ";
		}
		// コメント文が投稿された場合
		else if($data['hidPhase'] != 0){
			$sql .= "  PO_FAQ集計.役に立ったか = :hidPhase{$i} ";
			$sql .= "  ,PO_FAQ集計.役に立った時間 = :nowDateTime{$i} ";
		}

		$sql .= <<< SQL
			where
			  PO_FAQ集計.FAQ番号 = :hidToukouNo{$i}
			  and PO_FAQ集計.ﾕｰｻﾞID = :userId{$i}
			  and PO_FAQ集計.アクセス日時 = :hidSysDate{$i}
SQL;
		$this->prepareAndBindValueArray($sql, $data)->executeSql();
	}

	/**
	 * FAQ集計が存在するかを返す
	 * @param array $data
	 * @return boolean
	 */
	private function meisaiExistAggregate($data){
		$i = new CountUpIdx();
		$sql = <<< SQL
			select
			  TOP(1) *
			from
			  PO_FAQ集計
			where PO_FAQ集計.FAQ番号 = :hidToukouNo{$i}
			  and PO_FAQ集計.ﾕｰｻﾞID = :userId{$i}
			  and PO_FAQ集計.アクセス日時 = :hidSysDate{$i}
SQL;
		return $this->prepareAndBindValueArray($sql, $data)->selectExistData();
	}

	/**
	 * FAQ集計を保存する
	 * FAQが存在する場合更新、存在しない場合登録
	 *
	 * @param array $data
	 * @param string $userAgent
	 */
	public function meisaiSaveAggregate($data, $userAgent = ""){
		$session = $this->getAspitSession();
		$data = [
				'comCd' => $session->logonComCode(),
				'brcCd' => $session->logonBrcCode(),
				'userId' => $session->logonUserId(),
				'userAgent' => $userAgent,
				'nowDateTime' => date('Y/m/d H:i:s'),
		] + $data;
		if(!$this->meisaiExistAggregate($data)){
			$this->meisaiInsertAggregate($data);
		}else if($data['hidPhase'] != 0){
			$this->meisaiUpdateAggregate($data);
		}
	}

	/**
	 * FAQ投稿情報の取得
	 * @param array $data
	 * @return array [FAQ投稿情報の２次元配列]
	 */
	public function commonGetFaqData($data) {
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT
			    [PO_FAQ投稿].[FAQ番号]
			  , [PO_FAQ投稿].[タイトル]
			  , [PO_FAQ投稿].[内容]
			  , [PO_FAQ投稿].[FAQコード]
			  , [PO_FAQ投稿].[検索キーワード]
			  , [PO_FAQ投稿].[表示順]
			  , [PO_FAQ投稿].[未公開]
			  , [PO_FAQ投稿_FAQﾏｽﾀ].[FAQマスタ番号]
			FROM
			  [PO_FAQ投稿]
			  LEFT JOIN [PO_FAQ投稿_FAQﾏｽﾀ]
			    ON [PO_FAQ投稿].[FAQ番号] = [PO_FAQ投稿_FAQﾏｽﾀ].[FAQ番号]
			WHERE
			  [PO_FAQ投稿].[FAQ番号] = :hidToukouNo{$i}str
SQL;
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}


	/**
	 * FAQ投稿_FAQﾏｽﾀの取得
	 * @param array $data
	 * @return array [FAQ投稿情報の２次元配列]
	 */
	public function commonGetFaqToukouFaqMasterData($data) {
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT
			  [PO_FAQ投稿_FAQﾏｽﾀ].[FAQマスタ番号]
			FROM
			  [PO_FAQ投稿_FAQﾏｽﾀ]
			WHERE
			  [PO_FAQ投稿_FAQﾏｽﾀ].[FAQ番号] = :hidToukouNo{$i}str
SQL;
		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	/**
	 * FAQマスターの取得
	 * @return array [FAQマスター]
	 */
	public function toukouGetFaqMaster() {

		$sql = <<< SQL
			SELECT
			    [FAQマスタ番号]
			  , [FAQマスタ名]
			FROM
			  [PO_FAQﾏｽﾀ]
			ORDER BY
			  [表示順] ASC, [FAQマスタ名] ASC;
SQL;
		return $this->prepare($sql)->selectArrayData();
	}

	/**
	 * FAQ投稿情報を作成する
	 * @param array $data
	 * 
	 * @return string 投稿番号 
	 */
	public function kakuninInsert($data) : string {
		$i = new CountUpIdx();

		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$data['userId'] = $aspitSession->logonUserId();

		$this->conn->beginTransaction();

		try {
			$sql = <<< SQL
			SELECT
			  RIGHT ('00000000' + CONVERT(VARCHAR, [最新番号] + 1), 8) as newNo
			FROM
			  [M_投稿用採番] WITH (ROWLOCK)
			WHERE
			  [ｺﾝﾃﾝﾂID] = 'QTK'
SQL;
			$arr = $this->prepareAndBindValueArray($sql, $data)->selectArrayData();

			$data['hidToukouNo'] = $arr[0]['newNo'];

			$sql = <<< SQL
			UPDATE [M_投稿用採番]
			SET
			    [最新番号] = :hidToukouNo{$i}str
			  , [更新日付] = FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss')
			WHERE
			  [ｺﾝﾃﾝﾂID] = 'QTK'
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$data['hidToukouNo'] = 'QTK'.$data['hidToukouNo'];
			$sql = <<< SQL
				INSERT
				INTO [PO_FAQ投稿] (
				    [FAQ番号]
				  , [タイトル]
				  , [内容]
				  , [ﾕｰｻﾞID]
				  , [未公開]
				  , [FAQコード]
				  , [検索キーワード]
				  , [表示順]
				  , [更新日付]
				)
				VALUES (
				    :hidToukouNo{$i}str
				  , :hidtxtTitle{$i}str
				  , :hidComment{$i}str
				  , :userId{$i}str
				  , :hiddispFlg{$i}str
				  , :hidfaqCode{$i}str
				  , :hidtxtKeyword{$i}str
				  , :hiddispNo{$i}int
				  , FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss')
				);
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
				INSERT
				INTO [PO_FAQ投稿_FAQﾏｽﾀ]
				(FAQ番号, FAQマスタ番号, 更新日付)
				values (
				    :hidToukouNo{$i}str
				  , :hidCategory{$i}str
				  , FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss')
				);
SQL;
			$target = $data['hidCategory'];
			foreach ($target as $category) {
				$data['hidCategory'] = $category;
				$this->prepareAndBindValueArray($sql, $data)->executeSql();
			}
			
			$this->commonCommitFile($data['hidUuid'], $data['hidToukouNo']);

			$this->conn->commit();

			return $data['hidToukouNo'];
		}catch (AspitException $e){
			$this->conn->rollBack();
			throw $e;
		}
	}

	/**
	 * FAQ投稿情報を更新する
	 * @param array $data
	 */
	public function kakuninUpdate($data) {
		$i = new CountUpIdx();

		$aspitSession = $this->info->getAspitSession();	// セッションオブジェクト取得
		$data['userId'] = $aspitSession->logonUserId();
		//$data['hiddispFlg'] = '0';

		$this->conn->beginTransaction();

		try {
			$sql = <<< SQL
				UPDATE [PO_FAQ投稿]
				SET
				    [タイトル]       = :hidtxtTitle{$i}str
				  , [内容]           = :hidComment{$i}str
				  , [ﾕｰｻﾞID]         = :userId{$i}str
				  , [未公開]         = :hiddispFlg{$i}str
				  , [FAQコード]      = :hidfaqCode{$i}str
				  , [検索キーワード] = :hidtxtKeyword{$i}str
				  , [表示順]         = :hiddispNo{$i}int
				  , [更新日付]       = FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss')
				WHERE
				  [PO_FAQ投稿].[FAQ番号] = :hidToukouNo{$i}str
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
				DELETE FROM [PO_FAQ投稿_FAQﾏｽﾀ]
				WHERE
				  [FAQ番号] = :hidToukouNo{$i}str
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
				INSERT
				INTO [PO_FAQ投稿_FAQﾏｽﾀ]
				(FAQ番号, FAQマスタ番号, 更新日付)
				values (
				    :hidToukouNo{$i}str
				  , :hidCategory{$i}str
				  , FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss')
				);
SQL;
			$target = $data['hidCategory'];
			foreach ($target as $category) {
				$data['hidCategory'] = $category;
				$this->prepareAndBindValueArray($sql, $data)->executeSql();
			}
			$this->commonCommitFile($data['hidUuid'], $data['hidToukouNo']);
			
			$this->conn->commit();

			return;
		}catch (AspitException $e){
			$this->conn->rollBack();
			throw $e;
		}
	}

	/**
	 * FAQ投稿情報を削除する
	 * @param array $data
	 */
	public function kakuninDelete($data) {
		$i = new CountUpIdx();

		$this->conn->beginTransaction();

		try {
			$sql = <<< SQL
				DELETE
				FROM
				  [PO_FAQ投稿_FAQﾏｽﾀ]
				WHERE
				  [FAQ番号] = :hidToukouNo{$i}str
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
				DELETE
				FROM
				  [PO_FAQ投稿]
				WHERE
				  [FAQ番号] = :hidToukouNo{$i}str
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
				SELECT
				  [ﾌｧｲﾙ名] 
				FROM
				  [PO_FAQﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ] 
				WHERE
				  [FAQ番号] = :hidToukouNo{$i}str
SQL;
			$files = $this->prepareAndBindValueArray($sql, $data)->selectFirstCol();
			
			$sql = <<< SQL
				DELETE
				FROM
				  [PO_FAQﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ]
				WHERE
				  [FAQ番号] = :hidToukouNo{$i}str
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();
			
			$this->conn->commit();

			return true;

		}catch (AspitException $e){
			$this->conn->rollBack();
			throw $e;
		}
		
		foreach ($files as $filePath){
			unlink(AspitPath::getPathOfFileServerUpload().$filePath);
		}
	}
	
	
	public function fileUploadInsertData($data){
		$root = AspitPath::getPathOfFileServerUpload();
		
		$subDir = DS.'portal'.DS.'faq'.DS;
		if(!file_exists($root.$subDir)){
			mkdir($root.$subDir, 777, true);
		}
		$farr = explode('.', $data['image']['name']);
		$fileName = $subDir.Text::uuid().'.'.end($farr);
		
		move_uploaded_file($data['image']['tmp_name'], $root.$fileName);
			
		
		$sql = <<< SQL
			INSERT 
			  INTO PO_FAQﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ(uuid, ﾌｧｲﾙ名, ﾕｰｻﾞID) 
			values (:uuid, :file, :userId)
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('uuid', $data['hidUuid']);
		$stmt->bindStrValue('file', $fileName);
		$stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
		$stmt->executeSql();
		
		return $this->conn->lastInsertId();
	}
	
	public function imageGetData($id){
		$sql = <<< SQL
			SELECT
			  [ﾌｧｲﾙ名] 
			FROM
			  [PO_FAQﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ] 
			WHERE
			  [id] = :id
SQL;
		if($this->getAspitSession()->logonUserType() != UserType::ASPIT){
			$sql .= ' AND [uuid] IS NULL';
		}
		
		$stmt = $this->prepare($sql);
		$stmt->bindIntValue('id', $id);
		
		return $stmt->selectFirstData();
	}
	
	
	private function commonCommitFile($uuid, $toukouCd){
		$sql = <<< SQL
			UPDATE [dbo].[PO_FAQﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ] 
			SET
			  [uuid] = Null
			  , [FAQ番号] = :faqCode
			WHERE
			  [uuid] = :uuid
SQL;
		
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('uuid', $uuid);
		$stmt->bindStrValue('faqCode', $toukouCd);
		$stmt->executeSql();
	}
	
	
}