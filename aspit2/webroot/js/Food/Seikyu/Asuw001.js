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
    $(document).ready(function() {
        $('.js_seikyu_tax_unit').select2({
            dropdownAutoWidth: true,
            width: '15%',
        });
    });
    $(document).ready(function() {
        $('.js_seikyu_pattern').select2({
            dropdownAutoWidth: true,
            width: '45%',
        });
    });
    $(document).ready(function() {
        $('.js_zei_marume_kb').select2({
            dropdownAutoWidth: true,
            width: '15%',
        });
    });
    $(document).ready(function() {
        $('.js_zei_hasu_kb').select2({
            dropdownAutoWidth: true,
            width: '15%',
        });
    });
    $(document).ready(function() {
        $('.js_nyukin_hoho').select2({
            dropdownAutoWidth: true,
            width: '20%',
        });
    });
    $(document).ready(function() {
        $('.js_seikyu_shime_kb').select2({
            dropdownAutoWidth: true,
            width: '10%',
        });
    });
    $(document).ready(function() {
        $('.js_nyukin_site_kb').select2({
            dropdownAutoWidth: true,
            width: '10%',
        });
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

function move(pgid){
    $('#form_type').val(pgid);
    $('#data_form').submit();
};