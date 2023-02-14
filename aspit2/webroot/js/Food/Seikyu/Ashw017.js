const FILE_ID     = 'fil_upload';
const DIALOG_HEIGHT_CALC     = 25;
const MAX_MESSAGE_COUNT      = 50;
var js_arrCheckedList;
var strHakkoKaiso2Cd;
var strHakkoKaiso3Cd;
var strDefaultSyoninMsg;
var strDefaultKoukaiMsg;

$(function() {
    // コンボボックスの幅設定
    $(document).ready(function() {
        $(document).ready(function() {
            $('.js_eigyosyo').select2({
                dropdownAutoWidth: true,
                width: '40%',
            });
        });
        $(document).ready(function() {
            $('.js_uketori').select2({
                dropdownAutoWidth: true,
                width: '25%',
            });
        });
        $(document).ready(function() {
            $('.js_tenpo').select2({
                dropdownAutoWidth: true,
                width: '25%',
            });
        });
        $(document).ready(function() {
            $('.js_bumoncd').select2({
                dropdownAutoWidth: true,
                width: '25%',
            });
        });
        $(document).ready(function() {
            $('.js_tanto').select2({
                dropdownAutoWidth: true,
                width: '30%',
            });
        });
        $(document).ready(function() {
            $('.js_syoninroot').select2({
                dropdownAutoWidth: true,
                minimumResultsForSearch: -1,
                width: '10%',
            });
        });
    });
    $(document).ready(function() {
        setHakkoKaiso2CdList(strHakkoKaiso2Cd);
    });
    $('#sel_Uketori').change(function () {
        setHakkoKaiso2CdList();
    });
    $(document).ready(function() {
        setHakkoKaiso3CdList(strHakkoKaiso3Cd);
    });
    $('#sel_TenpoCd').change(function () {
        setHakkoKaiso3CdList();
    });



    // スクロールを禁止にする関数
    function disableScroll(event) {
        event.preventDefault();
    }

    //**********************************************************************
    // 条件：日付onblur
    //**********************************************************************
    $('.txt_calendar').blur(function () {
        let strDate = $(this).val();

        // 日付に値が入っている時に処理する
        if(strDate != ""){
            // 日付変換処理
            strDate = getConvertDate(strDate);
            $(this).val(strDate);
        }
    });


    //**********************************************************************
    // 条件：selectbox選択
    //**********************************************************************
    $('.js_selectbox').on('select2:select', function (e) {
        const data = e.params.data;
        if (data.id == ''){
            $(this).parent().find('.select_label').text('');
        } else {
            $(this).parent().find('.select_label').text(data.element.dataset.name);
        }
    });
    
    //処理の再実行不具合改修の為aspit_seikyu.jsから上書き
    $('#list_DispNum').change(function(){
        viewloadingWait();
        $('#form_type').val('');
        $('#sel_DispNum').val($('#list_DispNum').val());
        $('.search_form').submit();
    });

    //**********************************************************************
    // ダイアログ実装処理
    //**********************************************************************

    //**********************************************************************
    // 資料添付
    //**********************************************************************
    // モーダル表示
    $('.js_open_temp').click(function () {
        // スクロール禁止
        document.addEventListener('mousewheel', disableScroll, { passive: false });
        $('#overlay, .modal_window_temp').fadeIn();
    });

    // オーバーレイ部分クリックでモーダル閉じる
    $('.btn_close').click(function () {
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#fil_upload').val(null);
        $('#overlay, .modal_window_temp').fadeOut();

    });


    // 確認ダイアログ表示
    $('.btn_confirm').click(function () {

        var int_file_cnt = $('input[name="obj_tempfile[]"]').length;
        if(int_file_cnt === 0){
            showAlertDialog('ファイルが選択されていません');
            return false
        }

        if(checkBoxSelectCnt()){
            showConfirmDialog('ファイルを登録しますか?', executeFileUploadTask);
        }
    });

    // OKで実行する処理
    function executeFileUploadTask() {
        $('#form_type').val('upload');
        $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('#hid_Ashw017_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('.search_form').attr('action','');
        $('.search_form').submit();
        $('#overlay, .modal_window_temp').fadeOut();
    }

    //**********************************************************************
    // CSV出力
    //**********************************************************************
    // 確認ダイアログ表示
    $('#btn_output_csv').click(function () {
        showConfirmDialog('CSVを出力しますか?', executeTask, true);
    });

    // OKで実行する処理
    function executeTask() {
        $('#form_type').val('csv');
        $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('#hid_Ashw017_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('.search_form').submit();
    }

    //**********************************************************************
    // 一括承認
    //**********************************************************************
    // モーダル表示
    $('.js_open_approval').click(function () {
        // スクロール禁止
        document.addEventListener('mousewheel', disableScroll, { passive: false });
        if($("#txt_approval_message").val() === ""){
            $("#txt_approval_message").val(strDefaultSyoninMsg);
        }
        // 初期値は全てにチェックが入っている
        $('#overlay, .modal_window_approval').fadeIn();
    });

    // オーバーレイ部分クリックでモーダル閉じる
    $('.btn_close').click(function () {
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#overlay, .modal_window_approval').fadeOut();
    });

    // 確認ダイアログ表示
    $('#btn_approval').click(function () {
        if(!$('input[name="chk_ok_approval"]').prop('checked')){
            return false;
        }
        if(checkBoxSelectCnt()){
            showConfirmDialog('一括承認しますか?', executeApproval);
        }
    });

    // OKで実行する処理
    function executeApproval() {
        $('#form_type').val('approval');
        $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('#hid_Ashw017_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('.search_form').submit();
        $('#overlay, .modal_window_approval').fadeOut();
    }


    // ボタンの活性、非活性切り替え
    $('input[name="chk_ok_approval"]').change(function () {
        if($(this).prop('checked')){
            $('#btn_approval').removeClass("btn_gray");
            $('#btn_approval').addClass("btn_green");
            $('#btn_approval').addClass("btn_approval");
        }else{
            $('#btn_approval').addClass("btn_gray");
            $('#btn_approval').removeClass("btn_green");
            $('#btn_approval').removeClass("btn_approval");
        }
    });

    //**********************************************************************
    // 一括公開
    //**********************************************************************
    // モーダル表示
    $('.js_open_release').click(function () {
        // スクロール禁止
        document.addEventListener('mousewheel', disableScroll, { passive: false });
        if($("#txt_release_message").val() === ""){
            $("#txt_release_message").val(strDefaultKoukaiMsg);
        }
        // 初期値は全てにチェックが入っている
        $('#overlay, .modal_window_release').fadeIn();
    });

    // オーバーレイ部分クリックでモーダル閉じる
    $('.btn_close').click(function () {
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#overlay, .modal_window_release').fadeOut();
    });

    // 確認ダイアログ表示
    $('#btn_release').click(function () {
        //コメント文字数チェック
        strReleaseMessage = $('#txt_release_message').val();
        if(strReleaseMessage.length > MAX_MESSAGE_COUNT) {
            //コメント文字数がMAX_MESSAGE_COUNT以上なら
            showAlertDialog('コメント文字数を'+MAX_MESSAGE_COUNT+'文字以内にしてください');
            return false;
        }

        if(!$('input[name="chk_ok_release"]').prop('checked')){
            return false;
        }
        if(checkBoxSelectCnt()){
            showConfirmDialog('一括公開しますか?', executeRelease);
        }
    });

    // OKで実行する処理
    function executeRelease() {
        $('#form_type').val('release');
        $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('#hid_Ashw017_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('.search_form').submit();
        $('#overlay, .modal_window_release').fadeOut();
    }

    // ボタンの活性、非活性切り替え
    $('input[name="chk_ok_release"]').change(function () {
        if($(this).prop('checked')){
            $('#btn_release').removeClass("btn_gray");
            $('#btn_release').addClass("btn_green");
            $('#btn_release').addClass("btn_release");
        }else{
            $('#btn_release').addClass("btn_gray");
            $('#btn_release').removeClass("btn_green");
            $('#btn_release').removeClass("btn_release");
        }
    });
    //**********************************************************************
    // モーダル画面ダイアログ
    //**********************************************************************
    // 確認ダイアログ設定
    function showConfirmDialog(message, okFunction, bolNoLoadingFlg) {
        bolNoLoadingFlg = (typeof bolNoLoadingFlg === 'undefined' ) ? false : bolNoLoadingFlg;

        // Dialogを破棄する関数
        var _destroyDialog = function(dialogElement) {
            dialogElement.dialog('destroy');
            dialogElement.remove();
        };

        // Dialog要素(呼び出し毎に、動的に生成)
        var $dialog = $('<div></div>').text(message);

        // OKボタンに対応する関数を宣言
        // ※Dialogを破棄後、コールバック関数を実行する
        var _funcOk = function() {
            _destroyDialog($dialog);

            if (!bolNoLoadingFlg) {
                viewloadingWait();
            }

            if (okFunction) {
                okFunction();
            }
        };

        $dialog.dialog({
            modal: true,
            my: "center",
            at: "center",
            of: window,
            title: '確認',
            closeOnEscape: true,
            // 各ボタンの設定
            buttons: [
                { text: 'はい', click: _funcOk },
                { text: 'いいえ', click: function() { $(this).dialog('close'); } } // Dialogのcloseのみ
            ]
        });
    }


    //**********************************************************************
    // チェックボックスの存在、チェック数
    //**********************************************************************
    function checkBoxSelectCnt() {
        var cnt_checked = $('input[name="chk_Select[]"]:checked').length;
        var str_message = '1つ以上にチェックをしてください。';
        if(cnt_checked == 0){
            showAlertDialog(str_message);
            return false;
        }
        return true;
    }

    // ブラウザサイズ変更時も確認ダイアログは画面中央
    $(window).resize(function() {
        $(".ui-dialog-content").dialog("option", "position", {my: "center", at: "center", of: window});
    });

    //一括承認モーダル画面の制御
    $('input[name="chk_select_confirm_approval"] + span.checkbox_dummy_input_confirm').click(function () {
        let bolChecked = $('input[name="chk_select_confirm_approval"]').prop("checked");
        if(bolChecked){
            $('input[name="chk_select_confirm_approval"]').prop("checked", false);
        }else{
            $('input[name="chk_select_confirm_approval"]').prop("checked", true);

        }
    });
    //一括公開モーダル画面の制御
    $('input[name="chk_select_confirm_release"] + span.checkbox_dummy_input_confirm').click(function () {
        let bolChecked = $('input[name="chk_select_confirm_release"]').prop("checked");
        if(bolChecked){
            $('input[name="chk_select_confirm_release"]').prop("checked", false);
        }else{
            $('input[name="chk_select_confirm_release"]').prop("checked", true);

        }
    });

    $( 'input[name="reception_status"]:radio' ).change( function() {
        var strRadioVal = $(this).val();
        if(strRadioVal === '1'){
            $("#dd_specify_date").addClass("dd_disabled");
            $("#txt_KoukaiDate").addClass("disabled");
            $('#txt_KoukaiDate').attr('readonly',true);
            $("#div_dspecify_Hour").addClass("disabled");
            $("#div_dspecify_Minits").addClass("disabled");
        }else{
            $("#dd_specify_date").removeClass("dd_disabled");
            $("#txt_KoukaiDate").removeClass("disabled");
            $('#txt_KoukaiDate').attr('readonly',false);
            $("#div_dspecify_Hour").removeClass("disabled");
            $("#div_dspecify_Minits").removeClass("disabled");
        }
    });

    $('#reception_status1').click(function () {
        $("#dd_specify_date").addClass("dd_disabled");
        $("#txt_KoukaiDate").addClass("disabled");
        $('#txt_KoukaiDate').attr('readonly',true);
    });
    $('#reception_status2').click(function () {
        $("#txt_KoukaiDate").removeClass("disabled");
        $('#txt_KoukaiDate').attr('readonly',false);
    });

    //**********************************************************************
    // チェックボックスクリック時
    //**********************************************************************
    $('input[name="chk_Select[]"]').change(function () {

        if($(this).prop('checked')){
            js_arrCheckedList[$(this).attr("data-seikyuno")]["check"] = 1;
        }else{
            js_arrCheckedList[$(this).attr("data-seikyuno")]["check"] = 0;
        }
    });

    //**********************************************************************
    // チェックボックス全選択処理
    //**********************************************************************
    $('#chk_Select_all').change(function () {
        //チェック時のみダイアログ表示
        if ($('#chk_Select_all').prop('checked')) {
            showConfirmDialog('全ページの請求書を選択します。よろしいでしょうか？',checkBoxSelect,checkBoxAllBack, true);
        } else {
            checkBoxSelect();
        }
    });
});

    // アラートメッセージ出力
function showAlertDialog(message) {
    // Dialogを破棄する関数
    var _destroyDialog = function(dialogElement) {
        dialogElement.dialog('destroy');
        dialogElement.remove();
    };

    // Dialog要素(呼び出し毎に、動的に生成)
    var $dialog = $('<div></div>').text(message);
    $dialog.dialog({
        modal: true,
        my: "center",
        at: "center",
        of: window,
        title: '確認',
        closeOnEscape: true,
        // 各ボタンの設定
        buttons: [
            { text: '閉じる', click: function() { $(this).dialog('close'); } } // Dialogのcloseのみ
        ]
    });
}

//**********************************************************************
// チェックボックスをALL選択、解除
//**********************************************************************
function checkBoxSelect() {
    if ($('#chk_Select_all').prop('checked')) {
        $('input[name="chk_Select[]"]').prop('checked', true);
        setCheckBoxJson(1);
    } else {
        $('input[name="chk_Select[]"]').prop('checked', false);
        setCheckBoxJson(0);
    }
}

//**********************************************************************
// チェックボックスをALL選択、解除(JSON処理) intKbn=0 チェックボックスOFF intKbn=1 チェックボックスON
//**********************************************************************
function setCheckBoxJson(intKbn) {
    if ( intKbn == 1){
      Object.keys(js_arrCheckedList).forEach(function (key) {
          js_arrCheckedList[key].check = 1;
      });
    }else {
      Object.keys(js_arrCheckedList).forEach(function (key) {
          js_arrCheckedList[key].check = 0;
      });
    }
}

//**********************************************************************
// ALL選択チェックボックスを戻す
//**********************************************************************
function checkBoxAllBack() {
    if ($('#chk_Select_all').prop('checked')) {
        $('#chk_Select_all').prop('checked', false);
    } else {
        $('#chk_Select_all').prop('checked', true);
    }
}

//**********************************************************************
// 添付ファイルデータ作成
//**********************************************************************
function setFileObject(create_tag, objfile, objid) {
    const reader = new FileReader();
	reader.addEventListener('load', event => {
        if(!checkFileDataSizeMax(objfile.size)){
            showAlertDialog('取込ファイルのサイズが5MBを超えています。');
            return false;
        }
        if(!checkFileDataSizeZero(objfile.size)){
            showAlertDialog('取込ファイルのサイズが0バイトです。');
            return false;
        }
        //画面個別のjsで実行
        if(!checkFileData()){
            showAlertDialog('添付できるファイル数は5件までです。');
            return false;
        }

        createFileData(create_tag, objfile, event.target.result);
        $('#'+ objid).val(null);
	});
	reader.readAsDataURL(objfile);
}


//**********************************************************************
// 添付ファイルサイズチェック（上限）
//**********************************************************************
function checkFileDataSizeMax(intFileSize) {

    if(intFileSize > intUploadSizeData){
        return false;
    }else{
        return true;
    }
}
//**********************************************************************
// 添付ファイルサイズチェック（0byte）
//**********************************************************************
function checkFileDataSizeZero(intFileSize) {

    if(intFileSize == 0){
        return false;
    }else{
        return true;
    }
}

//**********************************************************************
// 添付ファイル件数チェック
//**********************************************************************
function checkFileData() {
    var elm = document.getElementsByClassName('filedata');

    //添付ファイルは5件までとする
    if ( elm.length <= 4)
    {
        $('#drop_area').html('ここにファイルをドロップしてください<br>または');
        $('#upfile_area').removeClass('close');
    }
    else
    {
        $('#drop_area').text('添付ファイルは５件まで登録できます');
        $('#upfile_area').addClass('close');
    }

    if(elm.length >= 5){
        return false;
    }else{
        return true;
    }
}

//**********************************************************************
// 添付ファイルデータ削除
//**********************************************************************
function delFileData(data_no) {
    //ダイアログの高さを小さくする
    let elmheight = $('#modal_window_temp_area').outerHeight();
    let setheight = parseInt(elmheight) - DIALOG_HEIGHT_CALC;
    $('#modal_window_temp_area').css('height', setheight + 'px');

    //オブジェクト削除
    var elm = document.getElementsByClassName('data_no' + data_no);
    $(elm[0]).remove();
    checkFileData();
}

//**********************************************************************
// 添付ファイルデータ作成
//**********************************************************************
function createFileData(create_tag, objfile, base64_data) {
    //作成番号採番
    var data_no = parseInt($('#file_data_no').val()) + 1;
    $('#file_data_no').val( data_no );

    //ダイアログの高さを大きくする
    var elmheight = $('#modal_window_temp_area').outerHeight();
    var setheight = parseInt(elmheight) + DIALOG_HEIGHT_CALC;
    $('#modal_window_temp_area').css('height', setheight + 'px');

    //**********************************************************************
    // 定義
    //**********************************************************************
    //隠し項目の定義
    var objAttr_base64 = {
        type   :"hidden",
        name    :"obj_tempfile[]",
        value   :base64_data,
    };
    var objAttr_name = {
        type   :"hidden",
        name    :"txt_tempfile_name[]",
        value   :objfile.name,
    };
    var objAttr_size = {
        type   :"hidden",
        name    :"obj_tempfile_size[]",
        value   :objfile.size,
    };
    var objAttr_del = {
        href    :"javascript:delFileData(" + data_no + ");",
        class   :"btn modal_btn_del",
        innerHTML    :"削除",
    };
    var objAttr_div = {
        name    :"filedata",
        class   :"filedata data_no" + data_no,
    };

    //生成タグ定義
    var body = document.getElementsByTagName(create_tag)[0];
    var tag_div = document.createElement("div");
    var tag_input_base64 = document.createElement("input");
    var tag_input_name = document.createElement("input");
    var tag_input_size = document.createElement("input");
    var tag_a = document.createElement("a");

    //**********************************************************************
    // 属性付与
    //**********************************************************************
    //隠し項目の属性セット
    for(let i of Object.entries(objAttr_base64)){
        tag_input_base64.setAttribute(i[0],i[1]);
    }
    for(let i of Object.entries(objAttr_name)){
        tag_input_name.setAttribute(i[0],i[1]);
    }
    for(let i of Object.entries(objAttr_size)){
        tag_input_size.setAttribute(i[0],i[1]);
    }
    //削除ボタンの属性セット
    for(let i of Object.entries(objAttr_del)){
        tag_a.setAttribute(i[0],i[1]);
    }
    //親のDIV属性セット
    for(let i of Object.entries(objAttr_div)){
        tag_div.setAttribute(i[0],i[1]);
    }

    var tag_span = document.createElement("span");
    tag_span.innerHTML = objfile.name;
    tag_span.setAttribute("class", "filedata_name");
    tag_a.innerHTML = "削除";

    //**********************************************************************
    // タグ生成
    //**********************************************************************
    tag_div.appendChild(tag_input_base64);
    tag_div.appendChild(tag_input_name);
    tag_div.appendChild(tag_input_size);
    tag_div.appendChild(tag_a);
    tag_div.appendChild(tag_span);
    body.appendChild(tag_div);
}

//**********************************************************************
// 検索フォーム送信
//**********************************************************************
function searchFormSubmit() {
    $('#now_page').val('1'); //検索時は1ページ目にリセット
    $('.search_form').attr('action','');
    $('#form_type').val('');
    $('.search_form').submit();
};

//**********************************************************************
// 請求書詳細遷移
//**********************************************************************
function gotoSyosai(strSeikyusyoNo, strKaiteiNo) {
    $('#hid_seikyusyo_no').val(strSeikyusyoNo);
    $('#hid_kaitei_no').val(strKaiteiNo);
    $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('#hid_Ashw017_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('.search_form').attr('action','./Ashw018');
    $('.search_form').submit();
};


//**********************************************************************
// 受取側によって店舗名のセレクトボックス制御
//**********************************************************************
function setHakkoKaiso2CdList(strKaiso2Cd = ''){
    // 親の選択が変更された場合、子の表示を変更しつつ処理する
    var kigyo_val = $('#sel_Uketori').val();
    $('#sel_TenpoCd' + ' >option').remove();
    var js_selectKaiso2Cd = js_arrHakkoKaiso2CdList[kigyo_val];
    var selected_kaiso2cd = document.getElementById('sel_TenpoCd');
    var kaiso2cd_option = document.createElement('option');
    kaiso2cd_option.value = 0;
    kaiso2cd_option.textContent = '未設定';

    //初期表示は未設定にする
    kaiso2cd_option.setAttribute("selected", true);
    selected_kaiso2cd.appendChild(kaiso2cd_option);
    $('#sel_TenpoCd').trigger('change')
    kaiso2cd_option.setAttribute("selected", false);

    Object.keys(js_arrHakkoKaiso2CdList).forEach(function (key) {
        if(key === kigyo_val) {
            Object.keys(js_selectKaiso2Cd).forEach(function (key) {
                var kaiso2cd_option = document.createElement('option');
                kaiso2cd_option.value = key;
                kaiso2cd_option.textContent = js_selectKaiso2Cd[key];
                //検索条件の引継ぎ
                if(strKaiso2Cd === key){
                    kaiso2cd_option.setAttribute("selected", true);
                }
                selected_kaiso2cd.appendChild(kaiso2cd_option);
            });

        }
    });
  }


//**********************************************************************
// 受取側によって店舗名のセレクトボックス制御
//**********************************************************************
function setHakkoKaiso3CdList(strKaiso3Cd = ''){
    // 親の選択が変更された場合、子の表示を変更しつつ処理する
    var kigyo_val = $('#sel_TenpoCd').val();

    $('#sel_BumonCd' + ' >option').remove();
    var js_selectkaiso3cd = js_arrHakkoKaiso3CdList[kigyo_val];
    var selected_kaiso3cd = document.getElementById('sel_BumonCd');
    var kaiso3cd_option = document.createElement('option');
    kaiso3cd_option.value = 0;
    kaiso3cd_option.textContent = '未設定';

    //初期表示は未設定にする
    kaiso3cd_option.setAttribute("selected", true);
    selected_kaiso3cd.appendChild(kaiso3cd_option);
    $('#sel_BumonCd').trigger('change')
    kaiso3cd_option.setAttribute("selected", false);

    Object.keys(js_arrHakkoKaiso3CdList).forEach(function (key) {
        if(key === kigyo_val) {
            Object.keys(js_selectkaiso3cd).forEach(function (key) {
                var kaiso3cd_option = document.createElement('option');
                kaiso3cd_option.value = key;
                kaiso3cd_option.textContent = js_selectkaiso3cd[key];
                //検索条件の引継ぎ
                if(strKaiso3Cd === key){
                    kaiso3cd_option.setAttribute("selected", true);
                }
                selected_kaiso3cd.appendChild(kaiso3cd_option);
            });

        }
    });
  }



//**********************************************************************
// 添付ファイルダイアログイベント処理
//**********************************************************************
var func;
if(typeof funcClass === 'undefined') {
	var funcClass = function(){
		this.init();
	}
}

funcClass.prototype = {
	init: function () {
	},
	ready: function() {
		func.setDragFile();
	},
	loaded: function() {
	},
	setDragFile: function(){
		var fileArea = document.getElementById('drop_area');
		var fileInput = document.getElementById(FILE_ID);

		fileArea.addEventListener('dragover', function(e){
			e.preventDefault();
			fileArea.classList.add('dragover');
		});

		fileArea.addEventListener('dragleave', function(e){
			e.preventDefault();
			fileArea.classList.remove('dragover');
		});

		fileArea.addEventListener('drop', function(e){
			e.preventDefault();
			fileArea.classList.remove('dragover');
			var files = e.dataTransfer.files;
			fileInput.files = files;

			if(typeof files[0] !== 'undefined') {
				func.setFile(files[0]);
			} else {
				func.removeFile();
			}
		});

		fileInput.addEventListener('change', function(e){
			var file = e.target.files[0];
			if(typeof e.target.files[0] !== 'undefined') {
				func.setFile(file);
			} else {
				func.removeFile();
			}
		}, false);
	},
	setFile: function(file){
		// var _upFileWrap = document.getElementById('upfile_area');
		// _upFileWrap.className = 'selected';
		setFileObject('temp_object_list', file, FILE_ID);
	},
	removeFile: function(){
		// var _upFileWrap = document.getElementById('upfile_area');
		// _upFileWrap.className = '';
	}
};

//ページインデックス処理用ページ移動
//.search_form フォームの #now_page hidden項目に値をセットして送信
//aspit_seikyu.jsの同関数をチェックボックス保持の為上書きする
function page_index_goto_page(page_no) {
    $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('#hid_Ashw017_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('#now_page').val(page_no);
    $('#form_type').val('');
    $('.search_form').submit();
};

func = new funcClass();

document.addEventListener("DOMContentLoaded", function(e) {
	func.ready();
});

window.addEventListener('load', function(){
	func.loaded();
});
