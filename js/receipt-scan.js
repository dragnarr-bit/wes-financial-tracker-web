(function(){
  'use strict';
  const button=document.getElementById('receiptScanButton');
  const input=document.getElementById('receiptPhoto');
  const status=document.getElementById('receiptStatus');
  if(!button||!input||!status)return;

  function setStatus(message,kind){
    status.hidden=!message;
    status.textContent=message;
    status.dataset.kind=kind||'info';
  }
  function parseAmount(raw){
    let value=String(raw).replace(/[^\d,.-]/g,'');
    if(!value)return null;
    const comma=value.lastIndexOf(','),dot=value.lastIndexOf('.');
    if(comma>=0&&dot>=0){
      value=comma>dot?value.replace(/\./g,'').replace(',','.'):value.replace(/,/g,'');
    }else if(comma>=0){
      const decimals=value.length-comma-1;
      value=decimals>0&&decimals<=2?value.replace(/\./g,'').replace(',','.'):value.replace(/,/g,'');
    }
    const number=Number(value);
    return Number.isFinite(number)&&number>0?number:null;
  }
  function moneyTokens(line){
    const matches=line.match(/\d{1,3}(?:[,\s]\d{3})+(?:[.,]\d{2})?|\d+(?:[.,]\d{2})?/g)||[];
    return matches.map(parseAmount).filter(value=>value!==null);
  }
  function findTotal(text){
    const lines=text.split(/\r?\n/).map(line=>line.trim()).filter(Boolean);
    const prioritized=lines.filter(line=>/(grand\s*total|amount\s*due|balance\s*due|total\s*due|total\s*paid|total\s*amount|total)/i.test(line)&&!/sub\s*total/i.test(line));
    for(const line of prioritized){
      const values=moneyTokens(line);
      if(values.length)return values[values.length-1];
    }
    const fallback=lines.filter(line=>!/(sub\s*total|tax|vat|change|cash|discount|tip|invoice\s*(?:no|#)|date)/i.test(line)).flatMap(moneyTokens);
    return fallback.length?Math.max(...fallback):null;
  }
  function findCurrency(text){
    if(/\bAED\b|\bDHS?\.?|\bDIRHAM|د\s*\.?\s*إ/i.test(text))return 'AED';
    if(/\bPHP\b|₱|\bPESO/i.test(text))return 'PHP';
    return null;
  }
  function findDate(text,currency){
    let match=text.match(/\b(20\d{2})[-/.](\d{1,2})[-/.](\d{1,2})\b/);
    if(match)return validDate(+match[1],+match[2],+match[3]);
    match=text.match(/\b(\d{1,2})[/. -](\d{1,2})[/. -](20\d{2})\b/);
    if(match){
      let first=+match[1],second=+match[2],year=+match[3];
      if(first>12&&second<=12)return validDate(year,second,first);
      if(second>12&&first<=12)return validDate(year,first,second);
      if(first<=12&&second<=12)return currency==='AED'?validDate(year,second,first):currency==='PHP'?validDate(year,first,second):'';
    }
    const months='jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:tember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
    match=text.match(new RegExp('\\b('+months+')\\s+(\\d{1,2}),?\\s+(20\\d{2})\\b','i'));
    if(match){
      const month=new Date(match[1]+' 1, 2000').getMonth()+1;
      return validDate(+match[3],month,+match[2]);
    }
    return '';
  }
  function validDate(year,month,day){
    const date=new Date(year,month-1,day);
    return date.getFullYear()===year&&date.getMonth()===month-1&&date.getDate()===day
      ?year+'-'+String(month).padStart(2,'0')+'-'+String(day).padStart(2,'0'):'';
  }
  function findMerchant(text){
    return text.split(/\r?\n/).map(line=>line.replace(/\s+/g,' ').trim())
      .find(line=>line.length>=3&&line.length<=48&&/[A-Za-z]/.test(line)&&
        !/^(?:receipt|tax invoice|invoice|cashier|merchant|customer copy|duplicate|original|thank you|welcome|pos|terminal)\b/i.test(line)&&
        !/\b(?:total|amount due|subtotal|date|invoice no)\b/i.test(line))||'';
  }
  async function shrinkImage(file){
    if(typeof createImageBitmap!=='function')return file;
    try{
      const image=await createImageBitmap(file),max=2200,scale=Math.min(1,max/Math.max(image.width,image.height));
      if(scale===1){image.close();return file}
      const canvas=document.createElement('canvas');
      canvas.width=Math.round(image.width*scale);canvas.height=Math.round(image.height*scale);
      canvas.getContext('2d',{alpha:false}).drawImage(image,0,0,canvas.width,canvas.height);
      image.close();
      return await new Promise(resolve=>canvas.toBlob(blob=>resolve(blob||file),'image/jpeg',.88));
    }catch(_){return file}
  }
  button.addEventListener('click',()=>{input.value='';input.click()});
  input.addEventListener('change',async()=>{
    const file=input.files&&input.files[0];
    if(!file)return;
    if(!file.type.startsWith('image/')){setStatus('Choose a receipt photo image.','error');return}
    if(!window.Tesseract||typeof window.Tesseract.createWorker!=='function'){
      setStatus('Receipt reader did not load. Check your internet connection and try again.','error');return;
    }
    button.disabled=true;button.textContent='Reading…';setStatus('Reading the receipt in your browser. The first scan may take a little longer.','info');
    let worker=null;
    try{
      const image=await shrinkImage(file);
      worker=await window.Tesseract.createWorker('eng',1,{logger:message=>{
        if(message.status==='recognizing text'&&Number.isFinite(message.progress)){
          setStatus('Reading receipt… '+Math.round(message.progress*100)+'%','info');
        }
      }});
      const result=await worker.recognize(image),text=result.data.text||'';
      const amount=findTotal(text),currency=findCurrency(text),date=findDate(text,currency);
      const amountField=document.getElementById('amount');
      const currencySelect=document.getElementById('currencySelect');
      const target=currencySelect&&currencySelect.value;
      let displayAmount=amount;
      let conversionUnavailable=false;
      if(amount&&currency&&target&&currency!==target){
        await window.WesCurrency?.ensureAvailableRate();
        displayAmount=window.WesCurrency?.convert(amount,currency,target);
        if(displayAmount===null||displayAmount===undefined)conversionUnavailable=true;
      }
      const filled=[];
      if(displayAmount&&amountField&&!conversionUnavailable){amountField.value=displayAmount.toFixed(2);filled.push('total')}
      if(date){const field=document.getElementById('txDate');if(field){field.value=date;filled.push('date')}}
      const merchant=findMerchant(text),description=document.getElementById('description');
      if(merchant&&description&&!description.value.trim()){description.value=merchant;filled.push('merchant')}
      if(conversionUnavailable){
        setStatus('Found a '+currency+' total, but the exchange rate is unavailable. Check the currency and enter the amount manually.','error');
      }else if(filled.length){
        setStatus('Receipt read. Check the '+filled.join(', ')+' before adding the transaction.','success');
      }else{
        setStatus('Could not confidently find a total or date. Enter the details manually.','error');
      }
    }catch(error){
      console.error('Receipt scan failed',error);
      setStatus('Could not read this photo. Try a clearer, well-lit image.','error');
    }finally{
      if(worker){try{await worker.terminate()}catch(_){}}
      button.disabled=false;button.textContent='▧ Scan receipt';input.value='';
    }
  });
})();