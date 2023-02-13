$(function() {
    $(document).ready(function() {
        // 登録ボタン押下後、一覧画面へ遷移
        if( typeof blnComplete !== 'undefined' && blnComplete === 1 ){
            viewloadingWait();

            $(gotoAsuw002Form.sel_Hakkou).val(strSelHakkou);		        // 発行先
            $(gotoAsuw002Form.sel_regist_status).val(strRegistFlg);         // 登録済フラグ
            $(gotoAsuw002Form.now_page).val('1');
            $(gotoAsuw002Form.sel_DispNum).val('0');

            gotoAsuw002Form.submit();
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
// 登録ボタン押下時
//**********************************************************************
function register() {
    $('.data_form').submit();
}

//**********************************************************************
// 一覧に戻るボタン押下時
//**********************************************************************
function move_Asuw002() {
    viewloadingWait();

    $(gotoAsuw002Form.sel_Hakkou).val(strSelHakkou);        // 発行先
    $(gotoAsuw002Form.sel_regist_status).val(strMode);      // 登録済フラグ
    $(gotoAsuw002Form.now_page).val('1');
    $(gotoAsuw002Form.sel_DispNum).val('-1');

    gotoAsuw002Form.submit();
}