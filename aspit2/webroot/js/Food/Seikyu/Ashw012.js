$(function() {
  $(document).ready(function() {
      $('.js_hakkosaki').select2({
        dropdownAutoWidth: true,
        width: '40%',
      });
  });

  //**********************************************************************
  // 条件：締年月onblur
  //**********************************************************************
  $('#txt_ShimeTsuki').blur(function () {
      let strDate = $(this).val();

      // 年月に値が入っている時に処理する
      if(strDate != ""){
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
function errorFileDl(dlfHS1, dlfSDT) {
  $('#dlfHS1').val(dlfHS1);
  $('#dlfSDT').val(dlfSDT);
  $('.dl_form').submit();
  $('#dlfHS1').val('');
  $('#dlfSDT').val('');
};