(function(){
  const video = document.querySelector('video[data-telemetry]');
  if(!video) return;

  const sessionId = crypto.randomUUID();
  let lastAt = 0;
  let buffer = [];

  function heartbeat(){
    if(video.paused) return;
    const nowAt = Math.floor(video.currentTime);
    if(nowAt > lastAt){
      buffer.push([lastAt, nowAt]);
      lastAt = nowAt;
    }
    if(buffer.length === 0) return;

    fetch('/api/v1/progress/heartbeat', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-Requested-With':'fetch'},
      credentials:'same-origin',
      body: JSON.stringify({
        video_id: Number(video.dataset.videoId),
        at: Math.floor(video.currentTime),
        played: buffer,
        session_id: sessionId
      })
    }).catch(()=>{});
    buffer = [];
  }

  video.addEventListener('playing', ()=>{ lastAt = Math.floor(video.currentTime); });
  video.addEventListener('pause', heartbeat);
  document.addEventListener('visibilitychange', ()=>{ if(document.visibilityState==='hidden') heartbeat(); });

  setInterval(heartbeat, 5000);
})();
