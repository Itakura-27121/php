<%@ WebHandler Language="VB" Class="DocumentLocalFile" %>

Imports System
Imports System.Web

Public Class DocumentLocalFile : Implements IHttpHandler
    
    Dim myContext As HttpContext
    
    Public Sub ProcessRequest(ByVal context As HttpContext) Implements IHttpHandler.ProcessRequest
        
        myContext = context
        Try
            'パラメータを読み込む
            Dim fileName As String = context.Request.QueryString(C_QRY_FILENAME)
            Dim kanriNo As String = context.Request.QueryString(C_QRY_KANRINO)
            Dim uid As String = context.Request.QueryString(C_QRY_USERID)
            Dim kari As String = context.Request.QueryString(C_QRY_TEMPFLG)
            
            Dim directory As String = kanriNo
            Dim extension As String = IO.Path.GetExtension(fileName).ToLower()
            Dim filePath As String = context.Server.MapPath(modUtil.GetSettings(C_KEY_IMAGE_ROOT_PATH))
            
            Select Case extension
                Case ".jpg", ".jpeg"
                    context.Response.ContentType = "image/jpeg"
                Case ".gif"
                    context.Response.ContentType = "image/gif"
                Case ".png"
                    context.Response.ContentType = "image/png"
            End Select
            
            '仮フラグが存在する場合は、一時フォルダより取得する
            If String.IsNullOrEmpty(kari) = False AndAlso kari.Equals(C_Flg_ON) Then
                filePath = context.Server.MapPath(modUtil.GetSettings(C_KEY_IMAGE_ROOT_TEMP_PATH))
                directory = uid
                'フルパスを取得する
                Dim sFileFullPath As String = IO.Path.Combine({filePath, directory, fileName})
            
                If Not IO.File.Exists(sFileFullPath) Then
                    Throw New Exception("ファイルが存在しません")
                End If
            
                '画像ファイルを読み込んでレスポンスに設定する
                Using sr As IO.BinaryReader = New IO.BinaryReader(New IO.FileStream(sFileFullPath, IO.FileMode.Open))
                    context.Response.BinaryWrite(sr.ReadBytes(sr.BaseStream.Length))
                End Using
            Else
                'DBより取得する
                Dim comLib As New clsComLib(Nothing, context, "DocumentLocalFile")
                
                Dim cmd As Data.SqlClient.SqlCommand = Nothing
                Dim reader As Data.SqlClient.SqlDataReader = Nothing
                
                Dim sSqlLog As String = ""
                
                Dim sErrMsg As String = ""
                Try
                    'DB接続
                    If Not comLib.SqlConOpen(sErrMsg) Then
                        Throw New Exception(sErrMsg)
                    End If
                    
                    Dim sql As String = comLib.ReadSql(C_SQL_FILE, "SELECT_FAQ_IMAGES")
                    cmd = comLib.SqlCon.CreateCommand
                    cmd.CommandText = sql
                    cmd.Parameters.Add("@P_FILE_KEY", Data.SqlDbType.VarChar).Value = fileName
                    'ログ
                    Call CreateSqlLog(cmd, "DocumentLocalFile")
                    
                    '画像データ取得
                    reader = cmd.ExecuteReader
                    If reader.HasRows Then
                        If reader.Read() Then
                            context.Response.BinaryWrite(reader("IMG_DATA"))
                        End If
                    End If
                    
                Catch sex As Data.SqlClient.SqlException
                    LogTextWrite(C_LOGKB_ERROR, "DocumentLocalFile", sex.Message & " " & sSqlLog)
                    
                    Throw
                Finally
                    If Not IsNothing(reader) Then
                        reader.Close()
                        reader.Dispose()
                    End If
                    If Not IsNothing(cmd) Then
                        cmd.Dispose()
                    End If
                    '切断
                    comLib.SqlConClose()
                    
                End Try
            End If
            ’エラーが発生
            context.Response.End()
        Catch ex As Threading.ThreadAbortException
            ’何もしない
        Catch ex As Exception
            'エラー画像
            LogTextWrite(C_LOGKB_ERROR, "DocumentLocalFile", ex.ToString)
            Try
                'エラー画像を取得し返却する
                Dim errFileName As String = context.Request.ApplicationPath & "/ckeditor/plugins/image/images/noimage.png"
                Using eSr As New IO.BinaryReader(New IO.FileStream(errFileName, IO.FileMode.Open))
                    context.Response.ContentType = "image/png"
                    context.Response.BinaryWrite(eSr.ReadBytes(eSr.BaseStream.Length))
                End Using
            Catch ex2 As Exception
                'エラー画像処理でエラーが発生してもなにもしない
                LogTextWrite(C_LOGKB_ERROR, "DocumentLocalFile", "エラー画像処理にて失敗しました。\n" & ex2.ToString)
            End Try
        End Try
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

#Region " SQLエラーログを作成 "
    ''' <summary>
    ''' SQLエラーログを作成
    ''' </summary>
    ''' <param name="cmd">SQLコマンド</param>
    ''' <param name="pLabel"></param>
    ''' <param name="pDbglLvl"></param>
    ''' <returns>SQL</returns>
    Public Function CreateSqlLog(ByVal cmd As Data.SqlClient.SqlCommand, _
                                 ByVal pLabel As String, _
                                 Optional ByVal pDbglLvl As String = "") As String

        Dim sLogBulid As New StringBuilder()
        Dim iCnt As Integer
        Dim sDebugFg As String = ConfigurationManager.AppSettings(C_KEY_DEBUG_LOG_FG).ToString

        sLogBulid.Append(vbCrLf & "<SQL>" & vbCrLf)
        sLogBulid.Append(cmd.CommandText.ToString & vbCrLf)

        If cmd.Parameters.Count > 0 Then
            sLogBulid.Append("" & vbCrLf)
            sLogBulid.Append("<Parameters>" & vbCrLf)
            For iCnt = 0 To cmd.Parameters.Count - 1
                sLogBulid.Append(cmd.Parameters(iCnt).ParameterName.ToString & ":" & cmd.Parameters(iCnt).Value.ToString & vbCrLf)
            Next
        End If
        If sDebugFg <> "" And sDebugFg <> "0" Then
            If pDbglLvl = "" Or pDbglLvl <= sDebugFg Then
                LogTextWrite(C_LOGKB_DEBUG, pLabel, sLogBulid.ToString)
            End If
        End If
        CreateSqlLog = sLogBulid.ToString

    End Function
#End Region
End Class