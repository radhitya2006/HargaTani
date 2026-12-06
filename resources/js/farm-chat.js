let disposeFarmChat = () => {};
function mountFarmChat() {
    disposeFarmChat();
    const root = document.querySelector('[data-farm-chat]');
    if (!root) return;
    root.querySelectorAll('[data-chat-prompt],[data-chat-clear]').forEach(button => { button.hidden = false; });
    const launcher = root.querySelector('[data-chat-launcher]');
    const dialog = root.querySelector('[data-chat-dialog]');
    const form = root.querySelector('[data-chat-form]');
    const input = form.querySelector('textarea');
    const log = root.querySelector('[data-chat-log]');
    const status = root.querySelector('[data-chat-status]');
    const send = root.querySelector('[data-chat-send]');
    const history = [], listeners = [];
    const storageKey = 'hargatani:chat-position:v1';
    let controller, timer, drag, movedUntil = 0, busy = false;
    function listen(target, name, handler, options) { target?.addEventListener(name, handler, options); listeners.push(() => target?.removeEventListener(name, handler, options)); }
    function viewport() { const v = window.visualViewport; return { x: v?.offsetLeft || 0, y: v?.offsetTop || 0, width: v?.width || innerWidth, height: v?.height || innerHeight }; }
    const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
    function positionPanel() {
        if (!dialog?.open) return;
        const v = viewport(), width = Math.min(420, v.width - 24), height = Math.min(660, v.height - 24), button = launcher.getBoundingClientRect();
        dialog.style.width = width + 'px'; dialog.style.height = height + 'px';
        dialog.style.left = clamp(button.right - width, v.x + 12, v.x + v.width - width - 12) + 'px';
        dialog.style.top = clamp(button.top - height - 12, v.y + 12, v.y + v.height - height - 12) + 'px';
    }
    function place(x, y, save = false) {
        if (!launcher) return;
        const v = viewport(), size = launcher.offsetWidth;
        const left = clamp(x, v.x + 12, v.x + v.width - size - 12), top = clamp(y, v.y + 12, v.y + v.height - size - 12);
        Object.assign(launcher.style, { left: left + 'px', top: top + 'px', right: 'auto', bottom: 'auto' });
        if (save) { try { localStorage.setItem(storageKey, JSON.stringify({ x: (left-v.x)/Math.max(1,v.width-size), y: (top-v.y)/Math.max(1,v.height-size) })); } catch {} }
        positionPanel();
    }
    function restore(reset = false) {
        if (!launcher) return;
        const v = viewport(); let saved;
        try { if (reset) localStorage.removeItem(storageKey); saved = JSON.parse(localStorage.getItem(storageKey)); } catch {}
        if (saved && Number.isFinite(saved.x) && Number.isFinite(saved.y)) place(v.x+clamp(saved.x,0,1)*(v.width-launcher.offsetWidth),v.y+clamp(saved.y,0,1)*(v.height-launcher.offsetHeight));
        else place(v.x+v.width-launcher.offsetWidth-20,v.y+v.height-launcher.offsetHeight-20);
    }
    function close() { dialog?.close(); launcher?.setAttribute('aria-expanded','false'); launcher?.focus({preventScroll:true}); }
    function message(role,text,kind='') {
        root.querySelector('[data-chat-welcome]')?.remove();
        const item=document.createElement('article'); item.className='farm-chat-message farm-chat-message-'+role+' '+kind;
        const label=document.createElement('strong'); label.textContent=role==='user'?'Anda':'Tanya Tani AI';
        const body=document.createElement('p'); body.textContent=text; item.append(label,body); log.append(item); log.scrollTop=log.scrollHeight; return item;
    }
    function details(item,payload) {
        for (const row of payload.references || []) {
            const reference=document.createElement('div'); reference.className='farm-chat-reference';
            for (const [tag,text] of [['strong',row.name],['span',row.value],['small',row.region+'  '+row.date_label+'  '+row.source]]) { const e=document.createElement(tag);e.textContent=text;reference.append(e); }
            if (row.stale) { const e=document.createElement('em');e.textContent='Acuan lebih dari tujuh hari; periksa tanggalnya.';reference.append(e); }
            item.append(reference);
        }
        const links=document.createElement('div');links.className='farm-chat-links';
        for (const link of payload.links || []) { const url=new URL(link.url,location.origin);if(url.origin!==location.origin)continue;const a=document.createElement('a');a.href=url.href;a.textContent=link.label;links.append(a); }
        item.append(links);
        if (payload.suggestions?.length) { const list=document.createElement('div');list.className='farm-chat-suggestions';for(const text of payload.suggestions){const b=document.createElement('button');b.type='button';b.dataset.chatPrompt=text;b.textContent=text;list.append(b);}item.append(list); }
    }
    listen(launcher,'click',event=>{event.preventDefault();if(performance.now()<movedUntil)return;if(dialog.open)close();else{dialog.show();launcher.setAttribute('aria-expanded','true');positionPanel();input.focus({preventScroll:true});}});
    listen(root.querySelector('[data-chat-close]'),'click',close);
    listen(root.querySelector('[data-chat-reset-position]'),'click',()=>restore(true));
    listen(dialog,'keydown',event=>{if(event.key==='Escape'){event.preventDefault();event.stopPropagation();close();}});
    listen(launcher,'keydown',event=>{if(event.altKey&&['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key)){event.preventDefault();const r=launcher.getBoundingClientRect();place(r.left+(event.key==='ArrowRight'?20:event.key==='ArrowLeft'?-20:0),r.top+(event.key==='ArrowDown'?20:event.key==='ArrowUp'?-20:0),true);}});
    listen(launcher,'pointerdown',event=>{if(event.button!==0)return;const r=launcher.getBoundingClientRect();drag={id:event.pointerId,x:event.clientX,y:event.clientY,left:r.left,top:r.top,moved:false};try{launcher.setPointerCapture(event.pointerId);}catch{}});
    listen(window,'pointermove',event=>{if(!drag||event.pointerId!==drag.id)return;const dx=event.clientX-drag.x,dy=event.clientY-drag.y;if(Math.hypot(dx,dy)>7)drag.moved=true;if(drag.moved){event.preventDefault();launcher.dataset.dragging='';place(drag.left+dx,drag.top+dy);}},{passive:false});
    const endDrag=event=>{if(!drag||event.pointerId!==drag.id)return;if(drag.moved){movedUntil=performance.now()+350;const r=launcher.getBoundingClientRect();place(r.left,r.top,true);}delete launcher.dataset.dragging;drag=null;};
    listen(window,'pointerup',endDrag);listen(window,'pointercancel',endDrag);
    listen(window,'resize',()=>restore());listen(window.visualViewport,'resize',()=>{restore();positionPanel();});listen(window.visualViewport,'scroll',positionPanel);
    listen(root,'click',event=>{const prompt=event.target.closest('[data-chat-prompt]');if(!prompt||busy)return;input.value=prompt.dataset.chatPrompt;input.focus();form.requestSubmit();});
    listen(input,'keydown',event=>{if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing){event.preventDefault();form.requestSubmit();}});
    listen(form,'submit',async event=>{
        event.preventDefault();const question=input.value.trim();if(!question||busy||!form.reportValidity())return;
        const recent=history.slice(-6);message('user',question);input.value='';busy=true;send.disabled=true;log.setAttribute('aria-busy','true');
        const pending=message('assistant','Sedang membaca pertanyaan pertanian Anda','farm-chat-message-pending');status.textContent='';controller=new AbortController();timer=setTimeout(()=>controller.abort(),30000);
        try {
            const response=await fetch(form.action,{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':form.querySelector('[name=_token]').value},body:JSON.stringify({question,history:recent}),signal:controller.signal});
            const payload=await response.json().catch(()=>({}));
            if(!response.ok)throw new Error(response.status===429?'Terlalu banyak pertanyaan. Tunggu sebentar sebelum mencoba lagi.':response.status===419?'Sesi halaman berakhir. Muat ulang halaman lalu coba lagi.':(payload.text||payload.message||'Asisten belum dapat dihubungi. Coba lagi sebentar.'));
            if(typeof payload.text!=='string')throw new Error('Jawaban belum tersedia. Coba lagi.');
            pending.remove();const reply=message('assistant',payload.text);details(reply,payload);
            if(payload.allowed){history.push({role:'user',content:question},{role:'assistant',content:payload.text});if(history.length>6)history.splice(0,history.length-6);}
            status.textContent=payload.allowed?'Jawaban siap dibaca.':'Pertanyaan perlu tetap seputar pertanian.';log.scrollTop=log.scrollHeight;
        } catch(error){pending.remove();message('assistant',error.name==='AbortError'?'Waktu tunggu habis. Coba lagi sebentar.':error.message,'farm-chat-message-error');if(!input.value)input.value=question;status.textContent='Pertanyaan belum berhasil dikirim.';}
        finally{clearTimeout(timer);busy=false;send.disabled=false;log.removeAttribute('aria-busy');}
    });
    listen(root.querySelector('[data-chat-clear]'),'click',()=>{if(busy)return;history.length=0;log.replaceChildren();message('assistant','Percakapan baru dimulai. Apa yang ingin Anda tanyakan tentang pertanian?');status.textContent='';input.focus();});
    restore();
    disposeFarmChat=()=>{controller?.abort();clearTimeout(timer);listeners.forEach(remove=>remove());if(dialog?.open)dialog.close();};
}
mountFarmChat();
document.addEventListener('livewire:navigating',()=>disposeFarmChat());
document.addEventListener('livewire:navigated',mountFarmChat);
