(function(){
  const $=(s,root=document)=>root.querySelector(s), $$=(s,root=document)=>Array.from(root.querySelectorAll(s));
  const print=()=>window.print();
  $('#printTop')?.addEventListener('click',print); $('#printBottom')?.addEventListener('click',print);
  const guide=$('#guideDialog'); $('#showGuide')?.addEventListener('click',()=>guide?.showModal());
  $('#closeGuide')?.addEventListener('click',()=>guide?.close()); $('#guidePrint')?.addEventListener('click',()=>{guide?.close();print()});
  const mirrorPairs=[['contractNo','docNo'],['contractDate','docDate']];
  mirrorPairs.forEach(([aName,bName])=>{const a=$('[name="'+aName+'"]'),b=$('[name="'+bName+'"]');if(a&&b){a.addEventListener('input',()=>b.value=a.value);b.addEventListener('input',()=>a.value=b.value)}});
  const tbody=$('#paymentRows');
  function faNum(n){return new Intl.NumberFormat('fa-IR').format(n)}
  function latin(s){return String(s||'').replace(/[۰-۹]/g,d=>'۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g,d=>'٠١٢٣٤٥٦٧٨٩'.indexOf(d))}
  function moneyNum(s){const n=latin(s).replace(/[^0-9]/g,'');return n?Number(n):0}
  function renumber(){if(!tbody)return;$$('tr',tbody).forEach((tr,i)=>{const cell=tr.querySelector('td');if(cell)cell.textContent=faNum(i+1)})}
  function updateSum(){const sum=$$('[name="payAmount[]"]',tbody||document).reduce((s,i)=>s+moneyNum(i.value),0);const out=$('#paymentSum');if(out)out.textContent='جمع ردیف‌های واردشده: '+faNum(sum)+' ریال';const price=$('[name="priceNumber"]');if(price&&price.value&&sum>0){out?.classList.toggle('sum-match',sum===moneyNum(price.value));out?.classList.toggle('sum-mismatch',sum!==moneyNum(price.value))}}
  function addRow(){if(!tbody)return;const tr=document.createElement('tr');tr.innerHTML='<td></td><td><input name="payStage[]" placeholder="مرحله ساخت"></td><td><input name="payAmount[]" inputmode="numeric" placeholder="مبلغ"></td><td><input name="payDate[]" placeholder="تاریخ"></td><td><input name="payMethod[]" placeholder="رسید / انتقال بانکی"></td><td class="no-print"><button type="button" class="remove-row" aria-label="حذف ردیف">×</button></td>';tbody.appendChild(tr);renumber();updateSum();tr.querySelector('input')?.focus()}
  $('#addPayment')?.addEventListener('click',addRow);
  tbody?.addEventListener('click',e=>{const b=e.target.closest('.remove-row');if(b&&tbody.rows.length>1){b.closest('tr').remove();renumber();updateSum()}});
  tbody?.addEventListener('input',e=>{if(e.target.matches('[name="payAmount[]"]'))updateSum()});
  $('[name="priceNumber"]')?.addEventListener('input',updateSum);
  $$('.contract-section').forEach(section=>{const list=section.querySelector(':scope > ol'),add=section.querySelector('.add-obligation');if(!list||!add)return;add.addEventListener('click',()=>{const li=document.createElement('li');li.innerHTML='<span class="obligation-text" contenteditable="true" role="textbox">متن تعهد جدید را اینجا وارد کنید.</span><button type="button" class="remove-obligation no-print" aria-label="حذف تعهد">×</button>';list.appendChild(li)});list.addEventListener('click',e=>{const b=e.target.closest('.remove-obligation');b?.closest('li')?.remove()})});
  const DB_NAME='qarardad_local_v1', DB_VERSION=2;
  function openDB(){return new Promise((resolve,reject)=>{const req=indexedDB.open(DB_NAME,DB_VERSION);req.onupgradeneeded=()=>{const db=req.result;if(!db.objectStoreNames.contains('contracts'))db.createObjectStore('contracts',{keyPath:'id'});if(!db.objectStoreNames.contains('users'))db.createObjectStore('users',{keyPath:'username'});if(!db.objectStoreNames.contains('settings'))db.createObjectStore('settings',{keyPath:'key'});if(!db.objectStoreNames.contains('people'))db.createObjectStore('people',{keyPath:'id'})};req.onsuccess=()=>resolve(req.result);req.onerror=()=>reject(req.error)})}
  async function put(store,value){const db=await openDB();return new Promise((resolve,reject)=>{const tx=db.transaction(store,'readwrite');tx.objectStore(store).put(value);tx.oncomplete=()=>{db.close();resolve(true)};tx.onerror=()=>{db.close();reject(tx.error)}})}
  async function get(store,key){const db=await openDB();return new Promise((resolve,reject)=>{const tx=db.transaction(store,'readonly'),r=tx.objectStore(store).get(key);r.onsuccess=()=>resolve(r.result);r.onerror=()=>reject(r.error);tx.oncomplete=()=>db.close()})}
  async function getAll(store){const db=await openDB();return new Promise((resolve,reject)=>{const tx=db.transaction(store,'readonly'),r=tx.objectStore(store).getAll();r.onsuccess=()=>resolve(r.result||[]);r.onerror=()=>reject(r.error);tx.oncomplete=()=>db.close()})}
  const personBindings={
    seller:{name:'sellerName',national:'sellerId',father:'sellerFather',register:'sellerRegister',birth:'sellerBirth',phone:'sellerPhone',address:'sellerAddress'},
    buyer:{name:'buyerName',national:'buyerId',father:'buyerFather',register:'buyerRegister',birth:'buyerBirth',phone:'buyerPhone',address:'buyerAddress'},
    witnessOne:{name:'witnessOne',national:'witnessOneId',phone:'witnessOnePhone'},
    witnessTwo:{name:'witnessTwo',national:'witnessTwoId',phone:'witnessTwoPhone'}
  };
  let peopleBank=[];
  function refreshPeopleBank(){
    $('[data-person-fill]').forEach(select=>{
      const role=select.dataset.personFill,selected=select.value;
      select.innerHTML='<option value="">انتخاب از بانک اشخاص</option>'+peopleBank.map(p=>'<option value="'+p.id+'">'+String(p.name||'بدون نام').replace(/[&<>"]/g,'')+' · '+String(p.national||'بدون شناسه').replace(/[&<>\"]/g,'')+'</option>').join('');
      if(peopleBank.some(p=>p.id===selected))select.value=selected;
    });
  }
  async function loadPeopleBank(){try{peopleBank=await getAll('people');refreshPeopleBank()}catch(e){console.warn('بانک اشخاص در دسترس نیست',e)}}
  function fillPerson(role,id){
    const person=peopleBank.find(p=>p.id===id);if(!person)return;
    const binding=personBindings[role]||{};
    Object.entries(binding).forEach(([key,name])=>{const el=$('[name="'+name+'"]');if(el&&person[key]!==undefined)el.value=person[key]||''});
  }
  $('[data-person-fill]').forEach(select=>select.addEventListener('change',()=>fillPerson(select.dataset.personFill,select.value)));
  async function savePeopleFromFields(fields){
    const groups=[
      {role:'seller',name:'sellerName',national:'sellerId',father:'sellerFather',register:'sellerRegister',birth:'sellerBirth',phone:'sellerPhone',address:'sellerAddress'},
      {role:'buyer',name:'buyerName',national:'buyerId',father:'buyerFather',register:'buyerRegister',birth:'buyerBirth',phone:'buyerPhone',address:'buyerAddress'},
      {role:'witnessOne',name:'witnessOne',national:'witnessOneId',phone:'witnessOnePhone'},
      {role:'witnessTwo',name:'witnessTwo',national:'witnessTwoId',phone:'witnessTwoPhone'}
    ];
    for(const g of groups){
      const national=String(fields[g.national]||'').trim(),name=String(fields[g.name]||'').trim();
      if(!national||!name)continue;
      let person=peopleBank.find(p=>latin(String(p.national||'')).replace(/\D/g,'')===latin(national).replace(/\D/g,''));
      const roles=Array.isArray(person?.roles)?person.roles.slice():(person?.role?[person.role]:[]);if(!roles.includes(g.role))roles.push(g.role);const value={id:person?.id||crypto.randomUUID(),name,national,roles,updatedAt:new Date().toISOString()};
      ['father','register','birth','phone','address'].forEach(k=>{if(g[k]&&fields[g[k]])value[k]=String(fields[g[k]]).trim()});
      if(person)Object.assign(person,Object.fromEntries(Object.entries(value).filter(([k,v])=>v!==''&&v!==undefined)));
      else{person=value;peopleBank.push(person)}
      await put('people',person);
    }
    refreshPeopleBank();
  }
  let attachments=[];
  const attachmentList=$('#attachmentList');
  const identityLabels={'buyer-id-front':'کارت ملی خریدار ـ روی کارت','buyer-id-back':'کارت ملی خریدار ـ پشت کارت','seller-id-front':'کارت ملی فروشنده ـ روی کارت','seller-id-back':'کارت ملی فروشنده ـ پشت کارت','witness-one-id-front':'کارت ملی شاهد اول ـ روی کارت','witness-one-id-back':'کارت ملی شاهد اول ـ پشت کارت','witness-two-id-front':'کارت ملی شاهد دوم ـ روی کارت','witness-two-id-back':'کارت ملی شاهد دوم ـ پشت کارت'};
  function renderAttachments(){
    if(!attachmentList)return;
    attachmentList.innerHTML='';
    if(!attachments.length){attachmentList.innerHTML='<p class="empty-attachments">هنوز فایلی به این قرارداد پیوست نشده است.</p>';return}
    attachments.forEach((a,i)=>{
      const el=document.createElement('div');el.className='attachment-item';
      const icon=document.createElement('span');icon.className='file-icon';icon.textContent=a.type==='application/pdf'?'PDF':'IMG';
      const info=document.createElement('div');info.className='file-info';
      const title=document.createElement('strong');title.textContent=a.title||a.name;
      const meta=document.createElement('small');meta.textContent=a.name+' · '+faNum(Math.ceil(a.size/1024))+' کیلوبایت';
      info.append(title,meta);
      const del=document.createElement('button');del.type='button';del.textContent='حذف';del.addEventListener('click',()=>{attachments.splice(i,1);renderAttachments()});
      el.append(icon,info,del);attachmentList.append(el);
    });
  }
  function addFiles(files,category,title){
    if(!files.length){alert('ابتدا فایل موردنظر را انتخاب کنید.');return}
    let added=0;
    files.forEach(file=>{
      if(file.size>12*1024*1024){alert('فایل '+file.name+' بیش از ۱۲ مگابایت است و اضافه نشد.');return}
      if(!(file.type==='application/pdf'||['image/jpeg','image/png','image/webp','image/gif'].includes(file.type))){alert('فقط PDF یا تصویر JPG، PNG، WEBP و GIF مجاز است.');return}
      attachments.push({id:crypto.randomUUID(),category,title:title||identityLabels[category]||file.name,name:file.name,type:file.type,size:file.size,blob:file,addedAt:new Date().toISOString()});added++;
    });
    renderAttachments();
    return added;
  }
  $$('[data-add-identity]').forEach(btn=>btn.addEventListener('click',()=>{
    const category=btn.dataset.addIdentity,input=$('[data-identity-file="'+category+'"]'),status=$('#status-'+category);
    const added=addFiles(Array.from(input?.files||[]),category,identityLabels[category]);
    if(added&&status)status.textContent=faNum(added)+' فایل به پیوست‌ها اضافه شد';
    if(input)input.value='';
  }));
  $('#addAttachments')?.addEventListener('click',()=>{
    const input=$('#attachmentFiles'),title=$('#attachmentTitle')?.value.trim()||'';
    if(!title){alert('برای مستند ارسالی عنوان دلخواه وارد کنید.');$('#attachmentTitle')?.focus();return}
    const added=addFiles(Array.from(input?.files||[]),'custom',title);
    if(added){input.value='';$('#attachmentTitle').value='';}
  });
  function collectFields(){const data={};$$('input:not([type=file]),textarea,select').forEach(el=>{if(!el.name)return;const value=el.type==='checkbox'||el.type==='radio'?(el.checked?el.value:null):el.value;if(value===null)return;if(data[el.name]===undefined)data[el.name]=value;else if(Array.isArray(data[el.name]))data[el.name].push(value);else data[el.name]=[data[el.name],value]});return data}
  function getVal(name){return $('[name="'+name+'"]')?.value?.trim()||''}
  async function contractCode(){
    if(window.currentContractCode)return window.currentContractCode;
    const year=new Intl.DateTimeFormat('fa-IR-u-ca-persian',{year:'numeric'}).format(new Date());
    const db=await openDB();
    try{
      const code=await new Promise((resolve,reject)=>{
        const tx=db.transaction(['contracts','settings'],'readwrite');
        const all=tx.objectStore('contracts').getAll();
        const counter=tx.objectStore('settings').get('contractSerial:'+year);
        let rows=null,counterValue=null,readyCount=0,next=0;
        const ready=()=>{if(++readyCount!==2)return;const prefix='TM-'+year+'-';const max=(rows||[]).reduce((m,r)=>{const raw=String(r.code||''),n=raw.startsWith(prefix)?Number(raw.slice(prefix.length)):0;return Number.isFinite(n)?Math.max(m,n):m},0);next=Math.max(max,Number(counterValue?.value)||0)+1;tx.objectStore('settings').put({key:'contractSerial:'+year,value:next})};
        all.onsuccess=()=>{rows=all.result||[];ready()};all.onerror=()=>reject(all.error);
        counter.onsuccess=()=>{counterValue=counter.result;ready()};counter.onerror=()=>reject(counter.error);
        tx.oncomplete=()=>resolve('TM-'+year+'-'+String(next).padStart(6,'0'));tx.onerror=()=>reject(tx.error);tx.onabort=()=>reject(tx.error);
      });
      window.currentContractCode=code;
      const a=$('[name="contractNo"]'),b=$('[name="docNo"]');if(a)a.value=code;if(b)b.value=code;
      return code;
    }finally{db.close()}
  }
  ['contractNo','docNo'].forEach(name=>{const el=$('[name="'+name+'"]');if(el){el.readOnly=true;el.placeholder='کد یکتا هنگام ذخیره به‌صورت خودکار تخصیص می‌یابد'}});
  const code39={'0':'nnnwwnwnn','1':'wnnwnnnnw','2':'nnwwnnnnw','3':'wnwwnnnnn','4':'nnnwwnnnw','5':'wnnwwnnnn','6':'nnwwwnnnn','7':'nnnwnnwnw','8':'wnnwnnwnn','9':'nnwwnnwnn','A':'wnnnnwnnw','B':'nnwnnwnnw','C':'wnwnnwnnn','D':'nnnnwwnnw','E':'wnnnwwnnn','F':'nnwnwwnnn','G':'nnnnnwwnw','H':'wnnnnwwnnn','I':'nnwnnwwnnn','J':'nnnnwwwnn','K':'wnnnnnnww','L':'nnwnnnnww','M':'wnwnnnnwn','N':'nnnnwnnww','O':'wnnnwnnwn','P':'nnwnwnnwn','Q':'nnnnnnwww','R':'wnnnnnwwn','S':'nnwnnnwwn','T':'nnnnwnwwn','U':'wwnnnnnnw','V':'nwwnnnnnw','W':'wwwnnnnnn','X':'nwnnwnnnw','Y':'wwnnwnnnn','Z':'nwwnwnnnn','-':'nwnnnnwnw','.':'wwnnnnwnn',' ':'nwwnnnwnn','$':'nwnwnwnnn','/':'nwnwnnnwn','+':'nwnnnwnwn','%':'nnnwnwnwn','*':'nwnnwnwnn'};
  function renderBarcode(code){const host=$('#contractBarcode');if(!host)return;const value='*'+code.toUpperCase().replace(/[^A-Z0-9. $/+%-]/g,'-')+'*';let x=4,rects='';for(const ch of value){const pat=code39[ch]||code39['-'];for(let i=0;i<pat.length;i++){const w=pat[i]==='w'?3:1;if(i%2===0)rects+='<rect x="'+x+'" y="1" width="'+w+'" height="30" fill="#172e27"/>';x+=w}x+=1}host.innerHTML='<svg viewBox="0 0 '+(x+4)+' 42" role="img" aria-label="بارکد '+code+'">'+rects+'<text x="'+((x+4)/2)+'" y="40" text-anchor="middle" font-size="8" fill="#172e27">'+code+'</text></svg>'}
  const templateSelect=$('#contractTemplateSelect');
  const templateWorkspace=$('#templateWorkspace'),templateFrame=$('#contractTemplateFrame');
  const standardWorkspace=$('.workspace'),workflowActions=$('.workflow-actions'),bottomActions=$('.bottom-actions');
  function applyContractTemplate(){
    const selected=templateSelect?.value||'purchase';
    const useProjectTemplate=selected==='vardavard';
    if(templateWorkspace)templateWorkspace.hidden=!useProjectTemplate;
    if(standardWorkspace)standardWorkspace.hidden=useProjectTemplate;
    if(workflowActions)workflowActions.hidden=useProjectTemplate;
    if(bottomActions)bottomActions.hidden=useProjectTemplate;
    if(useProjectTemplate){
      const project=$('[name="contractProject"]');if(project)project.value='اساتید وردآورد';
      if(templateFrame){try{const bank=JSON.parse(localStorage.getItem('qarardad_contract_templates_v1')||'[]');const saved=bank.find(x=>x.id==='vardavard'&&x.html);const option=templateSelect?.querySelector('option[value="vardavard"]');if(option&&saved?.title)option.textContent=saved.title;if(saved?.html&&saved.html.includes('function saveRecord')){let html=saved.html;if(!/<base\b/i.test(html))html=html.replace(/<head([^>]*)>/i,'<head$1><base href="'+new URL('templates/',location.href).href+'">');templateFrame.dataset.draftEmbed='1';templateFrame.removeAttribute('src');templateFrame.srcdoc=html}else{templateFrame.removeAttribute('srcdoc');templateFrame.dataset.draftEmbed='1';if(!templateFrame.src.includes('asatid-vardavard.html?draft=1&embed=1'))templateFrame.src='templates/asatid-vardavard.html?draft=1&embed=1'}}catch(e){console.warn('بانک الگو در این مرورگر خوانده نشد',e);templateFrame.src='templates/asatid-vardavard.html?draft=1&embed=1'}}
      templateWorkspace?.scrollIntoView({behavior:'smooth',block:'start'});
    }else if(templateFrame){templateFrame.removeAttribute('srcdoc');templateFrame.removeAttribute('data-draft-embed');templateFrame.src='about:blank'}
  }
  templateSelect?.addEventListener('change',applyContractTemplate);
  const requestedTemplate=new URLSearchParams(location.search).get('template');if(requestedTemplate&&templateSelect&&Array.from(templateSelect.options).some(o=>o.value===requestedTemplate))templateSelect.value=requestedTemplate;
  document.querySelectorAll('[data-select-template]').forEach(card=>card.addEventListener('click',e=>{e.preventDefault();if(templateSelect){templateSelect.value=card.dataset.selectTemplate;applyContractTemplate()}}));
  window.addEventListener('message',e=>{if(e.origin!==location.origin)return;if(e.data?.type==='contract-template-back'){if(templateSelect){templateSelect.value='purchase';applyContractTemplate()}}if(e.data?.type==='contract-template-saved'){const s=$('#saveStatus');if(s)s.textContent='قرارداد الگو با شناسه '+e.data.code+' در بانک قراردادها ذخیره شد.'}});
  renderBarcode(getVal('contractNo')||getVal('docNo')||'پیش‌نویس');
  async function save(status){const btn=status==='submitted'?$('#submitContract'):$('#saveDraft');if(btn)btn.disabled=true;const statusEl=$('#saveStatus');try{const now=new Date().toISOString();const code=await contractCode();const record={id:window.currentContractId||crypto.randomUUID(),code,status,fields:collectFields(),attachments,createdAt:window.currentCreatedAt||now,updatedAt:now,submittedAt:status==='submitted'?now:null,history:[{status,at:now,by:'متقاضی'}]};await savePeopleFromFields(record.fields);await put('contracts',record);window.currentContractId=record.id;window.currentCreatedAt=record.createdAt;if(statusEl)statusEl.textContent=status==='submitted'?'درخواست با موفقیت در حافظه محلی این مرورگر ثبت شد. شماره پیگیری: '+record.code:'پیش‌نویس در همین مرورگر ذخیره شد. شماره پرونده: '+record.code}catch(e){console.error(e);if(statusEl)statusEl.textContent='ذخیره انجام نشد؛ فضای ذخیره‌سازی مرورگر یا مجوز آن را بررسی کنید.';alert('ذخیره اطلاعات ناموفق بود: '+e.message)}finally{if(btn)btn.disabled=false}}
  $('#saveDraft')?.addEventListener('click',()=>save('draft'));
  $('#submitContract')?.addEventListener('click',()=>{if(!getVal('sellerName')||!getVal('buyerName')){alert('نام فروشنده و خریدار را تکمیل کنید.');return}if(!getVal('sellerPhone')||!getVal('buyerPhone')){if(!confirm('شماره تماس یکی از طرفین خالی است. با این وضعیت درخواست ارسال شود؟'))return}if(confirm('درخواست برای بررسی مدیر ثبت شود؟'))save('submitted')});
  $('#clearForm')?.addEventListener('click',()=>{if(!confirm('تمام اطلاعات واردشده پاک شود؟ این کار قابل بازگشت نیست.'))return;$$('input,textarea').forEach(el=>{if(el.type==='checkbox'||el.type==='radio')el.checked=false;else if(el.type!=='file')el.value=''});attachments=[];renderAttachments();updateSum();window.currentContractId=null;window.currentCreatedAt=null;window.currentContractCode=null;window.scrollTo({top:0,behavior:'smooth'})});
  window.addEventListener('beforeprint',()=>$$('input[required]').forEach(el=>el.classList.toggle('print-missing',!el.value.trim())));
  document.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.matches('input:not([type=checkbox]):not([type=radio])')&&!e.target.closest('.payment-table'))e.preventDefault()});
  async function loadExisting(){const params=new URLSearchParams(location.search),id=params.get('record');if(!id)return;try{const r=await get('contracts',id);if(!r)return;window.currentContractId=r.id;window.currentCreatedAt=r.createdAt;window.currentContractCode=r.code||null;const fields=r.fields||{};$$('input,textarea,select').forEach(el=>{if(!el.name||fields[el.name]===undefined)return;const v=fields[el.name];if(el.type==='checkbox'||el.type==='radio'){el.checked=Array.isArray(v)?v.includes(el.value):v===el.value}else if(Array.isArray(v)){const peers=$$('[name="'+el.name+'"]');el.value=v[peers.indexOf(el)]??''}else el.value=v});attachments=Array.isArray(r.attachments)?r.attachments:[];renderAttachments();if($('#saveStatus'))$('#saveStatus').textContent='پرونده '+r.code+' برای بازبینی بارگذاری شد.';renderBarcode(r.code||'');if(params.get('view')==='1'){ $$('input,textarea,select,button').forEach(el=>{if(!el.matches('#printTop,#printBottom,#showGuide,#closeGuide,#guidePrint'))el.disabled=true}); ['saveDraft','submitContract','clearForm'].forEach(id=>{const el=$('#'+id);if(el)el.hidden=true}); const title=$('.intro h1');if(title)title.textContent='نمایش پرونده قرارداد';}if(params.get('print')==='1')setTimeout(()=>window.print(),900)}catch(e){console.error('بارگذاری پرونده ناموفق بود',e)}}
  renumber();updateSum();renderAttachments();loadPeopleBank();loadExisting().then(()=>{if(templateSelect&&templateSelect.value==='vardavard')applyContractTemplate()});
})();