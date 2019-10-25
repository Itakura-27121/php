<!-- Rev 16.12.9 putlog -->
<%
'************************************************************************
'*  モジュール名    : putLog汎用関数
'*  機能概要        : ｴﾗｰ時、ﾃﾞﾊﾞｯｸ用ﾛｸﾞ(.log)出力機能
'*  備考            :
'*  更新履歴        : Revision 6.11.8 2006/11/08 初版登録 by yamamura
'*                  : Revision 11.4.11 2011/04/11 iPhone/iPad対応 by 鈴木
'*                  : Rev 12.2.14 csPutUserActionLog追加 by 田坂
'*                  : Rev 12.2.21 csPutUserActionLogBase追加 by 田坂
'*                  :             csPutUserActionLog_ForMobilePhone追加 by 田坂
'*                  : Rev 12.3.19 csPutLocalLog追加 by 神田
'*                  : Rev 14.4.1  アクションログのバックアップ先変更・csPutActionLog_CommonBase追加 by 吉村
'*                  : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 以下の修正を実施 by 吉村
'*                  :               ・csWriteErrorLogを追加
'*                  :               ・csWriteDebugLogを追加
'*                  :               ・csOutputLogTxtにファイルサイズローテーション機能を追加
'*                  :               ・csCollectOperationLogを追加
'*                  :               ・csWriteTextToFileを追加
'*                  : Rev 16.3.15  No.15_069 個人情報アクセスログ取得・確認及び管理者パスワードマスク対応 以下の修正を実施 by 吉村
'*                  :               ・csWriteAccessLogを追加
'*                  : Rev 16.12.9  csWriteAccessLog_Mainについて、セッション切れは出力対象外に修正 by 吉村
'************************************************************************


'******
'*----- エラーログ出力機能
'******

Sub csWriteErrorLog(ByVal vPlaceName, ByVal vMessage)
'************************************************************************
'*  関数名      : Sub csWriteErrorLog
'*  機能概要    : "Error"エラーログ出力処理（簡易版）
'*  引数        : ByVal vPlaceName     : ログ出力箇所（"関数名(aspファイル名)"）(IN)
'*              : ByVal vMessage       : メッセージ(IN)
'*  備考        : strErrorTypeは"Error"固定
'*              : LogNameはagstrLogName固定
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Call csOutputLogTxt(err.number, vPlaceName & ":" & vMessage, "Error", agstrLogName)
End Sub

Sub csWriteDebugLog(ByVal vPlaceName, ByVal vMessage)
'************************************************************************
'*  関数名      : Sub csWriteDebugLog
'*  機能概要    : "Debug"エラーログ出力処理（簡易版）
'*  引数        : ByVal vPlaceName     : ログ出力箇所（"関数名(aspファイル名)"）(IN)
'*              : ByVal vMessage       : メッセージ(IN)
'*  備考        : strErrorTypeは"Debug"固定
'*              : LogNameはagstrLogName固定
'*              : agblnDebugModeによる出力判定あり
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    If agblnDebugMode Then
        Call csOutputLogTxt(err.number, vPlaceName & ":" & vMessage, "Debug", agstrLogName)
    End If
End Sub

Sub csOutputLogTxt(errCode, strMessage, strErrorType, LogName)
'************************************************************************
'*  関数名      : Sub csOutputLogTxt
'*  機能概要    : ｴﾗｰ時、ﾃﾞﾊﾞｯｸ用ﾛｸﾞ(.log)出力機能
'*  引数        : errCode      : ｴﾗｰCD
'*              : strMessage   : ｴﾗｰﾒｯｾｰｼﾞ
'*              : strErrorType : "Error":ｴﾗｰ、"Debug":ﾃﾞﾊﾞｯｸﾞ、"":出力なし
'*              : LogName      : ﾛｸﾞﾌｧｲﾙ名(基本はProcId)
'*  備考        : 基本使用方法 call OutputLog(err.number, err.Description, "Error",Session("PROCID"))
'*              : agstrLogNameを適切に設定していれば、csWriteErrorLogで良い
'*  更新履歴    : Rev 6.11.8   初版登録 by yamamura
'*              : Rev 11.4.11  iPhone/iPad対応 by 鈴木
'*              : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 ファイルサイズローテーション機能を追加 by 吉村
'************************************************************************
    Dim xstrFolderPath
    Dim xstrFileName
    Dim xstrText
    
    if strErrorType<>"Debug" and strErrorType<>"Error" then exit sub
    
On Error Resume Next
    
    'フォルダパスとファイル名
    xstrFolderPath = Server.MapPath("/errlog/")
    If IsNull(LogName) Or LogName = "" Then
        xstrFileName = ERRORLOG_UNKNOWN & ".log"
    Else
        xstrFileName = Lcase(LogName) & ".log"
    End If
    
    '出力文字列作成
    xstrText = ""
    xstrText = xstrText & "【" & strErrorType & "】"
    xstrText = xstrText & Now()
    xstrText = xstrText & "【SESSIONID】" & Session.SessionID
    xstrText = xstrText & "【USER】" & Session("LogonID")
    xstrText = xstrText & "【ComCD】" & Session("Wk_ComCd")
    If IsNull(LogName) Or LogName = "" Then
        xstrText = xstrText & "【PROCID】" & Session("PROCID")
    End If
    Select Case Session("LogonDevice")
        Case G_CON_IPAD     'iPadログオンの場合
            xstrText = xstrText & "【Device】iPad"
        Case G_CON_IPHONE   'iPhoneログオンの場合
            xstrText = xstrText & "【Device】iPhone"
        Case Else           'その他デバイスによるログオンの場合
            'xstrText = xstrText & "【Device】PC"
    End Select
    xstrText = xstrText & "【詳細】" & errCode & ":" & strMessage
    
    'ファイル出力
    Call csWriteTextToFile(xstrFolderPath, xstrFileName, xstrText, LOGTYPE_ERRORLOG)
End Sub


'******
'*----- アクションログ出力機能
'******

Sub csPutActionLog(vFileNm, vShoriKbn, vSql, vProgId, vUserType, vUserCd)
'************************************************************************
'*  関数名      : Sub csPutActionLog
'*  機能概要    : ﾏｽﾀ以外のﾃｰﾌﾞﾙを登録・更新・削除時ﾃﾞﾊﾞｯｸﾞ用ﾛｸﾞ
'*  引数        : vFileNm   : ﾛｸﾞﾌｧｲﾙ名
'*              : vShoriKbn : 処理区分("登録"or"更新"or"削除")
'*              : vSql      : 発行SQL
'*              : vProgId   : ﾌﾟﾛｸﾞﾗﾑID
'*              : vUserType : 利用者区分("K":企業 or "S":仕入先 or "M":ﾒｰｶｰ)
'*              : vUserCd   : 利用者CD(企業の場合、企業CD  仕入先の場合、仕入先CD etc..)
'*  備考        : 
'*  更新履歴    : Revision 11.4.20 2011/04/20 初版登録 by 神田
'*              : Rev 14.4.1  アクションログのバックアップ先変更 by 吉村
'************************************************************************
	Dim xFolderName		'フォルダ名
	Dim xMessage		'出力文字列
	
On Error Resume Next
	
	'ﾌｫﾙﾀﾞ名ｾｯﾄ
	xFolderName = vUserType & vUserCd
	
	'出力文字列作成
	xMessage = ""
	xMessage = xMessage & "ﾌﾟﾛｸﾞﾗﾑID:"  & vProgId
	xMessage = xMessage & "　発生時間:" & Now()
	xMessage = xMessage & "　処理区分:" & vShoriKbn
	xMessage = xMessage & "　SQL:"      & vSql
	Select Case Session("LogonDevice")
	Case G_CON_IPAD
		'iPadログオンの場合
		xMessage = xMessage & "　端末名:iPad"
	Case G_CON_IPHONE
		'iPhoneログオンの場合
		xMessage = xMessage & "　端末名:iPhone"
	Case Else
		'その他デバイスによるログオンの場合
		'xMessage = xMessage & "　端末名:PC"
	End Select
	xMessage = xMessage & "　ﾕｰｻﾞID:" & Session("LogonID")
	
	'出力処理呼出
	Call csPutActionLog_CommonBase(vFileNm, xFolderName, xMessage)
	
End Sub

Sub csPutUserActionLog(ByVal vProgramId,ByVal vContent)
'************************************************************************
'*  関数名      : Sub csPutUserActionLog
'*  機能概要    : 操作ログ出力(携帯以外用)
'*  引数        : ByVal vProgramId    :プログラムID
'*              : ByVal vContent      :出力内容
'*              : ByVal vSessionId    :SessionId
'*              : ByVal vWK_ComType   :利用者区分
'*              : ByVal vWK_ComCD     :企業CD
'*              : ByVal vLogonId      :ログオンID
'*  備考        : 
'*  更新履歴    : Rev 12.2.14 新規作成 by 田坂
'*              : Rev 12.2.21 操作ログ出力(携帯用)処理追加の為、変更 by 田坂
'************************************************************************
    On Error Resume Next

    '操作ログ出力
    Call csPutUserActionLogBase(vProgramId,vContent,Session.SessionID,Session("WK_ComType"),Session("WK_ComCD"),Session("LogonId"),Session("SSOLogonID"))

End Sub

Sub csPutUserActionLog_ForMobilePhone(ByVal vProgramId,ByVal vContent,ByVal vSessionId,ByVal vWK_ComType,ByVal vWK_ComCD,ByVal vLogonId)
'************************************************************************
'*  関数名      : Sub csPutUserActionLog_ForMobilePhone
'*  機能概要    : 操作ログ出力(携帯用)
'*  引数        : ByVal vProgramId    :プログラムID
'*              : ByVal vContent      :出力内容
'*              : ByVal vSessionId    :SessionId
'*              : ByVal vWK_ComType   :利用者区分
'*              : ByVal vWK_ComCD     :企業CD
'*              : ByVal vLogonId      :ログオンID
'*  備考        : 
'*  更新履歴    : Rev 12.2.21 新規作成 by 田坂
'************************************************************************
    On Error Resume Next

    '操作ログ出力
    Call csPutUserActionLogBase(vProgramId,vContent,vSessionId,vWK_ComType,vWK_ComCD,vLogonId,"")

End Sub


Sub csPutUserActionLogBase(ByVal vProgramId,ByVal vContent,ByVal vSessionId,ByVal vWK_ComType,ByVal vWK_ComCD,ByVal vLogonId,ByVal vSSOLogonID)
'************************************************************************
'*  関数名      : Sub csPutUserActionLogBase
'*  機能概要    : 操作ログ出力
'*  引数        : ByVal vProgramId    :プログラムID
'*              : ByVal vContent      :出力内容
'*              : ByVal vSessionId    :SessionId
'*              : ByVal vWK_ComType   :利用者区分
'*              : ByVal vWK_ComCD     :企業CD
'*              : ByVal vLogonId      :ログオンID
'*              : ByVal vSSOLogonID   :シングルサインオンID
'*  備考        : 
'*  更新履歴    : Rev 12.2.21 新規作成 by 田坂
'*              : Rev 14.4.1  アクションログのバックアップ先変更 by 吉村
'************************************************************************
	Dim xFileName		'ファイル名
	Dim xFolderName		'フォルダ名
	Dim xMessage		'出力文字列
	
On Error Resume Next
	
	'ファイル名生成
	xFileName = "user_action_" & vLogonId
	
	'フォルダ名生成
	Select Case Cstr(vWK_ComType)
	Case CON_SIIRE
		xFolderName = "S"
	Case CON_HONBU,CON_TENPO,CON_SV
		xFolderName = "K"
	Case CON_MAKERKBN
		xFolderName = "M"
	End Select
	xFolderName = xFolderName & vWK_ComCD
	
	'出力文字列生成
	xMessage = ""
	xMessage = xMessage & "【SESSIONID】"  & vSessionId
	xMessage = xMessage & "【PGID】" & vProgramId
	xMessage = xMessage & "【日時】" & Now()
	If Len(vSSOLogonID) Then
		'シングルサインオンの場合
		xMessage = xMessage & "【SSO】" & vSSOLogonID
	End If
	xMessage = xMessage & "【詳細】" & vContent
	
	'出力処理呼出
	Call csPutActionLog_CommonBase(xFileName, xFolderName, xMessage)
	
End Sub

Sub csPutLocalLog(vKigyoCode, vTenpoCode, vContent)
'************************************************************************
'*  関数名      : Sub csPutLocalLog
'*  機能概要    : ﾛｰｶﾙﾛｸﾞ出力用ﾛｸﾞ
'*  引数        : vKigyoCode : 企業CD
'*              : vTenpoCode : 店舗CD
'*              : vContent   : 出力内容
'*  備考        : ﾛｰｶﾙのﾛｸﾞをｻｰﾊﾞｰ側で管理するために使用
'*  更新履歴    : Rev 12.3.19 新規作成 by 神田
'*              : Rev 14.4.1  アクションログのバックアップ先変更 by 吉村
'************************************************************************
	Dim xFileName		'ファイル名(LocalLog + 店舗CD[9999])
	Dim xFolderName		'フォルダ名(K + 企業CD)
	Dim xMessage		'出力文字列
	
On Error Resume Next
	
	'ファイル名生成
	xFileName = "LocalLog" & Right("000" & vTenpoCode, 4)
	
	'フォルダ名生成
	xFolderName = "K" & vKigyoCode
	
	'出力文字列生成
	xMessage = ""
	xMessage = xMessage & "出力内容:"  & vContent
	
	'出力処理呼出
	Call csPutActionLog_CommonBase(xFileName, xFolderName, xMessage)
	
End Sub



Sub csPutActionLog_CommonBase(ByVal vFileName, ByVal vFolderName, ByVal vMessage)
'************************************************************************
'*  関数名      : Sub csPutActionLog_CommonBase
'*  機能概要    : アクションログ出力・共通部
'*  引数        : ByVal vFileName      : ログファイル名（拡張子なし）(IN)
'*              : ByVal vFolderName    : ログフォルダ名(IN)
'*              : ByVal vMessage       : 編集済の出力メッセージ(IN)
'*  備考        : 
'*  更新履歴    : Rev 14.4.1   新規作成・アクションログのバックアップ先変更のため作成 by 吉村
'************************************************************************
	Const CON_BACKUP_FOLDER_NAME = "bkup"   'バックアップフォルダ名
	Const ForAppending = 8                  'ファイルを開き、ファイルの末尾から書き込みます。
	Const TristateFalse = 0                 'ASCII ファイルとしてファイルを開きます。
	
	Dim xActionLogPath		'actionlogパス
	Dim xLogFolderPath		'ログフォルダパス
	Dim xLogFilePath		'ログファイルパス
	Dim xBackupBasePath		'バックアップ親フォルダパス
	Dim xBackupFilePath		'バックアップファイルパス
	Dim objFSO
	Dim objFile
	Dim objTextFile
	
On Error Resume Next
	
	xActionLogPath = Server.MapPath("/actionlog/")
	If Right(xActionLogPath, 1) <> "\" Then
		xActionLogPath = xActionLogPath & "\"
	End If
	xLogFolderPath = xActionLogPath & vFolderName
	xBackupBasePath = xActionLogPath & CON_BACKUP_FOLDER_NAME
	xLogFilePath = xLogFolderPath & "\" & vFileName & ".log"
	xBackupFilePath = xBackupBasePath & "\" & vFolderName & "_" & vFileName & "_" & Format(Now,"yyyymmdd") & Left(Format(Now,"hhnnss"),4) & ".log"
	
	Set objFSO = Server.CreateObject("Scripting.FileSystemObject")
	
	'フォルダ作成
	If Not objFSO.FolderExists(xLogFolderPath) Then
		objFSO.CreateFolder(xLogFolderPath)
	End If
	
	'バックアップ処理
	If objFSO.FileExists(xLogFilePath) Then
		Set objFile = objFSO.GetFile(xLogFilePath)
		If objFile.Size > LOGFILE_MAXSIZE Then
			If Not objFSO.FolderExists(xBackupBasePath) Then
				objFSO.CreateFolder(xBackupBasePath)
			End If
			'ファイル名変更及び移動
			objFSO.MoveFile xLogFilePath, xBackupFilePath
		End If
		Set objFile = Nothing
	End If
	
	'ログ出力処理
	Application.Lock
	Set objTextFile = objFSO.OpenTextFile(xLogFilePath, ForAppending, True, TristateFalse)
	objTextFile.WriteLine vMessage
	Application.Unlock
	objTextFile.Close
	Set objTextFile = Nothing
	
	Set objFSO = Nothing
	
End Sub


'******
'*----- ユーザー操作履歴出力機能
'******

Sub csCollectOperationLog(ByVal vstrOperation)
'************************************************************************
'*  関数名      : Sub csCollectOperationLog
'*  機能概要    : ユーザー操作履歴の出力処理
'*  引数        : ByVal vstrOperation : 操作情報(IN)
'*  備考        : Session情報・Requestパラメータを入力情報とする
'*              : 企業別操作ログと、プログラムＩＤ別操作ログの２ファイルに出力する。
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Const X_CON_FILEHEADER = "企業CD,店舗CD,ログオンユーザID,クライアントIP,セッションID,ユーザ種別,プログラムID,操作日時,操作情報"
    Dim xstrWkComCd     '企業CD
    Dim xstrWkBrcCd     '店舗CD
    Dim xstrLogonId     'ログオンユーザID
    Dim xstrClientIP    'クライアントIP
    Dim xstrSessionID   'セッションID
    Dim xstrUserType    'ユーザ種別
    Dim xstrPROCID      'プログラムID
    Dim xstrDateTime    '操作日時
    Dim xstrYYYYMMDD
    Dim xstrText
    Dim xstrFolderPath
    Dim xstrFilePath_ComCode
    Dim xstrFilePath_Program
    
On Error Resume Next
    
    xstrWkComCd     = Trim(Session("wk_ComCd"))
    xstrWkBrcCd     = Trim(Session("wk_BrcCd"))
    xstrLogonId     = Trim(Session("LogonId"))
    xstrClientIP    = Request.ServerVariables("REMOTE_ADDR")
    xstrSessionID   = Session.SessionID
    If Session("ComType") = Session("wk_ComType") Then
        Select Case Trim(Session("wk_ComType"))
        Case CON_ASPIT
            xstrUserType = "管理者"
        Case CON_SIIRE
            xstrUserType = "仕入先"
        Case CON_HONBU
            xstrUserType = "企業本部"
        Case CON_TENPO
            xstrUserType = "店舗"
        Case CON_SV
            xstrUserType = "ＳＶＲ"
        Case CON_MAKERKBN
            xstrUserType = "メーカー"
        End Select
        If Trim(Session("Admin_ComType")) = CON_ASPIT Then
            xstrLogonId = xstrLogonId & "(" & Trim(Session("Admin_LogonId")) & ")"
            xstrUserType = xstrUserType & "(管理者)"
        End If
    Else
        xstrUserType = "管理者"
    End If
    xstrPROCID      = Trim(Session("PROCID"))
    xstrDateTime    = "[" & cfGetYYYY_MM_DD_HH_MM_SS() & "]"
    xstrYYYYMMDD    = cfGetYYYYMMDD()
    xstrText = xstrWkComCd & "," & xstrWkBrcCd & "," & xstrLogonId & "," & xstrClientIP & "," & xstrSessionID & "," & xstrUserType & "," & xstrPROCID & "," & xstrDateTime & "," & vstrOperation
    
    xstrFolderPath = Server.MapPath("/operationlog/")
    Select Case Trim(Session("wk_ComType"))
    Case CON_ASPIT
        xstrFilePath_ComCode = "ASPIT_" & xstrYYYYMMDD & ".csv"
    Case CON_SIIRE
        xstrFilePath_ComCode = "S" & xstrWkComCd & "_" & xstrYYYYMMDD & ".csv"
    Case CON_MAKERKBN
        xstrFilePath_ComCode = "M" & xstrWkComCd & "_" & xstrYYYYMMDD & ".csv"
    Case Else
        xstrFilePath_ComCode = "K" & xstrWkComCd & "_" & xstrYYYYMMDD & ".csv"
    End Select
    xstrFilePath_Program = LCase(xstrPROCID) & "_" & xstrYYYYMMDD & ".csv"
    
    'ファイル出力
    Call csWriteTextToFileWithHeader(xstrFolderPath, xstrFilePath_ComCode, xstrText, LOGTYPE_OPERATIONLOG, X_CON_FILEHEADER)
    Call csWriteTextToFileWithHeader(xstrFolderPath, xstrFilePath_Program, xstrText, LOGTYPE_OPERATIONLOG, X_CON_FILEHEADER)
End Sub


'******
'*----- アクセスログ出力機能
'******

Sub csWriteAccessLog(ByVal vstrInfo)
'************************************************************************
'*  関数名      : Sub csWriteAccessLog
'*  機能概要    : アクセスログの出力処理
'*  引数        : ByVal vstrInfo : 出力情報(IN)
'*  備考        : Session情報・Requestパラメータを入力情報とする
'*              : アクセスログ（管理者）またはアクセスログ（ユーザ）に出力する。
'*  更新履歴    : Rev 16.3.15  No.15_069 個人情報アクセスログ取得・確認及び管理者パスワードマスク対応 新規作成 by 吉村
'************************************************************************
    Call csWriteAccessLog_Main(vstrInfo, - 1, "_accesslog_")
End Sub

Sub csWriteAccessLogSuccess(ByVal vstrInfo)
'************************************************************************
'*  関数名      : Sub csWriteAccessLogSuccess
'*  機能概要    : アクセスログの出力処理(情報アクセス成功時用)
'*  引数        : ByVal vstrInfo : 出力情報(IN)
'*  備考        : Session情報・Requestパラメータを入力情報とする
'*              : アクセスログ（管理者）またはアクセスログ（ユーザ）に出力する。
'*  更新履歴    : Rev 16.3.15  No.15_069 個人情報アクセスログ取得・確認及び管理者パスワードマスク対応 新規作成 by 吉村
'************************************************************************
    Call csWriteAccessLog_Main(vstrInfo, -1, "_accesslog_success_")
End Sub

Sub csWriteAccessLogSuccessCount(ByVal vstrInfo, ByVal vlngCount)
'************************************************************************
'*  関数名      : Sub csWriteAccessLogSuccessCount
'*  機能概要    : アクセスログの出力処理(情報アクセス成功時用・件数付き)
'*  引数        : ByVal vstrInfo  : 出力情報(IN)
'*              : ByVal vlngCount : 件数(IN)
'*  備考        : Session情報・Requestパラメータを入力情報とする
'*              : アクセスログ（管理者）またはアクセスログ（ユーザ）に出力する。
'*  更新履歴    : Rev 16.3.15  No.15_069 個人情報アクセスログ取得・確認及び管理者パスワードマスク対応 新規作成 by 吉村
'************************************************************************
    Call csWriteAccessLog_Main(vstrInfo, vlngCount, "_accesslog_success_")
End Sub

Sub csWriteAccessLog_Main(ByVal vstrInfo, ByVal vlngCount, ByVal vstrType)
'************************************************************************
'*  関数名      : Sub csWriteAccessLog_Main
'*  機能概要    : アクセスログ出力の内部用関数
'*  引数        : ByVal vstrInfo  : 出力情報(IN)
'*              : ByVal vlngCount : 件数(IN)
'*              : ByVal vstrType  : アクセスログ種別（ファイル名部分文字列）(IN)
'*  備考        : Session情報・Requestパラメータを入力情報とする
'*              : アクセスログ（管理者）またはアクセスログ（ユーザ）に出力する。
'*  更新履歴    : Rev 16.3.15  No.15_069 個人情報アクセスログ取得・確認及び管理者パスワードマスク対応 新規作成 by 吉村
'*              : Rev 16.12.9  セッション切れは出力対象外 by 吉村
'************************************************************************
    Dim xstrAdminId     '管理者ユーザID
    Dim xstrLogonId     'ユーザID
    Dim xstrWkComCd     '企業CD
    Dim xstrClientIP    'クライアントIP
    Dim xstrPROCID      'プログラムID
    Dim xstrDateTime    '出力日時
    Dim xstrYYYYMMDD
    Dim xstrHeader
    Dim xstrText
    Dim xstrFolderPath
    Dim xstrFilePath
    Dim xstrTempIP
    
On Error Resume Next
    
    xstrAdminId     = ""
    xstrLogonId     = Trim(Session("LogonId"))
    xstrWkComCd     = Trim(Session("wk_ComCd"))
    xstrClientIP    = Request.ServerVariables("REMOTE_ADDR")
    xstrPROCID      = Trim(Session("PROCID"))
    xstrDateTime    = "[" & cfGetYYYY_MM_DD_HH_MM_SS() & "]"
    xstrYYYYMMDD    = cfGetYYYYMMDD()
    
    If xstrLogonId = "" Or xstrWkComCd = "" Then
        'セッション切れは出力対象外
        Exit Sub
    End If
    
    '管理者判定
    If Session("ComType") = 1 Or Session("wk_ComType") = 1 Then
        xstrAdminId = xstrLogonId
    ElseIf Session("Admin_ComType") = 1 Then
        xstrAdminId = Trim(Session("Admin_LogonId"))
    End If
    'IPアドレスで管理者判定
    For Each xstrTempIP In ADMIN_ACCESS_IP_LIST
        If xstrTempIP = xstrClientIP Then
            xstrAdminId = xstrLogonId
            Exit For
        End If
    Next
    
    'ファイル出力
    If xstrAdminId <> "" Then
        xstrFolderPath  = Server.MapPath("/accesslog/") & "\Admin"
        xstrFilePath    = "A" & vstrType & xstrYYYYMMDD & ".csv"
        xstrText        = xstrAdminId & "," & xstrLogonId & "," & xstrWkComCd & "," & xstrClientIP & "," & xstrPROCID & "," & xstrDateTime & "," & vstrInfo & "," & vlngCount
        xstrHeader      = "管理者ユーザID,ユーザID,ユーザ企業CD,クライアントIP,プログラムID,出力日時,出力情報,件数"
    Else
        xstrFolderPath  = Server.MapPath("/accesslog/") & "\User"
        xstrFilePath    = "U" & vstrType & xstrYYYYMMDD & ".csv"
        xstrText        = xstrLogonId & "," & xstrWkComCd & "," & xstrClientIP & "," & xstrPROCID & "," & xstrDateTime & "," & vstrInfo & "," & vlngCount
        xstrHeader      = "ユーザID,ユーザ企業CD,クライアントIP,プログラムID,出力日時,出力情報,件数"
    End If
    Call csWriteTextToFileWithHeader(xstrFolderPath, xstrFilePath, xstrText, LOGTYPE_OPERATIONLOG, xstrHeader)
    
End Sub


'******
'*----- テキストのファイル出力共通処理
'******

Sub csWriteTextToFile(ByVal vstrFolderPath, ByVal vstrFileName, ByVal vstrText, ByVal vlngLogType)
'************************************************************************
'*  関数名      : Sub csWriteTextToFile
'*  機能概要    : テキストのファイル出力処理
'*  引数        : ByVal vstrFolderPath : フォルダパス(IN)
'*              : ByVal vstrFileName   : ファイル名(IN)
'*              : ByVal vstrText       : 出力テキスト文字列(IN)
'*              : ByVal vlngLogType    : ログ種別(IN)
'*  備考        : 
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Call csWriteTextToFileWithHeader(vstrFolderPath, vstrFileName, vstrText, vlngLogType, "")
End Sub

Sub csWriteTextToFileWithHeader(ByVal vstrFolderPath, ByVal vstrFileName, ByVal vstrText, ByVal vlngLogType, ByVal vstrHeader)
'************************************************************************
'*  関数名      : Sub csWriteTextToFileWithHeader
'*  機能概要    : テキストのファイル出力処理（ファイルヘッダ付き）
'*  引数        : ByVal vstrFolderPath : フォルダパス(IN)
'*              : ByVal vstrFileName   : ファイル名(IN)
'*              : ByVal vstrText       : 出力テキスト文字列(IN)
'*              : ByVal vlngLogType    : ログ種別(IN)
'*              : ByVal vstrHeader     : ファイルヘッダ(IN)
'*  備考        : 出力ファイルが空の場合、ファイルヘッダを出力する
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Const ForAppending = 8      'ファイルを開き、ファイルの最後に追加して書き込みます。
    Const CreateNew = True      'ファイルが存在しなかった場合に新しいファイルを作成します。
    Const TristateFalse = 0     'ファイルを ASCII ファイルとして開きます。
    Dim xFullPath
    Dim objFSO
    Dim objTextFile
    Dim xblnWriteHeader
    
On Error Resume Next
    
    Set objFSO = Server.CreateObject("Scripting.FileSystemObject")
    
    'フォルダ作成
    If Not objFSO.FolderExists(vstrFolderPath) Then
        objFSO.CreateFolder(vstrFolderPath)
    End If
    
    'ログローテーション処理
    Call csRotateFile(objFSO, vstrFolderPath, vstrFileName, vlngLogType)
    
    'ファイル出力処理
    xFullPath = cfPathCombine(vstrFolderPath, vstrFileName)
    Application.Lock
    If vstrHeader <> "" Then
        If Not(objFSO.FileExists(xFullPath)) Then
            xblnWriteHeader = True
        End If
    End If
    Set objTextFile = objFSO.OpenTextFile(xFullPath, ForAppending, CreateNew, TristateFalse)
    If xblnWriteHeader Then
        objTextFile.WriteLine vstrHeader
    End If
    objTextFile.WriteLine vstrText
    Application.Unlock
    objTextFile.Close
    
    Set objTextFile = Nothing
    
    Set objFSO = Nothing
    
End Sub

Sub csRotateFile(ByVal objFSO, ByVal vstrFolderPath, ByVal vstrFileName, ByVal vlngLogType)
'************************************************************************
'*  関数名      : Sub csRotateFile
'*  機能概要    : ログローテーション処理
'*  引数        : ByVal objFSO         : FileSystemObject(IN)
'*              : ByVal vstrFolderPath : フォルダパス(IN)
'*              : ByVal vstrFileName   : ファイル名(IN)
'*              : ByVal vlngLogType    : ログ種別(IN)
'*  備考        : 
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'*              : Rev 16.3.15  No.15_069 個人情報アクセスログ取得・確認及び管理者パスワードマスク対応 LOGTYPE_ACCESSLOGに対応 by 吉村
'************************************************************************
    Const CON_BACKUP_FOLDER_NAME = "bkup"   'バックアップフォルダ名
    Dim objFile
    Dim xBackupBasePath     'バックアップ親フォルダパス
    Dim xBackupFileName     'バックアップファイル名
    Dim xIdx
    
On Error Resume Next
    
    If objFSO.FileExists(cfPathCombine(vstrFolderPath, vstrFileName)) Then
        xBackupBasePath = ""
        Set objFile = objFSO.GetFile(cfPathCombine(vstrFolderPath, vstrFileName))
        Select Case vlngLogType
        Case LOGTYPE_ERRORLOG
            If objFile.Size > LOGFILE_MAXSIZE Then
                xBackupBasePath = cfPathCombine(vstrFolderPath, CON_BACKUP_FOLDER_NAME)
                If InstrRev(vstrFileName, ".") > 1 Then
                    xBackupFileName = Left(vstrFileName, InstrRev(vstrFileName, ".") - 1)
                Else
                    xBackupFileName = ERRORLOG_UNKNOWN
                End If
                If objFSO.FileExists(cfPathCombine(xBackupBasePath, xBackupFileName & "_" & cfGetYYYYMMDDHHMMSS() & ".log")) Then
                    xIdx = 0
                    Do While objFSO.FileExists(cfPathCombine(xBackupBasePath, xBackupFileName & "_" & cfGetYYYYMMDDHHMMSS() & xIdx & ".log"))
                        xIdx = xIdx + 1
                    Loop
                    xBackupFileName = xBackupFileName & "_" & cfGetYYYYMMDDHHMMSS() & xIdx & ".log"
                Else
                    xBackupFileName = xBackupFileName & "_" & cfGetYYYYMMDDHHMMSS() & ".log"
                End If
            End If
        Case LOGTYPE_ACTIONLOG  '当面はロジックを差し替えない
            If objFile.Size > LOGFILE_MAXSIZE Then
                xBackupBasePath = cfPathCombine(Server.MapPath("/actionlog/"), CON_BACKUP_FOLDER_NAME)
                xBackupFileName = Mid(vstrFolderPath, InstrRev(vstrFolderPath, "\") + 1)
                If InstrRev(vstrFileName, ".") > 1 Then
                    xBackupFileName = xBackupFileName & "_" & Left(vstrFileName, InstrRev(vstrFileName, ".") - 1)
                End If
                xBackupFileName = xBackupFileName & "_" & cfGetYYYYMMDDHHMM() & ".log"
            End If
        Case LOGTYPE_OPERATIONLOG
            If objFile.Size > LOGFILE_MAXSIZE Then
                xBackupBasePath = vstrFolderPath
                If InstrRev(vstrFileName, ".") > 1 Then
                    xBackupFileName = Left(vstrFileName, InstrRev(vstrFileName, ".") - 1)
                Else
                    xBackupFileName = ERRORLOG_UNKNOWN
                End If
                xIdx = 1
                Do While objFSO.FileExists(cfPathCombine(xBackupBasePath, xBackupFileName & "_" & xIdx & ".csv"))
                    xIdx = xIdx + 1
                Loop
                xBackupFileName = xBackupFileName & "_" & xIdx & ".csv"
            End If
        Case LOGTYPE_ACCESSLOG
            If objFile.Size > LOGFILE_MAXSIZE Then
                xBackupBasePath = vstrFolderPath
                If InstrRev(vstrFileName, ".") > 1 Then
                    xBackupFileName = Left(vstrFileName, InstrRev(vstrFileName, ".") - 1)
                Else
                    xBackupFileName = ERRORLOG_UNKNOWN
                End If
                xIdx = 1
                Do While objFSO.FileExists(cfPathCombine(xBackupBasePath, xBackupFileName & "_" & xIdx & ".csv"))
                    xIdx = xIdx + 1
                Loop
                xBackupFileName = xBackupFileName & "_" & xIdx & ".csv"
            End If
        End Select
        Set objFile = Nothing
        If xBackupBasePath <> "" Then
            If Not objFSO.FolderExists(xBackupBasePath) Then
                objFSO.CreateFolder(xBackupBasePath)
            End If
            'ファイル名変更及び移動
            objFSO.MoveFile cfPathCombine(vstrFolderPath, vstrFileName), cfPathCombine(xBackupBasePath, xBackupFileName)
        End If
    End If
End Sub

Function cfPathCombine(ByVal vstrFolderPath, ByVal vstrFileName)
'************************************************************************
'*  関数名      : Function cfPathCombine
'*  機能概要    : フォルダパスとファイル名を結合して返却する処理
'*  引数        : ByVal vstrFolderPath : フォルダパス(IN)
'*              : ByVal vstrFileName   : ファイル名(IN)
'*  戻り値      : ファイルパス
'*  備考        : 
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    If Right(vstrFolderPath, 1) = "\" Then
        cfPathCombine = vstrFolderPath & vstrFileName
    Else
        cfPathCombine = vstrFolderPath & "\" & vstrFileName
    End If
End Function

Function cfGetYYYYMMDD()
'************************************************************************
'*  関数名      : Function cfGetYYYYMMDD
'*  機能概要    : 現在時刻を"yyyyMMdd"形式(区切り文字なし)文字列で取得する
'*  引数        : 無し
'*  戻り値      : "yyyyMMdd"
'*  備考        : ログファイル名用
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Dim xNow
    xNow = Now
    cfGetYYYYMMDD = DatePart("yyyy",xNow) & Right("0" & DatePart("m",xNow), 2) & Right("0" & DatePart("d",xNow), 2)
End Function

Function cfGetYYYYMMDDHHMM()
'************************************************************************
'*  関数名      : Function cfGetYYYYMMDDHHMM
'*  機能概要    : 現在時刻を"yyyyMMddHHmm"形式(区切り文字なし)文字列で取得する
'*  引数        : 無し
'*  戻り値      : "yyyyMMddHHmm"
'*  備考        : ログファイルローテーション用
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Dim xNow
    xNow = Now
    cfGetYYYYMMDDHHMM = DatePart("yyyy",xNow) & Right("0" & DatePart("m",xNow), 2) & Right("0" & DatePart("d",xNow), 2) & Right("0" & DatePart("h",xNow), 2) & Right("0" & DatePart("n",xNow), 2)
End Function

Function cfGetYYYYMMDDHHMMSS()
'************************************************************************
'*  関数名      : Function cfGetYYYYMMDDHHMMSS
'*  機能概要    : 現在時刻を"yyyyMMddHHmmss"形式(区切り文字なし)文字列で取得する
'*  引数        : 無し
'*  戻り値      : "yyyyMMddHHmmss"
'*  備考        : ログファイルローテーション用
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Dim xNow
    xNow = Now
    cfGetYYYYMMDDHHMMSS = DatePart("yyyy",xNow) & Right("0" & DatePart("m",xNow), 2) & Right("0" & DatePart("d",xNow), 2) & Right("0" & DatePart("h",xNow), 2) & Right("0" & DatePart("n",xNow), 2) & Right("0" & DatePart("s",xNow), 2)
End Function

Function cfGetYYYY_MM_DD_HH_MM_SS()
'************************************************************************
'*  関数名      : Function cfFormatDateTime
'*  機能概要    : 現在時刻を"YYYY/MM/DD HH:MM:SS"形式文字列で取得する
'*  引数        : 無し
'*  戻り値      : "YYYY/MM/DD HH:MM:SS"
'*  備考        : コンピュータの設定に依存しない
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Dim xNow
    xNow = Now
	cfGetYYYY_MM_DD_HH_MM_SS = DatePart("yyyy",xNow) & "/" & Right("0" & DatePart("m",xNow), 2) & "/" & Right("0" & DatePart("d",xNow), 2) & " " & Right("0" & DatePart("h",xNow), 2) & ":" & Right("0" & DatePart("n",xNow), 2) & ":" & Right("0" & DatePart("s",xNow), 2)
End Function

%>