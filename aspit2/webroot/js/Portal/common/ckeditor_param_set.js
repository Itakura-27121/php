//リッチテキストエディタのパラメータ設定
	// paramオブジェクトに各種パラメータ値を設定していく
	var param = {};

	// ツールバーに表示するカスタムボタンの設定
	param.toolbar = [
		["Maximize"],
		["Undo","Redo"],
		["FontSize"],
		["Bold", "Italic", "Underline", "Strike", "-", "Subscript", "Superscript", "-", "TextColor", "BGColor", "-", "RemoveFormat"],
		["NumberedList", "BulletedList", "-", "Outdent", "Indent"],
		["JustifyLeft", "JustifyCenter", "JustifyRight"],
		["Link", "Unlink", "Anchor"],
		'/',
		["ShowBlocks"],
		["Image", "Table", "HorizontalRule", "Smiley", "SpecialChar", "PageBreak"],
		["Source"]
	];

	// 内容に設定した添付ファイルのアップロードスクリプト
	param.filebrowserImageUploadUrl = "<%=[MY_URL]%>/ckeditor/plugins/fileSelect/fileUpload.ashx?<%=[C_QRY_USERID]%>=<%#mysTempUserDirectory%>";
	// ckeditorの表示レイアウト：ckeditor/skins/以下に存在するレイアウトを指定している
	param.skin = "office2013";
	// ckeditorはifremeで表現しているため、ckeditor内にもcssを反映させるためのcss設定
	param.contentsCss = ["css/faq110.css?v=<%#mysParameterTime%>","ckeditor/contents.css?v=<%#mysParameterTime%>"];
	// デフォルトでckeditorはelement, style, class等が実行できないのでそれを解除する設定
	param.allowedContent = true;
	// デフォルトでサイズ変更できる設定、falseでリサイズできないように設定。
	// trueでできるはずだけど、サイズ変更できる部分が隠れてしまっている状態。
	param.resize_enabled = true;
	// ckeditorにプラグインをインポートする設定、ckeditor/plugins/以下のプラグインnameを設定する
	param.extraPlugins = "autogrow";
	// 指定のプラグイン無効化する設定
	param.removePlugins = "elementspath";

	// ENTERボタンを押した場合、段落タグを挿入する設定
	//param.enterMode = CKEDITOR.ENTER_P;
	// ENTERボタンを押した場合、改行タグを挿入する設定
	param.enterMode = CKEDITOR.ENTER_BR;
	// Shift+ENTERボタンを押した場合、改行タグを挿入する設定
	param.shiftEnterMode = CKEDITOR.ENTER_BR;

	param.pasteFromWordRemoveFontStyles = false;
	param.pasteFromWordRemoveStyles = false;
	// 出力を HTML エンコードして出力する：true
	param.htmlEncodeOutput = true;


	param.autoGrow_onStartup = true;
	// スペルチェック機能off=false
	param.scayt_autoStartup = false;

	// ハイパーリンク情報ボタンをクリックした時の設定画面の表示タイプの指定、「advanced」で詳細な設定画面になるらしい
	param.removeDialogTabs = "image:Link;image:advanced;link:advanced;link:target;table:advanced";
	// 画像アップロードボタン押した時、画像アップロード窓の「プレビュー」エリア内に表示するテキスト文言の設定「ここにプレビューを表示します」など
	param.image_previewText = '<%#myCDefaultComment%>';

	param.on = {
		// instanceReady:CKEditor インスタンスの準備完了をキャッチする
		instanceReady:function(evt){
			$(".cke_bottom").css("display", "none");
		}
	}

	// ckeditorを利用するテキストエリアのid値を指定
	if(CKEDITOR){
		CKEDITOR.replace('txtFaq', param);
	}