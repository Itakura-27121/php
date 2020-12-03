<?php
namespace App\Controller\Portal\Dao;

use App\Common\Dao\AspitStatement;
use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\Portal\CountUpIdx;
use App\Common\Enum\UserType;
use App\Common\Utility\DeviceTrait;
use App\Common\Enum\Device;
use Cake\Utility\Hash;

class HeaderDao extends BaseAspitPortalDao
{	
	use DeviceTrait;
	
	private $data;

	public function __construct($info){
		parent::__construct($info);
		
		$session = $this->getAspitSession();
		$this->data = [
				'userId' => $session->logonUserId(),
				'comCd' => $session->logonComCode(),
				'brcCd' => $session->logonBrcCode(),
				'userType' => $session->logonUserType(),
				'aspitId' =>  $session->aspitId(),
				
				'nowDate' => date('Y/m/d')
		];
	}
	
	public function afGetPortalSetting():array{
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT 企業ロゴファイル名
			      ,企業ロゴフルパス
			      ,リンク用URL
			  FROM 企業ポータル設定
			 WHERE 企業CD = :comCd{$i}
SQL;
		return $this->prepareWithData($sql)->selectFirstRow();
	}
	
	public function afGetMenus():array{
		$i = new CountUpIdx();
		
		
		$sql = <<< SQL
			SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
			      ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ名
			      ,ﾒﾆｭｰ情報1
			     -- ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ画像フルパス
			  FROM M_ﾒﾆｭｰ管理 WITH (NOLOCK)
			       LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ WITH (NOLOCK)
			         ON M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			       LEFT JOIN M_ﾒﾆｭｰ表示順 WITH (NOLOCK)
			         ON M_ﾒﾆｭｰ管理.企業CD = M_ﾒﾆｭｰ表示順.企業CD
			        AND M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ﾒﾆｭｰ表示順.ﾒﾆｭｰ番号
			 WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
			   AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
			   AND ISNULL(ﾒﾆｭｰ情報1, '') <> ''
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
   			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｼｽﾃﾑID, 0) <> 0
SQL;
		// アクセス端末がiPhoneである場合
		if($this->eqDeviceType(Device::IPHONE)){
			$sql .= 'AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ, 0) <> 0';
		}
		// アクセス端末がiPadである場合
		if($this->eqDeviceType(Device::IPAD)){
			$sql .= 'AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ, 0) <> 0';
		}
		// アクセス端末がAndroidsmartphoneである場合
		if($this->eqDeviceType(Device::ANDROID_PHONE)){
			$sql .= 'AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ, 0) = 2';
		}
		// アクセス端末がAndroidタブレットである場合
		if($this->eqDeviceType(Device::ANDROID_TABLET)){
			$sql .= 'AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ, 0) = 2';
		}
		$sql .= <<< SQL
			 ORDER BY ISNULL(M_ﾒﾆｭｰ表示順.表示順, 99999)
			         ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.表示順
			         ,M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
SQL;
		return $this->prepareWithData($sql)->selectArrayData();
	}
	
	public function afIsUseMyMenu():bool{
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT ﾏｲﾒﾆｭｰ使用区分
			  FROM M_ユーザ 
			 WHERE M_ユーザ.企業CD = :comCd{$i}
			   AND M_ユーザ.店舗CD = :brcCd{$i}
			   AND M_ユーザ.ﾕｰｻﾞID = :userId{$i}
			   AND ﾏｲﾒﾆｭｰ使用区分 <> 1
SQL;
		return $this->prepareWithData($sql)->selectExistData();
	}
	
	public function afExistMyMenu():bool{
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT TOP 1 ｶﾃｺﾞﾘID
			  FROM M_マイメニュー設定 WITH (NOLOCK)
			 INNER JOIN M_ﾒﾆｭｰ定義 WITH (NOLOCK)
			    ON M_ﾏｲﾒﾆｭｰ設定.ﾒﾆｭｰID = M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
			   AND M_ﾏｲﾒﾆｭｰ設定.ｻﾌﾞﾒﾆｭｰID = M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			   AND M_ﾏｲﾒﾆｭｰ設定.LinkURL = M_ﾒﾆｭｰ定義.LinkURL
			  LEFT JOIN (
			       SELECT *
			         FROM M_未使用PGﾒﾆｭｰ WITH (NOLOCK)
			        WHERE 企業CD = :comCd{$i}
			          AND ユーザID = :userId{$i}
			       ) TMP
			    ON M_ﾏｲﾒﾆｭｰ設定.企業CD = TMP.企業CD
			   AND M_ﾏｲﾒﾆｭｰ設定.ﾕｰｻﾞID = TMP.ﾕｰｻﾞID
			   AND M_ﾏｲﾒﾆｭｰ設定.ﾒﾆｭｰID = TMP.ﾒﾆｭｰID
			   AND M_ﾏｲﾒﾆｭｰ設定.ｻﾌﾞﾒﾆｭｰID = TMP.ｻﾌﾞﾒﾆｭｰID
			   AND M_ﾏｲﾒﾆｭｰ設定.LinkURL = TMP.LinkURL
			 WHERE M_ﾏｲﾒﾆｭｰ設定.企業CD =  :comCd{$i}
			   AND M_ﾏｲﾒﾆｭｰ設定.ﾕｰｻﾞID = :userId{$i}
			   AND M_ﾒﾆｭｰ定義.GPID =  :userType{$i}
			   AND TMP.ﾒﾆｭｰID IS NULL
SQL;
		if($this->data['userType'] == UserType::ASPIT){
			$sql .= <<< SQL
				   AND M_ﾏｲﾒﾆｭｰ設定.ﾒﾆｭｰID IN (
				       SELECT ﾒﾆｭｰ番号
				         FROM M_ユーザ WITH (NOLOCK)
				        INNER JOIN M_ﾒﾆｭｰ管理 WITH (NOLOCK)
				           ON M_ユーザ.企業CD = M_ﾒﾆｭｰ管理.企業CD
				          AND M_ユーザ.ﾕｰｻﾞID = M_ﾒﾆｭｰ管理.ﾕｰｻﾞID
				        WHERE M_ユーザ.企業CD = :comCd{$i}
				          AND M_ユーザ.店舗CD = :brcCd{$i} )
SQL;
		}
		return $this->prepareWithData($sql)->selectExistData();
	}
	
	public function afGetLogoffRedirect():string{
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT APPLICATION_PORTAL
			  FROM M_個別ﾒﾆｭｰ
			 WHERE (    企業CD = :comCd{$i}
			        AND ﾕｰｻﾞID = :userId{$i}
			       )
			    OR (    企業CD =  :comCd{$i}
			        AND ﾕｰｻﾞID = '0'
			       )
			 ORDER BY ﾕｰｻﾞID
SQL;
		try{
			return $this->prepareWithData($sql)->selectFirstData();
		}catch(\App\Common\Exception\AspitNoRecordException $e){
			return false;
		}
	}
	
	public function afGetTopMessages():array{
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT PO_TOPﾒｯｾｰｼﾞ.内容1
				   , PO_TOPﾒｯｾｰｼﾞ.内容2
			  FROM PO_TOPﾒｯｾｰｼﾞ
			 WHERE PO_TOPﾒｯｾｰｼﾞ.企業CD = :comCd{$i}
			   AND PO_TOPﾒｯｾｰｼﾞ.店舗CD = :brcCd{$i}
			   AND [PO_TOPﾒｯｾｰｼﾞ].[投稿開始日] <= :nowDate{$i}
			   AND [PO_TOPﾒｯｾｰｼﾞ].[投稿終了日] >= :nowDate{$i}
			 ORDER BY PO_TOPﾒｯｾｰｼﾞ.投稿番号
SQL;
		return $this->prepareWithData($sql)->selectArrayData();
	}
	
	/**
	 * ログオン履歴の使用有無を返す
	 * @return string
	 */
	public function afGetUseLogonHistry() :string {
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT ﾛｸﾞｲﾝ履歴使用区分
			  FROM M_ユーザ
			 WHERE M_ユーザ.企業CD = :comCd{$i}
			   AND M_ユーザ.店舗CD = :brcCd{$i}
			   AND M_ユーザ.ﾕｰｻﾞID = :userId{$i}
			   AND ﾛｸﾞｲﾝ履歴使用区分 = 0
SQL;
		
		return $this->prepareWithData($sql)->selectExistData();
	}
	
	/**
	 * クラス変数をバインドしたstmtを返す
	 * @param string $sql
	 * @return AspitStatement
	 */
	private function prepareWithData(string $sql, $data = []): AspitStatement {
		return $this->prepareAndBindValueArray($sql, $data + $this->data);
	}

	

	
	/**
	 * ユーザスイッチング切替中のユーザを取得する
	 * @return string
	 */
	public function afGetSwitchUser() {
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT PO_スイッチング状況管理.企業CD
			      ,PO_スイッチング状況管理.ﾕｰｻﾞID
			      ,PO_スイッチング状況管理.利用者区分
			  FROM PO_スイッチング状況管理
			 WHERE PO_スイッチング状況管理.AspitID = :aspitId{$i}
		  ORDER BY PO_スイッチング状況管理.ﾕｰｻﾞID
SQL;
	    try{
	    	return $switchuser = $this->prepareWithData($sql)->selectFirstRow();
	    } catch(AspitNoRecordException $e) {
	    	return false;
	    }
	}
	
	
	/**
	 * スイッチング切替先ユーザ一覧を取得する
	 * @return string
	 */
	public function afGetSwitchUsersList($switchingUser) :array {
	
		$aspitSession = $this->info->getAspitSession();
		$logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserId = $aspitSession->logonUserId();	// ユーザID取得
	    $logonUserType = $aspitSession->logonUserType();   // 利用者区分
	

		//SQL文作成
		$xSql = "";
		$xSql .= "SELECT PO_M_ユーザスイッチングユーザ.切替先ﾕｰｻﾞID";
		$xSql .= "  	,PO_M_ユーザスイッチングユーザ.切替先企業CD";
		$xSql .= " 		,PO_M_ユーザスイッチングユーザ.切替先利用者区分";
		$xSql .= "   	,M_ユーザ.ﾕｰｻﾞ名 AS ユーザ名";
		$xSql .= "   	,M_ユーザ.店舗名称 AS 店舗名称";
		$xSql .= "   	,M_仕入先.仕入先名称 AS 仕入先名";
		$xSql .= "  FROM PO_M_ユーザスイッチングユーザ";
		
		$xSql .= " INNER JOIN M_ユーザ";
		$xSql .= "     ON M_ユーザ.ﾕｰｻﾞID = 切替先ﾕｰｻﾞID";
		$xSql .= "     AND M_ユーザ.企業CD = 切替先企業CD";
		$xSql .= "     AND M_ユーザ.利用者区分 = 切替先利用者区分";

		$xSql .= " LEFT JOIN M_企業";
		$xSql .= "     ON M_企業.企業CD = 切替先企業CD";

		$xSql .= " LEFT JOIN M_仕入先";
		$xSql .= "     ON M_仕入先.仕入先CD = 切替先企業CD";

		$xSql .= " WHERE 切替元企業CD = :comCd";
		$xSql .= "   AND 切替元ユーザID = :userId";
		$xSql .= "   AND 切替元利用者区分 = :userType";
		$xSql .= <<< SQL
					ORDER BY
					CASE 
						WHEN PO_M_ユーザスイッチングユーザ.表示順 < 0 
						THEN 1 
						ELSE 0 
					END
					,PO_M_ユーザスイッチングユーザ.表示順, M_ユーザ.[ﾕｰｻﾞID]
SQL;
		
		//SQL実行
		//プリペアドステートメント
		$stmt = $this->prepare($xSql);
		
		// ユーザ切替中の場合は状況管理のユーザ情報、切替中でない場合新規としてセッション情報
		if($switchingUser){
			$stmt->bindStrValue('comCd', $switchingUser['企業CD']);
			$stmt->bindStrValue('userId', $switchingUser['ﾕｰｻﾞID']);
			$stmt->bindStrValue('userType', $switchingUser['利用者区分']);
		}else{
			$stmt->bindStrValue('comCd', $logonComCode);
			$stmt->bindStrValue('userId', $logonUserId);
			$stmt->bindStrValue('userType', $logonUserType);
		}
		
		$UserList = $stmt->selectArrayData();
		
		//自身を除く
		$UserList = Hash::remove($UserList, "{*}[切替先企業CD=".$logonComCode."][切替先ﾕｰｻﾞID=".$logonUserId."]");

		// SQLの実行
		return $UserList;

	}
	
	
	
    /**
     * ユーザ切替可否を取得する
     */
    public function ajaxSwitchingChk($switchKigyoCd, $switchUserId, $switchKubun){

		$aspitSession = $this->info->getAspitSession();
		$logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonUserId = $aspitSession->logonUserId();	// ユーザID取得
	    $logonUserType = $aspitSession->logonUserType();   // 利用者区分

	//SQL作成
		$xSql = "";
		$xSql .= "SELECT COUNT(*)";
		$xSql .= " FROM PO_M_ユーザスイッチングユーザ";
		$xSql .= " WHERE 切替元企業CD = :comCd";
		$xSql .= "   AND 切替元ユーザID = :userId";
		$xSql .= "   AND 切替元利用者区分 = :userType";
		$xSql .= "   AND 切替先企業CD = :switchKigyoCd";
		$xSql .= "   AND 切替先ユーザID = :switchUserId";
		$xSql .= "   AND 切替先利用者区分 = :switchKubun";

	//SQL実行
		//プリペアドステートメント
		$stmt = $this->prepare($xSql);

		// ユーザ切替中の場合
		$switchuser = "";
		if($switchuser = $this->afGetSwitchUser()){
			$stmt->bindStrValue('comCd', $switchuser['企業CD']);
			$stmt->bindStrValue('userId', $switchuser['ﾕｰｻﾞID']);
			$stmt->bindStrValue('userType', $switchuser['利用者区分']);

		}else{
			$stmt->bindStrValue('comCd', $logonComCode);
			$stmt->bindStrValue('userId', $logonUserId);
			$stmt->bindStrValue('userType', $logonUserType);
		}
		$stmt->bindStrValue('switchKigyoCd', $switchKigyoCd);
		$stmt->bindStrValue('switchUserId', $switchUserId);
		$stmt->bindStrValue('switchKubun', $switchKubun);

		// SQLの実行
		return $stmt->selectFirstData();
    }
	
	
    /**
     * スイッチング状況管理に登録
     */
    public function afUserSwitchRegister($aspitId, $comCd, $userId, $userType){
		

	//SQL作成
	    $sql = <<< SQL
			INSERT INTO PO_スイッチング状況管理(	
				AspitID
			,	企業CD
			,	ﾕｰｻﾞID
			,	利用者区分
			)	
			VALUES(	
				:aspitId
			,	:comCd
			,	:userId
			,	:userType
			)
SQL;

	    //プリペアドステートメント
	    $stmt = $this->prepare($sql);
	    $stmt->bindStrValue('aspitId', $aspitId);
	    $stmt->bindStrValue('comCd', $comCd);
	    $stmt->bindStrValue('userId', $userId);
	    $stmt->bindStrValue('userType', $userType);

	    $rowCount = $stmt->executeSql();
	    return $rowCount; 
	}
	
	
    /**
     * スイッチング状況管理から削除
     */
    public function afUserSwitchDelete(){
		
		$aspitSession = $this->info->getAspitSession();
		$logonAspitId =  $aspitSession->aspitId();

	//SQL作成
	    $sql = <<< SQL
			DELETE FROM PO_スイッチング状況管理 
			WHERE AspitID = :aspitId
SQL;

	    //プリペアドステートメント
	    $stmt = $this->prepare($sql);
	    $stmt->bindStrValue('aspitId', $logonAspitId);

	    $rowCount = $stmt->executeSql();
	    return $rowCount;
	}

	
	
	
	
}