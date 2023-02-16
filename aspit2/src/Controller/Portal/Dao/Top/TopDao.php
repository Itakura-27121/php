<?php
namespace App\Controller\Portal\Dao\Top;

use App\Common\Exception\AspitException;
use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Utility\DeviceTrait;
use App\Common\Utility\Portal\CountUpIdx;
use App\Common\Enum\Device;
use App\Common\Enum\UserType;
use App\Common\Dao\AspitStatement;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Dao\Portal\UnProglessDaoTrait;
use Cake\Utility\Hash;
use App\Common\Utility\AspitPath;

class TopDao extends BaseAspitPortalDao
{
	use DeviceTrait, UnProglessDaoTrait;
	private $data;

	public function __construct($info){
		parent::__construct($info);

		$session = $this->getAspitSession();
		$this->data = [
			'userId' => $session->logonUserId(),
			'comCd' => $session->logonComCode(),
			'brcCd' => $session->logonBrcCode(),
			'userType' => $session->logonUserType(),
			'kubun' => $this->getRiyoKubunForKigyo(),
			'aspitId' =>  $session->aspitId(),
			'sysDate' => date('Y/m/d'),
			'sysDatetime' => date('Y/m/d H:i:s'),
		];
	}

	/**
	 * 未読のポップアップ通知するASPITからの重要なお知らせの情報を取得する
	 * @return array
	 */
	public function indexGetPopupImportantNewsList() : array{
		$i = new CountUpIdx();
		$sql = <<< SQL
			SELECT DISTINCT PO_重要なお知らせ.投稿番号
      ,PO_重要なお知らせ.掲載開始日
      ,PO_重要なお知らせ.更新日付
      ,ISNULL(PO_重要なお知らせ.ﾌｧｲﾙ名1K,'') AS ファイル名
      ,PO_重要なお知らせ.添付ﾌｧｲﾙ
      ,PO_重要なお知らせ.ﾀｲﾄﾙ
      ,PO_重要なお知らせ.ｻﾌﾞﾀｲﾄﾙ
      ,PO_重要なお知らせ.内容
  FROM PO_重要なお知らせ
  LEFT JOIN
       (SELECT *
          FROM PO_重要なお知らせ表示済ﾕｰｻﾞ
         WHERE 企業CD = :comCd{$i}
           AND 店舗CD = :brcCd{$i}
           AND ﾕｰｻﾞID = :userId{$i}
       ) AS PO_重要なお知らせ表示済ﾕｰｻﾞ
    ON PO_重要なお知らせ.投稿番号 = PO_重要なお知らせ表示済ﾕｰｻﾞ.投稿番号

SQL;
		if(!$this->isUserType(UserType::ASPIT)){
			$sql .= <<< SQL
  LEFT JOIN PO_重要なお知らせ投稿先
    ON PO_重要なお知らせ.投稿番号 = PO_重要なお知らせ投稿先.投稿番号

SQL;
		}
		$sql .= <<< SQL
 WHERE PO_重要なお知らせ.掲載開始日 <= :sysDate{$i}
   AND PO_重要なお知らせ.掲載終了日 >= :sysDate{$i}
SQL;

		if(!$this->isUserType(UserType::ASPIT)){
			$sql .= <<< SQL
   AND (PO_重要なお知らせ.投稿対象区分 = 1
     OR (PO_重要なお知らせ.投稿対象区分 = 2
     AND PO_重要なお知らせ投稿先.利用区分 = :userType{$i}
        )
     OR (PO_重要なお知らせ.投稿対象区分 = 3
     AND PO_重要なお知らせ投稿先.企業区分 = :kubun{$i}
     AND PO_重要なお知らせ投稿先.企業CD = :comCd{$i}
     AND PO_重要なお知らせ投稿先.店舗CD = 0
        )
     OR (PO_重要なお知らせ.投稿対象区分 = 4
     AND PO_重要なお知らせ投稿先.企業CD = 0
     AND PO_重要なお知らせ投稿先.ﾒﾆｭｰ番号 IN
            (SELECT ﾒﾆｭｰ番号
               FROM M_ﾒﾆｭｰ管理
              WHERE 企業CD = :comCd{$i}
                AND ﾕｰｻﾞID = :userId{$i}
            )
        )
     OR (PO_重要なお知らせ.投稿対象区分 = 5
     AND PO_重要なお知らせ投稿先.企業区分 = :userType{$i}
     AND PO_重要なお知らせ投稿先.企業CD = :comCd{$i}
     AND PO_重要なお知らせ投稿先.店舗CD = :brcCd{$i}
     AND PO_重要なお知らせ投稿先.ﾕｰｻﾞID = :userId{$i}
        )
       )

SQL;
		}
		$sql .= <<< SQL
   AND PO_重要なお知らせ表示済ﾕｰｻﾞ.投稿番号 IS NULL
 ORDER BY
       PO_重要なお知らせ.掲載開始日 DESC
      ,PO_重要なお知らせ.更新日付 DESC

SQL;
		return $this->prepareWithData($sql)->selectArrayData();
	}

	/**
	 * 未読のポップアップ通知するASPITからのお知らせの情報を取得する
	 * @return array
	 */
	public function indexGetPopupNewsList() : array {
		$i = new CountUpIdx ();

		$sql = <<< SQL
			SELECT DISTINCT MP_お知らせ.投稿番号
			      ,MP_お知らせ.重要ﾌﾗｸﾞ
			      ,MP_お知らせ.更新日付
			      ,ISNULL(MP_お知らせ.ﾌｧｲﾙ名1K,'') AS ファイル名
			      ,MP_お知らせ.掲載開始日
			      ,MP_お知らせ.ﾀｲﾄﾙ
			      ,MP_お知らせ.ｻﾌﾞﾀｲﾄﾙ
			      ,MP_お知らせ.内容
			  FROM MP_お知らせ
			  LEFT JOIN
			       (SELECT *
			          FROM M_お知らせ表示済ﾕｰｻﾞ
			         WHERE 企業CD = :comCd{$i}
			           AND 店舗CD = :brcCd{$i}
			           AND ﾕｰｻﾞID = :userId{$i}
			       ) AS M_お知らせ表示済ﾕｰｻﾞ
			    ON MP_お知らせ.投稿番号 = M_お知らせ表示済ﾕｰｻﾞ.投稿番号
SQL;
		if (! $this->isUserType ( UserType::ASPIT )) {
			$sql .= <<< SQL
			  LEFT JOIN M_お知らせ投稿先
			    ON MP_お知らせ.投稿番号 = M_お知らせ投稿先.投稿番号
SQL;
		}
		$sql .= <<< SQL
			 WHERE 掲載開始日 <= :sysDate{$i}
			   AND 掲載終了日 >= :sysDate{$i}
SQL;
		if (! $this->isUserType ( UserType::ASPIT )) {
			$sql .= <<< SQL
			   AND (MP_お知らせ.投稿対象区分 = 1
			     OR (MP_お知らせ.投稿対象区分 = 2
			     AND M_お知らせ投稿先.利用区分 = :userType{$i}
			        )
			     OR (MP_お知らせ.投稿対象区分 = 3
			     AND M_お知らせ投稿先.企業区分 = :kubun{$i}
			     AND M_お知らせ投稿先.企業CD = :comCd{$i}
			     AND M_お知らせ投稿先.店舗CD = 0
			        )
			     OR (MP_お知らせ.投稿対象区分 = 4
			     AND M_お知らせ投稿先.企業CD = 0
			     AND M_お知らせ投稿先.ﾒﾆｭｰ番号 IN
			            (SELECT ﾒﾆｭｰ番号
			               FROM M_ﾒﾆｭｰ管理
			              WHERE 企業CD = :comCd{$i}
			                AND ﾕｰｻﾞID = :userId{$i}
			            )
			        )
			     OR (MP_お知らせ.投稿対象区分 = 5
			     AND M_お知らせ投稿先.企業区分 = :userType{$i}
			     AND M_お知らせ投稿先.企業CD = :comCd{$i}
			     AND M_お知らせ投稿先.店舗CD = :brcCd{$i}
			     AND M_お知らせ投稿先.ﾕｰｻﾞID = :userId{$i}
			        )
			       )
SQL;
		}
		$sql .= <<< SQL
			   AND MP_お知らせ.ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ = 1
			   AND M_お知らせ表示済ﾕｰｻﾞ.投稿番号 IS NULL
			 ORDER BY
			       MP_お知らせ.掲載開始日 DESC
			      ,MP_お知らせ.更新日付 DESC
SQL;
		return $this->prepareWithData($sql)->selectArrayData();
	}

	/**
	 * パスワードの有効状態を取得する
	 * @return array
	 */
	public function indexGetPasswordEnabled():array{
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT M_ﾕｰｻﾞ権限.ﾊﾟｽﾜｰﾄﾞ期限
			      ,M_ﾕｰｻﾞ権限.ﾊﾟｽﾜｰﾄﾞ期限警告
			      ,M_ﾕｰｻﾞ権限.更新日付
			  FROM M_ﾕｰｻﾞ権限
			 WHERE M_ﾕｰｻﾞ権限.企業CD = :comCd{$i}
			   AND M_ﾕｰｻﾞ権限.ﾕｰｻﾞID = :userId{$i}
			   AND M_ﾕｰｻﾞ権限.ﾊﾟｽﾜｰﾄﾞ区分 = 0
SQL;
		try {
			return $this->prepareWithData($sql)->selectFirstRow();
		} catch (AspitNoRecordException $e){
			return [];
		}
	}

	/**
	 * ショートカットの使用有無を返す
	 * @return string
	 */
	public function indexGetUserShortcut() : ?string {
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT ｼｮｰﾄｶｯﾄ使用区分
  FROM PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定
 WHERE PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定.ﾕｰｻﾞID = :userId{$i}
   AND PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定.企業CD = :comCd{$i}
   AND PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定.店舗CD = :brcCd{$i}
SQL;
		try{
			return $this->prepareWithData($sql)->selectFirstRow()['ｼｮｰﾄｶｯﾄ使用区分'];
		}catch (AspitNoRecordException $e){
			return false;
		}
	}

	/**
	 * ショートカットの一覧を取得する
	 * @return array
	 */
	public function indexGetShortcutList() : array {
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT M_ﾒﾆｭｰ定義.GPID
      ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
      ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
      ,M_ﾒﾆｭｰ定義.表示順位
      ,M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ
      ,M_ﾒﾆｭｰ定義.LinkURL
      ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.機能ﾎﾟｰﾀﾙ存在ﾌﾗｸﾞ 
      ,M_ﾒﾆｭｰ定義.PC起動区分
  FROM M_ﾒﾆｭｰ定義
 INNER JOIN PO_ｼｮｰﾄｶｯﾄ設定
    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = PO_ｼｮｰﾄｶｯﾄ設定.ﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = PO_ｼｮｰﾄｶｯﾄ設定.ｻﾌﾞﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.LinkURL = PO_ｼｮｰﾄｶｯﾄ設定.LinkURL
  LEFT JOIN (SELECT * FROM M_未使用PGﾒﾆｭｰ
              WHERE 企業CD = :comCd{$i}
                AND ﾕｰｻﾞID = :userId{$i}) WK_未使用ﾒﾆｭｰ
    ON M_ﾒﾆｭｰ定義.GPID=WK_未使用ﾒﾆｭｰ.GPID
   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.LinkURL=WK_未使用ﾒﾆｭｰ.LinkURL
  LEFT JOIN (SELECT DISTINCT GPID, ﾒﾆｭｰID, ｻﾌﾞﾒﾆｭｰID, LinkURL
               FROM M_ﾒﾆｭｰ使用権限管理
              WHERE 利用者区分 = :userType{$i}
                AND 企業CD = :comCd{$i}
                AND (CASE 店舗CD WHEN 0 THEN :brcCd{$i} ELSE 店舗CD END) = :brcCd{$i}
             ) WK_ﾒﾆｭｰ使用権限管理
    ON M_ﾒﾆｭｰ定義.GPID = WK_ﾒﾆｭｰ使用権限管理.GPID 
   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = WK_ﾒﾆｭｰ使用権限管理.ﾒﾆｭｰID 
   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = WK_ﾒﾆｭｰ使用権限管理.ｻﾌﾞﾒﾆｭｰID 
   AND M_ﾒﾆｭｰ定義.LinkURL = WK_ﾒﾆｭｰ使用権限管理.LinkURL
  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号

 WHERE M_ﾒﾆｭｰ定義.GPID =  :userType{$i}
SQL;
		if(!$this->isUserType(UserType::ASPIT)){
			$sql .= <<< SQL
   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID IN
          (SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
             FROM M_ﾒﾆｭｰ管理
            WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
              AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
          )
SQL;
		}
		$sql .= <<< SQL
   AND PO_ｼｮｰﾄｶｯﾄ設定.企業CD = :comCd{$i}
   AND PO_ｼｮｰﾄｶｯﾄ設定.店舗CD = :brcCd{$i}
   AND PO_ｼｮｰﾄｶｯﾄ設定.ﾕｰｻﾞID = :userId{$i}
   AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
   AND WK_ﾒﾆｭｰ使用権限管理.ﾒﾆｭｰID Is Null
   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.FDBﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1

 ORDER BY PO_ｼｮｰﾄｶｯﾄ設定.表示順
         ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.表示順
         ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
         ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
         ,M_ﾒﾆｭｰ定義.表示順位
SQL;
		$menu = $this->prepareWithData($sql)->selectArrayData();
		array_walk($menu, function(&$item){
			$isTimeRecorder = strpos($item ['LinkURL'], 'tbf230') !== false;
			$isPopup = ($item['機能ﾎﾟｰﾀﾙ存在ﾌﾗｸﾞ'] == 1) && ($item['PC起動区分'] == 2);
			$isPhp = strpos($item['LinkURL'], AspitPath::getBasePathOfPhp()) !== false;
			$addParam = $isPopup && (!$isTimeRecorder || $isPhp);
			$item['LinkURL'] .= $addParam ? (strpos($item['LinkURL'], '?') === false ? '?' : '&' ).($isPhp ? 'popup=1' : 'hidStartMode=2') : '';
			$item['isPopUp'] = $isPopup;
			$item['isTimeRecorder'] = $isTimeRecorder;
			$item['isPost'] = $isTimeRecorder && !$isPhp;
		});
		return $menu;
	}

	/**
	 * smartphone用ショートカットメニューの一覧を取得する
	 * @return array
	 */
	public function afGetShortcutForSp() : array {
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT M_ﾒﾆｭｰ定義.GPID
      ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
      ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
      ,M_ﾒﾆｭｰ定義.表示順位
      ,M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ
      ,M_ﾒﾆｭｰ定義.LinkURL
      ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.機能ﾎﾟｰﾀﾙ存在ﾌﾗｸﾞ 
      ,M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄ起動区分 
      ,M_ﾒﾆｭｰ定義.ｽﾏｰﾄﾌｫﾝ起動区分
  FROM M_ﾒﾆｭｰ定義
 INNER JOIN PO_ｼｮｰﾄｶｯﾄ設定
    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = PO_ｼｮｰﾄｶｯﾄ設定.ﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = PO_ｼｮｰﾄｶｯﾄ設定.ｻﾌﾞﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.LinkURL = PO_ｼｮｰﾄｶｯﾄ設定.LinkURL
  LEFT JOIN (SELECT * FROM M_未使用PGﾒﾆｭｰ
              WHERE 企業CD = :comCd{$i}
                AND ﾕｰｻﾞID = :userId{$i}) WK_未使用ﾒﾆｭｰ
    ON M_ﾒﾆｭｰ定義.GPID = WK_未使用ﾒﾆｭｰ.GPID
   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.LinkURL = WK_未使用ﾒﾆｭｰ.LinkURL
  LEFT JOIN (SELECT DISTINCT GPID, ﾒﾆｭｰID, ｻﾌﾞﾒﾆｭｰID, LinkURL
               FROM M_ﾒﾆｭｰ使用権限管理
              WHERE 利用者区分 = :userType{$i}
                AND 企業CD = :comCd{$i}
                AND (CASE 店舗CD WHEN 0 THEN :brcCd{$i} ELSE 店舗CD END) = :brcCd{$i}
             ) WK_ﾒﾆｭｰ使用権限管理
    ON M_ﾒﾆｭｰ定義.GPID = WK_ﾒﾆｭｰ使用権限管理.GPID 
   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = WK_ﾒﾆｭｰ使用権限管理.ﾒﾆｭｰID 
   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = WK_ﾒﾆｭｰ使用権限管理.ｻﾌﾞﾒﾆｭｰID 
   AND M_ﾒﾆｭｰ定義.LinkURL = WK_ﾒﾆｭｰ使用権限管理.LinkURL
  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号

 WHERE M_ﾒﾆｭｰ定義.GPID =  :userType{$i}
SQL;
		if(!$this->isUserType(UserType::ASPIT)){
			$sql .= <<< SQL
   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID IN
          (SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
             FROM M_ﾒﾆｭｰ管理
            WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
              AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
          )
SQL;
		}

		$sql .= <<< SQL
   AND PO_ｼｮｰﾄｶｯﾄ設定.企業CD = :comCd{$i}
   AND PO_ｼｮｰﾄｶｯﾄ設定.店舗CD = :brcCd{$i}
   AND PO_ｼｮｰﾄｶｯﾄ設定.ﾕｰｻﾞID = :userId{$i}
   AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
   AND WK_ﾒﾆｭｰ使用権限管理.ﾒﾆｭｰID Is Null
   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.FDBﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
   AND ((M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID <> 0) OR (M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.機能ﾎﾟｰﾀﾙ存在ﾌﾗｸﾞ = 1))

SQL;

		// 接続端末がAndroid Tabletである場合
		if($this->eqDeviceType(Device::ANDROID_TABLET)){
			$sql .= 'AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ, 0) = 2';
		}
		// 接続端末がAndroid SmartPhoneである場合
		if($this->eqDeviceType(Device::ANDROID_PHONE)){
			$sql .= 'AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ, 0) <> 0';
		}
		// 接続端末がTabletである場合
		if($this->eqDeviceType(Device::TABLET)){
			$sql .= 'AND M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄ起動区分 <> 9';
		}
		// 接続端末がTablet以外である場合
		if(!$this->eqDeviceType(Device::TABLET)){
			$sql .= 'AND M_ﾒﾆｭｰ定義.ｽﾏｰﾄﾌｫﾝ起動区分 <> 9';
		}
		$sql .= <<< SQL
 ORDER BY PO_ｼｮｰﾄｶｯﾄ設定.表示順
         ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.表示順
         ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
         ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
         ,M_ﾒﾆｭｰ定義.表示順位

SQL;
		$menu = $this->prepareWithData($sql)->selectArrayData();
		
		array_walk($menu, function(&$item){
			$isTimeRecorder = strpos($item ['LinkURL'], 'tbf230') !== false;
			$isPopup = ($item['機能ﾎﾟｰﾀﾙ存在ﾌﾗｸﾞ'] == 1) && ($this->isTablet() ? ($item['ﾀﾌﾞﾚｯﾄ起動区分'] == 2) : ($item['ｽﾏｰﾄﾌｫﾝ起動区分'] == 2));
			$isPhp = strpos($item['LinkURL'], AspitPath::getBasePathOfPhp()) !== false;
			$addParam = $isPopup && (!$isTimeRecorder || $this->isSmartphone() || $isPhp);
			$item['LinkURL'] .= $addParam ? (strpos($item['LinkURL'], '?') === false ? '?' : '&' ).($isPhp ? 'popup=1' : 'hidStartMode=2') : '';
			$item['isPopUp'] = $isPopup;
			$item['isTimeRecorder'] = $isTimeRecorder && !$this->isSmartphone();
			$item['isPost'] = $isTimeRecorder && !$isPhp;
		});
		
		return $menu;
	}
	
	/**
	 * 特殊ショートカットメニューを返す
	 */
	public function indexFindQuickViewMenu() :array {
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT M_ﾒﾆｭｰ定義.GPID
			      ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
			      ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			      ,M_ﾒﾆｭｰ定義.表示順位
			      ,M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ
			      ,M_ﾒﾆｭｰ定義.LinkURL
			  FROM M_ﾒﾆｭｰ定義
			  LEFT JOIN (SELECT * FROM M_未使用PGﾒﾆｭｰ
			              WHERE 企業CD = :comCd{$i}
			                AND ﾕｰｻﾞID = :userId{$i}) WK_未使用ﾒﾆｭｰ
			    ON M_ﾒﾆｭｰ定義.GPID=WK_未使用ﾒﾆｭｰ.GPID
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.LinkURL=WK_未使用ﾒﾆｭｰ.LinkURL
			  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
			    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			 WHERE M_ﾒﾆｭｰ定義.GPID =  :userType{$i}

SQL;
		if(!$this->isUserType(UserType::ASPIT)){
			$sql .= <<< SQL
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID IN
			          (SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
			             FROM M_ﾒﾆｭｰ管理
			            WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
			              AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
			          )
SQL;
		}
			$sql .= <<< SQL
			   AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.FDBﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			   AND M_ﾒﾆｭｰ定義.特殊ｼｮｰﾄｶｯﾄ対応ﾌﾗｸﾞ = 1
			 ORDER BY M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.表示順
			         ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.表示順位
SQL;

		return $this->prepareWithData($sql)->selectArrayData();

	}

	/**
	 * 社外掲示板リンクを表示するかどうかを返す
	 * @return bool
	 */
	public function indexGetIsBbsEnable() : bool {
		$i = new CountUpIdx();

		if($this->isUserType(UserType::ASPIT)){
			return true;
		}

		if($this->isUserType(UserType::SHIIRE)){
			$sql = <<< SQL
				SELECT M_企業仕入先.企業CD
				  FROM M_企業仕入先
				 INNER JOIN M_企業選択
				    ON M_企業仕入先.企業CD = M_企業選択.企業CD
				   AND M_企業仕入先.仕入先CD = M_企業選択.仕入先CD
				 WHERE M_企業仕入先.仕入先CD = :comCd{$i}
				UNION
				SELECT 関連仕入先CD
				  FROM M_ﾒｰｶｰ仕入先
				 WHERE 関連仕入先CD = :comCd{$i}
SQL;
			return $this->prepareWithData($sql)->selectExistData();
		}

		if($this->isUserType(UserType::HONBU)){
			$sql = <<< SQL
				SELECT M_企業仕入先.企業CD
				  FROM M_企業仕入先
				 INNER JOIN M_企業選択
				    ON M_企業仕入先.企業CD = M_企業選択.企業CD
				   AND M_企業仕入先.仕入先CD = M_企業選択.仕入先CD
				 WHERE M_企業仕入先.企業CD = :comCd{$i}
				UNION
				SELECT 企業CD
				  FROM M_店舗
				 WHERE (FCｵｰﾅｰ企業CD = :comCd{$i}
				       OR FCｻﾞｰ企業CD = :comCd{$i} )
				    OR (企業CD = :comCd{$i}
				      AND (FCｵｰﾅｰ企業CD <> 0
				          OR FCｻﾞｰ企業CD <> 0))
SQL;
			return $this->prepareWithData($sql)->selectExistData();
		}

		if($this->isUserType(UserType::TENPO)){
			$sql = <<< SQL
				SELECT M_企業仕入先.企業CD
				  FROM M_企業仕入先
				 INNER JOIN M_企業選択
				    ON M_企業仕入先.企業CD = M_企業選択.企業CD
				   AND M_企業仕入先.仕入先CD = M_企業選択.仕入先CD
 				WHERE M_企業仕入先.企業CD = :comCd{$i}
SQL;
			return $this->prepareWithData($sql)->selectExistData();
		}

		if($this->isUserType(UserType::MAKER)){
			$sql = <<< SQL
				SELECT AspitﾒｰｶｰCD
				  FROM M_ﾒｰｶｰ仕入先
				 WHERE AspitﾒｰｶｰCD = :comCd{$i}
SQL;
			return $this->prepareWithData($sql)->selectExistData();
		}

		return false;
	}

	/**
	 * マイメニューの使用有無を取得する
	 * @return string
	 */
	public function indexGetUseMyMenu():string{
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT ﾏｲﾒﾆｭｰ使用区分
			  FROM M_ユーザ
			 WHERE M_ユーザ.企業CD = :comCd{$i}
			   AND M_ユーザ.店舗CD = :brcCd{$i}
			   AND M_ユーザ.ﾕｰｻﾞID = :userId{$i}
SQL;

		return $this->prepareWithData($sql)->selectFirstData();
	}

	/**
	 * ポータルトップ表示指定されているメニューの情報を取得する
	 * @return array
	 */
	public function indexGetMenuInf(): array {
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT M_ﾒﾆｭｰ定義.GPID
      ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
      ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
      ,M_ﾒﾆｭｰ定義.表示順位
      ,M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ
      ,M_ﾒﾆｭｰ定義.LinkURL
  FROM M_ﾒﾆｭｰ定義
  LEFT JOIN (SELECT * FROM M_未使用PGﾒﾆｭｰ
              WHERE 企業CD = :comCd{$i}
                AND ﾕｰｻﾞID = :userId{$i}) WK_未使用ﾒﾆｭｰ
    ON M_ﾒﾆｭｰ定義.GPID=WK_未使用ﾒﾆｭｰ.GPID
   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID
   AND M_ﾒﾆｭｰ定義.LinkURL=WK_未使用ﾒﾆｭｰ.LinkURL
  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
 WHERE M_ﾒﾆｭｰ定義.GPID =  :userType{$i}

SQL;
		if(!$this->isUserType(UserType::ASPIT)){
			$sql .= <<< SQL
   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID IN
          (SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
             FROM M_ﾒﾆｭｰ管理
            WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
              AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
          )
SQL;
		}
			$sql .= <<< SQL
   AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.FDBﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
   AND M_ﾒﾆｭｰ定義.ﾎﾟｰﾀﾙﾒﾆｭｰ表示ﾌﾗｸﾞ = 1
 ORDER BY M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.表示順
         ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
         ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
         ,M_ﾒﾆｭｰ定義.表示順位

SQL;

		// TODO ポータルトップ表示ﾌﾗｸ定義
		return $this->prepareWithData($sql)->selectArrayData();
	}

	/**
	 * 特殊ショートカットメニューを取得する（SP）
	 * @return array
	 */
	public function indexFindQuickViewMenuForSp() : array{
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
			      ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			      ,M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID
			      ,ISNULL(M_ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰ.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰ名称,'') AS ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰ名称
			      ,M_ﾒﾆｭｰ定義.表示順位
			      ,M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ
			      ,M_ﾒﾆｭｰ定義.LinkURL
			  FROM M_ﾒﾆｭｰ定義
			  LEFT JOIN (SELECT * FROM M_未使用PGﾒﾆｭｰ 
			              WHERE 企業CD = :comCd{$i}
			                AND ﾕｰｻﾞID = :userId{$i} ) WK_未使用ﾒﾆｭｰ
			    ON M_ﾒﾆｭｰ定義.GPID = WK_未使用ﾒﾆｭｰ.GPID 
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID 
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID 
			   AND M_ﾒﾆｭｰ定義.LinkURL = WK_未使用ﾒﾆｭｰ.LinkURL
			  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
			    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			  LEFT JOIN M_ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰ
			    ON M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID = M_ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰ.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID
			
			 WHERE M_ﾒﾆｭｰ定義.GPID = :userType{$i}
			   AND M_ﾒﾆｭｰ定義.特殊ｼｮｰﾄｶｯﾄ対応ﾌﾗｸﾞ = 1
			   AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
			   AND M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID <> 0

SQL;
		if(!$this->isUserType(UserType::ASPIT)){
			$sql .= <<< SQL
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID IN
			          (SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
			             FROM M_ﾒﾆｭｰ管理
			            WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
			              AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
			          )
SQL;
		}
			
		// デバイスタイプ判定「iPhone」がTrueの場合
		if($this->eqDeviceType(Device::IPHONE)){
			$sql .= ' AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ, 0) <> 0';
		}
		// デバイスタイプ判定「IPAD」がTrueの場合
		if($this->eqDeviceType(Device::IPAD)){
			$sql .= ' AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ, 0) <> 0';
		}
		// 接続端末がAndroid Tabletである場合
		if($this->eqDeviceType(Device::ANDROID_TABLET)){
			$sql .= ' AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ, 0) = 2';
		}
		// 接続端末がAndroid SmartPhoneである場合
		if($this->eqDeviceType(Device::ANDROID_PHONE)){
			$sql .= ' AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ, 0) = 2';
		}
		$sql .= <<< SQL
			 ORDER BY M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.表示順位
SQL;
		return $this->prepareWithData($sql)->selectArrayData();
	}
	
	/**
	 * 業務メニュータブおよび業務メニューの情報を取得する(SP)
	 * @return array
	 */
	public function afGetMenuForSp(){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
			      ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ名
			      ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1
			      ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.機能ﾎﾟｰﾀﾙ存在ﾌﾗｸﾞ 
			      ,MNT_ｼｽﾃﾑ設定.ｱｲｺﾝ画像
			      ,ISNULL(MNT_ｼｽﾃﾑ設定.ｼｽﾃﾑ略称,'') ｼｽﾃﾑ略称
			  FROM M_ﾒﾆｭｰ管理
			       LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
			         ON M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			       LEFT JOIN M_ﾒﾆｭｰ表示順
			         ON M_ﾒﾆｭｰ管理.企業CD = M_ﾒﾆｭｰ表示順.企業CD
			        AND M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ﾒﾆｭｰ表示順.ﾒﾆｭｰ番号
			       LEFT JOIN MNT_ｼｽﾃﾑ設定
			         ON M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｼｽﾃﾑID = MNT_ｼｽﾃﾑ設定.ｼｽﾃﾑID
			 WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
			   AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
			   AND ISNULL(ﾒﾆｭｰ情報1, '') <> ''
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.FDBﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｼｽﾃﾑID, 0) <> 0
SQL;


		// デバイスタイプ判定「iPhone」がTrueの場合
		if($this->eqDeviceType(Device::IPHONE)){
			$sql .= ' AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ, 0) <> 0';
		}
		// デバイスタイプ判定「IPAD」がTrueの場合
		if($this->eqDeviceType(Device::IPAD)){
			$sql .= ' AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ, 0) <> 0';
		}
		// 接続端末がAndroid Tabletである場合
		if($this->eqDeviceType(Device::ANDROID_TABLET)){
			$sql .= ' AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ, 0) = 2';
		}
		// 接続端末がAndroid SmartPhoneである場合
		if($this->eqDeviceType(Device::ANDROID_PHONE)){
			$sql .= ' AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ, 0) = 2';
		}
		$sql .= <<< SQL
			 ORDER BY ISNULL(M_ﾒﾆｭｰ表示順.表示順, 99999)
			         ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.表示順
			         ,M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
SQL;
		$tabdata = $this->prepareWithData($sql)->selectArrayData();
		
		if(!$tabdata){
			return [];
		}
		
		$tabdata = Hash::combine($tabdata, '{n}.ﾒﾆｭｰ番号', '{n}');
		
		foreach($tabdata as &$tab){
			if($tab['機能ﾎﾟｰﾀﾙ存在ﾌﾗｸﾞ'] != 1){
				$tab['submenu'] = $this->indexGetTabMenuItems($tab['ﾒﾆｭｰ番号']);
				if(!$tab['submenu']){
					$tab = null;
				}
			}else{
				$tab['portal'] = ['link' => $tab['ﾒﾆｭｰ情報1'], 'text' => $tab['ｼｽﾃﾑ略称'].'ポータル'];
				$tab['submenu'] = $this->indexGetTabMenuItemsWithPortal($tab['ﾒﾆｭｰ番号']);
			}
		}
		$tabdata = array_filter($tabdata);
		
		return $tabdata;
	}
	
	private function indexGetTabMenuItems($itemId){
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT MNT_ｼｽﾃﾑ設定.ｱｲｺﾝ画像
			      ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			      ,M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID AS ｻﾌﾞID
			      ,ISNULL(M_ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰ.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰ名称,'') AS 名称
			      ,M_ﾒﾆｭｰ定義.表示順位
			      ,M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ
			      ,M_ﾒﾆｭｰ定義.LinkURL
			  FROM M_ﾒﾆｭｰ定義
			  LEFT JOIN (SELECT * FROM M_未使用PGﾒﾆｭｰ 
			              WHERE 企業CD = :comCd{$i}
			                AND ﾕｰｻﾞID =  :userId{$i} ) WK_未使用ﾒﾆｭｰ
			    ON M_ﾒﾆｭｰ定義.GPID = WK_未使用ﾒﾆｭｰ.GPID 
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID 
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID 
			   AND M_ﾒﾆｭｰ定義.LinkURL = WK_未使用ﾒﾆｭｰ.LinkURL
			  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
			    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			  LEFT JOIN M_ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰ
			    ON M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID = M_ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰ.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID
			  LEFT JOIN MNT_ｼｽﾃﾑ設定
			    ON M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｼｽﾃﾑID = MNT_ｼｽﾃﾑ設定.ｼｽﾃﾑID
			
			 WHERE M_ﾒﾆｭｰ定義.GPID = :userType{$i}
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = :itemId{$i}
			   AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
			   AND M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID <> 0

SQL;

		// 接続端末がTabletである場合
		if($this->eqDeviceType(Device::TABLET)){
			$sql .= 'AND M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄ起動区分 <> 9';
		}else{
			$sql .= 'AND M_ﾒﾆｭｰ定義.ｽﾏｰﾄﾌｫﾝ起動区分 <> 9';
		}
		
		$sql .= <<< SQL
			  ORDER BY M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.表示順位

SQL;
		
		$items = $this->prepareWithData($sql, compact('itemId'))->selectArrayData();
		
		$submenus = Hash::combine($items, '{n}.ｻﾌﾞID','{n}');
		
		foreach($submenus as $key => &$submenu){
			$submenu['items'] = Hash::extract($items, "{n}[ｻﾌﾞID={$key}]");
		}
		
		return $submenus;
	}
	private function indexGetTabMenuItemsWithPortal($itemId){
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT MNT_ｼｽﾃﾑ設定.ｱｲｺﾝ画像
			      ,M_ﾒﾆｭｰ定義.ｼｽﾃﾑﾒﾆｭｰID AS ｻﾌﾞID
			      ,ISNULL(MNT_ｼｽﾃﾑﾒﾆｭｰ設定.名称,'') AS 名称
			      ,M_ﾒﾆｭｰ定義.表示順位
			      ,M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ
			      ,M_ﾒﾆｭｰ定義.LinkURL
			      ,M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄ起動区分 
			      ,M_ﾒﾆｭｰ定義.ｽﾏｰﾄﾌｫﾝ起動区分
			  FROM M_ﾒﾆｭｰ定義
			  LEFT JOIN (SELECT * FROM M_未使用PGﾒﾆｭｰ 
			              WHERE 企業CD = :comCd{$i}
			                AND ﾕｰｻﾞID = :userId{$i} ) WK_未使用ﾒﾆｭｰ
			    ON M_ﾒﾆｭｰ定義.GPID = WK_未使用ﾒﾆｭｰ.GPID 
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID 
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID 
			   AND M_ﾒﾆｭｰ定義.LinkURL = WK_未使用ﾒﾆｭｰ.LinkURL
			  LEFT JOIN (SELECT DISTINCT GPID, ﾒﾆｭｰID, ｻﾌﾞﾒﾆｭｰID, LinkURL
			               FROM M_ﾒﾆｭｰ使用権限管理
			              WHERE 利用者区分 = :userType{$i}
			                AND 企業CD = :comCd{$i}
			                AND (CASE 店舗CD WHEN 0 THEN :brcCd{$i} ELSE 店舗CD END) = :brcCd{$i}
			             ) WK_ﾒﾆｭｰ使用権限管理
			    ON M_ﾒﾆｭｰ定義.GPID = WK_ﾒﾆｭｰ使用権限管理.GPID 
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = WK_ﾒﾆｭｰ使用権限管理.ﾒﾆｭｰID 
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = WK_ﾒﾆｭｰ使用権限管理.ｻﾌﾞﾒﾆｭｰID 
			   AND M_ﾒﾆｭｰ定義.LinkURL = WK_ﾒﾆｭｰ使用権限管理.LinkURL
			  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
			    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			  LEFT JOIN MNT_ｼｽﾃﾑ設定
			    ON M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｼｽﾃﾑID = MNT_ｼｽﾃﾑ設定.ｼｽﾃﾑID
			  LEFT JOIN MNT_ｼｽﾃﾑﾒﾆｭｰ設定
			    ON M_ﾒﾆｭｰ定義.ｼｽﾃﾑID = MNT_ｼｽﾃﾑﾒﾆｭｰ設定.ｼｽﾃﾑID
			   AND M_ﾒﾆｭｰ定義.ｼｽﾃﾑﾒﾆｭｰID = MNT_ｼｽﾃﾑﾒﾆｭｰ設定.ｼｽﾃﾑﾒﾆｭｰID
			  LEFT JOIN MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定
			    ON M_ﾒﾆｭｰ定義.ｼｽﾃﾑID = MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定.ｼｽﾃﾑID
			   AND M_ﾒﾆｭｰ定義.ｼｽﾃﾑﾒﾆｭｰID = MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定.ｼｽﾃﾑﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.ｼｽﾃﾑｻﾌﾞﾒﾆｭｰID = MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定.ｼｽﾃﾑｻﾌﾞﾒﾆｭｰID
			
			 WHERE M_ﾒﾆｭｰ定義.GPID = :userType{$i}
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = :itemId{$i}
			   AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
			   AND WK_ﾒﾆｭｰ使用権限管理.ﾒﾆｭｰID Is Null  
SQL;

		// 接続端末がTabletである場合
		if($this->eqDeviceType(Device::TABLET)){
			$sql .= 'AND M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄ起動区分 <> 9';
		}else{
			$sql .= 'AND M_ﾒﾆｭｰ定義.ｽﾏｰﾄﾌｫﾝ起動区分 <> 9';
		}
		
		$sql .= <<< SQL
		 ORDER BY ISNULL(MNT_ｼｽﾃﾑﾒﾆｭｰ設定.表示順,0)
		         ,M_ﾒﾆｭｰ定義.ｼｽﾃﾑﾒﾆｭｰID
		         ,ISNULL(MNT_ｼｽﾃﾑｻﾌﾞﾒﾆｭｰ設定.表示順,0)
		         ,M_ﾒﾆｭｰ定義.ｼｽﾃﾑｻﾌﾞﾒﾆｭｰID
		         ,M_ﾒﾆｭｰ定義.表示順位
SQL;
		$items = $this->prepareWithData($sql, compact('itemId'))->selectArrayData();
		$submenus = Hash::combine($items, '{n}.ｻﾌﾞID','{n}');
		
		array_walk($items, function(&$submenuItem){
			$isTimeRecorder = strpos($submenuItem ['LinkURL'], 'tbf230') !== false;
			$isPopup = $this->isTablet() ? ($submenuItem['ﾀﾌﾞﾚｯﾄ起動区分'] == 2) : ($submenuItem['ｽﾏｰﾄﾌｫﾝ起動区分'] == 2);
			$isPhp = strpos($submenuItem['LinkURL'], AspitPath::getBasePathOfPhp()) !== false;
			$addParam = $isPopup && (!$isTimeRecorder || $this->isSmartphone() || $isPhp);
			$submenuItem['LinkURL'] .= $addParam ? (strpos($submenuItem['LinkURL'], '?') === false ? '?' : '&' ).($isPhp ? 'popup=1' : 'hidStartMode=2') : '';
			$submenuItem['isPopUp'] = $isPopup;
			$submenuItem['isTimeRecorder'] = $isTimeRecorder && !$this->isSmartphone();
			$submenuItem['isPost'] = $isTimeRecorder && !$isPhp;
		});
		
		foreach($submenus as $key => &$submenu){
			$submenu['items'] = Hash::extract($items, "{n}[ｻﾌﾞID={$key}]");
		}
		
		return $submenus;
	}
	
	
	/**
	 * ログオン履歴の使用有無を返す
	 * @return string
	 */
	public function indexGetUseLogonHistry() :string {
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT ﾛｸﾞｲﾝ履歴使用区分
			  FROM M_ユーザ
			 WHERE M_ユーザ.企業CD = :comCd{$i}
			   AND M_ユーザ.店舗CD = :brcCd{$i}
			   AND M_ユーザ.ﾕｰｻﾞID = :userId{$i}
SQL;

		return $this->prepareWithData($sql)->selectFirstData() == 0;
	}


	/**
	 * ユーザスイッチング切替中のユーザを取得する
	 * @return string
	 */
	public function afGetSwitchUser() {
		$i = new CountUpIdx();
		
		$sql = <<< SQL
			SELECT COUNT(*)
			  FROM PO_スイッチング状況管理
			 WHERE PO_スイッチング状況管理.AspitID = :aspitId{$i}
SQL;

	    	return  $this->prepareWithData($sql)->selectFirstData();

	}


	/**
	 * お客様情報を更新可能か返す
	 * @return boolean
	 */
	public function indexIsUpdatableUserData() {
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT お客様情報更新
  FROM M_ユーザ
 WHERE M_ユーザ.企業CD = :comCd{$i}
   AND M_ユーザ.店舗CD = :brcCd{$i}
   AND M_ユーザ.ﾕｰｻﾞID = :userId{$i}
SQL;
		return in_array($this->prepareWithData($sql)->selectFirstData(),['1','2']);

	}

	/**
	 * 緊急連絡先が登録されているかを返す
	 * 要録不要の場合true
	 * @return bool
	 */
	public function indexGetKinkyuRenrakusakiExist() : bool{
		$i = new CountUpIdx();

		if($this->isUserType(UserType::SHIIRE)){
			$sql = <<< SQL
				SELECT FAX1
				  FROM M_緊急連絡先_取引先
				 WHERE M_緊急連絡先_取引先.企業CD = :comCd{$i}
SQL;
			if($this->data['brcCd'] == 0){
				$sql .= <<< SQL
				   AND (M_緊急連絡先_取引先.枝 = 0
				     OR M_緊急連絡先_取引先.枝 IS NULL)
SQL;
			}else{
				$sql .= "   AND M_緊急連絡先_取引先.枝 = :brcCd{$i}";
			}
			return (bool)(array_filter($this->prepareWithData($sql)->selectArrayData()[0] ?? []));
		}
		if($this->isUserType(UserType::HONBU, UserType::TENPO)){
			$sql = <<< SQL
				SELECT FAX
				  FROM M_緊急連絡先_企業
				 WHERE M_緊急連絡先_企業.企業CD = :comCd{$i}
				   AND M_緊急連絡先_企業.店舗CD = :brcCd{$i}
SQL;
			return (bool)(array_filter($this->prepareWithData($sql)->selectArrayData()[0] ?? []));
		}
		if($this->isUserType(UserType::MAKER)){
			$sql = <<< SQL
				SELECT FAX
				  FROM M_緊急連絡先_ﾒｰｶｰ
				 WHERE M_緊急連絡先_ﾒｰｶｰ.ASPITﾒｰｶｰCD = :comCd{$i}
SQL;
			return (bool)(array_filter($this->prepareWithData($sql)->selectArrayData()[0] ?? []));
		}

		return true;
	}
	/**
	 * 一覧の表示情報を返す
	 *
	 * @param array GetPortalcontrolの戻り値
	 * @return array
	 */
	public function commonGetItiranInfo($portalControl):array {
		$i = new CountUpIdx();
		$sql = <<< SQL
			SELECT 表示行数_社内掲示板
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
			  FROM PO_企業ﾎﾟｰﾀﾙ設定
			 WHERE 企業CD = :comCd{$i}
			   AND 企業区分 = :kubun{$i}
SQL;
		try {
			return $this->prepareWithData($sql)->selectFirstRow();
		}catch (AspitNoRecordException $e){
			return [
				'表示行数_社内掲示板'          => $portalControl['ｲﾝﾄﾗ表示件数']
				,'表示行数_社外掲示板_自投稿'  => $portalControl['掲示板表示件数']
				,'表示行数_社外掲示板_仕入先'  => $portalControl['掲示板表示件数']
				,'表示行数_社外掲示板_FC企業'  => $portalControl['掲示板表示件数']
				,'表示行数_社外掲示板_外食企業'=> $portalControl['掲示板表示件数']
				,'表示行数_社外掲示板_ﾒｰｶｰ'    => $portalControl['掲示板表示件数']
				,'表示行数_社外掲示板_取引先'  => $portalControl['掲示板表示件数']
				,'表示順_未処理ﾃﾞｰﾀ'           => 1
				,'表示順_社外掲示板'           => 2
				,'表示順_社内掲示板'           => 3
				,'表示順_ASPITからのお知らせ'  => 4
			];
		}
	}

	/**
	 * ポータル情報を取得する
	 * @return array
	 */
	public function commonGetPortalcontrol() : array{
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT NEW表示期間
			      ,お知らせ表示件数
			      ,掲示板表示件数
			      ,ｲﾝﾄﾗ表示件数
			  FROM M_ﾎﾟｰﾀﾙｺﾝﾄﾛｰﾙ
			 WHERE REC_KEY = 1
SQL;
		return $this->prepare($sql)->selectFirstRow();
	}

	/**
	 * 社外掲示板(自投稿)の一覧情報を取得する
	 * @return array
	 */
	public function indexGetBbsList(){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT PO_掲示板新規_社外.投稿番号
			      ,PO_掲示板新規_社外.重要ﾌﾗｸﾞ
			      ,PO_掲示板新規_社外.更新日付
			      ,PO_掲示板新規_社外.添付ﾌﾗｸﾞ
			      ,PO_掲示板新規_社外.掲載期間開始日
			      ,M_投稿先名称.投稿先名称
			      ,ISNULL(M_回答待ち.投稿番号 ,'0')  AS ｱｲｺﾝ判定
			      ,PO_掲示板新規_社外.ﾀｲﾄﾙ
			      ,ISNULL(TBL_掲示板回答.回答数, 0) AS 回答数
			      ,ISNULL(TBL_未読回答.未読回答数, 0) AS 未読回答数
			  FROM (SELECT *
			          FROM PO_掲示板新規_社外
			         WHERE 企業区分 = :kubun{$i}
			           AND 企業CD = :comCd{$i}
			           AND 店舗CD = :brcCd{$i}
			           AND 掲載期間開始日 <= :sysDate{$i}
			           AND 掲載期間終了日 >= :sysDate{$i}
			       ) PO_掲示板新規_社外
			  LEFT JOIN
			       (
			        SELECT PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号
			          FROM PO_掲示板ｽﾃｰﾀｽ_社外
			          LEFT JOIN PO_掲示板新規_社外
			            ON PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号 = PO_掲示板新規_社外.投稿番号
			         WHERE PO_掲示板新規_社外.要回答ﾌﾗｸﾞ = 1
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.連番 = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.回答ﾌﾗｸﾞ = 0
			           AND ( ISNULL(PO_掲示板新規_社外.回答期限日, '') = ''
			                 OR
			                 PO_掲示板新規_社外.回答期限日 >= :sysDate{$i})
			         UNION
			        SELECT PO_掲示板回答_社外.投稿番号
			          FROM PO_掲示板回答_社外
			          LEFT JOIN PO_掲示板新規_社外
			            ON  PO_掲示板回答_社外.投稿番号 = PO_掲示板新規_社外.投稿番号
			         WHERE PO_掲示板回答_社外.回答元企業区分 = :kubun{$i}
			           AND PO_掲示板回答_社外.回答元企業CD = :comCd{$i}
			           AND PO_掲示板回答_社外.回答元店舗CD = :brcCd{$i}
			           AND PO_掲示板回答_社外.要回答ﾌﾗｸﾞ = 1
			           AND PO_掲示板回答_社外.回答ﾌﾗｸﾞ = 0
			           AND ( ISNULL(PO_掲示板新規_社外.回答期限日, '') = ''
			              OR PO_掲示板新規_社外.回答期限日 >= :sysDate{$i})
			       ) M_回答待ち
			    ON PO_掲示板新規_社外.投稿番号 = M_回答待ち.投稿番号
			  LEFT JOIN
			       (
			        SELECT M_投稿先名称.投稿番号
			             , 投稿先名称 + CASE WHEN 投稿先件数 = 1 THEN ' へ' ELSE '（他）へ' END 投稿先名称
			          FROM (
			                SELECT ROW_NUMBER() OVER(PARTITION BY PO_掲示板投稿先_社外.投稿番号
			                                             ORDER BY M_投稿先名称.企業区分
			                                                    , M_投稿先名称.企業CD DESC
			                                                    , M_投稿先名称.店舗CD DESC) 優先順位
			                     , PO_掲示板投稿先_社外.*
			                     , M_投稿先名称.*
			                  FROM PO_掲示板投稿先_社外
			                 INNER JOIN
			                      (SELECT *
			                         FROM PO_掲示板新規_社外
			                        WHERE 企業区分 = :kubun{$i}
			                          AND 企業CD = :comCd{$i}
			                          AND 店舗CD = :brcCd{$i}
			                          AND 掲載期間開始日 <= :sysDate{$i}
			                          AND 掲載期間終了日 >= :sysDate{$i}
			                      ) PO_掲示板新規_社外
			                    ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号
			                  LEFT JOIN
			                      (
SQL;
		if($this->isUserType(UserType::SHIIRE)){
			$sql .= <<< SQL
			                         SELECT 3 AS 企業区分,999999999 企業CD,99999 店舗CD,'全外食企業様' 投稿先名称
			                         UNION
			                         SELECT 3 AS 企業区分,M_企業.企業CD,99999 店舗CD,M_企業.企業略称 投稿先名称
			                           FROM M_企業
			                         UNION
			                         SELECT 3 AS 企業区分,M_企業.企業CD,M_店舗.店舗CD,M_企業.企業略称 + M_店舗.店舗名称 投稿先名称
			                           FROM M_企業
			                          INNER JOIN M_店舗
			                             ON M_企業.企業CD = M_店舗.企業CD
			                         UNION
			                         SELECT 6 AS 企業区分,999999999 企業CD,99999 店舗CD,'全メーカー様' 投稿先名称
			                         UNION
			                         SELECT 6 AS 企業区分,M_ﾒｰｶｰ.ASPITﾒｰｶｰCD 企業CD,0 店舗CD,M_ﾒｰｶｰ.ﾒｰｶｰ名称 投稿先名称
			                           FROM M_ﾒｰｶｰ
SQL;
		}elseif ($this->isUserType(UserType::HONBU, UserType::SVR)){
			$sql .= <<< SQL
			                         SELECT 2 AS 企業区分,999999999 企業CD,99999 店舗CD,'全仕入先様' 投稿先名称
			                         UNION
			                         SELECT 2 AS 企業区分,M_仕入先.仕入先CD,99999 店舗CD,M_仕入先.仕入先略称 + '(全営業所)' 投稿先名称
			                           FROM M_仕入先
			                         UNION
			                         SELECT 2 AS 企業区分,M_仕入先.仕入先CD,M_仕入先営業所.営業所CD 店舗CD,M_仕入先.仕入先略称 + M_仕入先営業所.営業所名称 投稿先名称
			                           FROM  M_仕入先
			                          INNER JOIN M_仕入先営業所
			                             ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD
			                         UNION
			                         SELECT 2 AS 企業区分,M_仕入先.仕入先CD,0 店舗CD,M_仕入先.仕入先略称 投稿先名称
			                           FROM M_仕入先
			                         UNION
			                         SELECT 3 AS 企業区分,999999999 企業CD,99999 店舗CD,'全FC企業様' 投稿先名称
			                         UNION
			                         SELECT 3 AS 企業区分,M_企業.企業CD,99999 店舗CD,M_企業.企業略称 投稿先名称
			                           FROM M_企業
			                         UNION
			                         SELECT 3 AS 企業区分,M_企業.企業CD,M_店舗.店舗CD,M_企業.企業略称 + M_店舗.店舗名称 投稿先名称
			                           FROM M_企業
			                          INNER JOIN M_店舗
			                             ON M_企業.企業CD = M_店舗.企業CD
SQL;
		}elseif ($this->isUserType(UserType::TENPO)){
			$sql .= <<< SQL
			                         SELECT 2 AS 企業区分,999999999 企業CD,99999 店舗CD,'全仕入先様' 投稿先名称
			                         UNION
			                         SELECT 2 AS 企業区分,M_仕入先.仕入先CD,99999 店舗CD,M_仕入先.仕入先略称 + '(全営業所)' 投稿先名称
			                           FROM M_仕入先
			                         UNION
			                         SELECT 2 AS 企業区分,M_仕入先.仕入先CD,M_仕入先営業所.営業所CD 店舗CD,M_仕入先.仕入先略称 + M_仕入先営業所.営業所名称 投稿先名称
			                           FROM M_仕入先
			                          INNER JOIN M_仕入先営業所
			                             ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD
			                         UNION
			                         SELECT 2 AS 企業区分,M_仕入先.仕入先CD,0 店舗CD,M_仕入先.仕入先略称 投稿先名称
			                           FROM M_仕入先
SQL;
		}elseif ($this->isUserType(UserType::MAKER)){
			$sql .= <<< SQL
			                         SELECT 2 AS 企業区分,999999999 企業CD,99999 店舗CD,'全取引先様' 投稿先名称
			                         UNION
			                         SELECT 2 AS 企業区分,M_仕入先.仕入先CD,99999 店舗CD,M_仕入先.仕入先略称 + '(全営業所)' 投稿先名称
			                           FROM M_仕入先
			                         UNION
			                         SELECT 2 AS 企業区分,M_仕入先.仕入先CD,M_仕入先営業所.営業所CD 店舗CD,M_仕入先.仕入先略称 + M_仕入先営業所.営業所名称 投稿先名称
			                           FROM M_仕入先
			                          INNER JOIN M_仕入先営業所
			                             ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD
			                         UNION
			                         SELECT 2 AS 企業区分,M_仕入先.仕入先CD,0 店舗CD,M_仕入先.仕入先略称 投稿先名称
			                           FROM M_仕入先
SQL;
		//TODO: 【テストができないので力業の回避】
		}elseif ($this->isUserType(UserType::SEIKYU_ONLY)){
			$sql .= <<< SQL
			                         SELECT 2 AS 企業区分,999999999 企業CD,99999 店舗CD,'全取引先様' 投稿先名称
SQL;
		}
		$sql .= <<< SQL
			                      ) AS M_投稿先名称
			                    ON PO_掲示板投稿先_社外.投稿先企業区分 = M_投稿先名称.企業区分
			                   AND PO_掲示板投稿先_社外.投稿先企業CD = M_投稿先名称.企業CD
			                   AND PO_掲示板投稿先_社外.投稿先店舗CD = M_投稿先名称.店舗CD
			               ) M_投稿先名称
			          LEFT JOIN
			              (
			               SELECT 投稿番号, COUNT(投稿番号) 投稿先件数
			                 FROM PO_掲示板投稿先_社外
			                GROUP BY 投稿番号
			              ) M_投稿先件数
			            ON M_投稿先名称.投稿番号 = M_投稿先件数.投稿番号
			         WHERE 優先順位 = 1
			       ) M_投稿先名称
			    ON PO_掲示板新規_社外.投稿番号 = M_投稿先名称.投稿番号
			  LEFT JOIN
			      (SELECT PO_掲示板回答_社外.投稿番号
			             ,COUNT(PO_掲示板回答_社外.投稿番号) AS 回答数
			         FROM PO_掲示板回答_社外
			        WHERE PO_掲示板回答_社外.回答対象連番 = 0
			        GROUP BY PO_掲示板回答_社外.投稿番号
			      ) AS TBL_掲示板回答
			   ON PO_掲示板新規_社外.投稿番号 = TBL_掲示板回答.投稿番号
			  LEFT JOIN
			      (SELECT PO_掲示板回答_社外.投稿番号
			             ,COUNT(PO_掲示板回答_社外.投稿番号) AS 未読回答数
			         FROM PO_掲示板回答_社外
			         LEFT JOIN
			              (SELECT DISTINCT
			                      投稿番号
			                    , 連番
			                 FROM PO_掲示板ｽﾃｰﾀｽ_社外
			                WHERE PO_掲示板ｽﾃｰﾀｽ_社外.連番 <> 0
			                  AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :kubun{$i}
			                  AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comCd{$i}
			                  AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brcCd{$i}
			                  AND PO_掲示板ｽﾃｰﾀｽ_社外.既読ﾌﾗｸﾞ       = 1
			              ) TBL_既読回答
			           ON PO_掲示板回答_社外.投稿番号       = TBL_既読回答.投稿番号
			          AND PO_掲示板回答_社外.連番           = TBL_既読回答.連番
			        WHERE TBL_既読回答.投稿番号 Is Null
			          AND PO_掲示板回答_社外.回答先企業区分 = :kubun{$i}
			          AND PO_掲示板回答_社外.回答先企業CD   = :comCd{$i}
			          AND PO_掲示板回答_社外.回答先店舗CD   = :brcCd{$i}
			        GROUP BY PO_掲示板回答_社外.投稿番号
			      ) AS TBL_未読回答
			   ON PO_掲示板新規_社外.投稿番号 = TBL_未読回答.投稿番号
			  ORDER BY PO_掲示板新規_社外.掲載期間開始日 DESC
			         , PO_掲示板新規_社外.更新日付 DESC
SQL;
		return $this->prepareWithData($sql)->selectArrayData();
	}

	/**
	 * 社外掲示板一覧を表示するか返す(外食企業)
	 * @return bool
	 */
	public function indexGetIsViewBbsGaisyoku():bool{
		if(!$this->isUserType(UserType::SHIIRE)){
			return false;
		}
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT M_企業仕入先.企業CD
			  FROM M_企業仕入先
			 INNER JOIN M_企業選択
			    ON M_企業仕入先.企業CD = M_企業選択.企業CD
			   AND M_企業仕入先.仕入先CD = M_企業選択.仕入先CD
			 WHERE M_企業仕入先.仕入先CD = :comCd{$i}
SQL;
		return $this->prepareWithData($sql)->selectExistData();
	}

	/**
	 * 社外掲示板一覧を表示するか返す(メーカー)
	 * @return bool
	 */
	 public function indexGetIsViewBbsMaker():bool{
		if(!$this->isUserType(UserType::SHIIRE)){
			return false;
		}
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT 関連仕入先CD
			  FROM M_ﾒｰｶｰ仕入先
			 WHERE 関連仕入先CD = :comCd{$i}
SQL;
		return $this->prepareWithData($sql)->selectExistData();
	}

	/**
	 * 社外掲示板一覧を表示するか返す(FC)
	 * @return bool
	 */
	public function indexGetBbsTorihikisakiFcKigyo():bool{
		if($this->isUserType(UserType::TENPO)){
			return true;
		}
		if(!$this->isUserType(UserType::HONBU)){
			return false;
		}
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT 企業CD
			  FROM M_店舗
			 WHERE ( FCｵｰﾅｰ企業CD = :comCd{$i}
			      OR FCｻﾞｰ企業CD = :comCd{$i}
			       )
			    OR ( 企業CD = :comCd{$i}
			     AND( FCｵｰﾅｰ企業CD <> 0
			       OR FCｻﾞｰ企業CD <> 0
			        )
			       )
SQL;
		return $this->prepareWithData($sql)->selectExistData();
	}

	/**
	 * 社外掲示板一覧を表示するか返す(仕入)
	 * @return bool
	 */
	public function indexGetBbsTorihikisakiShiire():bool{
		if(!$this->isUserType(UserType::HONBU, UserType::TENPO)){
			return false;
		}
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT M_企業仕入先.企業CD
			  FROM M_企業仕入先
			 INNER JOIN M_企業選択
			    ON M_企業仕入先.企業CD = M_企業選択.企業CD
			   AND M_企業仕入先.仕入先CD = M_企業選択.仕入先CD
			 WHERE M_企業仕入先.企業CD = :comCd{$i}
SQL;
		return $this->prepareWithData($sql)->selectExistData();
	}



	/**
	 * 社外掲示板一覧を表示するか返す(取引先)
	 * @return bool
	 */
	public function indexGetBbsTorihikisaki():bool{
		if(!$this->isUserType(UserType::MAKER)){
			return false;
		}
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT AspitﾒｰｶｰCD
			  FROM M_ﾒｰｶｰ仕入先
			 WHERE AspitﾒｰｶｰCD = :comCd{$i}
SQL;
		return $this->prepareWithData($sql)->selectExistData();
	}

	/**
	 * 外食企業の社外掲示板を取得する
	 * @return array
	 */
	public function indexGetBbsListGaisyoku():array{
		$i = new CountUpIdx();
		$sql = '';
		if($this->data['brcCd'] == 0){
			$sql = <<< SQL
		        SELECT 3               AS 企業区分
		              ,M_企業.企業CD   AS 企業CD
		              ,M_店舗.店舗CD   AS 店舗CD
		              ,M_企業.企業略称 AS 企業名称
		              ,M_店舗.店舗名称 AS 店舗名称
		          FROM M_企業選択
		         INNER JOIN
		               M_企業仕入先
		            ON M_企業選択.企業CD   = M_企業仕入先.企業CD
		           AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD
		         INNER JOIN
		               M_企業
		            ON M_企業仕入先.企業CD = M_企業.企業CD
		         INNER JOIN
		               M_店舗
		            ON M_企業.企業CD = M_店舗.企業CD
		         WHERE M_企業選択.仕入先CD = :comCd{$i}
		           AND M_店舗.店舗区分 = 1
		         UNION
		        SELECT 3               AS 企業区分
		              ,M_企業.企業CD   AS 企業CD
		              ,M_店舗.店舗CD   AS 店舗CD
		              ,M_企業.企業略称 AS 企業名称
		              ,M_店舗.店舗名称 AS 店舗名称
		          FROM M_企業選択
		         INNER JOIN
		               M_企業仕入先
		            ON M_企業選択.企業CD   = M_企業仕入先.企業CD
		           AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD
		         INNER JOIN
		               M_店舗仕入先選択
		            ON M_企業仕入先.企業CD   = M_店舗仕入先選択.企業CD
		           AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD
		         INNER JOIN
		               M_企業
		            ON M_企業仕入先.企業CD = M_企業.企業CD
		         INNER JOIN
		               M_店舗
		            ON M_企業.企業CD = M_店舗.企業CD
		           AND M_店舗仕入先選択.店舗CD = M_店舗.店舗CD
		         WHERE M_企業選択.仕入先CD = :comCd{$i}
		           AND M_店舗.店舗区分 <> 1
SQL;
		}else{
			$sql = <<< SQL
		        SELECT 3               AS 企業区分
		             , M_企業.企業CD   AS 企業CD
		             , M_店舗.店舗CD   AS 店舗CD
		             , M_企業.企業略称 AS 企業名称
		             , M_店舗.店舗名称 AS 店舗名称
		          FROM M_企業選択
		         INNER JOIN
		               M_企業仕入先
		            ON M_企業選択.企業CD   = M_企業仕入先.企業CD
		           AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD
		         INNER JOIN
		               M_仕入先営業所
		            ON M_企業選択.仕入先CD = M_仕入先営業所.仕入先CD
		         INNER JOIN
		               M_仕入先営業所設定
		            ON M_仕入先営業所.仕入先CD = M_仕入先営業所設定.仕入先CD
		           AND M_仕入先営業所.営業所CD = M_仕入先営業所設定.営業所CD
		         INNER JOIN
		               M_店舗仕入先選択
		            ON M_仕入先営業所設定.企業CD   = M_店舗仕入先選択.企業CD
		           AND M_仕入先営業所設定.仕入先CD = M_店舗仕入先選択.仕入先CD
		           AND M_仕入先営業所設定.店舗CD   = M_店舗仕入先選択.店舗CD
		         INNER JOIN
		               M_企業
		            ON M_企業選択.企業CD = M_企業.企業CD
		         INNER JOIN
		               M_店舗
		            ON M_企業.企業CD = M_店舗.企業CD
		           AND M_仕入先営業所設定.店舗CD = M_店舗.店舗CD
		         WHERE M_企業選択.仕入先CD = :comCd{$i}
		           AND M_仕入先営業所設定.営業所CD = :brcCd{$i}
		         UNION
		        SELECT 3               AS 企業区分
		             , M_企業.企業CD   AS 企業CD
		             , M_店舗.店舗CD   AS 店舗CD
		             , M_企業.企業略称 AS 企業名称
		             , M_店舗.店舗名称 AS 店舗名称
		          FROM M_企業選択
		         INNER JOIN
		               M_企業仕入先
		            ON M_企業選択.企業CD = M_企業仕入先.企業CD
		           AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD
		         INNER JOIN
		               M_企業
		            ON M_企業仕入先.企業CD = M_企業.企業CD
		         INNER JOIN
		               M_店舗
		            ON M_企業.企業CD = M_店舗.企業CD
		         WHERE M_企業選択.仕入先CD = :comCd{$i}
		           AND M_店舗.店舗区分 = 1
SQL;
		}
		$sql = $this->getBbsListSqlStart($i).$sql.$this->getBbsListSqlEnd($i);

		return $this->prepareWithData($sql)->selectArrayData();
	}

	/**
	 * メーカーの社外掲示板を取得する
	 * @return array
	 */
	public function indexGetBbsListMaker():array{
		$i = new CountUpIdx();
		$sql = <<< SQL
	        SELECT 6                  AS 企業区分
	             , M_ﾒｰｶｰ.ASPITﾒｰｶｰCD AS 企業CD
	             , 0                  AS 店舗CD
	             , M_ﾒｰｶｰ.ﾒｰｶｰ名称    AS 企業名称
	             , ''                 AS 店舗名称
	          FROM M_ﾒｰｶｰ仕入先
	         INNER JOIN
	               M_ﾒｰｶｰ
	            ON M_ﾒｰｶｰ仕入先.ASPITﾒｰｶｰCD = M_ﾒｰｶｰ.ASPITﾒｰｶｰCD
	         WHERE M_ﾒｰｶｰ仕入先.関連仕入先CD = :comCd{$i}
SQL;
		$sql = $this->getBbsListSqlStart($i).$sql.$this->getBbsListSqlEnd($i);

		return $this->prepareWithData($sql)->selectArrayData();
	}

	/**
	 * FC企業の社外掲示板を取得する
	 * @return array
	 */
	public function indexGetBbsListFc():array{
		$i = new CountUpIdx();
		$sql = <<< SQL
	        SELECT 3               AS 企業区分
	             , M_企業.企業CD   AS 企業CD
	             , M_店舗.店舗CD   AS 店舗CD
	             , M_企業.企業略称 AS 企業名称
	             , M_店舗.店舗名称 AS 店舗名称
	          FROM M_企業
	         INNER JOIN
	               M_店舗
	            ON M_企業.企業CD = M_店舗.企業CD
	         WHERE M_店舗.店舗区分 = 1
	           AND M_企業.企業CD IN (SELECT M_店舗.企業CD
	                                   FROM M_店舗
	                                  WHERE M_店舗.FCｵｰﾅｰ企業CD = :comCd{$i}
	                                     OR M_店舗.FCｻﾞｰ企業CD = :comCd{$i}
	                                  UNION
	                                 SELECT M_店舗.FCｵｰﾅｰ企業CD
	                                   FROM M_店舗
	                                  WHERE M_店舗.企業CD = :comCd{$i}
	                                  UNION
	                                 SELECT M_店舗.FCｻﾞｰ企業CD
	                                   FROM M_店舗
	                                  WHERE M_店舗.企業CD = :comCd{$i}
	                                )
SQL;
		$sql = $this->getBbsListSqlStart($i).$sql.$this->getBbsListSqlEnd($i);

		return $this->prepareWithData($sql)->selectArrayData();
	}

	/**
	 * 仕入先の社外掲示板を取得する
	 * @return array
	 */
	public function indexGetBbsListShiire():array{
		$i = new CountUpIdx();
		$sql = '';

		if($this->isUserType(UserType::HONBU)){
		$sql .= <<< SQL
	        SELECT 2                   AS 企業区分
	             , M_仕入先.仕入先CD   AS 企業CD
	             , 0                   AS 店舗CD
	             , M_仕入先.仕入先略称 AS 企業名称
	             , ''                  AS 店舗名称
	          FROM M_企業選択
	         INNER JOIN
	               M_企業仕入先
	            ON M_企業選択.企業CD   = M_企業仕入先.企業CD
	           AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD
	         INNER JOIN
	               M_仕入先
	            ON M_企業仕入先.仕入先CD = M_仕入先.仕入先CD
	         WHERE M_企業選択.企業CD = :comCd{$i}
	         UNION
	        SELECT 2                         AS 企業区分
	             , M_仕入先.仕入先CD         AS 企業CD
	             , M_仕入先営業所.営業所CD   AS 店舗CD
	             , M_仕入先.仕入先略称       AS 企業名称
	             , M_仕入先営業所.営業所名称 AS 店舗名称
	          FROM M_企業選択
	         INNER JOIN
	               M_企業仕入先
	            ON M_企業選択.企業CD   = M_企業仕入先.企業CD
	           AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD
	         INNER JOIN
	               M_仕入先
	            ON M_企業仕入先.仕入先CD = M_仕入先.仕入先CD
	         INNER JOIN
	               M_仕入先営業所
	            ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD
	         WHERE M_企業選択.企業CD = :comCd{$i}
SQL;
		}elseif($this->isUserType(UserType::TENPO)){
			$sql = <<< SQL
	        SELECT 2                   AS 企業区分
	             , M_仕入先.仕入先CD   AS 企業CD
	             , 0                   AS 店舗CD
	             , M_仕入先.仕入先略称 AS 企業名称
	             , ''                  AS 店舗名称
	          FROM M_企業選択
	         INNER JOIN
	               M_企業仕入先
	            ON M_企業選択.企業CD   = M_企業仕入先.企業CD
	           AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD
	         INNER JOIN
	               M_店舗仕入先選択
	            ON M_企業仕入先.企業CD   = M_店舗仕入先選択.企業CD
	           AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD
	         INNER JOIN
	               M_仕入先
	            ON M_店舗仕入先選択.仕入先CD = M_仕入先.仕入先CD
	          LEFT JOIN
	               M_仕入先営業所設定
	            ON M_店舗仕入先選択.企業CD   = M_仕入先営業所設定.企業CD
	           AND M_店舗仕入先選択.仕入先CD = M_仕入先営業所設定.仕入先CD
	           AND M_店舗仕入先選択.店舗CD   = M_仕入先営業所設定.店舗CD
	         WHERE M_店舗仕入先選択.企業CD = :comCd{$i}
	           AND M_店舗仕入先選択.店舗CD = :brcCd{$i}
	         UNION
	        SELECT 2                         AS 企業区分
	             , M_仕入先.仕入先CD         AS 企業CD
	             , M_仕入先営業所.営業所CD   AS 店舗CD
	             , M_仕入先.仕入先略称       AS 企業名称
	             , M_仕入先営業所.営業所名称 AS 店舗名称
	          FROM M_企業選択
	         INNER JOIN
	               M_企業仕入先
	            ON M_企業選択.企業CD   = M_企業仕入先.企業CD
	           AND M_企業選択.仕入先CD = M_企業仕入先.仕入先CD
	         INNER JOIN
	               M_店舗仕入先選択
	            ON M_企業仕入先.企業CD   = M_店舗仕入先選択.企業CD
	           AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD
	         INNER JOIN
	               M_仕入先営業所設定
	            ON M_店舗仕入先選択.企業CD   = M_仕入先営業所設定.企業CD
	           AND M_店舗仕入先選択.仕入先CD = M_仕入先営業所設定.仕入先CD
	           AND M_店舗仕入先選択.店舗CD   = M_仕入先営業所設定.店舗CD
	         INNER JOIN
	               M_仕入先
	            ON M_仕入先営業所設定.仕入先CD = M_仕入先.仕入先CD
	         INNER JOIN
	               M_仕入先営業所
	            ON M_仕入先.仕入先CD = M_仕入先営業所.仕入先CD
	           AND M_仕入先営業所設定.営業所CD = M_仕入先営業所.営業所CD
	         WHERE M_店舗仕入先選択.企業CD = :comCd{$i}
	           AND M_店舗仕入先選択.店舗CD = :brcCd{$i}
SQL;

		}
		$sql = $this->getBbsListSqlStart($i).$sql.$this->getBbsListSqlEnd($i);

		return $this->prepareWithData($sql)->selectArrayData();
	}
	/**
	 * 取引先の社外掲示板を取得すr
	 * @return array
	 */
	public function indexGetBbsListTorihikisaki():array{
		$i = new CountUpIdx();
		$sql = <<< SQL
	        SELECT 2                   AS 企業区分
	             , M_仕入先.仕入先CD   AS 企業CD
	             , 0                   AS 店舗CD
	             , M_仕入先.仕入先略称 AS 企業名称
	             , ''                  AS 店舗名称
	          FROM M_ﾒｰｶｰ仕入先
	         INNER JOIN
	               M_仕入先
	            ON M_ﾒｰｶｰ仕入先.関連仕入先CD = M_仕入先.仕入先CD
	         WHERE M_ﾒｰｶｰ仕入先.AspitﾒｰｶｰCD = :comCd{$i}
	         UNION
	        SELECT 2                         AS 企業区分
	             , M_仕入先.仕入先CD         AS 企業CD
	             , M_仕入先営業所.営業所CD   AS 店舗CD
	             , M_仕入先.仕入先略称       AS 企業名称
	             , M_仕入先営業所.営業所名称 AS 店舗名称
	          FROM M_ﾒｰｶｰ仕入先
	         INNER JOIN
	               M_仕入先営業所
	            ON M_ﾒｰｶｰ仕入先.関連仕入先CD = M_仕入先営業所.仕入先CD
	         INNER JOIN
	               M_仕入先
	            ON M_仕入先営業所.仕入先CD = M_仕入先.仕入先CD
	         WHERE M_ﾒｰｶｰ仕入先.AspitﾒｰｶｰCD = :comCd{$i}
SQL;
		$sql = $this->getBbsListSqlStart($i).$sql.$this->getBbsListSqlEnd($i);

		return $this->prepareWithData($sql)->selectArrayData();
	}
	/**
	 * 社内掲示板情報を取得する
	 * @return array
	 */
	public function indexGetBbsIntraList():array{
		$i = new CountUpIdx();

		//TODO: 【テストができないので力業の回避】 if($this->isUserType(UserType::ASPIT, UserType::SVR)){
		if($this->isUserType(UserType::ASPIT, UserType::SVR, UserType::SEIKYU_ONLY)){
			return [];
		}

		$sql = <<< SQL
			SELECT *
			  FROM (
			        SELECT PO_掲示板新規_社内.投稿番号
			              ,PO_掲示板新規_社内.重要ﾌﾗｸﾞ
			              ,PO_掲示板新規_社内.更新日付
			              ,PO_掲示板新規_社内.添付ﾌﾗｸﾞ
			              ,PO_掲示板新規_社内.掲載期間開始日
			              ,M_投稿先名称.投稿先名称
			              ,IsNull(M_回答待ち.投稿番号,'0') As ｱｲｺﾝ判定
			              ,PO_掲示板新規_社内.ﾀｲﾄﾙ
			              ,'' As ﾒｰﾙｱﾄﾞﾚｽ
			              ,1 As 自投稿ﾌﾗｸﾞ
			              ,0 AS 未読投稿数
			              ,0 AS 未読投稿数ｽﾃｰﾀｽ有
			              ,ISNULL(TBL_未読回答.未読回答数, 0) AS 未読回答数
			              ,ISNULL(TBL_掲示板回答.回答数, 0) AS 回答数
			              ,PO_掲示板ﾏｽﾀ_社内.掲示板名称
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
			          LEFT JOIN PO_掲示板ﾏｽﾀ_社内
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
			              ,IsNull(M_未回答.投稿番号, '0') AS ｱｲｺﾝ判定
			              ,PO_掲示板新規_社内.ﾀｲﾄﾙ
			              ,PO_掲示板新規_社内.ﾒｰﾙｱﾄﾞﾚｽ
			              ,0 自投稿ﾌﾗｸﾞ
			              ,ISNULL(TBL_未読投稿.未読投稿数, 0) AS 未読投稿数
			              ,ISNULL(TBL_未読投稿.未読投稿数ｽﾃｰﾀｽ有, 0) AS 未読投稿数ｽﾃｰﾀｽ有
			              ,ISNULL(TBL_未読回答.未読回答数, 0) AS 未読回答数
			              ,ISNULL(TBL_掲示板回答.回答数, 0) AS 回答数
			              ,PO_掲示板ﾏｽﾀ_社内.掲示板名称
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
			          LEFT JOIN PO_掲示板ﾏｽﾀ_社内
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
			 ORDER BY
			       M_INTRA.掲載期間開始日 DESC
			     , M_INTRA.更新日付 DESC
SQL;
		return $this->prepareWithData($sql)->selectArrayData();
	}

	/**
	 * ASPITからのお知らせの情報を取得する
	 * @return array
	 */
	public function indexGetInfList():array{
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT DISTINCT MP_お知らせ.投稿番号
			      ,MP_お知らせ.重要ﾌﾗｸﾞ
			      ,MP_お知らせ.更新日付
			      ,ISNULL(MP_お知らせ.ﾌｧｲﾙ名1K,'') AS ファイル名
			      ,MP_お知らせ.掲載開始日
			      ,MP_お知らせ.ﾀｲﾄﾙ
			      ,MP_お知らせ.ｻﾌﾞﾀｲﾄﾙ
			  FROM MP_お知らせ
SQL;
		if(!$this->isUserType(UserType::ASPIT)){
			$sql .= <<< SQL
			  LEFT JOIN M_お知らせ投稿先
			    ON MP_お知らせ.投稿番号 = M_お知らせ投稿先.投稿番号
SQL;
		}
		$sql .= <<< SQL
			 WHERE 掲載開始日 <= :sysDate{$i}
			   AND 掲載終了日 >= :sysDate{$i}
SQL;
		if(!$this->isUserType(UserType::ASPIT)){
			$sql .= <<< SQL
			   AND (MP_お知らせ.投稿対象区分 = 1
			     OR (MP_お知らせ.投稿対象区分 = 2
			     AND M_お知らせ投稿先.利用区分 = :userType{$i}
			        )
			     OR (MP_お知らせ.投稿対象区分 = 3
			     AND M_お知らせ投稿先.企業区分 = :kubun{$i}
			     AND M_お知らせ投稿先.企業CD = :comCd{$i}
			     AND M_お知らせ投稿先.店舗CD = 0
			        )
			     OR (MP_お知らせ.投稿対象区分 = 4
			     AND M_お知らせ投稿先.企業CD = 0
			     AND M_お知らせ投稿先.ﾒﾆｭｰ番号 IN
			            (SELECT ﾒﾆｭｰ番号
			               FROM M_ﾒﾆｭｰ管理
			              WHERE 企業CD = :comCd{$i}
			                AND ﾕｰｻﾞID = :userId{$i}
			            )
			        )
			     OR (MP_お知らせ.投稿対象区分 = 5
			     AND M_お知らせ投稿先.企業区分 = :userType{$i}
			     AND M_お知らせ投稿先.企業CD = :comCd{$i}
			     AND M_お知らせ投稿先.店舗CD = :brcCd{$i}
			     AND M_お知らせ投稿先.ﾕｰｻﾞID = :userId{$i}
			        )
			       )
SQL;
		}
		$sql .= <<< SQL
			 ORDER BY
			       MP_お知らせ.掲載開始日 DESC
			      ,MP_お知らせ.更新日付 DESC
SQL;
		return $this->prepareWithData($sql)->selectArrayData();
	}

	/**
	 * 既存のお知らせ表示済み情報を削除する
	 * @param unknown $toukouCd
	 * @return int
	 */
	public function ajaxShowInfDeleteReadInf(string $toukouCd) :int{
		$i = new CountUpIdx();

		$sql = <<< SQL
			DELETE FROM M_お知らせ表示済ﾕｰｻﾞ
			 WHERE 投稿番号 = :toukouCd{$i}
			   AND 企業CD = :comCd{$i}
			   AND 店舗CD = :brcCd{$i}
			   AND ﾕｰｻﾞID = :userId{$i}
SQL;
		return $this->prepareAndBindValueArray($sql, $this->data + ['toukouCd' => $toukouCd] )->executeSql();
	}

	/**
	 * お知らせ表示済み情報を登録する
	 * @param string $toukouCd
	 * @return int
	 */
	public function ajaxShowInfCreateReadInf(string $toukouCd) : int{
		$i = new CountUpIdx();
		$sql = <<< SQL
			INSERT INTO M_お知らせ表示済ﾕｰｻﾞ (
			     投稿番号
			    ,企業CD
			    ,店舗CD
			    ,ﾕｰｻﾞID
			    ,更新日付
			) VALUES (
			     :toukouCd{$i}
			    ,:comCd{$i}
			    ,:brcCd{$i}
			    ,:userId{$i}
			    ,:sysDate{$i}
			)
SQL;
		return $this->prepareAndBindValueArray($sql, $this->data + ['toukouCd' => $toukouCd] )->executeSql();
	}

	/**
	 * 既存の重要なお知らせ表示済み情報を削除する
	 * @param unknown $toukouCd
	 * @return int
	 */
	public function ajaxShowInfImpDeleteReadInfImp(string $toukouCd) :int{
		$i = new CountUpIdx();

		$sql = <<< SQL
			DELETE FROM PO_重要なお知らせ表示済ﾕｰｻﾞ
			 WHERE 投稿番号 = :toukouCd{$i}
			   AND 企業CD = :comCd{$i}
			   AND 店舗CD = :brcCd{$i}
			   AND ﾕｰｻﾞID = :userId{$i}
SQL;
		return $this->prepareAndBindValueArray($sql, $this->data + ['toukouCd' => $toukouCd] )->executeSql();
	}

	/**
	 * 重要なお知らせ表示済み情報を登録する
	 * @param string $toukouCd
	 * @return int
	 */
	public function ajaxShowInfImpCreateReadInfImp(string $toukouCd) : int{
		$i = new CountUpIdx();
		$sql = <<< SQL
			INSERT INTO PO_重要なお知らせ表示済ﾕｰｻﾞ (
			     投稿番号
			    ,企業CD
			    ,店舗CD
			    ,ﾕｰｻﾞID
			    ,更新日付
			) VALUES (
			     :toukouCd{$i}
			    ,:comCd{$i}
			    ,:brcCd{$i}
			    ,:userId{$i}
			    ,:sysDate{$i}
			)
SQL;
		return $this->prepareAndBindValueArray($sql, $this->data + ['toukouCd' => $toukouCd] )->executeSql();
	}

	/**
	 * 旧パスワードを返す
	 * @return string
	 */
	public function ajaxChangePasswordGetOrdPassword():string{
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT ﾊﾟｽﾜｰﾄﾞ
			  FROM M_ユーザ
			 WHERE M_ユーザ.企業CD = :comCd{$i}
			   AND M_ユーザ.ﾕｰｻﾞID = :userId{$i}
SQL;
		return trim($this->prepareWithData($sql)->selectFirstData());
	}

	/**
	 * パスワードを変更する
	 * @param string $newPass
	 * @return int
	 */
	public function ajaxChangePasswordUpdatePassword(string $newPass) : int{
		$i = new CountUpIdx();
		$sql = <<< SQL
			UPDATE M_ユーザ
			   SET ﾊﾟｽﾜｰﾄﾞ = :newPass{$i}
			      ,更新日付 = :sysDatetime{$i}
			 WHERE 企業CD = :comCd{$i}
			   AND ﾕｰｻﾞID = :userId{$i}
SQL;
		return $this->prepareAndBindValueArray($sql, $this->data + ['newPass' => $newPass] )->executeSql();
	}

	/**
	 * パスワードの有効状態を更新する
	 * @return int
	 */
	public function ajaxChangePasswordUpdatePasswordValid() : int{
		$i = new CountUpIdx();
		$sql = <<< SQL
		UPDATE M_ﾕｰｻﾞ権限
		   SET 更新日付 = :sysDate{$i}
		 WHERE 企業CD = :comCd{$i}
		   AND ﾕｰｻﾞID = :userId{$i}
		   AND ﾊﾟｽﾜｰﾄﾞ区分 = 0
SQL;
		return $this->prepareWithData($sql)->executeSql();
	}

	/**
	 * トップメッセージの配列を取得する
	 * @return int
	 */
	public function indexGetTopMessages():array{
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT M_店舗.FCｵｰﾅｰ企業CD AS fcoCd
      ,M_店舗.FCｻﾞｰ企業CD AS fczCd
  FROM M_店舗
  WHERE M_店舗.企業CD = :comCd{$i}
    AND M_店舗.店舗CD = :brcCd{$i}
SQL;
		$brcInfo = $this->prepareWithData($sql)->selectFirstRow();


		$sql = <<< SQL
SELECT PO_TOPﾒｯｾｰｼﾞ.投稿番号
      ,PO_TOPﾒｯｾｰｼﾞ.内容1
      ,PO_TOPﾒｯｾｰｼﾞ.内容2
  FROM PO_TOPﾒｯｾｰｼﾞ
 WHERE PO_TOPﾒｯｾｰｼﾞ.投稿開始日 <= :sysDate{$i}
   AND PO_TOPﾒｯｾｰｼﾞ.投稿終了日 >= :sysDate{$i}
   AND (  (PO_TOPﾒｯｾｰｼﾞ.検索対象 = 1
SQL;
		if($brcInfo['fcoCd'] == 0){
			$sql .= " AND PO_TOPﾒｯｾｰｼﾞ.企業CD = :comCd{$i}";
		}else{
			$sql .= " AND PO_TOPﾒｯｾｰｼﾞ.企業CD = :fcoCd{$i}";
		}
		$sql .= <<< SQL
           )
       OR (PO_TOPﾒｯｾｰｼﾞ.検索対象 = 0
           AND (PO_TOPﾒｯｾｰｼﾞ.企業CD = :comCd{$i}
SQL;
		if($brcInfo['fcoCd'] != 0){
			$sql .= " OR PO_TOPﾒｯｾｰｼﾞ.企業CD = :fcoCd{$i}";
		}
		if($brcInfo['fczCd'] != 0){
			$sql .= " OR PO_TOPﾒｯｾｰｼﾞ.企業CD = :fczCd{$i}";
		}
		$sql .= <<< SQL
               )
           )
       )
 ORDER BY PO_TOPﾒｯｾｰｼﾞ.投稿番号 DESC

SQL;
		return $this->prepareAndBindValueArray($sql, $this->data + $brcInfo)->selectArrayData();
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
		return $this->prepareAndBindValueArray($sql, $this->data + $data);
	}

	/**
	 * 社外掲示板一覧の投稿を取得するSQLの前半を返す
	 * @param CountUpIdx $i
	 * @return string
	 */
	private function getBbsListSqlStart(CountUpIdx $i): string{
		return <<< SQL
			SELECT PO_掲示板新規_社外.投稿番号
			      ,PO_掲示板新規_社外.重要ﾌﾗｸﾞ
			      ,PO_掲示板新規_社外.更新日付
			      ,PO_掲示板新規_社外.添付ﾌﾗｸﾞ
			      ,PO_掲示板新規_社外.掲載期間開始日
			      ,M_取引先.企業名称 + M_取引先.店舗名称 + 'より' AS 投稿先名称
			      ,IsNull(M_未回答.投稿番号, '0') AS ｱｲｺﾝ判定
			      ,PO_掲示板新規_社外.ﾀｲﾄﾙ
			      ,PO_掲示板新規_社外.ﾒｰﾙｱﾄﾞﾚｽ
			      ,ISNULL(TBL_未読投稿.未読投稿数, 0) AS 未読投稿数
			      ,ISNULL(TBL_未読投稿.未読投稿数ｽﾃｰﾀｽ有, 0) AS 未読投稿数ｽﾃｰﾀｽ有
			      ,ISNULL(TBL_未読回答.未読回答数, 0) AS 未読回答数
			      ,ISNULL(TBL_掲示板回答.回答数, 0) AS 回答数
			  FROM (SELECT *
			          FROM PO_掲示板新規_社外
			         WHERE 掲載期間開始日 <= :sysDate{$i}
			           AND 掲載期間終了日 >= :sysDate{$i}
			       ) PO_掲示板新規_社外
			 INNER JOIN
			       (SELECT *
			          FROM PO_掲示板投稿先_社外
			         WHERE 投稿先企業区分 = :kubun{$i}
			           AND (投稿先企業CD = :comCd{$i} OR 投稿先企業CD = 999999999)
			           AND (投稿先店舗CD = :brcCd{$i} OR 投稿先店舗CD = 99999)
			       ) PO_掲示板投稿先_社外
			    ON PO_掲示板新規_社外.投稿番号 = PO_掲示板投稿先_社外.投稿番号
			 INNER JOIN
			       (
SQL;
	}

	/**
	 * 社外掲示板一覧の投稿を取得するSQLの後半を返す
	 * @param CountUpIdx $i
	 * @return string
	 */
	private function getBbsListSqlEnd(CountUpIdx $i) :string{
		return <<< SQL
			       ) M_取引先
			    ON PO_掲示板新規_社外.企業区分 = M_取引先.企業区分
			   AND PO_掲示板新規_社外.企業CD = M_取引先.企業CD
			   AND PO_掲示板新規_社外.店舗CD = M_取引先.店舗CD
			  LEFT JOIN
			      (SELECT PO_掲示板回答_社外.投稿番号
			             ,COUNT(PO_掲示板回答_社外.投稿番号) AS 回答数
			         FROM PO_掲示板回答_社外
			        GROUP BY PO_掲示板回答_社外.投稿番号
			      ) AS TBL_掲示板回答
			   ON PO_掲示板新規_社外.投稿番号 = TBL_掲示板回答.投稿番号
			  LEFT JOIN
			       (SELECT PO_掲示板新規_社外.投稿番号
			              ,COUNT(PO_掲示板新規_社外.投稿番号) AS 未読投稿数
			              ,SUM(CASE WHEN TBL_未読ｽﾃｰﾀｽ.投稿番号 IS NULL THEN 0 ELSE 1 END) AS 未読投稿数ｽﾃｰﾀｽ有
			          FROM PO_掲示板新規_社外
			          LEFT JOIN
			               (SELECT DISTINCT
			                       投稿番号
			                  FROM PO_掲示板ｽﾃｰﾀｽ_社外
			                 WHERE PO_掲示板ｽﾃｰﾀｽ_社外.連番 = 0
			                   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :kubun{$i}
			                   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comCd{$i}
			                   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brcCd{$i}
			                   AND PO_掲示板ｽﾃｰﾀｽ_社外.既読ﾌﾗｸﾞ       = 1
			               ) TBL_既読投稿
			            ON PO_掲示板新規_社外.投稿番号     = TBL_既読投稿.投稿番号
			          LEFT JOIN
			               (SELECT DISTINCT
			                       投稿番号
			                  FROM PO_掲示板ｽﾃｰﾀｽ_社外
			                 WHERE PO_掲示板ｽﾃｰﾀｽ_社外.連番 = 0
			                   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :kubun{$i}
			                   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comCd{$i}
			                   AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brcCd{$i}
			                   AND PO_掲示板ｽﾃｰﾀｽ_社外.既読ﾌﾗｸﾞ       = 0
			                ) TBL_未読ｽﾃｰﾀｽ
			            ON PO_掲示板新規_社外.投稿番号     = TBL_未読ｽﾃｰﾀｽ.投稿番号
			         WHERE (   PO_掲示板新規_社外.企業区分 <> :kubun{$i}
			                OR PO_掲示板新規_社外.企業CD   <> :comCd{$i}
			                OR PO_掲示板新規_社外.店舗CD   <> :brcCd{$i}
			               )
			           AND TBL_既読投稿.投稿番号 Is Null
			        GROUP BY PO_掲示板新規_社外.投稿番号
			       ) AS TBL_未読投稿
			    ON PO_掲示板新規_社外.投稿番号 = TBL_未読投稿.投稿番号
			  LEFT JOIN
			      (SELECT PO_掲示板回答_社外.投稿番号
			             ,COUNT(PO_掲示板回答_社外.投稿番号) AS 未読回答数
			         FROM PO_掲示板回答_社外
			         LEFT JOIN
			              (SELECT DISTINCT
			                      投稿番号
			                    , 連番
			                 FROM PO_掲示板ｽﾃｰﾀｽ_社外
			                WHERE PO_掲示板ｽﾃｰﾀｽ_社外.連番 <> 0
			                  AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :kubun{$i}
			                  AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD   = :comCd{$i}
			                  AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD   = :brcCd{$i}
			                  AND PO_掲示板ｽﾃｰﾀｽ_社外.既読ﾌﾗｸﾞ       = 1
			              ) TBL_既読回答
			           ON PO_掲示板回答_社外.投稿番号       = TBL_既読回答.投稿番号
			          AND PO_掲示板回答_社外.連番           = TBL_既読回答.連番
			        WHERE TBL_既読回答.投稿番号 Is Null
			          AND PO_掲示板回答_社外.回答先企業区分 = :kubun{$i}
			          AND PO_掲示板回答_社外.回答先企業CD   = :comCd{$i}
			          AND PO_掲示板回答_社外.回答先店舗CD   = :brcCd{$i}
			        GROUP BY PO_掲示板回答_社外.投稿番号
			      ) AS TBL_未読回答
			   ON PO_掲示板新規_社外.投稿番号 = TBL_未読回答.投稿番号
			  LEFT JOIN
			       (SELECT PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号
			          FROM PO_掲示板ｽﾃｰﾀｽ_社外
			          LEFT JOIN PO_掲示板新規_社外
			            ON PO_掲示板ｽﾃｰﾀｽ_社外.投稿番号 = PO_掲示板新規_社外.投稿番号
			         WHERE PO_掲示板新規_社外.要回答ﾌﾗｸﾞ = 1
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.連番 = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.回答ﾌﾗｸﾞ = 0
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業区分 = :kubun{$i}
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先企業CD = :comCd{$i}
			           AND PO_掲示板ｽﾃｰﾀｽ_社外.投稿先店舗CD = :brcCd{$i}
			           AND ( ISNULL(PO_掲示板新規_社外.回答期限日, '') = ''
			              OR PO_掲示板新規_社外.回答期限日 >= :sysDate{$i})
			         UNION
			        SELECT PO_掲示板回答_社外.投稿番号
			          FROM PO_掲示板回答_社外
			          LEFT JOIN PO_掲示板新規_社外
			            ON  PO_掲示板回答_社外.投稿番号 = PO_掲示板新規_社外.投稿番号
			         WHERE PO_掲示板回答_社外.回答元企業区分 = :kubun{$i}
			           AND PO_掲示板回答_社外.回答元企業CD = :comCd{$i}
			           AND PO_掲示板回答_社外.回答元店舗CD = :brcCd{$i}
			           AND PO_掲示板回答_社外.要回答ﾌﾗｸﾞ = 1
			           AND PO_掲示板回答_社外.回答ﾌﾗｸﾞ = 0
			           AND ( ISNULL(PO_掲示板新規_社外.回答期限日, '') = ''
			              OR PO_掲示板新規_社外.回答期限日 >= :sysDate{$i})
			       ) M_未回答
			    ON PO_掲示板新規_社外.投稿番号 = M_未回答.投稿番号
			 ORDER BY
			       PO_掲示板新規_社外.掲載期間開始日 DESC
			      ,PO_掲示板新規_社外.更新日付 DESC
SQL;
	}

	/**
	 * 以下ポータルヘッダ用メソッド
	 *
	 */

	public function headerGetPortalLogo():?array{
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT 企業ﾛｺﾞﾌｧｲﾙ名
    			  ,企業ﾛｺﾞﾌｧｲﾙ名ﾌﾙﾊﾟｽ
    			  ,企業ﾛｺﾞﾘﾝｸ用URL
  			  FROM PO_企業ﾎﾟｰﾀﾙ設定
			 WHERE 企業CD = :comCd{$i}
			   AND 企業区分 = :kubun{$i}
SQL;
		try{
			return $this->prepareWithData($sql)->selectFirstRow();
		}catch (AspitNoRecordException $e){
			return null;
		}
	}

	public function headerMenuInf():array{
		$i = new CountUpIdx();


		$sql = <<< SQL
			SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
			      ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ名
			      ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1
			      ,MNT_ｼｽﾃﾑ設定.ｱｲｺﾝ画像
			  FROM M_ﾒﾆｭｰ管理
			       LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
			         ON M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			       LEFT JOIN M_ﾒﾆｭｰ表示順
			         ON M_ﾒﾆｭｰ管理.企業CD = M_ﾒﾆｭｰ表示順.企業CD
			        AND M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号 = M_ﾒﾆｭｰ表示順.ﾒﾆｭｰ番号
			       LEFT JOIN MNT_ｼｽﾃﾑ設定
			         ON M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｼｽﾃﾑID = MNT_ｼｽﾃﾑ設定.ｼｽﾃﾑID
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

	/**
	 * マイメニュー使用区分を返す
	 * @return 1なら使用しない
	 */
	public function afIsUseMyMenu(){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT ﾏｲﾒﾆｭｰ使用区分
			  FROM M_ユーザ
			 WHERE M_ユーザ.企業CD = :comCd{$i}
			   AND M_ユーザ.店舗CD = :brcCd{$i}
			   AND M_ユーザ.ﾕｰｻﾞID = :userId{$i}
SQL;
		return $this->prepareWithData($sql)->selectFirstData();
	}

	public function afExistMyMenu():bool{
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT TOP 1 ｶﾃｺﾞﾘID
			  FROM M_ﾏｲﾒﾆｭｰ設定
			 INNER JOIN M_ﾒﾆｭｰ定義
			    ON M_ﾏｲﾒﾆｭｰ設定.ﾒﾆｭｰID = M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
			   AND M_ﾏｲﾒﾆｭｰ設定.ｻﾌﾞﾒﾆｭｰID = M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			   AND M_ﾏｲﾒﾆｭｰ設定.LinkURL = M_ﾒﾆｭｰ定義.LinkURL
			  LEFT JOIN (
			       SELECT *
			         FROM M_未使用PGﾒﾆｭｰ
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
		if($this->data['userType'] != UserType::ASPIT){
			$sql .= <<< SQL
			   AND M_ﾏｲﾒﾆｭｰ設定.ﾒﾆｭｰID IN
			          (SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
			             FROM M_ﾒﾆｭｰ管理
			            WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
			              AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
			          )
SQL;
		}
		return $this->prepareWithData($sql)->selectExistData();
	}

	public function headerGetLogoffRedirect():string{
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
			return '';
		}
	}

	/**
	 * マイメニューの画像ファイル名を取得する
	 * @return a
	 */
	function afGetMyMenuImageFileName(){
		$sql = <<< SQL
			SELECT ｱｲｺﾝ画像
			  FROM MNT_ｼｽﾃﾑ設定
			 WHERE MNT_ｼｽﾃﾑ設定.ｼｽﾃﾑID = 0
SQL;
		return $this->prepare($sql)->selectFirstData();
	}

	public function shortcutGetShortcutSettei($data) {
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT M_ﾒﾆｭｰ定義.GPID
			      ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
			      ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			      ,M_ﾒﾆｭｰ定義.表示順位
			      ,M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ
			      ,M_ﾒﾆｭｰ定義.LinkURL
				  ,CASE WHEN WK_PC専用ﾒﾆｭｰ.GPID IS NULL THEN 0 ELSE 1 END AS PC専用
			  FROM M_ﾒﾆｭｰ定義
			 INNER JOIN PO_ｼｮｰﾄｶｯﾄ設定
			    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = PO_ｼｮｰﾄｶｯﾄ設定.ﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = PO_ｼｮｰﾄｶｯﾄ設定.ｻﾌﾞﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.LinkURL = PO_ｼｮｰﾄｶｯﾄ設定.LinkURL
			  LEFT JOIN (SELECT * FROM M_未使用PGﾒﾆｭｰ
			              WHERE 企業CD = :comCd{$i}int
			                AND ﾕｰｻﾞID = :userId{$i}str) WK_未使用ﾒﾆｭｰ
			    ON M_ﾒﾆｭｰ定義.GPID=WK_未使用ﾒﾆｭｰ.GPID
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.LinkURL=WK_未使用ﾒﾆｭｰ.LinkURL
			  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
			    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			  LEFT JOIN (
				SELECT M_ﾒﾆｭｰ定義.GPID
					  ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
					  ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
					  ,M_ﾒﾆｭｰ定義.表示順位
				  FROM M_ﾒﾆｭｰ定義
				 INNER JOIN
					   M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
					ON M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号 = M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
				 WHERE /*PC専用ﾓｼﾞｭｰﾙ*/
					   (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ = 0
						AND M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ = 0
					   )
					   /*ﾀﾌﾞﾚｯﾄのみ対応ﾓｼﾞｭｰﾙだがﾀﾌﾞﾚｯﾄ非対応*/
					OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ <> 0
						AND M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ = 0
						AND (   /*機能ﾎﾟｰﾀﾙ無しかつﾀﾌﾞﾚｯﾄ非対応*/
								(	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 Not like '%00_/default.asp'
								 AND (M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID = 0 OR ﾀﾌﾞﾚｯﾄ起動区分 = 9)
								)
								/*機能ﾎﾟｰﾀﾙありかつﾀﾌﾞﾚｯﾄ非対応*/
							 OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 like '%00_/default.asp'
								 AND M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄ起動区分 = 9
								)
							)
					   )
					   /*ｽﾏｰﾄﾌｫﾝのみ対応ﾓｼﾞｭｰﾙだがｽﾏﾎ非対応*/
					OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ = 0
						AND M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ <> 0
						AND (   /*機能ﾎﾟｰﾀﾙ無しかつｽﾏｰﾄﾌｫﾝ非対応*/
								(	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 Not like '%00_/default.asp'
								 AND (M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID = 0 OR ｽﾏｰﾄﾌｫﾝ起動区分 = 9)
								)
								/*機能ﾎﾟｰﾀﾙありかつｽﾏｰﾄﾌｫﾝ非対応*/
							 OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 like '%00_/default.asp'
								 AND M_ﾒﾆｭｰ定義.ｽﾏｰﾄﾌｫﾝ起動区分 = 9
								)
							)
					   )
					   /*ﾀﾌﾞﾚｯﾄ、ｽﾏｰﾄﾌｫﾝ両方対応ﾓｼﾞｭｰﾙだがﾀﾌﾞﾚｯﾄ、ｽﾏｰﾄﾌｫﾝ両方とも非対応*/
					OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ <> 0
						AND M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ <> 0
						AND (   /*機能ﾎﾟｰﾀﾙ無しかつﾀﾌﾞﾚｯﾄ、ｽﾏｰﾄﾌｫﾝ非対応*/
								(	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 Not like '%00_/default.asp'
								 AND (M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID = 0 OR (ｽﾏｰﾄﾌｫﾝ起動区分 = 9 AND ﾀﾌﾞﾚｯﾄ起動区分 = 9))
								)
								/*機能ﾎﾟｰﾀﾙありかつﾀﾌﾞﾚｯﾄ、ｽﾏｰﾄﾌｫﾝ非対応*/
							 OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 like '%00_/default.asp'
								 AND M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄ起動区分 = 9
								 AND M_ﾒﾆｭｰ定義.ｽﾏｰﾄﾌｫﾝ起動区分 = 9
								)
							)
					   )
			 ) WK_PC専用ﾒﾆｭｰ
				ON M_ﾒﾆｭｰ定義.GPID=WK_PC専用ﾒﾆｭｰ.GPID
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=WK_PC専用ﾒﾆｭｰ.ﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID=WK_PC専用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.表示順位=WK_PC専用ﾒﾆｭｰ.表示順位
			 WHERE M_ﾒﾆｭｰ定義.GPID = :userType{$i}int
SQL;

		if ($data['userType'] != 1) {
			$sql .= <<< SQL
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID IN
			          (SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
			             FROM M_ﾒﾆｭｰ管理
			            WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}int
			              AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}str
			          )
SQL;
		}else{
			$sql .= <<< SQL
				AND NOT (M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = 1 AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = 2)
				AND NOT (M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = 1 AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = 3)
				AND NOT (M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = 1 AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = 4)		
SQL;
		}

		$sql .= <<< SQL
			   AND PO_ｼｮｰﾄｶｯﾄ設定.企業CD = :comCd{$i}int
			   AND PO_ｼｮｰﾄｶｯﾄ設定.店舗CD = :brcCd{$i}int
			   AND PO_ｼｮｰﾄｶｯﾄ設定.ﾕｰｻﾞID = :userId{$i}str
			   AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.FDBﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			 ORDER BY PO_ｼｮｰﾄｶｯﾄ設定.表示順
			         ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.表示順
			         ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.表示順位
SQL;

		return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
	}

	public function shortcutGetMenuList($data) {
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT M_ﾒﾆｭｰ定義.GPID
			      ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
			      ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ名
			      ,MNT_ｼｽﾃﾑ設定.ｱｲｺﾝ画像
			      ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			      ,M_ﾒﾆｭｰ定義.ｻﾌﾞｸﾞﾙｰﾌﾟ名称
			      ,M_ﾒﾆｭｰ定義.表示順位
			      ,M_ﾒﾆｭｰ定義.LinkURL
			      ,M_ﾒﾆｭｰ定義.ﾀｲﾄﾙ
				  ,CASE WHEN WK_PC専用ﾒﾆｭｰ.GPID IS NULL THEN 0 ELSE 1 END AS PC専用
			  FROM M_ﾒﾆｭｰ定義
			  LEFT JOIN (SELECT * FROM M_未使用PGﾒﾆｭｰ
			              WHERE 企業CD = :comCd{$i}int
			                AND ﾕｰｻﾞID = :userId{$i}str) WK_未使用ﾒﾆｭｰ
			    ON M_ﾒﾆｭｰ定義.GPID=WK_未使用ﾒﾆｭｰ.GPID
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID=WK_未使用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.LinkURL=WK_未使用ﾒﾆｭｰ.LinkURL
			  LEFT JOIN M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
			    ON M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号
			  LEFT JOIN MNT_ｼｽﾃﾑ設定
    			ON M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｼｽﾃﾑID = MNT_ｼｽﾃﾑ設定.ｼｽﾃﾑID
			  LEFT JOIN M_ﾒﾆｭｰ表示順
				ON M_ﾒﾆｭｰ表示順.企業CD = :comCd{$i}int
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = M_ﾒﾆｭｰ表示順.ﾒﾆｭｰ番号
			  LEFT JOIN (
				SELECT M_ﾒﾆｭｰ定義.GPID
					  ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
					  ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
					  ,M_ﾒﾆｭｰ定義.表示順位
				  FROM M_ﾒﾆｭｰ定義
				 INNER JOIN
					   M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ
					ON M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ番号 = M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
				 WHERE /*PC専用ﾓｼﾞｭｰﾙ*/
					   (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ = 0
						AND M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ = 0
					   )
					   /*ﾀﾌﾞﾚｯﾄのみ対応ﾓｼﾞｭｰﾙだがﾀﾌﾞﾚｯﾄ非対応*/
					OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ <> 0
						AND M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ = 0
						AND (   /*機能ﾎﾟｰﾀﾙ無しかつﾀﾌﾞﾚｯﾄ非対応*/
								(	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 Not like '%00_/default.asp'
								 AND (M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID = 0 OR ﾀﾌﾞﾚｯﾄ起動区分 = 9)
								)
								/*機能ﾎﾟｰﾀﾙありかつﾀﾌﾞﾚｯﾄ非対応*/
							 OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 like '%00_/default.asp'
								 AND M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄ起動区分 = 9
								)
							)
					   )
					   /*ｽﾏｰﾄﾌｫﾝのみ対応ﾓｼﾞｭｰﾙだがｽﾏﾎ非対応*/
					OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ = 0
						AND M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ <> 0
						AND (   /*機能ﾎﾟｰﾀﾙ無しかつｽﾏｰﾄﾌｫﾝ非対応*/
								(	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 Not like '%00_/default.asp'
								 AND (M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID = 0 OR ｽﾏｰﾄﾌｫﾝ起動区分 = 9)
								)
								/*機能ﾎﾟｰﾀﾙありかつｽﾏｰﾄﾌｫﾝ非対応*/
							 OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 like '%00_/default.asp'
								 AND M_ﾒﾆｭｰ定義.ｽﾏｰﾄﾌｫﾝ起動区分 = 9
								)
							)
					   )
					   /*ﾀﾌﾞﾚｯﾄ、ｽﾏｰﾄﾌｫﾝ両方対応ﾓｼﾞｭｰﾙだがﾀﾌﾞﾚｯﾄ、ｽﾏｰﾄﾌｫﾝ両方とも非対応*/
					OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾀﾌﾞﾚｯﾄﾒﾆｭｰﾌﾗｸﾞ <> 0
						AND M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ｽﾏｰﾄﾌｫﾝﾒﾆｭｰﾌﾗｸﾞ <> 0
						AND (   /*機能ﾎﾟｰﾀﾙ無しかつﾀﾌﾞﾚｯﾄ、ｽﾏｰﾄﾌｫﾝ非対応*/
								(	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 Not like '%00_/default.asp'
								 AND (M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄｻﾌﾞﾒﾆｭｰID = 0 OR (ｽﾏｰﾄﾌｫﾝ起動区分 = 9 AND ﾀﾌﾞﾚｯﾄ起動区分 = 9))
								)
								/*機能ﾎﾟｰﾀﾙありかつﾀﾌﾞﾚｯﾄ、ｽﾏｰﾄﾌｫﾝ非対応*/
							 OR (	M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.ﾒﾆｭｰ情報1 like '%00_/default.asp'
								 AND M_ﾒﾆｭｰ定義.ﾀﾌﾞﾚｯﾄ起動区分 = 9
								 AND M_ﾒﾆｭｰ定義.ｽﾏｰﾄﾌｫﾝ起動区分 = 9
								)
							)
					   )
			 ) WK_PC専用ﾒﾆｭｰ
				ON M_ﾒﾆｭｰ定義.GPID=WK_PC専用ﾒﾆｭｰ.GPID
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID=WK_PC専用ﾒﾆｭｰ.ﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID=WK_PC専用ﾒﾆｭｰ.ｻﾌﾞﾒﾆｭｰID
			   AND M_ﾒﾆｭｰ定義.表示順位=WK_PC専用ﾒﾆｭｰ.表示順位
			 WHERE M_ﾒﾆｭｰ定義.GPID = :userType{$i}int
SQL;

		if ($data['userType'] != 1) {
			$sql .= <<< SQL
			   AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID IN
			          (SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
			             FROM M_ﾒﾆｭｰ管理
			            WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}int
			              AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}str
			          )
SQL;
		}else{
			$sql .= <<< SQL
				AND NOT (M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = 1 AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = 2)
				AND NOT (M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = 1 AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = 3)
				AND NOT (M_ﾒﾆｭｰ定義.ﾒﾆｭｰID = 1 AND M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID = 4)		
SQL;
		}
			

		$sql .= <<< SQL
			   AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.FDBﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			   AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			 ORDER BY ISNULL(M_ﾒﾆｭｰ表示順.表示順, 99999)
					 ,M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.表示順
			         ,M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.ｻﾌﾞﾒﾆｭｰID
			         ,M_ﾒﾆｭｰ定義.表示順位
SQL;

		$row = $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
		
		if(!$this->isUserType(UserType::ASPIT)){
			return $row;
		}
		
		$sql = <<< SQL
			SELECT MNT_ｼｽﾃﾑ設定.ｼｽﾃﾑ略称 as ﾒﾆｭｰ名
			      ,MNT_ｼｽﾃﾑ設定.ｱｲｺﾝ画像
			  FROM MNT_ｼｽﾃﾑ設定
			  WHERE MNT_ｼｽﾃﾑ設定.ｼｽﾃﾑID = 99
SQL;
		$menu = $this->prepare($sql)->selectFirstRow();
		
		$row = Hash::map($row, '{n}', function($array)use($menu){ return $array['ﾒﾆｭｰ名'] ? $array: $menu + $array;});
		return $row;
	}

	public function shortcutUpdateShortcutSettei($data) {

		$i = new CountUpIdx();

		$data['updateDate'] = date_create('now')->format('Y/m/d H:i:s');

		$this->conn->beginTransaction();

		try {
			$sql = <<< SQL
			DELETE FROM PO_ｼｮｰﾄｶｯﾄ設定
			WHERE 企業CD = :comCd{$i}int
			  AND 店舗CD = :brcCd{$i}int
			  AND ﾕｰｻﾞID = :userId{$i}str
SQL;
			$this->prepareAndBindValueArray($sql, $data)->executeSql();

			$sql = <<< SQL
				INSERT INTO PO_ｼｮｰﾄｶｯﾄ設定 (
					 企業CD
					,店舗CD
					,ﾕｰｻﾞID
					,ﾒﾆｭｰID
					,ｻﾌﾞﾒﾆｭｰID
					,LinkURL
					,表示順
					,更新日付
				) VALUES (
					 :comCd{$i}int
					,:brcCd{$i}int
					,:userId{$i}str
					,:menuId{$i}int
					,:submenuId{$i}int
					,:linkUrl{$i}str
					,:dispNum{$i}int
					,:updateDate{$i}str
				)
SQL;

			$arr1 = $data['arr_menuId'];
			$arr2 = $data['arr_submenuId'];
			$arr3 = $data['arr_linkUrl'];
			$arr4 = $data['arr_dispNum'];
			for ($x = 0; $x < count($arr1); $x++) {
				$this->logger->debug($arr1[$x]);
				$this->logger->debug($arr2[$x]);
				$this->logger->debug($arr3[$x]);
				$this->logger->debug($arr4[$x]);
				$data['menuId'] = $arr1[$x];
				$data['submenuId'] = $arr2[$x];
				$data['linkUrl'] = $arr3[$x];
				$data['dispNum'] = $x;

				$this->prepareAndBindValueArray($sql, $data)->executeSql();
			}

			$this->conn->commit();

			return true;
		}catch (AspitException $e){
			$this->conn->rollBack();
			throw $e;
		}
	}



////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////
	/**
	 * 企業別ポータル設定情報を取得
	 * @param
	 * @return array
	 */
	public function afGetComPortalSetting():array {
	    $i = new CountUpIdx();
	    $sql = <<< SQL
            SELECT 企業ﾛｺﾞﾌｧｲﾙ名 as 'logo.fileName'
                  ,企業ﾛｺﾞﾌｧｲﾙ名ﾌﾙﾊﾟｽ as 'logo.filePath'
                  ,企業ﾛｺﾞﾘﾝｸ用URL as 'logo.linkUrl'
                  ,表示行数_社内掲示板 as 'row.intra'
                  ,表示行数_社外掲示板_自投稿 as 'row.jitoukou'
                  ,表示行数_社外掲示板_仕入先 as 'row.shiire'
                  ,表示行数_社外掲示板_FC企業 as 'row.fc'
                  ,表示行数_社外掲示板_外食企業 as 'row.gaisyoku'
                  ,表示行数_社外掲示板_ﾒｰｶｰ as 'row.maker'
                  ,表示行数_社外掲示板_取引先 as 'row.torihiki'
                  ,表示順_未処理ﾃﾞｰﾀ as 'order.misyori'
                  ,表示順_社外掲示板 as 'order.bbs'
                  ,表示順_社内掲示板 as 'order.intra'
                  ,表示順_ASPITからのお知らせ as 'order.inf'
                  ,社内掲示板設定容量 as 'limit.fileLimit'
              FROM PO_企業ﾎﾟｰﾀﾙ設定
			 WHERE 企業CD = :comCd{$i}
	    	   AND 企業区分 = :kubun{$i}
SQL;
		$row = Hash::expand($this->prepareWithData($sql)->selectFirstRow());
	    $row['limit']['fileLimit'] = (int)ceil($row['limit']['fileLimit'] / 1024 / 1024);
	    return $row;
	}


	/**
	 * デフォルト表示件数を取得
	 * @param
	 * @return array
	 */
	public function afGetDefaultKensu():array {

	    $sql = <<< SQL
            SELECT お知らせ表示件数
                  ,掲示板表示件数
                  ,ｲﾝﾄﾗ表示件数
              FROM M_ﾎﾟｰﾀﾙｺﾝﾄﾛｰﾙ
             WHERE REC_KEY = 1
SQL;
	    $portalControl = $this->prepareWithData($sql)->selectFirstRow();
	    return [
				'logo' => [
						'fileName' => '',
						'filePath' => '',
						'linkUrl' => ''
				],
				'row' => [
						'intra' => $portalControl ['ｲﾝﾄﾗ表示件数'],
						'jitoukou' => $portalControl ['掲示板表示件数'],
						'shiire' => $portalControl ['掲示板表示件数'],
						'fc' => $portalControl ['掲示板表示件数'],
						'gaisyoku' => $portalControl ['掲示板表示件数'],
						'maker' => $portalControl ['掲示板表示件数'],
						'torihiki' => $portalControl ['掲示板表示件数']
				],
				'order' => [
						'misyori' => '1',
						'bbs' => '2',
						'intra' => '3',
						'inf' => '4'
				],
				'limit' => [
						'fileLimit' => '50'
				]
		];
	}


	/**
	 * ユーザ別ポータル設定情報を取得
	 * @param
	 * @return array
	 */
	public function afGetUserPortalSetting():bool {

	    $i = new CountUpIdx();

	    $sql = <<< SQL
            SELECT ｼｮｰﾄｶｯﾄ使用区分
              FROM PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定
             WHERE PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定.ﾕｰｻﾞID = :userId{$i}str
               AND PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定.企業CD = :comCd{$i}int
               AND PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定.店舗CD = :brcCd{$i}int
SQL;
	    return (bool)$this->prepareWithData($sql)->selectFirstData();
	}

	/**
	 * 勤怠使用区分チェック(新勤怠使用ユーザか)
	 * @return array
	 */
	private function kintaiShiyoKubun(): string{
	    $i = new CountUpIdx();

	    $sql = <<< SQL
			SELECT M_勤怠基本.勤怠使用区分
			  FROM M_勤怠基本 WITH(NOLOCK)
			  WHERE M_勤怠基本.企業CD = :comCd{$i}
SQL;
	    try{
	    	return $this->prepareWithData($sql)->selectFirstData();
	    } catch(AspitNoRecordException $e) {
	    	return false;
	    }
	}

	/**
	 * 利用可能な未処理データ情報を取得
	 * @param
	 * @return array
	 */
	public function afGetAvailableUnProcessData():array {

	    $i = new CountUpIdx();
	    $rows = array();


	    $sql = <<< SQL
            SELECT MNT_未処理データ一覧表示項目.ID
                  ,MNT_未処理データ一覧表示項目.項目名称
                  ,MNT_未処理データ一覧表示項目.表示順
                  ,MNT_未処理データ一覧表示項目.企業本部対象ﾌﾗｸﾞ
                  ,MNT_未処理データ一覧表示項目.企業店舗対象ﾌﾗｸﾞ
                  ,MNT_未処理データ一覧表示項目.仕入先対象ﾌﾗｸﾞ
                  ,MNT_未処理データ一覧表示項目.表示設定区分
                  ,MNT_未処理データ一覧表示項目.表示設定判定ﾃｰﾌﾞﾙ名
                  ,M_未処理データ一覧表示設定_デフォルト.表示ﾌﾗｸﾞ AS 表示ﾌﾗｸﾞ_def
                  ,M_未処理データ一覧表示設定_デフォルト.表示設定日数 AS 表示設定日数_def
                  ,M_未処理データ一覧表示設定.表示ﾌﾗｸﾞ
                  ,M_未処理データ一覧表示設定.表示設定日数
              FROM MNT_未処理データ一覧表示項目

              LEFT JOIN (SELECT *
                           FROM M_未処理データ一覧表示設定
                          WHERE M_未処理データ一覧表示設定.利用者区分 = :kubun{$i}
                            AND M_未処理データ一覧表示設定.企業CD     = 0) AS M_未処理データ一覧表示設定_デフォルト
                ON MNT_未処理データ一覧表示項目.ID = M_未処理データ一覧表示設定_デフォルト.ID

              LEFT JOIN (SELECT *
                           FROM M_未処理データ一覧表示設定
                          WHERE M_未処理データ一覧表示設定.利用者区分 = :kubun{$i}
                            AND M_未処理データ一覧表示設定.企業CD     = :comCd{$i}int) AS M_未処理データ一覧表示設定
                ON MNT_未処理データ一覧表示項目.ID = M_未処理データ一覧表示設定.ID

            WHERE MNT_未処理データ一覧表示項目.表示設定区分 <> 0
            ORDER BY MNT_未処理データ一覧表示項目.表示順
                    ,MNT_未処理データ一覧表示項目.ID

SQL;
// 	    $this->logger->debug("SQL = [" . $sql . "]");
// 	    exit;
	    $rows = $this->prepareWithData($sql)->selectArrayData();

	    //レコード確認、表示判定後の未処理データ項目
	    $chkedrows = [];

	    foreach ($rows as $chkrows){
	    
	    //ID27 = 研修完了予定者数  新勤怠利用者のみ項目表示
	       if($chkrows['ID'] == "27"){
	           if($this->kintaiShiyoKubun() != "2" ){
	               continue;
	           }
	       }

	       if(!empty($chkrows['表示設定判定ﾃｰﾌﾞﾙ名'])){
	           if($this->settingMishoriDispChk($chkrows['表示設定判定ﾃｰﾌﾞﾙ名'])){
	               $chkedrows[] = $chkrows; //レコードが存在するもののみ
	           }
           }else{
                   $chkedrows[] = $chkrows;  //表示設定判定ﾃｰﾌﾞﾙ名が空
           }

	    }
	    return $chkedrows;
	    
	}


	/**
	 * 未処理データ表示判定テーブル名チェック
	 * @param
	 * @return bool
	 */
	private function settingMishoriDispChk($targetTable): bool{
	    $aspitSession = $this->info->getAspitSession();
	    // ログイン種別の設定
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得

	    $xSql = "";
	    $xSql .= "SELECT TOP(1)*";

	    $xSql .= " FROM ";
	    $xSql .= "	  [$targetTable] ";

	    $xSql .= " WHERE [$targetTable].[企業CD]   = :comCd";
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindIntValue('comCd', $logonComCode);

	    try{
	    	return $stmt->selectExistData();
	    }catch (AspitException $e){
	    	return false;
	    }
	}

	/**
	 * 社内掲示板の添付ファイルの使用容量を取得
	 * @param
	 * @return array
	 */
	public function afGetBbsIntTotalFileSize():float {

	    $i = new CountUpIdx();



	    $sql = <<< SQL
            SELECT SUM(PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.ファイルサイズ) AS 添付ファイル使用容量一企業
              FROM PO_掲示板新規_社内
             INNER JOIN PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
               ON PO_掲示板新規_社内.投稿番号 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.投稿番号
             WHERE PO_掲示板新規_社内.掲示板種類      = 99
               AND PO_掲示板新規_社内.企業区分        = :kubun{$i}
               AND PO_掲示板新規_社内.企業CD   = :comCd{$i}int
SQL;
	    try{
	        return round(current($this->prepareWithData($sql)->selectFirstRow()),3);
    	}catch (AspitNoRecordException $e){
    	    return 0;
    	}
	}

	/**
	 * 全企業の社内掲示板の添付ファイルの使用容量を取得
	 * @param
	 * @return array
	 */
	public function afGetBbsIntAllComTotalFileSize():float {

	    $i = new CountUpIdx();

	    $sql = <<< SQL
            SELECT SUM(PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.ファイルサイズ) AS 添付ファイル使用容量全企業分
              FROM PO_掲示板新規_社内
             INNER JOIN PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内
               ON PO_掲示板新規_社内.投稿番号 = PO_ﾌｧｲﾙｱｯﾌﾟﾛｰﾄﾞ_社内.投稿番号
SQL;

    try{
	    return round(current($this->prepareWithData($sql)->selectFirstRow()),3);
    	}catch (AspitNoRecordException $e){
    	    return 0;
    	}
	}

	/**
	 * 全企業の社内掲示板の添付ファイルの設定容量を取得
	 * @param
	 * @return array
	 */
	public function afGetBbsIntAllComTotalFileSizeSetting():int {

	    $i = new CountUpIdx();

	    $sql = <<< SQL
            SELECT SUM(PO_企業ﾎﾟｰﾀﾙ設定.社内掲示板設定容量) AS 添付ファイル設定容量全企業分
              FROM PO_企業ﾎﾟｰﾀﾙ設定
 			 WHERE 企業区分 IN (2,3)
SQL;
		try {
			return (int)ceil(current($this->prepareWithData($sql)->selectFirstRow()) / 1024 /1024);
		} catch ( AspitNoRecordException $e ) {
			return 0;
		}
	}

	/**
	 * 企業別ポータル設定を登録
	 * @param
	 * @return array
	 */
	public function settingInsertPortal($data):int {

	    $i = new CountUpIdx();

	    $params = Hash::flatten($data, '');
	    $params['limitfileLimit'] *= (1024*1024);

	    $sql = <<< SQL
            INSERT INTO PO_企業ﾎﾟｰﾀﾙ設定 (
              企業CD
			  ,企業区分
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
              ,表示順_社内掲示板
              ,表示順_社外掲示板
              ,表示順_ASPITからのお知らせ
              ,社内掲示板設定容量
              ,ﾕｰｻﾞID
              ,更新日付
			 ) VALUES (
               :comCd{$i}
			  ,:kubun{$i}
              ,:logofileName{$i}
              ,:logofilePath{$i}
			  ,:logolinkUrl{$i}
			  ,:rowintra{$i}
			  ,:rowjitoukou{$i}
			  ,:rowshiire{$i}
			  ,:rowfc{$i}
			  ,:rowgaisyoku{$i}
			  ,:rowmaker{$i}
			  ,:rowtorihiki{$i}
			  ,:ordermisyori{$i}
			  ,:orderintra{$i}
			  ,:orderbbs{$i}
			  ,:orderinf{$i}
			  ,:limitfileLimit{$i}int
              ,:userId{$i}str
              ,FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
			)
SQL;
	    return $this->prepareWithData($sql, $params )->executeSql();
	}

	/**
	 * 企業別のポータル設定を更新する
	 * @param string $newPass
	 */
	public function settingUpdatePortal($data){
		$i = new CountUpIdx();


	    $params = Hash::flatten($data, '');
		$sql = <<< SQL
			UPDATE PO_企業ﾎﾟｰﾀﾙ設定
			SET
SQL;
		if(isset($data['logo'])){


			$sql .= <<< SQL
		       企業ﾛｺﾞﾌｧｲﾙ名                   = :logofileName{$i}
		      ,企業ﾛｺﾞﾌｧｲﾙ名ﾌﾙﾊﾟｽ              = :logofilePath{$i}
		      ,企業ﾛｺﾞﾘﾝｸ用URL                 = :logolinkUrl{$i}
		      ,ﾕｰｻﾞID                          = :comCd{$i}
		      ,更新日付                        = FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
SQL;
		}elseif(isset($data['row'])){
			$params += [
				'rowintra'      => 0,
			    'rowjitoukou'   => 0,
			    'rowshiire'     => 0,
			    'rowfc'         => 0,
			    'rowgaisyoku'   => 0,
			    'rowmaker'      => 0,
			    'rowtorihiki'   => 0,
			];
			$sql .= <<< SQL
		      表示行数_社内掲示板             = :rowintra{$i}int
		      ,表示行数_社外掲示板_自投稿       = :rowjitoukou{$i}int
		      ,表示行数_社外掲示板_仕入先       = :rowshiire{$i}int
		      ,表示行数_社外掲示板_FC企業       = :rowfc{$i}int
		      ,表示行数_社外掲示板_外食企業     = :rowgaisyoku{$i}int
		      ,表示行数_社外掲示板_ﾒｰｶｰ         = :rowmaker{$i}int
		      ,表示行数_社外掲示板_取引先       = :rowtorihiki{$i}int
		      ,ﾕｰｻﾞID                          = :comCd{$i}int
		      ,更新日付                        = FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
SQL;
		}elseif(isset($data['order'])){
			$sql .= <<< SQL
		      表示順_未処理ﾃﾞｰﾀ               = :ordermisyori{$i}
		      ,表示順_社内掲示板               = :orderintra{$i}
		      ,表示順_社外掲示板               = :orderbbs{$i}
		      ,表示順_ASPITからのお知らせ      = :orderinf{$i}
		      ,ﾕｰｻﾞID                          = :comCd{$i}
		      ,更新日付                        = FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
SQL;
		}elseif(isset($data['limit'])){
	    	$params['limitfileLimit'] *= (1024*1024);
			$sql .= <<< SQL
		      社内掲示板設定容量              = :limitfileLimit{$i}int
		      ,ﾕｰｻﾞID                          = :comCd{$i}
		      ,更新日付                        = FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
SQL;
		}


		$sql .= <<< SQL
			WHERE 企業CD                = :comCd{$i}
	    	  AND 企業区分 				= :kubun{$i}
SQL;
		$this->prepareWithData($sql, $params)->executeSql();
	}

	/**
	 * ユーザ別ポータル設定を登録（ショートカット）
	 * @param
	 * @return array
	 */
	public function settingInsertShortcut($data):int {

	    $i = new CountUpIdx();

	    $sql = <<< SQL
            INSERT INTO PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定 (
                          ﾕｰｻﾞID
                          ,企業CD
                          ,店舗CD
                          ,ｼｮｰﾄｶｯﾄ使用区分
                          ,更新日付
                         ) VALUES (
                           :userId{$i}str
                          ,:comCd{$i}int
                          ,:brcCd{$i}int
                          ,:useShortcut{$i}int
                          ,FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
                        )
SQL;
	    return $this->prepareWithData($sql, $data)->executeSql();
	}

	/**
	 * ユーザ別のポータル設定を更新する
	 * @param string $newPass
	 * @return int
	 */
	public function settingUpdateShortcut($data) : int{
	    $i = new CountUpIdx();
	    $sql = <<< SQL
            UPDATE PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定
               SET ｼｮｰﾄｶｯﾄ使用区分                  = :useShortcut{$i}
                  ,更新日付                         = FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
             WHERE PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定.ﾕｰｻﾞID = :userId{$i}str
               AND PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定.企業CD = :comCd{$i}int
               AND PO_ﾕｰｻﾞﾎﾟｰﾀﾙ設定.店舗CD = :brcCd{$i}int
SQL;
	    return $this->prepareWithData($sql, $data)->executeSql();
	}

	/**
	 * 未処理データ一覧表示設定を登録・更新
	 * @param
	 * @return array
	 */
	public function settingSaveMisyori($data):int {

	    $i = new CountUpIdx();

	        $sql = <<< SQL
			DELETE FROM M_未処理データ一覧表示設定
			WHERE 企業CD = :comCd{$i}int
			  AND 利用者区分  = :userType{$i}
SQL;
	        $this->prepareWithData($sql,$data)->executeSql();

	    $sql = <<< SQL
            INSERT INTO M_未処理データ一覧表示設定 (
                   ID
                  ,利用者区分
                  ,企業CD
                  ,表示ﾌﾗｸﾞ
                  ,表示設定日数
                  ,ﾕｰｻﾞID
                  ,更新日付
            ) VALUES
SQL;
		$values = [];
	    $cnt = 0;
		foreach($data as $key => $value){
    	    $values[] = <<< SQL
                      (
                       :ID_$cnt
                      ,:userType_$cnt
                      ,:comCd_$cnt
                      ,:apintMishoriHyouji_$cnt
    	              ,:apintMishoriSelectDay_$cnt
                      ,:userId_$cnt
                      ,FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
                      )
SQL;
	        $cnt++;
		}
		$sql .= implode(',', $values);
		$stmt = $this->prepare($sql);

		
	    $cnt = 0;
		foreach($data as $key => $value){
	        $stmt->bindIntValue("ID_$cnt",  $key);
	        $stmt->bindStrValue("userType_$cnt", $this->getAspitSession()->logonUserType());
	        $stmt->bindIntValue("comCd_$cnt",  $this->getAspitSession()->logonComCode());
	        $stmt->bindIntValue("apintMishoriHyouji_$cnt", $value['hyouji']);
	        if($value['day'] === ''){
	        	$stmt->getPDOStatement()->bindValue("apintMishoriSelectDay_$cnt", null, \PDO::PARAM_NULL);
	        }else{
	        	$stmt->bindIntValue("apintMishoriSelectDay_$cnt", $value['day'] ?? 0);
	        }
	        $stmt->bindStrValue("userId_$cnt",  $this->getAspitSession()->logonUserId());
	        $cnt++;
	    }
	    return  $stmt->executeSql();

	}
}

