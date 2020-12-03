$(function(){
    tarClass = null;
    
    var defPage = null;
    var prev_val =  $('.kaiin-cd-list').val();

    if($('.userSetteiSelect')){
        defPage = $('input.userSetteiSelect:checked').val();
    }

    // 紐付け解除
    $(document).on('change', '.comSetting-delete', function(){
        $('.resetting-check').prop('disabled', $(this).is(':checked'));
        $('.order-tex').prop('disabled', $(this).is(':checked'));
    });
    if($('.comSetting-delet')){
        $('.comSetting-delete').change();
    }

    // 切替先検索
    $(document).on('click', '#actionSearch', function(){
        if(!validateComSetting()){
            return false;
        }
        $(this).closest('form').find('input[name=hidMovePage]').val(1);
        $(this).closest('form').find('select[name=hidMovePage]').val(1);
        $(this).closest('form').submit();
    });

    // 企業再選択
    $(document).on('click', '#actionReSearch', function(){
        if($('.hidden-is-change').val() == 1 && !confirm("紐付け設定の変更は保持されませんが、変更してよろしいですか？")){
            return false;
        }
        $('.hidden-is-change').val('0');

        $(this).closest('form').find('input[name=comSelected]').val("0");
        $(this).closest('form').submit();
    });

    // 紐付け更新
    $(document).on('click', '#commandSubmit', function(){
        if(!validateRel()){
            return false;
        }
        var comRel = $(".comSetting-delete");
        if(comRel.get(0) && $(comRel).is(":checked") && !confirm("ユーザーの紐付け設定も解除されますが、企業の紐付け設定を解除しますか？")){
            return false;
        }
        var comSet = $(".comSetting");
        if(comSet.get(0) && !$(comSet).is(":checked") && !confirm("企業コードが紐付けされていません。\n会員様コードのみの紐付けを行ってもよろしいですか？")){
            return false;
        }


        $('#frmMain').find('input[name=hidMovePage]').val(1);
        $('#frmMain').find('select[name=hidMovePage]').val(1);
        $('#frmMain').find('.hidden-update').val('1');
        $('#frmMain').submit();
    });

    // 切替元ユーザ変更
    $(document).on('change', '.kaiin-cd-list', function(){
        if($('.hidden-is-change').val() == 1 && !confirm("更新を押下せずに切替元の会員様コードを変更した場合、変更内容は保持されません。会員様コードを変更してもよろしいですか？")){
            $(this).val(prev_val);
            return false;
        }
        $('.hidden-is-change').val('0');

        $('.motoUserType').val($(this).find('option:selected').data('kbn'));
        $(this).closest('form').find('input[name*=reSetting]').prop('disabled', true);
        $(this).closest('form').find('input[name=hidMovePage]').val(1);
        $(this).closest('form').find('select[name=hidMovePage]').val(1);
        $(this).closest('form').submit();
    });

    // 切替先ユーザページネーション
    $(document).on('change', '#resultContainer .meisai_page', function(){
        $('.resetting-check').prop('disabled', false);
        $('.order-tex').prop('disabled', false);
        if(!validateRel()){
            setTimeout(function(){
                $(this).val($(this).closest('form').find('input[name=hidMovePage]').val());
            });
            $('.comSetting-delete').change();
            return false;
        }
        $(this).closest('form').find('input[name=hidMovePage]').val($(this).val());
        $(this).closest('form').find('select[name=hidMovePage]').val($(this).val());
        $(this).closest('form').find('input.userSetteiSelect').val(defPage);
        $(this).closest('form').submit();
    });

    $(document).on('click', '#resultContainer .pagination-button', function(){
        $('.resetting-check').prop('disabled', false);
        $('.order-tex').prop('disabled', false);
        if(!validateRel()){
            $('.comSetting-delete').change();
            return false;
        }
        $(this).closest('form').find('input[name=hidMovePage]').val($(this).data('page'));
        $(this).closest('form').find('select[name=hidMovePage]').val($(this).data('page'));
        $(this).closest('form').find('input.userSetteiSelect').val(defPage);
        $(this).closest('form').submit();
    });


    $(document).on('change', '#resultContainer .meisai_limit', function(){
        $('.resetting-check').prop('disabled', false);
        $('.order-tex').prop('disabled', false);
        if(!validateRel()){
            setTimeout(function(){
                $(this).val($(this).closest('form').find('input[name=apintDispNum]').val());
            });
            $('.comSetting-delete').change();
            return false;
        }
        $(this).closest('form').find('input[name=apintDispNum]').val($(this).val());
        $(this).closest('form').find('input[name=hidMovePage]').val(1);
        $(this).closest('form').find('select[name=hidMovePage]').val(1);
        $(this).closest('form').submit();
    });
    
    // 企業選択 検索
    $(document).on('click', '.kensaku-modal', function(){
        $(this).closest('form').submit();
    });

    // 企業選択 ページネーション
    $(document).on('click', '#comSelect .pagination-button', function(){
        $(this).closest('form').find('input[name=hidMovePage]').val($(this).data('page'));
        $(this).closest('form').find('select[name=hidMovePage]').val($(this).data('page'));
        $(this).closest('form').submit();
    });

    $(document).on('change', '#comSelect .meisai_limit', function(){
        $(this).closest('form').find('input[name=apintDispNum]').val($(this).val());
        $(this).closest('form').find('input[name=hidMovePage]').val(1);
        $(this).closest('form').submit();
    });

    $(document).on('change', '#comSelect .meisai_page', function(){
        $(this).closest('form').find('input[name=hidMovePage]').val($(this).val());
        $(this).closest('form').submit();
    });
    
    // 企業選択
    $(document).on('click', '#comSelect .btn-com-select', function(){
        $(tarClass).find('input.comCd').val($(this).data('comCd'));
        $(tarClass).find('input.comType').val($(this).data('comType'));
        $(tarClass).find('span').text($(this).data('comName') + '（' + $(this).data('comCd') + ')');

        $('#comSelect').modal('hide');
    });

    // 企業検索画面、初期表示処理
    $('#comSelect').on('show.bs.modal', function (event) {
		var button = $(event.relatedTarget);
		var title = button.data('comTitle');
		tarClass = button.data('comClass');
        var modal = $(this);
        
        $('.Layer_Title').text(button.data('comTitle'));
        $(this).find('form').find('input[name=isSaki]').val(button.data('isSaki'));
        
        modal.find('form')[0].reset()
        $('.kekka').hide();
    });
    
    $('input[name^=reSetting][name*=isRel], .order-tex').on('change', function(e){
        $('.hidden-is-change').val('1');
    });

    $('#comSelect input[type=text]').keydown(function (e){
        if ((e.which && e.which === 13) || (e.keyCode && e.keyCode === 13)) {
            $('#comSelect form.com-search-form').submit();
            return false;
        }
    });

    
    $(document).on("submit", '#comSelect form',function (e){
        event.preventDefault();

        if($(this).hasClass('com-search-form') && !validateComSelect()){
            return false;
        }
        aspit.openLoadingWait();
        $.ajax({
            url　: $(this).data('action'),
            dataType : 'html',
            type:'POST',
            data: $(this).serialize(),
            success　: function(data){
                $('.kekka').html(data);
                $('.kekka').show();
                aspit.closeLoadingWait();
            },
            error: function(data){
                $('.kekka').html(data);//A
                $('.kekka').show();
                aspit.closeLoadingWait();
            }
        });
        return false;
    });
});

// 切替先検索 バリデーション処理
function validateComSetting(){
    if($('.kirikae-moto .comCd').val() == "") {
        alert("切替元企業を設定してください。");
        return false;
    }
    if($('.kirikae-saki .comCd').val() == "") {
        alert("切替先企業を設定してください。");
        return false;
    }
    return true;
}

// 企業検索画面 バリデーション処理
function validateComSelect(){
    if(!aspit.validateNumericCode0($('#shiireCodeFrom'), '企業コード', 8)) {
        return false;
    }
    if(!aspit.validateNumericCode0($('#shiireCodeTo'), '企業コード', 8)) {
        return false;
    }
    
    if($('input[name=comCdFrom]').is(':visible') && 
        !aspit.validateCompareNumeric($('#shiireCodeFrom'), $('#shiireCodeTo'), '企業コード')) {
        return false;
    }
    return true;
}

// 切替先更新 バリデーション処理
function validateRel(){
    var errMessage = "";
    var isErr = false;

    $('table.relation-table tbody tr').each(function(i, e){
        if($(e).find('input[type=checkbox]').is(':enabled')
            && $(e).find('input[type=checkbox]:enabled').is(':checked') 
            && !aspit.validateNumericCode0($(e).find('.order-tex'), "表示順", 4)){
            isErr = true;
            return false;
        }

        if($(e).find('input[type=checkbox]').is(':enabled')
        &&!$(e).find('input[type=checkbox]').is(':checked')
        && $(e).find('.order-tex').val() != ''){
            alert('表示順のみの入力では紐付けはできません。');
            $(e).find('.order-tex').focus();
            isErr = true;
            return false;
        }
    });

    if(errMessage != ""){
        alert(errMessage);
    }

    return !isErr;
}
