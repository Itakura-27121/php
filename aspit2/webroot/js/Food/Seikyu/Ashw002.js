$(function() {
  $(document).ready(function() {
      $('.js_syoshiki').select2({
          dropdownAutoWidth: true,
          width: '40%',
      });
  });
  $(document).ready(function() {
      $('.js_uketori').select2({
          dropdownAutoWidth: true,
          width: '50%',
      });
  });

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
  
    // 確認ダイアログ表示
    $('#btn_Del').click(function () {
        showConfirmDialog('データを削除します。よろしいですか？', executeDelete);  
    });
});

//**********************************************************************
// 検索フォーム送信
//**********************************************************************
function searchFormSubmit() {
  $('#now_page').val('1'); //検索時は1ページ目にリセット
  $('.search_form').submit();
};


//**********************************************************************
// 明細リンク部押下時
//**********************************************************************
function gotoSyosaiUpdate(strKey1, strKey2, strKey3) {
  $('#search_form').attr('action', './ashw003');
  $('#form_type').val('to_update');
  $('#hid_Key1').val(strKey1);
  $('#hid_Key2').val(strKey2);
  $('#hid_Key3').val(strKey3);
  $('#search_form').submit();
};
//**********************************************************************
// 登録ボタン押下時
//**********************************************************************
function gotoSyosaiIns() {
  $('#search_form').attr('action', './ashw003');
  $('#form_type').val('to_insert');
  $('#search_form').submit();
};

//**********************************************************************
// 削除ボタン押下時
//**********************************************************************
function executeDelete() {
    viewloadingWait();
    $('#form_type').val('delete');
    $('.search_form').submit();
}

    //**********************************************************************
    // モーダル画面ダイアログ
    //**********************************************************************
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