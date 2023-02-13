$(function() {
    $(document).ready(function() {
        $('.js_hakkomoto').select2({
            dropdownAutoWidth: true,
            width: '40%',
        });
    });

    //**********************************************************************
    // 条件：発行日onblur
    //**********************************************************************
    $('#txt_HakkoDate_S').blur(function () {
        let strDate = $(this).val();

        // 年月に値が入っている時に処理する
        if(strDate != ""){
            // 年月変換処理
            strDate = getConvert(strDate);
            $(this).val(strDate);
        }
    });
    $('#txt_HakkoDate_E').blur(function () {
        let strDate = $(this).val();

        // 年月に値が入っている時に処理する
        if(strDate != ""){
            // 年月変換処理
            strDate = getConvert(strDate);
            $(this).val(strDate);
        }
    });

    //**********************************************************************
    // 条件：発行元select
    //**********************************************************************
    $('.js_hakkomoto').on('select2:select', function (e) {
        const data = e.params.data;
        $(this).parent().find('.select_label').text(data.element.dataset.name);
    });
});

//**********************************************************************
// 検索フォーム送信
//**********************************************************************
function search_form_submit() {
    $('#now_page').val('1'); //検索時は1ページ目にリセット
    $('.search_form').submit();
};

//**********************************************************************
// ページ移動
//**********************************************************************
function goto_page(page_no) {
    $('#now_page').val(page_no);
    $('.search_form').submit();
};

