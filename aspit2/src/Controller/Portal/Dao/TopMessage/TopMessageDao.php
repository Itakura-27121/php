<?php
/**
 * Aspit
 */
declare(strict_types = 1);

namespace App\Controller\Portal\Dao\TopMessage;

//App\Common
use App\Common\Dao\BaseAspitDao;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Enum\Portal\FileExtentionsImageType;
use App\Common\Enum\Portal\FileExtentionsPdfType;
use App\Common\Enum\Portal\ButtonStatus;
use PhpParser\Node\Expr\Array_;
use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Utility\Portal\CountUpIdx;
use Cake\Utility\Hash;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use PhpParser\Node\Stmt\Switch_;

/**
 * トップメッセージ用のDAOクラス。
 *
 * @category DataAccessObject
 */
class TopMessageDao extends BaseAspitPortalDao
{
    /**
     * 検索用CD取得
     * @return array
     * @throws AspitException DBエラー発生時
     */
	public function afGetKensakuCD(): array{
		$aspitSession = $this->info->getAspitSession();
		// ログイン種別の設定
		$logonComCode = $aspitSession->logonComCode();	// 企業CD取得
		$logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得
		$rows = array();

		$xSql = "";
		$xSql .= " SELECT [M_店舗].[企業CD]";
		$xSql .= "     ,  [M_店舗].[FCオーナー企業CD]";
		$xSql .= "     ,  [M_店舗].[FCザー企業CD]";
		$xSql .= "  FROM [M_店舗]";
		$xSql .= " WHERE [M_店舗].[企業CD] = :comcd";
		$xSql .= "   AND [M_店舗].[店舗CD] = :brccd";
		//プリペアドステートメント
		$stmt = $this->prepare($xSql);
		$stmt->bindIntValue('comcd', $logonComCode);
		$stmt->bindIntValue('brccd', $logonBrcCode);
		// 1行取得
		$rows = $stmt->selectFirstRow();
		$stmt = null;
		return $rows;
	}

	/**
	 * トップメッセージ検索結果一覧取得()
	 * @param string $data [ポストデータ]
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function afGetTopMessageListData($data,$afGetKensakuCD,$DispDispMode):array
	{
	    //システム日付取得
	    $date = date_create();
	    $agstrCreateDate = date('Y/m/d');
	    $nowDate = date('Y-m-d', strtotime($agstrCreateDate));
	    $logonUserType = $this->getAspitSession()->logonUserType();
	    // ログイン種別の設定
	    //検索用CD群
	    $data['afComCD'] = $afGetKensakuCD['企業CD'];
	    $data['afFCOCD'] = $afGetKensakuCD['FCオーナー企業CD'];
	    $data['afFCZCD'] = $afGetKensakuCD['FCザー企業CD'];

	    $i = new CountUpIdx(); //カウントアップ用変数
	    $data['nowDate'] = date("Y/m/d");
	    //検索キーワードの分割＆曖昧検索用処理
	    if($data['txtKeyword'] ?? false){
	        // option's'によって全角スペースを半角に変換
	        $data['txtKeyword'] = mb_convert_kana($data['txtKeyword'], 's');
	        //正規表現での文字列分割
	        $data['txtKeyword'] = preg_split('/ +/', $data['txtKeyword'], -1, PREG_SPLIT_NO_EMPTY) ?? [];
	        //全ての切り出した文字列に&val（曖昧検索用の%）をつけている
	        array_walk($data['txtKeyword'], function(&$val){ $val = $this->formatToFuzzySearch($val); });
	    }

	    $xSql = "";
	    $xSql .= " SELECT [PO_TOPﾒｯｾｰｼﾞ].[投稿番号]";
	    $xSql .= "     ,  [PO_TOPﾒｯｾｰｼﾞ].[内容1]";
		$xSql .= "     ,  [PO_TOPﾒｯｾｰｼﾞ].[内容2]";
	    $xSql .= "     ,  CONVERT(NVARCHAR, [PO_TOPﾒｯｾｰｼﾞ].[投稿開始日], 111) AS [投稿開始日]";
	    $xSql .= "     ,  CONVERT(NVARCHAR, [PO_TOPﾒｯｾｰｼﾞ].[投稿終了日], 111) AS [投稿終了日]";
	    $xSql .= "     ,  [PO_TOPﾒｯｾｰｼﾞ].[店舗CD]";
	    $xSql .= "     ,  [PO_TOPﾒｯｾｰｼﾞ].[ユーザID]";
	    $xSql .= "  FROM  [PO_TOPﾒｯｾｰｼﾞ]";
	    $xSql .= " WHERE (";
	    $xSql .= "        [PO_TOPﾒｯｾｰｼﾞ].[企業CD] = :afComCD{$i}";
	    // FCオーナー企業CDが存在する場合
	    If(($data['afFCOCD'])>0)
	    {
	        $xSql .= "     AND 検索対象   = 0";
	        $xSql .= "     OR [PO_TOPﾒｯｾｰｼﾞ].[企業CD] = :afFCOCD{$i}";
	    }
	    // FCザー企業CDが存在する場合
	    If(($data['afFCZCD'])>0)
	    {
	        $xSql .= "     OR [PO_TOPﾒｯｾｰｼﾞ].[企業CD] = :afFCZCD{$i}";
	        $xSql .= "     AND 検索対象   = 0";
	    }
	    $xSql .= "        )";

	    //$xSqlWhere開始
	    $xSqlWhere = "";
    	    //○内容が入力されているとき
    	    if (!empty($data["txtKeyword"])) {

        	    //SQL文作成開始
        	    $xSqlWhere .= " AND (";
        	    $txtKeywordSql = [];
        	    //(内容1)
        	        $paramSql = [];
        	        foreach ($data['txtKeyword'] as $num => $keyword){
        	            //キーワードに配列のキーである数と名前をつけて割り当てている
        	            $data['keyword'.$num.'naiyouA'] = $keyword;

        	            //文字結合してキーワードの数だけ作成している
        	            $paramSql[] = '([PO_TOPﾒｯｾｰｼﾞ].[内容1] LIKE :keyword'.$num.'naiyouA'.$i." ESCAPE '?' )";
        	        }
        	        $txtKeywordSql[] = implode(' AND ', $paramSql);

        	    //(内容2)
        	        $paramSql = [];
        	        foreach ($data['txtKeyword'] as $num => $keyword){
        	            //キーワードに配列のキーである数と名前をつけて割り当てている
        	            $data['keyword'.$num.'naiyouB'] = $keyword;
        	            //文字結合してキーワードの数だけ作成している
        	            $paramSql[] = '([PO_TOPﾒｯｾｰｼﾞ].[内容2] LIKE :keyword'.$num.'naiyouB'.$i." ESCAPE '?' )";
        	        }
        	        $txtKeywordSql[] = implode(' AND ', $paramSql);

        	    $xSqlWhere .= implode(' OR', $txtKeywordSql);
        	    $xSqlWhere .= ")";
    	    }

    	    //○ 掲載日From -- 入力がある場合
    	    if ($data["selFromYear"] <> "") {
    	        $data["selFrom"] = (new \DateTime())->setDate((int)$data["selFromYear"], (int)$data["selFromMonth"], (int)$data["selFromDay"])->format('Y/m/d');
    	        $xSqlWhere .= " AND [PO_TOPﾒｯｾｰｼﾞ].[投稿終了日] >= :selFrom{$i}";
    	    }
    	    //○ 掲載日To -- 入力がある場合
    	    if ($data["selToYear"] <> "") {
    	        $data["selTo"] = (new \DateTime())->setDate((int)$data["selToYear"], (int)$data["selToMonth"], (int)$data["selToDay"])->format('Y/m/d');
    	        $xSqlWhere .= " AND [PO_TOPﾒｯｾｰｼﾞ].[投稿開始日] <= :selTo{$i} ";
    	    }
    	    if($logonUserType == 4){
    	        $xSqlWhere .= " AND [PO_TOPﾒｯｾｰｼﾞ].[投稿開始日] <= GETDATE() ";
    	    }

	    //作成したWhere句を結合
	    $xSql .= $xSqlWhere;

        //OREDER BY句//
	    $xSql .= " ORDER BY";
	    $xSql .= "        case when ([PO_TOPﾒｯｾｰｼﾞ].[投稿開始日] > GETDATE()) then 1 else 0 end  DESC";
	    $xSql .= "     ,  case when ([PO_TOPﾒｯｾｰｼﾞ].[投稿終了日] < GETDATE()) then 1 else 0 end  ASC";
	    $xSql .= "     ,  [PO_TOPﾒｯｾｰｼﾞ].[投稿開始日]  DESC";
	    $xSql .= "     ,  [PO_TOPﾒｯｾｰｼﾞ].[投稿終了日]  DESC";


	    //SQL実行
	    //複数のプリペアドステートメントを行う
	    $stmt = $this->prepareAndBindValueArray($xSql,$data);

	    // 複数行取得
	    $rows = $stmt->selectArrayData();
	    $stmt = null;
        //掲載判定後のデータ
	    $finalrows = array();
	    $nowDate = date('Y/m/d', strtotime($agstrCreateDate));

	    //掲載ラジオボタン
	        foreach ($rows as $chkrows){
	            switch($data['apintKensakuTaisyo']){
	                case 1:
        	            if($chkrows['投稿開始日'] <= $nowDate && $nowDate <= $chkrows['投稿終了日']){
        	                array_push($finalrows, $chkrows); //掲載中
        	            }
    	            break;
	                case 2:
        	            if($chkrows['投稿終了日'] < $nowDate){
        	                array_push($finalrows, $chkrows);//過去
        	            }
    	            break;
	                default:
	                    array_push($finalrows, $chkrows);//全部
	                    break;
	           }
            }


	    //検索結果トップメッセージ総件数
	    $SearchDataCount = count($finalrows);
	    //表示件数によって検索結果の1ページを切り抜く
	    $from = $data["dispNum"] * (($data["hidMovePage"] ?? 1) -1);
	    $viewRows = array_slice($finalrows, $from, $data["dispNum"]);
	    //検索結果を返す
	    return [$viewRows,$SearchDataCount];
	}

	/**
	 * トップメッセージ取得　（編集・削除）
	 * @param int $data [投稿番号]
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function afGetInitData($data): array{
	    $aspitSession = $this->info->getAspitSession();
	    // ログイン種別の設定
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得
	    $logonUserId = $aspitSession->logonUserId();   // ユーザID取得
	    $rows = array();

	    $xSql = "";
	    $xSql .= " SELECT [PO_TOPﾒｯｾｰｼﾞ].[投稿番号]";
	    $xSql .= "     ,  [PO_TOPﾒｯｾｰｼﾞ].[内容1]";
	    $xSql .= "     ,  [PO_TOPﾒｯｾｰｼﾞ].[内容2]";
	    $xSql .= "     ,  CONVERT(NVARCHAR, [PO_TOPﾒｯｾｰｼﾞ].[投稿開始日], 111) AS [投稿開始日]";
	    $xSql .= "     ,  CONVERT(NVARCHAR, [PO_TOPﾒｯｾｰｼﾞ].[投稿終了日], 111) AS [投稿終了日]";
	    $xSql .= "     ,  [PO_TOPﾒｯｾｰｼﾞ].[検索対象]";
	    $xSql .= "  FROM [PO_TOPﾒｯｾｰｼﾞ]";
	    $xSql .= " WHERE [PO_TOPﾒｯｾｰｼﾞ].[投稿番号] = :toukouNo";
	    $xSql .= "   AND [PO_TOPﾒｯｾｰｼﾞ].[ﾕｰｻﾞID] = :userid";
	    $xSql .= "   AND [PO_TOPﾒｯｾｰｼﾞ].[店舗CD] = :brccd";
	    $xSql .= "   AND [PO_TOPﾒｯｾｰｼﾞ].[企業CD] = :comcd";
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('toukouNo', $data['toukouNo']);
	    $stmt->bindStrValue('userid', $logonUserId);
	    $stmt->bindIntValue('comcd', $logonComCode);
	    $stmt->bindIntValue('brccd', $logonBrcCode);
	    // 1行取得
	    $rows = $stmt->selectFirstRow();
	    $stmt = null;

	    return $rows;
	}

	/**
	 * 投稿先データの取得　
	 * @param int $data [投稿番号]
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function afGetToukousakiData($data): array{
	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得
	    $logonUserId = $aspitSession->logonUserId();   // ユーザID取得
	    $rows = array();

	    $xSql = "";
	    $xSql .= " SELECT [M_店舗].[店舗名称]";
	    $xSql .= "  FROM [M_店舗]";
	    $xSql .= " WHERE [M_店舗].[企業CD] = :comcd";
	    // 投稿対象が１の場合(直営店舗の)

	    If($data['apintToukouTaisyo'] == 1)
	    {
	        $xSql .= "     AND [M_店舗].[FCｵｰﾅｰ企業CD] = 0";
	    }
	    // 投稿対象が０の場合(全店舗)
	    elseif($data['apintToukouTaisyo'] == 0)
	    {
	        $xSql .= "     OR [M_店舗].[FCｻﾞｰ企業CD] = :comcd3";
	    }
	    $xSql .= "     OR [M_店舗].[FCｵｰﾅｰ企業CD] = :comcd2";
	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindIntValue('comcd', $logonComCode);
	    $stmt->bindIntValue('comcd2', $logonComCode);

	    if($data['apintToukouTaisyo'] == 0)
	    {
	       $stmt->bindIntValue('comcd3', $logonComCode);
	    }
	    // 複数行取得
	    $rows = $stmt->selectArrayData();
	    $stmt = null;

	    return $rows;
	}


	/**
	 * トップメッセージ削除処理
	 * @param string $apstrToukouCd [投稿番号]
	 * @param string $apintSeqNo [連番]
	 * @return true:正常終了 false:回答が存在するため削除不可
	 */
	public function afTopMessageDelete($data): int{
	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得
	    $logonUserId = $aspitSession->logonUserId();   // ユーザID取得

		$xSql = "";
		$xSql .= " DELETE";
		$xSql .= "  FROM [PO_TOPﾒｯｾｰｼﾞ]";
		$xSql .= " WHERE [PO_TOPﾒｯｾｰｼﾞ].[ﾕｰｻﾞID] = :userid";
		$xSql .= "  AND [PO_TOPﾒｯｾｰｼﾞ].[店舗CD] = :brccd";
		$xSql .= "  AND [PO_TOPﾒｯｾｰｼﾞ].[企業CD] = :comcd";
		$xSql .= "  AND [PO_TOPﾒｯｾｰｼﾞ].[投稿番号] = :toukouNo";

		//プリペアドステートメント
		$stmt = $this->prepare($xSql);
		$stmt->bindStrValue('toukouNo', $data['toukouNo']);
		$stmt->bindStrValue('userid', $logonUserId);
		$stmt->bindIntValue('comcd', $logonComCode);
		$stmt->bindIntValue('brccd', $logonBrcCode);

		// DELETE実行
		$rowCount = $stmt->executeSql();
		$stmt = NULL;

		return $rowCount;
	}

	/**
	 * トップメッセージ更新処理
	 * @param string $apstrToukouCd [投稿番号]
	 * @param string $apintSeqNo [連番]
	 * @return true:正常終了 false:回答が存在するため削除不可
	 */
	public function afTopMessageUpdate($data): int{
	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得
	    $logonUserId = $aspitSession->logonUserId();   // ユーザID取得
	    $data['FromDate'] = Date($data ['selFrom_Y'].'/'.$data['selFrom_M'].'/'.$data['selFrom_D']);
	    $data['ToDate'] = Date($data ['selTo_Y'].'/'.$data['selTo_M'].'/'.$data['selTo_D']);

	    $xSql = "";
	    $xSql .= " UPDATE [PO_TOPﾒｯｾｰｼﾞ]";
	    $xSql .= "  SET [PO_TOPﾒｯｾｰｼﾞ].[内容1] = :naiyou1";
	    $xSql .= "      ,[PO_TOPﾒｯｾｰｼﾞ].[内容2] = :naiyou2";
	    $xSql .= "      ,[PO_TOPﾒｯｾｰｼﾞ].[投稿開始日] = convert(date,:fromdate)";
	    $xSql .= "      ,[PO_TOPﾒｯｾｰｼﾞ].[投稿終了日] = convert(date,:todate)";
	    $xSql .= "      ,[PO_TOPﾒｯｾｰｼﾞ].[検索対象] = :taisyo";
	    $xSql .= "      ,[PO_TOPﾒｯｾｰｼﾞ].[更新日付] = FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')";
	    $xSql .= " WHERE [PO_TOPﾒｯｾｰｼﾞ].[ﾕｰｻﾞID] = :userid";
	    $xSql .= "   AND [PO_TOPﾒｯｾｰｼﾞ].[店舗CD] = :brccd";
	    $xSql .= "   AND [PO_TOPﾒｯｾｰｼﾞ].[企業CD] = :comcd";
	    $xSql .= "   AND [PO_TOPﾒｯｾｰｼﾞ].[投稿番号] = :toukouNo";

	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindStrValue('naiyou1', $data['apstrTourokuNaiyou1']);
	    $stmt->bindStrValue('naiyou2', $data['apstrTourokuNaiyou2']);
	    $stmt->bindStrValue('fromdate', $data['FromDate']);
	    $stmt->bindStrValue('todate', $data['ToDate']);
	    $stmt->bindIntValue('taisyo', $data['apintToukouTaisyo']);
	    $stmt->bindStrValue('toukouNo', $data['toukouNo']);
	    $stmt->bindStrValue('userid', $logonUserId);
	    $stmt->bindIntValue('comcd', $logonComCode);
	    $stmt->bindIntValue('brccd', $logonBrcCode);

	    // UPDATE実行
	    $rowCount = $stmt->executeSql();
	    $stmt = NULL;

	    return $rowCount;
	}


	/**
	 * トップメッセージ新規登録
	 *
	 * @param array $data リクエストデータの配列
	 * @param bool $isUpdate 更新処理の場合True
	 * @return boolean 復活した回答が存在する場合true
	 */
	public function afShinki($data) : int{

	    $data['hidtoukouNo'] = $this->GetCurrentSaiban();

	    $aspitSession = $this->info->getAspitSession();
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $logonBrcCode = $aspitSession->logonBrcCode();	// 店舗CD取得
	    $logonUserId = $aspitSession->logonUserId();   // ユーザID取得
	    $data['FromDate'] = Date($data ['selFrom_Y'].'/'.$data['selFrom_M'].'/'.$data['selFrom_D']);
	    $data['ToDate'] = Date($data ['selTo_Y'].'/'.$data['selTo_M'].'/'.$data['selTo_D']);


	    $sql = <<< SQL
			INSERT INTO  [PO_TOPﾒｯｾｰｼﾞ]
                        ([PO_TOPﾒｯｾｰｼﾞ].[投稿番号]
                        , [PO_TOPﾒｯｾｰｼﾞ].[内容1]
                        , [PO_TOPﾒｯｾｰｼﾞ].[内容2]
                        , [PO_TOPﾒｯｾｰｼﾞ].[投稿開始日]
                        , [PO_TOPﾒｯｾｰｼﾞ].[投稿終了日]
                        , [PO_TOPﾒｯｾｰｼﾞ].[検索対象]
                        , [PO_TOPﾒｯｾｰｼﾞ].[企業CD]
                        , [PO_TOPﾒｯｾｰｼﾞ].[店舗CD]
                        , [PO_TOPﾒｯｾｰｼﾞ].[ﾕｰｻﾞID]
                        , [PO_TOPﾒｯｾｰｼﾞ].[更新日付]
                        )
                          VALUES
                        ( :toukouNo
                        , :naiyou1
                        , :naiyou2
                        , :fromdate
                        , :todate
                        , :taisyo
                        , :comcd
                        , :brccd
                        , :userid
                        , FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
                        )
SQL;

	    //プリペアドステートメント
	    $stmt = $this->prepare($sql);
	    $stmt->bindStrValue('toukouNo', $data['hidtoukouNo']);
	    $stmt->bindStrValue('naiyou1', $data['apstrTourokuNaiyou1']);
	    $stmt->bindStrValue('naiyou2', $data['apstrTourokuNaiyou2']);
	    $stmt->bindStrValue('fromdate', $data['FromDate']);
	    $stmt->bindStrValue('todate', $data['ToDate']);
	    $stmt->bindIntValue('taisyo', $data['apintToukouTaisyo']);
	    $stmt->bindIntValue('comcd', $logonComCode);
	    $stmt->bindIntValue('brccd', $logonBrcCode);
	    $stmt->bindStrValue('userid', $logonUserId);

	    $rowCount = $stmt->executeSql();
	    return $rowCount;
	}

	/**
	 *　最新の採番取得
	 * @param $vintKigyoKbn 取得企業区分(0:全て 2:仕入先 3:企業 6:メーカー)
	 * @return string
	 */
	private function GetCurrentSaiban(): string
	{
	    $row = array();

		$sql = <<< SQL
			SELECT [M_投稿用採番].[最新番号]
			  FROM [M_投稿用採番]
			 WHERE [M_投稿用採番].[ｺﾝﾃﾝﾂID] = 'TOP'
SQL;
		try{
		    $toukouNo = $this->prepare($sql)->selectFirstData();
		}catch(\App\Common\Exception\AspitNoRecordException $e){
		    $sql = <<< SQL
				INSERT INTO [M_投稿用採番]
				     ( [M_投稿用採番].[ｺﾝﾃﾝﾂID]
				     , [M_投稿用採番].[ｺﾝﾃﾝﾂ名称]
				     , [M_投稿用採番].[最新番号]
				     , [M_投稿用採番].[更新日付]
				) VALUES (
				       'TOP'
				     , 'トップメッセージ'
				     , '00000001'
				     , :date
				)
SQL;
		    $stmt = $this->prepare($sql);
		    $stmt->bindStrValue('date', date('Y/m/d'));
		    $stmt->executeSql();
		    return 'TOP00000001';
		}
		$sql = <<< SQL
			UPDATE [M_投稿用採番]
			   SET 最新番号 = :bango
			     , 更新日付 = :date
			 WHERE ｺﾝﾃﾝﾂID = 'TOP'
SQL;
		//取得データから投稿番号を設定
		$toukouCode = "TOP" . substr("00000000" . ($toukouNo + 1), -8);

		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		$stmt->bindStrValue('bango', substr($toukouCode, -8));
		$stmt->bindStrValue('date', date('Y/m/d'));
		$stmt->executeSql();

		return $toukouCode;
	}

	/**
	 *　直営店舗以外の存在確認
	 * @param
	 * @return array
	 */
	public function afGetChokueichk(): bool{
	    $aspitSession = $this->info->getAspitSession();
	    // ログイン種別の設定
	    $logonComCode = $aspitSession->logonComCode();	// 企業CD取得
	    $rows = array();

	    $xSql = "";
	    $xSql .= " SELECT TOP(1)* ";
	    $xSql .= "  FROM [M_店舗]";
	    $xSql .= " WHERE [M_店舗].[企業CD] = :comcd1";
	    $xSql .= "   AND [M_店舗].[FCｵｰﾅｰ企業CD] <> 0";
	    $xSql .= "    OR [M_店舗].[企業CD] <> :comcd2";
	    $xSql .= "   AND [M_店舗].[FCｻﾞｰ企業CD] = :comcd3";

	    //プリペアドステートメント
	    $stmt = $this->prepare($xSql);
	    $stmt->bindIntValue('comcd1', $logonComCode);
	    $stmt->bindIntValue('comcd2', $logonComCode);
	    $stmt->bindIntValue('comcd3', $logonComCode);
	    // 1行取得
	    return  $stmt->selectExistData();

	}





}
