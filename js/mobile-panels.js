(function(){
  const media=window.matchMedia('(max-width: 767px)');
  const app=document.querySelector('main.app');
  if(!app)return;
  const overview=[document.querySelector('.intro'),document.querySelector('.cards'),document.querySelector('#currencyRateNote'),document.querySelector('#budgetAlerts'),document.querySelector('.quick')].filter(Boolean);
  const plan=[document.querySelector('.charts'),document.querySelector('.layout > .panel')].filter(Boolean);
  const activity=[document.querySelector('.recent')].filter(Boolean);
  const bills=[document.querySelector('.management-panels'),document.querySelector('.footnote')].filter(Boolean);
  const definitions=[
    {id:'overview',label:'Home',icon:'⌂',items:overview},
    {id:'plan',label:'Plan',icon:'▥',items:plan},
    {id:'activity',label:'Activity',icon:'↻',items:activity},
    {id:'bills',label:'Bills & goals',icon:'◷',items:bills}
  ];
  let mounted=false,active='overview',nav=null,quickToggle=null;
  const slots=[];
  function mount(){
    if(mounted)return;
    mounted=true;
    definitions.forEach(def=>{
      def.page=document.createElement('section');
      def.page.className='mobile-dashboard-page';
      def.page.id='mobile-page-'+def.id;
      def.page.setAttribute('aria-label',def.label);
      def.page.dataset.page=def.id;
      def.items.forEach(node=>{
        const marker=document.createComment('mobile page slot');
        node.parentNode.insertBefore(marker,node);
        slots.push({node,marker});
        def.page.append(node);
      });
    });
    const oldLayout=app.querySelector('.layout');if(oldLayout)oldLayout.hidden=true;
    nav=document.createElement('nav');
    nav.className='dashboard-page-nav';
    nav.setAttribute('aria-label','Dashboard pages');
    nav.innerHTML=definitions.map(def=>'<button type="button" class="mobile-nav-button" data-page-target="'+def.id+'" aria-controls="mobile-page-'+def.id+'"><span class="mobile-nav-icon" aria-hidden="true">'+def.icon+'</span><span class="mobile-nav-label">'+def.label+'</span></button>').join('');
    app.append(...definitions.map(def=>def.page),nav);
    nav.addEventListener('click',event=>{
      const button=event.target.closest('[data-page-target]');
      if(!button)return;
      active=button.dataset.pageTarget;
      showPage();
      window.scrollTo({top:0,behavior:'smooth'});
    });
    const quick=app.querySelector('.quicktop');
    if(quick){
      quickToggle=document.createElement('button');
      quickToggle.type='button';
      quickToggle.className='mobile-panel-toggle';
      quickToggle.addEventListener('click',()=>{
        const panel=app.querySelector('.quick');
        panel.classList.toggle('mobile-collapsed');
        syncQuick();
      });
      quick.append(quickToggle);
      app.querySelector('.quick').classList.toggle('mobile-collapsed',media.matches);
      syncQuick();
    }
    showPage();
  }
  function showPage(){
    definitions.forEach(def=>{def.page.hidden=def.id!==active});
    nav.querySelectorAll('[data-page-target]').forEach(button=>{
      const selected=button.dataset.pageTarget===active;
      button.classList.toggle('active',selected);
      if(selected)button.setAttribute('aria-current','page');
      else button.removeAttribute('aria-current');
    });
  }
  function syncQuick(){
    if(!quickToggle)return;
    const expanded=!app.querySelector('.quick').classList.contains('mobile-collapsed');
    quickToggle.textContent=expanded?'Close':'Add entry';
    quickToggle.setAttribute('aria-expanded',String(expanded));
    quickToggle.setAttribute('aria-label',expanded?'Close quick add form':'Open quick add form');
  }
  function unmount(){
    if(!mounted)return;
    slots.forEach(({node,marker})=>{if(marker.parentNode)marker.parentNode.replaceChild(node,marker)});
    definitions.forEach(def=>def.page.remove());
    nav?.remove();
    quickToggle?.remove();
    app.querySelector('.quick')?.classList.remove('mobile-collapsed');
    mounted=false;nav=null;quickToggle=null;slots.length=0;
  }
  function update(){if(!mounted)mount();const panel=app.querySelector('.quick');if(panel){panel.classList.toggle('mobile-collapsed',media.matches);syncQuick()}}
  update();
  media.addEventListener('change',update);
})();