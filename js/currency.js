(function () {
  'use strict';
  const rateKey='wes-aed-php-rate-v1', preferenceKey='wes-display-currency-v1';
  const valid=c=>c==='AED'||c==='PHP';
  function read(key){try{return JSON.parse(localStorage.getItem(key))}catch(_){return null}}
  function write(key,value){try{localStorage.setItem(key,JSON.stringify(value))}catch(_){}}
  let preferred=read(preferenceKey), rate=read(rateKey), pending=null;
  if(!valid(preferred))preferred=null;
  if(!rate||!Number.isFinite(rate.value)||rate.value<=0||!Number.isFinite(rate.updatedAt))rate=null;
  async function ensureRate(){
    if(rate&&rate.nextAt>Date.now())return true;
    if(pending)return pending;
    pending=(async()=>{
      const controller=new AbortController();
      const timer=setTimeout(()=>controller.abort(),5000);
      try{
        const response=await fetch('https://open.er-api.com/v6/latest/AED',{signal:controller.signal});
        if(!response.ok)throw Error('Rate unavailable');
        const data=await response.json(), value=Number(data.rates?.PHP);
        if(data.result!=='success'||data.base_code!=='AED'||!Number.isFinite(value)||value<=0)throw Error('Invalid rate');
        rate={source:'api',value,updatedAt:Number(data.time_last_update_unix)*1000,nextAt:Number(data.time_next_update_unix)*1000};
        if(!Number.isFinite(rate.updatedAt))rate.updatedAt=Date.now();
        if(!Number.isFinite(rate.nextAt)||rate.nextAt<=Date.now())rate.nextAt=Date.now()+3600000;
        write(rateKey,rate);
        return true;
      }catch(_){
        if(!rate)rate={source:'reference',value:17.4643,updatedAt:Date.UTC(2026,11,18),nextAt:Date.now()+3600000};
        else rate.nextAt=Date.now()+3600000;
        write(rateKey,rate);
        return true;
      }
      finally{clearTimeout(timer);pending=null}
    })();
    return pending;
  }
  function baseCurrency(base){return valid(base)?base:'AED'}
  function display(base){base=baseCurrency(base);return preferred&&(preferred===base||rate)?preferred:base}
  function fromBase(value,base){
    const n=Number(value)||0;
    if(display(base)===baseCurrency(base)||!rate)return n;
    return baseCurrency(base)==='AED'?n*rate.value:n/rate.value;
  }
  function toBase(value,base){
    const n=Number(value);
    if(display(base)===baseCurrency(base)||!rate)return n;
    return Number((baseCurrency(base)==='AED'?n/rate.value:n*rate.value).toFixed(2));
  }
  function inputValue(value,base){return Number(fromBase(value,base).toFixed(2))}
  function readInput(value,base,original){
    return original!==undefined&&Number(value)===inputValue(original,base)?Number(original):toBase(value,base);
  }
  async function ensureAvailableRate(){return ensureRate()}
  function convert(value,from,to){
    const amount=Number(value);
    if(!Number.isFinite(amount)||!valid(from)||!valid(to))return null;
    if(from===to)return amount;
    if(!rate)return null;
    const aed=from==='AED'?amount:amount/rate.value;
    return to==='AED'?aed:aed*rate.value;
  }  async function choose(currency,base){
    if(!valid(currency))return false;
    if(currency!==baseCurrency(base)&&!await ensureRate())return false;
    preferred=currency;write(preferenceKey,currency);return true;
  }
  function prepare(base,notify){
    if(preferred&&preferred!==baseCurrency(base))ensureRate().then(()=>notify());
  }
  function note(base){
    const el=document.getElementById('currencyRateNote');
    if(!el)return;
    const converted=display(base)!==baseCurrency(base)&&!!rate;
    el.hidden=!converted;
    if(!converted)return;
    const label=el.querySelector('[data-rate-label]');
    const date=new Date(rate.updatedAt).toLocaleDateString();
    label.textContent='1 AED = '+rate.value.toLocaleString(undefined,{maximumFractionDigits:4})+' PHP · '+(rate.source==='reference'?'Estimated rate, ':'Rate dated ')+date+' · ';
    const source=el.querySelector('[data-rate-source]');
    if(source){
      source.href=rate.source==='reference'?'https://exchangeratetool.com/aed-to-php':'https://www.exchangerate-api.com';
      source.textContent=rate.source==='reference'?'ExchangeRateTool':'ExchangeRate-API';
    }
  }
  window.WesCurrency={display,fromBase,toBase,inputValue,readInput,convert,ensureAvailableRate,choose,prepare,note,preference:()=>preferred};
})();