<?php
/**
 * Aspit
 */

namespace App\Common\Dao\Portal;

use App\Common\Dao\AspitStatement;
use App\Common\Enum\UserType;
use App\Common\Utility\Portal\CountUpIdx;
use App\Common\Utility\Portal\LinkConverter;
use DateTime;

/**
 * Trait DeviceDaoTrait
 *
 * @package App\Common\Dao\Portal
 */
trait UnProglessDaoTrait
{
	public function indexGetUnProgData(array $portalControll){
		$dataItem = $this->indexGetUnProgDataItem();
		$misyoriData = [];
		foreach($dataItem as $item){
			if(!$this->indexIsHyoziTaisyo($item)){
				continue;
			}

			$moveUrl = '';
			$menuId = '';
			foreach(range(1,3) as $i){
				if(empty(trim($item['表示判定URL'.$i] ?? ''))){
					continue;
				}
				$menu = $this->indexUnProgMenuData($item['表示判定URL'.$i]);
				if($menu){
					$moveUrl = $item['遷移先URL'.$i] ?: $menu['LinkURL'];
					$param = $item['遷移パラメータ'.$i];
					$menuId = $menu['ﾒﾆｭｰID'];
					break;
				}
			}

			if(!$moveUrl){
				continue;
			}
			try{
				$misyori = $this->indexGetUnProgDataDetail($item, $portalControll);
			}catch(\App\Common\Exception\AspitNoRecordException $e){
				$misyori = false;
			}
			if(!$misyori){
				continue;
			}
			$misyoriData [] = [
					'data' => $misyori,
					'menu' => $item,
					'url' => $moveUrl,
					'param' => $param,
					'id' => $menuId,
					'linkUrl' => $menu ['LinkURL']
			];
		}
		return $misyoriData;
	}

	/*
	private function getDummy($item, $portalControll) {
		if (rand ( 0, 5 ) == 0) {
			return null;
		}
		$out = [ ];
		switch (rand ( 0, 2 )) {
			case 0 :
				$out ['未処理件数'] = ($out ['count'] = rand ( 1, 10 )) . '(件)';
				break;
			case 1 :
				$out ['未処理件数'] =  [
						'本部' . rand ( 1, 10 )  . '(件)',
						'全社' . ($out ['count'] = rand ( 1, 10 ))  . '(件)'
				];
				break;
			case 2 :
				$out ['未処理件数'] = 'ダミー文言';
				break;
		}
		$out ['件数取得日時'] = rand ( 0, 1 ) ? date ( 'Y/m/d H:i:s', strtotime ( '+' . mt_rand ( 0, 30 ) . ' days' ) ) . '時点' : '';
		$out ['コメント'] = rand ( 0, 1 ) ? 'ダミーコメント' : '';
		return $out;
	}*/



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
	    return $this->prepareWithData($sql)->selectFirstData();
	}

	private function indexGetUnProgDataDetail(array $item, array $portalControll) {
		$data = [ ];
		$out = [ ];

		if ($this->isUserType ( UserType::HONBU )) {
			switch ($item ['ID']) {
				case 23 :
				    //勤怠使用区分が２であれば新勤怠を使用
				    if($this->kintaiShiyoKubun() == "2"){
				        $data = $this->indexShinKintaiShimeAlertHonbu ( $item );
				    }else{
    					$data = $this->indexKintaiShimeAlertHonbu ( $item );
				    }
					$out ['未処理件数'] = (new DateTime($data ['未締月度'].'/01'))->format('Y年m月度');
					$out ['件数取得日時'] = '';
					return $out;

				case 33 :
				    //勤怠使用区分が２であれば新勤怠を使用
				    if($this->kintaiShiyoKubun() == "2"){
					    $data = $this->indexShinKintaiShimeAlertFC ( $item );
				    }else{
				        $data = $this->indexKintaiShimeAlertFC ( $item );
				    }
					$out ['未処理件数'] = (new DateTime($data ['未締月度'].'/01'))->format('Y年m月度');
					$out ['件数取得日時'] = '';
					return $out;

				case 24 :
				    //勤怠使用区分が２であれば新勤怠を使用
				    if($this->kintaiShiyoKubun() == "2"){
				        $data = $this->indexShinKintaiShimeAlertHonbu ( $item, true );
				    }else{
				        $data = $this->indexKintaiShimeAlertHonbu ( $item, true );
				    }
				    $out ['未処理件数'] = (new DateTime($data ['未締月度'].'/01'))->format('Y年m月度');
				    $out ['件数取得日時'] = '';
				    return $out;

				case 34 :
				    //勤怠使用区分が２であれば新勤怠を使用
				    if($this->kintaiShiyoKubun() == "2"){
				        $data = $this->indexShinKintaiShimeAlertFC ( $item, true );
				    }else{
				        $data = $this->indexKintaiShimeAlertFC ( $item, true );
				    }
				    $out ['未処理件数'] = (new DateTime($data ['未締月度'].'/01'))->format('Y年m月度');
				    $out ['件数取得日時'] = '';
				    return $out;

				case 25 :
					$out ['count'] = $this->indexMisyouninJugyoin ();
					if (!$out ['count']) {
						return null;
					}
					$out ['未処理件数'] = $out ['count'] . '(件)';
					$out ['件数取得日時'] = '';
					return $out;
				case 35 :
					$out ['count'] = $this->indexMisyouninJugyoinFc ();
					if (!$out ['count']) {
						return null;
					}
					$out ['未処理件数'] = $out ['count'] . '(件)';
					$out ['件数取得日時'] = '';
					return $out;
				case 26 :
				    //勤怠使用区分が２であれば新勤怠を使用
				    if($this->kintaiShiyoKubun() == "2"){
				       $this->indexShinIsanZinkenhiHonbu ( $item );
				    }else{
					   $this->indexIsanZinkenhiHonbu ( $item );
				    }

					$out ['未処理件数'] = '違算有り';
					$out ['件数取得日時'] = '';
					return $out;
				case 36 :
				    //勤怠使用区分が２であれば新勤怠を使用
				    if($this->kintaiShiyoKubun() == "2"){
				        $this->indexShinIsanZinkenhiZensya();
				    }else{
				       $this->indexIsanZinkenhiZensya ();
				    }

					$out ['未処理件数'] = '違算有り';
					$out ['件数取得日時'] = '';
					return $out;
				/*
				 * case xx:
				 * try{
				 * $data = $this->:
				 * return $data ;
				 */
				case 41 :
					$out ['count'] = $this->indexEigyoubiCount ();
					if (!$out ['count']) {
						return null;
					}
					$out ['未処理件数'] = $out ['count'] . '(件)';
					$out ['件数取得日時'] = '';
					return $out;
				case 51 :
					$data = $this->indexZaikosime ( $item );
					$out ['未処理件数'] = (new DateTime($data ['未締月度'].'/01'))->format('Y年m月度');
					$out ['件数取得日時'] = '';
					return $out;
				case 21 :
					$tenpo = $zensya = null;
					try {
						$tenpo = $this->indexKintaiOuenTenpo ();
					} catch ( \App\Common\Exception\AspitNoRecordException $e ) {
					}
					try {
						$zensya = $this->indexKintaiOuenZensya ();
					} catch ( \App\Common\Exception\AspitNoRecordException $e ) {
					}
					if (! (($tenpo ['勤怠ｴﾗｰ件数'] ?? false) || ($zensya ['勤怠ｴﾗｰ件数'] ?? false)
						|| ($tenpo ['応援ｴﾗｰ件数'] ?? false) || ($zensya ['応援ｴﾗｰ件数'] ?? false))) {
						return null;
					}

					$out ['未処理件数'] = [
							'本部 ' . ($tenpo ['勤怠ｴﾗｰ件数'] ?? 0) . '(件)',
							'全社' . ($zensya ['勤怠ｴﾗｰ件数'] ?? 0) . '(件)'
					];
					$out['count'] = $zensya ['勤怠ｴﾗｰ件数'] ?? 0;
					$out ['件数取得日時'] = $zensya ['処理日時'] . '時点';
					return $out;
				case 22 :
					$tenpo = $zensya = null;
					try {
						$tenpo = $this->indexKintaiOuenTenpo ();
					} catch ( \App\Common\Exception\AspitNoRecordException $e ) {
					}
					try {
						$zensya = $this->indexKintaiOuenZensya ();
					} catch ( \App\Common\Exception\AspitNoRecordException $e ) {
					}
					if (! (($tenpo ['勤怠ｴﾗｰ件数'] ?? false) || ($zensya ['勤怠ｴﾗｰ件数'] ?? false)
						|| ($tenpo ['応援ｴﾗｰ件数'] ?? false) || ($zensya ['応援ｴﾗｰ件数'] ?? false))) {
						return null;
					}

					$out ['未処理件数'] = [
							'本部 ' . ($tenpo ['応援ｴﾗｰ件数'] ?? 0) . '(件)',
							'全社' . ($zensya ['応援ｴﾗｰ件数'] ?? 0) . '(件)'
					];
					$out['count'] = $zensya ['応援ｴﾗｰ件数'] ?? 0;
					$out ['件数取得日時'] = $zensya ['処理日時'] . '時点';
					return $out;
				case 31 :
					$data = $this->indexKintaiOuenTenpoFC ();
					if (! (($data ['勤怠ｴﾗｰ件数'] ?? false) || ($data ['応援ｴﾗｰ件数'] ?? false))) {
						return null;
					}
					$out ['未処理件数'] = $data ['勤怠ｴﾗｰ件数'] . '(件)';
					$out['count'] = $data ['勤怠ｴﾗｰ件数'];
					$out ['件数取得日時'] = $data ['処理日時'] . '時点';
					return $out;
				case 32 :
					$data = $this->indexKintaiOuenTenpoFC ();
					if (! ( ($data ['応援ｴﾗｰ件数'] ?? false) || ($data ['勤怠ｴﾗｰ件数'] ?? false))) {
						return null;
					}
					$out ['未処理件数'] = $data ['応援ｴﾗｰ件数'] . '(件)';
					$out['count'] = $data ['応援ｴﾗｰ件数'];
					$out ['件数取得日時'] = $data ['処理日時'] . '時点';
					return $out;
				case 1 :
					$data = $this->indexCommonUnprogData ( $item ['ID'] );
					if (! (($data ['店舗未処理件数'] ?? false) || ($data ['企業未処理件数'] ?? false))) {
						return null;
					}

					$out ['未処理件数'] = [
							'本部 ' . ($data ['店舗未処理件数'] ?? 0) . '(件)',
							'全社' . ($data ['企業未処理件数'] ?? 0) . '(件)'
					];
					$out['count'] = $data ['企業未処理件数'] ?? 0;
					$out ['件数取得日時'] = $data ['処理日時'] . ' 時点';
					$out ['コメント'] = '※業者未出荷件数も含みます';
					return $out;
				case 2 :
					$data = $this->indexCommonUnprogData ( $item ['ID'] );
					if (! (($data ['店舗未処理件数'] ?? false) || ($data ['企業未処理件数'] ?? false))) {
						return null;
					}

					$out ['未処理件数'] = [
							'本部 ' . ($data ['店舗未処理件数'] ?? 0) . '(件)',
							'全社' . ($data ['企業未処理件数'] ?? 0) . '(件)'
					];
					$out['count'] = ($data ['企業未処理件数'] ?? 0);
					$out ['件数取得日時'] = $data ['処理日時'] . ' 時点';
					$out ['コメント'] = '※未出荷、未検品伝票は含みません';
					return $out;
				case 3 :
					$data = $this->indexCommonUnprogData ( $item ['ID'] );
					if (! ( ($data ['店舗未処理件数'] ?? false) || ($data ['企業未処理件数'] ?? false))) {
						return null;
					}
					$out['count'] =  ($data ['企業未処理件数'] ?? 0);
					$out ['未処理件数'] = $data ['企業未処理件数'] . '(件)';
					$out ['件数取得日時'] = $data ['処理日時'] . ' 時点';
					return $out;
				case 4 :
					$data = $this->indexCommonUnprogData ( $item ['ID'] );
					$out ['未処理件数'] = $data ['企業未処理文言'];
					$out ['件数取得日時'] = $data ['処理日時'] . ' 時点';
					return $out;
					
					
				case 27 :
					if($this->kintaiShiyoKubun() != "2"){
					     return false;
					}
					
					$tenpo = $zensya = null;
					try {
						$tenpo = $this->indexKensyuTenpo ();
					} catch ( \App\Common\Exception\AspitNoRecordException $e ) {
					}
					try {
						$zensya = $this->indexKensyuZensya ();
					} catch ( \App\Common\Exception\AspitNoRecordException $e ) {
					}
					if (! (($tenpo ['研修完了予定者数'] ?? false) || ($zensya ['研修完了予定者数'] ?? false))) {
						return null;
					}

					$out ['未処理件数'] = [
							'本部 ' . ($tenpo ['研修完了予定者数'] ?? 0) . '(件)',
							'全社' . ($zensya ['研修完了予定者数'] ?? 0) . '(件)'
					];
					$out['count'] = $zensya ['研修完了予定者数'] ?? 0;
					$out ['件数取得日時'] = $zensya ['処理日付'] . '時点';
					return $out;
				case 37 :
					if($this->kintaiShiyoKubun() != "2"){
					     return false;
					}
					$data = $this->indexKensyuFC ();
					if (! ($data ['研修完了予定者数'] ?? false)) {
						return null;
					}
					$out ['未処理件数'] = $data ['研修完了予定者数'] . '(件)';
					$out['count'] = $data ['研修完了予定者数'];
					$out ['件数取得日時'] = $data ['処理日付'] . '時点';
					return $out;
					
			}
		} else if ($this->isUserType ( UserType::TENPO )) {
			switch ($item ['ID']) {
				case 21 :
					$data = $this->indexKintaiOuenTenpo ();
					if (! (($data ['勤怠ｴﾗｰ件数'] ?? false) || ($data ['応援ｴﾗｰ件数'] ?? false))) {
						return null;
					}
					$out['count'] = ($data ['勤怠ｴﾗｰ件数'] ?? 0);
					$out ['未処理件数'] = $data ['勤怠ｴﾗｰ件数'] . '(件)';
					$out ['件数取得日時'] = $data ['処理日時'] . ' 時点';
					return $out;
				case 22 :
					$data = $this->indexKintaiOuenTenpo ();
					if (! (($data ['勤怠ｴﾗｰ件数'] ?? false) || ($data ['応援ｴﾗｰ件数'] ?? false))) {
						return null;
					}
					$out['count'] = ($data ['応援ｴﾗｰ件数'] ?? 0);
					$out ['未処理件数'] = $data ['応援ｴﾗｰ件数'] . '(件)';
					$out ['件数取得日時'] = $data ['処理日時'] . ' 時点';
					return $out;
				case 1 :
					$data = $this->indexCommonUnprogData ( $item ['ID'] );
					$out['count'] = ($data ['店舗未処理件数'] ?? 0);
					if(!$out['count']){
						return null;
					}
					$out ['未処理件数'] = $data ['店舗未処理件数'] . '(件)';
					$out ['件数取得日時'] = $data ['処理日時'] . ' 時点';
					$out ['コメント'] = '※業者未出荷件数も含みます';
					return $out;
				case 2 :
					$data = $this->indexCommonUnprogData ( $item ['ID'] );
					$out['count'] = ($data ['店舗未処理件数'] ?? 0);
					if(!$out['count']){
						return null;
					}
					$out ['未処理件数'] = $data ['店舗未処理件数'] . '(件)';
					$out ['件数取得日時'] = $data ['処理日時'] . ' 時点';
					$out ['コメント'] = '※未出荷、未検品伝票は含みません';
					return $out;
				case 27 :
					if($this->kintaiShiyoKubun() != "2"){
					     return false;
					}
					$data = $this->indexKensyuTenpo ();
					if (! (($data ['研修完了予定者数'] ?? false) || ($data ['研修完了予定者数'] ?? false))) {
						return null;
					}
					$out['count'] = ($data ['研修完了予定者数'] ?? 0);
					$out ['未処理件数'] = $data ['研修完了予定者数'] . '(件)';
					$out ['件数取得日時'] = $data ['処理日付'] . ' 時点';
					return $out;
			}
		} else if ($this->isUserType ( UserType::SHIIRE )) {
			$data = $this->indexCommonUnprogData ( $item ['ID'] );
			$out['count'] = ($data ['業者未処理件数'] ?? 0);
			$out ['未処理件数'] = $data ['業者未処理件数'] . '(件)';
			$out ['件数取得日時'] = $data ['処理日時'] . ' 時点';
			if ($item ['ID'] == 12) {
				$out ['コメント'] = '※未出荷、未検品伝票は含みません';
			}
			return $out;
		}
		return null;
	}

	/**
	 * 表示対象データかを返す
	 * @param array $item indexGetUnProgDataItemの1レコード
	 */
	private function indexIsHyoziTaisyo(array $item): bool{
		return empty($item['M_ID']) && $item['DEF_表示ﾌﾗｸﾞ'] == 1
			|| !empty($item['M_ID']) && $item['表示ﾌﾗｸﾞ'] == 1;
	}

	/**
	 * 未処理データに該当する、使用可能なメニュー情報を取得する
	 * @return array
	 */
	private function indexGetUnProgDataItem(){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT MNT_未処理データ一覧表示項目.ID
			      ,MNT_未処理データ一覧表示項目.項目名称
			      ,MNT_未処理データ一覧表示項目.表示設定区分
			      ,MNT_未処理データ一覧表示項目.表示設定共有ID
			      ,MNT_未処理データ一覧表示項目.表示判定URL1
			      ,MNT_未処理データ一覧表示項目.表示判定URL2
			      ,MNT_未処理データ一覧表示項目.表示判定URL3
			      ,MNT_未処理データ一覧表示項目.遷移先URL1
			      ,MNT_未処理データ一覧表示項目.遷移先URL2
			      ,MNT_未処理データ一覧表示項目.遷移先URL3
			      ,MNT_未処理データ一覧表示項目.遷移パラメータ1
			      ,MNT_未処理データ一覧表示項目.遷移パラメータ2
			      ,MNT_未処理データ一覧表示項目.遷移パラメータ3
			      ,M_未処理データ一覧表示設定.ID AS M_ID
			      ,M_未処理データ一覧表示設定.表示ﾌﾗｸﾞ
			      ,M_未処理データ一覧表示設定.表示設定日数
			      ,M_未処理データ一覧表示設定_デフォルト.ID AS DEF_ID
			      ,M_未処理データ一覧表示設定_デフォルト.表示ﾌﾗｸﾞ AS DEF_表示ﾌﾗｸﾞ
			      ,M_未処理データ一覧表示設定_デフォルト.表示設定日数 AS DEF_表示設定日数
			  FROM MNT_未処理データ一覧表示項目

			  LEFT JOIN M_未処理データ一覧表示設定
			    ON CASE WHEN MNT_未処理データ一覧表示項目.表示設定区分=0 THEN MNT_未処理データ一覧表示項目.表示設定共有ID ELSE MNT_未処理データ一覧表示項目.ID END = M_未処理データ一覧表示設定.ID
			     AND M_未処理データ一覧表示設定.利用者区分 = :kubun{$i}
			     AND M_未処理データ一覧表示設定.企業CD     = :comCd{$i}

			  LEFT JOIN M_未処理データ一覧表示設定 AS M_未処理データ一覧表示設定_デフォルト
			    ON CASE WHEN MNT_未処理データ一覧表示項目.表示設定区分=0 THEN MNT_未処理データ一覧表示項目.表示設定共有ID ELSE MNT_未処理データ一覧表示項目.ID END = M_未処理データ一覧表示設定_デフォルト.ID
			     AND M_未処理データ一覧表示設定_デフォルト.利用者区分 = :kubun{$i}
			     AND M_未処理データ一覧表示設定_デフォルト.企業CD     = 0
SQL;
		if($this->isUserType(UserType::SHIIRE)){
			$sql .= ' WHERE MNT_未処理データ一覧表示項目.仕入先対象ﾌﾗｸﾞ = 1';
		}
		if($this->isUserType(UserType::HONBU)){
			$sql .= ' WHERE MNT_未処理データ一覧表示項目.企業本部対象ﾌﾗｸﾞ = 1';
		}
		if($this->isUserType(UserType::TENPO)){
			$sql .= ' WHERE MNT_未処理データ一覧表示項目.企業店舗対象ﾌﾗｸﾞ = 1';
		}

		$sql .= <<< SQL
			ORDER BY MNT_未処理データ一覧表示項目.表示順
			        ,MNT_未処理データ一覧表示項目.ID
SQL;
		return $this->prepareWithData($sql)->selectArrayData();
	}

	function indexUnProgMenuData($linkUrl) {
		$i = new CountUpIdx();
		$sql = <<< SQL
			SELECT M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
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
			   WHERE M_ﾒﾆｭｰ定義.GPID = :userType{$i}
			     AND M_ﾒﾆｭｰ定義.ﾒﾆｭｰID IN
			                       (SELECT M_ﾒﾆｭｰ管理.ﾒﾆｭｰ番号
			                          FROM M_ﾒﾆｭｰ管理
			                         WHERE M_ﾒﾆｭｰ管理.企業CD = :comCd{$i}
			                           AND M_ﾒﾆｭｰ管理.ﾕｰｻﾞID = :userId{$i}
			                       )
			     AND WK_未使用ﾒﾆｭｰ.ﾒﾆｭｰID Is Null
			     AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.FDBﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			     AND ISNULL(M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.携帯ﾒﾆｭｰﾌﾗｸﾞ, 0) <> 1
			     AND M_ﾒﾆｭｰ定義.LinkURL LIKE '%' + :linkUrl{$i} + '%'
			ORDER BY M_ﾒﾆｭｰ定義.ﾒﾆｭｰID
					 ,M_ﾒﾆｭｰ定義.LinkURL
SQL;
		try{
			return $this->prepareWithData($sql,compact('linkUrl'))->selectFirstRow();
		}catch(\App\Common\Exception\AspitNoRecordException $e){
			return null;
		}
	}

	/**
	 * ■勤怠締アラート（本部・社員）
	 * @param array $item
	 * @param bool isPa
	 * @return array|mixed
	 */
	private function indexKintaiShimeAlertHonbu($item, $isPa = false){
		$i = new CountUpIdx();
		$sf = $isPa ? 'PA':'';
		$sql = <<< SQL
			SELECT WK.未締月度
			     , RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_勤怠基本.締日{$sf}, M_勤怠基本.月度ﾌﾗｸﾞ{$sf}), 10) as 未締月度終了日
			  FROM (SELECT 企業CD
			             , LEFT(Convert(Varchar, DATEADD(M, 1, MAX(締年月度{$sf}) + '/01'), 111), 7) AS 未締月度 --最大締月度の翌月度
			          FROM B_勤怠締F WITH(NOLOCK)
			         WHERE B_勤怠締F.企業CD = :comCd{$i}
			           AND 締年月度{$sf} <> ''
			         GROUP BY 企業CD
			       ) WK
			  LEFT JOIN
			       M_勤怠基本 WITH(NOLOCK)
			    ON M_勤怠基本.企業CD = WK.企業CD
			 WHERE RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_勤怠基本.締日{$sf}, M_勤怠基本.月度ﾌﾗｸﾞ{$sf}), 10) <= :alertData{$i}
SQL;
		return $this->prepareWithData($sql,$this->indexGetAlertDiffDateBy($item))->selectFirstRow();
	}


	/**
	 * ■(新)勤怠締アラート（本部・社員）
	 * @param array $item
	 * @param bool isPa
	 * @return array|mixed
	 */
	private function indexShinKintaiShimeAlertHonbu($item, $isPa = false){
	    $i = new CountUpIdx();
	    $sf = $isPa ? 'PA':'';
	    $sql = <<< SQL
			SELECT WK.未締月度
			     , RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_勤怠基本.締日{$sf}, M_勤怠基本.月度ﾌﾗｸﾞ{$sf}), 10) as 未締月度終了日
			  FROM (SELECT 企業CD
			             , LEFT(Convert(Varchar, DATEADD(M, 1, MAX(締年月度{$sf}) + '/01'), 111), 7) AS 未締月度 --最大締月度の翌月度
			          FROM B_勤怠実績締F WITH(NOLOCK)
			         WHERE B_勤怠実績締F.企業CD = :comCd{$i}
			           AND 締年月度{$sf} <> ''
			         GROUP BY 企業CD
			       ) WK
			  LEFT JOIN
			       M_勤怠基本 WITH(NOLOCK)
			    ON M_勤怠基本.企業CD = WK.企業CD
			 WHERE RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_勤怠基本.締日{$sf}, M_勤怠基本.月度ﾌﾗｸﾞ{$sf}), 10) <= :alertData{$i}
SQL;
	    return $this->prepareWithData($sql,$this->indexGetAlertDiffDateBy($item))->selectFirstRow();
	}

	/**
	 * ■勤怠締アラート（FC）
	 * @param array $item
	 * @param bool isPa
	 * @return array|mixed
	 */
	private function indexKintaiShimeAlertFC($item, $isPa = false){
		$i = new CountUpIdx();
		$sf = $isPa ? 'PA':'';

		$sql = <<< SQL
			SELECT WK.未締月度
			     , RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_勤怠基本.締日{$sf}, M_勤怠基本.月度ﾌﾗｸﾞ{$sf}), 10) as 未締月度終了日
			  FROM (SELECT WK_店舗.企業CD
			             , LEFT(Convert(Varchar, DATEADD(M, 1, MAX(B_勤怠締F.締年月度{$sf}) + '/01'), 111), 7) AS 未締月度 --最大締月度の翌月度
			          FROM B_勤怠締F WITH(NOLOCK)
			         INNER JOIN
			               (SELECT 企業CD
			                     , 店舗CD
			                  FROM M_店舗 WITH(NOLOCK)
			                 WHERE FCｵｰﾅｰ企業CD = :comCd{$i}
			               ) AS WK_店舗
			            ON WK_店舗.企業CD = B_勤怠締F.企業CD
			           AND WK_店舗.店舗CD = B_勤怠締F.店舗CD
			         WHERE 締年月度{$sf} <> ''
			         GROUP BY WK_店舗.企業CD
			       ) WK
			  LEFT JOIN
			       M_勤怠基本 WITH(NOLOCK)
			    ON M_勤怠基本.企業CD = WK.企業CD
			 WHERE RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_勤怠基本.締日{$sf}, M_勤怠基本.月度ﾌﾗｸﾞ{$sf}), 10) <= :alertData{$i}
			 ORDER BY 未締月度終了日
SQL;
		return $this->prepareWithData($sql,$this->indexGetAlertDiffDateBy($item))->selectFirstRow();
	}

	/**
	 * ■(新)勤怠締アラート（FC）
	 * @param array $item
	 * @param bool isPa
	 * @return array|mixed
	 */
	private function indexShinKintaiShimeAlertFC($item, $isPa = false){
	    $i = new CountUpIdx();
	    $sf = $isPa ? 'PA':'';

	    $sql = <<< SQL
			SELECT WK.未締月度
			     , RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_勤怠基本.締日{$sf}, M_勤怠基本.月度ﾌﾗｸﾞ{$sf}), 10) as 未締月度終了日
			  FROM (SELECT WK_店舗.企業CD
			             , LEFT(Convert(Varchar, DATEADD(M, 1, MAX(B_勤怠実績締F.締年月度{$sf}) + '/01'), 111), 7) AS 未締月度 --最大締月度の翌月度
			          FROM B_勤怠実績締F WITH(NOLOCK)
			         INNER JOIN
			               (SELECT 企業CD
			                     , 店舗CD
			                  FROM M_店舗 WITH(NOLOCK)
			                 WHERE FCｵｰﾅｰ企業CD = :comCd{$i}
			               ) AS WK_店舗
			            ON WK_店舗.企業CD = B_勤怠実績締F.企業CD
			           AND WK_店舗.店舗CD = B_勤怠実績締F.店舗CD
			         WHERE 締年月度{$sf} <> ''
			         GROUP BY WK_店舗.企業CD
			       ) WK
			  LEFT JOIN
			       M_勤怠基本 WITH(NOLOCK)
			    ON M_勤怠基本.企業CD = WK.企業CD
			 WHERE RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_勤怠基本.締日{$sf}, M_勤怠基本.月度ﾌﾗｸﾞ{$sf}), 10) <= :alertData{$i}
			 ORDER BY 未締月度終了日
SQL;
	    return $this->prepareWithData($sql,$this->indexGetAlertDiffDateBy($item))->selectFirstRow();
	}

	/**
	 * 違算人件費対象有無(本部)
	 * @param unknown $item
	 * @return array|mixed
	 */
	private function indexIsanZinkenhiHonbu($item){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT TOP 1 *
			  FROM [B_勤怠再計算対象] WITH(NOLOCK)
			 INNER JOIN
			       [VM_社員勤怠基本] WITH(NOLOCK)
			    ON [VM_社員勤怠基本].[企業CD] = [B_勤怠再計算対象].[企業CD]
			   AND [VM_社員勤怠基本].[社員CD] = [B_勤怠再計算対象].[社員CD]
			  LEFT JOIN
			       [B_勤怠締F] WK_勤怠締F_企業 WITH(NOLOCK)
			    ON [WK_勤怠締F_企業].[企業CD] = [B_勤怠再計算対象].[企業CD]
			   AND [WK_勤怠締F_企業].[店舗CD] = 0
			  LEFT JOIN
			       [B_勤怠締F] WK_勤怠締F_店舗 WITH(NOLOCK)
			    ON [WK_勤怠締F_店舗].[企業CD] = [B_勤怠再計算対象].[企業CD]
			   AND [WK_勤怠締F_店舗].[店舗CD] = CASE WHEN [VM_社員勤怠基本].[新店舗開始日] <= LEFT(dbo.fn_GetGetsudoHanni2(B_勤怠再計算対象.対象月度, [VM_社員勤怠基本].締日, [VM_社員勤怠基本].月度ﾌﾗｸﾞ), 10)
			                                         THEN [VM_社員勤怠基本].[新店舗CD]
			                                         ELSE [VM_社員勤怠基本].[店舗CD]
			                                     END

			 WHERE [B_勤怠再計算対象].[企業CD] = :comCd{$i}
			   AND [B_勤怠再計算対象].[対象月度] >= :prevMonth{$i}
			   AND [B_勤怠再計算対象].[対象月度] > CASE WHEN [VM_社員勤怠基本].[社員区分] = 0
			                                            THEN ISNULL(WK_勤怠締F_店舗.[締年月度], ISNULL(WK_勤怠締F_企業.[締年月度], ''))
			                                            ELSE ISNULL(WK_勤怠締F_店舗.[締年月度PA], ISNULL(WK_勤怠締F_企業.[締年月度PA], ''))
			                                        END

SQL;
		return $this->prepareWithData(
				$sql
				,['prevMonth' => date('Y/m', strtotime('last day of previous month'))]
				)->selectFirstRow();
	}


	/**
	 * (新)違算人件費対象有無(本部)
	 * @param unknown $item
	 * @return array|mixed
	 */
	private function indexShinIsanZinkenhiHonbu($item){
	    $i = new CountUpIdx();

	    $sql = <<< SQL
			SELECT TOP 1 *
			  FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
			 INNER JOIN
			       [VM_社員勤怠基本] WITH(NOLOCK)
			    ON [VM_社員勤怠基本].[企業CD] = [B_勤怠実績再計算対象].[企業CD]
			   AND [VM_社員勤怠基本].[社員CD] = [B_勤怠実績再計算対象].[社員CD]
			  LEFT JOIN
			       [B_勤怠実績締F] WK_勤怠締F_企業 WITH(NOLOCK)
			    ON [WK_勤怠締F_企業].[企業CD] = [B_勤怠実績再計算対象].[企業CD]
			   AND [WK_勤怠締F_企業].[店舗CD] = 0
			  LEFT JOIN
			       [B_勤怠実績締F] WK_勤怠締F_店舗 WITH(NOLOCK)
			    ON [WK_勤怠締F_店舗].[企業CD] = [B_勤怠実績再計算対象].[企業CD]
			   AND [WK_勤怠締F_店舗].[店舗CD] = CASE WHEN [VM_社員勤怠基本].[新店舗開始日] <= LEFT(dbo.fn_GetGetsudoHanni2(B_勤怠実績再計算対象.対象月度, [VM_社員勤怠基本].締日, [VM_社員勤怠基本].月度ﾌﾗｸﾞ), 10)
			                                         THEN [VM_社員勤怠基本].[新店舗CD]
			                                         ELSE [VM_社員勤怠基本].[店舗CD]
			                                     END

			 WHERE [B_勤怠実績再計算対象].[企業CD] = :comCd{$i}
			   AND [B_勤怠実績再計算対象].[対象月度] >= :prevMonth{$i}
			   AND [B_勤怠実績再計算対象].[対象月度] > CASE WHEN [VM_社員勤怠基本].[社員区分] = 0
			                                            THEN ISNULL(WK_勤怠締F_店舗.[締年月度], ISNULL(WK_勤怠締F_企業.[締年月度], ''))
			                                            ELSE ISNULL(WK_勤怠締F_店舗.[締年月度PA], ISNULL(WK_勤怠締F_企業.[締年月度PA], ''))
			                                        END

SQL;
	    return $this->prepareWithData(
	        $sql
	        ,['prevMonth' => date('Y/m', strtotime('last day of previous month'))]
	        )->selectFirstRow();
	}



	/**
	 * 違算人件費対象有無(全社)
	 * @return array|mixed
	 */
	private function indexIsanZinkenhiZensya(){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT TOP 1 *
			  FROM [B_勤怠再計算対象] WITH(NOLOCK)
			 INNER JOIN
			       [VM_社員勤怠基本] WITH(NOLOCK)
			    ON [VM_社員勤怠基本].[企業CD] = [B_勤怠再計算対象].[企業CD]
			   AND [VM_社員勤怠基本].[社員CD] = [B_勤怠再計算対象].[社員CD]
			 INNER JOIN
			       (SELECT 企業CD
			             , 店舗CD
			          FROM M_店舗 WITH(NOLOCK)
			         WHERE FCｵｰﾅｰ企業CD = :comCd{$i}
			       ) AS WK_店舗
			    ON [WK_店舗].[企業CD] = [B_勤怠再計算対象].[企業CD]
			   AND [WK_店舗].[店舗CD] = CASE WHEN [VM_社員勤怠基本].[新店舗開始日] <= LEFT(dbo.fn_GetGetsudoHanni2(B_勤怠再計算対象.対象月度, [VM_社員勤怠基本].締日, [VM_社員勤怠基本].月度ﾌﾗｸﾞ), 10)
			                                 THEN [VM_社員勤怠基本].[新店舗CD]
			                                 ELSE [VM_社員勤怠基本].[店舗CD]
			                             END
			  LEFT JOIN
			       [B_勤怠締F] WK_勤怠締F_企業 WITH(NOLOCK)
			    ON [WK_勤怠締F_企業].[企業CD] = [B_勤怠再計算対象].[企業CD]
			   AND [WK_勤怠締F_企業].[店舗CD] = 0
			  LEFT JOIN
			       [B_勤怠締F] WK_勤怠締F_店舗 WITH(NOLOCK)
			    ON [WK_勤怠締F_店舗].[企業CD] = [B_勤怠再計算対象].[企業CD]
			   AND [WK_勤怠締F_店舗].[店舗CD] = CASE WHEN [VM_社員勤怠基本].[新店舗開始日] <= LEFT(dbo.fn_GetGetsudoHanni2(B_勤怠再計算対象.対象月度, [VM_社員勤怠基本].締日, [VM_社員勤怠基本].月度ﾌﾗｸﾞ), 10)
			                                         THEN [VM_社員勤怠基本].[新店舗CD]
			                                         ELSE [VM_社員勤怠基本].[店舗CD]
			                                     END
			 WHERE [B_勤怠再計算対象].[対象月度] >= :prevMonth{$i}
			   AND [B_勤怠再計算対象].[対象月度] > CASE WHEN [VM_社員勤怠基本].[社員区分] = 0
			                                            THEN ISNULL(WK_勤怠締F_店舗.[締年月度], ISNULL(WK_勤怠締F_企業.[締年月度], ''))
			                                            ELSE ISNULL(WK_勤怠締F_店舗.[締年月度PA], ISNULL(WK_勤怠締F_企業.[締年月度PA], ''))
													END

SQL;
		return $this->prepareWithData(
				$sql
				,['prevMonth' => date('Y/m', strtotime('last day of previous month'))]
				)->selectFirstRow();
	}


	/**
	 * (新)違算人件費対象有無(全社)
	 * @return array|mixed
	 */
	private function indexShinIsanZinkenhiZensya(){
	    $i = new CountUpIdx();

	    $sql = <<< SQL
			SELECT TOP 1 *
			  FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
			 INNER JOIN
			       [VM_社員勤怠基本] WITH(NOLOCK)
			    ON [VM_社員勤怠基本].[企業CD] = [B_勤怠実績再計算対象].[企業CD]
			   AND [VM_社員勤怠基本].[社員CD] = [B_勤怠実績再計算対象].[社員CD]
			 INNER JOIN
			       (SELECT 企業CD
			             , 店舗CD
			          FROM M_店舗 WITH(NOLOCK)
			         WHERE FCｵｰﾅｰ企業CD = :comCd{$i}
			       ) AS WK_店舗
			    ON [WK_店舗].[企業CD] = [B_勤怠実績再計算対象].[企業CD]
			   AND [WK_店舗].[店舗CD] = CASE WHEN [VM_社員勤怠基本].[新店舗開始日] <= LEFT(dbo.fn_GetGetsudoHanni2(B_勤怠実績再計算対象.対象月度, [VM_社員勤怠基本].締日, [VM_社員勤怠基本].月度ﾌﾗｸﾞ), 10)
			                                 THEN [VM_社員勤怠基本].[新店舗CD]
			                                 ELSE [VM_社員勤怠基本].[店舗CD]
			                             END
			  LEFT JOIN
			       [B_勤怠実績締F] WK_勤怠締F_企業 WITH(NOLOCK)
			    ON [WK_勤怠締F_企業].[企業CD] = [B_勤怠実績再計算対象].[企業CD]
			   AND [WK_勤怠締F_企業].[店舗CD] = 0
			  LEFT JOIN
			       [B_勤怠実績締F] WK_勤怠締F_店舗 WITH(NOLOCK)
			    ON [WK_勤怠締F_店舗].[企業CD] = [B_勤怠実績再計算対象].[企業CD]
			   AND [WK_勤怠締F_店舗].[店舗CD] = CASE WHEN [VM_社員勤怠基本].[新店舗開始日] <= LEFT(dbo.fn_GetGetsudoHanni2(B_勤怠実績再計算対象.対象月度, [VM_社員勤怠基本].締日, [VM_社員勤怠基本].月度ﾌﾗｸﾞ), 10)
			                                         THEN [VM_社員勤怠基本].[新店舗CD]
			                                         ELSE [VM_社員勤怠基本].[店舗CD]
			                                     END
			 WHERE [B_勤怠実績再計算対象].[対象月度] >= :prevMonth{$i}
			   AND [B_勤怠実績再計算対象].[対象月度] > CASE WHEN [VM_社員勤怠基本].[社員区分] = 0
			                                            THEN ISNULL(WK_勤怠締F_店舗.[締年月度], ISNULL(WK_勤怠締F_企業.[締年月度], ''))
			                                            ELSE ISNULL(WK_勤怠締F_店舗.[締年月度PA], ISNULL(WK_勤怠締F_企業.[締年月度PA], ''))
													END

SQL;
	    return $this->prepareWithData(
	        $sql
	        ,['prevMonth' => date('Y/m', strtotime('last day of previous month'))]
	        )->selectFirstRow();
	}


	/**
	 *
	 */
	private function indexMisyouninJugyoin(){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT COUNT(*)
			  FROM M_社員 WITH (NOLOCK)
			 WHERE 企業CD = :comCd{$i}
			   AND 本部承認区分 = 0
SQL;
		return $this->prepareWithData($sql)->selectCaluculateFirst();

	}
	/**
	 *
	 */
	private function indexMisyouninJugyoinFc(){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT COUNT(*)
			  FROM M_社員 WITH (NOLOCK)
			  LEFT JOIN
			       M_店舗 WK_現店舗
			    ON WK_現店舗.企業CD = M_社員.企業CD
			   AND WK_現店舗.店舗CD = M_社員.店舗CD
			  LEFT JOIN
			       M_店舗 WK_新店舗
			    ON WK_新店舗.企業CD = M_社員.企業CD
			   AND WK_新店舗.店舗CD = M_社員.店舗CD
			 WHERE (WK_現店舗.FCｵｰﾅｰ企業CD = :comCd{$i}
			        OR WK_新店舗.FCｵｰﾅｰ企業CD = :comCd{$i} )
			   AND M_社員.本部承認区分 = 0
SQL;
		return $this->prepareWithData($sql)->selectCaluculateFirst();
	}

	/**
	 * ■営業日確定件数
	 * @return array|mixed
	 */
	private function indexEigyoubiCount(){
		$i = new CountUpIdx();

		$sql = "SELECT COUNT(*) FROM AK_日別売上F WHERE 企業CD =  :comCd{$i} ";
		return $this->prepareWithData($sql)->selectCaluculateFirst();
	}

	/**
	 * ■在庫締アラート
	 * @param array $item
	 * @return array|mixed
	 */
	private function indexZaikosime($item){
		$i = new CountUpIdx();

		$sql = <<< SQL
			SELECT WK.未締月度
			     , RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_企業.締日, M_企業.月度ﾌﾗｸﾞ), 10) as 未締月度終了日
			  FROM (SELECT 企業CD
			             , LEFT(Convert(Varchar, DATEADD(M, 1, 締年月 + '/01'), 111), 7) AS 未締月度 --最新締済み月度の翌月度
			          FROM M_在庫ｺﾝﾄﾛｰﾙ WITH(NOLOCK)
			         WHERE M_在庫ｺﾝﾄﾛｰﾙ.企業CD = :comCd{$i}
			       ) WK
			  LEFT JOIN
			       M_企業 WITH(NOLOCK)
			    ON M_企業.企業CD = WK.企業CD
			 WHERE RIGHT(dbo.fn_GetGetsudoHanni2(WK.未締月度, M_企業.締日, M_企業.月度ﾌﾗｸﾞ), 10) <= :alertData{$i}
SQL;
		return $this->prepareWithData(
				$sql
				,$this->indexGetAlertDiffDateBy($item)
				)->selectFirstRow();
	}

	/**
	 * ■勤怠・応援データエラー件数
	 * @return array|mixed
	 */
	private function indexKintaiOuenTenpo(){
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT
    MAX(処理日時) AS 処理日時
   ,SUM(勤怠ｴﾗｰ件数 + 勤怠応援者ｴﾗｰ件数) AS 勤怠ｴﾗｰ件数
   ,SUM(応援元ｴﾗｰ件数 + 応援先ｴﾗｰ件数) AS 応援ｴﾗｰ件数
  FROM L_企業ｴﾗｰﾃﾞｰﾀ
  GROUP BY 企業CD,店舗CD
  HAVING 企業CD  = :comCd{$i}
    AND  店舗CD  = :brcCd{$i}
    AND (ISNULL(SUM(勤怠ｴﾗｰ件数 + 勤怠応援者ｴﾗｰ件数),0)> 0
      OR ISNULL(SUM(応援元ｴﾗｰ件数 + 応援先ｴﾗｰ件数),0)> 0 )
SQL;
		return $this->prepareWithData($sql)->selectFirstRow();
	}


	/**
	 * ■勤怠・応援データエラー件数
	 * @return array|mixed
	 */
	private function indexKintaiOuenZensya(){
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT
    MAX(処理日時) AS 処理日時
   ,SUM(勤怠ｴﾗｰ件数 + 勤怠応援者ｴﾗｰ件数) AS 勤怠ｴﾗｰ件数
   ,SUM(応援元ｴﾗｰ件数 + 応援先ｴﾗｰ件数) AS 応援ｴﾗｰ件数
  FROM L_企業ｴﾗｰﾃﾞｰﾀ
  GROUP BY 企業CD
  HAVING 企業CD  = :comCd{$i}
    AND (ISNULL(SUM(勤怠ｴﾗｰ件数 + 勤怠応援者ｴﾗｰ件数),0)> 0
      OR ISNULL(SUM(応援元ｴﾗｰ件数 + 応援先ｴﾗｰ件数),0)> 0 )
SQL;
		return $this->prepareWithData($sql)->selectFirstRow();
	}


	/**
	 * ■勤怠・応援データエラー件数
	 * @return array|mixed
	 */
	private function indexKintaiOuenTenpoFC(){
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT
    MAX(処理日時) AS 処理日時
   ,SUM(勤怠ｴﾗｰ件数 + 勤怠応援者ｴﾗｰ件数) AS 勤怠ｴﾗｰ件数
   ,SUM(応援元ｴﾗｰ件数 + 応援先ｴﾗｰ件数) AS 応援ｴﾗｰ件数
　FROM MT_店舗選択表示_See
  LEFT JOIN L_企業ｴﾗｰﾃﾞｰﾀ
　  ON  MT_店舗選択表示_See.表示企業CD = L_企業ｴﾗｰﾃﾞｰﾀ.企業CD
　  AND MT_店舗選択表示_See.表示店舗CD = L_企業ｴﾗｰﾃﾞｰﾀ.店舗CD
  GROUP BY ﾛｸﾞｵﾝ企業CD,表示切替日
  HAVING MT_店舗選択表示_See.ﾛｸﾞｵﾝ企業CD  = :comCd{$i}
    AND MT_店舗選択表示_See.表示切替日 >= :sysDate{$i}
    AND (ISNULL(SUM(勤怠ｴﾗｰ件数 + 勤怠応援者ｴﾗｰ件数),0)> 0
      OR ISNULL(SUM(応援元ｴﾗｰ件数 + 応援先ｴﾗｰ件数),0)> 0 )
SQL;
		return $this->prepareWithData($sql)->selectFirstRow();
	}
	
	
	/**
	 * ■研修完了終了予定人数(全社)
	 * @return array|mixed
	 */
	private function indexKensyuZensya(){
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT
  MAX(処理日付) AS 処理日付
  , COUNT(*) AS 研修完了予定者数
FROM
 B_研修終了通知F
GROUP BY
  企業CD
HAVING
  企業CD = :comCd{$i} 
SQL;
		return $this->prepareWithData($sql)->selectFirstRow();
	}
	
	/**
	 * ■研修完了終了予定人数(店舗)
	 * @return array|mixed
	 */
	private function indexKensyuTenpo(){
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT
  MAX(処理日付) AS 処理日付
  , COUNT(*) AS 研修完了予定者数
FROM
  B_研修終了通知F 
GROUP BY
  企業CD
  , 店舗CD 
HAVING
  企業CD = :comCd{$i}
  AND 店舗CD = :brcCd{$i}
SQL;
		return $this->prepareWithData($sql)->selectFirstRow();
	}
	
	/**
	 * ■研修完了終了予定人数(FC)
	 * @return array|mixed
	 */
	private function indexKensyuFC(){
		$i = new CountUpIdx();

		$sql = <<< SQL
SELECT
  MAX(処理日付) AS 処理日付
  , COUNT(*) AS 研修完了予定者数 
FROM
  M_店舗 WITH (NOLOCK) 
  INNER JOIN B_研修終了通知F 
    ON M_店舗.企業CD = B_研修終了通知F.企業CD 
    AND M_店舗.店舗CD = B_研修終了通知F.店舗CD 
  INNER JOIN M_企業修正 
    ON M_企業修正.企業CD = M_店舗.企業CD 
  INNER JOIN M_店舗詳細 
    ON M_店舗詳細.企業CD = M_店舗.企業CD 
    AND M_店舗詳細.店舗CD = M_店舗.店舗CD 
    AND ( 
      CASE 
        WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付 <> '9999/99/99' 
          THEN CONVERT( 
          VARCHAR
          , DATEADD(MONTH, M_企業修正.終了店舗表示期間, M_店舗詳細.ASPITデータ終了日付)
          , 111
        ) 
        ELSE '9999/99/99' 
        END
    ) >= CONVERT(VARCHAR, GETDATE(), 111) 
WHERE
  M_店舗.FCｵｰﾅｰ企業CD = :comCd{$i}
GROUP BY
  FCｵｰﾅｰ企業CD
SQL;
		return $this->prepareWithData($sql)->selectFirstRow();
	}
	

	private function indexCommonUnprogData($unProgId){
		$i = new CountUpIdx();

		if($this->isUserType(UserType::SHIIRE)){
			$sql = <<< SQL
				SELECT 処理日時
				      ,業者未処理件数
				  FROM L_業者未処理ﾃﾞｰﾀ
				 WHERE 業者CD = :comCd{$i}
				   AND 営業所CD = :brcCd{$i}
				   AND ID = :unProgId{$i}
SQL;
		}else{
			$sql = <<< SQL
				SELECT 処理日時,店舗未処理件数,企業未処理件数,企業未処理文言
				  FROM L_企業未処理ﾃﾞｰﾀ
				 WHERE 企業CD = :comCd{$i}
				   AND 店舗CD = :brcCd{$i}
				   AND ID = :unProgId{$i}
SQL;
		}
		return $this->prepareWithData($sql, compact('unProgId'))->selectFirstRow();
	}

	private function indexGetAlertAddDateBy($item){
		$alertDay = $item['表示設定日数'] ?? $item['DEF_表示設定日数'];
		return ['alertData' => date('Y/m/d', strtotime("{$this->data['sysDate']} +{$alertDay} days"))];
	}
	private function indexGetAlertDiffDateBy($item){
		$alertDay = $item['表示設定日数'] ?? $item['DEF_表示設定日数'];
		return ['alertData' => date('Y/m/d', strtotime("{$this->data['sysDate']} -{$alertDay} days"))];
	}

    //以下はTopDaoクラスだけで使われることを想定するためのもの。
    /**
     * SQL文を実行する準備を行い、プリペアドステートメントクラスのオブジェクトを返す。
     *
     * @param string $sql                SQL文。
     * @param int    $queryTimeoutSecond タイムアウト秒数
     * @param int    $recompileOption    RecompileOptionの定数（NONE(1):RECOMPILEなし、ANALYZE(2):要否を解析、FORCE(3):RECOMPILEあり）
     * @param array  $options            PDO::prepareのdriver_optionsを参照。
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitDatabaseException DBエラー発生時
     */
    abstract protected function prepare(string $sql, int $recompileOption = 0, int $queryTimeoutSecond = 0, array $options = []): AspitStatement;
	/**
	 * クラス変数をバインドしたstmtを返す
	 * @param string $sql
	 * @return AspitStatement
	 */
	abstract protected function prepareWithData(string $sql, array $data = []): AspitStatement;
	/**
	 * プリアドステートメント用のバインドメソッド
	 * @param string $sql: SQL文。パラメーター名は [:{パラメーター名}{連番}{str|int|bool}]とすること
	 * @param array $valueData: バインドするパラメーターの連装配列 添え字は$sql内のパラメーターと一致させること
	 * @return \App\Common\Dao\AspitStatement
	 */
	abstract protected function prepareAndBindValueArray(string $sql, array $valueData): AspitStatement;
	/**
	 * ユーザー区分と一致するか返す
	 * @param UserType $type
	 * @return bool
	 */
	abstract protected function isUserType(string ... $types) :bool;
}