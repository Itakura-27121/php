<!-- Rev 17.11.27 const.asp -->
<%
'**************************************************************
'共通グローバル変数宣言
'**************************************************************
'データベース接続用変数
	Dim objConn			'Connectionオブジェクト
	Dim objRS			'RecordSetオブジェクト

'データベース共通変数
	Dim xStr			'SQL文
	Dim dbSQL			'SQL文
	Dim xWhere			'Where文

'データベース接続先情報
	Const G_CON_DBCONNECTION_STANDARD		= 1	'通常用接続
	Const G_CON_DBCONNECTION_EXTEND			= 2	'追加接続(国分用)
	Const G_CON_DBCONNECTION_FOR_ORDER		= 3	'受発注用接続
	Const G_CON_DBCONNECTION_FOR_UPLOAD_AP	= 4	'アップロード用ＡＰサーバ向け接続
	Dim agintDefaultDBConnection
	agintDefaultDBConnection = G_CON_DBCONNECTION_STANDARD

'マルチデバイス対応フラグ(1:対応 その他:未対応)
	Dim agstrMultiDeviceFlag
	
'ActionLog・エラーログ最大ｻｲｽﾞ
	Const LOGFILE_MAXSIZE = 1048576   ' 1024KB

'エラーログ出力用名称(csOutputLogTxt(putlog.asp)のLogName用変数)
	Dim agstrLogName
	agstrLogName = ""

'デバッグモードフラグ(True:デバッグログ出力)
	Dim agblnDebugMode
	agblnDebugMode = False

'エラーログ不明時用名称
	Const ERRORLOG_UNKNOWN  = "_UNKNOWN_"

'ログ種別(putlog.asp内部用)
	Const LOGTYPE_ERRORLOG      = 1 '指定サイズ毎ローテーション
	Const LOGTYPE_ACTIONLOG     = 2 '指定サイズ毎ローテーション
	Const LOGTYPE_OPERATIONLOG  = 3 '日毎ローテーション
	Const LOGTYPE_ACCESSLOG     = 4 '指定サイズ毎ローテーション

'関数戻り値
	Const SQL_SUCCESS           = 0     '成功（データあり）
	Const SQL_DATA_NONE         = -100  'データ無し
	Const SQL_DATA_DEL          = -400  'データ無し（他ユーザからの削除あり）
	Const SQL_NG                = -99   '下記以外のDBエラー
	Const SQL_NG_TIMEOUT        = -98   'タイムアウト
	Const SQL_NG_DEADLOCK       = -97   'デッドロック
	Const SQL_NG_DUPLICATE_KEY  = -96   'キー重複
	Const BUTTON_NONE           = 100   'ボタン表示無し
	Const BUTTON_NEXT           = 200   '次データあり
	Const BUTTON_BACK           = 300   '前データあり
	Const BUTTON_BOTH           = 400   '前データ＆次データあり
	'以下使用なし？
	Const SQL_CANCEL    = -300
	Const SQL_FAILD     = -1
	Const SQL_LOCK      = -200

'スタイルシート
	Dim MANAGE_STYLESHEET   'ログイン管理用
	Dim ERROR_STYLESHEET    'エラー画面用
	Dim MASTER_STYLESHEET   'マスタメンテ用(gm)
	Dim ORDER_STYLESHEET    '発注管理用(gh)
	Dim PURCHASE_STYLESHEET '仕入管理用(gs)
	Dim REFER_STYLESHEET    '照会用(gj)
	Dim BUYING_STYLESHEET   '買掛用(gk)
	Dim SELLING_STYLESHEET  '売掛用(gu)
	Dim DATA_STYLESHEET     'データ管理用(gw)
	Dim WORK_STYLESHEET     '勤怠用(gb)
	Dim SELL_STYLESHEET     '売上用(ga)
	Dim GC_STYLESHEET       '売掛用(gc)
	Dim GD_STYLESHEET       '請求用(gc)
	Dim GF_STYLESHEET       '損益用(gf)
	Dim GE_STYLESHEET       'シフト用(ge)
	Dim GI_STYLESHEET       '予約管理用(gi)
	Dim GG_STYLESHEET       '在庫管理用(gg)
	Dim GL_STYLESHEET       '自動発注用(gl)
	Dim GO_STYLESHEET       'FC売掛管理(go)
	Dim SUBWIN_STYLESHEET   '検索WINDOW用
	
	
	'端末別にスタイルシートを変更
	If InStr(1, Request.ServerVariables("HTTP_USER_AGENT"), "iPad") <> 0 Then
		'iPad
		MANAGE_STYLESHEET   = "../../common/ss_manage.css"			'ログイン管理用
		ERROR_STYLESHEET    = "../../common/ss_error_iPad.css"		'エラー画面用
		MASTER_STYLESHEET   = "../../common/ss_gm.css"				'マスタメンテ用(gm)
		ORDER_STYLESHEET    = "../../common/ss_gh_iPad.css"			'発注管理用(gh)
		PURCHASE_STYLESHEET = "../../common/ss_gs_iPad.css"			'仕入管理用(gs)
		REFER_STYLESHEET    = "../../common/ss_gj_iPad.css"			'照会用(gj)
		BUYING_STYLESHEET   = "../../common/ss_gk.css"				'買掛用(gk)
		SELLING_STYLESHEET  = "../../common/ss_gu.css"				'売掛用(gu)
		DATA_STYLESHEET     = "../../common/ss_gw.css"				'データ管理用(gw)
		WORK_STYLESHEET     = "../../common/ss_gb.css"				'勤怠用(gb)
		SELL_STYLESHEET     = "../../common/ss_ga.css"				'売上用(ga)
		GC_STYLESHEET       = "../../common/ss_gc.css"				'売掛用(gc)
		GD_STYLESHEET       = "../../common/ss_gd.css"				'請求用(gc)
		GF_STYLESHEET       = "../../common/ss_gf.css"				'損益用(gf)
		GE_STYLESHEET       = "../../common/ss_ge.css"				'シフト用(ge)
		GI_STYLESHEET       = "../../common/ss_gi.css"				'予約管理用(gi)
		GG_STYLESHEET       = "../../common/ss_gg_iPad.css"			'在庫管理用(gg)
		GL_STYLESHEET       = "../../common/ss_gl.css"				'自動発注用(gl)
		GO_STYLESHEET       = "../../common/ss_gd.css"				'FC売掛管理(go)
		SUBWIN_STYLESHEET   = "../../common/ss_subwin.css"			'検索WINDOW用
	ElseIf InStr(1, Request.ServerVariables("HTTP_USER_AGENT"), "iPhone") <> 0 Then
		'iPhone
		MANAGE_STYLESHEET   = "../../common/ss_manage.css"			'ログイン管理用
		ERROR_STYLESHEET    = "../../common/ss_error_iPhone.css"	'エラー画面用
		MASTER_STYLESHEET   = "../../common/ss_gm.css"				'マスタメンテ用(gm)
		ORDER_STYLESHEET    = "../../common/ss_gh_iPhone.css"		'発注管理用(gh)
		PURCHASE_STYLESHEET = "../../common/ss_gs_iPhone.css"		'仕入管理用(gs)
		REFER_STYLESHEET    = "../../common/ss_gj_iPhone.css"		'照会用(gj)
		BUYING_STYLESHEET   = "../../common/ss_gk.css"				'買掛用(gk)
		SELLING_STYLESHEET  = "../../common/ss_gu.css"				'売掛用(gu)
		DATA_STYLESHEET     = "../../common/ss_gw.css"				'データ管理用(gw)
		WORK_STYLESHEET     = "../../common/ss_gb.css"				'勤怠用(gb)
		SELL_STYLESHEET     = "../../common/ss_ga.css"				'売上用(ga)
		GC_STYLESHEET       = "../../common/ss_gc.css"				'売掛用(gc)
		GD_STYLESHEET       = "../../common/ss_gd.css"				'請求用(gc)
		GF_STYLESHEET       = "../../common/ss_gf.css"				'損益用(gf)
		GE_STYLESHEET       = "../../common/ss_ge.css"				'シフト用(ge)
		GI_STYLESHEET       = "../../common/ss_gi.css"				'予約管理用(gi)
		GG_STYLESHEET       = "../../common/ss_gg_iPhone.css"		'在庫管理用(gg)
		GL_STYLESHEET       = "../../common/ss_gl.css"				'自動発注用(gl)
		GO_STYLESHEET       = "../../common/ss_gd.css"				'FC売掛管理(go)
		SUBWIN_STYLESHEET   = "../../common/ss_subwin.css"			'検索WINDOW用
	ElseIf InStr(1, Request.ServerVariables("HTTP_USER_AGENT"), "Android") <> 0 Then
		'Android
		If (InStr(1, Request.ServerVariables("HTTP_USER_AGENT"), "Mobile") = 0) Or _
		   (InStr(1, Request.ServerVariables("HTTP_USER_AGENT"), "VX-100") <> 0) Or _
		   (InStr(1, Request.ServerVariables("HTTP_USER_AGENT"), "V-R100") <> 0) Then
			'タブレット(VX100含む)
			MANAGE_STYLESHEET   = "../../common/ss_manage.css"				'ログイン管理用
			ERROR_STYLESHEET    = "../../common/ss_error_iPad.css"			'エラー画面用
			MASTER_STYLESHEET   = "../../common/ss_gm.css"					'マスタメンテ用(gm)
			ORDER_STYLESHEET    = "../../common/ss_gh_iPad.css"				'発注管理用(gh)
			PURCHASE_STYLESHEET = "../../common/ss_gs_iPad.css"				'仕入管理用(gs)
			REFER_STYLESHEET    = "../../common/ss_gj_iPad.css"				'照会用(gj)
			BUYING_STYLESHEET   = "../../common/ss_gk.css"					'買掛用(gk)
			SELLING_STYLESHEET  = "../../common/ss_gu.css"					'売掛用(gu)
			DATA_STYLESHEET     = "../../common/ss_gw.css"					'データ管理用(gw)
			WORK_STYLESHEET     = "../../common/ss_gb.css"					'勤怠用(gb)
			SELL_STYLESHEET     = "../../common/ss_ga.css"					'売上用(ga)
			GC_STYLESHEET       = "../../common/ss_gc.css"					'売掛用(gc)
			GD_STYLESHEET       = "../../common/ss_gd.css"					'請求用(gc)
			GF_STYLESHEET       = "../../common/ss_gf.css"					'損益用(gf)
			GE_STYLESHEET       = "../../common/ss_ge.css"					'シフト用(ge)
			GI_STYLESHEET       = "../../common/ss_gi.css"					'予約管理用(gi)
			GG_STYLESHEET       = "../../common/ss_gg_AndroidTablet.css"	'在庫管理用(gg)
			GL_STYLESHEET       = "../../common/ss_gl.css"					'自動発注用(gl)
			GO_STYLESHEET       = "../../common/ss_gd.css"					'FC売掛管理(go)
			SUBWIN_STYLESHEET   = "../../common/ss_subwin.css"				'検索WINDOW用
		Else
			'スマートフォン
			MANAGE_STYLESHEET   = "../../common/ss_manage.css"			'ログイン管理用
			ERROR_STYLESHEET    = "../../common/ss_error_iPhone.css"	'エラー画面用
			MASTER_STYLESHEET   = "../../common/ss_gm.css"				'マスタメンテ用(gm)
			ORDER_STYLESHEET    = "../../common/ss_gh_iPhone.css"		'発注管理用(gh)
			PURCHASE_STYLESHEET = "../../common/ss_gs_iPhone.css"		'仕入管理用(gs)
			REFER_STYLESHEET    = "../../common/ss_gj_iPhone.css"		'照会用(gj)
			BUYING_STYLESHEET   = "../../common/ss_gk.css"				'買掛用(gk)
			SELLING_STYLESHEET  = "../../common/ss_gu.css"				'売掛用(gu)
			DATA_STYLESHEET     = "../../common/ss_gw.css"				'データ管理用(gw)
			WORK_STYLESHEET     = "../../common/ss_gb.css"				'勤怠用(gb)
			SELL_STYLESHEET     = "../../common/ss_ga.css"				'売上用(ga)
			GC_STYLESHEET       = "../../common/ss_gc.css"				'売掛用(gc)
			GD_STYLESHEET       = "../../common/ss_gd.css"				'請求用(gc)
			GF_STYLESHEET       = "../../common/ss_gf.css"				'損益用(gf)
			GE_STYLESHEET       = "../../common/ss_ge.css"				'シフト用(ge)
			GI_STYLESHEET       = "../../common/ss_gi.css"				'予約管理用(gi)
			GG_STYLESHEET       = "../../common/ss_gg_iPhone.css"		'在庫管理用(gg)
			GL_STYLESHEET       = "../../common/ss_gl.css"				'自動発注用(gl)
			GO_STYLESHEET       = "../../common/ss_gd.css"				'FC売掛管理(go)
			SUBWIN_STYLESHEET   = "../../common/ss_subwin.css"			'検索WINDOW用
		End If
	Else
		'その他
		MANAGE_STYLESHEET   = "../../common/ss_manage.css"	'ログイン管理用
		ERROR_STYLESHEET    = "../../common/ss_error.css"	'エラー画面用
		MASTER_STYLESHEET   = "../../common/ss_gm.css"	    'マスタメンテ用(gm)
		ORDER_STYLESHEET    = "../../common/ss_gh.css"	    '発注管理用(gh)
		PURCHASE_STYLESHEET = "../../common/ss_gs.css"	    '仕入管理用(gs)
		REFER_STYLESHEET    = "../../common/ss_gj.css"	    '照会用(gj)
		BUYING_STYLESHEET   = "../../common/ss_gk.css"	    '買掛用(gk)
		SELLING_STYLESHEET  = "../../common/ss_gu.css"	    '売掛用(gu)
		DATA_STYLESHEET     = "../../common/ss_gw.css"	    'データ管理用(gw)
		WORK_STYLESHEET     = "../../common/ss_gb.css"	    '勤怠用(gb)
		SELL_STYLESHEET     = "../../common/ss_ga.css"		'売上用(ga)
		GC_STYLESHEET       = "../../common/ss_gc.css"	    '売掛用(gc)
		GD_STYLESHEET       = "../../common/ss_gd.css"	    '請求用(gc)
		GF_STYLESHEET       = "../../common/ss_gf.css"	    '損益用(gf)
		GE_STYLESHEET       = "../../common/ss_ge.css"	    'シフト用(ge)
		GI_STYLESHEET       = "../../common/ss_gi.css"	    '予約管理用(gi)
		GG_STYLESHEET       = "../../common/ss_gg.css"	    '在庫管理用(gg)
		GL_STYLESHEET       = "../../common/ss_gl.css"	    '自動発注用(gl)
		GO_STYLESHEET       = "../../common/ss_gd.css"	    'FC売掛管理(go)
		SUBWIN_STYLESHEET   = "../../common/ss_subwin.css"	'検索WINDOW用
	End If
	
'検索結果最大件数
	Const MASTER_MAXKENSU = 10		'マスタメンテ用
	
'テーブルカラー
	'マスタメンテ用gm
	Const MASTER_TABLE_BORDERCOLOR = "DarkOrange"
	Const MASTER_TABLE_BORDERCOLORDARK = "DarkGray"
	Const MASTER_TABLE_BORDERCOLORLIGHT = "Burlywood"
	Const MASTER_TABLE_TITLE = "Coral"
	Const MASTER_TABLE_FIELD = "Moccasin"
	Const MASTER_TABLE_SUBFIELD ="LightSalmon"
	Const MASTER_TABLE_TITLE_SEARCH = "#f6ae54"
	'発注管理用gh
	Const ORDER_TABLE_BORDERCOLOR = "DarkKhaki"
	Const ORDER_TABLE_BORDERCOLORDARK = "Gray"
	Const ORDER_TABLE_BORDERCOLORLIGHT = "#9999cc"
	Const ORDER_TABLE_TITLE = "RoyalBlue"
	Const ORDER_TABLE_FIELD = "Gainsboro"
	Const ORDER_TABLE_TITLE_SEARCH = "#009b9f"
	'仕入管理用gs
	Const PURCHASE_TABLE_BORDERCOLOR = "Gray"
	Const PURCHASE_TABLE_BORDERCOLORDARK = "Silver"
	Const PURCHASE_TABLE_BORDERCOLORLIGHT = "Gray"
	Const PURCHASE_TABLE_TITLE = "SteelBlue"
	Const PURCHASE_TABLE_FIELD = "Lavender"
	Const PURCHASE_TABLE_SYUKKA = "LightBlue"
	Const PURCHASE_TABLE_KAIKAKE = "Silver"
	'照会用gj
	Const REFER_TABLE_BORDERCOLOR = "Gray"
	Const REFER_TABLE_BORDERCOLORDARK = "Silver"
	Const REFER_TABLE_BORDERCOLORLIGHT = "DarkSeaGreen"
	Const REFER_TABLE_TITLE = "#669966"
	Const REFER_TABLE_FIELD = "Cornsilk"
	Const REFFER_TABLE_TITLE_SEARCH = "#ad7e4e"
	'買掛用gk
	Const BUYING_TABLE_BORDERCOLOR = "Gray"
	Const BUYING_TABLE_BORDERCOLORDARK = "Burlywood"
	Const BUYING_TABLE_BORDERCOLORLIGHT = "Silver"
	Const BUYING_TABLE_TITLE = "#9e866d"
	Const BUYING_TABLE_FIELD = "#f5f5cb"
	'売掛用gu
	Const SELLING_TABLE_BORDERCOLOR = "#006666"
	Const SELLING_TABLE_BORDERCOLORDARK = "#ccccff"
	Const SELLING_TABLE_BORDERCOLORLIGHT = "Silver"
	Const SELLING_TABLE_TITLE = "#aead7d"
	Const SELLING_TABLE_FIELD = "#ffffcc"
	'データ管理用gw
	Const DATA_TABLE_BORDERCOLOR = "Sienna"
	Const DATA_TABLE_BORDERCOLORDARK = "Peachpuff"
	Const DATA_TABLE_BORDERCOLORLIGHT = "#cc9999"
	Const DATA_TABLE_TITLE = "#996666"
	Const DATA_TABLE_FIELD = "#fff0f5"
	'勤怠用gb(gsと同じ色)
	Const WORK_TABLE_BORDERCOLOR = "Gray"
	Const WORK_TABLE_BORDERCOLORDARK = "Silver"
	Const WORK_TABLE_BORDERCOLORLIGHT = "Gray"
	Const WORK_TABLE_TITLE = "SteelBlue"
	Const WORK_TABLE_FIELD = "Lavender"
	Const WORK_TABLE_SYUKKA = "LightBlue"
	Const WORK_TABLE_KAIKAKE = "Silver"
	'売上用ga(gmと同じ色)
	Const SELL_TABLE_BORDERCOLOR = "DarkOrange"
	Const SELL_TABLE_BORDERCOLORDARK = "DarkGray"
	Const SELL_TABLE_BORDERCOLORLIGHT = "Burlywood"
	Const SELL_TABLE_TITLE = "Coral"
	Const SELL_TABLE_FIELD = "Moccasin"
	'gc(guと同じ色)
	Const GC_TABLE_BORDERCOLOR = "#006666"
	Const GC_TABLE_BORDERCOLORDARK = "#ccccff"
	Const GC_TABLE_BORDERCOLORLIGHT = "Silver"
	Const GC_TABLE_TITLE = "#aead7d"
	Const GC_TABLE_FIELD = "#ffffcc"
	'ge(ghと同じ色)
	Const GE_TABLE_BORDERCOLOR = "DarkKhaki"
	Const GE_TABLE_BORDERCOLORDARK = "Gray"
	Const GE_TABLE_BORDERCOLORLIGHT = "#9999cc"
	Const GE_TABLE_TITLE = "RoyalBlue"
	Const GE_TABLE_FIELD = "Gainsboro"
	'gf(gwと同じ色)
	Const GF_TABLE_BORDERCOLOR = "Sienna"
	Const GF_TABLE_BORDERCOLORDARK = "Peachpuff"
	Const GF_TABLE_BORDERCOLORLIGHT = "#cc9999"
	Const GF_TABLE_TITLE = "#996666"
	Const GF_TABLE_FIELD = "#fff0f5"
	Const GF_TABLE_SUBFIELD ="#daa373"
	Const GF_TABLE_TITLE_SEARCH = "#928178"
	'予約管理gi(ghと同じ色)
	Const GI_TABLE_BORDERCOLOR = "DarkKhaki"
	Const GI_TABLE_BORDERCOLORDARK = "Gray"
	Const GI_TABLE_BORDERCOLORLIGHT = "#9999cc"
	Const GI_TABLE_TITLE = "RoyalBlue"
	Const GI_TABLE_FIELD = "Gainsboro"
	'在庫管理gg(gkと同じ色)
	Const GG_TABLE_BORDERCOLOR = "Gray"
	Const GG_TABLE_BORDERCOLORDARK = "Burlywood"
	Const GG_TABLE_BORDERCOLORLIGHT = "Silver"
	Const GG_TABLE_TITLE = "#9e866d"
	Const GG_TABLE_FIELD = "#f5f5cb"
	Const GG_TABLE_SUBFIELD ="#aa9d86"
	Const GG_TABLE_TITLE_SEARCH = "#ca8269"
	'自動発注gl(ghと同じ色)
	Const GL_TABLE_BORDERCOLOR = "DarkKhaki"
	Const GL_TABLE_BORDERCOLORDARK = "Gray"
	Const GL_TABLE_BORDERCOLORLIGHT = "#9999cc"
	Const GL_TABLE_TITLE = "RoyalBlue"
	Const GL_TABLE_FIELD = "Gainsboro"
	'請求管理gd
	Const GD_TABLE_BORDERCOLOR = "DarkKhaki"
	Const GD_TABLE_BORDERCOLORDARK = "#996633"
	Const GD_TABLE_BORDERCOLORLIGHT = "NavajoWhite"
	Const GD_TABLE_TITLE = "RosyBrown"
	Const GD_TABLE_FIELD = "#E3DCD6"
	Const GD_TABLE_SUBFIELD ="#D5CABF"
	'FC売掛管理go(gdと同じ色)
	Const GO_TABLE_BORDERCOLOR = "DarkKhaki"
	Const GO_TABLE_BORDERCOLORDARK = "#996633"
	Const GO_TABLE_BORDERCOLORLIGHT = "NavajoWhite"
	Const GO_TABLE_TITLE = "RosyBrown"
	Const GO_TABLE_FIELD = "#E3DCD6"
	Const GO_TABLE_SUBFIELD ="#D5CABF"
	'サブウインドウ用
	Const SUBWIN_TABLE_BORDERCOLOR = "DarkOrange"
	Const SUBWIN_TABLE_BORDERCOLORDARK = "DarkOliveGreen"
	Const SUBWIN_TABLE_BORDERCOLORLIGHT = "Burlywood"
	Const SUBWIN_TABLE_TITLE = "DarkKhaki"
	Const SUBWIN_TABLE_FIELD = "Moccasin"
	

'利用者区分
	CONST CON_ASPIT    = "1"
	CONST CON_SIIRE    = "2"
	CONST CON_HONBU    = "3"
	CONST CON_TENPO    = "4"
	CONST CON_SV	   = "5"	'ADD Rev 9.4.6	by doi
	CONST CON_MAKERKBN = "6"	'ADD Rev 9.4.6	by doi

'使用デバイス   add sta Rev 11.1.26
	Const G_CON_IPAD           = "1"
	Const G_CON_IPHONE         = "2"
	Const G_CON_ANDROID_TABLET = "3"
	Const G_CON_ANDROID_PHONE  = "4"

'レポートプログラム用定数

'☆☆☆☆　受発注管理(仕入･買掛)　☆☆☆☆　受発注管理(仕入･買掛)　☆☆☆☆　受発注管理(仕入･買掛)　☆☆☆☆　

    CONST RPT_GHR060_1 = 1    '本部受注照会１
    CONST RPT_GHR060_2 = 2    '本部受注照会２
    CONST RPT_GJR030 = 3      '受注確定照会(明細)
    CONST RPT_GJR080 = 4      '納品明細書
    CONST RPT_GJR140 = 25     '店舗仕分リスト
    CONST RPT_GKR020 = 5      '支払予定表
    CONST RPT_GKR030 = 6      '買掛金残高一覧
    CONST RPT_GKR040_1 = 7    '買掛元帳１
    CONST RPT_GKR040_2 = 8    '買掛元帳２
    CONST RPT_GKR090 = 9      '支払通知書
    CONST RPT_GKR100 = 10     '入金確定書
    CONST RPT_GMR270 = 11     'オーダブック
    CONST RPT_GSR070 = 12     '分類別仕入実績一覧
    CONST RPT_GSR080 = 13     '仕入先別仕入高順位表
    CONST RPT_GSR090 = 14     '食材別仕入高表
    CONST RPT_GSR100 = 15     '仕入先別仕入高推移表
    CONST RPT_GSR110 = 16     '食材別仕入高推移表
    CONST RPT_GSR140 = 17     '仕入明細書
    CONST RPT_GJR110 = 18     'トータルピッキングリスト
    CONST RPT_GKR160_1 = 19   '買掛元帳明細(FC)
    CONST RPT_GKR160_2 = 20   '買掛元帳(FC)
	CONST RPT_GMR273 = 21     'オーダブックB4
    CONST RPT_GSR160 = 22     '食材別仕入表(食材単位)
    CONST RPT_GUR040_1 = 31   '請求差額一覧
    CONST RPT_GUR040_2 = 32   '請求差額明細
    CONST RPT_GUR050 = 33	  '売掛元帳
    CONST RPT_GKR200_1 = 23   '買掛金残高一覧(FC：親企業ブレーク)
    CONST RPT_GKR200_2 = 24   '買掛金残高一覧(FC：支払先サマリー)

'rptKintai
'☆☆☆☆　勤怠管理　☆☆☆☆　勤怠管理　☆☆☆☆　勤怠管理　☆☆☆☆　
	'---ins-sta 2001/10/03 by にしむら 100番台に変更
    CONST RPT_GBR020 = 101    '勤怠一覧表(社員別)
    CONST RPT_GBR030 = 102    '勤怠一覧表(日別)
    CONST RPT_GBR040 = 103    '勤怠集計表
    CONST RPT_GBR100 = 104    '勤怠集計表(部署)
    '---ins-end 
    
'rptUriage
'☆☆☆☆　売上管理　☆☆☆☆　売上管理　☆☆☆☆　売上管理　☆☆☆☆　
	'---ins-sta 2001/10/03 by にしむら 200番台に変更
    CONST RPT_GAR010 = 201    '会計レポート
    CONST RPT_GAR020 = 202    '営業報告
    CONST RPT_GAR030 = 203    '時間別売上
    CONST RPT_GAR040 = 204    '商品部門別売上
    CONST RPT_GAR050 = 205    '売上報告書
    CONST RPT_GAR150 = 206    '客層別売上
    CONST RPT_GAR160 = 207    'ABC分析
    CONST RPT_GAR170 = 208    'ABCD分析
	CONST RPT_GAR210 = 209    '予算実績表(月別)
	CONST RPT_GAR220 = 210    '店舗稼動状況表
	CONST RPT_GAR180 = 211    '予算実績表(日別)
	CONST RPT_GAR190 = 212    '予算実績表(週別)
	CONST RPT_GAR200 = 213    '予算実績表(曜日別)
	CONST RPT_GAR230 = 214    '予算実績表(店舗別)
	CONST RPT_GAR280 = 215    '店舗別日次予実表
	CONST RPT_GAR310 = 216    '販売日報
    CONST RPT_GAR380 = 217    '時間別ABC分析
    CONST RPT_GAR420 = 218    '業務日報
    CONST RPT_GAR440 = 219    '売上日報(FC)
    CONST RPT_GAR450 = 220    '営業報告(FC)

'rptSoneki
'☆☆☆☆　損益管理　☆☆☆☆　損益管理　☆☆☆☆　損益管理　☆☆☆☆　
	CONST RPT_GFR020 = 301    '日次損益表
	CONST RPT_GFR030 = 302    '日次損益表
	CONST RPT_GFR050 = 303    '経費実績表
	CONST RPT_GFR080 = 304    '損益計算書(店舗別)
	CONST RPT_GFR100 = 305    '売上総利益報告書(店舗・週別)
	CONST RPT_GFR090 = 306    '売上総利益報告書(週別)
	CONST RPT_GFR060 = 307	  '損益計算書(単月)
	CONST RPT_GFR070 = 308	  '損益計算書(12ヶ月)

'rptUrikake
'☆☆☆☆　売掛管理　☆☆☆☆　売掛管理　☆☆☆☆　売掛管理　☆☆☆☆　
	CONST RPT_GCR040 = 401    '入金一覧表
	CONST RPT_GCF020 = 402    '請求一覧
	CONST RPT_GCR050 = 403    '売掛金残高一覧
	CONST RPT_GCR060 = 404    '売掛元帳

'rptSift
'☆☆☆☆　シフト管理　☆☆☆☆　シフト管理　☆☆☆☆　シフト管理　☆☆☆☆　
	CONST RPT_GER070 = 501    '従業員別ｼﾌﾄ表
	CONST RPT_GER080 = 502    '日別ｼﾌﾄ表
	CONST RPT_GER090 = 503    '月間ｼﾌﾄ人件費率表
	CONST RPT_GER100 = 504    'ｼﾌﾄ予定実績表

'rptZaiko
'☆☆☆☆　在庫管理　☆☆☆☆　在庫管理　☆☆☆☆　在庫管理　☆☆☆☆　
    CONST RPT_GGR040 = 601    '納品明細書
    CONST RPT_GGR120 = 602    '売上出庫一覧(メニュー)
    CONST RPT_GGR130 = 603    '売上出庫一覧(食材)
    CONST RPT_GGR140_1 = 604  '食材入出庫一覧
    CONST RPT_GGR140_2 = 605  '食材入出庫明細一覧
    CONST RPT_GGR170 = 606    '食材ロス分析表
    CONST RPT_GGR180 = 607    '食材使用状況表
    CONST RPT_GGR190 = 608    '棚卸記入表
    CONST RPT_GGR210 = 609    '棚卸一覧
    CONST RPT_GGR220 = 610    '棚卸一覧(分類別)
    CONST RPT_GGR240 = 611    '棚卸集計表
    
'rptKokyaku
'☆☆☆☆　顧客管理　☆☆☆☆　顧客管理　☆☆☆☆　顧客管理　☆☆☆☆　
	CONST RPT_GIR250 = 701	  '顧客台帳
	CONST RPT_GIR260 = 702	  'ＤＭ

'rptYoyaku
'☆☆☆☆　予約管理　☆☆☆☆　予約管理　☆☆☆☆　予約管理　☆☆☆☆　
	CONST RPT_GIR120 = 801	  '予約状況表(部屋別)
	CONST RPT_GIR130 = 802	  '予約一覧表(部屋別)
	CONST RPT_GIR140 = 803	  '予約一覧表(時間別)
	CONST RPT_GIR160 = 804	  '予約料理一覧表
	CONST RPT_GIR170 = 805	  '予約料理集計表
	CONST RPT_GIR150 = 806	  '予約状況表
	CONST RPT_GIR110 = 807	  '予約状況表(店舗別)

	
'gaf090
	CONST LOCALPATH_GAF090 = "C:\AspitAp\"	   'ダウンロードファイルのローカル保存先パス
	
'gaf060
	CONST LOCALPATH_GAF060 = "C:\AspitAp\Soushin\"    'アップロードファイルのローカル指定先パス
	
'仕分の対象期間
	CONST SIWAKE_YEARRANGE = 5			'仕分系の検索条件での対象期間(年)の範囲
'納品日の対象期間
	CONST NOUHIN_YEARRANGE = 1			'仕分系の検索条件での対象期間(年)の範囲	
'売上の対象期間
	CONST URIAGE_YEARRANGE = 2			'売上系の検索条件での対象期間(年)の範囲
'在庫の対象期間
	CONST ZAIKO_YEARRANGE = 1			'在庫系の検索条件での対象期間(年)の範囲
	
'ストアドタイムアウトの時間
	CONST SQL_TIMEOUT = 120			
'帳票コマンドタイムアウト
	CONST RPT_TIMEOUT = 60
		
'勤怠・シフト単価ＭＡＸ
	CONST TANKA_MAX = 4

'FDB食材検索ＭＡＸ件数
	CONST FDB_SEARCH_MAX = 200
	
'M_履歴_FDB商品情報_*のMAX件数
	CONST CON_RIREKI_CNT = 5

'商品情報ｱｯﾌﾟﾛｰﾄﾞ用ﾌｫｰﾏｯﾄﾌｧｲﾙ名
	CONST FDB_FORMAT_FILENAME = "FDB商品情報フォーマット.xls"

'商品情報条件設定用定期ﾊﾟｯﾁ最大件数
	CONST CON_MAXPATCH_CNT = 1
'商品情報チェック用COM
	CONST CON_DATACHK_COM = "DataChkR135"

'CSVダウンロード件数上限
	CONST CSV_LIMIT_ERROR = -510
	CONST CSV_LIMIT_COUNT = 300000
	
'JavaScriptのjsファイル名・common_t/vbs_html.aspと同期をとること
	Dim JQUERY_JS_PATH
	Dim CHECK_JS_PATH
	Dim TABLET_JS_PATH
	Dim JS_CHECK_JS_PATH
	Dim JS_COMMON_JS_PATH
	Dim JS_MESSAGE_JS_PATH
	JQUERY_JS_PATH     = "../../../food/common/javascript/jquery.js?201211151530"
	CHECK_JS_PATH      = "../../../food/common/javascript/check.js"
	TABLET_JS_PATH     = "../../../food/common/javascript/tablet.js"
	JS_CHECK_JS_PATH   = "../../../food/common_t/js_check.js?201207201300"
	JS_COMMON_JS_PATH  = "../../../food/common_t/js_common.js?201211121051"
	JS_MESSAGE_JS_PATH = "../../../food/common_t/js_message.js?201111221056"

	CONST LOAD_ALIAS_EKIBEN = "../../../food/gs/ekiben"	'ADD Rev 13.02.18

    Call csSessionSetByAspitId()

'************************************************************************
'*  関数名      : Sub csSessionSetByAspitId()
'*  機能概要    : ドメインクッキーのAspitIDを元にセッション値を設定する処理
'*  引数        : 無し
'*  備考        : このconst.aspは本来定数定義のみのファイルだが、
'*              : 必ず呼び出されるファイルで非常に早く呼び出されるため
'*              : この処理をここに定義する。
'*  更新履歴    : Rev 17.11.27 No.17_034 PHPログオン対応 by 吉村
'************************************************************************
Sub csSessionSetByAspitId()
    Dim xstrAspitId
    Dim xstrSessionUpdate
    Dim xstrMenuId
On Error Resume Next
    '・ドメインクッキーからAspitID取得
    xstrAspitId       = Trim(CStr(Request.Cookies("AspitID")))
    xstrSessionUpdate = Trim(CStr(Request.Cookies("SessionUpdate")))
    xstrMenuId        = Trim(CStr(Request.Cookies("MenuId")))
    If Len(xstrAspitId) = 60 Then
        Call csSessionSetLog("xstrAspitId=" & xstrAspitId, "Debug")
        '・セッションのAspitID確認
        If xstrAspitId <> SESSION("AspitID") Or xstrSessionUpdate <> SESSION("SessionUpdate") Then
            'テーブルからログオン情報取得→SESSIONに設定
            Call csSessionSetLog("テーブルからログオン情報取得→SESSIONに設定", "Debug")
            Call csGetLogonInfoAndSetToSession(xstrAspitId, xstrSessionUpdate)
        End If
        '・メニューIDセッション値 の更新
        If IsNumeric(xstrMenuId) Then
            SESSION("MenuId") = xstrMenuId
        End If
    End If
End Sub

'************************************************************************
'*  関数名      : Sub csGetLogonInfoAndSetToSession()
'*  機能概要    : ログオン情報を取得し、SESSIONに設定する
'*  引数        : ByVal vstrAspitId       : AspitID
'*              : ByVal vstrSessionUpdate : セッション更新日時
'*  備考        : vbscript.asp の cfGetLogonInfoAndSetToSession()と同等の処理
'*              : ただし、DB接続・SQL発行・DB切断で他の共通関数を使用しない。
'*  更新履歴    : Rev 17.11.27 No.17_034 PHPログオン対応 by 吉村
'************************************************************************
Sub csGetLogonInfoAndSetToSession(ByVal vstrAspitId, ByVal vstrSessionUpdate)
    Const X_CON_DEVICE_IPHONE           =  20   'iPhone（＝4(スマートフォン)＋16（iOS））
    Const X_CON_DEVICE_IPAD             =  24   'iPad（＝8(タブレット)＋16（iOS））
    Const X_CON_DEVICE_ANDROID_PHONE    =  36   'Android携帯（＝4(スマートフォン)＋32（Android））
    Const X_CON_DEVICE_ANDROID_TABLET   =  40   'Androidタブレット（＝8(タブレット)＋32（Android））
    Dim xobjConn
    Dim xSql
    Dim xobjCommand
    Dim xobjParameter
    Dim xobjRS
On Error Resume Next
    '・DB接続
    Set xobjConn = CreateObject("ADODB.Connection")
    xobjConn.Provider = "SQLOLEDB"
    xobjConn.ConnectionString = DB_CONNECTSTRING_MSSQL
    xobjConn.Open
    If err <> 0 Then
        'DB接続失敗
        Call csSessionSetLog("DB接続失敗", "Error")
        Exit Sub
    End If
    '・ログオン情報取得
    xSql = ""
    xSql = xSql & "SELECT"
    xSql = xSql & " [AspitID]"
    xSql = xSql & ",[Session_LogonId]"
    xSql = xSql & ",[Session_UserName]"
    xSql = xSql & ",[Session_ComType]"
    xSql = xSql & ",[Session_ComCD]"
    xSql = xSql & ",[Session_ComName]"
    xSql = xSql & ",[Session_BrcCD]"
    xSql = xSql & ",[Session_BrcName]"
    xSql = xSql & ",[Session_DeviceNumber]"
    xSql = xSql & ",[Session_Admin_LogonID]"
    xSql = xSql & ",[Session_Admin_UserName]"
    xSql = xSql & ",[Session_Admin_ComType]"
    xSql = xSql & ",[Session_Admin_ComCD]"
    xSql = xSql & ",[Session_Admin_ComName]"
    xSql = xSql & ",[Session_Admin_BrcCD]"
    xSql = xSql & ",[Session_Admin_BrcName]"
    xSql = xSql & ",[Session_WK_ComType]"
    xSql = xSql & ",[Session_WK_ComCD]"
    xSql = xSql & ",[Session_WK_ComName]"
    xSql = xSql & ",[Session_WK_BrcCD]"
    xSql = xSql & ",[Session_WK_BrcName]"
    xSql = xSql & ",[Session_SSOLogonID]"
    xSql = xSql & " FROM [Z_ログオン情報] WITH(NOLOCK)"
    xSql = xSql & " WHERE [AspitID] = ?"
    xSql = xSql & " AND [有効期限日時] > GETDATE()"
    Set xobjCommand = CreateObject("ADODB.Command")
    Set xobjCommand.activeconnection = xobjConn
    xobjCommand.CommandText = xSql
    xobjCommand.CommandType = 1 'adCmdText
    xobjCommand.Prepared = True
    Set xobjParameter = xobjCommand.CreateParameter("Param1", 200, 1, 60, vstrAspitId)
    xobjCommand.Parameters.Append xobjParameter
    Set xobjRS = xobjCommand.Execute
    If err <> 0 Then
        'DBエラー
        Call csSessionSetLog("DBエラー", "Error")
        Exit Sub
    End If
    If xobjRS.EOF Then
        'データ無し
        Call csSessionSetLog("データ無し", "Debug")
        Exit Sub
    End If
    
    If Len(SESSION("AspitId")) = 60 And vstrAspitId <> SESSION("AspitID") Then
        '古いセッション情報の残骸をクリアする
        Session.Contents.Remove("ReturnURL")
        Session.Contents.Remove("InitFlg")
        Session.Contents.Remove("MenuType")
        Session.Contents.Remove("hidType")
        Session.Contents.Remove("WK_Kbn")
    End If
    
    '・SESSIONに設定
    SESSION("AspitId")          = Trim(Cstr(xobjRS(0)))
    SESSION("LogonId")          = Trim(Cstr(xobjRS(1)))
    SESSION("UserName")         = Trim(Cstr(xobjRS(2)))
    SESSION("ComType")          = Trim(Cstr(xobjRS(3)))
    SESSION("ComCD")            = Trim(Cstr(xobjRS(4)))
    SESSION("ComName")          = Trim(Cstr(xobjRS(5)))
    SESSION("BrcCD")            = Trim(Cstr(xobjRS(6)))
    SESSION("BrcName")          = Trim(Cstr(xobjRS(7)))
    SESSION("DeviceNumber")     = Trim(Cstr(xobjRS(8)))
    SESSION("Admin_LogonID")    = Trim(Cstr(xobjRS(9)))
    SESSION("Admin_UserName")   = Trim(Cstr(xobjRS(10)))
    SESSION("Admin_ComType")    = Trim(Cstr(xobjRS(11)))
    SESSION("Admin_ComCD")      = Trim(Cstr(xobjRS(12)))
    SESSION("Admin_ComName")    = Trim(Cstr(xobjRS(13)))
    SESSION("Admin_BrcCD")      = Trim(Cstr(xobjRS(14)))
    SESSION("Admin_BrcName")    = Trim(Cstr(xobjRS(15)))
    SESSION("WK_ComType")       = Trim(Cstr(xobjRS(16)))
    SESSION("WK_ComCD")         = Trim(Cstr(xobjRS(17)))
    SESSION("WK_ComName")       = Trim(Cstr(xobjRS(18)))
    SESSION("WK_BrcCD")         = Trim(Cstr(xobjRS(19)))
    SESSION("WK_BrcName")       = Trim(Cstr(xobjRS(20)))
    SESSION("SSOLogonID")       = Trim(Cstr(xobjRS(21)))
    SESSION("SessionUpdate")    = vstrSessionUpdate
    '以下は固定値
    Session("DB_CONNECTSTRING_MSSQL") = DB_CONNECTSTRING_MSSQL
    Session("DB_TYPE")                = "SQLserver"
    '以下はデバイス番号の旧互換
    Session("LogonDevice") = ""
    If X_CON_DEVICE_IPHONE = CInt(X_CON_DEVICE_IPHONE And CInt(Session("DeviceNumber"))) Then
        Session("LogonDevice") = G_CON_IPHONE
    End If
    If X_CON_DEVICE_IPAD = CInt(X_CON_DEVICE_IPAD And CInt(Session("DeviceNumber"))) Then
        Session("LogonDevice") = G_CON_IPAD
    End If
    If X_CON_DEVICE_ANDROID_PHONE = CInt(X_CON_DEVICE_ANDROID_PHONE And CInt(Session("DeviceNumber"))) Then
        Session("LogonDevice") = G_CON_ANDROID_PHONE
    End If
    If X_CON_DEVICE_ANDROID_TABLET = CInt(X_CON_DEVICE_ANDROID_TABLET And CInt(Session("DeviceNumber"))) Then
        Session("LogonDevice") = G_CON_ANDROID_TABLET
    End If
    '・DB接続解放
    xobjRS.Close
    Set xobjRS = Nothing
    Set xobjCommand = Nothing
    xobjConn.Close
    Set xobjConn = Nothing
End Sub

'************************************************************************
'*  関数名      : Sub csSessionSetLog()
'*  機能概要    : デバッグ用ログ出力機能
'*  引数        : ByVal vstrMessage : ｴﾗｰﾒｯｾｰｼﾞ
'*              : ByVal vstrMessage : "Error":ｴﾗｰ、"Debug":ﾃﾞﾊﾞｯｸﾞ、"":出力なし
'*  備考        : putlog.asp の csOutputLogTxt()をcommon.logで出力する処理
'*              : ただし、他の共通関数を使用しない。
'*  更新履歴    : Rev 17.11.27 No.17_034 PHPログオン対応 by 吉村
'************************************************************************
Sub csSessionSetLog(vstrMessage, ByVal vstrErrorType)
    Const X_CON_DEBUG = False
    Const ForAppending = 8      'ファイルを開き、ファイルの最後に追加して書き込みます。
    Const CreateNew = True      'ファイルが存在しなかった場合に新しいファイルを作成します。
    Const TristateFalse = 0     'ファイルを ASCII ファイルとして開きます。
    Dim xstrFolderPath
    Dim xstrFileName
    Dim xstrText
    Dim xFullPath
    Dim objFSO
    Dim objTextFile
On Error Resume Next
    If Not X_CON_DEBUG Then
        Exit Sub
    End If
    If vstrErrorType <> "Debug" Then
        If vstrErrorType <> "Error" Then
            Exit Sub
        End If
    End If
    'フォルダパスとファイル名
    xstrFolderPath = Server.MapPath("/errlog/")
    '出力文字列作成
    xstrText = ""
    xstrText = xstrText & "【" & vstrErrorType & "】"
    xstrText = xstrText & Now()
    xstrText = xstrText & "【SESSIONID】" & Session.SessionID
    xstrText = xstrText & "【詳細】" & err.number & ":" & vstrMessage
    'ファイル出力
    Set objFSO = Server.CreateObject("Scripting.FileSystemObject")
    If Not objFSO.FolderExists(xstrFolderPath) Then
        objFSO.CreateFolder(xstrFolderPath)
    End If
    xFullPath = xstrFolderPath & "\common.log"
    Application.Lock
    Set objTextFile = objFSO.OpenTextFile(xFullPath, ForAppending, CreateNew, TristateFalse)
    objTextFile.WriteLine xstrText
    Application.Unlock
    objTextFile.Close
    Set objTextFile = Nothing
    Set objFSO = Nothing
End Sub
%>