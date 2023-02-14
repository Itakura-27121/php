var js_arrInsertData = [];
var js_arrInsertTantoData = [];
$(function() {
  $(document).ready(function() {
    $('.js-select').select2({
      dropdownAutoWidth: true,
      width: '100%',
    });

    $(function(){
      var len = $('#role_table tr').length - 1;

      for (let i = 0; i < len; i++) {
        // 参照フラグ取得
        var flgSansho = document.getElementById("flgSansho" + i).value;
        if(flgSansho === "1") {
          document.getElementById("chkSansho" + i).checked = true;
        }
        // 登録フラグ取得
        var flgTouroku = document.getElementById("flgTouroku" + i).value;
        if(flgTouroku === "1") {
          document.getElementById("chkTouroku" + i).checked = true;
        }
        // 承認フラグ取得
        var flgShounin = document.getElementById("flgShounin" + i).value;
        if(flgShounin === "1") {
          document.getElementById("chkShounin" + i).checked = true;
        }
        // 公開フラグ取得
        var flgKoukai = document.getElementById("flgKoukai" + i).value;
        if(flgKoukai === "1") {
          document.getElementById("chkKoukai" + i).checked = true;
        }
        // DLフラグ取得
        var flgDl = document.getElementById("flgDl" + i).value;
        if(flgDl === "1") {
          document.getElementById("chkDl" + i).checked = true;
        }
      }
    });

    if(document.getElementById("sel_RoleCd")) {
      const select = document.getElementById("sel_RoleCd");
      const sel_RoleIdx = select.selectedIndex;
      const sel_RoleName  = select.options[sel_RoleIdx].text;
      document.getElementById("roleText").value = sel_RoleName;
      document.getElementById("txt_RoleName").textContent = sel_RoleName;
      const select_Val = document.getElementById("sel_RoleCd").value;
      document.getElementById("txt_RoleCd").value = select_Val;
    }
  });
});

//**********************************************************************
// 担当者の全てチェックを入れる　or 外す
//**********************************************************************
$(function(){
  //「全て選択」のチェックボックス
  let checkAll = document.getElementById("chkTantoAll");
  //「全て選択」以外のチェックボックス
  let el = document.getElementsByClassName("checks2");

  //全てのチェックボックスをON/OFFする
  const funcCheckAll = (bool) => {
    for (let i = 0; i < el.length; i++) {
      el[i].checked = bool;
    }
  }

  //「checks」のclassを持つ要素のチェック状態で「全て選択」のチェック状態をON/OFFする
  const funcCheck = () => {
    let count = 0;
    for (let i = 0; i < el.length; i++) {
      if (el[i].checked) {
        count += 1;
      }
    }

    if (el.length === count) {
      checkAll.checked = true;
    } else {
      checkAll.checked = false;
    }
  };

  //「全て選択」のチェックボックスをクリックした時
  checkAll.addEventListener("click",() => {
    funcCheckAll(checkAll.checked);
  },false);

  //「全て選択」以外のチェックボックスをクリックした時
  for (let i = 0; i < el.length; i++) {
    el[i].addEventListener("click", funcCheck, false);
  }
});

//**********************************************************************
// ロール名切り替え
//**********************************************************************
$(function(){
  $('#sel_RoleCd').change(function() {
    viewloadingWait();
    $('#search_form #strFormType').val('roleName');
    $('.search_form').submit();
  });
});

//**********************************************************************
// 新規ロール名
//**********************************************************************
function createRole() {
  $('#hid_rolestate').val('create');
  $('#roleText').val('');
  $('#search_form #strFormType').val('createRole');
  $('.search_form').submit();
}
//**********************************************************************
// セレクトロール名
//**********************************************************************
function selectRole() {
  $('#hid_rolestate').val('select');
  $('#search_form #strFormType').val('selectRole');
  $('.search_form').submit();
}
//**********************************************************************
// 登録処理
//**********************************************************************
function insertRole() {
  $('#search_form #strFormType').val('insert');
  const len = $('#role_table tr').length - 1;
  js_arrInsertData.splice(0)
  for (let i = 0; i < len; i++) {
      js_arrInsertData.push(i);
  }
  document.getElementById('insertData').value = js_arrInsertData.join(',');
  $('.search_form').submit();
}
//**********************************************************************
// 新規登録処理
//**********************************************************************
function newinsertRole() {
  $('#search_form #strFormType').val('new_insert');
  var len = $('#role_table tr').length - 1;
  js_arrInsertData.splice(0)
  for (let i = 0; i < len; i++) {
      js_arrInsertData.push(i);
  }
  document.getElementById('insertData').value = js_arrInsertData.join(',');
  $('.search_form').submit();
}

//**********************************************************************
// モーダル表示
//**********************************************************************
$(function () {
  // スクロールを禁止にする関数
  function disableScroll(event) {
    event.preventDefault();
  }
  // モーダル表示
  $('.js-open').click(function () {
    // スクロール禁止
    document.addEventListener('mousewheel', disableScroll, { passive: false });
    $('#overlay, .modal-window').fadeIn();
  });

  // オーバーレイ部分クリックでモーダル閉じる
  $('.btn-close').click(function () {
    // スクロール禁止解除
    document.removeEventListener('mousewheel', disableScroll, { passive: false });
    $('#overlay, .modal-window').fadeOut();
  });

  // 確認ダイアログ表示
  $('.btn-touroku').click(function () {
    showConfirmDialog('登録しますか?', executeTask);
  });

  // OKで実行する処理
  function executeTask() {
    $('#search_form #strFormType').val('tanto_role');

    var len = $('.tanto_table tr').length - 1;
    js_arrInsertTantoData.splice(0);
    for (let i = 0; i < len; i++) {
      if (document.getElementById('chkTanto' + i).checked) {
        js_arrInsertTantoData.push(i);
      }
    }
    document.getElementById('insertTantoData').value = js_arrInsertTantoData.join(',');
      $('.search_form').submit();
      $('#overlay, .modal-window').fadeOut();
  }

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
        { text: 'いいえ', click: function() { $(this).dialog('close'); } } // Dialogのcloseのみ
      ]
    });
  }

   // ブラウザサイズ変更時も確認ダイアログは画面中央
  $(window).resize(function() {
    $(".ui-dialog-content").dialog("option", "position", {my: "center", at: "center", of: window});
  });
});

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
    $('#search_form #strFormType').val('delete');
    $('.search_form').submit();
  }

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
        { text: 'いいえ', click: function() { $(this).dialog('close'); } } // Dialogのcloseのみ
      ]
    });
  }

  // ブラウザサイズ変更時も確認ダイアログは画面中央
  $(window).resize(function() {
    $(".ui-dialog-content").dialog("option", "position", {my: "center", at: "center", of: window});
  });
});
