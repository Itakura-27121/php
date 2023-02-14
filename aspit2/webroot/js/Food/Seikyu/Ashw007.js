
$(function() {
    $(document).ready(function() {
        $('.js_Shouninsha1').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });
    
        $('.js_Shouninsha2').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });
    
        $('.js_Shouninsha3').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });
    
        $('.js_Shouninsha4').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });
        $('.js_Shouninsha5').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });
    });
});

//**********************************************************************
// 編集データ初期表示
//**********************************************************************
function getRouteId() {
    $('#getRouteId').submit();
};

//**********************************************************************
// 新規作成データセット
//**********************************************************************
function create_data_set() {
    $('#data_form #strFormType').val('insert');
    
    $('.data_form').submit();
};


//**********************************************************************
// 一覧へ戻るボタン押下イベント
//**********************************************************************
function gotoAshw006() {
    $('#routeid').val(routeid);
    $('#gotoAshw006Form').submit();
    $('#routeid').val('');
};
