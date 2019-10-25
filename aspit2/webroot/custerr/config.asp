<!-- Rev 17.11.27 config -->
<%
'**************************************************************
'*  共通グローバル変数宣言2   環境により変更あり
'*  更新履歴    : 2008/12/15 Rev 8.12.15 FDB用ﾊﾟｽ追加 by 北原
'*              : 2009/04/16 Rev 9.4.16 ﾒｰﾙｻｰﾊﾞｰIPｱﾄﾞﾚｽ追加 by 土井
'*              : 2009/12/3  Rev 9.12.3  FDB用ﾊﾟｽ変更 by Seike
'*              : 2010/01/11 Rev 10.1.11 SVF用JAVA実行環境パス追加 by 東嶋
'*              : 2010/11/19 Rev 10.11.19 MAIL_ADDRESS_FROM追加 by M.Iiduka 
'*              : 2012/11/22 Rev 12.10.26 No.12_008 国分(見積作成支援) SVF用JAVA実行環境パス(追加接続用)追加 by M.Iiduka 
'*              : Rev 13.6.21  No.13_002 アイビー向け開発 レシピ展開DLL用のP_CON_COM_NAME_RECIPEを追加 by 吉村
'*              : Rev 13.7.11  アップロードファイルパス追加 by tamura 
'*              : Rev 13.10.28 受発注DB接続用の「DB_CONNECTSTRING_MSSQL_FOR_ORDER」追加 by 吉村
'*              : Rev 13.12.18 受発注exe起動用の「SERVER_EXEPATH_ORDER」追加 by 吉村
'*              : Rev 14.2.20  リンクサーバ（国分）用の「LINK_SERVER_PREFIX_2ND」追加 by 吉村
'*              : Rev 14.10.8  RDF_DIRの値を本番に合わせて変更 by 田坂
'*              : Rev 14.10.16 モニターログ利用ユーザリスト「MONITOR_USERS」を追加 by 吉村
'*              : Rev 15.02.16 アップロードサーバー対応を追加 by 樋野
'*              : Rev 15.4.24  レシピ展開DLL・食材調理利用量の追加 by 吉村
'*              : Rev 15.6.3   レシピ展開DLL・食材単価の取得方法を修正 by 吉村
'*              : Rev 16.3.15  No.15_069 個人情報アクセスログ取得・管理者アクセスIPアドレスリストを追加 by 吉村
'*              : Rev 17.1.10  レシピ展開DLL・半製品原価取得部修正 by tamura
'*              : Rev 17.2.16  レシピ展開DLL・原価計算の修正 by 吉村
'*              : Rev 17.2.20  DL時のバッファサイズを追加 by 末永
'*              : Rev 17.3.10  No.16_059 レシピPJ(調理工程表) 「G_CON_FILE_UPLOAD_FOLDER」を追加 by 吉村
'*              : Rev 17.11.27 No.17_034 PHPログオン対応 「LOAD_MAPPATH_2」を追加 by 吉村
'**************************************************************

'**************************** TOHOSV 専用 **************************************
'Session情報
	Const DB_CONNECTSTRING_MSSQL = "User ID=sa;Password=sa;Database=aspit;Server=aspitdbdev2008"
	Const DB_CONNECTSTRING_MSSQL_FOR_ORDER = "User ID=sa;Password=sa;Database=aspit;Server=aspitdbdev2008"
	Const DB_CONNECTSTRING_MSSQL_2ND = "User ID=sa;Password=sa;Database=aspitdb;Server=aspitdbq2"

'リンクサーバ設定
	Const LINK_SERVER_PREFIX_2ND = "[aspitdbq2].[aspitdb].[dbo]."


'アクティブレポート情報	
	'TOHOSV
	CONST DB_CONNECTSTRING_ARPT = "Provider=SQLOLEDB;Persist Security Info=False;User ID=sa;Data Source=aspitdbdev2008;password=sa;Database=aspit"
	DIM RPT_OUTPUT_PATH	'ＲＤＦ出力フォルダ
'	RPT_OUTPUT_PATH = server.MapPath("/aspit/food") & "\rdf"
	RPT_OUTPUT_PATH = server.MapPath("/temprdf")
	CONST RDF_DIR = "D:\ASPIT\FOOD\rdf\"	'絶対パス 
	Dim RPX_PATH	
	RPX_PATH = server.MapPath("/aspit/food/rpx")
	Dim FDBRPX_PATH	
	FDBRPX_PATH = server.MapPath("/aspit/Safetyfood/rpx")

'アップロード、ダウンロード情報
	'TOHOSV
	CONST LOAD_DRIVE = "M:"
''	CONST LOAD_NETWORKPATH = "\\tohosv\ftpdata"
	CONST LOAD_NETWORKPATH = "\\aspitfsdev2008\ftpdata_Kaihatsu"
	CONST LOAD_USER = "aspitfsdev2008\Administrator"				
	CONST LOAD_PASSWORD = "aspit2006"
	CONST LOAD_MAPPATH = "/aspit"			'本番サーバ(aspit)
	CONST LOAD_MAPPATH_2 = "/aspit2"
	CONST ASPIT_TYPE = "1"					'本番	01/12/27 miyagi
''	CONST LOAD_USER = "aaa\f410"
''	CONST LOAD_PASSWORD = ""
''	CONST LOAD_MAPPATH = "/aspit"			'本番サーバ(aspit)
''	CONST ASPIT_TYPE = "1"					'本番	01/12/27 miyagi

    CONST G_CON_SERVER_BUFFER_SIZE = 3900000 'DL時のバッファサイズ（Byte） ※IIS設定のASP/制限プロパティにある『応答バッファー処理の制限』の値を超えないこと

    '汎用ファイルアップロード（cfInsertUploadFile）用のフォルダ
    CONST G_CON_FILE_UPLOAD_FOLDER = "\\ASPITFSDEV2008\file_upload_Kaihatsu"


'サーバー起動のVB実行ファイル先パス
	'TOHOSV
'	CONST SERVER_EXEPATH = "D:\tohowork\vb\execute_server\"
'	CONST SERVER_EXEPATH = "C:\execute\"
	CONST SERVER_EXEPATH = "C:\SRC\"
	CONST SERVER_EXEPATH_ORDER = "C:\src\ORDER\"
	CONST SERVER_EXEPATH_FDB = "FDB\" 'SERVER_EXEPATH以降のフォルダ

	CONST PG_KANSHI = "ON"			'操作監視履歴書込みＯＮ
'	CONST PG_KANSHI = "OFF"			'操作監視履歴書込みＯＦＦ

	'Rev 9.4.16 メールサーバーIPアドレス
	CONST MAIL_SV_ADDRESS = "192.168.99.246"
	
	'***** 追加 2010/01/11 higashi S
	'APサーバー:Javaインストールフォルダパス
	Const P_CON_CMD_JAVA_HOME = "C:\Program Files (x86)\Java\jre7\bin\java"
	'APサーバー:帳票作成エンジンJARファイルパス
	Const P_CON_CMD_ENGINE_PATH         = "C:\src\SVF\CreateReport.jar"
	Const P_CON_CMD_ENGINE_PATH_2ND     = "C:\src\SVF2nd\CreateReport.jar"
	'APサーバー:SVFクライアントJARファイルパス
	Const P_CON_CMD_SVF_JAR_PATH        = "C:\src\SVF\svfrclient.jar"
	Const P_CON_CMD_SVF_JAR_PATH_2ND    = "C:\src\SVF2nd\svfrclient.jar"
	'APサーバー:SQLServer JDBCドライバJARファイルパス
	Const P_CON_CMD_JAVA_CLASS_PATH     = "C:\src\SVF\sqljdbc4.jar"
	
	'帳票エンジンの実行関数名
	Const P_CON_EXEC_FUNCTION_NAME = "jp.co.aspit.report.output.CreateReport"
	
	'メール送信元
	Const MAIL_ADDRESS_FROM = "aspit@cosmicb.co.jp"
	
	'ファイルアップロードサーバー
	Const UPLOAD_SERVER_PATH = "http://192.168.99.136:8080/aspit/"
	
'COMの名称
	'レシピ展開DLL
	Const P_CON_COM_NAME_RECIPE = "Recipe_17_2_16.RecipeManagerForAsp"
	
	'アップロードファイルパス(エイリアス)
	Const G_CON_ALIAS_FILE_BACKUP = "/AspFileBackup_Kaihatsu/"

	'***** 追加 2010/01/11 higashi E
	
'ユーザーID
	'モニターログ利用ユーザリスト
	Dim MONITOR_USERS
	MONITOR_USERS = Array("cossys", "cossys2", "cossys3")
	
'IPアドレス
	'管理者アクセスIPアドレスリスト
	Dim ADMIN_ACCESS_IP_LIST
	ADMIN_ACCESS_IP_LIST = Array("")
	
	
	'**************************************************************
'共通グローバル変数宣言2   環境により変更あり
'**************************************************************

'タイムアウト設定
'	session.Timeout = 120

''**************************** ASPIT本番 専用 **************************************
''Session情報
'	Const DB_CONNECTSTRING_MSSQL = "User ID=sa;Password=sa;Database=aspit;Server=ASPITDB"
'	
''アクティブレポート情報	
'	CONST DB_CONNECTSTRING_ARPT = "Provider=SQLOLEDB.1;Persist Security Info=False;User ID=sa;Data Source=ASPITDB;password=sa;Database=aspit"
'	DIM RPT_OUTPUT_PATH	'ＲＤＦ出力フォルダ
'	RPT_OUTPUT_PATH = server.MapPath("/aspit/food") & "\rdf"
'	
''アップロード、ダウンロード情報
'	CONST LOAD_DRIVE = "W:"
'	CONST LOAD_NETWORKPATH = "\\fs1\ftpdata"
'	CONST LOAD_USER = "f-aspit\administrator"
'	CONST LOAD_PASSWORD = "aspitadmin"
'	CONST LOAD_MAPPATH = "/aspit"			'本番サーバ(aspit)
'	CONST ASPIT_TYPE = "1"					'本番	01/12/27 miyagi
''サーバー起動のVB実行ファイル先パス
'	CONST SERVER_EXEPATH = "C:\src\"     
'


	
''**************************** ASPITデモ 専用 **************************************
''Session情報
'	Const DB_CONNECTSTRING_MSSQL = "User ID=sa;Password=sa;Database=aspit_demo;Server=ASPITDB"
'	
''アクティブレポート情報	
'	CONST DB_CONNECTSTRING_ARPT = "Provider=SQLOLEDB.1;Persist Security Info=False;User ID=sa;Data Source=ASPITDB;password=sa;Database=aspit_demo"
'	DIM RPT_OUTPUT_PATH	'ＲＤＦ出力フォルダ
'	RPT_OUTPUT_PATH = server.MapPath("/aspit_demo/food") & "\rdf"
'	
''アップロード、ダウンロード情報
'	CONST LOAD_DRIVE = "W:"
'	CONST LOAD_NETWORKPATH = "\\fs1\ftpdata"
'	CONST LOAD_USER = "f-aspit\administrator"
'	CONST LOAD_PASSWORD = "aspitadmin"
'	CONST LOAD_MAPPATH = "/aspit_demo"		'デモサーバ(aspit_demo)
'	CONST ASPIT_TYPE = "2"					'デモ	01/12/27 miyagi
''サーバー起動のVB実行ファイル先パス
'	CONST SERVER_EXEPATH = "C:\src\" 



''**************************** ASPITテスト 専用 **************************************
'02/09/03 "サーバー起動のVB実行ファイル先パス" ＆ "RPT_OUTPUT_PATH" を本番ﾃｽﾄ環境に合わせました。
''Session情報
'	Const DB_CONNECTSTRING_MSSQL = "User ID=sa;Password=sa;Database=aspit_test;Server=ASPITDB"
'	
''アクティブレポート情報	
'	CONST DB_CONNECTSTRING_ARPT = "Provider=SQLOLEDB.1;Persist Security Info=False;User ID=sa;Data Source=ASPITDB;password=sa;Database=aspit_test"
'	DIM RPT_OUTPUT_PATH	'ＲＤＦ出力フォルダ
'	RPT_OUTPUT_PATH = server.MapPath("/temprdf")
'	
''アップロード、ダウンロード情報
'	CONST LOAD_DRIVE = "W:"
'	CONST LOAD_NETWORKPATH = "\\fs1\ftpdata"
'	CONST LOAD_USER = "f-aspit\administrator"
'	CONST LOAD_PASSWORD = "aspitadmin"
'	CONST LOAD_MAPPATH = "/aspit_test"		'テストサーバ(aspit_test)
'	CONST ASPIT_TYPE = "3"					'テスト	01/12/27 miyagi
''サーバー起動のVB実行ファイル先パス
'	CONST SERVER_EXEPATH = "C:\src_test\"


%>
