<%@ WebHandler Language="VB" Class="fileUpload" %>

Imports System
Imports System.Web

Public Class fileUpload : Implements IHttpHandler
    
    Dim myContext As HttpContext
    
    Public Sub ProcessRequest(ByVal context As HttpContext) Implements IHttpHandler.ProcessRequest
        myContext = context
        Try
            Dim uploads As HttpPostedFile = context.Request.Files("upload")
            Dim CKEditorFuncNum As String = context.Request("CKEditorFuncNum")
            Dim userID As String = context.Request.QueryString(C_QRY_USERID)
            
            Dim directory As String = userID
            Dim file As String = System.IO.Path.GetFileName(uploads.FileName)
            Dim extension As String = IO.Path.GetExtension(file).ToLower()
            Dim filename As String = Guid.NewGuid().ToString & extension
            
            Dim filePath As String = context.Server.MapPath(modUtil.GetSettings(C_KEY_IMAGE_ROOT_TEMP_PATH))
            
            'ファイルの配置場所
            Dim sFileFullPath As String = IO.Path.Combine({filePath, directory, filename})
            
            If Not IO.Directory.Exists(IO.Path.Combine(filePath, directory)) Then
                IO.Directory.CreateDirectory(IO.Path.Combine(filePath, directory))
            End If
            
            'ファイルアップロード処理
            uploads.SaveAs(sFileFullPath)            
            
            Dim url As String = context.Request.ApplicationPath _
                                & String.Format("/ckeditor/plugins/fileSelect/fileSelect.ashx?" _
                                                & C_QRY_USERID & "={0}&" & C_QRY_FILENAME & "={1}&" _
                                                & C_QRY_TEMPFLG & "=" & C_Flg_ON,
                                                {userID, HttpUtility.UrlEncode(filename)})
            
            context.Response.Write("<script>window.parent.CKEDITOR.tools.callFunction(""" & CKEditorFuncNum + """, """ & url & """);</script>")

        Catch ex As Exception
            LogTextWrite(C_LOGKB_ERROR, "fileUpload", ex.ToString)
        End Try
        context.Response.End()
    End Sub
    
    Public ReadOnly Property IsReusable() As Boolean Implements IHttpHandler.IsReusable
        Get
            Return False
        End Get
    End Property
    
#Region " ログ出力(ファイル/テーブル)関連 "
    ''' <summary>
    ''' ログ出力
    ''' </summary>
    ''' <param name="psLogKB"></param>
    ''' <param name="psSyoriId"></param>
    ''' <param name="psLogMsg"></param>
    ''' <remarks></remarks>
    Public Sub LogTextWrite(ByVal psLogKB As String, _
                            ByVal psSyoriId As String, _
                            ByVal psLogMsg As String)
        Try
            Dim TimeSec As String
            Dim TimeMs As String
            Dim sLogHeader As String
            Dim sLogHeader2 As String
            Dim sLogFileName As String
            Dim Fs As IO.FileStream = Nothing
            Dim Sw As IO.StreamWriter = Nothing
            Dim sLogPath As String = myContext.Server.MapPath(C_LOG_PATH)

            'DEBUGログフラグOFF時は、DEBUGログ出力しない
            If ConfigurationManager.AppSettings(C_KEY_DEBUG_LOG_FG).ToString() = "" Or _
               ConfigurationManager.AppSettings(C_KEY_DEBUG_LOG_FG).ToString() = "0" Then
                If psLogKB = C_LOGKB_DEBUG Then
                    Exit Sub
                End If
            End If

            'ファイル名（日付）
            sLogFileName = Now().ToString("yyyyMMdd") + ".txt"

            '表示時刻取得
            TimeSec = DateAndTime.Timer.ToString
            TimeMs = Format((Val(TimeSec) - Int(Val(TimeSec))) * 1000, "000")

            'ヘッダ部分の整形
            sLogHeader = Now & "." & TimeMs & " " & psLogKB & " " & modUtil.Sys_Kbn & " " & psSyoriId

            'ログヘッダ２情報保持
            sLogHeader2 = "(IP:" & myContext.Request.UserHostAddress & ")" _
                        & "(User:" & myContext.Request.LogonUserIdentity.Name & ")" _
                        & "(Page:" & myContext.Request.Url.PathAndQuery & ")"

            'ファイル書き込み処理
            Try
                'ディレクトリが存在しない場合は作成
                If Not IO.Directory.Exists(sLogPath) Then
                    IO.Directory.CreateDirectory(sLogPath)
                End If
                Fs = New IO.FileStream(sLogPath & "\" & sLogFileName, IO.FileMode.Append)
                Sw = New IO.StreamWriter(Fs)

                '書き込み
                Sw.WriteLine("")
                Sw.WriteLine(sLogHeader)
                Sw.WriteLine(sLogHeader2)
                Sw.WriteLine(psLogMsg)

                'クローズ
                Sw.Close()
                Fs.Close()
            Finally
                If Not (Sw Is Nothing) Then
                    Sw.Dispose()
                End If
                If Not (Fs Is Nothing) Then
                    Fs.Dispose()
                End If
            End Try

        Catch ex As Exception
            '例外は無視
        End Try
    End Sub
#End Region
End Class