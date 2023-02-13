//**********************************************************************
// 請求書一覧に遷移
//**********************************************************************
function moveAsuw008(strKakuninStatus, strShoninStatus, strSyouninUserName, strHakkouDateSt, strHakkouDateEd, bolSyonin) {

    const objForm = document.getElementById('gotoAshw008Form');
    let arrStatus;
    let objInput;
    let intCnt;

    // 確認状況
    if( strKakuninStatus !== null ){
        arrStatus = strKakuninStatus.split(',');

        intCnt = 0;
        for( let i=0; i<arrStatus.length; i++ ){
            objInput = document.createElement('input');
            objInput.type = 'hidden';
            objInput.name = 'chk_kakunin_st['+intCnt+']';
            objInput.value = ''+arrStatus[i]+'';
            if( objForm ){
                objForm.appendChild(objInput);
            }
            intCnt++;
        }
    }

    // 承認状況
    if( strShoninStatus !== null ){

        // 引数の先頭が「0,1,2」の場合は「未処理」とする
        if( strShoninStatus.substr(0,5) === '0,1,2'){
            arrStatus = new Array();
            let strRemainShoninStatus = strShoninStatus.substr( 6, strShoninStatus.length );
            arrStatus[0] = strShoninStatus.substr(0,5);
            if( strRemainShoninStatus !== '' ){
                let arrBuffStatus = strRemainShoninStatus.split(',');
                for( let i=0; i<arrBuffStatus.length; i++ ){
                    arrStatus[i+1] = arrBuffStatus[i];
                }
            }

        } else {
            arrStatus = strShoninStatus.split(',');
        }

        intCnt = 0;
        for( let i=0; i<arrStatus.length; i++ ){
            objInput = document.createElement('input');
            objInput.type = 'hidden';
            objInput.name = 'chk_syonin_st['+intCnt+']';
            objInput.value = ''+arrStatus[i]+'';
            if( objForm ){
                objForm.appendChild(objInput);
            }
            intCnt++;
        }

    }

    // 承認担当者
    if( strSyouninUserName !== null && strSyouninUserName !== '' ){
        $(objForm.sel_Tanto).val(strSyouninUserName);  // 承認者(自分)
    }

    // 発行開始日
    if( strHakkouDateSt !== null ){
        $(objForm.txt_HakkouDateSt).val(strHakkouDateSt);
    }

    // 発行終了日
    if( strHakkouDateEd !== null ){
        $(objForm.txt_HakkouDateEd).val(strHakkouDateEd);
    }

    // 承認有無
    if( bolSyonin ){
        $(objForm.sel_SyoninUmu).val('1');
    }

    $(objForm.now_page).val('1');       // ページ番号
    $(objForm.sel_DispNum).val('1');    // 表示番号

    objForm.submit();
};
