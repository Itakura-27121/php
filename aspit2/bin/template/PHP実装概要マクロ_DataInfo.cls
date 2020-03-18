VERSION 1.0 CLASS
BEGIN
  MultiUse = -1  'True
END
Attribute VB_Name = "DataInfo"
Attribute VB_GlobalNameSpace = False
Attribute VB_Creatable = False
Attribute VB_PredeclaredId = False
Attribute VB_Exposed = False
Option Explicit
'************************************************************************
'*  クラス名    : DataInfo
'*  機能概要    : ProgramId単位の情報を保持するためのクラス
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.7   大幅機能追加 by 吉村
'*              : Rev 19.3.19  PHP実装概要Rev1_2で画面形式列を追加 by 吉村
'*              : Rev 19.10.21 処理区分「loadUploadXxx」追加対応 by 川村
'*              : Rev 20.3.18  処理区分「kickExePreviewXxx」「previewFileXxx」追加対応 by 川村
'************************************************************************

'・モジュール
Private meModule As String
'・ProgramId
Private meProgramId As String
'・画面名
Private meProgramName As String
'・画面形式
Private meScreenFormat As String
'・スマホ専用画面有無
Private meRequireSmartphone As Boolean
'・タブレット専用画面有無
Private meRequireTablet As Boolean
'・メソッド名のコレクション
Private meMethodNameCollection As Collection
'・Ctpファイルを作成するメソッド名のコレクション
Private meCtpMethodNameCollection As Collection
'・JavaScript用メソッド名のコレクション
Private meJsMethodNameCollection As Collection
'・処理名のコレクション
Private meActionNameCollection As Collection

'************************************************************************
'*  関数名      : Public Sub Initialize()
'*  機能概要    : 一括初期化のためのメソッド
'*  引数        : ByVal vModuleName   : モジュール名
'*              : ByVal vProgramId    : ProgramId
'*              : ByVal vProgramName  : 画面名
'*              : ByVal vScreenFormat : 画面形式
'*              : ByVal vSmartphone   : スマホ専用
'*              : ByVal vTablet       : タブレット専用
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.7   モジュール名に"Xxx01sample"を追加・vProgramNameを追加 by 吉村
'*              : Rev 19.3.19  vScreenFormatを追加 by 吉村
'************************************************************************
Public Sub Initialize(ByVal vModuleName As String, ByVal vProgramId As String, ByVal vProgramName As String, ByVal vScreenFormat As String, ByVal vSmartphone As String, ByVal vTablet As String)
    '・モジュール
    Select Case vModuleName
    Case "Chourikoutei - 調理工程表"
        meModule = "Chourikoutei"
    Case "Hacchu4s - 仕入先発注"
        meModule = "Hacchu4s"
    Case "Hacchu - 発注"
        meModule = "Hacchu"
    Case "Juchu - 受注"
        meModule = "Juchu"
    Case "Kaikake - 買掛"
        meModule = "Kaikake"
    Case "Kintai - 勤怠"
        meModule = "Kintai"
    Case "Koguchi - 小口現金"
        meModule = "Koguchi"
    Case "Master - マスタメンテ"
        meModule = "Master"
    Case "Safety - 食の安心"
        meModule = "Safety"
    Case "Seikyu - 請求"
        meModule = "Seikyu"
    Case "Seisankanri - 生産管理"
        meModule = "Seisankanri"
    Case "Shift - シフト"
        meModule = "Shift"
    Case "Shiire - 仕入"
        meModule = "Shiire"
    Case "Transfer - データ送受信"
        meModule = "Transfer"
    Case "Uriage - 売上"
        meModule = "Uriage"
    Case "Urikake - 売掛"
        meModule = "Urikake"
    Case "Zaiko - 在庫"
        meModule = "Zaiko"
    Case "Xxx01sample - サンプル"
        meModule = "Xxx01sample"
    Case Else
        Err.Raise Number:=999, Description:="モジュール名が不正です：ProgramId=" & vProgramId & ", ModuleName=" & vModuleName
    End Select
    '・ProgramId
    meProgramId = vProgramId
    '・画面名
    meProgramName = vProgramName
    '・画面形式
    Select Case vScreenFormat
    Case "検索-明細", "単一"
        meScreenFormat = vScreenFormat
    Case Else
        Err.Raise Number:=999, Description:="画面形式が不正です：ProgramId=" & vProgramId & ", ScreenFormat=" & vScreenFormat
    End Select
    '・スマホ専用
    meRequireSmartphone = (vSmartphone = "必要")
    '・タブレット専用
    meRequireTablet = (vTablet = "必要")
    '・メソッド名のコレクション
    Set meMethodNameCollection = New Collection
    Set meCtpMethodNameCollection = New Collection
    Set meJsMethodNameCollection = New Collection
    Set meActionNameCollection = New Collection
End Sub


'************************************************************************
'*  関数名      : Public Sub AddMethod()
'*  機能概要    : メソッド名追加のためのメソッド
'*  引数        : ByVal vMethodName : メソッド名
'*  引数        : ByVal vActionName : 処理名
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.7   vActionNameを追加および、メソッドの種類を多数追加 by 吉村
'*              : Rev 19.10.21 処理区分「loadUploadXxx」追加対応 by 川村
'*              : Rev 20.3.18  処理区分「previewFileXxx」追加対応 by 川村
'************************************************************************
Public Sub AddMethod(ByVal vMethodName As String, ByVal vActionName As String)
    Select Case GetMethodType(vMethodName)
    Case "index", "loadUploadLayer", "loadUpload", "loadHistoryLayer", "loadLayer", "load", "uploadForm", "uploadFile", "upload"
        meMethodNameCollection.Add vMethodName
        meCtpMethodNameCollection.Add vMethodName
        meJsMethodNameCollection.Add vMethodName
    Case "goto", "openWindow", "previewFile"
        meJsMethodNameCollection.Add vMethodName
    Case Else
        meMethodNameCollection.Add vMethodName
        meJsMethodNameCollection.Add vMethodName
    End Select
    meActionNameCollection.Add vActionName, vMethodName
End Sub


'************************************************************************
'*  関数名      : Private Sub Class_Terminate()
'*  機能概要    : デストラクタ
'*  引数        : 無し
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Private Sub Class_Terminate()
    Set meMethodNameCollection = Nothing
End Sub

'************************************************************************
'*  関数名      : Property Get Module()
'*  機能概要    : モジュールの値を返す
'*  引数        : 無し
'*  戻り値      : モジュールの値
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Property Get Module() As String
    Module = meModule
End Property

'************************************************************************
'*  関数名      : Property Get ProgramId()
'*  機能概要    : ProgramIdを返す
'*  引数        : 無し
'*  戻り値      : ProgramId
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Property Get ProgramId() As String
    ProgramId = meProgramId
End Property

'************************************************************************
'*  関数名      : Property Get CamelProgramId()
'*  機能概要    : 先頭大文字でProgramIdを返す
'*  引数        : 無し
'*  戻り値      : 先頭大文字のProgramId
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Property Get CamelProgramId() As String
    CamelProgramId = UCase(Left$(meProgramId, 1)) & Mid$(meProgramId, 2, Len(meProgramId))
End Property

'************************************************************************
'*  関数名      : Property Get ProgramName()
'*  機能概要    : 画面名を返す
'*  引数        : 無し
'*  戻り値      : 画面名
'*  備考        :
'*  更新履歴    : Rev 19.3.13  新規作成 by 吉村
'************************************************************************
Property Get ProgramName() As String
    ProgramName = meProgramName
End Property

'************************************************************************
'*  関数名      : Property Get ScreenFormat()
'*  機能概要    : 画面形式を返す
'*  引数        : 無し
'*  戻り値      : 画面形式
'*  備考        :
'*  更新履歴    : Rev 19.3.19  新規作成 by 吉村
'************************************************************************
Property Get ScreenFormat() As String
    ScreenFormat = meScreenFormat
End Property

'************************************************************************
'*  関数名      : Property Get RequireSmartphone()
'*  機能概要    : スマホ専用画面有無を返す
'*  引数        : 無し
'*  戻り値      : スマホ専用画面有無
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Property Get RequireSmartphone() As Boolean
    RequireSmartphone = meRequireSmartphone
End Property

'************************************************************************
'*  関数名      : Property Get RequireTablet()
'*  機能概要    : タブレット専用画面有無を返す
'*  引数        : 無し
'*  戻り値      : タブレット専用画面有無
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Property Get RequireTablet() As Boolean
    RequireTablet = meRequireTablet
End Property

'************************************************************************
'*  関数名      : Property Get MethodNameCollection()
'*  機能概要    : メソッド名のコレクションを返す
'*  引数        : 無し
'*  戻り値      : メソッド名のコレクション
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Property Get MethodNameCollection() As Collection
    Set MethodNameCollection = meMethodNameCollection
End Property

'************************************************************************
'*  関数名      : Property Get CtpMethodNameCollection()
'*  機能概要    : Ctpファイルを作成するメソッド名のコレクションを返す
'*  引数        : 無し
'*  戻り値      : Ctpファイルを作成するメソッド名のコレクション
'*  備考        :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'************************************************************************
Property Get CtpMethodNameCollection() As Collection
    Set CtpMethodNameCollection = meCtpMethodNameCollection
End Property

'************************************************************************
'*  関数名      : Property Get JsMethodNameCollection()
'*  機能概要    : JavaScript用メソッド名のコレクションを返す
'*  引数        : 無し
'*  戻り値      : JavaScript用メソッド名のコレクション
'*  備考        :
'*  更新履歴    : Rev 19.3.7   新規作成 by 吉村
'************************************************************************
Property Get JsMethodNameCollection() As Collection
    Set JsMethodNameCollection = meJsMethodNameCollection
End Property

'************************************************************************
'*  関数名      : Property Get ActionNameCollection()
'*  機能概要    : JavaScript用メソッド名のコレクションを返す
'*  引数        : 無し
'*  戻り値      : JavaScript用メソッド名のコレクション
'*  備考        :
'*  更新履歴    : Rev 19.3.7   新規作成 by 吉村
'************************************************************************
Public Function GetActionName(ByVal vMethodName As String) As String
    Dim xActionName As String
    xActionName = meActionNameCollection.Item(vMethodName)
    GetActionName = xActionName
End Function

'************************************************************************
'*  関数名      : Public Function GetMethodType()
'*  機能概要    : メソッドの種類を取得する
'*  引数        : ByVal vMethodName : メソッド名
'*  戻り値      : メソッドの種類
'*  備考        : メソッドの種類一覧はRev 20.3.18現在以下の通り
'*              : ・初期表示（index）
'*              : ・情報取得（getXxx）
'*              : ・HTML読込（loadXxx）
'*              : ・レイヤHTML読込（loadLayerXxx）
'*              : ・更新処理（updateXxx）
'*              : ・登録処理（insertXxx）
'*              : ・削除処理（deleteXxx）
'*              : ・帳票生成（previewXxx）
'*              : ・帳票生成用Exe起動（kickExePreviewXxx）
'*              : ・帳票生成待ち合わせ（waitPreviewXxx）
'*              : ・ダウンロード用Exe起動（kickExeDownloadXxx）
'*              : ・ダウンロード待ち合わせ（waitDownloadXxx）
'*              : ・アップロードHTML読込（loadUploadXxx）
'*              : ・アップロードレイヤHTML読込（loadUploadLayer）
'*              : ・アップロードフォームHTML（uploadFormXxx）
'*              : ・ファイルアップロード処理（uploadFileXxx）
'*              : ・アップロード待ち合わせ（waitUploadXxx）
'*              : ・Exe起動（kickExeXxx）
'*              : ・待ち合わせ（waitXxx）
'*              : ・履歴レイヤHTML読込（loadHistoryLayerXxx）
'*              : ・帳票出力（previewFileXxx）
'*              : ・ファイルダウンロード（downloadFileXxx）
'*              : ・画面遷移（JS処理・gotoXxx）
'*              : ・ポップアップ（JS処理・openWindowXxx）
'*              :
'*  更新履歴    : Rev 18.6.27  新規作成 by 吉村
'*              : Rev 19.3.7   メソッドの種類を多数追加 by 吉村
'*              : Rev 19.10.21 処理区分「loadUploadXxx」追加対応 by 川村
'*              : Rev 20.3.18  処理区分「kickExePreviewXxx」「previewFileXxx」追加対応 by 川村
'************************************************************************
Public Function GetMethodType(ByVal vMethodName As String)
    Dim xMethodType As String
    If vMethodName = "index" Then
        xMethodType = "index"
        
    ElseIf InStr(vMethodName, "load") = 1 Then
        'load系
        If InStr(vMethodName, "loadUpload") = 1 Then
            'loadUpload系
            If InStr(vMethodName, "loadUploadLayer") = 1 Then
                xMethodType = "loadUploadLayer"
            Else
                xMethodType = "loadUpload"
            End If
            
        ElseIf InStr(vMethodName, "loadHistoryLayer") = 1 Then
            xMethodType = "loadHistoryLayer"
        ElseIf InStr(vMethodName, "loadLayer") = 1 Then
            xMethodType = "loadLayer"
        Else
            xMethodType = "load"
        End If
        
    ElseIf InStr(vMethodName, "update") = 1 Then
        xMethodType = "update"
        
    ElseIf InStr(vMethodName, "insert") = 1 Then
        xMethodType = "insert"
        
    ElseIf InStr(vMethodName, "delete") = 1 Then
        xMethodType = "delete"
        
    ElseIf InStr(vMethodName, "preview") = 1 Then
        'preview系
        If InStr(vMethodName, "previewFile") = 1 Then
            xMethodType = "previewFile"
        Else
            xMethodType = "preview"
        End If
        
    ElseIf InStr(vMethodName, "kickExe") = 1 Then
        'kickExe系
        If InStr(vMethodName, "kickExePreview") = 1 Then
            xMethodType = "kickExePreview"
        ElseIf InStr(vMethodName, "kickExeDownload") = 1 Then
            xMethodType = "kickExeDownload"
        Else
            xMethodType = "kickExe"
        End If
        
    ElseIf InStr(vMethodName, "wait") = 1 Then
        'wait系
        If InStr(vMethodName, "waitPreview") = 1 Then
            xMethodType = "waitPreview"
        ElseIf InStr(vMethodName, "waitDownload") = 1 Then
            xMethodType = "waitDownload"
        ElseIf InStr(vMethodName, "waitUpload") = 1 Then
            xMethodType = "waitUpload"
        Else
            xMethodType = "wait"
        End If
        
    ElseIf InStr(vMethodName, "get") = 1 Then
        xMethodType = "get"
        
    ElseIf InStr(vMethodName, "download") = 1 Then
        xMethodType = "download"
        
    ElseIf InStr(vMethodName, "upload") = 1 Then
        'upload系
        If InStr(vMethodName, "uploadForm") = 1 Then
            xMethodType = "uploadForm"
        ElseIf InStr(vMethodName, "uploadFile") = 1 Then
            xMethodType = "uploadFile"
        Else
            xMethodType = "upload"
        End If
        
    ElseIf InStr(vMethodName, "goto") = 1 Then
        xMethodType = "goto"
        
    ElseIf InStr(vMethodName, "openWindow") = 1 Then
        xMethodType = "openWindow"
        
    Else
        Err.Raise Number:=999, Description:="メソッド名が不正です：" & vMethodName
    End If
    
    GetMethodType = xMethodType
End Function


