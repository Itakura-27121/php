const FILE_ID     = 'fil_upload';
const DIALOG_HEIGHT_CALC     = 25;
const FILE_COUNT     = 5; //発行・受取での添付ファイル上限
var js_arrCheckedList;
var strHakkoKaiso2Cd;
var strDefaultSyoninMsg;

$(function() {
    // コンボボックスの幅設定
    $(document).ready(function() {
        $(document).ready(function() {
            $('.js_kaiso2cd').select2({
                dropdownAutoWidth: true,
                width: '40%',
            });
        });
        $(document).ready(function() {
            $('.js_hakko_kaiso1cd').select2({
                dropdownAutoWidth: true,
                width: '25%',
            });
        });
        $(document).ready(function() {
            $('.js_hakko_kaiso2cd').select2({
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
            $('.js_syoninumu').select2({
                dropdownAutoWidth: true,
                minimumResultsForSearch: -1,
                width: '10%',
            });
        });
    });
    $(document).ready(function() {
        setHakkoKaiso2CdList(strHakkoKaiso2Cd);
    });
    $('#sel_HakkoKaiso1Cd').change(function () {
        setHakkoKaiso2CdList();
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
        if(strDate !== ""){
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
        if (data.id === ''){
            $(this).parent().find('.select_label').text('');
        } else {
            $(this).parent().find('.select_label').text(data.element.dataset.name);
        }
    });


    //**********************************************************************
    // 条件：請求書金額(税込)onblur
    //**********************************************************************
    $('.txt_kin').focus(function () {
        let strKingaku = $(this).val();
        strKingaku = strKingaku.replace(/,/g, '');
        $(this).val(strKingaku);
    });
    $('.txt_kin').blur(function () {
        let strKingaku = $(this).val();
        strKingaku = strKingaku.replace(/,/g, '');
        strComma = Number(strKingaku).toLocaleString();

        //0を入力された場合と空入力の場合を分ける
        if(strComma === '0' && strKingaku === ''){
            $(this).val('');
            return;
        }
        $(this).val(strComma);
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
    // CSV出力
    //**********************************************************************
    // 確認ダイアログ表示
    $('#btn_output_csv').click(function () {
        showConfirmDialog('CSVを出力しますか?', executeTask, false, true);
    });

    // OKで実行する処理
    function executeTask() {
        $('#form_type').val('csv');
        $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('#hid_Asuw008_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('.search_form').submit();
    }

    //**********************************************************************
    // 一括確認
    //**********************************************************************
    // モーダル表示
    $('.js_open_confirm').click(function () {
        // スクロール禁止
        document.addEventListener('mousewheel', disableScroll, { passive: false });
        // 初期値は全てにチェックが入っている
        $('#overlay, .modal_window_confirm').fadeIn();
    });

    // オーバーレイ部分クリックでモーダル閉じる
    $('.btn_close').click(function () {
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#overlay, .modal_window_confirm').fadeOut();
    });

    // 確認ダイアログ表示
    $('#btn_confirm').click(function () {
        if(!$('input[name="chk_ok_confirm"]').prop('checked')){
            return false;
        }
        if(checkBoxSelectCnt()){
            showConfirmDialog('一括確認しますか?', executeConfirm, false);
        }
    });

    // OKで実行する処理
    function executeConfirm() {
        $('#form_type').val('confirm');
        $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('.search_form').submit();
        $('#overlay, .modal_window_confirm').fadeOut();
    }

    // ボタンの活性、非活性切り替え
    $('input[name="chk_ok_confirm"]').change(function () {
        if($(this).prop('checked')){
            $('#btn_confirm').removeClass("btn_gray");
            $('#btn_confirm').addClass("btn_green");
            $('#btn_confirm').addClass("btn_confirm");
        }else{
            $('#btn_confirm').addClass("btn_gray");
            $('#btn_confirm').removeClass("btn_green");
            $('#btn_confirm').removeClass("btn_confirm");
        }
    });

    //**********************************************************************
    // 一括承認
    //**********************************************************************
    // モーダル表示
    $('.js_open_approval').click(function () {
        // スクロール禁止
        document.addEventListener('mousewheel', disableScroll, { passive: false });
        $("#txt_approval_message").val(strDefaultSyoninMsg);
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
            showConfirmDialog('一括承認しますか?', executeApproval, false);
        }
    });

    // OKで実行する処理
    function executeApproval() {
        $('#form_type').val('approval');
        $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
        $('#hid_Asuw008_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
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
    // PDFアイコンクリック
    //**********************************************************************
    // モーダル表示
    $('.pdf_cell').click(function () {

        //ダウンロードリンクの追加
        $('#tenpu_file_hakko').empty();
        $('#tenpu_file_uketori').empty();

        //プレビューエリアの追加
        $('#pdf_preview_div').append('<div class="pdf_preview_btn_div"><a href="javascript:void();" class="btn btn_preview no_loading" id="btn_preview">しばらくお待ちください</a></div>');

        $('#hid_riyosyakbn_pdf').val($(this).attr("data-riyosyakbn"));
        $('#hid_kaiso1cd_pdf').val($(this).attr("data-kaiso1cd"));
        $('#hid_seikyusyono_pdf').val($(this).attr("data-seikyusyono"));
        $('#hid_kaiteino_pdf').val($(this).attr("data-kaiteino"));

        let intHakkoFileCnt = 0;
        let intUketoriFileCnt = 0;
        for(let i = 1;i<=FILE_COUNT;i++){
            //添付ファイルダウンロードリンク作成
            if($(this).attr("data-hakkotenpu_nm" + i) !== ''){
                $('#tenpu_file_hakko').append('<dd><a class="link no_loading" onclick=\'javascript:getTenpuFile("'+  $(this).attr("data-hakkotenpu_uuid" + i) + '");\'>・' + $(this).attr("data-hakkotenpu_nm" + i) + '</a></dd>');
                intHakkoFileCnt++;
            }
            if($(this).attr("data-uketoritenpu_nm" + i) !== ''){
                $('#tenpu_file_uketori').append('<dd><a class="link no_loading" onclick=\'javascript:getTenpuFile("'+  $(this).attr("data-uketoritenpu_uuid" + i) + '");\'>・' + $(this).attr("data-uketoritenpu_nm" + i) + '</a></dd>');
                intUketoriFileCnt++;
            }
        }

        //ダウンロードファイルがない場合は表示しない
        if(intHakkoFileCnt !== 0){
            $('#tenpu_file_hakko').prepend('<dt class="font_bold">添付ファイル（発行側）</dt>');
        }
        if(intUketoriFileCnt !== 0){
            $('#tenpu_file_uketori').prepend('<dt class="font_bold">添付ファイル（受取側）</dt>');
        }

        getPdfPath();
        // スクロール禁止
        document.addEventListener('mousewheel', disableScroll, { passive: false });
        $('#overlay, .modal_window_pdf').fadeIn();
    });

    // オーバーレイ部分クリックでモーダル閉じる
    $('.btn_close').click(function () {
        $('#pdf_preview_div').empty();
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#overlay, .modal_window_pdf').fadeOut();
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
    // モーダル画面ダイアログ
    //**********************************************************************
    // 確認ダイアログ設定
    function showConfirmDialog(message, okFunction, ngFunction = false, bolNoLoadingFlg = false) {
        // Dialogを破棄する関数
        const _destroyDialog = function(dialogElement) {
            dialogElement.dialog('destroy');
            dialogElement.remove();
        };

        // Dialog要素(呼び出し毎に、動的に生成)
        let $dialog = $('<div></div>').text(message);

        // OKボタンに対応する関数を宣言
        // ※Dialogを破棄後、コールバック関数を実行する
        const _funcOk = function() {
            _destroyDialog($dialog);

            if (!bolNoLoadingFlg) {
                viewloadingWait();
            }

            if (okFunction) {
                okFunction();
            }
        };

        const _funcNg = function() {
            _destroyDialog($dialog);
            if (ngFunction) {
                ngFunction();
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
                { text: 'いいえ', click: _funcNg }
            ]
        });
    }

    // アラートメッセージ出力
    function showAlertDialog(message) {
        // Dialogを破棄する関数
        const _destroyDialog = function(dialogElement) {
            dialogElement.dialog('destroy');
            dialogElement.remove();
        };

        // Dialog要素(呼び出し毎に、動的に生成)
        let $dialog = $('<div></div>').text(message);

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
    // チェックボックスの存在、チェック数
    //**********************************************************************
    function checkBoxSelectCnt() {
        const cnt_checked = $('input[name="chk_Select[]"]:checked').length;
        const str_message = '請求書を選択してください。';
        if(cnt_checked === 0){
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
    //一括確認モーダル画面の制御
    $('input[name="chk_select_confirm_confirm"] + span.checkbox_dummy_input_confirm').click(function () {
        let bolChecked = $('input[name="chk_select_confirm_confirm"]').prop("checked");
        if(bolChecked){
            $('input[name="chk_select_confirm_confirm"]').prop("checked", false);
        }else{
            $('input[name="chk_select_confirm_confirm"]').prop("checked", true);

        }
    });

    $( 'input[name="reception_status"]:radio' ).change( function() {
        const strRadioVal = $(this).val();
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

function getPdfPath(){
    const csrf = $('input[name=_csrfToken]').val();
    $('#btn_preview').attr('href', 'javascript: void(0)');
    $('#btn_preview').addClass('btn_loading');
    $('#btn_preview').text('しばらくお待ちください…');

    const strRiyosyaKbn =  $('#hid_riyosyakbn_pdf').val();
    const strKaiso1Cd =  $('#hid_kaiso1cd_pdf').val();
    const strSeikyusyoNo =  $('#hid_seikyusyono_pdf').val();
    const strKaiteiNo =  $('#hid_kaiteino_pdf').val();

    $.ajax({
        url: './Asuw008',
        data: {form_type:'pdf'
                ,riyosya_kbn:strRiyosyaKbn
                ,kaiso1cd:strKaiso1Cd
                ,seikyusyo_no:strSeikyusyoNo
                ,kaitei_no:strKaiteiNo
                },
        type: "POST",
        timeout: 0,
        cache: false,
        dataType: "text",
        beforeSend: function(xhr) {
             xhr.setRequestHeader('X-CSRF-Token', csrf);
        },
        success: function (data) {

            $('#pdf_preview_div').empty();
            //PDFデータが無い場合
            if(data === 'not_found'){
                $('#pdf_preview_div').append('<div>PDFデータが見つかりませんでした。時間をおいてやり直してください。</div>');

            }else if(data === 'coming_soon'){
                $('#pdf_preview_div').append('<div>請求書イメージ作成中です。しばらくお待ちください。</div>');
            }else{
                $('#pdf_preview_div').append('<embed class="pdf_preview_embed" src="' + data + '"></embed>');

            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showAlertDialog('PDFファイル取得に失敗しました。');
        }
    });
}

function getTenpuFile(strUUID){
    $('#hid_tenpu_download_uuid').val(strUUID);
    $('#form_type').val('tenpu_download');
    $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('#hid_Asuw008_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('.search_form').submit();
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
    if ( intKbn === 1){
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
// 検索フォーム送信
//**********************************************************************
function searchFormSubmit() {
    $('#now_page').val('1'); //検索時は1ページ目にリセット
    $('#form_type').val('');
    $('.search_form').attr('action','');
    $('.search_form').submit();
};

//**********************************************************************
// 請求書詳細遷移
//**********************************************************************
function gotoSyosai(strSeikyusyoNo, strKaiteiNo, intKaiso1Cd, intRiyosyaKbn) {
    $('#hid_seikyusyo_no').val(strSeikyusyoNo);
    $('#hid_kaitei_no').val(strKaiteiNo);
    $('#hid_kaiso1_cd').val(intKaiso1Cd);
    $('#hid_riyosya_kbn').val(intRiyosyaKbn);
    $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('#hid_Asuw008_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('.search_form').attr('action','./Asuw009');
    $('.search_form').submit();
};

//**********************************************************************
// 階層1CDによって階層2CDのセレクトボックス制御
//**********************************************************************
function setHakkoKaiso2CdList(strKaiso2Cd = ''){
    // 親の選択が変更された場合、子の表示を変更しつつ処理する
    const arrKaiso1CdVal = $('#sel_HakkoKaiso1Cd').val().split(',');
    $('#sel_HakkoKaiso2Cd' + ' >option').remove();
    const js_selectKaiso2Cd = js_arrHakkoKaiso2CdList[arrKaiso1CdVal[0]];
    let selected_kaiso2cd = document.getElementById('sel_HakkoKaiso2Cd');
    let kaiso2cd_option = document.createElement('option');
    kaiso2cd_option.value = 0;
    kaiso2cd_option.textContent = '未設定';

    //初期表示は未設定にする
    kaiso2cd_option.setAttribute("selected", true);
    selected_kaiso2cd.appendChild(kaiso2cd_option);
    $('#sel_HakkoKaiso2Cd').trigger('change')
    kaiso2cd_option.setAttribute("selected", false);

    selected_kaiso2cd.appendChild(kaiso2cd_option);
    Object.keys(js_arrHakkoKaiso2CdList).forEach(function (key) {
        if(key === arrKaiso1CdVal[0]) {
            Object.keys(js_selectKaiso2Cd).forEach(function (key) {
                let kaiso2cd_option = document.createElement('option');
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
// 企業名と店舗名によって部門名のセレクトボックス制御
//**********************************************************************
$(function(){
    //selectタグ（親） が変更された場合
    const len = $('#shounin_table tr').length - 1;
    for (let i = 0; i <= len; i++) {
    }
  });


//ページインデックス処理用ページ移動
//.search_form フォームの #now_page hidden項目に値をセットして送信
//aspit_seikyu.jsの同関数をチェックボックス保持の為上書きする
function page_index_goto_page(page_no) {
    $('#json_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('#hid_Asuw008_arrCheckedList').val(JSON.stringify(js_arrCheckedList));
    $('#now_page').val(page_no);
    $('#form_type').val('');
    $('.search_form').submit();
};
