(function(){
  if(!('serviceWorker' in navigator))return;
  if(location.protocol!=='https:'&&location.hostname!=='localhost'&&location.hostname!=='127.0.0.1')return;
  window.addEventListener('load',function(){
    navigator.serviceWorker.register('./service-worker.js',{scope:'./'}).then(function(){
      return navigator.serviceWorker.ready;
    }).then(function(registration){
      if(window.WES_USER&&registration.active){
        registration.active.postMessage({type:'WES_AUTHENTICATED'});
      }
    }).catch(function(error){
      console.warn('Wes offline support could not start.',error);
    });
  });
})();
