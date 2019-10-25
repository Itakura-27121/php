<?php
namespace App\Controller\Portal\Dao;

use App\Common\Dao\AspitStatement;
use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Utility\Portal\CountUpIdx;
use App\Common\Enum\UserType;
use App\Common\Utility\DeviceTrait;
use App\Common\Enum\Device;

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
}