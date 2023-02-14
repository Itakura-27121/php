const FILE_ID = 'fil_upload';
const DIALOG_HEIGHT_CALC = 25;
const MAX_MESSAGE_COUNT = 50;
const FILE_DATA_DIALOG_BASE_SIZE = '190px';

//ファイル処理ﾌﾗｸﾞ
bolTempFileChenge = false;

$(function() {
    $(document).ready(function() {
        $('.js_hakkosaki').select2({
            dropdownAutoWidth: true,
            width: '40%',
        });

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

        //ファイルモーダルリセット
        resetFileMofal();
    });

    //タイトル設定（コントロール内で遷移するためレイアウトのタイトルをJSで変更）
    $('#strHeaderTitle').text(strTitleName);

    //**********************************************************************
    // 条件：締年月onblur
    //**********************************************************************
    $('#txt_ShimeTsuki').blur(function () {
        let strDate = $(this).val();

        // 年月に値が入っている時に処理する
        if(strDate !== ""){
            // 年月変換処理
            strDate = getConvertYM(strDate);
            $(this).val(strDate);
        }
    });
    //**********************************************************************
    // 条件：発行先select
    //**********************************************************************
    $('.js_hakkosaki').on('select2:select', function (e) {
        const data = e.params.data;
        $(this).parent().find('.select_label').text(data.element.dataset.name);
    });
    //**********************************************************************
    // フォームアコーディオン　＊初期は閉じている
    //**********************************************************************
    $('.lnk_data_conditions').on('click', function() {
        if ($(this).hasClass('open')) {
            $(this).addClass('close').removeClass('open').text('▼データフォームを表示する');
            $('.data_conditions_area').slideUp();
        } else {
            $(this).addClass('open').removeClass('close').text('▲データフォームを非表示にする');
            $('.data_conditions_area').slideDown();
        }
    });

    //**********************************************************************
    // 資料添付
    //**********************************************************************
    // モーダル表示
    $('.js_open_temp').click(function () {
        //ファイルモーダルリセット
        resetFileMofal();
        // スクロール禁止
        document.addEventListener('mousewheel', disableScroll, { passive: false });
        $('#overlay, .modal_window_temp').fadeIn();
    });

    // 確認ダイアログ表示
    $('.btn_confirm').click(function () {
        if(!bolTempFileChenge) {
            showAlertDialog('ファイルが選択（削除）されていません');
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
    // 詳細ボタン押下イベント
    //**********************************************************************
    $('.btn_Shousai').click(function () {
        showConfirmDialog('選択した改訂履歴のデータを表示しますか?', executeShousaiHyoujiTask);
    });

    // OKで実行する処理
    function executeShousaiHyoujiTask() {
        var kaitei = $('.btn_Shousai').closest('tr').children("td")[0].innerText;
        kaitei = Number(kaitei);
        $('#data_form #hid_kaitei_no').val(kaitei);
        $('#data_form #str_formtype').val('omote');
        $('#data_form').submit();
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
            $('#goseikyu_kingaku').attr('readonly',false);
            setCammaFormat($('#goseikyu_kingaku'), 1);
            $('#hid_goseikyu_kingaku').val($('#goseikyu_kingaku').val());

            setCammaFormat($('#zenkai_goseikyu'), 1);
            $('#hid_zenkai_goseikyu').val($('#zenkai_goseikyu').val());

            setCammaFormat($('#zenkai_gonyukin'), 1);
            $('#hid_zenkai_gonyukin').val($('#zenkai_gonyukin').val());

            setCammaFormat($('#tyosei_kingaku'), 1);
            $('#hid_tyosei_kingaku').val($('#tyosei_kingaku').val());

            $('#kurikoshi_kingaku').attr('readonly',false);
            setCammaFormat($('#kurikoshi_kingaku'), 1);
            $('#hid_kurikoshi_kingaku').val($('#kurikoshi_kingaku').val());

            if(arrOmoteData['その他金額１（タイトル）'] !== null) {
                setCammaFormat($('#sonota1'), 1);
                $('#hid_sonota1').val($('#sonota1').val());
            }
            if(arrOmoteData['その他金額２（タイトル）'] !== null) {
                setCammaFormat($('#sonota2'), 1);
                $('#hid_sonota2').val($('#sonota2').val());
            }
            if(arrOmoteData['その他金額３（タイトル）'] !== null) {
                setCammaFormat($('#sonota3'), 1);
                $('#hid_sonota3').val($('#sonota3').val());
            }
            if(arrOmoteData['その他金額４（タイトル）'] !== null) {
                setCammaFormat($('#sonota4'), 1);
                $('#hid_sonota4').val($('#sonota4').val());
            }
            if(arrOmoteData['その他金額５（タイトル）'] !== null) {
                setCammaFormat($('#sonota5'), 1);
                $('#hid_sonota5').val($('#sonota5').val());
            }
            if(arrOmoteData['その他金額６（タイトル）'] !== null) {
                setCammaFormat($('#sonota6'), 1);
                $('#hid_sonota6').val($('#sonota6').val());
            }
            $('#hid_biko').val($('#txt_Biko').val());
            $('.data_form').submit();
        }
    });

    //差戻ボタンクリック
    $('#btn_sashimodoshi').click(function() {
        if(confirm('差戻します。よろしいですか？')) {
            $('#hid_shoninmodoshi').val(2); //差戻
            $('.data_form').submit();
        }
    });

    //**********************************************************************
    // 請求書公開
    //**********************************************************************
    // モーダル表示
    $('#btn_SeikyuKokai').click(function () {
        // スクロール禁止
        document.addEventListener('mousewheel', disableScroll, { passive: false });
        if($('#txt_release_message').val() === ''){
            $('#txt_release_message').val(strDefaultKoukaiMsg);
        }
        $('#overlay, .modal_window_release').fadeIn();
    });

    //公開ボタンクリック
    $('#change_release').click(function() {
        //ｴﾗｰﾌﾗｸﾞ
        bolErrorFlg = false;
        //日付整形
        strInputDT = '';
        //公開時期チェック
        if($('input[name=reception_status]:checked').val() === '2') {
            //公開日時指定なら
            if($('#txt_KoukaiDate').val() === '') {
                //公開日未指定なら
                alert('公開日を入力してください');
                bolErrorFlg = true;
            } else {
                //現在日時以降チェック
                date = new Date();
                Y = date.getFullYear();
                M = ("00" + (date.getMonth()+1)).slice(-2);
                D = ("00" + date.getDate()).slice(-2);
                h = ("00" + date.getHours()).slice(-2);
                m = ("00" + date.getMinutes()).slice(-2);
                s = ("00" + date.getSeconds()).slice(-2);
                strNowDT = Y + '/' + M + '/' + D + " " + h + ":" + m + ":00";
                strInputDT = $('#txt_KoukaiDate').val() + " " + ("00" + $('#sel_Hour').val()).slice(-2) + ":" + ("00" + $('#sel_Minits').val()).slice(-2) + ":00";
                if(strInputDT < strNowDT) {
                    //過去の日時なら
                    alert('公開日を現在日時より以降に設定してください');
                    bolErrorFlg = true;
                }
            }
        }
        //コメント文字数チェック
        strReleaseMessage = $('#txt_release_message').val();
        if(strReleaseMessage.length > MAX_MESSAGE_COUNT) {
            //コメント文字数がMAX_MESSAGE_COUNT以上なら
            alert('コメント文字数を'+MAX_MESSAGE_COUNT+'文字以内にしてください');
            bolErrorFlg = true;
        }

        if(!bolErrorFlg) {
            if(confirm('請求書を受取先に公開しますか？')) {
                //項目設定
                $('#hid_seikyushoKokai').val('1');
                $('#hid_KoukaiDT').val(strInputDT);
                $('#hid_release_message').val($('#txt_release_message').val());
                $('#hid_nyuryoku_kbn').val(arrOmoteData['入力区分']);
                $('#hid_uketori_kigyomei').val(arrOmoteData['受取側企業名']);
                $('#hid_uketori_tenpomei').val(arrOmoteData['受取側店舗名']);
                $('#hid_uketori_bumonmei').val(arrOmoteData['受取側部門名']);

                $('#goseikyu_kingaku').attr('readonly',false);
                setCammaFormat($('#goseikyu_kingaku'), 1);
                $('#hid_goseikyu_kingaku').val($('#goseikyu_kingaku').val());

                setCammaFormat($('#zenkai_goseikyu'), 1);
                $('#hid_zenkai_goseikyu').val($('#zenkai_goseikyu').val());

                setCammaFormat($('#zenkai_gonyukin'), 1);
                $('#hid_zenkai_gonyukin').val($('#zenkai_gonyukin').val());

                setCammaFormat($('#tyosei_kingaku'), 1);
                $('#hid_tyosei_kingaku').val($('#tyosei_kingaku').val());

                $('#kurikoshi_kingaku').attr('readonly',false);
                setCammaFormat($('#kurikoshi_kingaku'), 1);
                $('#hid_kurikoshi_kingaku').val($('#kurikoshi_kingaku').val());

                if(arrOmoteData['その他金額１（タイトル）'] !== null) {
                    setCammaFormat($('#sonota1'), 1);
                    $('#hid_sonota1').val($('#sonota1').val());
                }
                if(arrOmoteData['その他金額２（タイトル）'] !== null) {
                    setCammaFormat($('#sonota2'), 1);
                    $('#hid_sonota2').val($('#sonota2').val());
                }
                if(arrOmoteData['その他金額３（タイトル）'] !== null) {
                    setCammaFormat($('#sonota3'), 1);
                    $('#hid_sonota3').val($('#sonota3').val());
                }
                if(arrOmoteData['その他金額４（タイトル）'] !== null) {
                    setCammaFormat($('#sonota4'), 1);
                    $('#hid_sonota4').val($('#sonota4').val());
                }
                if(arrOmoteData['その他金額５（タイトル）'] !== null) {
                    setCammaFormat($('#sonota5'), 1);
                    $('#hid_sonota5').val($('#sonota5').val());
                }
                if(arrOmoteData['その他金額６（タイトル）'] !== null) {
                    setCammaFormat($('#sonota6'), 1);
                    $('#hid_sonota6').val($('#sonota6').val());
                }
                $('#hid_biko').val($('#txt_Biko').val());
                $('#hid_seikyu_mongon').val(arrOmoteData['請求書文言']);
                $('#hid_nyukin_houhou_kbn').val(arrOmoteData['入金方法区分']);
                $('#hid_nyukin_houhou').val(arrOmoteData['入金方法']);
                $('#hid_sonota1_title').val(arrOmoteData['その他金額１（タイトル）']);
                $('#hid_sonota2_title').val(arrOmoteData['その他金額２（タイトル）']);
                $('#hid_sonota3_title').val(arrOmoteData['その他金額３（タイトル）']);
                $('#hid_sonota4_title').val(arrOmoteData['その他金額４（タイトル）']);
                $('#hid_sonota5_title').val(arrOmoteData['その他金額５（タイトル）']);
                $('#hid_sonota6_title').val(arrOmoteData['その他金額６（タイトル）']);
                $('#hid_nyukin_kigen_title').val(arrOmoteData['入金期限（タイトル）']);
                $('#hid_goseikyu_kingaku_title').val(arrOmoteData['請求金額（タイトル）']);
                $('#hid_zenkai_goseikyu_title').val(arrOmoteData['前回請求金額（タイトル）']);
                $('#hid_zenkai_gonyukin_title').val(arrOmoteData['前回入金額（タイトル）']);
                $('#hid_tyosei_kingaku_title').val(arrOmoteData['調整金額（タイトル）']);
                $('#hid_kurikoshi_kingaku_title').val(arrOmoteData['差引繰越金額（タイトル）']);
                //ローディングON
                viewloadingWait();
                $('.data_form').submit();
            }
        }

    })

    //**********************************************************************
    // 請求書公開取消
    //**********************************************************************
    $('#btn_KokaiTorikeshi').click(function () {
        if(confirm('請求書の公開予約を取消しますか？')) {
            $('#hid_seikyushoKokai').val('2');
            //ローディングON
            viewloadingWait();
            $('.data_form').submit();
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
        showConfirmDialog('担当者を変更しますか?', executeChangeTantoTask);
    });


    // OKで実行する処理
    function executeChangeTantoTask() {
        $('#hid_tantosha_henko_id').val($('#sel_approval_manager').val());
        $('.data_form').submit();
        $('#overlay, .modal_window_tantousha').fadeOut();
    }

    $('.btn_close').click(function () {
        //ファイル処理ﾌﾗｸﾞリセット
        bolTempFileChenge = false;
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#fil_upload').val(null);
        $('#pdf_preview_div').empty();
        $('#overlay, .modal_window_temp').fadeOut();
        $('#overlay, .modal_window_pdf').fadeOut();
        $('#overlay, .modal_window_tantousha').fadeOut();
        $('#overlay, .modal_window_release').fadeOut();
    });

    // オーバーレイ部分クリックでモーダル閉じる
    $('.overlay').click(function () {
        //ファイル処理ﾌﾗｸﾞリセット
        bolTempFileChenge = false;
        // スクロール禁止解除
        document.removeEventListener('mousewheel', disableScroll, { passive: false });
        $('#fil_upload').val(null);
        $('#overlay, .modal_window_temp').fadeOut();
        $('#pdf_preview_div').empty();
        $('#overlay, .modal_window_pdf').fadeOut();
        $('#overlay, .modal_window_tantousha').fadeOut();
        $('#overlay, .modal_window_release').fadeOut();
    });

    //ファイルモーダルに既存ファイルをセット
    function resetFileMofal() {
        //既存ファイル情報セット
        $('.file_data_area').html(strFileInfo);
        //ダイアログサイズを標準サイズにセット
        $('#modal_window_temp_area').css('height', FILE_DATA_DIALOG_BASE_SIZE);
        //ダイアログサイズ拡張
        if(typeof intFileCounter !== "undefined" && intFileCounter) {
            daialog_height_chenge(intFileCounter);
        }
    }


    // スクロールを禁止にする関数
    function disableScroll(event) {
        event.preventDefault();
    }

    // 確認ダイアログ設定
    function showConfirmDialog(message, okFunction) {
        // Dialogを破棄する関数
        var _destroyDialog = function(dialogElement) {
            dialogElement.dialog('destroy');
            dialogElement.remove();
        };

        // Dialog要素(呼び出し毎に、動的に生成)
        const $dialog = $('<div></div>').text(message);

        // OKボタンに対応する関数を宣言
        // ※Dialogを破棄後、コールバック関数を実行する
        const _funcOk = function() {
            _destroyDialog($dialog);
            viewloadingWait();
            if (okFunction) {
                okFunction();
            }
        }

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

    $('.txt_kin').on("focus", function(e) {
        let strVal = $(this).val();
        strVal = strVal.replace(/,/g, '');

        if (!isNaN(strVal) && Number(strVal) !== 0) {
            $(this).val(strVal);
        } else {
            $(this).val('');
        }
    });

    // 条件：請求書金額onblur
    $('.txt_kin').blur(function () {
        //項目が空か数値でない場合はアラート表示
        strFocusValue = Number($(this).val().replace(/,/g, ''));
        if(isNaN(strFocusValue) || strFocusValue === 0) {
            $(this).val('0');
        }
        //カンマ除去
        setCammaFormat($('#zenkai_goseikyu'), 1);
        setCammaFormat($('#zenkai_gonyukin'), 1);
        setCammaFormat($('#tyosei_kingaku'), 1);
        $('#konkai_seikyukingaku_gokei').attr('readonly',false);
        setCammaFormat($('#konkai_seikyukingaku_gokei'), 1);
        setCammaFormat($('#sonota1'), 1);
        setCammaFormat($('#sonota2'), 1);
        setCammaFormat($('#sonota3'), 1);
        setCammaFormat($('#sonota4'), 1);
        setCammaFormat($('#sonota5'), 1);
        setCammaFormat($('#sonota6'), 1);

        //再計算
        zenkai_goseikyu = parseInt($('#zenkai_goseikyu').val());
        zenkai_gonyukin = parseInt($('#zenkai_gonyukin').val());
        tyosei_kingaku  = parseInt($('#tyosei_kingaku').val());
        konkai_seikyukingaku_gokei = parseInt($('#konkai_seikyukingaku_gokei').val());
        sonota1 = parseInt($('#sonota1').val());
        sonota2 = parseInt($('#sonota2').val());
        sonota3 = parseInt($('#sonota3').val());
        sonota4 = parseInt($('#sonota4').val());
        sonota5 = parseInt($('#sonota5').val());
        sonota6 = parseInt($('#sonota6').val());

        //カンマ付与
        setCammaFormat($('#zenkai_goseikyu'), 2);
        setCammaFormat($('#zenkai_gonyukin'), 2);
        setCammaFormat($('#tyosei_kingaku'), 2);
        setCammaFormat($('#konkai_seikyukingaku_gokei'), 2);
        $('#konkai_seikyukingaku_gokei').attr('readonly',true);
        setCammaFormat($('#sonota1'), 2);
        setCammaFormat($('#sonota2'), 2);
        setCammaFormat($('#sonota3'), 2);
        setCammaFormat($('#sonota4'), 2);
        setCammaFormat($('#sonota5'), 2);
        setCammaFormat($('#sonota6'), 2);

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

    //ashw017に戻る
    $('#btn_back').click(function () {
        $('#gotoAshw017Form').submit();
    });

});

// PDF出力プレビューで実行する処理
function previewPdf(strSeikyusyoNo, strKaiteiNo) {
    console.log('previewPdf::start');

    var csrf = $('input[name=_csrfToken]').val();
    if(strKaiteiNo === '' ){
        strKaiteiNo = '1';
    }
    $.ajax({
        url: './Ashw018/preview',
        data: {form_type:'pdf',hid_seikyusyo_no:strSeikyusyoNo,hid_kaitei_no:strKaiteiNo},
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
            var arrJsonData = jsonOfPdf.split( "," );
            var strCommand = arrJsonData[0];
            if( strCommand === "1" ){   // PDFファイル生成
                // PDFファイル生成
                var batchId = arrJsonData[1];
                var pdfFileName = arrJsonData[2];
                var objSendData = {batchId:batchId, fileName:pdfFileName};
                var URL_WAIT_PDF = './Ashw018/waitpdf';
                var xParameterMap = {
                    name: "asWaitPreviewPdf"
                    , url: URL_WAIT_PDF
                    , type: "POST"
                    , timeout: 0
                    , cache: false
                    , dataType: "text"
                    , interval: 5000
                    , data: objSendData
                    ,success: function () {
                        showPdf(pdfFileName,"請求書");
                    }
                    , error: function (json) {
                        console.log('error');
                    }
                };
                waitProcessing(xParameterMap);
            } else {                    // PDF表示
                var pdfData = arrJsonData[1];
                $('#overlay, .modal_window_pdf').fadeIn();  // PDFプレビューダイアログ表示
                document.addEventListener('mousewheel', disableScroll, { passive: false }); // スクロール禁止
                if( pdfData === "not_found" ){
                    console.log('PDFデータ無し');
                    $('#pdf_preview_div').append('<div>PDFデータが見つかりませんでした。時間をおいてやり直してください。</div>');
                }else if(pdfData === "coming_soon"){
                    $('#pdf_preview_div').append('<div>請求書イメージ作成中です。しばらくお待ちください。</div>');
                } else {
                    $('#pdf_preview_div').append('<embed class="pdf_preview_embed" src="' + pdfData + '"></embed>');
                }
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            console.log('ng');
            removeloadingWait();
        }
    });
}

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
function page_index_goto_page_ashw018(page_no) {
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

// スクロールを禁止にする関数
function disableScroll(event) {
    event.preventDefault();
}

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
            bolTempFileChenge = true;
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
        }
        if(objfile.size === 0) {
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
    bolTempFileChenge = true;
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

