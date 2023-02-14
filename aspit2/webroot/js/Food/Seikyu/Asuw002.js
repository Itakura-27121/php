$(function() {
    $(document).ready(function() {
        $('.js_hakkou').select2({
            dropdownAutoWidth: true,
            width: '50%',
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

// 請求書受取個別詳細へ遷移
function moveAsuw003(intRiyousyaKubunValue, intKaisou1CDValue, intMode) {
    viewloadingWait();

    let objForm = document.getElementById('gotoAsuw003Form');

    $(objForm.riyousyaKubun).val(intRiyousyaKubunValue);
    $(objForm.kaisou1CD).val(intKaisou1CDValue);
    $(objForm.mode).val(intMode);   // 0:新規登録  1:更新

    objForm.submit();
}
