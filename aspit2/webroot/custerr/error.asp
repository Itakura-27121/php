<%@ Language=VBScript %>
<% Option Explicit %>
<!--#INCLUDE FILE="const.asp"-->
<!--#INCLUDE FILE="config.asp"-->
<!--#INCLUDE FILE="putlog.asp"-->
<%
Response.Clear()
Response.Charset = "Shift_JIS"
'************************************************************************
'*  ファイル名  : error.asp
'*  機能概要    : カスタムエラー処理
'*  備考        : 余分なINCLUDEは避けている
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
Dim xDateTime
    xDateTime = afFormatDateTime(Now)

    Call asOutputErrorInfo()
    
If (Trim(CStr(Session("ComType"))) = "") Or (Trim(CStr(Session("ComCD"))) = "") Or (Trim(CStr(Session("BrcCD"))) = "") Or (Trim(CStr(Session("LogonID"))) = "") Then
    'セッション切れの場合エラーページ表示
    Response.Redirect (LOAD_MAPPATH & "/food/common/errorselect.asp?errorCd=0")
Else
    Call asCreateErrorHtml()
End If


Sub asOutputErrorInfo()
'************************************************************************
'*  関数名      : Sub asOutputErrorInfo()
'*  機能概要    : エラー情報出力処理
'*  引数        : 無し
'*  備考        : 
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Dim xobjConn
    Dim xobjCommand
    Dim xSql
    Dim xParameterList
    Dim xRcdCount
    Dim xIdx
    
On Error Resume Next
    
    Set xParameterList = New ParameterListLimited
    'SQL文
    xSql = ""
    xSql = xSql & "INSERT INTO [L_エラー情報F] "
    xSql = xSql & "([発生日時]"
    xSql = xSql & ",[エラー区分]"
    xSql = xSql & ",[エラーコード]"
    xSql = xSql & ",[エラー詳細]"
    xSql = xSql & ",[エラーソース]"
    xSql = xSql & ",[発生個所]"
    xSql = xSql & ",[サーバー名]"
    xSql = xSql & ",[ログオン企業CD]"
    xSql = xSql & ",[ログオンユーザID]"
    xSql = xSql & ",[ログオン利用者区分]"
    xSql = xSql & ",[管理者ユーザID]"
    xSql = xSql & ",[クライアントIP]"
    xSql = xSql & ",[SESSIONID]"
    xSql = xSql & ",[プログラムID]"
    xSql = xSql & ",[利用者区分]"
    xSql = xSql & ",[企業CD]"
    xSql = xSql & ",[店舗CD]"
    xSql = xSql & ") VALUES "
    xSql = xSql & "(?"
    Call xParameterList.AddVarchar(xDateTime, 19)                                   '発生日時, varchar(19)
    xSql = xSql & ",1"                                                              'エラー区分, numeric(1,0)
    xSql = xSql & ",0"                                                              'エラーコード, numeric(10,0)
    xSql = xSql & ",'PHPプロセス起動失敗または強制終了（タイムアウト、メモリ不足等）。詳細はIISログを確認して下さい。'" 'エラー詳細, varchar(200)       
    xSql = xSql & ",'aspit2/custerr/error.asp'"                                     'エラーソース, varchar(100)
    xSql = xSql & ",?"
    Call xParameterList.AddVarchar(Left(Request.ServerVariables("HTTP_X_ORIGINAL_URL"), 100), 100)  '発生個所, varchar(100)
    xSql = xSql & ",?"
    Call xParameterList.AddVarchar(afGetServerName(), 20)                           'サーバー名, varchar(20)
    xSql = xSql & ",?"
    Call xParameterList.AddNumeric(afBlankToZero(Session("ComCD")), 8, 0)           'ログオン企業CD, numeric(8,0)
    xSql = xSql & ",?"
    Call xParameterList.AddVarchar(CStr(Session("LogonID")), 8)                     'ログオンユーザID, varchar(8)
    xSql = xSql & ",?"
    Call xParameterList.AddNumeric(afBlankToZero(Session("ComType")), 1, 0)         'ログオン利用者区分, numeric(1,0)
    xSql = xSql & ",?"
    Call xParameterList.AddVarchar(CStr(Session("Admin_LogonID")), 8)               '管理者ユーザID, varchar(8)
    xSql = xSql & ",?"
    Call xParameterList.AddVarchar(Request.ServerVariables("REMOTE_ADDR"), 20)      'クライアントIP, varchar(20)
    xSql = xSql & ",''"                                                             'SESSIONID, varchar(20)
    xSql = xSql & ",''"                                                             'プログラムID, varchar(8)
    xSql = xSql & ",?"
    Call xParameterList.AddNumeric(afBlankToZero(Session("WK_ComType")), 1, 0)      '利用者区分, numeric(1,0)
    xSql = xSql & ",?"
    Call xParameterList.AddNumeric(afBlankToZero(Session("WK_ComCD")), 8, 0)        '企業CD, numeric(8,0)
    xSql = xSql & ",?"
    Call xParameterList.AddNumeric(afBlankToZero(Session("WK_BrcCD")), 4, 0)        '店舗CD, numeric(4,0)
    xSql = xSql & ")"
    
    Set xobjConn = CreateObject("ADODB.Connection")
    xobjConn.Provider = "SQLOLEDB"
    xobjConn.ConnectionString = DB_CONNECTSTRING_MSSQL
    xobjConn.Open
    If err <> 0 Then
        Call csOutputLogTxt(err.number, err.Description & ":DB接続エラー", "Error", "PHP_cuterr")
        Exit Sub
    End If
    
    Set xobjCommand = CreateObject("ADODB.Command")
    Set xobjCommand.activeconnection = xobjConn
    xobjCommand.CommandText = xSql
    xobjCommand.CommandType = 1
    xobjCommand.Prepared = True
    For xIdx = 0 To xParameterList.Count - 1
        xobjCommand.Parameters.Append xParameterList.CreateParameter(xobjCommand, xIdx)
    Next
    
    'SQL実行
    Call xobjCommand.Execute(xRcdCount)
    If err <> 0 Then
        Call asWriteSqlLog("asOutputErrorInfo(error.asp)", xSql, xParameterList, "Error")
    End If
    Set xobjCommand = Nothing
    xobjConn.Close
    Set xobjConn = Nothing
    
End Sub


Sub asCreateErrorHtml()
'************************************************************************
'*  関数名      : Sub asCreateErrorHtml()
'*  機能概要    : エラー結果HTML作成処理
'*  引数        : 無し
'*  備考        : 表示画面は暫定のもの
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Dim xstrText
    
    On Error Resume Next
    
    Response.Clear()
    Response.ContentType = "text/html"
    Response.Charset = "Shift_JIS"
    xstrText = ""
    xstrText = xstrText & "発生日時：" & xDateTime & vbCrLf
    xstrText = xstrText & "企業コード：" & Session("ComCD") & vbCrLf
    xstrText = xstrText & "会員様コード：" & Session("LogonID") & vbCrLf
%>
<html>
<head>
<title>予期せぬエラー</title>
<style>
body {font-size: 10pt;color: #000000;background: #ffffff;margin: 15px;}
.message {color: #ff0000; font-weight: bold; }
textarea {border: 2px black solid;width: 600px;height: 140px;}
.forLinkText {cursor:pointer;color:blue;text-decoration:underline;}
</style>
</head>
<body>
<!--
<h1 align="center">予期せぬエラーが発生しました</h1>
-->
<p class="message" align="center">
内部的なエラーが発生しているため<br>
データベースサーバーに接続できません。<br>
大変申し訳ありませんが、しばらく時間をあけて頂くか<br>
ヘルプデスク（0120-453-016）までご連絡ください。<br><br>
またご連絡頂く際、大変恐れ入りますが下記の<br>
発生日時・企業コード・会員様コードと<br>
エラーが発生した経緯をお伝え下さい。<br>
</p>
<div align="center">
    <center>
        <table><tr><td><textarea id="text" onfocus="this.select()"><% = xstrText %></textarea></td></tr></table>
    </center>
</div>
<p align="center" class="forLinkText" onclick="frmBackToTop.submit();">トップに戻る</p>
<form name="frmBackToTop" action="<%=LOAD_MAPPATH%>/portal/default.asp" method="POST" target="_top" onsubmit="return false"></form>
</body>
<script type="text/javascript" language="JavaScript">
<!--
document.getElementById("text").focus();
//-->
</script>
</html>
<!--__ASPIT_CUSTOM_ERROR__-->
<%
End Sub



'******
'*----- エラー情報出力処理で利用する関数
'******

Function afFormatDateTime(ByVal vDate)
'************************************************************************
'*  関数名      : Function afFormatDateTime
'*  機能概要    : 入力されたDate型オブジェクトを"YYYY/MM/DD HH:MM:SS"形式文字列で取得する
'*  引数        : ByVal vDate : Date型オブジェクト(IN)
'*  戻り値      : "YYYY/MM/DD HH:MM:SS"
'*  備考        : コンピュータの設定に依存しない
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
	afFormatDateTime = DatePart("yyyy",vDate) & "/" & Right("0" & DatePart("m",vDate), 2) & "/" & Right("0" & DatePart("d",vDate), 2) & " " & Right("0" & DatePart("h",vDate), 2) & ":" & Right("0" & DatePart("n",vDate), 2) & ":" & Right("0" & DatePart("s",vDate), 2)
End Function

Function afGetServerName()
'************************************************************************
'*  関数名      : afGetServerName
'*  機能概要    : サーバー名の取得
'*  引数        : なし
'*  戻り値      : サーバー名
'*  備考        : 
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
	Dim xobjWshNetwork
	afGetServerName = ""
On Error Resume Next
	Set xobjWshNetwork = CreateObject("WScript.Network")
	afGetServerName = Left(xobjWshNetwork.ComputerName, 20)
	Set xobjWshNetwork = Nothing
End Function

Function afBlankToZero(ByVal vValue)
'************************************************************************
'*  関数名      : Function afBlankToZero
'*  機能概要    : 空文字ならば0を返す。それ以外はそのまま。
'*  引数        : ByVal vValue : 指定値(IN)
'*  戻り値      : 指定値または0
'*  備考        : 
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    If IsNull(vValue) Or Trim(CStr(vValue)) = "" Then
        afBlankToZero = 0
    Else
        afBlankToZero = vValue
    End If
End Function


Class ParameterListLimited
'************************************************************************
'*  クラス名    : Class ParameterListLimited
'*  機能概要    : パラメータ化クエリのパラメータ情報リスト格納用クラス
'*  備考        : ParameterList（Rev 13.6.14）の機能限定版
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Private m_Idx, m_Dictionary, m_CommandTimeout
    
    Sub Class_Initialize()
        Set m_Dictionary = CreateObject("Scripting.Dictionary")
        m_Idx = 0
        m_CommandTimeout = 0
    End Sub
    
    Sub Class_Terminate()
        m_Dictionary.RemoveAll
    End Sub
    
    Public Sub AddVarchar(ByVal vValue, ByVal vLength)
        Set m_Dictionary.Item(m_Idx) = New ParameterInfoLimited
        Call m_Dictionary.Item(m_Idx).MakeVarchar("Param" & (m_Idx + 1), vLength, vValue)
        m_Idx = m_Idx + 1
    End Sub
    
    Public Sub AddNumeric(ByVal vValue, ByVal vTotalDigit, ByVal vDecDigit)
        Set m_Dictionary.Item(m_Idx) = New ParameterInfoLimited
        Call m_Dictionary.Item(m_Idx).MakeNumeric("Param" & (m_Idx + 1), vTotalDigit, vDecDigit, vValue)
        m_Idx = m_Idx + 1
    End Sub
    
    Public Function Count()
        Count = m_Dictionary.Count
    End Function
    
    Public Function GetValue(ByVal vIdx)
        GetValue = m_Dictionary.Item(vIdx).Value
    End Function
    
    Public Function CreateParameter(ByVal objCommand, ByVal vIdx)
        Set CreateParameter = m_Dictionary.Item(vIdx).CreateParameter(objCommand)
    End Function
    
End Class

Class ParameterInfoLimited
'************************************************************************
'*  クラス名    : Class ParameterInfoLimited
'*  機能概要    : パラメータ化クエリのパラメータ情報格納用クラス
'*  備考        : ParameterInfo（Rev 13.6.14）の機能限定版
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Private m_Name, m_Type, m_Size, m_Precision, m_NumericScale, m_Value
    
    Sub Class_Initialize()
    End Sub
    
    Sub Class_Terminate()
    End Sub
    
    Public Sub MakeVarchar(ByVal vName, ByVal vLength, ByVal vValue)
        m_Name = vName
        m_Type = 200        'DataTypeEnum.adVarChar
        m_Size = vLength
        m_Value = vValue
    End Sub
    
    Public Sub MakeNumeric(ByVal vName, ByVal vTotalDigit, ByVal vDecDigit, ByVal vValue)
        m_Name = vName
        m_Type = 131        'DataTypeEnum.adNumeric
        m_Size = 19         '固定値
        m_Value = vValue
        m_Precision = vTotalDigit
        m_NumericScale = vDecDigit
    End Sub
    
    Public Property Get Value()
        If IsEmpty(m_Value) Then
            Value = "Empty"
        Else
            If m_Type = 200 Then        'DataTypeEnum.adVarChar
                Value = "'" & m_Value & "'"
            Else
                Value = m_Value
            End If
        End If
    End Property
    
    Public Function CreateParameter(ByVal objCommand)
        Set CreateParameter = objCommand.CreateParameter(m_Name, m_Type, 1, m_Size, m_Value)
        If m_Type = 131 Then    'DataTypeEnum.adNumeric
            CreateParameter.Precision = m_Precision
            CreateParameter.NumericScale = m_NumericScale
        End If
    End Function
    
End Class

Sub asWriteSqlLog(ByVal vPlaceName, ByVal vSql, ByVal vParameterList, ByVal vstrErrorType)
'************************************************************************
'*  関数名      : Sub asWriteSqlLog
'*  機能概要    : SQL文字列のログ出力処理
'*  引数        : ByVal vPlaceName     : ログ出力箇所（"関数名(aspファイル名)"）(IN)
'*              : ByVal vSql           : SQL(IN)
'*              : ByVal vParameterList : ParameterListLimitedオブジェクト(IN)
'*              : ByVal vstrErrorType  : "Error"ｴﾗｰ;"Debug"ﾃﾞﾊﾞｯｸﾞ(IN)
'*  備考        : 
'*              : csOutputLogTxtはfood/common/putlog.aspの関数
'*  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
    Dim xSql
    Dim xPos
    Dim xIdx
    xSql = vSql
    If vParameterList.Count > 0 Then
        For xIdx = 0 To vParameterList.Count - 1
            xPos = InStr(xSql, "?")
            If xPos = 0 Then
                Exit For
            End If
            xSql = Left(xSql, xPos - 1) & vParameterList.GetValue(xIdx) & Mid(xSql, xPos + 1)
        Next
    End If
    Call csOutputLogTxt(Err.Number, vPlaceName & ":" & Err.Description & "【SQL】" & xSql, vstrErrorType, "PHP_cuterr")
End Sub
%>
