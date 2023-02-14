$(function() {
  $(document).ready(function() {
    //登録、更新完了時にAshw002へ遷移する
    if( $('#hid_jump_ashw002_flg').val() === "0"){
      return false;
    }
    viewloadingWait();
    back($('#form_type').val());
  });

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
  $(document).ready(function() {
    $('.js_seikyu_tax_unit').select2({
      dropdownAutoWidth: true,
      minimumResultsForSearch: -1,
      width: '15%',
    });
  });
  $(document).ready(function() {
    $('.js_seikyu_pattern').select2({
      dropdownAutoWidth: true,
      minimumResultsForSearch: -1,
      width: '45%',
    });
  });
  $(document).ready(function() {
    $('.js_zei_calc_kb').select2({
      dropdownAutoWidth: true,
      minimumResultsForSearch: -1,
      width: '15%',
    });
  });
  $(document).ready(function() {
    $('.js_zei_marume_kb').select2({
      dropdownAutoWidth: true,
      minimumResultsForSearch: -1,
      width: '15%',
    });
  });
  $(document).ready(function() {
    $('.js_zei_hasu_kb').select2({
      dropdownAutoWidth: true,
      minimumResultsForSearch: -1,
      width: '15%',
    });
  });
  $(document).ready(function() {
    $('.js_nyukin_hoho').select2({
      dropdownAutoWidth: true,
      minimumResultsForSearch: -1,
      width: '20%',
    });
  });
  $(document).ready(function() {
    $('.js_seikyu_shime_kb').select2({
      dropdownAutoWidth: true,
      minimumResultsForSearch: -1,
      width: '10%',
    });
  });
  $(document).ready(function() {
    $('.js_nyukin_site_kb').select2({
      dropdownAutoWidth: true,
      minimumResultsForSearch: -1,
      width: '10%',
    });
  });
  $(document).ready(function() {
    $('.js_syonin_flow').select2({
      dropdownAutoWidth: true,
      minimumResultsForSearch: -1,
      width: '15%',
    });
  });

  //**********************************************************************
  // 条件：発行先select
  //**********************************************************************
  $('.js_hakkosaki').on('select2:select', function (e) {
    const data = e.params.data;
    $(this).parent().find('.select_label').text(data.element.dataset.name);
  });

  
  //**********************************************************************
  // 書式の変更で初期値をセット
  //**********************************************************************
    $('#sel_Syoshiki').change(function () {
      var csrf = $('input[name=_csrfToken]').val();
  
      var strSyoshiki =  $('#sel_Syoshiki').val();

      //エラーメッセージが表示されている場合は表示を消す
      $('.error_area_item').text('');
      
      //ローディング表示
      viewloadingWait();
      $.ajax({
          url: './Ashw003',
          data: {form_type:'to_insert_syoshiki_change'
                  ,syoshiki:strSyoshiki
                  },
          type: "POST",
          timeout: 0,
          cache: false,
          dataType: "text",
          beforeSend: function(xhr) {
               xhr.setRequestHeader('X-CSRF-Token', csrf);
          },
          success: function (data) {
            var json_data = $.parseJSON(data);
            //取得したデータから初期値をセット

            $('#sel_seikyu_tax_unit').val(json_data.sel_seikyu_tax_unit);
            $('#sel_seikyu_tax_unit').trigger('change');

            $('#sel_seikyu_pattern').val(json_data.sel_seikyu_pattern);
            $('#sel_seikyu_pattern').trigger('change');

            $('#sel_zei_calc_kb').val(json_data.sel_zei_calc_kb);
            $('#sel_zei_calc_kb').trigger('change');

            $('#sel_zei_marume_kb').val(json_data.sel_zei_marume_kb);
            $('#sel_zei_marume_kb').trigger('change');

            $('#sel_zei_hasu_kb').val(json_data.sel_zei_hasu_kb);
            $('#sel_zei_hasu_kb').trigger('change');

            $('#sel_nyukin_hoho').val(json_data.sel_nyukin_hoho);
            $('#sel_nyukin_hoho').trigger('change');

            $("#sel_seikyu_shime_kb option").attr("selected", false)
            $("#sel_seikyu_shime_kb option").attr('disabled', false);
            $('#sel_seikyu_shime_kb').val(json_data.sel_seikyu_shime_kb);
            $('#sel_seikyu_shime_kb').trigger('change');
            $('#sel_seikyu_shime_kb').select2({
              dropdownAutoWidth: true,
              minimumResultsForSearch: -1,
              width: '10%',
            });

            $('#txt_shimebi').val(json_data.txt_shimebi);
            $('#txt_shimebi').trigger('change');

            $('#sel_nyukin_site_kb').val(json_data.sel_nyukin_site_kb);
            $('#sel_nyukin_site_kb').trigger('change');

            $('#txt_nyukin_site_dt').val(json_data.txt_nyukin_site_dt);
            $('#txt_nyukin_site_dt').trigger('change');

            $('#sel_syonin_flow').val(json_data.sel_syonin_flow);
            $('#sel_syonin_flow').trigger('change');
              
          },
          error: function (jqXHR, textStatus, errorThrown) {
              showAlertDialog('選択された書式からデータを取得できませんでした。');
          }
      })
      .always(() => {
        removeloadingWait();
      });
  });
  //**********************************************************************
  // 締区分の変更で締日入力制御
  //**********************************************************************
  $('#sel_seikyu_shime_kb').change(function () {
    let strShimeKbn = $('#sel_seikyu_shime_kb').val();
    switch(strShimeKbn){
      //締次
      case "1":
        $('#txt_shimebi').removeClass('disable');
        $('#txt_shimebi').attr('readonly',false);
        $('#sel_seikyu_shime_kb option[value="1"]').attr('selected', true);
        $('#sel_seikyu_shime_kb option[value="2"]').attr('disabled', true);
        break;

      //随時
      case "2":
        $('#txt_shimebi').addClass('disable');
        $('#txt_shimebi').attr('readonly',true);
        $('#sel_seikyu_shime_kb option[value="2"]').attr('selected', true);
        $('#sel_seikyu_shime_kb option[value="1"]').attr('disabled', true);
        break;
    }
    

  });
});

//**********************************************************************
// 登録ボタン押下時
//**********************************************************************
function register(strFormType) {
  //一覧からの遷移のformtypeに付くto_を削除
  $('#form_type').val(strFormType);
  $('.data_form').submit();
}
function back(strFormType){
  if(strFormType !== ''){
    $('#form_type').val('back_'+strFormType);
  }else{
    $('#form_type').val('back');
  }
  $('#data_form').attr('action', './Ashw002');
  $('#data_form').submit();
};

function move(pgid){
  $('#form_type').val(pgid);
  $('#data_form').submit();
};
