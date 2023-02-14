const FILE_ID = 'fil_upload';
const DIALOG_HEIGHT_CALC = 25;
const MAX_MESSAGE_COUNT = 50;

$(function() {
    $(document).ready(function() {
    
    new jBox('Tooltip', {
        attach: '.tooltip.syonin_comment',
        trigger: 'click',
        adjustPosition: true,
        adjustTracker: true,
        closeButton: true,
        closeOnEsc: true,
        closeOnClick: 'body',
        addClass: 'tooltip_syonin_comment_border',
        position: {
            x: 'left',
            y: 'center'
        },
        outside: 'x'
    });

    //担当者変更セレクト
    $(document).ready(function() {
        $('#sel_approval_manager').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });
    });

    if(typeof intFileCounter !== "undefined" && intFileCounter) {
        daialog_height_chenge(intFileCounter);
    }
});

    //タイトル設定（コントロール内で遷移するためレイアウトのタイトルをJSで変更）
    $('#strHeaderTitle').text(strTitleName);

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
    $('.overlay').click(function () {
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#fil_upload').val(null);
        $('#overlay, .modal_window_temp').fadeOut();
        $('#pdf_preview_div').empty();
        $('#overlay, .modal_window_pdf').fadeOut();
    });

    // 確認ダイアログ表示
    $('.btn_confirm').click(function () {

        var int_file_cnt = $('input[name="obj_tempfile[]"]').length;
        if(intFileCounter === 0 && int_file_cnt === 0){
            showAlertDialog('ファイルが選択されていません');
            return false
        }
        showConfirmDialog('ファイルを登録（削除）しますか?', executeFileUploadTask);
    });

    // OKで実行する処理
    function executeFileUploadTask() {
        $('#hid_fileUpload').val('1');
        $('.data_form').submit();
        $('#overlay, .modal_window_temp').fadeOut();
    }

    //**********************************************************************
    // 承認・差戻
    //**********************************************************************
    //承認ボタンクリック
    $('#btn_shonin').click(function() {
        //コメント文字数チェック
        strShoninComment = $('#txt_shonin_comment').val();
        if(strShoninComment.length > MAX_MESSAGE_COUNT) {
            //コメント文字数がMAX_MESSAGE_COUNT以上なら
            alert('コメント文字数を'+MAX_MESSAGE_COUNT+'文字以内にしてください');
            bolErrorFlg = true;
        } else {
            //項目設定
            $('#hid_shoninmodoshi').val(1); //承認
            $('.data_form').submit();
            viewloadingWait();
        }
    });

    //差戻ボタンクリック
    $('#btn_sashimodoshi').click(function() {
        if(confirm('差戻します。よろしいですか？')) {
            $('#hid_shoninmodoshi').val(2); //差戻
            $('.data_form').submit();
            viewloadingWait();
        }
    });


    //**********************************************************************
    // 担当者変更
    //**********************************************************************
    //トリガー
    $('.tanto_change1').click(function () {
        tanto_change(1);
    })
    $('.tanto_change2').click(function () {
        tanto_change(2);
    })
    $('.tanto_change3').click(function () {
        tanto_change(3);
    })
    $('.tanto_change4').click(function () {
        tanto_change(4);
    })
    $('.tanto_change5').click(function () {
        tanto_change(5);
    })
    //担当者変更モーダル表示
    function tanto_change(intNo = 0) {
        //intNoチェック、リスト変更

        // スクロール禁止
        document.addEventListener('mousewheel', disableScroll, { passive: false });
        $('#overlay, .modal_window_tantousha').fadeIn();
        $('#hid_tantosha_henko_no').val(intNo);
    };

    //担当者変更ボタンクリック
    $('#change_tantosha').click(function() {
        $('#hid_tantosha_henko_id').val($('#sel_approval_manager').val());
        $('.data_form').submit();
    })

    // オーバーレイ部分クリックでモーダル閉じる
    $('.overlay').click(function () {
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#fil_upload').val(null);
        $('#overlay, .modal_window_tantousha').fadeOut();
    });

    $('.btn_close').click(function () {
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#fil_upload').val(null);
        $('#pdf_preview_div').empty();
        $('#overlay, .modal_window_temp').fadeOut();
        $('#overlay, .modal_window_pdf').fadeOut();
    });

    // 確認ダイアログ設定
    function showConfirmDialog(message, okFunction) {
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
            viewloadingWait();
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
                { text: 'いいえ', click: function() { $(this).dialog('close'); }, class: 'no_loading' } // Dialogのcloseのみ
            ]
        });
    }

    // ブラウザサイズ変更時も確認ダイアログは画面中央
    $(window).resize(function() {
        $(".ui-dialog-content").dialog("option", "position", {my: "center", at: "center", of: window});
    });

    //請求書公開ダイアログの「即時公開」
    $('#reception_status1').click(function () {
        $("#txt_KoukaiDate").val('');
        $("#sel_Hour").val('');
        $("#sel_Minits").val('');
        $("#txt_KoukaiDate").prop('disabled', true);
        $("#sel_Hour").prop('disabled', true);
        $("#sel_Minits").prop('disabled', true);
    });

    //請求書公開ダイアログの「公開日時指定」
    $('#reception_status2').click(function () {
        $("#txt_KoukaiDate").prop('disabled', false);
        $("#sel_Hour").prop('disabled', false);
        $("#sel_Minits").prop('disabled', false);
    });

    //リスト部の表示件数変更時、検索フォームの表示件数にセットして送信
    $('#list_DispNum').change(function(){
        switch(arrPostParams['str_formtype']) {
            case 'omote':
                $('#sel_DispNum1').val($('#list_DispNum').val());
                break;
            case 'tenpo':
                $('#sel_DispNum2').val($('#list_DispNum').val());
                break;
            case 'shohin':
                $('#sel_DispNum3').val($('#list_DispNum').val());
                break;
            default:
                $('#sel_DispNum4').val($('#list_DispNum').val());
        }
        $('.data_form').submit();
    });

    // 条件：請求書金額onblur
    $('.txt_kin').blur(function () {
        //カンマ除去
        setCammaFormat($('#zenkai_goseikyu'), 1);
        setCammaFormat($('#zenkai_gonyukin'), 1);
        setCammaFormat($('#tyosei_kingaku'), 1);
        $('#konkai_seikyukingaku_gokei').attr('readonly',false);
        setCammaFormat($('#konkai_seikyukingaku_gokei'), 1);

        //再計算
        zenkai_goseikyu = parseInt($('#zenkai_goseikyu').val());
        zenkai_gonyukin = parseInt($('#zenkai_gonyukin').val());
        tyosei_kingaku  = parseInt($('#tyosei_kingaku').val());
        konkai_seikyukingaku_gokei = parseInt($('#konkai_seikyukingaku_gokei').val());

        //カンマ付与
        setCammaFormat($('#zenkai_goseikyu'), 2);
        setCammaFormat($('#zenkai_gonyukin'), 2);
        setCammaFormat($('#tyosei_kingaku'), 2);
        setCammaFormat($('#konkai_seikyukingaku_gokei'), 2);
        $('#konkai_seikyukingaku_gokei').attr('readonly',true);

        //差引繰越金額セット
        $('#kurikoshi_kingaku').attr('readonly',false);
        kurikoshi_kingaku = zenkai_goseikyu - zenkai_gonyukin + tyosei_kingaku;
        $('#kurikoshi_kingaku').val(kurikoshi_kingaku);
        setCammaFormat($('#kurikoshi_kingaku'), 2);
        $('#kurikoshi_kingaku').attr('readonly',true);

        //御請求書金額セット
        $('#goseikyu_kingaku').attr('readonly',false);
        goseikyu_kingaku = kurikoshi_kingaku + konkai_seikyukingaku_gokei;
        $('#goseikyu_kingaku').val(goseikyu_kingaku);
        setCammaFormat($('#goseikyu_kingaku'), 2);
        $('#goseikyu_kingaku').attr('readonly',true);
    });

    //承認ルート表示切替
    $('.shoninroottag').click(function() {
        //全てのアクティブ色を解除
        $('.shoninroottag').removeClass('activeTag');
        //アクティブ色設定
        $(this).addClass('activeTag');
        //全てのz-indexを0
        $('.shoninrootdiv').css('z-index', 0);
        //アクティブタグのz-indexを100
        $(this).parent().css('z-index', 100); //吹き出し：200
    })

//**********************************************************************
// 前行と重複データ出力無し
//**********************************************************************

    //おもて
    if(document.getElementById('omote_table') != null) {
        for (let row = 1; row < omote_table.rows.length; row++) {
            if(document.getElementById('kaisou1_' + row) != null){
                var kaisou1 = document.getElementById('kaisou1_' + row).innerHTML;
                var preRow = row - 1;
                if(document.getElementById('kaisou1_' + preRow) != null){
                    var preKaisou1 = document.getElementById('kaisou1_' + preRow).innerHTML;
                    if(preKaisou1 === kaisou1) {
                        document.getElementById('kaisou1_' + row).innerHTML = "";
                    }
                }
            }

            if(document.getElementById('kaisou2_' + row) != null){
                var kaisou1 = document.getElementById('kaisou2_' + row).innerHTML;
                var preRow = row - 1;
                if(document.getElementById('kaisou2_' + preRow) != null){
                    var preKaisou1 = document.getElementById('kaisou2_' + preRow).innerHTML;
                    if(preKaisou1 === kaisou1) {
                        document.getElementById('kaisou2_' + row).innerHTML = "";
                    }
                }
            }

            if(document.getElementById('title_' + row) != null){
                var kaisou1 = document.getElementById('title_' + row).innerHTML;
                var preRow = row - 1;
                if(document.getElementById('title_' + preRow) != null){
                    var preKaisou1 = document.getElementById('title_' + preRow).innerHTML;
                    if(preKaisou1 === kaisou1) {
                        document.getElementById('title_' + row).innerHTML = "";
                    }
                }
            }
        }
    }
    //店舗部門
    if(document.getElementById('tenpo_table') != null) {
        for (let row = 1; row < tenpo_table.rows.length; row++) {
            if(document.getElementById('kaisou1_' + row) != null){
                var kaisou1 = document.getElementById('kaisou1_' + row).innerHTML;
                var preRow = row - 1;
                if(document.getElementById('kaisou1_' + preRow) != null){
                    var preKaisou1 = document.getElementById('kaisou1_' + preRow).innerHTML;
                    if(preKaisou1 === kaisou1) {
                        document.getElementById('kaisou1_' + row).innerHTML = "";
                    }
                }
            }

            if(document.getElementById('kaisou2_' + row) != null){
                var kaisou1 = document.getElementById('kaisou2_' + row).innerHTML;
                var preRow = row - 1;
                if(document.getElementById('kaisou2_' + preRow) != null){
                    var preKaisou1 = document.getElementById('kaisou2_' + preRow).innerHTML;
                    if(preKaisou1 === kaisou1) {
                        document.getElementById('kaisou2_' + row).innerHTML = "";
                    }
                }
            }

            if(document.getElementById('title_' + row) != null){
                var kaisou1 = document.getElementById('title_' + row).innerHTML;
                var preRow = row - 1;
                if(document.getElementById('title_' + preRow) != null){
                    var preKaisou1 = document.getElementById('title_' + preRow).innerHTML;
                    if(preKaisou1 === kaisou1) {
                        document.getElementById('title_' + row).innerHTML = "";
                    }
                }
            }
        }
    }

    //商品明細
    if(document.getElementById('shohin_table') != null) {
        for (let row = 1; row < shohin_table.rows.length; row++) {
            if(document.getElementById('title_' + row) != null){
                var kaisou1 = document.getElementById('title_' + row).innerHTML;
                var preRow = row - 1;
                if(document.getElementById('title_' + preRow) != null){
                    var preKaisou1 = document.getElementById('title_' + preRow).innerHTML;
                    if(preKaisou1 === kaisou1) {
                        document.getElementById('title_' + row).innerHTML = "";
                    }
                }
            }
        }
    }

    //asuw008に戻る
    $('#btn_back').click(function () {
        $('#gotoAsuw008Form').submit();
    });

});


//**********************************************************************
// アラートメッセージ出力
//**********************************************************************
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
// データフォーム送信
//**********************************************************************
function data_form_submit() {
    $('.data_form').submit();
};

//**********************************************************************
// 編集データセット
//**********************************************************************
function edit_data_set(id) {
    //フォームデータセット
    $('#data_form #form_type').val('update');
    $('#data_form #sel_Shiiresaki').val(Number(editData[id]['仕入先CD'])).trigger('change');
    $('#data_form #sel_Shiiresaki').prop('disabled', true);
    $('#data_form #sel_Shiiresaki_must').remove()
    $('#data_form #hdn_Shiiresaki').val(Number(editData[id]['仕入先CD']));
    $('#data_form #txt_KaikakeYM').val(editData[id]['買掛締年月']);
    $('#data_form #txt_KaikakeYM').prop('disabled', true);
    $('#data_form #txt_KaikakeYM_must').remove()
    $('#data_form #hdn_KaikakeYM').val(editData[id]['買掛締年月']);
    $('#data_form #sel_ShouhizeiKbn').val(Number(editData[id]['消費税計算区分'])).trigger('change');
    $('#data_form #sel_ShouhizeiKeisanhouKbn').val(Number(editData[id]['消費税計算方法区分'])).trigger('change');
    $('#data_form #num_Zenkaikurikoshikingaku').val(editData[id]['前回繰越金額']);
    $('#data_form #num_Konkainyukingaku').val(editData[id]['今回入金金額']);
    $('#dataButton').text('更新');
    //フォームオープン
    if($('.lnk_data_conditions').hasClass('close')) {
        $('.lnk_data_conditions').addClass('open').removeClass('close').text('▲データフォームを非表示にする');
        $('.data_conditions_area').slideDown();
    }
};

//**********************************************************************
// 削除データセット
//**********************************************************************
function delete_data_set(id) {
    //フォームデータセット
    $('#data_form #form_type').val('delete');
    $('#data_form #sel_Shiiresaki').val(Number(editData[id]['仕入先CD'])).trigger('change');
    $('#data_form #sel_Shiiresaki').prop('disabled', true);
    $('#data_form #sel_Shiiresaki_must').remove()
    $('#data_form #hdn_Shiiresaki').val(Number(editData[id]['仕入先CD']));
    $('#data_form #txt_KaikakeYM').val(editData[id]['買掛締年月']);
    $('#data_form #txt_KaikakeYM').prop('disabled', true);
    $('#data_form #txt_KaikakeYM_must').remove()
    $('#data_form #hdn_KaikakeYM').val(editData[id]['買掛締年月']);
    $('#data_form #sel_ShouhizeiKbn').val(Number(editData[id]['消費税計算区分'])).trigger('change');
    $('#data_form #sel_ShouhizeiKeisanhouKbn').val(Number(editData[id]['消費税計算方法区分'])).trigger('change');
    $('#data_form #num_Zenkaikurikoshikingaku').val(editData[id]['前回繰越金額']);
    $('#data_form #num_Konkainyukingaku').val(editData[id]['今回入金金額']);
    $('#dataButton').text('削除');
    //フォームオープン
    if($('.lnk_data_conditions').hasClass('close')) {
        $('.lnk_data_conditions').addClass('open').removeClass('close').text('▲データフォームを非表示にする');
        $('.data_conditions_area').slideDown();
    }
};

//ページインデックス処理用ページ移動：おもて
//.data_form フォームの #str_NowPage1 hidden項目に値をセットして送信
function page_index_goto_page_asuw009(page_no) {
    switch(arrPostParams['str_formtype']) {
        case 'omote':
            $('#str_NowPage1').val(page_no);
            break;
        case 'tenpo':
            $('#str_NowPage2').val(page_no);
            break;
        case 'shohin':
            $('#str_NowPage3').val(page_no);
            break;
        default:
            $('#str_NowPage4').val(page_no);
    }
    $('.data_form').submit();
};

//画面遷移
//pgid : omote/tenpo/shohin/rireki
function move(pgid){
    viewloadingWait();
    $('#str_formtype').val(pgid);
    $('#data_form').submit();
};

// PDF出力プレビューで実行する処理
function previewPdf(strSeikyusyoNo, strKaiteiNo, strRiyousyaKbn, strKaiso1Cd) {
    var csrf = $('input[name=_csrfToken]').val();
    if( strKaiteiNo === '' ){
        strKaiteiNo = '1';
    }

    $.ajax({
        url: './Asuw009/preview',
        data: {
            form_type:'pdf',
            hid_seikyusyo_no:strSeikyusyoNo,
            hid_kaitei_no:strKaiteiNo,
            hid_riyosya_kbn:strRiyousyaKbn,
            hid_kaiso1_cd:strKaiso1Cd
        },
        type: "POST",
        timeout: 0,
        cache: false,
        dataType: "text",
        beforeSend: function(xhr) {
            xhr.setRequestHeader('X-CSRF-Token', csrf);
        },
        success: function (jsonOfPdf) {
            console.log('success');
            console.dir(jsonOfPdf);
            removeloadingWait();
            if( jsonOfPdf === "error" ){
                console.log('error');
                console.dir(jsonOfPdf);
                return;
            }

            var objPdfData = jsonOfPdf;
            $('#overlay, .modal_window_pdf').fadeIn();  // PDFプレビューダイアログ表示
            document.addEventListener('mousewheel', disableScroll, { passive: false }); // スクロール禁止
            if( objPdfData === "not_found" ){
                $('#pdf_preview_div').append('<div>PDFデータが見つかりませんでした。時間をおいてやり直してください。</div>');
            }else if(objPdfData === "coming_soon"){
                $('#pdf_preview_div').append('<div>請求書イメージ作成中です。しばらくお待ちください。</div>');
            } else {
                $('#pdf_preview_div').append('<embed class="pdf_preview_embed" src="' + objPdfData + '"></embed>');
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            console.log('ng');
            removeloadingWait();
        }
    });
}

// スクロールを禁止にする関数
function disableScroll(event) {
    event.preventDefault();
}

function previewPdfClose() {
    // スクロール禁止解除
    document.removeEventListener('mousewheel', disableScroll, { passive: false });
    $('#pdf_preview_div').empty();
    $('#overlay, .modal_window_pdf').fadeOut();
}

//履歴表示
//kaiteiNo : 改訂番号
function goto_rireki(kaiteiNo){
    if(confirm('選択した改訂履歴のデータを表示しますか？')) {
        viewloadingWait();
        $('#hid_kaitei_no').val(kaiteiNo);
        $('#str_NowPage1').val(1);
        $('#str_NowPage2').val(1);
        $('#str_NowPage3').val(1);
        $('#str_NowPage4').val(1);
        $('#str_formtype').val('omote');
        $('#data_form').submit();
    }
};

//**********************************************************************
// アップロードファイルイベント
//**********************************************************************
if(document.getElementById('drop_area')){
    let func;
    let funcClass;
    if(typeof funcClass === 'undefined') {
      funcClass = function(){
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


    func = new funcClass();

    document.addEventListener("DOMContentLoaded", function(e) {
        func.ready();
    });

    window.addEventListener('load', function(){
        func.loaded();
    });
}



//**********************************************************************
// 添付ファイルデータ作成
//**********************************************************************
function setFileObject(create_tag, objfile, objid) {
    const reader = new FileReader();
	reader.addEventListener('load', event => {
        if(!checkFileDataSize(objfile.size)){
            showAlertDialog('取込ファイルのサイズが5MBを超えています。');
            return false;
        } else if(objfile.size === 0) {
            showAlertDialog('取込ファイルのサイズが0です。');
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
// 添付ファイルサイズチェック
//**********************************************************************
function checkFileDataSize(intFileSize) {
    if(intFileSize > intUploadSizeData){
        return false;
    }else{
        return true;
    }
}


//**********************************************************************
// 添付ファイルデータ削除
//**********************************************************************
function del_filedata(data_no) {
    //ダイアログの高さを小さくする
    let elmheight = $('#modal_window_temp_area').outerHeight();
    let setheight = parseInt(elmheight) - DIALOG_HEIGHT_CALC;
    $('#modal_window_temp_area').css('height', setheight + 'px');

    //オブジェクト削除
    var elm = document.getElementsByClassName('data_no' + data_no);
    $(elm[0]).remove();
    checkFileData();
}

//添付ファイル数分ダイアログを大きくする
function daialog_height_chenge(file_count) {
    //ダイアログの高さを大きくする
    var elmheight = $('#modal_window_temp_area').outerHeight();
    var setheight = parseInt(elmheight) + DIALOG_HEIGHT_CALC * file_count;
    $('#modal_window_temp_area').css('height', setheight + 'px');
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
        href    :"javascript:del_filedata(" + data_no + ");",
        class   :"btn modal_btn_del no_loading",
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

//添付資料ダウンロード
function getTenpuFile(strUUID){
    $('#hid_tenpu_download_uuid').val(strUUID);
    $('.data_form').submit();
    $('#hid_tenpu_download_uuid').val('');
}