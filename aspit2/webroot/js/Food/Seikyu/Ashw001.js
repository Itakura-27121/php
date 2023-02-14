$(function() {
  $(document).ready(function() {
    $('.js_seikyushoKubun').select2({
      dropdownAutoWidth: true,
      width: '100%',
    });

    //**********************************************************************
    // 締日入力制御
    //**********************************************************************
    var val = document.getElementById('sel_SeikyuShimeKb').value;
    if (val === "1") {
      document.getElementById("txt_Shimebi").setAttribute("value", 99);
      document.getElementById("txt_Shimebi").removeAttribute("disabled");
    }
    else if (val === "2")
    {
      document.getElementById("txt_Shimebi").setAttribute("value", '');
      document.getElementById("txt_Shimebi").setAttribute("disabled", true);
    }
  
  });
});

//**********************************************************************
// 請求書書式変更時のイベント
//**********************************************************************
function changeEvents() {
  $('#data_form #strFormType').val('selectSeikyuKb');
  $('.data_form').submit();
}

//**********************************************************************
// 締区分変更時のイベント
//**********************************************************************
$('#sel_SeikyuShimeKb').change(function() {
  //選択したvalue値を変数に格納
  var val = $(this).val();
  if (val === "1") {
    document.getElementById("txt_Shimebi").setAttribute("value", 99);
    document.getElementById("txt_Shimebi").removeAttribute("disabled");
  }
  else if (val === "2")
  {
    document.getElementById("txt_Shimebi").setAttribute("value", '');
    document.getElementById("txt_Shimebi").setAttribute("disabled", true);
  }
});

//**********************************************************************
// 新規作成
//**********************************************************************
function createData() {
  $('#data_form #strFormType').val('create');
  $('.data_form').submit();
};

//**********************************************************************
// データ選択
//**********************************************************************
function selectData() {
  $('#data_form #strFormType').val('select');
  $('.data_form').submit();
};

//**********************************************************************
// 新規作成データセット
//**********************************************************************
function createDataSet() {
  $('#data_form #strFormType').val('insert');
  document.getElementById("txt_SeikyushoKubunName").removeAttribute("disabled");
  $('.data_form').submit();
};

//**********************************************************************
// 編集データセット
//**********************************************************************
function editDataSet() {
  $('#data_form #strFormType').val('update');
  $('.data_form').submit();
};


//**********************************************************************
// 削除処理
//**********************************************************************
$(function () {
  // 確認ダイアログ表示
  $('#btn_Delete').click(function () {
    showConfirmDialog('削除しますか?', executeTask);
  });

  // OKで実行する処理
  function executeTask() {
    //フォームデータセット
    $('#data_form #strFormType').val('delete');
    $('.data_form').submit();
  }

  // 確認ダイアログ設定
  function showConfirmDialog(message, okFunction) {
    // Dialogを破棄する関数
    const _destroyDialog = function(dialogElement) {
      dialogElement.dialog('destroy');
      dialogElement.remove();
    }

    // Dialog要素(呼び出し毎に、動的に生成)
    const $dialog = $('<div></div>').text(message);

    // OKボタンに対応する関数を宣言
    // ※Dialogを破棄後、コールバック関数を実行する
    const _funcOk = function() {
      _destroyDialog($dialog);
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
});