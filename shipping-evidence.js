(()=>{'use strict';
const gallery=document.getElementById('rer-gallery'),filter=document.getElementById('rer-city'),dialog=document.getElementById('rer-viewer');
if(!gallery||!filter||!dialog)return;
const cards=[...gallery.querySelectorAll('.rer-shipping-card')],empty=document.getElementById('rer-empty'),image=document.getElementById('rer-full-image'),stage=document.getElementById('rer-image-stage'),label=document.getElementById('rer-image-label'),prev=document.getElementById('rer-prev'),next=document.getElementById('rer-next'),zoom=document.getElementById('rer-zoom');
let visible=[],index=0,opener=null,start=null,multitouch=false,selectedCity='*';
const filterButtons=[...filter.querySelectorAll('button[data-city-filter]')];
function apply(){visible=[];cards.forEach(c=>{c.hidden=selectedCity!=='*'&&c.dataset.city!==selectedCity;if(!c.hidden)visible.push(c.querySelector('.rer-evidence-open'));});empty.hidden=visible.length>0;filterButtons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.cityFilter===selectedCity)));}
function resetZoom(){stage.classList.remove('is-zoomed');zoom.textContent='＋';zoom.setAttribute('aria-pressed','false');stage.scrollTop=stage.scrollLeft=0;}
function show(i){if(i<0||i>=visible.length)return;index=i;resetZoom();image.src=visible[i].href;label.textContent=visible[i].dataset.label+' · '+(i+1)+' / '+visible.length;prev.disabled=i===0;next.disabled=i===visible.length-1;}
apply();filter.hidden=false;
filter.addEventListener('click',e=>{const b=e.target.closest('button[data-city-filter]');if(!b||!filter.contains(b))return;selectedCity=b.dataset.cityFilter;apply();});
gallery.addEventListener('click',e=>{const a=e.target.closest('.rer-evidence-open');if(!a||typeof dialog.showModal!=='function'||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;const i=visible.indexOf(a);if(i<0)return;e.preventDefault();opener=a;show(i);dialog.showModal();document.body.classList.add('rer-viewer-open');});
document.getElementById('rer-close').addEventListener('click',()=>dialog.close());prev.addEventListener('click',()=>show(index-1));next.addEventListener('click',()=>show(index+1));
zoom.addEventListener('click',()=>{const on=stage.classList.toggle('is-zoomed');zoom.textContent=on?'−':'＋';zoom.setAttribute('aria-pressed',String(on));});
dialog.addEventListener('close',()=>{resetZoom();image.removeAttribute('src');document.body.classList.remove('rer-viewer-open');if(opener)opener.focus({preventScroll:true});});
dialog.addEventListener('keydown',e=>{if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();show(index+(e.key==='ArrowLeft'?-1:1));}});
stage.addEventListener('touchstart',e=>{if(e.touches.length!==1){multitouch=true;start=null;return;}multitouch=false;start=[e.touches[0].clientX,e.touches[0].clientY];},{passive:true});
stage.addEventListener('touchmove',e=>{if(e.touches.length>1)multitouch=true;},{passive:true});
stage.addEventListener('touchcancel',()=>{start=null;multitouch=true;},{passive:true});
stage.addEventListener('touchend',e=>{if(!start||multitouch||stage.classList.contains('is-zoomed')||e.touches.length|| (window.visualViewport&&window.visualViewport.scale>1.05)){start=null;return;}const t=e.changedTouches[0],dx=t.clientX-start[0],dy=t.clientY-start[1];start=null;if(Math.abs(dx)>65&&Math.abs(dx)>Math.abs(dy)*1.6)show(index+(dx<0?1:-1));},{passive:true});
})();