$(function() {
  $(document).ready(function() {
      $('.js_hakkosaki').select2({
        dropdownAutoWidth: true,
        width: '40%',
      });
  });

  //**********************************************************************
  // 条件：発行先select
  //**********************************************************************
  $('.js_hakkosaki').on('select2:select', function (e) {
    const data = e.params.data;
    $(this).parent().find('.select_label').text(data.element.dataset.name);
  });

  //請求取込リンク
  $('#seikyu_torikomi').click(function() {
    $('#handover_form').attr('action', 'ashw013');
    $('#handover_form').submit();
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
// ダウンロード処理
// .search_form フォームのhidden項目 dlfHM1、dlfHS1、dlfSDT に値をセットして送信
//**********************************************************************
function errorFileDl(dlfUID, dlfSDT) {
  $('#dlfUID').val(dlfUID);
  $('#dlfSDT').val(dlfSDT);
  $('.dl_form').submit();
  $('#dlfUID').val('');
  $('#dlfSDT').val('');
};

//**********************************************************************
// 外部請求データ取込へ遷移
//**********************************************************************
function pageNext(id) {
  gotoAshw013Form.submit();
};
