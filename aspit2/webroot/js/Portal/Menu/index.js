var dispmodal;

$(function(){
	$('.btn-module.move-button').click(function(){
		var targetId = $(this).data('menu-target');
		var target = $('.module-container[data-menu-id="'+targetId+'"]');
		$('#contents1').scrollTop(target.position().top + $('#contents1').scrollTop());
		$('#contents1').scrollLeft(0);
    });
        
    $('.btn-module.link-button').click(function () {
        window.location.href = $(this).data('url');
    });

	$('.rad-hanni input:radio').change(function(){
        var val = $($(this).data('target') + ' div:visible input').first().val();
		$($(this).data('target') + ':visible input').prop('disabled', true);
		$($(this).data('target') + ' ' + $(this).data('mode') + ' input').prop('disabled', false);
		$($(this).data('target')).children().hide();
		$($(this).data('target') + ' ' + $(this).data('mode') + ' input:first').val(val)
		$($(this).data('target') + ' ' + $(this).data('mode')).show();
	});

	$('.search-form').submit(function(){
        event.preventDefault();
        if(!validateComSearch()){
            return false;
        }

        getComList(
            $(this).data('action')
            , $($(this).data('target'))
            , $(this)
        );

        return false;
	});

	$('.first-select').change(function(){
		if($(this).data('brcFind')){
            getBrcList(
                $(this).data('action')
                , $($(this).data('target'))
                , $(this).closest('form')
            );
        }
        var selectedOption = $(this).find('option:selected');
        $(this).closest('form').find('input[name=comNm]').val(selectedOption.text());
	});

	$('.brc-select').change(function(){
		if($(this).data('brcFind')){
            getBrcList(
                $(this).data('action')
                , $($(this).data('target'))
                , $(this).closest('form')
            );
        }
        var selectedOption = $(this).find('option:selected');

        if(selectedOption.data('kbn')){
            $(this).closest('form').find('input[name=userType]').val(selectedOption.data('kbn'));
        }
    });
    
    $('.work-select').click(function(e){
        var form = $($(this).data('target'));

        
        if( $(this).data('brcNm') !== undefined && form.find('.brc-select').val() == null){
            alert($(this).data('brcNm') + "を選択してください。");
            return false;
        }
        aspit.openLoadingWait();
        $.ajax({
            url　: $(this).data('action'),
            dataType : 'json',
            type:'POST',
            data: form.serialize(),
            success　: function(data){

                if(!data.data.result){
                    alert(data.data.resultMessage);
                    return;
                }

                $('.comNm, .brcNm, .shiNm, .eiNm, .mkNm').text('');
                $(form.find('select[name=comCd]').data('disp')).text(form.find('select[name=comCd]').find('option:selected').data('comNm'));
                $(form.find('select[name=comCd]').data('disp')).parent().data("comCd", form.find('select[name=comCd]').val());
                if(form.find('select[name=brcCd]')){
                    $(form.find('select[name=brcCd]').data('disp')).text(form.find('select[name=brcCd]').find('option:selected').data('brcNm'));
                    $(form.find('select[name=brcCd]').data('disp')).parent().data("userType", form.find('select[name=brcCd]').find('option:selected').data('kbn'));
                }
                aspit.closeLoadingWait();
                dispmodal.modal('hide');
            },
            error: function(data){
                alert('データの取得に失敗しました。');
                aspit.closeLoadingWait();
            }
        });
    });

    $('#modalCom, #modalShiire, #modalMaker').on('show.bs.modal', function(e){
        $.ajax({
            url　: sessionCheckUrl,
            dataType : 'json',
            type:'GET',
            success　: function(data){
            },
            error: function(data){
                location.reload(true);
            }
        });

        dispmodal = $(this);
        $(this).find('form.search-form')[0].reset();
        $(this).find('form.search-form input[type=text]').val('');
        $(this).find('form.search-form .rad-hanni input:radio.single').prop('checked', true).trigger('change');
        if($(this).find('form.search-form input[name=brcKbn]')){
            $(this).find('#r8').prop('checked', true);
        }
        $($(this).find('form.search-form').data('target')).hide();
        $($(this).find('form.search-form').data('target')).find('option').remove();
        $(this).find('.no-result').hide();
    });
    
    $('#modalCom, #modalShiire, #modalMaker').on('shown.bs.modal', function(e){
        if(e.relatedTarget){
            if($(e.relatedTarget).hasClass('btn-brc-select')
                && $($(e.relatedTarget).data('parent')).find('span').text() != ''){
                if($(this).find('form.search-form input[name=brcKbn]')){
                    $(this).find('#r8').prop('checked', true);
                }
                $(this).find('form.search-form input[name=comCd]').val($($(e.relatedTarget).data('parent')).data('comCd'))
                $(this).find('.btn-search').click();
            }
        }
        $(this).find('form.search-form input[type=text]').first().focus();
    });

    

    $('.reset').on('click', function(e){
        $(this).closest('form.search-form')[0].reset();
        $(this).closest('form.search-form').find('input[type=text]').val('');
        $(this).closest('form.search-form').find('.rad-hanni input:radio.single').prop('checked', true).trigger('change');
        if($(this).closest('form.search-form').find('input[name=brcKbn]')){
            $('#r8').prop('checked', true);
        };
    });


});

function getComList(url, target, formData){

    $.ajax({
        url　: sessionCheckUrl,
        dataType : 'json',
        type:'GET',
        success　: function(data){
        },
        error: function(data){
            location.reload(true);
        }
    });

    aspit.openLoadingWait();
    $.ajax({
        url　: url,
        dataType : 'json',
        type:'POST',
        data: formData.serialize(),
        success　: function(data){
            target.find('select').empty();
            target.toggle(!!data.data.length);
            $(formData.data('noResult')).toggle(!data.data.length);

            var optionList = ''; 
            data.data.forEach(function(data){
                optionList += '<option value="'+data.comCd+'" data-com-nm="' + data.comNm + '" >' + data.dispNm + '</option>';
            });
            target.find('.comList')[0].insertAdjacentHTML('beforeend', optionList);
            aspit.closeLoadingWait();
            if(data.data.length == 0){
                return;
            }
            aspit.closeLoadingWait();
            target.find('.comList').prop("selectedIndex", 0).change();
        },
        error: function(data){
            alert('データの取得に失敗しました。');
            aspit.closeLoadingWait();
        }
    });
}

function getBrcList(url, target, data) {
    $.ajax({
        url　: sessionCheckUrl,
        dataType : 'json',
        type:'GET',
        success　: function(data){
        },
        error: function(data){
            location.reload(true);
        }
    });

    $(data).find('.input-child').each(function(i,e){
        $(e).val($(dispmodal).find('.search-form').find('input[name=' + $(e).attr('name') + ']:enabled').val());
    });

    $(data).find('.input-child-radio').each(function(i,e){
        $(e).val($(dispmodal).find('.search-form').find('input[name=' + $(e).attr('name') + ']:checked').val());
    });

    $.ajax({
        url　: url,
        dataType : 'json',
        type:'POST',
        data: data.serialize(),
        success　: function(data){
            target.find('option').remove();
            data.data.forEach(function(data){
                $option = $('<option>')
                    .val(data.brcCd)
                    .text(data.dispNm)
                    .data('brcNm',data.brcNm);
                if('kbn' in data){
                    $option.data('kbn', data.kbn);
                }
                target.append($option);
            });
            if(target.find('option').length > 0){
                target.find('option:first').prop('selected', true).change();
            }
        },
        error: function(data){
            alert('データの取得に失敗しました。');
        }
    });
}

function asKigyoAction(){
    if($('.comNm').text() == ''){
        $('#modalCom').modal('show');
        return;
    }
    if($('.brcNm').text() == '' || $('.brcNm').text() == '選択なし'){
        alert("店舗を選択してください");
        $('.com-brc-select').click();
        return;
    }

    $('#frmMaster').find('input[name=hidMenuType]').val($('.brcNm').parent().data('userType'));
    $('#frmMaster').submit();
}

function asGyosyaAction(){
    if($('.shiNm').text() == ''){
        $('#modalShiire').modal('show');
        return;
    }
    if($('.eiNm').text() == ''){
        $('#modalShiire').modal('show');
        return;
    }
    $('#frmMaster').find('input[name=hidMenuType]').val('2');
    $('#frmMaster').submit();
}

function asMakerAction(){
    if($('.mkNm').text() == ''){
        $('#modalMaker').modal('show');
        return;
    }
    $('#frmMaster').find('input[name=hidMenuType]').val('6');
    $('#frmMaster').submit();
}

function validateComSearch(){
    if($('input[name=comCd]').is(':visible') 
    && !aspit.validateNumericCode1($('input[name=comCd]:visible'), $('input[name=comCd]:visible').data('name'), 8)) {
        return false; 
    }
    if($('input[name=comCdFrom]').is(':visible') 
    && !aspit.validateNumericCode1($('input[name=comCdFrom]:visible'), $('input[name=comCdFrom]:visible').data('name'), 8)) {
        return false; 
    }
    if($('input[name=comCdTo]').is(':visible') 
    && !aspit.validateNumericCode1($('input[name=comCdTo]:visible'), $('input[name=comCdTo]:visible').data('name'), 8)) {
        return false; 
    }
    if($('input[name=brkCd]').is(':visible') 
    && !aspit.validateNumericCode1($('input[name=brkCd]:visible'), $('input[name=brkCd]:visible').data('name'), 8)) {
        return false; 
    }
    if($('input[name=brkCdFrom]').is(':visible') 
    && !aspit.validateNumericCode1($('input[name=brkCdFrom]:visible'), $('input[name=brkCdFrom]:visible').data('name'), 8)) {
        return false; 
    }
    if($('input[name=brkCdTo]').is(':visible') 
    && !aspit.validateNumericCode1($('input[name=brkCdTo]:visible'), $('input[name=brkCdTo]:visible').data('name'), 8)) {
        return false; 
    }
    if($('input[name=comCdFrom]').is(':visible') && 
        !aspit.validateCompareNumeric($('input[name=comCdFrom]:visible'), $('input[name=comCdTo]:visible'), $('input[name=comCdFrom]:visible').data('name'))) {
        return false;
    }
    if($('input[name=brkCdFrom]').is(':visible') && 
        !aspit.validateCompareNumeric($('input[name=brkCdFrom]:visible'), $('input[name=brkCdTo]:visible'), $('input[name=brkCdFrom]:visible').data('name'))) {
        return false;
    }

    $('input[name=comCd],input[name=comCdFrom],input[name=comCdTo],input[name=brkCd],input[name=brkCdFrom],input[name=brkCdTo]').each(function(i ,e){
        if($(e).val() != ''){
            $(e).val(parseInt($(e).val(), 10));
        }
    });

    return true;
}

