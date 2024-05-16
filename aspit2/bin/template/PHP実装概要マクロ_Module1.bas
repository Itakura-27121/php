Option Explicit
'************************************************************************
'*  モジュール名: Module1
'*  機能概要    : コード自動生成のためのモジュール
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.19  PHP実装概要Rev1_2で画面形式列を追加 by 吉村
'*              : Rev 19.5.23  PHP実装概要Rev1_2_1で無限スクロール一部対応など by 吉村
'*              : Rev 19.10.21 処理区分「loadUploadXxx」追加対応 by 川村
'*              : Rev 20.3.13  入力必須項目「製造者」追加対応 川村
'*              : Rev 20.3.18  処理区分「kickExePreviewXxx」「previewFileXxx」追加対応 by 川村
'************************************************************************

'○シート名
Const SHEET_NAME = "PHP実装概要"

'○セル
'・テンプレートフォルダ
Const CELL_TEMPLATE_FOLDER = "C10"
'・TFSのaspit2フォルダ
Const CELL_ASPIT2_FOLDER = "C11"
'・案件
Const CELL_ANKEN = "C12"
'・Revision
Const CELL_REVISION = "C13"
'・製造者
Const CELL_CODER = "C14"

'○列番号
'・ID＆END（Ａ列）
Const COL_ID_END = 1
'・画面名（Ｃ列）
Const COL_PROGRAM_NAME = 3
'・サブ画面名・処理名（Ｄ列）
Const COL_ACTION_NAME = 4
'・モジュール名（Ｇ列）
Const COL_MODULE_NAME = 7
'・ProgramId（Ｈ列）
Const COL_PROGRAM_ID = 8
'・スマホ専用（Ｉ列）
Const COL_SMARTPHONE = 9
'・タブレット専用（Ｊ列）
Const COL_TABLET = 10
'・画面形式（Ｌ列）
Const COL_SCREEN_FORMAT = 12
'・メソッド名（Ｍ列）
Const COL_METHOD_NAME = 13

'・テンプレートフォルダ
Private apTemplateFolder As String
'・GitのPHPフォルダ配下のaspit2フォルダ
Private apAspit2Folder As String
'・案件
Private apAnken As String
'・Revision
Private apRevision As String
'・製造者
Private apCoder As String

'CTPファイルの出力先タイプ
Private Enum CtpType
    Normal = 0
    Smartphone = 1
    Tablet = 2
End Enum

'************************************************************************
'*  関数名      : Sub コード自動生成()
'*  機能概要    : シート「PHP実装概要」の内容を元にPHPのソースコードを自動生成する
'*  引数        : 無し
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 20.3.13  入力必須項目「製造者」追加対応 川村
'************************************************************************
Sub コード自動生成()
    '・「PHP実装概要」シート
    Dim xSheet As Worksheet
    '・ProgramId単位の情報のコレクション
    Dim xDataInfoCollection As Collection
    '・ﾓｼﾞｭｰﾙ名
    Dim xModuleName As String
    '・ProgramId
    Dim xProgramId As String
    '・画面名
    Dim xProgramName As String
    '・画面形式
    Dim xScreenFormat As String
    '・スマホ専用
    Dim xSmartphone As String
    '・タブレット専用
    Dim xTablet As String
    '・ﾒｿｯﾄﾞ名
    Dim xMethodName As String
    '・処理名
    Dim xActionName As String
    '一時変数
    Dim xRow As Integer
    Dim xDataInfo As DataInfo
    Dim xIsDataRow As Boolean
    
On Error GoTo ErrorLogic
    
    Set xSheet = ThisWorkbook.Worksheets(SHEET_NAME)
    
    '基本５項目の取得
    apTemplateFolder = xSheet.Range(CELL_TEMPLATE_FOLDER)
    apAspit2Folder = xSheet.Range(CELL_ASPIT2_FOLDER)
    apAnken = xSheet.Range(CELL_ANKEN)
    apRevision = xSheet.Range(CELL_REVISION)
    apCoder = xSheet.Range(CELL_CODER)
    
    '表から、コード自動生成の為の情報を収集・ココカラ
    Set xDataInfoCollection = New Collection
    Set xDataInfo = Nothing
    xRow = 1
    xIsDataRow = False
    Do While True
        If xSheet.Cells(xRow, COL_ID_END).Value = "END" Then
            xIsDataRow = False
            Exit Do
        End If
        
        If xIsDataRow Then
            xProgramId = LCase(xSheet.Cells(xRow, COL_PROGRAM_ID).Value)
            xProgramName = xSheet.Cells(xRow, COL_PROGRAM_NAME).Value
            xScreenFormat = xSheet.Cells(xRow, COL_SCREEN_FORMAT).Value
            If xProgramId <> "" Then
                If xDataInfo Is Nothing Then
                    xModuleName = xSheet.Cells(xRow, COL_MODULE_NAME).Value
                    xSmartphone = xSheet.Cells(xRow, COL_SMARTPHONE).Value
                    xTablet = xSheet.Cells(xRow, COL_TABLET).Value
                    Set xDataInfo = New DataInfo
                    Call xDataInfo.Initialize(xModuleName, xProgramId, xProgramName, xScreenFormat, xSmartphone, xTablet)
                    xDataInfoCollection.Add xDataInfo
                ElseIf xProgramId <> xDataInfo.ProgramId Then
                    Set xDataInfo = New DataInfo
                    If xSheet.Cells(xRow, COL_MODULE_NAME).Value <> "" Then
                        xModuleName = xSheet.Cells(xRow, COL_MODULE_NAME).Value
                    End If
                    If xSheet.Cells(xRow, COL_SMARTPHONE).Value <> "" Then
                        xSmartphone = xSheet.Cells(xRow, COL_SMARTPHONE).Value
                    End If
                    If xSheet.Cells(xRow, COL_TABLET).Value <> "" Then
                        xTablet = xSheet.Cells(xRow, COL_TABLET).Value
                    End If
                    Call xDataInfo.Initialize(xModuleName, xProgramId, xProgramName, xScreenFormat, xSmartphone, xTablet)
                    xDataInfoCollection.Add xDataInfo
                End If
            End If
            xMethodName = xSheet.Cells(xRow, COL_METHOD_NAME).Value
            xActionName = xSheet.Cells(xRow, COL_ACTION_NAME).Value
            If xMethodName <> "" And Not xDataInfo Is Nothing Then
                Call xDataInfo.AddMethod(xMethodName, xActionName)
            End If
            
        End If
        
        If xSheet.Cells(xRow, COL_ID_END).Value = "ID" Then
            xIsDataRow = True
        End If
        
        xRow = xRow + 1
    Loop
    '表から、コード自動生成の為の情報を収集・ココマデ
    
    
    For Each xDataInfo In xDataInfoCollection
        'コード自動生成作業の開始
        Call ProgramId単位コード自動生成(xDataInfo)
    Next
    Set xDataInfo = Nothing
    
    MsgBox "コード自動生成を行いました"
    Exit Sub
ErrorLogic:
    MsgBox "エラーが発生しました：" & Err.Description, vbExclamation
End Sub

'************************************************************************
'*  関数名      : Private Sub ProgramId単位コード自動生成()
'*  機能概要    : ProgramId単位のコード自動生成処理
'*  引数        : ByVal vDataInfo : ProgramId単位の情報
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Private Sub ProgramId単位コード自動生成(ByVal vDataInfo As DataInfo)
    Dim xMethodName As Variant
    
    '・Txx999Controller.php
    Call CreateControllerFile(vDataInfo)
    
    '・Txx999Dao.php
    Call CreateDaoFile(vDataInfo)

    '・methodName.ctp
    For Each xMethodName In vDataInfo.CtpMethodNameCollection
        Call CreateCtpFile(vDataInfo, xMethodName, CtpType.Normal)
    Next

    '・error.ctp
    Call CreateErrorCtpFile(vDataInfo, CtpType.Normal)

    '・Txx999.css
    Call CreateCSSFile(vDataInfo)

    '・Txx999.js
    Call CreateJSFile(vDataInfo)

    If vDataInfo.RequireSmartphone Then
        '・methodName.ctp
        For Each xMethodName In vDataInfo.CtpMethodNameCollection
            Call CreateCtpFile(vDataInfo, xMethodName, CtpType.Smartphone)
        Next

        '・error.ctp
        Call CreateErrorCtpFile(vDataInfo, CtpType.Smartphone)
    End If

    If vDataInfo.RequireTablet Then
        '・methodName.ctp
        For Each xMethodName In vDataInfo.CtpMethodNameCollection
            Call CreateCtpFile(vDataInfo, xMethodName, CtpType.Tablet)
        Next

        '・error.ctp
        Call CreateErrorCtpFile(vDataInfo, CtpType.Tablet)
    End If

End Sub

'************************************************************************
'*  関数名      : Private Sub CreateControllerFile()
'*  機能概要    : Txx999Controller.php の生成
'*  引数        : ByVal vDataInfo : ProgramId単位の情報
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.13  "{ActionName}"の置換を追加 by 吉村
'*              : Rev 19.3.19  画面形式列の追加に対応 by 吉村
'*              : Rev 19.10.21 処理区分「loadUploadXxx」追加対応 by 川村
'*              : Rev 20.3.18  処理区分「kickExePreviewXxx」「previewFileXxx」追加対応 by 川村
'************************************************************************
Private Sub CreateControllerFile(ByVal vDataInfo As DataInfo)
    Dim xSourceFile As String
    Dim xBuffer As String
    Dim xBufferOfJsUrl As String
    Dim xBufferOfMethod As String
    Dim xBufferOfTemp As String
    Dim xDestPath As String
    Dim xDestFolder As String
    Dim xMethodName As Variant
    Dim xMethodType As String
    Dim xSourceMethodType As String
    
    '○内容の作成
    '・まずは元ファイル読み取り
    xBuffer = 元ファイル読み取り(apTemplateFolder & "\Controller.php")
    '・JavaScript向けURL設定用の準備
    xBufferOfJsUrl = ""
    For Each xMethodName In vDataInfo.MethodNameCollection
        Select Case vDataInfo.GetMethodType(xMethodName)
        Case "load", "loadLayer", "loadHistoryLayer", "loadUpload", "loadUploadLayer", "update", "insert", "delete", "preview", "kickExe", "kickExePreview", "kickExeDownload", "wait", "waitPreview", "waitDownload", "waitUpload", "get", "uploadForm"
            xBufferOfJsUrl = xBufferOfJsUrl & "            $this->addJsUrlParameter('URL_" & ConvertToSnakeCase(xMethodName, True) & "', '{programId}', '" & xMethodName & "');" & vbLf
        Case Else
        End Select
        If vDataInfo.GetMethodType(xMethodName) = "load" And vDataInfo.ScreenFormat = "検索-明細" Then
            xBufferOfJsUrl = xBufferOfJsUrl & "            $this->addJsUrlParameter('URL_" & ConvertToSnakeCase(xMethodName, True) & "_FOR_APPEND', '{programId}', '" & xMethodName & "ForAppend');" & vbLf
        End If
    Next
    '・実装メソッドに合わせた内容を差し込み
    xBufferOfMethod = ""
    For Each xMethodName In vDataInfo.MethodNameCollection
        xMethodType = vDataInfo.GetMethodType(xMethodName)
        xSourceMethodType = xMethodType
        If vDataInfo.ScreenFormat = "単一" Then
            If xMethodType = "index" Then
                xSourceMethodType = "index_single"
            ElseIf xMethodType = "load" Then
                If InStr(xMethodName, "loadConfirm") = 1 Then
                    xSourceMethodType = "loadConfirm_single"
                Else
                    xSourceMethodType = "load_single"
                End If
            ElseIf xMethodType = "update" Then
                xSourceMethodType = "update_single"
            End If
        End If
        xSourceFile = "Controller_" & xSourceMethodType & ".php"
        xBufferOfTemp = 元ファイル読み取り(apTemplateFolder & "\" & xSourceFile)
        xBufferOfTemp = Replace(xBufferOfTemp, "{methodName}", xMethodName)
        xBufferOfTemp = Replace(xBufferOfTemp, "{ActionName}", vDataInfo.GetActionName(xMethodName))
        xBufferOfMethod = xBufferOfMethod & xBufferOfTemp
    Next
    xBufferOfMethod = Replace(xBufferOfMethod, "{addJsUrlParameter}", xBufferOfJsUrl)
    xBuffer = Replace(xBuffer, "{methodList}", xBufferOfMethod)
    '・置換用キーワードの文字列置換
    xBuffer = 置換用キーワードの文字列置換(xBuffer, vDataInfo)
    
    
    '○出力
    '出力先パスの例：aspit2\src\Controller\Food\Hacchu\Thf100Controller.php
    xDestPath = Replace(Replace(apAspit2Folder & "\src\Controller\Food\{Module}\{ProgramId}Controller.php", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId)
    With CreateObject("Scripting.FileSystemObject")
        xDestFolder = .GetParentFolderName(xDestPath)
    End With
    
    Call 一括フォルダ作成(xDestFolder)
    
    '配置先へ書き込み
    Call ファイル出力(xDestPath, xBuffer)
End Sub

'************************************************************************
'*  関数名      : Private Sub CreateDaoFile()
'*  機能概要    : Txx999Dao.php の生成
'*  引数        : ByVal vDataInfo : ProgramId単位の情報
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Private Sub CreateDaoFile(ByVal vDataInfo As DataInfo)
    Dim xBuffer As String
    Dim xDestPath As String
    Dim xDestFolder As String
    
    '○内容の作成
    '・まずは元ファイル読み取り
    xBuffer = 元ファイル読み取り(apTemplateFolder & "\Dao.php")
    '・置換用キーワードの文字列置換
    xBuffer = 置換用キーワードの文字列置換(xBuffer, vDataInfo)
    
    
    '○出力
    '出力先パスの例：aspit2\src\Controller\Food\Hacchu\Dao\Thf100Dao.php
    xDestPath = Replace(Replace(apAspit2Folder & "\src\Controller\Food\{Module}\Dao\{ProgramId}Dao.php", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId)
    With CreateObject("Scripting.FileSystemObject")
        xDestFolder = .GetParentFolderName(xDestPath)
    End With
    
    Call 一括フォルダ作成(xDestFolder)
    
    '配置先へ書き込み
    Call ファイル出力(xDestPath, xBuffer)
End Sub

'************************************************************************
'*  関数名      : Private Sub CreateCtpFile()
'*  機能概要    : methodName.ctp の生成
'*  引数        : ByVal vDataInfo   : ProgramId単位の情報
'*              : ByVal vMethodName : メソッド名
'*              : ByVal vCtpType    : 出力先タイプ
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.14  "{ActionName}"の置換を追加 by 吉村
'*              : Rev 19.3.19  画面形式列の追加に対応 by 吉村
'*              : Rev 19.5.23  無限スクロール対応など by 吉村
'*              : Rev 20.3.18  処理区分「kickExePreviewXxx」「previewFileXxx」追加対応 by 川村
'************************************************************************
Private Sub CreateCtpFile(ByVal vDataInfo As DataInfo, ByVal vMethodName As String, ByVal vCtpType As CtpType)
    Dim xMethodType As String
    Dim xSourceMethodType As String
    Dim xSourceFile As String
    Dim xBuffer As String
    Dim xBufferOfCommandListLeft As String
    Dim xBufferOfCommandListRight As String
    Dim xBufferOfDummyButtons As String
    Dim xBufferOfGotoForms As String
    Dim xBufferOfDownloadForms As String
    Dim xGoto As String
    Dim xTmpMethodName As Variant
    Dim xTmpMethodType As String
    Dim xDestPath As String
    Dim xDestFolder As String
    Dim xFileName As String
    
    '○内容の作成
    '・まずは元ファイル読み取り
    xMethodType = vDataInfo.GetMethodType(vMethodName)
    xSourceMethodType = xMethodType
    If vDataInfo.ScreenFormat = "単一" Then
        If xMethodType = "index" Then
            xSourceMethodType = "index_single"
        ElseIf xMethodType = "load" Then
            If InStr(vMethodName, "loadConfirm") = 1 Then
                xSourceMethodType = "loadConfirm_single"
            Else
                xSourceMethodType = "load_single"
            End If
        End If
    End If
    Select Case vCtpType
    Case CtpType.Normal, CtpType.Tablet
        xSourceFile = xSourceMethodType & ".ctp"
    Case CtpType.Smartphone
        xSourceFile = "Smartphone_" & xSourceMethodType & ".ctp"
    End Select
    xBuffer = 元ファイル読み取り(apTemplateFolder & "\" & xSourceFile)
    If xMethodType = "index" Then
        '・動作確認のためのダミーボタン用の準備など
        xBufferOfCommandListLeft = ""
        xBufferOfCommandListRight = ""
        xBufferOfDummyButtons = ""
        xBufferOfGotoForms = ""
        xBufferOfDownloadForms = ""
        
        '事前調査
        Dim xLoadConfirmMethodName As String
        Dim xLoadLayerMethodName As String
        Dim xLoadHistoryLayerMethodName As String
        Dim xLoadUploadLayerMethodName As String
        Dim xUpdateMethodName As String
        Dim xPreviewMethodName As String
        Dim xKickExeMethodName As String
        Dim xKickExePreviewMethodName As String
        Dim xKickExeDownloadMethodName As String
        Dim xGotoMethodName As String
        Dim xOpenWindowMethodName As String
        xLoadConfirmMethodName = ""
        xLoadLayerMethodName = ""
        xLoadHistoryLayerMethodName = ""
        xLoadUploadLayerMethodName = ""
        xUpdateMethodName = ""
        xPreviewMethodName = ""
        xKickExeMethodName = ""
        xKickExePreviewMethodName = ""
        xKickExeDownloadMethodName = ""
        xGotoMethodName = ""
        xOpenWindowMethodName = ""
        For Each xTmpMethodName In vDataInfo.JsMethodNameCollection
            xTmpMethodType = vDataInfo.GetMethodType(xTmpMethodName)
            If xLoadConfirmMethodName = "" And vDataInfo.ScreenFormat = "単一" Then
                If InStr(xTmpMethodName, "loadConfirm") = 1 Then
                    xLoadConfirmMethodName = xTmpMethodName
                End If
            End If
            If xLoadLayerMethodName = "" Then
                If xTmpMethodType = "loadLayer" Then
                    xLoadLayerMethodName = xTmpMethodName
                End If
            End If
            If xLoadHistoryLayerMethodName = "" Then
                If xTmpMethodType = "loadHistoryLayer" Then
                    xLoadHistoryLayerMethodName = xTmpMethodName
                End If
            End If
            If xLoadUploadLayerMethodName = "" Then
                If xTmpMethodType = "loadUploadLayer" Then
                    xLoadUploadLayerMethodName = xTmpMethodName
                End If
            End If
            If xUpdateMethodName = "" Then
                If xTmpMethodType = "update" Then
                    xUpdateMethodName = xTmpMethodName
                End If
            End If
            If xPreviewMethodName = "" Then
                If xTmpMethodType = "preview" Then
                    xPreviewMethodName = xTmpMethodName
                End If
            End If
            If xKickExeMethodName = "" Then
                If xTmpMethodType = "kickExe" Then
                    xKickExeMethodName = xTmpMethodName
                End If
            End If
            If xKickExePreviewMethodName = "" Then
                If xTmpMethodType = "kickExePreview" Then
                    xKickExePreviewMethodName = xTmpMethodName
                End If
            End If
            If xKickExeDownloadMethodName = "" Then
                If xTmpMethodType = "kickExeDownload" Then
                    xKickExeDownloadMethodName = xTmpMethodName
                End If
            End If
            If xGotoMethodName = "" Then
                If xTmpMethodType = "goto" Then
                    xGotoMethodName = xTmpMethodName
                End If
            End If
            If xOpenWindowMethodName = "" Then
                If xTmpMethodType = "openWindow" Then
                    xOpenWindowMethodName = xTmpMethodName
                End If
            End If
        Next
        If xLoadLayerMethodName > "" Then
            xBufferOfCommandListLeft = xBufferOfCommandListLeft & "<li id=""command" & Capitalize(xLoadLayerMethodName) & """ class=""text-button command-button display-none"">レイヤ<br>表示</li>" & vbLf
        End If
        If xPreviewMethodName > "" Then
            xBufferOfCommandListLeft = xBufferOfCommandListLeft & "<li id=""command" & Capitalize(xPreviewMethodName) & """ class=""text-button command-button display-none"">プレビュー</li>" & vbLf
        End If
        If xKickExePreviewMethodName > "" Then
            xBufferOfCommandListLeft = xBufferOfCommandListLeft & "<li id=""command" & Capitalize(xKickExePreviewMethodName) & """ class=""text-button command-button display-none"">プレビュー<br>EXE起動</li>" & vbLf
        End If
        If xKickExeMethodName > "" Then
            xBufferOfCommandListLeft = xBufferOfCommandListLeft & "<li id=""command" & Capitalize(xKickExeMethodName) & """ class=""text-button command-button display-none"">EXE起動</li>" & vbLf
        End If
        If xGotoMethodName > "" Then
            xBufferOfCommandListLeft = xBufferOfCommandListLeft & "<li id=""command" & Capitalize(xGotoMethodName) & """ class=""text-button command-button display-none"">画面遷移</li>" & vbLf
        End If
        If xOpenWindowMethodName > "" Then
            xBufferOfCommandListLeft = xBufferOfCommandListLeft & "<li id=""command" & Capitalize(xOpenWindowMethodName) & """ class=""text-button command-button display-none"">ポップ<br>アップ</li>" & vbLf
        End If
        If xLoadConfirmMethodName > "" Then
            xBufferOfCommandListRight = xBufferOfCommandListRight & "<li id=""command" & Capitalize(xLoadConfirmMethodName) & """ class=""text-button command-button command-important display-none"">確認</li>" & vbLf
        End If
        If xUpdateMethodName > "" Then
            xBufferOfCommandListRight = xBufferOfCommandListRight & "<li id=""command" & Capitalize(xUpdateMethodName) & """ class=""text-button command-button command-important display-none"">更新</li>" & vbLf
        End If
        If xKickExeDownloadMethodName > "" Then
            xBufferOfCommandListRight = xBufferOfCommandListRight & "<li id=""command" & Capitalize(xKickExeDownloadMethodName) & """ class=""text-button command-button display-none"">ダウン<br>ロード</li>" & vbLf
        End If
        If xLoadUploadLayerMethodName > "" Then
            xBufferOfCommandListRight = xBufferOfCommandListRight & "<li id=""command" & Capitalize(xLoadUploadLayerMethodName) & """ class=""text-button command-button display-none"">アップ<br>ロード</li>" & vbLf
        End If
        If xLoadHistoryLayerMethodName > "" Then
            xBufferOfCommandListRight = xBufferOfCommandListRight & "<li id=""command" & Capitalize(xLoadHistoryLayerMethodName) & """ class=""text-button command-button display-none"">履歴<br>レイヤ</li>" & vbLf
        End If
        
        '・ダミーボタンなど
        For Each xTmpMethodName In vDataInfo.JsMethodNameCollection
            xTmpMethodType = vDataInfo.GetMethodType(xTmpMethodName)
            Select Case xTmpMethodType
            Case "load", "loadLayer", "loadHistoryLayer", "loadUploadLayer", "preview", "kickExe", "kickExePreview", "kickExeDownload", "get", "goto", "openWindow"
                xBufferOfDummyButtons = xBufferOfDummyButtons & "    <input type=""button"" id=""dummy_" & xTmpMethodName & """ value=""" & xTmpMethodName & """>" & vbLf
            End Select
            If xTmpMethodType = "goto" Then
                xGoto = Replace(xTmpMethodName, "goto", "")
                xBufferOfGotoForms = xBufferOfGotoForms & "<?= $this->AspitFood->formCreate(NULL, ['id' => '" & xTmpMethodName & "Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => '" & xGoto & "', '_base' => false])]); ?>" & vbLf
                xBufferOfGotoForms = xBufferOfGotoForms & "<?= $this->AspitFood->formEnd(); ?>" & vbLf
            End If
            If xTmpMethodType = "openWindow" Then
                xGoto = Replace(xTmpMethodName, "openWindow", "")
                xBufferOfGotoForms = xBufferOfGotoForms & "<?= $this->AspitFood->formCreate(NULL, ['id' => '" & xTmpMethodName & "Form', 'type' => 'post', 'target' => 'window" & xGoto & "', 'url' => $this->Url->build(['controller' => '" & xGoto & "', '_base' => false])]); ?>" & vbLf
                xBufferOfGotoForms = xBufferOfGotoForms & "<input type=""hidden"" name=""popup"" value=""1"">" & vbLf
                xBufferOfGotoForms = xBufferOfGotoForms & "<?= $this->AspitFood->formEnd(); ?>" & vbLf
            End If
            If xTmpMethodType = "download" Then
                xBufferOfDownloadForms = xBufferOfDownloadForms & "<?= $this->AspitFood->formCreate(NULL, ['id' => '" & xTmpMethodName & "Form', 'type' => 'post', 'url' => $this->Url->build(['action' => '" & xTmpMethodName & "', '_base' => false])]); ?>" & vbLf
                xBufferOfDownloadForms = xBufferOfDownloadForms & "<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>" & vbLf
                xBufferOfDownloadForms = xBufferOfDownloadForms & "<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>" & vbLf
                xBufferOfDownloadForms = xBufferOfDownloadForms & "<?= $this->AspitFood->formEnd(); ?>" & vbLf
            End If
        Next
        xBuffer = Replace(xBuffer, "{CommandListLeft}", xBufferOfCommandListLeft)
        xBuffer = Replace(xBuffer, "{CommandListRight}", xBufferOfCommandListRight)
        xBuffer = Replace(xBuffer, "{dummyButtons}", xBufferOfDummyButtons)
        xBuffer = Replace(xBuffer, "{gotoForms}", xBufferOfGotoForms)
        xBuffer = Replace(xBuffer, "{downloadForms}", xBufferOfDownloadForms)
    End If
    xBuffer = Replace(xBuffer, "{methodName}", vMethodName)
    xBuffer = Replace(xBuffer, "{method_name}", ConvertToSnakeCase(vMethodName, False))
    xBuffer = Replace(xBuffer, "{ActionName}", vDataInfo.GetActionName(vMethodName))
    '・置換用キーワードの文字列置換
    xBuffer = 置換用キーワードの文字列置換(xBuffer, vDataInfo)
    
    
    '○出力
    xFileName = ConvertToSnakeCase(vMethodName, False)
    Select Case vCtpType
    Case CtpType.Normal
        '出力先パスの例：aspit2\src\Template\Food\Hacchu\Thf100\index.ctp
        xDestPath = Replace(Replace(Replace(apAspit2Folder & "\src\Template\Food\{Module}\{ProgramId}\{MethodName}.ctp", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId), "{MethodName}", xFileName)
    Case CtpType.Smartphone
        '出力先パスの例：aspit2\plugins\Smartphone\src\Template\Food\Hacchu\Thf100\index.ctp
        xDestPath = Replace(Replace(Replace(apAspit2Folder & "\plugins\Smartphone\src\Template\Food\{Module}\{ProgramId}\{MethodName}.ctp", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId), "{MethodName}", xFileName)
    Case CtpType.Tablet
        '出力先パスの例：aspit2\plugins\Tablet\src\Template\Food\Hacchu\Thf100\index.ctp
        xDestPath = Replace(Replace(Replace(apAspit2Folder & "\plugins\Tablet\src\Template\Food\{Module}\{ProgramId}\{MethodName}.ctp", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId), "{MethodName}", xFileName)
    End Select
    With CreateObject("Scripting.FileSystemObject")
        xDestFolder = .GetParentFolderName(xDestPath)
    End With
    
    Call 一括フォルダ作成(xDestFolder)
    
    '配置先へ書き込み
    Call ファイル出力(xDestPath, xBuffer)
End Sub

'************************************************************************
'*  関数名      : Private Sub CreateErrorCtpFile()
'*  機能概要    : error.ctp の生成
'*  引数        : ByVal vDataInfo : ProgramId単位の情報
'*              : ByVal vCtpType  : 出力先タイプ
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Private Sub CreateErrorCtpFile(ByVal vDataInfo As DataInfo, ByVal vCtpType As CtpType)
    Dim xBuffer As String
    Dim xDestPath As String
    Dim xDestFolder As String
    
    '○内容の作成
    '・まずは元ファイル読み取り
    Select Case vCtpType
    Case CtpType.Normal, CtpType.Tablet
        xBuffer = 元ファイル読み取り(apTemplateFolder & "\error.ctp")
    Case CtpType.Smartphone
        xBuffer = 元ファイル読み取り(apTemplateFolder & "\Smartphone_error.ctp")
    End Select
    '・置換用キーワードの文字列置換
    xBuffer = 置換用キーワードの文字列置換(xBuffer, vDataInfo)
    
    
    '○出力
    Select Case vCtpType
    Case CtpType.Normal
        '出力先パスの例：aspit2\src\Template\Food\Hacchu\Thf100\error.ctp
        xDestPath = Replace(Replace(apAspit2Folder & "\src\Template\Food\{Module}\{ProgramId}\error.ctp", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId)
    Case CtpType.Smartphone
        '出力先パスの例：aspit2\plugins\Smartphone\src\Template\Food\Hacchu\Thf100\error.ctp
        xDestPath = Replace(Replace(apAspit2Folder & "\plugins\Smartphone\src\Template\Food\{Module}\{ProgramId}\error.ctp", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId)
    Case CtpType.Tablet
        '出力先パスの例：aspit2\plugins\Tablet\src\Template\Food\Hacchu\Thf100\error.ctp
        xDestPath = Replace(Replace(apAspit2Folder & "\plugins\Tablet\src\Template\Food\{Module}\{ProgramId}\error.ctp", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId)
    End Select
    With CreateObject("Scripting.FileSystemObject")
        xDestFolder = .GetParentFolderName(xDestPath)
    End With
    
    Call 一括フォルダ作成(xDestFolder)
    
    '配置先へ書き込み
    Call ファイル出力(xDestPath, xBuffer)
End Sub

'************************************************************************
'*  関数名      : Private Sub CreateCSSFile()
'*  機能概要    : Txx999.css の生成
'*  引数        : ByVal vDataInfo : ProgramId単位の情報
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.19  画面形式列の追加に対応 by 吉村
'************************************************************************
Private Sub CreateCSSFile(ByVal vDataInfo As DataInfo)
    Dim xMethodType As String
    Dim xSourceMethodType As String
    Dim xSourceFile As String
    Dim xBuffer As String
    Dim xBufferOfTemp As String
    Dim xMethodName As Variant
    Dim xDestPath As String
    Dim xDestFolder As String
    
    '○内容の作成
    '・まずは元ファイル読み取り
    xBuffer = 元ファイル読み取り(apTemplateFolder & "\ProgramId.css")
    '・実装メソッドに合わせた内容を差し込み
    For Each xMethodName In vDataInfo.CtpMethodNameCollection
        xMethodType = vDataInfo.GetMethodType(xMethodName)
        xSourceMethodType = xMethodType
        If vDataInfo.ScreenFormat = "単一" Then
            If xMethodType = "index" Then
                xSourceMethodType = "index_single"
            ElseIf xMethodType = "load" Then
                xSourceMethodType = ""
            End If
        End If
        If xSourceMethodType > "" Then
            xSourceFile = "ProgramId_" & xSourceMethodType & ".css"
            xBufferOfTemp = 元ファイル読み取り(apTemplateFolder & "\" & xSourceFile)
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodName}", xMethodName)
            xBuffer = xBuffer & xBufferOfTemp
        End If
    Next
    '・置換用キーワードの文字列置換
    xBuffer = 置換用キーワードの文字列置換(xBuffer, vDataInfo)
    
    
    '○出力
    '出力先パスの例：aspit2\webroot\css\Food\Hacchu\Thf100.css
    xDestPath = Replace(Replace(apAspit2Folder & "\webroot\css\Food\{Module}\{ProgramId}.css", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId)
    With CreateObject("Scripting.FileSystemObject")
        xDestFolder = .GetParentFolderName(xDestPath)
    End With
    
    Call 一括フォルダ作成(xDestFolder)
    
    '配置先へ書き込み
    Call ファイル出力(xDestPath, xBuffer)
End Sub

'************************************************************************
'*  関数名      : Private Sub CreateJSFile()
'*  機能概要    : Txx999.js の生成
'*  引数        : ByVal vDataInfo : ProgramId単位の情報
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.14  事前調査を前提とした処理を追加 by 吉村
'*              : Rev 19.3.19  画面形式列の追加に対応 by 吉村
'*              : Rev 19.5.23  無限スクロール対応など by 吉村
'*              : Rev 19.10.21 処理区分「loadUploadXxx」追加対応 by 川村
'*              : Rev 20.3.18  処理区分「kickExePreviewXxx」「previewFileXxx」追加対応 by 川村
'************************************************************************
Private Sub CreateJSFile(ByVal vDataInfo As DataInfo)
    Dim xMethodType As String
    Dim xSourceMethodType As String
    Dim xSourceFile As String
    Dim xBuffer As String
    Dim xBufferOfGlobalUrl As String
    Dim xBufferOfButtonsBinding As String
    Dim xBufferOfPaginateButtonsBinding As String
    Dim xBufferOfPaginateSelectBinding As String
    Dim xBufferOfOnScrollFunctionBinding As String
    Dim xBufferOfDummyButtonsBinding As String
    Dim xBufferOfInitialCommandButtons As String
    Dim xBufferOfTemp As String
    Dim xMethodName As Variant
    Dim xDestPath As String
    Dim xDestFolder As String
    
    '○事前調査
    Dim xLoadMethodName As String
    Dim xLoadConfirmMethodName As String
    Dim xLoadLayerMethodName As String
    Dim xLoadHistoryLayerMethodName As String
    Dim xLoadUploadMethodName As String
    Dim xLoadUploadLayerMethodName As String
    Dim xUpdateMethodName As String
    Dim xInsertMethodName As String
    Dim xPreviewMethodName As String
    Dim xKickExeMethodName As String
    Dim xKickExePreviewMethodName As String
    Dim xKickExeDownloadMethodName As String
    Dim xWaitMethodName As String
    Dim xWaitPreviewMethodName As String
    Dim xWaitDownloadMethodName As String
    Dim xWaitUploadMethodName As String
    Dim xPreviewFileMethodName As String
    Dim xDownloadMethodName As String
    Dim xUploadMethodName As String
    Dim xUploadFormMethodName As String
    Dim xUploadFileMethodName As String
    Dim xGotoMethodName As String
    Dim xOpenWindowMethodName As String

    xLoadMethodName = ""
    xLoadConfirmMethodName = ""
    xLoadLayerMethodName = ""
    xLoadHistoryLayerMethodName = ""
    xLoadUploadMethodName = ""
    xLoadUploadLayerMethodName = ""
    xUpdateMethodName = ""
    xInsertMethodName = ""
    xPreviewMethodName = ""
    xKickExeMethodName = ""
    xKickExePreviewMethodName = ""
    xKickExeDownloadMethodName = ""
    xWaitMethodName = ""
    xWaitPreviewMethodName = ""
    xWaitDownloadMethodName = ""
    xWaitUploadMethodName = ""
    xPreviewFileMethodName = ""
    xDownloadMethodName = ""
    xUploadMethodName = ""
    xUploadFormMethodName = ""
    xUploadFileMethodName = ""
    xGotoMethodName = ""
    xOpenWindowMethodName = ""

    For Each xMethodName In vDataInfo.JsMethodNameCollection
        If xLoadMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "load" Then
                xLoadMethodName = xMethodName
            End If
        End If
        If xLoadConfirmMethodName = "" And vDataInfo.ScreenFormat = "単一" Then
            If InStr(xMethodName, "loadConfirm") = 1 Then
                xLoadConfirmMethodName = xMethodName
            End If
        End If
        If xLoadLayerMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "loadLayer" Then
                xLoadLayerMethodName = xMethodName
            End If
        End If
        If xLoadHistoryLayerMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "loadHistoryLayer" Then
                xLoadHistoryLayerMethodName = xMethodName
            End If
        End If
        If xLoadUploadMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "loadUpload" Then
                xLoadUploadMethodName = xMethodName
            End If
        End If
        If xLoadUploadLayerMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "loadUploadLayer" Then
                xLoadUploadLayerMethodName = xMethodName
            End If
        End If
        If xUpdateMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "update" Then
                xUpdateMethodName = xMethodName
            End If
        End If
        If xInsertMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "insert" Then
                xInsertMethodName = xMethodName
            End If
        End If
        If xPreviewMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "preview" Then
                xPreviewMethodName = xMethodName
            End If
        End If
        If xKickExeMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "kickExe" Then
                xKickExeMethodName = xMethodName
            End If
        End If
        If xKickExePreviewMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "kickExePreview" Then
                xKickExePreviewMethodName = xMethodName
            End If
        End If
        If xKickExeDownloadMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "kickExeDownload" Then
                xKickExeDownloadMethodName = xMethodName
            End If
        End If
        If xWaitMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "wait" Then
                xWaitMethodName = xMethodName
            End If
        End If
        If xWaitPreviewMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "waitPreview" Then
                xWaitPreviewMethodName = xMethodName
            End If
        End If
        If xWaitDownloadMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "waitDownload" Then
                xWaitDownloadMethodName = xMethodName
            End If
        End If
        If xWaitUploadMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "waitUpload" Then
                xWaitUploadMethodName = xMethodName
            End If
        End If
        If xPreviewFileMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "previewFile" Then
                xPreviewFileMethodName = xMethodName
            End If
        End If
        If xDownloadMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "download" Then
                xDownloadMethodName = xMethodName
            End If
        End If
        If xUploadMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "upload" Then
                xUploadMethodName = xMethodName
            End If
        End If
        If xUploadFormMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "uploadForm" Then
                xUploadFormMethodName = xMethodName
            End If
        End If
        If xUploadFileMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "uploadFile" Then
                xUploadFileMethodName = xMethodName
            End If
        End If
        If xGotoMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "goto" Then
                xGotoMethodName = xMethodName
            End If
        End If
        If xOpenWindowMethodName = "" Then
            If vDataInfo.GetMethodType(xMethodName) = "openWindow" Then
                xOpenWindowMethodName = xMethodName
            End If
        End If
    Next
    
    Dim xLoadMethodFunction As String
    If xLoadMethodName = "" Then
        xLoadMethodFunction = "alert(""要求部のダミーです"");"
    Else
        xLoadMethodFunction = "asOnClick_" & xLoadMethodName & "();"
    End If
    Dim xLayerFormId As String
    If xLoadLayerMethodName = "" Then
        xLayerFormId = "dummyFormId"
    Else
        xLayerFormId = "layerForm_" & xLoadLayerMethodName
    End If
    Dim xInsertMethodFunction As String
    If xInsertMethodName = "" Then
        xInsertMethodFunction = "alert(""ダミーです"");"
    Else
        xInsertMethodFunction = "asOnClick_" & xInsertMethodName & "();"
    End If
    Dim xPreviewFileMethodFunction As String
    If xPreviewFileMethodName = "" Then
        xPreviewFileMethodFunction = "alert(""帳票出力は未実装です"");"
    Else
        xPreviewFileMethodFunction = xPreviewFileMethodName & "(this);"
    End If
    Dim xDownloadMethodFunction As String
    If xDownloadMethodName = "" Then
        xDownloadMethodFunction = "alert(""ダウンロードは未実装です"");"
    Else
        xDownloadMethodFunction = xDownloadMethodName & "(this);"
    End If
    Dim xUploadFormMethodFunction As String
    If xUploadFormMethodName = "" Then
        xUploadFormMethodFunction = "alert(""ファイル送信は未実装です"");"
    Else
        xUploadFormMethodFunction = "uploadFile_" & xUploadFormMethodName & "($iFrameContents);"
    End If
    xBufferOfButtonsBinding = ""
    xBufferOfInitialCommandButtons = ""
    If xLoadConfirmMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xLoadConfirmMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //確認（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xLoadConfirmMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xLoadConfirmMethodName) & ","
    End If
    If xLoadLayerMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xLoadLayerMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //レイヤ表示（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xLoadLayerMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xLoadLayerMethodName) & ","
    End If
    If xPreviewMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xPreviewMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //プレビュー（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xPreviewMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xPreviewMethodName) & ","
    End If
    If xKickExePreviewMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xKickExePreviewMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //プレビューEXE起動（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xKickExePreviewMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xKickExePreviewMethodName) & ","
    End If
    If xKickExeMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xKickExeMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //EXE起動（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xKickExeMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xKickExeMethodName) & ","
    End If
    If xGotoMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xGotoMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //画面遷移（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xGotoMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xGotoMethodName) & ","
    End If
    If xOpenWindowMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xOpenWindowMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //ポップアップ（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xOpenWindowMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xOpenWindowMethodName) & ","
    End If
    If xUpdateMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xUpdateMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //更新（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xUpdateMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
    End If
    If xKickExeDownloadMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xKickExeDownloadMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //ダウンロード（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xKickExeDownloadMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xKickExeDownloadMethodName) & ","
    End If
    If xLoadUploadLayerMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xLoadUploadLayerMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //アップロード（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xLoadUploadLayerMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xLoadUploadLayerMethodName) & ","
    End If
    If xLoadHistoryLayerMethodName > "" Then
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "            case ""command" & Capitalize(xLoadHistoryLayerMethodName) & """:" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                //履歴レイヤ（コマンドリスト）" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                asOnClick_" & xLoadHistoryLayerMethodName & "();" & vbLf
        xBufferOfButtonsBinding = xBufferOfButtonsBinding & "                break;" & vbLf
        xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#command" & Capitalize(xLoadHistoryLayerMethodName) & ","
    End If
    xBufferOfInitialCommandButtons = xBufferOfInitialCommandButtons & "#commandDummy"
    
    '○内容の作成
    '・まずは元ファイル読み取り
    xSourceFile = "ProgramId.js"
    If vDataInfo.ScreenFormat = "単一" Then
        xSourceFile = "ProgramId_single.js"
    End If
    xBuffer = 元ファイル読み取り(apTemplateFolder & "\" & xSourceFile)
    '・動作確認のためのダミーボタン用の準備
    xBufferOfGlobalUrl = ""
    xBufferOfPaginateButtonsBinding = ""
    xBufferOfPaginateSelectBinding = ""
    xBufferOfOnScrollFunctionBinding = ""
    xBufferOfDummyButtonsBinding = ""
    For Each xMethodName In vDataInfo.JsMethodNameCollection
        Select Case vDataInfo.GetMethodType(xMethodName)
        Case "load", "loadLayer", "loadHistoryLayer", "loadUpload", "loadUploadLayer", "update", "insert", "delete", "preview", "kickExe", "kickExePreview", "kickExeDownload", "wait", "waitPreview", "waitDownload", "waitUpload", "get", "uploadForm"
            xBufferOfGlobalUrl = xBufferOfGlobalUrl & "/*global URL_" & ConvertToSnakeCase(xMethodName, True) & ": false */" & vbLf
        Case "download"
            xBufferOfGlobalUrl = xBufferOfGlobalUrl & "/*global " & xMethodName & "Form: false */" & vbLf
        Case Else
        End Select
        
        If vDataInfo.GetMethodType(xMethodName) = "load" And vDataInfo.ScreenFormat = "検索-明細" Then
            xBufferOfGlobalUrl = xBufferOfGlobalUrl & "/*global URL_" & ConvertToSnakeCase(xMethodName, True) & "_FOR_APPEND: false */" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "            case """ & xMethodName & "_first"":" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                //ページネーション処理（明細部）" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                asStartPagination_" & xMethodName & "(this, ""first"");" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                break;" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "            case """ & xMethodName & "_prev"":" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                //ページネーション処理（明細部）" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                asStartPagination_" & xMethodName & "(this, ""prev"");" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                break;" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "            case """ & xMethodName & "_next"":" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                //ページネーション処理（明細部）" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                asStartPagination_" & xMethodName & "(this, ""next"");" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                break;" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "            case """ & xMethodName & "_last"":" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                //ページネーション処理（明細部）" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                asStartPagination_" & xMethodName & "(this, ""last"");" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                break;" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "            case """ & xMethodName & "_toggleOn"":" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                //ページ内全選択（明細部）" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                $(meisaiForm).find(""input.delete"").prop(""checked"", true);" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                break;" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "            case """ & xMethodName & "_toggleOff"":" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                //ページ内全選択解除（明細部）" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                $(meisaiForm).find(""input.delete"").prop(""checked"", false);" & vbLf
            xBufferOfPaginateButtonsBinding = xBufferOfPaginateButtonsBinding & "                break;" & vbLf
            xBufferOfPaginateSelectBinding = xBufferOfPaginateSelectBinding & "    //明細部：ページ指定・表示件数変更<select>の変更イベント" & vbLf
            xBufferOfPaginateSelectBinding = xBufferOfPaginateSelectBinding & "    $(document).on(""change"", ""#" & xMethodName & "_page, #" & xMethodName & "_limit"", function () {" & vbLf
            xBufferOfPaginateSelectBinding = xBufferOfPaginateSelectBinding & "        asStartPagination_" & xMethodName & "(this, this.name);" & vbLf
            xBufferOfPaginateSelectBinding = xBufferOfPaginateSelectBinding & "    });" & vbLf
            xBufferOfPaginateSelectBinding = xBufferOfPaginateSelectBinding & "    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント" & vbLf
            xBufferOfPaginateSelectBinding = xBufferOfPaginateSelectBinding & "    $(document).on(""focus"", ""#" & xMethodName & "_page, #" & xMethodName & "_limit"", function () {" & vbLf
            xBufferOfPaginateSelectBinding = xBufferOfPaginateSelectBinding & "        this.prevValue = this.value;" & vbLf
            xBufferOfPaginateSelectBinding = xBufferOfPaginateSelectBinding & "    });" & vbLf
            xBufferOfOnScrollFunctionBinding = xBufferOfOnScrollFunctionBinding & "            asScroll_" & xMethodName & "();" & vbLf
        End If
        
        Select Case vDataInfo.GetMethodType(xMethodName)
        Case "load", "loadLayer", "loadHistoryLayer", "loadUploadLayer", "preview", "kickExe", "kickExePreview", "kickExeDownload", "get", "goto", "openWindow"
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    $(""#dummy_" & xMethodName & """).click(function () {" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "        asOnClick_" & xMethodName & "();" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    });" & vbLf
        End Select
        If vDataInfo.GetMethodType(xMethodName) = "loadLayer" Then
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    $(document).on(""click"", ""#actionInsert_" & xMethodName & """, function () {" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "        " & xInsertMethodFunction & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    });" & vbLf
        End If
        If vDataInfo.GetMethodType(xMethodName) = "loadHistoryLayer" Then
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    $(document).on(""click"", ""#tabArea_" & xMethodName & " .criteria-tab-item-off"", function () {" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "        asOnClick_" & xMethodName & "_tab(this);" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    });" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    $(document).on(""click"", ""#downloadTable_" & xMethodName & " .show-detail, #previewTable_" & xMethodName & " .show-detail"", function () {" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "        asOnClick_" & xMethodName & "_detailLink(this);" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    });" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    $(document).on(""click"", ""#detailArea_" & xMethodName & " .download-file"", function () {" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "        " & xDownloadMethodFunction & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    });" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    $(document).on(""click"", ""#detailArea_" & xMethodName & " .preview-file"", function () {" & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "        " & xPreviewFileMethodFunction & vbLf
            xBufferOfDummyButtonsBinding = xBufferOfDummyButtonsBinding & "    });" & vbLf
        End If
        If vDataInfo.GetMethodType(xMethodName) = "uploadForm" Then
            xBufferOfGlobalUrl = xBufferOfGlobalUrl & "/*global UPLOAD_FILE_SIZE_MAX_MB: false */" & vbLf
        End If
    Next
    If xLoadLayerMethodName > "" Then
        xBufferOfGlobalUrl = xBufferOfGlobalUrl & "/*global layerForm_" & xLoadLayerMethodName & ": false */" & vbLf
    End If
    
    xBuffer = Replace(xBuffer, "{globalUrl}", xBufferOfGlobalUrl)
    xBuffer = Replace(xBuffer, "{ButtonsBinding}", xBufferOfButtonsBinding)
    xBuffer = Replace(xBuffer, "{actionSearchBinding}", xLoadMethodFunction)
    xBuffer = Replace(xBuffer, "{paginateButtonsBinding}", xBufferOfPaginateButtonsBinding)
    xBuffer = Replace(xBuffer, "{dummyButtonsBinding}", xBufferOfDummyButtonsBinding)
    xBuffer = Replace(xBuffer, "{paginateSelectBinding}", xBufferOfPaginateSelectBinding)
    xBuffer = Replace(xBuffer, "{onScrollFunctionBinding}", xBufferOfOnScrollFunctionBinding)
    xBuffer = Replace(xBuffer, "{InitialCommandButtons}", xBufferOfInitialCommandButtons)
    '・実装メソッドに合わせた内容を差し込み
    For Each xMethodName In vDataInfo.JsMethodNameCollection
        xMethodType = vDataInfo.GetMethodType(xMethodName)
        xSourceMethodType = xMethodType
        If vDataInfo.ScreenFormat = "単一" Then
            If xMethodType = "index" Then
                xSourceMethodType = "index_single"
            ElseIf xMethodType = "load" Then
                If InStr(xMethodName, "loadConfirm") = 1 Then
                    xSourceMethodType = "loadConfirm_single"
                Else
                    xSourceMethodType = "load_single"
                End If
            ElseIf xMethodType = "update" Then
                xSourceMethodType = "update_single"
            End If
        End If
        xSourceFile = "ProgramId_" & xSourceMethodType & ".js"
        xBufferOfTemp = 元ファイル読み取り(apTemplateFolder & "\" & xSourceFile)
        Select Case vDataInfo.GetMethodType(xMethodName)
        Case "preview"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 8))
        Case "kickExePreview"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 15))
        Case "waitPreview"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 12))
        
        Case "kickExeDownload"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 16))
        Case "waitDownload"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 13))
        
        Case "loadUpload"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 11))
        Case "loadUploadLayer"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 16))
        Case "waitUpload"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 11))
        
        Case "kickExe"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 8))
        Case "wait"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 5))
        
        Case "goto"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 5))
        Case "openWindow"
            xBufferOfTemp = Replace(xBufferOfTemp, "{methodSuffix}", Mid(xMethodName, 11))
        
        Case Else
        End Select
        xBufferOfTemp = Replace(xBufferOfTemp, "{METHOD_NAME}", ConvertToSnakeCase(xMethodName, True))
        xBufferOfTemp = Replace(xBufferOfTemp, "{methodName}", xMethodName)
        xBufferOfTemp = Replace(xBufferOfTemp, "{ActionName}", vDataInfo.GetActionName(xMethodName))
        If vDataInfo.GetMethodType(xMethodName) = "insert" Then
            Dim xValidateLayerFunction
            xValidateLayerFunction = ""
            If xLoadLayerMethodName > "" Then
                xBufferOfTemp = Replace(xBufferOfTemp, "TODO: このサンプルでは", "TODO: このサンプルではレイヤのフォーム情報を送信する")
                xBufferOfTemp = Replace(xBufferOfTemp, "{insertForm}", "layerForm_" & xLoadLayerMethodName)
                xBufferOfTemp = Replace(xBufferOfTemp, "{LayerLevel}", "    const xLayerLevel = 1;")
                xBufferOfTemp = Replace(xBufferOfTemp, "{closeLayer}", "            aspit.closeLayer(xLayerLevel);")
                xValidateLayerFunction = xValidateLayerFunction & "    if (!afValidate_" & xLoadLayerMethodName & "()) {" & vbLf
                xValidateLayerFunction = xValidateLayerFunction & "        return false;" & vbLf
                xValidateLayerFunction = xValidateLayerFunction & "    }" & vbLf
            Else
                xBufferOfTemp = Replace(xBufferOfTemp, "TODO: このサンプルでは", "TODO: aspit.getFormData()の第一引数にはフォームを渡す必要がある")
                xBufferOfTemp = Replace(xBufferOfTemp, "{insertForm}", "null")
                xBufferOfTemp = Replace(xBufferOfTemp, "{LayerLevel}", "")
                xBufferOfTemp = Replace(xBufferOfTemp, "{closeLayer}", "")
            End If
            xValidateLayerFunction = xValidateLayerFunction & "    //チェックOK"
            xBufferOfTemp = Replace(xBufferOfTemp, "{validateLayerForm}", xValidateLayerFunction)
        End If
        If vDataInfo.GetMethodType(xMethodName) = "kickExePreview" Then
            Dim xValidateLoadFunction_kickExePreview
            Dim xLoadHistoryLayerMethodFunction_kickExePreview
            xValidateLoadFunction_kickExePreview = ""
            xLoadHistoryLayerMethodFunction_kickExePreview = ""
            If xLoadMethodName > "" Then
                xValidateLoadFunction_kickExePreview = xValidateLoadFunction_kickExePreview & "    if (!afValidate_" & xLoadMethodName & "()) {" & vbLf
                xValidateLoadFunction_kickExePreview = xValidateLoadFunction_kickExePreview & "        return false;" & vbLf
                xValidateLoadFunction_kickExePreview = xValidateLoadFunction_kickExePreview & "    }" & vbLf
            End If
            xValidateLoadFunction_kickExePreview = xValidateLoadFunction_kickExePreview & "    //チェックOK"
            If xLoadHistoryLayerMethodName > "" Then
                xLoadHistoryLayerMethodFunction_kickExePreview = xLoadHistoryLayerMethodFunction_kickExePreview & "                //履歴レイヤを表示" & vbLf
                xLoadHistoryLayerMethodFunction_kickExePreview = xLoadHistoryLayerMethodFunction_kickExePreview & "                as_" & xLoadHistoryLayerMethodName & "(aspit.getFormData(null, null, null), ""preview"", true);"
            Else
                xLoadHistoryLayerMethodFunction_kickExePreview = xLoadHistoryLayerMethodFunction_kickExePreview & "                //TODO: 履歴レイヤを表示" & vbLf
                xLoadHistoryLayerMethodFunction_kickExePreview = xLoadHistoryLayerMethodFunction_kickExePreview & "                //as_loadHistoryLayer(aspit.getFormData(null, null, null), ""preview"", true);"
            End If
            xBufferOfTemp = Replace(xBufferOfTemp, "{validateLoadFunction}", xValidateLoadFunction_kickExePreview)
            xBufferOfTemp = Replace(xBufferOfTemp, "{loadHistoryLayerMethodFunction}", xLoadHistoryLayerMethodFunction_kickExePreview)
        End If
        If vDataInfo.GetMethodType(xMethodName) = "kickExeDownload" Then
            Dim xValidateLoadFunction_kickExeDownload
            Dim xLoadHistoryLayerMethodFunction_kickExeDownload
            xValidateLoadFunction_kickExeDownload = ""
            xLoadHistoryLayerMethodFunction_kickExeDownload = ""
            If xLoadMethodName > "" Then
                xValidateLoadFunction_kickExeDownload = xValidateLoadFunction_kickExeDownload & "    if (!afValidate_" & xLoadMethodName & "()) {" & vbLf
                xValidateLoadFunction_kickExeDownload = xValidateLoadFunction_kickExeDownload & "        return false;" & vbLf
                xValidateLoadFunction_kickExeDownload = xValidateLoadFunction_kickExeDownload & "    }" & vbLf
            End If
            xValidateLoadFunction_kickExeDownload = xValidateLoadFunction_kickExeDownload & "    //チェックOK"
            If xLoadHistoryLayerMethodName > "" Then
                xLoadHistoryLayerMethodFunction_kickExeDownload = xLoadHistoryLayerMethodFunction_kickExeDownload & "                //履歴レイヤを表示" & vbLf
                xLoadHistoryLayerMethodFunction_kickExeDownload = xLoadHistoryLayerMethodFunction_kickExeDownload & "                as_" & xLoadHistoryLayerMethodName & "(aspit.getFormData(null, null, null), ""download"", true);"
            Else
                xLoadHistoryLayerMethodFunction_kickExeDownload = xLoadHistoryLayerMethodFunction_kickExeDownload & "                //TODO: 履歴レイヤを表示" & vbLf
                xLoadHistoryLayerMethodFunction_kickExeDownload = xLoadHistoryLayerMethodFunction_kickExeDownload & "                //as_loadHistoryLayer(aspit.getFormData(null, null, null), ""download"", true);"
            End If
            xBufferOfTemp = Replace(xBufferOfTemp, "{validateLoadFunction}", xValidateLoadFunction_kickExeDownload)
            xBufferOfTemp = Replace(xBufferOfTemp, "{loadHistoryLayerMethodFunction}", xLoadHistoryLayerMethodFunction_kickExeDownload)
        End If
        If vDataInfo.GetMethodType(xMethodName) = "loadUploadLayer" Or vDataInfo.GetMethodType(xMethodName) = "loadUpload" Then
            xBufferOfTemp = Replace(xBufferOfTemp, "{uploadFormMethodFunction}", xUploadFormMethodFunction)
            If xLoadHistoryLayerMethodName > "" Then
                xBufferOfTemp = Replace(xBufferOfTemp, "TODO: 履歴レイヤを表示", "履歴レイヤを表示")
                xBufferOfTemp = Replace(xBufferOfTemp, "{loadHistoryLayerMethodFunction}", "as_" & xLoadHistoryLayerMethodName & "(aspit.getFormData(null, null, null), ""upload"", true);")
            Else
                xBufferOfTemp = Replace(xBufferOfTemp, "{loadHistoryLayerMethodFunction}", "//as_loadHistoryLayer(aspit.getFormData(null, null, null), ""upload"", true);")
            End If
        End If
        If vDataInfo.GetMethodType(xMethodName) = "waitUpload" Or vDataInfo.GetMethodType(xMethodName) = "waitDownload" Or vDataInfo.GetMethodType(xMethodName) = "waitPreview" Then
            Dim xLoadHistoryLayerMethodFunction_wait
            xLoadHistoryLayerMethodFunction_wait = ""
            If xLoadHistoryLayerMethodName > "" Then
                xLoadHistoryLayerMethodFunction_wait = xLoadHistoryLayerMethodFunction_wait & "                    //履歴レイヤを表示" & vbLf
                xLoadHistoryLayerMethodFunction_wait = xLoadHistoryLayerMethodFunction_wait & "                    const open = $(""#tabArea_" & xLoadHistoryLayerMethodName & " div.criteria-tab-item-on"").data(""tabType"");" & vbLf
                xLoadHistoryLayerMethodFunction_wait = xLoadHistoryLayerMethodFunction_wait & "                    as_" & xLoadHistoryLayerMethodName & "(aspit.getFormData(null, null, null), open, false);"
            Else
                xLoadHistoryLayerMethodFunction_wait = xLoadHistoryLayerMethodFunction_wait & "                    //TODO: 履歴レイヤを表示" & vbLf
                xLoadHistoryLayerMethodFunction_wait = xLoadHistoryLayerMethodFunction_wait & "                    //const open = $(""#tabArea_loadHistoryLayer div.criteria-tab-item-on"").data(""tabType"");" & vbLf
                xLoadHistoryLayerMethodFunction_wait = xLoadHistoryLayerMethodFunction_wait & "                    //as_loadHistoryLayer(aspit.getFormData(null, null, null), open, false);"
            End If
            xBufferOfTemp = Replace(xBufferOfTemp, "{loadHistoryLayerMethodFunction}", xLoadHistoryLayerMethodFunction_wait)
        End If
        If vDataInfo.GetMethodType(xMethodName) = "load" Then
            Dim xHideCommandButtuns_Load
            Dim xShowCommandButtuns_Load
            Dim xShowCommandButtuns_LoadConfirm
            xHideCommandButtuns_Load = ""
            xShowCommandButtuns_Load = ""
            xShowCommandButtuns_LoadConfirm = ""
            Select Case vDataInfo.ScreenFormat
            Case "検索-明細"
                If xUpdateMethodName > "" Then
                    xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    //コマンドボタンを非表示" & vbLf
                    xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    $(""#command" & Capitalize(xUpdateMethodName) & """).addClass(""display-none"");"
                    xShowCommandButtuns_Load = xShowCommandButtuns_Load & "            //コマンドボタンを表示" & vbLf
                    xShowCommandButtuns_Load = xShowCommandButtuns_Load & "            $(""#command" & Capitalize(xUpdateMethodName) & """).removeClass(""display-none"");"
                End If
            Case "単一"
                If xLoadConfirmMethodName > "" Then
                    If xUpdateMethodName > "" Then
                        xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    //コマンドボタンを非表示" & vbLf
                        xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    $(""#command" & Capitalize(xLoadConfirmMethodName) & ", #command" & Capitalize(xUpdateMethodName) & """).addClass(""display-none"");"
                    Else
                        xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    //コマンドボタンを非表示" & vbLf
                        xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    $(""#command" & Capitalize(xLoadConfirmMethodName) & """).addClass(""display-none"");"
                    End If
                    xShowCommandButtuns_Load = xShowCommandButtuns_Load & "            //コマンドボタンを表示" & vbLf
                    xShowCommandButtuns_Load = xShowCommandButtuns_Load & "            $(""#command" & Capitalize(xLoadConfirmMethodName) & """).removeClass(""display-none"");"
                Else
                    If xUpdateMethodName > "" Then
                        xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    //コマンドボタンを非表示" & vbLf
                        xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    $(""#command" & Capitalize(xUpdateMethodName) & """).addClass(""display-none"");"
                    End If
                End If
                If xUpdateMethodName > "" Then
                    xShowCommandButtuns_LoadConfirm = xShowCommandButtuns_LoadConfirm & "            //コマンドボタンを表示" & vbLf
                    xShowCommandButtuns_LoadConfirm = xShowCommandButtuns_LoadConfirm & "            $(""#command" & Capitalize(xUpdateMethodName) & """).removeClass(""display-none"");"
                End If
            End Select
            If xHideCommandButtuns_Load = "" Then
                xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    //TODO: 必要ならば、コマンドボタンを非表示" & vbLf
                xHideCommandButtuns_Load = xHideCommandButtuns_Load & "    //$(""#commandUpdate"").addClass(""display-none"");"
            End If
            If xShowCommandButtuns_Load = "" Then
                xShowCommandButtuns_Load = xShowCommandButtuns_Load & "            //TODO: 必要ならば、コマンドボタンを表示" & vbLf
                xShowCommandButtuns_Load = xShowCommandButtuns_Load & "            //$(""#commandUpdate"").removeClass(""display-none"");"
            End If
            If xShowCommandButtuns_LoadConfirm = "" Then
                xShowCommandButtuns_LoadConfirm = xShowCommandButtuns_LoadConfirm & "            //TODO: 必要ならば、コマンドボタンを表示" & vbLf
                xShowCommandButtuns_LoadConfirm = xShowCommandButtuns_LoadConfirm & "            //$(""#commandUpdate"").removeClass(""display-none"");"
            End If
            xBufferOfTemp = Replace(xBufferOfTemp, "{HideCommandButtuns_Load}", xHideCommandButtuns_Load)
            xBufferOfTemp = Replace(xBufferOfTemp, "{ShowCommandButtuns_Load}", xShowCommandButtuns_Load)
            xBufferOfTemp = Replace(xBufferOfTemp, "{ShowCommandButtuns_LoadConfirm}", xShowCommandButtuns_LoadConfirm)
        End If
        If vDataInfo.GetMethodType(xMethodName) = "update" Then
            Dim xValidateLoadFunction
            Dim xHideCommandButtuns_Update
            Dim xLoadFunction_Update
            xValidateLoadFunction = ""
            xHideCommandButtuns_Update = ""
            xLoadFunction_Update = ""
            Select Case vDataInfo.ScreenFormat
            Case "検索-明細"
                If xLoadMethodName > "" Then
                    xValidateLoadFunction = xValidateLoadFunction & "    if (!afValidateMeisai_" & xLoadMethodName & "()) {" & vbLf
                    xValidateLoadFunction = xValidateLoadFunction & "        return false;" & vbLf
                    xValidateLoadFunction = xValidateLoadFunction & "    }" & vbLf
                End If
                xValidateLoadFunction = xValidateLoadFunction & "    //チェックOK"
            Case "単一"
                If xLoadMethodName > "" Then
                    xLoadFunction_Update = xLoadFunction_Update & "            as_" & xLoadMethodName & "(aspit.getFormData(null, null, null));"
                End If
            End Select
            If xUpdateMethodName > "" Then
                xHideCommandButtuns_Update = xHideCommandButtuns_Update & "    //コマンドボタンを非表示" & vbLf
                xHideCommandButtuns_Update = xHideCommandButtuns_Update & "    $(""#command" & Capitalize(xUpdateMethodName) & """).addClass(""display-none"");"
            End If
            
            xBufferOfTemp = Replace(xBufferOfTemp, "{validateLoadFunction}", xValidateLoadFunction)
            xBufferOfTemp = Replace(xBufferOfTemp, "{HideCommandButtuns_Update}", xHideCommandButtuns_Update)
            xBufferOfTemp = Replace(xBufferOfTemp, "{LoadFunction_Update}", xLoadFunction_Update)
        End If
        xBuffer = xBuffer & xBufferOfTemp
    Next
    '・置換用キーワードの文字列置換
    xBuffer = 置換用キーワードの文字列置換(xBuffer, vDataInfo)
    
    
    '○出力
    '出力先パスの例：aspit2\webroot\js\Food\Hacchu\Thf100.js
    xDestPath = Replace(Replace(apAspit2Folder & "\webroot\js\Food\{Module}\{ProgramId}.js", "{Module}", vDataInfo.Module), "{ProgramId}", vDataInfo.CamelProgramId)
    With CreateObject("Scripting.FileSystemObject")
        xDestFolder = .GetParentFolderName(xDestPath)
    End With
    
    Call 一括フォルダ作成(xDestFolder)
    
    '配置先へ書き込み
    Call ファイル出力(xDestPath, xBuffer)
End Sub


'************************************************************************
'*  関数名      : Private Sub 一括フォルダ作成()
'*  機能概要    : 指定パスのフォルダ一括作成
'*  引数        : ByVal vFolderPath : フォルダパス
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Private Sub 一括フォルダ作成(ByVal vFolderPath As String)
    Dim xTmpPath As String
    Dim xArray() As String
    Dim xIdx As Long
    
    xArray = Split(vFolderPath, "\")
    xTmpPath = xArray(0)  ' ドライブ名の代入
    
    For xIdx = 1 To UBound(xArray)
        xTmpPath = xTmpPath & "\" & xArray(xIdx)
        If Dir(xTmpPath, vbDirectory) = "" Then
            MkDir xTmpPath
        End If
    Next xIdx
End Sub


'************************************************************************
'*  関数名      : Private Function 元ファイル読み取り()
'*  機能概要    : 指定パスからファイル内容を読み取り、文字列として返却する
'*  引数        : ByVal vSourcePath : 読み取り元ファイルパス
'*  戻り値      : 読み取り内容
'*  備考        :
'*  更新履歴    : Rev YY.M.D   （修正内容） by （修正者名）
'************************************************************************
Private Function 元ファイル読み取り(ByVal vSourcePath As String)
    Dim xBuffer As String
    With CreateObject("ADODB.Stream")
        .Charset = "UTF-8"
        .Open
        .LoadFromFile vSourcePath
        xBuffer = .ReadText
        .Close
    End With
    
    元ファイル読み取り = xBuffer
End Function



'************************************************************************
'*  関数名      : Private Function 置換用キーワードの文字列置換()
'*  機能概要    : 置換用キーワードをvDataInfoの内容に基づいて置換する
'*  引数        : ByVal vBuffer   : 置換前文字列
'*              : ByVal vDataInfo : ProgramId単位の情報
'*  戻り値      : 置換後文字列
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.13  "{ProgramName}"の置換を追加 by 吉村
'*              : Rev 20.3.13  入力必須項目「製造者」追加対応 川村
'************************************************************************
Private Function 置換用キーワードの文字列置換(ByVal vBuffer As String, ByVal vDataInfo As DataInfo)
    Dim xBuffer As String
    xBuffer = vBuffer
    
    Dim xxx
    xxx = Left(apRevision & "        ", 8)
    
    xBuffer = Replace(xBuffer, "{Category}", vDataInfo.Module)
    xBuffer = Replace(xBuffer, "{category}", LCase(vDataInfo.Module))
    xBuffer = Replace(xBuffer, "{ProgramId}", vDataInfo.CamelProgramId)
    xBuffer = Replace(xBuffer, "{programId}", vDataInfo.ProgramId)
    xBuffer = Replace(xBuffer, "{ProgramName}", vDataInfo.ProgramName)
    xBuffer = Replace(xBuffer, "{Revision}", apRevision)
    xBuffer = Replace(xBuffer, "{History}", "Rev " & Left(apRevision & "        ", 8) & " " & apAnken & " 新規作成 by " & apCoder)
    xBuffer = Replace(xBuffer, "{RequireSmartphone}", vDataInfo.RequireSmartphone)
    xBuffer = Replace(xBuffer, "{RequireTablet}", vDataInfo.RequireTablet)
    If vDataInfo.RequireSmartphone Then
        xBuffer = Replace(xBuffer, "//RequireSmartphone//", "")
    Else
        xBuffer = Replace(xBuffer, "//RequireSmartphone//", "//")
    End If
    If vDataInfo.RequireTablet Then
        xBuffer = Replace(xBuffer, "//RequireTablet//", "")
    Else
        xBuffer = Replace(xBuffer, "//RequireTablet//", "//")
    End If
    
    置換用キーワードの文字列置換 = xBuffer
End Function


'************************************************************************
'*  関数名      : Private Sub ファイル出力()
'*  機能概要    : 指定出力先へのファイル出力
'*  引数        : ByVal vDestPath : 出力先ファイルパス
'*              : ByVal vContents : 出力内容
'*  備考        : BOM無し"UTF-8"で出力
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Private Sub ファイル出力(ByVal vDestPath As String, ByVal vContents As String)
    Dim xByteData() As Byte
    With CreateObject("ADODB.Stream")
        .Charset = "UTF-8"
        .Open
        .WriteText vContents, 0 'adWriteChar：テキスト文字列書き込み（改行の追加無し）
        
        'BOM無し"UTF-8"にするための処理
        .Position = 0 'ストリームの位置を0にする
        .Type = 1 'データの種類をバイナリデータに変更
        .Position = 3 'ストリームの位置を3にする
        xByteData = .Read 'ストリームの内容を一時格納用変数に保存
        .Close '一旦ストリームを閉じる（リセット）
        
        .Open 'ストリームを開く
        .Write xByteData 'ストリームに一時格納したデータを流し込む
        .SaveToFile vDestPath, 2 'adSaveCreateOverWrite：上書き保存
        .Close
    End With
End Sub


'************************************************************************
'*  関数名      : Public Function ConvertToSnakeCase()
'*  機能概要    : 入力文字列をスネークケースに変換する
'*  引数        : ByVal vString : 入力文字列
'*              : ByVal isUpper : True:大文字、False:小文字
'*  戻り値      : スネークケース変換後の文字列
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Private Function ConvertToSnakeCase(ByVal vString As String, ByVal isUpper As Boolean)
    Dim xResult As String
    Dim xLength As Long
    Dim xPos As Long
    Dim xChar As String
    Dim xBeforeIsLower As Boolean
    
    xResult = ""
    xLength = Len(vString)
    xBeforeIsLower = False
    
    For xPos = 1 To xLength
        xChar = Mid(vString, xPos, 1)
        If UCase(xChar) = xChar Then
            '大文字
            If xBeforeIsLower Then
                ' 小文字→大文字なら、アンダースコアを付与
                xResult = xResult & "_" & xChar
            Else
                ' 前の文字が小文字以外なら、アンダースコアは付与しない
                xResult = xResult & xChar
            End If
            xBeforeIsLower = False
        Else
            '小文字
            xResult = xResult & xChar
            xBeforeIsLower = True
        End If
    Next
    
    If isUpper Then
        ConvertToSnakeCase = UCase(xResult)
    Else
        ConvertToSnakeCase = LCase(xResult)
    End If
End Function

'************************************************************************
'*  関数名      : Public Function Capitalize()
'*  機能概要    : 入力文字列を先頭大文字に変換する
'*  引数        : ByVal vString : 入力文字列
'*  戻り値      : スネークケース変換後の文字列
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Private Function Capitalize(ByVal vString As String)
    Dim xLength As Long
    xLength = Len(vString)
    Capitalize = UCase(Left$(vString, 1)) & Mid$(vString, 2, xLength)
End Function

'************************************************************************
'*  関数名      : Function （関数名）
'*  機能概要    : （機能の概要を一行で）
'*  引数        : （引数名） : （引数の説明）
'*              : （引数名） : （引数の説明）
'*  戻り値      : （戻り値の説明）
'*  備考        : （何かあれば）
'*  更新履歴    : Rev YY.M.D   （修正内容） by （修正者名）
'************************************************************************


'************************************************************************
'*  関数名      : Sub （サブプロシージャ名）
'*  機能概要    : （機能の概要を一行で）
'*  引数        : （引数名） : （引数の説明）
'*              : （引数名） : （引数の説明）
'*  備考        : （何かあれば）
'*  更新履歴    : Rev YY.M.D   （修正内容） by （修正者名）
'************************************************************************
