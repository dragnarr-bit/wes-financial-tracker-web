(function(){
  const phone=window.matchMedia('(max-width: 767px)');
  const panels=[...document.querySelectorAll('.quick, .chart-panel, .layout > .panel, .layout .recent, .management-panels > .panel')];
  const items=panels.map((panel,index)=>{
    const header=panel.querySelector(':scope > .panel-head, :scope > .quicktop');
    if(!header)return null;
    const body=[...panel.children].filter(el=>el!==header);
    if(!body.length)return null;
    const ids=body.map((el,i)=>el.id||(el.id='mobile-panel-'+index+'-'+i));
    const button=document.createElement('button');
    button.type='button';
    button.className='mobile-panel-toggle';
    button.setAttribute('aria-controls',ids.join(' '));
    const title=header.querySelector('h2')?.textContent.trim()||'section';
    let expanded=false;
    function update(){
      panel.classList.toggle('mobile-collapsed',phone.matches&&!expanded);
      button.setAttribute('aria-expanded',String(!phone.matches||expanded));
      button.textContent=panel.classList.contains('quick')?(expanded?'Close':'Add entry'):(expanded?'Hide':'Show');
      button.setAttribute('aria-label',(expanded?'Hide ':'Show ')+title);
    }
    button.addEventListener('click',()=>{expanded=!expanded;update()});
    header.append(button);
    update();
    return update;
  }).filter(Boolean);
  phone.addEventListener('change',()=>items.forEach(update=>update()));
})();